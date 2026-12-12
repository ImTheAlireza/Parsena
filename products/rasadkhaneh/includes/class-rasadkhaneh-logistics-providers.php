<?php
/**
 * Multi-Provider Logistics Drivers for Rasadkhaneh.
 *
 * Implements verified REST/JSON integrations for:
 * - Sandbox (local 24-digit test mode)
 * - Tapin (Iran Post Virtual Counter — api.tapin.ir/api/v2/public/*)
 * - e-Tipax (Tipax Official API v3 — omapi.tipax.ir / omtestapi.tipax.ir)
 * - Postex (Postex REST API v1 — api.postex.ir / staging.api.postex.ir)
 * - Sorenapost (Direct Gateway API / Plugin Adapter)
 * Plus Amadast / WooCommerce shipping method detection & Persian city normalization.
 *
 * @package Rasadkhaneh
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rasadkhaneh_Logistics_Providers {

	const CITY_CACHE_TTL  = 604800; // 7 days.
	const TOKEN_CACHE_TTL = 2700;   // 45 minutes.

	/**
	 * Normalize Persian text for reliable city/province matching.
	 *
	 * @param string $str Raw string.
	 * @return string
	 */
	public static function normalize_fa( $str ) {
		$s = trim( (string) $str );
		if ( '' === $s ) {
			return '';
		}
		$map = array(
			'ي' => 'ی',
			'ك' => 'ک',
			'ة' => 'ه',
			'ۀ' => 'ه',
			'أ' => 'ا',
			'إ' => 'ا',
			'آ' => 'ا',
			'‌' => ' ',
			'ـ' => '',
		);
		$s   = strtr( $s, $map );
		$s   = preg_replace( '/\s+/u', ' ', $s );
		$s   = preg_replace( '/^(استان|شهرستان|شهر)\s+/u', '', $s );
		return mb_strtolower( trim( $s ), 'UTF-8' );
	}

	/**
	 * Convert Persian/Arabic digits to Latin digits.
	 *
	 * @param string $str Input string.
	 * @return string
	 */
	public static function to_en_digits( $str ) {
		return strtr(
			(string) $str,
			array(
				'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
				'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
				'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			)
		);
	}

	/**
	 * Normalize Iranian mobile number to 09xxxxxxxxx format.
	 *
	 * @param string $phone Raw phone.
	 * @return string
	 */
	public static function normalize_mobile( $phone ) {
		$p = preg_replace( '/\D+/', '', self::to_en_digits( $phone ) );
		if ( 0 === strpos( $p, '0098' ) ) {
			$p = '0' . substr( $p, 4 );
		} elseif ( 0 === strpos( $p, '98' ) && strlen( $p ) >= 12 ) {
			$p = '0' . substr( $p, 2 );
		} elseif ( 10 === strlen( $p ) && '9' === $p[0] ) {
			$p = '0' . $p;
		}
		return $p;
	}

	/**
	 * Convert WooCommerce store currency amount to Iranian Rials (IRR) for carrier APIs.
	 *
	 * @param float $amount Order amount in WC currency.
	 * @return int
	 */
	public static function to_rials( $amount ) {
		$cur = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'IRT';
		$val = (float) $amount;
		if ( in_array( $cur, array( 'IRT', 'IRHT', 'IRHR' ), true ) ) {
			if ( 'IRHT' === $cur ) {
				return (int) round( $val * 10000 );
			}
			if ( 'IRHR' === $cur ) {
				return (int) round( $val * 1000 );
			}
			return (int) round( $val * 10 );
		}
		return (int) round( $val );
	}

	/**
	 * Convert Rials back to store currency (Toman if IRT, else Rial).
	 *
	 * @param int|float $rials Amount in IRR.
	 * @return int
	 */
	public static function from_rials( $rials ) {
		$cur = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'IRT';
		if ( 'IRT' === $cur ) {
			return (int) round( ( (float) $rials ) / 10 );
		}
		return (int) round( (float) $rials );
	}

	/**
	 * Human-readable Persian label for a provider key.
	 *
	 * @param string $provider Provider slug.
	 * @return string
	 */
	public static function get_provider_label( $provider ) {
		$map = array(
			'sandbox'    => 'آزمایشی (Sandbox)',
			'tapin'      => 'تاپین (پست)',
			'tipax'      => 'ای‌تیپاکس',
			'postex'     => 'پستکس',
			'sorenapost' => 'سورناپست',
		);
		return $map[ $provider ] ?? $provider;
	}

	/**
	 * Detect active Iranian shipping plugins installed on WordPress.
	 *
	 * @return array
	 */
	public static function detect_installed_plugins() {
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		$joined = strtolower( implode( ' ', $active ) );

		return array(
			'sorenapost' => ( false !== strpos( $joined, 'surena' ) || false !== strpos( $joined, 'sorena' ) ),
			'amadast'    => ( false !== strpos( $joined, 'amadast' ) || class_exists( 'Amadast_Shipping' ) ),
			'tipax'      => ( false !== strpos( $joined, 'tipax' ) || false !== strpos( $joined, 'etipax' ) ),
			'tapin'      => ( false !== strpos( $joined, 'tapin' ) || false !== strpos( $joined, 'persian-woocommerce-shipping' ) ),
			'postex'     => ( false !== strpos( $joined, 'postex' ) ),
		);
	}

	/**
	 * Inspect a WooCommerce order's shipping method (including Amadast/PWS/Tipax)
	 * to infer the preferred service and courier hint.
	 *
	 * @param WC_Order $order Order object.
	 * @return array{method_title:string,method_id:string,service:string,courier_hint:string,is_amadast:bool}
	 */
	public static function detect_order_shipping_hint( WC_Order $order ) {
		$method_title = '';
		$method_id    = '';
		foreach ( $order->get_shipping_methods() as $item ) {
			$method_title = (string) $item->get_name();
			$method_id    = (string) $item->get_method_id();
			break;
		}
		$hay        = mb_strtolower( $method_title . ' ' . $method_id, 'UTF-8' );
		$is_amadast = ( false !== strpos( $hay, 'amadast' ) || false !== strpos( $hay, 'آمادست' ) );

		$service      = 'pishtaz';
		$courier_hint = 'post';
		if ( false !== strpos( $hay, 'تیپاکس' ) || false !== strpos( $hay, 'tipax' ) ) {
			$service      = 'tipax';
			$courier_hint = 'tipax';
		} elseif ( false !== strpos( $hay, 'چاپار' ) || false !== strpos( $hay, 'chapar' ) ) {
			$service      = 'chapar';
			$courier_hint = 'chapar';
		} elseif ( false !== strpos( $hay, 'سفارشی' ) || false !== strpos( $hay, 'sefareshi' ) ) {
			$service      = 'sefareshi';
			$courier_hint = 'post';
		}

		return array(
			'method_title' => $method_title ?: '—',
			'method_id'    => $method_id,
			'service'      => $service,
			'courier_hint' => $courier_hint,
			'is_amadast'   => $is_amadast,
		);
	}

	/**
	 * Pre-validate essential order fields before calling a live carrier API.
	 *
	 * @param WC_Order $order          Order object.
	 * @param bool     $require_postal Whether a 10-digit Iranian postcode is mandatory.
	 * @return array|WP_Error Validated receiver fields or WP_Error.
	 */
	public static function extract_and_validate_receiver( WC_Order $order, $require_postal = true ) {
		$first = trim( (string) ( $order->get_shipping_first_name() ?: $order->get_billing_first_name() ) );
		$last  = trim( (string) ( $order->get_shipping_last_name() ?: $order->get_billing_last_name() ) );
		if ( '' === $first && '' === $last ) {
			$first = 'مشتری';
			$last  = 'گرامی';
		} elseif ( '' === $last ) {
			$last = $first;
		}

		$mobile = self::normalize_mobile( $order->get_billing_phone() );
		if ( ! preg_match( '/^09\d{9}$/', $mobile ) ) {
			return new WP_Error(
				'invalid_mobile',
				__( 'شماره موبایل گیرنده معتبر نیست (باید ۱۱ رقم با شروع 09 باشد).', 'rasadkhaneh' )
			);
		}

		$city  = trim( (string) ( $order->get_shipping_city() ?: $order->get_billing_city() ) );
		$state = trim( (string) ( $order->get_shipping_state() ?: $order->get_billing_state() ) );
		if ( '' !== $state && function_exists( 'WC' ) && WC()->countries ) {
			$ir_states = WC()->countries->get_states( 'IR' );
			if ( is_array( $ir_states ) && isset( $ir_states[ $state ] ) ) {
				$state = (string) $ir_states[ $state ];
			}
		}
		if ( '' === $city ) {
			return new WP_Error( 'missing_city', __( 'شهر مقصد در سفارش ثبت نشده است.', 'rasadkhaneh' ) );
		}

		$addr_parts = array_filter(
			array(
				trim( (string) ( $order->get_shipping_address_1() ?: $order->get_billing_address_1() ) ),
				trim( (string) ( $order->get_shipping_address_2() ?: $order->get_billing_address_2() ) ),
			)
		);
		$address    = implode( '، ', $addr_parts );
		if ( mb_strlen( $address, 'UTF-8' ) < 5 ) {
			return new WP_Error( 'missing_address', __( 'نشانی کامل گیرنده در سفارش وارد نشده است.', 'rasadkhaneh' ) );
		}

		$postcode = preg_replace( '/\D+/', '', self::to_en_digits( $order->get_shipping_postcode() ?: $order->get_billing_postcode() ) );
		if ( $require_postal && 10 !== strlen( $postcode ) ) {
			return new WP_Error(
				'invalid_postcode',
				__( 'کد پستی گیرنده برای ثبت در شبکه پستی باید دقیقاً ۱۰ رقم باشد.', 'rasadkhaneh' )
			);
		}

		return array(
			'first_name' => $first,
			'last_name'  => $last,
			'full_name'  => trim( $first . ' ' . $last ),
			'mobile'     => $mobile,
			'city'       => $city,
			'state'      => $state,
			'address'    => $address,
			'postcode'   => $postcode,
		);
	}

	/**
	 * Perform an HTTP JSON request and return decoded array or clear Persian WP_Error.
	 *
	 * @param string $method  GET|POST|PUT.
	 * @param string $url     Endpoint URL.
	 * @param array  $headers Request headers.
	 * @param array  $body    Optional JSON payload.
	 * @param int    $timeout Timeout seconds.
	 * @return array|WP_Error array{code:int,data:array,raw:string}
	 */
	private static function http_json( $method, $url, $headers = array(), $body = null, $timeout = 20 ) {
		$args = array(
			'method'    => strtoupper( $method ),
			'timeout'   => $timeout,
			'sslverify' => true,
			'headers'   => array_merge(
				array(
					'Accept'       => 'application/json',
					'Content-Type' => 'application/json; charset=utf-8',
				),
				$headers
			),
		);
		if ( null !== $body && 'GET' !== $args['method'] ) {
			$args['body'] = wp_json_encode( $body, JSON_UNESCAPED_UNICODE );
		}

		$resp = wp_remote_request( $url, $args );
		if ( is_wp_error( $resp ) ) {
			return new WP_Error(
				'network_error',
				sprintf( __( 'خطای شبکه در ارتباط با وب‌سرویس: %s', 'rasadkhaneh' ), $resp->get_error_message() )
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $resp );
		$raw  = (string) wp_remote_retrieve_body( $resp );
		$data = json_decode( $raw, true );

		return array(
			'code' => $code,
			'data' => is_array( $data ) ? $data : array(),
			'raw'  => $raw,
		);
	}

	/**
	 * Translate HTTP error response into a clear Persian WP_Error.
	 *
	 * @param string $provider_name Human label.
	 * @param int    $code          HTTP status code.
	 * @param array  $data          Decoded JSON response.
	 * @return WP_Error
	 */
	private static function format_http_error( $provider_name, $code, $data ) {
		$api_msg = '';
		if ( ! empty( $data['returns']['message'] ) ) {
			$api_msg = (string) $data['returns']['message'];
		} elseif ( ! empty( $data['message'] ) && is_string( $data['message'] ) ) {
			$api_msg = (string) $data['message'];
		} elseif ( ! empty( $data['title'] ) && is_string( $data['title'] ) ) {
			$api_msg = (string) $data['title'];
		} elseif ( ! empty( $data['errors'] ) && is_array( $data['errors'] ) ) {
			$flat = array();
			foreach ( $data['errors'] as $k => $v ) {
				$flat[] = is_array( $v ) ? implode( '، ', array_map( 'strval', $v ) ) : (string) $v;
			}
			$api_msg = implode( ' | ', array_slice( array_filter( $flat ), 0, 2 ) );
		}

		if ( 401 === $code ) {
			return new WP_Error( 'auth_failed', sprintf( __( 'احراز هویت %s ناموفق بود (401). کلید API یا توکن را بررسی کنید.', 'rasadkhaneh' ), $provider_name ) );
		}
		if ( 403 === $code ) {
			return new WP_Error( 'forbidden', sprintf( __( 'دسترسی در %s مجاز نیست (403). فعال بودن حساب فروشگاه یا Whitelist شدن IP سرور را بررسی کنید.', 'rasadkhaneh' ), $provider_name ) );
		}
		if ( '' !== $api_msg ) {
			return new WP_Error( 'api_error', sprintf( __( 'پاسخ %1$s (%2$d): %3$s', 'rasadkhaneh' ), $provider_name, $code, $api_msg ) );
		}
		return new WP_Error( 'http_error', sprintf( __( 'خطای وب‌سرویس %1$s (کد HTTP %2$d).', 'rasadkhaneh' ), $provider_name, $code ) );
	}

	/* =========================================================================
	 * 1. TAPIN DRIVER (https://api.tapin.ir/api/v2/public/*)
	 * ========================================================================= */

	/**
	 * Fetch and cache Tapin province/city code tree.
	 *
	 * @param string $token Tapin webservice token.
	 * @return array
	 */
	private static function tapin_get_city_tree( $token ) {
		$cache_key = 'rh_tapin_city_tree_v1';
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && ! empty( $cached ) ) {
			return $cached;
		}
		$res = self::http_json(
			'POST',
			'https://api.tapin.ir/api/v2/public/state/tree/',
			array( 'Authorization' => $token ),
			array(),
			15
		);
		if ( is_wp_error( $res ) || $res['code'] >= 400 ) {
			return array();
		}
		$entries = $res['data']['entries'] ?? array();
		if ( is_array( $entries ) && ! empty( $entries ) ) {
			set_transient( $cache_key, $entries, self::CITY_CACHE_TTL );
			return $entries;
		}
		return array();
	}

	/**
	 * Resolve city_code and province_code from Tapin's tree.
	 *
	 * @param string $city_name  Order city.
	 * @param string $state_name Order province.
	 * @param string $token      Tapin token.
	 * @return array{province_code:string,city_code:string}|WP_Error
	 */
	private static function tapin_resolve_location( $city_name, $state_name, $token ) {
		$tree = self::tapin_get_city_tree( $token );
		if ( empty( $tree ) ) {
			return new WP_Error( 'tapin_cities_failed', __( 'دریافت فهرست شهرهای تاپین ناموفق بود. توکن وب‌سرویس را بررسی کنید.', 'rasadkhaneh' ) );
		}
		$target_city  = self::normalize_fa( $city_name );
		$target_state = self::normalize_fa( $state_name );

		$partial = null;
		foreach ( $tree as $prov ) {
			$p_code  = (string) ( $prov['code'] ?? '' );
			$p_title = self::normalize_fa( $prov['title'] ?? '' );
			$cities  = is_array( $prov['cities'] ?? null ) ? $prov['cities'] : array();

			foreach ( $cities as $c ) {
				$c_code  = (string) ( $c['code'] ?? '' );
				$c_title = self::normalize_fa( $c['title'] ?? '' );
				if ( $c_title === $target_city ) {
					if ( '' === $target_state || $p_title === $target_state || false !== strpos( $p_title, $target_state ) ) {
						return array(
							'province_code' => $p_code,
							'city_code'     => $c_code,
						);
					}
					if ( null === $partial ) {
						$partial = array(
							'province_code' => $p_code,
							'city_code'     => $c_code,
						);
					}
				}
			}
		}
		if ( null !== $partial ) {
			return $partial;
		}
		return new WP_Error(
			'tapin_city_not_found',
			sprintf( __( 'شهر «%s» در فهرست شهرهای تاپین یافت نشد. نام شهر سفارش را بررسی کنید.', 'rasadkhaneh' ), $city_name )
		);
	}

	public static function tapin_test_connection( $opts ) {
		$token   = trim( (string) ( $opts['tapin_token'] ?? '' ) );
		$shop_id = trim( (string) ( $opts['tapin_shop_id'] ?? '' ) );
		if ( '' === $token || '' === $shop_id ) {
			return new WP_Error( 'tapin_missing_creds', __( 'توکن وب‌سرویس و شناسه فروشگاه (shop_id) تاپین را وارد کنید.', 'rasadkhaneh' ) );
		}
		$res = self::http_json(
			'POST',
			'https://api.tapin.ir/api/v2/public/state/tree/',
			array( 'Authorization' => $token ),
			array(),
			12
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( $res['code'] >= 400 || ( isset( $res['data']['returns']['status'] ) && (int) $res['data']['returns']['status'] !== 200 ) ) {
			return self::format_http_error( 'تاپین', $res['code'], $res['data'] );
		}
		$prov_cnt = is_array( $res['data']['entries'] ?? null ) ? count( $res['data']['entries'] ) : 0;
		return array(
			'message' => sprintf( __( 'اتصال به وب‌سرویس تاپین برقرار شد (%d استان دریافت و کش شد).', 'rasadkhaneh' ), $prov_cnt ),
		);
	}

	public static function tapin_issue_parcel( WC_Order $order, $args, $opts ) {
		$token   = trim( (string) ( $opts['tapin_token'] ?? '' ) );
		$shop_id = trim( (string) ( $opts['tapin_shop_id'] ?? '' ) );
		if ( '' === $token || '' === $shop_id ) {
			return new WP_Error( 'tapin_missing_creds', __( 'تنظیمات توکن و شناسه فروشگاه تاپین تکمیل نشده است.', 'rasadkhaneh' ) );
		}

		$recv = self::extract_and_validate_receiver( $order, true );
		if ( is_wp_error( $recv ) ) {
			return $recv;
		}
		$loc = self::tapin_resolve_location( $recv['city'], $recv['state'], $token );
		if ( is_wp_error( $loc ) ) {
			return $loc;
		}

		$weight_g = max( 50, absint( $args['weight_g'] ?? $opts['default_weight_g'] ) );
		$service  = (string) ( $args['service'] ?? 'pishtaz' );
		$is_cod   = ( 'cod' === $order->get_payment_method() && ! empty( $opts['enable_cod'] ) );

		$products = array();
		foreach ( $order->get_items() as $item ) {
			if ( ! ( $item instanceof WC_Order_Item_Product ) ) {
				continue;
			}
			$qty = max( 1, (int) $item->get_quantity() );
			$products[] = array(
				'count'      => $qty,
				'discount'   => 0,
				'price'      => max( 1000, (int) round( self::to_rials( (float) $item->get_total() ) / $qty ) ),
				'title'      => mb_substr( wp_strip_all_tags( $item->get_name() ), 0, 120, 'UTF-8' ),
				'weight'     => max( 10, (int) round( $weight_g / max( 1, count( $order->get_items() ) * $qty ) ) ),
				'product_id' => null,
			);
		}
		if ( empty( $products ) ) {
			$products[] = array(
				'count'      => 1,
				'discount'   => 0,
				'price'      => max( 10000, self::to_rials( (float) $order->get_total() ) ),
				'title'      => 'سفارش #' . $order->get_order_number(),
				'weight'     => $weight_g,
				'product_id' => null,
			);
		}

		$payload = array(
			'register_type'        => 1, // Ready to print / immediate barcode.
			'shop_id'              => $shop_id,
			'address'              => $recv['address'],
			'city_code'            => $loc['city_code'],
			'province_code'        => $loc['province_code'],
			'description'          => mb_substr( (string) $order->get_customer_note(), 0, 200, 'UTF-8' ),
			'email'                => $order->get_billing_email() ?: null,
			'employee_code'        => '-1',
			'first_name'           => $recv['first_name'],
			'last_name'            => $recv['last_name'],
			'mobile'               => $recv['mobile'],
			'phone'                => null,
			'postal_code'          => $recv['postcode'],
			'pay_type'             => $is_cod ? '0' : '1',
			'order_type'           => ( 'sefareshi' === $service ) ? '0' : '1',
			'box_id'               => max( 1, absint( $opts['tapin_box_id'] ?? 1 ) ),
			'non_standard_package' => false,
			'pre_paid_price'       => 0,
			'packaging_price'      => 0,
			'package_weight'       => $weight_g,
			'manual_id'            => (string) $order->get_order_number(),
			'has_insurance'        => ! empty( $opts['enable_insurance'] ),
			'content_type'         => 1,
			'products'             => $products,
		);

		$endpoint = apply_filters( 'rasadkhaneh_logistics_tapin_endpoint', 'https://api.tapin.ir/api/v2/public/order/post/register/', $order, $opts );
		$payload  = apply_filters( 'rasadkhaneh_logistics_tapin_payload', $payload, $order, $opts );

		$res = self::http_json( 'POST', $endpoint, array( 'Authorization' => $token ), $payload, 25 );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$ret_st = (int) ( $res['data']['returns']['status'] ?? $res['code'] );
		if ( $res['code'] >= 400 || 200 !== $ret_st ) {
			return self::format_http_error( 'تاپین', $ret_st ?: $res['code'], $res['data'] );
		}

		$entries = $res['data']['entries'] ?? array();
		$barcode = trim( (string) ( $entries['barcode'] ?? '' ) );
		if ( '' === $barcode ) {
			return new WP_Error( 'tapin_no_barcode', __( 'سفارش در تاپین ثبت شد اما بارکد پستی برنگشت (احتمالاً موجودی کیف پول تاپین کافی نیست).', 'rasadkhaneh' ) );
		}

		$cost_irr = (int) ( $entries['send_price'] ?? 0 ) + (int) ( $entries['send_price_tax'] ?? 0 ) + (int) ( $entries['insurance_price'] ?? 0 );
		return array(
			'barcode'           => $barcode,
			'carrier'           => ( 'sefareshi' === $service ) ? 'پست سفارشی' : 'پست پیشتاز',
			'cost'              => $cost_irr > 0 ? self::from_rials( $cost_irr ) : 0,
			'weight_g'          => $weight_g,
			'service'           => $service,
			'provider'          => 'tapin',
			'provider_order_id' => (string) ( $entries['order_id'] ?? $entries['id'] ?? '' ),
			'tracking_url'      => 'https://tracking.post.ir/?id=' . rawurlencode( $barcode ),
			'label_url'         => '',
			'mode'              => 'tapin',
		);
	}

	public static function tapin_track_parcel( WC_Order $order, $logi, $opts ) {
		$token     = trim( (string) ( $opts['tapin_token'] ?? '' ) );
		$tapin_oid = absint( $logi['provider_order_id'] ?? 0 );
		if ( '' === $token || ! $tapin_oid ) {
			return new WP_Error( 'tapin_track_missing', __( 'شناسه سفارش تاپین برای استعلام موجود نیست.', 'rasadkhaneh' ) );
		}

		$res = self::http_json(
			'POST',
			'https://api.tapin.ir/api/v2/public/order/post/get-status/report/',
			array( 'Authorization' => $token ),
			array( 'orders_id' => array( $tapin_oid ) ),
			15
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( $res['code'] >= 400 ) {
			return self::format_http_error( 'تاپین', $res['code'], $res['data'] );
		}

		$entries = $res['data']['entries'] ?? array();
		$first   = is_array( $entries ) ? reset( $entries ) : array();
		$st_code = (int) ( $first['status'] ?? 0 );
		$st_text = trim( (string) ( $first['status_title'] ?? $first['status_text'] ?? '' ) );

		$norm = 'in_transit';
		if ( in_array( $st_code, array( 7, 10, 70 ), true ) || false !== strpos( $st_text, 'تحویل' ) ) {
			$norm = 'delivered';
		} elseif ( in_array( $st_code, array( 0, 1, 2 ), true ) ) {
			$norm = 'issued';
		}

		return array(
			'status'       => $norm,
			'status_label' => $st_text ?: sprintf( __( 'وضعیت تاپین (کد %d)', 'rasadkhaneh' ), $st_code ),
		);
	}

	/* =========================================================================
	 * 2. E-TIPAX DRIVER (https://omapi.tipax.ir / https://omtestapi.tipax.ir)
	 * ========================================================================= */

	private static function tipax_base_url( $opts ) {
		$env = (string) ( $opts['tipax_env'] ?? 'production' );
		return ( 'sandbox' === $env ) ? 'https://omtestapi.tipax.ir' : 'https://omapi.tipax.ir';
	}

	private static function tipax_get_token( $opts, $force_refresh = false ) {
		$user = trim( (string) ( $opts['tipax_username'] ?? '' ) );
		$pass = trim( (string) ( $opts['tipax_password'] ?? '' ) );
		$key  = trim( (string) ( $opts['tipax_api_key'] ?? '' ) );
		if ( '' === $user || '' === $pass || '' === $key ) {
			return new WP_Error( 'tipax_missing_creds', __( 'نام کاربری، رمز عبور و کلید اختصاصی (API Key) ای‌تیپاکس را وارد کنید.', 'rasadkhaneh' ) );
		}

		$env       = (string) ( $opts['tipax_env'] ?? 'production' );
		$cache_key = 'rh_tipax_jwt_' . md5( $env . '|' . $user . '|' . $key );
		if ( ! $force_refresh ) {
			$cached = get_transient( $cache_key );
			if ( is_string( $cached ) && '' !== $cached ) {
				return $cached;
			}
		}

		$res = self::http_json(
			'POST',
			self::tipax_base_url( $opts ) . '/api/OM/v3/Account/token',
			array(),
			array(
				'username' => $user,
				'password' => $pass,
				'apiKey'   => $key,
			),
			15
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( $res['code'] >= 400 ) {
			return self::format_http_error( 'ای‌تیپاکس', $res['code'], $res['data'] );
		}

		$jwt = (string) ( $res['data']['accessToken'] ?? $res['data']['access_token'] ?? $res['data']['token'] ?? '' );
		if ( '' === $jwt ) {
			return new WP_Error( 'tipax_no_token', __( 'توکن دسترسی از سرور ای‌تیپاکس دریافت نشد.', 'rasadkhaneh' ) );
		}

		set_transient( $cache_key, $jwt, self::TOKEN_CACHE_TTL );
		return $jwt;
	}

	private static function tipax_resolve_city_id( $city_name, $opts, $jwt ) {
		$env       = (string) ( $opts['tipax_env'] ?? 'production' );
		$cache_key = 'rh_tipax_cities_' . $env;
		$cities    = get_transient( $cache_key );
		if ( ! is_array( $cities ) || empty( $cities ) ) {
			$res = self::http_json(
				'GET',
				self::tipax_base_url( $opts ) . '/api/OM/v3/Cities/plusstate',
				array( 'Authorization' => 'Bearer ' . $jwt ),
				null,
				15
			);
			if ( ! is_wp_error( $res ) && $res['code'] < 400 && is_array( $res['data'] ) ) {
				$cities = $res['data'];
				set_transient( $cache_key, $cities, self::CITY_CACHE_TTL );
			} else {
				$cities = array();
			}
		}

		$target = self::normalize_fa( $city_name );
		foreach ( $cities as $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			$title = self::normalize_fa( $c['title'] ?? $c['cityTitle'] ?? $c['name'] ?? '' );
			if ( $title === $target ) {
				return absint( $c['id'] ?? $c['cityId'] ?? 0 );
			}
		}
		return 0;
	}

	public static function tipax_test_connection( $opts ) {
		$jwt = self::tipax_get_token( $opts, true );
		if ( is_wp_error( $jwt ) ) {
			return $jwt;
		}
		$env_lbl = ( 'sandbox' === ( $opts['tipax_env'] ?? 'production' ) ) ? 'تست (Sandbox)' : 'عملیاتی';
		return array(
			'message' => sprintf( __( 'احراز هویت با سامانه رسمی ای‌تیپاکس (%s) با موفقیت انجام شد ✓', 'rasadkhaneh' ), $env_lbl ),
		);
	}

	public static function tipax_issue_parcel( WC_Order $order, $args, $opts ) {
		$jwt = self::tipax_get_token( $opts );
		if ( is_wp_error( $jwt ) ) {
			return $jwt;
		}
		$recv = self::extract_and_validate_receiver( $order, false );
		if ( is_wp_error( $recv ) ) {
			return $recv;
		}

		$dest_city_id   = self::tipax_resolve_city_id( $recv['city'], $opts, $jwt );
		$origin_city    = trim( (string) ( $opts['origin_city'] ?? 'تهران' ) );
		$origin_city_id = self::tipax_resolve_city_id( $origin_city, $opts, $jwt );
		if ( ! $dest_city_id ) {
			return new WP_Error( 'tipax_city_not_found', sprintf( __( 'کد شهر «%s» در سامانه ای‌تیپاکس یافت نشد.', 'rasadkhaneh' ), $recv['city'] ) );
		}

		$weight_g    = max( 100, absint( $args['weight_g'] ?? $opts['default_weight_g'] ) );
		$weight_kg   = round( $weight_g / 1000, 2 );
		$pack_type   = absint( $opts['tipax_pack_type'] ?? 20 ); // 10=Envelope, 20=Box.
		$pay_type    = absint( $opts['tipax_payment_type'] ?? 10 ); // 10=Credit, 20=Receiver COD.
		if ( 'cod' === $order->get_payment_method() && ! empty( $opts['enable_cod'] ) ) {
			$pay_type = 20;
		}

		$store_name  = get_bloginfo( 'name' );
		$store_phone = self::normalize_mobile( (string) get_option( 'rasadkhaneh_sender_phone', '' ) );

		$payload = array(
			'packages' => array(
				array(
					'origin' => array(
						'cityId'   => $origin_city_id ?: 1,
						'fullName' => $store_name ?: 'فروشگاه',
						'mobile'   => $store_phone ?: $recv['mobile'],
						'address'  => trim( (string) get_option( 'rasadkhaneh_sender_address', $origin_city ) ),
					),
					'destination' => array(
						'cityId'     => $dest_city_id,
						'fullName'   => $recv['full_name'],
						'mobile'     => $recv['mobile'],
						'postalCode' => $recv['postcode'],
						'address'    => $recv['address'],
					),
					'weight'          => $weight_kg,
					'packageValue'    => max( 100000, self::to_rials( (float) $order->get_total() ) ),
					'packType'        => $pack_type,
					'paymentType'     => $pay_type,
					'serviceId'       => 1,
					'customerOrderId' => (string) $order->get_order_number(),
					'description'     => mb_substr( 'سفارش #' . $order->get_order_number(), 0, 120, 'UTF-8' ),
				),
			),
		);

		$endpoint = apply_filters( 'rasadkhaneh_logistics_tipax_endpoint', self::tipax_base_url( $opts ) . '/api/OM/v3/Orders/QueueOrder', $order, $opts );
		$payload  = apply_filters( 'rasadkhaneh_logistics_tipax_payload', $payload, $order, $opts );

		$res = self::http_json( 'POST', $endpoint, array( 'Authorization' => 'Bearer ' . $jwt ), $payload, 25 );
		if ( ! is_wp_error( $res ) && 401 === $res['code'] ) {
			$jwt_new = self::tipax_get_token( $opts, true );
			if ( ! is_wp_error( $jwt_new ) ) {
				$res = self::http_json( 'POST', $endpoint, array( 'Authorization' => 'Bearer ' . $jwt_new ), $payload, 25 );
			}
		}
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( $res['code'] >= 400 ) {
			return self::format_http_error( 'ای‌تیپاکس', $res['code'], $res['data'] );
		}

		$d       = $res['data'];
		$first   = isset( $d[0] ) && is_array( $d[0] ) ? $d[0] : ( is_array( $d['data'] ?? null ) ? $d['data'] : $d );
		$barcode = trim( (string) ( $first['trackingCode'] ?? $first['barcode'] ?? $first['contractNo'] ?? $first['orderNumber'] ?? '' ) );
		if ( '' === $barcode ) {
			return new WP_Error( 'tipax_no_barcode', __( 'سفارش در ای‌تیپاکس ثبت شد اما کد رهگیری در پاسخ برنگشت.', 'rasadkhaneh' ) );
		}

		$cost_irr = (int) ( $first['finalPrice'] ?? $first['totalPrice'] ?? 0 );
		return array(
			'barcode'           => $barcode,
			'carrier'           => 'تیپاکس',
			'cost'              => $cost_irr > 0 ? self::from_rials( $cost_irr ) : 0,
			'weight_g'          => $weight_g,
			'service'           => 'tipax',
			'provider'          => 'tipax',
			'provider_order_id' => (string) ( $first['orderId'] ?? $barcode ),
			'tracking_url'      => 'https://tipaxco.com/tracking?id=' . rawurlencode( $barcode ),
			'label_url'         => '',
			'mode'              => 'tipax',
		);
	}

	public static function tipax_track_parcel( WC_Order $order, $logi, $opts ) {
		$jwt = self::tipax_get_token( $opts );
		if ( is_wp_error( $jwt ) ) {
			return $jwt;
		}
		$code = trim( (string) ( $logi['barcode'] ?? '' ) );
		if ( '' === $code ) {
			return new WP_Error( 'tipax_no_code', __( 'کد رهگیری تیپاکس برای استعلام ثبت نشده است.', 'rasadkhaneh' ) );
		}

		$url = self::tipax_base_url( $opts ) . '/api/OM/v3/Tracking?trackingCode=' . rawurlencode( $code );
		$res = self::http_json( 'GET', $url, array( 'Authorization' => 'Bearer ' . $jwt ), null, 15 );
		if ( ! is_wp_error( $res ) && 401 === $res['code'] ) {
			$jwt_new = self::tipax_get_token( $opts, true );
			if ( ! is_wp_error( $jwt_new ) ) {
				$res = self::http_json( 'GET', $url, array( 'Authorization' => 'Bearer ' . $jwt_new ), null, 15 );
			}
		}
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( $res['code'] >= 400 ) {
			return self::format_http_error( 'ای‌تیپاکس', $res['code'], $res['data'] );
		}

		$d      = $res['data'];
		$status = trim( (string) ( $d['statusTitle'] ?? $d['lastStatus'] ?? $d['status'] ?? '' ) );
		$norm   = ( false !== strpos( $status, 'تحویل' ) ) ? 'delivered' : 'in_transit';

		return array(
			'status'       => $norm,
			'status_label' => $status ?: __( 'در مسیر شبکه تیپاکس', 'rasadkhaneh' ),
		);
	}

	/* =========================================================================
	 * 3. POSTEX DRIVER (https://api.postex.ir / https://staging.api.postex.ir)
	 * ========================================================================= */

	private static function postex_base_url( $opts ) {
		$env = (string) ( $opts['postex_env'] ?? 'production' );
		return ( 'staging' === $env ) ? 'https://staging.api.postex.ir' : 'https://api.postex.ir';
	}

	private static function postex_resolve_city_code( $city_name, $opts ) {
		$env       = (string) ( $opts['postex_env'] ?? 'production' );
		$cache_key = 'rh_postex_cities_' . $env;
		$cities    = get_transient( $cache_key );
		if ( ! is_array( $cities ) || empty( $cities ) ) {
			$res = self::http_json(
				'GET',
				self::postex_base_url( $opts ) . '/api/v1/locality/cities/all',
				array( 'x-api-key' => trim( (string) ( $opts['postex_api_key'] ?? '' ) ) ),
				null,
				15
			);
			if ( ! is_wp_error( $res ) && $res['code'] < 400 && is_array( $res['data'] ) ) {
				$cities = $res['data'];
				set_transient( $cache_key, $cities, self::CITY_CACHE_TTL );
			} else {
				$cities = array();
			}
		}

		$target = self::normalize_fa( $city_name );
		foreach ( $cities as $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			$name = self::normalize_fa( $c['name'] ?? $c['title'] ?? '' );
			if ( $name === $target ) {
				return absint( $c['code'] ?? $c['id'] ?? 0 );
			}
		}
		return 0;
	}

	public static function postex_test_connection( $opts ) {
		$api_key = trim( (string) ( $opts['postex_api_key'] ?? '' ) );
		if ( '' === $api_key ) {
			return new WP_Error( 'postex_missing_key', __( 'کلید دسترسی پستکس (x-api-key) را وارد کنید.', 'rasadkhaneh' ) );
		}
		$res = self::http_json(
			'GET',
			self::postex_base_url( $opts ) . '/api/v1/common/shipping-methods',
			array( 'x-api-key' => $api_key ),
			null,
			12
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( $res['code'] >= 400 ) {
			return self::format_http_error( 'پستکس', $res['code'], $res['data'] );
		}
		$cnt = is_array( $res['data'] ) ? count( $res['data'] ) : 0;
		return array(
			'message' => sprintf( __( 'اتصال به وب‌سرویس پستکس برقرار شد (%d روش ارسال فعال دریافت شد).', 'rasadkhaneh' ), $cnt ),
		);
	}

	public static function postex_issue_parcel( WC_Order $order, $args, $opts ) {
		$api_key = trim( (string) ( $opts['postex_api_key'] ?? '' ) );
		if ( '' === $api_key ) {
			return new WP_Error( 'postex_missing_key', __( 'کلید دسترسی پستکس (x-api-key) تنظیم نشده است.', 'rasadkhaneh' ) );
		}

		$service = (string) ( $args['service'] ?? 'pishtaz' );
		$courier = strtoupper( (string) ( $opts['postex_courier'] ?? 'IRAN_POST' ) );
		if ( 'tipax' === $service ) {
			$courier = 'TIPAX';
		} elseif ( 'chapar' === $service ) {
			$courier = 'CHAPAR';
		}

		$recv = self::extract_and_validate_receiver( $order, ( 'IRAN_POST' === $courier ) );
		if ( is_wp_error( $recv ) ) {
			return $recv;
		}

		$dest_code   = self::postex_resolve_city_code( $recv['city'], $opts );
		$origin_city = trim( (string) ( $opts['origin_city'] ?? 'تهران' ) );
		$origin_code = self::postex_resolve_city_code( $origin_city, $opts );
		if ( ! $dest_code ) {
			return new WP_Error( 'postex_city_not_found', sprintf( __( 'کد شهر «%s» در وب‌سرویس پستکس یافت نشد.', 'rasadkhaneh' ), $recv['city'] ) );
		}

		$weight_g    = max( 50, absint( $args['weight_g'] ?? $opts['default_weight_g'] ) );
		$store_name  = get_bloginfo( 'name' );
		$store_phone = self::normalize_mobile( (string) get_option( 'rasadkhaneh_sender_phone', '' ) );
		$is_cod      = ( 'cod' === $order->get_payment_method() && ! empty( $opts['enable_cod'] ) );

		$payload = array(
			'from' => array(
				'contact' => array(
					'first_name'    => $store_name ?: 'فروشگاه',
					'last_name'     => '',
					'mobile_no'     => $store_phone ?: $recv['mobile'],
				),
				'location' => array(
					'city_code'   => $origin_code ?: 1,
					'address'     => trim( (string) get_option( 'rasadkhaneh_sender_address', $origin_city ) ),
					'post_code'   => '',
				),
			),
			'to' => array(
				'contact' => array(
					'first_name'    => $recv['first_name'],
					'last_name'     => $recv['last_name'],
					'mobile_no'     => $recv['mobile'],
				),
				'location' => array(
					'city_code'   => $dest_code,
					'address'     => $recv['address'],
					'post_code'   => $recv['postcode'],
				),
			),
			'parcel_properties' => array(
				'total_weight'     => $weight_g,
				'total_value'      => max( 100000, self::to_rials( (float) $order->get_total() ) ),
				'total_value_currency' => 'IRR',
				'is_fragile'       => false,
				'is_liquid'        => false,
			),
			'courier' => array(
				'name'         => $courier,
				'service_type' => ( 'sefareshi' === $service ) ? 'SEFARESHI' : 'PISHTAZ',
				'payment_type' => $is_cod ? 'COD' : 'SENDER',
			),
			'custom_order_no' => (string) $order->get_order_number(),
		);

		$endpoint = apply_filters( 'rasadkhaneh_logistics_postex_endpoint', self::postex_base_url( $opts ) . '/api/v1/parcels', $order, $opts );
		$payload  = apply_filters( 'rasadkhaneh_logistics_postex_payload', $payload, $order, $opts );

		$res = self::http_json( 'POST', $endpoint, array( 'x-api-key' => $api_key ), $payload, 25 );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( $res['code'] >= 400 ) {
			return self::format_http_error( 'پستکس', $res['code'], $res['data'] );
		}

		$d         = $res['data'];
		$parcel_no = trim( (string) ( $d['parcel_no'] ?? $d['parcelNo'] ?? '' ) );
		$barcode   = trim( (string) ( $d['tracking_number'] ?? $d['barcode'] ?? $parcel_no ) );
		if ( '' === $barcode ) {
			return new WP_Error( 'postex_no_barcode', __( 'سفارش در پستکس ثبت شد اما شماره رهگیری در پاسخ برنگشت.', 'rasadkhaneh' ) );
		}

		$carrier_map = array(
			'IRAN_POST' => ( 'sefareshi' === $service ) ? 'پست سفارشی' : 'پست پیشتاز',
			'TIPAX'     => 'تیپاکس',
			'CHAPAR'    => 'چاپار',
		);
		$cost_irr = (int) ( $d['total_price'] ?? $d['shipping_price'] ?? 0 );

		return array(
			'barcode'           => $barcode,
			'carrier'           => $carrier_map[ $courier ] ?? 'پستکس',
			'cost'              => $cost_irr > 0 ? self::from_rials( $cost_irr ) : 0,
			'weight_g'          => $weight_g,
			'service'           => $service,
			'provider'          => 'postex',
			'provider_order_id' => $parcel_no ?: $barcode,
			'tracking_url'      => ( 'IRAN_POST' === $courier )
				? 'https://tracking.post.ir/?id=' . rawurlencode( $barcode )
				: 'https://postex.ir/tracking?id=' . rawurlencode( $barcode ),
			'label_url'         => $parcel_no ? self::postex_base_url( $opts ) . '/api/v1/parcels/' . rawurlencode( $parcel_no ) . '/label' : '',
			'mode'              => 'postex',
		);
	}

	public static function postex_track_parcel( WC_Order $order, $logi, $opts ) {
		$api_key   = trim( (string) ( $opts['postex_api_key'] ?? '' ) );
		$parcel_no = trim( (string) ( $logi['provider_order_id'] ?? $logi['barcode'] ?? '' ) );
		if ( '' === $api_key || '' === $parcel_no ) {
			return new WP_Error( 'postex_track_missing', __( 'کلید API یا شماره مرسوله پستکس موجود نیست.', 'rasadkhaneh' ) );
		}

		$url = self::postex_base_url( $opts ) . '/api/v1/tracking/events/' . rawurlencode( $parcel_no );
		$res = self::http_json( 'GET', $url, array( 'x-api-key' => $api_key ), null, 15 );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( $res['code'] >= 400 ) {
			return self::format_http_error( 'پستکس', $res['code'], $res['data'] );
		}

		$events = is_array( $res['data'] ) ? $res['data'] : array();
		$latest = ! empty( $events ) ? end( $events ) : array();
		$desc   = trim( (string) ( $latest['description'] ?? $latest['status'] ?? $latest['title'] ?? '' ) );
		$norm   = ( false !== strpos( $desc, 'تحویل' ) || false !== strpos( strtolower( $desc ), 'deliver' ) ) ? 'delivered' : 'in_transit';

		return array(
			'status'       => $norm,
			'status_label' => $desc ?: __( 'در مسیر ارسال (پستکس)', 'rasadkhaneh' ),
		);
	}
}
