<?php
/**
 * Quick Setup Wizard for Rasadkhaneh.
 * Guides administrators / users with 'rh_manage_settings' through initial store setup
 * in 5 concise steps: Store Identity, Tracking & Workspace, Messengers & SMS,
 * Print & Card-to-Card, and Summary.
 *
 * @package Rasadkhaneh
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rasadkhaneh_Wizard {

	private static $instance = null;
	const OPTION_COMPLETED   = 'rasadkhaneh_setup_completed';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_ajax_rasadkhaneh_wizard_get_state', array( $this, 'ajax_get_state' ) );
		add_action( 'wp_ajax_rasadkhaneh_wizard_save', array( $this, 'ajax_save' ) );
		add_action( 'wp_ajax_rasadkhaneh_wizard_dismiss', array( $this, 'ajax_dismiss' ) );
	}

	private function verify_admin() {
		$allowed = class_exists( 'Rasadkhaneh_Roles' )
			? Rasadkhaneh_Roles::can( 'rh_manage_settings' )
			: current_user_can( 'manage_options' );
		if ( ! $allowed ) {
			wp_send_json_error( array( 'message' => __( 'شما دسترسی لازم برای اجرای ویزارد راه‌اندازی را ندارید.', 'rasadkhaneh' ) ), 403 );
		}
		check_ajax_referer( 'rasadkhaneh_admin', 'nonce' );
	}

	public function is_completed() {
		$val = get_option( self::OPTION_COMPLETED, '' );
		return '' !== (string) $val && '0' !== (string) $val;
	}

	public function should_auto_open() {
		$can = class_exists( 'Rasadkhaneh_Roles' )
			? Rasadkhaneh_Roles::can( 'rh_manage_settings' )
			: current_user_can( 'manage_options' );
		return $can && ! $this->is_completed();
	}

	/**
	 * Build pre-filled state payload for the Setup Wizard UI.
	 *
	 * @return array
	 */
	public function get_state_payload() {
		$settings    = class_exists( 'Rasadkhaneh_Admin' ) ? Rasadkhaneh_Admin::instance()->get_saved_settings() : array();
		$print_cfg   = class_exists( 'Rasadkhaneh_Print' ) ? Rasadkhaneh_Print::instance()->get_settings() : array();
		$c2c_cfg     = class_exists( 'Rasadkhaneh_Card_To_Card' ) ? Rasadkhaneh_Card_To_Card::get_settings() : array();
		$shared      = is_array( $print_cfg['shared'] ?? null ) ? $print_cfg['shared'] : array();
		$thermal     = is_array( $print_cfg['thermal'] ?? null ) ? $print_cfg['thermal'] : array();
		$paper       = is_array( $thermal['paper'] ?? null ) ? $thermal['paper'] : array();
		$store_info  = class_exists( 'Rasadkhaneh_Admin' ) ? Rasadkhaneh_Admin::instance()->get_store_info( $settings ) : array();

		$store_name  = ! empty( $shared['store_name'] ) ? (string) $shared['store_name'] : (string) get_bloginfo( 'name' );
		$phone       = ! empty( $settings['sender_phone'] ) ? (string) $settings['sender_phone'] : (string) ( $shared['phone'] ?? '' );
		$address     = ! empty( $settings['sender_address'] ) ? (string) $settings['sender_address'] : (string) ( $shared['address'] ?? ( $store_info['address'] ?? '' ) );
		$postcode    = ! empty( $shared['postcode'] ) ? (string) $shared['postcode'] : (string) ( $store_info['postcode'] ?? '' );
		$logo_id     = absint( $shared['logo_id'] ?? 0 );
		$logo_url    = ! empty( $shared['logo_url'] ) ? (string) $shared['logo_url'] : '';
		if ( '' === $logo_url && $logo_id > 0 ) {
			$src = wp_get_attachment_image_url( $logo_id, 'medium' );
			if ( $src ) {
				$logo_url = $src;
			}
		}

		// Determine active messenger channel for quick selector.
		$messenger = 'none';
		if ( ! empty( $settings['tg_enabled'] ) ) {
			$messenger = 'telegram';
		} elseif ( ! empty( $settings['bale_enabled'] ) ) {
			$messenger = 'bale';
		} elseif ( ! empty( $settings['eitaa_enabled'] ) ) {
			$messenger = 'eitaa';
		} elseif ( ! empty( $settings['rubika_enabled'] ) ) {
			$messenger = 'rubika';
		}

		$quick_print   = (string) ( $print_cfg['quick_print_default'] ?? 'invoice' );
		$thermal_width = (int) ( $paper['width_mm'] ?? 80 );
		$print_preset  = 'invoice';
		if ( 'thermal' === $quick_print ) {
			$print_preset = ( $thermal_width <= 60 ) ? 'thermal_58' : 'thermal_80';
		} elseif ( 'label' === $quick_print ) {
			$print_preset = 'label';
		}

		$can_roles = class_exists( 'Rasadkhaneh_Roles' )
			? Rasadkhaneh_Roles::can( 'rh_manage_roles' )
			: current_user_can( 'manage_options' );

		return array(
			'completed'             => $this->is_completed(),
			'autoOpen'              => $this->should_auto_open(),
			'canManageRoles'        => $can_roles,
			'storeName'             => $store_name,
			'logoId'                => $logo_id,
			'logoUrl'               => $logo_url,
			'phone'                 => $phone,
			'postcode'              => $postcode,
			'address'               => $address,
			'trackingPageId'        => absint( $settings['tracking_page_id'] ?? 0 ),
			'trackingPageUrl'       => class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_tracking_page_url() : '',
			'trackingInMyaccount'   => ! empty( $settings['tracking_in_myaccount'] ) ? 1 : 0,
			'trackingAllowInvoice'  => ! empty( $settings['tracking_allow_invoice'] ) ? 1 : 0,
			'orderClickMode'        => (string) ( $settings['order_click_mode'] ?? 'drawer' ),
			'soundAlert'            => ! empty( $settings['sound_alert'] ) ? 1 : 0,
			'messenger'             => $messenger,
			'tgGroupToken'          => (string) ( $settings['tg_group_token'] ?? '' ),
			'baleGroupToken'        => (string) ( $settings['bale_group_token'] ?? '' ),
			'eitaaToken'            => (string) ( $settings['eitaa_token'] ?? '' ),
			'eitaaChatId'           => (string) ( $settings['eitaa_chat_id'] ?? '' ),
			'rubikaToken'           => (string) ( $settings['rubika_token'] ?? '' ),
			'rubikaChatId'          => (string) ( $settings['rubika_chat_id'] ?? '' ),
			'smsDriver'             => (string) ( $settings['sms_driver'] ?? 'none' ),
			'smsApiKey'             => (string) ( $settings['sms_api_key'] ?? '' ),
			'smsSender'             => (string) ( $settings['sms_sender'] ?? '' ),
			'printPreset'           => $print_preset,
			'autoMarkPrinted'       => isset( $print_cfg['auto_mark_printed'] ) ? ( ! empty( $print_cfg['auto_mark_printed'] ) ? 1 : 0 ) : 1,
			'c2cEnabled'            => ! empty( $c2c_cfg['enabled'] ) ? 1 : 0,
			'c2cCardsCount'         => is_array( $c2c_cfg['cards'] ?? null ) ? count( $c2c_cfg['cards'] ) : 0,
		);
	}

	public function ajax_get_state() {
		$this->verify_admin();
		wp_send_json_success( array( 'wizard' => $this->get_state_payload() ) );
	}

	public function ajax_dismiss() {
		$this->verify_admin();
		if ( ! $this->is_completed() ) {
			update_option( self::OPTION_COMPLETED, 'skipped', false );
		}
		wp_send_json_success( array( 'wizard' => $this->get_state_payload() ) );
	}

	public function ajax_save() {
		$this->verify_admin();

		$admin   = Rasadkhaneh_Admin::instance();
		$current = $admin->get_saved_settings();

		// 1. Store identity & sender info
		$store_name = isset( $_POST['store_name'] ) ? sanitize_text_field( wp_unslash( $_POST['store_name'] ) ) : '';
		$logo_id    = isset( $_POST['logo_id'] ) ? absint( $_POST['logo_id'] ) : 0;
		$logo_url   = isset( $_POST['logo_url'] ) ? esc_url_raw( wp_unslash( $_POST['logo_url'] ) ) : '';
		$phone      = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : (string) $current['sender_phone'];
		$postcode   = isset( $_POST['postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['postcode'] ) ) : '';
		$address    = isset( $_POST['address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['address'] ) ) : (string) $current['sender_address'];

		$current['sender_phone']   = $phone;
		$current['sender_address'] = $address;

		// 2. Tracking & workspace
		if ( isset( $_POST['tracking_page_id'] ) ) {
			$current['tracking_page_id'] = absint( $_POST['tracking_page_id'] );
		}
		if ( isset( $_POST['tracking_in_myaccount'] ) ) {
			$current['tracking_in_myaccount'] = ( ! empty( $_POST['tracking_in_myaccount'] ) && '0' !== (string) $_POST['tracking_in_myaccount'] ) ? 1 : 0;
		}
		if ( isset( $_POST['tracking_allow_invoice'] ) ) {
			$current['tracking_allow_invoice'] = ( ! empty( $_POST['tracking_allow_invoice'] ) && '0' !== (string) $_POST['tracking_allow_invoice'] ) ? 1 : 0;
		}
		if ( isset( $_POST['order_click_mode'] ) ) {
			$cm = sanitize_text_field( wp_unslash( $_POST['order_click_mode'] ) );
			if ( in_array( $cm, array( 'drawer', 'page' ), true ) ) {
				$current['order_click_mode'] = $cm;
			}
		}
		if ( isset( $_POST['sound_alert'] ) ) {
			$current['sound_alert'] = ( ! empty( $_POST['sound_alert'] ) && '0' !== (string) $_POST['sound_alert'] ) ? 1 : 0;
		}

		// 3. Messenger & SMS (only update if step data submitted)
		if ( isset( $_POST['messenger'] ) ) {
			$ms = sanitize_key( wp_unslash( $_POST['messenger'] ) );
			if ( 'telegram' === $ms ) {
				$current['tg_enabled'] = 1;
				if ( isset( $_POST['tg_group_token'] ) ) {
					$current['tg_group_token'] = sanitize_text_field( wp_unslash( $_POST['tg_group_token'] ) );
				}
			} elseif ( 'bale' === $ms ) {
				$current['bale_enabled'] = 1;
				if ( isset( $_POST['bale_group_token'] ) ) {
					$current['bale_group_token'] = sanitize_text_field( wp_unslash( $_POST['bale_group_token'] ) );
				}
			} elseif ( 'eitaa' === $ms ) {
				$current['eitaa_enabled'] = 1;
				if ( isset( $_POST['eitaa_token'] ) ) {
					$current['eitaa_token'] = sanitize_text_field( wp_unslash( $_POST['eitaa_token'] ) );
				}
				if ( isset( $_POST['eitaa_chat_id'] ) ) {
					$current['eitaa_chat_id'] = sanitize_text_field( wp_unslash( $_POST['eitaa_chat_id'] ) );
				}
			} elseif ( 'rubika' === $ms ) {
				$current['rubika_enabled'] = 1;
				if ( isset( $_POST['rubika_token'] ) ) {
					$current['rubika_token'] = sanitize_text_field( wp_unslash( $_POST['rubika_token'] ) );
				}
				if ( isset( $_POST['rubika_chat_id'] ) ) {
					$current['rubika_chat_id'] = sanitize_text_field( wp_unslash( $_POST['rubika_chat_id'] ) );
				}
			}
		}

		if ( isset( $_POST['sms_driver'] ) ) {
			$drv = sanitize_key( wp_unslash( $_POST['sms_driver'] ) );
			if ( in_array( $drv, array( 'none', 'pwoosms', 'ippanel', 'kavenegar', 'melipayamak', 'webhook' ), true ) ) {
				$current['sms_driver'] = $drv;
			}
			if ( isset( $_POST['sms_api_key'] ) && '' !== trim( (string) wp_unslash( $_POST['sms_api_key'] ) ) ) {
				$current['sms_api_key'] = sanitize_text_field( wp_unslash( $_POST['sms_api_key'] ) );
			}
			if ( isset( $_POST['sms_sender'] ) ) {
				$current['sms_sender'] = sanitize_text_field( wp_unslash( $_POST['sms_sender'] ) );
			}
		}

		update_option( 'rasadkhaneh_settings', $current );

		// 4. Sync store identity & quick print default into Print Studio
		if ( class_exists( 'Rasadkhaneh_Print' ) ) {
			$print_inst = Rasadkhaneh_Print::instance();
			$print_cfg  = $print_inst->get_settings();
			if ( ! is_array( $print_cfg['shared'] ?? null ) ) {
				$print_cfg['shared'] = array();
			}
			if ( '' !== $store_name ) {
				$print_cfg['shared']['store_name'] = $store_name;
			}
			if ( isset( $_POST['logo_id'] ) ) {
				$print_cfg['shared']['logo_id']  = $logo_id;
				$print_cfg['shared']['logo_url'] = $logo_url;
			}
			if ( '' !== $phone ) {
				$print_cfg['shared']['phone'] = $phone;
			}
			if ( '' !== $address ) {
				$print_cfg['shared']['address'] = $address;
			}
			if ( '' !== $postcode ) {
				$print_cfg['shared']['postcode'] = $postcode;
			}

			if ( isset( $_POST['print_preset'] ) ) {
				$preset = sanitize_key( wp_unslash( $_POST['print_preset'] ) );
				if ( 'thermal_80' === $preset ) {
					$print_cfg['quick_print_default'] = 'thermal';
					if ( ! is_array( $print_cfg['thermal']['paper'] ?? null ) ) {
						$print_cfg['thermal']['paper'] = array();
					}
					$print_cfg['thermal']['paper']['width_mm'] = 80;
				} elseif ( 'thermal_58' === $preset ) {
					$print_cfg['quick_print_default'] = 'thermal';
					if ( ! is_array( $print_cfg['thermal']['paper'] ?? null ) ) {
						$print_cfg['thermal']['paper'] = array();
					}
					$print_cfg['thermal']['paper']['width_mm'] = 58;
				} elseif ( 'label' === $preset ) {
					$print_cfg['quick_print_default'] = 'label';
				} else {
					$print_cfg['quick_print_default'] = 'invoice';
				}
			}

			if ( isset( $_POST['auto_mark_printed'] ) ) {
				$print_cfg['auto_mark_printed'] = ( ! empty( $_POST['auto_mark_printed'] ) && '0' !== (string) $_POST['auto_mark_printed'] ) ? 1 : 0;
			}

			update_option( Rasadkhaneh_Print::OPTION_KEY, $print_cfg, false );
		}

		// 5. Card-to-card toggle (preserving existing cards & settings)
		if ( isset( $_POST['c2c_enabled'] ) && class_exists( 'Rasadkhaneh_Card_To_Card' ) ) {
			$c2c            = Rasadkhaneh_Card_To_Card::get_settings();
			$c2c['enabled'] = ( ! empty( $_POST['c2c_enabled'] ) && '0' !== (string) $_POST['c2c_enabled'] ) ? 1 : 0;
			Rasadkhaneh_Card_To_Card::save_settings( $c2c );
		}

		$is_complete = ! empty( $_POST['complete'] ) && '0' !== (string) $_POST['complete'];
		if ( $is_complete ) {
			update_option( self::OPTION_COMPLETED, '1', false );
			if ( class_exists( 'Rasadkhaneh_Activity_Log' ) ) {
				Rasadkhaneh_Activity_Log::record(
					array(
						'category'     => 'settings',
						'action'       => 'wizard_completed',
						'severity'     => 'success',
						'object_type'  => 'settings',
						'object_label' => __( 'ویزارد راه‌اندازی سریع', 'rasadkhaneh' ),
						'summary'      => __( 'ویزارد راه‌اندازی سریع رصدخانه تکمیل و ذخیره شد', 'rasadkhaneh' ),
						'details'      => array(
							'نام فروشگاه'    => $store_name ?: '—',
							'برگه پیگیری'    => $current['tracking_page_id'] ? '#' . $current['tracking_page_id'] : 'تنظیم نشده',
							'درگاه پیامک'    => $current['sms_driver'] ?? 'none',
							'چاپ پیش‌فرض'    => sanitize_key( wp_unslash( $_POST['print_preset'] ?? 'invoice' ) ),
						),
					)
				);
			}
		}

		$fresh_settings = $admin->get_saved_settings();
		wp_send_json_success(
			array(
				'settings'        => Rasadkhaneh_Admin::settings_for_browser( $fresh_settings ),
				'printConfig'     => class_exists( 'Rasadkhaneh_Print' ) ? Rasadkhaneh_Print::instance()->get_browser_payload() : null,
				'trackingPageUrl' => class_exists( 'Rasadkhaneh_Tracking' ) ? Rasadkhaneh_Tracking::get_tracking_page_url() : '',
				'wizard'          => $this->get_state_payload(),
			)
		);
	}
}
