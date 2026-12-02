<?php
declare(strict_types=1);

namespace Ekmusta;

use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wholesale pricing.
 *
 * Prices are applied through WooCommerce's product price filters, so the shop,
 * product pages, mini cart, cart, checkout and the Store API all agree.
 */
final class Pricing {
	public const META_PRICE_PREFIX = '_ekmusta_price_';

	/**
	 * True while WooCommerce builds cached variation price ranges. Cart-dependent
	 * adjustments (quantity breaks) must not leak into those caches.
	 */
	public static bool $skip_cart_rules = false;

	public function __construct() {
		add_filter( 'woocommerce_product_get_price', [ $this, 'filter_price' ], 20, 2 );
		add_filter( 'woocommerce_product_variation_get_price', [ $this, 'filter_price' ], 20, 2 );
		add_filter( 'woocommerce_variation_prices_price', [ $this, 'filter_variation_price' ], 20, 2 );
		add_filter( 'woocommerce_get_variation_prices_hash', [ $this, 'filter_variation_prices_hash' ], 20, 1 );

		add_filter( 'woocommerce_get_price_html', [ $this, 'filter_price_html' ], 20, 2 );
		add_filter( 'woocommerce_is_purchasable', [ $this, 'filter_purchasable' ], 20, 1 );
	}

	/**
	 * Wholesale unit price for a buyer, or null when the buyer gets the normal price.
	 *
	 * Order of precedence:
	 * 1. A fixed wholesale price set on the product (or variation) for the buyer's tier.
	 * 2. The tier percentage off the regular price (or the current price, per settings).
	 * The result is never higher than the price a retail customer pays right now.
	 */
	public static function wholesale_price( WC_Product $product, int $user_id ): ?float {
		if ( ! Buyer::is_approved( $user_id ) ) {
			return null;
		}

		$active = $product->get_price( 'edit' );
		if ( '' === $active || null === $active ) {
			return null;
		}
		$active = (float) $active;

		$tier  = Buyer::tier( $user_id );
		$fixed = self::fixed_price( $product, $tier );

		if ( null !== $fixed ) {
			$price = $fixed;
		} else {
			/**
			 * Filter the tier discount percentage for one product (Pro: category discounts).
			 */
			$discount = (float) apply_filters( 'ekmusta_tier_discount', Buyer::discount( $user_id ), $product, $user_id, $tier );
			if ( $discount <= 0 ) {
				return null;
			}

			$regular = $product->get_regular_price( 'edit' );
			$base    = ( 'active' === Settings::get( 'price_basis' ) || '' === $regular || null === $regular )
				? $active
				: (float) $regular;

			$price = $base * ( 100 - $discount ) / 100;
		}

		$price = min( $price, $active );
		$price = round( $price, wc_get_price_decimals() );

		/**
		 * Filter the wholesale unit price for a product and buyer.
		 */
		$price = apply_filters( 'ekmusta_wholesale_price', $price, $product, $user_id, $tier );

		return is_numeric( $price ) ? max( 0.0, (float) $price ) : null;
	}

	public static function fixed_price( WC_Product $product, string $tier ): ?float {
		$raw = get_post_meta( $product->get_id(), self::META_PRICE_PREFIX . $tier, true );
		if ( '' === $raw || ! is_numeric( $raw ) || (float) $raw < 0 ) {
			return null;
		}
		return (float) $raw;
	}

	/**
	 * Price formatting settings for client-side scripts, taken from the store.
	 */
	public static function currency_config(): array {
		return [
			'symbol'       => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			'decimals'     => wc_get_price_decimals(),
			'decimalSep'   => wc_get_price_decimal_separator(),
			'thousandSep'  => wc_get_price_thousand_separator(),
			// %1$s is the symbol, %2$s the amount.
			'format'       => html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ),
		];
	}

	/**
	 * Amount as the store displays it (respects the tax display setting).
	 */
	public static function display_amount( WC_Product $product, float $price ): float {
		return (float) wc_get_price_to_display( $product, [ 'price' => $price ] );
	}

	public static function plain_price( float $amount ): string {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
	}

	public function filter_price( $price, $product ) {
		if ( ! $product instanceof WC_Product || ! $this->applies_in_this_request() ) {
			return $price;
		}

		$wholesale = self::wholesale_price( $product, get_current_user_id() );
		return null === $wholesale ? $price : (string) $wholesale;
	}

	public function filter_variation_price( $price, $variation ) {
		self::$skip_cart_rules = true;
		try {
			return $this->filter_price( $price, $variation );
		} finally {
			self::$skip_cart_rules = false;
		}
	}

	/**
	 * Variation price ranges are cached per hash, so the hash must change with the buyer's pricing.
	 */
	public function filter_variation_prices_hash( $hash ) {
		$user_id = get_current_user_id();
		if ( ! $this->applies_in_this_request() || ! Buyer::is_approved( $user_id ) ) {
			return $hash;
		}

		$hash   = (array) $hash;
		$hash[] = 'ekmusta:' . Buyer::tier( $user_id ) . ':' . Buyer::discount( $user_id ) . ':' . Settings::get( 'price_basis' );
		return $hash;
	}

	public function filter_price_html( $html, $product ) {
		if ( ! $product instanceof WC_Product || ! $this->applies_in_this_request() ) {
			return $html;
		}

		if ( $this->prices_hidden_for_visitor() ) {
			$login_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
			return '<span class="ekmusta-price-hidden"><a href="' . esc_url( $login_url ) . '">' . esc_html__( 'Log in to see prices', 'ekmusta' ) . '</a></span>';
		}

		$user_id = get_current_user_id();
		if ( '' !== $html && Buyer::is_approved( $user_id ) ) {
			$wholesale = self::wholesale_price( $product, $user_id );
			$active    = $product->get_price( 'edit' );
			if ( null !== $wholesale && ( $product->is_type( 'variable' ) || ( '' !== $active && $wholesale < (float) $active ) ) ) {
				$html .= ' <small class="ekmusta-wholesale-label">' . esc_html__( 'Wholesale price', 'ekmusta' ) . '</small>';
			}
		}

		return $html;
	}

	public function filter_purchasable( $purchasable ) {
		if ( $purchasable && $this->applies_in_this_request() && $this->prices_hidden_for_visitor() ) {
			return false;
		}
		return $purchasable;
	}

	private function prices_hidden_for_visitor(): bool {
		return (bool) Settings::get( 'hide_prices_guests' ) && ! is_user_logged_in();
	}

	/**
	 * Wholesale prices are a storefront concern. Leave wp-admin screens (order
	 * editing, product lists) on the real catalogue prices.
	 */
	private function applies_in_this_request(): bool {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return false;
		}
		return true;
	}
}
