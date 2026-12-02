<?php
declare(strict_types=1);

namespace Ekmusta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes Ekmusta's data when the plugin is deleted, only if the store owner switched that on.
 * Runs from the Freemius "after_uninstall" hook, which Freemius requires instead of uninstall.php.
 */
final class Uninstaller {
	public static function run(): void {
		$ekmusta_settings = get_option( 'ekmusta_settings', [] );

		if ( ! is_array( $ekmusta_settings ) || empty( $ekmusta_settings['delete_data_on_uninstall'] ) ) {
			return;
		}

		global $wpdb;

		$ekmusta_tiers = array_merge(
			[ 'silver', 'gold', 'platinum' ],
			array_map(
				static fn( $tier ): string => is_array( $tier ) ? sanitize_key( (string) ( $tier['slug'] ?? '' ) ) : '',
				(array) ( $ekmusta_settings['tiers'] ?? [] )
			)
		);

		foreach ( [ '_ekmusta_approval_status', '_ekmusta_pricing_tier', '_ekmusta_company_name', '_ekmusta_tax_id' ] as $ekmusta_user_meta_key ) {
			delete_metadata( 'user', 0, $ekmusta_user_meta_key, '', true );
		}

		delete_metadata( 'post', 0, '_ekmusta_min_order_qty', '', true );
		foreach ( array_unique( array_filter( $ekmusta_tiers ) ) as $ekmusta_tier ) {
			delete_metadata( 'post', 0, '_ekmusta_price_' . $ekmusta_tier, '', true );
		}

		delete_option( 'ekmusta_settings' );

		// Registration rate-limit counters.
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_ekmusta\_reg\_%' OR option_name LIKE '\_transient\_timeout\_ekmusta\_reg\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
