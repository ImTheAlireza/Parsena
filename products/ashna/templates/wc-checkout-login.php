<?php
/**
 * WooCommerce Checkout OTP Login Wrapper Template
 *
 * Keeps Ashna as the single checkout sign-in form whenever a theme or builder
 * loads checkout/form-login.php directly.
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() && Ashna_Helper::get_option( 'wc_checkout_otp_box', 1 ) && class_exists( 'Ashna_WooCommerce' ) ) {
	Ashna_WooCommerce::instance()->render_checkout_otp_box();
}
