/**
 * Ashna Frontend Controller
 */
(function ($) {
	'use strict';

	// Register exact 80/80 ease curve: cubic-bezier(0.8, 0, 0.2, 1)
	if ($ && $.easing && !$.easing.ashna8080) {
		$.easing.ashna8080 = function (x) {
			if (x <= 0) return 0;
			if (x >= 1) return 1;
			var t = x;
			for (var i = 0; i < 8; i++) {
				var inv = 1 - t;
				var bx = 2.4 * t * inv * inv + 0.6 * t * t * inv + t * t * t - x;
				var dbx = 2.4 * inv * inv - 3.6 * t * inv + 2.4 * t * t;
				if (Math.abs(bx) < 1e-6 || Math.abs(dbx) < 1e-6) break;
				t -= bx / dbx;
			}
			t = Math.max(0, Math.min(1, t));
			return t * t * (3 - 2 * t);
		};
	}

	function toEnglishDigits(str) {
		if (!str) {
			return '';
		}
		var persian = [/۰/g, /۱/g, /۲/g, /۳/g, /۴/g, /۵/g, /۶/g, /۷/g, /۸/g, /۹/g];
		var arabic = [/٠/g, /١/g, /٢/g, /٣/g, /٤/g, /٥/g, /٦/g, /٧/g, /٨/g, /٩/g];
		var result = String(str);
		for (var i = 0; i < 10; i++) {
			result = result.replace(persian[i], i).replace(arabic[i], i);
		}
		return result;
	}

	function isForeignPrefix(raw) {
		var s = toEnglishDigits(raw).trim();
		if (!s || s.indexOf('@') !== -1 || /[a-z]/i.test(s)) {
			return false;
		}
		var d = s.replace(/[\s\-()]/g, '');
		if (/^\+98/.test(d) || /^0098/.test(d) || /^09/.test(d)) {
			return false;
		}
		if (/^\+[1-9]/.test(d)) {
			return !/^\+98/.test(d);
		}
		if (/^00[1-9]/.test(d)) {
			return !/^0098/.test(d);
		}
		return false;
	}

	function isForeignTypingInProgress(raw) {
		var s = toEnglishDigits(raw).trim();
		if (!s || s.indexOf('@') !== -1 || !/^[0-9+\s\-()]*$/.test(s)) {
			return false;
		}
		var d = s.replace(/[\s\-()]/g, '');
		if (d === '+' || d === '00') {
			return true;
		}
		if (d.indexOf('+98') === 0 || d.indexOf('0098') === 0) {
			return false;
		}
		return d.charAt(0) === '+' || (d.indexOf('00') === 0 && d.length >= 2);
	}

	/**
	 * +98 (Iran flag) mode: the national number is entered without its leading 0.
	 * Strips a pasted/typed +98, 0098 or 98 country prefix and any leading zeros,
	 * while preserving foreign +E.164 prefixes when international / Smart Routing is enabled.
	 * Emails (anything containing @ or letters) are returned untouched.
	 */
	function normalizeIrFlagInput(str) {
		var s = String(str || '').trim();
		if (s.indexOf('@') !== -1 || !/^[0-9+\s\-()]*$/.test(s)) {
			return s;
		}
		var cleaned = s.replace(/[\s\-()]/g, '');
		if (/^(\+98|0098|98)\d{10}$/.test(cleaned)) {
			return cleaned.replace(/^(\+98|0098|98)/, '').replace(/^0+/, '');
		}
		if (isTruthy(P.allowInternational) && (cleaned === '00' || cleaned.charAt(0) === '+' || cleaned.indexOf('00') === 0)) {
			if (cleaned === '00') {
				return '+';
			}
			if (cleaned.indexOf('00') === 0) {
				cleaned = '+' + cleaned.slice(2);
			}
			return '+' + cleaned.replace(/^\+/, '').replace(/\D/g, '');
		}
		return cleaned.replace(/\D/g, '').replace(/^0+/, '');
	}

	function formatCountdown(seconds) {
		var s = Math.max(0, parseInt(seconds, 10) || 0);
		var mins = Math.floor(s / 60);
		var secs = s % 60;
		return (mins < 10 ? '0' + mins : mins) + ':' + (secs < 10 ? '0' + secs : secs);
	}

	function base64urlToUint8Array(base64url) {
		var padding = '='.repeat((4 - (base64url.length % 4)) % 4);
		var base64 = (base64url + padding).replace(/-/g, '+').replace(/_/g, '/');
		var rawData = window.atob(base64);
		var outputArray = new Uint8Array(rawData.length);
		for (var i = 0; i < rawData.length; ++i) {
			outputArray[i] = rawData.charCodeAt(i);
		}
		return outputArray;
	}

	function bufferToBase64url(buffer) {
		var bytes = new Uint8Array(buffer);
		var str = '';
		for (var i = 0; i < bytes.byteLength; i++) {
			str += String.fromCharCode(bytes[i]);
		}
		return window.btoa(str).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
	}

	function isWebAuthnSupported() {
		return typeof window !== 'undefined' && typeof window.PublicKeyCredential !== 'undefined' && navigator.credentials;
	}

	/* ------------------------------------------------------------------
	 * Session-aware AJAX. Every request carries the newest nonce. A stale
	 * nonce (page cache, sign-in/out in another tab, expired session) is
	 * answered by the server with a fresh one and the request is retried
	 * once, so a re-login never ends in "-1" / 403. After a sign-in the
	 * server returns the nonce of the *new* session (e.g. for registering
	 * a passkey right away).
	 * ---------------------------------------------------------------- */
	var P = window.ashnaOtpParams || {};
	var sessionRefresh = null;
	var renderedLoggedIn = P.loggedIn === true || P.loggedIn === 1 || P.loggedIn === '1';
	var inlineCheckoutVerified = renderedLoggedIn;
	var pendingCheckoutSubmit = null;
	var storeApiNoncePatched = false;
	var activeWebOtpAbortCtrl = null;

	function abortActiveWebOtp() {
		if (activeWebOtpAbortCtrl) {
			try {
				activeWebOtpAbortCtrl.abort();
			} catch (e) {}
			activeWebOtpAbortCtrl = null;
		}
		$('.ashna-webotp-status').not('.is-filled').attr('hidden', 'hidden');
	}

	function isTruthy(v) {
		return v === true || v === 1 || v === '1';
	}

	function normalizeIrPhone(raw) {
		var d = toEnglishDigits(raw).replace(/[^0-9]/g, '');
		if (/^00989\d{9}$/.test(d)) {
			d = '0' + d.slice(4);
		} else if (/^989\d{9}$/.test(d)) {
			d = '0' + d.slice(2);
		} else if (/^9\d{9}$/.test(d)) {
			d = '0' + d;
		}
		return /^09\d{9}$/.test(d) ? d : '';
	}

	function normalizePhoneInput(raw) {
		var ir = normalizeIrPhone(raw);
		if (ir) {
			return ir;
		}
		if (!isTruthy(P.allowInternational)) {
			return '';
		}
		var trimmed = toEnglishDigits(raw).trim();
		var hadPlus = trimmed.charAt(0) === '+';
		var digits = trimmed.replace(/[^0-9]/g, '');
		if (!hadPlus && digits.indexOf('00') === 0 && digits.indexOf('0098') !== 0) {
			hadPlus = true;
			digits = digits.slice(2);
		}
		return hadPlus && /^[1-9]\d{7,14}$/.test(digits) ? '+' + digits : '';
	}

	function prefillCheckoutProfile(profile) {
		if (!profile || typeof profile !== 'object') {
			return;
		}
		var map = {
			billing_first_name: ['#billing_first_name', '#billing-first_name'],
			billing_last_name: ['#billing_last_name', '#billing-last_name'],
			billing_phone: ['#billing_phone', '#billing-phone'],
			billing_email: ['#billing_email', '#email'],
			billing_state: ['#billing_state'],
			billing_city: ['#billing_city', '#billing-city'],
			billing_address_1: ['#billing_address_1', '#billing-address_1'],
			billing_postcode: ['#billing_postcode', '#billing-postcode']
		};
		$.each(map, function (key, selectors) {
			var val = profile[key] ? String(profile[key]).trim() : '';
			if (!val) {
				return;
			}
			for (var i = 0; i < selectors.length; i++) {
				var $el = $(selectors[i]);
				if (!$el.length) {
					continue;
				}
				var cur = String($el.val() || '').trim();
				if (cur === '' || (key === 'billing_phone' && normalizeIrPhone(cur) === val && cur !== val)) {
					$el.val(val).trigger('change');
				}
			}
		});
	}

	function injectCheckoutNonces(nonces) {
		if (!nonces || typeof nonces !== 'object') {
			return;
		}
		if (nonces.process_checkout) {
			$('input[name="woocommerce-process-checkout-nonce"], #woocommerce-process-checkout-nonce').val(nonces.process_checkout);
		}
		if (nonces.update_order_review && window.wc_checkout_params) {
			window.wc_checkout_params.update_order_review_nonce = nonces.update_order_review;
		}
		if (nonces.wp_rest && window.wpApiSettings) {
			window.wpApiSettings.nonce = nonces.wp_rest;
		}
		if (window.wp && window.wp.apiFetch) {
			if (nonces.wp_rest && window.wp.apiFetch.nonceMiddleware) {
				window.wp.apiFetch.nonceMiddleware.nonce = nonces.wp_rest;
			}
			if (nonces.wc_store_api && typeof window.wp.apiFetch.use === 'function' && !storeApiNoncePatched) {
				storeApiNoncePatched = true;
				var latestStoreNonce = nonces.wc_store_api;
				window.ashnaLatestStoreNonce = latestStoreNonce;
				window.ashnaLatestRestNonce = nonces.wp_rest || '';
				window.wp.apiFetch.use(function (options, next) {
					if (options && options.path && String(options.path).indexOf('/wc/store') !== -1) {
						options.headers = options.headers || {};
						if (window.ashnaLatestStoreNonce) {
							options.headers['Nonce'] = window.ashnaLatestStoreNonce;
						}
						if (window.ashnaLatestRestNonce) {
							options.headers['X-WP-Nonce'] = window.ashnaLatestRestNonce;
						}
					}
					return next(options);
				});
			} else if (nonces.wc_store_api) {
				window.ashnaLatestStoreNonce = nonces.wc_store_api;
				if (nonces.wp_rest) {
					window.ashnaLatestRestNonce = nonces.wp_rest;
				}
			}
		}
	}

	function markCheckoutPhoneBadge(phoneText) {
		var $phoneField = $('#billing_phone').first();
		if (!$phoneField.length) {
			$phoneField = $('#billing-phone').first();
		}
		if (!$phoneField.length) {
			return;
		}
		var $row = $phoneField.closest('.form-row, .wc-block-components-text-input');
		if (!$row.length) {
			$row = $phoneField.parent();
		}
		if (!$row.find('.ashna-wc-phone-verified-badge').length) {
			var label = (P.i18n && P.i18n.wcPhoneVerified) || 'تایید شده با آشنا ✓';
			$row.append('<span class="ashna-wc-phone-verified-badge" aria-live="polite">' + $('<span>').text(label).html() + '</span>');
		}
	}

	function closeInlineCheckoutGateModal(clearPending) {
		abortActiveWebOtp();
		var $gate = $('#ashna-wc-inline-gate-modal');
		if ($gate.length) {
			$gate.stop(true, true).fadeOut(180, function () {
				$gate.attr('hidden', 'hidden');
			});
		}
		if (clearPending) {
			pendingCheckoutSubmit = null;
		}
	}

	function completeInlineCheckoutLogin(data, $wrapper) {
		if (!data) {
			return false;
		}
		renderedLoggedIn = true;
		inlineCheckoutVerified = true;
		applySessionState(data);
		injectCheckoutNonces(data.checkout_nonces);
		prefillCheckoutProfile(data.customer_profile);
		markCheckoutPhoneBadge(data.verified_phone || '');

		var $banner = $('#ashna-wc-checkout-banner');
		if ($banner.length) {
			$banner.find('.ashna-wc-checkout-notice, .ashna-wc-checkout-form-holder').slideUp(180);
			var $vBar = $('#ashna-wc-checkout-verified-bar');
			if ($vBar.length) {
				var baseMsg = (P.i18n && P.i18n.wcLoggedInBanner) || 'ورود و تایید شماره با موفقیت انجام شد';
				var txt = data.masked_phone ? (baseMsg + ' (' + data.masked_phone + ')') : baseMsg;
				$vBar.find('.ashna-wc-verified-text').text(txt);
				$vBar.removeAttr('hidden').hide().fadeIn(200);
			}
		}

		// Re-sync WooCommerce shipping/payment session without page reload or losing user inputs
		$(document.body).trigger('update_checkout');

		var pending = pendingCheckoutSubmit;
		pendingCheckoutSubmit = null;
		if (pending && pending.target) {
			closeInlineCheckoutGateModal(false);
			window.setTimeout(function () {
				if (pending.mode === 'classic') {
					var $f = $(pending.target);
					if ($f.length) {
						$f.trigger('submit');
					}
				} else if (pending.mode === 'block' && typeof pending.target.click === 'function') {
					pending.target.click();
				}
			}, 180);
		}
		return true;
	}

	function applySessionState(data) {
		if (!data) {
			return;
		}
		if (data.nonce) {
			P.nonce = data.nonce;
		}
		if (typeof data.logged_in !== 'undefined') {
			P.loggedIn = isTruthy(data.logged_in) ? '1' : '';
		}
		if (data.captcha && data.captcha.token) {
			// Each form gets its own single-use question.
			var list = data.captchas && data.captchas.length ? data.captchas : [data.captcha];
			$('.ashna-captcha-box.is-math').each(function (i) {
				var $box = $(this);
				var c = list[i] || null;
				if (c && c.token) {
					populateCaptchaBox($box, c, true);
				}
			});
		}
	}

	function populateCaptchaBox($box, c, showNow) {
		if (!$box || !$box.length || !c || !c.token) {
			return;
		}
		var isText = c.type === 'text' || !!c.image;
		$box.toggleClass('is-text', isText);
		$box.find('.ashna-captcha-question').text(c.question || '');
		$box.find('.ashna-captcha-token').val(c.token);
		var $visual = $box.find('.ashna-captcha-visual');
		if ($visual.length) {
			if (c.image) {
				$visual.find('.ashna-captcha-img').attr('src', c.image);
				$visual.show();
			} else {
				$visual.find('.ashna-captcha-img').attr('src', '');
				$visual.hide();
			}
		}
		$box.find('.ashna-captcha-answer')
			.val('')
			.attr('inputmode', isText ? 'text' : 'numeric')
			.attr('dir', isText ? 'ltr' : 'rtl')
			.attr('placeholder', isText ? 'حروف و اعداد تصویر را وارد کنید...' : 'پاسخ عدد را وارد کنید...');
		if (showNow) {
			$box.addClass('is-active').show();
		}
	}

	function refreshSession() {
		if (!sessionRefresh) {
			sessionRefresh = $.ajax({
				url: P.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: { action: 'ashna_refresh_session' }
			})
				.done(function (res) {
					if (res && res.success) {
						applySessionState(res.data);
					}
				})
				.always(function () {
					sessionRefresh = null;
				});
		}
		return sessionRefresh;
	}

	function isStaleNonce(xhr) {
		if (!xhr || xhr.status !== 403) {
			return false;
		}
		var json = xhr.responseJSON;
		if (json && json.data && json.data.code === 'ashna_nonce_expired') {
			return true;
		}
		var text = String(xhr.responseText || '').trim();
		return text === '-1' || text === '0';
	}

	function ashnaRequest(data, options) {
		var deferred = $.Deferred();
		var send = function (isRetry) {
			$.ajax(
				$.extend({ url: P.ajaxUrl, type: 'POST', dataType: 'json' }, options || {}, {
					data: $.extend({}, data, { nonce: P.nonce })
				})
			)
				.done(function (res) {
					if (res && res.success && res.data) {
						applySessionState({ nonce: res.data.nonce, logged_in: res.data.logged_in });
					}
					deferred.resolve(res);
				})
				.fail(function (xhr, textStatus, errorThrown) {
					if (!isRetry && isStaleNonce(xhr)) {
						var json = xhr.responseJSON;
						if (json && json.data && json.data.nonce) {
							applySessionState(json.data);
							send(true);
						} else {
							refreshSession().always(function () {
								send(true);
							});
						}
						return;
					}
					deferred.reject(xhr, textStatus, errorThrown);
				});
		};
		send(false);
		return deferred.promise();
	}

	function initOtpWrapper($wrapper) {
		if ($wrapper.data('ashna-initialized')) {
			return;
		}
		$wrapper.data('ashna-initialized', true);

		var $stepRequest = $wrapper.find('.ashna-step-request');
		var $stepVerify = $wrapper.find('.ashna-step-verify');
		var $stepPassword = $wrapper.find('.ashna-step-password');
		var $titleEl = $wrapper.find('.ashna-otp-title').first();
		var $subtitleEl = $wrapper.find('.ashna-otp-subtitle').first();
		var $identifierInput = $wrapper.find('.ashna-identifier-input');
		var $digitBoxes = $wrapper.find('.ashna-digit-box');
		var $hiddenCode = $wrapper.find('.ashna-otp-hidden-code');
		var $alert = $wrapper.find('.ashna-otp-alert');
		var $recipientDisplay = $wrapper.find('.ashna-recipient-display');
		var $timerWrap = $wrapper.find('.ashna-timer-wrap');
		var $timerCountdown = $wrapper.find('.ashna-timer-countdown');
		var $resendBtn = $wrapper.find('.ashna-resend-btn');
		var $changeBtn = $wrapper.find('.ashna-change-identifier');
		var $newUserBox = $wrapper.find('.ashna-new-user-fields');
		var $regNameGroup = $wrapper.find('.ashna-reg-name-group');
		var $regEmailGroup = $wrapper.find('.ashna-reg-email-group');
		var $webOtpStatus = $wrapper.find('.ashna-webotp-status');
		var $identifierLabel = $stepRequest.find('.ashna-identifier-label');
		var $flagAddon = $stepRequest.find('.ashna-input-addon.is-flag');
		var $smartBanner = $stepRequest.find('.ashna-smart-route-banner');
		var $smartText = $smartBanner.find('.ashna-smart-route-text');
		var $smartRevert = $smartBanner.find('.ashna-smart-revert-btn');
		var $altRow = $stepVerify.find('.ashna-alt-delivery-row');
		var $altMessengerBtn = $altRow.find('.ashna-alt-delivery-btn[data-prefer-channel="messenger"]');
		var $altEmailBtn = $altRow.find('.ashna-alt-delivery-btn[data-prefer-channel="email"]');
		var defaultAddonHtml = $flagAddon.length ? $flagAddon.html() : '';
		var emailOverrideActive = false;
		var liveForeignHintActive = false;
		var step2HelperTimer = null;

		var otpLength = parseInt($wrapper.attr('data-otp-length'), 10) || 5;
		var redirectTo = $wrapper.attr('data-redirect') || '';
		var currentIdentifier = '';
		var resendToken = '';
		var pendingRegToken = '';
		var regInFlight = false;
		var $mathBox = $stepRequest.find('.ashna-captcha-box.is-math');

		// Single-use math captcha: every server answer may carry the next question. During an
		// attack the server can also ask for a captcha on a form that normally has none.
		// Dokan vendor sign-up (only rendered when Dokan is active).
		var $vendorBox = $stepVerify.find('.ashna-vendor-signup');
		var shopUrlEdited = false;
		var shopUrlTimer = null;
		var nameRequired = false;
		var emailRequired = false;

		function isSeller() {
			// Shown only to new users. Check the box itself: the code step may still be fading in.
			if (!$vendorBox.length || $vendorBox.css('display') === 'none') {
				return false;
			}
			var $fixed = $vendorBox.find('input[type="hidden"][name="account_type"]');
			if ($fixed.length) {
				return $fixed.val() === 'seller';
			}
			return $vendorBox.find('input[name="account_type"]:checked').val() === 'seller';
		}

		function shopSlug(v) {
			var str = String(v || '').toLowerCase();
			if (str.normalize) {
				str = str.normalize('NFKD').replace(/[\u0300-\u036f]/g, '');
			}
			return str.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 50);
		}

		function refreshVendorState() {
			var seller = isSeller();
			$vendorBox.find('.ashna-vendor-fields').toggle(seller);
			// A vendor gives first/last name in the vendor fields.
			if (seller) {
				$regNameGroup.hide();
			} else if (nameRequired !== false) {
				$regNameGroup.toggle(nameRequired !== 'disabled');
			}
			$newUserBox.toggle($regNameGroup.css('display') !== 'none' || $regEmailGroup.css('display') !== 'none');
			hasRequiredExtraFields = seller || (!seller && nameRequired === 'required') || emailRequired === 'required';
		}

		function checkShopUrl() {
			var $url = $vendorBox.find('.ashna-shopurl');
			var $status = $vendorBox.find('.ashna-shopurl-status');
			var slug = shopSlug($url.val());
			$vendorBox.find('.ashna-shopurl-slug').text(slug);
			if (!slug) {
				$status.removeClass('is-ok is-taken').text('');
				return;
			}
			ashnaRequest({ action: 'ashna_dokan_check_shopurl', shopurl: slug }).done(function (res) {
				if (!res || !res.success || shopSlug($url.val()) !== res.data.slug) {
					return;
				}
				$status
					.toggleClass('is-ok', !!res.data.available)
					.toggleClass('is-taken', !res.data.available)
					.text(res.data.available ? '✓ این آدرس آزاد است' : '✕ این آدرس قبلاً گرفته شده است');
			});
		}

		$vendorBox.on('change', 'input[name="account_type"]', refreshVendorState);
		$vendorBox.on('input', '.ashna-shopname', function () {
			if (!shopUrlEdited) {
				$vendorBox.find('.ashna-shopurl').val(shopSlug($(this).val())).trigger('ashna:slug');
			}
		});
		$vendorBox.on('input ashna:slug', '.ashna-shopurl', function (e) {
			if (e.type === 'input') {
				shopUrlEdited = $(this).val() !== '';
			}
			$vendorBox.find('.ashna-shopurl-slug').text(shopSlug($(this).val()));
			clearTimeout(shopUrlTimer);
			shopUrlTimer = setTimeout(checkShopUrl, 450);
		});

		function applyCaptcha(captcha, reveal) {
			if (!captcha || !captcha.token) {
				return;
			}
			if (!$mathBox.length) {
				var $dynamicBox = $(
					'<div class="ashna-field-group ashna-captcha-box is-math" style="display:none;">' +
						'<label class="ashna-label ashna-captcha-question"></label>' +
						'<div class="ashna-captcha-visual" style="display:none;">' +
							'<img class="ashna-captcha-img" src="" alt="تصویر کد امنیتی" />' +
							'<button type="button" class="ashna-captcha-refresh" title="دریافت تصویر جدید" aria-label="دریافت تصویر جدید">' +
								'<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>' +
							'</button>' +
						'</div>' +
						'<input type="text" inputmode="numeric" name="captcha_answer" class="ashna-input ashna-captcha-answer" placeholder="پاسخ عدد را وارد کنید..." dir="rtl" autocomplete="off" />' +
						'<input type="hidden" name="captcha_token" class="ashna-captcha-token" value="" />' +
					'</div>'
				);
				var $anchor = $stepRequest.find('.ashna-terms-row, .ashna-hp, .ashna-submit-request').first();
				if ($anchor.length) {
					$dynamicBox.insertBefore($anchor);
				} else {
					$stepRequest.append($dynamicBox);
				}
				$mathBox = $dynamicBox;
			}
			populateCaptchaBox($mathBox, captcha, false);
			if (reveal && !$mathBox.hasClass('is-active')) {
				$mathBox.addClass('is-active').slideDown(160);
			}
		}

		$stepRequest.on('click', '.ashna-captcha-refresh', function () {
			var $btn = $(this);
			if ($btn.prop('disabled')) {
				return;
			}
			$btn.prop('disabled', true).addClass('is-spinning');
			$.ajax({
				url: ashnaOtpParams.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				cache: false,
				data: { action: 'ashna_refresh_captcha' }
			})
				.done(function (res) {
					if (res && res.success && res.data && res.data.captcha) {
						populateCaptchaBox($mathBox, res.data.captcha, false);
						$mathBox.find('.ashna-captcha-answer').trigger('focus');
					}
				})
				.always(function () {
					$btn.prop('disabled', false).removeClass('is-spinning');
				});
		});
		var hasRequiredExtraFields = false;
		var timerInterval = null;

		function showAlert(message, type) {
			$alert
				.removeClass('is-error is-success is-info is-warning')
				.addClass('is-' + (type || 'info'))
				.html(message)
				.slideDown(180);
		}

		function hideAlert() {
			$alert.slideUp(150);
		}

		function showErrorAlert(res) {
			var errMsg = res && res.data && res.data.message ? res.data.message : ashnaOtpParams.i18n.networkError;
			if (res && res.data && res.data.code === 'ashna_geo_blocked') {
				var safeGeoMsg = $('<span>').text(errMsg).html();
				if (res.data.email_fallback) {
					safeGeoMsg += ' <button type="button" class="ashna-btn-link ashna-geo-email-btn">دریافت کد با ایمیل</button>';
				} else if (res.data.block_scope === 'otp_only') {
					safeGeoMsg += '<br><small>امکان ورود با رمز عبور یا دکمه‌های ورود سریع همچنان فعال است.</small>';
				}
				showAlert(safeGeoMsg, 'error');
				return;
			}
			showAlert(errMsg, 'error');
		}

		function isSmartEnabled() {
			var cfg = P && P.smartRouting;
			return !!(cfg && cfg.enabled && ($wrapper.attr('data-smart-routing') !== '0'));
		}

		function updateAddonVisual(isForeign, isEmailMode) {
			if (!$flagAddon.length) {
				return;
			}
			if (isEmailMode) {
				$flagAddon.hide().removeClass('is-intl');
				return;
			}
			$flagAddon.show();
			if (isForeign) {
				$flagAddon.addClass('is-intl').html('<span>🌐</span><strong>بین‌المللی</strong>');
			} else {
				$flagAddon.removeClass('is-intl').html(defaultAddonHtml);
			}
		}

		function showSmartBanner(message, tone, allowRevert) {
			if (!$smartBanner.length || !message) {
				return;
			}
			$smartBanner
				.removeClass('is-info is-warn')
				.addClass('is-' + (tone || 'info'))
				.removeAttr('hidden')
				.show();
			$smartText.text(message);
			$smartRevert.prop('hidden', !allowRevert).toggle(!!allowRevert);
		}

		function hideSmartBanner() {
			if ($smartBanner.length) {
				$smartBanner.attr('hidden', 'hidden').hide().removeClass('is-info is-warn');
				$smartText.text('');
				$smartRevert.prop('hidden', true).hide();
			}
		}

		function switchToEmailMode(info) {
			emailOverrideActive = true;
			liveForeignHintActive = false;
			if (timerInterval) {
				clearInterval(timerInterval);
			}
			if (step2HelperTimer) {
				clearTimeout(step2HelperTimer);
				step2HelperTimer = null;
			}
			abortWrapperWebOtp();
			hideAlert();
			$stepVerify.hide();
			$stepPassword.hide();
			$wrapper.find('.ashna-step-complete-reg').hide();
			restoreDefaultHeading();
			$wrapper.find('.ashna-step-badge').text('گام ۱ از ۲ • دریافت کد با ایمیل');

			if ($identifierLabel.length) {
				$identifierLabel.text('آدرس ایمیل');
			}
			$identifierInput
				.attr('type', 'email')
				.attr('inputmode', 'email')
				.attr('placeholder', 'مثلاً: name@example.com');
			var curVal = $.trim($identifierInput.val());
			if (curVal.indexOf('@') === -1) {
				$identifierInput.val('');
			}
			updateAddonVisual(false, true);

			var reason = (info && info.reason) ? String(info.reason) : '';
			var isFailWarn = reason.indexOf('sms') !== -1 || reason.indexOf('fail') !== -1;
			var msg = (info && info.message) ? info.message : 'لطفاً آدرس ایمیل خود را برای دریافت کد تایید وارد کنید.';
			showSmartBanner(msg, isFailWarn ? 'warn' : 'info', true);
			$stepRequest.fadeIn(180);
			setTimeout(function () {
				$identifierInput.trigger('focus');
			}, 200);
		}

		function revertToDefaultMode() {
			emailOverrideActive = false;
			liveForeignHintActive = false;
			hideSmartBanner();
			hideAlert();
			$wrapper.find('.ashna-step-badge').text('گام ۱ از ۲ • احراز هویت سریع');
			if ($identifierLabel.length && $identifierLabel.attr('data-default-label')) {
				$identifierLabel.text($identifierLabel.attr('data-default-label'));
			}
			$identifierInput
				.attr('type', $identifierInput.attr('data-default-type') || 'text')
				.attr('inputmode', $identifierInput.attr('data-default-inputmode') || 'text')
				.attr('placeholder', $identifierInput.attr('data-default-placeholder') || '')
				.val('');
			updateAddonVisual(false, false);
			$identifierInput.trigger('focus');
		}

		function scheduleStep2AltHelper(altChannels, cooldownSec) {
			if (step2HelperTimer) {
				clearTimeout(step2HelperTimer);
				step2HelperTimer = null;
			}
			if (!$altRow.length) {
				return;
			}
			var hasMessenger = !!(altChannels && altChannels.messenger);
			var hasEmail = !!(altChannels && altChannels.email);
			$altMessengerBtn.prop('hidden', !hasMessenger).toggle(hasMessenger);
			$altEmailBtn.prop('hidden', !hasEmail).toggle(hasEmail);
			$altRow.attr('hidden', 'hidden').hide();
			if (!hasMessenger && !hasEmail) {
				return;
			}
			var cfg = (P && P.smartRouting) ? P.smartRouting : {};
			var helperSec = parseInt(cfg.step2HelperSec, 10);
			if (isNaN(helperSec) || helperSec < 0) {
				helperSec = 25;
			}
			var delayMs = Math.min(helperSec, Math.max(1, parseInt(cooldownSec, 10) || 60)) * 1000;
			if (delayMs <= 0) {
				$altRow.removeAttr('hidden').show();
				return;
			}
			step2HelperTimer = setTimeout(function () {
				if ($stepVerify.is(':visible')) {
					$altRow.removeAttr('hidden').hide().slideDown(180);
				}
			}, delayMs);
		}

		function setLoading($btn, isLoading) {
			$btn.prop('disabled', isLoading);
			if (isLoading) {
				$btn.find('.ashna-spinner').show();
			} else {
				$btn.find('.ashna-spinner').hide();
			}
		}

		function startCountdown(seconds) {
			if (timerInterval) {
				clearInterval(timerInterval);
			}
			var totalSecs = Math.max(1, parseInt(seconds, 10) || 60);
			var remaining = totalSecs;
			var $progressFill = $timerWrap.find('.ashna-timer-progress-fill');
			var $ringFg = $timerWrap.find('.ashna-ring-fg');
			var circumference = 56.55;

			$resendBtn.hide();
			$timerWrap.show();
			$timerCountdown.text(formatCountdown(remaining));
			if ($progressFill.length) {
				$progressFill.css('width', '100%');
			}
			if ($ringFg.length) {
				$ringFg.css('stroke-dashoffset', '0');
			}

			timerInterval = setInterval(function () {
				remaining--;
				if (remaining <= 0) {
					clearInterval(timerInterval);
					abortWrapperWebOtp();
					$timerWrap.hide();
					$resendBtn.fadeIn(150);
				} else {
					$timerCountdown.text(formatCountdown(remaining));
					var ratio = Math.max(0, Math.min(1, remaining / totalSecs));
					if ($progressFill.length) {
						$progressFill.css('width', Math.round(ratio * 100) + '%');
					}
					if ($ringFg.length) {
						$ringFg.css('stroke-dashoffset', String((1 - ratio) * circumference));
					}
				}
			}, 1000);
		}

		function syncDigitsToHidden() {
			var code = '';
			$digitBoxes.each(function () {
				var v = toEnglishDigits($(this).val());
				$(this).toggleClass('is-filled', v.length > 0);
				code += v;
			});
			$hiddenCode.val(code);
			return code;
		}

		function clearDigits() {
			$digitBoxes.val('').removeClass('is-filled');
			$hiddenCode.val('');
		}

		function setWebOtpStatus(mode, text) {
			if (!$webOtpStatus.length) {
				return;
			}
			if (mode === 'hidden') {
				$webOtpStatus.removeClass('is-filled').attr('hidden', 'hidden').find('.ashna-webotp-text').text('');
				return;
			}
			$webOtpStatus.toggleClass('is-filled', mode === 'filled').removeAttr('hidden').find('.ashna-webotp-text').text(text || '');
		}

		function abortWrapperWebOtp() {
			abortActiveWebOtp();
			setWebOtpStatus('hidden');
		}

		function getFirstMissingRequiredField() {
			if (nameRequired === 'required' && $regNameGroup.is(':visible')) {
				var $nameInp = $regNameGroup.find('input');
				if ($nameInp.length && !$.trim($nameInp.val())) {
					return $nameInp;
				}
			}
			if (emailRequired === 'required' && $regEmailGroup.is(':visible')) {
				var $emailInp = $regEmailGroup.find('input');
				if ($emailInp.length && !$.trim($emailInp.val())) {
					return $emailInp;
				}
			}
			return null;
		}

		function maybeAutoSubmitAfterCode(fromWebOtp) {
			var fullCode = syncDigitsToHidden();
			if (fullCode.length < otpLength) {
				return;
			}
			if (fromWebOtp) {
				var filledLabel = (P.i18n && P.i18n.webOtpFilled) || 'کد تایید به‌صورت خودکار دریافت و وارد شد ✓';
				setWebOtpStatus('filled', filledLabel);
			}
			var $missing = getFirstMissingRequiredField();
			if ($missing) {
				if (fromWebOtp && P.i18n && P.i18n.webOtpNeedFields) {
					showAlert(P.i18n.webOtpNeedFields, 'info');
				}
				$missing.trigger('focus');
				return;
			}
			if ($wrapper.attr('data-auto-submit') !== '0') {
				$stepVerify.trigger('submit');
			}
		}

		function distributeDigits(startIdx, rawDigits, fromWebOtp) {
			var clean = toEnglishDigits(rawDigits).replace(/[^0-9]/g, '');
			if (!clean) {
				return '';
			}
			var pos = Math.max(0, parseInt(startIdx, 10) || 0);
			var lastFilled = pos;
			for (var i = 0; i < clean.length && pos + i < otpLength; i++) {
				$digitBoxes.eq(pos + i).val(clean.charAt(i));
				lastFilled = pos + i;
			}
			var fullCode = syncDigitsToHidden();
			if (lastFilled < otpLength - 1) {
				$digitBoxes.eq(lastFilled + 1).trigger('focus');
			} else {
				$digitBoxes.eq(otpLength - 1).trigger('focus');
			}
			if (fullCode.length === otpLength) {
				maybeAutoSubmitAfterCode(!!fromWebOtp);
			}
			return fullCode;
		}

		$identifierInput.on('input', function () {
			var converted = toEnglishDigits($(this).val());
			if (!emailOverrideActive && $wrapper.hasClass('ashna-addon-ir_flag')) {
				converted = normalizeIrFlagInput(converted);
			}
			if (converted !== $(this).val()) {
				$(this).val(converted);
			}
			if (!emailOverrideActive) {
				var foreignNow = isTruthy(P.allowInternational) && isForeignTypingInProgress(converted);
				updateAddonVisual(foreignNow, false);
				if (foreignNow && isSmartEnabled() && isForeignPrefix(converted)) {
					var cfg = P.smartRouting || {};
					var fMode = cfg.foreignMode || 'auto_intl_then_email';
					if (fMode === 'switch_email') {
						liveForeignHintActive = true;
						showSmartBanner('شماره غیرایرانی تشخیص داده شد؛ با تایید این مرحله، فرم به ورود با ایمیل تغییر می‌یابد.', 'info', false);
					} else if ((fMode === 'auto_intl_then_email' || fMode === 'intl_messenger') && cfg.intlMessengerReady) {
						liveForeignHintActive = true;
						showSmartBanner('شماره غیرایرانی تشخیص داده شد؛ کد تایید از طریق تلگرام یا واتساپ ارسال می‌شود.', 'info', false);
					} else if (fMode === 'auto_intl_then_email') {
						liveForeignHintActive = true;
						showSmartBanner('شماره غیرایرانی است و پیام‌رسان بین‌المللی آماده نیست؛ پس از ثبت به ورود با ایمیل هدایت می‌شوید.', 'info', false);
					}
				} else if (liveForeignHintActive) {
					liveForeignHintActive = false;
					hideSmartBanner();
				}
			}
		});

		$smartRevert.on('click', function () {
			revertToDefaultMode();
		});

		$digitBoxes.on('input', function () {
			var $this = $(this);
			var idx = parseInt($this.attr('data-index'), 10) || 0;
			var val = toEnglishDigits($this.val()).replace(/[^0-9]/g, '');

			// Safari/iOS autocomplete="one-time-code" or Android Gboard injects the full code into box 0.
			if (val.length > 1) {
				distributeDigits(idx, val, false);
				return;
			}

			$this.val(val);
			var fullCode = syncDigitsToHidden();
			if (val && idx < otpLength - 1) {
				$digitBoxes.eq(idx + 1).trigger('focus').trigger('select');
			}
			if (fullCode.length === otpLength) {
				maybeAutoSubmitAfterCode(false);
			}
		});

		$digitBoxes.on('keydown', function (e) {
			var $this = $(this);
			var idx = parseInt($this.attr('data-index'), 10);

			if (e.key === 'Backspace' && !$this.val() && idx > 0) {
				$digitBoxes.eq(idx - 1).val('').trigger('focus');
				syncDigitsToHidden();
			} else if (e.key === 'ArrowLeft' && idx > 0) {
				$digitBoxes.eq(idx - 1).trigger('focus');
			} else if (e.key === 'ArrowRight' && idx < otpLength - 1) {
				$digitBoxes.eq(idx + 1).trigger('focus');
			}
		});

		$digitBoxes.on('paste', function (e) {
			var clipboardData = (e.originalEvent || e).clipboardData;
			if (!clipboardData) {
				return;
			}
			var pasted = toEnglishDigits(clipboardData.getData('text')).replace(/[^0-9]/g, '');
			if (pasted.length > 1) {
				e.preventDefault();
				var idx = parseInt($(this).attr('data-index'), 10) || 0;
				distributeDigits(idx >= 0 && idx + pasted.length <= otpLength ? idx : 0, pasted, false);
			}
		});

		function canUseWebOTP() {
			if (typeof P.webOtpEnabled !== 'undefined' && !isTruthy(P.webOtpEnabled)) {
				return false;
			}
			var host = String((window.location && window.location.hostname) || '').toLowerCase();
			var secureOk = window.isSecureContext || host === 'localhost' || host === '127.0.0.1';
			return Boolean(
				secureOk &&
				'OTPCredential' in window &&
				navigator.credentials &&
				typeof navigator.credentials.get === 'function'
			);
		}

		function listenForWebOTP() {
			abortWrapperWebOtp();
			if (!canUseWebOTP()) {
				return;
			}
			var ac = typeof window.AbortController === 'function' ? new window.AbortController() : null;
			if (ac) {
				activeWebOtpAbortCtrl = ac;
			}
			setWebOtpStatus('waiting', (P.i18n && P.i18n.webOtpWaiting) || 'در انتظار دریافت خودکار کد پیامکی روی این گوشی...');

			navigator.credentials
				.get({
					otp: { transport: ['sms'] },
					signal: ac ? ac.signal : undefined
				})
				.then(function (otp) {
					if (ac && activeWebOtpAbortCtrl === ac) {
						activeWebOtpAbortCtrl = null;
					}
					if (otp && otp.code && $stepVerify.is(':visible')) {
						distributeDigits(0, otp.code, true);
					} else {
						setWebOtpStatus('hidden');
					}
				})
				.catch(function () {
					if (ac && activeWebOtpAbortCtrl === ac) {
						activeWebOtpAbortCtrl = null;
					}
					setWebOtpStatus('hidden');
				});
		}

		// Step 1: Request OTP
		function requestOtp(identifier, extraOpts) {
			abortWrapperWebOtp();
			var $submitBtn = $stepRequest.find('.ashna-submit-request');
			hideAlert();
			setLoading($submitBtn, true);

			var payload = {
				action: 'ashna_request_otp',
				identifier: identifier,
				ashna_website: $stepRequest.find('.ashna-hp-input').val() || ''
			};
			if (extraOpts && extraOpts.is_resend) {
				payload.is_resend = 1;
			}
			if (extraOpts && extraOpts.prefer_channel) {
				payload.prefer_channel = extraOpts.prefer_channel;
			}
			if (resendToken && identifier === currentIdentifier) {
				payload.resend_token = resendToken;
			}

			var $arcaptchaTok = $stepRequest.find('[name="arcaptcha-token"]');
			var $turnstileTok = $stepRequest.find('[name="cf-turnstile-response"]');

			if ($mathBox.hasClass('is-active')) {
				payload.captcha_answer = toEnglishDigits($mathBox.find('.ashna-captcha-answer').val());
				payload.captcha_token = $mathBox.find('.ashna-captcha-token').val();
			} else if ($arcaptchaTok.length) {
				payload.captcha_token = $arcaptchaTok.val();
			} else if ($turnstileTok.length) {
				payload.captcha_token = $turnstileTok.val();
			}

			if (
				typeof ashnaOtpParams !== 'undefined' &&
				ashnaOtpParams.captchaType === 'recaptcha_v3' &&
				ashnaOtpParams.captchaSiteKey &&
				typeof window.grecaptcha !== 'undefined' &&
				typeof window.grecaptcha.execute === 'function'
			) {
				window.grecaptcha.ready(function () {
					window.grecaptcha
						.execute(ashnaOtpParams.captchaSiteKey, { action: 'ashna_otp_request' })
						.then(function (token) {
							payload.captcha_token = token;
							dispatchOtpRequest(payload, $submitBtn);
						})
						.catch(function () {
							dispatchOtpRequest(payload, $submitBtn);
						});
				});
				return;
			}

			dispatchOtpRequest(payload, $submitBtn);
		}

		function dispatchOtpRequest(payload, $submitBtn) {
			// Progressive status: the visitor sees what is happening instead of a frozen
			// button, including when the server is switching to a backup gateway.
			var i18n = ashnaOtpParams.i18n || {};
			var hintTimers = [];
			if (i18n.slowSending) {
				hintTimers.push(setTimeout(function () {
					showAlert(i18n.slowSending, 'info');
				}, parseInt(ashnaOtpParams.slowHintMs, 10) || 2500));
			}
			if (ashnaOtpParams.hasFallback && i18n.failoverSending) {
				hintTimers.push(setTimeout(function () {
					showAlert(i18n.failoverSending, 'info');
				}, parseInt(ashnaOtpParams.failoverHintMs, 10) || 5500));
			}

			ashnaRequest(payload, { timeout: parseInt(ashnaOtpParams.sendTimeoutMs, 10) || 30000 })
				.done(function (res) {
					if (res && res.data && res.data.new_captcha) {
						applyCaptcha(res.data.new_captcha, !res.success);
					}
					if (res && res.success) {
						if (res.data && res.data.smart_switch) {
							switchToEmailMode(res.data.smart_switch);
							return;
						}
						currentIdentifier = res.data.identifier;
						resendToken = res.data.resend_token || '';
						$recipientDisplay.text(res.data.masked || currentIdentifier);
						$stepRequest.hide();
						$stepPassword.hide();

						// Configure extra registration fields if user is new
						hasRequiredExtraFields = false;
						$regNameGroup.hide();
						$regEmailGroup.hide();
						$newUserBox.hide();

						nameRequired = res.data.is_new_user ? res.data.require_name || 'disabled' : false;
						emailRequired = res.data.is_new_user ? res.data.require_email || 'disabled' : false;
						if ($vendorBox.length) {
							$vendorBox.toggle(!!res.data.is_new_user);
							$vendorBox.find('.ashna-vendor-phone-group').toggle(res.data.type === 'email');
						}
						var $vendorExisting = $stepVerify.find('.ashna-vendor-existing-notice');
						if ($vendorExisting.length) {
							$vendorExisting.toggle(!res.data.is_new_user);
						}

						if (res.data.is_new_user) {
							var showBox = false;
							if (res.data.require_name && res.data.require_name !== 'disabled') {
								showBox = true;
								$regNameGroup.show();
								$regNameGroup.find('.ashna-req-badge').text(res.data.require_name === 'required' ? '(الزامی)' : '(اختیاری)');
								if (res.data.require_name === 'required') {
									hasRequiredExtraFields = true;
								}
							}
							if (res.data.require_email && res.data.require_email !== 'disabled') {
								showBox = true;
								$regEmailGroup.show();
								$regEmailGroup.find('.ashna-req-badge').text(res.data.require_email === 'required' ? '(الزامی)' : '(اختیاری)');
								if (res.data.require_email === 'required') {
									hasRequiredExtraFields = true;
								}
							}
							if (showBox) {
								$newUserBox.show();
							}
						}
						if ($vendorBox.length) {
							refreshVendorState();
						}

						$stepVerify.fadeIn(200);
						$wrapper.find('.ashna-step-badge').text('گام ۲ از ۲ • تایید کد یکبارمصرف');
						clearDigits();

						var msg = res.data.message;
						var alertTone = res.data.delivery_uncertain ? 'warning' : 'success';
						if (res.data.smart_routed && res.data.smart_routed.warning) {
							var warnSafe = $('<span>').text(res.data.smart_routed.warning).html();
							msg = '<strong>' + warnSafe + '</strong><br>' + msg;
							alertTone = res.data.delivery_uncertain || String(res.data.smart_routed.reason || '').indexOf('fail') !== -1 ? 'warning' : 'info';
						}
						if (res.data.debug_code) {
							msg += '<br><strong>کد آزمایشی (Sandbox): <code dir="ltr">' + res.data.debug_code + '</code></strong>';
						}
						if (res.data.cooldown_escalated) {
							msg += '<br><small class="ashna-backoff-hint">به‌علت درخواست‌های پیاپی، زمان انتظار تا ارسال مجدد بعدی افزایش یافته است.</small>';
						}
						showAlert(msg, alertTone);
						var cdSecs = res.data.cooldown || 60;
						startCountdown(cdSecs);
						scheduleStep2AltHelper(res.data.alt_channels || null, cdSecs);
						setTimeout(function () {
							if (hasRequiredExtraFields && $regNameGroup.is(':visible')) {
								$regNameGroup.find('input').trigger('focus');
							} else {
								$digitBoxes.eq(0).trigger('focus');
							}
						}, 220);
						if (res.data.webotp_eligible !== false && res.data.type !== 'email') {
							listenForWebOTP();
						} else {
							abortWrapperWebOtp();
						}
					} else {
						// A captcha is now needed while the visitor is on the code step (e.g. a resend
						// from a new network): bring the first step back with the question.
						if (res && res.data && res.data.new_captcha && !$stepRequest.is(':visible')) {
							$stepVerify.hide();
							$stepPassword.hide();
							$identifierInput.val(currentIdentifier);
							$stepRequest.fadeIn(180);
						}
						if (window.arcaptcha && typeof window.arcaptcha.reset === 'function') {
							try {
								window.arcaptcha.reset();
							} catch (e) {}
						}
						if (window.turnstile && typeof window.turnstile.reset === 'function') {
							try {
								window.turnstile.reset();
							} catch (e) {}
						}
						showErrorAlert(res);
					}
				})
				.fail(function (xhr, textStatus) {
					showAlert(textStatus === 'timeout' && i18n.sendTimeout ? i18n.sendTimeout : i18n.networkError, 'error');
				})
				.always(function () {
					for (var t = 0; t < hintTimers.length; t++) {
						clearTimeout(hintTimers[t]);
					}
					setLoading($submitBtn, false);
				});
		}

		$stepRequest.on('submit', function (e) {
			e.preventDefault();
			var val = toEnglishDigits($identifierInput.val()).trim();
			if (!emailOverrideActive && $wrapper.hasClass('ashna-addon-ir_flag')) {
				val = normalizeIrFlagInput(val);
			}
			if (!val) {
				showAlert(emailOverrideActive ? 'لطفاً آدرس ایمیل خود را وارد کنید.' : 'لطفاً شماره موبایل یا ایمیل خود را وارد کنید.', 'error');
				$identifierInput.trigger('focus');
				return;
			}
			requestOtp(val);
		});

		$changeBtn.on('click', function () {
			if (timerInterval) {
				clearInterval(timerInterval);
			}
			if (step2HelperTimer) {
				clearTimeout(step2HelperTimer);
				step2HelperTimer = null;
			}
			abortWrapperWebOtp();
			hideAlert();
			if ($altRow.length) {
				$altRow.attr('hidden', 'hidden').hide();
			}
			$stepVerify.hide();
			$stepPassword.hide();
			$wrapper.find('.ashna-step-complete-reg').hide();
			restoreDefaultHeading();
			$wrapper.find('.ashna-step-badge').text(emailOverrideActive ? 'گام ۱ از ۲ • دریافت کد با ایمیل' : 'گام ۱ از ۲ • احراز هویت سریع');
			$stepRequest.fadeIn(180);
			$identifierInput.trigger('focus').trigger('select');
		});

		$resendBtn.on('click', function () {
			if (currentIdentifier) {
				requestOtp(currentIdentifier, { is_resend: 1 });
			}
		});

		$stepVerify.on('click', '.ashna-alt-delivery-btn', function () {
			var prefer = $(this).attr('data-prefer-channel') || '';
			if (!currentIdentifier || !prefer) {
				return;
			}
			requestOtp(currentIdentifier, { is_resend: 1, prefer_channel: prefer });
		});

		function escHtml(str) {
			return $('<span>').text(str == null ? '' : String(str)).html();
		}

		function restoreDefaultHeading() {
			if ($titleEl.length && $titleEl.attr('data-default-title')) {
				$titleEl.text($titleEl.attr('data-default-title'));
			}
			if ($subtitleEl.length && $subtitleEl.attr('data-default-subtitle')) {
				$subtitleEl.text($subtitleEl.attr('data-default-subtitle'));
			}
		}

		function syncJalaliPicker($picker) {
			if (!$picker || !$picker.length) {
				return '';
			}
			var hiddenVal = $.trim(String($picker.find('.ashna-jalali-value').val() || ''));
			if (hiddenVal) {
				return hiddenVal;
			}
			var y = $picker.find('.ashna-jalali-year').val() || '';
			var m = $picker.find('.ashna-jalali-month').val() || '';
			var d = $picker.find('.ashna-jalali-day').val() || '';
			var val = y && m && d ? y + '/' + m + '/' + d : '';
			$picker.find('.ashna-jalali-value').val(val);
			return val;
		}

		function buildRegFieldHtml(field, idPrefix) {
			var metaKey = String(field.meta_key || '');
			var type = String(field.type || 'text');
			var width = field.width === 'half' ? 'half' : 'full';
			var isReq = field.requirement === 'required';
			var fieldId = idPrefix + metaKey;
			var nameAttr = 'reg_fields[' + metaKey + ']';
			var ph = field.placeholder ? String(field.placeholder) : '';
			var desc = field.description ? String(field.description) : '';
			var maxLen = parseInt(field.max_len, 10) || 200;
			var reqAttr = isReq ? ' required' : '';
			var reqBadge = isReq ? '(الزامی)' : '(اختیاری)';
			var html = '<div class="ashna-field-group ashna-reg-field is-width-' + escHtml(width) + ' is-type-' + escHtml(type) + '" data-meta-key="' + escHtml(metaKey) + '" data-field-type="' + escHtml(type) + '" data-required="' + (isReq ? '1' : '0') + '">';

			if (type !== 'checkbox') {
				var forAttr = type !== 'radio' && type !== 'jalali_date' ? ' for="' + escHtml(fieldId) + '"' : '';
				html += '<label class="ashna-label"' + forAttr + '>' + escHtml(field.label || metaKey) + ' <span class="ashna-req-badge">' + reqBadge + '</span></label>';
			}

			if (type === 'textarea') {
				html += '<textarea id="' + escHtml(fieldId) + '" name="' + escHtml(nameAttr) + '" class="ashna-input ashna-textarea" rows="3" maxlength="' + escHtml(maxLen) + '" placeholder="' + escHtml(ph) + '" dir="rtl"' + reqAttr + '></textarea>';
			} else if (type === 'select') {
				html += '<select id="' + escHtml(fieldId) + '" name="' + escHtml(nameAttr) + '" class="ashna-input ashna-select" dir="rtl"' + reqAttr + '>';
				html += '<option value="">' + escHtml(ph || 'انتخاب کنید...') + '</option>';
				if ($.isArray(field.options)) {
					for (var i = 0; i < field.options.length; i++) {
						var opt = field.options[i] || {};
						var ov = opt.value != null ? String(opt.value) : '';
						var ol = opt.label != null ? String(opt.label) : ov;
						html += '<option value="' + escHtml(ov) + '">' + escHtml(ol) + '</option>';
					}
				}
				html += '</select>';
			} else if (type === 'radio') {
				html += '<div class="ashna-reg-radio-group" role="radiogroup">';
				if ($.isArray(field.options)) {
					for (var r = 0; r < field.options.length; r++) {
						var ropt = field.options[r] || {};
						var rv = ropt.value != null ? String(ropt.value) : '';
						var rl = ropt.label != null ? String(ropt.label) : rv;
						var rid = fieldId + '-' + r;
						html += '<label class="ashna-reg-radio-item" for="' + escHtml(rid) + '"><input type="radio" id="' + escHtml(rid) + '" name="' + escHtml(nameAttr) + '" value="' + escHtml(rv) + '" /><span>' + escHtml(rl) + '</span></label>';
					}
				}
				html += '</div>';
			} else if (type === 'checkbox') {
				html += '<input type="hidden" name="' + escHtml(nameAttr) + '" value="0" />';
				html += '<label class="ashna-reg-checkbox" for="' + escHtml(fieldId) + '"><input type="checkbox" id="' + escHtml(fieldId) + '" name="' + escHtml(nameAttr) + '" value="1" /><span>' + escHtml(field.label || metaKey) + ' <span class="ashna-req-badge">' + reqBadge + '</span></span></label>';
			} else if (type === 'jalali_date') {
				var maxY = parseInt(field.jalali_max_year, 10) || 1405;
				html += '<div class="ashna-jalali-picker" data-jalali-picker="1" data-min-year="1300" data-max-year="' + escHtml(maxY) + '" dir="rtl">';
				html += '<input type="hidden" id="' + escHtml(fieldId) + '" name="' + escHtml(nameAttr) + '" value="" class="ashna-jalali-value" />';
				html += '<button type="button" class="ashna-input ashna-jalali-trigger" aria-haspopup="dialog" aria-expanded="false">';
				html += '<span class="ashna-jalali-trigger-text">انتخاب تاریخ</span>';
				html += '<span class="ashna-jalali-trigger-icon" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="3"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></span>';
				html += '</button></div>';
			} else {
				var hType = 'text';
				var iMode = 'text';
				var dir = 'rtl';
				var aMax = maxLen;
				if (type === 'national_code') {
					iMode = 'numeric';
					dir = 'ltr';
					aMax = 10;
				} else if (type === 'number') {
					iMode = 'decimal';
					dir = 'ltr';
				} else if (type === 'tel') {
					hType = 'tel';
					iMode = 'tel';
					dir = 'ltr';
				} else if (type === 'email') {
					hType = 'email';
					iMode = 'email';
					dir = 'ltr';
				}
				html += '<input type="' + hType + '" inputmode="' + iMode + '" id="' + escHtml(fieldId) + '" name="' + escHtml(nameAttr) + '" value="" class="ashna-input" placeholder="' + escHtml(ph) + '" maxlength="' + escHtml(aMax) + '" dir="' + dir + '"' + reqAttr + ' />';
			}

			if (desc) {
				html += '<small class="ashna-field-desc">' + escHtml(desc) + '</small>';
			}
			html += '</div>';
			return html;
		}

		function ensureStepCompleteReg(data) {
			var $stepReg = $wrapper.find('.ashna-step-complete-reg');
			if (!$stepReg.length) {
				var $card = $wrapper.find('.ashna-otp-card').first();
				$stepReg = $(
					'<form class="ashna-otp-form ashna-step-complete-reg" style="display:none;" novalidate>' +
						'<div class="ashna-reg-fields-grid"></div>' +
						'<button type="submit" class="ashna-btn ashna-btn-primary ashna-submit-complete-reg"><span class="ashna-btn-text"></span><span class="ashna-spinner" style="display:none;"></span></button>' +
						'<div class="ashna-alt-action ashna-skip-complete-reg-wrap" style="margin-top:12px;display:none;"><button type="button" class="ashna-btn-link ashna-skip-complete-reg">تکمیل بعداً و ورود به سایت &larr;</button></div>' +
					'</form>'
				);
				var $enroll = $card.find('.ashna-step-passkey-enroll').first();
				if ($enroll.length) {
					$stepReg.insertBefore($enroll);
				} else {
					$card.append($stepReg);
				}
			}

			if ($.isArray(data.fields) && data.fields.length) {
				var idPrefix = 'ashna-rf-' + Math.random().toString(36).slice(2, 7) + '-';
				var gridHtml = '';
				for (var i = 0; i < data.fields.length; i++) {
					gridHtml += buildRegFieldHtml(data.fields[i], idPrefix);
				}
				$stepReg.find('.ashna-reg-fields-grid').html(gridHtml);
			}

			if (data.btn_text) {
				$stepReg.find('.ashna-submit-complete-reg .ashna-btn-text').text(data.btn_text);
			}
			$stepReg.find('.ashna-skip-complete-reg-wrap').toggle(!!data.can_skip);
			return $stepReg;
		}

		function enterStepCompleteReg(data) {
			if (timerInterval) {
				clearInterval(timerInterval);
			}
			if (step2HelperTimer) {
				clearTimeout(step2HelperTimer);
				step2HelperTimer = null;
			}
			abortWrapperWebOtp();
			pendingRegToken = data.reg_token || '';
			var $stepReg = ensureStepCompleteReg(data);

			if (data.title && $titleEl.length) {
				$titleEl.text(data.title);
			}
			if (data.subtitle && $subtitleEl.length) {
				$subtitleEl.text(data.subtitle);
			}
			$wrapper.find('.ashna-step-badge').text('گام ۳ از ۳ • تکمیل اطلاعات ثبت‌نام');

			$stepRequest.hide();
			$stepVerify.hide();
			$stepPassword.hide();
			showAlert(data.message || 'کد تایید شد! لطفاً اطلاعات زیر را تکمیل کنید.', 'success');
			$stepReg.fadeIn(200);
			setTimeout(function () {
				$stepReg.find('input:not([type="hidden"]), select, textarea').first().trigger('focus');
			}, 220);
		}

		function finishPostAuth(res, $btn) {
			if (res.data && res.data.inline_checkout) {
				showAlert(res.data.message, 'success');
				setLoading($btn, false);
				completeInlineCheckoutLogin(res.data, $wrapper);
				return;
			}
			verifyInFlight = true;
			regInFlight = true;
			showAlert(res.data.message, 'success');
			var finalUrl = res.data.redirect_to || window.location.href;
			var $enrollStep = $wrapper.find('.ashna-step-passkey-enroll');
			var shouldPromptPasskey =
				$wrapper.attr('data-passkey-prompt') === '1' &&
				isWebAuthnSupported() &&
				$enrollStep.length > 0 &&
				window.localStorage.getItem('ashna_pk_enrolled') !== '1';

			if (shouldPromptPasskey) {
				$stepVerify.hide();
				$wrapper.find('.ashna-step-complete-reg').hide();
				$enrollStep.attr('data-final-url', finalUrl).fadeIn(200);
				setLoading($btn, false);
			} else {
				setTimeout(function () {
					if (res.data.redirect_to) {
						window.location.href = res.data.redirect_to;
					} else {
						window.location.reload();
					}
				}, 600);
			}
		}

		// Step 2: Verify OTP
		var verifyInFlight = false; // One check at a time: fast typing must not fire extra (wrong) attempts.
		$stepVerify.on('submit', function (e) {
			e.preventDefault();
			if (verifyInFlight) {
				return;
			}
			var code = syncDigitsToHidden();
			if (code.length < otpLength) {
				showAlert('لطفاً کد تایید را به صورت کامل وارد کنید.', 'error');
				return;
			}
			abortWrapperWebOtp();

			var $verifyBtn = $stepVerify.find('.ashna-submit-verify');
			hideAlert();
			setLoading($verifyBtn, true);

			var verifyPayload = {
				action: 'ashna_verify_otp',
				identifier: currentIdentifier,
				code: code,
				full_name: $stepVerify.find('.ashna-reg-fullname').val() || '',
				user_email: $stepVerify.find('.ashna-reg-email').val() || '',
				redirect_to: redirectTo,
				context: $wrapper.attr('data-context') || ''
			};
			if (isSeller()) {
				verifyPayload.account_type = 'seller';
				$vendorBox.find('.ashna-vendor-fields input, input[name="vendor_form_nonce"]').each(function () {
					verifyPayload[this.name] = toEnglishDigits($(this).val());
				});
			}

			verifyInFlight = true;
			ashnaRequest(verifyPayload)
				.always(function () {
					verifyInFlight = false;
				})
				.done(function (res) {
					if (res && res.success) {
						if (res.data && res.data.needs_reg_completion && res.data.reg_token) {
							setLoading($verifyBtn, false);
							enterStepCompleteReg(res.data);
							return;
						}
						finishPostAuth(res, $verifyBtn);
					} else {
						showErrorAlert(res);
						setLoading($verifyBtn, false);
						if (res && res.data && res.data.field) {
							$stepVerify.find('[name="' + res.data.field + '"]').trigger('focus');
							return;
						}
						// Empty the boxes for the next try: left-over digits would make every key of the
						// corrected code auto-submit another (wrong) attempt and could lock the user out.
						var resetDigits = function () {
							clearDigits();
							$digitBoxes.eq(0).trigger('focus');
						};
						if ($wrapper.attr('data-error-shake') !== '0') {
							var $digitsWrap = $stepVerify.find('.ashna-otp-digits');
							$digitsWrap.addClass('ashna-shake');
							setTimeout(function () {
								$digitsWrap.removeClass('ashna-shake');
								resetDigits();
							}, 480);
						} else {
							resetDigits();
						}
					}
				})
				.fail(function () {
					showAlert(ashnaOtpParams.i18n.networkError, 'error');
					setLoading($verifyBtn, false);
				});
		});

		// Step 3: Post-OTP Custom Registration Fields Handlers
		function submitCompleteReg(isSkip) {
			var $stepReg = $wrapper.find('.ashna-step-complete-reg');
			if (regInFlight || !pendingRegToken || !$stepReg.length) {
				return;
			}
			var $btn = $stepReg.find('.ashna-submit-complete-reg');
			hideAlert();
			$stepReg.find('.ashna-reg-field').removeClass('has-error');

			$stepReg.find('[data-jalali-picker="1"]').each(function () {
				syncJalaliPicker($(this));
			});

			var payload = {
				action: 'ashna_complete_registration',
				reg_token: pendingRegToken,
				skip: isSkip ? 1 : 0,
				redirect_to: redirectTo,
				context: $wrapper.attr('data-context') || ''
			};

			$stepReg.find('.ashna-reg-field').each(function () {
				var $f = $(this);
				var metaKey = $f.attr('data-meta-key');
				var fType = $f.attr('data-field-type');
				if (!metaKey) {
					return;
				}
				var val = '';
				if (fType === 'checkbox') {
					val = $f.find('input[type="checkbox"]').is(':checked') ? '1' : '0';
				} else if (fType === 'radio') {
					val = $f.find('input[type="radio"]:checked').val() || '';
				} else if (fType === 'jalali_date') {
					val = $f.find('.ashna-jalali-value').val() || '';
				} else {
					val = $f.find('input, select, textarea').first().val() || '';
					if (fType === 'national_code' || fType === 'number' || fType === 'tel') {
						val = toEnglishDigits(val);
					}
				}
				payload['reg_fields[' + metaKey + ']'] = val;
			});

			setLoading($btn, true);
			regInFlight = true;

			ashnaRequest(payload)
				.always(function () {
					regInFlight = false;
				})
				.done(function (res) {
					if (res && res.success) {
						pendingRegToken = '';
						finishPostAuth(res, $btn);
					} else {
						setLoading($btn, false);
						showErrorAlert(res);
						if (res && res.data && res.data.code === 'ashna_reg_token_expired') {
							pendingRegToken = '';
							$stepReg.hide();
							restoreDefaultHeading();
							$wrapper.find('.ashna-step-badge').text(emailOverrideActive ? 'گام ۱ از ۲ • دریافت کد با ایمیل' : 'گام ۱ از ۲ • احراز هویت سریع');
							$stepRequest.fadeIn(180);
							return;
						}
						if (res && res.data && res.data.field) {
							var $errField = $stepReg.find('.ashna-reg-field[data-meta-key="' + res.data.field + '"]');
							$errField.addClass('has-error');
							$errField.find('input:not([type="hidden"]), select, textarea, button.ashna-jalali-trigger').first().trigger('focus');
						}
					}
				})
				.fail(function () {
					setLoading($btn, false);
					showAlert(ashnaOtpParams.i18n.networkError, 'error');
				});
		}

		$wrapper.on('submit', '.ashna-step-complete-reg', function (e) {
			e.preventDefault();
			submitCompleteReg(false);
		});

		$wrapper.on('click', '.ashna-skip-complete-reg', function () {
			submitCompleteReg(true);
		});

		$wrapper.on('change', '.ashna-step-complete-reg [data-jalali-picker="1"] select', function () {
			syncJalaliPicker($(this).closest('[data-jalali-picker="1"]'));
			$(this).closest('.ashna-reg-field').removeClass('has-error');
		});

		$wrapper.on('input', '.ashna-step-complete-reg .ashna-reg-field[data-field-type="national_code"] input, .ashna-step-complete-reg .ashna-reg-field[data-field-type="number"] input, .ashna-step-complete-reg .ashna-reg-field[data-field-type="tel"] input', function () {
			var fType = $(this).closest('.ashna-reg-field').attr('data-field-type');
			var conv = toEnglishDigits($(this).val());
			if (fType === 'national_code') {
				conv = conv.replace(/[^0-9]/g, '');
			}
			if (conv !== $(this).val()) {
				$(this).val(conv);
			}
		});

		$wrapper.on('input change', '.ashna-step-complete-reg .ashna-reg-field', function () {
			$(this).removeClass('has-error');
		});

		// Password Fallback Toggle & Submit
		$wrapper.find('.ashna-switch-to-password').on('click', function () {
			abortWrapperWebOtp();
			hideAlert();
			$stepRequest.hide();
			$stepVerify.hide();
			var currentVal = $identifierInput.val();
			if (currentVal) {
				$stepPassword.find('.ashna-pw-identifier').val(currentVal);
			}
			$stepPassword.fadeIn(180);
		});

		$alert.on('click', '.ashna-geo-email-btn', function () {
			switchToEmailMode({
				reason: 'geo_blocked',
				message: 'برای دریافت کد تایید بدون محدودیت جغرافیایی، آدرس ایمیل خود را وارد کنید.'
			});
		});

		$wrapper.find('.ashna-switch-to-otp').on('click', function () {
			hideAlert();
			$stepPassword.hide();
			$stepRequest.fadeIn(180);
		});

		$stepPassword.on('submit', function (e) {
			e.preventDefault();
			var idVal = toEnglishDigits($stepPassword.find('.ashna-pw-identifier').val()).trim();
			var pwVal = $stepPassword.find('.ashna-pw-input').val();
			if (!idVal || !pwVal) {
				showAlert('لطفاً شناسه کاربری و رمز عبور خود را وارد کنید.', 'error');
				return;
			}

			var $pwBtn = $stepPassword.find('.ashna-submit-password');
			hideAlert();
			setLoading($pwBtn, true);

			ashnaRequest({
				action: 'ashna_password_login',
				identifier: idVal,
				password: pwVal,
				redirect_to: redirectTo,
				context: $wrapper.attr('data-context') || ''
			})
				.done(function (res) {
					if (res && res.success) {
						if (res.data && res.data.inline_checkout) {
							showAlert(res.data.message, 'success');
							setLoading($pwBtn, false);
							completeInlineCheckoutLogin(res.data, $wrapper);
							return;
						}
						showAlert(res.data.message, 'success');
						setTimeout(function () {
							if (res.data.redirect_to) {
								window.location.href = res.data.redirect_to;
							} else {
								window.location.reload();
							}
						}, 600);
					} else {
						var err = res && res.data && res.data.message ? res.data.message : ashnaOtpParams.i18n.networkError;
						showAlert($('<span>').text(err).html(), 'error');
						setLoading($pwBtn, false);
					}
				})
				.fail(function () {
					showAlert(ashnaOtpParams.i18n.networkError, 'error');
					setLoading($pwBtn, false);
				});
		});

		// Biometric Passkey (WebAuthn) Login & Post-OTP Enrollment
		if (isWebAuthnSupported()) {
			$wrapper.find('.ashna-passkey-login-wrap').show();
		}

		$wrapper.find('.ashna-trigger-passkey-login').on('click', function () {
			abortWrapperWebOtp();
			if (!isWebAuthnSupported()) {
				showAlert('مرورگر یا دستگاه شما از ورود بیومتریک (Passkey) پشتیبانی نمی‌کند.', 'error');
				return;
			}
			var $pkBtn = $(this);
			hideAlert();
			setLoading($pkBtn, true);

			ashnaRequest({
				action: 'ashna_passkey_login_options',
				identifier: toEnglishDigits($identifierInput.val()).trim()
			})
				.done(function (res) {
					if (!res || !res.success || !res.data) {
						showAlert((res && res.data && res.data.message) || 'خطا در شروع ورود بیومتریک.', 'error');
						setLoading($pkBtn, false);
						return;
					}
					var opts = res.data;
					var publicKey = {
						challenge: base64urlToUint8Array(opts.challenge),
						rpId: opts.rpId,
						timeout: opts.timeout || 60000,
						userVerification: opts.userVerification || 'preferred'
					};
					if (opts.allowCredentials && opts.allowCredentials.length) {
						publicKey.allowCredentials = opts.allowCredentials.map(function (c) {
							return {
								type: 'public-key',
								id: base64urlToUint8Array(c.id)
							};
						});
					}

					navigator.credentials
						.get({ publicKey: publicKey })
						.then(function (assertion) {
							return ashnaRequest({
								action: 'ashna_passkey_login_verify',
								credential_id: bufferToBase64url(assertion.rawId),
								client_data_json: bufferToBase64url(assertion.response.clientDataJSON),
								authenticator_data: bufferToBase64url(assertion.response.authenticatorData),
								signature: bufferToBase64url(assertion.response.signature),
								redirect_to: redirectTo,
								context: $wrapper.attr('data-context') || ''
							});
						})
						.then(function (verifyRes) {
							if (verifyRes && verifyRes.success) {
								try {
									window.localStorage.setItem('ashna_pk_enrolled', '1');
								} catch (e) {}
								if (verifyRes.data && verifyRes.data.inline_checkout) {
									showAlert(verifyRes.data.message || 'ورود بیومتریک موفق!', 'success');
									setLoading($pkBtn, false);
									completeInlineCheckoutLogin(verifyRes.data, $wrapper);
									return;
								}
								showAlert(verifyRes.data.message || 'ورود بیومتریک موفق!', 'success');
								setTimeout(function () {
									window.location.href = verifyRes.data.redirect_to || verifyRes.data.redirect || window.location.href;
								}, 500);
							} else {
								showAlert((verifyRes && verifyRes.data && verifyRes.data.message) || 'تایید بیومتریک ناموفق بود.', 'error');
								setLoading($pkBtn, false);
							}
						})
						.catch(function (err) {
							setLoading($pkBtn, false);
							if (err && err.name !== 'NotAllowedError') {
								showAlert('خطا در خواندن کلید بیومتریک دستگاه.', 'error');
							}
						});
				})
				.fail(function () {
					showAlert(ashnaOtpParams.i18n.networkError, 'error');
					setLoading($pkBtn, false);
				});
		});

		$wrapper.find('.ashna-skip-passkey-enroll').on('click', function () {
			var finalUrl = $wrapper.find('.ashna-step-passkey-enroll').attr('data-final-url');
			window.location.href = finalUrl || window.location.href;
		});

		$wrapper.find('.ashna-enroll-passkey-now').on('click', function () {
			var $btn = $(this);
			var finalUrl = $wrapper.find('.ashna-step-passkey-enroll').attr('data-final-url');
			setLoading($btn, true);
			enrollPasskeyDevice(
				function (msg) {
					showAlert(msg || 'ورود بیومتریک فعال شد!', 'success');
					setTimeout(function () {
						window.location.href = finalUrl || window.location.href;
					}, 700);
				},
				function (errMsg) {
					setLoading($btn, false);
					showAlert(errMsg || 'امکان ثبت کلید بیومتریک وجود نداشت.', 'error');
				}
			);
		});
	}

	function enrollPasskeyDevice(onSuccess, onError) {
		if (!isWebAuthnSupported()) {
			onError('مرورگر شما از استاندارد بیومتریک WebAuthn پشتیبانی نمی‌کند.');
			return;
		}
		ashnaRequest({
			action: 'ashna_passkey_register_options'
		})
			.done(function (res) {
				if (!res || !res.success || !res.data) {
					onError((res && res.data && res.data.message) || 'خطا در دریافت تنظیمات Passkey.');
					return;
				}
				var opts = res.data;
				var publicKey = {
					rp: opts.rp,
					user: {
						id: base64urlToUint8Array(opts.user.id),
						name: opts.user.name,
						displayName: opts.user.displayName
					},
					challenge: base64urlToUint8Array(opts.challenge),
					pubKeyCredParams: opts.pubKeyCredParams,
					timeout: opts.timeout || 60000,
					authenticatorSelection: opts.authenticatorSelection,
					attestation: opts.attestation || 'none'
				};
				if (opts.excludeCredentials && opts.excludeCredentials.length) {
					publicKey.excludeCredentials = opts.excludeCredentials.map(function (c) {
						return {
							type: 'public-key',
							id: base64urlToUint8Array(c.id)
						};
					});
				}

				navigator.credentials
					.create({ publicKey: publicKey })
					.then(function (cred) {
						var spkiB64 = '';
						var alg = -7;
						if (cred.response && typeof cred.response.getPublicKey === 'function') {
							var spkiBuf = cred.response.getPublicKey();
							if (spkiBuf) {
								spkiB64 = bufferToBase64url(spkiBuf);
							}
						}
						if (cred.response && typeof cred.response.getPublicKeyAlgorithm === 'function') {
							alg = cred.response.getPublicKeyAlgorithm();
						}
						var authDataB64 = '';
						if (cred.response && typeof cred.response.getAuthenticatorData === 'function') {
							authDataB64 = bufferToBase64url(cred.response.getAuthenticatorData());
						}

						return ashnaRequest({
							action: 'ashna_passkey_register_verify',
							credential_id: bufferToBase64url(cred.rawId),
							client_data_json: bufferToBase64url(cred.response.clientDataJSON),
							authenticator_data: authDataB64,
							public_key_spki: spkiB64,
							public_key_alg: alg
						});
					})
					.then(function (verifyRes) {
						if (verifyRes && verifyRes.success) {
							try {
								window.localStorage.setItem('ashna_pk_enrolled', '1');
							} catch (e) {}
							onSuccess(verifyRes.data.message);
						} else {
							onError((verifyRes && verifyRes.data && verifyRes.data.message) || 'خطا در ذخیره کلید بیومتریک.');
						}
					})
					.catch(function (err) {
						if (err && err.name === 'InvalidStateError') {
							onError('این دستگاه قبلاً برای حساب شما ثبت شده است.');
						} else if (err && err.name === 'NotAllowedError') {
							onError('عملیات تایید بیومتریک توسط شما لغو شد.');
						} else {
							onError('خطا در ثبت بیومتریک دستگاه.');
						}
					});
			})
			.fail(function () {
				onError(ashnaOtpParams.i18n.networkError);
			});
	}

	// Smart Automatic Dark/Light Live Background Contrast Detection on Frontend (v2.7.5)
	function autoDetectFormContrast($wrapper) {
		var $card = $wrapper.find('.ashna-otp-card').first();
		if (!$card.length) {
			return;
		}
		var parseColor = function (colorStr) {
			var str = String(colorStr || '').trim();
			if (!str || str === 'transparent' || str === 'none') {
				return null;
			}
			var hexMatch = str.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
			if (hexMatch) {
				var hex = hexMatch[1];
				if (hex.length === 3) {
					hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
				}
				return {
					r: parseInt(hex.slice(0, 2), 16),
					g: parseInt(hex.slice(2, 4), 16),
					b: parseInt(hex.slice(4, 6), 16),
					a: 1
				};
			}
			var m = str.match(/rgba?\(\s*([\d.]+)\s*,\s*([\d.]+)\s*,\s*([\d.]+)(?:\s*[,/]\s*([\d.]+))?\s*\)/i);
			if (!m) {
				return null;
			}
			return {
				r: Math.max(0, Math.min(255, parseFloat(m[1]))),
				g: Math.max(0, Math.min(255, parseFloat(m[2]))),
				b: Math.max(0, Math.min(255, parseFloat(m[3]))),
				a: m[4] !== undefined ? Math.max(0, Math.min(1, parseFloat(m[4]))) : 1
			};
		};

		var rgbLum = function (c) {
			return (0.299 * c.r + 0.587 * c.g + 0.114 * c.b) / 255;
		};

		var compositeOver = function (fg, bg) {
			var a = fg.a !== undefined ? fg.a : 1;
			return {
				r: fg.r * a + bg.r * (1 - a),
				g: fg.g * a + bg.g * (1 - a),
				b: fg.b * a + bg.b * (1 - a),
				a: 1
			};
		};

		// Average color stops inside a CSS gradient string so dark/light CSS gradients behind glass cards are detected live.
		var parseGradientLayer = function (bgImgStr) {
			if (!bgImgStr || bgImgStr === 'none' || !/gradient\(/i.test(bgImgStr)) {
				return null;
			}
			var matches = bgImgStr.match(/rgba?\([^)]+\)|#[0-9a-f]{3,6}\b/gi);
			if (!matches || !matches.length) {
				return null;
			}
			var sumR = 0, sumG = 0, sumB = 0, sumA = 0, count = 0;
			for (var i = 0; i < matches.length; i++) {
				var parsed = parseColor(matches[i]);
				if (parsed) {
					sumR += parsed.r;
					sumG += parsed.g;
					sumB += parsed.b;
					sumA += parsed.a;
					count++;
				}
			}
			if (!count) {
				return null;
			}
			return {
				r: sumR / count,
				g: sumG / count,
				b: sumB / count,
				a: Math.max(0, Math.min(1, sumA / count))
			};
		};

		// Walk DOM ancestors to sample the real live backdrop behind the card (default browser canvas = white).
		var computeLiveBackdrop = function () {
			var chain = [];
			var el = $wrapper[0].parentElement;
			while (el && el.nodeType === 1) {
				chain.push(el);
				el = el.parentElement;
			}
			var backdrop = { r: 255, g: 255, b: 255, a: 1 };
			for (var i = chain.length - 1; i >= 0; i--) {
				var cs = window.getComputedStyle(chain[i]);
				var bgc = parseColor(cs.backgroundColor);
				if (bgc && bgc.a > 0) {
					backdrop = compositeOver(bgc, backdrop);
				}
				var grad = parseGradientLayer(cs.backgroundImage);
				if (grad && grad.a > 0.05) {
					backdrop = compositeOver(grad, backdrop);
				}
			}
			return backdrop;
		};

		var applyContrast = function (isDark) {
			var elStyle = $wrapper[0].style;
			var targetText = isDark ? '#f8fafc' : '#111827';
			var targetMuted = isDark ? '#94a3b8' : '#6b7280';
			elStyle.setProperty('--ashna-text', targetText);
			elStyle.setProperty('--ashna-muted', targetMuted);
			$card.css('color', targetText);
			$wrapper.toggleClass('ashna-theme-dark', isDark).toggleClass('ashna-theme-light', !isDark);

			var baseInputBg = $wrapper.attr('data-base-input-bg') || elStyle.getPropertyValue('--ashna-input-bg') || '#f8fafc';
			var baseInputBorder = $wrapper.attr('data-base-input-border') || elStyle.getPropertyValue('--ashna-border') || '#d1d5db';
			var parsedInputBg = parseColor(baseInputBg);
			var inputLum = parsedInputBg ? rgbLum(parsedInputBg) : 0.96;

			if (isDark) {
				if (inputLum >= 0.48) {
					elStyle.setProperty('--ashna-input-bg', '#1e293b');
					elStyle.setProperty('--ashna-border', '#475569');
				} else {
					elStyle.setProperty('--ashna-input-bg', baseInputBg);
					elStyle.setProperty('--ashna-border', baseInputBorder);
				}
			} else {
				if (inputLum < 0.48) {
					elStyle.setProperty('--ashna-input-bg', '#f8fafc');
					elStyle.setProperty('--ashna-border', '#d1d5db');
				} else {
					elStyle.setProperty('--ashna-input-bg', baseInputBg);
					elStyle.setProperty('--ashna-border', baseInputBorder);
				}
			}
		};

		var isGlass = $wrapper.hasClass('ashna-glassmorphism');
		var isStandalone = $wrapper.attr('data-standalone') === '1';
		var canvasImgUrl = isStandalone ? ($wrapper.attr('data-canvas-img') || '').trim() : '';
		var cardBgParsed = parseColor(window.getComputedStyle($card[0]).backgroundColor) || { r: 255, g: 255, b: 255, a: 1 };

		if (canvasImgUrl && isGlass) {
			var img = new Image();
			img.crossOrigin = 'anonymous';
			img.onload = function () {
				try {
					var cv = document.createElement('canvas');
					cv.width = 20;
					cv.height = 20;
					var ctx = cv.getContext('2d');
					ctx.drawImage(img, 0, 0, 20, 20);
					var d = ctx.getImageData(0, 0, 20, 20).data;
					var sum = 0;
					for (var i = 0; i < d.length; i += 4) {
						sum += (0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2]) / 255;
					}
					var imgLum = (sum / (d.length / 4)) * 0.55;
					var effectiveImgLum = (rgbLum(cardBgParsed) * cardBgParsed.a) + (imgLum * (1 - cardBgParsed.a));
					applyContrast(effectiveImgLum < 0.48);
				} catch (e) {
					applyContrast(true);
				}
			};
			img.onerror = function () {
				var backdrop = computeLiveBackdrop();
				var effective = compositeOver(cardBgParsed, backdrop);
				applyContrast(rgbLum(effective) < 0.48);
			};
			img.src = canvasImgUrl;
			return;
		}

		var liveBackdrop = computeLiveBackdrop();
		var effectiveSurface = compositeOver(cardBgParsed, liveBackdrop);
		applyContrast(rgbLum(effectiveSurface) < 0.48);
	}

	function initAllWrappers($scope) {
		var $targets = ($scope && $scope.length)
			? $scope.find('.ashna-otp-wrapper').add($scope.filter('.ashna-otp-wrapper'))
			: $('.ashna-otp-wrapper');
		$targets.each(function () {
			var $w = $(this);
			initOtpWrapper($w);
			autoDetectFormContrast($w);
		});
	}

	$(function () {
		initAllWrappers();

		// Elementor Pro Popups and dynamically rendered containers inject markup after DOM ready.
		$(document).on('elementor/popup/show ashna:init', function (_evt, popupId, instance) {
			var $scope = instance && instance.$element ? instance.$element : $(document);
			initAllWrappers($scope);
		});
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/ashna_otp_login_widget.default', function ($scope) {
				initAllWrappers($scope);
			});
		} else {
			$(window).on('elementor/frontend/init', function () {
				if (window.elementorFrontend && window.elementorFrontend.hooks) {
					window.elementorFrontend.hooks.addAction('frontend/element_ready/ashna_otp_login_widget.default', function ($scope) {
						initAllWrappers($scope);
					});
				}
			});
		}

		// A page served from a cache can be hours old: renew the nonce (and math captcha)
		// before the visitor starts typing instead of failing on submit.
		var renderedAt = parseInt(P.renderedAt, 10) || 0;
		if (P.ajaxUrl && $('.ashna-otp-wrapper').length && renderedAt && Math.abs(Date.now() / 1000 - renderedAt) > 600) {
			refreshSession();
		}

		// Back/forward cache: the visitor may have signed in or out since this page was shown.
		window.addEventListener('pageshow', function (e) {
			if (!e.persisted || !P.ajaxUrl) {
				return;
			}
			refreshSession().done(function (res) {
				if (res && res.success && res.data && isTruthy(res.data.logged_in) !== renderedLoggedIn) {
					window.location.reload();
				}
			});
		});

		var $modal = $('#ashna-otp-modal');
		var ease80 = ($ && $.easing && $.easing.ashna8080) ? 'ashna8080' : 'swing';
		$(document).on('click', '.ashna-open-modal, a[href="#ashna-login-modal"]', function (e) {
			if ($modal.length) {
				e.preventDefault();
				initAllWrappers($modal);
				$modal.stop(true, true).fadeIn(240, ease80, function () {
					$modal.find('.ashna-otp-wrapper').each(function () {
						autoDetectFormContrast($(this));
					});
				});
				$modal.find('.ashna-identifier-input').trigger('focus');
			}
		});

		$(document).on('click', '.ashna-modal-close', function () {
			abortActiveWebOtp();
			$modal.stop(true, true).fadeOut(200, ease80);
		});

		$modal.on('click', function (e) {
			if ($(e.target).is('.ashna-modal-overlay')) {
				abortActiveWebOtp();
				$modal.stop(true, true).fadeOut(200, ease80);
			}
		});

		$(document).on('keydown', function (e) {
			if (e.key === 'Escape' && $modal.is(':visible')) {
				abortActiveWebOtp();
				$modal.stop(true, true).fadeOut(200, ease80);
			}
		});

		$(document).on('click', '.ashna-toggle-checkout-otp', function () {
			var $btn = $(this);
			$btn.closest('.ashna-wc-checkout-banner').find('.ashna-wc-checkout-form-holder').slideToggle(200);
			$btn.attr('aria-expanded', $btn.attr('aria-expanded') === 'true' ? 'false' : 'true');
		});

		// Inline Checkout Gate Modal ("Place Order" verification without losing cart or form data)
		function openInlineCheckoutGate(rawPhone, mode, submitTarget) {
			var $gate = $('#ashna-wc-inline-gate-modal');
			if (!$gate.length) {
				return false;
			}
			var $gateWrap = $gate.find('.ashna-otp-wrapper').first();
			if (!$gateWrap.length) {
				return false;
			}
			pendingCheckoutSubmit = { mode: mode, target: submitTarget };

			var phoneNorm = normalizePhoneInput(rawPhone);
			var addonStyle = $gateWrap.attr('data-addon-style') || '';
			var inputVal = (addonStyle === 'ir_flag' && /^09\d{9}$/.test(phoneNorm))
				? phoneNorm.replace(/^0/, '')
				: (phoneNorm || toEnglishDigits(rawPhone || '').trim());

			// Reset to step 1 cleanly so repeated attempts feel fresh
			$gateWrap.find('.ashna-otp-alert').hide().removeClass('is-error is-success is-info is-warning').text('');
			$gateWrap.find('.ashna-smart-route-banner, .ashna-alt-delivery-row').attr('hidden', 'hidden').hide();
			$gateWrap.find('.ashna-step-verify, .ashna-step-complete-reg, .ashna-step-password, .ashna-step-passkey-enroll').hide();
			var $gateTitle = $gateWrap.find('.ashna-otp-title').first();
			var $gateSub = $gateWrap.find('.ashna-otp-subtitle').first();
			if ($gateTitle.length && $gateTitle.attr('data-default-title')) {
				$gateTitle.text($gateTitle.attr('data-default-title'));
			}
			if ($gateSub.length && $gateSub.attr('data-default-subtitle')) {
				$gateSub.text($gateSub.attr('data-default-subtitle'));
			}
			$gateWrap.find('.ashna-step-request').show();
			$gateWrap.find('.ashna-identifier-input').val(inputVal);

			$gate.removeAttr('hidden').stop(true, true).fadeIn(180, ease80);

			if (phoneNorm && (!P.captchaType || P.captchaType === 'none')) {
				window.setTimeout(function () {
					$gateWrap.find('.ashna-step-request').trigger('submit');
				}, 120);
			} else if (phoneNorm && $gateWrap.find('.ashna-captcha-input').length) {
				$gateWrap.find('.ashna-captcha-input').trigger('focus');
			} else {
				$gateWrap.find('.ashna-identifier-input').trigger('focus');
			}
			return true;
		}

		function bindClassicCheckoutGate() {
			if (!isTruthy(P.wcInlineVerify) || inlineCheckoutVerified) {
				return;
			}
			var $checkoutForm = $('form.checkout');
			if (!$checkoutForm.length || $checkoutForm.data('ashnaGateBound')) {
				return;
			}
			$checkoutForm.data('ashnaGateBound', true);
			// Direct binding required because WooCommerce uses .triggerHandler('checkout_place_order') which does not bubble.
			$checkoutForm.on('checkout_place_order', function () {
				if (inlineCheckoutVerified || isTruthy(P.loggedIn)) {
					return true;
				}
				var $phoneEl = $('#billing_phone').first();
				var rawPhone = $phoneEl.length ? String($phoneEl.val() || '') : '';
				if (!normalizePhoneInput(rawPhone)) {
					var msg = (P.i18n && P.i18n.wcInvalidPhone) || 'لطفاً شماره موبایل معتبر (مانند 09123456789) وارد کنید.';
					if (window.wc_checkout_params && $phoneEl.length) {
						$phoneEl.trigger('focus');
					}
					var $topErr = $checkoutForm.find('.ashna-wc-inline-phone-err');
					if (!$topErr.length) {
						$topErr = $('<div class="woocommerce-NoticeGroup woocommerce-NoticeGroup-checkout ashna-wc-inline-phone-err"><ul class="woocommerce-error" role="alert"><li></li></ul></div>');
						$checkoutForm.prepend($topErr);
					}
					$topErr.find('li').text(msg);
					$('html, body').animate({ scrollTop: Math.max(0, $checkoutForm.offset().top - 40) }, 220);
					return false;
				}
				$checkoutForm.find('.ashna-wc-inline-phone-err').remove();
				if (openInlineCheckoutGate(rawPhone, 'classic', this)) {
					return false;
				}
				return true;
			});
		}

		bindClassicCheckoutGate();
		$(document.body).on('init_checkout updated_checkout', bindClassicCheckoutGate);

		if (isTruthy(P.wcInlineVerify) && document.addEventListener) {
			document.addEventListener('click', function (e) {
				if (inlineCheckoutVerified || isTruthy(P.loggedIn)) {
					return;
				}
				var btn = e.target && typeof e.target.closest === 'function'
					? e.target.closest('.wc-block-components-checkout-place-order-button')
					: null;
				if (!btn) {
					return;
				}
				var phoneEl = document.querySelector('#billing-phone, #shipping-phone, input[autocomplete="tel"]');
				var rawPhone = phoneEl ? (phoneEl.value || '') : '';
				if (!normalizePhoneInput(rawPhone)) {
					if (phoneEl && typeof phoneEl.focus === 'function') {
						phoneEl.focus();
					}
					e.preventDefault();
					e.stopPropagation();
					return;
				}
				if (openInlineCheckoutGate(rawPhone, 'block', btn)) {
					e.preventDefault();
					e.stopPropagation();
				}
			}, true);
		}

		$(document).on('click', '[data-ashna-gate-close="1"]', function () {
			closeInlineCheckoutGateModal(true);
		});

		$(document).on('keydown', function (e) {
			var $gate = $('#ashna-wc-inline-gate-modal');
			if (e.key === 'Escape' && $gate.length && $gate.is(':visible')) {
				closeInlineCheckoutGateModal(true);
			}
		});

		// WooCommerce My Account / [ashna_passkey_manager] Register & Delete Buttons
		$(document).on('click', '.ashna-btn-register-passkey', function () {
			var $btn = $(this);
			var $card = $btn.closest('.ashna-passkey-account-card');
			var $msg = $card.find('.ashna-pk-msg');
			$btn.prop('disabled', true);
			enrollPasskeyDevice(
				function (successMsg) {
					$msg.css({ color: '#059669', marginTop: '12px', fontWeight: '700' }).text('✅ ' + successMsg).slideDown(150);
					setTimeout(function () {
						window.location.reload();
					}, 900);
				},
				function (errMsg) {
					$btn.prop('disabled', false);
					$msg.css({ color: '#dc2626', marginTop: '12px', fontWeight: '700' }).text('❌ ' + errMsg).slideDown(150);
				}
			);
		});

		$(document).on('click', '.ashna-pk-delete-btn', function () {
			var $btn = $(this);
			var credId = $btn.attr('data-cred-id');
			$btn.prop('disabled', true).text('...');
			ashnaRequest({
				action: 'ashna_passkey_delete',
				credential_id: credId
			}).done(function (res) {
				if (res && res.success) {
					$btn.closest('.ashna-pk-item').fadeOut(180, function () {
						$(this).remove();
					});
				} else {
					$btn.prop('disabled', false).text('حذف');
				}
			});
		});

		// Ashna Jalali Date Picker Popover Modal (Step 3 + WooCommerce My Account)
		(function initJalaliDatePickerPortal() {
			var MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
			var WEEKDAYS = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
			var BREAKS = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];

			function div(a, b) {
				return ~~(a / b);
			}
			function mod(a, b) {
				return a - ~~(a / b) * b;
			}
			function g2d(gy, gm, gd) {
				var d = div((gy + div(gm - 8, 6) + 100100) * 1461, 4) + div(153 * mod(gm + 9, 12) + 2, 5) + gd - 34840408;
				return d - div(div(gy + 100100 + div(gm - 8, 6), 100) * 3, 4) + 752;
			}
			function jalCal(jy) {
				var bl = BREAKS.length;
				var gy = jy + 621;
				var leapJ = -14;
				var jp = BREAKS[0];
				var jm, jump = 0, leap, n, i;
				for (i = 1; i < bl; i++) {
					jm = BREAKS[i];
					jump = jm - jp;
					if (jy < jm) {
						break;
					}
					leapJ = leapJ + div(jump, 33) * 8 + div(mod(jump, 33), 4);
					jp = jm;
				}
				n = jy - jp;
				leapJ = leapJ + div(n, 33) * 8 + div(mod(n, 33) + 3, 4);
				if (mod(jump, 33) === 4 && jump - n === 4) {
					leapJ += 1;
				}
				var leapG = div(gy, 4) - div((div(gy, 100) + 1) * 3, 4) - 150;
				var march = 20 + leapJ - leapG;
				if (jump - n < 6) {
					n = n - jump + div(jump + 4, 33) * 33;
				}
				leap = mod(mod(n + 1, 33) - 1, 4);
				if (leap === -1) {
					leap = 4;
				}
				return { leap: leap, gy: gy, march: march };
			}
			function j2d(jy, jm, jd) {
				var r = jalCal(jy);
				return g2d(r.gy, 3, r.march) + (jm - 1) * 31 - div(jm, 7) * (jm - 7) + jd - 1;
			}
			function d2j(jdn) {
				var j = 4 * jdn + 139361631;
				j = j + div(div(4 * jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
				var i = div(mod(j, 1461), 4) * 5 + 308;
				var gd = div(mod(i, 153), 5) + 1;
				var gm = mod(div(i, 153), 12) + 1;
				var gy = div(j, 1461) - 100100 + div(8 - gm, 6);
				var jy = gy - 621;
				var r = jalCal(jy);
				var k = jdn - g2d(gy, 3, r.march);
				if (k >= 0) {
					if (k <= 185) {
						return { jy: jy, jm: 1 + div(k, 31), jd: mod(k, 31) + 1 };
					}
					k -= 186;
				} else {
					jy -= 1;
					k += 179;
					if (r.leap === 1) {
						k += 1;
					}
				}
				return { jy: jy, jm: 7 + div(k, 30), jd: mod(k, 30) + 1 };
			}
			function jalaliMonthDays(jy, jm) {
				if (jm <= 6) {
					return 31;
				}
				if (jm <= 11) {
					return 30;
				}
				return jalCal(jy).leap === 0 ? 30 : 29;
			}
			function jalaliDow(jy, jm, jd) {
				return (j2d(jy, jm, jd) + 2) % 7; // 0 = Shanbeh
			}
			function todayJalali() {
				var now = new Date();
				return d2j(g2d(now.getFullYear(), now.getMonth() + 1, now.getDate()));
			}
			function pad2(n) {
				return n < 10 ? '0' + n : String(n);
			}
			function parseJalaliValue(val) {
				var m = String(val || '').trim().match(/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/);
				if (!m) {
					return null;
				}
				return {
					jy: parseInt(m[1], 10),
					jm: parseInt(m[2], 10),
					jd: parseInt(m[3], 10)
				};
			}

			var $popover = null;
			var state = null;

			function ensurePopover() {
				if ($popover && $popover.length) {
					return $popover;
				}
				$popover = $('<div class="ashna-jalali-popover" role="dialog" aria-modal="false" aria-label="انتخاب تاریخ شمسی" dir="rtl" hidden></div>');
				$('body').append($popover);

				$popover.on('click', '[data-jdp-act]', function (e) {
					e.preventDefault();
					e.stopPropagation();
					if (!state) {
						return;
					}
					var act = $(this).attr('data-jdp-act');
					if (act === 'close') {
						closePopover(true);
					} else if (act === 'clear') {
						commitDate(0, 0, 0);
						closePopover(true);
					} else if (act === 'today') {
						var td = todayJalali();
						var ty = Math.max(state.minY, Math.min(state.maxY, td.jy));
						commitDate(ty, td.jm, Math.min(td.jd, jalaliMonthDays(ty, td.jm)));
						closePopover(true);
					} else if (act === 'mode-months') {
						state.mode = state.mode === 'months' ? 'days' : 'months';
						renderPopover();
					} else if (act === 'mode-years') {
						if (state.mode === 'years') {
							state.mode = 'days';
						} else {
							state.mode = 'years';
							var pageSize = 12;
							var offsetFromMax = Math.max(0, state.maxY - state.viewY);
							state.yearPageTop = Math.min(state.maxY, state.maxY - Math.floor(offsetFromMax / pageSize) * pageSize);
						}
						renderPopover();
					} else if (act === 'prev') {
						if (state.mode === 'years') {
							state.yearPageTop = Math.max(state.minY + 11, state.yearPageTop - 12);
						} else if (state.mode === 'months') {
							if (state.viewY > state.minY) {
								state.viewY -= 1;
							}
						} else {
							if (state.viewM > 1) {
								state.viewM -= 1;
							} else if (state.viewY > state.minY) {
								state.viewY -= 1;
								state.viewM = 12;
							}
						}
						renderPopover();
					} else if (act === 'next') {
						if (state.mode === 'years') {
							state.yearPageTop = Math.min(state.maxY, state.yearPageTop + 12);
						} else if (state.mode === 'months') {
							if (state.viewY < state.maxY) {
								state.viewY += 1;
							}
						} else {
							if (state.viewM < 12) {
								state.viewM += 1;
							} else if (state.viewY < state.maxY) {
								state.viewY += 1;
								state.viewM = 1;
							}
						}
						renderPopover();
					} else if (act === 'pick-month') {
						state.viewM = parseInt($(this).attr('data-m'), 10) || 1;
						state.mode = 'days';
						renderPopover();
					} else if (act === 'pick-year') {
						state.viewY = parseInt($(this).attr('data-y'), 10) || state.maxY;
						state.mode = 'months';
						renderPopover();
					} else if (act === 'pick-day') {
						var dayNum = parseInt($(this).attr('data-d'), 10) || 1;
						commitDate(state.viewY, state.viewM, dayNum);
						closePopover(true);
					}
				});

				$(document).on('pointerdown.ashnaJdp', function (e) {
					if (!state || !$popover || $popover.is('[hidden]')) {
						return;
					}
					if ($(e.target).closest('.ashna-jalali-popover').length || $(e.target).closest(state.$trigger).length) {
						return;
					}
					closePopover(false);
				});

				$(document).on('keydown.ashnaJdp', function (e) {
					if (e.key === 'Escape' && state) {
						e.stopPropagation();
						closePopover(true);
					}
				});

				$(window).on('resize.ashnaJdp scroll.ashnaJdp', function () {
					if (state) {
						positionPopover();
					}
				});

				return $popover;
			}

			function commitDate(y, m, d) {
				if (!state) {
					return;
				}
				var $picker = state.$picker;
				var $hidden = state.$hidden;
				var $trig = state.$trigger;
				var $txt = $trig.find('.ashna-jalali-trigger-text');
				if (y > 0 && m > 0 && d > 0) {
					var formatted = y + '/' + pad2(m) + '/' + pad2(d);
					$hidden.val(formatted).trigger('change');
					$txt.text(d + ' ' + MONTHS[m - 1] + ' ' + y);
					$trig.addClass('is-has-value');
					state.selY = y;
					state.selM = m;
					state.selD = d;
				} else {
					$hidden.val('').trigger('change');
					$txt.text('انتخاب تاریخ');
					$trig.removeClass('is-has-value');
					state.selY = 0;
					state.selM = 0;
					state.selD = 0;
				}
				$picker.closest('.ashna-reg-field').removeClass('has-error');
			}

			function syncThemeVars($trigger) {
				var $pop = ensurePopover();
				var $wrap = $trigger.closest('.ashna-otp-wrapper');
				var elStyle = $pop[0].style;
				var isDark = false;
				if ($wrap.length) {
					isDark = $wrap.hasClass('ashna-theme-dark');
					var cs = window.getComputedStyle($wrap[0]);
					elStyle.setProperty('--ashna-primary', cs.getPropertyValue('--ashna-primary').trim() || '#2563eb');
					elStyle.setProperty('--ashna-btn-bg', cs.getPropertyValue('--ashna-btn-bg').trim() || '#2563eb');
					elStyle.setProperty('--ashna-font', cs.getPropertyValue('--ashna-font').trim() || "'Vazirmatn', Tahoma, sans-serif");
					elStyle.setProperty('--ashna-radius', cs.getPropertyValue('--ashna-radius').trim() || '16px');
				} else {
					elStyle.setProperty('--ashna-primary', '#2563eb');
					elStyle.setProperty('--ashna-btn-bg', '#2563eb');
					elStyle.setProperty('--ashna-font', "'Vazirmatn', Tahoma, sans-serif");
					elStyle.setProperty('--ashna-radius', '14px');
				}
				$pop.toggleClass('ashna-jdp-dark', isDark).toggleClass('ashna-jdp-light', !isDark);
			}

			function positionPopover() {
				if (!state || !$popover) {
					return;
				}
				var rect = state.$trigger[0].getBoundingClientRect();
				var vw = window.innerWidth || document.documentElement.clientWidth;
				var vh = window.innerHeight || document.documentElement.clientHeight;
				var popEl = $popover[0];
				var popW = Math.min(308, vw - 24);
				popEl.style.width = popW + 'px';
				var popH = popEl.offsetHeight || 336;

				// Prefer opening right below (or beside on wide viewports when helpful, always inside viewport)
				var left = rect.right - popW;
				if (left < 12) {
					left = rect.left;
				}
				left = Math.max(12, Math.min(vw - popW - 12, left));

				var top = rect.bottom + 8;
				if (top + popH > vh - 12 && rect.top - popH - 8 >= 12) {
					top = rect.top - popH - 8;
				} else {
					top = Math.max(12, Math.min(vh - popH - 12, top));
				}

				popEl.style.left = Math.round(left) + 'px';
				popEl.style.top = Math.round(top) + 'px';
			}

			function renderPopover() {
				if (!state) {
					return;
				}
				var $pop = ensurePopover();
				var td = todayJalali();
				var html = '';

				html += '<div class="ashna-jdp-head">';
				html += '<button type="button" class="ashna-jdp-nav" data-jdp-act="prev" title="' + (state.mode === 'years' ? 'دهه قبل' : 'ماه قبل') + '" aria-label="قبلی">';
				html += '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>';
				html += '</button>';
				html += '<div class="ashna-jdp-title-pills">';
				html += '<button type="button" class="ashna-jdp-pill' + (state.mode === 'months' ? ' is-active' : '') + '" data-jdp-act="mode-months">' + MONTHS[state.viewM - 1] + ' ▾</button>';
				html += '<button type="button" class="ashna-jdp-pill' + (state.mode === 'years' ? ' is-active' : '') + '" data-jdp-act="mode-years">' + state.viewY + ' ▾</button>';
				html += '</div>';
				html += '<button type="button" class="ashna-jdp-nav" data-jdp-act="next" title="' + (state.mode === 'years' ? 'دهه بعد' : 'ماه بعد') + '" aria-label="بعدی">';
				html += '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>';
				html += '</button>';
				html += '</div>';

				if (state.mode === 'months') {
					html += '<div class="ashna-jdp-months-grid">';
					for (var m = 1; m <= 12; m++) {
						var mSel = (m === state.viewM) ? ' is-selected' : '';
						html += '<button type="button" class="ashna-jdp-cell-btn' + mSel + '" data-jdp-act="pick-month" data-m="' + m + '">' + MONTHS[m - 1] + '</button>';
					}
					html += '</div>';
				} else if (state.mode === 'years') {
					html += '<div class="ashna-jdp-years-grid">';
					var topY = state.yearPageTop;
					for (var i = 0; i < 12; i++) {
						var yVal = topY - i;
						if (yVal < state.minY) {
							break;
						}
						var ySel = (yVal === state.viewY) ? ' is-selected' : '';
						html += '<button type="button" class="ashna-jdp-cell-btn' + ySel + '" data-jdp-act="pick-year" data-y="' + yVal + '">' + yVal + '</button>';
					}
					html += '</div>';
				} else {
					html += '<div class="ashna-jdp-weekdays">';
					for (var w = 0; w < 7; w++) {
						html += '<span>' + WEEKDAYS[w] + '</span>';
					}
					html += '</div>';

					html += '<div class="ashna-jdp-days-grid">';
					var startDow = jalaliDow(state.viewY, state.viewM, 1);
					for (var b = 0; b < startDow; b++) {
						html += '<span class="ashna-jdp-empty"></span>';
					}
					var dim = jalaliMonthDays(state.viewY, state.viewM);
					for (var d = 1; d <= dim; d++) {
						var isSel = (state.selY === state.viewY && state.selM === state.viewM && state.selD === d);
						var isToday = (td.jy === state.viewY && td.jm === state.viewM && td.jd === d);
						var cls = 'ashna-jdp-day';
						if (isToday) {
							cls += ' is-today';
						}
						if (isSel) {
							cls += ' is-selected';
						}
						html += '<button type="button" class="' + cls + '" data-jdp-act="pick-day" data-d="' + d + '">' + d + '</button>';
					}
					html += '</div>';
				}

				html += '<div class="ashna-jdp-foot">';
				html += '<button type="button" class="ashna-jdp-foot-btn is-today-btn" data-jdp-act="today">امروز</button>';
				if (state.selY > 0) {
					html += '<button type="button" class="ashna-jdp-foot-btn is-clear-btn" data-jdp-act="clear">پاک کردن</button>';
				}
				html += '<button type="button" class="ashna-jdp-foot-btn is-close-btn" data-jdp-act="close">بستن</button>';
				html += '</div>';

				$pop.html(html);
				positionPopover();
			}

			function closePopover(restoreFocus) {
				if (!state || !$popover) {
					return;
				}
				var $trig = state.$trigger;
				$trig.attr('aria-expanded', 'false').removeClass('is-open');
				$popover.removeClass('is-visible').attr('hidden', 'hidden');
				state = null;
				if (restoreFocus && $trig && $trig.length) {
					$trig.trigger('focus');
				}
			}

			$(document).on('click', '.ashna-jalali-trigger', function (e) {
				e.preventDefault();
				e.stopPropagation();
				var $trig = $(this);
				if ($trig.is(':disabled')) {
					return;
				}
				if (state && state.$trigger[0] === $trig[0]) {
					closePopover(false);
					return;
				}
				if (state) {
					closePopover(false);
				}

				var $picker = $trig.closest('[data-jalali-picker="1"]');
				var $hidden = $picker.find('.ashna-jalali-value').first();
				var minY = parseInt($picker.attr('data-min-year'), 10) || 1300;
				var maxY = parseInt($picker.attr('data-max-year'), 10) || todayJalali().jy;
				var parsed = parseJalaliValue($hidden.val());
				var td = todayJalali();
				var defaultBirthY = Math.max(minY, Math.min(maxY, 1375));

				state = {
					$picker: $picker,
					$trigger: $trig,
					$hidden: $hidden,
					minY: minY,
					maxY: maxY,
					selY: parsed ? parsed.jy : 0,
					selM: parsed ? parsed.jm : 0,
					selD: parsed ? parsed.jd : 0,
					viewY: parsed ? Math.max(minY, Math.min(maxY, parsed.jy)) : defaultBirthY,
					viewM: parsed ? Math.max(1, Math.min(12, parsed.jm)) : td.jm,
					mode: 'days',
					yearPageTop: maxY
				};

				var $pop = ensurePopover();
				syncThemeVars($trig);
				$trig.attr('aria-expanded', 'true').addClass('is-open');
				$pop.removeAttr('hidden');
				renderPopover();
				window.requestAnimationFrame(function () {
					if ($pop) {
						$pop.addClass('is-visible');
					}
				});
			});
		})();
	});
})(jQuery);
