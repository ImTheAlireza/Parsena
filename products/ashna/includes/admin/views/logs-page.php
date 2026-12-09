<?php
/**
 * Ashna - Modern Logs & Analytics Table View
 *
 * @package Ashna
 * @var array  $logs_data
 * @var array  $stats
 * @var int    $paged
 * @var int    $per_page
 * @var string $search
 * @var string $status
 * @var string $channel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$items       = $logs_data['items'];
$total_items = $logs_data['total'];
$total_pages = ceil( $total_items / $per_page );

$export_csv_url = wp_nonce_url(
	add_query_arg(
		array(
			'page'                  => 'ashna-otp-logs',
			'ashna_export_logs_csv' => '1',
		),
		admin_url( 'admin.php' )
	),
	'ashna_export_csv_action',
	'nonce'
);
?>
<!-- Icon sprite used by the page hero -->
<svg aria-hidden="true" style="position:absolute;width:0;height:0;overflow:hidden" xmlns="http://www.w3.org/2000/svg"><defs>
<symbol fill="none" id="ashna-i-dashboard" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><path d="M4 13h6V4H4v9Zm0 7h6v-4H4v4Zm10 0h6v-9h-6v9Zm0-16v4h6V4h-6Z"></path></symbol>
<symbol fill="none" id="ashna-i-flow" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="6" cy="6" r="2.5"></circle><circle cx="18" cy="18" r="2.5"></circle><path d="M8.5 6h4a4 4 0 0 1 4 4v5.5M16 18H12a4 4 0 0 1-4-4V8.5"></path><path d="m14 15 2.5 2.5L19 15"></path></symbol>
<symbol fill="none" id="ashna-i-sms" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><rect height="19" rx="3" width="12" x="6" y="2.5"></rect><path d="M10 5h4M11 18.5h2"></path></symbol>
<symbol fill="none" id="ashna-i-mail" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><rect height="14" rx="3" width="18" x="3" y="5"></rect><path d="m4 7 8 6 8-6"></path></symbol>
<symbol fill="none" id="ashna-i-design" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><path d="m12 3 2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2L12 3Z"></path><path d="m19 17 .8 2.2L22 20l-2.2.8L19 23l-.8-2.2L16 20l2.2-.8L19 17Z"></path></symbol>
<symbol fill="none" id="ashna-i-social" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"></circle><path d="M3.5 19v-1.5A4.5 4.5 0 0 1 8 13h2a4.5 4.5 0 0 1 4.5 4.5V19"></path><path d="M16 5.5a3 3 0 0 1 0 5.8M18 13.5a4.5 4.5 0 0 1 2.5 4V19"></path></symbol>
<symbol fill="none" id="ashna-i-store" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><path d="M4 10v10h16V10M3 10l2-6h14l2 6a3 3 0 0 1-5 2.2A3 3 0 0 1 12 12a3 3 0 0 1-4 .2A3 3 0 0 1 3 10Z"></path><path d="M9 20v-5h6v5"></path></symbol>
<symbol fill="none" id="ashna-i-shield" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.4 8.6-8 10-4.6-1.4-8-5-8-10V6l8-3Z"></path><path d="m8.5 12 2.2 2.2 4.8-5"></path></symbol>
<symbol fill="none" id="ashna-i-tools" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><path d="M14.5 6.5a4 4 0 0 0-5-5L12 4 9 7 6.5 4.5a4 4 0 0 0 5 5L4 17l3 3 7.5-7.5a4 4 0 0 0 5-5L17 10l-3-3 2.5-2.5"></path></symbol>
<symbol fill="none" id="ashna-i-chart" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"></path></symbol>
<symbol fill="none" id="ashna-i-logs" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" viewBox="0 0 24 24"><path d="M5 3h14v18H5z"></path><path d="M8 8h8M8 12h8M8 16h5"></path></symbol>
</defs></svg>
<div class="ashna-app-shell ashna-logs-shell" id="ashna-app-shell" dir="rtl">
	<script>
	(function () {
		var shell = document.getElementById('ashna-app-shell');
		if (!shell) { return; }
		document.documentElement.classList.add('ashna-admin-page');
		try {
			if (localStorage.getItem('ashna_admin_dark_mode') === '1') {
				shell.classList.add('is-dark');
				document.documentElement.classList.add('ashna-admin-dark');
			}
			if (localStorage.getItem('ashna_admin_seasonal_snow') !== '0') {
				shell.classList.add('is-seasonal');
				document.documentElement.classList.add('ashna-admin-seasonal');
			}
			if (localStorage.getItem('ashna_admin_seasonal_seen') !== '1') {
				shell.classList.add('ashna-seasonal-unseen');
			}
		} catch (e) {}
	})();
	</script>
	<style>
		#ashna-app-shell .ashna-theme-linear-icon { display: inline-flex !important; align-items: center !important; justify-content: center !important; width: 20px !important; height: 20px !important; line-height: 0 !important; }
		#ashna-app-shell .ashna-icon-moon { display: block !important; width: 20px !important; height: 20px !important; flex-shrink: 0 !important; }
		#ashna-app-shell .ashna-icon-sun { display: none !important; width: 20px !important; height: 20px !important; flex-shrink: 0 !important; }
		#ashna-app-shell.is-dark .ashna-icon-moon { display: none !important; }
		#ashna-app-shell.is-dark .ashna-icon-sun { display: block !important; }
		#ashna-app-shell .ashna-seasonal-icon-wrap { display: inline-flex !important; align-items: center !important; justify-content: center !important; width: 20px !important; height: 20px !important; line-height: 0 !important; }
		#ashna-app-shell .ashna-icon-snowflake { display: block !important; width: 20px !important; height: 20px !important; flex-shrink: 0 !important; }
		#ashna-app-shell .ashna-seasonal-dot { position: absolute; top: 6px; right: 6px; width: 6px; height: 6px; border-radius: 50%; background: #38bdf8; box-shadow: 0 0 0 2px var(--s-bg-surface, #ffffff); opacity: 0; transform: scale(0.5); transition: opacity 0.18s ease, transform 0.18s ease; pointer-events: none; }
		#ashna-app-shell.is-seasonal .ashna-seasonal-dot { opacity: 1; transform: scale(1); }
	</style>
	<?php
	// Refreshed UI layers: printed right after this page's own styles so their
	// overrides win the cascade (core -> page -> refresh -> refinement).
	if ( wp_style_is( 'ashna-ui-refresh', 'registered' ) ) {
		wp_print_styles( array( 'ashna-ui-refresh', 'ashna-refinement-2026' ) );
	}
	?>
	<header class="ashna-topbar">
		<div class="ashna-topbar-brand">
			<div class="ashna-brand-logo">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:24px;height:24px;flex-shrink:0;display:block;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/></svg>
			</div>
			<div>
				<div class="ashna-brand-title-row">
					<h1>گزارش کدهای ارسالی (آشنا)</h1>
					<span class="ashna-badge-ver"><?php echo esc_html( number_format_i18n( $total_items ) ); ?> رکورد</span>
				</div>
				<p>مشاهده وضعیت ارسال پیامک‌ها، بله، ایمیل‌ها و ورودهای بیومتریک</p>
			</div>
		</div>

		<div class="ashna-topbar-actions">
			<button type="button" id="ashna-theme-toggle" class="ashna-icon-btn" aria-label="تغییر حالت روشن و تاریک گزارش‌ها" title="تغییر حالت روشن و تاریک گزارش‌ها" style="padding:0 !important;width:40px !important;height:40px !important;display:inline-flex !important;align-items:center !important;justify-content:center !important;">
				<span class="ashna-theme-linear-icon">
					<svg class="ashna-icon-moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
					<svg class="ashna-icon-sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
				</span>
			</button>

			<button type="button" id="ashna-seasonal-toggle" class="ashna-icon-btn ashna-seasonal-toggle-btn" aria-label="حالت زمستانی و بارش برف" title="حالت زمستانی و بارش برف (روشن/خاموش)" aria-pressed="true" style="padding:0 !important;width:40px !important;height:40px !important;display:inline-flex !important;align-items:center !important;justify-content:center !important;position:relative;">
				<span class="ashna-seasonal-icon-wrap" aria-hidden="true">
					<svg class="ashna-icon-snowflake" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/><path d="M8 15h.01"/><path d="M8 19h.01"/><path d="M12 17h.01"/><path d="M12 21h.01"/><path d="M16 15h.01"/><path d="M16 19h.01"/></svg>
				</span>
				<span class="ashna-seasonal-dot" aria-hidden="true"></span>
			</button>

			<a href="<?php echo esc_url( $export_csv_url ); ?>" class="ashna-btn-secondary">
				<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:17px;height:17px;flex-shrink:0;display:block;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
				<span>خروجی اکسل (CSV)</span>
			</a>

			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ashna-otp' ) ); ?>" class="ashna-btn-save" style="text-decoration:none;">
				<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:17px;height:17px;flex-shrink:0;display:block;"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
				<span>بازگشت به تنظیمات</span>
			</a>
		</div>
	</header>

	<div class="ashna-logs-content" style="padding:24px;">
<section class="ashna-page-hero" data-page-hero="logs" aria-label="گزارش کدهای یکبارمصرف"><div class="ashna-page-hero-copy"><span class="ashna-page-eyebrow">پایش و گزارش‌ها</span><div class="ashna-title-with-help"><h2>هر کد ارسالی، یک ردیف روشن در گزارش‌ها</h2><button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: هر کد ارسالی، یک ردیف روشن در گزارش‌ها"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">ارسال‌ها، ورودهای موفق، خطاها و کانال‌ها را جست‌وجو و فیلتر کنید و در صورت نیاز لاگ‌های قدیمی را پاکسازی کنید.</span></button></div><p class="ashna-help-source" data-help-source="true">ارسال‌ها، ورودهای موفق، خطاها و کانال‌ها را جست‌وجو و فیلتر کنید و در صورت نیاز لاگ‌های قدیمی را پاکسازی کنید.</p></div><div class="ashna-page-hero-side"><span aria-hidden="true" class="ashna-page-hero-icon"><svg aria-hidden="true" class="ashna-hero-svg"><use href="#ashna-i-logs"></use></svg></span><span class="ashna-page-hero-badge">نمای شفاف از وضعیت ارسال</span></div><span aria-hidden="true" class="ashna-page-hero-orb is-one"></span><span aria-hidden="true" class="ashna-page-hero-orb is-two"></span></section>		<!-- KPI Summary -->
		<div class="ashna-kpi-grid" style="margin-bottom:20px;">
			<div class="ashna-kpi-card">
				<div class="ashna-kpi-main">
					<div class="ashna-kpi-icon is-blue"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg></div>
					<div class="ashna-kpi-info">
						<span>کل کدهای ثبت‌شده</span>
						<small>مجموع لاگ‌ها</small>
					</div>
				</div>
				<div class="ashna-kpi-number-box is-blue">
					<strong><?php echo esc_html( number_format_i18n( $stats['total'] ) ); ?></strong>
				</div>
			</div>
			<div class="ashna-kpi-card">
				<div class="ashna-kpi-main">
					<div class="ashna-kpi-icon is-green"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
					<div class="ashna-kpi-info">
						<span>تایید و وارد شده</span>
						<small>ورودهای موفق</small>
					</div>
				</div>
				<div class="ashna-kpi-number-box is-green">
					<strong><?php echo esc_html( number_format_i18n( $stats['verified'] ) ); ?></strong>
				</div>
			</div>
			<div class="ashna-kpi-card">
				<div class="ashna-kpi-main">
					<div class="ashna-kpi-icon is-purple"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div>
					<div class="ashna-kpi-info">
						<span>ارسالی امروز</span>
						<small>۲۴ ساعت اخیر</small>
					</div>
				</div>
				<div class="ashna-kpi-number-box is-purple">
					<strong><?php echo esc_html( number_format_i18n( $stats['today'] ) ); ?></strong>
				</div>
			</div>
			<div class="ashna-kpi-card">
				<div class="ashna-kpi-main">
					<div class="ashna-kpi-icon is-red"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div>
					<div class="ashna-kpi-info">
						<span>خطا در ارسال</span>
						<small>ارسال ناموفق</small>
					</div>
				</div>
				<div class="ashna-kpi-number-box is-red">
					<strong><?php echo esc_html( number_format_i18n( $stats['failed'] ) ); ?></strong>
				</div>
			</div>
		</div>

		<!-- Filter & Cleanup Card -->
		<div class="ashna-card" style="margin-bottom:20px;padding:16px 22px;">
			<div class="ashna-logs-toolbar">
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="ashna-logs-filter-form">
					<input type="hidden" name="page" value="ashna-otp-logs" />
					<input type="search" name="s" aria-label="جست‌وجوی گزارش‌ها" value="<?php echo esc_attr( $search ); ?>" placeholder="جستجوی شماره، ایمیل یا IP..." style="min-width:220px;" />
					<select name="status" aria-label="فیلتر وضعیت">
						<option value="">همه وضعیت‌ها</option>
						<option value="sent" <?php selected( $status, 'sent' ); ?>>ارسال شده (فعال)</option>
						<option value="verified" <?php selected( $status, 'verified' ); ?>>تایید شده</option>
						<option value="failed" <?php selected( $status, 'failed' ); ?>>ناموفق</option>
						<option value="expired" <?php selected( $status, 'expired' ); ?>>منقضی شده</option>
					</select>
					<select name="channel" aria-label="فیلتر کانال">
						<option value="">همه کانال‌ها</option>
						<option value="sms" <?php selected( $channel, 'sms' ); ?>>پیامک (SMS)</option>
						<option value="bale" <?php selected( $channel, 'bale' ); ?>>پیام‌رسان بله</option>
						<option value="email" <?php selected( $channel, 'email' ); ?>>ایمیل</option>
						<option value="passkey" <?php selected( $channel, 'passkey' ); ?>>بیومتریک (Passkey)</option>
					</select>
					<button type="submit" class="ashna-btn-secondary">اعمال فیلتر</button>
					<?php if ( ! empty( $search ) || ! empty( $status ) || ! empty( $channel ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=ashna-otp-logs' ) ); ?>" class="ashna-btn-secondary">حذف فیلتر</a>
					<?php endif; ?>
				</form>

				<form method="post" action="" onsubmit="return confirm('آیا از پاکسازی لاگ‌ها اطمینان دارید؟');" style="display:flex;gap:8px;align-items:center;">
					<?php wp_nonce_field( 'ashna_clear_logs_action', 'ashna_logs_nonce' ); ?>
					<select name="clear_type" aria-label="بازه پاکسازی گزارش‌ها">
						<option value="old">حذف لاگ‌های قدیمی</option>
						<option value="all">پاک کردن تمام لاگ‌ها</option>
					</select>
					<button type="submit" name="ashna_clear_logs" value="1" class="ashna-btn-danger">پاکسازی</button>
				</form>
			</div>
		</div>

		<!-- Table Card -->
		<div class="ashna-card ashna-table-scroll" role="region" tabindex="0" aria-label="جدول گزارش؛ در صفحه‌های کوچک با پیمایش افقی" style="padding:0;overflow:hidden;">
			<table class="ashna-modern-table">
				<thead>
					<tr>
						<th style="width:65px;">شناسه</th>
						<th>گیرنده (موبایل / ایمیل)</th>
						<th>کانال / درگاه</th>
						<th>کد OTP</th>
						<th>وضعیت</th>
						<th>تلاش‌ها</th>
						<th>پاسخ سرور / درگاه</th>
						<th>آدرس IP</th>
						<th>زمان ایجاد</th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $items ) ) : ?>
						<tr>
							<td colspan="9" style="text-align:center;padding:36px;color:#64748b;">
								هیچ لاگی مطابق با جستجوی شما یافت نشد.
							</td>
						</tr>
					<?php else : ?>
						<?php foreach ( $items as $row ) : ?>
							<tr>
								<td>#<?php echo esc_html( (string) $row->id ); ?></td>
								<td><strong dir="ltr"><?php echo esc_html( $row->recipient ); ?></strong></td>
								<td>
									<span class="ashna-pill is-muted"><?php echo esc_html( strtoupper( $row->channel ) . ' / ' . $row->gateway ); ?></span>
								</td>
								<td>
									<code class="ashna-otp-code-pill" dir="ltr"><?php echo esc_html( $row->otp_code ); ?></code>
								</td>
								<td>
									<?php if ( 'verified' === $row->status ) : ?>
										<span class="ashna-pill is-ok">تایید و وارد شده</span>
									<?php elseif ( 'failed' === $row->status ) : ?>
										<span class="ashna-pill is-err">خطا در ارسال</span>
									<?php elseif ( 'sent' === $row->status ) : ?>
										<span class="ashna-pill is-info">ارسال شده (فعال)</span>
									<?php elseif ( 'pending' === $row->status ) : ?>
										<span class="ashna-pill is-info">در حال ارسال</span>
									<?php else : ?>
										<span class="ashna-pill is-muted">منقضی شده</span>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( (string) $row->attempts ); ?></td>
								<td style="max-width:260px;font-size:12px;"><?php echo esc_html( $row->response_message ); ?></td>
								<td><code dir="ltr"><?php echo esc_html( $row->ip_address ); ?></code></td>
								<td dir="ltr" style="font-size:12px;"><?php echo esc_html( $row->created_at ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<?php if ( $total_pages > 1 ) : ?>
			<div class="tablenav bottom" style="margin-top:16px;">
				<div class="tablenav-pages">
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo paginate_links(
						array(
							'base'      => add_query_arg( 'paged', '%#%' ),
							'format'    => '',
							'prev_text' => '&laquo; قبلی',
							'next_text' => 'بعدی &raquo;',
							'total'     => $total_pages,
							'current'   => $paged,
						)
					);
					?>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<p class="ashna-credit ashna-page-credit">آشنا v<?php echo esc_html( ASHNA_OTP_VERSION ); ?> · محصولی از <a href="https://parsena.ir" target="_blank" rel="noopener">پارسنا<span class="screen-reader-text"> (در زبانه‌ی جدید باز می‌شود)</span></a></p>
</div>
