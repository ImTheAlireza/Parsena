<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rasadkhaneh Card-to-Card Payment Gateway & Complete Receipt Upload Flow.
 */
class Rasadkhaneh_Card_To_Card {

	const OPTION_KEY       = 'rasadkhaneh_c2c_settings';
	const GATEWAY_ID       = 'rasadkhaneh_c2c';
	const WC_OPTION_KEY    = 'woocommerce_rasadkhaneh_c2c_settings';
	const REF_META_KEY     = '_rasadkhaneh_receipt_ref';
	const LAST4_META_KEY   = '_rasadkhaneh_receipt_card_last4';
	const REASON_META_KEY  = '_rasadkhaneh_receipt_reject_reason';

	private static $instance = null;
	private $rendered_orders = array();

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'woocommerce_payment_gateways', array( $this, 'register_gateway' ) );
		add_action( 'woocommerce_blocks_loaded', array( $this, 'register_blocks_support' ) );

		// Customer-facing widget hooks: TOP of Thank You page (first!) & My Account View Order.
		add_action( 'woocommerce_before_thankyou', array( $this, 'render_on_thankyou' ), 5 );
		add_action( 'woocommerce_thankyou', array( $this, 'render_on_thankyou' ), 15 );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_on_order_details' ), 15 );
		add_filter( 'woocommerce_thankyou_order_received_text', array( $this, 'filter_thankyou_text' ), 20, 2 );
		add_filter( 'woocommerce_endpoint_order-received_title', array( $this, 'filter_order_received_title' ), 20, 2 );
		add_filter( 'body_class', array( $this, 'filter_body_class' ), 20 );

		// Admin AJAX endpoints.
		add_action( 'wp_ajax_rasadkhaneh_get_c2c_settings', array( $this, 'ajax_get_settings' ) );
		add_action( 'wp_ajax_rasadkhaneh_save_c2c_settings', array( $this, 'ajax_save_settings' ) );

		// Keep Rasadkhaneh option synced when saved from WooCommerce -> Payments.
		add_action( 'woocommerce_update_options_payment_gateways_' . self::GATEWAY_ID, array( $this, 'sync_from_wc_gateway' ), 20 );
	}

	public static function get_defaults() {
		return array(
			'enabled'                    => 0,
			'gateway_title'              => __( 'پرداخت کارت‌به‌کارت', 'rasadkhaneh' ),
			'gateway_description'        => __( 'پس از ثبت سفارش، شماره کارت و فرم ارسال تصویر فیش واریزی برای شما نمایش داده می‌شود.', 'rasadkhaneh' ),
			'instructions'               => __( 'پس از واریز وجه، تصویر فیش را در کادر زیر بارگذاری کنید تا سفارش شما سریعاً بررسی و تأیید شود.', 'rasadkhaneh' ),
			'cards'                      => array(),
			'show_ref_fields'            => 1,
			'require_ref'                => 0,
			'show_on_thankyou'           => 1,
			'show_on_myaccount'          => 1,
			'show_on_tracking'           => 1,
			'show_on_bacs'               => 1,
			'deadline_hours'             => 24,
			'hide_details_before_upload' => 1,
			'accent_color'               => '',
			'awaiting_page_title'        => __( 'تکمیل پرداخت کارت‌به‌کارت', 'rasadkhaneh' ),
			'pending_title'              => __( 'رسید شما ثبت شد و در دست بررسی است', 'rasadkhaneh' ),
			'pending_message'            => __( 'سفارش شما هنوز نهایی نشده است. پس از بررسی و تأیید واریز توسط فروشگاه، وضعیت سفارش به‌روزرسانی و پردازش آن آغاز خواهد شد.', 'rasadkhaneh' ),
		);
	}

	public static function get_settings() {
		$saved    = get_option( self::OPTION_KEY, array() );
		$saved    = is_array( $saved ) ? $saved : array();
		$merged   = wp_parse_args( $saved, self::get_defaults() );
		$wc_opts  = get_option( self::WC_OPTION_KEY, array() );
		if ( is_array( $wc_opts ) && isset( $wc_opts['enabled'] ) && ! isset( $saved['enabled'] ) ) {
			$merged['enabled'] = 'yes' === $wc_opts['enabled'] ? 1 : 0;
		}
		if ( ! is_array( $merged['cards'] ) ) {
			$merged['cards'] = array();
		}
		return $merged;
	}

	public static function sanitize_settings( $raw ) {
		$defaults = self::get_defaults();
		$raw      = is_array( $raw ) ? $raw : array();

		$cards = array();
		if ( ! empty( $raw['cards'] ) && is_array( $raw['cards'] ) ) {
			foreach ( array_slice( $raw['cards'], 0, 6 ) as $card ) {
				if ( ! is_array( $card ) ) {
					continue;
				}
				$num    = preg_replace( '/\D+/', '', self::to_en_digits( (string) ( $card['card_number'] ?? '' ) ) );
				$holder = sanitize_text_field( (string) ( $card['holder_name'] ?? '' ) );
				$bank   = sanitize_text_field( (string) ( $card['bank_name'] ?? '' ) );
				$iban   = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', self::to_en_digits( (string) ( $card['iban'] ?? '' ) ) ) );
				if ( '' === $num && '' === $iban && '' === $holder ) {
					continue;
				}
				$cards[] = array(
					'card_number' => substr( $num, 0, 16 ),
					'holder_name' => $holder,
					'bank_name'   => $bank,
					'iban'        => substr( $iban, 0, 26 ),
				);
			}
		}

		$deadline = absint( $raw['deadline_hours'] ?? $defaults['deadline_hours'] );
		if ( ! in_array( $deadline, array( 0, 2, 6, 12, 24, 48, 72 ), true ) ) {
			$deadline = 24;
		}

		$accent = '';
		if ( ! empty( $raw['accent_color'] ) ) {
			$clean_hex = sanitize_hex_color( (string) $raw['accent_color'] );
			$accent    = is_string( $clean_hex ) ? $clean_hex : '';
		}

		return array(
			'enabled'                    => ! empty( $raw['enabled'] ) ? 1 : 0,
			'gateway_title'              => sanitize_text_field( (string) ( $raw['gateway_title'] ?? '' ) ) ?: $defaults['gateway_title'],
			'gateway_description'        => sanitize_textarea_field( (string) ( $raw['gateway_description'] ?? '' ) ) ?: $defaults['gateway_description'],
			'instructions'               => sanitize_textarea_field( (string) ( $raw['instructions'] ?? '' ) ),
			'cards'                      => $cards,
			'show_ref_fields'            => ! empty( $raw['show_ref_fields'] ) ? 1 : 0,
			'require_ref'                => ! empty( $raw['require_ref'] ) ? 1 : 0,
			'show_on_thankyou'           => ! empty( $raw['show_on_thankyou'] ) ? 1 : 0,
			'show_on_myaccount'          => ! empty( $raw['show_on_myaccount'] ) ? 1 : 0,
			'show_on_tracking'           => ! empty( $raw['show_on_tracking'] ) ? 1 : 0,
			'show_on_bacs'               => ! empty( $raw['show_on_bacs'] ) ? 1 : 0,
			'deadline_hours'             => $deadline,
			'hide_details_before_upload' => ! empty( $raw['hide_details_before_upload'] ) ? 1 : 0,
			'accent_color'               => $accent,
			'awaiting_page_title'        => sanitize_text_field( (string) ( $raw['awaiting_page_title'] ?? '' ) ) ?: $defaults['awaiting_page_title'],
			'pending_title'              => sanitize_text_field( (string) ( $raw['pending_title'] ?? '' ) ) ?: $defaults['pending_title'],
			'pending_message'            => sanitize_textarea_field( (string) ( $raw['pending_message'] ?? '' ) ) ?: $defaults['pending_message'],
		);
	}

	public static function save_settings( $raw ) {
		$clean = self::sanitize_settings( $raw );
		update_option( self::OPTION_KEY, $clean, false );

		// Sync with WooCommerce payment gateway option so checkout reflects changes immediately.
		$wc_opts                = get_option( self::WC_OPTION_KEY, array() );
		$wc_opts                = is_array( $wc_opts ) ? $wc_opts : array();
		$wc_opts['enabled']     = ! empty( $clean['enabled'] ) ? 'yes' : 'no';
		$wc_opts['title']       = $clean['gateway_title'];
		$wc_opts['description'] = $clean['gateway_description'];
		update_option( self::WC_OPTION_KEY, $wc_opts );

		return $clean;
	}

	public function sync_from_wc_gateway() {
		$wc_opts = get_option( self::WC_OPTION_KEY, array() );
		if ( ! is_array( $wc_opts ) ) {
			return;
		}
		$current = self::get_settings();
		if ( isset( $wc_opts['enabled'] ) ) {
			$current['enabled'] = 'yes' === $wc_opts['enabled'] ? 1 : 0;
		}
		if ( ! empty( $wc_opts['title'] ) ) {
			$current['gateway_title'] = sanitize_text_field( (string) $wc_opts['title'] );
		}
		if ( isset( $wc_opts['description'] ) ) {
			$current['gateway_description'] = sanitize_textarea_field( (string) $wc_opts['description'] );
		}
		update_option( self::OPTION_KEY, $current, false );
	}

	public function register_gateway( $gateways ) {
		if ( class_exists( 'WC_Payment_Gateway' ) ) {
			$gateways[] = 'WC_Gateway_Rasadkhaneh_C2C';
		}
		return $gateways;
	}

	public function register_blocks_support() {
		if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
			return;
		}
		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			function ( $registry ) {
				if ( class_exists( 'Rasadkhaneh_C2C_Blocks_Support' ) ) {
					$registry->register( new Rasadkhaneh_C2C_Blocks_Support() );
				}
			}
		);
	}

	private function verify_admin_ajax() {
		check_ajax_referer( 'rasadkhaneh_admin', 'nonce' );
		if ( ! ( class_exists( 'Rasadkhaneh_Roles' ) ? Rasadkhaneh_Roles::can( 'rh_manage_settings' ) : current_user_can( 'manage_woocommerce' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'دسترسی غیرمجاز است.', 'rasadkhaneh' ) ), 403 );
		}
	}

	public function ajax_get_settings() {
		$this->verify_admin_ajax();
		wp_send_json_success(
			array(
				'settings' => self::get_settings(),
				'wcUrl'    => admin_url( 'admin.php?page=wc-settings&tab=checkout&section=' . self::GATEWAY_ID ),
			)
		);
	}

	public function ajax_save_settings() {
		$this->verify_admin_ajax();
		$raw_json = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$decoded  = is_string( $raw_json ) && '' !== $raw_json ? json_decode( $raw_json, true ) : array();
		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'داده تنظیمات نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}
		$saved = self::save_settings( $decoded );
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'settings',
				'action'       => 'c2c_settings_saved',
				'severity'     => 'warning',
				'object_type'  => 'settings',
				'object_label' => 'کارت‌به‌کارت',
				'summary'      => __( 'تنظیمات درگاه کارت‌به‌کارت و شماره کارت‌ها ذخیره شد', 'rasadkhaneh' ),
				'details'      => array( 'تعداد کارت‌ها' => is_array( $saved['cards'] ?? null ) ? count( $saved['cards'] ) : 0 ),
			) );
		}
		wp_send_json_success(
			array(
				'settings' => $saved,
				'message'  => __( 'تنظیمات کارت‌به‌کارت ذخیره شد.', 'rasadkhaneh' ),
			)
		);
	}

	/* ==================== Helpers ==================== */

	public static function to_en_digits( $str ) {
		$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
		$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		return str_replace( $fa, $en, (string) $str );
	}

	public static function format_card_number( $num ) {
		$digits = preg_replace( '/\D+/', '', self::to_en_digits( (string) $num ) );
		return trim( chunk_split( $digits, 4, '  ' ) );
	}

	/**
	 * Safely resolve the current order on the WooCommerce order-received endpoint.
	 */
	private static function get_current_thankyou_order() {
		if ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'order-received' ) ) {
			return null;
		}
		global $wp;
		$order_id = isset( $wp->query_vars['order-received'] ) ? absint( $wp->query_vars['order-received'] ) : 0;
		if ( ! $order_id ) {
			return null;
		}
		$order = wc_get_order( $order_id );
		if ( ! ( $order instanceof WC_Order ) ) {
			return null;
		}
		$owner = (int) $order->get_customer_id();
		$key   = $owner ? $order->get_order_key() : sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! hash_equals( (string) $order->get_order_key(), (string) $key ) ) {
			return null;
		}
		if ( $owner > 0 && get_current_user_id() !== $owner && ! current_user_can( 'manage_woocommerce' ) ) {
			return null;
		}
		return $order;
	}

	public function filter_order_received_title( $title, $endpoint = '' ) {
		$order = self::get_current_thankyou_order();
		if ( ! $order || ! self::is_order_eligible( $order ) ) {
			return $title;
		}
		$settings = self::get_settings();
		if ( empty( $settings['show_on_thankyou'] ) ) {
			return $title;
		}
		$state = self::get_order_receipt_state( $order );
		if ( 'awaiting_upload' === $state['status'] || 'rejected' === $state['status'] ) {
			return $settings['awaiting_page_title'] ?: __( 'تکمیل پرداخت کارت‌به‌کارت', 'rasadkhaneh' );
		}
		if ( 'pending' === $state['status'] ) {
			return $settings['pending_title'] ?: __( 'رسید شما ثبت شد و در دست بررسی است', 'rasadkhaneh' );
		}
		return $title;
	}

	public function filter_body_class( $classes ) {
		$order = self::get_current_thankyou_order();
		if ( ! $order || ! self::is_order_eligible( $order ) ) {
			return $classes;
		}
		$settings = self::get_settings();
		if ( empty( $settings['show_on_thankyou'] ) ) {
			return $classes;
		}
		$state = self::get_order_receipt_state( $order );
		if ( in_array( $state['status'], array( 'awaiting_upload', 'pending', 'rejected' ), true ) ) {
			$classes[] = 'rh-c2c-has-widget';
		}
		if ( ! empty( $settings['hide_details_before_upload'] ) && ( 'awaiting_upload' === $state['status'] || 'rejected' === $state['status'] ) ) {
			$classes[] = 'rh-c2c-awaiting-receipt';
		}
		return $classes;
	}

	public function filter_thankyou_text( $text, $order ) {
		if ( ! ( $order instanceof WC_Order ) || ! self::is_order_eligible( $order ) ) {
			return $text;
		}
		$settings = self::get_settings();
		if ( empty( $settings['show_on_thankyou'] ) ) {
			return $text;
		}
		$state = self::get_order_receipt_state( $order );
		if ( in_array( $state['status'], array( 'awaiting_upload', 'pending', 'rejected' ), true ) ) {
			return '';
		}
		return $text;
	}

	public static function render_bank_card_html( array $card ) {
		$bank   = ! empty( $card['bank_name'] ) ? $card['bank_name'] : __( 'کارت بانکی', 'rasadkhaneh' );
		$holder = ! empty( $card['holder_name'] ) ? $card['holder_name'] : '';
		$num    = ! empty( $card['card_number'] ) ? $card['card_number'] : '';
		$iban   = ! empty( $card['iban'] ) ? $card['iban'] : '';
		ob_start();
		?>
		<div class="rh-bank-card" dir="rtl">
			<div class="rh-bank-card-top">
				<div class="rh-bank-card-brand">
					<span class="rh-bank-card-dot" aria-hidden="true"></span>
					<span class="rh-bank-card-name"><?php echo esc_html( $bank ); ?></span>
				</div>
				<div class="rh-bank-card-chip-row" aria-hidden="true">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M8.5 16.5a5 5 0 0 1 0-9"/><path d="M12 19a8.5 8.5 0 0 1 0-14"/><path d="M15.5 21a12 12 0 0 1 0-18"/></svg>
					<span class="rh-bank-chip"></span>
				</div>
			</div>
			<?php if ( '' !== $num ) : ?>
				<div class="rh-bank-card-num-wrap">
					<code class="rh-bank-card-number" dir="ltr"><?php echo esc_html( self::format_card_number( $num ) ); ?></code>
				</div>
			<?php endif; ?>
			<div class="rh-bank-card-foot">
				<div class="rh-bank-holder-wrap">
					<span class="rh-bank-holder-lbl"><?php esc_html_e( 'به نام', 'rasadkhaneh' ); ?></span>
					<span class="rh-bank-holder-val"><?php echo esc_html( $holder ?: get_bloginfo( 'name' ) ); ?></span>
				</div>
				<?php if ( '' !== $num ) : ?>
					<button type="button" class="rh-c2c-copy-btn" data-rh-copy="<?php echo esc_attr( $num ); ?>"><?php esc_html_e( 'کپی شماره کارت', 'rasadkhaneh' ); ?></button>
				<?php endif; ?>
			</div>
			<?php if ( '' !== $iban ) : ?>
				<div class="rh-bank-iban-bar">
					<span dir="ltr"><?php echo esc_html( $iban ); ?></span>
					<button type="button" class="rh-c2c-copy-btn is-sm" data-rh-copy="<?php echo esc_attr( $iban ); ?>"><?php esc_html_e( 'کپی شبا', 'rasadkhaneh' ); ?></button>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public static function is_order_eligible( $order ) {
		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			return false;
		}
		$method   = (string) $order->get_payment_method();
		$settings = self::get_settings();
		$legacy   = Rasadkhaneh_Admin::instance()->get_saved_settings();

		if ( self::GATEWAY_ID === $method ) {
			return true;
		}
		if ( 'bacs' === $method && ( ! empty( $settings['show_on_bacs'] ) || ! empty( $legacy['tg_receipt_uploader'] ) ) ) {
			return true;
		}
		if ( ! empty( $legacy['tg_receipt_uploader'] ) && Rasadkhaneh_Telegram::order_accepts_receipts( $order ) ) {
			return true;
		}
		return false;
	}

	public static function get_effective_cards() {
		$settings = self::get_settings();
		$cards    = $settings['cards'];
		if ( ! empty( $cards ) ) {
			return $cards;
		}
		// Fallback to WooCommerce BACS accounts if store configured BACS but hasn't added cards in C2C yet.
		$bacs = get_option( 'woocommerce_bacs_accounts', array() );
		if ( is_array( $bacs ) ) {
			foreach ( $bacs as $acc ) {
				if ( ! is_array( $acc ) ) {
					continue;
				}
				$num  = preg_replace( '/\D+/', '', self::to_en_digits( (string) ( $acc['account_number'] ?? '' ) ) );
				$iban = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', self::to_en_digits( (string) ( $acc['iban'] ?? '' ) ) ) );
				if ( '' === $num && '' === $iban ) {
					continue;
				}
				$cards[] = array(
					'card_number' => $num,
					'holder_name' => sanitize_text_field( (string) ( $acc['account_name'] ?? '' ) ),
					'bank_name'   => sanitize_text_field( (string) ( $acc['bank_name'] ?? '' ) ),
					'iban'        => $iban,
				);
			}
		}
		return $cards;
	}

	public static function get_order_receipt_state( $order ) {
		$url       = Rasadkhaneh_Telegram::get_order_receipt_url( $order );
		$revision  = '' !== $url ? hash( 'sha256', $url ) : '';
		$record    = '' !== $revision ? Rasadkhaneh_Telegram::receipt_record( $order, $revision ) : array();
		$decision  = (string) ( $record['decision'] ?? '' );
		$rejected  = 'reject' === $decision || ( ! empty( $order->get_meta( '_rasadkhaneh_receipt_rejected', true ) ) && '' !== $revision && ( $record['hash'] ?? '' ) === $revision );
		$approved  = 'approve' === $decision || ( '' !== $url && $order->is_paid() );
		$accepts   = Rasadkhaneh_Telegram::order_accepts_receipts( $order );

		if ( $approved ) {
			$status = 'approved';
		} elseif ( $rejected ) {
			$status = 'rejected';
		} elseif ( '' !== $url ) {
			$status = 'pending';
		} elseif ( $accepts ) {
			$status = 'awaiting_upload';
		} else {
			$status = 'unavailable';
		}

		$can_upload = $accepts && ( 'awaiting_upload' === $status || 'rejected' === $status );

		return array(
			'status'       => $status,
			'canUpload'    => $can_upload,
			'receiptUrl'   => $url,
			'ref'          => (string) $order->get_meta( self::REF_META_KEY, true ),
			'cardLast4'    => (string) $order->get_meta( self::LAST4_META_KEY, true ),
			'rejectReason' => (string) $order->get_meta( self::REASON_META_KEY, true ),
		);
	}

	public static function enqueue_frontend_assets() {
		wp_enqueue_style(
			'rasadkhaneh-card-to-card',
			RASADKHANEH_URL . 'assets/css/card-to-card.css',
			array(),
			Rasadkhaneh_Admin::asset_version( 'assets/css/card-to-card.css' )
		);
		wp_enqueue_script(
			'rasadkhaneh-receipt-upload',
			RASADKHANEH_URL . 'assets/js/receipt-upload.js',
			array(),
			Rasadkhaneh_Admin::asset_version( 'assets/js/receipt-upload.js' ),
			true
		);
	}

	public function render_on_thankyou( $order_id ) {
		$settings = self::get_settings();
		$legacy   = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( empty( $settings['show_on_thankyou'] ) && empty( $legacy['tg_receipt_uploader'] ) ) {
			return;
		}
		$order = is_numeric( $order_id ) ? wc_get_order( $order_id ) : $order_id;
		$this->maybe_echo_widget( $order, 'thankyou' );
	}

	public function render_on_order_details( $order ) {
		if ( is_wc_endpoint_url( 'order-received' ) ) {
			return; // Already handled by woocommerce_before_thankyou / woocommerce_thankyou.
		}
		$settings = self::get_settings();
		$legacy   = Rasadkhaneh_Admin::instance()->get_saved_settings();
		if ( empty( $settings['show_on_myaccount'] ) && empty( $legacy['tg_receipt_uploader'] ) ) {
			return;
		}
		$this->maybe_echo_widget( $order, 'myaccount' );
	}

	private function maybe_echo_widget( $order, $context ) {
		if ( ! ( $order instanceof WC_Order ) ) {
			return;
		}
		$id = $order->get_id();
		if ( isset( $this->rendered_orders[ $id ] ) ) {
			return;
		}
		if ( ! self::is_order_eligible( $order ) ) {
			return;
		}
		$owner = (int) $order->get_customer_id();
		$key   = $owner ? $order->get_order_key() : sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! hash_equals( (string) $order->get_order_key(), (string) $key ) ) {
			return;
		}
		if ( $owner > 0 && get_current_user_id() !== $owner && ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$html = self::render_widget_html( $order, $context );
		if ( '' !== $html ) {
			$this->rendered_orders[ $id ] = true;
			self::enqueue_frontend_assets();
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Renders the complete Card-to-Card + Receipt Upload widget HTML.
	 */
	public static function render_widget_html( $order, $context = 'thankyou' ) {
		if ( ! self::is_order_eligible( $order ) ) {
			return '';
		}
		$state = self::get_order_receipt_state( $order );
		if ( 'unavailable' === $state['status'] ) {
			return '';
		}

		$settings      = self::get_settings();
		$main_settings = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$cards         = self::get_effective_cards();
		$id            = $order->get_id();
		$order_num     = $order->get_order_number();
		$total         = (float) $order->get_total();
		$currency      = function_exists( 'get_woocommerce_currency_symbol' )
			? trim( wp_strip_all_tags( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ) )
			: __( 'تومان', 'rasadkhaneh' );
		$amt_fmt       = number_format_i18n( $total ) . ' ' . $currency;
		$amt_raw       = (string) ( (int) round( $total ) );

		// Theme-native accent: only override if explicitly set in C2C settings (or tracking_accent fallback).
		$custom_accent = ! empty( $settings['accent_color'] )
			? sanitize_hex_color( $settings['accent_color'] )
			: ( ! empty( $main_settings['tracking_accent'] ) ? sanitize_hex_color( $main_settings['tracking_accent'] ) : '' );
		$inline_style  = $custom_accent ? ' style="--rh-custom-accent:' . esc_attr( $custom_accent ) . '"' : '';

		$awaiting_title  = $settings['awaiting_page_title'] ?: __( 'تکمیل پرداخت کارت‌به‌کارت', 'rasadkhaneh' );
		$pending_title   = $settings['pending_title'] ?: __( 'رسید شما ثبت شد و در دست بررسی است', 'rasadkhaneh' );
		$pending_message = $settings['pending_message'] ?: __( 'سفارش شما هنوز نهایی نشده است. پس از بررسی و تأیید واریز توسط فروشگاه، وضعیت سفارش به‌روزرسانی و پردازش آن آغاز خواهد شد.', 'rasadkhaneh' );

		$status_map = array(
			'awaiting_upload' => array( __( 'در انتظار واریز و ارسال فیش', 'rasadkhaneh' ), 'awaiting' ),
			'pending'         => array( __( 'رسید در دست بررسی است', 'rasadkhaneh' ), 'pending' ),
			'approved'        => array( __( 'واریز تأیید شد ✓', 'rasadkhaneh' ), 'approved' ),
			'rejected'        => array( __( 'فیش رد شد — نیاز به ارسال مجدد', 'rasadkhaneh' ), 'rejected' ),
		);
		list( $st_label, $st_tone ) = $status_map[ $state['status'] ] ?? array( '', '' );

		$deadline_txt = '';
		$deadline_hrs = (int) ( $settings['deadline_hours'] ?? 0 );
		if ( $deadline_hrs > 0 && 'awaiting_upload' === $state['status'] && $order->get_date_created() ) {
			$deadline_ts = $order->get_date_created()->getTimestamp() + ( $deadline_hrs * HOUR_IN_SECONDS );
			$remain      = $deadline_ts - time();
			if ( $remain > 0 ) {
				$h            = (int) floor( $remain / HOUR_IN_SECONDS );
				$m            = (int) floor( ( $remain % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
				$deadline_txt = sprintf(
					/* translators: 1: hours, 2: minutes */
					__( 'مهلت ارسال فیش: %1$s ساعت و %2$s دقیقه', 'rasadkhaneh' ),
					number_format_i18n( $h ),
					number_format_i18n( $m )
				);
			}
		}

		$ajax_url = admin_url( 'admin-ajax.php' );

		ob_start();
		?>
		<section class="rh-c2c-widget rh-c2c-ctx-<?php echo esc_attr( $context ); ?>" dir="rtl"<?php echo $inline_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> data-rh-c2c-widget data-awaiting-title="<?php echo esc_attr( $awaiting_title ); ?>" data-pending-title="<?php echo esc_attr( $pending_title ); ?>" data-pending-message="<?php echo esc_attr( $pending_message ); ?>">
			<div class="rh-c2c-head">
				<div class="rh-c2c-head-info">
					<span class="rh-c2c-icon" aria-hidden="true">
						<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/></svg>
					</span>
					<div>
						<h3><?php echo esc_html( $settings['gateway_title'] ); ?></h3>
						<?php if ( ! empty( $settings['instructions'] ) && $state['canUpload'] ) : ?>
							<p class="rh-c2c-sub"><?php echo esc_html( $settings['instructions'] ); ?></p>
						<?php endif; ?>
					</div>
				</div>
				<span class="rh-c2c-badge is-<?php echo esc_attr( $st_tone ); ?>" data-rh-c2c-badge><?php echo esc_html( $st_label ); ?></span>
			</div>

			<?php if ( 'rejected' === $state['status'] ) : ?>
				<div class="rh-c2c-alert is-rejected">
					<b><?php esc_html_e( 'فیش قبلی شما تأیید نشد.', 'rasadkhaneh' ); ?></b>
					<?php if ( '' !== $state['rejectReason'] ) : ?>
						<p><?php echo esc_html( __( 'علت رد: ', 'rasadkhaneh' ) . $state['rejectReason'] ); ?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'لطفاً تصویر واضح و معتبر از فیش واریزی مجدداً بارگذاری کنید.', 'rasadkhaneh' ); ?></p>
					<?php endif; ?>
				</div>
			<?php elseif ( 'approved' === $state['status'] ) : ?>
				<div class="rh-c2c-alert is-approved">
					<b><?php esc_html_e( 'پرداخت کارت‌به‌کارت شما تأیید شده است.', 'rasadkhaneh' ); ?></b>
					<p><?php esc_html_e( 'سفارش شما وارد مرحله پردازش و ارسال شده است.', 'rasadkhaneh' ); ?></p>
				</div>
			<?php elseif ( 'pending' === $state['status'] ) : ?>
				<div class="rh-c2c-alert is-pending">
					<b>⏳ <?php echo esc_html( $pending_title ); ?></b>
					<p>
						<?php echo esc_html( $pending_message ); ?>
						<?php if ( '' !== $state['ref'] ) : ?>
							<br><?php echo esc_html( __( 'کد پیگیری ثبت‌شده: ', 'rasadkhaneh' ) . $state['ref'] ); ?>
						<?php endif; ?>
						<?php if ( '' !== $state['cardLast4'] ) : ?>
							<?php echo esc_html( ' · ' . __( '۴ رقم آخر کارت: ', 'rasadkhaneh' ) . $state['cardLast4'] ); ?>
						<?php endif; ?>
					</p>
				</div>
			<?php endif; ?>

			<?php if ( $state['canUpload'] ) : ?>
				<div class="rh-c2c-pay-section" data-rh-c2c-pay-section>
					<!-- Equal-height 2-box layout: Amount Box + Bank Card(s) -->
					<div class="rh-c2c-top-grid<?php echo empty( $cards ) ? ' has-no-cards' : ''; ?>">
						<div class="rh-c2c-amount-box">
							<div class="rh-c2c-amt-top">
								<span class="rh-c2c-amt-lbl"><?php esc_html_e( 'مبلغ دقیق قابل واریز', 'rasadkhaneh' ); ?></span>
								<span class="rh-c2c-order-pill"><?php echo esc_html( sprintf( __( 'سفارش #%s', 'rasadkhaneh' ), $order_num ) ); ?></span>
							</div>
							<div class="rh-c2c-amt-center">
								<strong class="rh-c2c-amt-val"><?php echo esc_html( $amt_fmt ); ?></strong>
								<?php if ( '' !== $deadline_txt ) : ?>
									<span class="rh-c2c-deadline-inline">⏱ <?php echo esc_html( $deadline_txt ); ?></span>
								<?php endif; ?>
							</div>
							<div class="rh-c2c-amt-foot">
								<button type="button" class="rh-c2c-copy-btn" data-rh-copy="<?php echo esc_attr( $amt_raw ); ?>"><?php esc_html_e( 'کپی مبلغ', 'rasadkhaneh' ); ?></button>
							</div>
						</div>

						<?php if ( ! empty( $cards ) ) : ?>
							<?php foreach ( $cards as $card ) : ?>
								<?php echo self::render_bank_card_html( $card ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>

					<form class="rh-c2c-form" data-rh-receipt-form data-ajax-url="<?php echo esc_url( $ajax_url ); ?>" action="<?php echo esc_url( $ajax_url ); ?>" method="post" enctype="multipart/form-data" data-network-error="<?php esc_attr_e( 'ارسال انجام نشد. لطفاً دوباره تلاش کنید.', 'rasadkhaneh' ); ?>">
						<fieldset class="rh-c2c-fieldset">
							<input type="hidden" name="action" value="rasadkhaneh_upload_receipt">
							<input type="hidden" name="order_id" value="<?php echo esc_attr( $id ); ?>">
							<input type="hidden" name="order_key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
							<?php wp_nonce_field( 'rasadkhaneh_upload_receipt_' . $id, '_wpnonce', false ); ?>

							<div class="rh-c2c-dropzone" data-rh-dropzone>
								<input type="file" name="receipt" accept="image/jpeg,image/png,image/webp" class="rh-c2c-file-input" data-rh-file-input required>
								<div class="rh-c2c-drop-empty" data-rh-drop-empty>
									<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
									<b><?php esc_html_e( 'انتخاب یا رها کردن تصویر فیش واریزی', 'rasadkhaneh' ); ?></b>
									<span><?php esc_html_e( 'فرمت‌های مجاز: JPG، PNG یا WebP — حداکثر ۵ مگابایت', 'rasadkhaneh' ); ?></span>
								</div>
								<div class="rh-c2c-drop-preview" data-rh-drop-preview hidden>
									<div class="rh-c2c-preview-left">
										<img src="" alt="" data-rh-preview-img>
										<div class="rh-c2c-preview-meta">
											<b data-rh-file-name></b>
											<span data-rh-file-size></span>
										</div>
									</div>
									<button type="button" class="rh-c2c-change-btn" data-rh-clear-file><?php esc_html_e( 'تغییر تصویر', 'rasadkhaneh' ); ?></button>
								</div>
							</div>

							<?php if ( ! empty( $settings['show_ref_fields'] ) ) : ?>
								<div class="rh-c2c-fields">
									<div class="rh-c2c-field">
										<label><?php echo esc_html( ! empty( $settings['require_ref'] ) ? __( 'کد پیگیری بانکی *', 'rasadkhaneh' ) : __( 'کد پیگیری بانکی (اختیاری)', 'rasadkhaneh' ) ); ?></label>
										<input type="text" name="receipt_ref" dir="ltr" inputmode="numeric" maxlength="40" placeholder="مثلاً 1234567890" value="<?php echo esc_attr( $state['ref'] ); ?>" <?php echo ! empty( $settings['require_ref'] ) ? 'required' : ''; ?>>
									</div>
									<div class="rh-c2c-field">
										<label><?php esc_html_e( '۴ رقم آخر کارت شما (اختیاری)', 'rasadkhaneh' ); ?></label>
										<input type="text" name="receipt_card_last4" dir="ltr" inputmode="numeric" maxlength="4" placeholder="مثلاً 4821" value="<?php echo esc_attr( $state['cardLast4'] ); ?>">
									</div>
								</div>
							<?php endif; ?>

							<button type="submit" class="button alt wp-element-button rh-c2c-submit" data-rh-submit-btn>
								<?php esc_html_e( 'ارسال فیش واریزی', 'rasadkhaneh' ); ?>
							</button>
						</fieldset>
						<div class="rh-c2c-status" role="status" aria-live="polite"></div>
					</form>
				</div>
			<?php endif; ?>
		</section>
		<?php
		return (string) ob_get_clean();
	}
}

/* ==================== WooCommerce Payment Gateway ==================== */
if ( class_exists( 'WC_Payment_Gateway' ) ) {
	class WC_Gateway_Rasadkhaneh_C2C extends WC_Payment_Gateway {

		public function __construct() {
			$c2c                      = Rasadkhaneh_Card_To_Card::get_settings();
			$this->id                 = Rasadkhaneh_Card_To_Card::GATEWAY_ID;
			$this->has_fields         = false;
			$this->method_title       = __( 'کارت‌به‌کارت رصدخانه', 'rasadkhaneh' );
			$this->method_description = __( 'دریافت پرداخت کارت‌به‌کارت همراه با نمایش شماره کارت، آپلود فیش واریزی و بررسی سریع در رصدخانه.', 'rasadkhaneh' );
			$this->supports           = array( 'products' );

			$this->init_form_fields();
			$this->init_settings();

			$this->enabled     = ! empty( $c2c['enabled'] ) ? 'yes' : 'no';
			$this->title       = $c2c['gateway_title'] ?: $this->get_option( 'title', __( 'پرداخت کارت‌به‌کارت', 'rasadkhaneh' ) );
			$this->description = $c2c['gateway_description'] ?: $this->get_option( 'description', '' );

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		}

		public function init_form_fields() {
			$c2c_url = admin_url( 'admin.php?page=rasadkhaneh-orders#settings' );
			$this->form_fields = array(
				'enabled'     => array(
					'title'   => __( 'فعال‌سازی', 'rasadkhaneh' ),
					'type'    => 'checkbox',
					'label'   => __( 'فعال‌سازی درگاه پرداخت کارت‌به‌کارت رصدخانه', 'rasadkhaneh' ),
					'default' => 'no',
				),
				'title'       => array(
					'title'   => __( 'عنوان در تسویه‌حساب', 'rasadkhaneh' ),
					'type'    => 'text',
					'default' => __( 'پرداخت کارت‌به‌کارت', 'rasadkhaneh' ),
				),
				'description' => array(
					'title'       => __( 'توضیحات برای مشتری', 'rasadkhaneh' ),
					'type'        => 'textarea',
					'default'     => __( 'پس از ثبت سفارش، شماره کارت و فرم ارسال تصویر فیش واریزی برای شما نمایش داده می‌شود.', 'rasadkhaneh' ),
					'description' => sprintf(
						/* translators: %s: settings URL */
						__( 'برای مدیریت شماره کارت‌ها، مهلت واریز و تنظیمات آپلود فیش به <a href="%s">تنظیمات رصدخانه</a> بروید.', 'rasadkhaneh' ),
						esc_url( $c2c_url )
					),
				),
			);
		}

		public function payment_fields() {
			if ( $this->description ) {
				echo '<p class="rh-checkout-c2c-desc">' . esc_html( $this->description ) . '</p>';
			}
		}

		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! ( $order instanceof WC_Order ) ) {
				return array( 'result' => 'failure' );
			}

			$order->update_status( 'on-hold', __( 'در انتظار واریز کارت‌به‌کارت و بارگذاری فیش واریزی.', 'rasadkhaneh' ) );
			if ( function_exists( 'wc_reduce_stock_levels' ) ) {
				wc_reduce_stock_levels( $order_id );
			}
			if ( WC()->cart ) {
				WC()->cart->empty_cart();
			}

			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}
	}
}

/* ==================== WooCommerce Checkout Blocks Integration ==================== */
if ( class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
	class Rasadkhaneh_C2C_Blocks_Support extends \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {
		protected $name = Rasadkhaneh_Card_To_Card::GATEWAY_ID;

		public function initialize() {
			$this->settings = Rasadkhaneh_Card_To_Card::get_settings();
		}

		public function is_active() {
			return ! empty( $this->settings['enabled'] );
		}

		public function get_payment_method_script_handles() {
			wp_register_script(
				'rasadkhaneh-c2c-blocks',
				RASADKHANEH_URL . 'assets/js/c2c-blocks.js',
				array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
				Rasadkhaneh_Admin::asset_version( 'assets/js/c2c-blocks.js' ),
				true
			);
			return array( 'rasadkhaneh-c2c-blocks' );
		}

		public function get_payment_method_data() {
			return array(
				'title'       => $this->settings['gateway_title'] ?? __( 'پرداخت کارت‌به‌کارت', 'rasadkhaneh' ),
				'description' => $this->settings['gateway_description'] ?? '',
			);
		}
	}
}
