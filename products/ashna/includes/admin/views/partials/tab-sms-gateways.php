<?php
/**
 * Admin Settings Partial: tab-sms-gateways.php
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
$ashna_active_sms_id = isset( $settings['active_sms_gateway'] ) ? (string) $settings['active_sms_gateway'] : 'sandbox';
$ashna_gw_label     = static function ( $gw_id, $raw_title ) {
	$title = trim( (string) $raw_title );
	if ( 'sandbox' === $gw_id ) {
		$clean = trim( preg_replace( '/\s*\(ثبت در لاگ\)\s*/u', ' ', $title ) );
		return '' !== $clean ? $clean : 'حالت تست / آزمایشی';
	}
	return $title;
};
$ashna_active_gw_title = $ashna_gw_label( $ashna_active_sms_id, $active_gw_title );
$ashna_gw_val          = function ( $key ) use ( $settings ) {
	return isset( $settings[ $key ] ) ? trim( (string) $settings[ $key ] ) : '';
};
$ashna_gw_ready = array(
	'sandbox'     => true,
	'smsir'       => '' !== $ashna_gw_val( 'smsir_api_key' ) && '' !== $ashna_gw_val( 'smsir_template_id' ),
	'kavenegar'   => '' !== $ashna_gw_val( 'kavenegar_api_key' ) && '' !== $ashna_gw_val( 'kavenegar_template' ),
	'melipayamak' => ( '' !== $ashna_gw_val( 'melipayamak_api_key' ) || ( '' !== $ashna_gw_val( 'melipayamak_username' ) && '' !== $ashna_gw_val( 'melipayamak_password' ) ) ) && '' !== $ashna_gw_val( 'melipayamak_body_id' ),
	'farazsms'    => '' !== $ashna_gw_val( 'farazsms_api_key' ) && '' !== $ashna_gw_val( 'farazsms_pattern_code' ),
	'ippanel'     => '' !== $ashna_gw_val( 'ippanel_api_key' ) && '' !== $ashna_gw_val( 'ippanel_pattern_code' ),
	'msgway'      => '' !== $ashna_gw_val( 'msgway_api_key' ) && '' !== $ashna_gw_val( 'msgway_sms_template_id' ),
);
$ashna_configured_count = 0;
foreach ( $ashna_gw_ready as $ashna_gid => $ashna_is_ready ) {
	if ( 'sandbox' !== $ashna_gid && $ashna_is_ready ) {
		++$ashna_configured_count;
	}
}
$ashna_backup_count      = count( Ashna_Gateway_Manager::get_backup_sms_gateways() );
$ashna_primary_ready     = ! isset( $ashna_gw_ready[ $ashna_active_sms_id ] ) || ! empty( $ashna_gw_ready[ $ashna_active_sms_id ] );
$ashna_primary_sidelined = ! empty( $primary_down );
$ashna_sms_channel_mode  = isset( $settings['mobile_delivery_channel'] ) ? (string) $settings['mobile_delivery_channel'] : 'sms_fallback_bale';
$ashna_sms_excluded      = in_array( $ashna_sms_channel_mode, array( 'bale', 'messenger', 'intl' ), true );
$ashna_sms_timeout_sec   = max( 2, min( 15, (int) round( Ashna_Failover::gateway_timeout() ) ) );

if ( $ashna_primary_sidelined ) {
	$ashna_pill_primary_class = 'is-red';
	$ashna_pill_primary_text  = 'اصلی: ' . $ashna_active_gw_title . ' (کنار گذاشته شده)';
} elseif ( 'sandbox' === $ashna_active_sms_id ) {
	$ashna_pill_primary_class = 'is-amber';
	$ashna_pill_primary_text  = 'اصلی: ' . $ashna_active_gw_title;
} else {
	$ashna_pill_primary_class = 'is-blue';
	$ashna_pill_primary_text  = 'اصلی: ' . $ashna_active_gw_title;
}

if ( $ashna_backup_count > 0 ) {
	$ashna_pill_backups_class = 'is-green';
	$ashna_pill_backups_text  = sprintf( 'پشتیبان: %d درگاه فعال', $ashna_backup_count );
} else {
	$ashna_pill_backups_class = 'is-muted';
	$ashna_pill_backups_text  = 'بدون پشتیبان';
}

if ( 'sandbox' === $ashna_active_sms_id ) {
	$ashna_pill_ready_class = 'is-muted';
	$ashna_pill_ready_text  = $ashna_configured_count > 0 ? sprintf( 'حالت تست · %d درگاه آماده', $ashna_configured_count ) : 'حالت تست لوکال';
} elseif ( ! $ashna_primary_ready ) {
	$ashna_pill_ready_class = 'is-amber';
	$ashna_pill_ready_text  = 'درگاه اصلی بدون کلید یا الگو';
} else {
	$ashna_pill_ready_class = 'is-green';
	$ashna_pill_ready_text  = sprintf( 'آماده ارسال (%d درگاه تنظیم‌شده)', $ashna_configured_count );
}
?>
				<section class="ashna-panel" id="ashna-tab-sms_gateways" data-sidelined-gw="<?php echo esc_attr( $ashna_primary_sidelined ? $ashna_active_sms_id : '' ); ?>">
					<!-- Compact Header & Live SMS Gateway Summary -->
					<header class="ashna-sms-header" data-page-hero="sms_gateways">
						<div class="ashna-sms-header-copy">
							<h2>درگاه پیامک و زنجیره ارسال</h2>
							<p class="ashna-sms-subtitle">سامانه پیامکی اصلی را متصل کنید، کلید وب‌سرویس را بررسی کرده و در صورت نیاز تا ۳ درگاه پشتیبان ضدقطعی بسازید.</p>
						</div>
						<div class="ashna-sms-summary-pills" aria-label="خلاصه وضعیت درگاه پیامک">
							<span class="ashna-sms-pill <?php echo esc_attr( $ashna_pill_primary_class ); ?>" id="ashna-sms-pill-primary"><?php echo esc_html( $ashna_pill_primary_text ); ?></span>
							<span class="ashna-sms-pill <?php echo esc_attr( $ashna_pill_backups_class ); ?>" id="ashna-sms-pill-backups"><?php echo esc_html( $ashna_pill_backups_text ); ?></span>
							<span class="ashna-sms-pill <?php echo esc_attr( $ashna_pill_ready_class ); ?>" id="ashna-sms-pill-ready"><?php echo esc_html( $ashna_pill_ready_text ); ?></span>
							<span class="ashna-sms-pill <?php echo $ashna_sms_excluded ? 'is-amber' : 'is-purple'; ?>" id="ashna-sms-pill-timeout"><?php echo $ashna_sms_excluded ? 'مسیر موبایل: فقط پیام‌رسان' : esc_html( sprintf( 'مهلت هر درگاه: %d ثانیه', $ashna_sms_timeout_sec ) ); ?></span>
						</div>
					</header>

					<div class="ashna-sms-channel-notice" id="ashna-sms-channel-notice" <?php echo $ashna_sms_excluded ? '' : 'hidden'; ?>>
						<div class="ashna-sms-channel-notice-copy">
							<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
							<span>در تب «روش و مسیر ورود»، کانال ارسال موبایل روی <strong>ارسال بدون پیامک (فقط پیام‌رسان)</strong> است؛ تنظیمات این صفحه پس از افزودن پیامک به مسیر ارسال فعال می‌شوند.</span>
						</div>
						<button type="button" class="ashna-btn-secondary" data-ashna-jump-tab="auth_flow" data-ashna-jump-target="ashna-mobile-strategy-card">تغییر مسیر ارسال</button>
					</div>
					<?php
					$ashna_gw_logos_base = trailingslashit( ASHNA_OTP_URL ) . 'assets/images/gateways/';
					$gw_logos            = array(
						'sandbox' => '<span class="ashna-gw-logo is-sandbox" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6m-5 0v5.172a2 2 0 0 1-.586 1.414l-4.828 4.828A2 2 0 0 0 4 15.828V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3.172a2 2 0 0 0-.586-1.414l-4.828-4.828A2 2 0 0 1 14 8.172V3"/></svg></span>',
					);
					$ashna_gw_logo_files = array(
						'smsir'       => 'smsir.png',
						'kavenegar'   => 'kavenegar.svg',
						'melipayamak' => 'melipayamak.svg',
						'farazsms'    => 'farazsms.png',
						'ippanel'     => 'ippanel.png',
						'msgway'      => 'msgway.png',
					);
					foreach ( $ashna_gw_logo_files as $ashna_logo_id => $ashna_logo_file ) {
						$ashna_logo_cls = 'smsir' === $ashna_logo_id ? 'is-fullbleed' : 'is-contained';
						$gw_logos[ $ashna_logo_id ] = sprintf(
							'<span class="ashna-gw-logo is-%1$s is-brand-img %2$s" aria-hidden="true"><img class="ashna-gw-logo-img" src="%3$s" alt="" width="24" height="24" decoding="async" /></span>',
							esc_attr( $ashna_logo_id ),
							esc_attr( $ashna_logo_cls ),
							esc_url( $ashna_gw_logos_base . $ashna_logo_file )
						);
					}
					$b1_selected        = ! empty( $settings['backup_sms_gateway_1'] ) && 'none' !== $settings['backup_sms_gateway_1']
						? $settings['backup_sms_gateway_1']
						: $settings['backup_sms_gateway'];
					?>
					<div class="ashna-card">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-blue">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
								</span>
								<div>
									<h2>کدام سامانه پیامک را دارید؟</h2>
									<p>درگاه اصلی خود را انتخاب کنید، کلید وب‌سرویس را وارد کرده و در صورت تمایل تا ۳ درگاه پشتیبان برای مواقع قطعی تعیین نمایید.</p>
								</div>
							</div>
						</div>

						<!-- Primary SMS Gateway Visual Selector Cards with Logos -->
						<label class="ashna-section-label">سامانه پیامک اصلی شما</label>
						<input type="hidden" name="ashna[active_sms_gateway]" id="active_sms_gateway" value="<?php echo esc_attr( $settings['active_sms_gateway'] ); ?>" />
						<div class="ashna-gw-selector-grid">
							<?php foreach ( $sms_gateways as $gw_id => $gw_obj ) : ?>
								<?php
								$ashna_card_selected = ( $settings['active_sms_gateway'] === $gw_id );
								$ashna_card_title    = $ashna_gw_label( $gw_id, $gw_obj->get_title() );
								$ashna_card_ready    = ! isset( $ashna_gw_ready[ $gw_id ] ) || ! empty( $ashna_gw_ready[ $gw_id ] );
								if ( 'sandbox' === $gw_id ) {
									$ashna_ready_class = 'is-test';
									$ashna_ready_text  = 'آزمایشی';
								} elseif ( $ashna_card_ready ) {
									$ashna_ready_class = 'is-ready';
									$ashna_ready_text  = 'آماده';
								} else {
									$ashna_ready_class = 'is-missing';
									$ashna_ready_text  = 'نیاز به کلید';
								}
								?>
								<div class="ashna-gw-card-wrap">
								<button type="button" class="ashna-gw-select-card <?php echo $ashna_card_selected ? 'selected' : ''; ?><?php echo 'sandbox' === $gw_id ? ' is-sandbox-card' : ''; ?>" data-gw-id="<?php echo esc_attr( $gw_id ); ?>" data-gw-title="<?php echo esc_attr( $ashna_card_title ); ?>" aria-pressed="<?php echo $ashna_card_selected ? 'true' : 'false'; ?>">
									<div class="ashna-gw-card-top">
										<?php
										// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
										echo isset( $gw_logos[ $gw_id ] ) ? $gw_logos[ $gw_id ] : '';
										?>
										<div class="ashna-gw-card-badges">
											<span class="ashna-gw-ready-chip <?php echo esc_attr( $ashna_ready_class ); ?>"><i></i><span><?php echo esc_html( $ashna_ready_text ); ?></span></span>
											<span class="ashna-gw-check-badge">اصلی</span>
										</div>
									</div>
									<div class="ashna-gw-card-meta">
										<span class="ashna-gw-card-title"><?php echo esc_html( $ashna_card_title ); ?></span>
									</div>
								</button>
								<?php if ( 'msgway' === $gw_id ) : ?>
									<button type="button" class="ashna-gw-config-button" data-ashna-jump-tab="bale_email" data-ashna-jump-target="ashna-msgway-card" aria-label="رفتن به تنظیمات راه‌پیام">تنظیمات درگاه <span aria-hidden="true">←</span></button>
								<?php else : ?>
									<button type="button" class="ashna-gw-config-button" data-config-gateway="<?php echo esc_attr( $gw_id ); ?>" aria-haspopup="dialog" aria-label="<?php echo esc_attr( 'تنظیمات ‘' . $ashna_card_title . '’' ); ?>">تنظیمات درگاه <span aria-hidden="true">←</span></button>
								<?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>

						<dialog class="ashna-gw-dialog" id="ashna-gw-dialog" aria-labelledby="ashna-gw-dialog-title" aria-describedby="ashna-gw-dialog-note">
							<div class="ashna-gw-dialog-head">
								<div><h2 id="ashna-gw-dialog-title">تنظیمات درگاه</h2><p id="ashna-gw-dialog-note">پس از بستن این پنجره، برای ثبت تغییرات دکمه ذخیره تنظیمات صفحه را بزنید.</p></div>
								<button type="button" class="ashna-gw-dialog-close" aria-label="بستن تنظیمات درگاه">×</button>
							</div>
						<?php
						$ashna_gw_webotp_host     = Ashna_Helper::get_webotp_origin_host();
						$ashna_gw_webotp_snippets = Ashna_Helper::get_webotp_gateway_snippets( $settings, $ashna_gw_webotp_host );
						?>
						<!-- 1. Sandbox Box -->
						<div class="ashna-gateway-box" data-gateway="sandbox" style="display: <?php echo 'sandbox' === $settings['active_sms_gateway'] ? 'block' : 'none'; ?>">
							<div class="ashna-gw-box-head">
								<h3><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6m-5 0v5.172a2 2 0 0 1-.586 1.414l-4.828 4.828A2 2 0 0 0 4 15.828V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3.172a2 2 0 0 0-.586-1.414l-4.828-4.828A2 2 0 0 1 14 8.172V3"/></svg><span>حالت تست لوکال (Sandbox)</span></h3>
								<span class="ashna-pill is-warn">بدون ارسال پیامک واقعی</span>
							</div>
							<p class="ashna-gw-box-desc">در این حالت پیامکی ارسال نمی‌شود و کد تایید در «لاگ کدها» ثبت می‌گردد تا بدون نیاز به شارژ پنل، فرم ورود را تست کنید.</p>
							<div class="ashna-switch-row" style="margin-top:14px;">
								<div class="ashna-switch-text">
									<strong>نمایش کد آزمایشی بالای فرم ورود</strong>
									<p>کد تایید تولیدشده در کادر پیام بالای فرم به شما نمایش داده شود (در سایت اصلی خاموش کنید).</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[show_debug_code_in_toast]" value="1" <?php checked( $settings['show_debug_code_in_toast'], 1 ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>
						</div>

						<!-- 2. SMS.ir Box -->
						<div class="ashna-gateway-box" data-gateway="smsir" style="display: <?php echo 'smsir' === $settings['active_sms_gateway'] ? 'block' : 'none'; ?>">
							<div class="ashna-gw-box-head">
								<h3>تنظیمات درگاه SMS.ir</h3>
								<span class="ashna-pill is-info">ارسال سریع خدماتی (Verify)</span>
							</div>
							<div class="ashna-fields-grid ashna-cols-3">
								<div class="ashna-field">
									<label for="smsir_api_key">کلید وب‌سرویس (API Key)</label>
									<input type="text" name="ashna[smsir_api_key]" id="smsir_api_key" value="<?php echo esc_attr( $settings['smsir_api_key'] ); ?>" dir="ltr" placeholder="کلید دریافتی از پنل app.sms.ir" />
								</div>
								<div class="ashna-field">
									<label for="smsir_template_id">شناسه قالب (Template ID)</label>
									<input type="text" name="ashna[smsir_template_id]" id="smsir_template_id" value="<?php echo esc_attr( $settings['smsir_template_id'] ); ?>" dir="ltr" placeholder="مثلاً: 100000" />
								</div>
								<div class="ashna-field">
									<label for="smsir_param_name">نام متغیر کد در قالب</label>
									<input type="text" name="ashna[smsir_param_name]" id="smsir_param_name" value="<?php echo esc_attr( $settings['smsir_param_name'] ); ?>" dir="ltr" placeholder="CODE" />
								</div>
							</div>
							<div class="ashna-webotp-gw-tip" data-webotp-gw="smsir">
								<span>خط آخر WebOTP در متن قالب SMS.ir:</span>
								<code dir="ltr" class="ashna-webotp-gw-code"><?php echo esc_html( $ashna_gw_webotp_snippets['smsir']['last_line'] ); ?></code>
								<button type="button" class="ashna-btn-secondary ashna-copy-btn" data-copy="<?php echo esc_attr( $ashna_gw_webotp_snippets['smsir']['last_line'] ); ?>">کپی</button>
							</div>
						</div>

						<!-- 3. Kavenegar Box -->
						<div class="ashna-gateway-box" data-gateway="kavenegar" style="display: <?php echo 'kavenegar' === $settings['active_sms_gateway'] ? 'block' : 'none'; ?>">
							<div class="ashna-gw-box-head">
								<h3>تنظیمات درگاه کاوه‌نگار (Kavenegar)</h3>
								<span class="ashna-pill is-info">ارسال اعتبارسنجی (Lookup)</span>
							</div>
							<div class="ashna-fields-grid ashna-cols-2">
								<div class="ashna-field">
									<label for="kavenegar_api_key">کلید API (API Key)</label>
									<input type="text" name="ashna[kavenegar_api_key]" id="kavenegar_api_key" value="<?php echo esc_attr( $settings['kavenegar_api_key'] ); ?>" dir="ltr" placeholder="کلید API از پنل کاوه‌نگار" />
								</div>
								<div class="ashna-field">
									<label for="kavenegar_template">نام الگوی اعتبارسنجی (Template)</label>
									<input type="text" name="ashna[kavenegar_template]" id="kavenegar_template" value="<?php echo esc_attr( $settings['kavenegar_template'] ); ?>" dir="ltr" placeholder="verify-login" />
									<small>در متن الگوی کاوه‌نگار حتماً از متغیر <code>%token</code> استفاده کنید.</small>
								</div>
							</div>
							<div class="ashna-webotp-gw-tip" data-webotp-gw="kavenegar">
								<span>خط آخر WebOTP در متن الگوی کاوه‌نگار:</span>
								<code dir="ltr" class="ashna-webotp-gw-code"><?php echo esc_html( $ashna_gw_webotp_snippets['kavenegar']['last_line'] ); ?></code>
								<button type="button" class="ashna-btn-secondary ashna-copy-btn" data-copy="<?php echo esc_attr( $ashna_gw_webotp_snippets['kavenegar']['last_line'] ); ?>">کپی</button>
							</div>
						</div>

						<!-- 4. Melipayamak Box (console API; legacy REST kept for old settings) -->
						<div class="ashna-gateway-box" data-gateway="melipayamak" style="display: <?php echo 'melipayamak' === $settings['active_sms_gateway'] ? 'block' : 'none'; ?>">
							<div class="ashna-gw-box-head">
								<h3>تنظیمات درگاه ملی‌پیامک (Melipayamak)</h3>
								<span class="ashna-pill is-info">وب‌سرویس کنسول (پترن)</span>
							</div>
							<div class="ashna-fields-grid ashna-cols-2">
								<div class="ashna-field">
									<label for="melipayamak_api_key">کلید API کنسول ملی‌پیامک</label>
									<input type="text" name="ashna[melipayamak_api_key]" id="melipayamak_api_key" value="<?php echo esc_attr( $settings['melipayamak_api_key'] ); ?>" dir="ltr" placeholder="console.melipayamak.com" />
									<small>از منوی «وب‌سرویس» در کنسول ملی‌پیامک؛ در این روش رمز عبور پنل استفاده نمی‌شود.</small>
								</div>
								<div class="ashna-field">
									<label for="melipayamak_body_id">کد پترن (bodyId)</label>
									<input type="text" name="ashna[melipayamak_body_id]" id="melipayamak_body_id" value="<?php echo esc_attr( $settings['melipayamak_body_id'] ); ?>" dir="ltr" placeholder="12345" />
									<small>متن پترن در ملی‌پیامک باید شامل <code>{0}</code> باشد.</small>
								</div>
							</div>
							<details class="ashna-legacy-details">
								<summary>روش قدیمی: نام کاربری و رمز عبور (فقط اگر کلید API ندارید)</summary>
								<div class="ashna-fields-grid ashna-cols-2">
									<div class="ashna-field">
										<label for="melipayamak_username">نام کاربری پنل</label>
										<input type="text" name="ashna[melipayamak_username]" id="melipayamak_username" value="<?php echo esc_attr( $settings['melipayamak_username'] ); ?>" dir="ltr" />
									</div>
									<div class="ashna-field">
										<label for="melipayamak_password">رمز عبور پنل</label>
										<input type="password" name="ashna[melipayamak_password]" id="melipayamak_password" value="<?php echo esc_attr( $settings['melipayamak_password'] ); ?>" dir="ltr" />
									</div>
								</div>
							</details>
							<div class="ashna-webotp-gw-tip" data-webotp-gw="melipayamak">
								<span>خط آخر WebOTP در متن پترن ملی‌پیامک:</span>
								<code dir="ltr" class="ashna-webotp-gw-code"><?php echo esc_html( $ashna_gw_webotp_snippets['melipayamak']['last_line'] ); ?></code>
								<button type="button" class="ashna-btn-secondary ashna-copy-btn" data-copy="<?php echo esc_attr( $ashna_gw_webotp_snippets['melipayamak']['last_line'] ); ?>">کپی</button>
							</div>
						</div>

						<!-- 5. FarazSMS Box (api.iranpayamak.com) -->
						<div class="ashna-gateway-box" data-gateway="farazsms" style="display: <?php echo 'farazsms' === $settings['active_sms_gateway'] ? 'block' : 'none'; ?>">
							<div class="ashna-gw-box-head">
								<h3>تنظیمات درگاه فراز اس‌ام‌اس (FarazSMS)</h3>
								<span class="ashna-pill is-info">وب‌سرویس جدید (Api-Key)</span>
							</div>
							<div class="ashna-fields-grid ashna-cols-2">
								<div class="ashna-field">
									<label for="farazsms_api_key">کلید دسترسی (Api-Key)</label>
									<input type="text" name="ashna[farazsms_api_key]" id="farazsms_api_key" value="<?php echo esc_attr( $settings['farazsms_api_key'] ); ?>" dir="ltr" />
									<small>از پنل فراز اس‌ام‌اس، بخش «وب‌سرویس / کلید API».</small>
								</div>
								<div class="ashna-field">
									<label for="farazsms_pattern_code">کد پترن (Pattern Code)</label>
									<input type="text" name="ashna[farazsms_pattern_code]" id="farazsms_pattern_code" value="<?php echo esc_attr( $settings['farazsms_pattern_code'] ); ?>" dir="ltr" placeholder="مثلاً: x8k9p2m" />
								</div>
								<div class="ashna-field">
									<label for="farazsms_param_name">نام متغیر کد در پترن</label>
									<input type="text" name="ashna[farazsms_param_name]" id="farazsms_param_name" value="<?php echo esc_attr( $settings['farazsms_param_name'] ); ?>" dir="ltr" placeholder="code" />
								</div>
								<div class="ashna-field">
									<label for="farazsms_from_number">شماره خط فرستنده (اختیاری)</label>
									<input type="text" name="ashna[farazsms_from_number]" id="farazsms_from_number" value="<?php echo esc_attr( $settings['farazsms_from_number'] ); ?>" dir="ltr" placeholder="خالی = خط خدماتی پیش‌فرض" />
								</div>
							</div>
							<div class="ashna-webotp-gw-tip" data-webotp-gw="farazsms">
								<span>خط آخر WebOTP در پترن فراز اس‌ام‌اس:</span>
								<code dir="ltr" class="ashna-webotp-gw-code"><?php echo esc_html( $ashna_gw_webotp_snippets['farazsms']['last_line'] ); ?></code>
								<button type="button" class="ashna-btn-secondary ashna-copy-btn" data-copy="<?php echo esc_attr( $ashna_gw_webotp_snippets['farazsms']['last_line'] ); ?>">کپی</button>
							</div>
						</div>

						<!-- 6. IPPanel Box (Edge API) -->
						<div class="ashna-gateway-box" data-gateway="ippanel" style="display: <?php echo 'ippanel' === $settings['active_sms_gateway'] ? 'block' : 'none'; ?>">
							<div class="ashna-gw-box-head">
								<h3>تنظیمات درگاه آی‌پی‌پنل (IPPanel)</h3>
								<span class="ashna-pill is-info">وب‌سرویس Edge</span>
							</div>
							<div class="ashna-fields-grid ashna-cols-2">
								<div class="ashna-field">
									<label for="ippanel_api_key">توکن دسترسی Edge</label>
									<input type="text" name="ashna[ippanel_api_key]" id="ippanel_api_key" value="<?php echo esc_attr( $settings['ippanel_api_key'] ); ?>" dir="ltr" />
								</div>
								<div class="ashna-field">
									<label for="ippanel_from_number">شماره خط فرستنده</label>
									<input type="text" name="ashna[ippanel_from_number]" id="ippanel_from_number" value="<?php echo esc_attr( $settings['ippanel_from_number'] ); ?>" dir="ltr" placeholder="+983000505" />
								</div>
								<div class="ashna-field">
									<label for="ippanel_pattern_code">کد پترن (Pattern Code)</label>
									<input type="text" name="ashna[ippanel_pattern_code]" id="ippanel_pattern_code" value="<?php echo esc_attr( $settings['ippanel_pattern_code'] ); ?>" dir="ltr" />
								</div>
								<div class="ashna-field">
									<label for="ippanel_param_name">نام متغیر کد در پترن</label>
									<input type="text" name="ashna[ippanel_param_name]" id="ippanel_param_name" value="<?php echo esc_attr( $settings['ippanel_param_name'] ); ?>" dir="ltr" placeholder="code" />
								</div>
							</div>
							<div class="ashna-webotp-gw-tip" data-webotp-gw="ippanel">
								<span>خط آخر WebOTP در پترن آی‌پی‌پنل:</span>
								<code dir="ltr" class="ashna-webotp-gw-code"><?php echo esc_html( $ashna_gw_webotp_snippets['ippanel']['last_line'] ); ?></code>
								<button type="button" class="ashna-btn-secondary ashna-copy-btn" data-copy="<?php echo esc_attr( $ashna_gw_webotp_snippets['ippanel']['last_line'] ); ?>">کپی</button>
							</div>
						</div>

							<div class="ashna-gw-dialog-footer"><button type="button" class="ashna-btn-secondary ashna-gw-dialog-done">تأیید و بستن</button></div>
						</dialog>

						<!-- 4. Inline Quick SMS Test Bar (Relocated right inside SMS Gateways Tab for instant testing!) -->
						<div class="ashna-inline-test-bar">
							<div style="display:flex;align-items:center;gap:12px;">
								<span class="ashna-card-icon is-blue" style="width:38px;height:38px;">
									<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
								</span>
								<div>
									<strong style="font-size:13.5px;color:var(--s-text);display:block;">تست فوری ارسال پیامک با درگاه اصلی</strong>
									<small style="font-size:12px;color:var(--s-text-muted);">ابتدا تنظیمات را ذخیره کنید، سپس شماره موبایل را برای تست درگاه اصلی وارد کنید.</small>
								</div>
							</div>
							<div class="ashna-inline-test-controls">
								<input type="text" id="ashna_quick_sms_test_phone" placeholder="مثلاً: 09123456789" dir="ltr" style="flex:1;" />
								<button type="button" id="ashna_quick_sms_test_btn" class="ashna-btn-save" style="height:42px;white-space:nowrap;">
									<span>ارسال پیامک تست</span>
								</button>
							</div>
						</div>
					</div>

					<?php
					// Fast failover: settings and live health of every gateway on the delivery path.
					$ashna_health_rows = array(
						array(
							'gw'   => $active_gw_obj,
							'role' => 'درگاه اصلی',
						),
					);
					$ashna_backup_labels = array( 'پشتیبان اول', 'پشتیبان دوم', 'پشتیبان سوم' );
					foreach ( Ashna_Gateway_Manager::get_backup_sms_gateways() as $ashna_idx => $ashna_backup_gw ) {
						$ashna_health_rows[] = array(
							'gw'   => $ashna_backup_gw,
							'role' => isset( $ashna_backup_labels[ $ashna_idx ] ) ? $ashna_backup_labels[ $ashna_idx ] : 'پشتیبان',
						);
					}
					if ( in_array( $settings['mobile_delivery_channel'], array( 'bale', 'bale_fallback_sms', 'sms_fallback_bale', 'both' ), true ) ) {
						$ashna_health_rows[] = array(
							'gw'   => new Ashna_Gateway_Bale(),
							'role' => 'پیام‌رسان بله',
						);
					}
					if ( in_array( $settings['mobile_delivery_channel'], array( 'messenger', 'messenger_fallback_sms' ), true ) ) {
						foreach ( array_reverse( Ashna_Gateway_Manager::get_messenger_chain( 'all' ) ) as $ashna_m_gw ) {
							array_unshift(
								$ashna_health_rows,
								array(
									'gw'   => $ashna_m_gw,
									'role' => 'پیام‌رسان زنجیره',
								)
							);
						}
					}
					if ( in_array( $settings['mobile_delivery_channel'], array( 'intl', 'intl_fallback_sms' ), true ) ) {
						foreach ( array_reverse( Ashna_Gateway_Manager::get_messenger_chain( 'intl' ) ) as $ashna_i_gw ) {
							array_unshift(
								$ashna_health_rows,
								array(
									'gw'   => $ashna_i_gw,
									'role' => 'پیام‌رسان بین‌المللی',
								)
							);
						}
					}
					if ( in_array( $settings['mobile_delivery_channel'], array( 'messenger', 'bale', 'intl' ), true ) ) {
						// SMS gateways are not on the delivery path in messenger-only modes.
						$ashna_health_rows = array_values(
							array_filter(
								$ashna_health_rows,
								function ( $row ) {
									return 'sms' !== Ashna_Gateway_Manager::channel_of( $row['gw'] );
								}
							)
						);
					}
					?>
					<div class="ashna-card ashna-failover-card" id="ashna-failover-card">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-blue">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
								</span>
								<div>
									<h2>زنجیره پشتیبان، سرعت و ضدقطعی ارسال</h2>
									<p>اگر درگاهی قطع یا کند شد، کاربر معطل نمی‌ماند و کد بلافاصله از پشتیبان بعدی ارسال می‌شود.</p>
								</div>
							</div>
						</div>

						<!-- 3 Prioritized Backup Gateways (Visual Failover Pipeline) -->
						<div class="ashna-failover-section-heading"><h3>درگاه‌های پشتیبان</h3><p>اگر درگاه اصلی پاسخ ندهد، ارسال به ترتیب از این درگاه‌ها انجام می‌شود.</p></div>
						<div class="ashna-failover-pipeline">
							<div class="ashna-pipeline-step">
								<div class="ashna-pipeline-step-head">
									<span class="ashna-step-num-badge">
										<span class="ashna-step-num-circle">۱</span>
										<span>پشتیبان اول</span>
									</span>
									<span class="ashna-pill is-info">اولویت اول</span>
								</div>
								<select aria-label="درگاه پشتیبان اول" name="ashna[backup_sms_gateway_1]" id="backup_sms_gateway_1">
									<option value="none" <?php selected( $b1_selected, 'none' ); ?>>غیرفعال (ندارم)</option>
									<?php foreach ( $sms_gateways as $gw_id => $gw_obj ) : ?>
										<?php if ( 'sandbox' !== $gw_id ) : ?>
											<option value="<?php echo esc_attr( $gw_id ); ?>" <?php selected( $b1_selected, $gw_id ); ?>>
												<?php echo esc_html( $gw_obj->get_title() ); ?>
											</option>
										<?php endif; ?>
									<?php endforeach; ?>
								</select>
								<small>به محض خطای درگاه اصلی، از این پنل ارسال می‌شود.</small>
							</div>

							<div class="ashna-pipeline-step">
								<div class="ashna-pipeline-step-head">
									<span class="ashna-step-num-badge">
										<span class="ashna-step-num-circle">۲</span>
										<span>پشتیبان دوم</span>
									</span>
									<span class="ashna-pill is-muted">اولویت دوم</span>
								</div>
								<select aria-label="درگاه پشتیبان دوم" name="ashna[backup_sms_gateway_2]" id="backup_sms_gateway_2">
									<option value="none" <?php selected( $settings['backup_sms_gateway_2'], 'none' ); ?>>غیرفعال (ندارم)</option>
									<?php foreach ( $sms_gateways as $gw_id => $gw_obj ) : ?>
										<?php if ( 'sandbox' !== $gw_id ) : ?>
											<option value="<?php echo esc_attr( $gw_id ); ?>" <?php selected( $settings['backup_sms_gateway_2'], $gw_id ); ?>>
												<?php echo esc_html( $gw_obj->get_title() ); ?>
											</option>
										<?php endif; ?>
									<?php endforeach; ?>
								</select>
								<small>اگر پشتیبان اول هم خطا داد، سراغ این پنل می‌رود.</small>
							</div>

							<div class="ashna-pipeline-step">
								<div class="ashna-pipeline-step-head">
									<span class="ashna-step-num-badge">
										<span class="ashna-step-num-circle">۳</span>
										<span>پشتیبان سوم</span>
									</span>
									<span class="ashna-pill is-muted">اولویت سوم</span>
								</div>
								<select aria-label="درگاه پشتیبان سوم" name="ashna[backup_sms_gateway_3]" id="backup_sms_gateway_3">
									<option value="none" <?php selected( $settings['backup_sms_gateway_3'], 'none' ); ?>>غیرفعال (ندارم)</option>
									<?php foreach ( $sms_gateways as $gw_id => $gw_obj ) : ?>
										<?php if ( 'sandbox' !== $gw_id ) : ?>
											<option value="<?php echo esc_attr( $gw_id ); ?>" <?php selected( $settings['backup_sms_gateway_3'], $gw_id ); ?>>
												<?php echo esc_html( $gw_obj->get_title() ); ?>
											</option>
										<?php endif; ?>
									<?php endforeach; ?>
								</select>
								<small>اگر پشتیبان‌های قبلی پاسخ ندهند، این درگاه امتحان می‌شود.</small>
							</div>
						</div>

						<!-- Live Visual Failover Route Strip -->
						<p class="ashna-failover-warning" id="ashna-failover-warning" role="status" aria-live="polite" hidden></p>
						<div class="ashna-live-route-strip" id="ashna-live-failover-strip">
							<span style="font-size:12px;font-weight:700;color:var(--s-text-muted);">مسیر فعلی ارسال پیامک:</span>
							<div class="ashna-route-nodes" id="ashna-live-route-nodes">
								<span class="ashna-route-pill is-primary"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block;vertical-align:-2px;margin-left:4px;"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>اصلی: <?php echo esc_html( $ashna_active_gw_title ); ?></span>
							</div>
						</div>


						<div class="ashna-failover-section-heading ashna-failover-settings-heading"><h3>زمان‌بندی و بررسی سلامت</h3><p>زمان انتظار و رفتار درگاه‌ها هنگام قطعی را مشخص کنید.</p></div>

						<div class="ashna-fields-grid ashna-cols-2 ashna-failover-timing">
							<div class="ashna-field">
								<label for="gateway_timeout">حداکثر انتظار برای هر درگاه (ثانیه)</label>
								<input type="number" min="2" max="15" step="1" inputmode="numeric" name="ashna[gateway_timeout]" id="gateway_timeout" value="<?php echo esc_attr( (string) $settings['gateway_timeout'] ); ?>" dir="ltr" />
								<small>پس از این زمان سراغ پشتیبان می‌رود. ۲ تا ۱۵ ثانیه؛ پیشنهاد: ۵.</small>
							</div>
							<div class="ashna-field">
								<label for="gateway_cooldown">کنار گذاشتن درگاه قطع‌شده (دقیقه)</label>
								<input type="number" min="1" max="60" step="1" inputmode="numeric" name="ashna[gateway_cooldown]" id="gateway_cooldown" value="<?php echo esc_attr( (string) $settings['gateway_cooldown'] ); ?>" dir="ltr" />
								<small>درگاه قطع‌شده پس از این مدت دوباره امتحان می‌شود. ۱ تا ۶۰ دقیقه.</small>
							</div>
						</div>

						<div class="ashna-failover-switches">
						<div class="ashna-switch-row">
							<div class="ashna-switch-text">
								<strong>یادگیری زمان پاسخ هر درگاه</strong>
								<p>مهلت سوییچ بر اساس ۴ برابر زمان پاسخ معمول تنظیم می‌شود؛ حداقل ۲ ثانیه.</p>
							</div>
							<label class="ashna-switch">
								<input type="checkbox" aria-label="یادگیری زمان پاسخ هر درگاه" name="ashna[gateway_adaptive]" value="1" <?php checked( ! empty( $settings['gateway_adaptive'] ), true ); ?> />
								<span class="ashna-slider"></span>
							</label>
						</div>
						<div class="ashna-switch-row">
							<div class="ashna-switch-text">
								<strong>بررسی خودکار سلامت درگاه‌ها (هر ۵ دقیقه)</strong>
								<p>درگاه قطع‌شده پیش از ارسال کنار گذاشته می‌شود؛ بدون ارسال پیامک یا مصرف اعتبار.</p>
							</div>
							<label class="ashna-switch">
								<input type="checkbox" aria-label="بررسی خودکار سلامت درگاه‌ها" name="ashna[gateway_probe]" value="1" <?php checked( ! empty( $settings['gateway_probe'] ), true ); ?> />
								<span class="ashna-slider"></span>
							</label>
						</div>

						</div>
						<p class="ashna-failover-note" id="ashna-failover-budget-note">
							سقف کل زمان ارسال یک کد با همه پشتیبان‌ها: <strong id="ashna-failover-budget-val"><?php echo esc_html( (string) round( Ashna_Failover::total_budget() ) ); ?> ثانیه</strong>
							· برقراری اتصال با هر درگاه: حداکثر <strong id="ashna-failover-connect-val"><?php echo esc_html( (string) round( min( Ashna_Failover::CONNECT_TIMEOUT, Ashna_Failover::gateway_timeout() ) ) ); ?> ثانیه</strong>
						</p>

						<div class="ashna-failover-health-head">
							<h3 class="ashna-section-label" id="ashna-gw-health-heading">وضعیت لحظه‌ای درگاه‌های مسیر ارسال</h3>
							<button type="button" class="ashna-btn-secondary" id="ashna-reset-gw-health">بازنشانی وضعیت درگاه‌ها</button>
						</div>
						<div class="ashna-gw-health-scroll ashna-table-scroll" role="region" tabindex="0" aria-labelledby="ashna-gw-health-heading">
							<table class="ashna-modern-table ashna-gw-health-table">
								<thead>
									<tr>
										<th scope="col">درگاه</th>
										<th scope="col">نقش</th>
										<th scope="col">وضعیت</th>
										<th scope="col">آخرین زمان پاسخ</th>
										<th scope="col">میانگین موفق</th>
										<th scope="col">مهلت سوییچ</th>
										<th scope="col">آخرین خطا</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $ashna_health_rows as $ashna_row ) : ?>
										<?php
										$ashna_gw_id  = $ashna_row['gw']->get_id();
										$ashna_health = Ashna_Failover::get( $ashna_gw_id );
										$ashna_state  = Ashna_Failover::state( $ashna_gw_id );

										if ( 'sandbox' === $ashna_gw_id ) {
											$ashna_pill = array( 'is-muted', 'حالت آزمایشی' );
										} elseif ( 'open' === $ashna_state ) {
											$ashna_pill = array( 'is-err', 'کنار گذاشته شده تا ' . wp_date( 'H:i', (int) $ashna_health['open_until'] ) );
										} elseif ( 'trial' === $ashna_state ) {
											$ashna_pill = array( 'is-warn', 'در انتظار امتحان دوباره' );
										} elseif ( 0 === (int) $ashna_health['ok'] && 0 === (int) $ashna_health['fail'] ) {
											$ashna_pill = array( 'is-muted', 'هنوز استفاده نشده' );
										} elseif ( (int) $ashna_health['last_fail'] > (int) $ashna_health['last_ok'] ) {
											$ashna_pill = array( 'is-warn', 'آخرین تلاش ناموفق' );
										} else {
											$ashna_pill = array( 'is-ok', 'سالم' );
										}
										?>
										<tr data-gw="<?php echo esc_attr( $ashna_gw_id ); ?>">
											<th scope="row"><strong><?php echo esc_html( $ashna_gw_label( $ashna_gw_id, $ashna_row['gw']->get_title() ) ); ?></strong></th>
											<td><?php echo esc_html( $ashna_row['role'] ); ?></td>
											<td class="ashna-gw-health-state">
												<span class="ashna-pill <?php echo esc_attr( $ashna_pill[0] ); ?>"><?php echo esc_html( $ashna_pill[1] ); ?></span>
												<?php if ( ! empty( $ashna_health['last_probe'] ) ) : ?>
													<small class="ashna-gw-probe"><?php echo esc_html( ( $ashna_health['probe_ok'] ? 'بررسی خودکار: در دسترس، ' : 'بررسی خودکار: بی‌پاسخ، ' ) . Ashna_Failover::ago( (int) $ashna_health['last_probe'] ) ); ?></small>
												<?php endif; ?>
											</td>
											<td class="ashna-gw-health-num"><?php echo $ashna_health['last_ms'] > 0 ? esc_html( number_format( $ashna_health['last_ms'] / 1000, 1 ) . ' ثانیه' ) : '—'; ?></td>
											<td class="ashna-gw-health-num"><?php echo $ashna_health['avg_ms'] > 0 ? esc_html( number_format( $ashna_health['avg_ms'] / 1000, 1 ) . ' ثانیه' ) : '—'; ?></td>
											<td class="ashna-gw-health-slot"><?php echo 'sandbox' === $ashna_gw_id ? '—' : esc_html( number_format( Ashna_Failover::slot_for( $ashna_gw_id ), 1 ) . ' ثانیه' ); ?></td>
											<td class="ashna-gw-health-error">
												<?php if ( ! empty( $ashna_health['last_fail'] ) && '' !== $ashna_health['last_error'] ) : ?>
													<span><?php echo esc_html( Ashna_Failover::type_label( $ashna_health['last_type'] ) ); ?>: <?php echo esc_html( $ashna_health['last_error'] ); ?></span>
													<small><?php echo esc_html( Ashna_Failover::ago( (int) $ashna_health['last_fail'] ) ); ?></small>
												<?php else : ?>
													—
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
						<small class="ashna-failover-foot">با ذخیره تنظیمات، درگاه‌های کنار گذاشته‌شده هم دوباره در مسیر ارسال قرار می‌گیرند.</small>
					</div>
				</section>
