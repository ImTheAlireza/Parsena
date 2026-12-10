<?php
/**
 * Plugin Name: Rasadkhaneh — Fake Orders (تست سفارش)
 * Description: Creates fake WooCommerce orders for testing Rasadkhaneh. Supports manual generation and automatic generation every 5 minutes via WP-Cron.
 * Version: 1.0.0
 * Author: Rasadkhaneh
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * Text Domain: rasadkhaneh-fake-orders
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SFOG_VERSION', '1.0.0' );
define( 'SFOG_OPTION', 'sfog_settings' );
define( 'SFOG_CRON_HOOK', 'sfog_generate_fake_order_event' );

/*
 * Test-only guard. This tool creates fake orders and changes real order data, so it runs only on local or
 * development sites, or when SFOG_ALLOW_FAKE_ORDERS is set to true in wp-config.php. On any other site no hook
 * is registered and the plugin does nothing except show a notice.
 */
function sfog_is_test_environment() {
	if ( defined( 'WP_ENVIRONMENT_TYPE' ) && in_array( WP_ENVIRONMENT_TYPE, array( 'local', 'development' ), true ) ) {
		return true;
	}
	return defined( 'SFOG_ALLOW_FAKE_ORDERS' ) && true === SFOG_ALLOW_FAKE_ORDERS;
}

if ( ! sfog_is_test_environment() ) {
	function sfog_disabled_notice() {
		if ( current_user_can( 'manage_options' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'ابزار سفارش فیک فقط برای محیط تست فعال است. این افزونه را روی سایت واقعی نصب یا فعال نکنید، یا برای تست صریحاً SFOG_ALLOW_FAKE_ORDERS را true کنید.', 'rasadkhaneh-fake-orders' ) . '</p></div>';
		}
	}
	add_action( 'admin_notices', 'sfog_disabled_notice' );
	return;
}

register_activation_hook( __FILE__, 'sfog_activate' );
register_deactivation_hook( __FILE__, 'sfog_deactivate' );

function sfog_default_settings() {
	return array(
		'enabled'          => 0,
		'interval_minutes' => 5,
		'orders_per_run'   => 1,
		'last_run'         => 0,
		'last_order_id'    => 0,
		'total_generated'  => 0,
	);
}

function sfog_get_settings() {
	$defaults = sfog_default_settings();
	$opts     = get_option( SFOG_OPTION, array() );
	if ( ! is_array( $opts ) ) {
		$opts = array();
	}
	return wp_parse_args( $opts, $defaults );
}

function sfog_update_settings( $new ) {
	$settings = sfog_get_settings();
	$settings = array_merge( $settings, $new );
	update_option( SFOG_OPTION, $settings );
	return $settings;
}

function sfog_activate() {
	sfog_reschedule_cron();
}

function sfog_deactivate() {
	wp_clear_scheduled_hook( SFOG_CRON_HOOK );
}

add_filter( 'cron_schedules', 'sfog_cron_schedules' );
function sfog_cron_schedules( $schedules ) {
	$schedules['sfog_every_5_minutes'] = array(
		'interval' => 5 * MINUTE_IN_SECONDS,
		'display'  => 'Every 5 Minutes (Rasadkhaneh Fake Orders)',
	);
	$schedules['sfog_every_10_minutes'] = array(
		'interval' => 10 * MINUTE_IN_SECONDS,
		'display'  => 'Every 10 Minutes (Rasadkhaneh Fake Orders)',
	);
	$schedules['sfog_every_15_minutes'] = array(
		'interval' => 15 * MINUTE_IN_SECONDS,
		'display'  => 'Every 15 Minutes (Rasadkhaneh Fake Orders)',
	);
	return $schedules;
}

function sfog_schedule_name( $minutes ) {
	$minutes = (int) $minutes;
	if ( $minutes <= 5 ) {
		return 'sfog_every_5_minutes';
	}
	if ( $minutes <= 10 ) {
		return 'sfog_every_10_minutes';
	}
	return 'sfog_every_15_minutes';
}

function sfog_reschedule_cron() {
	wp_clear_scheduled_hook( SFOG_CRON_HOOK );
	$settings = sfog_get_settings();
	if ( ! empty( $settings['enabled'] ) ) {
		$schedule = sfog_schedule_name( $settings['interval_minutes'] );
		if ( ! wp_next_scheduled( SFOG_CRON_HOOK ) ) {
			wp_schedule_event( time() + 60, $schedule, SFOG_CRON_HOOK );
		}
	}
}

add_action( SFOG_CRON_HOOK, 'sfog_cron_generate' );
function sfog_cron_generate() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	$settings = sfog_get_settings();
	if ( empty( $settings['enabled'] ) ) {
		return;
	}
	$count = max( 1, min( 5, (int) $settings['orders_per_run'] ) );
	for ( $i = 0; $i < $count; $i++ ) {
		sfog_create_fake_order();
	}
}

add_action( 'before_woocommerce_init', 'sfog_declare_hpos' );
function sfog_declare_hpos() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}

add_action( 'admin_menu', 'sfog_admin_menu' );
function sfog_admin_menu() {
	add_submenu_page(
		'woocommerce',
		'سفارش‌های فیک',
		'سفارش‌های فیک (تست)',
		'manage_woocommerce',
		'sfog-generator',
		'sfog_render_admin_page'
	);
}

add_action( 'admin_init', 'sfog_handle_actions' );
function sfog_handle_actions() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	if ( isset( $_POST['sfog_action'] ) && $_POST['sfog_action'] === 'save_settings' ) {
		check_admin_referer( 'sfog_save_settings' );
		$enabled  = isset( $_POST['sfog_enabled'] ) ? 1 : 0;
		$interval = (int) ( $_POST['sfog_interval'] ?? 5 );
		if ( ! in_array( $interval, array( 5, 10, 15 ), true ) ) {
			$interval = 5;
		}
		$per_run = max( 1, min( 5, (int) ( $_POST['sfog_per_run'] ?? 1 ) ) );
		sfog_update_settings( array(
			'enabled'          => $enabled,
			'interval_minutes' => $interval,
			'orders_per_run'   => $per_run,
		) );
		sfog_reschedule_cron();
		add_settings_error( 'sfog', 'sfog_saved', 'تنظیمات ذخیره شد.', 'updated' );
	}

	if ( isset( $_POST['sfog_action'] ) && $_POST['sfog_action'] === 'generate_now' ) {
		check_admin_referer( 'sfog_generate_now' );
		$count   = max( 1, min( 20, (int) ( $_POST['sfog_count'] ?? 1 ) ) );
		$created = 0;
		for ( $i = 0; $i < $count; $i++ ) {
			$id = sfog_create_fake_order();
			if ( $id ) {
				$created++;
			}
		}
		add_settings_error( 'sfog', 'sfog_generated', sprintf( '%d سفارش فیک ساخته شد.', $created ), 'updated' );
	}

	if ( isset( $_POST['sfog_action'] ) && $_POST['sfog_action'] === 'fix_emails' ) {
		check_admin_referer( 'sfog_fix_emails' );
		$fixed = sfog_fix_broken_emails();
		add_settings_error( 'sfog', 'sfog_fixed', sprintf( 'ایمیل %d سفارش فیک اصلاح شد.', $fixed ), 'updated' );
	}
}

function sfog_render_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$settings = sfog_get_settings();
	settings_errors( 'sfog' );
	$next = wp_next_scheduled( SFOG_CRON_HOOK );
	?>
	<div class="wrap" dir="rtl" style="max-width:860px">
		<h1>تولیدکننده سفارش فیک</h1>
		<p>این افزونه برای تست <strong>رصدخانه</strong> سفارش‌های فیک ووکامرس می‌سازد.</p>

		<div style="background:#fff;border:1px solid #dcdcde;padding:20px;border-radius:8px;margin:16px 0">
			<h2 style="margin-top:0">ساخت دستی</h2>
			<form method="post">
				<?php wp_nonce_field( 'sfog_generate_now' ); ?>
				<input type="hidden" name="sfog_action" value="generate_now">
				<label>تعداد سفارش:
					<input type="number" name="sfog_count" value="5" min="1" max="20" style="width:90px">
				</label>
				<button type="submit" class="button button-primary">ساخت سفارش فیک</button>
			</form>
		</div>

		<div style="background:#fff;border:1px solid #dcdcde;padding:20px;border-radius:8px;margin:16px 0">
			<h2 style="margin-top:0">اصلاح ایمیل‌های فیک خراب</h2>
			<p style="color:#555">اگر سفارش‌های فیک قبلی ایمیل خراب (مثل <code>fake_%d9...</code>) دارند، با این دکمه ایمیل آن‌ها به ایمیل‌های ASCII تمیز تبدیل می‌شود.</p>
			<form method="post">
				<?php wp_nonce_field( 'sfog_fix_emails' ); ?>
				<input type="hidden" name="sfog_action" value="fix_emails">
				<button type="submit" class="button">اصلاح ایمیل سفارش‌های فیک</button>
			</form>
		</div>

		<div style="background:#fff;border:1px solid #dcdcde;padding:20px;border-radius:8px;margin:16px 0">
			<h2 style="margin-top:0">ساخت خودکار (WP-Cron)</h2>
			<form method="post">
				<?php wp_nonce_field( 'sfog_save_settings' ); ?>
				<input type="hidden" name="sfog_action" value="save_settings">
				<table class="form-table" role="presentation">
					<tr>
						<th>فعال‌سازی</th>
						<td><label><input type="checkbox" name="sfog_enabled" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?>> هر چند دقیقه یک سفارش فیک بساز</label></td>
					</tr>
					<tr>
						<th>بازه زمانی</th>
						<td>
							<select name="sfog_interval">
								<option value="5" <?php selected( (int) $settings['interval_minutes'], 5 ); ?>>هر ۵ دقیقه</option>
								<option value="10" <?php selected( (int) $settings['interval_minutes'], 10 ); ?>>هر ۱۰ دقیقه</option>
								<option value="15" <?php selected( (int) $settings['interval_minutes'], 15 ); ?>>هر ۱۵ دقیقه</option>
							</select>
						</td>
					</tr>
					<tr>
						<th>تعداد در هر اجرا</th>
						<td><input type="number" name="sfog_per_run" value="<?php echo esc_attr( (int) $settings['orders_per_run'] ); ?>" min="1" max="5" style="width:90px"></td>
					</tr>
				</table>
				<p><button type="submit" class="button button-primary">ذخیره تنظیمات</button></p>
			</form>
			<hr>
			<p><strong>وضعیت:</strong>
				<?php if ( $next ) : ?>
					اجرای بعدی: <?php echo esc_html( wp_date( 'Y-m-d H:i:s', $next ) ); ?>
				<?php else : ?>
					زمان‌بندی فعال نیست.
				<?php endif; ?>
			</p>
			<p><strong>تعداد کل ساخته‌شده:</strong> <?php echo esc_html( (int) $settings['total_generated'] ); ?>
				<?php if ( ! empty( $settings['last_order_id'] ) ) : ?>
					| <strong>آخرین سفارش:</strong> #<?php echo esc_html( (int) $settings['last_order_id'] ); ?>
				<?php endif; ?>
			</p>
			<p style="color:#666">نکته: WP-Cron با بازدید از سایت اجرا می‌شود. برای تست لوکال، صفحه ادمین یا سایت را باز نگه دارید.</p>
		</div>
	</div>
	<?php
}

function sfog_random( $arr ) {
	return $arr[ array_rand( $arr ) ];
}

function sfog_fake_data() {
	$first_names = array( 'علی', 'محمد', 'مهدی', 'رضا', 'حسین', 'امیر', 'سارا', 'زهرا', 'مریم', 'نگار', 'الهام', 'فاطمه', 'نیلوفر', 'پریسا', 'آرش', 'سینا', 'کامران', 'بهناز', 'شیدا', 'حمید' );
	$last_names  = array( 'احمدی', 'محمدی', 'رضایی', 'حسینی', 'کریمی', 'صادقی', 'موسوی', 'نیک‌نام', 'کاظمی', 'شریفی', 'فتحی', 'یاسمی', 'دهقان', 'عابدی', 'بیات', 'مرادی', 'جعفری', 'قاسمی', 'هاشمی', 'اکبری' );
	$cities      = array(
		array( 'city' => 'تهران', 'state' => 'تهران' ),
		array( 'city' => 'اصفهان', 'state' => 'اصفهان' ),
		array( 'city' => 'شیراز', 'state' => 'فارس' ),
		array( 'city' => 'مشهد', 'state' => 'خراسان رضوی' ),
		array( 'city' => 'تبریز', 'state' => 'آذربایجان شرقی' ),
		array( 'city' => 'کرج', 'state' => 'البرز' ),
		array( 'city' => 'قم', 'state' => 'قم' ),
		array( 'city' => 'اهواز', 'state' => 'خوزستان' ),
		array( 'city' => 'رشت', 'state' => 'گیلان' ),
		array( 'city' => 'یزد', 'state' => 'یزد' ),
	);
	$streets  = array( 'خیابان ولیعصر', 'بلوار آزادی', 'خیابان امام', 'خیابان انقلاب', 'بلوار کشاورز', 'خیابان شریعتی', 'خیابان فردوسی', 'بلوار مدرس' );
	$payments = array(
		array( 'id' => 'zarinpal', 'title' => 'زرین‌پال' ),
		array( 'id' => 'cod', 'title' => 'پرداخت در محل' ),
		array( 'id' => 'bacs', 'title' => 'کارت به کارت' ),
		array( 'id' => 'cheque', 'title' => 'درگاه بانک ملت' ),
	);
	$statuses = array( 'pending', 'processing', 'on-hold', 'completed', 'completed', 'processing', 'pending', 'cancelled' );
	return compact( 'first_names', 'last_names', 'cities', 'streets', 'payments', 'statuses' );
}

/**
 * Returns the IDs of the demo products created by this plugin.
 * Real store products are never used, so fake orders cannot reduce their stock or show up in their sales.
 */
function sfog_ensure_dummy_products() {
	$existing = wc_get_products( array(
		'limit'      => 10,
		'status'     => 'publish',
		'return'     => 'ids',
		'meta_key'   => '_sfog_demo_product', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'meta_value' => 'yes', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	) );
	if ( ! empty( $existing ) ) {
		return $existing;
	}

	$dummy = array(
		array( 'name' => 'قهوه اسپرسو ۲۵۰ گرمی', 'price' => 380000 ),
		array( 'name' => 'ماگ سرامیکی دست‌ساز', 'price' => 450000 ),
		array( 'name' => 'کوله پشتی سفری ۳۵ لیتری', 'price' => 2450000 ),
		array( 'name' => 'چراغ رومیزی چوبی', 'price' => 1290000 ),
		array( 'name' => 'هدفون بی‌سیم', 'price' => 3200000 ),
		array( 'name' => 'دفتر یادداشت پارچه‌ای', 'price' => 180000 ),
		array( 'name' => 'شال نخی طرح ترمه', 'price' => 680000 ),
		array( 'name' => 'عسل طبیعی ۱kg', 'price' => 1150000 ),
	);

	$ids = array();
	foreach ( $dummy as $d ) {
		$product = new WC_Product_Simple();
		$product->set_name( $d['name'] );
		$product->set_regular_price( (string) $d['price'] );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		$product->set_manage_stock( false );
		$product->update_meta_data( '_sfog_demo_product', 'yes' );
		$id = $product->save();
		if ( $id ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

function sfog_persian_phone() {
	$prefixes = array( '0912', '0913', '0914', '0915', '0917', '0918', '0919', '0935', '0936', '0937', '0990', '0991' );
	$phone    = sfog_random( $prefixes );
	for ( $i = 0; $i < 7; $i++ ) {
		$phone .= (string) wp_rand( 0, 9 );
	}
	return $phone;
}



function sfog_is_broken_fake_email( $email ) {
	$email = (string) $email;
	if ( $email === '' ) return false;
	if ( strpos( $email, '%' ) !== false ) return true;
	if ( strpos( $email, 'fake_' ) === 0 ) return true;
	if ( ! is_email( $email ) ) return true;
	return false;
}

function sfog_fix_broken_emails() {
	if ( ! function_exists( 'wc_get_orders' ) ) return 0;
	// Only touch orders created by this generator. Real customer orders must never be rewritten.
	$orders = wc_get_orders( array(
		'limit'       => -1,
		'return'      => 'objects',
		'type'        => 'shop_order',
		'status'      => array_keys( wc_get_order_statuses() ),
		'created_via' => 'sfog_fake_generator',
	) );
	$fixed = 0;
	foreach ( $orders as $order ) {
		if ( ! $order || ! is_a( $order, 'WC_Order' ) || is_a( $order, 'WC_Order_Refund' ) ) {
			continue;
		}
		if ( ! method_exists( $order, 'get_billing_email' ) || ! method_exists( $order, 'set_billing_email' ) ) {
			continue;
		}
		$email = (string) $order->get_billing_email();
		if ( ! sfog_is_broken_fake_email( $email ) ) {
			continue;
		}
		$first = $order->get_billing_first_name();
		$last  = $order->get_billing_last_name();
		$new_email = sfog_fake_email( $first, $last );
		$order->set_billing_email( $new_email );
		$order->save();
		$fixed++;
	}
	return $fixed;
}
function sfog_fake_email( $first = '', $last = '' ) {
	$latin_first = array( 'ali', 'mohammad', 'mehdi', 'reza', 'hossein', 'amir', 'sara', 'zahra', 'maryam', 'negar', 'elham', 'fatemeh', 'niloufar', 'parisa', 'arash', 'sina', 'kamran', 'behnaz', 'shida', 'hamid' );
	$latin_last  = array( 'ahmadi', 'mohammadi', 'rezaei', 'hosseini', 'karimi', 'sadeghi', 'mousavi', 'niknam', 'kazemi', 'sharifi', 'fathi', 'yasemi', 'dehghan', 'abedi', 'bayat', 'moradi', 'jafari', 'ghasemi', 'hashemi', 'akbari' );
	$f = $latin_first[ array_rand( $latin_first ) ];
	$l = $latin_last[ array_rand( $latin_last ) ];
	$n = wp_rand( 10, 999 );
	return $f . '.' . $l . $n . '@example.com';
}
function sfog_create_fake_order() {
	if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_create_order' ) ) {
		return false;
	}

	$data    = sfog_fake_data();
	$first   = sfog_random( $data['first_names'] );
	$last    = sfog_random( $data['last_names'] );
	$loc     = sfog_random( $data['cities'] );
	$street  = sfog_random( $data['streets'] );
	$payment = sfog_random( $data['payments'] );
	$status  = sfog_random( $data['statuses'] );

	$email    = sfog_fake_email( $first, $last );
	$phone    = sfog_persian_phone();
	$address1 = $street . '، کوچه ' . wp_rand( 1, 30 ) . '، پلاک ' . wp_rand( 1, 150 );
	$postcode = (string) wp_rand( 1000000000, 9999999999 );

	$product_ids = sfog_ensure_dummy_products();
	if ( empty( $product_ids ) ) {
		return false;
	}

	$order = wc_create_order( array( 'status' => 'pending' ) );
	if ( is_wp_error( $order ) ) {
		return false;
	}

	$order->set_billing_first_name( $first );
	$order->set_billing_last_name( $last );
	$order->set_billing_email( $email );
	$order->set_billing_phone( $phone );
	$order->set_billing_country( 'IR' );
	$order->set_billing_state( $loc['state'] );
	$order->set_billing_city( $loc['city'] );
	$order->set_billing_address_1( $address1 );
	$order->set_billing_postcode( $postcode );

	$order->set_shipping_first_name( $first );
	$order->set_shipping_last_name( $last );
	$order->set_shipping_country( 'IR' );
	$order->set_shipping_state( $loc['state'] );
	$order->set_shipping_city( $loc['city'] );
	$order->set_shipping_address_1( $address1 );
	$order->set_shipping_postcode( $postcode );

	$item_count  = wp_rand( 1, 4 );
	$shuffled    = $product_ids;
	shuffle( $shuffled );
	$picked = array_slice( $shuffled, 0, min( $item_count, count( $shuffled ) ) );
	foreach ( $picked as $pid ) {
		$product = wc_get_product( $pid );
		if ( ! $product ) {
			continue;
		}
		$order->add_product( $product, wp_rand( 1, 3 ) );
	}

	$shipping = new WC_Order_Item_Shipping();
	$shipping->set_method_title( 'ارسال پستی' );
	$shipping->set_method_id( 'flat_rate' );
	$shipping->set_total( (string) ( wp_rand( 0, 1 ) ? wp_rand( 30, 120 ) * 1000 : 0 ) );
	$order->add_item( $shipping );

	$order->set_payment_method( $payment['id'] );
	$order->set_payment_method_title( $payment['title'] );
	$order->set_created_via( 'sfog_fake_generator' );
	$order->set_customer_note( sfog_random( array(
		'',
		'',
		'',
		'لطفاً قبل از ارسال تماس بگیرید.',
		'بسته‌بندی هدیه باشد.',
		'در ساعات عصر ارسال شود.',
	) ) );

	// Recent date so dashboard feels live.
	$minutes_ago = wp_rand( 0, 120 );
	$order->set_date_created( gmdate( 'Y-m-d H:i:s', time() - ( $minutes_ago * 60 ) ) );

	$order->calculate_totals();
	$order_id = $order->save();

	$saved = wc_get_order( $order_id );
	if ( $saved ) {
		$saved->update_status( $status, 'سفارش فیک ساخته‌شده توسط افزونه تست رصدخانه', true );
	}

	$settings = sfog_get_settings();
	sfog_update_settings( array(
		'last_run'        => time(),
		'last_order_id'   => (int) $order_id,
		'total_generated' => (int) $settings['total_generated'] + 1,
	) );

	return $order_id;
}
