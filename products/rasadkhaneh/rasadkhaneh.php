<?php
/**
 * Plugin Name:       رصدخانه — میز کار سفارش‌های ووکامرس
 * Plugin URI:        https://github.com/ImTheAlireza/Parsena
 * Description:       رصدخانه، اتاق فرمان سفارش‌های ووکامرس: دید کامل بر سفارش‌ها، پیگیری مشتری، ربات و گروه تلگرام و گزارش‌های فروش.
 * Version:           2.3.1
 * Author:            Rasadkhaneh
 * Text Domain:       rasadkhaneh
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RASADKHANEH_VERSION', '2.3.1' );
define( 'RASADKHANEH_FILE', __FILE__ );
define( 'RASADKHANEH_PATH', plugin_dir_path( __FILE__ ) );
define( 'RASADKHANEH_URL', plugin_dir_url( __FILE__ ) );
define( 'RASADKHANEH_BASENAME', plugin_basename( __FILE__ ) );

if ( ! defined( 'RASADKHANEH_TG_HUB_URL' ) ) {
	define( 'RASADKHANEH_TG_HUB_URL', 'https://rasadkhaneh.411ir324.workers.dev' );
}

/**
 * Check WooCommerce dependency.
 */
function rasadkhaneh_missing_wc_notice() {
	?>
	<div class="notice notice-error">
		<p><?php esc_html_e( 'افزونه «رصدخانه» برای اجرا نیاز به ووکامرس فعال دارد.', 'rasadkhaneh' ); ?></p>
	</div>
	<?php
}

function rasadkhaneh_load_textdomain() {
	load_plugin_textdomain( 'rasadkhaneh', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'rasadkhaneh_load_textdomain' );

function rasadkhaneh_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'rasadkhaneh_missing_wc_notice' );
		return;
	}

	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-date.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-roles.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-statuses.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-admin.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-api.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-tracking.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-telegram.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-print.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-card-to-card.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-messages.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-sms-log.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-activity-log.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-wizard.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-logistics-providers.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-logistics.php';
	require_once RASADKHANEH_PATH . 'includes/class-rasadkhaneh-warehouse.php';
	require_once RASADKHANEH_PATH . 'includes/class-legacy-bridge.php';

	Rasadkhaneh_Roles::ensure_roles();
	Rasadkhaneh_Roles::init_hooks();
	Rasadkhaneh_Statuses::instance();
	Rasadkhaneh_Admin::instance();
	Rasadkhaneh_API::instance();
	Rasadkhaneh_Tracking::instance();
	Rasadkhaneh_Telegram::instance();
	Rasadkhaneh_Print::instance();
	Rasadkhaneh_Card_To_Card::instance();
	Rasadkhaneh_Messages::instance();
	Rasadkhaneh_Sms_Log::instance();
	Rasadkhaneh_Activity_Log::instance();
	Rasadkhaneh_Wizard::instance();
	Rasadkhaneh_Logistics::instance();
	Rasadkhaneh_Warehouse::instance();
}
add_action( 'plugins_loaded', 'rasadkhaneh_init' );

/**
 * Declare HPOS compatibility.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
