/**
 * Rasadkhaneh Seasonal Winter Accent & Multi-Box SnowEngine
 *
 * Ported from the Ashna admin snow engine in this repository.
 * Adapted for the Rasadkhaneh admin root (#rasadkhanehRoot, data-theme, .card/.kpi targets).
 *
 * Step 4A: Core snowfall physics (SoA TypedArrays), dual Dark/Light sprite
 * palettes, reduced-motion / visibility guards, and instant header toggle
 * lifecycle persisted via localStorage.
 * Step 4B: Multi-box target registry, rounded-corner edge profiles, Gaussian snow
 * accumulation & slope relaxation, offscreen per-box caches (Dark & Light
 * snowbank palettes), scroll rect sync, and shell/topbar/wpadminbar clipping.
 * Step 4C: Reactive observers (live Dark/Light theme, tabs, accordions,
 * sidebar transitions, ResizeObserver) and safe click-to-shake guard ignoring
 * interactive form controls.
 */
(function () {
	'use strict';

	var shell = document.getElementById('rasadkhanehRoot');
	var toggleBtn = document.getElementById('rh-snow-toggle');
	if (!shell) {
		return;
	}

	var CONFIG = {
		storageKey: 'rasadkhaneh_admin_seasonal_snow',
		seenStorageKey: 'rasadkhaneh_admin_seasonal_seen',
		canvasId: 'rh-snow-canvas',
		// .kpis is the rounded card that actually wraps the KPI cells (its own
		// border-radius is what the snow profile must follow). The .kpi cells
		// themselves have square corners, so snow on them floated at the corners.
		targetSelector: [
			'.card',
			'.kpis'
		].join(', '),
		maxSnowHeight: 9.2,
		maxOverhang: 4.8,
		pileBins: 72,
		maxClumpsPerBox: 44,
		maxSpecksPerBox: 22,
		minFlakes: 85,
		maxFlakes: 220,
		areaPerFlake: 5400,
		maxPuffs: 120,
		maxDpr: 2,
		cacheRedrawInterval: 2
	};

	var motionQuery = window.matchMedia
		? window.matchMedia('(prefers-reduced-motion: reduce)')
		: null;
	var reducedMotion = !!(motionQuery && motionQuery.matches);

	var canvas = null;
	var ctx = null;
	var width = 0;
	var height = 0;
	var dpr = 1;
	var rafId = null;
	var enabled = false;
	var listenersAttached = false;
	var isVisible = !document.hidden;
	var windTarget = 0;
	var windCurrent = 0;
	var time = 0;
	var currentThemeDark = null;
	var fadeTimerId = null;
	var fadeInRafId = null;
	var fadingOut = false;
	var fadeTransitionHandler = null;

	// Multi-box target registry & geometry sync state
	var targets = [];
	var targetMap = typeof WeakMap === 'function' ? new WeakMap() : null;
	var rectSyncRafId = null;
	var targetSyncRafId = null;
	var themeObserver = null;
	var domObserver = null;
	var resizeObserver = null;
	var hoveredCardEl = null;
	var topbarEl = shell.querySelector('.topbar');
	var wpAdminBarEl = document.getElementById('wpadminbar');
	var CACHE_PAD_X = 8;
	var CACHE_PAD_TOP = Math.ceil(CONFIG.maxSnowHeight) + 8;
	var CACHE_PAD_BOTTOM = Math.ceil(CONFIG.maxOverhang) + 18;
	var CACHE_HEIGHT = Math.max(1, CACHE_PAD_TOP + CACHE_PAD_BOTTOM);
	var INTERACTIVE_GUARD_SELECTOR = [
		'input',
		'select',
		'textarea',
		'button',
		'a',
		'label',
		'summary',
		'option',
		'[role="button"]',
		'[role="switch"]',
		'[role="checkbox"]',
		'[role="radio"]',
		'[role="tab"]',
		'[tabindex]:not([tabindex="-1"])'
	].join(', ');
	var LAYOUT_TRANSITION_PROPS = {
		width: true,
		'max-width': true,
		'min-width': true,
		'flex-basis': true,
		'margin-left': true,
		'margin-right': true,
		'padding-top': true,
		height: true,
		'grid-template-columns': true,
		transform: true
	};

	// Pre-rendered snowflake sprites (3 tiny canvases: fine, crisp, soft)
	var flakeSprites = [];

	function isDarkTheme() {
		return (
			shell.getAttribute('data-theme') === 'dark'
		);
	}

	function buildFlakeSprites(isDark) {
		flakeSprites.length = 0;
		var specs = [
			{ size: 4, blur: false },
			{ size: 6, blur: false },
			{ size: 10, blur: true }
		];
		for (var i = 0; i < specs.length; i++) {
			var s = specs[i];
			var c = document.createElement('canvas');
			c.width = s.size;
			c.height = s.size;
			var g = c.getContext('2d');
			if (!g) {
				flakeSprites.push(c);
				continue;
			}
			var half = s.size * 0.5;
			if (s.blur) {
				var grad = g.createRadialGradient(half, half, 0, half, half, half);
				if (isDark) {
					grad.addColorStop(0, 'rgba(238, 248, 255, 1)');
					grad.addColorStop(0.5, 'rgba(214, 234, 252, 0.5)');
					grad.addColorStop(1, 'rgba(214, 234, 252, 0)');
				} else {
					grad.addColorStop(0, 'rgba(56, 189, 248, 0.92)');
					grad.addColorStop(0.55, 'rgba(125, 211, 252, 0.45)');
					grad.addColorStop(1, 'rgba(186, 230, 253, 0)');
				}
				g.fillStyle = grad;
			} else {
				g.fillStyle = isDark
					? 'rgba(228, 242, 255, 1)'
					: 'rgba(56, 189, 248, 0.9)';
			}
			g.beginPath();
			g.arc(half, half, s.blur ? half : half * 0.65, 0, Math.PI * 2);
			g.fill();
			flakeSprites.push(c);
		}
		currentThemeDark = !!isDark;
	}

	// Struct-of-Arrays (SoA) for falling flakes — zero object GC churn
	var flakeCount = 0;
	var fx = new Float32Array(CONFIG.maxFlakes);
	var fy = new Float32Array(CONFIG.maxFlakes);
	var fr = new Float32Array(CONFIG.maxFlakes);
	var fDepth = new Float32Array(CONFIG.maxFlakes);
	var fSpeed = new Float32Array(CONFIG.maxFlakes);
	var fAmp = new Float32Array(CONFIG.maxFlakes);
	var fFreq = new Float32Array(CONFIG.maxFlakes);
	var fPhase = new Float32Array(CONFIG.maxFlakes);
	var fAlpha = new Float32Array(CONFIG.maxFlakes);
	var fSprite = new Uint8Array(CONFIG.maxFlakes);
	var fPassFrames = new Uint8Array(CONFIG.maxFlakes);

	// Fixed-size pool for puff particles
	var pActive = new Uint8Array(CONFIG.maxPuffs);
	var px = new Float32Array(CONFIG.maxPuffs);
	var py = new Float32Array(CONFIG.maxPuffs);
	var pvx = new Float32Array(CONFIG.maxPuffs);
	var pvy = new Float32Array(CONFIG.maxPuffs);
	var pr = new Float32Array(CONFIG.maxPuffs);
	var pAlpha = new Float32Array(CONFIG.maxPuffs);
	var puffCursor = 0;
	var activePuffs = 0;

	function spawnPuff(x, y, vx, vy, radius, alpha) {
		var idx = puffCursor;
		puffCursor = (puffCursor + 1) % CONFIG.maxPuffs;
		if (!pActive[idx]) {
			activePuffs++;
		}
		pActive[idx] = 1;
		px[idx] = x;
		py[idx] = y;
		pvx[idx] = vx;
		pvy[idx] = vy;
		pr[idx] = radius;
		pAlpha[idx] = alpha;
	}

	function resetFlake(i, randomY) {
		var depth = Math.random();
		var radius = 0.45 + depth * 1.15;
		fx[i] = Math.random() * Math.max(1, width);
		fy[i] = randomY
			? Math.random() * Math.max(1, height)
			: -radius * 3 - Math.random() * 18;
		fr[i] = radius;
		fDepth[i] = depth;
		fSpeed[i] = 0.45 + depth * 1.1;
		fAmp[i] = 0.16 + depth * 0.4;
		fFreq[i] = 0.008 + Math.random() * 0.014;
		fPhase[i] = Math.random() * Math.PI * 2;
		fAlpha[i] = (currentThemeDark ? 0.14 : 0.28) + depth * (currentThemeDark ? 0.44 : 0.48);
		fSprite[i] = radius > 1.25 ? 2 : radius > 0.85 ? 1 : 0;
		fPassFrames[i] = 0;
	}

	function readSavedEnabled() {
		try {
			return window.localStorage.getItem(CONFIG.storageKey) !== '0';
		} catch (e) {
			return true;
		}
	}

	function readSavedSeen() {
		try {
			return window.localStorage.getItem(CONFIG.seenStorageKey) === '1';
		} catch (e) {
			return false;
		}
	}

	function markToggleSeen() {
		shell.classList.remove('rh-seasonal-unseen');
		if (toggleBtn) {
			toggleBtn.classList.remove('is-attention-nudge');
		}
		try {
			window.localStorage.setItem(CONFIG.seenStorageKey, '1');
		} catch (e) {}
	}

	function syncAttentionNudge() {
		var unseen = !readSavedSeen();
		shell.classList.toggle('rh-seasonal-unseen', unseen);
		if (toggleBtn) {
			toggleBtn.classList.toggle('is-attention-nudge', unseen);
		}
	}

	function writeSavedEnabled(on) {
		try {
			window.localStorage.setItem(CONFIG.storageKey, on ? '1' : '0');
		} catch (e) {}
	}

	function syncUiState(on) {
		shell.classList.toggle('is-seasonal', !!on);
		document.documentElement.classList.toggle('rh-admin-seasonal', !!on);
		if (toggleBtn) {
			toggleBtn.classList.toggle('is-active', !!on);
			toggleBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
		}
	}

	function ensureCanvas() {
		if (canvas && ctx) {
			return true;
		}
		var existing = document.getElementById(CONFIG.canvasId);
		if (existing && existing.parentNode) {
			existing.parentNode.removeChild(existing);
		}
		canvas = document.createElement('canvas');
		canvas.id = CONFIG.canvasId;
		canvas.setAttribute('aria-hidden', 'true');
		ctx = canvas.getContext('2d', { alpha: true });
		if (!ctx) {
			canvas = null;
			return false;
		}
		document.body.appendChild(canvas);
		return true;
	}

	function removeCanvas() {
		if (canvas && canvas.parentNode) {
			canvas.parentNode.removeChild(canvas);
		}
		canvas = null;
		ctx = null;
	}

	function getClipBounds() {
		var left = 0;
		var top = 0;
		var right = width;
		var bottom = height;

		if (shell) {
			var sr = shell.getBoundingClientRect();
			left = Math.max(0, sr.left);
			top = Math.max(0, sr.top);
			right = Math.min(width, sr.right);
			bottom = Math.min(height, sr.bottom);
		}

		if (!wpAdminBarEl || !wpAdminBarEl.isConnected) {
			wpAdminBarEl = document.getElementById('wpadminbar');
		}
		if (wpAdminBarEl && isElementVisibleInDom(wpAdminBarEl)) {
			var ar = wpAdminBarEl.getBoundingClientRect();
			var aCs = window.getComputedStyle ? window.getComputedStyle(wpAdminBarEl) : null;
			if (ar.height > 0 && ar.bottom > top && ar.top <= 1 && (!aCs || aCs.position === 'fixed')) {
				top = Math.max(top, ar.bottom);
			}
		}

		if (!topbarEl || !topbarEl.isConnected) {
			topbarEl = shell.querySelector('.topbar');
		}
		if (topbarEl && isElementVisibleInDom(topbarEl)) {
			var tr = topbarEl.getBoundingClientRect();
			if (tr.height > 0 && tr.bottom > top && tr.top < bottom) {
				top = Math.max(top, tr.bottom);
			}
		}

		return {
			left: left,
			top: top,
			right: right,
			bottom: bottom,
			width: Math.max(0, right - left),
			height: Math.max(0, bottom - top)
		};
	}

	function initTargetProfiles(t) {
		var bins = t.bins;
		var w = t.baseWidth > 0 ? t.baseWidth : t.rect && t.rect.width > 0 ? t.rect.width : 320;
		var rLeft = t.borderTopLeftRadius || 0;
		var rRight = t.borderTopRightRadius || 0;
		var insetLeft = t.insetLeft || 0;
		var insetRight = t.insetRight || 0;
		var fadeLenL = Math.max(16, rLeft * 0.85);
		var fadeLenR = Math.max(16, rRight * 0.85);
		var p1 = Math.random() * Math.PI * 2;
		var p2 = Math.random() * Math.PI * 2;
		var p3 = Math.random() * Math.PI * 2;
		var p4 = Math.random() * Math.PI * 2;
		var p5 = Math.random() * Math.PI * 2;
		var d1 = Math.random() * Math.PI * 2;
		var d2 = Math.random() * Math.PI * 2;
		var d3 = Math.random() * Math.PI * 2;
		var wl1 = 170 + Math.random() * 45;
		var wl2 = 95 + Math.random() * 30;
		var wl3 = 46 + Math.random() * 16;
		var wl4 = 22 + Math.random() * 8;
		var pw1 = 135 + Math.random() * 45;
		var pw2 = 64 + Math.random() * 24;
		var driftBias = (Math.random() - 0.5) * 0.24;

		t.pile.fill(0);
		if (t.renderPile) {
			t.renderPile.fill(0);
		}
		t.clumpCount = 0;
		t.speckCount = 0;
		t.maxH = 0;
		t.renderMaxH = 0;
		t.fillSum = 0;
		t.capSum = 0;
		t.fillLimit = 0.76 + Math.random() * 0.18;
		t.isFull = false;
		t.needsRelax = false;
		t.needsGrowth = false;
		t.dirty = true;

		for (var i = 0; i < bins; i++) {
			var u = i / (bins - 1);
			var xPx = u * w;
			var octaves =
				0.24 * Math.sin((xPx / wl1) * Math.PI * 2 + p1) +
				0.22 * Math.sin((xPx / wl2) * Math.PI * 2 + p2) +
				0.17 * Math.sin((xPx / wl3) * Math.PI * 2 + p3) +
				0.11 * Math.cos((xPx / wl4) * Math.PI * 2 + p4);
			var patchSignal =
				0.72 +
				0.22 * Math.sin((xPx / pw1) * Math.PI * 2 + p5) +
				0.14 * Math.cos((xPx / pw2) * Math.PI * 2 + d1);
			var patchFactor = Math.max(0.45, Math.min(1.06, patchSignal));
			var mound = Math.max(
				0.28,
				Math.min(1.04, (0.74 + driftBias * (u - 0.5) + octaves * 0.78) * patchFactor)
			);

			var factor = 1;
			if (t.baseWidth > 0 || (t.rect && t.rect.width > 0)) {
				if (xPx <= insetLeft || xPx >= w - insetRight) {
					factor = 0;
				} else {
					if (xPx < insetLeft + fadeLenL) {
						var kL = (xPx - insetLeft) / fadeLenL;
						factor *= kL * kL * (3 - 2 * kL);
					}
					if (xPx > w - insetRight - fadeLenR) {
						var kR = (w - insetRight - xPx) / fadeLenR;
						factor *= kR * kR * (3 - 2 * kR);
					}
				}
			} else {
				var edgeFade = 0.065;
				if (u < edgeFade) {
					var uL = u / edgeFade;
					factor = uL * uL * (3 - 2 * uL);
				} else if (u > 1 - edgeFade) {
					var uR = (1 - u) / edgeFade;
					factor = uR * uR * (3 - 2 * uR);
				}
			}

			var capVal = Math.min(CONFIG.maxSnowHeight, CONFIG.maxSnowHeight * mound * factor);
			t.cap[i] = capVal;
			t.capSum += capVal;

			var drip =
				0.45 +
				0.32 * Math.sin((xPx / 115) * Math.PI * 2 + d1) +
				0.26 * Math.sin((xPx / 58) * Math.PI * 2 + d2) +
				0.2 * Math.cos((xPx / 29) * Math.PI * 2 + d3);
			t.overhang[i] = Math.max(0.12, Math.min(1.15, drip));

			t.jitter[i] =
				0.42 * Math.sin((xPx / 15) * Math.PI * 2 + p4) +
				(Math.random() - 0.5) * 0.55;
		}
	}

	function computeAdaptiveBins(baseWidth) {
		var minBins = CONFIG.pileBins;
		var maxBins = 240;
		if (!baseWidth || baseWidth <= 0) {
			return minBins;
		}
		return Math.max(minBins, Math.min(maxBins, Math.round(baseWidth / 3.5)));
	}

	function computeTopEdgeDrops(t) {
		var bins = t.bins;
		var w = t.baseWidth > 0 ? t.baseWidth : t.rect ? t.rect.width : 0;
		if (w <= 0) {
			t.insetLeft = 0;
			t.insetRight = 0;
			t.edgeDrops.fill(0);
			return;
		}
		var cs = window.getComputedStyle ? window.getComputedStyle(t.el) : null;
		var rLeft = cs ? parseFloat(cs.borderTopLeftRadius) || 0 : 0;
		var rRight = cs ? parseFloat(cs.borderTopRightRadius) || 0 : 0;
		var maxR = w * 0.25;
		rLeft = Math.min(rLeft, maxR);
		rRight = Math.min(rRight, maxR);
		t.borderTopLeftRadius = rLeft;
		t.borderTopRightRadius = rRight;
		t.insetLeft = rLeft > 0 ? Math.min(rLeft * 0.34, w * 0.12) : 0;
		t.insetRight = rRight > 0 ? Math.min(rRight * 0.34, w * 0.12) : 0;

		for (var i = 0; i < bins; i++) {
			var x = (i / (bins - 1)) * w;
			var drop = 0;
			if (rLeft > 0 && x < rLeft) {
				var dxL = rLeft - x;
				drop = rLeft - Math.sqrt(Math.max(0, rLeft * rLeft - dxL * dxL));
			} else if (rRight > 0 && x > w - rRight) {
				var dxR = x - (w - rRight);
				drop = rRight - Math.sqrt(Math.max(0, rRight * rRight - dxR * dxR));
			}
			t.edgeDrops[i] = drop;
		}
	}

	function ensureTargetBins(t, baseWidth) {
		var desired = computeAdaptiveBins(baseWidth);
		if (desired === t.bins) {
			return false;
		}
		var oldBins = t.bins;
		var oldPile = t.pile;
		var oldRenderPile = t.renderPile;
		var hadSnow = t.maxH > 0.03 || t.renderMaxH > 0.03;
		t.bins = desired;
		t.pile = new Float32Array(desired);
		t.renderPile = new Float32Array(desired);
		t.cap = new Float32Array(desired);
		t.overhang = new Float32Array(desired);
		t.jitter = new Float32Array(desired);
		t.edgeDrops = new Float32Array(desired);
		computeTopEdgeDrops(t);
		initTargetProfiles(t);
		if (hadSnow && oldBins > 1) {
			var fillSum = 0;
			var maxH = 0;
			var renderMaxH = 0;
			for (var i = 0; i < desired; i++) {
				var pos = (i / (desired - 1)) * (oldBins - 1);
				var lo = Math.floor(pos);
				var hi = Math.min(oldBins - 1, lo + 1);
				var frac = pos - lo;
				var sampled = oldPile[lo] * (1 - frac) + oldPile[hi] * frac;
				var clamped = Math.min(t.cap[i], sampled);
				t.pile[i] = clamped;
				var sampledRender = oldRenderPile
					? oldRenderPile[lo] * (1 - frac) + oldRenderPile[hi] * frac
					: sampled;
				var clampedRender = Math.min(t.cap[i], sampledRender);
				t.renderPile[i] = clampedRender;
				fillSum += clamped;
				if (clamped > maxH) {
					maxH = clamped;
				}
				if (clampedRender > renderMaxH) {
					renderMaxH = clampedRender;
				}
			}
			t.fillSum = fillSum;
			t.maxH = maxH;
			t.renderMaxH = renderMaxH;
			var fillLimit = t.fillLimit > 0 ? t.fillLimit : 0.72;
			t.isFull = t.capSum > 0 && fillSum >= t.capSum * fillLimit;
			t.needsRelax = maxH > 0.03;
			t.needsGrowth = maxH > 0.01 || renderMaxH > 0.01;
		}
		t.dirty = true;
		return true;
	}

	function resizeTargetCache(t) {
		var w = t.baseWidth > 0 ? t.baseWidth : t.rect ? t.rect.width : 0;
		if (w <= 0) {
			return;
		}
		var logicalW = Math.max(1, Math.ceil(w + CACHE_PAD_X * 2));
		var targetW = Math.max(1, Math.floor(logicalW * dpr));
		var targetH = Math.max(1, Math.floor(CACHE_HEIGHT * dpr));
		if (
			t.cacheCanvas.width !== targetW ||
			t.cacheCanvas.height !== targetH ||
			t.cacheWidth !== logicalW ||
			t.cacheDpr !== dpr
		) {
			t.cacheCanvas.width = targetW;
			t.cacheCanvas.height = targetH;
			t.padX = CACHE_PAD_X;
			t.padTop = CACHE_PAD_TOP;
			t.padBottom = CACHE_PAD_BOTTOM;
			t.cacheWidth = logicalW;
			t.cacheHeight = CACHE_HEIGHT;
			t.cacheDpr = dpr;
			if (t.cacheCtx) {
				t.cacheCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
			}
			t.dirty = true;
		}
	}

	function createTarget(el) {
		var bins = CONFIG.pileBins;
		var cacheCanvas = document.createElement('canvas');
		var cacheCtx = cacheCanvas.getContext('2d', { alpha: true });
		var t = {
			el: el,
			bins: bins,
			pile: new Float32Array(bins),
			renderPile: new Float32Array(bins),
			cap: new Float32Array(bins),
			overhang: new Float32Array(bins),
			jitter: new Float32Array(bins),
			edgeDrops: new Float32Array(bins),
			clumpU: new Float32Array(CONFIG.maxClumpsPerBox),
			clumpY: new Float32Array(CONFIG.maxClumpsPerBox),
			clumpRx: new Float32Array(CONFIG.maxClumpsPerBox),
			clumpRy: new Float32Array(CONFIG.maxClumpsPerBox),
			clumpA: new Float32Array(CONFIG.maxClumpsPerBox),
			clumpCount: 0,
			speckU: new Float32Array(CONFIG.maxSpecksPerBox),
			speckDrop: new Float32Array(CONFIG.maxSpecksPerBox),
			speckR: new Float32Array(CONFIG.maxSpecksPerBox),
			speckA: new Float32Array(CONFIG.maxSpecksPerBox),
			speckCount: 0,
			cacheCanvas: cacheCanvas,
			cacheCtx: cacheCtx,
			padX: CACHE_PAD_X,
			padTop: CACHE_PAD_TOP,
			padBottom: CACHE_PAD_BOTTOM,
			cacheWidth: 0,
			cacheHeight: CACHE_HEIGHT,
			cacheDpr: 0,
			borderTopLeftRadius: 0,
			borderTopRightRadius: 0,
			insetLeft: 0,
			insetRight: 0,
			baseWidth: 0,
			baseHeight: 0,
			scaleX: 1,
			scaleY: 1,
			trackMotion: false,
			transitionFrames: 0,
			rect: { left: 0, top: 0, right: 0, bottom: 0, width: 0, height: 0 },
			maxH: 0,
			renderMaxH: 0,
			fillSum: 0,
			capSum: 1,
			fillLimit: 0.65,
			domVisible: false,
			settleUntil: 0,
			isFull: false,
			visible: false,
			dirty: true,
			needsRelax: false,
			needsGrowth: false
		};
		initTargetProfiles(t);
		if (targetMap) {
			targetMap.set(el, t);
		}
		return t;
	}

	function depositSnow(t, x, amount) {
		if (t.isFull || t.rect.width <= 0) {
			return;
		}
		var w = t.baseWidth > 0 ? t.baseWidth : t.rect.width;
		var minU = Math.max(0.015, ((t.insetLeft || 0) + 2) / w);
		var maxU = Math.min(0.985, 1 - ((t.insetRight || 0) + 2) / w);
		var u = (x - t.rect.left) / t.rect.width;
		if (u <= minU || u >= maxU || maxU <= minU) {
			return;
		}

		var bins = t.bins;
		var centerBin = Math.max(1, Math.min(bins - 2, Math.floor(u * (bins - 1))));
		var binW = w / Math.max(1, bins - 1);
		var spreadPx = 22 + Math.random() * 16;
		var spread = Math.max(3, Math.min(16, Math.round(spreadPx / Math.max(1, binW))));
		var boost = 0.72 + Math.random() * 0.45;
		var changed = false;

		for (var offset = -spread; offset <= spread; offset++) {
			var idx = centerBin + offset;
			if (idx <= 0 || idx >= bins - 1) {
				continue;
			}
			var prev = t.pile[idx];
			var cap = t.cap[idx];
			if (cap <= 0.01 || prev >= cap) {
				continue;
			}
			var dist = offset / spread;
			var weight = Math.exp(-dist * dist * 1.95);
			var next = Math.min(cap, prev + amount * boost * weight);
			var delta = next - prev;
			if (delta > 0.001) {
				t.pile[idx] = next;
				t.fillSum += delta;
				if (next > t.maxH) {
					t.maxH = next;
				}
				changed = true;
			}
		}

		if (!changed) {
			return;
		}

		var safeMinU = Math.max(0.03, ((t.insetLeft || 0) + 6) / w);
		var safeMaxU = Math.min(0.97, 1 - ((t.insetRight || 0) + 6) / w);
		if (safeMaxU > safeMinU && t.cap[centerBin] > 0.6) {
			if (
				t.clumpCount < CONFIG.maxClumpsPerBox &&
				t.pile[centerBin] > 1.6 &&
				Math.random() < 0.28
			) {
				var ci = t.clumpCount++;
				t.clumpU[ci] = Math.max(
					safeMinU,
					Math.min(safeMaxU, u + (Math.random() - 0.5) * 0.016)
				);
				t.clumpY[ci] = (Math.random() - 0.35) * Math.min(t.pile[centerBin] * 0.5, 2.5);
				t.clumpRx[ci] = 1.2 + Math.random() * 1.8;
				t.clumpRy[ci] = 0.8 + Math.random() * 1.2;
				t.clumpA[ci] = 0.66 + Math.random() * 0.28;
			}

			if (
				t.speckCount < CONFIG.maxSpecksPerBox &&
				t.pile[centerBin] > 1.25 &&
				Math.random() < 0.2
			) {
				var si = t.speckCount++;
				t.speckU[si] = Math.max(
					safeMinU,
					Math.min(safeMaxU, u + (Math.random() - 0.5) * 0.02)
				);
				t.speckDrop[si] = 1.8 + Math.random() * (CONFIG.maxOverhang + 3.2);
				t.speckR[si] = 0.5 + Math.random() * 0.85;
				t.speckA[si] = 0.22 + Math.random() * 0.38;
			}
		}

		t.needsGrowth = true;
		t.needsRelax = true;
		var fillLimit = t.fillLimit > 0 ? t.fillLimit : 0.72;
		if (t.capSum > 0 && t.fillSum >= t.capSum * fillLimit) {
			t.isFull = true;
		}
	}

	function relaxTargetSlopes(t) {
		if (!t.needsRelax) {
			return;
		}
		var bins = t.bins;
		var maxSlope = 1.25;
		var moved = false;

		for (var i = 1; i < bins - 1; i++) {
			var cur = t.pile[i];
			var dl = cur - t.pile[i - 1];
			var dr = cur - t.pile[i + 1];
			if (dl > maxSlope) {
				var shiftL = (dl - maxSlope) * 0.26;
				var prevL = t.pile[i - 1];
				var nextL = Math.min(t.cap[i - 1], prevL + shiftL);
				var appliedL = nextL - prevL;
				t.pile[i] -= appliedL;
				t.pile[i - 1] = nextL;
				if (appliedL > 0.004) {
					moved = true;
				}
			}
			if (dr > maxSlope) {
				var shiftR = (dr - maxSlope) * 0.26;
				var prevR = t.pile[i + 1];
				var nextR = Math.min(t.cap[i + 1], prevR + shiftR);
				var appliedR = nextR - prevR;
				t.pile[i] -= appliedR;
				t.pile[i + 1] = nextR;
				if (appliedR > 0.004) {
					moved = true;
				}
			}
		}
		t.pile[0] = 0;
		t.pile[bins - 1] = 0;
		if (moved) {
			t.needsGrowth = true;
		} else {
			t.needsRelax = false;
		}
	}

	function advanceTargetGrowth(t) {
		if (!t.needsGrowth) {
			return;
		}
		var bins = t.bins;
		var maxRenderH = 0;
		var changed = false;
		var stillGrowing = false;

		if (reducedMotion) {
			for (var r = 0; r < bins; r++) {
				if (Math.abs(t.pile[r] - t.renderPile[r]) > 0.001) {
					t.renderPile[r] = t.pile[r];
					changed = true;
				}
				if (t.renderPile[r] > maxRenderH) {
					maxRenderH = t.renderPile[r];
				}
			}
			t.renderMaxH = maxRenderH;
			t.needsGrowth = false;
			if (changed) {
				t.dirty = true;
			}
			return;
		}

		for (var i = 0; i < bins; i++) {
			var targetH = t.pile[i];
			var curH = t.renderPile[i];
			var diff = targetH - curH;
			if (diff > 0.002) {
				var stepUp = Math.min(diff, Math.max(0.009, diff * 0.048));
				curH += stepUp;
				t.renderPile[i] = curH;
				changed = true;
				if (targetH - curH > 0.002) {
					stillGrowing = true;
				}
			} else if (diff < -0.002) {
				var stepDown = Math.max(diff, Math.min(-0.008, diff * 0.06));
				curH += stepDown;
				t.renderPile[i] = curH;
				changed = true;
				if (curH - targetH > 0.002) {
					stillGrowing = true;
				}
			} else if (curH !== targetH) {
				t.renderPile[i] = targetH;
				changed = true;
			}
			if (curH > maxRenderH) {
				maxRenderH = curH;
			}
		}

		t.renderMaxH = maxRenderH;
		t.needsGrowth = stillGrowing;
		if (changed) {
			t.dirty = true;
		}
	}

	var segXBuf = new Float32Array(256);
	var segTopBuf = new Float32Array(256);
	var segBotBuf = new Float32Array(256);

	function redrawTargetCache(t) {
		var g = t.cacheCtx;
		if (!g) {
			t.dirty = false;
			return;
		}
		var bins = t.bins;
		var w = t.baseWidth > 0 ? t.baseWidth : t.rect.width;
		var padX = t.padX;
		var baseTop = t.padTop;

		g.clearRect(0, 0, t.cacheWidth, t.cacheHeight);
		var renderPile = t.renderPile || t.pile;
		if (t.renderMaxH < 0.02 || w <= 0 || t.cacheWidth <= 0) {
			t.dirty = false;
			return;
		}

		var isDark = currentThemeDark === null ? isDarkTheme() : currentThemeDark;
		var minSafeU = (t.insetLeft || 0) / w;
		var maxSafeU = 1 - (t.insetRight || 0) / w;
		g.save();

		// 1) Stray frost specks below the messy snow lip (fade in only once local bank deepens)
		for (var sIdx = 0; sIdx < t.speckCount; sIdx++) {
			var su = t.speckU[sIdx];
			if (su <= minSafeU || su >= maxSafeU) {
				continue;
			}
			var sBin = Math.floor(su * (bins - 1));
			var sLocalH = renderPile[sBin];
			if (t.cap[sBin] <= 0.1 || sLocalH <= 1.2) {
				continue;
			}
			var speckFade = Math.min(1, (sLocalH - 1.2) / 1.5);
			var sx = padX + su * w;
			var sy = baseTop + t.edgeDrops[sBin] + t.speckDrop[sIdx];
			g.fillStyle =
				(isDark ? 'rgba(232, 244, 255, ' : 'rgba(134, 189, 236, ') +
				(t.speckA[sIdx] * speckFade).toFixed(3) +
				')';
			g.beginPath();
			g.arc(sx, sy, t.speckR[sIdx], 0, Math.PI * 2);
			g.fill();
		}

		// 2) Main smooth, corner-tapered snowbank segments with progressive optical & geometry ramp
		var bankGrad = g.createLinearGradient(
			0,
			baseTop - CONFIG.maxSnowHeight,
			0,
			baseTop + CONFIG.maxOverhang
		);
		if (isDark) {
			bankGrad.addColorStop(0, 'rgba(248, 252, 255, 0.98)');
			bankGrad.addColorStop(0.55, 'rgba(224, 238, 252, 0.94)');
			bankGrad.addColorStop(1, 'rgba(176, 206, 234, 0.9)');
		} else {
			bankGrad.addColorStop(0, 'rgba(255, 255, 255, 0.98)');
			bankGrad.addColorStop(0.52, 'rgba(226, 240, 254, 0.96)');
			bankGrad.addColorStop(1, 'rgba(178, 212, 242, 0.92)');
		}

		var lipScaleBase = Math.max(1.2, CONFIG.maxSnowHeight * 0.35);
		var scanIdx = 0;
		while (scanIdx < bins) {
			while (scanIdx < bins && (renderPile[scanIdx] <= 0.018 || t.cap[scanIdx] <= 0.01)) {
				scanIdx++;
			}
			if (scanIdx >= bins) {
				break;
			}
			var segStart = scanIdx;
			while (scanIdx < bins && renderPile[scanIdx] > 0.018 && t.cap[scanIdx] > 0.01) {
				scanIdx++;
			}
			var segEnd = scanIdx - 1;
			var anchorL = Math.max(0, segStart - 1);
			var anchorR = Math.min(bins - 1, segEnd + 1);
			var count = anchorR - anchorL + 1;
			if (count < 3) {
				continue;
			}
			if (count > segXBuf.length) {
				segXBuf = new Float32Array(count + 16);
				segTopBuf = new Float32Array(count + 16);
				segBotBuf = new Float32Array(count + 16);
			}

			var segPeakH = 0;
			for (var k = 0; k < count; k++) {
				var idx = anchorL + k;
				var u = idx / (bins - 1);
				segXBuf[k] = padX + u * w;
				if (k === 0 || k === count - 1) {
					var pinchY = baseTop + t.edgeDrops[idx] + 0.68;
					segTopBuf[k] = pinchY;
					segBotBuf[k] = pinchY;
				} else {
					var h = renderPile[idx];
					if (h > segPeakH) {
						segPeakH = h;
					}
					var jit = h > 0.8 ? t.jitter[idx] * Math.min(1, (h - 0.8) / 3.2) : 0;
					var clampedH = Math.min(CONFIG.maxSnowHeight + 1, Math.max(0, h + jit));
					segTopBuf[k] = baseTop + t.edgeDrops[idx] + 0.68 - clampedH;
					var cornerTaper = Math.min(1, t.cap[idx] / lipScaleBase) * Math.min(1, h / 1.2);
					var lipProgress = h > 0.55 ? Math.min(1, (h - 0.55) / 2.6) : 0;
					var lip =
						lipProgress > 0
							? Math.min(
									CONFIG.maxOverhang,
									h * 0.46 * t.overhang[idx] * lipProgress * cornerTaper
							  )
							: 0;
					segBotBuf[k] = baseTop + t.edgeDrops[idx] + 0.72 + lip;
				}
			}

			if (segPeakH < 0.02) {
				continue;
			}
			var segOpacity = Math.min(1, Math.pow(segPeakH / 1.4, 0.78));

			g.save();
			g.globalAlpha = segOpacity;
			g.beginPath();
			g.moveTo(segXBuf[0], segTopBuf[0]);
			for (var tk = 1; tk < count - 1; tk++) {
				var tmx = (segXBuf[tk] + segXBuf[tk + 1]) * 0.5;
				var tmy = (segTopBuf[tk] + segTopBuf[tk + 1]) * 0.5;
				g.quadraticCurveTo(segXBuf[tk], segTopBuf[tk], tmx, tmy);
			}
			g.lineTo(segXBuf[count - 1], segTopBuf[count - 1]);
			for (var bk = count - 2; bk >= 1; bk--) {
				var bmx = (segXBuf[bk] + segXBuf[bk - 1]) * 0.5;
				var bmy = (segBotBuf[bk] + segBotBuf[bk - 1]) * 0.5;
				g.quadraticCurveTo(segXBuf[bk], segBotBuf[bk], bmx, bmy);
			}
			g.closePath();

			if (isDark) {
				g.shadowColor = 'rgba(6, 12, 26, 0.5)';
				g.shadowBlur = 2.5;
				g.shadowOffsetY = 1;
			} else {
				g.shadowColor = 'rgba(15, 42, 74, 0.24)';
				g.shadowBlur = 3;
				g.shadowOffsetY = 1;
			}
			g.fillStyle = bankGrad;
			g.fill();

			g.shadowColor = 'transparent';
			if (!isDark) {
				g.strokeStyle = 'rgba(120, 174, 224, ' + (0.55 * segOpacity).toFixed(3) + ')';
				g.lineWidth = 0.85;
				g.stroke();
			}
			g.restore();
		}

		// 3) Organic snow clumps on the crust (fade in once snowbank settles deeper)
		for (var cIdx = 0; cIdx < t.clumpCount; cIdx++) {
			var cu = t.clumpU[cIdx];
			if (cu <= minSafeU || cu >= maxSafeU) {
				continue;
			}
			var cBin = Math.floor(cu * (bins - 1));
			var ch = renderPile[cBin];
			if (ch <= 1.55 || t.cap[cBin] <= 0.1) {
				continue;
			}
			var clumpFade = Math.min(1, (ch - 1.55) / 1.6);
			var cx = padX + cu * w;
			var cy = baseTop + t.edgeDrops[cBin] + 1 - ch * 0.62 + t.clumpY[cIdx] * clumpFade;
			g.fillStyle =
				(isDark ? 'rgba(242, 249, 255, ' : 'rgba(234, 246, 255, ') +
				(t.clumpA[cIdx] * clumpFade).toFixed(3) +
				')';
			g.beginPath();
			g.ellipse(cx, cy, t.clumpRx[cIdx], t.clumpRy[cIdx], 0, 0, Math.PI * 2);
			g.fill();
		}

		// 4) Smooth frosty ridge highlight (fades in gradually per ridge segment)
		var hScan = 1;
		while (hScan < bins - 1) {
			while (hScan < bins - 1 && (renderPile[hScan] < 0.85 || t.cap[hScan] <= 0.01)) {
				hScan++;
			}
			if (hScan >= bins - 1) {
				break;
			}
			var hStart = hScan;
			var hPeak = 0;
			while (hScan < bins - 1 && renderPile[hScan] >= 0.85 && t.cap[hScan] > 0.01) {
				if (renderPile[hScan] > hPeak) {
					hPeak = renderPile[hScan];
				}
				hScan++;
			}
			var hEnd = hScan - 1;
			if (hEnd - hStart < 1) {
				continue;
			}
			var ridgeAlpha = Math.min(1, (hPeak - 0.85) / 2.0);
			if (ridgeAlpha <= 0.02) {
				continue;
			}
			g.save();
			g.globalAlpha = ridgeAlpha;
			g.beginPath();
			var hFirstX = padX + (hStart / (bins - 1)) * w;
			var hFirstVal = renderPile[hStart];
			var hFirstJit = t.jitter[hStart] * Math.min(1, Math.max(0, hFirstVal - 0.8) / 3.2);
			var hFirstC = Math.min(CONFIG.maxSnowHeight + 1, Math.max(0, hFirstVal + hFirstJit));
			var hFirstY = baseTop + t.edgeDrops[hStart] + 1.15 - hFirstC;
			g.moveTo(hFirstX, hFirstY);
			var prevX = hFirstX;
			var prevY = hFirstY;
			for (var hi = hStart + 1; hi <= hEnd; hi++) {
				var hx = padX + (hi / (bins - 1)) * w;
				var hVal = renderPile[hi];
				var hJit = t.jitter[hi] * Math.min(1, Math.max(0, hVal - 0.8) / 3.2);
				var hClamped = Math.min(CONFIG.maxSnowHeight + 1, Math.max(0, hVal + hJit));
				var hy = baseTop + t.edgeDrops[hi] + 1.15 - hClamped;
				g.quadraticCurveTo(prevX, prevY, (prevX + hx) * 0.5, (prevY + hy) * 0.5);
				prevX = hx;
				prevY = hy;
			}
			g.lineTo(prevX, prevY);
			g.strokeStyle = isDark ? 'rgba(255, 255, 255, 0.65)' : 'rgba(255, 255, 255, 0.92)';
			g.lineWidth = 1;
			g.stroke();
			g.restore();
		}

		g.restore();
		t.dirty = false;
	}

	function isElementVisibleInDom(el) {
		if (!el || !el.isConnected) {
			return false;
		}
		if (el.offsetParent !== null) {
			return true;
		}
		if (window.getComputedStyle) {
			var cs = window.getComputedStyle(el);
			return cs.position === 'fixed' && cs.display !== 'none' && cs.visibility !== 'hidden';
		}
		return false;
	}

	function syncDynamicTargetRect(t) {
		if (!t || !t.el || !t.el.isConnected) {
			return;
		}
		var r = t.el.getBoundingClientRect();
		if (r.width <= 0 || r.height <= 0) {
			return;
		}
		t.rect.left = r.left;
		t.rect.top = r.top;
		t.rect.right = r.right;
		t.rect.bottom = r.bottom;
		t.rect.width = r.width;
		t.rect.height = r.height;
		t.scaleX = t.baseWidth > 0 ? r.width / t.baseWidth : 1;
		t.scaleY = t.baseHeight > 0 ? r.height / t.baseHeight : 1;
		if (t.transitionFrames > 0) {
			t.transitionFrames--;
		}
	}

	function updateTargetRects() {
		var clip = getClipBounds();
		var now = Date.now();
		for (var i = 0; i < targets.length; i++) {
			var t = targets[i];
			if (!isElementVisibleInDom(t.el)) {
				if (t.domVisible && (t.maxH >= 0.05 || t.fillSum > 0)) {
					initTargetProfiles(t);
					redrawTargetCache(t);
				}
				t.domVisible = false;
				t.visible = false;
				t.settleUntil = 0;
				continue;
			}
			var r = t.el.getBoundingClientRect();
			if (r.width <= 0 || r.height <= 0) {
				if (t.domVisible && (t.maxH >= 0.05 || t.fillSum > 0)) {
					initTargetProfiles(t);
					redrawTargetCache(t);
				}
				t.domVisible = false;
				t.visible = false;
				t.settleUntil = 0;
				continue;
			}
			var justEnteredDom = !t.domVisible;
			t.domVisible = true;
			if (justEnteredDom) {
				t.settleUntil = reducedMotion ? 0 : now + 340;
			}
			var rawBaseW = t.el.offsetWidth > 0 ? t.el.offsetWidth : r.width;
			var rawBaseH = t.el.offsetHeight > 0 ? t.el.offsetHeight : r.height;
			var hadBaseWidth = t.baseWidth > 0;
			var baseWidthChanged = Math.abs(rawBaseW - t.baseWidth) > 0.5;
			var cs = window.getComputedStyle ? window.getComputedStyle(t.el) : null;
			t.baseWidth = rawBaseW;
			t.baseHeight = rawBaseH;
			t.rect.left = r.left;
			t.rect.top = r.top;
			t.rect.right = r.right;
			t.rect.bottom = r.bottom;
			t.rect.width = r.width;
			t.rect.height = r.height;
			t.scaleX = rawBaseW > 0 ? r.width / rawBaseW : 1;
			t.scaleY = rawBaseH > 0 ? r.height / rawBaseH : 1;
			t.trackMotion = !!(
				(cs && cs.animationName && cs.animationName !== 'none')
			);

			if (baseWidthChanged || t.cacheWidth === 0) {
				computeTopEdgeDrops(t);
				var binsChanged = ensureTargetBins(t, rawBaseW);
				if (!binsChanged && (!hadBaseWidth || t.maxH < 0.05)) {
					initTargetProfiles(t);
				}
				resizeTargetCache(t);
			}

			t.visible =
				r.bottom > clip.top &&
				r.top < clip.bottom &&
				r.right > clip.left &&
				r.left < clip.right;
		}
	}

	function syncTargets() {
		var nodes = shell.querySelectorAll(CONFIG.targetSelector);
		var nextTargets = [];
		for (var i = 0; i < nodes.length; i++) {
			var el = nodes[i];
			var existing = targetMap ? targetMap.get(el) : null;
			if (!existing) {
				existing = createTarget(el);
			}
			nextTargets.push(existing);
		}
		targets = nextTargets;
		updateTargetRects();
	}

	function findTargetByElement(el) {
		if (!el) {
			return null;
		}
		if (targetMap) {
			return targetMap.get(el) || null;
		}
		for (var i = 0; i < targets.length; i++) {
			if (targets[i].el === el) {
				return targets[i];
			}
		}
		return null;
	}

	function shakeOffTarget(t) {
		if (!t) {
			return;
		}
		var visualPile = t.renderPile || t.pile;
		var visualMaxH = t.renderMaxH || t.maxH;
		if (!reducedMotion && t.visible && t.rect.width > 0 && visualMaxH >= 0.18) {
			var bins = t.bins;
			var clip = getClipBounds();
			for (var i = 1; i < bins - 1; i += 3) {
				var h = visualPile[i];
				if (h > 0.18) {
					var u = i / (bins - 1);
					var sx = t.rect.left + u * t.rect.width;
					var sy = t.rect.top + (t.edgeDrops[i] - h * 0.5) * (t.scaleY || 1);
					if (sy >= clip.top - 4 && sy <= clip.bottom + 4) {
						spawnPuff(
							sx,
							sy,
							(Math.random() - 0.5) * 1.9 + windCurrent * 0.85,
							-0.7 - Math.random() * 1.5,
							0.7 + Math.random() * 1.2,
							0.6 + Math.random() * 0.32
						);
					}
				}
			}
		}
		initTargetProfiles(t);
		t.settleUntil = 0;
		redrawTargetCache(t);
	}

	function clearAll() {
		for (var i = 0; i < targets.length; i++) {
			var t = targets[i];
			if (t.maxH >= 0.08 || t.renderMaxH >= 0.08 || t.fillSum > 0) {
				shakeOffTarget(t);
			}
		}
		if (enabled && reducedMotion) {
			renderFrame();
		}
	}

	function scheduleRectSync() {
		if (!enabled || rectSyncRafId !== null || targetSyncRafId !== null) {
			return;
		}
		rectSyncRafId = window.requestAnimationFrame(function () {
			rectSyncRafId = null;
			if (!enabled) {
				return;
			}
			updateTargetRects();
			if (reducedMotion) {
				renderFrame();
			}
		});
	}

	function scheduleTargetSync() {
		if (!enabled || targetSyncRafId !== null) {
			return;
		}
		if (rectSyncRafId !== null) {
			window.cancelAnimationFrame(rectSyncRafId);
			rectSyncRafId = null;
		}
		targetSyncRafId = window.requestAnimationFrame(function () {
			targetSyncRafId = null;
			if (!enabled) {
				return;
			}
			syncTargets();
			if (reducedMotion) {
				renderFrame();
			}
		});
	}

	function onShellClick(e) {
		if (!enabled || !e || !e.target) {
			return;
		}
		var el = e.target.nodeType === 3 ? e.target.parentElement : e.target;
		if (!el || typeof el.closest !== 'function') {
			return;
		}
		if (el.isContentEditable || el.closest(INTERACTIVE_GUARD_SELECTOR)) {
			return;
		}
		var card = el.closest(CONFIG.targetSelector);
		if (!card || !shell.contains(card)) {
			return;
		}
		var t = findTargetByElement(card);
		if (t && (t.maxH >= 0.08 || t.renderMaxH >= 0.08 || t.fillSum > 0)) {
			shakeOffTarget(t);
			if (reducedMotion) {
				renderFrame();
			}
		}
	}

	function onShellPointerOver(e) {
		if (!enabled || !e || !e.target) {
			return;
		}
		var el = e.target.nodeType === 3 ? e.target.parentElement : e.target;
		if (!el || typeof el.closest !== 'function') {
			return;
		}
		var card = el.closest(CONFIG.targetSelector);
		hoveredCardEl = card && shell.contains(card) ? card : null;
	}

	function onShellPointerOut(e) {
		if (!enabled || !hoveredCardEl) {
			return;
		}
		var next = e && e.relatedTarget ? (e.relatedTarget.nodeType === 3 ? e.relatedTarget.parentElement : e.relatedTarget) : null;
		if (!next || typeof next.closest !== 'function') {
			hoveredCardEl = null;
			return;
		}
		var nextCard = next.closest(CONFIG.targetSelector);
		hoveredCardEl = nextCard && shell.contains(nextCard) ? nextCard : null;
	}

	function onShellTransitionRun(e) {
		if (!enabled || !e || !e.target || e.target.nodeType !== 1) {
			return;
		}
		if (e.propertyName === 'transform' || !e.propertyName) {
			var t = findTargetByElement(e.target);
			if (t) {
				t.transitionFrames = 45;
			}
		}
	}

	function onShellTransitionEnd(e) {
		if (!enabled || !e) {
			return;
		}
		if (e.target && e.target.nodeType === 1) {
			var t = findTargetByElement(e.target);
			if (t) {
				t.transitionFrames = 0;
				syncDynamicTargetRect(t);
			}
		}
		if (!e.propertyName || LAYOUT_TRANSITION_PROPS[e.propertyName]) {
			scheduleTargetSync();
		}
	}

	function onShellAnimationEnd(e) {
		if (!enabled || !e || !e.target || e.target.nodeType !== 1) {
			return;
		}
		var animEl = e.target;
		var settled = false;
		for (var i = 0; i < targets.length; i++) {
			var t = targets[i];
			if (
				t.settleUntil > 0 &&
				(t.el === animEl || (typeof animEl.contains === 'function' && animEl.contains(t.el)))
			) {
				t.settleUntil = 0;
				syncDynamicTargetRect(t);
				settled = true;
			}
		}
		if (settled && reducedMotion) {
			renderFrame();
		}
	}

	function observeResizeContainers() {
		if (!resizeObserver) {
			return;
		}
		resizeObserver.disconnect();
		resizeObserver.observe(shell);
		var regions = shell.querySelectorAll('.content');
		for (var i = 0; i < regions.length; i++) {
			resizeObserver.observe(regions[i]);
		}
	}

	function attachObservers() {
		if (typeof window.MutationObserver === 'function') {
			if (!themeObserver) {
				themeObserver = new window.MutationObserver(function () {
					if (!enabled) {
						return;
					}
					rebuildForTheme();
					scheduleTargetSync();
				});
				themeObserver.observe(shell, {
					attributes: true,
					attributeFilter: ['class', 'data-theme']
				});
				if (document.documentElement) {
					themeObserver.observe(document.documentElement, {
						attributes: true,
						attributeFilter: ['class']
					});
				}
			}

			if (!domObserver) {
				domObserver = new window.MutationObserver(function (mutations) {
					if (!enabled) {
						return;
					}
					for (var i = 0; i < mutations.length; i++) {
						var m = mutations[i];
						if (m.target === canvas) {
							continue;
						}
						if (m.type === 'childList') {
							observeResizeContainers();
						}
						scheduleTargetSync();
						break;
					}
				});
				domObserver.observe(shell, {
					childList: true,
					subtree: true,
					attributes: true,
					attributeFilter: ['class', 'hidden', 'style', 'open', 'aria-expanded', 'aria-hidden']
				});
			}
		}

		if (typeof window.ResizeObserver === 'function' && !resizeObserver) {
			resizeObserver = new window.ResizeObserver(function () {
				if (enabled) {
					scheduleTargetSync();
				}
			});
			observeResizeContainers();
		}
	}

	function detachObservers() {
		if (themeObserver) {
			themeObserver.disconnect();
			themeObserver = null;
		}
		if (domObserver) {
			domObserver.disconnect();
			domObserver = null;
		}
		if (resizeObserver) {
			resizeObserver.disconnect();
			resizeObserver = null;
		}
	}

	function resizeCanvas() {
		if (!canvas || !ctx) {
			return;
		}
		dpr = Math.min(window.devicePixelRatio || 1, CONFIG.maxDpr);
		width = window.innerWidth;
		height = window.innerHeight;
		canvas.width = Math.floor(width * dpr);
		canvas.height = Math.floor(height * dpr);
		ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

		var targetFlakes = Math.max(
			CONFIG.minFlakes,
			Math.min(CONFIG.maxFlakes, Math.floor((width * height) / CONFIG.areaPerFlake))
		);
		if (flakeCount === 0) {
			flakeCount = targetFlakes;
			for (var i = 0; i < flakeCount; i++) {
				resetFlake(i, true);
			}
		} else if (targetFlakes > flakeCount) {
			for (var j = flakeCount; j < targetFlakes; j++) {
				resetFlake(j, true);
			}
			flakeCount = targetFlakes;
		} else {
			flakeCount = targetFlakes;
		}

		updateTargetRects();
		for (var tIdx = 0; tIdx < targets.length; tIdx++) {
			resizeTargetCache(targets[tIdx]);
		}
	}

	function renderFrame() {
		if ((!enabled && !fadingOut) || !ctx || !isVisible) {
			rafId = null;
			return;
		}

		ctx.clearRect(0, 0, width, height);
		var clip = getClipBounds();
		if (clip.width <= 0 || clip.height <= 0) {
			if (!reducedMotion) {
				rafId = window.requestAnimationFrame(renderFrame);
			} else {
				rafId = null;
			}
			return;
		}

		ctx.save();
		ctx.beginPath();
		ctx.rect(clip.left, clip.top, clip.width, clip.height);
		ctx.clip();

		time += 1;
		windCurrent += (windTarget - windCurrent) * 0.03;
		var gentleBreeze = Math.sin(time * 0.004) * 0.32;
		var canRedrawCache = time % CONFIG.cacheRedrawInterval === 0;
		var canRelax = time % 6 === 0;

		var nowMs = Date.now();
		// 1) Ease settled snow growth and blit caches for visible boxes (O(1) drawImage per box)
		for (var ti = 0; ti < targets.length; ti++) {
			var box = targets[ti];
			if (!box.visible) {
				continue;
			}
			if (box.settleUntil > 0 && nowMs >= box.settleUntil) {
				box.settleUntil = 0;
				syncDynamicTargetRect(box);
			}
			if (!reducedMotion && (box.trackMotion || box.el === hoveredCardEl || box.transitionFrames > 0)) {
				syncDynamicTargetRect(box);
			}
			if (!reducedMotion && canRelax && box.needsRelax) {
				relaxTargetSlopes(box);
			}
			if (box.needsGrowth) {
				advanceTargetGrowth(box);
			}
			if (box.dirty && (canRedrawCache || reducedMotion)) {
				redrawTargetCache(box);
			}
			if (box.settleUntil === 0 && box.renderMaxH >= 0.02 && box.cacheWidth > 0) {
				var sx = box.scaleX || 1;
				var sy = box.scaleY || 1;
				ctx.drawImage(
					box.cacheCanvas,
					box.rect.left - box.padX * sx,
					box.rect.top - box.padTop * sy,
					box.cacheWidth * sx,
					box.cacheHeight * sy
				);
			}
		}

		// 2) Update, collide with visible top surfaces below clip.top, and draw falling flakes
		for (var i = 0; i < flakeCount; i++) {
			var x = fx[i];
			var y = fy[i];

			if (!reducedMotion) {
				var prevY = y;
				var depth = fDepth[i];
				y += fSpeed[i];
				x +=
					Math.sin(time * fFreq[i] + fPhase[i]) * fAmp[i] +
					(gentleBreeze + windCurrent) * (0.4 + depth * 0.8);

				var landed = false;
				if (fPassFrames[i] > 0) {
					fPassFrames[i]--;
				} else if (depth < 0.92) {
					for (var bi = 0; bi < targets.length; bi++) {
						var bt = targets[bi];
						if (!bt.visible || bt.settleUntil > nowMs || bt.isFull) {
							continue;
						}
						var tr = bt.rect;
						var maxCorner = Math.max(bt.borderTopLeftRadius, bt.borderTopRightRadius);
						var insetL = (bt.insetLeft || 0) * (bt.scaleX || 1);
						var insetR = (bt.insetRight || 0) * (bt.scaleX || 1);
						if (
							tr.top < clip.top - maxCorner - 4 ||
							x < tr.left + insetL + 2 ||
							x > tr.right - insetR - 2 ||
							y < tr.top - CONFIG.maxSnowHeight - 2 ||
							prevY > tr.top + maxCorner + 4
						) {
							continue;
						}
						var u = (x - tr.left) / tr.width;
						var bBins = bt.bins;
						var bin = Math.max(0, Math.min(bBins - 1, Math.floor(u * (bBins - 1))));
						if (bt.cap[bin] <= 0.01) {
							continue;
						}
						var surfacePile = bt.renderPile || bt.pile;
						var surfaceY = tr.top + (bt.edgeDrops[bin] - surfacePile[bin]) * (bt.scaleY || 1);
						if (surfaceY >= clip.top - 2 && prevY <= surfaceY + 2 && y >= surfaceY) {
							if (Math.random() < 0.56) {
								depositSnow(bt, x, 0.24 + fr[i] * 0.26);
								resetFlake(i, false);
								landed = true;
								break;
							}
							fPassFrames[i] = 8;
							break;
						}
					}
				}
				if (landed) {
					continue;
				}

				if (y - fr[i] * 2 > height) {
					resetFlake(i, false);
					continue;
				}
				if (x > width + 10) {
					x = -10;
				} else if (x < -10) {
					x = width + 10;
				}

				fx[i] = x;
				fy[i] = y;
			}

			var sprite = flakeSprites[fSprite[i]];
			if (sprite && sprite.width > 0) {
				var drawSize = sprite.width * 0.5;
				ctx.globalAlpha = fAlpha[i];
				ctx.drawImage(sprite, x - drawSize * 0.5, y - drawSize * 0.5, drawSize, drawSize);
			}
		}

		if (activePuffs > 0) {
			var puffSprite = flakeSprites[1];
			if (puffSprite && puffSprite.width > 0) {
				for (var k = 0; k < CONFIG.maxPuffs; k++) {
					if (!pActive[k]) {
						continue;
					}
					px[k] += pvx[k];
					py[k] += pvy[k];
					pvy[k] += 0.05;
					pAlpha[k] -= 0.014;
					if (pAlpha[k] <= 0) {
						pActive[k] = 0;
						activePuffs--;
						continue;
					}
					var d = pr[k] * 2;
					ctx.globalAlpha = pAlpha[k];
					ctx.drawImage(puffSprite, px[k] - pr[k], py[k] - pr[k], d, d);
				}
			}
		}

		ctx.globalAlpha = 1;
		ctx.restore();

		if (!reducedMotion) {
			rafId = window.requestAnimationFrame(renderFrame);
		} else {
			rafId = null;
		}
	}

	function startLoop() {
		if (rafId !== null) {
			window.cancelAnimationFrame(rafId);
			rafId = null;
		}
		if ((enabled || fadingOut) && isVisible) {
			renderFrame();
		}
	}

	function onPointerMove(e) {
		if (!width) {
			return;
		}
		windTarget = (e.clientX / width - 0.5) * 1.5;
	}

	function onPointerLeave() {
		windTarget = 0;
	}

	function onWindowResize() {
		if (!enabled && !fadingOut) {
			return;
		}
		resizeCanvas();
		if (reducedMotion) {
			renderFrame();
		}
	}

	function onVisibilityChange() {
		isVisible = !document.hidden;
		if ((enabled || fadingOut) && isVisible && !reducedMotion && rafId === null) {
			startLoop();
		}
	}

	function attachListeners() {
		if (listenersAttached) {
			return;
		}
		window.addEventListener('pointermove', onPointerMove, { passive: true });
		window.addEventListener('pointerleave', onPointerLeave, { passive: true });
		window.addEventListener('resize', onWindowResize);
		document.addEventListener('scroll', scheduleRectSync, { passive: true, capture: true });
		document.addEventListener('visibilitychange', onVisibilityChange);
		shell.addEventListener('click', onShellClick);
		shell.addEventListener('pointerover', onShellPointerOver, { passive: true });
		shell.addEventListener('pointerout', onShellPointerOut, { passive: true });
		shell.addEventListener('transitionrun', onShellTransitionRun);
		shell.addEventListener('transitionend', onShellTransitionEnd);
		shell.addEventListener('transitioncancel', onShellTransitionEnd);
		shell.addEventListener('animationend', onShellAnimationEnd);
		attachObservers();
		listenersAttached = true;
	}

	function detachListeners() {
		if (!listenersAttached) {
			return;
		}
		window.removeEventListener('pointermove', onPointerMove);
		window.removeEventListener('pointerleave', onPointerLeave);
		window.removeEventListener('resize', onWindowResize);
		document.removeEventListener('scroll', scheduleRectSync, { capture: true });
		document.removeEventListener('visibilitychange', onVisibilityChange);
		shell.removeEventListener('click', onShellClick);
		shell.removeEventListener('pointerover', onShellPointerOver);
		shell.removeEventListener('pointerout', onShellPointerOut);
		shell.removeEventListener('transitionrun', onShellTransitionRun);
		shell.removeEventListener('transitionend', onShellTransitionEnd);
		shell.removeEventListener('transitioncancel', onShellTransitionEnd);
		shell.removeEventListener('animationend', onShellAnimationEnd);
		detachObservers();
		listenersAttached = false;
	}

	function rebuildForTheme() {
		var isDark = isDarkTheme();
		if (currentThemeDark !== isDark || flakeSprites.length === 0) {
			buildFlakeSprites(isDark);
			for (var i = 0; i < flakeCount; i++) {
				fAlpha[i] =
					(isDark ? 0.14 : 0.28) + fDepth[i] * (isDark ? 0.44 : 0.48);
			}
			for (var tIdx = 0; tIdx < targets.length; tIdx++) {
				targets[tIdx].dirty = true;
			}
			if (enabled && reducedMotion) {
				renderFrame();
			}
		}
	}

	function cancelFadeTransitions() {
		if (fadeTimerId !== null) {
			window.clearTimeout(fadeTimerId);
			fadeTimerId = null;
		}
		if (fadeInRafId !== null) {
			window.cancelAnimationFrame(fadeInRafId);
			fadeInRafId = null;
		}
		if (fadeTransitionHandler && canvas) {
			canvas.removeEventListener('transitionend', fadeTransitionHandler);
			fadeTransitionHandler = null;
		}
		fadingOut = false;
	}

	function scheduleFadeIn() {
		if (!canvas) {
			return;
		}
		void canvas.offsetWidth;
		fadeInRafId = window.requestAnimationFrame(function () {
			fadeInRafId = null;
			if (canvas && enabled && !fadingOut) {
				canvas.classList.add('is-fading-in');
			}
		});
	}

	function finalizeDisableCleanup() {
		cancelFadeTransitions();
		if (rafId !== null) {
			window.cancelAnimationFrame(rafId);
			rafId = null;
		}
		if (rectSyncRafId !== null) {
			window.cancelAnimationFrame(rectSyncRafId);
			rectSyncRafId = null;
		}
		if (targetSyncRafId !== null) {
			window.cancelAnimationFrame(targetSyncRafId);
			targetSyncRafId = null;
		}
		detachListeners();
		removeCanvas();
		hoveredCardEl = null;
		targets = [];
		targetMap = typeof WeakMap === 'function' ? new WeakMap() : null;
		flakeCount = 0;
		puffCursor = 0;
		activePuffs = 0;
		pActive.fill(0);
		windTarget = 0;
		windCurrent = 0;
	}

	function enable() {
		syncUiState(true);
		writeSavedEnabled(true);
		if (fadingOut && canvas) {
			cancelFadeTransitions();
			enabled = true;
			isVisible = !document.hidden;
			scheduleFadeIn();
			if (!reducedMotion && rafId === null && isVisible) {
				startLoop();
			}
			return;
		}
		if (enabled) {
			return;
		}
		cancelFadeTransitions();
		if (!ensureCanvas()) {
			return;
		}
		enabled = true;
		isVisible = !document.hidden;
		buildFlakeSprites(isDarkTheme());
		flakeCount = 0;
		puffCursor = 0;
		activePuffs = 0;
		pActive.fill(0);
		attachListeners();
		resizeCanvas();
		syncTargets();
		startLoop();
		scheduleFadeIn();
	}

	function disable() {
		syncUiState(false);
		writeSavedEnabled(false);
		if (!enabled && !fadingOut) {
			finalizeDisableCleanup();
			return;
		}
		if (fadingOut) {
			return;
		}
		enabled = false;
		if (!canvas) {
			finalizeDisableCleanup();
			return;
		}
		cancelFadeTransitions();
		fadingOut = true;
		canvas.classList.remove('is-fading-in');
		fadeTransitionHandler = function (e) {
			if (e && e.target === canvas && e.propertyName === 'opacity' && fadingOut) {
				finalizeDisableCleanup();
			}
		};
		canvas.addEventListener('transitionend', fadeTransitionHandler);
		fadeTimerId = window.setTimeout(
			function () {
				if (fadingOut) {
					finalizeDisableCleanup();
				}
			},
			reducedMotion ? 200 : 460
		);
	}

	function destroy() {
		syncUiState(false);
		writeSavedEnabled(false);
		enabled = false;
		finalizeDisableCleanup();
	}

	function toggle() {
		if (enabled) {
			disable();
		} else {
			enable();
		}
		return enabled;
	}

	if (toggleBtn) {
		toggleBtn.addEventListener('click', function () {
			markToggleSeen();
			toggle();
		});
	}

	if (motionQuery) {
		var onMotionChange = function (e) {
			reducedMotion = !!e.matches;
			if (!enabled) {
				return;
			}
			if (reducedMotion) {
				if (rafId !== null) {
					window.cancelAnimationFrame(rafId);
					rafId = null;
				}
				renderFrame();
			} else if (rafId === null) {
				startLoop();
			}
		};
		if (typeof motionQuery.addEventListener === 'function') {
			motionQuery.addEventListener('change', onMotionChange);
		} else if (typeof motionQuery.addListener === 'function') {
			motionQuery.addListener(onMotionChange);
		}
	}

	window.RasadkhanehSnowEngine = {
		config: CONFIG,
		enable: enable,
		disable: disable,
		toggle: toggle,
		isEnabled: function () {
			return enabled;
		},
		rebuildForTheme: rebuildForTheme,
		refreshTargets: syncTargets,
		clearAll: clearAll,
		destroy: destroy
	};

	function boot() {
		var saved = readSavedEnabled();
		syncUiState(saved);
		syncAttentionNudge();
		if (saved) {
			enable();
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
