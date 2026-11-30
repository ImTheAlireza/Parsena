<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rasadkhaneh Telegram Bot & Group Hub Integration.
 *
 * Connects any WooCommerce store to the unified Rasadkhaneh Telegram Bot
 * using a single Group Token (no BotFather setup needed by end-users):
 * 1) Instant status-based order notifications + Forum Topics support
 * 2) Interactive Inline Keyboard buttons (remote status change via HMAC webhook)
 * 3) Real-time Low-Stock (< N) & Out-of-Stock radar for Simple & Variable products
 * 4) Automated scheduled Daily / Weekly / Monthly reports + instant manual dispatch
 */
class Rasadkhaneh_Telegram {

	const CRON_HOOK = 'rasadkhaneh_telegram_cron_tick';

	private static $instance = null;

	/**
	 * Request-level deduplication cache for order & stock alerts.
	 *
	 * @var array
	 */
	private $runtime_sent = array();

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// 1. Order status transitions (covers checkout, gateway callbacks, admin & API)
		add_action( 'woocommerce_order_status_changed', array( $this, 'on_order_status_changed' ), 20, 4 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'on_checkout_order_processed' ), 25, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'on_checkout_order_processed' ), 25, 1 );

		// 2. Stock Radar hooks (Simple products + Product Variations + Order stock reduction)
		add_action( 'woocommerce_reduce_order_stock', array( $this, 'on_reduce_order_stock' ), 20, 1 );
		add_action( 'woocommerce_product_set_stock', array( $this, 'on_product_stock_changed' ), 20, 1 );
		add_action( 'woocommerce_variation_set_stock', array( $this, 'on_product_stock_changed' ), 20, 1 );

		// 3. Scheduled Reports Cron (hourly tick checks local Tehran/WP hour & Jalali calendar)
		add_action( self::CRON_HOOK, array( $this, 'handle_cron_tick' ) );
		add_action( 'init', array( $this, 'ensure_cron_scheduled' ) );

		// 4. Admin AJAX endpoints (Sync/Test Token, Manual Report & Manual Order Dispatch)
		add_action( 'wp_ajax_rasadkhaneh_tg_sync_test', array( $this, 'ajax_sync_and_test' ) );
		add_action( 'wp_ajax_rasadkhaneh_tg_send_report_now', array( $this, 'ajax_send_report_now' ) );
		add_action( 'wp_ajax_rasadkhaneh_tg_send_order', array( $this, 'ajax_send_order_now' ) );

		// 5. Public HMAC-authenticated Webhook for Inline Keyboard button callbacks from Central Bot
		add_action( 'wp_ajax_nopriv_rasadkhaneh_tg_callback', array( $this, 'ajax_handle_bot_callback' ) );
		add_action( 'wp_ajax_rasadkhaneh_tg_callback', array( $this, 'ajax_handle_bot_callback' ) );
	}

	public static function get_default_settings() {
		return array(
			'tg_enabled'             => 0,
			'tg_group_token'         => '',
			'tg_hub_url'             => '',
			'tg_group_title'         => '',
			'tg_connected_at'        => '',
			'tg_topic_orders'        => '',
			'tg_topic_stock'         => '',
			'tg_topic_reports'       => '',
			'tg_notify_orders'       => 1,
			'tg_order_statuses'      => array( 'processing', 'onhold' ),
			'tg_order_show_items'    => 1,
			'tg_order_show_address'  => 1,
			'tg_inline_buttons'      => 1,
			'tg_stock_alerts'        => 1,
			'tg_alert_low_stock'     => 1,
			'tg_alert_out_of_stock'  => 1,
			'tg_low_stock_threshold' => 5,
			'tg_rep_daily'           => 0,
			'tg_rep_weekly'          => 0,
			'tg_rep_monthly'         => 0,
			'tg_rep_hour'            => 22,
		);
	}

	public function get_site_secret() {
		$sec = (string) get_option( 'rasadkhaneh_tg_webhook_secret', '' );
		if ( strlen( $sec ) < 24 ) {
			$sec = substr( hash_hmac( 'sha256', (string) home_url( '/' ) . '|' . microtime( true ), wp_salt( 'auth' ) ), 0, 40 );
			update_option( 'rasadkhaneh_tg_webhook_secret', $sec, false );
		}
		return $sec;
	}

	public function get_site_id() {
		return substr( hash( 'sha256', strtolower( rtrim( (string) home_url( '/' ), '/' ) ) ), 0, 12 );
	}

	public function get_effective_hub_url( $settings = null ) {
		if ( null === $settings ) {
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		}
		$custom = trim( (string) ( $settings['tg_hub_url'] ?? '' ) );
		if ( '' !== $custom ) {
			return rtrim( $custom, '/' );
		}
		return defined( 'RASADKHANEH_TG_HUB_URL' ) ? rtrim( (string) RASADKHANEH_TG_HUB_URL, '/' ) : '';
	}

	/**
	 * Decode non-sensitive metadata from an SBT1.<payload>.<sig> group token if present.
	 */
	public static function inspect_group_token( $token ) {
		$token = trim( (string) $token );
		if ( 0 !== strpos( $token, 'SBT1.' ) ) {
			return null;
		}
		$parts = explode( '.', $token );
		if ( count( $parts ) !== 3 ) {
			return null;
		}
		$b64  = strtr( $parts[1], '-_', '+/' );
		$pad  = strlen( $b64 ) % 4;
		if ( $pad > 0 ) {
			$b64 .= str_repeat( '=', 4 - $pad );
		}
		$json = base64_decode( $b64, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( ! is_string( $json ) ) {
			return null;
		}
		$data = json_decode( $json, true );
		return is_array( $data ) ? $data : null;
	}

	private function get_timezone() {
		if ( function_exists( 'wp_timezone' ) ) {
			return wp_timezone();
		}
		$tz_string = get_option( 'timezone_string' );
		if ( $tz_string ) {
			try {
				return new DateTimeZone( $tz_string );
			} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			}
		}
		return new DateTimeZone( '+03:30' );
	}

	private function to_fa_digits( $str ) {
		return str_replace(
			array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ),
			array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ),
			(string) $str
		);
	}

	private function format_jalali_now( $ts = null ) {
		$ts = $ts ? (int) $ts : time();
		$dt = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( $this->get_timezone() );
		list( $jy, $jm, $jd ) = Rasadkhaneh_API::gregorian_to_jalali( (int) $dt->format( 'Y' ), (int) $dt->format( 'n' ), (int) $dt->format( 'j' ) );
		$months = array(
			1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
			5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
			9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
		);
		return $this->to_fa_digits( $jd . ' ' . ( $months[ $jm ] ?? '' ) . ' ' . $jy . ' — ' . $dt->format( 'H:i' ) );
	}

	private function format_jalali_ymd_hm( $ts = null ) {
		$ts = $ts ? (int) $ts : time();
		$dt = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( $this->get_timezone() );
		list( $jy, $jm, $jd ) = Rasadkhaneh_API::gregorian_to_jalali( (int) $dt->format( 'Y' ), (int) $dt->format( 'n' ), (int) $dt->format( 'j' ) );
		$formatted = sprintf( '%04d-%02d-%02d %s', $jy, $jm, $jd, $dt->format( 'H:i' ) );
		return $this->to_fa_digits( $formatted );
	}

	private function tg_esc( $str ) {
		return htmlspecialchars( wp_strip_all_tags( (string) $str ), ENT_QUOTES, 'UTF-8' );
	}

	private function get_currency_label() {
		$sym = function_exists( 'get_woocommerce_currency_symbol' )
			? trim( wp_strip_all_tags( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ) )
			: 'تومان';
		return '' !== $sym ? $sym : 'تومان';
	}

	private function format_money( $amount ) {
		return $this->to_fa_digits( number_format( (float) $amount ) ) . ' ' . $this->get_currency_label();
	}

	private function format_money_en( $amount ) {
		return number_format( (float) $amount ) . ' ' . $this->get_currency_label();
	}

	private function normalize_status( $status ) {
		$st = preg_replace( '/^wc-/', '', strtolower( (string) $status ) );
		return ( 'on-hold' === $st ) ? 'onhold' : $st;
	}

	private function status_label( $status ) {
		$wc_slug  = ( 'onhold' === $status ) ? 'on-hold' : preg_replace( '/^wc-/', '', (string) $status );
		$statuses = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
		$key      = 'wc-' . $wc_slug;
		return isset( $statuses[ $key ] ) ? wp_strip_all_tags( $statuses[ $key ] ) : $wc_slug;
	}

	/**
	 * Dispatch a payload to the unified Rasadkhaneh Telegram Hub.
	 *
	 * @param array $payload  Message/Sync payload.
	 * @param array $settings Optional preloaded settings.
	 * @param bool  $blocking Whether to wait for Hub response (true for sync/manual test, false/fast for hooks).
	 * @return array|WP_Error
	 */
	public function send_to_hub( array $payload, $settings = null, $blocking = false ) {
		if ( null === $settings ) {
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		}
		$token = trim( (string) ( $settings['tg_group_token'] ?? '' ) );
		if ( '' === $token ) {
			return new WP_Error( 'missing_token', __( 'توکن اتصال گروه تلگرام وارد نشده است.', 'rasadkhaneh' ) );
		}

		$hub_url = $this->get_effective_hub_url( $settings );
		if ( '' === $hub_url ) {
			return new WP_Error( 'missing_hub', __( 'آدرس سرور ربات مرکزی تنظیم نشده است.', 'rasadkhaneh' ) );
		}

		$body_arr = array_merge(
			array(
				'group_token' => $token,
				'parse_mode'  => 'HTML',
				'site'        => array(
					'id'              => $this->get_site_id(),
					'name'            => get_bloginfo( 'name' ) ?: __( 'فروشگاه', 'rasadkhaneh' ),
					'url'             => home_url( '/' ),
					'callback_url'    => admin_url( 'admin-ajax.php?action=rasadkhaneh_tg_callback' ),
					'callback_secret' => $this->get_site_secret(),
				),
			),
			$payload
		);

		$endpoint = preg_match( '#/dispatch$#', $hub_url ) ? $hub_url : ( $hub_url . '/dispatch' );
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout'   => $blocking ? 15 : 5,
				'blocking'  => $blocking,
				'headers'   => array(
					'Content-Type' => 'application/json; charset=utf-8',
					'Accept'       => 'application/json',
				),
				'body'      => wp_json_encode( $body_arr ),
				'sslverify' => true,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}
		if ( ! $blocking ) {
			return array( 'ok' => true );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = (string) wp_remote_retrieve_body( $response );
		$json = json_decode( $raw, true );

		if ( $code < 200 || $code >= 300 || ! is_array( $json ) || empty( $json['ok'] ) ) {
			$err_msg = ( is_array( $json ) && ! empty( $json['error'] ) )
				? (string) $json['error']
				: sprintf( __( 'خطا از سمت سرور ربات تلگرام (کد %d).', 'rasadkhaneh' ), $code );
			return new WP_Error( 'hub_error', $err_msg );
		}

		return $json;
	}

	/* ==================== 1 & 2. Order Alerts + Inline Keyboard ==================== */

	public function on_checkout_order_processed( $order_or_id ) {
		$order = ( $order_or_id instanceof WC_Order ) ? $order_or_id : wc_get_order( $order_or_id );
		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			return;
		}
		$this->maybe_dispatch_order_alert( $order, $order->get_status() );
	}

	public function on_order_status_changed( $order_id, $old_status, $new_status, $order = null ) {
		if ( ! ( $order instanceof WC_Order ) ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			return;
		}
		$this->maybe_dispatch_order_alert( $order, $new_status, $old_status );
	}

	public function maybe_dispatch_order_alert( $order, $new_status, $old_status = '' ) {
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( empty( $settings['tg_enabled'] ) || empty( $settings['tg_notify_orders'] ) || '' === trim( (string) $settings['tg_group_token'] ) ) {
			return false;
		}

		$norm_new = $this->normalize_status( $new_status );
		$allowed  = isset( $settings['tg_order_statuses'] ) && is_array( $settings['tg_order_statuses'] ) ? $settings['tg_order_statuses'] : array( 'processing' );
		if ( ! in_array( $norm_new, $allowed, true ) ) {
			return false;
		}

		$dedup_key = 'ord_' . $order->get_id() . '_' . $norm_new;
		if ( isset( $this->runtime_sent[ $dedup_key ] ) ) {
			return false;
		}
		$last_notified = (string) $order->get_meta( '_rasadkhaneh_tg_last_status', true );
		if ( $last_notified === $norm_new ) {
			return false;
		}

		$this->runtime_sent[ $dedup_key ] = true;
		$order->update_meta_data( '_rasadkhaneh_tg_last_status', $norm_new );
		$order->save();

		$text    = $this->build_order_telegram_html( $order, $norm_new, $settings );
		$buttons = ! empty( $settings['tg_inline_buttons'] ) ? $this->build_order_inline_buttons( $order, $norm_new ) : array();
		$topic   = absint( $settings['tg_topic_orders'] ?? 0 );

		$res = $this->send_to_hub(
			array(
				'action'   => 'send',
				'type'     => 'order',
				'text'     => $text,
				'topic_id' => $topic > 0 ? $topic : null,
				'buttons'  => $buttons,
			),
			$settings,
			false
		);

		return ! is_wp_error( $res );
	}

	public function build_order_telegram_html( $order, $norm_status = null, $settings = null ) {
		if ( null === $settings ) {
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		}
		if ( null === $norm_status ) {
			$norm_status = $this->normalize_status( $order->get_status() );
		}

		$status_lbl = $this->status_label( $norm_status );
		$order_code = (string) $order->get_order_number();
		$created_dt = $order->get_date_created();
		$order_ts   = $created_dt ? $created_dt->getTimestamp() : time();

		$cust_name  = trim( $order->get_formatted_shipping_full_name() ) ?: ( trim( $order->get_formatted_billing_full_name() ) ?: 'مهمان' );
		$phone      = trim( (string) $order->get_billing_phone() );
		$pay_title  = $order->get_payment_method_title() ?: '—';
		$ship_title = $order->get_shipping_method() ?: '';

		$s_country = $order->get_shipping_country() ?: $order->get_billing_country();
		$s_state   = $order->get_shipping_state() ?: $order->get_billing_state();
		$state_lbl = $s_state;
		if ( $s_state && function_exists( 'WC' ) && WC()->countries ) {
			$states = WC()->countries->get_states( $s_country ?: 'IR' );
			if ( is_array( $states ) && isset( $states[ $s_state ] ) ) {
				$state_lbl = wp_strip_all_tags( $states[ $s_state ] );
			}
		}
		$city     = $order->get_shipping_city() ?: $order->get_billing_city();
		$addr1    = $order->get_shipping_address_1() ?: $order->get_billing_address_1();
		$addr2    = $order->get_shipping_address_2() ?: $order->get_billing_address_2();
		$postcode = $order->get_shipping_postcode() ?: $order->get_billing_postcode();
		$full_loc = implode( '، ', array_filter( array( $state_lbl, $city, $addr1, $addr2 ) ) );

		$sep     = '--------------------------';
		$lines   = array();
		$lines[] = '🛍️ <b>سفارش جدید با کد ' . $this->tg_esc( $order_code ) . '</b>';
		$lines[] = '📅 ' . $this->tg_esc( $this->format_jalali_ymd_hm( $order_ts ) );
		$lines[] = '📦 وضعیت سفارش: ' . $this->tg_esc( $status_lbl );

		if ( ! empty( $settings['tg_order_show_items'] ) ) {
			$order_items = $order->get_items();
			$total_qty   = 0;
			foreach ( $order_items as $oi ) {
				$total_qty += max( 1, (int) $oi->get_quantity() );
			}

			$lines[] = $sep;
			$lines[] = '🧾 آیتمها (' . $total_qty . '):';

			foreach ( $order_items as $item ) {
				$iq      = max( 1, (int) $item->get_quantity() );
				$product = is_callable( array( $item, 'get_product' ) ) ? $item->get_product() : false;
				$pid     = is_callable( array( $item, 'get_product_id' ) ) ? (int) $item->get_product_id() : 0;

				// Clean product title (avoid appending variation suffix when attributes are shown below)
				$clean_title = (string) $item->get_name();
				if ( $product && method_exists( $product, 'get_parent_id' ) && $product->get_parent_id() > 0 ) {
					$parent_obj = wc_get_product( $product->get_parent_id() );
					if ( $parent_obj ) {
						$clean_title = (string) $parent_obj->get_name();
					} elseif ( method_exists( $product, 'get_title' ) ) {
						$clean_title = (string) $product->get_title();
					}
				}

				// Clickable variation / product permalink
				$prod_url = '';
				if ( $product && method_exists( $product, 'get_permalink' ) ) {
					$prod_url = (string) $product->get_permalink();
				}
				if ( '' === $prod_url && $pid > 0 ) {
					$prod_url = (string) get_permalink( $pid );
				}

				if ( '' !== $prod_url ) {
					$lines[] = '🔸 <a href="' . esc_url( $prod_url ) . '">' . $this->tg_esc( $clean_title ) . '</a>';
				} else {
					$lines[] = '🔸 ' . $this->tg_esc( $clean_title );
				}

				// Extract item / variation attributes (each on its own line)
				$attr_lines = array();
				if ( is_callable( array( $item, 'get_formatted_meta_data' ) ) ) {
					$raw_m = $item->get_formatted_meta_data( '_', true );
					if ( is_array( $raw_m ) ) {
						foreach ( $raw_m as $m ) {
							if ( ! empty( $m->display_key ) && isset( $m->display_value ) ) {
								$dk = preg_replace( '/^(attribute_pa_|attribute_|pa_)/i', '', rawurldecode( wp_strip_all_tags( (string) $m->display_key ) ) );
								$dv = rawurldecode( wp_strip_all_tags( (string) $m->display_value ) );
								if ( '' !== trim( $dk ) && '' !== trim( $dv ) ) {
									$attr_lines[] = trim( $dk ) . ': ' . trim( $dv );
								}
							}
						}
					}
				}
				if ( empty( $attr_lines ) && $product && method_exists( $product, 'get_variation_attributes' ) ) {
					$v_attrs = (array) $product->get_variation_attributes();
					foreach ( $v_attrs as $ak => $av ) {
						$tax = str_replace( 'attribute_', '', (string) $ak );
						$lbl = function_exists( 'wc_attribute_label' ) ? wc_attribute_label( $tax ) : $tax;
						$lbl = preg_replace( '/^pa_/i', '', rawurldecode( (string) $lbl ) );
						$val = rawurldecode( (string) $av );
						if ( '' !== $val && function_exists( 'taxonomy_exists' ) && taxonomy_exists( $tax ) && function_exists( 'get_term_by' ) ) {
							$term = get_term_by( 'slug', $av, $tax );
							if ( $term && ! is_wp_error( $term ) && ! empty( $term->name ) ) {
								$val = $term->name;
							}
						}
						if ( '' !== trim( $lbl ) && '' !== trim( $val ) ) {
							$attr_lines[] = trim( $lbl ) . ': ' . trim( $val );
						}
					}
				}
				foreach ( $attr_lines as $al ) {
					$lines[] = $this->tg_esc( $al );
				}

				$line_tot = (float) $order->get_line_total( $item, false, false );
				$lines[]  = 'تعداد: ' . $iq . ' عدد | مبلغ: ' . $this->tg_esc( $this->format_money_en( $line_tot ) );
			}
		}

		$ship_cost    = (float) $order->get_shipping_total();
		$ship_amt_txt = $ship_cost > 0 ? $this->format_money_en( $ship_cost ) : 'رایگان';
		$ship_line    = ( '' !== $ship_title && '—' !== $ship_title )
			? ( $ship_title . ' - ' . $ship_amt_txt )
			: $ship_amt_txt;

		$lines[] = $sep;
		$lines[] = 'جمع محصولات: ' . $this->tg_esc( $this->format_money_en( $order->get_subtotal() ) );
		if ( (float) $order->get_discount_total() > 0 ) {
			$lines[] = 'تخفیف: ' . $this->tg_esc( $this->format_money_en( $order->get_discount_total() ) );
		}
		$lines[] = 'حمل و نقل: ' . $this->tg_esc( $ship_line );
		$lines[] = '💵 <b>مجموع سفارش: ' . $this->tg_esc( $this->format_money_en( $order->get_total() ) ) . '</b>';
		$lines[] = '💳 نحوه پرداخت: ' . $this->tg_esc( $pay_title );

		$lines[] = $sep;
		$lines[] = '👤 <b>اطلاعات مشتری:</b>';
		$lines[] = 'نام: ' . $this->tg_esc( $cust_name );
		if ( '' !== $phone ) {
			$lines[] = '📞 تلفن: ' . $this->tg_esc( $phone );
		}
		if ( ! empty( $settings['tg_order_show_address'] ) ) {
			if ( '' !== $full_loc ) {
				$lines[] = '📍 آدرس: ' . $this->tg_esc( $full_loc );
			}
			if ( '' !== $postcode ) {
				$lines[] = '✉️ کد پستی: ' . $this->tg_esc( $postcode );
			}
		}

		$cust_note = trim( (string) $order->get_customer_note() );
		if ( '' !== $cust_note ) {
			$lines[] = '📝 یادداشت مشتری: ' . $this->tg_esc( $cust_note );
		}

		return implode( "\n", $lines );
	}

	public function build_order_inline_buttons( $order, $norm_status ) {
		$oid     = (int) $order->get_id();
		$site_id = $this->get_site_id();
		$adm_url = admin_url( 'admin.php?page=rasadkhaneh-orders&order_id=' . $oid );

		$statuses_bar = array(
			'processing' => 'در حال انجام',
			'completed'  => 'تکمیل‌شده',
			'onhold'     => 'در انتظار بررسی',
		);

		$row1 = array();
		foreach ( $statuses_bar as $st_key => $st_lbl ) {
			$is_cur = ( $st_key === $norm_status );
			$row1[] = array(
				'text'          => ( $is_cur ? '🟢 ' : '' ) . $st_lbl,
				'callback_data' => $is_cur ? "sb_noop:{$st_lbl}" : "sb:{$site_id}:{$oid}:{$st_key}",
			);
		}

		return array(
			$row1,
			array(
				array(
					'text' => '🖥 باز کردن سفارش در رصدخانه',
					'url'  => $adm_url,
				),
			),
		);
	}

	/* ==================== 3. Low-Stock & Out-of-Stock Radar ==================== */

	public function on_reduce_order_stock( $order ) {
		if ( ! ( $order instanceof WC_Order ) ) {
			return;
		}
		foreach ( $order->get_items() as $item ) {
			if ( is_callable( array( $item, 'get_product' ) ) ) {
				$prod = $item->get_product();
				if ( $prod ) {
					$this->check_and_alert_product_stock( $prod );
				}
			}
		}
	}

	public function on_product_stock_changed( $product ) {
		if ( is_numeric( $product ) ) {
			$product = wc_get_product( $product );
		}
		if ( is_object( $product ) ) {
			$this->check_and_alert_product_stock( $product );
		}
	}

	public function check_and_alert_product_stock( $product ) {
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( empty( $settings['tg_enabled'] ) || empty( $settings['tg_stock_alerts'] ) || '' === trim( (string) $settings['tg_group_token'] ) ) {
			return false;
		}
		if ( ! is_object( $product ) || ! method_exists( $product, 'managing_stock' ) || ! $product->managing_stock() ) {
			return false;
		}

		$pid       = (int) $product->get_id();
		$qty       = (int) $product->get_stock_quantity();
		$threshold = max( 1, absint( $settings['tg_low_stock_threshold'] ?? 5 ) );

		$alert_mode = '';
		if ( $qty <= 0 && ! empty( $settings['tg_alert_out_of_stock'] ) ) {
			$alert_mode = 'out';
		} elseif ( $qty > 0 && $qty < $threshold && ! empty( $settings['tg_alert_low_stock'] ) ) {
			$alert_mode = 'low';
		}

		if ( '' === $alert_mode ) {
			// Reset stored alert state if stock was replenished above threshold
			if ( $qty >= $threshold && function_exists( 'delete_post_meta' ) ) {
				delete_post_meta( $pid, '_rasadkhaneh_tg_stock_state' );
			}
			return false;
		}

		$dedup_key = 'stk_' . $pid . '_' . $alert_mode . '_' . $qty;
		if ( isset( $this->runtime_sent[ $dedup_key ] ) ) {
			return false;
		}
		$this->runtime_sent[ $dedup_key ] = true;

		// Avoid spamming duplicate out-of-stock alerts if state hasn't changed
		$state_token = $alert_mode . ':' . $qty;
		$prev_state  = function_exists( 'get_post_meta' ) ? (string) get_post_meta( $pid, '_rasadkhaneh_tg_stock_state', true ) : '';
		if ( $prev_state === $state_token ) {
			return false;
		}
		if ( function_exists( 'update_post_meta' ) ) {
			update_post_meta( $pid, '_rasadkhaneh_tg_stock_state', $state_token );
		}

		$parent_id  = method_exists( $product, 'get_parent_id' ) ? (int) $product->get_parent_id() : 0;
		$title      = (string) $product->get_name();
		$var_detail = '';
		if ( $parent_id > 0 ) {
			$parent_prod = wc_get_product( $parent_id );
			if ( $parent_prod ) {
				$title = (string) $parent_prod->get_name();
			}
			if ( method_exists( $product, 'get_variation_attributes' ) ) {
				$attrs = (array) $product->get_variation_attributes();
				$parts = array();
				foreach ( $attrs as $ak => $av ) {
					$lbl     = preg_replace( '/^(attribute_pa_|attribute_|pa_)/', '', rawurldecode( (string) $ak ) );
					$val     = rawurldecode( (string) $av );
					$parts[] = $lbl . ': ' . ( '' !== $val ? $val : 'هر نوع' );
				}
				if ( ! empty( $parts ) ) {
					$var_detail = implode( ' · ', $parts );
				}
			}
		}

		$sku      = (string) $product->get_sku();
		$edit_id  = $parent_id > 0 ? $parent_id : $pid;
		$edit_url = get_edit_post_link( $edit_id, 'raw' );
		if ( ! $edit_url ) {
			$edit_url = admin_url( 'post.php?post=' . $edit_id . '&action=edit' );
		}

		$lines = array();
		if ( 'out' === $alert_mode ) {
			$lines[] = '🚨 <b>هشدار اتمام موجودی انبار!</b>';
		} else {
			$lines[] = '⚠️ <b>هشدار کمبود موجودی انبار (زیر ' . $this->to_fa_digits( $threshold ) . ' عدد)</b>';
		}
		$lines[] = '━━━━━━━━━━━━━━';
		$lines[] = '📦 <b>محصول:</b> ' . $this->tg_esc( $title );
		if ( '' !== $var_detail ) {
			$lines[] = '🎨 <b>متغیر:</b> ' . $this->tg_esc( $var_detail );
		}
		if ( '' !== $sku ) {
			$lines[] = '🏷 <b>کد SKU:</b> <code>' . $this->tg_esc( $sku ) . '</code>';
		}
		$lines[] = '📊 <b>موجودی فعلی:</b> <b>' . ( $qty <= 0 ? '۰ (ناموجود)' : $this->to_fa_digits( $qty ) . ' عدد' ) . '</b>';
		$lines[] = '🕒 ' . $this->tg_esc( $this->format_jalali_now() );

		$topic = absint( $settings['tg_topic_stock'] ?? 0 );
		$res   = $this->send_to_hub(
			array(
				'action'   => 'send',
				'type'     => 'stock',
				'text'     => implode( "\n", $lines ),
				'topic_id' => $topic > 0 ? $topic : null,
				'buttons'  => array(
					array(
						array(
							'text' => '✏️ مدیریت موجودی محصول در پیشخوان',
							'url'  => $edit_url,
						),
					),
				),
			),
			$settings,
			false
		);

		return ! is_wp_error( $res );
	}

	/* ==================== 4. Scheduled & Manual Sales Reports ==================== */

	public function ensure_cron_scheduled() {
		if ( function_exists( 'wp_next_scheduled' ) && function_exists( 'wp_schedule_event' ) ) {
			if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
				wp_schedule_event( time() + 120, 'hourly', self::CRON_HOOK );
			}
		}
	}

	public function handle_cron_tick() {
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( empty( $settings['tg_enabled'] ) || '' === trim( (string) $settings['tg_group_token'] ) ) {
			return;
		}
		if ( empty( $settings['tg_rep_daily'] ) && empty( $settings['tg_rep_weekly'] ) && empty( $settings['tg_rep_monthly'] ) ) {
			return;
		}

		$now_dt      = ( new DateTimeImmutable( '@' . time() ) )->setTimezone( $this->get_timezone() );
		$cur_hour    = (int) $now_dt->format( 'G' );
		$target_hour = (int) ( $settings['tg_rep_hour'] ?? 22 );
		if ( $cur_hour !== $target_hour ) {
			return;
		}

		$ymd_key   = $now_dt->format( 'Y-m-d' );
		$sent_meta = get_option( 'rasadkhaneh_tg_last_reports', array() );
		if ( ! is_array( $sent_meta ) ) {
			$sent_meta = array();
		}

		list( $jy, $jm, $jd ) = Rasadkhaneh_API::gregorian_to_jalali( (int) $now_dt->format( 'Y' ), (int) $now_dt->format( 'n' ), (int) $now_dt->format( 'j' ) );

		// 1. Daily report
		if ( ! empty( $settings['tg_rep_daily'] ) && ( $sent_meta['daily'] ?? '' ) !== $ymd_key ) {
			if ( $this->dispatch_period_report( 'daily', $settings, false ) ) {
				$sent_meta['daily'] = $ymd_key;
			}
		}

		// 2. Weekly report (Fridays — end of Iranian week)
		if ( ! empty( $settings['tg_rep_weekly'] ) && 'Fri' === $now_dt->format( 'D' ) && ( $sent_meta['weekly'] ?? '' ) !== $ymd_key ) {
			if ( $this->dispatch_period_report( 'weekly', $settings, false ) ) {
				$sent_meta['weekly'] = $ymd_key;
			}
		}

		// 3. Monthly report (1st day of new Jalali month, reporting last 30 days, OR 30th/29th end of month — let's trigger on 1st of Jalali month or last day!)
		$tom_dt = $now_dt->modify( '+1 day' );
		list( $tjy, $tjm, $tjd ) = Rasadkhaneh_API::gregorian_to_jalali( (int) $tom_dt->format( 'Y' ), (int) $tom_dt->format( 'n' ), (int) $tom_dt->format( 'j' ) );
		$is_last_day_of_jalali_month = ( 1 === (int) $tjd );

		if ( ! empty( $settings['tg_rep_monthly'] ) && $is_last_day_of_jalali_month && ( $sent_meta['monthly'] ?? '' ) !== $ymd_key ) {
			if ( $this->dispatch_period_report( 'monthly', $settings, false ) ) {
				$sent_meta['monthly'] = $ymd_key;
			}
		}

		update_option( 'rasadkhaneh_tg_last_reports', $sent_meta, false );
	}

	public function build_period_report_html( $period = 'daily' ) {
		$days_map = array(
			'daily'   => 1,
			'weekly'  => 7,
			'monthly' => 30,
		);
		$title_map = array(
			'daily'   => '📊 گزارش عملکرد امروز فروشگاه',
			'weekly'  => '📈 گزارش عملکرد هفتگی فروشگاه (۷ روز اخیر)',
			'monthly' => '🗓 گزارش عملکرد ماهانه فروشگاه (۳۰ روز اخیر)',
		);
		$days  = $days_map[ $period ] ?? 1;
		$title = $title_map[ $period ] ?? $title_map['daily'];

		$tz    = $this->get_timezone();
		$end   = ( new DateTimeImmutable( 'today', $tz ) )->setTime( 23, 59, 59 );
		$start = ( new DateTimeImmutable( 'today', $tz ) );
		if ( $days > 1 ) {
			$start = $start->modify( '-' . ( $days - 1 ) . ' days' );
		}

		$orders = wc_get_orders(
			array(
				'type'         => 'shop_order',
				'limit'        => 2500,
				'return'       => 'objects',
				'date_created' => $start->getTimestamp() . '...' . $end->getTimestamp(),
				'status'       => array_keys( wc_get_order_statuses() ),
			)
		);

		$paid_statuses = wc_get_is_paid_statuses();
		$gross         = 0.0;
		$net           = 0.0;
		$paid_cnt      = 0;
		$all_cnt       = 0;
		$pending_cnt   = 0;
		$items_sold    = 0;
		$top_prods     = array();

		foreach ( $orders as $o ) {
			if ( ! ( $o instanceof WC_Order ) || ( $o instanceof WC_Order_Refund ) ) {
				continue;
			}
			$all_cnt++;
			$st      = $o->get_status();
			$amt     = (float) $o->get_total();
			$refund  = (float) $o->get_total_refunded();
			$is_paid = in_array( $st, $paid_statuses, true ) || $o->is_paid();

			if ( in_array( $st, array( 'pending', 'on-hold', 'processing' ), true ) ) {
				$pending_cnt++;
			}

			if ( $is_paid ) {
				$paid_cnt++;
				$gross += $amt;
				$net   += max( 0, $amt - (float) $o->get_shipping_total() - (float) $o->get_total_tax() - $refund );

				foreach ( $o->get_items() as $it ) {
					$q           = (int) $it->get_quantity();
					$items_sold += $q;
					$nm          = (string) $it->get_name();
					$k           = md5( $nm );
					if ( ! isset( $top_prods[ $k ] ) ) {
						$top_prods[ $k ] = array( 'name' => $nm, 'qty' => 0 );
					}
					$top_prods[ $k ]['qty'] += $q;
				}
			}
		}

		$aov = $paid_cnt > 0 ? ( $gross / $paid_cnt ) : 0;
		$prod_list = array_values( $top_prods );
		usort( $prod_list, function( $a, $b ) { return $b['qty'] <=> $a['qty']; } );
		$prod_list = array_slice( $prod_list, 0, 3 );

		$site_name = get_bloginfo( 'name' ) ?: 'فروشگاه';
		$lines     = array();
		$lines[]   = '<b>' . $this->tg_esc( $title ) . '</b>';
		$lines[]   = '🏪 ' . $this->tg_esc( $site_name ) . ' · ' . $this->tg_esc( $this->format_jalali_now() );
		$lines[]   = '━━━━━━━━━━━━━━';
		$lines[]   = '💰 <b>فروش ناخالص:</b> ' . $this->tg_esc( $this->format_money( $gross ) );
		$lines[]   = '💎 <b>فروش خالص:</b> ' . $this->tg_esc( $this->format_money( $net ) );
		$lines[]   = '🛍 <b>سفارش‌های موفق:</b> ' . $this->to_fa_digits( $paid_cnt ) . ' از ' . $this->to_fa_digits( $all_cnt ) . ' ثبت‌شده';
		$lines[]   = '📦 <b>اقلام فروخته‌شده:</b> ' . $this->to_fa_digits( $items_sold ) . ' عدد';
		$lines[]   = '⚖️ <b>میانگین سبد خرید:</b> ' . $this->tg_esc( $this->format_money( $aov ) );
		$lines[]   = '⏳ <b>نیازمند بررسی / ارسال:</b> ' . $this->to_fa_digits( $pending_cnt ) . ' سفارش';

		if ( ! empty( $prod_list ) ) {
			$lines[] = '━━━━━━━━━━━━━━';
			$lines[] = '🏆 <b>پرفروش‌ترین محصولات بازه:</b>';
			foreach ( $prod_list as $idx => $tp ) {
				$rank    = $this->to_fa_digits( $idx + 1 );
				$lines[] = "{$rank}. " . $this->tg_esc( $tp['name'] ) . ' (' . $this->to_fa_digits( $tp['qty'] ) . ' فروش)';
			}
		}

		return implode( "\n", $lines );
	}

	public function dispatch_period_report( $period = 'daily', $settings = null, $blocking = true ) {
		if ( null === $settings ) {
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		}
		$text  = $this->build_period_report_html( $period );
		$topic = absint( $settings['tg_topic_reports'] ?? 0 );
		$res   = $this->send_to_hub(
			array(
				'action'   => 'send',
				'type'     => 'report',
				'period'   => $period,
				'text'     => $text,
				'topic_id' => $topic > 0 ? $topic : null,
				'buttons'  => array(
					array(
						array(
							'text' => '📊 باز کردن داشبورد گزارش‌های رصدخانه',
							'url'  => admin_url( 'admin.php?page=rasadkhaneh-orders#reports' ),
						),
					),
				),
			),
			$settings,
			$blocking
		);
		return $blocking ? $res : ! is_wp_error( $res );
	}

	/* ==================== 5. AJAX Sync, Manual Report & Bot Callback Webhook ==================== */

	private function verify_admin_ajax() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'شما دسترسی لازم را ندارید.', 'rasadkhaneh' ) ), 403 );
		}
		check_ajax_referer( 'rasadkhaneh_admin', 'nonce' );
	}

	public function ajax_sync_and_test() {
		$this->verify_admin_ajax();

		$token   = sanitize_text_field( wp_unslash( $_POST['group_token'] ?? '' ) );
		$hub_url = esc_url_raw( trim( wp_unslash( $_POST['hub_url'] ?? '' ) ) );

		if ( '' === $token ) {
			wp_send_json_error( array( 'message' => __( 'لطفاً توکن اختصاصی گروه را که از ربات دریافت کرده‌اید وارد کنید.', 'rasadkhaneh' ) ), 400 );
		}

		$settings                   = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$settings['tg_group_token'] = $token;
		if ( '' !== $hub_url ) {
			$settings['tg_hub_url'] = $hub_url;
		}

		$site_name = get_bloginfo( 'name' ) ?: 'فروشگاه';
		$test_msg  = "✅ <b>اتصال رصدخانه با موفقیت برقرار شد!</b>\n"
			. '🏪 <b>فروشگاه:</b> ' . $this->tg_esc( $site_name ) . "\n"
			. '🕒 ' . $this->tg_esc( $this->format_jalali_now() ) . "\n"
			. 'از این پس اعلان‌های سفارش، هشدارهای موجودی و گزارش‌های فروش طبق تنظیمات شما به این گروه ارسال خواهند شد.';

		$res = $this->send_to_hub(
			array(
				'action' => 'sync',
				'text'   => $test_msg,
			),
			$settings,
			true
		);

		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}

		$inspected   = self::inspect_group_token( $token );
		$group_title = ! empty( $res['group_title'] )
			? sanitize_text_field( (string) $res['group_title'] )
			: ( ! empty( $inspected['g'] ) ? sanitize_text_field( (string) $inspected['g'] ) : __( 'گروه متصل‌شده تلگرام', 'rasadkhaneh' ) );

		$settings['tg_enabled']      = 1;
		$settings['tg_group_title']  = $group_title;
		$settings['tg_connected_at'] = $this->format_jalali_now();
		update_option( 'rasadkhaneh_settings', $settings );

		wp_send_json_success(
			array(
				'groupTitle'  => $group_title,
				'connectedAt' => $settings['tg_connected_at'],
				'settings'    => $settings,
			)
		);
	}

	public function ajax_send_report_now() {
		$this->verify_admin_ajax();
		$period = sanitize_text_field( wp_unslash( $_POST['period'] ?? 'daily' ) );
		if ( ! in_array( $period, array( 'daily', 'weekly', 'monthly' ), true ) ) {
			$period = 'daily';
		}

		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( '' === trim( (string) $settings['tg_group_token'] ) ) {
			wp_send_json_error( array( 'message' => __( 'ابتدا توکن اتصال گروه تلگرام را وارد و ذخیره کنید.', 'rasadkhaneh' ) ), 400 );
		}

		$res = $this->dispatch_period_report( $period, $settings, true );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}

		wp_send_json_success( array( 'sent' => true, 'period' => $period ) );
	}

	public function ajax_send_order_now() {
		$this->verify_admin_ajax();
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( '' === trim( (string) $settings['tg_group_token'] ) ) {
			wp_send_json_error( array( 'message' => __( 'ابتدا توکن اتصال گروه تلگرام را وارد و سینک کنید.', 'rasadkhaneh' ) ), 400 );
		}

		$oid   = absint( $_POST['order_id'] ?? 0 );
		$order = $oid > 0 ? wc_get_order( $oid ) : false;

		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			$latest = wc_get_orders(
				array(
					'type'    => 'shop_order',
					'limit'   => 1,
					'orderby' => 'ID',
					'order'   => 'DESC',
					'status'  => array_keys( wc_get_order_statuses() ),
				)
			);
			$order = ( is_array( $latest ) && ! empty( $latest ) ) ? $latest[0] : false;
		}

		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارشی برای ارسال یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		$norm_st = $this->normalize_status( $order->get_status() );
		$text    = $this->build_order_telegram_html( $order, $norm_st, $settings );
		$buttons = ! empty( $settings['tg_inline_buttons'] ) ? $this->build_order_inline_buttons( $order, $norm_st ) : array();
		$topic   = absint( $settings['tg_topic_orders'] ?? 0 );

		$res = $this->send_to_hub(
			array(
				'action'   => 'send',
				'type'     => 'order',
				'text'     => $text,
				'topic_id' => $topic > 0 ? $topic : null,
				'buttons'  => $buttons,
			),
			$settings,
			true
		);

		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'sent'        => true,
				'orderNumber' => (string) $order->get_order_number(),
			)
		);
	}

	private function handle_group_command_query( $cmd, $arg ) {
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();

		if ( 'today' === $cmd ) {
			return array(
				'text'    => $this->build_period_report_html( 'daily' ),
				'buttons' => array(
					array(
						array(
							'text' => '📊 باز کردن گزارش‌های رصدخانه',
							'url'  => admin_url( 'admin.php?page=rasadkhaneh-orders#reports' ),
						),
					),
				),
			);
		}

		if ( 'pending' === $cmd ) {
			$orders = wc_get_orders(
				array(
					'type'    => 'shop_order',
					'status'  => array( 'wc-processing', 'wc-on-hold', 'wc-pending' ),
					'limit'   => 10,
					'orderby' => 'date',
					'order'   => 'DESC',
				)
			);
			$lines   = array();
			$lines[] = '📦 <b>سفارش‌های منتظر اقدام / ارسال:</b>';
			$lines[] = '--------------------------';
			$cnt     = 0;
			foreach ( $orders as $o ) {
				if ( ! ( $o instanceof WC_Order ) || ( $o instanceof WC_Order_Refund ) ) {
					continue;
				}
				$cnt++;
				$nm   = trim( $o->get_formatted_shipping_full_name() ) ?: ( trim( $o->get_formatted_billing_full_name() ) ?: 'مهمان' );
				$st_l = $this->status_label( $o->get_status() );
				$url  = admin_url( 'admin.php?page=rasadkhaneh-orders&order_id=' . $o->get_id() );
				$lines[] = '🔸 <a href="' . esc_url( $url ) . '">سفارش #' . $this->tg_esc( $o->get_order_number() ) . '</a> — ' . $this->tg_esc( $nm );
				$lines[] = 'وضعیت: ' . $this->tg_esc( $st_l ) . ' | مبلغ: ' . $this->tg_esc( $this->format_money_en( $o->get_total() ) );
			}
			if ( 0 === $cnt ) {
				$lines[] = '✅ هم‌اکنون هیچ سفارش منتظر اقدامی وجود ندارد!';
			}
			return array(
				'text'    => implode( "\n", $lines ),
				'buttons' => array(
					array(
						array(
							'text' => '🖥 مشاهده همه سفارش‌ها در رصدخانه',
							'url'  => admin_url( 'admin.php?page=rasadkhaneh-orders' ),
						),
					),
				),
			);
		}

		if ( 'lowstock' === $cmd ) {
			$threshold = max( 1, absint( $settings['tg_low_stock_threshold'] ?? 5 ) );
			$prods     = wc_get_products(
				array(
					'limit'  => 80,
					'status' => array( 'publish' ),
					'type'   => array( 'simple', 'variable' ),
				)
			);
			$alerts = array();
			foreach ( $prods as $p ) {
				if ( ! is_object( $p ) ) {
					continue;
				}
				if ( 'variable' === $p->get_type() && method_exists( $p, 'get_children' ) ) {
					foreach ( array_slice( (array) $p->get_children(), 0, 40 ) as $vid ) {
						$vp = wc_get_product( $vid );
						if ( $vp && $vp->managing_stock() ) {
							$vq = (int) $vp->get_stock_quantity();
							if ( $vq < $threshold ) {
								$alerts[] = ( $vq <= 0 ? '🚨 ' : '⚠️ ' ) . $this->tg_esc( $p->get_name() . ' (#' . $vid . ')' ) . ' — موجودی: <b>' . $vq . '</b>';
							}
						}
					}
				} elseif ( $p->managing_stock() ) {
					$pq = (int) $p->get_stock_quantity();
					if ( $pq < $threshold ) {
						$alerts[] = ( $pq <= 0 ? '🚨 ' : '⚠️ ' ) . $this->tg_esc( $p->get_name() ) . ' — موجودی: <b>' . $pq . '</b>';
					}
				}
				if ( count( $alerts ) >= 15 ) {
					break;
				}
			}

			$lines   = array();
			$lines[] = '📊 <b>وضعیت کالاهای کم‌موجود (زیر ' . $threshold . ' عدد) و ناموجود:</b>';
			$lines[] = '--------------------------';
			if ( empty( $alerts ) ) {
				$lines[] = '✅ تمام کالاهای مدیریت انبار بالای حد آستانه موجودی دارند.';
			} else {
				foreach ( $alerts as $al ) {
					$lines[] = $al;
				}
			}
			return array(
				'text'    => implode( "\n", $lines ),
				'buttons' => array(
					array(
						array(
							'text' => '📦 مدیریت محصولات در رصدخانه',
							'url'  => admin_url( 'admin.php?page=rasadkhaneh-orders#products' ),
						),
					),
				),
			);
		}

		if ( 'order' === $cmd ) {
			$clean_id = absint( preg_replace( '/[^0-9]/', '', str_replace( array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ), (string) $arg ) ) );
			$ord      = $clean_id ? wc_get_order( $clean_id ) : false;
			if ( ! ( $ord instanceof WC_Order ) || ( $ord instanceof WC_Order_Refund ) ) {
				return array(
					'text'    => '❌ سفارشی با کد <b>' . $this->tg_esc( $arg ) . '</b> یافت نشد.',
					'buttons' => array(),
				);
			}
			$nst = $this->normalize_status( $ord->get_status() );
			return array(
				'text'    => $this->build_order_telegram_html( $ord, $nst, $settings ),
				'buttons' => ! empty( $settings['tg_inline_buttons'] ) ? $this->build_order_inline_buttons( $ord, $nst ) : array(),
			);
		}

		return array( 'text' => 'دستور نامعتبر است.', 'buttons' => array() );
	}

	/**
	 * Handle remote status-update callbacks from Telegram Inline Keyboard buttons via the Central Hub.
	 * Secured with HMAC-SHA256 using the per-site secret exchanged during sync.
	 */
	public function ajax_handle_bot_callback() {
		$raw_body = isset( $GLOBALS['rasadkhaneh_mock_raw_body'] )
			? (string) $GLOBALS['rasadkhaneh_mock_raw_body']
			: (string) file_get_contents( 'php://input' );

		$sig_header = isset( $_SERVER['HTTP_X_RASADKHANEH_SIGNATURE'] )
			? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_RASADKHANEH_SIGNATURE'] ) )
			: '';

		$secret   = $this->get_site_secret();
		$expected = hash_hmac( 'sha256', $raw_body, $secret );

		if ( '' === $sig_header || ! hash_equals( $expected, $sig_header ) ) {
			wp_send_json_error( array( 'message' => 'Invalid webhook signature.' ), 403 );
		}

		$data = json_decode( $raw_body, true );
		if ( ! empty( $data['cmd'] ) ) {
			$cmd_res = $this->handle_group_command_query(
				sanitize_key( (string) $data['cmd'] ),
				sanitize_text_field( (string) ( $data['arg'] ?? '' ) )
			);
			wp_send_json_success( $cmd_res );
		}

		$order_id    = absint( $data['order_id'] ?? 0 );
		$next_status = sanitize_text_field( (string) ( $data['status'] ?? '' ) );
		$actor       = sanitize_text_field( (string) ( $data['actor'] ?? 'تلگرام' ) );

		$allowed_map = array(
			'processing' => 'processing',
			'completed'  => 'completed',
			'onhold'     => 'on-hold',
			'cancelled'  => 'cancelled',
		);
		if ( ! $order_id || ! isset( $allowed_map[ $next_status ] ) ) {
			wp_send_json_error( array( 'message' => 'Invalid order or status.' ), 400 );
		}

		$order = wc_get_order( $order_id );
		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			wp_send_json_error( array( 'message' => 'Order not found.' ), 404 );
		}

		$wc_target = $allowed_map[ $next_status ];
		// Mark deduplication so our own status_changed hook doesn't send a duplicate fresh message
		$this->runtime_sent[ 'ord_' . $order_id . '_' . $next_status ] = true;
		$order->update_meta_data( '_rasadkhaneh_tg_last_status', $next_status );

		$note = sprintf( __( 'وضعیت سفارش از طریق دکمه شیشه‌ای تلگرام توسط (%s) تغییر کرد.', 'rasadkhaneh' ), $actor );
		$order->update_status( $wc_target, $note, true );
		$order->save();

		$settings     = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$updated_html = $this->build_order_telegram_html( $order, $next_status, $settings )
			. "\n\n✏️ <i>آخرین اقدام: تغییر به «" . $this->tg_esc( $this->status_label( $next_status ) ) . '» توسط ' . $this->tg_esc( $actor ) . '</i>';
		$new_buttons  = ! empty( $settings['tg_inline_buttons'] ) ? $this->build_order_inline_buttons( $order, $next_status ) : array();

		wp_send_json_success(
			array(
				'orderId'     => $order_id,
				'status'      => $next_status,
				'statusLabel' => $this->status_label( $next_status ),
				'updatedText' => $updated_html,
				'buttons'     => $new_buttons,
			)
		);
	}
}
