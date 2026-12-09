/**
 * Sandbox adapter for /ashna/sandbox/ — the real 3.2.0 dashboard markup runs
 * with the product's own CSS/JS, but every network call is answered locally.
 * Nothing is saved, no SMS is sent, no credential leaves the browser.
 */
(function () {
	'use strict';

	/* Optional: a service worker serves assets/js/seasonal-snow.js outside
	   WordPress (the snow engine is fetched lazily by the core). */
	if ('serviceWorker' in navigator && location.protocol === 'https:') {
		navigator.serviceWorker.register('../ashna-sw.js', { scope: '../' }).catch(function () {});
	}

	var snapshot = null;
	var dirty = false;

	function announce(message) {
		var host = document.querySelector('#ashna-app-shell');
		if (!host) {
			return;
		}
		var toast = document.getElementById('ashna-toast');
		if (!toast) {
			toast = document.createElement('div');
			toast.id = 'ashna-toast';
			toast.setAttribute('role', 'status');
			toast.className = 'ashna-toast';
			host.appendChild(toast);
		}
		toast.textContent = message;
		toast.classList.add('is-visible');
		clearTimeout(announce.timer);
		announce.timer = setTimeout(function () {
			toast.classList.remove('is-visible');
		}, 3200);
	}

	function markDirty() {
		dirty = true;
	}

	function demoResponse(action) {
		if (/save|update|settings|bulk|delete|reset|test|send|verify|clear|restore|migrate/i.test(action)) {
			return { success: true, data: { message: 'در سندباکس ذخیره نمی‌شود؛ فقط پیش‌نمایش است.', demo: true } };
		}
		return { success: true, data: {}, demo: true };
	}

	function actionFromUrl(url) {
		try {
			return new URL(url, location.href).searchParams.get('action') || '';
		} catch (e) {
			return '';
		}
	}

	/* Global jQuery bridge used by the product's admin controller. */
	window.ashnaSandbox = {
		isSandbox: true,
		markDirty: markDirty,
		announce: announce,
		restore: function () {
			if (snapshot) {
				var root = document.querySelector('#ashna-app-shell');
				if (root) {
					root.innerHTML = snapshot;
				}
			}
			dirty = false;
			announce('تنظیمات ثبت‌نشده به حالت اولیهٔ دمو برگشت.');
		}
	};

	window.ashnaSaveSettingsNow = function (event, button) {
		if (event && typeof event.preventDefault === 'function') {
			event.preventDefault();
		}
		if (dirty) {
			announce('ذخیره نشد: سندباکس است و تغییری روی سرور نوشته نمی‌شود.');
		} else {
			announce('تغییری برای ذخیره وجود ندارد. این یک سندباکس استاتیک است.');
		}
		if (button && button.classList) {
			button.classList.add('is-saved');
			setTimeout(function () {
				button.classList.remove('is-saved');
			}, 1600);
		}
		return false;
	};

	document.addEventListener('DOMContentLoaded', function () {
		var root = document.querySelector('#ashna-app-shell');
		if (root) {
			snapshot = window.__ashnaSandboxSnapshot || null;
		}
		if (window.jQuery) {
			window.jQuery(document).ajaxError(function () {
				announce('درخواست شبکه در سندباکس مسدود شد.');
			});
		}
	});

	/* Keep form edits from navigating anywhere: the demo never submits. */
	document.addEventListener('submit', function (event) {
		event.preventDefault();
		announce('ارسال فرم در سندباکس غیرفعال است.');
	}, true);

	document.addEventListener('change', markDirty, true);

	window.addEventListener('beforeunload', function (event) {
		if (dirty) {
			event.preventDefault();
			event.returnValue = '';
		}
	});
})();
