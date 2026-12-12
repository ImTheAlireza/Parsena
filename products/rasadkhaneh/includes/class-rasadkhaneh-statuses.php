<?php
/**
 * Rasadkhaneh Custom Order Statuses Manager.
 *
 * Registers user-defined WooCommerce order statuses (HPOS & legacy compatible),
 * injects dynamic badge colors, and exposes AJAX CRUD endpoints.
 *
 * @package Rasadkhaneh
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rasadkhaneh_Statuses {

	const OPTION_KEY = 'rasadkhaneh_custom_statuses';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Core WooCommerce / WordPress statuses that cannot be overwritten or deleted.
	 *
	 * @return array
	 */
	public static function core_slugs() {
		return array(
			'pending',
			'processing',
			'on-hold',
			'onhold',
			'completed',
			'cancelled',
			'refunded',
			'failed',
			'trash',
			'draft',
			'auto-draft',
			'checkout-draft',
			'all',
		);
	}

	private function __construct() {
		add_action( 'init', array( $this, 'register_post_statuses' ), 9 );
		add_filter( 'wc_order_statuses', array( $this, 'inject_wc_order_statuses' ), 20 );
		add_filter( 'woocommerce_order_is_paid_statuses', array( $this, 'inject_paid_statuses' ), 20 );
		add_filter( 'woocommerce_reports_order_statuses', array( $this, 'inject_paid_statuses' ), 20 );

		add_action( 'wp_ajax_rasadkhaneh_list_custom_statuses', array( $this, 'ajax_list' ) );
		add_action( 'wp_ajax_rasadkhaneh_save_custom_status', array( $this, 'ajax_save' ) );
		add_action( 'wp_ajax_rasadkhaneh_delete_custom_status', array( $this, 'ajax_delete' ) );
	}

	/**
	 * Read normalized custom statuses list from options.
	 *
	 * @return array
	 */
	public static function get_custom_statuses() {
		$raw = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$out  = array();
		$seen = array();
		foreach ( $raw as $idx => $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$slug = self::sanitize_slug( $item['slug'] ?? '' );
			if ( '' === $slug || isset( $seen[ $slug ] ) || in_array( $slug, self::core_slugs(), true ) ) {
				continue;
			}
			$label = trim( sanitize_text_field( (string) ( $item['label'] ?? '' ) ) );
			if ( '' === $label ) {
				continue;
			}
			$color = self::sanitize_hex_color( $item['color'] ?? '#8b5cf6' );
			$seen[ $slug ] = true;
			$out[] = array(
				'slug'    => $slug,
				'label'   => $label,
				'color'   => $color,
				'is_paid' => ! empty( $item['is_paid'] ),
				'order'   => isset( $item['order'] ) ? (int) $item['order'] : ( $idx + 1 ) * 10,
			);
		}
		usort(
			$out,
			function ( $a, $b ) {
				return (int) $a['order'] <=> (int) $b['order'];
			}
		);
		return $out;
	}

	/**
	 * Map of slug => custom status metadata.
	 *
	 * @return array
	 */
	public static function get_custom_status_map() {
		$map = array();
		foreach ( self::get_custom_statuses() as $st ) {
			$map[ $st['slug'] ] = $st;
		}
		return $map;
	}

	/**
	 * Sanitize status slug (max 17 chars so 'wc-' + slug <= 20 chars WP post_status limit).
	 *
	 * @param string $raw Raw slug input.
	 * @return string
	 */
	public static function sanitize_slug( $raw ) {
		$s = strtolower( trim( (string) $raw ) );
		$s = preg_replace( '/^wc-/', '', $s );
		$s = preg_replace( '/[^a-z0-9\-]/', '-', $s );
		$s = preg_replace( '/-+/', '-', $s );
		$s = trim( $s, '-' );
		if ( strlen( $s ) > 17 ) {
			$s = rtrim( substr( $s, 0, 17 ), '-' );
		}
		return $s;
	}

	/**
	 * Validate hex color (#RGB or #RRGGBB).
	 *
	 * @param string $raw Color string.
	 * @return string
	 */
	public static function sanitize_hex_color( $raw ) {
		$c = trim( (string) $raw );
		if ( preg_match( '/^#[0-9a-fA-F]{6}$/', $c ) ) {
			return strtolower( $c );
		}
		if ( preg_match( '/^#[0-9a-fA-F]{3}$/', $c ) ) {
			return strtolower( '#' . $c[1] . $c[1] . $c[2] . $c[2] . $c[3] . $c[3] );
		}
		return '#8b5cf6';
	}

	/**
	 * Register custom order statuses with WordPress.
	 */
	public function register_post_statuses() {
		foreach ( self::get_custom_statuses() as $st ) {
			$key   = 'wc-' . $st['slug'];
			$label = $st['label'];
			register_post_status(
				$key,
				array(
					'label'                     => $label,
					'public'                    => true,
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					/* translators: %s: order count */
					'label_count'               => _n_noop(
						$label . ' <span class="count">(%s)</span>',
						$label . ' <span class="count">(%s)</span>',
						'rasadkhaneh'
					),
				)
			);
		}
	}

	/**
	 * Merge custom statuses into WooCommerce order statuses list.
	 *
	 * @param array $statuses Existing statuses.
	 * @return array
	 */
	public function inject_wc_order_statuses( $statuses ) {
		if ( ! is_array( $statuses ) ) {
			$statuses = array();
		}
		$custom = self::get_custom_statuses();
		if ( empty( $custom ) ) {
			return $statuses;
		}
		// Insert custom statuses right after 'wc-processing' when present for natural workflow order.
		$out      = array();
		$inserted = false;
		foreach ( $statuses as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'wc-processing' === $key && ! $inserted ) {
				foreach ( $custom as $st ) {
					$ckey = 'wc-' . $st['slug'];
					if ( ! isset( $out[ $ckey ] ) ) {
						$out[ $ckey ] = $st['label'];
					}
				}
				$inserted = true;
			}
		}
		if ( ! $inserted ) {
			foreach ( $custom as $st ) {
				$ckey = 'wc-' . $st['slug'];
				if ( ! isset( $out[ $ckey ] ) ) {
					$out[ $ckey ] = $st['label'];
				}
			}
		}
		return $out;
	}

	/**
	 * Include paid custom statuses in WooCommerce paid & reports status lists.
	 *
	 * @param array $statuses Existing paid statuses (without wc- prefix).
	 * @return array
	 */
	public function inject_paid_statuses( $statuses ) {
		if ( ! is_array( $statuses ) ) {
			return $statuses;
		}
		foreach ( self::get_custom_statuses() as $st ) {
			if ( ! empty( $st['is_paid'] ) && ! in_array( $st['slug'], $statuses, true ) ) {
				$statuses[] = $st['slug'];
			}
		}
		return $statuses;
	}

	/**
	 * Generate dynamic CSS rules for all custom statuses.
	 *
	 * @return string
	 */
	public static function get_inline_css() {
		$css = '';
		foreach ( self::get_custom_statuses() as $st ) {
			$slug  = esc_attr( $st['slug'] );
			$color = esc_attr( $st['color'] );
			$css  .= ".rasadkhaneh-root [data-status=\"{$slug}\"]{--b-fg:{$color};--b-bg:color-mix(in srgb,{$color} 15%,transparent);--bar:{$color};--col-color:{$color}}\n";
		}
		return $css;
	}

	/**
	 * Count orders currently in a given status (HPOS & legacy compatible).
	 *
	 * @param string $slug Status slug without wc-.
	 * @return int
	 */
	public static function count_orders_with_status( $slug ) {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return 0;
		}
		$res = wc_get_orders(
			array(
				'status'   => array( $slug, 'wc-' . $slug ),
				'limit'    => 1,
				'paginate' => true,
				'return'   => 'ids',
				'type'     => 'shop_order',
			)
		);
		return ( is_object( $res ) && isset( $res->total ) ) ? (int) $res->total : 0;
	}

	/**
	 * Build full statuses payload for frontend live sync.
	 *
	 * @return array
	 */
	private static function build_all_statuses_payload() {
		$custom_map  = self::get_custom_status_map();
		$wc_statuses = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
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
		// Ensure newly saved custom statuses are present even in the same request.
		foreach ( $custom_map as $slug => $st ) {
			if ( ! isset( $out[ $slug ] ) ) {
				$out[ $slug ] = array(
					'key'      => $slug,
					'label'    => $st['label'],
					'color'    => $st['color'],
					'isPaid'   => ! empty( $st['is_paid'] ),
					'isCustom' => true,
				);
			}
		}
		return $out;
	}

	/**
	 * Verify AJAX nonce and capability.
	 *
	 * @param string $cap Required capability.
	 */
	private function verify( $cap = 'rh_manage_settings' ) {
		if ( ! check_ajax_referer( 'rasadkhaneh_admin', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'نشست شما منقضی شده است؛ صفحه را تازه‌سازی کنید.', 'rasadkhaneh' ) ), 403 );
		}
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( $cap ) ) {
			wp_send_json_error( array( 'message' => __( 'شما دسترسی لازم برای این عملیات را ندارید.', 'rasadkhaneh' ) ), 403 );
		}
	}

	/**
	 * AJAX: List custom statuses with live order counts.
	 */
	public function ajax_list() {
		$this->verify( 'rh_view_orders' );
		$list = self::get_custom_statuses();
		foreach ( $list as &$st ) {
			$st['orderCount'] = self::count_orders_with_status( $st['slug'] );
		}
		unset( $st );

		wp_send_json_success(
			array(
				'customStatuses' => $list,
				'allStatuses'    => self::build_all_statuses_payload(),
				'css'            => self::get_inline_css(),
				'canManage'      => current_user_can( 'manage_woocommerce' ) || current_user_can( 'rh_manage_settings' ),
			)
		);
	}

	/**
	 * AJAX: Create or update a custom order status.
	 */
	public function ajax_save() {
		$this->verify( 'rh_manage_settings' );

		$raw_slug = sanitize_text_field( wp_unslash( $_POST['slug'] ?? '' ) );
		$slug     = self::sanitize_slug( $raw_slug );
		$label    = trim( sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) ) );
		$color    = self::sanitize_hex_color( wp_unslash( $_POST['color'] ?? '#8b5cf6' ) );
		$is_paid  = ! empty( $_POST['is_paid'] ) && '0' !== (string) $_POST['is_paid'] && 'false' !== strtolower( (string) $_POST['is_paid'] );
		$is_edit  = ! empty( $_POST['is_edit'] );

		if ( '' === $label ) {
			wp_send_json_error( array( 'message' => __( 'عنوان فارسی وضعیت را وارد کنید.', 'rasadkhaneh' ) ), 400 );
		}
		if ( strlen( $slug ) < 2 ) {
			wp_send_json_error( array( 'message' => __( 'شناسه انگلیسی (Slug) باید حداقل ۲ کاراکتر لاتین یا عدد باشد.', 'rasadkhaneh' ) ), 400 );
		}
		if ( in_array( $slug, self::core_slugs(), true ) ) {
			wp_send_json_error( array( 'message' => __( 'این شناسه جزو وضعیت‌های پیش‌فرض ووکامرس است و قابل استفاده نیست.', 'rasadkhaneh' ) ), 400 );
		}

		$list  = self::get_custom_statuses();
		$found = false;
		foreach ( $list as &$st ) {
			if ( $st['slug'] === $slug ) {
				$st['label']   = $label;
				$st['color']   = $color;
				$st['is_paid'] = $is_paid;
				$found         = true;
				break;
			}
		}
		unset( $st );

		if ( ! $found ) {
			if ( count( $list ) >= 25 ) {
				wp_send_json_error( array( 'message' => __( 'حداکثر ۲۵ وضعیت سفارشی قابل تعریف است.', 'rasadkhaneh' ) ), 400 );
			}
			$max_ord = 0;
			foreach ( $list as $st ) {
				$max_ord = max( $max_ord, (int) $st['order'] );
			}
			$list[] = array(
				'slug'    => $slug,
				'label'   => $label,
				'color'   => $color,
				'is_paid' => $is_paid,
				'order'   => $max_ord + 10,
			);
		}

		update_option( self::OPTION_KEY, $list, false );
		$this->register_post_statuses();

		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			Rasadkhaneh_Activity_Log::record(
				array(
					'category'     => 'settings',
					'action'       => $found ? 'custom_status_updated' : 'custom_status_created',
					'severity'     => 'info',
					'object_type'  => 'order_status',
					'object_label' => $label . ' (wc-' . $slug . ')',
					'summary'      => $found
						? sprintf( __( 'وضعیت سفارشی «%s» ویرایش شد', 'rasadkhaneh' ), $label )
						: sprintf( __( 'وضعیت سفارشی جدید «%s» ایجاد شد', 'rasadkhaneh' ), $label ),
				)
			);
		}

		foreach ( $list as &$st ) {
			$st['orderCount'] = self::count_orders_with_status( $st['slug'] );
		}
		unset( $st );

		wp_send_json_success(
			array(
				'message'        => $found ? __( 'وضعیت سفارشی با موفقیت ویرایش شد ✓', 'rasadkhaneh' ) : __( 'وضعیت سفارشی جدید ایجاد شد ✓', 'rasadkhaneh' ),
				'customStatuses' => $list,
				'allStatuses'    => self::build_all_statuses_payload(),
				'css'            => self::get_inline_css(),
			)
		);
	}

	/**
	 * AJAX: Delete a custom order status (with optional bulk order reassignment).
	 */
	public function ajax_delete() {
		$this->verify( 'rh_manage_settings' );

		$slug        = self::sanitize_slug( wp_unslash( $_POST['slug'] ?? '' ) );
		$reassign_to = self::sanitize_slug( wp_unslash( $_POST['reassign_to'] ?? '' ) );

		if ( '' === $slug ) {
			wp_send_json_error( array( 'message' => __( 'شناسه وضعیت نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}

		$list   = self::get_custom_statuses();
		$target = null;
		$next   = array();
		foreach ( $list as $st ) {
			if ( $st['slug'] === $slug ) {
				$target = $st;
			} else {
				$next[] = $st;
			}
		}

		if ( ! $target ) {
			wp_send_json_error( array( 'message' => __( 'وضعیت مورد نظر یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		$count = self::count_orders_with_status( $slug );
		if ( $count > 0 ) {
			if ( '' === $reassign_to || $reassign_to === $slug ) {
				wp_send_json_error(
					array(
						'message'    => sprintf( __( 'این وضعیت دارای %d سفارش است. ابتدا وضعیت مقصد برای انتقال سفارش‌ها را انتخاب کنید.', 'rasadkhaneh' ), $count ),
						'needReassign' => true,
						'orderCount' => $count,
					),
					409
				);
			}
			$wc_target = 'onhold' === $reassign_to ? 'on-hold' : $reassign_to;
			$orders    = wc_get_orders(
				array(
					'status' => array( $slug, 'wc-' . $slug ),
					'limit'  => -1,
					'type'   => 'shop_order',
				)
			);
			foreach ( $orders as $ord ) {
				if ( is_a( $ord, 'WC_Order' ) ) {
					$ord->update_status( $wc_target, sprintf( __( 'انتقال خودکار پیش از حذف وضعیت «%s»', 'rasadkhaneh' ), $target['label'] ), true );
				}
			}
		}

		update_option( self::OPTION_KEY, $next, false );

		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			Rasadkhaneh_Activity_Log::record(
				array(
					'category'     => 'settings',
					'action'       => 'custom_status_deleted',
					'severity'     => 'warning',
					'object_type'  => 'order_status',
					'object_label' => $target['label'] . ' (wc-' . $slug . ')',
					'summary'      => sprintf( __( 'وضعیت سفارشی «%s» حذف شد', 'rasadkhaneh' ), $target['label'] ),
				)
			);
		}

		foreach ( $next as &$st ) {
			$st['orderCount'] = self::count_orders_with_status( $st['slug'] );
		}
		unset( $st );

		wp_send_json_success(
			array(
				'message'        => __( 'وضعیت سفارشی حذف شد ✓', 'rasadkhaneh' ),
				'customStatuses' => $next,
				'allStatuses'    => self::build_all_statuses_payload(),
				'css'            => self::get_inline_css(),
			)
		);
	}
}
