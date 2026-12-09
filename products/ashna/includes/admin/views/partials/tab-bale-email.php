<?php
/**
 * Admin Settings Partial: tab-bale-email.php (v2.5.0 Creative Progressive Disclosure + Human Copy)
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$bale_mode         = isset( $settings['bale_mode'] ) ? (string) $settings['bale_mode'] : 'safir';
$be_bale_api_key   = isset( $settings['bale_api_key'] ) ? trim( (string) $settings['bale_api_key'] ) : '';
$be_bale_bot_id    = isset( $settings['bale_bot_id'] ) ? trim( (string) $settings['bale_bot_id'] ) : '';
$be_bale_bot_token = isset( $settings['bale_bot_token'] ) ? trim( (string) $settings['bale_bot_token'] ) : '';

if ( 'bot' === $bale_mode ) {
	$be_bale_ready      = '' !== $be_bale_bot_token;
	$be_pill_bale_class = $be_bale_ready ? 'is-green' : 'is-amber';
	$be_pill_bale_text  = $be_bale_ready ? 'بله: ربات آماده' : 'بله: در انتظار توکن ربات';
} else {
	$be_bale_ready      = '' !== $be_bale_api_key && '' !== $be_bale_bot_id;
	$be_pill_bale_class = $be_bale_ready ? 'is-green' : 'is-amber';
	$be_pill_bale_text  = $be_bale_ready ? 'بله: سفیر v3 آماده' : 'بله: در انتظار کلید سفیر';
}

$be_msgway_key        = isset( $settings['msgway_api_key'] ) ? trim( (string) $settings['msgway_api_key'] ) : '';
$be_msgway_tpl        = isset( $settings['msgway_messenger_template_id'] ) ? trim( (string) $settings['msgway_messenger_template_id'] ) : '';
$be_msgway_ready      = '' !== $be_msgway_key && '' !== $be_msgway_tpl;
$be_pill_msgway_class = $be_msgway_ready ? 'is-green' : 'is-muted';
$be_pill_msgway_text  = $be_msgway_ready ? 'راه‌پیام: آماده' : 'راه‌پیام: تنظیم‌نشده';

$be_email_from       = isset( $settings['email_from_address'] ) ? trim( (string) $settings['email_from_address'] ) : '';
$be_email_name       = isset( $settings['email_from_name'] ) ? trim( (string) $settings['email_from_name'] ) : '';
$be_email_custom     = '' !== $be_email_from || '' !== $be_email_name;
$be_pill_email_class = $be_email_custom ? 'is-blue' : 'is-muted';
$be_pill_email_text  = $be_email_custom ? 'ایمیل: فرستنده سفارشی' : 'ایمیل: پیش‌فرض سایت';

$be_route_labels         = array(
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
$be_cur_login_mode       = isset( $settings['login_mode'] ) ? (string) $settings['login_mode'] : 'phone_and_email';
$be_cur_channel          = isset( $settings['mobile_delivery_channel'] ) ? (string) $settings['mobile_delivery_channel'] : 'sms_fallback_bale';
$be_cur_route            = isset( $be_route_labels[ $be_cur_channel ] ) ? $be_route_labels[ $be_cur_channel ] : $be_cur_channel;
$be_route_uses_messenger = ( 'sms' !== $be_cur_channel );

$be_tg_on       = ! empty( $settings['telegram_enabled'] );
$be_tg_mode     = isset( $settings['telegram_mode'] ) ? (string) $settings['telegram_mode'] : 'gateway';
$be_tg_ready    = $be_tg_on && ( 'bot' === $be_tg_mode ? '' !== trim( (string) $settings['telegram_bot_token'] ) : '' !== trim( (string) $settings['telegram_gateway_token'] ) );
$be_wa_on       = ! empty( $settings['whatsapp_enabled'] );
$be_wa_ready    = $be_wa_on && '' !== trim( (string) $settings['whatsapp_access_token'] ) && '' !== trim( (string) $settings['whatsapp_phone_number_id'] ) && '' !== trim( (string) $settings['whatsapp_template_name'] );
$be_eitaa_on    = ! empty( $settings['eitaa_enabled'] );
$be_eitaa_ready = $be_eitaa_on && ( 'bot' === (string) $settings['eitaa_mode'] ? '' !== trim( (string) $settings['eitaa_bot_token'] ) : ( '' !== $be_msgway_key && absint( $settings['eitaa_msgway_provider'] ) > 0 ) );
$be_rubika_on   = ! empty( $settings['rubika_enabled'] );
$be_rubika_ready = $be_rubika_on && ( 'bot' === (string) $settings['rubika_mode'] ? '' !== trim( (string) $settings['rubika_bot_token'] ) : ( '' !== $be_msgway_key && absint( $settings['rubika_msgway_provider'] ) > 0 ) );

$be_intl_ready_count    = ( $be_tg_ready ? 1 : 0 ) + ( $be_wa_ready ? 1 : 0 );
$be_iranian_ready_count = ( $be_eitaa_ready ? 1 : 0 ) + ( $be_rubika_ready ? 1 : 0 );

if ( 'email_only' === $be_cur_login_mode ) {
	$be_pill_route_class = 'is-blue';
	$be_pill_route_text  = 'مسیر فعال: فقط ایمیل';
} else {
	$be_pill_route_class = $be_route_uses_messenger ? 'is-purple' : 'is-muted';
	$be_pill_route_text  = 'مسیر فعال: ' . $be_cur_route;
}

$be_messengers_excluded = ( 'email_only' === $be_cur_login_mode || 'sms' === $be_cur_channel );
$be_notice_html         = 'email_only' === $be_cur_login_mode
	? 'در تب «روش و مسیر ورود»، حالت ورود روی <strong>فقط ایمیل</strong> است؛ پیام‌رسان‌های بله و راه‌پیام فعلاً در مسیر ارسال قرار ندارند و فقط تنظیمات ایمیل استفاده می‌شود.'
	: 'در تب «روش و مسیر ورود»، کانال ارسال موبایل روی <strong>فقط پیامک (SMS)</strong> است؛ برای ارسال کد از طریق بله یا پیام‌رسان‌های ایرانی، مسیر ارسال را تغییر دهید.';
?>
				<section class="ashna-panel" id="ashna-tab-bale_email">
					<!-- Compact Header & Live Channels Summary -->
					<header class="ashna-be-header" data-page-hero="bale_email">
						<div class="ashna-be-header-copy">
							<h2>پیام‌رسان‌ها و ایمیل</h2>
							<p class="ashna-be-subtitle">اتصال پیام‌رسان بله، سرویس راه‌پیام (ایتا، روبیکا، بله، گپ، آی‌گپ) و تنظیمات ارسال ایمیل کد تایید.</p>
						</div>
						<div class="ashna-be-summary-pills" aria-label="خلاصه وضعیت پیام‌رسان‌ها و ایمیل">
							<span class="ashna-be-pill <?php echo esc_attr( $be_pill_bale_class ); ?>" id="ashna-be-pill-bale"><?php echo esc_html( $be_pill_bale_text ); ?></span>
							<span class="ashna-be-pill <?php echo esc_attr( $be_pill_msgway_class ); ?>" id="ashna-be-pill-msgway"><?php echo esc_html( $be_pill_msgway_text ); ?></span>
							<span class="ashna-be-pill <?php echo $be_iranian_ready_count > 0 ? 'is-green' : 'is-muted'; ?>" id="ashna-be-pill-iranian"><?php echo $be_iranian_ready_count > 0 ? esc_html( sprintf( 'ایتا/روبیکا: %d آماده', $be_iranian_ready_count ) ) : 'ایتا/روبیکا: خاموش'; ?></span>
							<span class="ashna-be-pill <?php echo $be_intl_ready_count > 0 ? 'is-green' : 'is-muted'; ?>" id="ashna-be-pill-intl"><?php echo $be_intl_ready_count > 0 ? esc_html( sprintf( 'تلگرام/واتساپ: %d آماده', $be_intl_ready_count ) ) : 'تلگرام/واتساپ: خاموش'; ?></span>
							<span class="ashna-be-pill <?php echo esc_attr( $be_pill_email_class ); ?>" id="ashna-be-pill-email"><?php echo esc_html( $be_pill_email_text ); ?></span>
							<span class="ashna-be-pill <?php echo esc_attr( $be_pill_route_class ); ?>" id="ashna-be-pill-route"><?php echo esc_html( $be_pill_route_text ); ?></span>
						</div>
					</header>

					<div class="ashna-be-channel-notice" id="ashna-be-channel-notice" <?php echo $be_messengers_excluded ? '' : 'hidden'; ?>>
						<div class="ashna-be-channel-notice-copy">
							<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
							<span id="ashna-be-channel-notice-text"><?php echo wp_kses( $be_notice_html, array( 'strong' => array() ) ); ?></span>
						</div>
						<button type="button" class="ashna-btn-secondary" data-ashna-jump-tab="auth_flow" data-ashna-jump-target="ashna-mobile-strategy-card">تغییر مسیر ارسال</button>
					</div>
					<div class="ashna-bento-row">
						<!-- Box 1: Bale Messenger (Safir OTP vs Bot API with Progressive Disclosure) -->
						<div class="ashna-card ashna-col-6 ashna-be-bale-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-flow-node is-bale ashna-be-card-logo">
										<?php echo Ashna_Helper::get_bale_logo_svg( 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									</span>
									<div>
										<h2>ارسال کد در پیام‌رسان بله</h2>
										<p>کاهش چشمگیر هزینه پیامک با ارسال کد تایید در حساب کاربری بله</p>
									</div>
								</div>
								<span class="ashna-pill is-ok">تعرفه اقتصادی</span>
							</div>

							<label class="ashna-section-label">روش اتصال به پیام‌رسان بله را انتخاب کنید</label>
							<div class="ashna-choice-grid ashna-cols-2">
								<label class="ashna-choice-card <?php echo 'safir' === $bale_mode ? 'selected' : ''; ?>">
									<input type="radio" name="ashna[bale_mode]" value="safir" <?php checked( $bale_mode, 'safir' ); ?> />
									<div class="ashna-choice-card-top">
										<div class="ashna-flow-icons is-compact" title="سفیر بله ← شماره موبایل">
											<span class="ashna-flow-node is-bale">
												<?php echo Ashna_Helper::get_bale_logo_svg( 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</span>
											<span class="ashna-flow-sep">
												<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
											</span>
											<span class="ashna-flow-node is-phone">
												<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
											</span>
										</div>
										<div class="ashna-choice-top-left">
											<span class="ashna-choice-check"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>
										</div>
									</div>
									<div class="ashna-choice-body">
										<strong>سفیر بله (Safir OTP)</strong>
										<small>ارسال مستقیم کد تایید به شماره موبایل کاربر در بله</small>
									</div>
								</label>

								<label class="ashna-choice-card <?php echo 'bot' === $bale_mode ? 'selected' : ''; ?>">
									<input type="radio" name="ashna[bale_mode]" value="bot" <?php checked( $bale_mode, 'bot' ); ?> />
									<div class="ashna-choice-card-top">
										<div class="ashna-flow-icons is-compact" title="پیام‌رسان بله + ربات بله">
											<span class="ashna-flow-node is-bale">
												<?php echo Ashna_Helper::get_bale_logo_svg( 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</span>
											<span class="ashna-flow-sep">+</span>
											<span class="ashna-flow-node is-sms">
												<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4"/><line x1="8" y1="16" x2="8.01" y2="16"/><line x1="16" y1="16" x2="16.01" y2="16"/></svg>
											</span>
										</div>
										<div class="ashna-choice-top-left">
											<span class="ashna-choice-check"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>
										</div>
									</div>
									<div class="ashna-choice-body">
										<strong>ربات بله (Bot API)</strong>
										<small>ارسال پیام از طریق توکن بازوی اختصاصی شما در بله</small>
									</div>
								</label>
							</div>

							<!-- Safir v3 Fields -->
							<div id="ashna-bale-safir-box" <?php echo 'safir' === $bale_mode ? '' : 'style="display:none;"'; ?>>
								<?php if ( empty( $settings['bale_api_key'] ) && ( ! empty( $settings['bale_client_id'] ) || in_array( $settings['mobile_delivery_channel'], array( 'bale', 'bale_fallback_sms', 'sms_fallback_bale', 'both' ), true ) ) ) : ?>
									<div class="ashna-info-note is-warning">
										<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
										<span>برای ارسال با سفیر نسخه‌ی ۳، کلید دسترسی (api-access-key) و شناسه بازو را از پنل کسب‌وکار بله وارد کنید. Client ID و Client Secret نسخه‌ی قبلی سفیر دیگر کار نمی‌کنند.</span>
									</div>
								<?php endif; ?>
								<div class="ashna-fields-grid ashna-cols-2">
									<div class="ashna-field">
										<label for="bale_api_key">کلید دسترسی سفیر (api-access-key)</label>
										<input type="text" name="ashna[bale_api_key]" id="bale_api_key" value="<?php echo esc_attr( $settings['bale_api_key'] ); ?>" dir="ltr" placeholder="api-access-key" />
									</div>
									<div class="ashna-field">
										<label for="bale_bot_id">شناسه عددی بازو (bot_id)</label>
										<input type="text" inputmode="numeric" name="ashna[bale_bot_id]" id="bale_bot_id" value="<?php echo esc_attr( $settings['bale_bot_id'] ); ?>" dir="ltr" placeholder="123456789" />
									</div>
								</div>
								<div class="ashna-info-note">
									<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
									<span>سفیر نسخه‌ی ۳: کلید و شناسه‌ی بازو را بعد از ساخت سفیر در <code>business.bale.ai</code> می‌گیرید. کد از طرف بازوی رسمی «رمز یکبارمصرف» بله با نام بازوی شما ارسال می‌شود.</span>
								</div>
							</div>

							<!-- Bot Mode Fields -->
							<div id="ashna-bale-bot-box" <?php echo 'bot' === $bale_mode ? '' : 'style="display:none;"'; ?>>
								<div class="ashna-field">
									<label for="bale_bot_token">توکن بازوی بله (Bot Token)</label>
									<input type="text" name="ashna[bale_bot_token]" id="bale_bot_token" value="<?php echo esc_attr( $settings['bale_bot_token'] ); ?>" dir="ltr" placeholder="123456789:ABCDEF..." />
								</div>

								<div class="ashna-field">
									<label for="bale_message_template">متن پیام ارسالی ربات (متغیرها: <code>{code}</code>، <code>{site_name}</code>، <code>{expiry}</code>)</label>
									<textarea name="ashna[bale_message_template]" id="bale_message_template" rows="2"><?php echo esc_textarea( $settings['bale_message_template'] ); ?></textarea>
								</div>
							</div>
						</div>

						<!-- Box 2: Email OTP Configuration -->
						<div class="ashna-card ashna-col-6 ashna-be-email-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-blue">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
									</span>
									<div>
										<h2>ارسال کد تایید به ایمیل</h2>
										<p>قالب گرافیکی ایمیل برای کاربرانی که با آدرس ایمیل وارد می‌شوند</p>
									</div>
								</div>
								<span class="ashna-pill is-info">رایگان و فوری</span>
							</div>

							<div class="ashna-fields-grid ashna-cols-2">
								<div class="ashna-field">
									<label for="email_from_name">نام فرستنده</label>
									<input type="text" name="ashna[email_from_name]" id="email_from_name" value="<?php echo esc_attr( $settings['email_from_name'] ); ?>" placeholder="مثلاً: فروشگاه شما" />
								</div>
								<div class="ashna-field">
									<label for="email_from_address">ایمیل فرستنده</label>
									<input type="text" name="ashna[email_from_address]" id="email_from_address" value="<?php echo esc_attr( $settings['email_from_address'] ); ?>" dir="ltr" placeholder="noreply@yoursite.com" />
								</div>
								<div class="ashna-field">
									<label for="email_subject">عنوان ایمیل</label>
									<input type="text" name="ashna[email_subject]" id="email_subject" value="<?php echo esc_attr( $settings['email_subject'] ); ?>" />
								</div>
								<div class="ashna-field">
									<label for="email_heading">تیتر خوش‌آمدگویی داخل ایمیل</label>
									<input type="text" name="ashna[email_heading]" id="email_heading" value="<?php echo esc_attr( $settings['email_heading'] ); ?>" />
								</div>
							</div>

							<div class="ashna-field ashna-be-email-body-field">
								<label for="email_body_text">متن پیام ایمیل (متغیرها: <code>{site_name}</code>، <code>{code}</code>، <code>{expiry}</code>)</label>
								<textarea name="ashna[email_body_text]" id="email_body_text" rows="2"><?php echo esc_textarea( $settings['email_body_text'] ); ?></textarea>
							</div>

							<div class="ashna-info-note">
								<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
								<span>رنگ دکمه و کادر کد در ایمیل، خودکار با رنگ برند شما در تب «طراحی ظاهر» هماهنگ می‌شود. <button type="button" class="ashna-inline-jump-link" data-ashna-jump-tab="appearance_studio" data-ashna-jump-target="primary_color">تغییر رنگ برند ←</button></span>
							</div>
						</div>
					</div>

					<?php $msgway_mode = isset( $settings['msgway_messenger_mode'] ) ? $settings['msgway_messenger_mode'] : 'smart'; ?>
					<!-- Rahpayam (MsgWay): Iranian messengers + SMS through one API -->
					<div class="ashna-card ashna-be-msgway-card" id="ashna-msgway-card">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-green">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
								</span>
								<div>
									<div class="ashna-title-with-help"><h2>پیام‌رسان‌های ایرانی با راه‌پیام</h2><button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: پیام‌رسان‌های ایرانی با راه‌پیام"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">ارسال کد در ایتا، روبیکا، بله، گپ و آی‌گپ با یک کلید؛ پیامک راه‌پیام هم به‌عنوان درگاه پیامک قابل انتخاب است</span></button></div>
									<p class="ashna-help-source" data-help-source="true">ارسال کد در ایتا، روبیکا، بله، گپ و آی‌گپ با یک کلید؛ پیامک راه‌پیام هم به‌عنوان درگاه پیامک قابل انتخاب است</p>
								</div>
							</div>
							<span class="ashna-pill is-ok">یک API، پنج پیام‌رسان</span>
						</div>

						<div class="ashna-be-subgroup-label">تنظیمات پیام‌رسان‌های ایرانی</div>
						<div class="ashna-fields-grid ashna-cols-3">
							<div class="ashna-field">
								<label for="msgway_api_key">کلید API راه‌پیام (apiKey)</label>
								<input type="text" name="ashna[msgway_api_key]" id="msgway_api_key" value="<?php echo esc_attr( $settings['msgway_api_key'] ); ?>" dir="ltr" placeholder="msgway.com ← پروژه‌ها" />
							</div>
							<div class="ashna-field">
								<label for="msgway_messenger_mode">مسیر ارسال در پیام‌رسان‌ها<span class="ashna-help-tip" data-help-tip="true" role="button" tabindex="0" aria-expanded="false" aria-label="راهنما: مسیر ارسال در پیام‌رسان‌ها"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">در حالت هوشمند، راه‌پیام از بین پیام‌رسان‌هایی که در پنلش فعال کرده‌اید مسیر را انتخاب می‌کند.</span></span></label>
								<select name="ashna[msgway_messenger_mode]" id="msgway_messenger_mode">
									<option value="smart" <?php selected( $msgway_mode, 'smart' ); ?>>ارسال هوشمند راه‌پیام (پیشنهادی)</option>
									<option value="gap" <?php selected( $msgway_mode, 'gap' ); ?>>فقط پیام‌رسان گپ</option>
									<option value="igap" <?php selected( $msgway_mode, 'igap' ); ?>>فقط پیام‌رسان آی‌گپ</option>
									<option value="custom" <?php selected( $msgway_mode, 'custom' ); ?>>پیام‌رسان دیگر (ایتا، بله، روبیکا) با شناسه</option>
								</select>
								<small class="ashna-help-source" data-help-source="true">در حالت هوشمند، راه‌پیام از بین پیام‌رسان‌هایی که در پنلش فعال کرده‌اید مسیر را انتخاب می‌کند.</small>
							</div>
							<div class="ashna-field">
								<label for="msgway_messenger_template_id">شناسه الگوی پیام‌رسان (templateID)</label>
								<input type="text" inputmode="numeric" name="ashna[msgway_messenger_template_id]" id="msgway_messenger_template_id" value="<?php echo esc_attr( $settings['msgway_messenger_template_id'] ); ?>" dir="ltr" placeholder="مثلاً 10" />
							</div>
							<div class="ashna-field" id="msgway-provider-wrap" <?php echo 'custom' === $msgway_mode ? '' : 'style="display:none;"'; ?>>
								<label for="msgway_messenger_provider">شناسه پیام‌رسان در راه‌پیام (provider)</label>
								<input type="text" inputmode="numeric" name="ashna[msgway_messenger_provider]" id="msgway_messenger_provider" value="<?php echo esc_attr( (string) $settings['msgway_messenger_provider'] ); ?>" dir="ltr" placeholder="از مستندات پنل راه‌پیام" />
							</div>
						</div>

						<div class="ashna-be-msgway-sms-group">
							<div class="ashna-be-subgroup-label">تنظیمات پیامک راه‌پیام <span>(اختیاری — فقط در صورت انتخاب راه‌پیام به‌عنوان درگاه پیامک)</span></div>
							<div class="ashna-fields-grid ashna-cols-2">
								<div class="ashna-field">
									<label for="msgway_sms_template_id">شناسه الگوی پیامک راه‌پیام</label>
									<input type="text" inputmode="numeric" name="ashna[msgway_sms_template_id]" id="msgway_sms_template_id" value="<?php echo esc_attr( $settings['msgway_sms_template_id'] ); ?>" dir="ltr" placeholder="مثلاً 3 (الگوی پیش‌فرض کد تایید)" />
								</div>
								<div class="ashna-field">
									<label for="msgway_sms_line">خط ارسال پیامک راه‌پیام</label>
									<select name="ashna[msgway_sms_line]" id="msgway_sms_line">
										<?php
										$msgway_lines = array(
											0 => 'پیش‌فرض راه‌پیام',
											1 => 'سرشماره 3000',
											2 => 'سرشماره 2000',
											3 => 'سرشماره 9000',
											4 => 'سرشماره 5000',
											5 => 'سرشماره 50004',
										);
										foreach ( $msgway_lines as $line_id => $line_label ) :
											?>
											<option value="<?php echo esc_attr( (string) $line_id ); ?>" <?php selected( (int) $settings['msgway_sms_line'], $line_id ); ?>><?php echo esc_html( $line_label ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
						</div>

						<div class="ashna-info-note">
							<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
							<span>برای استفاده، در تب «روش و مسیر ورود» یکی از گزینه‌های «پیام‌رسان‌های ایرانی» را انتخاب کنید. الگوها باید در پنل راه‌پیام تأیید شده باشند. کد تایید را خود آشنا می‌سازد و بررسی می‌کند.</span>
						</div>
					</div>

					<!-- International Messengers Bento Row (Telegram + WhatsApp Cloud API) -->
					<div class="ashna-bento-row" style="margin-top:16px;">
						<!-- Telegram Card -->
						<div class="ashna-card ashna-col-6 ashna-be-channel-card <?php echo $be_tg_on ? 'is-enabled' : 'is-collapsed'; ?>" id="ashna-telegram-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-flow-node is-telegram" aria-hidden="true">
										<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
									</span>
									<div>
										<h2>تلگرام (Telegram OTP)</h2>
										<p>ارسال مستقیم کد به شماره کاربر (Gateway API) یا ربات رایگان تلگرام</p>
									</div>
								</div>
								<div class="ashna-be-card-ctrl">
									<span class="ashna-pill <?php echo $be_tg_ready ? 'is-ok' : ( $be_tg_on ? 'is-warn' : 'is-muted' ); ?>" id="ashna-be-tg-badge"><?php echo $be_tg_ready ? 'آماده ارسال' : ( $be_tg_on ? 'نیاز به توکن' : 'خاموش' ); ?></span>
									<label class="ashna-switch" title="فعال‌سازی کانال تلگرام">
										<input type="checkbox" name="ashna[telegram_enabled]" id="telegram_enabled" value="1" <?php checked( $be_tg_on, true ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>
							</div>

							<div class="ashna-be-toggle-body" id="ashna-telegram-config-body" style="<?php echo $be_tg_on ? '' : 'display:none;'; ?>">
								<button type="button" class="ashna-sso-card-edu-trigger" data-sso-edu-open="telegram_otp" aria-controls="ashna-sso-edu-modal" aria-haspopup="dialog" aria-expanded="false">
									<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/><path d="M8 7h8M8 11h6"/></svg>
									<span class="ashna-sso-card-edu-copy"><strong>راهنمای راه‌اندازی ارسال کد در تلگرام</strong><small>مراحل دریافت توکن Gateway / ربات + تفاوت با ورود تلگرام SSO</small></span>
									<span class="ashna-sso-card-edu-action">مشاهده ←</span>
								</button>
								<div class="ashna-choice-grid ashna-cols-2" style="margin-bottom:12px;">
									<label class="ashna-choice-card <?php echo 'gateway' === $be_tg_mode ? 'selected' : ''; ?>">
										<input type="radio" name="ashna[telegram_mode]" value="gateway" <?php checked( $be_tg_mode, 'gateway' ); ?> />
										<div class="ashna-choice-body">
											<strong>Telegram Gateway (رسمی)</strong>
											<small>ارسال به شماره موبایل بدون استارت ربات + عودت هزینه در عدم تحویل</small>
										</div>
									</label>
									<label class="ashna-choice-card <?php echo 'bot' === $be_tg_mode ? 'selected' : ''; ?>">
										<input type="radio" name="ashna[telegram_mode]" value="bot" <?php checked( $be_tg_mode, 'bot' ); ?> />
										<div class="ashna-choice-body">
											<strong>ربات رایگان تلگرام (Bot API)</strong>
											<small>ارسال رایگان به کاربرانی که ربات یا ورود تلگرام SSO دارند</small>
										</div>
									</label>
								</div>

								<div id="ashna-telegram-gateway-box" style="<?php echo 'gateway' === $be_tg_mode ? '' : 'display:none;'; ?>">
									<div class="ashna-fields-grid ashna-cols-2">
										<div class="ashna-field">
											<label for="telegram_gateway_token">توکن سرویس Telegram Gateway</label>
											<input type="text" name="ashna[telegram_gateway_token]" id="telegram_gateway_token" value="<?php echo esc_attr( $settings['telegram_gateway_token'] ); ?>" dir="ltr" placeholder="از fragment.com / gateway" />
										</div>
										<div class="ashna-field">
											<label for="telegram_gateway_ttl">مهلت تحویل و عودت خودکار (ثانیه)</label>
											<input type="number" min="30" max="3600" name="ashna[telegram_gateway_ttl]" id="telegram_gateway_ttl" value="<?php echo esc_attr( (string) $settings['telegram_gateway_ttl'] ); ?>" dir="ltr" />
										</div>
									</div>
								</div>

								<div id="ashna-telegram-bot-box" style="<?php echo 'bot' === $be_tg_mode ? '' : 'display:none;'; ?>">
									<div class="ashna-field">
										<label for="telegram_bot_token">توکن ربات تلگرام (Bot Token)</label>
										<input type="text" name="ashna[telegram_bot_token]" id="telegram_bot_token" value="<?php echo esc_attr( $settings['telegram_bot_token'] ); ?>" dir="ltr" placeholder="123456:ABC-DEF..." />
									</div>
									<div class="ashna-field" style="margin-top:10px;">
										<label for="telegram_message_template">متن پیام ربات (متغیرها: <code>{code}</code>، <code>{site_name}</code>، <code>{expiry}</code>)</label>
										<textarea name="ashna[telegram_message_template]" id="telegram_message_template" rows="2"><?php echo esc_textarea( $settings['telegram_message_template'] ); ?></textarea>
									</div>
								</div>
							</div>
						</div>

						<!-- WhatsApp Cloud API Card -->
						<div class="ashna-card ashna-col-6 ashna-be-channel-card <?php echo $be_wa_on ? 'is-enabled' : 'is-collapsed'; ?>" id="ashna-whatsapp-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-flow-node is-whatsapp" aria-hidden="true">
										<svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
									</span>
									<div>
										<h2>واتساپ (WhatsApp Cloud API)</h2>
										<p>ارسال با قالب رسمی Authentication متا (مناسب مشتریان بین‌المللی و پشتیبان)</p>
									</div>
								</div>
								<div class="ashna-be-card-ctrl">
									<span class="ashna-pill <?php echo $be_wa_ready ? 'is-ok' : ( $be_wa_on ? 'is-warn' : 'is-muted' ); ?>" id="ashna-be-wa-badge"><?php echo $be_wa_ready ? 'آماده ارسال' : ( $be_wa_on ? 'تنظیم ناقص' : 'خاموش' ); ?></span>
									<label class="ashna-switch" title="فعال‌سازی کانال واتساپ">
										<input type="checkbox" name="ashna[whatsapp_enabled]" id="whatsapp_enabled" value="1" <?php checked( $be_wa_on, true ); ?> />
										<span class="ashna-slider"></span>
									</label>
								</div>
							</div>

							<div class="ashna-be-toggle-body" id="ashna-whatsapp-config-body" style="<?php echo $be_wa_on ? '' : 'display:none;'; ?>">
								<button type="button" class="ashna-sso-card-edu-trigger" data-sso-edu-open="whatsapp_otp" aria-controls="ashna-sso-edu-modal" aria-haspopup="dialog" aria-expanded="false">
									<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/><path d="M8 7h8M8 11h6"/></svg>
									<span class="ashna-sso-card-edu-copy"><strong>راهنمای راه‌اندازی واتساپ (Cloud API)</strong><small>دریافت Phone Number ID، توکن دائمی و ساخت قالب Authentication</small></span>
									<span class="ashna-sso-card-edu-action">مشاهده ←</span>
								</button>
								<div class="ashna-fields-grid ashna-cols-2">
									<div class="ashna-field">
										<label for="whatsapp_phone_number_id">شناسه شماره (Phone Number ID)</label>
										<input type="text" name="ashna[whatsapp_phone_number_id]" id="whatsapp_phone_number_id" value="<?php echo esc_attr( $settings['whatsapp_phone_number_id'] ); ?>" dir="ltr" placeholder="104258..." />
									</div>
									<div class="ashna-field">
										<label for="whatsapp_access_token">توکن دسترسی Meta (Access Token)</label>
										<input type="text" name="ashna[whatsapp_access_token]" id="whatsapp_access_token" value="<?php echo esc_attr( $settings['whatsapp_access_token'] ); ?>" dir="ltr" placeholder="EAAG..." />
									</div>
									<div class="ashna-field">
										<label for="whatsapp_template_name">نام قالب تاییدشده (Template Name)</label>
										<input type="text" name="ashna[whatsapp_template_name]" id="whatsapp_template_name" value="<?php echo esc_attr( $settings['whatsapp_template_name'] ); ?>" dir="ltr" placeholder="auth_otp" />
									</div>
									<div class="ashna-field">
										<label for="whatsapp_template_lang">کد زبان قالب</label>
										<input type="text" name="ashna[whatsapp_template_lang]" id="whatsapp_template_lang" value="<?php echo esc_attr( $settings['whatsapp_template_lang'] ); ?>" dir="ltr" placeholder="en_US" />
									</div>
								</div>
								<div class="ashna-fields-grid ashna-cols-2" style="margin-top:10px;align-items:center;">
									<div class="ashna-field">
										<label for="whatsapp_api_version">نسخه Graph API</label>
										<input type="text" name="ashna[whatsapp_api_version]" id="whatsapp_api_version" value="<?php echo esc_attr( $settings['whatsapp_api_version'] ); ?>" dir="ltr" placeholder="v21.0" />
									</div>
									<div class="ashna-switch-row" style="margin:0;">
										<div class="ashna-switch-text">
											<strong>دکمه کپی کد در قالب</strong>
											<p>ارسال متغیر کد برای دکمه COPY_CODE / URL متا</p>
										</div>
										<label class="ashna-switch">
											<input type="checkbox" name="ashna[whatsapp_include_copy_btn]" value="1" <?php checked( ! empty( $settings['whatsapp_include_copy_btn'] ), true ); ?> />
											<span class="ashna-slider"></span>
										</label>
									</div>
								</div>
							</div>
						</div>
					</div>

					<!-- Direct Iranian Messengers Bento Row (Eitaa + Rubika) -->
					<div class="ashna-bento-row" style="margin-top:16px;">
						<?php
						$ashna_ir_messengers = array(
							'eitaa'  => array(
								'title'       => 'پیام‌رسان ایتا (Eitaa)',
								'desc'        => 'ارسال مستقیم به شماره با راه‌پیام یا از طریق ربات اختصاصی ایتایار',
								'node_class'  => 'is-eitaa',
								'bot_label'   => 'ربات ایتایار (رایگان)',
								'bot_hint'    => 'ارسال به کاربرانی که شناسه چت ایتای آن‌ها ذخیره شده است',
								'token_label' => 'توکن API ایتایار (eitaayar.ir)',
								'ready'       => $be_eitaa_ready,
								'on'          => $be_eitaa_on,
							),
							'rubika' => array(
								'title'       => 'پیام‌رسان روبیکا (Rubika)',
								'desc'        => 'ارسال به شماره موبایل با راه‌پیام یا ربات رسمی روبیکا v3',
								'node_class'  => 'is-rubika',
								'bot_label'   => 'ربات رسمی روبیکا v3',
								'bot_hint'    => 'ارسال از طریق botapi.rubika.ir با chat_id کاربر',
								'token_label' => 'توکن ربات روبیکا (Bot Token)',
								'ready'       => $be_rubika_ready,
								'on'          => $be_rubika_on,
							),
						);
						foreach ( $ashna_ir_messengers as $m_id => $m_meta ) :
							$m_mode = isset( $settings[ $m_id . '_mode' ] ) ? (string) $settings[ $m_id . '_mode' ] : 'msgway';
							?>
							<div class="ashna-card ashna-col-6 ashna-be-channel-card <?php echo $m_meta['on'] ? 'is-enabled' : 'is-collapsed'; ?>" id="ashna-<?php echo esc_attr( $m_id ); ?>-card">
								<div class="ashna-card-head">
									<div class="ashna-card-head-title">
										<span class="ashna-flow-node <?php echo esc_attr( $m_meta['node_class'] ); ?>" aria-hidden="true">
											<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
										</span>
										<div>
											<h2><?php echo esc_html( $m_meta['title'] ); ?></h2>
											<p><?php echo esc_html( $m_meta['desc'] ); ?></p>
										</div>
									</div>
									<div class="ashna-be-card-ctrl">
										<span class="ashna-pill <?php echo $m_meta['ready'] ? 'is-ok' : ( $m_meta['on'] ? 'is-warn' : 'is-muted' ); ?>" id="ashna-be-<?php echo esc_attr( $m_id ); ?>-badge"><?php echo $m_meta['ready'] ? 'آماده ارسال' : ( $m_meta['on'] ? 'تنظیم ناقص' : 'خاموش' ); ?></span>
										<label class="ashna-switch" title="<?php echo esc_attr( 'فعال‌سازی ' . $m_meta['title'] ); ?>">
											<input type="checkbox" name="ashna[<?php echo esc_attr( $m_id ); ?>_enabled]" id="<?php echo esc_attr( $m_id ); ?>_enabled" value="1" <?php checked( $m_meta['on'], true ); ?> />
											<span class="ashna-slider"></span>
										</label>
									</div>
								</div>

								<div class="ashna-be-toggle-body" id="ashna-<?php echo esc_attr( $m_id ); ?>-config-body" style="<?php echo $m_meta['on'] ? '' : 'display:none;'; ?>">
									<button type="button" class="ashna-sso-card-edu-trigger" data-sso-edu-open="<?php echo esc_attr( $m_id . '_otp' ); ?>" aria-controls="ashna-sso-edu-modal" aria-haspopup="dialog" aria-expanded="false">
										<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/><path d="M8 7h8M8 11h6"/></svg>
										<span class="ashna-sso-card-edu-copy"><strong>راهنمای راه‌اندازی <?php echo esc_html( $m_meta['title'] ); ?></strong><small>تنظیم حالت راه‌پیام (شماره‌محور) یا ربات اختصاصی بدون تداخل</small></span>
										<span class="ashna-sso-card-edu-action">مشاهده ←</span>
									</button>
									<div class="ashna-choice-grid ashna-cols-2" style="margin-bottom:12px;">
										<label class="ashna-choice-card <?php echo 'msgway' === $m_mode ? 'selected' : ''; ?>">
											<input type="radio" name="ashna[<?php echo esc_attr( $m_id ); ?>_mode]" value="msgway" <?php checked( $m_mode, 'msgway' ); ?> />
											<div class="ashna-choice-body">
												<strong>ارسال به شماره (راه‌پیام)</strong>
												<small>بدون نیاز به استارت ربات؛ با کلید API راه‌پیام</small>
											</div>
										</label>
										<label class="ashna-choice-card <?php echo 'bot' === $m_mode ? 'selected' : ''; ?>">
											<input type="radio" name="ashna[<?php echo esc_attr( $m_id ); ?>_mode]" value="bot" <?php checked( $m_mode, 'bot' ); ?> />
											<div class="ashna-choice-body">
												<strong><?php echo esc_html( $m_meta['bot_label'] ); ?></strong>
												<small><?php echo esc_html( $m_meta['bot_hint'] ); ?></small>
											</div>
										</label>
									</div>

									<div id="ashna-<?php echo esc_attr( $m_id ); ?>-msgway-box" style="<?php echo 'msgway' === $m_mode ? '' : 'display:none;'; ?>">
										<div class="ashna-fields-grid ashna-cols-2">
											<div class="ashna-field">
												<label for="<?php echo esc_attr( $m_id ); ?>_msgway_provider">شناسه پیام‌رسان در راه‌پیام (provider)</label>
												<input type="text" inputmode="numeric" name="ashna[<?php echo esc_attr( $m_id ); ?>_msgway_provider]" id="<?php echo esc_attr( $m_id ); ?>_msgway_provider" value="<?php echo esc_attr( (string) $settings[ $m_id . '_msgway_provider' ] ); ?>" dir="ltr" placeholder="کد عددی از پنل راه‌پیام" />
											</div>
											<div class="ashna-field">
												<label for="<?php echo esc_attr( $m_id ); ?>_template_id">شناسه الگوی اختصاصی (اختیاری)</label>
												<input type="text" inputmode="numeric" name="ashna[<?php echo esc_attr( $m_id ); ?>_template_id]" id="<?php echo esc_attr( $m_id ); ?>_template_id" value="<?php echo esc_attr( (string) $settings[ $m_id . '_template_id' ] ); ?>" dir="ltr" placeholder="خالی = الگوی پیش‌فرض راه‌پیام" />
											</div>
										</div>
									</div>

									<div id="ashna-<?php echo esc_attr( $m_id ); ?>-bot-box" style="<?php echo 'bot' === $m_mode ? '' : 'display:none;'; ?>">
										<div class="ashna-field">
											<label for="<?php echo esc_attr( $m_id ); ?>_bot_token"><?php echo esc_html( $m_meta['token_label'] ); ?></label>
											<input type="text" name="ashna[<?php echo esc_attr( $m_id ); ?>_bot_token]" id="<?php echo esc_attr( $m_id ); ?>_bot_token" value="<?php echo esc_attr( $settings[ $m_id . '_bot_token' ] ); ?>" dir="ltr" />
										</div>
										<div class="ashna-field" style="margin-top:10px;">
											<label for="<?php echo esc_attr( $m_id ); ?>_message_template">متن پیام ارسالی (متغیرها: <code>{code}</code>، <code>{site_name}</code>، <code>{expiry}</code>)</label>
											<textarea name="ashna[<?php echo esc_attr( $m_id ); ?>_message_template]" id="<?php echo esc_attr( $m_id ); ?>_message_template" rows="2"><?php echo esc_textarea( $settings[ $m_id . '_message_template' ] ); ?></textarea>
										</div>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</section>
