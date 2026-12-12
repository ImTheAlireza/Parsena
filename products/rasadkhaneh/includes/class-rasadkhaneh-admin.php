<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rasadkhaneh_Admin {

	public const SMS_SECRETS = array( 'sms_api_key', 'sms_password', 'sms_webhook_url' );

	private static $instance = null;
	private $page_hook       = '';
	private static $settings_memo     = null;
	private static $settings_memo_key = '';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 9 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'current_screen', array( $this, 'maybe_redirect_default_orders' ) );
		add_action( 'admin_head', array( $this, 'hide_default_orders_menu_css' ) );
		add_action( 'admin_notices', array( $this, 'render_return_to_rasadkhaneh_banner' ) );
		add_filter( 'admin_body_class', array( $this, 'admin_body_class' ) );
	}

	public function register_menu() {
		// NOTE: Do NOT call remove_submenu_page( 'woocommerce', 'wc-orders' ) or 'edit.php?post_type=shop_order'
		// because WordPress unregisters the page capability hook from $_registered_pages, causing
		// "Sorry, you are not allowed to access this page" when opening single orders or native WC orders.
		$menu_label = __( 'سفارش‌ها', 'rasadkhaneh' );
		if ( function_exists( 'wc_orders_count' ) ) {
			$proc_count = (int) wc_orders_count( 'processing' );
			if ( $proc_count > 0 ) {
				$menu_label .= sprintf(
					' <span class="awaiting-mod update-plugins count-%1$d"><span class="processing-count">%2$s</span></span>',
					$proc_count,
					number_format_i18n( $proc_count )
				);
			}
		}

		$this->page_hook = add_menu_page(
			__( 'سفارش‌ها — رصدخانه', 'rasadkhaneh' ),
			$menu_label,
			class_exists( 'Rasadkhaneh_Roles' ) ? Rasadkhaneh_Roles::menu_capability() : 'manage_woocommerce',
			'rasadkhaneh-orders',
			array( $this, 'render_page' ),
			'dashicons-cart',
			'55.4'
		);
		return $this->page_hook;
	}

	public function render_page() {
		if ( ! ( class_exists( 'Rasadkhaneh_Roles' ) ? Rasadkhaneh_Roles::can_access_panel() : current_user_can( 'manage_woocommerce' ) ) ) {
			wp_die( esc_html__( 'شما دسترسی لازم را ندارید.', 'rasadkhaneh' ) );
		}
		include RASADKHANEH_PATH . 'templates/admin-page.php';
	}

	private function get_currency_label() {
		if ( function_exists( 'get_woocommerce_currency_symbol' ) ) {
			$sym = wp_strip_all_tags( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) );
			$sym = trim( $sym );
			if ( '' !== $sym ) {
				return $sym;
			}
		}
		return __( 'تومان', 'rasadkhaneh' );
	}

	public function get_default_quick_notes() {
		return array(
			__( 'بسته شما بسته‌بندی و تحویل واحد ارسال شد.', 'rasadkhaneh' ),
			__( 'تماس تلفنی برقرار شد؛ مشتری پاسخگو نبود.', 'rasadkhaneh' ),
			__( 'آدرس و کد پستی با مشتری هماهنگ و تأیید شد.', 'rasadkhaneh' ),
			__( 'ارسال سفارش به درخواست مشتری به فردا موکول شد.', 'rasadkhaneh' ),
			__( 'مبلغ سفارش تأیید و وارد مرحله آماده‌سازی شد.', 'rasadkhaneh' ),
		);
	}

	/**
	 * Sanitized settings for the current request.
	 *
	 * The result is memoized per request. The memo key is a hash of the raw
	 * stored option, so any write to 'rasadkhaneh_settings' (from this plugin
	 * or elsewhere) invalidates it without extra hooks. Callers receive a copy
	 * of the array, so modifying it does not affect the memo.
	 *
	 * @return array
	 */
	public function get_saved_settings() {
		$raw = get_option( 'rasadkhaneh_settings', array() );
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}
		$memo_key = md5( serialize( $raw ) );
		if ( null === self::$settings_memo || self::$settings_memo_key !== $memo_key ) {
			self::$settings_memo     = $this->build_saved_settings( $raw );
			self::$settings_memo_key = $memo_key;
		}
		return self::$settings_memo;
	}

	private function build_saved_settings( $opts ) {
		$defaults = array(
			'per_page'               => 8,
			'order_click_mode'       => 'drawer',
			'auto_refresh'           => 0,
			'sound_alert'            => 1,
			'compact'                => 0,
			'replace_wc_menu'        => 1,
			'sender_phone'           => '',
			'sender_address'         => '',
			'tracking_page_id'       => 0,
			'tracking_in_myaccount'  => 1,
			'tracking_allow_invoice' => 1,
			'tracking_show_items'    => 1,
			'tracking_show_notes'    => 1,
			'tracking_accent'        => '',
			'tracking_radius'        => '16',
			'tracking_title'         => '',
			'tracking_subtitle'      => '',
			'tracking_btn_text'      => '',
			'quick_notes'            => $this->get_default_quick_notes(),
			// SMS drivers
			'sms_driver'             => 'none',
			'sms_api_key'            => '',
			'sms_username'           => '',
			'sms_password'           => '',
			'sms_sender'             => '',
			'sms_pattern_tracking'   => '',
			'sms_pattern_receipt_ok' => '',
			'sms_pattern_receipt_reject' => '',
			'sms_webhook_url'        => '',
		);
		if ( class_exists( 'Rasadkhaneh_Telegram' ) ) {
			$defaults = array_merge( $defaults, Rasadkhaneh_Telegram::get_default_settings() );
		}
		$opts = wp_parse_args( $opts, $defaults );
		$opts['per_page']               = in_array( (int) $opts['per_page'], array( 8, 12, 20, 50 ), true ) ? (int) $opts['per_page'] : 8;
		$opts['order_click_mode']       = in_array( (string) $opts['order_click_mode'], array( 'drawer', 'page' ), true ) ? (string) $opts['order_click_mode'] : 'drawer';
		$opts['auto_refresh']           = ! empty( $opts['auto_refresh'] ) ? 1 : 0;
		$opts['sound_alert']            = isset( $opts['sound_alert'] ) ? ( ! empty( $opts['sound_alert'] ) ? 1 : 0 ) : 1;
		$opts['compact']                = ! empty( $opts['compact'] ) ? 1 : 0;
		$opts['replace_wc_menu']        = isset( $opts['replace_wc_menu'] ) ? ( ! empty( $opts['replace_wc_menu'] ) ? 1 : 0 ) : 1;
		$opts['sender_phone']           = sanitize_text_field( (string) $opts['sender_phone'] );
		$opts['sender_address']         = sanitize_textarea_field( (string) $opts['sender_address'] );
		$opts['tracking_page_id']       = absint( $opts['tracking_page_id'] );
		$opts['tracking_in_myaccount']  = isset( $opts['tracking_in_myaccount'] ) ? ( ! empty( $opts['tracking_in_myaccount'] ) ? 1 : 0 ) : 1;
		$opts['tracking_allow_invoice'] = isset( $opts['tracking_allow_invoice'] ) ? ( ! empty( $opts['tracking_allow_invoice'] ) ? 1 : 0 ) : 1;
		$opts['tracking_show_items']    = isset( $opts['tracking_show_items'] ) ? ( ! empty( $opts['tracking_show_items'] ) ? 1 : 0 ) : 1;
		$opts['tracking_show_notes']    = isset( $opts['tracking_show_notes'] ) ? ( ! empty( $opts['tracking_show_notes'] ) ? 1 : 0 ) : 1;
		$raw_hex                        = trim( (string) $opts['tracking_accent'] );
		$opts['tracking_accent']        = preg_match( '/^#[0-9a-fA-F]{6}$/', $raw_hex ) ? strtolower( $raw_hex ) : '';
		$opts['tracking_radius']        = in_array( (string) $opts['tracking_radius'], array( '6', '12', '16', '22' ), true ) ? (string) $opts['tracking_radius'] : '16';
		$opts['tracking_title']         = sanitize_text_field( (string) $opts['tracking_title'] );
		$opts['tracking_subtitle']      = sanitize_textarea_field( (string) $opts['tracking_subtitle'] );
		$opts['tracking_btn_text']      = sanitize_text_field( (string) $opts['tracking_btn_text'] );

		$raw_qn      = $opts['quick_notes'];
		$qn_lines    = is_array( $raw_qn ) ? $raw_qn : preg_split( '/\r\n|\r|\n/', (string) $raw_qn );
		$clean_notes = array();
		if ( is_array( $qn_lines ) ) {
			foreach ( $qn_lines as $ql ) {
				$clean_line = trim( sanitize_text_field( (string) $ql ) );
				if ( '' !== $clean_line && count( $clean_notes ) < 25 ) {
					$clean_notes[] = $clean_line;
				}
			}
		}
		$opts['quick_notes'] = $clean_notes;

		// Messenger Hub Settings Sanitization (Telegram, Bale, Eitaa, Rubika)
		$opts['tg_enabled']             = ! empty( $opts['tg_enabled'] ) ? 1 : 0;
		$opts['tg_group_token']         = sanitize_text_field( (string) ( $opts['tg_group_token'] ?? '' ) );
		$opts['tg_hub_url']             = function_exists( 'esc_url_raw' ) ? esc_url_raw( trim( (string) ( $opts['tg_hub_url'] ?? '' ) ) ) : sanitize_text_field( (string) ( $opts['tg_hub_url'] ?? '' ) );
		$opts['tg_group_title']         = sanitize_text_field( (string) ( $opts['tg_group_title'] ?? '' ) );
		$opts['tg_connected_at']        = sanitize_text_field( (string) ( $opts['tg_connected_at'] ?? '' ) );
		$opts['tg_topic_orders']        = absint( $opts['tg_topic_orders'] ?? 0 ) ? (string) absint( $opts['tg_topic_orders'] ) : '';
		$opts['tg_topic_stock']         = absint( $opts['tg_topic_stock'] ?? 0 ) ? (string) absint( $opts['tg_topic_stock'] ) : '';
		$opts['tg_topic_reports']       = absint( $opts['tg_topic_reports'] ?? 0 ) ? (string) absint( $opts['tg_topic_reports'] ) : '';
		$opts['bale_enabled']           = ! empty( $opts['bale_enabled'] ) ? 1 : 0;
		$opts['bale_group_token']       = sanitize_text_field( (string) ( $opts['bale_group_token'] ?? '' ) );
		$opts['bale_group_title']       = sanitize_text_field( (string) ( $opts['bale_group_title'] ?? '' ) );
		$opts['bale_connected_at']      = sanitize_text_field( (string) ( $opts['bale_connected_at'] ?? '' ) );
		$opts['eitaa_enabled']          = ! empty( $opts['eitaa_enabled'] ) ? 1 : 0;
		$opts['eitaa_token']            = sanitize_text_field( (string) ( $opts['eitaa_token'] ?? '' ) );
		$opts['eitaa_chat_id']          = ltrim( sanitize_text_field( (string) ( $opts['eitaa_chat_id'] ?? '' ) ), '@' );
		$opts['eitaa_connected_at']     = sanitize_text_field( (string) ( $opts['eitaa_connected_at'] ?? '' ) );
		$opts['rubika_enabled']         = ! empty( $opts['rubika_enabled'] ) ? 1 : 0;
		$opts['rubika_token']           = sanitize_text_field( (string) ( $opts['rubika_token'] ?? '' ) );
		$opts['rubika_chat_id']         = sanitize_text_field( (string) ( $opts['rubika_chat_id'] ?? '' ) );
		$opts['rubika_connected_at']    = sanitize_text_field( (string) ( $opts['rubika_connected_at'] ?? '' ) );
		$opts['tg_notify_orders']       = isset( $opts['tg_notify_orders'] ) ? ( ! empty( $opts['tg_notify_orders'] ) ? 1 : 0 ) : 1;
		$raw_tg_st                      = isset( $opts['tg_order_statuses'] ) && is_array( $opts['tg_order_statuses'] ) ? $opts['tg_order_statuses'] : array( 'processing', 'onhold' );
		$opts['tg_order_statuses']      = array_values( array_unique( array_filter( array_map( 'sanitize_key', $raw_tg_st ) ) ) );
		$opts['tg_order_show_items']    = isset( $opts['tg_order_show_items'] ) ? ( ! empty( $opts['tg_order_show_items'] ) ? 1 : 0 ) : 1;
		$opts['tg_order_show_address']  = isset( $opts['tg_order_show_address'] ) ? ( ! empty( $opts['tg_order_show_address'] ) ? 1 : 0 ) : 1;
		$opts['tg_inline_buttons']      = isset( $opts['tg_inline_buttons'] ) ? ( ! empty( $opts['tg_inline_buttons'] ) ? 1 : 0 ) : 1;
		$opts['tg_stock_alerts']        = isset( $opts['tg_stock_alerts'] ) ? ( ! empty( $opts['tg_stock_alerts'] ) ? 1 : 0 ) : 1;
		$opts['tg_alert_low_stock']     = isset( $opts['tg_alert_low_stock'] ) ? ( ! empty( $opts['tg_alert_low_stock'] ) ? 1 : 0 ) : 1;
		$opts['tg_alert_out_of_stock']  = isset( $opts['tg_alert_out_of_stock'] ) ? ( ! empty( $opts['tg_alert_out_of_stock'] ) ? 1 : 0 ) : 1;
		$opts['tg_low_stock_threshold'] = max( 1, min( 999, absint( $opts['tg_low_stock_threshold'] ?? 5 ) ) );
		$opts['tg_rep_daily']           = ! empty( $opts['tg_rep_daily'] ) ? 1 : 0;
		$opts['tg_rep_weekly']          = ! empty( $opts['tg_rep_weekly'] ) ? 1 : 0;
		$opts['tg_rep_monthly']         = ! empty( $opts['tg_rep_monthly'] ) ? 1 : 0;
		$rep_hr                         = isset( $opts['tg_rep_hour'] ) ? (int) $opts['tg_rep_hour'] : 22;
		$opts['tg_rep_hour']            = ( $rep_hr >= 0 && $rep_hr <= 23 ) ? $rep_hr : 22;
		$opts['tg_reply_tracking_enabled'] = isset( $opts['tg_reply_tracking_enabled'] ) ? ( ! empty( $opts['tg_reply_tracking_enabled'] ) ? 1 : 0 ) : 1;
		$opts['tg_reply_complete_order']   = isset( $opts['tg_reply_complete_order'] ) ? ( ! empty( $opts['tg_reply_complete_order'] ) ? 1 : 0 ) : 1;
		$opts['tg_receipt_enabled']        = ! empty( $opts['tg_receipt_enabled'] ?? 1 ) ? 1 : 0;
		$opts['tg_receipt_uploader']       = ! empty( $opts['tg_receipt_uploader'] ) ? 1 : 0;
		$opts['tg_receipt_approve_status'] = Rasadkhaneh_Telegram::receipt_approve_status( $opts['tg_receipt_approve_status'] ?? '' );

		return array_replace( $opts, self::sanitize_sms_settings( $opts ) );
	}

	public static function sanitize_sms_settings( array $settings ) {
		$driver = sanitize_key( $settings['sms_driver'] ?? '' );
		$sms    = array( 'sms_driver' => in_array( $driver, array( 'none', 'pwoosms', 'ippanel', 'kavenegar', 'melipayamak', 'webhook' ), true ) ? $driver : 'none' );
		foreach ( array( 'sms_api_key', 'sms_username', 'sms_password', 'sms_sender', 'sms_pattern_tracking', 'sms_pattern_receipt_ok', 'sms_pattern_receipt_reject' ) as $key ) {
			$sms[ $key ] = sanitize_text_field( $settings[ $key ] ?? '' );
		}
		$raw_url = $settings['sms_webhook_url'] ?? '';
		$url     = is_string( $raw_url ) ? esc_url_raw( trim( $raw_url ), array( 'https' ) ) : '';
		$parts   = wp_parse_url( $url );
		$sms['sms_webhook_url'] = 'https' === ( $parts['scheme'] ?? '' ) && ! empty( $parts['host'] ) && ! isset( $parts['user'] ) ? $url : '';
		return $sms;
	}

	public static function settings_for_browser( array $settings ) {
		return array_diff_key( $settings, array_flip( self::SMS_SECRETS ) );
	}

	public function get_store_info( $settings = null ) {
		if ( null === $settings ) {
			$settings = $this->get_saved_settings();
		}
		$raw_country = get_option( 'woocommerce_default_country', 'IR:THR' );
		$parts       = explode( ':', (string) $raw_country );
		$country     = $parts[0] ?? 'IR';
		$state_code  = $parts[1] ?? '';
		$state_label = $state_code;
		if ( $state_code && function_exists( 'WC' ) && WC()->countries ) {
			$states = WC()->countries->get_states( $country );
			if ( is_array( $states ) && isset( $states[ $state_code ] ) ) {
				$state_label = wp_strip_all_tags( $states[ $state_code ] );
			}
		}
		$city      = (string) get_option( 'woocommerce_store_city', '' );
		$addr1     = (string) get_option( 'woocommerce_store_address', '' );
		$addr2     = (string) get_option( 'woocommerce_store_address_2', '' );
		$auto_addr = implode( '، ', array_filter( array( $state_label, $city, $addr1, $addr2 ) ) );

		return array(
			'name'     => get_bloginfo( 'name' ) ?: __( 'فروشگاه', 'rasadkhaneh' ),
			'address'  => '' !== $settings['sender_address'] ? $settings['sender_address'] : $auto_addr,
			'postcode' => (string) get_option( 'woocommerce_store_postcode', '' ),
			'phone'    => $settings['sender_phone'],
		);
	}

	/**
	 * Build a cache-busting version string for a plugin asset.
	 *
	 * filemtime() triggers a stat() syscall on every page load. The result is
	 * cached in a per-request static and, for anonymous-capable front-end use,
	 * additionally in a short-lived transient so repeated admin hits stay cheap.
	 *
	 * @param string $relative Path relative to the plugin root.
	 * @return string
	 */
	public static function asset_version( $relative ) {
		static $memo = array();
		if ( isset( $memo[ $relative ] ) ) {
			return $memo[ $relative ];
		}

		$cache_key = 'rasadkhaneh_asset_v_' . md5( RASADKHANEH_VERSION . ':' . $relative );
		$cached    = get_transient( $cache_key );
		if ( false !== $cached && '' !== $cached ) {
			$memo[ $relative ] = (string) $cached;
			return $memo[ $relative ];
		}

		$path = RASADKHANEH_PATH . $relative;
		$ver  = RASADKHANEH_VERSION . '.' . ( file_exists( $path ) ? (int) filemtime( $path ) : 0 );
		set_transient( $cache_key, $ver, HOUR_IN_SECONDS );

		$memo[ $relative ] = $ver;
		return $ver;
	}

	public function enqueue_assets( $hook ) {
		if ( $hook !== $this->page_hook ) {
			return;
		}

		// Prevent WordPress core Twemoji script from rewriting Unicode emojis into external s.w.org <img> tags (which break offline/in Iran)
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );

		wp_enqueue_media();

		wp_enqueue_style(
			'rasadkhaneh-admin',
			RASADKHANEH_URL . 'assets/css/admin.css',
			array(),
			self::asset_version( 'assets/css/admin.css' )
		);

		wp_enqueue_style(
			'rasadkhaneh-print-studio',
			RASADKHANEH_URL . 'assets/css/print-studio.css',
			array( 'rasadkhaneh-admin' ),
			self::asset_version( 'assets/css/print-studio.css' )
		);

		wp_enqueue_style(
			'rasadkhaneh-messages-studio',
			RASADKHANEH_URL . 'assets/css/messages-studio.css',
			array( 'rasadkhaneh-admin' ),
			self::asset_version( 'assets/css/messages-studio.css' )
		);

		wp_enqueue_style(
			'rasadkhaneh-ocr-certificate',
			RASADKHANEH_URL . 'assets/css/ocr-certificate.css',
			array( 'rasadkhaneh-admin' ),
			self::asset_version( 'assets/css/ocr-certificate.css' )
		);

		wp_enqueue_style(
			'rasadkhaneh-warehouse',
			RASADKHANEH_URL . 'assets/css/warehouse.css',
			array( 'rasadkhaneh-admin' ),
			self::asset_version( 'assets/css/warehouse.css' )
		);

		wp_enqueue_style(
			'rasadkhaneh-kanban',
			RASADKHANEH_URL . 'assets/css/kanban.css',
			array( 'rasadkhaneh-admin' ),
			self::asset_version( 'assets/css/kanban.css' )
		);

		wp_enqueue_style(
			'rasadkhaneh-reports',
			RASADKHANEH_URL . 'assets/css/reports.css',
			array( 'rasadkhaneh-admin' ),
			self::asset_version( 'assets/css/reports.css' )
		);

		if ( class_exists( 'Rasadkhaneh_Statuses' ) ) {
			$custom_st_css = Rasadkhaneh_Statuses::get_inline_css();
			if ( '' !== $custom_st_css ) {
				wp_add_inline_style( 'rasadkhaneh-admin', $custom_st_css );
			}
		}

		wp_enqueue_script(
			'rasadkhaneh-print-codes',
			RASADKHANEH_URL . 'assets/js/print-codes.js',
			array(),
			self::asset_version( 'assets/js/print-codes.js' ),
			true
		);
		wp_script_add_data( 'rasadkhaneh-print-codes', 'strategy', 'defer' );

		wp_enqueue_script(
			'rasadkhaneh-print-engine',
			RASADKHANEH_URL . 'assets/js/print-engine.js',
			array( 'rasadkhaneh-print-codes' ),
			self::asset_version( 'assets/js/print-engine.js' ),
			true
		);
		wp_script_add_data( 'rasadkhaneh-print-engine', 'strategy', 'defer' );

		wp_enqueue_script(
			'rasadkhaneh-print-studio',
			RASADKHANEH_URL . 'assets/js/print-studio.js',
			array( 'rasadkhaneh-print-engine' ),
			self::asset_version( 'assets/js/print-studio.js' ),
			true
		);
		wp_script_add_data( 'rasadkhaneh-print-studio', 'strategy', 'defer' );

		wp_enqueue_script(
			'rasadkhaneh-messages-studio',
			RASADKHANEH_URL . 'assets/js/messages-studio.js',
			array(),
			self::asset_version( 'assets/js/messages-studio.js' ),
			true
		);
		wp_script_add_data( 'rasadkhaneh-messages-studio', 'strategy', 'defer' );

		wp_enqueue_script(
			'rasadkhaneh-ocr-certificate',
			RASADKHANEH_URL . 'assets/js/ocr-certificate.js',
			array( 'rasadkhaneh-print-codes' ),
			self::asset_version( 'assets/js/ocr-certificate.js' ),
			true
		);
		wp_script_add_data( 'rasadkhaneh-ocr-certificate', 'strategy', 'defer' );

		wp_enqueue_script(
			'rasadkhaneh-warehouse',
			RASADKHANEH_URL . 'assets/js/warehouse.js',
			array( 'rasadkhaneh-print-codes' ),
			self::asset_version( 'assets/js/warehouse.js' ),
			true
		);
		wp_script_add_data( 'rasadkhaneh-warehouse', 'strategy', 'defer' );

		wp_enqueue_script(
			'rasadkhaneh-admin',
			RASADKHANEH_URL . 'assets/js/admin.js',
			array( 'rasadkhaneh-print-engine' ),
			self::asset_version( 'assets/js/admin.js' ),
			true
		);

		/*
		 * The dashboard bundle is ~230 KB unminified. Printing the theme's
		 * styles first and deferring our script lets the shell paint before the
		 * JS is parsed, which keeps the admin feeling instant on slow links.
		 * wp_script_add_data( 'strategy' ) needs WP 6.3+; the filter below is a
		 * no-op on older versions because the attribute is simply not printed.
		 */
		wp_script_add_data( 'rasadkhaneh-admin', 'strategy', 'defer' );

		wp_enqueue_script(
			'rasadkhaneh-kanban',
			RASADKHANEH_URL . 'assets/js/kanban.js',
			array( 'rasadkhaneh-admin' ),
			self::asset_version( 'assets/js/kanban.js' ),
			true
		);
		wp_script_add_data( 'rasadkhaneh-kanban', 'strategy', 'defer' );

		wp_enqueue_script(
			'rasadkhaneh-seasonal-snow',
			RASADKHANEH_URL . 'assets/js/seasonal-snow.js',
			array(),
			self::asset_version( 'assets/js/seasonal-snow.js' ),
			true
		);
		wp_script_add_data( 'rasadkhaneh-seasonal-snow', 'strategy', 'defer' );

		$current_user     = wp_get_current_user();
		$currency         = $this->get_currency_label();
		$settings         = $this->get_saved_settings();
		$is_hpos          = $this->is_hpos_enabled();
		$initial_order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$native_orders_url = add_query_arg(
			'rasadkhaneh_native',
			'1',
			$is_hpos ? admin_url( 'admin.php?page=wc-orders' ) : admin_url( 'edit.php?post_type=shop_order' )
		);

		$new_order_url = add_query_arg(
			'rasadkhaneh_native',
			'1',
			$is_hpos ? admin_url( 'admin.php?page=wc-orders&action=new' ) : admin_url( 'post-new.php?post_type=shop_order' )
		);

		wp_localize_script(
			'rasadkhaneh-admin',
			'RASADKHANEH',
			array(
				'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
				'nonce'           => wp_create_nonce( 'rasadkhaneh_admin' ),
				'adminUrl'        => admin_url(),
				'siteUrl'         => home_url( '/' ),
				'pluginUrl'       => RASADKHANEH_URL,
				'fontUrl'         => RASADKHANEH_URL . 'assets/fonts/Vazirmatn-Variable.woff2',
				'pageUrl'         => admin_url( 'admin.php?page=rasadkhaneh-orders' ),
				'wcOrdersUrl'     => $native_orders_url,
				'newOrderUrl'     => $new_order_url,
				'newProductUrl'   => admin_url( 'post-new.php?post_type=product' ),
				'initialOrderId'  => $initial_order_id,
				'siteName'        => get_bloginfo( 'name' ),
				'store'           => $this->get_store_info( $settings ),
				'currency'        => $currency,
				'themeAccent'     => $this->detect_site_theme_accent(),
				'initialSettings' => self::settings_for_browser( $settings ),
				'printConfig'     => class_exists( 'Rasadkhaneh_Print' ) ? Rasadkhaneh_Print::instance()->get_browser_payload() : null,
				'wizard'          => class_exists( 'Rasadkhaneh_Wizard' ) ? Rasadkhaneh_Wizard::instance()->get_state_payload() : null,
				'user'            => array(
					'name'    => $current_user ? $current_user->display_name : '',
					'initial' => ( $current_user && $current_user->display_name )
						? ( function_exists( 'mb_substr' ) ? mb_substr( $current_user->display_name, 0, 1 ) : preg_replace( '/^(.).*$/us', '$1', $current_user->display_name ) )
						: 'م',
					'role'    => ( function () use ( $current_user ) {
						$roles_arr = ( $current_user && is_array( $current_user->roles ) ) ? array_values( $current_user->roles ) : array();
						$primary   = $roles_arr[0] ?? '';
						if ( '' !== $primary && function_exists( 'wp_roles' ) && isset( wp_roles()->role_names[ $primary ] ) ) {
							return translate_user_role( wp_roles()->role_names[ $primary ] );
						}
						return __( 'کاربر پنل', 'rasadkhaneh' );
					} )(),
				),
				'caps'            => class_exists( 'Rasadkhaneh_Roles' ) ? Rasadkhaneh_Roles::current_user_caps() : array(),
				'statuses'        => $this->get_statuses(),
				'customStatuses'  => class_exists( 'Rasadkhaneh_Statuses' ) ? Rasadkhaneh_Statuses::get_custom_statuses() : array(),
				'paymentGateways' => $this->get_payment_gateways(),
				'shippingMethods' => $this->get_shipping_methods(),
				'states'          => $this->get_iran_states(),
				'wpPages'         => $this->get_wp_pages(),
				'trackingPageUrl' => class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_tracking_page_url() : '',
				'i18n'            => array(
					'toman'              => $currency,
					'currency'           => $currency,
					'free'               => __( 'رایگان', 'rasadkhaneh' ),
					'order'              => __( 'سفارش', 'rasadkhaneh' ),
					'orders'             => __( 'سفارش‌ها', 'rasadkhaneh' ),
					'noOrders'           => __( 'سفارشی پیدا نشد', 'rasadkhaneh' ),
					'noOrdersDesc'       => __( 'عبارت جست‌وجو یا فیلترها را تغییر دهید.', 'rasadkhaneh' ),
					'clearFilters'       => __( 'پاک‌کردن فیلترها', 'rasadkhaneh' ),
					'refresh'            => __( 'فهرست سفارش‌ها به‌روز شد', 'rasadkhaneh' ),
					'exported'           => __( 'خروجی CSV آماده شد', 'rasadkhaneh' ),
					'noteSaved'          => __( 'یادداشت ثبت شد', 'rasadkhaneh' ),
					'statusChanged'      => __( 'وضعیت سفارش تغییر کرد', 'rasadkhaneh' ),
					'loading'            => __( 'در حال بارگذاری…', 'rasadkhaneh' ),
					'error'              => __( 'خطایی رخ داد. دوباره تلاش کنید.', 'rasadkhaneh' ),
					'confirmDelete'      => __( 'آیا از انتقال سفارش‌های انتخاب‌شده به زباله‌دان مطمئن هستید؟', 'rasadkhaneh' ),
					'confirmForceDelete' => __( 'هشدار: این سفارش‌ها برای همیشه حذف می‌شوند و قابل بازیابی نیستند. ادامه می‌دهید؟', 'rasadkhaneh' ),
					'deleted'            => __( 'سفارش‌ها به زباله‌دان منتقل شدند', 'rasadkhaneh' ),
					'restored'           => __( 'سفارش‌ها با موفقیت بازیابی شدند', 'rasadkhaneh' ),
					'forceDeleted'       => __( 'سفارش‌ها برای همیشه حذف شدند', 'rasadkhaneh' ),
					'bulkStatus'         => __( 'وضعیت سفارش‌های انتخاب‌شده تغییر کرد', 'rasadkhaneh' ),
				),
			)
		);
	}

	private function is_hpos_enabled() {
		return class_exists( 'Automattic\\WooCommerce\\Utilities\\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	}

	/**
	 * WooCommerce order statuses, memoized for the request once 'init' has run
	 * (so statuses registered late in init are included).
	 *
	 * @return array slug => label
	 */
	public static function order_statuses() {
		static $memo = null;
		if ( ! function_exists( 'wc_get_order_statuses' ) ) {
			return array();
		}
		if ( null !== $memo ) {
			return $memo;
		}
		$statuses = wc_get_order_statuses();
		if ( did_action( 'init' ) ) {
			$memo = $statuses;
		}
		return $statuses;
	}

	private function get_statuses() {
		$wc_statuses = self::order_statuses();
		$custom_map  = class_exists( 'Rasadkhaneh_Statuses' ) ? Rasadkhaneh_Statuses::get_custom_status_map() : array();
		$out         = array();
		foreach ( $wc_statuses as $key => $label ) {
			$slug = preg_replace( '/^wc-/', '', $key );
			$item = array(
				'key'      => $slug,
				'label'    => wp_strip_all_tags( $label ),
				'isCustom' => isset( $custom_map[ $slug ] ),
			);
			if ( isset( $custom_map[ $slug ] ) ) {
				$item['color']  = $custom_map[ $slug ]['color'];
				$item['isPaid'] = ! empty( $custom_map[ $slug ]['is_paid'] );
			}
			$out[ $slug ] = $item;
		}
		return $out;
	}

	private function get_payment_gateways() {
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return array();
		}
		$gateways = WC()->payment_gateways()->payment_gateways();
		$out      = array();
		if ( is_array( $gateways ) ) {
			foreach ( $gateways as $id => $gw ) {
				$title = $gw->get_title() ? wp_strip_all_tags( $gw->get_title() ) : $gw->get_method_title();
				if ( $title ) {
					$out[] = array(
						'id'    => (string) $id,
						'title' => wp_strip_all_tags( $title ),
					);
				}
			}
		}
		return $out;
	}

	private function get_shipping_methods() {
		if ( ! function_exists( 'WC' ) || ! WC()->shipping() ) {
			return array();
		}
		$methods = WC()->shipping()->get_shipping_methods();
		$out     = array();
		if ( is_array( $methods ) ) {
			foreach ( $methods as $id => $m ) {
				$title = method_exists( $m, 'get_method_title' ) ? $m->get_method_title() : '';
				if ( $title ) {
					$out[] = array(
						'id'    => (string) $id,
						'title' => wp_strip_all_tags( $title ),
					);
				}
			}
		}
		return $out;
	}

	private function get_iran_states() {
		if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
			return array();
		}
		$states = WC()->countries->get_states( 'IR' );
		$out    = array();
		if ( is_array( $states ) ) {
			foreach ( $states as $code => $name ) {
				$out[] = array(
					'code' => (string) $code,
					'name' => wp_strip_all_tags( $name ),
				);
			}
		}
		return $out;
	}

	private function get_wp_pages() {
		if ( ! function_exists( 'get_pages' ) ) {
			return array();
		}
		$pages = get_pages(
			array(
				'post_status' => 'publish',
				'number'      => 200,
			)
		);
		$out   = array();
		if ( is_array( $pages ) ) {
			foreach ( $pages as $p ) {
				$out[] = array(
					'id'    => (int) $p->ID,
					'title' => $p->post_title ? wp_strip_all_tags( $p->post_title ) : '#' . $p->ID,
					'url'   => (string) get_permalink( $p->ID ),
				);
			}
		}
		return $out;
	}

	public function maybe_redirect_default_orders( $screen ) {
		if ( ! $screen || ! ( class_exists( 'Rasadkhaneh_Roles' ) ? Rasadkhaneh_Roles::can_access_panel() : current_user_can( 'manage_woocommerce' ) ) ) {
			return;
		}

		// Never redirect POST submissions (saving native WC order forms).
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'GET' !== $method ) {
			return;
		}

		$settings = $this->get_saved_settings();
		if ( empty( $settings['replace_wc_menu'] ) ) {
			return;
		}

		// Allow explicit native WooCommerce view via ?rasadkhaneh_native=1
		if ( isset( $_GET['rasadkhaneh_native'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		// Keep user on native WC page after saving/updating a native WC order (message= or referer from rasadkhaneh_native)
		$referer = wp_get_raw_referer();
		if ( isset( $_GET['message'] ) || ( $referer && false !== strpos( $referer, 'rasadkhaneh_native=' ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$action = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// 1. Single Order Edit Screen (Legacy CPT: post.php?post=123&action=edit) -> Redirect to Rasadkhaneh Dedicated Order Page
		if ( 'shop_order' === $screen->id && 'edit' === $action && ! empty( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$oid = absint( $_GET['post'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( $oid > 0 ) {
				wp_safe_redirect( admin_url( 'admin.php?page=rasadkhaneh-orders&order_id=' . $oid ) );
				exit;
			}
		}

		// 2. Single Order Edit Screen (HPOS: admin.php?page=wc-orders&action=edit&id=123) -> Redirect to Rasadkhaneh Dedicated Order Page
		if ( 'woocommerce_page_wc-orders' === $screen->id && 'edit' === $action && ! empty( $_GET['id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$oid = absint( $_GET['id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( $oid > 0 ) {
				wp_safe_redirect( admin_url( 'admin.php?page=rasadkhaneh-orders&order_id=' . $oid ) );
				exit;
			}
		}

		// Do not redirect other native actions (e.g. action=new, trash, untrash, delete) or filtered native table navigation
		$has_native_params = ( '' !== $action ) || isset( $_GET['action2'] ) || isset( $_GET['post'] ) || isset( $_GET['id'] ) || isset( $_GET['s'] ) || isset( $_GET['post_status'] ) || isset( $_GET['status'] ) || isset( $_GET['_customer_user'] ) || isset( $_GET['paged'] ) || isset( $_GET['m'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $has_native_params ) {
			return;
		}

		if ( $referer && ( false !== strpos( $referer, 'page=wc-orders' ) || false !== strpos( $referer, 'post_type=shop_order' ) ) ) {
			return;
		}

		// 3. Orders List Screen -> Redirect to Rasadkhaneh Orders List
		if ( 'edit-shop_order' === $screen->id || 'woocommerce_page_wc-orders' === $screen->id ) {
			wp_safe_redirect( admin_url( 'admin.php?page=rasadkhaneh-orders' ) );
			exit;
		}
	}

	/**
	 * Show a convenient "Back to Rasadkhaneh Order Page" banner when viewing an order in native WooCommerce editor.
	 */
	public function render_return_to_rasadkhaneh_banner() {
		if ( ! function_exists( 'get_current_screen' ) || ! ( class_exists( 'Rasadkhaneh_Roles' ) ? Rasadkhaneh_Roles::can_access_panel() : current_user_can( 'manage_woocommerce' ) ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$oid = 0;
		if ( 'shop_order' === $screen->id && ! empty( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$oid = absint( $_GET['post'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		} elseif ( 'woocommerce_page_wc-orders' === $screen->id && isset( $_GET['action'] ) && 'edit' === $_GET['action'] && ! empty( $_GET['id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$oid = absint( $_GET['id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( ! $oid ) {
			return;
		}
		$sb_url = admin_url( 'admin.php?page=rasadkhaneh-orders&order_id=' . $oid );
		?>
		<div class="notice notice-info" style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px;border-right-color:#e01b48">
			<span style="font-weight:600"><?php esc_html_e( 'در حال مشاهده سفارش در ویرایشگر پیش‌فرض ووکامرس هستید.', 'rasadkhaneh' ); ?></span>
			<a href="<?php echo esc_url( $sb_url ); ?>" class="button button-primary" style="background:#e01b48;border-color:#e01b48"><?php esc_html_e( 'مشاهده در صفحه اختصاصی رصدخانه ←', 'rasadkhaneh' ); ?></a>
		</div>
		<?php
	}

	public function hide_default_orders_menu_css() {
		if ( ! ( class_exists( 'Rasadkhaneh_Roles' ) ? Rasadkhaneh_Roles::can_access_panel() : current_user_can( 'manage_woocommerce' ) ) ) {
			return;
		}
		$settings = $this->get_saved_settings();
		if ( empty( $settings['replace_wc_menu'] ) ) {
			return;
		}
		?>
		<style>
			#adminmenu li#toplevel_page_woocommerce ul.wp-submenu li a[href="edit.php?post_type=shop_order"],
			#adminmenu li#toplevel_page_woocommerce ul.wp-submenu li a[href^="edit.php?post_type=shop_order&"],
			#adminmenu li#toplevel_page_woocommerce ul.wp-submenu li a[href="admin.php?page=wc-orders"] {
				display: none !important;
			}
		</style>
		<?php
	}

	public function admin_body_class( $classes ) {
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'rasadkhaneh-orders' === $page ) {
			$classes .= ' rasadkhaneh-admin-page ';
		}
		return $classes;
	}

	/**
	 * Best-effort server-side detection of the active site theme primary accent color
	 * so the live tracking preview reflects the storefront immediately before iframe probing finishes.
	 */
	public function detect_site_theme_accent() {
		$pick_hex = static function ( $val ) {
			$val = trim( (string) $val );
			return preg_match( '/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $val ) ? strtolower( $val ) : '';
		};

		// 1. WoodMart theme primary color
		$wm = get_option( 'woodmart_options', array() );
		if ( is_array( $wm ) && ! empty( $wm['primary-color'] ) ) {
			$c = is_array( $wm['primary-color'] ) ? ( $wm['primary-color']['idle'] ?? '' ) : $wm['primary-color'];
			if ( $hex = $pick_hex( $c ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
				return $hex;
			}
		}

		// 2. Block theme palette (theme.json / FSE global settings)
		if ( function_exists( 'wp_get_global_settings' ) ) {
			$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
			if ( is_array( $palette ) ) {
				foreach ( $palette as $item ) {
					$slug = strtolower( (string) ( $item['slug'] ?? '' ) );
					if ( in_array( $slug, array( 'primary', 'accent', 'brand' ), true ) ) {
						if ( $hex = $pick_hex( $item['color'] ?? '' ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
							return $hex;
						}
					}
				}
			}
		}

		// 3. Elementor Active Kit primary global color
		$kit_id = absint( get_option( 'elementor_active_kit', 0 ) );
		if ( $kit_id > 0 && function_exists( 'get_post_meta' ) ) {
			$kit_settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
			if ( is_array( $kit_settings ) && ! empty( $kit_settings['system_colors'] ) && is_array( $kit_settings['system_colors'] ) ) {
				foreach ( $kit_settings['system_colors'] as $sc ) {
					if ( 'primary' === ( $sc['_id'] ?? '' ) || 'accent' === ( $sc['_id'] ?? '' ) ) {
						if ( $hex = $pick_hex( $sc['color'] ?? '' ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
							return $hex;
						}
					}
				}
			}
		}

		// 4. Astra theme color
		$astra = get_option( 'astra-settings', array() );
		if ( is_array( $astra ) ) {
			foreach ( array( 'theme-color', 'link-color' ) as $k ) {
				if ( $hex = $pick_hex( $astra[ $k ] ?? '' ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
					return $hex;
				}
			}
		}

		// 5. Generic WordPress Theme Mods (Flatsome, Storefront, Hello, Customizer)
		if ( function_exists( 'get_theme_mod' ) ) {
			foreach ( array( 'color_primary', 'primary_color', 'accent_color', 'theme_color', 'storefront_accent_color' ) as $mod ) {
				if ( $hex = $pick_hex( get_theme_mod( $mod, '' ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
					return $hex;
				}
			}
		}

		return '#2563eb';
	}
}
