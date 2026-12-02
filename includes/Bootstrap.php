<?php
declare(strict_types=1);

namespace Ekmusta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Starts the plugin on plugins_loaded: blocks, pricing, minimums, admin and Pro.
 */
final class Bootstrap {
	public static function init(): void {
		// Translations load automatically (WordPress 4.6+ just-in-time loading).

		// "Requires Plugins" covers normal installs; this covers WooCommerce being removed by hand.
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', [ self::class, 'missing_woocommerce_notice' ] );
			return;
		}

		add_action( 'init', [ self::class, 'register_blocks' ] );

		new Pricing();
		new MinimumOrder();
		new Setup();
		new CatalogView();
		Shortcodes::register();
		Integrations\Elementor::register();
		new Admin\DataViews();
		new Admin\ProductMeta();
		new Api\Cart();
		new Api\Registration();
		new Notifications\EmailHandler();

		if ( Edition::is_pro() ) {
			Pro\Plugin::boot();
		}

		Cli\SeedCommand::register();
	}

	public static function register_blocks(): void {
		$blocks = [ 'wholesale-matrix', 'wholesale-registration' ];
		if ( Edition::is_pro() ) {
			$blocks = array_merge( $blocks, Pro\Plugin::BLOCKS );
		}

		foreach ( $blocks as $block_slug ) {
			$block_path = dirname( PLUGIN_FILE ) . '/build/blocks/' . $block_slug;
			if ( file_exists( $block_path . '/block.json' ) ) {
				register_block_type( $block_path );
			}
		}
	}

	public static function missing_woocommerce_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Ekmusta needs WooCommerce to be installed and active.', 'ekmusta' ) . '</p></div>';
	}
}
