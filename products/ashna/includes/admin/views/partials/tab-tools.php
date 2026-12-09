<?php
/**
 * Admin Settings Partial: tab-tools.php
 *
 * Layout: slim header with 3 live diagnostic pills, full-width Live Gateway Tester card,
 * and a balanced 1fr/1fr Bento row for Redacted-by-Default JSON Backup/Import and
 * Database & Cron Maintenance (+ accessible native <dialog> for factory reset).
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ashna_tools_export      = Ashna_Helper::export_settings( false );
$ashna_tools_export_json = wp_json_encode( $ashna_tools_export );
$ashna_tools_maint       = Ashna_Logger::maintenance_summary();

$ashna_active_gw_id    = isset( $settings['active_sms_gateway'] ) ? (string) $settings['active_sms_gateway'] : 'sandbox';
$ashna_active_gw_obj   = isset( $sms_gateways[ $ashna_active_gw_id ] ) ? $sms_gateways[ $ashna_active_gw_id ] : reset( $sms_gateways );
$ashna_active_gw_title = $ashna_active_gw_obj ? $ashna_active_gw_obj->get_title() : 'نامشخص';
$ashna_is_sandbox          = ( 'sandbox' === $ashna_active_gw_id );
$ashna_logs_url            = admin_url( 'admin.php?page=ashna-otp-logs' );
$ashna_last_migration_run  = get_option( Ashna_Migrator::LAST_RUN_OPTION, null );
$ashna_last_migration_run  = is_array( $ashna_last_migration_run ) ? $ashna_last_migration_run : null;
$ashna_can_rollback_mig    = ( $ashna_last_migration_run && empty( $ashna_last_migration_run['rolled_back'] ) && ! empty( $ashna_last_migration_run['stats']['migrated'] ) );
?>
				<section class="ashna-panel" id="ashna-tab-tools_backup" data-active-gw="<?php echo esc_attr( $ashna_active_gw_id ); ?>">
					<header class="ashna-tools-header" data-page-hero="tools_backup" aria-label="تست و پشتیبان‌گیری">
						<div class="ashna-tools-header-copy">
							<h2>تست و پشتیبان‌گیری</h2>
							<p class="ashna-tools-subtitle">یک‌جا تست زنده درگاه‌ها را انجام دهید، نسخهٔ پشتیبان ایمن بگیرید و نگهداری دیتابیس را مدیریت کنید.</p>
						</div>
						<div class="ashna-tools-summary-pills" aria-live="polite">
							<span class="ashna-tools-pill <?php echo $ashna_is_sandbox ? 'is-amber' : 'is-blue'; ?>" id="ashna-tools-pill-gateway">
								<?php echo esc_html( $ashna_is_sandbox ? 'درگاه: سندباکس آزمایشی' : 'درگاه فعال: ' . $ashna_active_gw_title ); ?>
							</span>
							<span class="ashna-tools-pill is-purple" id="ashna-tools-pill-logs">
								<?php echo esc_html( number_format_i18n( $ashna_tools_maint['total_logs'] ) . ' لاگ ثبت‌شده' ); ?>
							</span>
							<span class="ashna-tools-pill <?php echo $ashna_tools_maint['cron_active'] ? 'is-green' : 'is-amber'; ?>" id="ashna-tools-pill-cron">
								<?php echo esc_html( $ashna_tools_maint['cron_active'] ? 'پاکسازی خودکار: فعال' : 'پاکسازی خودکار: نیازمند بررسی' ); ?>
							</span>
						</div>
					</header>

					<!-- Row 1: Live Gateway Tester -->
					<div class="ashna-card ashna-tools-tester-card" id="ashna-tools-tester-card">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-green">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>
								</span>
								<div>
									<h2>آزمایشگاه تست زنده ارسال کد</h2>
									<p>ارسال آنی کد آزمایشی برای اطمینان از صحت کلیدها و مسیر تحویل پیامک، بله و ایمیل</p>
								</div>
							</div>
							<span class="ashna-pill is-info">عیب‌یابی آنی</span>
						</div>

						<div class="ashna-tools-tester-grid">
							<div class="ashna-field">
								<label for="ashna_test_recipient">شماره موبایل یا ایمیل گیرنده تست</label>
								<input type="text" id="ashna_test_recipient" dir="ltr" autocorrect="off" autocapitalize="none" spellcheck="false" autocomplete="off" placeholder="09123456789" aria-describedby="ashna_test_recipient_help" />
								<small id="ashna_test_recipient_help" class="ashna-tools-field-hint">برای پیامک، بله و پیام‌رسان ایرانی شمارهٔ موبایل معتبر وارد کنید.</small>
							</div>
							<div class="ashna-field">
								<label for="ashna_test_channel">کانال ارسال تست</label>
								<select id="ashna_test_channel">
									<option value="sms">پیامک (درگاه انتخابی)</option>
									<option value="bale">پیام‌رسان بله (Bale)</option>
									<option value="eitaa">پیام‌رسان ایتا (Eitaa)</option>
									<option value="rubika">پیام‌رسان روبیکا (Rubika)</option>
									<option value="messenger">زنجیره پیام‌رسان‌ها (راه‌پیام / کل زنجیره)</option>
									<option value="telegram">تلگرام (Telegram)</option>
									<option value="whatsapp">واتساپ (WhatsApp Cloud)</option>
									<option value="intl_fallback_sms">بین‌المللی (تلگرام/واتساپ ← پیامک)</option>
									<option value="email">ایمیل (wp_mail)</option>
									<option value="smart">مسیریابی هوشمند (تست Smart Routing)</option>
								</select>
							</div>
							<div class="ashna-field" id="ashna_test_gateway_field">
								<label for="ashna_test_gateway_id">درگاه پیامک مشخص (اختیاری)</label>
								<select id="ashna_test_gateway_id" aria-describedby="ashna_test_gateway_help">
									<option value="">استفاده از زنجیره درگاه فعال</option>
									<?php foreach ( $sms_gateways as $gw_id => $gw_obj ) : ?>
										<option value="<?php echo esc_attr( $gw_id ); ?>"><?php echo esc_html( $gw_obj->get_title() ); ?></option>
									<?php endforeach; ?>
								</select>
								<small id="ashna_test_gateway_help" class="ashna-tools-field-hint">در حالت عادی از درگاه اصلی و پشتیبان‌ها استفاده می‌شود.</small>
							</div>
						</div>

						<div class="ashna-tools-tester-actions">
							<button type="button" id="ashna_run_test_btn" class="ashna-btn-save">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>
								<span>ارسال کد آزمایشی همین الان</span>
							</button>
							<span class="ashna-tools-tester-meta">
								مسیر فعلی سایت: <strong><?php echo esc_html( $ashna_active_gw_title ); ?></strong>
							</span>
						</div>

						<div id="ashna_test_result" class="ashna-tools-test-result" role="status" aria-live="polite" hidden></div>
					</div>

					<!-- Row 2: Export/Import & DB/Reset Bento Row -->
					<div class="ashna-tools-bento-row">
						<!-- Card A: JSON Export / Import -->
						<div class="ashna-card ashna-tools-backup-card" id="ashna-tools-backup-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-blue">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
									</span>
									<div>
										<h2>پشتیبان‌گیری و انتقال تنظیمات (JSON)</h2>
										<p>خروجی امن بدون افشای رمزها یا انتقال کامل بین محیط تستی و اصلی</p>
									</div>
								</div>
								<span class="ashna-pill is-info" id="ashna-tools-export-pill">حالت امن (بدون کلیدها)</span>
							</div>

							<div class="ashna-switch-row ashna-tools-secret-toggle">
								<div class="ashna-switch-text">
									<strong>شامل کلیدهای محرمانه و توکن‌ها</strong>
									<p>به‌صورت پیش‌فرض کلیدهای API و رمزها برای امنیت سانسور می‌شوند؛ برای انتقال کامل سایت این گزینه را روشن کنید.</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" id="ashna_export_include_secrets" value="1" />
									<span class="ashna-slider"></span>
								</label>
							</div>

							<div class="ashna-field">
								<label for="ashna_export_json_box">کد پشتیبان تنظیمات فعلی (Export JSON)</label>
								<div class="ashna-tools-json-wrap" id="ashna_export_json_wrap">
									<textarea id="ashna_export_json_box" class="ashna-tools-json-area" rows="4" dir="ltr" autocorrect="off" autocapitalize="none" spellcheck="false" readonly><?php echo esc_textarea( $ashna_tools_export_json ); ?></textarea>
									<div class="ashna-tools-json-loading" id="ashna_export_json_loading" aria-hidden="true">
										<span class="ashna-tools-spinner" aria-hidden="true"></span>
										<span>در حال به‌روزرسانی خروجی...</span>
									</div>
								</div>
								<div class="ashna-tools-btn-group">
									<button type="button" class="ashna-btn-secondary ashna-copy-btn" data-copy-target="#ashna_export_json_box">
										کپی JSON تنظیمات
									</button>
									<button type="button" id="ashna_download_json_btn" class="ashna-btn-secondary">
										دانلود فایل JSON
									</button>
								</div>
							</div>

							<div class="ashna-field ashna-tools-import-group">
								<label for="ashna_import_json_box">درون‌ریزی تنظیمات (Import JSON)</label>
								<textarea id="ashna_import_json_box" class="ashna-tools-json-area" rows="4" dir="ltr" autocorrect="off" autocapitalize="none" spellcheck="false" placeholder='{"login_mode":"phone_and_email", ...}' aria-describedby="ashna_import_preview"></textarea>
								<input type="file" id="ashna_import_file_input" accept="application/json,.json" class="ashna-visually-hidden" />
								<div id="ashna_import_preview" class="ashna-tools-import-preview" role="status" aria-live="polite" hidden></div>
								<div class="ashna-tools-btn-group">
									<button type="button" id="ashna_import_file_btn" class="ashna-btn-secondary">
										انتخاب فایل JSON
									</button>
									<button type="button" id="ashna_import_settings_btn" class="ashna-btn-secondary">
										درون‌ریزی و جایگزینی تنظیمات
									</button>
								</div>
							</div>
						</div>

						<!-- Card B: Database Maintenance & Factory Reset -->
						<div class="ashna-card ashna-tools-maintenance-card" id="ashna-tools-maintenance-card">
							<div class="ashna-card-head">
								<div class="ashna-card-head-title">
									<span class="ashna-card-icon is-amber">
										<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
									</span>
									<div>
										<h2>نگهداری دیتابیس و بازنشانی</h2>
										<p>مدیریت عمر لاگ‌ها، وضعیت WP-Cron و بازگشت به تنظیمات کارخانه</p>
									</div>
								</div>
								<span class="ashna-pill <?php echo $ashna_tools_maint['expired_logs'] > 0 ? 'is-warn' : 'is-ok'; ?>" id="ashna-tools-db-pill">
									<?php
									echo esc_html(
										$ashna_tools_maint['expired_logs'] > 0
											? number_format_i18n( $ashna_tools_maint['expired_logs'] ) . ' لاگ منقضی'
											: 'دیتابیس بهینه'
									);
									?>
								</span>
							</div>

							<div class="ashna-tools-db-metrics">
								<div class="ashna-tools-db-metric">
									<span class="ashna-tools-db-metric-label">کل رکوردهای لاگ</span>
									<strong id="ashna-tools-log-count"><?php echo esc_html( number_format_i18n( $ashna_tools_maint['total_logs'] ) ); ?></strong>
									<a href="<?php echo esc_url( $ashna_logs_url ); ?>" class="ashna-tools-db-link">مشاهده صفحهٔ لاگ‌ها ←</a>
								</div>
								<div class="ashna-tools-db-metric">
									<span class="ashna-tools-db-metric-label">پاکسازی خودکار بعدی (WP-Cron)</span>
									<strong id="ashna-tools-next-cron" dir="ltr"><?php echo esc_html( ! empty( $ashna_tools_maint['next_cleanup'] ) ? $ashna_tools_maint['next_cleanup'] : 'زمان‌بندی نشده' ); ?></strong>
									<span class="ashna-tools-db-sub" id="ashna-tools-expired-note">
										<?php
										echo esc_html(
											$ashna_tools_maint['expired_logs'] > 0
												? number_format_i18n( $ashna_tools_maint['expired_logs'] ) . ' ردیف قدیمی‌تر از بازه نگهداری'
												: 'ردیف منقضی‌شده‌ای وجود ندارد'
										);
										?>
									</span>
								</div>
							</div>

							<div class="ashna-field ashna-tools-retention-field">
								<div class="ashna-tools-retention-row">
									<label for="log_retention_days" class="ashna-tools-retention-label">
										مدت نگهداری لاگ‌ها
										<span>(۱ تا ۳۶۵ روز)</span>
									</label>
									<div class="ashna-tools-retention-actions">
										<div class="ashna-tools-input-unit">
											<input type="text" inputmode="numeric" name="ashna[log_retention_days]" id="log_retention_days" value="<?php echo esc_attr( (string) $settings['log_retention_days'] ); ?>" dir="ltr" />
											<span>روز</span>
										</div>
										<button type="button" id="ashna_purge_logs_btn" class="ashna-btn-secondary">
											پاکسازی لاگ‌های قدیمی
										</button>
									</div>
								</div>
							</div>

							<div class="ashna-switch-row ashna-tools-uninstall-switch">
								<div class="ashna-switch-text">
									<strong>پاکسازی کامل هنگام حذف افزونه</strong>
									<p>حذف جدول لاگ‌ها، ترنزینت‌ها و تنظیمات از دیتابیس هنگام حذف افزونه (حساب کاربران سایت دست‌نخورده می‌ماند).</p>
								</div>
								<label class="ashna-switch">
									<input type="checkbox" name="ashna[delete_data_on_uninstall]" value="1" <?php checked( $settings['delete_data_on_uninstall'], 1 ); ?> />
									<span class="ashna-slider"></span>
								</label>
							</div>

							<div class="ashna-tools-danger-zone">
								<div class="ashna-tools-danger-copy">
									<strong>بازنشانی کارخانه</strong>
									<p>تمام تنظیمات افزونه را به مقادیر پیش‌فرض برمی‌گرداند؛ رکوردهای لاگ و کاربران سایت حذف نمی‌شوند.</p>
								</div>
								<button type="button" id="ashna_reset_defaults_btn" class="ashna-btn-danger">
									بازنشانی به پیش‌فرض کارخانه
								</button>
							</div>
						</div>
					</div>

					<!-- Row 3: One-Click Migration Wizard (Digits / MihanPanel / Legacy Users -> Ashna) -->
					<div class="ashna-card ashna-tools-migration-card" id="ashna-tools-migration-card" data-last-run-id="<?php echo esc_attr( $ashna_can_rollback_mig && ! empty( $ashna_last_migration_run['run_id'] ) ? (string) $ashna_last_migration_run['run_id'] : '' ); ?>">
						<div class="ashna-card-head">
							<div class="ashna-card-head-title">
								<span class="ashna-card-icon is-purple">
									<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M17 11h6"/><path d="m20 8 3 3-3 3"/></svg>
								</span>
								<div>
									<h2>ویزارد مهاجرت یک‌کلیکی کاربران (Digits و MihanPanel)</h2>
									<p>انتقال ایمن شماره موبایل و متادیتای کاربران قدیمی به آشنا بدون نیاز به ثبت‌نام مجدد، بدون Timeout و با امکان بازگشت</p>
								</div>
							</div>
							<span class="ashna-pill is-info" id="ashna-migration-status-pill">آماده اسکن</span>
						</div>

						<!-- Horizontal 3-Stage Stepper -->
						<div class="ashna-migrator-steps" role="tablist" aria-label="مراحل مهاجرت">
							<button type="button" class="ashna-migrator-step is-active" data-mig-step="1" aria-selected="true">
								<span class="ashna-migrator-step-num">۱</span>
								<span>اسکن و پیش‌نمایش (Dry-Run)</span>
							</button>
							<button type="button" class="ashna-migrator-step" data-mig-step="2" aria-selected="false" disabled>
								<span class="ashna-migrator-step-num">۲</span>
								<span>منابع و نگاشت متادیتا</span>
							</button>
							<button type="button" class="ashna-migrator-step" data-mig-step="3" aria-selected="false" disabled>
								<span class="ashna-migrator-step-num">۳</span>
								<span>اجرای دسته‌ای و گزارش</span>
							</button>
						</div>

						<!-- Previous Run Rollback Banner -->
						<div class="ashna-migrator-rollback-banner" id="ashna-mig-last-run-banner" <?php echo $ashna_can_rollback_mig ? '' : 'hidden'; ?>>
							<div class="ashna-migrator-rollback-info">
								<strong>سابقه اجرای قابل بازگشت:</strong>
								<span id="ashna-mig-last-run-summary">
									<?php
									if ( $ashna_can_rollback_mig ) {
										echo esc_html(
											sprintf(
												'%s کاربر منتقل‌شده در اجرای %s',
												number_format_i18n( (int) $ashna_last_migration_run['stats']['migrated'] ),
												(string) $ashna_last_migration_run['run_id']
											)
										);
									}
									?>
								</span>
							</div>
							<button type="button" class="ashna-btn-secondary" id="ashna_mig_rollback_btn">
								بازگردانی آخرین اجرا (Rollback)
							</button>
						</div>

						<!-- Stage 1: Environment Scan & Dry-Run Preview -->
						<div class="ashna-migrator-pane" id="ashna-mig-pane-1">
							<div class="ashna-migrator-intro-bar">
								<p>در مرحله اول، دیتابیس سایت بدون هیچ تغییری بررسی می‌شود تا تعداد کاربران Digits، MihanPanel و فیلدهای موبایل موجود مشخص شود.</p>
								<button type="button" class="ashna-btn-save" id="ashna_mig_scan_btn">
									<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
									<span>شروع اسکن دیتابیس (بدون تغییر)</span>
								</button>
							</div>

							<div id="ashna-mig-scan-results" hidden>
								<div class="ashna-migrator-scan-grid">
									<div class="ashna-migrator-stat">
										<span>کل کاربران وردپرس</span>
										<strong id="ashna-mig-stat-total">0</strong>
									</div>
									<div class="ashna-migrator-stat is-green">
										<span>دارای شماره در آشنا</span>
										<strong id="ashna-mig-stat-ashna">0</strong>
									</div>
									<div class="ashna-migrator-stat is-blue">
										<span>کاربران Digits</span>
										<strong id="ashna-mig-stat-digits">0</strong>
									</div>
									<div class="ashna-migrator-stat is-purple">
										<span>کاربران MihanPanel / متداول</span>
										<strong id="ashna-mig-stat-mihan">0</strong>
									</div>
									<div class="ashna-migrator-stat is-amber">
										<span>صورتحساب ووکامرس</span>
										<strong id="ashna-mig-stat-billing">0</strong>
									</div>
								</div>

								<div class="ashna-migrator-preview-wrap" id="ashna-mig-preview-wrap" hidden>
									<div class="ashna-migrator-subhead">
										<strong>پیش‌نمایش نمونه کاربران کشف‌شده (Dry-Run)</strong>
										<span>شماره‌ها برای امنیت به‌صورت ماسک‌شده نمایش داده می‌شوند</span>
									</div>
									<div class="ashna-migrator-table-scroll">
										<table class="ashna-migrator-table" aria-label="پیش‌نمایش نمونه کاربران">
											<thead>
												<tr>
													<th>شناسه</th>
													<th>نام کاربری</th>
													<th>منبع کشف‌شده</th>
													<th>مقدار خام</th>
													<th>شماره استاندارد آشنا</th>
													<th>وضعیت</th>
												</tr>
											</thead>
											<tbody id="ashna-mig-preview-tbody"></tbody>
										</table>
									</div>
								</div>

								<div class="ashna-migrator-actions-end">
									<button type="button" class="ashna-btn-save" id="ashna_mig_goto_step2_btn">
										<span>ادامه به تنظیم منابع و نگاشت متا ←</span>
									</button>
								</div>
							</div>
						</div>

						<!-- Stage 2: Sources & Metadata Mapping -->
						<div class="ashna-migrator-pane" id="ashna-mig-pane-2" hidden>
							<div class="ashna-migrator-config-grid">
								<div class="ashna-migrator-config-col">
									<div class="ashna-migrator-subhead">
										<strong>۱. منابع شماره موبایل (به ترتیب اولویت)</strong>
										<span>در صورت وجود هم‌زمان، اولویت با ردیف‌های بالاتر است</span>
									</div>

									<div class="ashna-switch-row ashna-migrator-source-row">
										<div class="ashna-switch-text">
											<strong>افزونه Digits</strong>
											<p>ترکیب خودکار <code>digits_phone</code> و <code>digt_countrycode + digits_phone_no</code> (رد شماره‌های غیرایرانی)</p>
										</div>
										<label class="ashna-switch">
											<input type="checkbox" id="ashna_mig_src_digits" value="digits" checked />
											<span class="ashna-slider"></span>
										</label>
									</div>

									<div class="ashna-switch-row ashna-migrator-source-row">
										<div class="ashna-switch-text">
											<strong>افزونه MihanPanel و کلیدهای متداول</strong>
											<p>بررسی خودکار کلیدهای <code>mihanpanel_mobile</code>، <code>mwp_phone_number</code>، <code>mobile</code> و تنظیمات میهن‌پنل</p>
										</div>
										<label class="ashna-switch">
											<input type="checkbox" id="ashna_mig_src_mihan" value="mihanpanel" checked />
											<span class="ashna-slider"></span>
										</label>
									</div>

									<div class="ashna-switch-row ashna-migrator-source-row">
										<div class="ashna-switch-text">
											<strong>شماره صورتحساب ووکامرس (billing_phone)</strong>
											<p>استخراج شماره‌های معتبر ثبت‌شده در سفارش‌های ووکامرس (فقط برای کاربران عادی)</p>
										</div>
										<label class="ashna-switch">
											<input type="checkbox" id="ashna_mig_src_wc" value="woocommerce" />
											<span class="ashna-slider"></span>
										</label>
									</div>

									<div class="ashna-switch-row ashna-migrator-source-row">
										<div class="ashna-switch-text">
											<strong>استخراج از نام کاربری (user_login)</strong>
											<p>خواندن شماره‌های معتبری که مستقیماً به عنوان نام کاربری یا با پیشوند <code>u_</code> ساخته شده‌اند</p>
										</div>
										<label class="ashna-switch">
											<input type="checkbox" id="ashna_mig_src_login" value="user_login" />
											<span class="ashna-slider"></span>
										</label>
									</div>

									<div class="ashna-field">
										<label for="ashna_mig_custom_phone_keys">کلید متای اختصاصی موبایل (اختیاری - جداشده با کاما)</label>
										<input type="text" id="ashna_mig_custom_phone_keys" dir="ltr" autocorrect="off" autocapitalize="none" spellcheck="false" placeholder="مثلاً custom_mobile, user_cellphone" />
										<div class="ashna-migrator-chips" id="ashna-mig-discovered-keys" aria-label="کلیدهای متای کشف‌شده در دیتابیس"></div>
									</div>
								</div>

								<div class="ashna-migrator-config-col">
									<div class="ashna-migrator-subhead">
										<strong>۲. قوانین ایمنی و اجرای دسته‌ای</strong>
										<span>جلوگیری از تداخل حساب‌ها و Timeout هاست</span>
									</div>

									<div class="ashna-switch-row">
										<div class="ashna-switch-text">
											<strong>همگام‌سازی خودکار در billing_phone ووکامرس</strong>
											<p>اگر فیلد شماره صورتحساب کاربر خالی بود، هم‌زمان شماره استاندارد 09... را در آن ثبت می‌کند.</p>
										</div>
										<label class="ashna-switch">
											<input type="checkbox" id="ashna_mig_sync_billing" value="1" checked />
											<span class="ashna-slider"></span>
										</label>
									</div>

									<div class="ashna-switch-row">
										<div class="ashna-switch-text">
											<strong>ثبت وضعیت تایید شماره (ashna_phone_verified)</strong>
											<p>کاربران قدیمی بلافاصله به‌عنوان شماره تاییدشده شناخته می‌شوند و نیازی به ثبت‌نام مجدد ندارند.</p>
										</div>
										<label class="ashna-switch">
											<input type="checkbox" id="ashna_mig_mark_verified" value="1" checked />
											<span class="ashna-slider"></span>
										</label>
									</div>

									<div class="ashna-switch-row">
										<div class="ashna-switch-text">
											<strong>بازنویسی شماره‌های موجود آشنا</strong>
											<p>به صورت پیش‌فرض خاموش است تا کاربرانی که هم‌اکنون <code>ashna_phone</code> معتبر دارند دست‌نخورده بمانند.</p>
										</div>
										<label class="ashna-switch">
											<input type="checkbox" id="ashna_mig_overwrite" value="1" />
											<span class="ashna-slider"></span>
										</label>
									</div>

									<div class="ashna-switch-row">
										<div class="ashna-switch-text">
											<strong>اجازه اعمال منبع غیرمعتبر روی مدیران (توصیه نمی‌شود)</strong>
											<p>در حالت پیش‌فرض، داده‌های تاییدنشده ووکامرس/نام‌کاربری روی اکانت مدیران و شاپ‌منیجر اعمال نمی‌شود.</p>
										</div>
										<label class="ashna-switch">
											<input type="checkbox" id="ashna_mig_allow_staff" value="1" />
											<span class="ashna-slider"></span>
										</label>
									</div>

									<div class="ashna-field">
										<label for="ashna_mig_batch_size">تعداد کاربر در هر دسته (Batch Size)</label>
										<select id="ashna_mig_batch_size">
											<option value="50">۵۰ کاربر (مناسب هاست اشتراکی سبک)</option>
											<option value="100" selected>۱۰۰ کاربر (پیشنهادی و متعادل)</option>
											<option value="200">۲۰۰ کاربر (سرعت بالا روی سرور قوی)</option>
										</select>
									</div>
								</div>
							</div>

							<!-- Extra Metadata Mapping Section -->
							<div class="ashna-migrator-extra-meta">
								<div class="ashna-migrator-subhead">
									<div>
										<strong>۳. نگاشت متادیتای تکمیلی پروفایل (اختیاری)</strong>
										<span>کپی امن متادیتاهایی مثل کدملی یا نام از کلیدهای قبلی به کلید مقصد بدون رونویسی اطلاعات پرشده</span>
									</div>
									<button type="button" class="ashna-btn-secondary" id="ashna_mig_add_meta_row">+ افزودن ردیف نگاشت</button>
								</div>
								<div class="ashna-migrator-chips" id="ashna-mig-meta-presets">
									<button type="button" class="ashna-migrator-preset-chip" data-src="mwp_codemeli" data-dst="ashna_national_code">+ کدملی میهن‌پنل (mwp_codemeli)</button>
									<button type="button" class="ashna-migrator-preset-chip" data-src="codemeli" data-dst="ashna_national_code">+ کدملی عمومی (codemeli)</button>
									<button type="button" class="ashna-migrator-preset-chip" data-src="digits_first_name" data-dst="first_name">+ نام در Digits</button>
								</div>
								<div id="ashna-mig-meta-rows" class="ashna-migrator-meta-rows"></div>
							</div>

							<div class="ashna-migrator-actions-between">
								<button type="button" class="ashna-btn-secondary" id="ashna_mig_back_step1_btn">
									← بازگشت به نتیجه اسکن
								</button>
								<button type="button" class="ashna-btn-save" id="ashna_mig_start_btn">
									<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="5 3 19 12 5 21 5 3"/></svg>
									<span>شروع مهاجرت یک‌کلیکی کاربران</span>
								</button>
							</div>
						</div>

						<!-- Stage 3: Live Progress & Final Report -->
						<div class="ashna-migrator-pane" id="ashna-mig-pane-3" hidden>
							<div class="ashna-migrator-progress-wrap">
								<div class="ashna-migrator-progress-head">
									<strong id="ashna-mig-progress-title">در حال انتقال کاربران...</strong>
									<span id="ashna-mig-progress-pct" dir="ltr">0%</span>
								</div>
								<div class="ashna-migrator-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
									<div class="ashna-migrator-progress-fill" id="ashna-mig-progress-bar" style="width: 0%;"></div>
								</div>
								<div class="ashna-migrator-progress-foot">
									<span id="ashna-mig-progress-detail">آماده شروع...</span>
									<button type="button" class="ashna-btn-secondary" id="ashna_mig_pause_btn" hidden>توقف موقت</button>
								</div>
							</div>

							<div class="ashna-migrator-scan-grid">
								<div class="ashna-migrator-stat is-green">
									<span>منتقل‌شده</span>
									<strong id="ashna-mig-cnt-migrated">0</strong>
								</div>
								<div class="ashna-migrator-stat is-blue">
									<span>دارای شماره قبلی / ردشده</span>
									<strong id="ashna-mig-cnt-skipped">0</strong>
								</div>
								<div class="ashna-migrator-stat is-amber">
									<span>تعارض شماره تکراری</span>
									<strong id="ashna-mig-cnt-conflicts">0</strong>
								</div>
								<div class="ashna-migrator-stat is-red">
									<span>نامعتبر / غیرایرانی</span>
									<strong id="ashna-mig-cnt-invalid">0</strong>
								</div>
								<div class="ashna-migrator-stat is-purple">
									<span>متادیتای تکمیلی نگاشت‌شده</span>
									<strong id="ashna-mig-cnt-extra">0</strong>
								</div>
							</div>

							<div id="ashna-mig-report" hidden>
								<div class="ashna-migrator-issues-wrap" id="ashna-mig-issues-wrap" hidden>
									<div class="ashna-migrator-subhead">
										<strong>موارد دارای تعارض یا شماره نامعتبر (جهت بررسی دستی)</strong>
										<span>هیچ شماره تکراری روی کاربر دوم ثبت نشده است</span>
									</div>
									<div class="ashna-migrator-table-scroll">
										<table class="ashna-migrator-table" aria-label="گزارش تعارض و شماره‌های نامعتبر">
											<thead>
												<tr>
													<th>شناسه کاربر</th>
													<th>نام کاربری</th>
													<th>منبع</th>
													<th>شماره</th>
													<th>توضیح / علت</th>
												</tr>
											</thead>
											<tbody id="ashna-mig-issues-tbody"></tbody>
										</table>
									</div>
								</div>

								<div class="ashna-migrator-actions-between">
									<div class="ashna-tools-btn-group">
										<button type="button" class="ashna-btn-secondary" id="ashna_mig_download_csv_btn">دانلود گزارش CSV</button>
										<button type="button" class="ashna-btn-secondary" id="ashna_mig_restart_btn">اسکن مجدد</button>
									</div>
									<button type="button" class="ashna-btn-danger" id="ashna_mig_rollback_done_btn" hidden>
										بازگردانی کامل این اجرا (Rollback)
									</button>
								</div>
							</div>
						</div>
					</div>

					<dialog id="ashna-migration-rollback-dialog" class="ashna-tools-dialog" aria-labelledby="ashna-rollback-dialog-title">
						<div class="ashna-tools-dialog-body">
							<h1 id="ashna-rollback-dialog-title" class="ashna-tools-dialog-title">بازگردانی آخرین عملیات مهاجرت؟</h1>
							<p class="ashna-tools-dialog-desc">تمام کلیدهای جدیدی که در آخرین اجرای مهاجرت اضافه شده‌اند (`ashna_phone` جدید، وضعیت تایید و متای اضافه‌شده) به وضعیت دقیق قبل از مهاجرت برمی‌گردند. داده‌های اصلی Digits/MihanPanel و کاربرانی که از قبل در آشنا بوده‌اند دست‌نخورده می‌مانند.</p>
							<form method="dialog" class="ashna-tools-dialog-actions">
								<button type="submit" value="cancel" class="ashna-btn-secondary" autofocus>انصراف</button>
								<button type="submit" value="confirm" class="ashna-btn-danger" id="ashna_confirm_rollback_btn">تایید و بازگردانی</button>
							</form>
						</div>
					</dialog>

					<dialog id="ashna-reset-confirm-dialog" class="ashna-tools-dialog" aria-labelledby="ashna-reset-dialog-title">
						<div class="ashna-tools-dialog-body">
							<h1 id="ashna-reset-dialog-title" class="ashna-tools-dialog-title">بازنشانی تمام تنظیمات به پیش‌فرض؟</h1>
							<p class="ashna-tools-dialog-desc">با تایید این کار، کلیدهای درگاه‌ها، تنظیمات ظاهر، محدودیت‌های امنیتی و قوانین ورود به مقادیر کارخانه برمی‌گردند. رکوردهای لاگ و حساب کاربران حذف نمی‌شوند.</p>
							<form method="dialog" class="ashna-tools-dialog-actions">
								<button type="submit" value="cancel" class="ashna-btn-secondary" autofocus>انصراف و حفظ تنظیمات</button>
								<button type="submit" value="confirm" class="ashna-btn-danger" id="ashna_confirm_reset_btn">تایید و بازنشانی</button>
							</form>
						</div>
					</dialog>
				</section>
