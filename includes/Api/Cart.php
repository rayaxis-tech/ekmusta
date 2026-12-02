<?php
declare(strict_types=1);

namespace Ekmusta\Api;

use Ekmusta\Buyer;
use Ekmusta\MinimumOrder;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bulk add-to-cart endpoint used by the wholesale order grid.
 */
final class Cart {
	private const MAX_ROWS = 250;

	public function __construct() {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	public function register_routes(): void {
		register_rest_route( 'ekmusta/v1', '/cart/bulk-add', [
			'methods'             => 'POST',
			'callback'            => [ $this, 'handle_bulk_add' ],
			'permission_callback' => [ CartSession::class, 'permission' ],
			'args'                => [
				'items' => [
					'required'          => true,
					'type'              => 'array',
					'validate_callback' => static fn( $param ): bool => is_array( $param ) && count( $param ) > 0 && count( $param ) <= self::MAX_ROWS,
				],
			],
		] );
	}

	public function handle_bulk_add( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		if ( ! CartSession::load() ) {
			return CartSession::unavailable();
		}

		$rows = [];
		foreach ( (array) $request->get_param( 'items' ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$product_id = absint( $item['product_id'] ?? 0 );
			$quantity   = absint( $item['quantity'] ?? 0 );
			if ( $product_id > 0 && $quantity > 0 ) {
				$rows[] = [
					'product_id'   => $product_id,
					'variation_id' => absint( $item['variation_id'] ?? 0 ),
					'quantity'     => $quantity,
				];
			}
		}

		if ( empty( $rows ) ) {
			return new WP_Error(
				'ekmusta_empty_request',
				__( 'Enter a quantity for at least one item.', 'ekmusta' ),
				[ 'status' => 400 ]
			);
		}

		// The minimum counts every unit of a product: what is already in the cart plus this request.
		$requested = [];
		foreach ( $rows as $row ) {
			$requested[ $row['product_id'] ] = ( $requested[ $row['product_id'] ] ?? 0 ) + $row['quantity'];
		}
		$in_cart = MinimumOrder::cart_quantities();

		$added  = [];
		$failed = [];
		$below  = [];

		foreach ( $requested as $product_id => $quantity ) {
			$moq   = MinimumOrder::effective_for_product( $product_id );
			$total = $quantity + ( $in_cart[ $product_id ] ?? 0 );
			if ( $total < $moq ) {
				$below[ $product_id ] = sprintf(
					/* translators: 1: minimum quantity, 2: quantity requested */
					__( 'Minimum order is %1$d units (you selected %2$d).', 'ekmusta' ),
					$moq,
					$total
				);
			}
		}

		foreach ( $rows as $row ) {
			$target_id = $row['variation_id'] ?: $row['product_id'];

			if ( isset( $below[ $row['product_id'] ] ) ) {
				$failed[] = [ 'id' => $target_id, 'reason' => $below[ $row['product_id'] ] ];
				continue;
			}

			$product = wc_get_product( $target_id );
			if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
				$failed[] = [ 'id' => $target_id, 'reason' => __( 'Out of stock or unavailable.', 'ekmusta' ) ];
				continue;
			}

			// A variation must belong to the product it was sent with.
			if ( $row['variation_id'] && $product->get_parent_id() !== $row['product_id'] ) {
				$failed[] = [ 'id' => $target_id, 'reason' => __( 'Invalid product option.', 'ekmusta' ) ];
				continue;
			}

			$attributes = $row['variation_id'] ? $product->get_variation_attributes() : [];
			$cart_key   = WC()->cart->add_to_cart( $row['product_id'], $row['quantity'], $row['variation_id'], $attributes );

			if ( $cart_key ) {
				$added[] = [
					'key'          => $cart_key,
					'product_id'   => $row['product_id'],
					'variation_id' => $row['variation_id'],
					'quantity'     => $row['quantity'],
				];
			} else {
				$notices  = CartSession::take_error_notices();
				$failed[] = [
					'id'     => $target_id,
					'reason' => $notices[0] ?? __( 'Could not add this quantity.', 'ekmusta' ),
				];
			}
		}

		CartSession::take_error_notices();

		$response = array_merge(
			[
				'success'      => count( $added ) > 0,
				'added'        => $added,
				'failed'       => $failed,
				'discount_pct' => Buyer::discount( get_current_user_id() ),
			],
			CartSession::summary()
		);

		if ( empty( $added ) && ! empty( $failed ) ) {
			$response['message'] = $failed[0]['reason'];
		}

		return new WP_REST_Response( $response, 200 );
	}
}
