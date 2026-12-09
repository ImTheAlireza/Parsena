<?php
/**
 * Tutor LMS Guest Login Replacement Template
 *
 * Keeps learners on their current course page (or sends them to the Tutor Dashboard)
 * with zero-password OTP / Passkey authentication.
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_user_logged_in() && class_exists( 'Ashna_Frontend' ) ) {
	global $wp;
	$redirect_to = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( Ashna_Helper::as_string( wp_unslash( $_REQUEST['redirect_to'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '' === $redirect_to && isset( $wp ) && is_object( $wp ) && isset( $wp->request ) ) {
		$redirect_to = home_url( add_query_arg( array(), $wp->request ) );
	}
	Ashna_Frontend::instance()->enqueue_assets( true );
	echo '<div class="ashna-tutor-login-wrap" dir="rtl">';
	echo Ashna_Frontend::get_login_form_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in login-form template.
		array(
			'redirect' => $redirect_to,
			'context'  => 'lms-tutor',
		)
	);
	echo '</div>';
}
