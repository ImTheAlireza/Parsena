<?php
/**
 * Admin Settings Partial: tab-dashboard.php (Compact SaaS Header, Top KPIs, 8+4 Bento & Collapsible Setup)
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$active_backups = Ashna_Gateway_Manager::get_backup_sms_gateways();
$backup_names   = array();
foreach ( $active_backups as $bgw ) {
	$backup_names[] = $bgw->get_id();
}

$captcha_labels = array(
	'none'         => 'غیرفعال',
	'arcaptcha'    => 'آرکپچا (Arcaptcha)',
	'math'         => 'کپچای ریاضی داخلی',
	'recaptcha_v3' => 'Google reCAPTCHA v3',
	'turnstile'    => 'Cloudflare Turnstile',
);
$active_captcha_label = isset( $captcha_labels[ $settings['captcha_type'] ] ) ? $captcha_labels[ $settings['captcha_type'] ] : 'غیرفعال';

$strategy_labels = array(
	'sms'               => 'فقط پیامک (SMS)',
	'bale_fallback_sms' => 'اول بله ← سپس پیامک',
	'sms_fallback_bale' => 'اول پیامک ← سپس بله',
	'bale'              => 'فقط پیام‌رسان بله',
	'both'                   => 'ارسال همزمان (پیامک + بله)',
	'messenger'              => 'فقط زنجیره پیام‌رسان‌ها',
	'messenger_fallback_sms' => 'اول زنجیره پیام‌رسان‌ها ← سپس پیامک',
	'intl'                   => 'فقط تلگرام و واتساپ',
	'intl_fallback_sms'      => 'اول تلگرام/واتساپ ← سپس پیامک',
);
$active_strategy_label = isset( $strategy_labels[ $settings['mobile_delivery_channel'] ] )
	? $strategy_labels[ $settings['mobile_delivery_channel'] ]
	: $settings['mobile_delivery_channel'];

$step1_done = ( 'sandbox' !== $settings['active_sms_gateway'] )
	|| ! empty( $settings['bale_api_key'] )
	|| ! empty( $settings['bale_bot_token'] )
	|| ! empty( $settings['msgway_api_key'] )
	|| ! empty( $settings['telegram_enabled'] )
	|| ! empty( $settings['whatsapp_enabled'] )
	|| ! empty( $settings['eitaa_enabled'] )
	|| ! empty( $settings['rubika_enabled'] );
$step2_done = ! empty( $settings['mobile_delivery_channel'] );
$step3_done = ! empty( $settings['enable_passkey'] );
$step4_done = 'none' !== $settings['captcha_type'];
$step5_done = ! empty( $settings['wc_replace_myaccount'] ) || ! empty( $settings['enable_global_modal'] ) || ! empty( $settings['wp_login_integration'] );

$checklist_steps = array(
	array(
		'done'          => $step1_done,
		'title'         => '۱. اتصال درگاه پیامک یا پیام‌رسان بله',
		'desc'          => $step1_done
			? sprintf( 'درگاه «%s» متصل و آماده ارسال کد به کاربران است.', $active_gw_title )
			: 'درگاه فعلی روی حالت آزمایشی (Sandbox) است؛ کلید API اپراتور پیامک یا سفیر بله را وارد کنید.',
		'status_text'   => $step1_done ? 'متصل و فعال' : 'در انتظار اتصال',
		'btn_text'      => 'تنظیم درگاه پیامک',
		'target_tab'    => 'sms_gateways',
		'target_anchor' => 'ashna-tab-sms_gateways',
		'tip'           => true,
	),
	array(
		'done'          => $step2_done,
		'title'         => '۲. انتخاب مسیر ارسال کد و عضویت خودکار',
		'desc'          => sprintf( 'استراتژی فعلی: «%s» با کد %d رقمی.', $active_strategy_label, (int) $settings['otp_length'] ),
		'status_text'   => 'پیکربندی شده',
		'btn_text'      => 'سناریوی ورود',
		'target_tab'    => 'auth_flow',
		'target_anchor' => 'ashna-mobile-strategy-card',
	),
	array(
		'done'          => $step3_done,
		'title'         => '۳. فعال‌سازی ورود بیومتریک بدون رمز (Passkey)',
		'desc'          => $step3_done
			? 'ورود سریع با اثر انگشت و تشخیص چهره (FaceID / TouchID) برای مشتریان فعال است.'
			: 'با فعال‌سازی Passkey، کاربران در مراجعات بعدی بدون نیاز به پیامک با اثر انگشت وارد می‌شوند.',
		'status_text'   => $step3_done ? 'فعال شده' : 'پیشنهادی',
		'btn_text'      => 'تنظیم Passkey',
		'target_tab'    => 'auth_flow',
		'target_anchor' => 'ashna-passkey-card',
	),
	array(
		'done'          => $step4_done,
		'title'         => '۴. ایمن‌سازی فرم در برابر ربات‌ها (کپچا و فایروال)',
		'desc'          => $step4_done
			? sprintf( 'سپر امنیتی «%s» به همراه محدودیت %d درخواست در ساعت فعال است.', $active_captcha_label, (int) $settings['max_requests_per_hour'] )
			: 'برای جلوگیری از ارسال پیامک‌های جعلی، آرکپچا یا کپچای ریاضی را فعال نمایید.',
		'status_text'   => $step4_done ? 'محافظت فعال' : 'پیشنهاد امنیتی',
		'btn_text'      => 'امنیت و فایروال',
		'target_tab'    => 'security_firewall',
		'target_anchor' => ( 'none' === $settings['captcha_type'] ) ? 'ashna-captcha-card' : 'ashna-rate-limit-card',
	),
	array(
		'done'          => $step5_done,
		'title'         => '۵. نمایش فرم ورود در سایت (ووکامرس / المنتور / شورت‌کد)',
		'desc'          => 'جایگزینی خودکار فرم حساب کاربری ووکامرس، ویجت اختصاصی المنتور یا شورت‌کد [ashna_otp_login].',
		'status_text'   => $step5_done ? 'متصل به سایت' : 'آماده جایگذاری',
		'btn_text'      => 'ووکامرس و المنتور',
		'target_tab'    => 'woocommerce',
		'target_anchor' => 'ashna-wc-core-card',
		'shortcode'     => '[ashna_otp_login]',
		'tip'           => true,
	),
);

$dc_channel_names = array(
	'sms'                    => 'پیامک',
	'bale'                   => 'بله',
	'both'                   => 'پیامک و بله',
	'bale_fallback_sms'      => 'بله و پیامک',
	'sms_fallback_bale'      => 'پیامک و بله',
	'messenger'              => 'پیام‌رسان‌های ایرانی',
	'messenger_fallback_sms' => 'پیام‌رسان و پیامک',
);
$dc_channel_label = isset( $dc_channel_names[ $settings['mobile_delivery_channel'] ] )
	? $dc_channel_names[ $settings['mobile_delivery_channel'] ]
	: $active_strategy_label;

$checklist_completed = 0;
foreach ( $checklist_steps as $c_step ) {
	if ( ! empty( $c_step['done'] ) ) {
		++$checklist_completed;
	}
}
$checklist_total   = count( $checklist_steps );
$checklist_percent = (int) round( ( $checklist_completed / $checklist_total ) * 100 );

$ashna_migration_callout = class_exists( 'Ashna_Migrator' )
	? Ashna_Migrator::get_dashboard_callout_context()
	: array( 'show' => false );
?>
				<section class="ashna-panel active" id="ashna-tab-dashboard">
					<!-- Compact SaaS Page Header -->
					<header class="ashna-dash-header" data-page-hero="dashboard">
						<div class="ashna-dash-header-copy">
							<div class="ashna-title-with-help">
								<h2>پیشخوان و آمار عملکرد</h2>
								<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: پیشخوان و آمار عملکرد">
									<svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg>
									<span class="ashna-help-bubble" role="tooltip">وضعیت ارسال کد، آمار عملکرد، مسیر ورود و سلامت افزونه را در یک نگاه بررسی و مدیریت کنید.</span>
								</button>
							</div>
							<p class="ashna-dash-subtitle">نمای کلی ارسال کد، نرخ تبدیل و وضعیت پیکربندی افزونه</p>
						</div>
						<div class="ashna-dash-header-actions">
							<span class="ashna-dash-status-pill <?php echo ( $checklist_completed === $checklist_total && 'sandbox' !== $settings['active_sms_gateway'] ) ? 'is-ready' : 'is-attention'; ?>">
								<i></i>
								<?php if ( 'sandbox' === $settings['active_sms_gateway'] ) : ?>
									<span>حالت آزمایشی (Sandbox)</span>
								<?php elseif ( $checklist_completed === $checklist_total ) : ?>
									<span>همه‌چیز آماده و متصل</span>
								<?php else : ?>
									<span><?php echo esc_html( sprintf( 'تکمیل راه‌اندازی: %d از %d', $checklist_completed, $checklist_total ) ); ?></span>
								<?php endif; ?>
							</span>
							<button type="button" class="ashna-jump-tab ashna-dash-quick-btn" data-target-tab="tools_backup" data-ashna-jump-target="ashna_test_recipient">
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
								<span>تست ارسال</span>
							</button>
						</div>
					</header>

					<?php if ( ! empty( $ashna_migration_callout['show'] ) ) : ?>
						<div class="ashna-dash-migration-callout <?php echo ! empty( $ashna_migration_callout['has_legacy'] ) ? 'is-legacy-found' : ''; ?>" id="ashna-dash-migration-callout" role="region" aria-label="ویزارد مهاجرت کاربران قدیمی">
							<div class="ashna-dash-migration-main">
								<span class="ashna-dash-migration-icon" aria-hidden="true">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="m22 11-3 3-3-3"/></svg>
								</span>
								<div class="ashna-dash-migration-copy">
									<div class="ashna-dash-migration-title-row">
										<strong><?php echo esc_html( $ashna_migration_callout['headline'] ); ?></strong>
										<?php if ( ! empty( $ashna_migration_callout['has_legacy'] ) ) : ?>
											<span class="ashna-pill is-ok">شناسایی خودکار</span>
										<?php else : ?>
											<span class="ashna-pill is-info">مهاجرت یک‌کلیکی</span>
										<?php endif; ?>
									</div>
									<p><?php echo esc_html( $ashna_migration_callout['description'] ); ?></p>
								</div>
							</div>
							<div class="ashna-dash-migration-actions">
								<button type="button" class="ashna-btn-save ashna-dash-migration-go" data-ashna-jump-tab="tools_backup" data-ashna-jump-target="ashna-tools-migration-card">
									<span>شروع ویزارد مهاجرت</span>
									<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
								</button>
								<button type="button" class="ashna-btn-secondary ashna-dash-migration-dismiss" id="ashna-dash-migration-dismiss">
									دیگر نشان نده
								</button>
							</div>
						</div>
					<?php endif; ?>

					<!-- Row 1: Performance KPIs (Primary Above-the-Fold Row) -->
					<div class="ashna-dc">
						<div class="ashna-dc-grid ashna-dc-kpi-grid" aria-label="آمار عملکرد">
							<article class="ashna-dc-card ashna-dc-kpi is-blue">
								<div class="ashna-dc-top">
									<span class="ashna-dc-icon" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
									</span>
									<span class="ashna-dc-label">کل کدهای ارسال‌شده</span>
								</div>
								<div class="ashna-dc-body">
									<strong class="ashna-dc-number"><?php echo esc_html( number_format_i18n( $stats['total'] ) ); ?></strong>
									<span class="ashna-dc-hint"><?php echo esc_html( number_format_i18n( $stats['today'] ) ); ?> ارسال در امروز</span>
								</div>
							</article>

							<article class="ashna-dc-card ashna-dc-kpi is-green">
								<div class="ashna-dc-top">
									<span class="ashna-dc-icon" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
									</span>
									<span class="ashna-dc-label">ورودهای موفق (Verified)</span>
								</div>
								<div class="ashna-dc-body">
									<strong class="ashna-dc-number"><?php echo esc_html( number_format_i18n( $stats['verified'] ) ); ?></strong>
									<span class="ashna-dc-hint">نرخ تبدیل: %<?php echo esc_html( (string) $stats['conversion_rate'] ); ?></span>
								</div>
							</article>

							<article class="ashna-dc-card ashna-dc-kpi is-purple">
								<div class="ashna-dc-top">
									<span class="ashna-dc-icon" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
									</span>
									<span class="ashna-dc-label">کاربران ثبت‌نامی با OTP</span>
								</div>
								<div class="ashna-dc-body">
									<strong class="ashna-dc-number"><?php echo esc_html( number_format_i18n( $stats['otp_users'] ) ); ?></strong>
									<span class="ashna-dc-hint">ثبت‌نام خودکار یکپارچه</span>
								</div>
							</article>

							<article class="ashna-dc-card ashna-dc-kpi <?php echo (int) $stats['failed'] > 0 ? 'is-red' : 'is-slate'; ?>">
								<div class="ashna-dc-top">
									<span class="ashna-dc-icon" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
									</span>
									<span class="ashna-dc-label">ارسال‌های ناموفق / خطا</span>
								</div>
								<div class="ashna-dc-body">
									<strong class="ashna-dc-number"><?php echo esc_html( number_format_i18n( $stats['failed'] ) ); ?></strong>
									<span class="ashna-dc-hint"><?php echo esc_html( (string) count( $active_lockouts ) ); ?> مسدودی امنیتی فعال</span>
								</div>
							</article>
						</div>
					</div>

					<!-- Row 2: 7-Day Chart (Main) + Compact Setup Status (Side) -->
					<div class="ashna-dash-bento">
						<!-- 7-Day Visual Bar Chart -->
						<div class="ashna-card ashna-dash-chart-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-blue">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
									</span>
									<div>
										<h2>نمودار ارسال کد در ۷ روز گذشته</h2>
										<p>روند درخواست‌ها و ورودهای موفق روزانه</p>
									</div>
								</div>
								<div class="ashna-chart-legend">
									<span><i style="background:#3b82f6;"></i> کل ارسالی</span>
									<span><i style="background:#10b981;"></i> تایید شده</span>
								</div>
							</div>
							<div class="ashna-bar-chart">
								<?php foreach ( $chart_data as $day ) : ?>
									<div class="ashna-bar-col">
										<div class="ashna-bar-track" title="<?php echo esc_attr( sprintf( '%s: %d ارسال (%d موفق)', $day['label'], $day['total'], $day['verified'] ) ); ?>">
											<div class="ashna-bar-fill-total" style="height:<?php echo esc_attr( (string) $day['height_pct'] ); ?>%;">
												<span class="ashna-bar-num"><?php echo esc_html( (string) $day['total'] ); ?></span>
											</div>
										</div>
										<span class="ashna-bar-label"><?php echo esc_html( $day['label'] ); ?></span>
									</div>
								<?php endforeach; ?>
							</div>
						</div>

						<!-- Compact Setup & Configuration Status -->
						<div class="ashna-card ashna-dash-config-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-cyan">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
									</span>
									<div>
										<h2>وضعیت راه‌اندازی</h2>
										<p>دسترسی سریع به تنظیمات کلیدی</p>
									</div>
								</div>
							</div>
							<div class="ashna-dash-config-list">
								<button type="button" class="ashna-dash-config-item ashna-jump-tab <?php echo 'sandbox' === $settings['active_sms_gateway'] ? 'is-amber' : 'is-green'; ?>" data-target-tab="sms_gateways">
									<span class="ashna-dash-config-icon" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/></svg>
									</span>
									<span class="ashna-dash-config-meta">
										<span class="ashna-dash-config-kicker">درگاه پیامک</span>
										<strong><?php echo esc_html( $active_gw_title ); ?></strong>
										<small><?php echo esc_html( empty( $backup_names ) ? 'بدون پشتیبان (Failover)' : sprintf( '%d پشتیبان (%s)', count( $backup_names ), implode( '، ', $backup_names ) ) ); ?></small>
									</span>
									<span class="ashna-dash-config-go" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
									</span>
								</button>

								<button type="button" class="ashna-dash-config-item ashna-jump-tab is-blue" data-target-tab="auth_flow">
									<span class="ashna-dash-config-icon" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.5 6h4a4 4 0 0 1 4 4v5.5"/><path d="m14 15 2.5 2.5L19 15"/></svg>
									</span>
									<span class="ashna-dash-config-meta">
										<span class="ashna-dash-config-kicker">مسیر ارسال کد</span>
										<strong><?php echo esc_html( $dc_channel_label ); ?></strong>
										<small>Passkey: <?php echo ! empty( $settings['enable_passkey'] ) ? 'فعال' : 'غیرفعال'; ?> • کد <?php echo esc_html( (string) $settings['otp_length'] ); ?> رقمی</small>
									</span>
									<span class="ashna-dash-config-go" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
									</span>
								</button>

								<button type="button" class="ashna-dash-config-item ashna-jump-tab <?php echo 'none' === $settings['captcha_type'] ? 'is-amber' : 'is-green'; ?>" data-target-tab="security_firewall">
									<span class="ashna-dash-config-icon" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
									</span>
									<span class="ashna-dash-config-meta">
										<span class="ashna-dash-config-kicker">امنیت و ضد اسپم</span>
										<strong><?php echo esc_html( $active_captcha_label ); ?></strong>
										<small>سقف مجاز: <?php echo esc_html( (string) $settings['max_requests_per_hour'] ); ?> بار در ساعت</small>
									</span>
									<span class="ashna-dash-config-go" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
									</span>
								</button>

								<button type="button" class="ashna-dash-config-item ashna-jump-tab is-green" data-target-tab="woocommerce">
									<span class="ashna-dash-config-icon" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
									</span>
									<span class="ashna-dash-config-meta">
										<span class="ashna-dash-config-kicker">المنتور و شورت‌کد</span>
										<strong>یکپارچگی قالب و صفحه‌ساز</strong>
										<small>۲ ویجت بومی المنتور + سازگار با دیجیتز</small>
									</span>
									<span class="ashna-dash-config-go" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
									</span>
								</button>
							</div>
						</div>
					</div>

					<!-- Row 3: Recent Logs (Main) + System Health (Side) -->
					<div class="ashna-dash-bento">
						<!-- Recent Logs Feed -->
						<div class="ashna-card ashna-dash-logs-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-purple">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
									</span>
									<div>
										<h2>آخرین کدهای ارسال‌شده</h2>
										<p>۶ درخواست اخیر ثبت‌شده در سیستم</p>
									</div>
								</div>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=ashna-otp-logs' ) ); ?>" class="ashna-btn-secondary">مشاهده تمام لاگ‌ها</a>
							</div>
							<div class="ashna-table-scroll" role="region" tabindex="0" aria-label="جدول آخرین کدهای ارسال‌شده؛ در صفحه‌های کوچک با پیمایش افقی">
								<table class="ashna-modern-table">
									<thead>
										<tr>
											<th>گیرنده</th>
											<th>کانال / درگاه</th>
											<th>کد OTP</th>
											<th>وضعیت</th>
											<th>پاسخ سرور</th>
											<th>زمان</th>
										</tr>
									</thead>
									<tbody>
										<?php if ( empty( $recent_logs ) ) : ?>
											<tr><td colspan="6" class="ashna-empty-cell" style="text-align:center;padding:24px;">هنوز هیچ کد یکبارمصرفی ارسال نشده است.</td></tr>
										<?php else : ?>
											<?php foreach ( $recent_logs as $rlog ) : ?>
												<tr>
													<td><strong dir="ltr"><?php echo esc_html( $rlog->recipient ); ?></strong></td>
													<td><span class="ashna-pill is-muted"><?php echo esc_html( $rlog->channel . ' / ' . $rlog->gateway ); ?></span></td>
													<td><code class="ashna-otp-code-pill" dir="ltr"><?php echo esc_html( $rlog->otp_code ); ?></code></td>
													<td>
														<?php if ( 'verified' === $rlog->status ) : ?>
															<span class="ashna-pill is-ok">تایید شده</span>
														<?php elseif ( 'failed' === $rlog->status ) : ?>
															<span class="ashna-pill is-err">خطا</span>
														<?php elseif ( 'sent' === $rlog->status ) : ?>
															<span class="ashna-pill is-info">ارسال شده</span>
														<?php elseif ( 'pending' === $rlog->status ) : ?>
															<span class="ashna-pill is-info">در حال ارسال</span>
														<?php else : ?>
															<span class="ashna-pill is-muted">منقضی</span>
														<?php endif; ?>
													</td>
													<td><?php echo esc_html( $rlog->response_message ); ?></td>
													<td dir="ltr"><?php echo esc_html( $rlog->created_at ); ?></td>
												</tr>
											<?php endforeach; ?>
										<?php endif; ?>
									</tbody>
								</table>
							</div>
						</div>

						<!-- System Health Check -->
						<div class="ashna-card ashna-dash-health-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-green">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
									</span>
									<div>
										<h2>وضعیت سلامت سیستم</h2>
										<p>پیش‌نیازها و یکپارچگی‌ها</p>
									</div>
								</div>
							</div>
							<ul class="ashna-health-list">
								<li>
									<span>ماژول cURL و وب‌سرویس</span>
									<span class="ashna-pill <?php echo $curl_active ? 'is-ok' : 'is-err'; ?>"><?php echo $curl_active ? 'فعال' : 'غیرفعال'; ?></span>
								</li>
								<li>
									<span>ماژول رمزنگاری OpenSSL</span>
									<span class="ashna-pill <?php echo $openssl_active ? 'is-ok' : 'is-err'; ?>"><?php echo $openssl_active ? 'فعال' : 'غیرفعال'; ?></span>
								</li>
								<li>
									<span>فروشگاه‌ساز ووکامرس</span>
									<span class="ashna-pill <?php echo $wc_active ? 'is-ok' : 'is-warn'; ?>"><?php echo $wc_active ? 'نصب و فعال' : 'نصب نیست'; ?></span>
								</li>
								<li>
									<span>ویجت‌های المنتور</span>
									<span class="ashna-pill <?php echo $elementor_active ? 'is-ok' : 'is-muted'; ?>"><?php echo $elementor_active ? 'فعال (۲ ویجت)' : 'نصب نیست'; ?></span>
								</li>
								<li>
									<span>سازگاری متای دیجیتز (Digits)</span>
									<span class="ashna-pill is-ok">فعال (دوطرفه)</span>
								</li>
							</ul>
						</div>
					</div>

					<!-- Row 4: Collapsible Quick Setup Checklist (auto-collapsed when 100% done) -->
					<details class="ashna-card ashna-setup-checklist-card ashna-checklist-disclosure"<?php echo $checklist_completed < $checklist_total ? ' open' : ''; ?>>
						<summary class="ashna-checklist-summary">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-green" aria-hidden="true">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
								</span>
								<div>
									<strong class="ashna-checklist-summary-title">چک‌لیست راه‌اندازی سریع افزونه</strong>
									<p class="ashna-checklist-summary-desc">راهنمای گام‌به‌گام برای اتصال درگاه، شخصی‌سازی و فعال‌سازی ورود در سایت</p>
								</div>
							</div>

							<div class="ashna-checklist-summary-end">
								<div class="ashna-checklist-progress-wrap">
									<div class="ashna-checklist-progress-meta">
										<span class="ashna-checklist-progress-label"><?php echo esc_html( sprintf( '%d از %d گام تکمیل شده', $checklist_completed, $checklist_total ) ); ?></span>
										<strong class="ashna-checklist-progress-pct">%<?php echo esc_html( (string) $checklist_percent ); ?></strong>
									</div>
									<div class="ashna-checklist-progress-bar">
										<div class="ashna-checklist-progress-fill" style="width:<?php echo esc_attr( (string) $checklist_percent ); ?>%;"></div>
									</div>
								</div>
								<span class="ashna-checklist-chevron" aria-hidden="true">
									<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
								</span>
							</div>
						</summary>

						<div class="ashna-checklist-body">
							<div class="ashna-checklist-list">
								<?php foreach ( $checklist_steps as $step_idx => $c_step ) : ?>
									<div class="ashna-checklist-row <?php echo ! empty( $c_step['done'] ) ? 'is-done' : 'is-pending'; ?>">
										<div class="ashna-checklist-main">
											<span class="ashna-checklist-check <?php echo ! empty( $c_step['done'] ) ? 'is-done' : 'is-pending'; ?>">
												<?php if ( ! empty( $c_step['done'] ) ) : ?>
													<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
												<?php else : ?>
													<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
												<?php endif; ?>
											</span>
											<div class="ashna-checklist-text">
												<strong><?php echo esc_html( $c_step['title'] ); ?></strong>
												<p><?php echo esc_html( $c_step['desc'] ); ?></p>
											</div>
										</div>

										<div class="ashna-checklist-actions">
											<?php if ( ! empty( $c_step['shortcode'] ) ) : ?>
												<button type="button" class="ashna-copy-btn" data-copy="<?php echo esc_attr( $c_step['shortcode'] ); ?>" title="کپی شورت‌کد فرم ورود">
													کپی <code><?php echo esc_html( $c_step['shortcode'] ); ?></code>
												</button>
											<?php endif; ?>
											<span class="ashna-pill <?php echo ! empty( $c_step['done'] ) ? 'is-ok' : 'is-warn'; ?>">
												<?php echo esc_html( $c_step['status_text'] ); ?>
											</span>
											<button type="button" class="ashna-checklist-jump ashna-jump-tab" data-target-tab="<?php echo esc_attr( $c_step['target_tab'] ); ?>"<?php echo ! empty( $c_step['target_anchor'] ) ? ' data-ashna-jump-target="' . esc_attr( $c_step['target_anchor'] ) . '"' : ''; ?>>
												<span><?php echo esc_html( $c_step['btn_text'] ); ?></span>
												<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
											</button>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</details>
				</section>
