<?php
declare(strict_types=1);

namespace Ekmusta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * List / grid switch for the wholesale catalogue.
 *
 * Adds a small toolbar above any post template with the "ekmusta-catalog-list"
 * class. The choice is remembered in the browser.
 */
final class CatalogView {
	private static bool $script_added = false;

	/**
	 * True while the catalogue list is rendering, so blocks inside it can use their compact layout.
	 */
	public static bool $in_list = false;

	public function __construct() {
		add_filter( 'render_block_data', [ $this, 'mark_list_start' ], 10, 1 );
		add_filter( 'render_block_core/post-template', [ $this, 'add_toolbar' ], 10, 2 );
		add_filter( 'render_block_core/search', [ $this, 'catalog_search_form' ], 10, 2 );
		add_filter( 'render_block_core/group', [ $this, 'catalog_bar_items' ], 20, 2 );
		add_filter( 'query_loop_block_query_vars', [ $this, 'filter_catalog_query' ], 999, 2 );
	}

	/**
	 * The search term for the catalogue (?q=), trimmed. Empty when not searching.
	 */
	public const MIN_LENGTH = 2;

	/** @var array<string,int[]> Search results for this request, by term. */
	private static array $results = [];

	/**
	 * The search term for the catalogue (?q=), trimmed. Empty when not searching or shorter than MIN_LENGTH.
	 */
	public static function term(): string {
		$term = isset( $_GET['q'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_GET['q'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return mb_strlen( $term ) >= self::MIN_LENGTH ? $term : '';
	}

	/**
	 * Published product IDs matching a term in the name, short description or SKU (a variation SKU returns its parent).
	 * One SQL query, no result cap, remembered for the rest of the request so the list and its pagination share it.
	 *
	 * @return int[]
	 */
	public static function search_ids( string $term ): array {
		if ( isset( self::$results[ $term ] ) ) {
			return self::$results[ $term ];
		}
		global $wpdb;
		$like   = '%' . $wpdb->esc_like( $term ) . '%';
		$lookup = $wpdb->prefix . 'wc_product_meta_lookup';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Live catalogue search; results are kept for the request in self::$results.
		$ids = $wpdb->get_col( $wpdb->prepare(
			'SELECT p.ID FROM %i p
				WHERE p.post_type = %s AND p.post_status = %s
				AND ( p.post_title LIKE %s OR p.post_excerpt LIKE %s )
			UNION
			SELECT IF( p.post_type = %s, p.post_parent, p.ID ) FROM %i l
				INNER JOIN %i p ON p.ID = l.product_id
				WHERE l.sku LIKE %s AND p.post_type IN ( %s, %s )',
			$wpdb->posts,
			'product',
			'publish',
			$like,
			$like,
			'product_variation',
			$lookup,
			$wpdb->posts,
			$like,
			'product',
			'product_variation'
		) );
		self::$results[ $term ] = array_values( array_unique( array_map( 'intval', $ids ) ) );
		return self::$results[ $term ];
	}

	/**
	 * The catalogue's search box searches the catalogue on the same page instead of opening the site search.
	 */
	public function catalog_search_form( string $html, array $block ): string {
		if ( ! str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'ekmusta-catalog-search' ) ) {
			return $html;
		}
		$tags = new \WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag( 'form' ) ) {
			$tags->set_attribute( 'action', esc_url( remove_query_arg( [ 'q', 'query-1-page', 'paged' ] ) ) );
			$tags->set_attribute( 'data-ekmusta-catalog-search', '1' );
		}
		while ( $tags->next_tag( 'input' ) ) {
			if ( 's' === $tags->get_attribute( 'name' ) ) {
				$tags->set_attribute( 'name', 'q' );
				$tags->set_attribute( 'value', self::term() );
				$tags->set_attribute( 'autocomplete', 'off' );
				$tags->set_attribute( 'placeholder', __( 'Search by name or SKU', 'ekmusta' ) );
			} elseif ( 'post_type' === $tags->get_attribute( 'name' ) ) {
				$tags->remove_attribute( 'name' );
			}
		}
		return $tags->get_updated_html();
	}

	/**
	 * Filter the catalogue's product list by ?q=, matching product names, descriptions and SKUs
	 * (variation SKUs find their parent product).
	 */
	public function filter_catalog_query( array $query, $block ): array {
		if ( 'product' === ( $query['post_type'] ?? '' ) && $block instanceof \WP_Block
			&& str_contains( (string) ( $block->parsed_block['attrs']['className'] ?? '' ), 'ekmusta-catalog-list' ) ) {
			$query = self::stock_order( $query );
		}
		$term = self::term();
		if ( '' === $term || 'product' !== ( $query['post_type'] ?? '' ) ) {
			return $query;
		}
		$ids = self::search_ids( $term );
		// The main query still checks status and visibility, so unpublished parents drop out there.
		$query['post__in'] = $ids ? $ids : [ 0 ];
		return $query;
	}

	/**
	 * Out-of-stock products: hidden when WooCommerce is set to hide them, otherwise listed after
	 * the products a buyer can order now.
	 */
	private static function stock_order( array $query ): array {
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$term = get_term_by( 'name', 'outofstock', 'product_visibility' );
			if ( $term ) {
				$query['tax_query']   = (array) ( $query['tax_query'] ?? [] );
				$query['tax_query'][] = [
					'taxonomy' => 'product_visibility',
					'field'    => 'term_taxonomy_id',
					'terms'    => [ $term->term_taxonomy_id ],
					'operator' => 'NOT IN',
				];
			}
			return $query;
		}
		$query['ekmusta_stock_last'] = true;
		if ( ! has_filter( 'posts_clauses', [ __CLASS__, 'stock_last_clauses' ] ) ) {
			add_filter( 'posts_clauses', [ __CLASS__, 'stock_last_clauses' ], 10, 2 );
		}
		return $query;
	}

	public static function stock_last_clauses( array $clauses, \WP_Query $q ): array {
		if ( ! $q->get( 'ekmusta_stock_last' ) ) {
			return $clauses;
		}
		global $wpdb;
		$clauses['join']   .= " LEFT JOIN {$wpdb->prefix}wc_product_meta_lookup ekmusta_stock ON ekmusta_stock.product_id = {$wpdb->posts}.ID";
		$order              = trim( (string) $clauses['orderby'] );
		$clauses['orderby'] = "( ekmusta_stock.stock_status = 'outofstock' ) ASC" . ( '' !== $order ? ', ' . $order : '' );
		return $clauses;
	}

	public function mark_list_start( array $block ): array {
		if ( 'core/post-template' === ( $block['blockName'] ?? '' ) && str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'ekmusta-catalog-list' ) ) {
			self::$in_list = true;
		}
		return $block;
	}

	public function add_toolbar( string $html, array $block ): string {
		$class = (string) ( $block['attrs']['className'] ?? '' );
		if ( ! str_contains( $class, 'ekmusta-catalog-list' ) ) {
			return $html;
		}
		self::$in_list = false;
		if ( '' === trim( $html ) ) {
			if ( '' === self::term() ) {
				return $html;
			}
			return sprintf(
				'<div class="ekmusta-search-empty"><strong>%1$s</strong><span>%2$s</span><a href="%3$s">%4$s</a></div>',
				esc_html( sprintf( /* translators: %s: search term */ __( 'No products match “%s”', 'ekmusta' ), self::term() ) ),
				esc_html__( 'Check the spelling, try part of a SKU, or browse all products.', 'ekmusta' ),
				esc_url( remove_query_arg( [ 'q', 'query-1-page' ] ) ),
				esc_html__( 'Show all products', 'ekmusta' )
			);
		}

		$toolbar = sprintf(
			'<div class="ekmusta-view-toggle" role="group" aria-label="%1$s">
				<button type="button" data-view="list" aria-pressed="true" title="%2$s"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg><span>%2$s</span></button>
				<button type="button" data-view="grid" aria-pressed="false" title="%3$s"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/></svg><span>%3$s</span></button>
			</div>',
			esc_attr__( 'Catalogue layout', 'ekmusta' ),
			esc_html__( 'List', 'ekmusta' ),
			esc_html__( 'Grid', 'ekmusta' )
		);

		if ( ! self::$script_added ) {
			self::$script_added = true;
			$this->enqueue_script();
		}

		$term = self::term();
		if ( '' !== $term ) {
			$toolbar = sprintf(
				'<div class="ekmusta-search-note"><span>%1$s</span> <a href="%2$s">%3$s</a></div>',
				esc_html( sprintf( /* translators: %s: search term */ __( 'Showing results for “%s”', 'ekmusta' ), $term ) ),
				esc_url( remove_query_arg( [ 'q', 'query-1-page' ] ) ),
				esc_html__( 'Clear search', 'ekmusta' )
			) . $toolbar;
		}
		return $toolbar . $html;
	}

	/**
	 * Settings → Storefront → Catalogue bar: hide items and set the title.
	 * Items are hidden with classes on the bar, so layouts that move them keep working.
	 */
	public function catalog_bar_items( $html, $block ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'ekmusta-sticky-order-bar' ) ) {
			return $html;
		}
		$classes = [];
		foreach ( [ 'title', 'search', 'totals', 'quick_order', 'checkout' ] as $item ) {
			if ( false === Settings::get( 'bar_show_' . $item ) ) {
				$classes[] = 'ekmusta-bar-hide-' . str_replace( '_', '-', $item );
			}
		}
		$tags = new \WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag( [ 'class_name' => 'ekmusta-sticky-order-bar' ] ) ) {
			foreach ( $classes as $class ) {
				$tags->add_class( $class );
			}
			$html = $tags->get_updated_html();
		}
		$title = trim( (string) Settings::get( 'bar_title' ) );
		if ( '' !== $title ) {
			$html = preg_replace( '#(<h2\b[^>]*>).*?(</h2>)#s', '${1}' . esc_html( $title ) . '${2}', $html, 1 );
		}
		return $html;
	}

	public function enqueue_script(): void {
		wp_enqueue_script( 'ekmusta-catalog-view', plugins_url( 'assets/catalog.js', PLUGIN_FILE ), [], VERSION, true );
		wp_localize_script(
			'ekmusta-catalog-view',
			'ekmustaCatalog',
			[
				'quickOrder'    => __( 'Quick order', 'ekmusta' ),
				'close'         => __( 'Close', 'ekmusta' ),
				/* translators: %d: number of options, such as sizes, for a product. */
				'chooseOptions' => __( 'Choose options (%d)', 'ekmusta' ),
				'searching'     => __( 'Searching products…', 'ekmusta' ),
				'msgSome'       => __( 'Showing matches on this page. Searching all products…', 'ekmusta' ),
				'msgNone'       => __( 'No matches on this page. Searching all products…', 'ekmusta' ),
				'minLength'     => self::MIN_LENGTH,
			]
		);
	}
}
