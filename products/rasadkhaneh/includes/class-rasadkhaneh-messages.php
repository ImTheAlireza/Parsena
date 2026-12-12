<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rasadkhaneh Advanced Message Template Editor & Rendering Engine.
 *
 * Manages customizable templates for Messengers (Telegram, Bale, Eitaa, Rubika)
 * and Customer SMS with dynamic {variable} placeholders and {{#if var}}...{{/if}} blocks.
 */
class Rasadkhaneh_Messages {

	const OPTION_KEY = 'rasadkhaneh_message_templates';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_ajax_rasadkhaneh_get_message_templates', array( $this, 'ajax_get_templates' ) );
		add_action( 'wp_ajax_rasadkhaneh_save_message_templates', array( $this, 'ajax_save_templates' ) );
		add_action( 'wp_ajax_rasadkhaneh_test_message_template', array( $this, 'ajax_test_template' ) );
	}

	/**
	 * Schema and default bodies for all editable templates.
	 */
	public static function get_catalog() {
		return array(
			'tg_order'           => array(
				'id'          => 'tg_order',
				'group'       => 'messenger',
				'title'       => __( 'پیام سفارش جدید / تغییر وضعیت', 'rasadkhaneh' ),
				'desc'        => __( 'ارسال به گروه‌های تلگرام، بله، ایتا و روبیکا هنگام ثبت یا تغییر وضعیت سفارش', 'rasadkhaneh' ),
				'optional'    => false,
				'default_on'  => 1,
				'default'     => "🛍️ <b>سفارش جدید با کد {order_number}</b>\n📅 {jalali_date}\n📦 وضعیت سفارش: {status_label}\n{{#if items_list}}--------------------------\n🧾 آیتم‌ها ({items_count}):\n{items_list}\n{{/if}}--------------------------\nجمع محصولات: {subtotal}\n{{#if discount}}تخفیف: {discount}\n{{/if}}حمل و نقل: {shipping}\n💵 <b>مجموع سفارش: {total}</b>\n💳 نحوه پرداخت: {payment_method}\n--------------------------\n👤 <b>اطلاعات مشتری:</b>\nنام: {customer_name}\n{{#if customer_phone}}📞 تلفن: {customer_phone}\n{{/if}}{{#if address}}📍 آدرس: {address}\n{{/if}}{{#if postcode}}✉️ کد پستی: {postcode}\n{{/if}}{{#if customer_note}}📝 یادداشت مشتری: {customer_note}\n{{/if}}",
				'variables'   => array(
					'order_number'   => 'شماره سفارش',
					'jalali_date'    => 'تاریخ شمسی',
					'status_label'   => 'وضعیت سفارش',
					'items_count'    => 'تعداد اقلام',
					'items_list'     => 'لیست محصولات',
					'subtotal'       => 'جمع محصولات',
					'discount'       => 'مبلغ تخفیف',
					'shipping'       => 'هزینه ارسال',
					'total'          => 'مبلغ کل سفارش',
					'payment_method' => 'روش پرداخت',
					'customer_name'  => 'نام مشتری',
					'customer_phone' => 'تلفن مشتری',
					'address'        => 'آدرس کامل',
					'postcode'       => 'کد پستی',
					'customer_note'  => 'یادداشت مشتری',
					'admin_url'      => 'لینک سفارش در رصدخانه',
				),
			),
			'tg_receipt'         => array(
				'id'          => 'tg_receipt',
				'group'       => 'messenger',
				'title'       => __( 'کپشن فیش کارت‌به‌کارت در گروه', 'rasadkhaneh' ),
				'desc'        => __( 'متن همراه تصویر فیش واریزی که با دکمه‌های تایید/رد در گروه ارسال می‌شود', 'rasadkhaneh' ),
				'optional'    => false,
				'default_on'  => 1,
				'default'     => "🧾 فیش کارت‌به‌کارت | سفارش <b>#{order_number}</b>\n👤 {customer_name}\n{{#if customer_phone}}📞 {customer_phone}\n{{/if}}💳 مبلغ قابل پرداخت: {total}\nروش پرداخت: {payment_method}\n{{#if receipt_ref}}🔢 کد پیگیری بانکی: <code>{receipt_ref}</code>\n{{/if}}{{#if card_last4}}🪪 ۴ رقم آخر کارت: <code>{card_last4}</code>\n{{/if}}🕓 {jalali_date}",
				'variables'   => array(
					'order_number'   => 'شماره سفارش',
					'customer_name'  => 'نام مشتری',
					'customer_phone' => 'تلفن مشتری',
					'total'          => 'مبلغ قابل پرداخت',
					'payment_method' => 'روش پرداخت',
					'receipt_ref'    => 'کد پیگیری بانکی',
					'card_last4'     => '۴ رقم آخر کارت',
					'jalali_date'    => 'تاریخ ارسال فیش',
				),
			),
			'tg_stock_low'       => array(
				'id'          => 'tg_stock_low',
				'group'       => 'messenger',
				'title'       => __( 'هشدار کمبود موجودی انبار', 'rasadkhaneh' ),
				'desc'        => __( 'زمانی که موجودی محصول از آستانه تعریف‌شده کمتر شود', 'rasadkhaneh' ),
				'optional'    => false,
				'default_on'  => 1,
				'default'     => "⚠️ <b>هشدار کمبود موجودی انبار (زیر {threshold} عدد)</b>\n━━━━━━━━━━━━━━\n📦 <b>محصول:</b> {product_name}\n{{#if variation_detail}}🎨 <b>متغیر:</b> {variation_detail}\n{{/if}}{{#if sku}}🏷 <b>کد SKU:</b> <code>{sku}</code>\n{{/if}}📊 <b>موجودی فعلی:</b> <b>{stock_qty} عدد</b>\n🕒 {jalali_date}",
				'variables'   => array(
					'product_name'     => 'نام محصول',
					'variation_detail' => 'مشخصات متغیر',
					'sku'              => 'شناسه کالا (SKU)',
					'stock_qty'        => 'موجودی فعلی',
					'threshold'        => 'آستانه کمبود',
					'jalali_date'      => 'تاریخ و ساعت',
				),
			),
			'tg_stock_out'       => array(
				'id'          => 'tg_stock_out',
				'group'       => 'messenger',
				'title'       => __( 'هشدار اتمام موجودی انبار', 'rasadkhaneh' ),
				'desc'        => __( 'زمانی که موجودی یک محصول یا متغیر به صفر برسد', 'rasadkhaneh' ),
				'optional'    => false,
				'default_on'  => 1,
				'default'     => "🚨 <b>هشدار اتمام موجودی انبار!</b>\n━━━━━━━━━━━━━━\n📦 <b>محصول:</b> {product_name}\n{{#if variation_detail}}🎨 <b>متغیر:</b> {variation_detail}\n{{/if}}{{#if sku}}🏷 <b>کد SKU:</b> <code>{sku}</code>\n{{/if}}📊 <b>موجودی فعلی:</b> <b>۰ (ناموجود)</b>\n🕒 {jalali_date}",
				'variables'   => array(
					'product_name'     => 'نام محصول',
					'variation_detail' => 'مشخصات متغیر',
					'sku'              => 'شناسه کالا (SKU)',
					'jalali_date'      => 'تاریخ و ساعت',
				),
			),
			'sms_tracking'       => array(
				'id'          => 'sms_tracking',
				'group'       => 'sms',
				'title'       => __( 'پیامک ثبت کد رهگیری و ارسال سفارش', 'rasadkhaneh' ),
				'desc'        => __( 'متن پیامکی که پس از ثبت کد رهگیری برای مشتری ارسال می‌شود', 'rasadkhaneh' ),
				'optional'    => false,
				'default_on'  => 1,
				'default'     => "{customer_name} عزیز، سفارش #{order_number} ارسال شد.\nکد رهگیری: {tracking_code}{{#if carrier}} ({carrier}){{/if}}\n{{#if tracking_url}}پیگیری: {tracking_url}\n{{/if}}{store_name}",
				'variables'   => array(
					'customer_name' => 'نام مشتری',
					'order_number'  => 'شماره سفارش',
					'tracking_code' => 'کد رهگیری پستی',
					'carrier'       => 'شرکت حمل‌ونقل',
					'tracking_url'  => 'لینک پیگیری',
					'total'         => 'مبلغ سفارش',
					'store_name'    => 'نام فروشگاه',
				),
			),
			'sms_receipt_ok'     => array(
				'id'          => 'sms_receipt_ok',
				'group'       => 'sms',
				'title'       => __( 'پیامک تأیید فیش کارت‌به‌کارت', 'rasadkhaneh' ),
				'desc'        => __( 'ارسال خودکار به مشتری پس از تأیید فیش واریزی در پنل یا تلگرام', 'rasadkhaneh' ),
				'optional'    => false,
				'default_on'  => 1,
				'default'     => "{customer_name} عزیز، فیش کارت‌به‌کارت سفارش #{order_number} به مبلغ {total} تأیید شد و سفارش شما وارد مرحله آماده‌سازی گردید.\n{store_name}",
				'variables'   => array(
					'customer_name' => 'نام مشتری',
					'order_number'  => 'شماره سفارش',
					'total'         => 'مبلغ سفارش',
					'store_name'    => 'نام فروشگاه',
				),
			),
			'sms_receipt_reject' => array(
				'id'          => 'sms_receipt_reject',
				'group'       => 'sms',
				'title'       => __( 'پیامک رد فیش کارت‌به‌کارت', 'rasadkhaneh' ),
				'desc'        => __( 'ارسال به مشتری هنگام رد شدن فیش همراه با درج علت رد', 'rasadkhaneh' ),
				'optional'    => false,
				'default_on'  => 1,
				'default'     => "{customer_name} عزیز، فیش واریزی سفارش #{order_number} تأیید نشد.{{#if reject_reason}} علت: {reject_reason}.{{/if}} لطفاً تصویر فیش معتبر مجدداً ارسال کنید.\n{store_name}",
				'variables'   => array(
					'customer_name' => 'نام مشتری',
					'order_number'  => 'شماره سفارش',
					'reject_reason' => 'علت رد فیش',
					'total'         => 'مبلغ سفارش',
					'store_name'    => 'نام فروشگاه',
				),
			),
		);
	}

	public static function get_saved_templates() {
		$saved = get_option( self::OPTION_KEY, array() );
		return is_array( $saved ) ? $saved : array();
	}

	public static function get_template_entry( $id ) {
		$catalog = self::get_catalog();
		if ( ! isset( $catalog[ $id ] ) ) {
			return null;
		}
		$saved = self::get_saved_templates();
		$entry = isset( $saved[ $id ] ) && is_array( $saved[ $id ] ) ? $saved[ $id ] : array();
		$body  = isset( $entry['body'] ) && is_string( $entry['body'] ) ? $entry['body'] : '';
		return array(
			'body'       => '' !== trim( $body ) ? $body : $catalog[ $id ]['default'],
			'customized' => '' !== trim( $body ) && trim( $body ) !== trim( $catalog[ $id ]['default'] ),
			'enabled'    => isset( $entry['enabled'] ) ? ( ! empty( $entry['enabled'] ) ? 1 : 0 ) : (int) $catalog[ $id ]['default_on'],
		);
	}

	public static function is_customized( $id ) {
		$entry = self::get_template_entry( $id );
		return ! empty( $entry['customized'] );
	}

	/**
	 * Render a template with {{ #if var }}...{{ /if }} blocks and {var} placeholders.
	 *
	 * @param string $template_text Raw template string.
	 * @param array  $vars          Key-value map of variables (raw strings; HTML-escaped in html mode).
	 * @param string $mode          'html' (Telegram/Bale) or 'plain' (Eitaa/Rubika/SMS).
	 * @param array  $raw_html_keys Variable keys that already contain trusted HTML in html mode (e.g. items_list).
	 * @return string
	 */
	public static function compile_template( $template_text, array $vars, $mode = 'html', array $raw_html_keys = array() ) {
		$out = str_replace( array( "\r\n", "\r" ), "\n", (string) $template_text );

		// 1. Evaluate conditional blocks {{#if key}}...{{/if}} (up to 3 passes for nested safety)
		for ( $pass = 0; $pass < 3; $pass++ ) {
			$next = preg_replace_callback(
				'/\{\{#if\s+([a-zA-Z0-9_]+)\}\}(.*?)\{\{\/if\}\}/s',
				function ( $m ) use ( $vars ) {
					$k = $m[1];
					$v = isset( $vars[ $k ] ) ? trim( (string) $vars[ $k ] ) : '';
					return '' !== $v ? $m[2] : '';
				},
				$out
			);
			if ( null === $next || $next === $out ) {
				break;
			}
			$out = $next;
		}

		// 2. Replace {variable} placeholders
		$out = preg_replace_callback(
			'/\{([a-zA-Z0-9_]+)\}/',
			function ( $m ) use ( $vars, $mode, $raw_html_keys ) {
				$k = $m[1];
				if ( ! array_key_exists( $k, $vars ) ) {
					return $m[0];
				}
				$val = (string) $vars[ $k ];
				if ( 'html' === $mode ) {
					if ( in_array( $k, $raw_html_keys, true ) ) {
						return $val;
					}
					return htmlspecialchars( wp_strip_all_tags( $val ), ENT_QUOTES, 'UTF-8' );
				}
				return wp_strip_all_tags( $val );
			},
			$out
		);

		// 3. In plain-text mode (Eitaa, Rubika, SMS), strip formatting HTML tags cleanly
		if ( 'plain' === $mode ) {
			$out = wp_strip_all_tags( $out );
			$out = html_entity_decode( $out, ENT_QUOTES, 'UTF-8' );
		} else {
			// Whitelist Telegram/Bale-safe HTML tags only
			$out = wp_kses(
				$out,
				array(
					'b'      => array(),
					'strong' => array(),
					'i'      => array(),
					'em'     => array(),
					'u'      => array(),
					's'      => array(),
					'code'   => array(),
					'pre'    => array(),
					'a'      => array( 'href' => array() ),
				)
			);
		}

		// Collapse 3+ consecutive newlines into 2
		$out = preg_replace( "/\n{3,}/", "\n\n", (string) $out );
		return trim( (string) $out );
	}

	/**
	 * Render a saved template by ID.
	 */
	public static function render( $id, array $vars, $mode = 'html', array $raw_html_keys = array() ) {
		$entry = self::get_template_entry( $id );
		if ( ! $entry ) {
			return '';
		}
		return self::compile_template( $entry['body'], $vars, $mode, $raw_html_keys );
	}

	/**
	 * Sanitize template body preserving Telegram-safe HTML tags and newlines.
	 */
	private static function sanitize_template_body( $raw ) {
		$raw = str_replace( array( "\r\n", "\r" ), "\n", (string) $raw );
		$raw = wp_kses(
			$raw,
			array(
				'b'      => array(),
				'strong' => array(),
				'i'      => array(),
				'em'     => array(),
				'u'      => array(),
				's'      => array(),
				'code'   => array(),
				'pre'    => array(),
				'a'      => array( 'href' => array() ),
			)
		);
		return substr( trim( $raw ), 0, 4000 );
	}

	private function verify_admin_ajax() {
		check_ajax_referer( 'rasadkhaneh_admin', 'nonce' );
		if ( ! ( class_exists( 'Rasadkhaneh_Roles' ) ? Rasadkhaneh_Roles::can( 'rh_manage_messages' ) : current_user_can( 'manage_woocommerce' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'دسترسی غیرمجاز است.', 'rasadkhaneh' ) ), 403 );
		}
	}

	/**
	 * Build sample context from recent real WooCommerce orders for live preview in the editor.
	 */
	private function get_recent_order_samples() {
		$samples = array();
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return $samples;
		}
		$orders = wc_get_orders(
			array(
				'limit'   => 8,
				'orderby' => 'date',
				'order'   => 'DESC',
				'type'    => 'shop_order',
			)
		);
		$tg = Rasadkhaneh_Telegram::instance();
		$store_name = get_bloginfo( 'name' ) ?: __( 'فروشگاه', 'rasadkhaneh' );

		foreach ( $orders as $order ) {
			if ( ! ( $order instanceof WC_Order ) ) {
				continue;
			}
			$d          = $tg->extract_order_message_data( $order );
			$items_html = array();
			$items_txt  = array();
			foreach ( $d['items'] as $it ) {
				$t_esc = htmlspecialchars( wp_strip_all_tags( $it['title'] ), ENT_QUOTES, 'UTF-8' );
				$items_html[] = '' !== $it['url']
					? '🔸 <a href="' . esc_url( $it['url'] ) . '">' . $t_esc . '</a>'
					: '🔸 ' . $t_esc;
				$items_txt[] = '🔸 ' . $it['title'];
				foreach ( $it['attrs'] as $al ) {
					$items_html[] = htmlspecialchars( $al, ENT_QUOTES, 'UTF-8' );
					$items_txt[]  = '   ' . $al;
				}
				$amt = number_format( (float) $it['line_total'] ) . ' ' . $this->get_currency_label();
				$items_html[] = 'تعداد: ' . $it['qty'] . ' عدد | مبلغ: ' . $amt;
				$items_txt[]  = '   تعداد: ' . $it['qty'] . ' عدد | مبلغ: ' . $amt;
			}

			$cur       = $this->get_currency_label();
			$fmt       = function ( $n ) use ( $cur ) { return number_format( (float) $n ) . ' ' . $cur; };
			$trk_code  = (string) ( $order->get_meta( '_rasadkhaneh_tracking_code', true ) ?: '24589012345678901234' );
			$carrier   = (string) ( $order->get_meta( '_rasadkhaneh_tracking_carrier', true ) ?: 'پست پیشتاز' );
			$trk_url   = class_exists( 'Rasadkhaneh_Tracking' ) ? ( Rasadkhaneh_Tracking::get_tracking_url( $order ) ?: home_url( '/track/' ) ) : home_url( '/' );
			$rec_ref   = (string) ( $order->get_meta( '_rasadkhaneh_receipt_ref', true ) ?: '849201753' );
			$rec_last4 = (string) ( $order->get_meta( '_rasadkhaneh_receipt_card_last4', true ) ?: '5701' );
			$rej_rsn   = (string) ( $order->get_meta( '_rasadkhaneh_receipt_reject_reason', true ) ?: 'تصویر فیش ناخوانا است' );

			$samples[] = array(
				'id'    => $order->get_id(),
				'label' => sprintf( '#%s — %s (%s)', $d['order_code'], $d['cust_name'], $fmt( $d['total'] ) ),
				'vars'  => array(
					'order_number'     => (string) $d['order_code'],
					'jalali_date'      => (string) $d['jalali_date'],
					'status_label'     => (string) $d['status_label'],
					'items_count'      => (string) $d['total_qty'],
					'items_list'       => implode( "\n", $items_txt ),
					'items_list_html'  => implode( "\n", $items_html ),
					'subtotal'         => $fmt( $d['subtotal'] ),
					'discount'         => $d['discount'] > 0 ? $fmt( $d['discount'] ) : '',
					'shipping'         => (string) $d['ship_line'],
					'total'            => $fmt( $d['total'] ),
					'payment_method'   => (string) $d['pay_title'],
					'customer_name'    => (string) $d['cust_name'],
					'customer_phone'   => (string) $d['phone'],
					'address'          => (string) $d['full_loc'],
					'postcode'         => (string) $d['postcode'],
					'customer_note'    => (string) $d['cust_note'],
					'admin_url'        => (string) $d['admin_url'],
					'receipt_ref'      => $rec_ref,
					'card_last4'       => $rec_last4,
					'reject_reason'    => $rej_rsn,
					'tracking_code'    => $trk_code,
					'carrier'          => $carrier,
					'tracking_url'     => $trk_url,
					'store_name'       => $store_name,
					'product_name'     => ! empty( $d['items'][0]['title'] ) ? $d['items'][0]['title'] : 'روغن موتور تمام سنتتیک 5W-30',
					'variation_detail' => 'حجم: ۴ لیتر',
					'sku'              => 'OIL-5W30-4L',
					'stock_qty'        => '۳',
					'threshold'        => '۵',
				),
			);
		}
		return $samples;
	}

	private function get_currency_label() {
		$sym = function_exists( 'get_woocommerce_currency_symbol' )
			? trim( wp_strip_all_tags( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ) )
			: 'تومان';
		return '' !== $sym ? $sym : 'تومان';
	}

	public function ajax_get_templates() {
		$this->verify_admin_ajax();
		$catalog = self::get_catalog();
		$saved   = self::get_saved_templates();
		$items   = array();

		foreach ( $catalog as $id => $meta ) {
			$entry        = self::get_template_entry( $id );
			$items[ $id ] = array(
				'id'         => $id,
				'group'      => $meta['group'],
				'title'      => $meta['title'],
				'desc'       => $meta['desc'],
				'optional'   => ! empty( $meta['optional'] ),
				'default'    => $meta['default'],
				'body'       => $entry['body'],
				'customized' => $entry['customized'],
				'enabled'    => $entry['enabled'],
				'variables'  => $meta['variables'],
			);
		}

		wp_send_json_success(
			array(
				'templates'  => $items,
				'orders'     => $this->get_recent_order_samples(),
				'store_name' => get_bloginfo( 'name' ) ?: __( 'فروشگاه', 'rasadkhaneh' ),
			)
		);
	}

	public function ajax_save_templates() {
		$this->verify_admin_ajax();
		$raw_json = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$decoded  = is_string( $raw_json ) && '' !== $raw_json ? json_decode( $raw_json, true ) : array();
		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'داده قالب‌های پیام نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}

		$catalog = self::get_catalog();
		$clean   = self::get_saved_templates();

		foreach ( $decoded as $id => $row ) {
			if ( ! isset( $catalog[ $id ] ) || ! is_array( $row ) ) {
				continue;
			}
			$body    = self::sanitize_template_body( $row['body'] ?? '' );
			$enabled = isset( $row['enabled'] ) ? ( ! empty( $row['enabled'] ) ? 1 : 0 ) : (int) $catalog[ $id ]['default_on'];
			$clean[ $id ] = array(
				'body'    => '' !== $body ? $body : $catalog[ $id ]['default'],
				'enabled' => $enabled,
			);
		}

		update_option( self::OPTION_KEY, $clean, false );
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'messages',
				'action'       => 'message_templates_saved',
				'severity'     => 'info',
				'object_type'  => 'messages',
				'object_label' => 'قالب پیام‌ها',
				'summary'      => __( 'قالب‌های پیامک و پیام‌رسان‌ها ذخیره شد', 'rasadkhaneh' ),
			) );
		}
		wp_send_json_success(
			array(
				'message' => __( 'قالب‌های پیام با موفقیت ذخیره شدند.', 'rasadkhaneh' ),
			)
		);
	}

	public function ajax_test_template() {
		$this->verify_admin_ajax();
		$tpl_id = sanitize_key( wp_unslash( $_POST['template_id'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$body   = self::sanitize_template_body( wp_unslash( $_POST['body'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$phone  = preg_replace( '/\D+/', '', Rasadkhaneh_Tracking::normalize_digits( (string) wp_unslash( $_POST['phone'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$vars_j = wp_unslash( $_POST['vars'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$vars   = is_string( $vars_j ) && '' !== $vars_j ? json_decode( $vars_j, true ) : array();
		$vars   = is_array( $vars ) ? $vars : array();

		$catalog = self::get_catalog();
		if ( ! isset( $catalog[ $tpl_id ] ) ) {
			wp_send_json_error( array( 'message' => __( 'قالب پیام معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}

		$meta = $catalog[ $tpl_id ];
		$tg   = Rasadkhaneh_Telegram::instance();

		if ( 'sms' === $meta['group'] ) {
			if ( '' === $phone ) {
				wp_send_json_error( array( 'message' => __( 'شماره موبایل آزمایشی را وارد کنید.', 'rasadkhaneh' ) ), 400 );
			}
			$plain = self::compile_template( $body ?: $meta['default'], $vars, 'plain' );
			$res   = $tg->send_custom_test_sms( $phone, $plain );
			if ( is_wp_error( $res ) ) {
				wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
			}
			wp_send_json_success( array( 'message' => __( 'پیامک آزمایشی با متن فعلی ارسال شد.', 'rasadkhaneh' ) ) );
		}

		$html_vars = $vars;
		if ( ! empty( $vars['items_list_html'] ) ) {
			$html_vars['items_list'] = $vars['items_list_html'];
		}
		$html  = self::compile_template( $body ?: $meta['default'], $html_vars, 'html', array( 'items_list' ) );
		$plain = self::compile_template( $body ?: $meta['default'], $vars, 'plain' );
		$res   = $tg->send_custom_test_messenger( $html, $plain );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		wp_send_json_success( array( 'message' => __( 'پیام آزمایشی به پیام‌رسان‌های متصل ارسال شد.', 'rasadkhaneh' ) ) );
	}
}
