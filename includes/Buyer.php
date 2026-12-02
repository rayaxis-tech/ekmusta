<?php
declare(strict_types=1);

namespace Ekmusta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wholesale account state for a user.
 */
final class Buyer {
	public const META_STATUS  = '_ekmusta_approval_status';
	public const META_TIER    = '_ekmusta_pricing_tier';
	public const META_COMPANY = '_ekmusta_company_name';
	public const META_TAX_ID  = '_ekmusta_tax_id';

	public const STATUSES = [ 'pending', 'approved', 'rejected' ];

	/**
	 * '' when the user never applied for a wholesale account.
	 */
	public static function status( int $user_id ): string {
		if ( $user_id <= 0 ) {
			return '';
		}
		$status = (string) get_user_meta( $user_id, self::META_STATUS, true );
		return in_array( $status, self::STATUSES, true ) ? $status : '';
	}

	public static function is_approved( int $user_id ): bool {
		return 'approved' === self::status( $user_id );
	}

	/**
	 * Approved buyers, plus store managers so they can test the ordering tools.
	 */
	public static function can_order( int $user_id ): bool {
		return self::is_approved( $user_id ) || ( $user_id > 0 && user_can( $user_id, 'manage_woocommerce' ) );
	}

	public static function tier( int $user_id ): string {
		$tiers = Settings::tier_discounts();
		$tier  = (string) get_user_meta( $user_id, self::META_TIER, true );
		return isset( $tiers[ $tier ] ) ? $tier : (string) Settings::get( 'default_tier' );
	}

	/**
	 * Tier discount percentage. 0 for anyone who is not an approved buyer.
	 */
	public static function discount( int $user_id ): int {
		if ( ! self::is_approved( $user_id ) ) {
			return 0;
		}
		return (int) ( Settings::tier_discounts()[ self::tier( $user_id ) ] ?? 0 );
	}

	public static function company( int $user_id ): string {
		$company = (string) get_user_meta( $user_id, self::META_COMPANY, true );
		if ( '' !== $company ) {
			return $company;
		}
		$user = get_userdata( $user_id );
		return $user ? (string) $user->display_name : '';
	}

	public static function set_status( int $user_id, string $status ): bool {
		if ( ! in_array( $status, self::STATUSES, true ) || ! get_userdata( $user_id ) ) {
			return false;
		}

		$old = self::status( $user_id );
		if ( $old === $status ) {
			return true;
		}

		update_user_meta( $user_id, self::META_STATUS, $status );

		/**
		 * Fires when a wholesale account's approval status changes.
		 */
		do_action( 'ekmusta_account_status_updated', $user_id, $status, $old ?: 'pending' );

		return true;
	}

	public static function set_tier( int $user_id, string $tier ): bool {
		if ( ! isset( Settings::tier_discounts()[ $tier ] ) || ! get_userdata( $user_id ) ) {
			return false;
		}
		update_user_meta( $user_id, self::META_TIER, $tier );
		return true;
	}
}
