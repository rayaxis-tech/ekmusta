<?php
declare(strict_types=1);

namespace Ekmusta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Template loading with theme overrides, the same way WooCommerce does it.
 *
 * To change a layout, copy the file from wp-content/plugins/ekmusta/templates/
 * to wp-content/themes/your-theme/ekmusta/, keeping the folder structure, and
 * edit the copy. Child themes are checked before parent themes.
 *
 * Available templates:
 *   blocks/order-grid.php        Wholesale order grid
 *   blocks/sku-importer.php      Order by SKU / CSV
 *   blocks/application-form.php  Wholesale application form
 *   myaccount-wholesale.php      My Account → Wholesale tab
 */
final class Templates {
	/**
	 * Folder name inside the theme. Filterable.
	 */
	public static function theme_folder(): string {
		return trailingslashit( (string) apply_filters( 'ekmusta_template_path', 'ekmusta' ) );
	}

	/**
	 * Full path of the template to use: the theme's copy if there is one, otherwise the plugin's.
	 */
	public static function locate( string $name ): string {
		$name    = ltrim( str_replace( '..', '', $name ), '/' );
		$default = plugin_dir_path( PLUGIN_FILE ) . 'templates/' . $name;

		$theme_file = locate_template( [ self::theme_folder() . $name ] );
		$path       = '' !== $theme_file ? $theme_file : $default;

		/**
		 * Filter the template path, for example to load templates from another plugin.
		 */
		$path = (string) apply_filters( 'ekmusta_locate_template', $path, $name, $default );

		return is_readable( $path ) ? $path : $default;
	}

	/**
	 * Whether the active theme overrides a template.
	 */
	public static function is_overridden( string $name ): bool {
		return self::locate( $name ) !== plugin_dir_path( PLUGIN_FILE ) . 'templates/' . ltrim( $name, '/' );
	}
}
