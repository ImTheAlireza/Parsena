<?php
/**
 * Rasadkhaneh — Legacy (Sefareshban 1.x) compatibility bridge.
 *
 * This is the ONLY file in the plugin where the old brand identifiers are
 * allowed to appear. It exists so stores upgrading from Sefareshban 1.x keep
 * working without re-entering anything:
 *
 *  - settings .............. option  sefareshban_settings
 *  - bot webhook secret .... option  sefareshban_tg_webhook_secret
 *  - report bookkeeping .... option  sefareshban_tg_last_reports
 *  - tracking code/carrier . order meta _sefareshban_tracking_code / _carrier
 *  - telegram state ........ order meta _sefareshban_tg_last_status
 *                            product meta _sefareshban_tg_stock_state
 *  - scheduled reports ..... cron   sefareshban_telegram_cron_tick
 *  - shortcodes ............ [sefareshban_tracking] / [sefareshban_order_tracking]
 *  - block ................. sefareshban/order-tracking
 *  - AJAX actions .......... wp_ajax_sefareshban_*
 *  - bookmarked admin URL .. admin.php?page=sefareshban-orders
 *
 * @package Rasadkhaneh
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Old option name => new option name.
 *
 * @return array<string,string>
 */
function rasadkhaneh_legacy_option_pairs() {
	return array(
		'sefareshban_settings'          => 'rasadkhaneh_settings',
		'sefareshban_tg_webhook_secret' => 'rasadkhaneh_tg_webhook_secret',
		'sefareshban_tg_last_reports'   => 'rasadkhaneh_tg_last_reports',
	);
}

/**
 * Order / product meta keys that still carry the old prefix.
 *
 * @return array<string,string>
 */
function rasadkhaneh_legacy_meta_pairs() {
	return array(
		'_sefareshban_tracking_code'    => '_rasadkhaneh_tracking_code',
		'_sefareshban_tracking_carrier' => '_rasadkhaneh_tracking_carrier',
		'_sefareshban_tg_last_status'   => '_rasadkhaneh_tg_last_status',
		'_sefareshban_tg_stock_state'   => '_rasadkhaneh_tg_stock_state',
	);
}

/**
 * One-shot, idempotent data migration. Runs in batches on admin requests until every order and product is covered.
 *
 * Copies (never deletes) legacy data, so downgrading to 1.x stays safe. Older versions handled only the 300 newest
 * orders and then marked the migration complete, so older orders never received their tracking codes.
 */
function rasadkhaneh_migrate_legacy_data() {
	if ( get_option( 'rasadkhaneh_legacy_migrated' ) ) {
		return;
	}

	foreach ( rasadkhaneh_legacy_option_pairs() as $old => $new ) {
		$legacy = get_option( $old, null );
		if ( null === $legacy || '' === $legacy || array() === $legacy ) {
			continue;
		}
		if ( false === get_option( $new, false ) ) {
			update_option( $new, $legacy );
		}
	}

	$orders_done   = rasadkhaneh_migrate_legacy_orders_batch();
	$products_done = rasadkhaneh_migrate_legacy_products_batch();
	if ( $orders_done && $products_done ) {
		delete_option( 'rasadkhaneh_legacy_order_page' );
		delete_option( 'rasadkhaneh_legacy_product_page' );
		update_option( 'rasadkhaneh_legacy_migrated', 1, false );
	}
}
add_action( 'admin_init', 'rasadkhaneh_migrate_legacy_data' );

/**
 * Migrates one page of orders (oldest first). Returns true when no more pages exist.
 */
function rasadkhaneh_migrate_legacy_orders_batch() {
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return true;
	}
	$batch = 100;
	$page  = max( 1, (int) get_option( 'rasadkhaneh_legacy_order_page', 1 ) );
	$pairs = rasadkhaneh_legacy_meta_pairs();

	$order_ids = wc_get_orders(
		array(
			'limit'   => $batch,
			'paged'   => $page,
			'return'  => 'ids',
			'orderby' => 'ID',
			'order'   => 'ASC',
			'status'  => array_keys( Rasadkhaneh_Admin::order_statuses() ),
			'type'    => 'shop_order',
		)
	);
	foreach ( (array) $order_ids as $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			continue;
		}
		$dirty = false;
		foreach ( $pairs as $old => $new ) {
			$value = $order->get_meta( $old, true );
			if ( '' === $value || null === $value ) {
				continue;
			}
			if ( '' === (string) $order->get_meta( $new, true ) ) {
				$order->update_meta_data( $new, $value );
				$dirty = true;
			}
		}
		if ( $dirty ) {
			$order->save();
		}
	}

	if ( count( (array) $order_ids ) < $batch ) {
		return true;
	}
	update_option( 'rasadkhaneh_legacy_order_page', $page + 1, false );
	return false;
}

/**
 * Migrates one page of product stock-radar state. Returns true when no more pages exist.
 */
function rasadkhaneh_migrate_legacy_products_batch() {
	if ( ! function_exists( 'get_posts' ) ) {
		return true;
	}
	$batch = 100;
	$page  = max( 1, (int) get_option( 'rasadkhaneh_legacy_product_page', 1 ) );

	$product_ids = get_posts(
		array(
			'post_type'        => array( 'product', 'product_variation' ),
			'post_status'      => 'any',
			'posts_per_page'   => $batch,
			'paged'            => $page,
			'orderby'          => 'ID',
			'order'            => 'ASC',
			'fields'           => 'ids',
			'meta_key'         => '_sefareshban_tg_stock_state', // phpcs:ignore WordPress.DB.SlowDBQuery
			'suppress_filters' => true,
		)
	);
	foreach ( (array) $product_ids as $pid ) {
		$value = (string) get_post_meta( $pid, '_sefareshban_tg_stock_state', true );
		if ( '' !== $value && '' === (string) get_post_meta( $pid, '_rasadkhaneh_tg_stock_state', true ) ) {
			update_post_meta( $pid, '_rasadkhaneh_tg_stock_state', $value );
		}
	}

	if ( count( (array) $product_ids ) < $batch ) {
		return true;
	}
	update_option( 'rasadkhaneh_legacy_product_page', $page + 1, false );
	return false;
}
add_action( 'admin_init', 'rasadkhaneh_migrate_legacy_data' );

/**
 * Answer legacy option reads with the new values (third-party snippets, old code).
 */
foreach ( rasadkhaneh_legacy_option_pairs() as $rasadkhaneh_old => $rasadkhaneh_new ) {
	add_filter(
		'pre_option_' . $rasadkhaneh_old,
		static function () use ( $rasadkhaneh_new ) {
			$value = get_option( $rasadkhaneh_new, false );
			return false === $value ? false : $value;
		}
	);
}
unset( $rasadkhaneh_old, $rasadkhaneh_new );

/**
 * Meta-level fallback for reads that still use the old prefix.
 *
 * @param mixed  $value     Short-circuit value.
 * @param int    $object_id Object ID.
 * @param string $meta_key  Meta key.
 * @param bool   $single    Single-value flag.
 * @return mixed
 */
function rasadkhaneh_legacy_meta_fallback( $value, $object_id, $meta_key, $single ) {
	if ( null !== $value ) {
		return $value;
	}
	$pairs = rasadkhaneh_legacy_meta_pairs();
	if ( ! isset( $pairs[ $meta_key ] ) ) {
		return $value;
	}
	return get_metadata( 'post', $object_id, $pairs[ $meta_key ], $single );
}
add_filter( 'get_post_metadata', 'rasadkhaneh_legacy_meta_fallback', 10, 4 );

/**
 * Keep the old shortcodes alive.
 */
add_action(
	'init',
	static function () {
		if ( ! class_exists( 'Rasadkhaneh_Tracking' ) ) {
			return;
		}
		$tracking = Rasadkhaneh_Tracking::instance();
		if ( ! method_exists( $tracking, 'render_shortcode' ) ) {
			return;
		}
		add_shortcode( 'sefareshban_tracking', array( $tracking, 'render_shortcode' ) );
		add_shortcode( 'sefareshban_order_tracking', array( $tracking, 'render_shortcode' ) );
	},
	20
);

/**
 * Old block name → new renderer.
 */
add_action(
	'init',
	static function () {
		if ( ! function_exists( 'register_block_type' ) || ! class_exists( 'Rasadkhaneh_Tracking' ) ) {
			return;
		}
		if ( ! class_exists( 'WP_Block_Type_Registry' ) ) {
			return;
		}
		if ( WP_Block_Type_Registry::get_instance()->is_registered( 'sefareshban/order-tracking' ) ) {
			return;
		}
		$tracking = Rasadkhaneh_Tracking::instance();
		if ( method_exists( $tracking, 'render_shortcode' ) ) {
			register_block_type(
				'sefareshban/order-tracking',
				array( 'render_callback' => array( $tracking, 'render_shortcode' ) )
			);
		}
	},
	21
);

/**
 * Old admin page slug → new page slug (bookmarks, Telegram buttons, e-mails).
 */
add_action(
	'admin_init',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'sefareshban-orders' !== $page ) {
			return;
		}
		$args = wp_unslash( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		unset( $args['page'] );
		$args['page'] = 'rasadkhaneh-orders';
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	},
	1
);

/**
 * Old cron hook → new cron hook.
 */
function rasadkhaneh_migrate_legacy_cron() {
	$legacy_hook = 'sefareshban_telegram_cron_tick';
	$new_hook    = 'rasadkhaneh_telegram_cron_tick';

	// Bounded: if unscheduling fails, the old code kept finding the same event and looped on every init.
	for ( $i = 0; $i < 10; $i++ ) {
		$next = wp_next_scheduled( $legacy_hook );
		if ( ! $next || ! wp_unschedule_event( $next, $legacy_hook ) ) {
			break;
		}
	}
	if ( ! wp_next_scheduled( $new_hook ) && function_exists( 'wp_schedule_event' ) ) {
		wp_schedule_event( time() + 120, 'hourly', $new_hook );
	}
}
add_action( 'init', 'rasadkhaneh_migrate_legacy_cron', 6 );

/**
 * Old AJAX action names → identical handlers on the new classes.
 *
 * Keeps open admin tabs and the central Telegram hub working right after an
 * in-place upgrade.
 */
add_action(
	'init',
	static function () {
		$api_actions = array(
			'add_note',
			'delete_note',
			'update_order_details',
			'save_tracking',
			'create_order',
			'create_refund',
			'bulk_action',
			'export_csv',
			'get_customers',
			'get_products',
			'get_settings',
			'save_settings',
			'create_tracking_page',
			'modify_order_items',
		);
		if ( class_exists( 'Rasadkhaneh_API' ) ) {
			$api = Rasadkhaneh_API::instance();
			foreach ( $api_actions as $action ) {
				if ( method_exists( $api, $action ) ) {
					add_action( 'wp_ajax_sefareshban_' . $action, array( $api, $action ) );
				}
			}
		}

		if ( class_exists( 'Rasadkhaneh_Telegram' ) ) {
			$tg     = Rasadkhaneh_Telegram::instance();
			$tg_map = array(
				'sefareshban_tg_sync_test'       => 'ajax_sync_and_test',
				'sefareshban_tg_send_report_now' => 'ajax_send_report_now',
				'sefareshban_tg_send_order'      => 'ajax_send_order_now',
				'sefareshban_tg_callback'        => 'ajax_handle_bot_callback',
			);
			foreach ( $tg_map as $action => $method ) {
				if ( ! method_exists( $tg, $method ) ) {
					continue;
				}
				add_action( 'wp_ajax_' . $action, array( $tg, $method ) );
				// Only the Worker's signed callback is reachable without a login; the others are admin actions.
				if ( 'ajax_handle_bot_callback' === $method ) {
					add_action( 'wp_ajax_nopriv_' . $action, array( $tg, $method ) );
				}
			}
		}

		if ( class_exists( 'Rasadkhaneh_Tracking' ) ) {
			$trk = Rasadkhaneh_Tracking::instance();
			if ( method_exists( $trk, 'ajax_track_order' ) ) {
				add_action( 'wp_ajax_sefareshban_track_order', array( $trk, 'ajax_track_order' ) );
				add_action( 'wp_ajax_nopriv_sefareshban_track_order', array( $trk, 'ajax_track_order' ) );
			}
		}
	},
	5
);
