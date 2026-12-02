<?php
declare(strict_types=1);

namespace Ekmusta\Cli;

use Ekmusta\Buyer;
use Ekmusta\MinimumOrder;
use Ekmusta\Settings;
use WP_CLI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SeedCommand {
	private const SAMPLE_PRODUCTS = [
		[
			'name'     => 'Industrial Grade Hydraulic Valve (1/2")',
			'sku'      => 'SKU-1001',
			'price'    => '48.00',
			'stock'    => 450,
			'moq'      => 10,
			'category' => 'Hydraulics & Valves',
		],
		[
			'name'     => 'Stainless Steel Compression Fitting Pack (50ct)',
			'sku'      => 'SKU-1002',
			'price'    => '32.50',
			'stock'    => 1200,
			'moq'      => 20,
			'category' => 'Fittings & Connectors',
		],
		[
			'name'     => 'Heavy-Duty Braided Pressure Hose (25m Roll)',
			'sku'      => 'SKU-1003',
			'price'    => '115.00',
			'stock'    => 85,
			'moq'      => 5,
			'category' => 'Hoses & Tubing',
		],
		[
			'name'     => 'Digital Manifold Pressure Gauge (0-600 PSI)',
			'sku'      => 'SKU-1004',
			'price'    => '189.00',
			'stock'    => 60,
			'moq'      => 4,
			'category' => 'Instrumentation',
		],
		[
			'name'     => 'High-Temp EPDM O-Ring Assortment Kit (400pc)',
			'sku'      => 'SKU-2090',
			'price'    => '24.00',
			'stock'    => 900,
			'moq'      => 25,
			'category' => 'Seals & Gaskets',
		],
		[
			'name'     => '3-Phase Pneumatic Solenoid Actuator',
			'sku'      => 'SKU-3050',
			'price'    => '245.00',
			'stock'    => 32,
			'moq'      => 2,
			'category' => 'Automation',
		],
	];

	private const SAMPLE_ACCOUNTS = [
		[
			'username'     => 'apex_hardware',
			'email'        => 'purchasing@apexhardware.example.com',
			'company_name' => 'Apex Industrial Supply Co.',
			'tax_id'       => '604829104',
			'status'       => 'approved',
			'tier'         => 'platinum',
			'discount'     => 30,
		],
		[
			'username'     => 'summit_builders',
			'email'        => 'orders@summitbuilders.example.com',
			'company_name' => 'Summit Commercial Builders Ltd.',
			'tax_id'       => '301948271',
			'status'       => 'approved',
			'tier'         => 'gold',
			'discount'     => 20,
		],
		[
			'username'     => 'metro_plumbing',
			'email'        => 'buyer@metroplumbing.example.com',
			'company_name' => 'Metro Mechanical & Plumbing',
			'tax_id'       => '902817364',
			'status'       => 'pending',
			'tier'         => 'silver',
			'discount'     => 10,
		],
		[
			'username'     => 'valley_electrical',
			'email'        => 'procurement@valleyelec.example.com',
			'company_name' => 'Valley Electrical Distributors',
			'tax_id'       => '509182736',
			'status'       => 'pending',
			'tier'         => 'silver',
			'discount'     => 10,
		],
		[
			'username'     => 'northstar_logistics',
			'email'        => 'supply@northstar.example.com',
			'company_name' => 'NorthStar Fleet Maintenance',
			'tax_id'       => '701928374',
			'status'       => 'rejected',
			'tier'         => 'silver',
			'discount'     => 10,
		],
	];

	/**
	 * Demo data is only available from WP-CLI. It is never reachable from the browser.
	 */
	public static function register(): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::add_command( 'ekmusta', self::class );
		}
	}

	/**
	 * Populate sample wholesale products, SKUs, and B2B buyer accounts.
	 *
	 * ## OPTIONS
	 *
	 * [--reset]
	 * : Delete previously seeded demo products and accounts before seeding fresh data.
	 *
	 * [--password=<password>]
	 * : Password for the demo buyer accounts. A random one is generated when omitted.
	 *
	 * [--yes]
	 * : Skip the confirmation prompt.
	 *
	 * ## EXAMPLES
	 *
	 *     wp ekmusta seed
	 *     wp ekmusta seed --reset
	 *
	 * @when after_wp_load
	 */
	public function seed( array $args, array $assoc_args ): void {
		$reset = isset( $assoc_args['reset'] );

		if ( ! class_exists( 'WC_Product_Simple' ) ) {
			WP_CLI::error( 'WooCommerce must be active before running `wp ekmusta seed`.' );
		}

		if ( $reset ) {
			WP_CLI::log( 'Cleaning up existing B2B demo data...' );
			self::cleanup_demo_data();
		}

		WP_CLI::confirm( 'This adds demo products, buyer accounts, pages and orders to this site, and sets the front page. Continue?', $assoc_args );

		$password = (string) ( $assoc_args['password'] ?? wp_generate_password( 20, false ) );
		$result   = self::seed_demo_data( $password );

		WP_CLI::success(
			sprintf(
				'Seeded %d wholesale products and %d demo buyer accounts.',
				$result['products_created'],
				$result['users_created']
			)
		);
		if ( $result['users_created'] > 0 ) {
			WP_CLI::log( 'Password for the new demo accounts: ' . $password );
		}
	}

	public static function seed_demo_data( string $password = '' ): array {
		if ( '' === $password ) {
			$password = wp_generate_password( 20, false );
		}

		$products_created = 0;
		$users_created    = 0;

		if ( class_exists( 'WC_Product_Simple' ) ) {
			foreach ( self::SAMPLE_PRODUCTS as $item ) {
				$existing_id = wc_get_product_id_by_sku( $item['sku'] );
				if ( $existing_id > 0 ) {
					$thumb_id = self::ensure_product_thumbnail( $item['sku'], $item['category'] );
					if ( $thumb_id > 0 ) {
						set_post_thumbnail( $existing_id, $thumb_id );
					}
					continue;
				}

				$term = term_exists( $item['category'], 'product_cat' );
				if ( ! $term ) {
					$term = wp_insert_term( $item['category'], 'product_cat' );
				}
				$cat_id = is_array( $term ) ? (int) $term['term_id'] : 0;

				$product = new \WC_Product_Simple();
				$product->set_name( $item['name'] );
				$product->set_sku( $item['sku'] );
				$product->set_regular_price( $item['price'] );
				$product->set_manage_stock( true );
				$product->set_stock_quantity( $item['stock'] );
				$product->set_stock_status( 'instock' );
				$product->set_status( 'publish' );
				$product->set_catalog_visibility( 'visible' );
				$product->set_short_description(
					sprintf( 'Commercial-grade wholesale unit. Minimum Order Quantity: %d units.', $item['moq'] )
				);

				if ( $cat_id > 0 ) {
					$product->set_category_ids( [ $cat_id ] );
				}

				$thumb_id = self::ensure_product_thumbnail( $item['sku'], $item['category'] );
				if ( $thumb_id > 0 ) {
					$product->set_image_id( $thumb_id );
				}

				$product_id = $product->save();

				if ( $product_id > 0 ) {
					update_post_meta( $product_id, MinimumOrder::META_MOQ, $item['moq'] );
					update_post_meta( $product_id, '_ekmusta_is_seeded_demo', 1 );
					$products_created++;
				}
			}
		}

		foreach ( self::SAMPLE_ACCOUNTS as $account ) {
			if ( username_exists( $account['username'] ) || email_exists( $account['email'] ) ) {
				continue;
			}

			$role    = class_exists( 'WooCommerce' ) ? 'customer' : 'subscriber';
			$user_id = wp_insert_user( [
				'user_login'   => $account['username'],
				'user_email'   => $account['email'],
				'user_pass'    => $password,
				'display_name' => $account['company_name'],
				'role'         => $role,
			] );

			if ( ! is_wp_error( $user_id ) ) {
				update_user_meta( $user_id, Buyer::META_COMPANY, $account['company_name'] );
				update_user_meta( $user_id, Buyer::META_TAX_ID, $account['tax_id'] );
				update_user_meta( $user_id, Buyer::META_STATUS, $account['status'] );
				update_user_meta( $user_id, Buyer::META_TIER, $account['tier'] );
				update_user_meta( $user_id, 'billing_company', $account['company_name'] );
				update_user_meta( $user_id, '_ekmusta_is_seeded_demo', 1 );
				$users_created++;
			}
		}

		self::seed_variable_product( $products_created );
		self::configure_admin_demo_user();
		self::ensure_demo_pages();
		self::seed_sample_orders();

		return [
			'products_created' => $products_created,
			'users_created'    => $users_created,
		];
	}

	private static function seed_variable_product( int &$products_created ): void {
		if ( ! class_exists( 'WC_Product_Variable' ) || ! class_exists( 'WC_Product_Variation' ) ) {
			return;
		}

		$existing_var_id = wc_get_product_id_by_sku( 'SKU-4010' );
		if ( $existing_var_id > 0 ) {
			$thumb_id = self::ensure_product_thumbnail( 'SKU-4010', 'Safety & PPE' );
			if ( $thumb_id > 0 ) {
				set_post_thumbnail( $existing_var_id, $thumb_id );
			}
			return;
		}

		$term = term_exists( 'Safety & PPE', 'product_cat' );
		if ( ! $term ) {
			$term = wp_insert_term( 'Safety & PPE', 'product_cat' );
		}
		$cat_id = is_array( $term ) ? (int) $term['term_id'] : 0;

		$variable = new \WC_Product_Variable();
		$variable->set_name( 'Chemical-Resistant Nitrile Gauntlet Gloves (Case of 12 Pairs)' );
		$variable->set_sku( 'SKU-4010' );
		$variable->set_status( 'publish' );
		$variable->set_catalog_visibility( 'visible' );
		$variable->set_short_description( 'Multi-size industrial PPE case pack. Mix and match sizes to meet the 15-case MOQ.' );
		if ( $cat_id > 0 ) {
			$variable->set_category_ids( [ $cat_id ] );
		}

		$thumb_id = self::ensure_product_thumbnail( 'SKU-4010', 'Safety & PPE' );
		if ( $thumb_id > 0 ) {
			$variable->set_image_id( $thumb_id );
		}

		$attribute = new \WC_Product_Attribute();
		$attribute->set_id( 0 );
		$attribute->set_name( 'Size' );
		$attribute->set_options( [ 'Medium (Size 8)', 'Large (Size 9)', 'X-Large (Size 10)' ] );
		$attribute->set_position( 0 );
		$attribute->set_visible( true );
		$attribute->set_variation( true );

		$variable->set_attributes( [ $attribute ] );
		$parent_id = $variable->save();

		if ( ! $parent_id ) {
			return;
		}

		update_post_meta( $parent_id, MinimumOrder::META_MOQ, 15 );
		update_post_meta( $parent_id, '_ekmusta_is_seeded_demo', 1 );

		$variants = [
			[ 'size' => 'Medium (Size 8)',   'sku' => 'SKU-4010-M',  'price' => '64.00', 'stock' => 320 ],
			[ 'size' => 'Large (Size 9)',    'sku' => 'SKU-4010-L',  'price' => '64.00', 'stock' => 540 ],
			[ 'size' => 'X-Large (Size 10)', 'sku' => 'SKU-4010-XL', 'price' => '68.00', 'stock' => 210 ],
		];

		foreach ( $variants as $v ) {
			$variation = new \WC_Product_Variation();
			$variation->set_parent_id( $parent_id );
			$variation->set_attributes( [ 'size' => $v['size'] ] );
			$variation->set_sku( $v['sku'] );
			$variation->set_regular_price( $v['price'] );
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( $v['stock'] );
			$variation->set_stock_status( 'instock' );
			$variation->set_status( 'publish' );
			$variation_id = $variation->save();
			if ( $variation_id ) {
				update_post_meta( $variation_id, '_ekmusta_is_seeded_demo', 1 );
			}
		}

		\WC_Product_Variable::sync( $parent_id );
		$products_created++;
	}

	private static function configure_admin_demo_user(): void {
		$admin = get_user_by( 'login', 'admin' );
		if ( ! $admin ) {
			$admins = get_users( [ 'role' => 'administrator', 'number' => 1 ] );
			$admin  = $admins[0] ?? null;
		}
		if ( ! $admin ) {
			return;
		}

		$admin_id = (int) $admin->ID;
		if ( ! get_user_meta( $admin_id, Buyer::META_COMPANY, true ) ) {
			update_user_meta( $admin_id, Buyer::META_COMPANY, 'Catalyst Industrial Supply HQ' );
			update_user_meta( $admin_id, Buyer::META_TAX_ID, '104928371' );
			update_user_meta( $admin_id, Buyer::META_STATUS, 'approved' );
			update_user_meta( $admin_id, Buyer::META_TIER, 'platinum' );
			update_user_meta( $admin_id, '_ekmusta_is_seeded_demo_admin', 1 );
		}
	}

	private static function seed_sample_orders(): void {
		if ( ! function_exists( 'wc_create_order' ) || get_option( '_ekmusta_demo_orders_seeded' ) ) {
			return;
		}

		$sku1 = wc_get_product_id_by_sku( 'SKU-1001' );
		$sku2 = wc_get_product_id_by_sku( 'SKU-1002' );
		$sku3 = wc_get_product_id_by_sku( 'SKU-1004' );

		$prod1 = $sku1 ? wc_get_product( $sku1 ) : null;
		$prod2 = $sku2 ? wc_get_product( $sku2 ) : null;
		$prod3 = $sku3 ? wc_get_product( $sku3 ) : null;

		if ( ! $prod1 || ! $prod2 ) {
			return;
		}

		$target_Logins = [ 'admin', 'apex_hardware', 'summit_builders' ];
		foreach ( $target_Logins as $login ) {
			$user = get_user_by( 'login', $login );
			if ( ! $user ) {
				continue;
			}

			$order = wc_create_order( [
				'customer_id' => $user->ID,
				'status'      => 'completed',
			] );

			if ( is_wp_error( $order ) ) {
				continue;
			}

			$order->add_product( $prod1, 15 );
			$order->add_product( $prod2, 25 );
			if ( $prod3 ) {
				$order->add_product( $prod3, 5 );
			}

			$order->set_billing_company( (string) get_user_meta( $user->ID, '_ekmusta_company_name', true ) );
			$order->set_billing_email( $user->user_email );
			$order->calculate_totals();
			$order->save();
		}

		update_option( '_ekmusta_demo_orders_seeded', 1 );
	}

	public static function cleanup_demo_data(): void {
		$product_ids = get_posts( [
			'post_type'      => [ 'product', 'product_variation' ],
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_ekmusta_is_seeded_demo',
			'meta_value'     => 1,
		] );

		foreach ( $product_ids as $id ) {
			wp_delete_post( (int) $id, true );
		}

		delete_option( '_ekmusta_demo_orders_seeded' );

		require_once ABSPATH . 'wp-admin/includes/user.php';
		$user_ids = get_users( [
			'fields'     => 'ID',
			'meta_key'   => '_ekmusta_is_seeded_demo',
			'meta_value' => 1,
		] );

		foreach ( $user_ids as $user_id ) {
			wp_delete_user( (int) $user_id );
		}

		foreach ( get_users( [ 'fields' => 'ID', 'meta_key' => '_ekmusta_is_seeded_demo_admin', 'meta_value' => 1 ] ) as $admin_id ) {
			foreach ( [ Buyer::META_COMPANY, Buyer::META_TAX_ID, Buyer::META_STATUS, Buyer::META_TIER, '_ekmusta_is_seeded_demo_admin' ] as $meta_key ) {
				delete_user_meta( (int) $admin_id, $meta_key );
			}
		}
	}

	private static function ensure_demo_pages(): void {
		$portal_page = get_page_by_path( 'wholesale-portal' );
		if ( ! $portal_page ) {
			// The Order by SKU box is a Pro block; the free edition gets the catalogue only.
			$is_pro    = \Ekmusta\Edition::is_pro();
			$portal_id = wp_insert_post( [
				'post_title'   => $is_pro ? 'Wholesale Quick-Order Portal' : 'Wholesale Catalogue',
				'post_name'    => 'wholesale-portal',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => ( $is_pro ? '<!-- wp:ekmusta/sku-importer /--><!-- wp:spacer {"height":"32px"} --><div style="height:32px" aria-hidden="true" class="wp-block-spacer"></div><!-- /wp:spacer -->' : '' ) . '<!-- wp:pattern {"slug":"ekmusta/wholesale-catalog"} /-->',
			] );
		} else {
			$portal_id = (int) $portal_page->ID;
		}

		if ( $portal_id > 0 && ! is_wp_error( $portal_id ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $portal_id );
		}

		$apply_page = get_page_by_path( 'wholesale-apply' );
		$apply_id   = $apply_page ? (int) $apply_page->ID : 0;
		if ( ! $apply_id ) {
			$apply_id = (int) wp_insert_post( [
				'post_title'   => 'Apply for a Wholesale Account',
				'post_name'    => 'wholesale-apply',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '<!-- wp:ekmusta/wholesale-registration /-->',
			] );
		}

		Settings::update( [
			'portal_page_id' => is_wp_error( $portal_id ) ? 0 : (int) $portal_id,
			'apply_page_id'  => $apply_id,
		] );
	}

	private static function ensure_product_thumbnail( string $sku, string $category ): int {
		$existing = get_posts( [
			'post_type'      => 'attachment',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_ekmusta_thumb_sku',
			'meta_value'     => $sku,
		] );

		if ( ! empty( $existing ) ) {
			return (int) $existing[0];
		}

		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			return (int) get_option( 'woocommerce_placeholder_image', 0 );
		}

		$upload_dir = wp_upload_dir();
		if ( ! empty( $upload_dir['error'] ) ) {
			return (int) get_option( 'woocommerce_placeholder_image', 0 );
		}

		$palette = [
			'SKU-1001' => [ 30, 64, 175 ],
			'SKU-1002' => [ 15, 118, 110 ],
			'SKU-1003' => [ 109, 40, 217 ],
			'SKU-1004' => [ 180, 83, 9 ],
			'SKU-2090' => [ 190, 18, 60 ],
			'SKU-3050' => [ 21, 128, 61 ],
			'SKU-4010' => [ 3, 105, 161 ],
		];

		$rgb = $palette[ $sku ] ?? [ 37, 99, 235 ];
		$img = imagecreatetruecolor( 320, 320 );
		$bg  = imagecolorallocate( $img, $rgb[0], $rgb[1], $rgb[2] );
		$wht = imagecolorallocate( $img, 255, 255, 255 );
		$mut = imagecolorallocate( $img, 219, 234, 254 );

		imagefilledrectangle( $img, 0, 0, 320, 320, $bg );
		imagerectangle( $img, 18, 18, 302, 302, $mut );
		imagefilledrectangle( $img, 40, 115, 280, 175, $wht );
		imagestring( $img, 5, 95, 137, $sku, $bg );
		imagestring( $img, 3, 55, 205, strtoupper( substr( $category, 0, 22 ) ), $wht );
		imagestring( $img, 2, 85, 260, 'INDUSTRIAL WHOLESALE', $mut );

		$filename = 'ekmusta-' . strtolower( sanitize_file_name( $sku ) ) . '.png';
		$filepath = trailingslashit( $upload_dir['path'] ) . $filename;
		imagepng( $img, $filepath );

		$attachment_id = wp_insert_attachment( [
			'guid'           => trailingslashit( $upload_dir['url'] ) . $filename,
			'post_mime_type' => 'image/png',
			'post_title'     => $sku . ' Thumbnail',
			'post_content'   => '',
			'post_status'    => 'inherit',
		], $filepath );

		if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
			return (int) get_option( 'woocommerce_placeholder_image', 0 );
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';
		$attach_data = wp_generate_attachment_metadata( $attachment_id, $filepath );
		wp_update_attachment_metadata( $attachment_id, $attach_data );
		update_post_meta( $attachment_id, '_ekmusta_thumb_sku', $sku );
		update_post_meta( $attachment_id, '_ekmusta_is_seeded_demo', 1 );

		return (int) $attachment_id;
	}
}
