<?php declare(strict_types=1);

namespace MHBO\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use MHBO\Core\Cache;
use MHBO\Core\Capabilities;
use MHBO\Core\EmailVerificationService;
use MHBO\Core\HotelTime;
use MHBO\Core\I18n;
use MHBO\Core\Tier;

/**
 * General Settings Views
 *
 * Renders the General, Custom Labels, Amenities, Shortcode Reference, and
 * Room Inventory Summary sections inside MHBO Settings.
 */
class SettingsGeneralView {

    /**
     * Render the shortcode and Gutenberg block reference card at the bottom of the General tab.
     */
    public static function render_shortcode_info(): void {
        $portal_guide_desc   = __('Lets guests check their booking, arrival info, Wi-Fi details and change requests.', 'modern-hotel-booking');
        $shortcode_dir_count = 11;
        
        $shortcode_dir_label = sprintf(
            /* translators: %d: number of available shortcodes */
            __('View all %d shortcodes →', 'modern-hotel-booking'),
            $shortcode_dir_count
        );

        $cards = array(
            array(
                'badge'     => __('Essential', 'modern-hotel-booking'),
                'title'     => __('Main Booking Form', 'modern-hotel-booking'),
                'desc'      => __('Lets guests search dates, compare available rooms and book online. Put this on your Main Booking Page.', 'modern-hotel-booking'),
                'block'     => __('Hotel: Booking Form', 'modern-hotel-booking'),
                'shortcode' => '[mhbo_booking_form]',
                'html'      => '<!-- wp:modern-hotel-booking/booking-form /-->',
                'extra'     => '',
                'link_url'  => '',
                'link_text' => '',
            ),
            array(
                'badge'     => __('Popular', 'modern-hotel-booking'),
                'title'     => __('Rooms Showcase Grid', 'modern-hotel-booking'),
                'desc'      => __('Shows all your room types in a photo grid with nightly prices, capacity badges and "Book Now" buttons.', 'modern-hotel-booking'),
                'block'     => __('Hotel: Rooms Grid', 'modern-hotel-booking'),
                'shortcode' => '[mhbo_rooms]',
                'html'      => '<!-- wp:modern-hotel-booking/rooms-grid /-->',
                'extra'     => 'columns="3" limit="6"',
                'link_url'  => '',
                'link_text' => '',
            ),
            array(
                'badge'     => __('Optional', 'modern-hotel-booking'),
                'title'     => __('Single-Room Calendar', 'modern-hotel-booking'),
                'desc'      => __('Shows live dates and daily rates for one specific room. Pick the room from the block dropdown — no ID lookup needed.', 'modern-hotel-booking'),
                'block'     => __('Hotel: Room Calendar', 'modern-hotel-booking'),
                'shortcode' => '[mhbo_room_calendar room_id="1"]',
                'html'      => '<!-- wp:modern-hotel-booking/room-calendar {"roomId":1} /-->',
                'extra'     => '',
                'link_url'  => '',
                'link_text' => '',
            ),
            array(
                'badge'     => __('Optional', 'modern-hotel-booking'),
                'title'     => __('Guest Self-Service Portal', 'modern-hotel-booking'),
                'desc'      => $portal_guide_desc,
                'block'     => __('Hotel: Guest Portal', 'modern-hotel-booking'),
                'shortcode' => '[mhbo_guest_portal]',
                'html'      => '<!-- wp:modern-hotel-booking/guest-portal /-->',
                'extra'     => '',
                'link_url'  => admin_url('admin.php?page=mhbo-settings&tab=business&subtab=shortcodes'),
                'link_text' => $shortcode_dir_label,
            ),
        );

        $ref_view_mode = SetupAssistant::get_status()['is_complete'] ? 'all' : 'essentials';
        echo '<div id="mhbo-sec-shortcodes" class="mhbo-settings-section-card mhbo-shortcode-guide-card" data-setting-tier="advanced" data-view-mode="' . esc_attr($ref_view_mode) . '">';
        echo '<div class="mhbo-settings-section-header">';
        echo '<div class="mhbo-settings-section-title-wrap">';
        echo '<div class="mhbo-settings-section-icon"><span class="dashicons dashicons-shortcode" aria-hidden="true"></span></div>';
        echo '<div>';
        echo '<h3 class="mhbo-settings-section-title">' . esc_html(I18n::get_label('setup_guide_title')) . '</h3>';
        echo '<p class="mhbo-settings-section-desc">' . esc_html(__('Use WordPress blocks (easiest) or paste a shortcode into Elementor, Divi or any page builder.', 'modern-hotel-booking')) . '</p>';
        echo '</div>';
        echo '</div>';
        echo '</div>';

        echo '<div class="mhbo-shortcode-grid">';
        foreach ( $cards as $card ) {
            echo '<div class="mhbo-shortcode-item">';
            echo '<div class="mhbo-shortcode-item-head">';
            echo '<h4 class="mhbo-shortcode-item-title">' . esc_html($card['title']) . '</h4>';
            echo '<span class="mhbo-shortcode-item-badge">' . esc_html($card['badge']) . '</span>';
            echo '</div>';
            echo '<p class="mhbo-shortcode-item-desc">' . esc_html($card['desc']) . '</p>';

            echo '<div class="mhbo-shortcode-code-row">';
            echo '<span class="mhbo-shortcode-label">' . esc_html__('Block Editor:', 'modern-hotel-booking') . '</span>';
            echo '<span class="mhbo-shortcode-block-hint">' . esc_html__('Click + → search', 'modern-hotel-booking') . ' <strong>' . esc_html($card['block']) . '</strong></span>';
            echo '</div>';

            echo '<div class="mhbo-shortcode-code-row">';
            echo '<span class="mhbo-shortcode-label">' . esc_html__('Shortcode:', 'modern-hotel-booking') . '</span>';
            echo '<code class="mhbo-shortcode-code">' . esc_html($card['shortcode']) . '</code>';
            echo '<button type="button" class="button button-small mhbo-copy-shortcode-btn" data-mhbo-copy="' . esc_attr($card['shortcode']) . '">' . esc_html__('Copy', 'modern-hotel-booking') . '</button>';
            echo '</div>';

            if ( '' !== $card['extra'] ) {
                echo '<div class="mhbo-shortcode-code-row">';
                echo '<span class="mhbo-shortcode-label">' . esc_html__('Options:', 'modern-hotel-booking') . '</span>';
                echo '<code class="mhbo-shortcode-code">' . esc_html($card['extra']) . '</code>';
                echo '</div>';
            }

            echo '<details class="mhbo-dev-code-disclosure">';
            echo '<summary>' . esc_html__('Advanced: Raw block HTML', 'modern-hotel-booking') . '</summary>';
            echo '<div class="mhbo-shortcode-code-row">';
            echo '<code class="mhbo-shortcode-code mhbo-shortcode-code-raw">' . esc_html($card['html']) . '</code>';
            echo '<button type="button" class="button button-small mhbo-copy-shortcode-btn" data-mhbo-copy="' . esc_attr($card['html']) . '">' . esc_html__('Copy', 'modern-hotel-booking') . '</button>';
            echo '</div>';
            echo '</details>';

            if ( '' !== $card['link_url'] && '' !== $card['link_text'] ) {
                echo '<div class="mhbo-shortcode-item-footer">';
                echo '<a href="' . esc_url($card['link_url']) . '">' . esc_html($card['link_text']) . '</a>';
                echo '</div>';
            }

            echo '</div>';
        }
        echo '</div>';
        echo '</div>';
    }

    /**
     * Render published page <option> items while preserving a linked draft/pending/private page.
     *
     * Prevents saving unrelated settings on the General tab from silently resetting an
     * unpublished linked page back to 0.
     *
     * @param mixed             $wp_pages             Result from get_pages().
     * @param int               $selected_id          Currently stored option page ID.
     * @param string            $selected_title       Page title from SetupAssistant::get_status().
     * @param string            $selected_status      WordPress post_status from SetupAssistant::get_status().
     * @param array<int,string> $unpublished_statuses Statuses preserved in the dropdown.
     */
    private static function render_page_select_options( mixed $wp_pages, int $selected_id, string $selected_title, string $selected_status, array $unpublished_statuses ): void {
        $selected_in_list = false;
        if ( is_array( $wp_pages ) ) {
            foreach ( $wp_pages as $wp_p ) {
                if ( ! $wp_p instanceof \WP_Post || 'publish' !== (string) $wp_p->post_status ) {
                    continue;
                }
                if ( (int) $wp_p->ID === $selected_id ) {
                    $selected_in_list = true;
                }
                printf(
                    '<option value="%d" %s>%s</option>',
                    esc_attr( (string) $wp_p->ID ),
                    selected( absint( $selected_id ), (int) $wp_p->ID, false ),
                    esc_html( (string) $wp_p->post_title )
                );
            }
        }
        if ( $selected_id > 0 && ! $selected_in_list && in_array( $selected_status, $unpublished_statuses, true ) ) {
            $status_label = match ( $selected_status ) {
                'draft'   => __( 'Draft', 'modern-hotel-booking' ),
                'pending' => __( 'Pending', 'modern-hotel-booking' ),
                'private' => __( 'Private', 'modern-hotel-booking' ),
                default   => ucfirst( $selected_status ),
            };
            $display_title = '' !== $selected_title
                ? sprintf(
                    /* translators: 1: page title, 2: post status such as Draft */
                    __( '%1$s (%2$s)', 'modern-hotel-booking' ),
                    $selected_title,
                    $status_label
                )
                : sprintf(
                    /* translators: 1: WordPress page ID, 2: post status such as Draft */
                    __( 'Page #%1$d (%2$s)', 'modern-hotel-booking' ),
                    $selected_id,
                    $status_label
                );
            printf(
                '<option value="%d" selected="selected">%s</option>',
                esc_attr( (string) $selected_id ),
                esc_html( $display_title )
            );
        }
    }

    /**
     * Render the configured rooms reference table (collapsed by default for simplicity).
     */
    public static function render_rooms_table(): void {
        $rooms = Cache::get_query( 'mhbo_settings_rooms_ref', Cache::TABLE_ROOMS );
        if ( ! is_array( $rooms ) ) {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached via Cache::set_query( ..., Cache::TABLE_ROOMS ).
            $rooms = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT r.id, r.room_number, t.name AS type_name
                     FROM %i r
                     LEFT JOIN %i t ON r.type_id = t.id
                     ORDER BY (r.room_number + 0) ASC, r.room_number ASC, r.id ASC
                     LIMIT 100',
                    $wpdb->prefix . 'mhbo_rooms',
                    $wpdb->prefix . 'mhbo_room_types'
                )
            );
            if ( is_array( $rooms ) ) {
                usort(
                    $rooms,
                    static function ( $a, $b ): int {
                        $cmp = strnatcasecmp( (string) $a->room_number, (string) $b->room_number );
                        if ( 0 !== $cmp ) {
                            return $cmp;
                        }
                        return ( (int) $a->id ) <=> ( (int) $b->id );
                    }
                );
            } else {
                $rooms = array();
            }
            Cache::set_query( 'mhbo_settings_rooms_ref', $rooms, Cache::TABLE_ROOMS, 300 );
        }

        $ref_view_mode = SetupAssistant::get_status()['is_complete'] ? 'all' : 'essentials';
        if (is_array($rooms) && array() !== $rooms) {
            echo '<div id="mhbo-sec-rooms-table" class="mhbo-settings-section-card mhbo-rooms-reference-card" data-setting-tier="advanced" data-view-mode="' . esc_attr($ref_view_mode) . '">';
            echo '<details class="mhbo-rooms-ref-details">';
            echo '<summary class="mhbo-rooms-ref-summary">';
            echo '<span class="mhbo-rooms-ref-title"><span class="dashicons dashicons-list-view" aria-hidden="true"></span> '
               . esc_html(I18n::get_label('setup_guide_your_rooms'))
               . ' (' . count($rooms) . ')</span>';
            echo '<span class="mhbo-rooms-ref-hint">' . esc_html__('Optional — expand to copy a direct calendar shortcode for any individual room', 'modern-hotel-booking') . '</span>';
            echo '</summary>';
            echo '<p class="mhbo-rooms-ref-intro">'
               . esc_html__('Only needed if you use a page builder shortcode on an individual room\'s page. Using the WordPress Block Editor? Just add the "Hotel: Room Calendar" block and pick the room from its dropdown instead.', 'modern-hotel-booking')
               . '</p>';
            echo '<div class="mhbo-table-responsive">';
            echo '<table class="widefat striped mhbo-setup-guide-table">';
            echo '<thead><tr>';
            echo '<th scope="col">' . esc_html(I18n::get_label('setup_guide_col_id')) . '</th>';
            echo '<th scope="col">' . esc_html(I18n::get_label('setup_guide_col_name')) . '</th>';
            echo '<th scope="col">' . esc_html(I18n::get_label('setup_guide_col_type')) . '</th>';
            echo '<th scope="col">' . esc_html__('Calendar Shortcode', 'modern-hotel-booking') . '</th>';
            echo '<th scope="col" class="mhbo-col-action-right">' . esc_html__('Action', 'modern-hotel-booking') . '</th>';
            echo '</tr></thead><tbody>';
            foreach ($rooms as $room) {
                $room_id   = (int) $room->id;
                $shortcode = '[mhbo_room_calendar room_id="' . $room_id . '"]';
                $edit_url  = wp_nonce_url(
                    add_query_arg(
                        array(
                            'page'   => 'mhbo-rooms',
                            'action' => 'edit',
                            'id'     => $room_id,
                        ),
                        admin_url('admin.php')
                    ),
                    'mhbo_edit_room_' . $room_id
                );
                echo '<tr>';
                echo '<td><span class="mhbo-room-id-pill">#' . esc_html( (string) $room_id) . '</span></td>';
                echo '<td><strong>' . esc_html( (string) ( $room->room_number ?? '—' )) . '</strong></td>';
                echo '<td>' . esc_html( I18n::decode($room->type_name ?? '') ?: '—') . '</td>';
                echo '<td><div class="mhbo-shortcode-code-row">';
                echo '<code class="mhbo-shortcode-code">' . esc_html($shortcode) . '</code>';
                echo '<button type="button" class="button button-small mhbo-copy-shortcode-btn" data-mhbo-copy="' . esc_attr($shortcode) . '">' . esc_html__('Copy', 'modern-hotel-booking') . '</button>';
                echo '</div></td>';
                echo '<td class="mhbo-col-action-right"><a href="' . esc_url($edit_url) . '" class="button button-small">' . esc_html__('Edit Room', 'modern-hotel-booking') . '</a></td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
            echo '</div>';
            echo '</details>';
            echo '</div>';
        } else {
            $setup_counts = SetupAssistant::get_status();
            $needs_types  = ( 0 === $setup_counts['type_count'] );
            $empty_url    = $needs_types ? admin_url('admin.php?page=mhbo-room-types') : admin_url('admin.php?page=mhbo-rooms');
            $empty_cta    = $needs_types ? __('+ Add Your First Room Type', 'modern-hotel-booking') : __('+ Add Your First Room', 'modern-hotel-booking');
            echo '<div id="mhbo-sec-rooms-table" class="mhbo-settings-section-card" data-setting-tier="advanced" data-view-mode="' . esc_attr($ref_view_mode) . '">';
            echo '<div class="mhbo-rooms-empty-box">';
            echo '<span class="dashicons dashicons-admin-home mhbo-rooms-empty-icon" aria-hidden="true"></span>';
            echo '<h4 class="mhbo-rooms-empty-title">' . esc_html__('No Rooms Added Yet', 'modern-hotel-booking') . '</h4>';
            echo '<p class="mhbo-rooms-empty-desc">' . esc_html__('Once you create your Room Types (Step 1) and add your rooms (Step 2), their ready-to-copy calendar shortcodes will appear here.', 'modern-hotel-booking') . '</p>';
            echo '<a href="' . esc_url($empty_url) . '" class="button button-primary">' . esc_html($empty_cta) . '</a>';
            echo '</div>';
            echo '</div>';
        }
    }

    /**
     * Render the Modern General Settings Tab (2026 BP).
     *
     * 9 Card-Based Architectural Sections with instant declarative Vanilla JS reactivity.
     */
    public static function render_general_tab(): void {
        // 1. Property & Stay Timing
        $tz_current = (string) get_option('mhbo_hotel_timezone', '');
        $wp_tz      = (string) get_option('timezone_string', '');
        $active_tz  = HotelTime::timezone();
        $ci_time    = (string) get_option('mhbo_checkin_time', '14:00');
        $co_time    = (string) get_option('mhbo_checkout_time', '11:00');
        
        $global_min  = (int) get_option('mhbo_global_min_stay', 0);
        $global_max  = (int) get_option('mhbo_global_max_stay', 0);

        // 2. Early Check-in & Late Check-out

// 3. Revenue & Stay Optimization

// 4. Booking Flow & Frontend Experience
        $b_page     = (int) get_option('mhbo_booking_page', 0);
        $b_url      = (string) get_option('mhbo_booking_page_url', '');
        $modal_en   = (int) get_option('mhbo_modal_enabled', 1);
        $cal_title_en        = (int) get_option('mhbo_calendar_show_title', 1);
        $cal_badge_en        = (int) get_option('mhbo_calendar_show_badge', 1);
        $book_title_en       = (int) get_option('mhbo_booking_show_title', 1);
        $book_badge_en       = (int) get_option('mhbo_booking_show_badge', 1);
        $rooms_title_en      = (int) get_option('mhbo_rooms_show_title', 1);
        $rooms_badge_en      = (int) get_option('mhbo_rooms_show_badge', 1);
        $room_cards_title_en = (int) get_option('mhbo_room_cards_show_title', 1);
        $room_cards_badge_en = (int) get_option('mhbo_room_cards_show_badge', 1);
        $portal_title_en     = (int) get_option('mhbo_portal_show_title', 1);
        $portal_badge_en     = (int) get_option('mhbo_portal_show_badge', 1);

// 5. Operational Notifications & Housekeeping
        $notif_email   = \MHBO\Core\Email::get_notification_email();
        $cc_email      = (string) get_option('mhbo_additional_notification_email', '');

// 6. Guest CRM & Intelligence
        $crm_en     = (int) get_option('mhbo_guest_crm_enabled', 0);

// 8. Currency & Formatting
        $curr_code  = (string) get_option('mhbo_currency_code', 'USD');
        $curr_sym   = (string) get_option('mhbo_currency_symbol', '$');
        $curr_pos       = (string) get_option('mhbo_currency_position', 'before');
        $price_decimals = (string) get_option('mhbo_price_decimals', '2');
        $decimals       = (int) get_option('mhbo_calendar_show_decimals', 0);
        $powered_by     = (int) get_option('mhbo_powered_by_link', 0);

        // 9. Guest Portal & Digital Compendium
        $wifi_ssid              = (string) get_option('mhbo_hotel_wifi_ssid', '');
        $wifi_pass              = (string) get_option('mhbo_hotel_wifi_password', '');
        $guest_guide            = (string) get_option('mhbo_hotel_guest_instructions', '');
        $portal_page            = (int) get_option('mhbo_guest_portal_page', 0);
        $portal_self_service_en = class_exists(\MHBO\Api\GuestPortalController::class)
            ? ( \MHBO\Api\GuestPortalController::is_self_service_enabled() ? 1 : 0 )
            : (int) get_option('mhbo_portal_self_service_enabled', 0);
        $portal_modify_mode     = class_exists(\MHBO\Api\GuestPortalController::class)
            ? \MHBO\Api\GuestPortalController::get_stored_modify_mode()
            : (string) get_option('mhbo_portal_modify_mode', 'request_only');
        if ( ! in_array($portal_modify_mode, array('request_only', 'auto_unpaid', 'disabled'), true)) {
            $portal_modify_mode = 'request_only';
        }
        $portal_cancel_mode     = class_exists(\MHBO\Api\GuestPortalController::class)
            ? \MHBO\Api\GuestPortalController::get_stored_cancel_mode()
            : (string) get_option('mhbo_portal_cancel_mode', 'request_only');
        if ( ! in_array($portal_cancel_mode, array('request_only', 'auto_unpaid', 'disabled'), true)) {
            $portal_cancel_mode = 'request_only';
        }
        $portal_uses_auto_any   = ( 'auto_unpaid' === $portal_modify_mode || 'auto_unpaid' === $portal_cancel_mode );
        $portal_uses_auto_mod   = ( 'auto_unpaid' === $portal_modify_mode );
        $cancel_lead_hours      = max(0, min(720, (int) get_option('mhbo_cancellation_lead_hours', 24)));
        $portal_max_mods        = max(0, min(20, (int) get_option('mhbo_portal_max_modifications', 2)));
        $cancel_policy_en       = (int) get_option('mhbo_cancellation_policy_enabled', 0);
        $cancel_policy_txt      = (string) get_option('mhbo_cancellation_policy', '');
        $booking_terms_en       = (int) get_option('mhbo_booking_terms_checkbox_enabled', 0);
        $terms_page_general     = absint(get_option('mhbo_terms_page', 0));
        $langs_general          = I18n::get_available_languages();
        $is_multilingual_general = count($langs_general) > 1;
        $raw_terms_text         = get_option('mhbo_label_booking_terms_checkbox_text', I18n::get_label('booking_terms_checkbox_text'));
        $gdpr_co_enabled        = false;
        $terms_page_help        = __( 'Automatically linked from the Terms checkbox when [terms_and_conditions] is used.', 'modern-hotel-booking' );

// 10. Security & System
        $proxies           = (string) get_option('mhbo_trusted_proxies', '');
        $keep_data         = (int) get_option('mhbo_save_data_on_uninstall', 1);
        $ev_enabled        = EmailVerificationService::is_enabled() ? 1 : 0;
        $ev_ttl            = EmailVerificationService::get_ttl_minutes();
        $ev_max_sends      = EmailVerificationService::get_max_sends_per_browser();
        $ev_limit_bookings = EmailVerificationService::is_booking_limit_enabled() ? 1 : 0;
        $ev_max_bookings   = EmailVerificationService::get_max_pending_bookings();
        $ev_window_hours   = EmailVerificationService::get_booking_window_hours();
        ?>

        <?php
        $setup                  = SetupAssistant::get_status();
        $guide_dismissed        = SetupAssistant::is_guide_dismissed();
        $wp_pages               = get_pages( array( 'post_status' => 'publish' ) );
        $type_count             = $setup['type_count'];
        $room_count             = $setup['room_count'];
        $company_display_name   = $setup['company_name'];
        $has_booking_shortcode  = $setup['booking_page_has_code'];
        $has_custom_booking_url = '' !== $setup['booking_page_url'];
        $is_booking_page_ready  = $setup['booking_page_ready'];
        $can_manage_rooms       = Capabilities::current_user_can(Capabilities::MANAGE_ROOMS) || Capabilities::current_user_can(Capabilities::MANAGE_SETTINGS);
        $can_publish_pages      = Capabilities::current_user_can(Capabilities::MANAGE_SETTINGS) && current_user_can('publish_pages');

        $setup_pct             = (int) round( ( $setup['completed_steps'] / max( 1, $setup['total_steps'] ) ) * 100 );
        $unpublished_statuses  = array( 'draft', 'pending', 'private' );
        $booking_is_draft      = ! $is_booking_page_ready && $b_page > 0 && $has_booking_shortcode && in_array( $setup['booking_page_status'], $unpublished_statuses, true );
        $booking_is_missing    = $b_page > 0 && ! $setup['booking_page_published'] && ! in_array( $setup['booking_page_status'], $unpublished_statuses, true );
        $portal_is_draft       = ! $setup['portal_page_ready'] && $portal_page > 0 && $setup['portal_page_has_code'] && in_array( $setup['portal_page_status'], $unpublished_statuses, true );
        $portal_is_missing     = $portal_page > 0 && ! $setup['portal_page_published'] && ! in_array( $setup['portal_page_status'], $unpublished_statuses, true );
        $found_next_step       = false;
        
        $pill_badge_text = $setup['is_complete']
            ? __('Setup Complete', 'modern-hotel-booking')
            : sprintf(
                /* translators: 1: completed setup steps, 2: total setup steps */
                __('%1$d/%2$d done', 'modern-hotel-booking'),
                $setup['completed_steps'],
                $setup['total_steps']
            );
        $banner_progress_text = $setup['is_complete']
            ? __('All 4 steps done ✓', 'modern-hotel-booking')
            : sprintf(
                /* translators: 1: completed setup steps, 2: total setup steps */
                __('%1$d of %2$d done', 'modern-hotel-booking'),
                $setup['completed_steps'],
                $setup['total_steps']
            );
        $banner_title = $setup['is_complete']
            ? __('Your Property Is Ready for Direct Bookings', 'modern-hotel-booking')
            : __('Quick Start: Get Live in 4 Simple Steps', 'modern-hotel-booking');
        $banner_subtitle = $setup['is_complete']
            ? __('All 4 setup basics are complete. Hide this guide anytime or explore optional extras below.', 'modern-hotel-booking')
            : __('Complete these 4 basics to start taking direct bookings on your site. Everything else is optional and can wait until later.', 'modern-hotel-booking');
        ?>

        <!-- Reopen Pill Wrapper (visible when guide is hidden) -->
        <div id="mhbo-guide-pill-wrapper" class="mhbo-guide-pill-wrapper<?php echo $guide_dismissed ? '' : ' is-hidden'; ?>">
            <button type="button" class="button button-secondary mhbo-guide-reopen-btn" data-mhbo-guide-scope="general">
                <span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span>
                <span><?php esc_html_e('Show Setup Guide', 'modern-hotel-booking'); ?></span>
                <span class="mhbo-badge mhbo-guide-reopen-badge"><?php echo esc_html($pill_badge_text); ?></span>
            </button>
        </div>

        <!-- Unified 4-Step Quick Start Banner -->
        <section class="mhbo-onboarding-welcome-banner<?php echo $guide_dismissed ? ' is-hidden' : ''; ?>" id="mhbo-general-onboarding-banner" aria-label="<?php esc_attr_e('Quick Start Setup Guide', 'modern-hotel-booking'); ?>">
            <div id="mhbo-setup-live-region" class="screen-reader-text" aria-live="polite" aria-atomic="true"></div>

            <div class="mhbo-onboarding-top-row">
                <div class="mhbo-onboarding-brand">
                    <span class="mhbo-onboarding-hero-icon" aria-hidden="true"><span class="dashicons dashicons-building"></span></span>
                    <div>
                        <div class="mhbo-onboarding-title-row">
                            <span id="mhbo-general-setup-progress-label" class="mhbo-dash-setup-badge"><?php echo esc_html($banner_progress_text); ?></span>
                            <h2 class="mhbo-onboarding-title"><?php echo esc_html($banner_title); ?></h2>
                        </div>
                        <p class="mhbo-onboarding-subtitle"><?php echo esc_html($banner_subtitle); ?></p>
                    </div>
                </div>
                <div class="mhbo-onboarding-header-actions">
                    <?php if ( $can_manage_rooms && ( 0 === $room_count || $setup['has_sample_data'] ) ) : ?>
                        <?php if ( $setup['has_sample_data'] ) : ?>
                            <button type="button" class="button button-secondary mhbo-sample-data-btn" data-sample-action="remove">
                                <?php esc_html_e('Remove Sample Rooms', 'modern-hotel-booking'); ?>
                            </button>
                        <?php else : ?>
                            <?php if ( $can_publish_pages && ! $is_booking_page_ready ) : ?>
                                <button type="button" class="button button-primary mhbo-sample-data-btn" data-sample-action="demo" title="<?php esc_attr_e('Loads 2 sample room types, 4 rooms, and publishes your Book Now page in 1 click', 'modern-hotel-booking'); ?>">
                                    <?php esc_html_e('Try Demo in 1 Click', 'modern-hotel-booking'); ?>
                                </button>
                            <?php endif; ?>
                            <button type="button" class="button button-secondary mhbo-sample-data-btn" data-sample-action="seed" title="<?php esc_attr_e('Adds 2 sample room types and 4 rooms you can remove in 1 click', 'modern-hotel-booking'); ?>">
                                <?php esc_html_e('Load Sample Rooms', 'modern-hotel-booking'); ?>
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                    <button type="button" class="button mhbo-onboarding-dismiss-btn" data-mhbo-guide-scope="general" title="<?php esc_attr_e('Hide this setup guide for your account (you can reopen it anytime)', 'modern-hotel-booking'); ?>">
                        <span aria-hidden="true">&times;</span> <?php esc_html_e('Hide Guide', 'modern-hotel-booking'); ?>
                    </button>
                </div>
            </div>

            <div class="mhbo-dash-setup-progress" role="progressbar" aria-labelledby="mhbo-general-setup-progress-label" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) $setup_pct ); ?>">
                <div class="mhbo-dash-setup-progress-fill" style="width: <?php echo esc_attr( (string) $setup_pct ); ?>%;"></div>
            </div>

            <?php if ( $setup['is_complete'] ) : ?>
                <?php
                $live_booking_url = '' !== $setup['booking_page_permalink']
                    ? $setup['booking_page_permalink']
                    : $setup['booking_page_url'];
                $menu_editor_url  = ( function_exists('wp_is_block_theme') && wp_is_block_theme() )
                    ? admin_url('site-editor.php?path=/navigation')
                    : admin_url('nav-menus.php');
                ?>
                <div class="mhbo-setup-completed-bar">
                    <div class="mhbo-setup-completed-chips">
                        <span class="mhbo-completed-chip">✓ <?php echo esc_html(sprintf(/* translators: %d: number of room types */ _n('%d Room Type', '%d Room Types', $type_count, 'modern-hotel-booking'), $type_count)); ?></span>
                        <span class="mhbo-completed-chip">✓ <?php echo esc_html(sprintf(/* translators: %d: number of rooms */ _n('%d Room', '%d Rooms', $room_count, 'modern-hotel-booking'), $room_count)); ?></span>
                        <span class="mhbo-completed-chip">✓ <?php esc_html_e('Property Details', 'modern-hotel-booking'); ?></span>
                        <span class="mhbo-completed-chip">✓ <?php esc_html_e('Book Now Live', 'modern-hotel-booking'); ?></span>
                    </div>
                    <div class="mhbo-setup-completed-actions">
                        <?php if ( '' !== $live_booking_url ) : ?>
                            <a href="<?php echo esc_url($live_booking_url); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary button-small">
                                <?php esc_html_e('Test Booking Page', 'modern-hotel-booking'); ?>
                                <span class="dashicons dashicons-external" aria-hidden="true"></span>
                                <span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'modern-hotel-booking'); ?></span>
                            </a>
                            <button type="button" class="button button-secondary button-small mhbo-copy-shortcode-btn" data-mhbo-copy="<?php echo esc_attr($live_booking_url); ?>">
                                <?php esc_html_e('Copy Link', 'modern-hotel-booking'); ?>
                            </button>
                        <?php endif; ?>
                        <a href="<?php echo esc_url($menu_editor_url); ?>" class="button button-secondary button-small">
                            <?php esc_html_e('Add to Site Menu', 'modern-hotel-booking'); ?>
                        </a>
                    </div>
                </div>
                <details class="mhbo-completed-steps-disclosure">
                    <summary class="mhbo-completed-steps-summary"><?php esc_html_e('Review all 4 setup steps', 'modern-hotel-booking'); ?></summary>
            <?php endif; ?>

            <!-- Unified 4-Step Action Grid -->
            <div class="mhbo-setup-steps-grid">
                <?php
                $banner_step_defs = array(
                    'room_types'    => array(
                        'num'   => 1,
                        'done'  => $type_count > 0,
                        'title' => __('Create Room Types', 'modern-hotel-booking'),
                        'desc'  => __('Set up each room category (like Standard Double or Suite) with its nightly rate and max guests. Tip: You can auto-create numbered rooms right inside the form.', 'modern-hotel-booking'),
                        'tag'   => $type_count > 0
                            ? sprintf(
                                /* translators: %d: number of room types */
                                _n('%d Type', '%d Types', $type_count, 'modern-hotel-booking'),
                                $type_count
                            )
                            : __('Step 1', 'modern-hotel-booking'),
                        'cta'   => $type_count > 0 ? __('Manage Room Types', 'modern-hotel-booking') : __('Add Room Types →', 'modern-hotel-booking'),
                        'url'   => admin_url('admin.php?page=mhbo-room-types'),
                    ),
                    'rooms'         => array(
                        'num'   => 2,
                        'done'  => $room_count > 0,
                        'title' => __('Add Your Rooms', 'modern-hotel-booking'),
                        'desc'  => __('Add the individual rooms or units guests stay in (like Room 101 or Cabin A) and pick their Room Type. Each room inherits its nightly price automatically.', 'modern-hotel-booking'),
                        'tag'   => $room_count > 0
                            ? sprintf(
                                /* translators: %d: number of rooms */
                                _n('%d Room', '%d Rooms', $room_count, 'modern-hotel-booking'),
                                $room_count
                            )
                            : __('Step 2', 'modern-hotel-booking'),
                        'cta'   => $room_count > 0 ? __('Manage Rooms', 'modern-hotel-booking') : __('Add Rooms →', 'modern-hotel-booking'),
                        'url'   => admin_url('admin.php?page=mhbo-rooms'),
                    ),
                    'business_info' => array(
                        'num'   => 3,
                        'done'  => '' !== $company_display_name,
                        'title' => __('Add Property Details', 'modern-hotel-booking'),
                        'desc'  => __('Save your property name, contact email and address so guest booking emails look right. Check your local timezone and check-in times below on this page.', 'modern-hotel-booking'),
                        'tag'   => '' !== $company_display_name ? __('Done ✓', 'modern-hotel-booking') : __('Required', 'modern-hotel-booking'),
                        'cta'   => '' !== $company_display_name ? __('Edit Property Details', 'modern-hotel-booking') : __('Add Property Details →', 'modern-hotel-booking'),
                        'url'   => admin_url('admin.php?page=mhbo-settings&tab=business'),
                    ),
                    'booking_page'  => array(
                        'num'   => 4,
                        'done'  => $is_booking_page_ready,
                        'title' => __('Publish Booking Page', 'modern-hotel-booking'),
                        'desc'  => __('Create a ready-to-use "Book Now" page and link it automatically in one click. Guests can search dates and book straight from your site — no shortcodes needed.', 'modern-hotel-booking'),
                        'tag'   => $is_booking_page_ready
                            ? __('Live ✓', 'modern-hotel-booking')
                            : ( $booking_is_draft ? __('Draft', 'modern-hotel-booking') : __('1-Click', 'modern-hotel-booking') ),
                        'cta'   => __('Choose Booking Page ↓', 'modern-hotel-booking'),
                        'url'   => '#mhbo-sec-booking-flow',
                    ),
                );
                ?>
                <?php foreach ( $banner_step_defs as $s_key => $s_def ) : ?>
                    <?php
                    $is_done    = $s_def['done'];
                    $is_current = ! $is_done && ! $found_next_step;
                    if ( $is_current ) {
                        $found_next_step = true;
                    }
                    $card_state_class = $is_done ? 'is-done' : ( $is_current ? 'is-current' : 'is-upcoming' );
                    $tag_text         = ( ! $is_done && $is_current && 'booking_page' !== $s_key )
                        ? __('Next Step', 'modern-hotel-booking')
                        : $s_def['tag'];
                    ?>
                    <div class="mhbo-setup-step-card <?php echo esc_attr($card_state_class); ?>" data-setup-step="<?php echo esc_attr($s_key); ?>">
                        <div class="mhbo-setup-step-head">
                            <span class="mhbo-setup-step-num" aria-hidden="true"><?php echo $is_done ? '✓' : esc_html( (string) $s_def['num'] ); ?></span>
                            <span class="mhbo-setup-step-tag"><?php echo esc_html($tag_text); ?></span>
                        </div>
                        <h3 class="mhbo-setup-step-title"><?php echo esc_html($s_def['title']); ?></h3>
                        <p class="mhbo-setup-step-desc"><?php echo esc_html($s_def['desc']); ?></p>
                        <div class="mhbo-setup-step-footer">
                            <?php if ( 'booking_page' === $s_key ) : ?>
                                <div class="mhbo-page-slot<?php echo $is_booking_page_ready ? ' is-ready' : ''; ?>" data-page-type="booking" data-select-id="mhbo_booking_page" data-status-id="mhbo-booking-page-status">
                                    <?php if ( $is_booking_page_ready ) : ?>
                                        <div class="mhbo-page-ready-chip" tabindex="-1">
                                            <span class="mhbo-page-ready-label">
                                                <span class="mhbo-page-ready-check" aria-hidden="true">✓</span>
                                                <span><?php esc_html_e('Book Now Ready', 'modern-hotel-booking'); ?></span>
                                            </span>
                                            <span class="mhbo-page-ready-links">
                                                <?php if ( '' !== $setup['booking_page_permalink'] ) : ?>
                                                    <a href="<?php echo esc_url($setup['booking_page_permalink']); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('View ↗', 'modern-hotel-booking'); ?></a>
                                                <?php elseif ( $has_custom_booking_url ) : ?>
                                                    <a href="<?php echo esc_url($setup['booking_page_url']); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('View ↗', 'modern-hotel-booking'); ?></a>
                                                <?php endif; ?>
                                                <?php if ( '' !== $setup['booking_page_edit_url'] ) : ?>
                                                    <span class="mhbo-page-ready-sep" aria-hidden="true">&middot;</span>
                                                    <a href="<?php echo esc_url($setup['booking_page_edit_url']); ?>"><?php esc_html_e('Edit', 'modern-hotel-booking'); ?></a>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                        <a href="#mhbo-sec-booking-flow" class="mhbo-setup-secondary-link"><?php esc_html_e('Booking Flow ↓', 'modern-hotel-booking'); ?></a>
                                    <?php elseif ( $booking_is_draft && '' !== $setup['booking_page_edit_url'] ) : ?>
                                        <div class="mhbo-page-draft-chip">
                                            <span><?php esc_html_e('Draft — Publish to go live', 'modern-hotel-booking'); ?></span>
                                            <a href="<?php echo esc_url($setup['booking_page_edit_url']); ?>"><?php esc_html_e('Edit & Publish →', 'modern-hotel-booking'); ?></a>
                                        </div>
                                        <a href="#mhbo-sec-booking-flow" class="mhbo-setup-secondary-link"><?php esc_html_e('Booking Flow ↓', 'modern-hotel-booking'); ?></a>
                                    <?php elseif ( $can_publish_pages ) : ?>
                                        <button type="button" class="button <?php echo $is_current ? 'button-primary' : 'button-secondary'; ?> mhbo-create-page-btn" data-page-type="booking" data-select-id="mhbo_booking_page" data-status-id="mhbo-booking-page-status">
                                            <?php esc_html_e('Create Booking Page', 'modern-hotel-booking'); ?>
                                        </button>
                                        <a href="#mhbo-sec-booking-flow" class="mhbo-setup-secondary-link"><?php esc_html_e('Or pick an existing page ↓', 'modern-hotel-booking'); ?></a>
                                    <?php else : ?>
                                        <a href="#mhbo-sec-booking-flow" class="button <?php echo $is_current ? 'button-primary' : 'button-secondary'; ?> mhbo-setup-step-cta">
                                            <?php esc_html_e('Choose Booking Page ↓', 'modern-hotel-booking'); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php else : ?>
                                <a href="<?php echo esc_url($s_def['url']); ?>" class="button <?php echo $is_current ? 'button-primary' : 'button-secondary'; ?> mhbo-setup-step-cta">
                                    <?php echo esc_html($s_def['cta']); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ( $setup['is_complete'] ) : ?>
                </details>
            <?php endif; ?>

            <?php if ( ! $setup['timezone_ready'] || ! $setup['payment_summary']['configured'] ) : ?>
                <div class="mhbo-dash-setup-cues">
                    <?php if ( ! $setup['timezone_ready'] ) : ?>
                        <a href="#mhbo-sec-stay-timing" class="mhbo-dash-setup-cue is-warn">
                            <span class="dashicons dashicons-clock" aria-hidden="true"></span>
                            <span>
                                <?php
                                echo esc_html(
                                    sprintf(
                                        /* translators: %s: active timezone fallback such as UTC */
                                        __('Your timezone is set to %s — pick your local property timezone so check-in dates match your location.', 'modern-hotel-booking'),
                                        $setup['active_timezone']
                                    )
                                );
                                ?>
                            </span>
                        </a>
                    <?php endif; ?>
                    <?php if ( ! $setup['payment_summary']['configured'] ) : ?>
                        <a href="<?php echo esc_url($setup['payment_summary']['url']); ?>" class="mhbo-dash-setup-cue is-warn">
                            <span class="dashicons dashicons-money-alt" aria-hidden="true"></span>
                            <span><?php esc_html_e('No payment option is turned on yet — enable Pay on Arrival, Bank Transfer, Stripe, PayPal or Braintree.', 'modern-hotel-booking'); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php
            $next_steps_guides = SetupAssistant::get_next_steps_guides($setup);
            $default_view_mode = $setup['is_complete'] ? 'all' : 'essentials';
            ?>
            <!-- Next Steps & Help Guides Hub -->
            <div id="mhbo-next-steps-guides" class="mhbo-setup-extras mhbo-next-steps-section">
                <div class="mhbo-next-steps-head">
                    <div>
                        <span class="mhbo-setup-extras-label"><?php esc_html_e('Next Steps & Help Guides', 'modern-hotel-booking'); ?></span>
                        <span class="mhbo-next-steps-sub"><?php esc_html_e('Optional ways to polish your setup — each includes an in-plugin link and step-by-step guide.', 'modern-hotel-booking'); ?></span>
                    </div>
                    <div class="mhbo-next-steps-head-links">
                        <a href="<?php echo esc_url(admin_url('admin.php?page=mhbo-bookings&action=add')); ?>" class="mhbo-setup-extra-link"><?php esc_html_e('Add Walk-in Booking', 'modern-hotel-booking'); ?></a>
                        <a href="#mhbo-sec-shortcodes" class="mhbo-setup-extra-link"><?php esc_html_e('Blocks & Shortcodes', 'modern-hotel-booking'); ?></a>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=mhbo-ai-concierge')); ?>" class="mhbo-setup-extra-link"><?php esc_html_e('AI Concierge', 'modern-hotel-booking'); ?></a>
                        <a href="<?php echo esc_url(SetupAssistant::get_docs_url()); ?>" target="_blank" rel="noopener noreferrer" class="mhbo-next-step-doc">
                            <?php esc_html_e('All Documentation', 'modern-hotel-booking'); ?>
                            <span class="dashicons dashicons-external" aria-hidden="true"></span>
                            <span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'modern-hotel-booking'); ?></span>
                        </a>
                    </div>
                </div>

                <div class="mhbo-next-steps-grid">
                    <?php foreach ( $next_steps_guides as $guide ) : ?>
                        <div class="mhbo-next-step-card" data-next-step="<?php echo esc_attr($guide['key']); ?>">
                            <div class="mhbo-next-step-card-head">
                                <span class="dashicons <?php echo esc_attr($guide['icon']); ?> mhbo-next-step-icon" aria-hidden="true"></span>
                                <h3 class="mhbo-next-step-title"><?php echo esc_html($guide['title']); ?></h3>
                                <span class="mhbo-next-step-status<?php echo $guide['status_done'] ? ' is-done' : ''; ?>"><?php echo esc_html($guide['status_label']); ?></span>
                            </div>
                            <p class="mhbo-next-step-desc"><?php echo esc_html($guide['desc']); ?></p>
                            <div class="mhbo-next-step-actions">
                                <?php if ( 'rooms_portal' === $guide['key'] ) : ?>
                                    <div class="mhbo-page-slot mhbo-page-slot-compact<?php echo $setup['rooms_page_ready'] ? ' is-ready' : ''; ?>" data-page-type="rooms">
                                        <?php if ( $setup['rooms_page_ready'] ) : ?>
                                            <div class="mhbo-page-ready-chip mhbo-page-ready-chip-compact" tabindex="-1">
                                                <span class="mhbo-page-ready-label">
                                                    <span class="mhbo-page-ready-check" aria-hidden="true">✓</span>
                                                    <span><?php esc_html_e('Our Rooms', 'modern-hotel-booking'); ?></span>
                                                </span>
                                                <span class="mhbo-page-ready-links">
                                                    <?php if ( '' !== $setup['rooms_page_permalink'] ) : ?>
                                                        <a href="<?php echo esc_url($setup['rooms_page_permalink']); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('View ↗', 'modern-hotel-booking'); ?></a>
                                                    <?php endif; ?>
                                                    <?php if ( '' !== $setup['rooms_page_edit_url'] ) : ?>
                                                        <span class="mhbo-page-ready-sep" aria-hidden="true">&middot;</span>
                                                        <a href="<?php echo esc_url($setup['rooms_page_edit_url']); ?>"><?php esc_html_e('Edit', 'modern-hotel-booking'); ?></a>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        <?php elseif ( $can_publish_pages ) : ?>
                                            <button type="button" class="button button-secondary button-small mhbo-create-page-btn" data-page-type="rooms" title="<?php esc_attr_e('Creates a photo showcase grid of all your room types', 'modern-hotel-booking'); ?>">
                                                <?php esc_html_e('+ Create "Our Rooms" Page', 'modern-hotel-booking'); ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <a href="<?php echo esc_url($guide['action_url']); ?>" class="button button-secondary button-small mhbo-next-step-primary"><?php echo esc_html($guide['action_label']); ?></a>
                                <?php else : ?>
                                    <a href="<?php echo esc_url($guide['action_url']); ?>" class="button button-secondary button-small mhbo-next-step-primary"><?php echo esc_html($guide['action_label']); ?></a>
                                <?php endif; ?>
                                <a href="<?php echo esc_url($guide['doc_url']); ?>" target="_blank" rel="noopener noreferrer" class="mhbo-next-step-doc">
                                    <?php echo esc_html($guide['doc_label']); ?>
                                    <span class="dashicons dashicons-external" aria-hidden="true"></span>
                                    <span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'modern-hotel-booking'); ?></span>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
<div class="mhbo-grow-strip">
                    <div class="mhbo-grow-strip-head">
                        <span class="mhbo-grow-strip-label"><?php esc_html_e('Grow Your Property (Optional Upgrades)', 'modern-hotel-booking'); ?></span>
                        <a href="<?php echo esc_url(Tier::get_upgrade_url()); ?>" target="_blank" rel="noopener noreferrer" class="mhbo-next-step-doc">
                            <?php esc_html_e('Compare Editions', 'modern-hotel-booking'); ?>
                            <span class="dashicons dashicons-external" aria-hidden="true"></span>
                            <span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'modern-hotel-booking'); ?></span>
                        </a>
                    </div>
                    <div class="mhbo-grow-strip-grid">
                        <div class="mhbo-grow-card">
                            <div class="mhbo-grow-card-head">
                                <strong><?php esc_html_e('Starter Edition', 'modern-hotel-booking'); ?></strong>
                                <span class="mhbo-grow-tier-badge mhbo-grow-tier-badge--starter"><?php esc_html_e('Online Payments', 'modern-hotel-booking'); ?></span>
                            </div>
                            <p><?php esc_html_e('Native Stripe (Cards, Apple Pay, Google Pay), PayPal & Braintree without WooCommerce, PDF tax invoices, split taxes & child age rates.', 'modern-hotel-booking'); ?></p>
                            <a href="<?php echo esc_url(SetupAssistant::get_docs_url('online-payments')); ?>" target="_blank" rel="noopener noreferrer" class="mhbo-next-step-doc">
                                <?php esc_html_e('Guide', 'modern-hotel-booking'); ?>
                                <span class="dashicons dashicons-external" aria-hidden="true"></span>
                                <span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'modern-hotel-booking'); ?></span>
                            </a>
                        </div>
                        <div class="mhbo-grow-card">
                            <div class="mhbo-grow-card-head">
                                <strong><?php esc_html_e('Pro Edition', 'modern-hotel-booking'); ?></strong>
                                <span class="mhbo-grow-tier-badge mhbo-grow-tier-badge--pro"><?php esc_html_e('Full PMS & Sync', 'modern-hotel-booking'); ?></span>
                            </div>
                            <p><?php esc_html_e('2-way Airbnb/Booking.com iCal sync, Live Tablet Desk, deposits & balance links, key lockbox PINs, yield pricing & analytics.', 'modern-hotel-booking'); ?></p>
                            <a href="<?php echo esc_url(SetupAssistant::get_docs_url('pro-features')); ?>" target="_blank" rel="noopener noreferrer" class="mhbo-next-step-doc">
                                <?php esc_html_e('Guide', 'modern-hotel-booking'); ?>
                                <span class="dashicons dashicons-external" aria-hidden="true"></span>
                                <span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'modern-hotel-booking'); ?></span>
                            </a>
                        </div>
                    </div>
                </div>
</div>
        </section>

        <nav class="mhbo-general-jump-nav" data-view-mode="<?php echo esc_attr($default_view_mode); ?>" aria-label="<?php esc_attr_e('General settings sections', 'modern-hotel-booking'); ?>">
            <div class="mhbo-settings-view-toggle" role="group" aria-label="<?php esc_attr_e('Settings view mode', 'modern-hotel-booking'); ?>">
                <button type="button" class="mhbo-view-mode-btn<?php echo 'essentials' === $default_view_mode ? ' is-active' : ''; ?>" data-settings-mode="essentials" aria-pressed="<?php echo 'essentials' === $default_view_mode ? 'true' : 'false'; ?>"><?php esc_html_e('Essentials', 'modern-hotel-booking'); ?></button>
                <button type="button" class="mhbo-view-mode-btn<?php echo 'all' === $default_view_mode ? ' is-active' : ''; ?>" data-settings-mode="all" aria-pressed="<?php echo 'all' === $default_view_mode ? 'true' : 'false'; ?>"><?php esc_html_e('All Settings', 'modern-hotel-booking'); ?></button>
            </div>
            <span class="mhbo-jump-nav-label"><?php esc_html_e('Jump to:', 'modern-hotel-booking'); ?></span>
            <a href="#mhbo-sec-stay-timing" class="mhbo-jump-pill is-active" data-setting-tier="essential"><?php esc_html_e('Stay Times', 'modern-hotel-booking'); ?></a>
            
            <a href="#mhbo-sec-booking-flow" class="mhbo-jump-pill" data-setting-tier="essential"><?php esc_html_e('Booking Flow', 'modern-hotel-booking'); ?></a>
            <a href="#mhbo-sec-notifications" class="mhbo-jump-pill" data-setting-tier="essential"><?php esc_html_e('Notifications', 'modern-hotel-booking'); ?></a>
            <a href="#mhbo-sec-guest-crm" class="mhbo-jump-pill" data-setting-tier="advanced"><?php esc_html_e('Guest CRM', 'modern-hotel-booking'); ?></a>
            <a href="#mhbo-sec-custom-fields" class="mhbo-jump-pill" data-setting-tier="advanced"><?php esc_html_e('Custom Fields', 'modern-hotel-booking'); ?></a>
            <a href="#mhbo-sec-currency" class="mhbo-jump-pill" data-setting-tier="essential"><?php esc_html_e('Currency', 'modern-hotel-booking'); ?></a>
            <a href="#mhbo-guest-portal-section" class="mhbo-jump-pill" data-setting-tier="advanced"><?php esc_html_e('Guest Portal', 'modern-hotel-booking'); ?></a>
            <a href="#mhbo-sec-security" class="mhbo-jump-pill" data-setting-tier="advanced"><?php esc_html_e('Security', 'modern-hotel-booking'); ?></a>
            <a href="#mhbo-sec-shortcodes" class="mhbo-jump-pill" data-setting-tier="advanced"><?php esc_html_e('Shortcodes', 'modern-hotel-booking'); ?></a>
            <a href="#mhbo-sec-rooms-table" class="mhbo-jump-pill" data-setting-tier="advanced"><?php esc_html_e('Rooms List', 'modern-hotel-booking'); ?></a>
        </nav>

        <div class="mhbo-settings-card-container" id="mhbo-general-settings-cards" data-view-mode="<?php echo esc_attr($default_view_mode); ?>" data-default-view-mode="<?php echo esc_attr($default_view_mode); ?>">

            <!-- Card 1: Property & Stay Timing -->
            <div class="mhbo-settings-section-card" id="mhbo-sec-stay-timing" data-setting-tier="essential">
                <div class="mhbo-settings-section-header">
                    <div class="mhbo-settings-section-title-wrap">
                        <div class="mhbo-settings-section-icon"><span class="dashicons dashicons-building"></span></div>
                        <div>
                            <h3 class="mhbo-settings-section-title"><?php echo esc_html(__('Property Stay Times & Timezone', 'modern-hotel-booking')); ?></h3>
                            <p class="mhbo-settings-section-desc"><?php echo esc_html(__('Define standard arrival/departure times, your property operational timezone, and booking limits.', 'modern-hotel-booking')); ?></p>
                        </div>
                    </div>
                </div>

                <div class="mhbo-settings-grid mhbo-grid-2col">
                    <div class="mhbo-form-group mhbo-span-full">
                        <label class="mhbo-form-label" for="mhbo_hotel_timezone">
                            <?php echo esc_html(__('Hotel Operational Timezone', 'modern-hotel-booking')); ?>
                        </label>
                        <select id="mhbo_hotel_timezone" name="mhbo_hotel_timezone" class="mhbo-form-input">
                            <option value="" <?php selected($tz_current, '', true); ?>>
                                <?php
                                /* translators: %s: WordPress site timezone string (e.g. UTC, Europe/London) */
                                echo esc_html(sprintf(__('— Same as WordPress site (%s) —', 'modern-hotel-booking'), $wp_tz ?: 'UTC'));
                                ?>
                            </option>
                            <?php
                            echo wp_kses(
                                wp_timezone_choice($tz_current ?: $wp_tz, get_user_locale()),
                                array(
                                    'optgroup' => array( 'label' => true ),
                                    'option'   => array(
                                        'value'    => true,
                                        'selected' => true,
                                    ),
                                )
                            );
                            ?>
                        </select>
                        <div class="mhbo-tz-live-badge">
                            <span class="mhbo-tz-live-pulse"></span>
                            <span><?php echo esc_html(__('Active Hotel Time:', 'modern-hotel-booking')); ?> <strong class="mhbo-tz-live-time" data-tz="<?php echo esc_attr($active_tz->getName()); ?>"><?php echo esc_html(HotelTime::now()->format('H:i:s T')); ?></strong></span>
                        </div>
                        <p class="mhbo-form-help"><?php echo esc_html(__('All calendar dates, pricing rules, email timestamps, housekeeping manifests, and check-in workflows operate in this timezone.', 'modern-hotel-booking')); ?></p>
                    </div>

                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_checkin_time"><?php echo esc_html(I18n::get_label('settings_label_checkin')); ?></label>
                        <input type="time" id="mhbo_checkin_time" name="mhbo_checkin_time" value="<?php echo esc_attr(HotelTime::sanitize_hhmm($ci_time, '14:00')); ?>" class="mhbo-form-input" placeholder="14:00">
                        <p class="mhbo-form-help"><?php echo esc_html(__('Standard guest check-in arrival time (24-hour HH:MM format).', 'modern-hotel-booking')); ?></p>
                    </div>

                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_checkout_time"><?php echo esc_html(I18n::get_label('settings_label_checkout')); ?></label>
                        <input type="time" id="mhbo_checkout_time" name="mhbo_checkout_time" value="<?php echo esc_attr(HotelTime::sanitize_hhmm($co_time, '11:00')); ?>" class="mhbo-form-input" placeholder="11:00">
                        <p class="mhbo-form-help"><?php echo esc_html(__('Standard guest check-out departure time (24-hour HH:MM format).', 'modern-hotel-booking')); ?></p>
                    </div>

<div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_global_min_stay"><?php echo esc_html(I18n::get_label('settings_label_global_min_nights')); ?></label>
                        <input type="number" id="mhbo_global_min_stay" name="mhbo_global_min_stay" value="<?php echo esc_attr( (string) $global_min); ?>" min="0" max="365" class="mhbo-form-input" placeholder="0">
                        <p class="mhbo-form-help"><?php echo esc_html(__('Global minimum length of stay across all rooms (0 to disable).', 'modern-hotel-booking')); ?></p>
                    </div>

                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_global_max_stay"><?php echo esc_html(I18n::get_label('settings_label_global_max_nights')); ?></label>
                        <input type="number" id="mhbo_global_max_stay" name="mhbo_global_max_stay" value="<?php echo esc_attr( (string) $global_max); ?>" min="0" max="365" class="mhbo-form-input" placeholder="0">
                        <p class="mhbo-form-help"><?php echo esc_html(__('Global maximum length of stay across all rooms (0 to disable).', 'modern-hotel-booking')); ?></p>
                    </div>

</div>
            </div>

<!-- Booking Page & Checkout Flow -->
            <div class="mhbo-settings-section-card" id="mhbo-sec-booking-flow" data-setting-tier="essential">
                <div class="mhbo-settings-section-header">
                    <div class="mhbo-settings-section-title-wrap">
                        <div class="mhbo-settings-section-icon"><span class="dashicons dashicons-desktop" aria-hidden="true"></span></div>
                        <div>
                            <h3 class="mhbo-settings-section-title"><?php echo esc_html(__('Booking Page & Checkout Flow', 'modern-hotel-booking')); ?></h3>
                            <p class="mhbo-settings-section-desc"><?php echo esc_html(__('Choose your main "Book Now" page and decide whether guests book in a slide-in drawer or on a separate page.', 'modern-hotel-booking')); ?></p>
                        </div>
                    </div>
                </div>

                <div class="mhbo-settings-grid mhbo-grid-2col">
                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_booking_page"><?php echo esc_html(I18n::get_label('settings_label_booking_page')); ?></label>
                        <div class="mhbo-create-page-row">
                            <select name="mhbo_booking_page" id="mhbo_booking_page" class="mhbo-form-input">
                                <option value="0"><?php echo esc_html(I18n::get_label('settings_opt_none_page')); ?></option>
                                <?php
                                self::render_page_select_options(
                                    $wp_pages,
                                    absint( $b_page ),
                                    $setup['booking_page_title'],
                                    $setup['booking_page_status'],
                                    $unpublished_statuses
                                );
                                ?>
                            </select>
                            <?php if ( ! $is_booking_page_ready && ! $booking_is_draft && $can_publish_pages ) : ?>
                                <button type="button" class="button button-secondary mhbo-create-page-btn" data-page-type="booking" data-select-id="mhbo_booking_page" data-status-id="mhbo-booking-page-status">
                                    <?php esc_html_e('Create Booking Page', 'modern-hotel-booking'); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                        <p class="mhbo-form-help"><?php echo esc_html(I18n::get_label('settings_desc_booking_shortcode')); ?></p>
                        <div id="mhbo-booking-page-status" class="mhbo-page-status-region" aria-live="polite" aria-atomic="true">
                        <?php if ( $b_page > 0 && ! $booking_is_missing ) : ?>
                            <?php if ( $setup['booking_page_published'] && $has_booking_shortcode ) : ?>
                                <div class="mhbo-page-status-inline is-ready">
                                    <span class="mhbo-page-status-badge is-ready">✓ <?php esc_html_e('Ready — booking form detected on this page.', 'modern-hotel-booking'); ?></span>
                                    <?php if ( '' !== $setup['booking_page_permalink'] ) : ?>
                                        <a href="<?php echo esc_url($setup['booking_page_permalink']); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('View ↗', 'modern-hotel-booking'); ?></a>
                                    <?php endif; ?>
                                    <?php if ( '' !== $setup['booking_page_edit_url'] ) : ?>
                                        <a href="<?php echo esc_url($setup['booking_page_edit_url']); ?>"><?php esc_html_e('Edit', 'modern-hotel-booking'); ?></a>
                                    <?php endif; ?>
                                </div>
                            <?php elseif ( $booking_is_draft ) : ?>
                                <div class="mhbo-page-status-inline is-warn">
                                    <span class="mhbo-page-status-badge is-warn">⚠ <?php esc_html_e('This page is saved as a Draft — publish it so guests can book.', 'modern-hotel-booking'); ?></span>
                                    <?php if ( '' !== $setup['booking_page_edit_url'] ) : ?>
                                        <a href="<?php echo esc_url($setup['booking_page_edit_url']); ?>"><?php esc_html_e('Edit & Publish →', 'modern-hotel-booking'); ?></a>
                                    <?php endif; ?>
                                </div>
                            <?php else : ?>
                                <div class="mhbo-page-status-inline is-warn">
                                    <span class="mhbo-page-status-badge is-warn">⚠ <?php esc_html_e('This page doesn\'t have the booking form yet. Open it and add the "Hotel: Booking Form" block (or [mhbo_booking_form]).', 'modern-hotel-booking'); ?></span>
                                    <?php if ( '' !== $setup['booking_page_edit_url'] ) : ?>
                                        <a href="<?php echo esc_url($setup['booking_page_edit_url']); ?>"><?php esc_html_e('Edit Page →', 'modern-hotel-booking'); ?></a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php elseif ( ! $has_custom_booking_url ) : ?>
                            <div class="mhbo-page-status-inline is-info">
                                <span class="mhbo-page-status-badge is-info">ℹ️ <?php esc_html_e('No booking page linked yet. Click "Create Booking Page" above to publish one in 1 click, or pick an existing page.', 'modern-hotel-booking'); ?></span>
                            </div>
                        <?php endif; ?>
                        </div>
                    </div>

                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_booking_page_url"><?php echo esc_html(I18n::get_label('settings_label_booking_override')); ?></label>
                        <input type="text" id="mhbo_booking_page_url" name="mhbo_booking_page_url" value="<?php echo esc_attr($b_url); ?>" class="mhbo-form-input" placeholder="e.g. /book-now or https://yoursite.com/book">
                        <p class="mhbo-form-help"><?php echo esc_html(__('Most sites can leave this blank. Only enter a URL here if your booking page isn\'t in the WordPress page list above (leave Main Booking Page on "— Choose a page —").', 'modern-hotel-booking')); ?></p>
                    </div>

                    <div class="mhbo-form-group mhbo-span-full">
                        <div class="mhbo-switch-row">
                            <div class="mhbo-switch-info">
                                <span id="mhbo_modal_enabled_title" class="mhbo-switch-title"><?php echo esc_html(__('Slide-in Booking Drawer (Recommended)', 'modern-hotel-booking')); ?></span>
                                <p class="mhbo-switch-desc"><?php echo esc_html(__('Let guests finish booking in a smooth side drawer without leaving the page they\'re viewing.', 'modern-hotel-booking')); ?></p>
                            </div>
                            <label class="mhbo-toggle-switch">
                                <input type="hidden" name="mhbo_modal_enabled" value="0">
                                <input type="checkbox" id="mhbo_modal_enabled" name="mhbo_modal_enabled" value="1" aria-labelledby="mhbo_modal_enabled_title" <?php checked(1, $modal_en); ?>>
                                <span class="mhbo-toggle-slider"></span>
                            </label>
                        </div>
                        <div class="mhbo-flow-mode-callout" id="mhbo-flow-mode-callout">
                            <div class="mhbo-flow-mode-callout-head">
                                <span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
                                <span><?php esc_html_e('Which Booking Style Should I Choose?', 'modern-hotel-booking'); ?></span>
                            </div>
                            <div class="mhbo-flow-mode-grid">
                                <div class="mhbo-flow-mode-card <?php echo $modal_en ? 'is-active' : 'is-inactive'; ?>" data-flow-mode="modal" role="button" tabindex="0" aria-current="<?php echo $modal_en ? 'true' : 'false'; ?>">
                                    <div class="mhbo-flow-mode-card-head">
                                        <span class="mhbo-flow-mode-card-title"><?php esc_html_e('Slide-in Drawer — Recommended (ON)', 'modern-hotel-booking'); ?></span>
                                        <span class="mhbo-flow-mode-pill"<?php echo $modal_en ? '' : ' hidden'; ?>><?php esc_html_e('Active', 'modern-hotel-booking'); ?></span>
                                    </div>
                                    <p class="mhbo-flow-mode-card-desc">
                                        <?php esc_html_e('When guests pick dates on a room calendar or click "Book Now", checkout slides open right on the same screen. Fewer clicks, no page reloads and guests never lose their place.', 'modern-hotel-booking'); ?>
                                    </p>
                                </div>
                                <div class="mhbo-flow-mode-card <?php echo ! $modal_en ? 'is-active' : 'is-inactive'; ?>" data-flow-mode="redirect" role="button" tabindex="0" aria-current="<?php echo ! $modal_en ? 'true' : 'false'; ?>">
                                    <div class="mhbo-flow-mode-card-head">
                                        <span class="mhbo-flow-mode-card-title"><?php esc_html_e('Dedicated Booking Page (OFF)', 'modern-hotel-booking'); ?></span>
                                        <span class="mhbo-flow-mode-pill"<?php echo ! $modal_en ? '' : ' hidden'; ?>><?php esc_html_e('Active', 'modern-hotel-booking'); ?></span>
                                    </div>
                                    <p class="mhbo-flow-mode-card-desc">
                                        <?php esc_html_e('When guests pick dates on a room calendar, they go straight to your Main Booking Page above with their dates already filled in. Best if you prefer a full-page checkout layout.', 'modern-hotel-booking'); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Frontend Titles & Badges Visibility Matrix -->
                    <div class="mhbo-form-group mhbo-span-full">
                        <details class="mhbo-inline-disclosure">
                            <summary class="mhbo-inline-disclosure-summary">
                                <span class="dashicons dashicons-visibility" aria-hidden="true"></span>
                                <span><?php esc_html_e('Frontend Titles & Badges Visibility (Optional)', 'modern-hotel-booking'); ?></span>
                            </summary>
                            <div class="mhbo-inline-disclosure-body">
                                <div class="mhbo-visibility-head">
                                    <p class="mhbo-switch-desc">
                                        <?php esc_html_e('Enable or disable header titles and pill badges across all frontend shortcodes and Gutenberg blocks. Individual room categories and physical rooms also have their own override checkboxes.', 'modern-hotel-booking'); ?>
                                    </p>
                                    <div class="mhbo-visibility-links">
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=mhbo-room-types')); ?>" class="button button-small">
                                            <?php esc_html_e('Per-Category Checkboxes &rarr;', 'modern-hotel-booking'); ?>
                                        </a>
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=mhbo-rooms')); ?>" class="button button-small">
                                            <?php esc_html_e('Per-Room Checkboxes &rarr;', 'modern-hotel-booking'); ?>
                                        </a>
                                    </div>
                                </div>

                                <div class="mhbo-visibility-matrix">
                                    <!-- 1. Single Room Calendars -->
                                    <div class="mhbo-visibility-card">
                                        <div class="mhbo-visibility-card-title">
                                            <?php esc_html_e('Room Calendars ([mhbo_room_calendar])', 'modern-hotel-booking'); ?>
                                        </div>
                                        <p class="mhbo-visibility-card-desc">
                                            <?php esc_html_e('Controls the room type title and room number badge on single-room calendar pages (e.g. /room-1/).', 'modern-hotel-booking'); ?>
                                        </p>
                                        <div class="mhbo-visibility-checks">
                                            <label class="mhbo-visibility-check">
                                                <input type="hidden" name="mhbo_calendar_show_title" value="0">
                                                <input type="checkbox" id="mhbo_calendar_show_title" name="mhbo_calendar_show_title" value="1" <?php checked(1, $cal_title_en); ?>>
                                                <span><?php esc_html_e('Show Room Title Heading', 'modern-hotel-booking'); ?></span>
                                            </label>
                                            <label class="mhbo-visibility-check">
                                                <input type="hidden" name="mhbo_calendar_show_badge" value="0">
                                                <input type="checkbox" id="mhbo_calendar_show_badge" name="mhbo_calendar_show_badge" value="1" <?php checked(1, $cal_badge_en); ?>>
                                                <span><?php esc_html_e('Show Room Number Badge', 'modern-hotel-booking'); ?></span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- 2. Main Booking Page -->
                                    <div class="mhbo-visibility-card">
                                        <div class="mhbo-visibility-card-title">
                                            <?php esc_html_e('Booking Page ([mhbo_booking_form])', 'modern-hotel-booking'); ?>
                                        </div>
                                        <p class="mhbo-visibility-card-desc">
                                            <?php esc_html_e('Controls the header title and badge above the main multi-room booking search calendar (e.g. /booking/).', 'modern-hotel-booking'); ?>
                                        </p>
                                        <div class="mhbo-visibility-checks">
                                            <label class="mhbo-visibility-check">
                                                <input type="hidden" name="mhbo_booking_show_title" value="0">
                                                <input type="checkbox" id="mhbo_booking_show_title" name="mhbo_booking_show_title" value="1" <?php checked(1, $book_title_en); ?>>
                                                <span><?php esc_html_e('Show Booking Page Title', 'modern-hotel-booking'); ?></span>
                                            </label>
                                            <label class="mhbo-visibility-check">
                                                <input type="hidden" name="mhbo_booking_show_badge" value="0">
                                                <input type="checkbox" id="mhbo_booking_show_badge" name="mhbo_booking_show_badge" value="1" <?php checked(1, $book_badge_en); ?>>
                                                <span><?php esc_html_e('Show Booking Page Badge', 'modern-hotel-booking'); ?></span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- 3. Rooms Showcase Grid -->
                                    <div class="mhbo-visibility-card">
                                        <div class="mhbo-visibility-card-title">
                                            <?php esc_html_e('Rooms Grid ([mhbo_rooms])', 'modern-hotel-booking'); ?>
                                        </div>
                                        <p class="mhbo-visibility-card-desc">
                                            <?php esc_html_e('Controls section header and individual room card titles & capacity badges (e.g. /rooms/).', 'modern-hotel-booking'); ?>
                                        </p>
                                        <div class="mhbo-visibility-checks">
                                            <label class="mhbo-visibility-check">
                                                <input type="hidden" name="mhbo_rooms_show_title" value="0">
                                                <input type="checkbox" id="mhbo_rooms_show_title" name="mhbo_rooms_show_title" value="1" <?php checked(1, $rooms_title_en); ?>>
                                                <span><?php esc_html_e('Show Grid Section Title', 'modern-hotel-booking'); ?></span>
                                            </label>
                                            <label class="mhbo-visibility-check">
                                                <input type="hidden" name="mhbo_rooms_show_badge" value="0">
                                                <input type="checkbox" id="mhbo_rooms_show_badge" name="mhbo_rooms_show_badge" value="1" <?php checked(1, $rooms_badge_en); ?>>
                                                <span><?php esc_html_e('Show Grid Section Badge', 'modern-hotel-booking'); ?></span>
                                            </label>
                                            <label class="mhbo-visibility-check">
                                                <input type="hidden" name="mhbo_room_cards_show_title" value="0">
                                                <input type="checkbox" id="mhbo_room_cards_show_title" name="mhbo_room_cards_show_title" value="1" <?php checked(1, $room_cards_title_en); ?>>
                                                <span><?php esc_html_e('Show Individual Card Titles', 'modern-hotel-booking'); ?></span>
                                            </label>
                                            <label class="mhbo-visibility-check">
                                                <input type="hidden" name="mhbo_room_cards_show_badge" value="0">
                                                <input type="checkbox" id="mhbo_room_cards_show_badge" name="mhbo_room_cards_show_badge" value="1" <?php checked(1, $room_cards_badge_en); ?>>
                                                <span><?php esc_html_e('Show Card Capacity Badges', 'modern-hotel-booking'); ?></span>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- 4. Guest Portal & Balance Payment Pages -->
                                    <?php
                                    $portal_pay_card_title = __('Guest Portal Page', 'modern-hotel-booking');
                                    $portal_pay_card_desc  = __('Controls header titles and badges on [mhbo_guest_portal].', 'modern-hotel-booking');
                                    
                                    ?>
                                    <div class="mhbo-visibility-card">
                                        <div class="mhbo-visibility-card-title">
                                            <?php echo esc_html($portal_pay_card_title); ?>
                                        </div>
                                        <p class="mhbo-visibility-card-desc">
                                            <?php echo esc_html($portal_pay_card_desc); ?>
                                        </p>
                                        <div class="mhbo-visibility-checks">
                                            <label class="mhbo-visibility-check">
                                                <input type="hidden" name="mhbo_portal_show_title" value="0">
                                                <input type="checkbox" id="mhbo_portal_show_title" name="mhbo_portal_show_title" value="1" <?php checked(1, $portal_title_en); ?>>
                                                <span><?php esc_html_e('Show Guest Portal Title', 'modern-hotel-booking'); ?></span>
                                            </label>
                                            <label class="mhbo-visibility-check">
                                                <input type="hidden" name="mhbo_portal_show_badge" value="0">
                                                <input type="checkbox" id="mhbo_portal_show_badge" name="mhbo_portal_show_badge" value="1" <?php checked(1, $portal_badge_en); ?>>
                                                <span><?php esc_html_e('Show Guest Portal Badge', 'modern-hotel-booking'); ?></span>
                                            </label>
                                            
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </details>
                    </div>

</div>
            </div>

            <!-- Card 5: Operational Notifications & Housekeeping -->
            <div class="mhbo-settings-section-card" id="mhbo-sec-notifications" data-setting-tier="essential">
                <div class="mhbo-settings-section-header">
                    <div class="mhbo-settings-section-title-wrap">
                        <div class="mhbo-settings-section-icon"><span class="dashicons dashicons-email-alt"></span></div>
                        <div>
                            <h3 class="mhbo-settings-section-title">
                                <?php echo esc_html(__('Operational Notifications & Housekeeping', 'modern-hotel-booking')); ?>
                            </h3>
                            <p class="mhbo-settings-section-desc"><?php echo esc_html(__('Admin notification inboxes and daily housekeeping turnover manifest automation.', 'modern-hotel-booking')); ?></p>
                        </div>
                    </div>
                </div>

                <div class="mhbo-settings-grid mhbo-grid-2col">
                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_notification_email"><?php echo esc_html(I18n::get_label('settings_label_notification')); ?></label>
                        <input type="email" id="mhbo_notification_email" name="mhbo_notification_email" value="<?php echo esc_attr($notif_email); ?>" class="mhbo-form-input" placeholder="admin@example.com">
                        <p class="mhbo-form-help">
                            <?php echo esc_html(__('Primary admin inbox for new booking alerts and reservation updates.', 'modern-hotel-booking')); ?>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=mhbo-settings&tab=emails#mhbo-email-health-card')); ?>" style="display: inline-block; margin-left: 6px; font-weight: 600; text-decoration: none; color: #2563eb;">
                                <?php esc_html_e('Email Health Inspector & Test Probe →', 'modern-hotel-booking'); ?>
                            </a>
                        </p>
                    </div>

                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_additional_notification_email"><?php echo esc_html(__('Additional Notification Email (CC)', 'modern-hotel-booking')); ?></label>
                        <input type="text" id="mhbo_additional_notification_email" name="mhbo_additional_notification_email" value="<?php echo esc_attr($cc_email); ?>" class="mhbo-form-input" placeholder="manager@example.com, accountant@example.com">
                        <p class="mhbo-form-help"><?php echo esc_html(__('Optional secondary email address(es) copied on every admin booking alert. Multiple addresses can be separated by commas.', 'modern-hotel-booking')); ?></p>
                    </div>

</div>
            </div>

            <!-- Card 6: Guest CRM & Intelligence -->
            <div class="mhbo-settings-section-card" id="mhbo-sec-guest-crm" data-setting-tier="advanced">
                <div class="mhbo-settings-section-header">
                    <div class="mhbo-settings-section-title-wrap">
                        <div class="mhbo-settings-section-icon"><span class="dashicons dashicons-admin-users"></span></div>
                        <div>
                            <h3 class="mhbo-settings-section-title"><?php echo esc_html(__('Guest CRM & Intelligence', 'modern-hotel-booking')); ?></h3>
                            <p class="mhbo-settings-section-desc"><?php echo esc_html(__('Guest profile unification, lifetime stay history, staff notes, and VIP thresholds.', 'modern-hotel-booking')); ?></p>
                        </div>
                    </div>
                </div>

                <div class="mhbo-settings-grid mhbo-grid-2col">
                    <div class="mhbo-form-group mhbo-span-full">
                        <div class="mhbo-switch-row">
                            <div class="mhbo-switch-info">
                                <span id="mhbo_guest_crm_enabled_title" class="mhbo-switch-title"><?php echo esc_html(__('Enable Guest CRM & Profiles', 'modern-hotel-booking')); ?></span>
                                <p class="mhbo-switch-desc"><?php echo esc_html(__('Centralize guest profiles, lifetime stay metrics, staff ratings, and customer intelligence.', 'modern-hotel-booking')); ?></p>
                            </div>
                            <label class="mhbo-toggle-switch">
                                <input type="hidden" name="mhbo_guest_crm_enabled" value="0">
                                <input type="checkbox" id="mhbo_guest_crm_enabled" name="mhbo_guest_crm_enabled" value="1" aria-labelledby="mhbo_guest_crm_enabled_title" <?php checked(1, $crm_en); ?>>
                                <span class="mhbo-toggle-slider"></span>
                            </label>
                        </div>

</div>

</div>
            </div>

            <!-- Card 7: Custom Guest Checkout Fields -->
            <div class="mhbo-settings-section-card" id="mhbo-sec-custom-fields" data-setting-tier="advanced">
                <div class="mhbo-settings-section-header">
                    <div class="mhbo-settings-section-title-wrap">
                        <div class="mhbo-settings-section-icon"><span class="dashicons dashicons-forms"></span></div>
                        <div>
                            <h3 class="mhbo-settings-section-title"><?php echo esc_html(I18n::get_label('settings_label_custom_fields')); ?></h3>
                            <p class="mhbo-settings-section-desc"><?php echo esc_html(__('Add extra required or optional fields to the booking checkout form.', 'modern-hotel-booking')); ?></p>
                        </div>
                    </div>
                </div>

                <div>
                    <?php Settings::render_custom_fields_repeater(array('label_for' => 'mhbo_custom_fields')); ?>
                </div>
            </div>

            <!-- Card 8: Currency & Display Formatting -->
            <div class="mhbo-settings-section-card" id="mhbo-sec-currency" data-setting-tier="essential">
                <div class="mhbo-settings-section-header">
                    <div class="mhbo-settings-section-title-wrap">
                        <div class="mhbo-settings-section-icon"><span class="dashicons dashicons-money-alt"></span></div>
                        <div>
                            <h3 class="mhbo-settings-section-title"><?php echo esc_html(I18n::get_label('settings_section_currency')); ?></h3>
                            <p class="mhbo-settings-section-desc"><?php echo esc_html(__('Configure the property display currency, symbol format, and price decimals.', 'modern-hotel-booking')); ?></p>
                        </div>
                    </div>
                </div>

                <div class="mhbo-settings-grid mhbo-grid-2col">
                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_currency_code"><?php echo esc_html(I18n::get_label('settings_label_currency_code')); ?></label>
                        <input type="text" id="mhbo_currency_code" name="mhbo_currency_code" value="<?php echo esc_attr($curr_code); ?>" class="mhbo-form-input" maxlength="3" style="text-transform: uppercase;">
                        <p class="mhbo-form-help"><?php echo esc_html(__('3-letter ISO code (e.g. USD, EUR, GBP, RON).', 'modern-hotel-booking')); ?></p>
                    </div>

                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_currency_symbol"><?php echo esc_html(I18n::get_label('settings_label_currency_symbol')); ?></label>
                        <input type="text" id="mhbo_currency_symbol" name="mhbo_currency_symbol" value="<?php echo esc_attr($curr_sym); ?>" class="mhbo-form-input">
                        <p class="mhbo-form-help"><?php echo esc_html(__('Symbol displayed next to rates (e.g. $, €, £, lei).', 'modern-hotel-booking')); ?></p>
                    </div>

                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_currency_position"><?php echo esc_html(I18n::get_label('settings_label_currency_pos')); ?></label>
                        <select id="mhbo_currency_position" name="mhbo_currency_position" class="mhbo-form-input">
                            <option value="before" <?php selected($curr_pos, 'before'); ?>><?php echo esc_html(I18n::get_label('settings_opt_before')); ?></option>
                            <option value="after" <?php selected($curr_pos, 'after'); ?>><?php echo esc_html(I18n::get_label('settings_opt_after')); ?></option>
                        </select>
                        <p class="mhbo-form-help"><?php echo esc_html(__('Position of currency symbol relative to amount.', 'modern-hotel-booking')); ?></p>
                    </div>

                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_price_decimals"><?php echo esc_html(__('Price Decimals (Display & Gateway Totals)', 'modern-hotel-booking')); ?></label>
                        <select id="mhbo_price_decimals" name="mhbo_price_decimals" class="mhbo-form-input">
                            <option value="2" <?php selected($price_decimals, '2'); ?>><?php echo esc_html(__('2 Decimal Places (Standard — e.g. $120.00)', 'modern-hotel-booking')); ?></option>
                            <option value="0" <?php selected($price_decimals, '0'); ?>><?php echo esc_html(__('0 Decimal Places (Whole numbers / JPY — e.g. ¥12,000)', 'modern-hotel-booking')); ?></option>
                            <option value="3" <?php selected($price_decimals, '3'); ?>><?php echo esc_html(__('3 Decimal Places (e.g. KWD / BHD 12.500)', 'modern-hotel-booking')); ?></option>
                            <option value="4" <?php selected($price_decimals, '4'); ?>><?php echo esc_html(__('4 Decimal Places (Accounting / Micro-rates)', 'modern-hotel-booking')); ?></option>
                            <option value="auto" <?php selected($price_decimals, 'auto'); ?>><?php echo esc_html(__('Automatic (Based on ISO 4217 Currency Code)', 'modern-hotel-booking')); ?></option>
                        </select>
                        <p class="mhbo-form-help"><?php echo esc_html(__('Standard precision used across booking checkout, totals, deposits, taxes, emails, and invoices. Defaults to 2 decimals for exact cent matching.', 'modern-hotel-booking')); ?></p>
                    </div>

                    <div class="mhbo-form-group mhbo-span-full">
                        <div class="mhbo-switch-row">
                            <div class="mhbo-switch-info">
                                <span id="mhbo_calendar_show_decimals_title" class="mhbo-switch-title"><?php echo esc_html(__('Show Decimals on Calendar Date Cells', 'modern-hotel-booking')); ?></span>
                                <p class="mhbo-switch-desc"><?php echo esc_html(__('When disabled (default), daily price labels inside calendar date cells are shown as uncluttered whole numbers. When enabled, date cells display full decimals according to the setting above.', 'modern-hotel-booking')); ?></p>
                            </div>
                            <label class="mhbo-toggle-switch">
                                <input type="hidden" name="mhbo_calendar_show_decimals" value="0">
                                <input type="checkbox" id="mhbo_calendar_show_decimals" name="mhbo_calendar_show_decimals" value="1" aria-labelledby="mhbo_calendar_show_decimals_title" <?php checked(1, $decimals); ?>>
                                <span class="mhbo-toggle-slider"></span>
                            </label>
                        </div>
                    </div>

                    <div class="mhbo-form-group mhbo-span-full">
                        <div class="mhbo-switch-row">
                            <div class="mhbo-switch-info">
                                <span id="mhbo_powered_by_link_title" class="mhbo-switch-title"><?php echo esc_html(I18n::get_label('settings_label_powered_by')); ?></span>
                                <p class="mhbo-switch-desc"><?php echo esc_html(I18n::get_label('settings_desc_powered_by')); ?></p>
                            </div>
                            <label class="mhbo-toggle-switch">
                                <input type="hidden" name="mhbo_powered_by_link" value="0">
                                <input type="checkbox" id="mhbo_powered_by_link" name="mhbo_powered_by_link" value="1" aria-labelledby="mhbo_powered_by_link_title" <?php checked(1, $powered_by); ?>>
                                <span class="mhbo-toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Guest Self-Service Portal (Optional) -->
            <div class="mhbo-settings-section-card" id="mhbo-guest-portal-section" data-setting-tier="advanced">
                <div class="mhbo-settings-section-header">
                    <div class="mhbo-settings-section-title-wrap">
                        <div class="mhbo-settings-section-icon"><span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span></div>
                        <div>
                            <h3 class="mhbo-settings-section-title"><?php echo esc_html(__('Guest Self-Service Portal (Optional)', 'modern-hotel-booking')); ?></h3>
                            <p class="mhbo-settings-section-desc"><?php echo esc_html(__('Give guests a private link to view their stay, check Wi-Fi and arrival instructions, or request changes.', 'modern-hotel-booking')); ?></p>
                        </div>
                    </div>
                </div>

                <div class="mhbo-settings-grid mhbo-grid-2col">
                    <div class="mhbo-form-group mhbo-span-full">
                        <label class="mhbo-form-label" for="mhbo_guest_portal_page">
                            <?php echo esc_html(__('Guest Self-Service Portal Page', 'modern-hotel-booking')); ?>
                        </label>
                        <div class="mhbo-create-page-row">
                            <select name="mhbo_guest_portal_page" id="mhbo_guest_portal_page" class="mhbo-form-input">
                                <option value="0"><?php echo esc_html__('— Not enabled (optional) —', 'modern-hotel-booking'); ?></option>
                                <?php
                                self::render_page_select_options(
                                    $wp_pages,
                                    absint( $portal_page ),
                                    $setup['portal_page_title'],
                                    $setup['portal_page_status'],
                                    $unpublished_statuses
                                );
                                ?>
                            </select>
                            <?php if ( ! $setup['portal_page_ready'] && ! $portal_is_draft && $can_publish_pages ) : ?>
                                <button type="button" class="button button-secondary mhbo-create-page-btn" data-page-type="guest_portal" data-select-id="mhbo_guest_portal_page" data-status-id="mhbo-portal-page-status">
                                    <?php esc_html_e('Create Portal Page', 'modern-hotel-booking'); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                        <p class="mhbo-form-help">
                            <?php esc_html_e('Select the page hosting the [mhbo_guest_portal] shortcode or "Hotel: Guest Portal" block. Confirmation emails automatically generate verified 1-click access links for guests.', 'modern-hotel-booking'); ?>
                        </p>
                        <div id="mhbo-portal-page-status" class="mhbo-page-status-region" aria-live="polite" aria-atomic="true">
                        <?php if ( $portal_page > 0 && ! $portal_is_missing ) : ?>
                            <?php if ( $setup['portal_page_ready'] ) : ?>
                                <div class="mhbo-page-status-inline is-ready">
                                    <span class="mhbo-page-status-badge is-ready">✓ <?php esc_html_e( 'Guest Portal shortcode or block active', 'modern-hotel-booking' ); ?></span>
                                    <?php if ( '' !== $setup['portal_page_permalink'] ) : ?>
                                        <a href="<?php echo esc_url( $setup['portal_page_permalink'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View ↗', 'modern-hotel-booking' ); ?></a>
                                    <?php endif; ?>
                                    <?php if ( '' !== $setup['portal_page_edit_url'] ) : ?>
                                        <a href="<?php echo esc_url( $setup['portal_page_edit_url'] ); ?>"><?php esc_html_e( 'Edit', 'modern-hotel-booking' ); ?></a>
                                    <?php endif; ?>
                                </div>
                            <?php elseif ( $portal_is_draft ) : ?>
                                <div class="mhbo-page-status-inline is-warn">
                                    <span class="mhbo-page-status-badge is-warn">⚠ <?php esc_html_e( 'This portal page is saved as a Draft — publish it so guests can open their stay.', 'modern-hotel-booking' ); ?></span>
                                    <?php if ( '' !== $setup['portal_page_edit_url'] ) : ?>
                                        <a href="<?php echo esc_url( $setup['portal_page_edit_url'] ); ?>"><?php esc_html_e( 'Edit & Publish →', 'modern-hotel-booking' ); ?></a>
                                    <?php endif; ?>
                                </div>
                            <?php else : ?>
                                <div class="mhbo-page-status-inline is-warn">
                                    <span class="mhbo-page-status-badge is-warn">⚠ <?php esc_html_e( '[mhbo_guest_portal] shortcode or "Hotel: Guest Portal" block not detected on this page', 'modern-hotel-booking' ); ?></span>
                                    <?php if ( '' !== $setup['portal_page_edit_url'] ) : ?>
                                        <a href="<?php echo esc_url( $setup['portal_page_edit_url'] ); ?>"><?php esc_html_e( 'Edit Page →', 'modern-hotel-booking' ); ?></a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php else : ?>
                            <div class="mhbo-page-status-inline is-info">
                                <span class="mhbo-page-status-badge is-info">ℹ️ <?php esc_html_e('Optional: Click "Create Portal Page" above to publish a ready-made guest portal page in 1 click.', 'modern-hotel-booking'); ?></span>
                            </div>
                        <?php endif; ?>
                        </div>
                    </div>

<!-- Self-Service Modification & Cancellation Policies -->
                    <div class="mhbo-form-group mhbo-span-full">
                        <div class="mhbo-switch-row">
                            <div class="mhbo-switch-info">
                                <span id="mhbo_portal_self_service_enabled_title" class="mhbo-switch-title">
                                    <?php esc_html_e('Allow Guest Self-Service Changes & Cancellations', 'modern-hotel-booking'); ?>
                                    <span id="mhbo-portal-self-service-pill"
                                        class="mhbo-portal-status-pill <?php echo $portal_self_service_en ? 'is-active' : 'is-protected'; ?>"
                                        data-label-on="<?php echo esc_attr__('Active', 'modern-hotel-booking'); ?>"
                                        data-label-off="<?php echo esc_attr__('Front Desk Only', 'modern-hotel-booking'); ?>">
                                        <?php echo $portal_self_service_en ? esc_html__('Active', 'modern-hotel-booking') : esc_html__('Front Desk Only', 'modern-hotel-booking'); ?>
                                    </span>
                                </span>
                                <p class="mhbo-switch-desc"><?php esc_html_e('Off by default to protect your calendar—guests contact your front desk directly. Turn on to allow stay change or cancellation requests (or automated unpaid changes) in the Guest Portal.', 'modern-hotel-booking'); ?></p>
                            </div>
                            <label class="mhbo-toggle-switch">
                                <input type="hidden" name="mhbo_portal_self_service_enabled" value="0">
                                <input type="checkbox" id="mhbo_portal_self_service_enabled" name="mhbo_portal_self_service_enabled" value="1" aria-labelledby="mhbo_portal_self_service_enabled_title" <?php checked(1, $portal_self_service_en); ?>>
                                <span class="mhbo-toggle-slider"></span>
                            </label>
                        </div>

                        <div class="mhbo-conditional-child" data-parent-toggle="mhbo_portal_self_service_enabled" style="<?php echo $portal_self_service_en ? '' : 'display:none;'; ?>">
                            <div class="mhbo-settings-grid mhbo-grid-2col">
                                <div class="mhbo-form-group">
                                    <label class="mhbo-form-label" for="mhbo_portal_modify_mode"><?php esc_html_e('Guest Stay Date Changes', 'modern-hotel-booking'); ?></label>
                                    <select name="mhbo_portal_modify_mode" id="mhbo_portal_modify_mode" class="mhbo-form-input">
                                        <option value="request_only" <?php selected($portal_modify_mode, 'request_only'); ?>><?php esc_html_e('Require Staff Approval (Recommended)', 'modern-hotel-booking'); ?></option>
                                        <option value="auto_unpaid" <?php selected($portal_modify_mode, 'auto_unpaid'); ?>><?php esc_html_e('Auto-Approve Unpaid (Before Cutoff)', 'modern-hotel-booking'); ?></option>
                                        <option value="disabled" <?php selected($portal_modify_mode, 'disabled'); ?>><?php esc_html_e('Disabled (Contact Front Desk Only)', 'modern-hotel-booking'); ?></option>
                                    </select>
                                    <p class="mhbo-form-help"><?php esc_html_e('Paid bookings, group bookings, in-house stays, manual discounts, dropped coupons or add-ons, and requests inside the cutoff window always route to staff approval.', 'modern-hotel-booking'); ?></p>
                                </div>

                                <div class="mhbo-form-group">
                                    <label class="mhbo-form-label" for="mhbo_portal_cancel_mode"><?php esc_html_e('Guest Cancellations', 'modern-hotel-booking'); ?></label>
                                    <select name="mhbo_portal_cancel_mode" id="mhbo_portal_cancel_mode" class="mhbo-form-input">
                                        <option value="request_only" <?php selected($portal_cancel_mode, 'request_only'); ?>><?php esc_html_e('Require Staff Approval (Recommended)', 'modern-hotel-booking'); ?></option>
                                        <option value="auto_unpaid" <?php selected($portal_cancel_mode, 'auto_unpaid'); ?>><?php esc_html_e('Auto-Cancel Unpaid (Before Cutoff)', 'modern-hotel-booking'); ?></option>
                                        <option value="disabled" <?php selected($portal_cancel_mode, 'disabled'); ?>><?php esc_html_e('Disabled (Contact Front Desk Only)', 'modern-hotel-booking'); ?></option>
                                    </select>
                                    <p class="mhbo-form-help"><?php esc_html_e('Paid or partially-paid bookings always route to staff review so your team can apply cancellation policies and issue refunds.', 'modern-hotel-booking'); ?></p>
                                </div>

                                <div class="mhbo-form-group mhbo-portal-auto-only" style="<?php echo $portal_uses_auto_any ? '' : 'display:none;'; ?>">
                                    <label class="mhbo-form-label" for="mhbo_cancellation_lead_hours"><?php esc_html_e('Self-Service Cutoff Window (Hours Before Check-in)', 'modern-hotel-booking'); ?></label>
                                    <input type="number" id="mhbo_cancellation_lead_hours" name="mhbo_cancellation_lead_hours" value="<?php echo esc_attr( (string) $cancel_lead_hours); ?>" min="0" max="720" step="1" class="mhbo-form-input">
                                    <p class="mhbo-form-help"><?php esc_html_e('Locks both auto-cancellation and auto-modification inside this window before check-in (0 to disable cutoff), preventing last-minute date shifting to bypass penalties.', 'modern-hotel-booking'); ?></p>
                                </div>

                                <div class="mhbo-form-group mhbo-portal-auto-modify-only" style="<?php echo $portal_uses_auto_mod ? '' : 'display:none;'; ?>">
                                    <label class="mhbo-form-label" for="mhbo_portal_max_modifications"><?php esc_html_e('Max Self-Service Date Changes per Booking', 'modern-hotel-booking'); ?></label>
                                    <input type="number" id="mhbo_portal_max_modifications" name="mhbo_portal_max_modifications" value="<?php echo esc_attr( (string) $portal_max_mods); ?>" min="0" max="20" step="1" class="mhbo-form-input">
                                    <p class="mhbo-form-help"><?php esc_html_e('Maximum automatic date updates allowed per reservation (0 for unlimited). Further changes route to staff approval.', 'modern-hotel-booking'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mhbo-form-group mhbo-span-full">
                        <div class="mhbo-switch-row">
                            <div class="mhbo-switch-info">
                                <span id="mhbo_cancellation_policy_enabled_title" class="mhbo-switch-title">
                                    <?php esc_html_e('Cancellation & Modification Policy Notice', 'modern-hotel-booking'); ?>
                                </span>
                                <p class="mhbo-switch-desc"><?php esc_html_e('Off by default. Turn on to display your cancellation and modification policy in the Guest Portal, above the checkout terms checkbox, in emails via {cancellation_policy}, and in AI Concierge policy answers (hidden in the Guest Portal when off).', 'modern-hotel-booking'); ?></p>
                            </div>
                            <label class="mhbo-toggle-switch">
                                <input type="hidden" name="mhbo_cancellation_policy_enabled" value="0">
                                <input type="checkbox" id="mhbo_cancellation_policy_enabled" name="mhbo_cancellation_policy_enabled" value="1" aria-labelledby="mhbo_cancellation_policy_enabled_title" <?php checked(1, $cancel_policy_en); ?>>
                                <span class="mhbo-toggle-slider"></span>
                            </label>
                        </div>

                        <div class="mhbo-conditional-child" data-parent-toggle="mhbo_cancellation_policy_enabled" style="<?php echo $cancel_policy_en ? '' : 'display:none;'; ?>">
                            <div class="mhbo-settings-grid">
                                <div class="mhbo-form-group mhbo-span-full">
                                    <label class="mhbo-form-label" for="mhbo_cancellation_policy"><?php esc_html_e('Policy Notice Text', 'modern-hotel-booking'); ?></label>
                                    <textarea id="mhbo_cancellation_policy" name="mhbo_cancellation_policy" rows="2" class="large-text" placeholder="<?php echo esc_attr(__('e.g. Reservations may be cancelled or modified free of charge up to 24 hours before arrival.', 'modern-hotel-booking')); ?>"><?php echo esc_textarea($cancel_policy_txt); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mhbo-form-group mhbo-span-full">
                        <div class="mhbo-switch-row">
                            <div class="mhbo-switch-info">
                                <span id="mhbo_booking_terms_checkbox_enabled_title" class="mhbo-switch-title">
                                    <?php esc_html_e('Require Booking Terms Acceptance at Checkout', 'modern-hotel-booking'); ?>
                                </span>
                                <p class="mhbo-switch-desc"><?php esc_html_e('Off by default. Turn on to require guests to tick an acceptance checkbox for your booking, cancellation, and modification terms before submitting a reservation.', 'modern-hotel-booking'); ?></p>
                            </div>
                            <label class="mhbo-toggle-switch">
                                <input type="hidden" name="mhbo_booking_terms_checkbox_enabled" value="0">
                                <input type="checkbox" id="mhbo_booking_terms_checkbox_enabled" name="mhbo_booking_terms_checkbox_enabled" value="1" aria-labelledby="mhbo_booking_terms_checkbox_enabled_title" <?php checked(1, $booking_terms_en); ?>>
                                <span class="mhbo-toggle-slider"></span>
                            </label>
                        </div>

                        <div class="mhbo-conditional-child" data-parent-toggle="mhbo_booking_terms_checkbox_enabled" style="<?php echo $booking_terms_en ? '' : 'display:none;'; ?>">
                            <div class="mhbo-settings-grid mhbo-grid-2col">
                                <div class="mhbo-form-group mhbo-span-full">
                                    <label class="mhbo-form-label"><?php esc_html_e('Terms Acceptance Checkbox Text', 'modern-hotel-booking'); ?></label>
                                    <?php if (I18n::is_wpml_active()) : ?>
                                        <?php
                                        $default_lang_terms = I18n::get_default_language();
                                        $terms_str          = I18n::decode($raw_terms_text, $default_lang_terms, true) ?? '';
                                        I18n::render_wpml_managed_notice('strings');
                                        ?>
                                        <div style="margin-bottom: 10px;">
                                            <textarea name="mhbo_label_templates[booking_terms_checkbox_text]" rows="2" class="large-text" style="width:100%; border-radius:6px; font-size:13px;"><?php echo esc_textarea($terms_str); ?></textarea>
                                        </div>
                                    <?php else : ?>
                                        <?php
                                        foreach ($langs_general as $code) :
                                            $terms_str  = I18n::decode($raw_terms_text, $code, true) ?? '';
                                            $lang_label = I18n::get_language_name($code);
                                            ?>
                                            <div style="margin-bottom: 10px;">
                                                <?php if ($is_multilingual_general) : ?>
                                                    <span class="mhbo-badge" style="background:#eff6ff; color:#1e40af; border:1px solid #dbeafe; font-size:11px; font-weight:700; padding:2px 8px; border-radius:4px; margin-bottom:4px; display:inline-block;">
                                                        <?php echo esc_html(strtoupper($code)); ?> — <?php echo esc_html($lang_label); ?>
                                                    </span>
                                                <?php endif; ?>
                                                <textarea name="mhbo_label_templates[booking_terms_checkbox_text][<?php echo esc_attr($code); ?>]" rows="2" class="large-text" style="width:100%; border-radius:6px; font-size:13px;"><?php echo esc_textarea($terms_str); ?></textarea>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <p class="mhbo-form-help"><?php esc_html_e('Displayed next to the required booking terms checkbox. Use [terms_and_conditions] to insert a link to the selected Terms & Conditions page.', 'modern-hotel-booking'); ?></p>
                                </div>

                                <div class="mhbo-form-group">
                                    <label class="mhbo-form-label" for="mhbo_terms_page"><?php esc_html_e('Terms & Conditions Page (Optional)', 'modern-hotel-booking'); ?></label>
                                    <select name="mhbo_terms_page" id="mhbo_terms_page" class="mhbo-form-input">
                                        <option value="0"><?php esc_html_e('— Select a Page —', 'modern-hotel-booking'); ?></option>
                                        <?php
                                        if ( is_array( $wp_pages ) ) {
                                            foreach ($wp_pages as $g_page) {
                                                printf(
                                                    '<option value="%d" %s>%s</option>',
                                                    (int) $g_page->ID,
                                                    selected($terms_page_general, $g_page->ID, false),
                                                    esc_html($g_page->post_title)
                                                );
                                            }
                                        }
                                        ?>
                                    </select>
                                    <p class="mhbo-form-help"><?php echo esc_html( $terms_page_help ); ?></p>
                                </div>

                                <?php if ($gdpr_co_enabled) : ?>
                                    <div class="mhbo-form-group mhbo-span-full">
                                        <div style="padding:10px 14px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; font-size:12.5px; color:#1e40af;">
                                            <?php esc_html_e('Pro GDPR Consent is also active. Both checkboxes will render together in a unified Policies & Consents panel at checkout without duplicate Terms links.', 'modern-hotel-booking'); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Connected Property Data & Experience Readiness Checklist -->
                    <div class="mhbo-form-group mhbo-span-full">
                        <div class="mhbo-portal-readiness-box">
                            <div class="mhbo-portal-readiness-head">
                                <span class="mhbo-portal-readiness-icon">✨</span>
                                <strong class="mhbo-portal-readiness-title"><?php esc_html_e('Connected Property Data & Arrival Experience', 'modern-hotel-booking'); ?></strong>
                            </div>
                            <p class="mhbo-portal-readiness-desc">
                                <?php esc_html_e('The Guest Self-Service Portal dynamically synthesizes essential details configured across your settings to create a seamless digital arrival card. When guests access their portal or read confirmation emails, these fields are automatically displayed:', 'modern-hotel-booking'); ?>
                            </p>
                            <?php
                            $company_data = class_exists(\MHBO\Business\Info::class) ? \MHBO\Business\Info::get_company() : array();
                            $banking_data = class_exists(\MHBO\Business\Info::class) ? \MHBO\Business\Info::get_banking() : array();
                            $revolut_data = class_exists(\MHBO\Business\Info::class) ? \MHBO\Business\Info::get_revolut() : array();

                            $hotel_name  = ! empty( $company_data['company_name'] ) ? (string) $company_data['company_name'] : (string) get_option('mhbo_hotel_name', '');
                            $hotel_email = ! empty( $company_data['email'] ) ? (string) $company_data['email'] : (string) get_option('admin_email', '');
                            $hotel_addr  = ! empty( $company_data['address_line_1'] ) ? (string) $company_data['address_line_1'] : (string) get_option('mhbo_hotel_address', '');
                            $hotel_maps  = ! empty( $company_data['google_maps_url'] ) ? (string) $company_data['google_maps_url'] : (string) get_option('mhbo_hotel_google_maps_url', '');

                            $is_bank_active  = ! empty( $banking_data['enabled'] ) && ( ! empty( $banking_data['iban'] ) || ! empty( $banking_data['bank_name'] ) || ! empty( $banking_data['account_number'] ) );
                            $is_rev_active   = ! empty( $revolut_data['enabled'] ) && ( ! empty( $revolut_data['revolut_tag'] ) || ! empty( $revolut_data['revolut_link'] ) || ! empty( $revolut_data['revolut_iban'] ) );
                            $hotel_bank      = (string) get_option('mhbo_bank_details', '');
                            $hotel_rev       = (string) get_option('mhbo_revolut_revtag', '');
                            $has_offline_pay = $is_bank_active || $is_rev_active || ! empty( $hotel_bank ) || ! empty( $hotel_rev );

                            $is_name_ready = ! empty( $hotel_name );
                            $is_addr_ready = ! empty( $hotel_addr );
                            $is_maps_ready = ! empty( $hotel_maps );
                            $is_wifi_ready = ! empty( $wifi_ssid );
                            $is_all_ready  = $is_name_ready && $is_addr_ready && $is_maps_ready && $is_wifi_ready;
                            ?>
                            <div class="mhbo-portal-readiness-grid">
                                <div class="mhbo-portal-readiness-item">
                                    <div class="mhbo-portal-readiness-item-head">
                                        <strong><?php esc_html_e('Property Name & Contact', 'modern-hotel-booking'); ?></strong>
                                        <?php if ( $is_name_ready ) : ?>
                                            <span class="mhbo-portal-readiness-badge is-ready">✓ Ready</span>
                                        <?php else : ?>
                                            <span class="mhbo-portal-readiness-badge is-warn">⚠️ Incomplete</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ( $is_name_ready ) : ?>
                                        <div class="mhbo-portal-readiness-val"><?php echo esc_html($hotel_name); ?></div>
                                        <?php if ( ! empty($hotel_email) ) : ?>
                                            <div class="mhbo-portal-readiness-sub"><?php echo esc_html($hotel_email); ?></div>
                                        <?php endif; ?>
                                        <div class="mhbo-portal-readiness-link-wrap"><a href="<?php echo esc_url(admin_url('admin.php?page=mhbo-settings&tab=business')); ?>" class="mhbo-portal-readiness-link"><?php esc_html_e('Edit in Business Info &rarr;', 'modern-hotel-booking'); ?></a></div>
                                    <?php else : ?>
                                        <span class="mhbo-portal-readiness-sub"><?php esc_html_e('Shown in portal header & email footers.', 'modern-hotel-booking'); ?></span>
                                        <div class="mhbo-portal-readiness-link-wrap"><a href="<?php echo esc_url(admin_url('admin.php?page=mhbo-settings&tab=business')); ?>" class="mhbo-portal-readiness-link"><?php esc_html_e('Set in Business Info &rarr;', 'modern-hotel-booking'); ?></a></div>
                                    <?php endif; ?>
                                </div>
                                <div class="mhbo-portal-readiness-item">
                                    <div class="mhbo-portal-readiness-item-head">
                                        <strong><?php esc_html_e('Google Maps & Directions', 'modern-hotel-booking'); ?></strong>
                                        <?php if ( $is_maps_ready ) : ?>
                                            <span class="mhbo-portal-readiness-badge is-ready">✓ Ready</span>
                                        <?php else : ?>
                                            <span class="mhbo-portal-readiness-badge is-optional"><?php esc_html_e('Optional', 'modern-hotel-booking'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="mhbo-portal-readiness-sub"><?php esc_html_e('Renders 1-click navigation in portal.', 'modern-hotel-booking'); ?></span>
                                    <div class="mhbo-portal-readiness-link-wrap"><a href="<?php echo esc_url(admin_url('admin.php?page=mhbo-settings&tab=business')); ?>" class="mhbo-portal-readiness-link"><?php echo $is_maps_ready ? esc_html__('Edit Maps Link &rarr;', 'modern-hotel-booking') : esc_html__('Add Maps URL &rarr;', 'modern-hotel-booking'); ?></a></div>
                                </div>
                                <div class="mhbo-portal-readiness-item">
                                    <div class="mhbo-portal-readiness-item-head">
                                        <strong><?php esc_html_e('Bank & Revolut Pay', 'modern-hotel-booking'); ?></strong>
                                        <?php if ( $has_offline_pay ) : ?>
                                            <span class="mhbo-portal-readiness-badge is-ready">✓ Configured</span>
                                        <?php else : ?>
                                            <span class="mhbo-portal-readiness-badge is-optional"><?php esc_html_e('Optional', 'modern-hotel-booking'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ( $has_offline_pay ) : ?>
                                        <div class="mhbo-portal-readiness-chips">
                                            <?php if ( $is_bank_active || ! empty($hotel_bank) ) : ?>
                                                <span class="mhbo-portal-readiness-chip is-bank">Bank</span>
                                            <?php endif; ?>
                                            <?php if ( $is_rev_active || ! empty($hotel_rev) ) : ?>
                                                <span class="mhbo-portal-readiness-chip is-revolut">Revolut</span>
                                            <?php endif; ?>
                                        </div>
                                        <div><a href="<?php echo esc_url(admin_url('admin.php?page=mhbo-settings&tab=business&subtab=banking')); ?>" class="mhbo-portal-readiness-link"><?php esc_html_e('Manage Offline Pay &rarr;', 'modern-hotel-booking'); ?></a></div>
                                    <?php else : ?>
                                        <span class="mhbo-portal-readiness-sub"><?php esc_html_e('Instructs offline/direct paying guests.', 'modern-hotel-booking'); ?></span>
                                        <div class="mhbo-portal-readiness-link-wrap"><a href="<?php echo esc_url(admin_url('admin.php?page=mhbo-settings&tab=business&subtab=banking')); ?>" class="mhbo-portal-readiness-link"><?php esc_html_e('Configure in Business Info &rarr;', 'modern-hotel-booking'); ?></a></div>
                                    <?php endif; ?>
                                </div>
                                <div class="mhbo-portal-readiness-item">
                                    <div class="mhbo-portal-readiness-item-head">
                                        <strong><?php esc_html_e('Guest Wi-Fi Credentials', 'modern-hotel-booking'); ?></strong>
                                        <?php if ( $is_wifi_ready ) : ?>
                                            <span class="mhbo-portal-readiness-badge is-ready">✓ Ready</span>
                                        <?php else : ?>
                                            <span class="mhbo-portal-readiness-badge is-optional"><?php esc_html_e('Optional', 'modern-hotel-booking'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ( $is_wifi_ready ) : ?>
                                        <div class="mhbo-portal-readiness-val"><?php echo esc_html($wifi_ssid); ?></div>
                                    <?php endif; ?>
                                    <span class="mhbo-portal-readiness-sub"><?php esc_html_e('Instant 1-click password copy for guests.', 'modern-hotel-booking'); ?></span>
                                </div>
                            </div>
                            <?php if ( $is_all_ready ) : ?>
                                <div class="mhbo-portal-readiness-all-ok">
                                    <span>🎉</span>
                                    <span><?php esc_html_e('All core property details are configured! Your Guest Portal is fully equipped to deliver an outstanding arrival experience.', 'modern-hotel-booking'); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_hotel_wifi_ssid"><?php echo esc_html(__('Guest Wi-Fi Network Name (SSID)', 'modern-hotel-booking')); ?></label>
                        <input type="text" id="mhbo_hotel_wifi_ssid" name="mhbo_hotel_wifi_ssid" value="<?php echo esc_attr($wifi_ssid); ?>" class="mhbo-form-input" placeholder="e.g. GrandHotel_Guest">
                        <p class="mhbo-form-help"><?php echo esc_html(__('Leave blank to hide the Wi-Fi card in the guest self-service portal.', 'modern-hotel-booking')); ?></p>
                    </div>

                    <div class="mhbo-form-group">
                        <label class="mhbo-form-label" for="mhbo_hotel_wifi_password"><?php echo esc_html(__('Guest Wi-Fi Password', 'modern-hotel-booking')); ?></label>
                        <input type="text" id="mhbo_hotel_wifi_password" name="mhbo_hotel_wifi_password" value="<?php echo esc_attr($wifi_pass); ?>" class="mhbo-form-input" placeholder="e.g. Welcome2026!">
                        <p class="mhbo-form-help"><?php echo esc_html(__('Guests can copy this password with 1 click from their verified portal screen.', 'modern-hotel-booking')); ?></p>
                    </div>

                    <div class="mhbo-form-group mhbo-span-full">
                        <label class="mhbo-form-label" for="mhbo_hotel_guest_instructions"><?php echo esc_html(__('Digital House Rules & Check-In Guide', 'modern-hotel-booking')); ?></label>
                        <textarea id="mhbo_hotel_guest_instructions" name="mhbo_hotel_guest_instructions" rows="4" class="large-text" placeholder="<?php echo esc_attr(__('e.g. Breakfast is served 7:00-10:30 AM in the Garden Pavilion. Front desk is staffed 24/7. Quiet hours begin at 10:00 PM.', 'modern-hotel-booking')); ?>"><?php echo esc_textarea($guest_guide); ?></textarea>
                        <p class="mhbo-form-help"><?php echo esc_html(__('Helpful instructions, breakfast hours, parking directions, and house rules. Rendered conditionally in the guest portal.', 'modern-hotel-booking')); ?></p>
                    </div>
                </div>
            </div>

            <!-- Card 10: System & Security -->
            <div class="mhbo-settings-section-card" id="mhbo-sec-security" data-setting-tier="advanced">
                <div class="mhbo-settings-section-header">
                    <div class="mhbo-settings-section-title-wrap">
                        <div class="mhbo-settings-section-icon"><span class="dashicons dashicons-shield"></span></div>
                        <div>
                            <h3 class="mhbo-settings-section-title"><?php echo esc_html(I18n::get_label('settings_section_security')); ?></h3>
                            <p class="mhbo-settings-section-desc"><?php echo esc_html(__('Frontend Pay-on-Arrival email verification, reverse proxy trust list for client IP detection, and plugin data retention.', 'modern-hotel-booking')); ?></p>
                        </div>
                    </div>
                </div>

                <div class="mhbo-settings-grid mhbo-grid-2col">
                    <div class="mhbo-form-group mhbo-span-full">
                        <div class="mhbo-switch-row">
                            <div class="mhbo-switch-info">
                                <span id="mhbo_require_email_verification_title" class="mhbo-switch-title"><?php echo esc_html(__('Require Email Verification Code for Pay-on-Arrival Bookings', 'modern-hotel-booking')); ?></span>
                                <p class="mhbo-switch-desc"><?php echo esc_html(__('Optional anti-spam & anti-calendar-blocking protection. Sends a 6-digit verification PIN to confirm the guest email address before creating a pending public frontend booking. Backend staff, Tablet Mode, iCal/OTA imports, and paid online checkouts are unaffected.', 'modern-hotel-booking')); ?></p>
                            </div>
                            <label class="mhbo-toggle-switch">
                                <input type="hidden" name="mhbo_require_email_verification" value="0">
                                <input type="checkbox" id="mhbo_require_email_verification" name="mhbo_require_email_verification" value="1" aria-labelledby="mhbo_require_email_verification_title" <?php checked(1, $ev_enabled); ?>>
                                <span class="mhbo-toggle-slider"></span>
                            </label>
                        </div>

                        <div class="mhbo-conditional-child" data-parent-toggle="mhbo_require_email_verification" style="<?php echo $ev_enabled ? '' : 'display:none;'; ?>">
                            <div class="mhbo-settings-grid mhbo-grid-2col" style="margin-top: 12px;">
                                <div class="mhbo-form-group">
                                    <label class="mhbo-form-label" for="mhbo_email_verification_ttl"><?php echo esc_html(__('Verification Code Expiry (Minutes)', 'modern-hotel-booking')); ?></label>
                                    <input type="number" id="mhbo_email_verification_ttl" name="mhbo_email_verification_ttl" value="<?php echo esc_attr( (string) $ev_ttl ); ?>" min="5" max="30" class="mhbo-form-input">
                                    <p class="mhbo-form-help"><?php echo esc_html(__('How long each single-use 6-digit code remains valid (5–30 minutes; recommended: 10).', 'modern-hotel-booking')); ?></p>
                                </div>
                                <div class="mhbo-form-group">
                                    <label class="mhbo-form-label" for="mhbo_email_verification_max_sends"><?php echo esc_html(__('Max Codes per Browser (15 Minutes)', 'modern-hotel-booking')); ?></label>
                                    <input type="number" id="mhbo_email_verification_max_sends" name="mhbo_email_verification_max_sends" value="<?php echo esc_attr( (string) $ev_max_sends ); ?>" min="2" max="15" class="mhbo-form-input">
                                    <p class="mhbo-form-help"><?php echo esc_html(__('Maximum verification emails a single browser session can request within 15 minutes (2–15; 60s resend cooldown applies).', 'modern-hotel-booking')); ?></p>
                                </div>

                                <div class="mhbo-form-group mhbo-span-full">
                                    <div class="mhbo-switch-row">
                                        <div class="mhbo-switch-info">
                                            <span id="mhbo_email_verification_limit_bookings_title" class="mhbo-switch-title"><?php echo esc_html(__('Limit Unpaid Pending Bookings per Browser / Email', 'modern-hotel-booking')); ?></span>
                                            <p class="mhbo-switch-desc"><?php echo esc_html(__('Optional. Prevent a single browser or email address (including +alias variations) from creating repeated unpaid pending reservations to block calendar availability.', 'modern-hotel-booking')); ?></p>
                                        </div>
                                        <label class="mhbo-toggle-switch">
                                            <input type="hidden" name="mhbo_email_verification_limit_bookings" value="0">
                                            <input type="checkbox" id="mhbo_email_verification_limit_bookings" name="mhbo_email_verification_limit_bookings" value="1" aria-labelledby="mhbo_email_verification_limit_bookings_title" <?php checked(1, $ev_limit_bookings); ?>>
                                            <span class="mhbo-toggle-slider"></span>
                                        </label>
                                    </div>

                                    <div class="mhbo-conditional-child" data-parent-toggle="mhbo_email_verification_limit_bookings" style="<?php echo $ev_limit_bookings ? '' : 'display:none;'; ?>">
                                        <div class="mhbo-settings-grid mhbo-grid-2col" style="margin-top: 10px;">
                                            <div class="mhbo-form-group">
                                                <label class="mhbo-form-label" for="mhbo_email_verification_max_bookings"><?php echo esc_html(__('Max Unpaid Pending Bookings', 'modern-hotel-booking')); ?></label>
                                                <input type="number" id="mhbo_email_verification_max_bookings" name="mhbo_email_verification_max_bookings" value="<?php echo esc_attr( (string) $ev_max_bookings ); ?>" min="1" max="50" class="mhbo-form-input">
                                                <p class="mhbo-form-help"><?php echo esc_html(__('Maximum verified Pay-on-Arrival bookings allowed per browser or email within the configured window (1–50).', 'modern-hotel-booking')); ?></p>
                                            </div>
                                            <div class="mhbo-form-group">
                                                <label class="mhbo-form-label" for="mhbo_email_verification_booking_window_hours"><?php echo esc_html(__('Limit Window (Hours)', 'modern-hotel-booking')); ?></label>
                                                <input type="number" id="mhbo_email_verification_booking_window_hours" name="mhbo_email_verification_booking_window_hours" value="<?php echo esc_attr( (string) $ev_window_hours ); ?>" min="1" max="168" class="mhbo-form-input">
                                                <p class="mhbo-form-help"><?php echo esc_html(__('Time window in hours before the pending-booking allowance resets (1–168 hours).', 'modern-hotel-booking')); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mhbo-form-group mhbo-span-full">
                                    <p class="mhbo-form-help" style="margin: 0;">
                                        <?php
                                        $emails_tab_url = admin_url('admin.php?page=mhbo-settings&tab=emails');
                                        echo wp_kses(
                                            sprintf(
                                                /* translators: %s: URL to Emails settings tab */
                                                __('Tip: Ensure outgoing WordPress email (SMTP) is working before enabling this option. You can customize the PIN email or send a test email in the <a href="%s">Emails tab</a> ("Guest: Identity Verification PIN").', 'modern-hotel-booking'),
                                                esc_url($emails_tab_url)
                                            ),
                                            array(
                                                'a' => array(
                                                    'href' => true,
                                                ),
                                            )
                                        );
                                        ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mhbo-form-group mhbo-span-full">
                        <label class="mhbo-form-label" for="mhbo_trusted_proxies"><?php echo esc_html(I18n::get_label('settings_label_proxies')); ?></label>
                        <textarea id="mhbo_trusted_proxies" name="mhbo_trusted_proxies" rows="3" class="large-text code" placeholder="127.0.0.1&#10;10.0.0.0/8&#10;172.16.0.0/12"><?php echo esc_textarea($proxies); ?></textarea>
                        <p class="mhbo-form-help"><?php echo esc_html(I18n::get_label('settings_desc_proxies')); ?></p>
                    </div>

                    <div class="mhbo-form-group mhbo-span-full">
                        <div class="mhbo-switch-row">
                            <div class="mhbo-switch-info">
                                <span id="mhbo_save_data_on_uninstall_title" class="mhbo-switch-title"><?php echo esc_html(I18n::get_label('settings_label_uninstall')); ?></span>
                                <p class="mhbo-switch-desc"><?php echo esc_html(I18n::get_label('settings_desc_uninstall')); ?></p>
                            </div>
                            <label class="mhbo-toggle-switch">
                                <input type="hidden" name="mhbo_save_data_on_uninstall" value="0">
                                <input type="checkbox" id="mhbo_save_data_on_uninstall" name="mhbo_save_data_on_uninstall" value="1" aria-labelledby="mhbo_save_data_on_uninstall_title" <?php checked(1, $keep_data); ?>>
                                <span class="mhbo-toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mhbo-advanced-settings-banner">
                <p><?php esc_html_e('Showing 4 essential settings sections. Optional & advanced sections (Guest Portal, Custom Fields, Guest CRM, Security, Shortcodes) are hidden to keep setup simple.', 'modern-hotel-booking'); ?></p>
                <button type="button" class="button button-secondary mhbo-show-all-settings-btn" data-settings-mode="all">
                    <?php esc_html_e('Show All Settings', 'modern-hotel-booking'); ?>
                </button>
            </div>

        </div>
        <?php
    }

    public static function render_labels_tab(): void {
        $wpml_active = I18n::is_wpml_active();
        $langs       = $wpml_active ? array( I18n::get_default_language() ) : I18n::get_available_languages();
        $catalog     = I18n::get_labels_catalog();

        // Add dynamic amenities to labels if configured.
        $amenities = get_option( 'mhbo_amenities_list' );
        if ( false === $amenities ) {
            $amenities = array(
                'wifi'      => I18n::get_label( 'label_free_wifi' ),
                'ac'        => I18n::get_label( 'label_air_conditioning' ),
                'tv'        => I18n::get_label( 'label_smart_tv' ),
                'breakfast' => I18n::get_label( 'label_breakfast_included' ),
                'pool'      => I18n::get_label( 'label_pool_view' ),
            );
        }
        $amenities = is_array( $amenities ) ? $amenities : array();
        if ( isset( $catalog['amenities']['labels'] ) && is_array( $catalog['amenities']['labels'] ) ) {
            foreach ( $amenities as $key => $label ) {
                if ( is_string( $label ) && '' !== $label ) {
                    $catalog['amenities']['labels'][ $key ] = $label;
                }
            }
        }

        // Tier Gating (Law 7 & User Specification):
        // Free keeps only Free; Starter keeps Free + Starter; Pro keeps all.
        $package_tier = class_exists( Tier::class ) ? Tier::get_package_tier() : 'free';
        $tier_order   = class_exists( Tier::class ) ? Tier::ORDER : array(
            'free'    => 0,
            'starter' => 1,
            'pro'     => 2,
        );
        $pkg_rank     = $tier_order[ $package_tier ] ?? 0;
        foreach ( $catalog as $cat_id => $cat_data ) {
            $cat_tier = $cat_data['tier'] ?? 'free';
            $cat_rank = $tier_order[ $cat_tier ] ?? 0;
            if ( $cat_rank > $pkg_rank ) {
                unset( $catalog[ $cat_id ] );
            }
        }

        global $wpdb;
        $saved_overrides = array();
        if ( $wpdb instanceof \wpdb && '' !== $wpdb->options ) {
            $like_pattern = $wpdb->esc_like( 'mhbo_label_' ) . '%';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Single bulk admin read avoids up to 2,308 per-option SELECTs on uncached hosts.
            $override_rows = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT option_name, option_value FROM %i WHERE option_name LIKE %s AND option_value != %s',
                    $wpdb->options,
                    $like_pattern,
                    ''
                )
            );
            if ( is_array( $override_rows ) ) {
                $prefix_len = strlen( 'mhbo_label_' );
                foreach ( $override_rows as $ov_row ) {
                    $opt_name = (string) ( $ov_row->option_name ?? '' );
                    if ( str_starts_with( $opt_name, 'mhbo_label_' ) ) {
                        $saved_overrides[ substr( $opt_name, $prefix_len ) ] = (string) ( $ov_row->option_value ?? '' );
                    }
                }
            }
        }
        $all_defaults = I18n::get_all_default_labels();

        $total_labels        = 0;
        $customized_count    = 0;
        $free_label_count    = 0;
        $starter_label_count = 0;
        $pro_label_count     = 0;
        $cat_custom_counts   = array();

        foreach ( $catalog as $cat_id => $cat_data ) {
            $cat_tier   = $cat_data['tier'] ?? 'free';
            $num_in_cat = count( $cat_data['labels'] );
            $total_labels += $num_in_cat;
            $cat_custom_counts[ $cat_id ] = 0;

            if ( 'free' === $cat_tier ) {
                $free_label_count += $num_in_cat;
            } elseif ( 'starter' === $cat_tier ) {
                $starter_label_count += $num_in_cat;
            } elseif ( 'pro' === $cat_tier ) {
                $pro_label_count += $num_in_cat;
            }

            foreach ( $cat_data['labels'] as $k => $desc ) {
                $existing_val = $saved_overrides[ $k ] ?? false;
                if ( false !== $existing_val && '' !== trim( (string) $existing_val ) ) {
                    ++$customized_count;
                    ++$cat_custom_counts[ $cat_id ];
                }
            }
        }

        $total_categories   = count( $catalog );
        $active_langs_count = count( $langs );
        ?>
        <div class="mhbo-settings-card-container">

            <!-- Search, Filter & Metrics Ribbon -->
            <div class="mhbo-settings-section-card" style="padding: 18px 24px; margin-bottom: 0;">
                <?php if ( $wpml_active ) : ?>
                    <?php I18n::render_wpml_managed_notice( 'strings' ); ?>
                <?php endif; ?>
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px;">
                    <div>
                        <h3 class="mhbo-settings-section-title" style="margin-bottom: 2px !important;"><?php echo esc_html( I18n::get_label( 'tab_labels' ) ); ?></h3>
                        <p class="mhbo-settings-section-desc">
                            <?php
                            /* translators: 1: placeholder example %s, 2: placeholder example %d */
                            printf( esc_html( I18n::get_label( 'settings_labels_desc' ) ), '<code>%s</code>', '<code>%d</code>' );
                            ?>
                        </p>
                        <div style="display: flex; align-items: center; gap: 8px; margin-top: 8px; flex-wrap: wrap;">
                            <span class="mhbo-badge" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px;">
                                <?php
                                /* translators: %d: Total count of translatable labels. */
                                echo esc_html( sprintf( __( '%d Total Labels', 'modern-hotel-booking' ), $total_labels ) );
                                ?>
                            </span>
                            <span class="mhbo-badge" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px;">
                                <?php
                                /* translators: %d: Total count of label categories. */
                                echo esc_html( sprintf( __( '%d Categories', 'modern-hotel-booking' ), $total_categories ) );
                                ?>
                            </span>
                            <span class="mhbo-badge" style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px;">
                                <?php
                                /* translators: %d: Count of active languages. */
                                echo esc_html( sprintf( __( '%d Active Languages', 'modern-hotel-booking' ), $active_langs_count ) );
                                ?>
                            </span>
                            <?php if ( $customized_count > 0 ) : ?>
                                <span class="mhbo-badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px;">
                                    <?php
                                    /* translators: %d: Count of customized labels. */
                                    echo esc_html( sprintf( __( '%d Customized', 'modern-hotel-booking' ), $customized_count ) );
                                    ?>
                                </span>
                            <?php endif; ?>
                            <?php if ( 'free' !== $package_tier ) : ?>
                                <span class="mhbo-badge" style="background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-size: 10.5px; font-weight: 600; padding: 2px 8px; border-radius: 999px;">
                                    <?php
                                    if ( 'starter' === $package_tier ) {
                                        /* translators: 1: Count of Core labels, 2: Count of Starter labels. */
                                        echo esc_html( sprintf( __( 'Core: %1$d | Starter: %2$d', 'modern-hotel-booking' ), $free_label_count, $starter_label_count ) );
                                    } else {
                                        /* translators: 1: Count of Core labels, 2: Count of Starter labels, 3: Count of Pro labels. */
                                        echo esc_html( sprintf( __( 'Core: %1$d | Starter: %2$d | Pro: %3$d', 'modern-hotel-booking' ), $free_label_count, $starter_label_count, $pro_label_count ) );
                                    }
                                    ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; min-width: 340px; flex: 1; max-width: 720px; justify-content: flex-end; flex-wrap: wrap;">
                        <button type="button" id="mhbo_toggle_all_cats" class="button button-secondary" data-label-expand="<?php esc_attr_e( 'Expand All', 'modern-hotel-booking' ); ?>" data-label-collapse="<?php esc_attr_e( 'Collapse All', 'modern-hotel-booking' ); ?>" style="height: 36px; line-height: 34px; padding: 0 10px; font-size: 12px; display: inline-flex; align-items: center; gap: 4px;" aria-expanded="false">
                            <span class="dashicons dashicons-arrow-down-alt2" id="mhbo_toggle_icon" style="font-size: 14px; width: 14px; height: 14px; line-height: 14px;" aria-hidden="true"></span>
                            <span id="mhbo_toggle_label"><?php esc_html_e( 'Expand All', 'modern-hotel-booking' ); ?></span>
                        </button>
                        <?php if ( 'free' !== $package_tier ) : ?>
                        <select id="mhbo_label_tier_select" class="mhbo-form-input" style="height: 36px; font-size: 13px; max-width: 135px;" aria-label="<?php esc_attr_e( 'Filter by edition tier', 'modern-hotel-booking' ); ?>">
                            <option value="all"><?php esc_html_e( 'All Tiers', 'modern-hotel-booking' ); ?></option>
                            <option value="free"><?php esc_html_e( 'Core / Free', 'modern-hotel-booking' ); ?> (<?php echo (int) $free_label_count; ?>)</option>
                            <option value="starter"><?php esc_html_e( 'Starter Tier', 'modern-hotel-booking' ); ?> (<?php echo (int) $starter_label_count; ?>)</option>
                            <?php if ( 'pro' === $package_tier ) : ?>
                            <option value="pro"><?php esc_html_e( 'Pro Tier', 'modern-hotel-booking' ); ?> (<?php echo (int) $pro_label_count; ?>)</option>
                            <?php endif; ?>
                        </select>
                        <?php endif; ?>
                        <select id="mhbo_label_category_select" class="mhbo-form-input" style="height: 36px; font-size: 13px; max-width: 220px;" aria-label="<?php esc_attr_e( 'Filter by label category', 'modern-hotel-booking' ); ?>">
                            <option value="all"><?php esc_html_e( 'All Categories', 'modern-hotel-booking' ); ?> (<?php echo (int) $total_categories; ?>)</option>
                            <?php foreach ( $catalog as $cat_id => $cat_data ) : ?>
                                <option value="<?php echo esc_attr( $cat_id ); ?>" data-tier="<?php echo esc_attr( $cat_data['tier'] ); ?>">
                                    <?php echo esc_html( $cat_data['title'] ); ?> (<?php echo count( $cat_data['labels'] ); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div style="display: flex; align-items: center; gap: 6px; flex: 1; min-width: 170px;">
                            <span class="dashicons dashicons-search" style="color: #64748b;"></span>
                            <input type="search" id="mhbo_label_search_input" class="mhbo-form-input" placeholder="<?php esc_attr_e( 'Filter labels by key or text...', 'modern-hotel-booking' ); ?>" style="height: 36px; font-size: 13px;" aria-label="<?php esc_attr_e( 'Search labels', 'modern-hotel-booking' ); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <?php
            foreach ( $catalog as $cat_id => $cat_data ) :
                $cat_tier   = $cat_data['tier'] ?? 'free';
                $card_icon  = ! empty( $cat_data['icon'] ) ? $cat_data['icon'] : 'dashicons-translation';
                $cat_custom = $cat_custom_counts[ $cat_id ] ?? 0;
                ?>
                <div class="mhbo-settings-section-card mhbo-label-group-card is-collapsed" data-group="<?php echo esc_attr( $cat_id ); ?>" data-tier="<?php echo esc_attr( $cat_tier ); ?>">
                    <div class="mhbo-settings-section-header" style="cursor: pointer; user-select: none;" role="button" tabindex="0" aria-expanded="false">
                        <div class="mhbo-settings-section-title-wrap" style="flex: 1;">
                            <div class="mhbo-settings-section-icon"><span class="dashicons <?php echo esc_attr( $card_icon ); ?>" aria-hidden="true"></span></div>
                            <div style="flex: 1;">
                                <h3 class="mhbo-settings-section-title" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span><?php echo esc_html( $cat_data['title'] ); ?></span>
                                    <?php if ( 'pro' === $cat_tier ) : ?>
                                        <span class="mhbo-tier-badge mhbo-tier-badge--pill mhbo-badge-pro">
                                            <span class="dashicons dashicons-awards" aria-hidden="true"></span> PRO
                                        </span>
                                    <?php elseif ( 'starter' === $cat_tier ) : ?>
                                        <span class="mhbo-tier-badge mhbo-tier-badge--pill mhbo-badge-starter">
                                            <span class="dashicons dashicons-star-filled" aria-hidden="true"></span> STARTER
                                        </span>
                                    <?php else : ?>
                                        <span class="mhbo-tier-badge mhbo-tier-badge--pill mhbo-badge-core">
                                            <span class="dashicons dashicons-admin-generic" aria-hidden="true"></span> CORE
                                        </span>
                                    <?php endif; ?>
                                    <?php if ( $cat_custom > 0 ) : ?>
                                        <span class="mhbo-badge mhbo-label-status-custom">
                                            <?php
                                            /* translators: %d: count of customized labels in category */
                                            echo esc_html( sprintf( __( '%d customized', 'modern-hotel-booking' ), $cat_custom ) );
                                            ?>
                                        </span>
                                    <?php endif; ?>
                                </h3>
                                <p class="mhbo-settings-section-desc">
                                <?php
                                    /* translators: %d: Number of labels in this category. */
                                    printf( esc_html__( '%d labels in this category', 'modern-hotel-booking' ), count( $cat_data['labels'] ) );
                                ?>
                                </p>
                            </div>
                            <span class="dashicons dashicons-arrow-down-alt2 mhbo-cat-chevron" aria-hidden="true"></span>
                        </div>
                    </div>

                    <div class="mhbo-settings-grid mhbo-cat-grid" style="gap: 16px;">
                        <?php
                        foreach ( $cat_data['labels'] as $key => $label_desc ) :
                            $val             = $saved_overrides[ $key ] ?? false;
                            $has_custom      = ( false !== $val && '' !== trim( (string) $val ) );
                            $default_label   = (string) ( $all_defaults[ $key ] ?? '' );
                            $placeholder_txt = ( '' !== $default_label && $default_label !== $key ) ? $default_label : $label_desc;
                            $search_haystack = strtolower( $key . ' ' . $label_desc . ' ' . $default_label . ' ' . $cat_tier );
                            ?>
                            <div class="mhbo-form-group mhbo-span-full mhbo-label-row" data-search="<?php echo esc_attr( $search_haystack ); ?>" data-tier="<?php echo esc_attr( $cat_tier ); ?>">
                                <div class="mhbo-label-row-head">
                                    <strong class="mhbo-label-row-title"><?php echo esc_html( $label_desc ); ?></strong>
                                    <div class="mhbo-label-row-meta">
                                        <?php if ( 'pro' === $cat_tier ) : ?>
                                            <span class="mhbo-tier-badge mhbo-badge-pro">
                                                <span class="dashicons dashicons-awards" aria-hidden="true"></span> PRO
                                            </span>
                                        <?php elseif ( 'starter' === $cat_tier ) : ?>
                                            <span class="mhbo-tier-badge mhbo-badge-starter">
                                                <span class="dashicons dashicons-star-filled" aria-hidden="true"></span> STARTER
                                            </span>
                                        <?php else : ?>
                                            <span class="mhbo-tier-badge mhbo-badge-core">
                                                <span class="dashicons dashicons-admin-generic" aria-hidden="true"></span> CORE
                                            </span>
                                        <?php endif; ?>

                                        <?php if ( $has_custom ) : ?>
                                            <span class="mhbo-badge mhbo-status-badge mhbo-label-status-custom">
                                                <?php esc_html_e( 'Customized', 'modern-hotel-booking' ); ?>
                                            </span>
                                            <button type="button" class="button button-small mhbo-label-revert-btn" title="<?php esc_attr_e( 'Clear overrides and revert to default translation', 'modern-hotel-booking' ); ?>">
                                                <?php esc_html_e( 'Revert', 'modern-hotel-booking' ); ?>
                                            </button>
                                        <?php else : ?>
                                            <span class="mhbo-badge mhbo-label-status-default">
                                                <?php esc_html_e( 'Default', 'modern-hotel-booking' ); ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="mhbo-badge mhbo-revert-badge" style="display:none;">
                                            ✓ <?php esc_html_e( 'Reverted (Save to apply)', 'modern-hotel-booking' ); ?>
                                        </span>
                                        <code class="mhbo-label-key-code"><?php echo esc_html( $key ); ?></code>
                                    </div>
                                </div>
                                <div class="mhbo-label-row-inputs">
                                    <?php if ( $wpml_active ) : ?>
                                        <?php
                                        $default_lang = $langs[0];
                                        $lang_val     = I18n::decode( false !== $val ? $val : '', $default_lang ) ?? '';
                                        ?>
                                        <div class="mhbo-label-lang-row">
                                            <span class="mhbo-badge mhbo-label-lang-badge">
                                                <?php echo esc_html( strtoupper( $default_lang ) ); ?>
                                            </span>
                                            <input type="text" name="mhbo_label_templates[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $lang_val ); ?>" placeholder="<?php echo esc_attr( $placeholder_txt ); ?>" class="mhbo-form-input mhbo-label-input">
                                        </div>
                                    <?php else : ?>
                                        <?php
                                        foreach ( $langs as $lang ) :
                                            $lang_val = I18n::decode( false !== $val ? $val : '', $lang ) ?? '';
                                            ?>
                                            <div class="mhbo-label-lang-row">
                                                <span class="mhbo-badge mhbo-label-lang-badge">
                                                    <?php echo esc_html( strtoupper( $lang ) ); ?>
                                                </span>
                                                <input type="text" name="mhbo_label_templates[<?php echo esc_attr( $key ); ?>][<?php echo esc_attr( $lang ); ?>]" value="<?php echo esc_attr( $lang_val ); ?>" placeholder="<?php echo esc_attr( $placeholder_txt ); ?>" class="mhbo-form-input mhbo-label-input">
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

        </div>
        <?php
    }

    public static function render_amenities_tab(): void {
        $amenities = get_option('mhbo_amenities_list');
        if (false === $amenities) {
            $amenities = array(
                'wifi'      => I18n::get_label('label_free_wifi'),
                'ac'        => I18n::get_label('label_air_conditioning'),
                'tv'        => I18n::get_label('label_smart_tv'),
                'breakfast' => I18n::get_label('label_breakfast_included'),
                'pool'      => I18n::get_label('label_pool_view'),
            );
        }
        $amenities = is_array($amenities) ? $amenities : array();
        ?>
        <div class="mhbo-settings-card-container">

            <!-- Card 1: Add New Amenity -->
            <div class="mhbo-settings-section-card">
                <div class="mhbo-settings-section-header">
                    <div class="mhbo-settings-section-title-wrap">
                        <div class="mhbo-settings-section-icon"><span class="dashicons dashicons-plus-alt2"></span></div>
                        <div>
                            <h3 class="mhbo-settings-section-title"><?php I18n::esc_html_e('label_add_new_amenity'); ?></h3>
                            <p class="mhbo-settings-section-desc"><?php I18n::esc_html_e('msg_room_amenities_desc'); ?></p>
                        </div>
                    </div>
                </div>

                <div class="mhbo-settings-grid">
                    <div class="mhbo-form-group mhbo-span-full">
                        <div style="display: flex; gap: 12px; align-items: center; max-width: 600px; flex-wrap: wrap;">
                            <input type="text" name="mhbo_new_amenity" placeholder="<?php esc_attr_e('e.g. Hot Tub, Ocean View, Mini Bar', 'modern-hotel-booking'); ?>" class="mhbo-form-input" style="flex: 1; min-width: 240px; height: 38px;">
                            <button type="submit" name="mhbo_add_amenity" value="1" class="button button-primary" style="height: 38px; padding: 0 20px; font-weight: 600;">
                                <?php I18n::esc_html_e('btn_add'); ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Configured Amenities Grid -->
            <div class="mhbo-settings-section-card">
                <div class="mhbo-settings-section-header">
                    <div class="mhbo-settings-section-title-wrap">
                        <div class="mhbo-settings-section-icon"><span class="dashicons dashicons-tag"></span></div>
                        <div>
                            <h3 class="mhbo-settings-section-title"><?php I18n::esc_html_e('label_room_amenities_title'); ?></h3>
                            <p class="mhbo-settings-section-desc">
                            <?php 
                                /* translators: %d: Number of active room amenities. */
                                printf( esc_html__('%d active amenities available for rooms & filters', 'modern-hotel-booking'), count($amenities) ); 
                            ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mhbo-settings-grid">
                    <div class="mhbo-form-group mhbo-span-full">
                        <?php if (count($amenities) === 0) : ?>
                            <div style="padding: 24px; text-align: center; color: #64748b; background: #f8fafc; border-radius: 8px; border: 1px dashed #cbd5e1;">
                                <?php I18n::esc_html_e('label_no_amenities_found'); ?>
                            </div>
                        <?php else : ?>
                            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 12px;">
                                <?php foreach ($amenities as $key => $label) : ?>
                                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                                        <div>
                                            <strong style="font-size: 13.5px; color: #0f172a; display: block;"><?php echo esc_html($label); ?></strong>
                                            <code style="font-size: 11px; color: #64748b; background: #e2e8f0; padding: 1px 6px; border-radius: 4px; margin-top: 3px; display: inline-block;"><?php echo esc_html($key); ?></code>
                                        </div>
                                        <button type="submit" name="mhbo_remove_amenity" value="<?php echo esc_attr($key); ?>"
                                            class="button button-link-delete"
                                            style="color: #ef4444; text-decoration: none; font-size: 13px; font-weight: 600; padding: 4px 8px;"
                                            data-mhbo-confirm="<?php echo esc_attr(I18n::get_label('label_are_you_sure')); ?>">
                                            <span class="dashicons dashicons-trash" style="font-size: 16px; width: 16px; height: 16px; margin-top: 2px;"></span>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
        <?php
    }

/**
     * Render an upgrade/upsell card when a commercial-only settings tab is accessed directly in Free builds.
     *
     * @param string $active_tab Sanitized active tab slug.
     * @return bool True if an upsell card was rendered for the tab, false otherwise.
     */
    public static function render_free_upsell_tab( string $active_tab ): bool {
        $free_upsell_tabs = array(
            'webhooks'    => array(
                __( 'REST API & Webhooks', 'modern-hotel-booking' ),
                __( 'Outgoing webhooks and API automation require Modern Hotel Booking Pro.', 'modern-hotel-booking' ),
            ),
            'performance' => array(
                __( 'Performance & Caching', 'modern-hotel-booking' ),
                __( 'Object cache telemetry and manual cache purge controls require Modern Hotel Booking Pro.', 'modern-hotel-booking' ),
            ),
            'gdpr'        => array(
                __( 'GDPR & Privacy', 'modern-hotel-booking' ),
                __( 'GDPR consent automation and retention controls require Modern Hotel Booking Pro.', 'modern-hotel-booking' ),
            ),
            'deposits'    => array(
                __( 'Deposits & Balances', 'modern-hotel-booking' ),
                __( 'Deposit scheduling and balance collection require Modern Hotel Booking Pro.', 'modern-hotel-booking' ),
            ),
            'reviews'     => array(
                __( 'Guest Reviews', 'modern-hotel-booking' ),
                __( 'Automated guest review workflows require Modern Hotel Booking Pro.', 'modern-hotel-booking' ),
            ),
            'themes'      => array(
                __( 'Booking Themes', 'modern-hotel-booking' ),
                __( 'Premium booking theme customization requires Modern Hotel Booking Pro.', 'modern-hotel-booking' ),
            ),
            'backup'      => array(
                __( 'Backup & Restore', 'modern-hotel-booking' ),
                __( 'Encrypted backup and disaster recovery require Modern Hotel Booking Pro.', 'modern-hotel-booking' ),
            ),
            'payments'    => array(
                __( 'Payment Gateways', 'modern-hotel-booking' ),
                __( 'Stripe, PayPal, and Braintree integrations require Modern Hotel Booking Starter or Pro.', 'modern-hotel-booking' ),
            ),
            'tax'         => array(
                __( 'Tax & VAT', 'modern-hotel-booking' ),
                __( 'Advanced tax and VAT rules require Modern Hotel Booking Starter or Pro.', 'modern-hotel-booking' ),
            ),
            'invoices'    => array(
                __( 'Invoices', 'modern-hotel-booking' ),
                __( 'PDF invoice templates require Modern Hotel Booking Starter or Pro.', 'modern-hotel-booking' ),
            ),
            'access'      => array(
                __( 'Key Lockbox & Smart Access Control', 'modern-hotel-booking' ),
                __( 'Automated self check-in PINs, smart lock integrations, and checkout lockbox resets require Modern Hotel Booking Pro.', 'modern-hotel-booking' ),
            ),
        );

        if ( ! isset( $free_upsell_tabs[ $active_tab ] ) ) {
            return false;
        }

        [$upsell_title, $upsell_desc] = $free_upsell_tabs[ $active_tab ];
        if ( class_exists( Upsell::class ) ) {
            Upsell::render_card( $upsell_title, $upsell_desc );
        } else {
            AdminUI::render_card_start( $upsell_title );
            echo '<p>' . esc_html( $upsell_desc ) . '</p>';
            AdminUI::render_card_end();
        }

        return true;
    }
    
}
