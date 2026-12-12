<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Removes settings and secrets, caches, rate-limit counters, scheduled events and the
 * Telegram message map. Business data is kept on purpose: customer CRM notes, order
 * meta (tracking codes, receipt records) and private receipt images. Deleting them is
 * irreversible, so it is left to the store owner.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$rasadkhaneh_options = array(
	'rasadkhaneh_settings',
	'rasadkhaneh_print_templates',
	'rasadkhaneh_c2c_settings',
	'rasadkhaneh_message_templates',
	'rasadkhaneh_sms_log_db_ver',
	'rasadkhaneh_tg_webhook_secret',
	'rasadkhaneh_site_id',
	'rasadkhaneh_bot_msg_map',
	'rasadkhaneh_tg_last_reports',
	'rasadkhaneh_reports_cache_ver',
	'rasadkhaneh_products_cache_ver',
	'rasadkhaneh_customers_cache_ver',
	'rasadkhaneh_legacy_migrated',
	'rasadkhaneh_legacy_order_page',
	'rasadkhaneh_legacy_product_page',
);
foreach ( $rasadkhaneh_options as $rasadkhaneh_option ) {
	delete_option( $rasadkhaneh_option );
}

// Per-message reply-tracking rows written by older versions, plus cached transients and rate-limit counters.
$rasadkhaneh_like_patterns = array(
	$wpdb->esc_like( 'rasadkhaneh_msg_' ) . '%',
	'_transient_rasadkhaneh%',
	'_transient_timeout_rasadkhaneh%',
	'_transient_sb_trk_rl_%',
	'_transient_timeout_sb_trk_rl_%',
);
foreach ( $rasadkhaneh_like_patterns as $rasadkhaneh_pattern ) {
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $rasadkhaneh_pattern ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

foreach ( array( 'rasadkhaneh_telegram_cron_tick', 'rasadkhaneh_send_order_alert' ) as $rasadkhaneh_hook ) {
	wp_clear_scheduled_hook( $rasadkhaneh_hook );
}

$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}rasadkhaneh_sms_logs" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
