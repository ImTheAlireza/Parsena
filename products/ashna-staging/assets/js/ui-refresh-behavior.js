
(function () {
	'use strict';

	/* Reveal a quiet topbar shadow only once the page starts moving. */
	var topbars = Array.prototype.slice.call(document.querySelectorAll('.ashna-topbar'));
	var ticking = false;
	function syncTopbars() {
		ticking = false;
		var y = window.pageYOffset || document.documentElement.scrollTop || 0;
		topbars.forEach(function (bar) { bar.classList.toggle('is-scrolled', y > 12); });
	}
	window.addEventListener('scroll', function () {
		if (!ticking) {
			window.requestAnimationFrame(syncTopbars);
			ticking = true;
		}
	}, { passive: true });
	syncTopbars();

	/* Keyboard access for the existing accordion; its controller keeps ownership of animation. */
	document.querySelectorAll('.ashna-accordion-trigger').forEach(function (trigger, index) {
		var card = trigger.closest('.ashna-accordion-card');
		var body = card ? card.querySelector(':scope > .ashna-accordion-body') : null;
		if (!card || !body) return;
		body.id = body.id || ('ashna-studio-panel-' + (index + 1));
		trigger.setAttribute('role', 'button');
		trigger.setAttribute('tabindex', '0');
		trigger.setAttribute('aria-controls', body.id);
		trigger.setAttribute('aria-expanded', String(card.classList.contains('is-open')));
		trigger.addEventListener('keydown', function (event) {
			if (event.key === 'Enter' || event.key === ' ') {
				event.preventDefault();
				trigger.click();
			}
		});
	});

	/* Keep ARIA state in step with the existing jQuery controllers. */
	function syncAccordionState() {
		document.querySelectorAll('.ashna-accordion-card').forEach(function (card) {
			var trigger = card.querySelector(':scope > .ashna-accordion-trigger');
			if (trigger) trigger.setAttribute('aria-expanded', String(card.classList.contains('is-open')));
		});
	}
	function syncNavState() {
		document.querySelectorAll('.ashna-nav-item[data-tab]').forEach(function (item) {
			var selected = item.classList.contains('active');
			item.setAttribute('aria-selected', String(selected));
			item.setAttribute('tabindex', selected ? '0' : '-1');
		});
		document.querySelectorAll('.ashna-panel').forEach(function (panel) {
			panel.setAttribute('aria-hidden', String(!panel.classList.contains('active')));
		});
	}
	var stateObserver = new MutationObserver(function (mutations) {
		var accordionChanged = false;
		var navChanged = false;
		mutations.forEach(function (mutation) {
			var el = mutation.target;
			if (el.classList && el.classList.contains('ashna-accordion-card')) accordionChanged = true;
			if (el.classList && (el.classList.contains('ashna-nav-item') || el.classList.contains('ashna-panel'))) navChanged = true;
		});
		if (accordionChanged) syncAccordionState();
		if (navChanged) syncNavState();
		/* The existing save controller toggles .has-unsaved on #ashna-ajax-save-btn. */
		var dirty = !!document.querySelector('#ashna-ajax-save-btn.has-unsaved, #ashna-ajax-save-btn-bottom.has-unsaved');
		document.body.classList.toggle('ashna-has-unsaved', dirty);
	});
	var app = document.querySelector('#ashna-app-shell');
	if (app) stateObserver.observe(app, { subtree: true, attributes: true, attributeFilter: ['class'] });

	/* Preserve the existing tab behavior while supporting familiar keyboard navigation. */
	document.querySelectorAll('.ashna-nav').forEach(function (nav) {
		nav.setAttribute('role', 'tablist');
		nav.addEventListener('keydown', function (event) {
			var keys = ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'];
			if (keys.indexOf(event.key) === -1) return;
			var items = Array.prototype.slice.call(nav.querySelectorAll('.ashna-nav-item[data-tab]'));
			if (!items.length) return;
			event.preventDefault();
			var current = items.indexOf(document.activeElement);
			if (current < 0) current = items.findIndex(function (item) { return item.classList.contains('active'); });
			if (current < 0) current = 0;
			var next = current;
			if (event.key === 'Home') next = 0;
			else if (event.key === 'End') next = items.length - 1;
			else {
				var rtl = getComputedStyle(nav).direction === 'rtl';
				var forward = event.key === 'ArrowDown' || event.key === (rtl ? 'ArrowLeft' : 'ArrowRight');
				next = (current + (forward ? 1 : -1) + items.length) % items.length;
			}
			items[next].focus();
			items[next].click();
			if (window.innerWidth <= 1024) items[next].scrollIntoView({ block: 'nearest', inline: 'nearest' });
		});
	});
	document.querySelectorAll('.ashna-nav-item[data-tab]').forEach(function (item) {
		item.setAttribute('role', 'tab');
		item.setAttribute('aria-controls', 'ashna-tab-' + item.getAttribute('data-tab'));
	});
	document.querySelectorAll('.ashna-panel').forEach(function (panel) {
		panel.setAttribute('role', 'tabpanel');
	});
	syncNavState();
	syncAccordionState();

	/* Keep the active destination visible in the compact horizontal navigation. */
	var tabsRoot = document.querySelector('#ashna-app-shell');
	function syncLocation() {
		var active = document.querySelector('.ashna-nav-item.active[data-tab]');
		if (active && window.innerWidth <= 1024 && !syncLocation.initial) {
			active.scrollIntoView({ block: 'nearest', inline: 'nearest' });
		}
		syncLocation.initial = false;
	}
	if (tabsRoot) {
		new MutationObserver(syncLocation).observe(tabsRoot, { subtree: true, attributes: true, attributeFilter: ['class'] });
		syncLocation.initial = true;
	}

	/* Compact Persian dates fit the seven-day chart without reducing legibility. */
	var months = {
		January: 'ژانویه', February: 'فوریه', March: 'مارس', April: 'آوریل',
		May: 'مه', June: 'ژوئن', July: 'ژوئیه', August: 'اوت',
		September: 'سپتامبر', October: 'اکتبر', November: 'نوامبر', December: 'دسامبر'
	};
	var digits = '۰۱۲۳۴۵۶۷۸۹';
	function faNumber(value) {
		return String(value).replace(/\d/g, function (d) { return digits[Number(d)]; });
	}
	document.querySelectorAll('.ashna-bar-label').forEach(function (label) {
		var text = label.textContent.trim();
		Object.keys(months).some(function (month) {
			if (text.indexOf(month) !== -1) {
				label.setAttribute('title', text);
				label.textContent = faNumber(text.replace(month, months[month]));
				return true;
			}
			return false;
		});
	});
})();
