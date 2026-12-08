<?php
/**
 * Elementor Widget Adapter: Ashna Modal Trigger Button.
 * All logic and rendering run from the single protected core (Ashna_Elementor).
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Ashna_Elementor_Modal_Button_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'ashna_otp_modal_button_widget';
	}

	public function get_title() {
		return 'دکمه پاپ‌آپ ورود سریع (آشنا)';
	}

	public function get_icon() {
		return 'eicon-button';
	}

	public function get_categories() {
		return array( 'ashna-otp', 'general' );
	}

	public function get_keywords() {
		return array( 'otp', 'button', 'modal', 'popup', 'ashna', 'آشنا', 'دکمه', 'ورود', 'پاپ آپ', 'هدر' );
	}

	protected function register_controls() {
		if ( class_exists( 'Ashna_Elementor' ) ) {
			Ashna_Elementor::register_modal_button_widget_controls( $this );
		}
	}

	protected function render() {
		if ( class_exists( 'Ashna_Elementor' ) ) {
			Ashna_Elementor::render_modal_button_widget( $this );
		}
	}
}
