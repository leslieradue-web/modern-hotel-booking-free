<?php declare(strict_types=1);

namespace MHBO\Core;

use MHBO\Core\Cache;
use MHBO\Core\HotelTime;
use MHBO\Core\Money;
use MHBO\Core\License;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Seasonal Rates - Apply seasonal pricing rules to bookings.
 * Handles rate adjustments from wp_mhbo_pricing_rules across all plugin editions.
 * Weekend and holiday rate adjustments are handled when commercial features are active.
 *
 * @package MHBO\Core
 * @since   2.6.0
 */
class SeasonalRates {

	private const RULESET_CACHE_KEY = 'seasonal_rules_all_v1';

	/**
	 * Per-request memoized ruleset and room-filtered rules.
	 *
	 * @var array{epoch: string, rules: list<object>|null, by_room: array<int, list<object>>}
	 */
	private static array $runtime = array(
		'epoch'   => '',
		'rules'   => null,
		'by_room' => array(),
	);

	/** @var array{raw: mixed, map: array<string, bool>} */
	private static array $weekend_days_memo = array(
		'raw' => null,
		'map' => array(),
	);

	/** @var array{raw: string|null, map: array<string, bool>} */
	private static array $holiday_dates_memo = array(
		'raw' => null,
		'map' => array(),
	);

	/**
	 * Reset per-request static caches (called on mhbo_cache_flushed and tests).
	 */
	public static function reset_runtime_cache(): void {
		self::$runtime            = array(
			'epoch'   => '',
			'rules'   => null,
			'by_room' => array(),
		);
		self::$weekend_days_memo  = array(
			'raw' => null,
			'map' => array(),
		);
		self::$holiday_dates_memo = array(
			'raw' => null,
			'map' => array(),
		);
	}

	/**
	 * Ensure static runtime caches match the current pricing/rooms version epoch.
	 */
	private static function ensure_epoch(): void {
		$epoch = Cache::get_version( Cache::TABLE_PRICING_RULES ) . ':' . Cache::get_version( Cache::TABLE_ROOMS );
		if ( self::$runtime['epoch'] !== $epoch ) {
			self::$runtime = array(
				'epoch'   => $epoch,
				'rules'   => null,
				'by_room' => array(),
			);
		}
	}

	/**
	 * Load the complete pricing ruleset once per request (memory -> versioned query cache -> DB).
	 *
	 * @return list<object>
	 */
	private static function load_ruleset(): array {
		self::ensure_epoch();

		if ( null !== self::$runtime['rules'] ) {
			return self::$runtime['rules'];
		}

		$cached = Cache::get_query( self::RULESET_CACHE_KEY, Cache::TABLE_PRICING_RULES );
		if ( is_array( $cached ) ) {
			$normalized             = array_values( array_filter( $cached, 'is_object' ) );
			self::$runtime['rules'] = $normalized;
			return $normalized;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table query; caching handled by Cache::get_query()/set_query() and per-request memoization above.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i ORDER BY priority ASC, id ASC',
				$wpdb->prefix . 'mhbo_pricing_rules'
			)
		);

		$rules                  = is_array( $results ) ? array_values( array_filter( $results, 'is_object' ) ) : array();
		self::$runtime['rules'] = $rules;
		Cache::set_query( self::RULESET_CACHE_KEY, $rules, Cache::TABLE_PRICING_RULES, 3600 );

		return $rules;
	}

	/**
	 * Resolve rules matching a specific room (global, room-type, or room-specific).
	 *
	 * @param int $room_id Room ID.
	 * @return list<object>
	 */
	private static function get_room_rules( int $room_id ): array {
		self::ensure_epoch();

		if ( isset( self::$runtime['by_room'][ $room_id ] ) ) {
			return self::$runtime['by_room'][ $room_id ];
		}

		$ruleset = self::load_ruleset();
		if ( array() === $ruleset ) {
			self::$runtime['by_room'][ $room_id ] = array();
			return array();
		}

		$room_type = Cache::get_room_type_id( $room_id );
		$matched   = array();

		foreach ( $ruleset as $rule ) {
			$rid = $rule->room_id ?? null;
			if ( null === $rid || ( 0 !== (int) $rid && (int) $rid !== $room_id ) ) {
				continue;
			}

			$tid = $rule->type_id ?? null;
			if ( null === $tid || ( 0 !== (int) $tid && ( $room_type <= 0 || (int) $tid !== $room_type ) ) ) {
				continue;
			}

			$matched[] = $rule;
		}

		self::$runtime['by_room'][ $room_id ] = $matched;
		return $matched;
	}

	/**
	 * Resolve active rules for a specific room and date (Y-m-d).
	 *
	 * @param int    $room_id Room ID.
	 * @param string $date    Date string (YYYY-MM-DD).
	 * @return list<object>
	 */
	private static function get_rules_for_room_date( int $room_id, string $date ): array {
		$d          = substr( $date, 0, 10 );
		$room_rules = self::get_room_rules( $room_id );
		$active     = array();

		foreach ( $room_rules as $rule ) {
			$start = substr( (string) ( $rule->start_date ?? '' ), 0, 10 );
			$end   = substr( (string) ( $rule->end_date ?? '' ), 0, 10 );
			if ( '' !== $start && '' !== $end && $start <= $d && $end >= $d ) {
				$active[] = $rule;
			}
		}

		return $active;
	}

	/**
	 * Wire up pricing hooks.
	 */
	public function init(): void {
		// Preferred precision-safe filter
		add_filter( 'mhbo_calculate_stay_price_money', array( $this, 'apply_seasonal_rules_money' ), 10, 3 );

		// Allow on-demand initialization for AJAX/REST/POST requests
		add_action( 'mhbo_pro_pricing_init', array( $this, 'init' ), 1 );
	}

	/**
	 * Apply seasonal pricing rules to the base price using Money objects.
	 * Also applies weekend and holiday pricing if Pro is active.
	 *
	 * Conflict resolution (when a day is both a weekend and a holiday in Pro):
	 *  - mhbo_apply_weekend_to_holidays = 1 (default): use the larger of the two adjustments.
	 *  - mhbo_apply_weekend_to_holidays = 0: stack both adjustments.
	 *
	 * @param Money  $price   Current price object.
	 * @param int    $room_id The room ID.
	 * @param string $date    Date string (YYYY-MM-DD).
	 * @return Money Modified price.
	 */
	public function apply_seasonal_rules_money( Money $price, int $room_id, string $date ): Money {
		$rules = self::get_rules_for_room_date( $room_id, $date );

		foreach ( $rules as $rule ) {
			// Only process seasonal rules (the default rule_type for all admin-created rules).
			if ( isset( $rule->rule_type ) && 'seasonal' !== $rule->rule_type ) {
				continue;
			}

			$operation    = $rule->operation ?? '';
			$amount_float = (float) ( $rule->amount ?? '0' );

			if ( 0.0 === $amount_float ) {
				continue;
			}

			$abs_amount  = (string) abs( $amount_float );
			$is_discount = $amount_float < 0;

			// Support both legacy operations ('increase'/'decrease'/'percentage')
			// and current admin-saved values ('fixed'/'percent').
			// 'fixed' uses the amount sign to distinguish surcharge vs. discount.
			if ( 'increase' === $operation || ( 'fixed' === $operation && ! $is_discount ) ) {
				$price = $price->add( Money::fromDecimal( $abs_amount, $price->getCurrency() ) );
			} elseif ( 'decrease' === $operation || ( 'fixed' === $operation && $is_discount ) ) {
				$price = $price->subtract( Money::fromDecimal( $abs_amount, $price->getCurrency() ) );
			} elseif ( 'percentage' === $operation || 'percent' === $operation ) {
				// Use Money::multiply for safe percentage math; respect sign for discounts.
				$multiplier = function_exists( 'bcdiv' )
					? bcdiv( $abs_amount, '100', 4 )
					: (string) ( (float) $abs_amount / 100 );
				$delta      = $price->multiply( $multiplier );
				$price      = $is_discount ? $price->subtract( $delta ) : $price->add( $delta );
			}
		}

		// --- Weekend & Holiday pricing (Pro-only feature) ---
		if ( class_exists( \MHBO\Core\License::class ) && false ) {
			$price = $this->apply_weekend_holiday_pricing( $price, $date );
		}

		// Ensure price never goes below zero (floor at 1 cent).
		if ( $price->isNegative() || $price->isZero() ) {
			return Money::fromDecimal( '0.01', $price->getCurrency() );
		}

		return $price;
	}

	/**
	 * Apply weekend and/or holiday pricing adjustments for a single day (Pro feature).
	 *
	 * @param Money  $price Current day price (after seasonal DB rules).
	 * @param string $date  Date string (YYYY-MM-DD).
	 * @return Money Adjusted price.
	 */
	private function apply_weekend_holiday_pricing( Money $price, string $date ): Money {
		$weekend_enabled = (bool) get_option( 'mhbo_weekend_pricing_enabled', 0 );
		$holiday_enabled = (bool) get_option( 'mhbo_holiday_pricing_enabled', 0 );

		if ( ! $weekend_enabled && ! $holiday_enabled ) {
			return $price;
		}

		$is_weekend = false;
		$is_holiday = false;

		// Check weekend match.
		if ( $weekend_enabled ) {
			$weekend_days_raw = get_option( 'mhbo_weekend_days', array( 'friday', 'saturday', 'sunday' ) );
			if ( $weekend_days_raw !== self::$weekend_days_memo['raw'] ) {
				$weekend_days = $weekend_days_raw;
				if ( ! is_array( $weekend_days ) ) {
					$weekend_days = ( is_string( $weekend_days ) && '' !== $weekend_days )
						? explode( ',', $weekend_days )
						: array();
				}
				self::$weekend_days_memo = array(
					'raw' => $weekend_days_raw,
					'map' => array_fill_keys( array_map( 'strval', $weekend_days ), true ),
				);
			}
			$day_name   = HotelTime::day_name( $date );
			$is_weekend = isset( self::$weekend_days_memo['map'][ $day_name ] );
		}

		// Check holiday match.
		if ( $holiday_enabled ) {
			$holiday_dates_raw = (string) get_option( 'mhbo_holiday_dates', '' );
			if ( $holiday_dates_raw !== self::$holiday_dates_memo['raw'] ) {
				$parsed_holidays          = '' !== $holiday_dates_raw
					? array_filter( array_map( 'trim', explode( ',', $holiday_dates_raw ) ), static fn( string $d ): bool => '' !== $d )
					: array();
				self::$holiday_dates_memo = array(
					'raw' => $holiday_dates_raw,
					'map' => array_fill_keys( $parsed_holidays, true ),
				);
			}
			$is_holiday = isset( self::$holiday_dates_memo['map'][ $date ] );
		}

		if ( ! $is_weekend && ! $is_holiday ) {
			return $price;
		}

		// Conflict resolution when a day is both a weekend and a holiday.
		if ( $is_weekend && $is_holiday ) {
			$use_larger = (bool) get_option( 'mhbo_apply_weekend_to_holidays', 1 );

			$weekend_price = self::apply_modifier(
				$price,
				(float) get_option( 'mhbo_weekend_rate_multiplier', 1.2 ),
				(string) get_option( 'mhbo_weekend_modifier_type', 'multiplier' )
			);
			$holiday_price = self::apply_modifier(
				$price,
				(float) get_option( 'mhbo_holiday_rate_modifier', 1.2 ),
				(string) get_option( 'mhbo_holiday_modifier_type', 'multiplier' )
			);

			if ( $use_larger ) {
				// Use whichever adjustment yields the higher price.
				return $weekend_price->compare( $holiday_price ) >= 0 ? $weekend_price : $holiday_price;
			}

			// Stack both: apply weekend first, then holiday on top.
			return self::apply_modifier(
				$weekend_price,
				(float) get_option( 'mhbo_holiday_rate_modifier', 1.2 ),
				(string) get_option( 'mhbo_holiday_modifier_type', 'multiplier' )
			);
		}

		if ( $is_weekend ) {
			return self::apply_modifier(
				$price,
				(float) get_option( 'mhbo_weekend_rate_multiplier', 1.2 ),
				(string) get_option( 'mhbo_weekend_modifier_type', 'multiplier' )
			);
		}

		// Holiday only.
		return self::apply_modifier(
			$price,
			(float) get_option( 'mhbo_holiday_rate_modifier', 1.2 ),
			(string) get_option( 'mhbo_holiday_modifier_type', 'multiplier' )
		);
	}

	/**
	 * Apply a single pricing modifier (multiplier / percent / fixed) to a Money value.
	 *
	 * @param Money  $price Current price.
	 * @param float  $value Modifier value (e.g. 1.2 for multiplier, 20 for percent/fixed).
	 * @param string $type  'multiplier' | 'percent' | 'fixed'.
	 * @return Money Adjusted price (guaranteed >= 0.01).
	 */
	public static function apply_modifier( Money $price, float $value, string $type ): Money {
		if ( 0.0 === $value ) {
			return $price;
		}

		$result = match ( $type ) {
			'multiplier' => ( $value <= 0.0 )
				? $price
				: $price->multiply( (string) $value ),

			'percent'    => ( function () use ( $price, $value ): Money {
				$clamped_val = $value < -100.0 ? -100.0 : $value;
				$is_discount = $clamped_val < 0.0;
				$abs_val     = abs( $clamped_val );
				$multiplier  = function_exists( 'bcdiv' )
					? bcdiv( (string) $abs_val, '100', 4 )
					: (string) ( $abs_val / 100 );
				$delta       = $price->multiply( $multiplier );
				return $is_discount ? $price->subtract( $delta ) : $price->add( $delta );
			} )(),

			'fixed'      => ( function () use ( $price, $value ): Money {
				$is_discount = $value < 0.0;
				$abs_val     = abs( $value );
				$money_delta = Money::fromDecimal( (string) $abs_val, $price->getCurrency() );
				return $is_discount ? $price->subtract( $money_delta ) : $price->add( $money_delta );
			} )(),

			default      => $price,
		};

		$floor = Money::fromDecimal( '0.01', $price->getCurrency() );
		if ( $result->lessThan( $floor ) ) {
			$result = $floor;
		}

		return $result;
	}
}
