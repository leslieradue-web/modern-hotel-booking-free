<?php declare(strict_types=1);

namespace MHBO\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Frontend Pay-on-Arrival Email Verification (OTP) Service.
 *
 * Prevents automated spam and calendar-blocking abuse on public frontend
 * unpaid ("Pay on Arrival") reservations across Free, Starter, and Pro tiers.
 * Strictly opt-in (disabled by default) and never applied to backend staff,
 * Tablet Mode, iCal/OTA imports, AI Concierge (which uses ChatSession OTP),
 * authenticated REST API integrations, or verified online payments.
 *
 * @package MHBO\Core
 */
class EmailVerificationService {

	public const OPTION_ENABLED             = 'mhbo_require_email_verification';
	public const OPTION_TTL_MINUTES         = 'mhbo_email_verification_ttl';
	public const OPTION_MAX_SENDS           = 'mhbo_email_verification_max_sends';
	public const OPTION_LIMIT_BOOKINGS      = 'mhbo_email_verification_limit_bookings';
	public const OPTION_MAX_BOOKINGS        = 'mhbo_email_verification_max_bookings';
	public const OPTION_BOOKING_WINDOW_HRS  = 'mhbo_email_verification_booking_window_hours';

	public const CHALLENGE_TRANSIENT_PREFIX = 'mhbo_ev_ch_';
	public const PROOF_TRANSIENT_PREFIX     = 'mhbo_ev_ok_';

	public const MAX_VERIFY_ATTEMPTS        = 5;
	public const RESEND_COOLDOWN_SECONDS    = 60;
	public const PROOF_TTL_SECONDS          = 900;
	public const PER_EMAIL_SEND_LIMIT       = 3;
	public const PER_IP_SEND_LIMIT          = 10;

	/**
	 * Whether frontend email verification is enabled by the site administrator.
	 */
	public static function is_enabled(): bool {
		return 1 === (int) get_option( self::OPTION_ENABLED, 0 );
	}

	/**
	 * Configured OTP validity window in minutes (clamped 5..30, default 10).
	 */
	public static function get_ttl_minutes(): int {
		return self::sanitize_ttl( get_option( self::OPTION_TTL_MINUTES, 10 ) );
	}

	/**
	 * Configured max OTP emails per browser per 15-minute window (clamped 2..15, default 5).
	 */
	public static function get_max_sends_per_browser(): int {
		return self::sanitize_max_sends( get_option( self::OPTION_MAX_SENDS, 5 ) );
	}

	/**
	 * Whether the optional pending-booking cap per browser/email is enabled (default false).
	 */
	public static function is_booking_limit_enabled(): bool {
		return 1 === (int) get_option( self::OPTION_LIMIT_BOOKINGS, 0 );
	}

	/**
	 * Configured max unpaid pending bookings per window (clamped 1..50, default 3).
	 */
	public static function get_max_pending_bookings(): int {
		return self::sanitize_max_bookings( get_option( self::OPTION_MAX_BOOKINGS, 3 ) );
	}

	/**
	 * Configured pending-booking cap window in hours (clamped 1..168, default 24).
	 */
	public static function get_booking_window_hours(): int {
		return self::sanitize_booking_window_hours( get_option( self::OPTION_BOOKING_WINDOW_HRS, 24 ) );
	}

	/**
	 * Sanitize OTP TTL option (5..30 minutes).
	 */
	public static function sanitize_ttl( mixed $value ): int {
		$val = absint( $value );
		if ( $val < 5 ) {
			return 5;
		}
		if ( $val > 30 ) {
			return 30;
		}
		return $val;
	}

	/**
	 * Sanitize max OTP sends per browser per 15 minutes (2..15).
	 */
	public static function sanitize_max_sends( mixed $value ): int {
		$val = absint( $value );
		if ( $val < 2 ) {
			return 2;
		}
		if ( $val > 15 ) {
			return 15;
		}
		return $val;
	}

	/**
	 * Sanitize max unpaid pending bookings per window (1..50).
	 */
	public static function sanitize_max_bookings( mixed $value ): int {
		$val = absint( $value );
		if ( $val < 1 ) {
			return 1;
		}
		if ( $val > 50 ) {
			return 50;
		}
		return $val;
	}

	/**
	 * Sanitize pending-booking cap window in hours (1..168).
	 */
	public static function sanitize_booking_window_hours( mixed $value ): int {
		$val = absint( $value );
		if ( $val < 1 ) {
			return 1;
		}
		if ( $val > 168 ) {
			return 168;
		}
		return $val;
	}

	/**
	 * Determine whether email verification proof is required for a booking submission.
	 *
	 * Applies strictly to unprivileged public frontend unpaid ('arrival') bookings.
	 * Staff/admin/tablet/iCal/AI/API-key/paid bookings always bypass this check.
	 *
	 * @param string $payment_method   Normalized payment method key.
	 * @param string $source           Booking source ('public', 'admin', 'tablet', 'ical', 'ai_concierge', etc.).
	 * @param bool   $is_privileged    Whether the caller is a privileged staff/sync source.
	 * @param int    $payment_received Whether payment has already been received (0 or 1).
	 * @param string $payment_status   Payment status ('pending', 'completed', 'deposit_paid', etc.).
	 * @param bool   $bypass           Internal server-only bypass (e.g. authenticated API key).
	 * @return bool
	 */
	public static function is_required_for_booking(
		string $payment_method,
		string $source,
		bool $is_privileged,
		int $payment_received,
		string $payment_status,
		bool $bypass = false
	): bool {
		if ( $bypass || ! self::is_enabled() || $is_privileged ) {
			return false;
		}

		if ( 'public' !== strtolower( $source ) ) {
			return false;
		}

		if ( 'arrival' !== strtolower( $payment_method ) ) {
			return false;
		}

		if ( $payment_received > 0 || 'pending' !== strtolower( $payment_status ) ) {
			return false;
		}

		/**
		 * Filter whether email OTP verification is required for a public Pay-on-Arrival booking.
		 *
		 * @param bool   $required       Whether verification is required.
		 * @param string $payment_method Payment method key.
		 * @param string $source         Booking source.
		 */
		return (bool) apply_filters( 'mhbo_email_verification_required', true, $payment_method, $source );
	}

	/**
	 * Get the browser session cookie name respecting GDPR prefix settings.
	 */
	public static function get_cookie_name(): string {
		return class_exists( Privacy::class ) ? Privacy::get_cookie_name( 'bv_sid' ) : 'mhbo_bv_sid';
	}

	/**
	 * Read and verify the signed browser verification cookie if present.
	 *
	 * @return string Verified 32-char hex browser ID, or empty string if absent/invalid.
	 */
	public static function read_browser_id_from_cookie(): string {
		$cookie_name = self::get_cookie_name();
		$raw         = isset( $_COOKIE[ $cookie_name ] ) ? sanitize_text_field( wp_unslash( (string) $_COOKIE[ $cookie_name ] ) ) : '';
		if ( '' === $raw || ! str_contains( $raw, '.' ) ) {
			return '';
		}

		$parts = explode( '.', $raw, 2 );
		if ( 2 !== count( $parts ) ) {
			return '';
		}

		$browser_id = $parts[0];
		$sig        = $parts[1];
		if ( 1 !== preg_match( '/^[a-f0-9]{32}$/', $browser_id ) || 1 !== preg_match( '/^[a-f0-9]{64}$/', $sig ) ) {
			return '';
		}

		$expected = hash_hmac( 'sha256', $browser_id, self::hmac_key() );
		return hash_equals( $expected, $sig ) ? $browser_id : '';
	}

	/**
	 * Return the active verified browser ID or issue a new signed HttpOnly cookie.
	 */
	public static function get_or_issue_browser_id(): string {
		$existing = self::read_browser_id_from_cookie();
		if ( '' !== $existing ) {
			return $existing;
		}

		$browser_id = bin2hex( random_bytes( 16 ) );
		$sig        = hash_hmac( 'sha256', $browser_id, self::hmac_key() );
		$signed     = $browser_id . '.' . $sig;
		$cookie_name = self::get_cookie_name();

		$_COOKIE[ $cookie_name ] = $signed;

		if ( ! headers_sent() ) {
			$path = ( defined( 'COOKIEPATH' ) && is_string( COOKIEPATH ) && '' !== COOKIEPATH ) ? COOKIEPATH : '/';
			setcookie(
				$cookie_name,
				$signed,
				array(
					'expires'  => time() + DAY_IN_SECONDS,
					'path'     => $path,
					'secure'   => function_exists( 'is_ssl' ) ? is_ssl() : false,
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
		}

		return $browser_id;
	}

	/**
	 * Normalize an email address for rate-limit and velocity-cap bucketing.
	 *
	 * Strips '+alias' tags and Gmail local-part dots ONLY for throttle keys so
	 * alias farming (e.g. bot+1@gmail.com) cannot bypass caps, while preserving
	 * the guest's exact email on the booking and outgoing wp_mail().
	 */
	public static function normalize_email_for_throttle( string $email ): string {
		$clean = strtolower( trim( sanitize_email( $email ) ) );
		if ( '' === $clean || ! str_contains( $clean, '@' ) ) {
			return $clean;
		}

		list( $local, $domain ) = explode( '@', $clean, 2 );
		$plus_pos               = strpos( $local, '+' );
		if ( false !== $plus_pos ) {
			$local = substr( $local, 0, $plus_pos );
		}

		if ( in_array( $domain, array( 'gmail.com', 'googlemail.com' ), true ) ) {
			$local = str_replace( '.', '', $local );
		}

		return $local . '@' . $domain;
	}

	/**
	 * Mask an email address for safe UI feedback (e.g. j***@example.com).
	 */
	public static function mask_email( string $email ): string {
		$clean = sanitize_email( $email );
		if ( '' === $clean || ! str_contains( $clean, '@' ) ) {
			return '';
		}

		list( $local, $domain ) = explode( '@', $clean, 2 );
		$first                  = mb_substr( $local, 0, 1 );
		return $first . '***@' . $domain;
	}

	/**
	 * Check whether the browser or normalized email has reached the optional pending-booking cap.
	 *
	 * @return true|\WP_Error
	 */
	public static function check_pending_booking_limit( string $email, string $browser_id = '' ): bool|\WP_Error {
		if ( ! self::is_booking_limit_enabled() ) {
			return true;
		}

		$max_bookings = self::get_max_pending_bookings();
		$window_hours = self::get_booking_window_hours();
		$norm_email   = self::normalize_email_for_throttle( $email );

		if ( '' !== $norm_email ) {
			$email_count = Security::get_fixed_window_count( 'mhbo_ev_bk_e_' . md5( $norm_email ) );
			if ( $email_count >= $max_bookings ) {
				return new \WP_Error(
					'mhbo_pending_booking_limit',
					sprintf(
						/* translators: 1: max unpaid pending bookings, 2: window in hours */
						__( 'You have reached the maximum of %1$d pending Pay-on-Arrival bookings within %2$d hours for this email address. Please wait before submitting another request or pay online.', 'modern-hotel-booking' ),
						$max_bookings,
						$window_hours
					),
					array( 'status' => 429 )
				);
			}
		}

		if ( '' !== $browser_id ) {
			$browser_count = Security::get_fixed_window_count( 'mhbo_ev_bk_b_' . md5( $browser_id ) );
			if ( $browser_count >= $max_bookings ) {
				return new \WP_Error(
					'mhbo_pending_booking_limit',
					sprintf(
						/* translators: 1: max unpaid pending bookings, 2: window in hours */
						__( 'You have reached the maximum of %1$d pending Pay-on-Arrival bookings within %2$d hours from this browser. Please wait before submitting another request or pay online.', 'modern-hotel-booking' ),
						$max_bookings,
						$window_hours
					),
					array( 'status' => 429 )
				);
			}
		}

		return true;
	}

	/**
	 * Issue a 6-digit email verification challenge for a public guest email address.
	 *
	 * @param string $email    Guest email address.
	 * @param string $honeypot Optional honeypot field value (must be empty).
	 * @return array{challenge_token:string,expires_in:int,cooldown_seconds:int,masked_email:string}|\WP_Error
	 */
	public static function issue_challenge( string $email, string $honeypot = '' ): array|\WP_Error {
		if ( '' !== trim( $honeypot ) ) {
			return new \WP_Error(
				'mhbo_verification_blocked',
				__( 'Your submission could not be verified. Please refresh the page and try again.', 'modern-hotel-booking' ),
				array( 'status' => 400 )
			);
		}

		$clean_email = sanitize_email( $email );
		if ( '' === $clean_email || ! is_email( $clean_email ) ) {
			return new \WP_Error(
				'mhbo_invalid_email',
				__( 'Please enter a valid email address before requesting a verification code.', 'modern-hotel-booking' ),
				array( 'status' => 400 )
			);
		}

		if ( self::is_disposable_domain( $clean_email ) ) {
			return new \WP_Error(
				'mhbo_disposable_email',
				__( 'Temporary or disposable email addresses are not accepted. Please use a valid personal or business email address.', 'modern-hotel-booking' ),
				array( 'status' => 400 )
			);
		}

		$browser_id = self::get_or_issue_browser_id();
		$cap_check  = self::check_pending_booking_limit( $clean_email, $browser_id );
		if ( is_wp_error( $cap_check ) ) {
			return $cap_check;
		}

		$norm_email = self::normalize_email_for_throttle( $clean_email );
		$ip         = Security::get_client_ip();

		// 1. Per-browser + email 60-second resend cooldown.
		$cooldown_rl = Security::consume_fixed_window_rate_limit(
			'mhbo_ev_cd_' . md5( $browser_id . '|' . $norm_email ),
			1,
			self::RESEND_COOLDOWN_SECONDS
		);
		if ( ! $cooldown_rl['allowed'] ) {
			return new \WP_Error(
				'mhbo_verification_cooldown',
				sprintf(
					/* translators: %d: seconds remaining before another verification code can be requested */
					__( 'Please wait %d seconds before requesting another verification code.', 'modern-hotel-booking' ),
					(int) $cooldown_rl['retry_after']
				),
				array(
					'status'      => 429,
					'retry_after' => (int) $cooldown_rl['retry_after'],
				)
			);
		}

		// 2. Per-email 15-minute send limit (prevents email bombing).
		$email_rl = Security::consume_fixed_window_rate_limit(
			'mhbo_ev_em_' . md5( $norm_email ),
			self::PER_EMAIL_SEND_LIMIT,
			15 * MINUTE_IN_SECONDS
		);
		if ( ! $email_rl['allowed'] ) {
			return new \WP_Error(
				'mhbo_verification_rate_limited',
				__( 'Too many verification codes were sent to this email address. Please wait 15 minutes and try again.', 'modern-hotel-booking' ),
				array(
					'status'      => 429,
					'retry_after' => (int) $email_rl['retry_after'],
				)
			);
		}

		// 3. Per-browser 15-minute send limit (user-configurable).
		$browser_rl = Security::consume_fixed_window_rate_limit(
			'mhbo_ev_br_' . md5( $browser_id ),
			self::get_max_sends_per_browser(),
			15 * MINUTE_IN_SECONDS
		);
		if ( ! $browser_rl['allowed'] ) {
			return new \WP_Error(
				'mhbo_verification_rate_limited',
				__( 'Too many verification code requests from this browser. Please wait a few minutes and try again.', 'modern-hotel-booking' ),
				array(
					'status'      => 429,
					'retry_after' => (int) $browser_rl['retry_after'],
				)
			);
		}

		// 4. Per-IP hourly safety ceiling.
		$ip_rl = Security::consume_fixed_window_rate_limit(
			'mhbo_ev_ip_' . md5( $ip ),
			self::PER_IP_SEND_LIMIT,
			HOUR_IN_SECONDS
		);
		if ( ! $ip_rl['allowed'] ) {
			return new \WP_Error(
				'mhbo_verification_rate_limited',
				__( 'Too many verification requests from your network. Please try again later.', 'modern-hotel-booking' ),
				array(
					'status'      => 429,
					'retry_after' => (int) $ip_rl['retry_after'],
				)
			);
		}

		$ttl_minutes     = self::get_ttl_minutes();
		$ttl_seconds     = $ttl_minutes * MINUTE_IN_SECONDS;
		$code            = (string) random_int( 100000, 999999 );
		$challenge_token = bin2hex( random_bytes( 16 ) );
		$salt            = bin2hex( random_bytes( 16 ) );
		$lower_email     = strtolower( $clean_email );
		$expires_at      = time() + $ttl_seconds;

		$payload = array(
			'code_hmac'    => hash_hmac( 'sha256', $code . '|' . $lower_email . '|' . $salt, self::hmac_key() ),
			'salt'         => $salt,
			'email_hash'   => hash( 'sha256', $lower_email ),
			'browser_hash' => hash( 'sha256', $browser_id ),
			'ip_hash'      => hash( 'sha256', $ip ),
			'attempts'     => 0,
			'expires_at'   => $expires_at,
		);

		set_transient( self::CHALLENGE_TRANSIENT_PREFIX . $challenge_token, $payload, $ttl_seconds );

		$sent = self::dispatch_verification_email( $clean_email, $code, $ttl_minutes );
		if ( ! $sent ) {
			delete_transient( self::CHALLENGE_TRANSIENT_PREFIX . $challenge_token );
			/**
			 * Fires when dispatching a Pay-on-Arrival email verification OTP fails.
			 *
			 * @param string $clean_email Target guest email address.
			 */
			do_action( 'mhbo_email_verification_mail_failed', $clean_email );

			return new \WP_Error(
				'mhbo_verification_mail_failed',
				__( 'We could not send the verification email right now. Please check your email address or contact the property directly.', 'modern-hotel-booking' ),
				array( 'status' => 503 )
			);
		}

		return array(
			'challenge_token'  => $challenge_token,
			'expires_in'       => $ttl_seconds,
			'cooldown_seconds' => self::RESEND_COOLDOWN_SECONDS,
			'masked_email'     => self::mask_email( $clean_email ),
		);
	}

	/**
	 * Verify a 6-digit OTP code and mint a single-use booking proof token.
	 *
	 * @param string $challenge_token Opaque 32-hex challenge token from issue_challenge().
	 * @param string $email           Guest email address.
	 * @param string $code            Submitted 6-digit numeric code.
	 * @return array{verified:bool,verification_token:string,expires_in:int}|\WP_Error
	 */
	public static function verify_code( string $challenge_token, string $email, string $code ): array|\WP_Error {
		$clean_token = strtolower( trim( sanitize_text_field( $challenge_token ) ) );
		$clean_email = sanitize_email( $email );
		$clean_code  = (string) preg_replace( '/\D+/', '', $code );

		if ( 1 !== preg_match( '/^[a-f0-9]{32}$/', $clean_token ) ) {
			return new \WP_Error(
				'mhbo_verification_expired',
				__( 'Your verification session has expired. Please request a new code.', 'modern-hotel-booking' ),
				array( 'status' => 400 )
			);
		}

		if ( '' === $clean_email || ! is_email( $clean_email ) ) {
			return new \WP_Error(
				'mhbo_invalid_email',
				__( 'Please enter a valid email address.', 'modern-hotel-booking' ),
				array( 'status' => 400 )
			);
		}

		if ( 6 !== strlen( $clean_code ) ) {
			return new \WP_Error(
				'mhbo_verification_invalid_code',
				__( 'Please enter the 6-digit verification code sent to your email.', 'modern-hotel-booking' ),
				array( 'status' => 400 )
			);
		}

		$transient_key = self::CHALLENGE_TRANSIENT_PREFIX . $clean_token;
		$state         = get_transient( $transient_key );
		$now           = time();

		if ( ! is_array( $state ) || ! isset( $state['code_hmac'], $state['salt'], $state['email_hash'], $state['browser_hash'], $state['ip_hash'], $state['expires_at'] ) || (int) $state['expires_at'] <= $now ) {
			delete_transient( $transient_key );
			return new \WP_Error(
				'mhbo_verification_expired',
				__( 'Your verification code has expired. Please request a new code.', 'modern-hotel-booking' ),
				array( 'status' => 400 )
			);
		}

		$lower_email = strtolower( $clean_email );
		if ( ! hash_equals( (string) $state['email_hash'], hash( 'sha256', $lower_email ) ) ) {
			return new \WP_Error(
				'mhbo_verification_email_mismatch',
				__( 'The email address does not match the verification code request. Please request a new code.', 'modern-hotel-booking' ),
				array( 'status' => 400 )
			);
		}

		if ( ! self::matches_browser_or_ip_context( (string) $state['browser_hash'], (string) $state['ip_hash'] ) ) {
			return new \WP_Error(
				'mhbo_verification_context_mismatch',
				__( 'This verification code must be entered from the same browser session that requested it.', 'modern-hotel-booking' ),
				array( 'status' => 403 )
			);
		}

		$expected_hmac = hash_hmac( 'sha256', $clean_code . '|' . $lower_email . '|' . (string) $state['salt'], self::hmac_key() );
		if ( ! hash_equals( (string) $state['code_hmac'], $expected_hmac ) ) {
			$attempts = (int) ( $state['attempts'] ?? 0 ) + 1;
			if ( $attempts >= self::MAX_VERIFY_ATTEMPTS ) {
				delete_transient( $transient_key );
				return new \WP_Error(
					'mhbo_verification_attempts_exceeded',
					__( 'Too many incorrect verification attempts. Please request a new code.', 'modern-hotel-booking' ),
					array( 'status' => 429 )
				);
			}

			$state['attempts'] = $attempts;
			set_transient( $transient_key, $state, max( 1, (int) $state['expires_at'] - $now ) );

			$remaining = self::MAX_VERIFY_ATTEMPTS - $attempts;
			return new \WP_Error(
				'mhbo_verification_invalid_code',
				sprintf(
					/* translators: %d: verification attempts remaining */
					_n(
						'Invalid verification code. %d attempt remaining.',
						'Invalid verification code. %d attempts remaining.',
						$remaining,
						'modern-hotel-booking'
					),
					$remaining
				),
				array(
					'status'             => 400,
					'attempts_remaining' => $remaining,
				)
			);
		}

		// Valid code: burn challenge immediately and mint single-use booking proof token.
		delete_transient( $transient_key );

		$proof_token = bin2hex( random_bytes( 16 ) );
		$browser_id  = self::read_browser_id_from_cookie();
		$ip          = Security::get_client_ip();

		$proof_payload = array(
			'email_hash'   => hash( 'sha256', $lower_email ),
			'browser_hash' => '' !== $browser_id ? hash( 'sha256', $browser_id ) : (string) $state['browser_hash'],
			'ip_hash'      => hash( 'sha256', $ip ),
			'expires_at'   => $now + self::PROOF_TTL_SECONDS,
		);

		set_transient( self::PROOF_TRANSIENT_PREFIX . $proof_token, $proof_payload, self::PROOF_TTL_SECONDS );

		return array(
			'verified'           => true,
			'verification_token' => $proof_token,
			'expires_in'         => self::PROOF_TTL_SECONDS,
		);
	}

	/**
	 * Validate a booking verification proof token prior to creating a pending booking.
	 *
	 * Does not consume the token here so non-verification form errors (e.g. missing Terms)
	 * do not force the guest to re-verify their inbox. Call consume_proof_and_record_booking()
	 * after the booking row is committed.
	 *
	 * @return true|\WP_Error
	 */
	public static function validate_proof( string $proof_token, string $email ): bool|\WP_Error {
		$clean_token = strtolower( trim( sanitize_text_field( $proof_token ) ) );
		$clean_email = sanitize_email( $email );

		if ( '' === $clean_token || 1 !== preg_match( '/^[a-f0-9]{32}$/', $clean_token ) ) {
			return new \WP_Error(
				'mhbo_email_verification_required',
				__( 'Please verify your email address with the 6-digit code before completing a Pay-on-Arrival booking.', 'modern-hotel-booking' ),
				array( 'status' => 403 )
			);
		}

		if ( '' === $clean_email || ! is_email( $clean_email ) ) {
			return new \WP_Error(
				'mhbo_invalid_email',
				__( 'Please enter a valid email address.', 'modern-hotel-booking' ),
				array( 'status' => 400 )
			);
		}

		$browser_id = self::read_browser_id_from_cookie();
		$cap_check  = self::check_pending_booking_limit( $clean_email, $browser_id );
		if ( is_wp_error( $cap_check ) ) {
			return $cap_check;
		}

		$transient_key = self::PROOF_TRANSIENT_PREFIX . $clean_token;
		$proof         = get_transient( $transient_key );
		$now           = time();

		if ( ! is_array( $proof ) || ! isset( $proof['email_hash'], $proof['browser_hash'], $proof['ip_hash'], $proof['expires_at'] ) || (int) $proof['expires_at'] <= $now ) {
			delete_transient( $transient_key );
			return new \WP_Error(
				'mhbo_email_verification_required',
				__( 'Your email verification has expired. Please verify your email address again.', 'modern-hotel-booking' ),
				array( 'status' => 403 )
			);
		}

		$lower_email = strtolower( $clean_email );
		if ( ! hash_equals( (string) $proof['email_hash'], hash( 'sha256', $lower_email ) ) ) {
			return new \WP_Error(
				'mhbo_email_verification_required',
				__( 'Your email address changed after verification. Please verify your new email address.', 'modern-hotel-booking' ),
				array( 'status' => 403 )
			);
		}

		if ( ! self::matches_browser_or_ip_context( (string) $proof['browser_hash'], (string) $proof['ip_hash'] ) ) {
			return new \WP_Error(
				'mhbo_email_verification_required',
				__( 'Your verification session could not be confirmed for this browser. Please verify your email again.', 'modern-hotel-booking' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Atomically claim and burn a single-use verification proof token right before DB commit.
	 *
	 * Combines wp_cache_add() (when available) with a MySQL advisory GET_LOCK() so
	 * two parallel requests using the same verification_token cannot both pass
	 * validate_proof() on different rooms before delete_transient() completes.
	 *
	 * @return true|\WP_Error
	 */
	public static function claim_proof_atomically( string $proof_token, string $email ): bool|\WP_Error {
		global $wpdb;

		$clean_token = strtolower( trim( sanitize_text_field( $proof_token ) ) );
		$clean_email = sanitize_email( $email );

		if ( '' === $clean_token || 1 !== preg_match( '/^[a-f0-9]{32}$/', $clean_token ) ) {
			return new \WP_Error(
				'mhbo_email_verification_required',
				__( 'Please verify your email address with the 6-digit code before completing a Pay-on-Arrival booking.', 'modern-hotel-booking' ),
				array( 'status' => 403 )
			);
		}

		$cache_key   = 'mhbo_ev_claim_' . $clean_token;
		$claimed_key = false;
		if ( function_exists( 'wp_cache_add' ) ) {
			$claimed_key = wp_cache_add( $cache_key, 1, 'mhbo', 300 );
			if ( ! $claimed_key ) {
				return new \WP_Error(
					'mhbo_email_verification_required',
					__( 'This email verification code has already been used. Please request a new code.', 'modern-hotel-booking' ),
					array( 'status' => 403 )
				);
			}
		}

		$lock_name     = 'mhbo_ev_claim_' . $clean_token;
		$acquired_lock = false;
		if ( is_object( $wpdb ) && method_exists( $wpdb, 'get_var' ) && method_exists( $wpdb, 'prepare' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Advisory proof lock prevents TOCTOU replay across parallel booking requests.
			$lock_res = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', $lock_name, 5 ) );
			if ( '0' === (string) $lock_res && null !== $lock_res ) {
				if ( $claimed_key && function_exists( 'wp_cache_delete' ) ) {
					wp_cache_delete( $cache_key, 'mhbo' );
				}
				return new \WP_Error(
					'mhbo_lock_failed',
					I18n::get_label( 'label_booking_error' ),
					array( 'status' => 409 )
				);
			}
			$acquired_lock = ( '1' === (string) $lock_res || 1 === $lock_res );
		}

		try {
			$valid = self::validate_proof( $clean_token, $clean_email );
			if ( is_wp_error( $valid ) ) {
				if ( $claimed_key && function_exists( 'wp_cache_delete' ) ) {
					wp_cache_delete( $cache_key, 'mhbo' );
				}
				return $valid;
			}

			delete_transient( self::PROOF_TRANSIENT_PREFIX . $clean_token );
			return true;
		} finally {
			if ( $acquired_lock && is_object( $wpdb ) && method_exists( $wpdb, 'query' ) && method_exists( $wpdb, 'prepare' ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Release advisory proof lock.
				$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
			}
		}
	}

	/**
	 * Record a confirmed pending Pay-on-Arrival booking against velocity counters.
	 */
	public static function record_pending_booking( string $email ): void {
		if ( ! self::is_booking_limit_enabled() ) {
			return;
		}

		$window_seconds = self::get_booking_window_hours() * HOUR_IN_SECONDS;
		$norm_email     = self::normalize_email_for_throttle( $email );
		if ( '' !== $norm_email ) {
			Security::increment_fixed_window( 'mhbo_ev_bk_e_' . md5( $norm_email ), $window_seconds );
		}

		$browser_id = self::read_browser_id_from_cookie();
		if ( '' !== $browser_id ) {
			Security::increment_fixed_window( 'mhbo_ev_bk_b_' . md5( $browser_id ), $window_seconds );
		}
	}

	/**
	 * Burn the single-use verification proof token and record booking velocity counters.
	 */
	public static function consume_proof_and_record_booking( string $proof_token, string $email ): void {
		$clean_token = strtolower( trim( sanitize_text_field( $proof_token ) ) );
		if ( 1 === preg_match( '/^[a-f0-9]{32}$/', $clean_token ) ) {
			delete_transient( self::PROOF_TRANSIENT_PREFIX . $clean_token );
		}

		self::record_pending_booking( $email );
	}

	/**
	 * Build localized frontend settings and UI copy for mhbo_vars.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_frontend_localized_config(): array {
		$enabled = self::is_enabled();
		$config  = array(
			'email_verification_required' => $enabled,
		);

		if ( ! $enabled ) {
			return $config;
		}

		return array_merge(
			$config,
			array(
				'email_verification_ttl'        => self::get_ttl_minutes(),
				'msg_ev_title'                  => __( 'Verify your email address', 'modern-hotel-booking' ),
				/* translators: %s: masked recipient email address */
				'msg_ev_sent_to'                => __( 'Enter the 6-digit verification code sent to %s to complete your Pay-on-Arrival booking.', 'modern-hotel-booking' ),
				'msg_ev_code_label'             => __( '6-Digit Verification Code', 'modern-hotel-booking' ),
				'msg_ev_code_placeholder'       => __( '123456', 'modern-hotel-booking' ),
				'msg_ev_verify_btn'             => __( 'Verify & Complete Booking', 'modern-hotel-booking' ),
				'msg_ev_verifying'              => __( 'Verifying...', 'modern-hotel-booking' ),
				'msg_ev_sending'                => __( 'Sending verification code...', 'modern-hotel-booking' ),
				'msg_ev_resend_btn'             => __( 'Resend code', 'modern-hotel-booking' ),
				/* translators: %d: seconds remaining until resend is allowed */
				'msg_ev_resend_wait'            => __( 'Resend in %ds', 'modern-hotel-booking' ),
				'msg_ev_change_email'           => __( 'Change email', 'modern-hotel-booking' ),
				'msg_ev_verified_badge'         => __( 'Email verified', 'modern-hotel-booking' ),
				'msg_ev_invalid_email'          => __( 'Please enter a valid email address first.', 'modern-hotel-booking' ),
				'msg_ev_enter_code'             => __( 'Please enter the 6-digit code from your email.', 'modern-hotel-booking' ),
			)
		);
	}

	/**
	 * Dispatch verification email via Email facade (filterable for isolated testing).
	 */
	private static function dispatch_verification_email( string $email, string $code, int $ttl_minutes ): bool {
		$override = apply_filters( 'mhbo_email_verification_dispatch_mail', null, $email, $code, $ttl_minutes );
		if ( is_bool( $override ) ) {
			return $override;
		}

		return Email::send_verification_email( $email, $code, $ttl_minutes );
	}

	/**
	 * Verify browser cookie context when available, falling back to IP hash when cookies are blocked.
	 */
	private static function matches_browser_or_ip_context( string $expected_browser_hash, string $expected_ip_hash ): bool {
		$browser_id = self::read_browser_id_from_cookie();
		if ( '' !== $browser_id ) {
			return hash_equals( $expected_browser_hash, hash( 'sha256', $browser_id ) );
		}

		return hash_equals( $expected_ip_hash, hash( 'sha256', Security::get_client_ip() ) );
	}

	/**
	 * Check whether an email's domain is listed in the optional disposable-domain filter.
	 */
	private static function is_disposable_domain( string $email ): bool {
		if ( ! str_contains( $email, '@' ) ) {
			return false;
		}

		$parts  = explode( '@', strtolower( $email ), 2 );
		$domain = $parts[1] ?? '';
		if ( '' === $domain ) {
			return false;
		}

		/**
		 * Filter optional list of blocked disposable email domains.
		 *
		 * @param array<int, string> $domains Blocked domain list (empty by default).
		 */
		$blocked = apply_filters( 'mhbo_email_verification_disposable_domains', array() );
		if ( ! is_array( $blocked ) || array() === $blocked ) {
			return false;
		}

		$normalized = array_map(
			static fn( mixed $d ): string => strtolower( trim( (string) $d ) ),
			$blocked
		);

		return in_array( $domain, $normalized, true );
	}

	/**
	 * Derive deterministic server HMAC key using WordPress nonce salt.
	 */
	private static function hmac_key(): string {
		$salt = function_exists( 'wp_salt' ) ? (string) wp_salt( 'nonce' ) : (string) wp_hash( 'mhbo_bv_sid', 'nonce' );
		return hash( 'sha256', 'mhbo_email_verification|' . $salt, true );
	}
}
