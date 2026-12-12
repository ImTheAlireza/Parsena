<?php
/**
 * Logistics Center & Multi-Provider Bridge for Rasadkhaneh.
 * Provides dispatch queue, single & batch barcode issuance across
 * Tapin, e-Tipax, Postex, Sorenapost, and Sandbox, plus Amadast shipping
 * method sync, printable daily handover manifest, live tracking monitor,
 * and shipping finance comparison.
 *
 * @package Rasadkhaneh
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rasadkhaneh_Logistics {

	private static $instance = null;
	const OPTION_KEY         = 'rasadkhaneh_logistics_settings';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_ajax_rasadkhaneh_logistics_dashboard', array( $this, 'ajax_dashboard' ) );
		add_action( 'wp_ajax_rasadkhaneh_logistics_issue', array( $this, 'ajax_issue_barcode' ) );
		add_action( 'wp_ajax_rasadkhaneh_logistics_track', array( $this, 'ajax_track_shipment' ) );
		add_action( 'wp_ajax_rasadkhaneh_logistics_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_rasadkhaneh_logistics_test_connection', array( $this, 'ajax_test_connection' ) );
		add_action( 'wp_ajax_rasadkhaneh_logistics_manifest_csv', array( $this, 'ajax_manifest_csv' ) );
	}

	private function verify( $cap = 'rh_manage_shipments' ) {
		$allowed = class_exists( 'Rasadkhaneh_Roles' )
			? Rasadkhaneh_Roles::can( $cap )
			: current_user_can( 'manage_woocommerce' );
		if ( ! $allowed ) {
			wp_send_json_error( array( 'message' => __( 'شما دسترسی لازم برای این عملیات لجستیکی را ندارید.', 'rasadkhaneh' ) ), 403 );
		}
		check_ajax_referer( 'rasadkhaneh_admin', 'nonce' );
	}

	public static function get_defaults() {
		return array(
			'enabled'                => 1,
			'provider'               => 'sandbox', // sandbox | tapin | tipax | postex | sorenapost
			'mode'                   => 'sandbox', // Sorenapost sub-mode: sandbox | direct_api | plugin_adapter
			'origin_city'            => 'تهران',
			// Sorenapost
			'api_base_url'           => 'https://gateway.post.ir/api',
			'api_username'           => '',
			'api_password'           => '',
			'api_token'              => '',
			'post_office_code'       => '',
			// Tapin
			'tapin_token'            => '',
			'tapin_shop_id'          => '',
			'tapin_box_id'           => 1,
			// e-Tipax
			'tipax_env'              => 'production', // production | sandbox
			'tipax_username'         => '',
			'tipax_password'         => '',
			'tipax_api_key'          => '',
			'tipax_pack_type'        => 20, // 10=Envelope, 20=Box
			'tipax_payment_type'     => 10, // 10=Credit, 20=Receiver COD, 30=COD, 40=Sender Cash
			// Postex
			'postex_env'             => 'production', // production | staging
			'postex_api_key'         => '',
			'postex_courier'         => 'IRAN_POST', // IRAN_POST | TIPAX | CHAPAR
			// Common
			'default_service'        => 'pishtaz', // pishtaz | sefareshi | tipax | chapar
			'default_weight_g'       => 500,
			'enable_insurance'       => 1,
			'enable_cod'             => 0,
			'auto_complete_on_issue' => 0,
			'notify_customer'        => 1,
		);
	}

	public static function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );
		$saved = is_array( $saved ) ? $saved : array();

		// Seamless backward-compatible migration for existing Sorenapost installations.
		if ( ! isset( $saved['provider'] ) && isset( $saved['mode'] ) ) {
			if ( in_array( (string) $saved['mode'], array( 'direct_api', 'plugin_adapter' ), true ) ) {
				$saved['provider'] = 'sorenapost';
			} else {
				$saved['provider'] = 'sandbox';
			}
		}

		$opts = wp_parse_args( $saved, self::get_defaults() );

		$valid_providers = array( 'sandbox', 'tapin', 'tipax', 'postex', 'sorenapost' );
		$valid_services  = array( 'pishtaz', 'sefareshi', 'tipax', 'chapar' );

		$opts['enabled']                = ! empty( $opts['enabled'] ) ? 1 : 0;
		$opts['provider']               = in_array( (string) $opts['provider'], $valid_providers, true ) ? (string) $opts['provider'] : 'sandbox';
		$opts['mode']                   = in_array( (string) $opts['mode'], array( 'sandbox', 'direct_api', 'plugin_adapter' ), true ) ? (string) $opts['mode'] : 'sandbox';
		$opts['origin_city']            = sanitize_text_field( (string) $opts['origin_city'] ) ?: 'تهران';

		// Sorenapost
		$opts['api_base_url']           = esc_url_raw( trim( (string) $opts['api_base_url'] ) ) ?: 'https://gateway.post.ir/api';
		$opts['api_username']           = sanitize_text_field( (string) $opts['api_username'] );
		$opts['api_password']           = sanitize_text_field( (string) $opts['api_password'] );
		$opts['api_token']              = sanitize_text_field( (string) $opts['api_token'] );
		$opts['post_office_code']       = sanitize_text_field( (string) $opts['post_office_code'] );

		// Tapin
		$opts['tapin_token']            = sanitize_text_field( (string) $opts['tapin_token'] );
		$opts['tapin_shop_id']          = sanitize_text_field( (string) $opts['tapin_shop_id'] );
		$opts['tapin_box_id']           = max( 1, min( 20, absint( $opts['tapin_box_id'] ) ) );

		// e-Tipax
		$opts['tipax_env']              = in_array( (string) $opts['tipax_env'], array( 'production', 'sandbox' ), true ) ? (string) $opts['tipax_env'] : 'production';
		$opts['tipax_username']         = sanitize_text_field( (string) $opts['tipax_username'] );
		$opts['tipax_password']         = sanitize_text_field( (string) $opts['tipax_password'] );
		$opts['tipax_api_key']          = sanitize_text_field( (string) $opts['tipax_api_key'] );
		$opts['tipax_pack_type']        = in_array( absint( $opts['tipax_pack_type'] ), array( 10, 20 ), true ) ? absint( $opts['tipax_pack_type'] ) : 20;
		$opts['tipax_payment_type']     = in_array( absint( $opts['tipax_payment_type'] ), array( 10, 20, 30, 40 ), true ) ? absint( $opts['tipax_payment_type'] ) : 10;

		// Postex
		$opts['postex_env']             = in_array( (string) $opts['postex_env'], array( 'production', 'staging' ), true ) ? (string) $opts['postex_env'] : 'production';
		$opts['postex_api_key']         = sanitize_text_field( (string) $opts['postex_api_key'] );
		$opts['postex_courier']         = in_array( strtoupper( (string) $opts['postex_courier'] ), array( 'IRAN_POST', 'TIPAX', 'CHAPAR' ), true )
			? strtoupper( (string) $opts['postex_courier'] )
			: 'IRAN_POST';

		// Common
		$opts['default_service']        = in_array( (string) $opts['default_service'], $valid_services, true ) ? (string) $opts['default_service'] : 'pishtaz';
		$opts['default_weight_g']       = max( 50, min( 30000, absint( $opts['default_weight_g'] ) ) );
		$opts['enable_insurance']       = ! empty( $opts['enable_insurance'] ) ? 1 : 0;
		$opts['enable_cod']             = ! empty( $opts['enable_cod'] ) ? 1 : 0;
		$opts['auto_complete_on_issue'] = ! empty( $opts['auto_complete_on_issue'] ) ? 1 : 0;
		$opts['notify_customer']        = ! empty( $opts['notify_customer'] ) ? 1 : 0;

		return $opts;
	}

	private static function build_safe_settings( $opts, $can_settings ) {
		$secret_keys   = array( 'api_password', 'api_token', 'tapin_token', 'tipax_password', 'tipax_api_key', 'postex_api_key' );
		$safe          = $opts;
		$secret_status = array();
		foreach ( $secret_keys as $sk ) {
			$secret_status[ $sk ] = $can_settings && '' !== (string) ( $opts[ $sk ] ?? '' );
			$safe[ $sk ]          = '';
		}
		return array(
			'settings'     => $safe,
			'secretStatus' => $secret_status,
		);
	}

	public static function detect_sorenapost_plugin() {
		$active = (array) get_option( 'active_plugins', array() );
		foreach ( $active as $plugin_file ) {
			if ( false !== stripos( (string) $plugin_file, 'surena' ) || false !== stripos( (string) $plugin_file, 'sorena' ) ) {
				return true;
			}
		}
		return class_exists( 'Surena_Post' ) || class_exists( 'SorenaPost' ) || function_exists( 'sorenapost_init' );
	}

	public static function get_server_ip() {
		$ip = ! empty( $_SERVER['SERVER_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_ADDR'] ) ) : '';
		if ( '' === $ip && function_exists( 'gethostname' ) ) {
			$resolved = @gethostbyname( gethostname() );
			if ( filter_var( $resolved, FILTER_VALIDATE_IP ) ) {
				$ip = $resolved;
			}
		}
		return $ip ?: 'نامشخص';
	}

	private function compute_order_weight_g( $order, $fallback_g = 500 ) {
		$total_g = 0;
		$unit    = strtolower( (string) get_option( 'woocommerce_weight_unit', 'g' ) );
		foreach ( $order->get_items() as $item ) {
			$product = is_callable( array( $item, 'get_product' ) ) ? $item->get_product() : false;
			if ( $product && $product->has_weight() ) {
				$w = (float) $product->get_weight();
				if ( 'kg' === $unit ) {
					$w *= 1000.0;
				}
				$total_g += (int) round( $w * max( 1, (int) $item->get_quantity() ) );
			}
		}
		return $total_g > 0 ? $total_g : max( 50, (int) $fallback_g );
	}

	/**
	 * Estimate shipping cost (Toman) based on weight, service, and order total.
	 */
	public function estimate_tariff( $weight_g, $service = 'pishtaz', $order_total = 0, $insurance = true ) {
		$weight_g = max( 50, (int) $weight_g );
		if ( 'tipax' === $service ) {
			$base   = 65000;
			$per_kg = 22000;
		} elseif ( 'chapar' === $service ) {
			$base   = 58000;
			$per_kg = 19500;
		} elseif ( 'sefareshi' === $service ) {
			$base   = 32000;
			$per_kg = 11000;
		} else {
			$base   = 48000;
			$per_kg = 16500;
		}
		$extra_kg = max( 0, (int) ceil( ( $weight_g - 500 ) / 1000 ) );
		$ins_fee  = $insurance ? (int) min( 45000, max( 4500, round( (float) $order_total * 0.002 ) ) ) : 0;
		$subtotal = $base + ( $extra_kg * $per_kg ) + $ins_fee;
		$total    = (int) round( $subtotal * 1.10 );

		return (int) apply_filters( 'rasadkhaneh_sorenapost_estimate_tariff', $total, $weight_g, $service, $order_total );
	}

	private function service_label( $service ) {
		$map = array(
			'pishtaz'   => 'پست پیشتاز',
			'sefareshi' => 'پست سفارشی',
			'tipax'     => 'تیپاکس',
			'chapar'    => 'چاپار',
		);
		return $map[ $service ] ?? 'پست پیشتاز';
	}

	/**
	 * Core Multi-Provider Bridge: Issue a postal/courier barcode for an order.
	 */
	public function bridge_issue_barcode( $order, $args = array() ) {
		$opts            = self::get_settings();
		$valid_providers = array( 'sandbox', 'tapin', 'tipax', 'postex', 'sorenapost' );
		$valid_services  = array( 'pishtaz', 'sefareshi', 'tipax', 'chapar' );

		$provider = in_array( (string) ( $args['provider'] ?? '' ), $valid_providers, true )
			? (string) $args['provider']
			: $opts['provider'];

		$service = in_array( (string) ( $args['service'] ?? '' ), $valid_services, true )
			? (string) $args['service']
			: $opts['default_service'];

		$weight_g  = max( 50, absint( $args['weight_g'] ?? $this->compute_order_weight_g( $order, $opts['default_weight_g'] ) ) );
		$insurance = isset( $args['insurance'] ) ? (bool) $args['insurance'] : (bool) $opts['enable_insurance'];
		$cod       = isset( $args['cod'] ) ? (bool) $args['cod'] : (bool) $opts['enable_cod'];
		$estimated = $this->estimate_tariff( $weight_g, $service, (float) $order->get_total(), $insurance );

		$driver_args = array(
			'weight_g'  => $weight_g,
			'service'   => $service,
			'insurance' => $insurance,
			'cod'       => $cod,
		);

		// 1. Tapin (Iran Post Virtual Counter API)
		if ( 'tapin' === $provider ) {
			if ( ! class_exists( 'Rasadkhaneh_Logistics_Providers' ) ) {
				return new WP_Error( 'driver_missing', __( 'درایور سرویس‌دهندگان لجستیک بارگذاری نشده است.', 'rasadkhaneh' ) );
			}
			$res = Rasadkhaneh_Logistics_Providers::tapin_issue_parcel( $order, $driver_args, $opts );
			if ( is_array( $res ) && empty( $res['cost'] ) ) {
				$res['cost'] = $estimated;
			}
			return $res;
		}

		// 2. e-Tipax (Tipax Official API v3)
		if ( 'tipax' === $provider ) {
			if ( ! class_exists( 'Rasadkhaneh_Logistics_Providers' ) ) {
				return new WP_Error( 'driver_missing', __( 'درایور سرویس‌دهندگان لجستیک بارگذاری نشده است.', 'rasadkhaneh' ) );
			}
			$res = Rasadkhaneh_Logistics_Providers::tipax_issue_parcel( $order, $driver_args, $opts );
			if ( is_array( $res ) && empty( $res['cost'] ) ) {
				$res['cost'] = $estimated;
			}
			return $res;
		}

		// 3. Postex (Multi-carrier REST API v1)
		if ( 'postex' === $provider ) {
			if ( ! class_exists( 'Rasadkhaneh_Logistics_Providers' ) ) {
				return new WP_Error( 'driver_missing', __( 'درایور سرویس‌دهندگان لجستیک بارگذاری نشده است.', 'rasadkhaneh' ) );
			}
			$res = Rasadkhaneh_Logistics_Providers::postex_issue_parcel( $order, $driver_args, $opts );
			if ( is_array( $res ) && empty( $res['cost'] ) ) {
				$res['cost'] = $estimated;
			}
			return $res;
		}

		// 4. Sorenapost (Direct Gateway API or Installed Plugin Adapter)
		if ( 'sorenapost' === $provider ) {
			$sub_mode = ( 'plugin_adapter' === $opts['mode'] ) ? 'plugin_adapter' : 'direct_api';

			if ( 'plugin_adapter' === $sub_mode ) {
				$custom = apply_filters( 'rasadkhaneh_sorenapost_plugin_issue', null, $order, $driver_args, $opts );
				if ( is_array( $custom ) && ! empty( $custom['barcode'] ) ) {
					$custom['provider'] = 'sorenapost';
					return $custom;
				}
				if ( ! self::detect_sorenapost_plugin() ) {
					return new WP_Error( 'plugin_missing', __( 'افزونه رسمی سورناپست روی سایت نصب/فعال نیست. برای تست، پل ارسال را روی «آزمایشی (Sandbox)» قرار دهید.', 'rasadkhaneh' ) );
				}
				foreach ( array( '_sorenapost_barcode', '_surena_post_barcode', '_post_barcode', '_tracking_code' ) as $mk ) {
					$existing = trim( (string) $order->get_meta( $mk, true ) );
					if ( '' !== $existing ) {
						return array(
							'barcode'      => $existing,
							'service'      => $service,
							'carrier'      => $this->service_label( $service ),
							'weight_g'     => $weight_g,
							'cost'         => $estimated,
							'provider'     => 'sorenapost',
							'mode'         => 'plugin_adapter',
							'tracking_url' => 'https://tracking.post.ir/?id=' . rawurlencode( $existing ),
							'label_url'    => '',
						);
					}
				}
				return new WP_Error( 'adapter_hook_needed', __( 'افزونه سورناپست شناسایی شد؛ برای صدور مستقیم از طریق افزونه، هوک rasadkhaneh_sorenapost_plugin_issue را متصل کنید یا از حالت اتصال مستقیم API استفاده نمایید.', 'rasadkhaneh' ) );
			}

			// Sorenapost Direct API
			if ( '' === $opts['api_username'] && '' === $opts['api_token'] ) {
				return new WP_Error( 'missing_credentials', __( 'نام کاربری یا توکن وب‌سرویس سورناپست در تنظیمات پل وارد نشده است.', 'rasadkhaneh' ) );
			}
			if ( class_exists( 'Rasadkhaneh_Logistics_Providers' ) ) {
				$recv = Rasadkhaneh_Logistics_Providers::extract_and_validate_receiver( $order, true );
				if ( is_wp_error( $recv ) ) {
					return $recv;
				}
			}

			$endpoint = trailingslashit( $opts['api_base_url'] ) . 'v1/parcels/issue';
			$endpoint = (string) apply_filters( 'rasadkhaneh_sorenapost_issue_endpoint', $endpoint, $opts, $order );

			$payload = apply_filters(
				'rasadkhaneh_sorenapost_issue_payload',
				array(
					'username'         => $opts['api_username'],
					'password'         => $opts['api_password'],
					'post_office_code' => $opts['post_office_code'],
					'order_id'         => (string) $order->get_id(),
					'order_number'     => (string) $order->get_order_number(),
					'service_type'     => ( 'sefareshi' === $service ) ? 'sefareshi' : 'pishtaz',
					'weight_gram'      => $weight_g,
					'parcel_value'     => (int) round( (float) $order->get_total() ),
					'insurance'        => $insurance ? 1 : 0,
					'cod'              => $cod ? 1 : 0,
					'receiver_name'    => trim( $order->get_formatted_shipping_full_name() ?: $order->get_formatted_billing_full_name() ),
					'receiver_mobile'  => (string) $order->get_billing_phone(),
					'receiver_state'   => (string) ( $order->get_shipping_state() ?: $order->get_billing_state() ),
					'receiver_city'    => (string) ( $order->get_shipping_city() ?: $order->get_billing_city() ),
					'receiver_address' => trim( (string) ( $order->get_shipping_address_1() ?: $order->get_billing_address_1() ) . ' ' . (string) ( $order->get_shipping_address_2() ?: $order->get_billing_address_2() ) ),
					'receiver_postal'  => (string) ( $order->get_shipping_postcode() ?: $order->get_billing_postcode() ),
				),
				$order,
				$opts
			);

			$headers = array( 'Content-Type' => 'application/json; charset=utf-8' );
			if ( '' !== $opts['api_token'] ) {
				$headers['Authorization'] = 'Bearer ' . $opts['api_token'];
			}

			$resp = wp_remote_post(
				$endpoint,
				array(
					'timeout' => 20,
					'headers' => $headers,
					'body'    => wp_json_encode( $payload, JSON_UNESCAPED_UNICODE ),
				)
			);
			if ( is_wp_error( $resp ) ) {
				return new WP_Error( 'http_error', sprintf( __( 'خطا در اتصال به وب‌سرویس سورناپست: %s', 'rasadkhaneh' ), $resp->get_error_message() ) );
			}
			$code    = (int) wp_remote_retrieve_response_code( $resp );
			$body    = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
			$barcode = '';
			if ( is_array( $body ) ) {
				$barcode = (string) ( $body['barcode'] ?? $body['tracking_code'] ?? ( $body['data']['barcode'] ?? ( $body['data']['tracking_code'] ?? '' ) ) );
			}
			if ( $code >= 400 || '' === trim( $barcode ) ) {
				$err_msg = is_array( $body ) ? (string) ( $body['message'] ?? $body['error'] ?? '' ) : '';
				return new WP_Error(
					'gateway_rejected',
					$err_msg ?: sprintf( __( 'پاسخ نامعتبر از وب‌سرویس سورناپست (کد %d). آدرس API و Whitelist IP را بررسی کنید.', 'rasadkhaneh' ), $code )
				);
			}
			$clean_code = preg_replace( '/\s+/', '', $barcode );
			return array(
				'barcode'      => $clean_code,
				'service'      => $service,
				'carrier'      => $this->service_label( $service ),
				'weight_g'     => $weight_g,
				'cost'         => (int) ( $body['cost'] ?? $body['price'] ?? ( $body['data']['cost'] ?? $estimated ) ),
				'provider'     => 'sorenapost',
				'mode'         => 'direct_api',
				'tracking_url' => 'https://tracking.post.ir/?id=' . rawurlencode( $clean_code ),
				'label_url'    => (string) ( $body['label_url'] ?? ( $body['data']['label_url'] ?? '' ) ),
			);
		}

		// 5. Sandbox / Simulation mode (generates valid-format test barcode)
		$oid_pad = str_pad( (string) ( $order->get_id() % 1000000 ), 6, '0', STR_PAD_LEFT );
		$ts_part = substr( (string) time(), -7 );
		$rnd     = str_pad( (string) wp_rand( 100000, 999999 ), 6, '0', STR_PAD_LEFT );
		if ( 'tipax' === $service ) {
			$barcode      = 'TPX' . substr( $oid_pad . $ts_part . $rnd, 0, 14 );
			$tracking_url = 'https://tipaxco.com/tracking?id=' . rawurlencode( $barcode );
		} else {
			$prefix       = ( 'sefareshi' === $service ) ? '16890' : '24890';
			$barcode      = substr( $prefix . $oid_pad . $ts_part . $rnd, 0, 24 );
			$tracking_url = 'https://tracking.post.ir/?id=' . rawurlencode( $barcode );
		}

		return array(
			'barcode'      => $barcode,
			'service'      => $service,
			'carrier'      => $this->service_label( $service ),
			'weight_g'     => $weight_g,
			'cost'         => $estimated,
			'provider'     => 'sandbox',
			'mode'         => 'sandbox',
			'tracking_url' => $tracking_url,
			'label_url'    => '',
		);
	}

	private function persist_issued_shipment( $order, $res, $opts ) {
		$shipments = Rasadkhaneh_API::get_order_shipments( $order );
		$now_str   = class_exists( 'Rasadkhaneh_Date' ) ? Rasadkhaneh_Date::format( time(), 'full' ) : current_time( 'Y-m-d H:i' );
		$provider  = (string) ( $res['provider'] ?? ( 'sandbox' === ( $res['mode'] ?? '' ) ? 'sandbox' : 'sorenapost' ) );
		$prov_lbl  = class_exists( 'Rasadkhaneh_Logistics_Providers' )
			? Rasadkhaneh_Logistics_Providers::get_provider_label( $provider )
			: $provider;

		$sh_id    = 'lg_' . substr( md5( $res['barcode'] . '|' . microtime( true ) ), 0, 8 );
		$note_txt = sprintf( __( 'صادرشده توسط پل %s', 'rasadkhaneh' ), $prov_lbl );

		$shipments[] = array(
			'id'          => $sh_id,
			'code'        => $res['barcode'],
			'carrier'     => $res['carrier'],
			'trackingUrl' => $res['tracking_url'] ?? '',
			'note'        => $note_txt,
			'items'       => array(),
			'createdAt'   => $now_str,
		);
		Rasadkhaneh_API::save_order_shipments( $order, $shipments );

		$meta = array(
			'barcode'           => $res['barcode'],
			'service'           => $res['service'],
			'carrier'           => $res['carrier'],
			'weight_g'          => (int) $res['weight_g'],
			'cost'              => (int) $res['cost'],
			'provider'          => $provider,
			'provider_order_id' => (string) ( $res['provider_order_id'] ?? '' ),
			'mode'              => (string) ( $res['mode'] ?? $provider ),
			'status'            => 'issued', // issued | in_transit | delivered | returned
			'status_label'      => 'بارکد صادر شد (آماده تحویل به حامل)',
			'issued_at'         => current_time( 'mysql' ),
			'issued_at_fa'      => $now_str,
			'last_checked'      => current_time( 'mysql' ),
			'tracking_url'      => (string) ( $res['tracking_url'] ?? '' ),
			'label_url'         => (string) ( $res['label_url'] ?? '' ),
		);
		$order->update_meta_data( '_rasadkhaneh_logistics', wp_json_encode( $meta, JSON_UNESCAPED_UNICODE ) );
		$order->save();

		$notify = ! empty( $opts['notify_customer'] );
		$order->add_order_note(
			sprintf(
				__( 'بارکد ارسال (%1$s) از طریق %2$s صادر شد: %3$s', 'rasadkhaneh' ),
				$res['carrier'],
				$prov_lbl,
				$res['barcode']
			),
			$notify ? 1 : 0,
			true
		);

		if ( ! empty( $opts['auto_complete_on_issue'] ) && 'completed' !== $order->get_status() ) {
			$order->update_status( 'completed', sprintf( __( 'تکمیل خودکار پس از صدور بارکد (%s)', 'rasadkhaneh' ), $prov_lbl ), true );
		}

		try {
			do_action( 'rasadkhaneh_tracking_saved', $order->get_id(), $res['barcode'], $res['carrier'], $order );
			if ( $notify && class_exists( 'Rasadkhaneh_Telegram' ) ) {
				Rasadkhaneh_Telegram::instance()->send_customer_sms(
					$order,
					'tracking',
					array(
						'code'         => $res['barcode'],
						'carrier'      => $res['carrier'],
						'tracking_url' => class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_tracking_url( $order ) : ( $res['tracking_url'] ?? '' ),
					)
				);
			}
		} catch ( \Throwable $e ) {
			// Do not fail issuance on downstream notification error.
		}

		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$ord_num = $order->get_order_number();
			Rasadkhaneh_Activity_Log::record(
				array(
					'category'     => 'shipments',
					'action'       => 'logistics_barcode_issued',
					'severity'     => 'success',
					'object_type'  => 'order',
					'object_id'    => (int) $order->get_id(),
					'object_label' => '#' . $ord_num,
					'summary'      => sprintf( __( 'بارکد %1$s برای سفارش #%2$s صادر شد (%3$s)', 'rasadkhaneh' ), $prov_lbl, $ord_num, $res['barcode'] ),
					'details'      => array(
						'پل ارسال'     => $prov_lbl,
						'سرویس'        => $res['carrier'],
						'بارکد'        => $res['barcode'],
						'وزن (گرم)'    => (int) $res['weight_g'],
						'تعرفه تخمینی' => number_format( (int) $res['cost'] ),
					),
				)
			);
		}

		return $meta;
	}

	public function ajax_dashboard() {
		$this->verify( 'rh_manage_shipments' );
		$opts   = self::get_settings();
		$search = sanitize_text_field( wp_unslash( $_POST['search'] ?? '' ) );
		$today  = current_time( 'Y-m-d' );

		$orders = wc_get_orders(
			array(
				'limit'   => 120,
				'orderby' => 'date',
				'order'   => 'DESC',
				'type'    => 'shop_order',
				'status'  => array( 'processing', 'on-hold', 'completed', 'pending' ),
			)
		);

		$queue     = array();
		$shipments = array();
		$finance   = array();

		$kpis = array(
			'queueCount'   => 0,
			'issuedToday'  => 0,
			'inTransit'    => 0,
			'delivered'    => 0,
			'totalShipped' => 0,
			'paidTotal'    => 0,
			'costTotal'    => 0,
		);

		foreach ( (array) $orders as $order ) {
			if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
				continue;
			}
			$oid      = (int) $order->get_id();
			$ord_num  = (string) $order->get_order_number();
			$customer = trim( $order->get_formatted_shipping_full_name() ?: $order->get_formatted_billing_full_name() );
			$phone    = (string) $order->get_billing_phone();
			$city     = (string) ( $order->get_shipping_city() ?: $order->get_billing_city() );
			$state    = (string) ( $order->get_shipping_state() ?: $order->get_billing_state() );
			$postcode = (string) ( $order->get_shipping_postcode() ?: $order->get_billing_postcode() );
			$status   = $order->get_status();
			$paid_shp = (float) $order->get_shipping_total();
			$weight_g = $this->compute_order_weight_g( $order, $opts['default_weight_g'] );

			$hint = class_exists( 'Rasadkhaneh_Logistics_Providers' )
				? Rasadkhaneh_Logistics_Providers::detect_order_shipping_hint( $order )
				: array(
					'method_title' => '—',
					'method_id'    => '',
					'service'      => $opts['default_service'],
					'courier_hint' => 'post',
					'is_amadast'   => false,
				);

			$row_service = ( 'pishtaz' !== $hint['service'] ) ? $hint['service'] : $opts['default_service'];
			$est_cost    = $this->estimate_tariff( $weight_g, $row_service, (float) $order->get_total(), (bool) $opts['enable_insurance'] );

			$ord_shipments = Rasadkhaneh_API::get_order_shipments( $order );
			$raw_logi      = $order->get_meta( '_rasadkhaneh_logistics', true );
			$logi          = is_string( $raw_logi ) && '' !== $raw_logi ? json_decode( $raw_logi, true ) : array();
			if ( ! is_array( $logi ) ) {
				$logi = array();
			}

			if ( '' !== $search ) {
				$hay = strtolower( $ord_num . ' ' . $customer . ' ' . $phone . ' ' . $city . ' ' . ( $ord_shipments[0]['code'] ?? '' ) . ' ' . $hint['method_title'] );
				if ( false === strpos( $hay, strtolower( $search ) ) ) {
					continue;
				}
			}

			$created = $order->get_date_created();
			$date_fa = $created && class_exists( 'Rasadkhaneh_Date' ) ? Rasadkhaneh_Date::format( $created->getTimestamp(), 'short', true ) : '';

			if ( empty( $ord_shipments ) ) {
				if ( in_array( $status, array( 'processing', 'on-hold' ), true ) ) {
					$kpis['queueCount']++;
					$queue[] = array(
						'id'             => $oid,
						'orderNumber'    => $ord_num,
						'customer'       => $customer ?: 'مهمان',
						'phone'          => $phone,
						'city'           => $city ?: '—',
						'state'          => $state,
						'postcode'       => $postcode,
						'status'         => $status,
						'date'           => $date_fa,
						'weightG'        => $weight_g,
						'service'        => $row_service,
						'shippingMethod' => $hint['method_title'],
						'isAmadast'      => ! empty( $hint['is_amadast'] ),
						'courierHint'    => $hint['courier_hint'],
						'paidShipping'   => (int) round( $paid_shp ),
						'estCost'        => $est_cost,
						'orderTotal'     => (int) round( (float) $order->get_total() ),
					);
				}
			} else {
				$first     = $ord_shipments[0];
				$l_status  = (string) ( $logi['status'] ?? ( 'completed' === $status ? 'in_transit' : 'issued' ) );
				$l_label   = (string) ( $logi['status_label'] ?? ( 'delivered' === $l_status ? 'تحویل گیرنده شد' : ( 'in_transit' === $l_status ? 'در حال ارسال در شبکه پستی' : 'بارکد صادر شد (آماده تحویل)' ) ) );
				$cost_val  = (int) ( $logi['cost'] ?? $est_cost );
				$issued_at = (string) ( $logi['issued_at'] ?? '' );
				$sh_prov   = (string) ( $logi['provider'] ?? ( in_array( (string) ( $logi['mode'] ?? '' ), array( 'tapin', 'tipax', 'postex', 'sandbox' ), true ) ? $logi['mode'] : 'manual' ) );
				$sh_p_lbl  = ( 'manual' === $sh_prov )
					? 'ثبت دستی'
					: ( class_exists( 'Rasadkhaneh_Logistics_Providers' ) ? Rasadkhaneh_Logistics_Providers::get_provider_label( $sh_prov ) : $sh_prov );

				$kpis['totalShipped']++;
				if ( '' !== $issued_at && 0 === strpos( $issued_at, $today ) ) {
					$kpis['issuedToday']++;
				}
				if ( 'delivered' === $l_status ) {
					$kpis['delivered']++;
				} else {
					$kpis['inTransit']++;
				}
				$kpis['paidTotal'] += (int) round( $paid_shp );
				$kpis['costTotal'] += $cost_val;

				$shipments[] = array(
					'id'            => $oid,
					'orderNumber'   => $ord_num,
					'customer'      => $customer ?: 'مهمان',
					'phone'         => $phone,
					'city'          => $city ?: '—',
					'postcode'      => $postcode,
					'barcode'       => (string) ( $first['code'] ?? '' ),
					'carrier'       => (string) ( $first['carrier'] ?? 'پست پیشتاز' ),
					'trackingUrl'   => (string) ( $first['trackingUrl'] ?? ( $logi['tracking_url'] ?? '' ) ),
					'labelUrl'      => (string) ( $logi['label_url'] ?? '' ),
					'provider'      => $sh_prov,
					'providerLabel' => $sh_p_lbl,
					'weightG'       => (int) ( $logi['weight_g'] ?? $weight_g ),
					'cost'          => $cost_val,
					'paidShipping'  => (int) round( $paid_shp ),
					'status'        => $l_status,
					'statusLabel'   => $l_label,
					'issuedAt'      => (string) ( $logi['issued_at_fa'] ?? ( $first['createdAt'] ?? $date_fa ) ),
					'mode'          => (string) ( $logi['mode'] ?? 'manual' ),
				);

				$finance[] = array(
					'id'           => $oid,
					'orderNumber'  => $ord_num,
					'customer'     => $customer ?: 'مهمان',
					'city'         => $city ?: '—',
					'carrier'      => (string) ( $first['carrier'] ?? 'پست پیشتاز' ),
					'weightG'      => (int) ( $logi['weight_g'] ?? $weight_g ),
					'paidShipping' => (int) round( $paid_shp ),
					'actualCost'   => $cost_val,
					'diff'         => (int) round( $paid_shp ) - $cost_val,
				);
			}
		}

		$can_settings = class_exists( 'Rasadkhaneh_Roles' )
			? Rasadkhaneh_Roles::can( 'rh_manage_settings' )
			: current_user_can( 'manage_options' );

		$safe_bundle = self::build_safe_settings( $opts, $can_settings );
		$installed   = class_exists( 'Rasadkhaneh_Logistics_Providers' )
			? Rasadkhaneh_Logistics_Providers::detect_installed_plugins()
			: array( 'sorenapost' => self::detect_sorenapost_plugin() );

		wp_send_json_success(
			array(
				'kpis'             => $kpis,
				'queue'            => $queue,
				'shipments'        => $shipments,
				'finance'          => $finance,
				'settings'         => $safe_bundle['settings'],
				'secretStatus'     => $safe_bundle['secretStatus'],
				'canSettings'      => $can_settings,
				'serverIp'         => self::get_server_ip(),
				'pluginDetected'   => self::detect_sorenapost_plugin(),
				'installedPlugins' => $installed,
			)
		);
	}

	public function ajax_issue_barcode() {
		$this->verify( 'rh_manage_shipments' );
		$opts = self::get_settings();

		$raw_items = wp_unslash( $_POST['items'] ?? '' );
		$entries   = array();
		if ( is_string( $raw_items ) && '' !== $raw_items ) {
			$dec = json_decode( $raw_items, true );
			if ( is_array( $dec ) ) {
				$entries = $dec;
			}
		}
		if ( empty( $entries ) && ! empty( $_POST['order_id'] ) ) {
			$entries[] = array(
				'order_id' => absint( $_POST['order_id'] ),
				'weight_g' => absint( $_POST['weight_g'] ?? 0 ),
				'service'  => sanitize_key( wp_unslash( $_POST['service'] ?? '' ) ),
				'provider' => sanitize_key( wp_unslash( $_POST['provider'] ?? '' ) ),
				'force'    => ! empty( $_POST['force'] ) ? 1 : 0,
			);
		}
		if ( empty( $entries ) ) {
			wp_send_json_error( array( 'message' => __( 'هیچ سفارشی برای صدور بارکد انتخاب نشده است.', 'rasadkhaneh' ) ), 400 );
		}

		$issued       = array();
		$errors       = array();
		$error_groups = array();

		foreach ( array_slice( $entries, 0, 30 ) as $entry ) {
			$oid   = absint( $entry['order_id'] ?? 0 );
			$order = $oid ? wc_get_order( $oid ) : false;
			if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
				$msg                    = __( 'سفارش یافت نشد.', 'rasadkhaneh' );
				$errors[]               = '#' . $oid . ': ' . $msg;
				$error_groups[ $msg ][] = '#' . $oid;
				continue;
			}
			$force_reissue = ! empty( $entry['force'] ) || ! empty( $_POST['force'] );
			$existing_ships = class_exists( 'Rasadkhaneh_API' ) ? Rasadkhaneh_API::get_order_shipments( $order ) : array();
			$existing_code  = ( ! empty( $existing_ships ) && ! empty( $existing_ships[0]['code'] ) )
				? (string) $existing_ships[0]['code']
				: trim( (string) $order->get_meta( '_rasadkhaneh_tracking_code', true ) );
			if ( '' !== $existing_code && ! $force_reissue ) {
				$msg                    = sprintf( __( 'قبلاً بارکد (%s) برای این سفارش ثبت شده است.', 'rasadkhaneh' ), $existing_code );
				$ord_lbl                = '#' . $order->get_order_number();
				$errors[]               = $ord_lbl . ': ' . $msg;
				$error_groups[ $msg ][] = $ord_lbl;
				continue;
			}
			$res = $this->bridge_issue_barcode(
				$order,
				array(
					'weight_g' => absint( $entry['weight_g'] ?? 0 ) ?: $this->compute_order_weight_g( $order, $opts['default_weight_g'] ),
					'service'  => sanitize_key( (string) ( $entry['service'] ?? $opts['default_service'] ) ),
					'provider' => sanitize_key( (string) ( $entry['provider'] ?? '' ) ),
				)
			);
			if ( is_wp_error( $res ) ) {
				$msg                    = trim( (string) $res->get_error_message() );
				$ord_lbl                = '#' . $order->get_order_number();
				$errors[]               = $ord_lbl . ': ' . $msg;
				$error_groups[ $msg ][] = $ord_lbl;
				continue;
			}
			$meta     = $this->persist_issued_shipment( $order, $res, $opts );
			$issued[] = array(
				'orderId'     => $oid,
				'orderNumber' => $order->get_order_number(),
				'barcode'     => $res['barcode'],
				'carrier'     => $res['carrier'],
				'provider'    => $res['provider'] ?? $opts['provider'],
				'meta'        => $meta,
			);
		}

		if ( empty( $issued ) && ! empty( $errors ) ) {
			$lines = array();
			foreach ( $error_groups as $err_msg => $order_labels ) {
				$cnt = count( $order_labels );
				if ( 1 === $cnt ) {
					$lines[] = $order_labels[0] . ': ' . $err_msg;
				} else {
					$preview = implode( '، ', array_slice( $order_labels, 0, 3 ) );
					$more    = $cnt > 3 ? sprintf( __( ' و %d سفارش دیگر', 'rasadkhaneh' ), $cnt - 3 ) : '';
					$lines[] = sprintf( __( '%1$d سفارش (%2$s%3$s): %4$s', 'rasadkhaneh' ), $cnt, $preview, $more, $err_msg );
				}
			}
			if ( count( $lines ) > 3 ) {
				$extra   = count( $lines ) - 3;
				$lines   = array_slice( $lines, 0, 3 );
				$lines[] = sprintf( __( 'و %d خطای دیگر…', 'rasadkhaneh' ), $extra );
			}
			wp_send_json_error( array( 'message' => implode( "\n", $lines ) ), 400 );
		}

		wp_send_json_success(
			array(
				'issued'  => $issued,
				'errors'  => $errors,
				'message' => count( $issued ) === 1
					? sprintf( __( 'بارکد ارسال سفارش #%1$s صادر شد: %2$s', 'rasadkhaneh' ), $issued[0]['orderNumber'], $issued[0]['barcode'] )
					: sprintf( __( 'بارکد ارسال برای %d سفارش با موفقیت صادر شد.', 'rasadkhaneh' ), count( $issued ) ),
			)
		);
	}

	public function ajax_track_shipment() {
		$this->verify( 'rh_manage_shipments' );
		$oid   = absint( $_POST['order_id'] ?? 0 );
		$order = $oid ? wc_get_order( $oid ) : false;
		if ( ! ( $order instanceof WC_Order ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}
		$opts     = self::get_settings();
		$raw_logi = $order->get_meta( '_rasadkhaneh_logistics', true );
		$logi     = is_string( $raw_logi ) && '' !== $raw_logi ? json_decode( $raw_logi, true ) : array();
		if ( ! is_array( $logi ) ) {
			$logi = array();
		}

		// Determine which provider originally issued this shipment.
		$ship_provider = (string) ( $logi['provider'] ?? '' );
		if ( '' === $ship_provider ) {
			$mode_hint     = (string) ( $logi['mode'] ?? '' );
			$ship_provider = in_array( $mode_hint, array( 'tapin', 'tipax', 'postex', 'sandbox', 'sorenapost' ), true )
				? $mode_hint
				: $opts['provider'];
		}

		if ( 'tapin' === $ship_provider && class_exists( 'Rasadkhaneh_Logistics_Providers' ) ) {
			$tr = Rasadkhaneh_Logistics_Providers::tapin_track_parcel( $order, $logi, $opts );
			if ( is_wp_error( $tr ) ) {
				wp_send_json_error( array( 'message' => $tr->get_error_message() ), 400 );
			}
			$logi['status']       = $tr['status'];
			$logi['status_label'] = $tr['status_label'];
		} elseif ( 'tipax' === $ship_provider && class_exists( 'Rasadkhaneh_Logistics_Providers' ) ) {
			$tr = Rasadkhaneh_Logistics_Providers::tipax_track_parcel( $order, $logi, $opts );
			if ( is_wp_error( $tr ) ) {
				wp_send_json_error( array( 'message' => $tr->get_error_message() ), 400 );
			}
			$logi['status']       = $tr['status'];
			$logi['status_label'] = $tr['status_label'];
		} elseif ( 'postex' === $ship_provider && class_exists( 'Rasadkhaneh_Logistics_Providers' ) ) {
			$tr = Rasadkhaneh_Logistics_Providers::postex_track_parcel( $order, $logi, $opts );
			if ( is_wp_error( $tr ) ) {
				wp_send_json_error( array( 'message' => $tr->get_error_message() ), 400 );
			}
			$logi['status']       = $tr['status'];
			$logi['status_label'] = $tr['status_label'];
		} elseif ( 'sandbox' === $ship_provider ) {
			$cur      = (string) ( $logi['status'] ?? 'issued' );
			$next_map = array(
				'issued'     => array( 'in_transit', 'تحویل به مرکز مبادلات — در مسیر مقصد' ),
				'in_transit' => array( 'delivered', 'تحویل به گیرنده با موفقیت انجام شد' ),
				'delivered'  => array( 'delivered', 'تحویل به گیرنده با موفقیت انجام شد' ),
			);
			$pair                 = $next_map[ $cur ] ?? array( 'in_transit', 'در مسیر شبکه ارسال' );
			$logi['status']       = $pair[0];
			$logi['status_label'] = $pair[1];
		} else {
			$logi['status_label'] = (string) apply_filters( 'rasadkhaneh_sorenapost_track_label', $logi['status_label'] ?? 'در حال ارسال در شبکه پستی', $order, $opts );
		}

		$logi['last_checked'] = current_time( 'mysql' );
		$order->update_meta_data( '_rasadkhaneh_logistics', wp_json_encode( $logi, JSON_UNESCAPED_UNICODE ) );
		$order->save();

		wp_send_json_success(
			array(
				'status'      => $logi['status'] ?? 'in_transit',
				'statusLabel' => $logi['status_label'] ?? '',
				'message'     => sprintf( __( 'وضعیت مرسوله سفارش #%1$s به‌روز شد: %2$s', 'rasadkhaneh' ), $order->get_order_number(), $logi['status_label'] ?? '' ),
			)
		);
	}

	public function ajax_save_settings() {
		$this->verify( 'rh_manage_settings' );
		$cur = self::get_settings();

		$keep_or_set = function ( $key ) use ( $cur ) {
			return ( isset( $_POST[ $key ] ) && '' !== trim( (string) $_POST[ $key ] ) )
				? sanitize_text_field( wp_unslash( $_POST[ $key ] ) )
				: $cur[ $key ];
		};

		$provider = sanitize_key( wp_unslash( $_POST['provider'] ?? $cur['provider'] ) );
		if ( ! in_array( $provider, array( 'sandbox', 'tapin', 'tipax', 'postex', 'sorenapost' ), true ) ) {
			$provider = $cur['provider'];
		}

		$updated = array(
			'enabled'                => ! empty( $_POST['enabled'] ) && '0' !== (string) $_POST['enabled'] ? 1 : 0,
			'provider'               => $provider,
			'mode'                   => sanitize_key( wp_unslash( $_POST['mode'] ?? $cur['mode'] ) ),
			'origin_city'            => sanitize_text_field( wp_unslash( $_POST['origin_city'] ?? $cur['origin_city'] ) ) ?: 'تهران',
			// Sorenapost
			'api_base_url'           => esc_url_raw( wp_unslash( $_POST['api_base_url'] ?? $cur['api_base_url'] ) ),
			'api_username'           => sanitize_text_field( wp_unslash( $_POST['api_username'] ?? $cur['api_username'] ) ),
			'api_password'           => $keep_or_set( 'api_password' ),
			'api_token'              => $keep_or_set( 'api_token' ),
			'post_office_code'       => sanitize_text_field( wp_unslash( $_POST['post_office_code'] ?? $cur['post_office_code'] ) ),
			// Tapin
			'tapin_token'            => $keep_or_set( 'tapin_token' ),
			'tapin_shop_id'          => sanitize_text_field( wp_unslash( $_POST['tapin_shop_id'] ?? $cur['tapin_shop_id'] ) ),
			'tapin_box_id'           => max( 1, absint( $_POST['tapin_box_id'] ?? $cur['tapin_box_id'] ) ),
			// e-Tipax
			'tipax_env'              => sanitize_key( wp_unslash( $_POST['tipax_env'] ?? $cur['tipax_env'] ) ),
			'tipax_username'         => sanitize_text_field( wp_unslash( $_POST['tipax_username'] ?? $cur['tipax_username'] ) ),
			'tipax_password'         => $keep_or_set( 'tipax_password' ),
			'tipax_api_key'          => $keep_or_set( 'tipax_api_key' ),
			'tipax_pack_type'        => absint( $_POST['tipax_pack_type'] ?? $cur['tipax_pack_type'] ),
			'tipax_payment_type'     => absint( $_POST['tipax_payment_type'] ?? $cur['tipax_payment_type'] ),
			// Postex
			'postex_env'             => sanitize_key( wp_unslash( $_POST['postex_env'] ?? $cur['postex_env'] ) ),
			'postex_api_key'         => $keep_or_set( 'postex_api_key' ),
			'postex_courier'         => strtoupper( sanitize_text_field( wp_unslash( $_POST['postex_courier'] ?? $cur['postex_courier'] ) ) ),
			// Common
			'default_service'        => sanitize_key( wp_unslash( $_POST['default_service'] ?? $cur['default_service'] ) ),
			'default_weight_g'       => max( 50, absint( $_POST['default_weight_g'] ?? $cur['default_weight_g'] ) ),
			'enable_insurance'       => ! empty( $_POST['enable_insurance'] ) && '0' !== (string) $_POST['enable_insurance'] ? 1 : 0,
			'enable_cod'             => ! empty( $_POST['enable_cod'] ) && '0' !== (string) $_POST['enable_cod'] ? 1 : 0,
			'auto_complete_on_issue' => ! empty( $_POST['auto_complete_on_issue'] ) && '0' !== (string) $_POST['auto_complete_on_issue'] ? 1 : 0,
			'notify_customer'        => ! empty( $_POST['notify_customer'] ) && '0' !== (string) $_POST['notify_customer'] ? 1 : 0,
		);

		update_option( self::OPTION_KEY, $updated, false );
		$fresh       = self::get_settings();
		$safe_bundle = self::build_safe_settings( $fresh, true );
		$prov_lbl    = class_exists( 'Rasadkhaneh_Logistics_Providers' )
			? Rasadkhaneh_Logistics_Providers::get_provider_label( $fresh['provider'] )
			: $fresh['provider'];

		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			Rasadkhaneh_Activity_Log::record(
				array(
					'category'     => 'settings',
					'action'       => 'logistics_settings_saved',
					'severity'     => 'info',
					'object_type'  => 'settings',
					'object_label' => 'مرکز لجستیک',
					'summary'      => sprintf( 'تنظیمات مرکز لجستیک ذخیره شد (پل فعال: %s)', $prov_lbl ),
					'details'      => array(
						'پل ارسال فعال' => $prov_lbl,
						'شهر مبدأ'      => $fresh['origin_city'],
						'سرویس پیش‌فرض' => $fresh['default_service'],
						'وزن پیش‌فرض'   => $fresh['default_weight_g'] . ' گرم',
					),
				)
			);
		}

		wp_send_json_success(
			array(
				'settings'     => $safe_bundle['settings'],
				'secretStatus' => $safe_bundle['secretStatus'],
				'message'      => sprintf( __( 'تنظیمات مرکز لجستیک (%s) ذخیره شد.', 'rasadkhaneh' ), $prov_lbl ),
			)
		);
	}

	public function ajax_test_connection() {
		$this->verify( 'rh_manage_settings' );
		$opts     = self::get_settings();
		$provider = $opts['provider'];

		if ( 'sandbox' === $provider ) {
			wp_send_json_success(
				array(
					'message' => __( 'حالت آزمایشی (Sandbox) فعال است؛ صدور بارکد تستی، مانیفست و رهگیری بدون نیاز به وب‌سرویس آماده تست هستند.', 'rasadkhaneh' ),
				)
			);
		}

		if ( 'tapin' === $provider && class_exists( 'Rasadkhaneh_Logistics_Providers' ) ) {
			$res = Rasadkhaneh_Logistics_Providers::tapin_test_connection( $opts );
			if ( is_wp_error( $res ) ) {
				wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
			}
			wp_send_json_success( $res );
		}

		if ( 'tipax' === $provider && class_exists( 'Rasadkhaneh_Logistics_Providers' ) ) {
			$res = Rasadkhaneh_Logistics_Providers::tipax_test_connection( $opts );
			if ( is_wp_error( $res ) ) {
				wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
			}
			wp_send_json_success( $res );
		}

		if ( 'postex' === $provider && class_exists( 'Rasadkhaneh_Logistics_Providers' ) ) {
			$res = Rasadkhaneh_Logistics_Providers::postex_test_connection( $opts );
			if ( is_wp_error( $res ) ) {
				wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
			}
			wp_send_json_success( $res );
		}

		// Sorenapost
		if ( 'plugin_adapter' === $opts['mode'] ) {
			if ( self::detect_sorenapost_plugin() ) {
				wp_send_json_success( array( 'message' => __( 'افزونه سورناپست روی وردپرس شناسایی شد و آماده همکاری است.', 'rasadkhaneh' ) ) );
			}
			wp_send_json_error( array( 'message' => __( 'افزونه سورناپست در لیست افزونه‌های فعال وردپرس یافت نشد.', 'rasadkhaneh' ) ), 400 );
		}

		$resp = wp_remote_head(
			$opts['api_base_url'],
			array(
				'timeout'   => 10,
				'sslverify' => true,
			)
		);
		if ( is_wp_error( $resp ) ) {
			wp_send_json_error( array( 'message' => sprintf( __( 'عدم دسترسی به آدرس گیت‌وی سورناپست: %s', 'rasadkhaneh' ), $resp->get_error_message() ) ), 400 );
		}
		$code = (int) wp_remote_retrieve_response_code( $resp );
		wp_send_json_success(
			array(
				'message' => sprintf( __( 'پاسخ شبکه از گیت‌وی سورناپست دریافت شد (HTTP %1$d). اطمینان حاصل کنید IP سرور شما (%2$s) در پست Whitelist شده باشد.', 'rasadkhaneh' ), $code, self::get_server_ip() ),
			)
		);
	}

	public function ajax_manifest_csv() {
		$this->verify( 'rh_manage_shipments' );
		$orders = wc_get_orders(
			array(
				'limit'   => 150,
				'orderby' => 'date',
				'order'   => 'DESC',
				'type'    => 'shop_order',
				'status'  => array( 'processing', 'on-hold', 'completed' ),
			)
		);

		$lines   = array();
		$lines[] = array( 'ردیف', 'شماره سفارش', 'گیرنده', 'موبایل', 'شهر مقصد', 'کد پستی', 'پل ارسال', 'سرویس', 'بارکد رهگیری', 'وزن (گرم)', 'تعرفه', 'تاریخ صدور' );
		$n       = 0;
		foreach ( (array) $orders as $order ) {
			if ( ! ( $order instanceof WC_Order ) ) {
				continue;
			}
			$shs = Rasadkhaneh_API::get_order_shipments( $order );
			if ( empty( $shs ) ) {
				continue;
			}
			$n++;
			$first    = $shs[0];
			$raw_logi = $order->get_meta( '_rasadkhaneh_logistics', true );
			$logi     = is_string( $raw_logi ) && '' !== $raw_logi ? json_decode( $raw_logi, true ) : array();
			$prov     = (string) ( $logi['provider'] ?? 'manual' );
			$prov_lbl = ( 'manual' === $prov )
				? 'ثبت دستی'
				: ( class_exists( 'Rasadkhaneh_Logistics_Providers' ) ? Rasadkhaneh_Logistics_Providers::get_provider_label( $prov ) : $prov );

			$lines[] = array(
				$n,
				'#' . $order->get_order_number(),
				trim( $order->get_formatted_shipping_full_name() ?: $order->get_formatted_billing_full_name() ),
				(string) $order->get_billing_phone(),
				(string) ( $order->get_shipping_city() ?: $order->get_billing_city() ),
				(string) ( $order->get_shipping_postcode() ?: $order->get_billing_postcode() ),
				$prov_lbl,
				(string) ( $first['carrier'] ?? 'پست پیشتاز' ),
				"'" . (string) ( $first['code'] ?? '' ),
				(int) ( $logi['weight_g'] ?? 500 ),
				(int) ( $logi['cost'] ?? 0 ),
				(string) ( $logi['issued_at_fa'] ?? ( $first['createdAt'] ?? '' ) ),
			);
		}

		$fh = fopen( 'php://temp', 'r+' );
		fwrite( $fh, "\xEF\xBB\xBF" );
		foreach ( $lines as $row ) {
			fputcsv( $fh, $row );
		}
		rewind( $fh );
		$csv = stream_get_contents( $fh );
		fclose( $fh );

		wp_send_json_success(
			array(
				'csv'      => $csv,
				'filename' => 'rasadkhaneh-manifest-' . current_time( 'Y-m-d' ) . '.csv',
			)
		);
	}
}
