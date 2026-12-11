<?php
/**
 * Unified Print Studio configuration, presets, sanitization and AJAX handlers.
 *
 * Manages settings for Thermal Receipts, Shipping Labels and Sales Invoices
 * in a dedicated option ('rasadkhaneh_print_templates') with backward
 * compatibility for legacy sender_phone / sender_address settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rasadkhaneh_Print {

	const OPTION_KEY       = 'rasadkhaneh_print_templates';
	const SCHEMA_VERSION   = 1;
	const PRINTED_META_KEY = '_rasadkhaneh_printed_types';

	private static $instance      = null;
	private static $settings_memo = null;
	private static $settings_hash = '';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$actions = array(
			'rasadkhaneh_get_print_settings',
			'rasadkhaneh_save_print_settings',
			'rasadkhaneh_reset_print_settings',
			'rasadkhaneh_mark_printed',
		);
		foreach ( $actions as $action ) {
			add_action( 'wp_ajax_' . $action, array( $this, $action ) );
		}
	}

	/**
	 * Verify admin capability and nonce for Print Studio AJAX actions.
	 */
	private function verify() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'شما دسترسی لازم را ندارید.', 'rasadkhaneh' ) ), 403 );
		}
		check_ajax_referer( 'rasadkhaneh_admin', 'nonce' );
	}

	/**
	 * Full default configuration schema for the Unified Print Studio.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'schema_version'        => self::SCHEMA_VERSION,
			'quick_print_default'   => 'invoice',
			'auto_mark_printed'     => 1,
			'sync_tracking_invoice' => 1,
			'shared'                => array(
				'store_name'      => '',
				'tagline'         => '',
				'phone'           => '',
				'address'         => '',
				'postcode'        => '',
				'website'         => '',
				'instagram'       => '',
				'economic_code'   => '',
				'national_id'     => '',
				'registration_no' => '',
				'logo_id'         => 0,
				'logo_url'        => '',
				'stamp_id'        => 0,
				'stamp_url'       => '',
			),
			'thermal'               => array(
				'preset' => 'classic',
				'paper'  => array(
					'width_mm'        => 80,
					'custom_width_mm' => 80,
					'margin_x_mm'     => 3,
					'margin_y_mm'     => 3,
					'feed_bottom_mm'  => 10,
					'copies'          => 1,
					'copy_mode'       => 'customer',
				),
				'style'  => array(
					'font_size'      => 12,
					'line_height'    => 1.5,
					'divider_style'  => 'dashed',
					'high_contrast'  => 1,
					'digits'         => 'fa',
					'items_layout'   => 'two-line',
					'logo_width_px'  => 110,
					'logo_grayscale' => 1,
				),
				'blocks' => array(
					array(
						'id'      => 'header',
						'enabled' => 1,
						'options' => array(
							'show_logo'       => 1,
							'show_store_name' => 1,
							'show_tagline'    => 1,
							'show_contact'    => 1,
							'align'           => 'center',
						),
					),
					array(
						'id'      => 'order_meta',
						'enabled' => 1,
						'options' => array(
							'show_order_number' => 1,
							'show_date'         => 1,
							'show_time'         => 1,
							'show_status'       => 0,
							'show_payment'      => 1,
							'show_shipping'     => 1,
						),
					),
					array(
						'id'      => 'customer',
						'enabled' => 1,
						'options' => array(
							'show_name'     => 1,
							'show_phone'    => 1,
							'show_address'  => 1,
							'show_postcode' => 1,
						),
					),
					array(
						'id'      => 'items',
						'enabled' => 1,
						'options' => array(
							'show_sku'        => 0,
							'show_meta'       => 1,
							'show_unit_price' => 1,
							'show_qty_total'  => 1,
						),
					),
					array(
						'id'      => 'totals',
						'enabled' => 1,
						'options' => array(
							'show_subtotal'   => 1,
							'show_shipping'   => 1,
							'show_discount'   => 1,
							'show_tax'        => 1,
							'show_fees'       => 1,
							'show_cod_banner' => 1,
						),
					),
					array(
						'id'      => 'note',
						'enabled' => 1,
						'options' => array(
							'show_customer_note' => 1,
						),
					),
					array(
						'id'      => 'codes',
						'enabled' => 1,
						'options' => array(
							'show_barcode'   => 1,
							'barcode_source' => 'order_number',
							'show_qr'        => 1,
							'qr_target'      => 'tracking',
							'qr_size'        => 96,
						),
					),
					array(
						'id'      => 'footer',
						'enabled' => 1,
						'options' => array(
							'show_thank_you'  => 1,
							'show_website'    => 1,
							'show_instagram'  => 1,
							'show_print_time' => 0,
						),
					),
				),
				'texts'  => array(
					'header_note'   => '',
					'thank_you'     => __( 'از خرید شما سپاسگزاریم', 'rasadkhaneh' ),
					'footer_note'   => '',
					'qr_label'      => __( 'اسکن برای پیگیری سفارش', 'rasadkhaneh' ),
					'custom_qr_url' => '',
				),
			),
			'label'                 => array(
				'preset' => 'post_standard',
				'paper'  => array(
					'size'            => '100x150',
					'orientation'     => 'portrait',
					'per_page'        => 1,
					'margin_mm'       => 4,
					'show_cut_guides' => 1,
				),
				'style'  => array(
					'font_size'     => 13,
					'accent_color'  => '#111111',
					'border_style'  => 'solid',
					'border_radius' => 10,
					'monochrome'    => 1,
					'digits'        => 'fa',
					'logo_width_px' => 84,
				),
				'blocks' => array(
					array(
						'id'      => 'top_bar',
						'enabled' => 1,
						'options' => array(
							'show_logo'         => 1,
							'show_store_name'   => 1,
							'show_order_number' => 1,
							'show_cod_badge'    => 1,
						),
					),
					array(
						'id'      => 'receiver',
						'enabled' => 1,
						'options' => array(
							'show_name'             => 1,
							'show_address'          => 1,
							'show_phone'            => 1,
							'show_postcode'         => 1,
							'large_postcode'        => 1,
							'show_state_city_badge' => 1,
						),
					),
					array(
						'id'      => 'sender',
						'enabled' => 1,
						'options' => array(
							'compact'       => 0,
							'show_address'  => 1,
							'show_phone'    => 1,
							'show_postcode' => 1,
							'show_date'     => 1,
						),
					),
					array(
						'id'      => 'shipment_meta',
						'enabled' => 1,
						'options' => array(
							'show_shipping_method' => 1,
							'show_weight'          => 1,
							'show_item_count'      => 1,
							'show_tracking_code'   => 1,
						),
					),
					array(
						'id'      => 'items_summary',
						'enabled' => 1,
						'options' => array(
							'max_items' => 6,
							'show_sku'  => 0,
						),
					),
					array(
						'id'      => 'note',
						'enabled' => 1,
						'options' => array(
							'show_customer_note' => 1,
						),
					),
					array(
						'id'      => 'handling_badges',
						'enabled' => 0,
						'options' => array(
							'fragile'      => 1,
							'keep_dry'     => 0,
							'this_side_up' => 0,
						),
					),
					array(
						'id'      => 'codes',
						'enabled' => 1,
						'options' => array(
							'show_barcode'   => 1,
							'barcode_source' => 'tracking_or_order',
							'show_qr'        => 1,
							'qr_target'      => 'tracking',
						),
					),
					array(
						'id'      => 'footer',
						'enabled' => 0,
						'options' => array(
							'show_custom_note' => 1,
						),
					),
				),
				'texts'  => array(
					'title'          => __( 'برچسب ارسال مرسوله پستی', 'rasadkhaneh' ),
					'receiver_title' => __( 'گیرنده مرسوله', 'rasadkhaneh' ),
					'sender_title'   => __( 'فرستنده', 'rasadkhaneh' ),
					'cod_label'      => __( 'پس‌کرایه / پرداخت در محل', 'rasadkhaneh' ),
					'paid_label'     => __( 'پرداخت‌شده', 'rasadkhaneh' ),
					'footer_note'    => '',
					'custom_qr_url'  => '',
				),
			),
			'invoice'               => array(
				'preset' => 'modern',
				'paper'  => array(
					'size'        => 'a4',
					'orientation' => 'portrait',
					'per_page'    => 1,
					'margin_mm'   => 10,
				),
				'style'  => array(
					'font_size'      => 12.5,
					'accent_color'   => '#e01b48',
					'border_radius'  => 10,
					'header_layout'  => 'split',
					'digits'         => 'fa',
					'show_watermark' => 0,
					'logo_width_px'  => 120,
					'stamp_width_px' => 110,
					'stamp_opacity'  => 85,
				),
				'blocks' => array(
					array(
						'id'      => 'header',
						'enabled' => 1,
						'options' => array(
							'show_logo'       => 1,
							'show_store_name' => 1,
							'show_title'      => 1,
							'show_order_meta' => 1,
							'show_status'     => 1,
						),
					),
					array(
						'id'      => 'parties',
						'enabled' => 1,
						'options' => array(
							'show_seller'           => 1,
							'show_seller_tax_ids'   => 0,
							'show_buyer'            => 1,
							'show_buyer_email'      => 1,
							'show_shipping_payment' => 1,
							'show_tracking_code'    => 1,
						),
					),
					array(
						'id'      => 'note',
						'enabled' => 1,
						'options' => array(
							'show_customer_note' => 1,
						),
					),
					array(
						'id'      => 'items_table',
						'enabled' => 1,
						'options' => array(
							'show_row_num'       => 1,
							'show_thumb'         => 0,
							'show_sku'           => 1,
							'show_meta'          => 1,
							'show_unit_price'    => 1,
							'show_line_discount' => 0,
						),
					),
					array(
						'id'      => 'totals',
						'enabled' => 1,
						'options' => array(
							'show_subtotal'        => 1,
							'show_shipping'        => 1,
							'show_discount'        => 1,
							'show_tax'             => 1,
							'show_fees'            => 1,
							'show_refunded'        => 1,
							'show_amount_in_words' => 1,
						),
					),
					array(
						'id'      => 'signatures',
						'enabled' => 1,
						'options' => array(
							'show_stamp'       => 1,
							'show_seller_sign' => 1,
							'show_buyer_sign'  => 0,
						),
					),
					array(
						'id'      => 'codes',
						'enabled' => 1,
						'options' => array(
							'show_qr'      => 1,
							'qr_target'    => 'tracking',
							'show_barcode' => 0,
						),
					),
					array(
						'id'      => 'footer',
						'enabled' => 1,
						'options' => array(
							'show_policy'    => 1,
							'show_thank_you' => 1,
							'show_contact'   => 1,
						),
					),
				),
				'texts'  => array(
					'title'         => __( 'صورت‌حساب فروش کالا و خدمات', 'rasadkhaneh' ),
					'subtitle'      => '',
					'seller_title'  => __( 'مشخصات فروشنده', 'rasadkhaneh' ),
					'buyer_title'   => __( 'مشخصات خریدار', 'rasadkhaneh' ),
					'policy_text'   => '',
					'thank_you'     => __( 'از اعتماد و خرید شما سپاسگزاریم.', 'rasadkhaneh' ),
					'footer_note'   => '',
					'custom_qr_url' => '',
				),
			),
		);
	}

	/**
	 * Built-in starter presets for each of the 3 document studios.
	 *
	 * @return array
	 */
	public static function get_presets() {
		return array(
			'thermal' => array(
				array(
					'id'          => 'classic',
					'label'       => __( 'کلاسیک ۸۰ میلی‌متری', 'rasadkhaneh' ),
					'description' => __( 'چیدمان استاندارد فروشگاهی با بارکد و QR پیگیری', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'width_mm' => 80, 'margin_x_mm' => 3, 'copy_mode' => 'customer' ),
						'style' => array( 'font_size' => 12, 'divider_style' => 'dashed', 'items_layout' => 'two-line' ),
					),
				),
				array(
					'id'          => 'compact58',
					'label'       => __( 'فشرده ۵۸ میلی‌متری', 'rasadkhaneh' ),
					'description' => __( 'بهینه‌شده برای پرینترهای رول باریک و صرفه‌جویی در کاغذ', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'width_mm' => 58, 'margin_x_mm' => 2, 'feed_bottom_mm' => 8, 'copy_mode' => 'customer' ),
						'style' => array( 'font_size' => 10.5, 'line_height' => 1.4, 'divider_style' => 'dotted', 'items_layout' => 'two-line', 'logo_width_px' => 84 ),
					),
				),
				array(
					'id'          => 'courier',
					'label'       => __( 'نسخه پیک و انبار', 'rasadkhaneh' ),
					'description' => __( 'تمرکز روی اقلام، آدرس و مبلغ پس‌کرایه برای تحویل سریع', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'width_mm' => 80, 'margin_x_mm' => 3, 'copy_mode' => 'courier' ),
						'style' => array( 'font_size' => 12.5, 'divider_style' => 'solid', 'items_layout' => 'two-line' ),
					),
				),
			),
			'label'   => array(
				array(
					'id'          => 'post_standard',
					'label'       => __( 'پست پیشتاز استاندارد', 'rasadkhaneh' ),
					'description' => __( 'مناسب رول حرارتی ۱۰×۱۵ با کد پستی درشت و باکس پس‌کرایه', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'size' => '100x150', 'orientation' => 'portrait', 'per_page' => 1 ),
						'style' => array( 'font_size' => 13, 'border_style' => 'solid', 'border_radius' => 10, 'monochrome' => 1 ),
					),
				),
				array(
					'id'          => 'a4_four_up',
					'label'       => __( 'چهار برچسب در A4', 'rasadkhaneh' ),
					'description' => __( 'چاپ ۴ مرسوله روی یک برگ A4 همراه با خط برش قیچی', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'size' => 'a4', 'orientation' => 'portrait', 'per_page' => 4, 'show_cut_guides' => 1 ),
						'style' => array( 'font_size' => 11.5, 'border_style' => 'dashed', 'border_radius' => 6, 'monochrome' => 1 ),
					),
				),
				array(
					'id'          => 'express_modern',
					'label'       => __( 'تیپاکس / چاپار مدرن', 'rasadkhaneh' ),
					'description' => __( 'کنتراست بالا، بارکد عریض و اطلاعات فرستنده فشرده', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'size' => '100x150', 'orientation' => 'portrait', 'per_page' => 1 ),
						'style' => array( 'font_size' => 13.5, 'border_style' => 'solid', 'border_radius' => 14, 'monochrome' => 0, 'accent_color' => '#111827' ),
					),
				),
			),
			'invoice' => array(
				array(
					'id'          => 'modern',
					'label'       => __( 'مدرن مینیمال (A4)', 'rasadkhaneh' ),
					'description' => __( 'طراحی تمیز با رنگ برند، QR پیگیری و مهر فروشگاه', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'size' => 'a4', 'orientation' => 'portrait', 'per_page' => 1 ),
						'style' => array( 'font_size' => 12.5, 'border_radius' => 10, 'header_layout' => 'split' ),
					),
				),
				array(
					'id'          => 'official',
					'label'       => __( 'رسمی و حسابداری', 'rasadkhaneh' ),
					'description' => __( 'جدول خط‌کشی‌شده کامل همراه با شناسه اقتصادی و مبلغ به حروف', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'size' => 'a4', 'orientation' => 'portrait', 'per_page' => 1 ),
						'style' => array( 'font_size' => 12, 'accent_color' => '#1e293b', 'border_radius' => 4, 'header_layout' => 'boxed' ),
					),
				),
				array(
					'id'          => 'compact_a5',
					'label'       => __( 'فشرده A5 (دوتایی در A4)', 'rasadkhaneh' ),
					'description' => __( 'مناسب چاپ ۲ فاکتور روی یک برگ A4 یا برگه A5 جداگانه', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'size' => 'a5', 'orientation' => 'landscape', 'per_page' => 2, 'margin_mm' => 7 ),
						'style' => array( 'font_size' => 11, 'border_radius' => 8, 'header_layout' => 'split' ),
					),
				),
			),
		);
	}

	/**
	 * Memoized, sanitized print settings for the current request.
	 *
	 * @return array
	 */
	public function get_settings() {
		$raw = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}
		$hash = md5( serialize( $raw ) );
		if ( null === self::$settings_memo || self::$settings_hash !== $hash ) {
			self::$settings_memo = $this->sanitize_settings( $raw );
			self::$settings_hash = $hash;
		}
		return self::$settings_memo;
	}

	/**
	 * Resolve effective shared branding with automatic fallback to legacy
	 * Rasadkhaneh sender settings and WooCommerce store details.
	 *
	 * @param array|null $settings Optional print settings array.
	 * @return array
	 */
	public function get_effective_shared( $settings = null ) {
		if ( null === $settings ) {
			$settings = $this->get_settings();
		}
		$shared = isset( $settings['shared'] ) && is_array( $settings['shared'] ) ? $settings['shared'] : array();
		$store  = class_exists( 'Rasadkhaneh_Admin' ) ? Rasadkhaneh_Admin::instance()->get_store_info() : array();

		$logo_url  = ! empty( $shared['logo_url'] ) ? $shared['logo_url'] : '';
		$stamp_url = ! empty( $shared['stamp_url'] ) ? $shared['stamp_url'] : '';
		if ( '' === $logo_url && ! empty( $shared['logo_id'] ) ) {
			$src = wp_get_attachment_image_url( (int) $shared['logo_id'], 'medium' );
			if ( $src ) {
				$logo_url = $src;
			}
		}
		if ( '' === $stamp_url && ! empty( $shared['stamp_id'] ) ) {
			$src = wp_get_attachment_image_url( (int) $shared['stamp_id'], 'medium' );
			if ( $src ) {
				$stamp_url = $src;
			}
		}

		return array(
			'store_name'      => '' !== (string) ( $shared['store_name'] ?? '' ) ? $shared['store_name'] : ( $store['name'] ?? get_bloginfo( 'name' ) ),
			'tagline'         => (string) ( $shared['tagline'] ?? '' ),
			'phone'           => '' !== (string) ( $shared['phone'] ?? '' ) ? $shared['phone'] : ( $store['phone'] ?? '' ),
			'address'         => '' !== (string) ( $shared['address'] ?? '' ) ? $shared['address'] : ( $store['address'] ?? '' ),
			'postcode'        => '' !== (string) ( $shared['postcode'] ?? '' ) ? $shared['postcode'] : ( $store['postcode'] ?? '' ),
			'website'         => '' !== (string) ( $shared['website'] ?? '' ) ? $shared['website'] : preg_replace( '#^https?://#i', '', rtrim( home_url(), '/' ) ),
			'instagram'       => (string) ( $shared['instagram'] ?? '' ),
			'economic_code'   => (string) ( $shared['economic_code'] ?? '' ),
			'national_id'     => (string) ( $shared['national_id'] ?? '' ),
			'registration_no' => (string) ( $shared['registration_no'] ?? '' ),
			'logo_id'         => (int) ( $shared['logo_id'] ?? 0 ),
			'logo_url'        => $logo_url,
			'stamp_id'        => (int) ( $shared['stamp_id'] ?? 0 ),
			'stamp_url'       => $stamp_url,
		);
	}

	/**
	 * Safe payload for wp_localize_script in the admin dashboard.
	 *
	 * @return array
	 */
	public function get_browser_payload() {
		$settings = $this->get_settings();
		return array(
			'settings'        => $settings,
			'effectiveShared' => $this->get_effective_shared( $settings ),
			'presets'         => self::get_presets(),
		);
	}

	/**
	 * Safe invoice-only configuration for the public customer tracking page.
	 *
	 * @return array|null Returns null when syncing to tracking page is disabled.
	 */
	public function get_customer_invoice_config() {
		$settings = $this->get_settings();
		if ( empty( $settings['sync_tracking_invoice'] ) ) {
			return null;
		}
		return array(
			'shared'  => $this->get_effective_shared( $settings ),
			'invoice' => $settings['invoice'],
		);
	}

	/**
	 * Deeply sanitize and normalize print studio settings against the default schema.
	 *
	 * @param array $raw Incoming settings array.
	 * @return array
	 */
	public function sanitize_settings( $raw ) {
		$defaults = self::get_defaults();
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}

		$out = array(
			'schema_version'        => self::SCHEMA_VERSION,
			'quick_print_default'   => $this->sanitize_enum( $raw['quick_print_default'] ?? $defaults['quick_print_default'], array( 'thermal', 'label', 'invoice' ), 'invoice' ),
			'auto_mark_printed'     => isset( $raw['auto_mark_printed'] ) ? ( ! empty( $raw['auto_mark_printed'] ) ? 1 : 0 ) : $defaults['auto_mark_printed'],
			'sync_tracking_invoice' => isset( $raw['sync_tracking_invoice'] ) ? ( ! empty( $raw['sync_tracking_invoice'] ) ? 1 : 0 ) : $defaults['sync_tracking_invoice'],
		);

		$out['shared']  = $this->sanitize_shared( $raw['shared'] ?? array(), $defaults['shared'] );
		$out['thermal'] = $this->sanitize_thermal( $raw['thermal'] ?? array(), $defaults['thermal'] );
		$out['label']   = $this->sanitize_label( $raw['label'] ?? array(), $defaults['label'] );
		$out['invoice'] = $this->sanitize_invoice( $raw['invoice'] ?? array(), $defaults['invoice'] );

		return $out;
	}

	private function sanitize_shared( $in, $def ) {
		if ( ! is_array( $in ) ) {
			$in = array();
		}
		$logo_id   = absint( $in['logo_id'] ?? $def['logo_id'] );
		$stamp_id  = absint( $in['stamp_id'] ?? $def['stamp_id'] );
		$logo_url  = $this->sanitize_image_url( $in['logo_url'] ?? $def['logo_url'], $logo_id );
		$stamp_url = $this->sanitize_image_url( $in['stamp_url'] ?? $def['stamp_url'], $stamp_id );

		return array(
			'store_name'      => sanitize_text_field( (string) ( $in['store_name'] ?? $def['store_name'] ) ),
			'tagline'         => sanitize_text_field( (string) ( $in['tagline'] ?? $def['tagline'] ) ),
			'phone'           => sanitize_text_field( (string) ( $in['phone'] ?? $def['phone'] ) ),
			'address'         => sanitize_textarea_field( (string) ( $in['address'] ?? $def['address'] ) ),
			'postcode'        => sanitize_text_field( (string) ( $in['postcode'] ?? $def['postcode'] ) ),
			'website'         => sanitize_text_field( (string) ( $in['website'] ?? $def['website'] ) ),
			'instagram'       => ltrim( sanitize_text_field( (string) ( $in['instagram'] ?? $def['instagram'] ) ), '@' ),
			'economic_code'   => sanitize_text_field( (string) ( $in['economic_code'] ?? $def['economic_code'] ) ),
			'national_id'     => sanitize_text_field( (string) ( $in['national_id'] ?? $def['national_id'] ) ),
			'registration_no' => sanitize_text_field( (string) ( $in['registration_no'] ?? $def['registration_no'] ) ),
			'logo_id'         => $logo_id,
			'logo_url'        => $logo_url,
			'stamp_id'        => $stamp_id,
			'stamp_url'       => $stamp_url,
		);
	}

	private function sanitize_thermal( $in, $def ) {
		if ( ! is_array( $in ) ) {
			$in = array();
		}
		$paper = is_array( $in['paper'] ?? null ) ? $in['paper'] : array();
		$style = is_array( $in['style'] ?? null ) ? $in['style'] : array();
		$texts = is_array( $in['texts'] ?? null ) ? $in['texts'] : array();

		$width_mm = (int) ( $paper['width_mm'] ?? $def['paper']['width_mm'] );
		if ( ! in_array( $width_mm, array( 58, 72, 80, 0 ), true ) ) {
			$width_mm = 80;
		}

		return array(
			'preset' => $this->sanitize_enum( $in['preset'] ?? $def['preset'], array( 'classic', 'compact58', 'courier', 'custom' ), 'classic' ),
			'paper'  => array(
				'width_mm'        => $width_mm,
				'custom_width_mm' => $this->clamp_int( $paper['custom_width_mm'] ?? $def['paper']['custom_width_mm'], 48, 120 ),
				'margin_x_mm'     => $this->clamp_int( $paper['margin_x_mm'] ?? $def['paper']['margin_x_mm'], 0, 10 ),
				'margin_y_mm'     => $this->clamp_int( $paper['margin_y_mm'] ?? $def['paper']['margin_y_mm'], 0, 12 ),
				'feed_bottom_mm'  => $this->clamp_int( $paper['feed_bottom_mm'] ?? $def['paper']['feed_bottom_mm'], 0, 35 ),
				'copies'          => $this->clamp_int( $paper['copies'] ?? $def['paper']['copies'], 1, 3 ),
				'copy_mode'       => $this->sanitize_enum( $paper['copy_mode'] ?? $def['paper']['copy_mode'], array( 'customer', 'courier', 'both' ), 'customer' ),
			),
			'style'  => array(
				'font_size'      => $this->clamp_float( $style['font_size'] ?? $def['style']['font_size'], 9.0, 16.0 ),
				'line_height'    => $this->clamp_float( $style['line_height'] ?? $def['style']['line_height'], 1.2, 2.0 ),
				'divider_style'  => $this->sanitize_enum( $style['divider_style'] ?? $def['style']['divider_style'], array( 'dashed', 'dotted', 'solid', 'double', 'none' ), 'dashed' ),
				'high_contrast'  => isset( $style['high_contrast'] ) ? ( ! empty( $style['high_contrast'] ) ? 1 : 0 ) : $def['style']['high_contrast'],
				'digits'         => $this->sanitize_enum( $style['digits'] ?? $def['style']['digits'], array( 'fa', 'en' ), 'fa' ),
				'items_layout'   => $this->sanitize_enum( $style['items_layout'] ?? $def['style']['items_layout'], array( 'two-line', 'table' ), 'two-line' ),
				'logo_width_px'  => $this->clamp_int( $style['logo_width_px'] ?? $def['style']['logo_width_px'], 40, 220 ),
				'logo_grayscale' => isset( $style['logo_grayscale'] ) ? ( ! empty( $style['logo_grayscale'] ) ? 1 : 0 ) : $def['style']['logo_grayscale'],
			),
			'blocks' => $this->sanitize_blocks( $in['blocks'] ?? null, $def['blocks'] ),
			'texts'  => array(
				'header_note'   => sanitize_textarea_field( (string) ( $texts['header_note'] ?? $def['texts']['header_note'] ) ),
				'thank_you'     => sanitize_text_field( (string) ( $texts['thank_you'] ?? $def['texts']['thank_you'] ) ),
				'footer_note'   => sanitize_textarea_field( (string) ( $texts['footer_note'] ?? $def['texts']['footer_note'] ) ),
				'qr_label'      => sanitize_text_field( (string) ( $texts['qr_label'] ?? $def['texts']['qr_label'] ) ),
				'custom_qr_url' => esc_url_raw( trim( (string) ( $texts['custom_qr_url'] ?? $def['texts']['custom_qr_url'] ) ) ),
			),
		);
	}

	private function sanitize_label( $in, $def ) {
		if ( ! is_array( $in ) ) {
			$in = array();
		}
		$paper = is_array( $in['paper'] ?? null ) ? $in['paper'] : array();
		$style = is_array( $in['style'] ?? null ) ? $in['style'] : array();
		$texts = is_array( $in['texts'] ?? null ) ? $in['texts'] : array();

		$per_page = (int) ( $paper['per_page'] ?? $def['paper']['per_page'] );
		if ( ! in_array( $per_page, array( 1, 2, 4 ), true ) ) {
			$per_page = 1;
		}

		return array(
			'preset' => $this->sanitize_enum( $in['preset'] ?? $def['preset'], array( 'post_standard', 'a4_four_up', 'express_modern', 'custom' ), 'post_standard' ),
			'paper'  => array(
				'size'            => $this->sanitize_enum( $paper['size'] ?? $def['paper']['size'], array( '100x150', '100x100', '75x100', 'a6', 'a5', 'a4' ), '100x150' ),
				'orientation'     => $this->sanitize_enum( $paper['orientation'] ?? $def['paper']['orientation'], array( 'portrait', 'landscape' ), 'portrait' ),
				'per_page'        => $per_page,
				'margin_mm'       => $this->clamp_int( $paper['margin_mm'] ?? $def['paper']['margin_mm'], 0, 15 ),
				'show_cut_guides' => isset( $paper['show_cut_guides'] ) ? ( ! empty( $paper['show_cut_guides'] ) ? 1 : 0 ) : $def['paper']['show_cut_guides'],
			),
			'style'  => array(
				'font_size'     => $this->clamp_float( $style['font_size'] ?? $def['style']['font_size'], 9.5, 17.0 ),
				'accent_color'  => $this->sanitize_hex( $style['accent_color'] ?? $def['style']['accent_color'], '#111111' ),
				'border_style'  => $this->sanitize_enum( $style['border_style'] ?? $def['style']['border_style'], array( 'solid', 'dashed', 'none' ), 'solid' ),
				'border_radius' => $this->clamp_int( $style['border_radius'] ?? $def['style']['border_radius'], 0, 20 ),
				'monochrome'    => isset( $style['monochrome'] ) ? ( ! empty( $style['monochrome'] ) ? 1 : 0 ) : $def['style']['monochrome'],
				'digits'        => $this->sanitize_enum( $style['digits'] ?? $def['style']['digits'], array( 'fa', 'en' ), 'fa' ),
				'logo_width_px' => $this->clamp_int( $style['logo_width_px'] ?? $def['style']['logo_width_px'], 36, 180 ),
			),
			'blocks' => $this->sanitize_blocks( $in['blocks'] ?? null, $def['blocks'] ),
			'texts'  => array(
				'title'          => sanitize_text_field( (string) ( $texts['title'] ?? $def['texts']['title'] ) ),
				'receiver_title' => sanitize_text_field( (string) ( $texts['receiver_title'] ?? $def['texts']['receiver_title'] ) ),
				'sender_title'   => sanitize_text_field( (string) ( $texts['sender_title'] ?? $def['texts']['sender_title'] ) ),
				'cod_label'      => sanitize_text_field( (string) ( $texts['cod_label'] ?? $def['texts']['cod_label'] ) ),
				'paid_label'     => sanitize_text_field( (string) ( $texts['paid_label'] ?? $def['texts']['paid_label'] ) ),
				'footer_note'    => sanitize_textarea_field( (string) ( $texts['footer_note'] ?? $def['texts']['footer_note'] ) ),
				'custom_qr_url'  => esc_url_raw( trim( (string) ( $texts['custom_qr_url'] ?? $def['texts']['custom_qr_url'] ) ) ),
			),
		);
	}

	private function sanitize_invoice( $in, $def ) {
		if ( ! is_array( $in ) ) {
			$in = array();
		}
		$paper = is_array( $in['paper'] ?? null ) ? $in['paper'] : array();
		$style = is_array( $in['style'] ?? null ) ? $in['style'] : array();
		$texts = is_array( $in['texts'] ?? null ) ? $in['texts'] : array();

		$per_page = (int) ( $paper['per_page'] ?? $def['paper']['per_page'] );
		if ( ! in_array( $per_page, array( 1, 2 ), true ) ) {
			$per_page = 1;
		}

		return array(
			'preset' => $this->sanitize_enum( $in['preset'] ?? $def['preset'], array( 'modern', 'official', 'compact_a5', 'custom' ), 'modern' ),
			'paper'  => array(
				'size'        => $this->sanitize_enum( $paper['size'] ?? $def['paper']['size'], array( 'a4', 'a5' ), 'a4' ),
				'orientation' => $this->sanitize_enum( $paper['orientation'] ?? $def['paper']['orientation'], array( 'portrait', 'landscape' ), 'portrait' ),
				'per_page'    => $per_page,
				'margin_mm'   => $this->clamp_int( $paper['margin_mm'] ?? $def['paper']['margin_mm'], 4, 22 ),
			),
			'style'  => array(
				'font_size'      => $this->clamp_float( $style['font_size'] ?? $def['style']['font_size'], 10.0, 16.0 ),
				'accent_color'   => $this->sanitize_hex( $style['accent_color'] ?? $def['style']['accent_color'], '#e01b48' ),
				'border_radius'  => $this->clamp_int( $style['border_radius'] ?? $def['style']['border_radius'], 0, 20 ),
				'header_layout'  => $this->sanitize_enum( $style['header_layout'] ?? $def['style']['header_layout'], array( 'split', 'centered', 'boxed' ), 'split' ),
				'digits'         => $this->sanitize_enum( $style['digits'] ?? $def['style']['digits'], array( 'fa', 'en' ), 'fa' ),
				'show_watermark' => isset( $style['show_watermark'] ) ? ( ! empty( $style['show_watermark'] ) ? 1 : 0 ) : $def['style']['show_watermark'],
				'logo_width_px'  => $this->clamp_int( $style['logo_width_px'] ?? $def['style']['logo_width_px'], 48, 240 ),
				'stamp_width_px' => $this->clamp_int( $style['stamp_width_px'] ?? $def['style']['stamp_width_px'], 60, 220 ),
				'stamp_opacity'  => $this->clamp_int( $style['stamp_opacity'] ?? $def['style']['stamp_opacity'], 20, 100 ),
			),
			'blocks' => $this->sanitize_blocks( $in['blocks'] ?? null, $def['blocks'] ),
			'texts'  => array(
				'title'         => sanitize_text_field( (string) ( $texts['title'] ?? $def['texts']['title'] ) ),
				'subtitle'      => sanitize_text_field( (string) ( $texts['subtitle'] ?? $def['texts']['subtitle'] ) ),
				'seller_title'  => sanitize_text_field( (string) ( $texts['seller_title'] ?? $def['texts']['seller_title'] ) ),
				'buyer_title'   => sanitize_text_field( (string) ( $texts['buyer_title'] ?? $def['texts']['buyer_title'] ) ),
				'policy_text'   => sanitize_textarea_field( (string) ( $texts['policy_text'] ?? $def['texts']['policy_text'] ) ),
				'thank_you'     => sanitize_text_field( (string) ( $texts['thank_you'] ?? $def['texts']['thank_you'] ) ),
				'footer_note'   => sanitize_textarea_field( (string) ( $texts['footer_note'] ?? $def['texts']['footer_note'] ) ),
				'custom_qr_url' => esc_url_raw( trim( (string) ( $texts['custom_qr_url'] ?? $def['texts']['custom_qr_url'] ) ) ),
			),
		);
	}

	/**
	 * Preserve user-defined block ordering while enforcing known block IDs and option types.
	 *
	 * @param mixed $incoming      Incoming blocks array.
	 * @param array $default_blocks Canonical default blocks.
	 * @return array
	 */
	private function sanitize_blocks( $incoming, $default_blocks ) {
		$by_id = array();
		foreach ( $default_blocks as $blk ) {
			$by_id[ $blk['id'] ] = $blk;
		}

		$result = array();
		$seen   = array();

		if ( is_array( $incoming ) ) {
			foreach ( $incoming as $row ) {
				if ( ! is_array( $row ) || empty( $row['id'] ) ) {
					continue;
				}
				$id = sanitize_key( (string) $row['id'] );
				if ( ! isset( $by_id[ $id ] ) || isset( $seen[ $id ] ) ) {
					continue;
				}
				$seen[ $id ] = true;
				$def_blk     = $by_id[ $id ];
				$result[]    = array(
					'id'      => $id,
					'enabled' => isset( $row['enabled'] ) ? ( ! empty( $row['enabled'] ) ? 1 : 0 ) : $def_blk['enabled'],
					'options' => $this->sanitize_block_options( $row['options'] ?? array(), $def_blk['options'] ),
				);
			}
		}

		// Append any newly introduced default blocks not yet present in saved data.
		foreach ( $default_blocks as $blk ) {
			if ( ! isset( $seen[ $blk['id'] ] ) ) {
				$result[] = $blk;
			}
		}

		return $result;
	}

	private function sanitize_block_options( $in, $def ) {
		if ( ! is_array( $in ) ) {
			$in = array();
		}
		$enums = array(
			'align'          => array( 'right', 'center', 'left' ),
			'barcode_source' => array( 'order_number', 'tracking_code', 'tracking_or_order' ),
			'qr_target'      => array( 'tracking', 'site', 'custom' ),
		);

		$out = array();
		foreach ( $def as $k => $default_val ) {
			if ( ! array_key_exists( $k, $in ) ) {
				$out[ $k ] = $default_val;
				continue;
			}
			$val = $in[ $k ];
			if ( isset( $enums[ $k ] ) ) {
				$out[ $k ] = $this->sanitize_enum( $val, $enums[ $k ], $default_val );
			} elseif ( 'qr_size' === $k ) {
				$out[ $k ] = $this->clamp_int( $val, 64, 160 );
			} elseif ( 'max_items' === $k ) {
				$out[ $k ] = $this->clamp_int( $val, 1, 20 );
			} elseif ( is_int( $default_val ) ) {
				$out[ $k ] = ! empty( $val ) ? 1 : 0;
			} else {
				$out[ $k ] = sanitize_text_field( (string) $val );
			}
		}
		return $out;
	}

	private function sanitize_enum( $val, $allowed, $fallback ) {
		$val = is_scalar( $val ) ? trim( (string) $val ) : '';
		return in_array( $val, $allowed, true ) ? $val : $fallback;
	}

	private function sanitize_hex( $val, $fallback ) {
		$hex = trim( (string) $val );
		return preg_match( '/^#[0-9a-fA-F]{6}$/', $hex ) ? strtolower( $hex ) : $fallback;
	}

	private function sanitize_image_url( $url, $attachment_id = 0 ) {
		$clean = esc_url_raw( trim( (string) $url ), array( 'http', 'https' ) );
		if ( '' === $clean && $attachment_id > 0 ) {
			$src = wp_get_attachment_image_url( $attachment_id, 'medium' );
			if ( $src ) {
				$clean = esc_url_raw( $src, array( 'http', 'https' ) );
			}
		}
		return $clean;
	}

	private function clamp_int( $val, $min, $max ) {
		return max( $min, min( $max, (int) $val ) );
	}

	private function clamp_float( $val, $min, $max ) {
		return round( max( (float) $min, min( (float) $max, (float) $val ) ), 2 );
	}

	/**
	 * Keep legacy rasadkhaneh_settings sender_phone / sender_address synced when edited in Print Studio.
	 *
	 * @param array $shared Sanitized shared branding array.
	 */
	private function sync_legacy_sender_fields( $shared ) {
		$main = get_option( 'rasadkhaneh_settings', array() );
		if ( ! is_array( $main ) ) {
			$main = array();
		}
		$changed = false;
		if ( isset( $shared['phone'] ) && ( (string) ( $main['sender_phone'] ?? '' ) !== (string) $shared['phone'] ) ) {
			$main['sender_phone'] = $shared['phone'];
			$changed              = true;
		}
		if ( isset( $shared['address'] ) && ( (string) ( $main['sender_address'] ?? '' ) !== (string) $shared['address'] ) ) {
			$main['sender_address'] = $shared['address'];
			$changed                = true;
		}
		if ( $changed ) {
			update_option( 'rasadkhaneh_settings', $main, false );
		}
	}

	/* ================= AJAX Handlers ================= */

	public function rasadkhaneh_get_print_settings() {
		$this->verify();
		wp_send_json_success( $this->get_browser_payload() );
	}

	public function rasadkhaneh_save_print_settings() {
		$this->verify();

		$payload = $_POST['settings'] ?? null; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( is_string( $payload ) ) {
			$decoded = json_decode( wp_unslash( $payload ), true );
			if ( ! is_array( $decoded ) ) {
				wp_send_json_error( array( 'message' => __( 'فرمت تنظیمات ارسالی معتبر نیست.', 'rasadkhaneh' ) ), 400 );
			}
			$payload = $decoded;
		} elseif ( is_array( $payload ) ) {
			$payload = wp_unslash( $payload );
		} else {
			wp_send_json_error( array( 'message' => __( 'تنظیماتی برای ذخیره ارسال نشده است.', 'rasadkhaneh' ) ), 400 );
		}

		$clean = $this->sanitize_settings( $payload );
		update_option( self::OPTION_KEY, $clean, false );
		$this->sync_legacy_sender_fields( $clean['shared'] );

		self::$settings_memo = $clean;
		self::$settings_hash = md5( serialize( $clean ) );

		$resp            = $this->get_browser_payload();
		$resp['message'] = __( 'تنظیمات استودیو چاپ با موفقیت ذخیره شد.', 'rasadkhaneh' );
		if ( class_exists( 'Rasadkhaneh_Admin' ) ) {
			$resp['store'] = Rasadkhaneh_Admin::instance()->get_store_info();
		}
		wp_send_json_success( $resp );
	}

	public function rasadkhaneh_reset_print_settings() {
		$this->verify();

		$scope    = sanitize_key( wp_unslash( $_POST['scope'] ?? 'all' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$defaults = self::get_defaults();
		$current  = $this->get_settings();

		if ( in_array( $scope, array( 'shared', 'thermal', 'label', 'invoice' ), true ) ) {
			$current[ $scope ] = $defaults[ $scope ];
			$updated           = $this->sanitize_settings( $current );
		} else {
			$updated = $defaults;
		}

		update_option( self::OPTION_KEY, $updated, false );
		self::$settings_memo = $updated;
		self::$settings_hash = md5( serialize( $updated ) );

		$resp            = $this->get_browser_payload();
		$resp['message'] = __( 'تنظیمات به حالت پیش‌فرض بازگردانی شد.', 'rasadkhaneh' );
		wp_send_json_success( $resp );
	}

	public function rasadkhaneh_mark_printed() {
		$this->verify();

		$ids      = isset( $_POST['ids'] ) ? array_map( 'absint', (array) $_POST['ids'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$ids      = array_values( array_unique( array_filter( $ids ) ) );
		$doc_type = sanitize_key( wp_unslash( $_POST['doc_type'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( empty( $ids ) || ! in_array( $doc_type, array( 'thermal', 'label', 'invoice' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'اطلاعات ثبت وضعیت چاپ نامعتبر است.', 'rasadkhaneh' ) ), 400 );
		}

		$ids     = array_slice( $ids, 0, 50 );
		$now_ts  = current_time( 'timestamp' );
		$updated = array();

		foreach ( $ids as $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
				continue;
			}
			$meta = $order->get_meta( self::PRINTED_META_KEY, true );
			if ( ! is_array( $meta ) ) {
				$meta = array();
			}
			$meta[ $doc_type ] = $now_ts;
			$order->update_meta_data( self::PRINTED_META_KEY, $meta );
			$order->save_meta_data();
			$updated[ $order_id ] = $meta;
		}

		wp_send_json_success(
			array(
				'docType' => $doc_type,
				'updated' => $updated,
			)
		);
	}
}
