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
				<section class="ashna-panel" id="ashna-tab-sms_gateways">
<section class="ashna-page-hero" data-page-hero="sms_gateways" aria-label="درگاه پیامک خود را متصل کنید"><div class="ashna-page-hero-copy"><span class="ashna-page-eyebrow">ارتباط با کاربران</span><div class="ashna-title-with-help"><h2>درگاه پیامک خود را متصل کنید</h2><button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: درگاه پیامک خود را متصل کنید"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">درگاه اصلی را انتخاب کنید و برای ادامهٔ ارسال در زمان اختلال، درگاه‌های پشتیبان بسازید.</span></button></div><p class="ashna-help-source" data-help-source="true">درگاه اصلی را انتخاب کنید و برای ادامهٔ ارسال در زمان اختلال، درگاه‌های پشتیبان بسازید.</p></div><div class="ashna-page-hero-side"><span aria-hidden="true" class="ashna-page-hero-icon"><svg aria-hidden="true" class="ashna-hero-svg"><use href="#ashna-i-sms"></use></svg></span><span class="ashna-page-hero-badge">ارسال بدون معطلی</span></div><span aria-hidden="true" class="ashna-page-hero-orb is-one"></span><span aria-hidden="true" class="ashna-page-hero-orb is-two"></span></section>
					<?php
					$gw_logos = array(
						'sandbox'     => '<span class="ashna-gw-logo is-sandbox"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 3h6m-5 0v5.172a2 2 0 0 1-.586 1.414l-4.828 4.828A2 2 0 0 0 4 15.828V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3.172a2 2 0 0 0-.586-1.414l-4.828-4.828A2 2 0 0 1 14 8.172V3"/></svg></span>',
						'smsir'       => '<span class="ashna-gw-logo is-smsir"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/><path d="M8 11h8m-8 4h5"/></svg></span>',
						'kavenegar'   => '<span class="ashna-gw-logo is-kavenegar"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg></span>',
						'melipayamak' => '<span class="ashna-gw-logo is-melipayamak"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg></span>',
						'farazsms'    => '<span class="ashna-gw-logo is-farazsms"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg></span>',
						'ippanel'     => '<span class="ashna-gw-logo is-ippanel"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></span>',
						'msgway'      => '<span class="ashna-gw-logo is-msgway"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/></svg></span>',
					);
					$b1_selected = ! empty( $settings['backup_sms_gateway_1'] ) && 'none' !== $settings['backup_sms_gateway_1']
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
									<div class="ashna-title-with-help"><h2>کدام سامانه پیامک را دارید؟</h2><button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: کدام سامانه پیامک را دارید؟"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">درگاه اصلی خود را انتخاب کنید و در صورت تمایل تا ۳ درگاه پشتیبان برای مواقع قطعی تعیین نمایید بعد از وارد کردن کلید API، شماره موبایل خود را وارد کنید تا اتصال درگاه همین الان تست شود</span></button></div>
									<p class="ashna-help-source" data-help-source="true">درگاه اصلی خود را انتخاب کنید و در صورت تمایل تا ۳ درگاه پشتیبان برای مواقع قطعی تعیین نمایید</p>
								</div>
							</div>
						</div>

						<!-- Primary SMS Gateway Visual Selector Cards with Logos -->
						<label class="ashna-section-label">۱. سامانه پیامک اصلی شما</label>
						<input type="hidden" name="ashna[active_sms_gateway]" id="active_sms_gateway" value="<?php echo esc_attr( $settings['active_sms_gateway'] ); ?>" />
						<div class="ashna-gw-selector-grid">
							<?php foreach ( $sms_gateways as $gw_id => $gw_obj ) : ?>
								<button type="button" class="ashna-gw-select-card <?php echo $settings['active_sms_gateway'] === $gw_id ? 'selected' : ''; ?>" data-gw-id="<?php echo esc_attr( $gw_id ); ?>" data-gw-title="<?php echo esc_attr( $gw_obj->get_title() ); ?>">
									<?php
									// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									echo isset( $gw_logos[ $gw_id ] ) ? $gw_logos[ $gw_id ] : '';
									?>
									<span class="ashna-gw-card-title"><?php echo esc_html( $gw_obj->get_title() ); ?></span>
									<span class="ashna-gw-check-badge">فعال</span>
								</button>
							<?php endforeach; ?>
						</div>

						<!-- 3 Prioritized Backup Gateways (Visual Failover Pipeline) -->
						<label class="ashna-section-label" style="margin-top:24px;">۲. زنجیره نجات پیامک (اگر درگاه اصلی قطع بود، به ترتیب از کدام بفرستد؟)</label>
						<div class="ashna-failover-pipeline">
							<div class="ashna-pipeline-step">
								<div class="ashna-pipeline-step-head">
									<span class="ashna-step-num-badge">
										<span class="ashna-step-num-circle">۱</span>
										<span>پشتیبان اول</span>
									</span>
									<span class="ashna-pill is-info">اولویت اول</span>
								</div>
								<select name="ashna[backup_sms_gateway_1]" id="backup_sms_gateway_1">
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
								<select name="ashna[backup_sms_gateway_2]" id="backup_sms_gateway_2">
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
								<select name="ashna[backup_sms_gateway_3]" id="backup_sms_gateway_3">
									<option value="none" <?php selected( $settings['backup_sms_gateway_3'], 'none' ); ?>>غیرفعال (ندارم)</option>
									<?php foreach ( $sms_gateways as $gw_id => $gw_obj ) : ?>
										<?php if ( 'sandbox' !== $gw_id ) : ?>
											<option value="<?php echo esc_attr( $gw_id ); ?>" <?php selected( $settings['backup_sms_gateway_3'], $gw_id ); ?>>
												<?php echo esc_html( $gw_obj->get_title() ); ?>
											</option>
										<?php endif; ?>
									<?php endforeach; ?>
								</select>
								<small>آخرین سپر اطمینان برای تحویل ۱۰۰٪ پیامک.</small>
							</div>
						</div>

						<!-- Live Visual Failover Route Strip -->
						<div class="ashna-live-route-strip" id="ashna-live-failover-strip">
							<span style="font-size:12px;font-weight:700;color:var(--s-text-muted);">مسیر فعلی ارسال پیامک:</span>
							<div class="ashna-route-nodes" id="ashna-live-route-nodes">
								<span class="ashna-route-pill is-primary"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block;vertical-align:-2px;margin-left:4px;"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>اصلی: <?php echo esc_html( $active_gw_title ); ?></span>
							</div>
						</div>

						<!-- Gateway Switcher Pills with Logos to Inspect/Edit Any Gateway -->
						<div class="ashna-gw-tabs-bar">
							<span class="ashna-section-label" style="margin:0;">۳. تنظیم کلید API و کد پترن هر سامانه:</span>
							<div class="ashna-gw-pills">
								<?php foreach ( $sms_gateways as $gw_id => $gw_obj ) : ?>
									<button type="button" class="<?php echo $gw_id === $settings['active_sms_gateway'] ? 'active ' : ''; ?>ashna-gw-pill" data-gw="<?php echo esc_attr( $gw_id ); ?>">
										<?php
										// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
										echo isset( $gw_logos[ $gw_id ] ) ? $gw_logos[ $gw_id ] : '';
										?>
										<span><?php echo esc_html( $gw_obj->get_title() ); ?></span>
									</button>
								<?php endforeach; ?>
							</div>
						</div>

						<!-- 1. Sandbox Box -->
						<div class="ashna-gateway-box" data-gateway="sandbox" style="display: <?php echo 'sandbox' === $settings['active_sms_gateway'] ? 'block' : 'none'; ?>">
							<div class="ashna-gw-box-head">
								<h3 style="display:inline-flex;align-items:center;gap:8px;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6m-5 0v5.172a2 2 0 0 1-.586 1.414l-4.828 4.828A2 2 0 0 0 4 15.828V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3.172a2 2 0 0 0-.586-1.414l-4.828-4.828A2 2 0 0 1 14 8.172V3"/></svg> حالت تست لوکال (Sandbox)<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: حالت تست لوکال (Sandbox)"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">در این حالت پیامکی ارسال نمی‌شود و کد تایید در «لاگ کدها» ثبت می‌گردد تا بدون نیاز به شارژ پنل، فرم ورود را تست کنید.</span></button></h3>
								<span class="ashna-pill is-warn">بدون ارسال پیامک واقعی</span>
							</div>
							<p class="ashna-help-source description" data-help-source="true">در این حالت پیامکی ارسال نمی‌شود و کد تایید در «لاگ کدها» ثبت می‌گردد تا بدون نیاز به شارژ پنل، فرم ورود را تست کنید.</p>
							<div class="ashna-switch-row" style="margin-top:14px;">
								<div class="ashna-switch-text">
									<strong>نمایش کد آزمایشی بالای فرم ورود<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: نمایش کد آزمایشی بالای فرم ورود"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">کد تایید تولیدشده در کادر پیام بالای فرم به شما نمایش داده شود (در سایت اصلی خاموش کنید).</span></button></strong>
									<p class="ashna-help-source" data-help-source="true">کد تایید تولیدشده در کادر پیام بالای فرم به شما نمایش داده شود (در سایت اصلی خاموش کنید).</p>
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
						</div>

						<!-- 4. Melipayamak Box (console API; legacy REST kept for old settings) -->
						<div class="ashna-gateway-box" data-gateway="melipayamak" style="display: <?php echo 'melipayamak' === $settings['active_sms_gateway'] ? 'block' : 'none'; ?>">
							<div class="ashna-gw-box-head">
								<h3>تنظیمات درگاه ملی‌پیامک (Melipayamak)</h3>
								<span class="ashna-pill is-info">وب‌سرویس کنسول (پترن)</span>
							</div>
							<div class="ashna-fields-grid ashna-cols-2">
								<div class="ashna-field">
									<label for="melipayamak_api_key">کلید API کنسول ملی‌پیامک<span class="ashna-help-tip" data-help-tip="true" role="button" tabindex="0" aria-expanded="false" aria-label="راهنما: کلید API کنسول ملی‌پیامک"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">از منوی «وب‌سرویس» در کنسول ملی‌پیامک؛ رمز عبور پنل دیگر ارسال نمی‌شود.</span></span></label>
									<input type="text" name="ashna[melipayamak_api_key]" id="melipayamak_api_key" value="<?php echo esc_attr( $settings['melipayamak_api_key'] ); ?>" dir="ltr" placeholder="console.melipayamak.com" />
									<small class="ashna-help-source" data-help-source="true">از منوی «وب‌سرویس» در کنسول ملی‌پیامک؛ رمز عبور پنل دیگر ارسال نمی‌شود.</small>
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
						</div>

						<!-- 7. Rahpayam (MsgWay) Box: settings live with the messenger options -->
						<div class="ashna-gateway-box" data-gateway="msgway" style="display: <?php echo 'msgway' === $settings['active_sms_gateway'] ? 'block' : 'none'; ?>">
							<div class="ashna-gw-box-head">
								<h3>تنظیمات درگاه راه‌پیام (MsgWay)<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: تنظیمات درگاه راه‌پیام (MsgWay)"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">کلید API، شناسه الگوی پیامک و خط ارسال راه‌پیام یک جا تنظیم می‌شوند: تب «پیام‌رسان‌ها و ایمیل»، کارت «پیام‌رسان‌های ایرانی با راه‌پیام». همان کلید برای پیامک و پیام‌رسان‌ها کار می‌کند.</span></button></h3>
								<span class="ashna-pill is-info">پیامک + پیام‌رسان‌های ایرانی</span>
							</div>
							<p class="description ashna-help-source" data-help-source="true">کلید API، شناسه الگوی پیامک و خط ارسال راه‌پیام یک جا تنظیم می‌شوند: تب «پیام‌رسان‌ها و ایمیل»، کارت «پیام‌رسان‌های ایرانی با راه‌پیام». همان کلید برای پیامک و پیام‌رسان‌ها کار می‌کند.</p>
							<button type="button" class="ashna-btn-secondary" style="margin-top:10px;" onclick="var t=document.querySelector('.ashna-nav-item[data-tab=&quot;bale_email&quot;]');if(t){t.click();var c=document.getElementById('ashna-msgway-card');if(c){c.scrollIntoView({behavior:'smooth',block:'start'});}}return false;">رفتن به تنظیمات راه‌پیام</button>
						</div>

						<!-- 4. Inline Quick SMS Test Bar (Relocated right inside SMS Gateways Tab for instant testing!) -->
						<div class="ashna-inline-test-bar">
							<div style="display:flex;align-items:center;gap:12px;">
								<span class="ashna-card-icon is-blue" style="width:38px;height:38px;">
									<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
								</span>
								<div>
									<strong style="font-size:13.5px;color:var(--s-text);display:block;">تست فوری ارسال پیامک با همین درگاه</strong>
									<small class="ashna-help-source" data-help-source="true" style="font-size:12px;color:var(--s-text-muted);">بعد از وارد کردن کلید API، شماره موبایل خود را وارد کنید تا اتصال درگاه همین الان تست شود</small>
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
						array_unshift(
							$ashna_health_rows,
							array(
								'gw'   => new Ashna_Gateway_Msgway_Messenger(),
								'role' => 'پیام‌رسان‌های ایرانی',
							)
						);
					}
					if ( 'messenger' === $settings['mobile_delivery_channel'] || 'bale' === $settings['mobile_delivery_channel'] ) {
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
					<?php
					// Plain-text copy of the failover note (shown in the card's help tip).
					$ashna_failover_note = sprintf(
						'سقف کل زمان ارسال یک کد با همه پشتیبان‌ها: %s ثانیه · برقراری اتصال با هر درگاه: حداکثر %s ثانیه',
						round( Ashna_Failover::total_budget() ),
						round( min( Ashna_Failover::CONNECT_TIMEOUT, Ashna_Failover::gateway_timeout() ) )
					);
					?>
					<div class="ashna-card ashna-failover-card" id="ashna-failover-card">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-blue">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
								</span>
								<div>
									<div class="ashna-title-with-help"><h2>سرعت و ضدقطعی ارسال</h2><button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: سرعت و ضدقطعی ارسال"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">اگر درگاهی قطع یا کند شد، کاربر معطل نمی‌ماند و کد بلافاصله از پشتیبان بعدی ارسال می‌شود <?php echo esc_html( $ashna_failover_note ); ?> با ذخیره تنظیمات، درگاه‌های کنار گذاشته‌شده هم دوباره در مسیر ارسال قرار می‌گیرند.</span></button></div>
									<p class="ashna-help-source" data-help-source="true">اگر درگاهی قطع یا کند شد، کاربر معطل نمی‌ماند و کد بلافاصله از پشتیبان بعدی ارسال می‌شود</p>
								</div>
							</div>
						</div>

						<div class="ashna-fields-grid ashna-cols-2">
							<div class="ashna-field">
								<label for="gateway_timeout">حداکثر انتظار برای هر درگاه (ثانیه)<span class="ashna-help-tip" data-help-tip="true" role="button" tabindex="0" aria-expanded="false" aria-label="راهنما: حداکثر انتظار برای هر درگاه (ثانیه)"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">اگر درگاه در این مدت جواب ندهد، کد از پشتیبان بعدی ارسال می‌شود. بین ۲ تا ۱۵ ثانیه (پیشنهادی: ۵)</span></span></label>
								<input type="text" inputmode="numeric" name="ashna[gateway_timeout]" id="gateway_timeout" value="<?php echo esc_attr( (string) $settings['gateway_timeout'] ); ?>" dir="ltr" />
								<small class="ashna-help-source" data-help-source="true">اگر درگاه در این مدت جواب ندهد، کد از پشتیبان بعدی ارسال می‌شود. بین ۲ تا ۱۵ ثانیه (پیشنهادی: ۵)</small>
							</div>
							<div class="ashna-field">
								<label for="gateway_cooldown">کنار گذاشتن درگاه قطع‌شده (دقیقه)<span class="ashna-help-tip" data-help-tip="true" role="button" tabindex="0" aria-expanded="false" aria-label="راهنما: کنار گذاشتن درگاه قطع‌شده (دقیقه)"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">در این مدت کاربران بعدی مستقیم از پشتیبان کد می‌گیرند؛ بعد درگاه یک بار کوتاه دوباره امتحان می‌شود. بین ۱ تا ۶۰ دقیقه</span></span></label>
								<input type="text" inputmode="numeric" name="ashna[gateway_cooldown]" id="gateway_cooldown" value="<?php echo esc_attr( (string) $settings['gateway_cooldown'] ); ?>" dir="ltr" />
								<small class="ashna-help-source" data-help-source="true">در این مدت کاربران بعدی مستقیم از پشتیبان کد می‌گیرند؛ بعد درگاه یک بار کوتاه دوباره امتحان می‌شود. بین ۱ تا ۶۰ دقیقه</small>
							</div>
						</div>

						<div class="ashna-switch-row" style="margin-top:16px;">
							<div class="ashna-switch-text">
								<strong>یادگیری زمان پاسخ هر درگاه<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: یادگیری زمان پاسخ هر درگاه"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">درگاهی که معمولاً در کسری از ثانیه جواب می‌دهد، برای سوییچ به پشتیبان ۵ ثانیه منتظر نمی‌ماند؛ مهلتش ۴ برابر زمان پاسخ معمولش می‌شود (حداقل ۲ ثانیه).</span></button></strong>
								<p class="ashna-help-source" data-help-source="true">درگاهی که معمولاً در کسری از ثانیه جواب می‌دهد، برای سوییچ به پشتیبان ۵ ثانیه منتظر نمی‌ماند؛ مهلتش ۴ برابر زمان پاسخ معمولش می‌شود (حداقل ۲ ثانیه).</p>
							</div>
							<label class="ashna-switch">
								<input type="checkbox" name="ashna[gateway_adaptive]" value="1" <?php checked( ! empty( $settings['gateway_adaptive'] ), true ); ?> />
								<span class="ashna-slider"></span>
							</label>
						</div>
						<div class="ashna-switch-row" style="margin-top:10px;">
							<div class="ashna-switch-text">
								<strong>بررسی خودکار سلامت درگاه‌ها (هر ۵ دقیقه)<button type="button" class="ashna-help-tip" data-help-tip="true" aria-expanded="false" aria-label="راهنما: بررسی خودکار سلامت درگاه‌ها (هر ۵ دقیقه)"><svg aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.75"></circle><path d="M9.55 9a2.55 2.55 0 1 1 3.55 2.32c-.85.4-1.1 1-1.1 1.88"></path><path d="M12 16.75h.01"></path></svg><span class="ashna-help-bubble" role="tooltip">درگاه‌های مسیر ارسال در پس‌زمینه بررسی می‌شوند و اگر یکی قطع باشد، قبل از رسیدن اولین کاربر کنار گذاشته می‌شود. پیامکی ارسال و اعتباری مصرف نمی‌شود.</span></button></strong>
								<p class="ashna-help-source" data-help-source="true">درگاه‌های مسیر ارسال در پس‌زمینه بررسی می‌شوند و اگر یکی قطع باشد، قبل از رسیدن اولین کاربر کنار گذاشته می‌شود. پیامکی ارسال و اعتباری مصرف نمی‌شود.</p>
							</div>
							<label class="ashna-switch">
								<input type="checkbox" name="ashna[gateway_probe]" value="1" <?php checked( ! empty( $settings['gateway_probe'] ), true ); ?> />
								<span class="ashna-slider"></span>
							</label>
						</div>

						<p class="ashna-failover-note ashna-help-source" data-help-source="true">
							سقف کل زمان ارسال یک کد با همه پشتیبان‌ها: <strong><?php echo esc_html( (string) round( Ashna_Failover::total_budget() ) ); ?> ثانیه</strong>
							· برقراری اتصال با هر درگاه: حداکثر <strong><?php echo esc_html( (string) round( min( Ashna_Failover::CONNECT_TIMEOUT, Ashna_Failover::gateway_timeout() ) ) ); ?> ثانیه</strong>
						</p>

						<div class="ashna-failover-health-head">
							<span class="ashna-section-label">وضعیت لحظه‌ای درگاه‌های مسیر ارسال</span>
							<button type="button" class="ashna-btn-secondary" id="ashna-reset-gw-health">بازنشانی وضعیت درگاه‌ها</button>
						</div>
						<div class="ashna-gw-health-scroll ashna-table-scroll" role="region" tabindex="0" aria-label="جدول گزارش؛ در صفحه‌های کوچک با پیمایش افقی">
							<table class="ashna-modern-table ashna-gw-health-table">
								<thead>
									<tr>
										<th>درگاه</th>
										<th>نقش</th>
										<th>وضعیت</th>
										<th>آخرین زمان پاسخ</th>
										<th>میانگین موفق</th>
										<th>مهلت سوییچ</th>
										<th>آخرین خطا</th>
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
											<td><strong><?php echo esc_html( $ashna_row['gw']->get_title() ); ?></strong></td>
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
													<span title="<?php echo esc_attr( $ashna_health['last_error'] ); ?>"><?php echo esc_html( Ashna_Failover::type_label( $ashna_health['last_type'] ) ); ?></span>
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
						<small class="ashna-failover-foot ashna-help-source" data-help-source="true">با ذخیره تنظیمات، درگاه‌های کنار گذاشته‌شده هم دوباره در مسیر ارسال قرار می‌گیرند.</small>
					</div>
				</section>
