<?php
declare(strict_types=1);

namespace Ekmusta\Api;

use Ekmusta\Buyer;
use Ekmusta\Pricing;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared cart helpers for the REST endpoints.
 */
final class CartSession {
	/**
	 * WooCommerce does not load the cart on REST requests by default.
	 */
	public static function load(): bool {
		if ( ! function_exists( 'WC' ) ) {
			return false;
		}
		if ( null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		if ( null === WC()->cart ) {
			return false;
		}

		// WooCommerce reads the saved cart lazily, on the first get_cart() call.
		// Read it now: otherwise add_to_cart() misses lines already in the cart
		// and overwrites their quantity instead of adding to it.
		WC()->cart->get_cart();

		return true;
	}

	public static function permission(): bool|WP_Error {
		if ( ! is_user_logged_in() ) {
			return new WP_Error(
				'ekmusta_unauthorized',
				__( 'Please log in to place wholesale orders.', 'ekmusta' ),
				[ 'status' => 401 ]
			);
		}

		if ( ! Buyer::can_order( get_current_user_id() ) ) {
			return new WP_Error(
				'ekmusta_forbidden',
				__( 'Your account is not approved for wholesale ordering yet.', 'ekmusta' ),
				[ 'status' => 403 ]
			);
		}

		return true;
	}

	public static function unavailable(): WP_Error {
		return new WP_Error(
			'ekmusta_cart_unavailable',
			__( 'The cart is not available. Please reload the page and try again.', 'ekmusta' ),
			[ 'status' => 500 ]
		);
	}

	/**
	 * Cart figures returned to the storefront after a change.
	 */
	public static function summary(): array {
		$cart = WC()->cart;
		$cart->calculate_totals();

		return [
			'cart_count' => $cart->get_cart_contents_count(),
			'cart_total' => Pricing::plain_price( (float) $cart->get_displayed_subtotal() ),
			'cart_url'   => wc_get_cart_url(),
		];
	}

	/**
	 * Notices raised by WooCommerce while adding to the cart, as plain text.
	 * Clears them so they do not show up again on the next page load.
	 */
	public static function take_error_notices(): array {
		$messages = [];
		foreach ( wc_get_notices( 'error' ) as $notice ) {
			$messages[] = wp_strip_all_tags( (string) ( $notice['notice'] ?? '' ) );
		}
		wc_clear_notices();
		return array_values( array_filter( $messages ) );
	}
}
