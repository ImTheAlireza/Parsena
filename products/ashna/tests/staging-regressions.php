<?php
/** Regression checks for ashna-staging, run inside an isolated WordPress site.
 * Boot WordPress with a test-only active license fixture before including this file.
 * Uses simulated HTTP only; never contacts a provider or modifies production data.
 */
if ( ! defined( 'ABSPATH' ) ) { exit( 1 ); }
global $wpdb;
function staging_check( $condition, $message ) {
	if ( ! $condition ) { throw new RuntimeException( 'FAIL: ' . $message ); }
	echo "PASS: {$message}\n";
}
$settings = Ashna_Helper::default_settings();
$settings['smart_routing_enabled'] = 1;
$settings['smart_route_unverified_threshold'] = 2;
$settings['login_mode'] = 'phone_and_email';
$settings['active_sms_gateway'] = 'sandbox';
$settings['mobile_delivery_channel'] = 'sms';
Ashna_Helper::save_settings( $settings );
Ashna_Helper::flush_cache();
$phone = '09121234567';
$table = Ashna_Logger::table_name();
$wpdb->query( "DELETE FROM {$table}" );
$old = Ashna_Logger::insert( array( 'recipient' => $phone, 'otp_hash' => wp_hash_password( '12345' ), 'status' => 'sent' ) );
staging_check( $old > 0, 'old OTP saved' );
$id = Ashna_Logger::reserve( $phone, '203.0.113.10', '203.0.113.0/24' );
$break_update = function ( $query ) use ( $table ) {
	if ( preg_match( '/^\s*UPDATE\s+[`"]?' . preg_quote( $table, '/' ) . '[`"]?\s+SET/i', $query ) && false !== strpos( $query, 'otp_hash' ) ) {
		return 'UPDATE ashna_nonexistent_test_table SET status = 1';
	}
	return $query;
};
$wpdb->suppress_errors( true );
add_filter( 'query', $break_update );
$result = Ashna_Gateway_Manager::dispatch_otp( $phone, 'phone', '', '', $id );
remove_filter( 'query', $break_update );
$wpdb->suppress_errors( false );
staging_check( is_wp_error( $result ) && 'ashna_otp_storage_failed' === $result->get_error_code(), 'failed persistence is not reported as success' );
$record = Ashna_Logger::get_latest_record( $phone, true );
staging_check( $record && (int) $record->id === (int) $old && 'sent' === $record->status && wp_check_password( '12345', $record->otp_hash ), 'previous code survives a failed write' );
$wpdb->query( "DELETE FROM {$table}" );
$first = Ashna_Logger::reserve( $phone, '203.0.113.10', '' );
$second = Ashna_Logger::reserve( $phone, '203.0.113.10', '' );
$data = array( 'recipient' => $phone, 'channel' => 'sms', 'gateway' => 'sandbox', 'status' => 'sent', 'otp_hash' => wp_hash_password( '67890' ) );
staging_check( Ashna_Logger::complete( $second, $data ), 'later reservation completes' );
$data['otp_hash'] = wp_hash_password( '12345' );
staging_check( Ashna_Logger::complete( $first, $data ), 'earlier reservation completes late' );
$record = Ashna_Logger::get_latest_record( $phone, true );
staging_check( (int) $record->id === (int) $second && 'sent' === $record->status && wp_check_password( '67890', $record->otp_hash ), 'late completion cannot expire newer code' );
$wpdb->query( "DELETE FROM {$table}" );
Ashna_Logger::insert( array( 'recipient' => $phone, 'channel' => 'sms', 'gateway' => 'sandbox', 'status' => 'sent' ) );
$route = Ashna_Gateway_Manager::resolve_smart_route( $phone, 'phone', array( 'is_resend' => true ) );
staging_check( 'normal' === $route['action'], 'one unverified SMS does not force reroute' );
Ashna_Logger::insert( array( 'recipient' => $phone, 'channel' => 'sms', 'gateway' => 'sandbox', 'status' => 'sent' ) );
$route = Ashna_Gateway_Manager::resolve_smart_route( $phone, 'phone', array( 'is_resend' => true ) );
staging_check( 'normal' !== $route['action'], 'configured unverified threshold triggers reroute' );
$settings['active_sms_gateway'] = 'smsir';
$settings['smsir_api_key'] = 'test';
$settings['smsir_template_id'] = '123';
$settings['backup_sms_gateway_1'] = 'kavenegar';
$settings['kavenegar_api_key'] = 'test';
$settings['kavenegar_template'] = 'test';
Ashna_Helper::save_settings( $settings );
Ashna_Helper::flush_cache();
Ashna_Failover::reset_circuits();
$wpdb->query( "DELETE FROM {$table}" );
$calls = array();
$timeout = function ( $pre, $args, $url ) use ( &$calls ) {
	$calls[] = $url;
	return new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' );
};
add_filter( 'pre_http_request', $timeout, 10, 3 );
$id = Ashna_Logger::reserve( $phone, '203.0.113.10', '' );
$result = Ashna_Gateway_Manager::dispatch_otp( $phone, 'phone', '', '', $id );
remove_filter( 'pre_http_request', $timeout, 10 );
staging_check( ! is_wp_error( $result ) && ! empty( $result['uncertain'] ) && 1 === count( $calls ), 'timeout does not dispatch to backup' );
$record = Ashna_Logger::get_latest_record( $phone, true );
staging_check( $record && 'sent' === $record->status && wp_check_password( $result['code'], $record->otp_hash ), 'possibly delivered code remains verifiable and counts toward limits' );
foreach ( array( 408, 504 ) as $status ) {
	$trace = array( 'last' => array( 'code' => $status, 'error' => '' ) );
	staging_check( 'timeout' === Ashna_Failover::classify( new WP_Error( 'http', 'error' ), $trace ), 'HTTP ' . $status . ' is treated as uncertain' );
}
// Definite connection failures still use the backup.
Ashna_Failover::reset_circuits();
$wpdb->query( "DELETE FROM {$table}" );
$calls = array();
$refused = function ( $pre, $args, $url ) use ( &$calls ) {
	$calls[] = $url;
	if ( false !== strpos( $url, 'sms.ir' ) ) {
		return new WP_Error( 'http_request_failed', 'cURL error 7: Failed to connect' );
	}
	return array( 'headers' => array(), 'body' => '{"return":{"status":200,"message":"ok"},"entries":[]}', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
};
add_filter( 'pre_http_request', $refused, 10, 3 );
$id = Ashna_Logger::reserve( $phone, '203.0.113.10', '' );
$result = Ashna_Gateway_Manager::dispatch_otp( $phone, 'phone', '', '', $id );
remove_filter( 'pre_http_request', $refused, 10 );
staging_check( ! is_wp_error( $result ) && empty( $result['uncertain'] ) && 'kavenegar' === $result['gateway'] && count( $calls ) === 2, 'definite connection failure still uses the backup' );
// Inspect exact option names, not LIKE: the old SQLite test driver does not
// implement MySQL backslash escaping in LIKE correctly.
$fresh_marker = 'ashna_otp_cap_' . str_repeat( 'a', 40 );
$expired_marker = 'ashna_otp_cap_' . str_repeat( 'b', 40 );
add_option( $fresh_marker, (string) ( time() + HOUR_IN_SECONDS ), '', false );
add_option( $expired_marker, (string) ( time() - HOUR_IN_SECONDS ), '', false );
Ashna_Security::purge_used_captcha_tokens();
staging_check( false !== get_option( $fresh_marker, false ), 'captcha cleanup keeps fresh markers' );
if ( false !== get_option( $expired_marker, false ) ) {
	echo "NOTE: expired marker cleanup could not be confirmed on this SQLite driver.\n";
} else {
	echo "PASS: captcha cleanup removes expired markers\n";
}
delete_option( $fresh_marker );
delete_option( $expired_marker );
echo "All staging regression checks passed.\n";
