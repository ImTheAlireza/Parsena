<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rasadkhaneh_API {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$actions = array(
			'rasadkhaneh_get_orders',
			'rasadkhaneh_get_kanban',
			'rasadkhaneh_get_order',
			'rasadkhaneh_get_orders_batch',
			'rasadkhaneh_get_stats',
			'rasadkhaneh_get_reports',
			'rasadkhaneh_export_report_csv',
			'rasadkhaneh_update_status',
			'rasadkhaneh_add_note',
			'rasadkhaneh_delete_note',
			'rasadkhaneh_update_order_details',
			'rasadkhaneh_save_tracking',
			'rasadkhaneh_create_order',
			'rasadkhaneh_create_refund',
			'rasadkhaneh_bulk_action',
			'rasadkhaneh_get_matching_order_ids',
			'rasadkhaneh_export_csv',
			'rasadkhaneh_get_customers',
			'rasadkhaneh_get_products',
			'rasadkhaneh_quick_update_product',
			'rasadkhaneh_bulk_products',
			'rasadkhaneh_bulk_variations',
			'rasadkhaneh_get_product_detail',
			'rasadkhaneh_duplicate_product',
			'rasadkhaneh_export_products_csv',
			'rasadkhaneh_get_settings',
			'rasadkhaneh_save_settings',
			'rasadkhaneh_receipt_action',
			'rasadkhaneh_test_sms',
			'rasadkhaneh_get_sms_logs',
			'rasadkhaneh_resend_sms_log',
			'rasadkhaneh_resend_failed_sms',
			'rasadkhaneh_clear_sms_logs',
			'rasadkhaneh_create_tracking_page',
			'rasadkhaneh_modify_order_items',
			'rasadkhaneh_get_customer_detail',
			'rasadkhaneh_save_customer_crm',
			'rasadkhaneh_export_customers_csv',
			'rasadkhaneh_add_shipment',
			'rasadkhaneh_delete_shipment',
			'rasadkhaneh_get_roles',
			'rasadkhaneh_save_role',
			'rasadkhaneh_delete_role',
			'rasadkhaneh_assign_user_role',
			'rasadkhaneh_search_users',
		);
		foreach ( $actions as $action ) {
			add_action( 'wp_ajax_' . $action, array( $this, $action ) );
		}
		foreach ( array( 'new_order', 'order_status_changed', 'order_refunded', 'trash_order', 'untrash_order' ) as $event ) {
			add_action( 'woocommerce_' . $event, array( $this, 'invalidate_reports_cache' ), 10, 0 );
			add_action( 'woocommerce_' . $event, array( $this, 'invalidate_customers_cache' ), 10, 0 );
		}
		add_action( 'user_register', array( $this, 'invalidate_customers_cache' ), 10, 0 );
		add_action( 'profile_update', array( $this, 'invalidate_customers_cache' ), 10, 0 );
		foreach ( array( 'update_product', 'new_product', 'trash_product', 'untrash_product', 'product_set_stock', 'variation_set_stock' ) as $event ) {
			add_action( 'woocommerce_' . $event, array( $this, 'invalidate_products_cache' ), 10, 0 );
		}
		// CPT restores use WordPress's status transition, not the WooCommerce untrash hook.
		add_action( 'transition_post_status', function ( $new_status, $old_status, $post ) {
			if ( 'shop_order' === $post->post_type && 'trash' === $old_status && 'trash' !== $new_status && ! $this->is_hpos_enabled() ) {
				$this->invalidate_reports_cache();
				$this->invalidate_customers_cache();
			}
		}, 10, 3 );
	}

	public function invalidate_reports_cache() {
		update_option( 'rasadkhaneh_reports_cache_ver', (int) get_option( 'rasadkhaneh_reports_cache_ver', 1 ) + 1, false );
	}

	public function invalidate_products_cache() {
		static $invalidated = false;
		if ( ! $invalidated ) {
			update_option( 'rasadkhaneh_products_cache_ver', (int) get_option( 'rasadkhaneh_products_cache_ver', 1 ) + 1, false );
			$invalidated = true;
		}
	}

	private function verify( $cap = '' ) {
		if ( class_exists( 'Rasadkhaneh_Roles' ) ) {
			if ( is_array( $cap ) ) {
				$allowed = false;
				foreach ( $cap as $c ) {
					if ( Rasadkhaneh_Roles::can( (string) $c ) ) {
						$allowed = true;
						break;
					}
				}
			} else {
				$allowed = '' !== (string) $cap ? Rasadkhaneh_Roles::can( (string) $cap ) : Rasadkhaneh_Roles::can_access_panel();
			}
		} else {
			$allowed = current_user_can( 'manage_woocommerce' );
		}
		if ( ! $allowed ) {
			wp_send_json_error( array( 'message' => __( 'شما دسترسی لازم برای این عملیات را ندارید.', 'rasadkhaneh' ) ), 403 );
		}
		check_ajax_referer( 'rasadkhaneh_admin', 'nonce' );
	}

	private function is_real_order( $order ) {
		return ( $order instanceof WC_Order ) && ! ( $order instanceof WC_Order_Refund );
	}

	private function is_hpos_enabled() {
		return class_exists( 'Automattic\\WooCommerce\\Utilities\\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	}

	private function normalize_digits( $str ) {
		return Rasadkhaneh_Date::to_en_digits( $str );
	}

	private function normalize_status( $status ) {
		$status = preg_replace( '/^wc-/', '', (string) $status );
		if ( 'on-hold' === $status ) {
			return 'onhold';
		}
		return $status;
	}

	private function wc_status( $status ) {
		$status = preg_replace( '/^wc-/', '', (string) $status );
		if ( 'onhold' === $status ) {
			return 'on-hold';
		}
		return $status;
	}

	private function status_label( $status ) {
		$status = $this->wc_status( $status );
		if ( 'trash' === $status ) {
			return __( 'زباله‌دان', 'rasadkhaneh' );
		}
		$statuses = Rasadkhaneh_Admin::order_statuses();
		$key      = 'wc-' . $status;
		if ( isset( $statuses[ $key ] ) ) {
			return wp_strip_all_tags( $statuses[ $key ] );
		}
		return $status;
	}

	private function get_timezone() {
		return Rasadkhaneh_Date::timezone();
	}

	/**
	 * Pure Gregorian to Jalali (Shamsi) conversion — immune to third-party date plugin double-conversion.
	 */
	public static function gregorian_to_jalali( $gy, $gm, $gd ) {
		return Rasadkhaneh_Date::gregorian_to_jalali( $gy, $gm, $gd );
	}

	private function format_jalali_ts( $ts, $mode = 'date' ) {
		return Rasadkhaneh_Date::format( $ts, $mode, true );
	}

	private function get_local_day_bounds_utc( $days_ago = 0 ) {
		$tz    = $this->get_timezone();
		$start = new DateTimeImmutable( 'today', $tz );
		if ( $days_ago > 0 ) {
			$start = $start->modify( '-' . absint( $days_ago ) . ' days' );
		} elseif ( $days_ago < 0 ) {
			$start = $start->modify( '+' . absint( $days_ago ) . ' days' );
		}
		$end = $start->setTime( 23, 59, 59 );
		return array(
			'start_utc' => $start->getTimestamp(),
			'end_utc'   => $end->getTimestamp(),
			'local_dt'  => $start,
		);
	}

	private function parse_date_filter_utc( $ymd, $is_end = false ) {
		$ymd = trim( $this->normalize_digits( $ymd ) );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) ) {
			return null;
		}
		$tz   = $this->get_timezone();
		$time = $is_end ? '23:59:59' : '00:00:00';
		$dt   = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $ymd . ' ' . $time, $tz );
		return $dt ? $dt->getTimestamp() : null;
	}

	private function format_date_parts( $order ) {
		$date = $order->get_date_created();
		if ( ! $date ) {
			return array(
				'iso'       => '',
				'timestamp' => 0,
				'date'      => '',
				'shortDate' => '',
				'time'      => '',
				'full'      => '',
			);
		}
		$ts = $date->getTimestamp();
		$dt = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( $this->get_timezone() );
		return array(
			'iso'       => $dt->format( 'Y-m-d\TH:i:s' ),
			'timestamp' => $ts,
			'date'      => $this->format_jalali_ts( $ts, 'date' ),
			'shortDate' => $this->format_jalali_ts( $ts, 'short' ),
			'time'      => $this->format_jalali_ts( $ts, 'time' ),
			'full'      => $this->format_jalali_ts( $ts, 'full' ),
		);
	}

	private function translate_channel( $via ) {
		$map = array(
			'checkout'  => __( 'وب‌سایت', 'rasadkhaneh' ),
			'web'       => __( 'وب‌سایت', 'rasadkhaneh' ),
			'admin'     => __( 'پنل مدیریت', 'rasadkhaneh' ),
			'rest-api'  => __( 'وب‌سرویس (API)', 'rasadkhaneh' ),
			'store-api' => __( 'فروشگاه (بلوک)', 'rasadkhaneh' ),
		);
		$key = strtolower( trim( (string) $via ) );
		if ( '' === $key ) {
			return __( 'وب‌سایت', 'rasadkhaneh' );
		}
		return isset( $map[ $key ] ) ? $map[ $key ] : $via;
	}

	private function state_name( $country, $state ) {
		if ( ! $state ) {
			return '';
		}
		if ( function_exists( 'WC' ) && WC()->countries ) {
			$states = WC()->countries->get_states( $country ? $country : 'IR' );
			if ( is_array( $states ) && isset( $states[ $state ] ) ) {
				return wp_strip_all_tags( $states[ $state ] );
			}
		}
		return $state;
	}

	private function get_order_tracking( $order ) {
		$code    = trim( (string) $order->get_meta( '_rasadkhaneh_tracking_code', true ) );
		$carrier = trim( (string) $order->get_meta( '_rasadkhaneh_tracking_carrier', true ) );
		if ( '' === $code ) {
			$fallback_keys = array( '_tracking_code', 'tracking_code', 'post_tracking_code', '_post_barcode', 'tipax_tracking_code' );
			foreach ( $fallback_keys as $fk ) {
				$val = trim( (string) $order->get_meta( $fk, true ) );
				if ( '' !== $val ) {
					$code = $val;
					break;
				}
			}
		}
		if ( '' === $carrier && '' !== $code ) {
			$carrier = __( 'پست / مرسوله', 'rasadkhaneh' );
		}
		return array(
			'code'    => $code,
			'carrier' => $carrier,
		);
	}

	/**
	 * Read all shipments for an order (with backward-compatible fallback to legacy single tracking meta).
	 *
	 * @param WC_Order $order
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_order_shipments( $order ) {
		if ( ! ( $order instanceof WC_Order ) ) {
			return array();
		}
		$raw = $order->get_meta( '_rasadkhaneh_shipments', true );
		if ( is_string( $raw ) && '' !== $raw ) {
			$decoded = json_decode( $raw, true );
			$raw     = is_array( $decoded ) ? $decoded : array();
		}
		$shipments = array();
		if ( is_array( $raw ) && ! empty( $raw ) ) {
			foreach ( $raw as $idx => $sh ) {
				if ( ! is_array( $sh ) ) {
					continue;
				}
				$code = trim( (string) ( $sh['code'] ?? '' ) );
				if ( '' === $code ) {
					continue;
				}
				$carrier = trim( (string) ( $sh['carrier'] ?? '' ) );
				if ( '' === $carrier ) {
					$carrier = self::detect_carrier( $code );
				}
				$items = array();
				if ( ! empty( $sh['items'] ) && is_array( $sh['items'] ) ) {
					foreach ( $sh['items'] as $it ) {
						if ( ! is_array( $it ) ) {
							continue;
						}
						$items[] = array(
							'item_id' => absint( $it['item_id'] ?? 0 ),
							'name'    => (string) ( $it['name'] ?? '' ),
							'qty'     => max( 1, (int) ( $it['qty'] ?? 1 ) ),
						);
					}
				}
				$shipments[] = array(
					'id'          => (string) ( $sh['id'] ?? ( 'sh_' . ( $idx + 1 ) ) ),
					'code'        => $code,
					'carrier'     => $carrier,
					'note'        => (string) ( $sh['note'] ?? '' ),
					'items'       => $items,
					'createdAt'   => (string) ( $sh['createdAt'] ?? '' ),
					'trackingUrl' => class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_carrier_tracking_url( $carrier, $code ) : '',
				);
			}
		}
		if ( empty( $shipments ) ) {
			$code = trim( (string) $order->get_meta( '_rasadkhaneh_tracking_code', true ) );
			if ( '' === $code ) {
				foreach ( array( '_tracking_code', 'tracking_code', 'post_tracking_code', '_post_barcode', 'tipax_tracking_code' ) as $fk ) {
					$val = trim( (string) $order->get_meta( $fk, true ) );
					if ( '' !== $val ) {
						$code = $val;
						break;
					}
				}
			}
			if ( '' !== $code ) {
				$carrier = trim( (string) $order->get_meta( '_rasadkhaneh_tracking_carrier', true ) );
				if ( '' === $carrier ) {
					$carrier = self::detect_carrier( $code );
				}
				$shipments[] = array(
					'id'          => 'sh_legacy_1',
					'code'        => $code,
					'carrier'     => $carrier,
					'note'        => '',
					'items'       => array(),
					'createdAt'   => '',
					'trackingUrl' => class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_carrier_tracking_url( $carrier, $code ) : '',
				);
			}
		}
		return $shipments;
	}

	/**
	 * Persist shipments list and keep legacy single tracking meta synced to the first shipment.
	 */
	public static function save_order_shipments( $order, $shipments ) {
		if ( ! ( $order instanceof WC_Order ) ) {
			return false;
		}
		$clean = array();
		foreach ( (array) $shipments as $idx => $sh ) {
			if ( ! is_array( $sh ) ) {
				continue;
			}
			$code = trim( (string) ( $sh['code'] ?? '' ) );
			if ( '' === $code ) {
				continue;
			}
			$carrier = trim( (string) ( $sh['carrier'] ?? '' ) );
			if ( '' === $carrier ) {
				$carrier = self::detect_carrier( $code );
			}
			$clean[] = array(
				'id'        => (string) ( $sh['id'] ?? ( 'sh_' . ( $idx + 1 ) . '_' . substr( md5( $code . microtime( true ) ), 0, 6 ) ) ),
				'code'      => $code,
				'carrier'   => $carrier,
				'note'      => (string) ( $sh['note'] ?? '' ),
				'items'     => is_array( $sh['items'] ?? null ) ? array_values( $sh['items'] ) : array(),
				'createdAt' => (string) ( $sh['createdAt'] ?? '' ),
			);
		}
		if ( empty( $clean ) ) {
			$order->delete_meta_data( '_rasadkhaneh_shipments' );
			$order->delete_meta_data( '_rasadkhaneh_tracking_code' );
			$order->delete_meta_data( '_rasadkhaneh_tracking_carrier' );
			$order->delete_meta_data( '_tracking_code' );
		} else {
			$order->update_meta_data( '_rasadkhaneh_shipments', wp_json_encode( $clean, JSON_UNESCAPED_UNICODE ) );
			$order->update_meta_data( '_rasadkhaneh_tracking_code', $clean[0]['code'] );
			$order->update_meta_data( '_rasadkhaneh_tracking_carrier', $clean[0]['carrier'] );
			$order->update_meta_data( '_tracking_code', $clean[0]['code'] );
		}
		$order->save();
		return true;
	}

	private function get_cached_customer_order_count( $order, &$cache ) {
		$cid = (int) $order->get_customer_id();
		if ( $cid > 0 ) {
			$ck = 'u_' . $cid;
			if ( ! isset( $cache[ $ck ] ) ) {
				$cache[ $ck ] = max( 1, (int) wc_get_customer_order_count( $cid ) );
			}
			return $cache[ $ck ];
		}
		$email = strtolower( trim( (string) $order->get_billing_email() ) );
		if ( '' !== $email ) {
			$ck = 'e_' . $email;
			if ( ! isset( $cache[ $ck ] ) ) {
				$res = wc_get_orders(
					array(
						'type'          => 'shop_order',
						'billing_email' => $email,
						'return'        => 'ids',
						'limit'         => 1,
						'paginate'      => true,
					)
				);
				$cache[ $ck ] = ( is_object( $res ) && isset( $res->total ) ) ? max( 1, (int) $res->total ) : 1;
			}
			return $cache[ $ck ];
		}
		$phone = trim( (string) $order->get_billing_phone() );
		if ( '' !== $phone ) {
			$ck = 'p_' . $phone;
			if ( ! isset( $cache[ $ck ] ) ) {
				$res = wc_get_orders(
					array(
						'type'          => 'shop_order',
						'billing_phone' => $phone,
						'return'        => 'ids',
						'limit'         => 1,
						'paginate'      => true,
					)
				);
				$cache[ $ck ] = ( is_object( $res ) && isset( $res->total ) ) ? max( 1, (int) $res->total ) : 1;
			}
			return $cache[ $ck ];
		}
		return 1;
	}

	/**
	 * Return cached preview meta (image/view/edit link) for a product.
	 *
	 * @param int   $product_id Product ID (0 for ad-hoc line items).
	 * @param array $cache      Per-request cache keyed by product ID.
	 * @return array|null Null on a miss (including ID 0, which is never cached).
	 */
	private function get_product_preview_meta( $product_id, &$cache ) {
		$product_id = (int) $product_id;
		if ( $product_id <= 0 || ! isset( $cache[ $product_id ] ) ) {
			return null;
		}
		return $cache[ $product_id ];
	}

	private function order_to_row( $order, &$cust_cache = array(), &$product_cache = array() ) {
		$date     = $this->format_date_parts( $order );
		$status   = $this->normalize_status( $order->get_status() );
		$tracking = $this->get_order_tracking( $order );

		$qty           = 0;
		$items_preview = array();
		foreach ( $order->get_items() as $item ) {
			$item_qty = (int) $item->get_quantity();
			$qty     += $item_qty;
			if ( count( $items_preview ) < 6 ) {
				$p_id   = is_callable( array( $item, 'get_product_id' ) ) ? (int) $item->get_product_id() : 0;
				$cached = $this->get_product_preview_meta( $p_id, $product_cache );

				if ( null === $cached ) {
					// Cache miss: resolve the product once (WC object cache handles repeats).
					$img     = '';
					$p_view  = '';
					$product = is_callable( array( $item, 'get_product' ) ) ? $item->get_product() : false;
					if ( $product ) {
						$img_id = $product->get_image_id();
						if ( $img_id ) {
							$src = wp_get_attachment_image_src( $img_id, 'thumbnail' );
							$img = $src ? $src[0] : '';
						}
						$p_view = method_exists( $product, 'get_permalink' ) ? (string) $product->get_permalink() : '';
					}
					$p_edit = '';
					if ( $p_id > 0 ) {
						if ( '' === $p_view ) {
							$p_view = (string) get_permalink( $p_id );
						}
						$p_edit = (string) get_edit_post_link( $p_id, 'raw' );
					}
					if ( $p_id > 0 ) {
						$product_cache[ $p_id ] = array(
							'img' => $img,
							'u'   => $p_view,
							'e'   => $p_edit,
						);
					}
					$cached = array(
						'img' => $img,
						'u'   => $p_view,
						'e'   => $p_edit,
					);
				}

				$img    = $cached['img'];
				$p_view = $cached['u'];
				$p_edit = $cached['e'];
				$items_preview[] = array(
					'id'  => $p_id,
					'n'   => $item->get_name(),
					'q'   => $item_qty,
					'p'   => (float) $order->get_item_subtotal( $item, false, false ),
					'img' => $img,
					'u'   => $p_view,
					'e'   => $p_edit,
				);
			}
		}

		$full_name = trim( $order->get_formatted_billing_full_name() );
		if ( '' === $full_name ) {
			$full_name = trim( $order->get_formatted_shipping_full_name() );
		}

		$b_country  = $order->get_billing_country();
		$s_country  = $order->get_shipping_country();
		$state_raw  = $order->get_shipping_state() ? $order->get_shipping_state() : $order->get_billing_state();
		$state_lbl  = $this->state_name( $s_country ? $s_country : $b_country, $state_raw );
		$city_lbl   = $order->get_shipping_city() ? $order->get_shipping_city() : $order->get_billing_city();

		$elapsed_sec = $date['timestamp'] > 0 ? max( 0, time() - $date['timestamp'] ) : 0;
		$is_delayed  = in_array( $status, array( 'pending', 'processing', 'onhold' ), true ) && ( $elapsed_sec > DAY_IN_SECONDS );
		$delay_hours = (int) floor( $elapsed_sec / HOUR_IN_SECONDS );

		return array(
			'id'                 => $order->get_id(),
			'orderNumber'        => $order->get_order_number(),
			'name'               => '' !== $full_name ? $full_name : __( 'مهمان', 'rasadkhaneh' ),
			'city'               => $city_lbl,
			'state'              => $state_lbl,
			'email'              => $order->get_billing_email(),
			'phone'              => $order->get_billing_phone(),
			'iso'                => $date['iso'],
			'timestamp'          => $date['timestamp'],
			'date'               => $date['date'],
			'shortDate'          => $date['shortDate'],
			'time'               => $date['time'],
			'status'             => $status,
			'statusLabel'        => $this->status_label( $status ),
			'pay'                => $order->get_payment_method_title() ? $order->get_payment_method_title() : '—',
			'payMethod'          => $order->get_payment_method(),
			'shippingMethod'     => $order->get_shipping_method() ? $order->get_shipping_method() : '—',
			'trackingCode'       => $tracking['code'],
			'trackingCarrier'    => $tracking['carrier'],
			'shipments'          => self::get_order_shipments( $order ),
			'shipmentsCount'     => count( self::get_order_shipments( $order ) ),
			'customerNote'       => trim( (string) $order->get_customer_note() ),
			'isDelayed'          => $is_delayed,
			'delayHours'         => $delay_hours,
			'customerOrderCount' => $this->get_cached_customer_order_count( $order, $cust_cache ),
			'channel'            => $this->translate_channel( $order->get_created_via() ),
			'qty'                => $qty,
			'itemsPreview'       => $items_preview,
			'total'              => (float) $order->get_total(),
			'currency'           => $order->get_currency(),
		);
	}

	private function is_order_items_editable( $order ) {
		if ( ! $this->is_real_order( $order ) ) {
			return false;
		}
		if ( method_exists( $order, 'is_editable' ) && $order->is_editable() ) {
			return true;
		}
		$st  = preg_replace( '/^wc-/', '', strtolower( (string) $order->get_status() ) );
		$via = strtolower( trim( (string) $order->get_created_via() ) );
		if ( in_array( $st, array( 'pending', 'on-hold', 'auto-draft', 'draft', 'checkout-draft' ), true ) ) {
			return true;
		}
		if ( 'admin' === $via && ! in_array( $st, array( 'completed', 'refunded', 'cancelled', 'trash' ), true ) ) {
			return true;
		}
		return false;
	}

	private function order_to_detail( $order ) {
		$cache         = array();
		$product_cache = array();
		$row           = $this->order_to_row( $order, $cache, $product_cache );
		$items        = array();
		$total_weight = 0.0;
		foreach ( $order->get_items() as $item_key => $item ) {
			$product   = is_callable( array( $item, 'get_product' ) ) ? $item->get_product() : false;
			$pid       = is_callable( array( $item, 'get_product_id' ) ) ? (int) $item->get_product_id() : 0;
			$vid       = is_callable( array( $item, 'get_variation_id' ) ) ? (int) $item->get_variation_id() : 0;
			$real_iid  = ( is_callable( array( $item, 'get_id' ) ) && $item->get_id() ) ? (int) $item->get_id() : (int) $item_key;
			$img       = '';
			$sku       = '';
			$edit_prod = '';
			$view_prod = '';
			$unit_weight = 0.0;
			if ( $product ) {
				$sku    = $product->get_sku();
				$img_id = $product->get_image_id();
				if ( $product->has_weight() ) {
					$unit_weight = (float) $product->get_weight();
				}
				if ( $img_id ) {
					$src = wp_get_attachment_image_src( $img_id, 'thumbnail' );
					$img = $src ? $src[0] : '';
				}
			}
			if ( $pid > 0 ) {
				$edit_prod = get_edit_post_link( $pid, 'raw' );
				$view_prod = get_permalink( $pid );
			}

			$item_meta = array();
			if ( is_callable( array( $item, 'get_formatted_meta_data' ) ) ) {
				$raw_meta = $item->get_formatted_meta_data( '_', true );
				if ( is_array( $raw_meta ) ) {
					foreach ( $raw_meta as $m ) {
						if ( ! empty( $m->display_key ) && isset( $m->display_value ) ) {
							$item_meta[] = array(
								'k' => wp_strip_all_tags( (string) $m->display_key ),
								'v' => wp_strip_all_tags( (string) $m->display_value ),
							);
						}
					}
				}
			}

			$qty       = max( 1, (int) $item->get_quantity() );
			$line_sub  = (float) $order->get_item_subtotal( $item, false, false ) * $qty;
			$line_tot  = (float) $order->get_line_total( $item, false, false );
			$line_disc = max( 0.0, $line_sub - $line_tot );
			if ( $unit_weight > 0 ) {
				$total_weight += $unit_weight * $qty;
			}

			$items[] = array(
				'itemId'      => $real_iid,
				'productId'   => $pid,
				'variationId' => $vid,
				'n'           => $item->get_name(),
				'sku'         => $sku,
				'q'           => (int) $item->get_quantity(),
				'p'           => (float) $order->get_item_subtotal( $item, false, false ),
				'sub'         => $line_sub,
				't'           => $line_tot,
				'disc'        => $line_disc,
				'weight'      => $unit_weight,
				'img'         => $img,
				'editUrl'     => $edit_prod,
				'viewUrl'     => $view_prod,
				'meta'        => $item_meta,
				'c'           => function_exists( 'mb_substr' ) ? mb_substr( $item->get_name(), 0, 1 ) : preg_replace( '/^(.).*$/us', '$1', (string) $item->get_name() ),
			);
		}

		$fees = array();
		if ( method_exists( $order, 'get_fees' ) ) {
			foreach ( $order->get_fees() as $fee ) {
				$fees[] = array(
					'name'  => $fee->get_name(),
					'total' => (float) $fee->get_total(),
				);
			}
		}

		$coupons = method_exists( $order, 'get_coupon_codes' ) ? array_values( (array) $order->get_coupon_codes() ) : array();

		$notes    = array();
		$wc_notes = wc_get_order_notes(
			array(
				'order_id' => $order->get_id(),
				'orderby'  => 'date_created',
				'order'    => 'DESC',
			)
		);
		foreach ( $wc_notes as $n ) {
			$by        = isset( $n->added_by ) ? (string) $n->added_by : '';
			$is_system = false;
			if ( '' === $by || 'system' === strtolower( $by ) || 'woocommerce' === strtolower( $by ) ) {
				$by        = __( 'سیستم', 'rasadkhaneh' );
				$is_system = true;
			}
			$date_created = isset( $n->date_created ) ? $n->date_created : null;
			$at           = $date_created ? $this->format_jalali_ts( $date_created->getTimestamp(), 'full' ) : '';
			$notes[]      = array(
				'id'       => isset( $n->id ) ? (int) $n->id : 0,
				't'        => wp_strip_all_tags( $n->content ),
				'by'       => $by,
				'at'       => $at,
				'sys'      => $is_system,
				'customer' => ! empty( $n->customer_note ),
			);
		}

		$b_country   = $order->get_billing_country();
		$s_country   = $order->get_shipping_country();
		$b_state_lbl = $this->state_name( $b_country, $order->get_billing_state() );
		$s_state_lbl = $this->state_name( $s_country, $order->get_shipping_state() );

		$addr_parts = array_filter(
			array(
				$b_state_lbl,
				$order->get_billing_city(),
				$order->get_billing_address_1(),
				$order->get_billing_address_2(),
			)
		);
		$shipping_addr = array_filter(
			array(
				$s_state_lbl,
				$order->get_shipping_city(),
				$order->get_shipping_address_1(),
				$order->get_shipping_address_2(),
			)
		);
		$addr     = ! empty( $shipping_addr ) ? implode( '، ', $shipping_addr ) : implode( '، ', $addr_parts );
		$postcode = $order->get_shipping_postcode() ? $order->get_shipping_postcode() : $order->get_billing_postcode();

		$billing_obj = array(
			'firstName' => method_exists( $order, 'get_billing_first_name' ) ? (string) $order->get_billing_first_name() : '',
			'lastName'  => method_exists( $order, 'get_billing_last_name' ) ? (string) $order->get_billing_last_name() : '',
			'company'   => method_exists( $order, 'get_billing_company' ) ? (string) $order->get_billing_company() : '',
			'phone'     => (string) $order->get_billing_phone(),
			'email'     => (string) $order->get_billing_email(),
			'state'     => (string) $order->get_billing_state(),
			'stateName' => $b_state_lbl,
			'city'      => (string) $order->get_billing_city(),
			'address1'  => (string) $order->get_billing_address_1(),
			'address2'  => (string) $order->get_billing_address_2(),
			'postcode'  => (string) $order->get_billing_postcode(),
		);
		$shipping_obj = array(
			'firstName' => method_exists( $order, 'get_shipping_first_name' ) ? (string) $order->get_shipping_first_name() : '',
			'lastName'  => method_exists( $order, 'get_shipping_last_name' ) ? (string) $order->get_shipping_last_name() : '',
			'company'   => method_exists( $order, 'get_shipping_company' ) ? (string) $order->get_shipping_company() : '',
			'state'     => (string) $order->get_shipping_state(),
			'stateName' => $s_state_lbl,
			'city'      => (string) $order->get_shipping_city(),
			'address1'  => (string) $order->get_shipping_address_1(),
			'address2'  => (string) $order->get_shipping_address_2(),
			'postcode'  => (string) $order->get_shipping_postcode(),
		);

		$date_paid      = ( method_exists( $order, 'get_date_paid' ) && $order->get_date_paid() ) ? $this->format_jalali_ts( $order->get_date_paid()->getTimestamp(), 'full' ) : '';
		$date_completed = ( method_exists( $order, 'get_date_completed' ) && $order->get_date_completed() ) ? $this->format_jalali_ts( $order->get_date_completed()->getTimestamp(), 'full' ) : '';
		$customer_ip    = method_exists( $order, 'get_customer_ip_address' ) ? (string) $order->get_customer_ip_address() : '';

		$cid         = (int) $order->get_customer_id();
		$total_spent = $cid > 0 && function_exists( 'wc_get_customer_total_spent' ) ? (float) wc_get_customer_total_spent( $cid ) : (float) $order->get_total();

		$refunded  = (float) $order->get_total_refunded();
		$remaining = max( 0.0, (float) $order->get_total() - $refunded );

		$row['addr']               = $addr;
		$row['postcode']           = $postcode;
		$row['billing']            = $billing_obj;
		$row['shipping']           = $shipping_obj;
		$row['transactionId']      = $order->get_transaction_id();
		$row['receiptUrl']         = Rasadkhaneh_Telegram::get_order_receipt_url( $order );
		$row['receiptRevision']    = '' !== $row['receiptUrl'] ? hash( 'sha256', $row['receiptUrl'] ) : '';
		$receipt                  = Rasadkhaneh_Telegram::receipt_record( $order, $row['receiptRevision'] );
		$review_labels            = array( 'approve' => 'approved', 'reject' => 'rejected' );
		$row['receiptStatus']      = $review_labels[ $receipt['decision'] ?? '' ] ?? ( Rasadkhaneh_Telegram::order_accepts_receipts( $order ) ? 'pending' : 'unavailable' );
		$row['receiptRef']         = (string) $order->get_meta( '_rasadkhaneh_receipt_ref', true );
		$row['receiptCardLast4']   = (string) $order->get_meta( '_rasadkhaneh_receipt_card_last4', true );
		$row['receiptRejectReason'] = (string) $order->get_meta( '_rasadkhaneh_receipt_reject_reason', true );
		$row['datePaid']           = $date_paid;
		$row['dateCompleted']      = $date_completed;
		$row['customerIp']         = $customer_ip;
		$row['customerId']         = $cid;
		$row['customerEditUrl']    = $cid > 0 ? get_edit_user_link( $cid ) : '';
		$row['customerTotalSpent'] = $total_spent;
		$row['coupons']            = $coupons;
		$row['items']              = $items;
		$row['fees']               = $fees;
		$row['ship']               = (float) $order->get_shipping_total();
		$row['disc']               = (float) $order->get_discount_total();
		$row['tax']                = (float) $order->get_total_tax();
		$row['refunded']           = $refunded;
		$row['remainingRefund']    = $remaining;
		$row['subtotal']           = (float) $order->get_subtotal();
		$row['notes']              = $notes;
		$edit_url                   = $order->get_edit_order_url();
		$row['editUrl']             = $edit_url ? add_query_arg( 'rasadkhaneh_native', '1', $edit_url ) : '';
		$row['customerTrackingUrl'] = class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_tracking_url( $order ) : '';
		$row['carrierTrackingUrl']  = ( class_exists( 'Rasadkhaneh_Tracking' ) && ! empty( $row['trackingCode'] ) )
			? Rasadkhaneh_Tracking::get_carrier_tracking_url( $row['trackingCarrier'], $row['trackingCode'] )
			: '';
		$row['createdVia']          = (string) $order->get_created_via();
		$row['isItemsEditable']     = $this->is_order_items_editable( $order );
		$row['orderCount']          = $row['customerOrderCount'];
		$raw_weight_unit            = (string) get_option( 'woocommerce_weight_unit', 'kg' );
		$weight_unit_map            = array(
			'kg'  => __( 'کیلوگرم', 'rasadkhaneh' ),
			'g'   => __( 'گرم', 'rasadkhaneh' ),
			'lbs' => __( 'پوند', 'rasadkhaneh' ),
			'oz'  => __( 'اونس', 'rasadkhaneh' ),
		);
		$row['totalWeight']         = round( $total_weight, 3 );
		$row['weightUnit']          = $weight_unit_map[ $raw_weight_unit ] ?? $raw_weight_unit;
		$row['isPaid']              = method_exists( $order, 'is_paid' ) ? (bool) $order->is_paid() : false;
		$printed_meta               = class_exists( 'Rasadkhaneh_Print' ) ? $order->get_meta( Rasadkhaneh_Print::PRINTED_META_KEY, true ) : array();
		$row['printedTypes']        = is_array( $printed_meta ) ? $printed_meta : array();
		$row['invoiceShare']        = class_exists( 'Rasadkhaneh_Print' ) ? Rasadkhaneh_Print::get_existing_share_info( $order ) : null;
		$row['smsLogs']             = class_exists( 'Rasadkhaneh_Sms_Log' ) ? Rasadkhaneh_Sms_Log::instance()->get_order_logs( $order->get_id(), 5 ) : array();
		return $row;
	}

	/**
	 * Compute the 30-day / previous-30-day totals for the dashboard KPIs.
	 *
	 * Uses paginated ID queries plus a single meta aggregate per status rather
	 * than hydrating thousands of order objects. Falls back to object hydration
	 * for stores on pre-8.2 WooCommerce where the aggregate SQL API is absent.
	 *
	 * @param int $window_start  Start of the "previous 30 days" window (UTC ts).
	 * @param int $prev_start    Same as $window_start (kept for readability).
	 * @param int $window_end    End of today (UTC ts).
	 * @return array{total30:float,count30:int,prev_total30:float,prev_count30:int}
	 */
	private function get_stats_aggregates( $window_start, $prev_start, $window_end ) {
		$cache_key = 'rasadkhaneh_stats_agg_' . md5( (string) $window_start . '|' . (string) $window_end );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$out = array(
			'total30'      => 0.0,
			'count30'      => 0,
			'prev_total30' => 0.0,
			'prev_count30' => 0,
		);

		$valid_statuses = array( 'wc-completed', 'wc-processing', 'wc-on-hold' );

		/*
		 * Preferred path: one grouped query per window. wc_get_orders() with
		 * paginate=true still instantiates objects, so for the 30-day totals we
		 * ask only for IDs and then sum totals with a single direct aggregate.
		 */
		// HPOS keeps order totals in wc_orders: one SQL SUM replaces N hydrations.
		$use_aggregate_sql = $this->is_hpos_enabled();
		global $wpdb;

		$windows = array(
			'current'  => array(
				'date' => gmdate( 'Y-m-d H:i:s', $window_start ) . '...' . gmdate( 'Y-m-d H:i:s', $window_end ),
				'total' => 'total30',
				'count' => 'count30',
			),
			'previous' => array(
				'date' => gmdate( 'Y-m-d H:i:s', $prev_start - ( 30 * DAY_IN_SECONDS ) ) . '...' . gmdate( 'Y-m-d H:i:s', $window_start - 1 ),
				'total' => 'prev_total30',
				'count' => 'prev_count30',
			),
		);

		foreach ( $windows as $win ) {
			$ids = wc_get_orders(
				array(
					'type'         => 'shop_order',
					'status'       => $valid_statuses,
					'date_created' => $win['date'],
					'limit'        => -1,
					'return'       => 'ids',
					'orderby'      => 'none',
				)
			);

			if ( ! is_array( $ids ) ) {
				continue;
			}

			$out[ $win['count'] ] = count( $ids );

			if ( $use_aggregate_sql && ! empty( $ids ) ) {
				if ( isset( $wpdb ) && is_object( $wpdb ) ) {
					$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
					$sum          = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
						$wpdb->prepare(
							"SELECT COALESCE(SUM(total_amount),0) FROM {$wpdb->prefix}wc_orders WHERE id IN ($placeholders)", // phpcs:ignore WordPress.DB.PreparedSQL
							$ids
						)
					);
					$out[ $win['total'] ] = (float) $sum;
					continue;
				}
			}

			// Fallback: hydrate only this window (still far smaller than 60 days).
			$sum = 0.0;
			foreach ( array_chunk( $ids, 100 ) as $chunk ) {
				foreach ( $chunk as $oid ) {
					$o = wc_get_order( $oid );
					if ( $o instanceof WC_Order && ! ( $o instanceof WC_Order_Refund ) ) {
						$sum += (float) $o->get_total();
					}
				}
			}
			$out[ $win['total'] ] = $sum;
		}

		set_transient( $cache_key, $out, 5 * MINUTE_IN_SECONDS );
		return $out;
	}

	private function compute_all_status_counts() {
		$status_counts = array( 'all' => 0, 'trash' => 0 );
		$all_statuses  = Rasadkhaneh_Admin::order_statuses();
		$total_all     = 0;

		foreach ( $all_statuses as $k => $label ) {
			$slug    = $this->normalize_status( $k );
			$wc_slug = $this->wc_status( $slug );
			$count   = 0;
			if ( function_exists( 'wc_orders_count' ) ) {
				$count = (int) wc_orders_count( $wc_slug );
			} else {
				$counts_obj = wp_count_posts( 'shop_order' );
				$prop       = 'wc-' . $wc_slug;
				$count      = ( is_object( $counts_obj ) && isset( $counts_obj->$prop ) ) ? (int) $counts_obj->$prop : 0;
			}
			$status_counts[ $slug ] = $count;
			$total_all             += $count;
		}
		$status_counts['all'] = $total_all;

		// Count trashed orders reliably in both HPOS and Legacy CPT
		$trash_res = wc_get_orders(
			array(
				'type'     => 'shop_order',
				'status'   => 'trash',
				'limit'    => 1,
				'paginate' => true,
				'return'   => 'ids',
			)
		);
		$status_counts['trash'] = ( is_object( $trash_res ) && isset( $trash_res->total ) ) ? (int) $trash_res->total : 0;

		return $status_counts;
	}

	private function get_latest_order_id() {
		$latest = wc_get_orders(
			array(
				'type'    => 'shop_order',
				'status'  => array_keys( Rasadkhaneh_Admin::order_statuses() ),
				'limit'   => 1,
				'orderby' => 'ID',
				'order'   => 'DESC',
				'return'  => 'ids',
			)
		);
		return ( is_array( $latest ) && ! empty( $latest ) ) ? (int) $latest[0] : 0;
	}

	private function intersect_order_ids( &$args, array $candidate_ids ) {
		$key          = $this->is_hpos_enabled() ? 'id' : 'post__in';
		$clean_cands  = array_values( array_unique( array_filter( array_map( 'absint', $candidate_ids ) ) ) );
		if ( isset( $args[ $key ] ) && is_array( $args[ $key ] ) ) {
			if ( array( 0 ) === $args[ $key ] ) {
				return;
			}
			$merged       = array_values( array_intersect( $args[ $key ], $clean_cands ) );
			$args[ $key ] = empty( $merged ) ? array( 0 ) : $merged;
		} else {
			$args[ $key ] = empty( $clean_cands ) ? array( 0 ) : $clean_cands;
		}
	}

	private function apply_search_to_args( &$args, $search, $status_context = 'all' ) {
		$search = trim( $this->normalize_digits( $search ) );
		if ( '' === $search ) {
			return;
		}

		$clean_id = trim( ltrim( $search, '#' ) );

		// Normalize formatted phone numbers like +98912... or 0912-111-2233 so digit/phone search catches them
		$phone_norm = preg_replace( '/[\s\-\(\)]+/', '', $clean_id );
		if ( 0 === strpos( $phone_norm, '+98' ) && strlen( $phone_norm ) >= 12 ) {
			$phone_norm = '0' . substr( $phone_norm, 3 );
		} elseif ( 0 === strpos( $phone_norm, '989' ) && 12 === strlen( $phone_norm ) ) {
			$phone_norm = '0' . substr( $phone_norm, 2 );
		}
		if ( ctype_digit( $phone_norm ) && strlen( $phone_norm ) >= 10 ) {
			$clean_id = $phone_norm;
		}

		if ( strpos( $search, '#' ) === 0 && ctype_digit( $clean_id ) ) {
			$order = wc_get_order( absint( $clean_id ) );
			if ( $this->is_real_order( $order ) ) {
				$this->intersect_order_ids( $args, array( $order->get_id() ) );
				return;
			}
		}

		if ( ctype_digit( $clean_id ) ) {
			$matched_ids = array();
			if ( strlen( $clean_id ) <= 9 ) {
				$maybe_order = wc_get_order( absint( $clean_id ) );
				if ( $this->is_real_order( $maybe_order ) ) {
					$matched_ids[] = $maybe_order->get_id();
				}
			}

			$search_statuses = ( 'trash' === $status_context ) ? 'trash' : array_keys( Rasadkhaneh_Admin::order_statuses() );
			$phone_args      = array(
				'type'   => 'shop_order',
				'status' => $search_statuses,
				'limit'  => 200,
				'return' => 'ids',
				's'      => $clean_id,
			);
			if ( $this->is_hpos_enabled() ) {
				$phone_args['search_filter'] = 'all';
			}
			$found_by_s = wc_get_orders( $phone_args );
			if ( is_array( $found_by_s ) ) {
				$matched_ids = array_values( array_unique( array_merge( $matched_ids, array_map( 'absint', $found_by_s ) ) ) );
			}

			$by_phone = wc_get_orders(
				array(
					'type'          => 'shop_order',
					'status'        => $search_statuses,
					'billing_phone' => $clean_id,
					'limit'         => 100,
					'return'        => 'ids',
				)
			);
			if ( is_array( $by_phone ) && ! empty( $by_phone ) ) {
				$matched_ids = array_values( array_unique( array_merge( $matched_ids, array_map( 'absint', $by_phone ) ) ) );
			}

			// Also search tracking code match
			$by_tracking = wc_get_orders(
				array(
					'type'       => 'shop_order',
					'status'     => $search_statuses,
					'meta_key'   => '_rasadkhaneh_tracking_code', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value' => $clean_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'limit'      => 50,
					'return'     => 'ids',
				)
			);
			if ( is_array( $by_tracking ) && ! empty( $by_tracking ) ) {
				$matched_ids = array_values( array_unique( array_merge( $matched_ids, array_map( 'absint', $by_tracking ) ) ) );
			}

			$this->intersect_order_ids( $args, $matched_ids );
			return;
		}

		$args['s'] = $search;
		if ( $this->is_hpos_enabled() ) {
			$args['search_filter'] = 'all';
		}
	}

	public function rasadkhaneh_get_stats() {
		$this->verify( 'rh_view_orders' );

		$now_utc     = time();
		$today_b     = $this->get_local_day_bounds_utc( 0 );
		$yesterday_b = $this->get_local_day_bounds_utc( 1 );
		$days30_b    = $this->get_local_day_bounds_utc( 29 );
		$days60_b    = $this->get_local_day_bounds_utc( 59 );

		/*
		 * Performance: this endpoint used to hydrate up to 3000 full order objects
		 * on *every* dashboard load (3000+ DB roundtrips plus a heavy object graph)
		 * only to compute aggregates. A busy 60-day window paid ~2s per page view.
		 *
		 * The aggregate figures that must cover the full 60-day window are now
		 * computed with paginated COUNT/SUM style queries in get_stats_aggregates(),
		 * and only a bounded newest-first pool is hydrated for the day-bucket series.
		 */
		$recent_pool = (int) apply_filters( 'rasadkhaneh_stats_recent_pool', 250 );
		$recent_pool = max( 50, min( 3000, $recent_pool ) );

		$recent_orders = wc_get_orders(
			array(
				'type'         => 'shop_order',
				'limit'        => $recent_pool,
				'return'       => 'objects',
				'orderby'      => 'date',
				'order'        => 'DESC',
				'date_created' => $days60_b['start_utc'] . '...' . $today_b['end_utc'],
				'status'       => array_keys( Rasadkhaneh_Admin::order_statuses() ),
			)
		);

		$paid_statuses = wc_get_is_paid_statuses();
		$valid_aov_set = array( 'completed', 'processing', 'on-hold' );
		$pending_set   = array( 'pending', 'on-hold', 'processing' );

		$today_count     = 0;
		$yesterday_count = 0;
		$today_sales     = 0.0;
		$yesterday_sales = 0.0;

		// 30/60-day comparison is computed without hydrating the whole window.
		$agg          = $this->get_stats_aggregates( $days30_b['start_utc'], $days60_b['start_utc'], $today_b['end_utc'] );
		$total30      = (float) $agg['total30'];
		$count30      = (int) $agg['count30'];
		$prev_total30 = (float) $agg['prev_total30'];
		$prev_count30 = (int) $agg['prev_count30'];

		$days7_bounds = array();
		for ( $i = 6; $i >= 0; $i-- ) {
			$b              = $this->get_local_day_bounds_utc( $i );
			$days7_bounds[] = array(
				'start'   => $b['start_utc'],
				'end'     => $b['end_utc'],
				'label'   => 0 === $i ? __( 'امروز', 'rasadkhaneh' ) : $this->format_jalali_ts( $b['start_utc'], 'weekday' ),
				'count'   => 0,
				'sales'   => 0.0,
				'pending' => 0,
			);
		}

		$aov_buckets = array();
		for ( $i = 7; $i >= 0; $i-- ) {
			$b_end         = $this->get_local_day_bounds_utc( $i * 4 );
			$b_start       = $this->get_local_day_bounds_utc( min( 29, $i * 4 + 3 ) );
			$aov_buckets[] = array(
				'start' => $b_start['start_utc'],
				'end'   => $b_end['end_utc'],
				'label' => 0 === $i ? __( 'امروز', 'rasadkhaneh' ) : $this->format_jalali_ts( $b_end['end_utc'], 'short' ),
				'total' => 0.0,
				'count' => 0,
			);
		}

		foreach ( $recent_orders as $o ) {
			if ( ! $this->is_real_order( $o ) ) {
				continue;
			}
			$created = $o->get_date_created();
			if ( ! $created ) {
				continue;
			}
			$ts      = $created->getTimestamp();
			$st      = $o->get_status();
			$amt     = (float) $o->get_total();
			$is_paid = in_array( $st, $paid_statuses, true ) || $o->is_paid();

			if ( $ts >= $today_b['start_utc'] && $ts <= $today_b['end_utc'] ) {
				$today_count++;
				if ( $is_paid ) {
					$today_sales += $amt;
				}
			} elseif ( $ts >= $yesterday_b['start_utc'] && $ts <= $yesterday_b['end_utc'] ) {
				$yesterday_count++;
				if ( $is_paid ) {
					$yesterday_sales += $amt;
				}
			}

			if ( $ts >= $days7_bounds[0]['start'] ) {
				foreach ( $days7_bounds as $idx => $db ) {
					if ( $ts >= $db['start'] && $ts <= $db['end'] ) {
						$days7_bounds[ $idx ]['count']++;
						if ( $is_paid ) {
							$days7_bounds[ $idx ]['sales'] += $amt;
						}
						if ( in_array( $st, $pending_set, true ) ) {
							$days7_bounds[ $idx ]['pending']++;
						}
						break;
					}
				}
			}

			if ( $ts >= $days30_b['start_utc'] && in_array( $st, $valid_aov_set, true ) ) {
				foreach ( $aov_buckets as $idx => $ab ) {
					if ( $ts >= $ab['start'] && $ts <= $ab['end'] ) {
						$aov_buckets[ $idx ]['total'] += $amt;
						$aov_buckets[ $idx ]['count']++;
						break;
					}
				}
			}
		}

		$status_counts = $this->compute_all_status_counts();
		$pending_count = ( $status_counts['pending'] ?? 0 ) + ( $status_counts['onhold'] ?? 0 ) + ( $status_counts['processing'] ?? 0 );

		$urgent_cutoff = $now_utc - DAY_IN_SECONDS;
		$urgent_res    = wc_get_orders(
			array(
				'type'         => 'shop_order',
				'status'       => array( 'wc-pending', 'wc-on-hold', 'wc-processing' ),
				'date_created' => '<' . $urgent_cutoff,
				'limit'        => 1,
				'paginate'     => true,
				'return'       => 'ids',
			)
		);
		$urgent_count = ( is_object( $urgent_res ) && isset( $urgent_res->total ) ) ? (int) $urgent_res->total : 0;

		$aov30      = $count30 > 0 ? ( $total30 / $count30 ) : 0;
		$prev_aov30 = $prev_count30 > 0 ? ( $prev_total30 / $prev_count30 ) : 0;

		$series7         = array();
		$pending_series7 = array();
		foreach ( $days7_bounds as $db ) {
			$series7[] = array(
				'label' => $db['label'],
				'count' => $db['count'],
				'sales' => $db['sales'],
			);
			$pending_series7[] = array(
				'label' => $db['label'],
				'count' => $db['pending'],
			);
		}

		$aov_series = array();
		foreach ( $aov_buckets as $ab ) {
			$aov_series[] = array(
				'label' => $ab['label'],
				'value' => $ab['count'] > 0 ? ( $ab['total'] / $ab['count'] ) : 0,
			);
		}

		wp_send_json_success(
			array(
				'todayCount'     => $today_count,
				'yesterdayCount' => $yesterday_count,
				'todaySales'     => $today_sales,
				'yesterdaySales' => $yesterday_sales,
				'pendingCount'   => $pending_count,
				'urgentCount'    => $urgent_count,
				'aov30'          => $aov30,
				'prevAov30'      => $prev_aov30,
				'sales30'        => $total30,
				'orders30'       => $count30,
				'totalOrdersAll' => $status_counts['all'] ?? 0,
				'latestOrderId'  => $this->get_latest_order_id(),
				'statusCounts'   => $status_counts,
				'series7'        => $series7,
				'pendingSeries7' => $pending_series7,
				'aovSeries'      => $aov_series,
			)
		);
	}

	public function rasadkhaneh_get_reports() {
		$this->verify( 'rh_view_reports' );
		wp_send_json_success( $this->get_report_data() );
	}

	public function rasadkhaneh_export_report_csv() {
		$this->verify( 'rh_view_reports' );
		$report = $this->get_report_data();
		$stream = fopen( 'php://temp', 'w+' );
		fwrite( $stream, "\xEF\xBB\xBF" );
		$write = function ( $row ) use ( $stream ) {
			fputcsv( $stream, array_map( array( $this, 'escape_csv_cell' ), $row ), ',', '"', '' );
		};
		$write( array( 'Metric', 'Current', 'Previous' ) );
		foreach ( $report as $key => $value ) {
			if ( ! is_array( $value ) ) {
				$write( array( $key, $value, $report['prev'][ $key ] ?? '' ) );
			}
		}
		$sections = array(
			'chart'       => array( 'label', 'sales', 'count' ),
			'byStatus'    => array( 'status', 'label', 'count', 'total', 'sharePct' ),
			'byGateway'   => array( 'gateway', 'title', 'count', 'total', 'sharePct' ),
			'topProducts' => array( 'id', 'name', 'qty', 'total', 'sharePct' ),
			'topCities'   => array( 'city', 'count', 'total', 'sharePct' ),
		);
		foreach ( $sections as $section => $columns ) {
			$write( array( $section ) );
			$write( $columns );
			foreach ( $report[ $section ] as $row ) {
				$write( array_map( static function ( $key ) use ( $row ) { return $row[ $key ]; }, $columns ) );
			}
		}
		rewind( $stream );
		$csv = stream_get_contents( $stream );
		fclose( $stream );
		wp_send_json_success( array(
			'csv'      => base64_encode( $csv ),
			'filename' => 'rasadkhaneh-report-' . $report['dateFrom'] . '-to-' . $report['dateTo'] . '.csv',
		) );
	}

	private function get_report_data() {
		$days = is_scalar( $_POST['days'] ?? null ) ? (int) $_POST['days'] : 30;
		if ( ! in_array( $days, array( 7, 30, 90, 365 ), true ) ) {
			$days = 30;
		}
		$today = $this->get_local_day_bounds_utc()['local_dt'];
		$dates = array();
		foreach ( array( 'date_from', 'date_to' ) as $key ) {
			$raw = $_POST[ $key ] ?? '';
			if ( '' === $raw ) {
				continue;
			}
			$raw = is_string( $raw ) ? trim( $this->normalize_digits( wp_unslash( $raw ) ) ) : '';
			$ts  = $this->parse_date_filter_utc( $raw, 'date_to' === $key );
			$dt  = null === $ts ? null : $today->setTimestamp( $ts );
			if ( ! $dt || $dt->format( 'Y-m-d' ) !== $raw ) {
				wp_send_json_error( array( 'message' => __( 'تاریخ گزارش نامعتبر است.', 'rasadkhaneh' ) ), 400 );
			}
			$dates[ $key ] = $dt->setTime( 0, 0 );
		}
		$to   = $dates['date_to'] ?? $today;
		$from = $dates['date_from'] ?? $to->modify( '-' . ( $days - 1 ) . ' days' )->setTime( 0, 0 );
		if ( $from > $to ) {
			wp_send_json_error( array( 'message' => __( 'بازه گزارش نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}
		$from_day = $from->format( 'Y-m-d' );
		$to_day   = $to->format( 'Y-m-d' );
		$version  = (int) get_option( 'rasadkhaneh_reports_cache_ver', 1 );
		$key      = "rasadkhaneh_rep_{$version}_{$days}_{$from_day}_{$to_day}_" . $today->format( 'Y-m-d' );
		if ( ! in_array( $_POST['force'] ?? '', array( '1', 1 ), true ) ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		// Count calendar dates, not elapsed UTC seconds (a local day may span 23 or 25 hours).
		$days = ( new DateTimeImmutable( $from_day, new DateTimeZone( 'UTC' ) ) )->diff( new DateTimeImmutable( $to_day, new DateTimeZone( 'UTC' ) ) )->days + 1;
		$report = $this->aggregate_report( $from, $to, $today, $days );
		$report['days']     = $days;
		$report['dateFrom'] = $from_day;
		$report['dateTo']   = $to_day;
		set_transient( $key, $report, 5 * MINUTE_IN_SECONDS );
		return $report;
	}

	private function aggregate_report( $from, $to, $today, $days ) {
		global $wpdb;
		$hpos = $this->is_hpos_enabled();
		if ( $hpos ) {
			$orders   = "{$wpdb->prefix}wc_orders";
			$id       = 'o.id';
			$date     = 'o.date_created_gmt';
			$status   = 'o.status';
			$type     = 'o.type';
			$total    = 'COALESCE(o.total_amount, 0)';
			$shipping = 'COALESCE(op.shipping_total_amount, 0)';
			$discount = 'COALESCE(op.discount_total_amount, 0)';
			$tax      = '(COALESCE(o.tax_amount, 0) + COALESCE(op.shipping_tax_amount, 0))';
			$refund   = "COALESCE((SELECT -SUM(r.total_amount) FROM $orders r WHERE r.parent_order_id = $id AND r.type = 'shop_order_refund'), 0)";
			$gateway  = "COALESCE(o.payment_method, '')";
			$title    = "COALESCE(o.payment_method_title, '')";
			$op_join  = "LEFT JOIN {$wpdb->prefix}wc_order_operational_data op ON op.order_id = $id";
			$city_join = "LEFT JOIN {$wpdb->prefix}wc_order_addresses sa ON sa.order_id = $id AND sa.address_type = 'shipping'
			              LEFT JOIN {$wpdb->prefix}wc_order_addresses ba ON ba.order_id = $id AND ba.address_type = 'billing'";
			$city     = "COALESCE(NULLIF(TRIM(sa.city), ''), NULLIF(TRIM(ba.city), ''))";
		} else {
			$orders = $wpdb->posts;
			$id     = 'o.ID';
			$date   = 'o.post_date_gmt';
			$status = 'o.post_status';
			$type   = 'o.post_type';
			$meta   = static function ( $key, $default = '0' ) use ( $wpdb ) {
				return "COALESCE((SELECT m.meta_value FROM {$wpdb->postmeta} m WHERE m.post_id = o.ID AND m.meta_key = '$key' ORDER BY m.meta_id LIMIT 1), $default)";
			};
			$total    = "CAST({$meta('_order_total')} AS DECIMAL(26,8))";
			$shipping = "CAST({$meta('_order_shipping')} AS DECIMAL(26,8))";
			$discount = "CAST({$meta('_cart_discount')} AS DECIMAL(26,8))";
			$tax      = "({$meta('_order_tax')} + {$meta('_order_shipping_tax')})";
			$refund   = "COALESCE((SELECT SUM(m.meta_value) FROM $orders r JOIN {$wpdb->postmeta} m ON m.post_id = r.ID AND m.meta_key = '_refund_amount'
			                       WHERE r.post_parent = $id AND r.post_type = 'shop_order_refund'), 0)";
			$gateway  = $meta( '_payment_method', "''" );
			$title    = $meta( '_payment_method_title', "''" );
			$op_join  = $city_join = '';
			$city     = "COALESCE(NULLIF(TRIM({$meta('_shipping_city', 'NULL')}), ''), NULLIF(TRIM({$meta('_billing_city', 'NULL')}), ''))";
		}

		$chart = array();
		$utc   = static function ( $dt ) { return gmdate( 'Y-m-d H:i:s', $dt->getTimestamp() ); };
		$span  = (int) ceil( $days / 14 );
		$end   = $to->modify( '+1 day' )->setTime( 0, 0 );
		$prev  = $from->modify( "-$days days" )->setTime( 0, 0 );
		$bucket = "CASE WHEN $date < %s THEN -1";
		$bounds = array( $utc( $from ) );
		for ( $ago = (int) floor( ( $days - 1 ) / $span ) * $span; $ago >= 0; $ago -= $span ) {
			$day = $to->modify( "-$ago days" );
			$bucket  .= " WHEN $date < %s THEN " . count( $chart );
			$bounds[] = $utc( $day->modify( '+1 day' )->setTime( 0, 0 ) );
			$chart[]  = array(
				'label' => $day->format( 'Y-m-d' ) === $today->format( 'Y-m-d' ) ? __( 'امروز', 'rasadkhaneh' ) : $this->format_jalali_ts( $day->getTimestamp(), 'short' ),
				'sales' => 0.0,
				'count' => 0,
			);
		}
		$bucket = $wpdb->prepare( "$bucket END", $bounds );
		$statuses = array_keys( Rasadkhaneh_Admin::order_statuses() );
		$paid = array_values( array_intersect( $statuses, array_map( static function ( $s ) { return 'wc-' . $s; }, wc_get_is_paid_statuses() ) ) );
		$list = static function ( $values ) use ( $wpdb ) {
			return $values ? $wpdb->prepare( implode( ',', array_fill( 0, count( $values ), '%s' ) ), $values ) : 'NULL';
		};
		$range = static function ( $start, $before ) use ( $wpdb, $utc, $date, $type ) {
			return $wpdb->prepare( "$type = 'shop_order' AND $date >= %s AND $date < %s", $utc( $start ), $utc( $before ) );
		};
		$both        = $range( $prev, $end ) . " AND $status IN (" . $list( $statuses ) . ')';
		$paid_filter = " AND $status IN (" . $list( $paid ) . ')';
		$paid_where  = $range( $from, $end ) . $paid_filter;
		$read = static function ( $sql ) use ( $wpdb ) {
			$rows = $wpdb->get_results( $sql, ARRAY_A );
			if ( $wpdb->last_error ) {
				wp_send_json_error( array( 'message' => __( 'دریافت داده‌های گزارش ناموفق بود.', 'rasadkhaneh' ) ), 500 );
			}
			return $rows;
		};

		$summary = array( 'grossSales' => 0.0, 'netSales' => 0.0, 'paidOrdersCount' => 0, 'aov' => 0, 'itemsSold' => 0 );
		$previous = $summary;
		$current  = $summary + array( 'allOrdersCount' => 0, 'shippingTotal' => 0.0, 'discountTotal' => 0.0, 'refundedTotal' => 0.0 );
		$by_status = array();
		$rows = $read( "SELECT $status AS status, $bucket AS bucket, COUNT(*) AS count, SUM($total) AS gross,
		                       SUM(GREATEST(0, $total - $shipping - $tax - $refund)) AS net,
		                       SUM(GREATEST(0, $total - $refund)) AS sales, SUM($shipping) AS shipping,
		                       SUM($discount) AS discount, SUM($refund) AS refund
		                FROM $orders o $op_join WHERE $both GROUP BY status, bucket" );
		foreach ( $rows as $row ) {
			$count   = (int) $row['count'];
			$is_paid = in_array( $row['status'], $paid, true );
			$i       = (int) $row['bucket'];
			if ( $i < 0 ) {
				if ( $is_paid ) {
					$previous['grossSales']      += (float) $row['gross'];
					$previous['netSales']        += (float) $row['net'];
					$previous['paidOrdersCount'] += $count;
				}
				continue;
			}
			$st = $this->normalize_status( $row['status'] );
			if ( ! isset( $by_status[ $st ] ) ) {
				$by_status[ $st ] = array( 'status' => $st, 'label' => $this->status_label( $st ), 'count' => 0, 'total' => 0.0 );
			}
			$by_status[ $st ]['count']  += $count;
			$by_status[ $st ]['total']  += (float) $row['gross'];
			$current['allOrdersCount'] += $count;
			$current['refundedTotal']  += (float) $row['refund'];
			$chart[ $i ]['count']      += $count;
			if ( $is_paid ) {
				$chart[ $i ]['sales']        += (float) $row['sales'];
				$current['grossSales']      += (float) $row['gross'];
				$current['netSales']        += (float) $row['net'];
				$current['paidOrdersCount'] += $count;
				$current['shippingTotal']   += (float) $row['shipping'];
				$current['discountTotal']   += (float) $row['discount'];
			}
		}
		foreach ( $chart as &$point ) {
			$point['sales'] = round( $point['sales'] );
		}
		unset( $point );
		$by_status = array_values( $by_status );
		usort( $by_status, static function ( $a, $b ) { return $b['count'] <=> $a['count']; } );

		$by_gateway = $read( "SELECT gateway, MAX(title) AS title, COUNT(*) AS count, SUM(total) AS total
		                      FROM (SELECT $gateway AS gateway, $title AS title, $total AS total FROM $orders o WHERE $paid_where) g
		                      GROUP BY gateway, CASE WHEN g.gateway = '' THEN g.title ELSE '' END ORDER BY total DESC, gateway, title" );
		$top_cities = $read( "SELECT city, COUNT(*) AS count, SUM(total) AS total
		                     FROM (SELECT $city AS city, $total AS total FROM $orders o $city_join WHERE $paid_where) c
		                     WHERE city IS NOT NULL GROUP BY city ORDER BY count DESC, city LIMIT 6" );

		$item_meta = static function ( $key ) use ( $wpdb ) {
			return "(SELECT m.meta_value FROM {$wpdb->prefix}woocommerce_order_itemmeta m WHERE m.order_item_id = i.order_item_id AND m.meta_key = '$key' ORDER BY m.meta_id LIMIT 1)";
		};
		$product_id = $item_meta( '_product_id' );
		$qty        = $item_meta( '_qty' );
		$line_total = $item_meta( '_line_total' );
		$lookup     = '';
		if ( $hpos ) {
			// Analytics may not have imported a newly created line yet.
			$lookup     = "LEFT JOIN {$wpdb->prefix}wc_order_product_lookup p ON p.order_item_id = i.order_item_id AND p.order_id = $id";
			$product_id = "COALESCE(p.product_id, $product_id)";
			$qty        = "COALESCE(p.product_qty, $qty)";
			$line_total = "COALESCE(p.product_net_revenue, $line_total)";
		}
		$item_from = "FROM $orders o JOIN {$wpdb->prefix}woocommerce_order_items i ON i.order_id = $id AND i.order_item_type = 'line_item' $lookup";
		$top_products = $read( "SELECT id, MAX(name) AS name, COALESCE(SUM(qty), 0) AS qty, COALESCE(SUM(total), 0) AS total
		                    FROM (SELECT COALESCE($product_id, 0) + 0 AS id, i.order_item_name AS name,
		                                 CAST($qty AS DECIMAL(26,8)) AS qty, CAST($line_total AS DECIMAL(26,8)) AS total
		                          $item_from WHERE $paid_where) p
		                    GROUP BY id, CASE WHEN p.id = 0 THEN p.name ELSE '' END ORDER BY total DESC, id, name LIMIT 8" );
		$item_where = $range( $prev, $end ) . $paid_filter;
		$is_current = $wpdb->prepare( "$date >= %s", $utc( $from ) );
		$item_totals = $read( "SELECT SUM(CASE WHEN $is_current THEN $qty ELSE 0 END) AS qty,
		                              SUM(CASE WHEN $is_current THEN 0 ELSE $qty END) AS prev_qty,
		                              SUM(CASE WHEN $is_current THEN $line_total ELSE 0 END) AS revenue
		                       $item_from WHERE $item_where" )[0];
		$previous['itemsSold'] = (int) $item_totals['prev_qty'];
		$current['itemsSold']  = (int) $item_totals['qty'];
		$product_total        = (float) $item_totals['revenue'];

		$pct = static function ( $part, $whole ) { return $whole > 0 ? 100.0 * $part / $whole : 0; };
		foreach ( $by_status as &$row ) {
			$row['sharePct'] = $pct( $row['count'], $current['allOrdersCount'] );
		}
		foreach ( $by_gateway as &$row ) {
			$row['title']    = '' !== $row['title'] ? $row['title'] : __( 'نامشخص', 'rasadkhaneh' );
			$row['count']    = (int) $row['count'];
			$row['total']    = (float) $row['total'];
			$row['sharePct'] = $pct( $row['total'], $current['grossSales'] );
		}
		foreach ( $top_products as &$row ) {
			$row['id']       = (int) $row['id'];
			$row['qty']      = (int) $row['qty'];
			$row['total']    = (float) $row['total'];
			$row['sharePct'] = $pct( $row['total'], $product_total );
		}
		foreach ( $top_cities as &$row ) {
			$row['count']    = (int) $row['count'];
			$row['total']    = (float) $row['total'];
			$row['sharePct'] = $pct( $row['count'], $current['paidOrdersCount'] );
		}
		unset( $row );
		$previous['aov'] = $previous['paidOrdersCount'] ? $previous['grossSales'] / $previous['paidOrdersCount'] : 0;
		$current['aov']  = $current['paidOrdersCount'] ? $current['grossSales'] / $current['paidOrdersCount'] : 0;
		return $current + array(
			'prev'          => $previous,
			'successRate'   => $pct( $current['paidOrdersCount'], $current['allOrdersCount'] ),
			'dailyAvgSales' => $current['grossSales'] / $days,
			'chart'         => $chart,
			'byStatus'      => $by_status,
			'byGateway'     => $by_gateway,
			'topProducts'   => $top_products,
			'topCities'     => $top_cities,
		);
	}

	private function build_orders_query_args( $params ) {
		global $wpdb;

		$status          = sanitize_text_field( $params['status'] ?? 'all' );
		$search          = sanitize_text_field( $params['search'] ?? '' );
		$sort_key        = sanitize_text_field( $params['sort_key'] ?? 'date' );
		$sort_dir        = sanitize_text_field( $params['sort_dir'] ?? 'desc' );
		$date_from       = sanitize_text_field( $params['date_from'] ?? '' );
		$date_to         = sanitize_text_field( $params['date_to'] ?? '' );
		$payment_method  = sanitize_text_field( $params['payment_method'] ?? '' );
		$shipping_filter = sanitize_text_field( $params['shipping_filter'] ?? '' );
		$state_filter    = sanitize_text_field( $params['state_filter'] ?? '' );
		$city_filter     = sanitize_text_field( $params['city_filter'] ?? '' );
		$only_with_note  = ! empty( $params['only_with_note'] ) && '0' !== (string) $params['only_with_note'];
		$only_delayed    = ! empty( $params['only_delayed'] ) && '0' !== (string) $params['only_delayed'];
		$min_total       = isset( $params['min_total'] ) && '' !== trim( (string) $params['min_total'] ) ? (float) $this->normalize_digits( $params['min_total'] ) : null;
		$max_total       = isset( $params['max_total'] ) && '' !== trim( (string) $params['max_total'] ) ? (float) $this->normalize_digits( $params['max_total'] ) : null;

		$args = array(
			'return' => 'objects',
			'type'   => 'shop_order',
		);

		if ( 'trash' === $status ) {
			$args['status'] = 'trash';
		} elseif ( $status && 'all' !== $status ) {
			$wc_st          = $this->wc_status( $status );
			$args['status'] = $this->is_hpos_enabled() ? array( 'wc-' . $wc_st, $wc_st ) : array( 'wc-' . $wc_st );
		} else {
			$args['status'] = array_keys( Rasadkhaneh_Admin::order_statuses() );
		}

		// Delayed filter (+24h in pending/on-hold/processing)
		$from_ts = $this->parse_date_filter_utc( $date_from, false );
		$to_ts   = $this->parse_date_filter_utc( $date_to, true );

		if ( $only_delayed ) {
			$delayed_cutoff = time() - DAY_IN_SECONDS;
			$to_ts          = $to_ts ? min( $to_ts, $delayed_cutoff ) : $delayed_cutoff;
			if ( 'all' === $status ) {
				$args['status'] = $this->is_hpos_enabled()
					? array( 'wc-pending', 'pending', 'wc-on-hold', 'on-hold', 'wc-processing', 'processing' )
					: array( 'wc-pending', 'wc-on-hold', 'wc-processing' );
			} elseif ( ! in_array( $status, array( 'pending', 'onhold', 'processing' ), true ) ) {
				$this->intersect_order_ids( $args, array() );
			}
		}

		if ( $from_ts && $to_ts ) {
			if ( $from_ts > $to_ts ) {
				$this->intersect_order_ids( $args, array() );
			} else {
				$args['date_created'] = $from_ts . '...' . $to_ts;
			}
		} elseif ( $from_ts ) {
			$args['date_created'] = '>=' . $from_ts;
		} elseif ( $to_ts ) {
			$args['date_created'] = '<=' . $to_ts;
		}

		if ( '' !== $payment_method ) {
			$args['payment_method'] = $payment_method;
		}

		if ( '' !== $state_filter ) {
			$args['billing_state'] = $state_filter;
		}

		if ( '' !== $city_filter ) {
			$args['billing_city'] = $city_filter;
		}

		// Shipping method filter via woocommerce_order_items table (works identically in HPOS & Legacy)
		if ( '' !== $shipping_filter && isset( $wpdb ) ) {
			$items_tbl = $wpdb->prefix . 'woocommerce_order_items';
			$ship_ids  = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"SELECT DISTINCT order_id FROM {$items_tbl} WHERE order_item_type = 'shipping' AND order_item_name LIKE %s ORDER BY order_id DESC LIMIT 3000", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					'%' . $wpdb->esc_like( $shipping_filter ) . '%'
				)
			);
			$this->intersect_order_ids( $args, is_array( $ship_ids ) ? $ship_ids : array() );
		}

		// Customer note filter (HPOS & Legacy compatible)
		if ( $only_with_note && isset( $wpdb ) ) {
			if ( $this->is_hpos_enabled() ) {
				$orders_tbl = $wpdb->prefix . 'wc_orders';
				$note_ids   = $wpdb->get_col( "SELECT id FROM {$orders_tbl} WHERE type = 'shop_order' AND customer_note IS NOT NULL AND TRIM(customer_note) != '' ORDER BY id DESC LIMIT 3000" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			} else {
				$note_ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'shop_order' AND TRIM(post_excerpt) != '' ORDER BY ID DESC LIMIT 3000" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			}
			$this->intersect_order_ids( $args, is_array( $note_ids ) ? $note_ids : array() );
		}

		// Sort
		$order = ( 'asc' === strtolower( $sort_dir ) ) ? 'ASC' : 'DESC';
		if ( 'id' === $sort_key ) {
			$args['orderby'] = 'ID';
		} elseif ( 'total' === $sort_key ) {
			if ( $this->is_hpos_enabled() ) {
				$args['orderby'] = 'total';
			} else {
				$args['orderby']  = 'meta_value_num';
				$args['meta_key'] = '_order_total'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			}
		} else {
			$args['orderby'] = 'date';
		}
		$args['order'] = $order;

		if ( '' !== $search ) {
			$this->apply_search_to_args( $args, $search, $status );
		}

		if ( null !== $min_total || null !== $max_total ) {
			if ( $this->is_hpos_enabled() ) {
				$fq = array( 'relation' => 'AND' );
				if ( null !== $min_total ) {
					$fq[] = array(
						'field'   => 'total_amount',
						'value'   => $min_total,
						'compare' => '>=',
						'type'    => 'NUMERIC',
					);
				}
				if ( null !== $max_total ) {
					$fq[] = array(
						'field'   => 'total_amount',
						'value'   => $max_total,
						'compare' => '<=',
						'type'    => 'NUMERIC',
					);
				}
				$args['field_query'] = $fq;
			} else {
				$mq = array( 'relation' => 'AND' );
				if ( null !== $min_total ) {
					$mq[] = array(
						'key'     => '_order_total',
						'value'   => $min_total,
						'compare' => '>=',
						'type'    => 'NUMERIC',
					);
				}
				if ( null !== $max_total ) {
					$mq[] = array(
						'key'     => '_order_total',
						'value'   => $max_total,
						'compare' => '<=',
						'type'    => 'NUMERIC',
					);
				}
				$args['meta_query'] = $mq; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			}
		}

		return $args;
	}

	public function rasadkhaneh_get_orders() {
		$this->verify( 'rh_view_orders' );

		$page     = max( 1, absint( $_POST['page'] ?? 1 ) );
		$per_page = absint( $_POST['per_page'] ?? 8 );
		if ( $per_page < 1 ) {
			$per_page = 8;
		} elseif ( $per_page > 1000 ) {
			$per_page = 1000;
		}
		$sort_key = sanitize_text_field( wp_unslash( $_POST['sort_key'] ?? 'date' ) );
		$sort_dir = sanitize_text_field( wp_unslash( $_POST['sort_dir'] ?? 'desc' ) );

		$raw_params = wp_unslash( $_POST );
		$args       = $this->build_orders_query_args( $raw_params );

		$args['limit']    = $per_page;
		$args['paged']    = $page;
		$args['paginate'] = true;

		$result = wc_get_orders( $args );
		$total  = is_object( $result ) && isset( $result->total ) ? (int) $result->total : 0;
		$orders = is_object( $result ) && isset( $result->orders ) ? $result->orders : array();

		$max_pages = max( 1, (int) ceil( $total / $per_page ) );
		if ( $page > $max_pages && $total > 0 ) {
			$page          = $max_pages;
			$args['paged'] = $page;
			$result        = wc_get_orders( $args );
			$orders        = is_object( $result ) && isset( $result->orders ) ? $result->orders : array();
		}

		$rows          = array();
		$cust_cache    = array();
		$product_cache = array();
		foreach ( $orders as $order ) {
			if ( ! $this->is_real_order( $order ) ) {
				continue;
			}
			$rows[] = $this->order_to_row( $order, $cust_cache, $product_cache );
		}

		if ( 'name' === $sort_key ) {
			usort(
				$rows,
				function( $a, $b ) use ( $sort_dir ) {
					$cmp = strcmp( $a['name'], $b['name'] );
					return ( 'asc' === strtolower( $sort_dir ) ) ? $cmp : -$cmp;
				}
			);
		}

		$status_counts = $this->compute_all_status_counts();

		wp_send_json_success(
			array(
				'rows'          => $rows,
				'total'         => $total,
				'page'          => $page,
				'perPage'       => $per_page,
				'statusCounts'  => $status_counts,
				'latestOrderId' => $this->get_latest_order_id(),
			)
		);
	}


	public function rasadkhaneh_get_kanban() {
		$this->verify( 'rh_view_orders' );

		$per_col = absint( $_POST['per_col'] ?? 15 );
		if ( $per_col < 1 ) {
			$per_col = 15;
		} elseif ( $per_col > 50 ) {
			$per_col = 50;
		}
		$page       = max( 1, absint( $_POST['page'] ?? 1 ) );
		$raw_params = wp_unslash( $_POST );

		$wc_statuses = Rasadkhaneh_Admin::order_statuses();
		$all_slugs   = array();
		foreach ( array_keys( $wc_statuses ) as $k ) {
			$sl = preg_replace( '/^wc-/', '', $k );
			$sl = ( 'on-hold' === $sl ) ? 'onhold' : $sl;
			if ( ! in_array( $sl, array( 'draft', 'checkout-draft', 'trash', 'auto-draft' ), true ) ) {
				$all_slugs[] = $sl;
			}
		}

		$req_raw = sanitize_text_field( wp_unslash( $_POST['statuses'] ?? '' ) );
		if ( '' !== $req_raw ) {
			$req_slugs = array_values( array_filter( array_map( 'trim', explode( ',', $req_raw ) ) ) );
			$target_slugs = array_values( array_intersect( $req_slugs, $all_slugs ) );
			if ( empty( $target_slugs ) ) {
				$target_slugs = $all_slugs;
			}
		} else {
			$target_slugs = $all_slugs;
		}

		$columns       = array();
		$cust_cache    = array();
		$product_cache = array();

		foreach ( $target_slugs as $slug ) {
			$col_params           = $raw_params;
			$col_params['status'] = $slug;
			$args                 = $this->build_orders_query_args( $col_params );
			$args['limit']        = $per_col;
			$args['paged']        = $page;
			$args['paginate']     = true;

			$res    = wc_get_orders( $args );
			$total  = ( is_object( $res ) && isset( $res->total ) ) ? (int) $res->total : 0;
			$orders = ( is_object( $res ) && isset( $res->orders ) ) ? $res->orders : array();

			$rows        = array();
			$page_amount = 0.0;
			foreach ( $orders as $ord ) {
				if ( ! $this->is_real_order( $ord ) ) {
					continue;
				}
				$row          = $this->order_to_row( $ord, $cust_cache, $product_cache );
				$page_amount += (float) ( $row['total'] ?? 0 );
				$rows[]       = $row;
			}

			$columns[ $slug ] = array(
				'orders'      => $rows,
				'total'       => $total,
				'page'        => $page,
				'perCol'      => $per_col,
				'hasMore'     => ( $page * $per_col ) < $total,
				'pageAmount'  => round( $page_amount, 2 ),
			);
		}

		$status_counts = $this->compute_all_status_counts();

		wp_send_json_success(
			array(
				'columns'       => $columns,
				'statusCounts'  => $status_counts,
				'latestOrderId' => $this->get_latest_order_id(),
			)
		);
	}

	public function rasadkhaneh_get_matching_order_ids() {
		$this->verify( 'rh_view_orders' );
		$raw_params       = wp_unslash( $_POST );
		$args             = $this->build_orders_query_args( $raw_params );
		$args['limit']    = -1;
		$args['paged']    = 1;
		$args['paginate'] = false;
		$args['return']   = 'ids';

		$ids = wc_get_orders( $args );
		$ids = is_array( $ids ) ? array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ) : array();

		wp_send_json_success(
			array(
				'ids'   => $ids,
				'total' => count( $ids ),
			)
		);
	}

	public function rasadkhaneh_get_order() {
		$this->verify( 'rh_view_orders' );
		$id = absint( $_POST['order_id'] ?? 0 );
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'شناسه سفارش نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}
		$order = wc_get_order( $id );
		if ( ! $this->is_real_order( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}
		wp_send_json_success( array( 'order' => $this->order_to_detail( $order ) ) );
	}

	public function rasadkhaneh_get_orders_batch() {
		$this->verify( 'rh_view_orders' );
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', (array) $_POST['ids'] ) : array();
		$ids = array_values( array_unique( array_filter( $ids ) ) );
		if ( empty( $ids ) ) {
			wp_send_json_error( array( 'message' => __( 'هیچ سفارشی انتخاب نشده است.', 'rasadkhaneh' ) ), 400 );
		}
		$ids = array_slice( $ids, 0, 50 );
		$out = array();
		foreach ( $ids as $id ) {
			$order = wc_get_order( $id );
			if ( $this->is_real_order( $order ) ) {
				$out[] = $this->order_to_detail( $order );
			}
		}
		wp_send_json_success( array( 'orders' => $out ) );
	}

	public function rasadkhaneh_receipt_action() {
		$this->verify( 'rh_manage_receipts' );
		$id       = filter_var( $_POST['order_id'] ?? null, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
		$decision = sanitize_key( wp_unslash( $_POST['decision'] ?? '' ) );
		$revision = sanitize_text_field( wp_unslash( $_POST['receipt_revision'] ?? '' ) );
		$actor    = sanitize_text_field( wp_get_current_user()->display_name ) ?: __( 'مدیر فروشگاه', 'rasadkhaneh' );
		$result   = Rasadkhaneh_Telegram::instance()->review_receipt( $id, $decision, $revision, $actor );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), min( 599, max( 400, (int) $result->get_error_data() ) ) );
		}
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$ord_num = ( $result['order'] instanceof WC_Order ) ? $result['order']->get_order_number() : $id;
			$is_app  = ( 'approve' === $decision );
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'receipts',
				'action'       => $is_app ? 'receipt_approved' : 'receipt_rejected',
				'severity'     => $is_app ? 'success' : 'warning',
				'object_type'  => 'order',
				'object_id'    => (int) $id,
				'object_label' => '#' . $ord_num,
				'summary'      => $is_app
					? sprintf( __( 'فیش واریزی سفارش #%s تایید شد', 'rasadkhaneh' ), $ord_num )
					: sprintf( __( 'فیش واریزی سفارش #%s رد شد', 'rasadkhaneh' ), $ord_num ),
				'details'      => array(
					'تصمیم'  => $is_app ? 'تایید واریز' : 'رد فیش',
					'دلیل'   => sanitize_text_field( wp_unslash( $_POST['reject_reason'] ?? '' ) ),
				),
			) );
		}
		wp_send_json_success( array( 'order' => $this->order_to_detail( $result['order'] ), 'toast' => $result['toast'] ) );
	}

	public function rasadkhaneh_update_status() {
		$this->verify( 'rh_view_orders' );
		$id     = absint( $_POST['order_id'] ?? 0 );
		$status = sanitize_text_field( wp_unslash( $_POST['status'] ?? '' ) );
		if ( ! $id || ! $status ) {
			wp_send_json_error( array( 'message' => __( 'اطلاعات ارسالی ناقص است.', 'rasadkhaneh' ) ), 400 );
		}
		$order = wc_get_order( $id );
		if ( ! $this->is_real_order( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}
		$wc_status = $this->wc_status( $status );
		$allowed   = array_keys( Rasadkhaneh_Admin::order_statuses() );
		if ( ! in_array( 'wc-' . $wc_status, $allowed, true ) ) {
			wp_send_json_error( array( 'message' => __( 'وضعیت انتخاب‌شده معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}
		if ( 'trash' === $order->get_status() ) {
			$this->restore_order_item( $order );
			$order = wc_get_order( $id );
		}
		$old_status = $order->get_status();
		$order->update_status( $wc_status, __( 'تغییر وضعیت از طریق رصدخانه', 'rasadkhaneh' ), true );
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$st_map  = Rasadkhaneh_Admin::order_statuses();
			$old_lbl = $st_map[ 'wc-' . $old_status ] ?? $old_status;
			$new_lbl = $st_map[ 'wc-' . $wc_status ] ?? $wc_status;
			$ord_num = $order->get_order_number();
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'orders',
				'action'       => 'order_status_changed',
				'severity'     => in_array( $wc_status, array( 'cancelled', 'failed', 'refunded' ), true ) ? 'warning' : 'info',
				'object_type'  => 'order',
				'object_id'    => (int) $id,
				'object_label' => '#' . $ord_num,
				'summary'      => sprintf( __( 'وضعیت سفارش #%1$s از «%2$s» به «%3$s» تغییر یافت', 'rasadkhaneh' ), $ord_num, $old_lbl, $new_lbl ),
				'details'      => array( 'before' => array( 'وضعیت' => $old_lbl ), 'after' => array( 'وضعیت' => $new_lbl ) ),
			) );
		}
		wp_send_json_success(
			array(
				'order' => $this->order_to_detail( wc_get_order( $id ) ),
			)
		);
	}

	public function rasadkhaneh_add_note() {
		$this->verify( 'rh_view_orders' );
		$id            = absint( $_POST['order_id'] ?? 0 );
		$note          = sanitize_textarea_field( wp_unslash( $_POST['note'] ?? '' ) );
		$customer_note = ! empty( $_POST['customer_note'] ) && '0' !== $_POST['customer_note'] ? 1 : 0;
		if ( ! $id || '' === $note ) {
			wp_send_json_error( array( 'message' => __( 'متن یادداشت نمی‌تواند خالی باشد.', 'rasadkhaneh' ) ), 400 );
		}
		$order = wc_get_order( $id );
		if ( ! $this->is_real_order( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}
		$order->add_order_note( $note, $customer_note, true );
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$ord_num = $order->get_order_number();
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'orders',
				'action'       => 'order_note_added',
				'severity'     => 'info',
				'object_type'  => 'order',
				'object_id'    => (int) $id,
				'object_label' => '#' . $ord_num,
				'summary'      => sprintf( __( 'یادداشت %1$s برای سفارش #%2$s ثبت شد', 'rasadkhaneh' ), $customer_note ? 'مشتری' : 'داخلی', $ord_num ),
				'details'      => array( 'نوع یادداشت' => $customer_note ? 'ارسال به مشتری' : 'یادداشت داخلی', 'متن' => mb_substr( $note, 0, 240 ) ),
			) );
		}
		wp_send_json_success(
			array(
				'order' => $this->order_to_detail( wc_get_order( $id ) ),
			)
		);
	}

	public function rasadkhaneh_delete_note() {
		$this->verify( 'rh_view_orders' );
		$order_id = absint( $_POST['order_id'] ?? 0 );
		$note_id  = absint( $_POST['note_id'] ?? 0 );
		if ( ! $order_id || ! $note_id ) {
			wp_send_json_error( array( 'message' => __( 'شناسه یادداشت نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}
		$order = wc_get_order( $order_id );
		if ( ! $this->is_real_order( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}
		if ( function_exists( 'wc_delete_order_note' ) ) {
			wc_delete_order_note( $note_id );
		}
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$ord_num = $order->get_order_number();
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'orders',
				'action'       => 'order_note_deleted',
				'severity'     => 'warning',
				'object_type'  => 'order',
				'object_id'    => (int) $order_id,
				'object_label' => '#' . $ord_num,
				'summary'      => sprintf( __( 'یک یادداشت از سفارش #%s حذف شد', 'rasadkhaneh' ), $ord_num ),
				'details'      => array( 'شناسه یادداشت' => (int) $note_id ),
			) );
		}
		wp_send_json_success(
			array(
				'order' => $this->order_to_detail( wc_get_order( $order_id ) ),
			)
		);
	}

	public function rasadkhaneh_update_order_details() {
		$this->verify( 'rh_view_orders' );
		$id = absint( $_POST['order_id'] ?? 0 );
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'شناسه سفارش نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}
		$order = wc_get_order( $id );
		if ( ! $this->is_real_order( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		$first_name     = sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) );
		$last_name      = sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) );
		$phone          = sanitize_text_field( $this->normalize_digits( wp_unslash( $_POST['phone'] ?? '' ) ) );
		$email          = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$state          = sanitize_text_field( wp_unslash( $_POST['state'] ?? '' ) );
		$city           = sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) );
		$address_1      = sanitize_textarea_field( wp_unslash( $_POST['address_1'] ?? '' ) );
		$address_2      = sanitize_text_field( wp_unslash( $_POST['address_2'] ?? '' ) );
		$postcode       = sanitize_text_field( $this->normalize_digits( wp_unslash( $_POST['postcode'] ?? '' ) ) );
		$customer_note  = sanitize_textarea_field( wp_unslash( $_POST['customer_note'] ?? '' ) );
		$transaction_id = sanitize_text_field( $this->normalize_digits( wp_unslash( $_POST['transaction_id'] ?? '' ) ) );

		$addr_payload = array(
			'first_name' => $first_name,
			'last_name'  => $last_name,
			'phone'      => $phone,
			'email'      => $email,
			'country'    => $order->get_billing_country() ? $order->get_billing_country() : 'IR',
			'state'      => $state,
			'city'       => $city,
			'address_1'  => $address_1,
			'address_2'  => $address_2,
			'postcode'   => $postcode,
		);

		$order->set_address( $addr_payload, 'billing' );
		unset( $addr_payload['email'], $addr_payload['phone'] );
		$order->set_address( $addr_payload, 'shipping' );

		if ( method_exists( $order, 'set_customer_note' ) ) {
			$order->set_customer_note( $customer_note );
		}
		if ( method_exists( $order, 'set_transaction_id' ) ) {
			$order->set_transaction_id( $transaction_id );
		}

		$order->save();
		$order->add_order_note( __( 'مشخصات گیرنده و نشانی سفارش از طریق صفحه اختصاصی رصدخانه ویرایش شد.', 'rasadkhaneh' ), 0, true );
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$ord_num = $order->get_order_number();
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'orders',
				'action'       => 'order_details_updated',
				'severity'     => 'info',
				'object_type'  => 'order',
				'object_id'    => (int) $id,
				'object_label' => '#' . $ord_num,
				'summary'      => sprintf( __( 'مشخصات گیرنده و نشانی سفارش #%s ویرایش شد', 'rasadkhaneh' ), $ord_num ),
				'details'      => array(
					'گیرنده'   => trim( $first_name . ' ' . $last_name ),
					'موبایل'   => $phone,
					'شهر'      => $city,
					'کد پستی'  => $postcode,
				),
			) );
		}

		wp_send_json_success(
			array(
				'order' => $this->order_to_detail( wc_get_order( $id ) ),
			)
		);
	}

	/**
	 * Guess carrier name from tracking code format.
	 */
	public static function detect_carrier( $code ) {
		$code    = trim( (string) $code );
		$carrier = 'پست';
		if ( preg_match( '/^(tpx|tipax)/i', $code ) ) {
			$carrier = 'تیپاکس';
		} elseif ( preg_match( '/^(chp|chapar)/i', $code ) ) {
			$carrier = 'چاپار';
		} elseif ( preg_match( '/^\d{24}$/', $code ) ) {
			$carrier = 'پست پیشتاز';
		}
		return (string) apply_filters( 'rasadkhaneh_detect_carrier', $carrier, $code );
	}

	/**
	 * Save tracking code, add customer note, optionally complete order and notify customer via SMS.
	 */
	public static function save_order_tracking_and_notify( $order, $code, $carrier = '', $notify_customer = true, $mark_completed = true, $note_prefix = '' ) {
		if ( ! ( $order instanceof WC_Order ) ) {
			return false;
		}
		$code    = trim( (string) $code );
		$carrier = trim( (string) $carrier );
		if ( '' === $carrier && '' !== $code ) {
			$carrier = self::detect_carrier( $code );
		}

		$existing_shipments = self::get_order_shipments( $order );
		if ( '' === $code ) {
			if ( ! empty( $existing_shipments ) ) {
				array_shift( $existing_shipments );
			}
			self::save_order_shipments( $order, $existing_shipments );
		} else {
			$now_str = class_exists( 'Rasadkhaneh_Date' ) ? Rasadkhaneh_Date::format( time(), 'full' ) : current_time( 'Y-m-d H:i' );
			if ( empty( $existing_shipments ) ) {
				$existing_shipments[] = array(
					'id'        => 'sh_' . substr( md5( $code . microtime( true ) ), 0, 8 ),
					'code'      => $code,
					'carrier'   => $carrier,
					'note'      => '',
					'items'     => array(),
					'createdAt' => $now_str,
				);
			} else {
				$existing_shipments[0]['code']    = $code;
				$existing_shipments[0]['carrier'] = $carrier;
			}
			self::save_order_shipments( $order, $existing_shipments );
		}

		if ( '' !== $code ) {
			$msg = sprintf(
				/* translators: 1: carrier name, 2: tracking code */
				__( 'مرسوله سفارش شما از طریق «%1$s» ارسال شد. کد رهگیری مرسوله: %2$s', 'rasadkhaneh' ),
				$carrier ? $carrier : __( 'پست', 'rasadkhaneh' ),
				$code
			);
			if ( '' !== (string) $note_prefix ) {
				$order->add_order_note( sprintf( __( 'کد رهگیری توسط %s ثبت شد.', 'rasadkhaneh' ), $note_prefix ), 0, true );
			}
			$order->add_order_note( $msg, $notify_customer ? 1 : 0, true );
		}

		if ( $mark_completed && 'completed' !== $order->get_status() ) {
			$order->update_status( 'completed', __( 'تکمیل خودکار سفارش پس از ثبت کد رهگیری در رصدخانه', 'rasadkhaneh' ), true );
		}

		if ( '' !== $code ) {
			do_action( 'rasadkhaneh_tracking_saved', $order->get_id(), $code, $carrier, $order );
			if ( $notify_customer && class_exists( 'Rasadkhaneh_Telegram' ) ) {
				Rasadkhaneh_Telegram::instance()->send_customer_sms(
					$order,
					'tracking',
					array(
						'code'         => $code,
						'carrier'      => $carrier,
						'tracking_url' => class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_tracking_url( $order ) : '',
					)
				);
			}
		}
		return true;
	}

	public function rasadkhaneh_save_tracking() {
		$this->verify( 'rh_manage_shipments' );
		$id              = absint( $_POST['order_id'] ?? 0 );
		$code            = sanitize_text_field( $this->normalize_digits( wp_unslash( $_POST['tracking_code'] ?? '' ) ) );
		$carrier         = sanitize_text_field( wp_unslash( $_POST['carrier'] ?? 'پست پیشتاز' ) );
		$notify_customer = ! empty( $_POST['notify_customer'] ) && '0' !== (string) $_POST['notify_customer'];
		$mark_completed  = ! empty( $_POST['mark_completed'] ) && '0' !== (string) $_POST['mark_completed'];

		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'شناسه سفارش نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}
		$order = wc_get_order( $id );
		if ( ! $this->is_real_order( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		self::save_order_tracking_and_notify( $order, $code, $carrier, $notify_customer, $mark_completed );
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$ord_num = $order->get_order_number();
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'shipments',
				'action'       => 'tracking_saved',
				'severity'     => 'success',
				'object_type'  => 'order',
				'object_id'    => (int) $id,
				'object_label' => '#' . $ord_num,
				'summary'      => sprintf( __( 'کد رهگیری سفارش #%1$s ثبت شد (%2$s)', 'rasadkhaneh' ), $ord_num, $code ?: '—' ),
				'details'      => array( 'شرکت پستی' => $carrier, 'کد رهگیری' => $code, 'اطلاع به مشتری' => $notify_customer ? 'بله' : 'خیر' ),
			) );
		}

		wp_send_json_success(
			array(
				'order' => $this->order_to_detail( wc_get_order( $id ) ),
			)
		);
	}


	public function rasadkhaneh_add_shipment() {
		$this->verify( 'rh_manage_shipments' );
		$id              = absint( $_POST['order_id'] ?? 0 );
		$code            = sanitize_text_field( $this->normalize_digits( wp_unslash( $_POST['tracking_code'] ?? '' ) ) );
		$carrier         = sanitize_text_field( wp_unslash( $_POST['carrier'] ?? '' ) );
		$note            = sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) );
		$notify_customer = ! empty( $_POST['notify_customer'] ) && '0' !== (string) $_POST['notify_customer'];
		$mark_completed  = ! empty( $_POST['mark_completed'] ) && '0' !== (string) $_POST['mark_completed'];
		$raw_items       = wp_unslash( $_POST['items'] ?? '' );

		if ( ! $id || '' === trim( $code ) ) {
			wp_send_json_error( array( 'message' => __( 'شناسه سفارش و کد رهگیری الزامی است.', 'rasadkhaneh' ) ), 400 );
		}
		$order = wc_get_order( $id );
		if ( ! $this->is_real_order( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}
		if ( '' === trim( $carrier ) ) {
			$carrier = self::detect_carrier( $code );
		}

		$parsed_items = array();
		if ( is_string( $raw_items ) && '' !== $raw_items ) {
			$dec = json_decode( $raw_items, true );
			if ( is_array( $dec ) ) {
				$raw_items = $dec;
			}
		}
		if ( is_array( $raw_items ) ) {
			$order_items_map = array();
			foreach ( $order->get_items() as $item_id => $oi ) {
				$order_items_map[ (int) $item_id ] = $oi->get_name();
			}
			foreach ( $raw_items as $it ) {
				if ( ! is_array( $it ) ) {
					continue;
				}
				$iid = absint( $it['item_id'] ?? 0 );
				$qty = max( 1, (int) ( $it['qty'] ?? 1 ) );
				if ( $iid > 0 && isset( $order_items_map[ $iid ] ) ) {
					$parsed_items[] = array(
						'item_id' => $iid,
						'name'    => $order_items_map[ $iid ],
						'qty'     => $qty,
					);
				}
			}
		}

		$shipments   = self::get_order_shipments( $order );
		$ship_num    = count( $shipments ) + 1;
		$now_str     = class_exists( 'Rasadkhaneh_Date' ) ? Rasadkhaneh_Date::format( time(), 'full' ) : current_time( 'Y-m-d H:i' );
		$shipments[] = array(
			'id'        => 'sh_' . substr( md5( $code . '|' . microtime( true ) ), 0, 8 ),
			'code'      => $code,
			'carrier'   => $carrier,
			'note'      => $note,
			'items'     => $parsed_items,
			'createdAt' => $now_str,
		);
		self::save_order_shipments( $order, $shipments );

		$msg = sprintf(
			__( 'مرسوله #%1$d از طریق «%2$s» ثبت شد. کد رهگیری: %3$s', 'rasadkhaneh' ),
			$ship_num,
			$carrier ? $carrier : __( 'پست', 'rasadkhaneh' ),
			$code
		);
		if ( '' !== $note ) {
			$msg .= ' — ' . $note;
		}
		$order->add_order_note( $msg, $notify_customer ? 1 : 0, true );

		if ( $mark_completed && 'completed' !== $order->get_status() ) {
			$order->update_status( 'completed', __( 'تکمیل خودکار سفارش پس از ثبت مرسوله در رصدخانه', 'rasadkhaneh' ), true );
		}

		try {
			do_action( 'rasadkhaneh_tracking_saved', $order->get_id(), $code, $carrier, $order );
			if ( $notify_customer && class_exists( 'Rasadkhaneh_Telegram' ) ) {
				Rasadkhaneh_Telegram::instance()->send_customer_sms(
					$order,
					'tracking',
					array(
						'code'         => $code,
						'carrier'      => $carrier,
						'tracking_url' => class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_tracking_url( $order ) : '',
					)
				);
			}
		} catch ( \Throwable $e ) {
			// Do not fail shipment creation if a downstream SMS/hook throws.
		}

		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$ord_num = $order->get_order_number();
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'shipments',
				'action'       => 'shipment_added',
				'severity'     => 'success',
				'object_type'  => 'order',
				'object_id'    => (int) $id,
				'object_label' => '#' . $ord_num,
				'summary'      => sprintf( __( 'مرسوله جدید برای سفارش #%1$s ثبت شد (%2$s)', 'rasadkhaneh' ), $ord_num, $code ),
				'details'      => array( 'شرکت پستی' => $carrier, 'کد رهگیری' => $code, 'توضیح' => $note ),
			) );
		}
		$fresh_order = wc_get_order( $id );
		wp_send_json_success(
			array(
				'order' => $this->order_to_detail( $fresh_order ? $fresh_order : $order ),
			)
		);
	}

	public function rasadkhaneh_delete_shipment() {
		$this->verify( 'rh_manage_shipments' );
		$id     = absint( $_POST['order_id'] ?? 0 );
		$sh_id  = sanitize_text_field( wp_unslash( $_POST['shipment_id'] ?? '' ) );
		if ( ! $id || '' === $sh_id ) {
			wp_send_json_error( array( 'message' => __( 'شناسه سفارش یا مرسوله نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}
		$order = wc_get_order( $id );
		if ( ! $this->is_real_order( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}
		$shipments = self::get_order_shipments( $order );
		$removed   = null;
		$remaining = array();
		foreach ( $shipments as $sh ) {
			if ( (string) ( $sh['id'] ?? '' ) === $sh_id ) {
				$removed = $sh;
				continue;
			}
			$remaining[] = $sh;
		}
		self::save_order_shipments( $order, $remaining );
		if ( $removed ) {
			$order->add_order_note(
				sprintf( __( 'مرسوله با کد رهگیری %s حذف شد.', 'rasadkhaneh' ), $removed['code'] ?? '' ),
				0,
				true
			);
			if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
				$ord_num = $order->get_order_number();
				Rasadkhaneh_Activity_Log::record( array(
					'category'     => 'shipments',
					'action'       => 'shipment_deleted',
					'severity'     => 'warning',
					'object_type'  => 'order',
					'object_id'    => (int) $id,
					'object_label' => '#' . $ord_num,
					'summary'      => sprintf( __( 'مرسوله سفارش #%1$s با کد %2$s حذف شد', 'rasadkhaneh' ), $ord_num, $removed['code'] ?? '' ),
					'details'      => array( 'شرکت پستی' => $removed['carrier'] ?? '', 'کد رهگیری' => $removed['code'] ?? '' ),
				) );
			}
		}
		wp_send_json_success(
			array(
				'order' => $this->order_to_detail( wc_get_order( $id ) ),
			)
		);
	}

	public function rasadkhaneh_get_roles() {
		$this->verify( 'rh_manage_roles' );
		wp_send_json_success( Rasadkhaneh_Roles::get_roles_payload() );
	}

	public function rasadkhaneh_save_role() {
		$this->verify( 'rh_manage_roles' );
		$slug = sanitize_key( wp_unslash( $_POST['slug'] ?? '' ) );
		$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$caps = isset( $_POST['caps'] ) ? (array) wp_unslash( $_POST['caps'] ) : array();
		$is_new = ( '' === $slug );
		$res    = Rasadkhaneh_Roles::save_role( $slug, $name, $caps );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$r_label = '' !== $name ? $name : ( $res['slug'] ?? $slug );
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'roles',
				'action'       => $is_new ? 'role_created' : 'role_updated',
				'severity'     => $is_new ? 'success' : 'warning',
				'object_type'  => 'role',
				'object_label' => $r_label,
				'summary'      => $is_new
					? sprintf( __( 'نقش کاربری جدید «%s» ساخته شد', 'rasadkhaneh' ), $r_label )
					: sprintf( __( 'مجوزهای نقش «%s» به‌روزرسانی شد', 'rasadkhaneh' ), $r_label ),
				'details'      => array( 'شناسه نقش' => $res['slug'] ?? $slug, 'مجوزهای فعال' => implode( '، ', array_map( 'sanitize_key', $caps ) ) ),
			) );
		}
		wp_send_json_success( Rasadkhaneh_Roles::get_roles_payload() );
	}

	public function rasadkhaneh_delete_role() {
		$this->verify( 'rh_manage_roles' );
		$slug = sanitize_key( wp_unslash( $_POST['slug'] ?? '' ) );
		$res  = Rasadkhaneh_Roles::delete_role( $slug );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'roles',
				'action'       => 'role_deleted',
				'severity'     => 'danger',
				'object_type'  => 'role',
				'object_label' => $slug,
				'summary'      => sprintf( __( 'نقش کاربری «%s» حذف شد', 'rasadkhaneh' ), $slug ),
				'details'      => array( 'شناسه نقش' => $slug ),
			) );
		}
		wp_send_json_success( Rasadkhaneh_Roles::get_roles_payload() );
	}

	public function rasadkhaneh_assign_user_role() {
		$this->verify( 'rh_manage_roles' );
		$uid  = absint( $_POST['user_id'] ?? 0 );
		$role = sanitize_key( wp_unslash( $_POST['role'] ?? '' ) );
		$target_u = get_userdata( $uid );
		$old_r    = ( $target_u && is_array( $target_u->roles ) && ! empty( $target_u->roles ) ) ? array_values( $target_u->roles )[0] : 'customer';
		$res      = Rasadkhaneh_Roles::assign_user_role( $uid, $role );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$wp_r     = wp_roles();
			$old_lbl  = ( is_object( $wp_r ) && isset( $wp_r->role_names[ $old_r ] ) ) ? translate_user_role( $wp_r->role_names[ $old_r ] ) : $old_r;
			$new_lbl  = ( is_object( $wp_r ) && isset( $wp_r->role_names[ $role ] ) ) ? translate_user_role( $wp_r->role_names[ $role ] ) : $role;
			$u_label  = $target_u ? ( $target_u->display_name ?: $target_u->user_login ) : ( '#' . $uid );
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'roles',
				'action'       => 'user_role_assigned',
				'severity'     => 'warning',
				'object_type'  => 'user',
				'object_id'    => (int) $uid,
				'object_label' => $u_label,
				'summary'      => sprintf( __( 'نقش کاربر «%1$s» از «%2$s» به «%3$s» تغییر یافت', 'rasadkhaneh' ), $u_label, $old_lbl, $new_lbl ),
				'details'      => array( 'before' => array( 'نقش' => $old_lbl ), 'after' => array( 'نقش' => $new_lbl ) ),
			) );
		}
		wp_send_json_success( Rasadkhaneh_Roles::get_roles_payload() );
	}

	public function rasadkhaneh_search_users() {
		$this->verify( 'rh_manage_roles' );
		$q = sanitize_text_field( wp_unslash( $_POST['q'] ?? '' ) );
		wp_send_json_success(
			array(
				'users'           => Rasadkhaneh_Roles::search_users( $q ),
				'assignableRoles' => Rasadkhaneh_Roles::get_assignable_roles(),
			)
		);
	}

	public function rasadkhaneh_create_order() {
		$this->verify( 'rh_view_orders' );

		$customer_name   = sanitize_text_field( wp_unslash( $_POST['customer_name'] ?? '' ) );
		$phone           = sanitize_text_field( $this->normalize_digits( wp_unslash( $_POST['phone'] ?? '' ) ) );
		$email           = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$state           = sanitize_text_field( wp_unslash( $_POST['state'] ?? '' ) );
		$city            = sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) );
		$address         = sanitize_textarea_field( wp_unslash( $_POST['address'] ?? '' ) );
		$postcode        = sanitize_text_field( $this->normalize_digits( wp_unslash( $_POST['postcode'] ?? '' ) ) );
		$customer_note   = sanitize_textarea_field( wp_unslash( $_POST['customer_note'] ?? '' ) );
		$payment_method  = sanitize_text_field( wp_unslash( $_POST['payment_method'] ?? '' ) );
		$status          = sanitize_text_field( wp_unslash( $_POST['status'] ?? 'processing' ) );
		$shipping_title  = sanitize_text_field( wp_unslash( $_POST['shipping_title'] ?? 'ارسال پستی' ) );
		$shipping_cost   = max( 0.0, (float) $this->normalize_digits( wp_unslash( $_POST['shipping_cost'] ?? '0' ) ) );
		$discount_amount = max( 0.0, (float) $this->normalize_digits( wp_unslash( $_POST['discount_amount'] ?? '0' ) ) );
		$items_raw       = wp_unslash( $_POST['items_json'] ?? '[]' );
		$items_list      = json_decode( $items_raw, true );

		if ( ! is_array( $items_list ) || empty( $items_list ) ) {
			wp_send_json_error( array( 'message' => __( 'لطفاً حداقل یک محصول به سفارش اضافه کنید.', 'rasadkhaneh' ) ), 400 );
		}
		if ( strlen( (string) $items_raw ) > 20000 || count( $items_list ) > 100 ) {
			wp_send_json_error( array( 'message' => __( 'تعداد اقلام سفارش بیش از حد مجاز است (حداکثر ۱۰۰ قلم).', 'rasadkhaneh' ) ), 400 );
		}
		if ( '' === trim( $customer_name ) && '' === trim( $phone ) ) {
			wp_send_json_error( array( 'message' => __( 'وارد کردن نام یا شماره موبایل مشتری الزامی است.', 'rasadkhaneh' ) ), 400 );
		}

		// A manual discount larger than the order would create an order with a negative total.
		$estimated_subtotal = 0.0;
		foreach ( $items_list as $it ) {
			$est_prod = wc_get_product( absint( $it['product_id'] ?? 0 ) );
			if ( $est_prod ) {
				$estimated_subtotal += (float) $est_prod->get_price() * min( 9999, max( 1, absint( $it['qty'] ?? 1 ) ) );
			}
		}
		if ( $discount_amount > $estimated_subtotal + $shipping_cost + 0.01 ) {
			wp_send_json_error( array( 'message' => __( 'مبلغ تخفیف از مجموع سفارش بیشتر است.', 'rasadkhaneh' ) ), 400 );
		}

		$wc_status = $this->wc_status( $status );
		$allowed   = array_keys( Rasadkhaneh_Admin::order_statuses() );
		if ( ! in_array( 'wc-' . $wc_status, $allowed, true ) ) {
			$wc_status = 'processing';
		}

		$order = wc_create_order();
		if ( is_wp_error( $order ) || ! $order ) {
			wp_send_json_error( array( 'message' => __( 'خطا در ایجاد سفارش جدید.', 'rasadkhaneh' ) ), 500 );
		}

		$added_count = 0;
		foreach ( $items_list as $it ) {
			$pid = absint( $it['product_id'] ?? 0 );
			$qty = min( 9999, max( 1, absint( $it['qty'] ?? 1 ) ) );
			if ( ! $pid ) {
				continue;
			}
			$prod = wc_get_product( $pid );
			if ( $prod ) {
				$order->add_product( $prod, $qty );
				$added_count++;
			}
		}

		if ( 0 === $added_count ) {
			$order->delete( true );
			wp_send_json_error( array( 'message' => __( 'محصولات انتخاب‌شده معتبر نیستند.', 'rasadkhaneh' ) ), 400 );
		}

		// Split full name into first_name and last_name
		$name_parts = preg_split( '/\s+/u', trim( $customer_name ), 2 );
		$first_name = $name_parts[0] ?? '';
		$last_name  = $name_parts[1] ?? '';

		$addr_data = array(
			'first_name' => $first_name,
			'last_name'  => $last_name,
			'email'      => $email,
			'phone'      => $phone,
			'country'    => 'IR',
			'state'      => $state,
			'city'       => $city,
			'address_1'  => $address,
			'postcode'   => $postcode,
		);
		$order->set_address( $addr_data, 'billing' );
		$order->set_address( $addr_data, 'shipping' );

		// Link to an account only when the admin picks one explicitly. Matching by typed email would attach
		// this order (and its address and phone) to whichever existing customer has that address.
		$link_user_id = absint( $_POST['customer_id'] ?? 0 );
		if ( $link_user_id > 0 && get_userdata( $link_user_id ) ) {
			$order->set_customer_id( $link_user_id );
		}

		if ( $shipping_cost > 0 || '' !== $shipping_title ) {
			$ship_item = new WC_Order_Item_Shipping();
			$ship_item->set_method_title( '' !== $shipping_title ? $shipping_title : __( 'هزینه ارسال', 'rasadkhaneh' ) );
			$ship_item->set_total( $shipping_cost );
			$order->add_item( $ship_item );
		}

		if ( $discount_amount > 0 ) {
			$fee_item = new WC_Order_Item_Fee();
			$fee_item->set_name( __( 'تخفیف دستی', 'rasadkhaneh' ) );
			$fee_item->set_amount( -$discount_amount );
			$fee_item->set_total( -$discount_amount );
			$fee_item->set_tax_status( 'none' );
			$order->add_item( $fee_item );
		}

		if ( '' !== $payment_method ) {
			$order->set_payment_method( $payment_method );
			if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
				$gws = WC()->payment_gateways()->payment_gateways();
				if ( isset( $gws[ $payment_method ] ) ) {
					$order->set_payment_method_title( $gws[ $payment_method ]->get_title() );
				}
			}
		}

		if ( '' !== $customer_note ) {
			$order->set_customer_note( $customer_note );
		}

		$order->set_created_via( 'admin' );
		$order->calculate_totals( false );
		$order->set_status( $wc_status, __( 'ثبت سریع سفارش از داخل رصدخانه', 'rasadkhaneh' ), true );
		$order->save();
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$ord_num = $order->get_order_number();
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'orders',
				'action'       => 'order_created',
				'severity'     => 'success',
				'object_type'  => 'order',
				'object_id'    => (int) $order->get_id(),
				'object_label' => '#' . $ord_num,
				'summary'      => sprintf( __( 'سفارش دستی #%1$s برای «%2$s» ثبت شد', 'rasadkhaneh' ), $ord_num, $customer_name ?: 'مهمان' ),
				'details'      => array( 'مشتری' => $customer_name ?: 'مهمان', 'موبایل' => $phone, 'مبلغ کل' => number_format_i18n( (float) $order->get_total() ) ),
			) );
		}

		wp_send_json_success(
			array(
				'order' => $this->order_to_detail( wc_get_order( $order->get_id() ) ),
			)
		);
	}

	public function rasadkhaneh_create_refund() {
		$this->verify( 'rh_view_orders' );

		$id      = absint( $_POST['order_id'] ?? 0 );
		$amount  = (float) $this->normalize_digits( wp_unslash( $_POST['amount'] ?? '0' ) );
		$reason  = sanitize_text_field( wp_unslash( $_POST['reason'] ?? '' ) );
		$restock = ! empty( $_POST['restock'] ) && '0' !== (string) $_POST['restock'];

		if ( ! $id || $amount <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'مبلغ استرداد باید بیشتر از صفر باشد.', 'rasadkhaneh' ) ), 400 );
		}

		$order = wc_get_order( $id );
		if ( ! $this->is_real_order( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		$max_refundable = (float) $order->get_remaining_refund_amount();
		if ( $amount > $max_refundable + 0.01 ) {
			wp_send_json_error( array( 'message' => __( 'مبلغ واردشده بیشتر از سقف قابل استرداد سفارش است.', 'rasadkhaneh' ) ), 400 );
		}

		$is_full_refund = abs( $amount - $max_refundable ) < 1;
		// Items are restocked only through line items, and this form does not pick items. A partial refund
		// with restock would silently restock nothing, so it is refused with a clear message instead.
		if ( $restock && ! $is_full_refund ) {
			wp_send_json_error( array( 'message' => __( 'بازگرداندن موجودی فقط با استرداد کامل مجاز است. برای استرداد جزئی، گزینه بازگرداندن موجودی را خاموش کنید.', 'rasadkhaneh' ) ), 400 );
		}

		$line_items = array();
		if ( $restock && $is_full_refund ) {
			foreach ( $order->get_items() as $item_id => $item ) {
				$refunded_qty = abs( (int) $order->get_qty_refunded_for_item( $item_id ) );
				$rem_qty      = max( 0, (int) $item->get_quantity() - $refunded_qty );
				if ( $rem_qty > 0 ) {
					$line_items[ $item_id ] = array(
						'qty'          => $rem_qty,
						'refund_total' => 0,
						'refund_tax'   => array(),
					);
				}
			}
		}

		$refund = wc_create_refund(
			array(
				'amount'         => min( $amount, $max_refundable ),
				'reason'         => $reason,
				'order_id'       => $id,
				'line_items'     => $line_items,
				'refund_payment' => false,
				'restock_items'  => $restock,
			)
		);

		if ( is_wp_error( $refund ) ) {
			wp_send_json_error( array( 'message' => $refund->get_error_message() ), 400 );
		}

		// The gateway is not called (refund_payment is false). The note must say so, or it reads as a completed payment refund.
		$note_txt = sprintf(
			/* translators: 1: refund amount, 2: optional reason */
			__( 'مبلغ %1$s به‌عنوان استرداد در سفارش ثبت شد؛ بازپرداخت از درگاه انجام نشده و باید به‌صورت جداگانه انجام شود%2$s', 'rasadkhaneh' ),
			number_format_i18n( $amount ),
			'' !== $reason ? ' (' . $reason . ')' : ''
		);
		$order->add_order_note( $note_txt, 0, true );
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$ord_num = $order->get_order_number();
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'orders',
				'action'       => 'order_refunded',
				'severity'     => 'danger',
				'object_type'  => 'order',
				'object_id'    => (int) $id,
				'object_label' => '#' . $ord_num,
				'summary'      => sprintf( __( 'استرداد وجه به مبلغ %1$s برای سفارش #%2$s ثبت شد', 'rasadkhaneh' ), number_format_i18n( $amount ), $ord_num ),
				'details'      => array( 'مبلغ استرداد' => number_format_i18n( $amount ), 'دلیل' => $reason ?: '—', 'بازگشت موجودی' => $restock ? 'بله' : 'خیر' ),
			) );
		}

		wp_send_json_success(
			array(
				'order' => $this->order_to_detail( wc_get_order( $id ) ),
			)
		);
	}

	private function restore_order_item( $order ) {
		try {
			$data_store = WC_Data_Store::load( 'order' );
			if ( $data_store && is_callable( array( $data_store, 'untrash_order' ) ) ) {
				$data_store->untrash_order( $order );
				return true;
			}
		} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		}

		if ( ! $this->is_hpos_enabled() && function_exists( 'wp_untrash_post' ) ) {
			wp_untrash_post( $order->get_id() );
		}

		$reloaded = wc_get_order( $order->get_id() );
		if ( $reloaded && 'trash' === $reloaded->get_status() ) {
			$prev = (string) $reloaded->get_meta( '_wp_trash_meta_status', true );
			$prev = preg_replace( '/^wc-/', '', $prev );
			$reloaded->set_status( '' !== $prev ? $prev : 'on-hold' );
			$reloaded->save();
		}
		return true;
	}

	public function rasadkhaneh_bulk_action() {
		$this->verify( 'rh_view_orders' );
		$bulk = sanitize_text_field( wp_unslash( $_POST['bulk'] ?? '' ) );
		$ids  = isset( $_POST['ids'] ) ? array_map( 'absint', (array) $_POST['ids'] ) : array();
		$ids  = array_filter( $ids );
		if ( empty( $ids ) || ! $bulk ) {
			wp_send_json_error( array( 'message' => __( 'درخواست نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
		$updated = 0;
		$failed  = 0;
		$skipped = 0;

		wp_defer_term_counting( true );
		wp_defer_comment_counting( true );
		try {
			if ( 'status' === $bulk ) {
				$status    = sanitize_text_field( wp_unslash( $_POST['status'] ?? 'processing' ) );
				$wc_status = $this->wc_status( $status );
				$allowed   = array_keys( Rasadkhaneh_Admin::order_statuses() );
				if ( ! in_array( 'wc-' . $wc_status, $allowed, true ) ) {
					wp_send_json_error( array( 'message' => __( 'وضعیت نامعتبر است.', 'rasadkhaneh' ) ), 400 );
				}
				foreach ( $ids as $id ) {
					$order = wc_get_order( $id );
					if ( ! $this->is_real_order( $order ) ) {
						$skipped++;
						continue;
					}
					try {
						if ( 'trash' === $order->get_status() ) {
							$this->restore_order_item( $order );
							$order = wc_get_order( $id );
						}
						if ( $order->get_status() === $wc_status ) {
							$skipped++;
							continue;
						}
						$order->update_status( $wc_status, __( 'تغییر گروهی وضعیت از طریق رصدخانه', 'rasadkhaneh' ), true );
						$updated++;
					} catch ( Throwable $e ) {
						$failed++;
					}
				}
			} elseif ( 'trash' === $bulk ) {
				foreach ( $ids as $id ) {
					$order = wc_get_order( $id );
					if ( $this->is_real_order( $order ) ) {
						$order->delete( false );
						$updated++;
					} else {
						$skipped++;
					}
				}
			} elseif ( 'restore' === $bulk ) {
				foreach ( $ids as $id ) {
					$order = wc_get_order( $id );
					if ( $this->is_real_order( $order ) ) {
						$this->restore_order_item( $order );
						$updated++;
					} else {
						$skipped++;
					}
				}
			} elseif ( 'delete_permanently' === $bulk ) {
				foreach ( $ids as $id ) {
					$order = wc_get_order( $id );
					if ( ! $this->is_real_order( $order ) || 'trash' !== $order->get_status() ) {
						$skipped++;
						continue;
					}
					try {
						$order->delete( true );
						$updated++;
					} catch ( Throwable $e ) {
						$failed++;
					}
				}
			}
		} finally {
			wp_defer_term_counting( false );
			wp_defer_comment_counting( false );
		}

		if ( $updated > 0 && class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$bulk_labels = array(
				'status'             => 'تغییر وضعیت گروهی',
				'trash'              => 'انتقال گروهی به زباله‌دان',
				'restore'            => 'بازیابی گروهی از زباله‌دان',
				'delete_permanently' => 'حذف دائمی گروهی سفارش‌ها',
			);
			$b_lbl = $bulk_labels[ $bulk ] ?? $bulk;
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'orders',
				'action'       => 'orders_bulk_' . $bulk,
				'severity'     => in_array( $bulk, array( 'trash', 'delete_permanently' ), true ) ? 'danger' : 'warning',
				'object_type'  => 'order',
				'object_label' => sprintf( __( '%d سفارش', 'rasadkhaneh' ), $updated ),
				'summary'      => sprintf( __( '%1$s روی %2$d سفارش اجرا شد', 'rasadkhaneh' ), $b_lbl, $updated ),
				'details'      => array( 'تعداد موفق' => $updated, 'تعداد ناموفق' => $failed, 'شناسه‌ها' => implode( '، ', array_slice( $ids, 0, 25 ) ) ),
			) );
		}
		wp_send_json_success(
			array(
				'updated'   => $updated,
				'failed'    => $failed,
				'skipped'   => $skipped,
				'processed' => count( $ids ),
			)
		);
	}

	private function escape_csv_cell( $val ) {
		$str = (string) $val;
		if ( '' !== $str && in_array( $str[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $str;
		}
		return $str;
	}

	public function rasadkhaneh_export_csv() {
		$this->verify( 'rh_view_orders' );

		$raw_params      = wp_unslash( $_POST );
		$export_format   = sanitize_text_field( $raw_params['export_format'] ?? 'standard' );
		$selected_cols   = isset( $raw_params['columns'] ) && is_array( $raw_params['columns'] ) ? array_map( 'sanitize_text_field', $raw_params['columns'] ) : array();
		$args            = $this->build_orders_query_args( $raw_params );
		$args['limit']   = 5000;
		$args['orderby'] = 'date';
		$args['order']   = 'DESC';

		if ( ! empty( $raw_params['ids'] ) && is_array( $raw_params['ids'] ) ) {
			$sel_ids = array_values( array_filter( array_map( 'absint', $raw_params['ids'] ) ) );
			if ( ! empty( $sel_ids ) ) {
				$this->intersect_order_ids( $args, $sel_ids );
			}
		}

		$orders = wc_get_orders( $args );
		$rows   = array();
		$count  = 0;

		if ( 'postal' === $export_format ) {
			// Format optimized for Iranian Postal / Logistics Panels (Tapin, Postex, Padro, Tipax)
			$rows[] = array(
				'شماره سفارش',
				'نام و نام خانوادگی گیرنده',
				'شماره موبایل',
				'استان',
				'شهر',
				'آدرس کامل گیرنده',
				'کد پستی',
				'نوع پرداخت',
				'مبلغ وصولی در محل (COD)',
				'ارزش کل سفارش',
				'تعداد اقلام',
				'شرح محتویات مرسوله',
				'توضیحات خریدار',
				'روش ارسال انتخابی',
				'کد رهگیری فعلی',
			);

			foreach ( $orders as $order ) {
				if ( ! $this->is_real_order( $order ) ) {
					continue;
				}
				$count++;
				$s_country = $order->get_shipping_country() ?: $order->get_billing_country();
				$state_raw = $order->get_shipping_state() ?: $order->get_billing_state();
				$state_lbl = $this->state_name( $s_country, $state_raw );
				$city_lbl  = $order->get_shipping_city() ?: $order->get_billing_city();
				$addr1     = $order->get_shipping_address_1() ?: $order->get_billing_address_1();
				$addr2     = $order->get_shipping_address_2() ?: $order->get_billing_address_2();
				$full_addr = implode( '، ', array_filter( array( $state_lbl, $city_lbl, $addr1, $addr2 ) ) );
				$postcode  = $order->get_shipping_postcode() ?: $order->get_billing_postcode();
				$recv_name = trim( $order->get_formatted_shipping_full_name() ) ?: ( trim( $order->get_formatted_billing_full_name() ) ?: __( 'مهمان', 'rasadkhaneh' ) );

				$qty        = 0;
				$item_names = array();
				foreach ( $order->get_items() as $item ) {
					$iq           = (int) $item->get_quantity();
					$qty         += $iq;
					$item_names[] = $item->get_name() . ' (' . $iq . ')';
				}

				$is_cod   = ( 'cod' === strtolower( (string) $order->get_payment_method() ) );
				// Cash on delivery: the courier collects what is still due, so refunds are subtracted.
				$cod_amt  = $is_cod ? max( 0.0, (float) $order->get_total() - (float) $order->get_total_refunded() ) : 0;
				$tracking = $this->get_order_tracking( $order );

				$rows[] = array(
					$order->get_order_number(),
					$this->escape_csv_cell( $recv_name ),
					$this->escape_csv_cell( $order->get_billing_phone() ),
					$this->escape_csv_cell( $state_lbl ),
					$this->escape_csv_cell( $city_lbl ),
					$this->escape_csv_cell( $full_addr ),
					$this->escape_csv_cell( $postcode ),
					$is_cod ? 'پرداخت در محل (پس‌کرایه)' : 'پرداخت آنلاین (پیش‌کرایه)',
					$cod_amt,
					$order->get_total(),
					$qty,
					$this->escape_csv_cell( implode( ' | ', $item_names ) ),
					$this->escape_csv_cell( $order->get_customer_note() ),
					$this->escape_csv_cell( $order->get_shipping_method() ),
					$this->escape_csv_cell( $tracking['code'] ),
				);
			}
		} else {
			$col_defs = array(
				'order_number'  => 'شماره سفارش',
				'name'          => 'مشتری',
				'phone'         => 'تلفن',
				'email'         => 'ایمیل',
				'state'         => 'استان',
				'city'          => 'شهر',
				'address'       => 'آدرس',
				'postcode'      => 'کد پستی',
				'date'          => 'تاریخ ثبت',
				'status'        => 'وضعیت',
				'payment'       => 'روش پرداخت',
				'shipping'      => 'روش ارسال',
				'tracking'      => 'کد رهگیری',
				'items'         => 'اقلام سفارش',
				'qty'           => 'تعداد اقلام',
				'shipping_cost' => 'هزینه ارسال',
				'discount'      => 'تخفیف',
				'total'         => 'مبلغ کل',
				'customer_note' => 'یادداشت مشتری',
			);

			if ( empty( $selected_cols ) ) {
				$selected_cols = array( 'order_number', 'name', 'phone', 'email', 'city', 'date', 'status', 'payment', 'qty', 'total' );
			} else {
				$selected_cols = array_values( array_intersect( array_keys( $col_defs ), $selected_cols ) );
				if ( empty( $selected_cols ) ) {
					$selected_cols = array_keys( $col_defs );
				}
			}

			$header = array();
			foreach ( $selected_cols as $ck ) {
				$header[] = $col_defs[ $ck ];
			}
			$rows[] = $header;

			foreach ( $orders as $order ) {
				if ( ! $this->is_real_order( $order ) ) {
					continue;
				}
				$count++;
				$date      = $this->format_date_parts( $order );
				$s_country = $order->get_shipping_country() ?: $order->get_billing_country();
				$state_raw = $order->get_shipping_state() ?: $order->get_billing_state();
				$state_lbl = $this->state_name( $s_country, $state_raw );
				$city_lbl  = $order->get_shipping_city() ?: $order->get_billing_city();
				$addr1     = $order->get_shipping_address_1() ?: $order->get_billing_address_1();
				$addr2     = $order->get_shipping_address_2() ?: $order->get_billing_address_2();
				$full_addr = implode( '، ', array_filter( array( $state_lbl, $city_lbl, $addr1, $addr2 ) ) );
				$postcode  = $order->get_shipping_postcode() ?: $order->get_billing_postcode();
				$tracking  = $this->get_order_tracking( $order );

				$qty        = 0;
				$item_names = array();
				foreach ( $order->get_items() as $item ) {
					$iq           = (int) $item->get_quantity();
					$qty         += $iq;
					$item_names[] = $item->get_name() . ' ×' . $iq;
				}

				$val_map = array(
					'order_number'  => $order->get_order_number(),
					'name'          => $this->escape_csv_cell( trim( $order->get_formatted_billing_full_name() ) ?: __( 'مهمان', 'rasadkhaneh' ) ),
					'phone'         => $this->escape_csv_cell( $order->get_billing_phone() ),
					'email'         => $this->escape_csv_cell( $order->get_billing_email() ),
					'state'         => $this->escape_csv_cell( $state_lbl ),
					'city'          => $this->escape_csv_cell( $city_lbl ),
					'address'       => $this->escape_csv_cell( $full_addr ),
					'postcode'      => $this->escape_csv_cell( $postcode ),
					'date'          => $date['date'] . ' ' . $date['time'],
					'status'        => $this->status_label( $order->get_status() ),
					'payment'       => $this->escape_csv_cell( $order->get_payment_method_title() ),
					'shipping'      => $this->escape_csv_cell( $order->get_shipping_method() ),
					'tracking'      => $this->escape_csv_cell( $tracking['code'] ),
					'items'         => $this->escape_csv_cell( implode( ' | ', $item_names ) ),
					'qty'           => $qty,
					'shipping_cost' => $order->get_shipping_total(),
					'discount'      => $order->get_discount_total(),
					'total'         => $order->get_total(),
					'customer_note' => $this->escape_csv_cell( $order->get_customer_note() ),
				);

				$line = array();
				foreach ( $selected_cols as $ck ) {
					$line[] = $val_map[ $ck ] ?? '';
				}
				$rows[] = $line;
			}
		}

		$fp = fopen( 'php://temp', 'r+' );
		fwrite( $fp, "\xEF\xBB\xBF" );
		foreach ( $rows as $r ) {
			fputcsv( $fp, $r );
		}
		rewind( $fp );
		$csv = stream_get_contents( $fp );
		fclose( $fp );

		$prefix = ( 'postal' === $export_format ) ? 'rasadkhaneh-postal-' : 'rasadkhaneh-orders-';
		wp_send_json_success(
			array(
				'csv'      => base64_encode( $csv ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				'filename' => $prefix . gmdate( 'Ymd-His' ) . '.csv',
				'count'    => $count,
			)
		);
	}

	public function invalidate_customers_cache() {
		update_option( 'rasadkhaneh_customers_cache_ver', (int) get_option( 'rasadkhaneh_customers_cache_ver', 1 ) + 1, false );
	}

	/**
	 * One normalized row per real order: billing falls back to shipping, `ck` is the customer key.
	 * Works on HPOS tables or the legacy posts/postmeta pivot. `$where` must be prepared SQL.
	 */
	private function customer_orders_sql( $where = '' ) {
		global $wpdb;
		$statuses = array_values( array_diff( array_keys( Rasadkhaneh_Admin::order_statuses() ), array( 'wc-checkout-draft' ) ) );
		$in       = $statuses ? $wpdb->prepare( implode( ',', array_fill( 0, count( $statuses ), '%s' ) ), $statuses ) : "''";
		if ( $this->is_hpos_enabled() ) {
			$addr = "{$wpdb->prefix}wc_order_addresses";
			$base = "SELECT o.id, o.customer_id AS cid, o.status, o.date_created_gmt AS d, o.total_amount AS total,
			                op.discount_total_amount AS discount, COALESCE(NULLIF(TRIM(o.billing_email), ''), ba.email) AS b_email,
			                ba.phone AS b_phone, sa.phone AS s_phone, ba.first_name AS b_first, ba.last_name AS b_last,
			                sa.first_name AS s_first, sa.last_name AS s_last, ba.city AS b_city, sa.city AS s_city,
			                ba.state AS b_state, sa.state AS s_state, ba.country AS b_country, sa.country AS s_country,
			                ba.address_1 AS b_addr1, ba.address_2 AS b_addr2, sa.address_1 AS s_addr1, sa.address_2 AS s_addr2,
			                ba.postcode AS b_post, sa.postcode AS s_post
			         FROM {$wpdb->prefix}wc_orders o
			         LEFT JOIN {$wpdb->prefix}wc_order_operational_data op ON op.order_id = o.id
			         LEFT JOIN $addr ba ON ba.order_id = o.id AND ba.address_type = 'billing'
			         LEFT JOIN $addr sa ON sa.order_id = o.id AND sa.address_type = 'shipping'
			         WHERE o.type = 'shop_order' AND o.status IN ($in) $where";
		} else {
			$meta = array(
				'cid'       => '_customer_user',
				'total'     => '_order_total',
				'discount'  => '_cart_discount',
				'b_email'   => '_billing_email',
				'b_phone'   => '_billing_phone',
				's_phone'   => '_shipping_phone',
				'b_first'   => '_billing_first_name',
				'b_last'    => '_billing_last_name',
				's_first'   => '_shipping_first_name',
				's_last'    => '_shipping_last_name',
				'b_city'    => '_billing_city',
				's_city'    => '_shipping_city',
				'b_state'   => '_billing_state',
				's_state'   => '_shipping_state',
				'b_country' => '_billing_country',
				's_country' => '_shipping_country',
				'b_addr1'   => '_billing_address_1',
				'b_addr2'   => '_billing_address_2',
				's_addr1'   => '_shipping_address_1',
				's_addr2'   => '_shipping_address_2',
				'b_post'    => '_billing_postcode',
				's_post'    => '_shipping_postcode',
			);
			$cols = '';
			foreach ( $meta as $alias => $key ) {
				$cols .= ", MAX(CASE WHEN m.meta_key = '$key' THEN m.meta_value END) AS $alias";
			}
			$base = "SELECT p.ID AS id, MAX(p.post_status) AS status, MAX(p.post_date_gmt) AS d $cols
			         FROM {$wpdb->posts} p
			         LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key IN ('" . implode( "','", $meta ) . "')
			         WHERE p.post_type = 'shop_order' AND p.post_status IN ($in) $where
			         GROUP BY p.ID";
		}
		$pick = static function ( $col ) {
			return "COALESCE(NULLIF(TRIM(b.b_$col), ''), NULLIF(TRIM(b.s_$col), ''), '')";
		};
		$join = static function ( $a, $b ) {
			return "NULLIF(TRIM(CONCAT_WS(' ', TRIM(b.$a), TRIM(b.$b))), '')";
		};
		$norm = "SELECT b.id, CAST(COALESCE(b.cid, 0) AS UNSIGNED) AS cid, b.status, b.d,
		                CAST(COALESCE(b.total, 0) AS DECIMAL(26,8)) AS total, CAST(COALESCE(b.discount, 0) AS DECIMAL(26,8)) AS discount,
		                CASE WHEN b.status IN ('wc-cancelled', 'wc-failed') THEN 0 ELSE 1 END AS valid,
		                LOWER(TRIM(COALESCE(b.b_email, ''))) AS email, {$pick('phone')} AS phone,
		                COALESCE({$join('b_first', 'b_last')}, {$join('s_first', 's_last')}, '') AS name,
		                {$pick('city')} AS city, {$pick('post')} AS postcode,
		                COALESCE({$join('b_addr1', 'b_addr2')}, {$join('s_addr1', 's_addr2')}, '') AS address,
		                CASE WHEN NULLIF(TRIM(b.b_state), '') IS NOT NULL THEN CONCAT(COALESCE(b.b_country, ''), ':', TRIM(b.b_state))
		                     WHEN NULLIF(TRIM(b.s_state), '') IS NOT NULL THEN CONCAT(COALESCE(b.s_country, ''), ':', TRIM(b.s_state))
		                     ELSE '' END AS region
		         FROM ($base) b";
		return "SELECT n.*, CASE WHEN n.cid > 0 THEN CONCAT('u_', n.cid) WHEN n.email <> '' THEN CONCAT('e_', n.email)
		                         WHEN n.phone <> '' THEN CONCAT('p_', n.phone) ELSE CONCAT('g_', n.id) END AS ck
		        FROM ($norm) n";
	}

	/** Prepared pre-filter so a single customer's lookup doesn't normalize every order. */
	private function customer_key_where( $key ) {
		global $wpdb;
		$hpos    = $this->is_hpos_enabled();
		$val     = substr( $key, 2 );
		$meta_in = static function ( $keys, $value ) use ( $wpdb ) {
			return $wpdb->prepare( "AND p.ID IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ('" . implode( "','", $keys ) . "') AND meta_value = %s)", $value );
		};
		switch ( $key[0] ) {
			case 'g':
				return $wpdb->prepare( $hpos ? 'AND o.id = %d' : 'AND p.ID = %d', (int) $val );
			case 'u':
				return $hpos ? $wpdb->prepare( 'AND o.customer_id = %d', (int) $val ) : $meta_in( array( '_customer_user' ), (string) (int) $val );
			case 'e':
				return $hpos ? $wpdb->prepare( 'AND (o.billing_email = %s OR ba.email = %s)', $val, $val ) : $meta_in( array( '_billing_email' ), $val );
			default:
				return $hpos ? $wpdb->prepare( 'AND (ba.phone = %s OR sa.phone = %s)', $val, $val ) : $meta_in( array( '_billing_phone', '_shipping_phone' ), $val );
		}
	}

	private function build_customers_dataset() {
		global $wpdb;
		$sep  = "\x1f";
		$last = static function ( $col ) use ( $sep ) {
			return "SUBSTRING_INDEX(GROUP_CONCAT(NULLIF(c.$col, '') ORDER BY c.d DESC, c.id DESC SEPARATOR '$sep'), '$sep', 1) AS $col";
		};
		$agg = $wpdb->get_results(
			"SELECT c.ck, MAX(c.cid) AS cid, SUM(c.valid) AS orders, COUNT(*) - SUM(c.valid) AS cancelled,
			        SUM(c.valid * c.total) AS total, MIN(c.d) AS first_d, MAX(c.d) AS last_d,
			        {$last('name')}, {$last('email')}, {$last('phone')}, {$last('city')}, {$last('region')}, {$last('address')}, {$last('postcode')}
			 FROM (" . $this->customer_orders_sql() . ') c GROUP BY c.ck',
			ARRAY_A
		);
		if ( $wpdb->last_error ) {
			wp_send_json_error( array( 'message' => __( 'دریافت اطلاعات مشتریان ناموفق بود.', 'rasadkhaneh' ) ), 500 );
		}

		$now  = time();
		$ts   = static function ( $gmt ) {
			return $gmt ? (int) strtotime( $gmt . ' UTC' ) : 0;
		};
		$make = function ( array $c ) use ( $now ) {
			$c['state']         = $this->state_name( $c['country'], $c['state'] );
			$c['aov']           = $c['orders'] > 0 ? round( $c['total'] / $c['orders'], 2 ) : 0;
			$c['total']         = round( $c['total'], 2 );
			$c['lastOrder']     = $c['lastOrderTs'] ? $this->format_jalali_ts( $c['lastOrderTs'], 'date' ) : '—';
			$c['daysSinceLast'] = $c['lastOrderTs'] ? (int) floor( max( 0, $now - $c['lastOrderTs'] ) / DAY_IN_SECONDS ) : null;
			$c['editUrl']       = $c['customerId'] > 0 ? admin_url( 'user-edit.php?user_id=' . $c['customerId'] ) : '';
			unset( $c['country'] );
			return $c;
		};

		$rows = array();
		foreach ( $agg as $r ) {
			list( $country, $state ) = array_pad( explode( ':', (string) $r['region'], 2 ), 2, '' );
			$rows[ $r['ck'] ] = $make(
				array(
					'key'             => $r['ck'],
					'customerId'      => (int) $r['cid'],
					'name'            => '' !== (string) $r['name'] ? $r['name'] : __( 'مهمان', 'rasadkhaneh' ),
					'email'           => (string) $r['email'],
					'phone'           => (string) $r['phone'],
					'city'            => (string) $r['city'],
					'country'         => $country,
					'state'           => $state,
					'address'         => (string) $r['address'],
					'postcode'        => (string) $r['postcode'],
					'orders'          => (int) $r['orders'],
					'cancelledOrders' => (int) $r['cancelled'],
					'total'           => (float) $r['total'],
					'firstOrderTs'    => $ts( $r['first_d'] ),
					'lastOrderTs'     => $ts( $r['last_d'] ),
				)
			);
		}

		// Registered customers who never ordered.
		$um_keys = array( 'billing_first_name', 'billing_last_name', 'billing_phone', 'billing_city', 'billing_state', 'billing_country', 'billing_address_1', 'billing_address_2', 'billing_postcode' );
		$cols    = '';
		foreach ( $um_keys as $k ) {
			$cols .= ", MAX(CASE WHEN um.meta_key = '$k' THEN um.meta_value END) AS $k";
		}
		$users = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT u.ID, MAX(u.user_email) AS user_email, MAX(u.display_name) AS display_name, MAX(u.user_registered) AS registered $cols
				 FROM {$wpdb->users} u
				 JOIN {$wpdb->usermeta} cap ON cap.user_id = u.ID AND cap.meta_key = %s AND cap.meta_value LIKE %s
				 LEFT JOIN {$wpdb->usermeta} um ON um.user_id = u.ID AND um.meta_key IN ('" . implode( "','", $um_keys ) . "')
				 GROUP BY u.ID",
				$wpdb->get_blog_prefix() . 'capabilities',
				'%' . $wpdb->esc_like( '"customer"' ) . '%'
			),
			ARRAY_A
		);
		$registered = array();
		foreach ( (array) $users as $u ) {
			$key = 'u_' . $u['ID'];
			if ( isset( $rows[ $key ] ) ) {
				continue;
			}
			$name = trim( $u['billing_first_name'] . ' ' . $u['billing_last_name'] );
			if ( '' === $name ) {
				$name = '' !== (string) $u['display_name'] ? $u['display_name'] : __( 'کاربر', 'rasadkhaneh' );
			}
			$registered[ $key ] = $ts( $u['registered'] );
			$rows[ $key ]       = $make(
				array(
					'key'             => $key,
					'customerId'      => (int) $u['ID'],
					'name'            => $name,
					'email'           => (string) $u['user_email'],
					'phone'           => trim( (string) $u['billing_phone'] ),
					'city'            => trim( (string) $u['billing_city'] ),
					'country'         => (string) $u['billing_country'],
					'state'           => (string) $u['billing_state'],
					'address'         => trim( $u['billing_address_1'] . ' ' . $u['billing_address_2'] ),
					'postcode'        => (string) $u['billing_postcode'],
					'orders'          => 0,
					'cancelledOrders' => 0,
					'total'           => 0.0,
					'firstOrderTs'    => 0,
					'lastOrderTs'     => 0,
				)
			);
		}

		// VIP = active buyers (last 90 days) ranked by highest order count and/or highest spend.
		$opts             = get_option( 'rasadkhaneh_settings', array() );
		$threshold        = (float) apply_filters( 'rasadkhaneh_vip_threshold', is_array( $opts ) ? (float) ( $opts['vip_threshold'] ?? 0 ) : 0.0 );
		$vip_recency_days = max( 1, (int) apply_filters( 'rasadkhaneh_vip_recency_days', 90 ) );

		$active_totals = array();
		$active_orders = array();
		$all_spend_sum = 0.0;
		$all_buyers_n  = 0;
		foreach ( $rows as $r ) {
			if ( $r['orders'] > 0 && $r['total'] > 0 ) {
				$all_spend_sum += $r['total'];
				$all_buyers_n++;
				if ( null !== $r['daysSinceLast'] && $r['daysSinceLast'] <= $vip_recency_days ) {
					$active_totals[] = $r['total'];
					$active_orders[] = (int) $r['orders'];
				}
			}
		}
		rsort( $active_totals );
		rsort( $active_orders );
		$avg_buyer_spend  = $all_buyers_n > 0 ? ( $all_spend_sum / $all_buyers_n ) : 0.0;
		$spend_cutoff_15  = $active_totals ? $active_totals[ max( 0, (int) ceil( count( $active_totals ) * 0.15 ) - 1 ) ] : INF;
		$spend_cutoff_05  = $active_totals ? $active_totals[ max( 0, (int) ceil( count( $active_totals ) * 0.05 ) - 1 ) ] : INF;
		$max_active_ord   = $active_orders ? $active_orders[0] : 0;
		$orders_cutoff_15 = $active_orders ? $active_orders[ max( 0, (int) ceil( count( $active_orders ) * 0.15 ) - 1 ) ] : PHP_INT_MAX;
		$orders_vip_min   = $max_active_ord >= 3 ? max( 3, $orders_cutoff_15 ) : 2;

		$today = new DateTimeImmutable( 'today', $this->get_timezone() );
		list( , , $jd ) = self::gregorian_to_jalali( $today->format( 'Y' ), $today->format( 'n' ), $today->format( 'j' ) );
		$month_start = $today->modify( '-' . ( $jd - 1 ) . ' days' )->getTimestamp();

		$counts    = array_fill_keys( array( 'all', 'vip', 'repeat', 'new', 'at_risk', 'registered', 'guest' ), 0 );
		$buyers    = 0;
		$repeaters = 0;
		$ltv       = 0.0;
		$new_month = 0;
		$cities    = array();
		foreach ( $rows as $k => &$row ) {
			$days = $row['daysSinceLast'];
			$segs = array();
			$is_vip_active = $row['orders'] >= 1 && $row['total'] > 0 && null !== $days && $days <= $vip_recency_days;
			if ( $is_vip_active ) {
				$vip_by_threshold = ( $threshold > 0 && $row['total'] >= $threshold );
				$vip_by_orders    = ( $row['orders'] >= $orders_vip_min );
				$vip_by_repeat    = ( $row['orders'] >= 2 && $row['total'] >= $spend_cutoff_15 );
				$vip_by_whale     = ( $row['orders'] === 1 && $row['total'] >= $spend_cutoff_05 && $avg_buyer_spend > 0 && $row['total'] >= ( $avg_buyer_spend * 2.5 ) );
				if ( $vip_by_threshold || $vip_by_orders || $vip_by_repeat || $vip_by_whale ) {
					$segs[] = 'vip';
				}
			}
			if ( $row['orders'] >= 1 && null !== $days && $days >= 90 ) {
				$segs[] = 'at_risk';
			}
			if ( $row['orders'] >= 2 ) {
				$segs[] = 'repeat';
			}
			if ( 1 === $row['orders'] && null !== $days && $days <= 30 ) {
				$segs[] = 'new';
			}
			$row['segments']     = $segs;
			$row['segmentBadge'] = ( $row['cancelledOrders'] >= 2 && $row['cancelledOrders'] >= $row['orders'] ) ? 'risk' : ( $segs[0] ?? '' );

			$counts['all']++;
			$counts[ $row['customerId'] > 0 ? 'registered' : 'guest' ]++;
			foreach ( $segs as $s ) {
				$counts[ $s ]++;
			}
			if ( $row['orders'] > 0 ) {
				$buyers++;
				$ltv += $row['total'];
				if ( $row['orders'] >= 2 ) {
					$repeaters++;
				}
			}
			if ( ( $row['firstOrderTs'] ?: ( $registered[ $k ] ?? 0 ) ) >= $month_start ) {
				$new_month++;
			}
			if ( '' !== $row['city'] ) {
				$cities[ $row['city'] ] = true;
			}
		}
		unset( $row );
		$cities = array_map( 'strval', array_keys( $cities ) );
		sort( $cities );

		return array(
			'rows'          => $rows,
			'summary'       => array(
				'totalCustomers' => $counts['all'],
				'repeatRate'     => $buyers ? round( 100 * $repeaters / $buyers, 1 ) : 0,
				'avgLtv'         => $buyers ? round( $ltv / $buyers, 2 ) : 0,
				'newThisMonth'   => $new_month,
				'vipCount'       => $counts['vip'],
				'atRiskCount'    => $counts['at_risk'],
			),
			'segmentCounts' => $counts,
			'cities'        => $cities,
		);
	}

	/** Cached customer dataset (rows keyed by customer key) with live CRM tags overlaid. */
	private function get_customers_dataset( $force = false ) {
		$cache_key = 'rasadkhaneh_cust_v2_' . (int) get_option( 'rasadkhaneh_customers_cache_ver', 1 );
		$data      = $force ? false : get_transient( $cache_key );
		if ( ! is_array( $data ) || ! isset( $data['rows'] ) ) {
			$data = $this->build_customers_dataset();
			set_transient( $cache_key, $data, 5 * MINUTE_IN_SECONDS );
		}
		$crm       = $this->get_crm_map();
		$vip_count = 0;
		foreach ( $data['rows'] as $k => &$row ) {
			$entry             = $crm[ $k ] ?? null;
			$row['crmTags']    = $entry ? $entry['tags'] : array();
			$row['hasCrmNote'] = $entry && '' !== $entry['note'];
			$vip_override      = $entry ? (string) ( $entry['vipOverride'] ?? '' ) : '';

			$segs        = is_array( $row['segments'] ?? null ) ? $row['segments'] : array();
			$had_vip     = in_array( 'vip', $segs, true );
			$has_vip_tag = false;
			foreach ( $row['crmTags'] as $tg ) {
				if ( 0 === strcasecmp( trim( (string) $tg ), 'VIP' ) ) {
					$has_vip_tag = true;
					break;
				}
			}

			if ( 'off' === $vip_override ) {
				$is_vip = false;
			} elseif ( 'on' === $vip_override || $has_vip_tag ) {
				$is_vip = true;
			} else {
				$is_vip = $had_vip;
			}

			if ( $is_vip && ! $had_vip ) {
				array_unshift( $segs, 'vip' );
			} elseif ( ! $is_vip && $had_vip ) {
				$segs = array_values( array_diff( $segs, array( 'vip' ) ) );
			}

			$row['segments']     = $segs;
			$row['segmentBadge'] = ( (int) ( $row['cancelledOrders'] ?? 0 ) >= 2 && (int) ( $row['cancelledOrders'] ?? 0 ) >= (int) ( $row['orders'] ?? 0 ) )
				? 'risk'
				: ( $segs[0] ?? '' );

			if ( $is_vip ) {
				$vip_count++;
			}
		}
		unset( $row );
		if ( isset( $data['segmentCounts'] ) && is_array( $data['segmentCounts'] ) ) {
			$data['segmentCounts']['vip'] = $vip_count;
		}
		if ( isset( $data['summary'] ) && is_array( $data['summary'] ) ) {
			$data['summary']['vipCount'] = $vip_count;
		}
		return $data;
	}

	private function normalize_crm( $v ) {
		$v   = is_array( $v ) ? $v : array();
		$ovr = isset( $v['vipOverride'] ) ? (string) $v['vipOverride'] : '';
		return array(
			'tags'        => array_values( array_filter( array_map( 'strval', (array) ( $v['tags'] ?? array() ) ), 'strlen' ) ),
			'note'        => (string) ( $v['note'] ?? '' ),
			'vipOverride' => in_array( $ovr, array( 'on', 'off' ), true ) ? $ovr : '',
		);
	}

	/** All CRM entries: option map wins over the per-user meta copy. */
	private function get_crm_map() {
		global $wpdb;
		$map  = array();
		$meta = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s", '_rasadkhaneh_crm' ), ARRAY_A );
		foreach ( (array) $meta as $m ) {
			$map[ 'u_' . $m['user_id'] ] = $this->normalize_crm( maybe_unserialize( $m['meta_value'] ) );
		}
		$opt = get_option( 'rasadkhaneh_customer_crm', array() );
		foreach ( is_array( $opt ) ? $opt : array() as $k => $v ) {
			$map[ (string) $k ] = $this->normalize_crm( $v );
		}
		return $map;
	}

	private function get_customer_crm( $key ) {
		$opt = get_option( 'rasadkhaneh_customer_crm', array() );
		if ( is_array( $opt ) && isset( $opt[ $key ] ) ) {
			return $this->normalize_crm( $opt[ $key ] );
		}
		if ( 0 === strpos( $key, 'u_' ) ) {
			return $this->normalize_crm( get_user_meta( (int) substr( $key, 2 ), '_rasadkhaneh_crm', true ) );
		}
		return $this->normalize_crm( null );
	}

	/** `cust_key`, or one derived from customer_id/email/phone with the same precedence as the aggregation. */
	private function request_customer_key() {
		$raw = wp_unslash( $_POST );
		$str = static function ( $k ) use ( $raw ) {
			return isset( $raw[ $k ] ) && is_scalar( $raw[ $k ] ) ? trim( sanitize_text_field( (string) $raw[ $k ] ) ) : '';
		};
		$key = $str( 'cust_key' );
		if ( '' === $key ) {
			$cid   = absint( $str( 'customer_id' ) );
			$email = strtolower( sanitize_email( $str( 'email' ) ) );
			$phone = $str( 'phone' );
			$key   = $cid ? 'u_' . $cid : ( '' !== $email ? 'e_' . $email : ( '' !== $phone ? 'p_' . $phone : '' ) );
		}
		return preg_match( '/^(?:[ug]_[1-9]\d*|[ep]_.{1,190})$/u', $key ) ? $key : '';
	}

	private function customer_query_params() {
		$raw = wp_unslash( $_POST );
		$str = static function ( $k, $default = '' ) use ( $raw ) {
			return isset( $raw[ $k ] ) && is_scalar( $raw[ $k ] ) ? trim( sanitize_text_field( (string) $raw[ $k ] ) ) : $default;
		};
		$pick = static function ( $value, array $allowed ) {
			return in_array( $value, $allowed, true ) ? $value : $allowed[0];
		};
		return array(
			'search'   => $this->normalize_digits( $str( 'search' ) ),
			'segment'  => $pick( $str( 'segment', 'all' ), array( 'all', 'vip', 'repeat', 'new', 'at_risk', 'registered', 'guest' ) ),
			'city'     => $str( 'city' ),
			'sort_by'  => $pick( $str( 'sort_by', 'total' ), array( 'total', 'orders', 'recent' ) ),
			'sort_dir' => $pick( $str( 'sort_dir', 'desc' ), array( 'desc', 'asc' ) ),
			'page'     => max( 1, absint( $str( 'page', '1' ) ) ),
			'per_page' => (int) $pick( $str( 'per_page', '20' ), array( '20', '12', '50', '100' ) ),
			'force'    => '1' === $str( 'force' ),
		);
	}

	/** Filter by segment/city/search, then sort. Returns a list. */
	private function filter_customers( array $rows, array $p ) {
		$rows = array_filter(
			$rows,
			function ( $c ) use ( $p ) {
				if ( 'registered' === $p['segment'] && $c['customerId'] <= 0 ) {
					return false;
				}
				if ( 'guest' === $p['segment'] && $c['customerId'] > 0 ) {
					return false;
				}
				if ( ! in_array( $p['segment'], array( 'all', 'registered', 'guest' ), true ) && ! in_array( $p['segment'], $c['segments'], true ) ) {
					return false;
				}
				if ( '' !== $p['city'] && 0 !== strcasecmp( trim( $c['city'] ), $p['city'] ) ) {
					return false;
				}
				if ( '' === $p['search'] ) {
					return true;
				}
				$hay = $this->normalize_digits( implode( ' ', array( $c['name'], $c['email'], $c['phone'], $c['city'], implode( ' ', $c['crmTags'] ) ) ) );
				return false !== stripos( $hay, $p['search'] );
			}
		);
		$field = array( 'total' => 'total', 'orders' => 'orders', 'recent' => 'lastOrderTs' )[ $p['sort_by'] ];
		$dir   = 'asc' === $p['sort_dir'] ? 1 : -1;
		usort(
			$rows,
			static function ( $a, $b ) use ( $field, $dir ) {
				return ( $a[ $field ] <=> $b[ $field ] ) * $dir ?: ( $b['total'] <=> $a['total'] ) ?: strcmp( $a['key'], $b['key'] );
			}
		);
		return $rows;
	}

	public function rasadkhaneh_get_customers() {
		$this->verify( 'rh_view_customers' );
		$p    = $this->customer_query_params();
		$data = $this->get_customers_dataset( $p['force'] );
		$rows = $this->filter_customers( $data['rows'], $p );

		wp_send_json_success(
			array(
				'rows'          => array_slice( $rows, ( $p['page'] - 1 ) * $p['per_page'], $p['per_page'] ),
				'total'         => count( $rows ),
				'page'          => $p['page'],
				'perPage'       => $p['per_page'],
				'summary'       => $data['summary'],
				'segmentCounts' => $data['segmentCounts'],
				'cities'        => $data['cities'],
			)
		);
	}

	public function rasadkhaneh_get_customer_detail() {
		$this->verify( 'rh_view_customers' );
		global $wpdb;

		$key = $this->request_customer_key();
		if ( '' === $key ) {
			wp_send_json_error( array( 'message' => __( 'شناسه مشتری نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}
		$data = $this->get_customers_dataset();
		if ( ! isset( $data['rows'][ $key ] ) ) {
			$data = $this->get_customers_dataset( true );
		}
		if ( ! isset( $data['rows'][ $key ] ) ) {
			wp_send_json_error( array( 'message' => __( 'مشتری یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		$orders = $wpdb->get_results(
			'SELECT c.id, c.status, c.d, c.total, c.discount, c.valid FROM (' . $this->customer_orders_sql( $this->customer_key_where( $key ) ) . ') c
			 WHERE ' . $wpdb->prepare( 'c.ck = %s', $key ) . ' ORDER BY c.d DESC, c.id DESC',
			ARRAY_A
		);
		if ( $wpdb->last_error ) {
			wp_send_json_error( array( 'message' => __( 'دریافت اطلاعات مشتری ناموفق بود.', 'rasadkhaneh' ) ), 500 );
		}

		// Last 6 Jalali months, oldest first. Stepping back `jd` days lands on the previous month's last day.
		$tz        = $this->get_timezone();
		$month_key = static function ( DateTimeImmutable $dt ) {
			list( $jy, $jm, $jd ) = self::gregorian_to_jalali( $dt->format( 'Y' ), $dt->format( 'n' ), $dt->format( 'j' ) );
			return array( $jy . '-' . $jm, $jd );
		};
		$series = array();
		$cursor = new DateTimeImmutable( 'today', $tz );
		for ( $i = 0; $i < 6; $i++ ) {
			list( $mk, $jd )  = $month_key( $cursor );
			$series[ $mk ] = array( 'label' => $this->format_jalali_ts( $cursor->getTimestamp(), 'month' ), 'total' => 0.0, 'count' => 0 );
			$cursor        = $cursor->modify( '-' . $jd . ' days' );
		}
		$series = array_reverse( $series );

		$valid_ids = array();
		$spent     = 0.0;
		$discount  = 0.0;
		$cancelled = 0;
		$first     = 0;
		$last      = 0;
		foreach ( (array) $orders as $o ) {
			$ts = $o['d'] ? (int) strtotime( $o['d'] . ' UTC' ) : 0;
			if ( $ts ) {
				$first = $first ? min( $first, $ts ) : $ts;
				$last  = max( $last, $ts );
			}
			if ( ! (int) $o['valid'] ) {
				$cancelled++;
				continue;
			}
			$valid_ids[] = (int) $o['id'];
			$spent      += (float) $o['total'];
			$discount   += (float) $o['discount'];
			if ( $ts ) {
				list( $mk ) = $month_key( ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( $tz ) );
				if ( isset( $series[ $mk ] ) ) {
					$series[ $mk ]['total'] += (float) $o['total'];
					$series[ $mk ]['count']++;
				}
			}
		}

		$top = array();
		if ( $valid_ids ) {
			$top_sql = "SELECT x.pid AS id, MAX(x.name) AS name, SUM(x.qty) AS qty, SUM(x.total) AS total
				FROM (SELECT MAX(i.order_item_name) AS name,
				             CAST(COALESCE(MAX(CASE WHEN m.meta_key = '_product_id' THEN m.meta_value END), 0) AS UNSIGNED) AS pid,
				             CAST(COALESCE(MAX(CASE WHEN m.meta_key = '_qty' THEN m.meta_value END), 0) AS DECIMAL(26,8)) AS qty,
				             CAST(COALESCE(MAX(CASE WHEN m.meta_key = '_line_total' THEN m.meta_value END), 0) AS DECIMAL(26,8)) AS total
				      FROM {$wpdb->prefix}woocommerce_order_items i
				      LEFT JOIN {$wpdb->prefix}woocommerce_order_itemmeta m ON m.order_item_id = i.order_item_id AND m.meta_key IN ('_product_id', '_qty', '_line_total')
				      WHERE i.order_item_type = 'line_item' AND i.order_id IN (" . implode( ',', $valid_ids ) . ")
				      GROUP BY i.order_item_id) x
				GROUP BY x.pid, CASE WHEN x.pid = 0 THEN x.name ELSE '' END
				ORDER BY SUM(x.qty) DESC, SUM(x.total) DESC LIMIT 5";
			$top = $wpdb->get_results( $top_sql, ARRAY_A );
			$top = array_map(
				static function ( $t ) {
					return array( 'id' => (int) $t['id'], 'name' => $t['name'], 'qty' => (float) $t['qty'], 'total' => round( (float) $t['total'], 2 ) );
				},
				(array) $top
			);
		}

		$recent = array();
		foreach ( array_slice( (array) $orders, 0, 30 ) as $o ) {
			$order = wc_get_order( (int) $o['id'] );
			if ( ! $this->is_real_order( $order ) ) {
				continue;
			}
			$qty = 0;
			foreach ( $order->get_items() as $item ) {
				$qty += (int) $item->get_quantity();
			}
			$st       = $this->normalize_status( $order->get_status() );
			$recent[] = array(
				'id'          => $order->get_id(),
				'number'      => $order->get_order_number(),
				'date'        => $this->format_date_parts( $order )['date'],
				'status'      => $st,
				'statusLabel' => $this->status_label( $st ),
				'total'       => (float) $order->get_total(),
				'itemsCount'  => $qty,
				'payment'     => $order->get_payment_method_title(),
			);
		}

		$valid = count( $valid_ids );
		wp_send_json_success(
			array(
				'profile'       => $data['rows'][ $key ],
				'metrics'       => array(
					'totalSpent'      => round( $spent, 2 ),
					'aov'             => $valid ? round( $spent / $valid, 2 ) : 0,
					'validOrders'     => $valid,
					'cancelledOrders' => $cancelled,
					'totalDiscount'   => round( $discount, 2 ),
					'firstOrder'      => $first ? $this->format_jalali_ts( $first, 'date' ) : '—',
					'lastOrder'       => $last ? $this->format_jalali_ts( $last, 'date' ) : '—',
					'daysSinceLast'   => $last ? (int) floor( max( 0, time() - $last ) / DAY_IN_SECONDS ) : null,
				),
				'topProducts'   => $top,
				'monthlySeries' => array_values( $series ),
				'orders'        => $recent,
				'crm'           => $this->get_customer_crm( $key ),
				'roleAccess'    => ( function () use ( $data, $key ) {
					$cid = (int) ( $data['rows'][ $key ]['customerId'] ?? 0 );
					if ( $cid <= 0 || ! class_exists( 'Rasadkhaneh_Roles' ) || ! Rasadkhaneh_Roles::can( 'rh_manage_roles' ) ) {
						return null;
					}
					$u = get_userdata( $cid );
					if ( ! $u ) {
						return null;
					}
					$u_roles = is_array( $u->roles ) ? array_values( $u->roles ) : array();
					return array(
						'userId'      => $cid,
						'currentRole' => $u_roles[0] ?? 'customer',
						'isMe'        => $cid === get_current_user_id(),
						'roles'       => Rasadkhaneh_Roles::get_assignable_roles(),
					);
				} )(),
			)
		);
	}

	public function rasadkhaneh_save_customer_crm() {
		$this->verify( 'rh_view_customers' );

		$key = $this->request_customer_key();
		if ( '' === $key ) {
			wp_send_json_error( array( 'message' => __( 'شناسه مشتری نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}

		$raw  = wp_unslash( $_POST['tags'] ?? array() );
		$raw  = is_array( $raw ) ? $raw : ( preg_split( '/[,،]/u', (string) $raw ) ?: array() );
		$tags = array();
		foreach ( $raw as $t ) {
			$t = is_scalar( $t ) ? trim( sanitize_text_field( (string) $t ) ) : '';
			if ( '' !== $t ) {
				$tags[] = mb_substr( $t, 0, 40 );
			}
		}
		$note        = $_POST['note'] ?? '';
		$raw_ovr     = isset( $_POST['vip_override'] ) ? sanitize_key( wp_unslash( (string) $_POST['vip_override'] ) ) : '';
		$vip_ovr     = in_array( $raw_ovr, array( 'on', 'off' ), true ) ? $raw_ovr : '';
		$clean_tags  = array_slice( array_values( array_unique( $tags ) ), 0, 20 );
		if ( 'off' === $vip_ovr ) {
			$clean_tags = array_values( array_filter( $clean_tags, static function ( $t ) { return 0 !== strcasecmp( trim( $t ), 'VIP' ); } ) );
		}
		$crm   = array(
			'tags'        => $clean_tags,
			'note'        => is_scalar( $note ) ? mb_substr( sanitize_textarea_field( wp_unslash( (string) $note ) ), 0, 5000 ) : '',
			'vipOverride' => $vip_ovr,
		);
		$empty = ! $crm['tags'] && '' === $crm['note'] && '' === $crm['vipOverride'];

		$map = get_option( 'rasadkhaneh_customer_crm', array() );
		$map = is_array( $map ) ? $map : array();
		if ( $empty ) {
			unset( $map[ $key ] );
		} else {
			$map[ $key ] = $crm;
		}
		update_option( 'rasadkhaneh_customer_crm', $map, false );

		$cid = 0 === strpos( $key, 'u_' ) ? (int) substr( $key, 2 ) : 0;
		if ( $cid > 0 && get_userdata( $cid ) ) {
			if ( $empty ) {
				delete_user_meta( $cid, '_rasadkhaneh_crm' );
			} else {
				update_user_meta( $cid, '_rasadkhaneh_crm', $crm );
			}
		}

		$ds = $this->get_customers_dataset();
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$c_name = $ds['rows'][ $key ]['name'] ?? $key;
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'customers',
				'action'       => 'customer_crm_updated',
				'severity'     => 'info',
				'object_type'  => 'customer',
				'object_id'    => (int) $cid,
				'object_label' => $c_name,
				'summary'      => sprintf( __( 'اطلاعات CRM مشتری «%s» به‌روزرسانی شد', 'rasadkhaneh' ), $c_name ),
				'details'      => array( 'وضعیت VIP' => (string) ( $crm['vipOverride'] ?? 'auto' ), 'برچسب‌ها' => implode( '، ', (array) $crm['tags'] ) ),
			) );
		}
		wp_send_json_success(
			array(
				'tags'          => $crm['tags'],
				'note'          => $crm['note'],
				'vipOverride'   => $crm['vipOverride'],
				'profile'       => $ds['rows'][ $key ] ?? null,
				'segmentCounts' => $ds['segmentCounts'] ?? null,
				'summary'       => $ds['summary'] ?? null,
			)
		);
	}

	public function rasadkhaneh_export_customers_csv() {
		$this->verify( 'rh_view_customers' );
		$p    = $this->customer_query_params();
		$rows = $this->filter_customers( $this->get_customers_dataset()['rows'], $p );

		$fp    = fopen( 'php://temp', 'w+' );
		$write = function ( $row ) use ( $fp ) {
			fputcsv( $fp, array_map( array( $this, 'escape_csv_cell' ), $row ), ',', '"', '' );
		};
		fwrite( $fp, "\xEF\xBB\xBF" );
		$write( array( 'Name', 'Type', 'Email', 'Phone', 'City', 'Orders', 'Cancelled', 'Total', 'AOV', 'LastOrder', 'Segment', 'Tags' ) );
		foreach ( $rows as $c ) {
			$write(
				array(
					$c['name'],
					$c['customerId'] > 0 ? 'Registered' : 'Guest',
					$c['email'],
					$c['phone'],
					$c['city'],
					$c['orders'],
					$c['cancelledOrders'],
					$c['total'],
					$c['aov'],
					$c['lastOrder'],
					$c['segmentBadge'],
					implode( ', ', $c['crmTags'] ),
				)
			);
		}
		rewind( $fp );
		$csv = stream_get_contents( $fp );
		fclose( $fp );

		wp_send_json_success(
			array(
				'csv'      => base64_encode( $csv ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				'filename' => 'rasadkhaneh-customers-' . gmdate( 'Ymd-His' ) . '.csv',
				'count'    => count( $rows ),
			)
		);
	}

	private function format_variation_label( $variation, $parent_product = null ) {
		if ( function_exists( 'wc_get_formatted_variation' ) ) {
			$fmt = wp_strip_all_tags( (string) wc_get_formatted_variation( $variation, true, true, true ) );
			if ( '' !== trim( $fmt ) ) {
				return trim( $fmt );
			}
		}
		if ( method_exists( $variation, 'get_variation_attributes' ) ) {
			$attrs = (array) $variation->get_variation_attributes();
			$parts = array();
			foreach ( $attrs as $attr_key => $attr_val ) {
				$tax = str_replace( 'attribute_', '', (string) $attr_key );
				$lbl = function_exists( 'wc_attribute_label' ) ? wc_attribute_label( $tax, $parent_product ) : $tax;
				$lbl = preg_replace( '/^pa_/', '', rawurldecode( (string) $lbl ) );
				$val = rawurldecode( (string) $attr_val );
				if ( '' !== $val && function_exists( 'taxonomy_exists' ) && taxonomy_exists( $tax ) && function_exists( 'get_term_by' ) ) {
					$term = get_term_by( 'slug', $attr_val, $tax );
					if ( $term && ! is_wp_error( $term ) && ! empty( $term->name ) ) {
						$val = $term->name;
					}
				}
				if ( '' === $val ) {
					$val = __( 'هر نوع', 'rasadkhaneh' );
				}
				$parts[] = trim( $lbl ) . ': ' . trim( $val );
			}
			if ( ! empty( $parts ) ) {
				return implode( ' · ', $parts );
			}
		}
		return method_exists( $variation, 'get_name' ) ? (string) $variation->get_name() : '';
	}

	private function get_low_stock_product_ids( $low_threshold ) {
		global $wpdb;
		$lookup = $wpdb->prefix . 'wc_product_meta_lookup';
		$sql = "SELECT p.ID
			FROM {$wpdb->posts} p
			LEFT JOIN $lookup l ON l.product_id = p.ID
			LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_manage_stock'
			WHERE p.post_type = 'product' AND p.post_status NOT IN ('trash', 'auto-draft')
			AND ((pm.meta_value = 'yes' AND l.stock_quantity BETWEEN 1 AND %d) OR EXISTS (
				SELECT 1 FROM {$wpdb->posts} v
				JOIN $lookup vl ON vl.product_id = v.ID
				JOIN {$wpdb->postmeta} vm ON vm.post_id = v.ID AND vm.meta_key = '_manage_stock' AND vm.meta_value = 'yes'
				WHERE v.post_parent = p.ID AND v.post_type = 'product_variation' AND v.post_status NOT IN ('trash', 'auto-draft')
				AND vl.stock_quantity BETWEEN 1 AND %d
			)) GROUP BY p.ID";
		return array_map( 'absint', (array) $wpdb->get_col( $wpdb->prepare( $sql, $low_threshold, $low_threshold ) ) );
	}

	private function get_products_overview( $low_threshold ) {
		global $wpdb;
		$lookup = $wpdb->prefix . 'wc_product_meta_lookup';
		$manage = "(SELECT post_id, MAX(meta_value) AS manage_stock FROM {$wpdb->postmeta} WHERE meta_key = '_manage_stock' GROUP BY post_id)";
		$sql    = "SELECT COUNT(DISTINCT p.ID) AS total_products,
			COUNT(DISTINCT CASE WHEN p.post_status = 'publish' THEN p.ID END) AS published_count,
			COUNT(DISTINCT CASE WHEN p.post_status = 'draft' THEN p.ID END) AS draft_count,
			COUNT(DISTINCT CASE WHEN l.stock_status = 'outofstock' THEN p.ID END) AS outofstock_count,
			COUNT(DISTINCT CASE WHEN (pm.manage_stock = 'yes' AND l.stock_quantity BETWEEN 1 AND %d) OR EXISTS (
				SELECT 1 FROM {$wpdb->posts} v
				JOIN $lookup vl ON vl.product_id = v.ID
				JOIN {$wpdb->postmeta} vm ON vm.post_id = v.ID AND vm.meta_key = '_manage_stock' AND vm.meta_value = 'yes'
				WHERE v.post_parent = p.ID AND v.post_type = 'product_variation' AND vl.stock_quantity BETWEEN 1 AND %d
			) THEN p.ID END) AS lowstock_count,
			COUNT(DISTINCT CASE WHEN l.onsale = 1 THEN p.ID END) AS onsale_count,
			COUNT(DISTINCT CASE WHEN t.slug = 'variable' THEN p.ID END) AS variable_count
			FROM {$wpdb->posts} p
			LEFT JOIN $lookup l ON l.product_id = p.ID
			LEFT JOIN $manage pm ON pm.post_id = p.ID
			LEFT JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
			LEFT JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'product_type'
			LEFT JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
			WHERE p.post_type = 'product' AND p.post_status NOT IN ('trash', 'auto-draft')";
		$row = $wpdb->get_row( $wpdb->prepare( $sql, $low_threshold, $low_threshold ), ARRAY_A );
		$inventory = $wpdb->get_var(
			"SELECT COALESCE(SUM(GREATEST(COALESCE(l.stock_quantity, 0), 0) * GREATEST(COALESCE(l.min_price, 0), 0)), 0)
			 FROM {$wpdb->posts} p
			 JOIN $lookup l ON l.product_id = p.ID
			 JOIN $manage pm ON pm.post_id = p.ID AND pm.manage_stock = 'yes'
			 WHERE p.post_type IN ('product', 'product_variation') AND p.post_status NOT IN ('trash', 'auto-draft')"
		);
		$row = is_array( $row ) ? $row : array();
		return array(
			'summary'       => array(
				'totalProducts'   => (int) ( $row['total_products'] ?? 0 ),
				'publishedCount'  => (int) ( $row['published_count'] ?? 0 ),
				'draftCount'      => (int) ( $row['draft_count'] ?? 0 ),
				'outOfStockCount' => (int) ( $row['outofstock_count'] ?? 0 ),
				'lowStockCount'   => (int) ( $row['lowstock_count'] ?? 0 ),
				'onSaleCount'     => (int) ( $row['onsale_count'] ?? 0 ),
				'inventoryValue'  => round( (float) $inventory, wc_get_price_decimals() ),
			),
			'segmentCounts' => array(
				'all'        => (int) ( $row['total_products'] ?? 0 ),
				'outofstock' => (int) ( $row['outofstock_count'] ?? 0 ),
				'low_stock'  => (int) ( $row['lowstock_count'] ?? 0 ),
				'on_sale'    => (int) ( $row['onsale_count'] ?? 0 ),
				'variable'   => (int) ( $row['variable_count'] ?? 0 ),
				'draft'      => (int) ( $row['draft_count'] ?? 0 ),
			),
		);
	}

	public function rasadkhaneh_get_products() {
		$this->verify( array( 'rh_manage_products', 'rh_view_orders' ) );
		$raw = wp_unslash( $_POST );
		$str = static function ( $key, $default = '' ) use ( $raw ) {
			return isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? trim( sanitize_text_field( (string) $raw[ $key ] ) ) : $default;
		};
		$search         = $this->normalize_digits( $str( 'search' ) );
		$segment        = $str( 'segment', 'all' );
		$sort_by        = $str( 'sort_by', 'date:desc' );
		$category       = sanitize_title( $str( 'category' ) );
		$page           = max( 1, absint( $str( 'page', '1' ) ) );
		$per_page       = absint( $str( 'per_page', '20' ) );
		$per_page       = in_array( $per_page, array( 8, 12, 20, 50, 100 ), true ) ? $per_page : 20;
		$only_published = in_array( strtolower( $str( 'only_published' ) ), array( '1', 'true', 'yes' ), true );
		$include_vars   = in_array( strtolower( $str( 'include_variations' ) ), array( '1', 'true', 'yes' ), true );
		$force          = '1' === $str( 'force' );
		$low_threshold  = isset( $raw['low_threshold'] ) && is_scalar( $raw['low_threshold'] ) ? absint( $str( 'low_threshold' ) ) : 5;
		$low_threshold  = min( 100000, max( 1, $low_threshold ) );
		$segment = in_array( $segment, array( 'all', 'outofstock', 'low_stock', 'on_sale', 'variable', 'draft' ), true ) ? $segment : 'all';
		$sort_by = in_array( $sort_by, array( 'date:desc', 'sales:desc', 'stock:asc', 'price:desc', 'price:asc' ), true ) ? $sort_by : 'date:desc';
		$cache_key = 'rasadkhaneh_prod_v' . (int) get_option( 'rasadkhaneh_products_cache_ver', 1 ) . '_' . md5( wp_json_encode( array( $search, $segment, $category, $sort_by, $page, $per_page, $only_published, $include_vars, $low_threshold ) ) );
		$cached = $force ? false : get_transient( $cache_key );
		if ( is_array( $cached ) && isset( $cached['rows'] ) ) {
			wp_send_json_success( $cached );
		}

		$statuses = $only_published ? array( 'publish' ) : array( 'publish', 'draft', 'private', 'pending' );
		$args = array(
			'limit' => $per_page, 'page' => $page, 'paginate' => true,
			'type' => array( 'simple', 'variable', 'grouped', 'external' ),
			'status' => $statuses, 'orderby' => 'date', 'order' => 'DESC',
		);
		if ( '' !== $search ) {
			$args['s'] = $search;
		}
		if ( '' !== $category ) {
			$args['category'] = array( $category );
		}
		if ( 'draft' === $segment ) {
			$args['status'] = $only_published ? array( 'publish' ) : array( 'draft' );
		} elseif ( 'outofstock' === $segment ) {
			$args['stock_status'] = 'outofstock';
		} elseif ( 'low_stock' === $segment ) {
			$args['include'] = $this->get_low_stock_product_ids( $low_threshold );
			if ( ! $args['include'] ) {
				$args['include'] = array( 0 );
			}
		} elseif ( 'on_sale' === $segment ) {
			$args['on_sale'] = true;
		} elseif ( 'variable' === $segment ) {
			$args['type'] = array( 'variable' );
		}
		if ( 'sales:desc' === $sort_by ) {
			$args['orderby'] = 'popularity';
		} elseif ( 'stock:asc' === $sort_by ) {
			$args['orderby'] = 'meta_value_num';
			$args['meta_key'] = '_stock';
		} elseif ( 0 === strpos( $sort_by, 'price:' ) ) {
			$args['orderby'] = 'price';
			$args['order'] = 'asc' === substr( $sort_by, 6 ) ? 'ASC' : 'DESC';
		}
		$result = wc_get_products( $args );
		$total = is_object( $result ) && isset( $result->total ) ? (int) $result->total : 0;
		$products = is_object( $result ) && isset( $result->products ) ? $result->products : array();
		if ( '' !== $search && 1 === $page && 'all' === $segment && '' === $category && function_exists( 'wc_get_product_id_by_sku' ) ) {
			$sku_id = wc_get_product_id_by_sku( $search );
			if ( $sku_id ) {
				$sku_prod = wc_get_product( $sku_id );
				if ( $sku_prod && $sku_prod->get_parent_id() > 0 ) {
					$sku_prod = wc_get_product( $sku_prod->get_parent_id() );
				}
				if ( $sku_prod && in_array( $sku_prod->get_status(), $statuses, true ) ) {
					$exists = false;
					foreach ( $products as $existing ) {
						if ( (int) $existing->get_id() === (int) $sku_prod->get_id() ) {
							$exists = true;
							break;
						}
					}
					if ( ! $exists ) {
						array_unshift( $products, $sku_prod );
						$total++;
					}
				}
			}
		}

		$rows = array();
		foreach ( $products as $product ) {
			if ( ! is_object( $product ) ) {
				continue;
			}
			$img_id = $product->get_image_id();
			$img = '';
			if ( $img_id ) {
				$src = wp_get_attachment_image_src( $img_id, 'thumbnail' );
				$img = $src ? $src[0] : '';
			}
			$prod_type = method_exists( $product, 'get_type' ) ? (string) $product->get_type() : 'simple';
			$is_variable = 'variable' === $prod_type || ( method_exists( $product, 'is_type' ) && $product->is_type( 'variable' ) );
			$compact_vars = $only_published && ! $include_vars;
			$price = (float) $product->get_price();
			$regular_price = (float) $product->get_regular_price();
			$sale_price = '' !== (string) $product->get_sale_price() ? (float) $product->get_sale_price() : null;
			$min_price = $max_price = $price;
			$stock = $product->managing_stock() ? (int) $product->get_stock_quantity() : null;
			$stock_status = $product->get_stock_status();
			$variations = array();
			$in_stock_vars = 0;
			$child_ids = array();
			if ( $is_variable ) {
				$prod_type = 'variable';
				if ( ! $compact_vars && method_exists( $product, 'get_variation_price' ) ) {
					$min_price = (float) $product->get_variation_price( 'min', false );
					$max_price = (float) $product->get_variation_price( 'max', false );
				}
				$all_child_ids = method_exists( $product, 'get_children' ) ? (array) $product->get_children() : array();
					$variations_count = count( $all_child_ids );
					$child_ids = array_slice( $all_child_ids, 0, 60 );
				$var_stock_sum = 0;
				$any_var_managed = false;
				$computed_min = $computed_max = null;
				if ( $child_ids && function_exists( '_prime_post_caches' ) ) {
					_prime_post_caches( $child_ids );
				}
				foreach ( $child_ids as $vid ) {
					$v_prod = wc_get_product( $vid );
					if ( ! is_object( $v_prod ) ) {
						continue;
					}
					$v_price = (float) $v_prod->get_price();
						$reg_raw = $v_prod->get_regular_price();
						$v_reg = '' !== (string) $reg_raw ? (float) $reg_raw : $v_price;
					if ( $v_price > 0 ) {
						$computed_min = null === $computed_min ? $v_price : min( $computed_min, $v_price );
						$computed_max = null === $computed_max ? $v_price : max( $computed_max, $v_price );
					}
					$v_managed = $v_prod->managing_stock();
					$v_stock = $v_managed ? (int) $v_prod->get_stock_quantity() : null;
					$v_status = $v_prod->get_stock_status();
					if ( $v_managed ) {
						$any_var_managed = true;
						$var_stock_sum += max( 0, (int) $v_stock );
					}
					if ( 'outofstock' !== $v_status ) {
						$in_stock_vars++;
					}
					$variation = array( 'id' => $v_prod->get_id(), 'label' => $this->format_variation_label( $v_prod, $product ), 'price' => $v_price, 'stock' => $v_stock, 'stockStatus' => $v_status );
					if ( ! $compact_vars ) {
						$v_img = $img;
						$v_iid = $v_prod->get_image_id();
						if ( $v_iid ) {
							$v_src = wp_get_attachment_image_src( $v_iid, 'thumbnail' );
							if ( $v_src && ! empty( $v_src[0] ) ) {
								$v_img = $v_src[0];
							}
						}
						$variation['sku'] = $v_prod->get_sku();
						$variation['regularPrice'] = $v_reg;
						$variation['salePrice'] = '' !== (string) $v_prod->get_sale_price() ? (float) $v_prod->get_sale_price() : null;
						$variation['img'] = $v_img;
					}
					$variations[] = $variation;
				}
				$min_price = $min_price <= 0 && null !== $computed_min ? $computed_min : $min_price;
				$max_price = $max_price <= 0 && null !== $computed_max ? $computed_max : $max_price;
				$max_price = max( $max_price, $min_price );
				if ( $min_price > 0 ) {
					$price = $min_price;
				}
				if ( $any_var_managed ) {
					$stock = $var_stock_sum;
				}
				if ( $child_ids ) {
					$stock_status = $in_stock_vars > 0 ? 'instock' : 'outofstock';
				}
			}
			$categories = array();
			$terms = get_the_terms( $product->get_id(), 'product_cat' );
			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					$categories[] = array( 'slug' => $term->slug, 'name' => $term->name );
				}
			}
			$rows[] = array(
				'id' => $product->get_id(), 'type' => $prod_type, 'name' => $product->get_name(), 'sku' => $product->get_sku(),
				'price' => $price, 'minPrice' => $min_price, 'maxPrice' => $max_price, 'regularPrice' => $regular_price, 'salePrice' => $sale_price,
				'stock' => $stock, 'stockStatus' => $stock_status, 'manageStock' => (bool) $product->managing_stock(),
				'isLowStock' => 'outofstock' !== $stock_status && null !== $stock && $stock > 0 && $stock <= $low_threshold,
				'categories' => $categories, 'discountPct' => $regular_price > $price ? (int) round( ( $regular_price - $price ) / $regular_price * 100 ) : 0,
				'status' => $product->get_status(), 'total_sales' => (int) $product->get_total_sales(), 'img' => $img,
				'variationsCount' => $is_variable ? $variations_count : 0, 'inStockVariations' => $in_stock_vars, 'variations' => $variations,
				'editUrl' => get_edit_post_link( $product->get_id(), 'raw' ), 'viewUrl' => get_permalink( $product->get_id() ),
			);
		}
		$overview = $this->get_products_overview( $low_threshold );
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true ) );
		$categories = array();
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$categories[] = array( 'slug' => $term->slug, 'name' => $term->name, 'count' => (int) $term->count );
			}
		}
		$data = array(
			'rows' => $rows, 'total' => $total, 'page' => $page, 'perPage' => $per_page,
			'summary' => $overview['summary'], 'segmentCounts' => $overview['segmentCounts'], 'categories' => $categories,
		);
		set_transient( $cache_key, $data, 3 * MINUTE_IN_SECONDS );
		wp_send_json_success( $data );
	}

	public function rasadkhaneh_quick_update_product() {
		$this->verify( 'rh_manage_products' );
		$raw = wp_unslash( $_POST );
		foreach ( array( 'product_id', 'variation_id', 'name', 'sku', 'regular_price', 'sale_price', 'manage_stock', 'stock_qty', 'stock_status', 'status' ) as $key ) {
			if ( array_key_exists( $key, $raw ) && ! is_scalar( $raw[ $key ] ) ) {
				wp_send_json_error( array( 'message' => __( 'ورودی محصول معتبر نیست.', 'rasadkhaneh' ) ), 400 );
			}
		}
		$product_id = isset( $raw['product_id'] ) ? absint( $raw['product_id'] ) : 0;
		$variation_id = isset( $raw['variation_id'] ) ? absint( $raw['variation_id'] ) : 0;
		$target_id = $variation_id ?: $product_id;
		$product = wc_get_product( $target_id );
		if ( ! $product || ( $variation_id && ( ! $product->is_type( 'variation' ) || (int) $product->get_parent_id() !== $product_id ) ) ) {
			wp_send_json_error( array( 'message' => __( 'محصول معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}
		if ( array_key_exists( 'name', $raw ) ) {
			$product->set_name( sanitize_text_field( (string) $raw['name'] ) );
		}
		if ( array_key_exists( 'sku', $raw ) ) {
			$product->set_sku( sanitize_text_field( (string) $raw['sku'] ) );
		}
		foreach ( array( 'regular_price' => 'set_regular_price', 'sale_price' => 'set_sale_price' ) as $key => $setter ) {
			if ( array_key_exists( $key, $raw ) ) {
				$value = trim( $this->normalize_digits( sanitize_text_field( (string) $raw[ $key ] ) ) );
				if ( '' === $value && 'sale_price' === $key ) {
					$product->$setter( '' );
				} elseif ( is_numeric( $value ) && (float) $value >= 0 ) {
					$product->$setter( wc_format_decimal( $value ) );
				} else {
					wp_send_json_error( array( 'message' => __( 'قیمت معتبر نیست.', 'rasadkhaneh' ) ), 400 );
				}
			}
		}
		if ( array_key_exists( 'manage_stock', $raw ) ) {
			$manage_stock = strtolower( (string) $raw['manage_stock'] );
			if ( ! in_array( $manage_stock, array( '0', '1', 'false', 'true', 'no', 'yes', 'off', 'on' ), true ) ) {
				wp_send_json_error( array( 'message' => __( 'تنظیم مدیریت موجودی معتبر نیست.', 'rasadkhaneh' ) ), 400 );
			}
			$product->set_manage_stock( in_array( $manage_stock, array( '1', 'true', 'yes', 'on' ), true ) );
		}
		if ( array_key_exists( 'stock_qty', $raw ) ) {
			$value = trim( $this->normalize_digits( sanitize_text_field( (string) $raw['stock_qty'] ) ) );
			if ( ! is_numeric( $value ) || (float) $value < 0 ) {
				wp_send_json_error( array( 'message' => __( 'موجودی معتبر نیست.', 'rasadkhaneh' ) ), 400 );
			}
			$product->set_stock_quantity( wc_stock_amount( $value ) );
		}
		if ( array_key_exists( 'stock_status', $raw ) ) {
			$status = sanitize_key( (string) $raw['stock_status'] );
			if ( ! in_array( $status, array( 'instock', 'outofstock', 'onbackorder' ), true ) ) {
				wp_send_json_error( array( 'message' => __( 'وضعیت موجودی معتبر نیست.', 'rasadkhaneh' ) ), 400 );
			}
			$product->set_stock_status( $status );
		}
		if ( array_key_exists( 'status', $raw ) ) {
			$status = sanitize_key( (string) $raw['status'] );
			if ( ! in_array( $status, array_keys( wc_get_product_statuses() ), true ) ) {
				wp_send_json_error( array( 'message' => __( 'وضعیت محصول معتبر نیست.', 'rasadkhaneh' ) ), 400 );
			}
			$product->set_status( $status );
		}
		try {
			$product->save();
		} catch ( Throwable $error ) {
			wp_send_json_error( array( 'message' => __( 'ذخیره تغییرات محصول انجام نشد.', 'rasadkhaneh' ) ), 400 );
		}
		wc_delete_product_transients( $target_id );
		if ( $product_id && $target_id !== $product_id ) {
			wc_delete_product_transients( $product_id );
		}
		$this->invalidate_products_cache();
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'products',
				'action'       => 'product_updated',
				'severity'     => 'info',
				'object_type'  => 'product',
				'object_id'    => (int) $product->get_id(),
				'object_label' => $product->get_name(),
				'summary'      => sprintf( __( 'محصول «%s» ویرایش شد', 'rasadkhaneh' ), $product->get_name() ),
				'details'      => array(
					'قیمت عادی' => $product->get_regular_price(),
					'قیمت حراج' => $product->get_sale_price() ?: '—',
					'موجودی'    => null !== $product->get_stock_quantity() ? $product->get_stock_quantity() : $product->get_stock_status(),
				),
			) );
		}
		wp_send_json_success( array(
			'id' => $product->get_id(), 'price' => (float) $product->get_price(),
			'regularPrice' => (float) $product->get_regular_price(),
			'salePrice' => '' !== (string) $product->get_sale_price() ? (float) $product->get_sale_price() : null,
			'stock' => $product->get_stock_quantity(), 'manageStock' => (bool) $product->managing_stock(),
			'stockStatus' => $product->get_stock_status(), 'status' => $product->get_status(),
		) );
	}

	public function rasadkhaneh_bulk_products() {
		$this->verify( 'rh_manage_products' );
		$raw = wp_unslash( $_POST );
		$ids = isset( $raw['ids'] ) && is_array( $raw['ids'] ) ? array_values( array_unique( array_filter( array_map( static function ( $id ) { return is_scalar( $id ) ? absint( $id ) : 0; }, $raw['ids'] ) ) ) ) : array();
		$op = isset( $raw['bulk_op'] ) && is_scalar( $raw['bulk_op'] ) ? sanitize_key( $raw['bulk_op'] ) : '';
		$allowed = array(
			'price_set',
			'price_add',
			'price_sub',
			'price_pct_up',
			'price_pct_down',
			'price_pct',
			'price_fixed',
			'sale_pct_off',
			'clear_sale',
			'stock_set',
			'status_publish',
			'status_draft',
			'stock_instock',
			'stock_outofstock',
		);
		if ( ! in_array( $op, $allowed, true ) ) {
			wp_send_json_error( array( 'message' => __( 'عملیات گروهی معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}
		$value = null;
		if ( array_key_exists( 'value', $raw ) ) {
			if ( ! is_scalar( $raw['value'] ) ) {
				wp_send_json_error( array( 'message' => __( 'مقدار عملیات معتبر نیست.', 'rasadkhaneh' ) ), 400 );
			}
			$value_raw = trim( $this->normalize_digits( sanitize_text_field( (string) $raw['value'] ) ) );
			if ( ! is_numeric( $value_raw ) ) {
				wp_send_json_error( array( 'message' => __( 'مقدار عملیات معتبر نیست.', 'rasadkhaneh' ) ), 400 );
			}
			$value = (float) $value_raw;
		}
		$non_neg_ops = array( 'price_set', 'price_add', 'price_sub', 'price_pct_up', 'price_pct_down', 'price_fixed', 'sale_pct_off', 'stock_set' );
		if ( in_array( $op, $non_neg_ops, true ) && ( null === $value || $value < 0 ) ) {
			wp_send_json_error( array( 'message' => __( 'مقدار عملیات معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}
		if ( 'price_pct' === $op && ( null === $value || $value < -100 ) ) {
			wp_send_json_error( array( 'message' => __( 'درصد قیمت معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}
		if ( in_array( $op, array( 'sale_pct_off', 'price_pct_down' ), true ) && $value > 100 ) {
			wp_send_json_error( array( 'message' => __( 'درصد کاهش نمی‌تواند بیشتر از ۱۰۰ باشد.', 'rasadkhaneh' ) ), 400 );
		}
		$updated = 0;
		$price_ops = array( 'price_set', 'price_add', 'price_sub', 'price_pct_up', 'price_pct_down', 'price_pct', 'price_fixed', 'sale_pct_off', 'clear_sale', 'stock_set', 'stock_instock', 'stock_outofstock' );
		$decimals  = wc_get_price_decimals();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			$is_variable = $product->is_type( 'variable' );
			// Stock operations apply to each variation. A variable parent has no stock of its own (WooCommerce
			// derives it from its variations), so the parent is excluded for stock operations.
			$is_stock_op = in_array( $op, array( 'stock_set', 'stock_instock', 'stock_outofstock' ), true );
			$targets     = ( $is_variable && $is_stock_op ) ? array() : array( $product );
			if ( in_array( $op, $price_ops, true ) && $is_variable ) {
				$child_ids = (array) $product->get_children();
				if ( $child_ids && function_exists( '_prime_post_caches' ) ) {
					_prime_post_caches( $child_ids );
				}
				foreach ( $child_ids as $child_id ) {
					$child = wc_get_product( $child_id );
					if ( $child ) {
						$targets[] = $child;
					}
				}
			}
			$product_updated = false;
			foreach ( $targets as $target ) {
				try {
					$reg_raw  = $target->get_regular_price();
					$regular  = '' !== (string) $reg_raw ? (float) $reg_raw : (float) $target->get_price();
					$sale_raw = (string) $target->get_sale_price();
					$sale     = '' !== $sale_raw ? (float) $sale_raw : 0.0;
					if ( 'price_set' === $op || 'price_fixed' === $op ) {
						$target->set_regular_price( wc_format_decimal( $value ) );
						if ( '' !== $sale_raw && $sale >= $value ) {
							$target->set_sale_price( '' );
						}
					} elseif ( 'price_add' === $op ) {
						$target->set_regular_price( wc_format_decimal( round( $regular + $value, $decimals ) ) );
						if ( '' !== $sale_raw ) {
							$target->set_sale_price( wc_format_decimal( round( $sale + $value, $decimals ) ) );
						}
					} elseif ( 'price_sub' === $op ) {
						$new_reg = max( 0, round( $regular - $value, $decimals ) );
						$target->set_regular_price( wc_format_decimal( $new_reg ) );
						if ( '' !== $sale_raw ) {
							$new_sale = max( 0, round( $sale - $value, $decimals ) );
							$target->set_sale_price( $new_sale >= $new_reg ? '' : wc_format_decimal( $new_sale ) );
						}
					} elseif ( 'price_pct_up' === $op || 'price_pct_down' === $op || 'price_pct' === $op ) {
						$pct    = 'price_pct_down' === $op ? -$value : $value;
						$factor = max( 0, 1 + $pct / 100 );
						$new_reg = round( $regular * $factor, $decimals );
						$target->set_regular_price( wc_format_decimal( $new_reg ) );
						if ( '' !== $sale_raw ) {
							$new_sale = round( $sale * $factor, $decimals );
							$target->set_sale_price( $new_sale >= $new_reg ? '' : wc_format_decimal( $new_sale ) );
						}
					} elseif ( 'sale_pct_off' === $op ) {
						$target->set_sale_price( wc_format_decimal( round( $regular * ( 1 - $value / 100 ), $decimals ) ) );
					} elseif ( 'clear_sale' === $op ) {
						$target->set_sale_price( '' );
					} elseif ( 'stock_set' === $op ) {
						$target->set_manage_stock( true );
						$target->set_stock_quantity( wc_stock_amount( $value ) );
					} elseif ( 'stock_instock' === $op ) {
						$target->set_stock_status( 'instock' );
					} elseif ( 'stock_outofstock' === $op ) {
						$target->set_stock_status( 'outofstock' );
					} elseif ( 'status_publish' === $op ) {
						$target->set_status( 'publish' );
					} elseif ( 'status_draft' === $op ) {
						$target->set_status( 'draft' );
					}
					$target->save();
					wc_delete_product_transients( $target->get_id() );
					$product_updated = true;
				} catch ( Throwable $error ) {
					continue;
				}
			}
			if ( $product_updated ) {
				if ( $is_variable ) {
					WC_Product_Variable::sync( $id );
				}
				wc_delete_product_transients( $id );
				$updated++;
			}
		}
		if ( $updated ) {
			$this->invalidate_products_cache();
			if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
				Rasadkhaneh_Activity_Log::record( array(
					'category'     => 'products',
					'action'       => 'products_bulk_updated',
					'severity'     => 'warning',
					'object_type'  => 'product',
					'object_label' => sprintf( __( '%d محصول', 'rasadkhaneh' ), $updated ),
					'summary'      => sprintf( __( 'ویرایش گروهی روی %d محصول اعمال شد', 'rasadkhaneh' ), $updated ),
					'details'      => array( 'تعداد ویرایش‌شده' => $updated, 'عملیات' => sanitize_key( wp_unslash( $_POST['op'] ?? '' ) ) ),
				) );
			}
		}
		wp_send_json_success( array( 'updated' => $updated ) );
	}

	public function rasadkhaneh_bulk_variations() {
		$this->verify( 'rh_manage_products' );
		$raw = wp_unslash( $_POST );
		$product_id = isset( $raw['product_id'] ) && is_scalar( $raw['product_id'] ) ? absint( $raw['product_id'] ) : 0;
		$product = $product_id ? wc_get_product( $product_id ) : false;
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			wp_send_json_error( array( 'message' => __( 'محصول متغیر معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}
		$ids = isset( $raw['variation_ids'] ) && is_array( $raw['variation_ids'] ) ? array_values( array_unique( array_filter( array_map( static function ( $id ) { return is_scalar( $id ) ? absint( $id ) : 0; }, $raw['variation_ids'] ) ) ) ) : array();
		$op = isset( $raw['op'] ) && is_scalar( $raw['op'] ) ? sanitize_key( $raw['op'] ) : '';
		$allowed = array( 'price_set', 'price_add', 'price_sub', 'price_pct_up', 'price_pct_down', 'price_pct', 'stock_set', 'stock_delta' );
		if ( ! $ids || ! in_array( $op, $allowed, true ) || ! isset( $raw['value'] ) || ! is_scalar( $raw['value'] ) ) {
			wp_send_json_error( array( 'message' => __( 'ورودی عملیات گروهی معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}
		$value_raw = trim( $this->normalize_digits( sanitize_text_field( (string) $raw['value'] ) ) );
		if ( ! is_numeric( $value_raw ) ) {
			wp_send_json_error( array( 'message' => __( 'مقدار عملیات معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}
		$value = (float) $value_raw;
		if ( ( in_array( $op, array( 'price_set', 'price_add', 'price_sub', 'price_pct_up', 'price_pct_down', 'stock_set' ), true ) && $value < 0 )
			|| ( 'price_pct' === $op && $value < -100 )
			|| ( 'price_pct_down' === $op && $value > 100 ) ) {
			wp_send_json_error( array( 'message' => __( 'مقدار عملیات معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}
		$children = array_fill_keys( array_map( 'intval', (array) $product->get_children() ), true );
		$ids = array_values( array_filter( $ids, static function ( $id ) use ( $children ) { return isset( $children[ $id ] ); } ) );
		if ( ! $ids ) {
			wp_send_json_error( array( 'message' => __( 'متغیر معتبری برای به‌روزرسانی انتخاب نشده است.', 'rasadkhaneh' ) ), 400 );
		}
		if ( function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $ids );
		}
		$decimals = wc_get_price_decimals();
		$updated  = 0;
		foreach ( $ids as $id ) {
			$variation = wc_get_product( $id );
			if ( ! $variation || ! $variation->is_type( 'variation' ) || (int) $variation->get_parent_id() !== $product_id ) {
				continue;
			}
			try {
				$regular_raw = $variation->get_regular_price();
				$regular     = '' !== (string) $regular_raw ? (float) $regular_raw : (float) $variation->get_price();
				if ( 'price_set' === $op ) {
					$variation->set_regular_price( wc_format_decimal( $value ) );
				} elseif ( 'price_add' === $op ) {
					$variation->set_regular_price( wc_format_decimal( round( $regular + $value, $decimals ) ) );
				} elseif ( 'price_sub' === $op ) {
					$variation->set_regular_price( wc_format_decimal( max( 0, round( $regular - $value, $decimals ) ) ) );
				} elseif ( 'price_pct_up' === $op || 'price_pct_down' === $op || 'price_pct' === $op ) {
					$pct = 'price_pct_down' === $op ? -$value : $value;
					$variation->set_regular_price( wc_format_decimal( max( 0, round( $regular * ( 1 + $pct / 100 ), $decimals ) ) ) );
				} else {
					$quantity = 'stock_set' === $op ? $value : max( 0, (float) $variation->get_stock_quantity() + $value );
					$variation->set_manage_stock( true );
					$variation->set_stock_quantity( wc_stock_amount( $quantity ) );
				}
				$variation->save();
				wc_delete_product_transients( $id );
				$updated++;
			} catch ( Throwable $error ) {
				continue;
			}
		}
		if ( $updated ) {
			WC_Product_Variable::sync( $product_id );
			wc_delete_product_transients( $product_id );
			$this->invalidate_products_cache();
		}
		$product = wc_get_product( $product_id );
		if ( $updated && class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$pname = $product ? $product->get_name() : ( '#' . $product_id );
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'products',
				'action'       => 'variations_bulk_updated',
				'severity'     => 'warning',
				'object_type'  => 'product',
				'object_id'    => (int) $product_id,
				'object_label' => $pname,
				'summary'      => sprintf( __( '%1$d متغیر از محصول «%2$s» به‌صورت گروهی ویرایش شد', 'rasadkhaneh' ), $updated, $pname ),
				'details'      => array( 'تعداد متغیر' => $updated ),
			) );
		}
		wp_send_json_success( array( 'updated' => $updated, 'variations' => $this->get_product_variations( $product ) ) );
	}

	private function get_product_variations( $product ) {
		$variations = array();
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return $variations;
		}
		$child_ids = (array) $product->get_children();
		if ( $child_ids && function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $child_ids );
		}
		$parent_img = '';
		$parent_image_id = $product->get_image_id();
		if ( $parent_image_id ) {
			$parent_src = wp_get_attachment_image_src( $parent_image_id, 'thumbnail' );
			$parent_img = $parent_src ? $parent_src[0] : '';
		}
		foreach ( $child_ids as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
				continue;
			}
			$price = (float) $variation->get_price();
			$regular_raw = $variation->get_regular_price();
			$image = $parent_img;
			$image_id = $variation->get_image_id();
			if ( $image_id ) {
				$image_src = wp_get_attachment_image_src( $image_id, 'thumbnail' );
				$image = $image_src ? $image_src[0] : $parent_img;
			}
			$variations[] = array(
				'id' => $variation->get_id(),
				'label' => $this->format_variation_label( $variation, $product ),
				'price' => $price,
				'regularPrice' => '' !== (string) $regular_raw ? (float) $regular_raw : $price,
				'salePrice' => '' !== (string) $variation->get_sale_price() ? (float) $variation->get_sale_price() : null,
				'stock' => $variation->managing_stock() ? (int) $variation->get_stock_quantity() : null,
				'stockStatus' => $variation->get_stock_status(),
				'sku' => $variation->get_sku(),
				'img' => $image,
			);
		}
		return $variations;
	}

	public function rasadkhaneh_get_product_detail() {
		$this->verify( 'rh_manage_products' );
		global $wpdb;
		$product_id = isset( $_POST['product_id'] ) && is_scalar( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$product = $product_id ? wc_get_product( $product_id ) : false;
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'محصول معتبر نیست.', 'rasadkhaneh' ) ), 404 );
		}
		$variations = $this->get_product_variations( $product );
		$start_ts = time() - 30 * DAY_IN_SECONDS;
		$since = gmdate( 'Y-m-d H:i:s', $start_ts );
		if ( $this->is_hpos_enabled() ) {
			$from = "FROM {$wpdb->prefix}wc_order_product_lookup i JOIN {$wpdb->prefix}wc_orders o ON o.id = i.order_id";
			$date_expr = 'o.date_created_gmt';
			$qty_expr = 'i.product_qty';
			$revenue_expr = 'i.product_net_revenue';
			$order_expr = 'o.id';
			$where = $wpdb->prepare( "$date_expr >= %s AND o.status NOT IN ('wc-cancelled', 'wc-failed', 'wc-refunded') AND (i.product_id = %d OR i.variation_id = %d)", $since, $product_id, $product_id );
		} else {
			$items = "(SELECT order_item_id,
				MAX(CASE WHEN meta_key = '_product_id' THEN meta_value END) AS product_id,
				MAX(CASE WHEN meta_key = '_variation_id' THEN meta_value END) AS variation_id,
				MAX(CASE WHEN meta_key = '_qty' THEN meta_value END) AS qty,
				MAX(CASE WHEN meta_key = '_line_total' THEN meta_value END) AS line_total
				FROM {$wpdb->prefix}woocommerce_order_itemmeta
				WHERE meta_key IN ('_product_id', '_variation_id', '_qty', '_line_total') GROUP BY order_item_id) x";
			$from = "FROM {$wpdb->prefix}woocommerce_order_items i JOIN $items ON x.order_item_id = i.order_item_id JOIN {$wpdb->posts} o ON o.ID = i.order_id";
			$date_expr = 'o.post_date_gmt';
			$qty_expr = 'CAST(COALESCE(x.qty, 0) AS DECIMAL(26,8))';
			$revenue_expr = 'CAST(COALESCE(x.line_total, 0) AS DECIMAL(26,8))';
			$order_expr = 'o.ID';
			$where = $wpdb->prepare( "i.order_item_type = 'line_item' AND o.post_type = 'shop_order' AND o.post_status NOT IN ('wc-cancelled', 'wc-failed', 'wc-refunded', 'trash') AND $date_expr >= %s AND (CAST(x.product_id AS UNSIGNED) = %d OR CAST(x.variation_id AS UNSIGNED) = %d)", $since, $product_id, $product_id );
		}
		$totals = $wpdb->get_row( "SELECT COALESCE(SUM($qty_expr), 0) AS units, COALESCE(SUM($revenue_expr), 0) AS revenue $from WHERE $where", ARRAY_A );
		$daily = $wpdb->get_results( "SELECT DATE($date_expr) AS day, SUM($qty_expr) AS units, SUM($revenue_expr) AS revenue $from WHERE $where GROUP BY DATE($date_expr) ORDER BY day ASC", ARRAY_A );
		$bucket_span = 30 * DAY_IN_SECONDS / 7;
		$series = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$bucket_ts = (int) ( $start_ts + $i * $bucket_span );
			$series[] = array( 'label' => wp_date( 'M j', $bucket_ts ), 'units' => 0, 'revenue' => 0.0 );
		}
		foreach ( (array) $daily as $point ) {
			$ts = strtotime( $point['day'] . ' UTC' );
			$index = min( 6, max( 0, (int) floor( ( $ts - $start_ts ) / $bucket_span ) ) );
			$series[ $index ]['units'] += (int) $point['units'];
			$series[ $index ]['revenue'] += (float) $point['revenue'];
		}
		foreach ( $series as &$point ) {
			$point['revenue'] = round( $point['revenue'], 2 );
		}
		unset( $point );
		$recent_rows = $wpdb->get_results( "SELECT $order_expr AS order_id, MAX($date_expr) AS created, SUM($qty_expr) AS qty $from WHERE $where GROUP BY $order_expr ORDER BY created DESC LIMIT 6", ARRAY_A );
		$recent = array();
		foreach ( (array) $recent_rows as $row ) {
			$order = wc_get_order( (int) $row['order_id'] );
			if ( ! $this->is_real_order( $order ) ) {
				continue;
			}
			$status = $this->normalize_status( $order->get_status() );
			$name = trim( $order->get_formatted_billing_full_name() );
			$recent[] = array(
				'id' => $order->get_id(), 'number' => $order->get_order_number(),
				'customerName' => '' !== $name ? $name : __( 'مهمان', 'rasadkhaneh' ),
				'date' => $this->format_date_parts( $order )['date'], 'qty' => (int) $row['qty'],
				'total' => (float) $order->get_total(), 'status' => $status, 'statusLabel' => $this->status_label( $status ),
			);
		}
		wp_send_json_success( array(
			'revenue30d' => round( (float) ( $totals['revenue'] ?? 0 ), 2 ),
			'units30d' => (int) ( $totals['units'] ?? 0 ), 'series' => $series, 'recentOrders' => $recent,
				'variations' => $variations, 'variationsCount' => count( $variations ),
		) );
	}

	public function rasadkhaneh_duplicate_product() {
		$this->verify( 'rh_manage_products' );
		$product_id = isset( $_POST['product_id'] ) && is_scalar( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$product = $product_id ? wc_get_product( $product_id ) : false;
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'محصول معتبر نیست.', 'rasadkhaneh' ) ), 404 );
		}
		if ( ! class_exists( 'WC_Admin_Duplicate_Product' ) && defined( 'WC_ABSPATH' ) ) {
			$duplicate_class = WC_ABSPATH . 'includes/admin/class-wc-admin-duplicate-product.php';
			if ( file_exists( $duplicate_class ) ) {
				include_once $duplicate_class;
			}
		}
		try {
			if ( class_exists( 'WC_Admin_Duplicate_Product' ) ) {
				$duplicator = new WC_Admin_Duplicate_Product();
				$duplicate = $duplicator->product_duplicate( $product );
			} else {
				$duplicate = clone $product;
				$duplicate->set_id( 0 );
				$duplicate->set_sku( '' );
				$duplicate->set_name( $product->get_name() . ' (copy)' );
				$duplicate->set_status( 'draft' );
				$duplicate->save();
			}
			if ( ! $duplicate || ! is_a( $duplicate, 'WC_Product' ) ) {
				throw new RuntimeException( 'Product duplication failed.' );
			}
			$duplicate->set_status( 'draft' );
			$duplicate->save();
		} catch ( Throwable $error ) {
			wp_send_json_error( array( 'message' => __( 'کپی محصول انجام نشد.', 'rasadkhaneh' ) ), 500 );
		}
		wc_delete_product_transients( $product_id );
		$this->invalidate_products_cache();
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'products',
				'action'       => 'product_duplicated',
				'severity'     => 'info',
				'object_type'  => 'product',
				'object_id'    => (int) $duplicate->get_id(),
				'object_label' => $duplicate->get_name(),
				'summary'      => sprintf( __( 'محصول «%s» تکثیر شد', 'rasadkhaneh' ), $duplicate->get_name() ),
				'details'      => array( 'محصول مبدا' => (int) $product_id, 'محصول جدید' => (int) $duplicate->get_id() ),
			) );
		}
		wp_send_json_success( array( 'id' => $duplicate->get_id(), 'editUrl' => get_edit_post_link( $duplicate->get_id(), 'raw' ) ) );
	}

	public function rasadkhaneh_export_products_csv() {
		$this->verify( 'rh_manage_products' );
		$raw = wp_unslash( $_POST );
		$search = isset( $raw['search'] ) && is_scalar( $raw['search'] ) ? trim( $this->normalize_digits( sanitize_text_field( (string) $raw['search'] ) ) ) : '';
		$category = isset( $raw['category'] ) && is_scalar( $raw['category'] ) ? sanitize_title( $raw['category'] ) : '';
		$segment = isset( $raw['segment'] ) && is_scalar( $raw['segment'] ) ? sanitize_key( $raw['segment'] ) : 'all';
		$segment = in_array( $segment, array( 'all', 'outofstock', 'low_stock', 'on_sale', 'variable', 'draft' ), true ) ? $segment : 'all';
		$args = array( 'limit' => 500, 'page' => 1, 'paginate' => true, 'type' => array( 'simple', 'variable', 'grouped', 'external' ), 'status' => array( 'publish', 'draft', 'private', 'pending' ), 'orderby' => 'date', 'order' => 'DESC' );
		if ( '' !== $search ) {
			$args['s'] = $search;
		}
		if ( '' !== $category ) {
			$args['category'] = array( $category );
		}
		if ( 'draft' === $segment ) {
			$args['status'] = array( 'draft' );
		} elseif ( 'outofstock' === $segment ) {
			$args['stock_status'] = 'outofstock';
		} elseif ( 'low_stock' === $segment ) {
			$threshold = isset( $raw['low_threshold'] ) && is_scalar( $raw['low_threshold'] ) ? max( 1, absint( $raw['low_threshold'] ) ) : 5;
			$args['include'] = $this->get_low_stock_product_ids( $threshold );
			if ( ! $args['include'] ) {
				$args['include'] = array( 0 );
			}
		} elseif ( 'on_sale' === $segment ) {
			$args['on_sale'] = true;
		} elseif ( 'variable' === $segment ) {
			$args['type'] = array( 'variable' );
		}
		$stream = fopen( 'php://temp', 'w+' );
		$headers = array( 'ID', 'Name', 'Type', 'SKU', 'Categories', 'RegularPrice', 'SalePrice', 'Stock', 'StockStatus', 'PublishStatus', 'TotalSales' );
		fputcsv( $stream, array_map( array( $this, 'escape_csv_cell' ), $headers ) );
		$page_count = 1;
		do {
			$args['page'] = $page_count;
			$result = wc_get_products( $args );
			$products = is_object( $result ) && isset( $result->products ) ? $result->products : array();
			foreach ( (array) $products as $product ) {
				$terms = get_the_terms( $product->get_id(), 'product_cat' );
				$category_names = array();
				if ( is_array( $terms ) ) {
					foreach ( $terms as $term ) {
						$category_names[] = $term->name;
					}
				}
				$row = array(
					$product->get_id(), $product->get_name(), $product->get_type(), $product->get_sku(), implode( ' | ', $category_names ),
					$product->get_regular_price(), $product->get_sale_price(), $product->get_stock_quantity(),
					$product->get_stock_status(), $product->get_status(), $product->get_total_sales(),
				);
				fputcsv( $stream, array_map( array( $this, 'escape_csv_cell' ), $row ) );
			}
			$page_count++;
		} while ( is_object( $result ) && $page_count <= (int) ceil( (int) $result->total / 500 ) );
		rewind( $stream );
		$csv = "\xEF\xBB\xBF" . stream_get_contents( $stream );
		fclose( $stream );
		wp_send_json_success( array( 'csv' => base64_encode( $csv ), 'filename' => 'products-' . gmdate( 'Y-m-d' ) . '.csv' ) );
	}

	public function rasadkhaneh_get_settings() {
		$this->verify( 'rh_manage_settings' );
		$opts = Rasadkhaneh_Admin::instance()->get_saved_settings();
		wp_send_json_success(
			array(
				'settings'        => Rasadkhaneh_Admin::settings_for_browser( $opts ),
				'trackingPageUrl' => class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_tracking_page_url() : '',
			)
		);
	}

	public function rasadkhaneh_save_settings() {
		$this->verify( 'rh_manage_settings' );
		$current = Rasadkhaneh_Admin::instance()->get_saved_settings();

		$per_page = isset( $_POST['per_page'] ) ? (int) $_POST['per_page'] : (int) $current['per_page'];
		if ( ! in_array( $per_page, array( 8, 12, 20, 50 ), true ) ) {
			$per_page = 8;
		}
		$click_mode_raw   = isset( $_POST['order_click_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['order_click_mode'] ) ) : $current['order_click_mode'];
		$order_click_mode = in_array( $click_mode_raw, array( 'drawer', 'page' ), true ) ? $click_mode_raw : 'drawer';
		$auto_refresh     = isset( $_POST['auto_refresh'] ) ? ( ! empty( $_POST['auto_refresh'] ) && '0' !== (string) $_POST['auto_refresh'] ? 1 : 0 ) : (int) $current['auto_refresh'];
		$sound_alert      = isset( $_POST['sound_alert'] ) ? ( ! empty( $_POST['sound_alert'] ) && '0' !== (string) $_POST['sound_alert'] ? 1 : 0 ) : (int) $current['sound_alert'];
		$compact          = isset( $_POST['compact'] ) ? ( ! empty( $_POST['compact'] ) && '0' !== (string) $_POST['compact'] ? 1 : 0 ) : (int) $current['compact'];
		$replace_wc_menu  = isset( $_POST['replace_wc_menu'] ) ? ( ! empty( $_POST['replace_wc_menu'] ) && '0' !== (string) $_POST['replace_wc_menu'] ? 1 : 0 ) : (int) $current['replace_wc_menu'];
		$sender_phone     = isset( $_POST['sender_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['sender_phone'] ) ) : $current['sender_phone'];
		$sender_address   = isset( $_POST['sender_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sender_address'] ) ) : $current['sender_address'];

		$tracking_page_id       = isset( $_POST['tracking_page_id'] ) ? absint( $_POST['tracking_page_id'] ) : (int) $current['tracking_page_id'];
		$tracking_in_myaccount  = isset( $_POST['tracking_in_myaccount'] ) ? ( ! empty( $_POST['tracking_in_myaccount'] ) && '0' !== (string) $_POST['tracking_in_myaccount'] ? 1 : 0 ) : (int) $current['tracking_in_myaccount'];
		$tracking_allow_invoice = isset( $_POST['tracking_allow_invoice'] ) ? ( ! empty( $_POST['tracking_allow_invoice'] ) && '0' !== (string) $_POST['tracking_allow_invoice'] ? 1 : 0 ) : (int) $current['tracking_allow_invoice'];
		$tracking_show_items    = isset( $_POST['tracking_show_items'] ) ? ( ! empty( $_POST['tracking_show_items'] ) && '0' !== (string) $_POST['tracking_show_items'] ? 1 : 0 ) : (int) $current['tracking_show_items'];
		$tracking_show_notes    = isset( $_POST['tracking_show_notes'] ) ? ( ! empty( $_POST['tracking_show_notes'] ) && '0' !== (string) $_POST['tracking_show_notes'] ? 1 : 0 ) : (int) $current['tracking_show_notes'];

		if ( isset( $_POST['tracking_accent'] ) ) {
			$raw_hex         = trim( sanitize_text_field( wp_unslash( $_POST['tracking_accent'] ) ) );
			$tracking_accent = preg_match( '/^#[0-9a-fA-F]{6}$/', $raw_hex ) ? strtolower( $raw_hex ) : '';
		} else {
			$tracking_accent = $current['tracking_accent'];
		}

		$raw_radius        = isset( $_POST['tracking_radius'] ) ? sanitize_text_field( wp_unslash( $_POST['tracking_radius'] ) ) : (string) $current['tracking_radius'];
		$tracking_radius   = in_array( $raw_radius, array( '6', '12', '16', '22' ), true ) ? $raw_radius : '16';
		$tracking_title    = isset( $_POST['tracking_title'] ) ? sanitize_text_field( wp_unslash( $_POST['tracking_title'] ) ) : $current['tracking_title'];
		$tracking_subtitle = isset( $_POST['tracking_subtitle'] ) ? sanitize_textarea_field( wp_unslash( $_POST['tracking_subtitle'] ) ) : $current['tracking_subtitle'];
		$tracking_btn_text = isset( $_POST['tracking_btn_text'] ) ? sanitize_text_field( wp_unslash( $_POST['tracking_btn_text'] ) ) : $current['tracking_btn_text'];

		if ( isset( $_POST['quick_notes'] ) ) {
			$raw_qn      = wp_unslash( $_POST['quick_notes'] );
			$qn_lines    = is_array( $raw_qn ) ? $raw_qn : preg_split( '/\r\n|\r|\n/', (string) $raw_qn );
			$quick_notes = array();
			if ( is_array( $qn_lines ) ) {
				foreach ( $qn_lines as $ql ) {
					$clean_q = trim( sanitize_text_field( (string) $ql ) );
					if ( '' !== $clean_q && count( $quick_notes ) < 25 ) {
						$quick_notes[] = $clean_q;
					}
				}
			}
		} else {
			$quick_notes = $current['quick_notes'];
		}

		// Telegram, Bale, Eitaa & Rubika Hub Settings
		$tg_enabled        = isset( $_POST['tg_enabled'] ) ? ( ! empty( $_POST['tg_enabled'] ) && '0' !== (string) $_POST['tg_enabled'] ? 1 : 0 ) : (int) $current['tg_enabled'];
		$tg_group_token    = isset( $_POST['tg_group_token'] ) ? sanitize_text_field( wp_unslash( $_POST['tg_group_token'] ) ) : $current['tg_group_token'];
		$tg_hub_url_raw    = isset( $_POST['tg_hub_url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['tg_hub_url'] ) ) ) : $current['tg_hub_url'];
		$tg_hub_url        = function_exists( 'esc_url_raw' ) ? esc_url_raw( $tg_hub_url_raw ) : $tg_hub_url_raw;
		$tg_topic_orders   = isset( $_POST['tg_topic_orders'] ) ? ( absint( $_POST['tg_topic_orders'] ) ? (string) absint( $_POST['tg_topic_orders'] ) : '' ) : $current['tg_topic_orders'];
		$tg_topic_stock    = isset( $_POST['tg_topic_stock'] ) ? ( absint( $_POST['tg_topic_stock'] ) ? (string) absint( $_POST['tg_topic_stock'] ) : '' ) : $current['tg_topic_stock'];
		$tg_topic_reports  = isset( $_POST['tg_topic_reports'] ) ? ( absint( $_POST['tg_topic_reports'] ) ? (string) absint( $_POST['tg_topic_reports'] ) : '' ) : $current['tg_topic_reports'];

		$bale_enabled     = isset( $_POST['bale_enabled'] ) ? ( ! empty( $_POST['bale_enabled'] ) && '0' !== (string) $_POST['bale_enabled'] ? 1 : 0 ) : (int) ( $current['bale_enabled'] ?? 0 );
		$bale_group_token = isset( $_POST['bale_group_token'] ) ? sanitize_text_field( wp_unslash( $_POST['bale_group_token'] ) ) : (string) ( $current['bale_group_token'] ?? '' );
		$eitaa_enabled    = isset( $_POST['eitaa_enabled'] ) ? ( ! empty( $_POST['eitaa_enabled'] ) && '0' !== (string) $_POST['eitaa_enabled'] ? 1 : 0 ) : (int) ( $current['eitaa_enabled'] ?? 0 );
		$eitaa_token      = isset( $_POST['eitaa_token'] ) ? sanitize_text_field( wp_unslash( $_POST['eitaa_token'] ) ) : (string) ( $current['eitaa_token'] ?? '' );
		$eitaa_chat_id    = isset( $_POST['eitaa_chat_id'] ) ? ltrim( sanitize_text_field( wp_unslash( $_POST['eitaa_chat_id'] ) ), '@' ) : (string) ( $current['eitaa_chat_id'] ?? '' );
		$rubika_enabled   = isset( $_POST['rubika_enabled'] ) ? ( ! empty( $_POST['rubika_enabled'] ) && '0' !== (string) $_POST['rubika_enabled'] ? 1 : 0 ) : (int) ( $current['rubika_enabled'] ?? 0 );
		$rubika_token     = isset( $_POST['rubika_token'] ) ? sanitize_text_field( wp_unslash( $_POST['rubika_token'] ) ) : (string) ( $current['rubika_token'] ?? '' );
		$rubika_chat_id   = isset( $_POST['rubika_chat_id'] ) ? sanitize_text_field( wp_unslash( $_POST['rubika_chat_id'] ) ) : (string) ( $current['rubika_chat_id'] ?? '' );

		$tg_notify_orders  = isset( $_POST['tg_notify_orders'] ) ? ( ! empty( $_POST['tg_notify_orders'] ) && '0' !== (string) $_POST['tg_notify_orders'] ? 1 : 0 ) : (int) $current['tg_notify_orders'];

		if ( isset( $_POST['tg_order_statuses'] ) ) {
			$raw_st            = is_array( $_POST['tg_order_statuses'] ) ? wp_unslash( $_POST['tg_order_statuses'] ) : explode( ',', sanitize_text_field( wp_unslash( $_POST['tg_order_statuses'] ) ) );
			$tg_order_statuses = array_values( array_unique( array_filter( array_map( 'sanitize_key', (array) $raw_st ) ) ) );
		} else {
			$tg_order_statuses = $current['tg_order_statuses'];
		}

		$tg_order_show_items    = isset( $_POST['tg_order_show_items'] ) ? ( ! empty( $_POST['tg_order_show_items'] ) && '0' !== (string) $_POST['tg_order_show_items'] ? 1 : 0 ) : (int) $current['tg_order_show_items'];
		$tg_order_show_address  = isset( $_POST['tg_order_show_address'] ) ? ( ! empty( $_POST['tg_order_show_address'] ) && '0' !== (string) $_POST['tg_order_show_address'] ? 1 : 0 ) : (int) $current['tg_order_show_address'];
		$tg_inline_buttons      = isset( $_POST['tg_inline_buttons'] ) ? ( ! empty( $_POST['tg_inline_buttons'] ) && '0' !== (string) $_POST['tg_inline_buttons'] ? 1 : 0 ) : (int) $current['tg_inline_buttons'];
		$tg_receipt_status      = isset( $_POST['tg_receipt_approve_status'] ) ? wp_unslash( $_POST['tg_receipt_approve_status'] ) : ( $current['tg_receipt_approve_status'] ?? '' );
		$tg_stock_alerts        = isset( $_POST['tg_stock_alerts'] ) ? ( ! empty( $_POST['tg_stock_alerts'] ) && '0' !== (string) $_POST['tg_stock_alerts'] ? 1 : 0 ) : (int) $current['tg_stock_alerts'];
		$tg_alert_low_stock     = isset( $_POST['tg_alert_low_stock'] ) ? ( ! empty( $_POST['tg_alert_low_stock'] ) && '0' !== (string) $_POST['tg_alert_low_stock'] ? 1 : 0 ) : (int) $current['tg_alert_low_stock'];
		$tg_alert_out_of_stock  = isset( $_POST['tg_alert_out_of_stock'] ) ? ( ! empty( $_POST['tg_alert_out_of_stock'] ) && '0' !== (string) $_POST['tg_alert_out_of_stock'] ? 1 : 0 ) : (int) $current['tg_alert_out_of_stock'];
		$tg_low_stock_threshold = isset( $_POST['tg_low_stock_threshold'] ) ? max( 1, min( 999, absint( $this->normalize_digits( wp_unslash( $_POST['tg_low_stock_threshold'] ) ) ) ) ) : (int) $current['tg_low_stock_threshold'];
		$tg_rep_daily           = isset( $_POST['tg_rep_daily'] ) ? ( ! empty( $_POST['tg_rep_daily'] ) && '0' !== (string) $_POST['tg_rep_daily'] ? 1 : 0 ) : (int) $current['tg_rep_daily'];
		$tg_rep_weekly          = isset( $_POST['tg_rep_weekly'] ) ? ( ! empty( $_POST['tg_rep_weekly'] ) && '0' !== (string) $_POST['tg_rep_weekly'] ? 1 : 0 ) : (int) $current['tg_rep_weekly'];
		$tg_rep_monthly         = isset( $_POST['tg_rep_monthly'] ) ? ( ! empty( $_POST['tg_rep_monthly'] ) && '0' !== (string) $_POST['tg_rep_monthly'] ? 1 : 0 ) : (int) $current['tg_rep_monthly'];
		$rep_hr_in              = isset( $_POST['tg_rep_hour'] ) ? (int) $this->normalize_digits( wp_unslash( $_POST['tg_rep_hour'] ) ) : (int) $current['tg_rep_hour'];
		$tg_rep_hour            = ( $rep_hr_in >= 0 && $rep_hr_in <= 23 ) ? $rep_hr_in : 22;

		$tg_group_title  = $current['tg_group_title'];
		$tg_connected_at = $current['tg_connected_at'];
		if ( '' === $tg_group_token ) {
			$tg_group_title  = '';
			$tg_connected_at = '';
		} elseif ( $tg_group_token !== $current['tg_group_token'] && class_exists( 'Rasadkhaneh_Telegram' ) ) {
			$insp = Rasadkhaneh_Telegram::inspect_group_token( $tg_group_token );
			if ( ! empty( $insp['g'] ) ) {
				$tg_group_title = sanitize_text_field( (string) $insp['g'] );
			}
		}

		$bale_group_title  = (string) ( $current['bale_group_title'] ?? '' );
		$bale_connected_at = (string) ( $current['bale_connected_at'] ?? '' );
		if ( '' === $bale_group_token ) {
			$bale_group_title  = '';
			$bale_connected_at = '';
		} elseif ( $bale_group_token !== (string) ( $current['bale_group_token'] ?? '' ) && class_exists( 'Rasadkhaneh_Telegram' ) ) {
			$insp_b = Rasadkhaneh_Telegram::inspect_group_token( $bale_group_token );
			if ( ! empty( $insp_b['g'] ) ) {
				$bale_group_title = sanitize_text_field( (string) $insp_b['g'] );
			}
		}

		$eitaa_connected_at  = ( '' === $eitaa_token || '' === $eitaa_chat_id ) ? '' : (string) ( $current['eitaa_connected_at'] ?? '' );
		$rubika_connected_at = ( '' === $rubika_token || '' === $rubika_chat_id ) ? '' : (string) ( $current['rubika_connected_at'] ?? '' );

		$opts = array(
			'per_page'               => $per_page,
			'order_click_mode'       => $order_click_mode,
			'auto_refresh'           => $auto_refresh,
			'sound_alert'            => $sound_alert,
			'compact'                => $compact,
			'replace_wc_menu'        => $replace_wc_menu,
			'sender_phone'           => $sender_phone,
			'sender_address'         => $sender_address,
			'tracking_page_id'       => $tracking_page_id,
			'tracking_in_myaccount'  => $tracking_in_myaccount,
			'tracking_allow_invoice' => $tracking_allow_invoice,
			'tracking_show_items'    => $tracking_show_items,
			'tracking_show_notes'    => $tracking_show_notes,
			'tracking_accent'        => $tracking_accent,
			'tracking_radius'        => $tracking_radius,
			'tracking_title'         => $tracking_title,
			'tracking_subtitle'      => $tracking_subtitle,
			'tracking_btn_text'      => $tracking_btn_text,
			'quick_notes'            => $quick_notes,
			'tg_enabled'             => $tg_enabled,
			'tg_group_token'         => $tg_group_token,
			'tg_hub_url'             => $tg_hub_url,
			'tg_group_title'         => $tg_group_title,
			'tg_connected_at'        => $tg_connected_at,
			'tg_topic_orders'        => $tg_topic_orders,
			'tg_topic_stock'         => $tg_topic_stock,
			'tg_topic_reports'       => $tg_topic_reports,
			'bale_enabled'           => $bale_enabled,
			'bale_group_token'       => $bale_group_token,
			'bale_group_title'       => $bale_group_title,
			'bale_connected_at'      => $bale_connected_at,
			'eitaa_enabled'          => $eitaa_enabled,
			'eitaa_token'            => $eitaa_token,
			'eitaa_chat_id'          => $eitaa_chat_id,
			'eitaa_connected_at'     => $eitaa_connected_at,
			'rubika_enabled'         => $rubika_enabled,
			'rubika_token'           => $rubika_token,
			'rubika_chat_id'         => $rubika_chat_id,
			'rubika_connected_at'    => $rubika_connected_at,
			'tg_notify_orders'       => $tg_notify_orders,
			'tg_order_statuses'      => $tg_order_statuses,
			'tg_order_show_items'    => $tg_order_show_items,
			'tg_order_show_address'  => $tg_order_show_address,
			'tg_inline_buttons'      => $tg_inline_buttons,
			'tg_receipt_approve_status' => Rasadkhaneh_Telegram::receipt_approve_status( $tg_receipt_status ),
			'tg_stock_alerts'        => $tg_stock_alerts,
			'tg_alert_low_stock'     => $tg_alert_low_stock,
			'tg_alert_out_of_stock'  => $tg_alert_out_of_stock,
			'tg_low_stock_threshold' => $tg_low_stock_threshold,
			'tg_rep_daily'           => $tg_rep_daily,
			'tg_rep_weekly'          => $tg_rep_weekly,
			'tg_rep_monthly'         => $tg_rep_monthly,
			'tg_rep_hour'            => $tg_rep_hour,
		);
		foreach ( array( 'tg_reply_tracking_enabled', 'tg_reply_complete_order', 'tg_receipt_enabled', 'tg_receipt_uploader' ) as $key ) {
			$opts[ $key ] = isset( $_POST[ $key ] ) ? (int) ( '1' === $_POST[ $key ] ) : (int) $current[ $key ];
		}
		$sms_input = wp_unslash( array_filter( array_intersect_key( $_POST, Rasadkhaneh_Admin::sanitize_sms_settings( $current ) ), 'is_string' ) );
		foreach ( Rasadkhaneh_Admin::SMS_SECRETS as $key ) {
			if ( '' === trim( $sms_input[ $key ] ?? '' ) ) {
				unset( $sms_input[ $key ] );
			}
		}
		$sms = Rasadkhaneh_Admin::sanitize_sms_settings( $sms_input + $current );
		if ( isset( $sms_input['sms_webhook_url'] ) && '' === $sms['sms_webhook_url'] ) {
			wp_send_json_error( array( 'message' => __( 'نشانی وب‌هوک پیامک باید یک نشانی HTTPS معتبر باشد.', 'rasadkhaneh' ) ), 400 );
		}
		if ( $sms['sms_driver'] !== $current['sms_driver'] && 'none' !== $sms['sms_driver'] ) {
			foreach ( Rasadkhaneh_Admin::SMS_SECRETS as $key ) {
				if ( ! isset( $sms_input[ $key ] ) ) {
					$sms[ $key ] = '';
				}
			}
		}
		// Do not forward an existing credential to a newly configured webhook.
		if ( 'webhook' === $sms['sms_driver'] && $sms['sms_webhook_url'] !== $current['sms_webhook_url'] && ! isset( $sms_input['sms_api_key'] ) ) {
			$sms['sms_api_key'] = '';
		}
		$opts += $sms;
		update_option( 'rasadkhaneh_settings', $opts + $current );
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'settings',
				'action'       => 'settings_saved',
				'severity'     => 'warning',
				'object_type'  => 'settings',
				'object_label' => 'تنظیمات اصلی',
				'summary'      => __( 'تنظیمات اصلی افزونه رصدخانه ذخیره شد', 'rasadkhaneh' ),
				'details'      => array( 'تعداد در صفحه' => $per_page, 'درگاه پیامک' => $sms['sms_driver'] ?? 'none' ),
			) );
		}
		wp_send_json_success(
			array(
				'settings'        => Rasadkhaneh_Admin::settings_for_browser( $opts ),
				'trackingPageUrl' => class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_tracking_page_url() : '',
			)
		);
	}

	public function rasadkhaneh_test_sms() {
		$this->verify( 'rh_manage_settings' );
		$phone = $this->normalize_digits( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) );
		$phone = preg_replace( '/[\s().-]+/', '', $phone );
		if ( ! preg_match( '/^\+?[0-9]{8,15}$/D', $phone ) ) {
			wp_send_json_error( array( 'message' => __( 'شماره گیرنده پیامک آزمایشی معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}
		$limit = 'rasadkhaneh_test_sms_' . get_current_user_id();
		if ( get_transient( $limit ) ) {
			wp_send_json_error( array( 'message' => __( 'برای ارسال دوباره پیامک آزمایشی کمی صبر کنید.', 'rasadkhaneh' ) ), 429 );
		}
		set_transient( $limit, 1, 30 );
		$result = Rasadkhaneh_Telegram::instance()->send_test_sms( ltrim( $phone, '+' ) );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), min( 599, max( 400, (int) $result->get_error_data() ) ) );
		}
		wp_send_json_success( array( 'message' => __( 'سرویس پیامک درخواست آزمایشی را پذیرفت.', 'rasadkhaneh' ) ) );
	}

	public function rasadkhaneh_get_sms_logs() {
		$this->verify( 'rh_manage_messages' );
		if ( ! class_exists( 'Rasadkhaneh_Sms_Log' ) ) {
			wp_send_json_error( array( 'message' => __( 'ماژول لاگ پیامک در دسترس نیست.', 'rasadkhaneh' ) ), 500 );
		}
		$data = Rasadkhaneh_Sms_Log::instance()->query(
			array(
				'status'   => sanitize_key( wp_unslash( $_POST['status'] ?? 'all' ) ),
				'event'    => sanitize_key( wp_unslash( $_POST['event'] ?? 'all' ) ),
				'search'   => sanitize_text_field( wp_unslash( $_POST['search'] ?? '' ) ),
				'order_id' => absint( $_POST['order_id'] ?? 0 ),
				'page'     => max( 1, absint( $_POST['page'] ?? 1 ) ),
				'per_page' => min( 50, max( 5, absint( $_POST['per_page'] ?? 12 ) ) ),
			)
		);
		wp_send_json_success( $data );
	}

	public function rasadkhaneh_resend_sms_log() {
		$this->verify( 'rh_manage_messages' );
		$log_id = absint( $_POST['log_id'] ?? 0 );
		if ( ! $log_id ) {
			wp_send_json_error( array( 'message' => __( 'شناسه رکورد نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}
		$res = Rasadkhaneh_Telegram::instance()->resend_sms_log( $log_id );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error(
				array(
					'message' => $res->get_error_message(),
					'log'     => class_exists( 'Rasadkhaneh_Sms_Log' ) ? Rasadkhaneh_Sms_Log::instance()->get( $log_id ) : null,
				),
				min( 599, max( 400, (int) $res->get_error_data() ?: 502 ) )
			);
		}
		wp_send_json_success(
			array(
				'message' => __( 'پیامک با موفقیت ارسال مجدد شد.', 'rasadkhaneh' ),
				'log'     => class_exists( 'Rasadkhaneh_Sms_Log' ) ? Rasadkhaneh_Sms_Log::instance()->get( $log_id ) : null,
			)
		);
	}

	public function rasadkhaneh_resend_failed_sms() {
		$this->verify( 'rh_manage_messages' );
		if ( ! class_exists( 'Rasadkhaneh_Sms_Log' ) ) {
			wp_send_json_error( array( 'message' => __( 'ماژول لاگ پیامک در دسترس نیست.', 'rasadkhaneh' ) ), 500 );
		}
		$ids = Rasadkhaneh_Sms_Log::instance()->get_failed_ids( 20 );
		if ( empty( $ids ) ) {
			wp_send_json_success(
				array(
					'resent'    => 0,
					'succeeded' => 0,
					'failed'    => 0,
					'message'   => __( 'پیامک ناموفقی برای ارسال مجدد وجود ندارد.', 'rasadkhaneh' ),
				)
			);
		}
		$ok   = 0;
		$fail = 0;
		$tg   = Rasadkhaneh_Telegram::instance();
		foreach ( $ids as $id ) {
			$res = $tg->resend_sms_log( $id );
			if ( is_wp_error( $res ) ) {
				++$fail;
			} else {
				++$ok;
			}
		}
		wp_send_json_success(
			array(
				'resent'    => count( $ids ),
				'succeeded' => $ok,
				'failed'    => $fail,
				'message'   => sprintf( __( 'ارسال مجدد انجام شد: %1$d موفق، %2$d ناموفق.', 'rasadkhaneh' ), $ok, $fail ),
			)
		);
	}

	public function rasadkhaneh_clear_sms_logs() {
		$this->verify( 'rh_manage_messages' );
		if ( ! class_exists( 'Rasadkhaneh_Sms_Log' ) ) {
			wp_send_json_error( array( 'message' => __( 'ماژول لاگ پیامک در دسترس نیست.', 'rasadkhaneh' ) ), 500 );
		}
		$scope = sanitize_key( wp_unslash( $_POST['scope'] ?? 'all' ) );
		Rasadkhaneh_Sms_Log::instance()->clear( $scope );
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'messages',
				'action'       => 'sms_logs_cleared',
				'severity'     => 'danger',
				'object_type'  => 'sms',
				'object_label' => 'لاگ پیامک‌ها',
				'summary'      => __( 'تاریخچه لاگ پیامک‌ها پاک‌سازی شد', 'rasadkhaneh' ),
				'details'      => array( 'محدوده' => $scope ),
			) );
		}
		wp_send_json_success( array( 'message' => __( 'لاگ پیامک‌ها پاکسازی شد.', 'rasadkhaneh' ) ) );
	}

	public function rasadkhaneh_create_tracking_page() {
		$this->verify( 'rh_manage_settings' );

		$opts        = Rasadkhaneh_Admin::instance()->get_saved_settings();
		$existing_id = ! empty( $opts['tracking_page_id'] ) ? absint( $opts['tracking_page_id'] ) : 0;

		if ( $existing_id > 0 && 'publish' === get_post_status( $existing_id ) ) {
			wp_send_json_success(
				array(
					'pageId'   => $existing_id,
					'title'    => get_the_title( $existing_id ),
					'url'      => get_permalink( $existing_id ),
					'settings' => Rasadkhaneh_Admin::settings_for_browser( $opts ),
					'reused'   => true,
				)
			);
		}

		// Check if a published page already contains [rasadkhaneh_tracking]
		if ( function_exists( 'get_pages' ) ) {
			$pages = get_pages( array( 'post_status' => 'publish', 'number' => 200 ) );
			if ( is_array( $pages ) ) {
				foreach ( $pages as $p ) {
					if ( false !== strpos( (string) $p->post_content, '[rasadkhaneh_tracking' ) ) {
						$opts['tracking_page_id'] = (int) $p->ID;
						update_option( 'rasadkhaneh_settings', $opts );
						wp_send_json_success(
							array(
								'pageId'   => (int) $p->ID,
								'title'    => $p->post_title ?: __( 'پیگیری سفارش', 'rasadkhaneh' ),
								'url'      => get_permalink( $p->ID ),
								'settings' => Rasadkhaneh_Admin::settings_for_browser( $opts ),
								'reused'   => true,
							)
						);
					}
				}
			}
		}

		$page_title = __( 'پیگیری سفارش', 'rasadkhaneh' );
		$page_id    = wp_insert_post(
			array(
				'post_title'     => $page_title,
				'post_name'      => 'order-tracking',
				'post_content'   => '[rasadkhaneh_tracking]',
				'post_status'    => 'publish',
				'post_type'      => 'page',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			),
			true
		);

		if ( is_wp_error( $page_id ) || ! $page_id ) {
			wp_send_json_error(
				array(
					'message' => is_wp_error( $page_id ) ? $page_id->get_error_message() : __( 'خطا در ساخت برگه پیگیری سفارش.', 'rasadkhaneh' ),
				),
				500
			);
		}

		$opts['tracking_page_id'] = (int) $page_id;
		update_option( 'rasadkhaneh_settings', $opts );

		wp_send_json_success(
			array(
				'pageId'   => (int) $page_id,
				'title'    => $page_title,
				'url'      => get_permalink( $page_id ),
				'settings' => Rasadkhaneh_Admin::settings_for_browser( $opts ),
				'reused'   => false,
			)
		);
	}

	public function rasadkhaneh_modify_order_items() {
		$this->verify( 'rh_view_orders' );

		$id    = absint( $_POST['order_id'] ?? 0 );
		$order = $id ? wc_get_order( $id ) : false;
		if ( ! $this->is_real_order( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		if ( ! $this->is_order_items_editable( $order ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'فقط سفارش‌های دستی یا سفارش‌های در وضعیت «در انتظار پرداخت / در انتظار بررسی» قابل ویرایش اقلام هستند.', 'rasadkhaneh' ),
				),
				403
			);
		}

		$raw_changes = wp_unslash( $_POST['changes_json'] ?? '{}' );
		$payload     = json_decode( (string) $raw_changes, true );
		if ( ! is_array( $payload ) ) {
			wp_send_json_error( array( 'message' => __( 'فرمت اطلاعات ارسالی معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}

		$upd_items = isset( $payload['items'] ) && is_array( $payload['items'] ) ? $payload['items'] : array();
		$add_items = isset( $payload['add_items'] ) && is_array( $payload['add_items'] ) ? $payload['add_items'] : array();

		$upd_map = array();
		foreach ( $upd_items as $ui ) {
			$iid = absint( $ui['item_id'] ?? 0 );
			if ( $iid > 0 ) {
				$upd_map[ $iid ] = max( 0, (int) $this->normalize_digits( (string) ( $ui['qty'] ?? 0 ) ) );
			}
		}

		$valid_adds = array();
		foreach ( $add_items as $ai ) {
			$pid = absint( $ai['product_id'] ?? 0 );
			$qty = max( 0, (int) $this->normalize_digits( (string) ( $ai['qty'] ?? 0 ) ) );
			if ( $pid > 0 && $qty > 0 ) {
				$prod = wc_get_product( $pid );
				if ( $prod ) {
					$valid_adds[] = array(
						'product' => $prod,
						'qty'     => $qty,
					);
				}
			}
		}

		// Calculate prospective remaining line items before mutating
		$existing_items = $order->get_items();
		$surviving      = 0;
		foreach ( $existing_items as $item_key => $item_obj ) {
			$real_id = ( is_callable( array( $item_obj, 'get_id' ) ) && $item_obj->get_id() ) ? (int) $item_obj->get_id() : (int) $item_key;
			if ( isset( $upd_map[ $real_id ] ) ) {
				if ( $upd_map[ $real_id ] > 0 ) {
					$surviving++;
				}
			} else {
				$surviving++;
			}
		}

		if ( ( $surviving + count( $valid_adds ) ) <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'سفارش باید حداقل شامل یک قلم کالا باشد.', 'rasadkhaneh' ) ), 400 );
		}

		// Apply updates & removals on existing line items
		foreach ( $existing_items as $item_key => $item_obj ) {
			$real_id = ( is_callable( array( $item_obj, 'get_id' ) ) && $item_obj->get_id() ) ? (int) $item_obj->get_id() : (int) $item_key;
			if ( ! isset( $upd_map[ $real_id ] ) ) {
				continue;
			}
			$new_qty = $upd_map[ $real_id ];
			$old_qty = max( 1, (int) $item_obj->get_quantity() );

			if ( $new_qty <= 0 ) {
				if ( method_exists( $order, 'remove_item' ) ) {
					$order->remove_item( $real_id );
					if ( (int) $item_key !== $real_id ) {
						$order->remove_item( $item_key );
					}
				}
			} elseif ( $new_qty !== $old_qty ) {
				$unit_sub = (float) $order->get_item_subtotal( $item_obj, false, false );
				$unit_tot = (float) $order->get_line_total( $item_obj, false, false ) / $old_qty;

				if ( method_exists( $item_obj, 'set_quantity' ) ) {
					$item_obj->set_quantity( $new_qty );
				} elseif ( property_exists( $item_obj, 'qty' ) ) {
					$item_obj->qty = $new_qty;
				}
				if ( method_exists( $item_obj, 'set_subtotal' ) ) {
					$item_obj->set_subtotal( $unit_sub * $new_qty );
				}
				if ( method_exists( $item_obj, 'set_total' ) ) {
					$item_obj->set_total( $unit_tot * $new_qty );
				}
				if ( method_exists( $item_obj, 'save' ) ) {
					$item_obj->save();
				}
			}
		}

		// Add newly selected products / variations
		foreach ( $valid_adds as $va ) {
			$order->add_product( $va['product'], $va['qty'] );
		}

		// Optional shipping cost update
		if ( array_key_exists( 'shipping_cost', $payload ) && '' !== (string) $payload['shipping_cost'] ) {
			$new_ship   = max( 0.0, (float) $this->normalize_digits( (string) $payload['shipping_cost'] ) );
			$ship_items = method_exists( $order, 'get_items' ) ? $order->get_items( 'shipping' ) : array();
			$updated_sh = false;
			if ( is_array( $ship_items ) && ! empty( $ship_items ) ) {
				foreach ( $ship_items as $sh_item ) {
					if ( $sh_item instanceof WC_Order_Item_Shipping || ( is_object( $sh_item ) && method_exists( $sh_item, 'set_total' ) && ! method_exists( $sh_item, 'get_product_id' ) ) ) {
						$sh_item->set_total( $new_ship );
						if ( method_exists( $sh_item, 'save' ) ) {
							$sh_item->save();
						}
						$updated_sh = true;
						break;
					}
				}
			}
			if ( ! $updated_sh ) {
				$ship_title = $order->get_shipping_method();
				$ship_item  = new WC_Order_Item_Shipping();
				$ship_item->set_method_title( ( $ship_title && '—' !== $ship_title ) ? $ship_title : __( 'ارسال پستی', 'rasadkhaneh' ) );
				$ship_item->set_total( $new_ship );
				$order->add_item( $ship_item );
			}
		}

		$order->calculate_totals( false );
		$order->save();
		$order->add_order_note( __( 'اقلام و مبالغ سفارش از طریق رصدخانه ویرایش شد.', 'rasadkhaneh' ), 0, true );
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$ord_num = $order->get_order_number();
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'orders',
				'action'       => 'order_items_modified',
				'severity'     => 'warning',
				'object_type'  => 'order',
				'object_id'    => (int) $id,
				'object_label' => '#' . $ord_num,
				'summary'      => sprintf( __( 'اقلام و مبالغ سفارش #%s ویرایش شد', 'rasadkhaneh' ), $ord_num ),
				'details'      => array( 'مبلغ نهایی جدید' => number_format_i18n( (float) $order->get_total() ) ),
			) );
		}

		wp_send_json_success(
			array(
				'order' => $this->order_to_detail( wc_get_order( $id ) ),
			)
		);
	}
}
