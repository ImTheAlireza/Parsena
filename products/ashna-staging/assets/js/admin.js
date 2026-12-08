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
			document.documentElement.classList.add('ashna-admin-page');
			document.documentElement.classList.toggle('ashna-admin-dark', !!isDark);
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

		// 2. Sidebar Navigation Tabs & Unified Cross-Tab Target Router
		var $navItems = $('.ashna-nav-item');
		var $panels = $('.ashna-panel');
		var jumpScrollTimer = null;
		var jumpHighlightTimer = null;

		function activateTab(tabId) {
			if (!tabId || !$('#ashna-tab-' + tabId).length) {
				return false;
			}
			$navItems.removeClass('active');
			$navItems.filter('[data-tab="' + tabId + '"]').addClass('active');

			$panels.removeClass('active');
			$('#ashna-tab-' + tabId).addClass('active');

			try {
				sessionStorage.setItem('ashna_v2_active_tab', tabId);
			} catch (e) {}
			return true;
		}

		function parseHashRoute(hashStr) {
			if (!hashStr || hashStr.length < 2 || hashStr.charAt(0) !== '#') {
				return null;
			}
			var raw = hashStr.slice(1);
			var slashIdx = raw.indexOf('/');
			var tabPart = slashIdx !== -1 ? raw.slice(0, slashIdx) : raw;
			var targetPart = slashIdx !== -1 ? raw.slice(slashIdx + 1) : '';
			tabPart = tabPart.replace(/[^a-z0-9_]/gi, '');
			targetPart = targetPart.replace(/[^a-z0-9_-]/gi, '');
			if (!tabPart || !$('#ashna-tab-' + tabPart).length) {
				return null;
			}
			return { tab: tabPart, target: targetPart };
		}

		function revealJumpAncestors($targetEl) {
			var didAnimateOpen = false;
			$targetEl.parents('details').each(function () {
				if (!this.open) {
					this.open = true;
				}
			});
			var $accCard = $targetEl.closest('.ashna-accordion-card');
			if ($accCard.length && !$accCard.hasClass('is-open')) {
				var $trigger = $accCard.children('.ashna-accordion-trigger').first();
				if ($trigger.length) {
					$trigger.trigger('click');
				}
				if (!$accCard.hasClass('is-open')) {
					$('.ashna-accordion-card.is-open').not($accCard).each(function () {
						$(this).removeClass('is-open').children('.ashna-accordion-body').stop(true, true).hide();
					});
					$accCard.addClass('is-open').children('.ashna-accordion-body').stop(true, true).slideDown(300);
				}
				didAnimateOpen = true;
			}
			return didAnimateOpen;
		}

		function triggerOrangeFlash(flashEl) {
			if (!flashEl) {
				return;
			}
			$('.is-jump-highlight').not(flashEl).removeClass('is-jump-highlight');
			if (jumpHighlightTimer) {
				window.clearTimeout(jumpHighlightTimer);
				jumpHighlightTimer = null;
			}
			flashEl.classList.remove('is-jump-highlight');
			void flashEl.offsetWidth;
			flashEl.classList.add('is-jump-highlight');
			jumpHighlightTimer = window.setTimeout(function () {
				flashEl.classList.remove('is-jump-highlight');
				jumpHighlightTimer = null;
			}, 1750);
		}

		function navigateToTabAndTarget(targetTab, targetAnchor, opts) {
			opts = opts || {};
			if (jumpScrollTimer) {
				window.clearTimeout(jumpScrollTimer);
				jumpScrollTimer = null;
			}
			var wasActive = targetTab && $('#ashna-tab-' + targetTab).hasClass('active');
			if (targetTab) {
				activateTab(targetTab);
			}
			if (!targetAnchor) {
				if (!opts.skipTopScroll) {
					window.scrollTo({ top: 0, behavior: opts.instantScroll ? 'auto' : 'smooth' });
				}
				return;
			}
			var rawEl = document.getElementById(targetAnchor);
			if (!rawEl) {
				return;
			}
			var $targetEl = $(rawEl);
			var openedAccordion = revealJumpAncestors($targetEl);
			var delayMs = openedAccordion ? 360 : (!wasActive ? 140 : 40);

			jumpScrollTimer = window.setTimeout(function () {
				jumpScrollTimer = null;
				var liveEl = document.getElementById(targetAnchor);
				if (!liveEl) {
					return;
				}
				var $live = $(liveEl);
				var isControl = /^(INPUT|SELECT|TEXTAREA)$/.test(liveEl.tagName);
				var $fieldWrap = isControl ? $live.closest('.ashna-field') : $();
				var scrollEl = ($fieldWrap.length ? $fieldWrap[0] : liveEl);
				var rect = scrollEl.getBoundingClientRect();
				if (rect.width > 0 || rect.height > 0) {
					var wpBarH = ($('#wpadminbar').length && $('#wpadminbar').is(':visible')) ? ($('#wpadminbar').outerHeight() || 32) : 0;
					var topbarH = $('.ashna-topbar').length ? ($('.ashna-topbar').outerHeight() || 84) : 84;
					var safeTop = Math.max(96, Math.round(wpBarH + topbarH + 18));
					var curTop = window.pageYOffset || document.documentElement.scrollTop || 0;
					var destY = Math.max(0, Math.round(curTop + rect.top - safeTop));
					window.scrollTo({ top: destY, behavior: opts.instantScroll ? 'auto' : 'smooth' });
				}
				if (typeof liveEl.focus === 'function' && /^(INPUT|SELECT|TEXTAREA|BUTTON|A)$/.test(liveEl.tagName)) {
					try {
						liveEl.focus({ preventScroll: true });
					} catch (e) {}
				}
				triggerOrangeFlash(liveEl);
			}, delayMs);
		}

		$navItems.on('click', function () {
			activateTab($(this).attr('data-tab'));
		});

		$(document).on('click', '.ashna-jump-tab', function () {
			var targetTab = $(this).attr('data-target-tab');
			var targetAnchor = $(this).attr('data-ashna-jump-target') || '';
			if (targetTab) {
				navigateToTabAndTarget(targetTab, targetAnchor);
			}
		});

		var initialHashRoute = parseHashRoute(window.location.hash);
		if (initialHashRoute) {
			navigateToTabAndTarget(initialHashRoute.tab, initialHashRoute.target, { instantScroll: true });
		} else {
			try {
				var lastTab = sessionStorage.getItem('ashna_v2_active_tab');
				if (lastTab && !$('#ashna-tab-' + lastTab).hasClass('active')) {
					activateTab(lastTab);
				}
			} catch (e) {}
		}

		$(window).on('hashchange', function () {
			var hashRoute = parseHashRoute(window.location.hash);
			if (hashRoute) {
				navigateToTabAndTarget(hashRoute.tab, hashRoute.target);
			}
		});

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
			var smsExcluded = chanVal === 'bale' || chanVal === 'messenger' || chanVal === 'intl';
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
			var prevGwId = $gwHiddenInput.val();

			$gwCards.removeClass('selected').attr('aria-pressed', 'false');
			$card.addClass('selected').attr('aria-pressed', 'true');
			$gwHiddenInput.val(gwId);
			$('#ashna-topbar-gw-name').text(gwTitle);
			refreshFailoverStrip();
			syncSmsGatewayHeaderPills();
			if (typeof syncWebOtpSnippets === 'function') {
				syncWebOtpSnippets();
			}
			if (gwId !== prevGwId) {
				markFormDirty();
			}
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
			var targetAnchor = $(this).attr('data-ashna-jump-target') || '';
			navigateToTabAndTarget(targetTab, targetAnchor);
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
			messenger: 'فقط پیام‌رسان‌ها',
			intl_fallback_sms: 'تلگرام/واتساپ ← پیامک',
			intl: 'فقط تلگرام/واتساپ'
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
			var smartOn = $('#smart_routing_enabled').is(':checked');
			var isEmailOnly = modeVal === 'email_only';
			var isPhoneAndEmail = modeVal === 'phone_and_email';
			var smartActive = smartOn && isPhoneAndEmail;

			$pillMode.text('ورودی: ' + (afLoginLabels[modeVal] || modeVal));
			$('#ashna-af-pill-channel')
				.toggleClass('is-muted', isEmailOnly)
				.toggleClass('is-green', !isEmailOnly)
				.text(isEmailOnly ? 'ارسال موبایل: غیرفعال' : 'ارسال: ' + (afChannelLabels[chanVal] || chanVal));
			$('#ashna-af-pill-digits').text('کد ' + otpLen + ' رقمی');
			$('#ashna-af-pill-smart')
				.toggleClass('is-green', smartActive)
				.toggleClass('is-muted', !smartActive)
				.text(smartActive ? 'Smart Routing فعال' : (!isPhoneAndEmail ? 'Smart Routing: فقط موبایل/ایمیل' : 'Smart Routing خاموش'));
			$('#ashna-af-pill-passkey')
				.toggleClass('is-green', passkeyOn)
				.toggleClass('is-muted', !passkeyOn)
				.text(passkeyOn ? 'Passkey فعال' : 'Passkey خاموش');
		}

		function getMessengerReadinessMap() {
			var baleMode = $('input[name="ashna[bale_mode]"]:checked').val() || 'safir';
			var baleReady = baleMode === 'bot'
				? !!$.trim($('#bale_bot_token').val())
				: (!!$.trim($('#bale_api_key').val()) && !!$.trim($('#bale_bot_id').val()));
			var msgwayKey = !!$.trim($('#msgway_api_key').val());
			var msgwayReady = msgwayKey && !!$.trim($('#msgway_messenger_template_id').val());

			var tgOn = $('#telegram_enabled').is(':checked');
			var tgMode = $('input[name="ashna[telegram_mode]"]:checked').val() || 'gateway';
			var tgReady = tgOn && (tgMode === 'bot' ? !!$.trim($('#telegram_bot_token').val()) : !!$.trim($('#telegram_gateway_token').val()));

			var waOn = $('#whatsapp_enabled').is(':checked');
			var waReady = waOn && !!$.trim($('#whatsapp_access_token').val()) && !!$.trim($('#whatsapp_phone_number_id').val()) && !!$.trim($('#whatsapp_template_name').val());

			var eitaaOn = $('#eitaa_enabled').is(':checked');
			var eitaaMode = $('input[name="ashna[eitaa_mode]"]:checked').val() || 'msgway';
			var eitaaReady = eitaaOn && (eitaaMode === 'bot' ? !!$.trim($('#eitaa_bot_token').val()) : (msgwayKey && (parseInt($('#eitaa_msgway_provider').val(), 10) || 0) > 0));

			var rubikaOn = $('#rubika_enabled').is(':checked');
			var rubikaMode = $('input[name="ashna[rubika_mode]"]:checked').val() || 'msgway';
			var rubikaReady = rubikaOn && (rubikaMode === 'bot' ? !!$.trim($('#rubika_bot_token').val()) : (msgwayKey && (parseInt($('#rubika_msgway_provider').val(), 10) || 0) > 0));

			return {
				bale: { on: true, ready: baleReady, text: baleReady ? (baleMode === 'bot' ? 'بله: ربات آماده' : 'بله: سفیر v3 آماده') : (baleMode === 'bot' ? 'بله: در انتظار توکن ربات' : 'بله: در انتظار کلید سفیر') },
				msgway_messenger: { on: true, ready: msgwayReady },
				telegram: { on: tgOn, ready: tgReady },
				whatsapp: { on: waOn, ready: waReady },
				eitaa: { on: eitaaOn, ready: eitaaReady },
				rubika: { on: rubikaOn, ready: rubikaReady }
			};
		}

		function syncBaleEmailHeaderPills() {
			var $pillBale = $('#ashna-be-pill-bale');
			if (!$pillBale.length) {
				return;
			}
			var rMap = getMessengerReadinessMap();
			$pillBale
				.toggleClass('is-green', rMap.bale.ready)
				.toggleClass('is-amber', !rMap.bale.ready)
				.text(rMap.bale.text);

			$('#ashna-be-pill-msgway')
				.toggleClass('is-green', rMap.msgway_messenger.ready)
				.toggleClass('is-muted', !rMap.msgway_messenger.ready)
				.text(rMap.msgway_messenger.ready ? 'راه‌پیام: آماده' : 'راه‌پیام: تنظیم‌نشده');

			var irReadyCount = (rMap.eitaa.ready ? 1 : 0) + (rMap.rubika.ready ? 1 : 0);
			$('#ashna-be-pill-iranian')
				.toggleClass('is-green', irReadyCount > 0)
				.toggleClass('is-muted', irReadyCount === 0)
				.text(irReadyCount > 0 ? 'ایتا/روبیکا: ' + irReadyCount + ' آماده' : 'ایتا/روبیکا: خاموش');

			var intlReadyCount = (rMap.telegram.ready ? 1 : 0) + (rMap.whatsapp.ready ? 1 : 0);
			$('#ashna-be-pill-intl')
				.toggleClass('is-green', intlReadyCount > 0)
				.toggleClass('is-muted', intlReadyCount === 0)
				.text(intlReadyCount > 0 ? 'تلگرام/واتساپ: ' + intlReadyCount + ' آماده' : 'تلگرام/واتساپ: خاموش');

			var allMsgrReady = !!(rMap.bale.ready || rMap.msgway_messenger.ready || rMap.eitaa.ready || rMap.rubika.ready || rMap.telegram.ready || rMap.whatsapp.ready);
			$('#ashna-af-sr-intl-status')
				.removeClass('is-ok is-warn')
				.addClass(intlReadyCount > 0 ? 'is-ok' : 'is-warn')
				.text(intlReadyCount > 0 ? 'تلگرام/واتساپ: آماده' : 'تلگرام/واتساپ: خاموش (فقط سوئیچ به ایمیل)');
			$('#ashna-af-sr-all-status')
				.removeClass('is-ok is-muted')
				.addClass(allMsgrReady ? 'is-ok' : 'is-muted')
				.text(allMsgrReady ? 'پیام‌رسان جایگزین پیامک: آماده' : 'پیام‌رسان جایگزین پیامک: تنظیم‌نشده');

			[
				{ key: 'telegram', sel: '#ashna-be-tg-badge' },
				{ key: 'whatsapp', sel: '#ashna-be-wa-badge' },
				{ key: 'eitaa', sel: '#ashna-be-eitaa-badge' },
				{ key: 'rubika', sel: '#ashna-be-rubika-badge' }
			].forEach(function (item) {
				var st = rMap[item.key];
				$(item.sel)
					.removeClass('is-ok is-warn is-muted')
					.addClass(st.ready ? 'is-ok' : (st.on ? 'is-warn' : 'is-muted'))
					.text(st.ready ? 'آماده ارسال' : (st.on ? 'تنظیم ناقص' : 'خاموش'));
			});

			$('.ashna-messenger-priority-chip[data-gw-slug]').each(function () {
				var $chip = $(this);
				var slug = $chip.attr('data-gw-slug');
				var st = rMap[slug];
				if (!st) { return; }
				$chip.toggleClass('is-ready', !!st.ready).toggleClass('is-off', !st.ready);
				$chip.find('.ashna-priority-state').text(st.ready ? 'آماده' : 'خاموش');
			});

			var emailCustom = !!$.trim($('#email_from_address').val()) || !!$.trim($('#email_from_name').val());
			$('#ashna-be-pill-email')
				.toggleClass('is-blue', emailCustom)
				.toggleClass('is-muted', !emailCustom)
				.text(emailCustom ? 'ایمیل: فرستنده سفارشی' : 'ایمیل: پیش‌فرض سایت');

			var loginMode = $('input[name="ashna[login_mode]"]:checked').val() || 'phone_and_email';
			var chanVal = $('input[name="ashna[mobile_delivery_channel]"]:checked').val() || 'sms_fallback_bale';
			var isEmailOnly = loginMode === 'email_only';
			var usesMessenger = chanVal !== 'sms';
			var messengersExcluded = isEmailOnly || chanVal === 'sms';
			$('#ashna-be-pill-route')
				.toggleClass('is-blue', isEmailOnly)
				.toggleClass('is-purple', !isEmailOnly && usesMessenger)
				.toggleClass('is-muted', !isEmailOnly && !usesMessenger)
				.text(isEmailOnly ? 'مسیر فعال: فقط ایمیل' : 'مسیر فعال: ' + (afChannelLabels[chanVal] || chanVal));

			$('#ashna-be-channel-notice').prop('hidden', !messengersExcluded);
			if (messengersExcluded) {
				$('#ashna-be-channel-notice-text').html(
					isEmailOnly
						? 'در تب «روش و مسیر ورود»، حالت ورود روی <strong>فقط ایمیل</strong> است؛ پیام‌رسان‌های بله و راه‌پیام فعلاً در مسیر ارسال قرار ندارند و فقط تنظیمات ایمیل استفاده می‌شود.'
						: 'در تب «روش و مسیر ورود»، کانال ارسال موبایل روی <strong>فقط پیامک (SMS)</strong> است؛ برای ارسال کد از طریق بله یا پیام‌رسان‌های ایرانی، مسیر ارسال را تغییر دهید.'
				);
			}
		}

		$('input[name="ashna[login_mode]"]').on('change', function () {
			var modeVal = $(this).val();
			var isEmailOnly = modeVal === 'email_only';
			var isPhoneAndEmail = modeVal === 'phone_and_email';
			$('#ashna-mobile-strategy-card').toggleClass('is-strategy-disabled', isEmailOnly);
			$('#ashna-smart-routing-card').toggleClass('is-sr-disabled', !isPhoneAndEmail);
			$('#ashna-smart-routing-card .ashna-af-sr-mode-notice').toggle(!isPhoneAndEmail);
			syncAuthFlowHeaderPills();
			syncBaleEmailHeaderPills();
		});

		$('#smart_routing_enabled').on('change', function () {
			var easeName = $.easing && $.easing.ashna8080 ? 'ashna8080' : 'swing';
			if ($(this).is(':checked')) {
				$('#ashna-smart-routing-body').stop(true, true).slideDown(220, easeName);
			} else {
				$('#ashna-smart-routing-body').stop(true, true).slideUp(200, easeName);
			}
			syncAuthFlowHeaderPills();
		});

		$('input[name="ashna[mobile_delivery_channel]"], #otp_length').on('change', function () {
			var chanVal = $('input[name="ashna[mobile_delivery_channel]"]:checked').val() || 'sms_fallback_bale';
			var showChain = chanVal === 'messenger' || chanVal === 'messenger_fallback_sms' || chanVal === 'intl' || chanVal === 'intl_fallback_sms';
			var easeName = $.easing && $.easing.ashna8080 ? 'ashna8080' : 'swing';
			if (showChain) {
				$('#ashna-messenger-chain-config').stop(true, true).slideDown(220, easeName);
			} else {
				$('#ashna-messenger-chain-config').stop(true, true).slideUp(200, easeName);
			}
			syncAuthFlowHeaderPills();
			syncSmsGatewayHeaderPills();
			syncBaleEmailHeaderPills();
		});

		$(document).on('click', '.ashna-priority-move', function () {
			var dir = parseInt($(this).attr('data-dir'), 10);
			var $chip = $(this).closest('.ashna-messenger-priority-chip');
			var $list = $('#ashna-messenger-priority-list');
			if (!$chip.length || !$list.length) {
				return;
			}
			if (dir < 0 && $chip.prev().length) {
				$chip.insertBefore($chip.prev());
			} else if (dir > 0 && $chip.next().length) {
				$chip.insertAfter($chip.next());
			} else {
				return;
			}
			var order = [];
			$list.find('.ashna-messenger-priority-chip').each(function (idx) {
				$(this).find('.ashna-priority-rank').text(idx + 1);
				order.push($(this).attr('data-gw-slug'));
			});
			$('#messenger_priority_order').val(order.join(','));
			markFormDirty();
		});
		syncAuthFlowHeaderPills();
		syncBaleEmailHeaderPills();

		$('#auto_register').on('change', function () {
			var easeName = $.easing && $.easing.ashna8080 ? 'ashna8080' : 'swing';
			if ($(this).is(':checked')) {
				$('#ashna-auto-register-fields').stop(true, true).slideDown(240, easeName);
				$('#ashna-reg-fields-card').stop(true, true).slideDown(240, easeName);
			} else {
				$('#ashna-auto-register-fields').stop(true, true).slideUp(240, easeName);
				$('#ashna-reg-fields-card').stop(true, true).slideUp(240, easeName);
			}
		});

		// 4.5. Custom Registration Fields Builder (Step 3 Post-OTP)
		(function initRegFieldsBuilder() {
			var $builder = $('#ashna-reg-fields-builder');
			if (!$builder.length) {
				return;
			}

			var $list = $('#ashna-rf-list');
			var $empty = $('#ashna-rf-empty');
			var $countPill = $('#ashna-rf-count-pill');
			var tplHtml = $('#ashna-reg-field-tpl').html() || '';
			var presets = {};
			var typeLabels = {};

			try {
				presets = JSON.parse($builder.attr('data-presets') || '{}') || {};
			} catch (e1) {}
			try {
				typeLabels = JSON.parse($builder.attr('data-type-labels') || '{}') || {};
			} catch (e2) {}

			function getItems() {
				return $list.children('.ashna-rf-item');
			}

			function collectExistingKeys() {
				var map = {};
				getItems().each(function () {
					var k = $.trim(String($(this).find('[data-rf-prop="meta_key"]').val() || '')).toLowerCase();
					if (k) {
						map[k] = $(this);
					}
				});
				return map;
			}

			function syncItemUi($item) {
				var label = $.trim(String($item.find('[data-rf-prop="label"]').val() || '')) || 'فیلد جدید';
				var type = String($item.find('[data-rf-prop="type"]').val() || 'text');
				var req = String($item.find('[data-rf-prop="requirement"]').val() || 'optional');
				var enabled = $item.find('input[type="checkbox"][data-rf-prop="enabled"]').is(':checked');

				$item.attr('data-rf-type', type).toggleClass('is-disabled', !enabled);
				$item.find('.ashna-rf-item-title').text(label);
				$item.find('.ashna-rf-badge-type').text(typeLabels[type] || type);
				$item
					.find('.ashna-rf-badge-req')
					.toggleClass('is-warn', req === 'required')
					.toggleClass('is-muted', req !== 'required')
					.text(req === 'required' ? 'الزامی' : 'اختیاری');

				var hasOptions = type === 'select' || type === 'radio';
				var uniqueOk = type !== 'checkbox' && type !== 'radio' && type !== 'select' && type !== 'textarea';
				var showLen = type === 'text' || type === 'textarea' || type === 'number' || type === 'tel' || type === 'email';

				$item.find('.ashna-rf-options-wrap').toggle(hasOptions);
				$item.find('.ashna-rf-unique-wrap').toggle(uniqueOk);
				$item.find('.ashna-rf-len-wrap').toggle(showLen);
			}

			function reindexItems() {
				var $items = getItems();
				var activeCount = 0;
				var existingKeys = {};

				$items.each(function (idx) {
					var $item = $(this);
					$item.attr('data-rf-index', idx);
					$item.find('.ashna-rf-order-num').text(idx + 1);
					$item.find('[data-rf-prop]').each(function () {
						var prop = $(this).attr('data-rf-prop');
						if (prop) {
							$(this).attr('name', 'ashna[custom_registration_fields][' + idx + '][' + prop + ']');
						}
					});

					if ($item.find('input[type="checkbox"][data-rf-prop="enabled"]').is(':checked')) {
						activeCount++;
					}
					var k = $.trim(String($item.find('[data-rf-prop="meta_key"]').val() || '')).toLowerCase();
					if (k) {
						existingKeys[k] = true;
					}
				});

				$empty.toggle($items.length === 0);
				if ($countPill.length) {
					$countPill
						.toggleClass('is-ok', activeCount > 0)
						.toggleClass('is-muted', activeCount === 0)
						.text(activeCount > 0 ? activeCount + ' فیلد فعال' : 'بدون فیلد سفارشی');
				}

				$builder.find('.ashna-rf-preset-btn').each(function () {
					var pKey = $(this).attr('data-rf-preset') || '';
					var def = presets[pKey];
					var used = !!(def && def.meta_key && existingKeys[String(def.meta_key).toLowerCase()]);
					$(this).toggleClass('is-added', used);
				});
			}

			function nextCustomMetaKey(existingMap) {
				var n = getItems().length + 1;
				while (existingMap['custom_field_' + n]) {
					n++;
				}
				return 'custom_field_' + n;
			}

			function openItem($item) {
				if (!$item.hasClass('is-open')) {
					$item.addClass('is-open');
					$item.find('.ashna-rf-item-head').attr('aria-expanded', 'true');
					$item.find('.ashna-rf-item-body').stop(true, true).slideDown(180);
				}
			}

			function addField(def) {
				if (!tplHtml) {
					return;
				}
				if (getItems().length >= 30) {
					showToast('⚠️ حداکثر ۳۰ فیلد سفارشی قابل تعریف است.', true);
					return;
				}
				var idx = getItems().length;
				var $item = $(tplHtml.replace(/__INDEX__/g, String(idx)));
				var d = def || {};

				$item.find('[data-rf-prop="id"]').val(d.id || '');
				$item.find('[data-rf-prop="label"]').val(d.label || 'فیلد جدید');
				$item.find('[data-rf-prop="meta_key"]').val(d.meta_key || '');
				$item.find('[data-rf-prop="type"]').val(d.type || 'text');
				$item.find('[data-rf-prop="requirement"]').val(d.requirement || 'optional');
				$item.find('[data-rf-prop="width"]').val(d.width || 'full');
				$item.find('[data-rf-prop="placeholder"]').val(d.placeholder || '');
				$item.find('[data-rf-prop="description"]').val(d.description || '');
				$item.find('[data-rf-prop="min_len"]').val(typeof d.min_len !== 'undefined' ? d.min_len : 0);
				$item.find('[data-rf-prop="max_len"]').val(typeof d.max_len !== 'undefined' ? d.max_len : 200);

				var optText = '';
				if ($.isArray(d.options)) {
					optText = d.options
						.map(function (o) {
							if (!o || !o.label) {
								return '';
							}
							return o.value && o.value !== o.label ? o.value + '|' + o.label : o.label;
						})
						.filter(Boolean)
						.join('\n');
				} else if (typeof d.options === 'string') {
					optText = d.options;
				}
				$item.find('textarea[data-rf-prop="options"]').val(optText);

				$item.find('input[type="checkbox"][data-rf-prop="enabled"]').prop('checked', d.enabled !== 0 && d.enabled !== false);
				$item.find('input[type="checkbox"][data-rf-prop="unique"]').prop('checked', !!d.unique);
				$item.find('input[type="checkbox"][data-rf-prop="show_in_profile"]').prop('checked', d.show_in_profile !== 0 && d.show_in_profile !== false);
				$item.find('input[type="checkbox"][data-rf-prop="show_in_myaccount"]').prop('checked', d.show_in_myaccount !== 0 && d.show_in_myaccount !== false);
				$item.find('input[type="checkbox"][data-rf-prop="editable_by_user"]').prop('checked', d.editable_by_user !== 0 && d.editable_by_user !== false);

				$list.append($item);
				syncItemUi($item);
				reindexItems();
				markFormDirty();
			}

			getItems().each(function () {
				syncItemUi($(this));
			});
			reindexItems();

			$builder.on('click', '.ashna-rf-preset-btn', function () {
				var pKey = $(this).attr('data-rf-preset') || '';
				var def = presets[pKey];
				if (!def) {
					return;
				}
				var existingMap = collectExistingKeys();
				var mKey = String(def.meta_key || '').toLowerCase();
				if (mKey && existingMap[mKey]) {
					var $existing = existingMap[mKey];
					openItem($existing);
					if ($existing[0] && $existing[0].scrollIntoView) {
						$existing[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
					}
					showToast('این فیلد هم‌اکنون در فهرست وجود دارد.');
					return;
				}
				addField(def);
			});

			$('#ashna-rf-add-custom').on('click', function () {
				var existingMap = collectExistingKeys();
				addField({
					label: 'فیلد جدید',
					meta_key: nextCustomMetaKey(existingMap),
					type: 'text',
					requirement: 'optional',
					enabled: 1,
					width: 'full',
					show_in_profile: 1,
					show_in_myaccount: 1,
					editable_by_user: 1
				});
			});

			$list.on('click', '.ashna-rf-item-head', function (e) {
				if ($(e.target).closest('.ashna-switch, .ashna-rf-delete-btn, .ashna-rf-drag-handle, input, label, button').length) {
					return;
				}
				var $item = $(this).closest('.ashna-rf-item');
				var opening = !$item.hasClass('is-open');
				$item.toggleClass('is-open', opening);
				$(this).attr('aria-expanded', opening ? 'true' : 'false');
				$item.find('.ashna-rf-item-body').stop(true, true).slideToggle(180);
			});

			$list.on('keydown', '.ashna-rf-item-head', function (e) {
				if (e.target !== this) {
					return;
				}
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					$(this).trigger('click');
				}
			});

			$list.on('click', '.ashna-rf-delete-btn', function (e) {
				e.stopPropagation();
				$(this).closest('.ashna-rf-item').remove();
				reindexItems();
				markFormDirty();
			});

			// Smooth Mouse/Pointer Drag-and-Drop reordering with FLIP sibling animations
			var dragState = null;
			var dragCleanupTimer = null;

			function getTranslateY(el) {
				var st = window.getComputedStyle(el).transform;
				if (!st || st === 'none') {
					return 0;
				}
				var m3 = st.match(/^matrix3d\((.+)\)$/);
				if (m3) {
					return parseFloat(m3[1].split(',')[13]) || 0;
				}
				var m2 = st.match(/^matrix\((.+)\)$/);
				if (m2) {
					return parseFloat(m2[1].split(',')[5]) || 0;
				}
				return 0;
			}

			function animateSiblingSwap($excludeItem, mutateFn) {
				var listEl = $list[0];
				var sibs = getItems().not($excludeItem).get();
				var firstTops = sibs.map(function (el) {
					return el.offsetTop + getTranslateY(el);
				});

				mutateFn();

				var moved = false;
				var deltas = sibs.map(function (el, i) {
					var delta = firstTops[i] - el.offsetTop;
					if (Math.abs(delta) > 0.5) {
						moved = true;
						el.style.transition = 'none';
						el.style.transform = 'translate3d(0, ' + delta + 'px, 0)';
					}
					return delta;
				});

				if (!moved) {
					return;
				}

				void listEl.offsetHeight;

				sibs.forEach(function (el, i) {
					if (Math.abs(deltas[i]) > 0.5) {
						el.style.transition = 'transform 220ms cubic-bezier(0.22, 1, 0.36, 1)';
						el.style.transform = 'translate3d(0, 0, 0)';
					}
				});
			}

			$list.on('pointerdown', '.ashna-rf-drag-handle', function (e) {
				if (e.button && e.button !== 0) {
					return;
				}
				var $item = $(this).closest('.ashna-rf-item');
				if (!$item.length || getItems().length < 2) {
					return;
				}
				e.preventDefault();
				e.stopPropagation();
				if (dragCleanupTimer) {
					window.clearTimeout(dragCleanupTimer);
					dragCleanupTimer = null;
				}
				getItems().each(function () {
					this.style.transition = '';
					this.style.transform = '';
				}).removeClass('is-dragging');

				var el = $item[0];
				el.style.transition = 'box-shadow 180ms ease, opacity 180ms ease';
				el.style.transform = 'translate3d(0, 0, 0) scale(1.012)';

				dragState = {
					$item: $item,
					startIdx: $item.index(),
					anchorY: e.clientY
				};
				$item.addClass('is-dragging');
				$list.addClass('is-dragging-list');
			});

			$(document).on('pointermove.ashnaRfDrag', function (e) {
				if (!dragState) {
					return;
				}
				var y = e.clientY;
				var $dragItem = dragState.$item;
				var dragEl = $dragItem[0];
				var listClientTop = $list[0].getBoundingClientRect().top;
				var $siblings = getItems().not($dragItem);
				var swapped = false;

				$siblings.each(function () {
					var $sib = $(this);
					var mid = listClientTop + this.offsetTop + (this.offsetHeight * 0.5);
					var dragIdx = $dragItem.index();
					var sibIdx = $sib.index();

					if (y < mid && dragIdx > sibIdx) {
						var prevTop = dragEl.offsetTop;
						animateSiblingSwap($dragItem, function () {
							$dragItem.insertBefore($sib);
						});
						dragState.anchorY += (dragEl.offsetTop - prevTop);
						swapped = true;
						return false;
					}
					if (y > mid && dragIdx < sibIdx) {
						var prevTopDown = dragEl.offsetTop;
						animateSiblingSwap($dragItem, function () {
							$dragItem.insertAfter($sib);
						});
						dragState.anchorY += (dragEl.offsetTop - prevTopDown);
						swapped = true;
						return false;
					}
				});

				var dragDy = y - dragState.anchorY;
				dragEl.style.transform = 'translate3d(0, ' + dragDy + 'px, 0) scale(1.012)';
				if (swapped) {
					dragEl.offsetHeight;
				}
			});

			$(document).on('pointerup.ashnaRfDrag pointercancel.ashnaRfDrag', function () {
				if (!dragState) {
					return;
				}
				var $item = dragState.$item;
				var el = $item[0];
				var moved = $item.index() !== dragState.startIdx;
				dragState = null;

				el.style.transition = 'transform 200ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 200ms ease, opacity 200ms ease';
				el.style.transform = 'translate3d(0, 0, 0) scale(1)';

				dragCleanupTimer = window.setTimeout(function () {
					dragCleanupTimer = null;
					if (!dragState) {
						getItems().each(function () {
							this.style.transition = '';
							this.style.transform = '';
						});
						$item.removeClass('is-dragging');
						$list.removeClass('is-dragging-list');
					}
				}, 210);

				if (moved) {
					reindexItems();
					markFormDirty();
				}
			});

			$list.on('keydown', '.ashna-rf-drag-handle', function (e) {
				var $item = $(this).closest('.ashna-rf-item');
				if (e.key === 'ArrowUp' && $item.prev('.ashna-rf-item').length) {
					e.preventDefault();
					animateSiblingSwap($(), function () {
						$item.insertBefore($item.prev('.ashna-rf-item'));
					});
					reindexItems();
					markFormDirty();
					$(this).trigger('focus');
				} else if (e.key === 'ArrowDown' && $item.next('.ashna-rf-item').length) {
					e.preventDefault();
					animateSiblingSwap($(), function () {
						$item.insertAfter($item.next('.ashna-rf-item'));
					});
					reindexItems();
					markFormDirty();
					$(this).trigger('focus');
				}
			});

			$list.on('blur', 'input[data-rf-prop="meta_key"]', function () {
				var clean = String($(this).val() || '')
					.toLowerCase()
					.replace(/[^a-z0-9_]+/g, '_')
					.replace(/^_+/, '')
					.slice(0, 48);
				if (clean !== $(this).val()) {
					$(this).val(clean);
				}
				syncItemUi($(this).closest('.ashna-rf-item'));
				reindexItems();
			});

			$list.on('input change', '[data-rf-prop]', function () {
				var $item = $(this).closest('.ashna-rf-item');
				syncItemUi($item);
				reindexItems();
			});
		})();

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

		// 4.6. WebOTP Panel Toggle, Dynamic Gateway Snippets & Live Format Validator
		var webOtpSampleEl = document.getElementById('ashna-webotp-sample-text');
		var webOtpSampleHeading = webOtpSampleEl
			? (String(webOtpSampleEl.value || '').split(/\r?\n/)[0] || 'کد تایید ورود:')
			: 'کد تایید ورود:';

		function cleanWebOtpHost(raw) {
			var v = String(raw || '').trim()
				.replace(/[۰-۹]/g, function (d) { return String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); })
				.replace(/[٠-٩]/g, function (d) { return String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)); })
				.replace(/^@+/, '')
				.replace(/^https?:\/\//i, '')
				.replace(/^\/\//, '');
			v = v.split(/[/?#\s]/)[0].replace(/\.+$/, '').toLowerCase();
			return v;
		}

		function resolveWebOtpHost() {
			var $hostInput = $('#webotp_origin_host');
			var custom = cleanWebOtpHost($hostInput.val());
			if (custom) {
				return custom;
			}
			return cleanWebOtpHost($hostInput.attr('placeholder')) || cleanWebOtpHost(window.location.host) || 'localhost';
		}

		function buildWebOtpGatewayMap(host) {
			var smsirParam = $.trim($('#smsir_param_name').val()) || 'CODE';
			var farazParam = $.trim($('#farazsms_param_name').val()) || 'code';
			var ippanelParam = $.trim($('#ippanel_param_name').val()) || 'code';
			return {
				kavenegar: { label: 'کاوه‌نگار (Kavenegar)', token: '%token' },
				melipayamak: { label: 'ملی‌پیامک (Melipayamak)', token: '{0}' },
				smsir: { label: 'اس‌ام‌اس دات آی‌آر (SMS.ir)', token: '#' + smsirParam + '#' },
				farazsms: { label: 'فراز اس‌ام‌اس (FarazSMS)', token: '%' + farazParam + '%' },
				ippanel: { label: 'آی‌پی‌پنل (IPPanel)', token: '%' + ippanelParam + '%' },
				msgway: { label: 'راه‌پیام (Msgway)', token: 'کد_الگو' },
				sandbox: { label: 'استاندارد عمومی WebOTP', token: '12345' }
			};
		}

		function validateWebOtpTemplateText(rawTemplate, expectedHost) {
			var text = String(rawTemplate || '').replace(/\r\n?/g, '\n').trim();
			if (!text) {
				return {
					status: 'muted',
					html: 'نکته: علامت <code>@دامنه #کد</code> باید آخرین خط پیامک باشد و هیچ عبارتی مثل «لغو ۱۱» زیر آن نباشد.'
				};
			}
			var lines = text.split('\n').map(function (l) { return $.trim(l); }).filter(Boolean);
			var lastLine = lines[lines.length - 1] || '';
			var webOtpLineRe = /^@[a-z0-9.-]+(?::\d{1,5})?\s+#\S+$/i;
			var hasEarlierMatch = lines.slice(0, -1).some(function (l) {
				return /^@[a-z0-9.-]+(?::\d{1,5})?\s+#\S+/i.test(l);
			});

			if (hasEarlierMatch && !webOtpLineRe.test(lastLine)) {
				return {
					status: 'err',
					text: 'خط @دامنه #کد پیدا شد، اما بعد از آن متن یا عبارت دیگری (مثل «لغو ۱۱» یا امضا) قرار دارد. مرورگر فقط آخرین خط پیامک را می‌خواند.'
				};
			}
			if (/https?:\/\//i.test(lastLine)) {
				return {
					status: 'err',
					text: 'در خط آخر نباید http:// یا https:// وجود داشته باشد؛ فقط نام دامنه پس از @ بنویسید (مثال: @' + expectedHost + ').'
				};
			}
			if (/^@[a-z0-9.-]+(?::\d{1,5})?\s+#\s+\S+/i.test(lastLine)) {
				return {
					status: 'err',
					text: 'بعد از علامت # نباید فاصله وجود داشته باشد؛ متغیر کد را بدون فاصله به # بچسبانید (مثال: @' + expectedHost + ' #%token).'
				};
			}
			var match = lastLine.match(/^@([a-z0-9.-]+(?::\d{1,5})?)\s+#([^\s]+)$/i);
			if (!match) {
				return {
					status: 'err',
					text: 'آخرین خط پیامک با استاندارد WebOTP منطبق نیست. باید دقیقاً به شکل @' + expectedHost + ' #کد_یا_متغیر نوشته شود.'
				};
			}
			var parsedHost = cleanWebOtpHost(match[1]);
			if (expectedHost && parsedHost !== expectedHost) {
				var noWwwParsed = parsedHost.replace(/^www\./, '');
				var noWwwExp = expectedHost.replace(/^www\./, '');
				if (noWwwParsed === noWwwExp) {
					return {
						status: 'err',
						text: 'مغایرت www: در پیامک «' + parsedHost + '» نوشته شده اما دامنه مبدأ «' + expectedHost + '» است. باید دقیقاً یکسان باشند.'
					};
				}
				return {
					status: 'err',
					text: 'دامنه پیامک (' + parsedHost + ') با دامنه مبدأ سایت (' + expectedHost + ') برابر نیست؛ مرورگر کد را نمی‌خواند.'
				};
			}
			return {
				status: 'ok',
				text: '✓ ساختار پیامک ۱۰۰٪ استاندارد و آماده خواندن خودکار روی موبایل برای دامنه ' + parsedHost + ' است.'
			};
		}

		function validateWebOtpPatternInput() {
			var $res = $('#ashna-webotp-validator-result');
			if (!$res.length) {
				return;
			}
			var out = validateWebOtpTemplateText($('#ashna-webotp-validator-input').val(), resolveWebOtpHost());
			$res.removeClass('is-muted is-ok is-err').addClass('is-' + out.status);
			if (out.html) {
				$res.html(out.html);
			} else {
				$res.text(out.text || '');
			}
		}

		function syncWebOtpSnippets() {
			var host = resolveWebOtpHost();
			var map = buildWebOtpGatewayMap(host);
			var activeGw = $gwHiddenInput.val() || 'sandbox';
			var spec = map[activeGw] || map.sandbox;
			var lastLine = '@' + host + ' #' + spec.token;
			var sample = webOtpSampleHeading + '\n' + spec.token + '\n\n' + lastLine;

			$('#ashna-webotp-gw-pill').text('درگاه فعال: ' + spec.label);
			$('#ashna-webotp-sample-text').val(sample);
			$('#ashna-webotp-lastline-code').text(lastLine);
			$('#ashna-webotp-copy-lastline').attr('data-copy', lastLine);

			$('.ashna-webotp-gw-tip[data-webotp-gw]').each(function () {
				var $tip = $(this);
				var gwKey = $tip.attr('data-webotp-gw');
				if (!map[gwKey]) {
					return;
				}
				var gwLastLine = '@' + host + ' #' + map[gwKey].token;
				$tip.find('.ashna-webotp-gw-code').text(gwLastLine);
				$tip.find('.ashna-copy-btn').attr('data-copy', gwLastLine);
			});

			validateWebOtpPatternInput();
		}

		$('#enable_webotp').on('change', function () {
			var easeName = $.easing && $.easing.ashna8080 ? 'ashna8080' : 'swing';
			if ($(this).is(':checked')) {
				$('#ashna-webotp-config-panel').stop(true, true).slideDown(240, easeName);
			} else {
				$('#ashna-webotp-config-panel').stop(true, true).slideUp(240, easeName);
			}
		});

		$('#webotp_origin_host, #smsir_param_name, #farazsms_param_name, #ippanel_param_name').on('input change', syncWebOtpSnippets);
		$('#ashna-webotp-validator-input').on('input change', validateWebOtpPatternInput);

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
			syncBaleEmailHeaderPills();
		});

		$(
			'#bale_api_key, #bale_bot_id, #bale_bot_token, ' +
			'#msgway_api_key, #msgway_messenger_template_id, ' +
			'#telegram_gateway_token, #telegram_bot_token, ' +
			'#whatsapp_access_token, #whatsapp_phone_number_id, #whatsapp_template_name, ' +
			'#eitaa_msgway_provider, #eitaa_bot_token, #rubika_msgway_provider, #rubika_bot_token, ' +
			'#email_from_address, #email_from_name'
		).on('input change', syncBaleEmailHeaderPills);

		[
			{ check: '#telegram_enabled', card: '#ashna-telegram-card', body: '#ashna-telegram-config-body' },
			{ check: '#whatsapp_enabled', card: '#ashna-whatsapp-card', body: '#ashna-whatsapp-config-body' },
			{ check: '#eitaa_enabled', card: '#ashna-eitaa-card', body: '#ashna-eitaa-config-body' },
			{ check: '#rubika_enabled', card: '#ashna-rubika-card', body: '#ashna-rubika-config-body' }
		].forEach(function (cfg) {
			$(cfg.check).on('change', function () {
				var on = $(this).is(':checked');
				var easeName = $.easing && $.easing.ashna8080 ? 'ashna8080' : 'swing';
				$(cfg.card).toggleClass('is-enabled', on).toggleClass('is-collapsed', !on);
				if (on) {
					$(cfg.body).stop(true, true).slideDown(220, easeName);
				} else {
					$(cfg.body).stop(true, true).slideUp(200, easeName);
				}
				syncBaleEmailHeaderPills();
			});
		});

		$('input[name="ashna[telegram_mode]"]').on('change', function () {
			var mode = $(this).val();
			$('#ashna-telegram-gateway-box').toggle(mode !== 'bot');
			$('#ashna-telegram-bot-box').toggle(mode === 'bot');
			syncBaleEmailHeaderPills();
		});

		['eitaa', 'rubika'].forEach(function (mId) {
			$('input[name="ashna[' + mId + '_mode]"]').on('change', function () {
				var mode = $(this).val();
				$('#ashna-' + mId + '-msgway-box').toggle(mode !== 'bot');
				$('#ashna-' + mId + '-bot-box').toggle(mode === 'bot');
				syncBaleEmailHeaderPills();
			});
		});

		function syncSecurityHeaderPills() {
			var $secTab = $('#ashna-tab-security_firewall');
			if (!$secTab.length) {
				return;
			}
			var attackOn = $secTab.attr('data-attack-active') === '1';
			var $modePill = $('#ashna-sec-pill-mode');
			if ($modePill.length) {
				$modePill
					.removeClass('is-green is-red is-amber is-blue is-purple is-muted')
					.addClass(attackOn ? 'is-red' : 'is-green')
					.text(attackOn ? 'حالت حمله فعال' : 'محافظت خودکار فعال');
			}

			var ctype = $('#captcha_type').val() || 'none';
			var siteKey = $.trim(String($('#captcha_site_key').val() || ''));
			var secretKey = $.trim(String($('#captcha_secret_key').val() || ''));
			var needsKey = ctype === 'arcaptcha' || ctype === 'recaptcha_v3' || ctype === 'turnstile';
			var keysReady = !needsKey || (siteKey !== '' && secretKey !== '');
			var capLabels = {
				none: 'کپچا: غیرفعال',
				math: 'کپچا: ریاضی فعال',
				text: 'کپچا: حروفی و عددی',
				arcaptcha: 'کپچا: آرکپچا',
				recaptcha_v3: 'کپچا: reCAPTCHA v3',
				turnstile: 'کپچا: کلودفلر'
			};
			var $capPill = $('#ashna-sec-pill-captcha');
			if ($capPill.length) {
				$capPill.removeClass('is-green is-red is-amber is-blue is-purple is-muted');
				if (ctype === 'none') {
					$capPill.addClass(attackOn ? 'is-amber' : 'is-muted').text(attackOn ? 'کپچای اضطراری ریاضی' : capLabels.none);
				} else if (!keysReady) {
					$capPill.addClass('is-amber').text('کپچا: نیاز به تکمیل کلید');
				} else {
					$capPill.addClass('is-green').text(capLabels[ctype] || 'کپچا فعال');
				}
			}
			$('#ashna-captcha-missing-key-note').toggle(needsKey && !keysReady);

			var trustHeaders = $secTab.find('input[name="ashna[trust_proxy_headers]"]').is(':checked');
			var proxyTrusted = $secTab.attr('data-proxy-trusted') === '1';
			var proxyUntrusted = $secTab.attr('data-proxy-untrusted') === '1';
			var $proxyPill = $('#ashna-sec-pill-proxy');
			if ($proxyPill.length) {
				$proxyPill.removeClass('is-green is-red is-amber is-blue is-purple is-muted');
				if (!trustHeaders) {
					$proxyPill.addClass('is-muted').text('هدر پراکسی: خاموش');
				} else if (proxyUntrusted) {
					$proxyPill.addClass('is-amber').text('CDN نیازمند اعتماد');
				} else if (proxyTrusted) {
					$proxyPill.addClass('is-green').text('پراکسی مورد اعتماد');
				} else {
					$proxyPill.addClass('is-blue').text('اتصال مستقیم');
				}
			}

			var lockCount = parseInt($secTab.attr('data-lockouts-count'), 10) || 0;
			var blockCount = parseInt($secTab.attr('data-blocked-count'), 10) || 0;
			var $livePill = $('#ashna-sec-pill-live');
			if ($livePill.length) {
				$livePill
					.removeClass('is-green is-red is-amber is-blue is-purple is-muted')
					.addClass(lockCount > 0 ? 'is-red' : (blockCount > 0 ? 'is-amber' : 'is-green'))
					.text(lockCount + ' قفل • ' + blockCount + ' مسدودی امروز');
			}

			var geoMode = $secTab.find('input[name="ashna[geo_protection_mode]"]:checked').val() || 'off';
			var geoScope = $secTab.find('input[name="ashna[geo_block_scope]"]:checked').val() || 'otp_only';
			var geoForeign = $secTab.attr('data-geo-admin-foreign') === '1';
			var geoWhitelisted = $secTab.attr('data-geo-admin-whitelisted') === '1';

			$secTab.find('input[name="ashna[geo_protection_mode]"], input[name="ashna[geo_block_scope]"]').each(function () {
				$(this).closest('.ashna-choice-card').toggleClass('selected', $(this).is(':checked'));
			});
			$('#ashna-geo-block-options').toggle(geoMode === 'block');
			$('#ashna-geo-email-wrap').toggle(geoMode === 'block' && geoScope === 'otp_only');

			var $geoPill = $('#ashna-sec-pill-geo');
			var $geoCardPill = $('#ashna-sec-geo-card-pill');
			var geoHeaderCls = 'is-muted';
			var geoHeaderTxt = 'جغرافیا: غیرفعال';
			var geoCardCls = 'is-muted';
			var geoCardTxt = 'غیرفعال';
			if (geoMode === 'captcha') {
				geoHeaderCls = 'is-blue';
				geoHeaderTxt = 'جغرافیا: اجبار کپچا';
				geoCardCls = 'is-ok';
				geoCardTxt = 'اجبار کپچا فعال';
			} else if (geoMode === 'block') {
				if (geoScope === 'all_auth') {
					geoHeaderCls = 'is-red';
					geoHeaderTxt = 'جغرافیا: مسدودی کامل';
					geoCardTxt = 'مسدودی کامل ورود';
				} else {
					geoHeaderCls = 'is-amber';
					geoHeaderTxt = 'جغرافیا: مسدودی پیامک';
					geoCardTxt = 'مسدودی OTP خارجی';
				}
				geoCardCls = 'is-err';
			}
			if ($geoPill.length) {
				$geoPill
					.removeClass('is-green is-red is-amber is-blue is-purple is-muted')
					.addClass(geoHeaderCls)
					.text(geoHeaderTxt);
			}
			if ($geoCardPill.length) {
				$geoCardPill
					.removeClass('is-ok is-err is-muted')
					.addClass(geoCardCls)
					.text(geoCardTxt);
			}
			var $geoSelfWarn = $('#ashna-geo-self-lockout-warn');
			if ($geoSelfWarn.length) {
				var showWarn = geoForeign && !geoWhitelisted && geoMode !== 'off';
				$geoSelfWarn
					.removeClass('is-danger is-warning')
					.addClass(geoMode === 'block' && geoScope === 'all_auth' ? 'is-danger' : 'is-warning')
					.toggle(showWarn);
			}
			$('#ashna-geo-admin-wl-badge').toggle(geoWhitelisted);
			$('#ashna-backoff-opts').toggle($secTab.find('input[name="ashna[exponential_backoff_enabled]"]').is(':checked'));
			$('#ashna-autoban-opts').toggle($secTab.find('input[name="ashna[auto_blacklist_enabled]"]').is(':checked'));
		}

		$('#captcha_type').on('change', function () {
			var ctype = $(this).val();
			var needsKey = ctype === 'arcaptcha' || ctype === 'recaptcha_v3' || ctype === 'turnstile';
			$('#ashna-captcha-keys-wrap').toggle(needsKey);
			$('#ashna-captcha-math-note').toggle(ctype === 'math');
			$('#ashna-captcha-text-note').toggle(ctype === 'text');
			$('#ashna-captcha-none-note').toggle(ctype === 'none');
			syncSecurityHeaderPills();
		});
		$('#captcha_site_key, #captcha_secret_key').on('input change', syncSecurityHeaderPills);
		$('#ashna-tab-security_firewall').on('change', 'input[name="ashna[trust_proxy_headers]"], input[name="ashna[geo_protection_mode]"], input[name="ashna[geo_block_scope]"], input[name="ashna[exponential_backoff_enabled]"], input[name="ashna[auto_blacklist_enabled]"]', syncSecurityHeaderPills);

		// One-click security presets: fill fields across Security tab and merge common spam lists;
		// saved with the main Save button.
		var $presetBtns = $('.ashna-sec-preset');
		function presetField(key) {
			return $('#ashna-tab-security_firewall [name="ashna[' + key + ']"]').not('[type="hidden"]');
		}
		function toLatinDigits(v) {
			return String(v)
				.replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); })
				.replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); });
		}
		function presetNum(v) {
			return parseInt(toLatinDigits(v), 10);
		}
		function parseSecList(raw) {
			return String(raw || '').split(/[\r\n,]+/).map(function (item) {
				return $.trim(toLatinDigits(item));
			}).filter(Boolean);
		}
		function normalizePhoneRule(s) {
			var low = String(s || '').toLowerCase();
			if (low.indexOf('@') === -1) {
				low = low.replace(/^(?:\+|00)98(?=9)/, '0').replace(/^98(?=9\d{9}$)/, '0');
			}
			return low;
		}
		function ipv4ToInt(ip) {
			var parts = String(ip || '').split('.');
			if (parts.length !== 4) { return null; }
			var num = 0;
			for (var i = 0; i < 4; i++) {
				if (!/^\d{1,3}$/.test(parts[i])) { return null; }
				var o = parseInt(parts[i], 10);
				if (o < 0 || o > 255) { return null; }
				num = ((num << 8) | o) >>> 0;
			}
			return num;
		}
		function isMonitorTargetBanned(type, value, rules) {
			var v = $.trim(String(value || ''));
			if (!v || !rules.length) { return false; }
			var normV = type === 'ip' ? v.toLowerCase() : normalizePhoneRule(v);
			return rules.some(function (rule) {
				var r = $.trim(String(rule || ''));
				if (!r) { return false; }
				if (type === 'ip') {
					var rLow = r.toLowerCase();
					if (normV === rLow) { return true; }
					if (rLow.indexOf('/') !== -1) {
						var seg = rLow.split('/');
						var net = ipv4ToInt(seg[0]);
						var ipInt = ipv4ToInt(normV);
						var prefix = parseInt(seg[1], 10);
						if (net !== null && ipInt !== null && prefix >= 0 && prefix <= 32) {
							var mask = prefix === 0 ? 0 : ((0xFFFFFFFF << (32 - prefix)) >>> 0);
							return (net & mask) === (ipInt & mask);
						}
					}
					if (rLow.indexOf('*') !== -1) {
						var ipRe = new RegExp('^' + rLow.replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '.*') + '$');
						return ipRe.test(normV);
					}
					return false;
				}
				var rNorm = normalizePhoneRule(r);
				if (normV === rNorm) { return true; }
				if (rNorm.indexOf('*') !== -1) {
					var idRe = new RegExp('^' + rNorm.replace(/[.+?^${}()|[\]\\]/g, '\\$&').replace(/\*/g, '.*') + '$');
					return idRe.test(normV);
				}
				return false;
			});
		}
		function syncMonitorBanStates() {
			var ipRules = parseSecList($('#blocked_ips').val());
			var phoneRules = parseSecList($('#blocked_phones').val());
			$('.ashna-ban-target-btn').each(function () {
				var $b = $(this);
				var bType = $b.attr('data-ban-type') || '';
				var bVal = $b.attr('data-ban-value') || '';
				if (!bType || !bVal) { return; }
				var banned = isMonitorTargetBanned(bType, bVal, bType === 'ip' ? ipRules : phoneRules);
				var labelTitle = banned ? 'در لیست سیاه دائمی قرار دارد ✓' : ($b.attr('data-title-ban') || '');
				$b.toggleClass('is-banned', banned)
					.prop('disabled', banned)
					.attr('aria-pressed', banned ? 'true' : 'false')
					.attr('title', labelTitle)
					.attr('aria-label', labelTitle);
			});
		}
		function syncPresetState() {
			var active = null;
			$presetBtns.each(function () {
				var values = $(this).data('preset') || {};
				var append = $(this).data('preset-append') || {};
				var match = Object.keys(values).every(function (key) {
					var $f = presetField(key);
					if (!$f.length) { return true; }
					if ($f.is(':checkbox')) { return $f.prop('checked') === !!values[key]; }
					if ($f.is(':radio')) { return String($f.filter(':checked').val() || '') === String(values[key]); }
					if (typeof values[key] === 'string') { return String($f.val() || '') === values[key]; }
					return presetNum($f.val()) === values[key];
				});
				if (match) {
					match = Object.keys(append).every(function (listKey) {
						var items = append[listKey] || [];
						var $ta = $('#' + listKey);
						if (!$ta.length) { return true; }
						var currentLow = parseSecList($ta.val()).map(function (x) { return x.toLowerCase(); });
						return items.every(function (item) {
							return currentLow.indexOf(String(item).toLowerCase()) !== -1;
						});
					});
				}
				$(this).toggleClass('is-active', match).attr('aria-pressed', match ? 'true' : 'false');
				if (match && !active) { active = $.trim($(this).find('.ashna-sec-preset-title').text()); }
			});
			$('#ashna-sec-preset-state').text(active || 'سفارشی').toggleClass('is-custom', !active);
		}
		if ($presetBtns.length) {
			$presetBtns.on('click', function () {
				var values = $(this).data('preset') || {};
				var append = $(this).data('preset-append') || {};
				Object.keys(values).forEach(function (key) {
					var $f = presetField(key);
					if (!$f.length) { return; }
					if ($f.is(':checkbox')) {
						$f.prop('checked', !!values[key]).trigger('change');
					} else if ($f.is(':radio')) {
						$f.filter('[value="' + values[key] + '"]').prop('checked', true).trigger('change');
					} else {
						$f.val(String(values[key])).trigger('change');
					}
				});
				Object.keys(append).forEach(function (listKey) {
					var items = append[listKey] || [];
					var $ta = $('#' + listKey);
					if (!$ta.length || !items.length) { return; }
					var existing = parseSecList($ta.val());
					var existingLow = existing.map(function (x) { return x.toLowerCase(); });
					items.forEach(function (item) {
						if (existingLow.indexOf(String(item).toLowerCase()) === -1) {
							existing.push(item);
							existingLow.push(String(item).toLowerCase());
						}
					});
					$ta.val(existing.join('\n')).trigger('change');
				});
				$('#ashna-sec-preset-note').prop('hidden', false);
				syncSecurityHeaderPills();
				syncMonitorBanStates();
				syncPresetState();
			});
			$('#ashna-tab-security_firewall').on('input change', 'input, select, textarea', syncPresetState);
			syncPresetState();
		}
		$('#blocked_ips, #blocked_phones').on('input change', syncMonitorBanStates);
		syncMonitorBanStates();
		$(document).on('click', '.ashna-sec-eye-btn', function () {
			var $btn = $(this);
			var $input = $btn.closest('.ashna-sec-secret-wrap').find('input');
			if (!$input.length) {
				return;
			}
			var nextShow = $input.attr('type') === 'password';
			$input.attr('type', nextShow ? 'text' : 'password');
			$btn.attr('aria-pressed', nextShow ? 'true' : 'false');
		});
		syncSecurityHeaderPills();

		// Inline Quick SMS Test inside Tab 3 (Saves settings first, then dispatches test SMS)
		$('#ashna_quick_sms_test_btn').on('click', function () {
			var phone = ($('#ashna_quick_sms_test_phone').val() || '').trim();
			var digitsOnly = phone.replace(/\D+/g, '');
			if (!phone || phone.indexOf('@') !== -1 || digitsOnly.length < 7) {
				showToast('لطفاً یک شماره موبایل معتبر برای تست پیامک وارد کنید (نه ایمیل).', true);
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

			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'text',
				data: $.param(formData)
			})
				.done(function (rawSaveRes) {
					var saveRes = parseJsonResilient(rawSaveRes);
					if (!(saveRes && saveRes.success)) {
						showToast('❌ ' + ((saveRes && saveRes.data && saveRes.data.message) || 'ذخیره تنظیمات پیش از تست با خطا مواجه شد.'), true);
						$btn.prop('disabled', false).html(origHtml);
						return;
					}

					syncAfterSettingsSave(saveRes.data || {});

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
				})
				.fail(function () {
					showToast('❌ خطا در ارتباط با سرور هنگام ذخیره تنظیمات.', true);
					$btn.prop('disabled', false).html(origHtml);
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

		// 5. Interactive Appearance Studio & Live Preview (delegated to tab-appearance.php)
		function refreshLivePreview(e) {
			if (typeof window.ashnaSyncLivePreview === 'function') {
				window.ashnaSyncLivePreview(e);
			}
		}

		$('.ashna-preset-btn').on('click', function () {
			var $btn = $(this);
			$('#primary_color').val($btn.attr('data-primary'));
			$('#card_bg_color').val($btn.attr('data-bg'));
			$('#text_color').val($btn.attr('data-text'));
			$('#border_radius').val($btn.attr('data-radius'));
			refreshLivePreview();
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
			var id = $(this).attr('id') || '';
			if (
				id === 'ashna_test_recipient' ||
				id === 'ashna_quick_sms_test_phone' ||
				id === 'ashna_test_channel' ||
				id === 'ashna_test_gateway_id' ||
				id === 'ashna_export_include_secrets' ||
				id === 'ashna_import_json_box' ||
				id === 'ashna_import_file_input' ||
				id === 'ashna-webotp-validator-input' ||
				$(this).closest('#ashna-tools-migration-card').length > 0
			) {
				return;
			}
			markFormDirty();
		});

		$('.ashna-preset-btn').on('click', function () {
			markFormDirty();
		});

		function parseJsonResilient(rawRes) {
			if (rawRes && typeof rawRes === 'object') {
				return rawRes;
			}
			if (typeof rawRes !== 'string') {
				return null;
			}
			try {
				return JSON.parse(rawRes.trim());
			} catch (e) {
				var idx = rawRes.indexOf('{"success":');
				if (idx !== -1) {
					try {
						return JSON.parse(rawRes.substring(idx, rawRes.lastIndexOf('}') + 1));
					} catch (e2) {}
				}
			}
			return null;
		}

		function syncAfterSettingsSave(data) {
			clearFormDirty();
			$('#ashna-tab-sms_gateways').attr('data-sidelined-gw', '');
			$('#ashna-sec-preset-note').prop('hidden', true);
			syncSmsGatewayHeaderPills();
			syncMonitorBanStates();
			syncPresetState();
			if (data && data.settings) {
				$('#ashna_export_json_box').val(JSON.stringify(data.settings));
				$('#ashna_export_include_secrets').prop('checked', false);
				$('#ashna-tools-export-pill').removeClass('is-warn').addClass('is-info').text('حالت امن (بدون کلیدها)');
			}
		}
		window.ashnaOnSettingsSaved = syncAfterSettingsSave;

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
					var res = parseJsonResilient(rawRes);
					if (res && res.success) {
						$('#ashna-sec-preset-note').prop('hidden', true);
						syncAfterSettingsSave(res.data || {});
						showToast((res.data && res.data.message) || 'تنظیمات با موفقیت ذخیره شد!', false);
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

		// 7. Copy to Clipboard Buttons (modern Clipboard API + HTTP fallback)
		$(document).on('click', '.ashna-copy-btn', function () {
			var $btn = $(this);
			var targetSel = $btn.attr('data-copy-target');
			var text = targetSel ? $(targetSel).val() : $btn.attr('data-copy');
			if (!text) {
				return;
			}
			var markCopied = function () {
				showToast('📋 در کلیپ‌بورد کپی شد!');
				$btn.addClass('is-copied');
				var hasSvgOnly = $btn.find('svg').length > 0 && $.trim($btn.text()) === '';
				if (!hasSvgOnly && $btn.find('code').length === 0) {
					if (!$btn.data('ashna-orig-text')) {
						$btn.data('ashna-orig-text', $btn.text());
					}
					$btn.text('کپی شد ✓');
					window.clearTimeout($btn.data('ashna-copy-timer'));
					$btn.data('ashna-copy-timer', window.setTimeout(function () {
						$btn.removeClass('is-copied').text($btn.data('ashna-orig-text'));
					}, 1600));
				} else {
					window.clearTimeout($btn.data('ashna-copy-timer'));
					$btn.data('ashna-copy-timer', window.setTimeout(function () {
						$btn.removeClass('is-copied');
					}, 1600));
				}
			};
			var fallbackCopy = function () {
				var ta = document.createElement('textarea');
				ta.value = text;
				ta.setAttribute('readonly', '');
				ta.style.position = 'fixed';
				ta.style.opacity = '0';
				ta.style.pointerEvents = 'none';
				document.body.appendChild(ta);
				ta.select();
				try {
					if (document.execCommand('copy')) {
						markCopied();
					}
				} catch (err) {}
				document.body.removeChild(ta);
			};

			if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
				navigator.clipboard.writeText(text).then(markCopied).catch(fallbackCopy);
			} else {
				fallbackCopy();
			}
		});

		// 8. Live Gateway Tester (XSS-safe structured rendering + channel/recipient validation)
		var $testBtn = $('#ashna_run_test_btn');
		var $testResult = $('#ashna_test_result');
		var $testChannel = $('#ashna_test_channel');
		var $testGatewaySelect = $('#ashna_test_gateway_id');
		var $testGatewayField = $('#ashna_test_gateway_field');
		var $testGatewayHelp = $('#ashna_test_gateway_help');
		var $testRecipient = $('#ashna_test_recipient');
		var $testRecipientHelp = $('#ashna_test_recipient_help');

		function syncTestChannelUi() {
			if (!$testChannel.length) {
				return;
			}
			var ch = $testChannel.val() || 'sms';
			var isSms = ch === 'sms';
			var isEmail = ch === 'email';
			var isSmart = ch === 'smart';
			$testGatewaySelect.prop('disabled', !isSms);
			$testGatewayField.toggleClass('is-disabled', !isSms);
			if ($testGatewayHelp.length) {
				$testGatewayHelp.text(
					isSms
						? 'در حالت عادی از درگاه اصلی و پشتیبان‌ها استفاده می‌شود.'
						: 'این گزینه فقط برای کانال پیامک فعال است.'
				);
			}
			if ($testRecipient.length) {
				$testRecipient.attr('placeholder', isEmail ? 'email@example.com' : (isSmart ? '09123456789 یا +447911123456' : '09123456789'));
			}
			if ($testRecipientHelp.length) {
				$testRecipientHelp.text(
					isEmail
						? 'برای تست ایمیل، یک آدرس ایمیل معتبر وارد کنید.'
						: (isSmart
							? 'شماره ایرانی، شماره غیرایرانی (+44...) یا ایمیل وارد کنید تا تصمیم روتر هوشمند را ببینید.'
							: 'برای پیامک، بله و پیام‌رسان ایرانی شمارهٔ موبایل معتبر وارد کنید.')
				);
			}
		}
		syncTestChannelUi();
		$testChannel.on('change', syncTestChannelUi);

		function renderTestResult(isSuccess, title, details) {
			if (!$testResult.length) {
				return;
			}
			$testResult.empty().removeAttr('hidden').removeClass('is-success is-error').addClass(isSuccess ? 'is-success' : 'is-error');
			$('<div class="ashna-tools-result-head"></div>').text((isSuccess ? '✅ ' : '❌ ') + title).appendTo($testResult);

			if (details) {
				var items = [];
				if (details.code) {
					items.push('کد تولیدشده: ' + details.code);
				}
				if (details.gateway) {
					items.push('درگاه: ' + details.gateway);
				}
				if (typeof details.elapsed_ms === 'number') {
					items.push('زمان: ' + (details.elapsed_ms / 1000).toFixed(1) + ' ثانیه');
				}
				if (details.trace) {
					items.push('مسیر: ' + details.trace);
				}
				if (items.length) {
					var $meta = $('<div class="ashna-tools-result-meta"></div>');
					items.forEach(function (txt) {
						$('<span></span>').text(txt).appendTo($meta);
					});
					$meta.appendTo($testResult);
				}
				if (details.response) {
					$('<div class="ashna-tools-result-response"></div>').text('پاسخ سرور: ' + details.response).appendTo($testResult);
				}
			}
		}

		$testBtn.on('click', function () {
			var recipient = ($testRecipient.val() || '').trim();
			var channel = $testChannel.val() || 'sms';
			var gatewayId = channel === 'sms' ? ($testGatewaySelect.val() || '') : '';

			if (!recipient) {
				showToast('لطفاً شماره موبایل یا ایمیل گیرنده تست را وارد کنید.', true);
				$testRecipient.trigger('focus');
				return;
			}

			var looksLikeEmail = recipient.indexOf('@') !== -1;
			if (channel === 'email' && !looksLikeEmail) {
				showToast('برای کانال ایمیل، لطفاً یک آدرس ایمیل معتبر وارد کنید.', true);
				$testRecipient.trigger('focus');
				return;
			}
			if (channel !== 'email' && channel !== 'smart' && looksLikeEmail) {
				showToast('برای تست پیامک، بله یا پیام‌رسان ایرانی شمارهٔ موبایل معتبر وارد کنید.', true);
				$testRecipient.trigger('focus');
				return;
			}

			var origHtml = $testBtn.html();
			$testBtn.prop('disabled', true).text('در حال ارسال کد آزمایشی...');
			$testResult.attr('hidden', 'hidden').empty();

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
					if (res && res.success && res.data) {
						renderTestResult(true, 'ارسال تست با موفقیت انجام شد.', res.data);
					} else {
						var err = res && res.data && res.data.message ? res.data.message : 'خطای نامشخص در ارسال تست';
						renderTestResult(false, err, null);
					}
				})
				.fail(function () {
					renderTestResult(false, 'خطا در برقراری ارتباط با سرور', null);
					showToast('خطا در برقراری ارتباط با سرور', true);
				})
				.always(function () {
					$testBtn.prop('disabled', false).html(origHtml);
				});
		});

		// 9. Unlock Active Lockout Button
		// QC 2: end attack mode / trust a CDN / load ArvanCloud ranges (no page reload).
		$(document).on('click', '.ashna-end-attack-btn', function () {
			var $btn = $(this);
			$btn.prop('disabled', true);
			$.post(ashnaAdminParams.ajaxUrl, { action: 'ashna_admin_end_attack_mode', nonce: ashnaAdminParams.nonce })
				.done(function (res) {
					if (res && res.success) {
						$('#ashna-tab-security_firewall').attr('data-attack-active', '0');
						$('#ashna-rate-limit-card').removeClass('is-attack-active');
						$('#ashna-sec-rate-pill').removeClass('is-err').addClass('is-ok').text('محافظت خودکار');
						$('#ashna-attack-mode-note').slideUp(180);
						syncSecurityHeaderPills();
						showToast('✅ ' + res.data.message);
					} else {
						$btn.prop('disabled', false);
						showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا در پایان حالت حمله'));
					}
				})
				.fail(function () {
					$btn.prop('disabled', false);
					showToast('❌ خطا در ارتباط با سرور');
				});
		});

		$(document).on('click', '.ashna-trust-proxy-btn', function () {
			var $btn = $(this);
			$btn.prop('disabled', true);
			$.post(ashnaAdminParams.ajaxUrl, { action: 'ashna_admin_trust_proxy', nonce: ashnaAdminParams.nonce, ip: $btn.attr('data-ip') })
				.done(function (res) {
					if (res && res.success) {
						$('#trusted_proxies').val(res.data.list);
						$('#ashna-proxy-hint').slideUp(180);
						$('#ashna-tab-security_firewall')
							.attr('data-proxy-trusted', '1')
							.attr('data-proxy-untrusted', '0');
						$('#ashna-sec-proxy-pill').removeClass('is-muted').addClass('is-ok').text('پراکسی مورد اعتماد');
						if (res.data.diagnostics) {
							if (res.data.diagnostics.remote) {
								$('#ashna-ip-diag-remote').text(res.data.diagnostics.remote);
							}
							if (res.data.diagnostics.resolved) {
								$('#ashna-ip-diag-resolved').text(res.data.diagnostics.resolved);
							}
						}
						syncSecurityHeaderPills();
						showToast('✅ ' + res.data.message);
					} else {
						$btn.prop('disabled', false);
						showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا'));
					}
				})
				.fail(function () {
					$btn.prop('disabled', false);
					showToast('❌ خطا در ارتباط با سرور');
				});
		});

		$(document).on('click', '.ashna-whitelist-ip-btn', function () {
			var $btn = $(this);
			var ip = $btn.attr('data-ip') || '';
			$btn.prop('disabled', true);
			$.post(ashnaAdminParams.ajaxUrl, { action: 'ashna_admin_whitelist_ip', nonce: ashnaAdminParams.nonce, ip: ip })
				.done(function (res) {
					if (res && res.success) {
						if (res.data.list !== undefined) {
							$('#whitelisted_identifiers').val(res.data.list).trigger('change');
						}
						$('#ashna-tab-security_firewall').attr('data-geo-admin-whitelisted', '1');
						$('#ashna-geo-lockout-note, #ashna-geo-self-lockout-warn').slideUp(180);
						syncSecurityHeaderPills();
						showToast('✅ ' + res.data.message);
					} else {
						$btn.prop('disabled', false);
						showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا در افزودن IP به لیست سفید'));
					}
				})
				.fail(function () {
					$btn.prop('disabled', false);
					showToast('❌ خطا در ارتباط با سرور');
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

		function removeMonitorLockoutRow($row) {
			var $table = $row.closest('table');
			var $scrollWrap = $table.closest('.ashna-table-scroll');
			$row.fadeOut(200, function () {
				$row.remove();
				var remaining = $table.find('tbody tr').length;
				$('#ashna-tab-security_firewall').attr('data-lockouts-count', String(remaining));
				var $pill = $('#ashna-sec-lockouts-pill');
				if (remaining === 0) {
					($scrollWrap.length ? $scrollWrap : $table).remove();
					$('#ashna-lockouts-empty').removeAttr('hidden');
					$('#ashna-lockouts-card .ashna-card-icon').removeClass('is-red').addClass('is-green');
					$pill.removeClass('is-err').addClass('is-ok').text('وضعیت امن');
				} else {
					$pill.text(remaining + ' مورد فعال');
				}
				syncSecurityHeaderPills();
			});
		}

		function handleMonitorRowUnblock($btn, payload, successToast) {
			var origText = $.trim($btn.text()) || 'رفع مسدودی';
			$btn.prop('disabled', true).text('در حال بازگشایی...');

			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: $.extend({ nonce: ashnaAdminParams.nonce }, payload)
			})
				.done(function (res) {
					if (res && res.success) {
						removeMonitorLockoutRow($btn.closest('tr'));
						showToast('✅ ' + ((res.data && res.data.message) || successToast));
					} else {
						$btn.prop('disabled', false).text(origText);
						showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا در رفع مسدودی'));
					}
				})
				.fail(function () {
					$btn.prop('disabled', false).text(origText);
					showToast('❌ خطا در ارتباط با سرور');
				});
		}

		$(document).on('click', '.ashna-ban-target-btn', function () {
			var $btn = $(this);
			if ($btn.prop('disabled') || $btn.hasClass('is-banned')) {
				return;
			}
			var targetType = $btn.attr('data-ban-type') || '';
			var targetVal = $btn.attr('data-ban-value') || '';
			var lockKey = $btn.attr('data-lock-key') || '';
			if (!targetType || !targetVal) {
				return;
			}
			var $row = $btn.closest('tr');
			var inLockoutsCard = $btn.closest('#ashna-lockouts-card').length > 0;
			$btn.prop('disabled', true).addClass('is-loading');

			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ashna_admin_ban_target',
					nonce: ashnaAdminParams.nonce,
					target_type: targetType,
					target: targetVal,
					lock_key: lockKey
				}
			})
				.done(function (res) {
					$btn.removeClass('is-loading');
					if (res && res.success) {
						var data = res.data || {};
						if (data.list !== undefined) {
							var $ta = $((data.option_key === 'blocked_phones' || targetType === 'recipient') ? '#blocked_phones' : '#blocked_ips');
							$ta.val(data.list).trigger('change');
						}
						syncMonitorBanStates();
						if (data.lock_cleared && inLockoutsCard && $row.length && $.contains(document, $row[0])) {
							removeMonitorLockoutRow($row);
						}
						showToast('✅ ' + (data.message || 'هدف به لیست سیاه دائمی اضافه شد.'));
					} else {
						$btn.prop('disabled', false);
						showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا در مسدودسازی دائمی'));
					}
				})
				.fail(function () {
					$btn.removeClass('is-loading').prop('disabled', false);
					showToast('❌ خطا در ارتباط با سرور');
				});
		});

		$(document).on('click', '.ashna-unlock-btn', function () {
			var $btn = $(this);
			handleMonitorRowUnblock(
				$btn,
				{ action: 'ashna_admin_unlock_target', target: $btn.attr('data-target') },
				'مسدودی شماره/IP برطرف شد.'
			);
		});

		$(document).on('click', '.ashna-unblock-temp-btn', function () {
			var $btn = $(this);
			handleMonitorRowUnblock(
				$btn,
				{ action: 'ashna_admin_unblock_temp', key: $btn.attr('data-key') },
				'جریمه موقت برطرف شد.'
			);
		});

		$(document).on('click', '.ashna-clear-block-stats-btn', function () {
			var $btn = $(this);
			$btn.prop('disabled', true);
			$.post(ashnaAdminParams.ajaxUrl, { action: 'ashna_admin_clear_block_stats', nonce: ashnaAdminParams.nonce })
				.done(function (res) {
					if (res && res.success) {
						$('#ashna-tab-security_firewall').attr('data-blocked-count', '0');
						$('#ashna-sec-blocked-pill').removeClass('is-warn').addClass('is-ok').text('۰ مورد');
						$('#ashna-blocked-card .ashna-card-icon').removeClass('is-amber').addClass('is-green');
						$('#ashna-blocked-card .ashna-sec-reason-chips, #ashna-blocked-card .ashna-table-scroll, #ashna-blocked-card .ashna-modern-table').remove();
						$('#ashna-blocked-empty').removeAttr('hidden');
						$btn.remove();
						syncSecurityHeaderPills();
						showToast('✅ ' + res.data.message);
					} else {
						$btn.prop('disabled', false);
						showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا در پاک‌سازی آمار'));
					}
				})
				.fail(function () {
					$btn.prop('disabled', false);
					showToast('❌ خطا در ارتباط با سرور');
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
								var clampedSlot = Math.max(2, Math.min(15, parseFloat($('#gateway_timeout').val()) || 5));
								$row.find('.ashna-gw-health-slot').text(clampedSlot.toFixed(1) + ' ثانیه');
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

		// 10. Export, Download, Import JSON, Purge Logs & Reset Settings
		$('#ashna_export_include_secrets').on('change', function () {
			var $toggle = $(this);
			var $wrap = $('#ashna_export_json_wrap');
			var includeSecrets = $toggle.is(':checked') ? '1' : '0';
			var startedAt = Date.now();
			$toggle.prop('disabled', true);
			$wrap.addClass('is-loading').attr('aria-busy', 'true');

			var finishLoading = function (callback) {
				var elapsed = Date.now() - startedAt;
				var delay = Math.max(0, 260 - elapsed);
				window.setTimeout(function () {
					if (typeof callback === 'function') {
						callback();
					}
					$wrap.removeClass('is-loading').removeAttr('aria-busy');
					$toggle.prop('disabled', false);
				}, delay);
			};

			$.post(ashnaAdminParams.ajaxUrl, {
				action: 'ashna_admin_export_settings',
				nonce: ashnaAdminParams.nonce,
				include_secrets: includeSecrets
			})
				.done(function (res) {
					finishLoading(function () {
						if (res && res.success && res.data && res.data.settings) {
							$('#ashna_export_json_box').val(JSON.stringify(res.data.settings));
							var full = !!res.data.secrets_included;
							$('#ashna-tools-export-pill')
								.toggleClass('is-warn', full)
								.toggleClass('is-info', !full)
								.text(full ? 'بکاپ کامل (با کلیدها)' : 'حالت امن (بدون کلیدها)');
							showToast(full ? 'خروجی کامل همراه با کلیدهای محرمانه بارگذاری شد.' : 'حالت امن (سانسور کلیدها) فعال شد.');
						} else {
							$toggle.prop('checked', includeSecrets !== '1');
							showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا در دریافت خروجی'), true);
						}
					});
				})
				.fail(function () {
					finishLoading(function () {
						$toggle.prop('checked', includeSecrets !== '1');
						showToast('❌ خطا در برقراری ارتباط با سرور', true);
					});
				});
		});

		$('#ashna_download_json_btn').on('click', function () {
			var raw = ($('#ashna_export_json_box').val() || '').trim();
			if (!raw) {
				showToast('کد JSON برای دانلود خالی است.', true);
				return;
			}
			var pretty = raw;
			try {
				pretty = JSON.stringify(JSON.parse(raw), null, 2);
			} catch (e) {}
			var blob = new Blob([pretty], { type: 'application/json;charset=utf-8' });
			var url = URL.createObjectURL(blob);
			var link = document.createElement('a');
			var today = new Date().toISOString().slice(0, 10);
			link.href = url;
			link.download = 'ashna-otp-settings-' + today + '.json';
			document.body.appendChild(link);
			link.click();
			document.body.removeChild(link);
			window.setTimeout(function () {
				URL.revokeObjectURL(url);
			}, 1000);
			showToast('فایل پشتیبان JSON دانلود شد.');
		});

		function updateImportPreview(rawText) {
			var $preview = $('#ashna_import_preview');
			if (!$preview.length) {
				return;
			}
			var trimmed = (rawText || '').trim();
			if (!trimmed) {
				$preview.attr('hidden', 'hidden').removeClass('is-valid is-invalid').text('');
				return;
			}
			try {
				var parsed = JSON.parse(trimmed);
				if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
					$preview.removeAttr('hidden').removeClass('is-valid').addClass('is-invalid').text('ساختار JSON باید یک آبجکت تنظیمات ({...}) باشد.');
					return;
				}
				var keys = Object.keys(parsed).filter(function (k) {
					return k !== '_ashna_meta';
				});
				if (!keys.length) {
					$preview.removeAttr('hidden').removeClass('is-valid').addClass('is-invalid').text('هیچ کلید تنظیماتی در این JSON یافت نشد.');
					return;
				}
				var meta = parsed._ashna_meta && typeof parsed._ashna_meta === 'object' ? parsed._ashna_meta : null;
				var secretNote = meta && meta.secrets_included === false
					? ' (بکاپ امن: کلیدهای محرمانه فعلی سایت حفظ می‌شوند)'
					: '';
				$preview.removeAttr('hidden').removeClass('is-invalid').addClass('is-valid').text('آماده درون‌ریزی: ' + keys.length + ' کلید تنظیمات' + secretNote);
			} catch (e) {
				$preview.removeAttr('hidden').removeClass('is-valid').addClass('is-invalid').text('فرمت JSON معتبر نیست؛ لطفاً ساختار آکولادها و نقل‌قول‌ها را بررسی کنید.');
			}
		}

		$('#ashna_import_json_box').on('input change', function () {
			updateImportPreview($(this).val());
		});

		$('#ashna_import_file_btn').on('click', function () {
			$('#ashna_import_file_input').trigger('click');
		});

		$('#ashna_import_file_input').on('change', function (e) {
			var file = e.target.files && e.target.files[0];
			if (!file) {
				return;
			}
			var reader = new FileReader();
			reader.onload = function (ev) {
				var content = ev.target && typeof ev.target.result === 'string' ? ev.target.result : '';
				$('#ashna_import_json_box').val(content);
				updateImportPreview(content);
			};
			reader.readAsText(file);
			$(this).val('');
		});

		$('#ashna_import_settings_btn').on('click', function () {
			var $btn = $(this);
			var jsonText = ($('#ashna_import_json_box').val() || '').trim();
			if (!jsonText) {
				showToast('لطفاً ابتدا کد JSON یا فایل تنظیمات را وارد کنید.', true);
				$('#ashna_import_json_box').trigger('focus');
				return;
			}
			var origText = $btn.text();
			$btn.prop('disabled', true).text('در حال درون‌ریزی...');

			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ashna_admin_import_settings',
					nonce: ashnaAdminParams.nonce,
					json_data: jsonText
				}
			})
				.done(function (res) {
					if (res && res.success) {
						clearFormDirty();
						showToast('✅ ' + res.data.message);
						setTimeout(function () {
							window.location.reload();
						}, 900);
					} else {
						$btn.prop('disabled', false).text(origText);
						showToast('❌ ' + (res && res.data && res.data.message ? res.data.message : 'خطا در درون‌ریزی'), true);
					}
				})
				.fail(function () {
					$btn.prop('disabled', false).text(origText);
					showToast('❌ خطا در برقراری ارتباط با سرور', true);
				});
		});

		$('#ashna_purge_logs_btn').on('click', function () {
			var $btn = $(this);
			var origText = $btn.text();
			var days = ($('#log_retention_days').val() || '').trim();
			$btn.prop('disabled', true).text('در حال پاکسازی...');

			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ashna_admin_purge_logs',
					nonce: ashnaAdminParams.nonce,
					days: days
				}
			})
				.done(function (res) {
					if (res && res.success && res.data) {
						if (typeof res.data.total_logs === 'number') {
							$('#ashna-tools-log-count').text(res.data.total_logs.toLocaleString('fa-IR'));
							$('#ashna-tools-pill-logs').text(res.data.total_logs.toLocaleString('fa-IR') + ' لاگ ثبت‌شده');
						}
						if (typeof res.data.expired_logs === 'number') {
							var exp = res.data.expired_logs;
							$('#ashna-tools-expired-note').text(exp > 0 ? exp.toLocaleString('fa-IR') + ' ردیف قدیمی‌تر از بازه نگهداری' : 'ردیف منقضی‌شده‌ای وجود ندارد');
							$('#ashna-tools-db-pill')
								.toggleClass('is-warn', exp > 0)
								.toggleClass('is-ok', exp === 0)
								.text(exp > 0 ? exp.toLocaleString('fa-IR') + ' لاگ منقضی' : 'دیتابیس بهینه');
						}
						if (res.data.next_cleanup) {
							$('#ashna-tools-next-cron').text(res.data.next_cleanup);
							$('#ashna-tools-pill-cron').removeClass('is-amber').addClass('is-green').text('پاکسازی خودکار: فعال');
						}
						showToast('✅ ' + res.data.message);
					} else {
						showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا در پاکسازی لاگ‌ها'), true);
					}
				})
				.fail(function () {
					showToast('❌ خطا در برقراری ارتباط با سرور', true);
				})
				.always(function () {
					$btn.prop('disabled', false).text(origText);
				});
		});

		function executeFactoryReset() {
			var $btn = $('#ashna_reset_defaults_btn');
			var origText = $btn.text();
			$btn.prop('disabled', true).text('در حال بازنشانی...');

			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ashna_admin_reset_settings',
					nonce: ashnaAdminParams.nonce
				}
			})
				.done(function (res) {
					if (res && res.success) {
						clearFormDirty();
						showToast('✅ ' + res.data.message);
						setTimeout(function () {
							window.location.reload();
						}, 800);
					} else {
						$btn.prop('disabled', false).text(origText);
						showToast('❌ ' + ((res && res.data && res.data.message) || 'خطا در بازنشانی تنظیمات'), true);
					}
				})
				.fail(function () {
					$btn.prop('disabled', false).text(origText);
					showToast('❌ خطا در برقراری ارتباط با سرور', true);
				});
		}

		var resetDialog = document.getElementById('ashna-reset-confirm-dialog');
		if (resetDialog) {
			resetDialog.addEventListener('close', function () {
				var choice = resetDialog.returnValue;
				resetDialog.returnValue = '';
				if (choice === 'confirm') {
					executeFactoryReset();
				}
			});
		}

		$('#ashna_reset_defaults_btn').on('click', function () {
			if (resetDialog && typeof resetDialog.showModal === 'function') {
				resetDialog.returnValue = '';
				resetDialog.showModal();
				return;
			}
			if (window.confirm('آیا مطمئن هستید که می‌خواهید تمام تنظیمات را به حالت پیش‌فرض بازنشانی کنید؟')) {
				executeFactoryReset();
			}
		});

		/* --------------------------------------------------------------
		 * Dashboard Migration Callout & One-Click Migration Wizard
		 * -------------------------------------------------------------- */
		$(document).on('click', '#ashna-dash-migration-dismiss', function () {
			var $btn = $(this);
			var $banner = $('#ashna-dash-migration-callout');
			$btn.prop('disabled', true);
			$.ajax({
				url: ashnaAdminParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ashna_admin_dismiss_migration_banner',
					nonce: ashnaAdminParams.nonce
				}
			})
				.done(function (res) {
					if (res && res.success) {
						$banner.slideUp(200, function () {
							$banner.remove();
						});
						showToast('اعلان مهاجرت برای همیشه مخفی شد (ویزارد در تب «تست و پشتیبان‌گیری» در دسترس است).');
					} else {
						$btn.prop('disabled', false);
						showToast('❌ خطا در ذخیره ترجیح شما', true);
					}
				})
				.fail(function () {
					$btn.prop('disabled', false);
					showToast('❌ خطا در برقراری ارتباط با سرور', true);
				});
		});

		var $migCard = $('#ashna-tools-migration-card');
		if ($migCard.length) {
			var migState = {
				step: 1,
				scanData: null,
				running: false,
				paused: false,
				runId: '',
				lastUserId: 0,
				totalUsers: 0,
				stats: {
					scanned: 0,
					migrated: 0,
					skipped_existing: 0,
					skipped_empty: 0,
					skipped_staff: 0,
					conflicts: 0,
					invalid: 0,
					extra_mapped: 0
				},
				issues: []
			};

			function migEsc(val) {
				return String(val === null || val === undefined ? '' : val)
					.replace(/&/g, '&amp;')
					.replace(/</g, '&lt;')
					.replace(/>/g, '&gt;')
					.replace(/"/g, '&quot;')
					.replace(/'/g, '&#39;');
			}

			function migSetStatusPill(text, tone) {
				var $pill = $('#ashna-migration-status-pill');
				$pill.removeClass('is-info is-ok is-warn is-err').addClass(tone || 'is-info').text(text);
			}

			function migSetStep(stepNum) {
				migState.step = stepNum;
				for (var i = 1; i <= 3; i++) {
					var $pane = $('#ashna-mig-pane-' + i);
					var $tab = $migCard.find('.ashna-migrator-step[data-mig-step="' + i + '"]');
					if (i === stepNum) {
						$pane.removeAttr('hidden');
						$tab.addClass('is-active').removeClass('is-done').attr('aria-selected', 'true').prop('disabled', false);
					} else {
						$pane.attr('hidden', 'hidden');
						$tab.removeClass('is-active').attr('aria-selected', 'false');
						if (i < stepNum) {
							$tab.addClass('is-done').prop('disabled', false);
						} else if (i === 2 && migState.scanData) {
							$tab.removeClass('is-done').prop('disabled', false);
						} else {
							$tab.removeClass('is-done').prop('disabled', true);
						}
					}
				}
			}

			$migCard.on('click', '.ashna-migrator-step', function () {
				if (migState.running) {
					return;
				}
				var targetStep = parseInt($(this).attr('data-mig-step'), 10);
				if (targetStep === 1 || (targetStep === 2 && migState.scanData)) {
					migSetStep(targetStep);
				}
			});

			function migAddMetaRow(src, dst) {
				var $rows = $('#ashna-mig-meta-rows');
				if ($rows.children().length >= 8) {
					showToast('حداکثر ۸ نگاشت هم‌زمان مجاز است.', true);
					return;
				}
				var html =
					'<div class="ashna-migrator-meta-row">' +
						'<input type="text" class="ashna-mig-meta-src" dir="ltr" placeholder="کلید متای منبع (مثلاً mwp_codemeli)" value="' + migEsc(src || '') + '" />' +
						'<span class="ashna-migrator-meta-arrow" aria-hidden="true">←</span>' +
						'<input type="text" class="ashna-mig-meta-dst" dir="ltr" placeholder="کلید متای مقصد (مثلاً ashna_national_code)" value="' + migEsc(dst || '') + '" />' +
						'<button type="button" class="ashna-migrator-remove-row" aria-label="حذف ردیف">×</button>' +
					'</div>';
				$rows.append(html);
			}

			$('#ashna_mig_add_meta_row').on('click', function () {
				migAddMetaRow('', '');
			});

			$migCard.on('click', '.ashna-migrator-remove-row', function () {
				$(this).closest('.ashna-migrator-meta-row').remove();
			});

			$migCard.on('click', '.ashna-migrator-preset-chip', function () {
				var src = $(this).attr('data-src') || '';
				var dst = $(this).attr('data-dst') || '';
				var exists = false;
				$('#ashna-mig-meta-rows .ashna-migrator-meta-row').each(function () {
					if ($(this).find('.ashna-mig-meta-src').val().trim() === src) {
						exists = true;
					}
				});
				if (!exists) {
					migAddMetaRow(src, dst);
				}
			});

			$migCard.on('click', '.ashna-migrator-key-chip', function () {
				var key = $(this).attr('data-key') || '';
				if (!key) {
					return;
				}
				var $input = $('#ashna_mig_custom_phone_keys');
				var list = ($input.val() || '').split(/[\s,]+/).filter(Boolean);
				if (list.indexOf(key) === -1) {
					list.push(key);
					$input.val(list.join(', '));
				}
			});

			function migRenderStatusLabel(status) {
				var map = {
					ok: { text: 'آماده انتقال', cls: 'is-ok' },
					already_in_ashna: { text: 'دارای شماره در آشنا', cls: 'is-info' },
					foreign: { text: 'شماره غیرایرانی', cls: 'is-warn' },
					invalid: { text: 'فرمت نامعتبر', cls: 'is-warn' },
					empty: { text: 'خالی', cls: 'is-muted' }
				};
				return map[status] || { text: status, cls: 'is-muted' };
			}

			$('#ashna_mig_scan_btn').on('click', function () {
				var $btn = $(this);
				var $span = $btn.find('span');
				var origText = $span.text();
				$btn.prop('disabled', true);
				$span.text('در حال اسکن دیتابیس...');
				migSetStatusPill('در حال اسکن...', 'is-warn');

				$.ajax({
					url: ashnaAdminParams.ajaxUrl,
					type: 'POST',
					dataType: 'json',
					data: {
						action: 'ashna_admin_migration_scan',
						nonce: ashnaAdminParams.nonce
					}
				})
					.done(function (rawRes) {
						var res = parseJsonResilient(rawRes);
						if (!res || !res.success || !res.data) {
							migSetStatusPill('خطای اسکن', 'is-err');
							showToast('❌ خطا در اسکن دیتابیس', true);
							return;
						}
						var d = res.data;
						migState.scanData = d;

						$('#ashna-mig-stat-total').text((d.total_users || 0).toLocaleString('fa-IR'));
						$('#ashna-mig-stat-ashna').text((d.ashna_count || 0).toLocaleString('fa-IR'));
						$('#ashna-mig-stat-digits').text((d.digits_count || 0).toLocaleString('fa-IR'));
						$('#ashna-mig-stat-mihan').text((d.mihan_count || 0).toLocaleString('fa-IR'));
						$('#ashna-mig-stat-billing').text((d.billing_count || 0).toLocaleString('fa-IR'));

						// Suggested source defaults based on live scan
						if (d.digits_count > 0 || d.digits_active) {
							$('#ashna_mig_src_digits').prop('checked', true);
						}
						if (d.mihan_count > 0 || d.mihan_active) {
							$('#ashna_mig_src_mihan').prop('checked', true);
						}

						var $chips = $('#ashna-mig-discovered-keys').empty();
						if (Array.isArray(d.custom_keys) && d.custom_keys.length) {
							$chips.append('<span style="font-size:11px;color:var(--s-text-muted);width:100%;">کلیدهای کشف‌شده در دیتابیس (برای افزودن کلیک کنید):</span>');
							d.custom_keys.slice(0, 12).forEach(function (ck) {
								$chips.append(
									'<button type="button" class="ashna-migrator-key-chip" data-key="' + migEsc(ck.meta_key) + '" dir="ltr">' +
										migEsc(ck.meta_key) + ' (' + (ck.users_count || 0).toLocaleString('fa-IR') + ')' +
									'</button>'
								);
							});
						}

						var $tbody = $('#ashna-mig-preview-tbody').empty();
						if (Array.isArray(d.preview_rows) && d.preview_rows.length) {
							d.preview_rows.forEach(function (row) {
								var st = migRenderStatusLabel(row.status);
								$tbody.append(
									'<tr>' +
										'<td dir="ltr">#' + migEsc(row.user_id) + '</td>' +
										'<td dir="ltr">' + migEsc(row.user_login) + '</td>' +
										'<td dir="ltr">' + migEsc(row.source || '—') + '</td>' +
										'<td dir="ltr">' + migEsc(row.raw_masked) + '</td>' +
										'<td dir="ltr"><strong>' + migEsc(row.mapped_phone) + '</strong></td>' +
										'<td><span class="ashna-pill ' + migEsc(st.cls) + '">' + migEsc(st.text) + '</span></td>' +
									'</tr>'
								);
							});
							$('#ashna-mig-preview-wrap').removeAttr('hidden');
						} else {
							$('#ashna-mig-preview-wrap').attr('hidden', 'hidden');
						}

						if (d.last_run && !d.last_run.rolled_back && d.last_run.stats && d.last_run.stats.migrated > 0) {
							$migCard.attr('data-last-run-id', d.last_run.run_id || '');
							$('#ashna-mig-last-run-summary').text(
								Number(d.last_run.stats.migrated).toLocaleString('fa-IR') + ' کاربر منتقل‌شده در اجرای ' + (d.last_run.run_id || '')
							);
							$('#ashna-mig-last-run-banner').removeAttr('hidden');
						} else {
							$('#ashna-mig-last-run-banner').attr('hidden', 'hidden');
						}

						$('#ashna-mig-scan-results').removeAttr('hidden');
						$migCard.find('.ashna-migrator-step[data-mig-step="2"]').prop('disabled', false);
						migSetStatusPill('اسکن کامل شد', 'is-ok');
						showToast('✅ اسکن محیط بدون هیچ تغییری تکمیل شد.');
					})
					.fail(function () {
						migSetStatusPill('خطای ارتباط', 'is-err');
						showToast('❌ خطا در ارتباط با سرور هنگام اسکن', true);
					})
					.always(function () {
						$btn.prop('disabled', false);
						$span.text(origText);
					});
			});

			$('#ashna_mig_goto_step2_btn').on('click', function () {
				migSetStep(2);
			});

			$('#ashna_mig_back_step1_btn').on('click', function () {
				migSetStep(1);
			});

			function migCollectConfig() {
				var sources = [];
				if ($('#ashna_mig_src_digits').is(':checked')) { sources.push('digits'); }
				if ($('#ashna_mig_src_mihan').is(':checked')) { sources.push('mihanpanel'); }
				if ($('#ashna_mig_src_wc').is(':checked')) { sources.push('woocommerce'); }
				if ($('#ashna_mig_src_login').is(':checked')) { sources.push('user_login'); }

				var customKeys = ($('#ashna_mig_custom_phone_keys').val() || '').split(/[\s,]+/).filter(Boolean);
				if (customKeys.length && sources.indexOf('custom') === -1 && sources.indexOf('mihanpanel') === -1) {
					sources.push('custom');
				}

				var metaMappings = [];
				$('#ashna-mig-meta-rows .ashna-migrator-meta-row').each(function () {
					var s = ($(this).find('.ashna-mig-meta-src').val() || '').trim();
					var t = ($(this).find('.ashna-mig-meta-dst').val() || '').trim();
					if (s && t) {
						metaMappings.push({ source: s, target: t });
					}
				});

				return {
					sources: sources,
					custom_phone_keys: customKeys,
					meta_mappings: metaMappings,
					sync_billing_phone: $('#ashna_mig_sync_billing').is(':checked') ? 1 : 0,
					mark_verified: $('#ashna_mig_mark_verified').is(':checked') ? 1 : 0,
					overwrite_existing: $('#ashna_mig_overwrite').is(':checked') ? 1 : 0,
					allow_staff_unverified: $('#ashna_mig_allow_staff').is(':checked') ? 1 : 0,
					batch_size: parseInt($('#ashna_mig_batch_size').val(), 10) || 100
				};
			}

			function migUpdateProgressUI() {
				var st = migState.stats;
				var skippedAll = (st.skipped_existing || 0) + (st.skipped_empty || 0) + (st.skipped_staff || 0);
				var total = Math.max(migState.totalUsers || 0, st.scanned || 0, 1);
				var pct = Math.min(100, Math.round(((st.scanned || 0) / total) * 100));

				$('#ashna-mig-progress-bar').css('width', pct + '%');
				$('#ashna-mig-progress-pct').text(pct + '%');
				$migCard.find('.ashna-migrator-progress-track').attr('aria-valuenow', pct);
				$('#ashna-mig-progress-detail').text(
					'بررسی شده: ' + Number(st.scanned || 0).toLocaleString('fa-IR') + ' از ' + Number(migState.totalUsers || st.scanned || 0).toLocaleString('fa-IR') + ' کاربر'
				);

				$('#ashna-mig-cnt-migrated').text(Number(st.migrated || 0).toLocaleString('fa-IR'));
				$('#ashna-mig-cnt-skipped').text(Number(skippedAll).toLocaleString('fa-IR'));
				$('#ashna-mig-cnt-conflicts').text(Number(st.conflicts || 0).toLocaleString('fa-IR'));
				$('#ashna-mig-cnt-invalid').text(Number(st.invalid || 0).toLocaleString('fa-IR'));
				$('#ashna-mig-cnt-extra').text(Number(st.extra_mapped || 0).toLocaleString('fa-IR'));
			}

			function migRenderFinalReport() {
				var $tbody = $('#ashna-mig-issues-tbody').empty();
				if (migState.issues.length) {
					migState.issues.slice(0, 100).forEach(function (item) {
						$tbody.append(
							'<tr>' +
								'<td dir="ltr">#' + migEsc(item.user_id) + '</td>' +
								'<td dir="ltr">' + migEsc(item.user_login) + '</td>' +
								'<td dir="ltr">' + migEsc(item.source || '—') + '</td>' +
								'<td dir="ltr">' + migEsc(item.masked_phone || item.raw_masked || '—') + '</td>' +
								'<td>' + migEsc(item.reason || '') + '</td>' +
							'</tr>'
						);
					});
					$('#ashna-mig-issues-wrap').removeAttr('hidden');
				} else {
					$('#ashna-mig-issues-wrap').attr('hidden', 'hidden');
				}

				if ((migState.stats.migrated || 0) > 0) {
					$('#ashna_mig_rollback_done_btn').removeAttr('hidden');
					$migCard.attr('data-last-run-id', migState.runId);
					$('#ashna-mig-last-run-summary').text(
						Number(migState.stats.migrated).toLocaleString('fa-IR') + ' کاربر منتقل‌شده در اجرای ' + migState.runId
					);
					$('#ashna-mig-last-run-banner').removeAttr('hidden');
					$('#ashna-dash-migration-callout').remove();
				} else {
					$('#ashna_mig_rollback_done_btn').attr('hidden', 'hidden');
				}
				$('#ashna-mig-report').removeAttr('hidden');
			}

			var activeMigConfig = null;
			function migRunNextBatch() {
				if (migState.paused || !migState.running) {
					return;
				}
				var payload = $.extend({}, activeMigConfig, {
					run_id: migState.runId,
					last_user_id: migState.lastUserId,
					cumulative: migState.stats
				});

				$.ajax({
					url: ashnaAdminParams.ajaxUrl,
					type: 'POST',
					dataType: 'json',
					data: {
						action: 'ashna_admin_migration_batch',
						nonce: ashnaAdminParams.nonce,
						payload: JSON.stringify(payload)
					}
				})
					.done(function (rawRes) {
						var res = parseJsonResilient(rawRes);
						if (!res || !res.success || !res.data) {
							migState.running = false;
							migSetStatusPill('توقف با خطا', 'is-err');
							$('#ashna-mig-progress-title').text('اجرا با خطا متوقف شد.');
							$('#ashna_mig_pause_btn').attr('hidden', 'hidden');
							migRenderFinalReport();
							showToast('❌ خطا هنگام اجرای دسته مهاجرت', true);
							return;
						}

						var d = res.data;
						migState.runId = d.run_id || migState.runId;
						migState.lastUserId = d.next_last_user_id || migState.lastUserId;
						migState.totalUsers = d.total_users || migState.totalUsers;
						migState.stats = d.stats || migState.stats;

						if (Array.isArray(d.conflict_samples)) {
							d.conflict_samples.forEach(function (c) {
								if (migState.issues.length < 200) {
									migState.issues.push($.extend({ kind: 'conflict' }, c));
								}
							});
						}
						if (Array.isArray(d.invalid_samples)) {
							d.invalid_samples.forEach(function (inv) {
								if (migState.issues.length < 200) {
									migState.issues.push($.extend({ kind: 'invalid' }, inv));
								}
							});
						}

						migUpdateProgressUI();

						if (d.done) {
							migState.running = false;
							$('#ashna-mig-progress-bar').css('width', '100%');
							$('#ashna-mig-progress-pct').text('100%');
							$('#ashna-mig-progress-title').text('مهاجرت با موفقیت به پایان رسید');
							$('#ashna_mig_pause_btn').attr('hidden', 'hidden');
							migSetStatusPill('تکمیل شد', 'is-ok');
							migRenderFinalReport();
							showToast('✅ انتقال کاربران به آشنا کامل شد.');
						} else if (!migState.paused) {
							migRunNextBatch();
						}
					})
					.fail(function () {
						migState.running = false;
						migSetStatusPill('توقف با خطای شبکه', 'is-err');
						$('#ashna-mig-progress-title').text('ارتباط با سرور قطع شد.');
						$('#ashna_mig_pause_btn').attr('hidden', 'hidden');
						migRenderFinalReport();
						showToast('❌ قطع ارتباط با سرور در حین اجرای دسته‌ای', true);
					});
			}

			$('#ashna_mig_start_btn').on('click', function () {
				var cfg = migCollectConfig();
				if (!cfg.sources.length && !cfg.custom_phone_keys.length) {
					showToast('لطفاً حداقل یک منبع شماره موبایل انتخاب کنید.', true);
					return;
				}
				activeMigConfig = cfg;
				migState.running = true;
				migState.paused = false;
				migState.runId = '';
				migState.lastUserId = 0;
				migState.totalUsers = migState.scanData ? (migState.scanData.total_users || 0) : 0;
				migState.stats = {
					scanned: 0, migrated: 0, skipped_existing: 0, skipped_empty: 0,
					skipped_staff: 0, conflicts: 0, invalid: 0, extra_mapped: 0
				};
				migState.issues = [];

				$('#ashna-mig-report').attr('hidden', 'hidden');
				$('#ashna-mig-progress-title').text('در حال انتقال دسته‌ای کاربران...');
				$('#ashna_mig_pause_btn').removeAttr('hidden').text('توقف موقت');
				migSetStep(3);
				migUpdateProgressUI();
				migSetStatusPill('در حال اجرا...', 'is-warn');
				migRunNextBatch();
			});

			$('#ashna_mig_pause_btn').on('click', function () {
				if (!migState.running) {
					return;
				}
				migState.paused = !migState.paused;
				if (migState.paused) {
					$(this).text('ادامه اجرا');
					$('#ashna-mig-progress-title').text('اجرا به‌صورت موقت متوقف شد');
					migSetStatusPill('متوقف‌شده', 'is-warn');
					migRenderFinalReport();
				} else {
					$(this).text('توقف موقت');
					$('#ashna-mig-report').attr('hidden', 'hidden');
					$('#ashna-mig-progress-title').text('در حال ادامه انتقال دسته‌ای...');
					migSetStatusPill('در حال اجرا...', 'is-warn');
					migRunNextBatch();
				}
			});

			$('#ashna_mig_restart_btn').on('click', function () {
				migSetStep(1);
				$('#ashna_mig_scan_btn').trigger('click');
			});

			$('#ashna_mig_download_csv_btn').on('click', function () {
				var rows = [['Type', 'UserID', 'UserLogin', 'Source', 'Phone', 'Reason']];
				if (migState.issues.length) {
					migState.issues.forEach(function (it) {
						rows.push([
							it.kind || '',
							it.user_id || '',
							it.user_login || '',
							it.source || '',
							it.masked_phone || it.raw_masked || '',
							it.reason || ''
						]);
					});
				} else {
					rows.push(['SUMMARY', '', '', '', '', 'Migrated: ' + (migState.stats.migrated || 0) + ' / Conflicts: 0 / Invalid: 0']);
				}
				var csv = '\uFEFF' + rows.map(function (r) {
					return r.map(function (cell) {
						var s = String(cell).replace(/"/g, '""');
						return '"' + s + '"';
					}).join(',');
				}).join('\r\n');
				var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
				var url = URL.createObjectURL(blob);
				var a = document.createElement('a');
				a.href = url;
				a.download = 'ashna-migration-report-' + new Date().toISOString().slice(0, 10) + '.csv';
				document.body.appendChild(a);
				a.click();
				document.body.removeChild(a);
				window.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
			});

			function executeMigrationRollback() {
				var runId = $migCard.attr('data-last-run-id') || migState.runId || '';
				var lastId = 0;
				var totalReverted = 0;
				migSetStatusPill('در حال بازگردانی...', 'is-warn');

				function nextRollbackBatch() {
					$.ajax({
						url: ashnaAdminParams.ajaxUrl,
						type: 'POST',
						dataType: 'json',
						data: {
							action: 'ashna_admin_migration_rollback',
							nonce: ashnaAdminParams.nonce,
							run_id: runId,
							last_user_id: lastId,
							batch_size: 100
						}
					})
						.done(function (rawRes) {
							var res = parseJsonResilient(rawRes);
							if (!res || !res.success || !res.data) {
								migSetStatusPill('خطای بازگردانی', 'is-err');
								showToast('❌ خطا هنگام بازگردانی عملیات مهاجرت', true);
								return;
							}
							lastId = res.data.next_last_user_id || lastId;
							totalReverted += (res.data.reverted || 0);
							if (res.data.done) {
								$migCard.attr('data-last-run-id', '');
								$('#ashna-mig-last-run-banner').attr('hidden', 'hidden');
								$('#ashna_mig_rollback_done_btn').attr('hidden', 'hidden');
								migSetStatusPill('بازگردانی شد', 'is-info');
								showToast('✅ بازگردانی کامل انجام شد (' + Number(totalReverted).toLocaleString('fa-IR') + ' کاربر به حالت قبل برگشت).');
								migSetStep(1);
								$('#ashna_mig_scan_btn').trigger('click');
							} else {
								nextRollbackBatch();
							}
						})
						.fail(function () {
							migSetStatusPill('خطای ارتباط', 'is-err');
							showToast('❌ خطای سرور هنگام بازگردانی', true);
						});
				}
				nextRollbackBatch();
			}

			var rollbackDialog = document.getElementById('ashna-migration-rollback-dialog');
			if (rollbackDialog) {
				rollbackDialog.addEventListener('close', function () {
					var choice = rollbackDialog.returnValue;
					rollbackDialog.returnValue = '';
					if (choice === 'confirm') {
						executeMigrationRollback();
					}
				});
			}

			$('#ashna_mig_rollback_btn, #ashna_mig_rollback_done_btn').on('click', function () {
				if (rollbackDialog && typeof rollbackDialog.showModal === 'function') {
					rollbackDialog.returnValue = '';
					rollbackDialog.showModal();
					return;
				}
				if (window.confirm('آیا مطمئن هستید که می‌خواهید آخرین عملیات مهاجرت را به حالت قبل بازگردانید؟')) {
					executeMigrationRollback();
				}
			});
		}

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
			syncSocialHeaderPills();
		});

		$ssoTab.on('change', 'input[data-sso-toggle]', function () {
			var $toggle = $(this);
			var provider = $toggle.attr('data-sso-toggle');
			var $card = $toggle.closest('.ashna-sso-card');
			var isOn = $toggle.is(':checked');
			var easeName = $.easing && $.easing.ashna8080 ? 'ashna8080' : 'swing';

			$card.toggleClass('is-sso-on', isOn).toggleClass('is-sso-off', !isOn);
			if (isOn) {
				$card.find('.ashna-sso-card-body').stop(true, true).slideDown(240, easeName);
			} else {
				$card.find('.ashna-sso-card-body').stop(true, true).slideUp(240, easeName);
			}

			$('[data-sso-pill="' + provider + '"]').each(function () {
				var $pill = $(this);
				$pill.removeClass('is-ok is-warn is-muted is-err is-info').addClass('is-warn');
				$pill.find('[data-sso-pill-text]').text('در انتظار ذخیره');
			});
			syncSocialHeaderPills();
		});

		$ssoTab.on('change', 'input[name="ashna[sso_show_on_forms]"]', function () {
			syncSocialHeaderPills();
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

		function syncSocialHeaderPills(overrideProvider, overrideState) {
			var $pillForms = $('#ashna-sso-pill-forms');
			if (!$pillForms.length) {
				return;
			}
			var providerNames = {
				google: 'گوگل',
				telegram: 'تلگرام'
			};
			var pillColorMap = {
				ready: 'is-green',
				check: 'is-amber',
				incomplete: 'is-amber',
				off: 'is-muted'
			};
			$ssoTab.find('.ashna-sso-card').each(function () {
				var $card = $(this);
				var provider = $card.attr('data-sso-provider');
				var $pill = $('#ashna-sso-pill-' + provider);
				if (!$pill.length) {
					return;
				}
				var state;
				if (overrideProvider && overrideProvider === provider && overrideState) {
					state = overrideState;
				} else {
					var on = $card.find('[data-sso-toggle]').prop('checked');
					var idVal = $.trim(String($card.find('[data-sso-field="client_id"]').val() || ''));
					var secretVal = $.trim(String($card.find('[data-sso-field="client_secret"]').val() || ''));
					var hasSecret = $card.attr('data-sso-has-secret') === '1' || secretVal.length >= 8;
					if (!on) {
						state = 'off';
					} else if (ssoShapeOk(provider, idVal) && hasSecret) {
						state = 'ready';
					} else {
						state = 'incomplete';
					}
				}
				$pill
					.removeClass('is-green is-amber is-muted is-blue is-purple is-red')
					.addClass(pillColorMap[state] || 'is-muted')
					.text((providerNames[provider] || provider) + ': ' + (ssoStateLabels[state] || 'خاموش'));
			});

			var formsOn = $('input[name="ashna[sso_show_on_forms]"]').is(':checked');
			$pillForms
				.toggleClass('is-blue', formsOn)
				.toggleClass('is-muted', !formsOn)
				.text(formsOn ? 'دکمه‌ها روی فرم: نمایش' : 'دکمه‌ها روی فرم: مخفی');
		}
		syncSocialHeaderPills();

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
					$secret.val('').addClass('is-saved-secret').attr('placeholder', 'ذخیره شده — برای تغییر، مقدار جدید را وارد کنید').removeClass('is-valid is-invalid');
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
			syncSocialHeaderPills();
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
				syncSocialHeaderPills(provider, data.state);
			}).fail(function () {
				$result.removeClass('is-warn is-ok').addClass('is-error')
					.html('<p class="ashna-sso-result-title">ارتباط با سرور برقرار نشد</p><div class="ashna-sso-check-row is-error">' + ssoIcons.error + '<span>درخواست بررسی به سایت نرسید؛ صفحه را رفرش کنید و دوباره امتحان کنید.</span></div>')
					.removeAttr('hidden');
			}).always(function () {
				$btn.removeClass('is-loading').prop('disabled', false);
			});
		});
		function syncWooCommerceHeaderPills() {
			var $wcTab = $('#ashna-tab-woocommerce');
			if (!$wcTab.length) {
				return;
			}
			var surfaceKeys = ['wc_replace_myaccount', 'wc_checkout_otp_box', 'enable_global_modal', 'wp_login_integration'];
			var surfaceOn = 0;
			surfaceKeys.forEach(function (k) {
				if ($wcTab.find('input[name="ashna[' + k + ']"]').is(':checked')) {
					surfaceOn++;
				}
			});
			var gateOn = $wcTab.find('input[name="ashna[wc_checkout_inline_verify]"]').is(':checked');
			$('#ashna-wc-pill-surface')
				.removeClass('is-blue is-muted is-green is-amber is-purple is-red')
				.addClass((surfaceOn > 0 || gateOn) ? 'is-blue' : 'is-muted')
				.text(surfaceOn + ' از ۴ محل ورود فعال' + (gateOn ? ' + تایید سفارش' : ''));

			var loginRedirectOn = $wcTab.find('input[name="ashna[login_url_to_ashna]"]').is(':checked');
			var pageOk = $wcTab.attr('data-login-page-ok') === '1';
			var pageTitle = $wcTab.attr('data-login-page-title') || '';
			var $pageSel = $('#standalone_page_id');
			if ($pageSel.length) {
				var selVal = parseInt($pageSel.val(), 10) || 0;
				pageOk = selVal > 0;
				if (pageOk) {
					pageTitle = String($pageSel.find('option:selected').text() || '').replace(/\s*\(ID:\s*\d+\)\s*$/, '').trim();
				} else {
					pageTitle = '';
				}
			}

			var $pillPage = $('#ashna-wc-pill-loginpage');
			$pillPage.removeClass('is-green is-amber is-muted is-blue is-purple is-red');
			if (!loginRedirectOn) {
				$pillPage.addClass('is-muted').text('هدایت لینک‌ها: غیرفعال');
			} else if (pageOk) {
				$pillPage.addClass('is-green').text('برگه ورود: ' + (pageTitle || 'فعال'));
			} else {
				$pillPage.addClass('is-amber').text('برگه ورود: انتخاب‌نشده');
			}

			var $cardPagePill = $('#ashna-wc-loginpage-card-pill');
			if ($cardPagePill.length) {
				$cardPagePill
					.removeClass('is-ok is-warn')
					.addClass(pageOk ? 'is-ok' : 'is-warn')
					.text(pageOk ? 'صفحه‌ی ورود فعال' : 'بدون صفحه‌ی ورود');
			}
			var $cardPageNote = $('#ashna-wc-loginpage-note');
			if ($cardPageNote.length && $pageSel.length) {
				$cardPageNote.toggleClass('is-warning', !pageOk);
				$cardPageNote.find('.ashna-wc-note-btn').text(pageOk ? 'تغییر برگه' : 'انتخاب برگه');
				if (pageOk) {
					$('#ashna-wc-loginpage-note-text').text('صفحه‌ی ورود: ' + (pageTitle || 'انتخاب‌شده'));
				} else {
					$('#ashna-wc-loginpage-note-text').html('برای هدایت لینک‌ها، از دکمهٔ مقابل استفاده کنید تا در بخش «۲. استایل پاپ‌آپ و قالب تمام‌صفحه» تب طراحی ظاهر، یک برگه انتخاب کنید؛ تا آن موقع لینک‌ها به <code dir="ltr">wp-login.php</code> می‌روند.');
				}
			}

			var $notice = $('#ashna-wc-notice');
			if ($notice.length) {
				var $noticeText = $('#ashna-wc-notice-text');
				var $noticeJump = $('#ashna-wc-notice-jump');
				var globalModalOn = $wcTab.find('input[name="ashna[enable_global_modal]"]').is(':checked');

				if (loginRedirectOn && !pageOk) {
					$notice.attr('data-notice-mode', 'missing_page').removeAttr('hidden');
					$noticeText.html('گزینهٔ <strong>هدایت همه‌ی لینک‌های ورود</strong> فعال است، اما هنوز «برگه ورود تمام‌صفحه» انتخاب نشده؛ تا زمان انتخاب برگه در بخش «قالب تمام‌صفحه اختصاصی» تب «طراحی ظاهر فرم»، لینک‌ها به <code dir="ltr">wp-login.php</code> می‌روند.');
					$noticeJump.removeAttr('hidden');
				} else if (!globalModalOn) {
					$notice.attr('data-notice-mode', 'global_modal_off').removeAttr('hidden');
					$noticeText.html('<strong>مودال پاپ‌آپ سراسری</strong> خاموش است؛ دکمه‌های عمومی قالب با کلاس <code dir="ltr">.ashna-open-modal</code> یا لینک <code dir="ltr">#ashna-login-modal</code> باز نمی‌شوند (شورت‌کد <code dir="ltr">[ashna_otp_button]</code> و ویجت دکمه المنتور همچنان کار می‌کنند).');
					$noticeJump.attr('hidden', 'hidden');
				} else {
					$notice.attr('data-notice-mode', '').attr('hidden', 'hidden');
					$noticeJump.attr('hidden', 'hidden');
				}
			}

			var configuredRoles = 0;
			$wcTab.find('.ashna-wc-role-field').each(function () {
				var $field = $(this);
				var hasVal = $.trim(String($field.find('input').val() || '')) !== '';
				$field.toggleClass('has-value', hasVal);
				if (hasVal) {
					configuredRoles++;
				}
			});
			var $roleCountPill = $('#ashna-wc-role-count');
			if ($roleCountPill.length) {
				$roleCountPill
					.removeClass('is-ok is-muted')
					.addClass(configuredRoles > 0 ? 'is-ok' : 'is-muted')
					.text(configuredRoles > 0 ? configuredRoles + ' نقش تنظیم شده' : 'همه پیش‌فرض');
			}
		}

		syncWooCommerceHeaderPills();
		$('#ashna-tab-woocommerce').on('change input', 'input[type="checkbox"], #ashna-role-redirect-card input', syncWooCommerceHeaderPills);
		$('#standalone_page_id').on('change', syncWooCommerceHeaderPills);
	});
})(jQuery);
