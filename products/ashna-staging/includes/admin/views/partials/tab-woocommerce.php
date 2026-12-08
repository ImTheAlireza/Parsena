<?php
/**
 * Admin Settings Partial: tab-woocommerce.php (Side-by-Side Bento Grid + Vector Icons)
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$detected_plugins  = Ashna_Integrations::detected();
$login_page_id     = absint( $settings['standalone_page_id'] );
$login_page_ok     = $login_page_id > 0 && 'publish' === get_post_status( $login_page_id );
$login_page_title  = $login_page_ok ? get_the_title( $login_page_id ) : '';
$login_redirect_on = ! empty( $settings['login_url_to_ashna'] );

$wc_surface_keys = array( 'wc_replace_myaccount', 'wc_checkout_otp_box', 'enable_global_modal', 'wp_login_integration' );
$wc_surface_on   = 0;
foreach ( $wc_surface_keys as $wc_skey ) {
	if ( ! empty( $settings[ $wc_skey ] ) ) {
		++$wc_surface_on;
	}
}

$wc_pill_wc_cls = ! empty( $wc_active ) ? 'is-green' : 'is-amber';
$wc_pill_wc_txt = ! empty( $wc_active ) ? 'ووکامرس فعال' : 'فقط هسته وردپرس';

$wc_pill_surf_cls = ( $wc_surface_on > 0 || ! empty( $settings['wc_checkout_inline_verify'] ) ) ? 'is-blue' : 'is-muted';
$wc_pill_surf_txt = sprintf( '%d از ۴ محل ورود فعال', $wc_surface_on ) . ( ! empty( $settings['wc_checkout_inline_verify'] ) ? ' + تایید سفارش' : '' );

if ( ! $login_redirect_on ) {
	$wc_pill_page_cls = 'is-muted';
	$wc_pill_page_txt = 'هدایت لینک‌ها: غیرفعال';
} elseif ( $login_page_ok ) {
	$wc_pill_page_cls = 'is-green';
	$wc_pill_page_txt = 'برگه ورود: ' . ( '' !== $login_page_title ? $login_page_title : '#' . $login_page_id );
} else {
	$wc_pill_page_cls = 'is-amber';
	$wc_pill_page_txt = 'برگه ورود: انتخاب‌نشده';
}

$wc_eco_names = array();
if ( ! empty( $elementor_active ) ) {
	$wc_eco_names[] = 'المنتور';
}
foreach ( array( 'dokan', 'um', 'pmpro', 'memberpress', 'wcm', 'tutor', 'learndash', 'wcfm' ) as $eco_key ) {
	if ( ! empty( $detected_plugins[ $eco_key ]['active'] ) ) {
		$wc_eco_names[] = $detected_plugins[ $eco_key ]['name'];
	}
}
$wc_eco_count    = count( $wc_eco_names );
$wc_pill_eco_cls = $wc_eco_count > 0 ? 'is-purple' : 'is-muted';
$wc_pill_eco_txt = $wc_eco_count > 0 ? sprintf( 'افزونه‌های جانبی: %d فعال', $wc_eco_count ) : 'افزونه جانبی: ندارد';

$global_modal_on   = ! empty( $settings['enable_global_modal'] );
$wc_notice_mode    = '';
$wc_notice_html    = '';
$wc_notice_jump    = false;
if ( $login_redirect_on && ! $login_page_ok ) {
	$wc_notice_mode = 'missing_page';
	$wc_notice_html = 'گزینهٔ <strong>هدایت همه‌ی لینک‌های ورود</strong> فعال است، اما هنوز «برگه ورود تمام‌صفحه» انتخاب نشده؛ تا زمان انتخاب برگه در بخش «قالب تمام‌صفحه اختصاصی» تب «طراحی ظاهر فرم»، لینک‌ها به <code dir="ltr">wp-login.php</code> می‌روند.';
	$wc_notice_jump = true;
} elseif ( ! $global_modal_on ) {
	$wc_notice_mode = 'global_modal_off';
	$wc_notice_html = '<strong>مودال پاپ‌آپ سراسری</strong> خاموش است؛ دکمه‌های عمومی قالب با کلاس <code dir="ltr">.ashna-open-modal</code> یا لینک <code dir="ltr">#ashna-login-modal</code> باز نمی‌شوند (شورت‌کد <code dir="ltr">[ashna_otp_button]</code> و ویجت دکمه المنتور همچنان کار می‌کنند).';
}
?>
				<section class="ashna-panel" id="ashna-tab-woocommerce" data-wc-active="<?php echo ! empty( $wc_active ) ? '1' : '0'; ?>" data-login-page-ok="<?php echo $login_page_ok ? '1' : '0'; ?>" data-login-page-title="<?php echo esc_attr( $login_page_title ); ?>">
					<!-- Compact Header & Live Integration Summary -->
					<header class="ashna-wc-header" data-page-hero="woocommerce">
						<div class="ashna-wc-header-copy">
							<div class="ashna-title-with-help">
								<h2>ووکامرس و یکپارچگی‌ها</h2>
								<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: ووکامرس و یکپارچگی‌ها">
									<svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg>
									<span class="ashna-help-bubble" role="tooltip">اتصال خودکار فرم‌های ووکامرس، صفحه ورود وردپرس، هدایت لینک‌های ورود، ریدایرکت نقش‌ها، دکان، افزونه‌های عضویت، المنتور و شورت‌کدها.</span>
								</button>
							</div>
							<p class="ashna-wc-subtitle">اتصال خودکار فرم‌های ورود، ریدایرکت نقش‌ها و صفحه‌سازها</p>
						</div>
						<div class="ashna-wc-summary-pills" aria-label="خلاصه وضعیت یکپارچگی‌ها">
							<span class="ashna-wc-pill <?php echo esc_attr( $wc_pill_wc_cls ); ?>" id="ashna-wc-pill-wc"><?php echo esc_html( $wc_pill_wc_txt ); ?></span>
							<span class="ashna-wc-pill <?php echo esc_attr( $wc_pill_surf_cls ); ?>" id="ashna-wc-pill-surface"><?php echo esc_html( $wc_pill_surf_txt ); ?></span>
							<span class="ashna-wc-pill <?php echo esc_attr( $wc_pill_page_cls ); ?>" id="ashna-wc-pill-loginpage"><?php echo esc_html( $wc_pill_page_txt ); ?></span>
							<span class="ashna-wc-pill <?php echo esc_attr( $wc_pill_eco_cls ); ?>" id="ashna-wc-pill-ecosystem" title="<?php echo esc_attr( implode( '، ', $wc_eco_names ) ); ?>"><?php echo esc_html( $wc_pill_eco_txt ); ?></span>
						</div>
					</header>

					<div class="ashna-wc-notice" id="ashna-wc-notice" data-notice-mode="<?php echo esc_attr( $wc_notice_mode ); ?>"<?php echo '' === $wc_notice_mode ? ' hidden' : ''; ?>>
						<div class="ashna-wc-notice-copy">
							<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
							<span id="ashna-wc-notice-text"><?php echo wp_kses( $wc_notice_html, array( 'strong' => array(), 'code' => array( 'dir' => array() ) ) ); ?></span>
						</div>
						<button type="button" class="ashna-btn-secondary" id="ashna-wc-notice-jump" data-ashna-jump-tab="appearance_studio" data-ashna-jump-target="standalone_page_id"<?php echo $wc_notice_jump ? '' : ' hidden'; ?>>انتخاب برگه ورود</button>
					</div>
					<!-- TOP BENTO ROW: WooCommerce & WP Integration (Col 6) + One login page (Col 6) -->
					<div class="ashna-bento-row">
						<!-- Box 1: WooCommerce & WP Core Integration -->
						<div class="ashna-card ashna-col-6" id="ashna-wc-core-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-purple">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
									</span>
									<div>
										<h2>یکپارچگی با ووکامرس و وردپرس</h2>
										<p>جایگزینی خودکار فرم‌های پیش‌فرض با فرم OTP</p>
									</div>
								</div>
								<span class="ashna-pill <?php echo ! empty( $wc_active ) ? 'is-ok' : 'is-warn'; ?>">
									<?php echo ! empty( $wc_active ) ? 'ووکامرس فعال' : 'هسته وردپرس'; ?>
								</span>
							</div>

							<div class="ashna-wc-switches-stack">
								<div class="ashna-switch-row<?php echo empty( $wc_active ) ? ' is-needs-plugin' : ''; ?>">
									<div class="ashna-switch-text">
										<strong>جایگزینی فرم حساب کاربری ووکامرس (My Account)<?php echo empty( $wc_active ) ? ' <span class="ashna-wc-dep-badge">نیازمند ووکامرس</span>' : ''; ?></strong>
										<p>فرم ورود و عضویت پیش‌فرض ووکامرس با فرم OTP جایگزین شود.</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[wc_replace_myaccount]" value="1" <?php checked( $settings['wc_replace_myaccount'], 1 ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>

								<div class="ashna-switch-row<?php echo empty( $wc_active ) ? ' is-needs-plugin' : ''; ?>">
									<div class="ashna-switch-text">
										<strong>نوار ورود سریع در تسویه‌حساب (Checkout)<?php echo empty( $wc_active ) ? ' <span class="ashna-wc-dep-badge">نیازمند ووکامرس</span>' : ''; ?></strong>
										<p>جایگزین باکس ورود بالای تسویه‌حساب؛ بدون رفرش صفحه با کد تایید وارد و فیلدهای آدرس خودکار پر می‌شوند.</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[wc_checkout_otp_box]" value="1" <?php checked( $settings['wc_checkout_otp_box'], 1 ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>

								<div class="ashna-switch-row<?php echo empty( $wc_active ) ? ' is-needs-plugin' : ''; ?>">
									<div class="ashna-switch-text">
										<strong>تایید اجباری موبایل هنگام «ثبت سفارش» (Inline Checkout Gate)<?php echo empty( $wc_active ) ? ' <span class="ashna-wc-dep-badge">نیازمند ووکامرس</span>' : ''; ?></strong>
										<p>مهمان‌ها با زدن دکمه «ثبت سفارش» در همان صفحه شماره را تایید می‌کنند و سفارش بلافاصله تکمیل می‌شود.</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[wc_checkout_inline_verify]" value="1" <?php checked( ! empty( $settings['wc_checkout_inline_verify'] ), true ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>

								<div class="ashna-switch-row">
									<div class="ashna-switch-text">
										<strong>مودال پاپ‌آپ سراسری (Global Modal)</strong>
										<p>بارگذاری پنجره پاپ‌آپ ورود در فوتر برای دکمه‌های قالب، شورت‌کد و المنتور.</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[enable_global_modal]" value="1" <?php checked( $settings['enable_global_modal'], 1 ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>

								<div class="ashna-switch-row">
									<div class="ashna-switch-text">
										<strong>جایگزینی کامل صفحه ورود وردپرس (wp-login.php)<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: جایگزینی کامل صفحه ورود وردپرس (wp-login.php)"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">حذف فرم قدیمی وردپرس در wp-login.php و نمایش صفحه اختصاصی آشنا. مدیران سایت در این صفحه همیشه می‌توانند با رمز عبور وارد شوند. اگر به هر دلیل وارد نشدید، افزودن define( 'ASHNA_DISABLE_LOGIN_TAKEOVER', true ); به wp-config.php صفحه ورود کلاسیک را برمی‌گرداند.</span></button></strong>
										<p>نمایش صفحه اختصاصی آشنا در <code dir="ltr">wp-login.php</code> (مدیران همچنان امکان ورود با رمز دارند).</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[wp_login_integration]" value="1" <?php checked( $settings['wp_login_integration'], 1 ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>
							</div>
						</div>

						<!-- Box 2: One login page + membership login forms -->
						<div class="ashna-card ashna-col-6" id="ashna-login-page-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-blue">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
									</span>
									<div>
										<h2>یک صفحه‌ی ورود برای همه‌ی افزونه‌ها</h2>
										<p>لینک‌های «ورود» قالب، دیدگاه‌ها و افزونه‌های عضویت به فرم آشنا برسند</p>
									</div>
								</div>
								<span class="ashna-pill <?php echo $login_page_ok ? 'is-ok' : 'is-warn'; ?>" id="ashna-wc-loginpage-card-pill"><?php echo $login_page_ok ? 'صفحه‌ی ورود فعال' : 'بدون صفحه‌ی ورود'; ?></span>
							</div>

							<div class="ashna-wc-switches-stack">
								<div class="ashna-switch-row">
									<div class="ashna-switch-text">
										<strong>هدایت همه‌ی لینک‌های ورود و ثبت‌نام به صفحه‌ی آشنا<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: هدایت همه‌ی لینک‌های ورود و ثبت‌نام به صفحه‌ی آشنا"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">wp_login_url() ، لینک ورود Paid Memberships Pro و صفحه‌ی ورود پیشخوان فروشنده‌ی دکان. پیشخوان وردپرس همان wp-login.php را نگه می‌دارد.</span></button></strong>
										<p>هدایت <code dir="ltr">wp_login_url()</code>، لینک ورود PMPro و پیشخوان فروشنده‌ی دکان (جز پیشخوان وردپرس).</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[login_url_to_ashna]" value="1" <?php checked( ! empty( $settings['login_url_to_ashna'] ), true ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>
								<div class="ashna-switch-row">
									<div class="ashna-switch-text">
										<strong>فرم آشنا به‌جای فرم ورود افزونه‌های عضویت<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: فرم آشنا به‌جای فرم ورود افزونه‌های عضویت"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">شورت‌کدهای [pmpro_login] ، [mepr-login-form] و فرم‌های ورود Ultimate Member برای مهمان‌ها فرم کد یکبارمصرف نشان می‌دهند.</span></button></strong>
										<p>جایگزینی خودکار فرم‌های ورود PMPro، MemberPress و Ultimate Member برای مهمان‌ها.</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[replace_member_forms]" value="1" <?php checked( ! empty( $settings['replace_member_forms'] ), true ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>
							</div>

							<div class="ashna-info-note ashna-wc-note-flex<?php echo $login_page_ok ? '' : ' is-warning'; ?>" id="ashna-wc-loginpage-note">
								<span id="ashna-wc-loginpage-note-text">
									<?php if ( $login_page_ok ) : ?>
										صفحه‌ی ورود: <a href="<?php echo esc_url( get_permalink( $login_page_id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( '' !== $login_page_title ? $login_page_title : '#' . $login_page_id ); ?></a>
									<?php else : ?>
										برای هدایت لینک‌ها، از دکمهٔ مقابل استفاده کنید تا در بخش «۲. استایل پاپ‌آپ و قالب تمام‌صفحه» تب طراحی ظاهر، یک برگه انتخاب کنید؛ تا آن موقع لینک‌ها به <code dir="ltr">wp-login.php</code> می‌روند.
									<?php endif; ?>
								</span>
								<button type="button" class="ashna-btn-secondary ashna-wc-note-btn" data-ashna-jump-tab="appearance_studio" data-ashna-jump-target="standalone_page_id"><?php echo $login_page_ok ? 'تغییر برگه' : 'انتخاب برگه'; ?></button>
							</div>
						</div>
					</div>

					<!-- MIDDLE BENTO ROW: Dokan (Col 6) + Membership plugins (Col 6) -->
					<div class="ashna-bento-row">
						<div class="ashna-card ashna-col-6<?php echo empty( $detected_plugins['dokan']['active'] ) ? ' is-plugin-inactive' : ''; ?>" id="ashna-dokan-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-amber">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l1.5-5h15L21 9"/><path d="M4 9v11h16V9"/><path d="M3 9h18"/><path d="M9 20v-6h6v6"/></svg>
									</span>
									<div>
										<h2>دکان (Dokan) — فروشگاه چندفروشنده</h2>
										<p>ورود و ثبت‌نام فروشنده‌ها با کد یکبارمصرف</p>
									</div>
								</div>
								<span class="ashna-pill <?php echo $detected_plugins['dokan']['active'] ? 'is-ok' : 'is-muted'; ?>"><?php echo $detected_plugins['dokan']['active'] ? 'دکان فعال است' : 'دکان نصب نیست'; ?></span>
							</div>

							<div class="ashna-switch-row">
								<div class="ashna-switch-text">
									<strong>ثبت‌نام فروشنده در فرم کد یکبارمصرف<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: ثبت‌نام فروشنده در فرم کد یکبارمصرف"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">کاربر جدید «فروشنده هستم» را انتخاب می‌کند و نام فروشگاه و آدرس آن را وارد می‌کند. موبایل تأییدشده، شماره‌ی فروشگاه می‌شود و خود دکان فروشنده را می‌سازد.</span></button></strong>
									<p>کاربر جدید با انتخاب «فروشنده هستم» فروشگاهش را همراه با تأیید موبایل می‌سازد.</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[dokan_vendor_signup]" value="1" <?php checked( ! empty( $settings['dokan_vendor_signup'] ), true ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>

							<ul class="ashna-check-list">
								<li>فروشنده بعد از ورود به <strong>پیشخوان فروشندگی</strong> می‌رود و بعد از ثبت‌نام به <strong>راه‌اندازی فروشگاه</strong> (همان فیلترهای خود دکان).</li>
								<li>تنظیم «فعال‌سازی خودکار فروش» و ایمیل‌های فروشنده‌ی جدید دکان رعایت می‌شود.</li>
								<li>فروشنده‌ای که موبایلش فقط در پروفایل فروشگاه ثبت شده هم با همان شماره وارد می‌شود.</li>
								<li class="ashna-wc-dokan-shortcode-li">
									<span>صفحه‌ی جداگانه‌ی ثبت‌نام فروشنده:</span>
									<code dir="ltr">[ashna_otp_login vendor="yes"]</code>
									<button type="button" class="ashna-copy-btn is-compact" data-copy='[ashna_otp_login vendor="yes"]'>کپی</button>
								</li>
							</ul>
						</div>

						<?php
						$wc_member_items = array(
							array(
								'active' => ! empty( $detected_plugins['um']['active'] ),
								'title'  => 'Ultimate Member',
								'desc'   => 'رعایت وضعیت تأیید حساب، نقش پیش‌فرض و ریدایرکت صفحه‌ی ورود UM.',
							),
							array(
								'active' => ! empty( $detected_plugins['pmpro']['active'] ),
								'title'  => 'Paid Memberships Pro',
								'desc'   => 'هدایت عضو و غیرعضو با <code dir="ltr">login_redirect</code> و جایگزینی فرم ورود PMPro.',
							),
							array(
								'active' => ! empty( $detected_plugins['memberpress']['active'] ),
								'title'  => 'MemberPress',
								'desc'   => 'جایگزینی شورت‌کد <code dir="ltr">[mepr-login-form]</code> و شناسایی دسترسی از نشست وردپرس.',
							),
							array(
								'active' => ! empty( $detected_plugins['wcm']['active'] ),
								'title'  => 'WooCommerce Memberships',
								'desc'   => 'ورود یکپارچه از حساب کاربری ووکامرس با رعایت <code dir="ltr">woocommerce_login_redirect</code>.',
							),
						);
						$wc_member_active_count = 0;
						foreach ( $wc_member_items as $m_item ) {
							if ( $m_item['active'] ) {
								++$wc_member_active_count;
							}
						}
						?>
						<div class="ashna-card ashna-col-6" id="ashna-membership-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-purple">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
									</span>
									<div>
										<h2>افزونه‌های عضویت ویژه</h2>
										<p>نشست استاندارد وردپرس؛ سطح عضویت و نقش بلافاصله شناخته می‌شود</p>
									</div>
								</div>
								<span class="ashna-pill <?php echo $wc_member_active_count > 0 ? 'is-ok' : 'is-muted'; ?>">
									<?php echo $wc_member_active_count > 0 ? esc_html( sprintf( '%d از ۴ فعال', $wc_member_active_count ) ) : 'هیچ‌کدام نصب نیست'; ?>
								</span>
							</div>

							<div class="ashna-wc-member-list">
								<?php foreach ( $wc_member_items as $m_item ) : ?>
									<div class="ashna-wc-member-item<?php echo $m_item['active'] ? ' is-active' : ''; ?>">
										<div class="ashna-wc-member-head">
											<strong dir="ltr"><?php echo esc_html( $m_item['title'] ); ?></strong>
											<span class="ashna-pill <?php echo $m_item['active'] ? 'is-ok' : 'is-muted'; ?>"><?php echo $m_item['active'] ? 'فعال' : 'نصب نیست'; ?></span>
										</div>
										<p><?php echo wp_kses( $m_item['desc'], array( 'code' => array( 'dir' => array() ) ) ); ?></p>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>

					<!-- LMS & WCFM BENTO ROW: TutorLMS / LearnDash (Col 6) + WCFM Marketplace (Col 6) -->
					<?php
					$tutor_active     = ! empty( $detected_plugins['tutor']['active'] );
					$learndash_active = ! empty( $detected_plugins['learndash']['active'] );
					$lms_any_active   = $tutor_active || $learndash_active;
					$wcfm_active      = ! empty( $detected_plugins['wcfm']['active'] );
					?>
					<div class="ashna-bento-row">
						<!-- Box: Tutor LMS & LearnDash Integration -->
						<div class="ashna-card ashna-col-6<?php echo ! $lms_any_active ? ' is-plugin-inactive' : ''; ?>" id="ashna-lms-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-blue">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
									</span>
									<div>
										<h2>افزونه‌های آموزشی (Tutor LMS و LearnDash)</h2>
										<p>ورود سریع دانشجویان در صفحات دوره و همگام‌سازی موبایل</p>
									</div>
								</div>
								<span class="ashna-pill <?php echo $lms_any_active ? 'is-ok' : 'is-muted'; ?>">
									<?php
									if ( $tutor_active && $learndash_active ) {
										echo 'هر دو فعال';
									} elseif ( $tutor_active ) {
										echo 'Tutor LMS فعال';
									} elseif ( $learndash_active ) {
										echo 'LearnDash فعال';
									} else {
										echo 'نصب نیست';
									}
									?>
								</span>
							</div>

							<div class="ashna-switch-row">
								<div class="ashna-switch-text">
									<strong>اتصال یکپارچه ورود OTP و موبایل برای LMS</strong>
									<p>جایگزینی فرم/مودال ورود در صفحات دوره و همگام‌سازی شماره با پروفایل دانشجو.</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[lms_otp_integration]" value="1" <?php checked( ! empty( $settings['lms_otp_integration'] ), true ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>

							<div class="ashna-wc-member-list ashna-lms-status-grid">
								<div class="ashna-wc-member-item<?php echo $tutor_active ? ' is-active' : ''; ?>">
									<div class="ashna-wc-member-head">
										<strong dir="ltr">Tutor LMS</strong>
										<span class="ashna-pill <?php echo $tutor_active ? 'is-ok' : 'is-muted'; ?>"><?php echo $tutor_active ? 'فعال' : 'نصب نیست'; ?></span>
									</div>
									<p>جایگزینی فرم ورود دوره و <code dir="ltr">[tutor_dashboard]</code> + همگام‌سازی متای <code dir="ltr">phone_number</code> و هدایت به پنل دانشجو.</p>
								</div>
								<div class="ashna-wc-member-item<?php echo $learndash_active ? ' is-active' : ''; ?>">
									<div class="ashna-wc-member-head">
										<strong dir="ltr">LearnDash LMS</strong>
										<span class="ashna-pill <?php echo $learndash_active ? 'is-ok' : 'is-muted'; ?>"><?php echo $learndash_active ? 'فعال' : 'نصب نیست'; ?></span>
									</div>
									<p>جایگزینی <code dir="ltr">[learndash_login]</code> و مودال ورود دوره + همگام‌سازی متای <code dir="ltr">ld_phone</code> با ماندن در صفحه دوره.</p>
								</div>
							</div>
						</div>

						<!-- Box: WCFM Marketplace Integration -->
						<div class="ashna-card ashna-col-6<?php echo ! $wcfm_active ? ' is-plugin-inactive' : ''; ?>" id="ashna-wcfm-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-amber">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
									</span>
									<div>
										<h2>فروشندگان WCFM (WCFM Marketplace)</h2>
										<p>ورود با موبایل در پنل فروشندگی و همگام‌سازی تلفن فروشگاه</p>
									</div>
								</div>
								<span class="ashna-pill <?php echo $wcfm_active ? 'is-ok' : 'is-muted'; ?>"><?php echo $wcfm_active ? 'WCFM فعال است' : 'WCFM نصب نیست'; ?></span>
							</div>

							<div class="ashna-switch-row">
								<div class="ashna-switch-text">
									<strong>اتصال پنل فروشندگان و تلفن فروشگاه WCFM</strong>
									<p>جایگزینی فرم مهمان در پیشخوان WCFM و همگام‌سازی خودکار <code dir="ltr">store_phone</code>.</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[wcfm_integration]" value="1" <?php checked( ! empty( $settings['wcfm_integration'] ), true ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>

							<ul class="ashna-check-list">
								<li>جایگزینی خودکار شورت‌کد مهمان <code dir="ltr">[wc_frontend_manager]</code> با فرم ورود یکبارمصرف آشنا.</li>
								<li>شناسایی و ورود فروشندگان قدیمی از روی <code dir="ltr">store_phone</code> و تنظیمات فروشگاه <code dir="ltr">wcfmmp_profile_settings</code>.</li>
								<li>هدایت خودکار نقش فروشنده (<code dir="ltr">wcfm_vendor</code>) به داشبورد WCFM بعد از ورود موفق.</li>
							</ul>
						</div>
					</div>

					<!-- Role-based destinations after sign-in -->
					<?php
					$role_map            = is_array( $settings['role_redirects'] ) ? $settings['role_redirects'] : array();
					$wc_roles_list       = wp_roles()->get_names();
					$wc_role_configured  = 0;
					foreach ( $wc_roles_list as $r_k => $r_n ) {
						$r_val = 'administrator' === $r_k ? (string) $settings['admin_redirect_url'] : ( isset( $role_map[ $r_k ] ) ? (string) $role_map[ $r_k ] : '' );
						if ( '' !== trim( $r_val ) ) {
							++$wc_role_configured;
						}
					}
					?>
					<div class="ashna-card ashna-wc-role-card" id="ashna-role-redirect-card">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-cyan">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
								</span>
								<div>
									<div class="ashna-title-with-help"><h2>مسیر بعد از ورود بر اساس نقش کاربر</h2><button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: مسیر بعد از ورود بر اساس نقش کاربر"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">خالی یعنی تنظیم کلی «پس از ورود، کاربر به کجا برود؟» (و فیلترهای افزونه‌ها) اعمال شود</span></button></div>
									<p>تعیین مقصد اختصاصی هر نقش؛ فیلد خالی از تنظیم کلی ورود تبعیت می‌کند</p>
								</div>
							</div>
							<span class="ashna-pill <?php echo $wc_role_configured > 0 ? 'is-ok' : 'is-muted'; ?>" id="ashna-wc-role-count">
								<?php echo $wc_role_configured > 0 ? esc_html( sprintf( '%d نقش تنظیم شده', $wc_role_configured ) ) : 'همه پیش‌فرض'; ?>
							</span>
						</div>
						<div class="ashna-wc-roles-grid">
							<?php
							foreach ( $wc_roles_list as $role_key => $role_name ) :
								$is_admin_role = 'administrator' === $role_key;
								$role_val      = $is_admin_role ? (string) $settings['admin_redirect_url'] : ( isset( $role_map[ $role_key ] ) ? (string) $role_map[ $role_key ] : '' );
								$has_role_val  = '' !== trim( $role_val );
								?>
								<div class="ashna-field ashna-wc-role-field<?php echo $has_role_val ? ' has-value' : ''; ?>">
									<label for="ashna-role-redirect-<?php echo esc_attr( $role_key ); ?>">
										<span class="ashna-wc-role-name"><?php echo esc_html( translate_user_role( $role_name ) ); ?></span>
										<code class="ashna-wc-role-key" dir="ltr"><?php echo esc_html( $role_key ); ?></code>
									</label>
									<input type="text" id="ashna-role-redirect-<?php echo esc_attr( $role_key ); ?>" name="<?php echo esc_attr( $is_admin_role ? 'ashna[admin_redirect_url]' : 'ashna[role_redirects][' . $role_key . ']' ); ?>" value="<?php echo esc_attr( $role_val ); ?>" dir="ltr" placeholder="/my-account یا https://..." />
								</div>
							<?php endforeach; ?>
						</div>
						<div class="ashna-info-note ashna-wc-role-hint">
							<span>فقط مسیرهای داخلی سایت (مثل <code dir="ltr">/panel</code> یا لینک کامل دامنه) پذیرفته می‌شوند؛ در تسویه‌حساب خریدار همیشه در همان صفحه می‌ماند.</span>
						</div>
					</div>

					<!-- BOTTOM BENTO ROW: Elementor Native Widgets (Col 5) + Ready-to-Copy Shortcodes (Col 7) -->
					<div class="ashna-bento-row ashna-wc-bottom-row">
						<!-- Elementor Native Widgets Showcase -->
						<div class="ashna-card ashna-wc-el-card" id="ashna-elementor-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-blue">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
									</span>
									<div>
										<h2>ویجت‌های اختصاصی المنتور</h2>
										<p>طراحی Drag &amp; Drop فرم ورود و دکمه مودال</p>
									</div>
								</div>
								<span class="ashna-pill <?php echo ! empty( $elementor_active ) ? 'is-ok' : 'is-info'; ?>">
									<?php echo ! empty( $elementor_active ) ? 'المنتور فعال است' : 'پشتیبانی کامل'; ?>
								</span>
							</div>

							<div class="ashna-wc-el-list">
								<div class="ashna-el-widget-card">
									<div class="ashna-el-widget-icon">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
									</div>
									<div class="ashna-el-widget-body">
										<div class="ashna-el-widget-title-row">
											<strong>۱. ویجت «فرم ورود و ثبت‌نام یکبارمصرف (آشنا)»<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: ۱. ویجت «فرم ورود و ثبت‌نام یکبارمصرف (آشنا)»"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">نمایش کارت کامل ورود و ثبت‌نام در هر برگه یا پاپ‌آپ المنتوری با قابلیت سفارشی‌سازی عنوان، رنگ برند، گردی گوشه‌ها و پیش‌نمایش زنده در ویرایشگر.</span></button></strong>
											<span class="ashna-pill is-info">کارت کامل</span>
										</div>
										<p>کارت کامل ورود در برگه یا پاپ‌آپ المنتور با سفارشی‌سازی رنگ و عنوان.</p>
									</div>
								</div>

								<div class="ashna-el-widget-card">
									<div class="ashna-el-widget-icon is-purple">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 12h6"/><path d="M12 9v6"/></svg>
									</div>
									<div class="ashna-el-widget-body">
										<div class="ashna-el-widget-title-row">
											<strong>۲. ویجت «دکمه پاپ‌آپ ورود سریع (آشنا)»<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: ۲. ویجت «دکمه پاپ‌آپ ورود سریع (آشنا)»"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">دکمه هوشمند برای هدر سایت: برای مهمانان مودال پاپ‌آپ ورود را باز می‌کند و برای کاربران واردشده نام کاربر یا لینک «حساب کاربری» را نمایش می‌دهد.</span></button></strong>
											<span class="ashna-pill is-info">ویژه هدرساز</span>
										</div>
										<p>دکمه هوشمند هدرساز: مودال ورود برای مهمانان و نام کاربر برای اعضا.</p>
									</div>
								</div>
							</div>
						</div>

						<!-- Ready-to-Copy Shortcodes & CSS Classes -->
						<div class="ashna-card ashna-wc-shortcodes-card" id="ashna-shortcodes-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-cyan">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
									</span>
									<div>
										<h2>شورت‌کدها و کلاس‌های آماده</h2>
										<p>برای استفاده در برگه‌های گوتنبرگ، ابزارک‌ها یا منوی هدر قالب</p>
									</div>
								</div>
								<span class="ashna-pill is-muted">کپی یک‌کلیکی</span>
							</div>
							<div class="ashna-copy-cards-grid">
								<div class="ashna-copy-card">
									<strong>فرم کامل ورود و ثبت‌نام در برگه</strong>
									<div class="ashna-wc-copy-row">
										<code dir="ltr" title="[ashna_otp_login]">[ashna_otp_login]</code>
										<button type="button" class="ashna-copy-btn" data-copy="[ashna_otp_login]" aria-label="کپی شورت‌کد فرم کامل ورود">کپی</button>
									</div>
								</div>

								<div class="ashna-copy-card">
									<strong>دکمه بازکننده مودال پاپ‌آپ (مناسب هدر)</strong>
									<div class="ashna-wc-copy-row">
										<code dir="ltr" title='[ashna_otp_button text="ورود / عضویت"]'>[ashna_otp_button text="ورود / عضویت"]</code>
										<button type="button" class="ashna-copy-btn" data-copy='[ashna_otp_button text="ورود / عضویت"]' aria-label="کپی شورت‌کد دکمه مودال">کپی</button>
									</div>
								</div>

								<div class="ashna-copy-card">
									<strong>صفحه‌ی ثبت‌نام فروشنده‌ی دکان با کد یکبارمصرف</strong>
									<div class="ashna-wc-copy-row">
										<code dir="ltr" title='[ashna_otp_login vendor="yes"]'>[ashna_otp_login vendor="yes"]</code>
										<button type="button" class="ashna-copy-btn" data-copy='[ashna_otp_login vendor="yes"]' aria-label="کپی شورت‌کد ثبت‌نام فروشنده دکان">کپی</button>
									</div>
								</div>

								<div class="ashna-copy-card">
									<strong>کلاس CSS بازکننده پاپ‌آپ روی هر دکمه دلخواه</strong>
									<div class="ashna-wc-copy-row">
										<code dir="ltr" title="ashna-open-modal">ashna-open-modal</code>
										<button type="button" class="ashna-copy-btn" data-copy="ashna-open-modal" aria-label="کپی کلاس CSS بازکننده پاپ‌آپ">کپی</button>
									</div>
								</div>
							</div>
						</div>
					</div>
				</section>
