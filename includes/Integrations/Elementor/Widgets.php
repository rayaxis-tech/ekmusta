<?php
declare(strict_types=1);

namespace Ekmusta\Integrations\Elementor;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;
use Ekmusta\Shortcodes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared parts of every Ekmusta widget.
 */
abstract class Ekmusta_Widget extends Widget_Base {
	public function get_categories(): array {
		return [ 'ekmusta' ];
	}

	public function get_keywords(): array {
		return [ 'ekmusta', 'wholesale', 'b2b', 'trade' ];
	}

	/**
	 * Elementor caches widget output for speed. Ekmusta's output depends on who
	 * is logged in (prices, approval status), so it must never be cached.
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/**
	 * Prints shortcode output. The blocks escape their own output.
	 */
	protected function print_output( string $html ): void {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

final class Order_Grid_Widget extends Ekmusta_Widget {
	public function get_name(): string {
		return 'ekmusta-order-grid';
	}

	public function get_title(): string {
		return __( 'Wholesale Order Grid', 'ekmusta' );
	}

	public function get_icon(): string {
		return 'eicon-table';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', [ 'label' => __( 'Product', 'ekmusta' ) ] );
		$this->add_control( 'product', [
			'label'       => __( 'Product ID or SKU', 'ekmusta' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => '',
			'description' => __( 'Leave empty on a product page template to show the product being viewed.', 'ekmusta' ),
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$product = (string) $this->get_settings_for_display( 'product' );
		$this->print_output( Shortcodes::order_grid( [ 'product' => $product ] ) );
	}
}

final class Registration_Widget extends Ekmusta_Widget {
	public function get_name(): string {
		return 'ekmusta-registration';
	}

	public function get_title(): string {
		return __( 'Trade Application Form', 'ekmusta' );
	}

	public function get_icon(): string {
		return 'eicon-form-horizontal';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', [ 'label' => __( 'Form', 'ekmusta' ) ] );
		$this->add_control( 'show_tiers', [
			'label'        => __( 'List pricing tiers', 'ekmusta' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => '',
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$show = 'yes' === $this->get_settings_for_display( 'show_tiers' ) ? 'yes' : 'no';
		$this->print_output( Shortcodes::registration( [ 'show_tiers' => $show ] ) );
	}
}

final class Catalog_Widget extends Ekmusta_Widget {
	public function get_name(): string {
		return 'ekmusta-catalog';
	}

	public function get_title(): string {
		return __( 'Wholesale Catalogue', 'ekmusta' );
	}

	public function get_icon(): string {
		return 'eicon-products';
	}

	protected function render(): void {
		$this->print_output( Shortcodes::catalog() );
	}
}

final class Quick_Order_Widget extends Ekmusta_Widget {
	public function get_name(): string {
		return 'ekmusta-quick-order';
	}

	public function get_title(): string {
		return __( 'Quick Order by SKU', 'ekmusta' );
	}

	public function get_icon(): string {
		return 'eicon-bullet-list';
	}

	protected function render(): void {
		$this->print_output( Shortcodes::quick_order() );
	}
}
