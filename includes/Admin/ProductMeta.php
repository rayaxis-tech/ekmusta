<?php
declare(strict_types=1);

namespace Ekmusta\Admin;

use Ekmusta\MinimumOrder;
use Ekmusta\Pricing;
use Ekmusta\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product fields: wholesale minimum quantity and fixed wholesale prices per tier.
 */
final class ProductMeta {
	public function __construct() {
		add_action( 'init', [ $this, 'register_product_moq_meta' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'enqueue_editor_panel' ] );

		add_action( 'woocommerce_product_options_pricing', [ $this, 'render_tier_price_fields' ] );
		add_action( 'woocommerce_product_options_general_product_data', [ $this, 'render_moq_field' ] );
		add_action( 'woocommerce_admin_process_product_object', [ $this, 'save_product_fields' ] );

		add_action( 'woocommerce_variation_options_pricing', [ $this, 'render_variation_tier_price_fields' ], 10, 3 );
		add_action( 'woocommerce_save_product_variation', [ $this, 'save_variation_fields' ], 10, 2 );
	}

	public function register_product_moq_meta(): void {
		register_post_meta( 'product', MinimumOrder::META_MOQ, [
			'type'              => 'integer',
			'description'       => __( 'Minimum order quantity for wholesale buyers.', 'ekmusta' ),
			'single'            => true,
			'default'           => 1,
			'show_in_rest'      => true,
			'sanitize_callback' => static fn( $value ): int => max( 1, absint( $value ) ),
			'auth_callback'     => static fn(): bool => current_user_can( 'edit_products' ),
		] );
	}

	public function enqueue_editor_panel(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}

		$asset_file = plugin_dir_path( \Ekmusta\PLUGIN_FILE ) . 'build/editor/product-moq.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = include $asset_file;

		wp_enqueue_script(
			'ekmusta-product-moq-panel',
			plugins_url( 'build/editor/product-moq.js', \Ekmusta\PLUGIN_FILE ),
			$asset['dependencies'],
			$asset['version'],
			true
		);
		wp_set_script_translations( 'ekmusta-product-moq-panel', 'ekmusta', plugin_dir_path( \Ekmusta\PLUGIN_FILE ) . 'languages' );
	}

	public function render_moq_field(): void {
		woocommerce_wp_text_input( [
			'id'                => MinimumOrder::META_MOQ,
			'label'             => __( 'Wholesale minimum (units)', 'ekmusta' ),
			'desc_tip'          => true,
			'description'       => __( 'Wholesale buyers must order at least this many units of the product, across all its variations. Leave at 1 to use the store-wide minimum.', 'ekmusta' ),
			'type'              => 'number',
			'value'             => max( 1, (int) get_post_meta( (int) get_the_ID(), MinimumOrder::META_MOQ, true ) ),
			'custom_attributes' => [
				'step' => '1',
				'min'  => '1',
			],
		] );
	}

	public function render_tier_price_fields(): void {
		$product_id = (int) get_the_ID();

		foreach ( Settings::tiers() as $tier ) {
			$key = Pricing::META_PRICE_PREFIX . $tier['slug'];
			woocommerce_wp_text_input( [
				'id'          => $key,
				/* translators: 1: tier name, 2: currency symbol */
				'label'       => sprintf( __( '%1$s wholesale price (%2$s)', 'ekmusta' ), $tier['label'], get_woocommerce_currency_symbol() ),
				'data_type'   => 'price',
				'value'       => (string) get_post_meta( $product_id, $key, true ),
				'desc_tip'    => true,
				/* translators: %d: discount percentage */
				'description' => sprintf( __( 'Optional fixed price for this tier. Leave empty to use the tier discount (%d%%).', 'ekmusta' ), $tier['discount'] ),
			] );
		}
	}

	/**
	 * True when the request carries a valid WooCommerce product-save nonce:
	 * the product form's (woocommerce_save_data) or the variations Ajax call's (save-variations).
	 */
	private static function valid_save_nonce(): bool {
		$meta = isset( $_POST['woocommerce_meta_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ) : '';
		if ( '' !== $meta && wp_verify_nonce( $meta, 'woocommerce_save_data' ) ) {
			return true;
		}
		$ajax = isset( $_POST['security'] ) ? sanitize_text_field( wp_unslash( $_POST['security'] ) ) : '';
		return '' !== $ajax && (bool) wp_verify_nonce( $ajax, 'save-variations' );
	}

	public function save_product_fields( \WC_Product $product ): void {
		if ( ! self::valid_save_nonce() || ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}

		// Nonce checked in valid_save_nonce() above.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( isset( $_POST[ MinimumOrder::META_MOQ ] ) ) {
			$product->update_meta_data( MinimumOrder::META_MOQ, max( 1, absint( wp_unslash( $_POST[ MinimumOrder::META_MOQ ] ) ) ) );
		}

		foreach ( Settings::tiers() as $tier ) {
			$key = Pricing::META_PRICE_PREFIX . $tier['slug'];
			if ( isset( $_POST[ $key ] ) ) {
				$this->set_price_meta( $product, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
			}
		}
		// phpcs:enable
	}

	public function render_variation_tier_price_fields( int $loop, array $variation_data, \WP_Post $variation ): void {
		foreach ( Settings::tiers() as $tier ) {
			$key = Pricing::META_PRICE_PREFIX . $tier['slug'];
			woocommerce_wp_text_input( [
				'id'            => $key . '_' . $loop,
				'name'          => 'ekmusta_variation_price[' . $tier['slug'] . '][' . $loop . ']',
				/* translators: 1: tier name, 2: currency symbol */
				'label'         => sprintf( __( '%1$s wholesale price (%2$s)', 'ekmusta' ), $tier['label'], get_woocommerce_currency_symbol() ),
				'data_type'     => 'price',
				'value'         => (string) get_post_meta( $variation->ID, $key, true ),
				'wrapper_class' => 'form-row form-row-first',
				'placeholder'   => __( 'Tier discount', 'ekmusta' ),
			] );
		}
	}

	public function save_variation_fields( int $variation_id, int $loop ): void {
		$variation = wc_get_product( $variation_id );
		if ( ! $variation ) {
			return;
		}

		if ( ! self::valid_save_nonce() || ! current_user_can( 'edit_product', $variation_id ) ) {
			return;
		}

		// Nonce checked in valid_save_nonce() above.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		foreach ( Settings::tiers() as $tier ) {
			if ( isset( $_POST['ekmusta_variation_price'][ $tier['slug'] ][ $loop ] ) ) {
				$this->set_price_meta(
					$variation,
					Pricing::META_PRICE_PREFIX . $tier['slug'],
					sanitize_text_field( wp_unslash( $_POST['ekmusta_variation_price'][ $tier['slug'] ][ $loop ] ) )
				);
			}
		}
		// phpcs:enable

		$variation->save_meta_data();
	}

	private function set_price_meta( \WC_Product $product, string $key, mixed $raw ): void {
		$value = is_scalar( $raw ) ? wc_format_decimal( wc_clean( (string) $raw ) ) : '';

		if ( '' === $value || (float) $value < 0 ) {
			$product->delete_meta_data( $key );
		} else {
			$product->update_meta_data( $key, $value );
		}
	}
}
