/**
 * Rasadkhaneh Orders Kanban Board & Custom Order Statuses Manager (v2.2.0).
 */
(function (global) {
  'use strict';

  const $ = (s, ctx = document) => ctx.querySelector(s);
  const $$ = (s, ctx = document) => Array.from(ctx.querySelectorAll(s));
  const getBridge = () => global.RasadkhanehOrders || null;

  const VIEW_KEY = 'rh-orders-view';
  const HIDDEN_COLS_KEY = 'rh-kanban-hidden-cols';
  const EXCLUDED_SLUGS = new Set(['draft', 'checkout-draft', 'trash', 'auto-draft']);
  const SENSITIVE_SLUGS = new Set(['cancelled', 'refunded', 'failed']);
  const PRESET_COLORS = [
    '#8b5cf6', '#ec4899', '#e01b48', '#f59e0b',
    '#10b981', '#06b6d4', '#3b82f6', '#6366f1'
  ];

  const kbState = {
    view: 'table', // 'table' | 'kanban'
    columns: {},   // slug -> { orders: [], total: 0, page: 1, hasMore: false, pageAmount: 0 }
    hiddenCols: new Set(),
    loading: false,
    reqSeq: 0,
    dragOrderId: 0,
    dragFromSlug: '',
    dragCardHeight: 112,
    dropTargetSlug: '',
    dropTargetIndex: 0,
    justDroppedId: 0,
    customStatuses: [],
    editingSlug: '',
    pendingDeleteSlug: '',
    canManage: true,
  };

  function loadPrefs() {
    try {
      const v = localStorage.getItem(VIEW_KEY);
      if (v === 'kanban' || v === 'table') kbState.view = v;
      const h = JSON.parse(localStorage.getItem(HIDDEN_COLS_KEY) || '[]');
      if (Array.isArray(h)) kbState.hiddenCols = new Set(h.map(String));
    } catch (e) {}
  }

  function saveHiddenCols() {
    try {
      localStorage.setItem(HIDDEN_COLS_KEY, JSON.stringify(Array.from(kbState.hiddenCols)));
    } catch (e) {}
  }

  function getOrderedStatusSlugs() {
    const b = getBridge();
    if (!b || !b.STATUS) return [];
    const preferred = ['pending', 'processing', 'onhold'];
    const all = Object.keys(b.STATUS).filter(k => !EXCLUDED_SLUGS.has(k));
    const tail = ['completed', 'cancelled', 'refunded', 'failed'];
    const mid = all.filter(k => !preferred.includes(k) && !tail.includes(k));
    const ordered = [
      ...preferred.filter(k => all.includes(k)),
      ...mid,
      ...tail.filter(k => all.includes(k)),
    ];
    return ordered;
  }

  function getVisibleColumnSlugs() {
    const all = getOrderedStatusSlugs();
    const vis = all.filter(k => !kbState.hiddenCols.has(k));
    return vis.length ? vis : all;
  }

  function applyCustomCss(cssText) {
    let styleEl = document.getElementById('rhCustomStatusStyles');
    if (!styleEl) {
      styleEl = document.createElement('style');
      styleEl.id = 'rhCustomStatusStyles';
      document.head.appendChild(styleEl);
    }
    styleEl.textContent = cssText || '';
  }

  /* ================= View Switcher ================= */
  function setOrdersView(mode, opts = {}) {
    const next = mode === 'kanban' ? 'kanban' : 'table';
    kbState.view = next;
    try { localStorage.setItem(VIEW_KEY, next); } catch (e) {}

    $$('.ovs-btn').forEach(btn => {
      const active = btn.dataset.ordersView === next;
      btn.classList.toggle('active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    const ordersCard = $('#ordersCard');
    const chips = $('#chips');
    const kbWrap = $('#ordersKanbanWrap');
    const colToggleWrap = $('#colToggleBtn')?.closest('.pop-wrap');

    if (ordersCard) ordersCard.hidden = next === 'kanban';
    if (chips) chips.hidden = next === 'kanban';
    if (kbWrap) kbWrap.hidden = next !== 'kanban';
    if (colToggleWrap) colToggleWrap.style.display = next === 'kanban' ? 'none' : '';

    if (next === 'kanban') {
      renderColumnsMenu();
      if (!opts.skipFetch) fetchKanban();
    } else if (!opts.skipFetch) {
      const b = getBridge();
      if (b && typeof b.fetchOrders === 'function') b.fetchOrders();
    }
  }

  /* ================= Kanban Column Visibility Menu ================= */
  function renderColumnsMenu() {
    const menu = $('#kbColsMenu');
    const b = getBridge();
    if (!menu || !b) return;
    const slugs = getOrderedStatusSlugs();
    menu.innerHTML = `<div class="col-menu-title">نمایش ستون‌های کانبان</div>` + slugs.map(slug => {
      const st = b.STATUS[slug] || { label: slug };
      const checked = !kbState.hiddenCols.has(slug);
      return `<label class="col-chk"><input type="checkbox" data-kb-col-toggle="${b.esc(slug)}" ${checked ? 'checked' : ''}> ${b.esc(st.label)}</label>`;
    }).join('');
  }

  /* ================= Fetch & Render Kanban ================= */
  async function fetchKanban(singleSlug = '', page = 1) {
    const b = getBridge();
    if (!b) return;
    const slugs = singleSlug ? [singleSlug] : getVisibleColumnSlugs();
    if (!slugs.length) return;

    const seq = singleSlug ? kbState.reqSeq : ++kbState.reqSeq;
    const wrap = $('#ordersKanbanWrap');
    if (!singleSlug) {
      kbState.loading = true;
      if (wrap) wrap.classList.add('is-loading');
    }

    try {
      const qParams = typeof b.getQueryParams === 'function' ? b.getQueryParams() : {};
      const payload = Object.assign({}, qParams, {
        statuses: slugs.join(','),
        per_col: 15,
        page: page,
      });
      delete payload.status;
      delete payload.per_page;

      const data = await b.api('rasadkhaneh_get_kanban', payload);
      if (!singleSlug && seq !== kbState.reqSeq) return;

      const cols = data.columns || {};
      if (singleSlug && cols[singleSlug] && kbState.columns[singleSlug] && page > 1) {
        const prev = kbState.columns[singleSlug];
        const seen = new Set((prev.orders || []).map(o => +o.id));
        const extra = (cols[singleSlug].orders || []).filter(o => !seen.has(+o.id));
        kbState.columns[singleSlug] = {
          orders: [...(prev.orders || []), ...extra],
          total: cols[singleSlug].total,
          page: cols[singleSlug].page,
          hasMore: cols[singleSlug].hasMore,
          pageAmount: (prev.pageAmount || 0) + (cols[singleSlug].pageAmount || 0),
        };
      } else {
        Object.keys(cols).forEach(k => {
          kbState.columns[k] = cols[k];
        });
      }

      if (data.statusCounts && typeof b.updateStatusCounts === 'function') {
        b.updateStatusCounts(data.statusCounts);
      }
      renderKanbanBoard();
    } catch (err) {
      if (!singleSlug && seq !== kbState.reqSeq) return;
      b.toast(err.message || 'خطا در بارگذاری نمای کانبان', 'error');
    } finally {
      if (!singleSlug && seq === kbState.reqSeq) {
        kbState.loading = false;
        if (wrap) wrap.classList.remove('is-loading');
      }
    }
  }

  function renderCardHtml(o, slug) {
    const b = getBridge();
    const orderNum = o.orderNumber || o.id;
    const subMeta = [o.city, o.phone ? b.faId(o.phone) : ''].filter(Boolean).join(' · ');
    const previews = (o.itemsPreview || []).slice(0, 3);
    const thumbsHtml = previews.map(it =>
      `<span class="mini-th">${it.img ? `<img src="${b.esc(it.img)}" alt="">` : b.esc(Array.from(it.n || '•')[0] || '•')}</span>`
    ).join('');
    const firstItem = previews[0] ? previews[0].n : '';
    const itemCount = Number(o.itemsCount || previews.length || 0);
    const itemLabel = firstItem
      ? (itemCount > 1 ? `${firstItem} و ${b.fa(itemCount - 1)} مورد دیگر` : firstItem)
      : `${b.fa(itemCount)} قلم کالا`;

    const tags = [];
    if (o.isDelayed) tags.push(`<span class="kb-tag is-warn">تأخیر +${b.fa(o.delayHours || 24)}س</span>`);
    if (o.customerNote) tags.push(`<span class="kb-tag is-info" title="${b.esc(o.customerNote)}">یادداشت مشتری</span>`);
    if (o.trackingCode) tags.push(`<span class="kb-tag is-ok num" title="کد رهگیری">${b.esc(b.faId(o.trackingCode))}</span>`);
    else if (o.shippingMethod) tags.push(`<span class="kb-tag">${b.esc(o.shippingMethod)}</span>`);

    return `
      <article class="kb-card" draggable="true" data-kb-order="${o.id}" data-kb-status="${b.esc(slug)}">
        <div class="kb-card-top">
          <div class="kb-card-id num"><span>#</span>${b.esc(b.faId(orderNum))}</div>
          <div class="kb-card-date num">${b.esc(o.date || '')} ${b.esc(o.time || '')}</div>
        </div>
        <div class="kb-card-cust">${b.esc(o.name || 'مشتری مهمان')}</div>
        ${subMeta ? `<div class="kb-card-sub">${b.esc(subMeta)}</div>` : ''}
        <div class="kb-card-items">
          ${thumbsHtml ? `<div class="kb-card-thumbs">${thumbsHtml}</div>` : ''}
          <div class="kb-card-item-txt" title="${b.esc(itemLabel)}">${b.esc(itemLabel)}</div>
        </div>
        ${tags.length ? `<div class="kb-card-tags">${tags.join('')}</div>` : ''}
        <div class="kb-card-foot">
          <div class="kb-card-total num">${b.money(o.total || 0)}</div>
          <div class="kb-card-pay" title="${b.esc(o.payment || '')}">${b.esc(o.payment || '—')}</div>
        </div>
      </article>
    `;
  }

  function renderKanbanBoard() {
    const board = $('#ordersKanbanBoard');
    const b = getBridge();
    if (!board || !b) return;
    const slugs = getVisibleColumnSlugs();

    board.innerHTML = slugs.map(slug => {
      const st = b.STATUS[slug] || { label: slug };
      const col = kbState.columns[slug] || { orders: [], total: 0, page: 1, hasMore: false, pageAmount: 0 };
      const orders = col.orders || [];
      const sumVal = orders.reduce((acc, o) => acc + (Number(o.total) || 0), 0);
      const customStyle = st.color ? ` style="--col-color:${b.esc(st.color)}"` : '';

      const cardsHtml = orders.length
        ? orders.map(o => renderCardHtml(o, slug)).join('')
        : `<div class="kb-col-empty">سفارشی در این وضعیت نیست</div>`;

      const moreHtml = col.hasMore
        ? `<button type="button" class="kb-more-btn" data-kb-more="${b.esc(slug)}">بارگذاری بیشتر (${b.fa(Math.max(0, (col.total || 0) - orders.length))} باقی‌مانده)</button>`
        : '';

      return `
        <div class="kb-col" data-status="${b.esc(slug)}" data-kb-col="${b.esc(slug)}"${customStyle}>
          <div class="kb-col-head">
            <div class="kb-col-head-top">
              <div class="kb-col-title">
                <span class="kb-col-dot"></span>
                <span class="kb-col-name">${b.esc(st.label)}</span>
              </div>
              <span class="kb-col-cnt num">${b.fa(col.total || 0)}</span>
            </div>
            <div class="kb-col-sum">
              <span>مجموع نمایش‌داده‌شده:</span>
              <b class="num">${b.money(sumVal)}</b>
            </div>
          </div>
          <div class="kb-col-body" data-kb-dropzone="${b.esc(slug)}">
            ${cardsHtml}
            ${moreHtml}
          </div>
        </div>
      `;
    }).join('');
  }

  async function moveCardToStatus(orderId, fromSlug, toSlug, insertIdx = 0) {
    const b = getBridge();
    if (!b || !orderId || !toSlug || fromSlug === toSlug) return;

    const toLabel = (b.STATUS[toSlug] && b.STATUS[toSlug].label) || toSlug;
    if (SENSITIVE_SLUGS.has(toSlug)) {
      if (!global.confirm(`آیا مطمئن هستید که می‌خواهید وضعیت سفارش #${b.faId(orderId)} را به «${toLabel}» تغییر دهید؟`)) {
        return;
      }
    }

    const srcCol = kbState.columns[fromSlug];
    const dstCol = kbState.columns[toSlug];
    if (!srcCol || !dstCol) return;

    const idx = (srcCol.orders || []).findIndex(o => +o.id === +orderId);
    if (idx === -1) return;
    const [moved] = srcCol.orders.splice(idx, 1);
    const prevStatus = moved.status;
    moved.status = toSlug;
    srcCol.total = Math.max(0, (srcCol.total || 1) - 1);
    const safeIdx = Math.max(0, Math.min(Number(insertIdx) || 0, dstCol.orders.length));
    dstCol.orders.splice(safeIdx, 0, moved);
    dstCol.total = (dstCol.total || 0) + 1;

    // Optimistic render with landing animation so the eye tracks the moved card
    kbState.justDroppedId = +orderId;
    renderKanbanBoard();
    const cardEl = document.querySelector(`.kb-card[data-kb-order="${orderId}"]`);
    if (cardEl) {
      cardEl.classList.add('is-just-dropped', 'is-saving');
      try { cardEl.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); } catch (e) {}
      setTimeout(() => {
        cardEl.classList.remove('is-just-dropped');
        if (kbState.justDroppedId === +orderId) kbState.justDroppedId = 0;
      }, 1200);
    }

    try {
      await b.api('rasadkhaneh_update_status', { order_id: orderId, status: toSlug });
      b.toast(`وضعیت سفارش #${b.faId(orderId)} به «${toLabel}» تغییر کرد`);
      if (typeof b.fetchStats === 'function') b.fetchStats();
    } catch (err) {
      // Rollback on failure
      const dIdx = dstCol.orders.findIndex(o => +o.id === +orderId);
      if (dIdx !== -1) dstCol.orders.splice(dIdx, 1);
      moved.status = prevStatus;
      srcCol.orders.splice(idx, 0, moved);
      srcCol.total = (srcCol.total || 0) + 1;
      dstCol.total = Math.max(0, (dstCol.total || 1) - 1);
      renderKanbanBoard();
      b.toast(err.message || 'خطا در تغییر وضعیت سفارش', 'error');
    } finally {
      const c2 = document.querySelector(`.kb-card[data-kb-order="${orderId}"]`);
      if (c2) c2.classList.remove('is-saving');
    }
  }

  /* ================= Custom Status Manager Modal ================= */
  function openStatusModal() {
    const scrim = $('#rhStatusModalScrim');
    const modal = $('#rhStatusModal');
    if (!modal) return;
    resetStatusForm();
    if (scrim) scrim.classList.add('open');
    modal.hidden = false;
    modal.classList.add('open');
    loadCustomStatuses();
  }

  function closeStatusModal() {
    const scrim = $('#rhStatusModalScrim');
    const modal = $('#rhStatusModal');
    if (scrim) scrim.classList.remove('open');
    if (modal) {
      modal.classList.remove('open');
      modal.hidden = true;
    }
    kbState.pendingDeleteSlug = '';
  }

  function resetStatusForm() {
    kbState.editingSlug = '';
    const titleEl = $('#csFormTitle');
    const labelIn = $('#csLabelInput');
    const slugIn = $('#csSlugInput');
    const colorIn = $('#csColorInput');
    const paidIn = $('#csPaidInput');
    const saveBtn = $('#csSaveBtn');
    const cancelEditBtn = $('#csCancelEditBtn');

    if (titleEl) titleEl.textContent = 'افزودن وضعیت سفارشی جدید';
    if (labelIn) labelIn.value = '';
    if (slugIn) { slugIn.value = ''; slugIn.disabled = false; }
    if (colorIn) colorIn.value = '#8b5cf6';
    if (paidIn) paidIn.checked = true;
    if (saveBtn) saveBtn.textContent = 'ایجاد وضعیت';
    if (cancelEditBtn) cancelEditBtn.hidden = true;
    syncColorSwatches('#8b5cf6');
    updateStatusPreview();
  }

  function syncColorSwatches(hex) {
    const norm = String(hex || '#8b5cf6').toLowerCase();
    $$('.cs-cbtn').forEach(btn => {
      btn.classList.toggle('active', (btn.dataset.csColor || '').toLowerCase() === norm);
    });
  }

  function updateStatusPreview() {
    const badge = $('#csPreviewBadge');
    if (!badge) return;
    const lbl = ($('#csLabelInput')?.value || '').trim() || 'پیش‌نمایش وضعیت';
    const col = $('#csColorInput')?.value || '#8b5cf6';
    badge.textContent = lbl;
    badge.style.setProperty('--b-fg', col);
    badge.style.setProperty('--b-bg', `color-mix(in srgb, ${col} 15%, transparent)`);
  }

  async function loadCustomStatuses() {
    const b = getBridge();
    const listEl = $('#csList');
    if (!b || !listEl) return;
    listEl.innerHTML = `<div class="cs-empty">در حال دریافت فهرست وضعیت‌ها…</div>`;
    try {
      const data = await b.api('rasadkhaneh_list_custom_statuses');
      kbState.customStatuses = data.customStatuses || [];
      kbState.canManage = data.canManage !== false;
      const formWrap = $('#csFormWrap');
      if (formWrap) formWrap.style.display = kbState.canManage ? '' : 'none';
      if (data.css !== undefined) applyCustomCss(data.css);
      renderCustomStatusList();
    } catch (err) {
      listEl.innerHTML = `<div class="cs-empty">${b.esc(err.message || 'خطا در دریافت وضعیت‌ها')}</div>`;
    }
  }

  function renderCustomStatusList() {
    const listEl = $('#csList');
    const b = getBridge();
    if (!listEl || !b) return;
    const items = kbState.customStatuses || [];
    if (!items.length) {
      listEl.innerHTML = `<div class="cs-empty">هنوز وضعیت سفارشی تعریف نشده است.<br>از فرم کنار می‌توانید اولین وضعیت دلخواه (مثلاً «در حال بسته‌بندی» یا «تحویل به پیک») را بسازید.</div>`;
      return;
    }

    const otherStatusOpts = Object.keys(b.STATUS)
      .filter(k => !EXCLUDED_SLUGS.has(k))
      .map(k => ({ slug: k, label: (b.STATUS[k] && b.STATUS[k].label) || k }));

    listEl.innerHTML = items.map(st => {
      const isPendingDel = kbState.pendingDeleteSlug === st.slug;
      const reassignHtml = isPendingDel ? `
        <div class="cs-reassign-box">
          <p>این وضعیت دارای ${b.fa(st.orderCount || 0)} سفارش است. پیش از حذف، سفارش‌ها به کدام وضعیت منتقل شوند؟</p>
          <div class="cs-reassign-acts">
            <select data-cs-reassign-sel="${b.esc(st.slug)}">
              ${otherStatusOpts.filter(o => o.slug !== st.slug).map(o => `<option value="${b.esc(o.slug)}" ${o.slug === 'processing' ? 'selected' : ''}>${b.esc(o.label)}</option>`).join('')}
            </select>
            <button type="button" class="btn primary" data-cs-confirm-del="${b.esc(st.slug)}">انتقال و حذف</button>
            <button type="button" class="btn" data-cs-cancel-del>انصراف</button>
          </div>
        </div>
      ` : '';

      return `
        <div>
          <div class="cs-item">
            <div class="cs-item-main">
              <span class="cs-swatch" style="background:${b.esc(st.color)};color:${b.esc(st.color)}"></span>
              <div class="cs-item-info">
                <div class="cs-item-lbl">
                  <span>${b.esc(st.label)}</span>
                  ${st.is_paid ? '<span class="cs-paid-tag">محسوب در فروش</span>' : ''}
                </div>
                <div class="cs-item-meta">
                  <code>wc-${b.esc(st.slug)}</code>
                  <span>${b.fa(st.orderCount || 0)} سفارش</span>
                </div>
              </div>
            </div>
            ${kbState.canManage ? `
            <div class="cs-item-acts">
              <button type="button" class="cs-icon-btn" data-cs-edit="${b.esc(st.slug)}" title="ویرایش">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
              </button>
              <button type="button" class="cs-icon-btn is-del" data-cs-del="${b.esc(st.slug)}" title="حذف">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
              </button>
            </div>` : ''}
          </div>
          ${reassignHtml}
        </div>
      `;
    }).join('');
  }

  function applyLiveStatusesUpdate(data) {
    const b = getBridge();
    if (!b) return;
    kbState.customStatuses = data.customStatuses || [];
    if (data.css !== undefined) applyCustomCss(data.css);
    if (data.allStatuses && typeof b.syncStatuses === 'function') {
      b.syncStatuses(data.allStatuses);
    }
    renderCustomStatusList();
    renderColumnsMenu();
    if (kbState.view === 'kanban') {
      fetchKanban();
    } else if (typeof b.fetchOrders === 'function') {
      b.fetchOrders();
    }
  }

  async function saveCustomStatus(e) {
    if (e) e.preventDefault();
    const b = getBridge();
    if (!b) return;
    const label = ($('#csLabelInput')?.value || '').trim();
    const slug = ($('#csSlugInput')?.value || '').trim();
    const color = $('#csColorInput')?.value || '#8b5cf6';
    const isPaid = $('#csPaidInput')?.checked ? 1 : 0;
    const btn = $('#csSaveBtn');

    if (!label) { b.toast('عنوان فارسی وضعیت را وارد کنید.', 'error'); return; }
    if (!slug) { b.toast('شناسه انگلیسی (Slug) را وارد کنید.', 'error'); return; }

    if (btn) btn.disabled = true;
    try {
      const data = await b.api('rasadkhaneh_save_custom_status', {
        label,
        slug,
        color,
        is_paid: isPaid,
        is_edit: kbState.editingSlug ? 1 : 0,
      });
      b.toast(data.message || 'وضعیت سفارشی ذخیره شد ✓');
      resetStatusForm();
      applyLiveStatusesUpdate(data);
    } catch (err) {
      b.toast(err.message || 'خطا در ذخیره وضعیت سفارشی', 'error');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  async function deleteCustomStatus(slug, reassignTo = '') {
    const b = getBridge();
    if (!b || !slug) return;
    try {
      const data = await b.api('rasadkhaneh_delete_custom_status', {
        slug,
        reassign_to: reassignTo,
      });
      kbState.pendingDeleteSlug = '';
      b.toast(data.message || 'وضعیت سفارشی حذف شد ✓');
      if (kbState.editingSlug === slug) resetStatusForm();
      applyLiveStatusesUpdate(data);
    } catch (err) {
      if (err.data && err.data.needReassign) {
        kbState.pendingDeleteSlug = slug;
        renderCustomStatusList();
      } else {
        b.toast(err.message || 'خطا در حذف وضعیت سفارشی', 'error');
      }
    }
  }

  /* ================= Event Binding ================= */
  function bindEvents() {
    // View switcher clicks
    document.addEventListener('click', e => {
      const ovs = e.target.closest('.ovs-btn');
      if (ovs) {
        setOrdersView(ovs.dataset.ordersView);
        return;
      }

      if (e.target.closest('#openStatusModalBtn')) {
        openStatusModal();
        return;
      }

      if (e.target.closest('[data-close-status-modal]') || e.target.id === 'rhStatusModalScrim') {
        closeStatusModal();
        return;
      }

      // Kanban columns popover toggle
      const kbColsBtn = e.target.closest('#kbColsBtn');
      if (kbColsBtn) {
        const menu = $('#kbColsMenu');
        if (menu) {
          const open = !menu.classList.contains('open');
          menu.classList.toggle('open', open);
          kbColsBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        return;
      }
      if (!e.target.closest('#kbColsMenu')) {
        $('#kbColsMenu')?.classList.remove('open');
        $('#kbColsBtn')?.setAttribute('aria-expanded', 'false');
      }

      // Load more in column
      const moreBtn = e.target.closest('[data-kb-more]');
      if (moreBtn) {
        const slug = moreBtn.dataset.kbMore;
        const cur = kbState.columns[slug];
        const nextPage = (cur && cur.page ? cur.page : 1) + 1;
        moreBtn.disabled = true;
        moreBtn.textContent = 'در حال بارگذاری…';
        fetchKanban(slug, nextPage);
        return;
      }

      // Open order drawer when clicking a Kanban card
      const kbCard = e.target.closest('.kb-card');
      if (kbCard) {
        const oid = Number(kbCard.dataset.kbOrder) || 0;
        const b = getBridge();
        if (oid > 0 && b && typeof b.openOrder === 'function') {
          b.openOrder(oid);
        }
        return;
      }

      // Status modal preset color swatch
      const cbtn = e.target.closest('.cs-cbtn');
      if (cbtn) {
        const hex = cbtn.dataset.csColor || '#8b5cf6';
        const cin = $('#csColorInput');
        if (cin) cin.value = hex;
        syncColorSwatches(hex);
        updateStatusPreview();
        return;
      }

      // Edit custom status
      const editBtn = e.target.closest('[data-cs-edit]');
      if (editBtn) {
        const slug = editBtn.dataset.csEdit;
        const st = kbState.customStatuses.find(x => x.slug === slug);
        if (st) {
          kbState.editingSlug = st.slug;
          const titleEl = $('#csFormTitle');
          const labelIn = $('#csLabelInput');
          const slugIn = $('#csSlugInput');
          const colorIn = $('#csColorInput');
          const paidIn = $('#csPaidInput');
          const saveBtn = $('#csSaveBtn');
          const cancelEditBtn = $('#csCancelEditBtn');
          if (titleEl) titleEl.textContent = `ویرایش وضعیت «${st.label}»`;
          if (labelIn) labelIn.value = st.label;
          if (slugIn) { slugIn.value = st.slug; slugIn.disabled = true; }
          if (colorIn) colorIn.value = st.color || '#8b5cf6';
          if (paidIn) paidIn.checked = !!st.is_paid;
          if (saveBtn) saveBtn.textContent = 'ذخیره تغییرات';
          if (cancelEditBtn) cancelEditBtn.hidden = false;
          syncColorSwatches(st.color || '#8b5cf6');
          updateStatusPreview();
          labelIn?.focus();
        }
        return;
      }

      if (e.target.closest('#csCancelEditBtn')) {
        resetStatusForm();
        return;
      }

      // Delete custom status
      const delBtn = e.target.closest('[data-cs-del]');
      if (delBtn) {
        const slug = delBtn.dataset.csDel;
        const st = kbState.customStatuses.find(x => x.slug === slug);
        if (!st) return;
        if ((st.orderCount || 0) > 0) {
          kbState.pendingDeleteSlug = slug;
          renderCustomStatusList();
        } else if (global.confirm(`وضعیت سفارشی «${st.label}» حذف شود؟`)) {
          deleteCustomStatus(slug, '');
        }
        return;
      }

      const confirmDel = e.target.closest('[data-cs-confirm-del]');
      if (confirmDel) {
        const slug = confirmDel.dataset.csConfirmDel;
        const sel = document.querySelector(`[data-cs-reassign-sel="${slug}"]`);
        deleteCustomStatus(slug, sel ? sel.value : 'processing');
        return;
      }

      if (e.target.closest('[data-cs-cancel-del]')) {
        kbState.pendingDeleteSlug = '';
        renderCustomStatusList();
        return;
      }
    });

    // Column visibility toggle checkbox
    document.addEventListener('change', e => {
      const chk = e.target.closest('[data-kb-col-toggle]');
      if (chk) {
        const slug = chk.dataset.kbColToggle;
        if (chk.checked) kbState.hiddenCols.delete(slug);
        else kbState.hiddenCols.add(slug);
        saveHiddenCols();
        fetchKanban();
      }
    });

    // Status form live preview & submit
    $('#csLabelInput')?.addEventListener('input', updateStatusPreview);
    $('#csColorInput')?.addEventListener('input', e => {
      syncColorSwatches(e.target.value);
      updateStatusPreview();
    });
    $('#csForm')?.addEventListener('submit', saveCustomStatus);

    // Drag & Drop handlers on Kanban board with live animated gap placeholder
    const board = $('#ordersKanbanBoard');
    let dropPh = null;
    function ensurePlaceholder() {
      if (!dropPh) {
        dropPh = document.createElement('div');
        dropPh.className = 'kb-drop-placeholder';
        dropPh.setAttribute('aria-hidden', 'true');
      }
      return dropPh;
    }
    function clearPlaceholder() {
      if (dropPh && dropPh.parentNode) {
        dropPh.classList.remove('is-open');
        dropPh.style.height = '0px';
        dropPh.parentNode.removeChild(dropPh);
      }
      kbState.dropTargetSlug = '';
      kbState.dropTargetIndex = 0;
    }
    function placePlaceholderInCol(col, clientY) {
      const slug = col.dataset.kbCol || '';
      if (!slug || slug === kbState.dragFromSlug) {
        clearPlaceholder();
        return;
      }
      const body = col.querySelector('.kb-col-body');
      if (!body) return;
      const cards = Array.from(body.querySelectorAll('.kb-card:not(.is-dragging)'));
      let insertBeforeEl = null;
      let targetIdx = cards.length;
      for (let i = 0; i < cards.length; i++) {
        const r = cards[i].getBoundingClientRect();
        if (clientY < r.top + r.height / 2) {
          insertBeforeEl = cards[i];
          targetIdx = i;
          break;
        }
      }
      const ph = ensurePlaceholder();
      const targetH = Math.max(76, Math.min(kbState.dragCardHeight || 112, 180));
      const sameSpot = (ph.parentNode === body) && (
        (insertBeforeEl && ph.nextSibling === insertBeforeEl) ||
        (!insertBeforeEl && !ph.nextElementSibling) ||
        (!insertBeforeEl && ph.nextElementSibling && ph.nextElementSibling.classList.contains('kb-more-btn'))
      );

      kbState.dropTargetSlug = slug;
      kbState.dropTargetIndex = targetIdx;

      if (!sameSpot) {
        const wasAttached = ph.parentNode === body;
        if (!wasAttached) {
          ph.classList.remove('is-open');
          ph.style.height = '0px';
        }
        const emptyEl = body.querySelector('.kb-col-empty');
        if (emptyEl) emptyEl.style.display = 'none';
        const moreBtn = body.querySelector('.kb-more-btn');
        if (insertBeforeEl) body.insertBefore(ph, insertBeforeEl);
        else if (moreBtn) body.insertBefore(ph, moreBtn);
        else body.appendChild(ph);

        // Force reflow when entering a new column so height expands smoothly
        if (!wasAttached) {
          void ph.offsetHeight;
          ph.style.height = `${targetH}px`;
          ph.classList.add('is-open');
        }
      }
    }

    if (board) {
      board.addEventListener('dragstart', e => {
        const card = e.target.closest('.kb-card');
        if (!card) return;
        kbState.dragOrderId = Number(card.dataset.kbOrder) || 0;
        kbState.dragFromSlug = card.dataset.kbStatus || '';
        kbState.dragCardHeight = Math.round(card.getBoundingClientRect().height || 112);
        card.classList.add('is-dragging');
        if (e.dataTransfer) {
          e.dataTransfer.effectAllowed = 'move';
          e.dataTransfer.setData('text/plain', String(kbState.dragOrderId));
        }
      });

      board.addEventListener('dragend', () => {
        $$('.kb-card.is-dragging').forEach(c => c.classList.remove('is-dragging'));
        $$('.kb-col.is-drag-over').forEach(c => c.classList.remove('is-drag-over'));
        $$('.kb-col-empty').forEach(el => { el.style.display = ''; });
        clearPlaceholder();
        kbState.dragOrderId = 0;
        kbState.dragFromSlug = '';
      });

      board.addEventListener('dragover', e => {
        const col = e.target.closest('.kb-col');
        if (!col) return;
        e.preventDefault();
        if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
        $$('.kb-col.is-drag-over').forEach(c => {
          if (c !== col) {
            c.classList.remove('is-drag-over');
            const em = c.querySelector('.kb-col-empty');
            if (em) em.style.display = '';
          }
        });
        col.classList.add('is-drag-over');
        placePlaceholderInCol(col, e.clientY);
      });

      board.addEventListener('dragleave', e => {
        const col = e.target.closest('.kb-col');
        if (col && !col.contains(e.relatedTarget)) {
          col.classList.remove('is-drag-over');
          const em = col.querySelector('.kb-col-empty');
          if (em) em.style.display = '';
          if (kbState.dropTargetSlug === col.dataset.kbCol) {
            clearPlaceholder();
          }
        }
      });

      board.addEventListener('drop', e => {
        const col = e.target.closest('.kb-col');
        if (!col) return;
        e.preventDefault();
        col.classList.remove('is-drag-over');
        const toSlug = col.dataset.kbCol || '';
        const oid = kbState.dragOrderId || Number(e.dataTransfer?.getData('text/plain')) || 0;
        const fromSlug = kbState.dragFromSlug;
        const insertIdx = kbState.dropTargetSlug === toSlug ? kbState.dropTargetIndex : 0;
        clearPlaceholder();
        if (oid > 0 && toSlug && fromSlug && toSlug !== fromSlug) {
          moveCardToStatus(oid, fromSlug, toSlug, insertIdx);
        }
      });
    }

    // Escape closes custom status modal
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && $('#rhStatusModal') && !$('#rhStatusModal').hidden) {
        closeStatusModal();
      }
    });
  }

  function init() {
    loadPrefs();
    bindEvents();
    if (kbState.view === 'kanban') {
      setOrdersView('kanban');
    } else {
      setOrdersView('table', { skipFetch: true });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  global.RasadkhanehKanban = {
    isKanban: () => kbState.view === 'kanban',
    setOrdersView,
    refresh: () => { if (kbState.view === 'kanban') fetchKanban(); },
    openStatusModal,
    closeStatusModal,
  };
})(window);
