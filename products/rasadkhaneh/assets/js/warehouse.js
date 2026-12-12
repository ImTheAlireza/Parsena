/**
 * Rasadkhaneh Warehouse Desk & Barcode Scanner (Phase 1: Inventory, HID Scanner & Stock Ledger).
 */
(function (global) {
  'use strict';

  const getSB = () => global.RASADKHANEH || {};
  const $ = (s, ctx = document) => ctx.querySelector(s);
  const $$ = (s, ctx = document) => Array.from(ctx.querySelectorAll(s));

  const state = {
    tab: 'inventory',
    mode: 'in', // in | out | set | lookup
    filter: 'all',
    category: 0,
    search: '',
    page: 1,
    totalPages: 1,
    rows: [],
    categoriesLoaded: false,
    ledgerPage: 1,
    ledgerTotalPages: 1,
    ledgerReason: 'all',
    ledgerSearch: '',
    soundEnabled: true,
    lastScan: null,
    bound: false,
    busy: false,
    // Phase 2: Camera & Pick-and-Pack
    camStream: null,
    camTimer: null,
    camFacing: 'environment',
    camLastCode: '',
    camLastAt: 0,
    packOrders: [],
    packSearch: '',
    activePackOrder: null,
    packSaveSeq: 0,
    // Phase 3: Batch Audit & Label Print
    dirtyStock: {},
    labelProduct: null,
  };

  /* ================= Helpers ================= */
  function fa(n) {
    if (n === null || n === undefined || n === '') return '—';
    return String(n).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[Number(d)]);
  }

  function normalizeCode(raw) {
    return String(raw == null ? '' : raw)
      .replace(/[۰-۹]/g, ch => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(ch)))
      .replace(/[٠-٩]/g, ch => String('٠١٢٣٤٥٦٧٨٩'.indexOf(ch)))
      .trim();
  }

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function showToast(msg, type) {
    if (typeof global.RasadkhanehToast === 'function') {
      global.RasadkhanehToast(msg, type === 'error' ? 'error' : 'auto');
      return;
    }
    const box = $('#toast');
    const msgEl = $('#toastMsg');
    if (msgEl) {
      msgEl.textContent = String(msg || '');
    } else if (box) {
      box.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg><span id="toastMsg"></span>';
      const created = $('#toastMsg');
      if (created) created.textContent = String(msg || '');
    }
    if (box) {
      box.classList.toggle('is-error', type === 'error');
      box.classList.add('show');
      clearTimeout(showToast._t);
      showToast._t = setTimeout(() => box.classList.remove('show'), 2800);
    }
  }

  let whAudioCtx = null;
  function playBeep(kind) {
    if (!state.soundEnabled) return;
    try {
      const Ctx = global.AudioContext || global.webkitAudioContext;
      if (!Ctx) return;
      if (!whAudioCtx) whAudioCtx = new Ctx();
      if (whAudioCtx.state === 'suspended') whAudioCtx.resume();
      const now = whAudioCtx.currentTime;
      const osc = whAudioCtx.createOscillator();
      const gain = whAudioCtx.createGain();
      if (kind === 'ok') {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(1046.5, now);
        osc.frequency.setValueAtTime(1318.5, now + 0.06);
        gain.gain.setValueAtTime(0.12, now);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.16);
        osc.connect(gain);
        gain.connect(whAudioCtx.destination);
        osc.start(now);
        osc.stop(now + 0.17);
      } else {
        osc.type = 'sawtooth';
        osc.frequency.setValueAtTime(220, now);
        osc.frequency.setValueAtTime(160, now + 0.1);
        gain.gain.setValueAtTime(0.11, now);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.24);
        osc.connect(gain);
        gain.connect(whAudioCtx.destination);
        osc.start(now);
        osc.stop(now + 0.25);
      }
    } catch (e) {}
  }

  async function api(action, data = {}) {
    const body = new URLSearchParams();
    body.set('action', action);
    body.set('nonce', getSB().nonce || '');
    Object.entries(data).forEach(([k, v]) => {
      if (v !== undefined && v !== null) body.set(k, String(v));
    });
    const res = await fetch(getSB().ajaxUrl || '/wp-admin/admin-ajax.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString(),
    });
    const json = await res.json();
    if (!json || !json.success) {
      const err = new Error((json && json.data && json.data.message) || 'خطا در ارتباط با سرور');
      err.code = json && json.data && json.data.code;
      throw err;
    }
    return json.data;
  }

  function focusScannerIfLocked() {
    const chk = $('#whAutoFocusChk');
    const sec = $('#section-warehouse');
    if (chk && chk.checked && sec && sec.classList.contains('active')) {
      const inp = $('#whScanInput');
      if (inp) {
        inp.focus();
        inp.select();
      }
    }
  }

  /* ================= Renderers ================= */
  function renderKpis(k) {
    if (!k) return;
    const set = (id, val) => { const el = $(id); if (el) el.textContent = val; };
    set('#whKpiTotal', fa(k.totalSkus || 0));
    set('#whTabInvCnt', fa(k.totalSkus || 0));
    set('#whKpiUnits', `${fa(k.totalUnits || 0)} عدد`);
    set('#whKpiLow', fa(k.lowStock || 0));
    set('#whKpiOut', fa(k.outOfStock || 0));
    set('#whKpiToday', fa(k.todayMovements || 0));
  }

  function renderCategories(cats) {
    if (state.categoriesLoaded || !Array.isArray(cats)) return;
    const sel = $('#whCatSelect');
    if (!sel) return;
    sel.innerHTML = '<option value="0">همه دسته‌بندی‌ها</option>' +
      cats.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
    state.categoriesLoaded = true;
  }

  function renderInventoryRows(rows) {
    const tbody = $('#whInventoryBody');
    if (!tbody) return;
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="wh-empty">محصولی با این فیلتر یافت نشد.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(r => {
      const thumbHtml = r.thumb
        ? `<img class="wh-prod-thumb" src="${esc(r.thumb)}" alt="" loading="lazy">`
        : `<div class="wh-prod-thumb"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/></svg></div>`;
      const origQty = r.manageStock && r.stockQty !== null ? r.stockQty : 0;
      const qtyVal = state.dirtyStock[r.id] !== undefined ? state.dirtyStock[r.id] : origQty;
      const stCls = `is-${esc(r.stateKey || 'instock')}`;
      return `
        <tr data-wh-pid="${r.id}" class="${state.dirtyStock[r.id] !== undefined ? 'is-dirty' : ''}">
          <td>
            <div class="wh-prod-cell">
              ${thumbHtml}
              <div>
                <div class="wh-prod-name">${esc(r.name)}</div>
                ${r.variantLabel ? `<div class="wh-prod-var">${esc(r.variantLabel)}</div>` : `<div class="wh-prod-var">#${fa(r.id)}</div>`}
              </div>
            </div>
          </td>
          <td>
            <div class="wh-code-stack">
              <span class="wh-code-chip" title="بارکد فعال انبار">${esc(r.barcode)}</span>
              ${r.sku && r.sku !== r.barcode ? `<span class="wh-code-sub">SKU: ${esc(r.sku)}</span>` : ''}
            </div>
          </td>
          <td class="num">${esc(r.priceHtml || '—')}</td>
          <td><span class="wh-st ${stCls}">${esc(r.stateLabel)}</span></td>
          <td style="text-align:center">
            <div class="wh-stepper">
              <button type="button" class="wh-step-btn" data-wh-step="-1" data-wh-pid="${r.id}" title="کاهش ۱ عدد">−</button>
              <input type="number" class="rh-ctl-input num wh-step-in" data-wh-qty-input="${r.id}" min="0" max="999999" value="${qtyVal}" aria-label="تعداد موجودی">
              <button type="button" class="wh-step-btn" data-wh-step="1" data-wh-pid="${r.id}" title="افزایش ۱ عدد">+</button>
              <button type="button" class="btn wh-step-save" data-wh-save-qty="${r.id}">ثبت</button>
            </div>
          </td>
          <td>
            <div class="wh-row-acts">
              <button type="button" class="btn wh-ic-btn" data-wh-print-label="${r.id}" title="چاپ لیبل بارکد محصول" aria-label="چاپ لیبل بارکد">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2"/><rect x="7" y="14" width="10" height="7" rx="1"/></svg>
              </button>
              <button type="button" class="btn wh-ic-btn" data-wh-edit-barcode="${r.id}" data-wh-cur-barcode="${esc(r.customBarcode || '')}" title="تنظیم بارکد اختصاصی" aria-label="تنظیم بارکد اختصاصی">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M3 5v14M7 5v14M11 5v14M16 5v14M20 5v14"/></svg>
              </button>
              ${r.editUrl ? `<a class="btn wh-ic-btn" href="${esc(r.editUrl)}" target="_blank" rel="noopener" title="ویرایش محصول در ووکامرس" aria-label="ویرایش محصول"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg></a>` : ''}
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  function renderPager(elId, page, totalPages, total, kind) {
    const el = $(elId);
    if (!el) return;
    if (total <= 0) { el.innerHTML = ''; return; }
    el.innerHTML = `
      <span>نمایش صفحه <b class="num">${fa(page)}</b> از <b class="num">${fa(totalPages)}</b> (مجموع <b class="num">${fa(total)}</b> مورد)</span>
      <div class="wh-pager-btns">
        <button type="button" class="btn" data-wh-pg="${kind}:${page - 1}" ${page <= 1 ? 'disabled' : ''}>قبلی</button>
        <button type="button" class="btn" data-wh-pg="${kind}:${page + 1}" ${page >= totalPages ? 'disabled' : ''}>بعدی</button>
      </div>
    `;
  }

  function renderLedgerRows(rows) {
    const tbody = $('#whLedgerBody');
    if (!tbody) return;
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="wh-empty">هنوز تراکنش انباری ثبت نشده است.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(r => {
      const sign = r.delta > 0 ? `+${fa(r.delta)}` : fa(r.delta);
      const dCls = r.delta > 0 ? 'is-pos' : (r.delta < 0 ? 'is-neg' : '');
      return `
        <tr>
          <td class="num" style="white-space:nowrap">${esc(r.dateFa)}</td>
          <td>
            <div class="wh-prod-name">${esc(r.productName)}</div>
            <div class="wh-prod-var">${esc(r.barcode || r.sku || ('#' + r.productId))}</div>
          </td>
          <td><span class="wh-st">${esc(r.reasonLabel)}</span></td>
          <td class="num">${fa(r.oldQty)} ← <b>${fa(r.newQty)}</b></td>
          <td><span class="wh-delta-pill ${dCls} num" dir="ltr">${sign}</span></td>
          <td>
            <div style="font-weight:600;color:var(--ink)">${esc(r.userName)}</div>
            ${r.note ? `<div class="wh-prod-var">${esc(r.note)}</div>` : ''}
          </td>
        </tr>
      `;
    }).join('');
  }

  function renderSpotlight(res, isError = false) {
    const box = $('#whSpotlight');
    if (!box) return;
    box.hidden = false;
    box.classList.remove('is-ok', 'is-err');

    if (isError) {
      box.classList.add('is-err');
      box.innerHTML = `
        <div class="wh-spot-main">
          <div class="wh-spot-info">
            <b style="color:#ef4444">${esc(res.message || 'بارکد شناسایی نشد')}</b>
            <div class="wh-spot-meta">بررسی کنید SKU یا بارکد اختصاصی محصول در ووکامرس ثبت شده باشد.</div>
          </div>
        </div>
        <button type="button" class="btn" data-wh-close-spot="1">بستن</button>
      `;
      return;
    }

    if (res.mode === 'pick_variation') {
      box.innerHTML = `
        <div class="wh-var-picker">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
            <b>${esc(res.parentName)} — انتخاب متغیر برای اعمال عملیات:</b>
            <button type="button" class="btn" data-wh-close-spot="1">بستن</button>
          </div>
          <div class="wh-var-list">
            ${(res.variations || []).map(v => `
              <button type="button" class="wh-var-chip" data-wh-pick-var="${esc(v.barcode)}">
                <span>${esc(v.variantLabel || ('#' + v.id))}</span>
                <span class="wh-code-sub">${esc(v.barcode)}</span>
                <span class="wh-st is-${esc(v.stateKey)} num">${v.manageStock ? fa(v.stockQty) : '∞'}</span>
              </button>
            `).join('')}
          </div>
        </div>
      `;
      return;
    }

    const p = res.product;
    if (!p) return;
    box.classList.add('is-ok');
    const thumb = p.thumb
      ? `<img class="wh-spot-thumb" src="${esc(p.thumb)}" alt="">`
      : `<div class="wh-spot-thumb"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/></svg></div>`;
    const delta = Number(res.delta || 0);
    const deltaCls = delta > 0 ? 'is-pos' : (delta < 0 ? 'is-neg' : '');
    const deltaTxt = delta > 0 ? `+${fa(delta)}` : fa(delta);
    const canUndo = res.mode !== 'lookup' && delta !== 0;

    box.innerHTML = `
      <div class="wh-spot-main">
        ${thumb}
        <div class="wh-spot-info">
          <b>${esc(p.name)}${p.variantLabel ? ` — ${esc(p.variantLabel)}` : ''}</b>
          <div class="wh-spot-meta">
            <span>بارکد: <b dir="ltr">${esc(p.barcode)}</b></span>
            <span>موجودی فعلی: <b class="num">${p.manageStock ? fa(p.stockQty) : 'نامحدود'}</b></span>
            <span class="wh-st is-${esc(p.stateKey)}">${esc(p.stateLabel)}</span>
          </div>
        </div>
      </div>
      <div class="wh-spot-acts">
        ${res.mode !== 'lookup' ? `<span class="wh-delta-pill ${deltaCls} num">${fa(res.oldQty)} ← ${fa(res.newQty)} (${deltaTxt})</span>` : ''}
        ${canUndo ? `<button type="button" class="btn" data-wh-undo-pid="${p.id}" data-wh-undo-qty="${res.oldQty}">بازگشت به ${fa(res.oldQty)}</button>` : ''}
        <button type="button" class="btn" data-wh-print-spot="1">چاپ لیبل</button>
        <button type="button" class="btn" data-wh-close-spot="1">بستن</button>
      </div>
    `;
  }

  /* ================= Data Loaders ================= */
  async function loadDashboard() {
    const tbody = $('#whInventoryBody');
    if (tbody && !state.rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="wh-empty">در حال بارگذاری موجودی انبار…</td></tr>';
    }
    try {
      const data = await api('rasadkhaneh_warehouse_dashboard', {
        page: state.page,
        per_page: 30,
        search: state.search,
        filter: state.filter,
        category: state.category,
      });
      state.rows = data.rows || [];
      state.page = data.page || 1;
      state.totalPages = data.totalPages || 1;
      renderKpis(data.kpis);
      renderCategories(data.categories);
      renderInventoryRows(state.rows);
      renderPager('#whInvPager', state.page, state.totalPages, data.total || 0, 'inv');
    } catch (err) {
      if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="wh-empty">${esc(err.message)}</td></tr>`;
    }
  }

  async function loadLedger() {
    const tbody = $('#whLedgerBody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="wh-empty">در حال بارگذاری تراکنش‌ها…</td></tr>';
    try {
      const data = await api('rasadkhaneh_warehouse_ledger', {
        page: state.ledgerPage,
        per_page: 30,
        reason: state.ledgerReason,
        search: state.ledgerSearch,
      });
      state.ledgerPage = data.page || 1;
      state.ledgerTotalPages = data.totalPages || 1;
      renderLedgerRows(data.rows || []);
      const lCnt = $('#whTabLedgerCnt'); if (lCnt) lCnt.textContent = fa(data.total || 0);
      renderPager('#whLedgerPager', state.ledgerPage, state.ledgerTotalPages, data.total || 0, 'ledger');
    } catch (err) {
      if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="wh-empty">${esc(err.message)}</td></tr>`;
    }
  }

  async function submitScan(overrideCode) {
    if (state.busy) return;
    const inp = $('#whScanInput');
    const code = normalizeCode(overrideCode !== undefined ? overrideCode : (inp ? inp.value : ''));
    if (!code) {
      showToast('بارکد یا SKU محصول را وارد کنید', 'error');
      focusScannerIfLocked();
      return;
    }
    if (state.tab === 'pack') {
      if (inp) inp.value = '';
      await handlePackScan(code);
      focusScannerIfLocked();
      return;
    }
    const qtyEl = $('#whScanQty');
    const noteEl = $('#whScanNote');
    const amount = Math.max(0, parseInt(qtyEl ? qtyEl.value : '1', 10) || 0);
    const note = noteEl ? noteEl.value.trim() : '';

    state.busy = true;
    const btn = $('#whScanSubmitBtn');
    if (btn) btn.disabled = true;
    try {
      const res = await api('rasadkhaneh_warehouse_scan', {
        code,
        mode: state.mode,
        amount: state.mode === 'set' ? amount : Math.max(1, amount),
        note,
      });
      state.lastScan = res;
      playBeep('ok');
      renderSpotlight(res, false);
      showToast(res.message || 'اسکن ثبت شد');
      if (inp) inp.value = '';
      if (res.mode !== 'lookup' && res.mode !== 'pick_variation') {
        loadDashboard();
        if (state.tab === 'ledger') loadLedger();
      }
    } catch (err) {
      playBeep('err');
      renderSpotlight({ message: err.message }, true);
      showToast(err.message || 'خطا در اسکن', 'error');
    } finally {
      state.busy = false;
      if (btn) btn.disabled = false;
      focusScannerIfLocked();
    }
  }

  async function adjustProduct(pid, op, amount, reason = 'manual', note = '') {
    try {
      const res = await api('rasadkhaneh_warehouse_adjust', {
        product_id: pid,
        op,
        amount,
        reason,
        note,
      });
      playBeep('ok');
      showToast(res.message || 'موجودی به‌روزرسانی شد');
      loadDashboard();
      if (state.tab === 'ledger') loadLedger();
      return res;
    } catch (err) {
      playBeep('err');
      showToast(err.message || 'خطا در ویرایش موجودی', 'error');
      return null;
    }
  }

  function setMode(mode) {
    state.mode = mode;
    $$('.wh-mode-btn', $('#section-warehouse') || document).forEach(b => {
      b.classList.toggle('active', b.dataset.whMode === mode);
    });
    const qtyWrap = $('#whScanQtyWrap');
    const qtyLbl = $('#whScanQtyLabel');
    const qtyIn = $('#whScanQty');
    const subBtn = $('#whScanSubmitBtn');
    if (subBtn) {
      subBtn.textContent = mode === 'in' ? 'ثبت ورود (+)' : (mode === 'out' ? 'ثبت خروج (−)' : (mode === 'set' ? 'ثبت شمارش (=)' : 'استعلام کالا'));
    }
    if (qtyWrap) qtyWrap.style.display = mode === 'lookup' ? 'none' : '';
    if (qtyLbl) qtyLbl.textContent = mode === 'set' ? 'موجودی' : 'تعداد';
    if (qtyIn && mode !== 'set' && Number(qtyIn.value) < 1) qtyIn.value = '1';
    focusScannerIfLocked();
  }

  function switchTab(tab) {
    state.tab = tab;
    try { localStorage.setItem('rh-wh-tab', tab); } catch (e) {}
    const root = $('#section-warehouse') || document;
    $$('.wh-tab', root).forEach(b => b.classList.toggle('active', b.dataset.whTab === tab));
    $$('.wh-pane', root).forEach(p => p.classList.toggle('active', p.dataset.whPane === tab));
    const invCtl = $('#whInvControls');
    const packCtl = $('#whPackControls');
    const ledCtl = $('#whLedgerControls');
    const invSub = $('#whInvSubbar');
    const ledSub = $('#whLedgerSubbar');
    if (invCtl) invCtl.hidden = tab !== 'inventory';
    if (packCtl) packCtl.hidden = tab !== 'pack';
    if (ledCtl) ledCtl.hidden = tab !== 'ledger';
    if (invSub) invSub.hidden = tab !== 'inventory';
    if (ledSub) ledSub.hidden = tab !== 'ledger';
    const scanInp = $('#whScanInput');
    if (scanInp) {
      scanInp.placeholder = tab === 'pack'
        ? (state.activePackOrder
          ? `اسکن بارکد اقلام سفارش #${state.activePackOrder.number} برای تایید بسته‌بندی…`
          : 'شماره سفارش یا بارکد کالا را اسکن کنید…')
        : 'بارکد، SKU یا کد کالا را اسکن یا وارد کنید و Enter بزنید…';
    }
    if (tab === 'pack') loadPackQueue();
    if (tab === 'ledger') loadLedger();
    focusScannerIfLocked();
  }


  /* ================= Phase 2: Camera Barcode Scanner ================= */
  function stopCamera() {
    if (state.camTimer) { clearTimeout(state.camTimer); state.camTimer = null; }
    if (state.camStream) {
      try { state.camStream.getTracks().forEach(t => t.stop()); } catch (e) {}
      state.camStream = null;
    }
    const video = $('#whCamVideo');
    if (video) video.srcObject = null;
    const box = $('#whCamBox');
    if (box) box.hidden = true;
    const btn = $('#whCamToggleBtn');
    if (btn) btn.classList.remove('is-live');
  }

  async function startCamera() {
    const box = $('#whCamBox');
    const status = $('#whCamStatus');
    const video = $('#whCamVideo');
    const btn = $('#whCamToggleBtn');
    if (!box || !video) return;

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      showToast('دسترسی به دوربین در این مرورگر یا آدرس غیر HTTPS در دسترس نیست.', 'error');
      return;
    }
    stopCamera();
    box.hidden = false;
    if (btn) btn.classList.add('is-live');
    if (status) status.textContent = 'در حال درخواست دسترسی دوربین…';

    try {
      const stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: { ideal: state.camFacing }, width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false,
      });
      state.camStream = stream;
      video.srcObject = stream;
      await video.play();

      if (typeof global.BarcodeDetector !== 'function') {
        if (status) status.textContent = 'مرورگر شما از BarcodeDetector پشتیبانی نمی‌کند (در Chrome/Edge اندروید و دسکتاپ فعال است).';
        return;
      }

      const detector = new global.BarcodeDetector({
        formats: ['ean_13', 'ean_8', 'code_128', 'code_39', 'qr_code', 'upc_a', 'upc_e', 'itf'],
      });
      if (status) status.textContent = 'دوربین آماده است — بارکد را داخل کادر سبز بگیرید';

      const tick = async () => {
        if (!state.camStream) return;
        try {
          if (video.readyState >= 2) {
            const codes = await detector.detect(video);
            if (codes && codes.length) {
              const raw = normalizeCode(codes[0].rawValue || '');
              const now = Date.now();
              if (raw && (raw !== state.camLastCode || now - state.camLastAt > 1600)) {
                state.camLastCode = raw;
                state.camLastAt = now;
                if (status) status.textContent = `شناسایی شد: ${raw}`;
                submitScan(raw);
              }
            }
          }
        } catch (e) {}
        if (state.camStream) {
          state.camTimer = setTimeout(tick, 180);
        }
      };
      tick();
    } catch (err) {
      stopCamera();
      showToast('دسترسی به دوربین رد شد یا دوربینی یافت نشد.', 'error');
    }
  }

  /* ================= Phase 2: Pick & Pack ================= */
  function renderPackQueue() {
    const list = $('#whPackQueueList');
    const cnt = $('#whPackQueueCount');
    const tabCnt = $('#whTabPackCnt');
    if (cnt) cnt.textContent = `${fa(state.packOrders.length)} سفارش`;
    if (tabCnt) tabCnt.textContent = fa(state.packOrders.length);
    if (!list) return;
    if (!state.packOrders.length) {
      list.innerHTML = '<div class="wh-empty">سفارشی در صف بسته‌بندی وجود ندارد.</div>';
      return;
    }
    const activeId = state.activePackOrder ? state.activePackOrder.id : 0;
    list.innerHTML = state.packOrders.map(o => {
      const done = o.isVerified;
      const pct = o.totalReq > 0 ? Math.min(100, Math.round((o.totalPacked / o.totalReq) * 100)) : 0;
      const pillCls = (done || pct === 100) ? 'is-instock' : (o.totalPacked > 0 ? 'is-low' : '');
      return `
        <button type="button" class="wh-pack-qitem ${o.id === activeId ? 'active' : ''}" data-wh-pack-open="${o.id}">
          <div class="wh-pack-qtop">
            <span>سفارش #${fa(o.number)} — ${esc(o.customer)}</span>
            <span class="wh-st ${pillCls} num" dir="ltr">${fa(o.totalPacked)} / ${fa(o.totalReq)}</span>
          </div>
          <div class="wh-pack-qsub">
            <span>${esc(o.city || '—')} · ${esc(o.statusLabel)}</span>
            <span>${done ? '✓ تاییدشده' : (o.trackingCode ? 'دارای بارکد' : 'در انتظار')}</span>
          </div>
          <div class="wh-mini-bar"><i class="${(done || pct === 100) ? 'is-done' : ''}" style="width:${pct}%"></i></div>
        </button>
      `;
    }).join('');
  }

  function renderPackBench() {
    const bench = $('#whPackBench');
    if (!bench) return;
    const o = state.activePackOrder;
    if (!o) {
      bench.innerHTML = `
        <div class="wh-pack-placeholder">
          <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 8.3L12 13l8.7-4.7M12 21v-8"/></svg>
          <b>یک سفارش را از لیست سمت راست انتخاب کنید</b>
          <p>یا شماره سفارش را در نوار اسکنر بالا وارد / اسکن کنید تا اقلام آن برای کنترل بسته‌بندی باز شود.</p>
        </div>
      `;
      return;
    }
    const totalReq = o.items.reduce((s, it) => s + it.required, 0);
    const totalPck = o.items.reduce((s, it) => s + it.packed, 0);
    const pct = totalReq > 0 ? Math.min(100, Math.round((totalPck / totalReq) * 100)) : 0;
    const allDone = totalReq > 0 && totalPck >= totalReq;

    bench.innerHTML = `
      <div class="wh-pack-head">
        <div>
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
            <b style="font-size:15px">سفارش #${fa(o.number)}</b>
            <span class="wh-st ${o.isVerified ? 'is-instock' : (allDone ? 'is-low' : '')}">${o.isVerified ? 'تایید نهایی شده ✓' : (allDone ? 'آماده تایید نهایی' : 'در حال جمع‌آوری')}</span>
            ${o.trackingCode ? `<span class="wh-code-chip">${esc(o.trackingCode)}</span>` : ''}
          </div>
          <div class="wh-spot-meta" style="margin-top:4px">
            <span>گیرنده: <b>${esc(o.customer)}</b></span>
            <span>شهر: <b>${esc(o.city || '—')}</b></span>
            ${o.phone ? `<span dir="ltr">${esc(o.phone)}</span>` : ''}
          </div>
        </div>
        <button type="button" class="btn" data-wh-pack-reset="1">بازنشانی شمارش</button>
      </div>

      <div class="wh-pack-prog-wrap">
        <div style="display:flex;align-items:center;justify-content:space-between;font-size:12px">
          <span>پیشرفت کنترل اقلام</span>
          <b class="num">${fa(totalPck)} از ${fa(totalReq)} قلم (${fa(pct)}٪)</b>
        </div>
        <div class="wh-pack-prog-bar"><div class="wh-pack-prog-fill ${allDone ? 'is-done' : ''}" style="width:${pct}%"></div></div>
      </div>

      <div class="wh-pack-items">
        ${o.items.map(it => {
          const done = it.packed >= it.required;
          const thumb = it.thumb
            ? `<img class="wh-prod-thumb" src="${esc(it.thumb)}" alt="">`
            : `<div class="wh-prod-thumb"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/></svg></div>`;
          return `
            <div class="wh-pack-item ${done ? 'is-done' : ''}" data-wh-pack-item="${it.itemId}">
              <div class="wh-prod-cell">
                ${thumb}
                <div>
                  <div class="wh-prod-name">${esc(it.name)}</div>
                  <div class="wh-prod-var">بارکد: <span dir="ltr">${esc(it.barcode)}</span>${it.sku && it.sku !== it.barcode ? ` · SKU: ${esc(it.sku)}` : ''}</div>
                </div>
              </div>
              <div class="wh-pack-item-cnt">
                <button type="button" class="wh-step-btn" data-wh-pack-delta="${it.itemId}:-1" ${it.packed <= 0 ? 'disabled' : ''}>−</button>
                <span class="wh-st ${done ? 'is-instock' : ''} num" dir="ltr" style="min-width:58px;justify-content:center">${fa(it.packed)} / ${fa(it.required)}</span>
                <button type="button" class="wh-step-btn" data-wh-pack-delta="${it.itemId}:1" ${done ? 'disabled' : ''}>+</button>
              </div>
            </div>
          `;
        }).join('')}
      </div>

      <div class="wh-pack-footer">
        <span style="font-size:11.5px;color:var(--muted)">با اسکن هر کالا در نوار بالا یا دوربین، تعداد آن به‌صورت خودکار تیک می‌خورد.</span>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
          <button type="button" class="btn primary" id="whPackFinalizeBtn" data-wh-pack-finalize="1" ${allDone ? '' : 'disabled'}>
            ${o.isVerified ? 'ذخیره مجدد تایید بسته‌بندی' : 'تایید نهایی بسته‌بندی ✓'}
          </button>
          ${!o.trackingCode ? `<button type="button" class="btn" id="whPackIssueBtn" data-wh-pack-issue="${o.id}" ${allDone ? '' : 'disabled'}>صدور آنی بارکد پستی</button>` : ''}
        </div>
      </div>
    `;
  }

  async function loadPackQueue() {
    const list = $('#whPackQueueList');
    if (list && !state.packOrders.length) {
      list.innerHTML = '<div class="wh-empty">در حال بارگذاری صف بسته‌بندی…</div>';
    }
    try {
      const data = await api('rasadkhaneh_warehouse_pack_queue', { search: state.packSearch });
      state.packOrders = data.orders || [];
      renderPackQueue();
    } catch (err) {
      if (list) list.innerHTML = `<div class="wh-empty">${esc(err.message)}</div>`;
    }
  }

  async function openPackOrder(oid) {
    try {
      const data = await api('rasadkhaneh_warehouse_pack_order', { order_id: oid });
      state.activePackOrder = data.order || null;
      renderPackQueue();
      renderPackBench();
      const scanInp = $('#whScanInput');
      if (scanInp && state.activePackOrder) {
        scanInp.placeholder = `اسکن بارکد اقلام سفارش #${state.activePackOrder.number} برای تایید بسته‌بندی…`;
      }
      focusScannerIfLocked();
    } catch (err) {
      playBeep('err');
      showToast(err.message || 'سفارش یافت نشد', 'error');
    }
  }

  async function savePackState(finalize = false) {
    const o = state.activePackOrder;
    if (!o) return;
    const seq = ++state.packSaveSeq;
    const map = {};
    o.items.forEach(it => { map[it.itemId] = it.packed; });
    try {
      const data = await api('rasadkhaneh_warehouse_pack_save', {
        order_id: o.id,
        items: JSON.stringify(map),
        finalize: finalize ? 1 : 0,
      });
      // Ignore stale responses if newer scans arrived in the meantime
      if (seq !== state.packSaveSeq) return;
      if (finalize && data.order) {
        state.activePackOrder = data.order;
        renderPackBench();
      }
      loadPackQueue();
      if (finalize) {
        playBeep('ok');
        showToast(data.message || 'بسته‌بندی تایید شد ✓');
      }
    } catch (err) {
      playBeep('err');
      showToast(err.message || 'خطا در ذخیره وضعیت بسته‌بندی', 'error');
    }
  }

  async function handlePackScan(rawCode) {
    const code = normalizeCode(rawCode).toLowerCase();
    if (!code) return;

    // If no active order yet, try opening the scanned order ID
    if (!state.activePackOrder) {
      await openPackOrder(code.replace(/^#/, ''));
      return;
    }

    const o = state.activePackOrder;
    const matched = o.items.find(it => (it.codes || []).includes(code) && it.packed < it.required);
    if (matched) {
      matched.packed += 1;
      playBeep('ok');
      renderPackBench();
      showToast(`تایید شد: ${matched.name} (${fa(matched.packed)}/${fa(matched.required)})`);
      savePackState(false);
      return;
    }

    const alreadyFull = o.items.find(it => (it.codes || []).includes(code));
    if (alreadyFull) {
      playBeep('err');
      showToast(`تعداد «${alreadyFull.name}» در این سفارش قبلاً تکمیل شده است!`, 'error');
      return;
    }

    playBeep('err');
    showToast(`خطا: کالای با بارکد «${rawCode}» متعلق به سفارش #${o.number} نیست!`, 'error');
  }


  /* ================= Phase 3: Batch Stocktake & Barcode Label Print ================= */
  function updateBatchBar() {
    const keys = Object.keys(state.dirtyStock);
    const bar = $('#whBatchAuditBar');
    const cnt = $('#whBatchDirtyCount');
    if (cnt) cnt.textContent = fa(keys.length);
    if (bar) bar.hidden = keys.length === 0;
  }

  function markDirtyRow(pid, newQty) {
    const row = state.rows.find(r => r.id === pid);
    const orig = row && row.manageStock && row.stockQty !== null ? row.stockQty : 0;
    const tr = $('#section-warehouse')?.querySelector(`tr[data-wh-pid="${pid}"]`);
    if (newQty === orig) {
      delete state.dirtyStock[pid];
      if (tr) tr.classList.remove('is-dirty');
    } else {
      state.dirtyStock[pid] = newQty;
      if (tr) tr.classList.add('is-dirty');
    }
    updateBatchBar();
  }

  async function saveBatchAudit() {
    const entries = Object.entries(state.dirtyStock).map(([pid, qty]) => ({
      product_id: parseInt(pid, 10),
      qty: Math.max(0, parseInt(qty, 10) || 0),
    }));
    if (!entries.length) return;
    const btn = $('#whBatchSaveBtn');
    const note = ($('#whBatchAuditNote')?.value || '').trim();
    if (btn) btn.disabled = true;
    try {
      const res = await api('rasadkhaneh_warehouse_batch_audit', {
        entries: JSON.stringify(entries),
        note,
      });
      state.dirtyStock = {};
      updateBatchBar();
      if ($('#whBatchAuditNote')) $('#whBatchAuditNote').value = '';
      playBeep('ok');
      showToast(res.message || 'انبارگردانی ثبت شد ✓');
      loadDashboard();
      if (state.tab === 'ledger') loadLedger();
    } catch (err) {
      playBeep('err');
      showToast(err.message || 'خطا در ثبت انبارگردانی دسته‌ای', 'error');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  function buildLabelCardHtml(p, opts) {
    const codesApi = global.RasadkhanehPrintCodes;
    const svg = codesApi && typeof codesApi.renderBarcodeSVG === 'function'
      ? codesApi.renderBarcodeSVG(p.barcode || String(p.id), { height: 38, showText: false, barWidth: 1.4 })
      : '';
    const storeName = (getSB().store && getSB().store.name) || 'فروشگاه';
    return `
      <div class="wh-label-card">
        ${opts.showStore ? `<div class="lbl-store">${esc(storeName)}</div>` : ''}
        <div class="lbl-title">${esc(p.name)}</div>
        ${opts.showVar && p.variantLabel ? `<div class="lbl-var">${esc(p.variantLabel)}</div>` : ''}
        <div class="lbl-svg">${svg}</div>
        <div class="lbl-foot">
          <span dir="ltr">${esc(p.barcode)}</span>
          ${opts.showPrice && p.priceHtml ? `<span>${esc(p.priceHtml)}</span>` : ''}
        </div>
      </div>
    `;
  }

  function getLabelOpts() {
    return {
      size: $('#whLabelSize')?.value || '50x30',
      copies: Math.max(1, Math.min(100, parseInt($('#whLabelCopies')?.value || '1', 10) || 1)),
      showStore: !!$('#whLabelShowStore')?.checked,
      showPrice: !!$('#whLabelShowPrice')?.checked,
      showVar: !!$('#whLabelShowVar')?.checked,
    };
  }

  function renderLabelPreview() {
    const stage = $('#whLabelPreview');
    if (!stage || !state.labelProduct) return;
    stage.innerHTML = buildLabelCardHtml(state.labelProduct, getLabelOpts());
  }

  function openLabelModal(product) {
    if (!product) return;
    state.labelProduct = product;
    const modal = $('#whLabelModal');
    if (modal) modal.hidden = false;
    renderLabelPreview();
  }

  function closeLabelModal() {
    const modal = $('#whLabelModal');
    if (modal) modal.hidden = true;
  }

  function printLabels() {
    const p = state.labelProduct;
    if (!p) return;
    const opts = getLabelOpts();
    const cardHtml = buildLabelCardHtml(p, opts);
    const cards = Array.from({ length: opts.copies }, () => cardHtml).join('');

    let pageCss = '';
    if (opts.size === 'a4') {
      pageCss = `@page{size:A4;margin:8mm}body{display:grid;grid-template-columns:repeat(3,1fr);gap:6mm}.wh-label-card{width:100%;border:1px dashed #ccc;padding:4mm;box-sizing:border-box;page-break-inside:avoid}`;
    } else {
      const [w, h] = opts.size.split('x');
      pageCss = `@page{size:${w}mm ${h}mm;margin:1.5mm}body{margin:0}.wh-label-card{width:${Number(w) - 3}mm;height:${Number(h) - 3}mm;display:flex;flex-direction:column;justify-content:center;gap:1.2mm;box-sizing:border-box;page-break-after:always;overflow:hidden}.wh-label-card:last-child{page-break-after:auto}`;
    }

    const html = `<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>لیبل بارکد ${esc(p.barcode)}</title><style>
      *{box-sizing:border-box}
      body{font-family:Vazirmatn,Tahoma,sans-serif;color:#111;background:#fff;margin:0}
      .wh-label-card{text-align:center}
      .lbl-store{font-size:8px;color:#555;font-weight:700}
      .lbl-title{font-size:10px;font-weight:800;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
      .lbl-var{font-size:8.5px;color:#444}
      .lbl-svg svg{max-width:100%;height:32px;display:block;margin:0 auto}
      .lbl-foot{display:flex;align-items:center;justify-content:space-between;font-size:8.5px;font-weight:700;padding:0 2px}
      ${pageCss}
    </style></head><body>${cards}</body></html>`;

    const win = global.open('', '_blank', 'width=520,height=640');
    if (!win) {
      showToast('پنجره چاپ توسط مرورگر مسدود شد؛ لطفاً Pop-up را مجاز کنید.', 'error');
      return;
    }
    win.document.open();
    win.document.write(html);
    win.document.close();
    win.focus();
    setTimeout(() => { try { win.print(); } catch (e) {} }, 250);
  }

  function bindEvents() {
    if (state.bound) return;
    const root = $('#section-warehouse');
    if (!root) return;
    state.bound = true;

    $('#whScanForm')?.addEventListener('submit', e => {
      e.preventDefault();
      submitScan();
    });

    $('#whFocusScannerBtn')?.addEventListener('click', () => {
      const inp = $('#whScanInput');
      if (inp) { inp.focus(); inp.select(); }
    });

    $('#whQtyPlus')?.addEventListener('click', () => {
      const i = $('#whScanQty');
      if (i) i.value = String((parseInt(i.value, 10) || 0) + 1);
    });
    $('#whQtyMinus')?.addEventListener('click', () => {
      const i = $('#whScanQty');
      if (i) i.value = String(Math.max(0, (parseInt(i.value, 10) || 0) - 1));
    });

    $('#whSoundToggleBtn')?.addEventListener('click', () => {
      state.soundEnabled = !state.soundEnabled;
      const btn = $('#whSoundToggleBtn');
      if (btn) {
        btn.setAttribute('aria-pressed', state.soundEnabled ? 'true' : 'false');
        btn.classList.toggle('is-active', state.soundEnabled);
        const sp = btn.querySelector('span');
        if (sp) sp.textContent = state.soundEnabled ? 'صدای بوق: روشن' : 'صدای بوق: خاموش';
      }
      if (state.soundEnabled) playBeep('ok');
    });

    $('#whRefreshBtn')?.addEventListener('click', () => {
      loadDashboard();
      if (state.tab === 'pack') loadPackQueue();
      if (state.tab === 'ledger') loadLedger();
    });

    $('#whCamToggleBtn')?.addEventListener('click', () => {
      if (state.camStream) stopCamera();
      else startCamera();
    });
    $('#whCamCloseBtn')?.addEventListener('click', stopCamera);
    $('#whCamFlipBtn')?.addEventListener('click', () => {
      state.camFacing = state.camFacing === 'environment' ? 'user' : 'environment';
      if (state.camStream) startCamera();
    });

    let packTimer = null;
    $('#whPackSearch')?.addEventListener('input', e => {
      clearTimeout(packTimer);
      packTimer = setTimeout(() => {
        state.packSearch = normalizeCode(e.target.value);
        loadPackQueue();
      }, 250);
    });
    $('#whPackRefreshBtn')?.addEventListener('click', loadPackQueue);

    // Phase 3: Batch Audit & Label Print Modal Listeners
    $('#whInventoryBody')?.addEventListener('input', e => {
      const inp = e.target.closest('[data-wh-qty-input]');
      if (inp) {
        const pid = parseInt(inp.dataset.whQtyInput, 10);
        const val = Math.max(0, parseInt(inp.value, 10) || 0);
        markDirtyRow(pid, val);
      }
    });
    $('#whBatchSaveBtn')?.addEventListener('click', saveBatchAudit);
    $('#whBatchDiscardBtn')?.addEventListener('click', () => {
      state.dirtyStock = {};
      updateBatchBar();
      renderInventoryRows(state.rows);
    });
    $('#whLabelCloseBtn')?.addEventListener('click', closeLabelModal);
    $('#whLabelCancelBtn')?.addEventListener('click', closeLabelModal);
    $('#whLabelModal')?.addEventListener('click', e => {
      if (e.target && e.target.id === 'whLabelModal') closeLabelModal();
    });
    ['#whLabelSize', '#whLabelCopies', '#whLabelShowStore', '#whLabelShowPrice', '#whLabelShowVar'].forEach(sel => {
      $(sel)?.addEventListener('change', renderLabelPreview);
    });
    $('#whLabelPrintBtn')?.addEventListener('click', printLabels);

    // Global F2 shortcut to focus scanner when warehouse section is open
    document.addEventListener('keydown', e => {
      if (e.key === 'F2' && root.classList.contains('active')) {
        e.preventDefault();
        const inp = $('#whScanInput');
        if (inp) { inp.focus(); inp.select(); }
      }
    });

    let searchTimer = null;
    $('#whSearchInput')?.addEventListener('input', e => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        state.search = normalizeCode(e.target.value);
        state.page = 1;
        loadDashboard();
      }, 260);
    });

    $('#whCatSelect')?.addEventListener('change', e => {
      state.category = parseInt(e.target.value, 10) || 0;
      state.page = 1;
      loadDashboard();
    });

    let ledTimer = null;
    $('#whLedgerSearch')?.addEventListener('input', e => {
      clearTimeout(ledTimer);
      ledTimer = setTimeout(() => {
        state.ledgerSearch = normalizeCode(e.target.value);
        state.ledgerPage = 1;
        loadLedger();
      }, 260);
    });

    $('#whLedgerReason')?.addEventListener('change', e => {
      state.ledgerReason = e.target.value || 'all';
      state.ledgerPage = 1;
      loadLedger();
    });

    $('#whLedgerCsvBtn')?.addEventListener('click', () => {
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = getSB().ajaxUrl || '/wp-admin/admin-ajax.php';
      form.target = '_blank';
      [['action', 'rasadkhaneh_warehouse_ledger_csv'], ['nonce', getSB().nonce || '']].forEach(([k, v]) => {
        const i = document.createElement('input');
        i.type = 'hidden'; i.name = k; i.value = v;
        form.appendChild(i);
      });
      document.body.appendChild(form);
      form.submit();
      form.remove();
    });

    root.addEventListener('click', async e => {
      const modeBtn = e.target.closest('[data-wh-mode]');
      if (modeBtn) { setMode(modeBtn.dataset.whMode); return; }

      const tabBtn = e.target.closest('[data-wh-tab]');
      if (tabBtn) { switchTab(tabBtn.dataset.whTab); return; }

      const pill = e.target.closest('[data-wh-filter]');
      if (pill) {
        state.filter = pill.dataset.whFilter;
        state.page = 1;
        $$('.wh-pill', root).forEach(b => b.classList.toggle('active', b === pill));
        loadDashboard();
        return;
      }

      const kpiFilter = e.target.closest('[data-wh-kpi-filter]');
      if (kpiFilter) {
        const f = kpiFilter.dataset.whKpiFilter;
        state.filter = f;
        state.page = 1;
        switchTab('inventory');
        $$('.wh-pill', root).forEach(b => b.classList.toggle('active', b.dataset.whFilter === f));
        loadDashboard();
        return;
      }

      const pgBtn = e.target.closest('[data-wh-pg]');
      if (pgBtn && !pgBtn.disabled) {
        const [kind, p] = String(pgBtn.dataset.whPg).split(':');
        const next = Math.max(1, parseInt(p, 10) || 1);
        if (kind === 'inv') { state.page = next; loadDashboard(); }
        else { state.ledgerPage = next; loadLedger(); }
        return;
      }

      const closeSpot = e.target.closest('[data-wh-close-spot]');
      if (closeSpot) {
        const box = $('#whSpotlight');
        if (box) box.hidden = true;
        return;
      }

      const pickVar = e.target.closest('[data-wh-pick-var]');
      if (pickVar) {
        submitScan(pickVar.dataset.whPickVar);
        return;
      }

      const undoBtn = e.target.closest('[data-wh-undo-pid]');
      if (undoBtn) {
        const pid = parseInt(undoBtn.dataset.whUndoPid, 10);
        const qty = parseInt(undoBtn.dataset.whUndoQty, 10);
        const res = await adjustProduct(pid, 'set', qty, 'undo', 'بازگشت اسکن قبلی');
        if (res) {
          const box = $('#whSpotlight');
          if (box) box.hidden = true;
        }
        return;
      }

      const stepBtn = e.target.closest('[data-wh-step]');
      if (stepBtn) {
        const pid = parseInt(stepBtn.dataset.whPid, 10);
        const delta = parseInt(stepBtn.dataset.whStep, 10);
        const inp = root.querySelector(`[data-wh-qty-input="${pid}"]`);
        if (inp) {
          const next = Math.max(0, (parseInt(inp.value, 10) || 0) + delta);
          inp.value = String(next);
          markDirtyRow(pid, next);
        }
        return;
      }

      const printRowBtn = e.target.closest('[data-wh-print-label]');
      if (printRowBtn) {
        const pid = parseInt(printRowBtn.dataset.whPrintLabel, 10);
        const prod = state.rows.find(r => r.id === pid);
        if (prod) openLabelModal(prod);
        return;
      }

      const printSpotBtn = e.target.closest('[data-wh-print-spot]');
      if (printSpotBtn && state.lastScan && state.lastScan.product) {
        openLabelModal(state.lastScan.product);
        return;
      }

      const saveQtyBtn = e.target.closest('[data-wh-save-qty]');
      if (saveQtyBtn) {
        const pid = parseInt(saveQtyBtn.dataset.whSaveQty, 10);
        const inp = root.querySelector(`[data-wh-qty-input="${pid}"]`);
        const val = Math.max(0, parseInt(inp ? inp.value : '0', 10) || 0);
        saveQtyBtn.disabled = true;
        const res = await adjustProduct(pid, 'set', val, 'manual', 'ویرایش سریع از جدول انبار');
        if (res) { delete state.dirtyStock[pid]; updateBatchBar(); }
        saveQtyBtn.disabled = false;
        return;
      }

      const packOpen = e.target.closest('[data-wh-pack-open]');
      if (packOpen) {
        openPackOrder(parseInt(packOpen.dataset.whPackOpen, 10));
        return;
      }

      const packDelta = e.target.closest('[data-wh-pack-delta]');
      if (packDelta && state.activePackOrder) {
        const [iid, d] = String(packDelta.dataset.whPackDelta).split(':').map(Number);
        const it = state.activePackOrder.items.find(x => x.itemId === iid);
        if (it) {
          it.packed = Math.max(0, Math.min(it.required, it.packed + d));
          renderPackBench();
          savePackState(false);
        }
        return;
      }

      const packReset = e.target.closest('[data-wh-pack-reset]');
      if (packReset && state.activePackOrder) {
        state.activePackOrder.items.forEach(it => { it.packed = 0; });
        renderPackBench();
        savePackState(false);
        return;
      }

      const packFin = e.target.closest('[data-wh-pack-finalize]');
      if (packFin && !packFin.disabled) {
        packFin.disabled = true;
        await savePackState(true);
        packFin.disabled = false;
        return;
      }

      const packIssue = e.target.closest('[data-wh-pack-issue]');
      if (packIssue && !packIssue.disabled && state.activePackOrder) {
        const oid = parseInt(packIssue.dataset.whPackIssue, 10);
        packIssue.disabled = true;
        try {
          const res = await api('rasadkhaneh_logistics_issue', {
            entries: JSON.stringify([{ order_id: oid, weight_g: 500, service: 'pishtaz' }]),
          });
          playBeep('ok');
          showToast((res && res.message) || 'بارکد پستی صادر شد ✓');
          await openPackOrder(oid);
          loadPackQueue();
        } catch (err) {
          playBeep('err');
          showToast(err.message || 'خطا در صدور بارکد پستی', 'error');
        } finally {
          packIssue.disabled = false;
        }
        return;
      }

      const bcBtn = e.target.closest('[data-wh-edit-barcode]');
      if (bcBtn) {
        const pid = parseInt(bcBtn.dataset.whEditBarcode, 10);
        const cur = bcBtn.dataset.whCurBarcode || '';
        const next = global.prompt('بارکد اختصاصی این کالا را وارد کنید (یا برای حذف خالی بگذارید):', cur);
        if (next === null) return;
        try {
          const res = await api('rasadkhaneh_warehouse_set_barcode', { product_id: pid, barcode: normalizeCode(next) });
          showToast(res.message || 'بارکد ذخیره شد');
          loadDashboard();
        } catch (err) {
          showToast(err.message || 'خطا در ثبت بارکد', 'error');
        }
      }
    });
  }

  function onOpen() {
    bindEvents();
    loadDashboard();
    try {
      const savedTab = localStorage.getItem('rh-wh-tab') || '';
      if (['inventory', 'pack', 'ledger'].includes(savedTab) && savedTab !== state.tab) {
        switchTab(savedTab);
      }
    } catch (e) {}
    setTimeout(focusScannerIfLocked, 80);
  }

  // Auto-init if section is already active (e.g. direct #warehouse reload)
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      if ($('#section-warehouse')?.classList.contains('active')) onOpen();
    });
  } else if ($('#section-warehouse')?.classList.contains('active')) {
    onOpen();
  }

  global.RasadkhanehWarehouse = {
    onOpen,
    loadDashboard,
    loadLedger,
    submitScan,
    setMode,
    switchTab,
    normalizeCode,
    loadPackQueue,
    openPackOrder,
    handlePackScan,
    startCamera,
    stopCamera,
    markDirtyRow,
    saveBatchAudit,
    openLabelModal,
    buildLabelCardHtml,
    state,
  };
})(window);
