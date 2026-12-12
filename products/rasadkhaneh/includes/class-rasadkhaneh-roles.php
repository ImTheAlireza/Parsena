<?php
/**
 * User roles & granular capability management for Rasadkhaneh.
 *
 * @package Rasadkhaneh
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rasadkhaneh_Roles {

	const VERSION_OPT     = 'rasadkhaneh_roles_ver';
	const DELETED_OPT     = 'rasadkhaneh_deleted_preset_roles';
	const CURRENT_VER     = 4;

	/**
	 * Register WordPress / WooCommerce hooks so Rasadkhaneh roles can enter wp-admin.
	 */
	public static function init_hooks() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;

		add_filter( 'woocommerce_prevent_admin_access', array( __CLASS__, 'allow_wp_admin_access' ), 20 );
		add_filter( 'woocommerce_disable_admin_bar', array( __CLASS__, 'allow_wp_admin_bar' ), 20 );
	}

	/**
	 * Allow users with any Rasadkhaneh panel capability to access /wp-admin/.
	 */
	public static function allow_wp_admin_access( $prevent_access ) {
		if ( $prevent_access && self::can_access_panel() ) {
			return false;
		}
		return $prevent_access;
	}

	/**
	 * Show the top WordPress admin bar to users with any Rasadkhaneh panel capability.
	 */
	public static function allow_wp_admin_bar( $disable ) {
		if ( $disable && self::can_access_panel() ) {
			return false;
		}
		return $disable;
	}

	/**
	 * All Rasadkhaneh granular capabilities with Persian labels.
	 *
	 * @return array<string,array{label:string,short:string}>
	 */
	public static function capabilities() {
		return array(
			'rh_view_orders'      => array(
				'label' => __( 'مشاهده و ویرایش سفارش‌ها (تغییر وضعیت، آدرس، اقلام، یادداشت، استرداد و ثبت سفارش)', 'rasadkhaneh' ),
				'short' => __( 'سفارش‌ها', 'rasadkhaneh' ),
			),
			'rh_manage_products'  => array(
				'label' => __( 'مشاهده، ویرایش قیمت، موجودی و مدیریت محصولات', 'rasadkhaneh' ),
				'short' => __( 'محصولات', 'rasadkhaneh' ),
			),
			'rh_manage_warehouse' => array(
				'label' => __( 'میز انبار، اسکنر بارکد، انبارگردانی، بسته‌بندی و دفتر کل موجودی', 'rasadkhaneh' ),
				'short' => __( 'میز انبار', 'rasadkhaneh' ),
			),
			'rh_manage_shipments' => array(
				'label' => __( 'ثبت مرسوله، کد رهگیری، چاپ فاکتور و برچسب پستی', 'rasadkhaneh' ),
				'short' => __( 'مرسوله و چاپ', 'rasadkhaneh' ),
			),
			'rh_manage_receipts'  => array(
				'label' => __( 'بررسی، تایید و رد فیش‌های کارت‌به‌کارت', 'rasadkhaneh' ),
				'short' => __( 'فیش واریزی', 'rasadkhaneh' ),
			),
			'rh_view_customers'   => array(
				'label' => __( 'دسترسی به بخش مشتریان، VIP و برچسب CRM', 'rasadkhaneh' ),
				'short' => __( 'مشتریان', 'rasadkhaneh' ),
			),
			'rh_view_reports'     => array(
				'label' => __( 'مشاهده گزارش‌ها و آمار مالی فروش', 'rasadkhaneh' ),
				'short' => __( 'گزارش‌ها', 'rasadkhaneh' ),
			),
			'rh_manage_messages'  => array(
				'label' => __( 'تنظیمات پیام‌رسان‌ها، پیام‌ها و لاگ پیامک', 'rasadkhaneh' ),
				'short' => __( 'پیام‌رسان‌ها', 'rasadkhaneh' ),
			),
			'rh_manage_print'     => array(
				'label' => __( 'تغییر قالب فاکتور و استودیو چاپ', 'rasadkhaneh' ),
				'short' => __( 'استودیو چاپ', 'rasadkhaneh' ),
			),
			'rh_manage_settings'  => array(
				'label' => __( 'تنظیمات اصلی افزونه (میز کار، پیامک، کارت‌به‌کارت)', 'rasadkhaneh' ),
				'short' => __( 'تنظیمات', 'rasadkhaneh' ),
			),
			'rh_manage_roles'     => array(
				'label' => __( 'مدیریت سطح دسترسی، ساخت/حذف نقش‌های بدون کاربر و انتساب نقش', 'rasadkhaneh' ),
				'short' => __( 'سطوح دسترسی', 'rasadkhaneh' ),
			),
		);
	}

	/**
	 * Built-in preset roles created by Rasadkhaneh.
	 *
	 * @return array<string,array{label:string,caps:string[]}>
	 */
	public static function preset_roles() {
		return array(
			'rh_operator'   => array(
				'label' => __( 'اپراتور فروش و پشتیبانی (رصدخانه)', 'rasadkhaneh' ),
				'caps'  => array(
					'rh_view_orders',
					'rh_manage_shipments',
					'rh_manage_receipts',
					'rh_view_customers',
					'rh_manage_messages',
				),
			),
			'rh_warehouse'  => array(
				'label' => __( 'مسئول انبار و بسته‌بندی (رصدخانه)', 'rasadkhaneh' ),
				'caps'  => array(
					'rh_view_orders',
					'rh_manage_warehouse',
					'rh_manage_shipments',
				),
			),
			'rh_accountant' => array(
				'label' => __( 'حسابدار و مالی (رصدخانه)', 'rasadkhaneh' ),
				'caps'  => array(
					'rh_view_orders',
					'rh_manage_receipts',
					'rh_view_reports',
				),
			),
		);
	}

	/**
	 * Ensure capabilities exist on administrator/shop_manager and non-deleted preset roles are registered.
	 */
	public static function ensure_roles( $force = false ) {
		if ( ! $force && (int) get_option( self::VERSION_OPT, 0 ) >= self::CURRENT_VER ) {
			$admin = get_role( 'administrator' );
			if ( $admin && $admin->has_cap( 'rh_manage_roles' ) ) {
				return;
			}
		}

		$all_caps = array_keys( self::capabilities() );
		$prev_ver = (int) get_option( self::VERSION_OPT, 0 );
		foreach ( array( 'administrator', 'shop_manager' ) as $core_slug ) {
			$role = get_role( $core_slug );
			if ( $role ) {
				if ( 'administrator' === $core_slug || $prev_ver < 2 ) {
					foreach ( $all_caps as $cap ) {
						$role->add_cap( $cap, true );
					}
				} elseif ( $prev_ver < 3 ) {
					$role->add_cap( 'rh_manage_products', true );
					$role->add_cap( 'rh_manage_warehouse', true );
				} elseif ( $prev_ver < 4 ) {
					$role->add_cap( 'rh_manage_warehouse', true );
				}
			}
		}

		// Migrate obsolete rh_edit_orders into merged rh_view_orders on existing roles.
		$wp_roles_obj = wp_roles();
		if ( is_object( $wp_roles_obj ) && is_array( $wp_roles_obj->roles ) ) {
			foreach ( array_keys( $wp_roles_obj->roles ) as $rslug ) {
				$r = get_role( $rslug );
				if ( $r && $r->has_cap( 'rh_edit_orders' ) ) {
					$r->add_cap( 'rh_view_orders', true );
					$r->remove_cap( 'rh_edit_orders' );
				}
			}
		}

		$deleted_presets = get_option( self::DELETED_OPT, array() );
		$deleted_presets = is_array( $deleted_presets ) ? $deleted_presets : array();

		foreach ( self::preset_roles() as $slug => $cfg ) {
			if ( in_array( $slug, $deleted_presets, true ) ) {
				continue;
			}
			$role = get_role( $slug );
			if ( ! $role ) {
				$caps_map = array( 'read' => true );
				foreach ( $cfg['caps'] as $c ) {
					$caps_map[ $c ] = true;
				}
				add_role( $slug, $cfg['label'], $caps_map );
			}
		}

		update_option( self::VERSION_OPT, self::CURRENT_VER, false );
	}

	/**
	 * Check if current user has a Rasadkhaneh capability.
	 *
	 * @param string $cap Capability slug (e.g. 'rh_view_orders').
	 * @return bool
	 */
	public static function can( $cap ) {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( '' === (string) $cap ) {
			return self::can_access_panel();
		}
		return current_user_can( $cap );
	}

	/**
	 * Whether the current user can open the Rasadkhaneh admin workspace at all.
	 */
	public static function can_access_panel() {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		foreach ( array_keys( self::capabilities() ) as $cap ) {
			if ( current_user_can( $cap ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Capability string to pass to add_menu_page() so any authorized role sees the menu.
	 */
	public static function menu_capability() {
		if ( current_user_can( 'manage_options' ) ) {
			return 'manage_options';
		}
		foreach ( array_keys( self::capabilities() ) as $cap ) {
			if ( current_user_can( $cap ) ) {
				return $cap;
			}
		}
		return 'manage_options';
	}

	/**
	 * Return capability flags for current user (for frontend JS).
	 *
	 * @return array<string,bool>
	 */
	public static function current_user_caps() {
		$out = array();
		foreach ( array_keys( self::capabilities() ) as $cap ) {
			$out[ $cap ] = self::can( $cap );
		}
		return $out;
	}

	/**
	 * Return assignable role choices for dropdowns (all matrix roles + default customer role).
	 */
	public static function get_assignable_roles() {
		self::ensure_roles();
		$wp_roles  = wp_roles();
		$all_roles = is_object( $wp_roles ) && is_array( $wp_roles->roles ) ? $wp_roles->roles : array();
		$out       = array();

		$can_assign_admin = current_user_can( 'manage_options' );
		$ordered          = array();
		foreach ( array( 'customer', 'administrator', 'shop_manager' ) as $s ) {
			if ( 'administrator' === $s && ! $can_assign_admin ) {
				continue;
			}
			if ( isset( $all_roles[ $s ] ) ) {
				$ordered[] = $s;
			}
		}
		foreach ( array_keys( $all_roles ) as $s ) {
			if ( 0 === strpos( $s, 'rh_' ) && ! in_array( $s, $ordered, true ) ) {
				$ordered[] = $s;
			}
		}
		foreach ( array_keys( $all_roles ) as $s ) {
			if ( ! in_array( $s, $ordered, true ) ) {
				$ordered[] = $s;
			}
		}

		foreach ( $ordered as $slug ) {
			$label = translate_user_role( (string) ( $all_roles[ $slug ]['name'] ?? $slug ) );
			if ( 'customer' === $slug ) {
				$label = __( 'مشتری (پیش‌فرض)', 'rasadkhaneh' );
			}
			$out[] = array(
				'slug' => $slug,
				'name' => $label,
			);
		}
		return $out;
	}

	/**
	 * Return all manageable roles and their capability matrix + assignable roles list.
	 */
	public static function get_roles_payload() {
		self::ensure_roles();
		$wp_roles  = wp_roles();
		$cap_defs  = self::capabilities();
		$cap_keys  = array_keys( $cap_defs );
		$presets   = array_keys( self::preset_roles() );

		$roles_out = array();
		$all_roles = is_object( $wp_roles ) && is_array( $wp_roles->roles ) ? $wp_roles->roles : array();

		$ordered_slugs = array();
		foreach ( array( 'administrator', 'shop_manager' ) as $s ) {
			if ( isset( $all_roles[ $s ] ) ) {
				$ordered_slugs[] = $s;
			}
		}
		foreach ( array_keys( $all_roles ) as $s ) {
			if ( 0 === strpos( $s, 'rh_' ) && ! in_array( $s, $ordered_slugs, true ) ) {
				$ordered_slugs[] = $s;
			}
		}
		foreach ( $all_roles as $s => $rinfo ) {
			if ( in_array( $s, $ordered_slugs, true ) || in_array( $s, array( 'subscriber', 'customer' ), true ) ) {
				continue;
			}
			$ordered_slugs[] = $s;
		}

		$user_counts = count_users();
		$avail_cnt   = is_array( $user_counts['avail_roles'] ?? null ) ? $user_counts['avail_roles'] : array();

		foreach ( $ordered_slugs as $slug ) {
			$rinfo = $all_roles[ $slug ];
			$rcaps = is_array( $rinfo['capabilities'] ?? null ) ? $rinfo['capabilities'] : array();
			$caps  = array();
			foreach ( $cap_keys as $ck ) {
				$caps[ $ck ] = ( 'administrator' === $slug ) ? true : ! empty( $rcaps[ $ck ] );
			}
			$u_cnt = (int) ( $avail_cnt[ $slug ] ?? 0 );
			$roles_out[] = array(
				'slug'      => $slug,
				'name'      => translate_user_role( (string) ( $rinfo['name'] ?? $slug ) ),
				'locked'    => 'administrator' === $slug,
				'isPreset'  => in_array( $slug, $presets, true ),
				'deletable' => ( 'administrator' !== $slug ) && ( 0 === $u_cnt ),
				'users'     => $u_cnt,
				'caps'      => $caps,
			);
		}

		return array(
			'capabilities'    => $cap_defs,
			'roles'           => $roles_out,
			'assignableRoles' => self::get_assignable_roles(),
			'teamUsers'       => self::get_team_users(),
		);
	}

	/**
	 * Build a normalized user payload for team list and search results.
	 *
	 * @param WP_User $u_obj WordPress user object.
	 * @return array<string,mixed>
	 */
	private static function format_user_row( $u_obj ) {
		$uid     = (int) $u_obj->ID;
		$u_roles = is_array( $u_obj->roles ) ? array_values( $u_obj->roles ) : array();
		$primary = $u_roles[0] ?? 'customer';

		$wp_roles  = wp_roles();
		$role_name = ( is_object( $wp_roles ) && isset( $wp_roles->role_names[ $primary ] ) )
			? translate_user_role( $wp_roles->role_names[ $primary ] )
			: $primary;
		if ( 'customer' === $primary ) {
			$role_name = __( 'مشتری (پیش‌فرض)', 'rasadkhaneh' );
		}

		$fn = trim( (string) get_user_meta( $uid, 'first_name', true ) );
		$ln = trim( (string) get_user_meta( $uid, 'last_name', true ) );
		if ( '' === $fn && '' === $ln ) {
			$fn = trim( (string) get_user_meta( $uid, 'billing_first_name', true ) );
			$ln = trim( (string) get_user_meta( $uid, 'billing_last_name', true ) );
		}
		$full_name = trim( $fn . ' ' . $ln );
		$best_name = '' !== $full_name ? $full_name : ( $u_obj->display_name ?: $u_obj->user_login );
		$initial   = '' !== $best_name
			? ( function_exists( 'mb_substr' ) ? mb_substr( $best_name, 0, 1 ) : preg_replace( '/^(.).*$/us', '$1', $best_name ) )
			: 'ک';

		$phone = '';
		foreach ( array( 'billing_phone', 'digits_phone', 'mobile', 'phone_number', 'user_mobile', 'ashna_mobile' ) as $pk ) {
			$pv = trim( (string) get_user_meta( $uid, $pk, true ) );
			if ( '' !== $pv ) {
				$phone = $pv;
				break;
			}
		}

		$is_me      = ( $uid === get_current_user_id() );
		$is_admin_u = user_can( $u_obj, 'manage_options' );
		$can_manage = ! $is_me && ( current_user_can( 'manage_options' ) || ! $is_admin_u );

		return array(
			'id'        => $uid,
			'name'      => $best_name,
			'initial'   => $initial,
			'login'     => (string) $u_obj->user_login,
			'email'     => (string) $u_obj->user_email,
			'phone'     => $phone,
			'role'      => $primary,
			'roleName'  => $role_name,
			'isMe'      => $is_me,
			'canManage' => $can_manage,
			'editUrl'   => admin_url( 'user-edit.php?user_id=' . $uid ),
		);
	}

	/**
	 * Return all users who have any role other than default customer / subscriber.
	 */
	public static function get_team_users() {
		$wp_roles   = wp_roles();
		$all_slugs  = ( is_object( $wp_roles ) && is_array( $wp_roles->roles ) ) ? array_keys( $wp_roles->roles ) : array();
		$team_slugs = array_values( array_diff( $all_slugs, array( 'customer', 'subscriber' ) ) );
		if ( empty( $team_slugs ) ) {
			return array();
		}

		$users = get_users(
			array(
				'role__in' => $team_slugs,
				'orderby'  => 'ID',
				'order'    => 'ASC',
				'number'   => 100,
			)
		);

		$out = array();
		foreach ( (array) $users as $u_obj ) {
			if ( $u_obj instanceof WP_User ) {
				$out[] = self::format_user_row( $u_obj );
			}
		}
		return $out;
	}

	/**
	 * Normalize Persian/Arabic characters, digits, and ZWNJ for flexible user search.
	 */
	private static function normalize_search_text( $text ) {
		$text = (string) $text;
		$fa   = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', 'ي', 'ك', 'ة', 'ؤ', 'إ', 'أ' );
		$en   = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', 'ی', 'ک', 'ه', 'و', 'ا', 'ا' );
		$text = str_replace( $fa, $en, $text );
		$text = str_replace( "\xE2\x80\x8C", '', $text );
		$text = preg_replace( '/\s+/u', ' ', trim( $text ) );
		return $text;
	}

	/**
	 * Search WordPress users by full name (usermeta + display_name), mobile, username, email, or ID.
	 */
	public static function search_users( $query ) {
		global $wpdb;

		$raw = trim( sanitize_text_field( (string) $query ) );
		if ( '' === $raw ) {
			return array();
		}

		$norm   = self::normalize_search_text( $raw );
		$tokens = array_values( array_filter( preg_split( '/\s+/u', $norm ), function ( $t ) {
			return '' !== $t;
		} ) );
		if ( empty( $tokens ) ) {
			return array();
		}
		$tokens = array_slice( $tokens, 0, 4 );

		$meta_keys = array(
			'first_name',
			'last_name',
			'nickname',
			'billing_first_name',
			'billing_last_name',
			'billing_phone',
			'billing_email',
			'digits_phone',
			'digits_phone_no',
			'mobile',
			'phone_number',
			'user_mobile',
			'ashna_mobile',
		);
		$meta_in = "'" . implode( "','", array_map( 'esc_sql', $meta_keys ) ) . "'";

		$norm_sql = function ( $col ) {
			return "REPLACE(REPLACE(REPLACE({$col}, 'ي', 'ی'), 'ك', 'ک'), '‌', '')";
		};

		$has_wc_lookup = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'wc_customer_lookup' ) ) === $wpdb->prefix . 'wc_customer_lookup' );

		$where_parts = array();
		$params      = array();

		foreach ( $tokens as $tok ) {
			$like      = '%' . $wpdb->esc_like( $tok ) . '%';
			$sub_parts = array(
				$norm_sql( 'u.user_login' ) . ' LIKE %s',
				$norm_sql( 'u.user_nicename' ) . ' LIKE %s',
				$norm_sql( 'u.user_email' ) . ' LIKE %s',
				$norm_sql( 'u.display_name' ) . ' LIKE %s',
				"EXISTS (SELECT 1 FROM {$wpdb->usermeta} um WHERE um.user_id = u.ID AND um.meta_key IN ({$meta_in}) AND " . $norm_sql( 'um.meta_value' ) . ' LIKE %s)',
			);
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;

			if ( $has_wc_lookup ) {
				$lookup_tbl  = $wpdb->prefix . 'wc_customer_lookup';
				$sub_parts[] = "EXISTS (SELECT 1 FROM {$lookup_tbl} cl WHERE cl.user_id = u.ID AND (" . $norm_sql( "CONCAT_WS(' ', cl.first_name, cl.last_name, cl.email, cl.username)" ) . ' LIKE %s))';
				$params[]    = $like;
			}

			if ( count( $tokens ) === 1 && ctype_digit( $tok ) ) {
				$sub_parts[] = 'u.ID = %d';
				$params[]    = (int) $tok;
			}

			$where_parts[] = '(' . implode( ' OR ', $sub_parts ) . ')';
		}

		$sql      = "SELECT u.ID, u.display_name, u.user_login, u.user_email FROM {$wpdb->users} u WHERE " . implode( ' AND ', $where_parts ) . ' ORDER BY u.ID DESC LIMIT 20';
		$prepared = $wpdb->prepare( $sql, $params );
		$found    = $wpdb->get_results( $prepared );

		$out = array();
		foreach ( (array) $found as $u ) {
			$u_obj = get_userdata( (int) $u->ID );
			if ( $u_obj instanceof WP_User ) {
				$out[] = self::format_user_row( $u_obj );
			}
		}
		return $out;
	}

	/**
	 * Create or update a role's Rasadkhaneh capabilities.
	 */
	public static function save_role( $slug, $name, $caps ) {
		self::ensure_roles();
		$slug = sanitize_key( (string) $slug );
		$name = trim( sanitize_text_field( (string) $name ) );
		if ( '' === $slug ) {
			if ( '' === $name ) {
				return new WP_Error( 'invalid_role', __( 'نام نقش را وارد کنید.', 'rasadkhaneh' ) );
			}
			$slug = 'rh_role_' . substr( md5( $name . '|' . microtime( true ) ), 0, 8 );
		}
		if ( 'administrator' === $slug ) {
			return new WP_Error( 'locked_role', __( 'دسترسی نقش مدیر کل قابل محدودسازی نیست.', 'rasadkhaneh' ) );
		}

		$valid_caps = array_keys( self::capabilities() );
		$selected   = array();
		foreach ( (array) $caps as $c ) {
			$c = sanitize_key( (string) $c );
			if ( in_array( $c, $valid_caps, true ) ) {
				$selected[] = $c;
			}
		}

		$role = get_role( $slug );
		if ( ! $role ) {
			if ( 0 !== strpos( $slug, 'rh_' ) ) {
				$slug = 'rh_' . $slug;
			}
			$caps_map = array( 'read' => true );
			foreach ( $selected as $c ) {
				$caps_map[ $c ] = true;
			}
			$display_name = $name ? $name : $slug;
			if ( false === mb_strpos( $display_name, 'رصدخانه' ) ) {
				$display_name .= ' (رصدخانه)';
			}
			$role = add_role( $slug, $display_name, $caps_map );
			if ( ! $role ) {
				return new WP_Error( 'create_failed', __( 'ساخت نقش جدید ناموفق بود.', 'rasadkhaneh' ) );
			}
		} else {
			if ( '' !== $name && 0 === strpos( $slug, 'rh_' ) ) {
				$wp_roles = wp_roles();
				if ( isset( $wp_roles->roles[ $slug ] ) ) {
					$wp_roles->roles[ $slug ]['name'] = $name;
					$wp_roles->role_names[ $slug ]    = $name;
					update_option( $wp_roles->role_key, $wp_roles->roles );
				}
			}
			if ( ! $role->has_cap( 'read' ) ) {
				$role->add_cap( 'read', true );
			}
			foreach ( $valid_caps as $vc ) {
				if ( in_array( $vc, $selected, true ) ) {
					$role->add_cap( $vc, true );
				} else {
					$role->remove_cap( $vc );
				}
			}
		}

		return array(
			'slug' => $slug,
			'name' => $name,
		);
	}

	/**
	 * Delete ANY non-administrator role as long as it has 0 assigned users.
	 */
	public static function delete_role( $slug ) {
		$slug = sanitize_key( (string) $slug );
		if ( '' === $slug || 'administrator' === $slug ) {
			return new WP_Error( 'protected_role', __( 'نقش مدیر کل قابل حذف نیست.', 'rasadkhaneh' ) );
		}
		if ( ! get_role( $slug ) ) {
			return new WP_Error( 'not_found', __( 'نقش مورد نظر یافت نشد.', 'rasadkhaneh' ) );
		}

		$has_users = get_users(
			array(
				'role'   => $slug,
				'number' => 1,
				'fields' => 'ID',
			)
		);
		if ( ! empty( $has_users ) ) {
			return new WP_Error( 'role_has_users', __( 'این نقش دارای کاربر است؛ ابتدا نقش کاربران آن را تغییر دهید.', 'rasadkhaneh' ) );
		}

		remove_role( $slug );

		$presets = array_keys( self::preset_roles() );
		if ( in_array( $slug, $presets, true ) ) {
			$deleted = get_option( self::DELETED_OPT, array() );
			$deleted = is_array( $deleted ) ? $deleted : array();
			if ( ! in_array( $slug, $deleted, true ) ) {
				$deleted[] = $slug;
				update_option( self::DELETED_OPT, $deleted, false );
			}
		}

		return true;
	}

	/**
	 * Assign a role to a WordPress user (defaults to 'customer' if empty; prevents self-demotion).
	 */
	public static function assign_user_role( $user_id, $role_slug ) {
		$user_id   = absint( $user_id );
		$role_slug = sanitize_key( (string) $role_slug );
		if ( '' === $role_slug ) {
			$role_slug = get_role( 'customer' ) ? 'customer' : 'subscriber';
		}
		if ( ! $user_id || ! get_role( $role_slug ) ) {
			return new WP_Error( 'invalid_args', __( 'کاربر یا نقش انتخاب‌شده نامعتبر است.', 'rasadkhaneh' ) );
		}
		if ( $user_id === get_current_user_id() ) {
			return new WP_Error( 'self_demote', __( 'برای جلوگیری از قفل شدن یا تغییر ناخواسته دسترسی، نمی‌توانید نقش خودتان را تغییر دهید.', 'rasadkhaneh' ) );
		}
		if ( 'administrator' === $role_slug && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'forbidden_role', __( 'فقط مدیر کل می‌تواند نقش مدیر کل را انتساب دهد.', 'rasadkhaneh' ) );
		}
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return new WP_Error( 'user_not_found', __( 'کاربر یافت نشد.', 'rasadkhaneh' ) );
		}
		if ( user_can( $user, 'manage_options' ) && ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'protected_user', __( 'فقط مدیر کل می‌تواند نقش یک مدیر کل را تغییر دهد.', 'rasadkhaneh' ) );
		}
		$user->set_role( $role_slug );
		return true;
	}
}
