/**
 * Ashna - Enterprise SaaS Admin Dashboard Controller
 */
(function ($) {
	'use strict';

	// Register exact 80/80 ease curve: cubic-bezier(0.8, 0, 0.2, 1)
	if ($ && $.easing && !$.easing.ashna8080) {
		$.easing.ashna8080 = function (x) {
			if (x <= 0) return 0;
			if (x >= 1) return 1;
			// Solve B_x(t) = x for P1=(0.8, 0), P2=(0.2, 1): x(t) = 2.4*t*(1-t)^2 + 0.6*t^2*(1-t) + t^3
			var t = x;
			for (var i = 0; i < 8; i++) {
				var inv = 1 - t;
				var bx = 2.4 * t * inv * inv + 0.6 * t * t * inv + t * t * t - x;
				var dbx = 2.4 * inv * inv - 3.6 * t * inv + 2.4 * t * t;
				if (Math.abs(bx) < 1e-6 || Math.abs(dbx) < 1e-6) break;
				t -= bx / dbx;
			}
			t = Math.max(0, Math.min(1, t));
			// y(t) = 3*(1-t)*t^2*1 + t^3 = t^2 * (3 - 2*t)
			return t * t * (3 - 2 * t);
		};
	}

	$(function () {
		// Settings page shell plus the separate logs page shell.
		var $shell = $('#ashna-app-shell, #ashna-logs-shell');
		var $toast = $('#ashna-toast');
		var toastTimer = null;

		function showToast(msg, isError) {
			if (toastTimer) {
				clearTimeout(toastTimer);
			}
			var cleanMsg = String(msg || '').replace(/^[\u2700-\u27BF\uD83C-\uDBFF\uDC00-\uDFFF\s]+/, '');
			var iconSvg = isError
				? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>'
				: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';
			$toast
				.toggleClass('is-error', !!isError)
				.find('.ashna-toast-icon')
				.html(iconSvg);
			$toast.find('.ashna-toast-text').text(cleanMsg);
			$toast.fadeIn(180);
			toastTimer = setTimeout(function () {
				$toast.fadeOut(220);
			}, 3000);
		}

		// 1. Dark Mode Toggle with localStorage persistence (Linear Stroke SVG Icons controlled by .is-dark)
		function applyDarkMode(isDark) {
			$shell.toggleClass('is-dark', !!isDark);
		}

		try {
			var savedDark = localStorage.getItem('ashna_admin_dark_mode') === '1';
			applyDarkMode(savedDark);
			if (window.location.search && window.location.search.indexOf('settings-updated=true') !== -1) {
				showToast('تنظیمات با موفقیت ذخیره شد!', false);
				// Drop the flag from the URL so a reload does not show the toast again.
				if (window.history && window.history.replaceState) {
					var cleanUrl = window.location.href.replace(/([?&])settings-updated=true(&|$)/, function (m, sep, end) {
						return end ? sep : '';
					}).replace(/[?&]$/, '');
					window.history.replaceState(null, '', cleanUrl);
				}
			}
		} catch (e) {}

		$('#ashna-theme-toggle').on('click', function () {
			var nextDark = !$shell.hasClass('is-dark');
			applyDarkMode(nextDark);
			try {
				localStorage.setItem('ashna_admin_dark_mode', nextDark ? '1' : '0');
			} catch (e) {}
		});

		// 2. Sidebar Navigation Tabs
		var $navItems = $('.ashna-nav-item');
		var $panels = $('.ashna-panel');

		function activateTab(tabId) {
			if (!tabId || !$('#ashna-tab-' + tabId).length) {
				return;
			}
			$navItems.removeClass('active');
			$navItems.filter('[data-tab="' + tabId + '"]').addClass('active');

			$panels.removeClass('active');
			$('#ashna-tab-' + tabId).addClass('active');

			try {
				sessionStorage.setItem('ashna_v2_active_tab', tabId);
			} catch (e) {}
		}

		$navItems.on('click', function () {
			activateTab($(this).attr('data-tab'));
		});

		$(document).on('click', '.ashna-jump-tab', function () {
			var targetTab = $(this).attr('data-target-tab');
			if (targetTab) {
				activateTab(targetTab);
				window.scrollTo({ top: 0, behavior: 'smooth' });
			}
		});

		try {
			var lastTab = sessionStorage.getItem('ashna_v2_active_tab');
			if (lastTab) {
				activateTab(lastTab);
			}
		} catch (e) {}

		// 3. Visual Radio Choice Cards
		$(document).on('change', '.ashna-choice-card input[type="radio"]', function () {
			var name = $(this).attr('name');
			$('input[type="radio"][name="' + name + '"]')
				.closest('.ashna-choice-card')
				.removeClass('selected');
			$(this).closest('.ashna-choice-card').addClass('selected');
		});

		// 4. SMS Gateway Selector Cards & Inspector Pills
		var $gwHiddenInput = $('#active_sms_gateway');
		var $gwCards = $('.ashna-gw-select-card');
		var $gwPills = $('.ashna-gw-pill');
		var $gwBoxes = $('.ashna-gateway-box');

		var gwDialog = document.getElementById('ashna-gw-dialog');
		var gwDialogOpener = null;
		var gwDialogCloseTimer = null;
		var gwDialogRestoreFocus = true;

		function showGatewayConfigBox(gwId) {
			$gwBoxes.hide();
			$gwBoxes.filter('[data-gateway="' + gwId + '"]').show();
		}

		function finishGatewayDialogClose() {
			clearTimeout(gwDialogCloseTimer);
			gwDialogCloseTimer = null;
			if (!gwDialog || !gwDialog.open) { return; }
			if (typeof gwDialog.close === 'function') { gwDialog.close(); }
			else {
				$(gwDialog).removeAttr('open');
				if (gwDialogRestoreFocus && gwDialogOpener) { gwDialogOpener.focus(); }
			}
			$(gwDialog).removeClass('is-closing');
		}

		function closeGatewayDialog(immediate, restoreFocus) {
			if (!gwDialog || !gwDialog.open) { return; }
			gwDialogRestoreFocus = restoreFocus !== false;
			if (immediate === true || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
				finishGatewayDialogClose();
				return;
			}
			if (gwDialogCloseTimer !== null) { return; }
			$(gwDialog).addClass('is-closing');
			gwDialogCloseTimer = setTimeout(finishGatewayDialogClose, 180);
		}

		$('.ashna-gw-config-button[data-config-gateway]').on('click', function () {
			if (!gwDialog || gwDialog.open) { return; }
			var id = $(this).attr('data-config-gateway');
			var title = $(this).siblings('.ashna-gw-select-card').attr('data-gw-title') || '';
			gwDialogOpener = this;
			gwDialogRestoreFocus = true;
			showGatewayConfigBox(id);
			$('#ashna-gw-dialog-title').text('تنظیمات ' + title);
			if (typeof gwDialog.showModal === 'function') { gwDialog.showModal(); }
			else { $(gwDialog).attr('open', 'open'); }
			$(gwDialog).find('.ashna-gw-dialog-close').trigger('focus');
		});
		$('.ashna-gw-dialog-close, .ashna-gw-dialog-done').on('click', function () { closeGatewayDialog(); });
		if (gwDialog) {
			$(gwDialog).on('cancel', function (event) { event.preventDefault(); closeGatewayDialog(); });
			$(gwDialog).on('close', function () { if (gwDialogRestoreFocus && gwDialogOpener) { gwDialogOpener.focus(); } });
			$(gwDialog).on('click', function (event) { if (event.target === gwDialog) { closeGatewayDialog(); } });
			// Navigation must not wait for the closing animation or return focus to a hidden tab.
			$(gwDialog).on('click', '[data-ashna-jump-tab]', function () { closeGatewayDialog(true, false); });
		}

		function refreshFailoverStrip() {
			var $container = $('#ashna-live-route-nodes');
			if (!$container.length) { return; }
			var primary = $gwHiddenInput.val();
			var primaryTitle = $('.ashna-gw-select-card.selected').attr('data-gw-title') || 'درگاه اصلی';
			var seen = {};
			var warnings = [];
			var count = 0;
			seen[primary] = true;
			$container.empty().append($('<span class="ashna-route-pill is-primary">').text('اصلی: ' + primaryTitle));
			[1, 2, 3].forEach(function (index) {
				var $select = $('#backup_sms_gateway_' + index);
				var id = $select.val();
				var $step = $select.closest('.ashna-pipeline-step');
				$step.find('.ashna-backup-readiness').remove();
				if (!id || id === 'none') { return; }
				count++;
				var name = $.trim($select.find('option:selected').text());
				var ready = isSmsGatewayConfigured(id);
				$step.append($('<small class="ashna-backup-readiness">').text(ready ? 'آماده ارسال' : 'نیاز به تکمیل کلید یا الگو'));
				if (seen[id]) { warnings.push(name + ' تکراری است یا به عنوان درگاه اصلی انتخاب شده است.'); }
				seen[id] = true;
				$container.append($('<span class="ashna-flow-sep" aria-hidden="true">').text('←'));
				$container.append($('<span class="ashna-route-pill">').text('پشتیبان ' + index + ': ' + name));
			});
			if (!count) { $container.append($('<span class="ashna-route-empty">').text('هیچ پشتیبانی انتخاب نشده است.')); }
			$('#ashna-failover-warning').text(warnings.join(' ')).prop('hidden', !warnings.length);
		}

		var smsCredentialChecks = {
			sandbox: function () {
				return true;
			},
			smsir: function () {
				return !!$.trim($('#smsir_api_key').val()) && !!$.trim($('#smsir_template_id').val());
			},
			kavenegar: function () {
				return !!$.trim($('#kavenegar_api_key').val()) && !!$.trim($('#kavenegar_template').val());
			},
			melipayamak: function () {
				var hasAuth = !!$.trim($('#melipayamak_api_key').val()) || (!!$.trim($('#melipayamak_username').val()) && !!$.trim($('#melipayamak_password').val()));
				return hasAuth && !!$.trim($('#melipayamak_body_id').val());
			},
			farazsms: function () {
				return !!$.trim($('#farazsms_api_key').val()) && !!$.trim($('#farazsms_pattern_code').val());
			},
			ippanel: function () {
				return !!$.trim($('#ippanel_api_key').val()) && !!$.trim($('#ippanel_pattern_code').val());
			},
			msgway: function () {
				return !!$.trim($('#msgway_api_key').val()) && !!$.trim($('#msgway_sms_template_id').val());
			}
		};

		function isSmsGatewayConfigured(gwId) {
			if (Object.prototype.hasOwnProperty.call(smsCredentialChecks, gwId)) {
				return smsCredentialChecks[gwId]();
			}
			return true;
		}

		function setSmsPillTone($el, tone) {
			$el.removeClass('is-blue is-green is-purple is-amber is-red is-muted').addClass(tone);
		}

		function syncGatewayCardStates() {
			$gwCards.each(function () {
				var $card = $(this);
				var gwId = $card.attr('data-gw-id');
				var $chip = $card.find('.ashna-gw-ready-chip');
				if (!gwId || !$chip.length || gwId === 'sandbox') {
					return;
				}
				var ready = isSmsGatewayConfigured(gwId);
				$chip
					.toggleClass('is-ready', ready)
					.toggleClass('is-missing', !ready)
					.find('span')
					.text(ready ? 'آماده' : 'نیاز به کلید');
			});
			$gwPills.each(function () {
				var $pill = $(this);
				var gwId = $pill.attr('data-gw');
				if (!gwId || gwId === 'sandbox') {
					return;
				}
				var ready = isSmsGatewayConfigured(gwId);
				$pill.toggleClass('is-configured', ready).toggleClass('is-missing', !ready);
			});
		}

		function syncSmsGatewayHeaderPills() {
			var $tab = $('#ashna-tab-sms_gateways');
			var $pillPrimary = $('#ashna-sms-pill-primary');
			syncGatewayCardStates();
			if (!$tab.length || !$pillPrimary.length) {
				return;
			}
			var activeGw = $gwHiddenInput.val() || 'sandbox';
			var activeTitle = $('.ashna-gw-select-card.selected').attr('data-gw-title') || activeGw;
			$('#ashna-topbar-gw-name').text(activeTitle);
			var sidelinedGw = $tab.attr('data-sidelined-gw') || '';
			var isSidelined = !!sidelinedGw && sidelinedGw === activeGw;

			if (isSidelined) {
				setSmsPillTone($pillPrimary, 'is-red');
				$pillPrimary.text('اصلی: ' + activeTitle + ' (کنار گذاشته شده)');
			} else if (activeGw === 'sandbox') {
				setSmsPillTone($pillPrimary, 'is-amber');
				$pillPrimary.text('اصلی: ' + activeTitle);
			} else {
				setSmsPillTone($pillPrimary, 'is-blue');
				$pillPrimary.text('اصلی: ' + activeTitle);
			}

			var seenBackups = {};
			seenBackups[activeGw] = true;
			var backupCount = 0;
			['#backup_sms_gateway_1', '#backup_sms_gateway_2', '#backup_sms_gateway_3'].forEach(function (sel) {
				var val = $(sel).val();
				if (val && val !== 'none' && !seenBackups[val]) {
					seenBackups[val] = true;
					backupCount++;
				}
			});
			var $pillBackups = $('#ashna-sms-pill-backups');
			if (backupCount > 0) {
				setSmsPillTone($pillBackups, 'is-green');
				$pillBackups.text('پشتیبان: ' + backupCount + ' درگاه فعال');
			} else {
				setSmsPillTone($pillBackups, 'is-muted');
				$pillBackups.text('بدون پشتیبان');
			}

			var configuredCount = 0;
			Object.keys(smsCredentialChecks).forEach(function (gid) {
				if (gid !== 'sandbox' && isSmsGatewayConfigured(gid)) {
					configuredCount++;
				}
			});
			var primaryReady = isSmsGatewayConfigured(activeGw);
			var $pillReady = $('#ashna-sms-pill-ready');
			if (activeGw === 'sandbox') {
				setSmsPillTone($pillReady, 'is-muted');
				$pillReady.text(configuredCount > 0 ? 'حالت تست · ' + configuredCount + ' درگاه آماده' : 'حالت تست لوکال');
			} else if (!primaryReady) {
				setSmsPillTone($pillReady, 'is-amber');
				$pillReady.text('درگاه اصلی بدون کلید یا الگو');
			} else {
				setSmsPillTone($pillReady, 'is-green');
				$pillReady.text('آماده ارسال (' + configuredCount + ' درگاه تنظیم‌شده)');
			}

			var chanVal = $('input[name="ashna[mobile_delivery_channel]"]:checked').val() || 'sms_fallback_bale';
			var smsExcluded = chanVal === 'bale' || chanVal === 'messenger';
			var rawTimeout = parseFloat($('#gateway_timeout').val());
			var timeoutSec = isNaN(rawTimeout) || rawTimeout <= 0 ? 5 : Math.max(2, Math.min(15, Math.round(rawTimeout)));
			var budgetSec = Math.max(8, Math.min(20, Math.round(timeoutSec * 3)));
			var connectSec = Math.round(Math.min(3, timeoutSec));

			var $pillTimeout = $('#ashna-sms-pill-timeout');
			if (smsExcluded) {
				setSmsPillTone($pillTimeout, 'is-amber');
				$pillTimeout.text('مسیر موبایل: فقط پیام‌رسان');
			} else {
				setSmsPillTone($pillTimeout, 'is-purple');
				$pillTimeout.text('مهلت هر درگاه: ' + timeoutSec + ' ثانیه');
			}
			$('#ashna-sms-channel-notice').prop('hidden', !smsExcluded);
			$('#ashna-failover-budget-val').text(budgetSec + ' ثانیه');
			$('#ashna-failover-connect-val').text(connectSec + ' ثانیه');
		}

		$gwCards.on('click', function () {
			var $card = $(this);
			var gwId = $card.attr('data-gw-id');
			var gwTitle = $card.attr('data-gw-title');

			$gwCards.removeClass('selected').attr('aria-pressed', 'false');
			$card.addClass('selected').attr('aria-pressed', 'true');
			$gwHiddenInput.val(gwId);
			$('#ashna-topbar-gw-name').text(gwTitle);
			refreshFailoverStrip();
			syncSmsGatewayHeaderPills();
		});

		$('#backup_sms_gateway_1, #backup_sms_gateway_2, #backup_sms_gateway_3').on('change', function () {
			refreshFailoverStrip();
			syncSmsGatewayHeaderPills();
		});
		refreshFailoverStrip();

		$gwPills.on('click', function () {
			showGatewayConfigBox($(this).attr('data-gw'));
		});

		$(
			'#smsir_api_key, #smsir_template_id, #kavenegar_api_key, #kavenegar_template, ' +
			'#melipayamak_api_key, #melipayamak_username, #melipayamak_password, #melipayamak_body_id, ' +
			'#farazsms_api_key, #farazsms_pattern_code, #ippanel_api_key, #ippanel_pattern_code, ' +
			'#msgway_api_key, #msgway_sms_template_id, #gateway_timeout'
		).on('input change', function () {
			syncSmsGatewayHeaderPills();
			refreshFailoverStrip();
		});

		$(document).on('click', '[data-ashna-jump-tab]', function (e) {
			e.preventDefault();
			var targetTab = $(this).attr('data-ashna-jump-tab');
			var targetAnchor = $(this).attr('data-ashna-jump-target');
			var $navBtn = $('.ashna-nav-item[data-tab="' + targetTab + '"]');
			if ($navBtn.length) {
				$navBtn.trigger('click');
			}
			if (targetAnchor) {
				window.setTimeout(function () {
					var targetEl = document.getElementById(targetAnchor);
					if (targetEl && typeof targetEl.scrollIntoView === 'function') {
						targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
					}
				}, 80);
			}
		});

		syncSmsGatewayHeaderPills();

		// 4.5. Progressive Disclosure Controls & Live Auth Flow Header Summary
		var afLoginLabels = {
			phone_and_email: 'موبایل یا ایمیل',
			phone_only: 'فقط موبایل',
			email_only: 'فقط ایمیل'
		};
		var afChannelLabels = {
			sms_fallback_bale: 'پیامک ← بله',
			bale_fallback_sms: 'بله ← پیامک',
			sms: 'فقط پیامک',
			bale: 'فقط بله',
			both: 'پیامک + بله همزمان',
			messenger_fallback_sms: 'پیام‌رسان ← پیامک',
			messenger: 'فقط پیام‌رسان ایرانی'
		};

		function syncAuthFlowHeaderPills() {
			var $pillMode = $('#ashna-af-pill-mode');
			if (!$pillMode.length) {
				return;
			}
			var modeVal = $('input[name="ashna[login_mode]"]:checked').val() || 'phone_and_email';
			var chanVal = $('input[name="ashna[mobile_delivery_channel]"]:checked').val() || 'sms_fallback_bale';
			var otpLen = $('#otp_length').val() || '5';
			var passkeyOn = $('#enable_passkey').is(':checked');
			var isEmailOnly = modeVal === 'email_only';

			$pillMode.text('ورودی: ' + (afLoginLabels[modeVal] || modeVal));
			$('#ashna-af-pill-channel')
				.toggleClass('is-muted', isEmailOnly)
				.toggleClass('is-green', !isEmailOnly)
				.text(isEmailOnly ? 'ارسال موبایل: غیرفعال' : 'ارسال: ' + (afChannelLabels[chanVal] || chanVal));
			$('#ashna-af-pill-digits').text('کد ' + otpLen + ' رقمی');
			$('#ashna-af-pill-passkey')
				.toggleClass('is-green', passkeyOn)
				.toggleClass('is-muted', !passkeyOn)
				.text(passkeyOn ? 'Passkey فعال' : 'Passkey خاموش');
		}

		$('input[name="ashna[login_mode]"]').on('change', function () {
			var isEmailOnly = $(this).val() === 'email_only';
			$('#ashna-mobile-strategy-card').toggleClass('is-strategy-disabled', isEmailOnly);
			syncAuthFlowHeaderPills();
		});

		$('input[name="ashna[mobile_delivery_channel]"], #otp_length').on('change', function () {
			syncAuthFlowHeaderPills();
			syncSmsGatewayHeaderPills();
		});
		syncAuthFlowHeaderPills();

		$('#auto_register').on('change', function () {
			var easeName = $.easing && $.easing.ashna8080 ? 'ashna8080' : 'swing';
			if ($(this).is(':checked')) {
				$('#ashna-auto-register-fields').stop(true, true).slideDown(240, easeName);
			} else {
				$('#ashna-auto-register-fields').stop(true, true).slideUp(240, easeName);
			}
		});

		$('#show_terms_checkbox').on('change', function () {
			var easeName = $.easing && $.easing.ashna8080 ? 'ashna8080' : 'swing';
			if ($(this).is(':checked')) {
				$('#ashna-terms-fields-wrap').stop(true, true).slideDown(240, easeName);
			} else {
				$('#ashna-terms-fields-wrap').stop(true, true).slideUp(240, easeName);
			}
		});

		$('#enable_passkey').on('change', function () {
			var on = $(this).is(':checked');
			var easeName = $.easing && $.easing.ashna8080 ? 'ashna8080' : 'swing';
			$('.ashna-af-passkey-card').toggleClass('is-passkey-on', on);
			$('#ashna-af-passkey-badge').toggleClass('is-ok', on).toggleClass('is-muted', !on);
			if (on) {
				$('#ashna-passkey-extra-wrap').stop(true, true).slideDown(240, easeName);
			} else {
				$('#ashna-passkey-extra-wrap').stop(true, true).slideUp(240, easeName);
			}
			syncAuthFlowHeaderPills();
		});

		$('input[name="ashna[redirect_behavior]"], #redirect_behavior').on('change', function () {
			var easeName = $.easing && $.easing.ashna8080 ? 'ashna8080' : 'swing';
			if ($(this).val() === 'custom') {
				$('#ashna-custom-redirect-wrap').stop(true, true).slideDown(240, easeName);
			} else {
				$('#ashna-custom-redirect-wrap').stop(true, true).slideUp(240, easeName);
			}
		});

		$('input[name="ashna[session_remember]"]').on('change', function () {
			$('#ashna-session-days-wrap').toggleClass('is-muted-field', !$(this).is(':checked'));
		});

		// Rahpayam: the provider ID is only needed for "other messenger".
		$('#msgway_messenger_mode').on('change', function () {
			$('#msgway-provider-wrap').toggle($(this).val() === 'custom');
		});

		$('input[name="ashna[bale_mode]"]').on('change', function () {
			var mode = $(this).val();
			if (mode === 'bot') {
				$('#ashna-bale-safir-box').hide();
				$('#ashna-bale-bot-box').fadeIn(180);
			} else {
				$('#ashna-bale-bot-box').hide();
				$('#ashna-bale-safir-box').fadeIn(180);
			}
		});

		$('#captcha_type').on('change', function () {
			var ctype = $(this).val();
			var needsKey = ctype === 'arcaptcha' || ctype === 'recaptcha_v3' || ctype === 'turnstile';
			$('#ashna-captcha-keys-wrap').toggle(needsKey);
			$('#ashna-captcha-math-note').toggle(ctype === 'math');
			$('#ashna-captcha-none-note').toggle(ctype === 'none');
		});

		// Inline Quick SMS Test inside Tab 3 (Saves settings first, then dispatches test SMS)
		$('#ashna_quick_sms_test_btn').on('click', function () {
			var phone = ($('#ashna_quick_sms_test_phone').val() || '').trim();
			if (!phone) {
				showToast('لطفاً شماره موبایل مقصد را برای تست وارد کنید.', true);
				$('#ashna_quick_sms_test_phone').trigger('focus');
				return;
			}
			var $btn = $(this);
			var origHtml = $btn.html();
			$btn.prop('disabled', true).html('<span>در حال ذخیره و ارسال...</span>');

			var rawArray = $('#ashna-settings-form').serializeArray();
			var formData = [];
			for (var i = 0; i < rawArray.length; i++) {
				if (rawArray[i].name !== 'ashna_save_settings' && rawArray[i].name !== 'ashna_settings_nonce') {
					formData.push(rawArray[i]);
				}
			}
			formData.push({ name: 'action', value: 'ashna_admin_save_settings' });
			formData.push({ name: 'nonce', value: ashnaAdminParams.nonce });

			$.post(ashnaAdminParams.ajaxUrl, $.param(formData)).always(function () {
				$.post(ashnaAdminParams.ajaxUrl, {
					action: 'ashna_admin_test_gateway',
					nonce: ashnaAdminParams.nonce,
					recipient: phone,
					channel: 'sms',
					gateway_id: $('#active_sms_gateway').val() || ''
				})
					.done(function (res) {
						if (res && res.success) {
							showToast('✅ ' + ((res.data && res.data.message) || 'پیامک تست با موفقیت ارسال شد!'), false);
						} else {
							showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا در ارسال پیامک تست.'), true);
						}
					})
					.fail(function () {
						showToast('❌ خطا در ارتباط با سرور هنگام ارسال تست.', true);
					})
					.always(function () {
						$btn.prop('disabled', false).html(origHtml);
					});
			});
		});

		// Helper: Convert hex color (#ffffff) + opacity (0..100) to rgba()
		function hexToRgbaJs(hex, opacityPct) {
			var c = String(hex || '#ffffff').replace('#', '').trim();
			if (c.length === 3) {
				c = c[0] + c[0] + c[1] + c[1] + c[2] + c[2];
			}
			var r = parseInt(c.substring(0, 2), 16) || 255;
			var g = parseInt(c.substring(2, 4), 16) || 255;
			var b = parseInt(c.substring(4, 6), 16) || 255;
			var a = Math.max(0.2, Math.min(1, (parseFloat(opacityPct) || 100) / 100));
			return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + a + ')';
		}

		// 5. Interactive Appearance Studio & Live Preview (Categories 1–4)
		function refreshLivePreview(e) {
			if (typeof window.ashnaSyncLivePreview === 'function') {
				window.ashnaSyncLivePreview(e);
				return;
			}
			var primary = $('#primary_color').val() || '#2563eb';
			var secondary = $('#secondary_color').val() || '#4f46e5';
			var btnBgMode = $('#button_bg_mode').val() || 'solid';
			var bg = $('#card_bg_color').val() || '#ffffff';
			var text = $('#text_color').val() || '#111827';
			var radius = $('#border_radius').val() || 16;
			var digitStyle = $('#digit_box_style').val() || 'box';
			var logoUrl = ($('#logo_url').val() || '').trim();
			var title = $('#form_title').val() || 'ورود / ثبت‌نام';
			var subtitle = $('#form_subtitle').val() || '';
			var btn1 = $('#button_text').val() || 'دریافت کد تایید';
			var btn2 = $('#verify_button_text').val() || 'تایید و ورود به حساب';

			var isGlass = $('#glassmorphism').is(':checked');
			var cardOpacity = $('#card_bg_opacity').val() || 85;
			var blurPx = $('#backdrop_blur').val() || 16;
			var cardShadow = $('#card_shadow').val() || 'medium';
			var cardBorder = $('#card_border_style').val() || 'subtle';
			var cardPadding = $('#card_padding').val() || 32;
			var bgPattern = $('input[name="ashna[bg_pattern]"]:checked').val() || 'none';

			var formLayout = $('input[name="ashna[form_layout]"]:checked').val() || 'card';
			var cardPosition = $('input[name="ashna[card_position]"]:checked').val() || 'center';
			var splitBg = $('#split_bg_color').val() || '#1e3a8a';
			var splitImg = ($('#split_image_url').val() || '').trim();
			var splitBadge = $('#split_badge_text').val() || '';
			var splitTitle = $('#split_title').val() || '';
			var splitSub = $('#split_subtitle').val() || '';
			var splitFeatures = ($('#split_features').val() || '').split('\n');
			var canvasBgStyle = $('#canvas_bg_style').val() || 'mesh_light';
			var canvasBgColor = $('#canvas_bg_color').val() || '#f1f5f9';
			var canvasBgImg = ($('#canvas_bg_image').val() || '').trim();

			$('#primary_color_hex').text(primary);
			$('#secondary_color_hex').text(secondary);
			$('#card_bg_color_hex').text(bg);
			$('#text_color_hex').text(text);
			$('#split_bg_color_hex').text(splitBg);
			$('#canvas_bg_color_hex').text(canvasBgColor);
			$('#radius_val_label').text(radius + 'px');
			$('#opacity_val_label').text(cardOpacity + '%');
			$('#blur_val_label').text(blurPx + 'px');
			$('#padding_val_label').text(cardPadding + 'px');

			// Progressive disclosure for Split-Screen, Glassmorphism & Button Gradient
			var isSplit = formLayout === 'split_right' || formLayout === 'split_left';
			if (isSplit) {
				$('#ashna-split-banner-settings').slideDown(180);
			} else {
				$('#ashna-split-banner-settings').slideUp(180);
			}

			if (isGlass) {
				$('#ashna-glassmorphism-controls').slideDown(180);
			} else {
				$('#ashna-glassmorphism-controls').slideUp(180);
			}

			$('#ashna-secondary-color-wrap').css('opacity', btnBgMode === 'gradient' ? '1' : '0.65');
			$('#ashna-canvas-color-wrap').toggle(canvasBgStyle === 'solid' || canvasBgStyle === 'mesh_light');
			$('#ashna-canvas-image-wrap').toggle(canvasBgStyle === 'custom_image');

			// Update Canvas Alignment, Background & SVG Pattern in Live Preview
			var $canvas = $('#ashna-preview-canvas');
			var alignFlex = cardPosition === 'right' ? 'flex-start' : cardPosition === 'left' ? 'flex-end' : 'center';
			var canvasBgCss = '';
			if (canvasBgStyle === 'mesh_dark') {
				canvasBgCss = 'radial-gradient(circle at top right, #1e1b4b 0%, #0f172a 60%, #020617 100%)';
			} else if (canvasBgStyle === 'brand_gradient') {
				canvasBgCss = 'linear-gradient(135deg, ' + primary + '26 0%, #f8fafc 60%, ' + secondary + '1f 100%)';
			} else if (canvasBgStyle === 'custom_image' && canvasBgImg) {
				canvasBgCss = 'linear-gradient(rgba(15,23,42,0.45), rgba(15,23,42,0.45)), url(' + canvasBgImg + ') center/cover no-repeat';
			} else if (canvasBgStyle === 'solid') {
				canvasBgCss = canvasBgColor;
			} else {
				canvasBgCss = 'radial-gradient(circle at top right, #e0e7ff 0%, ' + canvasBgColor + ' 65%)';
			}

			var patternLayer = '';
			var patternSize = 'auto';
			if (bgPattern === 'dots') {
				patternLayer = 'radial-gradient(rgba(99, 102, 241, 0.22) 1.25px, transparent 1.25px), ';
				patternSize = '18px 18px, auto';
			} else if (bgPattern === 'grid') {
				patternLayer =
					'linear-gradient(to right, rgba(148, 163, 184, 0.16) 1px, transparent 1px), linear-gradient(to bottom, rgba(148, 163, 184, 0.16) 1px, transparent 1px), ';
				patternSize = '22px 22px, 22px 22px, auto';
			} else if (bgPattern === 'waves') {
				patternLayer = 'repeating-radial-gradient(circle at 0 0, transparent 0, rgba(99, 102, 241, 0.07) 12px, transparent 24px), ';
			} else if (bgPattern === 'geometric') {
				patternLayer =
					'linear-gradient(30deg, rgba(99, 102, 241, 0.08) 12%, transparent 12.5%, transparent 87%, rgba(99, 102, 241, 0.08) 87.5%), ';
				patternSize = '28px 48px, auto';
			}

			$canvas.css({
				alignItems: alignFlex,
				background: patternLayer + canvasBgCss,
				backgroundSize: patternSize
			});

			// Compute Shadow & Border CSS for Shell
			var shadowCss = '0 14px 32px -6px rgba(15, 23, 42, 0.12)';
			if (cardShadow === 'none') {
				shadowCss = 'none';
			} else if (cardShadow === 'soft') {
				shadowCss = '0 4px 16px -2px rgba(15, 23, 42, 0.06)';
			} else if (cardShadow === 'deep') {
				shadowCss = '0 26px 58px -10px rgba(15, 23, 42, 0.28), 0 10px 24px -6px rgba(15, 23, 42, 0.14)';
			} else if (cardShadow === 'glow') {
				shadowCss = '0 0 34px -2px ' + hexToRgbaJs(primary, 45) + ', 0 12px 28px -6px rgba(15, 23, 42, 0.16)';
			}

			var borderCss = '1px solid rgba(156, 163, 175, 0.25)';
			var borderTopCss = borderCss;
			if (cardBorder === 'none') {
				borderCss = 'none';
				borderTopCss = 'none';
			} else if (cardBorder === 'glow') {
				borderCss = '1.5px solid ' + hexToRgbaJs(primary, 65);
				borderTopCss = borderCss;
			} else if (cardBorder === 'top_accent') {
				borderTopCss = '4px solid ' + primary;
			}

			// Update Shell & Split Banner in Live Preview
			var $shell = $('#ashna-live-preview-shell');
			var $banner = $('#ashna-prev-split-banner');
			var $card = $('#ashna-live-preview-card');
			var $viewport = $('#ashna-preview-viewport');
			var modalStyle = $('input[name="ashna[modal_style]"]:checked').val() || 'center';
			var isModalMode = $canvas.hasClass('is-modal-mode');
			var isDrawerOrSheet = isModalMode && (modalStyle === 'drawer_left' || modalStyle === 'drawer_right' || modalStyle === 'bottom_sheet');
			var showSplitBanner = isSplit && !isDrawerOrSheet;

			$viewport.toggleClass('is-scaled-split', showSplitBanner);
			$viewport.css('alignItems', alignFlex);

			$shell.toggleClass('is-split', showSplitBanner).css({
				width: '100%',
				maxWidth: showSplitBanner ? '100%' : '340px',
				boxSizing: 'border-box',
				borderRadius: radius + 'px',
				flexDirection: formLayout === 'split_left' ? 'row-reverse' : 'row',
				boxShadow: shadowCss,
				border: borderCss,
				borderTop: borderTopCss
			});

			var effectiveCardBg = isGlass ? hexToRgbaJs(bg, cardOpacity) : bg;
			var cardDom = document.getElementById('ashna-live-preview-card');
			if (cardDom) {
				cardDom.style.setProperty('background', effectiveCardBg, 'important');
				cardDom.style.setProperty('backdrop-filter', isGlass ? 'blur(' + blurPx + 'px) saturate(160%)' : 'none', 'important');
				cardDom.style.setProperty('-webkit-backdrop-filter', isGlass ? 'blur(' + blurPx + 'px) saturate(160%)' : 'none', 'important');
				cardDom.style.setProperty('color', text, 'important');
				cardDom.style.setProperty('padding', Math.round(cardPadding * 0.85) + 'px', 'important');
				cardDom.style.setProperty('border-radius', '0', 'important');
			}

			if (showSplitBanner) {
				$banner.css({
					display: 'flex',
					backgroundColor: splitBg,
					backgroundImage: splitImg
						? 'linear-gradient(135deg, rgba(15,23,42,0.72), rgba(30,58,138,0.78)), url(' + splitImg + ')'
						: 'radial-gradient(circle at top left, rgba(255,255,255,0.16), transparent 65%)'
				});
				$('#ashna-prev-split-badge').text(splitBadge).toggle(!!splitBadge);
				$('#ashna-prev-split-title').text(splitTitle);
				$('#ashna-prev-split-subtitle').text(splitSub);

				var featHtml = '';
				for (var f = 0; f < splitFeatures.length; f++) {
					var line = $.trim(splitFeatures[f]);
					if (line) {
						featHtml +=
							'<li style="display:flex;align-items:center;gap:8px;margin:0;"><span style="display:inline-flex;width:18px;height:18px;border-radius:50%;background:rgba(16,185,129,0.28);color:#6ee7b7;align-items:center;justify-content:center;flex-shrink:0;">✓</span><span>' +
							$('<div>').text(line).html() +
							'</span></li>';
					}
				}
				$('#ashna-prev-split-features').html(featHtml);
			} else {
				$banner.hide();
			}

			var btnBackground = btnBgMode === 'gradient' ? 'linear-gradient(135deg, ' + primary + ', ' + secondary + ')' : primary;

			$('#ashna-prev-badge-icon').css('color', primary);
			$('#ashna-prev-title').text(title);
			$('#ashna-prev-subtitle').text(subtitle);
			$('#ashna-prev-btn-1').text(btn1).css({
				background: btnBackground,
				borderRadius: Math.round(radius * 0.68) + 'px'
			});
			$('#ashna-prev-btn-2').text(btn2).css({
				background: btnBackground,
				borderRadius: Math.round(radius * 0.68) + 'px'
			});

			if (logoUrl) {
				$('#ashna-prev-logo-img').attr('src', logoUrl);
				$('#ashna-prev-logo-wrap').show();
				$('#ashna-prev-badge-icon').hide();
			} else {
				$('#ashna-prev-logo-wrap').hide();
				$('#ashna-prev-badge-icon').css('display', 'inline-flex');
			}

			var $digits = $('.ashna-prev-digit');
			if (digitStyle === 'underline') {
				$digits.css({
					border: 'none',
					borderBottom: '2.5px solid ' + primary,
					borderRadius: '0',
					background: 'transparent',
					color: text
				});
			} else if (digitStyle === 'pill') {
				$digits.css({
					border: '1.5px solid #cbd5e1',
					borderRadius: '99px',
					background: '#f8fafc',
					color: '#0f172a'
				});
			} else {
				$digits.css({
					border: '1.5px solid #cbd5e1',
					borderRadius: '9px',
					background: '#f8fafc',
					color: '#0f172a'
				});
			}
		}

		$(
			'#primary_color, #secondary_color, #button_bg_mode, #card_bg_color, #text_color, #border_radius, #digit_box_style, #logo_url, #form_title, #form_subtitle, #button_text, #verify_button_text, #glassmorphism, #card_bg_opacity, #backdrop_blur, #card_shadow, #card_border_style, #card_padding, #split_bg_color, #split_image_url, #split_badge_text, #split_title, #split_subtitle, #split_features, #canvas_bg_color, #canvas_bg_image'
		).on('input change', refreshLivePreview);
		refreshLivePreview();

		$('.ashna-preset-btn').on('click', function () {
			var $btn = $(this);
			$('#primary_color').val($btn.attr('data-primary'));
			$('#card_bg_color').val($btn.attr('data-bg'));
			$('#text_color').val($btn.attr('data-text'));
			$('#border_radius').val($btn.attr('data-radius'));
			refreshLivePreview();
			$('#card_bg_color').trigger('change');
			showToast('پالت رنگی روی پیش‌نمایش اعمال شد!');
		});

		// WordPress Media Uploader Helper for Logo, Split Banner Image & Canvas Background
		function bindMediaUploader(btnSelector, inputSelector, modalTitle) {
			$(btnSelector).on('click', function (e) {
				e.preventDefault();
				if (typeof wp === 'undefined' || !wp.media) {
					showToast('کتابخانه رسانه وردپرس در دسترس نیست.', true);
					return;
				}
				var frame = wp.media({
					title: modalTitle,
					button: { text: 'استفاده از این تصویر' },
					multiple: false
				});
				frame.on('select', function () {
					var attachment = frame.state().get('selection').first().toJSON();
					if (attachment && attachment.url) {
						$(inputSelector).val(attachment.url).trigger('change');
					}
				});
				frame.open();
			});
		}

		bindMediaUploader('#ashna_upload_logo_btn', '#logo_url', 'انتخاب لوگوی فرم ورود');
		bindMediaUploader('#ashna_upload_split_img_btn', '#split_image_url', 'انتخاب تصویر بنر کناری (Split-Screen)');
		bindMediaUploader('#ashna_upload_canvas_bg_btn', '#canvas_bg_image', 'انتخاب تصویر پس‌زمینه تمام‌صفحه');

		// 6. AJAX Save Settings & Unsaved Changes Indicator
		var $settingsForm = $('#ashna-settings-form');
		var $saveBtn = $('#ashna-ajax-save-btn');
		var $unsavedDot = $('#ashna-unsaved-dot');

		function markFormDirty() {
			$saveBtn.addClass('has-unsaved');
			$unsavedDot.show();
		}

		function clearFormDirty() {
			$saveBtn.removeClass('has-unsaved');
			$unsavedDot.hide();
		}

		$settingsForm.on('input change', 'input, select, textarea', function () {
			if ($(this).attr('id') === 'ashna_test_recipient' || $(this).attr('id') === 'ashna_import_json_box') {
				return;
			}
			markFormDirty();
		});

		$('.ashna-gw-select-card, .ashna-preset-btn').on('click', function () {
			markFormDirty();
		});

		var isSavingSettings = false;

		function performAjaxSave(evt) {
			if (typeof window.ashnaSaveSettingsNow === 'function') {
				return window.ashnaSaveSettingsNow(evt);
			}
			if (isSavingSettings || !$settingsForm.length) {
				return;
			}
			isSavingSettings = true;

			var rawArray = $settingsForm.serializeArray();
			var formData = [];
			for (var i = 0; i < rawArray.length; i++) {
				if (rawArray[i].name !== 'ashna_save_settings') {
					formData.push(rawArray[i]);
				}
			}
			formData.push({ name: 'action', value: 'ashna_admin_save_settings' });
			if (typeof ashnaAdminParams !== 'undefined' && ashnaAdminParams.nonce) {
				formData.push({ name: 'nonce', value: ashnaAdminParams.nonce });
			}

			var ajaxEndpoint =
				typeof ashnaAdminParams !== 'undefined' && ashnaAdminParams.ajaxUrl
					? ashnaAdminParams.ajaxUrl
					: typeof window.ajaxurl !== 'undefined'
					? window.ajaxurl
					: '';

			$saveBtn.prop('disabled', true);
			$saveBtn.find('.ashna-save-label').text('در حال ذخیره...');

			$.ajax({
				url: ajaxEndpoint,
				type: 'POST',
				dataType: 'text',
				data: $.param(formData)
			})
				.done(function (rawRes) {
					var res = null;
					if (typeof rawRes === 'string') {
						try {
							res = JSON.parse(rawRes.trim());
						} catch (e) {
							var idx = rawRes.indexOf('{"success":');
							if (idx !== -1) {
								try {
									res = JSON.parse(rawRes.substring(idx, rawRes.lastIndexOf('}') + 1));
								} catch (e2) {}
							}
						}
					}
					if (res && res.success) {
						clearFormDirty();
						showToast((res.data && res.data.message) || 'تنظیمات با موفقیت ذخیره شد!', false);
						if (res.data && res.data.settings) {
							$('#ashna_export_json_box').val(JSON.stringify(res.data.settings));
						}
					} else {
						HTMLFormElement.prototype.submit.call($settingsForm[0]);
					}
				})
				.fail(function () {
					HTMLFormElement.prototype.submit.call($settingsForm[0]);
				})
				.always(function () {
					isSavingSettings = false;
					$saveBtn.prop('disabled', false);
					$saveBtn.find('.ashna-save-label').text('ذخیره تغییرات');
				});
		}

		$settingsForm.on('submit', function (e) {
			e.preventDefault();
			performAjaxSave(e);
		});

		$saveBtn.on('click', function (e) {
			e.preventDefault();
			performAjaxSave(e);
		});

		// 7. Copy to Clipboard Buttons
		$(document).on('click', '.ashna-copy-btn', function () {
			var text = $(this).attr('data-copy');
			if (navigator.clipboard && text) {
				navigator.clipboard.writeText(text).then(function () {
					showToast('📋 در کلیپ‌بورد کپی شد!');
				});
			}
		});

		// 8. Live Gateway Tester
		var $testBtn = $('#ashna_run_test_btn');
		var $testResult = $('#ashna_test_result');

		$testBtn.on('click', function () {
			var recipient = ($('#ashna_test_recipient').val() || '').trim();
			var channel = $('#ashna_test_channel').val();
			var gatewayId = $('#ashna_test_gateway_id').val();

			if (!recipient) {
				showToast('لطفاً شماره موبایل یا ایمیل گیرنده تست را وارد کنید.', true);
				return;
			}

			$testBtn.prop('disabled', true).text('در حال ارسال کد آزمایشی...');
			$testResult.hide();

			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ashna_admin_test_gateway',
					nonce: ashnaAdminParams.nonce,
					recipient: recipient,
					channel: channel,
					gateway_id: gatewayId
				}
			})
				.done(function (res) {
					if (res && res.success) {
						$testResult
							.css({ background: '#f0fdf4', color: '#15803d', border: '1px solid #bbf7d0' })
							.html('<strong>✅ ' + res.data.message + '</strong>')
							.slideDown(150);
					} else {
						var err = res && res.data && res.data.message ? res.data.message : 'خطای نامشخص';
						$testResult
							.css({ background: '#fef2f2', color: '#b91c1c', border: '1px solid #fecaca' })
							.html('<strong>❌ ' + err + '</strong>')
							.slideDown(150);
					}
				})
				.fail(function () {
					showToast('خطا در برقراری ارتباط با سرور', true);
				})
				.always(function () {
					$testBtn.prop('disabled', false).html('<span class="dashicons dashicons-controls-play"></span> ارسال کد آزمایشی همین الان');
				});
		});

		// 9. Unlock Active Lockout Button
		// QC 2: end attack mode / trust a CDN / load ArvanCloud ranges (no page reload).
		$(document).on('click', '.ashna-end-attack-btn', function () {
			var $btn = $(this);
			$btn.prop('disabled', true);
			$.post(ashnaAdminParams.ajaxUrl, { action: 'ashna_admin_end_attack_mode', nonce: ashnaAdminParams.nonce }).done(function (res) {
				if (res && res.success) {
					$('#ashna-attack-mode-note').slideUp(180);
					showToast('✅ ' + res.data.message);
				} else {
					$btn.prop('disabled', false);
				}
			});
		});

		$(document).on('click', '.ashna-trust-proxy-btn', function () {
			var $btn = $(this);
			$btn.prop('disabled', true);
			$.post(ashnaAdminParams.ajaxUrl, { action: 'ashna_admin_trust_proxy', nonce: ashnaAdminParams.nonce, ip: $btn.attr('data-ip') }).done(function (res) {
				if (res && res.success) {
					$('#trusted_proxies').val(res.data.list);
					$('#ashna-proxy-hint').slideUp(180);
					showToast('✅ ' + res.data.message);
				} else {
					$btn.prop('disabled', false);
					showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا'));
				}
			});
		});

		$(document).on('click', '.ashna-fetch-arvan-btn', function () {
			var $btn = $(this);
			$btn.prop('disabled', true);
			$.post(ashnaAdminParams.ajaxUrl, { action: 'ashna_admin_fetch_arvan_ranges', nonce: ashnaAdminParams.nonce })
				.done(function (res) {
					if (res && res.success) {
						var $ta = $('#trusted_proxies');
						var current = $ta.val().split(/[\s,]+/).filter(Boolean);
						res.data.ranges.forEach(function (r) {
							if (current.indexOf(r) === -1) {
								current.push(r);
							}
						});
						$ta.val(current.join('\n')).trigger('change');
						showToast('✅ ' + res.data.message);
					} else {
						showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا'));
					}
				})
				.always(function () {
					$btn.prop('disabled', false);
				});
		});

		$(document).on('click', '.ashna-unlock-btn', function () {
			var $btn = $(this);
			var target = $btn.attr('data-target');
			$btn.prop('disabled', true).text('در حال بازگشایی...');

			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ashna_admin_unlock_target',
					nonce: ashnaAdminParams.nonce,
					target: target
				}
			}).done(function (res) {
				if (res && res.success) {
					$btn.closest('tr').fadeOut(200);
					showToast('✅ مسدودی شماره/IP برطرف شد.');
				} else {
					$btn.prop('disabled', false).text('رفع مسدودی آنی (Unlock)');
				}
			});
		});

		// Fast failover: bring sidelined gateways back and clear health stats (no page reload,
		// so unsaved form edits are kept).
		$('#ashna-reset-gw-health').on('click', function () {
			var $btn = $(this);
			var label = $btn.text();
			$btn.prop('disabled', true).text('در حال بازنشانی...');
			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ashna_admin_reset_gateway_health',
					nonce: ashnaAdminParams.nonce
				}
			})
				.done(function (res) {
					if (res && res.success) {
						$('#ashna-tab-sms_gateways').attr('data-sidelined-gw', '');
						syncSmsGatewayHeaderPills();
						$('.ashna-gw-health-table tbody tr').each(function () {
							var $row = $(this);
							if ($row.attr('data-gw') !== 'sandbox') {
								$row.find('.ashna-gw-health-state').html('<span class="ashna-pill is-muted">هنوز استفاده نشده</span>');
							}
							$row.find('.ashna-gw-health-num, .ashna-gw-health-error').text('—');
							$row.find('.ashna-gw-probe').remove();
							if ($row.attr('data-gw') !== 'sandbox') {
								$row.find('.ashna-gw-health-slot').text((parseFloat($('#gateway_timeout').val()) || 5).toFixed(1) + ' ثانیه');
							}
						});
						showToast('✅ ' + res.data.message);
					} else {
						showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا در بازنشانی وضعیت درگاه‌ها.'), true);
					}
				})
				.fail(function () {
					showToast('❌ خطا در ارتباط با سرور.', true);
				})
				.always(function () {
					$btn.prop('disabled', false).text(label);
				});
		});

		// 10. Import JSON & Reset Settings
		$('#ashna_import_settings_btn').on('click', function () {
			var jsonText = ($('#ashna_import_json_box').val() || '').trim();
			if (!jsonText) {
				showToast('لطفاً ابتدا کد JSON تنظیمات را وارد کنید.', true);
				return;
			}
			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ashna_admin_import_settings',
					nonce: ashnaAdminParams.nonce,
					json_data: jsonText
				}
			}).done(function (res) {
				if (res && res.success) {
					showToast('✅ ' + res.data.message);
					setTimeout(function () {
						window.location.reload();
					}, 900);
				} else {
					showToast('❌ ' + (res && res.data ? res.data.message : 'خطا در درون‌ریزی'), true);
				}
			});
		});

		$('#ashna_reset_defaults_btn').on('click', function () {
			if (!window.confirm('آیا مطمئن هستید که می‌خواهید تمام تنظیمات را به حالت پیش‌فرض بازنشانی کنید؟')) {
				return;
			}
			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ashna_admin_reset_settings',
					nonce: ashnaAdminParams.nonce
				}
			}).done(function (res) {
				if (res && res.success) {
					showToast('✅ ' + res.data.message);
					setTimeout(function () {
						window.location.reload();
					}, 800);
				}
			});
		});

		/* --------------------------------------------------------------
		 * Social sign-in: guided setup helpers
		 * -------------------------------------------------------------- */
		var $ssoTab = $('#ashna-tab-social');

		function ssoFallbackCopy(text) {
			return new Promise(function (resolve, reject) {
				var area = document.createElement('textarea');
				area.value = text;
				area.setAttribute('readonly', 'readonly');
				area.style.position = 'fixed';
				area.style.top = '-1000px';
				document.body.appendChild(area);
				area.select();
				var ok = false;
				try {
					ok = document.execCommand('copy');
				} catch (e) {
					ok = false;
				}
				document.body.removeChild(area);
				if (ok) {
					resolve();
				} else {
					reject(new Error('copy failed'));
				}
			});
		}

		function ssoCopyText(text) {
			if (navigator.clipboard && window.isSecureContext) {
				// Some browsers expose the API but still refuse it (permissions, focus);
				// fall back to the selection trick instead of failing the click.
				return navigator.clipboard.writeText(text).catch(function () {
					return ssoFallbackCopy(text);
				});
			}
			return ssoFallbackCopy(text);
		}

		$ssoTab.on('click', '.ashna-sso-copy', function () {
			var $btn = $(this);
			var text = $btn.attr('data-copy') || '';
			if (!text) {
				return;
			}
			ssoCopyText(text).then(function () {
				$btn.addClass('is-copied');
				showToast('آدرس بازگشتی کپی شد؛ همین را در کنسول ثبت کنید.');
				window.setTimeout(function () {
					$btn.removeClass('is-copied');
				}, 2200);
			}).catch(function () {
				showToast('کپی خودکار ممکن نشد؛ آدرس را دستی انتخاب و کپی کنید.', true);
			});
		});

		$ssoTab.on('click', '.ashna-sso-eye', function () {
			var $btn = $(this);
			var $input = $btn.siblings('input');
			var show = $input.attr('type') === 'password';
			$input.attr('type', show ? 'text' : 'password');
			$btn.toggleClass('is-visible', show).attr('aria-pressed', show ? 'true' : 'false');
		});

		function ssoHint($card, field, message, tone) {
			var $hint = $card.find('[data-sso-hint="' + field + '"]');
			if (!$hint.length) {
				return;
			}
			$hint.removeClass('is-warn is-ok');
			if (message) {
				$hint.text(message);
				if (tone) {
					$hint.addClass(tone);
				}
			}
		}

		function ssoValidateField($card, $input) {
			var provider = $card.attr('data-sso-provider');
			var field = $input.attr('data-sso-field');
			var value = String($input.val() || '').trim();
			var $hint = $card.find('[data-sso-hint="' + field + '"]');
			var problem = '';
			var good = '';

			if (field === 'client_id') {
				if (!value) {
					problem = 'Client ID را از پنل ارائه‌دهنده کپی کنید.';
				} else if (provider === 'google' && value.toLowerCase().indexOf('.apps.googleusercontent.com') === -1) {
					problem = 'Client ID گوگل باید به ‎.apps.googleusercontent.com‎ ختم شود و با یک عدد شروع شود.';
				} else if (provider === 'telegram' && !/^[0-9]{5,20}$/.test(value)) {
					problem = 'Client ID تلگرام فقط عدد است (شناسهٔ بات).';
				} else {
					good = 'قالب شناسه درست است.';
				}
			} else {
				var hasSaved = $card.attr('data-sso-has-secret') === '1';
				if (!value) {
					if (hasSaved) {
						good = 'Secret ذخیره شده است؛ برای تغییر مقدار جدید را وارد کنید.';
					} else {
						problem = 'Client Secret را وارد کنید.';
					}
				} else if (provider === 'telegram' && /^[0-9]{5,20}:[A-Za-z0-9_-]{20,}$/.test(value)) {
					problem = 'این توکن بات است، نه Client Secret؛ Secret را از Bot Settings → Web Login بردارید.';
				} else if (value.length < 8) {
					problem = 'این مقدار کوتاه‌تر از یک Client Secret معمولی است.';
				} else {
					good = 'قالب Secret درست به نظر می‌رسد.';
				}
			}

			$input.removeClass('is-invalid is-valid');
			if (problem) {
				$input.addClass('is-invalid');
				ssoHint($card, field, problem, 'is-warn');
			} else {
				$input.addClass('is-valid');
				ssoHint($card, field, good, 'is-ok');
			}
		}

		$ssoTab.on('input change', 'input[data-sso-field]', function () {
			ssoValidateField($(this).closest('.ashna-sso-card'), $(this));
		});

		$ssoTab.on('change', 'input[data-sso-toggle]', function () {
			var provider = $(this).attr('data-sso-toggle');
			$('[data-sso-pill="' + provider + '"]').each(function () {
				var $pill = $(this);
				$pill.removeClass('is-ok is-warn is-muted is-err is-info').addClass('is-warn');
				$pill.find('[data-sso-pill-text]').text('در انتظار ذخیره');
			});
		});

		var ssoStateLabels = {
			ready: 'آماده',
			check: 'نیاز به بررسی',
			incomplete: 'ناقص',
			off: 'خاموش'
		};
		var ssoStateClasses = {
			ready: 'is-ok',
			check: 'is-warn',
			incomplete: 'is-warn',
			off: 'is-muted'
		};
		var ssoIcons = {
			ok: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
			warn: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
			error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
			info: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
		};

		function ssoShapeOk(provider, value) {
			if (!value) {
				return false;
			}
			if (provider === 'google') {
				return value.toLowerCase().indexOf('.apps.googleusercontent.com') !== -1;
			}
			return /^[0-9]{5,20}$/.test(value);
		}

		function ssoSetPill(provider, state) {
			$('[data-sso-pill="' + provider + '"]').each(function () {
				var $pill = $(this);
				$pill.removeClass('is-ok is-warn is-muted is-err is-info').addClass(ssoStateClasses[state] || 'is-info');
				$pill.find('[data-sso-pill-text]').text(ssoStateLabels[state] || '');
			});
		}

		// Called by the inline save handler once the server has accepted the form.
		window.ashnaSsoAfterSave = function () {
			$ssoTab.find('.ashna-sso-card').each(function () {
				var $card = $(this);
				var provider = $card.attr('data-sso-provider');
				var on = $card.find('[data-sso-toggle]').prop('checked');
				var $id = $card.find('[data-sso-field="client_id"]');
				var $secret = $card.find('[data-sso-field="client_secret"]');
				var typed = $.trim(String($secret.val() || ''));

				if (typed) {
					$card.attr('data-sso-has-secret', '1');
					$secret.val('').attr('placeholder', 'ذخیره شده — برای تغییر، مقدار جدید را وارد کنید').removeClass('is-valid is-invalid');
					$card.find('[data-sso-hint="client_secret"]').removeClass('is-warn').addClass('is-ok').text('ذخیره شد و دیگر نمایش داده نمی‌شود.');
				}

				var idOk = ssoShapeOk(provider, $.trim(String($id.val() || '')));
				var hasSecret = $card.attr('data-sso-has-secret') === '1';
				var state;
				if (!on) {
					state = 'off';
				} else if (idOk && hasSecret) {
					state = 'ready';
				} else {
					state = 'incomplete';
				}
				ssoSetPill(provider, state);
			});
		};

		$ssoTab.on('click', '.ashna-sso-check', function () {
			var $btn = $(this);
			var provider = $btn.attr('data-provider');
			var $card = $btn.closest('.ashna-sso-card');
			var $result = $card.find('[data-sso-result="' + provider + '"]');
			if ($btn.hasClass('is-loading')) {
				return;
			}
			$btn.addClass('is-loading').prop('disabled', true);
			$result.attr('hidden', 'hidden').empty();

			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ashna_admin_sso_check',
					nonce: ashnaAdminParams.nonce,
					provider: provider
				}
			}).done(function (res) {
				if (!res || !res.success || !res.data) {
					var msg = res && res.data && res.data.message ? res.data.message : 'بررسی انجام نشد.';
					$result.removeClass('is-warn is-ok').addClass('is-error')
						.html('<p class="ashna-sso-result-title">بررسی انجام نشد</p><div class="ashna-sso-check-row is-error">' + ssoIcons.error + '<span>' + $('<div>').text(msg).html() + '</span></div>')
						.removeAttr('hidden');
					return;
				}

				var data = res.data;
				var titles = {
					ready: 'همه‌چیز آماده است',
					check: 'کار می‌کند، اما یک هشدار دارد',
					incomplete: 'هنوز آماده نیست'
				};
				var html = '<p class="ashna-sso-result-title">' + (titles[data.state] || 'نتیجهٔ بررسی') + '</p>';
				(data.checks || []).forEach(function (check) {
					var tone = check.status === 'ok' ? 'is-ok' : (check.status === 'warn' ? 'is-warn' : (check.status === 'error' ? 'is-error' : 'is-info'));
					var icon = ssoIcons[check.status] || ssoIcons.info;
					html += '<div class="ashna-sso-check-row ' + tone + '">' + icon + '<span><strong>' + $('<div>').text(check.label || '').html() + ':</strong> ' + $('<div>').text(check.text || '').html() + '</span></div>';
				});
				$result.removeClass('is-warn is-ok is-error')
					.addClass(data.state === 'ready' ? 'is-ok' : (data.state === 'incomplete' ? 'is-error' : 'is-warn'))
					.html(html)
					.removeAttr('hidden');

				$ssoTab.find('[data-sso-pill="' + provider + '"]').each(function () {
					var $pill = $(this);
					$pill.removeClass('is-ok is-warn is-muted is-err is-info').addClass(ssoStateClasses[data.state] || 'is-info');
					$pill.find('[data-sso-pill-text]').text(ssoStateLabels[data.state] || '');
				});
			}).fail(function () {
				$result.removeClass('is-warn is-ok').addClass('is-error')
					.html('<p class="ashna-sso-result-title">ارتباط با سرور برقرار نشد</p><div class="ashna-sso-check-row is-error">' + ssoIcons.error + '<span>درخواست بررسی به سایت نرسید؛ صفحه را رفرش کنید و دوباره امتحان کنید.</span></div>')
					.removeAttr('hidden');
			}).always(function () {
				$btn.removeClass('is-loading').prop('disabled', false);
			});
		});
	});
})(jQuery);
