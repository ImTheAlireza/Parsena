<?php
/**
 * Admin Settings Partial: tab-security.php
 *
 * Layout: one full-width "shield" card (the rate limits that actually stop SMS bombing), then a
 * split row (captcha + firewall lists | real-IP diagnostics), then the two live monitors.
 *
 * Every field keeps its original name and id, and the JS hooks (attack banner, captcha note
 * toggles, unlock / trust-proxy / fetch-Arvan buttons) are unchanged.
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ashna_attack_state = Ashna_Rate_Limiter::attack_mode_state();
$ashna_block_stats  = Ashna_Rate_Limiter::block_stats();
$ashna_ip_diag      = Ashna_IP::diagnostics();
$ashna_proxy_hint   = Ashna_IP::untrusted_proxy_hint();
$ashna_cap_type     = isset( $settings['captcha_type'] ) ? $settings['captcha_type'] : 'none';
$ashna_needs_key    = in_array( $ashna_cap_type, array( 'arcaptcha', 'recaptcha_v3', 'turnstile' ), true );
$ashna_keys_ready   = ! $ashna_needs_key || ( '' !== trim( (string) $settings['captcha_site_key'] ) && '' !== trim( (string) $settings['captcha_secret_key'] ) );
$ashna_trust_proxy  = ! empty( $settings['trust_proxy_headers'] );
$ashna_temp_bans    = class_exists( 'Ashna_Security', false ) && method_exists( 'Ashna_Security', 'get_active_temp_blacklist' )
	? Ashna_Security::get_active_temp_blacklist()
	: array();
$ashna_lock_count   = count( $active_lockouts ) + count( $ashna_temp_bans );
$ashna_block_count  = (int) $ashna_block_stats['total'];

$ashna_backoff_on      = ! empty( $settings['exponential_backoff_enabled'] );
$ashna_backoff_max     = isset( $settings['exponential_backoff_max'] ) ? (int) $settings['exponential_backoff_max'] : 600;
$ashna_autoban_on      = ! empty( $settings['auto_blacklist_enabled'] );
$ashna_autoban_thresh  = isset( $settings['auto_blacklist_threshold'] ) ? (int) $settings['auto_blacklist_threshold'] : 3;
$ashna_autoban_win     = isset( $settings['auto_blacklist_window_hours'] ) ? (int) $settings['auto_blacklist_window_hours'] : 24;
$ashna_autoban_dur     = isset( $settings['auto_blacklist_duration_hours'] ) ? (int) $settings['auto_blacklist_duration_hours'] : 24;
$ashna_autoban_targets = isset( $settings['auto_blacklist_targets'] ) ? (string) $settings['auto_blacklist_targets'] : 'ip_only';

$ashna_geo_diag        = Ashna_IP::geo_diagnostics();
$ashna_geo_mode        = isset( $settings['geo_protection_mode'] ) ? (string) $settings['geo_protection_mode'] : 'off';
$ashna_geo_scope       = isset( $settings['geo_block_scope'] ) ? (string) $settings['geo_block_scope'] : 'otp_only';
$ashna_geo_allow_email = ! empty( $settings['geo_allow_email_otp'] );
$ashna_geo_block_msg   = isset( $settings['geo_block_message'] ) ? (string) $settings['geo_block_message'] : '';
$ashna_admin_ip        = isset( $ashna_geo_diag['ip'] ) ? (string) $ashna_geo_diag['ip'] : '';
$ashna_admin_wl        = Ashna_Security::is_whitelisted( '', $ashna_admin_ip );
$ashna_geo_foreign     = '' !== $ashna_geo_diag['country'] && empty( $ashna_geo_diag['is_iran'] ) && empty( $ashna_geo_diag['is_local'] );
$ashna_geo_lock_risk   = $ashna_geo_foreign && ! $ashna_admin_wl;

$ashna_geo_source_labels = array(
	'private'             => 'شبکه محلی / لوکال',
	'header:CF-IPCOUNTRY' => 'هدر Cloudflare (CF-IPCountry)',
	'header:AR-COUNTRY'   => 'هدر ابرآروان (AR-Country)',
	'header:X-COUNTRY-CODE' => 'هدر پراکسی مورد اعتماد',
	'offline_ir'          => 'دیتابیس آفلاین رنج‌های ایران',
	'unavailable'         => 'فایل دیتابیس Geo در دسترس نیست',
	'unknown'             => 'نامشخص',
);
$ashna_geo_source_label = isset( $ashna_geo_source_labels[ $ashna_geo_diag['source'] ] )
	? $ashna_geo_source_labels[ $ashna_geo_diag['source'] ]
	: (string) $ashna_geo_diag['source'];

if ( 'captcha' === $ashna_geo_mode ) {
	$ashna_geo_pill_cls = 'is-blue';
	$ashna_geo_pill_txt = 'جغرافیا: اجبار کپچا';
} elseif ( 'block' === $ashna_geo_mode ) {
	$ashna_geo_pill_cls = 'all_auth' === $ashna_geo_scope ? 'is-red' : 'is-amber';
	$ashna_geo_pill_txt = 'all_auth' === $ashna_geo_scope ? 'جغرافیا: مسدودی کامل' : 'جغرافیا: مسدودی پیامک';
} else {
	$ashna_geo_pill_cls = 'is-muted';
	$ashna_geo_pill_txt = 'جغرافیا: غیرفعال';
}

$ashna_cap_pill_labels = array(
	'none'         => 'کپچا: غیرفعال',
	'math'         => 'کپچا: ریاضی فعال',
	'text'         => 'کپچا: حروفی و عددی',
	'arcaptcha'    => 'کپچا: آرکپچا',
	'recaptcha_v3' => 'کپچا: reCAPTCHA v3',
	'turnstile'    => 'کپچا: کلودفلر',
);
$ashna_sec_svg_check     = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
$ashna_text_cap_preview  = Ashna_Security::generate_text_captcha();
if ( 'none' === $ashna_cap_type ) {
	$ashna_cap_pill_cls = $ashna_attack_state ? 'is-amber' : 'is-muted';
	$ashna_cap_pill_txt = $ashna_attack_state ? 'کپچای اضطراری ریاضی' : $ashna_cap_pill_labels['none'];
} elseif ( ! $ashna_keys_ready ) {
	$ashna_cap_pill_cls = 'is-amber';
	$ashna_cap_pill_txt = 'کپچا: نیاز به تکمیل کلید';
} else {
	$ashna_cap_pill_cls = 'is-green';
	$ashna_cap_pill_txt = isset( $ashna_cap_pill_labels[ $ashna_cap_type ] ) ? $ashna_cap_pill_labels[ $ashna_cap_type ] : 'کپچا فعال';
}

if ( ! $ashna_trust_proxy ) {
	$ashna_proxy_pill_cls = 'is-muted';
	$ashna_proxy_pill_txt = 'هدر پراکسی: خاموش';
} elseif ( $ashna_proxy_hint ) {
	$ashna_proxy_pill_cls = 'is-amber';
	$ashna_proxy_pill_txt = 'CDN نیازمند اعتماد';
} elseif ( ! empty( $ashna_ip_diag['trusted'] ) ) {
	$ashna_proxy_pill_cls = 'is-green';
	$ashna_proxy_pill_txt = 'پراکسی مورد اعتماد';
} else {
	$ashna_proxy_pill_cls = 'is-blue';
	$ashna_proxy_pill_txt = 'اتصال مستقیم';
}

$ashna_live_pill_cls = $ashna_lock_count > 0 ? 'is-red' : ( $ashna_block_count > 0 ? 'is-amber' : 'is-green' );
$ashna_live_pill_txt = sprintf(
	'%s قفل • %s مسدودی امروز',
	number_format_i18n( $ashna_lock_count ),
	number_format_i18n( $ashna_block_count )
);

$ashna_reason_fa = array(
	'ashna_cooldown'                 => 'فاصله‌ی ارسال مجدد',
	'ashna_rate_limit_recipient'     => 'سقف ساعتی شماره',
	'ashna_rate_limit_recipient_day' => 'سقف روزانه‌ی شماره',
	'ashna_rate_limit_ip_minute'     => 'سقف دقیقه‌ای آی‌پی',
	'ashna_rate_limit_ip'            => 'سقف ساعتی آی‌پی',
	'ashna_rate_limit_subnet'        => 'سقف شبکه',
	'ashna_daily_cap'                => 'سقف روزانه‌ی سایت',
	'ashna_honeypot'                 => 'فیلد تله (ربات)',
	'ashna_captcha_empty'            => 'کپچای خالی',
	'ashna_captcha_wrong'            => 'کپچای اشتباه',
	'ashna_captcha_used'             => 'کپچای تکراری',
	'ashna_captcha_expired'          => 'کپچای منقضی',
	'ashna_captcha_missing'             => 'کپچای خالی',
	'ashna_captcha_failed'              => 'کپچای ناموفق',
	'ashna_arcaptcha_failed'            => 'کپچای ناموفق',
	'ashna_captcha_service_unavailable' => 'اختلال سرویس کپچا',
	'ashna_captcha_not_configured'      => 'پیکربندی ناقص کپچا',
	'ashna_locked_out'               => 'قفل موقت',
	'ashna_blocked_ip'                  => 'آی‌پی مسدود',
	'ashna_blocked_recipient'           => 'شماره‌ی مسدود',
	'ashna_temp_blacklist'              => 'جریمه خودکار (فایروال موقت)',
	'ashna_geo_blocked'                 => 'آی‌پی غیرایرانی',
);

$ashna_limits = array(
	array(
		'id'    => 'max_requests_per_hour',
		'title' => 'هر شماره',
		'unit'  => 'در ساعت',
		'hint'  => 'فاصله‌ی ارسال مجدد هم یعنی حداکثر ۱ کد در دقیقه.',
	),
	array(
		'id'    => 'max_requests_per_day',
		'title' => 'هر شماره',
		'unit'  => 'در ۲۴ ساعت',
		'hint'  => 'جلوی مزاحمت طولانی برای یک شماره را می‌گیرد.',
	),
	array(
		'id'    => 'max_ip_requests_per_minute',
		'title' => 'هر آی‌پی',
		'unit'  => 'در دقیقه',
		'hint'  => 'ارسال رگباری به شماره‌های مختلف از یک دستگاه.',
	),
	array(
		'id'    => 'max_ip_requests_per_hour',
		'title' => 'هر آی‌پی',
		'unit'  => 'در ساعت',
		'hint'  => 'تست شماره‌های متعدد از یک دستگاه (حداقل ۲ یا ۰).',
	),
);

$ashna_advanced = array(
	array(
		'id'    => 'max_subnet_requests_per_minute',
		'title' => 'سقف هر شبکه‌ی آی‌پی',
		'unit'  => 'در دقیقه',
		'hint'  => 'آی‌پی‌های یک رنج (‎/24 و در IPv6 ‎/64) با هم شمرده می‌شوند؛ ۰ = نامحدود.',
	),
	array(
		'id'    => 'daily_send_cap',
		'title' => 'سقف ارسال کل سایت',
		'unit'  => 'در روز',
		'hint'  => 'محافظ شارژ پنل؛ با رسیدن به سقف، ارسال متوقف و به مدیر ایمیل می‌شود (۰ = نامحدود).',
		'tip'   => true,
	),
	array(
		'id'    => 'attack_mode_threshold',
		'title' => 'آستانه‌ی «حالت حمله»',
		'unit'  => 'درخواست/دقیقه',
		'hint'  => 'با عبور از این عدد، کپچا برای همه اجباری و به مدیر ایمیل می‌شود (۰ = غیرفعال).',
	),
	array(
		'id'    => 'attack_mode_minutes',
		'title' => 'مدت «حالت حمله»',
		'unit'  => 'دقیقه',
		'hint'  => 'حداقل ۵ دقیقه؛ بعد از این مدت، فرم خودکار به حالت عادی برمی‌گردد.',
	),
	array(
		'id'    => 'max_verify_attempts',
		'title' => 'تعداد مجاز خطا در کد/رمز',
		'unit'  => 'بار',
		'hint'  => 'حداقل ۲ بار؛ بعد از این تعداد اشتباه، شماره یا آی‌پی موقتاً قفل می‌شود.',
	),
	array(
		'id'    => 'lockout_duration',
		'title' => 'مدت قفل موقت',
		'unit'  => 'ثانیه',
		'hint'  => 'حداقل ۶۰ ثانیه؛ پیش‌فرض ۹۰۰ ثانیه (۱۵ دقیقه).',
	),
);

$ashna_zero_note = '۰ = نامحدود.';

// Global one-click security presets across rate limits, backoff, auto-blacklist, captcha, geo & common spam patterns.
// Sensitive keys (captcha keys, custom whitelist, daily cap) are never overwritten; blacklist rules are merged additively.
$ashna_presets = array(
	'soft'     => array(
		'title'  => 'فروشگاهی نرم',
		'meta'   => '۸/ساعت · بدون کپچا',
		'desc'   => 'کمترین مزاحمت برای مشتری (مناسب فروشگاه‌های پربازدید): سقف ۸ کد/ساعت، بدون کپچا، دسترسی آزاد کشورها و مسدودکردن شماره‌های تستی ساده.',
		'tone'   => 'is-green',
		'values' => array(
			'max_requests_per_hour'          => 8,
			'max_requests_per_day'           => 20,
			'max_ip_requests_per_minute'     => 10,
			'max_ip_requests_per_hour'       => 30,
			'max_subnet_requests_per_minute' => 40,
			'attack_mode_threshold'          => 40,
			'attack_mode_minutes'            => 15,
			'max_verify_attempts'            => 5,
			'lockout_duration'               => 600,
			'exponential_backoff_enabled'    => 1,
			'exponential_backoff_max'        => 300,
			'auto_blacklist_enabled'         => 1,
			'auto_blacklist_threshold'       => 4,
			'auto_blacklist_window_hours'    => 24,
			'auto_blacklist_duration_hours'  => 12,
			'captcha_type'                   => 'none',
			'geo_protection_mode'            => 'off',
		),
		'append' => array(
			'blocked_phones' => array( '09120000000', '09000000000', '09999999999' ),
		),
	),
	'balanced' => array(
		'title'  => 'متعادل',
		'badge'  => 'پیشنهادی',
		'meta'   => '۵/ساعت · ریاضی + جغرافیا',
		'desc'   => 'تعادل امنیت و راحتی: سقف ۵ کد/ساعت، کپچای ریاضی داخلی بدون نیاز به کلید، اجبار کپچا برای IP غیرایرانی/Tor و مسدودکردن پیش‌شماره‌ها و ایمیل‌های اسپم رایج.',
		'tone'   => 'is-blue',
		'values' => array(
			'max_requests_per_hour'          => 5,
			'max_requests_per_day'           => 10,
			'max_ip_requests_per_minute'     => 5,
			'max_ip_requests_per_hour'       => 15,
			'max_subnet_requests_per_minute' => 20,
			'attack_mode_threshold'          => 20,
			'attack_mode_minutes'            => 30,
			'max_verify_attempts'            => 5,
			'lockout_duration'               => 900,
			'exponential_backoff_enabled'    => 1,
			'exponential_backoff_max'        => 600,
			'auto_blacklist_enabled'         => 1,
			'auto_blacklist_threshold'       => 3,
			'auto_blacklist_window_hours'    => 24,
			'auto_blacklist_duration_hours'  => 24,
			'captcha_type'                   => 'math',
			'geo_protection_mode'            => 'captcha',
		),
		'append' => array(
			'blocked_phones' => array(
				'0900*',
				'09120000000',
				'09111111111',
				'09999999999',
				'09123456789',
				'*@mailinator.com',
				'*@tempmail.*',
				'*@yopmail.com',
			),
		),
	),
	'strict'   => array(
		'title'  => 'سخت‌گیرانه',
		'badge'  => 'ضد حمله',
		'meta'   => '۳/ساعت · حروفی + ضدخارج',
		'desc'   => 'حداکثر حفاظت در زمان حمله: کپچای حروفی و عددی، مسدودکردن ارسال OTP برای IP غیرایرانی (با حفظ ایمیل و رمز)، جریمهٔ سریع و افزودن شماره‌های اسپم و رنج‌های Tor به لیست سیاه.',
		'tone'   => 'is-red',
		'values' => array(
			'max_requests_per_hour'          => 3,
			'max_requests_per_day'           => 6,
			'max_ip_requests_per_minute'     => 3,
			'max_ip_requests_per_hour'       => 8,
			'max_subnet_requests_per_minute' => 10,
			'attack_mode_threshold'          => 10,
			'attack_mode_minutes'            => 60,
			'max_verify_attempts'            => 3,
			'lockout_duration'               => 1800,
			'exponential_backoff_enabled'    => 1,
			'exponential_backoff_max'        => 1800,
			'auto_blacklist_enabled'         => 1,
			'auto_blacklist_threshold'       => 2,
			'auto_blacklist_window_hours'    => 24,
			'auto_blacklist_duration_hours'  => 48,
			'captcha_type'                   => 'text',
			'geo_protection_mode'            => 'block',
			'geo_block_scope'                => 'otp_only',
			'geo_allow_email_otp'            => 1,
		),
		'append' => array(
			'blocked_phones' => array(
				'0900*',
				'09120000000',
				'09111111111',
				'09350000000',
				'09999999999',
				'09123456789',
				'09010000000',
				'*@mailinator.com',
				'*@tempmail.*',
				'*@10minutemail.*',
				'*@guerrillamail.*',
				'*@yopmail.com',
				'*@trashmail.*',
			),
			'blocked_ips'    => array(
				'185.220.100.0/22',
				'199.249.230.0/24',
				'23.129.64.0/24',
			),
		),
	),
);
?>
				<section
					class="ashna-panel"
					id="ashna-tab-security_firewall"
					data-attack-active="<?php echo $ashna_attack_state ? '1' : '0'; ?>"
					data-proxy-trusted="<?php echo ! empty( $ashna_ip_diag['trusted'] ) ? '1' : '0'; ?>"
					data-proxy-untrusted="<?php echo $ashna_proxy_hint ? '1' : '0'; ?>"
					data-lockouts-count="<?php echo esc_attr( (string) $ashna_lock_count ); ?>"
					data-blocked-count="<?php echo esc_attr( (string) $ashna_block_count ); ?>"
					data-geo-admin-foreign="<?php echo $ashna_geo_foreign ? '1' : '0'; ?>"
					data-geo-admin-whitelisted="<?php echo $ashna_admin_wl ? '1' : '0'; ?>"
				>
					<!-- 1. Compact Header & Live Security Summary -->
					<header class="ashna-sec-header" data-page-hero="security_firewall">
						<div class="ashna-sec-header-copy">
							<div class="ashna-title-with-help">
								<h2>امنیت و ضد اسپم</h2>
								<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: امنیت و ضد اسپم">
									<svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg>
									<span class="ashna-help-bubble" role="tooltip">سقف‌های ارسال قبل از تماس با درگاه پیامک سهمیه‌بندی می‌شوند تا حمله و پیامک‌بمبینگ شارژ پنل را مصرف نکند؛ کنترل کپچا، فایروال و تشخیص آی‌پی واقعی هم اینجاست.</span>
								</button>
							</div>
							<p class="ashna-sec-subtitle">محافظت از شارژ پنل در برابر پیامک‌بمبینگ، کپچا، لیست سیاه و سفید، آی‌پی واقعی و پایش قفل‌ها.</p>
						</div>
						<div class="ashna-sec-summary-pills" aria-label="خلاصه وضعیت امنیتی">
							<span class="ashna-sec-pill <?php echo $ashna_attack_state ? 'is-red' : 'is-green'; ?>" id="ashna-sec-pill-mode"><?php echo $ashna_attack_state ? 'حالت حمله فعال' : 'محافظت خودکار فعال'; ?></span>
							<span class="ashna-sec-pill <?php echo esc_attr( $ashna_cap_pill_cls ); ?>" id="ashna-sec-pill-captcha"><?php echo esc_html( $ashna_cap_pill_txt ); ?></span>
							<span class="ashna-sec-pill <?php echo esc_attr( $ashna_proxy_pill_cls ); ?>" id="ashna-sec-pill-proxy"><?php echo esc_html( $ashna_proxy_pill_txt ); ?></span>
							<span class="ashna-sec-pill <?php echo esc_attr( $ashna_geo_pill_cls ); ?>" id="ashna-sec-pill-geo"><?php echo esc_html( $ashna_geo_pill_txt ); ?></span>
							<span class="ashna-sec-pill <?php echo esc_attr( $ashna_live_pill_cls ); ?>" id="ashna-sec-pill-live"><?php echo esc_html( $ashna_live_pill_txt ); ?></span>
						</div>
					</header>

					<!-- Compact global security presets strip (covers rate limits, captcha, geo, escalation & spam lists) -->
					<div class="ashna-sec-presets-bar" id="ashna-sec-presets">
						<div class="ashna-sec-presets-start">
							<span class="ashna-sec-presets-label">پروفایل امنیتی:</span>
							<div class="ashna-sec-presets-group" role="group" aria-label="پروفایل‌های آماده‌ی امنیتی">
								<?php foreach ( $ashna_presets as $ashna_preset_key => $ashna_preset ) : ?>
									<button
										type="button"
										class="ashna-sec-preset <?php echo esc_attr( $ashna_preset['tone'] ); ?>"
										data-preset-key="<?php echo esc_attr( $ashna_preset_key ); ?>"
										data-preset="<?php echo esc_attr( (string) wp_json_encode( $ashna_preset['values'] ) ); ?>"
										data-preset-append="<?php echo esc_attr( (string) wp_json_encode( $ashna_preset['append'] ) ); ?>"
										title="<?php echo esc_attr( $ashna_preset['desc'] ); ?>"
										aria-pressed="false"
									>
										<span class="ashna-sec-preset-dot" aria-hidden="true"></span>
										<span class="ashna-sec-preset-title"><?php echo esc_html( $ashna_preset['title'] ); ?></span>
										<?php if ( ! empty( $ashna_preset['badge'] ) ) : ?>
											<em class="ashna-sec-preset-badge"><?php echo esc_html( $ashna_preset['badge'] ); ?></em>
										<?php endif; ?>
										<span class="ashna-sec-preset-meta" dir="rtl"><?php echo esc_html( $ashna_preset['meta'] ); ?></span>
									</button>
								<?php endforeach; ?>
							</div>
						</div>
						<div class="ashna-sec-presets-end">
							<span class="ashna-sec-presets-note" id="ashna-sec-preset-note" hidden>اعمال شد — ذخیره تغییرات را بزنید</span>
							<span class="ashna-sec-presets-state" id="ashna-sec-preset-state" aria-live="polite">سفارشی</span>
						</div>
					</div>

					<?php if ( $ashna_attack_state || $ashna_proxy_hint || ( 'block' === $ashna_geo_mode && 'all_auth' === $ashna_geo_scope && $ashna_geo_lock_risk ) ) : ?>
						<!-- 2. Operational Alert Strip -->
						<div class="ashna-sec-alerts" role="region" aria-label="هشدارهای امنیتی فعال">
							<?php if ( $ashna_attack_state ) : ?>
								<div class="ashna-sec-notice is-danger" id="ashna-attack-mode-note" role="alert">
									<div class="ashna-sec-notice-copy">
										<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
										<span>
											<strong>حالت حمله فعال است:</strong>
											<?php
											echo esc_html(
												sprintf(
													'%s درخواست در یک دقیقه رسید؛ تا ساعت %s پاسخ‌دادن به کپچا برای همه اجباری است.',
													number_format_i18n( (int) $ashna_attack_state['peak'] ),
													wp_date( 'H:i', (int) $ashna_attack_state['until'] )
												)
											);
											?>
										</span>
									</div>
									<button type="button" class="ashna-btn-secondary ashna-end-attack-btn">پایان حالت حمله</button>
								</div>
							<?php endif; ?>

							<?php if ( $ashna_proxy_hint ) : ?>
								<div class="ashna-sec-notice is-warning" id="ashna-proxy-hint">
									<div class="ashna-sec-notice-copy">
										<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
										<span>
											<strong>CDN یا پراکسی خارج از فهرست:</strong>
											درخواست‌ها با هدر <code dir="ltr"><?php echo esc_html( implode( ', ', (array) $ashna_proxy_hint['headers'] ) ); ?></code> از <code dir="ltr"><?php echo esc_html( $ashna_proxy_hint['remote'] ); ?></code> رسیده‌اند؛ تا زمان اعتماد، همه‌ی کاربران یک آی‌پی حساب می‌شوند.
											<?php if ( ! empty( $ashna_proxy_hint['arvan'] ) ) : ?>
												(هدر <code dir="ltr">AR-Real-IP</code> مربوط به ابرآروان است.)
											<?php endif; ?>
										</span>
									</div>
									<button type="button" class="ashna-btn-secondary ashna-trust-proxy-btn" data-ip="<?php echo esc_attr( $ashna_proxy_hint['remote'] ); ?>">اعتماد به این آی‌پی</button>
								</div>
							<?php endif; ?>

							<?php if ( 'block' === $ashna_geo_mode && 'all_auth' === $ashna_geo_scope && $ashna_geo_lock_risk ) : ?>
								<div class="ashna-sec-notice is-danger" id="ashna-geo-lockout-note" role="alert">
									<div class="ashna-sec-notice-copy">
										<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
										<span>
											<strong>هشدار قفل‌شدن مدیر (VPN / IP غیرایرانی):</strong>
											آی‌پی فعلی شما (<code dir="ltr"><?php echo esc_html( $ashna_admin_ip ); ?></code> — کشور: <code dir="ltr"><?php echo esc_html( $ashna_geo_diag['country'] ); ?></code>) غیرایرانی تشخیص داده شده و در لیست سفید نیست؛ با فعال‌بودن «مسدودی کامل ورود»، دسترسی ورود خودتان نیز مسدود می‌شود.
										</span>
									</div>
									<button type="button" class="ashna-btn-secondary ashna-whitelist-ip-btn" data-ip="<?php echo esc_attr( $ashna_admin_ip ); ?>">افزودن IP فعلی به لیست سفید</button>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<!-- 3. Shield Card — adaptive light/dark card for SMS-bombing & credit limits -->
					<div class="ashna-card ashna-sec-shield-card<?php echo $ashna_attack_state ? ' is-attack-active' : ''; ?>" id="ashna-rate-limit-card">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-blue">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="8 12 11 15 16 9"/></svg>
								</span>
								<div>
									<h2>محافظت از شارژ پنل و ضد پیامک‌بمبر</h2>
									<p>رزرو اتمیک سهمیه پیش از ارسال به درگاه پیامک تا درخواست‌های موازی باعث مصرف اضافه نشوند.</p>
								</div>
							</div>
							<span class="ashna-pill <?php echo $ashna_attack_state ? 'is-err' : 'is-ok'; ?>" id="ashna-sec-rate-pill">
								<?php echo $ashna_attack_state ? 'حالت حمله فعال' : 'محافظت خودکار'; ?>
							</span>
						</div>

						<!-- Four headline rate-limit KPI tiles -->
						<div class="ashna-sec-limit-row">
							<?php foreach ( $ashna_limits as $ashna_limit ) : ?>
								<label class="ashna-sec-limit" for="<?php echo esc_attr( $ashna_limit['id'] ); ?>">
									<span class="ashna-sec-limit-head">
										<span>
											<?php echo esc_html( $ashna_limit['title'] ); ?>
											<?php if ( ! empty( $ashna_limit['tip'] ) ) : ?>
												<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: <?php echo esc_attr( $ashna_limit['title'] ); ?>">
													<svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg>
													<span class="ashna-help-bubble" role="tooltip"><?php echo esc_html( $ashna_limit['hint'] . ' ' . $ashna_zero_note ); ?></span>
												</button>
											<?php endif; ?>
										</span>
										<em><?php echo esc_html( $ashna_limit['unit'] ); ?></em>
									</span>
									<input
										type="text"
										inputmode="numeric"
										class="ashna-sec-limit-input"
										name="ashna[<?php echo esc_attr( $ashna_limit['id'] ); ?>]"
										id="<?php echo esc_attr( $ashna_limit['id'] ); ?>"
										value="<?php echo esc_attr( (string) $settings[ $ashna_limit['id'] ] ); ?>"
										dir="ltr"
										autocorrect="off"
										autocapitalize="none"
										spellcheck="false"
									/>
									<small><?php echo esc_html( $ashna_limit['hint'] . ' ' . $ashna_zero_note ); ?></small>
								</label>
							<?php endforeach; ?>
						</div>

						<details class="ashna-sec-more">
							<summary>
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
								تنظیمات پیشرفته‌ی محافظت، تأخیر پله‌ای و جریمه خودکار
							</summary>
							<div class="ashna-sec-advanced-grid">
								<?php foreach ( $ashna_advanced as $ashna_field ) : ?>
									<div class="ashna-field">
										<label for="<?php echo esc_attr( $ashna_field['id'] ); ?>">
											<?php echo esc_html( $ashna_field['title'] ); ?>
											<span class="ashna-sec-unit">(<?php echo esc_html( $ashna_field['unit'] ); ?>)</span>
											<?php if ( ! empty( $ashna_field['tip'] ) ) : ?>
												<span class="ashna-help-tip" data-help-tip="true" role="button" tabindex="0" aria-expanded="false" aria-label="راهنما: <?php echo esc_attr( $ashna_field['title'] . ' (' . $ashna_field['unit'] . ')' ); ?>">
													<svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg>
													<span class="ashna-help-bubble" role="tooltip"><?php echo esc_html( $ashna_field['hint'] ); ?></span>
												</span>
											<?php endif; ?>
										</label>
										<input
											type="text"
											inputmode="numeric"
											name="ashna[<?php echo esc_attr( $ashna_field['id'] ); ?>]"
											id="<?php echo esc_attr( $ashna_field['id'] ); ?>"
											value="<?php echo esc_attr( (string) $settings[ $ashna_field['id'] ] ); ?>"
											dir="ltr"
											autocorrect="off"
											autocapitalize="none"
											spellcheck="false"
										/>
										<small><?php echo esc_html( $ashna_field['hint'] ); ?></small>
									</div>
								<?php endforeach; ?>
							</div>

							<div class="ashna-sec-escalate-row">
								<div class="ashna-sec-escalate-panel" id="ashna-backoff-panel">
									<div class="ashna-switch-row">
										<div class="ashna-switch-text">
											<strong>تأخیر پله‌ای ارسال مجدد (<span dir="ltr">60 → 120 → 240s</span>)</strong>
											<p>ارسال اول و دوم بدون تغییر؛ درخواست‌های پیاپی در یک ساعت دو برابر صبر می‌کنند.</p>
										</div>
										<label class="ashna-switch">
											<input type="checkbox" name="ashna[exponential_backoff_enabled]" value="1" <?php checked( $ashna_backoff_on, true ); ?> />
											<span class="ashna-slider"></span>
										</label>
									</div>
									<div id="ashna-backoff-opts" class="ashna-sec-escalate-fields" style="<?php echo $ashna_backoff_on ? '' : 'display:none;'; ?>">
										<div class="ashna-field">
											<label for="exponential_backoff_max">سقف حداکثر انتظار پله‌ای <span class="ashna-sec-unit">(ثانیه)</span></label>
											<input type="text" inputmode="numeric" name="ashna[exponential_backoff_max]" id="exponential_backoff_max" value="<?php echo esc_attr( (string) $ashna_backoff_max ); ?>" dir="ltr" autocorrect="off" autocapitalize="none" spellcheck="false" />
											<small>پیش‌فرض ۶۰۰ ثانیه (۱۰ دقیقه)؛ حداکثر ۱۸۰۰ ثانیه.</small>
										</div>
									</div>
								</div>

								<div class="ashna-sec-escalate-panel" id="ashna-autoban-panel">
									<div class="ashna-switch-row">
										<div class="ashna-switch-text">
											<strong>ارتقای خودکار مجازات (Auto-Blacklist با انقضا)</strong>
											<p>قفل‌های موقت تکرارشونده را خودکار به فایروال موقت زمان‌دار تبدیل می‌کند.</p>
										</div>
										<label class="ashna-switch">
											<input type="checkbox" name="ashna[auto_blacklist_enabled]" value="1" <?php checked( $ashna_autoban_on, true ); ?> />
											<span class="ashna-slider"></span>
										</label>
									</div>
									<div id="ashna-autoban-opts" class="ashna-sec-escalate-fields ashna-sec-autoban-grid" style="<?php echo $ashna_autoban_on ? '' : 'display:none;'; ?>">
										<div class="ashna-field">
											<label for="auto_blacklist_threshold">آستانه قفل <span class="ashna-sec-unit">(بار)</span></label>
											<input type="text" inputmode="numeric" name="ashna[auto_blacklist_threshold]" id="auto_blacklist_threshold" value="<?php echo esc_attr( (string) $ashna_autoban_thresh ); ?>" dir="ltr" />
										</div>
										<div class="ashna-field">
											<label for="auto_blacklist_window_hours">در بازه <span class="ashna-sec-unit">(ساعت)</span></label>
											<input type="text" inputmode="numeric" name="ashna[auto_blacklist_window_hours]" id="auto_blacklist_window_hours" value="<?php echo esc_attr( (string) $ashna_autoban_win ); ?>" dir="ltr" />
										</div>
										<div class="ashna-field">
											<label for="auto_blacklist_duration_hours">مدت جریمه <span class="ashna-sec-unit">(ساعت)</span></label>
											<input type="text" inputmode="numeric" name="ashna[auto_blacklist_duration_hours]" id="auto_blacklist_duration_hours" value="<?php echo esc_attr( (string) $ashna_autoban_dur ); ?>" dir="ltr" />
										</div>
										<div class="ashna-field">
											<label for="auto_blacklist_targets">دامنه جریمه</label>
											<select name="ashna[auto_blacklist_targets]" id="auto_blacklist_targets">
												<option value="ip_only" <?php selected( $ashna_autoban_targets, 'ip_only' ); ?>>فقط IP مهاجم (ایمن)</option>
												<option value="both" <?php selected( $ashna_autoban_targets, 'both' ); ?>>IP و شماره / شناسه</option>
											</select>
										</div>
									</div>
								</div>
							</div>
						</details>
					</div>

					<!-- ============================================================
					     4. ROW 2 (1:1 Bento) — Captcha | Real visitor IP & CDN
					     ============================================================ -->
					<div class="ashna-sec-split ashna-sec-mid-row">

						<!-- 4a. Captcha -->
						<div class="ashna-card ashna-sec-captcha-card" id="ashna-captcha-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-purple">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4"/><line x1="8" y1="16" x2="8.01" y2="16"/><line x1="16" y1="16" x2="16.01" y2="16"/></svg>
									</span>
									<div>
										<h2>سپر ضد ربات (کپچا)</h2>
										<p>جلوگیری از حملات ربات‌های پیامک‌بمبر روی فرم ورود</p>
									</div>
								</div>
							</div>

							<div class="ashna-field">
								<label for="captcha_type">نوع کپچای فرم ورود</label>
								<select name="ashna[captcha_type]" id="captcha_type">
									<option value="none" <?php selected( $ashna_cap_type, 'none' ); ?>>غیرفعال (بدون کپچا — تجربه راحت‌تر کاربر)</option>
									<option value="math" <?php selected( $ashna_cap_type, 'math' ); ?>>کپچای ریاضی داخلی (آماده و بدون نیاز به کلید)</option>
									<option value="text" <?php selected( $ashna_cap_type, 'text' ); ?>>کپچای حروفی و عددی داخلی (تصویر آفلاین — بدون نیاز به کلید)</option>
									<option value="arcaptcha" <?php selected( $ashna_cap_type, 'arcaptcha' ); ?>>آرکپچا — Arcaptcha.ir (بومی و ضد تحریم)</option>
									<option value="recaptcha_v3" <?php selected( $ashna_cap_type, 'recaptcha_v3' ); ?>>گوگل کپچا — Google reCAPTCHA v3 (نامرئی)</option>
									<option value="turnstile" <?php selected( $ashna_cap_type, 'turnstile' ); ?>>کلودفلر — Cloudflare Turnstile</option>
								</select>
							</div>

							<div id="ashna-captcha-keys-wrap" style="<?php echo $ashna_needs_key ? '' : 'display:none;'; ?>">
								<div class="ashna-sec-keys-grid">
									<div class="ashna-field">
										<label for="captcha_site_key">کلید عمومی سایت (Site Key)</label>
										<input type="text" name="ashna[captcha_site_key]" id="captcha_site_key" value="<?php echo esc_attr( $settings['captcha_site_key'] ); ?>" dir="ltr" placeholder="Site Key" autocorrect="off" autocapitalize="none" spellcheck="false" />
									</div>
									<div class="ashna-field">
										<label for="captcha_secret_key">کلید خصوصی (Secret Key)</label>
										<div class="ashna-sec-secret-wrap" dir="ltr">
											<input type="password" name="ashna[captcha_secret_key]" id="captcha_secret_key" value="<?php echo esc_attr( $settings['captcha_secret_key'] ); ?>" dir="ltr" placeholder="Secret Key" autocomplete="new-password" autocorrect="off" autocapitalize="none" spellcheck="false" />
											<button type="button" class="ashna-sec-eye-btn" aria-label="نمایش یا مخفی‌کردن کلید خصوصی" aria-pressed="false">
												<svg class="is-eye-show" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
												<svg class="is-eye-hide" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
											</button>
										</div>
									</div>
								</div>
							</div>

							<div id="ashna-captcha-missing-key-note" class="ashna-info-note is-warning" style="<?php echo ( $ashna_needs_key && ! $ashna_keys_ready ) ? '' : 'display:none;'; ?>">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
								<span>هر دو کلید <strong>Site Key</strong> و <strong>Secret Key</strong> لازم است؛ تا زمان تکمیل کلیدها، کپچای انتخابی عملاً غیرفعال می‌ماند تا کاربران قفل نشوند.</span>
							</div>

							<div id="ashna-captcha-math-note" class="ashna-info-note" style="<?php echo 'math' === $ashna_cap_type ? '' : 'display:none;'; ?>">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2" style="flex-shrink:0;" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
								<span><strong>کپچای ریاضی داخلی</strong> بلافاصله فعال است و به هیچ کلید یا سرویس خارجی نیاز ندارد.</span>
							</div>

							<div id="ashna-captcha-text-note" class="ashna-info-note ashna-sec-cap-text-note" style="<?php echo 'text' === $ashna_cap_type ? '' : 'display:none;'; ?>">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2" style="flex-shrink:0;" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
								<div class="ashna-sec-cap-text-preview-wrap">
									<span><strong>کپچای حروفی و عددی داخلی</strong> تصویر برداری تصادفی آفلاین بدون نیاز به کلید خارجی تولید می‌کند:</span>
									<?php if ( ! empty( $ashna_text_cap_preview['image'] ) ) : ?>
										<img src="<?php echo esc_attr( $ashna_text_cap_preview['image'] ); ?>" alt="نمونه کپچای حروفی" class="ashna-sec-cap-preview-img" />
									<?php endif; ?>
								</div>
							</div>

							<div id="ashna-captcha-none-note" class="ashna-info-note" style="<?php echo 'none' === $ashna_cap_type ? '' : 'display:none;'; ?>">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2" style="flex-shrink:0;" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
								<span>در حال حاضر محدودساز هوشمند نرخ ارسال بدون مزاحمت کپچا از فرم محافظت می‌کند و در زمان «حالت حمله» کپچای ریاضی خودکار روشن می‌شود.</span>
							</div>
						</div>

						<!-- 4b. Real visitor IP -->
						<div class="ashna-card ashna-sec-ip" id="ashna-real-ip-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-cyan">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
									</span>
									<div>
										<h2>تشخیص آی‌پی واقعی (CDN و پراکسی)</h2>
										<p>هدر جعلی آی‌پی، محدودیت‌ها را دور نمی‌زند</p>
									</div>
								</div>
								<span class="ashna-pill <?php echo ! empty( $ashna_ip_diag['trusted'] ) ? 'is-ok' : 'is-muted'; ?>" id="ashna-sec-proxy-pill">
									<?php echo ! empty( $ashna_ip_diag['trusted'] ) ? 'پراکسی مورد اعتماد' : 'اتصال مستقیم'; ?>
								</span>
							</div>

							<div class="ashna-switch-row">
								<div class="ashna-switch-text">
									<strong>خواندن آی‌پی بازدیدکننده از هدر CDN/پراکسی</strong>
									<p>فقط از شبکه‌های مورد اعتماد (کلودفلر، پراکسی داخلی یا فهرست زیر) پذیرفته می‌شود.</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[trust_proxy_headers]" value="1" <?php checked( ! empty( $settings['trust_proxy_headers'] ), true ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>

							<div class="ashna-field">
								<div class="ashna-sec-field-head">
									<label for="trusted_proxies">پراکسی‌ها و CDNهای مورد اعتماد (IP یا CIDR)</label>
									<button type="button" class="ashna-btn-secondary ashna-fetch-arvan-btn">دریافت خودکار رنج ابرآروان</button>
								</div>
								<textarea name="ashna[trusted_proxies]" id="trusted_proxies" rows="2" dir="ltr" placeholder="185.143.232.0/22" autocorrect="off" autocapitalize="none" spellcheck="false"><?php echo esc_textarea( $settings['trusted_proxies'] ); ?></textarea>
								<small>اگر پشت ابرآروان هستید، رنج‌های <code dir="ltr">arvancloud.ir/fa/ips.txt</code> را با دکمه‌ی بالا اضافه کنید.</small>
							</div>

							<div class="ashna-table-scroll ashna-sec-ip-table-wrap" role="region" tabindex="0" aria-label="وضعیت تشخیص آی‌پی واقعی در این درخواست">
								<table class="ashna-modern-table ashna-sec-ip-table">
									<tbody>
										<tr>
											<td>آی‌پی اتصال (<code dir="ltr">REMOTE_ADDR</code>)</td>
											<td><code dir="ltr" id="ashna-ip-diag-remote"><?php echo '' !== $ashna_ip_diag['remote'] ? esc_html( $ashna_ip_diag['remote'] ) : '—'; ?></code></td>
										</tr>
										<tr>
											<td>هدرهای پراکسی همین درخواست</td>
											<td dir="ltr" class="ashna-sec-ip-headers-cell"><?php echo empty( $ashna_ip_diag['headers'] ) ? '—' : esc_html( implode( ' | ', array_map( static function ( $k, $v ) { return $k . ': ' . $v; }, array_keys( $ashna_ip_diag['headers'] ), $ashna_ip_diag['headers'] ) ) ); ?></td>
										</tr>
										<tr>
											<td>آی‌پی شما از نگاه آشنا</td>
											<td><code dir="ltr" id="ashna-ip-diag-resolved"><?php echo esc_html( $ashna_ip_diag['resolved'] ); ?></code></td>
										</tr>
									</tbody>
								</table>
							</div>

							<div class="ashna-info-note">
								<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2" style="flex-shrink:0;" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
								<span>هدرهای CDN فقط از شبکه‌های شناخته‌شده خوانده می‌شوند؛ بازدیدکننده نمی‌تواند با جعل هدر سقف را دور بزند.</span>
							</div>
						</div>
					</div>

					<!-- ============================================================
					     4c. ROW 2.5 (Full-width) — Geo / Country Friction
					     ============================================================ -->
					<div class="ashna-card ashna-sec-geo-card" id="ashna-geo-card">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-blue">
									<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a10 10 0 1 0 10 10H12V2z"/><path d="M21.18 8.02A10 10 0 0 0 15.98 2.82"/><circle cx="12" cy="12" r="10"/></svg>
								</span>
								<div>
									<div class="ashna-title-with-help">
										<h2>جغرافیای هوشمند پیامک (Geo / ضد بات خارجی)</h2>
										<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: جغرافیای هوشمند پیامک">
											<svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg>
											<span class="ashna-help-bubble" role="tooltip">برای مقابله با بات‌های پیامک‌بمبر روی VPN و سرورهای VPS خارجی، هنگام تشخیص IP غیرایرانی یا Tor می‌توانید کپچا را خودکار اجباری کنید یا ارسال پیامک/ورود را مسدود نمایید.</span>
										</button>
									</div>
									<p>کنترل خودکار درخواست‌های VPN، VPS خارجی و Tor پیش از درگاه پیامک</p>
								</div>
							</div>
							<div class="ashna-sec-geo-head-badges" id="ashna-geo-diag-bar">
								<span class="ashna-sec-pill <?php echo ! empty( $ashna_geo_diag['is_tor'] ) ? 'is-red' : ( ! empty( $ashna_geo_diag['is_iran'] ) || 'LOCAL' === $ashna_geo_diag['country'] ? 'is-green' : 'is-amber' ); ?>" id="ashna-geo-diag-country" title="<?php echo esc_attr( $ashna_geo_source_label ); ?>">
									<code dir="ltr" id="ashna-geo-diag-ip"><?php echo '' !== $ashna_admin_ip ? esc_html( $ashna_admin_ip ) : '—'; ?></code>
									<span>•</span>
									<code dir="ltr"><?php echo esc_html( $ashna_geo_diag['country'] ); ?></code>
									<?php
									if ( ! empty( $ashna_geo_diag['is_tor'] ) ) {
										echo ' • Tor';
									} elseif ( 'LOCAL' === $ashna_geo_diag['country'] ) {
										echo ' • لوکال (معاف)';
									} elseif ( ! empty( $ashna_geo_diag['is_iran'] ) ) {
										echo ' • ایران';
									} else {
										echo ' • خارج از ایران';
									}
									?>
									<span class="ashna-sec-geo-src-sep">•</span>
									<span id="ashna-geo-diag-source"><?php echo esc_html( $ashna_geo_source_label ); ?></span>
								</span>
								<span class="ashna-sec-pill is-blue" id="ashna-geo-admin-wl-badge"<?php echo $ashna_admin_wl ? '' : ' style="display:none;"'; ?>>معاف در لیست سفید ✓</span>
								<span class="ashna-pill <?php echo 'off' === $ashna_geo_mode ? 'is-muted' : ( 'captcha' === $ashna_geo_mode ? 'is-ok' : 'is-err' ); ?>" id="ashna-sec-geo-card-pill">
									<?php
									if ( 'captcha' === $ashna_geo_mode ) {
										echo 'اجبار کپچا فعال';
									} elseif ( 'block' === $ashna_geo_mode ) {
										echo 'all_auth' === $ashna_geo_scope ? 'مسدودی کامل ورود' : 'مسدودی OTP خارجی';
									} else {
										echo 'غیرفعال';
									}
									?>
								</span>
							</div>
						</div>

						<div
							id="ashna-geo-self-lockout-warn"
							class="ashna-sec-notice <?php echo ( 'block' === $ashna_geo_mode && 'all_auth' === $ashna_geo_scope ) ? 'is-danger' : 'is-warning'; ?>"
							style="<?php echo ( $ashna_geo_lock_risk && 'off' !== $ashna_geo_mode ) ? '' : 'display:none;'; ?>"
							role="alert"
						>
							<div class="ashna-sec-notice-copy">
								<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
								<span>
									<strong>مرورگر شما روی IP غیرایرانی (<code dir="ltr"><?php echo esc_html( $ashna_admin_ip ); ?></code>) است:</strong>
									برای جلوگیری از مسدودشدن ورود خودتان، IP فعلی را در لیست سفید ثبت کنید.
								</span>
							</div>
							<button type="button" class="ashna-btn-secondary ashna-whitelist-ip-btn" data-ip="<?php echo esc_attr( $ashna_admin_ip ); ?>">افزودن IP به لیست سفید</button>
						</div>

						<div class="ashna-choice-grid ashna-cols-3 ashna-sec-geo-modes" role="radiogroup" aria-label="سیاست برخورد با IP غیرایرانی">
							<label class="ashna-choice-card<?php echo 'off' === $ashna_geo_mode ? ' selected' : ''; ?>">
								<input type="radio" name="ashna[geo_protection_mode]" value="off" <?php checked( $ashna_geo_mode, 'off' ); ?> />
								<div class="ashna-choice-card-top">
									<div class="ashna-sec-geo-inline-head">
										<span class="ashna-choice-icon-svg is-muted" aria-hidden="true">
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
										</span>
										<strong>۱. غیرفعال</strong>
									</div>
									<span class="ashna-choice-check"><?php echo $ashna_sec_svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								</div>
								<div class="ashna-choice-body">
									<small>همه کشورها طبق تنظیمات عادی فرم عمل می‌کنند.</small>
								</div>
							</label>
							<label class="ashna-choice-card<?php echo 'captcha' === $ashna_geo_mode ? ' selected' : ''; ?>">
								<input type="radio" name="ashna[geo_protection_mode]" value="captcha" <?php checked( $ashna_geo_mode, 'captcha' ); ?> />
								<div class="ashna-choice-card-top">
									<div class="ashna-sec-geo-inline-head">
										<span class="ashna-choice-icon-svg is-blue" aria-hidden="true">
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4"/><path d="M8 16h.01"/><path d="M16 16h.01"/></svg>
										</span>
										<strong>۲. اجبار کپچا برای IP غیرایرانی</strong>
									</div>
									<span class="ashna-choice-check"><?php echo $ashna_sec_svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								</div>
								<div class="ashna-choice-body">
									<small>کاربر ایرانی بدون مزاحمت؛ IP خارجی و Tor ملزم به کپچا.</small>
								</div>
							</label>
							<label class="ashna-choice-card<?php echo 'block' === $ashna_geo_mode ? ' selected' : ''; ?>">
								<input type="radio" name="ashna[geo_protection_mode]" value="block" <?php checked( $ashna_geo_mode, 'block' ); ?> />
								<div class="ashna-choice-card-top">
									<div class="ashna-sec-geo-inline-head">
										<span class="ashna-choice-icon-svg is-red" aria-hidden="true">
											<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="9" y1="9" x2="15" y2="15"/><line x1="15" y1="9" x2="9" y2="15"/></svg>
										</span>
										<strong>۳. مسدودسازی درخواست غیرایرانی</strong>
									</div>
									<span class="ashna-choice-check"><?php echo $ashna_sec_svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								</div>
								<div class="ashna-choice-body">
									<small>توقف ارسال پیامک یا کل ورود از IP خارجی پیش از درگاه.</small>
								</div>
							</label>
						</div>

						<div id="ashna-geo-block-options" class="ashna-sec-geo-block-panel" style="<?php echo 'block' === $ashna_geo_mode ? '' : 'display:none;'; ?>">
							<div class="ashna-choice-grid ashna-cols-2 ashna-sec-geo-scopes" role="radiogroup" aria-label="دامنه مسدودسازی جغرافیایی">
								<label class="ashna-choice-card<?php echo 'otp_only' === $ashna_geo_scope ? ' selected' : ''; ?>">
									<input type="radio" name="ashna[geo_block_scope]" value="otp_only" <?php checked( $ashna_geo_scope, 'otp_only' ); ?> />
									<div class="ashna-choice-card-top">
										<div class="ashna-sec-geo-inline-head">
											<span class="ashna-choice-icon-svg is-amber" aria-hidden="true">
												<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><line x1="9" y1="9" x2="15" y2="13"/><line x1="15" y1="9" x2="9" y2="13"/></svg>
											</span>
											<strong>فقط ارسال کد / پیامک (OTP)</strong>
										</div>
										<span class="ashna-choice-check"><?php echo $ashna_sec_svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									</div>
									<div class="ashna-choice-body">
										<small>ضد پیامک‌بمبینگ؛ ورود با رمز ثابت، SSO و Passkey باز می‌ماند.</small>
									</div>
								</label>
								<label class="ashna-choice-card<?php echo 'all_auth' === $ashna_geo_scope ? ' selected' : ''; ?>">
									<input type="radio" name="ashna[geo_block_scope]" value="all_auth" <?php checked( $ashna_geo_scope, 'all_auth' ); ?> />
									<div class="ashna-choice-card-top">
										<div class="ashna-sec-geo-inline-head">
											<span class="ashna-choice-icon-svg is-red" aria-hidden="true">
												<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
											</span>
											<strong>مسدودکردن کامل ورود و ثبت‌نام</strong>
										</div>
										<span class="ashna-choice-check"><?php echo $ashna_sec_svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									</div>
									<div class="ashna-choice-body">
										<small>بستن OTP، رمز عبور، SSO و Passkey برای غیرلیست‌سفید.</small>
									</div>
								</label>
							</div>

							<div class="ashna-sec-geo-extras">
								<div id="ashna-geo-email-wrap" class="ashna-switch-row" style="<?php echo 'otp_only' === $ashna_geo_scope ? '' : 'display:none;'; ?>">
									<div class="ashna-switch-text">
										<strong>اجازهٔ ارسال کد از طریق ایمیل برای IP غیرایرانی</strong>
										<p>پیامک مسدود می‌ماند؛ کد تایید فقط با ایمیل ارسال شود.</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[geo_allow_email_otp]" value="1" <?php checked( $ashna_geo_allow_email, true ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>

								<div class="ashna-field">
									<label for="geo_block_message">پیام خطای کاربر مسدودشده</label>
									<input type="text" name="ashna[geo_block_message]" id="geo_block_message" value="<?php echo esc_attr( $ashna_geo_block_msg ); ?>" placeholder="امکان ارسال کد یا ورود از موقعیت جغرافیایی فعلی شما محدود شده است." />
								</div>
							</div>
						</div>

						<div class="ashna-info-note">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2" style="flex-shrink:0;" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
							<span>بررسی با دیتابیس آفلاین (<code dir="ltr">IPv4 + IPv6</code>) بدون API خارجی؛ IPهای محلی و <strong>لیست سفید</strong> همیشه معاف‌اند.</span>
						</div>
					</div>

					<!-- ============================================================
					     5. ROW 3 (Full-width 3-col Bento) — Firewall Blacklist / Whitelist
					     ============================================================ -->
					<div class="ashna-card ashna-sec-firewall-card" id="ashna-firewall-card">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-amber">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>
								</span>
								<div>
									<div class="ashna-title-with-help">
										<h2>لیست سیاه و سفید (فایروال)</h2>
										<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: لیست سیاه و سفید">
											<svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg>
											<span class="ashna-help-bubble" role="tooltip">هر خط یک قانون است (یا با ویرگول جدا کنید). مسدودی‌ها روی درخواست OTP، تایید کد و ورود با رمز عبور اعمال می‌شود.</span>
										</button>
									</div>
									<p>پشتیبانی از الگوی ستاره <code dir="ltr">*</code>، رنج <code dir="ltr">CIDR</code> روی آی‌پی، نرمال‌سازی خودکار <code dir="ltr">+98/09</code> و حروف کوچک ایمیل (هر خط یک مورد).</p>
								</div>
							</div>
						</div>

						<div class="ashna-sec-firewall-grid">
							<div class="ashna-field">
								<label for="blocked_phones">شماره‌ها و ایمیل‌های مسدود (Blacklist)</label>
								<textarea name="ashna[blocked_phones]" id="blocked_phones" rows="4" dir="ltr" placeholder="09120000000&#10;0919000*&#10;spam@example.com" autocorrect="off" autocapitalize="none" spellcheck="false"><?php echo esc_textarea( $settings['blocked_phones'] ); ?></textarea>
								<small>شماره یا ایمیل دقیق (برای مسدودکردن پیشوند از <code dir="ltr">*</code> مثل <code dir="ltr">0919*</code> استفاده کنید).</small>
							</div>
							<div class="ashna-field">
								<label for="blocked_ips">آدرس‌ها و رنج‌های IP مسدود (IP Block)</label>
								<textarea name="ashna[blocked_ips]" id="blocked_ips" rows="4" dir="ltr" placeholder="192.168.1.50&#10;185.10.*&#10;185.10.20.0/24" autocorrect="off" autocapitalize="none" spellcheck="false"><?php echo esc_textarea( $settings['blocked_ips'] ); ?></textarea>
								<small>آی‌پی تکی، الگوی <code dir="ltr">*</code> یا ساب‌نت <code dir="ltr">CIDR</code> (IPv4 و IPv6) پشتیبانی می‌شود.</small>
							</div>
							<div class="ashna-field">
								<label for="whitelisted_identifiers">لیست سفید معاف از سقف و قفل (Whitelist)</label>
								<textarea name="ashna[whitelisted_identifiers]" id="whitelisted_identifiers" rows="4" dir="ltr" placeholder="09121234567&#10;admin@site.ir&#10;10.20.30.0/24" autocorrect="off" autocapitalize="none" spellcheck="false"><?php echo esc_textarea( $settings['whitelisted_identifiers'] ); ?></textarea>
								<small>شماره، ایمیل، آی‌پی یا رنج مدیران؛ هرگز به محدودیت ارسال یا قفل موقت نمی‌خورند.</small>
							</div>
						</div>
					</div>

					<!-- ============================================================
					     6. ROW 4 (1:1 Bento) — Live lockouts | Refused requests today
					     ============================================================ -->
					<?php
					$ashna_perm_ips      = Ashna_Helper::parse_list( isset( $settings['blocked_ips'] ) ? (string) $settings['blocked_ips'] : '' );
					$ashna_perm_phones   = Ashna_Helper::parse_list( isset( $settings['blocked_phones'] ) ? (string) $settings['blocked_phones'] : '' );
					$ashna_self_ip       = Ashna_Helper::get_client_ip();
					$ashna_is_ip_banned  = static function ( $ip ) use ( $ashna_perm_ips ) {
						$ip = strtolower( trim( (string) Ashna_IP::valid( (string) $ip ) ) );
						if ( '' === $ip ) {
							return false;
						}
						foreach ( $ashna_perm_ips as $rule ) {
							$r = strtolower( trim( (string) $rule ) );
							if ( '' === $r ) {
								continue;
							}
							if ( false !== strpos( $r, '/' ) && Ashna_IP::in_range( $ip, $r ) ) {
								return true;
							}
							if ( $ip === $r || ( false !== strpos( $r, '*' ) && fnmatch( $r, $ip ) ) ) {
								return true;
							}
						}
						return false;
					};
					$ashna_is_id_banned  = static function ( $id ) use ( $ashna_perm_phones ) {
						$id = trim( (string) $id );
						if ( '' === $id || 0 === strpos( $id, 'user:' ) || false !== strpos( $id, '*' ) ) {
							return false;
						}
						$parsed  = Ashna_Helper::parse_identifier( $id );
						$norm_id = is_array( $parsed ) && in_array( $parsed['type'], array( 'phone', 'email' ), true )
							? strtolower( (string) $parsed['normalized'] )
							: strtolower( $id );
						foreach ( $ashna_perm_phones as $rule ) {
							$r = strtolower( trim( (string) $rule ) );
							if ( '' === $r ) {
								continue;
							}
							if ( false === strpos( $r, '@' ) && Ashna_Helper::is_valid_phone( $r ) ) {
								$r = strtolower( (string) Ashna_Helper::normalize_phone( $r ) );
							}
							if ( $norm_id === $r || ( false !== strpos( $r, '*' ) && fnmatch( $r, $norm_id ) ) ) {
								return true;
							}
						}
						return false;
					};
					$ashna_render_ban_btn = static function ( $type, $value, $label, $lock_key = '' ) use ( $ashna_self_ip, $ashna_is_ip_banned, $ashna_is_id_banned ) {
						$type  = 'ip' === $type ? 'ip' : 'recipient';
						$value = trim( (string) $value );
						if ( '' === $value ) {
							return '';
						}
						if ( 'ip' === $type ) {
							$valid_ip = Ashna_IP::valid( $value );
							if ( '' === $valid_ip ) {
								return '';
							}
							if ( '' !== $ashna_self_ip && strtolower( $valid_ip ) === strtolower( $ashna_self_ip ) ) {
								return '';
							}
							if ( Ashna_Security::is_whitelisted( '', $valid_ip ) ) {
								return '';
							}
							$already  = $ashna_is_ip_banned( $valid_ip );
							$val_attr = $valid_ip;
						} else {
							if ( 0 === strpos( $value, 'user:' ) || false !== strpos( $value, '*' ) || '' !== Ashna_IP::valid( $value ) ) {
								return '';
							}
							if ( Ashna_Security::is_whitelisted( $value, '' ) ) {
								return '';
							}
							$already  = $ashna_is_id_banned( $value );
							$val_attr = $value;
						}
						$lock_attr   = '' !== $lock_key ? ' data-lock-key="' . esc_attr( (string) $lock_key ) . '"' : '';
						$ban_title   = sprintf( 'مسدودسازی دائمی: %s', $val_attr );
						$banned_title = 'در لیست سیاه دائمی قرار دارد ✓';
						$btn_cls     = 'ashna-ban-target-btn' . ( $already ? ' is-banned' : '' );
						$icon_svg    = '<svg class="ashna-ban-ico-block" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><line x1="5.6" y1="5.6" x2="18.4" y2="18.4"/></svg>'
							. '<svg class="ashna-ban-ico-ok" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
						return '<button type="button" class="' . $btn_cls . '" data-ban-type="' . esc_attr( $type ) . '" data-ban-value="' . esc_attr( $val_attr ) . '"' . $lock_attr
							. ' data-ban-label="' . esc_attr( $label ) . '"'
							. ' data-title-ban="' . esc_attr( $ban_title ) . '"'
							. ' title="' . esc_attr( $already ? $banned_title : $ban_title ) . '"'
							. ' aria-label="' . esc_attr( $already ? $banned_title : $ban_title ) . '"'
							. ' aria-pressed="' . ( $already ? 'true' : 'false' ) . '"'
							. ( $already ? ' disabled="disabled"' : '' ) . '>' . $icon_svg . '</button>';
					};
					?>
					<div class="ashna-sec-split ashna-sec-split-bottom ashna-sec-bottom-row">

						<!-- 6a. Active lockouts & auto-escalated temp bans -->
						<?php $ashna_has_locks_or_bans = ! empty( $active_lockouts ) || ! empty( $ashna_temp_bans ); ?>
						<div class="ashna-card ashna-sec-monitor-card" id="ashna-lockouts-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon <?php echo ! $ashna_has_locks_or_bans ? 'is-green' : 'is-red'; ?>">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
									</span>
									<div>
										<h2>قفل‌ها و جریمه‌های خودکار فعال</h2>
										<p>پایش لحظه‌ای قفل‌های موقت و فایروال موقت زمان‌دار تا انقضای خودکار</p>
									</div>
								</div>
								<span class="ashna-pill <?php echo ! $ashna_has_locks_or_bans ? 'is-ok' : 'is-err'; ?>" id="ashna-sec-lockouts-pill">
									<?php echo ! $ashna_has_locks_or_bans ? 'وضعیت امن' : esc_html( sprintf( '%s مورد فعال', number_format_i18n( $ashna_lock_count ) ) ); ?>
								</span>
							</div>

							<div class="ashna-empty-state-box ashna-sec-empty" id="ashna-lockouts-empty" <?php echo ! $ashna_has_locks_or_bans ? '' : 'hidden'; ?>>
								<div class="ashna-empty-state-icon">
									<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
								</div>
								<strong>هیچ شماره یا آی‌پی مسدود شده‌ای وجود ندارد</strong>
								<p>سپر ضد Brute-Force و جریمه خودکار فعال است و در صورت تلاش مشکوک، مهاجم را مسدود می‌کند.</p>
							</div>

							<?php if ( $ashna_has_locks_or_bans ) : ?>
								<div class="ashna-table-scroll ashna-sec-table-scroll" role="region" tabindex="0" aria-label="جدول قفل‌ها و جریمه‌های موقت فعال">
									<table class="ashna-modern-table ashna-sec-monitor-table">
										<thead>
											<tr>
												<th>هدف مسدود</th>
												<th>آدرس IP / سابقه</th>
												<th>باقی‌مانده</th>
												<th>عملیات</th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ( $ashna_temp_bans as $ban_key => $ban_info ) : ?>
												<?php
												$ban_rem  = max( 60, (int) ( $ban_info['remaining_sec'] ?? 0 ) );
												$ban_type = isset( $ban_info['type'] ) ? (string) $ban_info['type'] : 'ip';
												if ( $ban_rem >= DAY_IN_SECONDS ) {
													$ban_rem_txt = sprintf( '%s روز', number_format_i18n( (int) ceil( $ban_rem / DAY_IN_SECONDS ) ) );
												} elseif ( $ban_rem >= HOUR_IN_SECONDS ) {
													$ban_rem_txt = sprintf( '%s ساعت', number_format_i18n( (int) ceil( $ban_rem / HOUR_IN_SECONDS ) ) );
												} else {
													$ban_rem_txt = sprintf( '%s دقیقه', number_format_i18n( (int) ceil( $ban_rem / MINUTE_IN_SECONDS ) ) );
												}
												?>
												<tr>
													<td>
														<span class="ashna-sec-target-badge is-ban">جریمه خودکار</span>
														<span class="ashna-sec-target-badge <?php echo 'ip' === $ban_type ? 'is-ip' : 'is-id'; ?>"><?php echo 'ip' === $ban_type ? 'IP' : 'شناسه'; ?></span>
														<span class="ashna-sec-cell-inline">
															<strong dir="ltr"><?php echo esc_html( (string) $ban_info['target'] ); ?></strong>
															<?php echo $ashna_render_ban_btn( $ban_type, (string) $ban_info['target'], 'مسدودسازی دائمی', (string) $ban_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
														</span>
													</td>
													<td><?php echo esc_html( sprintf( '%s بار قفل متوالی', number_format_i18n( (int) ( $ban_info['strikes'] ?? 3 ) ) ) ); ?></td>
													<td><?php echo esc_html( $ban_rem_txt ); ?></td>
													<td>
														<button type="button" class="ashna-btn-secondary ashna-unblock-temp-btn" data-key="<?php echo esc_attr( $ban_key ); ?>">
															رفع مسدودی
														</button>
													</td>
												</tr>
											<?php endforeach; ?>
											<?php foreach ( $active_lockouts as $lock_key => $lock_info ) : ?>
												<?php
												$lock_target = isset( $lock_info['target'] ) ? (string) $lock_info['target'] : (string) $lock_key;
												$is_user_loc = 0 === strpos( $lock_target, 'user:' );
												$is_ip_loc   = ! $is_user_loc && '' !== Ashna_IP::valid( $lock_target );
												?>
												<tr>
													<td>
														<?php if ( $is_user_loc ) : ?>
															<span class="ashna-sec-target-badge is-user">حساب</span>
															<strong dir="ltr"><?php echo esc_html( substr( $lock_target, 5 ) ); ?></strong>
														<?php elseif ( $is_ip_loc ) : ?>
															<span class="ashna-sec-target-badge is-ip">IP</span>
															<span class="ashna-sec-cell-inline">
																<strong dir="ltr"><?php echo esc_html( $lock_target ); ?></strong>
																<?php echo $ashna_render_ban_btn( 'ip', $lock_target, 'بلاک IP', (string) $lock_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
															</span>
														<?php else : ?>
															<span class="ashna-sec-target-badge is-id">شناسه</span>
															<span class="ashna-sec-cell-inline">
																<strong dir="ltr"><?php echo esc_html( $lock_target ); ?></strong>
																<?php echo $ashna_render_ban_btn( 'recipient', $lock_target, 'بلاک شناسه', (string) $lock_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
															</span>
														<?php endif; ?>
													</td>
													<td>
														<?php if ( ! empty( $lock_info['ip'] ) ) : ?>
															<span class="ashna-sec-cell-inline">
																<code dir="ltr"><?php echo esc_html( $lock_info['ip'] ); ?></code>
																<?php
																if ( ! $is_ip_loc ) {
																	echo $ashna_render_ban_btn( 'ip', (string) $lock_info['ip'], 'بلاک IP', (string) $lock_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
																}
																?>
															</span>
														<?php else : ?>
															—
														<?php endif; ?>
													</td>
													<td><?php echo esc_html( number_format_i18n( (int) ceil( $lock_info['remaining_sec'] / 60 ) ) ); ?> دقیقه</td>
													<td>
														<button type="button" class="ashna-btn-secondary ashna-unlock-btn" data-target="<?php echo esc_attr( $lock_key ); ?>">
															رفع مسدودی
														</button>
													</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							<?php endif; ?>
						</div>

						<!-- 6b. Refused requests today -->
						<div class="ashna-card ashna-sec-monitor-card" id="ashna-blocked-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon <?php echo $ashna_block_count > 0 ? 'is-amber' : 'is-green'; ?>">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
									</span>
									<div>
										<h2>درخواست‌های ردشده‌ی امروز</h2>
										<p>هر درخواستی که به سقف خورد یا کپچا/تله را رد نکرد، بدون ارسال پیامک</p>
									</div>
								</div>
								<div class="ashna-sec-head-actions">
									<?php if ( $ashna_block_count > 0 ) : ?>
										<button type="button" class="ashna-btn-secondary ashna-sec-clear-btn ashna-clear-block-stats-btn">پاک‌سازی آمار امروز</button>
									<?php endif; ?>
									<span class="ashna-pill <?php echo $ashna_block_count > 0 ? 'is-warn' : 'is-ok'; ?>" id="ashna-sec-blocked-pill"><?php echo esc_html( sprintf( '%s مورد', number_format_i18n( $ashna_block_count ) ) ); ?></span>
								</div>
							</div>

							<div class="ashna-empty-state-box ashna-sec-empty" id="ashna-blocked-empty" <?php echo empty( $ashna_block_count ) ? '' : 'hidden'; ?>>
								<div class="ashna-empty-state-icon">
									<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
								</div>
								<strong>امروز هیچ درخواستی رد نشده است</strong>
								<p>اگر کسی تلاش به ارسال رگباری کند، این‌جا دیده می‌شود.</p>
							</div>

							<?php if ( $ashna_block_count > 0 ) : ?>
								<div class="ashna-sec-reason-chips">
									<?php foreach ( $ashna_block_stats['counts'] as $reason => $count ) : ?>
										<span class="ashna-pill is-muted"><?php echo esc_html( ( isset( $ashna_reason_fa[ $reason ] ) ? $ashna_reason_fa[ $reason ] : $reason ) . ': ' . number_format_i18n( (int) $count ) ); ?></span>
									<?php endforeach; ?>
								</div>
								<div class="ashna-table-scroll ashna-sec-table-scroll" role="region" tabindex="0" aria-label="جدول درخواست‌های ردشده‌ی امروز">
									<table class="ashna-modern-table ashna-sec-monitor-table">
										<thead>
											<tr>
												<th>زمان</th>
												<th>دلیل</th>
												<th>شماره / شناسه</th>
												<th>آی‌پی</th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ( array_slice( $ashna_block_stats['recent'], 0, 8 ) as $event ) : ?>
												<tr>
													<td dir="ltr" class="ashna-sec-time-cell"><?php echo esc_html( substr( (string) $event['time'], 11, 8 ) ); ?></td>
													<td><?php echo esc_html( isset( $ashna_reason_fa[ $event['reason'] ] ) ? $ashna_reason_fa[ $event['reason'] ] : $event['reason'] ); ?></td>
													<td>
														<?php if ( '' !== $event['recipient'] ) : ?>
															<span class="ashna-sec-cell-inline">
																<span dir="ltr"><?php echo esc_html( $event['recipient'] ); ?></span>
																<?php
																if ( ! empty( $event['recipient_raw'] ) ) {
																	echo $ashna_render_ban_btn( 'recipient', (string) $event['recipient_raw'], 'بلاک شناسه' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
																}
																?>
															</span>
														<?php else : ?>
															—
														<?php endif; ?>
													</td>
													<td>
														<?php if ( ! empty( $event['ip'] ) ) : ?>
															<span class="ashna-sec-cell-inline">
																<code dir="ltr"><?php echo esc_html( $event['ip'] ); ?></code>
																<?php echo $ashna_render_ban_btn( 'ip', (string) $event['ip'], 'بلاک IP' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
															</span>
														<?php else : ?>
															—
														<?php endif; ?>
													</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</section>
