<?php
declare(strict_types=1);

namespace Ekmusta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Minimum order quantity (MOQ) for wholesale buyers, enforced on the server.
 *
 * The minimum counts all units of a product, so buyers can mix variations.
 */
final class MinimumOrder {
	public const META_MOQ = '_ekmusta_min_order_qty';

	public function __construct() {
		// Runs for the classic cart/checkout and for the Store API (block cart/checkout).
		add_action( 'woocommerce_check_cart_items', [ $this, 'validate_cart' ] );
	}

	/**
	 * Minimum units for a product. 1 means no minimum.
	 */
	public static function for_product( int $product_id ): int {
		$product_moq = (int) get_post_meta( $product_id, self::META_MOQ, true );
		$default_moq = (int) Settings::get( 'default_moq' );

		$moq = $product_moq > 1 ? $product_moq : max( 1, $default_moq );

		return max( 1, (int) apply_filters( 'ekmusta_min_order_qty', $moq, $product_id ) );
	}

	/**
	 * Units of each parent product currently in the cart.
	 *
	 * @return array<int,int>
	 */
	public static function cart_quantities(): array {
		$totals = [];
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return $totals;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			$product_id            = (int) $item['product_id'];
			$totals[ $product_id ] = ( $totals[ $product_id ] ?? 0 ) + (int) $item['quantity'];
		}
		return $totals;
	}

	/**
	 * Effective minimum for checkout/cart validation: caps MOQ at available stock
	 * when backorders are disallowed so remaining stock can still be purchased.
	 */
	public static function effective_for_product( int $product_id ): int {
		$moq = self::for_product( $product_id );
		if ( $moq <= 1 || ! function_exists( 'wc_get_product' ) ) {
			return $moq;
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return $moq;
		}

		if ( $product->is_type( 'variable' ) ) {
			$total_stock = 0;
			foreach ( $product->get_children() as $child_id ) {
				$variation = wc_get_product( $child_id );
				if ( ! $variation || ! $variation->is_purchasable() ) {
					continue;
				}
				if ( ! $variation->managing_stock() || $variation->backorders_allowed() ) {
					return $moq;
				}
				$total_stock += max( 0, (int) $variation->get_stock_quantity() );
			}
			return ( $total_stock > 0 && $total_stock < $moq ) ? $total_stock : $moq;
		}

		if ( $product->managing_stock() && ! $product->backorders_allowed() ) {
			$stock = (int) $product->get_stock_quantity();
			if ( $stock > 0 && $stock < $moq ) {
				return $stock;
			}
		}

		return $moq;
	}

	/**
	 * Products in the cart that are below their minimum.
	 *
	 * @return array<int,array{name:string,moq:int,quantity:int}>
	 */
	public static function shortfalls(): array {
		$shortfalls = [];
		foreach ( self::cart_quantities() as $product_id => $quantity ) {
			$moq = self::effective_for_product( $product_id );
			if ( $quantity < $moq ) {
				$shortfalls[ $product_id ] = [
					'name'     => get_the_title( $product_id ),
					'moq'      => $moq,
					'quantity' => $quantity,
				];
			}
		}
		return $shortfalls;
	}

	public function validate_cart(): void {
		if ( ! Buyer::is_approved( get_current_user_id() ) ) {
			return;
		}

		foreach ( self::shortfalls() as $shortfall ) {
			wc_add_notice(
				sprintf(
					/* translators: 1: product name, 2: minimum quantity, 3: quantity in cart */
					__( 'The wholesale minimum for "%1$s" is %2$d units. Your cart has %3$d.', 'ekmusta' ),
					$shortfall['name'],
					$shortfall['moq'],
					$shortfall['quantity']
				),
				'error'
			);
		}
	}
}
