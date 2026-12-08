<?php
/**
 * Admin Settings Partial: tab-auth-flow.php (Real Bale Logo + Subtle Glow, Passkey Biometric Login & Human Copy)
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Crisp SVG Icons & Authentic Official Bale Messenger Logo with Subtle Glow
$svg_phone       = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>';
$svg_email       = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>';
$svg_sms         = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8"/><path d="M8 13h5"/></svg>';
$svg_bale_real   = Ashna_Helper::get_bale_logo_svg( 22 );
$svg_arrow       = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>';
$svg_check       = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
$svg_fingerprint = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12C2 6.5 6.5 2 12 2a10 10 0 0 1 8 4"/><path d="M5 19.5C5.5 18 6 15 6 12c0-.7.12-1.37.34-2"/><path d="M17.29 21.02c.12-.6.43-2.3.5-3.02"/><path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4"/><path d="M8.65 22c.21-.66.45-1.32.57-2"/><path d="M14 13.12c0 2.38 0 6.38-1 8.88"/><path d="M21.8 16c.2-2 .131-5.354 0-6"/><path d="M9 6.8a6 6 0 0 1 9 5.2c0 .47 0 1.17-.02 2"/></svg>';
$svg_messenger   = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/><path d="M8 11h.01M12 11h.01M16 11h.01"/></svg>';
$svg_telegram    = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>';
$svg_whatsapp    = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>';
$svg_faceid      = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>';

$af_login_labels = array(
	'phone_and_email' => 'موبایل یا ایمیل',
	'phone_only'      => 'فقط موبایل',
	'email_only'      => 'فقط ایمیل',
);
$af_channel_labels = array(
	'sms_fallback_bale'      => 'پیامک ← بله',
	'bale_fallback_sms'      => 'بله ← پیامک',
	'sms'                    => 'فقط پیامک',
	'bale'                   => 'فقط بله',
	'both'                   => 'پیامک + بله همزمان',
	'messenger_fallback_sms' => 'پیام‌رسان ← پیامک',
	'messenger'              => 'فقط پیام‌رسان‌ها',
	'intl_fallback_sms'      => 'تلگرام/واتساپ ← پیامک',
	'intl'                   => 'فقط تلگرام/واتساپ',
);
$af_cur_login_mode = isset( $settings['login_mode'] ) ? $settings['login_mode'] : 'phone_and_email';
$af_cur_channel    = isset( $settings['mobile_delivery_channel'] ) ? $settings['mobile_delivery_channel'] : 'sms_fallback_bale';
$af_cur_login_lbl  = isset( $af_login_labels[ $af_cur_login_mode ] ) ? $af_login_labels[ $af_cur_login_mode ] : $af_cur_login_mode;
$af_cur_chan_lbl   = isset( $af_channel_labels[ $af_cur_channel ] ) ? $af_channel_labels[ $af_cur_channel ] : $af_cur_channel;
$af_passkey_on     = ! empty( $settings['enable_passkey'] );
$af_smart_on       = ! empty( $settings['smart_routing_enabled'] );
$af_smart_active   = $af_smart_on && ( 'phone_and_email' === $af_cur_login_mode );
$af_smart_foreign  = isset( $settings['smart_route_foreign_mode'] ) ? (string) $settings['smart_route_foreign_mode'] : 'auto_intl_then_email';
$af_smart_fail     = isset( $settings['smart_route_sms_fail_mode'] ) ? (string) $settings['smart_route_sms_fail_mode'] : 'messenger_then_email';
$af_smart_thresh   = isset( $settings['smart_route_unverified_threshold'] ) ? absint( $settings['smart_route_unverified_threshold'] ) : 2;
$af_smart_hours    = isset( $settings['smart_route_lookback_hours'] ) ? max( 1, absint( $settings['smart_route_lookback_hours'] ) ) : 24;
$af_smart_step2_s  = isset( $settings['smart_route_step2_helper_sec'] ) ? absint( $settings['smart_route_step2_helper_sec'] ) : 25;
$af_intl_ready     = Ashna_Gateway_Manager::has_ready_messenger( 'intl' );
$af_all_msgr_ready = Ashna_Gateway_Manager::has_ready_messenger( 'all' );
?>
				<section class="ashna-panel" id="ashna-tab-auth_flow">
					<!-- Compact Header & Live Route Summary -->
					<header class="ashna-af-header" data-page-hero="auth_flow">
						<div class="ashna-af-header-copy">
							<h2>روش و مسیر ورود</h2>
							<p class="ashna-af-subtitle">نحوه شناسایی کاربر، کانال ارسال کد تایید، ورود بیومتریک و مقصد پس از ورود را تنظیم کنید.</p>
						</div>
						<div class="ashna-af-summary-pills" aria-label="خلاصه مسیر فعال">
							<span class="ashna-af-pill is-blue" id="ashna-af-pill-mode">ورودی: <?php echo esc_html( $af_cur_login_lbl ); ?></span>
							<span class="ashna-af-pill is-green <?php echo 'email_only' === $af_cur_login_mode ? 'is-muted' : ''; ?>" id="ashna-af-pill-channel"><?php echo 'email_only' === $af_cur_login_mode ? 'ارسال موبایل: غیرفعال' : esc_html( 'ارسال: ' . $af_cur_chan_lbl ); ?></span>
							<span class="ashna-af-pill is-purple" id="ashna-af-pill-digits"><?php echo esc_html( sprintf( 'کد %d رقمی', (int) $settings['otp_length'] ) ); ?></span>
							<span class="ashna-af-pill <?php echo $af_smart_active ? 'is-green' : 'is-muted'; ?>" id="ashna-af-pill-smart"><?php echo $af_smart_active ? 'Smart Routing فعال' : ( 'phone_and_email' !== $af_cur_login_mode ? 'Smart Routing: فقط موبایل/ایمیل' : 'Smart Routing خاموش' ); ?></span>
							<span class="ashna-af-pill <?php echo $af_passkey_on ? 'is-green' : 'is-muted'; ?>" id="ashna-af-pill-passkey"><?php echo $af_passkey_on ? 'Passkey فعال' : 'Passkey خاموش'; ?></span>
						</div>
					</header>
					<!-- Section 1 (Full-width 3-col strip): Login Identifier Mode -->
					<div class="ashna-card ashna-af-login-mode-card">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-blue">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
								</span>
								<div>
									<h2>۱. کاربران با چه چیزی وارد شوند؟</h2>
									<p>انتخاب نوع ورودی در فرم ورود و عضویت</p>
								</div>
							</div>
						</div>

						<div class="ashna-choice-grid ashna-cols-3">
							<label class="ashna-choice-card <?php echo 'phone_and_email' === $settings['login_mode'] ? 'selected' : ''; ?>">
								<input type="radio" name="ashna[login_mode]" value="phone_and_email" <?php checked( $settings['login_mode'], 'phone_and_email' ); ?> />
								<div class="ashna-choice-card-top">
									<div class="ashna-flow-icons" title="شماره موبایل یا ایمیل">
										<span class="ashna-flow-node is-phone"><?php echo $svg_phone; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
										<span class="ashna-flow-sep">+</span>
										<span class="ashna-flow-node is-email"><?php echo $svg_email; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									</div>
									<div class="ashna-choice-top-left">
										<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									</div>
								</div>
								<div class="ashna-choice-body">
									<strong>موبایل یا ایمیل (هر دو)</strong>
									<small>کاربر هر کدام را بنویسد، سیستم خودش تشخیص می‌دهد</small>
								</div>
							</label>

							<label class="ashna-choice-card <?php echo 'phone_only' === $settings['login_mode'] ? 'selected' : ''; ?>">
								<input type="radio" name="ashna[login_mode]" value="phone_only" <?php checked( $settings['login_mode'], 'phone_only' ); ?> />
								<div class="ashna-choice-card-top">
									<div class="ashna-flow-icons" title="فقط شماره موبایل">
										<span class="ashna-flow-node is-phone"><?php echo $svg_phone; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									</div>
									<div class="ashna-choice-top-left">
										<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									</div>
								</div>
								<div class="ashna-choice-body">
									<strong>فقط شماره موبایل</strong>
									<small>بهترین گزینه برای فروشگاه‌ها و سایت‌های ایرانی</small>
								</div>
							</label>

							<label class="ashna-choice-card <?php echo 'email_only' === $settings['login_mode'] ? 'selected' : ''; ?>">
								<input type="radio" name="ashna[login_mode]" value="email_only" <?php checked( $settings['login_mode'], 'email_only' ); ?> />
								<div class="ashna-choice-card-top">
									<div class="ashna-flow-icons" title="فقط آدرس ایمیل">
										<span class="ashna-flow-node is-email"><?php echo $svg_email; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									</div>
									<div class="ashna-choice-top-left">
										<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									</div>
								</div>
								<div class="ashna-choice-body">
									<strong>فقط آدرس ایمیل</strong>
									<small>مناسب سایت‌های بین‌المللی یا ورود بدون نیاز به پیامک</small>
								</div>
							</label>
						</div>
					</div>

					<!-- Section 2 (Full-width): Mobile Delivery Strategy (4 Hybrid + 3 Single) -->
					<div class="ashna-card ashna-af-strategy-card <?php echo 'email_only' === $af_cur_login_mode ? 'is-strategy-disabled' : ''; ?>" id="ashna-mobile-strategy-card" style="margin-top:16px;">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-green">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
								</span>
								<div>
									<h2>۲. کد تایید چطور به موبایل برسد؟</h2>
									<p>ترکیب پیامک، بله و پیام‌رسان‌های ایرانی برای کاهش هزینه و جلوگیری از قطعی</p>
								</div>
							</div>
							<span class="ashna-pill is-warn ashna-af-strategy-notice">در حالت «فقط ایمیل» غیرفعال است</span>
						</div>

						<div class="ashna-af-strategy-groups">
							<div class="ashna-af-subgroup">
								<div class="ashna-af-subgroup-label">مسیرهای هوشمند و ترکیبی (دارای پشتیبان یا ارسال هم‌زمان)</div>
								<div class="ashna-choice-grid ashna-cols-4">
									<!-- 1. SMS -> Fallback Bale -->
									<label class="ashna-choice-card <?php echo 'sms_fallback_bale' === $settings['mobile_delivery_channel'] ? 'selected' : ''; ?>">
										<input type="radio" name="ashna[mobile_delivery_channel]" value="sms_fallback_bale" <?php checked( $settings['mobile_delivery_channel'], 'sms_fallback_bale' ); ?> />
										<div class="ashna-choice-card-top">
											<div class="ashna-flow-icons" title="اول پیامک ← بعد بله">
												<span class="ashna-flow-node is-sms"><?php echo $svg_sms; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
												<span class="ashna-flow-sep"><?php echo $svg_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
												<span class="ashna-flow-node is-bale"><?php echo $svg_bale_real; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
											<div class="ashna-choice-top-left">
												<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
										</div>
										<div class="ashna-choice-body">
											<strong>اول پیامک، بعد بله</strong>
											<small>اگر پیامک به خطا خورد، خودکار در بله می‌فرستد</small>
										</div>
									</label>

									<!-- 2. Bale -> Fallback SMS -->
									<label class="ashna-choice-card <?php echo 'bale_fallback_sms' === $settings['mobile_delivery_channel'] ? 'selected' : ''; ?>">
										<input type="radio" name="ashna[mobile_delivery_channel]" value="bale_fallback_sms" <?php checked( $settings['mobile_delivery_channel'], 'bale_fallback_sms' ); ?> />
										<div class="ashna-choice-card-top">
											<div class="ashna-flow-icons" title="اول بله ← بعد پیامک">
												<span class="ashna-flow-node is-bale"><?php echo $svg_bale_real; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
												<span class="ashna-flow-sep"><?php echo $svg_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
												<span class="ashna-flow-node is-sms"><?php echo $svg_sms; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
											<div class="ashna-choice-top-left">
												<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
										</div>
										<div class="ashna-choice-body">
											<strong>اول بله، بعد پیامک</strong>
											<small>اگر کاربر بله نداشت، فوری پیامک می‌شود</small>
										</div>
									</label>

									<!-- 3. Iranian messengers -> Fallback SMS -->
									<label class="ashna-choice-card <?php echo 'messenger_fallback_sms' === $settings['mobile_delivery_channel'] ? 'selected' : ''; ?>">
										<input type="radio" name="ashna[mobile_delivery_channel]" value="messenger_fallback_sms" <?php checked( $settings['mobile_delivery_channel'], 'messenger_fallback_sms' ); ?> />
										<div class="ashna-choice-card-top">
											<div class="ashna-flow-icons" title="اول پیام‌رسان‌های ایرانی ← بعد پیامک">
												<span class="ashna-flow-node is-messenger"><?php echo $svg_messenger; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
												<span class="ashna-flow-sep"><?php echo $svg_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
												<span class="ashna-flow-node is-sms"><?php echo $svg_sms; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
											<div class="ashna-choice-top-left">
												<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
										</div>
										<div class="ashna-choice-body">
											<strong>اول زنجیره پیام‌رسان‌ها، بعد پیامک</strong>
											<small>ارسال به ترتیب اولویت (بله، ایتا، روبیکا، تلگرام، واتساپ، راه‌پیام) ← در صورت خطا پیامک</small>
										</div>
									</label>

									<!-- 4. Simultaneous SMS + Bale -->
									<label class="ashna-choice-card <?php echo 'both' === $settings['mobile_delivery_channel'] ? 'selected' : ''; ?>">
										<input type="radio" name="ashna[mobile_delivery_channel]" value="both" <?php checked( $settings['mobile_delivery_channel'], 'both' ); ?> />
										<div class="ashna-choice-card-top">
											<div class="ashna-flow-icons" title="ارسال همزمان در پیامک و بله">
												<span class="ashna-flow-node is-sms"><?php echo $svg_sms; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
												<span class="ashna-flow-sep">+</span>
												<span class="ashna-flow-node is-bale"><?php echo $svg_bale_real; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
											<div class="ashna-choice-top-left">
												<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
										</div>
										<div class="ashna-choice-body">
											<strong>پیامک و بله هم‌زمان</strong>
											<small>ارسال هم‌زمان در پیامک و بله تا کاربر هر کدام را زودتر دید وارد شود</small>
										</div>
									</label>
								</div>
							</div>

							<div class="ashna-af-subgroup">
								<div class="ashna-af-subgroup-label">ارسال مستقیم از یک کانال</div>
								<div class="ashna-choice-grid ashna-cols-3">
									<!-- 5. SMS Only -->
									<label class="ashna-choice-card <?php echo 'sms' === $settings['mobile_delivery_channel'] ? 'selected' : ''; ?>">
										<input type="radio" name="ashna[mobile_delivery_channel]" value="sms" <?php checked( $settings['mobile_delivery_channel'], 'sms' ); ?> />
										<div class="ashna-choice-card-top">
											<div class="ashna-flow-icons" title="فقط پیامک">
												<span class="ashna-flow-node is-sms"><?php echo $svg_sms; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
											<div class="ashna-choice-top-left">
												<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
										</div>
										<div class="ashna-choice-body">
											<strong>فقط پیامک</strong>
											<small>ارسال مستقیم از پنل پیامک و درگاه‌های پشتیبان</small>
										</div>
									</label>

									<!-- 6. Bale Only -->
									<label class="ashna-choice-card <?php echo 'bale' === $settings['mobile_delivery_channel'] ? 'selected' : ''; ?>">
										<input type="radio" name="ashna[mobile_delivery_channel]" value="bale" <?php checked( $settings['mobile_delivery_channel'], 'bale' ); ?> />
										<div class="ashna-choice-card-top">
											<div class="ashna-flow-icons" title="فقط پیام‌رسان بله">
												<span class="ashna-flow-node is-bale"><?php echo $svg_bale_real; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
											<div class="ashna-choice-top-left">
												<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
										</div>
										<div class="ashna-choice-body">
											<strong>فقط پیام‌رسان بله</strong>
											<small>ارسال سریع و رایگان کد تایید فقط از طریق بله</small>
										</div>
									</label>

									<!-- 7. Iranian & chain messengers only -->
									<label class="ashna-choice-card <?php echo 'messenger' === $settings['mobile_delivery_channel'] ? 'selected' : ''; ?>">
										<input type="radio" name="ashna[mobile_delivery_channel]" value="messenger" <?php checked( $settings['mobile_delivery_channel'], 'messenger' ); ?> />
										<div class="ashna-choice-card-top">
											<div class="ashna-flow-icons" title="فقط پیام‌رسان‌ها">
												<span class="ashna-flow-node is-messenger"><?php echo $svg_messenger; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
											<div class="ashna-choice-top-left">
												<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
										</div>
										<div class="ashna-choice-body">
											<strong>فقط زنجیره پیام‌رسان‌ها</strong>
											<small>ارسال بدون پیامک بر اساس اولویت پیام‌رسان‌های فعال</small>
										</div>
									</label>
								</div>
							</div>

							<div class="ashna-af-subgroup">
								<div class="ashna-af-subgroup-label">مسیرهای بین‌المللی (تلگرام و واتساپ)</div>
								<div class="ashna-choice-grid ashna-cols-2">
									<!-- 8. Intl Messengers -> Fallback SMS -->
									<label class="ashna-choice-card <?php echo 'intl_fallback_sms' === $settings['mobile_delivery_channel'] ? 'selected' : ''; ?>">
										<input type="radio" name="ashna[mobile_delivery_channel]" value="intl_fallback_sms" <?php checked( $settings['mobile_delivery_channel'], 'intl_fallback_sms' ); ?> />
										<div class="ashna-choice-card-top">
											<div class="ashna-flow-icons" title="اول تلگرام/واتساپ ← بعد پیامک">
												<span class="ashna-flow-node is-telegram"><?php echo $svg_telegram; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
												<span class="ashna-flow-sep">+</span>
												<span class="ashna-flow-node is-whatsapp"><?php echo $svg_whatsapp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
												<span class="ashna-flow-sep"><?php echo $svg_arrow; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
												<span class="ashna-flow-node is-sms"><?php echo $svg_sms; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
											<div class="ashna-choice-top-left">
												<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
										</div>
										<div class="ashna-choice-body">
											<strong>اول تلگرام/واتساپ، بعد پیامک</strong>
											<small>کد را در تلگرام یا واتساپ می‌فرستد؛ در صورت نبود حساب پیامک می‌شود</small>
										</div>
									</label>

									<!-- 9. Intl Messengers Only -->
									<label class="ashna-choice-card <?php echo 'intl' === $settings['mobile_delivery_channel'] ? 'selected' : ''; ?>">
										<input type="radio" name="ashna[mobile_delivery_channel]" value="intl" <?php checked( $settings['mobile_delivery_channel'], 'intl' ); ?> />
										<div class="ashna-choice-card-top">
											<div class="ashna-flow-icons" title="فقط تلگرام و واتساپ">
												<span class="ashna-flow-node is-telegram"><?php echo $svg_telegram; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
												<span class="ashna-flow-sep">+</span>
												<span class="ashna-flow-node is-whatsapp"><?php echo $svg_whatsapp; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
											<div class="ashna-choice-top-left">
												<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
											</div>
										</div>
										<div class="ashna-choice-body">
											<strong>فقط تلگرام و واتساپ</strong>
											<small>مناسب فروشگاه‌های بین‌المللی و کاربران خارج از کشور (بدون پیامک)</small>
										</div>
									</label>
								</div>
							</div>

							<?php
							$ashna_chain_labels = array(
								'bale'             => 'بله',
								'eitaa'            => 'ایتا',
								'rubika'           => 'روبیکا',
								'msgway_messenger' => 'راه‌پیام',
								'telegram'         => 'تلگرام',
								'whatsapp'         => 'واتساپ',
							);
							$ashna_chain_order  = explode( ',', Ashna_Helper::sanitize_messenger_priority_order( isset( $settings['messenger_priority_order'] ) ? $settings['messenger_priority_order'] : '' ) );
							$ashna_chain_shown  = in_array( $af_cur_channel, array( 'messenger', 'messenger_fallback_sms', 'intl', 'intl_fallback_sms' ), true );
							?>
							<div class="ashna-messenger-priority-box" id="ashna-messenger-chain-config" style="<?php echo $ashna_chain_shown ? '' : 'display:none;'; ?>">
								<div class="ashna-messenger-priority-head">
									<div>
										<strong>ترتیب اولویت در زنجیره پیام‌رسان‌ها</strong>
										<p>سیستم فقط پیام‌رسان‌های «آماده و روشن» را به این ترتیب امتحان می‌کند و از موارد خاموش خودکار عبور می‌کند.</p>
									</div>
									<button type="button" class="ashna-btn-secondary" data-ashna-jump-tab="bale_email" data-ashna-jump-target="ashna-msgway-card">تنظیم کلید پیام‌رسان‌ها</button>
								</div>
								<input type="hidden" name="ashna[messenger_priority_order]" id="messenger_priority_order" value="<?php echo esc_attr( implode( ',', $ashna_chain_order ) ); ?>" />
								<div class="ashna-messenger-priority-list" id="ashna-messenger-priority-list">
									<?php foreach ( $ashna_chain_order as $idx => $gw_slug ) : ?>
										<?php
										$is_gw_ready = Ashna_Gateway_Manager::is_messenger_gateway_configured( $gw_slug );
										$gw_name     = isset( $ashna_chain_labels[ $gw_slug ] ) ? $ashna_chain_labels[ $gw_slug ] : $gw_slug;
										?>
										<div class="ashna-messenger-priority-chip <?php echo $is_gw_ready ? 'is-ready' : 'is-off'; ?>" data-gw-slug="<?php echo esc_attr( $gw_slug ); ?>">
											<span class="ashna-priority-rank"><?php echo esc_html( (string) ( $idx + 1 ) ); ?></span>
											<span class="ashna-priority-name"><?php echo esc_html( $gw_name ); ?></span>
											<span class="ashna-priority-state"><?php echo $is_gw_ready ? 'آماده' : 'خاموش'; ?></span>
											<span class="ashna-priority-arrows">
												<button type="button" class="ashna-priority-move" data-dir="-1" aria-label="افزایش اولویت">→</button>
												<button type="button" class="ashna-priority-move" data-dir="1" aria-label="کاهش اولویت">←</button>
											</span>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						</div>
					</div>

					<!-- Section 2.1: Smart Routing (Foreign Phones & SMS Delivery Failures) -->
					<div class="ashna-card ashna-af-smart-routing-card <?php echo 'phone_and_email' !== $af_cur_login_mode ? 'is-sr-disabled' : ''; ?>" id="ashna-smart-routing-card" style="margin-top:16px;">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-blue">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
								</span>
								<div>
									<h2>۲.۱. مسیریابی هوشمند کاربر خارجی و خطای تحویل (Smart Routing)</h2>
									<p>تغییر مسیر خودکار به تلگرام/واتساپ یا سوئیچ فرم به ایمیل برای شماره‌های غیرایرانی و خطاهای پیامک</p>
								</div>
							</div>
							<div class="ashna-af-passkey-head-end">
								<span class="ashna-pill is-warn ashna-af-sr-mode-notice" style="<?php echo 'phone_and_email' === $af_cur_login_mode ? 'display:none;' : ''; ?>">فقط در حالت «موبایل یا ایمیل» فعال است</span>
								<label class="ashna-switch" title="فعال‌سازی مسیریابی هوشمند">
									<input type="checkbox" name="ashna[smart_routing_enabled]" id="smart_routing_enabled" value="1" <?php checked( $af_smart_on, true ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>
						</div>

						<div id="ashna-smart-routing-body" class="ashna-af-sr-body" style="<?php echo $af_smart_on ? '' : 'display:none;'; ?>">
							<div class="ashna-fields-grid ashna-cols-2">
								<div class="ashna-field">
									<label for="smart_route_foreign_mode">رفتار با شماره‌های غیرایرانی (<code>+غیر۹۸</code>)</label>
									<select name="ashna[smart_route_foreign_mode]" id="smart_route_foreign_mode">
										<option value="auto_intl_then_email" <?php selected( $af_smart_foreign, 'auto_intl_then_email' ); ?>>اول تلگرام/واتساپ، در نبود یا خطا ← سوئیچ به ایمیل (پیشنهادی)</option>
										<option value="intl_messenger" <?php selected( $af_smart_foreign, 'intl_messenger' ); ?>>فقط پیام‌رسان بین‌المللی (تلگرام / واتساپ)</option>
										<option value="switch_email" <?php selected( $af_smart_foreign, 'switch_email' ); ?>>سوئیچ مستقیم فرم به ایمیل</option>
										<option value="off" <?php selected( $af_smart_foreign, 'off' ); ?>>غیرفعال برای شماره‌های خارجی</option>
									</select>
								</div>

								<div class="ashna-field">
									<label for="smart_route_sms_fail_mode">رفتار در خطای تحویل پیامک قبلی</label>
									<select name="ashna[smart_route_sms_fail_mode]" id="smart_route_sms_fail_mode">
										<option value="messenger_then_email" <?php selected( $af_smart_fail, 'messenger_then_email' ); ?>>اول پیام‌رسان آماده (بله/ایتا/...)، در نبود یا خطا ← ایمیل (پیشنهادی)</option>
										<option value="switch_messenger" <?php selected( $af_smart_fail, 'switch_messenger' ); ?>>فقط هدایت به پیام‌رسان‌های آماده</option>
										<option value="switch_email" <?php selected( $af_smart_fail, 'switch_email' ); ?>>سوئیچ خودکار فرم به ایمیل</option>
										<option value="off" <?php selected( $af_smart_fail, 'off' ); ?>>غیرفعال برای خطای پیامک</option>
									</select>
								</div>
							</div>

							<div class="ashna-fields-grid ashna-cols-3" style="margin-top:12px;">
								<div class="ashna-field">
									<label for="smart_route_unverified_threshold">آستانه ارسال‌های تاییدنشده (لغو ۱۱)</label>
									<input type="number" min="0" max="5" name="ashna[smart_route_unverified_threshold]" id="smart_route_unverified_threshold" value="<?php echo esc_attr( (string) $af_smart_thresh ); ?>" dir="ltr" />
									<small><code>0</code> = فقط خطای قطعی درگاه؛ <code>2</code> = هشدار و سوئیچ پس از ۲ پیامک تاییدنشده</small>
								</div>

								<div class="ashna-field">
									<label for="smart_route_lookback_hours">بازه بررسی سابقه خطا (ساعت)</label>
									<input type="number" min="1" max="168" name="ashna[smart_route_lookback_hours]" id="smart_route_lookback_hours" value="<?php echo esc_attr( (string) $af_smart_hours ); ?>" dir="ltr" />
									<small>سابقه خطاهای تحویل در ۱ تا ۱۶۸ ساعت اخیر بررسی می‌شود.</small>
								</div>

								<div class="ashna-field">
									<label for="smart_route_step2_helper_sec">تأخیر لینک کمکی گام ۲ (ثانیه)</label>
									<input type="number" min="0" max="120" name="ashna[smart_route_step2_helper_sec]" id="smart_route_step2_helper_sec" value="<?php echo esc_attr( (string) $af_smart_step2_s ); ?>" dir="ltr" />
									<small>نمایش «کد پیامکی نرسید؟» در گام دوم فقط برای کانال‌های پیکربندی‌شده.</small>
								</div>
							</div>

							<div class="ashna-af-sr-readiness">
								<div class="ashna-af-sr-readiness-pills">
									<span class="ashna-pill <?php echo $af_intl_ready ? 'is-ok' : 'is-warn'; ?>" id="ashna-af-sr-intl-status">
										<?php echo $af_intl_ready ? 'تلگرام/واتساپ: آماده' : 'تلگرام/واتساپ: خاموش (فقط سوئیچ به ایمیل)'; ?>
									</span>
									<span class="ashna-pill <?php echo $af_all_msgr_ready ? 'is-ok' : 'is-muted'; ?>" id="ashna-af-sr-all-status">
										<?php echo $af_all_msgr_ready ? 'پیام‌رسان جایگزین پیامک: آماده' : 'پیام‌رسان جایگزین پیامک: تنظیم‌نشده'; ?>
									</span>
								</div>
								<div class="ashna-af-sr-readiness-actions">
									<button type="button" class="ashna-btn-secondary" data-ashna-jump-tab="bale_email" data-ashna-jump-target="ashna-telegram-card">تنظیم تلگرام و واتساپ</button>
									<button type="button" class="ashna-btn-secondary" data-ashna-jump-tab="tools_backup" data-ashna-jump-target="ashna_test_channel">تست زنده مسیریابی</button>
								</div>
							</div>
						</div>
					</div>

					<!-- Section 3 (Full-width): Biometric & Passwordless Passkey Login (Master Switch + Dependent Options) -->
					<div class="ashna-card ashna-af-passkey-card <?php echo $af_passkey_on ? 'is-passkey-on' : ''; ?>" id="ashna-passkey-card" style="margin-top:16px;">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<div class="ashna-flow-icons" style="margin-left:4px;">
									<span class="ashna-flow-node is-passkey" title="اثر انگشت (TouchID / Fingerprint)"><?php echo $svg_fingerprint; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
									<span class="ashna-flow-sep">+</span>
									<span class="ashna-flow-node is-phone" title="تشخیص چهره (FaceID / Windows Hello)"><?php echo $svg_faceid; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
								</div>
								<div>
									<h2>۳. ورود بیومتریک و بدون رمز (Passkey / WebAuthn)</h2>
									<p>ورود ۱ ثانیه‌ای با اثر انگشت (TouchID)، تشخیص چهره (FaceID) و Windows Hello بدون نیاز به پیامک</p>
								</div>
							</div>
							<div class="ashna-af-passkey-head-end">
								<span class="ashna-pill <?php echo $af_passkey_on ? 'is-ok' : 'is-muted'; ?>" id="ashna-af-passkey-badge">فناوری نسل جدید WebAuthn</span>
								<label class="ashna-switch" title="فعال‌سازی ورود با Passkey">
									<input type="checkbox" name="ashna[enable_passkey]" id="enable_passkey" value="1" <?php checked( $af_passkey_on, true ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>
						</div>

						<div id="ashna-passkey-extra-wrap" class="ashna-af-passkey-body" style="<?php echo $af_passkey_on ? '' : 'display:none;'; ?>">
							<div class="ashna-fields-grid ashna-cols-2">
								<div class="ashna-switch-row" style="margin:0;">
									<div class="ashna-switch-text">
										<strong>پیشنهاد ثبت پس از ورود با کد</strong>
										<p>بعد از تایید کد، به کاربر پیشنهاد شود دستگاهش را بیومتریک کند</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[passkey_prompt_after_otp]" value="1" <?php checked( ! empty( $settings['passkey_prompt_after_otp'] ), true ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>

								<div class="ashna-switch-row" style="margin:0;">
									<div class="ashna-switch-text">
										<strong>مدیریت در حساب ووکامرس</strong>
										<p>نمایش لیست دستگاه‌های بیومتریک در پیشخوان حساب کاربری</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[passkey_wc_myaccount]" value="1" <?php checked( ! empty( $settings['passkey_wc_myaccount'] ), true ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>
							</div>

							<div class="ashna-fields-grid ashna-cols-2" style="margin-top:12px;">
								<div class="ashna-field">
									<label for="passkey_btn_text">متن دکمه ورود بیومتریک در فرم</label>
									<input type="text" name="ashna[passkey_btn_text]" id="passkey_btn_text" value="<?php echo esc_attr( isset( $settings['passkey_btn_text'] ) ? $settings['passkey_btn_text'] : 'ورود سریع با اثر انگشت / چهره (Passkey)' ); ?>" />
								</div>
								<div class="ashna-field">
									<label for="ashna_passkey_shortcode_ro">شورت‌کد مدیریت دستگاه‌های بیومتریک کاربر</label>
									<div class="ashna-af-copy-group">
										<input type="text" id="ashna_passkey_shortcode_ro" value="[ashna_passkey_manager]" dir="ltr" readonly />
										<button type="button" class="ashna-btn-secondary ashna-copy-btn" data-copy="[ashna_passkey_manager]">کپی شورت‌کد</button>
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- BOTTOM BENTO ROW: OTP Code Timing & Registration (Col 6) + Redirect & Password Options (Col 6) -->
					<div class="ashna-bento-row" style="margin-top:20px;">
						<!-- Left Box: Code Settings & New User Signup -->
						<div class="ashna-card ashna-col-6">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-purple">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
									</span>
									<div>
										<h2>۴. تنظیمات کد و عضویت کاربران جدید</h2>
										<p>تعداد ارقام کد، زمان اعتبار و اطلاعات دریافتی هنگام ثبت‌نام</p>
									</div>
								</div>
							</div>

							<div class="ashna-fields-grid ashna-cols-3">
								<div class="ashna-field">
									<label for="otp_length">تعداد ارقام کد</label>
									<select name="ashna[otp_length]" id="otp_length">
										<?php for ( $i = 4; $i <= 6; $i++ ) : ?>
											<option value="<?php echo esc_attr( (string) $i ); ?>" <?php selected( $settings['otp_length'], $i ); ?>>
												<?php echo esc_html( (string) $i ); ?> رقمی <?php echo 5 === $i ? '(پیشنهادی)' : ''; ?>
											</option>
										<?php endfor; ?>
									</select>
								</div>

								<div class="ashna-field">
									<label for="otp_expiry">اعتبار کد (ثانیه)</label>
									<input type="text" inputmode="numeric" name="ashna[otp_expiry]" id="otp_expiry" value="<?php echo esc_attr( (string) $settings['otp_expiry'] ); ?>" dir="ltr" />
								</div>

								<div class="ashna-field">
									<label for="resend_cooldown">فاصله ارسال مجدد (ثانیه)</label>
									<input type="text" inputmode="numeric" name="ashna[resend_cooldown]" id="resend_cooldown" value="<?php echo esc_attr( (string) $settings['resend_cooldown'] ); ?>" dir="ltr" />
								</div>
							</div>

							<div class="ashna-switch-row" style="margin-top:16px;">
								<div class="ashna-switch-text">
									<strong>عضویت خودکار کاربران جدید</strong>
									<p>اگر شماره یا ایمیل کاربر در سایت نبود، همان لحظه حسابش ساخته شود.</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[auto_register]" id="auto_register" value="1" <?php checked( $settings['auto_register'], 1 ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>

							<div id="ashna-auto-register-fields" style="margin-top:16px; <?php echo empty( $settings['auto_register'] ) ? 'display:none;' : ''; ?>">
								<div class="ashna-fields-grid ashna-cols-3">
									<div class="ashna-field">
										<label for="default_user_role">نقش کاربر جدید</label>
										<select name="ashna[default_user_role]" id="default_user_role">
											<option value="customer" <?php selected( $settings['default_user_role'], 'customer' ); ?>>مشتری ووکامرس</option>
											<option value="subscriber" <?php selected( $settings['default_user_role'], 'subscriber' ); ?>>مشترک وردپرس</option>
										</select>
									</div>

									<div class="ashna-field">
										<label for="require_name_on_register">دریافت نام در ثبت‌نام</label>
										<select name="ashna[require_name_on_register]" id="require_name_on_register">
											<option value="disabled" <?php selected( $settings['require_name_on_register'], 'disabled' ); ?>>نپرس (سریع‌ترین ورود)</option>
											<option value="optional" <?php selected( $settings['require_name_on_register'], 'optional' ); ?>>اختیاری بپرس</option>
											<option value="required" <?php selected( $settings['require_name_on_register'], 'required' ); ?>>اجباری باشد</option>
										</select>
									</div>

									<div class="ashna-field">
										<label for="require_email_on_register">دریافت ایمیل از کاربر موبایل</label>
										<select name="ashna[require_email_on_register]" id="require_email_on_register">
											<option value="disabled" <?php selected( $settings['require_email_on_register'], 'disabled' ); ?>>نپرس</option>
											<option value="optional" <?php selected( $settings['require_email_on_register'], 'optional' ); ?>>اختیاری بپرس</option>
											<option value="required" <?php selected( $settings['require_email_on_register'], 'required' ); ?>>اجباری باشد</option>
										</select>
									</div>
								</div>
							</div>

							<?php
							$ashna_webotp_enabled  = ! isset( $settings['enable_webotp'] ) || ! empty( $settings['enable_webotp'] );
							$ashna_webotp_host     = Ashna_Helper::get_webotp_origin_host();
							$ashna_webotp_snippets = Ashna_Helper::get_webotp_gateway_snippets( $settings, $ashna_webotp_host );
							$ashna_active_gw       = isset( $settings['active_sms_gateway'] ) ? (string) $settings['active_sms_gateway'] : 'sandbox';
							$ashna_active_snippet  = isset( $ashna_webotp_snippets[ $ashna_active_gw ] ) ? $ashna_webotp_snippets[ $ashna_active_gw ] : $ashna_webotp_snippets['sandbox'];
							$ashna_is_https        = is_ssl();
							?>
							<div class="ashna-switch-row" style="margin-top:14px;">
								<div class="ashna-switch-text">
									<strong>پذیرش شماره‌های موبایل بین‌المللی (+E.164)</strong>
									<p>در صورت فعال‌سازی، علاوه بر شماره ایرانی 09xxxxxxxxx، شماره‌های سایر کشورها با + (برای واتساپ و تلگرام) نیز پذیرفته می‌شوند.</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[allow_international_phones]" id="allow_international_phones" value="1" <?php checked( ! empty( $settings['allow_international_phones'] ), true ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>

							<div class="ashna-switch-row" style="margin-top:14px;">
								<div class="ashna-switch-text">
									<strong>خواندن خودکار کد روی موبایل (WebOTP API)</strong>
									<p>پرکردن اتوماتیک کد پیامکی در مرورگر موبایل (کروم اندروید و سافاری آیفون) بدون تایپ دستی.</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[enable_webotp]" id="enable_webotp" value="1" <?php checked( $ashna_webotp_enabled, true ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>

							<div class="ashna-webotp-panel" id="ashna-webotp-config-panel" style="<?php echo $ashna_webotp_enabled ? '' : 'display:none;'; ?>">
								<div class="ashna-webotp-panel-head">
									<div class="ashna-webotp-meta">
										<span class="ashna-pill <?php echo $ashna_is_https ? 'is-ok' : 'is-warn'; ?>">
											<?php echo $ashna_is_https ? 'HTTPS فعال (آماده WebOTP)' : 'بدون SSL (فقط تست لوکال)'; ?>
										</span>
										<span class="ashna-pill is-info" id="ashna-webotp-gw-pill">
											درگاه فعال: <?php echo esc_html( $ashna_active_snippet['label'] ); ?>
										</span>
									</div>
								</div>

								<div class="ashna-field" style="margin-top:12px;">
									<label for="webotp_origin_host">دامنه مبدأ پیامک (اختیاری)</label>
									<input type="text" name="ashna[webotp_origin_host]" id="webotp_origin_host" value="<?php echo esc_attr( isset( $settings['webotp_origin_host'] ) ? (string) $settings['webotp_origin_host'] : '' ); ?>" dir="ltr" placeholder="<?php echo esc_attr( $ashna_webotp_host ); ?>" />
									<small>خالی بماند تا دامنه سایت (<code><?php echo esc_html( $ashna_webotp_host ); ?></code>) خودکار استفاده شود. برای زیر‌دامنه یا دامنه متفاوت بدون <code>https://</code> بنویسید.</small>
								</div>

								<div class="ashna-webotp-snippet-card">
									<div class="ashna-webotp-snippet-head">
										<strong>الگوی پیامک آماده برای ثبت در پنل پیامکی</strong>
										<button type="button" class="ashna-btn-secondary ashna-copy-btn" id="ashna-webotp-copy-sample" data-copy-target="#ashna-webotp-sample-text">کپی کل الگو</button>
									</div>
									<textarea id="ashna-webotp-sample-text" class="ashna-webotp-sample-textarea" rows="4" dir="rtl" readonly><?php echo esc_textarea( $ashna_active_snippet['sample'] ); ?></textarea>
									<div class="ashna-webotp-lastline-row">
										<span>خط آخر الزامی:</span>
										<code id="ashna-webotp-lastline-code" dir="ltr"><?php echo esc_html( $ashna_active_snippet['last_line'] ); ?></code>
										<button type="button" class="ashna-btn-secondary ashna-copy-btn" id="ashna-webotp-copy-lastline" data-copy="<?php echo esc_attr( $ashna_active_snippet['last_line'] ); ?>">کپی خط آخر</button>
									</div>
								</div>

								<details class="ashna-webotp-validator-details">
									<summary>اعتبارسنج آنلاین متن پترن پنل پیامکی (چک فرمت موبایل)</summary>
									<div class="ashna-webotp-validator-body">
										<textarea id="ashna-webotp-validator-input" class="ashna-webotp-validator-textarea" rows="3" placeholder="متن پترن تاییدشده در پنل پیامکی را اینجا قرار دهید تا استاندارد WebOTP بررسی شود..."></textarea>
										<div class="ashna-webotp-validator-result is-muted" id="ashna-webotp-validator-result" role="status" aria-live="polite">
											نکته: علامت <code>@دامنه #کد</code> باید آخرین خط پیامک باشد و هیچ عبارتی مثل «لغو ۱۱» زیر آن نباشد.
										</div>
									</div>
								</details>
							</div>
						</div>

						<!-- Left Box: Redirect Cards, Password Option & Terms -->
						<div class="ashna-card ashna-col-6 ashna-af-redirect-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-amber">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
									</span>
									<div>
										<h2>۵. مقصد پس از ورود و امکانات فرم</h2>
										<p>انتقال کاربر بعد از تایید کد، رمز عبور ثابت و قوانین سایت</p>
									</div>
								</div>
							</div>

							<!-- Visual Redirect Behavior Cards -->
							<div class="ashna-choice-grid ashna-cols-2 ashna-af-redirect-grid">
								<label class="ashna-choice-card <?php echo 'auto' === $settings['redirect_behavior'] ? 'selected' : ''; ?>">
									<input type="radio" name="ashna[redirect_behavior]" value="auto" <?php checked( $settings['redirect_behavior'], 'auto' ); ?> />
									<div class="ashna-choice-card-top">
										<span class="ashna-flow-node is-phone">
											<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
										</span>
										<div class="ashna-choice-top-left">
											<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
										</div>
									</div>
									<div class="ashna-choice-body">
										<strong>همان صفحه فعلی</strong>
										<small>برگشت به صفحه‌ای که کاربر در آن بود</small>
									</div>
								</label>

								<label class="ashna-choice-card <?php echo 'my_account' === $settings['redirect_behavior'] ? 'selected' : ''; ?>">
									<input type="radio" name="ashna[redirect_behavior]" value="my_account" <?php checked( $settings['redirect_behavior'], 'my_account' ); ?> />
									<div class="ashna-choice-card-top">
										<span class="ashna-flow-node is-sms">
											<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
										</span>
										<div class="ashna-choice-top-left">
											<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
										</div>
									</div>
									<div class="ashna-choice-body">
										<strong>حساب کاربری من</strong>
										<small>انتقال به پنل کاربری ووکامرس یا وردپرس</small>
									</div>
								</label>

								<label class="ashna-choice-card <?php echo 'home' === $settings['redirect_behavior'] ? 'selected' : ''; ?>">
									<input type="radio" name="ashna[redirect_behavior]" value="home" <?php checked( $settings['redirect_behavior'], 'home' ); ?> />
									<div class="ashna-choice-card-top">
										<span class="ashna-flow-node is-passkey">
											<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
										</span>
										<div class="ashna-choice-top-left">
											<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
										</div>
									</div>
									<div class="ashna-choice-body">
										<strong>صفحه اصلی سایت</strong>
										<small>هدایت مستقیم کاربر به صفحه نخست وب‌سایت</small>
									</div>
								</label>

								<label class="ashna-choice-card <?php echo 'custom' === $settings['redirect_behavior'] ? 'selected' : ''; ?>">
									<input type="radio" name="ashna[redirect_behavior]" value="custom" <?php checked( $settings['redirect_behavior'], 'custom' ); ?> />
									<div class="ashna-choice-card-top">
										<span class="ashna-flow-node is-email">
											<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
										</span>
										<div class="ashna-choice-top-left">
											<span class="ashna-choice-check"><?php echo $svg_check; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
										</div>
									</div>
									<div class="ashna-choice-body">
										<strong>آدرس دلخواه شما</strong>
										<small>انتقال به یک لینک مشخص (مثلاً داشبورد)</small>
									</div>
								</label>
							</div>

							<!-- Progressive disclosure: only show Custom Redirect URL when 'custom' is selected -->
							<?php
							$custom_redir_val = ! empty( $settings['custom_redirect_url'] ) ? $settings['custom_redirect_url'] : ( isset( $settings['redirect_url'] ) ? $settings['redirect_url'] : '' );
							?>
							<div class="ashna-field" id="ashna-custom-redirect-wrap" style="margin-top:14px; <?php echo 'custom' === $settings['redirect_behavior'] ? '' : 'display:none;'; ?>">
								<label for="custom_redirect_url">آدرس لینک مقصد دلخواه</label>
								<input type="text" name="ashna[custom_redirect_url]" id="custom_redirect_url" value="<?php echo esc_attr( $custom_redir_val ); ?>" dir="ltr" placeholder="https://yoursite.com/dashboard" />
							</div>

							<div class="ashna-af-form-helpers">
								<div class="ashna-switch-row" style="margin:0;">
									<div class="ashna-switch-text">
										<strong>امکان ورود با رمز عبور ثابت</strong>
										<p>زیر دکمه دریافت کد، لینک «ورود با رمز عبور» هم نمایش داده شود.</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[allow_password_login]" value="1" <?php checked( $settings['allow_password_login'], 1 ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>

								<div class="ashna-switch-row" style="margin:0;">
									<div class="ashna-switch-text">
										<strong>نمایش جمله پذیرش قوانین سایت</strong>
										<p>نمایش متن قوانین و مقررات در پایین فرم ورود.</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[show_terms_checkbox]" id="show_terms_checkbox" value="1" <?php checked( $settings['show_terms_checkbox'], 1 ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>
							</div>

							<!-- Progressive disclosure: only show Terms fields when switch is enabled -->
							<div class="ashna-fields-grid ashna-cols-2" id="ashna-terms-fields-wrap" style="margin-top:14px; <?php echo ! empty( $settings['show_terms_checkbox'] ) ? '' : 'display:none;'; ?>">
								<div class="ashna-field">
									<label for="terms_text">متن پذیرش قوانین</label>
									<input type="text" name="ashna[terms_text]" id="terms_text" value="<?php echo esc_attr( $settings['terms_text'] ); ?>" />
								</div>
								<div class="ashna-field">
									<label for="terms_url">لینک برگه قوانین (اختیاری)</label>
									<input type="text" name="ashna[terms_url]" id="terms_url" value="<?php echo esc_attr( $settings['terms_url'] ); ?>" dir="ltr" placeholder="https://example.com/terms" />
								</div>
							</div>
						</div>
					</div>

					<?php
					$rf_fields      = class_exists( 'Ashna_Reg_Fields' ) ? Ashna_Reg_Fields::get_fields( false ) : array();
					$rf_presets     = class_exists( 'Ashna_Reg_Fields' ) ? Ashna_Reg_Fields::get_presets() : array();
					$rf_type_labels = class_exists( 'Ashna_Reg_Fields' ) ? Ashna_Reg_Fields::type_labels() : array();
					$rf_active_cnt  = 0;
					foreach ( $rf_fields as $rf_row ) {
						if ( ! empty( $rf_row['enabled'] ) ) {
							++$rf_active_cnt;
						}
					}
					$rf_preset_labels = array(
						'national_code'   => '+ کد ملی',
						'birth_date'      => '+ تاریخ تولد شمسی',
						'referral_source' => '+ نحوه آشنایی',
						'gender'          => '+ جنسیت',
						'company_name'    => '+ نام شرکت',
					);
					$rf_render_item = static function ( $idx, array $field, $is_open = false ) use ( $rf_type_labels ) {
						$idx_str       = (string) $idx;
						$prefix        = 'ashna[custom_registration_fields][' . $idx_str . ']';
						$type          = isset( $field['type'] ) ? (string) $field['type'] : 'text';
						$type_label    = isset( $rf_type_labels[ $type ] ) ? $rf_type_labels[ $type ] : $type;
						$req           = isset( $field['requirement'] ) && 'required' === $field['requirement'] ? 'required' : 'optional';
						$width         = isset( $field['width'] ) && 'half' === $field['width'] ? 'half' : 'full';
						$label         = isset( $field['label'] ) ? (string) $field['label'] : 'فیلد جدید';
						$meta_key      = isset( $field['meta_key'] ) ? (string) $field['meta_key'] : '';
						$enabled       = ! isset( $field['enabled'] ) || ! empty( $field['enabled'] );
						$has_options   = in_array( $type, array( 'select', 'radio' ), true );
						$unique_ok     = ! in_array( $type, array( 'checkbox', 'radio', 'select', 'textarea' ), true );
						$options_lines = array();
						if ( ! empty( $field['options'] ) && is_array( $field['options'] ) ) {
							foreach ( $field['options'] as $opt ) {
								if ( ! is_array( $opt ) ) {
									continue;
								}
								$ov = isset( $opt['value'] ) ? (string) $opt['value'] : '';
								$ol = isset( $opt['label'] ) ? (string) $opt['label'] : $ov;
								if ( '' !== $ol ) {
									$options_lines[] = ( '' !== $ov && $ov !== $ol ) ? ( $ov . '|' . $ol ) : $ol;
								}
							}
						}
						$options_text = implode( "\n", $options_lines );
						?>
						<div class="ashna-rf-item<?php echo $is_open ? ' is-open' : ''; ?><?php echo $enabled ? '' : ' is-disabled'; ?>" data-rf-index="<?php echo esc_attr( $idx_str ); ?>" data-rf-type="<?php echo esc_attr( $type ); ?>">
							<div class="ashna-rf-item-head" role="button" tabindex="0" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>">
								<div class="ashna-rf-item-summary">
									<span class="ashna-rf-drag-handle" title="برای تغییر ترتیب بکشید" aria-label="تغییر ترتیب" tabindex="0">
										<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
											<circle cx="9" cy="6" r="1.75"></circle><circle cx="15" cy="6" r="1.75"></circle>
											<circle cx="9" cy="12" r="1.75"></circle><circle cx="15" cy="12" r="1.75"></circle>
											<circle cx="9" cy="18" r="1.75"></circle><circle cx="15" cy="18" r="1.75"></circle>
										</svg>
									</span>
									<span class="ashna-rf-order-num"><?php echo '__INDEX__' === $idx_str ? '۱' : esc_html( (string) ( (int) $idx + 1 ) ); ?></span>
									<strong class="ashna-rf-item-title"><?php echo esc_html( $label ); ?></strong>
									<span class="ashna-pill is-info ashna-rf-badge-type"><?php echo esc_html( $type_label ); ?></span>
									<span class="ashna-pill <?php echo 'required' === $req ? 'is-warn' : 'is-muted'; ?> ashna-rf-badge-req"><?php echo 'required' === $req ? 'الزامی' : 'اختیاری'; ?></span>
								</div>
								<div class="ashna-rf-item-actions">
									<label class="ashna-switch" title="فعال / غیرفعال">
										<input type="hidden" name="<?php echo esc_attr( $prefix . '[enabled]' ); ?>" value="0" data-rf-prop="enabled" />
										<input type="checkbox" name="<?php echo esc_attr( $prefix . '[enabled]' ); ?>" value="1" data-rf-prop="enabled" <?php checked( $enabled, true ); ?> />
										<span class="ashna-slider"></span>
									</label>
									<button type="button" class="ashna-rf-delete-btn" aria-label="حذف فیلد">
										<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
										<span>حذف</span>
									</button>
									<span class="ashna-rf-chevron" aria-hidden="true">
										<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
									</span>
								</div>
							</div>
							<div class="ashna-rf-item-body" style="<?php echo $is_open ? '' : 'display:none;'; ?>">
								<input type="hidden" name="<?php echo esc_attr( $prefix . '[id]' ); ?>" value="<?php echo esc_attr( isset( $field['id'] ) ? (string) $field['id'] : '' ); ?>" data-rf-prop="id" />
								<div class="ashna-fields-grid ashna-cols-4">
									<div class="ashna-field">
										<label>برچسب نمایشی (فارسی)</label>
										<input type="text" name="<?php echo esc_attr( $prefix . '[label]' ); ?>" value="<?php echo esc_attr( $label ); ?>" data-rf-prop="label" placeholder="مثلاً: کد ملی" />
									</div>
									<div class="ashna-field">
										<label>کلید متا (Meta Key انگلیسی)</label>
										<input type="text" name="<?php echo esc_attr( $prefix . '[meta_key]' ); ?>" value="<?php echo esc_attr( $meta_key ); ?>" dir="ltr" data-rf-prop="meta_key" placeholder="national_code" />
									</div>
									<div class="ashna-field">
										<label>نوع فیلد</label>
										<select name="<?php echo esc_attr( $prefix . '[type]' ); ?>" data-rf-prop="type">
											<?php foreach ( $rf_type_labels as $t_key => $t_label ) : ?>
												<option value="<?php echo esc_attr( $t_key ); ?>" <?php selected( $type, $t_key ); ?>><?php echo esc_html( $t_label ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
									<div class="ashna-field">
										<label>وضعیت تکمیل</label>
										<select name="<?php echo esc_attr( $prefix . '[requirement]' ); ?>" data-rf-prop="requirement">
											<option value="optional" <?php selected( $req, 'optional' ); ?>>اختیاری</option>
											<option value="required" <?php selected( $req, 'required' ); ?>>الزامی</option>
										</select>
									</div>
								</div>

								<div class="ashna-fields-grid ashna-cols-4" style="margin-top:10px;">
									<div class="ashna-field">
										<label>عرض در فرم</label>
										<select name="<?php echo esc_attr( $prefix . '[width]' ); ?>" data-rf-prop="width">
											<option value="full" <?php selected( $width, 'full' ); ?>>تمام‌عرض (۱۰۰٪)</option>
											<option value="half" <?php selected( $width, 'half' ); ?>>نیم‌عرض (۵۰٪)</option>
										</select>
									</div>
									<div class="ashna-field">
										<label>متن راهنما (Placeholder)</label>
										<input type="text" name="<?php echo esc_attr( $prefix . '[placeholder]' ); ?>" value="<?php echo esc_attr( isset( $field['placeholder'] ) ? (string) $field['placeholder'] : '' ); ?>" data-rf-prop="placeholder" />
									</div>
									<div class="ashna-field ashna-rf-len-wrap">
										<label>حداقل طول</label>
										<input type="number" min="0" max="2000" name="<?php echo esc_attr( $prefix . '[min_len]' ); ?>" value="<?php echo esc_attr( (string) ( isset( $field['min_len'] ) ? (int) $field['min_len'] : 0 ) ); ?>" dir="ltr" data-rf-prop="min_len" />
									</div>
									<div class="ashna-field ashna-rf-len-wrap">
										<label>حداکثر طول</label>
										<input type="number" min="1" max="2000" name="<?php echo esc_attr( $prefix . '[max_len]' ); ?>" value="<?php echo esc_attr( (string) ( isset( $field['max_len'] ) ? (int) $field['max_len'] : 200 ) ); ?>" dir="ltr" data-rf-prop="max_len" />
									</div>
								</div>

								<div class="ashna-field" style="margin-top:10px;">
									<label>توضیح راهنمای زیر فیلد (اختیاری)</label>
									<input type="text" name="<?php echo esc_attr( $prefix . '[description]' ); ?>" value="<?php echo esc_attr( isset( $field['description'] ) ? (string) $field['description'] : '' ); ?>" data-rf-prop="description" />
								</div>

								<div class="ashna-field ashna-rf-options-wrap" style="margin-top:10px; <?php echo $has_options ? '' : 'display:none;'; ?>">
									<label>گزینه‌ها (هر گزینه در یک خط — فرمت دلخواه: <code>value|برچسب</code> یا فقط متن گزینه)</label>
									<textarea rows="3" name="<?php echo esc_attr( $prefix . '[options]' ); ?>" data-rf-prop="options" placeholder="google|جستجو در گوگل&#10;instagram|اینستاگرام"><?php echo esc_textarea( $options_text ); ?></textarea>
								</div>

								<div class="ashna-rf-switches-grid" style="margin-top:12px;">
									<label class="ashna-rf-mini-switch ashna-rf-unique-wrap" style="<?php echo $unique_ok ? '' : 'display:none;'; ?>">
										<input type="hidden" name="<?php echo esc_attr( $prefix . '[unique]' ); ?>" value="0" data-rf-prop="unique" />
										<input type="checkbox" name="<?php echo esc_attr( $prefix . '[unique]' ); ?>" value="1" data-rf-prop="unique" <?php checked( ! empty( $field['unique'] ), true ); ?> />
										<span>مقدار یکتا (عدم ثبت تکراری)</span>
									</label>
									<label class="ashna-rf-mini-switch">
										<input type="hidden" name="<?php echo esc_attr( $prefix . '[show_in_profile]' ); ?>" value="0" data-rf-prop="show_in_profile" />
										<input type="checkbox" name="<?php echo esc_attr( $prefix . '[show_in_profile]' ); ?>" value="1" data-rf-prop="show_in_profile" <?php checked( ! array_key_exists( 'show_in_profile', $field ) || ! empty( $field['show_in_profile'] ), true ); ?> />
										<span>نمایش در پروفایل پیشخوان</span>
									</label>
									<label class="ashna-rf-mini-switch">
										<input type="hidden" name="<?php echo esc_attr( $prefix . '[show_in_myaccount]' ); ?>" value="0" data-rf-prop="show_in_myaccount" />
										<input type="checkbox" name="<?php echo esc_attr( $prefix . '[show_in_myaccount]' ); ?>" value="1" data-rf-prop="show_in_myaccount" <?php checked( ! array_key_exists( 'show_in_myaccount', $field ) || ! empty( $field['show_in_myaccount'] ), true ); ?> />
										<span>نمایش در حساب ووکامرس</span>
									</label>
									<label class="ashna-rf-mini-switch">
										<input type="hidden" name="<?php echo esc_attr( $prefix . '[editable_by_user]' ); ?>" value="0" data-rf-prop="editable_by_user" />
										<input type="checkbox" name="<?php echo esc_attr( $prefix . '[editable_by_user]' ); ?>" value="1" data-rf-prop="editable_by_user" <?php checked( ! array_key_exists( 'editable_by_user', $field ) || ! empty( $field['editable_by_user'] ), true ); ?> />
										<span>قابل ویرایش توسط کاربر</span>
									</label>
								</div>
							</div>
						</div>
						<?php
					};
					?>

					<!-- Section 4.1 (Full-width): Custom Registration Fields Builder (Step 3 Post-OTP) -->
					<div class="ashna-card ashna-af-reg-fields-card" id="ashna-reg-fields-card" style="margin-top:16px; <?php echo empty( $settings['auto_register'] ) ? 'display:none;' : ''; ?>">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-purple">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
								</span>
								<div>
									<h2>۴.۱. فیلدساز مرحله تکمیل ثبت‌نام (گام سوم پس از تایید کد)</h2>
									<p>دریافت کد ملی، تاریخ تولد شمسی، نحوه آشنایی و فیلدهای دلخواه از کاربران جدید بلافاصله بعد از تایید کد OTP و نمایش در پروفایل پیشخوان</p>
								</div>
							</div>
							<span class="ashna-pill <?php echo $rf_active_cnt > 0 ? 'is-ok' : 'is-muted'; ?>" id="ashna-rf-count-pill">
								<?php echo $rf_active_cnt > 0 ? esc_html( sprintf( '%d فیلد فعال', $rf_active_cnt ) ) : 'بدون فیلد سفارشی'; ?>
							</span>
						</div>

						<div class="ashna-fields-grid ashna-cols-3">
							<div class="ashna-field">
								<label for="reg_completion_title">عنوان مرحله تکمیل ثبت‌نام</label>
								<input type="text" name="ashna[reg_completion_title]" id="reg_completion_title" value="<?php echo esc_attr( isset( $settings['reg_completion_title'] ) ? $settings['reg_completion_title'] : 'تکمیل اطلاعات ثبت‌نام' ); ?>" />
							</div>
							<div class="ashna-field">
								<label for="reg_completion_subtitle">زیرعنوان راهنما</label>
								<input type="text" name="ashna[reg_completion_subtitle]" id="reg_completion_subtitle" value="<?php echo esc_attr( isset( $settings['reg_completion_subtitle'] ) ? $settings['reg_completion_subtitle'] : 'برای ساخت حساب کاربری خود، مشخصات زیر را وارد کنید.' ); ?>" />
							</div>
							<div class="ashna-field">
								<label for="reg_completion_btn_text">متن دکمه نهایی ثبت‌نام</label>
								<input type="text" name="ashna[reg_completion_btn_text]" id="reg_completion_btn_text" value="<?php echo esc_attr( isset( $settings['reg_completion_btn_text'] ) ? $settings['reg_completion_btn_text'] : 'تکمیل ثبت‌نام و ورود' ); ?>" />
							</div>
						</div>

						<div id="ashna-reg-fields-builder" data-presets="<?php echo esc_attr( (string) wp_json_encode( $rf_presets ) ); ?>" data-type-labels="<?php echo esc_attr( (string) wp_json_encode( $rf_type_labels ) ); ?>">
							<div class="ashna-rf-toolbar">
								<div class="ashna-rf-presets">
									<span class="ashna-rf-toolbar-label">افزودن سریع:</span>
									<?php foreach ( $rf_presets as $p_key => $p_def ) : ?>
										<button type="button" class="ashna-btn-secondary ashna-rf-preset-btn" data-rf-preset="<?php echo esc_attr( $p_key ); ?>">
											<?php echo esc_html( isset( $rf_preset_labels[ $p_key ] ) ? $rf_preset_labels[ $p_key ] : '+ ' . $p_def['label'] ); ?>
										</button>
									<?php endforeach; ?>
								</div>
								<button type="button" class="ashna-btn-save ashna-rf-add-btn" id="ashna-rf-add-custom">+ افزودن فیلد دلخواه</button>
							</div>

							<div class="ashna-rf-list" id="ashna-rf-list">
								<?php foreach ( $rf_fields as $rf_idx => $rf_field ) : ?>
									<?php $rf_render_item( $rf_idx, $rf_field, false ); ?>
								<?php endforeach; ?>
							</div>

							<div class="ashna-rf-empty" id="ashna-rf-empty" style="<?php echo empty( $rf_fields ) ? '' : 'display:none;'; ?>">
								هنوز هیچ فیلد سفارشی اضافه نشده است. برای افزودن، یکی از قالب‌های آماده بالا را بزنید یا یک فیلد دلخواه بسازید.
							</div>

							<script type="text/html" id="ashna-reg-field-tpl">
								<?php
								$rf_render_item(
									'__INDEX__',
									array(
										'id'                => '',
										'meta_key'          => '',
										'label'             => 'فیلد جدید',
										'type'              => 'text',
										'requirement'       => 'optional',
										'enabled'           => 1,
										'placeholder'       => '',
										'description'       => '',
										'options'           => array(),
										'width'             => 'full',
										'unique'            => 0,
										'show_in_profile'   => 1,
										'show_in_myaccount' => 1,
										'editable_by_user'  => 1,
										'min_len'           => 0,
										'max_len'           => 200,
									),
									false
								);
								?>
							</script>
						</div>
					</div>

					<!-- Section 6 (Full-width compact 3-col): Session & WordPress/Plugin Compatibility -->
					<div class="ashna-card ashna-af-session-card" id="ashna-session-settings" style="margin-top:16px;">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-cyan">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
								</span>
								<div>
									<h2>۶. تنظیمات نشست و هماهنگی با افزونه‌ها</h2>
									<p>مدیریت ماندگاری لاگین در مرورگر و رعایت فیلترهای امنیتی و ریدایرکت سایر افزونه‌ها</p>
								</div>
							</div>
						</div>

						<div class="ashna-af-session-grid">
							<div class="ashna-af-session-col">
								<div class="ashna-af-session-top">
									<div class="ashna-switch-text">
										<strong>ماندن در حساب روی این دستگاه</strong>
										<p>ساخت نشست استاندارد وردپرس («مرا به خاطر بسپار»)</p>
									</div>
									<label class="ashna-switch">
										<input type="checkbox" name="ashna[session_remember]" id="session_remember" value="1" <?php checked( ! empty( $settings['session_remember'] ), true ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>
								<div class="ashna-af-session-days <?php echo empty( $settings['session_remember'] ) ? 'is-muted-field' : ''; ?>" id="ashna-session-days-wrap">
									<label for="session_days">مدت ماندگاری نشست:</label>
									<div class="ashna-af-days-input">
										<input type="text" inputmode="numeric" name="ashna[session_days]" id="session_days" value="<?php echo esc_attr( (string) $settings['session_days'] ); ?>" dir="ltr" />
										<span>روز</span>
									</div>
								</div>
							</div>

							<div class="ashna-switch-row" style="margin:0;">
								<div class="ashna-switch-text">
									<strong>رعایت قوانین ورود افزونه‌های دیگر</strong>
									<p>جلوگیری از ورود حساب‌های مسدود، قفل یا در انتظار تأیید سایر افزونه‌های امنیتی</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[respect_login_gates]" value="1" <?php checked( ! empty( $settings['respect_login_gates'] ), true ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>

							<div class="ashna-switch-row" style="margin:0;">
								<div class="ashna-switch-text">
									<strong>رعایت مسیر بعد از ورودِ ووکامرس و افزونه‌ها</strong>
									<p>اعمال فیلتر ریدایرکت وردپرس، ووکامرس و فروشندگان دکان</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[respect_plugin_redirects]" value="1" <?php checked( ! empty( $settings['respect_plugin_redirects'] ), true ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>
						</div>
					</div>
				</section>
