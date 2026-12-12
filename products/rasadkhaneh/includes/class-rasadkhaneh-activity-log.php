<?php
/**
 * Audit & Activity Log for Rasadkhaneh.
 * Records every staff action with actor, role, category, before/after details, and IP.
 * Accessible exclusively to users with 'rh_manage_settings' (Administrators, Shop Managers with settings access, etc.).
 *
 * @package Rasadkhaneh
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rasadkhaneh_Activity_Log {

	private static $instance = null;
	const DB_VERSION         = '1';
	const OPTION_DB_VER      = 'rasadkhaneh_activity_log_db_ver';
	const MAX_ROWS           = 5000;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_ajax_rasadkhaneh_get_activity_logs', array( $this, 'ajax_get_logs' ) );
		add_action( 'wp_ajax_rasadkhaneh_export_activity_logs_csv', array( $this, 'ajax_export_csv' ) );
		add_action( 'wp_ajax_rasadkhaneh_clear_activity_logs', array( $this, 'ajax_clear_logs' ) );
	}

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'rasadkhaneh_activity_logs';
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
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_name varchar(120) NOT NULL DEFAULT '',
			user_role varchar(120) NOT NULL DEFAULT '',
			category varchar(32) NOT NULL DEFAULT 'orders',
			action varchar(64) NOT NULL DEFAULT '',
			severity varchar(16) NOT NULL DEFAULT 'info',
			object_type varchar(32) NOT NULL DEFAULT '',
			object_id bigint(20) unsigned NOT NULL DEFAULT 0,
			object_label varchar(160) NOT NULL DEFAULT '',
			summary text NOT NULL,
			details_json longtext NOT NULL,
			ip_address varchar(64) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY category (category),
			KEY user_id (user_id),
			KEY severity (severity),
			KEY object_lookup (object_type, object_id),
			KEY created_at (created_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		ob_start();
		dbDelta( $sql );
		ob_end_clean();
		update_option( self::OPTION_DB_VER, self::DB_VERSION, false );
	}

	public static function categories() {
		return array(
			'orders'    => __( 'سفارش‌ها', 'rasadkhaneh' ),
			'shipments' => __( 'مرسوله و چاپ', 'rasadkhaneh' ),
			'receipts'  => __( 'فیش واریزی', 'rasadkhaneh' ),
			'products'  => __( 'محصولات', 'rasadkhaneh' ),
			'warehouse' => __( 'انبار و موجودی', 'rasadkhaneh' ),
			'customers' => __( 'مشتریان', 'rasadkhaneh' ),
			'messages'  => __( 'پیام‌رسان و پیامک', 'rasadkhaneh' ),
			'print'     => __( 'استودیو چاپ', 'rasadkhaneh' ),
			'settings'  => __( 'تنظیمات', 'rasadkhaneh' ),
			'roles'     => __( 'سطوح دسترسی', 'rasadkhaneh' ),
		);
	}

	private static function client_ip() {
		$candidates = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
		foreach ( $candidates as $key ) {
			if ( ! empty( $_SERVER[ $key ] ) ) {
				$raw = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
				$ip  = trim( explode( ',', $raw )[0] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}
		return '';
	}

	private static function current_actor_info() {
		$user = wp_get_current_user();
		if ( ! $user || ! $user->ID ) {
			return array(
				'id'   => 0,
				'name' => __( 'سیستم', 'rasadkhaneh' ),
				'role' => __( 'خودکار', 'rasadkhaneh' ),
			);
		}
		$uid = (int) $user->ID;
		$fn  = trim( (string) get_user_meta( $uid, 'first_name', true ) );
		$ln  = trim( (string) get_user_meta( $uid, 'last_name', true ) );
		$full = trim( $fn . ' ' . $ln );
		$name = '' !== $full ? $full : ( $user->display_name ?: $user->user_login );

		$role_label = __( 'کاربر پنل', 'rasadkhaneh' );
		$roles_arr  = is_array( $user->roles ) ? array_values( $user->roles ) : array();
		$primary    = $roles_arr[0] ?? '';
		if ( '' !== $primary && function_exists( 'wp_roles' ) && isset( wp_roles()->role_names[ $primary ] ) ) {
			$role_label = translate_user_role( wp_roles()->role_names[ $primary ] );
		}

		return array(
			'id'   => $uid,
			'name' => $name,
			'role' => $role_label,
		);
	}

	/**
	 * Static convenience wrapper to record an audit log entry.
	 *
	 * @param array $data Log payload.
	 * @return int Inserted row ID.
	 */
	public static function record( array $data ) {
		try {
			return self::instance()->log( $data );
		} catch ( \Throwable $e ) {
			return 0;
		}
	}

	public function log( array $data ) {
		global $wpdb;
		$this->ensure_table();

		$actor = self::current_actor_info();
		$cat   = sanitize_key( (string) ( $data['category'] ?? 'orders' ) );
		$cats  = self::categories();
		if ( ! isset( $cats[ $cat ] ) ) {
			$cat = 'orders';
		}

		$sev = sanitize_key( (string) ( $data['severity'] ?? 'info' ) );
		if ( ! in_array( $sev, array( 'info', 'success', 'warning', 'danger' ), true ) ) {
			$sev = 'info';
		}

		$details = $data['details'] ?? array();
		if ( ! is_array( $details ) ) {
			$details = array();
		}

		$inserted = $wpdb->insert(
			self::table_name(),
			array(
				'user_id'      => isset( $data['user_id'] ) ? absint( $data['user_id'] ) : $actor['id'],
				'user_name'    => sanitize_text_field( (string) ( $data['user_name'] ?? $actor['name'] ) ),
				'user_role'    => sanitize_text_field( (string) ( $data['user_role'] ?? $actor['role'] ) ),
				'category'     => $cat,
				'action'       => sanitize_key( (string) ( $data['action'] ?? 'action' ) ),
				'severity'     => $sev,
				'object_type'  => sanitize_key( (string) ( $data['object_type'] ?? '' ) ),
				'object_id'    => absint( $data['object_id'] ?? 0 ),
				'object_label' => sanitize_text_field( (string) ( $data['object_label'] ?? '' ) ),
				'summary'      => sanitize_text_field( (string) ( $data['summary'] ?? '' ) ),
				'details_json' => wp_json_encode( $details, JSON_UNESCAPED_UNICODE ),
				'ip_address'   => self::client_ip(),
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		$id = $inserted ? (int) $wpdb->insert_id : 0;
		$this->prune_old_rows();
		return $id;
	}

	private function prune_old_rows() {
		global $wpdb;
		$table = self::table_name();
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $count <= self::MAX_ROWS + 100 ) {
			return;
		}
		$cutoff = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} ORDER BY id DESC LIMIT 1 OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				self::MAX_ROWS - 1
			)
		);
		if ( $cutoff ) {
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$table} WHERE id < %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					(int) $cutoff
				)
			);
		}
	}

	private function verify_admin() {
		$allowed = class_exists( 'Rasadkhaneh_Roles' )
			? Rasadkhaneh_Roles::can( 'rh_manage_settings' )
			: current_user_can( 'manage_options' );
		if ( ! $allowed ) {
			wp_send_json_error( array( 'message' => __( 'شما دسترسی لازم برای مشاهده گزارش فعالیت‌ها را ندارید.', 'rasadkhaneh' ) ), 403 );
		}
		check_ajax_referer( 'rasadkhaneh_admin', 'nonce' );
	}

	private function build_where( array $args ) {
		global $wpdb;
		$where  = array( '1=1' );
		$params = array();

		$category = sanitize_key( (string) ( $args['category'] ?? '' ) );
		if ( '' !== $category && 'all' !== $category ) {
			$where[]  = 'category = %s';
			$params[] = $category;
		}

		$severity = sanitize_key( (string) ( $args['severity'] ?? '' ) );
		if ( '' !== $severity && 'all' !== $severity ) {
			$where[]  = 'severity = %s';
			$params[] = $severity;
		}

		$user_id = isset( $args['user_id'] ) && '' !== (string) $args['user_id'] ? absint( $args['user_id'] ) : -1;
		if ( $user_id > 0 ) {
			$where[]  = 'user_id = %d';
			$params[] = $user_id;
		}

		$days = sanitize_key( (string) ( $args['days'] ?? 'all' ) );
		if ( 'today' === $days ) {
			$where[]  = 'created_at >= %s';
			$params[] = wp_date( 'Y-m-d 00:00:00' );
		} elseif ( in_array( $days, array( '7', '30', '90' ), true ) ) {
			$since    = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( (int) $days * DAY_IN_SECONDS ) );
			$where[]  = 'created_at >= %s';
			$params[] = $since;
		}

		$search = trim( sanitize_text_field( (string) ( $args['search'] ?? '' ) ) );
		if ( '' !== $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(summary LIKE %s OR user_name LIKE %s OR object_label LIKE %s OR ip_address LIKE %s OR details_json LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		return array( implode( ' AND ', $where ), $params );
	}

	private function format_jalali_datetime( $mysql_dt ) {
		$ts = strtotime( (string) $mysql_dt );
		if ( ! $ts ) {
			return array(
				'date' => (string) $mysql_dt,
				'time' => '',
				'rel'  => '',
			);
		}
		$date_str = class_exists( 'Rasadkhaneh_Date' ) && method_exists( 'Rasadkhaneh_Date', 'format' )
			? Rasadkhaneh_Date::format( $ts, 'date', true )
			: wp_date( 'Y/m/d', $ts );
		$time_str = wp_date( 'H:i', $ts );

		$diff = max( 0, current_time( 'timestamp' ) - $ts );
		if ( $diff < 60 ) {
			$rel = __( 'لحظاتی پیش', 'rasadkhaneh' );
		} elseif ( $diff < 3600 ) {
			$rel = sprintf( __( '%d دقیقه پیش', 'rasadkhaneh' ), (int) floor( $diff / 60 ) );
		} elseif ( $diff < 86400 ) {
			$rel = sprintf( __( '%d ساعت پیش', 'rasadkhaneh' ), (int) floor( $diff / 3600 ) );
		} else {
			$rel = sprintf( __( '%d روز پیش', 'rasadkhaneh' ), (int) floor( $diff / 86400 ) );
		}

		return array(
			'date' => $date_str,
			'time' => $time_str,
			'rel'  => $rel,
		);
	}

	public function query( array $args = array() ) {
		global $wpdb;
		$this->ensure_table();
		$table = self::table_name();

		$page     = max( 1, absint( $args['page'] ?? 1 ) );
		$per_page = min( 100, max( 10, absint( $args['per_page'] ?? 25 ) ) );
		$offset   = ( $page - 1 ) * $per_page;

		list( $where_sql, $params ) = $this->build_where( $args );

		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
		$total     = (int) ( ! empty( $params ) ? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : $wpdb->get_var( $count_sql ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		$list_sql    = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d";
		$list_params = array_merge( $params, array( $per_page, $offset ) );
		$rows        = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_params ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		$cats  = self::categories();
		$items = array();
		foreach ( (array) $rows as $r ) {
			$dt      = $this->format_jalali_datetime( $r['created_at'] ?? '' );
			$details = json_decode( (string) ( $r['details_json'] ?? '' ), true );
			$uname   = (string) ( $r['user_name'] ?? '' );
			$initial = '' !== $uname
				? ( function_exists( 'mb_substr' ) ? mb_substr( $uname, 0, 1 ) : preg_replace( '/^(.).*$/us', '$1', $uname ) )
				: 'ک';

			$items[] = array(
				'id'            => (int) $r['id'],
				'userId'        => (int) $r['user_id'],
				'userName'      => $uname,
				'userInitial'   => $initial,
				'userRole'      => (string) ( $r['user_role'] ?? '' ),
				'category'      => (string) ( $r['category'] ?? 'orders' ),
				'categoryLabel' => $cats[ $r['category'] ] ?? (string) $r['category'],
				'action'        => (string) ( $r['action'] ?? '' ),
				'severity'      => (string) ( $r['severity'] ?? 'info' ),
				'objectType'    => (string) ( $r['object_type'] ?? '' ),
				'objectId'      => (int) ( $r['object_id'] ?? 0 ),
				'objectLabel'   => (string) ( $r['object_label'] ?? '' ),
				'summary'       => (string) ( $r['summary'] ?? '' ),
				'details'       => is_array( $details ) ? $details : array(),
				'ip'            => (string) ( $r['ip_address'] ?? '' ),
				'date'          => $dt['date'],
				'time'          => $dt['time'],
				'rel'           => $dt['rel'],
				'createdAt'     => (string) ( $r['created_at'] ?? '' ),
			);
		}

		$today_start    = wp_date( 'Y-m-d 00:00:00' );
		$today_count    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE created_at >= %s", $today_start ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$active_users   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM {$table} WHERE created_at >= %s AND user_id > 0", $today_start ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sensitive_cnt  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE created_at >= %s AND severity IN ('warning','danger')", $today_start ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_all      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$actors_rows = $wpdb->get_results( "SELECT user_id, MAX(user_name) AS user_name, MAX(user_role) AS user_role FROM {$table} WHERE user_id > 0 GROUP BY user_id ORDER BY user_name ASC LIMIT 80", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$actors      = array();
		foreach ( (array) $actors_rows as $ar ) {
			$actors[] = array(
				'id'   => (int) $ar['user_id'],
				'name' => (string) $ar['user_name'],
				'role' => (string) $ar['user_role'],
			);
		}

		return array(
			'items'      => $items,
			'total'      => $total,
			'page'       => $page,
			'perPage'    => $per_page,
			'totalPages' => max( 1, (int) ceil( $total / $per_page ) ),
			'categories' => $cats,
			'actors'     => $actors,
			'stats'      => array(
				'today'     => $today_count,
				'actors'    => $active_users,
				'sensitive' => $sensitive_cnt,
				'totalAll'  => $total_all,
			),
		);
	}

	public function ajax_get_logs() {
		$this->verify_admin();
		$data = $this->query(
			array(
				'page'     => absint( $_POST['page'] ?? 1 ),
				'per_page' => absint( $_POST['per_page'] ?? 25 ),
				'category' => sanitize_key( wp_unslash( $_POST['category'] ?? 'all' ) ),
				'severity' => sanitize_key( wp_unslash( $_POST['severity'] ?? 'all' ) ),
				'user_id'  => absint( $_POST['user_id'] ?? 0 ),
				'days'     => sanitize_key( wp_unslash( $_POST['days'] ?? 'all' ) ),
				'search'   => sanitize_text_field( wp_unslash( $_POST['search'] ?? '' ) ),
			)
		);
		wp_send_json_success( $data );
	}

	private function escape_csv_cell( $val ) {
		$str = (string) $val;
		if ( '' !== $str && in_array( $str[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $str;
		}
		return $str;
	}

	public function ajax_export_csv() {
		$this->verify_admin();
		global $wpdb;
		$this->ensure_table();
		$table = self::table_name();

		list( $where_sql, $params ) = $this->build_where(
			array(
				'category' => sanitize_key( wp_unslash( $_POST['category'] ?? 'all' ) ),
				'severity' => sanitize_key( wp_unslash( $_POST['severity'] ?? 'all' ) ),
				'user_id'  => absint( $_POST['user_id'] ?? 0 ),
				'days'     => sanitize_key( wp_unslash( $_POST['days'] ?? 'all' ) ),
				'search'   => sanitize_text_field( wp_unslash( $_POST['search'] ?? '' ) ),
			)
		);

		$sql  = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY id DESC LIMIT 2000";
		$rows = ! empty( $params )
			? $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared
			: $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		$cats = self::categories();
		$fh   = fopen( 'php://temp', 'r+' );
		fwrite( $fh, "\xEF\xBB\xBF" );
		fputcsv( $fh, array( 'شناسه', 'تاریخ و ساعت', 'کاربر', 'نقش', 'بخش', 'سطح', 'موضوع', 'شرح فعالیت', 'آی‌پی', 'جزئیات' ) );

		foreach ( (array) $rows as $r ) {
			$dt = $this->format_jalali_datetime( $r['created_at'] ?? '' );
			fputcsv(
				$fh,
				array(
					(int) $r['id'],
					$this->escape_csv_cell( trim( $dt['date'] . ' ' . $dt['time'] ) ),
					$this->escape_csv_cell( $r['user_name'] ?? '' ),
					$this->escape_csv_cell( $r['user_role'] ?? '' ),
					$this->escape_csv_cell( $cats[ $r['category'] ] ?? ( $r['category'] ?? '' ) ),
					$this->escape_csv_cell( $r['severity'] ?? 'info' ),
					$this->escape_csv_cell( $r['object_label'] ?? '' ),
					$this->escape_csv_cell( $r['summary'] ?? '' ),
					$this->escape_csv_cell( $r['ip_address'] ?? '' ),
					$this->escape_csv_cell( $r['details_json'] ?? '' ),
				)
			);
		}
		rewind( $fh );
		$csv = stream_get_contents( $fh );
		fclose( $fh );

		wp_send_json_success(
			array(
				'csv'      => base64_encode( $csv ),
				'filename' => 'rasadkhaneh-activity-log-' . gmdate( 'Y-m-d' ) . '.csv',
			)
		);
	}

	public function ajax_clear_logs() {
		$this->verify_admin();
		global $wpdb;
		$this->ensure_table();
		$table = self::table_name();
		$scope = sanitize_key( wp_unslash( $_POST['scope'] ?? 'old' ) );

		if ( 'all' === $scope ) {
			$deleted = (int) $wpdb->query( "DELETE FROM {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$this->log(
				array(
					'category' => 'settings',
					'action'   => 'activity_logs_cleared',
					'severity' => 'danger',
					'summary'  => sprintf( __( 'پاک‌سازی کامل تاریخچه فعالیت‌ها (%d رکورد حذف شد)', 'rasadkhaneh' ), $deleted ),
					'details'  => array( 'scope' => 'all', 'deleted' => $deleted ),
				)
			);
		} else {
			$cutoff  = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( 30 * DAY_IN_SECONDS ) );
			$deleted = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$this->log(
				array(
					'category' => 'settings',
					'action'   => 'activity_logs_pruned',
					'severity' => 'warning',
					'summary'  => sprintf( __( 'پاک‌سازی لاگ‌های قدیمی‌تر از ۳۰ روز (%d رکورد حذف شد)', 'rasadkhaneh' ), $deleted ),
					'details'  => array( 'scope' => 'old_30d', 'deleted' => $deleted ),
				)
			);
		}

		wp_send_json_success(
			array(
				'deleted' => $deleted,
				'message' => sprintf( __( '%d رکورد لاگ پاک‌سازی شد.', 'rasadkhaneh' ), $deleted ),
			)
		);
	}
}
