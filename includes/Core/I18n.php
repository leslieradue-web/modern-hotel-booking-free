<?php
declare(strict_types=1);

/**
 * I18n — Multilingual Abstraction Layer
 *
 * Supports qTranslate-X, WPML, Polylang, and vanilla WordPress.
 * Internal storage format: [:en]English[:ro]Romanian[:de]German[:]
 *
 * IMPORTANT — WordPress i18n compliance:
 * All gettext calls (__(), esc_html__(), etc.) MUST use literal string
 * arguments for both the text and the text domain. Never pass variables
 * or constants to these functions — the translation parser reads code
 * statically and cannot resolve runtime values.
 *
 * Correct:   _x( 'Hello', 'greeting', 'modern-hotel-booking' )
 * Incorrect: __ ( ' . variable . ' )
 *
 * If you need to include dynamic values, use printf/sprintf with placeholders:
 *   /* translators: %s: guest name *\/
 *   echo esc_html( sprintf( esc_html__( 'Welcome %s', 'modern-hotel-booking' ), $name ) );
 *
 * @package MHBO\Core
 * @since   2.0.0
 */

namespace MHBO\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
	 * I18n class handles all localization and translation logic.
	 */
class I18n {

	/**
	 * WPML String Package kind for MHBO room types.
	 */
	public const WPML_ROOM_TYPE_PACKAGE_KIND = 'Modern Hotel Booking Room Type';

	/**
	 * WPML String Package kind slug for MHBO room types.
	 */
	public const WPML_ROOM_TYPE_PACKAGE_KIND_SLUG = 'mhbo-room-type';

	/**
	 * Booking search and checkout query parameters preserved across WPML language switches.
	 *
	 * @var list<string>
	 */
	public const WPML_PRESERVED_QUERY_ARGS = array(
		'check_in',
		'check_out',
		'guests',
		'children',
		'child_ages',
		'room_id',
		'type_id',
		'mhbo_auto_search',
		'mhbo_auto_book',
		'mhbo_nonce',
		'mhbo_early_checkin',
		'mhbo_late_checkout',
	);

/**
	 * Language override for REST/AJAX contexts where multilingual plugins
	 * cannot detect the visitor's language (e.g. Polylang on REST requests).
	 *
	 * @var string|null 2-letter language code, or null to use auto-detection.
	 */
	private static ?string $language_override = null;

	/**
	 * Stack of previous language contexts for nesting.
	 *
	 * @var array<int, array{
	 *     override: ?string,
	 *     locale: string,
	 *     switched_wp: bool,
	 *     pll_curlang: mixed,
	 *     wpml_lang: ?string,
	 *     qtx_lang: ?string
	 * }>
	 */
	private static array $context_stack = array();

	/**
	 * Re-entrancy guard for `preserve_wpml_switcher_query_args()` to prevent
	 * infinite recursion when WPML hooks such as `wpml_active_languages` re-invoke `icl_ls_languages`.
	 */
	private static bool $preserving_wpml_args = false;

	/**
	 * Normalize and validate a language or locale code (e.g. 'nl-nl' -> 'nl_NL', 'en' -> 'en').
	 *
	 * @param string $raw Raw language or locale string.
	 * @return string Normalized code, or empty string if invalid.
	 */
	private static function normalize_locale_code( string $raw ): string {
		$trimmed = trim( $raw );
		if ( '' === $trimmed || 1 !== preg_match( '/^([a-zA-Z]{2,3})(?:[_-]([a-zA-Z]{2,4}))?$/', $trimmed, $m ) ) {
			return '';
		}
		$lang = strtolower( $m[1] );
		if ( isset( $m[2] ) ) {
			$subtag = 2 === strlen( $m[2] ) ? strtoupper( $m[2] ) : ucfirst( strtolower( $m[2] ) );
			return $lang . '_' . $subtag;
		}
		return $lang;
	}

	/**
	 * Resolve a locale or language code to the exact active WPML language code
	 * (supporting multi-part codes such as `pt-br`, `zh-hans`, `zh-hant`, `sr-latn`).
	 *
	 * @param string $lang_or_locale Input language code or WordPress locale.
	 * @return string Active WPML language code, or 2-letter normalized fallback.
	 */
	public static function resolve_wpml_language_code( string $lang_or_locale ): string {
		$trimmed = trim( $lang_or_locale );
		if ( '' === $trimmed ) {
			return '';
		}

		$hyphen = strtolower( str_replace( '_', '-', $trimmed ) );
		$short  = substr( $hyphen, 0, 2 );

		if ( 'wpml' === self::detect_plugin() ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML hook
			$langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
			if ( is_array( $langs ) && array() !== $langs ) {
				foreach ( $langs as $code => $info ) {
					$code_str = (string) $code;
					if ( strtolower( $code_str ) === $hyphen ) {
						return $code_str;
					}
				}
				foreach ( $langs as $code => $info ) {
					if ( is_array( $info ) && ! empty( $info['default_locale'] ) && is_string( $info['default_locale'] ) ) {
						$info_locale = strtolower( str_replace( '_', '-', $info['default_locale'] ) );
						if ( $info_locale === $hyphen ) {
							return (string) $code;
						}
					}
				}
				foreach ( $langs as $code => $info ) {
					$code_str = (string) $code;
					if ( strtolower( $code_str ) === $short ) {
						return $code_str;
					}
				}
			}
		}

		return $short;
	}

	/**
	 * Force all subsequent get_current_language() calls to return the given code.
	 *
	 * Intended for REST/AJAX endpoints that receive a `lang` parameter from
	 * the frontend.  Must be called **before** any I18n::get_label() output.
	 *
	 * @param string $lang ISO 639-1 or multi-part language code (e.g. 'en', 'pt-br', 'zh-hans').
	 */
	public static function set_language_override( string $lang ): void {
		self::$language_override = sanitize_key( substr( $lang, 0, 10 ) );
	}

	/**
	 * Remove any active language override (restore auto-detection).
	 */
	public static function clear_language_override(): void {
		self::$language_override = null;
	}

	/**
	 * Switch full multilingual execution context (WordPress locale, Polylang, WPML, qTranslate, Bogo/WPLANG).
	 *
	 * Essential for transactional emails (booking confirmations, admin alerts, receipts, reminders)
	 * so that all template tags, gettext labels, and dates render in the recipient's language.
	 *
	 * @param string $lang_or_locale Language code (e.g. 'nl', 'es') or full locale (e.g. 'nl_NL', 'es_ES').
	 * @return void
	 */
	public static function switch_language_context( string $lang_or_locale ): void {
		$normalized = self::normalize_locale_code( $lang_or_locale );
		if ( '' === $normalized ) {
			return;
		}

		$current_override = self::$language_override;
		$current_locale   = function_exists( 'get_locale' ) ? get_locale() : 'en_US';

		$map_to_full = array(
			'cs' => 'cs_CZ',
			'da' => 'da_DK',
			'de' => 'de_DE',
			'el' => 'el',
			'en' => 'en_US',
			'es' => 'es_ES',
			'fr' => 'fr_FR',
			'hu' => 'hu_HU',
			'it' => 'it_IT',
			'lo' => 'lo',
			'nb' => 'nb_NO',
			'no' => 'nb_NO',
			'nl' => 'nl_NL',
			'pl' => 'pl_PL',
			'pt' => 'pt_BR',
			'ro' => 'ro_RO',
			'ru' => 'ru_RU',
			'sv' => 'sv_SE',
		);

		$short_code  = strtolower( substr( $normalized, 0, 2 ) );
		$full_locale = str_contains( $normalized, '_' ) ? $normalized : ( $map_to_full[ $short_code ] ?? $short_code );

		$prev_pll_curlang = null;
		if ( function_exists( 'PLL' ) ) {
			/** @phpstan-ignore argument.type */
			$pll = call_user_func( 'PLL' );
			if ( is_object( $pll ) && property_exists( $pll, 'curlang' ) ) {
				$prev_pll_curlang = $pll->curlang;
			}
		}

		$prev_wpml_lang = null;
		if ( 'wpml' === self::detect_plugin() ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML hook
			$wpml_cur       = apply_filters( 'wpml_current_language', null );
			$prev_wpml_lang = is_string( $wpml_cur ) && '' !== $wpml_cur ? $wpml_cur : null;
		}

		$prev_qtx_lang = null;
		if ( isset( $GLOBALS['q_config'] ) && is_array( $GLOBALS['q_config'] ) && isset( $GLOBALS['q_config']['language'] ) ) {
			$prev_qtx_lang = (string) $GLOBALS['q_config']['language'];
		}

		self::$context_stack[] = array(
			'override'    => $current_override,
			'locale'      => $current_locale,
			'switched_wp' => function_exists( 'switch_to_locale' ),
			'pll_curlang' => $prev_pll_curlang,
			'wpml_lang'   => $prev_wpml_lang,
			'qtx_lang'    => $prev_qtx_lang,
		);

		self::set_language_override( $short_code );

		// 1. Polylang support
		if ( function_exists( 'PLL' ) ) {
			/** @phpstan-ignore argument.type */
			$pll = call_user_func( 'PLL' );
			if ( is_object( $pll ) && isset( $pll->model ) && is_object( $pll->model ) && method_exists( $pll->model, 'get_language' ) ) {
				$desired_lang = $pll->model->get_language( $short_code );
				if ( false !== $desired_lang ) {
					$pll->curlang = $desired_lang;
				}
			}
		}

		// 2. WPML support
		$wpml_code = self::resolve_wpml_language_code( $normalized );
		// phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		do_action( 'wpml_switch_language', $wpml_code );

		// 3. qTranslate / qTranslate-XT support
		if ( isset( $GLOBALS['q_config'] ) && is_array( $GLOBALS['q_config'] ) ) {
			$GLOBALS['q_config']['language'] = $short_code; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Third-party qTranslate-XT runtime global
		}
		if ( function_exists( 'qtranxf_useLanguage' ) ) {
			call_user_func( 'qtranxf_useLanguage', $short_code );
		}

		// 4. Core WordPress gettext / Bogo / WPLANG support
		if ( function_exists( 'switch_to_locale' ) ) {
			switch_to_locale( $full_locale );
		}
	}

	/**
	 * Restore previously active language execution context.
	 *
	 * @return void
	 */
	public static function restore_language_context(): void {
		if ( self::$context_stack === array() ) {
			self::clear_language_override();
			return;
		}

		$prev = array_pop( self::$context_stack );
		self::$language_override = $prev['override'];

		if ( ! empty( $prev['switched_wp'] ) && function_exists( 'restore_previous_locale' ) ) {
			restore_previous_locale();
		}

		$prev_short = $prev['override'] ? substr( $prev['override'], 0, 2 ) : substr( $prev['locale'], 0, 2 );
		if ( function_exists( 'PLL' ) ) {
			/** @phpstan-ignore argument.type */
			$pll = call_user_func( 'PLL' );
			if ( is_object( $pll ) ) {
				if ( null !== $prev['pll_curlang'] ) {
					$pll->curlang = $prev['pll_curlang'];
				} elseif ( isset( $pll->model ) && is_object( $pll->model ) && method_exists( $pll->model, 'get_language' ) ) {
					$desired = $pll->model->get_language( $prev_short );
					if ( false !== $desired ) {
						$pll->curlang = $desired;
					}
				}
			}
		}

		$restore_wpml = $prev['wpml_lang'] ?? $prev_short;
		// phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		do_action( 'wpml_switch_language', $restore_wpml );

		$restore_qtx = $prev['qtx_lang'] ?? $prev_short;
		if ( isset( $GLOBALS['q_config'] ) && is_array( $GLOBALS['q_config'] ) ) {
			$GLOBALS['q_config']['language'] = $restore_qtx; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Third-party qTranslate-XT runtime global
		}
		if ( function_exists( 'qtranxf_useLanguage' ) ) {
			call_user_func( 'qtranxf_useLanguage', $restore_qtx );
		}
	}

	/**
	 * Initialize translation filters.
	 *
	 * @return void
	 */
	public static function init(): void {
		// WordPress 4.6+ auto-loads translations for plugins hosted on WP.org.
		add_filter( 'gettext_modern-hotel-booking', array( self::class, 'filter_gettext' ), 10, 3 );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML String Package hook.
		add_filter( 'wpml_active_string_package_kinds', array( self::class, 'filter_wpml_active_string_package_kinds' ) );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML language switcher filter.
		add_filter( 'icl_ls_languages', array( self::class, 'preserve_wpml_switcher_query_args' ) );

// 1. Dynamic REST API override passed from JS (e.g. Polylang/WPML modal requests).
		// Hooked at init to switch the global locale before REST callbacks fire.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw_locale  = isset( $_REQUEST['mhbo_locale'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['mhbo_locale'] ) ) : '';
		$mhbo_locale = self::normalize_locale_code( $raw_locale );
		if ( '' !== $mhbo_locale && self::is_frontend_request() ) {
			$lang_slug = substr( $mhbo_locale, 0, 2 );
			self::set_language_override( $lang_slug );

			// Force Polylang to switch its internal current language for registered string translation.
			if ( function_exists( 'PLL' ) ) {
				/** @phpstan-ignore argument.type */
				$pll = call_user_func( 'PLL' );
				if ( is_object( $pll ) && isset( $pll->model ) && is_object( $pll->model ) && method_exists( $pll->model, 'get_language' ) ) {
					$desired_lang = $pll->model->get_language( $lang_slug );
					if ( false !== $desired_lang ) {
						$pll->curlang = $desired_lang;
					}
				}
			}

			if ( function_exists( 'switch_to_locale' ) ) {
				if ( function_exists( 'did_action' ) && \did_action( 'init' ) ) {
					switch_to_locale( $mhbo_locale );
				} else {
					add_action(
						'init',
						static function () use ( $mhbo_locale ): void {
							switch_to_locale( $mhbo_locale );
						},
						1
					);
				}
			}

			// Force WPML to switch its internal language.
			$wpml_lang_slug = self::resolve_wpml_language_code( $mhbo_locale );
            // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API hook.
			do_action( 'wpml_switch_language', $wpml_lang_slug );

			// Force qTranslate-X/XT to switch its active language.
			if ( isset( $GLOBALS['q_config'] ) && is_array( $GLOBALS['q_config'] ) ) {
				$GLOBALS['q_config']['language'] = $lang_slug; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Third-party qTranslate-XT runtime global
			}
			if ( function_exists( 'qtranxf_useLanguage' ) ) {
				call_user_func( 'qtranxf_useLanguage', $lang_slug );
			}

			// In WP 6.5+, Performant Translations natively handles switch_to_locale() 
			// and uses JIT loading with .php arrays. We do not need to manually
			// unload or reload the textdomain with a .mo file.
		}

		// 2. Allow admins to force a specific locale on the public frontend via settings.
		add_filter( 'plugin_locale', array( self::class, 'maybe_force_site_locale' ), 10, 2 );

		// If a forced locale is set via settings, explicitly load the text domain
		if ( self::is_frontend_request() ) {
			$forced = (string) get_option( 'mhbo_force_frontend_locale', '' );
			if ( '' !== $forced && 'en_US' !== $forced ) {
				// In WP 6.5+, switch_to_locale() correctly handles JIT unloading/reloading.
				if ( function_exists( 'switch_to_locale' ) ) {
					if ( function_exists( 'did_action' ) && \did_action( 'init' ) ) {
						switch_to_locale( $forced );
					} else {
						add_action(
							'init',
							static function () use ( $forced ): void {
								switch_to_locale( $forced );
							},
							1
						);
					}
				}
			}
		}
	}

	/**
	 * Check whether WPML is the active multilingual engine.
	 *
	 * @return bool
	 */
	public static function is_wpml_active(): bool {
		return 'wpml' === self::detect_plugin();
	}

	/**
	 * Get an admin URL for a WPML management screen.
	 *
	 * @param string $screen Target WPML screen key: 'tm' (Translation Management), 'st' (String Translation), or 'lang' (Languages).
	 * @return string Admin URL, or empty string if admin_url() is unavailable.
	 */
	public static function get_wpml_management_url( string $screen = 'tm' ): string {
		if ( ! function_exists( 'admin_url' ) ) {
			return '';
		}
		$page = match ( $screen ) {
			'st'    => 'wpml-string-translation/menu/string-translation.php',
			'lang'  => 'sitepress-multilingual-cms/menu/languages.php',
			default => 'tm/menu/main.php',
		};
		return admin_url( 'admin.php?page=' . $page );
	}

	/**
	 * Render a compact admin callout indicating that translations are managed in WPML.
	 *
	 * @param string $context 'room_types' for WPML Translation Management / String Packages, or 'strings' for String Translation.
	 * @return void
	 */
	public static function render_wpml_managed_notice( string $context = 'strings' ): void {
		$tm_url = self::get_wpml_management_url( 'tm' );
		$st_url = self::get_wpml_management_url( 'st' );
		$def    = strtoupper( self::get_default_language() );

		if ( 'room_types' === $context ) {
			$tm_link = '<a href="' . esc_url( $tm_url ) . '">' . esc_html__( 'WPML → Translation Management', 'modern-hotel-booking' ) . '</a>';
			$st_link = '<a href="' . esc_url( $st_url ) . '">' . esc_html__( 'WPML → String Translation', 'modern-hotel-booking' ) . '</a>';
			$message = sprintf(
				/* translators: 1: default language code (e.g. EN), 2: link to WPML Translation Management, 3: link to WPML String Translation */
				__( 'WPML is active. Enter your default-language (%1$s) room name and description below, then translate them in %2$s or %3$s. Inline language tabs are hidden to prevent conflicting translations.', 'modern-hotel-booking' ),
				esc_html( $def ),
				$tm_link,
				$st_link
			);
		} else {
			$st_link = '<a href="' . esc_url( $st_url ) . '">' . esc_html__( 'WPML → String Translation', 'modern-hotel-booking' ) . '</a>';
			$message = sprintf(
				/* translators: 1: default language code (e.g. EN), 2: link to WPML String Translation */
				__( 'WPML is active. Enter your default-language (%1$s) text below, then translate it in %2$s. Inline language tabs are hidden to prevent conflicting translations.', 'modern-hotel-booking' ),
				esc_html( $def ),
				$st_link
			);
		}

		echo '<div class="mhbo-wpml-managed-notice" style="margin:0 0 12px 0; padding:10px 14px; background:#eff6ff; border:1px solid #bfdbfe; border-left:4px solid #2563eb; border-radius:6px; font-size:13px; color:#1e3a8a; line-height:1.45;">';
		echo '<span class="dashicons dashicons-translation" style="font-size:16px; width:16px; height:16px; vertical-align:text-bottom; margin-right:6px;" aria-hidden="true"></span>';
		echo wp_kses(
			$message,
			array(
				'a'      => array(
					'href' => array(),
				),
				'strong' => array(),
			)
		);
		echo '</div>';
	}

	/**
	 * Preserve MHBO booking search, confirmation, and Guest Portal query arguments
	 * when WPML builds language switcher URLs (via `icl_ls_languages`).
	 *
	 * Never forwards PII (email/name/phone/notes) or payment secrets, and never
	 * overwrites parameters already present on a switcher URL (e.g. via WPML's
	 * native "Preserve URL arguments" setting).
	 *
	 * @param mixed $languages Language switcher array passed by WPML.
	 * @return mixed Filtered language switcher array.
	 */
	public static function preserve_wpml_switcher_query_args( mixed $languages ): mixed {
		if ( self::$preserving_wpml_args || ! is_array( $languages ) || array() === $languages ) {
			return $languages;
		}
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return $languages;
		}

		self::$preserving_wpml_args = true;
		try {
			$preserved = array();

			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only URL query propagation for WPML language switcher.
			$has_booking_context = isset( $_GET['check_in'] )
				|| isset( $_GET['check_out'] )
				|| isset( $_GET['room_id'] )
				|| isset( $_GET['type_id'] )
				|| isset( $_GET['mhbo_auto_search'] )
				|| isset( $_GET['mhbo_auto_book'] );

			if ( $has_booking_context ) {
				foreach ( array( 'check_in', 'check_out' ) as $date_key ) {
					if ( isset( $_GET[ $date_key ] ) && is_scalar( $_GET[ $date_key ] ) ) {
						$date_val = sanitize_text_field( wp_unslash( (string) $_GET[ $date_key ] ) );
						if ( 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_val ) ) {
							$preserved[ $date_key ] = $date_val;
						}
					}
				}

				foreach ( array( 'guests', 'children', 'room_id', 'type_id', 'mhbo_auto_search', 'mhbo_auto_book', 'mhbo_early_checkin', 'mhbo_late_checkout' ) as $int_key ) {
					if ( isset( $_GET[ $int_key ] ) && is_scalar( $_GET[ $int_key ] ) ) {
						$int_val = absint( wp_unslash( (string) $_GET[ $int_key ] ) );
						if ( $int_val > 0 || 'children' === $int_key ) {
							$preserved[ $int_key ] = (string) $int_val;
						}
					}
				}

				if ( isset( $_GET['mhbo_nonce'] ) && is_scalar( $_GET['mhbo_nonce'] ) ) {
					$nonce_val = sanitize_key( wp_unslash( (string) $_GET['mhbo_nonce'] ) );
					if ( '' !== $nonce_val ) {
						$preserved['mhbo_nonce'] = $nonce_val;
					}
				}

				if ( isset( $_GET['child_ages'] ) && is_array( $_GET['child_ages'] ) ) {
					$raw_ages = map_deep( wp_unslash( $_GET['child_ages'] ), 'sanitize_text_field' );
					$ages     = array();
					foreach ( $raw_ages as $age ) {
						if ( is_scalar( $age ) ) {
							$ages[] = absint( (string) $age );
						}
					}
					if ( array() !== $ages ) {
						$preserved['child_ages'] = $ages;
					}
				}
			}

			// Booking confirmation page query args.
			if ( isset( $_GET['mhbo_success'] ) && is_scalar( $_GET['mhbo_success'] ) ) {
				$preserved['mhbo_success'] = sanitize_key( wp_unslash( (string) $_GET['mhbo_success'] ) );
				foreach ( array( 'mhbo_success_nonce', 'mhbo_status' ) as $key_arg ) {
					if ( isset( $_GET[ $key_arg ] ) && is_scalar( $_GET[ $key_arg ] ) ) {
						$val = sanitize_key( wp_unslash( (string) $_GET[ $key_arg ] ) );
						if ( '' !== $val ) {
							$preserved[ $key_arg ] = $val;
						}
					}
				}
				if ( isset( $_GET['booking_id'] ) && is_scalar( $_GET['booking_id'] ) ) {
					$bk_id = absint( wp_unslash( (string) $_GET['booking_id'] ) );
					if ( $bk_id > 0 ) {
						$preserved['booking_id'] = (string) $bk_id;
					}
				}
				if ( isset( $_GET['reference'] ) && is_scalar( $_GET['reference'] ) ) {
					$ref_val = sanitize_text_field( wp_unslash( (string) $_GET['reference'] ) );
					if ( '' !== $ref_val ) {
						$preserved['reference'] = $ref_val;
					}
				}
			}

			// Guest Portal lookup token (booking_token always safe; generic `token` only on the portal page).
			if ( isset( $_GET['booking_token'] ) && is_scalar( $_GET['booking_token'] ) ) {
				$bt_val = sanitize_text_field( wp_unslash( (string) $_GET['booking_token'] ) );
				if ( '' !== $bt_val ) {
					$preserved['booking_token'] = $bt_val;
				}
			} elseif ( isset( $_GET['token'] ) && is_scalar( $_GET['token'] ) ) {
				$portal_page_id = (int) get_option( 'mhbo_guest_portal_page', 0 );
				$queried_id     = function_exists( 'get_queried_object_id' ) ? (int) get_queried_object_id() : 0;
				$is_portal_page = false;
				if ( $portal_page_id > 0 && $queried_id > 0 ) {
					if ( $queried_id === $portal_page_id ) {
						$is_portal_page = true;
					} elseif ( function_exists( 'has_filter' ) && has_filter( 'wpml_object_id' ) ) {
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML API hook (omits explicit lang so WPML never re-enters wpml_active_languages / icl_ls_languages).
						$translated_portal_id = (int) apply_filters( 'wpml_object_id', $portal_page_id, 'page', true );
						$is_portal_page       = ( $translated_portal_id > 0 && $queried_id === $translated_portal_id );
					}
				}
				if ( ! $is_portal_page && $queried_id > 0 && function_exists( 'get_post' ) ) {
					$queried_post = get_post( $queried_id );
					if ( $queried_post instanceof \WP_Post && str_contains( $queried_post->post_content, 'mhbo_guest_portal' ) ) {
						$is_portal_page = true;
					}
				}
				if ( $is_portal_page ) {
					$tok_val = sanitize_text_field( wp_unslash( (string) $_GET['token'] ) );
					if ( '' !== $tok_val ) {
						$preserved['token'] = $tok_val;
					}
				}
			}

// phpcs:enable WordPress.Security.NonceVerification.Recommended

			if ( array() === $preserved ) {
				return $languages;
			}

			foreach ( $languages as $code => $lang_data ) {
				if ( ! is_array( $lang_data ) || ! isset( $lang_data['url'] ) || ! is_string( $lang_data['url'] ) || '' === $lang_data['url'] ) {
					continue;
				}
				$existing_query = wp_parse_url( $lang_data['url'], PHP_URL_QUERY );
				$existing_args  = array();
				if ( is_string( $existing_query ) && '' !== $existing_query ) {
					parse_str( $existing_query, $existing_args );
				}
				$args_to_add = array();
				foreach ( $preserved as $p_key => $p_val ) {
					if ( ! array_key_exists( $p_key, $existing_args ) ) {
						$args_to_add[ $p_key ] = $p_val;
					}
				}
				if ( array() !== $args_to_add ) {
					$languages[ $code ]['url'] = add_query_arg( $args_to_add, $lang_data['url'] );
				}
			}

			return $languages;
		} finally {
			self::$preserving_wpml_args = false;
		}
	}

	/**
	 * Declare the MHBO room type String Package kind to WPML.
	 *
	 * @param mixed $kinds Existing WPML string package kinds.
	 * @return array<string, mixed>
	 */
	public static function filter_wpml_active_string_package_kinds( mixed $kinds ): array {
		$map                                           = is_array( $kinds ) ? $kinds : array();
		$map[ self::WPML_ROOM_TYPE_PACKAGE_KIND_SLUG ] = array(
			'title'  => self::WPML_ROOM_TYPE_PACKAGE_KIND,
			'plural' => 'Modern Hotel Booking Room Types',
			'slug'   => self::WPML_ROOM_TYPE_PACKAGE_KIND_SLUG,
		);
		
		return $map;
	}

	/**
	 * Resolve the active WPML locale (BCP-47 tag, e.g. "de-DE") via modern WPML filters
	 * without relying on deprecated ICL_LANGUAGE_CODE constants.
	 *
	 * Returns empty string when WPML is not active.
	 *
	 * @return string
	 */
	public static function get_wpml_current_locale(): string {
		if ( 'wpml' !== self::detect_plugin() ) {
			return '';
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML hook
		$lang = apply_filters( 'wpml_current_language', null );
		if ( ! is_string( $lang ) || '' === $lang || 'all' === strtolower( $lang ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML hook
			$lang = apply_filters( 'wpml_default_language', null );
		}
		if ( ! is_string( $lang ) || '' === $lang ) {
			return '';
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML hook
		$langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
		if ( is_array( $langs ) && isset( $langs[ $lang ] ) && is_array( $langs[ $lang ] ) && ! empty( $langs[ $lang ]['default_locale'] ) && is_string( $langs[ $lang ]['default_locale'] ) ) {
			return str_replace( '_', '-', $langs[ $lang ]['default_locale'] );
		}

		return $lang;
	}

	/**
	 * Register MHBO custom post types as localizable with Bogo.
	 *
	 * @param mixed $post_types Existing localizable post types.
	 * @return array<int, string>
	 */
	public static function filter_bogo_localizable_post_types( mixed $post_types ): array {
		$types = is_array( $post_types ) ? array_values( array_map( 'strval', $post_types ) ) : array( 'post', 'page' );
		if ( ! in_array( 'mhbo_email_template', $types, true ) ) {
			$types[] = 'mhbo_email_template';
		}
		return $types;
	}

	/**
	 * Check if we are currently serving a public frontend request.
	 *
	 * @return bool
	 */
	public static function is_frontend_request(): bool {
		if ( wp_doing_ajax() ) {
			$referer = wp_get_referer();
			return $referer && ! str_contains( (string) $referer, '/wp-admin/' );
		}

		if ( isset( $_SERVER['REQUEST_URI'] ) ) {
			$route        = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
			$is_mhbo_rest = str_contains( $route, '/wp-json/mhbo/' )
				|| str_contains( $route, '/wp-json/modern-hotel-booking/' )
				|| str_contains( $route, '?rest_route=/mhbo/' )
				|| str_contains( $route, '?rest_route=/modern-hotel-booking/' );
			if ( $is_mhbo_rest ) {
				return ! str_contains( $route, '/admin/' );
			}
		}

		return ! is_admin();
	}

	/**
	 * Filter plugin translations to prevent blank strings.
	 *
	 * If a translation is found to be empty or just whitespace in the .mo file,
	 * WP returns it as is. We force it to fallback to the original English string.
	 *
	 * @param mixed $translated Translated string.
	 * @param mixed $text       Original text.
	 * @param mixed $domain     Text domain.
	 * @return string
	 */
	public static function filter_gettext( mixed $translated, mixed $text = '', mixed $domain = '' ): string {
		unset( $domain );
		$text_str       = is_string( $text ) ? $text : '';
		$translated_str = is_string( $translated ) ? $translated : '';
		if ( '' === trim( $translated_str ) ) {
			return $text_str;
		}

		// If a forced frontend locale is active and we're on the public frontend,
		// ensure the original (English) string is returned when en_US is forced.
		// This guards against the .mo file being loaded before our plugin_locale filter.
		if ( self::is_frontend_request() ) {
			// Cache the option value per-request for performance (gettext fires hundreds of times).
			static $forced_locale = null;
			$forced_locale ??= (string) get_option( 'mhbo_force_frontend_locale', '' );
			if ( 'en_US' === $forced_locale ) {
				return $text_str;
			}
		}

		return $translated_str;
	}

	/**
	 * Force the plugin locale on the public frontend when a specific language is configured.
	 *
	 * Hooked to the `plugin_locale` filter. Only applies to our text domain and only on
	 * non-admin requests. When left blank (default), existing behaviour is preserved.
	 *
	 * @param mixed $locale The determined locale.
	 * @param mixed $domain The text domain.
	 * @return string
	 */
	public static function maybe_force_site_locale( mixed $locale, mixed $domain = '' ): string {
		$locale_str = is_string( $locale ) ? $locale : 'en_US';
		if ( 'modern-hotel-booking' !== $domain ) {
			return $locale_str;
		}

		// 1. Dynamic REST API override passed from JS (e.g. Polylang/WPML modal requests)
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw_mhbo_locale = isset( $_REQUEST['mhbo_locale'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['mhbo_locale'] ) ) : '';
		$mhbo_locale     = self::normalize_locale_code( $raw_mhbo_locale );
		if ( '' !== $mhbo_locale && self::is_frontend_request() ) {
			return $mhbo_locale;
		}

		// 2. Static admin option override
		$forced = (string) get_option( 'mhbo_force_frontend_locale', '' );
		if ( '' === $forced ) {
			return $locale_str; // Disabled — preserve default WP behaviour.
		}

		// Only override on the public frontend (not wp-admin, not AJAX, not REST).
		if ( ! self::is_frontend_request() ) {
			return $locale_str;
		}

		return $forced;
	}

	/**
	 * Get the list of locales supported by the plugin's translation files.
	 *
	 * Returns an associative array of locale code => native name.
	 * Used by the Settings dropdown for the "Force Frontend Language" option.
	 *
	 * @return array<string, string>
	 */
	public static function get_supported_locales(): array {
		return array(
			'en_US' => 'English',
			'cs_CZ' => 'Čeština',
			'da_DK' => 'Dansk',
			'de_DE' => 'Deutsch',
			'el'    => 'Ελληνικά',
			'es_ES' => 'Español',
			'fr_FR' => 'Français',
			'hu_HU' => 'Magyar',
			'it_IT' => 'Italiano',
			'nb_NO' => 'Norsk Bokmål',
			'nl_NL' => 'Nederlands',
			'pl_PL' => 'Polski',
			'pt_BR' => 'Português (Brasil)',
			'ro_RO' => 'Română',
			'ru_RU' => 'Русский',
			'sv_SE' => 'Svenska',
		);
	}

	/**
	 * Detect which multilingual plugin is active.
	 *
	 * @return string 'qtranslate'|'wpml'|'polylang'|'bogo'|'none'
	 */
	public static function detect_plugin(): string {
		$filtered = apply_filters( 'mhbo_i18n_detected_plugin', null );
		if ( is_string( $filtered ) && in_array( $filtered, array( 'qtranslate', 'wpml', 'polylang', 'bogo', 'none' ), true ) ) {
			return $filtered;
		}
		if ( defined( 'QTX_VERSION' ) || function_exists( 'qtranxf_getLanguage' ) ) {
			return 'qtranslate';
		}
		// Check Polylang BEFORE WPML — Polylang Pro ships a WPML compatibility
		// layer that defines ICL_SITEPRESS_VERSION, which would cause
		// misdetection if the WPML check came first.
		if ( function_exists( 'pll_current_language' ) || defined( 'POLYLANG_VERSION' ) ) {
			return 'polylang';
		}
		if ( defined( 'ICL_SITEPRESS_VERSION' ) || class_exists( 'SitePress' ) ) {
			return 'wpml';
		}
		if ( defined( 'BOGO_VERSION' ) || function_exists( 'bogo_get_post_translations' ) ) {
			return 'bogo';
		}
		return 'none';
	}

	/**
	 * Helper to get the 2-letter locale code.
	 *
	 * @return string
	 */
	private static function locale_code(): string {
		if ( self::is_frontend_request() ) {
			$forced = (string) get_option( 'mhbo_force_frontend_locale', '' );
			if ( '' !== $forced ) {
				return substr( $forced, 0, 2 );
			}
		}
		return substr( get_locale(), 0, 2 );
	}

	/**
	 * Get current front-end/admin language code (2-letter).
	 *
	 * @return string
	 */
	public static function get_current_language(): string {
		// REST/AJAX language override (set by endpoints that receive a `lang` param).
		if ( null !== self::$language_override && '' !== self::$language_override ) {
			return self::$language_override;
		}

		// Handle admin side language selection via URL param (e.g., ?lang=ro).
		// Ignore WPML's ?lang=all switcher state so queries/renders never treat 'all' as a language.
		// Uses filter_input() to avoid nonce-verification warnings — this is a
		// read-only display parameter that does not change state.
		$lang_param = filter_input( INPUT_GET, 'lang', FILTER_SANITIZE_FULL_SPECIAL_CHARS );
		if ( is_admin() && '' !== (string) $lang_param ) {
			$sanitized_lang = sanitize_key( (string) $lang_param );
			if ( '' !== $sanitized_lang && 'all' !== strtolower( $sanitized_lang ) ) {
				return $sanitized_lang;
			}
		}

		switch ( self::detect_plugin() ) {
			case 'qtranslate':
				return function_exists( 'qtranxf_getLanguage' ) ? call_user_func( 'qtranxf_getLanguage' ) : self::locale_code();
			case 'wpml':
				$wpml_lang = apply_filters( 'wpml_current_language', self::locale_code() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML hook
				if ( is_string( $wpml_lang ) && '' !== $wpml_lang && 'all' !== strtolower( $wpml_lang ) ) {
					return $wpml_lang;
				}
				$default_lang = self::get_default_language();
				return ( '' !== $default_lang && 'all' !== strtolower( $default_lang ) ) ? $default_lang : self::locale_code();
			case 'polylang':
				$lang = function_exists( 'pll_current_language' ) ? call_user_func( 'pll_current_language' ) : self::locale_code();
				return $lang ?: self::locale_code();
			case 'bogo':
				if ( function_exists( 'bogo_get_current_locale' ) ) {
					$bogo_loc = (string) call_user_func( 'bogo_get_current_locale' );
					if ( function_exists( 'bogo_language_slug' ) ) {
						return (string) call_user_func( 'bogo_language_slug', $bogo_loc );
					}
					return substr( $bogo_loc, 0, 2 );
				}
				return substr( get_locale(), 0, 2 );
			default:
				return self::locale_code();
		}
	}

	/**
	 * Get default site language code.
	 *
	 * @return string
	 */
	public static function get_default_language(): string {
		switch ( self::detect_plugin() ) {
			case 'qtranslate':
				$qtranslate_config = self::get_q_config();
				return $qtranslate_config['default_language'] ?? 'en';
			case 'wpml':
				return apply_filters( 'wpml_default_language', 'en' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML hook
			case 'polylang':
				$pll_default = function_exists( 'pll_default_language' ) ? call_user_func( 'pll_default_language' ) : false;
				return is_string( $pll_default ) && '' !== $pll_default ? $pll_default : 'en';
			case 'bogo':
				$default_locale = get_option( 'WPLANG', 'en_US' );
				return substr( (string) ( $default_locale ?: 'en_US' ), 0, 2 );
			default:
				return 'en';
		}
	}

	/**
	 * Get all available languages as an array of 2-letter codes.
	 *
	 * @return string[]
	 */
	public static function get_available_languages(): array {
		switch ( self::detect_plugin() ) {
			case 'qtranslate':
				$qtranslate_config = self::get_q_config();
				return $qtranslate_config['enabled_languages'] ?? array( self::locale_code() );

			case 'wpml':
				$langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML hook
				return is_array( $langs ) ? array_keys( $langs ) : array( self::locale_code() );

			case 'polylang':
				if ( function_exists( 'pll_languages_list' ) ) {
					$list = call_user_func( 'pll_languages_list', array( 'fields' => 'slug' ) );
					return array() !== $list ? $list : array( self::locale_code() );
				}
				return array( self::locale_code() );

			case 'bogo':
				if ( function_exists( 'bogo_available_languages' ) ) {
					$bogo_langs = (array) call_user_func( 'bogo_available_languages' );
					$slugs      = array();
					foreach ( $bogo_langs as $key => $val ) {
						// Bogo returns [ 'en_US' => 'English (United States)', ... ] (locale is the array key),
						// while custom filters may return a flat list of locale strings.
						$loc  = ( is_string( $key ) && 1 === preg_match( '/^[a-z]{2,3}(?:_[A-Z]{2})?$/', $key ) )
							? $key
							: ( is_scalar( $val ) ? (string) $val : '' );
						$slug = '';
						if ( '' !== $loc ) {
							$slug = function_exists( 'bogo_language_slug' ) ? (string) call_user_func( 'bogo_language_slug', $loc ) : substr( $loc, 0, 2 );
						}
						$slug = strtolower( trim( $slug ) );
						if ( '' !== $slug && 1 === preg_match( '/^[a-z]{2,3}$/', $slug ) ) {
							$slugs[] = $slug;
						}
					}
					return array() !== $slugs ? array_values( array_unique( $slugs ) ) : array( self::locale_code() );
				}
				return array( self::locale_code() );

			default:
				$langs = array_unique( array( 'en', self::locale_code() ) );
				return (array) apply_filters( 'mhbo_i18n_get_available_languages', array_values( $langs ) );
		}
	}

	/**
	 * Get native language name for a code.
	 *
	 * @param string $code 2-letter code.
	 * @return string
	 */
	public static function get_language_name( string $code ): string {
		$names = array(
			'en' => 'English',
			'ro' => 'Română',
			'fr' => 'Français',
			'de' => 'Deutsch',
			'it' => 'Italiano',
			'es' => 'Español',
			'bg' => 'Български',
			'pl' => 'Polski',
			'hu' => 'Magyar',
			'cs' => 'Čeština',
			'sk' => 'Slovenčina',
			'da' => 'Dansk',
			'sv' => 'Svenska',
			'fi' => 'Suomi',
			'el' => 'Ελληνικά',
			'lo' => 'ລາວ',
			'nl' => 'Nederlands',
			'pt' => 'Português',
			'nb' => 'Norsk Bokmål',
			'no' => 'Norsk',
			'ru' => 'Русский',
		);
		return $names[ $code ] ?? strtoupper( $code );
	}

	/**
	 * Get qTranslate-XT configuration (third-party global).
	 *
	 * @return array<string, mixed>
	 */
	private static function get_q_config(): array {
		// Use $GLOBALS to avoid WP repo scanner false-positives for unprefixed globals (this belongs to qTranslate)
		return $GLOBALS['q_config'] ?? array();
	}

	/**
     * Decode a multilingual string.
     * Format: [:en]Hello[:ro]Salut[:]
     *
     * @param mixed       $text The value to decode.
     * @param string|null $lang Optional language code.
     * @param bool        $fallback Whether to fallback to other languages if requested is missing.
     */
    public static function decode( mixed $text, ?string $lang = null, bool $fallback = true ): ?string {
		if ( $text === '' || ! is_string( $text ) ) {
			return is_scalar( $text ) ? (string) $text : null;
		}

		if ( ! $lang ) {
			$lang = self::get_current_language();
		}

		// qTranslate style parsing - leverage native function if available (only if fallback is enabled).
		// Pass $show_available = false so missing translations never inject HTML notice banners.
		if ( $fallback ) {
			if ( function_exists( 'qtranxf_use' ) ) {
				return (string) \call_user_func( 'qtranxf_use', $lang, $text, false );
			}
			if ( function_exists( 'qtrans_use' ) ) {
				return (string) \call_user_func( 'qtrans_use', $lang, $text, false );
			}
		}

		// Normalize qTranslate HTML comments syntax <!--:en-->...<!--:--> into standard [:en]...[:]
		if ( str_contains( $text, '<!--:' ) ) {
			$text = preg_replace( '/<!--:([a-z]{2}(?:[_-][a-z]{2})?)-->/i', '[:$1]', $text );
			$text = str_replace( '<!--:-->', '[:]', (string) $text );
		}

		// Normalize qTranslate curly braces syntax {:en}...{:} into standard [:en]...[:]
		if ( str_contains( $text, '{:' ) ) {
			$text = preg_replace( '/\{:([a-z]{2}(?:[_-][a-z]{2})?)\}/i', '[:$1]', $text );
			$text = str_replace( '{:}', '[:]', (string) $text );
		}

		// Detect if this is a plain string (no multilingual tags)
		$is_plain = ! str_contains( $text, '[:' );

		// Handle plain strings on multilingual sites
		if ( $is_plain && 'none' !== self::detect_plugin() && ! $fallback ) {
			return trim( $text );
		}

		// Manual parsing fallback for single-language strings or when fallback is allowed
		if ( $is_plain ) {
			return $text;
		}

		// qTranslate style parsing
		$blocks = preg_split( '/\[:([a-z]{2}(?:[_-][a-z]{2})?)\]/i', $text, -1, PREG_SPLIT_DELIM_CAPTURE );

		$block_count = is_array( $blocks ) ? count( $blocks ) : 0;
		if ( $block_count < 3 ) {
			return $text;
		}

		// Build a map of languages to content
		$map = array();
		for ( $i = 1; $i < $block_count; $i += 2 ) {
			if ( isset( $blocks[ $i + 1 ] ) ) {
				$lang_key = strtolower( $blocks[ $i ] );
				$content  = $blocks[ $i + 1 ];

				$content = preg_replace( '/\[:\]\s*$/', '', $content ) ?? $content;

				$map[ $lang_key ] = $content;
			}
		}

		// Normalize requested language
		$lang       = strtolower( $lang );
		$lang_short = substr( $lang, 0, 2 );

		// 1. Try exact match
		if ( isset( $map[ $lang ] ) && '' !== $map[ $lang ] ) {
			return $map[ $lang ];
		}

		// 2. Try short code match (e.g. 'en' for 'en_US')
		if ( isset( $map[ $lang_short ] ) && '' !== $map[ $lang_short ] ) {
			return $map[ $lang_short ];
		}

		// 3. Fallback logic (WP 7.0+ Future-Proofing)
		if ( $fallback ) {
			$default       = strtolower( self::get_default_language() );
			$default_short = substr( $default, 0, 2 );

			// Try site default (full then short)
			if ( isset( $map[ $default ] ) ) {
				return apply_filters( 'mhbo_i18n_decode', $map[ $default ], $text, $lang );
			}
			if ( isset( $map[ $default_short ] ) ) {
				return apply_filters( 'mhbo_i18n_decode', $map[ $default_short ], $text, $lang );
			}

			// Fallback to English (Global Standard)
			if ( isset( $map['en'] ) ) {
				return apply_filters( 'mhbo_i18n_decode', $map['en'], $text, $lang );
			}

			// Final fallback to any first available non-empty translation
			foreach ( $map as $val ) {
				if ( '' !== $val ) {
					return apply_filters( 'mhbo_i18n_decode', $val, $text, $lang );
				}
			}
		}

		// 4. Last resort: strip qTranslate tags and return result
		$result = preg_replace( '/\[:([a-z]{2}(?:_[a-z]{2})?)\]/i', '', $text );
		$result = str_replace( '[:]', '', (string) $result );

		return apply_filters( 'mhbo_i18n_decode', trim( (string) $result ) ?: $text, $text, $lang );
	}

	/**
	 * Encode an array of [lang => text] into a multilingual string.
	 *
	 * @param mixed $values The values to encode (typically an associative array).
	 * @return string The encoded multilingual string.
	 */
	public static function encode( mixed $values ): string {
		if ( ! is_array( $values ) ) {
			return is_scalar( $values ) ? (string) $values : '';
		}
		$out = '';
		foreach ( $values as $lang => $text ) {
			$lang_key = sanitize_key( (string) $lang );
			if ( '' !== $lang_key && is_scalar( $text ) && '' !== (string) $text ) {
				$out .= "[:{$lang_key}]{$text}";
			}
		}
		if ( '' !== $out ) {
			$out .= '[:]';
		}
		return $out;
	}

	/**
	 * Decode an already-translated string for multilingual (qTranslate-style) support.
	 *
	 * -------------------------------------------------------------------------
	 * IMPORTANT — Do NOT use this method for gettext string extraction.
	 * Always call WordPress __() / esc_html__() etc. with LITERAL strings
	 * and a LITERAL text domain FIRST, then pass the result here when you
	 * need multilingual (qTranslate-style [:xx]) decoding.
	 *
	 * Correct usage:
	 *   $translated = __( 'Search Rooms', 'modern-hotel-booking' );
	 *   $decoded    = I18n::translate_and_decode( $translated, 'ro' );
	 *
	 * Incorrect (blocks translation parser):
	 *   $decoded = I18n::translate_and_decode( $variable );
	 * -------------------------------------------------------------------------
	 *
	 * @param string      $translated Already-translated text (from __() or similar).
	 * @param string|null $language   Optional language code for multilingual strings.
	 * @return string Decoded text.
	 */
	public static function translate_and_decode( string $translated, ?string $language = null ): string {
		// If translation is empty, return as-is
		if ( '' === $translated ) {
			return $translated;
		}

		// If the translated string contains multilingual format, decode it
		if ( str_contains( $translated, '[:' ) ) {
			$decoded = self::decode( $translated, $language );
			if ( null !== $decoded && '' !== $decoded ) {
				return $decoded;
			}
		}

		return $translated;
	}

	/**
	 * Format currency based on site settings.
	 *
	 * @param float|int|string|Money $amount The numeric amount to format.
	 * @return string The formatted currency string.
	 */
	public static function format_currency( mixed $amount, ?int $decimals_override = null ): string {
		$symbol   = (string) get_option( 'mhbo_currency_symbol', '$' );
		$position = (string) get_option( 'mhbo_currency_position', 'before' );

		// Handle arrays from legacy or malformed JSON serialization
		if ( is_array( $amount ) ) {
			if ( isset( $amount['amount_in_cents'] ) && isset( $amount['currency'] ) ) {
				$amount = Money::fromCents( $amount['amount_in_cents'], $amount['currency'] );
			} else {
				$amount = 0; // Default fallback for entirely invalid data
			}
		}

		if ( $amount instanceof Money ) {
			$formatted_res = Pricing::format_price( $amount, false, $decimals_override );
		} else {
			$formatted_res = Pricing::format_price( is_numeric( $amount ) ? (string) $amount : '0', false, $decimals_override );
		}

		return (string) apply_filters( 'mhbo_currency_format', $formatted_res, $amount, $symbol, $position );
	}

	/**
	 * Format a date string based on WP settings.
	 *
	 * @param string $date_string The date string to format (Y-m-d).
	 * @return string The localized date string.
	 */
	public static function format_date( string $date_string ): string {
		if ( '' === $date_string ) {
			return '';
		}
		return HotelTime::format_date( $date_string );
	}

/**
	 * Get a localized label for a payment method.
	 *
	 * @param string|null $method The payment method key.
	 * @return string The localized label.
	 */
	public static function get_payment_method_label( ?string $method ): string {
		if ( null === $method || '' === $method ) {
			$method = 'arrival';
		}
		return apply_filters(
			'mhbo_payment_method_label',
			match ( $method ) {
			'stripe'            => __( 'Stripe', 'modern-hotel-booking' ),
			'paypal'            => __( 'PayPal', 'modern-hotel-booking' ),
			'braintree'         => __( 'Braintree', 'modern-hotel-booking' ),
			'arrival', 'onsite' => __( 'Pay on Arrival / Manual', 'modern-hotel-booking' ),
			default             => ucfirst( $method )
			},
			$method
		);
	}

	/**
	 * Get a localized label for front-end/admin use.
	 *
	 * @param string $key The label key.
	 * @return string The localized label.
	 */
	public static function get_label( string $key ): string {
		$aliases = array(
			'msg_fill_all_fields'  => 'label_fill_all_fields',
			'msg_field_required'   => 'label_field_required',
			'msg_room_unavailable' => 'error_room_unavailable',
		);
		if ( isset( $aliases[ $key ] ) ) {
			$key = $aliases[ $key ];
		}

		// Check for database override first
		$override     = get_option( "mhbo_label_{$key}" );
		$has_override = ( false !== $override && '' !== $override && is_string( $override ) );

		// Prevent early translation loading notice in WP 6.7+ before init action.
		if ( function_exists( 'did_action' ) && ! \did_action( 'init' ) ) {
			return $has_override ? (string) $override : $key;
		}

		$labels      = self::get_all_default_labels();
		$default_val = $labels[ $key ] ?? $key;

		// Only query WPML/Polylang dynamic string translation when the admin saved a DB override.
		// Default labels already come from gettext __() with the 'modern-hotel-booking' textdomain,
		// so WPML String Translation & bundled .l10n.php/.mo packs translate them natively.
		$translated = $has_override
			? self::get_translated_string( "Label: {$key}", (string) $override, 'MHBO Frontend Labels' )
			: $default_val;

		// If translation is found and not empty, decode it (it might still be qTranslate format)
		if ( '' !== $translated ) {
			$decoded = self::decode( $translated );
			if ( null !== $decoded && '' !== $decoded ) {
				return $decoded;
			}
		}

		// Fallback to English if the result is empty
		if ( isset( $labels[ $key ] ) ) {
			return self::decode( $labels[ $key ], 'en' ) ?? $key;
		}

		return $key;
	}

	/**
	 * Shortcut for get_label().
	 *
	 * @param string $key
	 * @return string
	 */
	public static function __( string $key ): string {
		return self::get_label( $key );
	}

	/**
	 * Echo localized label.
	 *
	 * @param string $key
	 * @return void
	 */
	public static function _e( string $key ): void {
		echo wp_kses_post( self::get_label( $key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intentional raw echo; labels may contain controlled HTML; sibling esc_html_e() handles plain-text contexts.
	}

	/**
	 * Echo escaped localized label for HTML.
	 *
	 * @param string $key
	 * @return void
	 */
	public static function esc_html_e( string $key ): void {
		echo esc_html( self::get_label( $key ) );
	}

	/**
	 * Echo escaped localized label for attributes.
	 *
	 * @param string $key
	 * @return void
	 */
	public static function esc_attr_e( string $key ): void {
		echo esc_attr( self::get_label( $key ) );
	}

	/**
	 * Get all default labels in multilingual format.
	 *
	 * NOTE: Every __() call below uses a LITERAL string and the LITERAL
	 * text domain 'modern-hotel-booking' so that the WordPress translation
	 * parser can extract them. Never replace these with variables.
	 *
	 * @return array
	 */
	/**
	 * Cached default labels in memory.
	 *
	 * @var array<string, string>|null
	 */
	private static ?array $cached_default_labels = null;

	/**
	 * Get all default labels in multilingual format.
	 *
	 * Delegated to I18nLabels to avoid loading 270 KB of strings into memory on normal requests.
	 *
	 * @return array<string, string>
	 */
	public static function get_all_default_labels(): array {
		if ( null !== self::$cached_default_labels ) {
			return self::$cached_default_labels;
		}

		// Avoid premature catalog loading before init action.
		if ( function_exists( 'did_action' ) && ! \did_action( 'init' ) ) {
			return array();
		}

		self::$cached_default_labels = class_exists( I18nLabels::class ) ? I18nLabels::get_all() : array();
		return self::$cached_default_labels;
	}

	/**
	 * Get the structured translation labels catalog grouped by category and tier.
	 *
	 * @return array<string, array{
	 *     title: string,
	 *     tier: string,
	 *     icon: string,
	 *     labels: array<string, string>
	 * }>
	 */
	public static function get_labels_catalog(): array {
		return class_exists( I18nLabels::class ) ? I18nLabels::get_catalog() : array();
	}

/**
	 * Register a string for translation with WPML/Polylang.
	 *
	 * @param string $name    String name/identifier.
	 * @param string $value   String value.
	 * @param string $context Context/package name.
	 * @return void
	 */
	public static function register_string( string $name, string $value, string $context = 'Modern Hotel Booking' ): void {
		$plugin = self::detect_plugin();

		if ( 'wpml' === $plugin ) {
			do_action( 'wpml_register_single_string', $context, $name, $value ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML action
		} elseif ( 'polylang' === $plugin ) {
			if ( function_exists( 'pll_register_string' ) ) {
				call_user_func( 'pll_register_string', $name, $value, $context );
			}
		}
	}

	/**
	 * Get a translated string from WPML/Polylang
	 *
	 * @param string      $name String name/identifier
	 * @param string      $default Default value if not translated
	 * @param string      $context Context/package name
	 * @param string|null $language Language code (optional)
	 * @return string Translated string
	 */
	public static function get_translated_string( string $name, string $default = '', string $context = 'Modern Hotel Booking', ?string $language = null ): string {
		$plugin = self::detect_plugin();
        $language ??= self::get_current_language();
        if ('wpml' === $plugin) {
            $default_lang = self::get_default_language();
            $source_val   = self::decode( $default, $default_lang ) ?? $default;
            $wpml_lang    = self::resolve_wpml_language_code( $language );
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML filter
            $translated = apply_filters( 'wpml_translate_single_string', $source_val, $context, $name, $wpml_lang );
            if ( is_string( $translated ) && '' !== $translated && $translated !== $source_val ) {
                return $translated;
            }
            $decoded = self::decode( $default, $language );
            return ( null !== $decoded && '' !== $decoded ) ? $decoded : $source_val;
        }

		if ('polylang' === $plugin) {
            if ( function_exists( 'pll_translate_string' ) && '' !== $language ) {
				/** @phpstan-ignore argument.type */
				$translated = call_user_func( 'pll_translate_string', $default, $language );
				if ( is_string( $translated ) && '' !== $translated ) {
					return $translated;
				}
			}
            if ( function_exists( 'pll__' ) ) {
				$translated = call_user_func( 'pll__', $default );
				return is_string( $translated ) && '' !== $translated ? $translated : $default;
			}
        }

		$decoded = self::decode( $default, $language );
		return ( null !== $decoded && '' !== $decoded ) ? $decoded : $default;
	}

	/**
	 * Build the WPML String Package descriptor for a room type row.
	 *
	 * @param int    $type_id Room type ID.
	 * @param string $title   Optional human-readable title.
	 * @return array{kind: string, kind_slug: string, name: string, title: string, edit_link: string}
	 */
	public static function get_room_type_wpml_package( int $type_id, string $title = '' ): array {
		return array(
			'kind'      => self::WPML_ROOM_TYPE_PACKAGE_KIND,
			'kind_slug' => self::WPML_ROOM_TYPE_PACKAGE_KIND_SLUG,
			'name'      => (string) $type_id,
			'title'     => '' !== $title ? $title : sprintf( 'Room Type #%d', $type_id ),
			'edit_link' => function_exists( 'admin_url' ) ? admin_url( 'admin.php?page=mhbo-room-types&action=edit&id=' . $type_id ) : '',
		);
	}

	/**
	 * Register a room type's name and description as a WPML String Package (or Polylang string).
	 *
	 * @param int    $type_id         Room type ID.
	 * @param string $raw_name        Raw room type name (plain or qTranslate-encoded).
	 * @param string $raw_description Raw room type description (plain or qTranslate-encoded).
	 * @return void
	 */
	public static function register_room_type_strings( int $type_id, string $raw_name, string $raw_description = '' ): void {
		$plugin = self::detect_plugin();
		if ( $type_id <= 0 || ! in_array( $plugin, array( 'wpml', 'polylang' ), true ) ) {
			return;
		}

		$default_lang = self::get_default_language();
		$name         = trim( self::decode( $raw_name, $default_lang ) ?? '' );
		$desc         = trim( self::decode( $raw_description, $default_lang ) ?? '' );

		if ( 'wpml' === $plugin ) {
			$package = self::get_room_type_wpml_package( $type_id, $name );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML String Package action
			do_action( 'wpml_start_string_package_registration', $package );
			if ( '' !== $name ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML String Package action
				do_action( 'wpml_register_string', $name, 'room_type_' . $type_id . '_name', $package, sprintf( 'Room Type #%d Name', $type_id ), 'LINE' );
			}
			if ( '' !== $desc ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML String Package action
				do_action( 'wpml_register_string', $desc, 'room_type_' . $type_id . '_description', $package, sprintf( 'Room Type #%d Description', $type_id ), 'AREA' );
			}
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML String Package action
			do_action( 'wpml_delete_unused_package_strings', $package );
		} elseif ( 'polylang' === $plugin ) {
			if ( '' !== $name ) {
				self::register_string( 'room_type_' . $type_id . '_name', $name, 'MHBO Room Types' );
			}
			if ( '' !== $desc ) {
				self::register_string( 'room_type_' . $type_id . '_description', $desc, 'MHBO Room Types' );
			}
		}
	}

	/**
	 * Delete the WPML String Package associated with a deleted room type.
	 *
	 * @param int $type_id Room type ID.
	 * @return void
	 */
	public static function delete_room_type_strings( int $type_id ): void {
		if ( $type_id > 0 && 'wpml' === self::detect_plugin() ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML String Package action
			do_action( 'wpml_delete_package', (string) $type_id, self::WPML_ROOM_TYPE_PACKAGE_KIND_SLUG );
		}
	}

	/**
	 * Translate a room type field ('name' or 'description') using WPML String Packages,
	 * Polylang registered strings, or inline qTranslate tags as fallback.
	 *
	 * @param int         $type_id   Room type ID.
	 * @param string      $field     Field identifier ('name' or 'description').
	 * @param mixed       $raw_value Raw DB value.
	 * @param string|null $lang      Optional explicit target language code.
	 * @return string
	 */
	public static function translate_room_type_field( int $type_id, string $field, mixed $raw_value, ?string $lang = null ): string {
		$raw_str = is_scalar( $raw_value ) ? (string) $raw_value : '';
		if ( '' === $raw_str ) {
			return '';
		}

		$target_lang = ( null !== $lang && '' !== $lang ) ? $lang : self::get_current_language();
		$decoded     = self::decode( $raw_str, $target_lang ) ?? $raw_str;
		$plugin      = self::detect_plugin();

		if ( $type_id > 0 && 'wpml' === $plugin ) {
			$default_lang = self::get_default_language();
			$source_val   = self::decode( $raw_str, $default_lang ) ?? $raw_str;
			$package      = self::get_room_type_wpml_package( $type_id );
			$string_name  = 'room_type_' . $type_id . '_' . sanitize_key( $field );

			$wpml_target_lang = self::resolve_wpml_language_code( $target_lang );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML hook
			$prev_wpml_lang = apply_filters( 'wpml_current_language', null );
			$switched       = false;
			if ( null !== $lang && '' !== $lang && is_string( $prev_wpml_lang ) && '' !== $prev_wpml_lang && strtolower( $prev_wpml_lang ) !== strtolower( $wpml_target_lang ) ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML action
				do_action( 'wpml_switch_language', $wpml_target_lang );
				$switched = true;
			}

			try {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML String Package filter
				$translated = apply_filters( 'wpml_translate_string', $source_val, $string_name, $package );
			} finally {
				if ( $switched ) {
					// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party WPML action
					do_action( 'wpml_switch_language', $prev_wpml_lang );
				}
			}

			if ( is_string( $translated ) && '' !== $translated && $translated !== $source_val ) {
				return $translated;
			}
			return $decoded;
		}

		if ( $type_id > 0 && 'polylang' === $plugin && '' !== $decoded ) {
			$translated = self::get_translated_string( 'room_type_' . $type_id . '_' . sanitize_key( $field ), $decoded, 'MHBO Room Types', $target_lang );
			if ( '' !== $translated ) {
				return $translated;
			}
		}

		return $decoded;
	}

	/**
	 * Translate a room type field given a physical room ID (resolves type_id via versioned Cache).
	 *
	 * @param int         $room_id   Physical room ID.
	 * @param string      $field     Field identifier ('name' or 'description').
	 * @param mixed       $raw_value Raw DB value.
	 * @param string|null $lang      Optional explicit target language code.
	 * @return string
	 */
	public static function translate_room_type_field_by_room_id( int $room_id, string $field, mixed $raw_value, ?string $lang = null ): string {
		$type_id = $room_id > 0 ? Cache::get_room_type_id( $room_id ) : 0;
		return self::translate_room_type_field( $type_id, $field, $raw_value, $lang );
	}

/**
	 * Resolve a room amenity slug or raw value to its localized label via `mhbo_amenities_list`
	 * (which WPML translates natively via `admin_texts_mhbo_amenities_list`), with a safe fallback.
	 *
	 * @param mixed $raw_amenity Raw amenity slug or label.
	 * @return string
	 */
	public static function translate_amenity( mixed $raw_amenity ): string {
		if ( ! is_scalar( $raw_amenity ) ) {
			return '';
		}
		$raw_str = trim( (string) $raw_amenity );
		if ( '' === $raw_str ) {
			return '';
		}

		$slug      = sanitize_key( $raw_str );
		$amenities = get_option( 'mhbo_amenities_list', array() );
		if ( is_array( $amenities ) ) {
			$matched = null;
			if ( '' !== $slug && isset( $amenities[ $slug ] ) && is_scalar( $amenities[ $slug ] ) ) {
				$matched = trim( (string) $amenities[ $slug ] );
			} elseif ( isset( $amenities[ $raw_str ] ) && is_scalar( $amenities[ $raw_str ] ) ) {
				$matched = trim( (string) $amenities[ $raw_str ] );
			}
			if ( null !== $matched && '' !== $matched ) {
				return self::decode( $matched ) ?? $matched;
			}
		}

		$decoded = self::decode( $raw_str ) ?? $raw_str;
		return '' !== $decoded ? ucfirst( $decoded ) : ucfirst( $raw_str );
	}

	/**
	 * Register all plugin strings for translation
	 * Should be called on plugin activation or admin init
	 *
	 * @param bool $force Bypass signature throttle and re-register immediately.
	 */
	public static function register_plugin_strings( bool $force = false ): void {
		$plugin = self::detect_plugin();
		if ( ! in_array( $plugin, array( 'wpml', 'polylang' ), true ) ) {
			return;
		}

		$ver       = defined( 'MHBO_VERSION' ) ? (string) MHBO_VERSION : 'dev';
		$signature = Cache::get_version( Cache::TABLE_SETTINGS ) . '_' . Cache::get_version( Cache::TABLE_ROOM_TYPES ) . '_' . $ver . '_' . $plugin;
		if ( ! $force && get_transient( 'mhbo_i18n_strings_synced_sig' ) === $signature ) {
			return;
		}

		// Under WPML, options declared in wpml-config.xml <admin-texts> are managed automatically
		// via admin_texts_* and read through get_option(). Register them via register_string()
		// only for Polylang to avoid duplicate domains in WPML String Translation.
		if ( 'polylang' === $plugin ) {
			// Register tax-related strings
			$tax_label = get_option( 'mhbo_tax_label', 'VAT' );
			self::register_string( 'Tax Label', (string) $tax_label, 'MHBO Tax Settings' );
			$zero_rate_label = get_option( 'mhbo_tax_zero_rate_label', '' );
			if ( is_string( $zero_rate_label ) && '' !== $zero_rate_label ) {
				self::register_string( 'Tax Zero Rate Label', $zero_rate_label, 'MHBO Tax Settings' );
			}

			// Register core translatable property & AI strings when non-empty.
			$text_options = array(
				'Hotel Name'               => array( 'option' => 'mhbo_hotel_name', 'context' => 'Modern Hotel Booking' ),
				'Guest Check-in Guide'     => array( 'option' => 'mhbo_hotel_guest_instructions', 'context' => 'Modern Hotel Booking' ),
				'AI Persona Name'          => array( 'option' => 'mhbo_ai_persona_name', 'context' => 'MHBO AI Concierge' ),
				'AI Welcome Message'       => array( 'option' => 'mhbo_ai_welcome_message', 'context' => 'MHBO AI Concierge' ),

);
			foreach ( $text_options as $str_name => $meta ) {
				$opt_val = get_option( $meta['option'], '' );
				if ( is_string( $opt_val ) && '' !== $opt_val ) {
					self::register_string( $str_name, $opt_val, $meta['context'] );
				}
			}

			// Register amenities labels when present.
			$amenities = get_option( 'mhbo_amenities_list', array() );
			if ( is_array( $amenities ) ) {
				foreach ( $amenities as $am_key => $am_label ) {
					if ( is_scalar( $am_label ) && '' !== trim( (string) $am_label ) ) {
						self::register_string( 'Amenity: ' . sanitize_key( (string) $am_key ), (string) $am_label, 'MHBO Amenities' );
					}
				}
			}
		}

		// Register email template subjects and messages (All standard, admin, balance & VIP coupon statuses)
		$statuses = array(
			'pending',
			'confirmed',
			'cancelled',
			'payment',
			'stay_dates_updated',
			'cancellation_request',
			'modification_request',
			'email_updated',
			'identity_verification',
			'admin_new_booking',
			'admin_payment',
			'admin_modification_request',
			'admin_cancellation_request',
			'admin_cancellation',
			
		);
		$default_lang = self::get_default_language();
		foreach ( $statuses as $status ) {
			$subject = get_option( "mhbo_email_{$status}_subject", '' );
			if ( '' !== $subject ) {
				$reg_subject = 'wpml' === $plugin ? trim( self::decode( (string) $subject, $default_lang ) ?? '' ) : (string) $subject;
				if ( '' !== $reg_subject ) {
					self::register_string( "Email {$status} Subject", $reg_subject, 'MHBO Email Templates' );
				}
			} else {
				$default_subject_key = "email_{$status}_subject";
				$default_sub         = self::get_label( $default_subject_key );
				if ( $default_subject_key !== $default_sub && '' !== $default_sub ) {
					$reg_default_sub = 'wpml' === $plugin ? trim( self::decode( $default_sub, $default_lang ) ?? '' ) : $default_sub;
					if ( '' !== $reg_default_sub ) {
						self::register_string( "Email {$status} Subject", $reg_default_sub, 'MHBO Email Templates' );
					}
				}
			}
			$message = get_option( "mhbo_email_{$status}_message", '' );
			if ( '' !== $message ) {
				$reg_message = 'wpml' === $plugin ? trim( self::decode( (string) $message, $default_lang ) ?? '' ) : (string) $message;
				if ( '' !== $reg_message ) {
					self::register_string( "Email {$status} Message", $reg_message, 'MHBO Email Templates' );
				}
			}
		}

		$footer = get_option( 'mhbo_email_footer_text', '' );
		if ( '' !== $footer ) {
			$reg_footer = 'wpml' === $plugin ? trim( self::decode( (string) $footer, $default_lang ) ?? '' ) : (string) $footer;
			if ( '' !== $reg_footer ) {
				self::register_string( 'Email Footer Text', $reg_footer, 'MHBO Email Templates' );
			}
		}

		// Register ONLY database-overridden frontend labels under Polylang (WPML uses admin_texts_mhbo_label_*).
		global $wpdb;
		if ( 'polylang' === $plugin && $wpdb instanceof \wpdb && ! empty( $wpdb->options ) ) {
			$like_pattern = $wpdb->esc_like( 'mhbo_label_' ) . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Throttled by transient signature above.
			$label_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT option_name, option_value FROM %i WHERE option_name LIKE %s AND option_value != %s',
					$wpdb->options,
					$like_pattern,
					''
				)
			);
			if ( is_array( $label_rows ) ) {
				foreach ( $label_rows as $row ) {
					$opt_name  = (string) ( $row->option_name ?? '' );
					$opt_value = (string) ( $row->option_value ?? '' );
					if ( str_starts_with( $opt_name, 'mhbo_label_' ) && '' !== $opt_value ) {
						$label_key = substr( $opt_name, strlen( 'mhbo_label_' ) );
						self::register_string( "Label: {$label_key}", $opt_value, 'MHBO Frontend Labels' );
					}
				}
			}
		}

		// Register all room types as WPML String Packages / Polylang strings.
		if ( $wpdb instanceof \wpdb && ! empty( $wpdb->prefix ) ) {
			$rt_table = $wpdb->prefix . 'mhbo_room_types';
			if ( Cache::table_exists( $rt_table ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Throttled by transient signature above.
				$room_types = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name, description FROM %i', $rt_table ) );
				if ( is_array( $room_types ) ) {
					foreach ( $room_types as $rt ) {
						self::register_room_type_strings(
							(int) ( $rt->id ?? 0 ),
							(string) ( $rt->name ?? '' ),
							(string) ( $rt->description ?? '' )
						);
					}
				}
			}
			
		}

		set_transient( 'mhbo_i18n_strings_synced_sig', $signature, DAY_IN_SECONDS );
	}

	/**
	 * Translate a booking status slug.
	 *
	 * @param string $status The status slug.
	 * @return string The translated status.
	 */
	public static function translate_status( string $status ): string {
		switch ( $status ) {
			case 'pending':
				return self::get_label( 'status_pending' );
			case 'confirmed':
				return self::get_label( 'status_confirmed' );
			case 'pending_payment':
				return self::get_label( 'status_pending_payment' );
			case 'checked_in':
				return self::get_label( 'status_checked_in' );
			case 'checked_out':
				return self::get_label( 'status_checked_out' );
			case 'cancelled':
				return self::get_label( 'status_cancelled' );
			case 'deposit_paid':
			case 'status_deposit_paid':
				$dep_lbl = __( 'Deposit Paid', 'modern-hotel-booking' );
				
				return $dep_lbl;
			case 'partially_paid':
			case 'partial':
				return self::get_label( 'label_status_partially_paid' );
			case 'completed':
			case 'paid':
				return self::get_label( 'status_completed' );
			case 'no_show':
				return self::get_label( 'status_no_show' );
			case 'refunded':
				return self::get_label( 'status_refunded' );
			case 'failed':
				return self::get_label( 'status_failed' );
			default:
				$key   = "status_{$status}";
				$label = self::get_label( $key );
				return $label !== $key ? $label : ucwords( str_replace( '_', ' ', $status ) );
		}
	}

	/**
	 * Translate a payment method slug.
	 *
	 * @param string $method The payment method slug.
	 * @return string The translated payment method.
	 */
	public static function translate_payment_method( string $method ): string {
		$stripe_lbl    = __( 'Credit Card (Stripe)', 'modern-hotel-booking' );
		$paypal_lbl    = __( 'PayPal', 'modern-hotel-booking' );
		$braintree_lbl = __( 'Credit Card / Wallet (Braintree)', 'modern-hotel-booking' );
		
		return match ($method) {
            'onsite', 'arrival' => self::get_label( 'label_pay_arrival' ),
            'stripe' => $stripe_lbl,
            'paypal' => $paypal_lbl,
            'braintree' => $braintree_lbl,
            default => ucfirst( $method ),
        };
	}

	/**
	 * Translate a payment status slug.
	 *
	 * @param string $status
	 * @return string
	 */
	public static function translate_payment_status( $status ): string {
		$dep_paid_lbl = __( 'Deposit Paid', 'modern-hotel-booking' );
		
		$overdue_lbl = __( 'Overdue', 'modern-hotel-booking' );
		$urgent_lbl  = __( 'Urgent Unpaid', 'modern-hotel-booking' );
		
		return match ( (string) $status) {
            'paid', 'completed', 'paid_full' => self::get_label( 'status_completed' ),
            'deposit_paid', 'status_deposit_paid' => $dep_paid_lbl,
            'partially_paid', 'partial' => self::get_label( 'label_status_partially_paid' ),
            'overdue' => $overdue_lbl,
            'urgent_unpaid' => $urgent_lbl,
            'processing' => self::get_label( 'status_processing' ),
            'failed' => self::get_label( 'status_failed' ),
            'refunded' => self::get_label( 'status_refunded' ),
            default => self::get_label( 'status_pending' ),
        };
	}

	/**
	 * Get the translated ID for any WordPress object (post, CPT, page, template) based on language context.
	 * Supports WPML, Polylang, and Bogo.
	 *
	 * @param int    $object_id The original object ID.
	 * @param string $type      The object type (e.g. 'page', 'mhbo_email_template', 'post').
	 * @param string $lang      Target language code (defaults to current language context).
	 * @return int The translated object ID, or the original ID.
	 */
	public static function get_translated_object_id( int $object_id, string $type = 'post', string $lang = '' ): int {
		if ( $object_id <= 0 ) {
			return 0;
		}

		if ( '' === $lang ) {
			$lang = self::get_current_language();
		}

		// 1. Polylang native
		if ( in_array( $type, array( 'term', 'category', 'post_tag', 'mhbo_room_type' ), true ) && function_exists( 'pll_get_term' ) ) {
			/** @phpstan-ignore argument.type */
			$translated_id = call_user_func( 'pll_get_term', $object_id, $lang );
			if ( $translated_id && is_numeric( $translated_id ) && (int) $translated_id > 0 ) {
				return (int) $translated_id;
			}
		} elseif ( function_exists( 'pll_get_post' ) ) {
			/** @phpstan-ignore argument.type */
			$translated_id = call_user_func( 'pll_get_post', $object_id, $lang );
			if ( $translated_id && is_numeric( $translated_id ) && (int) $translated_id > 0 ) {
				return (int) $translated_id;
			}
		}

		// 2. WPML compatibility layer
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API hook.
		if ( function_exists( 'has_filter' ) && has_filter( 'wpml_object_id' ) ) {
			$wpml_lang = self::resolve_wpml_language_code( $lang );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML API hook.
			$translated_id = apply_filters( 'wpml_object_id', $object_id, $type, true, $wpml_lang );
			if ( $translated_id && is_numeric( $translated_id ) && (int) $translated_id > 0 ) {
				return (int) $translated_id;
			}
		}

		// 3. Bogo native compatibility
		if ( function_exists( 'bogo_get_post_translations' ) ) {
			$translations = call_user_func( 'bogo_get_post_translations', $object_id );
			if ( is_array( $translations ) ) {
				$target_short = strtolower( substr( $lang, 0, 2 ) );
				if ( isset( $translations[ $lang ] ) ) {
					return (int) $translations[ $lang ]->ID;
				}
				foreach ( $translations as $locale_key => $trans_post ) {
					$key_slug = function_exists( 'bogo_language_slug' )
						? strtolower( (string) call_user_func( 'bogo_language_slug', (string) $locale_key ) )
						: strtolower( substr( (string) $locale_key, 0, 2 ) );
					if ( $key_slug === $target_short ) {
						return (int) $trans_post->ID;
					}
				}
			}
		}

		return $object_id;
	}

	/**
	 * Get the translated ID for a given WordPress Page ID based on the current language context.
	 * Supports WPML and Polylang via `wpml_object_id` filter and `pll_get_post`.
	 *
	 * @param int $page_id The original Page ID.
	 * @return int The translated Page ID, or the original if no translation is found.
	 */
	public static function get_translated_page_id( int $page_id ): int {
		if ( $page_id <= 0 ) {
			return 0;
		}

		$current_lang = self::get_current_language();

		// 0. Explicit per-language booking page setting override
		if ( $current_lang !== self::get_default_language() ) {
			$lang_specific_page = (int) get_option( 'mhbo_booking_page_' . $current_lang, 0 );
			if ( $lang_specific_page > 0 ) {
				return $lang_specific_page;
			}
		}

		return self::get_translated_object_id( $page_id, 'page', $current_lang );
	}

	/**
	 * Build Flatpickr locale data from WordPress `$wp_locale` and `start_of_week`.
	 *
	 * Ensures month and weekday names localize universally across all active WP/WPML
	 * languages without bundling 50+ Flatpickr vendor scripts. If WordPress core does
	 * not have a translated `.mo` pack loaded for a non-English language (so December
	 * is still `'December'`), weekday/month arrays are omitted so the frontend JS can
	 * synthesize localized names via `Intl.DateTimeFormat`.
	 *
	 * @return array{
	 *     firstDayOfWeek: int,
	 *     rangeSeparator: string,
	 *     weekdays?: array{shorthand: list<string>, longhand: list<string>},
	 *     months?: array{shorthand: list<string>, longhand: list<string>}
	 * }
	 */
	public static function get_flatpickr_locale_data(): array {
		$first_day = max( 0, min( 6, (int) get_option( 'start_of_week', 1 ) ) );
		$data      = array(
			'firstDayOfWeek' => $first_day,
			'rangeSeparator' => ' — ',
		);

		$wp_locale = $GLOBALS['wp_locale'] ?? null;
		if ( ! ( $wp_locale instanceof \WP_Locale ) ) {
			return $data;
		}

		$weekdays_long  = array();
		$weekdays_short = array();
		for ( $d = 0; $d < 7; $d++ ) {
			$day_name         = (string) $wp_locale->get_weekday( $d );
			$weekdays_long[]  = $day_name;
			$weekdays_short[] = (string) $wp_locale->get_weekday_abbrev( $day_name );
		}

		$months_long  = array();
		$months_short = array();
		for ( $m = 1; $m <= 12; $m++ ) {
			$m_key          = str_pad( (string) $m, 2, '0', STR_PAD_LEFT );
			$month_name     = (string) $wp_locale->get_month( $m_key );
			$months_long[]  = $month_name;
			$months_short[] = (string) $wp_locale->get_month_abbrev( $month_name );
		}

		$lang = strtolower( substr( self::get_current_language(), 0, 2 ) );
		if ( 'en' === $lang || 'December' !== ( $months_long[11] ?? 'December' ) ) {
			$data['weekdays'] = array(
				'shorthand' => $weekdays_short,
				'longhand'  => $weekdays_long,
			);
			$data['months']   = array(
				'shorthand' => $months_short,
				'longhand'  => $months_long,
			);
		}

		return $data;
	}

	/**
	 * Check if a currency code is a valid ISO-4217 code.
	 *
	 * This list includes common currencies supported by major payment processors (Stripe/PayPal).
	 *
	 * @param string $code 3-letter currency code.
	 * @return bool
	 */
	public static function is_valid_currency( string $code ): bool {
		$code        = strtoupper( trim( $code ) );
		$valid_codes = array(
			'USD',
			'EUR',
			'GBP',
			'JPY',
			'CAD',
			'AUD',
			'CHF',
			'CNY',
			'SEK',
			'NZD',
			'KRW',
			'SGD',
			'NOK',
			'MXN',
			'INR',
			'RUB',
			'ZAR',
			'TRY',
			'BRL',
			'TWD',
			'DKK',
			'PLN',
			'THB',
			'IDR',
			'HUF',
			'CZK',
			'ILS',
			'CLP',
			'PHP',
			'AED',
			'COP',
			'SAR',
			'MYR',
			'RON',
			'VND',
			'ARS',
			'EGP',
			'IRR',
			'KWD',
			'LKR',
			'UAH',
			'VEF',
			'HNL',
			'GTQ',
			'CRC',
			'DOP',
			'PEN',
			'UYU',
			'PYG',
			'BOB',
			'NIO',
			'ISK',
			'HRK',
			'BGN',
			'EEK',
			'SKK',
			'SIT',
			'CYP',
			'MTL',
			'TZS',
			'UGX',
			'KES',
			'GHS',
			'NGN',
			'ZMW',
			'MUR',
			'SCR',
			'MGA',
			'MAD',
			'TND',
			'OMR',
			'BHD',
			'JOD',
			'LBP',
			'AMD',
			'AZN',
			'GEL',
			'KZT',
			'UZS',
			'TJS',
			'KGS',
			'AFN',
			'PKR',
			'BDT',
			'NPR',
			'MVR',
			'MMK',
			'LAK',
			'KHR',
			'MOP',
			'HKD',
			'FJD',
			'XPF',
			'XAF',
			'XOF',
			'XCD',
			'ANG',
			'AWG',
			'BBD',
			'BSD',
			'BZD',
			'BMD',
			'GIP',
			'JMD',
			'KYD',
			'LRD',
			'SBD',
			'SRD',
			'TOP',
			'TTD',
			'VUV',
			'WST',
			'XDR',
		);
		return in_array( $code, $valid_codes, true );
	}
}
