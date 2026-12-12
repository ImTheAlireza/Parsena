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
	const SHARE_TOKEN_META   = '_rasadkhaneh_invoice_share_token';
	const SHARE_CREATED_META = '_rasadkhaneh_invoice_share_created';
	const SHARE_EXPIRES_META = '_rasadkhaneh_invoice_share_expires';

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
			'rasadkhaneh_get_invoice_share_link',
			'rasadkhaneh_revoke_invoice_share_link',
		);
		foreach ( $actions as $action ) {
			add_action( 'wp_ajax_' . $action, array( $this, $action ) );
		}
		add_action( 'template_redirect', array( $this, 'maybe_render_public_invoice' ), 1 );
	}

	/**
	 * Verify admin capability and nonce for Print Studio AJAX actions.
	 */
	private function verify( $caps = array( 'rh_manage_print' ) ) {
		if ( class_exists( 'Rasadkhaneh_Roles' ) ) {
			$allowed = false;
			foreach ( (array) $caps as $cap ) {
				if ( Rasadkhaneh_Roles::can( (string) $cap ) ) {
					$allowed = true;
					break;
				}
			}
		} else {
			$allowed = current_user_can( 'manage_woocommerce' );
		}
		if ( ! $allowed ) {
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
			'invoice_share_default_ttl' => 30,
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
					'show_watermark'    => 0,
					'watermark_opacity' => 62,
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
			'certificate'           => array(
				'preset' => 'modern_light',
				'paper'  => array(
					'aspect'     => 'square',
					'padding_px' => 32,
					'radius_px'  => 24,
				),
				'style'  => array(
					'theme'          => 'light',
					'accent_color'   => '#e11d48',
					'bg_color'       => '#ffffff',
					'surface_color'  => '#f8fafc',
					'text_color'     => '#0f172a',
					'font_scale'     => 1,
					'digits'         => 'fa',
					'border_style'   => 'subtle',
					'logo_height_px' => 46,
				),
				'blocks' => array(
					array(
						'id'      => 'header',
						'enabled' => 1,
						'opts'    => array(
							'show_logo'           => 1,
							'show_store_name'     => 1,
							'show_subtitle'       => 1,
							'show_verified_badge' => 1,
						),
					),
					array(
						'id'      => 'tracking_hero',
						'enabled' => 1,
						'opts'    => array(
							'show_carrier'      => 1,
							'show_order_number' => 1,
							'show_date'         => 1,
						),
					),
					array(
						'id'      => 'recipient',
						'enabled' => 1,
						'opts'    => array(
							'show_name'     => 1,
							'show_phone'    => 1,
							'mask_phone'    => 1,
							'show_city'     => 1,
							'show_postcode' => 0,
							'show_address'  => 0,
						),
					),
					array(
						'id'      => 'shipment_meta',
						'enabled' => 1,
						'opts'    => array(
							'show_weight'         => 1,
							'show_items_count'    => 1,
							'show_payment_status' => 1,
						),
					),
					array(
						'id'      => 'items_summary',
						'enabled' => 0,
						'opts'    => array(
							'max_items' => 4,
						),
					),
					array(
						'id'      => 'codes',
						'enabled' => 1,
						'opts'    => array(
							'show_barcode'   => 1,
							'show_qr'        => 1,
							'qr_target'      => 'tracking',
							'barcode_height' => 44,
							'qr_size'        => 96,
						),
					),
					array(
						'id'      => 'stamp',
						'enabled' => 1,
						'opts'    => array(
							'show_stamp_img' => 1,
							'show_seal_text' => 1,
						),
					),
					array(
						'id'      => 'footer',
						'enabled' => 1,
						'opts'    => array(
							'show_thank_you' => 1,
							'show_phone'     => 1,
							'show_instagram' => 1,
							'show_website'   => 1,
						),
					),
				),
				'texts'  => array(
					'title'         => __( 'گواهی ثبت و ارسال مرسوله', 'rasadkhaneh' ),
					'subtitle'      => __( 'مرسوله شما با موفقیت تحویل شبکه پستی شد', 'rasadkhaneh' ),
					'badge_text'    => __( 'تأیید ارسال', 'rasadkhaneh' ),
					'seal_text'     => __( 'تحویل به پست شد', 'rasadkhaneh' ),
					'thank_you'     => __( 'از خرید و اعتماد شما سپاسگزاریم؛ برای پیگیری لحظه‌ای، کد QR را اسکن کنید.', 'rasadkhaneh' ),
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
			'certificate' => array(
				array(
					'id'          => 'modern_light',
					'label'       => __( 'مینیمال روشن (مربع)', 'rasadkhaneh' ),
					'description' => __( 'کارت مربع ۱:۱ روشن و خوانا، مناسب واتساپ و تلگرام', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'aspect' => 'square', 'padding_px' => 32, 'radius_px' => 24 ),
						'style' => array( 'theme' => 'light', 'accent_color' => '#e11d48', 'bg_color' => '#ffffff', 'surface_color' => '#f8fafc', 'text_color' => '#0f172a', 'border_style' => 'subtle' ),
					),
				),
				array(
					'id'          => 'midnight_dark',
					'label'       => __( 'دارک مدرن (مربع)', 'rasadkhaneh' ),
					'description' => __( 'تم تیره شیک با کنتراست بالا و رنگ تاکیدی', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'aspect' => 'square', 'padding_px' => 32, 'radius_px' => 24 ),
						'style' => array( 'theme' => 'dark', 'accent_color' => '#fb7185', 'bg_color' => '#11131a', 'surface_color' => '#1b1f2a', 'text_color' => '#f8fafc', 'border_style' => 'subtle' ),
					),
				),
				array(
					'id'          => 'postal_official',
					'label'       => __( 'رسمی پستی (افقی)', 'rasadkhaneh' ),
					'description' => __( 'کارت افقی با حاشیه راه‌راه پستی و ظاهر رسمی', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'aspect' => 'landscape', 'padding_px' => 28, 'radius_px' => 18 ),
						'style' => array( 'theme' => 'postal', 'accent_color' => '#1d4ed8', 'bg_color' => '#fffdf9', 'surface_color' => '#f1f5f9', 'text_color' => '#0f172a', 'border_style' => 'postal_stripes' ),
					),
				),
				array(
					'id'          => 'story_share',
					'label'       => __( 'استوری و موبایل (عمودی)', 'rasadkhaneh' ),
					'description' => __( 'قالب عمودی ۹:۱۶ با پس‌زمینه گرادیانت برای اشتراک در موبایل', 'rasadkhaneh' ),
					'patch'       => array(
						'paper' => array( 'aspect' => 'story', 'padding_px' => 30, 'radius_px' => 26 ),
						'style' => array( 'theme' => 'gradient', 'accent_color' => '#7c3aed', 'bg_color' => '#1e1b4b', 'surface_color' => '#2e2a63', 'text_color' => '#ffffff', 'border_style' => 'none' ),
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
			'invoice_share_default_ttl' => in_array( (int) ( $raw['invoice_share_default_ttl'] ?? $defaults['invoice_share_default_ttl'] ), array( 0, 7, 30, 90 ), true ) ? (int) ( $raw['invoice_share_default_ttl'] ?? $defaults['invoice_share_default_ttl'] ) : 30,
		);

		$out['shared']  = $this->sanitize_shared( $raw['shared'] ?? array(), $defaults['shared'] );
		$out['thermal'] = $this->sanitize_thermal( $raw['thermal'] ?? array(), $defaults['thermal'] );
		$out['label']   = $this->sanitize_label( $raw['label'] ?? array(), $defaults['label'] );
		$out['invoice']     = $this->sanitize_invoice( $raw['invoice'] ?? array(), $defaults['invoice'] );
		$out['certificate'] = $this->sanitize_certificate( $raw['certificate'] ?? array(), $defaults['certificate'] );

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
				'show_watermark'    => isset( $style['show_watermark'] ) ? ( ! empty( $style['show_watermark'] ) ? 1 : 0 ) : $def['style']['show_watermark'],
				'watermark_opacity' => $this->clamp_int( $style['watermark_opacity'] ?? $def['style']['watermark_opacity'], 15, 100 ),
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
	private function sanitize_certificate( $in, $def ) {
		if ( ! is_array( $in ) ) {
			$in = array();
		}
		$paper = is_array( $in['paper'] ?? null ) ? $in['paper'] : array();
		$style = is_array( $in['style'] ?? null ) ? $in['style'] : array();
		$texts = is_array( $in['texts'] ?? null ) ? $in['texts'] : array();

		return array(
			'preset' => $this->sanitize_enum( $in['preset'] ?? $def['preset'], array( 'modern_light', 'midnight_dark', 'postal_official', 'story_share', 'custom' ), 'modern_light' ),
			'paper'  => array(
				'aspect'     => $this->sanitize_enum( $paper['aspect'] ?? $def['paper']['aspect'], array( 'square', 'landscape', 'portrait', 'story' ), 'square' ),
				'padding_px' => $this->clamp_int( $paper['padding_px'] ?? $def['paper']['padding_px'], 16, 60 ),
				'radius_px'  => $this->clamp_int( $paper['radius_px'] ?? $def['paper']['radius_px'], 0, 40 ),
			),
			'style'  => array(
				'theme'          => $this->sanitize_enum( $style['theme'] ?? $def['style']['theme'], array( 'light', 'dark', 'gradient', 'postal' ), 'light' ),
				'accent_color'   => $this->sanitize_hex( $style['accent_color'] ?? $def['style']['accent_color'], '#e11d48' ),
				'bg_color'       => $this->sanitize_hex( $style['bg_color'] ?? $def['style']['bg_color'], '#ffffff' ),
				'surface_color'  => $this->sanitize_hex( $style['surface_color'] ?? $def['style']['surface_color'], '#f8fafc' ),
				'text_color'     => $this->sanitize_hex( $style['text_color'] ?? $def['style']['text_color'], '#0f172a' ),
				'font_scale'     => $this->clamp_float( $style['font_scale'] ?? $def['style']['font_scale'], 0.85, 1.25 ),
				'digits'         => $this->sanitize_enum( $style['digits'] ?? $def['style']['digits'], array( 'fa', 'en' ), 'fa' ),
				'border_style'   => $this->sanitize_enum( $style['border_style'] ?? $def['style']['border_style'], array( 'none', 'subtle', 'double', 'postal_stripes' ), 'subtle' ),
				'logo_height_px' => $this->clamp_int( $style['logo_height_px'] ?? $def['style']['logo_height_px'], 24, 96 ),
			),
			'blocks' => $this->sanitize_blocks( $in['blocks'] ?? array(), $def['blocks'] ),
			'texts'  => array(
				'title'         => sanitize_text_field( (string) ( $texts['title'] ?? $def['texts']['title'] ) ),
				'subtitle'      => sanitize_text_field( (string) ( $texts['subtitle'] ?? $def['texts']['subtitle'] ) ),
				'badge_text'    => sanitize_text_field( (string) ( $texts['badge_text'] ?? $def['texts']['badge_text'] ) ),
				'seal_text'     => sanitize_text_field( (string) ( $texts['seal_text'] ?? $def['texts']['seal_text'] ) ),
				'thank_you'     => sanitize_textarea_field( (string) ( $texts['thank_you'] ?? $def['texts']['thank_you'] ) ),
				'footer_note'   => sanitize_text_field( (string) ( $texts['footer_note'] ?? $def['texts']['footer_note'] ) ),
				'custom_qr_url' => esc_url_raw( (string) ( $texts['custom_qr_url'] ?? $def['texts']['custom_qr_url'] ) ),
			),
		);
	}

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
				$opt_key     = array_key_exists( 'opts', $def_blk ) ? 'opts' : 'options';
				$def_opts    = isset( $def_blk[ $opt_key ] ) && is_array( $def_blk[ $opt_key ] ) ? $def_blk[ $opt_key ] : array();
				$in_opts     = array();
				if ( isset( $row[ $opt_key ] ) && is_array( $row[ $opt_key ] ) && ! empty( $row[ $opt_key ] ) ) {
					$in_opts = $row[ $opt_key ];
				} elseif ( isset( $row['options'] ) && is_array( $row['options'] ) && ! empty( $row['options'] ) ) {
					$in_opts = $row['options'];
				} elseif ( isset( $row['opts'] ) && is_array( $row['opts'] ) && ! empty( $row['opts'] ) ) {
					$in_opts = $row['opts'];
				} elseif ( isset( $row[ $opt_key ] ) && is_array( $row[ $opt_key ] ) ) {
					$in_opts = $row[ $opt_key ];
				}
				$result[]    = array(
					'id'     => $id,
					'enabled' => isset( $row['enabled'] ) ? ( ! empty( $row['enabled'] ) ? 1 : 0 ) : $def_blk['enabled'],
					$opt_key => $this->sanitize_block_options( $in_opts, $def_opts ),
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
		if ( ! is_array( $def ) ) {
			return array();
		}
		if ( ! is_array( $in ) ) {
			$in = array();
		}
		$enums = array(
			'align'          => array( 'right', 'center', 'left' ),
			'barcode_source' => array( 'order_number', 'tracking_code', 'tracking_or_order' ),
			'qr_target'      => array( 'tracking', 'site', 'post_ir', 'custom' ),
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
			} elseif ( 'barcode_height' === $k ) {
				$out[ $k ] = $this->clamp_int( $val, 28, 72 );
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
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'print',
				'action'       => 'print_settings_saved',
				'severity'     => 'info',
				'object_type'  => 'print',
				'object_label' => 'استودیو چاپ',
				'summary'      => __( 'قالب‌ها و تنظیمات استودیو چاپ ذخیره شد', 'rasadkhaneh' ),
			) );
		}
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

		if ( in_array( $scope, array( 'shared', 'thermal', 'label', 'invoice', 'certificate' ), true ) ) {
			$current[ $scope ] = $defaults[ $scope ];
			$updated           = $this->sanitize_settings( $current );
		} else {
			$updated = $defaults;
		}

		update_option( self::OPTION_KEY, $updated, false );
		self::$settings_memo = $updated;
		self::$settings_hash = md5( serialize( $updated ) );

		$resp            = $this->get_browser_payload();
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'print',
				'action'       => 'print_settings_reset',
				'severity'     => 'warning',
				'object_type'  => 'print',
				'object_label' => 'استودیو چاپ',
				'summary'      => sprintf( __( 'تنظیمات استودیو چاپ (%s) به حالت پیش‌فرض بازگردانی شد', 'rasadkhaneh' ), $scope ),
				'details'      => array( 'بخش' => $scope ),
			) );
		}
		$resp['message'] = __( 'تنظیمات به حالت پیش‌فرض بازگردانی شد.', 'rasadkhaneh' );
		wp_send_json_success( $resp );
	}

	public function rasadkhaneh_mark_printed() {
		$this->verify( array( 'rh_manage_shipments', 'rh_manage_print' ) );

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

		if ( ! empty( $updated ) && class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$doc_names = array( 'thermal' => 'فیش حرارتی', 'label' => 'برچسب پستی', 'invoice' => 'فاکتور فروش' );
			$d_lbl     = $doc_names[ $doc_type ] ?? $doc_type;
			$cnt       = count( $updated );
			$first_id  = (int) array_key_first( $updated );
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'shipments',
				'action'       => 'order_printed_' . $doc_type,
				'severity'     => 'info',
				'object_type'  => 'order',
				'object_id'    => 1 === $cnt ? $first_id : 0,
				'object_label' => 1 === $cnt ? ( '#' . $first_id ) : sprintf( __( '%d سفارش', 'rasadkhaneh' ), $cnt ),
				'summary'      => 1 === $cnt
					? sprintf( __( '%1$s سفارش #%2$d چاپ شد', 'rasadkhaneh' ), $d_lbl, $first_id )
					: sprintf( __( '%1$s برای %2$d سفارش به‌صورت گروهی چاپ شد', 'rasadkhaneh' ), $d_lbl, $cnt ),
				'details'      => array( 'نوع سند' => $d_lbl, 'تعداد' => $cnt, 'سفارش‌ها' => implode( '، ', array_keys( $updated ) ) ),
			) );
		}
		wp_send_json_success(
			array(
				'docType' => $doc_type,
				'updated' => $updated,
			)
		);
	}

	/* ================= Public Shareable Invoice Link (No Login Required) ================= */

	/**
	 * Build a public share URL for an order and token.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $token    32-char hex token.
	 * @return string
	 */
	public static function build_share_url( $order_id, $token ) {
		return add_query_arg(
			array(
				'rasadkhaneh_invoice' => absint( $order_id ),
				'token'               => $token,
			),
			home_url( '/' )
		);
	}

	/**
	 * Return active share info for an order if a non-expired token already exists.
	 *
	 * @param WC_Order $order WooCommerce order.
	 * @return array|null
	 */
	public static function get_existing_share_info( $order ) {
		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			return null;
		}
		$token = (string) $order->get_meta( self::SHARE_TOKEN_META, true );
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $token ) ) {
			return null;
		}
		$created = (int) $order->get_meta( self::SHARE_CREATED_META, true );
		$expires = (int) $order->get_meta( self::SHARE_EXPIRES_META, true );
		$expired = ( $expires > 0 && time() > $expires );
		return array(
			'url'       => self::build_share_url( $order->get_id(), $token ),
			'createdAt' => $created,
			'expiresAt' => $expires,
			'isExpired' => $expired,
		);
	}

	/**
	 * Generate a cryptographically secure 32-char hex token.
	 *
	 * @return string
	 */
	private function generate_token() {
		try {
			return bin2hex( random_bytes( 16 ) );
		} catch ( Exception $e ) {
			return md5( wp_generate_password( 48, true, true ) . microtime( true ) . wp_rand() );
		}
	}

	public function rasadkhaneh_get_invoice_share_link() {
		$this->verify( array( 'rh_manage_shipments', 'rh_manage_print' ) );

		$order_id   = absint( $_POST['order_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$regenerate = ! empty( $_POST['regenerate'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$has_ttl    = isset( $_POST['ttl_days'] ) && '' !== (string) $_POST['ttl_days']; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$settings   = $this->get_settings();
		$ttl_days   = $has_ttl ? (int) $_POST['ttl_days'] : (int) ( $settings['invoice_share_default_ttl'] ?? 30 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! in_array( $ttl_days, array( 0, 7, 30, 90 ), true ) ) {
			$ttl_days = 30;
		}

		$order = wc_get_order( $order_id );
		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) || 'trash' === $order->get_status() ) {
			wp_send_json_error( array( 'message' => __( 'سفارش معتبری یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		$existing = self::get_existing_share_info( $order );
		$need_new = $regenerate || null === $existing || ! empty( $existing['isExpired'] );

		if ( $need_new ) {
			$token   = $this->generate_token();
			$now     = time();
			$expires = $ttl_days > 0 ? ( $now + ( $ttl_days * DAY_IN_SECONDS ) ) : 0;
			$order->update_meta_data( self::SHARE_TOKEN_META, $token );
			$order->update_meta_data( self::SHARE_CREATED_META, $now );
			$order->update_meta_data( self::SHARE_EXPIRES_META, $expires );
			$order->save_meta_data();
		} elseif ( $has_ttl ) {
			$now     = time();
			$expires = $ttl_days > 0 ? ( $now + ( $ttl_days * DAY_IN_SECONDS ) ) : 0;
			$order->update_meta_data( self::SHARE_EXPIRES_META, $expires );
			$order->save_meta_data();
		}

		$info = self::get_existing_share_info( $order );
		if ( ( $need_new || $has_ttl ) && class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$ord_num = $order->get_order_number();
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'shipments',
				'action'       => $regenerate ? 'invoice_link_regenerated' : 'invoice_link_created',
				'severity'     => 'info',
				'object_type'  => 'order',
				'object_id'    => (int) $order_id,
				'object_label' => '#' . $ord_num,
				'summary'      => sprintf( __( 'لینک اشتراک فاکتور سفارش #%s ایجاد/تمدید شد', 'rasadkhaneh' ), $ord_num ),
				'details'      => array( 'اعتبار (روز)' => $ttl_days > 0 ? $ttl_days : 'نامحدود' ),
			) );
		}
		wp_send_json_success(
			array(
				'orderId'   => $order_id,
				'url'       => $info['url'],
				'createdAt' => $info['createdAt'],
				'expiresAt' => $info['expiresAt'],
				'ttlDays'   => $ttl_days,
				'message'   => $regenerate ? __( 'لینک جدید ساخته شد و لینک قبلی باطل گردید.', 'rasadkhaneh' ) : __( 'لینک اشتراک فاکتور آماده شد.', 'rasadkhaneh' ),
			)
		);
	}

	public function rasadkhaneh_revoke_invoice_share_link() {
		$this->verify( array( 'rh_manage_shipments', 'rh_manage_print' ) );

		$order_id = absint( $_POST['order_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$order    = wc_get_order( $order_id );
		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) ) {
			wp_send_json_error( array( 'message' => __( 'سفارش یافت نشد.', 'rasadkhaneh' ) ), 404 );
		}

		$order->delete_meta_data( self::SHARE_TOKEN_META );
		$order->delete_meta_data( self::SHARE_CREATED_META );
		$order->delete_meta_data( self::SHARE_EXPIRES_META );
		$order->save_meta_data();
		if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
			$ord_num = $order->get_order_number();
			Rasadkhaneh_Activity_Log::record( array(
				'category'     => 'shipments',
				'action'       => 'invoice_link_revoked',
				'severity'     => 'warning',
				'object_type'  => 'order',
				'object_id'    => (int) $order_id,
				'object_label' => '#' . $ord_num,
				'summary'      => sprintf( __( 'لینک اشتراک فاکتور سفارش #%s باطل شد', 'rasadkhaneh' ), $ord_num ),
			) );
		}

		wp_send_json_success(
			array(
				'orderId' => $order_id,
				'message' => __( 'لینک اشتراک این فاکتور باطل شد.', 'rasadkhaneh' ),
			)
		);
	}

	/**
	 * Public template_redirect handler for ?rasadkhaneh_invoice=<id>&token=<32hex>.
	 */
	public function maybe_render_public_invoice() {
		if ( ! isset( $_GET['rasadkhaneh_invoice'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$order_id = absint( $_GET['rasadkhaneh_invoice'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token    = isset( $_GET['token'] ) ? strtolower( trim( sanitize_text_field( wp_unslash( $_GET['token'] ) ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, nofollow, noarchive', true );
			header( 'Cache-Control: private, no-store, no-cache, must-revalidate', true );
			header( 'Referrer-Policy: no-referrer', true );
		}

		if ( $order_id <= 0 || ! preg_match( '/^[a-f0-9]{32}$/', $token ) ) {
			$this->render_public_invoice_error( 404, __( 'لینک فاکتور نامعتبر است', 'rasadkhaneh' ), __( 'نشانی واردشده کامل نیست یا فرمت معتبری ندارد.', 'rasadkhaneh' ) );
			exit;
		}

		$order = wc_get_order( $order_id );
		if ( ! ( $order instanceof WC_Order ) || ( $order instanceof WC_Order_Refund ) || 'trash' === $order->get_status() ) {
			$this->render_public_invoice_error( 404, __( 'فاکتور یافت نشد', 'rasadkhaneh' ), __( 'سفارش مرتبط با این لینک یافت نشد یا حذف شده است.', 'rasadkhaneh' ) );
			exit;
		}

		$stored_token = (string) $order->get_meta( self::SHARE_TOKEN_META, true );
		if ( '' === $stored_token || ! hash_equals( $stored_token, $token ) ) {
			$this->render_public_invoice_error( 403, __( 'لینک فاکتور باطل شده است', 'rasadkhaneh' ), __( 'این لینک دسترسی توسط فروشگاه غیرفعال یا جایگزین شده است.', 'rasadkhaneh' ) );
			exit;
		}

		$expires = (int) $order->get_meta( self::SHARE_EXPIRES_META, true );
		if ( $expires > 0 && time() > $expires ) {
			$this->render_public_invoice_error( 410, __( 'مهلت اعتبار لینک به پایان رسیده است', 'rasadkhaneh' ), __( 'برای دریافت نسخه جدید فاکتور، با پشتیبانی فروشگاه تماس بگیرید.', 'rasadkhaneh' ) );
			exit;
		}

		$this->render_public_invoice_page( $order );
		exit;
	}

	/**
	 * Build a privacy-safe order payload for public invoice rendering (no admin notes, IP, or CRM data).
	 *
	 * @param WC_Order $order WooCommerce order.
	 * @return array
	 */
	private function build_public_order_payload( $order ) {
		$items = array();
		foreach ( $order->get_items() as $item ) {
			$product  = is_callable( array( $item, 'get_product' ) ) ? $item->get_product() : false;
			$sku      = $product ? $product->get_sku() : '';
			$img      = '';
			if ( $product && $product->get_image_id() ) {
				$src = wp_get_attachment_image_src( $product->get_image_id(), 'thumbnail' );
				$img = $src ? $src[0] : '';
			}
			$item_meta = array();
			if ( is_callable( array( $item, 'get_formatted_meta_data' ) ) ) {
				foreach ( (array) $item->get_formatted_meta_data( '_', true ) as $m ) {
					if ( ! empty( $m->display_key ) && isset( $m->display_value ) ) {
						$item_meta[] = array(
							'k' => wp_strip_all_tags( (string) $m->display_key ),
							'v' => wp_strip_all_tags( (string) $m->display_value ),
						);
					}
				}
			}
			$qty       = max( 1, (int) $item->get_quantity() );
			$unit      = (float) $order->get_item_subtotal( $item, false, false );
			$line_sub  = $unit * $qty;
			$line_tot  = (float) $order->get_line_total( $item, false, false );
			$items[]   = array(
				'n'    => $item->get_name(),
				'sku'  => $sku,
				'q'    => $qty,
				'p'    => $unit,
				'sub'  => $line_sub,
				't'    => $line_tot,
				'disc' => max( 0.0, $line_sub - $line_tot ),
				'img'  => $img,
				'meta' => $item_meta,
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

		$b_name   = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$s_name   = trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() );
		$name     = '' !== $b_name ? $b_name : ( '' !== $s_name ? $s_name : __( 'مشتری', 'rasadkhaneh' ) );
		$addr_arr = array_filter(
			array(
				$order->get_shipping_city() ?: $order->get_billing_city(),
				$order->get_shipping_address_1() ?: $order->get_billing_address_1(),
				$order->get_shipping_address_2() ?: $order->get_billing_address_2(),
			)
		);
		$postcode = $order->get_shipping_postcode() ?: $order->get_billing_postcode();
		$created  = $order->get_date_created();
		$date_str = $created ? Rasadkhaneh_Date::format( $created->getTimestamp(), 'date' ) : '';
		$time_str = $created ? Rasadkhaneh_Date::format( $created->getTimestamp(), 'time' ) : '';
		$status   = $order->get_status();
		$st_lbl   = function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $status ) : $status;

		$tracking_code = (string) $order->get_meta( '_rasadkhaneh_tracking_code', true );
		if ( '' === $tracking_code ) {
			$tracking_code = (string) $order->get_meta( '_tracking_code', true );
		}

		$ship_methods = array();
		foreach ( $order->get_shipping_methods() as $sm ) {
			$ship_methods[] = $sm->get_name();
		}

		return array(
			'id'                  => $order->get_id(),
			'orderNumber'         => (string) $order->get_order_number(),
			'status'              => $status,
			'statusLabel'         => $st_lbl,
			'date'                => $date_str,
			'time'                => $time_str,
			'name'                => $name,
			'phone'               => (string) $order->get_billing_phone(),
			'email'               => (string) $order->get_billing_email(),
			'addr'                => implode( '، ', $addr_arr ),
			'postcode'            => (string) $postcode,
			'pay'                 => (string) $order->get_payment_method_title(),
			'payMethod'           => (string) $order->get_payment_method(),
			'isPaid'              => method_exists( $order, 'is_paid' ) ? (bool) $order->is_paid() : false,
			'shippingMethod'      => ! empty( $ship_methods ) ? implode( '، ', $ship_methods ) : '—',
			'trackingCode'        => $tracking_code,
			'shipments'           => class_exists( 'Rasadkhaneh_API' ) ? Rasadkhaneh_API::get_order_shipments( $order ) : array(),
			'customerTrackingUrl' => class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_tracking_url( $order ) : '',
			'customerNote'        => (string) $order->get_customer_note(),
			'subtotal'            => (float) $order->get_subtotal(),
			'ship'                => (float) $order->get_shipping_total(),
			'tax'                 => (float) $order->get_total_tax(),
			'disc'                => (float) $order->get_discount_total(),
			'refunded'            => (float) $order->get_total_refunded(),
			'total'               => (float) $order->get_total(),
			'fees'                => $fees,
			'items'               => $items,
		);
	}

	private function render_public_invoice_error( $code, $title, $desc ) {
		status_header( $code );
		$font_url  = RASADKHANEH_URL . 'assets/fonts/Vazirmatn-Variable.woff2';
		$site_name = get_bloginfo( 'name' ) ?: __( 'فروشگاه', 'rasadkhaneh' );
		$home_url  = home_url( '/' );
		?><!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title><?php echo esc_html( $title . ' — ' . $site_name ); ?></title>
  <style>
    @font-face{font-family:'Vazirmatn';src:url('<?php echo esc_url( $font_url ); ?>') format('woff2');font-weight:100 900}
    *{box-sizing:border-box;font-family:'Vazirmatn',Tahoma,sans-serif}
    body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:#f4f4f7;color:#111827}
    .box{max-width:440px;width:100%;background:#fff;border:1px solid #e5e7eb;border-radius:18px;padding:32px 26px;text-align:center;box-shadow:0 20px 45px -24px rgba(15,23,42,.22)}
    .ic{width:54px;height:54px;margin:0 auto 14px;border-radius:16px;background:#fdeef2;color:#e01b48;display:grid;place-items:center;font-size:24px;font-weight:900}
    h1{margin:0 0 8px;font-size:18px;font-weight:800}
    p{margin:0 0 20px;font-size:13.5px;color:#64748b;line-height:1.7}
    a{display:inline-block;background:#111827;color:#fff;text-decoration:none;padding:9px 20px;border-radius:10px;font-size:13px;font-weight:700}
  </style>
</head>
<body>
  <div class="box">
    <div class="ic">!</div>
    <h1><?php echo esc_html( $title ); ?></h1>
    <p><?php echo esc_html( $desc ); ?></p>
    <a href="<?php echo esc_url( $home_url ); ?>"><?php esc_html_e( 'بازگشت به فروشگاه', 'rasadkhaneh' ); ?></a>
  </div>
</body>
</html><?php
	}

	private function render_public_invoice_page( $order ) {
		status_header( 200 );
		$settings    = $this->get_settings();
		$shared      = $this->get_effective_shared( $settings );
		$order_data  = $this->build_public_order_payload( $order );
		$font_url    = RASADKHANEH_URL . 'assets/fonts/Vazirmatn-Variable.woff2';
		$codes_url   = RASADKHANEH_URL . 'assets/js/print-codes.js?ver=' . rawurlencode( Rasadkhaneh_Admin::asset_version( 'assets/js/print-codes.js' ) );
		$engine_url  = RASADKHANEH_URL . 'assets/js/print-engine.js?ver=' . rawurlencode( Rasadkhaneh_Admin::asset_version( 'assets/js/print-engine.js' ) );
		$currency    = function_exists( 'get_woocommerce_currency_symbol' )
			? trim( wp_strip_all_tags( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ) )
			: __( 'تومان', 'rasadkhaneh' );
		$site_name   = $shared['store_name'] ?: ( get_bloginfo( 'name' ) ?: __( 'فروشگاه', 'rasadkhaneh' ) );
		$accent      = $settings['invoice']['style']['accent_color'] ?? '#e01b48';
		$boot_config = array(
			'order'    => $order_data,
			'config'   => array(
				'shared'  => $shared,
				'invoice' => $settings['invoice'],
			),
			'currency' => $currency ?: __( 'تومان', 'rasadkhaneh' ),
			'env'      => array(
				'siteName'        => $site_name,
				'siteUrl'         => home_url( '/' ),
				'trackingPageUrl' => class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_tracking_page_url() : '',
				'fontUrl'         => $font_url,
			),
		);
		?><!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title><?php echo esc_html( sprintf( __( 'فاکتور سفارش #%1$s — %2$s', 'rasadkhaneh' ), $order_data['orderNumber'], $site_name ) ); ?></title>
  <style>
    @font-face{font-family:'Vazirmatn';src:url('<?php echo esc_url( $font_url ); ?>') format('woff2-variations'),url('<?php echo esc_url( $font_url ); ?>') format('woff2');font-weight:100 900;font-display:swap}
    *{box-sizing:border-box;font-family:'Vazirmatn',Tahoma,Arial,sans-serif}
    body{margin:0;padding:18px 14px 40px;background:#eef0f4;color:#111827}
    .pub-bar{max-width:210mm;margin:0 auto 14px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;background:#16161c;color:#fff;padding:10px 16px;border-radius:14px;box-shadow:0 12px 30px -18px rgba(0,0,0,.45)}
    .pub-bar-title{font-size:13.5px;font-weight:700;display:flex;align-items:center;gap:8px}
    .pub-bar-acts{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .pub-btn{border:0;height:34px;padding:0 14px;border-radius:9px;font-size:12.5px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;background:#2b2b36;color:#fff}
    .pub-btn.primary{background:<?php echo esc_attr( $accent ); ?>;color:#fff}
    .pub-mount{display:flex;justify-content:center}
    .pub-mount .rh-inv-sheet{box-shadow:0 18px 42px -20px rgba(15,23,42,.28);border-radius:6px;max-width:100%}
    @media (max-width:820px){body{padding:10px}.pub-mount .rh-inv-sheet{width:100% !important;min-height:auto !important;padding:14px !important}}
    @media print{body{background:#fff;padding:0}.pub-bar{display:none !important}.pub-mount .rh-inv-sheet{box-shadow:none;border-radius:0;margin:0}}
  </style>
  <style id="rhPubInvCss"></style>
</head>
<body>
  <div class="pub-bar">
    <div class="pub-bar-title">
      <span><?php echo esc_html( $site_name ); ?></span>
      <span style="opacity:.45">·</span>
      <span><?php echo esc_html( sprintf( __( 'فاکتور سفارش #%s', 'rasadkhaneh' ), $order_data['orderNumber'] ) ); ?></span>
    </div>
    <div class="pub-bar-acts">
      <?php if ( ! empty( $order_data['customerTrackingUrl'] ) ) : ?>
        <a class="pub-btn" href="<?php echo esc_url( $order_data['customerTrackingUrl'] ); ?>"><?php esc_html_e( 'پیگیری سفارش ↗', 'rasadkhaneh' ); ?></a>
      <?php endif; ?>
      <button type="button" class="pub-btn" id="rhPubDownloadBtn"><?php esc_html_e( 'دانلود فایل فاکتور', 'rasadkhaneh' ); ?></button>
      <button type="button" class="pub-btn primary" onclick="window.print()"><?php esc_html_e( 'چاپ / ذخیره PDF', 'rasadkhaneh' ); ?></button>
    </div>
  </div>
  <div class="pub-mount" id="rhPubMount"></div>

  <script src="<?php echo esc_url( $codes_url ); ?>"></script>
  <script src="<?php echo esc_url( $engine_url ); ?>"></script>
  <script>
  (function(){
    var boot = <?php echo wp_json_encode( $boot_config ); ?>;
    if (!window.RasadkhanehPrintEngine || !boot) return;
    var rendered = window.RasadkhanehPrintEngine.renderInvoice([boot.order], boot.config, { currency: boot.currency, env: boot.env });
    document.getElementById('rhPubInvCss').textContent = (rendered.pageCss || '') + '\n' + (rendered.css || '');
    document.getElementById('rhPubMount').innerHTML = rendered.bodyHtml || '';
    var dlBtn = document.getElementById('rhPubDownloadBtn');
    if (dlBtn) {
      dlBtn.addEventListener('click', function(){
        var docHtml = window.RasadkhanehPrintEngine.buildPrintDocument('invoice', [boot.order], boot.config, { currency: boot.currency, env: boot.env });
        var blob = new Blob([docHtml], { type: 'text/html;charset=utf-8' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'invoice-' + (boot.order.orderNumber || boot.order.id) + '.html';
        a.click();
        setTimeout(function(){ URL.revokeObjectURL(a.href); }, 1500);
      });
    }
  })();
  </script>
</body>
</html><?php
	}
}
