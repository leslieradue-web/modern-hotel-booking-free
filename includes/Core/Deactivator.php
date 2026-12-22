<?php declare(strict_types=1);

namespace MHBO\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deactivator class for plugin deactivation tasks.
 *
 * Handles cleanup of scheduled events, transients, and rewrite rules
 * when the plugin is deactivated.
 *
 * @package MHBO\Core
 * @since   2.2.3
 */
class Deactivator {

	/**
	 * Run deactivation tasks.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		// Clear all scheduled cron events
		self::clear_scheduled_crons();

		delete_option( 'mhbo_cron_version' );
		delete_transient( 'mhbo_cron_verified' );
		delete_transient( 'mhbo_ai_cron_verified' );
		delete_transient( 'mhbo_analytics_cron_verified' );
		delete_transient( 'mhbo_analytics_rollup_data' );

		// Clear plugin transients
		self::clear_transients();

		// Soft-flush rewrite rules in DB without touching .htaccess (consistent with Activator & ICalManager).
		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.flush_rewrite_rules_flush_rewrite_rules -- One-time soft flush on plugin deactivation.
		flush_rewrite_rules( false );

		// AI Discovery cleanup - remove llms.txt if exists
		if ( class_exists( \MHBO\AI\LlmFile::class ) ) {
			\MHBO\AI\LlmFile::cleanup();
		}
	}

	/**
	 * Clear all scheduled cron events for this plugin.
	 *
	 * @return void
	 */
	private static function clear_scheduled_crons(): void {
		$crons = array(
			'mhbo_hourly_sync',
			'mhbo_daily_maintenance',
			'mhbo_hourly_maintenance',
			'mhbo_ical_scheduled_sync',
			'mhbo_ical_scheduled_sync_single',
			'mhbo_recalculate_guest_stats',
			'mhbo_migrate_guests_batch',
			'mhbo_daily_housekeeping_manifest_cron',
			'mhbo_dispatch_review_invitations',
			'mhbo_daily_review_email_cron',
			'mhbo_send_balance_link',
			'mhbo_webhook_deliver',
			'check_updates-modern-hotel-booking',

);

		foreach ( $crons as $cron_hook ) {
			if ( function_exists( 'wp_unschedule_hook' ) ) {
				wp_unschedule_hook( $cron_hook );
			}
			$timestamp = wp_next_scheduled( $cron_hook );
			if ( $timestamp ) {
				wp_unschedule_event( $timestamp, $cron_hook );
			}
			// Clear any remaining scheduled events
			wp_clear_scheduled_hook( $cron_hook );
		}

		Activator::sweep_unwanted_crons();

if ( function_exists( 'as_unschedule_all_actions' ) ) {
			\as_unschedule_all_actions( 'mhbo_migrate_guests_batch' );
			\as_unschedule_all_actions( 'mhbo_migrate_guests_batch', array(), 'mhbo-crm-migration' );
			\as_unschedule_all_actions( 'mhbo_recalculate_guest_stats' );
		}
	}

	/**
	 * Clear plugin transients (rate limiting, caching, etc.).
	 *
	 * @return void
	 */
	private static function clear_transients(): void {
		global $wpdb;

		// Rule 13 rationale: Bulk cleanup of temporary transients during deactivation.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk cleanup during deactivation
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s',
				$wpdb->options,
				$wpdb->esc_like( '_transient_mhbo_' ) . '%',
				$wpdb->esc_like( '_site_transient_mhbo_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_mhbo_' ) . '%',
				$wpdb->esc_like( '_site_transient_timeout_mhbo_' ) . '%'
			)
		);
	}
}
