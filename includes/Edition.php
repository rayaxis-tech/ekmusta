<?php
declare(strict_types=1);

namespace Ekmusta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Free or Pro.
 *
 * The free edition (WordPress.org) is the same plugin with the
 * "@fs_premium_only" paths (includes/Pro/ and the Pro builds) removed, so it
 * contains no locked code. Pro features run when that code is present and
 * the site's licence allows it.
 */
final class Edition {
	private static ?bool $pro = null;

	/**
	 * True when this copy ships the Pro files (the Pro zip from Freemius).
	 */
	public static function has_pro_code(): bool {
		return class_exists( Pro\Plugin::class, false );
	}

	public static function is_pro(): bool {
		if ( null !== self::$pro ) {
			return self::$pro;
		}

		$enabled = self::has_pro_code() && Pro\Plugin::licensed();

		/**
		 * Filter whether Pro features are enabled. Has no effect on the free
		 * edition, which does not include the Pro code.
		 */
		self::$pro = self::has_pro_code() && (bool) apply_filters( 'ekmusta_is_pro', $enabled );

		return self::$pro;
	}

	/**
	 * Where the free edition points people who want Pro.
	 */
	public static function upgrade_url(): string {
		return 'https://ekmusta.com/#pricing';
	}
}
