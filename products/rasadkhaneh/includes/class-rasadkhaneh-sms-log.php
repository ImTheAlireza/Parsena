<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rasadkhaneh_Sms_Log {
	private static $instance = null;
	const DB_VERSION         = '1';
	const OPTION_DB_VER      = 'rasadkhaneh_sms_log_db_ver';
	const MAX_ROWS           = 500;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {}

	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'rasadkhaneh_sms_logs';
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
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			order_number varchar(64) NOT NULL DEFAULT '',
			phone varchar(32) NOT NULL DEFAULT '',
			event varchar(32) NOT NULL DEFAULT '',
			driver varchar(32) NOT NULL DEFAULT '',
			pattern varchar(120) NOT NULL DEFAULT '',
			message longtext NOT NULL,
			tokens_json longtext NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'sent',
			error_message text NOT NULL,
			retry_count int(10) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY order_id (order_id),
			KEY created_at (created_at),
			KEY phone (phone)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
		update_option( self::OPTION_DB_VER, self::DB_VERSION, false );
	}

	public function log( array $data ) {
		global $wpdb;
		$this->ensure_table();

		$order_id     = absint( $data['order_id'] ?? 0 );
		$order_number = sanitize_text_field( (string) ( $data['order_number'] ?? '' ) );
		if ( $order_id > 0 && '' === $order_number && function_exists( 'wc_get_order' ) ) {
			$ord = wc_get_order( $order_id );
			if ( $ord instanceof WC_Order ) {
				$order_number = (string) $ord->get_order_number();
			}
		}

		$now    = current_time( 'mysql' );
		$tokens = $data['tokens'] ?? array();
		if ( ! is_array( $tokens ) ) {
			$tokens = array();
		}

		$inserted = $wpdb->insert(
			self::table_name(),
			array(
				'order_id'      => $order_id,
				'order_number'  => $order_number,
				'phone'         => sanitize_text_field( (string) ( $data['phone'] ?? '' ) ),
				'event'         => sanitize_key( (string) ( $data['event'] ?? 'test' ) ),
				'driver'        => sanitize_key( (string) ( $data['driver'] ?? 'none' ) ),
				'pattern'       => sanitize_text_field( (string) ( $data['pattern'] ?? '' ) ),
				'message'       => (string) ( $data['message'] ?? '' ),
				'tokens_json'   => wp_json_encode( $tokens, JSON_UNESCAPED_UNICODE ),
				'status'        => ( 'failed' === ( $data['status'] ?? '' ) ) ? 'failed' : 'sent',
				'error_message' => sanitize_text_field( (string) ( $data['error_message'] ?? '' ) ),
				'retry_count'   => absint( $data['retry_count'] ?? 0 ),
				'created_at'    => $now,
				'updated_at'    => $now,
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
		);

		$id = $inserted ? (int) $wpdb->insert_id : 0;
		$this->prune_old_rows();
		return $id;
	}

	private function prune_old_rows() {
		global $wpdb;
		$table = self::table_name();
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $count <= self::MAX_ROWS + 25 ) {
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

	public function get( $id ) {
		global $wpdb;
		$this->ensure_table();
		$table = self::table_name();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", absint( $id ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		return is_array( $row ) ? $this->format_row( $row ) : null;
	}

	public function update_after_resend( $id, $success, $driver, $error_message = '' ) {
		global $wpdb;
		$this->ensure_table();
		$table = self::table_name();
		return false !== $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET status = %s, driver = %s, error_message = %s, retry_count = retry_count + 1, updated_at = %s WHERE id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$success ? 'sent' : 'failed',
				sanitize_key( (string) $driver ),
				$success ? '' : sanitize_text_field( (string) $error_message ),
				current_time( 'mysql' ),
				absint( $id )
			)
		);
	}

	public function query( array $args = array() ) {
		global $wpdb;
		$this->ensure_table();
		$table = self::table_name();

		$status   = sanitize_key( (string) ( $args['status'] ?? 'all' ) );
		$event    = sanitize_key( (string) ( $args['event'] ?? 'all' ) );
		$search   = trim( sanitize_text_field( (string) ( $args['search'] ?? '' ) ) );
		$order_id = absint( $args['order_id'] ?? 0 );
		$page     = max( 1, absint( $args['page'] ?? 1 ) );
		$per_page = min( 50, max( 5, absint( $args['per_page'] ?? 12 ) ) );

		$where  = array( '1=1' );
		$params = array();

		if ( in_array( $status, array( 'sent', 'failed' ), true ) ) {
			$where[]  = 'status = %s';
			$params[] = $status;
		}
		if ( in_array( $event, array( 'tracking', 'receipt_ok', 'receipt_reject', 'test' ), true ) ) {
			$where[]  = 'event = %s';
			$params[] = $event;
		}
		if ( $order_id > 0 ) {
			$where[]  = 'order_id = %d';
			$params[] = $order_id;
		}
		if ( '' !== $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(phone LIKE %s OR order_number LIKE %s OR message LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$where_sql = implode( ' AND ', $where );
		$count_sql = "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}";
		$total     = (int) ( ! empty( $params ) ? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) ) : $wpdb->get_var( $count_sql ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		$pages  = max( 1, (int) ceil( $total / $per_page ) );
		$page   = min( $page, $pages );
		$offset = ( $page - 1 ) * $per_page;

		$list_sql    = "SELECT * FROM {$table} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d";
		$list_params = array_merge( $params, array( $per_page, $offset ) );
		$rows        = $wpdb->get_results( $wpdb->prepare( $list_sql, $list_params ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared

		$items = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$items[] = $this->format_row( $row );
			}
		}

		// Summary counts
		$stats_rows = $wpdb->get_results( "SELECT status, COUNT(*) AS cnt FROM {$table} GROUP BY status", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$stats      = array(
			'all'    => 0,
			'sent'   => 0,
			'failed' => 0,
		);
		if ( is_array( $stats_rows ) ) {
			foreach ( $stats_rows as $sr ) {
				$st = $sr['status'] ?? '';
				$c  = (int) ( $sr['cnt'] ?? 0 );
				if ( isset( $stats[ $st ] ) ) {
					$stats[ $st ] = $c;
				}
				$stats['all'] += $c;
			}
		}

		return array(
			'items' => $items,
			'total' => $total,
			'page'  => $page,
			'pages' => $pages,
			'stats' => $stats,
		);
	}

	public function get_order_logs( $order_id, $limit = 5 ) {
		$res = $this->query(
			array(
				'order_id' => absint( $order_id ),
				'per_page' => max( 1, absint( $limit ) ),
				'page'     => 1,
			)
		);
		return $res['items'];
	}

	public function get_failed_ids( $limit = 20 ) {
		global $wpdb;
		$this->ensure_table();
		$table = self::table_name();
		$ids   = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE status = 'failed' ORDER BY id DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				max( 1, min( 50, absint( $limit ) ) )
			)
		);
		return array_map( 'absint', is_array( $ids ) ? $ids : array() );
	}

	public function clear( $scope = 'all' ) {
		global $wpdb;
		$this->ensure_table();
		$table = self::table_name();
		if ( 'failed' === $scope ) {
			return (int) $wpdb->query( "DELETE FROM {$table} WHERE status = 'failed'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		if ( 'sent' === $scope ) {
			return (int) $wpdb->query( "DELETE FROM {$table} WHERE status = 'sent'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return (int) $wpdb->query( "TRUNCATE TABLE {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	private function format_row( array $row ) {
		$event_labels = array(
			'tracking'       => __( 'کد رهگیری مرسوله', 'rasadkhaneh' ),
			'receipt_ok'     => __( 'تایید فیش واریزی', 'rasadkhaneh' ),
			'receipt_reject' => __( 'رد فیش واریزی', 'rasadkhaneh' ),
			'test'           => __( 'پیامک آزمایشی', 'rasadkhaneh' ),
		);
		$driver_labels = array(
			'pwoosms'     => 'پیامک ووکامرس فارسی',
			'ippanel'     => 'IPPanel',
			'kavenegar'   => 'کاوه‌نگار',
			'melipayamak' => 'ملی‌پیامک',
			'webhook'     => 'وب‌هوک',
			'none'        => 'غیرفعال',
		);
		$tokens = json_decode( (string) ( $row['tokens_json'] ?? '[]' ), true );
		if ( ! is_array( $tokens ) ) {
			$tokens = array();
		}
		$raw_dt = (string) ( $row['created_at'] ?? '' );
		$created_ts = 0;
		if ( '' !== $raw_dt ) {
			if ( class_exists( 'Rasadkhaneh_Date' ) ) {
				$dt_obj = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $raw_dt, Rasadkhaneh_Date::timezone() );
				$created_ts = $dt_obj ? $dt_obj->getTimestamp() : (int) strtotime( $raw_dt );
			} else {
				$created_ts = (int) strtotime( $raw_dt );
			}
		}
		$date_label = $created_ts
			? ( class_exists( 'Rasadkhaneh_Date' ) ? Rasadkhaneh_Date::format( $created_ts, 'full', true ) : date_i18n( 'Y/m/d H:i', $created_ts ) )
			: $raw_dt;

		return array(
			'id'            => (int) ( $row['id'] ?? 0 ),
			'order_id'      => (int) ( $row['order_id'] ?? 0 ),
			'order_number'  => (string) ( $row['order_number'] ?? '' ),
			'phone'         => (string) ( $row['phone'] ?? '' ),
			'event'         => (string) ( $row['event'] ?? '' ),
			'event_label'   => $event_labels[ $row['event'] ?? '' ] ?? (string) ( $row['event'] ?? '' ),
			'driver'        => (string) ( $row['driver'] ?? '' ),
			'driver_label'  => $driver_labels[ $row['driver'] ?? '' ] ?? (string) ( $row['driver'] ?? '' ),
			'pattern'       => (string) ( $row['pattern'] ?? '' ),
			'message'       => (string) ( $row['message'] ?? '' ),
			'tokens'        => $tokens,
			'status'        => (string) ( $row['status'] ?? 'sent' ),
			'error_message' => (string) ( $row['error_message'] ?? '' ),
			'retry_count'   => (int) ( $row['retry_count'] ?? 0 ),
			'created_at'    => (string) ( $row['created_at'] ?? '' ),
			'updated_at'    => (string) ( $row['updated_at'] ?? '' ),
			'date_label'    => $date_label,
		);
	}
}
