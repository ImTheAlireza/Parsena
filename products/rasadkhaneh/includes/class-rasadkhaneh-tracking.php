<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Customer-facing, Theme-Native Order Tracking System for Rasadkhaneh.
 */
class Rasadkhaneh_Tracking {

	private static $instance       = null;
	private $assets_enqueued       = false;
	private $receipt_forms         = array();
	private static $rate_limit_max = 15;
	private static $rate_limit_ttl = 600; // 10 minutes

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'register_shortcodes_and_block' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );

		// Public & logged-in AJAX order lookup
		add_action( 'wp_ajax_rasadkhaneh_track_order', array( $this, 'ajax_track_order' ) );
		add_action( 'wp_ajax_nopriv_rasadkhaneh_track_order', array( $this, 'ajax_track_order' ) );

		// Native WooCommerce "My Account -> Orders & View Order" integration
		add_action( 'woocommerce_order_details_before_order_table', array( $this, 'render_myaccount_tracking_box' ), 5 );
		add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'add_myaccount_orders_list_actions' ), 15, 2 );
		add_action( 'woocommerce_thankyou', array( $this, 'render_receipt_uploader' ), 20 );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_receipt_uploader' ) );
		add_action( 'wp_ajax_rasadkhaneh_upload_receipt', array( $this, 'ajax_upload_receipt' ) );
		add_action( 'wp_ajax_nopriv_rasadkhaneh_upload_receipt', array( $this, 'ajax_upload_receipt' ) );
		// Receipts are private files; only store staff can view them, through this capability-checked endpoint.
		add_action( 'wp_ajax_rasadkhaneh_receipt_image', array( $this, 'ajax_receipt_image' ) );
	}

	public function register_shortcodes_and_block() {
		add_shortcode( 'rasadkhaneh_tracking', array( $this, 'render_shortcode' ) );
		add_shortcode( 'rasadkhaneh_order_tracking', array( $this, 'render_shortcode' ) );

		if ( function_exists( 'register_block_type' ) ) {
			register_block_type(
				'rasadkhaneh/order-tracking',
				array(
					'render_callback' => array( $this, 'render_shortcode' ),
				)
			);
		}
	}

	public function register_assets() {
		wp_register_style(
			'rasadkhaneh-tracking',
			RASADKHANEH_URL . 'assets/css/tracking.css',
			array(),
			Rasadkhaneh_Admin::asset_version( 'assets/css/tracking.css' )
		);

		wp_register_script(
			'rasadkhaneh-tracking',
			RASADKHANEH_URL . 'assets/js/tracking.js',
			array(),
			Rasadkhaneh_Admin::asset_version( 'assets/js/tracking.js' ),
			true
		);
	}

	private function ensure_assets_enqueued() {
		if ( $this->assets_enqueued ) {
			return;
		}
		$this->assets_enqueued = true;

		$print_invoice_cfg = class_exists( 'Rasadkhaneh_Print' )
			? Rasadkhaneh_Print::instance()->get_customer_invoice_config()
			: null;

		if ( null !== $print_invoice_cfg ) {
			wp_enqueue_script(
				'rasadkhaneh-print-codes',
				RASADKHANEH_URL . 'assets/js/print-codes.js',
				array(),
				Rasadkhaneh_Admin::asset_version( 'assets/js/print-codes.js' ),
				true
			);
			wp_enqueue_script(
				'rasadkhaneh-print-engine',
				RASADKHANEH_URL . 'assets/js/print-engine.js',
				array( 'rasadkhaneh-print-codes' ),
				Rasadkhaneh_Admin::asset_version( 'assets/js/print-engine.js' ),
				true
			);
		}

		wp_enqueue_style( 'rasadkhaneh-tracking' );
		wp_enqueue_script( 'rasadkhaneh-tracking' );
		if ( class_exists( 'Rasadkhaneh_Card_To_Card' ) ) {
			Rasadkhaneh_Card_To_Card::enqueue_frontend_assets();
		}

		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		wp_localize_script(
			'rasadkhaneh-tracking',
			'RASADKHANEH_TRACKING',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'rasadkhaneh_track_order' ),
				'siteName'     => get_bloginfo( 'name' ) ?: __( 'فروشگاه', 'rasadkhaneh' ),
				'fontUrl'      => RASADKHANEH_URL . 'assets/fonts/Vazirmatn-Variable.woff2',
				'store'        => Rasadkhaneh_Admin::instance()->get_store_info( $settings ),
				'allowInvoice' => ! empty( $settings['tracking_allow_invoice'] ),
				'printInvoiceConfig' => $print_invoice_cfg,
				'showItems'    => isset( $settings['tracking_show_items'] ) ? ! empty( $settings['tracking_show_items'] ) : true,
				'showNotes'    => isset( $settings['tracking_show_notes'] ) ? ! empty( $settings['tracking_show_notes'] ) : true,
				'i18n'         => array(
					'copied'       => __( 'کد رهگیری کپی شد ✓', 'rasadkhaneh' ),
					'searching'    => __( 'در حال جست‌وجوی سفارش…', 'rasadkhaneh' ),
					'emptyFields'  => __( 'لطفاً شماره سفارش و شماره موبایل خریدار را وارد کنید.', 'rasadkhaneh' ),
					'networkError' => __( 'خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.', 'rasadkhaneh' ),
				),
			)
		);
	}

	/**
	 * Convert Persian & Arabic-Indic digits to English ASCII digits.
	 */
	public static function normalize_digits( $str ) {
		return Rasadkhaneh_Date::to_en_digits( $str );
	}

	/**
	 * Normalize Iranian mobile/phone number for reliable matching across 09..., +989..., 00989..., 9...
	 */
	public static function normalize_phone_for_match( $phone ) {
		$digits = preg_replace( '/\D+/', '', self::normalize_digits( $phone ) );
		if ( '' === $digits ) {
			return '';
		}
		if ( 0 === strpos( $digits, '0098' ) && strlen( $digits ) >= 14 ) {
			$digits = substr( $digits, 4 );
		} elseif ( 0 === strpos( $digits, '98' ) && strlen( $digits ) >= 12 ) {
			$digits = substr( $digits, 2 );
		}
		$digits = ltrim( $digits, '0' );
		return $digits;
	}

	/**
	 * Token for direct 1-click tracking links. Format: "<expiry>.<hmac>".
	 * Links expire after TOKEN_TTL_DAYS. Older links had no expiry; they stay valid only for TOKEN_TTL_DAYS
	 * after the order was created.
	 */
	const TOKEN_TTL_DAYS = 60;

	public static function generate_token( $order ) {
		if ( ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
			return '';
		}
		$exp = time() + self::TOKEN_TTL_DAYS * DAY_IN_SECONDS;
		$sig = self::sign_token( $order, $exp );
		return '' === $sig ? '' : $exp . '.' . $sig;
	}

	private static function sign_token( $order, $exp ) {
		$okey   = method_exists( $order, 'get_order_key' ) ? (string) $order->get_order_key() : '';
		$secret = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : ( defined( 'AUTH_KEY' ) ? AUTH_KEY : 'rasadkhaneh_key' );
		$data   = $order->get_id() . '|' . $okey . '|' . (int) $exp . '|sb_track_v2';
		return substr( hash_hmac( 'sha256', $data, $secret ), 0, 24 );
	}

	private static function legacy_token( $order ) {
		$okey   = method_exists( $order, 'get_order_key' ) ? (string) $order->get_order_key() : '';
		$secret = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : ( defined( 'AUTH_KEY' ) ? AUTH_KEY : 'rasadkhaneh_key' );
		$data   = $order->get_id() . '|' . $okey . '|sb_track_v1';
		return substr( hash_hmac( 'sha256', $data, $secret ), 0, 20 );
	}

	/**
	 * Verify a tracking token in constant time and check its expiry.
	 */
	public static function verify_token( $order, $token ) {
		$token = sanitize_text_field( (string) $token );
		if ( '' === $token || strlen( $token ) < 16 || ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
			return false;
		}

		if ( false !== strpos( $token, '.' ) ) {
			list( $exp_str, $sig ) = explode( '.', $token, 2 );
			$exp = ctype_digit( $exp_str ) ? (int) $exp_str : 0;
			if ( $exp < time() || $exp > time() + ( self::TOKEN_TTL_DAYS + 1 ) * DAY_IN_SECONDS ) {
				return false;
			}
			$expected = self::sign_token( $order, $exp );
			return '' !== $expected && hash_equals( $expected, $sig );
		}

		// Legacy token (no expiry in the token itself): honour it only for TOKEN_TTL_DAYS after the order was created.
		$created = method_exists( $order, 'get_date_created' ) ? $order->get_date_created() : null;
		if ( ! $created || $created->getTimestamp() + self::TOKEN_TTL_DAYS * DAY_IN_SECONDS < time() ) {
			return false;
		}
		$expected = self::legacy_token( $order );
		return '' !== $expected && hash_equals( $expected, $token );
	}

	/**
	 * Get configured front-end tracking page base URL (if a page exists/is selected).
	 */
	public static function get_tracking_page_url() {
		/*
		 * Memoized per request: this is called once per order row when the
		 * dashboard renders tracking links, and each call previously re-read
		 * the settings option and re-resolved the page permalink.
		 */
		static $memo = null;
		if ( null !== $memo ) {
			return $memo;
		}

		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$page_id  = isset( $settings['tracking_page_id'] ) ? absint( $settings['tracking_page_id'] ) : 0;
		$memo     = '';
		if ( $page_id > 0 && 'publish' === get_post_status( $page_id ) ) {
			$link = get_permalink( $page_id );
			if ( $link ) {
				$memo = (string) $link;
			}
		}
		return $memo;
	}

	/**
	 * Build a direct magic tracking URL for a specific order.
	 */
	public static function get_tracking_url( $order ) {
		$base = self::get_tracking_page_url();
		if ( '' === $base || ! is_object( $order ) || ! method_exists( $order, 'get_id' ) ) {
			return '';
		}
		$token = self::generate_token( $order );
		if ( '' === $token ) {
			return '';
		}
		$url = add_query_arg( 'sb_order', $order->get_id(), $base );
		return add_query_arg( 'sb_token', $token, $url );
	}

	/**
	 * Map Iranian shipping carriers to their official online tracking URLs.
	 */
	public static function get_carrier_tracking_url( $carrier, $code ) {
		$clean_code = rawurlencode( trim( self::normalize_digits( $code ) ) );
		if ( '' === $clean_code ) {
			return '';
		}
		$carrier_str = (string) $carrier;
		if ( 1 === preg_match( '/تیپاکس|tipax/iu', $carrier_str ) ) {
			return 'https://tipaxco.com/tracking?id=' . $clean_code;
		}
		if ( 1 === preg_match( '/چاپار|chapar/iu', $carrier_str ) ) {
			return 'https://chaparnet.com/track/';
		}
		if ( 1 === preg_match( '/ماهکس|mahex/iu', $carrier_str ) ) {
			return 'https://mahex.com/tracking';
		}
		if ( 1 === preg_match( '/پیک|باربری/iu', $carrier_str ) ) {
			return '';
		}
		// Default: Iran National Post tracking portal (پست پیشتاز / سفارشی)
		return 'https://tracking.post.ir/?id=' . $clean_code;
	}

	/**
	 * Mask address/phone slightly when viewed on public page for customer privacy.
	 */
	private function mask_phone( $phone ) {
		$d = preg_replace( '/\D+/', '', self::normalize_digits( $phone ) );
		if ( strlen( $d ) >= 10 ) {
			return substr( $d, 0, 4 ) . '***' . substr( $d, -4 );
		}
		return $d;
	}

	private function get_currency_label( $order = null ) {
		if ( function_exists( 'get_woocommerce_currency_symbol' ) ) {
			$cur = ( $order && method_exists( $order, 'get_currency' ) ) ? $order->get_currency() : '';
			$sym = wp_strip_all_tags( html_entity_decode( get_woocommerce_currency_symbol( $cur ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' !== trim( $sym ) ) {
				return trim( $sym );
			}
		}
		return __( 'تومان', 'rasadkhaneh' );
	}

	private function format_jalali_datetime( $timestamp ) {
		return array(
			'date' => Rasadkhaneh_Date::format( $timestamp, 'date', false ),
			'time' => Rasadkhaneh_Date::format( $timestamp, 'time', false ),
		);
	}

	/**
	 * Build normalized, safe, public-ready order payload for customer tracking view.
	 */
	public function build_public_order_payload( $order ) {
		$raw_status = preg_replace( '/^wc-/', '', (string) $order->get_status() );
		$norm_st    = 'on-hold' === $raw_status ? 'onhold' : $raw_status;

		$status_labels = array(
			'pending'    => __( 'در انتظار پرداخت', 'rasadkhaneh' ),
			'onhold'     => __( 'در حال بررسی و تأیید', 'rasadkhaneh' ),
			'processing' => __( 'در حال آماده‌سازی مرسوله', 'rasadkhaneh' ),
			'completed'  => __( 'تحویل به پست / ارسال‌شده', 'rasadkhaneh' ),
			'cancelled'  => __( 'لغوشده', 'rasadkhaneh' ),
			'refunded'   => __( 'مستردشده', 'rasadkhaneh' ),
			'failed'     => __( 'پرداخت ناموفق', 'rasadkhaneh' ),
		);

		$wc_statuses  = Rasadkhaneh_Admin::order_statuses();
		$status_label = $status_labels[ $norm_st ] ?? ( isset( $wc_statuses[ 'wc-' . $raw_status ] ) ? wp_strip_all_tags( $wc_statuses[ 'wc-' . $raw_status ] ) : $raw_status );

		$created    = $order->get_date_created();
		$created_dt = $created ? $this->format_jalali_datetime( $created->getTimestamp() ) : array( 'date' => '', 'time' => '' );

		$trk_code = trim( (string) $order->get_meta( '_rasadkhaneh_tracking_code', true ) );
		if ( '' === $trk_code ) {
			$trk_code = trim( (string) $order->get_meta( '_tracking_code', true ) );
		}
		$trk_carrier = trim( (string) $order->get_meta( '_rasadkhaneh_tracking_carrier', true ) );
		if ( '' === $trk_carrier && '' !== $trk_code ) {
			$trk_carrier = $order->get_shipping_method() ? $order->get_shipping_method() : __( 'پست پیشتاز', 'rasadkhaneh' );
		}
		$carrier_url = '' !== $trk_code ? self::get_carrier_tracking_url( $trk_carrier, $trk_code ) : '';

		// Determine Stepper active stage (0..3)
		// 0: ثبت سفارش | 1: بررسی و تأیید | 2: آماده‌سازی مرسوله | 3: تحویل به حامل / تکمیل
		$step_index = -1;
		if ( 'pending' === $norm_st ) {
			$step_index = 0;
		} elseif ( 'onhold' === $norm_st ) {
			$step_index = 1;
		} elseif ( 'processing' === $norm_st ) {
			$step_index = ( '' !== $trk_code ) ? 3 : 2;
		} elseif ( 'completed' === $norm_st ) {
			$step_index = 3;
		}

		$items     = array();
		$total_qty = 0;
		foreach ( $order->get_items() as $item ) {
			$q          = (int) $item->get_quantity();
			$total_qty += $q;
			$product    = is_callable( array( $item, 'get_product' ) ) ? $item->get_product() : false;
			$pid        = is_callable( array( $item, 'get_product_id' ) ) ? (int) $item->get_product_id() : 0;
			$img        = '';
			$view_url   = '';
			if ( $product ) {
				$img_id = $product->get_image_id();
				if ( $img_id ) {
					$src = wp_get_attachment_image_src( $img_id, 'thumbnail' );
					$img = $src ? $src[0] : '';
				}
				if ( method_exists( $product, 'get_permalink' ) ) {
					$view_url = (string) $product->get_permalink();
				}
			}
			if ( '' === $view_url && $pid > 0 ) {
				$view_url = (string) get_permalink( $pid );
			}

			$meta = array();
			if ( method_exists( $item, 'get_formatted_meta_data' ) ) {
				$raw_meta = $item->get_formatted_meta_data( '_', true );
				if ( is_array( $raw_meta ) ) {
					foreach ( $raw_meta as $m ) {
						if ( ! empty( $m->display_key ) && isset( $m->display_value ) ) {
							$meta[] = wp_strip_all_tags( (string) $m->display_key ) . ': ' . wp_strip_all_tags( (string) $m->display_value );
						}
					}
				}
			}

			$items[] = array(
				'name'  => $item->get_name(),
				'qty'   => $q,
				'total' => (float) $order->get_line_total( $item, false, false ),
				'img'   => $img,
				'url'   => $view_url,
				'meta'  => $meta,
			);
		}

		// Customer-visible notes only! (Never expose private admin notes)
		$customer_notes = array();
		if ( function_exists( 'wc_get_order_notes' ) ) {
			$wc_notes = wc_get_order_notes(
				array(
					'order_id' => $order->get_id(),
					'type'     => 'customer',
					'orderby'  => 'date_created',
					'order'    => 'DESC',
				)
			);
			foreach ( $wc_notes as $n ) {
				if ( empty( $n->customer_note ) ) {
					continue;
				}
				$ndt              = isset( $n->date_created ) && $n->date_created ? $this->format_jalali_datetime( $n->date_created->getTimestamp() ) : array( 'date' => '', 'time' => '' );
				$customer_notes[] = array(
					'text' => wp_strip_all_tags( (string) $n->content ),
					'date' => trim( $ndt['date'] . ( $ndt['time'] ? ' — ' . $ndt['time'] : '' ) ),
				);
			}
		}

		$s_country = $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country();
		$s_state   = $order->get_shipping_state() ? $order->get_shipping_state() : $order->get_billing_state();
		$state_lbl = $s_state;
		if ( $s_country && $s_state && function_exists( 'WC' ) && WC()->countries ) {
			$states = WC()->countries->get_states( $s_country );
			if ( is_array( $states ) && isset( $states[ $s_state ] ) ) {
				$state_lbl = wp_strip_all_tags( $states[ $s_state ] );
			}
		}
		$city        = $order->get_shipping_city() ? $order->get_shipping_city() : $order->get_billing_city();
		$destination = implode( '، ', array_filter( array( $state_lbl, $city ) ) );

		$recipient = trim( $order->get_formatted_shipping_full_name() );
		if ( '' === $recipient ) {
			$recipient = trim( $order->get_formatted_billing_full_name() );
		}

		$postcode     = $order->get_shipping_postcode() ? $order->get_shipping_postcode() : $order->get_billing_postcode();
		$masked_post  = strlen( $postcode ) >= 6 ? substr( $postcode, 0, 5 ) . '*****' : $postcode;
		$masked_phone = $this->mask_phone( $order->get_billing_phone() );

		return array(
			'id'              => $order->get_id(),
			'orderNumber'     => (string) $order->get_order_number(),
			'status'          => $norm_st,
			'statusLabel'     => $status_label,
			'stepIndex'       => $step_index,
			'date'            => $created_dt['date'],
			'time'            => $created_dt['time'],
			'recipient'       => $recipient ?: __( 'مشتری گرامی', 'rasadkhaneh' ),
			'maskedPhone'     => $masked_phone,
			'destination'     => $destination ?: '—',
			'maskedPostcode'  => $masked_post,
			'paymentMethod'   => $order->get_payment_method_title() ?: '—',
			'shippingMethod'  => $order->get_shipping_method() ?: '—',
			'trackingCode'    => $trk_code,
			'shipments'       => class_exists( 'Rasadkhaneh_API' ) ? Rasadkhaneh_API::get_order_shipments( $order ) : array(),
			'trackingCarrier' => $trk_carrier,
			'carrierUrl'      => $carrier_url,
			'qty'             => $total_qty,
			'items'           => $items,
			'subtotal'        => (float) $order->get_subtotal(),
			'shippingTotal'   => (float) $order->get_shipping_total(),
			'discountTotal'   => (float) $order->get_discount_total(),
			'taxTotal'        => (float) $order->get_total_tax(),
			'refundedTotal'   => (float) $order->get_total_refunded(),
			'total'           => (float) $order->get_total(),
			'currency'        => $this->get_currency_label( $order ),
			'customerNotes'   => $customer_notes,
			'directUrl'       => self::get_tracking_url( $order ),
			'c2cHtml'         => ( class_exists( 'Rasadkhaneh_Card_To_Card' ) && ! empty( Rasadkhaneh_Card_To_Card::get_settings()['show_on_tracking'] ) )
				? Rasadkhaneh_Card_To_Card::render_widget_html( $order, 'tracking' )
				: '',
		);
	}

	/**
	 * Resolve an order by order ID or custom order number.
	 */
	private function find_real_order_by_number( $raw_order_input ) {
		$clean = trim( ltrim( self::normalize_digits( $raw_order_input ), '# ' ) );
		if ( '' === $clean ) {
			return false;
		}
		if ( ctype_digit( $clean ) ) {
			$order = wc_get_order( absint( $clean ) );
			if ( ( $order instanceof WC_Order ) && ! ( $order instanceof WC_Order_Refund ) && 'trash' !== $order->get_status() ) {
				return $order;
			}
		}
		// Fallback search by _order_number meta (for sequential order number plugins)
		$matches = wc_get_orders(
			array(
				'type'       => 'shop_order',
				'limit'      => 1,
				'meta_key'   => '_order_number', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => $clean, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( is_array( $matches ) && ! empty( $matches ) ) {
			$cand = $matches[0];
			if ( ( $cand instanceof WC_Order ) && ! ( $cand instanceof WC_Order_Refund ) && 'trash' !== $cand->get_status() ) {
				return $cand;
			}
		}
		return false;
	}

	private function get_client_ip_hash() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		// Behind a reverse proxy or CDN, REMOTE_ADDR is the proxy and every visitor shares one bucket.
		// Sites behind Cloudflare can return the visitor address here, for example from CF-Connecting-IP.
		$ip = (string) apply_filters( 'rasadkhaneh_client_ip', $ip, $_SERVER );
		return 'sb_trk_rl_' . substr( md5( $ip ), 0, 16 );
	}

	/**
	 * Public AJAX handler: Lookup order by Order Number + Buyer Mobile (or Email).
	 */
	public function ajax_track_order() {
		check_ajax_referer( 'rasadkhaneh_track_order', 'nonce' );

		$rl_key   = $this->get_client_ip_hash();
		$attempts = (int) get_transient( $rl_key );
		if ( $attempts >= self::$rate_limit_max ) {
			wp_send_json_error(
				array(
					'message' => __( 'تعداد تلاش‌های ناموفق بیش از حد مجاز است. لطفاً چند دقیقه دیگر دوباره امتحان کنید.', 'rasadkhaneh' ),
				),
				429
			);
		}

		$order_input   = sanitize_text_field( wp_unslash( $_POST['order_number'] ?? '' ) );
		$contact_input = trim( sanitize_text_field( wp_unslash( $_POST['contact'] ?? '' ) ) );

		// Second bucket per order number: limits guessing the contact for one order from many IPs.
		$ord_key  = 'sb_trk_ord_' . md5( strtolower( trim( $order_input ) ) );
		$ord_hits = (int) get_transient( $ord_key );
		if ( $ord_hits >= self::$rate_limit_max ) {
			wp_send_json_error(
				array(
					'message' => __( 'تعداد تلاش‌های ناموفق برای این سفارش بیش از حد مجاز است. لطفاً چند دقیقه دیگر دوباره امتحان کنید.', 'rasadkhaneh' ),
				),
				429
			);
		}

		if ( '' === trim( $order_input ) || '' === $contact_input ) {
			wp_send_json_error(
				array(
					'message' => __( 'لطفاً شماره سفارش و شماره موبایل خریدار را وارد کنید.', 'rasadkhaneh' ),
				),
				400
			);
		}

		$order = $this->find_real_order_by_number( $order_input );
		$valid = false;

		if ( $order ) {
			if ( false !== strpos( $contact_input, '@' ) ) {
				// Allow email verification as secondary convenience if order has email
				$b_email = strtolower( trim( (string) $order->get_billing_email() ) );
				if ( '' !== $b_email && hash_equals( $b_email, strtolower( $contact_input ) ) ) {
					$valid = true;
				}
			} else {
				$input_norm = self::normalize_phone_for_match( $contact_input );
				$b_norm     = self::normalize_phone_for_match( $order->get_billing_phone() );
				$s_phone    = method_exists( $order, 'get_shipping_phone' ) ? $order->get_shipping_phone() : '';
				$s_norm     = self::normalize_phone_for_match( $s_phone );

				if ( strlen( $input_norm ) >= 7 ) {
					if ( '' !== $b_norm && hash_equals( $b_norm, $input_norm ) ) {
						$valid = true;
					} elseif ( '' !== $s_norm && hash_equals( $s_norm, $input_norm ) ) {
						$valid = true;
					}
				}
			}
		}

		if ( ! $valid ) {
			set_transient( $rl_key, $attempts + 1, self::$rate_limit_ttl );
			set_transient( $ord_key, $ord_hits + 1, self::$rate_limit_ttl );
			wp_send_json_error(
				array(
					'message' => __( 'سفارشی با این شماره سفارش و شماره موبایل پیدا نشد. لطفاً صحت اطلاعات واردشده را بررسی کنید.', 'rasadkhaneh' ),
				),
				404
			);
		}

		if ( $attempts > 0 && function_exists( 'delete_transient' ) ) {
			delete_transient( $rl_key );
		}
		if ( $ord_hits > 0 && function_exists( 'delete_transient' ) ) {
			delete_transient( $ord_key );
		}

		wp_send_json_success(
			array(
				'order' => $this->build_public_order_payload( $order ),
			)
		);
	}

	/**
	 * Render [rasadkhaneh_tracking] shortcode — 100% theme-native markup.
	 */
	public function render_shortcode( $atts = array() ) {
		$this->ensure_assets_enqueued();

		$settings     = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$custom_color = ! empty( $settings['tracking_accent'] ) ? sanitize_hex_color( $settings['tracking_accent'] ) : '';
		$radius_px    = in_array( (string) ( $settings['tracking_radius'] ?? '16' ), array( '6', '12', '16', '22' ), true ) ? (int) $settings['tracking_radius'] : 16;
		$style_vars   = array( '--sbt-radius:' . $radius_px . 'px' );
		if ( $custom_color ) {
			$style_vars[] = '--rh-custom-accent:' . esc_attr( $custom_color );
		}
		$inline_style = ' style="' . implode( ';', $style_vars ) . '"';

		// Check if opened via direct magic link (?sb_order=ID&sb_token=TOKEN)
		$preloaded_order = null;
		$token_error     = '';
		$q_order_id      = isset( $_GET['sb_order'] ) ? absint( $_GET['sb_order'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$q_token         = isset( $_GET['sb_token'] ) ? sanitize_text_field( wp_unslash( $_GET['sb_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $q_order_id > 0 && '' !== $q_token ) {
			$maybe_order = wc_get_order( $q_order_id );
			if ( ( $maybe_order instanceof WC_Order ) && ! ( $maybe_order instanceof WC_Order_Refund ) && 'trash' !== $maybe_order->get_status() && self::verify_token( $maybe_order, $q_token ) ) {
				$preloaded_order = $this->build_public_order_payload( $maybe_order );
			} else {
				$token_error = __( 'لینک مستقیم پیگیری منقضی یا نامعتبر است. می‌توانید با شماره سفارش و شماره موبایل پیگیری کنید.', 'rasadkhaneh' );
			}
		}

		$heading_txt  = '' !== trim( (string) $settings['tracking_title'] )
			? $settings['tracking_title']
			: __( 'پیگیری وضعیت سفارش', 'rasadkhaneh' );
		$subtitle_txt = '' !== trim( (string) $settings['tracking_subtitle'] )
			? $settings['tracking_subtitle']
			: __( 'برای مشاهده آخرین وضعیت پردازش و کد رهگیری پستی، شماره سفارش و شماره موبایل ثبت‌شده هنگام خرید را وارد نمایید.', 'rasadkhaneh' );
		$btn_txt      = '' !== trim( (string) ( $settings['tracking_btn_text'] ?? '' ) )
			? $settings['tracking_btn_text']
			: __( 'بررسی وضعیت سفارش', 'rasadkhaneh' );

		$preloaded_json = $preloaded_order ? wp_json_encode( $preloaded_order ) : '';

		ob_start();
		?>
		<div class="woocommerce rh-track-wrap" dir="rtl"<?php echo $inline_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-preloaded="<?php echo esc_attr( $preloaded_json ); ?>">
			<?php if ( '' !== $token_error ) : ?>
				<div class="woocommerce-error rh-track-alert" role="alert"><?php echo esc_html( $token_error ); ?></div>
			<?php endif; ?>

			<!-- Search Form Box (Hidden initially if preloaded via direct link) -->
			<div class="rh-track-search-box" id="rhTrackSearchBox"<?php echo $preloaded_order ? ' hidden' : ''; ?>>
				<div class="rh-track-intro">
					<div class="rh-track-ic" aria-hidden="true">
						<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
					</div>
					<div>
						<h3 class="rh-track-heading"><?php echo esc_html( $heading_txt ); ?></h3>
						<p class="rh-track-desc"><?php echo esc_html( $subtitle_txt ); ?></p>
					</div>
				</div>

				<form class="woocommerce-form rh-track-form" id="rhTrackForm" novalidate>
					<div class="rh-track-fields">
						<p class="form-row">
							<label for="rhTrackOrderNum"><?php esc_html_e( 'شماره سفارش', 'rasadkhaneh' ); ?> <span class="required">*</span></label>
							<input type="text" class="input-text rh-track-input" id="rhTrackOrderNum" name="order_number" inputmode="numeric" dir="ltr" placeholder="<?php esc_attr_e( 'مثلاً 204', 'rasadkhaneh' ); ?>" required autocomplete="off">
						</p>
						<p class="form-row">
							<label for="rhTrackContact"><?php esc_html_e( 'شماره موبایل خریدار', 'rasadkhaneh' ); ?> <span class="required">*</span></label>
							<input type="text" class="input-text rh-track-input" id="rhTrackContact" name="contact" inputmode="tel" dir="ltr" placeholder="<?php esc_attr_e( 'مثلاً 09123456789', 'rasadkhaneh' ); ?>" required autocomplete="tel">
						</p>
					</div>
					<div class="rh-track-msg" id="rhTrackMsg" role="alert" hidden></div>
					<div class="rh-track-submit-row">
						<button type="submit" class="button alt wp-element-button rh-track-btn" id="rhTrackSubmitBtn">
							<span class="rh-btn-txt"><?php echo esc_html( $btn_txt ); ?></span>
						</button>
					</div>
				</form>
			</div>

			<!-- Tracking Result Host -->
			<div class="rh-track-result" id="rhTrackResult"<?php echo $preloaded_order ? '' : ' hidden'; ?>></div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render Stepper + Postal Tracking Card natively inside WooCommerce "My Account -> View Order".
	 */
	public function render_myaccount_tracking_box( $order ) {
		if ( is_numeric( $order ) ) {
			$order = wc_get_order( $order );
		}
		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			return;
		}
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( empty( $settings['tracking_in_myaccount'] ) ) {
			return;
		}
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) && class_exists( 'Rasadkhaneh_Card_To_Card' ) && Rasadkhaneh_Card_To_Card::is_order_eligible( $order ) ) {
			$c2c_st = Rasadkhaneh_Card_To_Card::get_order_receipt_state( $order );
			if ( in_array( $c2c_st['status'], array( 'awaiting_upload', 'pending', 'rejected' ), true ) ) {
				return;
			}
		}

		$this->ensure_assets_enqueued();
		$custom_color = ! empty( $settings['tracking_accent'] ) ? sanitize_hex_color( $settings['tracking_accent'] ) : '';
		$inline_style = $custom_color ? ' style="--rh-custom-accent:' . esc_attr( $custom_color ) . ';margin-bottom:24px"' : ' style="margin-bottom:24px"';
		$payload      = $this->build_public_order_payload( $order );
		?>
		<div class="rh-track-wrap rh-myaccount-embed" id="rh-order-tracking" dir="rtl"<?php echo $inline_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-myaccount-order="<?php echo esc_attr( wp_json_encode( $payload ) ); ?>">
			<div class="rh-myaccount-host"></div>
		</div>
		<?php
	}

	private function receipt_order_key_matches( $order, $key ) {
		$owner    = (int) $order->get_customer_id();
		$expected = $order->get_order_key();
		return is_string( $key ) && '' !== $expected && hash_equals( $expected, $key )
			&& ( ! $owner || $owner === get_current_user_id() || current_user_can( 'manage_woocommerce' ) );
	}

	private function can_upload_receipt( $order ) {
		$url  = Rasadkhaneh_Telegram::get_order_receipt_url( $order );
		$sent = $order->get_meta( '_rasadkhaneh_tg_receipt_sent', true );
		return '' === $url || ( $order->get_meta( '_rasadkhaneh_receipt_rejected', true ) && ( $sent['hash'] ?? '' ) === hash( 'sha256', $url ) );
	}

	public function render_receipt_uploader( $order ) {
		if ( class_exists( 'Rasadkhaneh_Card_To_Card' ) ) {
			return;
		}
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( empty( $settings['tg_receipt_uploader'] ) ) {
			return;
		}
		$order = is_numeric( $order ) ? wc_get_order( $order ) : $order;
		if ( ! Rasadkhaneh_Telegram::order_accepts_receipts( $order ) ) {
			return;
		}
		wp_enqueue_script(
			'rasadkhaneh-receipt-upload',
			RASADKHANEH_URL . 'assets/js/receipt-upload.js',
			array(),
			Rasadkhaneh_Admin::asset_version( 'assets/js/receipt-upload.js' ),
			true
		);
		$id  = $order->get_id();
		$key = $order->get_customer_id() ? $order->get_order_key() : wp_unslash( $_GET['key'] ?? '' );
		if ( isset( $this->receipt_forms[ $id ] ) || ! $this->receipt_order_key_matches( $order, $key ) || ! $this->can_upload_receipt( $order ) ) {
			return;
		}
		$this->receipt_forms[ $id ] = true;
		wp_enqueue_style( 'rasadkhaneh-tracking' );
		?>
		<section class="rh-track-wrap" dir="rtl">
			<form class="trk-card" data-rh-receipt-form action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" method="post" enctype="multipart/form-data" data-network-error="<?php esc_attr_e( 'ارسال انجام نشد. لطفاً دوباره تلاش کنید.', 'rasadkhaneh' ); ?>">
				<h2><?php esc_html_e( 'ارسال فیش کارت‌به‌کارت', 'rasadkhaneh' ); ?></h2>
				<fieldset style="border:0;margin:0;padding:0;min-inline-size:0">
					<input type="hidden" name="action" value="rasadkhaneh_upload_receipt">
					<input type="hidden" name="order_id" value="<?php echo esc_attr( $id ); ?>">
					<input type="hidden" name="order_key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
					<?php wp_nonce_field( 'rasadkhaneh_upload_receipt_' . $id, '_wpnonce', false ); ?>
					<p><label><?php esc_html_e( 'تصویر فیش (JPEG، PNG یا WebP، حداکثر ۵ مگابایت)', 'rasadkhaneh' ); ?><br>
						<input type="file" name="receipt" accept="image/jpeg,image/png,image/webp" style="max-width:100%" required>
					</label></p>
					<button type="submit" class="button"><?php esc_html_e( 'ارسال فیش', 'rasadkhaneh' ); ?></button>
				</fieldset>
				<div role="status"></div>
			</form>
		</section>
		<?php
	}

	public function ajax_upload_receipt() {
		if ( ! ob_get_level() ) {
			ob_start();
		}
		$order_id    = filter_var( $_POST['order_id'] ?? null, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
		$settings    = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$c2c_enabled = class_exists( 'Rasadkhaneh_Card_To_Card' ) && ( ! empty( Rasadkhaneh_Card_To_Card::get_settings()['enabled'] ) || ! empty( Rasadkhaneh_Card_To_Card::get_settings()['show_on_bacs'] ) );
		if ( ! $order_id || ( empty( $settings['tg_receipt_uploader'] ) && ! $c2c_enabled ) || ! check_ajax_referer( 'rasadkhaneh_upload_receipt_' . $order_id, '_wpnonce', false ) ) {
			if ( ob_get_length() ) { ob_clean(); }
			wp_send_json_error( array( 'message' => __( 'درخواست بارگذاری فیش معتبر نیست. لطفاً صفحه را رفرش کرده و دوباره تلاش کنید.', 'rasadkhaneh' ) ), 403 );
		}

		$key      = wp_unslash( $_POST['order_key'] ?? '' );
		$telegram = Rasadkhaneh_Telegram::instance();
		$result   = $telegram->with_receipt_lock( $order_id, function ( $order ) use ( $key ) {
			if ( ! $this->receipt_order_key_matches( $order, $key ) ) {
				return new WP_Error( 'receipt_order_key', __( 'دسترسی به این سفارش مجاز نیست.', 'rasadkhaneh' ), 403 );
			}
			if ( ! $this->can_upload_receipt( $order ) ) {
				return new WP_Error( 'receipt_exists', __( 'برای این سفارش قبلاً فیش ثبت شده است.', 'rasadkhaneh' ), 409 );
			}
			$file = $this->store_receipt_image( (array) ( $_FILES['receipt'] ?? array() ) );
			if ( is_wp_error( $file ) ) {
				return $file;
			}
			$receipt_ref   = sanitize_text_field( wp_unslash( $_POST['receipt_ref'] ?? '' ) );
			$receipt_last4 = preg_replace( '/\D+/', '', class_exists( 'Rasadkhaneh_Card_To_Card' ) ? Rasadkhaneh_Card_To_Card::to_en_digits( (string) wp_unslash( $_POST['receipt_card_last4'] ?? '' ) ) : (string) wp_unslash( $_POST['receipt_card_last4'] ?? '' ) );
			$receipt_last4 = substr( $receipt_last4, 0, 4 );
			$order->update_meta_data( '_rasadkhaneh_receipt_file', $file );
			$order->update_meta_data( '_rasadkhaneh_receipt_url', self::receipt_image_url( $order->get_id(), $file ) );
			if ( '' !== $receipt_ref ) {
				$order->update_meta_data( '_rasadkhaneh_receipt_ref', $receipt_ref );
			}
			if ( '' !== $receipt_last4 ) {
				$order->update_meta_data( '_rasadkhaneh_receipt_card_last4', $receipt_last4 );
			}
			$order->delete_meta_data( '_rasadkhaneh_receipt_rejected' );
			$order->delete_meta_data( '_rasadkhaneh_receipt_reject_reason' );
			$order->save_meta_data();
			return $order;
		} );
		if ( is_wp_error( $result ) ) {
			if ( ob_get_length() ) { ob_clean(); }
			wp_send_json_error( array( 'message' => $result->get_error_message() ), min( 599, max( 400, (int) $result->get_error_data() ) ) );
		}

		try {
			$telegram->send_receipt_to_group( $result, Rasadkhaneh_Telegram::get_order_receipt_url( $result ) );
		} catch ( \Throwable $e ) {
			// Never fail customer upload if Telegram hub is unreachable.
		}
		if ( ob_get_length() ) { ob_clean(); }
		wp_send_json_success( array(
			'message' => __( 'رسید شما ثبت شد و در دست بررسی است. پس از تأیید فروشگاه، وضعیت سفارش به‌روزرسانی خواهد شد.', 'rasadkhaneh' ),
		) );
	}

	/**
	 * Stores the receipt in a private directory (not web-accessible) and returns its file name.
	 *
	 * @return string|WP_Error
	 */
	private function store_receipt_image( array $file ) {
		$extensions = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp' );
		$tmp        = $file['tmp_name'] ?? '';
		$size       = UPLOAD_ERR_OK === ( $file['error'] ?? null ) && is_string( $tmp ) && is_uploaded_file( $tmp ) ? filesize( $tmp ) : false;
		$mime       = $size > 0 && $size <= 5 * MB_IN_BYTES ? wp_get_image_mime( $tmp ) : '';
		if ( ! $mime && $size > 0 && $size <= 5 * MB_IN_BYTES && function_exists( 'getimagesize' ) ) {
			$info = @getimagesize( $tmp );
			$mime = is_array( $info ) && ! empty( $info['mime'] ) ? (string) $info['mime'] : '';
		}
		if ( ! isset( $extensions[ $mime ] ) ) {
			return new WP_Error( 'receipt_invalid_image', __( 'تصویر JPEG، PNG یا WebP تا ۵ مگابایت انتخاب کنید.', 'rasadkhaneh' ), 400 );
		}

		$dir = self::private_receipt_dir();
		if ( '' === $dir ) {
			return new WP_Error( 'receipt_upload_failed', __( 'ذخیره تصویر فیش انجام نشد.', 'rasadkhaneh' ), 500 );
		}
		// Random name: the customer's filename is never used and the file cannot be guessed.
		$name = 'receipt-' . wp_generate_password( 32, false, false ) . '.' . $extensions[ $mime ];
		if ( ! move_uploaded_file( $tmp, $dir . '/' . $name ) ) {
			return new WP_Error( 'receipt_upload_failed', __( 'ذخیره تصویر فیش انجام نشد.', 'rasadkhaneh' ), 500 );
		}
		return $name;
	}

	/**
	 * Directory for private receipt files. Blocked from direct web access (Apache) and listing.
	 * Nginx ignores .htaccess, so the upload is still unreachable by URL because file names are random and
	 * the only URL points to the capability-checked admin endpoint.
	 */
	public static function private_receipt_dir() {
		$upload = wp_upload_dir( null, false );
		if ( ! empty( $upload['error'] ) || empty( $upload['basedir'] ) ) {
			return '';
		}
		$dir = trailingslashit( $upload['basedir'] ) . 'rasadkhaneh-private-receipts';
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return '';
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		return $dir;
	}

	public static function receipt_image_url( $order_id, $file ) {
		return add_query_arg(
			array(
				'action'   => 'rasadkhaneh_receipt_image',
				'order_id' => (int) $order_id,
				'file'     => $file,
			),
			admin_url( 'admin-ajax.php' )
		);
	}

	/**
	 * Absolute path of an order's private receipt, or '' when there is none.
	 * The file must be the one recorded on the order, which prevents enumeration.
	 */
	public static function get_private_receipt_path( $order, $file = '' ) {
		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			return '';
		}
		$stored = (string) $order->get_meta( '_rasadkhaneh_receipt_file', true );
		if ( ! preg_match( '/^receipt-[A-Za-z0-9]{32}\.(?:jpg|png|webp)$/', $stored ) ) {
			return '';
		}
		if ( '' !== $file && $file !== $stored ) {
			return '';
		}
		$dir = self::private_receipt_dir();
		$path = '' === $dir ? '' : $dir . '/' . $stored;
		return ( '' !== $path && is_file( $path ) ) ? $path : '';
	}

	public function ajax_receipt_image() {
		if ( ! ( class_exists( 'Rasadkhaneh_Roles' ) ? ( Rasadkhaneh_Roles::can( 'rh_manage_receipts' ) || Rasadkhaneh_Roles::can( 'rh_view_orders' ) ) : current_user_can( 'manage_woocommerce' ) ) ) {
			status_header( 403 );
			exit;
		}
		$order_id = absint( wp_unslash( $_GET['order_id'] ?? 0 ) );
		$file     = sanitize_file_name( wp_unslash( $_GET['file'] ?? '' ) );
		$order    = $order_id ? wc_get_order( $order_id ) : false;
		$path     = self::get_private_receipt_path( $order, $file );
		if ( '' === $path ) {
			status_header( 404 );
			exit;
		}
		$mime = wp_get_image_mime( $path );
		if ( ! $mime ) {
			status_header( 404 );
			exit;
		}
		nocache_headers();
		header( 'Content-Type: ' . $mime );
		header( 'Content-Length: ' . (string) filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Cache-Control: private, no-store' );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}

	/**
	 * Add quick Carrier Tracking / View Tracking action button in WooCommerce "My Account -> Orders" list table.
	 */
	public function add_myaccount_orders_list_actions( $actions, $order ) {
		if ( ! is_array( $actions ) || ! ( $order instanceof WC_Order ) ) {
			return $actions;
		}
		$settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( empty( $settings['tracking_in_myaccount'] ) ) {
			return $actions;
		}
		$code = trim( (string) $order->get_meta( '_rasadkhaneh_tracking_code', true ) );
		if ( '' === $code ) {
			$code = trim( (string) $order->get_meta( '_tracking_code', true ) );
		}
		if ( '' !== $code ) {
			$carrier     = (string) $order->get_meta( '_rasadkhaneh_tracking_carrier', true );
			$carrier_url = self::get_carrier_tracking_url( $carrier, $code );
			$target_url  = $carrier_url ? $carrier_url : ( self::get_tracking_url( $order ) ?: ( method_exists( $order, 'get_view_order_url' ) ? $order->get_view_order_url() . '#rh-order-tracking' : '' ) );
			if ( $target_url ) {
				$actions['rasadkhaneh_track'] = array(
					'url'  => $target_url,
					'name' => __( 'رهگیری مرسوله', 'rasadkhaneh' ),
				);
			}
		} else {
			$magic_track = self::get_tracking_url( $order );
			if ( $magic_track ) {
				$actions['rasadkhaneh_track'] = array(
					'url'  => $magic_track,
					'name' => __( 'پیگیری سفارش', 'rasadkhaneh' ),
				);
			}
		}
		return $actions;
	}
}
