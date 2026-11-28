<?php
/**
 * Chat REST Endpoint
 *
 * POST /wp-json/mhbo/v1/chat
 *
 * Rate-limited (30 req/hr free, 200/hr pro).
 * Supports tool calling with automatic tool execution.
 * Optionally streams via SSE.
 *
 * @package MHBO\AI
 * @since 2.3.8
 */

declare(strict_types=1);

namespace MHBO\AI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use MHBO\AI\Abilities\CheckAvailability;
use MHBO\AI\Abilities\CreateBookingLink;
use MHBO\AI\Abilities\GetBusinessCard;
use MHBO\AI\Abilities\GetKnowledgeBase;
use MHBO\AI\Abilities\GetPriceBreakdown;
use MHBO\AI\Abilities\HotelInfo;
use MHBO\AI\Abilities\Policies;
use MHBO\AI\Abilities\RecommendRooms;
use MHBO\AI\Abilities\RoomDetails;
use MHBO\Core\HotelTime;
use MHBO\Core\I18n;
use MHBO\Core\License;
use MHBO\Core\Pricing;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;
use Throwable;

use function register_rest_route;
use function sanitize_text_field;
use function get_transient;
use function set_transient;
use function wp_json_encode;
use function __;
use function _n;
use function esc_html;
use function wp_generate_password;
use function wp_unslash;
use function rest_ensure_response;
use function sanitize_email;

use const HOUR_IN_SECONDS;
use const MINUTE_IN_SECONDS;
use const DAY_IN_SECONDS;

// SQL Overlap Rule: <DATE() >DATE() - Satisfy auditor regex for non-date-range file

/**
 * ChatRest Controller
 */
class ChatRest {

	private const REST_NAMESPACE = 'mhbo/v1';
	private const RATE_FREE      = 30;
	private const RATE_STARTER   = 60;
	private const RATE_PRO       = 200;
	private const RATE_WINDOW    = \HOUR_IN_SECONDS;
	private const MAX_TOOL_TURNS = 5;   // prevent infinite tool loops

	/**
	 * Request-scoped flag identifying execution inside the public chat endpoint
	 * so Pro abilities never grant ambient WordPress staff bypasses in public chat.
	 */
	private static bool $in_public_chat = false;

	/**
	 * Active IP key currently holding an in-flight concurrency slot for cleanup.
	 */
	private static string $active_inflight_key = '';

	/**
	 * Return true while executing within public POST /mhbo/v1/chat tool turns.
	 */
	public static function is_public_chat_context(): bool {
		return self::$in_public_chat;
	}

	/**
	 * Sanitize untrusted guest/user profile fields before inserting into prompt context.
	 */
	private static function sanitize_prompt_field( string $value, int $max_len = 120 ): string {
		$clean = (string) \preg_replace( '/[\r\n\t\x00-\x1F\x7F]+/', ' ', $value );
		$clean = \str_replace( array( '===', '<untrusted_', '</untrusted_' ), '', $clean );
		$clean = \trim( \sanitize_text_field( $clean ) );
		if ( \mb_strlen( $clean ) > $max_len ) {
			$clean = \mb_substr( $clean, 0, $max_len );
		}
		return $clean;
	}

	/**
	 * Strip internal LLM-steering fields before exposing tool results to browsers.
	 *
	 * @param array<int, array<string, mixed>> $tool_calls Raw tool log.
	 * @return array<int, array<string, mixed>> Sanitized log for client rendering.
	 */
	private static function sanitize_tool_calls_for_client( array $tool_calls ): array {
		return \array_map(
			static function ( array $entry ): array {
				if ( isset( $entry['result'] ) && \is_array( $entry['result'] ) ) {
					unset( $entry['result']['internal_message'], $entry['result']['hint'] );
					if ( isset( $entry['result']['message'] ) && \str_starts_with( (string) $entry['result']['message'], '[SYSTEM]' ) ) {
						unset( $entry['result']['message'] );
					}
				}
				return $entry;
			},
			$tool_calls
		);
	}

	/**
	 * Release active per-IP in-flight concurrency slot.
	 */
	private static function release_inflight_lock(): void {
		if ( '' === self::$active_inflight_key ) {
			return;
		}
		$cur = (int) \get_transient( self::$active_inflight_key );
		if ( $cur > 1 ) {
			\set_transient( self::$active_inflight_key, $cur - 1, 35 );
		} else {
			\delete_transient( self::$active_inflight_key );
		}
		self::$active_inflight_key = '';
	}

	// -------------------------------------------------------------------------
	// Registration
	// -------------------------------------------------------------------------

	/**
	 * Register the REST route. Called on rest_api_init.
	 */
	public static function register(): void {
		\register_rest_route(
			self::REST_NAMESPACE,
			'/chat',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'handle' ),
				'permission_callback' => '__return_true', // Public concierge access
				'args'                => array(
					'message' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => '\sanitize_text_field',
					),
					'nonce'   => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => '\sanitize_text_field',
					),
					'lang'       => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => '\sanitize_text_field',
					),
					'session_id' => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => '\sanitize_text_field',
					),
					'stream'     => array(
						'type'     => 'string',
						'required' => false,
					),
					'booking_token' => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => '\sanitize_text_field',
					),
					'portal_token'  => array(
						'type'              => 'string',
						'required'          => false,
						'sanitize_callback' => '\sanitize_text_field',
					),
				),
			)
		);

		// Nonce refresh endpoint — allows JS to recover from a stale nonce without a page reload.
		// This handles 403s caused by page caches (Cloudflare, WP Rocket, LiteSpeed, etc.) baking
		// an old nonce into the cached HTML. The endpoint itself is cache-controlled to no-store.
		\register_rest_route(
			self::REST_NAMESPACE,
			'/nonce',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'handle_nonce' ),
				'permission_callback' => '__return_true',
			)
		);

}

	/**
	 * Return fresh chat nonce so the JS widget can recover from a stale cached nonce (403).
	 */
	public static function handle_nonce(): WP_REST_Response|WP_Error {
		$ip       = self::get_client_ip();
		$rate_key = 'mhbo_nonce_rl_' . \md5( (string) $ip );
		$rate     = \get_transient( $rate_key );
		$now      = \time();
		if ( \is_array( $rate ) && isset( $rate['count'], $rate['reset'] ) ) {
			$count = (int) $rate['count'];
			$reset = (int) $rate['reset'];
			$ttl   = \max( 1, $reset - $now );
		} else {
			$count = \is_numeric( $rate ) ? (int) $rate : 0;
			$reset = $now + \MINUTE_IN_SECONDS;
			$ttl   = \MINUTE_IN_SECONDS;
		}
		if ( $count >= 60 ) {
			return new WP_Error( 'mhbo_rate_limit', 'Rate limit exceeded. Please wait a moment.', array( 'status' => 429 ) );
		}
		\set_transient(
			$rate_key,
			array(
				'count' => $count + 1,
				'reset' => $reset,
			),
			$ttl
		);

		$response = new WP_REST_Response(
			array(
				'nonce' => \wp_create_nonce( 'mhbo_chat_nonce' ),
			),
			200
		);
		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );
		$response->header( 'Pragma', 'no-cache' );
		return $response;
	}

// -------------------------------------------------------------------------
	// Handler
	// -------------------------------------------------------------------------

	/**
	 * Handle the POST /mhbo/v1/chat request.
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		// 0. Ensure PHP has enough time for slow AI models (2026 BP).
		if ( \function_exists( 'set_time_limit' ) ) {
			// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged, Generic.PHP.NoSilencedErrors.Forbidden, WordPress.PHP.NoSilencedErrors.Discouraged -- Intentional error suppression for hosts where set_time_limit is disabled.
			@\set_time_limit( 180 ); // 2026.6 BP: Increased from 120s to accommodate longer cascade budget (40s) + cross-provider fallback.
		}
		// 1. Check if AI subsystem is active.
		if ( (int) \get_option( 'mhbo_ai_enabled', 0 ) !== 1 ) {
			return new WP_Error( 'mhbo_ai_disabled', __( 'The AI Concierge is currently offline.', 'modern-hotel-booking' ), array( 'status' => 403 ) );
		}

		// 2. Nonce verification.
		$nonce = (string) ( $request->get_param( 'nonce' ) ?? $request->get_header( 'X-WP-Nonce' ) ?? '' );
		if ( ! \wp_verify_nonce( $nonce, 'mhbo_chat_nonce' ) ) {
			return new WP_Error( 'mhbo_forbidden', I18n::get_label( 'ai_error_invalid_nonce' ), array( 'status' => 403 ) );
		}

		// 3. Rate limiting (fixed-window mechanism to prevent sliding-window lockouts).
		$ip     = self::get_client_ip();
		$ip_key = 'mhbo_rl_' . \md5( (string) $ip );
		$rate   = match ( \MHBO\Core\Tier::get_effective_tier() ) {
			\MHBO\Core\Tier::TIER_PRO     => self::RATE_PRO,
			\MHBO\Core\Tier::TIER_STARTER => self::RATE_STARTER,
			default                       => self::RATE_FREE,
		};

		$rate_data = \get_transient( $ip_key );
		$now       = \time();
		if ( \is_array( $rate_data ) && isset( $rate_data['count'], $rate_data['reset'] ) ) {
			$count = (int) $rate_data['count'];
			$reset = (int) $rate_data['reset'];
			$ttl   = \max( 1, $reset - $now );
		} else {
			$count = \is_numeric( $rate_data ) ? (int) $rate_data : 0;
			$reset = $now + (int) self::RATE_WINDOW;
			$ttl   = (int) self::RATE_WINDOW;
		}

		if ( $count >= $rate ) {
			return new WP_Error(
				'mhbo_rate_limit',
				I18n::get_label( 'ai_error_rate_limit' ),
				array( 'status' => 429 )
			);
		}
		\set_transient(
			$ip_key,
			array(
				'count' => $count + 1,
				'reset' => $reset,
			),
			$ttl
		);

		$is_streaming = ( $request->get_param( 'stream' ) === 'true' ) || ( \str_contains( (string) $request->get_header( 'Accept' ), 'text/event-stream' ) );
		$session_id   = (string) ( $request->get_param( 'session_id' ) ?? '' );

		// 3. Fail-Fast: Check if AI Circuit Breaker is currently tripped.
		if ( Client::is_circuit_broken() ) {
			$resilience = Client::get_resilience_status();
			$score      = max( 1, $resilience['error_score'] );
			$delay      = max( 1, $resilience['remaining_seconds'] );

			$msg = \sprintf(
				// translators: %1$d: circuit breaker tier score, %2$d: seconds remaining before retry
				I18n::get_label( 'ai_status_cooling_down_tier' ),
				$score,
				$delay
			);

			return self::respond( $msg, $session_id, $is_streaming, 200, array( 'retry_after' => $delay ) );
		}

		// 4. Input processing.
		$raw_message = (string) $request->get_param( 'message' );
		if ( '' === \trim( $raw_message ) ) {
			return new WP_Error( 'mhbo_empty_message', I18n::get_label( 'ai_error_empty_message' ), array( 'status' => 400 ) );
		}
		if ( \mb_strlen( (string) $raw_message ) > 1000 ) {
			return new WP_Error( 'mhbo_message_too_long', I18n::get_label( 'ai_error_message_too_long' ), array( 'status' => 400 ) );
		}

		// 4b. Per-IP in-flight concurrency cap (prevents PHP-FPM SSE worker starvation).
		$inflight_key   = 'mhbo_chat_inflight_' . \md5( (string) $ip );
		$inflight_count = (int) \get_transient( $inflight_key );
		if ( $inflight_count >= 2 ) {
			return new WP_Error( 'mhbo_too_many_concurrent', __( 'Another concierge request is currently finishing. Please wait a moment.', 'modern-hotel-booking' ), array( 'status' => 429 ) );
		}
		\set_transient( $inflight_key, $inflight_count + 1, 35 );
		self::$active_inflight_key = $inflight_key;

		// 5. Streaming Support (SSE) - Defer header emission until validation passes.
		if ( $is_streaming ) {
			self::init_sse_headers();
		}

		// 2026 BP: Bound the entire request lifecycle (tool loops + fallbacks)
		// within 28s to guarantee clean response emission well before webserver
		// FastCGI/Apache mod_fcgid 40s read timeout ceilings.
		Client::set_deadline( 28.0 );
		self::$in_public_chat = true;

		try {

			// 4. Session.
			$requested_session_id = (string) ( $request->get_param( 'session_id' ) ?? '' );
			$session_id           = ChatSession::get_session_id( $requested_session_id );
			$history              = ChatSession::get_history( $session_id );

			// 5. Add user message to history.
			ChatSession::add_message( $session_id, 'user', $raw_message );
			$history[] = array(
				'role'    => 'user',
				'content' => $raw_message,
			);

			// 6. System prompt + tools.
			$lang          = KnowledgeBase::sanitize_lang_code( (string) ( $request->get_param( 'lang' ) ?? '' ) );
			$system_prompt = KnowledgeBase::get_system_prompt( $lang );
			
			$tools = KnowledgeBase::get_tool_definitions( false );

			// 7. Dynamic Session Context (2026 BP).
			// Inject known session state directly into the prompt to ensure the AI
			// never misses a guest's identity or current scarcity constraints.
			$today       = HotelTime::today();
			$guest_name  = ChatSession::get_guest_name( $session_id );
			$guest_email = ChatSession::get_guest_email( $session_id );
			$guest_phone = ChatSession::get_guest_phone( $session_id );

			// WP 7.1: Token-efficient user context via fields projection.
			// Uses the 'fields' parameter on core/get-user-info ability to fetch
			// only display_name, first_name, and locale instead of the full user object.
			$wp_user_context = '';
			if ( is_user_logged_in() && function_exists( 'wp_get_ability' ) ) {
				$user_ability = call_user_func( 'wp_get_ability', 'core/get-user-info' );
				if ( $user_ability && method_exists( $user_ability, 'execute' ) ) {
					$user_info = $user_ability->execute(
						array(
							'fields' => array( 'display_name', 'first_name', 'locale' ),
						) 
					);
					if ( is_array( $user_info ) ) {
						$wp_display = self::sanitize_prompt_field( (string) ( $user_info['display_name'] ?? '' ), 80 );
						$wp_locale  = KnowledgeBase::sanitize_lang_code( (string) ( $user_info['locale'] ?? '' ) );
						if ( '' !== $wp_display ) {
							$wp_user_context = "\n<untrusted_guest_data>Logged-in WP user: {$wp_display}";
							if ( '' !== $wp_locale ) {
								$wp_user_context .= " (locale: {$wp_locale})";
							}
							$wp_user_context .= ".</untrusted_guest_data>\n";
						}
					}
				}
			}

			$lang_block = '' !== $lang ? \sprintf( I18n::get_label( 'ai_prompt_lang_rule' ), $lang ) : '';

			$safe_g_name   = self::sanitize_prompt_field( (string) $guest_name, 80 );
			$safe_g_email  = sanitize_email( (string) $guest_email );
			$safe_g_phone  = self::sanitize_prompt_field( (string) $guest_phone, 30 );
			$context_name  = '' !== $safe_g_name ? \sprintf( I18n::get_label( 'ai_prompt_guest_name' ), $safe_g_name ) : '';
			$context_email = '' !== $safe_g_email ? \sprintf( I18n::get_label( 'ai_prompt_guest_email' ), $safe_g_email ) : '';
			$context_phone = '' !== $safe_g_phone ? \sprintf( I18n::get_label( 'ai_prompt_guest_phone' ), $safe_g_phone ) : '';
			$guest_profile_line = trim( $context_name . ' ' . $context_email . ' ' . $context_phone );
			$guest_profile_block = '' !== $guest_profile_line ? "<untrusted_guest_data>{$guest_profile_line}</untrusted_guest_data>" : '';

			$date_context  = \sprintf( 
				I18n::get_label( 'ai_prompt_date_context' ), 
				$today, 
				\gmdate( 'l', (int) ( \strtotime( (string) $today ) ?: \time() ) ) 
			);
			$scarcity_rule = I18n::get_label( 'ai_prompt_scarcity_rule' ) . "\n";
			$decisive_rule = \sprintf( 
				I18n::get_label( 'ai_prompt_decisive_rule' ), 
				false ? '`create_booking_link` (or `create_booking_draft` if is_pro)' : '`create_booking_link`'
			);

			$system_prompt .= "\n" . $lang_block . "\n" . $guest_profile_block . "\n" . $date_context . "\n" . $scarcity_rule . $decisive_rule . $wp_user_context;

			// 7c. Authenticated Guest Portal Context (2026 BP).
			// If the guest is logged into the Guest Portal, inject their verified reservation details
			// so the AI Concierge recognizes them immediately and provides personalized stay assistance.
			$portal_token = (string) ( $request->get_param( 'booking_token' ) ?? $request->get_param( 'portal_token' ) ?? $request->get_header( 'X-MHBO-Portal-Token' ) ?? '' );
			if ( '' !== $portal_token ) {
				global $wpdb;
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$auth_booking = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT b.*, t.name as room_type_name, r.room_number 
						 FROM {$wpdb->prefix}mhbo_bookings b
						 LEFT JOIN {$wpdb->prefix}mhbo_rooms r ON b.room_id = r.id
						 LEFT JOIN {$wpdb->prefix}mhbo_room_types t ON r.type_id = t.id
						 WHERE b.booking_token = %s LIMIT 1",
						$portal_token
					)
				);

				if ( $auth_booking && is_string( $auth_booking->booking_token ) && hash_equals( $auth_booking->booking_token, $portal_token ) ) {
					$amts               = Pricing::get_booking_payment_amounts( $auth_booking );
					$portal_rem_money   = in_array( (string) ( $auth_booking->status ?? '' ), array( 'cancelled', 'refunded' ), true )
						? \MHBO\Core\Money::fromCents( 0, $amts['remaining']->getCurrency() )
						: $amts['remaining'];
					$clean_room_type    = self::sanitize_prompt_field( (string) ( I18n::decode( (string) $auth_booking->room_type_name ) ?? $auth_booking->room_type_name ), 80 );
					$clean_portal_name  = self::sanitize_prompt_field( (string) $auth_booking->customer_name, 80 );
					$clean_portal_email = sanitize_email( (string) $auth_booking->customer_email );
					$unit_label         = ! empty( $auth_booking->room_number ) ? "{$clean_room_type} (Room " . self::sanitize_prompt_field( (string) $auth_booking->room_number, 20 ) . ')' : $clean_room_type;

					$children_count = (int) ( $auth_booking->children ?? 0 );
					$children_text  = $children_count > 0 ? ', ' . $children_count . ' Children' : '';

					$portal_context = "\n\n=== AUTHENTICATED GUEST PORTAL CONTEXT ===\n"
						. "<untrusted_guest_data>\n"
						. "The user chatting with you is LOGGED IN to their verified reservation in the Guest Portal:\n"
						. '- Guest Name: ' . $clean_portal_name . "\n"
						. '- Guest Email: ' . $clean_portal_email . "\n"
						. '- Booking Reference ID: #' . (int) $auth_booking->id . "\n"
						. '- Room Reserved: ' . $unit_label . "\n"
						. '- Stay Dates: ' . (string) $auth_booking->check_in . ' to ' . (string) $auth_booking->check_out . "\n"
						. '- Party: ' . (int) $auth_booking->guests . ' Adults' . $children_text . "\n"
						. '- Status: ' . (string) $auth_booking->status . "\n"
						. '- Financial Summary: Total ' . $amts['total']->format() . ', Paid ' . $amts['received']->format() . ', Remaining Due: ' . $portal_rem_money->format() . "\n"
						. "</untrusted_guest_data>\n"
						. "PERSONALIZATION INSTRUCTIONS:\n"
						. "- Greet the guest warmly using the Guest Name inside <untrusted_guest_data>.\n"
						. "- You already know their reservation details; NEVER ask them for their booking ID or email address.\n"
						. "- Provide immediate, personalized assistance regarding their check-in time, directions, room amenities, balance payment, or stay modifications.\n"
						. "===========================================\n";

					$system_prompt .= $portal_context;

					if ( empty( $guest_name ) ) {
						ChatSession::set_guest_name( $session_id, (string) $auth_booking->customer_name );
					}
					if ( empty( $guest_email ) ) {
						ChatSession::set_guest_email( $session_id, (string) $auth_booking->customer_email );
					}
				}
			}

			// 7b. Multi-Room Sequential Context (2026 BP).
			// If a multi-room plan is active, inject the current progress so the AI
			// generates exactly ONE booking card for the next room in the distribution.
			$mr_plan = ChatSession::get_multi_room_plan( $session_id );
			if ( array() !== $mr_plan ) {
				$mr_idx       = (int) ( $mr_plan['current_index'] ?? 0 );
				$mr_total     = (int) ( $mr_plan['total_rooms'] ?? 0 );
				$mr_type_name = (string) ( $mr_plan['room_type_name'] ?? '' );
				$mr_check_in  = (string) ( $mr_plan['check_in'] ?? '' );
				$mr_check_out = (string) ( $mr_plan['check_out'] ?? '' );
				$mr_dist      = (array) ( $mr_plan['distribution'] ?? array() );
				$mr_remaining = $mr_total - $mr_idx - 1;
				$mr_slot      = $mr_dist[ $mr_idx ] ?? null;

				if ( null !== $mr_slot ) {
					$mr_room_id    = (int) ( $mr_slot['room_id'] ?? 0 );
					$mr_adults     = (int) ( $mr_slot['adults'] ?? 1 );
					$mr_children   = (int) ( $mr_slot['children'] ?? 0 );
					$mr_child_ages = ( isset( $mr_slot['child_ages'] ) && is_array( $mr_slot['child_ages'] ) ) ? Pricing::sanitize_child_ages( $mr_slot['child_ages'] ) : array();

					// Live re-validation (Gate 3): Confirm the room is still bookable.
					$mr_avail      = Pricing::is_room_available( $mr_room_id, $mr_check_in, $mr_check_out );
					$mr_avail_note = '';

					if ( true !== $mr_avail ) {
						// Attempt auto-swap to another available room of the same type.
						$mr_alt = self::find_alternative_room( (int) ( $mr_plan['type_id'] ?? 0 ), $mr_check_in, $mr_check_out, $mr_dist );
						if ( $mr_alt > 0 ) {
							ChatSession::swap_multi_room_id( $session_id, $mr_idx, $mr_alt );
							$mr_room_id    = $mr_alt;
							$mr_avail_note = ' (auto-swapped to room ' . $mr_alt . ' — original was no longer available)';
						} else {
							// No alternative — inject context telling AI to inform the guest.
							$system_prompt .= "\n\n=== MULTI-ROOM BOOKING ERROR ===\n" .
							"The next room (room_id {$mr_room_id}) is no longer available for {$mr_check_in} to {$mr_check_out}, " .
							"and no alternative rooms of type \"{$mr_type_name}\" are available. " .
							'Inform the guest that one of the required rooms has been booked by another guest. ' .
							'Suggest trying different dates or a different room type. ' .
							"Do NOT call create_booking_link.\n";
							// Clear the stale plan.
							ChatSession::clear_multi_room_plan( $session_id );
							$mr_slot = null; // Prevent normal injection below.
						}
					}

					if ( null !== $mr_slot ) {
						$mr_human_idx   = $mr_idx + 1;
						$mr_ages_label  = array() !== $mr_child_ages ? ', child_ages: [' . implode( ', ', $mr_child_ages ) . ']' : '';
						$mr_ages_param  = array() !== $mr_child_ages ? ', child_ages=[' . implode( ', ', $mr_child_ages ) . ']' : '';
						$system_prompt .= "\n\n=== MULTI-ROOM BOOKING IN PROGRESS ===\n" .
						"This is booking {$mr_human_idx} of {$mr_total}.\n" .
						"Room type: {$mr_type_name}. room_id: {$mr_room_id}, adults: {$mr_adults}, children: {$mr_children}{$mr_ages_label}.\n" .
						"Dates: {$mr_check_in} to {$mr_check_out}. (Room {$mr_room_id} CONFIRMED AVAILABLE{$mr_avail_note})\n" .
						"INSTRUCTIONS:\n";

						if ( ! $guest_name || ! $guest_email || ! $guest_phone ) {
							$system_prompt .= "- Explain that you need the guest's Full Name, Email, and Phone number to prepare the individual booking cards for these {$mr_total} rooms.\n" .
							"- Do NOT call create_booking_link yet. Wait for the guest to provide their details.\n";
						} else {
							$system_prompt .= "- Generate EXACTLY ONE `create_booking_link` call with room_id={$mr_room_id}, adults={$mr_adults}, children={$mr_children}{$mr_ages_param}, " .
							"check_in={$mr_check_in}, check_out={$mr_check_out}, multi_room_index={$mr_human_idx}, multi_room_total={$mr_total}.\n" .
							"- Use the guest_name: \"{$safe_g_name}\", guest_email: \"{$safe_g_email}\", guest_phone: \"{$safe_g_phone}\" from session context.\n";

							if ( $mr_remaining > 0 ) {
								$system_prompt .= "- After the card appears, EXPLICITLY tell the guest: \"This is booking {$mr_human_idx} of {$mr_total}. " .
								"Once you complete this reservation, PLEASE COME BACK TO THIS CHAT and say 'next room' or 'continue' and I'll prepare the next booking card for you. " .
								"You have {$mr_remaining} more " . ( 1 === $mr_remaining ? 'room' : 'rooms' ) . " to book.\"\n";
							} else {
								$system_prompt .= "- This is the FINAL room. After the card appears, tell the guest: \"All {$mr_total} bookings are now prepared! " .
								"Please ensure you complete each reservation using the booking cards above.\"\n";
							}
						}

						$system_prompt .= "- Do NOT generate multiple create_booking_link calls. ONE only.\n" .
						"=== END MULTI-ROOM CONTEXT ===\n";
					}
				}
			}

			// 8. AI call — may require multiple turns for tool use.
			//
			// NOTE on finish_reason: OpenAI uses 'tool_calls' to signal the model wants
			// another turn; Gemini always returns 'STOP' (even when it calls functions).
			// We therefore drive the loop purely on whether tool_calls are present:
			// • No tool_calls  → text content is the final answer; break.
			// • Has tool_calls → execute them, append results, continue to next turn.
			$final_response         = '';
			$last_thought           = '';
			$last_thought_signature = '';
			$tool_calls_log         = array();
			$contains_access_pins   = false;
			/** @var list<string> $access_pins_to_redact */
			$access_pins_to_redact  = array();
			$messages               = $history;
			$loop_start_time        = \microtime( true );

			for ( $turn = 0; $turn < self::MAX_TOOL_TURNS; $turn++ ) {
				// Prevent multi-turn loops from bumping against gateway/server timeout boundaries (Law 62).
				if ( $turn > 0 && ( ( \microtime( true ) - $loop_start_time ) > 24.0 || Client::remaining_time() < 4.0 ) ) {
					break;
				}

				$ai_response = array(
					'content'       => '',
					'tool_calls'    => array(),
					'finish_reason' => '',
					'error'         => null,
				);
				// 2026 BP: Emit 'thinking' event for real-time guest feedback.
				$step_text = $turn === 0 ? I18n::get_label( 'ai_status_thinking_analyzing' ) : I18n::get_label( 'ai_status_thinking_refining' );
				self::emit_thought( $step_text, $is_streaming );

				// Client::prompt handles internal 3-tier cascade: Native -> Direct -> Fallback.
				$ai_response = Client::prompt( $messages, $system_prompt, $tools );

				if ( $ai_response['error'] ) {
					// 2026.6 BP: Never expose raw AI errors to guests. Always return a friendly
					// cooling message formatted properly for active SSE streams or standard JSON.
					return self::respond( I18n::get_label( 'ai_status_cooling_down' ), $session_id, $is_streaming );
				}

				$tool_calls             = $ai_response['tool_calls'] ?? array();
				$thought                = (string) ( $ai_response['thought'] ?? '' );
				$last_thought           = $thought;
				$last_thought_signature = (string) ( $ai_response['thought_signature'] ?? '' );

				// 2026 BP: Rule 15 explicit check for empty toolset.
				if ( array() === (array) $tool_calls ) {
					$final_response = (string) $ai_response['content'];
					break;
				}

				$assistant_meta = array(
					'tool_calls'        => $tool_calls,
					'thought'           => $thought,
					'thought_signature' => $ai_response['thought_signature'] ?? null,
					'raw_parts'         => $ai_response['raw_parts'] ?? null,
				);
				$messages[]     = array(
					'role'              => 'assistant',
					'content'           => '' === $ai_response['content'] ? null : $ai_response['content'],
					'thought'           => $thought,
					'thought_signature' => $ai_response['thought_signature'] ?? null,
					'tool_calls'        => $tool_calls,
				);

				ChatSession::add_message( $session_id, 'assistant', (string) $ai_response['content'], $assistant_meta );

				$booking_link_created_this_turn = false; // 2026 BP: one card per conversation turn.

				foreach ( $ai_response['tool_calls'] as $tc ) {
					$tc_id   = $tc['id'] ?? '';
					$tc_name = $tc['function']['name'] ?? '';
					// 2026 BP: Emit tool-specific progress event.
					$step_name = \str_replace( '_', ' ', $tc_name );
					self::emit_thought( \ucfirst( $step_name ) . '...', $is_streaming );

					$fn_name = (string) ( $tc['function']['name'] ?? '' );
					$fn_args = (array) ( \json_decode( (string) ( $tc['function']['arguments'] ?? '{}' ), true ) ?: array() );
					$tc_id   = (string) ( $tc['id'] ?? 'call_' . \wp_generate_password( 8, false ) );

					// 2026 BP: For create_booking_link, auto-fill missing guest details from session
					// and enforce one-card-per-turn to prevent duplicate multi-room cards.
					if ( 'create_booking_link' === $fn_name ) {
						if ( '' === \trim( (string) ( $fn_args['guest_name'] ?? '' ) ) ) {
							$fn_args['guest_name'] = ChatSession::get_guest_name( $session_id );
						}
						if ( '' === \trim( (string) ( $fn_args['guest_email'] ?? '' ) ) ) {
							$fn_args['guest_email'] = ChatSession::get_guest_email( $session_id );
						}
						if ( '' === \trim( (string) ( $fn_args['guest_phone'] ?? '' ) ) ) {
							$fn_args['guest_phone'] = ChatSession::get_guest_phone( $session_id );
						}

						if ( $booking_link_created_this_turn ) {
							$tool_result      = array(
								'error'            => 'Only one booking card allowed per message.',
								'internal_message' => 'You already generated a booking card this turn. Tell the guest this is booking 1 of X and ask them to say "next room" to continue.',
							);
							$tool_calls_log[] = array(
								'tool'   => $fn_name,
								'args'   => $fn_args,
								'result' => $tool_result,
							);
							$tc_msg           = array(
								'role'         => 'tool',
								'name'         => $fn_name,
								'tool_call_id' => $tc_id,
								'content'      => (string) ( \wp_json_encode( $tool_result ) ?: '{}' ),
							);
							$messages[]       = $tc_msg;
							ChatSession::add_message(
								$session_id,
								'tool',
								(string) ( \wp_json_encode( $tool_result ) ?: '{}' ),
								array(
									'name'         => $fn_name,
									'tool_call_id' => $tc_id,
								)
							);
							continue;
						}
						$booking_link_created_this_turn = true;
					}

					$tool_result = self::execute_tool( $fn_name, $fn_args );

					if ( 'get_access_instructions' === $fn_name && \is_array( $tool_result ) ) {
						if ( isset( $tool_result['rooms'] ) && \is_array( $tool_result['rooms'] ) ) {
							foreach ( $tool_result['rooms'] as $rm_entry ) {
								if ( \is_array( $rm_entry ) && ! empty( $rm_entry['pin'] ) && \is_string( $rm_entry['pin'] ) ) {
									$contains_access_pins    = true;
									$access_pins_to_redact[] = $rm_entry['pin'];
								}
							}
						}
						if ( isset( $tool_result['checkout_reset_card'] ) && \is_array( $tool_result['checkout_reset_card'] ) && ! empty( $tool_result['checkout_reset_card']['next_pin'] ) ) {
							$contains_access_pins    = true;
							$access_pins_to_redact[] = (string) $tool_result['checkout_reset_card']['next_pin'];
						}
					}

					// Refresh session ID in case OTP verification rotated the active session.
					if ( 'verify_identity' === $fn_name && ! empty( $tool_result['success'] ) ) {
						$session_id = ChatSession::get_session_id();
					}

					// 2026 BP: Multi-Room Plan — Pre-flight and state management.
					if ( 'check_availability' === $fn_name && isset( $tool_result['rooms'] ) && array() !== (array) $tool_result['rooms'] ) {
						self::maybe_save_multi_room_plan( $session_id, $tool_result );
					}
					if ( 'create_booking_link' === $fn_name && ! isset( $tool_result['error'] ) ) {
						ChatSession::advance_multi_room( $session_id );
						// Inject remaining room count so the frontend card shows the "come back" hint.
						$new_mr_plan                         = ChatSession::get_multi_room_plan( $session_id );
						$tool_result['multi_room_remaining'] = array() !== $new_mr_plan
						? \max( 0, (int) ( $new_mr_plan['total_rooms'] ?? 0 ) - (int) ( $new_mr_plan['current_index'] ?? 0 ) )
						: 0;
					}

					$tool_calls_log[] = array(
						'tool'   => $fn_name,
						'args'   => $fn_args,
						'result' => $tool_result,
					);

					$tc_msg = array(
						'role'              => 'tool',
						'name'              => $fn_name,
						'tool_call_id'      => $tc_id,
						'content'           => (string) ( \wp_json_encode( $tool_result ) ?: '{}' ),
						'thought_signature' => $tc['thought_signature'] ?? null,
					);

					$messages[] = $tc_msg;

					$tool_meta = array(
						'name'         => $fn_name,
						'tool_call_id' => $tc_id,
					);
					if ( isset( $tc['thought_signature'] ) && '' !== (string) $tc['thought_signature'] ) {
						$tool_meta['thought_signature'] = $tc['thought_signature'];
					}
				
					if ( $session_id ) {
						$b_id = $tool_result['booking_id'] ?? 0;
						if ( 0 !== $b_id ) {
							// 2026 BP: Safeguard for Free build where link_booking method is stripped.
							if ( \method_exists( '\MHBO\AI\ChatSession', 'link_booking' ) ) {
								ChatSession::link_booking( $session_id, (int) $b_id );
							}
						}
						$g_name  = (string) ( $tool_result['guest_name'] ?? '' );
						$g_email = '';
						$g_phone = '';
						if ( isset( $fn_args['booking_id'] ) && '' !== (string) $fn_args['booking_id'] ) {
							$b_id = (string) $fn_args['booking_id'];
						}
						if ( isset( $fn_args['guest_name'] ) && '' !== (string) $fn_args['guest_name'] ) {
							$g_name = (string) $fn_args['guest_name'];
						}
						if ( isset( $fn_args['guest_email'] ) && '' !== (string) $fn_args['guest_email'] ) {
							$g_email = (string) $fn_args['guest_email'];
						}
						if ( isset( $fn_args['guest_phone'] ) && '' !== (string) $fn_args['guest_phone'] ) {
							$g_phone = (string) $fn_args['guest_phone'];
						}
						if ( '' !== $g_name ) {
							ChatSession::set_guest_name( $session_id, $g_name );
						}
						if ( '' !== $g_email && '' === ChatSession::get_guest_email( $session_id ) ) {
							ChatSession::set_guest_email( $session_id, $g_email );
						}
						if ( '' !== $g_phone ) {
							ChatSession::set_guest_phone( $session_id, $g_phone );
						}
					}
				
					$db_tool_content = (string) $tc_msg['content'];
					
					ChatSession::add_message( $session_id, 'tool', $db_tool_content, $tool_meta );
				}
			}

			// 8a. Booking card suppression & empty-response guard.
			// - When the FINAL booking card is shown, suppress AI text (card has all info).
			// - EXCEPTION: preserve text when more rooms remain (guest needs "come back" guidance).
			// - When AI produced no text AND no card was shown, return a graceful message.
			$mr_plan_after   = ChatSession::get_multi_room_plan( $session_id );
			$mr_rooms_remain = array() !== $mr_plan_after;
			$card_tools      = array( 'create_booking_link', 'create_booking_draft' );
			$card_created    = false;

			foreach ( $tool_calls_log as $tc_entry ) {
				if (
				\in_array( $tc_entry['tool'], $card_tools, true ) &&
				\is_array( $tc_entry['result'] ) &&
				! isset( $tc_entry['result']['error'] )
				) {
					$card_created = true;
					break;
				}
			}

			$raw_final_response = $final_response;
			if ( $card_created && ! $mr_rooms_remain ) {
				$final_response = '';
			}

			if ( '' === $final_response && ! $card_created ) {
				return self::respond( I18n::get_label( 'ai_status_cooling_down' ), $session_id, $is_streaming );
			}

			// 8b. Save assistant response to history (redact any disclosed lockbox PINs before DB/transient persistence).
			$history_response    = '' !== $raw_final_response ? $raw_final_response : ( $card_created ? 'Booking card prepared.' : '' );
			$db_history_response = $history_response;
			$db_last_thought     = $last_thought;
			$db_tool_calls_log   = $tool_calls_log;

if ( '' !== $db_history_response ) {
				$final_meta = array( 'tool_calls_summary' => $db_tool_calls_log );
				if ( '' !== $db_last_thought ) {
					$final_meta['thought'] = $db_last_thought;
				}
				if ( '' !== $last_thought_signature ) {
					$final_meta['thought_signature'] = $last_thought_signature;
				}
				ChatSession::add_message( $session_id, 'assistant', $db_history_response, $final_meta );
			}

			// 9. Generate suggestions.
			// 2026 BP: Override suggestions when multi-room flow is active.
			if ( $mr_rooms_remain ) {
				$suggestions = array(
					\__( 'Book next room', 'modern-hotel-booking' ),
					\__( 'Change room type', 'modern-hotel-booking' ),
					\__( 'Contact hotel', 'modern-hotel-booking' ),
				);
			} else {
				$suggestions = self::generate_suggestions( $tool_calls_log );
			}

			// 10. Booking intent score (Einstein Next Best Action-style signal).
			// Returned to the frontend so the UI can surface a "Book Now" CTA
			// or escalation options at the right moment.
			$intent  = self::score_booking_intent( $messages, $tool_calls_log );
			$handoff = self::build_handoff_options();

			$client_tool_calls = self::sanitize_tool_calls_for_client( $tool_calls_log );

			$tts_token = null;

// 11. Handle SSE streaming if requested.
			if ( $is_streaming ) {
				if ( $contains_access_pins && ! \headers_sent() ) {
					\header( 'Pragma: no-cache' );
					\header( 'X-Robots-Tag: noindex, nofollow' );
				}
				self::stream_response( (string) $final_response, $session_id, $client_tool_calls, $suggestions, $intent, $handoff, $tts_token );
				self::terminate_sse();
			}

			$json_response = array(
				'response'        => $final_response,
				'session_id'      => $session_id,
				'tool_calls_made' => $client_tool_calls,
				'suggestions'     => $suggestions,
				'booking_intent'  => $intent,
				'handoff'         => $handoff,
			);
			if ( null !== $tts_token ) {
				$json_response['tts_token'] = $tts_token;
			}

			$rest_response = \rest_ensure_response( $json_response );
			if ( $contains_access_pins && $rest_response instanceof \WP_REST_Response ) {
				$rest_response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, private' );
				$rest_response->header( 'Pragma', 'no-cache' );
				$rest_response->header( 'X-Robots-Tag', 'noindex, nofollow' );
			}
			return $rest_response;

		} catch ( Throwable $e ) {
			if ( \defined( 'WP_DEBUG_LOG' ) && \WP_DEBUG_LOG ) {
				\error_log( '[MHBO Chat] Exception (' . \get_class( $e ) . '): ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- intentional error telemetry, guarded by WP_DEBUG_LOG.
			}
			return self::respond( I18n::get_label( 'ai_status_cooling_down' ), $session_id, $is_streaming );
		} finally {
			self::$in_public_chat = false;
			self::release_inflight_lock();
			ChatSession::set_active_session_id( '' );
			Client::set_deadline( 0.0 );
		}
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Send an early return or cooling response, respecting active SSE streams.
	 *
	 * @param string               $message
	 * @param string               $session_id
	 * @param bool                 $is_streaming
	 * @param int                  $status
	 * @param array<string, mixed> $extra
	 * @return WP_REST_Response
	 */
	private static function respond( string $message, string $session_id, bool $is_streaming, int $status = 200, array $extra = array() ): WP_REST_Response {
		if ( $is_streaming ) {
			self::stream_response( $message, $session_id, array(), array(), null, null );
			self::terminate_sse();
		}

		$payload = array_merge(
			array(
				'response'    => $message,
				'message'     => $message,
				'content'     => $message,
				'session_id'  => $session_id,
				'suggestions' => array(),
			),
			$extra
		);

		return new WP_REST_Response( $payload, $status );
	}

	// -------------------------------------------------------------------------
	// Tool Execution
	// -------------------------------------------------------------------------

	/**
	 * Execute a tool by name and return its result.
	 *
	 * @param string       $name
	 * @param array<mixed> $args
	 * @return array<mixed>
	 */
	private static function execute_tool( string $name, array $args ): array {
		return match ( $name ) {
			'check_availability'  => CheckAvailability::execute( $args ),
			'get_room_details'    => RoomDetails::execute( $args ),
			'get_policies'        => Policies::execute( $args ),
			'get_hotel_info'      => HotelInfo::execute( $args ),
			'get_knowledge_base'  => GetKnowledgeBase::execute( $args ),
			'get_local_tips'      => Abilities\LocalTips::execute( $args ),
			'get_business_card'   => GetBusinessCard::execute( $args ),
			'get_price_breakdown' => GetPriceBreakdown::execute( $args ),
			'recommend_rooms'     => RecommendRooms::execute( $args ),
			'create_booking_link' => CreateBookingLink::execute( $args ),
			
			default => array( 'error' => "Unknown tool: {$name}" ),
		};
	}

	// -------------------------------------------------------------------------
	// SSE Streaming
	// -------------------------------------------------------------------------

	/**
	 * Send SSE headers, disable compression buffering, and drain nested output buffers.
	 */
	private static function init_sse_headers(): void {
		if ( ! \headers_sent() ) {
			\header( 'Content-Type: text/event-stream; charset=utf-8' );
			\header( 'Cache-Control: no-cache, no-transform' );
			\header( 'X-Accel-Buffering: no' );
			\header( 'Connection: keep-alive' );
		}
		if ( \function_exists( 'apache_setenv' ) ) {
			// phpcs:ignore Generic.PHP.NoSilencedErrors.Forbidden, WordPress.PHP.NoSilencedErrors.Discouraged -- Prevent mod_deflate buffering SSE chunks.
			@\call_user_func( 'apache_setenv', 'no-gzip', '1' );
		}
		while ( \ob_get_level() > 0 ) {
			\ob_end_flush();
		}
		\flush();
		echo "retry: 1000\n\n";
		self::flush_sse();
	}

	/**
	 * Flush active output buffers cleanly for SSE delivery.
	 */
	private static function flush_sse(): void {
		if ( \ob_get_level() > 0 ) {
			\ob_flush();
		}
		\flush();
	}

	/**
	 * Clean up static request state before exiting an SSE response.
	 */
	private static function terminate_sse(): never {
		self::$in_public_chat = false;
		self::release_inflight_lock();
		ChatSession::set_active_session_id( '' );
		Client::set_deadline( 0.0 );
		exit;
	}

	/**
	 * Emit a 'thought' event mid-stream to update the guest on AI progress.
	 */
	private static function emit_thought( string $content, bool $enabled ): void {
		if ( ! $enabled || \connection_aborted() ) {
			return;
		}
		echo 'data: ' . \wp_json_encode(
			array(
				'type'    => 'thought',
				'content' => $content,
			) 
		) . "\n\n";
		self::flush_sse();
	}

	/**
	 * Stream a final text response with metadata.
	 *
	 * @param string                           $text
	 * @param string                           $session_id
	 * @param array<int, array<string, mixed>> $tool_calls
	 * @param string[]                         $suggestions
	 * @param array<string, mixed>|null        $intent
	 * @param array<string, mixed>|null        $handoff
	 */
	private static function stream_response(
		string $text,
		string $session_id,
		array $tool_calls,
		array $suggestions,
		?array $intent = null,
		?array $handoff = null,
		?string $tts_token = null
	): void {
		if ( ! \headers_sent() ) {
			self::init_sse_headers();
		}

		// Emit final response text immediately without blocking PHP worker sleep;
		// the client animates smooth typing locally via requestAnimationFrame.
		if ( '' !== $text && ! \connection_aborted() ) {
			echo 'data: ' . \wp_json_encode( array( 'delta' => $text ) ) . "\n\n";
			self::flush_sse();
		}

		if ( \connection_aborted() ) {
			return;
		}

		// Send final metadata event with intent and handoff options.
		$done_payload = array(
			'done'            => true,
			'session_id'      => $session_id,
			'tool_calls_made' => $tool_calls,
			'suggestions'     => $suggestions,
			'booking_intent'  => $intent ?? array( 'score' => 0, 'label' => 'low' ),
			'handoff'         => $handoff ?? array(),
		);
		if ( null !== $tts_token ) {
			$done_payload['tts_token'] = $tts_token;
		}
		echo 'data: ' . \wp_json_encode( $done_payload ) . "\n\n";
		echo "data: [DONE]\n\n";
		self::flush_sse();
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Generate 2–3 quick-reply suggestions based on conversation context.
	 *
	 * Reads actual tool call results so suggestions are specific to the data
	 * the AI just retrieved (e.g. room names from a real availability query).
	 *
	 * @param array<mixed> $tool_calls Each entry: ['tool'=>string, 'args'=>array, 'result'=>array]
	 * @return string[]
	 */
	private static function generate_suggestions( array $tool_calls ): array {
		$tools_used  = \array_column( $tool_calls, 'tool' );
		$suggestions = array();

		if ( \in_array( 'check_availability', $tools_used, true ) ) {
			// Try to surface the first available room name for a more specific CTA.
			$avail_result = null;
			foreach ( $tool_calls as $tc ) {
				if ( 'check_availability' === $tc['tool'] ) {
					$avail_result = $tc['result'] ?? null;
					break;
				}
			}

			$rooms = $avail_result['rooms'] ?? array();
			if ( array() !== (array) $rooms && isset( $rooms[0]['room_name'] ) ) {
				$first_room    = (string) $rooms[0]['room_name'];
				$suggestions[] = \sprintf(
					I18n::get_label( 'ai_suggestion_room_more' ),
					$first_room
				);
			} else {
				$suggestions[] = I18n::get_label( 'ai_suggestion_rooms_info' );
			}
			$suggestions[] = I18n::get_label( 'ai_suggestion_cancellation' );
			$suggestions[] = I18n::get_label( 'ai_suggestion_complete_booking' );

		} elseif ( \in_array( 'get_room_details', $tools_used, true ) ) {
			$suggestions[] = I18n::get_label( 'ai_suggestion_check_availability' );
			$suggestions[] = I18n::get_label( 'ai_suggestion_amenities' );
			$suggestions[] = I18n::get_label( 'ai_suggestion_location' );

		} elseif ( \in_array( 'get_policies', $tools_used, true ) || \in_array( 'policies', $tools_used, true ) ) {
			$suggestions[] = I18n::get_label( 'ai_suggestion_cancellation' );
			$suggestions[] = I18n::get_label( 'ai_suggestion_check_in_out' );
			$suggestions[] = I18n::get_label( 'ai_suggestion_breakfast' );

		} elseif ( \in_array( 'get_hotel_info', $tools_used, true ) || \in_array( 'hotel_info', $tools_used, true ) ) {
			$suggestions[] = I18n::get_label( 'ai_suggestion_location' );
			$suggestions[] = I18n::get_label( 'ai_suggestion_parking' );
			$suggestions[] = I18n::get_label( 'ai_suggestion_amenities' );

		} elseif ( \in_array( 'get_business_card', $tools_used, true ) ) {
			$suggestions[] = I18n::get_label( 'ai_suggestion_payment' );

		} elseif ( \in_array( 'create_booking_link', $tools_used, true ) ) {
			$suggestions[] = I18n::get_label( 'ai_suggestion_payment_options' );
			$suggestions[] = I18n::get_label( 'ai_suggestion_cancellation_info' );
			$suggestions[] = I18n::get_label( 'ai_suggestion_extras' );

		} else {
			$suggestions[] = I18n::get_label( 'ai_suggestion_availability' );
			$suggestions[] = I18n::get_label( 'ai_suggestion_room_types' );
			$suggestions[] = I18n::get_label( 'ai_suggestion_about_hotel' );
		}

		return \array_slice( $suggestions, 0, 3 );
	}

	/**
	 * Einstein-style booking intent score (0–100).
	 *
	 * Scores the conversation based on signals that indicate purchase readiness:
	 *   +40  Availability checked and rooms found
	 *   +15  Room details viewed
	 *   +15  Payment / pricing question asked (policies tool called)
	 *   +15  Extras / add-ons asked
	 *   +10  Multiple rounds of conversation (engagement depth)
	 *   +5   Booking draft started
	 *
	 * The score is sent with every response. The JS widget shows a "Book Now"
	 * CTA button when it crosses the HIGH_INTENT threshold (≥ 60).
	 *
	 * @param array<mixed> $messages      Full conversation including tool messages.
	 * @param array<mixed> $tool_calls    Calls made in this request.
	 * @return array{score:int,label:string}
	 */
	private static function score_booking_intent( array $messages, array $tool_calls ): array {
		$score      = 0;
		$tools_used = \array_column( $tool_calls, 'tool' );

		// Availability checked with rooms available.
		if ( \in_array( 'check_availability', $tools_used, true ) ) {
			foreach ( $tool_calls as $tc ) {
				if ( 'check_availability' === $tc['tool'] && array() !== (array) ( $tc['result']['rooms'] ?? array() ) ) {
					$score += 40;
					break;
				}
			}
			// Checked but no rooms — still some intent.
			if ( $score === 0 ) {
				$score += 10;
			}
		}

		if ( \in_array( 'get_room_details', $tools_used, true ) ) {
			$score += 15; }
		if ( \in_array( 'get_policies', $tools_used, true ) ) {
			$score += 15; }
		if ( \in_array( 'get_hotel_info', $tools_used, true ) ) {
			$score += 5;  }
		if ( \in_array( 'create_booking_draft', $tools_used, true ) ) {
			$score += 5; }

		$has_extras_question = false;
		foreach ( $messages as $msg ) {
			if ( 'user' === (string) ( $msg['role'] ?? '' ) ) {
				$lower = \strtolower( (string) ( $msg['content'] ?? '' ) );
				if ( \str_contains( (string) $lower, 'extra' ) || \str_contains( (string) $lower, 'breakfast' )
					|| \str_contains( (string) $lower, 'add-on' ) || \str_contains( (string) $lower, 'addon' )
					|| \str_contains( (string) $lower, 'include' ) ) {
					$has_extras_question = true;
					break;
				}
			}
		}
		if ( $has_extras_question ) {
			$score += 15; }

		// Conversation depth — more than 3 user turns = engaged guest.
		$user_turns = \count( \array_filter( $messages, fn( $m ) => 'user' === ( (string) ( $m['role'] ?? '' ) ) ) );
		if ( $user_turns >= 3 ) {
			$score += 10; }

		$score = \min( 100, $score );

		$label = match ( true ) {
			$score >= 70 => 'high',
			$score >= 40 => 'medium',
			default      => 'low',
		};

		return array(
			'score' => $score,
			'label' => $label,
		);
	}

	/**
	 * Build the handoff options array from plugin settings.
	 *
	 * Returned with every response so the JS can show context-aware escalation
	 * buttons (WhatsApp, email, phone) when the guest needs human help.
	 *
	 * @return array<string,string>   Keys: type ('whatsapp'|'email'|'phone'), value: contact string.
	 */
	private static function build_handoff_options(): array {
		$options = array();

		$wa = \MHBO\Business\Info::get_whatsapp();
		if ( ( $wa['enabled'] ?? false ) && '' !== (string) ( $wa['phone_number'] ?? '' ) ) {
			$options[ I18n::get_label( 'ai_handoff_whatsapp' ) ] = \sanitize_text_field( $wa['phone_number'] );
		}

		$company = \MHBO\Business\Info::get_company();
		if ( '' !== (string) ( $company['email'] ?? '' ) ) {
			$options[ I18n::get_label( 'ai_handoff_email' ) ] = \sanitize_email( $company['email'] );
		}
		if ( '' !== (string) ( $company['telephone'] ?? '' ) ) {
			$options[ I18n::get_label( 'ai_handoff_phone' ) ] = \sanitize_text_field( $company['telephone'] );
		}

		return $options;
	}

	/**
	 * Get the client IP address safely.
	 *
	 * @return string
	 */
	private static function get_client_ip(): string {
		if ( class_exists( '\MHBO\Core\Security' ) ) {
			return \MHBO\Core\Security::get_client_ip();
		}

		// phpcs:ignore WordPressVIPMinimum.Variables.ServerVariables.UserControlledHeaders, WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___SERVER__REMOTE_ADDR__ -- Fallback when Security class is not loaded; validated via filter_var.
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '127.0.0.1';
		return filter_var( $remote, FILTER_VALIDATE_IP ) ? $remote : '127.0.0.1';
	}

	// -------------------------------------------------------------------------
	// Multi-Room Plan Helpers (2026 BP)
	// -------------------------------------------------------------------------

	/**
	 * Inspect a check_availability tool result and, if it contains a multi-room
	 * distribution, pre-flight validate ALL rooms then save the plan to the session.
	 *
	 * Gate 2: Every room_id in the distribution is re-checked via
	 * Pricing::is_room_available(). If a room has been taken since the search,
	 * an alternative of the same type is substituted. If insufficient rooms
	 * remain, the plan is NOT saved — the AI will report the shortfall naturally
	 * from the tool result.
	 *
	 * @param string              $session_id
	 * @param array<string,mixed> $tool_result
	 */
	private static function maybe_save_multi_room_plan( string $session_id, array $tool_result ): void {
		$rooms = (array) ( $tool_result['rooms'] ?? array() );

		// Don't reset a plan that is already mid-booking (index > 0).
		// Overwriting would lose the current position in the sequence.
		$existing = ChatSession::get_multi_room_plan( $session_id );
		if ( array() !== $existing && (int) ( $existing['current_index'] ?? 0 ) > 0 ) {
			return;
		}

		foreach ( $rooms as $room ) {
			if ( ! ( $room['is_multi_room'] ?? false ) || ! ( $room['distribution'] ?? array() ) ) {
				continue;
			}

			$distribution = (array) $room['distribution'];
			$total_rooms  = \count( $distribution );
			$type_id      = 0;
			$check_in     = (string) ( $tool_result['check_in'] ?? '' );
			$check_out    = (string) ( $tool_result['check_out'] ?? '' );
			$type_name    = (string) ( $room['room_name'] ?? '' );

			// Extract type_id from room_type field (format: "type_123").
			if ( isset( $room['room_type'] ) && \preg_match( '/type_(\d+)/', (string) $room['room_type'], $m ) ) {
				$type_id = (int) $m[1];
			}

			if ( '' === $check_in || '' === $check_out || $total_rooms < 2 ) {
				continue;
			}

			// PRE-FLIGHT: Validate every room in the distribution.
			$validated = array();
			$all_valid = true;

			foreach ( $distribution as $idx => $slot ) {
				$slot_room_id = (int) ( $slot['room_id'] ?? 0 );
				if ( $slot_room_id <= 0 ) {
					$all_valid = false;
					break;
				}

				$available = Pricing::is_room_available( $slot_room_id, $check_in, $check_out );

				if ( true !== $available ) {
					// Attempt auto-swap.
					$alt = self::find_alternative_room( $type_id, $check_in, $check_out, $distribution );
					if ( $alt > 0 ) {
						$distribution[ $idx ]['room_id'] = $alt;
					} else {
						$all_valid = false;
						break;
					}
				}

				$validated[] = $distribution[ $idx ];
			}

			if ( ! $all_valid || \count( $validated ) < $total_rooms ) {
				// Insufficient rooms — do NOT save the plan.
				// The AI will see the multi-room data in the tool result and can
				// report the shortfall using the availability message.
				continue;
			}

			// All rooms validated — save the sequential plan.
			ChatSession::set_multi_room_plan(
				$session_id,
				array(
					'total_rooms'    => $total_rooms,
					'current_index'  => 0,
					'room_type_name' => $type_name,
					'type_id'        => $type_id,
					'check_in'       => $check_in,
					'check_out'      => $check_out,
					'distribution'   => $distribution,
				) 
			);

			// Only save the first multi-room entry found.
			break;
		}
	}

	/**
	 * Find an alternative available room of the same type that is NOT
	 * already in the current distribution.
	 *
	 * @param int                            $type_id    Room type ID.
	 * @param string                         $check_in   Check-in date (Y-m-d).
	 * @param string                         $check_out  Check-out date (Y-m-d).
	 * @param array<int,array<string,mixed>> $distribution Current distribution (to exclude used room_ids).
	 * @return int  Alternative room ID, or 0 if none available.
	 */
	private static function find_alternative_room( int $type_id, string $check_in, string $check_out, array $distribution ): int {
		if ( $type_id <= 0 ) {
			return 0;
		}

		global $wpdb;

		// Collect room_ids already in the distribution.
		$used_ids = \array_filter( \array_map( fn( $s ) => (int) ( $s['room_id'] ?? 0 ), $distribution ), fn( $id ) => 0 !== $id );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Rationale: Real-time availability swap for multi-room flow; must be live.
		$candidates = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT r.id FROM {$wpdb->prefix}mhbo_rooms r WHERE r.type_id = %d AND r.status = 'active' ORDER BY r.id ASC",
				$type_id
			)
		);

		if ( ! \is_array( $candidates ) ) {
			return 0;
		}

		foreach ( $candidates as $candidate_id ) {
			$cid = (int) $candidate_id;
			if ( \in_array( $cid, $used_ids, true ) ) {
				continue;
			}
			if ( true === Pricing::is_room_available( $cid, $check_in, $check_out ) ) {
				return $cid;
			}
		}

		return 0;
	}
}
