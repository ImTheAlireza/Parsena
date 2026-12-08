<?php
/**
 * Elementor Widget Adapter: Ashna Login & Registration Card.
 * All logic and rendering run from the single protected core (Ashna_Elementor).
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Ashna_Elementor_Login_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'ashna_otp_login_widget';
	}

	public function get_title() {
		return 'فرم ورود و ثبت‌نام یکبارمصرف (آشنا)';
	}

	public function get_icon() {
		return 'eicon-lock-user';
	}

	public function get_categories() {
		return array( 'ashna-otp', 'general' );
	}

	public function get_keywords() {
		return array( 'otp', 'login', 'sms', 'ashna', 'ورود', 'ثبت نام', 'پیامک', 'آشنا', 'موبایل' );
	}

	protected function register_controls() {
		if ( class_exists( 'Ashna_Elementor' ) ) {
			Ashna_Elementor::register_login_widget_controls( $this );
		}
	}

	protected function render() {
		if ( class_exists( 'Ashna_Elementor' ) ) {
			Ashna_Elementor::render_login_widget( $this );
		}
	}
}
