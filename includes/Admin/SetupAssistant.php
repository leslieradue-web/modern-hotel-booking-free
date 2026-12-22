<?php declare(strict_types=1);

namespace MHBO\Admin;

use MHBO\Business\Info;
use MHBO\Core\Cache;
use MHBO\Core\Capabilities;
use MHBO\Core\I18n;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared Onboarding & First-Run Setup Assistant
 *
 * Centralizes cached property readiness metrics, per-user guide dismissal state,
 * 1-click page provisioning, sample data seeding/cleanup, Gutenberg editor room
 * pickers, and admin-aware frontend empty-state notices across Free, Starter, and Pro.
 *
 * @package MHBO\Admin
 * @since   3.0.7
 */
class SetupAssistant {

	/**
	 * User meta key tracking per-user setup guide dismissal.
	 */
	public const USER_META_GUIDE_DISMISSED = 'mhbo_onboarding_guide_dismissed';

	/**
	 * Option key tracking database IDs inserted by the sample data seeder.
	 */
	public const OPTION_SAMPLE_DATA_IDS = 'mhbo_sample_data_ids';

	/**
	 * Option key storing the published "Our Rooms" showcase page ID.
	 */
	public const OPTION_ROOMS_PAGE = 'mhbo_rooms_page';

	/**
	 * Per-request memoized status payload.
	 *
	 * @var array{
	 *     type_count: int,
	 *     room_count: int,
	 *     company_name: string,
	 *     company_ready: bool,
	 *     booking_page_id: int,
	 *     booking_page_url: string,
	 *     booking_page_title: string,
	 *     booking_page_has_code: bool,
	 *     booking_page_published: bool,
	 *     booking_page_status: string,
	 *     booking_page_ready: bool,
	 *     booking_page_permalink: string,
	 *     booking_page_edit_url: string,
	 *     rooms_page_id: int,
	 *     rooms_page_has_code: bool,
	 *     rooms_page_published: bool,
	 *     rooms_page_status: string,
	 *     rooms_page_ready: bool,
	 *     rooms_page_permalink: string,
	 *     rooms_page_edit_url: string,
	 *     modal_enabled: bool,
	 *     portal_page_id: int,
	 *     portal_page_title: string,
	 *     portal_page_has_code: bool,
	 *     portal_page_published: bool,
	 *     portal_page_status: string,
	 *     portal_page_ready: bool,
	 *     portal_page_permalink: string,
	 *     portal_page_edit_url: string,
	 *     balance_page_id: int,
	 *     balance_page_title: string,
	 *     balance_page_has_code: bool,
	 *     balance_page_published: bool,
	 *     balance_page_status: string,
	 *     balance_page_ready: bool,
	 *     balance_page_permalink: string,
	 *     balance_page_edit_url: string,
	 *     timezone_ready: bool,
	 *     active_timezone: string,
	 *     payment_summary: array{mode: string, label: string, configured: bool, url: string},
	 *     steps: array<string, array{key: string, label: string, desc: string, done: bool, cta_label: string, cta_url: string}>,
	 *     completed_steps: int,
	 *     total_steps: int,
	 *     is_complete: bool,
	 *     next_step_url: string,
	 *     has_sample_data: bool
	 * }|null
	 */
	private static ?array $runtime_status = null;

	/**
	 * Fingerprint key corresponding to `$runtime_status`.
	 */
	private static string $runtime_status_key = '';

	/**
	 * Clear the per-request memoized setup status cache.
	 */
	public static function reset_runtime_cache(): void {
		self::$runtime_status     = null;
		self::$runtime_status_key = '';
	}

	/**
	 * Canonical documentation base URL for contextual help guides.
	 */
	public const DOCS_BASE_URL = 'https://modernhotelwp.com/docs/';

	/**
	 * Build a safe documentation URL with an optional section anchor.
	 *
	 * @param string $anchor Optional section anchor slug.
	 * @return string Escapable HTTPS URL pointing to the docs hub.
	 */
	public static function get_docs_url( string $anchor = '' ): string {
		$clean_anchor = sanitize_title( $anchor );
		if ( '' === $clean_anchor ) {
			return self::DOCS_BASE_URL;
		}
		return self::DOCS_BASE_URL . '#' . $clean_anchor;
	}

	/**
	 * Return structured next-step configuration cards pairing internal admin screens with help guides
	 * and lightweight live status pills computed from already-loaded options.
	 *
	 * @param array<string, mixed>|null $status Optional pre-fetched status array from `get_status()`.
	 * @return list<array{
	 *     key: string,
	 *     icon: string,
	 *     title: string,
	 *     desc: string,
	 *     action_label: string,
	 *     action_url: string,
	 *     doc_label: string,
	 *     doc_url: string,
	 *     status_label: string,
	 *     status_done: bool
	 * }>
	 */
	public static function get_next_steps_guides( ?array $status = null ): array {
		$resolved_status = $status ?? self::get_status();

		$amenities_raw   = get_option( 'mhbo_amenities_list', array() );
		$amenity_count   = is_array( $amenities_raw ) ? count( $amenities_raw ) : 0;
		$amenities_done  = $amenity_count > 0;
		$amenities_label = $amenities_done
			? sprintf(
				/* translators: %d: number of configured room amenities */
				_n( '%d added', '%d added', $amenity_count, 'modern-hotel-booking' ),
				$amenity_count
			)
			: __( 'Optional', 'modern-hotel-booking' );

		$payments_title = __( 'Payments (Bank, Revolut & Arrival)', 'modern-hotel-booking' );
		$payments_desc  = __( 'Set up Pay on Arrival, Bank Wire (IBAN), and Revolut QR for direct commission-free bookings.', 'modern-hotel-booking' );
		$payments_cta   = __( 'Payment Details', 'modern-hotel-booking' );
		$payments_url   = admin_url( 'admin.php?page=mhbo-settings&tab=business&subtab=banking' );
		$bank_info      = class_exists( Info::class ) ? Info::get_banking() : array();
		$rev_info       = class_exists( Info::class ) ? Info::get_revolut() : array();
		$has_free_pay   = ! empty( $bank_info['enabled'] ) || ! empty( $rev_info['enabled'] ) || 1 === (int) get_option( 'mhbo_gateway_onsite_enabled', 0 );
		$payments_done  = true;
		$payments_label = $has_free_pay ? __( 'Configured ✓', 'modern-hotel-booking' ) : __( 'Pay on Arrival', 'modern-hotel-booking' );

$wa_info       = class_exists( Info::class ) ? Info::get_whatsapp() : array();
		$wa_done       = ! empty( $wa_info['enabled'] ) && '' !== trim( (string) ( $wa_info['phone_number'] ?? '' ) );
		$wa_label      = $wa_done ? __( 'Active ✓', 'modern-hotel-booking' ) : __( 'Optional', 'modern-hotel-booking' );

		$emails_done   = '' !== trim( (string) get_option( 'mhbo_notification_email', '' ) );
		$emails_label  = $emails_done ? __( 'Ready ✓', 'modern-hotel-booking' ) : __( 'Check SMTP', 'modern-hotel-booking' );

		$portal_ready  = ! empty( $resolved_status['portal_page_ready'] );
		$rooms_ready   = ! empty( $resolved_status['rooms_page_ready'] );
		$rp_done       = $portal_ready || $rooms_ready;
		$rp_label      = $portal_ready
			? __( 'Portal Live ✓', 'modern-hotel-booking' )
			: ( $rooms_ready ? __( 'Rooms Grid ✓', 'modern-hotel-booking' ) : __( 'Optional', 'modern-hotel-booking' ) );

		$company_info  = class_exists( Info::class ) ? Info::get_company() : array();
		$has_comp_name = '' !== trim( (string) ( $company_info['company_name'] ?? '' ) );
		$has_comp_meta = '' !== trim( (string) ( $company_info['telephone'] ?? '' ) )
			|| '' !== trim( (string) ( $company_info['email'] ?? '' ) )
			|| '' !== trim( (string) ( $company_info['logo_url'] ?? '' ) )
			|| (int) ( $company_info['logo_id'] ?? 0 ) > 0;
		$biz_done      = $has_comp_name && $has_comp_meta;
		$biz_label     = $biz_done ? __( 'Complete ✓', 'modern-hotel-booking' ) : __( 'Add details', 'modern-hotel-booking' );

		return array(
			array(
				'key'          => 'amenities',
				'icon'         => 'dashicons-tag',
				'title'        => __( 'Room Amenities', 'modern-hotel-booking' ),
				'desc'         => __( 'Add room features like Wi-Fi, Parking, or Pool so guests can filter and compare rooms. Upload room photos under Room Types & Rooms.', 'modern-hotel-booking' ),
				'action_label' => __( 'Manage Amenities', 'modern-hotel-booking' ),
				'action_url'   => admin_url( 'admin.php?page=mhbo-settings&tab=amenities' ),
				'doc_label'    => __( 'Guide', 'modern-hotel-booking' ),
				'doc_url'      => self::get_docs_url( 'room-amenities' ),
				'status_label' => $amenities_label,
				'status_done'  => $amenities_done,
			),
			array(
				'key'          => 'payments',
				'icon'         => 'dashicons-money-alt',
				'title'        => $payments_title,
				'desc'         => $payments_desc,
				'action_label' => $payments_cta,
				'action_url'   => $payments_url,
				'doc_label'    => __( 'Guide', 'modern-hotel-booking' ),
				'doc_url'      => self::get_docs_url( 'payments-setup' ),
				'status_label' => $payments_label,
				'status_done'  => $payments_done,
			),
			array(
				'key'          => 'whatsapp',
				'icon'         => 'dashicons-format-chat',
				'title'        => __( 'WhatsApp Booking Button', 'modern-hotel-booking' ),
				'desc'         => __( 'Let mobile visitors send room-specific reservation inquiries directly on WhatsApp.', 'modern-hotel-booking' ),
				'action_label' => __( 'Configure WhatsApp', 'modern-hotel-booking' ),
				'action_url'   => admin_url( 'admin.php?page=mhbo-settings&tab=business&subtab=whatsapp' ),
				'doc_label'    => __( 'Guide', 'modern-hotel-booking' ),
				'doc_url'      => self::get_docs_url( 'whatsapp-booking' ),
				'status_label' => $wa_label,
				'status_done'  => $wa_done,
			),
			array(
				'key'          => 'emails',
				'icon'         => 'dashicons-email-alt',
				'title'        => __( 'Email Health & Test Email', 'modern-hotel-booking' ),
				'desc'         => __( 'Check SMTP, SPF, and DMARC status and send a test email before taking live bookings.', 'modern-hotel-booking' ),
				'action_label' => __( 'Check Emails', 'modern-hotel-booking' ),
				'action_url'   => admin_url( 'admin.php?page=mhbo-settings&tab=emails' ),
				'doc_label'    => __( 'Guide', 'modern-hotel-booking' ),
				'doc_url'      => self::get_docs_url( 'email-deliverability' ),
				'status_label' => $emails_label,
				'status_done'  => $emails_done,
			),
			array(
				'key'          => 'rooms_portal',
				'icon'         => 'dashicons-admin-home',
				'title'        => __( 'Booking Form & Guest Portal', 'modern-hotel-booking' ),
				'desc'         => __( 'Showcase live room availability with [mhbo_booking_form], or add an optional Rooms Grid and Guest Portal page.', 'modern-hotel-booking' ),
				'action_label' => __( 'Guest Portal', 'modern-hotel-booking' ),
				'action_url'   => '#mhbo-guest-portal-section',
				'doc_label'    => __( 'Guide', 'modern-hotel-booking' ),
				'doc_url'      => self::get_docs_url( 'guest-portal-blocks' ),
				'status_label' => $rp_label,
				'status_done'  => $rp_done,
			),
			array(
				'key'          => 'business_profile',
				'icon'         => 'dashicons-building',
				'title'        => __( 'Business Profile & Branding', 'modern-hotel-booking' ),
				'desc'         => __( 'Complete your hotel logo, address, phone, and business card shown across emails, vouchers, and shortcodes.', 'modern-hotel-booking' ),
				'action_label' => __( 'Business Settings', 'modern-hotel-booking' ),
				'action_url'   => admin_url( 'admin.php?page=mhbo-settings&tab=business' ),
				'doc_label'    => __( 'Guide', 'modern-hotel-booking' ),
				'doc_url'      => self::get_docs_url( 'business-profile' ),
				'status_label' => $biz_label,
				'status_done'  => $biz_done,
			),
		);
	}

	/**
	 * Run 1-click Quick Demo Setup: seed removable sample rooms and publish/link the Book Now page.
	 *
	 * @return array{
	 *     seeded: bool,
	 *     created_types: int,
	 *     created_rooms: int,
	 *     booking_page_id: int,
	 *     booking_page_url: string,
	 *     booking_page_edit_url: string,
	 *     message: string
	 * }|\WP_Error
	 */
	public static function run_quick_demo_setup(): array|\WP_Error {
		if (
			! Capabilities::current_user_can( Capabilities::MANAGE_SETTINGS )
			|| ! current_user_can( 'publish_pages' )
		) {
			return new \WP_Error(
				'mhbo_forbidden',
				I18n::get_label( 'msg_insufficient_permissions' ),
				array( 'status' => 403 )
			);
		}

		$seed = self::seed_sample_data();
		if ( is_wp_error( $seed ) ) {
			return $seed;
		}

		$page = self::create_and_link_page( 'booking' );
		if ( is_wp_error( $page ) ) {
			return $page;
		}

		return array(
			'seeded'                => (bool) $seed['seeded'],
			'created_types'         => (int) $seed['created_types'],
			'created_rooms'         => (int) $seed['created_rooms'],
			'booking_page_id'       => (int) $page['page_id'],
			'booking_page_url'      => (string) $page['permalink'],
			'booking_page_edit_url' => (string) $page['edit_url'],
			'message'               => __( 'Demo ready! Sample rooms and your Book Now page are live — remove sample rooms anytime in 1 click.', 'modern-hotel-booking' ),
		);
	}

	/**
	 * Check whether post content contains any expected shortcode or block marker.
	 *
	 * @param string            $content Post content.
	 * @param array<int,string> $needles Substrings/shortcodes/blocks to detect.
	 */
	private static function content_has_needle( string $content, array $needles ): bool {
		foreach ( $needles as $needle ) {
			if ( '' !== $needle && str_contains( $content, $needle ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Resolve a raw edit link for a WordPress post with a deterministic admin fallback.
	 *
	 * @param int $post_id WordPress post ID.
	 */
	private static function resolve_edit_url( int $post_id ): string {
		if ( $post_id <= 0 ) {
			return '';
		}
		$edit_url = get_edit_post_link( $post_id, 'raw' );
		if ( is_string( $edit_url ) && '' !== $edit_url ) {
			return $edit_url;
		}
		return admin_url( 'post.php?post=' . $post_id . '&action=edit' );
	}

	/**
	 * Discover an existing published page matching any expected block/shortcode needle.
	 *
	 * Uses a 2-stage lookup (exact slug fast path, then bounded published scan) and
	 * strictly filters post_status === 'publish' plus needle match in PHP so unrelated
	 * slugs and unfinished drafts are never auto-linked or exposed.
	 *
	 * @param string            $page_type    Logical setup page key ('booking', 'rooms', 'guest_portal', 'balance_payment').
	 * @param array<int,string> $needles      Expected block or shortcode substrings.
	 * @param string            $slug         Preferred page slug for Stage 1 fast path.
	 * @param bool              $bypass_cache Skip transient lookup when provisioning.
	 */
	private static function find_existing_published_page( string $page_type, array $needles, string $slug, bool $bypass_cache = false ): ?\WP_Post {
		$cache_key = 'mhbo_setup_page_' . $page_type;

		if ( ! $bypass_cache ) {
			$cached_id = Cache::get_query( $cache_key, Cache::TABLE_SETTINGS );
			if ( is_int( $cached_id ) ) {
				if ( 0 === $cached_id ) {
					return null;
				}
				$cached_post = get_post( $cached_id );
				if (
					$cached_post instanceof \WP_Post
					&& 'publish' === (string) $cached_post->post_status
					&& self::content_has_needle( (string) $cached_post->post_content, $needles )
				) {
					return $cached_post;
				}
			}
		}

		// Stage 1: Exact slug fast path (only accepted when published AND containing expected code).
		$slug_matches = get_posts(
			array(
				'post_type'        => 'page',
				'post_status'      => 'publish',
				'name'             => $slug,
				'posts_per_page'   => 1,
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		if ( is_array( $slug_matches ) ) {
			foreach ( $slug_matches as $candidate ) {
				if (
					$candidate instanceof \WP_Post
					&& (string) $candidate->post_name === $slug
					&& 'publish' === (string) $candidate->post_status
					&& self::content_has_needle( (string) $candidate->post_content, $needles )
				) {
					if ( ! $bypass_cache ) {
						Cache::set_query( $cache_key, (int) $candidate->ID, Cache::TABLE_SETTINGS, 300 );
					}
					return $candidate;
				}
			}
		}

		// Stage 2: Bounded published page scan preferring exact slug match, else lowest published ID.
		$pages = get_pages(
			array(
				'post_status' => 'publish',
				'number'      => 100,
				'sort_column' => 'ID',
				'sort_order'  => 'ASC',
			)
		);
		$found = null;
		if ( is_array( $pages ) ) {
			foreach ( $pages as $candidate ) {
				if (
					! $candidate instanceof \WP_Post
					|| 'publish' !== (string) $candidate->post_status
					|| ! self::content_has_needle( (string) $candidate->post_content, $needles )
				) {
					continue;
				}
				if ( (string) $candidate->post_name === $slug ) {
					$found = $candidate;
					break;
				}
				if ( ! $found instanceof \WP_Post || (int) $candidate->ID < (int) $found->ID ) {
					$found = $candidate;
				}
			}
		}

		if ( ! $bypass_cache ) {
			Cache::set_query( $cache_key, $found instanceof \WP_Post ? (int) $found->ID : 0, Cache::TABLE_SETTINGS, 300 );
		}

		return $found;
	}

	/**
	 * Check whether a WordPress post exists, is published, and contains any needle.
	 *
	 * @param int               $post_id WordPress post ID.
	 * @param array<int,string> $needles Substrings/shortcodes/blocks to detect.
	 * @return array{page_id: int, exists: bool, published: bool, status: string, has_code: bool, ready: bool, title: string, permalink: string, edit_url: string}
	 */
	private static function inspect_page( int $post_id, array $needles ): array {
		$empty = array(
			'page_id'   => 0,
			'exists'    => false,
			'published' => false,
			'status'    => '',
			'has_code'  => false,
			'ready'     => false,
			'title'     => '',
			'permalink' => '',
			'edit_url'  => '',
		);

		if ( $post_id <= 0 ) {
			return $empty;
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return $empty;
		}

		$status    = (string) $post->post_status;
		$published = ( 'publish' === $status );
		$has_code  = self::content_has_needle( (string) $post->post_content, $needles );
		$raw_link  = get_permalink( $post->ID );
		$permalink = is_string( $raw_link ) ? $raw_link : '';

		return array(
			'page_id'   => (int) $post->ID,
			'exists'    => true,
			'published' => $published,
			'status'    => $status,
			'has_code'  => $has_code,
			'ready'     => $published && $has_code,
			'title'     => (string) $post->post_title,
			'permalink' => $permalink,
			'edit_url'  => self::resolve_edit_url( (int) $post->ID ),
		);
	}

	/**
	 * Fetch cached room type and physical room counts without touching wp_posts or options.
	 *
	 * @return array{type_count: int, room_count: int}
	 */
	private static function get_inventory_counts(): array {
		$counts = Cache::get_query( 'mhbo_setup_counts', Cache::TABLE_ROOMS );
		if ( ! is_array( $counts ) || ! isset( $counts['type_count'], $counts['room_count'] ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached via Cache::set_query( ..., Cache::TABLE_ROOMS ).
			$row = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT (SELECT COUNT(*) FROM %i) AS type_count, (SELECT COUNT(*) FROM %i) AS room_count',
					$wpdb->prefix . 'mhbo_room_types',
					$wpdb->prefix . 'mhbo_rooms'
				)
			);
			$counts = array(
				'type_count' => is_object( $row ) ? (int) ( $row->type_count ?? 0 ) : 0,
				'room_count' => is_object( $row ) ? (int) ( $row->room_count ?? 0 ) : 0,
			);
			Cache::set_query( 'mhbo_setup_counts', $counts, Cache::TABLE_ROOMS, 300 );
		}

		return array(
			'type_count' => max( 0, (int) $counts['type_count'] ),
			'room_count' => max( 0, (int) $counts['room_count'] ),
		);
	}

	/**
	 * Resolve property setup readiness and onboarding status in a cached call.
	 *
	 * @return array{
	 *     type_count: int,
	 *     room_count: int,
	 *     company_name: string,
	 *     company_ready: bool,
	 *     booking_page_id: int,
	 *     booking_page_url: string,
	 *     booking_page_title: string,
	 *     booking_page_has_code: bool,
	 *     booking_page_published: bool,
	 *     booking_page_status: string,
	 *     booking_page_ready: bool,
	 *     booking_page_permalink: string,
	 *     booking_page_edit_url: string,
	 *     rooms_page_id: int,
	 *     rooms_page_has_code: bool,
	 *     rooms_page_published: bool,
	 *     rooms_page_status: string,
	 *     rooms_page_ready: bool,
	 *     rooms_page_permalink: string,
	 *     rooms_page_edit_url: string,
	 *     modal_enabled: bool,
	 *     portal_page_id: int,
	 *     portal_page_title: string,
	 *     portal_page_has_code: bool,
	 *     portal_page_published: bool,
	 *     portal_page_status: string,
	 *     portal_page_ready: bool,
	 *     portal_page_permalink: string,
	 *     portal_page_edit_url: string,
	 *     balance_page_id: int,
	 *     balance_page_title: string,
	 *     balance_page_has_code: bool,
	 *     balance_page_published: bool,
	 *     balance_page_status: string,
	 *     balance_page_ready: bool,
	 *     balance_page_permalink: string,
	 *     balance_page_edit_url: string,
	 *     timezone_ready: bool,
	 *     active_timezone: string,
	 *     payment_summary: array{mode: string, label: string, configured: bool, url: string},
	 *     steps: array<string, array{key: string, label: string, desc: string, done: bool, cta_label: string, cta_url: string}>,
	 *     completed_steps: int,
	 *     total_steps: int,
	 *     is_complete: bool,
	 *     next_step_url: string,
	 *     has_sample_data: bool
	 * }
	 */
	public static function get_status( bool $force_refresh = false ): array {
		$fingerprint = implode(
			'|',
			array(
				(string) Cache::get_version( Cache::TABLE_ROOMS ),
				(string) Cache::get_version( Cache::TABLE_SETTINGS ),
				(string) (int) get_option( 'mhbo_booking_page', 0 ),
				(string) get_option( 'mhbo_booking_page_url', '' ),
				(string) (int) get_option( self::OPTION_ROOMS_PAGE, 0 ),
				(string) (int) get_option( 'mhbo_guest_portal_page', 0 ),
				(string) get_option( 'mhbo_hotel_timezone', '' ),
				(string) get_option( 'mhbo_hotel_name', '' ),
				(string) wp_json_encode( get_option( 'mhbo_company_info', array() ) ),
				(string) wp_json_encode( get_option( self::OPTION_SAMPLE_DATA_IDS, array() ) ),
			)
		);
		if ( ! $force_refresh && null !== self::$runtime_status && self::$runtime_status_key === $fingerprint ) {
			return self::$runtime_status;
		}

		$counts     = self::get_inventory_counts();
		$type_count = $counts['type_count'];
		$room_count = $counts['room_count'];

		$raw_company_name = '';
		if ( class_exists( Info::class ) ) {
			$company_info     = Info::get_company();
			$raw_company_name = trim( (string) $company_info['company_name'] );
		}
		$company_name  = '' !== $raw_company_name
			? $raw_company_name
			: trim( (string) get_option( 'mhbo_hotel_name', '' ) );
		$company_ready = '' !== $company_name;

		$booking_page_id        = (int) get_option( 'mhbo_booking_page', 0 );
		$booking_page_url       = trim( (string) get_option( 'mhbo_booking_page_url', '' ) );
		$modal_enabled          = 1 === (int) get_option( 'mhbo_modal_enabled', 1 );
		$booking_page_check     = self::inspect_page(
			$booking_page_id,
			array( '[mhbo_booking_form', '[modern_hotel_booking', 'wp:modern-hotel-booking/booking-form' )
		);
		$booking_page_title     = $booking_page_check['title'];
		$booking_page_has_code  = $booking_page_check['has_code'];
		$booking_page_published = $booking_page_check['published'];
		$booking_page_status    = $booking_page_check['status'];
		$booking_page_ready     = $booking_page_check['ready'] || '' !== $booking_page_url;
		$booking_page_permalink = $booking_page_check['permalink'];
		$booking_page_edit_url  = $booking_page_check['edit_url'];

		$rooms_needles        = array( '[mhbo_rooms', 'wp:modern-hotel-booking/rooms-grid' );
		$stored_rooms_page_id = (int) get_option( self::OPTION_ROOMS_PAGE, 0 );
		$rooms_check          = self::inspect_page( $stored_rooms_page_id, $rooms_needles );
		if ( ! $rooms_check['ready'] && 0 === $stored_rooms_page_id ) {
			$discovered_rooms = self::find_existing_published_page( 'rooms', $rooms_needles, 'our-rooms' );
			if ( $discovered_rooms instanceof \WP_Post ) {
				$rooms_check = self::inspect_page( (int) $discovered_rooms->ID, $rooms_needles );
			}
		}
		$rooms_page_id        = $rooms_check['page_id'];
		$rooms_page_has_code  = $rooms_check['has_code'];
		$rooms_page_published = $rooms_check['published'];
		$rooms_page_status    = $rooms_check['status'];
		$rooms_page_ready     = $rooms_check['ready'];
		$rooms_page_permalink = $rooms_check['permalink'];
		$rooms_page_edit_url  = $rooms_check['edit_url'];

		$portal_page_id        = (int) get_option( 'mhbo_guest_portal_page', 0 );
		$portal_check          = self::inspect_page(
			$portal_page_id,
			array( '[mhbo_guest_portal', 'wp:modern-hotel-booking/guest-portal' )
		);
		$portal_page_title     = $portal_check['title'];
		$portal_page_has_code  = $portal_check['has_code'];
		$portal_page_published = $portal_check['published'];
		$portal_page_status    = $portal_check['status'];
		$portal_page_ready     = $portal_check['ready'];
		$portal_page_permalink = $portal_check['permalink'];
		$portal_page_edit_url  = $portal_check['edit_url'];

		$balance_page_id        = 0;
		$balance_page_title     = '';
		$balance_page_has_code  = false;
		$balance_page_published = false;
		$balance_page_status    = '';
		$balance_page_ready     = false;
		$balance_page_permalink = '';
		$balance_page_edit_url  = '';

$hotel_tz        = trim( (string) get_option( 'mhbo_hotel_timezone', '' ) );
		$wp_tz           = trim( (string) get_option( 'timezone_string', '' ) );
		$timezone_ready  = '' !== $hotel_tz || '' !== $wp_tz;
		$active_timezone = '' !== $hotel_tz ? $hotel_tz : ( '' !== $wp_tz ? $wp_tz : 'UTC' );

		$payment_summary = array(
			'mode'       => 'arrival',
			'label'      => __( 'Payments: Pay on Arrival', 'modern-hotel-booking' ),
			'configured' => true,
			'url'        => admin_url( 'admin.php?page=mhbo-settings&tab=business&subtab=banking' ),
		);

$steps = array(
			'room_types'    => array(
				'key'       => 'room_types',
				'label'     => __( 'Create Room Types', 'modern-hotel-booking' ),
				'desc'      => __( 'Add your room categories, nightly rates and max guests.', 'modern-hotel-booking' ),
				'done'      => $type_count > 0,
				'cta_label' => $type_count > 0 ? __( 'Manage Types', 'modern-hotel-booking' ) : __( 'Add Room Types', 'modern-hotel-booking' ),
				'cta_url'   => admin_url( 'admin.php?page=mhbo-room-types' ),
			),
			'rooms'         => array(
				'key'       => 'rooms',
				'label'     => __( 'Add Your Rooms', 'modern-hotel-booking' ),
				'desc'      => __( 'List your physical rooms or units (like Room 101 or Cabin A).', 'modern-hotel-booking' ),
				'done'      => $room_count > 0,
				'cta_label' => $room_count > 0 ? __( 'Manage Rooms', 'modern-hotel-booking' ) : __( 'Add Rooms', 'modern-hotel-booking' ),
				'cta_url'   => admin_url( 'admin.php?page=mhbo-rooms' ),
			),
			'business_info' => array(
				'key'       => 'business_info',
				'label'     => __( 'Add Property Details', 'modern-hotel-booking' ),
				'desc'      => __( 'Save your property name and contact info for guest emails.', 'modern-hotel-booking' ),
				'done'      => $company_ready,
				'cta_label' => $company_ready ? __( 'Edit Details', 'modern-hotel-booking' ) : __( 'Add Property Details', 'modern-hotel-booking' ),
				'cta_url'   => admin_url( 'admin.php?page=mhbo-settings&tab=business' ),
			),
			'booking_page'  => array(
				'key'       => 'booking_page',
				'label'     => __( 'Publish Booking Page', 'modern-hotel-booking' ),
				'desc'      => __( 'Create and link your "Book Now" page in one click.', 'modern-hotel-booking' ),
				'done'      => $booking_page_ready,
				'cta_label' => $booking_page_ready ? __( 'Booking Flow', 'modern-hotel-booking' ) : __( 'Choose Page', 'modern-hotel-booking' ),
				'cta_url'   => admin_url( 'admin.php?page=mhbo-settings&tab=general#mhbo-sec-booking-flow' ),
			),
		);

		$completed_steps = 0;
		foreach ( $steps as $step ) {
			if ( $step['done'] ) {
				++$completed_steps;
			}
		}
		$total_steps = count( $steps );
		$is_complete = ( $completed_steps === $total_steps );

		if ( 0 === $type_count ) {
			$next_step_url = admin_url( 'admin.php?page=mhbo-room-types' );
		} elseif ( 0 === $room_count ) {
			$next_step_url = admin_url( 'admin.php?page=mhbo-rooms' );
		} elseif ( ! $company_ready ) {
			$next_step_url = admin_url( 'admin.php?page=mhbo-settings&tab=business' );
		} else {
			$next_step_url = admin_url( 'admin.php?page=mhbo-settings&tab=general#mhbo-sec-booking-flow' );
		}

		$has_sample_data = self::has_active_sample_data();

		$result = array(
			'type_count'             => $type_count,
			'room_count'             => $room_count,
			'company_name'           => $company_name,
			'company_ready'          => $company_ready,
			'booking_page_id'        => $booking_page_id,
			'booking_page_url'       => $booking_page_url,
			'booking_page_title'     => $booking_page_title,
			'booking_page_has_code'  => $booking_page_has_code,
			'booking_page_published' => $booking_page_published,
			'booking_page_status'    => $booking_page_status,
			'booking_page_ready'     => $booking_page_ready,
			'booking_page_permalink' => $booking_page_permalink,
			'booking_page_edit_url'  => $booking_page_edit_url,
			'rooms_page_id'          => $rooms_page_id,
			'rooms_page_has_code'    => $rooms_page_has_code,
			'rooms_page_published'   => $rooms_page_published,
			'rooms_page_status'      => $rooms_page_status,
			'rooms_page_ready'       => $rooms_page_ready,
			'rooms_page_permalink'   => $rooms_page_permalink,
			'rooms_page_edit_url'    => $rooms_page_edit_url,
			'modal_enabled'          => $modal_enabled,
			'portal_page_id'         => $portal_page_id,
			'portal_page_title'      => $portal_page_title,
			'portal_page_has_code'   => $portal_page_has_code,
			'portal_page_published'  => $portal_page_published,
			'portal_page_status'     => $portal_page_status,
			'portal_page_ready'      => $portal_page_ready,
			'portal_page_permalink'  => $portal_page_permalink,
			'portal_page_edit_url'   => $portal_page_edit_url,
			'balance_page_id'        => $balance_page_id,
			'balance_page_title'     => $balance_page_title,
			'balance_page_has_code'  => $balance_page_has_code,
			'balance_page_published' => $balance_page_published,
			'balance_page_status'    => $balance_page_status,
			'balance_page_ready'     => $balance_page_ready,
			'balance_page_permalink' => $balance_page_permalink,
			'balance_page_edit_url'  => $balance_page_edit_url,
			'timezone_ready'         => $timezone_ready,
			'active_timezone'        => $active_timezone,
			'payment_summary'        => $payment_summary,
			'steps'                  => $steps,
			'completed_steps'        => $completed_steps,
			'total_steps'            => $total_steps,
			'is_complete'            => $is_complete,
			'next_step_url'          => $next_step_url,
			'has_sample_data'        => $has_sample_data,
		);

		self::$runtime_status     = $result;
		self::$runtime_status_key = $fingerprint;

		return $result;
	}

	/**
	 * Determine whether tracked sample records still exist in the database.
	 */
	private static function has_active_sample_data(): bool {
		$sample = get_option( self::OPTION_SAMPLE_DATA_IDS, array() );
		if ( ! is_array( $sample ) ) {
			return false;
		}

		$room_ids = array_values( array_filter( array_map( 'absint', (array) ( $sample['room_ids'] ?? array() ) ) ) );
		$type_ids = array_values( array_filter( array_map( 'absint', (array) ( $sample['type_ids'] ?? array() ) ) ) );
		if ( array() === $room_ids && array() === $type_ids ) {
			return false;
		}

		$cached = Cache::get_query( 'mhbo_has_sample_data', Cache::TABLE_ROOMS );
		if ( is_int( $cached ) ) {
			return 1 === $cached;
		}

		global $wpdb;
		$found = 0;

		if ( array() !== $room_ids ) {
			$placeholders = implode( ',', array_fill( 0, count( $room_ids ), '%d' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Deterministic %d IN clause cached via Cache::set_query().
			$found = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE id IN (' . $placeholders . ')', $wpdb->prefix . 'mhbo_rooms', ...$room_ids ) );
		}

		if ( 0 === $found && array() !== $type_ids ) {
			$placeholders = implode( ',', array_fill( 0, count( $type_ids ), '%d' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Deterministic %d IN clause cached via Cache::set_query().
			$found = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE id IN (' . $placeholders . ')', $wpdb->prefix . 'mhbo_room_types', ...$type_ids ) );
		}

		Cache::set_query( 'mhbo_has_sample_data', $found > 0 ? 1 : 0, Cache::TABLE_ROOMS, 300 );
		return $found > 0;
	}

	/**
	 * Check whether the current (or specified) user dismissed the setup guide.
	 *
	 * @param int $user_id Optional user ID (defaults to current user).
	 */
	public static function is_guide_dismissed( int $user_id = 0 ): bool {
		$uid = $user_id > 0 ? $user_id : get_current_user_id();
		if ( $uid <= 0 ) {
			return false;
		}
		return '1' === (string) get_user_meta( $uid, self::USER_META_GUIDE_DISMISSED, true );
	}

	/**
	 * Persist per-user setup guide dismissal state.
	 *
	 * @param bool $dismissed True to dismiss, false to restore.
	 * @param int  $user_id   Optional user ID (defaults to current user).
	 */
	public static function set_guide_dismissed( bool $dismissed, int $user_id = 0 ): bool {
		$uid = $user_id > 0 ? $user_id : get_current_user_id();
		if ( $uid <= 0 ) {
			return false;
		}

		if ( $dismissed ) {
			update_user_meta( $uid, self::USER_META_GUIDE_DISMISSED, '1' );
		} else {
			delete_user_meta( $uid, self::USER_META_GUIDE_DISMISSED );
		}
		return true;
	}

	/**
	 * Create and link a standard WordPress page with the appropriate block or shortcode.
	 *
	 * Idempotent when the linked option already points to a published page containing
	 * the expected block or shortcode.
	 *
	 * @param string $page_type One of 'booking', 'rooms', 'guest_portal', or (Pro) 'balance_payment'.
	 * @return array{page_id: int, title: string, permalink: string, edit_url: string, created: bool}|\WP_Error
	 */
	public static function create_and_link_page( string $page_type ): array|\WP_Error {
		if ( ! Capabilities::current_user_can( Capabilities::MANAGE_SETTINGS ) || ! current_user_can( 'publish_pages' ) ) {
			return new \WP_Error(
				'mhbo_forbidden',
				I18n::get_label('msg_insufficient_permissions'),
				array( 'status' => 403 )
			);
		}

		$configs = array(
			'booking'      => array(
				'title'   => __( 'Book Now', 'modern-hotel-booking' ),
				'slug'    => 'book-now',
				'content' => "<!-- wp:modern-hotel-booking/booking-form /-->\n",
				'option'  => 'mhbo_booking_page',
				'needles' => array( '[mhbo_booking_form', '[modern_hotel_booking', 'wp:modern-hotel-booking/booking-form' ),
			),
			'rooms'        => array(
				'title'   => __( 'Our Rooms', 'modern-hotel-booking' ),
				'slug'    => 'our-rooms',
				'content' => "<!-- wp:modern-hotel-booking/rooms-grid /-->\n",
				'option'  => self::OPTION_ROOMS_PAGE,
				'needles' => array( '[mhbo_rooms', 'wp:modern-hotel-booking/rooms-grid' ),
			),
			'guest_portal' => array(
				'title'   => __( 'My Booking', 'modern-hotel-booking' ),
				'slug'    => 'my-booking',
				'content' => "<!-- wp:modern-hotel-booking/guest-portal /-->\n",
				'option'  => 'mhbo_guest_portal_page',
				'needles' => array( '[mhbo_guest_portal', 'wp:modern-hotel-booking/guest-portal' ),
			),
		);

if ( ! isset( $configs[ $page_type ] ) ) {
			return new \WP_Error(
				'mhbo_invalid_page_type',
				__( 'Unsupported setup page type.', 'modern-hotel-booking' ),
				array( 'status' => 400 )
			);
		}

		$cfg    = $configs[ $page_type ];
		$option = $cfg['option'];

		$existing_id = (int) get_option( $option, 0 );
		$existing    = self::inspect_page( $existing_id, $cfg['needles'] );
		if ( $existing['ready'] ) {
			return array(
				'page_id'   => $existing['page_id'],
				'title'     => $existing['title'],
				'permalink' => $existing['permalink'],
				'edit_url'  => $existing['edit_url'],
				'created'   => false,
			);
		}

		// Discover any existing published page carrying the matching block/shortcode before creating a duplicate.
		$discovered = self::find_existing_published_page( $page_type, $cfg['needles'], $cfg['slug'], true );
		if ( $discovered instanceof \WP_Post ) {
			$discovered_id = (int) $discovered->ID;
			update_option( $option, $discovered_id );
			Cache::bump( Cache::TABLE_SETTINGS );
			self::reset_runtime_cache();
			$raw_link = get_permalink( $discovered_id );
			return array(
				'page_id'   => $discovered_id,
				'title'     => (string) $discovered->post_title,
				'permalink' => is_string( $raw_link ) ? $raw_link : '',
				'edit_url'  => self::resolve_edit_url( $discovered_id ),
				'created'   => false,
			);
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => $cfg['title'],
				'post_name'    => $cfg['slug'],
				'post_content' => $cfg['content'],
				'post_status'  => 'publish',
				'post_type'    => 'page',
			),
			true
		);

		if ( is_wp_error( $page_id ) ) {
			return $page_id;
		}

		$page_id = (int) $page_id;
		if ( $page_id <= 0 ) {
			return new \WP_Error(
				'mhbo_page_create_failed',
				__( 'Could not create WordPress page.', 'modern-hotel-booking' ),
				array( 'status' => 500 )
			);
		}

		update_option( $option, $page_id );
		Cache::bump( Cache::TABLE_SETTINGS );
		self::reset_runtime_cache();

		$edit_url = (string) get_edit_post_link( $page_id, 'raw' );
		if ( '' === $edit_url ) {
			$edit_url = admin_url( 'post.php?post=' . $page_id . '&action=edit' );
		}

		return array(
			'page_id'   => $page_id,
			'title'     => $cfg['title'],
			'permalink' => (string) get_permalink( $page_id ),
			'edit_url'  => $edit_url,
			'created'   => true,
		);
	}

	/**
	 * Seed idempotent sample room types and physical rooms for new-user previews.
	 *
	 * @return array{
	 *     seeded: bool,
	 *     created_types: int,
	 *     created_rooms: int,
	 *     type_ids: list<int>,
	 *     room_ids: list<int>,
	 *     message: string
	 * }|\WP_Error
	 */
	public static function seed_sample_data(): array|\WP_Error {
		if ( ! Capabilities::current_user_can( Capabilities::MANAGE_ROOMS ) && ! Capabilities::current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			return new \WP_Error(
				'mhbo_forbidden',
				I18n::get_label('msg_insufficient_permissions'),
				array( 'status' => 403 )
			);
		}

		$existing = get_option( self::OPTION_SAMPLE_DATA_IDS, array() );
		if ( is_array( $existing ) && self::has_active_sample_data() ) {
			$existing_types = array_values( array_filter( array_map( 'absint', (array) ( $existing['type_ids'] ?? array() ) ) ) );
			$existing_rooms = array_values( array_filter( array_map( 'absint', (array) ( $existing['room_ids'] ?? array() ) ) ) );
			return array(
				'seeded'        => false,
				'created_types' => 0,
				'created_rooms' => 0,
				'type_ids'      => $existing_types,
				'room_ids'      => $existing_rooms,
				'message'       => __( 'Sample rooms are already active.', 'modern-hotel-booking' ),
			);
		}

		global $wpdb;
		$types_table = $wpdb->prefix . 'mhbo_room_types';
		$rooms_table = $wpdb->prefix . 'mhbo_rooms';

		$catalog = array(
			array(
				'name'        => __( 'Standard Double Room', 'modern-hotel-booking' ),
				'description' => __( 'Comfortable double room with queen bed, workspace, and en-suite bathroom.', 'modern-hotel-booking' ),
				'base_price'  => '120.0000',
				'max_adults'  => 2,
				'amenities'   => wp_json_encode( array( 'wifi', 'ac', 'tv' ) ),
				'rooms'       => array( '101', '102' ),
			),
			array(
				'name'        => __( 'Deluxe Suite', 'modern-hotel-booking' ),
				'description' => __( 'Spacious suite with separate lounge seating, panoramic view, and complimentary breakfast.', 'modern-hotel-booking' ),
				'base_price'  => '220.0000',
				'max_adults'  => 4,
				'amenities'   => wp_json_encode( array( 'wifi', 'ac', 'tv', 'breakfast' ) ),
				'rooms'       => array( '201', '202' ),
			),
		);

		$type_ids = array();
		$room_ids = array();

		foreach ( $catalog as $spec ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Controlled onboarding sample seed.
			$inserted_type = $wpdb->insert(
				$types_table,
				array(
					'name'        => $spec['name'],
					'description' => $spec['description'],
					'base_price'  => $spec['base_price'],
					'max_adults'  => $spec['max_adults'],
					'total_rooms' => count( $spec['rooms'] ),
					'amenities'   => (string) $spec['amenities'],
				),
				array( '%s', '%s', '%s', '%d', '%d', '%s' )
			);

			if ( false === $inserted_type ) {
				continue;
			}

			$type_id = (int) $wpdb->insert_id;
			if ( $type_id <= 0 ) {
				continue;
			}
			$type_ids[] = $type_id;
			I18n::register_room_type_strings( $type_id, $spec['name'], $spec['description'] );

			foreach ( $spec['rooms'] as $room_num ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Controlled onboarding sample seed.
				$inserted_room = $wpdb->insert(
					$rooms_table,
					array(
						'type_id'     => $type_id,
						'room_number' => $room_num,
						'status'      => 'available',
					),
					array( '%d', '%s', '%s' )
				);

				if ( false !== $inserted_room && (int) $wpdb->insert_id > 0 ) {
					$room_ids[] = (int) $wpdb->insert_id;
				}
			}
		}

		update_option(
			self::OPTION_SAMPLE_DATA_IDS,
			array(
				'type_ids' => $type_ids,
				'room_ids' => $room_ids,
			),
			false
		);

		Cache::invalidate_rooms();
		Cache::clear_dashboard_transients();
		self::reset_runtime_cache();

		return array(
			'seeded'        => true,
			'created_types' => count( $type_ids ),
			'created_rooms' => count( $room_ids ),
			'type_ids'      => $type_ids,
			'room_ids'      => $room_ids,
			'message'       => sprintf(
				/* translators: 1: number of room types created, 2: number of physical rooms created */
				__( 'Created %1$d sample room types and %2$d physical rooms.', 'modern-hotel-booking' ),
				count( $type_ids ),
				count( $room_ids )
			),
		);
	}

	/**
	 * Safely remove tracked sample room types and physical rooms without deleting booked units.
	 *
	 * @return array{
	 *     removed_rooms: int,
	 *     removed_types: int,
	 *     skipped_booked_rooms: int,
	 *     message: string
	 * }|\WP_Error
	 */
	public static function remove_sample_data(): array|\WP_Error {
		if ( ! Capabilities::current_user_can( Capabilities::MANAGE_ROOMS ) && ! Capabilities::current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			return new \WP_Error(
				'mhbo_forbidden',
				I18n::get_label('msg_insufficient_permissions'),
				array( 'status' => 403 )
			);
		}

		$sample = get_option( self::OPTION_SAMPLE_DATA_IDS, array() );
		if ( ! is_array( $sample ) ) {
			delete_option( self::OPTION_SAMPLE_DATA_IDS );
			return array(
				'removed_rooms'        => 0,
				'removed_types'        => 0,
				'skipped_booked_rooms' => 0,
				'message'              => __( 'No sample data found to remove.', 'modern-hotel-booking' ),
			);
		}

		$room_ids = array_values( array_filter( array_map( 'absint', (array) ( $sample['room_ids'] ?? array() ) ) ) );
		$type_ids = array_values( array_filter( array_map( 'absint', (array) ( $sample['type_ids'] ?? array() ) ) ) );

		if ( array() === $room_ids && array() === $type_ids ) {
			delete_option( self::OPTION_SAMPLE_DATA_IDS );
			return array(
				'removed_rooms'        => 0,
				'removed_types'        => 0,
				'skipped_booked_rooms' => 0,
				'message'              => __( 'No sample data found to remove.', 'modern-hotel-booking' ),
			);
		}

		global $wpdb;
		$bookings_table = $wpdb->prefix . 'mhbo_bookings';
		$rooms_table    = $wpdb->prefix . 'mhbo_rooms';
		$types_table    = $wpdb->prefix . 'mhbo_room_types';

		$booked_room_ids    = array();
		$deletable_room_ids = $room_ids;

		if ( array() !== $room_ids ) {
			$room_placeholders = implode( ',', array_fill( 0, count( $room_ids ), '%d' ) );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Deterministic %d IN clause checking bookings before sample cleanup.
			$booked_raw = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT DISTINCT room_id FROM %i WHERE room_id IN (' . $room_placeholders . ')',
					$bookings_table,
					...$room_ids
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
			$booked_room_ids    = array_values( array_filter( array_map( 'absint', is_array( $booked_raw ) ? $booked_raw : array() ) ) );
			$deletable_room_ids = array_values( array_diff( $room_ids, $booked_room_ids ) );
		}

		$removed_rooms = 0;
		if ( array() !== $deletable_room_ids ) {
			$del_placeholders = implode( ',', array_fill( 0, count( $deletable_room_ids ), '%d' ) );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Deterministic %d IN clause deleting only unbooked sample rooms.
			$deleted = $wpdb->query(
				$wpdb->prepare(
					'DELETE FROM %i WHERE id IN (' . $del_placeholders . ')',
					$rooms_table,
					...$deletable_room_ids
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
			$removed_rooms = max( 0, (int) $deleted );
		}

		$remaining_type_ids = array();
		$deletable_type_ids = $type_ids;
		if ( array() !== $type_ids ) {
			$type_placeholders = implode( ',', array_fill( 0, count( $type_ids ), '%d' ) );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Deterministic %d IN clause checking remaining rooms per type.
			$used_raw = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT DISTINCT type_id FROM %i WHERE type_id IN (' . $type_placeholders . ')',
					$rooms_table,
					...$type_ids
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
			$remaining_type_ids = array_values( array_filter( array_map( 'absint', is_array( $used_raw ) ? $used_raw : array() ) ) );
			$deletable_type_ids = array_values( array_diff( $type_ids, $remaining_type_ids ) );
		}

		$removed_types = 0;
		if ( array() !== $deletable_type_ids ) {
			$del_type_placeholders = implode( ',', array_fill( 0, count( $deletable_type_ids ), '%d' ) );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Deterministic %d IN clause deleting empty sample room types.
			$deleted_t = $wpdb->query(
				$wpdb->prepare(
					'DELETE FROM %i WHERE id IN (' . $del_type_placeholders . ')',
					$types_table,
					...$deletable_type_ids
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
			$removed_types = max( 0, (int) $deleted_t );
			foreach ( $deletable_type_ids as $del_type_id ) {
				I18n::delete_room_type_strings( $del_type_id );
			}
		}

		$surviving_rooms = array_values( array_intersect( $room_ids, $booked_room_ids ) );
		$surviving_types = array_values( array_intersect( $type_ids, $remaining_type_ids ) );

		if ( array() !== $surviving_rooms || array() !== $surviving_types ) {
			update_option(
				self::OPTION_SAMPLE_DATA_IDS,
				array(
					'type_ids' => $surviving_types,
					'room_ids' => $surviving_rooms,
				),
				false
			);
		} else {
			delete_option( self::OPTION_SAMPLE_DATA_IDS );
		}

		Cache::invalidate_rooms();
		Cache::clear_dashboard_transients();
		self::reset_runtime_cache();

		$skipped = count( $booked_room_ids );
		$message = $skipped > 0
			? sprintf(
				/* translators: 1: rooms removed, 2: types removed, 3: rooms kept because of bookings */
				__( 'Removed %1$d sample rooms and %2$d room types (%3$d kept because bookings exist).', 'modern-hotel-booking' ),
				$removed_rooms,
				$removed_types,
				$skipped
			)
			: sprintf(
				/* translators: 1: rooms removed, 2: types removed */
				__( 'Removed %1$d sample rooms and %2$d room types.', 'modern-hotel-booking' ),
				$removed_rooms,
				$removed_types
			);

		return array(
			'removed_rooms'        => $removed_rooms,
			'removed_types'        => $removed_types,
			'skipped_booked_rooms' => $skipped,
			'message'              => $message,
		);
	}

	/**
	 * Return naturally sorted physical rooms for Gutenberg block pickers.
	 *
	 * @return list<array{id: int, label: string, room_number: string, type_name: string}>
	 */
	public static function get_editor_rooms(): array {
		$cached = Cache::get_query( 'mhbo_editor_rooms_list', Cache::TABLE_ROOMS );
		if ( is_array( $cached ) ) {
			/** @var list<array{id: int, label: string, room_number: string, type_name: string}> $cached */
			return $cached;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached via Cache::set_query( ..., Cache::TABLE_ROOMS ).
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT r.id, r.room_number, r.status, t.name AS type_name
				 FROM %i r
				 LEFT JOIN %i t ON r.type_id = t.id
				 ORDER BY r.id ASC
				 LIMIT 200',
				$wpdb->prefix . 'mhbo_rooms',
				$wpdb->prefix . 'mhbo_room_types'
			)
		);

		if ( ! is_array( $rows ) || array() === $rows ) {
			Cache::set_query( 'mhbo_editor_rooms_list', array(), Cache::TABLE_ROOMS, 300 );
			return array();
		}

		usort(
			$rows,
			static function ( object $a, object $b ): int {
				$cmp = strnatcasecmp( (string) ( $a->room_number ?? '' ), (string) ( $b->room_number ?? '' ) );
				if ( 0 !== $cmp ) {
					return $cmp;
				}
				return ( (int) ( $a->id ?? 0 ) ) <=> ( (int) ( $b->id ?? 0 ) );
			}
		);

		$items = array();
		foreach ( $rows as $row ) {
			$id          = (int) ( $row->id ?? 0 );
			$room_number = trim( (string) ( $row->room_number ?? '' ) );
			$type_name   = trim( I18n::decode( (string) ( $row->type_name ?? '' ) ) ?? '' );
			if ( $id <= 0 ) {
				continue;
			}
			$display_num = '' !== $room_number ? $room_number : '#' . $id;
			$label       = '' !== $type_name
				? sprintf( '%s — %s (#%d)', $display_num, $type_name, $id )
				: sprintf( '%s (#%d)', $display_num, $id );

			$items[] = array(
				'id'          => $id,
				'label'       => $label,
				'room_number' => $display_num,
				'type_name'   => $type_name,
			);
		}

		Cache::set_query( 'mhbo_editor_rooms_list', $items, Cache::TABLE_ROOMS, 300 );
		return $items;
	}

	/**
	 * Render the compact onboarding checklist card on the main Dashboard page
	 * while initial property configuration is still incomplete.
	 */
	public static function render_dashboard_checklist(): void {
		if ( ! Capabilities::current_user_can( Capabilities::MANAGE_ROOMS ) && ! Capabilities::current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			return;
		}

		$status = self::get_status();
		if ( $status['is_complete'] ) {
			return;
		}

		$dismissed   = self::is_guide_dismissed();
		$pct         = (int) round( ( $status['completed_steps'] / max( 1, $status['total_steps'] ) ) * 100 );
		$can_publish = Capabilities::current_user_can( Capabilities::MANAGE_SETTINGS ) && current_user_can( 'publish_pages' );
		$can_rooms   = Capabilities::current_user_can( Capabilities::MANAGE_ROOMS ) || Capabilities::current_user_can( Capabilities::MANAGE_SETTINGS );
		$found_next  = false;
		?>
		<div id="mhbo-dash-setup-pill-wrap" class="mhbo-guide-pill-wrapper<?php echo $dismissed ? '' : ' is-hidden'; ?>">
			<button type="button" class="button button-secondary mhbo-guide-reopen-btn" data-mhbo-guide-scope="dashboard">
				<span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span>
				<span>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: completed setup steps, 2: total setup steps */
							__( 'Show Setup Guide (%1$d/%2$d)', 'modern-hotel-booking' ),
							$status['completed_steps'],
							$status['total_steps']
						)
					);
					?>
				</span>
			</button>
		</div>

		<section id="mhbo-dash-setup-card" class="mhbo-dash-setup-card<?php echo $dismissed ? ' is-hidden' : ''; ?>" aria-label="<?php esc_attr_e( 'Property Setup Checklist', 'modern-hotel-booking' ); ?>">
			<div class="mhbo-dash-setup-header">
				<div class="mhbo-dash-setup-title-group">
					<span id="mhbo-dash-setup-progress-label" class="mhbo-dash-setup-badge">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: completed setup steps, 2: total setup steps */
								__( '%1$d of %2$d done', 'modern-hotel-booking' ),
								$status['completed_steps'],
								$status['total_steps']
							)
						);
						?>
					</span>
					<div>
						<h2 class="mhbo-dash-setup-title"><?php esc_html_e( 'Quick Start: Get Live in 4 Simple Steps', 'modern-hotel-booking' ); ?></h2>
						<p class="mhbo-dash-setup-desc"><?php esc_html_e( 'Follow these 4 basics in order to publish your rooms and start accepting reservations online.', 'modern-hotel-booking' ); ?></p>
					</div>
				</div>
				<div class="mhbo-dash-setup-header-actions">
					<?php if ( $can_rooms && ( 0 === $status['room_count'] || $status['has_sample_data'] ) ) : ?>
						<?php if ( $status['has_sample_data'] ) : ?>
							<button type="button" class="button button-secondary mhbo-sample-data-btn" data-sample-action="remove">
								<?php esc_html_e( 'Remove Sample Rooms', 'modern-hotel-booking' ); ?>
							</button>
						<?php else : ?>
							<?php if ( $can_publish && ! $status['booking_page_ready'] ) : ?>
								<button type="button" class="button button-primary mhbo-sample-data-btn" data-sample-action="demo" title="<?php esc_attr_e( 'Loads 2 sample room types, 4 rooms, and publishes your Book Now page in 1 click', 'modern-hotel-booking' ); ?>">
									<?php esc_html_e( 'Try Demo in 1 Click', 'modern-hotel-booking' ); ?>
								</button>
							<?php endif; ?>
							<button type="button" class="button button-secondary mhbo-sample-data-btn" data-sample-action="seed">
								<?php esc_html_e( 'Load Sample Rooms', 'modern-hotel-booking' ); ?>
							</button>
						<?php endif; ?>
					<?php endif; ?>
					<button type="button" class="button mhbo-onboarding-dismiss-btn mhbo-dash-dismiss-btn" data-mhbo-guide-scope="dashboard">
						<span aria-hidden="true">&times;</span> <?php esc_html_e( 'Hide Guide', 'modern-hotel-booking' ); ?>
					</button>
				</div>
			</div>

			<div class="mhbo-dash-setup-progress" role="progressbar" aria-labelledby="mhbo-dash-setup-progress-label" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) $pct ); ?>">
				<div class="mhbo-dash-setup-progress-fill" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
			</div>

			<div class="mhbo-dash-setup-steps">
				<?php $step_num = 0; ?>
				<?php foreach ( $status['steps'] as $step_key => $step ) : ?>
					<?php
					++$step_num;
					$is_done    = $step['done'];
					$is_current = ! $is_done && ! $found_next;
					if ( $is_current ) {
						$found_next = true;
					}
					$step_class         = 'mhbo-dash-setup-step' . ( $is_done ? ' is-done' : ( $is_current ? ' is-current' : '' ) );
					$booking_is_draft   = 'booking_page' === $step_key
						&& ! $is_done
						&& $status['booking_page_id'] > 0
						&& $status['booking_page_has_code']
						&& in_array( $status['booking_page_status'], array( 'draft', 'pending', 'private' ), true );
					?>
					<div class="<?php echo esc_attr( $step_class ); ?>">
						<div class="mhbo-dash-setup-step-status" aria-hidden="true">
							<?php echo $is_done ? '✓' : esc_html( (string) $step_num ); ?>
						</div>
						<div class="mhbo-dash-setup-step-body">
							<div class="mhbo-dash-setup-step-title"><?php echo esc_html( $step['label'] ); ?></div>
							<div class="mhbo-dash-setup-step-desc"><?php echo esc_html( $step['desc'] ); ?></div>
							<div class="mhbo-dash-setup-step-actions">
								<?php if ( 'booking_page' === $step_key && $booking_is_draft && '' !== $status['booking_page_edit_url'] ) : ?>
									<a href="<?php echo esc_url( $status['booking_page_edit_url'] ); ?>" class="button button-small <?php echo $is_current ? 'button-primary' : 'button-secondary'; ?>">
										<?php esc_html_e( 'Publish Draft →', 'modern-hotel-booking' ); ?>
									</a>
								<?php elseif ( 'booking_page' === $step_key && ! $is_done && $can_publish ) : ?>
									<button type="button" class="button button-small <?php echo $is_current ? 'button-primary' : 'button-secondary'; ?> mhbo-create-page-btn" data-page-type="booking" data-reload="1">
										<?php esc_html_e( 'Create Booking Page', 'modern-hotel-booking' ); ?>
									</button>
									<a href="<?php echo esc_url( $step['cta_url'] ); ?>" class="button button-small button-secondary">
										<?php esc_html_e( 'Pick Existing', 'modern-hotel-booking' ); ?>
									</a>
								<?php elseif ( 'booking_page' === $step_key && $is_done && '' !== $status['booking_page_permalink'] ) : ?>
									<a href="<?php echo esc_url( $status['booking_page_permalink'] ); ?>" target="_blank" rel="noopener noreferrer" class="button button-small button-secondary">
										<?php esc_html_e( 'View Page ↗', 'modern-hotel-booking' ); ?>
									</a>
									<a href="<?php echo esc_url( $step['cta_url'] ); ?>" class="button button-small button-secondary">
										<?php esc_html_e( 'Settings', 'modern-hotel-booking' ); ?>
									</a>
								<?php else : ?>
									<a href="<?php echo esc_url( $step['cta_url'] ); ?>" class="button button-small <?php echo $is_current ? 'button-primary' : 'button-secondary'; ?>">
										<?php echo esc_html( $step['cta_label'] ); ?>
									</a>
								<?php endif; ?>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ( ! $status['timezone_ready'] || ! $status['payment_summary']['configured'] ) : ?>
				<div class="mhbo-dash-setup-cues">
					<?php if ( ! $status['timezone_ready'] ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=mhbo-settings&tab=general#mhbo-sec-stay-timing' ) ); ?>" class="mhbo-dash-setup-cue is-warn">
							<span class="dashicons dashicons-clock" aria-hidden="true"></span>
							<span>
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: active timezone fallback such as UTC */
										__( 'Your timezone is set to %s — pick your local property timezone so check-in dates match your location.', 'modern-hotel-booking' ),
										$status['active_timezone']
									)
								);
								?>
							</span>
						</a>
					<?php endif; ?>
					<?php if ( ! $status['payment_summary']['configured'] ) : ?>
						<a href="<?php echo esc_url( $status['payment_summary']['url'] ); ?>" class="mhbo-dash-setup-cue is-warn">
							<span class="dashicons dashicons-money-alt" aria-hidden="true"></span>
							<span><?php esc_html_e( 'No payment option is turned on yet — enable Pay on Arrival, Bank Transfer, Stripe, PayPal or Braintree.', 'modern-hotel-booking' ); ?></span>
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="mhbo-dash-setup-links-bar">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=mhbo-settings&tab=general#mhbo-next-steps-guides' ) ); ?>" class="mhbo-setup-secondary-link">
					<?php esc_html_e( 'Explore Next Steps & Docs', 'modern-hotel-booking' ); ?> &rarr;
				</a>
				<a href="<?php echo esc_url( self::get_docs_url( 'quick-start' ) ); ?>" target="_blank" rel="noopener noreferrer" class="mhbo-next-step-doc">
					<?php esc_html_e( 'Quick Start Guide', 'modern-hotel-booking' ); ?>
					<span class="dashicons dashicons-external" aria-hidden="true"></span>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'modern-hotel-booking' ); ?></span>
				</a>
			</div>
		</section>
		<?php
	}

	/**
	 * Render a helpful admin-aware empty state when no rooms or room types are configured yet.
	 *
	 * Shared by both [mhbo_booking_form]/[mhbo_room_calendar] and [mhbo_rooms].
	 *
	 * @param string $context Either 'calendar' or 'rooms_grid'.
	 * @return string Escaped HTML string.
	 */
	public static function render_frontend_empty_notice( string $context = 'calendar' ): string {
		if ( ! Capabilities::current_user_can( Capabilities::MANAGE_ROOMS ) && ! Capabilities::current_user_can( Capabilities::MANAGE_SETTINGS ) ) {
			$guest_message = 'rooms_grid' === $context
				? __( 'Rooms are currently being prepared. Please check back soon or contact the hotel directly for booking inquiries.', 'modern-hotel-booking' )
				: __( 'Online reservations are currently being prepared. Please contact the hotel directly for booking inquiries.', 'modern-hotel-booking' );

			return '<div class="mhbo-guest-notice" style="padding:28px 20px; text-align:center; background:#f9fafb; border:1px solid #e5e7eb; border-radius:8px; color:#4b5563; font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif; margin:20px 0;">'
				. '<p style="margin:0; font-size:15px; font-weight:500;">' . esc_html( $guest_message ) . '</p>'
				. '</div>';
		}

		$counts      = self::get_inventory_counts();
		$needs_types = ( 0 === $counts['type_count'] );
		$target_url  = $needs_types ? admin_url( 'admin.php?page=mhbo-room-types' ) : admin_url( 'admin.php?page=mhbo-rooms' );
		$cta_label   = $needs_types
			? __( 'Step 1: Add Your First Room Type →', 'modern-hotel-booking' )
			: __( 'Step 2: Add Your First Room →', 'modern-hotel-booking' );

		$lead_text = 'rooms_grid' === $context
			? __( 'To show your Rooms Grid and take bookings, create at least one Room Type (category and nightly rate), then add your individual rooms.', 'modern-hotel-booking' )
			: __( 'To show live availability and take bookings, add your first Room Type and at least one room in WordPress.', 'modern-hotel-booking' );

		return '<div class="mhbo-setup-notice" style="background:#f0f6fc; border-left:4px solid #2271b1; padding:24px; border-radius:8px; font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif; margin:24px 0; color:#1d2327; box-shadow:0 1px 3px rgba(0,0,0,0.05);">'
			. '<div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">'
				. '<span style="font-size:24px;" aria-hidden="true">🏨</span>'
				. '<h3 style="margin:0; font-size:18px; font-weight:700; color:#1d2327;">' . esc_html__( 'Modern Hotel Booking — Quick Setup Needed', 'modern-hotel-booking' ) . '</h3>'
			. '</div>'
			. '<p style="margin:0 0 14px 0; font-size:14px; line-height:1.5; color:#50575e;">' . esc_html( $lead_text ) . '</p>'
			. '<div style="background:#ffffff; border:1px solid #dcdcde; border-radius:6px; padding:14px 18px; margin-bottom:16px;">'
				. '<strong style="display:block; margin-bottom:6px; color:#1d2327; font-size:13px;">' . esc_html__( '2 quick steps to show your rooms here:', 'modern-hotel-booking' ) . '</strong>'
				. '<ol style="margin:0 0 0 20px; padding:0; font-size:13px; line-height:1.6; color:#50575e;">'
					. '<li>' . esc_html__( 'Create a Room Type (like Deluxe Suite or Standard Double) with your nightly rate.', 'modern-hotel-booking' ) . '</li>'
					. '<li>' . esc_html__( 'Add your rooms (like Room 101 and Room 102) under that Room Type.', 'modern-hotel-booking' ) . '</li>'
				. '</ol>'
			. '</div>'
			. '<a href="' . esc_url( $target_url ) . '" class="button button-primary" style="background:#2271b1; color:#ffffff; padding:8px 18px; text-decoration:none; border-radius:4px; font-weight:600; display:inline-block; font-size:14px;">' . esc_html( $cta_label ) . '</a>'
		. '</div>';
	}
}
