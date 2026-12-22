<?php declare(strict_types=1);

namespace MHBO\Api;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use MHBO\Core\EmailVerificationService;
use MHBO\Core\I18n;
use MHBO\Core\Security;
use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! class_exists( 'WP_REST_Controller' ) ) {
	if ( defined( 'ABSPATH' ) && defined( 'WPINC' ) && file_exists( ABSPATH . WPINC . '/rest-api/endpoints/class-wp-rest-controller.php' ) ) {
		require_once ABSPATH . WPINC . '/rest-api/endpoints/class-wp-rest-controller.php';
	}
}

/**
 * REST API Controller for Public Frontend Pay-on-Arrival Email Verification.
 *
 * Exposes public WP 7.2 schema-validated endpoints for sending and verifying
 * 6-digit email OTP challenges prior to creating pending frontend reservations.
 *
 * @package MHBO\Api
 */
class EmailVerificationController extends WP_REST_Controller {

	/**
	 * REST API namespace.
	 *
	 * @var non-falsy-string
	 */
	protected $namespace = 'mhbo/v1';

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'booking/email-verification';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->namespace = 'mhbo/v1';
		$this->rest_base = 'booking/email-verification';
	}

	/**
	 * Register email verification REST routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/send',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'send_code' ),
				'permission_callback' => array( $this, 'check_public_access' ),
				'args'                => array(
					'email'           => array(
						'required'          => true,
						'type'              => 'string',
						'format'            => 'email',
						'minLength'         => 3,
						'maxLength'         => 254,
						'validate_callback' => static function ( mixed $value ): bool {
							return is_string( $value ) && false !== is_email( sanitize_email( $value ) );
						},
						'sanitize_callback' => 'sanitize_email',
					),
					'mhbo_hp_website' => array(
						'required'          => false,
						'type'              => 'string',
						'default'           => '',
						'maxLength'         => 255,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/verify',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'verify_code' ),
				'permission_callback' => array( $this, 'check_public_access' ),
				'args'                => array(
					'challenge_token' => array(
						'required'          => true,
						'type'              => 'string',
						'minLength'         => 32,
						'maxLength'         => 32,
						'pattern'           => '^[a-f0-9]{32}$',
						'validate_callback' => static function ( mixed $value ): bool {
							return is_string( $value ) && 1 === preg_match( '/^[a-f0-9]{32}$/', strtolower( trim( $value ) ) );
						},
						'sanitize_callback' => 'sanitize_text_field',
					),
					'email'           => array(
						'required'          => true,
						'type'              => 'string',
						'format'            => 'email',
						'minLength'         => 3,
						'maxLength'         => 254,
						'validate_callback' => static function ( mixed $value ): bool {
							return is_string( $value ) && false !== is_email( sanitize_email( $value ) );
						},
						'sanitize_callback' => 'sanitize_email',
					),
					'code'            => array(
						'required'          => true,
						'type'              => 'string',
						'minLength'         => 6,
						'maxLength'         => 12,
						'pattern'           => '^[0-9\s-]{6,12}$',
						'validate_callback' => static function ( mixed $value ): bool {
							if ( ! is_string( $value ) && ! is_int( $value ) ) {
								return false;
							}
							$digits = preg_replace( '/\D+/', '', (string) $value );
							return is_string( $digits ) && 6 === strlen( $digits );
						},
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Verify same-origin / logged-in REST nonce (tolerates stale nonces from full-page caches
	 * for anonymous guests) and enforce IP rate limit.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request Request object.
	 */
	public function check_public_access( WP_REST_Request $request ): bool|WP_Error {
		$is_logged_in = function_exists( 'is_user_logged_in' ) && is_user_logged_in();
		$nonce        = $request->get_header( 'X-WP-Nonce' );
		if ( null === $nonce || '' === (string) $nonce ) {
			$nonce = $request->get_param( '_wpnonce' ) ?? $request->get_param( 'nonce' );
		}

		// Logged-in sessions must supply a valid REST/frontend nonce when present.
		if ( $is_logged_in && null !== $nonce && '' !== (string) $nonce ) {
			$nonce_str   = (string) $nonce;
			$valid_rest  = wp_verify_nonce( $nonce_str, 'wp_rest' );
			$valid_front = wp_verify_nonce( $nonce_str, 'mhbo_frontend' );
			if ( false === $valid_rest && false === $valid_front ) {
				return new WP_Error(
					'mhbo_unauthorized',
					esc_html( I18n::get_label( 'label_invalid_nonce' ) ),
					array( 'status' => 403 )
				);
			}
		}

		// Reject explicit cross-origin browser requests when Origin header is present.
		$origin = $request->get_header( 'origin' );
		if ( is_string( $origin ) && '' !== trim( $origin ) ) {
			$origin_host = strtolower( (string) wp_parse_url( $origin, PHP_URL_HOST ) );
			$site_host   = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
			if ( '' !== $origin_host && '' !== $site_host && $origin_host !== $site_host ) {
				return new WP_Error(
					'mhbo_forbidden_origin',
					__( 'Cross-origin verification requests are not permitted.', 'modern-hotel-booking' ),
					array( 'status' => 403 )
				);
			}
		}

		$ip = Security::get_client_ip();
		$rl = Security::consume_fixed_window_rate_limit( 'mhbo_ev_api_' . md5( $ip ), 30, MINUTE_IN_SECONDS );
		if ( ! $rl['allowed'] ) {
			return new WP_Error(
				'mhbo_rate_limit_exceeded',
				esc_html( I18n::get_label( 'label_api_rate_limit' ) ),
				array(
					'status'      => 429,
					'retry_after' => (int) $rl['retry_after'],
				)
			);
		}

		return true;
	}

	/**
	 * Issue and email a 6-digit verification challenge code.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request Request object.
	 */
	public function send_code( WP_REST_Request $request ): WP_REST_Response {
		if ( ! EmailVerificationService::is_enabled() ) {
			return $this->build_response(
				new WP_Error(
					'mhbo_email_verification_disabled',
					__( 'Email verification is not enabled for this property.', 'modern-hotel-booking' ),
					array( 'status' => 400 )
				)
			);
		}

		$email    = sanitize_email( (string) $request->get_param( 'email' ) );
		$honeypot = sanitize_text_field( (string) ( $request->get_param( 'mhbo_hp_website' ) ?? '' ) );

		return $this->build_response( EmailVerificationService::issue_challenge( $email, $honeypot ) );
	}

	/**
	 * Verify a 6-digit OTP code and return a single-use booking proof token.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request Request object.
	 */
	public function verify_code( WP_REST_Request $request ): WP_REST_Response {
		if ( ! EmailVerificationService::is_enabled() ) {
			return $this->build_response(
				new WP_Error(
					'mhbo_email_verification_disabled',
					__( 'Email verification is not enabled for this property.', 'modern-hotel-booking' ),
					array( 'status' => 400 )
				)
			);
		}

		$challenge_token = sanitize_text_field( (string) $request->get_param( 'challenge_token' ) );
		$email           = sanitize_email( (string) $request->get_param( 'email' ) );
		$code            = sanitize_text_field( (string) $request->get_param( 'code' ) );

		return $this->build_response( EmailVerificationService::verify_code( $challenge_token, $email, $code ) );
	}

	/**
	 * Build a WP_REST_Response with anti-caching headers and RFC-compliant Retry-After on 429s.
	 *
	 * @param array<string, mixed>|WP_Error $result Service result or error.
	 */
	private function build_response( array|WP_Error $result ): WP_REST_Response {
		if ( is_wp_error( $result ) ) {
			$err_data = $result->get_error_data();
			$status   = is_array( $err_data ) && isset( $err_data['status'] ) ? (int) $err_data['status'] : 400;

			if ( function_exists( 'rest_convert_error_to_response' ) ) {
				$response = rest_convert_error_to_response( $result );
			} else {
				$response = new WP_REST_Response(
					array(
						'code'    => $result->get_error_code(),
						'message' => $result->get_error_message(),
						'data'    => $err_data,
					),
					max( 100, min( 599, $status ) )
				);
			}

			if ( 429 === $status && is_array( $err_data ) && isset( $err_data['retry_after'] ) ) {
				$response->header( 'Retry-After', (string) max( 1, (int) $err_data['retry_after'] ) );
			}
		} else {
			$response = new WP_REST_Response( $result, 200 );
		}

		$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
		$response->header( 'Pragma', 'no-cache' );
		$response->header( 'X-Robots-Tag', 'noindex, nofollow' );

		return $response;
	}
}
