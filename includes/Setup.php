<?php
declare(strict_types=1);

namespace Ekmusta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Storefront integration: block bindings, the catalogue pattern, styles and
 * the order grid on single product pages.
 */
final class Setup {
	public const PATTERN = 'ekmusta/wholesale-catalog';

	private const WRAPPERS = [
		'.ekmusta-sku-importer-card',
		'.ekmusta-registration-showcase',
		'.ekmusta-catalog-portal-shell',
		'.ekmusta-account-portal',
		'.ekmusta-matrix-wrapper',
	];

	private bool $matrix_rendered_on_single = false;

	public function __construct() {
		add_action( 'init', [ $this, 'register_ekmusta_block_bindings' ] );
		add_filter( 'render_block_core/paragraph', [ $this, 'mark_stock_state' ], 10, 3 );
		add_action( 'init', [ $this, 'register_fallback_catalog_pattern' ], 20 );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_compat_styles' ], 99 );
		add_filter( 'body_class', [ $this, 'add_body_class' ] );
		add_filter( 'render_block_woocommerce/add-to-cart-form', [ $this, 'append_matrix_to_product_block' ], 10, 1 );
		add_action( 'woocommerce_after_add_to_cart_form', [ $this, 'render_classic_single_product_matrix' ] );
	}

	/**
	 * True when the current page contains one of the plugin's blocks.
	 */
	public static function page_has_wholesale_blocks(): bool {
		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();
		if ( ! $post ) {
			return false;
		}

		return has_block( 'ekmusta/sku-importer', $post )
			|| has_block( 'ekmusta/wholesale-registration', $post )
			|| has_block( 'ekmusta/wholesale-matrix', $post )
			|| str_contains( (string) $post->post_content, self::PATTERN )
			|| Shortcodes::in_content( (string) $post->post_content );
	}

	private static function is_wholesale_account_page(): bool {
		return function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'wholesale-dashboard' );
	}

	/**
	 * The full-width layout class is only added to pages that hold the wholesale
	 * catalogue. Everything else on the site is left to the theme.
	 */
	public function add_body_class( array $classes ): array {
		$post = get_post();
		$wide = is_singular() && $post && (
			str_contains( (string) $post->post_content, self::PATTERN )
			|| has_shortcode( (string) $post->post_content, 'ekmusta_catalog' )
		);

		if ( apply_filters( 'ekmusta_force_fullwidth', $wide ) ) {
			$classes[] = 'ekmusta-page';
		}

		// For approved buyers the order grid replaces the standard add-to-cart form, so there is one way to order.
		if ( $this->grid_replaces_cart_form() ) {
			$classes[] = 'ekmusta-grid-replaces-cart';
		}

		return $classes;
	}

	private function grid_replaces_cart_form(): bool {
		if ( ! function_exists( 'is_product' ) || ! is_product() || ! Settings::get( 'show_matrix_on_product' ) ) {
			return false;
		}
		if ( ! Buyer::can_order( get_current_user_id() ) ) {
			return false;
		}
		$product = wc_get_product( get_queried_object_id() );
		$replace = $product && $product->is_purchasable() && $product->is_in_stock() && ( $product->is_type( 'simple' ) || $product->is_type( 'variable' ) );

		return (bool) apply_filters( 'ekmusta_grid_replaces_cart_form', $replace, $product );
	}

	public function enqueue_compat_styles(): void {
		$needed = self::page_has_wholesale_blocks()
			|| self::is_wholesale_account_page()
			|| ( function_exists( 'is_product' ) && is_product() && Settings::get( 'show_matrix_on_product' ) );

		if ( ! apply_filters( 'ekmusta_enqueue_compat_styles', $needed ) ) {
			return;
		}

		$post = is_singular() ? get_post() : null;
		if ( $post && Shortcodes::in_content( (string) $post->post_content ) ) {
			self::preload_blocks( Shortcodes::BLOCKS );
		}

		self::load_compat_styles();
	}

	/**
	 * Enqueues the scripts and styles of the given blocks before the page head
	 * is printed. Needed when content is rendered after wp_head (page builders,
	 * classic templates on block themes): the import map for block script
	 * modules is printed in the head, so modules added later would not load.
	 *
	 * @param string[] $block_names
	 */
	public static function preload_blocks( array $block_names ): void {
		$registry = \WP_Block_Type_Registry::get_instance();
		foreach ( $block_names as $name ) {
			$type = $registry->get_registered( $name );
			if ( ! $type ) {
				continue;
			}
			foreach ( (array) ( $type->view_script_module_ids ?? [] ) as $module_id ) {
				wp_enqueue_script_module( $module_id );
			}
			foreach ( (array) ( $type->view_script_handles ?? [] ) as $handle ) {
				wp_enqueue_script( $handle );
			}
			foreach ( array_merge( (array) ( $type->style_handles ?? [] ), (array) ( $type->view_style_handles ?? [] ) ) as $handle ) {
				wp_enqueue_style( $handle );
			}
		}
		self::load_compat_styles();
	}

	/**
	 * Loads the layout and appearance styles. Also called by the shortcodes,
	 * because page builders keep their content where a page check cannot see it.
	 */
	public static function load_compat_styles(): void {
		if ( wp_style_is( 'ekmusta-compat', 'enqueued' ) || wp_style_is( 'ekmusta-compat', 'done' ) ) {
			return;
		}

		wp_enqueue_style(
			'ekmusta-compat',
			plugins_url( 'assets/compat.css', PLUGIN_FILE ),
			[],
			VERSION
		);

		wp_add_inline_style( 'ekmusta-compat', self::appearance_css() );

		// Themes without these palette colours get defaults, on the plugin's own elements only.
		$has_brand = false;
		foreach ( (array) wp_get_global_settings( [ 'color', 'palette', 'theme' ] ) as $color ) {
			if ( is_array( $color ) && 'brand' === ( $color['slug'] ?? '' ) ) {
				$has_brand = true;
				break;
			}
		}
		if ( ! $has_brand ) {
			wp_add_inline_style(
				'ekmusta-compat',
				implode( ',', self::WRAPPERS ) . '{--wp--preset--color--brand:#2563eb;--wp--preset--color--contrast:#09090b;--wp--preset--color--muted:#64748b;--wp--preset--color--subtle:#e2e8f0;--wp--preset--color--base:#ffffff;}'
			);
		}
	}

	/**
	 * Readable text colour (white or near-black) on a hex background.
	 */
	public static function ink_for( string $hex ): string {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$channel = static function ( string $pair ): float {
			$c = hexdec( $pair ) / 255;
			return $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
		};
		$luminance = 0.2126 * $channel( substr( $hex, 0, 2 ) ) + 0.7152 * $channel( substr( $hex, 2, 2 ) ) + 0.0722 * $channel( substr( $hex, 4, 2 ) );

		// White text whenever it reaches 3:1 (bold button labels; matches how brand buttons are usually built),
		// otherwise dark ink. Mid-tone brand colours such as orange or teal keep white labels.
		return ( 1.05 / ( $luminance + 0.05 ) ) >= 3.0 ? '#ffffff' : '#0f172a';
	}

	/**
	 * CSS variables for Ekmusta's colours: the Charcoal style.
	 */
	public static function appearance_css(): string {
		$vars = [
			'--ekmusta-brand'     => Settings::DEFAULT_ACCENT,
			'--ekmusta-brand-ink' => self::ink_for( Settings::DEFAULT_ACCENT ),
		];

		/**
		 * Filter the CSS variables for Ekmusta's colours.
		 *
		 * @param array $vars CSS custom properties, name => value.
		 */
		$vars = (array) apply_filters( 'ekmusta_appearance_vars', $vars );

		$css = '';
		foreach ( $vars as $name => $value ) {
			$css .= $name . ':' . $value . ';';
		}
		return '' !== $css ? ':root{' . $css . '}' : '';
	}

	private function should_show_matrix_on_product(): bool {
		if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() || $this->matrix_rendered_on_single ) {
			return false;
		}

		if ( ! Settings::get( 'show_matrix_on_product' ) ) {
			return false;
		}

		// Shoppers who cannot order wholesale only see the invitation when it is switched on and has somewhere to go.
		if ( ! Buyer::can_order( get_current_user_id() ) ) {
			return (bool) Settings::get( 'show_guest_notice' ) && '' !== Settings::apply_url();
		}

		return true;
	}

	public function append_matrix_to_product_block( string $block_content ): string {
		if ( ! $this->should_show_matrix_on_product() ) {
			return $block_content;
		}

		$this->matrix_rendered_on_single = true;
		return $block_content . '<div class="ekmusta-single-product-matrix">' . do_blocks( '<!-- wp:ekmusta/wholesale-matrix /-->' ) . '</div>';
	}

	public function render_classic_single_product_matrix(): void {
		if ( ! $this->should_show_matrix_on_product() ) {
			return;
		}

		$this->matrix_rendered_on_single = true;
		// Block output is escaped by the block's own render template.
		echo '<div class="ekmusta-single-product-matrix">' . do_blocks( '<!-- wp:ekmusta/wholesale-matrix /-->' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/**
	 * Registers the catalogue pattern when the Catalyst B2B theme (which ships it) is not active.
	 */
	public function register_fallback_catalog_pattern(): void {
		if ( \WP_Block_Patterns_Registry::get_instance()->is_registered( self::PATTERN ) ) {
			return;
		}

		$pattern_file = plugin_dir_path( PLUGIN_FILE ) . 'templates/wholesale-catalog-pattern.php';
		if ( ! file_exists( $pattern_file ) ) {
			return;
		}

		ob_start();
		include $pattern_file;
		$content = (string) ob_get_clean();

		register_block_pattern( self::PATTERN, [
			'title'       => __( 'Wholesale catalogue', 'ekmusta' ),
			'description' => __( 'Product list with a wholesale order grid on every row.', 'ekmusta' ),
			'categories'  => [ 'woocommerce' ],
			'content'     => $content,
		] );
	}

	public function register_ekmusta_block_bindings(): void {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}

		register_block_bindings_source( 'ekmusta/product-data', [
			'label'              => __( 'B2B product data', 'ekmusta' ),
			'get_value_callback' => [ $this, 'get_bound_product_value' ],
			'uses_context'       => [ 'postId', 'postType' ],
		] );
	}

	/**
	 * Add a class to the bound stock line so themes can colour it: ekmusta-stock--out, --backorder or --in.
	 */
	public function mark_stock_state( string $html, array $block, $instance ): string {
		if ( 'stock' !== ( $block['attrs']['metadata']['bindings']['content']['args']['key'] ?? '' ) || '' === trim( wp_strip_all_tags( $html ) ) ) {
			return $html;
		}
		$post_id = (int) ( $instance->context['postId'] ?? get_the_ID() );
		$product = ( $post_id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $post_id ) : null;
		if ( ! $product ) {
			return $html;
		}
		$state = ! $product->is_in_stock() ? 'out' : ( $product->is_on_backorder() ? 'backorder' : 'in' );
		$tags  = new \WP_HTML_Tag_Processor( $html );
		if ( $tags->next_tag( 'p' ) ) {
			$tags->add_class( 'ekmusta-stock ekmusta-stock--' . $state );
			return $tags->get_updated_html();
		}
		return $html;
	}

	/**
	 * Values come straight from the product. Nothing is shown when the store has no data.
	 */
	public function get_bound_product_value( array $source_args, $block_instance ): string {
		$post_id = (int) ( $block_instance->context['postId'] ?? get_the_ID() );
		$product = ( $post_id && function_exists( 'wc_get_product' ) ) ? wc_get_product( $post_id ) : null;
		if ( ! $product ) {
			return '';
		}

		switch ( $source_args['key'] ?? '' ) {
			case 'sku':
				$sku = (string) $product->get_sku();
				/* translators: %s: product SKU */
				return '' !== $sku ? sprintf( __( 'SKU: %s', 'ekmusta' ), $sku ) : '';

			case 'stock':
				if ( ! $product->is_in_stock() ) {
					return __( 'Out of stock', 'ekmusta' );
				}
				if ( $product->is_on_backorder() ) {
					return __( 'Available on backorder', 'ekmusta' );
				}
				$quantity = $product->managing_stock() ? $product->get_stock_quantity() : null;
				return null !== $quantity
					/* translators: %d: units in stock */
					? sprintf( _n( '%d in stock', '%d in stock', (int) $quantity, 'ekmusta' ), (int) $quantity )
					: __( 'In stock', 'ekmusta' );

			case 'moq':
				$moq = MinimumOrder::effective_for_product( $post_id );
				/* translators: %d: minimum order quantity */
				return $moq > 1 ? sprintf( __( 'Minimum order: %d units', 'ekmusta' ), $moq ) : '';
		}

		return '';
	}
}
