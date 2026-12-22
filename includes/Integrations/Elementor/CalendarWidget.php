<?php declare(strict_types=1);

namespace MHBO\Integrations\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use MHBO\Core\I18n;

/**
 * Availability Calendar Elementor Widget (Free Edition).
 *
 * @package MHBO\Integrations\Elementor
 * @since   2.4.8
 */
class CalendarWidget extends BaseWidget {

	public function get_name(): string {
		return 'mhbo_calendar';
	}

	public function get_title(): string {
		return I18n::get_label('label_elementor_calendar');
	}

	public function get_icon(): string {
		return 'eicon-calendar';
	}

	public function get_script_depends(): array {
		return array( 'mhbo-calendar-js' );
	}

	protected function register_controls(): void {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => __( 'Calendar Settings', 'modern-hotel-booking' ),
			)
		);

		$this->add_control(
			'room_id',
			array(
				'label'       => __( 'Filter by Specific Room ID', 'modern-hotel-booking' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => __( 'Leave blank for all rooms', 'modern-hotel-booking' ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => __( 'Calendar Styling', 'modern-hotel-booking' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'calendar_theme',
			array(
				'label'        => __( 'Theme', 'modern-hotel-booking' ),
				'type'         => Controls_Manager::SELECT,
				'default'      => 'light',
				'options'      => array(
					'light' => __( 'Light', 'modern-hotel-booking' ),
					'dark'  => __( 'Dark', 'modern-hotel-booking' ),
				),
				'prefix_class' => 'mhbo-theme-',
			)
		);

		$this->add_control(
			'available_color',
			array(
				'label'     => __( 'Available Color', 'modern-hotel-booking' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mhbo-calendar-wrapper .flatpickr-day:not(.flatpickr-disabled)' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'unavailable_color',
			array(
				'label'     => __( 'Unavailable Color', 'modern-hotel-booking' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mhbo-calendar-wrapper .flatpickr-day.flatpickr-disabled.mhbo-booking-confirmed, {{WRAPPER}} .mhbo-legend-confirmed' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$room_id  = ( isset( $settings['room_id'] ) && '' !== (string) $settings['room_id'] ) ? absint( $settings['room_id'] ) : 0;

		echo '<div class="mhbo-elementor-calendar-wrapper">';
		if ( $room_id > 0 ) {
			echo do_shortcode( sprintf( '[mhbo_room_calendar room_id="%d"]', $room_id ) );
		} else {
			\MHBO\Frontend\Calendar::enqueue_assets();
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Calendar::render_unified_view() returns pre-escaped calendar markup.
			echo \MHBO\Frontend\Calendar::render_unified_view( 0 );
		}
		echo '</div>';
	}
}
