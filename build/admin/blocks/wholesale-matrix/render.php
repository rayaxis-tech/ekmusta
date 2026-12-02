<?php
/**
 * @var array    $attributes
 * @var string   $content
 * @var WP_Block $block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Ekmusta\Buyer;
use Ekmusta\MinimumOrder;
use Ekmusta\Pricing;
use Ekmusta\Settings;

if ( ! function_exists( 'wc_get_product' ) ) {
	return;
}

$ekmusta_post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
$ekmusta_product = wc_get_product( $ekmusta_post_id );

if ( ! $ekmusta_product ) {
	return;
}

$ekmusta_user_id   = get_current_user_id();
$ekmusta_can_order = Buyer::can_order( $ekmusta_user_id );
$ekmusta_apply_url = Settings::apply_url();

// Inside a product list (the wholesale catalogue) the grid shows a compact row for shoppers.
$ekmusta_in_list = isset( $block->context['queryId'] ) || \Ekmusta\CatalogView::$in_list;

// Shoppers who cannot order wholesale see an invitation: the application page if there is one, else the login page.
$ekmusta_login_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
$ekmusta_cta_url   = '' !== $ekmusta_apply_url ? $ekmusta_apply_url : $ekmusta_login_url;
if ( ! $ekmusta_can_order && ! Settings::get( 'show_guest_notice' ) ) {
	return;
}

$ekmusta_moq = MinimumOrder::effective_for_product( $ekmusta_product->get_id() );

$ekmusta_row = static function ( WC_Product $item, string $label ) use ( $ekmusta_product, $ekmusta_user_id ): array {
	$regular   = $item->get_regular_price( 'edit' );
	$retail    = (float) ( '' !== $regular && null !== $regular ? $regular : $item->get_price( 'edit' ) );
	// Base price before quantity breaks: the grid applies those live as quantities change.
	Pricing::$skip_cart_rules = true;
	try {
		$wholesale = Pricing::wholesale_price( $item, $ekmusta_user_id );
	} finally {
		Pricing::$skip_cart_rules = false;
	}
	$wholesale = null !== $wholesale ? $wholesale : (float) $item->get_price( 'edit' );

	return [
		'productId'      => $ekmusta_product->get_id(),
		'variationId'    => $item->is_type( 'variation' ) ? $item->get_id() : 0,
		'label'          => $label,
		'sku'            => (string) $item->get_sku(),
		'retailPrice'    => Pricing::display_amount( $item, $retail ),
		'wholesalePrice' => Pricing::display_amount( $item, $wholesale ),
		'savePct'        => $retail > 0 && $wholesale < $retail ? (int) round( ( 1 - $wholesale / $retail ) * 100 ) : 0,
		'inStock'        => $item->is_in_stock(),
		'quantity'       => 0,
	];
};

$ekmusta_rows = [];
if ( $ekmusta_can_order ) {
	if ( $ekmusta_product->is_type( 'variable' ) ) {
		foreach ( $ekmusta_product->get_children() as $ekmusta_variation_id ) {
			$ekmusta_variation = wc_get_product( $ekmusta_variation_id );
			if ( ! $ekmusta_variation || ! $ekmusta_variation->is_purchasable() || ! $ekmusta_variation->variation_is_visible() ) {
				continue;
			}
			$ekmusta_rows[] = $ekmusta_row( $ekmusta_variation, wc_get_formatted_variation( $ekmusta_variation, true, false, false ) ?: $ekmusta_variation->get_name() );
		}
	} elseif ( $ekmusta_product->is_purchasable() ) {
		$ekmusta_rows[] = $ekmusta_row( $ekmusta_product, __( 'Per unit', 'ekmusta' ) );
	}

	if ( empty( $ekmusta_rows ) ) {
		return;
	}
}

$ekmusta_retail_html = $ekmusta_can_order ? '' : (string) $ekmusta_product->get_price_html();

if ( function_exists( 'wc_load_cart' ) && null === WC()->cart && ! is_admin() ) {
	wc_load_cart();
}

wp_interactivity_state( 'ekmustaMatrix', [
	'isSubmitting' => false,
	'cartTotal'    => WC()->cart ? Pricing::plain_price( (float) WC()->cart->get_displayed_subtotal() ) : '',
	'cartCount'    => WC()->cart ? WC()->cart->get_cart_contents_count() : 0,
	'restUrl'      => esc_url_raw( rest_url( 'ekmusta/v1/cart/bulk-add' ) ),
	'nonce'        => wp_create_nonce( 'wp_rest' ),
	'currency'     => Pricing::currency_config(),
	'i18n'         => [
		/* translators: 1: minimum quantity, 2: quantity selected */
		'moqError'     => __( 'Minimum order is %1$d units (selected: %2$d).', 'ekmusta' ),
		/* translators: %d: number of units */
		'added'        => __( 'Added %d units to your cart.', 'ekmusta' ),
		/* translators: 1: units selected, 2: minimum order quantity */
		'progress'     => __( '%1$d of %2$d units', 'ekmusta' ),
		/* translators: %d: units still needed */
		'remaining'    => __( '%d more to reach the minimum', 'ekmusta' ),
		'met'          => __( 'Minimum reached', 'ekmusta' ),
		/* translators: %d: discount percentage */
		'save'         => __( 'Save %d%%', 'ekmusta' ),
		/* translators: 1: quantity, 2: extra discount percentage */
		'breakLabel'   => __( '%1$d+ units: extra %2$s%% off', 'ekmusta' ),
		/* translators: %s: extra discount percentage */
		'breakActive'  => __( 'Volume discount: extra %s%% off', 'ekmusta' ),
		/* translators: 1: units still needed, 2: next discount percentage */
		'breakNext'    => __( 'Add %1$d more for an extra %2$s%% off', 'ekmusta' ),
		'genericError' => __( 'These items could not be added to your cart.', 'ekmusta' ),
		'networkError' => __( 'Connection problem. Please try again.', 'ekmusta' ),
	],
] );

/**
 * Quantity breaks for this product (Pro). [ { min_qty, discount } ].
 */
$ekmusta_breaks  = $ekmusta_can_order && Buyer::is_approved( $ekmusta_user_id ) && $ekmusta_product->is_in_stock() ? (array) apply_filters( 'ekmusta_quantity_breaks', [], $ekmusta_product ) : [];
$ekmusta_in_cart = 0;
if ( ! empty( $ekmusta_breaks ) && WC()->cart ) {
	foreach ( WC()->cart->get_cart() as $ekmusta_item ) {
		if ( (int) $ekmusta_item['product_id'] === $ekmusta_product->get_id() ) {
			$ekmusta_in_cart += (int) $ekmusta_item['quantity'];
		}
	}
}

$ekmusta_context = [
	'productId'  => $ekmusta_product->get_id(),
	'breaks'     => array_map(
		static fn( array $b ): array => [ 'min' => (int) $b['min_qty'], 'pct' => (float) $b['discount'] ],
		$ekmusta_breaks
	),
	'inCart'     => $ekmusta_in_cart,
	'moq'        => $ekmusta_moq,
	'rows'       => $ekmusta_rows,
	'rowError'   => '',
	'rowSuccess' => '',
];

$ekmusta_single  = 1 === count( $ekmusta_rows );
$ekmusta_in_stock = in_array( true, array_column( $ekmusta_rows, 'inStock' ), true );
$ekmusta_classes = 'ekmusta-matrix-wrapper' . ( $ekmusta_single ? ' is-single' : '' ) . ( $ekmusta_can_order ? '' : ' is-locked' ) . ( $ekmusta_can_order && ! $ekmusta_in_stock ? ' is-out-of-stock' : '' );

include \Ekmusta\Templates::locate( 'blocks/order-grid.php' );
