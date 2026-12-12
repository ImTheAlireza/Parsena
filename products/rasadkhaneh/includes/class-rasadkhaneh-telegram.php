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
	private const RECEIPT_META_KEYS = array(
		'_rasadkhaneh_receipt_url', '_receipt_image', '_card_receipt', '_payment_receipt',
		'_cart_to_cart_receipt', 'receipt_url', '_woo_receipt_img',
	);

	private static $instance = null;
	private $receipt_queue = array();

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
		add_action( 'woocommerce_new_order', array( $this, 'queue_receipt_dispatch' ) );
		add_action( 'woocommerce_update_order', array( $this, 'queue_receipt_dispatch' ) );
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'added_order_meta', 'updated_order_meta' ) as $hook ) {
			add_action( $hook, array( $this, 'queue_receipt_meta_dispatch' ), 10, 3 );
		}
		// Read receipts after WooCommerce and third-party save hooks finish writing the order.
		add_action( 'shutdown', array( $this, 'dispatch_queued_receipts' ), 20 );

		// 2. Stock Radar hooks (Simple products + Product Variations + Order stock reduction)
		add_action( 'woocommerce_reduce_order_stock', array( $this, 'on_reduce_order_stock' ), 20, 1 );
		add_action( 'woocommerce_product_set_stock', array( $this, 'on_product_stock_changed' ), 20, 1 );
		add_action( 'woocommerce_variation_set_stock', array( $this, 'on_product_stock_changed' ), 20, 1 );

		// 3. Scheduled Reports Cron (hourly tick checks local Tehran/WP hour & Jalali calendar)
		add_action( self::CRON_HOOK, array( $this, 'handle_cron_tick' ) );
		add_action( 'init', array( $this, 'ensure_cron_scheduled' ) );

		// 4. Admin AJAX endpoints (Sync/Test Token, Bale, Eitaa, Rubika, Manual Report & Manual Order Dispatch)
		add_action( 'wp_ajax_rasadkhaneh_tg_sync_test', array( $this, 'ajax_sync_and_test' ) );
		add_action( 'wp_ajax_rasadkhaneh_bale_sync_test', array( $this, 'ajax_bale_sync_and_test' ) );
		add_action( 'wp_ajax_rasadkhaneh_messenger_test', array( $this, 'ajax_messenger_test' ) );
		add_action( 'wp_ajax_rasadkhaneh_rubika_detect_chat', array( $this, 'ajax_rubika_detect_chat' ) );
		add_action( 'wp_ajax_rasadkhaneh_tg_send_report_now', array( $this, 'ajax_send_report_now' ) );
		add_action( 'wp_ajax_rasadkhaneh_tg_send_order', array( $this, 'ajax_send_order_now' ) );

		// 5. Public HMAC-authenticated Webhook for Inline Keyboard button callbacks from Central Bot (Telegram & Bale)
		add_action( 'wp_ajax_nopriv_rasadkhaneh_tg_callback', array( $this, 'ajax_handle_bot_callback' ) );
		add_action( 'wp_ajax_rasadkhaneh_tg_callback', array( $this, 'ajax_handle_bot_callback' ) );

		// Deferred order alerts (see maybe_dispatch_order_alert).
		add_action( self::ORDER_ALERT_HOOK, array( $this, 'run_order_alert' ), 10, 2 );
		add_action( self::CUSTOMER_SMS_HOOK, array( $this, 'run_customer_sms' ), 10, 5 );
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
			'bale_enabled'           => 0,
			'bale_group_token'       => '',
			'bale_group_title'       => '',
			'bale_connected_at'      => '',
			'eitaa_enabled'          => 0,
			'eitaa_token'            => '',
			'eitaa_chat_id'          => '',
			'eitaa_connected_at'     => '',
			'rubika_enabled'         => 0,
			'rubika_token'           => '',
			'rubika_chat_id'         => '',
			'rubika_connected_at'    => '',
			'tg_notify_orders'       => 1,
			'tg_order_statuses'      => array( 'processing', 'onhold' ),
			'tg_order_show_items'    => 1,
			'tg_order_show_address'  => 1,
			'tg_inline_buttons'      => 1,
			'tg_receipt_enabled'     => 1,
			'tg_receipt_uploader'    => 0,
			'tg_receipt_approve_status' => 'processing',
			'tg_stock_alerts'        => 1,
			'tg_alert_low_stock'     => 1,
			'tg_alert_out_of_stock'  => 1,
			'tg_low_stock_threshold' => 5,
			'tg_rep_daily'           => 0,
			'tg_rep_weekly'          => 0,
			'tg_rep_monthly'         => 0,
			'tg_rep_hour'            => 22,
			'tg_reply_tracking_enabled' => 1,
			'tg_reply_complete_order'   => 1,
			'sms_driver'                => 'none',
			'sms_api_key'               => '',
			'sms_username'              => '',
			'sms_password'              => '',
			'sms_sender'                => '',
			'sms_pattern_tracking'      => '',
			'sms_pattern_receipt_ok'    => '',
			'sms_pattern_receipt_reject' => '',
			'sms_webhook_url'           => '',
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

	/**
	 * Stable site identifier. It is derived from the URL once and then stored, so changing the domain
	 * (or http to https) does not change it and does not break the group connections and callbacks.
	 */
	public function get_site_id() {
		$stored = (string) get_option( 'rasadkhaneh_site_id', '' );
		if ( 1 === preg_match( '/^[a-f0-9]{12}$/', $stored ) ) {
			return $stored;
		}
		$id = substr( hash( 'sha256', strtolower( rtrim( (string) home_url( '/' ), '/' ) ) ), 0, 12 );
		update_option( 'rasadkhaneh_site_id', $id, false );
		return $id;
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
	 * Decode non-sensitive metadata from an SBT1.<payload>.<sig> (Telegram) or SBB1.<payload>.<sig> (Bale) group token.
	 */
	public static function inspect_group_token( $token ) {
		$token = trim( (string) $token );
		if ( 0 !== strpos( $token, 'SBT1.' ) && 0 !== strpos( $token, 'SBB1.' ) ) {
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
		return Rasadkhaneh_Date::timezone();
	}

	private function to_fa_digits( $str ) {
		return Rasadkhaneh_Date::to_fa_digits( $str );
	}

	private function format_jalali_now( $ts = null ) {
		$ts = $ts ? (int) $ts : time();
		return Rasadkhaneh_Date::format( $ts, 'full', true );
	}

	private function format_jalali_ymd_hm( $ts = null ) {
		$ts = $ts ? (int) $ts : time();
		return Rasadkhaneh_Date::format( $ts, 'ymd_hm', true );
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
		$statuses = Rasadkhaneh_Admin::order_statuses();
		$key      = 'wc-' . $wc_slug;
		return isset( $statuses[ $key ] ) ? wp_strip_all_tags( $statuses[ $key ] ) : $wc_slug;
	}

	/**
	 * Dispatch a payload to the unified Rasadkhaneh Messenger Hub (Telegram SBT1.* or Bale SBB1.*).
	 *
	 * @param array $payload  Message/Sync payload. Can specify 'group_token' & 'platform_label'.
	 * @param array $settings Optional preloaded settings.
	 * @param bool  $blocking Whether to wait for Hub response.
	 * @return array|WP_Error
	 */
	public function send_to_hub( array $payload, $settings = null, $blocking = false ) {
		if ( null === $settings ) {
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		}
		$plat_label = isset( $payload['platform_label'] ) ? (string) $payload['platform_label'] : 'تلگرام';
		$token      = isset( $payload['group_token'] )
			? trim( (string) $payload['group_token'] )
			: trim( (string) ( $settings['tg_group_token'] ?? '' ) );
		unset( $payload['platform_label'] );

		if ( '' === $token ) {
			return new WP_Error( 'missing_token', sprintf( __( 'توکن اتصال گروه %s وارد نشده است.', 'rasadkhaneh' ), $plat_label ) );
		}

		$hub_url = $this->get_effective_hub_url( $settings );
		if ( '' === $hub_url ) {
			return new WP_Error( 'missing_hub', __( 'آدرس سرور ربات مرکزی تنظیم نشده است.', 'rasadkhaneh' ) );
		}
		// The request carries callback_secret and the group token, so the hub must be reached over TLS only.
		if ( 'https' !== strtolower( (string) wp_parse_url( $hub_url, PHP_URL_SCHEME ) ) ) {
			return new WP_Error( 'insecure_hub', __( 'آدرس سرور ربات مرکزی باید با https شروع شود.', 'rasadkhaneh' ) );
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
				: sprintf( __( 'خطا از سمت سرور ربات %1$s (کد %2$d).', 'rasadkhaneh' ), $plat_label, $code );
			return new WP_Error( 'hub_error', $err_msg );
		}

		return $json;
	}

	/**
	 * Send a message directly to Eitaa via Eitaayar Bot API.
	 */
	public function send_to_eitaa( $text, $settings = null, $blocking = false ) {
		if ( null === $settings ) {
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		}
		$token   = trim( (string) ( $settings['eitaa_token'] ?? '' ) );
		$chat_id = ltrim( trim( (string) ( $settings['eitaa_chat_id'] ?? '' ) ), '@' );
		if ( '' === $token || '' === $chat_id ) {
			return new WP_Error( 'missing_eitaa', __( 'توکن ایتایار یا شناسه کانال/گروه ایتا وارد نشده است.', 'rasadkhaneh' ) );
		}

		$endpoint = 'https://eitaayar.ir/api/' . rawurlencode( $token ) . '/sendMessage';
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout'   => $blocking ? 15 : 5,
				'blocking'  => $blocking,
				'body'      => array(
					'chat_id' => $chat_id,
					'text'    => (string) $text,
				),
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
			$err = is_array( $json ) && ! empty( $json['description'] )
				? (string) $json['description']
				: ( is_array( $json ) && ! empty( $json['message'] ) ? (string) $json['message'] : sprintf( __( 'خطا در ارسال به ایتا (کد %d). توکن و شناسه مقصد را بررسی کنید.', 'rasadkhaneh' ), $code ) );
			return new WP_Error( 'eitaa_error', $err );
		}

		return $json;
	}

	/**
	 * Send a message directly to Rubika via Bot API v3.
	 */
	public function send_to_rubika( $text, $settings = null, $blocking = false ) {
		if ( null === $settings ) {
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		}
		$token   = trim( (string) ( $settings['rubika_token'] ?? '' ) );
		$chat_id = trim( (string) ( $settings['rubika_chat_id'] ?? '' ) );
		if ( '' === $token || '' === $chat_id ) {
			return new WP_Error( 'missing_rubika', __( 'توکن ربات یا شناسه چت روبیکا وارد نشده است.', 'rasadkhaneh' ) );
		}

		$endpoint = 'https://botapi.rubika.ir/v3/' . rawurlencode( $token ) . '/sendMessage';
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout'   => $blocking ? 15 : 5,
				'blocking'  => $blocking,
				'headers'   => array(
					'Content-Type' => 'application/json; charset=utf-8',
					'Accept'       => 'application/json',
				),
				'body'      => wp_json_encode(
					array(
						'chat_id' => $chat_id,
						'text'    => (string) $text,
					)
				),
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
		$is_ok = is_array( $json ) && (
			( isset( $json['status'] ) && 'OK' === strtoupper( (string) $json['status'] ) )
			|| ( isset( $json['status_code'] ) && 200 === (int) $json['status_code'] )
		);
		if ( $code < 200 || $code >= 300 || ! $is_ok ) {
			$err = is_array( $json ) && ! empty( $json['message'] )
				? (string) $json['message']
				: sprintf( __( 'خطا در ارسال به روبیکا (کد %d). توکن ربات و شناسه چت را بررسی کنید.', 'rasadkhaneh' ), $code );
			return new WP_Error( 'rubika_error', $err );
		}

		return $json;
	}

	public function get_channel_labels() {
		return array(
			'telegram' => 'تلگرام',
			'bale'     => 'بله',
			'eitaa'    => 'ایتا',
			'rubika'   => 'روبیکا',
		);
	}

	/**
	 * Determine which messengers are currently enabled & configured.
	 */
	public function get_active_channels( $settings = null, $target = 'all' ) {
		if ( null === $settings ) {
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		}
		$candidates = array(
			'telegram' => ! empty( $settings['tg_enabled'] ) && '' !== trim( (string) ( $settings['tg_group_token'] ?? '' ) ),
			'bale'     => ! empty( $settings['bale_enabled'] ) && '' !== trim( (string) ( $settings['bale_group_token'] ?? '' ) ),
			'eitaa'    => ! empty( $settings['eitaa_enabled'] ) && '' !== trim( (string) ( $settings['eitaa_token'] ?? '' ) ) && '' !== trim( (string) ( $settings['eitaa_chat_id'] ?? '' ) ),
			'rubika'   => ! empty( $settings['rubika_enabled'] ) && '' !== trim( (string) ( $settings['rubika_token'] ?? '' ) ) && '' !== trim( (string) ( $settings['rubika_chat_id'] ?? '' ) ),
		);
		$active = array();
		foreach ( $candidates as $ch => $on ) {
			if ( 'all' !== $target && $ch !== $target ) {
				continue;
			}
			if ( $on ) {
				$active[] = $ch;
			}
		}
		return $active;
	}

	public function html_to_plain_messenger_text( $html ) {
		$txt = preg_replace_callback(
			'#<a\s+href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#is',
			static function ( $m ) {
				$lbl = trim( wp_strip_all_tags( html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' ) ) );
				$url = html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' );
				return '' !== $lbl ? ( $lbl . "\n🔗 " . $url ) : $url;
			},
			(string) $html
		);
		return trim( html_entity_decode( wp_strip_all_tags( (string) $txt ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Dispatch an event payload to all active messengers (or one specific channel).
	 */
	public function dispatch_to_channels( array $opts, $settings = null, $blocking = false, $target_channel = 'all' ) {
		if ( null === $settings ) {
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		}
		$channels = $this->get_active_channels( $settings, $target_channel );
		if ( empty( $channels ) ) {
			$msg = 'all' === $target_channel
				? __( 'هیچ پیام‌رسانی فعال و متصل نشده است.', 'rasadkhaneh' )
				: __( 'پیام‌رسان انتخاب‌شده فعال یا پیکربندی نشده است.', 'rasadkhaneh' );
			return new WP_Error( 'no_active_channel', $msg );
		}

		$html       = (string) ( $opts['html'] ?? '' );
		$plain_text = isset( $opts['text'] ) && '' !== (string) $opts['text']
			? (string) $opts['text']
			: $this->html_to_plain_messenger_text( $html );
		$buttons    = isset( $opts['buttons'] ) && is_array( $opts['buttons'] ) ? $opts['buttons'] : array();
		$topic_id   = ! empty( $opts['topic_id'] ) ? absint( $opts['topic_id'] ) : null;
		$type       = (string) ( $opts['type'] ?? 'message' );
		$labels     = $this->get_channel_labels();

		$sent_channels = array();
		$errors        = array();

		foreach ( $channels as $ch ) {
			if ( 'telegram' === $ch || 'bale' === $ch ) {
				$payload = array(
					'action'         => 'send',
					'type'           => $type,
					'text'           => $html,
					'group_token'    => 'bale' === $ch ? trim( (string) $settings['bale_group_token'] ) : trim( (string) $settings['tg_group_token'] ),
					'platform_label' => $labels[ $ch ],
					'buttons'        => $buttons,
				);
				if ( 'telegram' === $ch && $topic_id ) {
					$payload['topic_id'] = $topic_id;
				}
				if ( ! empty( $opts['period'] ) ) {
					$payload['period'] = $opts['period'];
				}
				if ( ! empty( $opts['order_id'] ) ) {
					$payload['order_id'] = absint( $opts['order_id'] );
				}
				$res = $this->send_to_hub( $payload, $settings, $blocking );
				if ( ! is_wp_error( $res ) && ! empty( $opts['order_id'] ) ) {
					$msg_id = absint( $res['message_id'] ?? ( $res['result']['message_id'] ?? 0 ) );
					if ( $msg_id > 0 ) {
						$this->save_bot_message_id( absint( $opts['order_id'] ), $ch, $msg_id );
					}
				}
			} elseif ( 'eitaa' === $ch ) {
				$res = $this->send_to_eitaa( $plain_text, $settings, $blocking );
			} elseif ( 'rubika' === $ch ) {
				$res = $this->send_to_rubika( $plain_text, $settings, $blocking );
			} else {
				continue;
			}

			if ( is_wp_error( $res ) ) {
				$errors[ $ch ] = $labels[ $ch ] . ': ' . $res->get_error_message();
			} else {
				$sent_channels[] = $ch;
			}
		}

		if ( empty( $sent_channels ) && ! empty( $errors ) ) {
			return new WP_Error( 'dispatch_failed', implode( ' | ', $errors ) );
		}

		return array(
			'ok'            => true,
			'sent_channels' => $sent_channels,
			'errors'        => $errors,
		);
	}

	/* ==================== Card-to-card receipts ==================== */

	public static function get_order_receipt_url( $order ) {
		$url = '';
		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			return $url;
		}

		// Some receipt plugins still write to postmeta on stores using HPOS.
		$read_post_meta = class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled()
			&& in_array( get_post_type( $order->get_id() ), array( 'shop_order', 'shop_order_placehold' ), true );
		foreach ( self::RECEIPT_META_KEYS as $key ) {
			$url = self::normalize_receipt_url( $order->get_meta( $key, true ) );
			if ( '' === $url && $read_post_meta ) {
				$url = self::normalize_receipt_url( get_post_meta( $order->get_id(), $key, true ) );
			}
			if ( '' !== $url ) {
				break;
			}
		}
		return self::normalize_receipt_url( apply_filters( 'rasadkhaneh_order_receipt_url', $url, $order ) );
	}

	private static function normalize_receipt_url( $value ) {
		$value = is_string( $value ) || is_int( $value ) ? trim( (string) $value ) : '';
		if ( ctype_digit( $value ) ) {
			$value = wp_get_attachment_url( (int) $value ) ?: '';
		}
		if ( ! preg_match( '#^https?://#i', $value ) ) {
			return '';
		}
		$url = esc_url_raw( $value, array( 'http', 'https' ) );
		return wp_parse_url( $url, PHP_URL_HOST ) ? $url : '';
	}

	public static function receipt_record( $order, $revision ) {
		$record = $order->get_meta( '_rasadkhaneh_tg_receipt_sent', true );
		return '' !== $revision && ( $record['hash'] ?? '' ) === $revision ? $record : array();
	}

	public static function order_accepts_receipts( $order ) {
		return $order instanceof WC_Order && ! ( $order instanceof WC_Order_Refund ) && ! $order->get_date_paid()
			&& ( $order->has_status( array( 'pending', 'on-hold' ) )
				|| ( in_array( $order->get_payment_method(), array( 'bacs', 'rasadkhaneh_c2c' ), true ) && $order->has_status( 'failed' ) ) );
	}

	public static function receipt_approve_status( $status ) {
		$status = is_string( $status ) ? preg_replace( '/^wc-/', '', sanitize_key( $status ) ) : '';
		$status = 'onhold' === $status ? 'on-hold' : $status;
		return isset( Rasadkhaneh_Admin::order_statuses()[ 'wc-' . $status ] ) ? $status : 'processing';
	}

	public function queue_receipt_dispatch( $order_id ) {
		$this->receipt_queue[ $order_id ] = true;
	}

	public function queue_receipt_meta_dispatch( $meta_id, $order_id, $meta_key ) {
		if ( in_array( $meta_key, self::RECEIPT_META_KEYS, true ) ) {
			$this->queue_receipt_dispatch( $order_id );
		}
	}

	public function dispatch_queued_receipts() {
		if ( ! $this->receipt_queue || '' === $this->receipt_chat_id( Rasadkhaneh_Admin::instance()->get_saved_settings() ) ) {
			return;
		}
		foreach ( array_keys( $this->receipt_queue ) as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( self::order_accepts_receipts( $order ) ) {
				$order->read_meta_data( true );
				$this->send_receipt_to_group( $order, self::get_order_receipt_url( $order ) );
			}
		}
	}

	private function receipt_chat_id( $settings ) {
		$token = (string) ( $settings['tg_group_token'] ?? '' );
		if ( empty( $settings['tg_enabled'] ) || empty( $settings['tg_receipt_enabled'] ?? 1 ) || 0 !== strpos( $token, 'SBT1.' ) ) {
			return '';
		}
		return (string) ( self::inspect_group_token( $token )['c'] ?? '' );
	}

	public function with_receipt_lock( $order_id, callable $callback ) {
		global $wpdb;
		// Serialize upload, dispatch and decisions for this order across requests.
		$key = 'rh_receipt_' . $this->get_site_id() . '_' . $order_id;
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $key ) ) ) {
			return new WP_Error( 'receipt_busy', __( 'درخواست دیگری برای این فیش در حال انجام است. دوباره تلاش کنید.', 'rasadkhaneh' ), 409 );
		}
		try {
			$order = wc_get_order( $order_id );
			if ( ! self::order_accepts_receipts( $order ) ) {
				return new WP_Error( 'receipt_ineligible', __( 'این سفارش در انتظار بررسی واریز نیست.', 'rasadkhaneh' ), 409 );
			}
			$order->read_meta_data( true );
			return $callback( $order );
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $key ) );
		}
	}

	private function build_receipt_caption( $order, $receipt_url, $sent_at, $link = true ) {
		$total = wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) );
		$total = html_entity_decode( wp_strip_all_tags( $total ), ENT_QUOTES, 'UTF-8' );
		if ( class_exists( 'Rasadkhaneh_Messages' ) && Rasadkhaneh_Messages::is_customized( 'tg_receipt' ) ) {
			return Rasadkhaneh_Messages::render(
				'tg_receipt',
				array(
					'order_number'   => (string) $order->get_order_number(),
					'customer_name'  => (string) $order->get_formatted_billing_full_name(),
					'customer_phone' => (string) $order->get_billing_phone(),
					'total'          => $this->to_fa_digits( $total ),
					'payment_method' => (string) ( $order->get_payment_method_title() ?: $order->get_payment_method() ),
					'receipt_ref'    => (string) $order->get_meta( '_rasadkhaneh_receipt_ref', true ),
					'card_last4'     => (string) $order->get_meta( '_rasadkhaneh_receipt_card_last4', true ),
					'jalali_date'    => $this->format_jalali_now( $sent_at ),
				),
				'html'
			);
		}
		// Private receipts are not linked: the URL requires a store login and must not be shared in the group.
		$title = $link
			? sprintf( '<a href="%s">فیش کارت‌به‌کارت</a>', $this->tg_esc( $receipt_url ) )
			: 'فیش کارت‌به‌کارت';
		return sprintf(
			"🧾 %1\$s | سفارش <b>#%2\$s</b>\n👤 %3\$s\n📞 %4\$s\n💳 مبلغ قابل پرداخت: %5\$s\nروش پرداخت: %6\$s\n🕓 %7\$s",
			$title,
			$this->tg_esc( $order->get_order_number() ),
			$this->tg_esc( $order->get_formatted_billing_full_name() ),
			$this->tg_esc( $order->get_billing_phone() ),
			$this->tg_esc( $this->to_fa_digits( $total ) ),
			$this->tg_esc( $order->get_payment_method_title() ?: $order->get_payment_method() ),
			$this->format_jalali_now( $sent_at )
		);
	}

	private function receipt_admin_button( $order_id ) {
		return array(
			'text' => '🖥 مشاهده سفارش در رصدخانه',
			'url'  => admin_url( 'admin.php?page=rasadkhaneh-orders&order_id=' . $order_id ),
		);
	}

	public function send_receipt_to_group( $order, $receipt_url ) {
		if ( '' === $receipt_url || ! self::order_accepts_receipts( $order ) ) {
			return false;
		}
		$order_id = $order->get_id();
		unset( $this->receipt_queue[ $order_id ] );
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$chat_id  = $this->receipt_chat_id( $settings );
		if ( '' === $chat_id ) {
			return false;
		}

		return $this->with_receipt_lock( $order_id, function ( $order ) use ( $order_id, $receipt_url, $settings, $chat_id ) {
			if ( self::get_order_receipt_url( $order ) !== $receipt_url ) {
				return false;
			}
			$hash = hash( 'sha256', $receipt_url );
			$sent = self::receipt_record( $order, $hash );
			if ( ( $sent['chat_id'] ?? '' ) === $chat_id || ! empty( $sent['decision'] ) ) {
				return true;
			}

			$sent_at    = time();
			$prefix     = 'sb_rcpt:' . $this->get_site_id() . ':' . $order_id . ':';
			$local_path = Rasadkhaneh_Tracking::get_private_receipt_path( $order );
			$is_private = '' !== $local_path;
			// Private receipts are uploaded as bytes through the hub; external receipts are still fetched by URL.
			$media = $is_private
				? array(
					'media_b64'  => base64_encode( (string) file_get_contents( $local_path ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.file_get_contents_file_get_contents
					'media_mime' => wp_get_image_mime( $local_path ),
				)
				: array( 'media_url' => $receipt_url );
			$result  = $this->send_to_hub(
				array(
					'text'      => $this->build_receipt_caption( $order, $receipt_url, $sent_at, ! $is_private ),
				) + $media + array(
					'topic_id'  => absint( $settings['tg_topic_orders'] ?? 0 ),
					'buttons'   => array(
						array(
							array( 'text' => '✅ تایید واریز', 'callback_data' => $prefix . 'approve' ),
							array( 'text' => '❌ رد فیش', 'callback_data' => $prefix . 'reject' ),
						),
						array( $this->receipt_admin_button( $order_id ) ),
					),
				),
				$settings,
				true
			);
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			if ( empty( $result['message_id'] ) ) {
				return new WP_Error( 'receipt_dispatch_failed', __( 'شناسه پیام فیش از ربات دریافت نشد.', 'rasadkhaneh' ) );
			}
			$order->update_meta_data( '_rasadkhaneh_tg_receipt_sent', array(
				'hash'       => $hash,
				'chat_id'    => $chat_id,
				'message_id' => (string) $result['message_id'],
				'sent_at'    => $sent_at,
			) );
			$order->delete_meta_data( '_rasadkhaneh_receipt_rejected' );
			$order->save_meta_data();
			return true;
		} );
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
		$this->queue_receipt_dispatch( $order_id );
		$this->maybe_dispatch_order_alert( $order, $new_status, $old_status );
	}

	public function maybe_dispatch_order_alert( $order, $new_status, $old_status = '' ) {
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( empty( $settings['tg_notify_orders'] ) || empty( $this->get_active_channels( $settings ) ) ) {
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

		// Sending blocks on the Telegram/Bale API, so it runs after the status-change request has finished.
		// With WP-Cron disabled nothing would run it in time, so the send stays inline in that case.
		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			return $this->run_order_alert( $order->get_id(), $norm_new );
		}
		wp_schedule_single_event( time(), self::ORDER_ALERT_HOOK, array( $order->get_id(), $norm_new ) );
		spawn_cron();
		return true;
	}

	/**
	 * Builds and sends one order alert. Runs from the scheduled event or inline when cron is disabled.
	 */
	public function run_order_alert( $order_id, $norm_new ) {
		$order = wc_get_order( absint( $order_id ) );
		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			return false;
		}
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$norm_new = (string) $norm_new;
		$html     = $this->build_order_telegram_html( $order, $norm_new, $settings );
		$plain    = $this->build_order_plain_text( $order, $norm_new, $settings );
		$buttons  = ! empty( $settings['tg_inline_buttons'] ) ? $this->build_order_inline_buttons( $order, $norm_new ) : array();
		$topic    = absint( $settings['tg_topic_orders'] ?? 0 );

		$res = $this->dispatch_to_channels(
			array(
				'type'     => 'order',
				'order_id' => $order->get_id(),
				'html'     => $html,
				'text'     => $plain,
				'topic_id' => $topic > 0 ? $topic : null,
				'buttons'  => $buttons,
			),
			$settings,
			! empty( $settings['tg_reply_tracking_enabled'] ) // blocking so Worker's message_id can be mapped for reply-tracking.
		);

		return ! is_wp_error( $res );
	}

	/**
	 * Extract normalized order fields once for both HTML (Telegram/Bale) and plain-text (Eitaa/Rubika) formatters.
	 */
	public function extract_order_message_data( $order, $norm_status = null, $settings = null ) {
		if ( null === $settings ) {
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		}
		if ( null === $norm_status ) {
			$norm_status = $this->normalize_status( $order->get_status() );
		}

		$created_dt = $order->get_date_created();
		$order_ts   = $created_dt ? $created_dt->getTimestamp() : time();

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

		$items_data = array();
		$total_qty  = 0;
		if ( ! empty( $settings['tg_order_show_items'] ) ) {
			foreach ( $order->get_items() as $item ) {
				$iq         = max( 1, (int) $item->get_quantity() );
				$total_qty += $iq;
				$product    = is_callable( array( $item, 'get_product' ) ) ? $item->get_product() : false;
				$pid        = is_callable( array( $item, 'get_product_id' ) ) ? (int) $item->get_product_id() : 0;

				$clean_title = (string) $item->get_name();
				if ( $product && method_exists( $product, 'get_parent_id' ) && $product->get_parent_id() > 0 ) {
					$parent_obj = wc_get_product( $product->get_parent_id() );
					if ( $parent_obj ) {
						$clean_title = (string) $parent_obj->get_name();
					} elseif ( method_exists( $product, 'get_title' ) ) {
						$clean_title = (string) $product->get_title();
					}
				}

				$prod_url = '';
				if ( $product && method_exists( $product, 'get_permalink' ) ) {
					$prod_url = (string) $product->get_permalink();
				}
				if ( '' === $prod_url && $pid > 0 ) {
					$prod_url = (string) get_permalink( $pid );
				}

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
					foreach ( (array) $product->get_variation_attributes() as $ak => $av ) {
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

				$items_data[] = array(
					'title'      => $clean_title,
					'url'        => $prod_url,
					'attrs'      => $attr_lines,
					'qty'        => $iq,
					'line_total' => (float) $order->get_line_total( $item, false, false ),
				);
			}
		}

		$ship_title   = $order->get_shipping_method() ?: '';
		$ship_cost    = (float) $order->get_shipping_total();
		$ship_amt_txt = $ship_cost > 0 ? $this->format_money_en( $ship_cost ) : 'رایگان';
		$ship_line    = ( '' !== $ship_title && '—' !== $ship_title )
			? ( $ship_title . ' - ' . $ship_amt_txt )
			: $ship_amt_txt;

		return array(
			'order_id'     => (int) $order->get_id(),
			'order_code'   => (string) $order->get_order_number(),
			'jalali_date'  => $this->format_jalali_ymd_hm( $order_ts ),
			'status_label' => $this->status_label( $norm_status ),
			'show_items'   => ! empty( $settings['tg_order_show_items'] ),
			'show_address' => ! empty( $settings['tg_order_show_address'] ),
			'total_qty'    => $total_qty,
			'items'        => $items_data,
			'subtotal'     => (float) $order->get_subtotal(),
			'discount'     => (float) $order->get_discount_total(),
			'ship_line'    => $ship_line,
			'total'        => (float) $order->get_total(),
			'pay_title'    => $order->get_payment_method_title() ?: '—',
			'cust_name'    => trim( $order->get_formatted_shipping_full_name() ) ?: ( trim( $order->get_formatted_billing_full_name() ) ?: 'مهمان' ),
			'phone'        => trim( (string) $order->get_billing_phone() ),
			'full_loc'     => $full_loc,
			'postcode'     => $postcode,
			'cust_note'    => trim( (string) $order->get_customer_note() ),
			'admin_url'    => admin_url( 'admin.php?page=rasadkhaneh-orders&order_id=' . (int) $order->get_id() ),
		);
	}

	public function build_order_telegram_html( $order, $norm_status = null, $settings = null ) {
		$d     = $this->extract_order_message_data( $order, $norm_status, $settings );
		if ( class_exists( 'Rasadkhaneh_Messages' ) && Rasadkhaneh_Messages::is_customized( 'tg_order' ) ) {
			$items_html = array();
			if ( $d['show_items'] ) {
				foreach ( $d['items'] as $it ) {
					$items_html[] = '' !== $it['url']
						? '🔸 <a href="' . esc_url( $it['url'] ) . '">' . $this->tg_esc( $it['title'] ) . '</a>'
						: '🔸 ' . $this->tg_esc( $it['title'] );
					foreach ( $it['attrs'] as $al ) {
						$items_html[] = $this->tg_esc( $al );
					}
					$items_html[] = 'تعداد: ' . $it['qty'] . ' عدد | مبلغ: ' . $this->tg_esc( $this->format_money_en( $it['line_total'] ) );
				}
			}
			return Rasadkhaneh_Messages::render(
				'tg_order',
				array(
					'order_number'   => (string) $d['order_code'],
					'jalali_date'    => (string) $d['jalali_date'],
					'status_label'   => (string) $d['status_label'],
					'items_count'    => (string) $d['total_qty'],
					'items_list'     => implode( "\n", $items_html ),
					'subtotal'       => $this->format_money_en( $d['subtotal'] ),
					'discount'       => $d['discount'] > 0 ? $this->format_money_en( $d['discount'] ) : '',
					'shipping'       => (string) $d['ship_line'],
					'total'          => $this->format_money_en( $d['total'] ),
					'payment_method' => (string) $d['pay_title'],
					'customer_name'  => (string) $d['cust_name'],
					'customer_phone' => (string) $d['phone'],
					'address'        => $d['show_address'] ? (string) $d['full_loc'] : '',
					'postcode'       => $d['show_address'] ? (string) $d['postcode'] : '',
					'customer_note'  => (string) $d['cust_note'],
					'admin_url'      => (string) $d['admin_url'],
				),
				'html',
				array( 'items_list' )
			);
		}
		$sep   = '--------------------------';
		$lines = array(
			'🛍️ <b>سفارش جدید با کد ' . $this->tg_esc( $d['order_code'] ) . '</b>',
			'📅 ' . $this->tg_esc( $d['jalali_date'] ),
			'📦 وضعیت سفارش: ' . $this->tg_esc( $d['status_label'] ),
		);

		if ( $d['show_items'] ) {
			$lines[] = $sep;
			$lines[] = '🧾 آیتمها (' . $d['total_qty'] . '):';
			foreach ( $d['items'] as $it ) {
				if ( '' !== $it['url'] ) {
					$lines[] = '🔸 <a href="' . esc_url( $it['url'] ) . '">' . $this->tg_esc( $it['title'] ) . '</a>';
				} else {
					$lines[] = '🔸 ' . $this->tg_esc( $it['title'] );
				}
				foreach ( $it['attrs'] as $al ) {
					$lines[] = $this->tg_esc( $al );
				}
				$lines[] = 'تعداد: ' . $it['qty'] . ' عدد | مبلغ: ' . $this->tg_esc( $this->format_money_en( $it['line_total'] ) );
			}
		}

		$lines[] = $sep;
		$lines[] = 'جمع محصولات: ' . $this->tg_esc( $this->format_money_en( $d['subtotal'] ) );
		if ( $d['discount'] > 0 ) {
			$lines[] = 'تخفیف: ' . $this->tg_esc( $this->format_money_en( $d['discount'] ) );
		}
		$lines[] = 'حمل و نقل: ' . $this->tg_esc( $d['ship_line'] );
		$lines[] = '💵 <b>مجموع سفارش: ' . $this->tg_esc( $this->format_money_en( $d['total'] ) ) . '</b>';
		$lines[] = '💳 نحوه پرداخت: ' . $this->tg_esc( $d['pay_title'] );

		$lines[] = $sep;
		$lines[] = '👤 <b>اطلاعات مشتری:</b>';
		$lines[] = 'نام: ' . $this->tg_esc( $d['cust_name'] );
		if ( '' !== $d['phone'] ) {
			$lines[] = '📞 تلفن: ' . $this->tg_esc( $d['phone'] );
		}
		if ( $d['show_address'] ) {
			if ( '' !== $d['full_loc'] ) {
				$lines[] = '📍 آدرس: ' . $this->tg_esc( $d['full_loc'] );
			}
			if ( '' !== $d['postcode'] ) {
				$lines[] = '✉️ کد پستی: ' . $this->tg_esc( $d['postcode'] );
			}
		}
		if ( '' !== $d['cust_note'] ) {
			$lines[] = '📝 یادداشت مشتری: ' . $this->tg_esc( $d['cust_note'] );
		}

		return implode( "\n", $lines );
	}

	/**
	 * Build clean formatted plain-text order message for Eitaa & Rubika (no raw HTML tags).
	 */
	public function build_order_plain_text( $order, $norm_status = null, $settings = null ) {
		$d     = $this->extract_order_message_data( $order, $norm_status, $settings );
		if ( class_exists( 'Rasadkhaneh_Messages' ) && Rasadkhaneh_Messages::is_customized( 'tg_order' ) ) {
			$items_txt = array();
			if ( $d['show_items'] ) {
				foreach ( $d['items'] as $it ) {
					$items_txt[] = '🔸 ' . $it['title'];
					foreach ( $it['attrs'] as $al ) {
						$items_txt[] = '   ' . $al;
					}
					$items_txt[] = '   تعداد: ' . $it['qty'] . ' عدد | مبلغ: ' . $this->format_money_en( $it['line_total'] );
				}
			}
			return Rasadkhaneh_Messages::render(
				'tg_order',
				array(
					'order_number'   => (string) $d['order_code'],
					'jalali_date'    => (string) $d['jalali_date'],
					'status_label'   => (string) $d['status_label'],
					'items_count'    => (string) $d['total_qty'],
					'items_list'     => implode( "\n", $items_txt ),
					'subtotal'       => $this->format_money_en( $d['subtotal'] ),
					'discount'       => $d['discount'] > 0 ? $this->format_money_en( $d['discount'] ) : '',
					'shipping'       => (string) $d['ship_line'],
					'total'          => $this->format_money_en( $d['total'] ),
					'payment_method' => (string) $d['pay_title'],
					'customer_name'  => (string) $d['cust_name'],
					'customer_phone' => (string) $d['phone'],
					'address'        => $d['show_address'] ? (string) $d['full_loc'] : '',
					'postcode'       => $d['show_address'] ? (string) $d['postcode'] : '',
					'customer_note'  => (string) $d['cust_note'],
					'admin_url'      => (string) $d['admin_url'],
				),
				'plain'
			);
		}
		$sep   = '--------------------------';
		$lines = array(
			'🛍️ سفارش جدید با کد ' . $d['order_code'],
			'📅 ' . $d['jalali_date'],
			'📦 وضعیت سفارش: ' . $d['status_label'],
		);

		if ( $d['show_items'] ) {
			$lines[] = $sep;
			$lines[] = '🧾 آیتم‌ها (' . $d['total_qty'] . '):';
			foreach ( $d['items'] as $it ) {
				$lines[] = '🔸 ' . $it['title'];
				foreach ( $it['attrs'] as $al ) {
					$lines[] = '   ' . $al;
				}
				$lines[] = '   تعداد: ' . $it['qty'] . ' عدد | مبلغ: ' . $this->format_money_en( $it['line_total'] );
			}
		}

		$lines[] = $sep;
		$lines[] = 'جمع محصولات: ' . $this->format_money_en( $d['subtotal'] );
		if ( $d['discount'] > 0 ) {
			$lines[] = 'تخفیف: ' . $this->format_money_en( $d['discount'] );
		}
		$lines[] = 'حمل و نقل: ' . $d['ship_line'];
		$lines[] = '💵 مجموع سفارش: ' . $this->format_money_en( $d['total'] );
		$lines[] = '💳 نحوه پرداخت: ' . $d['pay_title'];

		$lines[] = $sep;
		$lines[] = '👤 اطلاعات مشتری:';
		$lines[] = 'نام: ' . $d['cust_name'];
		if ( '' !== $d['phone'] ) {
			$lines[] = '📞 تلفن: ' . $d['phone'];
		}
		if ( $d['show_address'] ) {
			if ( '' !== $d['full_loc'] ) {
				$lines[] = '📍 آدرس: ' . $d['full_loc'];
			}
			if ( '' !== $d['postcode'] ) {
				$lines[] = '✉️ کد پستی: ' . $d['postcode'];
			}
		}
		if ( '' !== $d['cust_note'] ) {
			$lines[] = '📝 یادداشت مشتری: ' . $d['cust_note'];
		}
		$lines[] = $sep;
		$lines[] = '🖥 مشاهده سفارش در رصدخانه:';
		$lines[] = $d['admin_url'];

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
		if ( empty( $settings['tg_stock_alerts'] ) || empty( $this->get_active_channels( $settings ) ) ) {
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
		$res   = $this->dispatch_to_channels(
			array(
				'type'     => 'stock',
				'html'     => ( class_exists( 'Rasadkhaneh_Messages' ) && Rasadkhaneh_Messages::is_customized( 'out' === $alert_mode ? 'tg_stock_out' : 'tg_stock_low' ) )
					? Rasadkhaneh_Messages::render(
						'out' === $alert_mode ? 'tg_stock_out' : 'tg_stock_low',
						array(
							'product_name'     => (string) $title,
							'variation_detail' => (string) $var_detail,
							'sku'              => (string) $sku,
							'stock_qty'        => $this->to_fa_digits( $qty ),
							'threshold'        => $this->to_fa_digits( $threshold ),
							'jalali_date'      => $this->format_jalali_now(),
						),
						'html'
					)
					: implode( "\n", $lines ),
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

		// Store the state only after the send did not fail, so a failed alert is retried on the next stock change.
		if ( ! is_wp_error( $res ) && function_exists( 'update_post_meta' ) ) {
			update_post_meta( $pid, '_rasadkhaneh_tg_stock_state', $state_token );
		}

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
		if ( empty( $this->get_active_channels( $settings ) ) ) {
			return;
		}
		if ( empty( $settings['tg_rep_daily'] ) && empty( $settings['tg_rep_weekly'] ) && empty( $settings['tg_rep_monthly'] ) ) {
			return;
		}

		$now_dt      = ( new DateTimeImmutable( '@' . time() ) )->setTimezone( $this->get_timezone() );
		$cur_hour    = (int) $now_dt->format( 'G' );
		$target_hour = (int) ( $settings['tg_rep_hour'] ?? 22 );
		// Catch-up: WP-Cron is hourly and runs on visits, so a tick may come after the target hour
		// (or never at that exact hour). Any tick at or after the target hour sends that day's report once.
		if ( $cur_hour < $target_hour ) {
			return;
		}

		$ymd_key   = $now_dt->format( 'Y-m-d' );
		$sent_meta = get_option( 'rasadkhaneh_tg_last_reports', array() );
		if ( ! is_array( $sent_meta ) ) {
			$sent_meta = array();
		}

		list( $jy, $jm, $jd ) = Rasadkhaneh_Date::gregorian_to_jalali( (int) $now_dt->format( 'Y' ), (int) $now_dt->format( 'n' ), (int) $now_dt->format( 'j' ) );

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

		// 3. Monthly report: for the Jalali month that just ended, sent on days 1–3 of the next month.
		// The key is the ended month (not the day), so a missed day is caught up on the next days.
		$today_jd = (int) $jd;
		if ( ! empty( $settings['tg_rep_monthly'] ) && $today_jd <= 3 ) {
			$ended_dt = $now_dt->modify( '-' . $today_jd . ' days' );
			list( $ejy, $ejm ) = Rasadkhaneh_Date::gregorian_to_jalali( (int) $ended_dt->format( 'Y' ), (int) $ended_dt->format( 'n' ), (int) $ended_dt->format( 'j' ) );
			$month_key = $ejy . '-' . $ejm;
			if ( ( $sent_meta['monthly'] ?? '' ) !== $month_key ) {
				if ( $this->dispatch_period_report( 'monthly', $settings, false ) ) {
					$sent_meta['monthly'] = $month_key;
				}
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

		$paid_statuses = wc_get_is_paid_statuses();
		$gross         = 0.0;
		$net           = 0.0;
		$paid_cnt      = 0;
		$all_cnt       = 0;
		$pending_cnt   = 0;
		$items_sold    = 0;
		$top_prods     = array();

		// Page through every order in the range. The old single query stopped at 2500 orders without any warning.
		$batch = 500;
		$paged = 1;
		do {
			$orders = wc_get_orders(
				array(
					'type'         => 'shop_order',
					'limit'        => $batch,
					'paged'        => $paged,
					'orderby'      => 'ID',
					'order'        => 'ASC',
					'return'       => 'objects',
					'date_created' => $start->getTimestamp() . '...' . $end->getTimestamp(),
					'status'       => array_keys( Rasadkhaneh_Admin::order_statuses() ),
				)
			);
			foreach ( (array) $orders as $o ) {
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
						// Refunded units are not sold units.
						$q = max( 0, (int) $it->get_quantity() + (int) $o->get_qty_refunded_for_item( $it->get_id() ) );
						if ( 0 === $q ) {
							continue;
						}
						$items_sold += $q;
						// Group by product ID, so two products that share a name are counted separately.
						$k = (int) $it->get_product_id();
						if ( ! isset( $top_prods[ $k ] ) ) {
							$top_prods[ $k ] = array( 'name' => (string) $it->get_name(), 'qty' => 0 );
						}
						$top_prods[ $k ]['qty'] += $q;
					}
				}
			}
			$paged++;
		} while ( is_array( $orders ) && count( $orders ) === $batch && $paged <= 1000 );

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

	public function dispatch_period_report( $period = 'daily', $settings = null, $blocking = true, $target_channel = 'all' ) {
		if ( null === $settings ) {
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		}
		$text  = $this->build_period_report_html( $period );
		$topic = absint( $settings['tg_topic_reports'] ?? 0 );
		$res   = $this->dispatch_to_channels(
			array(
				'type'     => 'report',
				'period'   => $period,
				'html'     => $text,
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
			$blocking,
			$target_channel
		);
		return $blocking ? $res : ! is_wp_error( $res );
	}

	/* ==================== 5. AJAX Sync, Manual Report & Bot Callback Webhook ==================== */

	private function verify_admin_ajax() {
		if ( ! ( class_exists( 'Rasadkhaneh_Roles' ) ? Rasadkhaneh_Roles::can( 'rh_manage_messages' ) : current_user_can( 'manage_woocommerce' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'شما دسترسی لازم را ندارید.', 'rasadkhaneh' ) ), 403 );
		}
		check_ajax_referer( 'rasadkhaneh_admin', 'nonce' );
	}

	/**
	 * Shared Central-Worker sync & test helper for Telegram (SBT1.*) and Bale (SBB1.*).
	 */
	private function run_hub_sync_and_test( $platform, $token, $hub_url = '' ) {
		$is_bale = ( 'bale' === $platform );
		$label   = $is_bale ? 'بله' : 'تلگرام';
		$prefix  = $is_bale ? 'SBB1.' : 'SBT1.';

		if ( '' === $token ) {
			wp_send_json_error( array( 'message' => sprintf( __( 'لطفاً توکن اختصاصی گروه %s را که از ربات دریافت کرده‌اید وارد کنید.', 'rasadkhaneh' ), $label ) ), 400 );
		}
		if ( 0 !== strpos( $token, $prefix ) ) {
			wp_send_json_error( array( 'message' => sprintf( __( 'فرمت توکن %1$s باید با %2$s شروع شود. دستور /token را داخل گروه %1$s ارسال کنید.', 'rasadkhaneh' ), $label, $prefix ) ), 400 );
		}

		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( $is_bale ) {
			$settings['bale_group_token'] = $token;
		} else {
			$settings['tg_group_token'] = $token;
		}
		if ( '' !== $hub_url ) {
			$settings['tg_hub_url'] = $hub_url;
		}

		$site_name = get_bloginfo( 'name' ) ?: 'فروشگاه';
		$test_msg  = "✅ <b>اتصال رصدخانه به {$label} با موفقیت برقرار شد!</b>\n"
			. '🏪 <b>فروشگاه:</b> ' . $this->tg_esc( $site_name ) . "\n"
			. '🕒 ' . $this->tg_esc( $this->format_jalali_now() ) . "\n"
			. 'از این پس اعلان‌های سفارش، هشدارهای موجودی و گزارش‌های فروش طبق تنظیمات شما به این گروه ارسال خواهند شد.';

		$res = $this->send_to_hub(
			array(
				'action'         => 'sync',
				'text'           => $test_msg,
				'group_token'    => $token,
				'platform_label' => $label,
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
			: ( ! empty( $inspected['g'] ) ? sanitize_text_field( (string) $inspected['g'] ) : sprintf( __( 'گروه متصل‌شده %s', 'rasadkhaneh' ), $label ) );
		$now_str     = $this->format_jalali_now();

		if ( $is_bale ) {
			$settings['bale_enabled']      = 1;
			$settings['bale_group_title']  = $group_title;
			$settings['bale_connected_at'] = $now_str;
		} else {
			$settings['tg_enabled']      = 1;
			$settings['tg_group_title']  = $group_title;
			$settings['tg_connected_at'] = $now_str;
		}
		update_option( 'rasadkhaneh_settings', $settings );

		wp_send_json_success(
			array(
				'platform'    => $platform,
				'groupTitle'  => $group_title,
				'connectedAt' => $now_str,
				'settings'    => Rasadkhaneh_Admin::settings_for_browser( $settings ),
			)
		);
	}

	public function ajax_sync_and_test() {
		$this->verify_admin_ajax();
		$token   = sanitize_text_field( wp_unslash( $_POST['group_token'] ?? '' ) );
		$hub_url = esc_url_raw( trim( wp_unslash( $_POST['hub_url'] ?? '' ) ) );
		$this->run_hub_sync_and_test( 'telegram', $token, $hub_url );
	}

	public function ajax_bale_sync_and_test() {
		$this->verify_admin_ajax();
		$token   = sanitize_text_field( wp_unslash( $_POST['group_token'] ?? '' ) );
		$hub_url = esc_url_raw( trim( wp_unslash( $_POST['hub_url'] ?? '' ) ) );
		$this->run_hub_sync_and_test( 'bale', $token, $hub_url );
	}

	public function ajax_messenger_test() {
		$this->verify_admin_ajax();
		$platform = sanitize_key( wp_unslash( $_POST['platform'] ?? '' ) );
		$token    = sanitize_text_field( wp_unslash( $_POST['token'] ?? '' ) );
		$chat_id  = sanitize_text_field( wp_unslash( $_POST['chat_id'] ?? '' ) );
		if ( 'eitaa' === $platform ) {
			$chat_id = ltrim( $chat_id, '@' );
		}

		if ( ! in_array( $platform, array( 'eitaa', 'rubika' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'پلتفرم انتخاب‌شده معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}
		$labels = $this->get_channel_labels();
		$label  = $labels[ $platform ];

		if ( '' === $token || '' === $chat_id ) {
			wp_send_json_error( array( 'message' => sprintf( __( 'لطفاً توکن و شناسه مقصد %s را کامل وارد کنید.', 'rasadkhaneh' ), $label ) ), 400 );
		}

		$settings  = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$site_name = get_bloginfo( 'name' ) ?: 'فروشگاه';
		$test_txt  = "✅ اتصال رصدخانه به {$label} با موفقیت برقرار شد!\n"
			. '🏪 فروشگاه: ' . $site_name . "\n"
			. '🕒 ' . $this->format_jalali_now() . "\n"
			. 'از این پس سفارش‌های جدید، هشدارهای موجودی و گزارش‌های فروش به این مقصد ارسال خواهند شد.';

		if ( 'eitaa' === $platform ) {
			$settings['eitaa_token']   = $token;
			$settings['eitaa_chat_id'] = $chat_id;
			$res                       = $this->send_to_eitaa( $test_txt, $settings, true );
		} else {
			$settings['rubika_token']   = $token;
			$settings['rubika_chat_id'] = $chat_id;
			$res                        = $this->send_to_rubika( $test_txt, $settings, true );
		}

		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}

		$now_str = $this->format_jalali_now();
		if ( 'eitaa' === $platform ) {
			$settings['eitaa_enabled']      = 1;
			$settings['eitaa_connected_at'] = $now_str;
		} else {
			$settings['rubika_enabled']      = 1;
			$settings['rubika_connected_at'] = $now_str;
		}
		update_option( 'rasadkhaneh_settings', $settings );

		wp_send_json_success(
			array(
				'platform'    => $platform,
				'chatId'      => $chat_id,
				'connectedAt' => $now_str,
				'settings'    => Rasadkhaneh_Admin::settings_for_browser( $settings ),
			)
		);
	}

	public function ajax_rubika_detect_chat() {
		$this->verify_admin_ajax();
		$token = sanitize_text_field( wp_unslash( $_POST['token'] ?? '' ) );
		if ( '' === $token ) {
			wp_send_json_error( array( 'message' => __( 'ابتدا توکن ربات روبیکا را وارد کنید.', 'rasadkhaneh' ) ), 400 );
		}

		$endpoint = 'https://botapi.rubika.ir/v3/' . rawurlencode( $token ) . '/getUpdates';
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout'   => 12,
				'headers'   => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'      => wp_json_encode( array( 'limit' => 20 ) ),
				'sslverify' => true,
			)
		);
		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ), 400 );
		}

		$json    = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$updates = ( is_array( $json ) && isset( $json['data']['updates'] ) && is_array( $json['data']['updates'] ) )
			? $json['data']['updates']
			: ( is_array( $json['updates'] ?? null ) ? $json['updates'] : array() );

		$found_id = '';
		foreach ( array_reverse( $updates ) as $upd ) {
			if ( ! is_array( $upd ) ) {
				continue;
			}
			if ( ! empty( $upd['chat_id'] ) ) {
				$found_id = (string) $upd['chat_id'];
				break;
			}
			if ( ! empty( $upd['new_message']['chat_id'] ) ) {
				$found_id = (string) $upd['new_message']['chat_id'];
				break;
			}
		}

		if ( '' === $found_id ) {
			wp_send_json_error( array( 'message' => __( 'پیام جدیدی برای این ربات یافت نشد. یک پیام (مثلاً سلام) داخل گروه یا چت با ربات بفرستید و دوباره دکمه دریافت را بزنید.', 'rasadkhaneh' ) ), 404 );
		}

		wp_send_json_success( array( 'chatId' => $found_id ) );
	}

	public function ajax_send_report_now() {
		$this->verify_admin_ajax();
		$period = sanitize_text_field( wp_unslash( $_POST['period'] ?? 'daily' ) );
		if ( ! in_array( $period, array( 'daily', 'weekly', 'monthly' ), true ) ) {
			$period = 'daily';
		}
		$channel = sanitize_key( wp_unslash( $_POST['channel'] ?? 'all' ) );
		if ( ! in_array( $channel, array( 'all', 'telegram', 'bale', 'eitaa', 'rubika' ), true ) ) {
			$channel = 'all';
		}

		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$res      = $this->dispatch_period_report( $period, $settings, true, $channel );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}

		$labels = $this->get_channel_labels();
		$names  = array();
		foreach ( (array) ( $res['sent_channels'] ?? array() ) as $ch ) {
			if ( isset( $labels[ $ch ] ) ) {
				$names[] = $labels[ $ch ];
			}
		}

		wp_send_json_success(
			array(
				'sent'         => true,
				'period'       => $period,
				'sentChannels' => $names,
			)
		);
	}

	public function ajax_send_order_now() {
		$this->verify_admin_ajax();
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$channel  = sanitize_key( wp_unslash( $_POST['channel'] ?? 'all' ) );
		if ( ! in_array( $channel, array( 'all', 'telegram', 'bale', 'eitaa', 'rubika' ), true ) ) {
			$channel = 'all';
		}

		if ( empty( $this->get_active_channels( $settings, $channel ) ) ) {
			wp_send_json_error( array( 'message' => __( 'ابتدا حداقل یک پیام‌رسان (تلگرام، بله، ایتا یا روبیکا) را فعال و متصل کنید.', 'rasadkhaneh' ) ), 400 );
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
					'status'  => array_keys( Rasadkhaneh_Admin::order_statuses() ),
				)
			);
			$order = ( is_array( $latest ) && ! empty( $latest ) ) ? $latest[0] : false;
		}

		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارشی برای ارسال یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		$norm_st = $this->normalize_status( $order->get_status() );
		$html    = $this->build_order_telegram_html( $order, $norm_st, $settings );
		$plain   = $this->build_order_plain_text( $order, $norm_st, $settings );
		$buttons = ! empty( $settings['tg_inline_buttons'] ) ? $this->build_order_inline_buttons( $order, $norm_st ) : array();
		$topic   = absint( $settings['tg_topic_orders'] ?? 0 );

		$res = $this->dispatch_to_channels(
			array(
				'type'     => 'order',
				'order_id' => $order->get_id(),
				'html'     => $html,
				'text'     => $plain,
				'topic_id' => $topic > 0 ? $topic : null,
				'buttons'  => $buttons,
			),
			$settings,
			true,
			$channel
		);

		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}

		$labels = $this->get_channel_labels();
		$names  = array();
		foreach ( (array) ( $res['sent_channels'] ?? array() ) as $ch ) {
			if ( isset( $labels[ $ch ] ) ) {
				$names[] = $labels[ $ch ];
			}
		}

		wp_send_json_success(
			array(
				'sent'         => true,
				'orderNumber'  => (string) $order->get_order_number(),
				'sentChannels' => $names,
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
			// Low variations of all variable products in one query. Loading each variation as a product object
			// (up to 40 per product, 80 products) made this command very slow.
			global $wpdb;
			$parent_ids = array();
			foreach ( (array) $prods as $p ) {
				if ( is_object( $p ) && 'variable' === $p->get_type() ) {
					$parent_ids[] = absint( $p->get_id() );
				}
			}
			$low_variations = array();
			$parent_ids     = array_filter( array_unique( $parent_ids ) );
			if ( $parent_ids ) {
				$var_rows = $wpdb->get_results(
					"SELECT v.ID AS vid, v.post_parent AS pid, l.stock_quantity AS qty
					 FROM {$wpdb->posts} v
					 JOIN {$wpdb->prefix}wc_product_meta_lookup l ON l.product_id = v.ID
					 JOIN {$wpdb->postmeta} vm ON vm.post_id = v.ID AND vm.meta_key = '_manage_stock' AND vm.meta_value = 'yes'
					 WHERE v.post_type = 'product_variation' AND v.post_status NOT IN ('trash', 'auto-draft')
					 AND v.post_parent IN (" . implode( ',', $parent_ids ) . ")
					 AND l.stock_quantity < " . (int) $threshold . '
					 ORDER BY v.post_parent, v.menu_order, v.ID',
					ARRAY_A
				);
				foreach ( (array) $var_rows as $vr ) {
					$low_variations[ (int) $vr['pid'] ][] = $vr;
				}
			}

			$alerts = array();
			foreach ( $prods as $p ) {
				if ( ! is_object( $p ) ) {
					continue;
				}
				if ( 'variable' === $p->get_type() && method_exists( $p, 'get_children' ) ) {
					foreach ( $low_variations[ (int) $p->get_id() ] ?? array() as $vr ) {
						$vid = (int) $vr['vid'];
						$vq  = (int) $vr['qty'];
						$alerts[] = ( $vq <= 0 ? '🚨 ' : '⚠️ ' ) . $this->tg_esc( $p->get_name() . ' (#' . $vid . ')' ) . ' — موجودی: <b>' . $vq . '</b>';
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
			$clean_id = absint( preg_replace( '/[^0-9]/', '', Rasadkhaneh_Date::to_en_digits( (string) $arg ) ) );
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
		$raw_body = (string) file_get_contents( 'php://input' );

		$sig_header = isset( $_SERVER['HTTP_X_RASADKHANEH_SIGNATURE'] )
			? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_RASADKHANEH_SIGNATURE'] ) )
			: '';

		$timestamp = isset( $_SERVER['HTTP_X_RASADKHANEH_TIMESTAMP'] )
			? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_RASADKHANEH_TIMESTAMP'] ) )
			: '';

		// The signature covers "<timestamp>.<body>". Requests older than 5 minutes are refused.
		$secret   = $this->get_site_secret();
		$expected = hash_hmac( 'sha256', $timestamp . '.' . $raw_body, $secret );

		if ( '' === $sig_header || ! ctype_digit( $timestamp ) || abs( time() - (int) $timestamp ) > 300 || ! hash_equals( $expected, $sig_header ) ) {
			wp_send_json_error( array( 'message' => 'Invalid webhook signature.' ), 403 );
		}

		// Each signed request is accepted once, which stops replay within the freshness window.
		$replay_key = 'rh_cb_' . md5( $sig_header );
		if ( get_transient( $replay_key ) ) {
			wp_send_json_error( array( 'message' => 'Replayed webhook request.' ), 409 );
		}
		set_transient( $replay_key, 1, 10 * MINUTE_IN_SECONDS );

		$data = json_decode( $raw_body, true );
		if ( ! empty( $data['cmd'] ) ) {
			$cmd_res = $this->handle_group_command_query(
				sanitize_key( (string) $data['cmd'] ),
				sanitize_text_field( (string) ( $data['arg'] ?? '' ) )
			);
			wp_send_json_success( $cmd_res );
		}

		if ( 'reply_tracking' === ( $data['action'] ?? '' ) ) {
			wp_send_json_success( $this->handle_reply_tracking( (array) $data ) );
		}
		if ( 'receipt_decision' === ( $data['action'] ?? '' ) ) {
			$result = $this->handle_receipt_decision( $data );
			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'toast' => $result->get_error_message() ), min( 599, max( 400, (int) $result->get_error_data() ) ) );
			}
			wp_send_json_success( $result );
		}

		$order_id       = absint( $data['order_id'] ?? 0 );
		$next_status    = sanitize_text_field( (string) ( $data['status'] ?? '' ) );
		$platform_label = sanitize_text_field( (string) ( $data['platform_label'] ?? 'تلگرام' ) );
		$actor          = sanitize_text_field( (string) ( $data['actor'] ?? $platform_label ) );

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
		// A refunded order is final: a bot button must not move it back into an active or cancelled state.
		if ( 'refunded' === $order->get_status() && 'refunded' !== $wc_target ) {
			wp_send_json_error( array( 'message' => 'Refunded orders cannot change status from a bot button.' ), 409 );
		}
		// Mark deduplication so our own status_changed hook doesn't send a duplicate fresh message
		$this->runtime_sent[ 'ord_' . $order_id . '_' . $next_status ] = true;
		$order->update_meta_data( '_rasadkhaneh_tg_last_status', $next_status );

		$note = sprintf( __( 'وضعیت سفارش از طریق دکمه شیشه‌ای %1$s توسط (%2$s) تغییر کرد.', 'rasadkhaneh' ), $platform_label, $actor );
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

	private function handle_receipt_decision( array $data ) {
		$order_id = filter_var( $data['order_id'] ?? null, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
		$decision = $data['decision'] ?? '';
		if ( ! $order_id || ! in_array( $decision, array( 'approve', 'reject' ), true ) || 'tg' !== ( $data['platform'] ?? '' ) ) {
			return new WP_Error( 'receipt_invalid_decision', __( 'درخواست بررسی فیش نامعتبر است.', 'rasadkhaneh' ), 400 );
		}

		return $this->with_receipt_lock( $order_id, function ( $order ) use ( $data, $decision, $order_id ) {
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
			$chat_id  = $this->receipt_chat_id( $settings );
			$url      = self::get_order_receipt_url( $order );
			$sent     = self::receipt_record( $order, '' !== $url ? hash( 'sha256', $url ) : '' );
			if ( '' === $chat_id || $chat_id !== ( $data['chat_id'] ?? '' ) || $chat_id !== ( $sent['chat_id'] ?? '' )
				|| empty( $sent['message_id'] ) || $sent['message_id'] !== ( $data['message_id'] ?? '' ) ) {
				return new WP_Error( 'receipt_stale', __( 'این فیش قبلاً بررسی شده یا دیگر معتبر نیست.', 'rasadkhaneh' ), 409 );
			}

			$actor = sanitize_text_field( $data['actor'] ?? '' ) ?: 'تلگرام';
			$toast = $this->apply_receipt_decision( $order, $decision, $actor, $settings, $sent );
			if ( is_wp_error( $toast ) ) {
				return $toast;
			}
			$approved = 'approve' === $decision;
			return array(
				'toast'       => $toast,
				'updatedText' => $this->build_receipt_caption( $order, $url, $sent['sent_at'] ) . "\n\n"
					. ( $approved ? '✅ تایید واریز توسط ' : '❌ رد فیش توسط ' ) . $this->tg_esc( $actor ),
				'buttons'     => $approved ? $this->build_order_inline_buttons( $order, $this->normalize_status( $order->get_status() ) ) : array( array( $this->receipt_admin_button( $order_id ) ) ),
			);
		} );
	}

	public function review_receipt( $order_id, $decision, $revision, $actor, $reason = '' ) {
		if ( ! $order_id || ! in_array( $decision, array( 'approve', 'reject' ), true ) ) {
			return new WP_Error( 'receipt_invalid_decision', __( 'درخواست بررسی فیش نامعتبر است.', 'rasadkhaneh' ), 400 );
		}
		$reason = sanitize_text_field( (string) $reason );
		return $this->with_receipt_lock( $order_id, function ( $order ) use ( $decision, $revision, $actor, $reason ) {
			$url = self::get_order_receipt_url( $order );
			if ( '' === $url || hash( 'sha256', $url ) !== $revision ) {
				return new WP_Error( 'receipt_stale', __( 'فیش سفارش تغییر کرده یا حذف شده است.', 'rasadkhaneh' ), 409 );
			}
			$record   = self::receipt_record( $order, $revision ) + array( 'hash' => $revision );
			$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
			$toast    = $this->apply_receipt_decision( $order, $decision, $actor, $settings, $record, $reason );
			return is_wp_error( $toast ) ? $toast : array( 'order' => $order, 'toast' => $toast );
		} );
	}

	private function apply_receipt_decision( $order, $decision, $actor, $settings, array $record, $reason = '' ) {
		if ( ! empty( $record['decision'] ) ) {
			return new WP_Error( 'receipt_already_reviewed', __( 'این فیش قبلاً بررسی شده است.', 'rasadkhaneh' ), 409 );
		}
		$approved = 'approve' === $decision;
		$target   = $approved ? self::receipt_approve_status( $settings['tg_receipt_approve_status'] ?? '' ) : 'on-hold';
		if ( ! $order->has_status( $target ) ) {
			$norm = $this->normalize_status( $target );
			$this->runtime_sent[ 'ord_' . $order->get_id() . '_' . $norm ] = true;
			$order->update_meta_data( '_rasadkhaneh_tg_last_status', $norm );
			if ( ! $order->update_status( $target, '', true ) ) {
				return new WP_Error( 'receipt_status_failed', __( 'تغییر وضعیت سفارش انجام نشد.', 'rasadkhaneh' ), 500 );
			}
		}

		$record['decision'] = $decision;
		$order->update_meta_data( '_rasadkhaneh_tg_receipt_sent', $record );
		if ( $approved ) {
			$order->delete_meta_data( '_rasadkhaneh_receipt_rejected' );
			$order->delete_meta_data( '_rasadkhaneh_receipt_reject_reason' );
			$note = sprintf( __( 'فیش کارت‌به‌کارت توسط %s تایید شد', 'rasadkhaneh' ), $actor );
		} else {
			$order->update_meta_data( '_rasadkhaneh_receipt_rejected', 1 );
			if ( '' !== $reason ) {
				$order->update_meta_data( '_rasadkhaneh_receipt_reject_reason', $reason );
				$note = sprintf( __( 'فیش واریزی تایید نشد (%s)؛ لطفاً تصویر فیش معتبر ارسال کنید.', 'rasadkhaneh' ), $reason );
			} else {
				$order->delete_meta_data( '_rasadkhaneh_receipt_reject_reason' );
				$note = __( 'فیش واریزی تایید نشد؛ لطفاً تصویر فیش معتبر ارسال کنید.', 'rasadkhaneh' );
			}
		}
		$order->save_meta_data();
		$order->add_order_note( $note, true );
		$this->send_customer_sms( $order, $approved ? 'receipt_ok' : 'receipt_reject', array( 'actor' => $actor ) );
		return $approved ? '✅ واریز تایید شد' : '❌ فیش رد شد';
	}

	/* ==================== Reply-to-message tracking ==================== */

	const ORDER_ALERT_HOOK    = 'rasadkhaneh_send_order_alert';
	const CUSTOMER_SMS_HOOK   = 'rasadkhaneh_send_customer_sms_job';
	const BOT_MSG_MAP_OPTION = 'rasadkhaneh_bot_msg_map';
	const BOT_MSG_MAP_LIMIT  = 1000;

	private function save_bot_message_id( $order_id, $platform, $msg_id ) {
		$platform = sanitize_key( $platform );
		$order    = wc_get_order( $order_id );
		if ( $order instanceof WC_Order ) {
			$order->update_meta_data( '_rasadkhaneh_bot_msg_' . $platform, $msg_id );
			$order->save();
		}
		// One bounded option instead of one autoload=false row per message (which was never cleaned up).
		$map = get_option( self::BOT_MSG_MAP_OPTION, array() );
		if ( ! is_array( $map ) ) {
			$map = array();
		}
		$map[ $platform . '_' . $msg_id ] = (int) $order_id;
		if ( count( $map ) > self::BOT_MSG_MAP_LIMIT ) {
			$map = array_slice( $map, -self::BOT_MSG_MAP_LIMIT, null, true );
		}
		update_option( self::BOT_MSG_MAP_OPTION, $map, false );
	}

	public function resolve_order_from_reply( $platform, $reply_msg_id, $replied_text = '' ) {
		$platform     = sanitize_key( (string) $platform );
		$platform     = 'tg' === $platform ? 'telegram' : $platform;
		$reply_msg_id = absint( $reply_msg_id );
		$valid        = static function ( $o ) {
			return ( $o instanceof WC_Order ) && ! ( $o instanceof WC_Order_Refund ) && 'trash' !== $o->get_status();
		};

		if ( $reply_msg_id > 0 ) {
			$map_key = $platform . '_' . $reply_msg_id;
			$map     = get_option( self::BOT_MSG_MAP_OPTION, array() );
			$oid     = absint( is_array( $map ) && isset( $map[ $map_key ] ) ? $map[ $map_key ] : get_option( 'rasadkhaneh_msg_' . $map_key, 0 ) );
			if ( $oid && $valid( $o = wc_get_order( $oid ) ) ) {
				return $o;
			}
			$found = wc_get_orders(
				array(
					'type'       => 'shop_order',
					'limit'      => 1,
					'meta_key'   => '_rasadkhaneh_bot_msg_' . $platform, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value' => $reply_msg_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
			if ( ! empty( $found ) && $valid( $found[0] ) ) {
				return $found[0];
			}
		}

		$text = Rasadkhaneh_Tracking::normalize_digits( (string) $replied_text );
		if ( preg_match( '/سفارش\s+(?:جدید\s+)?با\s+کد\s+([^\s\n]+)/u', $text, $m ) || preg_match( '/#(\d+)/', $text, $m ) ) {
			$num = trim( $m[1], "#:،. \t" );
			// The number in the message is the displayed order number, which is not always the post ID
			// (sequential-numbering plugins). Accept a match only when the displayed number is the same.
			$shown_is = static function ( $o, $n ) {
				return $o instanceof WC_Order && (string) $o->get_order_number() === (string) $n;
			};
			if ( ctype_digit( $num ) ) {
				$by_id = wc_get_order( absint( $num ) );
				if ( $valid( $by_id ) && $shown_is( $by_id, $num ) ) {
					return $by_id;
				}
			}
			$hits = wc_get_orders(
				array(
					'type'  => 'shop_order',
					'limit' => 10,
					's'     => $num,
				)
			);
			foreach ( (array) $hits as $hit ) {
				if ( $valid( $hit ) && $shown_is( $hit, $num ) ) {
					return $hit;
				}
			}
		}
		return false;
	}

	private function handle_reply_tracking( array $data ) {
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( empty( $settings['tg_reply_tracking_enabled'] ) ) {
			return array( 'replyText' => '⛔️ ثبت کد رهگیری با ریپلای غیرفعال است.' );
		}

		$platform = sanitize_key( (string) ( $data['platform'] ?? 'telegram' ) );
		$platform = 'tg' === $platform ? 'telegram' : $platform;
		$actor    = sanitize_text_field( (string) ( $data['actor'] ?? ( $data['platform_label'] ?? 'تلگرام' ) ) );
		$order    = $this->resolve_order_from_reply(
			$platform,
			absint( $data['reply_to_message_id'] ?? ( $data['reply_message_id'] ?? 0 ) ),
			(string) ( $data['replied_text'] ?? '' )
		);
		if ( ! $order ) {
			return array( 'replyText' => '❌ سفارش مرتبط با این پیام پیدا نشد.' );
		}

		$code = '';
		foreach ( array( $data['tracking_code'] ?? '', $data['raw_text'] ?? '' ) as $src ) {
			$norm = Rasadkhaneh_Tracking::normalize_digits( (string) $src );
			if (
				preg_match( '/\b((?:TPX|CHP|TIPAX|CHAPAR)[A-Z0-9-]{6,26}|\d{15,30})\b/i', $norm, $m )
				|| preg_match( '/\b(\d{15,30})\b/', preg_replace( '/(?<=\d)[\s-]+(?=\d)/', '', $norm ), $m )
			) {
				$code = strtoupper( $m[1] );
				break;
			}
		}
		if ( '' === $code && ! empty( $data['photo_url'] ) ) {
			$decoded = (string) apply_filters( 'rasadkhaneh_decode_barcode_image', '', esc_url_raw( (string) $data['photo_url'] ), $order );
			$decoded = preg_replace( '/\D+/', '', Rasadkhaneh_Tracking::normalize_digits( $decoded ) );
			if ( strlen( $decoded ) >= 15 && strlen( $decoded ) <= 30 ) {
				$code = $decoded;
			} else {
				return array( 'replyText' => '📷 تصویر دریافت شد، اما کد رهگیری قابل خواندن نبود. لطفاً کد عددی ۲۴ رقمی را همراه عکس یا متن ریپلای کنید.' );
			}
		}
		if ( '' === $code ) {
			return array( 'replyText' => '⚠️ کد رهگیری معتبر (۱۵ تا ۳۰ رقم) در پیام یافت نشد.' );
		}

		$complete = ! empty( $settings['tg_reply_complete_order'] );
		$order_id = $order->get_id();
		if ( $complete ) {
			// Prevent our status_changed hook from sending a duplicate alert.
			$this->runtime_sent[ 'ord_' . $order_id . '_completed' ] = true;
			$order->update_meta_data( '_rasadkhaneh_tg_last_status', 'completed' );
		}
		Rasadkhaneh_API::save_order_tracking_and_notify( $order, $code, '', true, $complete, $actor );

		$order      = wc_get_order( $order_id );
		$norm       = $this->normalize_status( $order->get_status() );
		// The tracking code comes from a group reply and goes into HTML, so it must be escaped.
		$order_code = $this->tg_esc( $order->get_order_number() );
		$code_html  = '<code>' . $this->tg_esc( $code ) . '</code>';
		$reply      = $complete
			? "✅ کد رهگیری {$code_html} برای سفارش #{$order_code} ثبت شد، وضعیت تکمیل گردید و اطلاع‌رسانی به مشتری انجام شد."
			: "✅ کد رهگیری {$code_html} برای سفارش #{$order_code} ثبت شد و اطلاع‌رسانی به مشتری انجام شد.";

		return array(
			'orderId'         => $order_id,
			'replyText'       => $reply,
			'updatedOrderText' => $this->build_order_telegram_html( $order, $norm, $settings )
				. "\n\n📦 <i>کد رهگیری: <code>" . $this->tg_esc( $code ) . '</code> — ثبت توسط ' . $this->tg_esc( $actor ) . '</i>',
			'buttons'         => ! empty( $settings['tg_inline_buttons'] ) ? $this->build_order_inline_buttons( $order, $norm ) : array(),
		);
	}

	/* ==================== Customer SMS ==================== */

	public function send_customer_sms( $order, $event, $vars = array() ) {
		if ( ! ( $order instanceof WC_Order ) ) {
			return false;
		}
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$phone    = preg_replace( '/\D+/', '', Rasadkhaneh_Tracking::normalize_digits( (string) $order->get_billing_phone() ) );
		$vars     = array_merge(
			array(
				'name'          => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
				'order_id'      => (string) $order->get_order_number(),
				'tracking_code' => (string) ( $vars['code'] ?? '' ),
				'carrier'       => '',
				'tracking_url'  => '',
				'total'         => $this->format_money_en( $order->get_total() ),
			),
			(array) $vars
		);

		do_action( 'rasadkhaneh_send_customer_sms', $phone, $event, $vars, $order );

		if ( '' === $phone || 'none' === ( $settings['sms_driver'] ?? 'none' ) ) {
			return false;
		}

		$tokens = array();
		foreach ( array( 'name', 'order_id', 'tracking_code', 'carrier', 'tracking_url', 'total' ) as $k ) {
			$tokens[ $k ] = (string) $vars[ $k ];
		}
		if ( 'receipt_ok' === $event ) {
			$text = sprintf( __( '%1$s عزیز، فیش کارت‌به‌کارت سفارش %2$s تایید شد.', 'rasadkhaneh' ), $tokens['name'], $tokens['order_id'] );
		} elseif ( 'receipt_reject' === $event ) {
			$text = sprintf( __( '%1$s عزیز، فیش سفارش %2$s تایید نشد؛ لطفاً تصویر فیش معتبر ارسال کنید.', 'rasadkhaneh' ), $tokens['name'], $tokens['order_id'] );
		} else {
			$text = sprintf(
				'%1$s عزیز، سفارش %2$s ارسال شد. کد رهگیری: %3$s (%4$s) %5$s',
				$tokens['name'],
				$tokens['order_id'],
				$tokens['tracking_code'],
				$tokens['carrier'],
				$tokens['tracking_url']
			);
		}
		$sms_tpl_map = array(
			'tracking'       => 'sms_tracking',
			'receipt_ok'     => 'sms_receipt_ok',
			'receipt_reject' => 'sms_receipt_reject',
		);
		$sms_tpl_id = $sms_tpl_map[ $event ] ?? '';
		if ( '' !== $sms_tpl_id && class_exists( 'Rasadkhaneh_Messages' ) && Rasadkhaneh_Messages::is_customized( $sms_tpl_id ) ) {
			$text = Rasadkhaneh_Messages::render(
				$sms_tpl_id,
				array(
					'customer_name' => $tokens['name'],
					'order_number'  => $tokens['order_id'],
					'tracking_code' => $tokens['tracking_code'],
					'carrier'       => $tokens['carrier'],
					'tracking_url'  => $tokens['tracking_url'],
					'total'         => $tokens['total'],
					'reject_reason' => (string) $order->get_meta( '_rasadkhaneh_receipt_reject_reason', true ),
					'store_name'    => get_bloginfo( 'name' ) ?: __( 'فروشگاه', 'rasadkhaneh' ),
				),
				'plain'
			);
		}
		$text = (string) apply_filters( 'rasadkhaneh_customer_sms_text', $text, $event, $tokens, $order );

		// Send in the background so the request is not held up, then record the real outcome on the order.
		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			return $this->run_customer_sms( $order->get_id(), $phone, $event, $text, $tokens );
		}
		wp_schedule_single_event( time(), self::CUSTOMER_SMS_HOOK, array( $order->get_id(), $phone, $event, $text, $tokens ) );
		spawn_cron();
		return true;
	}

	/**
	 * Performs the SMS request and, on failure, leaves an order note so the store owner can see it.
	 */
	public function run_customer_sms( $order_id, $phone, $event, $text, $tokens ) {
		$order    = wc_get_order( absint( $order_id ) );
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$result   = $this->dispatch_sms( (string) $phone, (string) $event, (string) $text, (array) $tokens, $settings, true, absint( $order_id ), false );
		if ( is_wp_error( $result ) ) {
			if ( $order instanceof WC_Order ) {
				$order->add_order_note(
					sprintf(
						/* translators: 1: SMS event name, 2: error message */
						__( 'ارسال پیامک «%1$s» به مشتری انجام نشد: %2$s', 'rasadkhaneh' ),
						$event,
						$result->get_error_message()
					)
				);
			}
			return false;
		}
		return true;
	}

	public function send_test_sms( $phone ) {
		return $this->dispatch_sms(
			$phone,
			'test',
			__( 'این پیامک آزمایشی از رصدخانه ارسال شده است.', 'rasadkhaneh' ),
			array(),
			Rasadkhaneh_Admin::instance()->get_saved_settings(),
			true
		);
	}

	public function send_custom_test_sms( $phone, $text ) {
		return $this->dispatch_sms(
			$phone,
			'test',
			(string) $text,
			array(),
			Rasadkhaneh_Admin::instance()->get_saved_settings(),
			true
		);
	}

	public function send_custom_test_messenger( $html, $plain ) {
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		return $this->dispatch_to_channels(
			array(
				'type'       => 'test',
				'html'       => (string) $html,
				'plain_text' => (string) $plain,
			),
			$settings,
			true
		);
	}

	public function resend_sms_log( $log_id ) {
		if ( ! class_exists( 'Rasadkhaneh_Sms_Log' ) ) {
			return new WP_Error( 'sms_log_missing', __( 'ماژول لاگ پیامک در دسترس نیست.', 'rasadkhaneh' ), 500 );
		}
		$row = Rasadkhaneh_Sms_Log::instance()->get( $log_id );
		if ( ! $row ) {
			return new WP_Error( 'sms_log_not_found', __( 'رکورد پیامک یافت نشد.', 'rasadkhaneh' ), 404 );
		}
		$settings   = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$driver     = $settings['sms_driver'] ?? 'none';
		$was_failed = ( 'failed' === ( $row['status'] ?? '' ) );
		$res        = $this->dispatch_sms(
			(string) $row['phone'],
			(string) $row['event'],
			(string) $row['message'],
			(array) ( $row['tokens'] ?? array() ),
			$settings,
			true,
			(int) ( $row['order_id'] ?? 0 ),
			$was_failed
		);
		if ( $was_failed ) {
			Rasadkhaneh_Sms_Log::instance()->update_after_resend(
				$log_id,
				! is_wp_error( $res ),
				$driver,
				is_wp_error( $res ) ? $res->get_error_message() : ''
			);
		}
		return $res;
	}

	private function log_sms_attempt( $order_id, $phone, $event, $driver, $pattern, $text, array $tokens, $result, $skip_log ) {
		if ( $skip_log || ! class_exists( 'Rasadkhaneh_Sms_Log' ) ) {
			return;
		}
		$ok = ! is_wp_error( $result );
		Rasadkhaneh_Sms_Log::instance()->log(
			array(
				'order_id'      => absint( $order_id ),
				'phone'         => (string) $phone,
				'event'         => (string) $event,
				'driver'        => (string) $driver,
				'pattern'       => (string) $pattern,
				'message'       => (string) $text,
				'tokens'        => $tokens,
				'status'        => $ok ? 'sent' : 'failed',
				'error_message' => $ok ? '' : $result->get_error_message(),
			)
		);
	}

	private function dispatch_sms( $phone, $event, $text, array $tokens, array $settings, $blocking, $order_id = 0, $skip_log = false ) {
		$driver  = $settings['sms_driver'] ?? 'none';
		$api_key = $settings['sms_api_key'] ?? '';
		$sender  = $settings['sms_sender'] ?? '';
		$pattern = in_array( $event, array( 'tracking', 'receipt_ok', 'receipt_reject' ), true ) ? ( $settings[ 'sms_pattern_' . $event ] ?? '' ) : '';
		$args    = array( 'timeout' => 8, 'redirection' => 0, 'blocking' => $blocking );
		$failed  = new WP_Error( 'sms_failed', __( 'سرویس پیامک درخواست ارسال را نپذیرفت.', 'rasadkhaneh' ), 502 );
		$missing = new WP_Error( 'sms_config', __( 'تنظیمات ذخیره‌شده سرویس پیامک را بررسی کنید.', 'rasadkhaneh' ), 400 );

		if ( 'none' === $driver ) {
			$err = new WP_Error( 'sms_disabled', __( 'سرویس پیامک در تنظیمات غیرفعال است.', 'rasadkhaneh' ), 400 );
			$this->log_sms_attempt( $order_id, $phone, $event, $driver, $pattern, $text, $tokens, $err, $skip_log );
			return $err;
		}

		if ( '' === $api_key && in_array( $driver, array( 'ippanel', 'kavenegar' ), true ) ) {
			$this->log_sms_attempt( $order_id, $phone, $event, $driver, $pattern, $text, $tokens, $missing, $skip_log );
			return $missing;
		}
		switch ( $driver ) {
			case 'pwoosms':
				$plugin = function_exists( 'PWooSMS' ) ? PWooSMS() : null;
				if ( is_callable( array( $plugin, 'SendSMS' ) ) ) {
					$result = $plugin->SendSMS( array( 'mobile' => $phone, 'message' => $text ) );
				} elseif ( function_exists( 'woosms_send_sms' ) ) {
					$result = woosms_send_sms( $phone, $text );
				} else {
					$this->log_sms_attempt( $order_id, $phone, $event, $driver, $pattern, $text, $tokens, $missing, $skip_log );
					return $missing;
				}
				$out = $result && ! is_wp_error( $result ) ? true : ( is_wp_error( $result ) ? $result : $failed );
				$this->log_sms_attempt( $order_id, $phone, $event, $driver, $pattern, $text, $tokens, $out, $skip_log );
				return $out;

			case 'ippanel':
				$args['headers'] = array( 'Content-Type' => 'application/json', 'apikey' => $api_key );
				if ( '' !== $pattern ) {
					$url          = 'https://api2.ippanel.com/api/v1/sms/pattern/normal/send';
					$args['body'] = wp_json_encode( array( 'code' => $pattern, 'sender' => $sender, 'recipient' => $phone, 'variable' => $tokens ) );
				} else {
					$url          = 'https://api2.ippanel.com/api/v1/sms/send/webservice/single';
					$args['body'] = wp_json_encode( array( 'sender' => $sender, 'recipient' => array( $phone ), 'message' => $text ) );
				}
				break;

			case 'kavenegar':
				if ( '' !== $pattern ) {
					$url          = 'https://api.kavenegar.com/v1/' . rawurlencode( $api_key ) . '/verify/lookup.json';
					$args['body'] = array(
						'receptor' => $phone,
						'template' => $pattern,
						'token'    => 'tracking' === $event ? $tokens['tracking_code'] : $tokens['order_id'],
						'token10'  => $tokens['name'],
					);
					if ( 'tracking' === $event ) {
						$args['body']['token2'] = $tokens['order_id'];
					}
				} else {
					$url          = 'https://api.kavenegar.com/v1/' . rawurlencode( $api_key ) . '/sms/send.json';
					$args['body'] = array( 'receptor' => $phone, 'sender' => $sender, 'message' => $text );
				}
				break;

			case 'melipayamak':
				$user = (string) ( $settings['sms_username'] ?? '' );
				$pass = (string) ( $settings['sms_password'] ?? '' );
				if ( '' === $user || '' === $pass ) {
					$this->log_sms_attempt( $order_id, $phone, $event, $driver, $pattern, $text, $tokens, $missing, $skip_log );
					return $missing;
				}
				if ( '' !== $pattern ) {
					$values = array( $tokens['name'], $tokens['order_id'] );
					if ( 'tracking' === $event ) {
						$values[] = $tokens['tracking_code'];
					}
					$url          = 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber';
					$args['body'] = array(
						'username' => $user,
						'password' => $pass,
						'to'       => $phone,
						'bodyId'   => $pattern,
						'text'     => implode( ';', $values ),
					);
				} else {
					$url          = 'https://rest.payamak-panel.com/api/SendSMS/SendSMS';
					$args['body'] = array( 'username' => $user, 'password' => $pass, 'to' => $phone, 'from' => $sender, 'text' => $text );
				}
				break;

			case 'webhook':
				$url = (string) ( $settings['sms_webhook_url'] ?? '' );
				if ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) ) {
					$this->log_sms_attempt( $order_id, $phone, $event, $driver, $pattern, $text, $tokens, $missing, $skip_log );
					return $missing;
				}
				$args['headers'] = array( 'Content-Type' => 'application/json' );
				if ( '' !== $api_key ) {
					$args['headers']['Authorization'] = 'Bearer ' . $api_key;
				}
				$args['body'] = wp_json_encode( array( 'phone' => $phone, 'event' => $event, 'message' => $text, 'pattern' => $pattern, 'sender' => $sender, 'tokens' => $tokens ) );
				break;

			default:
				$this->log_sms_attempt( $order_id, $phone, $event, $driver, $pattern, $text, $tokens, $missing, $skip_log );
				return $missing;
		}

		$response = 'webhook' === $driver ? wp_safe_remote_post( $url, $args ) : wp_remote_post( $url, $args );
		if ( is_wp_error( $response ) ) {
			$err = new WP_Error( 'sms_http_error', $response->get_error_message() ?: $failed->get_error_message(), 502 );
			$this->log_sms_attempt( $order_id, $phone, $event, $driver, $pattern, $text, $tokens, $err, $skip_log );
			return $err;
		}
		if ( ! $blocking ) {
			return true;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$body = json_decode( $raw, true );
		if ( $code < 200 || $code >= 300 || false === ( $body['ok'] ?? null ) || false === ( $body['success'] ?? null )
			|| ( 'kavenegar' === $driver && isset( $body['return']['status'] ) && 200 !== (int) $body['return']['status'] )
			|| ( 'melipayamak' === $driver && isset( $body['RetStatus'] ) && 1 !== (int) $body['RetStatus'] ) ) {
			$provider_msg = '';
			if ( is_array( $body ) ) {
				$provider_msg = (string) ( $body['return']['message'] ?? $body['error_message'] ?? $body['message'] ?? $body['StrRetStatus'] ?? '' );
			}
			$err_txt = '' !== trim( $provider_msg )
				? sprintf( '%s (HTTP %d)', sanitize_text_field( $provider_msg ), $code )
				: sprintf( '%s (HTTP %d)', $failed->get_error_message(), $code );
			$err = new WP_Error( 'sms_failed', $err_txt, $code >= 400 ? $code : 502 );
			$this->log_sms_attempt( $order_id, $phone, $event, $driver, $pattern, $text, $tokens, $err, $skip_log );
			return $err;
		}
		$this->log_sms_attempt( $order_id, $phone, $event, $driver, $pattern, $text, $tokens, true, $skip_log );
		return true;
	}
}
