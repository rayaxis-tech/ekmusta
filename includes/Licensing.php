<?php
declare(strict_types=1);

namespace Ekmusta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Licence keys and automatic updates through Freemius.
 *
 * The product ID and public key are not secret: they identify the product and
 * ship inside every copy of the plugin. The secret key is never stored here.
 */
final class Licensing {
	private const PRODUCT_ID = '44845';
	private const PUBLIC_KEY = 'pk_83c9dac838fe9155522f0e68475a0';
	private const SLUG       = 'ekmusta';

	private static mixed $instance = null;

	public static function is_configured(): bool {
		return '' !== self::PRODUCT_ID && '' !== self::PUBLIC_KEY;
	}

	/**
	 * @return \Freemius|null
	 */
	public static function sdk(): mixed {
		if ( null !== self::$instance || ! self::is_configured() ) {
			return self::$instance;
		}

		$start = plugin_dir_path( PLUGIN_FILE ) . 'vendor/freemius/wordpress-sdk/start.php';
		if ( ! file_exists( $start ) ) {
			return null;
		}

		require_once $start;

		self::$instance = fs_dynamic_init( [
			'id'                  => self::PRODUCT_ID,
			'slug'                => self::SLUG,
			'type'                => 'plugin',
			'public_key'          => self::PUBLIC_KEY,
			// Freemius sets this to false when it builds the free (WordPress.org) edition.
			'is_premium'          => false,
			'premium_suffix'      => 'Pro',
			'has_premium_version' => true,
			'has_addons'          => false,
			'has_paid_plans'      => true,
			'is_org_compliant'    => true,
			// Licence and account pages sit under WooCommerce → Ekmusta.
			'menu'                => [
				'slug'    => 'ekmusta',
				'support' => false,
				'contact' => false,
				'parent'  => [ 'slug' => 'woocommerce' ],
			],
		] );

		self::$instance->add_action( 'after_uninstall', [ Uninstaller::class, 'run' ] );
		do_action( 'ekmusta_freemius_loaded', self::$instance );

		return self::$instance;
	}
}
