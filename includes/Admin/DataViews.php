<?php
declare(strict_types=1);

namespace Ekmusta\Admin;

use Ekmusta\Buyer;
use Ekmusta\Settings;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_User_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screen (accounts and settings) and its REST endpoints.
 */
final class DataViews {
	private const PAGE_SLUG = 'ekmusta';

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'register_admin_page' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( \Ekmusta\PLUGIN_FILE ), [ $this, 'add_plugin_action_links' ] );
	}

	public function add_plugin_action_links( array $links ): array {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) . '">' . esc_html__( 'Settings', 'ekmusta' ) . '</a>'
		);
		return $links;
	}

	public function register_admin_page(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Ekmusta', 'ekmusta' ),
			__( 'Ekmusta', 'ekmusta' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			[ $this, 'render_mount_node' ]
		);
	}

	public function render_mount_node(): void {
		echo '<div id="ekmusta-dataviews-admin-root" class="ekmusta-admin-wrap"></div>';
	}

	public function enqueue_assets( string $hook ): void {
		if ( ! str_ends_with( $hook, '_page_' . self::PAGE_SLUG ) ) {
			return;
		}

		$asset_file = plugin_dir_path( \Ekmusta\PLUGIN_FILE ) . 'build/admin/index.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = include $asset_file;
		$deps  = $asset['dependencies'];

		// Pro screens register their tabs before the admin app starts.
		$extensions = (array) apply_filters( 'ekmusta_admin_script_handles', [] );
		$deps       = array_merge( $deps, $extensions, [ 'wp-hooks' ] );

		wp_enqueue_script(
			'ekmusta-admin-dataviews',
			plugins_url( 'build/admin/index.js', \Ekmusta\PLUGIN_FILE ),
			$deps,
			$asset['version'],
			true
		);
		wp_set_script_translations( 'ekmusta-admin-dataviews', 'ekmusta', plugin_dir_path( \Ekmusta\PLUGIN_FILE ) . 'languages' );

		$pages = [];
		foreach ( get_pages( [ 'post_status' => 'publish', 'number' => 300 ] ) as $page ) {
			$pages[] = [
				'id'    => (int) $page->ID,
				'title' => '' !== $page->post_title ? $page->post_title : '#' . $page->ID,
				'url'   => esc_url_raw( get_permalink( $page ) ),
			];
		}

		wp_localize_script( 'ekmusta-admin-dataviews', 'ekmustaAdminConfig', [
			'pages'      => $pages,
			'myAccUrl'   => esc_url_raw( wc_get_account_endpoint_url( 'wholesale-dashboard' ) ),
			'tierColors' => Settings::TIER_COLORS,
			'version'    => \Ekmusta\VERSION,
			'isPro'      => \Ekmusta\Edition::is_pro(),
			'upgradeUrl' => \Ekmusta\Edition::upgrade_url(),
			'categories' => $this->categories(),
			'gateways'   => $this->gateways(),
			'shipping'   => $this->shipping_methods(),
			'currency'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
		] );

		wp_enqueue_style( 'wp-components' );
		wp_enqueue_style(
			'ekmusta-admin-dataviews-style',
			plugins_url( 'build/admin/style-index.css', \Ekmusta\PLUGIN_FILE ),
			[ 'wp-components' ],
			$asset['version']
		);
		wp_enqueue_style(
			'ekmusta-admin-settings',
			plugins_url( 'build/admin/index.css', \Ekmusta\PLUGIN_FILE ),
			[ 'ekmusta-admin-dataviews-style' ],
			$asset['version']
		);
	}

	public function register_rest_routes(): void {
		$can_manage = static fn(): bool => current_user_can( 'manage_woocommerce' );

		register_rest_route( 'ekmusta/v1', '/accounts', [
			[
				'methods'             => 'GET',
				'callback'            => [ $this, 'get_wholesale_accounts' ],
				'permission_callback' => $can_manage,
				'args'                => [
					'page'     => [ 'type' => 'integer', 'default' => 1, 'minimum' => 1 ],
					'per_page' => [ 'type' => 'integer', 'default' => 100, 'minimum' => 1, 'maximum' => 200 ],
					'search'   => [ 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ],
					'status'   => [ 'type' => 'string', 'default' => '', 'enum' => array_merge( [ '' ], Buyer::STATUSES ) ],
				],
			],
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'update_wholesale_accounts' ],
				'permission_callback' => $can_manage,
				'args'                => [
					'ids'    => [
						'required' => true,
						'type'     => 'array',
						'items'    => [ 'type' => 'integer' ],
						'maxItems' => 200,
					],
					'status' => [ 'type' => 'string', 'enum' => Buyer::STATUSES ],
					'tier'   => [ 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ],
				],
			],
		] );

		register_rest_route( 'ekmusta/v1', '/insights', [
			'methods'             => 'GET',
			'callback'            => [ $this, 'get_insights' ],
			'permission_callback' => $can_manage,
		] );

		register_rest_route( 'ekmusta/v1', '/settings', [
			[
				'methods'             => 'GET',
				'callback'            => static fn(): WP_REST_Response => new WP_REST_Response( array_merge( Settings::all(), [ 'tiers' => Settings::tiers() ] ), 200 ),
				'permission_callback' => $can_manage,
			],
			[
				'methods'             => 'POST',
				'callback'            => static fn( WP_REST_Request $request ): WP_REST_Response => new WP_REST_Response( array_merge( Settings::update( (array) $request->get_json_params() ), [ 'tiers' => Settings::tiers() ] ), 200 ),
				'permission_callback' => $can_manage,
			],
		] );
	}

	/**
	 * Only users who applied for a wholesale account, paged.
	 */
	public function get_wholesale_accounts( WP_REST_Request $request ): WP_REST_Response {
		$per_page = (int) $request->get_param( 'per_page' );
		$page     = (int) $request->get_param( 'page' );
		$search   = (string) $request->get_param( 'search' );
		$status   = (string) $request->get_param( 'status' );

		$status_clause = '' !== $status
			? [ 'key' => Buyer::META_STATUS, 'value' => $status ]
			: [ 'key' => Buyer::META_STATUS, 'compare' => 'EXISTS' ];

		$args = [
			'number'      => $per_page,
			'paged'       => $page,
			'orderby'     => 'registered',
			'order'       => 'DESC',
			'count_total' => true,
			'meta_query'  => [ $status_clause ], // phpcs:ignore WordPress.DB.SlowDBQuery
		];

		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = [ 'user_login', 'user_email', 'display_name' ];
		}

		$query     = new WP_User_Query( $args );
		$discounts = Settings::tier_discounts();

		$accounts = [];
		foreach ( $query->get_results() as $user ) {
			$user_id    = (int) $user->ID;
			$tier       = Buyer::tier( $user_id );
			$accounts[] = [
				'id'           => $user_id,
				'username'     => $user->user_login,
				'company_name' => Buyer::company( $user_id ),
				'email'        => $user->user_email,
				'status'       => Buyer::status( $user_id ) ?: 'pending',
				'tier'         => $tier,
				'tier_label'   => Settings::tier_label( $tier ),
				'discount_pct' => (int) ( $discounts[ $tier ] ?? 0 ),
				'tax_id'       => (string) get_user_meta( $user_id, Buyer::META_TAX_ID, true ),
				'registered'   => mysql_to_rfc3339( $user->user_registered ),
			];
		}

		$total    = (int) $query->get_total();
		$response = new WP_REST_Response( $accounts, 200 );
		$response->header( 'X-WP-Total', (string) $total );
		$response->header( 'X-WP-TotalPages', (string) max( 1, (int) ceil( $total / $per_page ) ) );

		return $response;
	}

	public function update_wholesale_accounts( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$ids    = array_filter( array_map( 'absint', (array) $request->get_param( 'ids' ) ) );
		$status = (string) ( $request->get_param( 'status' ) ?? '' );
		$tier   = (string) ( $request->get_param( 'tier' ) ?? '' );

		if ( '' === $status && '' === $tier ) {
			return new WP_Error( 'ekmusta_nothing_to_update', __( 'Choose a status or a tier to apply.', 'ekmusta' ), [ 'status' => 400 ] );
		}

		if ( '' !== $tier && ! isset( Settings::tier_discounts()[ $tier ] ) ) {
			return new WP_Error( 'ekmusta_invalid_tier', __( 'That pricing tier does not exist.', 'ekmusta' ), [ 'status' => 400 ] );
		}

		$updated = [];
		foreach ( $ids as $user_id ) {
			// Only accounts that applied can be managed here.
			if ( '' === Buyer::status( $user_id ) ) {
				continue;
			}
			if ( '' !== $tier ) {
				Buyer::set_tier( $user_id, $tier );
			}
			if ( '' !== $status ) {
				Buyer::set_status( $user_id, $status );
			}
			$updated[] = $user_id;
		}

		return new WP_REST_Response( [ 'updated' => $updated ], 200 );
	}

	private function categories(): array {
		$terms = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 500 ] );
		if ( is_wp_error( $terms ) ) {
			return [];
		}
		$out = [];
		foreach ( $terms as $term ) {
			$depth = count( get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) );
			$out[] = [ 'id' => (int) $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ), 'depth' => $depth, 'count' => (int) $term->count ];
		}
		return $out;
	}

	private function gateways(): array {
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return [];
		}
		$out = [];
		foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gateway ) {
			$out[] = [
				'id'      => (string) $id,
				'title'   => wp_strip_all_tags( (string) ( $gateway->get_method_title() ?: $gateway->get_title() ) ),
				'enabled' => 'yes' === $gateway->enabled,
			];
		}
		return $out;
	}

	private function shipping_methods(): array {
		if ( ! function_exists( 'WC' ) || ! WC()->shipping() ) {
			return [];
		}
		$out = [];
		foreach ( WC()->shipping()->get_shipping_methods() as $id => $method ) {
			$out[] = [ 'id' => (string) $id, 'title' => wp_strip_all_tags( (string) $method->get_method_title() ) ];
		}
		return $out;
	}

	/**
	 * Wholesale sales in the last 30 days, with the previous 30 days for comparison.
	 */
	public function get_insights(): WP_REST_Response {
		$buyers = get_users( [
			'fields'     => 'ID',
			'meta_key'   => \Ekmusta\Buyer::META_STATUS, // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => 'approved', // phpcs:ignore WordPress.DB.SlowDBQuery
			'number'     => 2000,
		] );
		$buyers = array_map( 'intval', $buyers );
		$out    = [ 'revenue' => 0.0, 'orders' => 0, 'previous' => 0.0, 'top' => [], 'byTier' => [] ];
		if ( empty( $buyers ) ) {
			return new WP_REST_Response( $out, 200 );
		}

		$orders = wc_get_orders( [
			'customer_id'  => $buyers,
			'status'       => wc_get_is_paid_statuses(),
			'date_created' => '>' . ( time() - 60 * DAY_IN_SECONDS ),
			'limit'        => 1000,
			'type'         => 'shop_order',
		] );

		$cutoff = time() - 30 * DAY_IN_SECONDS;
		$top    = [];
		foreach ( $orders as $order ) {
			$total   = (float) $order->get_total() - (float) $order->get_total_refunded();
			$created = $order->get_date_created();
			if ( $created && $created->getTimestamp() < $cutoff ) {
				$out['previous'] += $total;
				continue;
			}
			$customer = (int) $order->get_customer_id();
			$out['revenue'] += $total;
			$out['orders']++;
			$top[ $customer ] = ( $top[ $customer ] ?? 0 ) + $total;
			$tier = \Ekmusta\Buyer::tier( $customer );
			$out['byTier'][ $tier ] = ( $out['byTier'][ $tier ] ?? 0 ) + $total;
		}
		arsort( $top );
		foreach ( array_slice( $top, 0, 3, true ) as $customer => $total ) {
			$out['top'][] = [ 'name' => \Ekmusta\Buyer::company( $customer ), 'total' => $total ];
		}
		$out['currency'] = \Ekmusta\Pricing::currency_config();
		return new WP_REST_Response( $out, 200 );
	}
}
