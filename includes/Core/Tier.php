<?php
/**
 * Tier Infrastructure & Feature Gating Engine.
 *
 * @package ModernHotelBooking
 * @since   2.6.0
 */

declare( strict_types=1 );

namespace MHBO\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runtime profile and capability resolver.
 *
 * @since 2.6.0
 */
final class Tier {

	/**
	 * Tier slug constants.
	 */
	public const TIER_NONE    = 'none';
	public const TIER_FREE    = 'free';
	public const TIER_STARTER = 'starter';
	public const TIER_PRO     = 'pro';

	/**
	 * Canonical commercial URLs.
	 */
	public const PRICING_URL = 'https://modernhotelwp.com/pricing/';
	public const ACCOUNT_URL = 'https://modernhotelwp.com/account/';

	/**
	 * Per-request memoized effective tier (disabled in test suite).
	 */
	private static ?string $runtime_effective_tier = null;

	/**
	 * Flush per-request memoized tier state.
	 */
	public static function flush_runtime_cache(): void {
		self::$runtime_effective_tier = null;
	}

	/**
	 * Numeric rank for deterministic tier hierarchy comparison.
	 */
	public const ORDER = array(
		self::TIER_NONE    => -1,
		self::TIER_FREE    => 0,
		self::TIER_STARTER => 1,
		self::TIER_PRO     => 2,
	);

	/**
	 * Canonical feature-to-tier entitlement mapping.
	 * Only commercial tiers (Starter, Pro) require entries here.
	 * Free features are implicitly available in all distributions.
	 *
	 * @var array<string, string>
	 */
	private const FEATURE_TIERS = array(
		// Starter features (12 confirmed).
		'payments_stripe'           => self::TIER_STARTER,
		'payments_paypal'           => self::TIER_STARTER,
		'payments_braintree'        => self::TIER_STARTER,
		'payment_webhooks'          => self::TIER_STARTER,
		'children_advanced'         => self::TIER_STARTER,
		'tax_advanced'              => self::TIER_STARTER,
		'invoices'                  => self::TIER_STARTER,
		'prevent_same_day_turnover' => self::TIER_STARTER,
		'confirmation_cta'          => self::TIER_STARTER,
		'ai_chat_starter'           => self::TIER_STARTER,
		'license_system'            => self::TIER_STARTER,
		'auto_updater'              => self::TIER_STARTER,

		// Pro-only features (35 confirmed).
		'early_late_checkout'       => self::TIER_PRO,
		'deposits'                  => self::TIER_PRO,
		'balance_payments'          => self::TIER_PRO,
		'service_fee'               => self::TIER_PRO,
		'minimum_stay_advanced'     => self::TIER_PRO,
		'orphan_gap_optimization'   => self::TIER_PRO,
		'ical_export'               => self::TIER_PRO,
		'ical_sync'                 => self::TIER_PRO,
		'coupons'                   => self::TIER_PRO,
		'booking_extras'            => self::TIER_PRO,
		'seasonal_policies'         => self::TIER_PRO,
		'email_templates'           => self::TIER_PRO,
		'analytics'                 => self::TIER_PRO,
		'housekeeping'              => self::TIER_PRO,
		'marketing'                 => self::TIER_PRO,
		'guest_crm_advanced'        => self::TIER_PRO,
		'crm_vip_thresholds'        => self::TIER_PRO,
		'review_emails'             => self::TIER_PRO,
		'hotel_feeds'               => self::TIER_PRO,
		'admin_calendar'            => self::TIER_PRO,
		'webhooks_outbound'         => self::TIER_PRO,
		'data_transfer'             => self::TIER_PRO,
		'wpcli_pro'                 => self::TIER_PRO,
		'email_logger'              => self::TIER_PRO,
		'gdpr_pro'                  => self::TIER_PRO,
		'local_attractions'         => self::TIER_PRO,
		'ai_abilities_pro'          => self::TIER_PRO,
		'ai_voice'                  => self::TIER_PRO,
		'ai_mcp_server'             => self::TIER_PRO,
		'ai_chat_pro'               => self::TIER_PRO,
		'ai_theme_customization'    => self::TIER_PRO,
		'booking_themes'            => self::TIER_PRO,
		'tablet_mode'               => self::TIER_PRO,
		'group_folios'              => self::TIER_PRO,
		'multi_room_bookings'       => self::TIER_PRO,
		'key_access_control'        => self::TIER_PRO,
	);

	/**
	 * Recognized core Free features (from machine-readable manifest).
	 *
	 * @var array<int, string>
	 */
	private const KNOWN_FREE_FEATURES = array(
		'rooms',
		'children_basic',
		'minimum_stay_global',
		'booking_processor',
		'availability_calendar',
		'booking_calendar',
		'booking_form',
		'base_pricing',
		'email_basic',
		'guest_crm_basic',
		'guest_crm_core',
		'guest_portal',
		'onsite_payments',
		'admin_bookings_list',
		'admin_dashboard',
		'business_info',
		'gutenberg_blocks',
		'booking_widget',
		'privacy_gdpr',
		'i18n',
		'money',
		'tax_basic',
		'hotel_time',
		'cache',
		'security',
		'capabilities',
		'wpcli_basic',
		'admin_settings',
		'seasonal_rates_basic',
		'ai_chat_basic',
		'ai_abilities_free',
		'ai_voice_input',
		'ai_tts_basic',
		'elementor',
		'complianz',
	);

	/**
	 * Allowed actions when a commercial package license is expired (historical read-only access).
	 *
	 * @var array<int, string>
	 */
	private const EXPIRED_ALLOWED_ACTIONS = array(
		'payments.read',
		'payments.webhook_existing',
		'bookings.read_payment_metadata',
	);

	/**
	 * Actions blocked when a commercial package license is expired.
	 *
	 * @var array<int, string>
	 */
	private const EXPIRED_BLOCKED_ACTIONS = array(
		'payments.create',
		'balance_payments.create_link',
		'gateway_settings.update',
	);

	/**
	 * Check if running within automated test suite.
	 *
	 * @return bool
	 */
	public static function is_test_environment(): bool {
		$is_test = false;
		
		return $is_test;
	}

	/**
	 * Get the product package tier.
	 *
	 * Reads from MHBO_PRODUCT_TIER constant (or legacy MHBO_IS_PRO fallback).
	 *
	 * @return string 'free' | 'starter' | 'pro'
	 */
	public static function get_package_tier(): string {

if ( defined( 'MHBO_PRODUCT_TIER' ) ) {
			$tier = (string) constant( 'MHBO_PRODUCT_TIER' );
			if ( isset( self::ORDER[ $tier ] ) && self::TIER_NONE !== $tier ) {
				return $tier;
			}
		}

		if ( defined( 'MHBO_IS_PRO' ) && constant( 'MHBO_IS_PRO' ) ) {
			return self::TIER_PRO;
		}

		return self::TIER_FREE;
	}

	/**
	 * @return string 'free' | 'starter' | 'pro' | 'none'
	 */
	public static function get_license_tier(): string {
		$resolved_tier = self::TIER_NONE;

		// phpcs:disable Squiz.Commenting.BlockComment.NoNewLine
		
		// phpcs:enable Squiz.Commenting.BlockComment.NoNewLine

		return $resolved_tier;
	}

	/**
	 * @return string 'free' | 'starter' | 'pro'
	 */
	public static function get_effective_tier(): string {
		if ( ! self::is_test_environment() && null !== self::$runtime_effective_tier ) {
			return self::$runtime_effective_tier;
		}

		$package_tier = self::get_package_tier();

		if ( self::TIER_FREE === $package_tier ) {
			return self::TIER_FREE;
		}

		$license_tier = self::get_license_tier();

		if ( self::TIER_NONE === $license_tier || ! isset( self::ORDER[ $license_tier ] ) || self::ORDER[ $license_tier ] <= 0 ) {
			$effective = self::TIER_FREE;
		} else {
			$package_order = self::ORDER[ $package_tier ] ?? 0;
			$license_order = self::ORDER[ $license_tier ];
			$min_order     = min( $package_order, $license_order );

			if ( $min_order >= self::ORDER[ self::TIER_PRO ] ) {
				$effective = self::TIER_PRO;
			} elseif ( $min_order >= self::ORDER[ self::TIER_STARTER ] ) {
				$effective = self::TIER_STARTER;
			} else {
				$effective = self::TIER_FREE;
			}
		}

		// phpcs:disable Squiz.Commenting.BlockComment.NoNewLine
		
		// phpcs:enable Squiz.Commenting.BlockComment.NoNewLine

if ( ! self::is_test_environment() ) {
			self::$runtime_effective_tier = $effective;
		}

		return $effective;
	}

	/**
	 * @param string $tier Target profile ('free', 'starter', 'pro').
	 * @return bool
	 */
	public static function is_effective_at_least( string $tier ): bool {
		$effective       = self::get_effective_tier();
		$effective_order = self::ORDER[ $effective ] ?? 0;
		$target_order    = self::ORDER[ $tier ] ?? 0;

		return $effective_order >= $target_order;
	}

	/**
	 * @return bool
	 */
	public static function is_commercial(): bool {
		return self::is_effective_at_least( self::TIER_STARTER );
	}

	/**
	 * @return bool
	 */
	public static function is_starter(): bool {
		return self::is_effective_at_least( self::TIER_STARTER );
	}

	/**
	 * @return bool
	 */
	public static function is_pro(): bool {
		return self::is_effective_at_least( self::TIER_PRO );
	}

	/**
	 * @param string $feature Feature slug.
	 * @return bool
	 */
	public static function has_feature( string $feature ): bool {
		if ( isset( self::FEATURE_TIERS[ $feature ] ) ) {
			$required_tier = self::FEATURE_TIERS[ $feature ];
			if ( ! self::is_effective_at_least( $required_tier ) ) {
				return false;
			}
			// phpcs:disable Squiz.Commenting.BlockComment.NoNewLine
			
			// phpcs:enable Squiz.Commenting.BlockComment.NoNewLine
			return true;
		}

		if ( in_array( $feature, self::KNOWN_FREE_FEATURES, true ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Determine whether a gated feature is active in the current runtime.
	 *
	 * Enforces `has_feature()` in all production distributions and tier-scoped
	 * unit tests while allowing legacy unit tests that do not configure
	 * an explicit test package tier to test core calculation routines.
	 *
	 * @param string $feature Feature slug.
	 * @return bool
	 */
	public static function is_feature_enabled( string $feature ): bool {
		if ( self::has_feature( $feature ) ) {
			return true;
		}
		$allow_unscoped_test = false;
		
		return $allow_unscoped_test;
	}

	/**
	 * @param string $action Action slug.
	 * @return bool
	 */
	public static function can( string $action ): bool {
		if ( self::is_commercial() ) {
			if ( str_starts_with( $action, 'pro.' ) ) {
				return self::is_effective_at_least( self::TIER_PRO );
			}
			return true;
		}

		$package_tier = self::get_package_tier();
		if ( self::TIER_FREE !== $package_tier ) {
			if ( in_array( $action, self::EXPIRED_ALLOWED_ACTIONS, true ) ) {
				return true;
			}
			if ( in_array( $action, self::EXPIRED_BLOCKED_ACTIONS, true ) ) {
				return false;
			}
		}

		return false;
	}

	/**
	 * Get an array of all active feature slugs under the effective tier.
	 *
	 * @return array<int, string> List of active feature slugs.
	 */
	public static function get_features(): array {
		$features = self::KNOWN_FREE_FEATURES;

		foreach ( self::FEATURE_TIERS as $feature => $tier ) {
			if ( self::has_feature( $feature ) ) {
				$features[] = $feature;
			}
		}

		return array_values( array_unique( $features ) );
	}

	/**
	 * Get the canonical purchase/pricing URL.
	 *
	 * @return string
	 */
	public static function get_pricing_url(): string {
		$url = self::PRICING_URL;
		if ( function_exists( 'apply_filters' ) ) {
			return (string) apply_filters( 'mhbo_pricing_url', $url );
		}
		return $url;
	}

	/**
	 * Get the canonical customer account portal URL (renewals, upgrades, downloads).
	 *
	 * @return string
	 */
	public static function get_account_url(): string {
		$url = self::ACCOUNT_URL;
		if ( function_exists( 'apply_filters' ) ) {
			return (string) apply_filters( 'mhbo_account_url', $url );
		}
		return $url;
	}

	/**
	 * Resolve the context-aware upgrade/purchase/renewal URL for the active package and license state.
	 *
	 * @return string
	 */
	public static function get_upgrade_url(): string {
		$url = self::TIER_STARTER === self::get_package_tier()
			? self::get_account_url()
			: self::get_pricing_url();

if ( function_exists( 'apply_filters' ) ) {
			return (string) apply_filters( 'mhbo_upgrade_url', $url );
		}
		return $url;
	}

	/**
	 * Flush tier-related transients and object cache entries.
	 * Targeted invalidation (does NOT use aggressive wp_cache_flush).
	 */
	public static function flush_cache(): void {
		self::flush_runtime_cache();
		
		if ( function_exists( 'delete_transient' ) ) {
			delete_transient( 'mhbo_effective_tier' );
			
		}

		if ( function_exists( 'wp_cache_delete' ) ) {
			wp_cache_delete( 'mhbo_effective_tier', 'mhbo' );
			
		}
	}
}
