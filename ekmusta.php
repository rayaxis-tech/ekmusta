<?php
/**
 * Plugin Name:       Ekmusta – Wholesale & B2B for WooCommerce
 * Plugin URI:        https://ekmusta.com/
 * Description:       Wholesale accounts, tier pricing, minimum order quantities and fast bulk ordering for WooCommerce, built on blocks.
 * Version:           1.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Rayaxis Technologies
 * Author URI:        https://www.rayaxis.com/
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       ekmusta
 * Domain Path:       /languages
 * WC requires at least: 9.0
 * WC tested up to:      11.3
 *
 * @fs_premium_only /includes/Pro/, /build/blocks/sku-importer/, /build/account/, /build/catalog/, /templates/blocks/sku-importer.php, /templates/myaccount-wholesale.php, /src/blocks/sku-importer/, /src/account/, /src/catalog/, /build/settings-pro/, /src/settings-pro/
 */

declare(strict_types=1);

namespace Ekmusta;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Free (folder ekmusta/) and Pro (folder ekmusta-premium/) can both be installed,
// for example while a customer upgrades. Only one copy may load: if the other
// one is already loaded, hand this file to Freemius and stop. Freemius then
// switches to the right copy (Pro deactivates Free) and settings stay as they are.
if ( class_exists( __NAMESPACE__ . '\Licensing', false ) ) {
	$ekmusta_fs = Licensing::sdk();
	if ( is_object( $ekmusta_fs ) && method_exists( $ekmusta_fs, 'set_basename' ) ) {
		$ekmusta_fs->set_basename( is_file( __DIR__ . '/includes/Pro/Plugin.php' ), __FILE__ );
	}
	return;
}

const VERSION     = '1.0.0';
const PLUGIN_FILE = __FILE__;

require_once __DIR__ . '/includes/Licensing.php';
require_once __DIR__ . '/includes/Uninstaller.php';
require_once __DIR__ . '/includes/Edition.php';
require_once __DIR__ . '/includes/Settings.php';
require_once __DIR__ . '/includes/Templates.php';
require_once __DIR__ . '/includes/Buyer.php';
require_once __DIR__ . '/includes/Pricing.php';
require_once __DIR__ . '/includes/MinimumOrder.php';
require_once __DIR__ . '/includes/Setup.php';
require_once __DIR__ . '/includes/CatalogView.php';
require_once __DIR__ . '/includes/Shortcodes.php';
require_once __DIR__ . '/includes/Integrations/Elementor.php';
require_once __DIR__ . '/includes/Admin/DataViews.php';
require_once __DIR__ . '/includes/Admin/ProductMeta.php';
require_once __DIR__ . '/includes/Api/CartSession.php';
require_once __DIR__ . '/includes/Api/Cart.php';
require_once __DIR__ . '/includes/Api/Registration.php';
require_once __DIR__ . '/includes/Notifications/EmailHandler.php';
require_once __DIR__ . '/includes/Cli/SeedCommand.php';
require_once __DIR__ . '/includes/Bootstrap.php';

// Pro code (includes/Pro/). Not part of the free edition.
if ( is_file( __DIR__ . '/includes/Pro/Plugin.php' ) ) {
	require_once __DIR__ . '/includes/Pro/Plugin.php';
}

// Freemius has to start while plugins load, before plugins_loaded.
Licensing::sdk();

add_action( 'before_woocommerce_init', static function (): void {
	if ( class_exists( FeaturesUtil::class ) ) {
		FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

register_activation_hook( __FILE__, static function (): void {
	if ( class_exists( Pro\WholesaleDashboard::class ) ) {
		add_rewrite_endpoint( Pro\WholesaleDashboard::ENDPOINT, EP_ROOT | EP_PAGES );
	}
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, static function (): void {
	flush_rewrite_rules();
} );

add_action( 'plugins_loaded', [ Bootstrap::class, 'init' ] );
