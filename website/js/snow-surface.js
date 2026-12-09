/**
 * Landing & site snow — a standalone port of the product's "Seasonal Winter
 * Accent" effect (plugin: assets/js/seasonal-snow.js, v3.2.0).
 *
 * Same behaviour as the plugin:
 *   • canvas snowfall with the identical sprite palette, depth ramp, speed,
 *     sway, pointer-driven wind and area-based density;
 *   • flakes land on cards/surfaces and pile up as soft snow banks with
 *     rounded edges and slope relaxation;
 *   • clicking a card shakes its snow off; the toggle button turns it on/off
 *     and the choice is remembered per browser;
 *   • respects prefers-reduced-motion and pauses on hidden tabs.
 *
 * Differences are only integration details (selectors, storage key, canvas
 * class) because the plugin shell does not exist outside WordPress.
 */
(function () {
	'use strict';

	var CONFIG = {
		storageKey: 'parsena_snow',
		canvasId: 'ashna-snow-canvas',
		maxDpr: 2,
		minFlakes: 85,
		maxFlakes: 240,
		areaPerFlake: 5200,
		windMax: 0.5,
		pileBins: 56,
		maxSnowHeight: 8,
		maxOverhang: 4,
		targetSelector: [
			'.ashna-card',
			'.ashna-kpi-card',
			'.ashna-page-hero',
			'.ashna-preview-box',
			'.feature',
			'.integration-card',
			'.pillar',
			'.pain-card',
			'.faq-item',
			'.final-card',
			'.honesty-box',
			'.checklist-wrap',
			'.proof-bar',
			'.admin-tour',
			'.card',
			'.phil-card',
			'.comm-box',
			'.nav-links'
		].join(', ')
	};

	var motionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
	var reducedMotion = !!(motionQuery && motionQuery.matches);

	var canvas = null;
	var ctx = null;
	var width = 0;
	var height = 0;
	var dpr = 1;
	var rafId = null;
	var enabled = false;
	var isVisible = !document.hidden;
	var time = 0;
	var windTarget = 0;
	var windCurrent = 0;
	var sprites = [];
	var darkPalette = null;

	var PAD_X = 10;
	var MAX_PILE_PX = 9;

	/* ---------------- flakes (typed arrays) ---------------- */
	var count = 0;
	var fx, fy, fr, fDepth, fSpeed, fAmp, fFreq, fPhase, fAlpha, fSprite;

	function isDark() {
		if (document.documentElement.getAttribute('data-theme') === 'dark') {
			return true;
		}
		return !!(document.querySelector('#ashna-app-shell.is-dark'));
	}

	function buildSprites(dark) {
		sprites.length = 0;
		var specs = [{ size: 4, blur: false }, { size: 6, blur: false }, { size: 10, blur: true }];
		for (var i = 0; i < specs.length; i++) {
			var s = specs[i];
			var c = document.createElement('canvas');
			c.width = s.size;
			c.height = s.size;
			var g = c.getContext('2d');
			var half = s.size * 0.5;
			if (s.blur) {
				var grad = g.createRadialGradient(half, half, 0, half, half, half);
				if (dark) {
					grad.addColorStop(0, 'rgba(238,248,255,1)');
					grad.addColorStop(0.5, 'rgba(214,234,252,0.5)');
					grad.addColorStop(1, 'rgba(214,234,252,0)');
				} else {
					grad.addColorStop(0, 'rgba(56,189,248,0.92)');
					grad.addColorStop(0.55, 'rgba(125,211,252,0.45)');
					grad.addColorStop(1, 'rgba(186,230,253,0)');
				}
				g.fillStyle = grad;
			} else {
				g.fillStyle = dark ? 'rgba(228,242,255,1)' : 'rgba(56,189,248,0.9)';
			}
			g.beginPath();
			g.arc(half, half, half * (s.blur ? 1 : 0.65), 0, Math.PI * 2);
			g.fill();
			sprites.push(c);
		}
		darkPalette = !!dark;
	}

	function resetFlake(i, randomY) {
		var depth = Math.random();
		var radius = 0.45 + depth * 1.15;
		fx[i] = Math.random() * Math.max(1, width);
		fy[i] = randomY ? Math.random() * Math.max(1, height) : -radius * 3 - Math.random() * 18;
		fr[i] = radius;
		fDepth[i] = depth;
		fSpeed[i] = 0.45 + depth * 1.1;
		fAmp[i] = 0.16 + depth * 0.4;
		fFreq[i] = 0.008 + Math.random() * 0.014;
		fPhase[i] = Math.random() * Math.PI * 2;
		fAlpha[i] = (darkPalette ? 0.14 : 0.28) + depth * (darkPalette ? 0.44 : 0.48);
		fSprite[i] = radius > 1.25 ? 2 : radius > 0.85 ? 1 : 0;
	}

	function allocFlakes(target) {
		var prev = fx ? { fx: fx, fy: fy, fr: fr, fDepth: fDepth, fSpeed: fSpeed, fAmp: fAmp, fFreq: fFreq, fPhase: fPhase, fAlpha: fAlpha, fSprite: fSprite } : null;
		var keep = prev ? Math.min(target, prev.fx.length) : 0;
		fx = new Float32Array(target); fy = new Float32Array(target); fr = new Float32Array(target);
		fDepth = new Float32Array(target); fSpeed = new Float32Array(target); fAmp = new Float32Array(target);
		fFreq = new Float32Array(target); fPhase = new Float32Array(target); fAlpha = new Float32Array(target);
		fSprite = new Uint8Array(target);
		for (var k = 0; k < keep; k++) {
			fx[k] = prev.fx[k]; fy[k] = prev.fy[k]; fr[k] = prev.fr[k];
			fDepth[k] = prev.fDepth[k]; fSpeed[k] = prev.fSpeed[k]; fAmp[k] = prev.fAmp[k];
			fFreq[k] = prev.fFreq[k]; fPhase[k] = prev.fPhase[k]; fAlpha[k] = prev.fAlpha[k];
			fSprite[k] = prev.fSprite[k];
		}
		for (var i = keep; i < target; i++) {
			resetFlake(i, true);
		}
		count = target;
	}

	/* ---------------- surfaces that collect snow ---------------- */
	var targets = [];
	var seen = typeof WeakSet === 'function' ? new WeakSet() : null;

	function makeTarget(el) {
		var bins = CONFIG.pileBins;
		var cache = document.createElement('canvas');
		return {
			el: el,
			bins: bins,
			pile: new Float32Array(bins),
			rect: { left: 0, top: 0, right: 0, bottom: 0, width: 0, height: 0 },
			visible: false,
			radius: 0,
			cache: cache,
			cacheCtx: cache.getContext('2d'),
			cacheW: 0,
			cacheH: 0,
			dirty: true,
			seed: Math.random() * 100
		};
	}

	function syncTargets() {
		var els = document.querySelectorAll(CONFIG.targetSelector);
		for (var i = 0; i < els.length; i++) {
			var el = els[i];
			if (el.closest('#ashna-app-shell')) {
				continue; /* the embedded product panel keeps the plugin's own skin */
			}
			if (seen) {
				if (seen.has(el)) {
					continue;
				}
				seen.add(el);
			}
			targets.push(makeTarget(el));
		}
	}

	function syncRects() {
		for (var i = 0; i < targets.length; i++) {
			var t = targets[i];
			var r = t.el.getBoundingClientRect();
			t.rect.left = r.left;
			t.rect.top = r.top;
			t.rect.right = r.right;
			t.rect.bottom = r.bottom;
			t.rect.width = r.width;
			t.rect.height = r.height;
			var radius = parseFloat(window.getComputedStyle(t.el).borderTopLeftRadius) || 0;
			t.radius = radius;
			t.visible = r.width > 40 && r.height > 24 && r.bottom > -80 && r.top < height + 80;
		}
	}

	function deposit(t, localX, amount) {
		var rel = Math.max(0, Math.min(1, localX / Math.max(1, t.rect.width)));
		var idx = Math.floor(rel * (t.bins - 1));
		var spread = 2;
		for (var k = -spread; k <= spread; k++) {
			var at = idx + k;
			if (at < 0 || at >= t.bins) {
				continue;
			}
			var w = Math.exp(-(k * k) / 2.6);
			t.pile[at] += amount * w;
			if (t.pile[at] > CONFIG.maxSnowHeight) {
				t.pile[at] = CONFIG.maxSnowHeight;
			}
			if (k !== 0 && t.pile[at] > CONFIG.maxSnowHeight - 1.4) {
				t.pile[idx] = Math.min(CONFIG.maxSnowHeight + CONFIG.maxOverhang, t.pile[idx] + amount * 0.18);
			}
		}
		t.dirty = true;
	}

	function relax(t) {
		for (var pass = 0; pass < 1; pass++) {
			for (var i = 1; i < t.bins; i++) {
				var d = t.pile[i] - t.pile[i - 1];
				if (Math.abs(d) > 0.55) {
					var move = (Math.abs(d) - 0.55) * 0.18 * (d > 0 ? 1 : -1);
					t.pile[i] -= move;
					t.pile[i - 1] += move;
				}
			}
		}
	}

	function shake(t) {
		for (var i = 0; i < t.bins; i++) {
			t.pile[i] *= 0.35;
		}
		relax(t);
		t.dirty = true;
	}

	function redraw(t) {
		var w = Math.max(1, Math.ceil(t.rect.width + PAD_X * 2));
		var h = MAX_PILE_PX + CONFIG.maxOverhang + 14;
		if (t.cacheW !== w || t.cacheH !== h) {
			t.cache.width = Math.floor(w * Math.min(dpr, 2));
			t.cache.height = Math.floor(h * Math.min(dpr, 2));
			t.cacheW = w;
			t.cacheH = h;
		}
		var g = t.cacheCtx;
		if (!g) {
			return;
		}
		g.setTransform(1, 0, 0, 1, 0, 0);
		g.clearRect(0, 0, t.cache.width, t.cache.height);
		var scale = Math.min(dpr, 2);
		g.setTransform(scale, 0, 0, scale, 0, 0);

		var binW = (t.rect.width + PAD_X * 2) / (t.bins - 1);
		var baseY = h - 2;
		var dark = isDark();
		var top = dark ? 'rgba(242,250,255,0.96)' : 'rgba(255,255,255,0.99)';
		var bottom = dark ? 'rgba(196,222,246,0.72)' : 'rgba(191,226,250,0.86)';
		var shade = dark ? 'rgba(148,180,212,0.30)' : 'rgba(148,197,235,0.35)';

		for (var i = 0; i < t.bins; i++) {
			var pile = t.pile[i];
			if (pile < 0.15) {
				continue;
			}
			var cx = PAD_X + i * binW;
			var grown = Math.min(1, pile / CONFIG.maxSnowHeight);
			var rx = binW * (0.95 + ((i * 53 + t.seed) % 7) / 30);
			var ry = Math.max(1.1, pile * (0.62 + ((i * 29 + t.seed) % 5) / 24));
			var y = baseY - ry * 0.35;
			var grad = g.createLinearGradient(0, y - ry, 0, y + ry);
			grad.addColorStop(0, top);
			grad.addColorStop(0.72, top);
			grad.addColorStop(1, bottom);
			g.fillStyle = grad;
			g.beginPath();
			g.ellipse(cx, y, rx, ry, 0, 0, Math.PI * 2);
			g.fill();
			if (grown > 0.55) {
				g.fillStyle = shade;
				g.beginPath();
				g.ellipse(cx, y + ry * 0.55, rx * 0.82, ry * 0.32, 0, 0, Math.PI * 2);
				g.fill();
			}
		}
	}

	/* ---------------- canvas + loop ---------------- */
	function ensureCanvas() {
		if (canvas && ctx) {
			return true;
		}
		canvas = document.createElement('canvas');
		canvas.id = CONFIG.canvasId;
		canvas.className = 'ashna-snow-canvas-surface';
		canvas.setAttribute('aria-hidden', 'true');
		ctx = canvas.getContext('2d', { alpha: true });
		if (!ctx) {
			canvas = null;
			return false;
		}
		document.body.appendChild(canvas);
		return true;
	}

	function resize() {
		if (!canvas || !ctx) {
			return;
		}
		dpr = Math.min(window.devicePixelRatio || 1, CONFIG.maxDpr);
		width = window.innerWidth;
		height = window.innerHeight;
		canvas.width = Math.floor(width * dpr);
		canvas.height = Math.floor(height * dpr);
		ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
		var want = Math.max(CONFIG.minFlakes, Math.min(CONFIG.maxFlakes, Math.floor((width * height) / CONFIG.areaPerFlake)));
		allocFlakes(want);
		syncRects();
		for (var i = 0; i < targets.length; i++) {
			redraw(targets[i]);
		}
	}

	function land(px, py, prevY) {
		for (var i = 0; i < targets.length; i++) {
			var t = targets[i];
			if (!t.visible || t.rect.height < 24) {
				continue;
			}
			if (px < t.rect.left - 6 || px > t.rect.right + 6) {
				continue;
			}
			if (prevY <= t.rect.top + 2 && py >= t.rect.top + 2) {
				deposit(t, px - t.rect.left, 0.34);
				return true;
			}
		}
		return false;
	}

	function frame() {
		if (!ctx || !enabled) {
			rafId = null;
			return;
		}
		ctx.clearRect(0, 0, width, height);
		time += 1 / 60;
		for (var i = 0; i < count; i++) {
			var prevY = fy[i];
			fx[i] += Math.sin(time * fFreq[i] * 60 + fPhase[i]) * fAmp[i] + windCurrent * fDepth[i];
			fy[i] += fSpeed[i];
			if (fx[i] < -14) {
				fx[i] = width + 14;
			} else if (fx[i] > width + 14) {
				fx[i] = -14;
			}
			if (fy[i] - fr[i] > height + 6) {
				resetFlake(i, false);
				continue;
			}
			if (land(fx[i], fy[i], prevY)) {
				resetFlake(i, false);
				continue;
			}
			ctx.globalAlpha = fAlpha[i];
			var sprite = sprites[fSprite[i]];
			if (sprite) {
				ctx.drawImage(sprite, fx[i] - fr[i], fy[i] - fr[i], fr[i] * 2, fr[i] * 2);
			}
		}
		ctx.globalAlpha = 1;
		windCurrent += (windTarget - windCurrent) * 0.02;
		windTarget *= 0.996;

		for (var k = 0; k < targets.length; k++) {
			var t = targets[k];
			if (!t.visible) {
				continue;
			}
			if (t.dirty) {
				relax(t);
				redraw(t);
				t.dirty = false;
			}
			ctx.drawImage(t.cache, 0, 0, t.cache.width, t.cache.height, t.rect.left - PAD_X, t.rect.top + 3 - t.cacheH, t.cacheW, t.cacheH);
		}
		rafId = window.requestAnimationFrame(frame);
	}

	function start() {
		if (rafId === null && enabled && isVisible && !reducedMotion) {
			rafId = window.requestAnimationFrame(frame);
		}
	}

	function stop() {
		if (rafId !== null) {
			window.cancelAnimationFrame(rafId);
			rafId = null;
		}
	}

	/* ---------------- lifecycle ---------------- */
	function readSaved() {
		try {
			var value = window.localStorage.getItem(CONFIG.storageKey);
			if (value === '0') {
				return false;
			}
			if (value === '1') {
				return true;
			}
		} catch (e) {}
		return !reducedMotion;
	}

	function writeSaved(on) {
		try {
			window.localStorage.setItem(CONFIG.storageKey, on ? '1' : '0');
		} catch (e) {}
	}

	function syncButton() {
		var btn = document.querySelector('[data-snow-toggle]');
		if (btn) {
			btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
			btn.classList.toggle('is-snow-on', enabled);
		}
	}

	function enable() {
		if (enabled) {
			return;
		}
		enabled = true;
		document.documentElement.classList.add('is-snowing');
		if (!reducedMotion && ensureCanvas()) {
			buildSprites(isDark());
			syncTargets();
			resize();
			start();
		}
		syncButton();
	}

	function disable() {
		enabled = false;
		document.documentElement.classList.remove('is-snowing');
		stop();
		if (canvas && canvas.parentNode) {
			canvas.parentNode.removeChild(canvas);
		}
		canvas = null;
		ctx = null;
		syncButton();
	}

	function toggle() {
		if (enabled) {
			disable();
			writeSaved(false);
		} else {
			enable();
			writeSaved(true);
		}
		return enabled;
	}

	window.AshnaLandingSnow = {
		enable: enable,
		disable: disable,
		toggle: toggle,
		isEnabled: function () {
			return enabled;
		},
		shakeAll: function () {
			for (var i = 0; i < targets.length; i++) {
				shake(targets[i]);
			}
		},
		refresh: function () {
			if (enabled) {
				resize();
			}
		}
	};

	if (motionQuery) {
		var onMotion = function (e) {
			reducedMotion = !!e.matches;
			if (reducedMotion) {
				stop();
			} else if (enabled) {
				start();
			}
		};
		if (typeof motionQuery.addEventListener === 'function') {
			motionQuery.addEventListener('change', onMotion);
		} else if (typeof motionQuery.addListener === 'function') {
			motionQuery.addListener(onMotion);
		}
	}

	document.addEventListener('visibilitychange', function () {
		isVisible = !document.hidden;
		if (isVisible) {
			start();
		} else {
			stop();
		}
	}, { passive: true });

	window.addEventListener('resize', function () {
		if (enabled) {
			resize();
		}
	}, { passive: true });
	document.addEventListener('scroll', function () {
		if (enabled) {
			syncRects();
		}
	}, { passive: true, capture: true });
	window.addEventListener('pointermove', function (e) {
		windTarget = Math.max(-CONFIG.windMax, Math.min(CONFIG.windMax, ((e.clientX / Math.max(1, window.innerWidth)) - 0.5) * 1.6));
	}, { passive: true });

	document.addEventListener('click', function (e) {
		var el = e.target;
		if (!el || !el.closest) {
			return;
		}
		var btn = el.closest('[data-snow-toggle]');
		if (btn) {
			e.preventDefault();
			toggle();
			return;
		}
		var surface = el.closest(CONFIG.targetSelector);
		if (!surface) {
			return;
		}
		for (var i = 0; i < targets.length; i++) {
			if (targets[i].el === surface) {
				shake(targets[i]);
			}
		}
	}, true);

	function boot() {
		syncTargets();
		if (readSaved()) {
			enable();
		} else {
			syncButton();
		}
		window.setTimeout(function () {
			if (enabled) {
				resize();
			}
		}, 500);
		if (document.fonts && document.fonts.ready && document.fonts.ready.then) {
			document.fonts.ready.then(function () {
				if (enabled) {
					resize();
				}
			});
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
