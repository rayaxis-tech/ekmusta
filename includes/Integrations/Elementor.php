<?php
declare(strict_types=1);

namespace Ekmusta\Integrations;

use Ekmusta\Edition;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Native Elementor widgets: a "Ekmusta" category with the order grid,
 * application form, catalogue and (Pro) quick order.
 *
 * The widgets render through the shortcodes, so they show exactly what the
 * blocks show. Nothing here runs unless Elementor is active.
 */
final class Elementor {
	public static function register(): void {
		add_action( 'elementor/elements/categories_registered', [ self::class, 'add_category' ] );
		add_action( 'elementor/widgets/register', [ self::class, 'add_widgets' ] );
		add_action( 'wp_enqueue_scripts', [ self::class, 'preload_assets' ] );
	}

	/**
	 * Elementor renders a page after its head is printed, so the scripts and
	 * styles of Ekmusta widgets on the page are loaded early here.
	 */
	public static function preload_assets(): void {
		if ( ! is_singular() ) {
			return;
		}
		// Product pages: Elementor Pro theme templates may hold an Ekmusta widget the page itself doesn't show.
		if ( is_singular( 'product' ) ) {
			\Ekmusta\Setup::preload_blocks( \Ekmusta\Shortcodes::BLOCKS );
			return;
		}
		$data = (string) get_post_meta( (int) get_queried_object_id(), '_elementor_data', true );
		// Ekmusta widgets, or [ekmusta_…] shortcodes inside Elementor's own Shortcode or Text widgets.
		if ( '' !== $data && ( str_contains( $data, '"widgetType":"ekmusta-' ) || str_contains( $data, '[ekmusta_' ) ) ) {
			\Ekmusta\Setup::preload_blocks( \Ekmusta\Shortcodes::BLOCKS );
		}
	}

	/**
	 * @param object $elements_manager \Elementor\Elements_Manager
	 */
	public static function add_category( $elements_manager ): void {
		if ( method_exists( $elements_manager, 'add_category' ) ) {
			$elements_manager->add_category( 'ekmusta', [
				'title' => __( 'Ekmusta – Wholesale', 'ekmusta' ),
				'icon'  => 'eicon-cart',
			] );
		}
	}

	/**
	 * @param object $widgets_manager \Elementor\Widgets_Manager
	 */
	public static function add_widgets( $widgets_manager ): void {
		if ( ! class_exists( '\Elementor\Widget_Base' ) || ! method_exists( $widgets_manager, 'register' ) ) {
			return;
		}

		// The widget classes extend Elementor's base class, so they load only now.
		require_once __DIR__ . '/Elementor/Widgets.php';

		$widgets_manager->register( new Elementor\Order_Grid_Widget() );
		$widgets_manager->register( new Elementor\Registration_Widget() );
		$widgets_manager->register( new Elementor\Catalog_Widget() );

		// The free edition offers only what works in it.
		if ( Edition::is_pro() ) {
			$widgets_manager->register( new Elementor\Quick_Order_Widget() );
		}
	}
}
