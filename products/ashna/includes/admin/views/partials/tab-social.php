<?php
/**
 * Admin Settings Partial: tab-social.php — ورود با گوگل و تلگرام
 *
 * Each provider gets its own callback URL, its own console walk-through and its own
 * connection check, so an administrator never has to guess which address belongs to
 * which console. Field names, ids and the save flow are unchanged.
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ashna_sso_providers = Ashna_SSO::providers();
$ashna_sso_home_ssl  = is_ssl() || 0 === strpos( (string) home_url(), 'https://' );
$ashna_sso_host      = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
$ashna_sso_is_local  = in_array( $ashna_sso_host, array( 'localhost', '127.0.0.1', '::1' ), true ) || '.local' === substr( $ashna_sso_host, -6 );

$ashna_sso_state_labels = array(
	'ready'      => 'آماده',
	'check'      => 'نیاز به بررسی',
	'incomplete' => 'ناقص',
	'off'        => 'خاموش',
);

$ashna_sso_state_classes = array(
	'ready'      => 'is-ok',
	'check'      => 'is-warn',
	'incomplete' => 'is-warn',
	'off'        => 'is-muted',
);

$ashna_sso_pill_classes = array(
	'ready'      => 'is-green',
	'check'      => 'is-amber',
	'incomplete' => 'is-amber',
	'off'        => 'is-muted',
);
$ashna_google_state     = Ashna_SSO::provider_state( 'google' );
$ashna_telegram_state   = Ashna_SSO::provider_state( 'telegram' );
$ashna_sso_forms_on     = ! empty( $settings['sso_show_on_forms'] );
$ashna_google_pill_cls  = isset( $ashna_sso_pill_classes[ $ashna_google_state ] ) ? $ashna_sso_pill_classes[ $ashna_google_state ] : 'is-muted';
$ashna_telegram_pill_cls = isset( $ashna_sso_pill_classes[ $ashna_telegram_state ] ) ? $ashna_sso_pill_classes[ $ashna_telegram_state ] : 'is-muted';
$ashna_google_pill_lbl  = isset( $ashna_sso_state_labels[ $ashna_google_state ] ) ? $ashna_sso_state_labels[ $ashna_google_state ] : 'خاموش';
$ashna_telegram_pill_lbl = isset( $ashna_sso_state_labels[ $ashna_telegram_state ] ) ? $ashna_sso_state_labels[ $ashna_telegram_state ] : 'خاموش';

if ( $ashna_sso_home_ssl ) {
	$ashna_ssl_pill_cls = 'is-green';
	$ashna_ssl_pill_txt = 'HTTPS فعال';
} elseif ( $ashna_sso_is_local ) {
	$ashna_ssl_pill_cls = 'is-purple';
	$ashna_ssl_pill_txt = 'محیط لوکال';
} else {
	$ashna_ssl_pill_cls = 'is-red';
	$ashna_ssl_pill_txt = 'نیازمند HTTPS';
}
?>
				<section class="ashna-panel" id="ashna-tab-social">
					<!-- Compact Header & Live Social Login Summary -->
					<header class="ashna-sso-header" data-page-hero="social">
						<div class="ashna-sso-header-copy">
							<h2>ورود با گوگل و تلگرام</h2>
							<p class="ashna-sso-subtitle">ورود یک‌کلیکی با حساب گوگل و تلگرام؛ آدرس بازگشتی و کلیدهای هر سرویس را اینجا تنظیم و بررسی کنید.</p>
						</div>
						<div class="ashna-sso-summary-pills" aria-label="خلاصه وضعیت ورود اجتماعی">
							<span class="ashna-sso-pill <?php echo esc_attr( $ashna_google_pill_cls ); ?>" id="ashna-sso-pill-google"><?php echo esc_html( 'گوگل: ' . $ashna_google_pill_lbl ); ?></span>
							<span class="ashna-sso-pill <?php echo esc_attr( $ashna_telegram_pill_cls ); ?>" id="ashna-sso-pill-telegram"><?php echo esc_html( 'تلگرام: ' . $ashna_telegram_pill_lbl ); ?></span>
							<span class="ashna-sso-pill <?php echo $ashna_sso_forms_on ? 'is-blue' : 'is-muted'; ?>" id="ashna-sso-pill-forms"><?php echo $ashna_sso_forms_on ? 'دکمه‌ها روی فرم: نمایش' : 'دکمه‌ها روی فرم: مخفی'; ?></span>
							<span class="ashna-sso-pill <?php echo esc_attr( $ashna_ssl_pill_cls ); ?>" id="ashna-sso-pill-ssl"><?php echo esc_html( $ashna_ssl_pill_txt ); ?></span>
						</div>
					</header>

					<?php if ( ! $ashna_sso_home_ssl && ! $ashna_sso_is_local ) : ?>
						<div class="ashna-sso-ssl-notice" id="ashna-sso-ssl-notice">
							<div class="ashna-sso-ssl-notice-copy">
								<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
								<span><strong>توجه:</strong> آدرس سایت شما HTTPS نیست. گوگل و تلگرام برای دامنهٔ واقعی، آدرس بازگشتی HTTPS می‌خواهند؛ این تنظیمات روی دامنهٔ بدون SSL کار نمی‌کند.</span>
							</div>
						</div>
					<?php endif; ?>

					<div class="ashna-sso-card-grid">
					<?php foreach ( $ashna_sso_providers as $ashna_sso_id => $ashna_sso_provider ) : ?>
						<?php
						$ashna_sso_is_google = 'google' === $ashna_sso_id;
						$ashna_sso_enabled   = ! empty( $settings[ 'sso_' . $ashna_sso_id . '_enabled' ] );
						$ashna_sso_client    = (string) $settings[ 'sso_' . $ashna_sso_id . '_client_id' ];
						$ashna_sso_secret    = (string) $settings[ 'sso_' . $ashna_sso_id . '_client_secret' ];
						$ashna_sso_warnings  = Ashna_SSO::credential_warnings( $ashna_sso_id );
						$ashna_sso_state     = Ashna_SSO::provider_state( $ashna_sso_id );
						$ashna_sso_redirect  = Ashna_SSO::redirect_uri( $ashna_sso_id );
						$ashna_sso_field     = 'ashna-sso-' . $ashna_sso_id;
						?>

						<article class="ashna-card ashna-sso-card <?php echo $ashna_sso_enabled ? 'is-sso-on' : 'is-sso-off'; ?>" data-sso-provider="<?php echo esc_attr( $ashna_sso_id ); ?>" data-sso-has-secret="<?php echo $ashna_sso_secret ? '1' : '0'; ?>">
							<div class="ashna-card-head ashna-sso-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon ashna-sso-brand-badge <?php echo $ashna_sso_is_google ? 'is-google' : 'is-telegram'; ?>">
										<?php if ( $ashna_sso_is_google ) : ?>
											<svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true"><path fill="#4285F4" d="M45.12 24.5c0-1.56-.14-3.06-.4-4.5H24v8.51h11.84c-.51 2.75-2.06 5.08-4.39 6.64v5.52h7.11c4.16-3.83 6.56-9.47 6.56-16.17z"/><path fill="#34A853" d="M24 46c5.94 0 10.92-1.97 14.56-5.33l-7.11-5.52c-1.97 1.32-4.49 2.1-7.45 2.1-5.73 0-10.58-3.87-12.31-9.07H4.34v5.7C7.96 41.07 15.4 46 24 46z"/><path fill="#FBBC05" d="M11.69 28.18C11.25 26.86 11 25.45 11 24s.25-2.86.69-4.18v-5.7H4.34C2.85 17.09 2 20.45 2 24s.85 6.91 2.34 9.88l7.35-5.7z"/><path fill="#EA4335" d="M24 10.75c3.23 0 6.13 1.11 8.41 3.29l6.31-6.31C34.91 4.18 29.93 2 24 2 15.4 2 7.96 6.93 4.34 14.12l7.35 5.7c1.73-5.2 6.58-9.07 12.31-9.07z"/></svg>
										<?php else : ?>
											<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path fill="#229ED9" d="M23.91 3.79 20.3 20.84c-.25 1.21-.98 1.5-1.99.94l-5.5-4.07-2.66 2.57c-.3.3-.55.56-1.1.56l.39-5.6L19.4 6.6c.44-.39-.1-.61-.69-.22L6.1 13.63l-5.44-1.7c-1.18-.37-1.2-1.2.25-1.77l21.27-8.2c.99-.36 1.85.24 1.73 1.83z"/></svg>
										<?php endif; ?>
									</span>
									<div>
										<h2><?php echo esc_html( $ashna_sso_provider['label'] ); ?></h2>
										<p><?php echo $ashna_sso_is_google ? 'ایمیل تأییدشدهٔ گوگل + نام و تصویر پروفایل' : 'شناسهٔ تلگرام، نام، یوزرنیم و شمارهٔ تأییدشده'; ?></p>
									</div>
								</div>
								<div class="ashna-sso-head-actions">
									<span class="ashna-pill <?php echo esc_attr( $ashna_sso_state_classes[ $ashna_sso_state ] ); ?>" data-sso-pill="<?php echo esc_attr( $ashna_sso_id ); ?>">
										<span data-sso-pill-text><?php echo esc_html( $ashna_sso_state_labels[ $ashna_sso_state ] ); ?></span>
									</span>
									<label class="ashna-switch" title="فعال‌سازی ورود با <?php echo esc_attr( $ashna_sso_provider['label'] ); ?>">
										<input type="checkbox" name="ashna[sso_<?php echo esc_attr( $ashna_sso_id ); ?>_enabled]" value="1" <?php checked( $ashna_sso_enabled, true ); ?> data-sso-toggle="<?php echo esc_attr( $ashna_sso_id ); ?>" />
										<span class="ashna-slider"></span>
									</label>
								</div>
							</div>

							<div class="ashna-sso-card-body" <?php echo $ashna_sso_enabled ? '' : 'style="display:none;"'; ?>>
							<button type="button" class="ashna-sso-card-edu-trigger" data-sso-edu-open="<?php echo esc_attr( $ashna_sso_id ); ?>" aria-controls="ashna-sso-edu-modal" aria-haspopup="dialog" aria-expanded="false">
								<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><?php if ( $ashna_sso_is_google ) : ?><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/><path d="M8 7h8M8 11h6"/><?php else : ?><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/><?php endif; ?></svg>
								<span class="ashna-sso-card-edu-copy"><strong>آموزش اتصال <?php echo esc_html( $ashna_sso_provider['label'] ); ?></strong><small>مراحل ساخت کلید و انتشار در کنسول</small></span>
								<span class="ashna-sso-card-edu-action">مشاهده ←</span>
							</button>
							<div class="ashna-sso-columns">

								<div class="ashna-sso-config">
									<div class="ashna-sso-urlbox">
										<div class="ashna-sso-urlbox-head">
											<span>آدرس بازگشتی مخصوص <?php echo esc_html( $ashna_sso_provider['label'] ); ?></span>
											<span class="ashna-sso-required">الزامی</span>
										</div>
										<div class="ashna-sso-url-row">
											<code id="<?php echo esc_attr( $ashna_sso_field ); ?>-redirect" dir="ltr"><?php echo esc_html( $ashna_sso_redirect ); ?></code>
											<button type="button" class="ashna-sso-copy" data-copy="<?php echo esc_attr( $ashna_sso_redirect ); ?>" aria-label="کپی آدرس بازگشتی <?php echo esc_attr( $ashna_sso_provider['label'] ); ?>">
												<svg class="ashna-sso-copy-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
												<svg class="ashna-sso-copy-ok" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
											</button>
										</div>
										<p>
											<?php if ( $ashna_sso_is_google ) : ?>
												این را در <code>Authorized redirect URIs</code> همان Client اضافه کنید. آدرس باید کاراکتربه‌کاراکتر یکی باشد؛ <code>https</code> و <code>http</code>، <code>www</code> و اسلش آخر مهم‌اند.
											<?php else : ?>
												این را در <code>Web Login → Allowed URLs / Redirect URI</code> ثبت کنید. آدرس باید کاراکتربه‌کاراکتر یکی باشد و روی دامنهٔ HTTPS باشد.
											<?php endif; ?>
										</p>
									</div>

									<div class="ashna-field">
										<label for="<?php echo esc_attr( $ashna_sso_field ); ?>-id">شناسه کلاینت (Client ID)</label>
										<input
											id="<?php echo esc_attr( $ashna_sso_field ); ?>-id"
											type="text"
											name="ashna[sso_<?php echo esc_attr( $ashna_sso_id ); ?>_client_id]"
											value="<?php echo esc_attr( $ashna_sso_client ); ?>"
											dir="ltr"
											autocomplete="off"
											data-sso-field="client_id"
											aria-describedby="<?php echo esc_attr( $ashna_sso_field ); ?>-id-hint"
											placeholder="<?php echo $ashna_sso_is_google ? '1234567890-xxxxxxxx.apps.googleusercontent.com' : '8819388185'; ?>"
										/>
										<p class="ashna-sso-hint <?php echo isset( $ashna_sso_warnings['client_id'] ) ? 'is-warn' : ''; ?>" id="<?php echo esc_attr( $ashna_sso_field ); ?>-id-hint" data-sso-hint="client_id">
											<?php
											if ( isset( $ashna_sso_warnings['client_id'] ) ) {
												echo esc_html( $ashna_sso_warnings['client_id'] );
											} elseif ( $ashna_sso_is_google ) {
												echo 'از بخش Clients، همان Client نوع Web application.';
											} else {
												echo 'شناسهٔ عددی بات؛ همان عددی که در Web Login نشان داده می‌شود.';
											}
											?>
										</p>
									</div>

									<div class="ashna-field">
										<label for="<?php echo esc_attr( $ashna_sso_field ); ?>-secret">کلید محرمانه (Client Secret)</label>
										<div class="ashna-sso-secret">
											<input
												id="<?php echo esc_attr( $ashna_sso_field ); ?>-secret"
												class="<?php echo $ashna_sso_secret ? 'is-saved-secret' : ''; ?>"
												type="password"
												name="ashna[sso_<?php echo esc_attr( $ashna_sso_id ); ?>_client_secret]"
												value=""
												dir="ltr"
												autocomplete="new-password"
												data-sso-field="client_secret"
												aria-describedby="<?php echo esc_attr( $ashna_sso_field ); ?>-secret-hint"
												placeholder="<?php echo $ashna_sso_secret ? 'ذخیره شده — برای تغییر، مقدار جدید را وارد کنید' : ( $ashna_sso_is_google ? 'GOCSPX-…' : 'Web Login Client Secret' ); ?>"
											/>
											<button type="button" class="ashna-sso-eye" aria-label="نمایش یا پنهان‌کردن Secret" aria-pressed="false">
												<svg class="ashna-sso-eye-show" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
												<svg class="ashna-sso-eye-hide" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
											</button>
										</div>
										<p class="ashna-sso-hint <?php echo isset( $ashna_sso_warnings['client_secret'] ) ? 'is-warn' : ''; ?>" id="<?php echo esc_attr( $ashna_sso_field ); ?>-secret-hint" data-sso-hint="client_secret">
											<?php
											if ( isset( $ashna_sso_warnings['client_secret'] ) ) {
												echo esc_html( $ashna_sso_warnings['client_secret'] );
											} elseif ( $ashna_sso_secret ) {
												echo 'ذخیره شده و دیگر نمایش داده نمی‌شود؛ برای تغییر، مقدار جدید را وارد کنید.';
											} elseif ( $ashna_sso_is_google ) {
												echo 'همراه Client ID در همان پنجره؛ فقط یک‌بار نشان داده می‌شود.';
											} else {
												echo 'از Web Login؛ توکن بات نیست و شکل <code>12345:AA…</code> ندارد.';
											}
											?>
										</p>
									</div>

									<div class="ashna-sso-tools">
										<button type="button" class="ashna-btn-secondary ashna-sso-check" data-provider="<?php echo esc_attr( $ashna_sso_id ); ?>">
											<span class="ashna-sso-spinner" aria-hidden="true"></span>
											<span class="ashna-sso-check-label">بررسی اتصال</span>
										</button>
										<span class="ashna-sso-check-hint">با مقادیر ذخیره‌شده؛ چیزی به بیرون فرستاده نمی‌شود.</span>
									</div>
									<div class="ashna-sso-result" data-sso-result="<?php echo esc_attr( $ashna_sso_id ); ?>" aria-live="polite" hidden></div>

									<div class="ashna-sso-accordions">
										<details class="ashna-sso-help ashna-sso-scope-details">
											<summary>
												<span>اطلاعات دریافتی و اتصال به حساب</span>
												<svg class="ashna-sso-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
											</summary>
											<ul>
												<?php if ( $ashna_sso_is_google ) : ?>
													<li>ایمیل <strong>تأییدشده</strong>، نام، تصویر پروفایل و شناسهٔ ثابت گوگل</li>
													<li>ایمیل تأییدنشده پذیرفته نمی‌شود؛ شمارهٔ تلفن از گوگل گرفته نمی‌شود</li>
													<li>اگر ایمیل از قبل حساب داشته باشد به همان حساب وصل می‌شود</li>
												<?php else : ?>
													<li>شناسهٔ عددی تلگرام، نام و یوزرنیم</li>
													<li>شماره فقط با اجازهٔ کاربر و در صورت تأییدشده بودن دریافت می‌شود</li>
													<li>اگر شمارهٔ تأییدشده از قبل حساب داشته باشد به همان حساب وصل می‌شود</li>
												<?php endif; ?>
												<li>ورود اول حساب می‌سازد و رمز عبور هیچ‌وقت به آشنا نمی‌رسد.</li>
											</ul>
										</details>

										<details class="ashna-sso-help">
											<summary>
												<span>مشکلات رایج <?php echo esc_html( $ashna_sso_provider['label'] ); ?></span>
												<svg class="ashna-sso-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
											</summary>
											<ul>
												<?php if ( $ashna_sso_is_google ) : ?>
													<li><strong>redirect_uri_mismatch</strong> — آدرس ثبت‌شده با آدرس بالا یکی نیست: <code>http</code> به‌جای <code>https</code>، <code>www</code> داشتن یا نداشتن، یا اسلش آخر.</li>
													<li><strong>403: access_denied</strong> — اپ در حالت Testing است و ایمیل کاربر در <code>Test users</code> نیست؛ یا اپ را Publish کنید.</li>
													<li><strong>invalid_client</strong> — Secret عوض شده است؛ در Clients یک Secret جدید بسازید و اینجا ذخیره کنید.</li>
												<?php else : ?>
													<li><strong>invalid_client</strong> — Web Login در BotFather فعال نشده، یا به‌جای Client Secret توکن بات وارد شده است.</li>
													<li>بازگشت با <strong>#tgAuthResult</strong> — آدرس بازگشتی در <code>Web Login → Allowed URLs</code> ثبت نشده است.</li>
													<li>دکمهٔ ورود تلگرام کار نمی‌کند — آدرس سایت باید HTTPS باشد و دامنه با آدرس ثبت‌شده در BotFather یکی باشد.</li>
												<?php endif; ?>
											</ul>
										</details>
									</div>
								</div>
							</div>
							</div>
						</article>
					<?php endforeach; ?>
					</div>

					<div class="ashna-card ashna-sso-behavior-card">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-cyan">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
								</span>
								<div>
									<div class="ashna-title-with-help"><h2>رفتار دکمه‌ها</h2><button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: رفتار دکمه‌ها"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">این دو گزینه روی هر دو ارائه‌دهنده اثر می‌گذارند و جدا از تنظیمات کنسول هستند.</span></button></div>
									<p class="ashna-help-source" data-help-source="true">این دو گزینه روی هر دو ارائه‌دهنده اثر می‌گذارند و جدا از تنظیمات کنسول هستند.</p>
								</div>
							</div>
						</div>

						<div class="ashna-sso-switches">
							<div class="ashna-switch-row">
								<div class="ashna-switch-text">
									<strong>نمایش دکمه‌های ورود زیر فرم</strong>
									<p>در فرم کد یک‌بارمصرف، مودال و صفحهٔ مستقل.</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[sso_show_on_forms]" value="1" <?php checked( ! empty( $settings['sso_show_on_forms'] ), true ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>
							<div class="ashna-switch-row">
								<div class="ashna-switch-text">
									<strong>پیشنهاد ثبت شماره به حساب‌های بدون شماره</strong>
									<p>اگر کاربر با گوگل وارد شد و شماره ندارد، یک‌بار کارت «ثبت شماره» نشان داده می‌شود تا راه بازیابی حساب داشته باشد.</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[sso_ask_phone]" value="1" <?php checked( ! empty( $settings['sso_ask_phone'] ), true ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>
						</div>
					</div>
				</section>
