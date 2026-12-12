/**
 * Rasadkhaneh (رصدخانه) — admin workbench script.
 * @package Rasadkhaneh
 */
(() => {
  'use strict';

  const SB = window.RASADKHANEH || {};
  const ajaxUrl = SB.ajaxUrl || '';
  const nonce = SB.nonce || '';
  const i18n = SB.i18n || {};
  const wcStatuses = SB.statuses || {};
  const paymentGateways = SB.paymentGateways || [];
  const shippingMethods = SB.shippingMethods || [];
  const iranStates = SB.states || [];
  const wpPages = SB.wpPages || [];
  let trackingPageUrl = SB.trackingPageUrl || '';
  const initSettings = SB.initialSettings || {};
  const storeInfo = Object.assign({ name: SB.siteName || 'فروشگاه', address: '', postcode: '', phone: '' }, SB.store || {});
  const CURRENCY = SB.currency || i18n.currency || i18n.toman || 'تومان';
  const baseDocTitle = document.title || 'رصدخانه';

  /* ================= status map ================= */
  const STATUS_META = {
    pending:          { label: 'در انتظار پرداخت', cls: 'pending' },
    processing:       { label: 'در حال انجام', cls: 'processing' },
    completed:        { label: 'تکمیل‌شده', cls: 'completed' },
    onhold:           { label: 'در انتظار بررسی', cls: 'onhold' },
    cancelled:        { label: 'لغو‌شده', cls: 'cancelled' },
    refunded:         { label: 'مسترد‌شده', cls: 'refunded' },
    failed:           { label: 'ناموفق', cls: 'failed' },
    trash:            { label: 'زباله‌دان', cls: 'trash' },
    draft:            { label: 'پیش‌نویس', cls: 'draft' },
    'checkout-draft': { label: 'پیش‌نویس تسویه', cls: 'checkout-draft' }
  };

  const STATUS = {};
  function hydrateStatuses(srcMap) {
    Object.keys(STATUS).forEach(k => delete STATUS[k]);
    Object.keys(srcMap || {}).forEach(k => {
      const slug = k === 'on-hold' ? 'onhold' : k;
      const meta = STATUS_META[slug] || { label: srcMap[k].label || k, cls: 'onhold' };
      STATUS[slug] = {
        label: srcMap[k].label || meta.label,
        cls: meta.cls,
        color: srcMap[k].color || '',
        isCustom: !!srcMap[k].isCustom,
        isPaid: !!srcMap[k].isPaid,
      };
    });
    ['pending', 'processing', 'completed', 'onhold', 'cancelled', 'refunded', 'failed'].forEach(k => {
      if (!STATUS[k]) STATUS[k] = Object.assign({}, STATUS_META[k]);
    });
  }
  hydrateStatuses(wcStatuses);

  /* ================= helpers ================= */
  const fa = n => new Intl.NumberFormat('fa-IR').format(Number(n) || 0);
  const faId = n => String(n ?? '').replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[+d]);
  const enDigits = s => String(s ?? '').replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
  const pad2 = n => String(n).padStart(2, '0');
  const esc = (s = '') => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const money = n => fa(Math.round(Number(n) || 0)) + ' ' + CURRENCY;
  const shortMoney = n => fa(Math.round(Number(n) || 0)) + ' <small>' + esc(CURRENCY) + '</small>';
  const $ = s => document.querySelector(s);
  const $$ = s => Array.from(document.querySelectorAll(s));

  /* ================= Jalali <-> Gregorian Math ================= */
  const JALALI_MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];

  function gregorianToJalali(gy, gm, gd) {
    const g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    const gy2 = gm > 2 ? gy + 1 : gy;
    let days = 355666 + (365 * gy) + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) + gd + g_d_m[gm - 1];
    let jy = -1595 + (33 * Math.floor(days / 12053));
    days %= 12053;
    jy += 4 * Math.floor(days / 1461);
    days %= 1461;
    if (days > 365) {
      jy += Math.floor((days - 1) / 365);
      days = (days - 1) % 365;
    }
    const jm = days < 186 ? 1 + Math.floor(days / 31) : 7 + Math.floor((days - 186) / 30);
    const jd = 1 + (days < 186 ? (days % 31) : ((days - 186) % 30));
    return [jy, jm, jd];
  }

  function jalaliToGregorian(jy, jm, jd) {
    jy += 1595;
    let days = -355668 + (365 * jy) + (Math.floor(jy / 33) * 8) + Math.floor(((jy % 33) + 3) / 4) + jd + (jm < 7 ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
    let gy = 400 * Math.floor(days / 146097);
    days %= 146097;
    if (days > 36524) {
      gy += 100 * Math.floor(--days / 36524);
      days %= 36524;
      if (days >= 365) days++;
    }
    gy += 4 * Math.floor(days / 1461);
    days %= 1461;
    if (days > 365) {
      gy += Math.floor((days - 1) / 365);
      days = (days - 1) % 365;
    }
    let gd = days + 1;
    const isLeapG = (gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0);
    const sal_a = [0, 31, isLeapG ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    let gm = 1;
    for (; gm <= 12 && gd > sal_a[gm]; gm++) gd -= sal_a[gm];
    return [gy, gm, gd];
  }

  function jalaliMonthLength(jy, jm) {
    if (jm <= 6) return 31;
    if (jm <= 11) return 30;
    const [gy, gm, gd] = jalaliToGregorian(jy, 12, 30);
    const [rjy, rjm, rjd] = gregorianToJalali(gy, gm, gd);
    return (rjy === jy && rjm === 12 && rjd === 30) ? 30 : 29;
  }

  function isoToJalaliDisplay(isoYmd) {
    if (!isoYmd || !/^\d{4}-\d{2}-\d{2}$/.test(isoYmd)) return '';
    const [gy, gm, gd] = isoYmd.split('-').map(Number);
    const [jy, jm, jd] = gregorianToJalali(gy, gm, gd);
    return faId(`${jy}/${pad2(jm)}/${pad2(jd)}`);
  }

  function localTodayIso(daysOffset = 0) {
    const d = new Date();
    if (daysOffset) d.setDate(d.getDate() + daysOffset);
    return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
  }

  /* ================= Clipboard Copy Helper ================= */
  async function copyToClipboard(text, btnEl, label = 'متن') {
    const val = String(text || '').trim();
    if (!val) return;
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(val);
      } else {
        const ta = document.createElement('textarea');
        ta.value = val;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
      }
      if (btnEl) {
        btnEl.classList.add('copied');
        setTimeout(() => btnEl.classList.remove('copied'), 1500);
      }
      toast(`${label} کپی شد ✓`);
    } catch (err) {
      console.error(err);
      toast('خطا در کپی به حافظه');
    }
  }

  /* ================= Web Audio Chime & Tab Notification ================= */
  let audioCtx = null;
  function playNotificationChime() {
    try {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return;
      if (!audioCtx) audioCtx = new Ctx();
      if (audioCtx.state === 'suspended') audioCtx.resume();

      const now = audioCtx.currentTime;
      const notes = [587.33, 880]; // D5 -> A5 pleasant bell chime
      notes.forEach((freq, idx) => {
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(freq, now + idx * 0.13);
        gain.gain.setValueAtTime(0.001, now + idx * 0.13);
        gain.gain.exponentialRampToValueAtTime(0.18, now + idx * 0.13 + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.13 + 0.45);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(now + idx * 0.13);
        osc.stop(now + idx * 0.13 + 0.48);
      });
    } catch (e) {
      console.warn('Audio notification skipped:', e);
    }
  }

  let knownMaxOrderId = null;
  let unreadNewOrders = 0;

  function clearUnreadBadge() {
    if (unreadNewOrders > 0) {
      unreadNewOrders = 0;
      document.title = baseDocTitle;
    }
  }
  window.addEventListener('focus', clearUnreadBadge);
  document.addEventListener('pointerdown', clearUnreadBadge, { passive: true });

  function checkNewOrderArrival(latestId) {
    const id = Number(latestId) || 0;
    if (!id) return;
    if (knownMaxOrderId === null) {
      knownMaxOrderId = id;
      return;
    }
    if (id > knownMaxOrderId) {
      knownMaxOrderId = id;
      unreadNewOrders++;
      if (state.soundAlert) {
        playNotificationChime();
        document.title = `(${fa(unreadNewOrders)} سفارش جدید) ${baseDocTitle}`;
      }
      toast(`سفارش جدید #${faId(id)} ثبت شد!`);
    }
  }

  /* ================= State ================= */
  const defaultPer = [8, 12, 20, 50].includes(+initSettings.per_page) ? +initSettings.per_page : 8;
  const ALL_TOGGLE_COLS = ['customer', 'location', 'date', 'status', 'payment', 'shipping', 'tracking', 'items', 'total'];
  const DEFAULT_VISIBLE_COLS = ['customer', 'date', 'status', 'payment', 'items', 'total'];

  let savedCols = null;
  try {
    const parsed = JSON.parse(localStorage.getItem('rh-visible-cols') || 'null');
    if (Array.isArray(parsed) && parsed.length) savedCols = parsed;
  } catch (e) { /* ignore */ }

  const state = {
    section: 'orders',
    status: 'all',
    q: '',
    quickDate: 'all',
    filters: {
      dateFrom: '',
      dateTo: '',
      paymentMethod: '',
      shippingFilter: '',
      stateFilter: '',
      cityFilter: '',
      minTotal: '',
      maxTotal: '',
      onlyWithNote: false,
      onlyDelayed: false
    },
    visibleCols: new Set(savedCols || DEFAULT_VISIBLE_COLS),
    soundAlert: localStorage.getItem('rh-sound-alert') !== null
      ? localStorage.getItem('rh-sound-alert') === '1'
      : (initSettings.sound_alert !== undefined ? !!initSettings.sound_alert : true),
    orderClickMode: initSettings.order_click_mode === 'page' ? 'page' : 'drawer',
    page: 1,
    per: defaultPer,
    sort: { key: 'date', dir: 'desc' },
    selected: new Set(),
    openId: null,
    openDetail: null,
    pageOrderId: null,
    pageOrderDetail: null,
    rows: [],
    total: 0,
    statusCounts: { all: 0, trash: 0 },
    loading: true,
    stats: null,

    customers: [],
    customersTotal: 0,
    customersPage: 1,
    customersPer: 20,
    customersQuery: '',
    customersLoaded: false,
    customersSegment: 'all',
    customersCity: '',
    customersSort: 'total:desc',
    customersSummary: null,
    customersSegmentCounts: null,
    customersCities: [],
    activeCustomerKey: null,
    activeCustomerDetail: null,

    products: [],
    productsTotal: 0,
    productsPage: 1,
    productsPer: 20,
    productQuery: '',
    productsLoaded: false,
    productsSegment: 'all',
    productsCategory: '',
    productsSort: 'date:desc',
    selectedProducts: new Set(),
    productsSummary: null,
    productsSegmentCounts: null,
    productsCategories: [],
    expandedVarProducts: new Set(),

    reportDays: 30,
    reportData: null,
    reportCache: {},
    reportMetric: 'sales',
    reportChartType: 'area',
    reportProdSort: 'revenue',
    reportDateFrom: '',
    reportDateTo: '',

    qoCart: [],
    quickNotes: Array.isArray(initSettings.quick_notes) && initSettings.quick_notes.length
      ? initSettings.quick_notes.slice()
      : [
          'سفارش شما بررسی و تحویل واحد بسته‌بندی شد.',
          'بسته شما تحویل شرکت حمل‌ونقل گردید.',
          'با مشتری تماس گرفته شد؛ عدم پاسخگویی — پیگیری مجدد انجام شود.',
          'تغییر آدرس یا کد پستی طبق درخواست تلفنی مشتری اعمال شد.',
          'مبلغ سفارش تایید شد و آماده ارسال در نوبت بعدی است.'
        ],
    editingOrderItems: false,
    itemDraft: null,
  };

  const BASE_TAB_KEYS = ['all', 'pending', 'processing', 'completed', 'onhold', 'cancelled', 'refunded', 'failed'];
  function getTabs() {
    return [
      { k: 'all', l: 'همه' },
      ...BASE_TAB_KEYS.slice(1).filter(k => STATUS[k]).map(k => ({ k, l: STATUS[k].label })),
      ...Object.keys(STATUS)
        .filter(k => !BASE_TAB_KEYS.includes(k) && k !== 'checkout-draft' && k !== 'draft' && k !== 'trash')
        .map(k => ({ k, l: STATUS[k].label, isCustom: !!STATUS[k].isCustom })),
      { k: 'trash', l: 'زباله‌دان', isTrash: true }
    ];
  }

  /* ================= API ================= */
  let ordersReqSeq = 0;

  async function api(action, data = {}, opts = {}) {
    const body = new URLSearchParams();
    body.set('action', action);
    body.set('nonce', nonce);
    Object.keys(data).forEach(k => {
      const v = data[k];
      if (Array.isArray(v)) v.forEach(x => body.append(k + '[]', x));
      else if (typeof v === 'boolean') body.set(k, v ? '1' : '0');
      else if (v !== undefined && v !== null) body.set(k, v);
    });
    const res = await fetch(ajaxUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString(),
      signal: opts.signal
    });
    let json = null;
    let rawText = '';
    try {
      rawText = await res.text();
      json = JSON.parse(rawText);
    } catch (parseErr) {
      if (parseErr && parseErr.name === 'AbortError') throw parseErr;
      const jsonIdx = rawText ? rawText.lastIndexOf('{"success":') : -1;
      if (jsonIdx > 0) {
        try {
          json = JSON.parse(rawText.slice(jsonIdx));
        } catch (_) {}
      }
      if (!json) {
        console.error('Rasadkhaneh AJAX non-JSON response:', action, res.status, rawText.slice(0, 400));
        throw new Error(res.status >= 500 ? `خطای سرور (کد ${res.status})؛ لاگ خطاهای PHP را بررسی کنید.` : (i18n.error || 'پاسخ نامعتبر از سرور دریافت شد.'));
      }
    }
    if (!res.ok || !json || !json.success) {
      let msg = (json && json.data && json.data.message) ? json.data.message : '';
      if (!msg) {
        if (json === 0) msg = 'اکشن AJAX در وردپرس یافت نشد؛ کش یا افزونه را بررسی کنید.';
        else if (json === -1) msg = 'نشست امنیتی منقضی شده است؛ لطفاً صفحه را رفرش کنید.';
        else msg = i18n.error || 'خطا در ارتباط با سرور';
      }
      throw Object.assign(new Error(msg), { status: res.status });
    }
    return json.data;
  }

  function countFor(k) {
    if (k === 'all') return state.statusCounts.all || 0;
    return state.statusCounts[k] || 0;
  }

  function hasActiveAdvFilters() {
    const f = state.filters;
    return !!(f.dateFrom || f.dateTo || f.paymentMethod || f.shippingFilter || f.stateFilter || f.cityFilter || f.minTotal !== '' || f.maxTotal !== '' || f.onlyWithNote || f.onlyDelayed);
  }

  function updateFilterIndicator() {
    const dot = $('#filterDot');
    if (dot) dot.hidden = !hasActiveAdvFilters();
  }

  /* ================= Loading & Skeleton Helpers ================= */
  function setCardLoading(cardSelector, isLoading, labelText) {
    const card = $(cardSelector);
    if (!card) return;
    if (labelText) {
      const txtEl = card.querySelector('.rh-loader-txt');
      if (txtEl) txtEl.textContent = labelText;
    }
    card.classList.toggle('is-loading', !!isLoading);
  }

  function buildTableSkeletonRows(colSpan = 12, rowCount = 5) {
    let out = '';
    for (let i = 0; i < rowCount; i++) {
      const w1 = 55 + ((i * 13) % 30);
      const w2 = 40 + ((i * 17) % 35);
      out += `
        <tr style="pointer-events:none">
          <td colspan="${colSpan}" style="padding:12px 16px">
            <div style="display:flex;align-items:center;gap:14px">
              <span class="rh-skel" style="width:52px;height:14px"></span>
              <span class="rh-skel" style="width:${w1}px;flex:0 0 ${w1 + 60}px;height:14px"></span>
              <span class="rh-skel pill" style="width:78px;height:20px"></span>
              <span class="rh-skel" style="width:${w2}px;flex:1;max-width:140px;height:13px"></span>
              <span class="rh-skel" style="width:86px;height:14px;margin-inline-start:auto"></span>
            </div>
          </td>
        </tr>`;
    }
    return out;
  }

  function openOrderByPreference(id) {
    if (state.orderClickMode === 'page') openOrderPage(id);
    else openOrder(id);
  }

  /* ================= Column Visibility ================= */
  function applyColumnVisibility() {
    const tbl = $('#tbl');
    if (!tbl) return;
    ALL_TOGGLE_COLS.forEach(col => {
      tbl.classList.toggle('hide-col-' + col, !state.visibleCols.has(col));
    });
    $$('[data-col-toggle]').forEach(chk => {
      chk.checked = state.visibleCols.has(chk.dataset.colToggle);
    });
  }

  /* ================= Pagination helper ================= */
  function buildPagerHtml(currentPage, totalItems, perPage) {
    const pages = Math.max(1, Math.ceil(totalItems / perPage));
    let html = `
      <button type="button" class="pg" data-page="${currentPage - 1}" ${currentPage <= 1 ? 'disabled' : ''} aria-label="صفحه قبل">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 6l6 6-6 6"/></svg>
      </button>`;
    const maxBtns = 5;
    let start = Math.max(1, currentPage - Math.floor(maxBtns / 2));
    let end = Math.min(pages, start + maxBtns - 1);
    start = Math.max(1, end - maxBtns + 1);
    for (let i = start; i <= end; i++) {
      html += `<button type="button" class="pg num" data-page="${i}" aria-current="${i === currentPage}">${fa(i)}</button>`;
    }
    html += `
      <button type="button" class="pg" data-page="${currentPage + 1}" ${currentPage >= pages ? 'disabled' : ''} aria-label="صفحه بعد">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 6l-6 6 6 6"/></svg>
      </button>`;
    return html;
  }

  /* ================= Orders Render ================= */
  function renderChips() {
    const wrap = $('#chips');
    if (!wrap) return;
    const visibleTabs = getTabs().filter(t =>
      ['all', 'pending', 'processing', 'completed', 'onhold', 'cancelled'].includes(t.k)
      || t.isCustom
      || countFor(t.k) > 0
      || state.status === t.k
    );
    wrap.innerHTML = visibleTabs.map(t => `
      <button type="button" class="chip" role="tab" data-tab="${esc(t.k)}" aria-selected="${state.status === t.k}">
        ${t.isTrash ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>' : ''}
        ${esc(t.l)}<span class="c num">${fa(countFor(t.k))}</span>
      </button>`).join('');
  }

  function updateBulkBar() {
    const n = state.selected.size;
    const bulk = $('#bulk');
    if (!bulk) return;
    bulk.classList.toggle('show', n > 0 && state.section === 'orders');
    const bc = $('#bulkCount');
    if (bc) bc.textContent = `${fa(n)} سفارش انتخاب شده`;

    const matchBtn = $('#bulkSelectAllMatching');
    if (matchBtn) {
      const pageRows = state.rows || [];
      const allPageSelected = pageRows.length > 0 && pageRows.every(r => state.selected.has(r.id));
      const canSelectMore = allPageSelected && state.total > n;
      matchBtn.hidden = !canSelectMore;
      if (canSelectMore && !matchBtn.disabled) {
        matchBtn.textContent = `انتخاب هر ${fa(state.total)} مورد مطابق فیلتر`;
      }
    }

    const isTrashView = state.status === 'trash';
    const normalActs = $('#bulkNormalActs');
    const trashActs = $('#bulkTrashActs');
    if (normalActs) normalActs.hidden = isTrashView;
    if (trashActs) trashActs.hidden = !isTrashView;
  }

  function renderTable() {
    const rows = state.rows;
    const tb = $('#tbody');
    if (!tb) return;

    applyColumnVisibility();

    if (state.loading && rows.length === 0) {
      tb.innerHTML = buildTableSkeletonRows(12, 6);
      $('#empty')?.classList.remove('show');
      $('#tbl').style.display = 'table';
      return;
    }

    tb.innerHTML = rows.map(o => {
      const sel = state.selected.has(o.id);
      const st = STATUS[o.status] || STATUS_META[o.status] || { label: o.statusLabel || o.status, cls: 'onhold' };
      const orderNum = o.orderNumber || o.id;
      const dateHtml = `<span class="num" style="font-weight:500">${esc(o.date || '')}</span> <span class="muted num">${esc(o.time || '')}</span>`;
      const subMeta = [o.city, o.phone ? faId(o.phone) : ''].filter(Boolean).join(' · ');
      const locText = [o.state, o.city].filter(Boolean).join('، ') || '—';

      // Smart indicators
      const noteInd = o.customerNote
        ? `<span class="row-ind note-ind" title="یادداشت مشتری: ${esc(o.customerNote)}"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>یادداشت</span>`
        : '';
      const delayInd = o.isDelayed
        ? `<span class="row-ind delay-ind" title="${fa(o.delayHours || 24)} ساعت در انتظار اقدام"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>تأخیر</span>`
        : '';

      // Loyalty indicator
      const cCount = Number(o.customerOrderCount) || 1;
      let loyaltyHtml = '';
      if (cCount >= 3) {
        loyaltyHtml = `<span class="loyalty-tag repeat num" title="مشتری وفادار فروشگاه">★ ${fa(cCount)} خرید</span>`;
      } else if (cCount === 1) {
        loyaltyHtml = `<span class="loyalty-tag first">خرید اول</span>`;
      }

      // Status badge (interactive inline status dropdown for non-trash)
      const statusCellHtml = o.status === 'trash'
        ? `<span class="badge" data-status="trash">زباله‌دان</span>`
        : `<button type="button" class="badge is-interactive" data-status="${esc(o.status)}" data-inline-status="${o.id}" title="کلیک برای تغییر سریع وضعیت">${esc(st.label)}<svg class="chev" viewBox="0 0 24 24" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg></button>`;

      // Items mini-thumbnails + preview trigger
      const previews = (o.itemsPreview || []).slice(0, 2);
      const thumbsHtml = previews.map(it =>
        `<span class="mini-th">${it.img ? `<img src="${esc(it.img)}" alt="">` : esc(Array.from(it.n || '•')[0] || '•')}</span>`
      ).join('');

      // Tracking cell
      const shCount = Number(o.shipmentsCount || (Array.isArray(o.shipments) ? o.shipments.length : 0));
      const shTip = Array.isArray(o.shipments) && o.shipments.length
        ? o.shipments.map((s, i) => `مرسوله ${i + 1}: ${s.code} (${s.carrier || ''})`).join(' | ')
        : (o.trackingCarrier || '');
      const trackingHtml = shCount > 1
        ? `<span class="badge num" data-status="completed" style="font-size:11px" title="${esc(shTip)}">${fa(shCount)} مرسوله</span>`
        : o.trackingCode
          ? `<span class="badge num" data-status="completed" style="font-size:11px" title="${esc(shTip)}">${esc(faId(o.trackingCode))}</span>`
        : `<span class="muted">—</span>`;

      return `
      <tr data-id="${o.id}" class="${sel ? 'is-selected' : ''}">
        <td class="col-check"><input type="checkbox" data-check="${o.id}" ${sel ? 'checked' : ''} aria-label="انتخاب سفارش ${faId(orderNum)}"></td>
        <td data-col="id">
          <div class="oid-wrap">
            <a class="oid num" href="#order-${o.id}" data-open="${o.id}"><span>#</span>${esc(faId(orderNum))}</a>
            ${noteInd}${delayInd}
          </div>
        </td>
        <td data-col="customer">
          <div class="cust">
            <div class="cust-info">
              <b><span>${esc(o.name || '')}</span>${loyaltyHtml}</b>
              <span class="cust-sub">${esc(subMeta)}</span>
            </div>
          </div>
        </td>
        <td data-col="location"><span class="muted" style="font-size:12.5px">${esc(locText)}</span></td>
        <td class="c-date" data-col="date">${dateHtml}</td>
        <td data-col="status">${statusCellHtml}</td>
        <td class="hide-sm" data-col="payment"><span class="muted" style="font-size:12.5px">${esc(o.pay || '—')}</span></td>
        <td data-col="shipping"><span class="muted" style="font-size:12.5px">${esc(o.shippingMethod || '—')}</span></td>
        <td data-col="tracking">${trackingHtml}</td>
        <td class="c-items" data-col="items">
          <div class="items-cell" data-preview-id="${o.id}">
            ${thumbsHtml ? `<span class="mini-thumbs">${thumbsHtml}</span>` : ''}
            <span class="muted num" style="font-size:12.5px">${fa(o.qty || 0)} قلم</span>
          </div>
        </td>
        <td data-col="total"><span class="money num">${shortMoney(o.total || 0)}</span></td>
        <td class="col-actions">
          ${o.status === 'trash'
            ? `<div class="row-act-btns">
                <button type="button" class="btn" style="height:26px;padding:0 9px;font-size:11px" data-restore-single="${o.id}">بازیابی</button>
                <button type="button" class="dots" data-open-page="${o.id}" title="مشاهده صفحه اختصاصی سفارش" aria-label="صفحه سفارش ${faId(orderNum)}">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6"/><path d="M10 14L21 3"/><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/></svg>
                </button>
              </div>`
            : `<div class="row-act-btns">
                <button type="button" class="dots" data-quick-peek="${o.id}" title="باز کردن در منوی کناری" aria-label="منوی کناری سفارش ${faId(orderNum)}">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/></svg>
                </button>
                <button type="button" class="dots" data-open-page="${o.id}" title="باز کردن صفحه اختصاصی سفارش" aria-label="صفحه اختصاصی سفارش ${faId(orderNum)}">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6"/><path d="M10 14L21 3"/><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/></svg>
                </button>
              </div>`}
        </td>
      </tr>`;
    }).join('');

    const total = state.total;
    const isEmpty = !state.loading && rows.length === 0;
    $('#empty')?.classList.toggle('show', isEmpty);
    $('#tbl').style.display = isEmpty ? 'none' : 'table';

    $$('#tbl th[data-sort]').forEach(th => {
      if (th.dataset.sort === state.sort.key) th.setAttribute('aria-sort', state.sort.dir === 'asc' ? 'ascending' : 'descending');
      else th.removeAttribute('aria-sort');
    });

    const allOnPage = rows.length > 0 && rows.every(o => state.selected.has(o.id));
    const someOnPage = rows.some(o => state.selected.has(o.id));
    const chk = $('#checkAll');
    if (chk) { chk.checked = allOnPage; chk.indeterminate = !allOnPage && someOnPage; }

    $('#pagerInfo').textContent = total ? `· ${fa(total)} سفارش` : '';
    $('#pages').innerHTML = buildPagerHtml(state.page, total, state.per);

    updateBulkBar();
  }

  function buildOrderQueryParams() {
    return {
      page: state.page,
      per_page: state.per,
      status: state.status,
      search: state.q,
      sort_key: state.sort.key,
      sort_dir: state.sort.dir,
      date_from: state.filters.dateFrom,
      date_to: state.filters.dateTo,
      payment_method: state.filters.paymentMethod,
      shipping_filter: state.filters.shippingFilter,
      state_filter: state.filters.stateFilter,
      city_filter: state.filters.cityFilter,
      min_total: state.filters.minTotal,
      max_total: state.filters.maxTotal,
      only_with_note: state.filters.onlyWithNote ? 1 : 0,
      only_delayed: state.filters.onlyDelayed ? 1 : 0,
    };
  }

  async function fetchOrders(loadingLabel = 'در حال بارگذاری سفارش‌ها…') {
    if (window.RasadkhanehKanban && window.RasadkhanehKanban.isKanban()) {
      window.RasadkhanehKanban.refresh();
      return;
    }
    const seq = ++ordersReqSeq;
    state.loading = true;
    setCardLoading('#ordersCard', true, loadingLabel);
    if (state.rows.length === 0) renderTable();

    try {
      const data = await api('rasadkhaneh_get_orders', buildOrderQueryParams());
      if (seq !== ordersReqSeq) return;
      state.rows = data.rows || [];
      state.total = data.total || 0;
      state.statusCounts = data.statusCounts || state.statusCounts;
      state.page = data.page || state.page;
      state.per = data.perPage || state.per;
      if (data.latestOrderId) checkNewOrderArrival(data.latestOrderId);
    } catch (e) {
      if (seq !== ordersReqSeq) return;
      console.error(e);
      toast(e.message || i18n.error || 'خطا در دریافت سفارش‌ها');
      state.rows = [];
      state.total = 0;
    } finally {
      if (seq !== ordersReqSeq) return;
      state.loading = false;
      setCardLoading('#ordersCard', false);
      renderChips();
      renderTable();
      if (state.section === 'order-detail' && state.pageOrderDetail) {
        syncOrderPageNavButtons();
      }
      const navCount = document.getElementById('navOrdersCount');
      if (navCount) navCount.textContent = fa(state.statusCounts.all ?? state.total ?? 0);
    }
  }

  /* ================= Inline Status Popover & Items Preview Tooltip ================= */
  let activeInlineOrderId = null;

  function closeFloatingPortals() {
    const ism = $('#inlineStatusMenu');
    if (ism) ism.hidden = true;
    activeInlineOrderId = null;
    cancelPreviewHide();
    previewOrderId = null;
    const ipp = $('#itemsPreviewPop');
    if (ipp) ipp.hidden = true;
  }

  function openInlineStatusMenu(orderId, anchorBtn) {
    const menu = $('#inlineStatusMenu');
    if (!menu || !anchorBtn) return;
    const rowObj = state.rows.find(r => +r.id === +orderId);
    const curStatus = rowObj ? rowObj.status : '';
    activeInlineOrderId = +orderId;

    menu.innerHTML = Object.keys(STATUS).map(k => `
      <button type="button" role="menuitem" data-pick-inline-status="${esc(k)}" class="${curStatus === k ? 'is-current' : ''}">
        <span>${esc(STATUS[k].label)}</span>
        ${curStatus === k ? '<span>✓</span>' : ''}
      </button>
    `).join('');

    menu.hidden = false;
    const rect = anchorBtn.getBoundingClientRect();
    const menuW = menu.offsetWidth || 180;
    const menuH = menu.offsetHeight || 220;

    let top = rect.bottom + 5;
    if (top + menuH > window.innerHeight - 12) {
      top = Math.max(12, rect.top - menuH - 5);
    }
    let left = rect.right - menuW;
    left = Math.max(12, Math.min(window.innerWidth - menuW - 12, left));

    menu.style.top = `${Math.round(top)}px`;
    menu.style.left = `${Math.round(left)}px`;
  }

  $('#inlineStatusMenu')?.addEventListener('click', e => {
    const btn = e.target.closest('[data-pick-inline-status]');
    if (!btn || !activeInlineOrderId) return;
    const targetId = activeInlineOrderId;
    const nextStatus = btn.dataset.pickInlineStatus;
    closeFloatingPortals();
    setStatus(targetId, nextStatus);
  });

  let previewHideTimer = null;
  let previewOrderId = null;

  function cancelPreviewHide() {
    if (previewHideTimer) { clearTimeout(previewHideTimer); previewHideTimer = null; }
  }

  function schedulePreviewHide(delay = 220) {
    cancelPreviewHide();
    previewHideTimer = setTimeout(() => {
      const pop = $('#itemsPreviewPop');
      if (pop) pop.hidden = true;
      previewOrderId = null;
      previewHideTimer = null;
    }, delay);
  }

  function showItemsPreview(orderId, anchorEl) {
    const pop = $('#itemsPreviewPop');
    const rowObj = state.rows.find(r => +r.id === +orderId);
    if (!pop || !rowObj || !rowObj.itemsPreview || !rowObj.itemsPreview.length) return;
    cancelPreviewHide();
    if (!pop.hidden && previewOrderId === +orderId) return;
    previewOrderId = +orderId;

    const listHtml = rowObj.itemsPreview.map(it => {
      const thumb = `<span class="mini-th" style="width:26px;height:26px;flex:none">${it.img ? `<img src="${esc(it.img)}" alt="">` : esc(Array.from(it.n || '•')[0] || '•')}</span>`;
      const inner = `
        ${thumb}
        <b>${esc(it.n || '')}</b>
        <span class="muted num">×${fa(it.q || 1)}</span>`;
      const editLink = (it.id && canCap('rh_manage_products'))
        ? `<button type="button" class="ip-edit" data-ip-edit-prod="${esc(it.id)}" data-ip-edit-name="${esc(it.n || '')}" title="ویرایش محصول در رصدخانه" aria-label="ویرایش محصول">
             <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/></svg>
           </button>`
        : '';
      return it.u
        ? `<div class="ip-row-wrap"><a class="ip-row is-link" href="${esc(it.u)}" target="_blank" rel="noopener" title="مشاهده صفحه محصول">${inner}</a>${editLink}</div>`
        : `<div class="ip-row-wrap"><div class="ip-row">${inner}</div>${editLink}</div>`;
    }).join('');

    const extra = (rowObj.qty || 0) > rowObj.itemsPreview.reduce((s, x) => s + (x.q || 0), 0)
      ? `<div class="muted" style="padding-top:4px;font-size:10.5px">به‌همراه سایر اقلام…</div>`
      : '';

    pop.innerHTML = `
      <div class="ip-head"><span>اقلام سفارش #${esc(faId(rowObj.orderNumber || rowObj.id))}</span><span class="num">${fa(rowObj.qty || 0)} قلم</span></div>
      ${listHtml}
      ${extra}
      <div class="ip-hint">برای مشاهده صفحه محصول روی آن کلیک کنید</div>
    `;
    pop.hidden = false;

    const rect = anchorEl.getBoundingClientRect();
    const popW = pop.offsetWidth || 285;
    const popH = pop.offsetHeight || 140;
    let top = rect.bottom + 4;
    if (top + popH > window.innerHeight - 12) {
      top = Math.max(12, rect.top - popH - 4);
    }
    let left = rect.left + (rect.width / 2) - (popW / 2);
    left = Math.max(12, Math.min(window.innerWidth - popW - 12, left));

    pop.style.top = `${Math.round(top)}px`;
    pop.style.left = `${Math.round(left)}px`;
  }

  $('#itemsPreviewPop')?.addEventListener('pointerenter', cancelPreviewHide);
  $('#itemsPreviewPop')?.addEventListener('pointerleave', () => schedulePreviewHide(160));
  $('#itemsPreviewPop')?.addEventListener('click', e => {
    const editBtn = e.target.closest('[data-ip-edit-prod]');
    if (editBtn) {
      e.preventDefault();
      e.stopPropagation();
      const pid = Number(editBtn.dataset.ipEditProd) || 0;
      const pname = editBtn.dataset.ipEditName || '';
      const pop = $('#itemsPreviewPop');
      if (pop) pop.hidden = true;
      previewOrderId = null;
      if (pid) openProductInRasadkhaneh(pid, pname);
      return;
    }
    if (e.target.closest('a')) schedulePreviewHide(60);
  });

  /* ================= Interactive Jalali Date Picker ================= */
  let activeJalaliTarget = null; // { isoInput, displayInput }
  let jpViewYear = 1405;
  let jpViewMonth = 1;

  function openJalaliPicker(displayInput, isoInput) {
    const pop = $('#jalaliPickerPop');
    if (!pop || !displayInput || !isoInput) return;
    activeJalaliTarget = { displayInput, isoInput };

    const curIso = isoInput.value;
    if (curIso && /^\d{4}-\d{2}-\d{2}$/.test(curIso)) {
      const [gy, gm, gd] = curIso.split('-').map(Number);
      [jpViewYear, jpViewMonth] = gregorianToJalali(gy, gm, gd);
    } else {
      const now = new Date();
      [jpViewYear, jpViewMonth] = gregorianToJalali(now.getFullYear(), now.getMonth() + 1, now.getDate());
    }

    renderJalaliPickerGrid();
    pop.hidden = false;

    const rect = displayInput.getBoundingClientRect();
    const popW = 276;
    const popH = pop.offsetHeight || 300;
    let top = rect.bottom + 6;
    if (top + popH > window.innerHeight - 12) {
      top = Math.max(12, rect.top - popH - 6);
    }
    let left = rect.right - popW;
    left = Math.max(12, Math.min(window.innerWidth - popW - 12, left));
    pop.style.top = `${Math.round(top)}px`;
    pop.style.left = `${Math.round(left)}px`;
  }

  function renderJalaliPickerGrid() {
    const pop = $('#jalaliPickerPop');
    if (!pop || !activeJalaliTarget) return;

    const now = new Date();
    const [tJy, tJm, tJd] = gregorianToJalali(now.getFullYear(), now.getMonth() + 1, now.getDate());

    let selJy = 0, selJm = 0, selJd = 0;
    const curIso = activeJalaliTarget.isoInput.value;
    if (curIso && /^\d{4}-\d{2}-\d{2}$/.test(curIso)) {
      const [gy, gm, gd] = curIso.split('-').map(Number);
      [selJy, selJm, selJd] = gregorianToJalali(gy, gm, gd);
    }

    const daysInMonth = jalaliMonthLength(jpViewYear, jpViewMonth);
    const [fGy, fGm, fGd] = jalaliToGregorian(jpViewYear, jpViewMonth, 1);
    // JS getDay(): 0=Sun..6=Sat -> convert so 0=Sat(شنبه)..6=Fri(جمعه)
    const startOffset = (new Date(fGy, fGm - 1, fGd).getDay() + 1) % 7;

    let cells = '';
    for (let i = 0; i < startOffset; i++) {
      cells += `<span class="jp-empty"></span>`;
    }
    for (let d = 1; d <= daysInMonth; d++) {
      const isToday = (jpViewYear === tJy && jpViewMonth === tJm && d === tJd);
      const isSel = (jpViewYear === selJy && jpViewMonth === selJm && d === selJd);
      cells += `<button type="button" class="jp-day num ${isToday ? 'is-today' : ''} ${isSel ? 'is-selected' : ''}" data-jp-day="${d}">${fa(d)}</button>`;
    }

    pop.innerHTML = `
      <div class="jp-head">
        <div class="jp-nav">
          <button type="button" data-jp-nav="-1" title="ماه قبل">‹</button>
        </div>
        <div class="jp-title num">${JALALI_MONTHS[jpViewMonth - 1]} ${faId(jpViewYear)}</div>
        <div class="jp-nav">
          <button type="button" data-jp-nav="1" title="ماه بعد">›</button>
        </div>
      </div>
      <div class="jp-weekdays">
        <span>ش</span><span>ی</span><span>د</span><span>س</span><span>چ</span><span>پ</span><span>ج</span>
      </div>
      <div class="jp-days">${cells}</div>
      <div class="jp-foot">
        <button type="button" class="btn" data-jp-clear>پاک کردن</button>
        <button type="button" class="btn primary" data-jp-today>امروز</button>
      </div>
    `;
  }

  $('#jalaliPickerPop')?.addEventListener('click', e => {
    e.stopPropagation();
    const nav = e.target.closest('[data-jp-nav]');
    if (nav) {
      const delta = +nav.dataset.jpNav;
      jpViewMonth += delta;
      if (jpViewMonth > 12) { jpViewMonth = 1; jpViewYear++; }
      else if (jpViewMonth < 1) { jpViewMonth = 12; jpViewYear--; }
      renderJalaliPickerGrid();
      return;
    }
    const dayBtn = e.target.closest('[data-jp-day]');
    if (dayBtn && activeJalaliTarget) {
      const jd = +dayBtn.dataset.jpDay;
      const [gy, gm, gd] = jalaliToGregorian(jpViewYear, jpViewMonth, jd);
      const iso = `${gy}-${pad2(gm)}-${pad2(gd)}`;
      activeJalaliTarget.isoInput.value = iso;
      activeJalaliTarget.displayInput.value = faId(`${jpViewYear}/${pad2(jpViewMonth)}/${pad2(jd)}`);
      $('#jalaliPickerPop').hidden = true;
      activeJalaliTarget = null;
      return;
    }
    if (e.target.closest('[data-jp-today]') && activeJalaliTarget) {
      const iso = localTodayIso(0);
      activeJalaliTarget.isoInput.value = iso;
      activeJalaliTarget.displayInput.value = isoToJalaliDisplay(iso);
      $('#jalaliPickerPop').hidden = true;
      activeJalaliTarget = null;
      return;
    }
    if (e.target.closest('[data-jp-clear]') && activeJalaliTarget) {
      activeJalaliTarget.isoInput.value = '';
      activeJalaliTarget.displayInput.value = '';
      $('#jalaliPickerPop').hidden = true;
      activeJalaliTarget = null;
    }
  });

  $('#fltDateFromDisplay')?.addEventListener('click', e => {
    e.stopPropagation();
    openJalaliPicker($('#fltDateFromDisplay'), $('#fltDateFrom'));
  });
  $('#fltDateToDisplay')?.addEventListener('click', e => {
    e.stopPropagation();
    openJalaliPicker($('#fltDateToDisplay'), $('#fltDateTo'));
  });

  /* ================= Stats / KPIs ================= */
  function formatPctBadge(el, current, previous) {
    if (!el) return;
    const cur = Number(current) || 0;
    const prev = Number(previous) || 0;
    if (prev === 0 && cur === 0) {
      el.className = 'delta up';
      el.innerHTML = `۰٪`;
      return;
    }
    const diff = cur - prev;
    const pct = prev > 0 ? Math.round((diff / prev) * 100) : 100;
    const up = diff >= 0;
    el.className = 'delta ' + (up ? 'up' : 'down');
    el.innerHTML = `<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${up ? 'M6 15l6-6 6 6' : 'M6 9l6 6 6-6'}"/></svg>${fa(Math.abs(pct))}٪`;
  }

  function renderStats(stats) {
    if (!stats) return;
    state.stats = stats;
    if (stats.latestOrderId) checkNewOrderArrival(stats.latestOrderId);
    if (stats.statusCounts) {
      state.statusCounts = stats.statusCounts;
      renderChips();
      const navCount = document.getElementById('navOrdersCount');
      if (navCount) navCount.textContent = fa(stats.statusCounts.all || 0);
    }

    const todayCountEl = document.querySelector('#section-orders .kpi[data-tone="rose"] .kpi-value');
    if (todayCountEl) todayCountEl.innerHTML = `${fa(stats.todayCount || 0)} <small>سفارش</small>`;
    formatPctBadge(
      document.querySelector('#section-orders .kpi[data-tone="rose"] .delta'),
      stats.todayCount,
      stats.yesterdayCount
    );

    const salesEl = document.querySelector('#section-orders .kpi[data-tone="emerald"] .kpi-value');
    if (salesEl) salesEl.innerHTML = `${fa(Math.round(stats.todaySales || 0))} <small>${esc(CURRENCY)}</small>`;
    formatPctBadge(
      document.querySelector('#section-orders .kpi[data-tone="emerald"] .delta'),
      stats.todaySales,
      stats.yesterdaySales
    );

    const pendingEl = document.querySelector('#section-orders .kpi[data-tone="amber"] .kpi-value');
    if (pendingEl) pendingEl.innerHTML = `${fa(stats.pendingCount || 0)} <small>سفارش</small>`;
    const urgent = stats.urgentCount || 0;
    const deltaUrgent = document.querySelector('#section-orders .kpi[data-tone="amber"] .delta');
    if (deltaUrgent) {
      const hasUrgent = urgent > 0;
      deltaUrgent.className = 'delta ' + (hasUrgent ? 'down' : 'up');
      deltaUrgent.innerHTML = hasUrgent
        ? `<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8v5l3 2"/></svg>${fa(urgent)} فوری`
        : `<svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>بدون تأخیر`;
    }

    const tbPill = document.querySelector('#topbarOrdersStatus');
    const promoB = tbPill ? tbPill.querySelector('b') : null;
    const promoP = tbPill ? tbPill.querySelector('.tb-orders-sub') : null;
    if (tbPill) tbPill.classList.toggle('is-urgent', urgent > 0);
    if (promoB) promoB.textContent = urgent > 0 ? `${fa(urgent)} سفارش نیازمند بررسی` : (stats.pendingCount > 0 ? `${fa(stats.pendingCount)} سفارش در جریان` : 'همه سفارش‌ها بررسی شده‌اند');
    if (promoP) promoP.textContent = urgent > 0 ? 'بیش از ۲۴ ساعت در انتظار اقدام' : 'سفارش فوریِ عقب‌افتاده‌ای وجود ندارد';

    const aovEl = document.querySelector('#section-orders .kpi[data-tone="indigo"] .kpi-value');
    if (aovEl) aovEl.innerHTML = `${fa(Math.round(stats.aov30 || 0))} <small>${esc(CURRENCY)}</small>`;
    formatPctBadge($('#aovDelta'), stats.aov30, stats.prevAov30);

    renderKpiCharts();
  }

  async function fetchStats() {
    try {
      const data = await api('rasadkhaneh_get_stats', {});
      renderStats(data);
    } catch (e) {
      console.error(e);
      renderKpiCharts();
    }
  }

  /* ================= Order Detail Drawer ================= */
  function openOrder(id) {
    closeFloatingPortals();
    state.openId = +id;
    state.openDetail = null;
    $('#drawer').innerHTML = `
      <div class="d-head">
        <div>
          <div class="t1" id="drawerTitle">سفارش <span class="oid num"><span>#</span>${faId(id)}</span></div>
          <div class="t2" style="display:flex;align-items:center;gap:6px"><span class="rh-spin" style="width:12px;height:12px;color:var(--accent-ink)"></span> در حال دریافت جزئیات سفارش…</div>
        </div>
        <button type="button" class="circle" data-close aria-label="بستن">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
      </div>
      <div class="d-body">
        <section class="d-sec" style="padding-top:4px">
          <div style="display:flex;align-items:center;gap:10px">
            <span class="rh-skel pill" style="width:96px;height:26px"></span>
            <span class="rh-skel" style="width:150px;height:34px;border-radius:10px;margin-inline-start:auto"></span>
          </div>
        </section>
        <section class="d-sec">
          <span class="rh-skel" style="width:85px;height:11px;margin-bottom:12px"></span>
          <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px">
            <span class="rh-skel circle" style="width:38px;height:38px"></span>
            <div style="flex:1;display:flex;flex-direction:column;gap:6px">
              <span class="rh-skel" style="width:130px;height:14px"></span>
              <span class="rh-skel" style="width:85px;height:11px"></span>
            </div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <span class="rh-skel card-blk" style="height:54px"></span>
            <span class="rh-skel card-blk" style="height:54px"></span>
          </div>
        </section>
        <section class="d-sec">
          <span class="rh-skel" style="width:110px;height:11px;margin-bottom:10px"></span>
          <span class="rh-skel card-blk" style="height:64px"></span>
        </section>
        <section class="d-sec">
          <span class="rh-skel" style="width:90px;height:11px;margin-bottom:12px"></span>
          <div style="display:flex;flex-direction:column;gap:10px">
            <span class="rh-skel card-blk" style="height:46px"></span>
            <span class="rh-skel card-blk" style="height:46px"></span>
          </div>
        </section>
      </div>
      <div class="d-foot">
        <span class="rh-skel" style="height:36px;border-radius:99px"></span>
        <span class="rh-skel" style="height:36px;border-radius:99px"></span>
      </div>`;
    $('#drawer').classList.add('open');
    $('#scrim').classList.add('show');

    api('rasadkhaneh_get_order', { order_id: id }).then(data => {
      if (state.openId !== +id) return;
      state.openDetail = data.order;
      renderDrawer(data.order);
    }).catch(e => {
      console.error(e);
      if (state.openId !== +id) return;
      $('#drawer').innerHTML = `
        <div class="d-head">
          <div>
            <div class="t1" id="drawerTitle">سفارش <span class="oid num"><span>#</span>${faId(id)}</span></div>
            <div class="t2" style="color:var(--danger)">خطا در دریافت اطلاعات</div>
          </div>
          <button type="button" class="circle" data-close aria-label="بستن">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
          </button>
        </div>
        <div class="d-body"><div style="padding:24px;color:var(--muted)">${esc(e.message || 'خطا')}</div></div>`;
    });
  }

  /* ================= Quick Messaging (WhatsApp / Telegram / SMS) & Quick Notes ================= */
  function buildCustomerMessagingHtml(o) {
    if (!o) return '';
    const rawPhone = enDigits((o.billing && o.billing.phone) || o.phone || '').replace(/[^\d+]/g, '');
    if (!rawPhone) return '';

    let intl = rawPhone.replace(/^\+/, '');
    if (intl.startsWith('0098')) intl = intl.slice(2);
    else if (intl.startsWith('09') && intl.length === 11) intl = '98' + intl.slice(1);
    else if (intl.startsWith('9') && intl.length === 10) intl = '98' + intl;

    const smsNum = intl.startsWith('98') ? ('0' + intl.slice(2)) : rawPhone;
    const siteName = storeInfo.name || SB.siteName || 'فروشگاه';
    const orderNum = o.orderNumber || o.id;
    const stObj = STATUS[o.status] || STATUS_META[o.status] || { label: o.statusLabel || o.status };
    const custName = (o.name && o.name !== 'مهمان' && o.name !== '—') ? o.name : 'مشتری';

    const lines = [
      `سلام ${custName} عزیز،`,
      `سفارش شما به شماره #${faId(orderNum)} در «${siteName}» در وضعیت «${stObj.label}» قرار دارد.`
    ];
    if (o.trackingCode) {
      lines.push(`کد رهگیری مرسوله (${o.trackingCarrier || 'پست'}): ${o.trackingCode}`);
    }
    if (o.customerTrackingUrl) {
      lines.push(`مشاهده و پیگیری آنلاین سفارش:\n${o.customerTrackingUrl}`);
    }
    const msgText = lines.join('\n');

    const waUrl = `https://wa.me/${encodeURIComponent(intl)}?text=${encodeURIComponent(msgText)}`;
    const tgUrl = `https://t.me/+${encodeURIComponent(intl)}?text=${encodeURIComponent(msgText)}`;
    const smsUrl = `sms:${encodeURIComponent(smsNum)}?body=${encodeURIComponent(msgText)}`;

    return `
      <div class="rh-msg-bar">
        <span class="rh-msg-lbl">ارسال سریع پیام:</span>
        <a class="msg-chip wa" href="${esc(waUrl)}" target="_blank" rel="noopener" title="ارسال پیام آماده در واتساپ">واتساپ ↗</a>
        <a class="msg-chip tg" href="${esc(tgUrl)}" target="_blank" rel="noopener" title="باز کردن گفتگو در تلگرام">تلگرام ↗</a>
        <a class="msg-chip sms" href="${esc(smsUrl)}" title="ارسال پیامک به شماره مشتری">پیامک</a>
        <button type="button" class="msg-chip" data-copy-val="${esc(msgText)}" data-copy-lbl="متن پیام آماده مشتری">کپی متن پیام</button>
      </div>
    `;
  }

  function renderQuickNoteChipsHtml(targetInputId) {
    const list = Array.isArray(state.quickNotes) ? state.quickNotes.filter(Boolean) : [];
    if (!list.length) return '';
    return `
      <div class="qn-dropdown" data-qn-dropdown="${esc(targetInputId)}" role="listbox" aria-label="الگوهای آماده یادداشت سریع">
        <div class="qn-head"><span>یادداشت‌های آماده</span></div>
        ${list.map(tpl => `
          <button type="button" class="qn-item" data-qn-target="${esc(targetInputId)}" data-qn-text="${esc(tpl)}">
            <span class="qn-item-ic">+</span>
            <span>${esc(tpl)}</span>
          </button>
        `).join('')}
      </div>
    `;
  }

  function insertQuickNoteText(targetInputId, text) {
    const inp = document.getElementById(targetInputId);
    if (!inp || !text) return;
    const cur = inp.value.trim();
    inp.value = cur ? `${cur} — ${text}` : text;
    inp.focus();
  }

  function isSmsConfigured() {
    const drv = $('#setSmsDriver')?.value || (state.settings && state.settings.sms_driver) || 'none';
    return drv && drv !== 'none';
  }

  function renderSmsUnconfInline() {
    if (isSmsConfigured()) return '';
    return `
      <div class="sms-unconf-inline">
        <span>سرویس پیامک تنظیم نشده است.</span>
        <button type="button" class="sms-unconf-link" data-go-sms-settings>تنظیم سرویس پیامک ↗</button>
      </div>`;
  }

  function renderDrawerSmsLogs(o) {
    const logs = Array.isArray(o?.smsLogs) ? o.smsLogs : [];
    return `
      <section class="d-sec">
        <div class="d-label"><span>پیامک‌های این سفارش</span></div>
        ${renderSmsUnconfInline()}
        ${logs.length ? `
          <div class="drw-sms-list" style="margin-top:${isSmsConfigured() ? '0' : '8px'}">
            ${logs.map(l => `
              <div class="drw-sms-item">
                <div class="drw-sms-meta">
                  <b><span>${esc(l.event_label || l.event)}</span><span class="sms-log-badge ${l.status === 'sent' ? 'is-sent' : 'is-failed'}" style="padding:1px 7px;font-size:10px">${l.status === 'sent' ? 'ارسال شد' : 'ناموفق'}</span></b>
                  <span>${esc(l.date_label || '')}${l.error_message ? ` — ${esc(l.error_message)}` : ''}</span>
                </div>
                <button type="button" class="btn" style="height:28px;padding:0 9px;font-size:11px" data-drw-sms-resend="${l.id}">ارسال مجدد ↻</button>
              </div>
            `).join('')}
          </div>
        ` : `<div class="muted" style="font-size:11.5px;margin-top:${isSmsConfigured() ? '0' : '8px'}">هنوز پیامکی برای این سفارش ثبت نشده است.</div>`}
      </section>
    `;
  }

  function renderOrderSmsCard(o) {
    const logs = Array.isArray(o?.smsLogs) ? o.smsLogs : [];
    return `
      <section class="od-card">
        <div class="od-card-head">
          <h3>پیامک‌های این سفارش (${fa(logs.length)})</h3>
          <button type="button" class="btn" style="height:26px;padding:0 9px;font-size:11px" data-go-section="telegram">لاگ کل پیامک‌ها ↗</button>
        </div>
        <div class="od-card-body" style="display:flex;flex-direction:column;gap:8px">
          ${renderSmsUnconfInline()}
          ${logs.length ? `
            <div class="drw-sms-list">
              ${logs.map(l => `
                <div class="drw-sms-item">
                  <div class="drw-sms-meta">
                    <b><span>${esc(l.event_label || l.event)}</span><span class="sms-log-badge ${l.status === 'sent' ? 'is-sent' : 'is-failed'}" style="padding:1px 7px;font-size:10px">${l.status === 'sent' ? 'ارسال شد' : 'ناموفق'}</span></b>
                    <span>${esc(l.date_label || '')}${l.retry_count > 0 ? ` · ارسال مجدد: ${fa(l.retry_count)} بار` : ''}</span>
                    ${l.status !== 'sent' && l.error_message ? `<span style="color:var(--danger)">${esc(l.error_message)}</span>` : ''}
                  </div>
                  <button type="button" class="btn" style="height:28px;padding:0 10px;font-size:11px" data-od-sms-resend="${l.id}">ارسال مجدد ↻</button>
                </div>
              `).join('')}
            </div>
          ` : '<div class="muted" style="font-size:12px">هنوز پیامکی برای این سفارش ثبت نشده است.</div>'}
        </div>
      </section>
    `;
  }

  function renderOrderReceiptInlineBlock(o) {
    if (!/^https?:\/\//i.test(o.receiptUrl || '') || o.receiptStatus === 'pending') return '';
    const url = esc(o.receiptUrl);
    const [label, tone] = {
      approved: ['واریز تایید شد', 'completed'],
      rejected: ['فیش رد شد', 'cancelled'],
    }[o.receiptStatus] || ['بررسی‌شده', ''];
    const metaChips = [];
    if (o.receiptRef) metaChips.push(`<span class="rh-receipt-chip">کد پیگیری: <b dir="ltr">${esc(o.receiptRef)}</b></span>`);
    if (o.receiptCardLast4) metaChips.push(`<span class="rh-receipt-chip">۴ رقم کارت: <b dir="ltr">${esc(o.receiptCardLast4)}</b></span>`);
    return `
      <div class="od-cust-rcpt-sub">
        <div class="od-cust-rcpt-head">
          <span>فیش واریزی این سفارش</span>
          <span class="badge" data-status="${tone}">${label}</span>
        </div>
        <div class="od-rcpt-hist">
          <a class="od-rcpt-hist-thumb" href="${url}" data-receipt-lightbox="${url}" data-receipt-title="فیش سفارش #${esc(o.orderNumber || o.id)}" aria-label="بزرگنمایی تصویر فیش">
            <img src="${url}" alt="تصویر فیش واریز" loading="lazy" referrerpolicy="no-referrer">
          </a>
          <div class="od-rcpt-hist-meta">
            ${metaChips.length ? `<div class="rh-receipt-meta-chips">${metaChips.join('')}</div>` : '<span class="muted" style="font-size:11.5px">برای بزرگنمایی تصویر فیش کلیک کنید</span>'}
            ${o.receiptStatus === 'rejected' && o.receiptRejectReason ? `<div class="rh-receipt-reason-note">علت رد: ${esc(o.receiptRejectReason)}</div>` : ''}
          </div>
        </div>
      </div>
    `;
  }

  function renderDrawerReceipt(o) {
    if (!/^https?:\/\//i.test(o.receiptUrl || '')) return '';
    const url = esc(o.receiptUrl);
    const [label, tone] = {
      approved: ['واریز تایید شد', 'completed'],
      rejected: ['فیش رد شد', 'cancelled'],
      pending: ['در انتظار بررسی', 'pending'],
    }[o.receiptStatus] || ['غیرقابل بررسی', ''];
    const metaChips = [];
    if (o.receiptRef) metaChips.push(`<span class="rh-receipt-chip">کد پیگیری: <b dir="ltr">${esc(o.receiptRef)}</b></span>`);
    if (o.receiptCardLast4) metaChips.push(`<span class="rh-receipt-chip">۴ رقم کارت: <b dir="ltr">${esc(o.receiptCardLast4)}</b></span>`);
    return `
      <section class="d-sec">
        <div class="od-receipt-card" data-receipt-order-id="${o.id}">
          <a class="od-receipt-thumb" href="${url}" data-receipt-lightbox="${url}" data-receipt-title="فیش سفارش #${esc(o.orderNumber || o.id)}" aria-label="بزرگنمایی تصویر فیش">
            <img src="${url}" alt="تصویر فیش واریز" loading="lazy" referrerpolicy="no-referrer">
          </a>
          <div class="od-receipt-info">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
              <b>فیش کارت‌به‌کارت</b>
              <span class="badge" data-status="${tone}">${label}</span>
            </div>
            ${metaChips.length ? `<div class="rh-receipt-meta-chips">${metaChips.join('')}</div>` : ''}
            ${o.receiptStatus === 'rejected' && o.receiptRejectReason ? `<div class="rh-receipt-reason-note">علت رد: ${esc(o.receiptRejectReason)}</div>` : ''}
            ${o.receiptStatus === 'pending' && o.receiptRevision && canCap('rh_manage_receipts') ? `
              <div class="od-receipt-actions">
                <button class="btn primary" type="button" data-receipt-decision="approve">✅ تایید واریز</button>
                <button class="btn" type="button" data-receipt-toggle-reject>❌ رد فیش</button>
              </div>
              <div class="rh-reject-box" data-reject-box hidden>
                <div class="rh-reject-chips">
                  <button type="button" class="rh-reject-chip" data-reject-chip="مبلغ واریزی با مبلغ سفارش مغایرت دارد">مبلغ مغایر است</button>
                  <button type="button" class="rh-reject-chip" data-reject-chip="تصویر فیش ناخوانا یا ناقص است">تصویر ناخوانا</button>
                  <button type="button" class="rh-reject-chip" data-reject-chip="واریزی به حساب فروشگاه یافت نشد">واریز یافت نشد</button>
                </div>
                <input type="text" class="rh-ctl-input" data-reject-reason-input placeholder="دلیل رد فیش (اختیاری — به مشتری نمایش داده می‌شود)">
                <div style="display:flex;gap:6px">
                  <button class="btn rh-share-danger" type="button" data-receipt-decision="reject">ثبت رد فیش</button>
                  <button class="btn" type="button" data-receipt-toggle-reject>انصراف</button>
                </div>
              </div>` : ''}
          </div>
        </div>
      </section>`;
  }

  function renderDrawer(o) {
    state.openId = o.id;
    state.openDetail = o;
    const st = STATUS[o.status] || STATUS_META[o.status] || { label: o.statusLabel || o.status };
    const orderNum = o.orderNumber || o.id;

    const itemsHtml = (o.items || []).map(i => `
      <div class="item">
        <div class="thumb">${i.img ? `<img src="${esc(i.img)}" alt="" style="width:100%;height:100%;object-fit:cover">` : esc(i.c || '•')}</div>
        <div class="nm">
          <b>${esc(i.n || '')}</b>
          <span class="num">${fa(i.q || 0)} × ${money(i.p || 0)}</span>
        </div>
        <div class="pr num">${money(i.t ?? ((i.q || 0) * (i.p || 0)))}</div>
      </div>`).join('');

    const opts = Object.keys(STATUS).map(k =>
      `<option value="${esc(k)}" ${o.status === k ? 'selected' : ''}>${esc(STATUS[k].label)}</option>`
    ).join('');

    const carriers = ['پست پیشتاز', 'پست سفارشی', 'تیپاکس', 'چاپار', 'ماهکس', 'پیک موتوری', 'باربری', 'سایر'];
    const curCarrier = o.trackingCarrier || 'پست پیشتاز';
    const carrierOpts = carriers.map(c =>
      `<option value="${esc(c)}" ${curCarrier === c ? 'selected' : ''}>${esc(c)}</option>`
    ).join('');

    const avatarChar = Array.from(o.name || 'م')[0] || 'م';
    const fullShipCopy = [
      `گیرنده: ${o.name || '—'}`,
      o.phone ? `تلفن: ${o.phone}` : '',
      o.addr ? `نشانی: ${o.addr}` : '',
      o.postcode ? `کد پستی: ${o.postcode}` : ''
    ].filter(Boolean).join('\n');

    $('#drawer').innerHTML = `
      <div class="d-head">
        <div>
          <div class="t1" id="drawerTitle">
            سفارش <span class="oid num"><span>#</span>${esc(faId(orderNum))}</span>
            ${o.isDelayed ? `<span class="row-ind delay-ind">تأخیر +۲۴ ساعت</span>` : ''}
          </div>
          <div class="t2 num">${esc(o.date || '')} — ${esc(o.time || '')}</div>
        </div>
        <button type="button" class="circle" data-close aria-label="بستن">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
      </div>

      <div class="d-body">
        ${o.status === 'trash' ? `
          <div class="cust-note-box" style="background:var(--danger-bg);color:var(--danger);display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px">
            <span>این سفارش در زباله‌دان قرار دارد.</span>
            <button type="button" class="btn" style="height:28px;font-size:11.5px" data-restore-drawer="${o.id}">بازیابی سفارش</button>
          </div>
        ` : ''}

        <section class="d-sec" style="padding-top:4px">
          <div class="status-row">
            <span class="badge" data-status="${esc(o.status)}" id="dStatus">${esc(st.label)}</span>
            <div class="select" style="margin-inline-start:auto;min-width:155px;max-width:185px">
              <select id="statusSelect" aria-label="تغییر وضعیت سفارش">${opts}</select>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
            </div>
            ${(canCap('rh_manage_shipments') || canCap('rh_manage_print')) ? `
            <button type="button" class="icon-btn" data-print-thermal="${o.id}" title="${(o.printedTypes && o.printedTypes.thermal) ? 'چاپ فیش حرارتی (چاپ‌شده ✓)' : 'چاپ فیش حرارتی'}" aria-label="چاپ فیش حرارتی">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3v18l2.5-1.5L10 21l2-1.5L14 21l2.5-1.5L19 21V3l-2.5 1.5L14 3l-2 1.5L10 3 7.5 4.5 5 3z"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
            </button>
            <button type="button" class="icon-btn" data-print="${o.id}" title="${(o.printedTypes && o.printedTypes.invoice) ? 'چاپ فاکتور فروش (چاپ‌شده ✓)' : 'چاپ فاکتور فروش'}" aria-label="چاپ فاکتور">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2"/><rect x="7" y="14" width="10" height="7" rx="1"/></svg>
            </button>
            <button type="button" class="icon-btn" data-print-label="${o.id}" title="${(o.printedTypes && o.printedTypes.label) ? 'چاپ برچسب پستی (چاپ‌شده ✓)' : 'چاپ برچسب پستی'}" aria-label="چاپ برچسب پستی">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h6M7 13h10"/></svg>
            </button>
            <button type="button" class="icon-btn${(o.invoiceShare && !o.invoiceShare.isExpired) ? ' has-share-link' : ''}" data-share-invoice="${o.id}" data-order-num="${esc(o.num || o.id)}" title="${(o.invoiceShare && !o.invoiceShare.isExpired) ? 'لینک اشتراک فاکتور (فعال)' : 'ایجاد لینک اشتراک فاکتور بدون نیاز به ورود'}" aria-label="لینک اشتراک فاکتور">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
            </button>
            ` : ''}
          </div>
        </section>

        ${renderDrawerReceipt(o)}

        <section class="d-sec">
          <div class="d-label">
            <span>گیرنده و مقصد ارسال</span>
            <button type="button" class="copy-btn" data-copy-val="${esc(fullShipCopy)}" data-copy-lbl="اطلاعات گیرنده">کپی اطلاعات</button>
          </div>
          <div class="drw-recv-card">
            <div class="drw-recv-head">
              <div class="person" style="margin:0">
                <span class="av" style="width:34px;height:34px;font-size:12px">${esc(avatarChar)}</span>
                <div>
                  <b>${esc(o.name || 'مهمان')}</b>
                  <span class="num">${o.phone ? `<a href="tel:${esc(o.phone)}" style="color:inherit;text-decoration:none">${esc(faId(o.phone))}</a>` : 'بدون شماره'}</span>
                </div>
              </div>
              ${o.phone ? `<button type="button" class="copy-btn" data-copy-val="${esc(o.phone)}" data-copy-lbl="شماره موبایل">کپی موبایل</button>` : ''}
            </div>
            <div class="drw-recv-addr">
              ${esc(o.addr || 'آدرسی ثبت نشده است')}${o.postcode ? ` · <span class="muted num">کد پستی: ${esc(faId(o.postcode))}</span>` : ''}
            </div>
          </div>
          ${o.customerNote ? `<div class="cust-note-box" style="margin-top:8px"><b>یادداشت خریدار:</b> ${esc(o.customerNote)}</div>` : ''}
        </section>

        <section class="d-sec">
          <div class="d-label">اقلام سفارش <span class="num" style="letter-spacing:0">${fa(o.qty || 0)} قلم</span></div>
          <div class="items">${itemsHtml || '<div class="muted">قلمی یافت نشد</div>'}</div>
          <div class="drw-summary-bar">
            <div class="drw-summary-meta">
              <span>پرداخت: <b style="color:var(--ink-2)">${esc(o.pay || '—')}</b></span>
              ${o.shippingMethod && o.shippingMethod !== '—' ? `<span>· ارسال: <b style="color:var(--ink-2)">${esc(o.shippingMethod)}</b></span>` : ''}
            </div>
            <div class="drw-summary-total">
              <span>مبلغ کل:</span>
              <b class="num">${money(o.total || 0)}</b>
            </div>
          </div>
        </section>

        <section class="d-sec">
          <div class="d-label">
            <span>کد رهگیری مرسوله</span>
            ${o.trackingCode ? `<button type="button" class="copy-btn" data-copy-val="${esc(o.trackingCode)}" data-copy-lbl="کد رهگیری">کپی کد</button>` : ''}
          </div>
          ${canCap('rh_manage_shipments') ? `
          <form class="drw-trk-inline" id="trackingForm">
            <select id="trkCarrier" class="rh-ctl-input" style="flex:0 0 112px;height:34px;font-size:12px">${carrierOpts}</select>
            <input type="text" id="trkCode" class="rh-ctl-input num" dir="ltr" style="text-align:right;height:34px" placeholder="بارکد رهگیری مرسوله…" value="${esc(o.trackingCode || '')}">
            <button type="submit" class="btn primary" style="height:34px;padding:0 12px;flex:none">ثبت</button>
          </form>
          <div class="rh-trk-tools-row">
            <button type="button" class="btn" id="drwSorenapostIssueBtn" data-sp-order="${o.id}" data-existing-code="${esc(o.trackingCode || (Array.isArray(o.shipments) && o.shipments[0] && o.shipments[0].code) || '')}" title="${(o.trackingCode || (Array.isArray(o.shipments) && o.shipments.some(s => s && s.code))) ? 'این سفارش قبلاً کد رهگیری دارد — صدور بارکد جدید' : 'صدور آنی بارکد از مرکز لجستیک'}">${(o.trackingCode || (Array.isArray(o.shipments) && o.shipments.some(s => s && s.code))) ? 'صدور بارکد جدید' : 'صدور آنی بارکد'}</button>
            <button type="button" class="btn" data-open-ocr="drawer" data-ocr-order="${o.id}" title="تشخیص کد از تصویر رسید">تشخیص از رسید</button>
            ${(o.trackingCode || (Array.isArray(o.shipments) && o.shipments.some(s => s && s.code))) ? `<button type="button" class="btn rh-cert-ic-btn" data-open-cert="drawer" data-cert-order="${o.id}" title="گواهی تصویری ارسال" aria-label="گواهی تصویری ارسال"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2.5"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 15l-4.5-4.5L7 20"/></svg></button>` : ''}
          </div>
          ` : `<div class="muted" style="font-size:12px">${o.trackingCode ? esc(faId(o.trackingCode)) + ' (' + esc(o.trackingCarrier || 'پست') + ')' : 'کد رهگیری ثبت نشده است.'}</div>`}
        </section>
        ${renderDrawerSmsLogs(o)}
      </div>

      <div class="d-foot">
        <a class="btn" href="${esc(getNativeWcOrderUrl(o))}">مشاهده سفارش در ووکامرس</a>
        <button type="button" class="btn primary" data-open-full-page="${o.id}">باز کردن صفحه سفارش</button>
      </div>`;

    $('#drawer').classList.add('open');
    $('#scrim').classList.add('show');
  }

  function closeDrawer() {
    $('#drawer')?.classList.remove('open');
    $('#scrim')?.classList.remove('show');
    state.openId = null;
    state.openDetail = null;
  }

  /* ================= Dedicated Single Order Page (#section-order-detail) ================= */
  const LIFECYCLE_STEPS = [
    { k: 'pending', l: 'در انتظار پرداخت' },
    { k: 'onhold', l: 'در انتظار بررسی' },
    { k: 'processing', l: 'در حال آماده‌سازی' },
    { k: 'completed', l: 'تکمیل و ارسال‌شده' }
  ];

  function getNativeWcOrderUrl(o) {
    if (o && o.editUrl) return o.editUrl;
    const oid = (o && o.id) ? o.id : '';
    return (SB.adminUrl || '/wp-admin/') + `post.php?post=${encodeURIComponent(oid)}&action=edit&rasadkhaneh_native=1`;
  }

  function syncOrderUrl(orderId, push = true) {
    if (typeof window === 'undefined' || !window.history || typeof window.history.pushState !== 'function') return;
    try {
      const url = new URL(window.location.href);
      if (orderId) {
        url.searchParams.set('order_id', String(orderId));
      } else {
        url.searchParams.delete('order_id');
      }
      if (url.href !== window.location.href) {
        const stObj = { section: orderId ? 'order-detail' : state.section, orderId: orderId ? +orderId : null };
        if (push) window.history.pushState(stObj, '', url.href);
        else window.history.replaceState(stObj, '', url.href);
      }
    } catch (e) {
      /* ignore URL parsing in non-standard environments */
    }
  }

  function syncOrderPageNavButtons() {
    const prevBtn = $('#odPrevOrderBtn');
    const nextBtn = $('#odNextOrderBtn');
    if (!prevBtn || !nextBtn || !state.pageOrderId) return;
    const idx = state.rows.findIndex(r => +r.id === +state.pageOrderId);
    if (idx > 0) {
      prevBtn.disabled = false;
      prevBtn.dataset.odOpen = String(state.rows[idx - 1].id);
      prevBtn.title = `سفارش قبلی (#${faId(state.rows[idx - 1].orderNumber || state.rows[idx - 1].id)})`;
    } else {
      prevBtn.disabled = true;
      delete prevBtn.dataset.odOpen;
    }
    if (idx >= 0 && idx < state.rows.length - 1) {
      nextBtn.disabled = false;
      nextBtn.dataset.odOpen = String(state.rows[idx + 1].id);
      nextBtn.title = `سفارش بعدی (#${faId(state.rows[idx + 1].orderNumber || state.rows[idx + 1].id)})`;
    } else {
      nextBtn.disabled = true;
      delete nextBtn.dataset.odOpen;
    }
  }

  let orderPageReqSeq = 0;

  function openOrderPage(id, pushHistory = true, preloadedOrder = null) {
    const oid = Number(id) || 0;
    if (!oid) return;
    closeFloatingPortals();
    closeDrawer();

    state.section = 'order-detail';
    if (+state.pageOrderId !== oid) {
      state.editingOrderItems = false;
      state.itemDraft = null;
    }
    state.pageOrderId = oid;
    state.pageOrderDetail = preloadedOrder || null;

    $$('.app-section').forEach(s => s.classList.toggle('active', s.id === 'section-order-detail'));
    $$('[data-section]').forEach(a => {
      if (a.dataset.section === 'orders') a.setAttribute('aria-current', 'page');
      else a.removeAttribute('aria-current');
    });
    updateBulkBar();

    const crumb = document.querySelector('.crumbs .crumb-text');
    if (crumb) crumb.textContent = `سفارش #${faId(oid)}`;

    if (pushHistory !== null) {
      syncOrderUrl(oid, !!pushHistory);
    }

    document.querySelector('.content')?.scrollTo({ top: 0, behavior: 'smooth' });

    const host = $('#orderPageHost');
    if (!host) return;

    if (preloadedOrder && +preloadedOrder.id === oid) {
      renderOrderPage(preloadedOrder);
      return;
    }

    const reqId = ++orderPageReqSeq;
    host.innerHTML = `
      <div class="od-top">
        <div class="od-title-wrap">
          <div class="od-back-row">
            <button type="button" class="od-back-btn" data-od-back>
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
              بازگشت به لیست سفارش‌ها
            </button>
          </div>
          <h1 class="od-h1">سفارش <span class="oid num"><span>#</span>${faId(oid)}</span></h1>
          <div class="od-submeta"><span class="rh-spin" style="color:var(--accent-ink)"></span> در حال بارگذاری جزئیات کامل سفارش…</div>
        </div>
      </div>
      <div class="od-stepper" aria-hidden="true">
        <span class="rh-skel" style="height:36px;border-radius:11px"></span>
        <span class="rh-skel" style="height:36px;border-radius:11px"></span>
        <span class="rh-skel" style="height:36px;border-radius:11px"></span>
        <span class="rh-skel" style="height:36px;border-radius:11px"></span>
      </div>
      <div class="od-layout" aria-hidden="true">
        <div class="od-col">
          <div class="od-card" style="padding:20px;display:flex;flex-direction:column;gap:12px">
            <span class="rh-skel" style="width:140px;height:16px"></span>
            <span class="rh-skel card-blk" style="height:56px"></span>
            <span class="rh-skel card-blk" style="height:56px"></span>
            <span class="rh-skel card-blk" style="height:90px"></span>
          </div>
          <div class="od-card" style="padding:20px;display:grid;grid-template-columns:1fr 1fr;gap:14px">
            <span class="rh-skel card-blk" style="height:120px"></span>
            <span class="rh-skel card-blk" style="height:120px"></span>
          </div>
        </div>
        <div class="od-col">
          <div class="od-card" style="padding:20px;display:flex;flex-direction:column;gap:10px">
            <span class="rh-skel" style="width:110px;height:15px"></span>
            <span class="rh-skel card-blk" style="height:80px"></span>
          </div>
          <div class="od-card" style="padding:20px;display:flex;flex-direction:column;gap:10px">
            <span class="rh-skel" style="width:120px;height:15px"></span>
            <span class="rh-skel card-blk" style="height:95px"></span>
          </div>
        </div>
      </div>
    `;

    api('rasadkhaneh_get_order', { order_id: oid }).then(data => {
      if (reqId !== orderPageReqSeq || state.pageOrderId !== oid) return;
      state.pageOrderDetail = data.order;
      renderOrderPage(data.order);
    }).catch(e => {
      console.error(e);
      if (reqId !== orderPageReqSeq || state.pageOrderId !== oid) return;
      const fallbackWcUrl = getNativeWcOrderUrl({ id: oid });
      host.innerHTML = `
        <div class="od-top">
          <div class="od-title-wrap">
            <div class="od-back-row">
              <button type="button" class="od-back-btn" data-od-back>→ بازگشت به لیست سفارش‌ها</button>
            </div>
            <h1 class="od-h1">سفارش <span class="oid num"><span>#</span>${faId(oid)}</span></h1>
          </div>
        </div>
        <div class="od-card" style="padding:32px;text-align:center">
          <div style="color:var(--danger);font-weight:700;font-size:15px;margin-bottom:8px">${esc(e.message || 'خطا در دریافت اطلاعات سفارش')}</div>
          <div class="muted" style="margin-bottom:16px">ممکن است سفارش حذف شده باشد یا نوع آن غیرمعمول باشد.</div>
          <div style="display:inline-flex;gap:8px;flex-wrap:wrap;justify-content:center">
            <button type="button" class="btn" data-od-back>بازگشت به سفارش‌ها</button>
            <a class="btn wc-native-btn" href="${esc(fallbackWcUrl)}">بررسی در صفحه سفارش ووکامرس ↗</a>
          </div>
        </div>
      `;
    });
  }

  function initItemDraftFromOrder(o) {
    state.itemDraft = {
      orderId: +o.id,
      items: (o.items || []).map(it => ({
        itemId: +it.itemId || 0,
        productId: +it.productId || 0,
        name: it.n || 'محصول',
        sku: it.sku || '',
        img: it.img || '',
        c: it.c || '•',
        meta: it.meta || [],
        unitPrice: Number(it.q) > 0 ? (Number(it.t ?? (it.q * it.p)) / Number(it.q)) : (Number(it.p) || 0),
        qty: Math.max(1, Number(it.q) || 1),
        removed: false
      })),
      addItems: [],
      shipCost: Math.max(0, Number(o.ship) || 0)
    };
  }

  function renderOrderPage(o) {
    const host = $('#orderPageHost');
    if (!host || !o) return;
    state.pageOrderId = +o.id;
    state.pageOrderDetail = o;
    if (!o.isItemsEditable) {
      state.editingOrderItems = false;
      state.itemDraft = null;
    } else if (state.editingOrderItems && (!state.itemDraft || +state.itemDraft.orderId !== +o.id)) {
      initItemDraftFromOrder(o);
    }
    const isEditingItems = !!(state.editingOrderItems && o.isItemsEditable && state.itemDraft);

    const orderNum = o.orderNumber || o.id;
    const crumb = document.querySelector('.crumbs .crumb-text');
    if (crumb) crumb.textContent = `سفارش #${faId(orderNum)}`;

    const st = STATUS[o.status] || STATUS_META[o.status] || { label: o.statusLabel || o.status };
    const nativeWcUrl = getNativeWcOrderUrl(o);

    // Stepper HTML
    const curStepIdx = LIFECYCLE_STEPS.findIndex(s => s.k === o.status);
    const stepperHtml = LIFECYCLE_STEPS.map((s, idx) => {
      let cls = '';
      let dotTxt = fa(idx + 1);
      if (o.status === 'completed') {
        cls = 'is-done';
        dotTxt = '✓';
      } else if (curStepIdx >= 0) {
        if (idx < curStepIdx) { cls = 'is-done'; dotTxt = '✓'; }
        else if (idx === curStepIdx) { cls = 'is-active'; }
      }
      return `
        <button type="button" class="od-step ${cls}" data-od-step="${esc(s.k)}" title="تغییر سریع وضعیت به «${esc(s.l)}»">
          <span class="st-dot num">${dotTxt}</span>
          <span>${esc(s.l)}</span>
        </button>
      `;
    }).join('');

    // Items Table Rows (Read-only or Editable Draft)
    let itemsRowsHtml = '';
    let displayQtySum = o.qty || 0;
    let displaySubtotal = o.subtotal || 0;
    let displayShip = o.ship || 0;
    let displayTotal = o.total || 0;

    if (isEditingItems) {
      const draft = state.itemDraft;
      const activeExisting = draft.items.filter(x => !x.removed);
      displayQtySum = activeExisting.reduce((s, x) => s + (Number(x.qty) || 0), 0)
        + draft.addItems.reduce((s, x) => s + (Number(x.qty) || 0), 0);
      displaySubtotal = activeExisting.reduce((s, x) => s + (Number(x.unitPrice) || 0) * (Number(x.qty) || 0), 0)
        + draft.addItems.reduce((s, x) => s + (Number(x.price) || 0) * (Number(x.qty) || 0), 0);
      displayShip = Math.max(0, Number(draft.shipCost) || 0);
      const feesNet = (o.fees || []).reduce((s, f) => s + (Number(f.total) || 0), 0);
      displayTotal = Math.max(0, displaySubtotal + displayShip + (Number(o.tax) || 0) - (Number(o.disc) || 0) + feesNet);

      const existingRows = activeExisting.map(it => {
        const lineTot = (Number(it.unitPrice) || 0) * (Number(it.qty) || 0);
        return `
          <tr>
            <td>
              <div class="od-prod-cell">
                <div class="od-prod-thumb">${it.img ? `<img src="${esc(it.img)}" alt="">` : esc(it.c || '•')}</div>
                <div>
                  <span class="od-prod-title">${esc(it.name)}</span>
                  ${it.sku ? `<div class="od-prod-meta"><span class="od-meta-pill num">SKU: ${esc(it.sku)}</span></div>` : ''}
                </div>
              </div>
            </td>
            <td class="num">${money(it.unitPrice)}</td>
            <td>
              <div class="od-qty-ctl">
                <button type="button" data-od-item-delta="-1" data-od-item-id="${it.itemId}" aria-label="کاهش تعداد">−</button>
                <input type="number" class="num" min="1" value="${it.qty}" data-od-item-qty="${it.itemId}" aria-label="تعداد">
                <button type="button" data-od-item-delta="1" data-od-item-id="${it.itemId}" aria-label="افزایش تعداد">+</button>
              </div>
            </td>
            <td class="num" style="text-align:left">
              <div style="display:inline-flex;align-items:center;gap:8px">
                <b style="font-size:13.5px">${money(lineTot)}</b>
                <button type="button" class="od-item-rm" data-od-item-rm="${it.itemId}" title="حذف این قلم از سفارش">×</button>
              </div>
            </td>
          </tr>
        `;
      });

      const addedRows = draft.addItems.map((ad, aIdx) => {
        const lineTot = (Number(ad.price) || 0) * (Number(ad.qty) || 0);
        return `
          <tr style="background:var(--accent-soft)">
            <td>
              <div class="od-prod-cell">
                <div class="od-prod-thumb">＋</div>
                <div>
                  <span class="od-prod-title">${esc(ad.name)}</span>
                  <div class="od-prod-meta"><span class="od-meta-pill">قلم جدید</span></div>
                </div>
              </div>
            </td>
            <td class="num">${money(ad.price)}</td>
            <td>
              <div class="od-qty-ctl">
                <button type="button" data-od-new-delta="-1" data-od-new-idx="${aIdx}">−</button>
                <input type="number" class="num" min="1" value="${ad.qty}" data-od-new-qty="${aIdx}">
                <button type="button" data-od-new-delta="1" data-od-new-idx="${aIdx}">+</button>
              </div>
            </td>
            <td class="num" style="text-align:left">
              <div style="display:inline-flex;align-items:center;gap:8px">
                <b style="font-size:13.5px">${money(lineTot)}</b>
                <button type="button" class="od-item-rm" data-od-new-rm="${aIdx}" title="حذف قلم جدید">×</button>
              </div>
            </td>
          </tr>
        `;
      });

      itemsRowsHtml = [...existingRows, ...addedRows].join('');
    } else {
      itemsRowsHtml = (o.items || []).map(it => {
        const metaPills = [];
        if (it.sku) metaPills.push(`<span class="od-meta-pill num">SKU: ${esc(it.sku)}</span>`);
        (it.meta || []).forEach(m => {
          metaPills.push(`<span class="od-meta-pill">${esc(m.k)}: ${esc(m.v)}</span>`);
        });
        if (it.viewUrl) {
          metaPills.push(`<a class="od-meta-pill" href="${esc(it.viewUrl)}" target="_blank" rel="noopener" style="text-decoration:none;color:var(--accent-ink)">نمایش در سایت ↗</a>`);
        }
        const titleHtml = (it.productId && canCap('rh_manage_products'))
          ? `<a href="#products" class="od-prod-title" data-od-open-prod="${esc(it.productId)}" data-od-open-name="${esc(it.n || '')}">${esc(it.n || 'محصول')}</a>`
          : `<span class="od-prod-title">${esc(it.n || 'محصول')}</span>`;
        const lineTotal = it.t ?? ((it.q || 0) * (it.p || 0));
        const hasLineDisc = (it.sub || 0) > lineTotal + 1;

        return `
          <tr>
            <td>
              <div class="od-prod-cell">
                <div class="od-prod-thumb">${it.img ? `<img src="${esc(it.img)}" alt="">` : esc(it.c || '•')}</div>
                <div>
                  ${titleHtml}
                  ${metaPills.length ? `<div class="od-prod-meta">${metaPills.join('')}</div>` : ''}
                </div>
              </div>
            </td>
            <td class="num">${money(it.p || 0)}</td>
            <td class="num" style="font-weight:700">× ${fa(it.q || 0)}</td>
            <td class="num" style="text-align:left">
              ${hasLineDisc ? `<div class="muted" style="text-decoration:line-through;font-size:11px">${money(it.sub)}</div>` : ''}
              <b style="font-size:13.5px">${money(lineTotal)}</b>
            </td>
          </tr>
        `;
      }).join('');
    }

    // Fees & Coupons
    const feesHtml = (o.fees || []).map(f => `
      <div class="od-kv">
        <span>${esc(f.name || 'کارمزد / تخفیف')}</span>
        <b class="num" style="${f.total < 0 ? 'color:var(--ok)' : ''}">${f.total < 0 ? '− ' + money(Math.abs(f.total)) : money(f.total)}</b>
      </div>
    `).join('');

    const couponsBadges = (o.coupons || []).map(c =>
      `<span class="badge num" data-status="completed" style="font-size:11px">کوپن: ${esc(c)}</span>`
    ).join(' ');

    // Structured Unified Recipient Info (اطلاعات گیرنده)
    const b = o.billing || {};
    const s = o.shipping || {};
    const bFullName = [b.firstName, b.lastName].filter(Boolean).join(' ') || o.name || '';
    const bAddr = [b.stateName || b.state, b.city, b.address1, b.address2].filter(Boolean).join('، ') || o.addr || '';
    const bPostcode = b.postcode || o.postcode || '';

    const sFullName = [s.firstName, s.lastName].filter(Boolean).join(' ') || bFullName;
    const sAddr = [s.stateName || s.state, s.city, s.address1, s.address2].filter(Boolean).join('، ') || bAddr;
    const sPostcode = s.postcode || bPostcode;
    const recvPhone = b.phone || o.phone || '';
    const recvEmail = b.email || o.email || '';
    const recvCompany = s.company || b.company || '';

    const fullRecipientCopy = [
      sFullName ? `نام گیرنده: ${sFullName}${recvCompany ? ` (${recvCompany})` : ''}` : '',
      recvPhone ? `شماره موبایل: ${recvPhone}` : '',
      recvEmail ? `ایمیل: ${recvEmail}` : '',
      sAddr ? `آدرس: ${sAddr}` : '',
      sPostcode ? `کد پستی: ${sPostcode}` : '',
      (o.shippingMethod && o.shippingMethod !== '—') ? `روش ارسال: ${o.shippingMethod}` : ''
    ].filter(Boolean).join('\n');

    // State options for inline edit form
    const curStateCode = b.state || s.state || '';
    const hasStateInList = iranStates.some(stItem => stItem.code === curStateCode);
    const stateOptionsHtml = [
      `<option value="">انتخاب استان…</option>`,
      ...(!hasStateInList && curStateCode ? [`<option value="${esc(curStateCode)}" selected>${esc(b.stateName || curStateCode)}</option>`] : []),
      ...iranStates.map(stItem => `<option value="${esc(stItem.code)}" ${stItem.code === curStateCode ? 'selected' : ''}>${esc(stItem.name)}</option>`)
    ].join('');

    const editFirstName = b.firstName !== undefined && (b.firstName || b.lastName)
      ? b.firstName
      : (o.name || '').split(/\s+/)[0] || '';
    const editLastName = b.lastName !== undefined && (b.firstName || b.lastName)
      ? b.lastName
      : (o.name || '').split(/\s+/).slice(1).join(' ') || '';

    // Status Select & Carrier Select
    const statusOptsHtml = Object.keys(STATUS).map(k =>
      `<option value="${esc(k)}" ${o.status === k ? 'selected' : ''}>${esc(STATUS[k].label)}</option>`
    ).join('');

    const carriers = ['پست پیشتاز', 'پست سفارشی', 'تیپاکس', 'چاپار', 'ماهکس', 'پیک موتوری', 'باربری', 'سایر'];
    const curCarrier = o.trackingCarrier || 'پست پیشتاز';
    const carrierOpts = carriers.map(c =>
      `<option value="${esc(c)}" ${curCarrier === c ? 'selected' : ''}>${esc(c)}</option>`
    ).join('');

    // Flat Compact Notes Timeline
    const notesHtml = (o.notes || []).map(n => {
      const cls = n.customer ? 'is-customer' : (n.sys ? '' : 'is-admin');
      return `
        <div class="od-tl-row ${cls}" data-note-kind="${n.sys ? 'system' : 'admin'}">
          <span class="od-tl-dot"></span>
          <div class="od-tl-head">
            <span class="od-tl-who">${esc(n.by || '')} ${n.customer ? '<span class="od-tl-pill">ارسالی به مشتری</span>' : ''}</span>
            <span class="od-tl-right">
              <span class="od-tl-time">${esc(n.at || '')}</span>
              ${n.id ? `<button type="button" class="tl-del" data-od-del-note="${n.id}" title="حذف این یادداشت">×</button>` : ''}
            </span>
          </div>
          <div class="od-tl-txt">${esc(n.t || '')}</div>
        </div>
      `;
    }).join('');

    const avatarChar = Array.from(o.name || 'م')[0] || 'م';
    const custSearchKey = o.phone || (o.billing && o.billing.phone) || o.email || o.name || '';

    host.innerHTML = `
      <div class="od-top">
        <div class="od-title-wrap" style="width:100%">
          <div class="od-head-row">
            <h1 class="od-h1">
              <span>سفارش <span class="oid num"><span>#</span>${esc(faId(orderNum))}</span></span>
              <span class="badge" data-status="${esc(o.status)}">${esc(st.label)}</span>
              ${o.isDelayed ? `<span class="row-ind delay-ind">تأخیر +${fa(o.delayHours || 24)} ساعت</span>` : ''}
              ${o.customerNote ? `<span class="row-ind note-ind">دارای یادداشت خریدار</span>` : ''}
            </h1>

            <div class="od-back-row">
              <div class="od-nav-pair">
                <button type="button" id="odPrevOrderBtn" disabled aria-label="سفارش قبلی">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>
                </button>
                <button type="button" id="odNextOrderBtn" disabled aria-label="سفارش بعدی">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 6l-6 6 6 6"/></svg>
                </button>
              </div>
              <button type="button" class="od-back-btn" data-od-back>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                بازگشت به لیست سفارش‌ها
              </button>
            </div>
          </div>

          <div class="od-submeta">
            <span class="num">ثبت‌شده در ${esc(o.date || '')} ساعت ${esc(o.time || '')}</span>
            <span>·</span>
            <span>کانال ثبت: <b style="color:var(--ink-2)">${esc(o.channel || 'وب‌سایت')}</b></span>
            ${o.datePaid ? `<span>·</span><span class="num">پرداخت: ${esc(o.datePaid)}</span>` : ''}
            ${o.customerIp ? `<span>·</span><span>IP: <b class="num" dir="ltr" style="color:var(--ink-2)">${esc(o.customerIp)}</b></span>` : ''}
          </div>
        </div>

        <div class="od-acts">
          ${o.customerTrackingUrl ? `
            <button type="button" class="btn" data-copy-val="${esc(o.customerTrackingUrl)}" data-copy-lbl="لینک اختصاصی پیگیری مشتری" title="کپی لینک مستقیم پیگیری بدون نیاز به رمز برای ارسال به مشتری">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>
              کپی لینک پیگیری مشتری
            </button>
          ` : ''}
          ${canCap('rh_manage_messages') ? `
          <button type="button" class="btn" data-od-tg-send="${o.id}" title="ارسال دستی مشخصات کامل این سفارش به پیام‌رسان‌های متصل‌شده">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21.5 3.5L2.5 11l7 2.8L18 7l-5.8 8.3.3 5.2 3.3-3.2 4.2 3.2z"/></svg>
            ارسال به پیام‌رسان
          </button>
          ` : ''}
          ${(canCap('rh_manage_shipments') || canCap('rh_manage_print')) ? `
          <button type="button" class="btn" data-od-thermal="${o.id}" title="${(o.printedTypes && o.printedTypes.thermal) ? 'قبلاً چاپ شده است' : 'چاپ فیش حرارتی'}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3v18l2.5-1.5L10 21l2-1.5L14 21l2.5-1.5L19 21V3l-2.5 1.5L14 3l-2 1.5L10 3 7.5 4.5 5 3z"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
            فیش حرارتی${(o.printedTypes && o.printedTypes.thermal) ? ' ✓' : ''}
          </button>
          <button type="button" class="btn" data-od-print="${o.id}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2"/><rect x="7" y="14" width="10" height="7" rx="1"/></svg>
            چاپ فاکتور${(o.printedTypes && o.printedTypes.invoice) ? ' ✓' : ''}
          </button>
          <button type="button" class="btn" data-od-label="${o.id}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 9h6M7 13h10"/></svg>
            برچسب پستی
          </button>
          <button type="button" class="btn" data-od-share-invoice="${o.id}" data-order-num="${esc(o.num || o.id)}" title="ایجاد یا مدیریت لینک عمومی فاکتور بدون نیاز به ورود">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
            لینک فاکتور${(o.invoiceShare && !o.invoiceShare.isExpired) ? ' •' : ''}
          </button>
          ` : ''}
          <a class="btn wc-native-btn" href="${esc(nativeWcUrl)}" title="مشاهده و ویرایش کامل در صفحه سفارش پیش‌فرض خود ووکامرس">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><path d="M15 3h6v6"/><path d="M10 14L21 3"/></svg>
            باز کردن در صفحه سفارش ووکامرس
          </a>
        </div>
      </div>

      ${o.status === 'trash' ? `
        <div class="cust-note-box" style="background:var(--danger-bg);color:var(--danger);display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;padding:12px 16px;border-radius:14px">
          <b>این سفارش هم‌اکنون در زباله‌دان قرار دارد.</b>
          <button type="button" class="btn" data-od-restore="${o.id}">بازیابی سفارش از زباله‌دان</button>
        </div>
      ` : `
        <div class="od-stepper" role="group" aria-label="مراحل پردازش سفارش">
          ${stepperHtml}
        </div>
      `}

      ${o.receiptStatus === 'pending' ? renderDrawerReceipt(o) : ''}

      <div class="od-layout">
        <!-- MAIN COLUMN -->
        <div class="od-col">
          <!-- Card 1: Order Items & Totals -->
          <section class="od-card">
            <div class="od-card-head">
              <h3>اقلام سفارش (${fa(displayQtySum)} قلم)</h3>
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                ${couponsBadges}
                ${o.isItemsEditable ? `
                  <button type="button" class="btn" id="odToggleItemsEditBtn" style="height:30px;padding:0 12px;font-size:12px">
                    ${isEditingItems ? 'لغو ویرایش اقلام' : 'ویرایش اقلام سفارش ✎'}
                  </button>
                ` : ''}
              </div>
            </div>
            ${isEditingItems ? `
              <div class="od-items-toolbar">
                <div class="od-add-prod-wrap">
                  <input type="search" id="odAddProdSearch" class="rh-ctl-input" placeholder="جست‌وجوی نام محصول یا تنوع برای افزودن به سفارش…" autocomplete="off">
                  <div class="qo-prod-results" id="odAddProdResults" hidden></div>
                </div>
                <div style="display:flex;align-items:center;gap:8px">
                  <button type="button" class="btn" id="odCancelItemsEditBtn" style="height:34px">انصراف</button>
                  <button type="button" class="btn primary" id="odSaveItemsBtn" style="height:34px">ذخیره تغییرات اقلام</button>
                </div>
              </div>
            ` : ''}
            <div class="table-scroll">
              <table class="od-items-table">
                <thead>
                  <tr>
                    <th style="text-align:right">شرح محصول و ویژگی‌ها</th>
                    <th style="width:130px">فی واحد</th>
                    <th style="width:118px">تعداد</th>
                    <th style="width:165px;text-align:left">مبلغ کل</th>
                  </tr>
                </thead>
                <tbody>
                  ${itemsRowsHtml || '<tr><td colspan="4" class="muted" style="text-align:center;padding:24px">قلمی برای این سفارش ثبت نشده است.</td></tr>'}
                </tbody>
              </table>
            </div>

            <div class="od-totals-wrap">
              <div class="od-totals-box">
                <div class="od-kv"><span>جمع کل اقلام</span><b class="num">${money(displaySubtotal)}</b></div>
                <div class="od-kv">
                  <span>هزینه ارسال ${o.shippingMethod && o.shippingMethod !== '—' ? `<small class="muted">(${esc(o.shippingMethod)})</small>` : ''}</span>
                  ${isEditingItems
                    ? `<input type="number" id="odEditShipCost" class="rh-ctl-input num" min="0" step="1000" style="width:135px;height:30px;text-align:left" value="${Math.round(displayShip)}">`
                    : `<b class="num">${displayShip == 0 ? (i18n.free || 'رایگان') : money(displayShip)}</b>`
                  }
                </div>
                ${feesHtml}
                ${(o.tax || 0) > 0 ? `<div class="od-kv"><span>مالیات و عوارض</span><b class="num">${money(o.tax)}</b></div>` : ''}
                ${(o.disc || 0) > 0 ? `<div class="od-kv"><span>تخفیف کوپن</span><b class="num" style="color:var(--ok)">− ${money(o.disc)}</b></div>` : ''}
                ${(o.refunded || 0) > 0 ? `<div class="od-kv"><span>مبلغ مستردشده</span><b class="num" style="color:var(--danger)">− ${money(o.refunded)}</b></div>` : ''}
                <div class="od-kv" style="border-top:1px dashed var(--border);margin-top:4px;padding-top:10px">
                  <span style="font-weight:800;color:var(--ink);font-size:14px">مبلغ کل سفارش</span>
                  <b class="num" style="font-size:16px;font-weight:800;color:var(--accent-ink)">${money(displayTotal)}</b>
                </div>

                ${(o.remainingRefund || 0) > 0 ? `
                  <div style="margin-top:8px;padding-top:8px;border-top:1px solid var(--border-soft)">
                    <button type="button" class="link-btn" id="odToggleRefundBtn">ثبت استرداد وجه (Refund) جزئی یا کامل ▾</button>
                    <form class="refund-box" id="odRefundForm" hidden novalidate style="margin-top:8px">
                      <div style="display:flex;gap:6px;align-items:center">
                        <input type="number" id="odRefAmount" class="rh-ctl-input num" min="0" max="${o.remainingRefund}" step="any" placeholder="مبلغ استرداد (${esc(CURRENCY)})" required>
                        <button type="button" class="btn" id="odFillMaxRefundBtn" data-max="${o.remainingRefund}" style="height:36px;white-space:nowrap;font-size:11.5px">کل سقف (${fa(Math.round(o.remainingRefund))})</button>
                      </div>
                      <input type="text" id="odRefReason" class="rh-ctl-input" placeholder="علت استرداد وجه (اختیاری)…">
                      <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap">
                        <label class="note-type-lbl"><input type="checkbox" id="odRefRestock" checked> بازگرداندن موجودی اقلام به انبار</label>
                        <button type="submit" class="btn primary" style="height:32px">ثبت استرداد وجه</button>
                      </div>
                    </form>
                  </div>
                ` : ''}
              </div>
            </div>
          </section>

          <!-- Card 2: Unified Recipient Information (اطلاعات گیرنده) + Inline Editor -->
          <section class="od-card">
            <div class="od-card-head">
              <h3>اطلاعات گیرنده</h3>
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                <button type="button" class="btn" id="odCopyFullRecipientBtn" data-copy-val="${esc(fullRecipientCopy)}" data-copy-lbl="اطلاعات کامل گیرنده" style="height:30px;padding:0 12px;font-size:12px">
                  کپی کامل اطلاعات
                </button>
                <button type="button" class="btn" id="odToggleEditBtn" style="height:30px;padding:0 12px;font-size:12px">
                  ویرایش مشخصات و آدرس ✎
                </button>
              </div>
            </div>
            <div class="od-card-body">
              <div class="od-recv-box" id="odAddrReadView">
                <div class="od-recv-cell">
                  <div class="od-recv-main">
                    <span class="od-recv-lbl">نام گیرنده</span>
                    <b class="od-recv-data">${esc(sFullName || '—')}${recvCompany ? ` <small class="muted" style="font-weight:500">(${esc(recvCompany)})</small>` : ''}</b>
                  </div>
                  <button type="button" class="copy-btn" data-copy-val="${esc(sFullName)}" data-copy-lbl="نام گیرنده" ${sFullName ? '' : 'disabled'}>کپی</button>
                </div>

                <div class="od-recv-cell">
                  <div class="od-recv-main">
                    <span class="od-recv-lbl">شماره موبایل</span>
                    <b class="od-recv-data num" dir="ltr">${recvPhone ? `<a href="tel:${esc(recvPhone)}" style="color:inherit;text-decoration:none">${esc(faId(recvPhone))}</a>` : '—'}</b>
                  </div>
                  <button type="button" class="copy-btn" data-copy-val="${esc(recvPhone)}" data-copy-lbl="شماره موبایل" ${recvPhone ? '' : 'disabled'}>کپی</button>
                </div>

                <div class="od-recv-cell">
                  <div class="od-recv-main">
                    <span class="od-recv-lbl">ایمیل</span>
                    <b class="od-recv-data" dir="ltr">${esc(recvEmail || '—')}</b>
                  </div>
                  <button type="button" class="copy-btn" data-copy-val="${esc(recvEmail)}" data-copy-lbl="ایمیل" ${recvEmail ? '' : 'disabled'}>کپی</button>
                </div>

                <div class="od-recv-cell">
                  <div class="od-recv-main">
                    <span class="od-recv-lbl">کد پستی</span>
                    <b class="od-recv-data num" dir="ltr">${sPostcode ? esc(faId(sPostcode)) : '—'}</b>
                  </div>
                  <button type="button" class="copy-btn" data-copy-val="${esc(sPostcode)}" data-copy-lbl="کد پستی" ${sPostcode ? '' : 'disabled'}>کپی</button>
                </div>

                <div class="od-recv-cell is-full">
                  <div class="od-recv-main">
                    <span class="od-recv-lbl">آدرس کامل پستی</span>
                    <b class="od-recv-data">${esc(sAddr || 'آدرسی ثبت نشده است')}</b>
                    <span class="od-recv-ship-tag">روش ارسال: ${esc(o.shippingMethod || '—')}</span>
                  </div>
                  <button type="button" class="copy-btn" data-copy-val="${esc(sAddr)}" data-copy-lbl="آدرس گیرنده" ${sAddr ? '' : 'disabled'}>کپی</button>
                </div>
              </div>
              ${buildCustomerMessagingHtml(o)}

              ${o.customerNote ? `<div class="cust-note-box" style="margin-top:12px"><b>یادداشت خریدار هنگام ثبت سفارش:</b> ${esc(o.customerNote)}</div>` : ''}

              <form id="odEditDetailsForm" hidden style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border-soft)">
                <div class="qo-grid-2">
                  <div>
                    <label class="muted" style="display:block;margin-bottom:4px">نام</label>
                    <input type="text" id="odEdFirstName" class="rh-ctl-input" value="${esc(editFirstName)}">
                  </div>
                  <div>
                    <label class="muted" style="display:block;margin-bottom:4px">نام خانوادگی</label>
                    <input type="text" id="odEdLastName" class="rh-ctl-input" value="${esc(editLastName)}">
                  </div>
                  <div>
                    <label class="muted" style="display:block;margin-bottom:4px">شماره موبایل</label>
                    <input type="text" id="odEdPhone" class="rh-ctl-input num" dir="ltr" style="text-align:right" value="${esc(b.phone || o.phone || '')}">
                  </div>
                  <div>
                    <label class="muted" style="display:block;margin-bottom:4px">ایمیل</label>
                    <input type="email" id="odEdEmail" class="rh-ctl-input" dir="ltr" style="text-align:right" value="${esc(b.email || o.email || '')}">
                  </div>
                  <div>
                    <label class="muted" style="display:block;margin-bottom:4px">استان</label>
                    <select id="odEdState" class="rh-ctl-input">${stateOptionsHtml}</select>
                  </div>
                  <div>
                    <label class="muted" style="display:block;margin-bottom:4px">شهر</label>
                    <input type="text" id="odEdCity" class="rh-ctl-input" value="${esc(b.city || s.city || o.city || '')}">
                  </div>
                  <div>
                    <label class="muted" style="display:block;margin-bottom:4px">کد پستی</label>
                    <input type="text" id="odEdPostcode" class="rh-ctl-input num" dir="ltr" style="text-align:right" value="${esc(sPostcode)}">
                  </div>
                  <div>
                    <label class="muted" style="display:block;margin-bottom:4px">کد رهگیری تراکنش بانکی</label>
                    <input type="text" id="odEdTransId" class="rh-ctl-input num" dir="ltr" style="text-align:right" value="${esc(o.transactionId || '')}">
                  </div>
                  <div class="qo-span-2">
                    <label class="muted" style="display:block;margin-bottom:4px">نشانی خیابان و کوچه</label>
                    <input type="text" id="odEdAddress1" class="rh-ctl-input" value="${esc(b.address1 || s.address1 || o.addr || '')}">
                  </div>
                  <div class="qo-span-2">
                    <label class="muted" style="display:block;margin-bottom:4px">پلاک، واحد و جزئیات تکمیلی نشانی</label>
                    <input type="text" id="odEdAddress2" class="rh-ctl-input" value="${esc(b.address2 || s.address2 || '')}">
                  </div>
                  <div class="qo-span-2">
                    <label class="muted" style="display:block;margin-bottom:4px">یادداشت خریدار (نمایش روی فاکتور و برچسب)</label>
                    <textarea id="odEdCustNote" class="rh-ctl-input" rows="2" style="height:auto;padding:8px 10px">${esc(o.customerNote || '')}</textarea>
                  </div>
                </div>
                <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:12px">
                  <button type="button" class="btn" id="odCancelEditBtn">انصراف</button>
                  <button type="submit" class="btn primary" id="odSaveDetailsBtn">ذخیره تغییرات سفارش</button>
                </div>
              </form>
            </div>
          </section>

          <!-- Card 3 (Main Column): Customer Profile + Receipt History (right below Recipient Info) -->
          <section class="od-card">
            <div class="od-card-head">
              <h3>پرونده مشتری</h3>
              ${o.customerEditUrl ? `<a href="${esc(o.customerEditUrl)}" target="_blank" rel="noopener" style="font-size:11.5px;color:var(--accent-ink);text-decoration:none;font-weight:600">پروفایل کاربر ↗</a>` : ''}
            </div>
            <div class="od-card-body" style="display:flex;flex-direction:column;gap:10px">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
                <div class="person" style="margin:0">
                  <span class="av">${esc(avatarChar)}</span>
                  <div>
                    <b>${esc(o.name || 'مهمان')}</b>
                    <span>${o.customerId ? `کاربر عضو (#${faId(o.customerId)})` : 'خریدار مهمان'}</span>
                  </div>
                </div>
                ${custSearchKey ? `
                  <button type="button" class="btn" data-od-cust-orders="${esc(custSearchKey)}" style="height:32px;padding:0 12px;font-size:12px">
                    مشاهده تمام سفارش‌های این مشتری
                  </button>
                ` : ''}
              </div>
              <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;border-top:1px solid var(--border-soft);padding-top:10px">
                <div class="od-kv" style="padding:0"><span>تعداد کل سفارش‌ها</span><b class="num">${fa(o.orderCount || 1)} سفارش</b></div>
                <div class="od-kv" style="padding:0"><span>مجموع کل خرید</span><b class="num">${money(o.customerTotalSpent || o.total || 0)}</b></div>
              </div>
              ${renderOrderReceiptInlineBlock(o)}
            </div>
          </section>
        </div>

        <!-- SIDEBAR COLUMN -->
        <div class="od-col">
          <!-- Sidebar Card 1: Status & Payment -->
          <section class="od-card">
            <div class="od-card-head">
              <h3>وضعیت و پرداخت</h3>
              <span class="badge" data-status="${esc(o.status)}">${esc(st.label)}</span>
            </div>
            <div class="od-card-body" style="display:flex;flex-direction:column;gap:12px">
              <div style="display:flex;gap:8px;align-items:center">
                <select id="odStatusSelect" class="rh-ctl-input" aria-label="وضعیت سفارش">${statusOptsHtml}</select>
                <button type="button" class="btn primary" id="odSaveStatusBtn" style="white-space:nowrap">به‌روزرسانی</button>
              </div>
              <div style="border-top:1px solid var(--border-soft);padding-top:10px;display:flex;flex-direction:column;gap:4px">
                <div class="od-kv"><span>درگاه / روش پرداخت</span><b>${esc(o.pay || '—')}</b></div>
                <div class="od-kv">
                  <span>شماره تراکنش</span>
                  <b class="num">${o.transactionId ? `${esc(o.transactionId)} <button type="button" class="copy-btn" data-copy-val="${esc(o.transactionId)}" data-copy-lbl="شماره تراکنش">کپی</button>` : '—'}</b>
                </div>
                ${o.datePaid ? `<div class="od-kv"><span>زمان پرداخت</span><b class="num">${esc(o.datePaid)}</b></div>` : ''}
                ${o.dateCompleted ? `<div class="od-kv"><span>زمان تکمیل</span><b class="num">${esc(o.dateCompleted)}</b></div>` : ''}
              </div>
              ${o.status !== 'trash' ? `
                <div style="border-top:1px dashed var(--border-soft);padding-top:10px;display:flex;justify-content:flex-end">
                  <button type="button" class="btn" data-od-trash="${o.id}" style="height:28px;padding:0 10px;font-size:11.5px;color:var(--danger)">انتقال سفارش به زباله‌دان</button>
                </div>
              ` : ''}
            </div>
          </section>

          <!-- Sidebar Card 2: Multi-Shipment & Postal / Tipax Tracking -->
          <section class="od-card" id="odShipmentsCard">
            <div class="od-card-head">
              <h3>مرسوله‌ها و کد رهگیری ${Array.isArray(o.shipments) && o.shipments.length ? `<span class="od-ship-badge num">${fa(o.shipments.length)}</span>` : ''}</h3>
              ${Array.isArray(o.shipments) && o.shipments.length === 1 && o.shipments[0].trackingUrl ? `<a href="${esc(o.shipments[0].trackingUrl)}" target="_blank" rel="noopener" class="copy-btn" style="text-decoration:none">سامانه پست ↗</a>` : ''}
            </div>
            <div class="od-card-body">
              ${(Array.isArray(o.shipments) && o.shipments.length) ? `
                <div class="od-ship-list">
                  ${o.shipments.map((sh, idx) => `
                    <div class="od-ship-item" data-shipment-id="${esc(sh.id)}">
                      <div class="od-ship-head">
                        <span class="od-ship-title">
                          <span class="od-ship-badge">مرسوله ${fa(idx + 1)}</span>
                          <span>${esc(sh.carrier || 'پست')}</span>
                        </span>
                        <span class="od-ship-acts">
                          ${sh.trackingUrl ? `<a href="${esc(sh.trackingUrl)}" target="_blank" rel="noopener" class="copy-btn" style="text-decoration:none">رهگیری ↗</a>` : ''}
                          <button type="button" class="copy-btn" data-copy-val="${esc(sh.code)}" data-copy-lbl="کد رهگیری">کپی</button>
                          ${canCap('rh_manage_shipments') ? `<button type="button" class="copy-btn" data-del-shipment="${esc(sh.id)}" style="color:var(--danger)" title="حذف مرسوله">×</button>` : ''}
                        </span>
                      </div>
                      <div class="od-ship-code-row">
                        <span class="od-ship-code num">${esc(faId(sh.code))}</span>
                        ${sh.createdAt ? `<span class="muted" style="font-size:10px">${esc(sh.createdAt)}</span>` : ''}
                      </div>
                      ${Array.isArray(sh.items) && sh.items.length ? `
                        <div class="od-ship-items">
                          ${sh.items.map(it => `<span class="od-ship-item-pill">${esc(it.name)} × ${fa(it.qty)}</span>`).join('')}
                        </div>
                      ` : ''}
                      ${sh.note ? `<div class="od-ship-note">${esc(sh.note)}</div>` : ''}
                    </div>
                  `).join('')}
                </div>
              ` : ''}

              ${canCap('rh_manage_shipments') ? `
              <form class="tracking-box" id="odAddShipmentForm" style="padding:0;border:0;background:transparent">
                <div class="tracking-row">
                  <select id="odTrkCarrier" class="rh-ctl-input" style="flex:0 0 116px">${carrierOpts}</select>
                  <input type="text" id="odTrkCode" class="rh-ctl-input num" dir="ltr" style="text-align:right" placeholder="کد رهگیری مرسوله جدید…" required>
                </div>
                <input type="text" id="odTrkNote" class="rh-ctl-input" style="margin-top:6px;height:32px;font-size:11.5px" placeholder="توضیح مرسوله (اختیاری، مثلاً بسته اول - شکستنی)">
                ${(Array.isArray(o.items) && o.items.length > 1) ? `
                  <details style="margin-top:6px">
                    <summary style="font-size:11.5px;color:var(--muted);cursor:pointer;user-select:none">انتخاب اقلام داخل این بسته (اختیاری)</summary>
                    <div class="od-ship-picker">
                      ${o.items.map(it => `
                        <div class="od-ship-pick-row">
                          <label><input type="checkbox" class="od-ship-pick-cb" value="${esc(it.itemId || it.id || 0)}"><span>${esc(it.n || it.name || '')}</span></label>
                          <input type="number" class="od-ship-pick-qty num" min="1" max="${Math.max(1, Number(it.q ?? it.qty) || 1)}" value="${Math.max(1, Number(it.q ?? it.qty) || 1)}">
                        </div>
                      `).join('')}
                    </div>
                  </details>
                ` : ''}
                <div style="display:flex;flex-direction:column;gap:5px;margin-top:6px">
                  <label class="note-type-lbl"><input type="checkbox" id="odTrkNotify" checked> ارسال کد رهگیری برای مشتری (یادداشت / پیامک)</label>
                  <label class="note-type-lbl"><input type="checkbox" id="odTrkComplete" ${o.status !== 'completed' ? 'checked' : ''}> تغییر وضعیت سفارش به «تکمیل‌شده»</label>
                </div>
                <button type="submit" class="btn primary" style="width:100%;justify-content:center;margin-top:7px">${(Array.isArray(o.shipments) && o.shipments.length) ? '+ افزودن مرسوله جدید' : 'ثبت مرسوله و کد رهگیری'}</button>
                <div class="rh-trk-tools-row">
                  <button type="button" class="btn" id="odSorenapostIssueBtn" data-sp-order="${o.id}" data-existing-code="${esc(o.trackingCode || (Array.isArray(o.shipments) && o.shipments[0] && o.shipments[0].code) || '')}" title="${(o.trackingCode || (Array.isArray(o.shipments) && o.shipments.some(s => s && s.code))) ? 'این سفارش قبلاً کد رهگیری دارد — صدور بارکد جدید' : 'صدور آنی بارکد از مرکز لجستیک'}">${(o.trackingCode || (Array.isArray(o.shipments) && o.shipments.some(s => s && s.code))) ? 'صدور بارکد جدید' : 'صدور آنی بارکد'}</button>
                  <button type="button" class="btn" data-open-ocr="detail" data-ocr-order="${o.id}" title="تشخیص کد از تصویر رسید">تشخیص از رسید</button>
                  ${(o.trackingCode || (Array.isArray(o.shipments) && o.shipments.some(s => s && s.code))) ? `<button type="button" class="btn rh-cert-ic-btn" data-open-cert="detail" data-cert-order="${o.id}" title="گواهی تصویری ارسال" aria-label="گواهی تصویری ارسال"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2.5"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 15l-4.5-4.5L7 20"/></svg></button>` : ''}
                </div>
              </form>
              ` : (!(Array.isArray(o.shipments) && o.shipments.length) ? '<div class="muted" style="font-size:12px">مرسوله‌ای ثبت نشده است.</div>' : '')}
            </div>
          </section>

          <!-- Sidebar Card 3: Merged Notes & SMS History Tabbed Card -->
          <section class="od-card" id="odActivityCard">
            <div class="od-card-head" style="flex-wrap:wrap;gap:8px">
              <div class="trk-prev-tabs" role="tablist" aria-label="یادداشت‌ها و پیامک‌ها">
                <button type="button" class="active" data-od-act-tab="notes" role="tab" aria-selected="true">یادداشت‌ها (${fa((o.notes || []).length)})</button>
                <button type="button" data-od-act-tab="sms" role="tab" aria-selected="false">پیامک‌ها (${fa((o.smsLogs || []).length)})</button>
              </div>
              ${canCap('rh_manage_messages') ? '<button type="button" class="btn" style="height:28px;padding:0 9px;font-size:11px" data-go-section="telegram">لاگ پیامک‌ها ↗</button>' : ''}
            </div>
            <div class="od-card-body">
              <div data-od-act-pane="notes">
                <form class="note-composer" id="odNoteForm">
                  <div class="note-input-box">
                    <input type="text" id="odNoteInput" placeholder="ثبت یادداشت جدید…" autocomplete="off" required>
                    <button class="btn primary" type="submit">ثبت</button>
                  </div>
                  ${renderQuickNoteChipsHtml('odNoteInput')}
                  <div class="note-foot-row">
                    <label class="note-type-lbl">
                      <input type="checkbox" id="odNoteToCustomer"> ارسال برای مشتری (ایمیل / پیامک)
                    </label>
                    <button type="button" class="sys-filter-btn" id="odToggleSysNotesBtn">مخفی‌کردن لاگ سیستم</button>
                  </div>
                </form>
                <div class="od-flat-timeline" id="odNotesTimeline">
                  ${notesHtml || '<div class="muted" style="font-size:12px;padding:12px 0">یادداشتی برای این سفارش ثبت نشده است.</div>'}
                </div>
              </div>

              <div data-od-act-pane="sms" hidden>
                ${renderSmsUnconfInline()}
                ${(Array.isArray(o.smsLogs) && o.smsLogs.length) ? `
                  <div class="drw-sms-list" style="margin-top:${isSmsConfigured() ? '0' : '10px'}">
                    ${o.smsLogs.map(l => `
                      <div class="drw-sms-item">
                        <div class="drw-sms-meta">
                          <b><span>${esc(l.event_label || l.event)}</span><span class="sms-log-badge ${l.status === 'sent' ? 'is-sent' : 'is-failed'}" style="padding:1px 7px;font-size:10px">${l.status === 'sent' ? 'ارسال شد' : 'ناموفق'}</span></b>
                          <span>${esc(l.date_label || '')}${l.retry_count > 0 ? ` · ارسال مجدد: ${fa(l.retry_count)} بار` : ''}</span>
                          ${l.message ? `<span style="color:var(--ink-2);margin-top:3px">${esc(l.message)}</span>` : ''}
                          ${l.status !== 'sent' && l.error_message ? `<span style="color:var(--danger)">${esc(l.error_message)}</span>` : ''}
                        </div>
                        <button type="button" class="btn" style="height:28px;padding:0 9px;font-size:11px;flex:none" data-od-sms-resend="${l.id}">ارسال مجدد ↻</button>
                      </div>
                    `).join('')}
                  </div>
                ` : `<div class="muted" style="font-size:12px;margin-top:${isSmsConfigured() ? '0' : '10px'}">هنوز پیامکی برای این سفارش ثبت نشده است.</div>`}
              </div>
            </div>
          </section>
        </div>
      </div>
    `;

    syncOrderPageNavButtons();
  }

  /* ================= Unified Print Engine Bridge (Thermal / Label / Invoice) ================= */
  function getActivePrintSettings() {
    if (SB && SB.printConfig && SB.printConfig.settings) {
      return SB.printConfig.settings;
    }
    if (window.RasadkhanehPrintStudio && window.RasadkhanehPrintStudio.state && window.RasadkhanehPrintStudio.state.settings) {
      return window.RasadkhanehPrintStudio.state.settings;
    }
    return {};
  }

  async function runUnifiedPrint(ordersList, docType) {
    if (!ordersList || !ordersList.length) {
      toast('سفارشی برای چاپ یافت نشد');
      return;
    }
    const eng = window.RasadkhanehPrintEngine;
    if (!eng) {
      toast('موتور چاپ بارگذاری نشده است؛ صفحه را تازه‌سازی کنید');
      return;
    }
    const res = await eng.printOrders(ordersList, docType, getActivePrintSettings());
    if (!res || !res.ok) {
      if (res && res.reason === 'popup_blocked') {
        toast('لطفاً اجازه باز شدن پنجره پاپ‌آپ (Pop-up) را در مرورگر بدهید');
      } else {
        toast('خطا در آماده‌سازی چاپ');
      }
    }
  }

  function openInvoicePrintWindow(ordersList) { return runUnifiedPrint(ordersList, 'invoice'); }

  /* ==================== Share Public Invoice Link Modal ==================== */
  const shareModalState = { orderId: 0, orderNum: '', url: '', busy: false };

  function syncOrderShareCache(orderId, info) {
    if (state.openDetail && +state.openDetail.id === +orderId) {
      state.openDetail.invoiceShare = info;
    }
    if (state.pageOrderDetail && +state.pageOrderDetail.id === +orderId) {
      state.pageOrderDetail.invoiceShare = info;
    }
    document.querySelectorAll(`[data-share-invoice="${orderId}"]`).forEach(btn => {
      btn.classList.toggle('has-share-link', Boolean(info && info.url));
    });
  }

  function formatShareExpiryText(expiresAt) {
    const ts = Number(expiresAt || 0);
    if (!ts) return 'وضعیت: فعال · دائمی (بدون انقضا)';
    try {
      const dt = new Date(ts * 1000);
      const faDate = new Intl.DateTimeFormat('fa-IR', { year: 'numeric', month: 'long', day: 'numeric' }).format(dt);
      return 'وضعیت: فعال · معتبر تا ' + faDate;
    } catch (_) {
      return 'وضعیت: فعال';
    }
  }

  function setShareModalBusy(isBusy) {
    shareModalState.busy = isBusy;
    const modal = $('#rhShareInvoiceModal');
    if (!modal) return;
    ['#rhShareCopyBtn', '#rhShareTtlSelect', '#rhShareRegenBtn', '#rhShareRevokeBtn'].forEach(sel => {
      const el = $(sel);
      if (el) el.disabled = isBusy;
    });
  }

  function closeShareInvoiceModal() {
    const modal = $('#rhShareInvoiceModal');
    if (modal) modal.hidden = true;
    shareModalState.orderId = 0;
  }

  async function requestShareInvoiceLink(opts = {}) {
    const orderId = shareModalState.orderId;
    if (!orderId) return;
    const urlInput = $('#rhShareUrlInput');
    const openLink = $('#rhShareOpenLink');
    const ttlSel = $('#rhShareTtlSelect');
    const metaEl = $('#rhShareMetaText');
    const copyBtn = $('#rhShareCopyBtn');
    const revokeBtn = $('#rhShareRevokeBtn');

    setShareModalBusy(true);
    if (urlInput && !shareModalState.url) urlInput.value = 'در حال ساخت لینک امن…';
    if (metaEl) { metaEl.classList.remove('is-revoked'); metaEl.textContent = 'در حال ارتباط با سرور…'; }

    try {
      const params = { order_id: orderId };
      if (opts.ttlDays !== undefined && opts.ttlDays !== null) params.ttl_days = opts.ttlDays;
      if (opts.regenerate) params.regenerate = 1;

      const data = await api('rasadkhaneh_get_invoice_share_link', params);
      shareModalState.url = data.url || '';

      if (urlInput) urlInput.value = shareModalState.url;
      if (openLink) {
        openLink.href = shareModalState.url || '#';
        openLink.style.pointerEvents = shareModalState.url ? '' : 'none';
        openLink.style.opacity = shareModalState.url ? '' : '.5';
      }
      if (ttlSel && data.ttlDays !== undefined) ttlSel.value = String(data.ttlDays);
      if (metaEl) {
        metaEl.classList.remove('is-revoked');
        metaEl.textContent = formatShareExpiryText(data.expiresAt);
      }
      if (revokeBtn) revokeBtn.hidden = false;

      syncOrderShareCache(orderId, {
        url: data.url,
        createdAt: data.createdAt || 0,
        expiresAt: data.expiresAt || 0,
        isExpired: false
      });

      if (opts.autoCopy && shareModalState.url) {
        copyToClipboard(shareModalState.url, copyBtn, 'لینک فاکتور');
      } else if (data.message) {
        toast(data.message);
      }
    } catch (err) {
      if (urlInput) urlInput.value = '';
      if (metaEl) {
        metaEl.classList.add('is-revoked');
        metaEl.textContent = err.message || 'خطا در ایجاد لینک اشتراک فاکتور';
      }
      toast(err.message || 'خطا در ایجاد لینک اشتراک فاکتور');
    } finally {
      setShareModalBusy(false);
    }
  }

  async function revokeShareInvoiceLink() {
    const orderId = shareModalState.orderId;
    if (!orderId || shareModalState.busy) return;
    setShareModalBusy(true);
    try {
      const data = await api('rasadkhaneh_revoke_invoice_share_link', { order_id: orderId });
      shareModalState.url = '';
      const urlInput = $('#rhShareUrlInput');
      const openLink = $('#rhShareOpenLink');
      const metaEl = $('#rhShareMetaText');
      const revokeBtn = $('#rhShareRevokeBtn');
      if (urlInput) urlInput.value = '';
      if (openLink) { openLink.href = '#'; openLink.style.pointerEvents = 'none'; openLink.style.opacity = '.5'; }
      if (metaEl) {
        metaEl.classList.add('is-revoked');
        metaEl.textContent = 'لینک این فاکتور باطل شده است. برای ساخت مجدد روی «ساخت لینک جدید» کلیک کنید.';
      }
      if (revokeBtn) revokeBtn.hidden = true;
      syncOrderShareCache(orderId, null);
      toast(data.message || 'لینک اشتراک فاکتور باطل شد.');
    } catch (err) {
      toast(err.message || 'خطا در ابطال لینک');
    } finally {
      setShareModalBusy(false);
    }
  }

  function openShareInvoiceModal(orderId, orderNum) {
    const modal = $('#rhShareInvoiceModal');
    if (!modal || !orderId) return;
    shareModalState.orderId = Number(orderId);
    shareModalState.orderNum = orderNum ? String(orderNum) : String(orderId);
    shareModalState.url = '';
    const numEl = $('#rhShareOrderNum');
    if (numEl) numEl.textContent = '#' + fa(shareModalState.orderNum);
    modal.hidden = false;
    requestShareInvoiceLink({ autoCopy: true });
  }

  (function bindShareInvoiceModalEvents() {
    const modal = $('#rhShareInvoiceModal');
    if (!modal) return;
    modal.addEventListener('click', e => {
      if (e.target.closest('[data-close-share-modal]')) {
        closeShareInvoiceModal();
        return;
      }
      if (e.target.closest('#rhShareCopyBtn')) {
        if (shareModalState.url) copyToClipboard(shareModalState.url, $('#rhShareCopyBtn'), 'لینک فاکتور');
        return;
      }
      if (e.target.closest('#rhShareRegenBtn')) {
        const ttlSel = $('#rhShareTtlSelect');
        requestShareInvoiceLink({
          ttlDays: ttlSel ? Number(ttlSel.value) : undefined,
          regenerate: true,
          autoCopy: true
        });
        return;
      }
      if (e.target.closest('#rhShareRevokeBtn')) {
        revokeShareInvoiceLink();
      }
    });
    const ttlSel = $('#rhShareTtlSelect');
    if (ttlSel) {
      ttlSel.addEventListener('change', () => {
        if (!shareModalState.orderId || shareModalState.busy) return;
        requestShareInvoiceLink({ ttlDays: Number(ttlSel.value), autoCopy: false });
      });
    }
    const urlInput = $('#rhShareUrlInput');
    if (urlInput) {
      urlInput.addEventListener('focus', () => urlInput.select());
    }
  })();
  function openShippingLabelWindow(ordersList) { return runUnifiedPrint(ordersList, 'label'); }
  function openThermalPrintWindow(ordersList) { return runUnifiedPrint(ordersList, 'thermal'); }

  async function printOrdersByIds(ids, mode = 'invoice') {
    try {
      const labels = { thermal: 'در حال آماده‌سازی فیش حرارتی…', label: 'در حال آماده‌سازی برچسب پستی…', invoice: 'در حال آماده‌سازی فاکتور برای چاپ…' };
      toast(labels[mode] || labels.invoice);
      const data = await api('rasadkhaneh_get_orders_batch', { ids });
      await runUnifiedPrint(data.orders || [], mode);
    } catch (e) {
      console.error(e);
      toast(e.message || 'خطا در دریافت اطلاعات چاپ');
    }
  }

  window.addEventListener('rasadkhaneh:orders-printed', e => {
    const detail = e && e.detail;
    if (!detail || !detail.updated) return;
    if (state.openDetail && detail.updated[state.openDetail.id]) {
      state.openDetail.printedTypes = detail.updated[state.openDetail.id];
    }
    if (state.pageOrderDetail && detail.updated[state.pageOrderDetail.id]) {
      state.pageOrderDetail.printedTypes = detail.updated[state.pageOrderDetail.id];
    }
  });

  /* ================= Toast ================= */
  let toastTimer;
  function toast(msg, type = 'auto') {
    const box = $('#toast');
    let el = $('#toastMsg');
    const text = String(msg || '');
    const isErr = type === 'error' || (type === 'auto' && /(دسترسی|غیرمجاز|ممنوع)/.test(text) && !/موفق/.test(text))
      || (type === 'auto' && /^(خطا|خطایی|نامعتبر|یافت نشد|منقضی|نشست)/.test(text.trim()));
    if (box && !el) {
      box.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg><span id="toastMsg"></span>';
      el = $('#toastMsg');
    }
    if (el) el.textContent = text;
    if (box) {
      box.classList.toggle('is-error', isErr);
      const svg = box.querySelector('svg');
      if (svg) {
        svg.innerHTML = isErr
          ? '<circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5h.01"/>'
          : '<path d="M20 6L9 17l-5-5"/>';
      }
      box.classList.add('show');
    }
    clearTimeout(toastTimer);
    const duration = isErr ? (text.length > 120 ? 5200 : 3800) : 2800;
    toastTimer = setTimeout(() => $('#toast')?.classList.remove('show'), duration);
  }
  window.RasadkhanehToast = toast;

  /* ================= Order Actions (Status, Note, Details, Tracking, Refund, Restore, Trash) ================= */
  function refreshActiveOrderViews(orderId, updatedOrder) {
    if (!updatedOrder) return;
    if (state.openId === +orderId) {
      const sc = $('#drawer .d-body')?.scrollTop || 0;
      renderDrawer(updatedOrder);
      const body = $('#drawer .d-body');
      if (body) body.scrollTop = sc;
    }
    if (state.section === 'order-detail' && +state.pageOrderId === +orderId) {
      const contentEl = $('.content');
      const sc = contentEl ? contentEl.scrollTop : 0;
      renderOrderPage(updatedOrder);
      if (contentEl) contentEl.scrollTop = sc;
    }
  }

  async function reviewDrawerReceipt(button) {
    const card = button.closest('.od-receipt-card');
    const cardOid = card ? Number(card.dataset.receiptOrderId || 0) : 0;
    const order = (state.openDetail && (+state.openDetail.id === cardOid || !cardOid))
      ? state.openDetail
      : (state.pageOrderDetail && +state.pageOrderDetail.id === cardOid ? state.pageOrderDetail : state.openDetail);
    if (order?.receiptStatus !== 'pending' || !order.receiptRevision || button.disabled) return;
    const reasonInput = card ? card.querySelector('[data-reject-reason-input]') : null;
    const rejectReason = button.dataset.receiptDecision === 'reject' && reasonInput ? reasonInput.value.trim() : '';
    const buttons = card.querySelectorAll('[data-receipt-decision]');
    buttons.forEach(el => { el.disabled = true; });
    button.classList.add('is-busy');
    try {
      const data = await api('rasadkhaneh_receipt_action', {
        order_id: order.id,
        receipt_revision: order.receiptRevision,
        decision: button.dataset.receiptDecision,
        reject_reason: rejectReason,
      });
      refreshActiveOrderViews(order.id, data.order);
      toast(data.toast);
      fetchOrders();
      fetchStats();
    } catch (err) {
      toast(err.message || 'خطا در بررسی فیش');
      if (err.status === 409 && state.openId === +order.id) openOrder(order.id);
    } finally {
      button.classList.remove('is-busy');
      buttons.forEach(el => { el.disabled = false; });
    }
  }

  async function setStatus(id, key) {
    const inlineBadge = document.querySelector(`[data-inline-status="${id}"]`);
    const saveStBtn = $('#odSaveStatusBtn');
    try {
      if (inlineBadge) inlineBadge.classList.add('is-busy');
      if (saveStBtn) saveStBtn.classList.add('is-busy');
      setCardLoading('#ordersCard', true, 'در حال تغییر وضعیت سفارش…');
      const data = await api('rasadkhaneh_update_status', { order_id: id, status: key });
      const st = STATUS[key] || { label: key };
      toast(`وضعیت سفارش #${faId(id)} به «${st.label}» تغییر کرد`);
      refreshActiveOrderViews(id, data.order);
      await fetchOrders('در حال به‌روزرسانی لیست…');
      fetchStats();
    } catch (e) {
      console.error(e);
      setCardLoading('#ordersCard', false);
      toast(e.message || i18n.error || 'خطا در تغییر وضعیت');
    } finally {
      if (inlineBadge) inlineBadge.classList.remove('is-busy');
      if (saveStBtn) saveStBtn.classList.remove('is-busy');
    }
  }

  async function addNote(orderId, text, customerNote = false, fromPage = false) {
    try {
      const data = await api('rasadkhaneh_add_note', {
        order_id: orderId,
        note: text,
        customer_note: customerNote ? 1 : 0
      });
      refreshActiveOrderViews(orderId, data.order);
      toast(i18n.noteSaved || 'یادداشت ثبت شد');
      setTimeout(() => $('#odNoteInput')?.focus(), 80);
    } catch (e) {
      console.error(e);
      toast(e.message || i18n.error || 'خطا در ثبت یادداشت');
    }
  }

  async function deleteNote(orderId, noteId) {
    if (!window.confirm('آیا از حذف این یادداشت اطمینان دارید؟')) return;
    try {
      const data = await api('rasadkhaneh_delete_note', {
        order_id: orderId,
        note_id: noteId
      });
      refreshActiveOrderViews(orderId, data.order);
      toast('یادداشت حذف شد');
    } catch (e) {
      console.error(e);
      toast(e.message || 'خطا در حذف یادداشت');
    }
  }

  async function updateOrderDetails(orderId) {
    const btn = $('#odSaveDetailsBtn');
    try {
      if (btn) btn.disabled = true;
      const data = await api('rasadkhaneh_update_order_details', {
        order_id: orderId,
        first_name: $('#odEdFirstName')?.value.trim() || '',
        last_name: $('#odEdLastName')?.value.trim() || '',
        phone: $('#odEdPhone')?.value.trim() || '',
        email: $('#odEdEmail')?.value.trim() || '',
        state: $('#odEdState')?.value || '',
        city: $('#odEdCity')?.value.trim() || '',
        postcode: $('#odEdPostcode')?.value.trim() || '',
        transaction_id: $('#odEdTransId')?.value.trim() || '',
        address_1: $('#odEdAddress1')?.value.trim() || '',
        address_2: $('#odEdAddress2')?.value.trim() || '',
        customer_note: $('#odEdCustNote')?.value.trim() || ''
      });
      toast('مشخصات و نشانی سفارش با موفقیت ذخیره شد ✓');
      refreshActiveOrderViews(orderId, data.order);
      await fetchOrders();
    } catch (e) {
      console.error(e);
      toast(e.message || 'خطا در ذخیره مشخصات سفارش');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  async function saveTracking(orderId, fromPage = false) {
    const pfx = fromPage ? '#odTrk' : '#trk';
    const code = enDigits($(pfx + 'Code')?.value || '').trim();
    const carrier = $(pfx + 'Carrier')?.value || 'پست پیشتاز';
    const notifyEl = $(pfx + 'Notify');
    const compEl = $(pfx + 'Complete');
    const notify = notifyEl ? (notifyEl.checked ? 1 : 0) : 1;
    const markCompleted = compEl ? (compEl.checked ? 1 : 0) : 0;
    try {
      const data = await api('rasadkhaneh_save_tracking', {
        order_id: orderId,
        tracking_code: code,
        carrier,
        notify_customer: notify,
        mark_completed: markCompleted
      });
      toast('اطلاعات رهگیری مرسوله ذخیره شد');
      refreshActiveOrderViews(orderId, data.order);
      await fetchOrders();
      fetchStats();
    } catch (e) {
      console.error(e);
      toast(e.message || 'خطا در ثبت کد رهگیری');
    }
  }

  async function submitRefund(orderId) {
    const inputEl = $('#odRefAmount');
    const rawVal = enDigits(inputEl?.value || '0').replace(/[,٬\s]/g, '').trim();
    const numVal = Number(rawVal);
    const maxAttr = Number(inputEl?.getAttribute?.('max') || inputEl?.max || 0);
    const reason = ($('#odRefReason')?.value || '').trim();
    const restock = $('#odRefRestock')?.checked ? 1 : 0;
    if (!numVal || numVal <= 0) {
      toast('مبلغ استرداد را به‌درستی وارد کنید');
      inputEl?.focus();
      return;
    }
    if (maxAttr > 0 && numVal > maxAttr + 0.01) {
      toast(`مبلغ استرداد نمی‌تواند بیشتر از سقف قابل استرداد (${money(maxAttr)}) باشد`);
      inputEl?.focus();
      return;
    }
    if (!window.confirm(`آیا از ثبت استرداد وجه به مبلغ ${money(numVal)} اطمینان دارید؟`)) return;
    try {
      const data = await api('rasadkhaneh_create_refund', {
        order_id: orderId,
        amount: rawVal,
        reason,
        restock
      });
      toast('استرداد وجه با موفقیت ثبت شد');
      refreshActiveOrderViews(orderId, data.order);
      await fetchOrders('در حال به‌روزرسانی لیست…');
      fetchStats();
    } catch (e) {
      console.error(e);
      toast(e.message || 'خطا در ثبت استرداد وجه');
    }
  }

  async function restoreSingleOrder(orderId) {
    try {
      await api('rasadkhaneh_bulk_action', { bulk: 'restore', ids: [orderId] });
      toast('سفارش با موفقیت از زباله‌دان بازیابی شد');
      await fetchOrders();
      fetchStats();
      if (state.openId === +orderId) {
        openOrder(orderId);
      }
      if (state.section === 'order-detail' && +state.pageOrderId === +orderId) {
        openOrderPage(orderId, false);
      }
    } catch (e) {
      console.error(e);
      toast(e.message || 'خطا در بازیابی سفارش');
    }
  }

  async function trashSingleOrder(orderId) {
    if (!window.confirm('آیا از انتقال این سفارش به زباله‌دان اطمینان دارید؟')) return;
    try {
      await api('rasadkhaneh_bulk_action', { bulk: 'trash', ids: [orderId] });
      toast('سفارش به زباله‌دان منتقل شد');
      await fetchOrders();
      fetchStats();
      if (state.section === 'order-detail' && +state.pageOrderId === +orderId) {
        switchSection('orders');
      }
    } catch (e) {
      console.error(e);
      toast(e.message || 'خطا در انتقال به زباله‌دان');
    }
  }

  /* ================= Configurable Export Modal ================= */
  function openExportModal() {
    const modal = $('#exportModal');
    const scrim = $('#exportModalScrim');
    const desc = $('#exportScopeDesc');
    if (!modal) return;
    if (desc) {
      desc.textContent = state.selected.size > 0
        ? `خروجی برای ${fa(state.selected.size)} سفارش انتخاب‌شده آماده می‌شود.`
        : `خروجی بر اساس فیلتر فعلی (${fa(state.total)} سفارش) آماده می‌شود.`;
    }
    modal.hidden = false;
    scrim?.classList.add('show');
  }

  function closeExportModal() {
    const modal = $('#exportModal');
    if (modal) modal.hidden = true;
    $('#exportModalScrim')?.classList.remove('show');
  }

  $$('input[name="rhExportFormat"]').forEach(radio => {
    radio.addEventListener('change', () => {
      const fmt = document.querySelector('input[name="rhExportFormat"]:checked')?.value || 'standard';
      $('#expCardStandard')?.classList.toggle('active', fmt === 'standard');
      $('#expCardPostal')?.classList.toggle('active', fmt === 'postal');
      const colsBox = $('#exportColsBox');
      if (colsBox) colsBox.hidden = fmt === 'postal';
    });
  });

  $('#expSelectAllCols')?.addEventListener('click', () => {
    const boxes = $$('#exportColsGrid input[type="checkbox"]');
    const allChecked = boxes.every(b => b.checked);
    boxes.forEach(b => { b.checked = !allChecked; });
  });

  function downloadCsv(csv, filename) {
    const bin = atob(csv);
    const bytes = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
    const url = URL.createObjectURL(new Blob([bytes], { type: 'text/csv;charset=utf-8' }));
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  }

  async function executeExportCsv() {
    const fmt = document.querySelector('input[name="rhExportFormat"]:checked')?.value || 'standard';
    const cols = $$('#exportColsGrid input[type="checkbox"]:checked').map(b => b.value);
    if (fmt === 'standard' && cols.length === 0) {
      toast('لطفاً حداقل یک ستون را برای خروجی انتخاب کنید');
      return;
    }
    try {
      $('#confirmExportBtn').disabled = true;
      toast('در حال آماده‌سازی فایل CSV…');
      const payload = Object.assign(buildOrderQueryParams(), {
        export_format: fmt,
        columns: cols
      });
      if (state.selected.size > 0) {
        payload.ids = Array.from(state.selected);
      }
      const data = await api('rasadkhaneh_export_csv', payload);
      downloadCsv(data.csv, data.filename || 'orders.csv');
      closeExportModal();
      toast(`${fa(data.count || 0)} سفارش در فایل CSV ذخیره شد`);
    } catch (e) {
      console.error(e);
      toast(e.message || i18n.error || 'خطا در خروجی CSV');
    } finally {
      $('#confirmExportBtn').disabled = false;
    }
  }

  $('#exportBtn')?.addEventListener('click', openExportModal);
  $('#confirmExportBtn')?.addEventListener('click', executeExportCsv);
  $('#exportModalScrim')?.addEventListener('click', closeExportModal);
  $$('[data-close-export-modal]').forEach(b => b.addEventListener('click', closeExportModal));

  /* ================= Quick Order Creation Drawer ================= */
  function openQuickOrderDrawer() {
    if (!canCap('rh_view_orders')) {
      toast('شما دسترسی لازم برای ثبت سفارش را ندارید.', 'error');
      return;
    }
    closeFloatingPortals();
    $('#quickOrderDrawer')?.classList.add('open');
    $('#quickOrderScrim')?.classList.add('show');
    renderQoCart();
    setTimeout(() => $('#qoProductSearch')?.focus(), 100);
  }

  function closeQuickOrderDrawer() {
    $('#quickOrderDrawer')?.classList.remove('open');
    $('#quickOrderScrim')?.classList.remove('show');
    const resBox = $('#qoProdResults');
    if (resBox) resBox.hidden = true;
  }

  function calcQoTotal() {
    const sub = state.qoCart.reduce((acc, it) => acc + (Number(it.price) || 0) * (Number(it.qty) || 1), 0);
    const ship = Math.max(0, Number(enDigits($('#qoShipCost')?.value || 0)) || 0);
    const disc = Math.max(0, Number(enDigits($('#qoDiscount')?.value || 0)) || 0);
    const grand = Math.max(0, sub + ship - disc);
    const el = $('#qoGrandTotal');
    if (el) el.textContent = money(grand);
  }

  function renderQoCart() {
    const host = $('#qoCartList');
    if (!host) return;
    if (!state.qoCart.length) {
      host.innerHTML = `<div class="muted" style="padding:10px 0;text-align:center">هنوز محصولی به سفارش اضافه نشده است.</div>`;
      calcQoTotal();
      return;
    }
    host.innerHTML = state.qoCart.map((it, idx) => `
      <div class="qo-cart-row">
        <b>${esc(it.name)}</b>
        <span class="muted num">${money(it.price)}</span>
        <div class="qo-qty-ctl">
          <button type="button" data-qo-delta="-1" data-qo-idx="${idx}">−</button>
          <span class="num" style="min-width:20px;text-align:center;font-weight:700">${fa(it.qty)}</span>
          <button type="button" data-qo-delta="1" data-qo-idx="${idx}">+</button>
        </div>
        <button type="button" class="icon-btn" style="width:26px;height:26px;color:var(--danger)" data-qo-rm="${idx}" title="حذف">×</button>
      </div>
    `).join('');
    calcQoTotal();
  }

  let qoProdTimer;
  let lastQoSearchRows = [];
  $('#qoProductSearch')?.addEventListener('input', e => {
    clearTimeout(qoProdTimer);
    const term = e.target.value.trim();
    const resBox = $('#qoProdResults');
    if (!term) {
      if (resBox) resBox.hidden = true;
      return;
    }
    qoProdTimer = setTimeout(async () => {
      try {
        const data = await api('rasadkhaneh_get_products', { search: term, page: 1, per_page: 12, only_published: 1 });
        const rows = data.rows || [];
        const selectableItems = [];
        rows.forEach(p => {
          if (p.type === 'variable' && Array.isArray(p.variations) && p.variations.length) {
            p.variations.forEach(v => {
              if (v.stockStatus === 'outofstock') return;
              selectableItems.push({
                id: v.id,
                name: `${p.name} (${v.label || '#' + v.id})`,
                price: Number(v.price) || Number(p.price) || 0
              });
            });
          } else if (p.stockStatus !== 'outofstock') {
            selectableItems.push({
              id: p.id,
              name: p.name,
              price: Number(p.price) || 0
            });
          }
        });
        lastQoSearchRows = selectableItems;
        if (!resBox) return;
        if (!selectableItems.length) {
          resBox.innerHTML = `<div class="muted" style="padding:10px;text-align:center">محصول موجودی یافت نشد</div>`;
        } else {
          resBox.innerHTML = selectableItems.map(item => `
            <button type="button" class="qo-prod-item" data-qo-add-id="${item.id}">
              <span>${esc(item.name)}</span>
              <span class="num" style="font-weight:700;color:var(--accent-ink)">${money(item.price || 0)}</span>
            </button>
          `).join('');
        }
        resBox.hidden = false;
      } catch (err) {
        console.error(err);
      }
    }, 280);
  });

  $('#qoProdResults')?.addEventListener('click', e => {
    const btn = e.target.closest('[data-qo-add-id]');
    if (!btn) return;
    const prod = lastQoSearchRows.find(x => +x.id === +btn.dataset.qoAddId);
    if (!prod) return;
    const existing = state.qoCart.find(x => +x.product_id === +prod.id);
    if (existing) existing.qty++;
    else state.qoCart.push({ product_id: +prod.id, name: prod.name, price: Number(prod.price) || 0, qty: 1 });
    renderQoCart();
    $('#qoProdResults').hidden = true;
    if ($('#qoProductSearch')) $('#qoProductSearch').value = '';
  });

  $('#qoCartList')?.addEventListener('click', e => {
    const dBtn = e.target.closest('[data-qo-delta]');
    if (dBtn) {
      const idx = +dBtn.dataset.qoIdx;
      const delta = +dBtn.dataset.qoDelta;
      if (state.qoCart[idx]) {
        state.qoCart[idx].qty += delta;
        if (state.qoCart[idx].qty <= 0) state.qoCart.splice(idx, 1);
        renderQoCart();
      }
      return;
    }
    const rmBtn = e.target.closest('[data-qo-rm]');
    if (rmBtn) {
      state.qoCart.splice(+rmBtn.dataset.qoRm, 1);
      renderQoCart();
    }
  });

  $('#qoShipCost')?.addEventListener('input', calcQoTotal);
  $('#qoDiscount')?.addEventListener('input', calcQoTotal);

  $('#quickOrderForm')?.addEventListener('submit', async e => {
    e.preventDefault();
    if (!state.qoCart.length) {
      toast('لطفاً حداقل یک محصول به سفارش اضافه کنید');
      $('#qoProductSearch')?.focus();
      return;
    }
    const btn = $('#qoSubmitBtn');
    try {
      if (btn) btn.disabled = true;
      const data = await api('rasadkhaneh_create_order', {
        customer_name: $('#qoName')?.value.trim() || '',
        phone: $('#qoPhone')?.value.trim() || '',
        email: $('#qoEmail')?.value.trim() || '',
        state: $('#qoState')?.value || '',
        city: $('#qoCity')?.value.trim() || '',
        address: $('#qoAddress')?.value.trim() || '',
        postcode: $('#qoPostcode')?.value.trim() || '',
        customer_note: $('#qoNote')?.value.trim() || '',
        shipping_title: $('#qoShipTitle')?.value.trim() || 'ارسال پستی',
        shipping_cost: $('#qoShipCost')?.value || 0,
        discount_amount: $('#qoDiscount')?.value || 0,
        payment_method: $('#qoPayment')?.value || '',
        status: $('#qoStatus')?.value || 'processing',
        items_json: JSON.stringify(state.qoCart.map(x => ({ product_id: x.product_id, qty: x.qty })))
      });
      state.qoCart = [];
      $('#quickOrderForm').reset();
      closeQuickOrderDrawer();
      toast('سفارش جدید با موفقیت ثبت شد ✓');
      state.page = 1;
      await fetchOrders();
      fetchStats();
      if (data.order && data.order.id) {
        openOrderPage(data.order.id, true, data.order);
      }
    } catch (err) {
      console.error(err);
      toast(err.message || 'خطا در ثبت سفارش');
    } finally {
      if (btn) btn.disabled = false;
    }
  });

  $('#openNativeNewOrderLink')?.addEventListener('click', e => {
    e.preventDefault();
    window.open(SB.newOrderUrl || ((SB.adminUrl || '/wp-admin/') + 'post-new.php?post_type=shop_order'), '_blank');
  });
  $('#quickOrderScrim')?.addEventListener('click', closeQuickOrderDrawer);
  $$('[data-close-qo]').forEach(b => b.addEventListener('click', closeQuickOrderDrawer));

  /* ================= Bulk Status Modal & Actions ================= */
  function openBulkStatusModal() {
    const modal = $('#bulkStatusModal');
    const scrim = $('#bulkModalScrim');
    const sel = $('#bulkStatusSelect');
    const desc = $('#bulkModalDesc');
    if (!modal || !sel) return;

    sel.innerHTML = Object.keys(STATUS).map(k =>
      `<option value="${esc(k)}" ${k === 'processing' ? 'selected' : ''}>${esc(STATUS[k].label)}</option>`
    ).join('');
    if (desc) desc.textContent = `وضعیت جدید را برای ${fa(state.selected.size)} سفارش انتخاب‌شده مشخص کنید:`;
    modal.hidden = false;
    scrim?.classList.add('show');
  }

  function closeBulkStatusModal() {
    const modal = $('#bulkStatusModal');
    if (modal) modal.hidden = true;
    $('#bulkModalScrim')?.classList.remove('show');
  }

  async function doBulk(bulk) {
    const ids = Array.from(state.selected);
    if (!ids.length) return;
    if (bulk === 'clear') { state.selected.clear(); renderTable(); return; }
    if (bulk === 'thermal') { await printOrdersByIds(ids, 'thermal'); return; }
    if (bulk === 'print') { await printOrdersByIds(ids, 'invoice'); return; }
    if (bulk === 'label') { await printOrdersByIds(ids, 'label'); return; }
    if (bulk === 'export') { openExportModal(); return; }
    if (bulk === 'status') { openBulkStatusModal(); return; }
    if (bulk === 'delete') {
      if (!window.confirm(i18n.confirmDelete || `آیا از انتقال ${fa(ids.length)} سفارش به زباله‌دان مطمئن هستید؟`)) return;
      await runChunkedBulkAction({
        bulk: 'trash',
        ids,
        title: `انتقال ${fa(ids.length)} سفارش به زباله‌دان…`,
        doneToast: i18n.deleted || 'سفارش‌ها به زباله‌دان منتقل شدند',
      });
      return;
    }
    if (bulk === 'restore') {
      await runChunkedBulkAction({
        bulk: 'restore',
        ids,
        title: `بازیابی ${fa(ids.length)} سفارش از زباله‌دان…`,
        doneToast: i18n.restored || 'سفارش‌ها با موفقیت بازیابی شدند',
      });
      return;
    }
    if (bulk === 'force-delete') {
      if (!window.confirm(i18n.confirmForceDelete || `آیا از حذف دائمی ${fa(ids.length)} سفارش مطمئن هستید؟`)) return;
      await runChunkedBulkAction({
        bulk: 'delete_permanently',
        ids,
        title: `حذف دائمی ${fa(ids.length)} سفارش…`,
        doneToast: i18n.forceDeleted || 'سفارش‌ها برای همیشه حذف شدند',
      });
    }
  }

  let bulkProgCancelled = false;
  $('#bulkProgCancelBtn')?.addEventListener('click', () => {
    bulkProgCancelled = true;
    const btn = $('#bulkProgCancelBtn');
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'در حال توقف…';
    }
  });

  async function runChunkedBulkAction({ bulk, ids, status = '', title = 'در حال پردازش…', doneToast = 'عملیات انجام شد' }) {
    const total = ids.length;
    if (!total) return;
    const CHUNK = 20;
    const modal = $('#bulkProgressModal');
    const scrim = $('#bulkProgScrim');
    const titleEl = $('#bulkProgTitle');
    const pctEl = $('#bulkProgPct');
    const fillEl = $('#bulkProgFill');
    const trackEl = $('#bulkProgTrack');
    const countEl = $('#bulkProgCount');
    const subEl = $('#bulkProgSub');
    const cancelBtn = $('#bulkProgCancelBtn');

    bulkProgCancelled = false;
    if (titleEl) titleEl.textContent = title;
    if (pctEl) pctEl.textContent = '۰٪';
    if (fillEl) fillEl.style.width = '0%';
    if (trackEl) trackEl.setAttribute('aria-valuenow', '0');
    if (countEl) countEl.textContent = `۰ از ${fa(total)} سفارش پردازش شد`;
    if (subEl) subEl.textContent = '';
    if (cancelBtn) {
      cancelBtn.disabled = false;
      cancelBtn.textContent = 'توقف عملیات';
    }
    if (modal) modal.hidden = false;
    scrim?.classList.add('show');

    let processed = 0;
    let totalUpdated = 0;
    let totalSkipped = 0;
    let totalFailed = 0;

    try {
      for (let i = 0; i < total; i += CHUNK) {
        if (bulkProgCancelled) break;
        const slice = ids.slice(i, i + CHUNK);
        const payload = { bulk, ids: slice };
        if (status) payload.status = status;
        const res = await api('rasadkhaneh_bulk_action', payload);
        processed += slice.length;
        totalUpdated += Number(res?.updated || 0);
        totalSkipped += Number(res?.skipped || 0);
        totalFailed += Number(res?.failed || 0);

        const pct = Math.min(100, Math.round((processed / total) * 100));
        if (pctEl) pctEl.textContent = `${fa(pct)}٪`;
        if (fillEl) fillEl.style.width = `${pct}%`;
        if (trackEl) trackEl.setAttribute('aria-valuenow', String(pct));
        if (countEl) countEl.textContent = `${fa(processed)} از ${fa(total)} سفارش پردازش شد`;
        if (subEl) {
          const parts = [`موفق: ${fa(totalUpdated)}`];
          if (totalSkipped > 0) parts.push(`بدون تغییر: ${fa(totalSkipped)}`);
          if (totalFailed > 0) parts.push(`خطا: ${fa(totalFailed)}`);
          subEl.textContent = parts.join(' · ');
        }
      }

      if (bulkProgCancelled) {
        toast(`عملیات متوقف شد (${fa(totalUpdated)} سفارش به‌روزرسانی شد)`);
      } else {
        toast(`${doneToast} (${fa(totalUpdated)} موفق${totalFailed ? `، ${fa(totalFailed)} خطا` : ''})`);
      }
      state.selected.clear();
      await fetchOrders();
      fetchStats();
    } catch (e) {
      console.error(e);
      toast(e.message || i18n.error || 'خطا در اجرای عملیات گروهی');
    } finally {
      if (modal) modal.hidden = true;
      scrim?.classList.remove('show');
    }
  }

  $('#bulkSelectAllMatching')?.addEventListener('click', async e => {
    const btn = e.currentTarget;
    btn.disabled = true;
    const oldText = btn.textContent;
    btn.textContent = 'در حال دریافت لیست…';
    try {
      const data = await api('rasadkhaneh_get_matching_order_ids', buildOrderQueryParams());
      const ids = Array.isArray(data?.ids) ? data.ids : [];
      ids.forEach(id => state.selected.add(Number(id)));
      updateBulkBar();
      toast(`همه ${fa(state.selected.size)} سفارش مطابق فیلتر انتخاب شدند ✓`);
    } catch (err) {
      toast(err.message || 'خطا در دریافت لیست کامل سفارش‌ها');
      btn.textContent = oldText;
    } finally {
      btn.disabled = false;
    }
  });

  $('#confirmBulkStatusBtn')?.addEventListener('click', async () => {
    const ids = Array.from(state.selected);
    const key = $('#bulkStatusSelect')?.value || 'processing';
    if (!ids.length) { closeBulkStatusModal(); return; }
    const stLabel = (STATUS[key] && STATUS[key].label) || key;
    closeBulkStatusModal();
    await runChunkedBulkAction({
      bulk: 'status',
      ids,
      status: key,
      title: `تغییر وضعیت ${fa(ids.length)} سفارش به «${stLabel}»…`,
      doneToast: i18n.bulkStatus || 'وضعیت سفارش‌های انتخاب‌شده تغییر کرد',
    });
  });

  $('#bulkModalScrim')?.addEventListener('click', closeBulkStatusModal);
  $$('[data-close-bulk-modal]').forEach(b => b.addEventListener('click', closeBulkStatusModal));

  /* ================= Charts ================= */
  // Fritsch–Carlson monotone cubic spline: smooth curve with zero overshoot/undershoot outside bounds
  function smoothPath(pts) {
    const n = pts.length;
    if (n < 2) return '';
    if (n === 2) {
      return `M ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)} L ${pts[1].x.toFixed(1)} ${pts[1].y.toFixed(1)}`;
    }
    const dx = [];
    const m = [];
    for (let i = 0; i < n - 1; i++) {
      const h = (pts[i + 1].x - pts[i].x) || 1;
      dx.push(h);
      m.push((pts[i + 1].y - pts[i].y) / h);
    }
    const tg = new Array(n).fill(0);
    tg[0] = m[0];
    tg[n - 1] = m[n - 2];
    for (let i = 1; i < n - 1; i++) {
      tg[i] = (m[i - 1] * m[i] <= 0) ? 0 : (m[i - 1] + m[i]) / 2;
    }
    for (let i = 0; i < n - 1; i++) {
      if (m[i] === 0) {
        tg[i] = 0;
        tg[i + 1] = 0;
      } else {
        const a = tg[i] / m[i];
        const b = tg[i + 1] / m[i];
        const s = a * a + b * b;
        if (s > 9) {
          const tau = 3 / Math.sqrt(s);
          tg[i] = tau * a * m[i];
          tg[i + 1] = tau * b * m[i];
        }
      }
    }
    let d = `M ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)}`;
    for (let i = 0; i < n - 1; i++) {
      const h = dx[i];
      const c1x = pts[i].x + h / 3;
      const c1y = pts[i].y + (tg[i] * h) / 3;
      const c2x = pts[i + 1].x - h / 3;
      const c2y = pts[i + 1].y - (tg[i + 1] * h) / 3;
      d += ` C ${c1x.toFixed(1)} ${c1y.toFixed(1)}, ${c2x.toFixed(1)} ${c2y.toFixed(1)}, ${pts[i + 1].x.toFixed(1)} ${pts[i + 1].y.toFixed(1)}`;
    }
    return d;
  }

  function positionTip(host, tip, ratio) {
    const clamped = Math.max(0.14, Math.min(0.86, ratio));
    tip.style.left = (clamped * 100).toFixed(1) + '%';
  }

  function drawBarChart(el, items, opts = {}) {
    if (!el || !items || !items.length) return;
    el.querySelector('svg.viz')?.remove();
    const W = Math.max(170, Math.round(el.clientWidth || 220));
    const H = opts.height || 54;
    const padT = 8, padB = 4, padX = 2;
    const rawMax = Math.max(0, ...items.map(d => Number(d.v) || 0));
    const max = rawMax > 0 ? rawMax * 1.12 : 1;
    const slot = (W - padX * 2) / items.length;
    const bw = Math.min(opts.maxBarWidth || 22, Math.max(8, slot * 0.56));
    const gid = 'barGrad_' + (el.id || Math.random().toString(36).slice(2));

    const bars = items.map((d, i) => {
      const val = Number(d.v) || 0;
      const h = rawMax > 0 ? Math.max(4, (val / max) * (H - padT - padB)) : 4;
      const x = padX + i * slot + (slot - bw) / 2;
      const y = H - padB - h;
      const isLast = i === items.length - 1;
      const delay = (i * 35) + 'ms';
      return `
        <rect class="viz-bar ${isLast ? 'is-hot' : ''}" data-i="${i}"
              x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${bw.toFixed(1)}" height="${h.toFixed(1)}"
              rx="5" fill="${isLast ? `url(#${gid})` : 'var(--kpi-c)'}"
              fill-opacity="${rawMax === 0 ? '0.14' : (isLast ? '1' : '0.28')}" style="animation-delay:${delay}"/>
        <rect class="viz-hit" data-i="${i}" x="${(padX + i * slot).toFixed(1)}" y="0" width="${slot.toFixed(1)}" height="${H}"/>`;
    }).join('');

    el.insertAdjacentHTML('beforeend', `
      <svg class="viz" style="height:${H}px" viewBox="0 0 ${W} ${H}" role="img" aria-label="${esc(opts.label || '')}">
        <defs>
          <linearGradient id="${gid}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="var(--kpi-c)"/>
            <stop offset="100%" stop-color="var(--kpi-c)" stop-opacity="0.58"/>
          </linearGradient>
        </defs>
        <line class="viz-grid" x1="0" y1="${(H * 0.34).toFixed(1)}" x2="${W}" y2="${(H * 0.34).toFixed(1)}"/>
        <line class="viz-grid" x1="0" y1="${(H - padB).toFixed(1)}" x2="${W}" y2="${(H - padB).toFixed(1)}"/>
        ${bars}
      </svg>`);

    const tip = el.querySelector('.viz-tip');
    if (!tip) return;
    const barEls = Array.from(el.querySelectorAll('.viz-bar'));
    el.querySelectorAll('.viz-hit').forEach(hit => {
      hit.addEventListener('pointerenter', () => {
        const i = +hit.dataset.i;
        const d = items[i];
        barEls.forEach((b, idx) => {
          b.setAttribute('fill-opacity', idx === i ? '1' : (idx === items.length - 1 ? '0.55' : '0.18'));
          b.classList.toggle('is-hot', idx === i);
        });
        tip.innerHTML = `${esc(d.t)} · <b>${opts.fmt ? opts.fmt(d.v, d) : fa(d.v)}</b>`;
        positionTip(el, tip, (i + 0.5) / items.length);
        tip.classList.add('show');
      });
    });
    el.onpointerleave = () => {
      barEls.forEach((b, idx) => {
        const isLast = idx === items.length - 1;
        b.setAttribute('fill-opacity', rawMax === 0 ? '0.14' : (isLast ? '1' : '0.28'));
        b.classList.toggle('is-hot', isLast);
      });
      tip.classList.remove('show');
    };
  }

  function drawAreaChart(el, items, opts = {}) {
    if (!el || !items || items.length < 2) return;
    el.querySelector('svg.viz')?.remove();
    const rawW = el.clientWidth || (el.parentElement ? el.parentElement.clientWidth - 40 : 0) || 560;
    const W = Math.max(260, Math.round(rawW));
    const H = opts.height || 184;
    const padT = 16, padB = 26, padX = 52;
    const vals = items.map(d => Math.max(0, Number(d.v) || 0));
    const max = Math.max(0, ...vals);
    const hi = max > 0 ? max * 1.16 : 1;
    const plotH = Math.max(40, H - padT - padB);
    const baseY = H - padB;
    const yOf = v => padT + (1 - (v / hi)) * plotH;
    const yFmt = opts.yFmt || (v => fa(Math.round(v)));
    const yLabels = max > 0
      ? [hi, max / 2].map(v => `<text class="viz-y-label" x="${padX - 8}" y="${(yOf(v) + 3).toFixed(1)}" text-anchor="end">${esc(yFmt(v))}</text>`).join('')
      : '';
    const avg = vals.reduce((a, b) => a + b, 0) / vals.length;
    const avgLine = avg > 0
      ? `<line class="viz-avg" x1="${padX}" y1="${yOf(avg).toFixed(1)}" x2="${W - padX}" y2="${yOf(avg).toFixed(1)}"><title>${esc('میانگین: ' + yFmt(avg))}</title></line>`
      : '';

    const pts = items.map((d, i) => {
      const val = Math.max(0, Number(d.v) || 0);
      const rawY = max > 0 ? yOf(val) : baseY;
      return {
        x: padX + (i / (items.length - 1)) * (W - padX * 2),
        y: Math.max(padT, Math.min(baseY, rawY)),
        t: d.t,
        v: val,
        extra: d
      };
    });

    const lineD = smoothPath(pts);
    const areaD = `${lineD} L ${pts[pts.length - 1].x.toFixed(1)} ${baseY.toFixed(1)} L ${pts[0].x.toFixed(1)} ${baseY.toFixed(1)} Z`;
    const uid = (el.id || 'rep') + '_' + Math.random().toString(36).slice(2, 7);
    const gid = 'areaGrad_' + uid;
    const clipId = 'areaClip_' + uid;
    const last = pts[pts.length - 1];

    const slot = (W - padX * 2) / Math.max(1, items.length - 1);
    const hits = pts.map((p, i) => {
      const hitX = Math.max(0, p.x - slot / 2);
      const hitW = Math.min(W - hitX, slot);
      return `<rect class="viz-hit" data-i="${i}" x="${hitX.toFixed(1)}" y="0" width="${Math.max(12, hitW).toFixed(1)}" height="${H}"/>`;
    }).join('');

    const maxLabels = W < 420 ? 4 : 6;
    const step = Math.max(1, Math.ceil((pts.length - 1) / maxLabels));
    const chosenIndices = [];
    for (let i = 0; i < pts.length; i += step) chosenIndices.push(i);
    if (chosenIndices[chosenIndices.length - 1] !== pts.length - 1) {
      if (pts.length - 1 - chosenIndices[chosenIndices.length - 1] < Math.ceil(step * 0.55) && chosenIndices.length > 1) {
        chosenIndices[chosenIndices.length - 1] = pts.length - 1;
      } else {
        chosenIndices.push(pts.length - 1);
      }
    }

    const xLabels = chosenIndices.map(idx => {
      const p = pts[idx];
      const safeX = Math.max(28, Math.min(W - 28, p.x));
      return `<text x="${safeX.toFixed(1)}" y="${H - 6}" text-anchor="middle" fill="var(--muted-2)" font-size="10.5">${esc(p.t)}</text>`;
    }).join('');

    el.insertAdjacentHTML('beforeend', `
      <svg class="viz" style="height:${H}px" viewBox="0 0 ${W} ${H}" role="img" aria-label="${esc(opts.label || '')}">
        <defs>
          <linearGradient id="${gid}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="var(--kpi-c)" stop-opacity="0.30"/>
            <stop offset="100%" stop-color="var(--kpi-c)" stop-opacity="0.02"/>
          </linearGradient>
          <clipPath id="${clipId}">
            <rect x="0" y="0" width="${W}" height="${H}"/>
          </clipPath>
        </defs>
        <g clip-path="url(#${clipId})">
          <line class="viz-grid" x1="${padX}" y1="${(padT + plotH * 0.33).toFixed(1)}" x2="${W - padX}" y2="${(padT + plotH * 0.33).toFixed(1)}"/>
          <line class="viz-grid" x1="${padX}" y1="${(padT + plotH * 0.66).toFixed(1)}" x2="${W - padX}" y2="${(padT + plotH * 0.66).toFixed(1)}"/>
          <line class="viz-grid" x1="${padX}" y1="${baseY.toFixed(1)}" x2="${W - padX}" y2="${baseY.toFixed(1)}"/>
          ${yLabels}
          <path class="viz-area" d="${areaD}" fill="url(#${gid})"/>
          ${avgLine}
          <path class="viz-line" pathLength="1" d="${lineD}"/>
          <line class="viz-guide" x1="${last.x.toFixed(1)}" y1="${padT - 4}" x2="${last.x.toFixed(1)}" y2="${baseY.toFixed(1)}"/>
          <circle class="viz-halo" cx="${last.x.toFixed(1)}" cy="${last.y.toFixed(1)}" r="7" fill="var(--kpi-c)" opacity="0.18"/>
          <circle class="viz-dot" cx="${last.x.toFixed(1)}" cy="${last.y.toFixed(1)}" r="3.8" fill="var(--surface)" stroke="var(--kpi-c)" stroke-width="2.2"/>
          ${xLabels}
          ${hits}
        </g>
      </svg>`);

    const tip = el.querySelector('.viz-tip');
    const dot = el.querySelector('.viz-dot');
    const halo = el.querySelector('.viz-halo');
    const guide = el.querySelector('.viz-guide');
    if (!tip || !dot) return;

    const focusPoint = (p, active) => {
      dot.setAttribute('cx', p.x.toFixed(1));
      dot.setAttribute('cy', p.y.toFixed(1));
      dot.setAttribute('r', active ? '4.6' : '3.8');
      halo.setAttribute('cx', p.x.toFixed(1));
      halo.setAttribute('cy', p.y.toFixed(1));
      guide.setAttribute('x1', p.x.toFixed(1));
      guide.setAttribute('x2', p.x.toFixed(1));
      guide.classList.toggle('show', active);
    };

    el.querySelectorAll('.viz-hit').forEach(hit => {
      hit.addEventListener('pointerenter', () => {
        const p = pts[+hit.dataset.i];
        focusPoint(p, true);
        tip.innerHTML = `${esc(p.t)} · <b>${opts.fmt ? opts.fmt(p.v, p.extra) : fa(p.v)}</b>`;
        positionTip(el, tip, p.x / W);
        tip.classList.add('show');
      });
    });
    el.onpointerleave = () => {
      focusPoint(last, false);
      tip.classList.remove('show');
    };
  }

  function renderKpiCharts() {
    const s = state.stats;
    const zero7 = [
      { t: '—', v: 0 }, { t: '—', v: 0 }, { t: '—', v: 0 },
      { t: '—', v: 0 }, { t: '—', v: 0 }, { t: '—', v: 0 }, { t: 'امروز', v: 0 }
    ];

    drawBarChart($('#chartOrders'), (s && s.series7 && s.series7.length) ? s.series7.map(d => ({ t: d.label, v: d.count })) : zero7, {
      label: 'نمودار تعداد سفارش‌های ۷ روز اخیر',
      fmt: v => `${fa(v)} سفارش`
    });
    drawBarChart($('#chartSales'), (s && s.series7 && s.series7.length) ? s.series7.map(d => ({ t: d.label, v: Math.round(d.sales) })) : zero7, {
      label: 'نمودار فروش ۷ روز اخیر',
      fmt: v => money(v)
    });
    drawBarChart($('#chartPending'), (s && s.pendingSeries7 && s.pendingSeries7.length) ? s.pendingSeries7.map(d => ({ t: d.label, v: d.count })) : zero7, {
      label: 'نمودار سفارش‌های در انتظار ۷ روز اخیر',
      fmt: v => `${fa(v)} سفارش`
    });
    drawBarChart($('#chartAov'), (s && s.aovSeries && s.aovSeries.length) ? s.aovSeries.map(d => ({ t: d.label, v: Math.round(d.value) })) : zero7, {
      label: 'نمودار میانگین ارزش سفارش ۳۰ روزه',
      fmt: v => money(v)
    });
  }

  /* ================= Section Navigation ================= */
  function switchSection(name, pushHistory = true) {
    const allowed = ['orders', 'customers', 'products', 'warehouse', 'logistics', 'reports', 'tracking', 'telegram', 'messages', 'print-studio', 'activity-log', 'settings'];
    if (!allowed.includes(name)) name = 'orders';
    if (typeof canAccessSection === 'function' && !canAccessSection(name)) {
      const fallback = typeof getFirstAllowedSection === 'function' ? getFirstAllowedSection() : null;
      if (fallback && fallback !== name) {
        if (pushHistory !== null) toast('شما دسترسی لازم برای مشاهده این بخش را ندارید.');
        name = fallback;
      } else if (!fallback) {
        return;
      }
    }
    state.section = name;
    state.pageOrderId = null;
    state.pageOrderDetail = null;
    closeFloatingPortals();
    try { localStorage.setItem('rh-active-section', name); } catch (e) {}

    if (pushHistory !== null) {
      syncOrderUrl(null, !!pushHistory);
      try {
        const u = new URL(window.location.href);
        const nextHash = '#' + name;
        if (u.hash !== nextHash) {
          u.hash = nextHash;
          if (pushHistory) window.history.pushState({ section: name, orderId: null }, '', u.href);
          else window.history.replaceState({ section: name, orderId: null }, '', u.href);
        }
      } catch (e) {}
    }

    $$('.app-section').forEach(s => s.classList.toggle('active', s.id === 'section-' + name));
    $$('[data-section]').forEach(a => {
      if (a.dataset.section === name) a.setAttribute('aria-current', 'page');
      else a.removeAttribute('aria-current');
    });

    updateBulkBar();

    const titles = { orders: 'سفارش‌ها', customers: 'مشتریان', products: 'محصولات', warehouse: 'میز انبار و اسکنر', logistics: 'مرکز لجستیک', reports: 'گزارش‌ها', tracking: 'پیگیری سفارش', telegram: 'پیام‌رسان‌ها', messages: 'مدیریت پیام‌ها', 'print-studio': 'استودیو چاپ', 'activity-log': 'گزارش فعالیت‌ها', settings: 'تنظیمات' };
    const crumb = document.querySelector('.crumbs .crumb-text');
    if (crumb) crumb.textContent = titles[name] || 'رصدخانه';

    if (name === 'customers' && !state.customersLoaded) loadCustomers();
    if (name === 'products' && !state.productsLoaded) loadProducts();
    if (name === 'reports') loadReports(state.reportDays);
    if (name === 'tracking') {
      renderTrackingLivePreview();
      probeSiteThemeStyle();
    }
    if (name === 'print-studio' && window.RasadkhanehPrintStudio) window.RasadkhanehPrintStudio.onOpen();
    if (name === 'messages' && window.RasadkhanehMessagesStudio) window.RasadkhanehMessagesStudio.onOpen();
    if (name === 'logistics') loadLogisticsDashboard();
    if (name === 'warehouse' && window.RasadkhanehWarehouse) window.RasadkhanehWarehouse.onOpen();
    else if (window.RasadkhanehWarehouse && window.RasadkhanehWarehouse.stopCamera) window.RasadkhanehWarehouse.stopCamera();
    if (name === 'activity-log') loadActivityLogs(1);
    if (name === 'orders') setTimeout(renderKpiCharts, 50);
  }

  $$('[data-section]').forEach(a => a.addEventListener('click', e => {
    e.preventDefault();
    switchSection(a.dataset.section);
  }));

  $$('[data-go-section]').forEach(btn => btn.addEventListener('click', () => {
    switchSection(btn.dataset.goSection);
  }));

  /* ================= Customers Section ================= */
  let custAbortCtrl = null;
  async function loadCustomers(force = false) {
    const body = $('#customersBody');
    if (custAbortCtrl) custAbortCtrl.abort();
    const ctrl = custAbortCtrl = new AbortController();
    setCardLoading('#customersCard', true, 'در حال بارگذاری مشتریان…');
    if (body && !state.customers.length) body.innerHTML = buildTableSkeletonRows(8, 5);
    const [sortBy, sortDir] = String(state.customersSort || 'total:desc').split(':');
    try {
      const data = await api('rasadkhaneh_get_customers', {
        page: state.customersPage,
        per_page: state.customersPer,
        search: state.customersQuery,
        segment: state.customersSegment,
        city: state.customersCity,
        sort_by: sortBy || 'total',
        sort_dir: sortDir || 'desc',
        force: force ? 1 : 0
      }, { signal: ctrl.signal });
      if (ctrl !== custAbortCtrl) return;
      state.customersLoaded = true;
      state.customers = data.rows || [];
      state.customersTotal = data.total || 0;
      state.customersSummary = data.summary || null;
      state.customersSegmentCounts = data.segmentCounts || null;
      state.customersCities = Array.isArray(data.cities) ? data.cities : [];
      renderCustomersKpis();
      renderCustomerSegments();
      populateCustomerCities();
      renderCustomers();
    } catch (e) {
      if (e.name === 'AbortError' || ctrl !== custAbortCtrl) return;
      console.error(e);
      if (body) body.innerHTML = `<tr><td colspan="8" style="padding:24px;text-align:center;color:var(--danger)">${esc(e.message || 'خطا در دریافت مشتریان')}</td></tr>`;
    } finally {
      if (ctrl === custAbortCtrl) {
        custAbortCtrl = null;
        setCardLoading('#customersCard', false);
      }
    }
  }

  function renderCustomersKpis() {
    const s = state.customersSummary || {};
    const c = state.customersSegmentCounts || {};
    const set = (sel, txt) => { const el = $(sel); if (el) el.textContent = txt; };
    set('#custKpiTotal', fa(s.totalCustomers || 0));
    set('#custKpiRegGuestSub', `عضو: ${fa(c.registered || 0)} · مهمان: ${fa(c.guest || 0)}`);
    set('#custKpiRepeatRate', `${fa(s.repeatRate || 0)}٪`);
    set('#custKpiRepeatSub', `مشتریان تکراری: ${fa(c.repeat || 0)}`);
    const ltv = $('#custKpiLtv');
    if (ltv) ltv.innerHTML = shortMoney(s.avgLtv || 0);
    set('#custKpiVipSub', `مشتریان VIP: ${fa(s.vipCount || 0)}`);
    set('#custKpiNew', fa(s.newThisMonth || 0));
    set('#custKpiAtRiskSub', `در معرض ریزش: ${fa(s.atRiskCount || 0)}`);
  }

  function renderCustomerSegments() {
    const counts = state.customersSegmentCounts || {};
    $$('#customerSegmentTabs [data-cust-seg]').forEach(btn => {
      const seg = btn.dataset.custSeg;
      btn.setAttribute('aria-selected', seg === state.customersSegment ? 'true' : 'false');
      const cnt = btn.querySelector('.count');
      if (cnt) cnt.textContent = fa(counts[seg] || 0);
    });
  }

  function populateCustomerCities() {
    const sel = $('#customerCityFilter');
    if (!sel) return;
    const cur = state.customersCity;
    const cities = state.customersCities.slice();
    if (cur && !cities.includes(cur)) cities.unshift(cur);
    sel.innerHTML = '<option value="">همه شهرها</option>' + cities.map(c => `<option value="${esc(c)}">${esc(c)}</option>`).join('');
    sel.value = cur;
  }

  const CUST_SEG_LABELS = { vip: 'VIP', repeat: 'تکراری', at_risk: 'در خطر', new: 'جدید' };
  const CUST_AVATAR_SVG = '<svg class="cust-av-svg" viewBox="5 3.5 15 17" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="M15.5004 8C15.5004 9.65685 14.1572 11 12.5004 11C10.8435 11 9.50037 9.65685 9.50037 8C9.50037 6.34315 10.8435 5 12.5004 5C13.296 5 14.0591 5.31607 14.6217 5.87868C15.1843 6.44129 15.5004 7.20435 15.5004 8Z" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"/><path fill-rule="evenodd" clip-rule="evenodd" d="M15.0674 13H9.93336C9.61059 13.0004 9.29016 13.0548 8.98536 13.161C5.47535 14.372 8.81435 19 12.5004 19C16.1864 19 19.5254 14.372 16.0144 13.161C15.7099 13.0549 15.3898 13.0005 15.0674 13Z" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  const custHue = key => {
    let h = 0;
    for (const ch of String(key || '')) h = (h * 31 + ch.codePointAt(0)) >>> 0;
    return (h % 6) + 1; // CSS styles data-av-hue 1..6 (.cust-avatar-ring)
  };
  const CUST_COPY_IC = '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 012-2h9"/></svg>';
  const CUST_NOTE_IC = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 4h16v12H8l-4 4z"/></svg>';

  function renderCustomers() {
    const body = $('#customersBody');
    if (!body) return;
    const rows = state.customers;
    const total = state.customersTotal;

    const infoEl = $('#customersTotalInfo');
    if (infoEl) infoEl.textContent = total ? `${fa(total)} مشتری شناسایی‌شده` : '';
    const pInfo = $('#customersPagerInfo');
    if (pInfo) pInfo.textContent = total ? `${fa(total)} مشتری` : '';
    const pWrap = $('#customersPages');
    if (pWrap) pWrap.innerHTML = buildPagerHtml(state.customersPage, total, state.customersPer);

    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="8" class="muted" style="padding:28px;text-align:center">مشتری‌ای با این مشخصات یافت نشد.</td></tr>';
      return;
    }

    body.innerHTML = rows.map(c => {
      const ch = Array.from(c.name || 'م')[0] || 'م';
      const searchVal = c.phone || c.email || c.name || '';
      const segs = Array.isArray(c.segments) ? c.segments : [];
      const isVip = segs.includes('vip');
      const badge = c.segmentBadge === 'risk' ? 'at_risk' : c.segmentBadge;
      const pills = [];
      if (CUST_SEG_LABELS[badge]) pills.push(`<span class="cust-pill" data-kind="${badge}">${CUST_SEG_LABELS[badge]}</span>`);
      (Array.isArray(c.crmTags) ? c.crmTags : []).filter(t => !(isVip && String(t).trim().toUpperCase() === 'VIP')).slice(0, 2).forEach(t => pills.push(`<span class="cust-pill" data-kind="tag">${esc(t)}</span>`));
      if (c.hasCrmNote) pills.push(`<span class="cust-pill" data-kind="tag" title="یادداشت دارد" aria-label="یادداشت دارد">${CUST_NOTE_IC}</span>`);
      const phone = String(c.phone || '');
      const email = String(c.email || '');
      const contact = (phone || email) ? `
            <div class="cust-contact-col">
              ${phone ? `<div class="cc-line"><a href="tel:${esc(enDigits(phone))}"><span class="num">${esc(faId(phone))}</span></a><button type="button" class="cust-copy-ic" data-cust-copy="${esc(phone)}" title="کپی شماره" aria-label="کپی شماره">${CUST_COPY_IC}</button></div>` : ''}
              ${email ? `<div class="cc-line"><a href="mailto:${esc(email)}"><span>${esc(email)}</span></a><button type="button" class="cust-copy-ic" data-cust-copy="${esc(email)}" title="کپی ایمیل" aria-label="کپی ایمیل">${CUST_COPY_IC}</button></div>` : ''}
            </div>` : '<span class="muted">—</span>';
      const cancelled = +c.cancelledOrders || 0;
      return `
        <tr data-cust-key="${esc(c.key)}" data-cust-cid="${+c.customerId || 0}" data-cust-email="${esc(email)}" data-cust-phone="${esc(phone)}">
          <td>
            <div class="cust">
              <span class="cust-avatar-ring${isVip ? ' is-vip' : ''}" data-av-hue="${custHue(c.key)}"><span class="av${isVip ? ' is-vip' : ''}" style="width:32px;height:32px">${CUST_AVATAR_SVG}</span></span>
              <div class="cust-info">
                <b>${esc(c.name || '—')}</b>
                <span class="cust-sub">${c.customerId ? `کاربر عضو (#${faId(c.customerId)})` : 'خریدار مهمان'}</span>
              </div>
            </div>
          </td>
          <td>${contact}</td>
          <td class="muted">${esc(c.city || '—')}</td>
          <td>${pills.length ? `<div class="cust-badges">${pills.join('')}</div>` : '<span class="muted">—</span>'}</td>
          <td class="muted num">${esc(c.lastOrder || '—')}</td>
          <td>
            <span class="badge" data-status="processing">${fa(c.orders || 0)} سفارش</span>
            ${cancelled > 0 ? `<div><span class="cust-sub-warn">${fa(cancelled)} لغو‌شده</span></div>` : ''}
          </td>
          <td class="num" style="font-weight:600">${shortMoney(c.total || 0)}</td>
          <td class="col-actions">
            <div class="row-act-btns">
              <button type="button" class="btn" style="height:28px;padding:0 10px;font-size:11.5px" data-open-cust="${esc(c.key)}">پروفایل</button>
              <button type="button" class="btn" style="height:28px;padding:0 10px;font-size:11.5px" data-view-cust-orders="${esc(searchVal)}">سفارش‌ها</button>
            </div>
          </td>
        </tr>`;
    }).join('');
  }

  /* -------- Customer 360 Drawer -------- */
  const CD_PRESET_TAGS = ['VIP', 'وفادار', 'پیگیری', 'تخفیف ویژه', 'پرداخت معوق'];
  const CD_CLOSE_IC = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>';
  let cdSelectedTags = new Set();
  let cdCrmSaving = false;

  function closeCustomerDrawer() {
    $('#customerDrawer')?.classList.remove('open');
    $('#customerScrim')?.classList.remove('show');
    state.activeCustomerKey = null;
    state.activeCustomerDetail = null;
  }

  function openCustomerDrawer(meta = {}) {
    const key = String(meta.cust_key || meta.key || '');
    const drawer = $('#customerDrawer');
    if (!key || !drawer) return;
    closeFloatingPortals();
    state.activeCustomerKey = key;
    state.activeCustomerDetail = null;
    drawer.innerHTML = `
      <div class="d-head">
        <div>
          <div class="t1" id="custDrawerTitle">پروفایل ۳۶۰ درجه مشتری</div>
          <div class="t2" style="display:flex;align-items:center;gap:6px"><span class="rh-spin" style="width:12px;height:12px;color:var(--accent-ink)"></span> در حال دریافت اطلاعات مشتری…</div>
        </div>
        <button type="button" class="circle" data-close-cust-drawer aria-label="بستن">${CD_CLOSE_IC}</button>
      </div>
      <div class="d-body">
        <section class="d-sec"><span class="rh-skel card-blk" style="height:88px"></span></section>
        <section class="d-sec"><div class="cd-kpi-grid">${'<span class="rh-skel card-blk" style="height:64px"></span>'.repeat(4)}</div></section>
        <section class="d-sec"><span class="rh-skel card-blk" style="height:120px"></span></section>
      </div>`;
    drawer.classList.add('open');
    $('#customerScrim')?.classList.add('show');

    api('rasadkhaneh_get_customer_detail', {
      cust_key: key,
      customer_id: meta.customer_id || 0,
      email: meta.email || '',
      phone: meta.phone || ''
    }).then(data => {
      if (state.activeCustomerKey !== key) return;
      state.activeCustomerDetail = data;
      renderCustomerDrawer(data);
    }).catch(err => {
      if (state.activeCustomerKey !== key) return;
      console.error(err);
      drawer.innerHTML = `
        <div class="d-head">
          <div><div class="t1" id="custDrawerTitle">پروفایل مشتری</div></div>
          <button type="button" class="circle" data-close-cust-drawer aria-label="بستن">${CD_CLOSE_IC}</button>
        </div>
        <div class="d-body"><div style="padding:36px 16px;text-align:center;color:var(--danger);font-size:12.5px">${esc(err.message || 'خطا در دریافت اطلاعات مشتری')}</div></div>`;
    });
  }

  function renderCustomerDrawer(detail) {
    const drawer = $('#customerDrawer');
    if (!drawer) return;
    const p = detail.profile || {};
    const m = detail.metrics || {};
    const crm = detail.crm || {};
    const top = Array.isArray(detail.topProducts) ? detail.topProducts : [];
    const series = Array.isArray(detail.monthlySeries) ? detail.monthlySeries : [];
    const orders = Array.isArray(detail.orders) ? detail.orders : [];
    const segs = Array.isArray(p.segments) ? p.segments : [];
    const isVip = segs.includes('vip');
    const ch = Array.from(p.name || 'م')[0] || 'م';
    cdSelectedTags = new Set((Array.isArray(crm.tags) ? crm.tags : []).map(String));
    if (isVip) {
      if (!Array.from(cdSelectedTags).some(t => t.trim().toUpperCase() === 'VIP')) cdSelectedTags.add('VIP');
    } else {
      Array.from(cdSelectedTags).forEach(t => { if (t.trim().toUpperCase() === 'VIP') cdSelectedTags.delete(t); });
    }

    const kpi = (label, val, sub = '') =>
      `<div class="cd-kpi"><span>${label}</span><b class="num">${val}</b>${sub ? `<small>${sub}</small>` : ''}</div>`;
    const member = p.customerId
      ? `<span class="cd-member-pill">عضو #${faId(p.customerId)}</span>`
      : '<span class="cd-member-pill is-guest">خریدار مهمان</span>';
    const segLabels = segs.map(s => CUST_SEG_LABELS[s]).filter(Boolean);
    const place = [p.state, p.city].filter(Boolean).join('، ') || 'نشانی ثبت نشده';

    const maxQty = Math.max(1, ...top.map(t => Number(t.qty) || 0));
    const prodHtml = top.length ? top.map(t => {
      const pct = Math.max(4, Math.round(100 * (Number(t.qty) || 0) / maxQty));
      const attrs = +t.id ? ` data-cd-prod="${+t.id}" data-cd-prod-name="${esc(t.name)}" role="button" tabindex="0"` : '';
      return `<div class="cd-prod-row"${attrs}>
        <span class="nm">${esc(t.name || '—')}</span>
        <span class="qt">${fa(t.qty || 0)} عدد · ${money(t.total || 0)}</span>
        <span class="cd-prod-bar"><i style="--w:${pct}%"></i></span>
      </div>`;
    }).join('') : '<div class="muted" style="font-size:12px">خریدی برای این مشتری ثبت نشده است.</div>';

    const ordersHtml = orders.length ? `<div class="cd-orders-list">${orders.map(o => `
      <div class="cd-order-item" data-status="${esc(o.status || '')}" data-cd-order="${+o.id}" role="button" tabindex="0">
        <span class="dot"></span>
        <div style="min-width:0">
          <span class="oid num">#${faId(o.number || o.id)}</span>
          <span class="odt">${esc(o.date || '')} · ${esc(o.statusLabel || '')} · ${fa(o.itemsCount || 0)} قلم</span>
        </div>
        <span class="oamt num">${money(o.total || 0)}</span>
      </div>`).join('')}</div>` : '<div class="muted" style="font-size:12px">سفارشی ثبت نشده است.</div>';

    drawer.innerHTML = `
      <div class="d-head">
        <div>
          <div class="t1" id="custDrawerTitle">پروفایل ۳۶۰ درجه مشتری</div>
          <div class="t2">${esc(p.name || 'مهمان')} · ${fa(p.orders || 0)} سفارش معتبر</div>
        </div>
        <button type="button" class="circle" data-close-cust-drawer aria-label="بستن">${CD_CLOSE_IC}</button>
      </div>
      <div class="d-body">
        <div class="cd-hero">
          <span class="cust-avatar-ring${isVip ? ' is-vip' : ''}" data-av-hue="${custHue(p.key)}"><span class="av${isVip ? ' is-vip' : ''}">${CUST_AVATAR_SVG}</span></span>
          <div class="cd-hero-id">
            <b>${esc(p.name || 'مهمان')}${member}</b>
            <small>${esc(place)}${p.lastOrder && p.lastOrder !== '—' ? ` · آخرین سفارش ${esc(p.lastOrder)}` : ''}</small>
          </div>
          <div class="cd-actions">
            ${p.phone ? `<a class="cd-act" href="tel:${esc(enDigits(p.phone))}">تماس</a>` : ''}
            ${p.email ? `<a class="cd-act" href="mailto:${esc(p.email)}">ایمیل</a>` : ''}
            ${p.editUrl ? `<a class="cd-act" href="${esc(p.editUrl)}" target="_blank" rel="noopener">کاربر وردپرس</a>` : ''}
            ${canCap('rh_view_orders') ? '<button type="button" class="cd-act" data-cd-all-orders>همه سفارش‌ها</button>' : ''}
            ${canCap('rh_view_orders') ? '<button type="button" class="cd-act is-cta" data-cust-quick-order>سفارش سریع</button>' : ''}
          </div>
        </div>

        <div class="cd-kpi-grid">
          ${kpi('مجموع خرید', shortMoney(m.totalSpent || 0))}
          ${kpi('میانگین سبد خرید', shortMoney(m.aov || 0))}
          ${kpi('سفارش‌های معتبر', fa(m.validOrders || 0), m.cancelledOrders ? `${fa(m.cancelledOrders)} لغو‌شده` : '')}
          ${kpi('آخرین خرید', esc(m.lastOrder || '—'), m.daysSinceLast != null ? `${fa(m.daysSinceLast)} روز پیش` : '')}
        </div>
        <div class="cd-kpi-row">
          ${kpi('کل تخفیف دریافتی', shortMoney(m.totalDiscount || 0))}
          ${kpi('اولین خرید', esc(m.firstOrder || '—'))}
          ${kpi('تعداد سفارش', `${fa(p.orders || 0)} سفارش`)}
          ${kpi('بخش مشتری', segLabels.length ? segLabels.map(esc).join('، ') : 'عادی')}
        </div>

        <div class="cd-card cd-spark">
          <h4>روند خرید ۶ ماه اخیر</h4>
          <div id="cdMonthlyChart" class="kpi-chart" style="position:relative"><div class="viz-tip num" aria-hidden="true"></div></div>
          <div class="cd-spark-lbls">${series.map(s => `<span>${esc(s.label || '')}</span>`).join('')}</div>
        </div>

        <div class="cd-split">
          <div class="cd-card"><h4>پرتکرارترین محصولات</h4>${prodHtml}</div>
          <div class="cd-card">
            <h4>برچسب‌ها و یادداشت CRM</h4>
            <div class="cd-crm-box">
              <div class="cd-tag-chips" id="cdTagChips"></div>
              <div style="display:flex;gap:6px;align-items:center">
                <input type="text" id="cdTagInput" class="rh-ctl-input" style="height:32px;font-size:12px" placeholder="برچسب جدید…" maxlength="40">
                <button type="button" class="btn" id="cdAddTagBtn" style="height:32px;padding:0 12px;font-size:11.5px;flex:none">افزودن</button>
              </div>
              <textarea id="cdNoteInput" maxlength="5000" placeholder="یادداشت داخلی درباره این مشتری…">${esc(crm.note || '')}</textarea>
              <button type="button" class="btn primary" id="cdSaveCrmBtn">ذخیره برچسب‌ها و یادداشت</button>
            </div>
          </div>
        </div>

        ${detail.roleAccess ? `
        <div class="cd-card cd-role-card" style="margin-top:10px">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div>
              <h4 style="margin:0 0 3px">نقش کاربری و سطح دسترسی</h4>
              <div class="muted" style="font-size:11.5px">تغییر نقش این کاربر بلافاصله در وردپرس و پنل رصدخانه اعمال می‌شود</div>
            </div>
            <select class="rh-ctl-input" id="cdUserRoleSelect" data-assign-user-role="${detail.roleAccess.userId}" style="width:auto;min-width:190px;height:34px;font-size:12px" ${detail.roleAccess.isMe ? 'disabled title="تغییر نقش خودتان غیرفعال است"' : ''}>
              ${(detail.roleAccess.roles || []).map(r => `<option value="${esc(r.slug)}" ${detail.roleAccess.currentRole === r.slug ? 'selected' : ''}>${esc(r.name)}</option>`).join('')}
            </select>
          </div>
        </div>` : ''}

        <div class="cd-card" style="margin-top:10px">
          <h4>سفارش‌های اخیر</h4>
          ${ordersHtml}
        </div>
      </div>`;

    renderCdTagChips();
    drawBarChart($('#cdMonthlyChart'), series.map(s => ({ t: s.label, v: Number(s.total) || 0 })), {
      height: 64,
      label: 'روند خرید ماهانه',
      fmt: v => money(v)
    });
  }

  function renderCdTagChips() {
    const host = $('#cdTagChips');
    if (!host) return;
    const tags = Array.from(new Set([...CD_PRESET_TAGS, ...cdSelectedTags]));
    host.innerHTML = tags.map(t => `<button type="button" class="cd-tag-chip${cdSelectedTags.has(t) ? ' is-on' : ''}" data-cd-tag="${esc(t)}" aria-pressed="${cdSelectedTags.has(t)}">${esc(t)}</button>`).join('');
  }

  function toggleCdTag(tag) {
    const t = String(tag || '').trim();
    if (!t) return;
    if (cdSelectedTags.has(t)) cdSelectedTags.delete(t);
    else if (cdSelectedTags.size >= 20) { toast('حداکثر ۲۰ برچسب مجاز است'); return; }
    else cdSelectedTags.add(t);
    renderCdTagChips();
  }

  function addCdTagFromInput() {
    const input = $('#cdTagInput');
    if (!input) return;
    const t = input.value.trim().replace(/^[,،\s]+|[,،\s]+$/g, '').slice(0, 40);
    if (!t) return;
    if (cdSelectedTags.size >= 20) { toast('حداکثر ۲۰ برچسب مجاز است'); return; }
    cdSelectedTags.add(t);
    input.value = '';
    renderCdTagChips();
    input.focus();
  }

  async function saveCustomerCrm() {
    const key = state.activeCustomerKey;
    if (!key || cdCrmSaving) return;
    const btn = $('#cdSaveCrmBtn');
    cdCrmSaving = true;
    if (btn) { btn.disabled = true; btn.textContent = 'در حال ذخیره…'; }
    try {
      const prevProfile = state.activeCustomerDetail?.profile || {};
      const prevCrm = state.activeCustomerDetail?.crm || {};
      const wasVip = Array.isArray(prevProfile.segments) && prevProfile.segments.includes('vip');
      const wantVip = Array.from(cdSelectedTags).some(t => t.trim().toUpperCase() === 'VIP');
      let vipOverride = prevCrm.vipOverride || '';
      if (!wasVip && wantVip) vipOverride = 'on';
      else if (wasVip && !wantVip) vipOverride = 'off';
      const sendTags = Array.from(cdSelectedTags).filter(t => !(vipOverride === '' && t.trim().toUpperCase() === 'VIP'));
      const data = await api('rasadkhaneh_save_customer_crm', {
        cust_key: key,
        tags: sendTags,
        note: $('#cdNoteInput')?.value.trim() || '',
        vip_override: vipOverride
      });
      if (state.activeCustomerDetail) {
        state.activeCustomerDetail.crm = {
          tags: Array.isArray(data.tags) ? data.tags : [],
          note: String(data.note || ''),
          vipOverride: String(data.vipOverride || '')
        };
        if (data.profile) state.activeCustomerDetail.profile = data.profile;
        renderCustomerDrawer(state.activeCustomerDetail);
      }
      const row = state.customers.find(c => c.key === key);
      if (row) {
        if (data.profile) {
          row.segments = Array.isArray(data.profile.segments) ? data.profile.segments : row.segments;
          row.segmentBadge = data.profile.segmentBadge ?? row.segmentBadge;
        }
        row.crmTags = Array.isArray(data.tags) ? data.tags : [];
        row.hasCrmNote = !!String(data.note || '').trim();
      }
      if (data.segmentCounts) state.customersSegmentCounts = data.segmentCounts;
      if (data.summary) state.customersSummary = data.summary;
      renderCustomersKpis();
      renderCustomerSegments();
      renderCustomers();
      toast('اطلاعات CRM مشتری ذخیره شد');
    } catch (err) {
      console.error(err);
      toast(err.message || 'خطا در ذخیره اطلاعات CRM');
    } finally {
      cdCrmSaving = false;
      if (btn) { btn.disabled = false; btn.textContent = 'ذخیره CRM'; }
    }
  }

  function prefillQuickOrderFromCustomer(profile = {}) {
    const setVal = (sel, v) => { const el = $(sel); if (el) el.value = v || ''; };
    const name = String(profile.name || '').trim();
    if (name && name !== 'مهمان') setVal('#qoName', name);
    setVal('#qoPhone', profile.phone);
    setVal('#qoEmail', profile.email);
    setVal('#qoCity', profile.city);
    setVal('#qoAddress', profile.address);
    setVal('#qoPostcode', profile.postcode);
    const stateSel = $('#qoState');
    if (stateSel) {
      const target = String(profile.state || '').trim();
      const opt = target ? Array.from(stateSel.options).find(o => o.value === target || o.textContent.trim() === target) : null;
      stateSel.value = opt ? opt.value : '';
    }
  }

  $('#customerScrim')?.addEventListener('click', closeCustomerDrawer);
  $('#customerDrawer')?.addEventListener('click', e => {
    if (e.target.closest('[data-close-cust-drawer]')) { closeCustomerDrawer(); return; }

    if (e.target.closest('[data-cust-quick-order]')) {
      const profile = (state.activeCustomerDetail && state.activeCustomerDetail.profile) || {};
      closeCustomerDrawer();
      openQuickOrderDrawer();
      prefillQuickOrderFromCustomer(profile);
      return;
    }

    if (e.target.closest('[data-cd-all-orders]')) {
      const profile = (state.activeCustomerDetail && state.activeCustomerDetail.profile) || {};
      const q = String(profile.phone || profile.email || profile.name || '').trim();
      closeCustomerDrawer();
      if (!q) return;
      state.q = q;
      state.status = 'all';
      state.page = 1;
      if ($('#q')) $('#q').value = q;
      switchSection('orders');
      renderChips();
      fetchOrders();
      return;
    }

    const orderEl = e.target.closest('[data-cd-order]');
    if (orderEl) {
      const oid = +orderEl.dataset.cdOrder;
      if (oid) {
        closeCustomerDrawer();
        openOrderByPreference(oid);
      }
      return;
    }

    const prodEl = e.target.closest('[data-cd-prod]');
    if (prodEl) {
      closeCustomerDrawer();
      openProductByName(prodEl.dataset.cdProd, prodEl.dataset.cdProdName);
      return;
    }

    if (e.target.closest('#cdAddTagBtn')) { addCdTagFromInput(); return; }
    if (e.target.closest('#cdSaveCrmBtn')) { saveCustomerCrm(); return; }

    const tagChip = e.target.closest('[data-cd-tag]');
    if (tagChip) { toggleCdTag(tagChip.dataset.cdTag); return; }
  });
  $('#customerDrawer')?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && e.target.id === 'cdTagInput') {
      e.preventDefault();
      addCdTagFromInput();
      return;
    }
    if (e.key === 'Enter' && e.target.matches?.('[data-cd-prod],[data-cd-order]')) {
      e.preventDefault();
      e.target.click();
    }
  });

  let custSearchTimer;
  $('#customerSearch')?.addEventListener('input', e => {
    clearTimeout(custSearchTimer);
    custSearchTimer = setTimeout(() => {
      state.customersQuery = e.target.value.trim();
      state.customersPage = 1;
      loadCustomers();
    }, 350);
  });
  $('#refreshCustomersBtn')?.addEventListener('click', () => { loadCustomers(true); toast('لیست مشتریان به‌روز شد'); });

  let custExporting = false;
  $('#exportCustomersCsvBtn')?.addEventListener('click', async e => {
    const btn = e.currentTarget;
    if (custExporting) return;
    custExporting = true;
    btn.disabled = true;
    try {
      const data = await api('rasadkhaneh_export_customers_csv', {
        search: state.customersQuery,
        segment: state.customersSegment,
        city: state.customersCity
      });
      const bin = atob(String(data.csv || ''));
      const bytes = new Uint8Array(bin.length);
      for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
      const url = URL.createObjectURL(new Blob([bytes], { type: 'text/csv;charset=utf-8' }));
      const a = document.createElement('a');
      a.href = url;
      a.download = data.filename || 'rasadkhaneh-customers.csv';
      document.body.appendChild(a);
      a.click();
      a.remove();
      setTimeout(() => URL.revokeObjectURL(url), 1500);
      toast(`${fa(data.count || 0)} مشتری در فایل CSV ذخیره شد`);
    } catch (err) {
      console.error(err);
      toast(err.message || 'خطا در خروجی CSV مشتریان');
    } finally {
      custExporting = false;
      btn.disabled = false;
    }
  });
  $('#customerSegmentTabs')?.addEventListener('click', e => {
    const b = e.target.closest('[data-cust-seg]');
    if (!b || b.dataset.custSeg === state.customersSegment) return;
    state.customersSegment = b.dataset.custSeg;
    state.customersPage = 1;
    renderCustomerSegments();
    loadCustomers();
  });
  $('#customerCityFilter')?.addEventListener('change', e => {
    state.customersCity = e.target.value;
    state.customersPage = 1;
    loadCustomers();
  });
  $('#customerSortBy')?.addEventListener('change', e => {
    state.customersSort = e.target.value || 'total:desc';
    state.customersPage = 1;
    loadCustomers();
  });
  $('#customersPages')?.addEventListener('click', e => {
    const b = e.target.closest('[data-page]');
    if (!b || b.disabled) return;
    state.customersPage = +b.dataset.page;
    loadCustomers();
  });
  $('#customersBody')?.addEventListener('click', e => {
    const copyBtn = e.target.closest('[data-cust-copy]');
    if (copyBtn) {
      e.preventDefault();
      e.stopPropagation();
      copyToClipboard(copyBtn.dataset.custCopy, copyBtn, copyBtn.dataset.custCopy.includes('@') ? 'ایمیل' : 'شماره');
      copyBtn.classList.add('is-done');
      setTimeout(() => copyBtn.classList.remove('is-done'), 1500);
      return;
    }
    const btn = e.target.closest('[data-view-cust-orders]');
    if (btn) {
      e.preventDefault();
      e.stopPropagation();
      const qVal = btn.dataset.viewCustOrders;
      if (!qVal) return;
      state.q = qVal;
      state.status = 'all';
      state.page = 1;
      if ($('#q')) $('#q').value = qVal;
      switchSection('orders');
      renderChips();
      fetchOrders();
      return;
    }
    if (e.target.closest('a')) return;
    const row = e.target.closest('tr[data-cust-key]');
    if (row) {
      openCustomerDrawer({
        cust_key: row.dataset.custKey,
        customer_id: row.dataset.custCid,
        email: row.dataset.custEmail,
        phone: row.dataset.custPhone
      });
    }
  });

  /* ================= Products Section ================= */
  let prodAbortCtrl;

  async function loadProducts(force = false) {
    prodAbortCtrl?.abort();
    const controller = prodAbortCtrl = new AbortController();
    const body = $('#productsBody');
    setCardLoading('#productsCard', true, 'در حال بارگذاری محصولات…');
    if (body && !state.products.length) body.innerHTML = buildTableSkeletonRows(8, 5);
    try {
      const data = await api('rasadkhaneh_get_products', {
        page: state.productsPage,
        per_page: state.productsPer,
        search: state.productQuery,
        segment: state.productsSegment,
        category: state.productsCategory,
        sort_by: state.productsSort,
        force: force ? 1 : 0
      }, { signal: controller.signal });
      if (controller.signal.aborted) return;
      state.productsLoaded = true;
      state.products = data.rows || [];
      state.productsTotal = data.total || 0;
      state.productsSummary = data.summary || null;
      state.productsSegmentCounts = data.segmentCounts || null;
      state.productsCategories = data.categories || [];
      renderProductsKpis();
      renderProductSegments();
      populateProductCategories();
      syncProdBulkBar();
      renderProducts();
      return true;
    } catch (e) {
      if (controller.signal.aborted || e.name === 'AbortError') return;
      console.error(e);
      if (!state.productsLoaded && body) body.innerHTML = `<tr><td colspan="8" style="padding:24px;text-align:center;color:var(--danger)">${esc(e.message || 'خطا در دریافت محصولات')}</td></tr>`;
      else toast(e.message || 'خطا در دریافت محصولات');
    } finally {
      if (prodAbortCtrl === controller) setCardLoading('#productsCard', false);
    }
  }

  function renderProductsKpis() {
    const s = state.productsSummary || {};
    const share = n => `${fa(s.totalProducts ? Math.round(100 * n / s.totalProducts) : 0)}٪ از کل محصولات`;
    for (const [id, value] of Object.entries({
      prodKpiTotal: fa(s.totalProducts || 0),
      prodKpiPubDraftSub: `منتشرشده: ${fa(s.publishedCount || 0)} · پیش‌نویس: ${fa(s.draftCount || 0)}`,
      prodKpiOutStock: fa(s.outOfStockCount || 0),
      prodKpiOutSub: share(s.outOfStockCount || 0),
      prodKpiLowStock: fa(s.lowStockCount || 0),
      prodKpiLowSub: share(s.lowStockCount || 0),
      prodKpiOnSale: fa(s.onSaleCount || 0),
      prodKpiInvValueSub: `ارزش انبار: ${money(s.inventoryValue || 0)}`
    })) {
      const el = $('#' + id);
      if (el) el.textContent = value;
    }
  }

  function renderProductSegments() {
    $$('#productSegmentTabs [data-prod-seg]').forEach(btn => {
      const seg = btn.dataset.prodSeg;
      btn.setAttribute('role', 'tab');
      btn.setAttribute('aria-selected', String(seg === state.productsSegment));
      btn.querySelector('.count').textContent = fa(state.productsSegmentCounts?.[seg] || 0);
    });
    $$('[data-prod-kpi-seg]').forEach(el => el.setAttribute('aria-pressed', String(el.dataset.prodKpiSeg === state.productsSegment)));
  }

  function populateProductCategories() {
    const select = $('#productCatFilter');
    if (!select) return;
    select.replaceChildren(new Option('همه دسته‌ها', ''), ...state.productsCategories.map(c => new Option(c.name, c.slug)));
    select.value = state.productsCategory;
  }

  function syncProdBulkBar() {
    const selected = state.selectedProducts;
    const bar = $('#prodBulkBar');
    if (bar) bar.hidden = !selected.size;
    const count = $('#prodBulkCount');
    if (count) count.textContent = `${fa(selected.size)} مورد انتخاب شده`;
    const all = $('#prodCheckAll');
    if (all) {
      const checked = state.products.filter(p => selected.has(+p.id)).length;
      all.checked = !!checked && checked === state.products.length;
      all.indeterminate = !!checked && !all.checked;
      all.disabled = !state.products.length;
    }
    $$('#productsBody [data-prod-check]').forEach(box => { box.checked = selected.has(+box.dataset.prodCheck); });
  }

  function productVariationCard(p, v) {
    const label = v.label || ('#' + v.id);
    const stock = v.stockStatus === 'outofstock' ? 'ناموجود' : (v.stock == null ? 'موجود' : `موجودی: ${fa(v.stock)}`);
    return `<div class="var-sub-card" data-var-search="${esc(`${label} ${v.sku || ''}`.toLocaleLowerCase())}">
      <div class="var-sub-head">
        <b>${esc(label)}</b>
        <span class="muted num">${esc(stock)}${v.sku ? ` · ${esc(v.sku)}` : ''}</span>
      </div>
      <div class="var-sub-fields">
        <label>قیمت (${esc(CURRENCY)}) <input class="var-mini-inp" type="number" min="0" step="any" data-var-price value="${esc(v.regularPrice ?? v.price ?? '')}"></label>
        <label>موجودی <input class="var-mini-inp" type="number" min="0" step="1" data-var-stock value="${esc(v.stock ?? '')}"></label>
        <button type="button" class="var-mini-save" data-var-quick-save="${v.id}" data-parent-id="${p.id}" aria-label="ذخیره ${esc(label)}">ذخیره</button>
      </div>
    </div>`;
  }

  function renderProductStockCell(p) {
    const isVar = p.type === 'variable';
    const vars = Array.isArray(p.variations) ? p.variations : [];
    const lowTag = p.isLowStock ? '<span class="prod-low-tag">رو به اتمام</span>' : '';

    if (!isVar && p.manageStock) {
      const qty = Math.max(0, Number(p.stock) || 0);
      const isPending = pendingStockTimers.has(+p.id);
      const valHtml = qty <= 0 || p.stockStatus === 'outofstock'
        ? `<span class="badge" data-status="cancelled">ناموجود</span>`
        : `${fa(qty)} عدد`;
      return `<span class="prod-stock-ctrl${isPending ? ' is-pending' : ''}">
        <button type="button" class="prod-step-btn" data-prod-stock-step="-1" aria-label="کاهش موجودی" ${qty > 0 ? '' : 'disabled'}>−</button>
        <button type="button" class="prod-stock-val num" data-prod-stock-edit="${p.id}" title="کلیک برای تعیین مستقیم موجودی">${valHtml}</button>
        <button type="button" class="prod-step-btn" data-prod-stock-step="1" aria-label="افزایش موجودی">+</button>
      </span>${lowTag}`;
    }

    let stockHtml = '';
    if (p.stockStatus === 'outofstock') {
      stockHtml = `<span class="badge" data-status="cancelled">ناموجود</span>`;
    } else if (isVar && vars.length) {
      if (p.stock !== null) {
        stockHtml = `<span class="num" style="font-weight:600">${fa(p.stock)} عدد</span> <span class="muted num" style="font-size:11px">(${fa(p.inStockVariations ?? vars.length)}/${fa(vars.length)} متغیر)</span>`;
      } else {
        stockHtml = `<span class="muted num">${fa(p.inStockVariations ?? vars.length)} از ${fa(vars.length)} متغیر موجود</span>`;
      }
    } else if (p.stock !== null) {
      stockHtml = `<span class="num" style="font-weight:600">${fa(p.stock)} عدد</span>`;
    } else {
      stockHtml = `<span class="muted">موجود</span>`;
    }
    return stockHtml + lowTag;
  }

  function renderProducts() {
    const body = $('#productsBody');
    if (!body) return;
    const rows = state.products || [];
    const total = state.productsTotal || 0;

    const infoEl = $('#productsTotalInfo');
    if (infoEl) infoEl.textContent = total ? `${fa(total)} محصول در فروشگاه` : '';
    const pInfo = $('#productsPagerInfo');
    if (pInfo) pInfo.textContent = total ? `${fa(total)} محصول` : '';
    const pWrap = $('#productsPages');
    if (pWrap) pWrap.innerHTML = buildPagerHtml(state.productsPage, total, state.productsPer);

    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="8" class="muted" style="padding:28px;text-align:center">محصولی یافت نشد.</td></tr>';
      return;
    }

    body.innerHTML = rows.map(p => {
      const ch = Array.from(p.name || 'ک')[0] || 'ک';
      const isVar = p.type === 'variable';
      const vars = Array.isArray(p.variations) ? p.variations : [];
      const isExpanded = isVar && state.expandedVarProducts.has(+p.id);

      let priceHtml = shortMoney(p.price || 0);
      if (isVar && (p.maxPrice || 0) > (p.minPrice || 0)) {
        priceHtml = `<span style="font-size:12px">${fa(Math.round(p.minPrice))} تا ${shortMoney(p.maxPrice)}</span>`;
      }

      const stockHtml = renderProductStockCell(p);

      if (p.discountPct > 0) {
        priceHtml += `<span class="prod-disc-pill">٪${fa(p.discountPct)}-</span><del class="prod-strike">${money(p.regularPrice)}</del>`;
      }

      const varBadge = isVar
        ? `<button type="button" class="var-toggle-btn num" data-toggle-vars="${p.id}" aria-expanded="${isExpanded}" title="مشاهده متغیرهای این محصول">
             متغیر (${fa(p.variationsCount || vars.length)})
             <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
           </button>`
        : '';

      const pubLabel = p.status === 'publish' ? 'منتشرشده' : (p.status === 'draft' ? 'پیش‌نویس' : p.status);

      let subRowHtml = '';
      if (isVar && isExpanded && vars.length) {
        const variationCount = Number(p.variationsCount) || vars.length;
        const summary = variationCount > 12 ? `<button type="button" class="var-sub-summary" data-view-all-vars="${p.id}">مشاهده و ویرایش همه ${fa(variationCount)} متغیر در کشو ←</button>` : '';
        subRowHtml = `
          <tr class="var-sub-row">
            <td colspan="8" style="padding:10px 18px">
              <div class="var-sub-grid">${vars.slice(0, 12).map(v => productVariationCard(p, v)).join('')}${summary}</div>
            </td>
          </tr>
        `;
      }

      return `
        <tr data-product-id="${p.id}">
          <td class="col-check"><input type="checkbox" class="row-check" data-prod-check="${p.id}" aria-label="انتخاب ${esc(p.name || 'محصول')}" ${state.selectedProducts.has(+p.id) ? 'checked' : ''}></td>
          <td>
            <div class="cust">
              <div class="thumb">${p.img ? `<img src="${esc(p.img)}" alt="" style="width:100%;height:100%;object-fit:cover">` : esc(ch)}</div>
              <div class="cust-info">
                <b><span>${esc(p.name || '—')}</span>${varBadge}</b>
                <span class="cust-sub">${p.sku ? `SKU: ${esc(p.sku)} <button type="button" class="prod-copy-sku" data-prod-copy="${esc(p.sku)}" aria-label="کپی کد محصول">${CUST_COPY_IC}</button>` : `#${faId(p.id)}`}</span>
              </div>
            </div>
          </td>
          <td>${(p.categories || []).slice(0, 2).map(c => `<span class="prod-cat-chip">${esc(c.name)}</span>`).join(' ') || '—'}</td>
          <td class="num prod-price-col">${priceHtml}</td>
          <td data-prod-stock-cell="${p.id}">${stockHtml}</td>
          <td><span class="badge" data-status="${p.status === 'publish' ? 'completed' : 'onhold'}">${esc(pubLabel)}</span></td>
          <td class="num">${fa(p.total_sales || 0)} فروش</td>
          <td class="col-actions">
            <button type="button" class="dots" data-product-open="${p.id}" aria-label="جزئیات محصول">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
            </button>
          </td>
        </tr>${subRowHtml}`;
    }).join('');
  }

  let pdAbortCtrl;
  let activeProduct;

  async function openProductModal(id, p = state.products.find(x => +x.id === +id)) {
    const drawer = $('#productDrawer');
    if (!p || !drawer) return;
    pdAbortCtrl?.abort();
    const controller = pdAbortCtrl = new AbortController();
    activeProduct = p;
    const isVar = p.type === 'variable';
    let vars = isVar ? (p.variations || []) : [];
    const available = vars.filter(v => v.stockStatus !== 'outofstock');
    const canOrder = p.status === 'publish' && (isVar ? available.length > 0 : p.type === 'simple' && p.stockStatus !== 'outofstock');
    const field = (label, name, value, attrs = '') => `<label>${label}<input class="rh-ctl-input" name="${name}" value="${esc(value ?? '')}" ${attrs}></label>`;
    const select = (label, name, value, choices, disabled = false) => `<label>${label}<div class="select"><select name="${name}" ${disabled ? 'disabled' : ''}>${Object.entries(choices).map(([key, text]) => `<option value="${key}" ${key === value ? 'selected' : ''}>${text}</option>`).join('')}</select><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></div></label>`;
    const prices = 'type="number" min="0" step="any"' + (isVar ? ' disabled' : '');
    drawer.innerHTML = `
      <div class="d-head">
        <div><div class="t1" id="productDrawerTitle">${esc(p.name || 'محصول')}</div>
        <div class="t2 num">${p.sku ? 'SKU: ' + esc(p.sku) : '#' + faId(p.id)}</div></div>
        <button type="button" class="circle" data-close-product aria-label="بستن">×</button>
      </div>
      <div class="d-body">
        <section class="pd-hero">
          ${p.img ? `<img src="${esc(p.img)}" alt="">` : ''}
          <div>
            ${isVar ? '<span class="badge" data-status="processing">محصول متغیر</span>' : ''}
            <b class="num">${isVar && p.maxPrice > p.minPrice ? `${money(p.minPrice)} تا ${money(p.maxPrice)}` : money(p.price)}</b>
            ${p.viewUrl ? `<a href="${esc(p.viewUrl)}" target="_blank" rel="noopener">مشاهده در سایت ↗</a>` : ''}
          </div>
        </section>
        <section class="d-sec">
          <div class="d-label">فروش ۳۰ روز اخیر</div>
          <div class="pd-kpi-row">
            <div>درآمد ۳۰ روزه <b class="num" id="pdRevenue30d">—</b></div>
            <div>تعداد فروش ۳۰ روزه <b class="num" id="pdUnits30d">—</b></div>
            <div>کل فروش <b class="num">${fa(p.total_sales || 0)}</b></div>
          </div>
          <div id="pdSalesChart"><div class="viz-tip num" aria-hidden="true"></div></div>
        </section>
        <form class="pd-quick-form" id="pdQuickForm">
          ${field('نام محصول', 'name', p.name, 'required')}
          ${field('کد محصول (SKU)', 'sku', p.sku)}
          ${field('قیمت عادی', 'regular_price', p.regularPrice, prices)}
          ${field('قیمت فروش ویژه', 'sale_price', p.salePrice, prices)}
          ${field('موجودی', 'stock_qty', p.stock, 'type="number" min="0" step="1"' + (isVar ? ' disabled' : ''))}
          ${select('وضعیت انتشار', 'status', p.status, { publish: 'منتشرشده', draft: 'پیش‌نویس', pending: 'در انتظار بررسی', private: 'خصوصی' })}
          ${select('وضعیت انبار', 'stock_status', p.stockStatus, { instock: 'موجود', outofstock: 'ناموجود', onbackorder: 'پیش‌سفارش' }, isVar)}
          <label><input type="checkbox" name="manage_stock" ${p.manageStock ? 'checked' : ''} ${isVar ? 'disabled' : ''}> مدیریت عددی موجودی</label>
        </form>
        ${vars.length ? `<section class="d-sec">
          <div class="d-label" id="pdVarTitle">ویرایش متغیرها (${fa(vars.length)} مورد)</div>
          ${vars.length > 4 ? `<div id="pdVarTools" class="pd-var-tools">
            <input id="pdVarSearch" type="search" placeholder="جست‌وجوی نام یا SKU متغیر" aria-label="جست‌وجوی متغیرها">
            <div id="pdVarBulkBar" class="pd-var-bulk">
              <div class="select">
                <select id="pdVarBulkOp" aria-label="عملیات گروهی متغیرها">
                  <option value="price_set">قیمت ثابت (تومان)</option>
                  <option value="price_add">افزایش مبلغی (+ تومان)</option>
                  <option value="price_sub">کاهش مبلغی (− تومان)</option>
                  <option value="price_pct_up">افزایش درصدی (+ ٪)</option>
                  <option value="price_pct_down">کاهش درصدی (− ٪)</option>
                  <option value="stock_set">تنظیم موجودی</option>
                </select>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
              </div>
              <input id="pdVarBulkValue" type="number" min="0" step="any" placeholder="مقدار…" aria-label="مقدار عملیات">
              <button type="button" class="btn primary" id="pdVarBulkApply">اعمال به ${fa(vars.length)} متغیر فیلترشده</button>
            </div>
          </div>` : ''}
          <div id="pdVarCards" class="pd-vars-scroll"><div class="var-sub-grid"></div></div>
          <button type="button" class="btn pd-var-more" id="pdVarMoreBtn" hidden></button>
        </section>` : ''}
        <section class="d-sec">
          <div class="d-label">سفارش‌های اخیر</div>
          <div id="pdRecentOrders" class="pd-orders-list" aria-live="polite" aria-busy="true">
            <div class="rh-skel pill" aria-hidden="true"></div><div class="muted">در حال دریافت سفارش‌ها…</div>
          </div>
        </section>
        ${isVar && canOrder && canCap('rh_view_orders') ? `<label class="pd-order-var">متغیر سفارش سریع <div class="select"><select id="pdOrderVariation"><option value="">انتخاب متغیر…</option>${available.map(v => `<option value="${v.id}">${esc(v.label || '#' + v.id)}</option>`).join('')}</select><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></div></label>` : ''}
      </div>
      <div class="d-foot pd-foot">
        <button type="submit" form="pdQuickForm" class="btn primary pd-foot-save">ذخیره تغییرات</button>
        <div class="pd-foot-sub">
          ${canCap('rh_view_orders') ? `<button type="button" class="btn" data-pd-add-to-qo ${canOrder ? '' : 'disabled'}>سفارش سریع</button>` : ''}
          <button type="button" class="btn" data-pd-duplicate>تکثیر</button>
          ${p.editUrl ? `<a class="btn" href="${esc(p.editUrl)}" target="_blank" rel="noopener">ووکامرس ↗</a>` : ''}
        </div>
      </div>`;
    drawer.classList.add('drawer-wide', 'open');
    $('#productScrim')?.classList.add('show');
    drawer.querySelector('[data-close-product]').focus();

    let varsShown = 20;
    let variationsLoaded = false;
    const varSearch = $('#pdVarSearch');
    const varCards = $('#pdVarCards .var-sub-grid');
    const varMore = $('#pdVarMoreBtn');
    const varBulkOp = $('#pdVarBulkOp');
    const varBulkValue = $('#pdVarBulkValue');
    const varBulkApply = $('#pdVarBulkApply');
    const filteredVars = () => {
      const query = (varSearch?.value || '').trim().toLocaleLowerCase();
      return vars.filter(v => !query || `${v.label || '#' + v.id} ${v.sku || ''}`.toLocaleLowerCase().includes(query));
    };
    const renderPdVars = (reset = false) => {
      if (!varCards) return;
      if (reset) varsShown = 20;
      const matches = filteredVars();
      varCards.innerHTML = matches.slice(0, varsShown).map(v => productVariationCard(p, v)).join('');
      if (varMore) {
        const remaining = Math.max(0, matches.length - varsShown);
        varMore.hidden = !remaining;
        varMore.textContent = `نمایش ۲۰ متغیر بعدی (باقی‌مانده: ${fa(remaining)})`;
      }
      if (varBulkApply) {
        varBulkApply.textContent = `اعمال به ${fa(matches.length)} متغیر فیلترشده`;
        varBulkApply.disabled = !variationsLoaded || !matches.length;
      }
    };
    varSearch?.addEventListener('input', () => renderPdVars(true));
    varMore?.addEventListener('click', () => { varsShown += 20; renderPdVars(); });
    const syncVarBulkVal = () => {
      if (!varBulkOp || !varBulkValue) return;
      const op = varBulkOp.value;
      varBulkValue.min = '0';
      if (op === 'price_pct_down') varBulkValue.max = '100';
      else varBulkValue.removeAttribute('max');
      const ph = {
        price_set: 'مثلاً 40000',
        price_add: 'مثلاً 40000',
        price_sub: 'مثلاً 40000',
        price_pct_up: 'مثلاً 40',
        price_pct_down: 'مثلاً 40',
        stock_set: 'تعداد'
      };
      varBulkValue.placeholder = ph[op] || 'مقدار…';
    };
    varBulkOp?.addEventListener('change', syncVarBulkVal);
    syncVarBulkVal();
    varBulkApply?.addEventListener('click', async () => {
      const matches = filteredVars();
      if (!matches.length || !varBulkValue?.reportValidity() || varBulkValue.value === '') return toast('مقدار عملیات را وارد کنید');
      varBulkApply.disabled = true;
      try {
        const result = await api('rasadkhaneh_bulk_variations', {
          product_id: p.id, variation_ids: matches.map(v => v.id), op: varBulkOp.value, value: varBulkValue.value
        });
        if (controller.signal.aborted) return;
        vars = result.variations || vars;
        p.variations = vars;
        renderPdVars(true);
        toast(`${fa(result.updated || 0)} متغیر به‌روز شد`);
        await loadProducts(true);
      } catch (err) {
        toast(err.message || 'خطا در ویرایش گروهی متغیرها');
      } finally {
        if (!controller.signal.aborted) renderPdVars();
      }
    });
    renderPdVars();

    const form = $('#pdQuickForm');
    const values = () => {
      const fields = Object.fromEntries(new FormData(form));
      const manage = form.elements.manage_stock;
      if (!manage.disabled) fields.manage_stock = manage.checked ? '1' : '0';
      return fields;
    };
    const initial = values();
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const fields = Object.fromEntries(Object.entries(values()).filter(([key, value]) => value !== initial[key]));
      if (!Object.keys(fields).length) return;
      if (fields.stock_qty === '' || fields.regular_price === '') return toast('قیمت عادی و موجودی نمی‌توانند خالی باشند');
      form.inert = true;
      try {
        const saved = await updateProduct({ ...fields, product_id: p.id }, drawer.querySelector('[form="pdQuickForm"]'));
        if (saved && !controller.signal.aborted) closeProductModal();
      } finally {
        form.inert = false;
      }
    });

    const recent = $('#pdRecentOrders');
    try {
      const detail = await api('rasadkhaneh_get_product_detail', { product_id: id }, { signal: controller.signal });
      if (controller.signal.aborted) return;
      if (Array.isArray(detail.variations)) {
        vars = p.variations = detail.variations;
        variationsLoaded = true;
        const varTitle = $('#pdVarTitle');
        if (varTitle) varTitle.textContent = `ویرایش متغیرها (${fa(vars.length)} مورد)`;
        renderPdVars(true);
        const orderSelect = $('#pdOrderVariation');
        if (orderSelect) orderSelect.replaceChildren(new Option('انتخاب متغیر…', ''), ...vars.filter(v => v.stockStatus !== 'outofstock').map(v => new Option(v.label || `#${v.id}`, v.id)));
      }
      $('#pdRevenue30d').textContent = money(detail.revenue30d || 0);
      $('#pdUnits30d').textContent = fa(detail.units30d || 0);
      const series = (detail.series || []).map(s => ({ t: s.label, v: s.units }));
      drawBarChart($('#pdSalesChart'), series, { height: 64, label: 'روند تعداد فروش در ۳۰ روز اخیر' });
      if (series.length) $('#pdSalesChart').insertAdjacentHTML('afterend', `<details><summary>داده‌های نمودار تعداد فروش</summary><table><thead><tr><th scope="col">شروع بازه</th><th scope="col">تعداد</th></tr></thead><tbody>${series.map(s => `<tr><td>${esc(s.t)}</td><td class="num">${fa(s.v)}</td></tr>`).join('')}</tbody></table></details>`);
      recent.innerHTML = (detail.recentOrders || []).map(o => `<button type="button" data-pd-order-id="${o.id}">
        <b class="num">#${faId(o.number || o.id)}</b><span>${esc(o.customerName)}</span>
        <span class="odt">${esc(o.date)} · ${fa(o.qty)} عدد</span><span>${esc(o.statusLabel)}</span>
        <span class="oamt num">${money(o.total)}</span></button>`).join('') || '<div class="muted">سفارش اخیری یافت نشد.</div>';
    } catch (e) {
      if (!controller.signal.aborted && e.name !== 'AbortError') recent.textContent = e.message || 'خطا در دریافت جزئیات فروش';
    } finally {
      recent.removeAttribute('aria-busy');
    }
  }

  function closeProductModal() {
    pdAbortCtrl?.abort();
    activeProduct = null;
    $('#productDrawer')?.classList.remove('open');
    $('#productScrim')?.classList.remove('show');
  }

  let prodSearchTimer;
  $('#productSearch')?.addEventListener('input', e => {
    clearTimeout(prodSearchTimer);
    prodSearchTimer = setTimeout(() => {
      state.productQuery = e.target.value.trim();
      state.productsPage = 1;
      loadProducts();
    }, 350);
  });
  $('#refreshProductsBtn')?.addEventListener('click', async () => {
    if (await loadProducts(true)) toast('لیست محصولات به‌روز شد');
  });
  $('#exportProductsCsvBtn')?.addEventListener('click', async e => {
    const btn = e.currentTarget;
    btn.disabled = true;
    try {
      const data = await api('rasadkhaneh_export_products_csv', {
        search: state.productQuery,
        segment: state.productsSegment,
        category: state.productsCategory
      });
      downloadCsv(data.csv, data.filename || 'products.csv');
      toast('فایل CSV محصولات آماده شد');
    } catch (err) {
      toast(err.message || 'خطا در خروجی CSV محصولات');
    } finally {
      btn.disabled = false;
    }
  });
  function filterProducts(key, value) {
    state[key] = value;
    state.productsPage = 1;
    renderProductSegments();
    loadProducts();
  }
  $$('#productSegmentTabs [data-prod-seg], #productsKpis [data-prod-kpi-seg]').forEach(btn => {
    btn.addEventListener('click', () => filterProducts('productsSegment', btn.dataset.prodSeg || btn.dataset.prodKpiSeg));
    if (btn.dataset.prodKpiSeg) btn.addEventListener('keydown', e => {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      e.preventDefault();
      btn.click();
    });
  });
  $('#productCatFilter')?.addEventListener('change', e => filterProducts('productsCategory', e.target.value));
  $('#productSortBy')?.addEventListener('change', e => filterProducts('productsSort', e.target.value));
  $('#prodCheckAll')?.addEventListener('change', e => {
    for (const p of state.products) {
      if (e.target.checked) state.selectedProducts.add(+p.id);
      else state.selectedProducts.delete(+p.id);
    }
    syncProdBulkBar();
  });
  $('#prodBulkClearBtn')?.addEventListener('click', () => {
    state.selectedProducts.clear();
    syncProdBulkBar();
  });
  const prodBulkOp = $('#prodBulkOpSelect');
  const prodBulkVal = $('#prodBulkValInput');
  function syncProdBulkValue() {
    if (!prodBulkOp || !prodBulkVal) return;
    const op = prodBulkOp.value;
    const valueless = op === 'clear_sale' || op.startsWith('status_') || op === 'stock_instock' || op === 'stock_outofstock';
    prodBulkVal.hidden = prodBulkVal.disabled = valueless;
    if (!valueless) {
      prodBulkVal.min = '0';
      if (op === 'price_pct_down' || op === 'sale_pct_off') prodBulkVal.max = '100';
      else prodBulkVal.removeAttribute('max');
      const ph = {
        price_set: `قیمت ثابت (${CURRENCY}) مثلاً 40000`,
        price_add: `مبلغ افزایش (${CURRENCY}) مثلاً 40000`,
        price_sub: `مبلغ کاهش (${CURRENCY}) مثلاً 40000`,
        price_pct_up: 'درصد افزایش مثلاً 40',
        price_pct_down: 'درصد کاهش مثلاً 40',
        sale_pct_off: 'درصد تخفیف مثلاً 20',
        stock_set: 'تعداد موجودی مثلاً 10'
      };
      prodBulkVal.placeholder = ph[op] || 'مقدار…';
    }
  }
  prodBulkOp?.addEventListener('change', syncProdBulkValue);
  syncProdBulkValue();
  $('#prodBulkApplyBtn')?.addEventListener('click', async e => {
    const btn = e.currentTarget;
    if (btn.disabled || !prodBulkOp || !prodBulkVal || !state.selectedProducts.size) return;
    const rawVal = prodBulkVal.disabled ? undefined : enDigits(prodBulkVal.value).trim();
    if (!prodBulkVal.disabled && (rawVal === '' || isNaN(Number(rawVal)) || Number(rawVal) < 0)) {
      toast('مقدار معتبر وارد کنید');
      prodBulkVal.focus();
      return;
    }
    if ((prodBulkOp.value === 'price_pct_down' || prodBulkOp.value === 'sale_pct_off') && Number(rawVal) > 100) {
      toast('درصد کاهش نمی‌تواند بیشتر از ۱۰۰ باشد');
      prodBulkVal.focus();
      return;
    }
    btn.disabled = true;
    try {
      const data = await api('rasadkhaneh_bulk_products', {
        ids: [...state.selectedProducts],
        bulk_op: prodBulkOp.value,
        value: rawVal
      });
      state.selectedProducts.clear();
      syncProdBulkBar();
      toast(`${fa(data.updated)} محصول به‌روز شد`);
      await loadProducts(true);
    } catch (err) {
      toast(err.message || 'خطا در عملیات گروهی محصولات');
    } finally {
      btn.disabled = false;
    }
  });
  $('#productsBody')?.addEventListener('change', e => {
    const box = e.target.closest('[data-prod-check]');
    if (!box) return;
    if (box.checked) state.selectedProducts.add(+box.dataset.prodCheck);
    else state.selectedProducts.delete(+box.dataset.prodCheck);
    syncProdBulkBar();
  });
  $('#newProductBtn')?.addEventListener('click', () => {
    window.open(SB.newProductUrl || ((SB.adminUrl || '/wp-admin/') + 'post-new.php?post_type=product'), '_blank');
  });
  $('#productsPages')?.addEventListener('click', e => {
    const b = e.target.closest('[data-page]');
    if (!b || b.disabled) return;
    state.productsPage = +b.dataset.page;
    loadProducts();
  });
  const pendingProdEdits = new Set();
  const pendingStockTimers = new Map();
  const committedStockOrigin = new Map();

  function refreshProductStockRowUi(p) {
    const cell = $(`#productsBody td[data-prod-stock-cell="${p.id}"]`);
    if (cell) cell.innerHTML = renderProductStockCell(p);
  }

  function applyOptimisticStock(p, qty) {
    const cleanQty = Math.max(0, Math.round(Number(qty) || 0));
    p.stock = cleanQty;
    p.stockStatus = cleanQty > 0 ? 'instock' : 'outofstock';
    p.isLowStock = cleanQty > 0 && cleanQty <= 5;
    refreshProductStockRowUi(p);
  }

  async function commitInlineStock(p, targetQty) {
    const id = +p.id;
    const prevQty = committedStockOrigin.has(id) ? committedStockOrigin.get(id) : Number(p.stock);
    try {
      const data = await api('rasadkhaneh_quick_update_product', {
        product_id: id,
        stock_qty: targetQty,
        manage_stock: 1
      });
      committedStockOrigin.delete(id);
      if (!pendingStockTimers.has(id)) {
        Object.assign(p, data);
        if (!p.manageStock) p.stock = null;
        p.isLowStock = p.stockStatus !== 'outofstock' && p.stock > 0 && p.stock <= 5;
        refreshProductStockRowUi(p);
      }
      toast(`موجودی «${p.name}» روی ${fa(targetQty)} ثبت شد ✓`);
    } catch (err) {
      if (!pendingStockTimers.has(id)) {
        committedStockOrigin.delete(id);
        applyOptimisticStock(p, prevQty);
      }
      toast(err.message || 'خطا در به‌روزرسانی موجودی');
    }
  }

  function scheduleDebouncedStockSave(p) {
    const id = +p.id;
    if (!committedStockOrigin.has(id)) {
      committedStockOrigin.set(id, Number(p.stock));
    }
    const existing = pendingStockTimers.get(id);
    if (existing) clearTimeout(existing);
    const tid = setTimeout(() => {
      pendingStockTimers.delete(id);
      refreshProductStockRowUi(p);
      commitInlineStock(p, Number(p.stock) || 0);
    }, 3000);
    pendingStockTimers.set(id, tid);
  }

  async function updateProduct(payload, btn) {
    const id = +payload.product_id;
    if (pendingProdEdits.has(id)) return;
    pendingProdEdits.add(id);
    if (btn) btn.disabled = true;
    try {
      const data = await api('rasadkhaneh_quick_update_product', payload);
      const row = !payload.variation_id && state.products.find(p => +p.id === id);
      if (row) {
        row.name = payload.name ?? row.name;
        row.sku = payload.sku ?? row.sku;
        row.status = data.status;
        if (row.type !== 'variable') {
          Object.assign(row, data);
          if (!row.manageStock) row.stock = null;
          row.isLowStock = row.stockStatus !== 'outofstock' && row.stock > 0 && row.stock <= 5;
          row.discountPct = row.regularPrice > row.price ? Math.round(100 * (row.regularPrice - row.price) / row.regularPrice) : 0;
        }
        renderProducts();
      }
      toast('تغییرات ذخیره شد');
      await loadProducts(true);
      return data;
    } catch (e) {
      toast(e.message || 'خطا در ذخیره محصول');
    } finally {
      pendingProdEdits.delete(id);
      if (btn) btn.disabled = false;
    }
  }

  async function saveProductVariation(btn) {
    const card = btn.closest('.var-sub-card');
    const price = card.querySelector('[data-var-price]');
    const stock = card.querySelector('[data-var-stock]');
    const payload = { product_id: btn.dataset.parentId, variation_id: btn.dataset.varQuickSave };
    if (!price.reportValidity() || !stock.reportValidity()) return;
    if (price.value !== price.defaultValue) {
      if (!price.value) return toast('قیمت عادی را وارد کنید');
      payload.regular_price = price.value;
    }
    if (stock.value !== stock.defaultValue) {
      if (!stock.value) return toast('موجودی را وارد کنید');
      payload.stock_qty = stock.value;
      payload.manage_stock = 1;
    }
    if (Object.keys(payload).length === 2) return;
    const saved = await updateProduct(payload, btn);
    if (!saved) return;
    const v = +activeProduct?.id === +payload.product_id && activeProduct.variations?.find(v => +v.id === +payload.variation_id);
    if (v) Object.assign(v, saved);
    if (payload.regular_price !== undefined) price.defaultValue = String(saved.regularPrice);
    if (payload.stock_qty !== undefined) stock.defaultValue = String(saved.stock);
  }

  $('#productsBody')?.addEventListener('click', e => {
    const allVars = e.target.closest('[data-view-all-vars]');
    if (allVars) {
      e.preventDefault();
      e.stopPropagation();
      return openProductModal(allVars.dataset.viewAllVars).then(() => $('#pdVarSearch')?.focus());
    }
    const copy = e.target.closest('[data-prod-copy]');
    if (copy) {
      e.stopPropagation();
      return copyToClipboard(copy.dataset.prodCopy, copy, 'SKU');
    }
    const variation = e.target.closest('[data-var-quick-save]');
    if (variation) {
      e.stopPropagation();
      return saveProductVariation(variation);
    }
    const stockEdit = e.target.closest('[data-prod-stock-edit]');
    if (stockEdit) {
      e.stopPropagation();
      const pid = +stockEdit.dataset.prodStockEdit;
      const p = state.products.find(x => +x.id === pid);
      if (!p || !p.manageStock) return;
      const ctrl = stockEdit.closest('.prod-stock-ctrl');
      if (!ctrl || ctrl.querySelector('.prod-stock-inline-inp')) return;

      const startQty = Math.max(0, Number(p.stock) || 0);
      const inp = document.createElement('input');
      inp.type = 'number';
      inp.min = '0';
      inp.step = '1';
      inp.className = 'prod-stock-inline-inp';
      inp.value = String(startQty);
      inp.setAttribute('aria-label', 'مقدار جدید موجودی');
      stockEdit.replaceWith(inp);
      inp.focus();
      inp.select();

      let closed = false;
      const finish = (save) => {
        if (closed) return;
        closed = true;
        if (!save) {
          refreshProductStockRowUi(p);
          return;
        }
        const raw = enDigits(inp.value).trim();
        const parsed = raw === '' ? NaN : Math.max(0, Math.round(Number(raw)));
        if (Number.isNaN(parsed)) {
          toast('عدد موجودی معتبر نیست');
          refreshProductStockRowUi(p);
          return;
        }
        const existingTimer = pendingStockTimers.get(pid);
        if (existingTimer) {
          clearTimeout(existingTimer);
          pendingStockTimers.delete(pid);
        }
        if (parsed === startQty && !committedStockOrigin.has(pid)) {
          refreshProductStockRowUi(p);
          return;
        }
        if (!committedStockOrigin.has(pid)) committedStockOrigin.set(pid, startQty);
        applyOptimisticStock(p, parsed);
        commitInlineStock(p, parsed);
      };

      inp.addEventListener('click', ev => ev.stopPropagation());
      inp.addEventListener('keydown', ev => {
        if (ev.key === 'Enter') { ev.preventDefault(); finish(true); }
        else if (ev.key === 'Escape') { ev.preventDefault(); finish(false); }
      });
      inp.addEventListener('blur', () => finish(true));
      return;
    }
    const step = e.target.closest('[data-prod-stock-step]');
    if (step) {
      e.stopPropagation();
      const pid = +step.closest('tr').dataset.productId;
      const p = state.products.find(x => +x.id === pid);
      if (!step.disabled && p?.manageStock) {
        if (!committedStockOrigin.has(pid)) committedStockOrigin.set(pid, Math.max(0, Number(p.stock) || 0));
        const newQty = Math.max(0, (Number(p.stock) || 0) + Number(step.dataset.prodStockStep));
        scheduleDebouncedStockSave(p);
        applyOptimisticStock(p, newQty);
      }
      return;
    }
    if (e.target.closest('.col-check, input, label')) return;
    const varBtn = e.target.closest('[data-toggle-vars]');
    if (varBtn) {
      e.preventDefault();
      e.stopPropagation();
      const pid = +varBtn.dataset.toggleVars;
      if (state.expandedVarProducts.has(pid)) state.expandedVarProducts.delete(pid);
      else state.expandedVarProducts.add(pid);
      renderProducts();
      return;
    }
    const row = e.target.closest('tr[data-product-id]');
    if (row) openProductModal(row.dataset.productId);
  });
  $('#productScrim')?.addEventListener('click', closeProductModal);
  $('#productDrawer')?.addEventListener('click', async e => {
    if (e.target.closest('[data-close-product]')) return closeProductModal();
    const variation = e.target.closest('[data-var-quick-save]');
    if (variation) {
      e.stopPropagation();
      return saveProductVariation(variation);
    }
    const order = e.target.closest('[data-pd-order-id]');
    if (order) {
      closeProductModal();
      return openOrder(+order.dataset.pdOrderId);
    }
    const p = activeProduct;
    if (!p || pendingProdEdits.has(+p.id)) return;
    const duplicate = e.target.closest('[data-pd-duplicate]');
    if (duplicate) {
      duplicate.disabled = true;
      try {
        await api('rasadkhaneh_duplicate_product', { product_id: p.id });
        toast('نسخهٔ پیش‌نویس محصول ایجاد شد');
        await loadProducts(true);
      } catch (err) {
        toast(err.message || 'خطا در تکثیر محصول');
      } finally {
        duplicate.disabled = false;
      }
      return;
    }
    if (e.target.closest('[data-pd-add-to-qo]')) {
      const item = p.type === 'variable' ? p.variations.find(v => +v.id === +$('#pdOrderVariation')?.value) : p;
      if (!item) return toast('ابتدا متغیر محصول را انتخاب کنید');
      if (item.stockStatus === 'outofstock') return toast('محصول ناموجود است');
      const existing = state.qoCart.find(x => +x.product_id === +item.id);
      if (existing) existing.qty++;
      else state.qoCart.push({ product_id: +item.id, name: item === p ? p.name : `${p.name} (${item.label || '#' + item.id})`, price: Number(item.price) || 0, qty: 1 });
      closeProductModal();
      openQuickOrderDrawer();
    }
  });

  /* ================= Comprehensive Reports Section ================= */
  const REPORT_CACHE_TTL = 3 * 60 * 1000;
  const REP_PALETTE = ['var(--c-emerald)', 'var(--c-indigo)', 'var(--c-amber)', 'var(--c-rose)', 'var(--accent)', 'var(--muted-2)'];
  const faCompact = new Intl.NumberFormat('fa-IR', { notation: 'compact', maximumFractionDigits: 1 });
  const faPct = p => {
    const n = Number(p) || 0;
    return new Intl.NumberFormat('fa-IR', { maximumFractionDigits: n > 0 && n < 10 ? 1 : 0 }).format(n) + '٪';
  };
  let reportsAbortCtrl = null;

  const setReportCardsLoading = (on, label) => {
    setCardLoading('#repMainChartCard', on, label);
    $$('#section-reports .rep-card.rh-loadable').forEach(c => c.classList.toggle('is-loading', !!on));
  };

  async function loadReports(days = 30, force = false) {
    state.reportDays = days;
    $$('#reportRangeTabs [data-rep-days]').forEach(btn => {
      btn.setAttribute('aria-selected', String(!state.reportDateFrom && +btn.dataset.repDays === +days));
    });
    const params = { days };
    if (state.reportDateFrom) params.date_from = state.reportDateFrom;
    if (state.reportDateTo) params.date_to = state.reportDateTo;
    const key = [days, state.reportDateFrom, state.reportDateTo].join('|');

    const hit = state.reportCache[key];
    if (!force && hit && Date.now() - hit.t < REPORT_CACHE_TTL) {
      reportsAbortCtrl?.abort();
      reportsAbortCtrl = null;
      setReportCardsLoading(false);
      state.reportData = hit.data;
      renderReports(hit.data);
      return;
    }

    reportsAbortCtrl?.abort();
    const ctrl = reportsAbortCtrl = new AbortController();
    const subEl = $('#repChartSubtitle');
    if (subEl) subEl.textContent = 'در حال دریافت داده‌های تحلیلی…';
    setReportCardsLoading(true, 'در حال تحلیل گزارش فروش…');
    try {
      if (force) params.force = true;
      const r = await api('rasadkhaneh_get_reports', params, { signal: ctrl.signal });
      state.reportCache[key] = { t: Date.now(), data: r };
      state.reportData = r;
      renderReports(r);
    } catch (e) {
      if (e.name === 'AbortError') return;
      console.error(e);
      if (subEl) subEl.textContent = 'خطا در بارگذاری گزارش‌ها';
      toast(e.message || 'خطا در دریافت گزارش‌ها');
    } finally {
      if (reportsAbortCtrl === ctrl) {
        reportsAbortCtrl = null;
        setReportCardsLoading(false);
      }
    }
  }

  function renderProgressList(hostSelector, rows, opts) {
    const host = $(hostSelector);
    if (!host) return;
    if (!rows || !rows.length) {
      host.innerHTML = `<div class="muted" style="padding:14px 0">${esc(opts.emptyText || 'داده‌ای در این بازه ثبت نشده است.')}</div>`;
      return;
    }
    const maxVal = Math.max(1, ...rows.map(r => Number(opts.getValue(r)) || 0));
    host.innerHTML = rows.map((r, i) => {
      const val = Number(opts.getValue(r)) || 0;
      const pct = Math.max(3, Math.round((val / maxVal) * 100));
      const color = typeof opts.color === 'function' ? opts.color(r, i) : opts.color;
      const rank = opts.rank ? `<span class="rep-rank${i < 3 ? ` rep-rank-${i + 1}` : ''} num">${fa(i + 1)}</span>` : '';
      const rowAttrs = opts.getRowAttrs ? ` ${opts.getRowAttrs(r)} role="button" tabindex="0"` : '';
      return `
        <div class="rep-row${opts.getRowAttrs ? ' is-clickable' : ''}" ${opts.attrs ? opts.attrs(r) : ''}${rowAttrs}>
          <div class="rep-row-top">
            <span class="rep-row-title">${rank}${opts.renderTitle(r)}</span>
            <span class="rep-row-meta num">${opts.renderMeta(r)}</span>
          </div>
          <div class="rep-bar-track">
            <div class="rep-bar-fill" style="width:${pct}%;${color ? `background:${color}` : ''}"></div>
          </div>
        </div>`;
    }).join('');
  }

  function renderDonutChart(el, items, opts = {}) {
    if (!el) return;
    const total = items.reduce((a, d) => a + Math.max(0, Number(d.value) || 0), 0);
    if (!items.length || total <= 0) { el.innerHTML = ''; return; }
    const size = 148, r = 60, C = 2 * Math.PI * r;
    const gap = items.length > 1 ? 2 : 0;
    let offset = 0;
    const segs = items.map((d, i) => {
      const len = (Math.max(0, Number(d.value) || 0) / total) * C;
      const dash = Math.max(0.5, len - gap);
      const s = `<circle class="rep-donut-seg" data-i="${i}" cx="${size / 2}" cy="${size / 2}" r="${r}" stroke="${d.color}"
        stroke-dasharray="${dash.toFixed(2)} ${(C - dash).toFixed(2)}" stroke-dashoffset="${(-offset).toFixed(2)}"><title>${esc(d.label)}</title></circle>`;
      offset += len;
      return s;
    }).join('');
    const centerHtml = (value, label) => `<strong class="num">${value}</strong><span>${esc(label)}</span>`;
    const defValue = opts.centerValue ?? fa(items.length);
    const defLabel = opts.centerLabel ?? '';
    el.innerHTML = `
      <svg viewBox="0 0 ${size} ${size}" role="img" aria-label="${esc(opts.label || '')}">
        <circle cx="${size / 2}" cy="${size / 2}" r="${r}" fill="none" stroke="var(--surface-3)" stroke-width="18"/>
        ${segs}
      </svg>
      <div class="rep-donut-center">${centerHtml(defValue, defLabel)}</div>`;
    const center = el.querySelector('.rep-donut-center');
    el.querySelectorAll('.rep-donut-seg').forEach(seg => {
      seg.addEventListener('pointerenter', () => {
        const d = items[+seg.dataset.i];
        center.innerHTML = centerHtml(faPct((d.value / total) * 100), d.label);
      });
    });
    el.onpointerleave = () => { center.innerHTML = centerHtml(defValue, defLabel); };
  }

  function compactMoneyRep(n) {
    const v = Number(n) || 0;
    if (v >= 1e9) return new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 1 }).format(v / 1e9) + ' میلیارد';
    if (v >= 1e6) return new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 1 }).format(v / 1e6) + ' میلیون';
    if (v >= 1e3) return fa(Math.round(v / 1e3)) + ' هزار';
    return fa(v);
  }

  function statusColorForRep(slug) {
    const k = slug === 'on-hold' ? 'onhold' : slug;
    if (STATUS[k] && STATUS[k].color) return STATUS[k].color;
    const map = {
      completed: '#10b981',
      processing: '#3b82f6',
      pending: '#f59e0b',
      onhold: '#8b5cf6',
      cancelled: '#ef4444',
      refunded: '#ef4444',
      failed: '#ef4444',
    };
    return map[k] || '#8b5cf6';
  }

  function renderReportsMainSvg(r) {
    const svg = $('#repMainSvg');
    const stage = $('#repMainChart');
    if (!svg || !stage || !r) return;

    const isCount = state.reportMetric === 'count';
    const ctype = state.reportChartType || 'area';
    const pts = (r.chart || []).map(c => ({ d: c.label || '', s: Number(c.sales) || 0, c: Number(c.count) || 0 }));
    if (!pts.length) {
      svg.innerHTML = '';
      return;
    }

    const svgWrap = stage.querySelector('.rep-svg-wrap') || stage;
    const yGutter = $('#repYAxisGutter');
    const W = Math.max(360, svgWrap.clientWidth || (stage.clientWidth - 120) || 640);
    const H = 248;
    const padL = 16, padR = 12, padT = 18, padB = 28;
    const plotW = W - padL - padR;
    const plotH = H - padT - padB;

    const vals = pts.map(p => isCount ? p.c : p.s);
    const maxV = Math.max(...vals, 1) * 1.15;
    const avgV = vals.reduce((a, b) => a + b, 0) / Math.max(vals.length, 1);
    const peakIdx = vals.indexOf(Math.max(...vals));

    const peakEl = $('#repChartPeakPill');
    if (peakEl) {
      peakEl.innerHTML = pts[peakIdx]
        ? `اوج: <b class="num">${esc(pts[peakIdx].d)} (${isCount ? fa(pts[peakIdx].c) + ' سفارش' : compactMoneyRep(pts[peakIdx].s)})</b>`
        : 'اوج: —';
    }

    const xOf = i => padL + (pts.length > 1 ? (i / (pts.length - 1)) * plotW : plotW / 2);
    const yOf = v => padT + plotH - (v / maxV) * plotH;
    const labelStep = pts.length > 12 ? Math.ceil(pts.length / 8) : 1;

    let html = `
      <defs>
        <linearGradient id="rhRepAreaGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="var(--accent)" stop-opacity="0.34"/>
          <stop offset="100%" stop-color="var(--accent)" stop-opacity="0.01"/>
        </linearGradient>
        <linearGradient id="rhRepBarGrad" x1="0" y1="0" x2="0" y2="1">
          <stop offset="0%" stop-color="var(--accent)" stop-opacity="0.95"/>
          <stop offset="100%" stop-color="var(--accent)" stop-opacity="0.38"/>
        </linearGradient>
      </defs>
    `;

    let yLabelsHtml = '';
    for (let g = 0; g <= 4; g++) {
      const y = padT + (plotH / 4) * g;
      const v = maxV * (1 - g / 4);
      html += `<line class="rep-grid-line" x1="${padL}" y1="${y}" x2="${W - padR}" y2="${y}"/>`;
      const topPct = (y / H) * 100;
      const lblTxt = isCount ? fa(Math.round(v)) : compactMoneyRep(v);
      yLabelsHtml += `<span class="rep-y-lbl num" style="top:${topPct.toFixed(2)}%">${esc(lblTxt)}</span>`;
    }
    if (yGutter) yGutter.innerHTML = yLabelsHtml;

    const avgY = yOf(avgV);
    html += `<line class="rep-avg-line" x1="${padL}" y1="${avgY}" x2="${W - padR}" y2="${avgY}"/>`;

    if (ctype === 'bar' || pts.length === 1) {
      const bw = Math.min(34, Math.max(8, (plotW / pts.length) * 0.56));
      pts.forEach((p, i) => {
        const v = vals[i];
        const x = padL + ((i + 0.5) / pts.length) * plotW - bw / 2;
        const y = yOf(v);
        const h = Math.max(3, padT + plotH - y);
        html += `<rect class="rep-bar" x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${bw.toFixed(1)}" height="${h.toFixed(1)}" data-idx="${i}"/>`;
        if (i % labelStep === 0 || i === pts.length - 1) {
          html += `<text class="rep-axis-lbl num" x="${(x + bw / 2).toFixed(1)}" y="${H - 6}" text-anchor="middle">${esc(p.d)}</text>`;
        }
      });
    } else {
      const coords = pts.map((p, i) => [xOf(i), yOf(vals[i])]);
      let lineD = `M ${coords[0][0].toFixed(1)} ${coords[0][1].toFixed(1)}`;
      for (let i = 1; i < coords.length; i++) {
        const [x0, y0] = coords[i - 1];
        const [x1, y1] = coords[i];
        const cx = (x0 + x1) / 2;
        lineD += ` C ${cx.toFixed(1)} ${y0.toFixed(1)}, ${cx.toFixed(1)} ${y1.toFixed(1)}, ${x1.toFixed(1)} ${y1.toFixed(1)}`;
      }
      const areaD = `${lineD} L ${coords[coords.length - 1][0].toFixed(1)} ${(padT + plotH).toFixed(1)} L ${coords[0][0].toFixed(1)} ${(padT + plotH).toFixed(1)} Z`;
      html += `<path class="rep-area" d="${areaD}"/>`;
      html += `<path class="rep-line" d="${lineD}"/>`;
      html += `<line class="rep-hover-line" id="repHoverLine" x1="0" y1="${padT}" x2="0" y2="${padT + plotH}"/>`;

      coords.forEach(([cx, cy], i) => {
        if (pts.length <= 35) {
          html += `<circle class="rep-dot" cx="${cx.toFixed(1)}" cy="${cy.toFixed(1)}" r="${pts.length > 18 ? 3 : 4}" data-dot="${i}"/>`;
        }
        if (i % labelStep === 0 || i === pts.length - 1) {
          html += `<text class="rep-axis-lbl num" x="${cx.toFixed(1)}" y="${H - 6}" text-anchor="middle">${esc(pts[i].d)}</text>`;
        }
      });
    }

    const segW = plotW / Math.max(pts.length, 1);
    pts.forEach((p, i) => {
      const x = (ctype === 'bar' || pts.length === 1) ? padL + i * segW : Math.max(padL, xOf(i) - segW / 2);
      html += `<rect class="rep-hit" x="${x.toFixed(1)}" y="${padT}" width="${segW.toFixed(1)}" height="${plotH}" data-hit="${i}"/>`;
    });

    svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
    svg.innerHTML = html;

    const tip = $('#repChartTooltip');
    const hLine = $('#repHoverLine');
    svg.querySelectorAll('[data-hit]').forEach(el => {
      el.addEventListener('mouseenter', () => {
        const idx = Number(el.dataset.hit);
        const p = pts[idx];
        if (!p || !tip) return;
        if ($('#repTtDate')) $('#repTtDate').textContent = p.d;
        if ($('#repTtSales')) $('#repTtSales').textContent = money(p.s);
        if ($('#repTtOrders')) $('#repTtOrders').textContent = `${fa(p.c)} سفارش`;
        const px = (ctype === 'bar' || pts.length === 1)
          ? padL + ((idx + 0.5) / pts.length) * plotW
          : xOf(idx);
        if (hLine) {
          hLine.setAttribute('x1', px);
          hLine.setAttribute('x2', px);
          hLine.classList.add('show');
        }
        svg.querySelectorAll('.rep-dot').forEach(dot => {
          dot.classList.toggle('is-hot', Number(dot.dataset.dot) === idx);
        });
        const leftPos = Math.max(12, Math.min((stage.clientWidth || W) - 190, px - 80));
        tip.style.left = `${leftPos}px`;
        tip.classList.add('show');
      });
    });
    stage.onmouseleave = () => {
      if (tip) tip.classList.remove('show');
      if (hLine) hLine.classList.remove('show');
      svg.querySelectorAll('.rep-dot.is-hot').forEach(dot => dot.classList.remove('is-hot'));
    };
  }

  function renderReports(r) {
    if (!r) return;
    const setHtml = (id, html) => { const el = document.getElementById(id); if (el) el.innerHTML = html; };

    setHtml('repGrossSales', shortMoney(r.grossSales || 0));
    setHtml('repNetSalesSub', `خالص: <b class="num" style="color:var(--ink-2)">${money(r.netSales || 0)}</b>`);
    setHtml('repPaidOrders', `${fa(r.paidOrdersCount || 0)} <small>سفارش</small>`);
    setHtml('repSuccessRateSub', `${faPct(r.successRate)} نرخ موفقیت از ${fa(r.allOrdersCount || 0)}`);
    setHtml('repAllOrdersSub', `${fa(r.allOrdersCount || 0)}`);
    setHtml('repAov', shortMoney(r.aov || 0));
    setHtml('repItemsSoldSub', `<b class="num" style="color:var(--ink-2)">${fa(r.itemsSold || 0)}</b> قلم فروخته‌شده`);
    setHtml('repShippingTotal', `${fa(Math.round(Number(r.shippingTotal) || 0))} <small>${esc(CURRENCY)} ارسال</small>`);
    setHtml('repDiscountSub', `تخفیف: <b class="num" style="color:var(--ink-2)">${compactMoneyRep(r.discountTotal || 0)}</b>`);
    setHtml('repRefundSub', (r.refundedTotal || 0) > 0
      ? `استرداد: <b class="num" style="color:var(--danger)">${compactMoneyRep(r.refundedTotal)}</b>`
      : '');

    const prev = r.prev || null;
    [['repGrossDelta', 'grossSales'], ['repPaidDelta', 'paidOrdersCount'], ['repAovDelta', 'aov']].forEach(([id, k]) => {
      const el = document.getElementById(id);
      if (!el) return;
      if (prev) {
        formatPctBadge(el, r[k], prev[k]);
        el.title = 'نسبت به بازه مشابه قبلی';
      } else {
        el.className = 'delta';
        el.innerHTML = '';
      }
    });

    const isCount = state.reportMetric === 'count';
    $$('#repChartMetricTabs [data-rep-metric]').forEach(btn => {
      btn.setAttribute('aria-selected', String(btn.dataset.repMetric === state.reportMetric));
    });
    $$('#repChartTypeTabs [data-rep-ctype]').forEach(btn => {
      btn.setAttribute('aria-selected', String(btn.dataset.repCtype === (state.reportChartType || 'area')));
    });
    $$('#repProdSortTabs [data-rep-psort]').forEach(btn => {
      btn.setAttribute('aria-selected', String(btn.dataset.repPsort === (state.reportProdSort || 'revenue')));
    });

    const days = Math.max(1, Number(r.days) || 1);
    setHtml('repChartAvgPill', isCount
      ? `میانگین روزانه: <b class="num">${fa(Math.round(((r.allOrdersCount || 0) / days) * 10) / 10)} سفارش</b>`
      : `میانگین روزانه: <b class="num">${money(r.dailyAvgSales || 0)}</b>`);

    renderReportsMainSvg(r);

    // Order Statuses: stacked bar + interactive rows
    const byStatus = r.byStatus || [];
    const stTotal = byStatus.reduce((a, x) => a + (Number(x.count) || 0), 0);
    setHtml('repStatusTotalBadge', `مجموع ${fa(stTotal)} سفارش`);
    const stackEl = $('#repStatusStack');
    const stListEl = $('#repStatusList');
    if (stackEl) {
      stackEl.innerHTML = stTotal > 0 ? byStatus.map(x => {
        const pct = ((Number(x.count) || 0) / stTotal) * 100;
        const col = statusColorForRep(x.status);
        return `<div class="st-seg" data-rep-status="${esc(x.status)}" style="width:${pct.toFixed(1)}%;background:${col}" title="${esc(x.label)}: ${fa(x.count)} سفارش (${faPct(pct)})"></div>`;
      }).join('') : '';
    }
    if (stListEl) {
      stListEl.innerHTML = byStatus.length ? byStatus.map(x => {
        const pct = stTotal > 0 ? ((Number(x.count) || 0) / stTotal) * 100 : 0;
        const col = statusColorForRep(x.status);
        return `
          <div class="st-row" data-rep-status="${esc(x.status)}" role="button" tabindex="0">
            <div class="st-name"><span class="st-dot" style="background:${col}"></span><span>${esc(x.label)}</span></div>
            <div class="st-bar-wrap"><div class="st-bar-fill" style="width:${Math.max(2, pct).toFixed(1)}%;background:${col}"></div></div>
            <div class="st-meta num"><b>${fa(x.count)}</b><span class="st-pct">${faPct(pct)}</span></div>
          </div>`;
      }).join('') : `<div class="muted" style="padding:14px 0">سفارشی در این بازه وجود ندارد.</div>`;
    }

    // Payment Gateways: interactive SVG donut + synced rows
    const gateways = r.byGateway || [];
    const gwTotalAmt = gateways.reduce((a, x) => a + (Number(x.total) || 0), 0);
    const gwTotalCnt = gateways.reduce((a, x) => a + (Number(x.count) || 0), 0);
    const gwColors = ['#ff5c7f', '#8b5cf6', '#10b981', '#06b6d4', '#f59e0b', '#3b82f6'];
    const gwSvg = $('#repGatewayDonut');
    const gwList = $('#repGatewayList');

    if (gwSvg) {
      const R = 60, C = 2 * Math.PI * R;
      let offset = 0;
      gwSvg.innerHTML = gwTotalAmt > 0 ? gateways.map((g, i) => {
        const frac = (Number(g.total) || 0) / gwTotalAmt;
        const len = Math.max(3, frac * C - (gateways.length > 1 ? 3 : 0));
        const col = gwColors[i % gwColors.length];
        const arc = `<circle class="gw-arc" cx="80" cy="80" r="${R}" stroke="${col}" stroke-dasharray="${len.toFixed(2)} ${(C - len).toFixed(2)}" stroke-dashoffset="${(-offset).toFixed(2)}" data-rep-gw-idx="${i}"/>`;
        offset += frac * C;
        return arc;
      }).join('') : `<circle cx="80" cy="80" r="${R}" fill="none" stroke="var(--surface-2)" stroke-width="18"/>`;
    }
    if (gwList) {
      gwList.innerHTML = gateways.length ? gateways.map((g, i) => {
        const pct = gwTotalAmt > 0 ? ((Number(g.total) || 0) / gwTotalAmt) * 100 : 0;
        const col = gwColors[i % gwColors.length];
        const drillAttr = g.gateway ? ` data-rep-gateway="${esc(g.gateway)}" role="button" tabindex="0"` : '';
        return `
          <div class="gw-item" data-rep-gw-idx="${i}"${drillAttr}>
            <div class="gw-item-l">
              <span class="st-dot" style="background:${col}"></span>
              <div style="min-width:0">
                <div class="gw-item-name">${esc(g.title)}</div>
                <div class="gw-item-sub num">${fa(g.count)} تراکنش</div>
              </div>
            </div>
            <div class="gw-item-r">
              <div class="gw-item-amt num">${compactMoneyRep(g.total)}</div>
              <div class="gw-item-pct num">${faPct(pct)}</div>
            </div>
          </div>`;
      }).join('') : `<div class="muted" style="padding:14px 0">تراکنش موفقی در این بازه ثبت نشده است.</div>`;
    }

    const setGwCenter = idx => {
      if (idx < 0 || !gateways[idx]) {
        setHtml('repGwCenterLbl', 'کل تراکنش‌ها');
        setHtml('repGwCenterVal', compactMoneyRep(gwTotalAmt));
        setHtml('repGwCenterSub', `${fa(gwTotalCnt)} پرداخت`);
      } else {
        const g = gateways[idx];
        const pct = gwTotalAmt > 0 ? ((Number(g.total) || 0) / gwTotalAmt) * 100 : 0;
        setHtml('repGwCenterLbl', esc(g.title));
        setHtml('repGwCenterVal', compactMoneyRep(g.total));
        setHtml('repGwCenterSub', `${faPct(pct)} (${fa(g.count)})`);
      }
      $$('#section-reports [data-rep-gw-idx]').forEach(el => {
        el.classList.toggle('is-active', Number(el.dataset.repGwIdx) === idx);
      });
    };
    setGwCenter(-1);
    $$('#section-reports [data-rep-gw-idx]').forEach(el => {
      el.addEventListener('mouseenter', () => setGwCenter(Number(el.dataset.repGwIdx)));
      el.addEventListener('mouseleave', () => setGwCenter(-1));
    });

    // Top Products leaderboard (sortable by revenue or qty)
    const prodSort = state.reportProdSort || 'revenue';
    const topProds = (r.topProducts || []).slice().sort((a, b) =>
      prodSort === 'qty' ? (Number(b.qty) || 0) - (Number(a.qty) || 0) : (Number(b.total) || 0) - (Number(a.total) || 0)
    );
    const maxProdVal = Math.max(1, ...topProds.map(x => prodSort === 'qty' ? (Number(x.qty) || 0) : (Number(x.total) || 0)));
    const prodEl = $('#repTopProducts');
    if (prodEl) {
      prodEl.innerHTML = topProds.length ? topProds.map((p, i) => {
        const pct = ((prodSort === 'qty' ? (Number(p.qty) || 0) : (Number(p.total) || 0)) / maxProdVal) * 100;
        const rCls = i === 0 ? 'top-1' : (i === 1 ? 'top-2' : (i === 2 ? 'top-3' : ''));
        return `
          <div class="lb-row" data-rep-product-id="${esc(p.id)}" data-rep-product-name="${esc(p.name)}" role="button" tabindex="0">
            <div class="lb-bg-bar" style="width:${pct.toFixed(1)}%"></div>
            <div class="lb-l">
              <span class="lb-rank num ${rCls}">${fa(i + 1)}</span>
              <div class="lb-info">
                <div class="lb-title">${esc(p.name)}</div>
                <div class="lb-sub">سهم از فروش: ${faPct(p.sharePct)}</div>
              </div>
            </div>
            <div class="lb-r">
              <div class="lb-val num">${money(p.total)}</div>
              <div class="lb-qty num">${fa(p.qty)} عدد فروش</div>
            </div>
          </div>`;
      }).join('') : `<div class="muted" style="padding:14px 0">فروش محصولی در این بازه ثبت نشده است.</div>`;
    }

    // Top Cities leaderboard
    const topCities = r.topCities || [];
    const maxCityOrd = Math.max(1, ...topCities.map(x => Number(x.count) || 0));
    const cityEl = $('#repTopCities');
    if (cityEl) {
      cityEl.innerHTML = topCities.length ? topCities.map((c, i) => {
        const pctBar = ((Number(c.count) || 0) / maxCityOrd) * 100;
        const rCls = i === 0 ? 'top-1' : (i === 1 ? 'top-2' : (i === 2 ? 'top-3' : ''));
        return `
          <div class="lb-row" data-rep-city="${esc(c.city)}" role="button" tabindex="0">
            <div class="lb-bg-bar" style="width:${pctBar.toFixed(1)}%"></div>
            <div class="lb-l">
              <span class="lb-rank num ${rCls}">${fa(i + 1)}</span>
              <div class="lb-info">
                <div class="lb-title">${esc(c.city)}</div>
                <div class="lb-sub">سهم از سفارش‌ها: ${faPct(c.sharePct)}</div>
              </div>
            </div>
            <div class="lb-r">
              <div class="lb-val num">${fa(c.count)} سفارش</div>
              ${c.total ? `<div class="lb-qty num">${compactMoneyRep(c.total)} ${esc(CURRENCY)}</div>` : ''}
            </div>
          </div>`;
      }).join('') : `<div class="muted" style="padding:14px 0">اطلاعات شهری برای سفارش‌ها ثبت نشده است.</div>`;
    }
  }

  $('#repChartTypeTabs')?.addEventListener('click', e => {
    const btn = e.target.closest('[data-rep-ctype]');
    if (!btn || btn.dataset.repCtype === state.reportChartType) return;
    state.reportChartType = btn.dataset.repCtype;
    renderReports(state.reportData);
  });

  $('#repProdSortTabs')?.addEventListener('click', e => {
    const btn = e.target.closest('[data-rep-psort]');
    if (!btn || btn.dataset.repPsort === state.reportProdSort) return;
    state.reportProdSort = btn.dataset.repPsort;
    renderReports(state.reportData);
  });

  $('#repStatusStack')?.addEventListener('click', e => {
    const seg = e.target.closest('[data-rep-status]');
    if (seg) drillToOrders(() => { state.status = seg.dataset.repStatus; });
  });

  window.addEventListener('resize', () => {
    if (state.section === 'reports' && state.reportData) {
      renderReportsMainSvg(state.reportData);
    }
  });

  $('#reportRangeTabs')?.addEventListener('click', e => {
    const btn = e.target.closest('[data-rep-days]');
    if (!btn) return;
    // Presets override any custom range.
    state.reportDateFrom = state.reportDateTo = '';
    ['#repDateFrom', '#repDateTo', '#repDateFromDisplay', '#repDateToDisplay'].forEach(s => { if ($(s)) $(s).value = ''; });
    loadReports(+btn.dataset.repDays);
  });

  $('#repChartMetricTabs')?.addEventListener('click', e => {
    const btn = e.target.closest('[data-rep-metric]');
    if (!btn || btn.dataset.repMetric === state.reportMetric) return;
    state.reportMetric = btn.dataset.repMetric;
    renderReports(state.reportData); // also syncs aria-selected
  });

  [['#repDateFromDisplay', '#repDateFrom'], ['#repDateToDisplay', '#repDateTo']].forEach(([disp, iso]) => {
    $(disp)?.addEventListener('click', e => {
      e.stopPropagation();
      openJalaliPicker($(disp), $(iso));
    });
  });

  $('#repApplyCustomRangeBtn')?.addEventListener('click', () => {
    const from = $('#repDateFrom')?.value || '';
    const to = $('#repDateTo')?.value || '';
    if (!from && !to) { toast('ابتدا بازه تاریخ را انتخاب کنید'); return; }
    if (from && to && from > to) { toast('تاریخ شروع نباید بعد از تاریخ پایان باشد'); return; }
    state.reportDateFrom = from;
    state.reportDateTo = to;
    loadReports('custom', true);
  });

  $('#repRefreshBtn')?.addEventListener('click', () => loadReports(state.reportDays, true));

  // Drill-down from report lists into the orders table, scoped to the report's date range.
  function drillToOrders(apply) {
    const r = state.reportData || {};
    state.filters.dateFrom = r.dateFrom || state.reportDateFrom || '';
    state.filters.dateTo = r.dateTo || state.reportDateTo || '';
    apply();
    const f = state.filters;
    [['#fltDateFrom', f.dateFrom], ['#fltDateTo', f.dateTo], ['#fltPayment', f.paymentMethod], ['#fltCity', f.cityFilter]]
      .forEach(([s, v]) => { if ($(s)) $(s).value = v; });
    if ($('#fltDateFromDisplay')) $('#fltDateFromDisplay').value = f.dateFrom ? isoToJalaliDisplay(f.dateFrom) : '';
    if ($('#fltDateToDisplay')) $('#fltDateToDisplay').value = f.dateTo ? isoToJalaliDisplay(f.dateTo) : '';
    state.quickDate = '';
    $$('#quickDateBar [data-qdate]').forEach(b => b.classList.remove('active'));
    state.page = 1;
    state.selected.clear();
    updateFilterIndicator();
    switchSection('orders');
    renderChips();
    fetchOrders();
  }

  async function openProductByName(id, name) {
    let p = state.products.find(x => +x.id === +id);
    if (!p) {
      try {
        const d = await api('rasadkhaneh_get_products', { search: name || String(id), page: 1, per_page: 20 });
        p = (d.rows || []).find(x => +x.id === +id);
        if (!p && name) {
          const d2 = await api('rasadkhaneh_get_products', { search: String(id), page: 1, per_page: 20 });
          p = (d2.rows || []).find(x => +x.id === +id);
        }
      } catch (e) { console.error(e); }
    }
    if (p) openProductModal(id, p);
    else toast('اطلاعات این محصول یافت نشد', 'error');
  }

  async function openProductInRasadkhaneh(id, name) {
    if (!canCap('rh_manage_products')) return;
    switchSection('products');
    await openProductByName(id, name);
  }

  document.addEventListener('click', e => {
    const odProd = e.target.closest('[data-od-open-prod]');
    if (odProd) {
      e.preventDefault();
      const pid = Number(odProd.dataset.odOpenProd) || 0;
      const pname = odProd.dataset.odOpenName || '';
      if (pid) openProductInRasadkhaneh(pid, pname);
    }
  });

  const REP_DRILLS = {
    '#repStatusList': ['[data-rep-status]', el => drillToOrders(() => { state.status = el.dataset.repStatus; })],
    '#repGatewayList': ['[data-rep-gateway]', el => drillToOrders(() => { state.filters.paymentMethod = el.dataset.repGateway; })],
    '#repTopCities': ['[data-rep-city]', el => drillToOrders(() => { state.filters.cityFilter = el.dataset.repCity; })],
    '#repTopProducts': ['[data-rep-product-id]', el => openProductByName(el.dataset.repProductId, el.dataset.repProductName || '')]
  };
  Object.entries(REP_DRILLS).forEach(([host, [sel, run]]) => {
    const handler = e => {
      if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
      const el = e.target.closest(sel);
      if (!el) return;
      e.preventDefault();
      run(el);
    };
    $(host)?.addEventListener('click', handler);
    $(host)?.addEventListener('keydown', handler);
  });

  $('#repExportCsvBtn')?.addEventListener('click', async e => {
    const btn = e.currentTarget;
    btn.disabled = true;
    try {
      const data = await api('rasadkhaneh_export_report_csv', {
        days: state.reportDays,
        date_from: state.reportDateFrom,
        date_to: state.reportDateTo
      });
      const bin = atob(data.csv);
      const bytes = new Uint8Array(bin.length);
      for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
      const url = URL.createObjectURL(new Blob([bytes], { type: 'text/csv;charset=utf-8' }));
      const a = document.createElement('a');
      a.href = url;
      a.download = data.filename || 'rasadkhaneh-report.csv';
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    } catch (err) {
      console.error(err);
      toast(err.message || 'خطا در خروجی CSV گزارش');
    } finally {
      btn.disabled = false;
    }
  });

  /* ================= Events, Filters, Quick Dates, Dropdowns ================= */
  $('#chips')?.addEventListener('click', e => {
    const t = e.target.closest('[data-tab]');
    if (!t) return;
    state.status = t.dataset.tab;
    state.page = 1;
    state.selected.clear();
    renderChips();
    fetchOrders('در حال فیلتر وضعیت…');
  });

  // Quick Date Range Presets
  $('#quickDateBar')?.addEventListener('click', e => {
    const btn = e.target.closest('[data-qdate]');
    if (!btn) return;
    const mode = btn.dataset.qdate;
    state.quickDate = mode;
    $$('#quickDateBar [data-qdate]').forEach(b => b.classList.toggle('active', b.dataset.qdate === mode));

    let fromIso = '';
    let toIso = '';
    if (mode === 'today') {
      fromIso = toIso = localTodayIso(0);
    } else if (mode === 'yesterday') {
      fromIso = toIso = localTodayIso(-1);
    } else if (mode === '7d') {
      fromIso = localTodayIso(-6);
      toIso = localTodayIso(0);
    } else if (mode === 'this_month') {
      const now = new Date();
      const [jy, jm] = gregorianToJalali(now.getFullYear(), now.getMonth() + 1, now.getDate());
      const [fGy, fGm, fGd] = jalaliToGregorian(jy, jm, 1);
      fromIso = `${fGy}-${pad2(fGm)}-${pad2(fGd)}`;
      toIso = localTodayIso(0);
    }

    state.filters.dateFrom = fromIso;
    state.filters.dateTo = toIso;
    if ($('#fltDateFrom')) $('#fltDateFrom').value = fromIso;
    if ($('#fltDateTo')) $('#fltDateTo').value = toIso;
    if ($('#fltDateFromDisplay')) $('#fltDateFromDisplay').value = isoToJalaliDisplay(fromIso);
    if ($('#fltDateToDisplay')) $('#fltDateToDisplay').value = isoToJalaliDisplay(toIso);

    state.page = 1;
    updateFilterIndicator();
    fetchOrders('در حال فیلتر بازه زمانی…');
  });

  let searchTimer;
  $('#q')?.addEventListener('input', e => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      state.q = e.target.value.trim();
      state.page = 1;
      fetchOrders('در حال جست‌وجو…');
    }, 320);
  });

  const perPage = $('#perPage');
  const perPageCustomWrap = $('#perPageCustomWrap');
  const perPageCustom = $('#perPageCustom');
  const perPageCustomApply = $('#perPageCustomApply');
  const stdPerPages = ['8', '12', '20', '50', '100'];

  function applyCustomPerPage() {
    if (!perPageCustom) return;
    let val = parseInt(String(perPageCustom.value || '').replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)), 10);
    if (!val || val < 1) {
      toast('لطفاً عددی بین ۱ تا ۱۰۰۰ وارد کنید');
      perPageCustom.focus();
      return;
    }
    if (val > 1000) {
      val = 1000;
      perPageCustom.value = '1000';
      toast('حداکثر تعداد نمایش در هر صفحه ۱۰۰۰ سفارش است');
    }
    state.per = val;
    state.page = 1;
    state.selected.clear();
    fetchOrders(`در حال بارگذاری ${fa(val)} سفارش…`);
  }

  if (perPage) {
    if (stdPerPages.includes(String(state.per))) {
      perPage.value = String(state.per);
    } else {
      perPage.value = 'custom';
      if (perPageCustomWrap) perPageCustomWrap.hidden = false;
      if (perPageCustom) perPageCustom.value = String(state.per);
    }
    perPage.addEventListener('change', e => {
      if (e.target.value === 'custom') {
        if (perPageCustomWrap) perPageCustomWrap.hidden = false;
        if (perPageCustom) {
          perPageCustom.value = String(state.per);
          perPageCustom.focus();
          perPageCustom.select();
        }
        return;
      }
      if (perPageCustomWrap) perPageCustomWrap.hidden = true;
      state.per = +e.target.value;
      state.page = 1;
      state.selected.clear();
      fetchOrders('در حال بارگذاری…');
    });
  }
  perPageCustomApply?.addEventListener('click', applyCustomPerPage);
  perPageCustom?.addEventListener('keydown', e => {
    if (e.key === 'Enter') {
      e.preventDefault();
      applyCustomPerPage();
    }
  });

  // Populate gateways, shipping methods, states in filters & quick order drawer
  if (paymentGateways.length) {
    const gwHtml = paymentGateways.map(g => `<option value="${esc(g.id)}">${esc(g.title)}</option>`).join('');
    $('#fltPayment')?.insertAdjacentHTML('beforeend', gwHtml);
    $('#qoPayment')?.insertAdjacentHTML('beforeend', gwHtml);
  }
  if (shippingMethods.length) {
    $('#rhShippingList')?.insertAdjacentHTML('beforeend', shippingMethods.map(m => `<option value="${esc(m.title)}"></option>`).join(''));
  }
  if (iranStates.length) {
    const stHtml = iranStates.map(s => `<option value="${esc(s.code)}">${esc(s.name)}</option>`).join('');
    $('#fltState')?.insertAdjacentHTML('beforeend', stHtml);
    $('#qoState')?.insertAdjacentHTML('beforeend', stHtml);
  }
  if ($('#qoStatus')) {
    $('#qoStatus').innerHTML = Object.keys(STATUS).map(k =>
      `<option value="${esc(k)}" ${k === 'processing' ? 'selected' : ''}>${esc(STATUS[k].label)}</option>`
    ).join('');
  }

  // Advanced Filter toggle & apply
  const filterBtn = $('#filterBtn');
  const advFilters = $('#advFilters');
  if (filterBtn && advFilters) {
    filterBtn.addEventListener('click', () => {
      const open = !advFilters.hidden;
      advFilters.hidden = open;
      filterBtn.setAttribute('aria-expanded', String(!open));
    });
  }

  $('#applyAdvFilters')?.addEventListener('click', () => {
    state.filters.dateFrom = $('#fltDateFrom')?.value || '';
    state.filters.dateTo = $('#fltDateTo')?.value || '';
    state.filters.paymentMethod = $('#fltPayment')?.value || '';
    state.filters.shippingFilter = $('#fltShipping')?.value.trim() || '';
    state.filters.stateFilter = $('#fltState')?.value || '';
    state.filters.cityFilter = $('#fltCity')?.value.trim() || '';
    state.filters.minTotal = $('#fltMinTotal')?.value.trim() || '';
    state.filters.maxTotal = $('#fltMaxTotal')?.value.trim() || '';
    state.filters.onlyWithNote = !!$('#fltOnlyWithNote')?.checked;
    state.filters.onlyDelayed = !!$('#fltOnlyDelayed')?.checked;
    state.quickDate = '';
    $$('#quickDateBar [data-qdate]').forEach(b => b.classList.toggle('active', (!state.filters.dateFrom && !state.filters.dateTo && b.dataset.qdate === 'all')));
    state.page = 1;
    updateFilterIndicator();
    fetchOrders('در حال اعمال فیلترها…');
    toast('فیلترهای پیشرفته اعمال شد');
  });

  function clearAllOrderFilters() {
    state.q = '';
    state.status = 'all';
    state.quickDate = 'all';
    state.page = 1;
    state.filters = {
      dateFrom: '', dateTo: '', paymentMethod: '', shippingFilter: '',
      stateFilter: '', cityFilter: '', minTotal: '', maxTotal: '',
      onlyWithNote: false, onlyDelayed: false
    };
    ['#q', '#fltDateFrom', '#fltDateTo', '#fltDateFromDisplay', '#fltDateToDisplay', '#fltPayment', '#fltShipping', '#fltState', '#fltCity', '#fltMinTotal', '#fltMaxTotal'].forEach(sel => {
      if ($(sel)) $(sel).value = '';
    });
    if ($('#fltOnlyWithNote')) $('#fltOnlyWithNote').checked = false;
    if ($('#fltOnlyDelayed')) $('#fltOnlyDelayed').checked = false;
    $$('#quickDateBar [data-qdate]').forEach(b => b.classList.toggle('active', b.dataset.qdate === 'all'));
    updateFilterIndicator();
    renderChips();
    fetchOrders();
  }

  $('#resetAdvFilters')?.addEventListener('click', clearAllOrderFilters);
  $('#clearFilters')?.addEventListener('click', clearAllOrderFilters);

  // Column visibility menu
  const colToggleBtn = $('#colToggleBtn');
  const colToggleMenu = $('#colToggleMenu');
  if (colToggleBtn && colToggleMenu) {
    colToggleBtn.addEventListener('click', e => {
      e.stopPropagation();
      $('#moreMenu')?.classList.remove('open');
      const isOpen = colToggleMenu.classList.toggle('open');
      colToggleBtn.setAttribute('aria-expanded', String(isOpen));
    });
    colToggleMenu.addEventListener('change', e => {
      const col = e.target.dataset?.colToggle;
      if (!col) return;
      if (e.target.checked) state.visibleCols.add(col);
      else state.visibleCols.delete(col);
      localStorage.setItem('rh-visible-cols', JSON.stringify(Array.from(state.visibleCols)));
      applyColumnVisibility();
    });
    colToggleMenu.addEventListener('click', e => e.stopPropagation());
  }

  // More actions popover menu
  const moreBtn = $('#moreBtn');
  const moreMenu = $('#moreMenu');
  if (moreBtn && moreMenu) {
    moreBtn.addEventListener('click', e => {
      e.stopPropagation();
      colToggleMenu?.classList.remove('open');
      const isOpen = moreMenu.classList.toggle('open');
      moreBtn.setAttribute('aria-expanded', String(isOpen));
    });
    moreMenu.addEventListener('click', e => {
      const act = e.target.closest('[data-more-action]')?.dataset.moreAction;
      if (!act) return;
      moreMenu.classList.remove('open');
      moreBtn.setAttribute('aria-expanded', 'false');
      if (act === 'quick-order') {
        openQuickOrderDrawer();
      } else if (act === 'new-order-wc') {
        window.open(SB.newOrderUrl || ((SB.adminUrl || '/wp-admin/') + 'post-new.php?post_type=shop_order'), '_blank');
      } else if (act === 'native-wc') {
        window.location.href = SB.wcOrdersUrl || ((SB.adminUrl || '/wp-admin/') + 'edit.php?post_type=shop_order&rasadkhaneh_native=1');
      } else if (act === 'refresh-all') {
        fetchOrders();
        fetchStats();
        toast(i18n.refresh || 'فهرست سفارش‌ها به‌روز شد');
      } else if (act === 'go-reports') {
        switchSection('reports');
      }
    });
  }

  document.addEventListener('click', e => {
    if (!e.target.closest('.pop-wrap')) {
      moreMenu?.classList.remove('open');
      moreBtn?.setAttribute('aria-expanded', 'false');
      colToggleMenu?.classList.remove('open');
      colToggleBtn?.setAttribute('aria-expanded', 'false');
    }
    if (!e.target.closest('#inlineStatusMenu') && !e.target.closest('[data-inline-status]')) {
      const ism = $('#inlineStatusMenu');
      if (ism) ism.hidden = true;
      activeInlineOrderId = null;
    }
    if (!e.target.closest('#jalaliPickerPop') && !e.target.closest('.jalali-input')) {
      const jp = $('#jalaliPickerPop');
      if (jp) jp.hidden = true;
      activeJalaliTarget = null;
    }
    if (!e.target.closest('.qo-search-wrap')) {
      const qor = $('#qoProdResults');
      if (qor) qor.hidden = true;
    }
  });

  // Hide floating popovers on scroll
  $('.content')?.addEventListener('scroll', closeFloatingPortals, { passive: true });
  $('.table-scroll')?.addEventListener('scroll', closeFloatingPortals, { passive: true });

  // Table row click, inline status, hover items preview, single restore
  const tbody = $('#tbody');
  if (tbody) {
    tbody.addEventListener('click', e => {
      const chk = e.target.closest('[data-check]');
      if (chk) {
        const id = +chk.dataset.check;
        chk.checked ? state.selected.add(id) : state.selected.delete(id);
        chk.closest('tr')?.classList.toggle('is-selected', chk.checked);
        const ids = state.rows.map(o => o.id);
        const all = ids.length > 0 && ids.every(i => state.selected.has(i));
        const some = ids.some(i => state.selected.has(i));
        if ($('#checkAll')) {
          $('#checkAll').checked = all;
          $('#checkAll').indeterminate = !all && some;
        }
        updateBulkBar();
        return;
      }
      const inlineBtn = e.target.closest('[data-inline-status]');
      if (inlineBtn) {
        e.preventDefault();
        e.stopPropagation();
        openInlineStatusMenu(inlineBtn.dataset.inlineStatus, inlineBtn);
        return;
      }
      const restoreBtn = e.target.closest('[data-restore-single]');
      if (restoreBtn) {
        e.preventDefault();
        e.stopPropagation();
        restoreSingleOrder(+restoreBtn.dataset.restoreSingle);
        return;
      }
      const peek = e.target.closest('[data-quick-peek]');
      if (peek) {
        e.preventDefault();
        e.stopPropagation();
        openOrder(peek.dataset.quickPeek);
        return;
      }
      const openPage = e.target.closest('[data-open-page]');
      if (openPage) {
        e.preventDefault();
        e.stopPropagation();
        openOrderPage(openPage.dataset.openPage);
        return;
      }
      const open = e.target.closest('[data-open]');
      if (open) { e.preventDefault(); openOrderByPreference(open.dataset.open); return; }
      const row = e.target.closest('tr[data-id]');
      if (row) openOrderByPreference(row.dataset.id);
    });

    tbody.addEventListener('pointerover', e => {
      const cell = e.target.closest('[data-preview-id]');
      if (cell) showItemsPreview(cell.dataset.previewId, cell);
    });
    tbody.addEventListener('pointerout', e => {
      const cell = e.target.closest('[data-preview-id]');
      if (cell && !cell.contains(e.relatedTarget)) {
        schedulePreviewHide(220);
      }
    });
  }

  $('#checkAll')?.addEventListener('change', e => {
    state.rows.forEach(o => e.target.checked ? state.selected.add(o.id) : state.selected.delete(o.id));
    renderTable();
  });

  $('#pages')?.addEventListener('click', e => {
    const b = e.target.closest('[data-page]');
    if (!b || b.disabled) return;
    const p = +b.dataset.page;
    const max = Math.max(1, Math.ceil(state.total / state.per));
    if (p < 1 || p > max) return;
    state.page = p;
    fetchOrders('در حال بارگذاری صفحه…');
  });

  $$('#tbl th[data-sort]').forEach(th => th.addEventListener('click', () => {
    const k = th.dataset.sort;
    if (state.sort.key === k) state.sort.dir = state.sort.dir === 'asc' ? 'desc' : 'asc';
    else state.sort = { key: k, dir: 'desc' };
    state.page = 1;
    fetchOrders('در حال مرتب‌سازی سفارش‌ها…');
  }));

  $('#bulk')?.addEventListener('click', e => {
    const b = e.target.closest('[data-bulk]');
    if (b) doBulk(b.dataset.bulk);
  });

  $('#newOrderBtn')?.addEventListener('click', openQuickOrderDrawer);
  $('#expandBtn')?.addEventListener('click', () => {
    fetchOrders();
    fetchStats();
    toast(i18n.refresh || 'فهرست سفارش‌ها به‌روز شد');
  });

  $('#topbarOrdersStatus button')?.addEventListener('click', () => {
    switchSection('orders');
    const stCounts = state.statusCounts || {};
    if ((stCounts.pending || 0) > 0) state.status = 'pending';
    else if ((stCounts.processing || 0) > 0) state.status = 'processing';
    else if ((stCounts.onhold || 0) > 0) state.status = 'onhold';
    else state.status = 'all';
    state.page = 1;
    state.selected.clear();
    renderChips();
    fetchOrders();
    document.querySelector('.content')?.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // Sound, Theme & Smooth Density Toggles
  function syncSoundBtnUi() {
    const btn = $('#soundBtn');
    const ic = $('#soundIcon');
    if (btn) btn.setAttribute('aria-pressed', String(state.soundAlert));
    if (ic) {
      ic.innerHTML = state.soundAlert
        ? '<path d="M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/>'
        : '<path d="M13.73 21a2 2 0 01-3.46 0"/><path d="M18.63 13A17.89 17.89 0 0118 8M6.26 6.26A5.86 5.86 0 006 8c0 7-3 9-3 9h14"/><path d="M18 8a6 6 0 00-9.33-5"/><path d="M1 1l22 22"/>';
    }
  }

  $('#soundBtn')?.addEventListener('click', () => {
    state.soundAlert = !state.soundAlert;
    localStorage.setItem('rh-sound-alert', state.soundAlert ? '1' : '0');
    if ($('#setSoundAlert')) $('#setSoundAlert').checked = state.soundAlert;
    syncSoundBtnUi();
    if (state.soundAlert) playNotificationChime();
    toast(state.soundAlert ? 'اعلان صوتی سفارش جدید فعال شد' : 'اعلان صوتی بی‌صدا شد');
  });

  $('#testSoundBtn')?.addEventListener('click', () => {
    playNotificationChime();
    toast('صدای اعلان پخش شد ♪');
  });

  $('#themeBtn')?.addEventListener('click', () => {
    const root = document.getElementById('rasadkhanehRoot');
    if (!root) return;
    const dark = root.dataset.theme === 'dark';
    root.dataset.theme = dark ? 'light' : 'dark';
    localStorage.setItem('woo-theme', root.dataset.theme);
    const ic = $('#themeIcon');
    if (ic) ic.innerHTML = dark
      ? '<path d="M21 12.8A8.5 8.5 0 1111.2 3a6.6 6.6 0 009.8 9.8z"/>'
      : '<circle cx="12" cy="12" r="4.2"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M19 5l-1.5 1.5M6.5 17.5L5 19"/>';
  });

  function syncDensityIcon(isCompact) {
    const ic = $('#densityIcon');
    if (!ic) return;
    ic.innerHTML = isCompact
      ? '<path d="M4 5h16M4 9.5h16M4 14h16M4 18.5h16"/>'
      : '<path d="M4 6h16M4 12h16M4 18h16"/>';
  }

  $('#densityBtn')?.addEventListener('click', e => {
    const root = document.getElementById('rasadkhanehRoot');
    if (!root) return;
    const nextCompact = root.dataset.density !== 'compact';
    root.dataset.density = nextCompact ? 'compact' : 'comfortable';
    e.currentTarget.setAttribute('aria-pressed', String(nextCompact));
    syncDensityIcon(nextCompact);
    localStorage.setItem('woo-density', root.dataset.density);
    toast(nextCompact ? 'چگالی جدول: حالت فشرده' : 'چگالی جدول: حالت راحت');
  });

  // Order Drawer Event Delegation
  $('#scrim')?.addEventListener('click', closeDrawer);
  const drawer = $('#drawer');
  if (drawer) {
    drawer.addEventListener('click', e => {
      if (e.target.closest('[data-close]')) { closeDrawer(); return; }

      const receiptBtn = e.target.closest('[data-receipt-decision]');
      if (receiptBtn) { reviewDrawerReceipt(receiptBtn); return; }

      const fullPageBtn = e.target.closest('[data-open-full-page]');
      if (fullPageBtn) {
        const oid = +fullPageBtn.dataset.openFullPage;
        const preload = (state.openDetail && +state.openDetail.id === oid) ? state.openDetail : null;
        openOrderPage(oid, true, preload);
        return;
      }

      const qnBtn = e.target.closest('[data-qn-text]');
      if (qnBtn) {
        insertQuickNoteText(qnBtn.dataset.qnTarget || 'odNoteInput', qnBtn.dataset.qnText || '');
        return;
      }

      const copyBtn = e.target.closest('[data-copy-val]');
      if (copyBtn) {
        copyToClipboard(copyBtn.dataset.copyVal, copyBtn, copyBtn.dataset.copyLbl || 'اطلاعات');
        return;
      }

      const prTh = e.target.closest('[data-print-thermal]');
      if (prTh) {
        if (state.openDetail && +state.openDetail.id === +prTh.dataset.printThermal) openThermalPrintWindow([state.openDetail]);
        else printOrdersByIds([+prTh.dataset.printThermal], 'thermal');
        return;
      }

      const pr = e.target.closest('[data-print]');
      if (pr) {
        if (state.openDetail && +state.openDetail.id === +pr.dataset.print) openInvoicePrintWindow([state.openDetail]);
        else printOrdersByIds([+pr.dataset.print], 'invoice');
        return;
      }

      const prLbl = e.target.closest('[data-print-label]');
      if (prLbl) {
        if (state.openDetail && +state.openDetail.id === +prLbl.dataset.printLabel) openShippingLabelWindow([state.openDetail]);
        else printOrdersByIds([+prLbl.dataset.printLabel], 'label');
        return;
      }

      const shareInv = e.target.closest('[data-share-invoice]');
      if (shareInv) {
        openShareInvoiceModal(+shareInv.dataset.shareInvoice, shareInv.dataset.orderNum || '');
        return;
      }

      const restoreDrw = e.target.closest('[data-restore-drawer]');
      if (restoreDrw) {
        restoreSingleOrder(+restoreDrw.dataset.restoreDrawer);
      }
    });

    drawer.addEventListener('change', e => {
      if (e.target.id === 'statusSelect' && state.openId) setStatus(state.openId, e.target.value);
    });

    drawer.addEventListener('submit', e => {
      if (e.target.id === 'trackingForm') {
        e.preventDefault();
        if (state.openId) saveTracking(state.openId);
      }
    });
  }

  let odProdSearchTimer = null;
  let lastOdProdSearchRows = [];

  async function saveEditedOrderItems(orderId) {
    if (!orderId || !state.itemDraft || +state.itemDraft.orderId !== +orderId) return;
    const draft = state.itemDraft;
    const activeCount = draft.items.filter(x => !x.removed && x.qty > 0).length + draft.addItems.filter(x => x.qty > 0).length;
    if (activeCount <= 0) {
      toast('سفارش باید حداقل شامل یک قلم کالا باشد');
      return;
    }
    const saveBtn = $('#odSaveItemsBtn');
    try {
      if (saveBtn) {
        saveBtn.classList.add('is-busy');
        saveBtn.disabled = true;
      }
      const changesPayload = {
        items: draft.items.map(it => ({
          item_id: it.itemId,
          qty: it.removed ? 0 : Math.max(1, Number(it.qty) || 1)
        })),
        add_items: draft.addItems.filter(ad => ad.qty > 0).map(ad => ({
          product_id: ad.id,
          qty: Math.max(1, Number(ad.qty) || 1)
        })),
        shipping_cost: Math.max(0, Number(draft.shipCost) || 0)
      };
      const data = await api('rasadkhaneh_modify_order_items', {
        order_id: orderId,
        changes_json: JSON.stringify(changesPayload)
      });
      state.editingOrderItems = false;
      state.itemDraft = null;
      toast('اقلام و مبالغ سفارش با موفقیت به‌روزرسانی شد ✓');
      refreshActiveOrderViews(orderId, data.order);
      await fetchOrders();
      fetchStats();
    } catch (err) {
      console.error(err);
      toast(err.message || 'خطا در ویرایش اقلام سفارش');
    } finally {
      if (saveBtn) {
        saveBtn.classList.remove('is-busy');
        saveBtn.disabled = false;
      }
    }
  }

  // Dedicated Single Order Page Event Delegation (#orderPageHost)
  const orderPageHost = $('#orderPageHost');
  if (orderPageHost) {
    orderPageHost.addEventListener('click', e => {
      if (e.target.closest('[data-od-back]')) {
        switchSection('orders');
        return;
      }

      if (e.target.closest('#odToggleItemsEditBtn')) {
        if (!state.pageOrderDetail || !state.pageOrderDetail.isItemsEditable) return;
        state.editingOrderItems = !state.editingOrderItems;
        if (state.editingOrderItems) {
          initItemDraftFromOrder(state.pageOrderDetail);
        } else {
          state.itemDraft = null;
        }
        renderOrderPage(state.pageOrderDetail);
        return;
      }

      if (e.target.closest('#odCancelItemsEditBtn')) {
        state.editingOrderItems = false;
        state.itemDraft = null;
        if (state.pageOrderDetail) renderOrderPage(state.pageOrderDetail);
        return;
      }

      if (e.target.closest('#odSaveItemsBtn') && state.pageOrderId) {
        saveEditedOrderItems(state.pageOrderId);
        return;
      }

      const itemDelta = e.target.closest('[data-od-item-delta]');
      if (itemDelta && state.itemDraft) {
        const iid = +itemDelta.dataset.odItemId;
        const delta = +itemDelta.dataset.odItemDelta;
        const row = state.itemDraft.items.find(x => +x.itemId === iid);
        if (row) {
          row.qty = Math.max(1, (Number(row.qty) || 1) + delta);
          if (state.pageOrderDetail) renderOrderPage(state.pageOrderDetail);
        }
        return;
      }

      const itemRm = e.target.closest('[data-od-item-rm]');
      if (itemRm && state.itemDraft) {
        const iid = +itemRm.dataset.odItemRm;
        const row = state.itemDraft.items.find(x => +x.itemId === iid);
        if (row) {
          row.removed = true;
          if (state.pageOrderDetail) renderOrderPage(state.pageOrderDetail);
        }
        return;
      }

      const newDelta = e.target.closest('[data-od-new-delta]');
      if (newDelta && state.itemDraft) {
        const idx = +newDelta.dataset.odNewIdx;
        const delta = +newDelta.dataset.odNewDelta;
        const row = state.itemDraft.addItems[idx];
        if (row) {
          row.qty = Math.max(1, (Number(row.qty) || 1) + delta);
          if (state.pageOrderDetail) renderOrderPage(state.pageOrderDetail);
        }
        return;
      }

      const newRm = e.target.closest('[data-od-new-rm]');
      if (newRm && state.itemDraft) {
        const idx = Number(newRm.dataset.odNewRm);
        if (!Number.isNaN(idx) && idx >= 0) {
          state.itemDraft.addItems.splice(idx, 1);
          if (state.pageOrderDetail) renderOrderPage(state.pageOrderDetail);
        }
        return;
      }

      const addProdBtn = e.target.closest('[data-od-add-prod]');
      if (addProdBtn && state.itemDraft) {
        const pid = +addProdBtn.dataset.odAddProd;
        const picked = lastOdProdSearchRows.find(x => +x.id === pid);
        if (picked) {
          const existingNew = state.itemDraft.addItems.find(x => +x.id === pid);
          if (existingNew) existingNew.qty += 1;
          else state.itemDraft.addItems.push({ id: picked.id, name: picked.name, price: picked.price, qty: 1 });
          if (state.pageOrderDetail) renderOrderPage(state.pageOrderDetail);
        }
        return;
      }

      const tgSendBtn = e.target.closest('[data-od-tg-send]');
      if (tgSendBtn) {
        const oid = +tgSendBtn.dataset.odTgSend;
        tgSendBtn.classList.add('is-busy');
        tgSendBtn.disabled = true;
        api('rasadkhaneh_tg_send_order', { order_id: oid })
          .then(res => {
            const chTxt = (Array.isArray(res.sentChannels) && res.sentChannels.length) ? res.sentChannels.join('، ') : 'پیام‌رسان';
            toast(`سفارش #${faId(res.orderNumber || oid)} به ${chTxt} ارسال شد ✓`);
          })
          .catch(err => toast(err.message || 'خطا در ارسال به پیام‌رسان‌ها'))
          .finally(() => { tgSendBtn.classList.remove('is-busy'); tgSendBtn.disabled = false; });
        return;
      }

      const navOrd = e.target.closest('[data-od-open]');
      if (navOrd && !navOrd.disabled && navOrd.dataset.odOpen) {
        openOrderPage(+navOrd.dataset.odOpen);
        return;
      }

      const stepBtn = e.target.closest('[data-od-step]');
      if (stepBtn && state.pageOrderId) {
        const nextSt = stepBtn.dataset.odStep;
        if (nextSt && (!state.pageOrderDetail || state.pageOrderDetail.status !== nextSt)) {
          setStatus(state.pageOrderId, nextSt);
        }
        return;
      }

      if (e.target.closest('#odSaveStatusBtn') && state.pageOrderId) {
        const nextSt = $('#odStatusSelect')?.value;
        if (nextSt) setStatus(state.pageOrderId, nextSt);
        return;
      }

      const qnBtn = e.target.closest('[data-qn-text]');
      if (qnBtn) {
        insertQuickNoteText(qnBtn.dataset.qnTarget || 'odNoteInput', qnBtn.dataset.qnText || '');
        return;
      }

      const copyBtn = e.target.closest('[data-copy-val]');
      if (copyBtn) {
        copyToClipboard(copyBtn.dataset.copyVal, copyBtn, copyBtn.dataset.copyLbl || 'اطلاعات');
        return;
      }

      const prTh = e.target.closest('[data-od-thermal]');
      if (prTh) {
        const oid = +prTh.dataset.odThermal;
        if (state.pageOrderDetail && +state.pageOrderDetail.id === oid) openThermalPrintWindow([state.pageOrderDetail]);
        else printOrdersByIds([oid], 'thermal');
        return;
      }

      const pr = e.target.closest('[data-od-print]');
      if (pr) {
        const oid = +pr.dataset.odPrint;
        if (state.pageOrderDetail && +state.pageOrderDetail.id === oid) openInvoicePrintWindow([state.pageOrderDetail]);
        else printOrdersByIds([oid], 'invoice');
        return;
      }

      const prLbl = e.target.closest('[data-od-label]');
      if (prLbl) {
        const oid = +prLbl.dataset.odLabel;
        if (state.pageOrderDetail && +state.pageOrderDetail.id === oid) openShippingLabelWindow([state.pageOrderDetail]);
        else printOrdersByIds([oid], 'label');
        return;
      }

      const shareInv = e.target.closest('[data-od-share-invoice]');
      if (shareInv) {
        openShareInvoiceModal(+shareInv.dataset.odShareInvoice, shareInv.dataset.orderNum || '');
        return;
      }

      if (e.target.closest('#odToggleEditBtn') || e.target.closest('#odCancelEditBtn')) {
        const form = $('#odEditDetailsForm');
        if (form) form.hidden = !form.hidden;
        return;
      }

      if (e.target.closest('#odToggleRefundBtn')) {
        const rf = $('#odRefundForm');
        if (rf) rf.hidden = !rf.hidden;
        return;
      }

      const fillMax = e.target.closest('#odFillMaxRefundBtn');
      if (fillMax && $('#odRefAmount')) {
        $('#odRefAmount').value = fillMax.dataset.max || '';
        return;
      }

      const delNoteBtn = e.target.closest('[data-od-del-note]');
      if (delNoteBtn && state.pageOrderId) {
        deleteNote(state.pageOrderId, +delNoteBtn.dataset.odDelNote);
        return;
      }

      const restoreBtn = e.target.closest('[data-od-restore]');
      if (restoreBtn) {
        restoreSingleOrder(+restoreBtn.dataset.odRestore);
        return;
      }

      const trashBtn = e.target.closest('[data-od-trash]');
      if (trashBtn) {
        trashSingleOrder(+trashBtn.dataset.odTrash);
        return;
      }

      const custOrdersBtn = e.target.closest('[data-od-cust-orders]');
      if (custOrdersBtn) {
        const qVal = custOrdersBtn.dataset.odCustOrders || '';
        if (!qVal) return;
        state.q = qVal;
        state.status = 'all';
        state.page = 1;
        if ($('#q')) $('#q').value = qVal;
        switchSection('orders');
        renderChips();
        fetchOrders();
      }
    });

      orderPageHost.addEventListener('change', e => {
        if (!state.itemDraft || !state.pageOrderDetail) return;
        if (e.target.matches('[data-od-item-qty]')) {
          const iid = +e.target.dataset.odItemQty;
          const row = state.itemDraft.items.find(x => +x.itemId === iid);
          if (row) {
            row.qty = Math.max(1, parseInt(enDigits(e.target.value), 10) || 1);
            renderOrderPage(state.pageOrderDetail);
          }
        } else if (e.target.matches('[data-od-new-qty]')) {
          const idx = +e.target.dataset.odNewQty;
          const row = state.itemDraft.addItems[idx];
          if (row) {
            row.qty = Math.max(1, parseInt(enDigits(e.target.value), 10) || 1);
            renderOrderPage(state.pageOrderDetail);
          }
        } else if (e.target.id === 'odEditShipCost') {
          state.itemDraft.shipCost = Math.max(0, Number(enDigits(e.target.value)) || 0);
          renderOrderPage(state.pageOrderDetail);
        }
      });

      orderPageHost.addEventListener('input', e => {
        if (e.target.id === 'odEditShipCost' && state.itemDraft) {
          state.itemDraft.shipCost = Math.max(0, Number(enDigits(e.target.value)) || 0);
        }
        if (e.target.id === 'odAddProdSearch') {
          clearTimeout(odProdSearchTimer);
          const term = e.target.value.trim();
          const resBox = $('#odAddProdResults');
          if (!term) {
            if (resBox) resBox.hidden = true;
            return;
          }
          odProdSearchTimer = setTimeout(async () => {
            try {
              const data = await api('rasadkhaneh_get_products', { search: term, page: 1, per_page: 12, only_published: 1 });
              const rows = data.rows || [];
              const selectable = [];
              rows.forEach(p => {
                if (p.type === 'variable' && Array.isArray(p.variations) && p.variations.length) {
                  p.variations.forEach(v => {
                    if (v.stockStatus === 'outofstock') return;
                    selectable.push({
                      id: v.id,
                      name: `${p.name} (${v.label || '#' + v.id})`,
                      price: Number(v.price) || Number(p.price) || 0
                    });
                  });
                } else if (p.stockStatus !== 'outofstock') {
                  selectable.push({
                    id: p.id,
                    name: p.name,
                    price: Number(p.price) || 0
                  });
                }
              });
              lastOdProdSearchRows = selectable;
              const liveBox = $('#odAddProdResults');
              if (!liveBox) return;
              if (!selectable.length) {
                liveBox.innerHTML = `<div class="muted" style="padding:10px;text-align:center">محصول موجودی یافت نشد</div>`;
              } else {
                liveBox.innerHTML = selectable.map(item => `
                  <button type="button" class="qo-prod-item" data-od-add-prod="${item.id}">
                    <span>${esc(item.name)}</span>
                    <span class="num" style="font-weight:700;color:var(--accent-ink)">${money(item.price || 0)}</span>
                  </button>
                `).join('');
              }
              liveBox.hidden = false;
            } catch (err) {
              console.error(err);
            }
          }, 260);
        }
      });

    orderPageHost.addEventListener('submit', e => {
      if (e.target.id === 'odNoteForm') {
        e.preventDefault();
        const input = $('#odNoteInput');
        const isCust = $('#odNoteToCustomer')?.checked || false;
        const txt = input ? input.value.trim() : '';
        if (!txt || !state.pageOrderId) return;
        addNote(state.pageOrderId, txt, isCust, true);
      } else if (e.target.id === 'odTrackingForm') {
        e.preventDefault();
        if (state.pageOrderId) saveTracking(state.pageOrderId, true);
      } else if (e.target.id === 'odRefundForm') {
        e.preventDefault();
        if (state.pageOrderId) submitRefund(state.pageOrderId, true);
      } else if (e.target.id === 'odEditDetailsForm') {
        e.preventDefault();
        if (state.pageOrderId) updateOrderDetails(state.pageOrderId);
      }
    });
  }

  // Browser Back/Forward URL sync
  window.addEventListener('popstate', () => {
    try {
      const params = new URLSearchParams(window.location.search || '');
      const oid = Number(params.get('order_id')) || 0;
      if (oid > 0) {
        openOrderPage(oid, null);
        return;
      }
      const hashSec = (window.location.hash || '').replace(/^#/, '');
      const allowed = ['orders', 'customers', 'products', 'warehouse', 'logistics', 'reports', 'tracking', 'telegram', 'messages', 'print-studio', 'activity-log', 'settings'];
      if (allowed.includes(hashSec) && hashSec !== state.section) {
        switchSection(hashSec, null);
      } else if (state.section === 'order-detail') {
        switchSection('orders', null);
      }
    } catch (err) { /* ignore */ }
  });

  // Keyboard shortcuts
  document.addEventListener('keydown', e => {
    const tag = (e.target && e.target.tagName) ? e.target.tagName : '';
    const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(tag);
    if (e.key === 'Escape') {
      if (!$('#inlineStatusMenu')?.hidden || !$('#jalaliPickerPop')?.hidden) {
        closeFloatingPortals();
        if ($('#jalaliPickerPop')) $('#jalaliPickerPop').hidden = true;
        return;
      }
      if ($('#rhReceiptLightbox') && !$('#rhReceiptLightbox').hidden) { closeReceiptLightbox(); return; }
      if ($('#rhShareInvoiceModal') && !$('#rhShareInvoiceModal').hidden) { closeShareInvoiceModal(); return; }
      if ($('#exportModal') && !$('#exportModal').hidden) { closeExportModal(); return; }
      if ($('#bulkStatusModal') && !$('#bulkStatusModal').hidden) { closeBulkStatusModal(); return; }
      if ($('#quickOrderDrawer')?.classList.contains('open')) { closeQuickOrderDrawer(); return; }
      if ($('#productDrawer')?.classList.contains('open')) { closeProductModal(); return; }
      if ($('#customerDrawer')?.classList.contains('open')) { closeCustomerDrawer(); return; }
      if (state.openId) { closeDrawer(); return; }
    }
    if (e.key === '/' && !typing) {
      e.preventDefault();
      if (state.section === 'orders') $('#q')?.focus();
      else if (state.section === 'customers') $('#customerSearch')?.focus();
      else if (state.section === 'products') $('#productSearch')?.focus();
    }
  });

  /* ================= Settings & Dedicated Tracking Designer ================= */
  let autoRefreshTimer = null;
  let trkPreviewMode = 'form';

  const DEFAULT_QUICK_NOTES = [
    'بسته شما بسته‌بندی و تحویل واحد ارسال شد.',
    'تماس تلفنی برقرار شد؛ مشتری پاسخگو نبود.',
    'آدرس و کد پستی با مشتری هماهنگ و تأیید شد.',
    'ارسال سفارش به درخواست مشتری به فردا موکول شد.',
    'مبلغ سفارش تأیید و وارد مرحله آماده‌سازی شد.'
  ];

  // Populate Telegram Order Trigger Status Checkboxes
  const tgStGrid = $('#tgOrderStatusesGrid');
  if (tgStGrid) {
    const stKeys = Object.keys(STATUS).filter(k => !['draft', 'checkout-draft', 'trash'].includes(k));
    tgStGrid.innerHTML = stKeys.map(k => `
      <label class="col-chk">
        <input type="checkbox" value="${esc(k)}" data-tg-st-chk ${['processing', 'onhold'].includes(k) ? 'checked' : ''}>
        ${esc(STATUS[k].label)}
      </label>
    `).join('');
  }

  function paintBannerState(dotEl, txtEl, timeEl, pillEl, opts) {
    if (dotEl && txtEl) {
      if (opts.connected) {
        dotEl.style.background = 'var(--ok)';
        dotEl.style.boxShadow = '0 0 0 3px rgba(16,185,129,.18)';
        txtEl.textContent = opts.connectedText;
        if (timeEl) timeEl.textContent = opts.time ? `آخرین سینک: ${opts.time}` : '';
      } else if (opts.ready) {
        dotEl.style.background = 'var(--warn)';
        dotEl.style.boxShadow = 'none';
        txtEl.textContent = opts.readyText;
        if (timeEl) timeEl.textContent = '';
      } else {
        dotEl.style.background = 'var(--ink-3)';
        dotEl.style.boxShadow = 'none';
        txtEl.textContent = opts.emptyText;
        if (timeEl) timeEl.textContent = '';
      }
    }
    if (pillEl) {
      pillEl.classList.toggle('is-on', !!opts.enabledOn && !!(opts.connected || opts.ready));
      pillEl.classList.toggle('is-wait', !opts.enabledOn && !!(opts.connected || opts.ready));
    }
  }

  function syncTelegramStatusBanner(s) {
    const tgToken = (s && s.tg_group_token !== undefined) ? s.tg_group_token : ($('#setTgGroupToken')?.value || '').trim();
    const tgEnabled = (s && s.tg_enabled !== undefined) ? !!s.tg_enabled : !!$('#setTgEnabled')?.checked;
    const tgTitle = (s && s.tg_group_title) ? s.tg_group_title : '';
    paintBannerState($('#tgConnDot'), $('#tgConnStatusTxt'), $('#tgConnTimeTxt'), $('#msgPillDotTg'), {
      enabledOn: tgEnabled,
      connected: !!(tgToken && tgTitle),
      ready: !!tgToken,
      time: (s && s.tg_connected_at) ? s.tg_connected_at : '',
      connectedText: `متصل به گروه: «${tgTitle}»`,
      readyText: 'توکن وارد شده است — برای تأیید دکمه «سینک و ارسال پیام تست» را بزنید',
      emptyText: 'گروهی متصل نشده است'
    });

    const baleToken = (s && s.bale_group_token !== undefined) ? s.bale_group_token : ($('#setBaleGroupToken')?.value || '').trim();
    const baleEnabled = (s && s.bale_enabled !== undefined) ? !!s.bale_enabled : !!$('#setBaleEnabled')?.checked;
    const baleTitle = (s && s.bale_group_title) ? s.bale_group_title : '';
    paintBannerState($('#baleConnDot'), $('#baleConnStatusTxt'), $('#baleConnTimeTxt'), $('#msgPillDotBale'), {
      enabledOn: baleEnabled,
      connected: !!(baleToken && baleTitle),
      ready: !!baleToken,
      time: (s && s.bale_connected_at) ? s.bale_connected_at : '',
      connectedText: `متصل به گروه بله: «${baleTitle}»`,
      readyText: 'توکن بله وارد شده است — دکمه «سینک و ارسال پیام تست به بله» را بزنید',
      emptyText: 'گروه بله متصل نشده است'
    });

    const eitaaTok = (s && s.eitaa_token !== undefined) ? s.eitaa_token : ($('#setEitaaToken')?.value || '').trim();
    const eitaaChat = (s && s.eitaa_chat_id !== undefined) ? s.eitaa_chat_id : ($('#setEitaaChatId')?.value || '').trim();
    const eitaaEnabled = (s && s.eitaa_enabled !== undefined) ? !!s.eitaa_enabled : !!$('#setEitaaEnabled')?.checked;
    const eitaaTime = (s && s.eitaa_connected_at) ? s.eitaa_connected_at : '';
    paintBannerState($('#eitaaConnDot'), $('#eitaaConnStatusTxt'), $('#eitaaConnTimeTxt'), $('#msgPillDotEitaa'), {
      enabledOn: eitaaEnabled,
      connected: !!(eitaaTok && eitaaChat && eitaaTime),
      ready: !!(eitaaTok && eitaaChat),
      time: eitaaTime,
      connectedText: `متصل به مقصد ایتا: «${eitaaChat}»`,
      readyText: 'مشخصات وارد شده — دکمه «تست اتصال و ارسال پیام به ایتا» را بزنید',
      emptyText: 'ایتا پیکربندی نشده است'
    });

    const rubTok = (s && s.rubika_token !== undefined) ? s.rubika_token : ($('#setRubikaToken')?.value || '').trim();
    const rubChat = (s && s.rubika_chat_id !== undefined) ? s.rubika_chat_id : ($('#setRubikaChatId')?.value || '').trim();
    const rubEnabled = (s && s.rubika_enabled !== undefined) ? !!s.rubika_enabled : !!$('#setRubikaEnabled')?.checked;
    const rubTime = (s && s.rubika_connected_at) ? s.rubika_connected_at : '';
    paintBannerState($('#rubikaConnDot'), $('#rubikaConnStatusTxt'), $('#rubikaConnTimeTxt'), $('#msgPillDotRubika'), {
      enabledOn: rubEnabled,
      connected: !!(rubTok && rubChat && rubTime),
      ready: !!(rubTok && rubChat),
      time: rubTime,
      connectedText: `متصل به مقصد روبیکا: «${rubChat}»`,
      readyText: 'مشخصات وارد شده — دکمه «تست اتصال و ارسال پیام به روبیکا» را بزنید',
      emptyText: 'روبیکا پیکربندی نشده است'
    });
  }

  // Messenger Platform Switcher Tabs
  $$('[data-msg-tab]').forEach(tabBtn => {
    tabBtn.addEventListener('click', () => {
      const target = tabBtn.dataset.msgTab;
      $$('[data-msg-tab]').forEach(b => {
        const active = b.dataset.msgTab === target;
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      $$('[data-msg-panel]').forEach(pnl => {
        pnl.hidden = pnl.dataset.msgPanel !== target;
      });
    });
  });

  async function withBusyButton(btn, fn) {
    try {
      btn.classList.add('is-busy');
      btn.disabled = true;
      await fn();
    } catch (err) {
      console.error(err);
      toast(err.message || 'خطا در برقراری ارتباط با پیام‌رسان');
    } finally {
      btn.classList.remove('is-busy');
      btn.disabled = false;
    }
  }

  $('#toggleTgHubAdvBtn')?.addEventListener('click', () => {
    const box = $('#tgHubAdvBox');
    if (box) box.hidden = !box.hidden;
  });

  $('#tgSyncTestBtn')?.addEventListener('click', e => {
    const token = ($('#setTgGroupToken')?.value || '').trim();
    const hubUrl = ($('#setTgHubUrl')?.value || '').trim();
    if (!token) {
      toast('لطفاً ابتدا توکن اختصاصی گروه تلگرام را وارد کنید');
      $('#setTgGroupToken')?.focus();
      return;
    }
    withBusyButton(e.currentTarget, async () => {
      const data = await api('rasadkhaneh_tg_sync_test', { group_token: token, hub_url: hubUrl });
      if ($('#setTgEnabled')) $('#setTgEnabled').checked = true;
      if (data.settings) applySettings(data.settings, false);
      else syncTelegramStatusBanner({ tg_enabled: 1, tg_group_token: token, tg_group_title: data.groupTitle, tg_connected_at: data.connectedAt });
      toast(`گروه «${data.groupTitle || 'تلگرام'}» با موفقیت سینک شد و پیام تست ارسال گردید ✓`);
    });
  });

  $('#baleSyncTestBtn')?.addEventListener('click', e => {
    const token = ($('#setBaleGroupToken')?.value || '').trim();
    const hubUrl = ($('#setTgHubUrl')?.value || '').trim();
    if (!token) {
      toast('لطفاً ابتدا توکن اختصاصی گروه بله (SBB1) را وارد کنید');
      $('#setBaleGroupToken')?.focus();
      return;
    }
    withBusyButton(e.currentTarget, async () => {
      const data = await api('rasadkhaneh_bale_sync_test', { group_token: token, hub_url: hubUrl });
      if ($('#setBaleEnabled')) $('#setBaleEnabled').checked = true;
      if (data.settings) applySettings(data.settings, false);
      else syncTelegramStatusBanner({ bale_enabled: 1, bale_group_token: token, bale_group_title: data.groupTitle, bale_connected_at: data.connectedAt });
      toast(`گروه بله «${data.groupTitle || 'بله'}» با موفقیت سینک شد و پیام تست ارسال گردید ✓`);
    });
  });

  $('#eitaaTestBtn')?.addEventListener('click', e => {
    const token = ($('#setEitaaToken')?.value || '').trim();
    const chatId = ($('#setEitaaChatId')?.value || '').trim().replace(/^@+/, '');
    if ($('#setEitaaChatId')) $('#setEitaaChatId').value = chatId;
    if (!token || !chatId) {
      toast('لطفاً توکن ایتایار و شناسه کانال/گروه ایتا را وارد کنید');
      return;
    }
    withBusyButton(e.currentTarget, async () => {
      const data = await api('rasadkhaneh_messenger_test', { platform: 'eitaa', token, chat_id: chatId });
      if ($('#setEitaaEnabled')) $('#setEitaaEnabled').checked = true;
      if (data.settings) applySettings(data.settings, false);
      toast(`اتصال به ایتا («${chatId}») برقرار و پیام تست ارسال شد ✓`);
    });
  });

  $('#rubikaDetectChatBtn')?.addEventListener('click', e => {
    const token = ($('#setRubikaToken')?.value || '').trim();
    if (!token) {
      toast('ابتدا توکن ربات روبیکا را وارد کنید');
      $('#setRubikaToken')?.focus();
      return;
    }
    withBusyButton(e.currentTarget, async () => {
      const data = await api('rasadkhaneh_rubika_detect_chat', { token });
      if ($('#setRubikaChatId') && data.chatId) {
        $('#setRubikaChatId').value = data.chatId;
      }
      toast('شناسه چت روبیکا دریافت شد ✓ اکنون دکمه تست اتصال را بزنید');
    });
  });

  $('#rubikaTestBtn')?.addEventListener('click', e => {
    const token = ($('#setRubikaToken')?.value || '').trim();
    const chatId = ($('#setRubikaChatId')?.value || '').trim();
    if (!token || !chatId) {
      toast('لطفاً توکن ربات و شناسه چت روبیکا را وارد کنید');
      return;
    }
    withBusyButton(e.currentTarget, async () => {
      const data = await api('rasadkhaneh_messenger_test', { platform: 'rubika', token, chat_id: chatId });
      if ($('#setRubikaEnabled')) $('#setRubikaEnabled').checked = true;
      if (data.settings) applySettings(data.settings, false);
      toast(`اتصال به روبیکا برقرار و پیام تست ارسال شد ✓`);
    });
  });

  $('#tgSendSampleOrderBtn')?.addEventListener('click', e => {
    const channel = $('#tgManualChannel')?.value || 'all';
    withBusyButton(e.currentTarget, async () => {
      const res = await api('rasadkhaneh_tg_send_order', { order_id: 0, channel });
      const chTxt = (Array.isArray(res.sentChannels) && res.sentChannels.length) ? res.sentChannels.join('، ') : 'پیام‌رسان';
      toast(`سفارش #${faId(res.orderNumber || '')} به ${chTxt} ارسال شد ✓`);
    });
  });

  $('#tgSendReportNowBtn')?.addEventListener('click', e => {
    const period = $('#tgManualReportPeriod')?.value || 'daily';
    const channel = $('#tgManualChannel')?.value || 'all';
    withBusyButton(e.currentTarget, async () => {
      const res = await api('rasadkhaneh_tg_send_report_now', { period, channel });
      const chTxt = (Array.isArray(res.sentChannels) && res.sentChannels.length) ? res.sentChannels.join('، ') : 'پیام‌رسان';
      toast(`گزارش عملکرد با موفقیت به ${chTxt} ارسال شد ✓`);
    });
  });

  // Populate WP pages dropdown for Customer Order Tracking
  const trkPageSel = $('#setTrackingPageId');
  if (trkPageSel && wpPages.length) {
    trkPageSel.insertAdjacentHTML('beforeend', wpPages.map(p =>
      `<option value="${p.id}" data-url="${esc(p.url || '')}">${esc(p.title)} (#${faId(p.id)})</option>`
    ).join(''));
  }

  function syncTrackingPageStatusUi(url) {
    trackingPageUrl = url || '';
    const box = $('#trackingPageStatusBox');
    const txt = $('#trackingPageUrlTxt');
    const lnk = $('#viewTrackingPageLink');
    const headBtn = $('#viewTrackingPageHeadBtn');
    const createBtn = $('#createTrackingPageBtn');
    const hasSelectedPage = !!(trkPageSel && Number(trkPageSel.value || 0) > 0);

    if (createBtn) {
      createBtn.hidden = hasSelectedPage || !!trackingPageUrl;
    }
    if (trackingPageUrl) {
      if (box) box.hidden = false;
      if (txt) txt.textContent = trackingPageUrl;
      if (lnk) lnk.href = trackingPageUrl;
      if (headBtn) { headBtn.hidden = false; headBtn.href = trackingPageUrl; }
    } else {
      if (box) box.hidden = true;
      if (headBtn) headBtn.hidden = true;
    }
  }

  trkPageSel?.addEventListener('change', () => {
    const selOpt = trkPageSel.options[trkPageSel.selectedIndex];
    const optUrl = (selOpt && selOpt.dataset && selOpt.dataset.url) ? selOpt.dataset.url : '';
    syncTrackingPageStatusUi(Number(trkPageSel.value || 0) > 0 ? optUrl : '');
    probeSiteThemeStyle();
  });

  let siteThemeProbe = {
    probing: false,
    probedUrl: '',
    accent: SB.themeAccent || '#2563eb',
    btnBg: '',
    btnFg: '#ffffff',
    btnRadius: '10px',
    btnShadow: '',
    btnBorder: '',
    fontFamily: '',
    pageBg: '',
    cardBg: '',
    cardBorder: '',
    inputBg: '',
    inputFg: '',
    inputBorder: '',
    inputRadius: '10px',
    textColor: '',
    isLightSurface: true
  };

  function isUsableThemeColor(raw) {
    if (!raw || typeof raw !== 'string') return false;
    const c = raw.trim().toLowerCase();
    if (!c || c === 'transparent' || c === 'rgba(0, 0, 0, 0)' || c === 'inherit' || c === 'initial') return false;
    if (/^#([f0]{3}|[f0]{6})$/i.test(c)) return false;
    if (/^rgba?\(\s*(255\s*,\s*255\s*,\s*255|0\s*,\s*0\s*,\s*0)(\s*,\s*[\d.]+)?\s*\)$/.test(c)) return false;
    const am = c.match(/rgba\(\s*\d+\s*,\s*\d+\s*,\s*\d+\s*,\s*([\d.]+)\s*\)/i);
    if (am && parseFloat(am[1]) < 0.25) return false;
    return true;
  }

  function isFallbackBlue(raw) {
    const c = String(raw || '').trim().toLowerCase().replace(/\s+/g, '');
    return c === '#2563eb' || c === 'rgb(37,99,235)' || c === 'rgba(37,99,235,1)';
  }

  function isOpaqueBgColor(raw) {
    if (!raw || typeof raw !== 'string') return false;
    const c = raw.trim().toLowerCase();
    if (!c || c === 'transparent' || c === 'inherit' || c === 'initial') return false;
    const m = c.match(/rgba\(\s*\d+\s*,\s*\d+\s*,\s*\d+\s*,\s*([\d.]+)\s*\)/i);
    if (m && parseFloat(m[1]) < 0.75) return false;
    return true;
  }

  function isLightRgb(colorStr) {
    const s = String(colorStr || '').trim().toLowerCase();
    if (!s || s === 'transparent') return true;
    const hm = s.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
    if (hm) {
      let hex = hm[1];
      if (hex.length === 3) hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
      const r = parseInt(hex.slice(0, 2), 16);
      const g = parseInt(hex.slice(2, 4), 16);
      const b = parseInt(hex.slice(4, 6), 16);
      return (0.299 * r + 0.587 * g + 0.114 * b) / 255 >= 0.55;
    }
    const m = s.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([\d.]+))?/i);
    if (!m) return true;
    if (m[4] !== undefined && parseFloat(m[4]) < 0.2) return true; // transparent defaults to light browser canvas
    const lum = (0.299 * +m[1] + 0.587 * +m[2] + 0.114 * +m[3]) / 255;
    return lum >= 0.55;
  }

  function findCanvasBg(win, doc, startEl) {
    let el = startEl;
    while (el && el.nodeType === 1) {
      const bg = win.getComputedStyle(el).backgroundColor;
      if (isOpaqueBgColor(bg)) return bg;
      el = el.parentElement;
    }
    const bodyBg = doc.body ? win.getComputedStyle(doc.body).backgroundColor : '';
    if (isOpaqueBgColor(bodyBg)) return bodyBg;
    const htmlBg = doc.documentElement ? win.getComputedStyle(doc.documentElement).backgroundColor : '';
    if (isOpaqueBgColor(htmlBg)) return htmlBg;
    return '#ffffff';
  }

  function resolveSameOriginProbeUrl(rawUrl) {
    if (!rawUrl) return '';
    try {
      const parsed = new URL(rawUrl, window.location.origin);
      // Align http/https protocol when host matches to prevent mixed-content/same-origin rejection
      if (parsed.host === window.location.host && parsed.protocol !== window.location.protocol) {
        parsed.protocol = window.location.protocol;
      }
      if (parsed.origin !== window.location.origin) return '';
      return parsed.href;
    } catch (e) {
      return '';
    }
  }

  function probeSiteThemeStyle(force = false) {
    const rawTarget = trackingPageUrl || SB.siteUrl || '';
    const targetUrl = resolveSameOriginProbeUrl(rawTarget) || resolveSameOriginProbeUrl(SB.siteUrl || '');
    if (!targetUrl || typeof document === 'undefined' || !document.createElement || !document.body) return;
    if (siteThemeProbe.probing || (!force && siteThemeProbe.probedUrl === targetUrl)) return;

    siteThemeProbe.probing = true;
    setTrackingPreviewLoading(true);
    const frame = document.createElement('iframe');
    frame.setAttribute('aria-hidden', 'true');
    frame.tabIndex = -1;
    frame.style.cssText = 'position:fixed;width:1024px;height:768px;opacity:0;pointer-events:none;left:-9999px;top:-9999px;border:0;';

    let cleaned = false;
    const cleanup = () => {
      if (cleaned) return;
      cleaned = true;
      siteThemeProbe.probing = false;
      setTrackingPreviewLoading(false);
      if (frame.parentNode) frame.parentNode.removeChild(frame);
    };

    const timeoutId = setTimeout(cleanup, 7000);

    const extractFromFrame = () => {
      try {
        const win = frame.contentWindow;
        const doc = win && win.document;
        if (!doc || !doc.documentElement || !doc.body) return;

        const rootCs = win.getComputedStyle(doc.documentElement);
        const bodyCs = win.getComputedStyle(doc.body);

        // Strip any previously saved custom accent so Auto reflects true theme styles
        const trackWrap = doc.querySelector('.rh-track-wrap');
        if (trackWrap && trackWrap.style) {
          trackWrap.style.removeProperty('--rh-custom-accent');
        }
        const trackBox = doc.querySelector('.rh-track-search-box');
        const trackIc = doc.querySelector('.rh-track-ic');
        const trackBtn = doc.querySelector('.rh-track-btn');
        const trackInp = doc.querySelector('.rh-track-input');

        // 1. Theme CSS variables first (most reliable across WoodMart, Elementor, FSE, Astra, Flatsome, Kadence, Neve)
        let detectedAcc = '';
        const varNames = [
          '--wd-primary-color',
          '--e-global-color-primary',
          '--e-global-color-accent',
          '--wp--preset--color--primary',
          '--ast-global-color-0',
          '--flatsome-primary-color',
          '--global-palette1',
          '--nv-primary-accent',
          '--primary-color',
          '--color-primary',
          '--main-color',
          '--theme-palette-color-1'
        ];
        for (const vn of varNames) {
          const v = (rootCs.getPropertyValue(vn) || bodyCs.getPropertyValue(vn) || '').trim();
          if (isUsableThemeColor(v)) {
            detectedAcc = v;
            break;
          }
        }
        // Only trust .rh-track-ic color if it's NOT our own hardcoded #2563eb fallback
        if (!detectedAcc && trackIc) {
          const icCol = win.getComputedStyle(trackIc).color;
          if (isUsableThemeColor(icCol) && !isFallbackBlue(icCol)) detectedAcc = icCol;
        }

        // 2. Real CTA Button styles — prefer the actual .rh-track-btn on the page first (exact radius/shadow/color)
        let detectedBtnBg = '';
        let detectedBtnFg = '#ffffff';
        let detectedBtnRadius = '10px';
        let detectedBtnShadow = '';
        let detectedBtnBorder = '';
        const themeBtnCandidates = Array.from(doc.querySelectorAll(
          '.woocommerce .button.alt, .button.alt, .wp-element-button, .wp-block-button__link, .elementor-button, .btn-primary, a.button, button[type="submit"], input[type="submit"]'
        )).filter(el => el !== trackBtn && !el.closest('.rh-track-wrap'));

        let btnEl = null;
        if (trackBtn) {
          const tbBg = win.getComputedStyle(trackBtn).backgroundColor;
          if (isUsableThemeColor(tbBg) && !isFallbackBlue(tbBg)) btnEl = trackBtn;
        }
        if (!btnEl) {
          btnEl = themeBtnCandidates.find(el => {
            const bg = win.getComputedStyle(el).backgroundColor;
            return isUsableThemeColor(bg) && !isFallbackBlue(bg);
          });
        }
        if (!btnEl) {
          btnEl = themeBtnCandidates.find(el => isUsableThemeColor(win.getComputedStyle(el).backgroundColor)) || trackBtn;
        }
        if (btnEl) {
          const bCs = win.getComputedStyle(btnEl);
          if (isUsableThemeColor(bCs.backgroundColor)) detectedBtnBg = bCs.backgroundColor;
          if (bCs.color) detectedBtnFg = bCs.color;
          if (bCs.borderRadius && bCs.borderRadius !== '0px') detectedBtnRadius = bCs.borderRadius;
          if (bCs.boxShadow && bCs.boxShadow !== 'none') detectedBtnShadow = bCs.boxShadow;
          if (bCs.borderTopStyle && bCs.borderTopStyle !== 'none' && parseFloat(bCs.borderTopWidth) > 0) {
            detectedBtnBorder = `${bCs.borderTopWidth} ${bCs.borderTopStyle} ${bCs.borderTopColor}`;
          }
        }
        if (trackBtn && btnEl !== trackBtn) {
          const tCs = win.getComputedStyle(trackBtn);
          if (tCs.borderRadius && tCs.borderRadius !== '0px') detectedBtnRadius = tCs.borderRadius;
          if (tCs.boxShadow && tCs.boxShadow !== 'none') detectedBtnShadow = tCs.boxShadow;
        }

        if (!detectedAcc && detectedBtnBg && !isFallbackBlue(detectedBtnBg)) detectedAcc = detectedBtnBg;
        if (!detectedAcc) {
          const linkProbe = Array.from(doc.querySelectorAll('main a, article a, .entry-content a, header a, a'))
            .find(a => !a.closest('.rh-track-wrap') && isUsableThemeColor(win.getComputedStyle(a).color));
          if (linkProbe) {
            const lc = win.getComputedStyle(linkProbe).color;
            if (isUsableThemeColor(lc)) detectedAcc = lc;
          }
        }
        if (!detectedAcc && SB.themeAccent && isUsableThemeColor(SB.themeAccent)) {
          detectedAcc = SB.themeAccent;
        }

        // 3. Outer page canvas background behind tracking box
        const canvasAnchor = (trackWrap && trackWrap.parentElement)
          || doc.querySelector('main, #main, #content, .site-content, .entry-content, article')
          || doc.body;
        const finalBg = findCanvasBg(win, doc, canvasAnchor);
        const isLight = isLightRgb(finalBg);

        // Text color: verify it has proper contrast against finalBg
        let boxTextCol = ((trackWrap ? win.getComputedStyle(trackWrap).color : '') || bodyCs.color || '').trim();
        if (!boxTextCol || (isLight && isLightRgb(boxTextCol)) || (!isLight && !isLightRgb(boxTextCol))) {
          boxTextCol = isLight ? '#1f2937' : '#f4f4f5';
        }

        // 4. Card box surface & border
        let cardBg = '';
        let cardBorder = '';
        if (trackBox) {
          const tbCs = win.getComputedStyle(trackBox);
          if (tbCs.backgroundColor && tbCs.backgroundColor !== 'transparent' && !/rgba\(\s*0\s*,\s*0\s*,\s*0\s*,\s*0\s*\)/.test(tbCs.backgroundColor)) {
            cardBg = tbCs.backgroundColor;
          }
          if (tbCs.borderTopColor && !/rgba\(\s*0\s*,\s*0\s*,\s*0\s*,\s*0\s*\)/.test(tbCs.borderTopColor)) {
            cardBorder = tbCs.borderTopColor;
          }
        }
        if (!cardBg) {
          cardBg = isLight ? 'rgba(15, 23, 42, 0.035)' : 'rgba(255, 255, 255, 0.05)';
        }

        // 5. Text input surface & border
        let inputBg = '';
        let inputFg = '';
        let inputBorder = '';
        let inputRadius = '10px';
        const inpEl = trackInp || doc.querySelector('input.input-text, input[type="search"], input[type="text"]');
        if (inpEl) {
          const iCs = win.getComputedStyle(inpEl);
          if (iCs.backgroundColor && iCs.backgroundColor !== 'transparent' && !/rgba\(\s*0\s*,\s*0\s*,\s*0\s*,\s*0\s*\)/.test(iCs.backgroundColor)) {
            inputBg = iCs.backgroundColor;
          }
          if (iCs.color) inputFg = iCs.color;
          if (iCs.borderTopColor && !/rgba\(\s*0\s*,\s*0\s*,\s*0\s*,\s*0\s*\)/.test(iCs.borderTopColor)) {
            inputBorder = iCs.borderTopColor;
          }
          if (iCs.borderRadius && iCs.borderRadius !== '0px') inputRadius = iCs.borderRadius;
        }
        if (!inputBg) inputBg = isLight ? '#ffffff' : 'rgba(255, 255, 255, 0.06)';
        if (!inputFg) inputFg = isLight ? '#1f2937' : '#f4f4f5';

        const finalAcc = detectedAcc || SB.themeAccent || '#2563eb';
        const finalBtnBg = (detectedBtnBg && (!isFallbackBlue(detectedBtnBg) || isFallbackBlue(finalAcc)))
          ? detectedBtnBg
          : finalAcc;

        siteThemeProbe = {
          probing: false,
          probedUrl: targetUrl,
          accent: finalAcc,
          btnBg: finalBtnBg,
          btnFg: detectedBtnFg || '#ffffff',
          btnRadius: detectedBtnRadius || '10px',
          btnShadow: detectedBtnShadow || '',
          btnBorder: detectedBtnBorder || '',
          fontFamily: ((trackWrap ? win.getComputedStyle(trackWrap).fontFamily : '') || bodyCs.fontFamily || '').trim(),
          pageBg: finalBg,
          cardBg: cardBg,
          cardBorder: cardBorder,
          inputBg: inputBg,
          inputFg: inputFg,
          inputBorder: inputBorder,
          inputRadius: inputRadius,
          textColor: boxTextCol,
          isLightSurface: isLight
        };
        renderTrackingLivePreview();
      } catch (e) {
        /* ignore cross-origin or blocked frames */
      } finally {
        cleanup();
      }
    };

    frame.onload = () => {
      clearTimeout(timeoutId);
      setTimeout(extractFromFrame, 120);
    };

    frame.onerror = () => {
      clearTimeout(timeoutId);
      cleanup();
    };

    frame.src = targetUrl;
    document.body.appendChild(frame);
  }

  // The live preview stays blurred until the site's own styles have been read,
  // so the unstyled fallback is never shown to the admin.
  function setTrackingPreviewLoading(on) {
    const card = $('#trkLivePreviewCard');
    if (card) card.classList.toggle('is-loading', !!on);
  }

  function renderTrackingLivePreview() {
    const stage = $('#trkPreviewStage');
    if (!stage) return;

    const titleTxt = ($('#setTrackingTitle')?.value || '').trim() || 'پیگیری وضعیت سفارش';
    const subTxt = ($('#setTrackingSubtitle')?.value || '').trim() || 'برای مشاهده آخرین وضعیت پردازش و کد رهگیری پستی، شماره سفارش و شماره موبایل ثبت‌شده هنگام خرید را وارد نمایید.';
    const btnTxt = ($('#setTrackingBtnText')?.value || '').trim() || 'بررسی وضعیت سفارش';
    const colorMode = $('#setTrackingColorMode')?.value || 'auto';
    const autoAcc = siteThemeProbe.accent || SB.themeAccent || '#2563eb';
    const accColor = colorMode === 'custom' ? ($('#setTrackingAccent')?.value || '#2563eb') : autoAcc;
    const btnBg = colorMode === 'custom' ? accColor : (siteThemeProbe.btnBg || accColor);
    const btnFg = colorMode === 'custom' ? '#ffffff' : (siteThemeProbe.btnFg || '#ffffff');
    const btnRadius = siteThemeProbe.probedUrl ? (siteThemeProbe.btnRadius || '10px') : '9px';
    const radiusPx = ($('#setTrackingRadius')?.value || '16') + 'px';
    const allowInv = $('#setTrackingAllowInvoice') ? $('#setTrackingAllowInvoice').checked : true;
    const showItems = $('#setTrackingShowItems') ? $('#setTrackingShowItems').checked : true;
    const showNotes = $('#setTrackingShowNotes') ? $('#setTrackingShowNotes').checked : true;

    if (siteThemeProbe.probedUrl && siteThemeProbe.pageBg) {
      stage.style.setProperty('--tpv-stage-bg', siteThemeProbe.pageBg);
    } else {
      stage.style.removeProperty('--tpv-stage-bg');
    }

    let styleParts = [
      `--tpv-acc:${esc(accColor)}`,
      `--tpv-btn-bg:${esc(btnBg)}`,
      `--tpv-btn-fg:${esc(btnFg)}`,
      `--tpv-btn-r:${esc(btnRadius)}`,
      `--tpv-r:${esc(radiusPx)}`
    ];
    if (siteThemeProbe.btnShadow) styleParts.push(`--tpv-btn-shadow:${esc(siteThemeProbe.btnShadow)}`);
    if (siteThemeProbe.btnBorder) styleParts.push(`--tpv-btn-border:${esc(siteThemeProbe.btnBorder)}`);
    if (siteThemeProbe.probedUrl) {
      const fg = siteThemeProbe.textColor || '#1f2937';
      const isLight = siteThemeProbe.isLightSurface;
      styleParts.push(`--tpv-bg:${esc(siteThemeProbe.pageBg)}`);
      styleParts.push(`--tpv-card-bg:${esc(siteThemeProbe.cardBg || (isLight ? 'rgba(15,23,42,.045)' : 'rgba(255,255,255,.05)'))}`);
      styleParts.push(`--tpv-fg:${esc(fg)}`);
      styleParts.push(`--tpv-muted:${isLight ? 'rgba(15,23,42,.62)' : 'rgba(244,244,245,.66)'}`);
      styleParts.push(`--tpv-soft:${isLight ? 'rgba(15,23,42,.045)' : 'rgba(255,255,255,.05)'}`);
      styleParts.push(`--tpv-line:${esc(siteThemeProbe.cardBorder || (isLight ? 'rgba(15,23,42,.12)' : 'rgba(255,255,255,.14)'))}`);
      if (siteThemeProbe.inputBg) styleParts.push(`--tpv-inp-bg:${esc(siteThemeProbe.inputBg)}`);
      if (siteThemeProbe.inputFg) styleParts.push(`--tpv-inp-fg:${esc(siteThemeProbe.inputFg)}`);
      if (siteThemeProbe.inputBorder) styleParts.push(`--tpv-inp-line:${esc(siteThemeProbe.inputBorder)}`);
      if (siteThemeProbe.inputRadius) styleParts.push(`--tpv-inp-r:${esc(siteThemeProbe.inputRadius)}`);
      if (siteThemeProbe.fontFamily) {
        styleParts.push(`--tpv-font:${esc(siteThemeProbe.fontFamily)}`);
      }
    }
    const boxVars = styleParts.join(';');
    const btnDiffers = btnBg.toLowerCase() !== accColor.toLowerCase();
    const autoBadgeHtml = colorMode === 'auto'
      ? `<div class="trk-auto-badge"><span class="trk-auto-dot" style="background:${esc(accColor)}"></span>${btnDiffers ? `<span class="trk-auto-dot" style="background:${esc(btnBg)}"></span>` : ''}<span>استایل و رنگ زنده از پوسته سایت</span></div>`
      : '';

    if (trkPreviewMode === 'form') {
      stage.innerHTML = `
        <div class="tpv-box" style="${boxVars}">
          <div class="tpv-intro">
            <div class="tpv-ic">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
            </div>
            <div>
              <h4>${esc(titleTxt)}</h4>
              <p>${esc(subTxt)}</p>
            </div>
          </div>
          <div class="tpv-inputs">
            <div>
              <div class="tpv-lbl">شماره سفارش *</div>
              <div class="tpv-fake-inp" dir="ltr">مثلاً 204</div>
            </div>
            <div>
              <div class="tpv-lbl">شماره موبایل خریدار *</div>
              <div class="tpv-fake-inp" dir="ltr">مثلاً 09123456789</div>
            </div>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
            ${autoBadgeHtml || '<span></span>'}
            <span class="tpv-btn">${esc(btnTxt)}</span>
          </div>
        </div>
      `;
    } else {
      stage.innerHTML = `
        <div class="tpv-box" style="${boxVars};display:flex;flex-direction:column;gap:12px">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding-bottom:10px;border-bottom:1px solid var(--tpv-line, var(--border-soft))">
            <div>
              <b style="font-size:13.5px">سفارش #۲۰۴</b>
              <span class="badge" data-status="processing" style="margin-inline-start:6px">در حال آماده‌سازی</span>
            </div>
            ${allowInv ? `<span class="copy-btn">دانلود / چاپ فاکتور</span>` : ''}
          </div>
          <div class="tpv-steps">
            <div class="tpv-step done"><div class="tpv-dot">✓</div>ثبت سفارش</div>
            <div class="tpv-step done"><div class="tpv-dot">✓</div>تأیید پرداخت</div>
            <div class="tpv-step active"><div class="tpv-dot">۳</div>آماده‌سازی</div>
            <div class="tpv-step"><div class="tpv-dot">۴</div>تحویل پست</div>
          </div>
          <div class="tpv-tracking-card">
            <span>کد رهگیری مرسوله: <b dir="ltr" class="num">248900119988</b></span>
            <span class="tpv-btn" style="height:26px;padding:0 10px;font-size:10.5px">رهگیری پست ↗</span>
          </div>
          ${showNotes ? `<div class="tpv-note-card"><b>پیام فروشگاه:</b> بسته شما تحویل واحد ارسال گردید.</div>` : ''}
          ${showItems ? `<div style="padding-top:8px;border-top:1px solid var(--tpv-line, var(--border-soft));display:flex;justify-content:space-between;font-size:11.5px"><span>هدفون بی‌سیم سونی (× ۱)</span><b class="num">۸٬۵۰۰٬۰۰۰ ${esc(CURRENCY)}</b></div>` : ''}
          ${autoBadgeHtml}
        </div>
      `;
    }
  }

  $$('[data-trk-prev-tab]').forEach(btn => {
    btn.addEventListener('click', () => {
      trkPreviewMode = btn.dataset.trkPrevTab || 'form';
      $$('[data-trk-prev-tab]').forEach(b => b.classList.toggle('active', b === btn));
      renderTrackingLivePreview();
    });
  });

  $('#setTrackingColorMode')?.addEventListener('change', e => {
    const row = $('#trkCustomColorRow');
    if (row) row.hidden = e.target.value !== 'custom';
    renderTrackingLivePreview();
  });

  $$('[data-trk-swatch]').forEach(sw => {
    sw.addEventListener('click', () => {
      const hex = sw.dataset.trkSwatch;
      if ($('#setTrackingColorMode')) $('#setTrackingColorMode').value = 'custom';
      if ($('#trkCustomColorRow')) $('#trkCustomColorRow').hidden = false;
      if ($('#setTrackingAccent') && hex) $('#setTrackingAccent').value = hex;
      renderTrackingLivePreview();
    });
  });

  ['#setTrackingTitle', '#setTrackingSubtitle', '#setTrackingBtnText', '#setTrackingAccent', '#setTrackingRadius', '#setTrackingAllowInvoice', '#setTrackingShowItems', '#setTrackingShowNotes'].forEach(sel => {
    $(sel)?.addEventListener('input', renderTrackingLivePreview);
    $(sel)?.addEventListener('change', renderTrackingLivePreview);
  });

  $('#resetQuickNotesBtn')?.addEventListener('click', () => {
    if ($('#setQuickNotes')) {
      $('#setQuickNotes').value = DEFAULT_QUICK_NOTES.join('\n');
      toast('الگوهای پیش‌فرض یادداشت بازگردانی شد (برای ثبت نهایی ذخیره کنید)');
    }
  });

  $('#copyTrackingShortcodeBtn')?.addEventListener('click', e => {
    copyToClipboard('[rasadkhaneh_tracking]', e.currentTarget, 'شورت‌کد پیگیری سفارش');
  });

  $('#createTrackingPageBtn')?.addEventListener('click', async e => {
    const btn = e.currentTarget;
    try {
      btn.classList.add('is-busy');
      btn.disabled = true;
      const data = await api('rasadkhaneh_create_tracking_page', {});
      if (data.pageId && trkPageSel) {
        let existingOpt = trkPageSel.querySelector(`option[value="${data.pageId}"]`);
        if (!existingOpt) {
          trkPageSel.insertAdjacentHTML('beforeend', `<option value="${data.pageId}" data-url="${esc(data.url || '')}">${esc(data.title || 'پیگیری سفارش')} (#${faId(data.pageId)})</option>`);
        }
        trkPageSel.value = String(data.pageId);
      }
      syncTrackingPageStatusUi(data.url || '');
      toast(data.reused ? 'برگه پیگیری سفارش متصل شد ✓' : 'برگه «پیگیری سفارش» با موفقیت ساخته و فعال شد ✓');
    } catch (err) {
      console.error(err);
      toast(err.message || 'خطا در ساخت برگه پیگیری سفارش');
    } finally {
      btn.classList.remove('is-busy');
      btn.disabled = false;
    }
  });

  const automationSwitches = {
    tg_reply_tracking_enabled: ['#setTgReplyTracking', 1],
    tg_reply_complete_order: ['#setTgReplyComplete', 1],
    tg_receipt_enabled: ['#setTgReceiptEnabled', 1],
    tg_receipt_uploader: ['#setTgReceiptUploader', 0],
  };

  function syncSmsProviderFields() {
    const driver = $('#setSmsDriver')?.value || 'none';
    let hasFields = false;
    $$('[data-sms-drivers]').forEach(field => {
      const visible = field.dataset.smsDrivers.split(' ').includes(driver);
      field.hidden = !visible;
      field.querySelector('input').disabled = !visible;
      hasFields = hasFields || visible;
    });
    const fields = $('#smsProviderFields');
    if (fields) fields.hidden = !hasFields;
    const testTools = $('#smsTestTools');
    if (testTools) testTools.hidden = driver === 'none';
  }

  function applySettings(s, updatePerPageNow = false) {
    if (!s) return;
    if (updatePerPageNow && s.per_page && [8, 12, 20, 50].includes(+s.per_page)) {
      state.per = +s.per_page;
      const pp = $('#perPage');
      if (pp) pp.value = String(state.per);
    }
    if (s.sound_alert !== undefined && localStorage.getItem('rh-sound-alert') === null) {
      state.soundAlert = !!s.sound_alert;
    }
    syncSoundBtnUi();

    if (s.sender_phone !== undefined) storeInfo.phone = s.sender_phone;
    if (s.sender_address !== undefined && s.sender_address !== '') storeInfo.address = s.sender_address;

    const root = document.getElementById('rasadkhanehRoot');
    if (root && !localStorage.getItem('woo-density')) {
      root.dataset.density = s.compact ? 'compact' : 'comfortable';
      $('#densityBtn')?.setAttribute('aria-pressed', String(!!s.compact));
      syncDensityIcon(!!s.compact);
    }
    if (autoRefreshTimer) { clearInterval(autoRefreshTimer); autoRefreshTimer = null; }
    if (s.auto_refresh) {
      autoRefreshTimer = setInterval(() => {
        // Skip background tabs: each refresh hydrates orders and stats on the server.
        if (document.visibilityState !== 'visible') return;
        if (state.openId === null && state.section === 'orders') {
          fetchOrders();
          fetchStats();
        }
      }, 60000);
    }
    if (s.order_click_mode === 'page' || s.order_click_mode === 'drawer') {
      state.orderClickMode = s.order_click_mode;
    }
    if ($('#setPerPage')) $('#setPerPage').value = String(s.per_page || 8);
    if ($('#setOrderClickMode')) $('#setOrderClickMode').value = state.orderClickMode;
    if ($('#setAutoRefresh')) $('#setAutoRefresh').checked = !!s.auto_refresh;
    if ($('#setSoundAlert')) $('#setSoundAlert').checked = state.soundAlert;
    if ($('#setCompact')) $('#setCompact').checked = !!s.compact;
    if ($('#setReplaceWcMenu')) $('#setReplaceWcMenu').checked = s.replace_wc_menu !== undefined ? !!s.replace_wc_menu : true;
    if ($('#setSenderPhone')) $('#setSenderPhone').value = s.sender_phone || '';
    if ($('#setSenderAddress')) $('#setSenderAddress').value = s.sender_address || '';

    if ($('#setTrackingPageId')) $('#setTrackingPageId').value = String(s.tracking_page_id || 0);
    if ($('#setTrackingTitle') && s.tracking_title !== undefined) $('#setTrackingTitle').value = s.tracking_title || '';
    if ($('#setTrackingSubtitle') && s.tracking_subtitle !== undefined) $('#setTrackingSubtitle').value = s.tracking_subtitle || '';
    if ($('#setTrackingBtnText') && s.tracking_btn_text !== undefined) $('#setTrackingBtnText').value = s.tracking_btn_text || '';
    if ($('#setTrackingRadius') && s.tracking_radius !== undefined) $('#setTrackingRadius').value = String(s.tracking_radius || '16');
    if ($('#setTrackingInMyAccount')) $('#setTrackingInMyAccount').checked = s.tracking_in_myaccount !== undefined ? !!s.tracking_in_myaccount : true;
    if ($('#setTrackingAllowInvoice')) $('#setTrackingAllowInvoice').checked = s.tracking_allow_invoice !== undefined ? !!s.tracking_allow_invoice : true;
    if ($('#setTrackingShowItems')) $('#setTrackingShowItems').checked = s.tracking_show_items !== undefined ? !!s.tracking_show_items : true;
    if ($('#setTrackingShowNotes')) $('#setTrackingShowNotes').checked = s.tracking_show_notes !== undefined ? !!s.tracking_show_notes : true;

    const hasCustomAcc = !!(s.tracking_accent && /^#[0-9a-fA-F]{6}$/.test(s.tracking_accent));
    if ($('#setTrackingColorMode')) $('#setTrackingColorMode').value = hasCustomAcc ? 'custom' : 'auto';
    if ($('#trkCustomColorRow')) $('#trkCustomColorRow').hidden = !hasCustomAcc;
    if ($('#setTrackingAccent') && hasCustomAcc) $('#setTrackingAccent').value = s.tracking_accent;

    if (Array.isArray(s.quick_notes)) {
      state.quickNotes = s.quick_notes.slice();
    } else if (typeof s.quick_notes === 'string') {
      state.quickNotes = s.quick_notes.split(/\r?\n/).map(x => x.trim()).filter(Boolean);
    }
    if ($('#setQuickNotes')) {
      $('#setQuickNotes').value = (state.quickNotes || []).join('\n');
    }

    // Messenger Hub Settings UI Sync (Telegram, Bale, Eitaa, Rubika)
    if ($('#setTgEnabled')) $('#setTgEnabled').checked = !!s.tg_enabled;
    if ($('#setTgGroupToken') && s.tg_group_token !== undefined) $('#setTgGroupToken').value = s.tg_group_token || '';
    if ($('#setTgHubUrl') && s.tg_hub_url !== undefined) $('#setTgHubUrl').value = s.tg_hub_url || '';
    if ($('#setTgTopicOrders') && s.tg_topic_orders !== undefined) $('#setTgTopicOrders').value = s.tg_topic_orders || '';
    if ($('#setTgTopicStock') && s.tg_topic_stock !== undefined) $('#setTgTopicStock').value = s.tg_topic_stock || '';
    if ($('#setTgTopicReports') && s.tg_topic_reports !== undefined) $('#setTgTopicReports').value = s.tg_topic_reports || '';
    if ($('#setBaleEnabled')) $('#setBaleEnabled').checked = !!s.bale_enabled;
    if ($('#setBaleGroupToken') && s.bale_group_token !== undefined) $('#setBaleGroupToken').value = s.bale_group_token || '';
    if ($('#setEitaaEnabled')) $('#setEitaaEnabled').checked = !!s.eitaa_enabled;
    if ($('#setEitaaToken') && s.eitaa_token !== undefined) $('#setEitaaToken').value = s.eitaa_token || '';
    if ($('#setEitaaChatId') && s.eitaa_chat_id !== undefined) $('#setEitaaChatId').value = s.eitaa_chat_id || '';
    if ($('#setRubikaEnabled')) $('#setRubikaEnabled').checked = !!s.rubika_enabled;
    if ($('#setRubikaToken') && s.rubika_token !== undefined) $('#setRubikaToken').value = s.rubika_token || '';
    if ($('#setRubikaChatId') && s.rubika_chat_id !== undefined) $('#setRubikaChatId').value = s.rubika_chat_id || '';
    if ($('#setTgNotifyOrders')) $('#setTgNotifyOrders').checked = s.tg_notify_orders !== undefined ? !!s.tg_notify_orders : true;
    if (Array.isArray(s.tg_order_statuses)) {
      const selSet = new Set(s.tg_order_statuses);
      $$('[data-tg-st-chk]').forEach(chk => { chk.checked = selSet.has(chk.value); });
    }
    if ($('#setTgInlineButtons')) $('#setTgInlineButtons').checked = s.tg_inline_buttons !== undefined ? !!s.tg_inline_buttons : true;
    if ($('#setTgOrderShowItems')) $('#setTgOrderShowItems').checked = s.tg_order_show_items !== undefined ? !!s.tg_order_show_items : true;
    if ($('#setTgOrderShowAddress')) $('#setTgOrderShowAddress').checked = s.tg_order_show_address !== undefined ? !!s.tg_order_show_address : true;
    if ($('#setTgStockAlerts')) $('#setTgStockAlerts').checked = s.tg_stock_alerts !== undefined ? !!s.tg_stock_alerts : true;
    if ($('#setTgLowStockThreshold') && s.tg_low_stock_threshold !== undefined) $('#setTgLowStockThreshold').value = String(s.tg_low_stock_threshold || 5);
    if ($('#setTgAlertLowStock')) $('#setTgAlertLowStock').checked = s.tg_alert_low_stock !== undefined ? !!s.tg_alert_low_stock : true;
    if ($('#setTgAlertOutOfStock')) $('#setTgAlertOutOfStock').checked = s.tg_alert_out_of_stock !== undefined ? !!s.tg_alert_out_of_stock : true;
    if ($('#setTgRepDaily')) $('#setTgRepDaily').checked = !!s.tg_rep_daily;
    if ($('#setTgRepWeekly')) $('#setTgRepWeekly').checked = !!s.tg_rep_weekly;
    if ($('#setTgRepMonthly')) $('#setTgRepMonthly').checked = !!s.tg_rep_monthly;
    if ($('#setTgRepHour') && s.tg_rep_hour !== undefined) $('#setTgRepHour').value = String(s.tg_rep_hour ?? 22);
    Object.entries(automationSwitches).forEach(([key, [selector, fallback]]) => {
      const input = $(selector);
      if (input) input.checked = !!Number(s[key] ?? fallback);
    });
    const approveStatus = $('#setTgReceiptApproveStatus');
    if (approveStatus) approveStatus.value = s.tg_receipt_approve_status || 'processing';
    const smsDriver = $('#setSmsDriver');
    if (smsDriver && s.sms_driver !== undefined) smsDriver.value = s.sms_driver;
    $$('[data-sms-key]:not([data-sms-secret])').forEach(input => {
      const value = s[input.dataset.smsKey];
      if (value !== undefined) input.value = value;
    });
    syncSmsProviderFields();
    syncTelegramStatusBanner(s);

    syncTrackingPageStatusUi(trackingPageUrl);
    renderTrackingLivePreview();
  }

  function collectAllSettingsPayload() {
    const colorMode = $('#setTrackingColorMode')?.value || 'auto';
    const pickedTgStatuses = $$('[data-tg-st-chk]:checked').map(c => c.value);
    const botSettings = { tg_receipt_approve_status: $('#setTgReceiptApproveStatus')?.value || undefined };
    Object.entries(automationSwitches).forEach(([key, [selector]]) => {
      const input = $(selector);
      if (input) botSettings[key] = input.checked ? 1 : 0;
    });
    const smsSettings = { sms_driver: $('#setSmsDriver')?.value };
    $$('[data-sms-key]:enabled').forEach(input => {
      const value = input.value.trim();
      if (value || !input.hasAttribute('data-sms-secret')) smsSettings[input.dataset.smsKey] = value;
    });
    return {
      ...botSettings,
      ...smsSettings,
      per_page: $('#setPerPage')?.value || 8,
      order_click_mode: $('#setOrderClickMode')?.value || 'drawer',
      auto_refresh: $('#setAutoRefresh')?.checked ? 1 : 0,
      sound_alert: $('#setSoundAlert')?.checked ? 1 : 0,
      compact: $('#setCompact')?.checked ? 1 : 0,
      replace_wc_menu: $('#setReplaceWcMenu')?.checked ? 1 : 0,
      sender_phone: $('#setSenderPhone')?.value.trim() || '',
      sender_address: $('#setSenderAddress')?.value.trim() || '',
      tracking_page_id: $('#setTrackingPageId')?.value || 0,
      tracking_title: $('#setTrackingTitle')?.value.trim() || '',
      tracking_subtitle: $('#setTrackingSubtitle')?.value.trim() || '',
      tracking_btn_text: $('#setTrackingBtnText')?.value.trim() || '',
      tracking_radius: $('#setTrackingRadius')?.value || '16',
      tracking_in_myaccount: $('#setTrackingInMyAccount')?.checked ? 1 : 0,
      tracking_allow_invoice: $('#setTrackingAllowInvoice')?.checked ? 1 : 0,
      tracking_show_items: $('#setTrackingShowItems')?.checked ? 1 : 0,
      tracking_show_notes: $('#setTrackingShowNotes')?.checked ? 1 : 0,
      tracking_accent: colorMode === 'custom' ? ($('#setTrackingAccent')?.value || '') : '',
      quick_notes: $('#setQuickNotes')?.value ?? '',
      tg_enabled: $('#setTgEnabled')?.checked ? 1 : 0,
      tg_group_token: $('#setTgGroupToken')?.value.trim() || '',
      tg_hub_url: $('#setTgHubUrl')?.value.trim() || '',
      tg_topic_orders: $('#setTgTopicOrders')?.value.trim() || '',
      tg_topic_stock: $('#setTgTopicStock')?.value.trim() || '',
      tg_topic_reports: $('#setTgTopicReports')?.value.trim() || '',
      bale_enabled: $('#setBaleEnabled')?.checked ? 1 : 0,
      bale_group_token: $('#setBaleGroupToken')?.value.trim() || '',
      eitaa_enabled: $('#setEitaaEnabled')?.checked ? 1 : 0,
      eitaa_token: $('#setEitaaToken')?.value.trim() || '',
      eitaa_chat_id: ($('#setEitaaChatId')?.value.trim() || '').replace(/^@+/, ''),
      rubika_enabled: $('#setRubikaEnabled')?.checked ? 1 : 0,
      rubika_token: $('#setRubikaToken')?.value.trim() || '',
      rubika_chat_id: $('#setRubikaChatId')?.value.trim() || '',
      tg_notify_orders: $('#setTgNotifyOrders')?.checked ? 1 : 0,
      tg_order_statuses: pickedTgStatuses.length ? pickedTgStatuses : ['__none__'],
      tg_inline_buttons: $('#setTgInlineButtons')?.checked ? 1 : 0,
      tg_order_show_items: $('#setTgOrderShowItems')?.checked ? 1 : 0,
      tg_order_show_address: $('#setTgOrderShowAddress')?.checked ? 1 : 0,
      tg_stock_alerts: $('#setTgStockAlerts')?.checked ? 1 : 0,
      tg_low_stock_threshold: $('#setTgLowStockThreshold')?.value || 5,
      tg_alert_low_stock: $('#setTgAlertLowStock')?.checked ? 1 : 0,
      tg_alert_out_of_stock: $('#setTgAlertOutOfStock')?.checked ? 1 : 0,
      tg_rep_daily: $('#setTgRepDaily')?.checked ? 1 : 0,
      tg_rep_weekly: $('#setTgRepWeekly')?.checked ? 1 : 0,
      tg_rep_monthly: $('#setTgRepMonthly')?.checked ? 1 : 0,
      tg_rep_hour: $('#setTgRepHour')?.value ?? 22,
    };
  }

  async function submitUnifiedSettings(msgSelector, successToast) {
    const msg = $(msgSelector);
    if (msg) msg.textContent = 'در حال ذخیره…';
    try {
      const payload = collectAllSettingsPayload();
      const data = await api('rasadkhaneh_save_settings', payload);
      $$('[data-sms-secret]').forEach(input => { input.value = ''; });
      if (data.trackingPageUrl !== undefined) trackingPageUrl = data.trackingPageUrl;
      localStorage.removeItem('woo-density');
      localStorage.setItem('rh-sound-alert', payload.sound_alert ? '1' : '0');
      state.soundAlert = !!payload.sound_alert;
      applySettings(data.settings || payload, true);
      if (msg) msg.textContent = 'ذخیره شد ✓';
      toast(successToast || 'تنظیمات با موفقیت ذخیره شد');
      state.page = 1;
      fetchOrders();
    } catch (err) {
      console.error(err);
      if (msg) msg.textContent = 'خطا در ذخیره تنظیمات';
      toast(err.message || 'خطا در ذخیره تنظیمات');
    }
  }

  $('#rhSettingsForm')?.addEventListener('submit', e => {
    e.preventDefault();
    submitUnifiedSettings('#rhSettingsMsg', 'تنظیمات رصدخانه ذخیره شد ✓');
  });

  $('#rhTrackingSettingsForm')?.addEventListener('submit', e => {
    e.preventDefault();
    submitUnifiedSettings('#rhTrackingSettingsMsg', 'تنظیمات ظاهری و فنی پیگیری سفارش ذخیره شد ✓');
  });

  $('#rhTelegramSettingsForm')?.addEventListener('submit', e => {
    e.preventDefault();
    submitUnifiedSettings('#rhTelegramSettingsMsg', 'تنظیمات پیام‌رسان‌ها ذخیره شد ✓');
  });

  $('#setSmsDriver')?.addEventListener('change', syncSmsProviderFields);
  $('#testSmsBtn')?.addEventListener('click', async e => {
    const button = e.currentTarget;
    const input = $('#testSmsPhone');
    const phone = input.value.trim();
    if (!phone) {
      toast('شماره گیرنده آزمایشی را وارد کنید');
      input.focus();
      return;
    }
    button.disabled = true;
    button.classList.add('is-busy');
    try {
      const data = await api('rasadkhaneh_test_sms', { phone });
      toast(data.message);
    } catch (err) {
      toast(err.message || 'خطا در ارسال پیامک آزمایشی');
    } finally {
      button.disabled = false;
      button.classList.remove('is-busy');
    }
  });

  // Restore theme & density on boot
  const root = document.getElementById('rasadkhanehRoot');
  if (root) {
    if (localStorage.getItem('woo-theme') === 'dark') {
      root.dataset.theme = 'dark';
      const ic = $('#themeIcon');
      if (ic) ic.innerHTML = '<circle cx="12" cy="12" r="4.2"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M19 5l-1.5 1.5M6.5 17.5L5 19"/>';
    }
    const savedDensity = localStorage.getItem('woo-density');
    const isComp = savedDensity === 'compact' || (!savedDensity && initSettings.compact);
    if (isComp) {
      root.dataset.density = 'compact';
      $('#densityBtn')?.setAttribute('aria-pressed', 'true');
      syncDensityIcon(true);
    }
  }

  // Resize observer for charts
  let kpiResizeTimer;
  if (typeof ResizeObserver !== 'undefined') {
    const contentEl = $('.content');
    if (contentEl) new ResizeObserver(() => {
      clearTimeout(kpiResizeTimer);
      kpiResizeTimer = setTimeout(() => {
        if (state.section === 'orders') renderKpiCharts();
        else if (state.section === 'reports' && state.reportData) renderReports(state.reportData);
      }, 140);
    }).observe(contentEl);
  }

  /* ================= Boot ================= */
  applySettings(initSettings, true);
  applyColumnVisibility();
  renderChips();
  renderKpiCharts();
  fetchStats();
  fetchOrders();

  // Initial section/order routing runs after all modules & role permissions initialize (bottom of IIFE).

  /* ==================== Receipt Lightbox, Reject Reason & C2C Settings ==================== */
  function openReceiptLightbox(url, title) {
    const lb = $('#rhReceiptLightbox');
    const img = $('#rhLightboxImg');
    const ext = $('#rhLightboxExtLink');
    const ttl = $('#rhLightboxTitle');
    const stg = $('#rhLightboxStage');
    if (!lb || !img || !url) return;
    img.src = url;
    if (ext) ext.href = url;
    if (ttl) ttl.textContent = title || 'تصویر فیش واریزی';
    if (stg) stg.classList.remove('is-zoomed');
    const zb = $('#rhLightboxZoomBtn');
    if (zb) zb.textContent = 'بزرگنمایی';
    lb.hidden = false;
  }

  function closeReceiptLightbox() {
    const lb = $('#rhReceiptLightbox');
    if (lb) lb.hidden = true;
  }

  document.addEventListener('click', e => {
    const lbTrigger = e.target.closest('[data-receipt-lightbox]');
    if (lbTrigger) {
      e.preventDefault();
      openReceiptLightbox(lbTrigger.dataset.receiptLightbox, lbTrigger.dataset.receiptTitle);
      return;
    }
    if (e.target.closest('[data-close-lightbox]')) {
      closeReceiptLightbox();
      return;
    }
    if (e.target.closest('#rhLightboxZoomBtn') || e.target.id === 'rhLightboxImg') {
      const stg = $('#rhLightboxStage');
      const zb = $('#rhLightboxZoomBtn');
      if (stg) {
        const zoomed = stg.classList.toggle('is-zoomed');
        if (zb) zb.textContent = zoomed ? 'کوچک‌نمایی' : 'بزرگنمایی';
      }
      return;
    }
    const toggleRej = e.target.closest('[data-receipt-toggle-reject]');
    if (toggleRej) {
      const card = toggleRej.closest('.od-receipt-card');
      const box = card ? card.querySelector('[data-reject-box]') : null;
      if (box) {
        box.hidden = !box.hidden;
        if (!box.hidden) box.querySelector('[data-reject-reason-input]')?.focus();
      }
      return;
    }
    const chip = e.target.closest('[data-reject-chip]');
    if (chip) {
      const box = chip.closest('[data-reject-box]');
      const inp = box ? box.querySelector('[data-reject-reason-input]') : null;
      if (inp) inp.value = chip.dataset.rejectChip || '';
      return;
    }
    // Support receipt approve/reject on full Order Detail page as well
    const odReceiptBtn = e.target.closest('#section-order-detail [data-receipt-decision]');
    if (odReceiptBtn) {
      reviewDrawerReceipt(odReceiptBtn);
    }
  });

  // Card-to-Card Settings Manager
  function createC2cCardRowHtml(card = {}) {
    return `
      <div class="rh-c2c-card-row" data-c2c-card-row>
        <input type="text" class="rh-ctl-input num" dir="ltr" data-c2c-field="card_number" maxlength="19" placeholder="شماره کارت ۱۶ رقمی" value="${esc(card.card_number || '')}">
        <input type="text" class="rh-ctl-input" data-c2c-field="holder_name" placeholder="نام صاحب حساب" value="${esc(card.holder_name || '')}">
        <input type="text" class="rh-ctl-input" data-c2c-field="bank_name" placeholder="نام بانک (مثلاً ملت)" value="${esc(card.bank_name || '')}">
        <input type="text" class="rh-ctl-input num" dir="ltr" data-c2c-field="iban" maxlength="26" placeholder="شبا (اختیاری: IR...)" value="${esc(card.iban || '')}">
        <button type="button" class="icon-btn" data-c2c-remove-card title="حذف کارت" aria-label="حذف کارت">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
      </div>`;
  }

  function renderC2cCardsList(cards) {
    const list = $('#c2cCardsList');
    if (!list) return;
    if (!cards || !cards.length) {
      list.innerHTML = '<div class="rh-c2c-empty-hint">هنوز کارتی ثبت نشده است. روی «+ افزودن کارت بانکی» کلیک کنید (در صورت خالی بودن، حساب‌های انتقال بانکی ووکامرس نمایش داده می‌شوند).</div>';
      return;
    }
    list.innerHTML = cards.map(createC2cCardRowHtml).join('');
  }

  async function loadC2cSettings() {
    if (!$('#rhC2cSettingsForm') || !canCap('rh_manage_settings')) return;
    try {
      const data = await api('rasadkhaneh_get_c2c_settings');
      const s = data.settings || {};
      if ($('#c2cEnabled')) $('#c2cEnabled').checked = !!Number(s.enabled);
      if ($('#c2cTitle')) $('#c2cTitle').value = s.gateway_title || '';
      if ($('#c2cDesc')) $('#c2cDesc').value = s.gateway_description || '';
      if ($('#c2cInstructions')) $('#c2cInstructions').value = s.instructions || '';
      if ($('#c2cDeadline')) $('#c2cDeadline').value = String(s.deadline_hours ?? 24);
      if ($('#c2cShowRef')) $('#c2cShowRef').checked = !!Number(s.show_ref_fields ?? 1);
      if ($('#c2cRequireRef')) $('#c2cRequireRef').checked = !!Number(s.require_ref);
      if ($('#c2cShowThankyou')) $('#c2cShowThankyou').checked = !!Number(s.show_on_thankyou ?? 1);
      if ($('#c2cShowTracking')) $('#c2cShowTracking').checked = !!Number(s.show_on_tracking ?? 1);
      if ($('#c2cShowMyaccount')) $('#c2cShowMyaccount').checked = !!Number(s.show_on_myaccount ?? 1);
      if ($('#c2cShowBacs')) $('#c2cShowBacs').checked = !!Number(s.show_on_bacs ?? 1);
      if ($('#c2cHideDetails')) $('#c2cHideDetails').checked = !!Number(s.hide_details_before_upload ?? 1);
      if ($('#c2cAwaitingTitle')) $('#c2cAwaitingTitle').value = s.awaiting_page_title || '';
      if ($('#c2cPendingTitle')) $('#c2cPendingTitle').value = s.pending_title || '';
      if ($('#c2cPendingMsg')) $('#c2cPendingMsg').value = s.pending_message || '';
      if ($('#c2cAccentColor')) $('#c2cAccentColor').value = s.accent_color || '';
      if ($('#c2cAccentPicker') && /^#[0-9a-f]{6}$/i.test(s.accent_color || '')) {
        $('#c2cAccentPicker').value = s.accent_color;
      }
      renderC2cCardsList(Array.isArray(s.cards) ? s.cards : []);
      if (typeof window.__rhRefreshSettingsPills === 'function') window.__rhRefreshSettingsPills();
    } catch (_) {}
  }

  (function bindC2cSettingsForm() {
    const form = $('#rhC2cSettingsForm');
    if (!form) return;
    const list = $('#c2cCardsList');
    const addBtn = $('#c2cAddCardBtn');
    const accentPicker = $('#c2cAccentPicker');
    const accentInput = $('#c2cAccentColor');
    const accentReset = $('#c2cAccentResetBtn');

    if (accentPicker && accentInput) {
      accentPicker.addEventListener('input', () => { accentInput.value = accentPicker.value; });
      accentInput.addEventListener('input', () => {
        const v = accentInput.value.trim();
        if (/^#[0-9a-f]{6}$/i.test(v)) accentPicker.value = v;
      });
    }
    if (accentReset && accentInput) {
      accentReset.addEventListener('click', () => { accentInput.value = ''; });
    }

    if (addBtn && list) {
      addBtn.addEventListener('click', () => {
        const empty = list.querySelector('.rh-c2c-empty-hint');
        if (empty) empty.remove();
        if (list.querySelectorAll('[data-c2c-card-row]').length >= 6) {
          toast('حداکثر ۶ کارت بانکی می‌توانید ثبت کنید.');
          return;
        }
        list.insertAdjacentHTML('beforeend', createC2cCardRowHtml());
      });
    }

    if (list) {
      list.addEventListener('click', e => {
        const rm = e.target.closest('[data-c2c-remove-card]');
        if (!rm) return;
        rm.closest('[data-c2c-card-row]')?.remove();
        if (!list.querySelector('[data-c2c-card-row]')) renderC2cCardsList([]);
      });
    }

    form.addEventListener('submit', async e => {
      e.preventDefault();
      const saveBtn = $('#c2cSaveBtn');
      const msgEl = $('#c2cSaveMsg');
      const cards = [];
      form.querySelectorAll('[data-c2c-card-row]').forEach(row => {
        const card_number = row.querySelector('[data-c2c-field="card_number"]')?.value.trim() || '';
        const holder_name = row.querySelector('[data-c2c-field="holder_name"]')?.value.trim() || '';
        const bank_name = row.querySelector('[data-c2c-field="bank_name"]')?.value.trim() || '';
        const iban = row.querySelector('[data-c2c-field="iban"]')?.value.trim() || '';
        if (card_number || iban || holder_name) cards.push({ card_number, holder_name, bank_name, iban });
      });
      const payload = {
        enabled: $('#c2cEnabled')?.checked ? 1 : 0,
        gateway_title: $('#c2cTitle')?.value.trim() || '',
        gateway_description: $('#c2cDesc')?.value.trim() || '',
        instructions: $('#c2cInstructions')?.value.trim() || '',
        deadline_hours: Number($('#c2cDeadline')?.value ?? 24),
        show_ref_fields: $('#c2cShowRef')?.checked ? 1 : 0,
        require_ref: $('#c2cRequireRef')?.checked ? 1 : 0,
        show_on_thankyou: $('#c2cShowThankyou')?.checked ? 1 : 0,
        show_on_tracking: $('#c2cShowTracking')?.checked ? 1 : 0,
        show_on_myaccount: $('#c2cShowMyaccount')?.checked ? 1 : 0,
        show_on_bacs: $('#c2cShowBacs')?.checked ? 1 : 0,
        hide_details_before_upload: $('#c2cHideDetails')?.checked ? 1 : 0,
        awaiting_page_title: $('#c2cAwaitingTitle')?.value.trim() || '',
        pending_title: $('#c2cPendingTitle')?.value.trim() || '',
        pending_message: $('#c2cPendingMsg')?.value.trim() || '',
        accent_color: $('#c2cAccentColor')?.value.trim() || '',
        cards,
      };
      if (saveBtn) saveBtn.disabled = true;
      if (msgEl) msgEl.textContent = 'در حال ذخیره…';
      try {
        const data = await api('rasadkhaneh_save_c2c_settings', { payload: JSON.stringify(payload) });
        renderC2cCardsList(data.settings?.cards || []);
        if (typeof window.__rhRefreshSettingsPills === 'function') window.__rhRefreshSettingsPills();
        if (msgEl) msgEl.textContent = 'ذخیره شد ✓';
        toast(data.message || 'تنظیمات کارت‌به‌کارت ذخیره شد.');
        setTimeout(() => { if (msgEl) msgEl.textContent = ''; }, 3000);
      } catch (err) {
        if (msgEl) msgEl.textContent = '';
        toast(err.message || 'خطا در ذخیره تنظیمات کارت‌به‌کارت');
      } finally {
        if (saveBtn) saveBtn.disabled = false;
      }
    });

    loadC2cSettings();
  })();

  /* ================= Settings Accordion UX & Live Status Pills ================= */
  (function initSettingsAccordions() {
    const section = $('#section-settings');
    if (!section) return;

    function setAccOpen(acc, open) {
      if (!acc) return;
      const trigger = acc.querySelector(':scope > [data-stg-acc-toggle]');
      const isCurrentlyOpen = acc.classList.contains('is-open');
      if (isCurrentlyOpen === open) return;
      if (open) {
        acc.classList.add('is-open');
        if (trigger) trigger.setAttribute('aria-expanded', 'true');
      } else {
        acc.classList.remove('is-settled');
        acc.classList.remove('is-open');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
      }
    }

    function syncToggleAllLabel() {
      const btn = $('#stgToggleAllBtn');
      if (!btn) return;
      const topAccs = [...section.querySelectorAll('.stg-acc:not([data-stg-nested])')];
      const allOpen = topAccs.length > 0 && topAccs.every(a => a.classList.contains('is-open'));
      btn.textContent = allOpen ? 'بستن همه' : 'باز کردن همه';
    }

    section.addEventListener('transitionend', e => {
      if (e.propertyName !== 'grid-template-rows') return;
      const acc = e.target.closest('.stg-acc');
      if (acc && acc.classList.contains('is-open')) {
        acc.classList.add('is-settled');
      }
    });

    section.addEventListener('click', e => {
      const trigger = e.target.closest('[data-stg-acc-toggle]');
      if (!trigger || !section.contains(trigger)) return;
      if (e.target.closest('button, a, input, label, .rh-tip')) return;
      const acc = trigger.closest('.stg-acc');
      if (!acc) return;
      setAccOpen(acc, !acc.classList.contains('is-open'));
      syncToggleAllLabel();
    });

    section.addEventListener('keydown', e => {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      const trigger = e.target.closest('[data-stg-acc-toggle]');
      if (!trigger || e.target !== trigger) return;
      e.preventDefault();
      const acc = trigger.closest('.stg-acc');
      if (!acc) return;
      setAccOpen(acc, !acc.classList.contains('is-open'));
      syncToggleAllLabel();
    });

    $('#stgToggleAllBtn')?.addEventListener('click', () => {
      const topAccs = [...section.querySelectorAll('.stg-acc:not([data-stg-nested])')];
      const shouldOpen = !topAccs.every(a => a.classList.contains('is-open'));
      topAccs.forEach(acc => setAccOpen(acc, shouldOpen));
      syncToggleAllLabel();
    });

    function toFaDigits(v) {
      return String(v).replace(/[0-9]/g, d => '۰۱۲۳۴۵۶۷۸۹'[Number(d)]);
    }

    function refreshSettingsPills() {
      // 1. Workspace pill
      const wsPill = $('#stgPillWorkspace');
      if (wsPill) {
        const perPage = $('#setPerPage')?.value || '20';
        const mode = $('#setOrderClickMode')?.value === 'page' ? 'صفحه اختصاصی' : 'منوی کناری';
        wsPill.textContent = `${toFaDigits(perPage)} سفارش · ${mode}`;
      }

      // 2. Live sync pill
      const livePill = $('#stgPillLive');
      if (livePill) {
        const autoRef = !!$('#setAutoRefresh')?.checked;
        const sound = !!$('#setSoundAlert')?.checked;
        if (autoRef && sound) {
          livePill.textContent = 'پایش و زنگ فعال';
          livePill.className = 'stg-acc-pill is-on';
        } else if (autoRef) {
          livePill.textContent = 'پایش خودکار فعال';
          livePill.className = 'stg-acc-pill is-on';
        } else if (sound) {
          livePill.textContent = 'فقط زنگ فعال';
          livePill.className = 'stg-acc-pill';
        } else {
          livePill.textContent = 'غیرفعال';
          livePill.className = 'stg-acc-pill is-off';
        }
      }

      // 3. Sender pill
      const senderPill = $('#stgPillSender');
      if (senderPill) {
        const hasPhone = !!$('#setSenderPhone')?.value.trim();
        const hasAddr = !!$('#setSenderAddress')?.value.trim();
        if (hasPhone || hasAddr) {
          senderPill.textContent = 'سفارشی‌سازی شده';
          senderPill.className = 'stg-acc-pill is-on';
        } else {
          senderPill.textContent = 'خودکار از ووکامرس';
          senderPill.className = 'stg-acc-pill is-off';
        }
      }

      // 4. Quick notes pill
      const notesPill = $('#stgPillNotes');
      if (notesPill) {
        const lines = ($('#setQuickNotes')?.value || '').split(/\r?\n/).map(s => s.trim()).filter(Boolean);
        notesPill.textContent = lines.length ? `${toFaDigits(lines.length)} الگو` : 'خالی';
      }

      // 4b. Universal SMS Gateway pill & unconfigured banner
      const smsPill = $('#stgPillSms');
      const smsDrv = $('#setSmsDriver')?.value || 'none';
      const smsDrvNames = {
        none: 'غیرفعال',
        pwoosms: 'پیامک ووکامرس فارسی',
        ippanel: 'IPPanel',
        kavenegar: 'کاوه‌نگار',
        melipayamak: 'ملی‌پیامک',
        webhook: 'وب‌هوک HTTPS',
      };
      if (smsPill) {
        if (smsDrv && smsDrv !== 'none') {
          smsPill.textContent = `${smsDrvNames[smsDrv] || smsDrv} · فعال`;
          smsPill.className = 'stg-acc-pill is-on';
        } else {
          smsPill.textContent = 'غیرفعال';
          smsPill.className = 'stg-acc-pill is-off';
        }
      }
      const unconfBanner = $('#smsNotConfiguredBanner');
      if (unconfBanner) unconfBanner.hidden = !!(smsDrv && smsDrv !== 'none');

      // 5. Card-to-Card pill
      const c2cPill = $('#c2cStatusPill');
      if (c2cPill) {
        const enabled = !!$('#c2cEnabled')?.checked;
        const cardsCount = section.querySelectorAll('#c2cCardsList [data-c2c-card-row]').length;
        if (enabled) {
          c2cPill.textContent = cardsCount > 0 ? `فعال · ${toFaDigits(cardsCount)} کارت` : 'فعال · کارت از ووکامرس';
          c2cPill.className = 'stg-acc-pill is-on';
        } else {
          c2cPill.textContent = 'غیرفعال';
          c2cPill.className = 'stg-acc-pill is-off';
        }
      }
    }

    window.__rhRefreshSettingsPills = refreshSettingsPills;

    section.addEventListener('change', refreshSettingsPills);
    section.addEventListener('input', e => {
      if (e.target.matches('#setSenderPhone, #setSenderAddress, #setQuickNotes')) refreshSettingsPills();
    });
    $('#c2cAddCardBtn')?.addEventListener('click', () => setTimeout(refreshSettingsPills, 20));
    $('#resetQuickNotesBtn')?.addEventListener('click', () => setTimeout(refreshSettingsPills, 20));
    $('#c2cCardsList')?.addEventListener('click', e => {
      if (e.target.closest('[data-c2c-remove-card]')) setTimeout(refreshSettingsPills, 20);
    });

    syncToggleAllLabel();
    refreshSettingsPills();
  })();

  /* ================= SMS Logs & Resend ================= */
  (function initSmsLogs() {
    const card = $('#smsLogsCard');
    const body = $('#smsLogsBody');
    if (!card || !body) return;

    const smsState = {
      status: 'all',
      event: 'all',
      search: '',
      page: 1,
      perPage: 10,
      loading: false,
    };

    function toFaDigits(v) {
      return String(v).replace(/[0-9]/g, d => '۰۱۲۳۴۵۶۷۸۹'[Number(d)]);
    }

    async function fetchSmsLogs() {
      if (smsState.loading) return;
      smsState.loading = true;
      body.innerHTML = '<tr><td colspan="7" class="sms-log-empty">در حال بارگذاری…</td></tr>';
      try {
        const data = await api('rasadkhaneh_get_sms_logs', {
          status: smsState.status,
          event: smsState.event,
          search: smsState.search,
          page: smsState.page,
          per_page: smsState.perPage,
        });
        renderSmsLogs(data);
      } catch (err) {
        body.innerHTML = `<tr><td colspan="7" class="sms-log-empty">${esc(err.message || 'خطا در دریافت لاگ پیامک‌ها')}</td></tr>`;
      } finally {
        smsState.loading = false;
      }
    }

    function renderSmsLogs(data) {
      const items = Array.isArray(data?.items) ? data.items : [];
      const stats = data?.stats || { all: 0, sent: 0, failed: 0 };

      if ($('#smsCntAll')) $('#smsCntAll').textContent = `(${toFaDigits(stats.all || 0)})`;
      if ($('#smsCntFailed')) $('#smsCntFailed').textContent = `(${toFaDigits(stats.failed || 0)})`;
      if ($('#smsCntSent')) $('#smsCntSent').textContent = `(${toFaDigits(stats.sent || 0)})`;

      const pill = $('#smsLogsSummaryPill');
      if (pill) {
        if (stats.failed > 0) {
          pill.textContent = `${toFaDigits(stats.failed)} ناموفق از ${toFaDigits(stats.all)}`;
          pill.className = 'stg-acc-pill is-off';
        } else {
          pill.textContent = `${toFaDigits(stats.all)} پیامک`;
          pill.className = stats.all > 0 ? 'stg-acc-pill is-on' : 'stg-acc-pill';
        }
      }

      const bulkBtn = $('#smsLogResendFailedBtn');
      if (bulkBtn) bulkBtn.hidden = !(stats.failed > 0);

      if (!items.length) {
        body.innerHTML = '<tr><td colspan="7" class="sms-log-empty">هنوز پیامکی با این فیلتر ثبت نشده است.</td></tr>';
      } else {
        body.innerHTML = items.map(row => {
          const isSent = row.status === 'sent';
          const ordCell = row.order_id > 0
            ? `<button type="button" class="copy-btn" data-sms-open-order="${row.order_id}">#${esc(toFaDigits(row.order_number || row.order_id))}</button>`
            : '<span class="muted">—</span>';
          const retryTag = row.retry_count > 0
            ? `<span class="sms-log-retry-tag">ارسال مجدد: ${toFaDigits(row.retry_count)} بار</span>`
            : '';
          return `
            <tr>
              <td class="num" style="white-space:nowrap">${esc(toFaDigits(row.date_label || ''))}</td>
              <td>${ordCell}</td>
              <td class="num" dir="ltr" style="text-align:right;white-space:nowrap">${esc(row.phone || '—')}</td>
              <td>
                <div style="font-weight:700;font-size:12px">${esc(row.event_label || row.event)}</div>
                <div class="muted" style="font-size:11px">${esc(row.driver_label || row.driver)}</div>
              </td>
              <td>
                <div class="sms-log-msg" title="برای مشاهده متن کامل کلیک کنید">${esc(row.message || '—')}</div>
              </td>
              <td>
                <span class="sms-log-badge ${isSent ? 'is-sent' : 'is-failed'}">${isSent ? 'ارسال شد' : 'ناموفق'}</span>
                ${retryTag}
                ${!isSent && row.error_message ? `<div class="sms-log-err">${esc(row.error_message)}</div>` : ''}
              </td>
              <td style="white-space:nowrap">
                <button type="button" class="btn" style="height:30px;padding:0 10px;font-size:11.5px" data-sms-resend="${row.id}">ارسال مجدد ↻</button>
              </td>
            </tr>
          `;
        }).join('');
      }

      const pag = $('#smsLogsPag');
      if (pag) {
        const total = Number(data?.total || 0);
        const page = Number(data?.page || 1);
        const pages = Number(data?.pages || 1);
        if (pages <= 1) {
          pag.innerHTML = total ? `<span class="muted" style="font-size:11.5px">نمایش ${toFaDigits(items.length)} از ${toFaDigits(total)} رکورد</span>` : '';
        } else {
          pag.innerHTML = `
            <span class="muted" style="font-size:11.5px">صفحه ${toFaDigits(page)} از ${toFaDigits(pages)} (${toFaDigits(total)} رکورد)</span>
            <div style="display:flex;gap:6px">
              <button type="button" class="btn" style="height:30px;padding:0 10px;font-size:11.5px" data-sms-page="${page - 1}" ${page <= 1 ? 'disabled' : ''}>قبلی</button>
              <button type="button" class="btn" style="height:30px;padding:0 10px;font-size:11.5px" data-sms-page="${page + 1}" ${page >= pages ? 'disabled' : ''}>بعدی</button>
            </div>
          `;
        }
      }
    }

    card.addEventListener('click', async e => {
      const msgBox = e.target.closest('.sms-log-msg');
      if (msgBox) {
        msgBox.classList.toggle('is-expanded');
        return;
      }

      const statusBtn = e.target.closest('[data-sms-status]');
      if (statusBtn) {
        smsState.status = statusBtn.dataset.smsStatus || 'all';
        smsState.page = 1;
        $$('[data-sms-status]', card).forEach(b => {
          const on = b === statusBtn;
          b.classList.toggle('active', on);
          b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        fetchSmsLogs();
        return;
      }

      const pageBtn = e.target.closest('[data-sms-page]');
      if (pageBtn && !pageBtn.disabled) {
        smsState.page = Number(pageBtn.dataset.smsPage || 1);
        fetchSmsLogs();
        return;
      }

      const openOrd = e.target.closest('[data-sms-open-order]');
      if (openOrd) {
        const oid = Number(openOrd.dataset.smsOpenOrder || 0);
        if (oid && typeof openOrderById === 'function') openOrderById(oid);
        return;
      }

      const resendBtn = e.target.closest('[data-sms-resend]');
      if (resendBtn) {
        if (!isSmsConfigured()) { window.rhWarnSmsNotConfigured(); return; }
        const logId = Number(resendBtn.dataset.smsResend || 0);
        if (!logId) return;
        resendBtn.disabled = true;
        const oldTxt = resendBtn.textContent;
        resendBtn.textContent = 'در حال ارسال…';
        try {
          const res = await api('rasadkhaneh_resend_sms_log', { log_id: logId });
          toast(res.message || 'پیامک ارسال مجدد شد ✓');
          fetchSmsLogs();
        } catch (err) {
          toast(err.message || 'خطا در ارسال مجدد پیامک');
          fetchSmsLogs();
        } finally {
          resendBtn.disabled = false;
          resendBtn.textContent = oldTxt;
        }
      }
    });

    $('#smsLogEventFilter')?.addEventListener('change', e => {
      smsState.event = e.target.value || 'all';
      smsState.page = 1;
      fetchSmsLogs();
    });

    let smsSearchTimer;
    $('#smsLogSearch')?.addEventListener('input', e => {
      clearTimeout(smsSearchTimer);
      smsSearchTimer = setTimeout(() => {
        smsState.search = e.target.value.trim();
        smsState.page = 1;
        fetchSmsLogs();
      }, 280);
    });

    $('#smsLogRefreshBtn')?.addEventListener('click', fetchSmsLogs);

    $('#smsLogResendFailedBtn')?.addEventListener('click', async e => {
      if (!isSmsConfigured()) { window.rhWarnSmsNotConfigured(); return; }
      const btn = e.currentTarget;
      btn.disabled = true;
      try {
        const res = await api('rasadkhaneh_resend_failed_sms');
        toast(res.message || 'ارسال مجدد گروهی انجام شد');
        fetchSmsLogs();
      } catch (err) {
        toast(err.message || 'خطا در ارسال مجدد گروهی');
      } finally {
        btn.disabled = false;
      }
    });

    $('#smsLogClearBtn')?.addEventListener('click', async () => {
      if (!confirm('همه لاگ‌های پیامک پاکسازی شوند؟')) return;
      try {
        const res = await api('rasadkhaneh_clear_sms_logs', { scope: 'all' });
        toast(res.message || 'لاگ پیامک‌ها پاکسازی شد');
        smsState.page = 1;
        fetchSmsLogs();
      } catch (err) {
        toast(err.message || 'خطا در پاکسازی لاگ');
      }
    });

    // Also allow resending directly from Order Drawer
    $('#drawer')?.addEventListener('click', async e => {
      const btn = e.target.closest('[data-drw-sms-resend]');
      if (!btn) return;
      if (!isSmsConfigured()) { window.rhWarnSmsNotConfigured(); return; }
      const logId = Number(btn.dataset.drwSmsResend || 0);
      if (!logId) return;
      btn.disabled = true;
      btn.textContent = 'در حال ارسال…';
      try {
        const res = await api('rasadkhaneh_resend_sms_log', { log_id: logId });
        toast(res.message || 'پیامک با موفقیت ارسال مجدد شد ✓');
        if (state.drawerOrderId) openOrderById(state.drawerOrderId);
        fetchSmsLogs();
      } catch (err) {
        toast(err.message || 'خطا در ارسال مجدد پیامک');
        btn.disabled = false;
        btn.textContent = 'ارسال مجدد';
      }
    });

    // Refresh logs automatically after test SMS or when switching to telegram section
    $('#testSmsBtn')?.addEventListener('click', () => setTimeout(fetchSmsLogs, 1200));
    document.addEventListener('click', e => {
      const nav = e.target.closest('[data-section="telegram"], [data-go-section="telegram"]');
      if (nav) setTimeout(fetchSmsLogs, 80);
    });

    fetchSmsLogs();
  })();


  /* ================= Focus-Triggered Quick Notes Dropdown & System Log Filter ================= */
  (function initQuickNoteDropdown() {
    function syncQnDropdown(input) {
      if (!input || !input.id) return;
      const dd = document.querySelector(`[data-qn-dropdown="${input.id}"]`);
      if (!dd) return;
      const isFocused = document.activeElement === input;
      const isEmpty = input.value.length === 0;
      dd.classList.toggle('is-open', isFocused && isEmpty);
    }

    document.addEventListener('focusin', e => {
      if (e.target && e.target.id === 'odNoteInput') syncQnDropdown(e.target);
    });
    document.addEventListener('input', e => {
      if (e.target && e.target.id === 'odNoteInput') syncQnDropdown(e.target);
    });
    document.addEventListener('focusout', e => {
      if (e.target && e.target.id === 'odNoteInput') {
        const inp = e.target;
        setTimeout(() => {
          const dd = document.querySelector(`[data-qn-dropdown="${inp.id}"]`);
          if (dd && document.activeElement !== inp) dd.classList.remove('is-open');
        }, 140);
      }
    });
    document.addEventListener('mousedown', e => {
      const btn = e.target.closest('[data-qn-target][data-qn-text]');
      if (!btn) return;
      e.preventDefault();
      const targetId = btn.dataset.qnTarget;
      const inp = targetId ? document.getElementById(targetId) : null;
      if (inp) {
        inp.value = btn.dataset.qnText || '';
        const dd = document.querySelector(`[data-qn-dropdown="${targetId}"]`);
        if (dd) dd.classList.remove('is-open');
        inp.focus();
      }
    });

    let hideSysNotes = false;
    document.addEventListener('click', e => {
      const sysBtn = e.target.closest('#odToggleSysNotesBtn');
      if (!sysBtn) return;
      hideSysNotes = !hideSysNotes;
      sysBtn.classList.toggle('is-active', hideSysNotes);
      sysBtn.textContent = hideSysNotes ? 'نمایش همه لاگ‌ها' : 'مخفی‌کردن لاگ سیستم';
      const tl = $('#odNotesTimeline');
      if (tl) {
        tl.querySelectorAll('[data-note-kind="system"]').forEach(r => { r.hidden = hideSysNotes; });
      }
    });
  })();

  /* ================= Global SMS Settings Navigation & Order Detail SMS Resend ================= */
  window.rhGoToSmsSettings = function () {
    const navBtn = document.querySelector('[data-section="settings"]');
    if (navBtn) navBtn.click();
    setTimeout(() => {
      const acc = $('#stgSmsAccordion');
      if (acc) {
        acc.classList.add('is-open', 'is-settled');
        const tr = acc.querySelector(':scope > [data-stg-acc-toggle]');
        if (tr) tr.setAttribute('aria-expanded', 'true');
        acc.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }, 90);
  };

  window.rhWarnSmsNotConfigured = function () {
    const t = $('#toast');
    if (t) {
      t.innerHTML = 'سرویس پیامک هنوز تنظیم نشده است. <button type="button" class="sms-unconf-link" data-go-sms-settings style="color:#fff;margin-inline-start:6px">رفتن به تنظیمات پیامک ↗</button>';
      t.classList.add('show');
      clearTimeout(window.__rhSmsToastT);
      window.__rhSmsToastT = setTimeout(() => t.classList.remove('show'), 6000);
    } else {
      toast('سرویس پیامک تنظیم نشده است. از بخش تنظیمات اقدام کنید.');
    }
  };

  document.addEventListener('click', async e => {
    const actTab = e.target.closest('[data-od-act-tab]');
    if (actTab) {
      const card = actTab.closest('#odActivityCard');
      if (card) {
        const target = actTab.dataset.odActTab;
        $$('[data-od-act-tab]', card).forEach(b => {
          const on = b === actTab;
          b.classList.toggle('active', on);
          b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        $$('[data-od-act-pane]', card).forEach(p => {
          p.hidden = p.dataset.odActPane !== target;
        });
      }
      return;
    }
    if (e.target.closest('[data-go-sms-settings]')) {
      e.preventDefault();
      window.rhGoToSmsSettings();
      return;
    }
    const odBtn = e.target.closest('[data-od-sms-resend]');
    if (odBtn) {
      if (!isSmsConfigured()) {
        window.rhWarnSmsNotConfigured();
        return;
      }
      const logId = Number(odBtn.dataset.odSmsResend || 0);
      if (!logId) return;
      odBtn.disabled = true;
      odBtn.textContent = 'در حال ارسال…';
      try {
        const res = await api('rasadkhaneh_resend_sms_log', { log_id: logId });
        toast(res.message || 'پیامک با موفقیت ارسال مجدد شد ✓');
        if (state.pageOrderDetail && state.pageOrderDetail.id) {
          openOrderPage(state.pageOrderDetail.id);
        }
      } catch (err) {
        toast(err.message || 'خطا در ارسال مجدد پیامک');
        odBtn.disabled = false;
        odBtn.textContent = 'ارسال مجدد ↻';
      }
    }
  });


  /* ==================== Multi-Shipment Actions ==================== */
  async function addOrderShipment(orderId) {
    const code = $('#odTrkCode')?.value.trim() || '';
    const carrier = $('#odTrkCarrier')?.value || 'پست پیشتاز';
    const note = $('#odTrkNote')?.value.trim() || '';
    const notify = $('#odTrkNotify')?.checked ? 1 : 0;
    const markCompleted = $('#odTrkComplete')?.checked ? 1 : 0;
    if (!code) { toast('کد رهگیری مرسوله را وارد کنید', 'error'); return; }
    const picked = [];
    $$('#odAddShipmentForm .od-ship-pick-row').forEach(row => {
      const cb = row.querySelector('.od-ship-pick-cb');
      const qtyEl = row.querySelector('.od-ship-pick-qty');
      if (cb && cb.checked && Number(cb.value) > 0) {
        picked.push({ item_id: Number(cb.value), qty: Math.max(1, Number(qtyEl?.value) || 1) });
      }
    });
    try {
      const data = await api('rasadkhaneh_add_shipment', {
        order_id: orderId,
        tracking_code: code,
        carrier,
        note,
        items: JSON.stringify(picked),
        notify_customer: notify,
        mark_completed: markCompleted
      });
      if (data && data.order) {
        renderOrderPage(data.order);
        const rows = Array.isArray(state.rows) ? state.rows : [];
        const idx = rows.findIndex(x => Number(x.id) === Number(orderId));
        if (idx >= 0) {
          rows[idx].trackingCode = data.order.trackingCode;
          rows[idx].trackingCarrier = data.order.trackingCarrier;
          rows[idx].shipments = data.order.shipments;
          rows[idx].shipmentsCount = (data.order.shipments || []).length;
          rows[idx].status = data.order.status;
          rows[idx].statusLabel = data.order.statusLabel;
          renderTable();
        }
      }
      toast('مرسوله جدید با موفقیت ثبت شد');
    } catch (err) {
      console.error(err);
      toast(err.message || 'خطا در ثبت مرسوله', 'error');
    }
  }

  async function deleteOrderShipment(orderId, shipmentId) {
    if (!orderId || !shipmentId) return;
    if (!window.confirm('این مرسوله حذف شود؟')) return;
    try {
      const data = await api('rasadkhaneh_delete_shipment', { order_id: orderId, shipment_id: shipmentId });
      if (data && data.order) {
        renderOrderPage(data.order);
        const rows = Array.isArray(state.rows) ? state.rows : [];
        const idx = rows.findIndex(x => Number(x.id) === Number(orderId));
        if (idx >= 0) {
          rows[idx].trackingCode = data.order.trackingCode;
          rows[idx].shipments = data.order.shipments;
          rows[idx].shipmentsCount = (data.order.shipments || []).length;
          renderTable();
        }
      }
      toast('مرسوله حذف شد');
    } catch (err) {
      console.error(err);
      toast(err.message || 'خطا در حذف مرسوله', 'error');
    }
  }

  document.addEventListener('submit', e => {
    if (e.target && e.target.id === 'odAddShipmentForm') {
      e.preventDefault();
      if (state.pageOrderId) addOrderShipment(state.pageOrderId);
    }
  });
  document.addEventListener('click', e => {
    const delBtn = e.target.closest('[data-del-shipment]');
    if (delBtn && state.pageOrderId) {
      deleteOrderShipment(state.pageOrderId, delBtn.dataset.delShipment);
    }
  });

  /* ==================== Roles & Capabilities Enforcement + Matrix UI ==================== */
  function canCap(cap) {
    const caps = SB && SB.caps;
    if (!caps || typeof caps !== 'object' || !Object.keys(caps).length) return true;
    return !!caps[cap];
  }

  function getNavCaps() {
    return {
      orders: 'rh_view_orders',
      products: 'rh_manage_products',
      warehouse: 'rh_manage_warehouse',
      customers: 'rh_view_customers',
      reports: 'rh_view_reports',
      tracking: 'rh_manage_settings',
      telegram: 'rh_manage_messages',
      messages: 'rh_manage_messages',
      'print-studio': 'rh_manage_print',
      logistics: 'rh_manage_shipments',
      'activity-log': 'rh_manage_settings',
      settings: 'rh_manage_settings'
    };
  }

  function canAccessSection(sec) {
    if (sec === 'settings') return canCap('rh_manage_settings') || canCap('rh_manage_roles');
    if (sec === 'warehouse') return canCap('rh_manage_warehouse') || canCap('rh_manage_products') || canCap('rh_manage_shipments');
    const cap = getNavCaps()[sec];
    return cap ? canCap(cap) : canCap('rh_view_orders');
  }

  function getFirstAllowedSection() {
    for (const sec of Object.keys(getNavCaps())) {
      if (canAccessSection(sec)) return sec;
    }
    return null;
  }

  function applyRolePermissions() {
    if (SB && SB.user && SB.user.role) {
      const roleEl = $('#rhUserRole');
      if (roleEl) roleEl.textContent = SB.user.role;
    }

    const firstAllowed = getFirstAllowedSection();
    Object.keys(getNavCaps()).forEach(sec => {
      const ok = canAccessSection(sec);
      $$(`[data-section="${sec}"], [data-go-section="${sec}"]`).forEach(el => {
        el.style.display = ok ? '' : 'none';
      });
    });

    const grpVisibility = {
      navLabelSales: ['orders', 'products', 'warehouse', 'customers', 'logistics', 'tracking'].some(canAccessSection),
      navLabelAnalytics: ['reports', 'activity-log'].some(canAccessSection),
      navLabelComms: ['telegram', 'messages', 'print-studio'].some(canAccessSection),
      navLabelConfig: canAccessSection('settings')
    };
    Object.entries(grpVisibility).forEach(([id, show]) => {
      const lbl = $('#' + id);
      if (lbl) lbl.style.display = show ? '' : 'none';
    });

    const newOrderBtn = $('#newOrderBtn');
    if (newOrderBtn) newOrderBtn.style.display = canCap('rh_view_orders') ? '' : 'none';

    const promoBox = $('#topbarOrdersStatus');
    if (promoBox) promoBox.style.display = canCap('rh_view_orders') ? '' : 'none';

    const goReportsBtn = document.querySelector('[data-more-action="go-reports"]');
    if (goReportsBtn) goReportsBtn.style.display = canCap('rh_view_reports') ? '' : 'none';

    const canPrintOrder = canCap('rh_manage_shipments') || canCap('rh_manage_print');
    $$('[data-bulk="print"], [data-bulk="thermal"], [data-bulk="label"]').forEach(el => {
      el.style.display = canPrintOrder ? '' : 'none';
    });

    if (!canCap('rh_manage_roles')) {
      const rAcc = $('#stgRolesAccordion');
      if (rAcc) rAcc.style.display = 'none';
    }
    if (!canCap('rh_manage_settings') && canCap('rh_manage_roles')) {
      $$('#section-settings .stg-acc').forEach(acc => {
        if (acc.id !== 'stgRolesAccordion') acc.style.display = 'none';
      });
    }
    if (firstAllowed && !canAccessSection(state.section)) {
      switchSection(firstAllowed, null);
    }
  }

  let rolesLoadedOnce = false;
  let rolesCache = null;
  let activeRoleFilter = 'all';

  function renderUserRoleCard(u, assignable, isTeamList = false) {
    const canEdit = (u.canManage !== undefined) ? !!u.canManage : !u.isMe;
    const subParts = [u.phone, u.email, u.login].filter((v, idx, arr) => v && arr.indexOf(v) === idx).slice(0, 2);
    const hasOption = assignable.some(r => r.slug === u.role);
    const optsHtml = (hasOption ? '' : `<option value="${esc(u.role)}" selected>${esc(u.roleName || u.role)}</option>`)
      + assignable.map(r => `<option value="${esc(r.slug)}" ${u.role === r.slug ? 'selected' : ''}>${esc(r.name)}</option>`).join('');
    const avText = esc(u.initial || (u.name || u.login || 'ک').slice(0, 1));
    const disabledTitle = u.isMe ? 'تغییر نقش خودتان غیرفعال است' : 'فقط مدیر کل می‌تواند نقش این کاربر را تغییر دهد';

    return `
      <div class="rh-role-user-card" data-user-card="${u.id}">
        <div class="rh-role-user-main">
          <div class="rh-role-av${u.role === 'administrator' ? ' is-admin' : ''}" aria-hidden="true">${avText}</div>
          <div class="rh-role-user-info">
            <div class="rh-role-user-name">
              <b title="${esc(u.name || u.login || 'کاربر')}">${esc(u.name || u.login || 'کاربر')}</b>
              ${u.isMe ? '<span class="rh-me-tag">شما</span>' : ''}
            </div>
            <small title="${esc(subParts.join(' · '))}">${esc(subParts.join(' · ') || '—')}</small>
          </div>
        </div>
        <div class="rh-role-user-acts">
          <select class="rh-ctl-input" data-assign-user-role="${u.id}" ${!canEdit ? `disabled title="${disabledTitle}"` : ''}>
            ${optsHtml}
          </select>
          ${isTeamList && canEdit ? `
            <button type="button" class="rh-role-demote-btn" data-demote-user-role="${u.id}" data-user-name="${esc(u.name || u.login || 'کاربر')}" title="حذف از تیم (بازگشت به نقش مشتری)" aria-label="حذف از تیم">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
            </button>
          ` : ''}
        </div>
      </div>`;
  }

  function renderTeamUsersList(data) {
    const usersWrap = $('#rhRoleUsersWrap');
    const chipsWrap = $('#rhRoleFilterChips');
    const countPill = $('#rhTeamCountPill');
    if (!usersWrap || !data) return;

    const team = Array.isArray(data.teamUsers) ? data.teamUsers : [];
    const assignable = Array.isArray(data.assignableRoles) ? data.assignableRoles : [];
    if (countPill) countPill.textContent = `${fa(team.length)} نفر`;

    const roleMap = new Map();
    team.forEach(u => {
      if (!roleMap.has(u.role)) roleMap.set(u.role, { slug: u.role, name: u.roleName || u.role, count: 0 });
      roleMap.get(u.role).count += 1;
    });

    if (activeRoleFilter !== 'all' && !roleMap.has(activeRoleFilter)) {
      activeRoleFilter = 'all';
    }

    if (chipsWrap) {
      if (roleMap.size > 1) {
        const chips = [
          `<button type="button" class="rh-role-chip${activeRoleFilter === 'all' ? ' active' : ''}" data-role-filter="all">همه <span class="num">(${fa(team.length)})</span></button>`,
          ...Array.from(roleMap.values()).map(rm =>
            `<button type="button" class="rh-role-chip${activeRoleFilter === rm.slug ? ' active' : ''}" data-role-filter="${esc(rm.slug)}">${esc(rm.name)} <span class="num">(${fa(rm.count)})</span></button>`
          )
        ];
        chipsWrap.innerHTML = chips.join('');
      } else {
        chipsWrap.innerHTML = '';
      }
    }

    const filtered = activeRoleFilter === 'all' ? team : team.filter(u => u.role === activeRoleFilter);
    if (!filtered.length) {
      usersWrap.innerHTML = '<div class="rh-role-empty">هنوز کاربری با نقش غیرمشتری ثبت نشده است. از کادر جستجوی بالا برای افزودن عضو تیم استفاده کنید.</div>';
      return;
    }
    usersWrap.innerHTML = filtered.map(u => renderUserRoleCard(u, assignable, true)).join('');
  }

  async function loadRolesMatrix(force = false) {
    if (!canCap('rh_manage_roles')) return;
    if (rolesLoadedOnce && !force) return;
    const wrap = $('#rhRolesMatrixWrap');
    if (wrap && !rolesLoadedOnce) wrap.innerHTML = '<div class="muted" style="padding:10px 0">در حال بارگذاری نقش‌ها…</div>';
    try {
      const data = await api('rasadkhaneh_get_roles', {});
      rolesLoadedOnce = true;
      rolesCache = data;
      renderRolesMatrix(data);
    } catch (err) {
      if (wrap) wrap.innerHTML = `<div style="color:var(--danger);font-size:12px">${esc(err.message || 'خطا در دریافت نقش‌ها')}</div>`;
    }
  }

  function renderRolesMatrix(data) {
    const wrap = $('#rhRolesMatrixWrap');
    const pill = $('#stgPillRoles');
    if (!wrap || !data) return;
    const capEntries = Object.entries(data.capabilities || {});
    const roles = Array.isArray(data.roles) ? data.roles : [];
    if (pill) pill.textContent = `${fa(roles.length)} نقش`;

    wrap.innerHTML = `
      <div class="rh-roles-tbl-wrap">
        <table class="rh-roles-tbl">
          <thead>
            <tr>
              <th>نقش کاربری</th>
              ${capEntries.map(([, def]) => `<th title="${esc(def.label || '')}">${esc(def.short || '')}</th>`).join('')}
            </tr>
          </thead>
          <tbody>
            ${roles.map(r => `
              <tr data-role-row="${esc(r.slug)}">
                <td>
                  <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                    <div>
                      <span class="rh-role-name">${esc(r.name)}</span>
                      <span class="rh-role-meta">${fa(r.users || 0)} کاربر${r.locked ? ' · دسترسی کامل' : ''}</span>
                    </div>
                    ${r.deletable ? `<button type="button" class="btn" style="height:24px;padding:0 7px;font-size:11px;color:var(--danger)" data-del-role="${esc(r.slug)}" title="حذف نقش (بدون کاربر)">حذف</button>` : ''}
                  </div>
                </td>
                ${capEntries.map(([ck]) => `
                  <td><input type="checkbox" data-role-cap="${esc(ck)}" data-role-slug="${esc(r.slug)}" ${r.caps && r.caps[ck] ? 'checked' : ''} ${r.locked ? 'disabled' : ''}></td>
                `).join('')}
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>`;

    renderTeamUsersList(data);
  }

  function clearRoleUserSearch() {
    const inp = $('#rhRoleUserSearch');
    const panel = $('#rhRoleSearchPanel');
    const clearBtn = $('#rhRoleUserSearchClear');
    if (inp) inp.value = '';
    if (panel) panel.hidden = true;
    if (clearBtn) clearBtn.hidden = true;
  }

  document.addEventListener('click', async e => {
    if (e.target.closest('#stgRolesAccordion [data-stg-acc-toggle], [data-section="settings"], [data-go-section="settings"], #stgToggleAllBtn')) {
      setTimeout(() => loadRolesMatrix(false), 40);
      if (e.target.closest('#stgRolesAccordion [data-stg-acc-toggle]')) return;
    }

    if (e.target.closest('#rhRoleUserSearchClear, #rhRoleSearchCloseBtn')) {
      clearRoleUserSearch();
      return;
    }

    const filterChip = e.target.closest('[data-role-filter]');
    if (filterChip) {
      activeRoleFilter = filterChip.dataset.roleFilter || 'all';
      if (rolesCache) renderTeamUsersList(rolesCache);
      return;
    }

    const demoteBtn = e.target.closest('[data-demote-user-role]');
    if (demoteBtn) {
      const uid = Number(demoteBtn.dataset.demoteUserRole) || 0;
      const uname = demoteBtn.dataset.userName || 'این کاربر';
      if (!uid) return;
      if (!window.confirm(`دسترسی پنل «${uname}» لغو شده و نقش او به «مشتری (پیش‌فرض)» برگردد؟`)) return;
      demoteBtn.disabled = true;
      try {
        const data = await api('rasadkhaneh_assign_user_role', { user_id: uid, role: 'customer' });
        rolesCache = data;
        renderRolesMatrix(data);
        toast(`نقش «${uname}» به مشتری تغییر یافت`);
      } catch (err) {
        toast(err.message || 'خطا در تغییر نقش کاربر');
        demoteBtn.disabled = false;
      }
      return;
    }

    const delBtn = e.target.closest('[data-del-role]');
    if (delBtn) {
      const slug = delBtn.dataset.delRole;
      if (!window.confirm('این نقش (با ۰ کاربر) به‌طور کامل حذف شود؟')) return;
      try {
        const data = await api('rasadkhaneh_delete_role', { slug });
        rolesCache = data;
        renderRolesMatrix(data);
        toast('نقش حذف شد');
      } catch (err) {
        toast(err.message || 'خطا در حذف نقش');
      }
    }
  });

  document.addEventListener('submit', async e => {
    if (e.target && e.target.id === 'rhNewRoleForm') {
      e.preventDefault();
      const inp = $('#rhNewRoleName');
      const name = inp ? inp.value.trim() : '';
      if (!name) return;
      try {
        const data = await api('rasadkhaneh_save_role', { slug: '', name, caps: ['rh_view_orders'] });
        rolesCache = data;
        renderRolesMatrix(data);
        if (inp) inp.value = '';
        toast(`نقش «${name}» ساخته شد`);
      } catch (err) {
        toast(err.message || 'خطا در ساخت نقش');
      }
    }
  });

  const roleSaveTimers = {};
  document.addEventListener('change', async e => {
    const capCb = e.target.closest('input[data-role-cap][data-role-slug]');
    if (capCb) {
      const slug = capCb.dataset.roleSlug;
      const row = document.querySelector(`tr[data-role-row="${slug}"]`);
      if (!row) return;
      clearTimeout(roleSaveTimers[slug]);
      roleSaveTimers[slug] = setTimeout(async () => {
        const caps = Array.from(row.querySelectorAll('input[data-role-cap]:checked')).map(cb => cb.dataset.roleCap);
        try {
          const data = await api('rasadkhaneh_save_role', { slug, caps });
          rolesCache = data;
          toast('تغییر مجوز ذخیره شد');
        } catch (err) {
          toast(err.message || 'خطا در ذخیره مجوز نقش');
          if (rolesCache) renderRolesMatrix(rolesCache);
        }
      }, 220);
      return;
    }
    const sel = e.target.closest('[data-assign-user-role]');
    if (!sel) return;
    const uid = Number(sel.dataset.assignUserRole) || 0;
    const role = sel.value;
    if (!uid || !role) return;
    sel.disabled = true;
    try {
      const data = await api('rasadkhaneh_assign_user_role', { user_id: uid, role });
      rolesCache = data;
      renderRolesMatrix(data);
      toast('نقش کاربر به‌روزرسانی شد');
    } catch (err) {
      toast(err.message || 'خطا در تغییر نقش کاربر');
      if (rolesCache) renderRolesMatrix(rolesCache);
    } finally {
      sel.disabled = false;
    }
  });


  let roleUserSearchTimer = null;
  document.addEventListener('input', e => {
    if (!e.target || e.target.id !== 'rhRoleUserSearch') return;
    const q = e.target.value.trim();
    const panel = $('#rhRoleSearchPanel');
    const resultsWrap = $('#rhRoleSearchResults');
    const titleEl = $('#rhRoleSearchTitle');
    const clearBtn = $('#rhRoleUserSearchClear');
    if (clearBtn) clearBtn.hidden = !q;
    clearTimeout(roleUserSearchTimer);
    if (!q) {
      if (panel) panel.hidden = true;
      return;
    }
    if (panel) panel.hidden = false;
    if (titleEl) titleEl.textContent = `نتایج جستجو برای «${q}»`;
    if (resultsWrap) resultsWrap.innerHTML = '<div class="rh-role-empty">در حال جستجو…</div>';
    roleUserSearchTimer = setTimeout(async () => {
      try {
        const res = await api('rasadkhaneh_search_users', { q });
        const list = Array.isArray(res.users) ? res.users : [];
        const assignable = Array.isArray(res.assignableRoles) ? res.assignableRoles : [];
        if (!resultsWrap) return;
        if (titleEl) titleEl.textContent = `نتایج جستجو برای «${q}» (${fa(list.length)} کاربر)`;
        if (!list.length) {
          resultsWrap.innerHTML = '<div class="rh-role-empty">کاربری با این مشخصات یافت نشد.</div>';
          return;
        }
        resultsWrap.innerHTML = list.map(u => renderUserRoleCard(u, assignable, false)).join('');
      } catch (err) {
        if (resultsWrap) resultsWrap.innerHTML = `<div class="rh-role-empty" style="color:var(--danger)">${esc(err.message || 'خطا در جستجوی کاربران')}</div>`;
      }
    }, 280);
  });

  /* ==================== Activity Log (Audit Trail) UI ==================== */
  const actState = { page: 1, totalPages: 1, category: 'all', severity: 'all', userId: 0, days: 'all', search: '' };

  function renderActivityDetails(details) {
    if (!details || typeof details !== 'object') return '';
    const blocks = [];
    if (details.before && details.after && typeof details.before === 'object' && typeof details.after === 'object') {
      const keys = Array.from(new Set([...Object.keys(details.before), ...Object.keys(details.after)]));
      keys.forEach(k => {
        blocks.push(`<div class="act-diff"><span>${esc(k)}:</span> <span class="old">${esc(String(details.before[k] ?? '—'))}</span> <span>⟵</span> <span class="new">${esc(String(details.after[k] ?? '—'))}</span></div>`);
      });
    }
    Object.entries(details).forEach(([k, v]) => {
      if (k === 'before' || k === 'after' || v === '' || v === null || v === undefined) return;
      const valStr = typeof v === 'object' ? JSON.stringify(v) : String(v);
      blocks.push(`<div class="act-kv"><span>${esc(k)}:</span> <b>${esc(valStr)}</b></div>`);
    });
    if (!blocks.length) return '';
    return `<div class="act-details"><div class="act-details-box">${blocks.join('')}</div></div>`;
  }

  async function loadActivityLogs(page = 1) {
    if (!canCap('rh_manage_settings')) return;
    actState.page = Math.max(1, Number(page) || 1);
    const listEl = $('#activityLogList');
    if (listEl) listEl.innerHTML = '<div class="act-empty">در حال دریافت گزارش فعالیت‌ها…</div>';
    try {
      const data = await api('rasadkhaneh_get_activity_logs', {
        page: actState.page,
        per_page: 25,
        category: actState.category,
        severity: actState.severity,
        user_id: actState.userId,
        days: actState.days,
        search: actState.search
      });
      renderActivityLogs(data);
    } catch (err) {
      if (listEl) listEl.innerHTML = `<div class="act-empty" style="color:var(--danger)">${esc(err.message || 'خطا در دریافت گزارش فعالیت‌ها')}</div>`;
    }
  }

  function renderActivityLogs(data) {
    const listEl = $('#activityLogList');
    const pager = $('#activityLogPager');
    if (!listEl || !data) return;

    const st = data.stats || {};
    if ($('#actStatToday')) $('#actStatToday').textContent = fa(st.today || 0);
    if ($('#actStatActors')) $('#actStatActors').textContent = fa(st.actors || 0);
    if ($('#actStatSensitive')) $('#actStatSensitive').textContent = fa(st.sensitive || 0);
    if ($('#actStatTotal')) $('#actStatTotal').textContent = fa(st.totalAll || 0);

    const userSel = $('#actUserFilter');
    if (userSel && Array.isArray(data.actors)) {
      const prevVal = String(actState.userId || 0);
      userSel.innerHTML = '<option value="0">همه کاربران</option>' + data.actors.map(a =>
        `<option value="${a.id}" ${String(a.id) === prevVal ? 'selected' : ''}>${esc(a.name)}${a.role ? ' (' + esc(a.role) + ')' : ''}</option>`
      ).join('');
    }

    const items = Array.isArray(data.items) ? data.items : [];
    actState.totalPages = Math.max(1, Number(data.totalPages) || 1);

    if (!items.length) {
      listEl.innerHTML = '<div class="act-empty">هیچ فعالیتی مطابق با فیلترهای انتخاب‌شده ثبت نشده است.</div>';
      if (pager) pager.hidden = true;
      return;
    }

    listEl.innerHTML = items.map(it => {
      const detailsHtml = renderActivityDetails(it.details);
      const hasDetails = !!detailsHtml;
      const objChip = it.objectLabel
        ? (it.objectType === 'order' && it.objectId > 0 && canCap('rh_view_orders')
          ? `<button type="button" class="act-obj-btn num" data-act-open-order="${it.objectId}" title="باز کردن سفارش">${esc(it.objectLabel)} ↗</button>`
          : `<span class="act-badge num">${esc(it.objectLabel)}</span>`)
        : '';
      return `
        <div class="act-row${hasDetails ? ' has-details' : ''}" data-act-row="${it.id}">
          <div class="act-row-main">
            <div class="act-actor">
              <div class="act-av" aria-hidden="true">${esc(it.userInitial || 'ک')}</div>
              <div class="act-actor-txt">
                <b title="${esc(it.userName)}">${esc(it.userName || 'سیستم')}</b>
                <small title="${esc(it.userRole)}">${esc(it.userRole || '—')}</small>
              </div>
            </div>
            <div class="act-body">
              <div class="act-summary">${esc(it.summary || it.action)}</div>
              <div class="act-tags">
                <span class="act-badge sev-${esc(it.severity || 'info')}">${esc(it.categoryLabel || it.category)}</span>
                ${objChip}
                ${hasDetails ? '<span class="act-badge" style="opacity:.75">جزئیات ▾</span>' : ''}
              </div>
            </div>
            <div class="act-meta">
              <span class="act-time num">${esc(it.date || '')} · ${esc(it.time || '')}</span>
              <span class="act-rel">${esc(it.rel || '')}</span>
              ${it.ip ? `<span class="act-ip">${esc(it.ip)}</span>` : ''}
            </div>
          </div>
          ${detailsHtml}
        </div>`;
    }).join('');

    if (pager) {
      pager.hidden = data.total <= 25 && actState.page === 1;
      if ($('#actPagerInfo')) $('#actPagerInfo').textContent = `صفحه ${fa(actState.page)} از ${fa(actState.totalPages)} · مجموع ${fa(data.total || 0)} رکورد`;
      if ($('#actPrevBtn')) $('#actPrevBtn').disabled = actState.page <= 1;
      if ($('#actNextBtn')) $('#actNextBtn').disabled = actState.page >= actState.totalPages;
    }
  }

  let actSearchTimer = null;
  $('#actSearchInput')?.addEventListener('input', e => {
    actState.search = e.target.value.trim();
    clearTimeout(actSearchTimer);
    actSearchTimer = setTimeout(() => loadActivityLogs(1), 280);
  });
  $('#actCategoryFilter')?.addEventListener('change', e => { actState.category = e.target.value || 'all'; loadActivityLogs(1); });
  $('#actUserFilter')?.addEventListener('change', e => { actState.userId = Number(e.target.value) || 0; loadActivityLogs(1); });
  $('#actSeverityFilter')?.addEventListener('change', e => { actState.severity = e.target.value || 'all'; loadActivityLogs(1); });
  $('#actDaysFilter')?.addEventListener('change', e => { actState.days = e.target.value || 'all'; loadActivityLogs(1); });
  $('#actRefreshBtn')?.addEventListener('click', () => loadActivityLogs(actState.page));
  $('#actPrevBtn')?.addEventListener('click', () => { if (actState.page > 1) loadActivityLogs(actState.page - 1); });
  $('#actNextBtn')?.addEventListener('click', () => { if (actState.page < actState.totalPages) loadActivityLogs(actState.page + 1); });

  $('#actExportBtn')?.addEventListener('click', async () => {
    try {
      const res = await api('rasadkhaneh_export_activity_logs_csv', {
        category: actState.category, severity: actState.severity,
        user_id: actState.userId, days: actState.days, search: actState.search
      });
      if (res && res.csv) {
        const bytes = Uint8Array.from(atob(res.csv), c => c.charCodeAt(0));
        const blob = new Blob([bytes], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = res.filename || 'rasadkhaneh-activity-log.csv';
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
        toast('خروجی CSV گزارش فعالیت‌ها آماده شد');
      }
    } catch (err) {
      toast(err.message || 'خطا در دریافت خروجی CSV', 'error');
    }
  });

  $('#actClearOldBtn')?.addEventListener('click', async () => {
    const scope = window.confirm('آیا می‌خواهید تمام لاگ‌های قدیمی‌تر از ۳۰ روز پاک‌سازی شوند؟\n(برای پاک‌سازی کامل، کلید Cancel را بزنید)')
      ? 'old'
      : (window.confirm('هشدار: تمام تاریخچه فعالیت‌ها برای همیشه پاک شود؟') ? 'all' : '');
    if (!scope) return;
    try {
      const res = await api('rasadkhaneh_clear_activity_logs', { scope });
      toast((res && res.message) || 'پاک‌سازی انجام شد');
      loadActivityLogs(1);
    } catch (err) {
      toast(err.message || 'خطا در پاک‌سازی لاگ‌ها', 'error');
    }
  });

  $('#activityLogList')?.addEventListener('click', e => {
    const ordBtn = e.target.closest('[data-act-open-order]');
    if (ordBtn) {
      e.stopPropagation();
      const oid = Number(ordBtn.dataset.actOpenOrder) || 0;
      if (oid) {
        switchSection('orders');
        setTimeout(() => openOrderView(oid), 80);
      }
      return;
    }
    const row = e.target.closest('.act-row.has-details');
    if (row) row.classList.toggle('is-open');
  });


  /* ==================== Quick Setup Wizard ==================== */
  const wizState = {
    step: 1,
    total: 5,
    messenger: 'none',
    printPreset: 'invoice',
    data: (SB.wizard && typeof SB.wizard === 'object') ? SB.wizard : null
  };

  function wizRenderLogo(url) {
    const box = $('#wizLogoPreview');
    const rmBtn = $('#wizRemoveLogoBtn');
    if (!box) return;
    if (url) {
      box.innerHTML = `<img src="${esc(url)}" alt="لوگوی فروشگاه">`;
      if (rmBtn) rmBtn.hidden = false;
    } else {
      box.innerHTML = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>';
      if (rmBtn) rmBtn.hidden = true;
    }
  }

  function wizPopulatePages(selectedId, pageUrl) {
    const sel = $('#wizTrackingPageId');
    const link = $('#wizTrackPageLink');
    if (sel) {
      const opts = ['<option value="0">— انتخاب برگه موجود —</option>'];
      (wpPages || []).forEach(p => {
        opts.push(`<option value="${esc(p.id)}">${esc(p.title || ('برگه #' + p.id))}</option>`);
      });
      if (selectedId && !wpPages.some(p => Number(p.id) === Number(selectedId))) {
        opts.push(`<option value="${esc(selectedId)}">برگه پیگیری (#${fa(selectedId)})</option>`);
      }
      sel.innerHTML = opts.join('');
      sel.value = String(selectedId || 0);
    }
    if (link) {
      if (pageUrl) {
        link.href = pageUrl;
        link.hidden = false;
      } else {
        link.hidden = true;
      }
    }
  }

  function wizUpdateMessengerUI(ms) {
    wizState.messenger = ms || 'none';
    $$('#wizMessengerPills .rh-wiz-pill').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.wizMs === wizState.messenger);
    });
    const box = $('#wizMsFields');
    if (box) box.hidden = (wizState.messenger === 'none');
    $$('#wizMsFields [data-wiz-ms-group]').forEach(g => {
      g.hidden = (g.dataset.wizMsGroup !== wizState.messenger);
    });
  }

  function wizUpdateSmsUI() {
    const drv = $('#wizSmsDriver')?.value || 'none';
    const showKey = ['ippanel', 'kavenegar', 'melipayamak', 'webhook'].includes(drv);
    const showSender = ['ippanel', 'kavenegar', 'melipayamak'].includes(drv);
    if ($('#wizSmsKeyWrap')) $('#wizSmsKeyWrap').hidden = !showKey;
    if ($('#wizSmsSenderWrap')) $('#wizSmsSenderWrap').hidden = !showSender;
  }

  function wizUpdatePrintUI(preset) {
    wizState.printPreset = preset || 'invoice';
    $$('#wizPrintGrid .rh-wiz-print-card').forEach(card => {
      card.classList.toggle('active', card.dataset.wizPrint === wizState.printPreset);
    });
  }

  function wizHydrate(d) {
    if (!d) return;
    wizState.data = d;
    if ($('#wizStoreName')) $('#wizStoreName').value = d.storeName || '';
    if ($('#wizPhone')) $('#wizPhone').value = d.phone || '';
    if ($('#wizPostcode')) $('#wizPostcode').value = d.postcode || '';
    if ($('#wizAddress')) $('#wizAddress').value = d.address || '';
    if ($('#wizLogoId')) $('#wizLogoId').value = String(d.logoId || 0);
    if ($('#wizLogoUrl')) $('#wizLogoUrl').value = d.logoUrl || '';
    wizRenderLogo(d.logoUrl || '');

    wizPopulatePages(d.trackingPageId || 0, d.trackingPageUrl || '');
    if ($('#wizTrackingMyAccount')) $('#wizTrackingMyAccount').checked = !!d.trackingInMyaccount;
    if ($('#wizTrackingInvoice')) $('#wizTrackingInvoice').checked = !!d.trackingAllowInvoice;
    if ($('#wizClickMode')) $('#wizClickMode').value = d.orderClickMode || 'drawer';
    if ($('#wizSoundAlert')) $('#wizSoundAlert').checked = !!d.soundAlert;

    if ($('#wizTgToken')) $('#wizTgToken').value = d.tgGroupToken || '';
    if ($('#wizBaleToken')) $('#wizBaleToken').value = d.baleGroupToken || '';
    if ($('#wizEitaaToken')) $('#wizEitaaToken').value = d.eitaaToken || '';
    if ($('#wizEitaaChat')) $('#wizEitaaChat').value = d.eitaaChatId || '';
    if ($('#wizRubikaToken')) $('#wizRubikaToken').value = d.rubikaToken || '';
    if ($('#wizRubikaChat')) $('#wizRubikaChat').value = d.rubikaChatId || '';
    wizUpdateMessengerUI(d.messenger || 'none');

    if ($('#wizSmsDriver')) $('#wizSmsDriver').value = d.smsDriver || 'none';
    if ($('#wizSmsApiKey')) $('#wizSmsApiKey').value = d.smsApiKey || '';
    if ($('#wizSmsSender')) $('#wizSmsSender').value = d.smsSender || '';
    wizUpdateSmsUI();

    wizUpdatePrintUI(d.printPreset || 'invoice');
    if ($('#wizAutoMarkPrinted')) $('#wizAutoMarkPrinted').checked = !!d.autoMarkPrinted;
    if ($('#wizC2cEnabled')) $('#wizC2cEnabled').checked = !!d.c2cEnabled;
    if ($('#wizC2cHint')) $('#wizC2cHint').hidden = !d.c2cEnabled;
    if ($('#wizGoRolesBtn')) $('#wizGoRolesBtn').hidden = !d.canManageRoles;
  }

  function wizRenderSummary() {
    const el = $('#wizSummaryList');
    if (!el) return;
    const msLabels = { none: 'غیرفعال', telegram: 'تلگرام', bale: 'بله', eitaa: 'ایتا', rubika: 'روبیکا' };
    const smsLabels = { none: 'غیرفعال', pwoosms: 'پیامک ووکامرس فارسی', ippanel: 'IPPanel', kavenegar: 'کاوه‌نگار', melipayamak: 'ملی‌پیامک', webhook: 'وب‌هوک' };
    const prLabels = { invoice: 'فاکتور فروش A4/A5', thermal_80: 'فیش حرارتی ۸۰mm', thermal_58: 'فیش حرارتی ۵۸mm', label: 'برچسب پستی ۱۰×۱۵' };
    const storeName = $('#wizStoreName')?.value.trim() || 'ثبت نشده';
    const trackSel = $('#wizTrackingPageId');
    const trackText = (trackSel && Number(trackSel.value) > 0) ? (trackSel.options[trackSel.selectedIndex]?.text || 'فعال') : 'انتخاب نشده';
    const smsDrv = $('#wizSmsDriver')?.value || 'none';
    const c2cOn = !!$('#wizC2cEnabled')?.checked;

    const rows = [
      { k: 'نام فروشگاه', v: storeName, ok: storeName !== 'ثبت نشده' },
      { k: 'لوگوی چاپی', v: ($('#wizLogoUrl')?.value ? 'تنظیم شده' : 'بدون لوگو'), ok: !!$('#wizLogoUrl')?.value },
      { k: 'برگه پیگیری', v: trackText, ok: !!(trackSel && Number(trackSel.value) > 0) },
      { k: 'پیام‌رسان تیم', v: msLabels[wizState.messenger] || 'غیرفعال', ok: wizState.messenger !== 'none' },
      { k: 'سرویس پیامک', v: smsLabels[smsDrv] || 'غیرفعال', ok: smsDrv !== 'none' },
      { k: 'چاپ پیش‌فرض', v: prLabels[wizState.printPreset] || 'فاکتور فروش', ok: true },
      { k: 'کارت‌به‌کارت و فیش', v: c2cOn ? 'فعال' : 'غیرفعال', ok: c2cOn },
      { k: 'باز شدن سفارش', v: ($('#wizClickMode')?.value === 'page' ? 'صفحه کامل' : 'کشوی سریع'), ok: true },
    ];
    el.innerHTML = rows.map(r => `
      <div class="rh-wiz-sum-item">
        <span>${esc(r.k)}</span>
        <b class="${r.ok ? 'is-ok' : ''}">${esc(r.v)}</b>
      </div>
    `).join('');
  }

  function wizGoToStep(stepNum) {
    const n = Math.max(1, Math.min(wizState.total, Number(stepNum) || 1));
    wizState.step = n;
    $$('#rhWizSteps .rh-wiz-step').forEach(btn => {
      const s = Number(btn.dataset.wizStep);
      btn.classList.toggle('active', s === n);
      btn.classList.toggle('is-done', s < n);
      btn.setAttribute('aria-selected', s === n ? 'true' : 'false');
    });
    $$('#rhWizardModal .rh-wiz-pane').forEach(p => {
      p.classList.toggle('active', Number(p.dataset.wizPane) === n);
    });
    if ($('#wizStepCounter')) $('#wizStepCounter').textContent = `مرحله ${fa(n)} از ${fa(wizState.total)}`;
    if ($('#wizPrevBtn')) $('#wizPrevBtn').hidden = (n === 1);
    if ($('#wizNextBtn')) $('#wizNextBtn').hidden = (n === wizState.total);
    if ($('#wizFinishBtn')) $('#wizFinishBtn').hidden = (n !== wizState.total);
    if (n === wizState.total) wizRenderSummary();
  }

  function wizCollectPayload(complete = 0) {
    return {
      store_name: $('#wizStoreName')?.value.trim() || '',
      logo_id: Number($('#wizLogoId')?.value) || 0,
      logo_url: $('#wizLogoUrl')?.value.trim() || '',
      phone: $('#wizPhone')?.value.trim() || '',
      postcode: $('#wizPostcode')?.value.trim() || '',
      address: $('#wizAddress')?.value.trim() || '',
      tracking_page_id: Number($('#wizTrackingPageId')?.value) || 0,
      tracking_in_myaccount: $('#wizTrackingMyAccount')?.checked ? 1 : 0,
      tracking_allow_invoice: $('#wizTrackingInvoice')?.checked ? 1 : 0,
      order_click_mode: $('#wizClickMode')?.value || 'drawer',
      sound_alert: $('#wizSoundAlert')?.checked ? 1 : 0,
      messenger: wizState.messenger,
      tg_group_token: $('#wizTgToken')?.value.trim() || '',
      bale_group_token: $('#wizBaleToken')?.value.trim() || '',
      eitaa_token: $('#wizEitaaToken')?.value.trim() || '',
      eitaa_chat_id: $('#wizEitaaChat')?.value.trim() || '',
      rubika_token: $('#wizRubikaToken')?.value.trim() || '',
      rubika_chat_id: $('#wizRubikaChat')?.value.trim() || '',
      sms_driver: $('#wizSmsDriver')?.value || 'none',
      sms_api_key: $('#wizSmsApiKey')?.value.trim() || '',
      sms_sender: $('#wizSmsSender')?.value.trim() || '',
      print_preset: wizState.printPreset,
      auto_mark_printed: $('#wizAutoMarkPrinted')?.checked ? 1 : 0,
      c2c_enabled: $('#wizC2cEnabled')?.checked ? 1 : 0,
      complete: complete ? 1 : 0
    };
  }

  async function openSetupWizard(fetchFresh = false) {
    const modal = $('#rhWizardModal');
    if (!modal || !canCap('rh_manage_settings')) return;
    if (fetchFresh) {
      try {
        const res = await api('rasadkhaneh_wizard_get_state');
        if (res && res.wizard) wizHydrate(res.wizard);
      } catch (_) {}
    } else if (wizState.data) {
      wizHydrate(wizState.data);
    }
    wizGoToStep(1);
    modal.hidden = false;
  }

  function closeSetupWizard(dismiss = false) {
    const modal = $('#rhWizardModal');
    if (modal) modal.hidden = true;
    if (dismiss && wizState.data && !wizState.data.completed) {
      api('rasadkhaneh_wizard_dismiss').then(res => {
        if (res && res.wizard) wizState.data = res.wizard;
      }).catch(() => {});
    }
  }

  async function saveSetupWizard(complete = true, afterNav = null) {
    const btn = $('#wizFinishBtn');
    const prevTxt = btn ? btn.textContent : '';
    if (btn) { btn.disabled = true; btn.textContent = 'در حال ذخیره…'; }
    try {
      const res = await api('rasadkhaneh_wizard_save', wizCollectPayload(complete ? 1 : 0));
      if (res) {
        if (res.settings) applySettings(res.settings, false);
        if (res.trackingPageUrl) trackingPageUrl = res.trackingPageUrl;
        if (res.printConfig) SB.printConfig = res.printConfig;
        if (res.wizard) wizState.data = res.wizard;
        if (typeof window.__rhRefreshSettingsPills === 'function') window.__rhRefreshSettingsPills();
        if (typeof loadC2cSettings === 'function') loadC2cSettings();
      }
      toast('تنظیمات ویزارد راه‌اندازی سریع با موفقیت ذخیره شد');
      closeSetupWizard(false);
      if (afterNav === 'roles') {
        switchSection('settings');
        setTimeout(() => {
          const acc = document.querySelector('[data-stg-acc="roles"]');
          if (acc) { acc.classList.add('is-open'); acc.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
        }, 120);
      } else if (afterNav === 'print') {
        switchSection('print-studio');
      }
    } catch (err) {
      toast(err.message || 'خطا در ذخیره تنظیمات ویزارد', 'error');
    } finally {
      if (btn) { btn.disabled = false; btn.textContent = prevTxt; }
    }
  }

  (function bindSetupWizard() {
    if (!$('#rhWizardModal')) return;
    $('#rhOpenWizardBtn')?.addEventListener('click', () => openSetupWizard(true));
    $$('#rhWizardModal [data-wiz-close]').forEach(el => el.addEventListener('click', () => closeSetupWizard(true)));
    $('#wizSkipBtn')?.addEventListener('click', () => closeSetupWizard(true));
    $$('#rhWizSteps .rh-wiz-step').forEach(btn => btn.addEventListener('click', () => wizGoToStep(btn.dataset.wizStep)));
    $('#wizPrevBtn')?.addEventListener('click', () => wizGoToStep(wizState.step - 1));
    $('#wizNextBtn')?.addEventListener('click', () => wizGoToStep(wizState.step + 1));
    $('#wizFinishBtn')?.addEventListener('click', () => saveSetupWizard(true));
    $('#wizGoRolesBtn')?.addEventListener('click', () => saveSetupWizard(true, 'roles'));
    $('#wizGoPrintBtn')?.addEventListener('click', () => saveSetupWizard(true, 'print'));

    $$('#wizMessengerPills .rh-wiz-pill').forEach(btn => {
      btn.addEventListener('click', () => wizUpdateMessengerUI(btn.dataset.wizMs));
    });
    $('#wizSmsDriver')?.addEventListener('change', wizUpdateSmsUI);
    $$('#wizPrintGrid .rh-wiz-print-card').forEach(card => {
      card.addEventListener('click', () => wizUpdatePrintUI(card.dataset.wizPrint));
    });
    $('#wizC2cEnabled')?.addEventListener('change', e => {
      if ($('#wizC2cHint')) $('#wizC2cHint').hidden = !e.target.checked;
    });

    $('#wizPickLogoBtn')?.addEventListener('click', () => {
      if (!window.wp || !window.wp.media) {
        toast('کتابخانه رسانه وردپرس در دسترس نیست', 'error');
        return;
      }
      const frame = window.wp.media({
        title: 'انتخاب لوگوی فروشگاه',
        button: { text: 'انتخاب به عنوان لوگو' },
        library: { type: 'image' },
        multiple: false
      });
      frame.on('select', () => {
        const att = frame.state().get('selection').first()?.toJSON();
        if (att && att.url) {
          if ($('#wizLogoId')) $('#wizLogoId').value = String(att.id || 0);
          if ($('#wizLogoUrl')) $('#wizLogoUrl').value = att.url;
          wizRenderLogo(att.url);
        }
      });
      frame.open();
    });

    $('#wizRemoveLogoBtn')?.addEventListener('click', () => {
      if ($('#wizLogoId')) $('#wizLogoId').value = '0';
      if ($('#wizLogoUrl')) $('#wizLogoUrl').value = '';
      wizRenderLogo('');
    });

    $('#wizCreateTrackPageBtn')?.addEventListener('click', async () => {
      const btn = $('#wizCreateTrackPageBtn');
      const prev = btn.textContent;
      btn.disabled = true;
      btn.textContent = 'در حال ساخت…';
      try {
        const res = await api('rasadkhaneh_create_tracking_page');
        if (res && res.pageId) {
          if (!wpPages.some(p => Number(p.id) === Number(res.pageId))) {
            wpPages.unshift({ id: res.pageId, title: res.title || 'پیگیری سفارش' });
          }
          wizPopulatePages(res.pageId, res.url || '');
          if (res.url) trackingPageUrl = res.url;
          if (res.settings) applySettings(res.settings, false);
          toast(res.reused ? 'برگه پیگیری موجود متصل شد' : 'برگه پیگیری سفارش با موفقیت ساخته شد');
        }
      } catch (err) {
        toast(err.message || 'خطا در ساخت برگه پیگیری', 'error');
      } finally {
        btn.disabled = false;
        btn.textContent = prev;
      }
    });

    if (wizState.data && wizState.data.autoOpen && canCap('rh_manage_settings')) {
      setTimeout(() => openSetupWizard(false), 320);
    }
  })();


  /* ==================== Logistics Center & Multi-Provider Bridge ==================== */
  const logiState = {
    tab: 'queue',
    search: '',
    data: null,
    selected: new Set()
  };

  function logiProviderLabel(provider, mode) {
    if (provider === 'tapin') return 'تاپین (پست رسمی)';
    if (provider === 'tipax') return 'ای‌تیپاکس (API v3)';
    if (provider === 'postex') return 'پستکس (API v1)';
    if (provider === 'sorenapost') {
      return mode === 'plugin_adapter' ? 'سورناپست (آداپتور افزونه)' : 'سورناپست (وب‌سرویس مستقیم)';
    }
    return 'حالت آزمایشی (Sandbox)';
  }

  function logiUpdateModeBadge(s) {
    const badge = $('#logiModeBadge');
    if (!badge || !s) return;
    const prov = s.provider || (s.mode === 'direct_api' || s.mode === 'plugin_adapter' ? 'sorenapost' : 'sandbox');
    badge.classList.remove('is-live', 'is-sandbox');
    badge.textContent = logiProviderLabel(prov, s.mode);
    badge.classList.add(prov === 'sandbox' ? 'is-sandbox' : 'is-live');
  }

  function logiRenderInstalledPlugins(installed) {
    const wrap = $('#logiPluginsChips');
    if (!wrap) return;
    const map = [
      { key: 'amadast', label: 'آمادست (نرخ و روش ارسال)' },
      { key: 'tapin', label: 'تاپین / PWS' },
      { key: 'tipax', label: 'تیپاکس' },
      { key: 'postex', label: 'پستکس' },
      { key: 'sorenapost', label: 'سورناپست' }
    ];
    wrap.innerHTML = map.map(item => {
      const on = !!(installed && installed[item.key]);
      return `<span class="logi-plugin-pill ${on ? 'is-on' : ''}">${on ? '✓' : '•'} ${esc(item.label)}</span>`;
    }).join('');
  }

  function logiRenderQueue(rows) {
    const tbody = $('#logiQueueBody');
    if (!tbody) return;
    logiState.selected.clear();
    logiUpdateBulkBar();
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="logi-empty">سفارش آماده ارسالی در صف باقی نمانده است.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(r => `
      <tr data-logi-oid="${r.id}">
        <td><input type="checkbox" class="logi-row-cb" value="${r.id}"></td>
        <td>
          <a href="#orders" data-logi-open-order="${r.id}" style="font-weight:700;color:var(--ink);text-decoration:none">#${esc(faId(r.orderNumber || r.id))}</a>
          <div class="muted" style="font-size:10.5px">${esc(r.date || '')}</div>
        </td>
        <td>
          <b>${esc(r.customer)}</b>
          <div class="muted" style="font-size:11px">${esc(r.city)}${r.postcode ? ' · ' + esc(faId(r.postcode)) : ''}</div>
          ${r.shippingMethod && r.shippingMethod !== '—' ? `<div class="logi-ship-method">${r.isAmadast ? '<span class="logi-amadast-tag">آمادست</span> ' : ''}${esc(r.shippingMethod)}</div>` : ''}
        </td>
        <td><input type="number" class="rh-ctl-input logi-w-in num" min="50" max="30000" value="${Number(r.weightG) || 500}"></td>
        <td>
          <select class="rh-ctl-input logi-srv-sel">
            <option value="pishtaz" ${r.service === 'pishtaz' ? 'selected' : ''}>پست پیشتاز</option>
            <option value="sefareshi" ${r.service === 'sefareshi' ? 'selected' : ''}>پست سفارشی</option>
            <option value="tipax" ${r.service === 'tipax' ? 'selected' : ''}>تیپاکس</option>
            <option value="chapar" ${r.service === 'chapar' ? 'selected' : ''}>چاپار</option>
          </select>
        </td>
        <td>
          <div class="num" style="font-weight:700">${fa(r.paidShipping || 0)} <small class="muted">${esc(CURRENCY)}</small></div>
          <div class="muted num" style="font-size:10.5px">تخمینی: ${fa(r.estCost || 0)}</div>
        </td>
        <td>
          <div class="logi-acts-cell">
            <button type="button" class="btn primary" data-logi-issue-one="${r.id}">صدور بارکد آنی</button>
            <button type="button" class="btn" data-logi-ocr-order="${r.id}" data-logi-ocr-num="${esc(r.orderNumber || r.id)}" title="تشخیص کد رهگیری از تصویر رسید">تشخیص کد از تصویر رسید</button>
          </div>
        </td>
      </tr>
    `).join('');
  }

  function logiRenderShipments(rows) {
    const tbody = $('#logiShipmentsBody');
    if (!tbody) return;
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="logi-empty">هنوز مرسوله‌ای صادر یا ثبت نشده است.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(r => {
      const stCls = r.status === 'delivered' ? 'is-delivered' : (r.status === 'in_transit' ? 'is-transit' : 'is-issued');
      return `
        <tr>
          <td>
            <a href="#orders" data-logi-open-order="${r.id}" style="font-weight:700;color:var(--ink);text-decoration:none">#${esc(faId(r.orderNumber || r.id))}</a>
            <div class="muted" style="font-size:10.5px">${esc(r.issuedAt || '')}</div>
          </td>
          <td>
            <b>${esc(r.customer)}</b>
            <div class="muted" style="font-size:11px">${esc(r.city)}</div>
          </td>
          <td>
            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;font-size:11px;color:var(--muted);margin-bottom:4px">
              <span>${esc(r.carrier)}</span>
              ${r.providerLabel ? `<span class="logi-prov-pill">${esc(r.providerLabel)}</span>` : ''}
            </div>
            <span class="logi-code">${esc(r.barcode)}</span>
          </td>
          <td class="num">${fa(r.weightG || 500)} گرم</td>
          <td><span class="logi-st ${stCls}">${esc(r.statusLabel || 'صادرشده')}</span></td>
          <td>
            <div class="logi-acts-cell">
              <button type="button" class="btn logi-ic-btn" data-logi-cert-order="${r.id}" title="گواهی تصویری ارسال" aria-label="گواهی تصویری ارسال"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2.5"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 15l-4.5-4.5L7 20"/></svg></button>
              <button type="button" class="btn logi-ic-btn" data-copy-val="${esc(r.barcode)}" data-copy-lbl="بارکد رهگیری" title="کپی کد رهگیری" aria-label="کپی کد رهگیری"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg></button>
              ${r.labelUrl ? `<a class="btn" href="${esc(r.labelUrl)}" target="_blank" rel="noopener">برچسب PDF</a>` : ''}
              <button type="button" class="btn" data-logi-track="${r.id}">استعلام وضعیت</button>
              ${r.trackingUrl ? `<a class="btn" href="${esc(r.trackingUrl)}" target="_blank" rel="noopener">رهگیری ↗</a>` : ''}
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  function logiRenderFinance(rows, kpis) {
    const sumEl = $('#logiFinSummary');
    const tbody = $('#logiFinanceBody');
    if (sumEl && kpis) {
      const diff = (kpis.paidTotal || 0) - (kpis.costTotal || 0);
      sumEl.innerHTML = `
        <div class="logi-fin-box"><span>مجموع هزینه ارسال دریافتی از مشتریان</span><b class="num">${fa(kpis.paidTotal || 0)} ${esc(CURRENCY)}</b></div>
        <div class="logi-fin-box"><span>مجموع تعرفه ارسال مرسولات</span><b class="num">${fa(kpis.costTotal || 0)} ${esc(CURRENCY)}</b></div>
        <div class="logi-fin-box"><span>تراز خالص لجستیک</span><b class="num" style="color:${diff >= 0 ? '#10b981' : 'var(--danger)'}">${diff >= 0 ? '+' : '−'}${fa(Math.abs(diff))} ${esc(CURRENCY)}</b></div>
      `;
    }
    if (!tbody) return;
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="logi-empty">داده‌ای برای نمایش وجود ندارد.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(r => `
      <tr>
        <td><a href="#orders" data-logi-open-order="${r.id}" style="font-weight:700;color:var(--ink);text-decoration:none">#${esc(faId(r.orderNumber || r.id))}</a></td>
        <td><b>${esc(r.customer)}</b> <span class="muted">(${esc(r.city)})</span></td>
        <td>${esc(r.carrier)}</td>
        <td class="num">${fa(r.weightG || 500)} گرم</td>
        <td class="num">${fa(r.paidShipping || 0)}</td>
        <td class="num">${fa(r.actualCost || 0)}</td>
        <td class="num" style="font-weight:700;color:${r.diff >= 0 ? '#10b981' : 'var(--danger)'}">${r.diff >= 0 ? '+' : '−'}${fa(Math.abs(r.diff))}</td>
      </tr>
    `).join('');
  }

  function logiApplySecretPlaceholders(sec) {
    if (!sec) return;
    const savedHint = 'ذخیره شده (برای تغییر، مقدار جدید وارد کنید)';
    const pairs = [
      ['#logiTapinToken', 'tapin_token', 'توکن وب‌سرویس تاپین را وارد کنید'],
      ['#logiTipaxPass', 'tipax_password', 'رمز عبور حساب تیپاکس'],
      ['#logiTipaxApiKey', 'tipax_api_key', 'API Key تیپاکس'],
      ['#logiPostexApiKey', 'postex_api_key', 'کلید x-api-key پستکس را وارد کنید'],
      ['#logiApiPass', 'api_password', 'در صورت عدم تغییر خالی بگذارید'],
      ['#logiApiToken', 'api_token', 'اختیاری — در صورت عدم تغییر خالی بگذارید']
    ];
    pairs.forEach(([sel, key, defPh]) => {
      const el = $(sel);
      if (!el) return;
      el.value = '';
      el.placeholder = sec[key] ? savedHint : defPh;
    });
  }

  function logiHydrateBridgeForm(d) {
    if (!d || !d.settings) return;
    const s = d.settings;
    const tabBtn = $('#logiTabBridgeBtn');
    if (tabBtn) tabBtn.hidden = !d.canSettings;
    logiRenderInstalledPlugins(d.installedPlugins || {});
    if ($('#logiServerIp')) $('#logiServerIp').textContent = d.serverIp || 'نامشخص';

    if ($('#logiProvider')) $('#logiProvider').value = s.provider || 'sandbox';
    if ($('#logiOriginCity')) $('#logiOriginCity').value = s.origin_city || 'تهران';
    if ($('#logiDefaultService')) $('#logiDefaultService').value = s.default_service || 'pishtaz';
    if ($('#logiDefaultWeight')) $('#logiDefaultWeight').value = String(s.default_weight_g || 500);

    // Tapin
    if ($('#logiTapinShopId')) $('#logiTapinShopId').value = s.tapin_shop_id || '';
    if ($('#logiTapinBoxId')) $('#logiTapinBoxId').value = String(s.tapin_box_id || 1);

    // e-Tipax
    if ($('#logiTipaxEnv')) $('#logiTipaxEnv').value = s.tipax_env || 'production';
    if ($('#logiTipaxUser')) $('#logiTipaxUser').value = s.tipax_username || '';
    if ($('#logiTipaxPackType')) $('#logiTipaxPackType').value = String(s.tipax_pack_type || 20);
    if ($('#logiTipaxPayType')) $('#logiTipaxPayType').value = String(s.tipax_payment_type || 10);

    // Postex
    if ($('#logiPostexEnv')) $('#logiPostexEnv').value = s.postex_env || 'production';
    if ($('#logiPostexCourier')) $('#logiPostexCourier').value = s.postex_courier || 'IRAN_POST';

    // Sorenapost
    if ($('#logiMode')) $('#logiMode').value = (s.mode === 'plugin_adapter' ? 'plugin_adapter' : 'direct_api');
    if ($('#logiPostOfficeCode')) $('#logiPostOfficeCode').value = s.post_office_code || '';
    if ($('#logiApiBaseUrl')) $('#logiApiBaseUrl').value = s.api_base_url || 'https://gateway.post.ir/api';
    if ($('#logiApiUser')) $('#logiApiUser').value = s.api_username || '';

    // Checkboxes
    if ($('#logiEnableInsurance')) $('#logiEnableInsurance').checked = !!s.enable_insurance;
    if ($('#logiEnableCod')) $('#logiEnableCod').checked = !!s.enable_cod;
    if ($('#logiNotifyCustomer')) $('#logiNotifyCustomer').checked = !!s.notify_customer;
    if ($('#logiAutoComplete')) $('#logiAutoComplete').checked = !!s.auto_complete_on_issue;

    if ($('#logiPluginStatus')) {
      $('#logiPluginStatus').textContent = d.pluginDetected
        ? 'افزونه رسمی سورناپست روی وردپرس شناسایی شد.'
        : 'افزونه سورناپست در حال حاضر روی وردپرس فعال نیست.';
    }

    logiApplySecretPlaceholders(d.secretStatus || {});
    logiToggleModeFields();
    logiUpdateModeBadge(s);
  }

  function logiToggleModeFields() {
    const prov = $('#logiProvider')?.value || 'sandbox';
    if ($('#logiBoxSandbox')) $('#logiBoxSandbox').hidden = (prov !== 'sandbox');
    if ($('#logiBoxTapin')) $('#logiBoxTapin').hidden = (prov !== 'tapin');
    if ($('#logiBoxTipax')) $('#logiBoxTipax').hidden = (prov !== 'tipax');
    if ($('#logiBoxPostex')) $('#logiBoxPostex').hidden = (prov !== 'postex');
    if ($('#logiBoxSorenapost')) $('#logiBoxSorenapost').hidden = (prov !== 'sorenapost');

    if (prov === 'sorenapost') {
      const mode = $('#logiMode')?.value || 'direct_api';
      if ($('#logiDirectApiBox')) $('#logiDirectApiBox').hidden = (mode !== 'direct_api');
      if ($('#logiPluginBox')) $('#logiPluginBox').hidden = (mode !== 'plugin_adapter');
    }
  }

  function logiUpdateBulkBar() {
    const bar = $('#logiBulkBar');
    const cnt = $('#logiSelCount');
    if (cnt) cnt.textContent = fa(logiState.selected.size);
    if (bar) bar.hidden = logiState.selected.size === 0;
  }

  async function loadLogisticsDashboard() {
    if (!canCap('rh_manage_shipments')) return;
    try {
      const d = await api('rasadkhaneh_logistics_dashboard', { search: logiState.search });
      logiState.data = d;
      if (d && d.kpis) {
        if ($('#logiKpiQueue')) $('#logiKpiQueue').textContent = fa(d.kpis.queueCount || 0);
        if ($('#logiKpiToday')) $('#logiKpiToday').textContent = fa(d.kpis.issuedToday || 0);
        if ($('#logiKpiTransit')) $('#logiKpiTransit').textContent = fa(d.kpis.inTransit || 0);
        if ($('#logiKpiDelivered')) $('#logiKpiDelivered').textContent = fa(d.kpis.delivered || 0);
      }
      logiRenderQueue(d.queue || []);
      logiRenderShipments(d.shipments || []);
      logiRenderFinance(d.finance || [], d.kpis || {});
      logiHydrateBridgeForm(d);
    } catch (err) {
      toast(err.message || 'خطا در بارگذاری مرکز لجستیک', 'error');
    }
  }

  async function logiIssueEntries(entries, btnEl = null) {
    if (!entries || !entries.length) return;
    const prev = btnEl ? btnEl.textContent : '';
    if (btnEl) { btnEl.disabled = true; btnEl.textContent = 'در حال صدور…'; }
    try {
      const res = await api('rasadkhaneh_logistics_issue', { items: JSON.stringify(entries) });
      toast((res && res.message) || 'بارکد ارسال صادر شد');
      await loadLogisticsDashboard();
      if (typeof fetchOrders === 'function') fetchOrders();
      return res;
    } catch (err) {
      toast(err.message || 'خطا در صدور بارکد ارسال', 'error');
    } finally {
      if (btnEl) { btnEl.disabled = false; btnEl.textContent = prev; }
    }
  }

  function logiPrintManifestWindow() {
    const rows = (logiState.data && logiState.data.shipments) ? logiState.data.shipments : [];
    if (!rows.length) { toast('مرسوله‌ای برای چاپ مانیفست وجود ندارد', 'error'); return; }
    const w = window.open('', '_blank', 'width=920,height=720');
    if (!w) { toast('پاپ‌آپ مرورگر مسدود است', 'error'); return; }
    const trs = rows.map((r, i) => `
      <tr>
        <td>${i + 1}</td>
        <td>#${esc(r.orderNumber || r.id)}</td>
        <td>${esc(r.customer)}</td>
        <td>${esc(r.city)}</td>
        <td>${esc(r.carrier)}${r.providerLabel ? ' (' + esc(r.providerLabel) + ')' : ''}</td>
        <td style="direction:ltr;font-family:monospace;font-weight:700">${esc(r.barcode)}</td>
        <td>${r.weightG || 500} گرم</td>
        <td></td>
      </tr>
    `).join('');
    w.document.write(`<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><title>مانیفست تحویل مرسولات</title>
      <style>
        body{font-family:Tahoma,sans-serif;padding:24px;color:#111;font-size:12px}
        h2{margin:0 0 6px;font-size:16px}
        p{margin:0 0 16px;color:#555}
        table{width:100%;border-collapse:collapse}
        th,td{border:1px solid #bbb;padding:7px 8px;text-align:right}
        th{background:#f3f4f6}
        .sig{margin-top:28px;display:flex;justify-content:space-between;font-weight:700}
      </style></head><body>
      <h2>مانیفست تحویل مرسولات — ${esc(storeInfo.name || 'فروشگاه')}</h2>
      <p>تعداد کل مرسولات: ${rows.length} بسته · صادرشده از مرکز لجستیک رصدخانه</p>
      <table><thead><tr><th>ردیف</th><th>سفارش</th><th>گیرنده</th><th>شهر مقصد</th><th>سرویس</th><th>بارکد رهگیری</th><th>وزن</th><th>تایید تحویل</th></tr></thead><tbody>${trs}</tbody></table>
      <div class="sig"><span>امضا و مهر فرستنده: ........................</span><span>امضا و مهر مامور/باجه تحویل: ........................</span></div>
      <script>window.onload=function(){window.print();};</script></body></html>`);
    w.document.close();
  }

  (function bindLogisticsCenter() {
    $$('#logiTabs .logi-tab').forEach(btn => {
      btn.addEventListener('click', () => {
        const t = btn.dataset.logiTab;
        logiState.tab = t;
        $$('#logiTabs .logi-tab').forEach(b => {
          b.classList.toggle('active', b === btn);
          b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
        });
        $$('#section-logistics .logi-pane').forEach(p => {
          p.classList.toggle('active', p.dataset.logiPane === t);
        });
        if ($('#logiSearchWrap')) $('#logiSearchWrap').hidden = (t === 'bridge');
      });
    });

    $('#logiRefreshBtn')?.addEventListener('click', loadLogisticsDashboard);
    $('#logiPrintManifestBtn')?.addEventListener('click', logiPrintManifestWindow);
    $('#logiExportCsvBtn')?.addEventListener('click', async () => {
      try {
        const res = await api('rasadkhaneh_logistics_manifest_csv');
        if (res && res.csv) {
          const blob = new Blob([res.csv], { type: 'text/csv;charset=utf-8;' });
          const a = document.createElement('a');
          a.href = URL.createObjectURL(blob);
          a.download = res.filename || 'rasadkhaneh-manifest.csv';
          document.body.appendChild(a);
          a.click();
          a.remove();
          toast('فایل CSV مانیفست دانلود شد');
        }
      } catch (err) { toast(err.message || 'خطا در خروجی CSV', 'error'); }
    });

    let logiSearchTimer;
    $('#logiSearchInput')?.addEventListener('input', e => {
      logiState.search = e.target.value.trim();
      clearTimeout(logiSearchTimer);
      logiSearchTimer = setTimeout(loadLogisticsDashboard, 280);
    });

    $('#logiCheckAll')?.addEventListener('change', e => {
      const checked = e.target.checked;
      logiState.selected.clear();
      $$('#logiQueueBody .logi-row-cb').forEach(cb => {
        cb.checked = checked;
        if (checked) logiState.selected.add(Number(cb.value));
      });
      logiUpdateBulkBar();
    });

    $('#logiQueueBody')?.addEventListener('change', e => {
      const cb = e.target.closest('.logi-row-cb');
      if (!cb) return;
      const oid = Number(cb.value);
      if (cb.checked) logiState.selected.add(oid);
      else logiState.selected.delete(oid);
      logiUpdateBulkBar();
    });

    $('#logiBatchIssueBtn')?.addEventListener('click', () => {
      const entries = [];
      logiState.selected.forEach(oid => {
        const tr = document.querySelector(`#logiQueueBody tr[data-logi-oid="${oid}"]`);
        entries.push({
          order_id: oid,
          weight_g: Number(tr?.querySelector('.logi-w-in')?.value) || 500,
          service: tr?.querySelector('.logi-srv-sel')?.value || 'pishtaz'
        });
      });
      logiIssueEntries(entries, $('#logiBatchIssueBtn'));
    });

    $('#section-logistics')?.addEventListener('click', async e => {
      const copyBtn = e.target.closest('[data-copy-val]');
      if (copyBtn) {
        copyToClipboard(copyBtn.dataset.copyVal, copyBtn, copyBtn.dataset.copyLbl || 'کد');
        return;
      }
      const issueOne = e.target.closest('[data-logi-issue-one]');
      if (issueOne) {
        const tr = issueOne.closest('tr');
        logiIssueEntries([{
          order_id: Number(issueOne.dataset.logiIssueOne),
          weight_g: Number(tr?.querySelector('.logi-w-in')?.value) || 500,
          service: tr?.querySelector('.logi-srv-sel')?.value || 'pishtaz'
        }], issueOne);
        return;
      }
      const trackBtn = e.target.closest('[data-logi-track]');
      if (trackBtn) {
        const oid = Number(trackBtn.dataset.logiTrack);
        trackBtn.disabled = true;
        try {
          const res = await api('rasadkhaneh_logistics_track', { order_id: oid });
          toast((res && res.message) || 'وضعیت مرسوله به‌روز شد');
          loadLogisticsDashboard();
        } catch (err) { toast(err.message || 'خطا در استعلام وضعیت', 'error'); }
        finally { trackBtn.disabled = false; }
        return;
      }
      const ordLink = e.target.closest('[data-logi-open-order]');
      if (ordLink) {
        e.preventDefault();
        const oid = Number(ordLink.dataset.logiOpenOrder);
        if (oid) { switchSection('orders'); setTimeout(() => openOrderView(oid), 80); }
      }
    });

    $('#logiProvider')?.addEventListener('change', logiToggleModeFields);
    $('#logiMode')?.addEventListener('change', logiToggleModeFields);
    $('#logiCopyIpBtn')?.addEventListener('click', () => {
      const ip = $('#logiServerIp')?.textContent || '';
      if (ip && navigator.clipboard) {
        navigator.clipboard.writeText(ip).then(() => toast('آدرس IP سرور کپی شد'));
      }
    });
    $('#logiTestConnBtn')?.addEventListener('click', async () => {
      const btn = $('#logiTestConnBtn');
      btn.disabled = true;
      try {
        const res = await api('rasadkhaneh_logistics_test_connection');
        toast((res && res.message) || 'اتصال برقرار است');
      } catch (err) { toast(err.message || 'خطا در تست اتصال', 'error'); }
      finally { btn.disabled = false; }
    });
    $('#logiBridgeForm')?.addEventListener('submit', async e => {
      e.preventDefault();
      const btn = $('#logiSaveBridgeBtn');
      btn.disabled = true;
      try {
        const res = await api('rasadkhaneh_logistics_save_settings', {
          enabled: 1,
          provider: $('#logiProvider')?.value || 'sandbox',
          mode: $('#logiMode')?.value || 'direct_api',
          origin_city: $('#logiOriginCity')?.value.trim() || 'تهران',
          // Sorenapost
          api_base_url: $('#logiApiBaseUrl')?.value.trim() || '',
          api_username: $('#logiApiUser')?.value.trim() || '',
          api_password: $('#logiApiPass')?.value || '',
          api_token: $('#logiApiToken')?.value || '',
          post_office_code: $('#logiPostOfficeCode')?.value.trim() || '',
          // Tapin
          tapin_token: $('#logiTapinToken')?.value || '',
          tapin_shop_id: $('#logiTapinShopId')?.value.trim() || '',
          tapin_box_id: Number($('#logiTapinBoxId')?.value) || 1,
          // e-Tipax
          tipax_env: $('#logiTipaxEnv')?.value || 'production',
          tipax_username: $('#logiTipaxUser')?.value.trim() || '',
          tipax_password: $('#logiTipaxPass')?.value || '',
          tipax_api_key: $('#logiTipaxApiKey')?.value || '',
          tipax_pack_type: Number($('#logiTipaxPackType')?.value) || 20,
          tipax_payment_type: Number($('#logiTipaxPayType')?.value) || 10,
          // Postex
          postex_env: $('#logiPostexEnv')?.value || 'production',
          postex_api_key: $('#logiPostexApiKey')?.value || '',
          postex_courier: $('#logiPostexCourier')?.value || 'IRAN_POST',
          // Common
          default_service: $('#logiDefaultService')?.value || 'pishtaz',
          default_weight_g: Number($('#logiDefaultWeight')?.value) || 500,
          enable_insurance: $('#logiEnableInsurance')?.checked ? 1 : 0,
          enable_cod: $('#logiEnableCod')?.checked ? 1 : 0,
          notify_customer: $('#logiNotifyCustomer')?.checked ? 1 : 0,
          auto_complete_on_issue: $('#logiAutoComplete')?.checked ? 1 : 0
        });
        toast((res && res.message) || 'تنظیمات پل ارسال ذخیره شد');
        if (res && res.settings) logiUpdateModeBadge(res.settings);
        if (res && res.secretStatus) logiApplySecretPlaceholders(res.secretStatus);
      } catch (err) { toast(err.message || 'خطا در ذخیره تنظیمات', 'error'); }
      finally { btn.disabled = false; }
    });

    // Order Detail & Quick Drawer one-click Logistics barcode buttons
    document.addEventListener('click', async e => {
      const spBtn = e.target.closest('#odSorenapostIssueBtn, #drwSorenapostIssueBtn');
      if (!spBtn) return;
      const isDrawer = spBtn.id === 'drwSorenapostIssueBtn';
      const oid = Number(spBtn.dataset.spOrder) || Number(isDrawer ? state.openId : state.pageOrderId) || 0;
      if (!oid) return;
      const existingCode = (spBtn.dataset.existingCode || '').trim();
      const payload = { order_id: oid };
      if (existingCode) {
        const ok = window.confirm(
          `برای این سفارش قبلاً کد رهگیری «${existingCode}» ثبت شده است.\n` +
          'صدور مجدد از مرکز لجستیک ممکن است باعث ثبت مرسوله تکراری و کسر هزینه از کیف پول شود.\n\n' +
          'آیا از صدور بارکد جدید مطمئن هستید؟'
        );
        if (!ok) return;
        payload.force = 1;
      }
      if (isDrawer) {
        const cVal = $('#trkCarrier')?.value || '';
        if (cVal.includes('سفارشی')) payload.service = 'sefareshi';
        else if (cVal.includes('تیپاکس')) payload.service = 'tipax';
        else if (cVal.includes('چاپار')) payload.service = 'chapar';
      }
      const res = await logiIssueEntries([payload], spBtn);
      if (res && res.issued && res.issued.length) {
        if (isDrawer) {
          try {
            const d = await api('rasadkhaneh_get_order', { order_id: oid });
            if (d && d.order) refreshActiveOrderViews(oid, d.order);
          } catch (_) {
            const inp = $('#trkCode');
            if (inp && res.issued[0].barcode) inp.value = res.issued[0].barcode;
          }
        } else if (typeof openOrderPage === 'function') {
          openOrderPage(oid);
        }
      }
    });
  })();

  // OCR Postal Receipt & Visual Dispatch Certificate Triggers
  document.addEventListener('click', async e => {
    const ocrBtn = e.target.closest('[data-open-ocr], [data-logi-ocr-order]');
    if (ocrBtn) {
      if (!window.RasadkhanehOCR) { toast('ماژول OCR هنوز بارگذاری نشده است', 'error'); return; }
      const mode = ocrBtn.dataset.openOcr || 'logistics';
      const oid = Number(ocrBtn.dataset.ocrOrder || ocrBtn.dataset.logiOcrOrder) || 0;
      const ordLbl = ocrBtn.dataset.logiOcrNum
        ? `سفارش #${faId(ocrBtn.dataset.logiOcrNum)}`
        : (oid ? `سفارش #${faId(oid)}` : '');

      window.RasadkhanehOCR.openModal({
        orderLabel: ordLbl,
        onApply: async ({ code, carrier }) => {
          if (mode === 'drawer') {
            const inp = $('#trkCode');
            const sel = $('#trkCarrier');
            if (inp) inp.value = code;
            if (sel && Array.from(sel.options).some(o => o.value === carrier)) sel.value = carrier;
            toast('کد رهگیری در فرم درج شد؛ برای ذخیره دکمه «ثبت» را بزنید.');
          } else if (mode === 'detail') {
            const inp = $('#odNewShipCode');
            const sel = $('#odNewShipCarrier');
            if (inp) inp.value = code;
            if (sel && Array.from(sel.options).some(o => o.value === carrier)) sel.value = carrier;
            toast('کد رهگیری در فرم مرسوله درج شد؛ برای ذخیره دکمه «افزودن مرسوله» را بزنید.');
          } else if (oid) {
            try {
              await api('rasadkhaneh_save_tracking', {
                order_id: oid,
                tracking_code: code,
                carrier: carrier || 'پست پیشتاز',
                notify_customer: 1,
                mark_completed: 0
              });
              toast(`کد رهگیری سفارش #${faId(oid)} از طریق OCR ثبت شد ✓`);
              await loadLogisticsDashboard();
              if (typeof fetchOrders === 'function') fetchOrders();
            } catch (err) {
              toast(err.message || 'خطا در ذخیره کد رهگیری', 'error');
            }
          }
        }
      });
      return;
    }

    const certBtn = e.target.closest('[data-open-cert], [data-logi-cert-order]');
    if (certBtn) {
      if (!window.RasadkhanehCertificate) { toast('ماژول گواهی تصویری هنوز بارگذاری نشده است', 'error'); return; }
      const mode = certBtn.dataset.openCert || 'logistics';
      if (mode === 'drawer' && state.openDetail) {
        window.RasadkhanehCertificate.openModal(state.openDetail);
        return;
      }
      if (mode === 'detail' && state.pageOrderDetail) {
        window.RasadkhanehCertificate.openModal(state.pageOrderDetail);
        return;
      }
      const oid = Number(certBtn.dataset.certOrder || certBtn.dataset.logiCertOrder) || 0;
      if (!oid) return;
      const prevTxt = certBtn.textContent;
      certBtn.disabled = true;
      certBtn.textContent = 'در حال آماده‌سازی…';
      if (typeof window.RasadkhanehCertificate.showLoading === 'function') {
        window.RasadkhanehCertificate.showLoading('در حال دریافت اطلاعات مرسوله و ساخت گواهی…');
      }
      try {
        const d = await api('rasadkhaneh_get_order', { order_id: oid });
        if (d && d.order) {
          await window.RasadkhanehCertificate.openModal(d.order);
        } else {
          if (typeof window.RasadkhanehCertificate.hideModal === 'function') window.RasadkhanehCertificate.hideModal();
          toast('اطلاعات سفارش یافت نشد', 'error');
        }
      } catch (err) {
        if (typeof window.RasadkhanehCertificate.hideModal === 'function') window.RasadkhanehCertificate.hideModal();
        toast(err.message || 'خطا در دریافت اطلاعات سفارش برای گواهی تصویری', 'error');
      } finally {
        certBtn.disabled = false;
        certBtn.textContent = prevTxt;
      }
    }
  });

  applyRolePermissions();
  if (canCap('rh_manage_roles')) setTimeout(() => loadRolesMatrix(false), 60);

  // Expose Orders & Statuses bridge for modular views (e.g. Kanban board & Custom Statuses)
  window.RasadkhanehOrders = {
    api,
    openOrder,
    fetchOrders,
    fetchStats,
    getQueryParams: buildOrderQueryParams,
    updateStatusCounts(counts) {
      if (!counts) return;
      state.statusCounts = counts;
      renderChips();
      const navCount = document.getElementById('navOrdersCount');
      if (navCount) navCount.textContent = fa(state.statusCounts.all ?? state.total ?? 0);
    },
    syncStatuses(newStatuses) {
      hydrateStatuses(newStatuses);
      renderChips();
      renderTable();
    },
    toast,
    STATUS,
    STATUS_META,
    fa,
    faId,
    money,
    esc,
  };

    // Restore active order or section on page load / refresh
  (function bootInitialRoute() {
    let bootOrderId = Number(SB.initialOrderId) || 0;
    try {
      const urlOid = Number(new URLSearchParams(window.location.search || '').get('order_id')) || 0;
      if (urlOid > 0) bootOrderId = urlOid;
    } catch (e) { /* ignore */ }
    if (bootOrderId > 0) {
      if (root) root.classList.remove('rh-booting');
      openOrderPage(bootOrderId, false);
      return;
    }
    const allowedSections = ['orders', 'customers', 'products', 'warehouse', 'logistics', 'reports', 'tracking', 'telegram', 'messages', 'print-studio', 'activity-log', 'settings'];
    let bootSection = '';
    try {
      const hashSec = (window.location.hash || '').replace(/^#/, '');
      const savedSec = localStorage.getItem('rh-active-section') || '';
      if (allowedSections.includes(hashSec)) bootSection = hashSec;
      else if (allowedSections.includes(savedSec)) bootSection = savedSec;
    } catch (e) {}
    if (bootSection && bootSection !== 'orders') {
      switchSection(bootSection, false);
    }
    if (root) root.classList.remove('rh-booting');
  })();

})();
