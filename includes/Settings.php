<?php
declare(strict_types=1);

namespace Ekmusta;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single source of truth for plugin settings.
 */
final class Settings {
	public const DEFAULT_ACCENT = '#1f2937';

	public const OPTION = 'ekmusta_settings';

	public const TIER_COLORS = [ 'slate', 'amber', 'purple', 'blue', 'emerald', 'rose' ];

	private static ?array $cache = null;

	/**
	 * A new store starts with one tier. Ekmusta Pro's settings screen can add more.
	 */
	public static function default_tiers(): array {
		return [
			[
				'slug'        => 'wholesale',
				'label'       => __( 'Wholesale', 'ekmusta' ),
				'discount'    => 10,
				'color'       => 'slate',
				'description' => '',
			],
		];
	}

	public static function defaults(): array {
		/**
		 * Filter the default settings. Extensions add their own keys here.
		 *
		 * @param array $defaults Default settings.
		 */
		return (array) apply_filters( 'ekmusta_default_settings', [
			'tiers'                    => self::default_tiers(),
			'default_tier'             => 'wholesale',
			// 1 means "no store-wide minimum".
			'default_moq'              => 1,
			'tax_id_label'             => __( 'Tax / VAT ID', 'ekmusta' ),
			'auto_approve'             => false,
			// "regular": percentage off the regular price. "active": off the current (sale) price.
			'price_basis'              => 'regular',
			'hide_prices_guests'       => false,
			'show_matrix_on_product'   => true,
			'show_guest_notice'        => true,
			// Wholesale catalogue bar: which items show, and its title ('' = default).
			'bar_title'                => '',
			'bar_show_title'           => true,
			'bar_show_search'          => true,
			'bar_show_totals'          => true,
			'bar_show_quick_order'     => true,
			'bar_show_checkout'        => true,
			'orders_reorder'           => true,
			'dashboard_orders'         => 10,
			// Charcoal by default. Empty: follow the theme's brand colour (Pro).
			'accent_color'             => self::DEFAULT_ACCENT,
			// Look of the bar at the top of the wholesale catalogue: dark, light or accent.
			'catalog_bar'              => 'dark',
			'portal_page_id'           => 0,
			'apply_page_id'            => 0,
			'delete_data_on_uninstall' => false,
		] );
	}

	public static function all(): array {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$saved = get_option( self::OPTION, [] );
		$saved = is_array( $saved ) ? $saved : [];

		$merged          = array_merge( self::defaults(), array_intersect_key( $saved, self::defaults() ) );
		$merged['tiers'] = self::sanitize_tiers( $merged['tiers'] );

		if ( ! isset( self::tier_map( $merged['tiers'] )[ $merged['default_tier'] ] ) ) {
			$merged['default_tier'] = $merged['tiers'][0]['slug'];
		}

		self::$cache = $merged;
		return $merged;
	}

	public static function get( string $key ): mixed {
		return self::all()[ $key ] ?? null;
	}

	/**
	 * Validate and persist settings. Unknown keys are ignored.
	 */
	public static function update( array $input ): array {
		$current = self::all();
		// Keep saved keys this edition doesn't use (for example Pro's rules after a downgrade).
		$saved = get_option( self::OPTION, [] );
		$next  = array_merge( is_array( $saved ) ? $saved : [], $current );

		if ( isset( $input['tiers'] ) && is_array( $input['tiers'] ) ) {
			$next['tiers'] = self::sanitize_tiers( $input['tiers'] );
		}

		if ( isset( $input['default_tier'] ) ) {
			$next['default_tier'] = sanitize_key( (string) $input['default_tier'] );
		}
		if ( ! isset( self::tier_map( $next['tiers'] )[ $next['default_tier'] ] ) ) {
			$next['default_tier'] = $next['tiers'][0]['slug'];
		}

		if ( isset( $input['default_moq'] ) ) {
			$next['default_moq'] = max( 1, (int) $input['default_moq'] );
		}

		if ( isset( $input['tax_id_label'] ) ) {
			$label                = sanitize_text_field( (string) $input['tax_id_label'] );
			$next['tax_id_label'] = '' !== $label ? $label : self::defaults()['tax_id_label'];
		}

		if ( array_key_exists( 'bar_title', $input ) ) {
			$next['bar_title'] = mb_substr( sanitize_text_field( (string) $input['bar_title'] ), 0, 60 );
		}

		if ( isset( $input['price_basis'] ) ) {
			$next['price_basis'] = 'active' === $input['price_basis'] ? 'active' : 'regular';
		}

		foreach ( [ 'auto_approve', 'hide_prices_guests', 'show_matrix_on_product', 'show_guest_notice', 'delete_data_on_uninstall', 'bar_show_title', 'bar_show_search', 'bar_show_totals', 'bar_show_quick_order', 'bar_show_checkout' ] as $flag ) {
			if ( array_key_exists( $flag, $input ) ) {
				$next[ $flag ] = (bool) rest_sanitize_boolean( $input[ $flag ] );
			}
		}

		foreach ( [ 'portal_page_id', 'apply_page_id' ] as $page_key ) {
			if ( array_key_exists( $page_key, $input ) ) {
				$page_id           = absint( $input[ $page_key ] );
				$next[ $page_key ] = ( $page_id && 'page' === get_post_type( $page_id ) ) ? $page_id : 0;
			}
		}

		/**
		 * Filter the settings about to be saved.
		 *
		 * @param array $next  Sanitized settings.
		 * @param array $input Raw submitted values.
		 */
		$next = (array) apply_filters( 'ekmusta_save_settings', $next, $input );

		update_option( self::OPTION, $next, false );
		self::$cache = null;

		// Variation price caches depend on tiers and price basis.
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients();
		}

		return self::all();
	}

	public static function flush_cache(): void {
		self::$cache = null;
	}

	/**
	 * Every saved pricing tier.
	 */
	public static function tiers(): array {
		/**
		 * Filter the pricing tiers.
		 *
		 * @param array $tiers Every saved tier.
		 */
		return (array) apply_filters( 'ekmusta_tiers', self::all()['tiers'] );
	}

	/**
	 * @return array<string,int> Tier slug => discount percentage.
	 */
	public static function tier_discounts(): array {
		return self::tier_map( self::tiers() );
	}

	public static function tier_label( string $slug ): string {
		foreach ( self::tiers() as $tier ) {
			if ( $tier['slug'] === $slug ) {
				return $tier['label'];
			}
		}
		return ucfirst( $slug );
	}

	public static function portal_url(): string {
		return self::page_url( 'portal_page_id' );
	}

	public static function apply_url(): string {
		return self::page_url( 'apply_page_id' );
	}

	private static function page_url( string $key ): string {
		$page_id = (int) self::get( $key );
		if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
			return (string) get_permalink( $page_id );
		}
		return '';
	}

	private static function tier_map( array $tiers ): array {
		$map = [];
		foreach ( $tiers as $tier ) {
			$map[ $tier['slug'] ] = $tier['discount'];
		}
		return $map;
	}

	private static function sanitize_tiers( mixed $raw ): array {
		$tiers = [];

		if ( is_array( $raw ) ) {
			foreach ( $raw as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}
				$label = sanitize_text_field( (string) ( $item['label'] ?? '' ) );
				$slug  = sanitize_key( (string) ( $item['slug'] ?? $label ) );
				if ( '' === $slug ) {
					continue;
				}
				$color = sanitize_key( (string) ( $item['color'] ?? 'slate' ) );

				$tiers[ $slug ] = [
					'slug'        => $slug,
					'label'       => '' !== $label ? $label : ucfirst( $slug ),
					'discount'    => max( 0, min( 90, absint( $item['discount'] ?? 0 ) ) ),
					'color'       => in_array( $color, self::TIER_COLORS, true ) ? $color : 'slate',
					'description' => sanitize_text_field( (string) ( $item['description'] ?? '' ) ),
					'tax_exempt'  => (bool) rest_sanitize_boolean( $item['tax_exempt'] ?? false ),
				];
			}
		}

		return ! empty( $tiers ) ? array_values( $tiers ) : self::default_tiers();
	}
}
