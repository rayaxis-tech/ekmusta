<?php
declare(strict_types=1);

namespace Ekmusta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcodes for page builders (Elementor, Divi…) and classic themes.
 *
 * Each shortcode renders the matching block, so the output, styles and
 * scripts are exactly the same as when the block is placed in the editor.
 *
 *   [ekmusta_order_grid]                     Order grid for the current product.
 *   [ekmusta_order_grid product="123"]       …for a product ID or SKU.
 *   [ekmusta_registration]                   Trade account application form.
 *   [ekmusta_registration show_tiers="yes"]  …listing the pricing tiers.
 *   [ekmusta_catalog]                        Wholesale catalogue with search.
 *   [ekmusta_quick_order]                    Order by SKU or CSV (Pro).
 */
final class Shortcodes {
	public const TAGS = [ 'ekmusta_order_grid', 'ekmusta_registration', 'ekmusta_catalog', 'ekmusta_quick_order' ];

	/** Blocks the shortcodes can render (the catalogue pattern contains the order grid). */
	public const BLOCKS = [ 'ekmusta/wholesale-matrix', 'ekmusta/wholesale-registration', 'ekmusta/sku-importer' ];

	public static function register(): void {
		add_shortcode( 'ekmusta_order_grid', [ self::class, 'order_grid' ] );
		add_shortcode( 'ekmusta_registration', [ self::class, 'registration' ] );
		add_shortcode( 'ekmusta_catalog', [ self::class, 'catalog' ] );
		add_shortcode( 'ekmusta_quick_order', [ self::class, 'quick_order' ] );
	}

	/**
	 * Whether a piece of content uses any Ekmusta shortcode.
	 */
	public static function in_content( string $content ): bool {
		if ( ! str_contains( $content, '[ekmusta_' ) ) {
			return false;
		}
		foreach ( self::TAGS as $tag ) {
			if ( has_shortcode( $content, $tag ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param array<string, string>|string $atts
	 */
	public static function order_grid( $atts ): string {
		$atts       = shortcode_atts( [ 'product' => '' ], (array) $atts, 'ekmusta_order_grid' );
		$product_id = self::resolve_product( (string) $atts['product'] );
		if ( ! $product_id ) {
			return self::admin_hint( __( 'Ekmusta order grid: product not found. Use product="ID or SKU", or place the shortcode on a product page.', 'ekmusta' ) );
		}

		return self::render_block( 'ekmusta/wholesale-matrix', [], [ 'postId' => $product_id, 'postType' => 'product' ] );
	}

	/**
	 * @param array<string, string>|string $atts
	 */
	public static function registration( $atts ): string {
		$atts = shortcode_atts( [ 'show_tiers' => 'no' ], (array) $atts, 'ekmusta_registration' );

		return self::render_block( 'ekmusta/wholesale-registration', [ 'showTiers' => self::is_yes( (string) $atts['show_tiers'] ) ] );
	}

	public static function catalog(): string {
		Setup::load_compat_styles();
		return do_blocks( '<!-- wp:pattern {"slug":"' . Setup::PATTERN . '"} /-->' );
	}

	public static function quick_order(): string {
		if ( ! Edition::is_pro() ) {
			return self::admin_hint( __( 'The quick order form is part of Ekmusta Pro.', 'ekmusta' ) );
		}

		return self::render_block( 'ekmusta/sku-importer' );
	}

	/**
	 * @param array<string, mixed> $attrs
	 * @param array<string, mixed> $context
	 */
	private static function render_block( string $name, array $attrs = [], array $context = [] ): string {
		if ( ! \WP_Block_Type_Registry::get_instance()->is_registered( $name ) ) {
			return '';
		}

		Setup::load_compat_styles();

		$block = new \WP_Block(
			[
				'blockName'    => $name,
				'attrs'        => $attrs,
				'innerBlocks'  => [],
				'innerHTML'    => '',
				'innerContent' => [],
			],
			$context
		);

		return $block->render();
	}

	/**
	 * A product ID, a SKU, or empty for the product being viewed.
	 */
	private static function resolve_product( string $value ): int {
		$value = trim( $value );

		if ( '' === $value ) {
			$id = (int) get_the_ID();
			return ( $id && 'product' === get_post_type( $id ) ) ? $id : 0;
		}

		if ( ctype_digit( $value ) && 'product' === get_post_type( (int) $value ) ) {
			return (int) $value;
		}

		if ( function_exists( 'wc_get_product_id_by_sku' ) ) {
			$id = (int) wc_get_product_id_by_sku( $value );
			if ( $id ) {
				$product = wc_get_product( $id );
				// A variation SKU shows the grid of its parent product.
				return ( $product && $product->get_parent_id() ) ? (int) $product->get_parent_id() : $id;
			}
		}

		return 0;
	}

	private static function is_yes( string $value ): bool {
		return in_array( strtolower( trim( $value ) ), [ '1', 'yes', 'true', 'on' ], true );
	}

	/**
	 * Shown only to people who can edit the page, so visitors never see setup messages.
	 */
	private static function admin_hint( string $message ): string {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}
		return '<p class="ekmusta-shortcode-hint">' . esc_html( $message ) . '</p>';
	}
}
