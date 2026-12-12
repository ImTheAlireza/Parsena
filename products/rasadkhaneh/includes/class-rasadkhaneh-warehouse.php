<?php
/**
 * Warehouse Desk, Barcode Scanner, Pick & Pack, and Stock Ledger for Rasadkhaneh.
 *
 * @package Rasadkhaneh
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rasadkhaneh_Warehouse {

	private static $instance = null;
	const DB_VERSION         = '1';
	const OPTION_DB_VER      = 'rasadkhaneh_warehouse_ledger_db_ver';
	const BARCODE_META       = '_rasadkhaneh_barcode';
	const PACKED_META        = '_rasadkhaneh_pack_state';
	const MAX_LEDGER_ROWS    = 10000;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_ajax_rasadkhaneh_warehouse_dashboard', array( $this, 'ajax_dashboard' ) );
		add_action( 'wp_ajax_rasadkhaneh_warehouse_scan', array( $this, 'ajax_scan' ) );
		add_action( 'wp_ajax_rasadkhaneh_warehouse_adjust', array( $this, 'ajax_adjust' ) );
		add_action( 'wp_ajax_rasadkhaneh_warehouse_set_barcode', array( $this, 'ajax_set_barcode' ) );
		add_action( 'wp_ajax_rasadkhaneh_warehouse_ledger', array( $this, 'ajax_ledger' ) );
		add_action( 'wp_ajax_rasadkhaneh_warehouse_ledger_csv', array( $this, 'ajax_ledger_csv' ) );
		add_action( 'wp_ajax_rasadkhaneh_warehouse_pack_queue', array( $this, 'ajax_pack_queue' ) );
		add_action( 'wp_ajax_rasadkhaneh_warehouse_pack_order', array( $this, 'ajax_pack_order' ) );
		add_action( 'wp_ajax_rasadkhaneh_warehouse_pack_save', array( $this, 'ajax_pack_save' ) );
		add_action( 'wp_ajax_rasadkhaneh_warehouse_batch_audit', array( $this, 'ajax_batch_audit' ) );
	}

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'rasadkhaneh_stock_ledger';
	}

	public function ensure_table() {
		if ( self::DB_VERSION === get_option( self::OPTION_DB_VER ) ) {
			return;
		}
		global $wpdb;
		$table           = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			product_id bigint(20) unsigned NOT NULL DEFAULT 0,
			parent_id bigint(20) unsigned NOT NULL DEFAULT 0,
			product_name varchar(220) NOT NULL DEFAULT '',
			sku varchar(120) NOT NULL DEFAULT '',
			barcode varchar(120) NOT NULL DEFAULT '',
			old_qty int(11) NOT NULL DEFAULT 0,
			new_qty int(11) NOT NULL DEFAULT 0,
			delta int(11) NOT NULL DEFAULT 0,
			reason varchar(32) NOT NULL DEFAULT 'manual',
			note varchar(255) NOT NULL DEFAULT '',
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_name varchar(120) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY product_id (product_id),
			KEY reason (reason),
			KEY order_id (order_id),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		ob_start();
		dbDelta( $sql );
		ob_end_clean();
		update_option( self::OPTION_DB_VER, self::DB_VERSION, false );
	}

	public static function can_access() {
		if ( class_exists( 'Rasadkhaneh_Roles' ) ) {
			return Rasadkhaneh_Roles::can( 'rh_manage_warehouse' )
				|| Rasadkhaneh_Roles::can( 'rh_manage_products' )
				|| Rasadkhaneh_Roles::can( 'rh_manage_shipments' );
		}
		return current_user_can( 'manage_woocommerce' );
	}

	private function verify() {
		if ( ! self::can_access() ) {
			wp_send_json_error( array( 'message' => __( 'شما دسترسی لازم برای میز انبار را ندارید.', 'rasadkhaneh' ) ), 403 );
		}
		check_ajax_referer( 'rasadkhaneh_admin', 'nonce' );
	}

	public static function normalize_code( $raw ) {
		$s = trim( (string) $raw );
		$s = strtr(
			$s,
			array(
				'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
				'۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
				'٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
			)
		);
		return sanitize_text_field( $s );
	}

	public static function low_stock_threshold( $product = null ) {
		$global_thr = (int) get_option( 'woocommerce_notify_low_stock_amount', 2 );
		if ( $global_thr < 1 ) {
			$global_thr = 2;
		}
		if ( $product && is_object( $product ) && method_exists( $product, 'get_low_stock_amount' ) ) {
			$p_thr = $product->get_low_stock_amount();
			if ( '' !== $p_thr && null !== $p_thr && is_numeric( $p_thr ) ) {
				return max( 0, (int) $p_thr );
			}
		}
		return $global_thr;
	}

	public static function get_product_barcode( $product ) {
		if ( ! $product || ! is_object( $product ) ) {
			return '';
		}
		$custom = trim( (string) $product->get_meta( self::BARCODE_META, true ) );
		if ( '' !== $custom ) {
			return $custom;
		}
		if ( method_exists( $product, 'get_global_unique_id' ) ) {
			$gtin = trim( (string) $product->get_global_unique_id() );
			if ( '' !== $gtin ) {
				return $gtin;
			}
		}
		$sku = trim( (string) $product->get_sku() );
		if ( '' !== $sku ) {
			return $sku;
		}
		return 'RH-' . $product->get_id();
	}

	public static function format_product_row( $product ) {
		if ( ! $product || ! is_object( $product ) ) {
			return null;
		}
		$pid       = (int) $product->get_id();
		$is_var    = $product->is_type( 'variation' );
		$parent_id = $is_var ? (int) $product->get_parent_id() : 0;
		$img_id    = $product->get_image_id();
		if ( ! $img_id && $parent_id ) {
			$parent = wc_get_product( $parent_id );
			if ( $parent ) {
				$img_id = $parent->get_image_id();
			}
		}
		$thumb      = $img_id ? wp_get_attachment_image_url( $img_id, 'thumbnail' ) : '';
		$manage     = (bool) $product->managing_stock();
		$qty        = $manage ? (int) $product->get_stock_quantity() : null;
		$status     = (string) $product->get_stock_status();
		$thr        = self::low_stock_threshold( $product );
		$state_key  = 'instock';
		$state_lbl  = __( 'موجود', 'rasadkhaneh' );
		if ( ! $manage ) {
			if ( 'outofstock' === $status ) {
				$state_key = 'outofstock';
				$state_lbl = __( 'ناموجود', 'rasadkhaneh' );
			} else {
				$state_key = 'unmanaged';
				$state_lbl = __( 'نامحدود', 'rasadkhaneh' );
			}
		} elseif ( $qty <= 0 || 'outofstock' === $status ) {
			$state_key = 'outofstock';
			$state_lbl = __( 'ناموجود', 'rasadkhaneh' );
		} elseif ( $qty <= $thr ) {
			$state_key = 'low';
			$state_lbl = __( 'کم‌موجود', 'rasadkhaneh' );
		}

		$sku         = (string) $product->get_sku();
		$custom_code = trim( (string) $product->get_meta( self::BARCODE_META, true ) );
		$gtin        = method_exists( $product, 'get_global_unique_id' ) ? trim( (string) $product->get_global_unique_id() ) : '';
		$effective   = self::get_product_barcode( $product );

		$attrs_label = '';
		if ( $is_var ) {
			$attrs_label = wc_get_formatted_variation( $product, true, false, false );
		}

		$name = $product->get_name();
		if ( $is_var && $parent_id ) {
			$parent = wc_get_product( $parent_id );
			if ( $parent ) {
				$name = $parent->get_name();
			}
		}

		return array(
			'id'            => $pid,
			'parentId'      => $parent_id,
			'isVariation'   => $is_var,
			'name'          => (string) $name,
			'variantLabel'  => trim( str_replace( "\xC2\xA0", ' ', html_entity_decode( wp_strip_all_tags( (string) $attrs_label ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ),
			'sku'           => $sku,
			'gtin'          => $gtin,
			'customBarcode' => $custom_code,
			'barcode'       => $effective,
			'manageStock'   => $manage,
			'stockQty'      => $qty,
			'stockStatus'   => $status,
			'lowThreshold'  => $thr,
			'stateKey'      => $state_key,
			'stateLabel'    => $state_lbl,
			'price'         => (float) $product->get_price(),
			'priceHtml'     => trim( str_replace( "\xC2\xA0", ' ', html_entity_decode( wp_strip_all_tags( (string) wc_price( (float) $product->get_price() ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ),
			'thumb'         => $thumb ? (string) $thumb : '',
			'editUrl'       => get_edit_post_link( $parent_id ? $parent_id : $pid, 'raw' ),
		);
	}

	/**
	 * Fast lookup of a WooCommerce product or variation by barcode, GTIN, SKU, or ID.
	 *
	 * @param string $raw_code Scanned or typed code.
	 * @return WC_Product|null
	 */
	public static function find_product_by_code( $raw_code ) {
		global $wpdb;
		$code = self::normalize_code( $raw_code );
		if ( '' === $code ) {
			return null;
		}

		// 1. Check custom warehouse barcode, WC global_unique_id, and SKU in one fast query.
		$meta_keys = array( self::BARCODE_META, '_global_unique_id', '_sku' );
		$placeholders = implode( ',', array_fill( 0, count( $meta_keys ), '%s' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = $wpdb->prepare(
			"SELECT pm.post_id
			 FROM {$wpdb->postmeta} pm
			 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key IN ({$placeholders})
			   AND pm.meta_value = %s
			   AND p.post_type IN ('product_variation', 'product')
			   AND p.post_status IN ('publish', 'private', 'draft', 'pending')
			 ORDER BY FIELD(pm.meta_key, %s, %s, %s), FIELD(p.post_type, 'product_variation', 'product')
			 LIMIT 1",
			array_merge( $meta_keys, array( $code ), $meta_keys )
		);
		$found_id = (int) $wpdb->get_var( $sql );
		if ( $found_id > 0 ) {
			$p = wc_get_product( $found_id );
			if ( $p ) {
				return $p;
			}
		}

		// 2. Fallback: RH-<id> or #<id> or pure numeric ID.
		if ( preg_match( '/^(?:RH-|#)?(\d+)$/i', $code, $m ) ) {
			$pid = absint( $m[1] );
			if ( $pid > 0 ) {
				$p = wc_get_product( $pid );
				if ( $p && in_array( $p->get_status(), array( 'publish', 'private', 'draft', 'pending' ), true ) ) {
					return $p;
				}
			}
		}

		return null;
	}

	public function record_ledger( array $entry ) {
		global $wpdb;
		$this->ensure_table();

		$user      = wp_get_current_user();
		$user_id   = $user && $user->ID ? (int) $user->ID : 0;
		$user_name = $user && $user->display_name ? (string) $user->display_name : __( 'سیستم', 'rasadkhaneh' );

		$allowed_reasons = array( 'scan_in', 'scan_out', 'audit', 'manual', 'pack', 'restock', 'undo' );
		$reason          = sanitize_key( (string) ( $entry['reason'] ?? 'manual' ) );
		if ( ! in_array( $reason, $allowed_reasons, true ) ) {
			$reason = 'manual';
		}

		$wpdb->insert(
			self::table_name(),
			array(
				'product_id'   => absint( $entry['product_id'] ?? 0 ),
				'parent_id'    => absint( $entry['parent_id'] ?? 0 ),
				'product_name' => mb_substr( sanitize_text_field( (string) ( $entry['product_name'] ?? '' ) ), 0, 220 ),
				'sku'          => mb_substr( sanitize_text_field( (string) ( $entry['sku'] ?? '' ) ), 0, 120 ),
				'barcode'      => mb_substr( sanitize_text_field( (string) ( $entry['barcode'] ?? '' ) ), 0, 120 ),
				'old_qty'      => (int) ( $entry['old_qty'] ?? 0 ),
				'new_qty'      => (int) ( $entry['new_qty'] ?? 0 ),
				'delta'        => (int) ( $entry['delta'] ?? 0 ),
				'reason'       => $reason,
				'note'         => mb_substr( sanitize_text_field( (string) ( $entry['note'] ?? '' ) ), 0, 255 ),
				'order_id'     => absint( $entry['order_id'] ?? 0 ),
				'user_id'      => $user_id,
				'user_name'    => mb_substr( sanitize_text_field( $user_name ), 0, 120 ),
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		$insert_id = (int) $wpdb->insert_id;

		// Periodic pruning to keep table snappy.
		if ( $insert_id > 0 && 0 === ( $insert_id % 100 ) ) {
			$count = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table_name() );
			if ( $count > self::MAX_LEDGER_ROWS ) {
				$del = $count - self::MAX_LEDGER_ROWS;
				$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table_name() . ' ORDER BY id ASC LIMIT %d', $del ) );
			}
		}

		// Mirror to central Activity Log.
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$delta_val = (int) ( $entry['delta'] ?? 0 );
			$sign      = $delta_val > 0 ? '+' . $delta_val : (string) $delta_val;
			Rasadkhaneh_Activity_Log::record(
				array(
					'category'     => 'warehouse',
					'action'       => 'stock_' . $reason,
					'severity'     => ( (int) ( $entry['new_qty'] ?? 0 ) <= 0 ) ? 'warning' : 'success',
					'object_type'  => 'product',
					'object_id'    => absint( $entry['product_id'] ?? 0 ),
					'object_label' => (string) ( $entry['product_name'] ?? '' ),
					'summary'      => sprintf(
						__( 'تغییر موجودی «%1$s»: از %2$d به %3$d (%4$s)', 'rasadkhaneh' ),
						(string) ( $entry['product_name'] ?? '' ),
						(int) ( $entry['old_qty'] ?? 0 ),
						(int) ( $entry['new_qty'] ?? 0 ),
						$sign
					),
					'details'      => array(
						'sku'     => (string) ( $entry['sku'] ?? '' ),
						'barcode' => (string) ( $entry['barcode'] ?? '' ),
						'reason'  => $reason,
						'note'    => (string) ( $entry['note'] ?? '' ),
					),
				)
			);
		}

		return $insert_id;
	}

	/**
	 * Apply a stock change to a product/variation and log it in the ledger.
	 *
	 * @param WC_Product $product Product object.
	 * @param string     $op      'in' | 'out' | 'set'.
	 * @param int        $amount  Quantity amount.
	 * @param string     $reason  Ledger reason.
	 * @param string     $note    Optional note.
	 * @param int        $order_id Optional order ID.
	 * @return array
	 */
	public function apply_stock_change( $product, $op, $amount, $reason = 'manual', $note = '', $order_id = 0 ) {
		$was_managed = (bool) $product->managing_stock();
		$old_qty     = $was_managed ? (int) $product->get_stock_quantity() : 0;

		if ( 'in' === $op ) {
			$new_qty = $old_qty + max( 1, (int) $amount );
		} elseif ( 'out' === $op ) {
			$new_qty = max( 0, $old_qty - max( 1, (int) $amount ) );
		} else {
			$new_qty = max( 0, (int) $amount );
		}

		$product->set_manage_stock( true );
		$product->set_stock_quantity( $new_qty );
		$product->set_stock_status( $new_qty > 0 ? 'instock' : 'outofstock' );
		$product->save();

		$delta     = $new_qty - $old_qty;
		$row       = self::format_product_row( $product );
		$full_name = $row['name'] . ( $row['variantLabel'] ? ' — ' . $row['variantLabel'] : '' );

		$ledger_id = $this->record_ledger(
			array(
				'product_id'   => $row['id'],
				'parent_id'    => $row['parentId'],
				'product_name' => $full_name,
				'sku'          => $row['sku'],
				'barcode'      => $row['barcode'],
				'old_qty'      => $old_qty,
				'new_qty'      => $new_qty,
				'delta'        => $delta,
				'reason'       => $reason,
				'note'         => $note,
				'order_id'     => $order_id,
			)
		);

		return array(
			'product'  => $row,
			'oldQty'   => $old_qty,
			'newQty'   => $new_qty,
			'delta'    => $delta,
			'ledgerId' => $ledger_id,
		);
	}

	public function ajax_dashboard() {
		$this->verify();
		$this->ensure_table();
		global $wpdb;

		$page     = max( 1, absint( $_POST['page'] ?? 1 ) );
		$per_page = max( 10, min( 100, absint( $_POST['per_page'] ?? 30 ) ) );
		$search   = self::normalize_code( wp_unslash( $_POST['search'] ?? '' ) );
		$filter   = sanitize_key( (string) ( $_POST['filter'] ?? 'all' ) );
		$cat_id   = absint( $_POST['category'] ?? 0 );

		$global_thr = self::low_stock_threshold();

		// Collect all sellable leaf products (simple + variations, excluding variable parent containers).
		$parent_var_ids = $wpdb->get_col(
			"SELECT DISTINCT post_parent FROM {$wpdb->posts}
			 WHERE post_type = 'product_variation'
			   AND post_status IN ('publish','private')
			   AND post_parent > 0"
		);
		$parent_var_map = array_flip( array_map( 'intval', $parent_var_ids ) );

		$cat_post_ids = null;
		if ( $cat_id > 0 ) {
			$term_ids = get_term_children( $cat_id, 'product_cat' );
			if ( is_wp_error( $term_ids ) ) {
				$term_ids = array();
			}
			$term_ids[] = $cat_id;
			$obj_ids    = get_objects_in_term( $term_ids, 'product_cat' );
			$cat_post_ids = is_wp_error( $obj_ids ) ? array() : array_flip( array_map( 'intval', $obj_ids ) );
		}

		$raw_posts = $wpdb->get_results(
			"SELECT ID, post_parent, post_type, post_title
			 FROM {$wpdb->posts}
			 WHERE post_type IN ('product', 'product_variation')
			   AND post_status IN ('publish', 'private')
			 ORDER BY ID DESC
			 LIMIT 2500"
		);

		$leaf_ids = array();
		foreach ( $raw_posts as $rp ) {
			$id = (int) $rp->ID;
			if ( 'product' === $rp->post_type && isset( $parent_var_map[ $id ] ) ) {
				continue; // Skip variable container; variations are listed individually.
			}
			if ( null !== $cat_post_ids ) {
				$check_id = ( 'product_variation' === $rp->post_type && (int) $rp->post_parent > 0 ) ? (int) $rp->post_parent : $id;
				if ( ! isset( $cat_post_ids[ $check_id ] ) ) {
					continue;
				}
			}
			$leaf_ids[] = $id;
		}

		// Prime meta cache in one batch for speed.
		if ( ! empty( $leaf_ids ) ) {
			update_meta_cache( 'post', $leaf_ids );
		}

		$kpis = array(
			'totalSkus'     => 0,
			'totalUnits'    => 0,
			'lowStock'      => 0,
			'outOfStock'    => 0,
			'todayMovements' => (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM ' . self::table_name() . ' WHERE created_at >= %s',
					current_time( 'Y-m-d' ) . ' 00:00:00'
				)
			),
		);

		$matched_ids = array();
		$search_lc   = '' !== $search ? mb_strtolower( $search ) : '';

		foreach ( $leaf_ids as $pid ) {
			$manage = 'yes' === get_post_meta( $pid, '_manage_stock', true );
			$qty    = $manage ? (int) get_post_meta( $pid, '_stock', true ) : null;
			$status = (string) get_post_meta( $pid, '_stock_status', true );
			$p_thr  = get_post_meta( $pid, '_low_stock_amount', true );
			$thr    = ( '' !== $p_thr && is_numeric( $p_thr ) ) ? (int) $p_thr : $global_thr;

			$kpis['totalSkus']++;
			if ( $manage && $qty > 0 ) {
				$kpis['totalUnits'] += $qty;
			}
			$state_key = 'instock';
			if ( ! $manage ) {
				$state_key = ( 'outofstock' === $status ) ? 'outofstock' : 'unmanaged';
			} elseif ( $qty <= 0 || 'outofstock' === $status ) {
				$state_key = 'outofstock';
			} elseif ( $qty <= $thr ) {
				$state_key = 'low';
			}

			if ( 'outofstock' === $state_key ) {
				$kpis['outOfStock']++;
			} elseif ( 'low' === $state_key ) {
				$kpis['lowStock']++;
			}

			if ( 'all' !== $filter && $filter !== $state_key ) {
				continue;
			}

			if ( '' !== $search_lc ) {
				$sku   = mb_strtolower( (string) get_post_meta( $pid, '_sku', true ) );
				$bcode = mb_strtolower( (string) get_post_meta( $pid, self::BARCODE_META, true ) );
				$gtin  = mb_strtolower( (string) get_post_meta( $pid, '_global_unique_id', true ) );
				$title = mb_strtolower( (string) get_the_title( $pid ) );
				$id_s  = (string) $pid;
				if ( false === mb_strpos( $title, $search_lc )
					&& false === mb_strpos( $sku, $search_lc )
					&& false === mb_strpos( $bcode, $search_lc )
					&& false === mb_strpos( $gtin, $search_lc )
					&& $id_s !== $search_lc
					&& ( 'rh-' . $id_s ) !== $search_lc ) {
					continue;
				}
			}

			$matched_ids[] = $pid;
		}

		$total      = count( $matched_ids );
		$total_pg   = max( 1, (int) ceil( $total / $per_page ) );
		$page       = min( $page, $total_pg );
		$slice_ids  = array_slice( $matched_ids, ( $page - 1 ) * $per_page, $per_page );
		$rows       = array();

		foreach ( $slice_ids as $pid ) {
			$p = wc_get_product( $pid );
			if ( $p ) {
				$rows[] = self::format_product_row( $p );
			}
		}

		// Categories list for filter dropdown.
		$cats = array();
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'number'     => 100,
			)
		);
		if ( ! is_wp_error( $terms ) && is_array( $terms ) ) {
			foreach ( $terms as $t ) {
				$cats[] = array(
					'id'   => (int) $t->term_id,
					'name' => (string) $t->name,
				);
			}
		}

		wp_send_json_success(
			array(
				'kpis'       => $kpis,
				'rows'       => $rows,
				'total'      => $total,
				'page'       => $page,
				'perPage'    => $per_page,
				'totalPages' => $total_pg,
				'categories' => $cats,
				'threshold'  => $global_thr,
			)
		);
	}

	public function ajax_scan() {
		$this->verify();

		$code   = self::normalize_code( wp_unslash( $_POST['code'] ?? '' ) );
		$mode   = sanitize_key( (string) ( $_POST['mode'] ?? 'lookup' ) ); // lookup | in | out | set
		$amount = max( 0, absint( $_POST['amount'] ?? 1 ) );
		$note   = sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) );

		if ( '' === $code ) {
			wp_send_json_error( array( 'message' => __( 'کد یا بارکدی وارد نشده است.', 'rasadkhaneh' ) ), 400 );
		}

		$product = self::find_product_by_code( $code );
		if ( ! $product ) {
			wp_send_json_error(
				array(
					'code'    => 'not_found',
					'message' => sprintf( __( 'محصولی با بارکد یا شناسه «%s» یافت نشد.', 'rasadkhaneh' ), $code ),
				),
				404
			);
		}

		// If a variable parent product is scanned directly, return its variations so user can pick.
		if ( $product->is_type( 'variable' ) ) {
			$vars = array();
			foreach ( $product->get_children() as $vid ) {
				$vp = wc_get_product( $vid );
				if ( $vp ) {
					$vars[] = self::format_product_row( $vp );
				}
			}
			wp_send_json_success(
				array(
					'mode'       => 'pick_variation',
					'parentName' => (string) $product->get_name(),
					'variations' => $vars,
					'message'    => __( 'این کالا متغیر است؛ لطفاً یکی از متغیرها را انتخاب یا بارکد اختصاصی آن را اسکن کنید.', 'rasadkhaneh' ),
				)
			);
		}

		if ( 'lookup' === $mode ) {
			$row = self::format_product_row( $product );
			wp_send_json_success(
				array(
					'mode'    => 'lookup',
					'product' => $row,
					'oldQty'  => $row['stockQty'],
					'newQty'  => $row['stockQty'],
					'delta'   => 0,
					'message' => sprintf( __( 'محصول «%s» شناسایی شد.', 'rasadkhaneh' ), $row['name'] ),
				)
			);
		}

		$reason_map = array(
			'in'  => 'scan_in',
			'out' => 'scan_out',
			'set' => 'audit',
		);
		$op     = in_array( $mode, array( 'in', 'out', 'set' ), true ) ? $mode : 'in';
		$reason = $reason_map[ $op ];
		if ( 'set' !== $op && $amount < 1 ) {
			$amount = 1;
		}

		$result = $this->apply_stock_change( $product, $op, $amount, $reason, $note );
		$msg    = 'in' === $op
			? sprintf( __( 'ورود کالا ثبت شد: %1$s (%2$d ← %3$d)', 'rasadkhaneh' ), $result['product']['name'], $result['oldQty'], $result['newQty'] )
			: ( 'out' === $op
				? sprintf( __( 'خروج کالا ثبت شد: %1$s (%2$d ← %3$d)', 'rasadkhaneh' ), $result['product']['name'], $result['oldQty'], $result['newQty'] )
				: sprintf( __( 'موجودی انبارگردانی ثبت شد: %1$s (%2$d)', 'rasadkhaneh' ), $result['product']['name'], $result['newQty'] ) );

		$result['mode']    = $op;
		$result['message'] = $msg;
		wp_send_json_success( $result );
	}

	public function ajax_adjust() {
		$this->verify();

		$pid    = absint( $_POST['product_id'] ?? 0 );
		$op     = sanitize_key( (string) ( $_POST['op'] ?? 'set' ) ); // in | out | set
		$amount = max( 0, absint( $_POST['amount'] ?? 0 ) );
		$reason = sanitize_key( (string) ( $_POST['reason'] ?? 'manual' ) );
		$note   = sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) );

		$product = $pid ? wc_get_product( $pid ) : null;
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'محصول یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		if ( ! in_array( $op, array( 'in', 'out', 'set' ), true ) ) {
			$op = 'set';
		}

		$result            = $this->apply_stock_change( $product, $op, $amount, $reason, $note );
		$result['message'] = __( 'موجودی با موفقیت به‌روزرسانی شد.', 'rasadkhaneh' );
		wp_send_json_success( $result );
	}

	public function ajax_set_barcode() {
		$this->verify();

		$pid     = absint( $_POST['product_id'] ?? 0 );
		$barcode = self::normalize_code( wp_unslash( $_POST['barcode'] ?? '' ) );

		$product = $pid ? wc_get_product( $pid ) : null;
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'محصول یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		if ( '' !== $barcode ) {
			$existing = self::find_product_by_code( $barcode );
			if ( $existing && (int) $existing->get_id() !== $pid ) {
				wp_send_json_error(
					array(
						'message' => sprintf(
							__( 'این بارکد قبلاً برای «%s» ثبت شده است.', 'rasadkhaneh' ),
							$existing->get_name()
						),
					),
					409
				);
			}
			$product->update_meta_data( self::BARCODE_META, $barcode );
		} else {
			$product->delete_meta_data( self::BARCODE_META );
		}
		$product->save();

		wp_send_json_success(
			array(
				'product' => self::format_product_row( $product ),
				'message' => __( 'بارکد اختصاصی کالا ذخیره شد.', 'rasadkhaneh' ),
			)
		);
	}

	public static function reason_labels() {
		return array(
			'scan_in'  => __( 'اسکن ورود', 'rasadkhaneh' ),
			'scan_out' => __( 'اسکن خروج', 'rasadkhaneh' ),
			'audit'    => __( 'انبارگردانی', 'rasadkhaneh' ),
			'manual'   => __( 'ویرایش دستی', 'rasadkhaneh' ),
			'pack'     => __( 'بسته‌بندی سفارش', 'rasadkhaneh' ),
			'restock'  => __( 'شارژ مجدد', 'rasadkhaneh' ),
			'undo'     => __( 'بازگشت عملیات', 'rasadkhaneh' ),
		);
	}

	public function ajax_ledger() {
		$this->verify();
		$this->ensure_table();
		global $wpdb;

		$page     = max( 1, absint( $_POST['page'] ?? 1 ) );
		$per_page = max( 10, min( 100, absint( $_POST['per_page'] ?? 30 ) ) );
		$reason   = sanitize_key( (string) ( $_POST['reason'] ?? '' ) );
		$search   = self::normalize_code( wp_unslash( $_POST['search'] ?? '' ) );

		$where  = array( '1=1' );
		$params = array();
		if ( '' !== $reason && 'all' !== $reason ) {
			$where[]  = 'reason = %s';
			$params[] = $reason;
		}
		if ( '' !== $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(product_name LIKE %s OR sku LIKE %s OR barcode LIKE %s OR note LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );
		$table     = self::table_name();

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
		$total     = (int) ( ! empty( $params ) ? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : $wpdb->get_var( $count_sql ) );
		$total_pg  = max( 1, (int) ceil( $total / $per_page ) );
		$page      = min( $page, $total_pg );
		$offset    = ( $page - 1 ) * $per_page;

		$list_sql    = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d";
		$list_params = array_merge( $params, array( $per_page, $offset ) );
		$items       = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_params ), ARRAY_A );

		$labels = self::reason_labels();
		$rows   = array();
		foreach ( $items as $it ) {
			$ts = strtotime( (string) $it['created_at'] );
			$date_fa = ( class_exists( 'Rasadkhaneh_Date' ) && $ts )
				? Rasadkhaneh_Date::format( 'Y/m/d H:i', $ts )
				: (string) $it['created_at'];

			$rows[] = array(
				'id'          => (int) $it['id'],
				'productId'   => (int) $it['product_id'],
				'productName' => (string) $it['product_name'],
				'sku'         => (string) $it['sku'],
				'barcode'     => (string) $it['barcode'],
				'oldQty'      => (int) $it['old_qty'],
				'newQty'      => (int) $it['new_qty'],
				'delta'       => (int) $it['delta'],
				'reason'      => (string) $it['reason'],
				'reasonLabel' => $labels[ $it['reason'] ] ?? (string) $it['reason'],
				'note'        => (string) $it['note'],
				'orderId'     => (int) $it['order_id'],
				'userName'    => (string) $it['user_name'],
				'dateFa'      => $date_fa,
			);
		}

		wp_send_json_success(
			array(
				'rows'       => $rows,
				'total'      => $total,
				'page'       => $page,
				'totalPages' => $total_pg,
			)
		);
	}

	public function ajax_ledger_csv() {
		$this->verify();
		$this->ensure_table();
		global $wpdb;

		$table  = self::table_name();
		$items  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 1000", ARRAY_A );
		$labels = self::reason_labels();

		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="rasadkhaneh-stock-ledger-' . gmdate( 'Y-m-d' ) . '.csv"' );
		echo "\xEF\xBB\xBF";

		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'شناسه', 'محصول', 'SKU', 'بارکد', 'موجودی قبلی', 'موجودی جدید', 'تغییر', 'نوع عملیات', 'توضیح', 'کاربر', 'تاریخ' ) );
		foreach ( $items as $it ) {
			fputcsv(
				$out,
				array(
					$it['id'],
					$it['product_name'],
					$it['sku'],
					$it['barcode'],
					$it['old_qty'],
					$it['new_qty'],
					$it['delta'],
					$labels[ $it['reason'] ] ?? $it['reason'],
					$it['note'],
					$it['user_name'],
					$it['created_at'],
				)
			);
		}
		fclose( $out );
		exit;
	}

	private function format_pack_order_payload( $order ) {
		if ( ! $order || ! is_a( $order, 'WC_Order' ) ) {
			return null;
		}
		$saved_state = $order->get_meta( self::PACKED_META, true );
		$saved_map   = is_array( $saved_state ) && isset( $saved_state['items'] ) && is_array( $saved_state['items'] )
			? $saved_state['items']
			: array();

		$items     = array();
		$total_req = 0;
		$total_pck = 0;

		foreach ( $order->get_items( 'line_item' ) as $item_id => $item ) {
			$req = max( 1, (int) $item->get_quantity() );
			$pid = (int) $item->get_variation_id();
			if ( $pid <= 0 ) {
				$pid = (int) $item->get_product_id();
			}
			$product = $item->get_product();
			$barcode = $product ? self::get_product_barcode( $product ) : ( 'RH-' . $pid );
			$sku     = $product ? (string) $product->get_sku() : '';
			$gtin    = ( $product && method_exists( $product, 'get_global_unique_id' ) ) ? trim( (string) $product->get_global_unique_id() ) : '';
			$custom  = $product ? trim( (string) $product->get_meta( self::BARCODE_META, true ) ) : '';
			$thumb   = '';
			if ( $product ) {
				$img_id = $product->get_image_id();
				if ( ! $img_id && $product->get_parent_id() ) {
					$par = wc_get_product( $product->get_parent_id() );
					if ( $par ) {
						$img_id = $par->get_image_id();
					}
				}
				if ( $img_id ) {
					$thumb = (string) wp_get_attachment_image_url( $img_id, 'thumbnail' );
				}
			}

			$packed = isset( $saved_map[ $item_id ] ) ? max( 0, min( $req, (int) $saved_map[ $item_id ] ) ) : 0;
			$total_req += $req;
			$total_pck += $packed;

			$codes = array_values(
				array_unique(
					array_filter(
						array(
							strtolower( self::normalize_code( $barcode ) ),
							strtolower( self::normalize_code( $sku ) ),
							strtolower( self::normalize_code( $gtin ) ),
							strtolower( self::normalize_code( $custom ) ),
							(string) $pid,
							'rh-' . $pid,
						)
					)
				)
			);

			$items[] = array(
				'itemId'    => (int) $item_id,
				'productId' => $pid,
				'name'      => (string) $item->get_name(),
				'barcode'   => $barcode,
				'sku'       => $sku,
				'codes'     => $codes,
				'thumb'     => $thumb,
				'required'  => $req,
				'packed'    => $packed,
			);
		}

		$tracking_code = trim( (string) $order->get_meta( '_rasadkhaneh_tracking_code', true ) );
		if ( '' === $tracking_code ) {
			$tracking_code = trim( (string) $order->get_meta( '_tracking_code', true ) );
		}
		$packed_at = (string) $order->get_meta( '_rasadkhaneh_packed_at', true );
		$packed_by = (string) $order->get_meta( '_rasadkhaneh_packed_by', true );
		$customer  = trim( $order->get_formatted_shipping_full_name() ?: $order->get_formatted_billing_full_name() );
		$city      = $order->get_shipping_city() ?: $order->get_billing_city();

		return array(
			'id'           => (int) $order->get_id(),
			'number'       => (string) $order->get_order_number(),
			'status'       => (string) $order->get_status(),
			'statusLabel'  => wc_get_order_status_name( $order->get_status() ),
			'customer'     => $customer ?: __( 'مشتری', 'rasadkhaneh' ),
			'city'         => (string) $city,
			'phone'        => (string) $order->get_billing_phone(),
			'totalReq'     => $total_req,
			'totalPacked'  => $total_pck,
			'isVerified'   => '' !== $packed_at && $total_req > 0 && $total_pck >= $total_req,
			'packedAt'     => $packed_at,
			'packedBy'     => $packed_by,
			'trackingCode' => $tracking_code,
			'items'        => $items,
		);
	}

	public function ajax_pack_queue() {
		$this->verify();

		$search = self::normalize_code( wp_unslash( $_POST['search'] ?? '' ) );
		$args   = array(
			'status'  => array( 'wc-processing', 'wc-on-hold' ),
			'limit'   => 40,
			'orderby' => 'date',
			'order'   => 'DESC',
		);

		$orders = wc_get_orders( $args );
		$rows   = array();
		$s_lc   = '' !== $search ? mb_strtolower( ltrim( $search, '#' ) ) : '';

		foreach ( $orders as $order ) {
			if ( ! is_a( $order, 'WC_Order' ) ) {
				continue;
			}
			$payload = $this->format_pack_order_payload( $order );
			if ( ! $payload ) {
				continue;
			}
			if ( '' !== $s_lc ) {
				$hay = mb_strtolower( $payload['id'] . ' ' . $payload['number'] . ' ' . $payload['customer'] . ' ' . $payload['city'] . ' ' . $payload['phone'] );
				if ( false === mb_strpos( $hay, $s_lc ) ) {
					continue;
				}
			}
			$rows[] = array(
				'id'           => $payload['id'],
				'number'       => $payload['number'],
				'customer'     => $payload['customer'],
				'city'         => $payload['city'],
				'statusLabel'  => $payload['statusLabel'],
				'totalReq'     => $payload['totalReq'],
				'totalPacked'  => $payload['totalPacked'],
				'isVerified'   => $payload['isVerified'],
				'trackingCode' => $payload['trackingCode'],
			);
		}

		wp_send_json_success( array( 'orders' => $rows ) );
	}

	public function ajax_pack_order() {
		$this->verify();

		$raw = self::normalize_code( wp_unslash( $_POST['order_id'] ?? '' ) );
		$oid = absint( ltrim( $raw, '#' ) );
		if ( $oid <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'شماره سفارش معتبر نیست.', 'rasadkhaneh' ) ), 400 );
		}
		$order = wc_get_order( $oid );
		if ( ! $order ) {
			wp_send_json_error( array( 'message' => sprintf( __( 'سفارش #%d یافت نشد.', 'rasadkhaneh' ), $oid ) ), 404 );
		}

		wp_send_json_success( array( 'order' => $this->format_pack_order_payload( $order ) ) );
	}

	public function ajax_pack_save() {
		$this->verify();

		$oid       = absint( $_POST['order_id'] ?? 0 );
		$raw_items = wp_unslash( $_POST['items'] ?? '{}' );
		$finalize  = ! empty( $_POST['finalize'] );

		$order = $oid ? wc_get_order( $oid ) : null;
		if ( ! $order ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		$decoded = is_string( $raw_items ) ? json_decode( $raw_items, true ) : ( is_array( $raw_items ) ? $raw_items : array() );
		if ( ! is_array( $decoded ) ) {
			$decoded = array();
		}

		$clean_map = array();
		$all_done  = true;
		$total_req = 0;
		foreach ( $order->get_items( 'line_item' ) as $item_id => $item ) {
			$req  = max( 1, (int) $item->get_quantity() );
			$pck  = isset( $decoded[ $item_id ] ) ? max( 0, min( $req, (int) $decoded[ $item_id ] ) ) : 0;
			$clean_map[ $item_id ] = $pck;
			$total_req += $req;
			if ( $pck < $req ) {
				$all_done = false;
			}
		}

		$user      = wp_get_current_user();
		$user_name = $user && $user->display_name ? (string) $user->display_name : __( 'انباردار', 'rasadkhaneh' );

		$order->update_meta_data(
			self::PACKED_META,
			array(
				'items'      => $clean_map,
				'updated_at' => current_time( 'mysql' ),
				'user'       => $user_name,
			)
		);

		$msg = __( 'پیشرفت بسته‌بندی ذخیره شد.', 'rasadkhaneh' );
		if ( $finalize && $all_done && $total_req > 0 ) {
			$now = current_time( 'mysql' );
			$order->update_meta_data( '_rasadkhaneh_packed_at', $now );
			$order->update_meta_data( '_rasadkhaneh_packed_by', $user_name );
			$order->add_order_note(
				sprintf( __( 'بسته‌بندی سفارش در میز انبار رصدخانه (%1$d قلم) توسط %2$s کنترل و تایید شد.', 'rasadkhaneh' ), $total_req, $user_name )
			);
			if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
				Rasadkhaneh_Activity_Log::record(
					array(
						'category'     => 'warehouse',
						'action'       => 'order_packed',
						'severity'     => 'success',
						'object_type'  => 'order',
						'object_id'    => $oid,
						'object_label' => '#' . $order->get_order_number(),
						'summary'      => sprintf( __( 'تایید نهایی بسته‌بندی سفارش #%1$s (%2$d قلم)', 'rasadkhaneh' ), $order->get_order_number(), $total_req ),
					)
				);
			}
			$msg = sprintf( __( 'بسته‌بندی سفارش #%s با موفقیت تایید شد ✓', 'rasadkhaneh' ), $order->get_order_number() );
		}
		$order->save();

		wp_send_json_success(
			array(
				'order'   => $this->format_pack_order_payload( $order ),
				'message' => $msg,
			)
		);
	}

	public function ajax_batch_audit() {
		$this->verify();

		$raw  = wp_unslash( $_POST['entries'] ?? '[]' );
		$note = sanitize_text_field( wp_unslash( $_POST['note'] ?? '' ) );
		if ( '' === $note ) {
			$note = __( 'انبارگردانی دسته‌ای', 'rasadkhaneh' );
		}

		$entries = is_string( $raw ) ? json_decode( $raw, true ) : ( is_array( $raw ) ? $raw : array() );
		if ( ! is_array( $entries ) || empty( $entries ) ) {
			wp_send_json_error( array( 'message' => __( 'موردی برای ثبت انبارگردانی ارسال نشده است.', 'rasadkhaneh' ) ), 400 );
		}

		$updated = 0;
		$errors  = array();
		foreach ( array_slice( $entries, 0, 200 ) as $ent ) {
			$pid = absint( $ent['product_id'] ?? 0 );
			$qty = max( 0, absint( $ent['qty'] ?? 0 ) );
			if ( $pid <= 0 ) {
				continue;
			}
			$product = wc_get_product( $pid );
			if ( ! $product ) {
				$errors[] = $pid;
				continue;
			}
			$this->apply_stock_change( $product, 'set', $qty, 'audit', $note );
			$updated++;
		}

		wp_send_json_success(
			array(
				'updated' => $updated,
				'errors'  => $errors,
				'message' => sprintf( __( 'انبارگردانی %d کالا با موفقیت ثبت شد ✓', 'rasadkhaneh' ), $updated ),
			)
		);
	}
}
