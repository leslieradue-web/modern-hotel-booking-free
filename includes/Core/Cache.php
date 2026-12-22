<?php declare(strict_types=1);

namespace MHBO\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cache Management Utility
 * 
 * Implements Rule 13: Row-level caching with separate version tracking 
 * for each data table to ensure maximum performance and data integrity.
 */
class Cache {

	/**
	 * Runtime static cache for single-request performance.
	 *
	 * @var array<string, mixed>
	 */
	private static array $runtime_cache = array();

	/**
     * Number of database transient rows removed during the latest clear_database_transients() run.
     */
    private static int $last_purged_db_rows = 0;

	/**
	 * Connected page cache providers flushed during the latest flush_page_caches() run.
	 *
	 * @var list<string>
	 */
	private static array $last_flushed_page_caches = array();

	/**
	 * Get the row count deleted by the most recent clear_database_transients() call.
	 */
	public static function get_last_purged_db_rows(): int {
		return self::$last_purged_db_rows;
	}

	/**
	 * Get the connected page cache provider slugs purged by the most recent flush_page_caches() call.
	 *
	 * @return list<string>
	 */
	public static function get_last_flushed_page_caches(): array {
		return self::$last_flushed_page_caches;
	}

	/**
     * Get a memoized option value for single-request performance.
     *
     * @param string $option        Option name.
     * @param mixed  $default_value Default fallback if option does not exist.
     */
    public static function get_option( string $option, mixed $default_value = null ): mixed {
		if ( array_key_exists( $option, self::$runtime_cache ) ) {
			return self::$runtime_cache[ $option ];
		}

		$val                            = get_option( $option, $default_value );
		self::$runtime_cache[ $option ] = $val;
		return $val;
	}

	/**
	 * Check if MHBO caching is enabled via settings.
	 */
	public static function is_enabled(): bool {
		return (bool) self::get_option( 'mhbo_cache_enabled', 1 );
	}

	/**
	 * Runtime memory cache for table existence checks.
	 *
	 * @var array<string, bool>
	 */
	private static array $tables_exist = array();

	/**
	 * Check if a custom table exists, using static memory and transient caching.
	 * Dramatically cuts redundant MySQL metadata dictionary queries across admin and front-end requests.
	 *
	 * @param string $table_name Full table name (e.g. {$wpdb->prefix}mhbo_guests).
	 * @return bool
	 */
	public static function table_exists( string $table_name ): bool {
		if ( isset( self::$tables_exist[ $table_name ] ) ) {
			return self::$tables_exist[ $table_name ];
		}

		$transient_key = 'mhbo_tbl_ok_' . md5( $table_name );
		$cached        = get_transient( $transient_key );
		if ( '1' === $cached ) {
			self::$tables_exist[ $table_name ] = true;
			return true;
		}

		global $wpdb;
		$escaped_like = ( is_object( $wpdb ) && method_exists( $wpdb, 'esc_like' ) ) ? $wpdb->esc_like( $table_name ) : addcslashes( $table_name, '_%\\' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached via transient & memory above.
		$found        = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $escaped_like ) ) === $table_name );
		if ( $found ) {
			set_transient( $transient_key, '1', DAY_IN_SECONDS );
		}

		self::$tables_exist[ $table_name ] = $found;
		return $found;
	}

	/**
	 * Mark a table as existing (e.g. right after creation).
	 *
	 * @param string $table_name
	 */
	public static function mark_table_exists( string $table_name ): void {
		self::$tables_exist[ $table_name ] = true;
		set_transient( 'mhbo_tbl_ok_' . md5( $table_name ), '1', DAY_IN_SECONDS );
	}

	/**
	 * Invalidate table existence cache (e.g. on table drop).
	 *
	 * @param string $table_name
	 */
	public static function forget_table_exists( string $table_name ): void {
		unset( self::$tables_exist[ $table_name ] );
		delete_transient( 'mhbo_tbl_ok_' . md5( $table_name ) );
	}

	/**
	 * Cache group for all MHBO data.
	 */
	const GROUP = 'mhbo_cache';

	/**
	 * Probe whether WordPress transient storage can write, read back, and delete a fresh key.
	 *
	 * Uses a unique key and value per probe to avoid WordPress core's update_option()
	 * returning false on unchanged values in database-transient mode and to prevent races
	 * between concurrent admin requests. Always deletes the probe transient in a finally block.
	 *
	 * @return bool True when write + read-after-write succeed, false otherwise.
	 */
	public static function probe_transient_storage(): bool {
		$nonce       = strtolower( wp_generate_password( 12, false, false ) );
		$probe_key   = 'mhbo_cache_probe_' . $nonce;
		$probe_value = 'ok_' . $nonce;

		try {
			$written = set_transient( $probe_key, $probe_value, 60 );
			if ( ! $written ) {
				return false;
			}

			return get_transient( $probe_key ) === $probe_value;
		} catch ( \Throwable ) {
			return false;
		} finally {
			try {
				delete_transient( $probe_key );
			} catch ( \Throwable ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Best-effort cleanup when a cache drop-in throws.
			}
		}
	}

	/**
	 * Return the TTL (in seconds) for cached calendar payloads.
	 *
	 * Uses 12 hours when a persistent external object cache (Redis/Memcached) is active,
	 * and a leaner 2 hours in standard database-transient mode to prevent wp_options bloat.
	 *
	 * @return int Positive expiration time in seconds.
	 */
	public static function get_calendar_payload_ttl(): int {
		$using_ext_cache = function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache();
		$default_ttl     = $using_ext_cache ? 12 * HOUR_IN_SECONDS : 2 * HOUR_IN_SECONDS;
		$filtered        = apply_filters( 'mhbo_calendar_payload_ttl', $default_ttl, $using_ext_cache );

		return max( 60, is_numeric( $filtered ) ? (int) $filtered : $default_ttl );
	}

	/**
	 * Explicit allowlist of cache-only transient prefixes safe to purge.
	 * Protects transactional/security transients (Stripe PaymentIntent secrets,
	 * checkout holds, payment idempotency keys, coupon dedup guards, rate-limit
	 * lockouts, iCal sync mutexes/UIDs, active AI chat sessions, email dedup).
	 *
	 * @var list<string>
	 */
	public const CACHE_TRANSIENT_PREFIXES = array(
		'mhbo_cal_payload_',
		'mhbo_avail_',
		'mhbo_widget_',
		'mhbo_dashboard_',
		'mhbo_analytics_rollup',
		'mhbo_kpi_',
		'mhbo_occ_',
		'mhbo_tbl_ok_',
		'mhbo_coupons_table_ok',
		'mhbo_kb_cache',
		'mhbo_ai_catalog_',
		'mhbo_mcp_feed_',
		'mhbo_detected_guest_portal_page',
		'mhbo_ical_platform_sources',
		'mhbo_cache_health_probe',
		'mhbo_cache_probe_',
	);

	/**
	 * Available tables for versioning.
	 */
	const TABLE_BOOKINGS           = 'bookings';
	const TABLE_ROOM_TYPES         = 'room_types';
	const TABLE_ROOMS              = 'rooms';
	const TABLE_PRICING_RULES      = 'pricing_rules';
	const TABLE_ICAL_CONNECTIONS   = 'ical_connections';
	const TABLE_SETTINGS           = 'settings';
	const TABLE_CALENDAR_OVERRIDES = 'calendar_overrides';
	const TABLE_GUESTS             = 'guests';

	/**
	 * Get the current version of a data table.
	 *
	 * @param string $table The table identifier (use class constants).
	 * @return int The current version number.
	 */
	public static function get_version( string $table ): int {
		// 2026 BP: Request-level static caching to avoid redundant get_option calls.
		if ( isset( self::$runtime_cache[ 'v_' . $table ] ) ) {
			return (int) self::$runtime_cache[ 'v_' . $table ];
		}

		$version = (int) get_option( "mhbo_v_{$table}", 1 );
		if ( $version < 1 ) {
			$version = 1;
			update_option( "mhbo_v_{$table}", 1 );
		}

		self::$runtime_cache[ 'v_' . $table ] = $version;
		return $version;
	}

	/**
	 * Increment the version of a data table.
	 * This effectively invalidates all cached queries related to this table.
	 *
	 * @param string $table The table identifier (use class constants).
	 */
	public static function bump( string $table ): void {
		$option_name = "mhbo_v_{$table}";
		$version     = null;

		global $wpdb;
		if ( $wpdb instanceof \wpdb && ! empty( $wpdb->options ) ) {
			// Atomic SQL increment avoids lost updates under concurrent booking/iCal requests.
			$prepared_update = $wpdb->prepare(
				'UPDATE %i SET option_value = CAST(option_value AS UNSIGNED) + 1 WHERE option_name = %s',
				$wpdb->options,
				$option_name
			);
			if ( is_string( $prepared_update ) && '' !== $prepared_update ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Atomic version counter increment prepared immediately above.
				$updated = $wpdb->query( $prepared_update );
				if ( is_int( $updated ) && $updated > 0 ) {
					$prepared_select = $wpdb->prepare(
						'SELECT option_value FROM %i WHERE option_name = %s',
						$wpdb->options,
						$option_name
					);
					if ( is_string( $prepared_select ) && '' !== $prepared_select ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Reads freshly incremented atomic counter immediately after UPDATE.
						$db_val = $wpdb->get_var( $prepared_select );
						if ( is_numeric( $db_val ) && (int) $db_val >= 1 ) {
							$version = (int) $db_val;
							wp_cache_delete( $option_name, 'options' );
							wp_cache_delete( 'alloptions', 'options' );
						}
					}
				}
			}
		}

		if ( null === $version ) {
			$version = self::get_version( $table ) + 1;
			update_option( $option_name, $version );
		}

		// Immediately memoize new version in runtime cache for subsequent lookups in this request.
		self::$runtime_cache[ 'v_' . $table ] = $version;

		// Ensure all versioned transients are effectively "cleared" by the new version number
		// for any process checking them subsequently.
	}

	/**
	 * Invalidate all cached queries for a given table.
	 *
	 * @param string $table The table identifier (use class constants).
	 */
	public static function invalidate_table( string $table ): void {
		self::bump( $table );
		if ( in_array( $table, array( self::TABLE_BOOKINGS, self::TABLE_ROOMS, self::TABLE_ROOM_TYPES, self::TABLE_GUESTS ), true ) ) {
			self::clear_dashboard_transients();
		}
	}

	/**
	 * Purge all MHBO caches, bump table generations, flush WordPress 6.1+ / 7.2+ object cache groups, and clean transient DB records.
	 *
	 * @param list<string> $skip_tables Optional table identifiers already bumped in the current operation.
	 * @return bool Always true on completion.
	 */
	public static function flush_all( array $skip_tables = array() ): bool {
		$tables = array(
			self::TABLE_CALENDAR_OVERRIDES,
			self::TABLE_BOOKINGS,
			self::TABLE_ROOM_TYPES,
			self::TABLE_ROOMS,
			self::TABLE_PRICING_RULES,
			self::TABLE_ICAL_CONNECTIONS,
			self::TABLE_SETTINGS,
			self::TABLE_GUESTS,
		);

		// 1. Increment generation numbers for all data tables (skipping tables just bumped by the caller).
		foreach ( $tables as $table ) {
			if ( ! in_array( $table, $skip_tables, true ) ) {
				self::bump( $table );
			}
		}

		// 2. Clear static in-memory caches for the current PHP lifecycle.
		self::$runtime_cache = array();
		self::$tables_exist  = array();

		// 3. WordPress 6.1+ / 7.2+ Object Cache Group Flushing (only when drop-in supports flush_group).
		$groups = array(
			self::GROUP,
			'mhbo',
			'mhbo_bookings',
			'mhbo_rooms',
			'mhbo_guests',
			'mhbo_privacy',
			'mhbo_coupons',
		);
		if (
			function_exists( 'wp_cache_flush_group' )
			&& function_exists( 'wp_cache_supports' )
			&& wp_cache_supports( 'flush_group' )
		) {
			foreach ( $groups as $group ) {
				try {
					wp_cache_flush_group( $group );
				} catch ( \Throwable ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Ensure drop-in exceptions do not abort remaining cache flushes.
				}
			}
		}

		// 4. Fallback manual key deletion for persistent drop-ins lacking group flush support.
		$global_keys = array(
			array( 'mhbo_all_rooms', 'mhbo_rooms' ),
			array( 'mhbo_room_types_all', 'mhbo' ),
			array( 'mhbo_pricing_rules_all', 'mhbo' ),
			array( 'mhbo_coupons_table_ok', 'mhbo_coupons' ),
		);
		foreach ( $global_keys as $item ) {
			wp_cache_delete( $item[0], $item[1] );
		}

		// 5. Clear all dashboard, widget, known unversioned, and DB-backed availability transients.
		self::clear_dashboard_transients();
		self::clear_known_cache_transients();
		self::clear_database_transients();

		// 6. Invalidate third-party external page caches (LiteSpeed, WP Rocket, W3TC, etc.).
		self::flush_page_caches();

		// 7. Fire standard WordPress action hooks.
		do_action( 'mhbo_cache_flushed' );
		do_action( 'mhbo_cache_purged' );

		return true;
	}

	/**
	 * Delete known unversioned cache-only transients via WordPress API.
	 * Ensures external object-cache drop-ins also clear unversioned cache entries.
	 */
	public static function clear_known_cache_transients(): void {
		$static_keys = array(
			'mhbo_kb_cache',
			'mhbo_coupons_table_ok',
			'mhbo_detected_guest_portal_page',
			'mhbo_ical_platform_sources',
			'mhbo_mcp_feed_hotels',
			'mhbo_mcp_feed_prices',
			'mhbo_cache_health_probe',
		);

		foreach ( $static_keys as $key ) {
			delete_transient( $key );
		}

		foreach ( array( 'gemini', 'openai', 'anthropic' ) as $provider ) {
			delete_transient( 'mhbo_ai_catalog_' . $provider );
		}
	}

	/**
	 * Delete cached transient records from wp_options table when external object cache is not in use.
	 * Only removes allowlisted cache-only prefixes so transactional holds, idempotency locks,
	 * rate-limit counters, iCal mutexes, and active AI chat sessions are never evicted.
	 */
	public static function clear_database_transients(): int {
		self::$last_purged_db_rows = 0;

		if ( function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache() ) {
			return 0;
		}

		global $wpdb;
		if ( ! $wpdb instanceof \wpdb || empty( $wpdb->options ) ) {
			return 0;
		}

		$patterns = array();
		foreach ( self::CACHE_TRANSIENT_PREFIXES as $prefix ) {
			foreach ( array( '_transient_', '_transient_timeout_', '_site_transient_', '_site_transient_timeout_' ) as $wp_prefix ) {
				$raw_prefix = $wp_prefix . $prefix;
				$escaped    = method_exists( $wpdb, 'esc_like' )
					? $wpdb->esc_like( $raw_prefix )
					: addcslashes( $raw_prefix, '_%\\' );
				$patterns[] = $escaped . '%';
			}
		}

		$where_clause = implode( ' OR ', array_fill( 0, count( $patterns ), 'option_name LIKE %s' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Deterministic LIKE %s list from CACHE_TRANSIENT_PREFIXES constant.
		$prepared = $wpdb->prepare( 'DELETE FROM %i WHERE ' . $where_clause, $wpdb->options, ...$patterns );
		if ( is_string( $prepared ) && '' !== $prepared ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
			$deleted                   = $wpdb->query( $prepared );
			self::$last_purged_db_rows = ( is_int( $deleted ) && $deleted > 0 ) ? $deleted : 0;
		}

		return self::$last_purged_db_rows;
	}

	/**
	 * Invalidate external page caches (LiteSpeed, WP Rocket, W3TC, WP Super Cache, SG Optimizer, Autoptimize).
	 *
	 * Isolates each provider in its own try/catch so a failure in one caching plugin never prevents
	 * the remaining caches from purging.
	 *
	 * @return list<string> Provider slugs purged during this call.
	 */
	public static function flush_page_caches(): array {
		self::$last_flushed_page_caches = array();

		// LiteSpeed Cache.
		try {
			if ( has_action( 'litespeed_purge_all' ) ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party LiteSpeed Cache hook.
				do_action( 'litespeed_purge_all', 'MHBO cache flush' );
				self::$last_flushed_page_caches[] = 'litespeed';
			} elseif ( class_exists( 'LiteSpeed\\Purge' ) ) {
				$litespeed_cb = array( 'LiteSpeed\\Purge', 'purge_all' );
				if ( is_callable( $litespeed_cb ) ) {
					\call_user_func( $litespeed_cb, 'MHBO cache flush' );
					self::$last_flushed_page_caches[] = 'litespeed';
				}
			}
		} catch ( \Throwable ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Isolate third-party cache failures.
		}

		// WP Rocket.
		try {
			if ( function_exists( 'rocket_clean_domain' ) ) {
				\call_user_func( 'rocket_clean_domain' );
				self::$last_flushed_page_caches[] = 'wp_rocket';
			}
		} catch ( \Throwable ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Isolate third-party cache failures.
		}

		// W3 Total Cache.
		try {
			if ( function_exists( 'w3tc_flush_all' ) ) {
				\call_user_func( 'w3tc_flush_all' );
				self::$last_flushed_page_caches[] = 'w3tc';
			} elseif ( function_exists( 'w3tc_pgcache_flush' ) ) {
				\call_user_func( 'w3tc_pgcache_flush' );
				self::$last_flushed_page_caches[] = 'w3tc';
			}
		} catch ( \Throwable ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Isolate third-party cache failures.
		}

		// WP Super Cache (prefer multisite-safe wp_cache_clear_cache() over low-level wp_cache_clean_cache()).
		try {
			if ( function_exists( 'wp_cache_clear_cache' ) ) {
				$blog_id = is_multisite() ? get_current_blog_id() : 0;
				\call_user_func( 'wp_cache_clear_cache', $blog_id );
				self::$last_flushed_page_caches[] = 'wp_super_cache';
			} elseif ( function_exists( 'wp_cache_clean_cache' ) ) {
				global $file_prefix;
				\call_user_func( 'wp_cache_clean_cache', is_string( $file_prefix ) ? $file_prefix : '', true );
				self::$last_flushed_page_caches[] = 'wp_super_cache';
			}
		} catch ( \Throwable ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Isolate third-party cache failures.
		}

		// SiteGround Optimizer / Speed Optimizer.
		try {
			if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
				\call_user_func( 'sg_cachepress_purge_cache' );
				self::$last_flushed_page_caches[] = 'sg_optimizer';
			} elseif ( has_action( 'sg_cachepress_purge_cache' ) ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party SiteGround Speed Optimizer hook.
				do_action( 'sg_cachepress_purge_cache' );
				self::$last_flushed_page_caches[] = 'sg_optimizer';
			}
		} catch ( \Throwable ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Isolate third-party cache failures.
		}

		// Autoptimize.
		try {
			if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
				\call_user_func( array( 'autoptimizeCache', 'clearall' ) );
				self::$last_flushed_page_caches[] = 'autoptimize';
			}
		} catch ( \Throwable ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Isolate third-party cache failures.
		}

		return self::$last_flushed_page_caches;
	}

	/**
	 * Rule 13: Clear all active dashboard and analytics transients.
	 *
	 * @since 2.3.8
	 */
	public static function clear_dashboard_transients(): void {
		$dates = array_unique( array( HotelTime::today(), wp_date( 'Y-m-d' ) ) );

		delete_transient( 'mhbo_analytics_rollup_data' );

		foreach ( $dates as $today ) {
			delete_transient( 'mhbo_widget_ops_v270_' . $today );
			delete_transient( 'mhbo_widget_pro_v270_' . $today );
			delete_transient( 'mhbo_dashboard_ops_v270_' . $today );
		}
	}

	/**
	 * Get a cached query result.
	 *
	 * @param string $key Unique query key (e.g. sql hash).
	 * @param string $table Table to track version against.
	 * @return mixed Cached data or false on miss.
	 */
	public static function get_query( string $key, string $table ): mixed {
		if ( ! self::is_enabled() ) {
			return false;
		}

		$version = self::get_version( $table );
		return wp_cache_get( "q_{$key}_v{$version}", self::GROUP );
	}

	/**
	 * Cache a query result.
	 *
	 * @param string $key Unique query key.
	 * @param mixed  $data Data to cache.
	 * @param string $table Table to track version against.
	 * @param int    $expire Expiration in seconds (default 1 hour).
	 * @return bool True on success, false on failure.
	 */
	public static function set_query( string $key, mixed $data, string $table, int $expire = 3600 ): bool {
		if ( ! self::is_enabled() ) {
			return false;
		}

		$version = self::get_version( $table );
		// phpcs:ignore WordPressVIPMinimum.Performance.LowExpiryCacheTime.CacheTimeUndetermined -- Dynamic cache expiry parameter.
		return wp_cache_set( "q_{$key}_v{$version}", $data, self::GROUP, $expire );
	}

	/**
	 * Get a cached single row (row-level caching).
	 *
	 * @param string|int $id Unique identifier for the row.
	 * @param string     $table Table to track version against.
	 * @return mixed Cached data or false on miss.
	 */
	public static function get_row( string|int $id, string $table ): mixed {
		if ( ! self::is_enabled() ) {
			return false;
		}

		$version = self::get_version( $table );
		return wp_cache_get( "r_{$table}_{$id}_v{$version}", self::GROUP );
	}

	/**
	 * Cache a single row (row-level caching).
	 *
	 * @param string|int $id Unique identifier for the row.
	 * @param mixed      $data Data to cache.
	 * @param string     $table Table to track version against.
	 * @param int        $expire Expiration in seconds (default 1 hour).
	 * @return bool True on success, false on failure.
	 */
	public static function set_row( string|int $id, mixed $data, string $table, int $expire = 3600 ): bool {
		if ( ! self::is_enabled() ) {
			return false;
		}

		$version = self::get_version( $table );
		// phpcs:ignore WordPressVIPMinimum.Performance.LowExpiryCacheTime.CacheTimeUndetermined -- Dynamic cache expiry parameter.
		return wp_cache_set( "r_{$table}_{$id}_v{$version}", $data, self::GROUP, $expire );
	}

	/**
	 * Get a versioned transient. 
	 * RATIONALE: Persistent caching even without object cache (Redis/Memcached).
	 *
	 * @param string $key   Unique cache key.
	 * @param string $table Controlling table version.
	 * @return mixed Data or false.
	 */
	public static function get_transient_versioned( string $key, string $table ): mixed {
		if ( ! self::is_enabled() ) {
			return false;
		}

		$version = self::get_version( $table );
		return get_transient( "mhbo_{$key}_v{$version}" );
	}

	/**
	 * Set a versioned transient.
	 *
	 * @param string $key    Unique cache key.
	 * @param mixed  $data   Value to cache.
	 * @param string $table  Controlling table version.
	 * @param int    $expire Expiration (default 12 hours for persistent cache).
	 * @return bool
	 */
	public static function set_transient_versioned( string $key, mixed $data, string $table, int $expire = 43200 ): bool {
		if ( ! self::is_enabled() ) {
			return false;
		}

		$version = self::get_version( $table );
		return set_transient( "mhbo_{$key}_v{$version}", $data, $expire );
	}

	/**
	 * Get monthly availability cache transient.
	 *
	 * @param int $year    Year (e.g. 2026)
	 * @param int $month   Month (1-12)
	 * @param int $room_id Room ID (0 for all rooms)
	 * @return mixed Cached data or false
	 */
	public static function get_month_availability( int $year, int $month, int $room_id = 0 ): mixed {
		if ( ! self::is_enabled() ) {
			return false;
		}

		$key = sprintf( 'avail_%04d_%02d_r%d', $year, $month, $room_id );
		return self::get_transient_versioned( $key, self::TABLE_BOOKINGS );
	}

	/**
	 * Set monthly availability cache transient.
	 *
	 * @param int   $year    Year
	 * @param int   $month   Month
	 * @param int   $room_id Room ID
	 * @param mixed $data    Availability data
	 * @param int   $expire  Expiration in seconds (default 12 hours)
	 * @return bool
	 */
	public static function set_month_availability( int $year, int $month, int $room_id, mixed $data, int $expire = 43200 ): bool {
		if ( ! self::is_enabled() ) {
			return false;
		}

		$key = sprintf( 'avail_%04d_%02d_r%d', $year, $month, $room_id );
		return self::set_transient_versioned( $key, $data, self::TABLE_BOOKINGS, $expire );
	}

	/**
	 * Invalidate transient caches for a specific date range without dropping unrelated months.
	 *
	 * @param string $check_in  YYYY-MM-DD
	 * @param string $check_out YYYY-MM-DD
	 * @param int    $room_id   Room ID (0 for all)
	 */
	public static function invalidate_date_range( string $check_in, string $check_out, int $room_id = 0 ): void {
		try {
			$tz    = HotelTime::timezone();
			$start = new \DateTimeImmutable( $check_in, $tz );
			$end   = ( new \DateTimeImmutable( $check_out, $tz ) )->modify( '+1 day' );

			$interval = new \DateInterval( 'P1M' );
			$period   = new \DatePeriod( new \DateTimeImmutable( $start->format( 'Y-m-01' ), $tz ), $interval, $end );

			$version = self::get_version( self::TABLE_BOOKINGS );
			foreach ( $period as $dt ) {
				$y = (int) $dt->format( 'Y' );
				$m = (int) $dt->format( 'm' );
				delete_transient( sprintf( 'mhbo_avail_%04d_%02d_r%d_v%d', $y, $m, $room_id, $version ) );
				delete_transient( sprintf( 'mhbo_avail_%04d_%02d_r0_v%d', $y, $m, $version ) );
			}
		} catch ( \Exception ) {
			// Fallback to table invalidation
			self::bump( self::TABLE_BOOKINGS );
		}
	}

	/**
	 * Rule 13: Invalidate all booking-related caches.
	 * Bumps bookings version and rooms version (as bookings affect room availability).
	 */
	public static function invalidate_booking( int $booking_id = 0, int $room_id = 0 ): void {
		self::bump( self::TABLE_BOOKINGS );
		self::bump( self::TABLE_ROOMS ); // Availability changes

		if ( $booking_id > 0 ) {
			wp_cache_delete( 'mhbo_booking_' . $booking_id, 'mhbo_bookings' );
		}

		if ( $room_id > 0 ) {
			wp_cache_delete( 'mhbo_room_' . $room_id, 'mhbo_rooms' );
		}

		// Clear dashboard/widget transients via comprehensive routine
		self::clear_dashboard_transients();
	}

	/**
	 * Rule 13: Invalidate room-related caches.
	 *
	 * @param int $room_id Optional room ID for targeted key deletion.
	 */
	public static function invalidate_rooms( int $room_id = 0 ): void {
		self::bump( self::TABLE_ROOMS );
		self::bump( self::TABLE_ROOM_TYPES );
		wp_cache_delete( 'mhbo_all_rooms', 'mhbo_rooms' );
		wp_cache_delete( 'mhbo_room_types_all', 'mhbo' );
		if ( $room_id > 0 ) {
			wp_cache_delete( 'mhbo_room_' . $room_id, 'mhbo_rooms' );
			wp_cache_delete( 'mhbo_room_type_id_' . $room_id, 'mhbo' );
		}
		do_action( 'mhbo_rooms_invalidated' );
	}

	/**
	 * Resolve the type_id for a room via versioned TABLE_ROOMS cache.
	 *
	 * @param int $room_id Room ID.
	 * @return int Room type ID (0 when missing).
	 */
	public static function get_room_type_id( int $room_id ): int {
		if ( $room_id <= 0 ) {
			return 0;
		}

		$rt_key = 'rt_' . self::get_version( self::TABLE_ROOMS ) . '_' . $room_id;
		if ( isset( self::$runtime_cache[ $rt_key ] ) ) {
			return (int) self::$runtime_cache[ $rt_key ];
		}

		$cached = self::get_row( 'room_type_id_' . $room_id, self::TABLE_ROOMS );
		if ( false !== $cached && is_numeric( $cached ) ) {
			self::$runtime_cache[ $rt_key ] = (int) $cached;
			return (int) $cached;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached via versioned TABLE_ROOMS object cache.
		$type_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT type_id FROM %i WHERE id = %d',
				$wpdb->prefix . 'mhbo_rooms',
				$room_id
			)
		);

		self::$runtime_cache[ $rt_key ] = $type_id;
		self::set_row( 'room_type_id_' . $room_id, $type_id, self::TABLE_ROOMS, 3600 );
		return $type_id;
	}

	/**
	 * Prune expired MHBO transients in bounded batches to prevent wp_options bloat.
	 *
	 * @param int $batch_limit Maximum expired transients to purge per run.
	 * @return int Number of expired transients removed.
	 */
	public static function prune_expired_transients( int $batch_limit = 200 ): int {
		if ( function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache() ) {
			return 0;
		}

		/** @var \wpdb $wpdb */
		global $wpdb;

		if ( ! $wpdb instanceof \wpdb || empty( $wpdb->options ) ) {
			return 0;
		}

		$local_prefix = $wpdb->esc_like( '_transient_timeout_mhbo_' ) . '%';
		$site_prefix  = $wpdb->esc_like( '_site_transient_timeout_mhbo_' ) . '%';
		$now          = time();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bounded maintenance cleanup of expired plugin transients.
		$expired_timeouts = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT option_name FROM %i WHERE ( option_name LIKE %s OR option_name LIKE %s ) AND CAST(option_value AS UNSIGNED) < %d LIMIT %d',
				$wpdb->options,
				$local_prefix,
				$site_prefix,
				$now,
				max( 1, $batch_limit )
			)
		);

		if ( ! is_array( $expired_timeouts ) || array() === $expired_timeouts ) {
			return 0;
		}

		$option_names = array();
		$site_options = array();
		$pruned_count = 0;

		foreach ( $expired_timeouts as $opt_name ) {
			$opt_str = (string) $opt_name;
			if ( str_starts_with( $opt_str, '_transient_timeout_' ) ) {
				$transient_name = substr( $opt_str, strlen( '_transient_timeout_' ) );
				if ( '' !== $transient_name ) {
					$option_names[] = $opt_str;
					$option_names[] = '_transient_' . $transient_name;
					++$pruned_count;
				}
			} elseif ( str_starts_with( $opt_str, '_site_transient_timeout_' ) ) {
				$transient_name = substr( $opt_str, strlen( '_site_transient_timeout_' ) );
				if ( '' !== $transient_name ) {
					$option_names[] = $opt_str;
					$option_names[] = '_site_transient_' . $transient_name;
					$site_options[] = $opt_str;
					$site_options[] = '_site_transient_' . $transient_name;
					++$pruned_count;
				}
			}
		}

		if ( array() === $option_names ) {
			return 0;
		}

		$option_names = array_values( array_unique( $option_names ) );
		$placeholders = implode( ',', array_fill( 0, count( $option_names ), '%s' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Deterministic %s IN list from bounded SELECT above.
		$prepared = $wpdb->prepare( 'DELETE FROM %i WHERE option_name IN (' . $placeholders . ')', $wpdb->options, ...$option_names );
		if ( ! is_string( $prepared ) || '' === $prepared ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Prepared immediately above.
		$wpdb->query( $prepared );

		foreach ( $option_names as $deleted_opt ) {
			wp_cache_delete( $deleted_opt, 'options' );
		}
		foreach ( $site_options as $deleted_site_opt ) {
			wp_cache_delete( $deleted_site_opt, 'site-options' );
		}

		return $pruned_count;
	}

	/**
	 * Rule 13: Invalidate pricing-related caches.
	 */
	public static function invalidate_pricing(): void {
		self::bump( self::TABLE_PRICING_RULES );
		wp_cache_delete( 'mhbo_pricing_rules_all', 'mhbo' );
		do_action( 'mhbo_pricing_invalidated' );
	}

	/**
	 * Invalidate calendar overrides cache.
	 */
	public static function invalidate_calendar_overrides(): void {
		self::bump( self::TABLE_CALENDAR_OVERRIDES );
	}

	/**
	 * COMPATIBILITY: Legacy pricing version retrieval.
	 */
	public static function get_prices_version(): int {
		return self::get_version( self::TABLE_PRICING_RULES );
	}

	/**
	 * COMPATIBILITY: Legacy availability retrieval used by RestApi.php.
	 * Redirects to Rule 13 versioning for 'bookings' table.
	 */
	public static function get_bookings_last_changed(): int {
		return self::get_version( self::TABLE_BOOKINGS );
	}
}
