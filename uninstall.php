<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Modern_Hotel_Booking
 */

declare(strict_types=1);

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Check if we should save data on uninstall (default to 1 for safety).
// Data is PRESERVED unless mhbo_save_data_on_uninstall is EXPLICITLY set to 0.
$mhbo_option_val = get_option( 'mhbo_save_data_on_uninstall', 1 );
$mhbo_save_data  = ( false === $mhbo_option_val || '' === $mhbo_option_val || null === $mhbo_option_val ) ? 1 : (int) $mhbo_option_val;

$mhbo_cron_hooks = array(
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
	'puc_cron_check_updates-modern-hotel-booking',
	'puc_cron_check_updates-modern-hotel-booking-starter',
	
	'mhbo_generate_hotel_feeds',
	'mhbo_ai_weekly_deep_sync',
	'mhbo_marketing_process_queue',
	'mhbo_purge_stale_tokens',
	'mhbo_access_hourly_sweep',
	'mhbo_access_dispatch_pin',
	'mhbo_access_dispatch_checkout_reset',
	'mhbo_access_retry_provision',
	'check_updates-modern-hotel-booking-pro',
	'puc_cron_check_updates-modern-hotel-booking-pro',
);

$mhbo_clear_crons = static function () use ( $mhbo_cron_hooks ): void {
	foreach ( $mhbo_cron_hooks as $mhbo_hook ) {
		if ( function_exists( 'wp_unschedule_hook' ) ) {
			wp_unschedule_hook( $mhbo_hook );
		}
		wp_clear_scheduled_hook( $mhbo_hook );
	}

	if ( function_exists( '_get_cron_array' ) ) {
		$mhbo_cron_array = _get_cron_array();
		if ( is_array( $mhbo_cron_array ) ) {
			foreach ( $mhbo_cron_array as $mhbo_cron_entries ) {
				if ( ! is_array( $mhbo_cron_entries ) ) {
					continue;
				}
				foreach ( array_keys( $mhbo_cron_entries ) as $mhbo_registered_hook ) {
					if (
						is_string( $mhbo_registered_hook )
						&& (
							0 === strpos( $mhbo_registered_hook, 'mhbo_' )
							|| 0 === strpos( $mhbo_registered_hook, 'puc_cron_check_updates-modern-hotel-booking' )
							|| 0 === strpos( $mhbo_registered_hook, 'check_updates-modern-hotel-booking' )
						)
					) {
						if ( function_exists( 'wp_unschedule_hook' ) ) {
							wp_unschedule_hook( $mhbo_registered_hook );
						}
						wp_clear_scheduled_hook( $mhbo_registered_hook );
					}
				}
			}
		}
	}

	if ( function_exists( 'as_unschedule_all_actions' ) ) {
		\as_unschedule_all_actions( 'mhbo_analytics_nightly_rollup' );
		\as_unschedule_all_actions( 'mhbo_migrate_guests_batch' );
		\as_unschedule_all_actions( 'mhbo_migrate_guests_batch', array(), 'mhbo-crm-migration' );
		\as_unschedule_all_actions( 'mhbo_recalculate_guest_stats' );
		\as_unschedule_all_actions( 'mhbo_send_balance_link' );
		\as_unschedule_all_actions( 'mhbo_send_balance_link', array(), 'mhbo_balance' );
		\as_unschedule_all_actions( 'mhbo_ical_sync_async' );
		\as_unschedule_all_actions( 'mhbo_access_hourly_sweep' );
		\as_unschedule_all_actions( 'mhbo_access_hourly_sweep', array(), 'mhbo-access' );
		\as_unschedule_all_actions( 'mhbo_access_dispatch_pin' );
		\as_unschedule_all_actions( 'mhbo_access_dispatch_pin', array(), 'mhbo-access' );
		\as_unschedule_all_actions( 'mhbo_access_dispatch_checkout_reset' );
		\as_unschedule_all_actions( 'mhbo_access_dispatch_checkout_reset', array(), 'mhbo-access' );
		\as_unschedule_all_actions( 'mhbo_access_retry_provision' );
		\as_unschedule_all_actions( 'mhbo_access_retry_provision', array(), 'mhbo-access' );
	}
};

$mhbo_should_save_blog_data = static function (): bool {
	$mhbo_opt = get_option( 'mhbo_save_data_on_uninstall', 1 );
	$mhbo_val = ( false === $mhbo_opt || '' === $mhbo_opt || null === $mhbo_opt ) ? 1 : (int) $mhbo_opt;
	return 0 !== $mhbo_val;
};

if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) && 0 !== $mhbo_save_data ) {
	$mhbo_clear_crons();
	return; // Let script complete normally for WordPress
}

/** @var \wpdb $wpdb */
global $wpdb;

$mhbo_purge_single_blog = static function () use ( $wpdb, $mhbo_clear_crons ): void {
	// Drop custom tables (16 canonical tables including 3 Pro Key Lockbox tables + legacy ical feeds)
	$mhbo_tables = array(
		$wpdb->prefix . 'mhbo_room_types',
		$wpdb->prefix . 'mhbo_rooms',
		$wpdb->prefix . 'mhbo_bookings',
		$wpdb->prefix . 'mhbo_ical_feeds',
		$wpdb->prefix . 'mhbo_ical_connections',
		$wpdb->prefix . 'mhbo_pricing_rules',
		$wpdb->prefix . 'mhbo_calendar_overrides',
		$wpdb->prefix . 'mhbo_idempotency',
		$wpdb->prefix . 'mhbo_guests',
		$wpdb->prefix . 'mhbo_ical_logs',
		$wpdb->prefix . 'mhbo_coupons',
		$wpdb->prefix . 'mhbo_chat_sessions',
		$wpdb->prefix . 'mhbo_vector_cache',
		$wpdb->prefix . 'mhbo_communication_logs',
		$wpdb->prefix . 'mhbo_room_access_configs',
		$wpdb->prefix . 'mhbo_booking_access_pins',
		$wpdb->prefix . 'mhbo_access_audit_log',
	);

	foreach ( $mhbo_tables as $mhbo_table ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall cleanup using %i identifier placeholder.
		$wpdb->query( (string) $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $mhbo_table ) );
	}

	// Purge any WordPress Core Secrets API entries referenced by mhbo_* options before deleting options.
	if ( function_exists( 'wp_delete_secret' ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup query with esc_like().
		$mhbo_secret_pointers = $wpdb->get_col(
			(string) $wpdb->prepare(
				'SELECT option_value FROM %i WHERE option_name LIKE %s AND option_value LIKE %s',
				$wpdb->options,
				$wpdb->esc_like( 'mhbo_' ) . '%',
				$wpdb->esc_like( 'mhbo_wp_secret:' ) . '%'
			)
		);
		if ( is_array( $mhbo_secret_pointers ) ) {
			foreach ( $mhbo_secret_pointers as $mhbo_pointer ) {
				if ( is_string( $mhbo_pointer ) && str_starts_with( $mhbo_pointer, 'mhbo_wp_secret:' ) ) {
					$mhbo_secret_name = substr( $mhbo_pointer, 15 );
					if ( '' !== $mhbo_secret_name ) {
						wp_delete_secret( $mhbo_secret_name );
					}
				}
			}
		}
	}

	// Delete ALL mhbo_ options (comprehensive cleanup)
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup query with esc_like().
	$wpdb->query(
		(string) $wpdb->prepare(
			'DELETE FROM %i WHERE option_name LIKE %s',
			$wpdb->options,
			$wpdb->esc_like( 'mhbo_' ) . '%'
		)
	);

	// Delete widget settings, PUC external update state, and stale rewrite rules
	delete_option( 'widget_mhbo_booking_widget' );
	delete_option( 'external_updates-modern-hotel-booking' );
	delete_option( 'external_updates-modern-hotel-booking-starter' );
	delete_option( 'external_updates-modern-hotel-booking-pro' );
	delete_option( 'rewrite_rules' );

	// Clear scheduled background events
	$mhbo_clear_crons();

	// Clear any remaining transients and transient timeouts
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup query with esc_like().
	$wpdb->query(
		(string) $wpdb->prepare(
			'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s',
			$wpdb->options,
			$wpdb->esc_like( '_transient_mhbo_' ) . '%',
			$wpdb->esc_like( '_site_transient_mhbo_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_mhbo_' ) . '%',
			$wpdb->esc_like( '_site_transient_timeout_mhbo_' ) . '%'
		)
	);

	// Delete user meta set by plugin (e.g. mhbo_bookings_per_page)
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup query with esc_like().
	$wpdb->query(
		(string) $wpdb->prepare(
			'DELETE FROM %i WHERE meta_key LIKE %s',
			$wpdb->usermeta,
			$wpdb->esc_like( 'mhbo_' ) . '%'
		)
	);

	// Delete post meta set by plugin
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup query with esc_like().
	$wpdb->query(
		(string) $wpdb->prepare(
			'DELETE FROM %i WHERE meta_key LIKE %s OR meta_key LIKE %s',
			$wpdb->postmeta,
			$wpdb->esc_like( 'mhbo_' ) . '%',
			$wpdb->esc_like( '_mhbo_' ) . '%'
		)
	);

	// Clean up roles and capabilities
	global $wp_roles;
	$mhbo_all_roles = function_exists( 'wp_roles' ) ? wp_roles() : ( isset( $wp_roles ) ? $wp_roles : null );

	if ( $mhbo_all_roles ) {
		$mhbo_capabilities = array(
			'mhbo_manage_bookings',
			'mhbo_view_bookings',
			'mhbo_manage_rooms',
			'mhbo_manage_housekeeping',
			'mhbo_manage_pricing',
			'mhbo_view_analytics',
			'mhbo_manage_settings',
			'mhbo_create_booking',
			'mhbo_manage_guests',
			'mhbo_export_guests',
			'mhbo_process_payments',
		);

		foreach ( $mhbo_all_roles->roles as $mhbo_role_name => $mhbo_role_info ) {
			$mhbo_role = get_role( $mhbo_role_name );
			if ( $mhbo_role ) {
				foreach ( $mhbo_capabilities as $mhbo_cap ) {
					if ( $mhbo_role->has_cap( $mhbo_cap ) ) {
						$mhbo_role->remove_cap( $mhbo_cap );
					}
				}
			}
		}

		// Remove custom plugin staff roles completely
		if ( get_role( 'mhbo_hotel_manager' ) ) {
			remove_role( 'mhbo_hotel_manager' );
		}
		if ( get_role( 'mhbo_front_desk' ) ) {
			remove_role( 'mhbo_front_desk' );
		}
		if ( get_role( 'mhbo_housekeeper' ) ) {
			remove_role( 'mhbo_housekeeper' );
		}
		if ( get_role( 'mhbo_ai_guest' ) ) {
			remove_role( 'mhbo_ai_guest' );
		}
	}

	// Remove marketing email template posts across all statuses and languages (even if CPT is unregistered).
	if ( function_exists( 'wp_delete_post' ) && ! empty( $wpdb->posts ) ) {
		$mhbo_max_tpl_batches = 50;
		$mhbo_tpl_prev_sig    = '';
		for ( $mhbo_tpl_batch = 0; $mhbo_tpl_batch < $mhbo_max_tpl_batches; $mhbo_tpl_batch++ ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bounded uninstall cleanup across all post statuses and languages.
			$mhbo_tpl_posts = $wpdb->get_col(
				(string) $wpdb->prepare(
					'SELECT ID FROM %i WHERE post_type = %s LIMIT 100',
					$wpdb->posts,
					'mhbo_email_template'
				)
			);
			if ( ! is_array( $mhbo_tpl_posts ) || array() === $mhbo_tpl_posts ) {
				break;
			}
			$mhbo_tpl_sig = implode( ',', array_map( 'strval', $mhbo_tpl_posts ) );
			if ( $mhbo_tpl_sig === $mhbo_tpl_prev_sig ) {
				break;
			}
			$mhbo_tpl_prev_sig = $mhbo_tpl_sig;
			$mhbo_batch_count  = count( $mhbo_tpl_posts );
			foreach ( $mhbo_tpl_posts as $mhbo_tpl_id ) {
				wp_delete_post( (int) $mhbo_tpl_id, true );
			}
			if ( $mhbo_batch_count < 100 ) {
				break;
			}
		}
	}

	// Flush persistent object cache groups and options cache so subsequent fresh installs start clean
	if ( function_exists( 'wp_cache_delete' ) ) {
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}
	if (
		function_exists( 'wp_cache_flush_group' )
		&& function_exists( 'wp_cache_supports' )
		&& wp_cache_supports( 'flush_group' )
	) {
		foreach ( array( 'mhbo_cache', 'mhbo', 'mhbo_bookings', 'mhbo_rooms', 'mhbo_guests', 'mhbo_privacy', 'mhbo_coupons' ) as $mhbo_cache_group ) {
			wp_cache_flush_group( $mhbo_cache_group );
		}
	}
};

$mhbo_any_blog_preserved = false;

if ( function_exists( 'is_multisite' ) && is_multisite() ) {
	$mhbo_sites = function_exists( 'get_sites' ) ? get_sites( array( 'number' => 0 ) ) : array();
	foreach ( $mhbo_sites as $mhbo_site ) {
		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.switch_to_blog_switch_to_blog -- Multisite database context switch required for table and options cleanup.
		switch_to_blog( (int) $mhbo_site->blog_id );
		if ( $mhbo_should_save_blog_data() ) {
			$mhbo_any_blog_preserved = true;
			$mhbo_clear_crons();
		} else {
			$mhbo_purge_single_blog();
		}
		restore_current_blog();
	}
	$mhbo_has_sites = ! empty( $mhbo_sites );
	$mhbo_allow_network_purge = $mhbo_has_sites ? ( ! $mhbo_any_blog_preserved ) : ( 0 === $mhbo_save_data );
	if ( $mhbo_allow_network_purge && isset( $wpdb->sitemeta ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Multisite network metadata cleanup with esc_like().
		$wpdb->query(
			(string) $wpdb->prepare(
				'DELETE FROM %i WHERE meta_key LIKE %s OR meta_key LIKE %s OR meta_key LIKE %s OR meta_key IN (%s, %s, %s)',
				$wpdb->sitemeta,
				$wpdb->esc_like( 'mhbo_' ) . '%',
				$wpdb->esc_like( '_site_transient_mhbo_' ) . '%',
				$wpdb->esc_like( '_site_transient_timeout_mhbo_' ) . '%',
				'external_updates-modern-hotel-booking',
				'external_updates-modern-hotel-booking-starter',
				'external_updates-modern-hotel-booking-pro'
			)
		);
	}
	if ( function_exists( 'delete_site_transient' ) ) {
		delete_site_transient( 'update_plugins' );
	}
	if ( ! $mhbo_allow_network_purge ) {
		return;
	}
} else {
	$mhbo_purge_single_blog();
	if ( function_exists( 'delete_site_transient' ) ) {
		delete_site_transient( 'update_plugins' );
	}
}

// Remove generated hotel feed files and clean AI discovery markers from filesystem
if ( ! function_exists( 'WP_Filesystem' ) ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
}
if ( WP_Filesystem() ) {
	global $wp_filesystem;
	if ( $wp_filesystem ) {
		$wp_filesystem->delete( trailingslashit( (string) ABSPATH ) . 'google-hotels.xml' );
		$wp_filesystem->delete( trailingslashit( (string) ABSPATH ) . 'google-prices.xml' );

		// Clean up MHBO AI discovery markers from root if present
		foreach ( array( 'llms.txt', 'llms-full.txt' ) as $mhbo_llm_file ) {
			$mhbo_llm_path = trailingslashit( (string) ABSPATH ) . $mhbo_llm_file;
			if ( $wp_filesystem->exists( $mhbo_llm_path ) ) {
				$mhbo_llm_content = $wp_filesystem->get_contents( $mhbo_llm_path );
				if ( false !== $mhbo_llm_content ) {
					$mhbo_updated = $mhbo_llm_content;
					$mhbo_changed = false;
					foreach ( array(
						'<!-- MHBO:START -->'              => '<!-- MHBO:END -->',
						'<!-- MHBO_AI_DISCOVERY_START -->' => '<!-- MHBO_AI_DISCOVERY_END -->',
					) as $mhbo_m_start => $mhbo_m_end ) {
						$mhbo_s = strpos( $mhbo_updated, $mhbo_m_start );
						while ( false !== $mhbo_s ) {
							$mhbo_e = strpos( $mhbo_updated, $mhbo_m_end, $mhbo_s );
							if ( false === $mhbo_e || $mhbo_e <= $mhbo_s ) {
								break;
							}
							$mhbo_updated = substr( $mhbo_updated, 0, $mhbo_s ) . substr( $mhbo_updated, $mhbo_e + strlen( $mhbo_m_end ) );
							$mhbo_changed = true;
							$mhbo_s       = strpos( $mhbo_updated, $mhbo_m_start );
						}
					}
					if ( $mhbo_changed ) {
						$mhbo_rem = trim( $mhbo_updated );
						if ( '' === $mhbo_rem ) {
							$wp_filesystem->delete( $mhbo_llm_path );
						} else {
							$wp_filesystem->put_contents( $mhbo_llm_path, $mhbo_rem . "\n" );
						}
					}
				}
			}
		}
	}
}
