/**
 * Rasadkhaneh Unified Print Studio Controller
 * Manages 3-in-1 Studio state, Inspector tabs, 2-way Live Canvas,
 * WP Media Library pickers, Presets, JSON Import/Export, and AJAX persistence.
 */
(function (global) {
  'use strict';

  const BLOCK_LABELS = {
    thermal: {
      header: 'سربرگ و برند فروشگاه',
      order_meta: 'اطلاعات سفارش',
      customer: 'مشخصات مشتری و آدرس',
      items: 'لیست اقلام سفارش',
      totals: 'جمع‌بندی مبالغ و پس‌کرایه',
      note: 'یادداشت مشتری',
      codes: 'بارکد و QR کد پیگیری',
      footer: 'پاورقی و شبکه‌های اجتماعی',
    },
    label: {
      top_bar: 'نوار بالای برچسب و وضعیت پرداخت',
      receiver: 'مشخصات گیرنده و کد پستی',
      sender: 'مشخصات فرستنده',
      shipment_meta: 'اطلاعات مرسوله (وزن / رهگیری)',
      items_summary: 'خلاصه محتویات بسته',
      note: 'یادداشت خریدار',
      handling_badges: 'برچسب‌های هشدار (شکستنی / رطوبت)',
      codes: 'بارکد و QR کد',
      footer: 'پاورقی سفارشی',
    },
    invoice: {
      header: 'سربرگ و عنوان فاکتور',
      parties: 'مشخصات فروشنده و خریدار',
      note: 'توضیحات خریدار',
      items_table: 'جدول اقلام و ستون‌ها',
      totals: 'جمع مبالغ و مبلغ به حروف',
      signatures: 'مهر و امضا',
      codes: 'QR کد و بارکد سفارش',
      footer: 'شرایط مرجوعی و پاورقی',
    },
    certificate: {
      header: 'سربرگ، لوگو و نشان تأیید',
      tracking_hero: 'باکس اصلی کد رهگیری',
      recipient: 'مشخصات گیرنده و مقصد',
      shipment_meta: 'مشخصات بسته (تعداد / وزن)',
      items_summary: 'خلاصه اقلام مرسوله',
      codes: 'بارکد و QR کد پیگیری',
      stamp: 'مهر و برچسب تحویل به پست',
      footer: 'پیام تشکر و راه‌های ارتباطی',
    },
  };

  function deepClone(obj) {
    return JSON.parse(JSON.stringify(obj || {}));
  }

  function esc(str) {
    return (global.RasadkhanehPrintEngine && global.RasadkhanehPrintEngine.esc)
      ? global.RasadkhanehPrintEngine.esc(str)
      : String(str == null ? '' : str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  }

  function faNum(val) {
    return (global.RasadkhanehPrintEngine && global.RasadkhanehPrintEngine.toFaDigits)
      ? global.RasadkhanehPrintEngine.toFaDigits(val)
      : String(val);
  }

  function showToast(msg) {
    const el = document.getElementById('toastMsg');
    const box = document.getElementById('toast');
    if (el && box) {
      el.textContent = msg;
      box.classList.add('show');
      clearTimeout(showToast._t);
      showToast._t = setTimeout(() => box.classList.remove('show'), 3200);
    }
  }

  async function ajaxPost(action, params) {
    const env = global.RASADKHANEH || {};
    const body = new URLSearchParams();
    body.append('action', action);
    body.append('nonce', env.nonce || '');
    Object.keys(params || {}).forEach(k => {
      const v = params[k];
      if (v !== undefined && v !== null) body.append(k, typeof v === 'string' ? v : JSON.stringify(v));
    });
    const res = await fetch(env.ajaxUrl, { method: 'POST', credentials: 'same-origin', body });
    const json = await res.json();
    if (!json || !json.success) {
      throw new Error((json && json.data && json.data.message) || 'خطا در ارتباط با سرور');
    }
    return json.data;
  }

  const state = {
    initialized: false,
    activeDoc: 'thermal',
    activeTab: 'paper',
    settings: null,
    presets: { thermal: [], label: [], invoice: [], certificate: [] },
    dirtyDocs: new Set(),
    zoom: 1,
    codPreview: false,
    batchPreview: false,
    showGuides: false,
    selectedOrderId: 'sample',
    recentOrdersLoaded: false,
    orderDetailCache: {},
    focusedBlockId: null,
    expandedBlockId: null,
    dragIndex: null,
  };

  function getEngine() {
    return global.RasadkhanehPrintEngine;
  }

  function getActiveOrders() {
    const eng = getEngine();
    if (!eng) return [];
    let baseOrder;
    if (state.selectedOrderId !== 'sample' && state.orderDetailCache[state.selectedOrderId]) {
      baseOrder = deepClone(state.orderDetailCache[state.selectedOrderId]);
      if (state.codPreview) {
        baseOrder.payMethod = 'cod';
        baseOrder.pay = 'پرداخت هنگام تحویل (پس‌کرایه)';
        baseOrder.isPaid = false;
      }
    } else {
      baseOrder = eng.getSampleOrder({ codMode: state.codPreview });
    }

    if (!state.batchPreview) return [baseOrder];
    const count = state.activeDoc === 'label' ? Math.max(2, Number(state.settings.label?.paper?.per_page || 2)) : 2;
    const arr = [];
    for (let i = 0; i < count; i++) {
      const copy = deepClone(baseOrder);
      copy.orderNumber = String((Number(baseOrder.orderNumber) || 4821) + i);
      arr.push(copy);
    }
    return arr;
  }

  function markDirty(docKey) {
    state.dirtyDocs.add(docKey || state.activeDoc);
    updateDirtyUI();
  }

  function clearDirty() {
    state.dirtyDocs.clear();
    updateDirtyUI();
  }

  function updateDirtyUI() {
    document.querySelectorAll('[data-dirty-doc]').forEach(dot => {
      const doc = dot.getAttribute('data-dirty-doc');
      dot.hidden = !(state.dirtyDocs.has(doc) || state.dirtyDocs.has('shared'));
    });
    const saveBtn = document.getElementById('psSaveBtn');
    if (saveBtn) {
      saveBtn.classList.toggle('is-dirty', state.dirtyDocs.size > 0);
    }
  }

  /* ==================== Live Preview Renderer ==================== */
  function renderPreview() {
    const eng = getEngine();
    const mount = document.getElementById('psPreviewMount');
    const styleEl = document.getElementById('psPreviewStyle');
    const frame = document.getElementById('psPaperFrame');
    const dimBadge = document.getElementById('psPaperDimBadge');
    if (!eng || !mount || !styleEl || !state.settings) return;

    const orders = getActiveOrders();
    const rendered = eng.render(state.activeDoc, orders, state.settings, { isPreview: true });

    styleEl.textContent = rendered.css || '';
    mount.innerHTML = rendered.bodyHtml || '';

    if (frame) {
      frame.setAttribute('data-mode', state.activeDoc);
      frame.classList.toggle('show-guides', !!state.showGuides);
    }
    if (dimBadge && rendered.meta) {
      const m = rendered.meta;
      dimBadge.textContent = m.label
        ? m.label
        : (m.heightMm ? `${faNum(m.widthMm)}×${faNum(m.heightMm)} mm` : `رول ${faNum(m.widthMm)} mm`);
    }
    const isCert = state.activeDoc === 'certificate';
    const dlCertBtn = document.getElementById('psDownloadCertBtn');
    if (dlCertBtn) dlCertBtn.hidden = !isCert;
    const batchChk = document.getElementById('psToggleBatch');
    if (batchChk && batchChk.closest('label')) batchChk.closest('label').hidden = isCert;
    const guidesChk = document.getElementById('psToggleGuides');
    if (guidesChk && guidesChk.closest('label')) guidesChk.closest('label').hidden = isCert;

    applyFocusedOutline();
    applyZoom();
  }

  function applyFocusedOutline() {
    const mount = document.getElementById('psPreviewMount');
    if (!mount) return;
    mount.querySelectorAll('[data-print-block]').forEach(el => {
      el.classList.toggle('ps-preview-focused', !!state.focusedBlockId && el.getAttribute('data-print-block') === state.focusedBlockId);
    });
  }

  function applyZoom() {
    const scaler = document.getElementById('psStageScaler');
    const valEl = document.getElementById('psZoomVal');
    if (scaler) scaler.style.transform = `scale(${state.zoom})`;
    if (valEl) valEl.textContent = `${faNum(Math.round(state.zoom * 100))}٪`;
  }

  function fitZoom() {
    const vp = document.getElementById('psCanvasViewport');
    const frame = document.getElementById('psPaperFrame');
    if (!vp || !frame) return;
    const sheet = frame.querySelector('.rh-th-sheet, .rh-lbl-sheet, .rh-inv-sheet, .rh-cert-sheet');
    if (!sheet) {
      state.zoom = 1;
      applyZoom();
      return;
    }
    const availW = Math.max(280, vp.clientWidth - 64);
    const sheetW = sheet.offsetWidth || 320;
    const ratio = Math.min(1.15, Math.max(0.5, availW / sheetW));
    state.zoom = Math.round(ratio * 20) / 20;
    applyZoom();
  }

  /* ==================== Presets Strip ==================== */
  function renderPresets() {
    const strip = document.getElementById('psPresetStrip');
    if (!strip || !state.settings) return;
    const list = state.presets[state.activeDoc] || [];
    const currentPreset = state.settings[state.activeDoc]?.preset || '';
    strip.innerHTML = list.map(pr => `
      <button type="button" class="ps-preset-pill ${currentPreset === pr.id ? 'active' : ''}" data-ps-preset="${esc(pr.id)}" title="${esc(pr.description || '')}">
        ${esc(pr.label)}
      </button>
    `).join('');
  }

  function applyPreset(presetId) {
    const list = state.presets[state.activeDoc] || [];
    const found = list.find(p => p.id === presetId);
    if (!found || !found.patch) return;
    const docCfg = state.settings[state.activeDoc];
    docCfg.preset = found.id;
    Object.keys(found.patch).forEach(sectionKey => {
      if (typeof found.patch[sectionKey] === 'object' && found.patch[sectionKey] !== null) {
        docCfg[sectionKey] = Object.assign({}, docCfg[sectionKey], deepClone(found.patch[sectionKey]));
      }
    });
    markDirty(state.activeDoc);
    renderPresets();
    renderInspector();
    renderPreview();
    setTimeout(fitZoom, 30);
    showToast(`قالب «${found.label}» اعمال شد`);
  }

  /* ==================== Shared Brand & Sender Tab ==================== */
  function renderBrandTab() {
    const sh = state.settings.shared;
    const logoPreview = sh.logo_url ? `<img src="${esc(sh.logo_url)}" alt="">` : 'لوگو';
    const stampPreview = sh.stamp_url ? `<img src="${esc(sh.stamp_url)}" alt="">` : 'مهر';

    return `
      <div class="ps-group">
        <div class="ps-group-title">لوگو و مهر فروشگاه (مشترک در هر ۴ سند)</div>
        <div class="ps-media-box">
          <div class="ps-media-thumb">${logoPreview}</div>
          <div class="ps-media-acts">
            <span style="font-size:12px;font-weight:700">لوگوی فروشگاه</span>
            <div class="ps-media-btns">
              <button type="button" class="btn" data-ps-media="logo">انتخاب از رسانه</button>
              ${sh.logo_url ? `<button type="button" class="btn" data-ps-media-clear="logo">حذف</button>` : ''}
            </div>
          </div>
        </div>
        <div class="ps-media-box">
          <div class="ps-media-thumb">${stampPreview}</div>
          <div class="ps-media-acts">
            <span style="font-size:12px;font-weight:700">مهر و امضای فروشگاه (فاکتور و گواهی)</span>
            <div class="ps-media-btns">
              <button type="button" class="btn" data-ps-media="stamp">انتخاب از رسانه</button>
              ${sh.stamp_url ? `<button type="button" class="btn" data-ps-media-clear="stamp">حذف</button>` : ''}
            </div>
          </div>
        </div>
      </div>

      <div class="ps-group">
        <div class="ps-group-title">مشخصات فرستنده و فروشگاه</div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>نام فروشگاه</label>
            <input type="text" data-bind="shared.store_name" value="${esc(sh.store_name)}" placeholder="خالی = نام سایت">
          </div>
          <div class="ps-field">
            <label>شعار / زیرعنوان کوتاه</label>
            <input type="text" data-bind="shared.tagline" value="${esc(sh.tagline)}" placeholder="مثلاً ارسال سریع به سراسر کشور">
          </div>
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>شماره تماس</label>
            <input type="text" dir="ltr" style="text-align:right" data-bind="shared.phone" value="${esc(sh.phone)}" placeholder="۰۲۱۸۸۰۰۰۰۰۰">
          </div>
          <div class="ps-field">
            <label>کد پستی فرستنده</label>
            <input type="text" dir="ltr" style="text-align:right" data-bind="shared.postcode" value="${esc(sh.postcode)}" placeholder="خالی = از ووکامرس">
          </div>
        </div>
        <div class="ps-field">
          <label>نشانی فروشگاه</label>
          <textarea rows="2" data-bind="shared.address" placeholder="خالی = خواندن خودکار از ووکامرس">${esc(sh.address)}</textarea>
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>وب‌سایت</label>
            <input type="text" dir="ltr" style="text-align:right" data-bind="shared.website" value="${esc(sh.website)}" placeholder="example.com">
          </div>
          <div class="ps-field">
            <label>اینستاگرام (بدون @)</label>
            <input type="text" dir="ltr" style="text-align:right" data-bind="shared.instagram" value="${esc(sh.instagram)}" placeholder="myshop">
          </div>
        </div>
      </div>

      <div class="ps-group">
        <div class="ps-group-title">اطلاعات رسمی و مالیاتی (برای فاکتور)</div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>کد اقتصادی</label>
            <input type="text" dir="ltr" style="text-align:right" data-bind="shared.economic_code" value="${esc(sh.economic_code)}">
          </div>
          <div class="ps-field">
            <label>شناسه ملی</label>
            <input type="text" dir="ltr" style="text-align:right" data-bind="shared.national_id" value="${esc(sh.national_id)}">
          </div>
        </div>
        <div class="ps-field">
          <label>شماره ثبت</label>
          <input type="text" dir="ltr" style="text-align:right" data-bind="shared.registration_no" value="${esc(sh.registration_no)}">
        </div>
      </div>

      <div class="ps-group">
        <div class="ps-group-title">تنظیمات عمومی چاپ در رصدخانه</div>
        <div class="ps-field">
          <label>دکمه چاپ سریع پیش‌فرض در لیست سفارش‌ها</label>
          <select data-bind="quick_print_default">
            <option value="invoice" ${state.settings.quick_print_default === 'invoice' ? 'selected' : ''}>فاکتور فروش</option>
            <option value="thermal" ${state.settings.quick_print_default === 'thermal' ? 'selected' : ''}>فیش حرارتی</option>
            <option value="label" ${state.settings.quick_print_default === 'label' ? 'selected' : ''}>برچسب پستی</option>
          </select>
        </div>
        <label class="ps-switch-row">
          <span>ثبت خودکار وضعیت «چاپ‌شده» روی سفارش</span>
          <label class="rh-switch"><input type="checkbox" data-bind-bool="auto_mark_printed" ${state.settings.auto_mark_printed ? 'checked' : ''}><span></span></label>
        </label>
        <div class="ps-field" style="margin-top:8px">
          <label>مدت اعتبار پیش‌فرض لینک اشتراک فاکتور</label>
          <select data-bind="invoice_share_default_ttl" data-type="int">
            <option value="0" ${Number(state.settings.invoice_share_default_ttl) === 0 ? 'selected' : ''}>دائمی (بدون انقضا)</option>
            <option value="7" ${Number(state.settings.invoice_share_default_ttl) === 7 ? 'selected' : ''}>۷ روز</option>
            <option value="30" ${Number(state.settings.invoice_share_default_ttl ?? 30) === 30 ? 'selected' : ''}>۳۰ روز (پیشنهادی)</option>
            <option value="90" ${Number(state.settings.invoice_share_default_ttl) === 90 ? 'selected' : ''}>۹۰ روز</option>
          </select>
        </div>
        <label class="ps-switch-row">
          <span>اعمال قالب استودیو روی فاکتور صفحه پیگیری مشتری</span>
          <label class="rh-switch"><input type="checkbox" data-bind-bool="sync_tracking_invoice" ${state.settings.sync_tracking_invoice ? 'checked' : ''}><span></span></label>
        </label>
      </div>
    `;
  }

  /* ==================== Dynamic Inspector Tab Dispatch ==================== */
  // Extensible registry so Tasks 4 & 5 can plug in specialized doc renderers cleanly
  const tabRenderers = {
    paper: {},
    style: {},
    blockOptions: {},
  };

  function renderPaperTab() {
    const custom = tabRenderers.paper[state.activeDoc];
    if (typeof custom === 'function') return custom(state.settings[state.activeDoc], state);

    const doc = state.settings[state.activeDoc];
    const p = doc.paper || {};
    if (state.activeDoc === 'thermal') {
      return `
        <div class="ps-group">
          <div class="ps-group-title">ابعاد رول و حاشیه فیش حرارتی</div>
          <div class="ps-grid-2">
            <div class="ps-field">
              <label>عرض کاغذ رول</label>
              <select data-bind="thermal.paper.width_mm" data-type="int">
                <option value="58" ${Number(p.width_mm) === 58 ? 'selected' : ''}>۵۸ میلی‌متر (باریک)</option>
                <option value="72" ${Number(p.width_mm) === 72 ? 'selected' : ''}>۷۲ میلی‌متر</option>
                <option value="80" ${Number(p.width_mm) === 80 ? 'selected' : ''}>۸۰ میلی‌متر (استاندارد)</option>
                <option value="0" ${Number(p.width_mm) === 0 ? 'selected' : ''}>عرض دلخواه</option>
              </select>
            </div>
            <div class="ps-field">
              <label>نسخه چاپی</label>
              <select data-bind="thermal.paper.copy_mode">
                <option value="customer" ${p.copy_mode === 'customer' ? 'selected' : ''}>فیش مشتری</option>
                <option value="courier" ${p.copy_mode === 'courier' ? 'selected' : ''}>فیش پیک / انبار</option>
                <option value="both" ${p.copy_mode === 'both' ? 'selected' : ''}>هر دو (مشتری + پیک)</option>
              </select>
            </div>
          </div>
        </div>
      `;
    }
    if (state.activeDoc === 'label') {
      return `
        <div class="ps-group">
          <div class="ps-group-title">ابعاد کاغذ و تعداد در برگ</div>
          <div class="ps-grid-2">
            <div class="ps-field">
              <label>سایز کاغذ</label>
              <select data-bind="label.paper.size">
                <option value="100x150" ${p.size === '100x150' ? 'selected' : ''}>لیبل ۱۰۰×۱۵۰mm</option>
                <option value="100x100" ${p.size === '100x100' ? 'selected' : ''}>لیبل ۱۰۰×۱۰۰mm</option>
                <option value="75x100" ${p.size === '75x100' ? 'selected' : ''}>لیبل ۷۵×۱۰۰mm</option>
                <option value="a6" ${p.size === 'a6' ? 'selected' : ''}>A6</option>
                <option value="a5" ${p.size === 'a5' ? 'selected' : ''}>A5</option>
                <option value="a4" ${p.size === 'a4' ? 'selected' : ''}>A4</option>
              </select>
            </div>
            <div class="ps-field">
              <label>تعداد برچسب در هر برگ</label>
              <select data-bind="label.paper.per_page" data-type="int">
                <option value="1" ${Number(p.per_page) === 1 ? 'selected' : ''}>۱ تایی</option>
                <option value="2" ${Number(p.per_page) === 2 ? 'selected' : ''}>۲ تایی</option>
                <option value="4" ${Number(p.per_page) === 4 ? 'selected' : ''}>۴ تایی (گرید ۲×۲)</option>
              </select>
            </div>
          </div>
        </div>
      `;
    }
    return `
      <div class="ps-group">
        <div class="ps-group-title">ابعاد برگه فاکتور</div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>اندازه برگه</label>
            <select data-bind="invoice.paper.size">
              <option value="a4" ${p.size === 'a4' ? 'selected' : ''}>A4 استاندارد</option>
              <option value="a5" ${p.size === 'a5' ? 'selected' : ''}>A5 فشرده</option>
            </select>
          </div>
          <div class="ps-field">
            <label>جهت چاپ</label>
            <select data-bind="invoice.paper.orientation">
              <option value="portrait" ${p.orientation === 'portrait' ? 'selected' : ''}>عمودی (Portrait)</option>
              <option value="landscape" ${p.orientation === 'landscape' ? 'selected' : ''}>افقی (Landscape)</option>
            </select>
          </div>
        </div>
      </div>
    `;
  }

  function renderBlocksTab() {
    const blocks = state.settings[state.activeDoc]?.blocks || [];
    const labels = BLOCK_LABELS[state.activeDoc] || {};
    const optRenderer = tabRenderers.blockOptions[state.activeDoc];

    return `
      <div class="ps-group-title" style="margin-bottom:2px">
        <span>بلوک‌های سند (برای تغییر ترتیب بکشید)</span>
      </div>
      <div class="ps-block-list" id="psBlockList">
        ${blocks.map((blk, idx) => {
          const isOpen = state.expandedBlockId === blk.id;
          const isFocused = state.focusedBlockId === blk.id;
          const optsHtml = isOpen
            ? (typeof optRenderer === 'function' ? optRenderer(blk, idx) : renderDefaultBlockOptions(blk, idx))
            : '';
          return `
            <div class="ps-block-card ${blk.enabled ? '' : 'is-disabled'} ${isFocused ? 'is-focused' : ''}" data-block-card="${esc(blk.id)}" data-block-index="${idx}" draggable="true">
              <div class="ps-block-head" data-block-toggle-open="${esc(blk.id)}">
                <span class="ps-drag-handle" title="کشیدن برای جابه‌جایی">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.7"/><circle cx="15" cy="6" r="1.7"/><circle cx="9" cy="12" r="1.7"/><circle cx="15" cy="12" r="1.7"/><circle cx="9" cy="18" r="1.7"/><circle cx="15" cy="18" r="1.7"/></svg>
                </span>
                <span class="ps-block-title">${esc(labels[blk.id] || blk.id)}</span>
                <div class="ps-block-move">
                  <button type="button" class="ps-mini-btn" data-block-move="up" data-block-index="${idx}" title="انتقال به بالا" ${idx === 0 ? 'disabled' : ''}>▲</button>
                  <button type="button" class="ps-mini-btn" data-block-move="down" data-block-index="${idx}" title="انتقال به پایین" ${idx === blocks.length - 1 ? 'disabled' : ''}>▼</button>
                </div>
                <label class="rh-switch" onclick="event.stopPropagation()">
                  <input type="checkbox" data-block-enable="${idx}" ${blk.enabled ? 'checked' : ''}>
                  <span></span>
                </label>
              </div>
              ${isOpen && optsHtml ? `<div class="ps-block-opts">${optsHtml}</div>` : ''}
            </div>
          `;
        }).join('')}
      </div>
    `;
  }

  function renderDefaultBlockOptions(blk, idx) {
    const opts = blk.options || {};
    const keys = Object.keys(opts);
    if (!keys.length) return '';
    const boolItems = keys.filter(k => typeof opts[k] === 'number' && k !== 'qr_size' && k !== 'max_items');
    if (!boolItems.length) return '';
    return `<div class="ps-chk-grid">${boolItems.map(k => `
      <label class="ps-chk-item">
        <input type="checkbox" data-block-opt-bool="${idx}:${esc(k)}" ${opts[k] ? 'checked' : ''}>
        <span>${esc(k)}</span>
      </label>
    `).join('')}</div>`;
  }

  function renderStyleTab() {
    const custom = tabRenderers.style[state.activeDoc];
    if (typeof custom === 'function') return custom(state.settings[state.activeDoc], state);

    const st = state.settings[state.activeDoc]?.style || {};
    return `
      <div class="ps-group">
        <div class="ps-group-title">تایپوگرافی و ارقام</div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>اندازه فونت <span>${faNum(st.font_size || 12)}px</span></label>
            <input type="range" min="9.5" max="16" step="0.5" data-bind="${state.activeDoc}.style.font_size" data-type="float" value="${esc(st.font_size || 12)}">
          </div>
          <div class="ps-field">
            <label>نمایش اعداد</label>
            <select data-bind="${state.activeDoc}.style.digits">
              <option value="fa" ${st.digits !== 'en' ? 'selected' : ''}>فارسی (۱۲۳)</option>
              <option value="en" ${st.digits === 'en' ? 'selected' : ''}>انگلیسی (123)</option>
            </select>
          </div>
        </div>
      </div>
    `;
  }

  function renderInspector() {
    const body = document.getElementById('psInspectorBody');
    if (!body || !state.settings) return;
    if (state.activeTab === 'brand') body.innerHTML = renderBrandTab();
    else if (state.activeTab === 'blocks') body.innerHTML = renderBlocksTab();
    else if (state.activeTab === 'style') body.innerHTML = renderStyleTab();
    else body.innerHTML = renderPaperTab();
  }

  /* ==================== Path Setter & WP Media Picker ==================== */
  function setPath(path, val) {
    const parts = path.split('.');
    let cur = state.settings;
    for (let i = 0; i < parts.length - 1; i++) {
      if (!cur[parts[i]] || typeof cur[parts[i]] !== 'object') cur[parts[i]] = {};
      cur = cur[parts[i]];
    }
    cur[parts[parts.length - 1]] = val;
    if (path === 'certificate.style.theme' && state.settings.certificate && state.settings.certificate.style) {
      const themePalettes = {
        light: { bg_color: '#ffffff', surface_color: '#f8fafc', text_color: '#0f172a' },
        dark: { bg_color: '#11131a', surface_color: '#1b1f2a', text_color: '#f8fafc' },
        gradient: { bg_color: '#1e1b4b', surface_color: '#2e2a63', text_color: '#ffffff' },
        postal: { bg_color: '#fffdf9', surface_color: '#f1f5f9', text_color: '#0f172a' },
      };
      if (themePalettes[val]) {
        Object.assign(state.settings.certificate.style, themePalettes[val]);
      }
    }
    if (parts[0] === 'shared' || parts.length === 1) markDirty('shared');
    else {
      if (state.settings[parts[0]] && state.settings[parts[0]].preset !== 'custom') {
        state.settings[parts[0]].preset = 'custom';
        renderPresets();
      }
      markDirty(parts[0]);
    }
  }

  function openMediaPicker(kind) {
    if (!global.wp || !global.wp.media) {
      showToast('کتابخانه رسانه وردپرس در دسترس نیست');
      return;
    }
    const frame = global.wp.media({
      title: kind === 'stamp' ? 'انتخاب تصویر مهر و امضای فروشگاه' : 'انتخاب لوگوی فروشگاه',
      button: { text: 'انتخاب تصویر' },
      library: { type: 'image' },
      multiple: false,
    });
    frame.on('select', () => {
      const att = frame.state().get('selection').first()?.toJSON();
      if (!att) return;
      const url = (att.sizes && att.sizes.medium && att.sizes.medium.url) || att.url || '';
      state.settings.shared[kind + '_id'] = Number(att.id) || 0;
      state.settings.shared[kind + '_url'] = url;
      markDirty('shared');
      renderInspector();
      renderPreview();
    });
    frame.open();
  }

  /* ==================== Real Orders Picker ==================== */
  async function loadRecentOrdersForPicker() {
    if (state.recentOrdersLoaded) return;
    state.recentOrdersLoaded = true;
    const sel = document.getElementById('psOrderPicker');
    if (!sel) return;
    try {
      const data = await ajaxPost('rasadkhaneh_get_orders', { page: 1, per_page: 10, status: 'all' });
      const rows = (data && data.orders) || [];
      rows.forEach(r => {
        const opt = document.createElement('option');
        opt.value = String(r.id);
        opt.textContent = `سفارش #${faNum(r.orderNumber || r.id)} — ${r.name || 'مشتری'}`;
        sel.appendChild(opt);
      });
    } catch (_) {
      // keep sample order only
    }
  }

  async function selectPreviewOrder(val) {
    state.selectedOrderId = val || 'sample';
    if (state.selectedOrderId !== 'sample' && !state.orderDetailCache[state.selectedOrderId]) {
      try {
        const data = await ajaxPost('rasadkhaneh_get_order', { order_id: state.selectedOrderId });
        if (data && data.order) state.orderDetailCache[state.selectedOrderId] = data.order;
      } catch (_) {
        state.selectedOrderId = 'sample';
      }
    }
    renderPreview();
  }

  /* ==================== Save, Reset, Test Print, JSON ==================== */
  async function saveSettings() {
    const btn = document.getElementById('psSaveBtn');
    if (btn) btn.disabled = true;
    try {
      const data = await ajaxPost('rasadkhaneh_save_print_settings', { settings: state.settings });
      if (data && data.settings) {
        state.settings = deepClone(data.settings);
        if (global.RASADKHANEH) {
          global.RASADKHANEH.printConfig = Object.assign({}, global.RASADKHANEH.printConfig, data);
          if (data.store) global.RASADKHANEH.store = data.store;
        }
      }
      clearDirty();
      renderPresets();
      renderInspector();
      renderPreview();
      showToast((data && data.message) || 'تنظیمات استودیو چاپ ذخیره شد');
    } catch (e) {
      showToast(e.message || 'خطا در ذخیره تنظیمات');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  async function resetCurrentDoc() {
    const names = { thermal: 'فیش حرارتی', label: 'برچسب پستی', invoice: 'فاکتور فروش', certificate: 'گواهی ارسال تصویری' };
    if (!global.confirm(`تنظیمات «${names[state.activeDoc]}» به حالت پیش‌فرض بازگردانی شود؟`)) return;
    try {
      const data = await ajaxPost('rasadkhaneh_reset_print_settings', { scope: state.activeDoc });
      if (data && data.settings) {
        state.settings = deepClone(data.settings);
        if (global.RASADKHANEH) global.RASADKHANEH.printConfig = Object.assign({}, global.RASADKHANEH.printConfig, data);
      }
      state.dirtyDocs.delete(state.activeDoc);
      updateDirtyUI();
      renderPresets();
      renderInspector();
      renderPreview();
      showToast('تنظیمات به حالت پیش‌فرض بازگردانی شد');
    } catch (e) {
      showToast(e.message || 'خطا در بازگردانی تنظیمات');
    }
  }

  function exportJson() {
    const blob = new Blob([JSON.stringify(state.settings, null, 2)], { type: 'application/json;charset=utf-8' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `rasadkhaneh-print-studio-v${state.settings.schema_version || 1}.json`;
    a.click();
    setTimeout(() => URL.revokeObjectURL(a.href), 1500);
    showToast('فایل JSON تنظیمات دانلود شد');
  }

  function importJsonFile(file) {
    if (!file) return;
    const reader = new FileReader();
    reader.onload = () => {
      try {
        const parsed = JSON.parse(String(reader.result || '{}'));
        if (!parsed || typeof parsed !== 'object' || (!parsed.thermal && !parsed.label && !parsed.invoice && !parsed.certificate)) {
          throw new Error('فایل انتخاب‌شده ساختار معتبر استودیو چاپ رصدخانه را ندارد');
        }
        state.settings = Object.assign(deepClone(state.settings), parsed);
        ['thermal', 'label', 'invoice', 'certificate'].forEach(d => markDirty(d));
        renderPresets();
        renderInspector();
        renderPreview();
        showToast('تنظیمات وارد شد؛ برای ثبت نهایی روی «ذخیره تغییرات» کلیک کنید');
      } catch (e) {
        showToast(e.message || 'خطا در خواندن فایل JSON');
      }
    };
    reader.readAsText(file);
  }

  /* ==================== Event Binding ==================== */
  function bindEvents() {
    // Document switcher
    document.getElementById('psDocSwitcher')?.addEventListener('click', e => {
      const btn = e.target.closest('[data-ps-doc]');
      if (!btn) return;
      const doc = btn.getAttribute('data-ps-doc');
      if (doc === state.activeDoc) return;
      state.activeDoc = doc;
      state.focusedBlockId = null;
      state.expandedBlockId = null;
      document.querySelectorAll('[data-ps-doc]').forEach(b => {
        const active = b.getAttribute('data-ps-doc') === doc;
        b.classList.toggle('active', active);
        b.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      renderPresets();
      renderInspector();
      renderPreview();
      setTimeout(fitZoom, 30);
    });

    // Inspector sub-tabs
    document.getElementById('psInspTabs')?.addEventListener('click', e => {
      const btn = e.target.closest('[data-ps-tab]');
      if (!btn) return;
      state.activeTab = btn.getAttribute('data-ps-tab');
      document.querySelectorAll('[data-ps-tab]').forEach(b => {
        const active = b.getAttribute('data-ps-tab') === state.activeTab;
        b.classList.toggle('active', active);
        b.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      renderInspector();
    });

    // Preset strip
    document.getElementById('psPresetStrip')?.addEventListener('click', e => {
      const btn = e.target.closest('[data-ps-preset]');
      if (btn) applyPreset(btn.getAttribute('data-ps-preset'));
    });

    // Inspector dynamic inputs
    const inspBody = document.getElementById('psInspectorBody');
    if (inspBody) {
      const onFieldChange = e => {
        const el = e.target;
        if (e.type === 'input' && (el.type === 'checkbox' || el.tagName === 'SELECT')) return;
        if (el.hasAttribute('data-bind')) {
          const path = el.getAttribute('data-bind');
          const type = el.getAttribute('data-type');
          let val = el.value;
          if (type === 'int') val = parseInt(val, 10) || 0;
          else if (type === 'float') val = parseFloat(val) || 0;
          setPath(path, val);
          // Update live range value display if present
          if (el.type === 'range') {
            const lblSpan = el.closest('.ps-field')?.querySelector('label span');
            if (lblSpan) {
              const fmtMode = el.getAttribute('data-format');
              lblSpan.textContent = fmtMode === 'pct'
                ? `${faNum(Math.round(val * 100))}٪`
                : faNum(val) + (el.getAttribute('data-unit') || '');
            }
          }
          renderPreview();
          if (path.includes('.paper.')) setTimeout(fitZoom, 30);
          if (el.hasAttribute('data-rerender-inspector')) renderInspector();
        } else if (el.hasAttribute('data-bind-bool')) {
          setPath(el.getAttribute('data-bind-bool'), el.checked ? 1 : 0);
          renderPreview();
          if (el.hasAttribute('data-rerender-inspector')) renderInspector();
        } else if (el.hasAttribute('data-block-enable')) {
          const idx = parseInt(el.getAttribute('data-block-enable'), 10);
          const blk = state.settings[state.activeDoc]?.blocks?.[idx];
          if (blk) {
            blk.enabled = el.checked ? 1 : 0;
            markDirty(state.activeDoc);
            renderInspector();
            renderPreview();
          }
        } else if (el.hasAttribute('data-block-opt-bool')) {
          const [idxStr, key] = el.getAttribute('data-block-opt-bool').split(':');
          const blk = state.settings[state.activeDoc]?.blocks?.[parseInt(idxStr, 10)];
          if (blk && blk.options) {
            blk.options[key] = el.checked ? 1 : 0;
            markDirty(state.activeDoc);
            renderPreview();
          }
        } else if (el.hasAttribute('data-block-opt')) {
          const [idxStr, key] = el.getAttribute('data-block-opt').split(':');
          const blk = state.settings[state.activeDoc]?.blocks?.[parseInt(idxStr, 10)];
          if (blk && blk.options) {
            const type = el.getAttribute('data-type');
            const val = type === 'int' ? (parseInt(el.value, 10) || 0) : el.value;
            blk.options[key] = val;
            if (el.type === 'range') {
              const lblSpan = el.closest('.ps-field')?.querySelector('label span');
              if (lblSpan) {
                const unit = key === 'qr_size' ? 'px' : (key === 'max_items' ? ' قلم' : '');
                lblSpan.textContent = faNum(val) + unit;
              }
            }
            markDirty(state.activeDoc);
            renderPreview();
          }
        }
      };

      inspBody.addEventListener('input', onFieldChange);
      inspBody.addEventListener('change', onFieldChange);

      inspBody.addEventListener('click', e => {
        const mediaBtn = e.target.closest('[data-ps-media]');
        if (mediaBtn) { openMediaPicker(mediaBtn.getAttribute('data-ps-media')); return; }

        const clearBtn = e.target.closest('[data-ps-media-clear]');
        if (clearBtn) {
          const kind = clearBtn.getAttribute('data-ps-media-clear');
          state.settings.shared[kind + '_id'] = 0;
          state.settings.shared[kind + '_url'] = '';
          markDirty('shared');
          renderInspector();
          renderPreview();
          return;
        }

        const swatch = e.target.closest('[data-ps-swatch]');
        if (swatch) {
          const path = swatch.getAttribute('data-ps-swatch-target');
          const hex = swatch.getAttribute('data-ps-swatch');
          if (path && hex) {
            setPath(path, hex);
            renderInspector();
            renderPreview();
          }
          return;
        }

        const moveBtn = e.target.closest('[data-block-move]');
        if (moveBtn) {
          e.stopPropagation();
          const dir = moveBtn.getAttribute('data-block-move');
          const idx = parseInt(moveBtn.getAttribute('data-block-index'), 10);
          const list = state.settings[state.activeDoc]?.blocks;
          if (!Array.isArray(list)) return;
          const target = dir === 'up' ? idx - 1 : idx + 1;
          if (target >= 0 && target < list.length) {
            const [item] = list.splice(idx, 1);
            list.splice(target, 0, item);
            markDirty(state.activeDoc);
            renderInspector();
            renderPreview();
          }
          return;
        }

        const toggleOpen = e.target.closest('[data-block-toggle-open]');
        if (toggleOpen) {
          const id = toggleOpen.getAttribute('data-block-toggle-open');
          state.expandedBlockId = state.expandedBlockId === id ? null : id;
          state.focusedBlockId = state.expandedBlockId;
          renderInspector();
          applyFocusedOutline();
        }
      });

      // Drag & Drop Block Reordering
      inspBody.addEventListener('dragstart', e => {
        const card = e.target.closest('[data-block-card]');
        if (!card) return;
        state.dragIndex = parseInt(card.getAttribute('data-block-index'), 10);
        card.classList.add('is-dragging');
        if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move';
      });
      inspBody.addEventListener('dragover', e => {
        const card = e.target.closest('[data-block-card]');
        if (!card || state.dragIndex === null) return;
        e.preventDefault();
        inspBody.querySelectorAll('.drag-over').forEach(c => c.classList.remove('drag-over'));
        card.classList.add('drag-over');
      });
      inspBody.addEventListener('drop', e => {
        const card = e.target.closest('[data-block-card]');
        if (!card || state.dragIndex === null) return;
        e.preventDefault();
        const dropIndex = parseInt(card.getAttribute('data-block-index'), 10);
        const list = state.settings[state.activeDoc]?.blocks;
        if (Array.isArray(list) && dropIndex !== state.dragIndex) {
          const [moved] = list.splice(state.dragIndex, 1);
          list.splice(dropIndex, 0, moved);
          markDirty(state.activeDoc);
          renderInspector();
          renderPreview();
        }
        state.dragIndex = null;
      });
      inspBody.addEventListener('dragend', () => {
        state.dragIndex = null;
        inspBody.querySelectorAll('.is-dragging, .drag-over').forEach(c => c.classList.remove('is-dragging', 'drag-over'));
      });
    }

    // 2-Way Click-to-Focus on Live Preview Canvas
    document.getElementById('psPreviewMount')?.addEventListener('click', e => {
      const blkEl = e.target.closest('[data-print-block]');
      if (!blkEl) return;
      const blkId = blkEl.getAttribute('data-print-block');
      state.focusedBlockId = blkId;
      state.expandedBlockId = blkId;
      state.activeTab = 'blocks';
      document.querySelectorAll('[data-ps-tab]').forEach(b => {
        const active = b.getAttribute('data-ps-tab') === 'blocks';
        b.classList.toggle('active', active);
        b.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      renderInspector();
      applyFocusedOutline();
      const card = document.querySelector(`[data-block-card="${blkId}"]`);
      if (card) card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });

    // Canvas Toolbar Controls
    document.getElementById('psOrderPicker')?.addEventListener('change', e => selectPreviewOrder(e.target.value));
    document.getElementById('psToggleCod')?.addEventListener('change', e => { state.codPreview = e.target.checked; renderPreview(); });
    document.getElementById('psToggleBatch')?.addEventListener('change', e => { state.batchPreview = e.target.checked; renderPreview(); });
    document.getElementById('psToggleGuides')?.addEventListener('change', e => { state.showGuides = e.target.checked; renderPreview(); });

    document.getElementById('psZoomInBtn')?.addEventListener('click', () => { state.zoom = Math.min(1.4, Math.round((state.zoom + 0.1) * 10) / 10); applyZoom(); });
    document.getElementById('psZoomOutBtn')?.addEventListener('click', () => { state.zoom = Math.max(0.45, Math.round((state.zoom - 0.1) * 10) / 10); applyZoom(); });
    document.getElementById('psZoomFitBtn')?.addEventListener('click', fitZoom);

    // Header Actions
    document.getElementById('psSaveBtn')?.addEventListener('click', saveSettings);
    document.getElementById('psResetBtn')?.addEventListener('click', resetCurrentDoc);
    document.getElementById('psTestPrintBtn')?.addEventListener('click', () => {
      const eng = getEngine();
      if (eng) eng.printOrders(getActiveOrders(), state.activeDoc, state.settings, { markPrinted: false });
    });
    document.getElementById('psExportJsonBtn')?.addEventListener('click', exportJson);
    document.getElementById('psImportJsonBtn')?.addEventListener('click', () => {
      const inp = document.getElementById('psImportFileInput');
      if (inp) { inp.value = ''; inp.click(); }
    });
    document.getElementById('psImportFileInput')?.addEventListener('change', e => {
      importJsonFile(e.target.files && e.target.files[0]);
    });
  }

  function init() {
    if (state.initialized) return;
    const pc = (global.RASADKHANEH && global.RASADKHANEH.printConfig) || {};
    state.settings = deepClone(pc.settings || {});
    state.presets = deepClone(pc.presets || { thermal: [], label: [], invoice: [], certificate: [] });
    state.initialized = true;
    bindEvents();
  }

  function onOpen(preferredDoc) {
    init();
    if (preferredDoc && ['thermal', 'label', 'invoice', 'certificate'].includes(preferredDoc)) {
      state.activeDoc = preferredDoc;
      document.querySelectorAll('[data-ps-doc]').forEach(b => {
        const active = b.getAttribute('data-ps-doc') === preferredDoc;
        b.classList.toggle('active', active);
        b.setAttribute('aria-selected', active ? 'true' : 'false');
      });
    }
    loadRecentOrdersForPicker();
    renderPresets();
    renderInspector();
    renderPreview();
    setTimeout(fitZoom, 60);
  }

  /* ==================== Task 4: Thermal Receipt Studio Controls ==================== */
  const THERMAL_OPT_LABELS = {
    show_logo: 'نمایش لوگو',
    show_store_name: 'نام فروشگاه',
    show_tagline: 'شعار فروشگاه',
    show_contact: 'تلفن و نشانی',
    show_order_number: 'شماره سفارش',
    show_date: 'تاریخ ثبت',
    show_time: 'ساعت ثبت',
    show_status: 'وضعیت سفارش',
    show_payment: 'روش پرداخت',
    show_shipping: 'روش ارسال',
    show_name: 'نام مشتری',
    show_phone: 'شماره تماس',
    show_address: 'نشانی کامل',
    show_postcode: 'کد پستی',
    show_sku: 'کد کالا (SKU)',
    show_meta: 'ویژگی‌های متغیر',
    show_unit_price: 'قیمت واحد',
    show_qty_total: 'جمع تعداد اقلام',
    show_subtotal: 'جمع اقلام',
    show_discount: 'تخفیف',
    show_tax: 'مالیات',
    show_fees: 'هزینه‌های اضافه',
    show_cod_banner: 'باکس پررنگ پس‌کرایه',
    show_customer_note: 'یادداشت مشتری',
    show_barcode: 'بارکد Code128',
    show_qr: 'QR کد پیگیری',
    show_thank_you: 'پیام تشکر',
    show_website: 'آدرس وب‌سایت',
    show_instagram: 'صفحه اینستاگرام',
    show_print_time: 'زمان چاپ فیش',
  };

  tabRenderers.paper.thermal = function (doc) {
    const p = doc.paper || {};
    const isCustomW = Number(p.width_mm) === 0;
    return `
      <div class="ps-group">
        <div class="ps-group-title">عرض رول و نسخه چاپی</div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>عرض کاغذ رول</label>
            <select data-bind="thermal.paper.width_mm" data-type="int" data-rerender-inspector="1">
              <option value="58" ${Number(p.width_mm) === 58 ? 'selected' : ''}>۵۸ میلی‌متر (باریک)</option>
              <option value="72" ${Number(p.width_mm) === 72 ? 'selected' : ''}>۷۲ میلی‌متر</option>
              <option value="80" ${Number(p.width_mm) === 80 ? 'selected' : ''}>۸۰ میلی‌متر (استاندارد)</option>
              <option value="0" ${isCustomW ? 'selected' : ''}>عرض دلخواه</option>
            </select>
          </div>
          <div class="ps-field">
            <label>تعداد نسخه چاپ</label>
            <select data-bind="thermal.paper.copies" data-type="int">
              <option value="1" ${Number(p.copies || 1) === 1 ? 'selected' : ''}>۱ نسخه</option>
              <option value="2" ${Number(p.copies) === 2 ? 'selected' : ''}>۲ نسخه</option>
              <option value="3" ${Number(p.copies) === 3 ? 'selected' : ''}>۳ نسخه</option>
            </select>
          </div>
        </div>

        ${isCustomW ? `
          <div class="ps-field">
            <label>عرض سفارشی رول <span>${faNum(p.custom_width_mm || 80)}mm</span></label>
            <input type="range" min="48" max="120" step="1" data-bind="thermal.paper.custom_width_mm" data-type="int" data-unit="mm" value="${esc(p.custom_width_mm || 80)}">
          </div>
        ` : ''}

        <div class="ps-field">
          <label>نوع نسخه فیش</label>
          <select data-bind="thermal.paper.copy_mode" data-rerender-inspector="1">
            <option value="customer" ${p.copy_mode === 'customer' ? 'selected' : ''}>فیش مشتری (کامل با قیمت‌ها)</option>
            <option value="courier" ${p.copy_mode === 'courier' ? 'selected' : ''}>فیش پیک / انبار (بدون قیمت + چک‌باکس اقلام)</option>
            <option value="both" ${p.copy_mode === 'both' ? 'selected' : ''}>هر دو نسخه (مشتری + پیک با خط برش)</option>
          </select>
        </div>
      </div>

      <div class="ps-group">
        <div class="ps-group-title">حاشیه‌ها و فضای برش کاتر</div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>حاشیه چپ و راست <span>${faNum(p.margin_x_mm ?? 3)}mm</span></label>
            <input type="range" min="0" max="10" step="1" data-bind="thermal.paper.margin_x_mm" data-type="int" data-unit="mm" value="${esc(p.margin_x_mm ?? 3)}">
          </div>
          <div class="ps-field">
            <label>حاشیه بالا <span>${faNum(p.margin_y_mm ?? 3)}mm</span></label>
            <input type="range" min="0" max="12" step="1" data-bind="thermal.paper.margin_y_mm" data-type="int" data-unit="mm" value="${esc(p.margin_y_mm ?? 3)}">
          </div>
        </div>
        <div class="ps-field">
          <label>فضای خالی انتهای فیش (تغذیه کاتر) <span>${faNum(p.feed_bottom_mm ?? 10)}mm</span></label>
          <input type="range" min="0" max="35" step="1" data-bind="thermal.paper.feed_bottom_mm" data-type="int" data-unit="mm" value="${esc(p.feed_bottom_mm ?? 10)}">
        </div>
      </div>
    `;
  };

  tabRenderers.blockOptions.thermal = function (blk, idx) {
    const opt = blk.options || {};
    const parts = [];

    if (blk.id === 'header') {
      parts.push(`
        <div class="ps-field">
          <label>چیدمان سربرگ</label>
          <select data-block-opt="${idx}:align">
            <option value="center" ${opt.align === 'center' ? 'selected' : ''}>وسط‌چین (کلاسیک)</option>
            <option value="right" ${opt.align === 'right' ? 'selected' : ''}>راست‌چین</option>
            <option value="left" ${opt.align === 'left' ? 'selected' : ''}>چپ‌چین</option>
          </select>
        </div>
      `);
    }

    const boolKeys = Object.keys(opt).filter(k => typeof opt[k] === 'number' && k !== 'qr_size');
    if (boolKeys.length) {
      parts.push(`<div class="ps-chk-grid">${boolKeys.map(k => `
        <label class="ps-chk-item">
          <input type="checkbox" data-block-opt-bool="${idx}:${esc(k)}" ${opt[k] ? 'checked' : ''}>
          <span>${esc(THERMAL_OPT_LABELS[k] || k)}</span>
        </label>
      `).join('')}</div>`);
    }

    if (blk.id === 'codes') {
      parts.push(`
        <div class="ps-grid-2" style="margin-top:4px">
          <div class="ps-field">
            <label>مقدار بارکد</label>
            <select data-block-opt="${idx}:barcode_source">
              <option value="order_number" ${opt.barcode_source === 'order_number' ? 'selected' : ''}>شماره سفارش</option>
              <option value="tracking_code" ${opt.barcode_source === 'tracking_code' ? 'selected' : ''}>کد رهگیری پستی</option>
              <option value="tracking_or_order" ${opt.barcode_source === 'tracking_or_order' ? 'selected' : ''}>رهگیری (یا شماره سفارش)</option>
            </select>
          </div>
          <div class="ps-field">
            <label>مقصد QR کد</label>
            <select data-block-opt="${idx}:qr_target">
              <option value="tracking" ${opt.qr_target === 'tracking' ? 'selected' : ''}>پیگیری سفارش</option>
              <option value="site" ${opt.qr_target === 'site' ? 'selected' : ''}>صفحه اصلی سایت</option>
              <option value="custom" ${opt.qr_target === 'custom' ? 'selected' : ''}>لینک دلخواه</option>
            </select>
          </div>
        </div>
        <div class="ps-field">
          <label>اندازه QR کد <span>${faNum(opt.qr_size || 96)}px</span></label>
          <input type="range" min="64" max="150" step="4" data-block-opt="${idx}:qr_size" data-type="int" value="${esc(opt.qr_size || 96)}">
        </div>
      `);
    }

    return parts.join('');
  };

  tabRenderers.style.thermal = function (doc) {
    const st = doc.style || {};
    const tx = doc.texts || {};
    return `
      <div class="ps-group">
        <div class="ps-group-title">چیدمان اقلام و تایپوگرافی حرارتی</div>
        <div class="ps-field">
          <label>نحوه نمایش اقلام سفارش</label>
          <select data-bind="thermal.style.items_layout">
            <option value="two-line" ${st.items_layout !== 'table' ? 'selected' : ''}>دوخطی خوانا (مناسب نام‌های فارسی و رول ۵۸mm)</option>
            <option value="table" ${st.items_layout === 'table' ? 'selected' : ''}>جدولی فشرده (کالا / تعداد / جمع)</option>
          </select>
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>اندازه فونت <span>${faNum(st.font_size || 12)}px</span></label>
            <input type="range" min="9" max="16" step="0.5" data-bind="thermal.style.font_size" data-type="float" data-unit="px" value="${esc(st.font_size || 12)}">
          </div>
          <div class="ps-field">
            <label>فاصله خطوط <span>${faNum(st.line_height || 1.5)}</span></label>
            <input type="range" min="1.2" max="2.0" step="0.05" data-bind="thermal.style.line_height" data-type="float" value="${esc(st.line_height || 1.5)}">
          </div>
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>خطوط جداکننده</label>
            <select data-bind="thermal.style.divider_style">
              <option value="dashed" ${st.divider_style === 'dashed' ? 'selected' : ''}>خط‌چین (- - -)</option>
              <option value="dotted" ${st.divider_style === 'dotted' ? 'selected' : ''}>نقطه‌چین (····)</option>
              <option value="solid" ${st.divider_style === 'solid' ? 'selected' : ''}>خط ممتد (───)</option>
              <option value="double" ${st.divider_style === 'double' ? 'selected' : ''}>دوخطی (═══)</option>
              <option value="none" ${st.divider_style === 'none' ? 'selected' : ''}>بدون خط</option>
            </select>
          </div>
          <div class="ps-field">
            <label>نمایش اعداد</label>
            <select data-bind="thermal.style.digits">
              <option value="fa" ${st.digits !== 'en' ? 'selected' : ''}>فارسی (۱۲۳)</option>
              <option value="en" ${st.digits === 'en' ? 'selected' : ''}>انگلیسی (123)</option>
            </select>
          </div>
        </div>
        <div class="ps-field">
          <label>حداکثر عرض لوگو <span>${faNum(st.logo_width_px || 110)}px</span></label>
          <input type="range" min="40" max="220" step="4" data-bind="thermal.style.logo_width_px" data-type="int" data-unit="px" value="${esc(st.logo_width_px || 110)}">
        </div>
        <label class="ps-switch-row">
          <span>حالت پرکنتراست مخصوص هد حرارتی</span>
          <label class="rh-switch"><input type="checkbox" data-bind-bool="thermal.style.high_contrast" ${st.high_contrast ? 'checked' : ''}><span></span></label>
        </label>
        <label class="ps-switch-row">
          <span>تبدیل خودکار لوگو به سیاه‌وسفید پرکنتراست</span>
          <label class="rh-switch"><input type="checkbox" data-bind-bool="thermal.style.logo_grayscale" ${st.logo_grayscale ? 'checked' : ''}><span></span></label>
        </label>
      </div>

      <div class="ps-group">
        <div class="ps-group-title">متن‌های سفارشی فیش</div>
        <div class="ps-field">
          <label>یادداشت بالای فیش (زیر سربرگ)</label>
          <input type="text" data-bind="thermal.texts.header_note" value="${esc(tx.header_note || '')}" placeholder="مثلاً: سفارش اینترنتی">
        </div>
        <div class="ps-field">
          <label>پیام تشکر انتهای فیش</label>
          <input type="text" data-bind="thermal.texts.thank_you" value="${esc(tx.thank_you || '')}" placeholder="از خرید شما سپاسگزاریم">
        </div>
        <div class="ps-field">
          <label>عنوان زیر QR کد</label>
          <input type="text" data-bind="thermal.texts.qr_label" value="${esc(tx.qr_label || '')}" placeholder="اسکن برای پیگیری سفارش">
        </div>
        <div class="ps-field">
          <label>متن پاورقی اضافی</label>
          <textarea rows="2" data-bind="thermal.texts.footer_note" placeholder="مثلاً: تعویض کالا تا ۷ روز با ارائه فیش امکان‌پذیر است.">${esc(tx.footer_note || '')}</textarea>
        </div>
        <div class="ps-field">
          <label>لینک دلخواه QR (در صورت انتخاب حالت دلخواه)</label>
          <input type="url" dir="ltr" style="text-align:right" data-bind="thermal.texts.custom_qr_url" value="${esc(tx.custom_qr_url || '')}" placeholder="https://example.com">
        </div>
      </div>
    `;
  };

  /* ==================== Task 5: Shipping Label & Sales Invoice Studio Controls ==================== */
  const SWATCHES = ['#111111', '#e01b48', '#2563eb', '#059669', '#7c3aed', '#d97706'];

  function renderColorPicker(path, currentHex) {
    return `
      <div class="ps-color-row">
        <input type="color" data-bind="${esc(path)}" value="${esc(currentHex || '#111111')}" aria-label="انتخاب رنگ">
        ${SWATCHES.map(hex => `<button type="button" class="ps-swatch" style="background:${hex}" data-ps-swatch="${hex}" data-ps-swatch-target="${esc(path)}" title="${hex}"></button>`).join('')}
      </div>
    `;
  }

  /* ----- Shipping Label Studio ----- */
  const LABEL_OPT_LABELS = {
    show_logo: 'نمایش لوگو',
    show_store_name: 'نام فروشگاه',
    show_order_number: 'شماره سفارش',
    show_cod_badge: 'نشانگر پرداخت / پس‌کرایه',
    show_name: 'نام گیرنده',
    show_address: 'نشانی کامل',
    show_phone: 'شماره تماس',
    show_postcode: 'کد پستی',
    large_postcode: 'کادر درشت کد پستی ۱۰ رقمی',
    show_state_city_badge: 'نشانگر استان / شهر',
    compact: 'نمایش فشرده فرستنده',
    show_date: 'تاریخ ثبت سفارش',
    show_shipping_method: 'روش ارسال',
    show_weight: 'وزن مرسوله',
    show_item_count: 'تعداد اقلام',
    show_tracking_code: 'کد رهگیری پستی',
    show_sku: 'کد کالا (SKU)',
    show_customer_note: 'یادداشت خریدار',
    fragile: 'شکستنی / با احتیاط',
    keep_dry: 'دور از رطوبت',
    this_side_up: 'این سمت بالا',
    show_barcode: 'بارکد Code128',
    show_qr: 'QR کد پیگیری',
    show_custom_note: 'متن پاورقی سفارشی',
  };

  tabRenderers.paper.label = function (doc) {
    const p = doc.paper || {};
    return `
      <div class="ps-group">
        <div class="ps-group-title">ابعاد لیبل و چیدمان برگ</div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>سایز کاغذ / رول</label>
            <select data-bind="label.paper.size" data-rerender-inspector="1">
              <option value="100x150" ${p.size === '100x150' ? 'selected' : ''}>رولی ۱۰۰×۱۵۰mm (استاندارد)</option>
              <option value="100x100" ${p.size === '100x100' ? 'selected' : ''}>رولی ۱۰۰×۱۰۰mm</option>
              <option value="75x100" ${p.size === '75x100' ? 'selected' : ''}>رولی ۷۵×۱۰۰mm</option>
              <option value="a6" ${p.size === 'a6' ? 'selected' : ''}>A6 (۱۰۵×۱۴۸mm)</option>
              <option value="a5" ${p.size === 'a5' ? 'selected' : ''}>A5</option>
              <option value="a4" ${p.size === 'a4' ? 'selected' : ''}>A4 (چندبرچسبی)</option>
            </select>
          </div>
          <div class="ps-field">
            <label>جهت چاپ</label>
            <select data-bind="label.paper.orientation">
              <option value="portrait" ${p.orientation !== 'landscape' ? 'selected' : ''}>عمودی (Portrait)</option>
              <option value="landscape" ${p.orientation === 'landscape' ? 'selected' : ''}>افقی (Landscape)</option>
            </select>
          </div>
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>تعداد برچسب در هر برگ</label>
            <select data-bind="label.paper.per_page" data-type="int" data-rerender-inspector="1">
              <option value="1" ${Number(p.per_page || 1) === 1 ? 'selected' : ''}>۱ تایی (تک‌برچسب)</option>
              <option value="2" ${Number(p.per_page) === 2 ? 'selected' : ''}>۲ تایی در برگ</option>
              <option value="4" ${Number(p.per_page) === 4 ? 'selected' : ''}>۴ تایی در A4 (گرید ۲×۲)</option>
            </select>
          </div>
          <div class="ps-field">
            <label>حاشیه کاغذ <span>${faNum(p.margin_mm ?? 4)}mm</span></label>
            <input type="range" min="0" max="15" step="1" data-bind="label.paper.margin_mm" data-type="int" data-unit="mm" value="${esc(p.margin_mm ?? 4)}">
          </div>
        </div>
        ${Number(p.per_page || 1) > 1 ? `
          <label class="ps-switch-row">
            <span>نمایش خط‌چین برش قیچی بین برچسب‌ها</span>
            <label class="rh-switch"><input type="checkbox" data-bind-bool="label.paper.show_cut_guides" ${p.show_cut_guides ? 'checked' : ''}><span></span></label>
          </label>
        ` : ''}
      </div>
    `;
  };

  tabRenderers.blockOptions.label = function (blk, idx) {
    const opt = blk.options || {};
    const parts = [];
    const boolKeys = Object.keys(opt).filter(k => typeof opt[k] === 'number' && k !== 'max_items');

    if (boolKeys.length) {
      parts.push(`<div class="ps-chk-grid">${boolKeys.map(k => `
        <label class="ps-chk-item">
          <input type="checkbox" data-block-opt-bool="${idx}:${esc(k)}" ${opt[k] ? 'checked' : ''}>
          <span>${esc(LABEL_OPT_LABELS[k] || k)}</span>
        </label>
      `).join('')}</div>`);
    }

    if (blk.id === 'items_summary') {
      parts.push(`
        <div class="ps-field" style="margin-top:4px">
          <label>حداکثر تعداد اقلام نمایش‌داده‌شده <span>${faNum(opt.max_items || 6)} قلم</span></label>
          <input type="range" min="1" max="20" step="1" data-block-opt="${idx}:max_items" data-type="int" value="${esc(opt.max_items || 6)}">
        </div>
      `);
    }

    if (blk.id === 'codes') {
      parts.push(`
        <div class="ps-grid-2" style="margin-top:4px">
          <div class="ps-field">
            <label>مقدار بارکد</label>
            <select data-block-opt="${idx}:barcode_source">
              <option value="tracking_or_order" ${opt.barcode_source === 'tracking_or_order' ? 'selected' : ''}>رهگیری (یا شماره سفارش)</option>
              <option value="tracking_code" ${opt.barcode_source === 'tracking_code' ? 'selected' : ''}>فقط کد رهگیری پستی</option>
              <option value="order_number" ${opt.barcode_source === 'order_number' ? 'selected' : ''}>شماره سفارش</option>
            </select>
          </div>
          <div class="ps-field">
            <label>مقصد QR کد</label>
            <select data-block-opt="${idx}:qr_target">
              <option value="tracking" ${opt.qr_target === 'tracking' ? 'selected' : ''}>پیگیری سفارش</option>
              <option value="site" ${opt.qr_target === 'site' ? 'selected' : ''}>صفحه اصلی سایت</option>
              <option value="custom" ${opt.qr_target === 'custom' ? 'selected' : ''}>لینک دلخواه</option>
            </select>
          </div>
        </div>
      `);
    }

    return parts.join('');
  };

  tabRenderers.style.label = function (doc) {
    const st = doc.style || {};
    const tx = doc.texts || {};
    return `
      <div class="ps-group">
        <div class="ps-group-title">ظاهر و کادربندی برچسب</div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>اندازه فونت <span>${faNum(st.font_size || 13)}px</span></label>
            <input type="range" min="9.5" max="17" step="0.5" data-bind="label.style.font_size" data-type="float" data-unit="px" value="${esc(st.font_size || 13)}">
          </div>
          <div class="ps-field">
            <label>گردی گوشه‌ها <span>${faNum(st.border_radius ?? 10)}px</span></label>
            <input type="range" min="0" max="20" step="1" data-bind="label.style.border_radius" data-type="int" data-unit="px" value="${esc(st.border_radius ?? 10)}">
          </div>
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>سبک کادر بیرونی</label>
            <select data-bind="label.style.border_style">
              <option value="solid" ${st.border_style === 'solid' ? 'selected' : ''}>خط ممتد (کلاسیک)</option>
              <option value="dashed" ${st.border_style === 'dashed' ? 'selected' : ''}>خط‌چین (مناسب برش)</option>
              <option value="none" ${st.border_style === 'none' ? 'selected' : ''}>بدون کادر</option>
            </select>
          </div>
          <div class="ps-field">
            <label>نمایش اعداد</label>
            <select data-bind="label.style.digits">
              <option value="fa" ${st.digits !== 'en' ? 'selected' : ''}>فارسی (۱۲۳)</option>
              <option value="en" ${st.digits === 'en' ? 'selected' : ''}>انگلیسی (123)</option>
            </select>
          </div>
        </div>
        <div class="ps-field">
          <label>حداکثر عرض لوگو <span>${faNum(st.logo_width_px || 84)}px</span></label>
          <input type="range" min="36" max="180" step="4" data-bind="label.style.logo_width_px" data-type="int" data-unit="px" value="${esc(st.logo_width_px || 84)}">
        </div>
        <label class="ps-switch-row">
          <span>حالت تک‌رنگ سیاه‌وسفید (بهینه برای لیبل‌زن حرارتی)</span>
          <label class="rh-switch"><input type="checkbox" data-bind-bool="label.style.monochrome" data-rerender-inspector="1" ${st.monochrome ? 'checked' : ''}><span></span></label>
        </label>
        ${!st.monochrome ? `
          <div class="ps-field">
            <label>رنگ اصلی برچسب</label>
            ${renderColorPicker('label.style.accent_color', st.accent_color || '#111111')}
          </div>
        ` : ''}
      </div>

      <div class="ps-group">
        <div class="ps-group-title">عنوان‌ها و متن‌های سفارشی برچسب</div>
        <div class="ps-field">
          <label>زیرعنوان برچسب</label>
          <input type="text" data-bind="label.texts.title" value="${esc(tx.title || '')}" placeholder="برچسب ارسال مرسوله پستی">
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>تیتر گیرنده</label>
            <input type="text" data-bind="label.texts.receiver_title" value="${esc(tx.receiver_title || '')}">
          </div>
          <div class="ps-field">
            <label>تیتر فرستنده</label>
            <input type="text" data-bind="label.texts.sender_title" value="${esc(tx.sender_title || '')}">
          </div>
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>برچسب پس‌کرایه (COD)</label>
            <input type="text" data-bind="label.texts.cod_label" value="${esc(tx.cod_label || '')}">
          </div>
          <div class="ps-field">
            <label>برچسب پرداخت‌شده</label>
            <input type="text" data-bind="label.texts.paid_label" value="${esc(tx.paid_label || '')}">
          </div>
        </div>
        <div class="ps-field">
          <label>یادداشت پاورقی برچسب</label>
          <input type="text" data-bind="label.texts.footer_note" value="${esc(tx.footer_note || '')}" placeholder="مثلاً: لطفاً در حضور مامور پست سلامت بسته را بررسی کنید">
        </div>
        <div class="ps-field">
          <label>لینک دلخواه QR</label>
          <input type="url" dir="ltr" style="text-align:right" data-bind="label.texts.custom_qr_url" value="${esc(tx.custom_qr_url || '')}" placeholder="https://example.com">
        </div>
      </div>
    `;
  };

  /* ----- Sales Invoice Studio ----- */
  const INVOICE_OPT_LABELS = {
    show_logo: 'نمایش لوگو',
    show_store_name: 'نام فروشگاه',
    show_title: 'عنوان فاکتور',
    show_order_meta: 'شماره و تاریخ سفارش',
    show_status: 'وضعیت سفارش',
    show_seller: 'باکس فروشنده',
    show_seller_tax_ids: 'کد اقتصادی / شناسه ملی',
    show_buyer: 'باکس خریدار',
    show_buyer_email: 'ایمیل خریدار',
    show_shipping_payment: 'روش پرداخت و ارسال',
    show_tracking_code: 'کد رهگیری مرسوله',
    show_customer_note: 'توضیحات خریدار',
    show_row_num: 'ستون ردیف',
    show_thumb: 'تصویر محصول',
    show_sku: 'کد کالا (SKU)',
    show_meta: 'ویژگی‌های متغیر',
    show_unit_price: 'ستون فی واحد',
    show_line_discount: 'ستون تخفیف خطی',
    show_subtotal: 'جمع اقلام',
    show_shipping: 'هزینه ارسال',
    show_discount: 'تخفیف کل',
    show_tax: 'مالیات و عوارض',
    show_fees: 'هزینه‌های اضافه',
    show_refunded: 'مبلغ مستردشده',
    show_amount_in_words: 'مبلغ به حروف فارسی',
    show_stamp: 'تصویر مهر فروشگاه',
    show_seller_sign: 'جایگاه امضای فروشنده',
    show_buyer_sign: 'جایگاه امضای خریدار',
    show_qr: 'QR کد پیگیری',
    show_barcode: 'بارکد شماره سفارش',
    show_policy: 'شرایط و قوانین مرجوعی',
    show_thank_you: 'پیام تشکر',
    show_contact: 'وب‌سایت و تماس',
  };

  tabRenderers.paper.invoice = function (doc) {
    const p = doc.paper || {};
    return `
      <div class="ps-group">
        <div class="ps-group-title">ابعاد و صفحه‌بندی فاکتور</div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>اندازه برگه</label>
            <select data-bind="invoice.paper.size" data-rerender-inspector="1">
              <option value="a4" ${p.size !== 'a5' ? 'selected' : ''}>A4 استاندارد (۲۱۰×۲۹۷mm)</option>
              <option value="a5" ${p.size === 'a5' ? 'selected' : ''}>A5 فشرده (۱۴۸×۲۱۰mm)</option>
            </select>
          </div>
          <div class="ps-field">
            <label>جهت چاپ</label>
            <select data-bind="invoice.paper.orientation">
              <option value="portrait" ${p.orientation !== 'landscape' ? 'selected' : ''}>عمودی (Portrait)</option>
              <option value="landscape" ${p.orientation === 'landscape' ? 'selected' : ''}>افقی (Landscape)</option>
            </select>
          </div>
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>تعداد فاکتور در هر برگ</label>
            <select data-bind="invoice.paper.per_page" data-type="int">
              <option value="1" ${Number(p.per_page || 1) === 1 ? 'selected' : ''}>۱ فاکتور در هر برگ</option>
              <option value="2" ${Number(p.per_page) === 2 ? 'selected' : ''}>۲ فاکتور کنار هم (A5 در A4)</option>
            </select>
          </div>
          <div class="ps-field">
            <label>حاشیه صفحه <span>${faNum(p.margin_mm ?? 10)}mm</span></label>
            <input type="range" min="4" max="22" step="1" data-bind="invoice.paper.margin_mm" data-type="int" data-unit="mm" value="${esc(p.margin_mm ?? 10)}">
          </div>
        </div>
      </div>
    `;
  };

  tabRenderers.blockOptions.invoice = function (blk, idx) {
    const opt = blk.options || {};
    const parts = [];
    const boolKeys = Object.keys(opt).filter(k => typeof opt[k] === 'number');

    if (boolKeys.length) {
      parts.push(`<div class="ps-chk-grid">${boolKeys.map(k => `
        <label class="ps-chk-item">
          <input type="checkbox" data-block-opt-bool="${idx}:${esc(k)}" ${opt[k] ? 'checked' : ''}>
          <span>${esc(INVOICE_OPT_LABELS[k] || k)}</span>
        </label>
      `).join('')}</div>`);
    }

    if (blk.id === 'codes') {
      parts.push(`
        <div class="ps-field" style="margin-top:4px">
          <label>مقصد QR کد</label>
          <select data-block-opt="${idx}:qr_target">
            <option value="tracking" ${opt.qr_target === 'tracking' ? 'selected' : ''}>صفحه پیگیری سفارش</option>
            <option value="site" ${opt.qr_target === 'site' ? 'selected' : ''}>صفحه اصلی سایت</option>
            <option value="custom" ${opt.qr_target === 'custom' ? 'selected' : ''}>لینک دلخواه</option>
          </select>
        </div>
      `);
    }

    return parts.join('');
  };

  tabRenderers.style.invoice = function (doc) {
    const st = doc.style || {};
    const tx = doc.texts || {};
    return `
      <div class="ps-group">
        <div class="ps-group-title">ظاهر، رنگ برند و مهر فروشگاه</div>
        <div class="ps-field">
          <label>چیدمان سربرگ فاکتور</label>
          <select data-bind="invoice.style.header_layout">
            <option value="split" ${st.header_layout === 'split' ? 'selected' : ''}>مدرن دوطرفه (لوگو راست / مشخصات چپ)</option>
            <option value="centered" ${st.header_layout === 'centered' ? 'selected' : ''}>وسط‌چین مینیمال</option>
            <option value="boxed" ${st.header_layout === 'boxed' ? 'selected' : ''}>کادردار رسمی و اداری</option>
          </select>
        </div>
        <div class="ps-field">
          <label>رنگ اصلی فاکتور</label>
          ${renderColorPicker('invoice.style.accent_color', st.accent_color || '#e01b48')}
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>اندازه فونت <span>${faNum(st.font_size || 12.5)}px</span></label>
            <input type="range" min="10" max="16" step="0.5" data-bind="invoice.style.font_size" data-type="float" data-unit="px" value="${esc(st.font_size || 12.5)}">
          </div>
          <div class="ps-field">
            <label>گردی گوشه‌ها <span>${faNum(st.border_radius ?? 10)}px</span></label>
            <input type="range" min="0" max="20" step="1" data-bind="invoice.style.border_radius" data-type="int" data-unit="px" value="${esc(st.border_radius ?? 10)}">
          </div>
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>عرض لوگو <span>${faNum(st.logo_width_px || 120)}px</span></label>
            <input type="range" min="48" max="240" step="4" data-bind="invoice.style.logo_width_px" data-type="int" data-unit="px" value="${esc(st.logo_width_px || 120)}">
          </div>
          <div class="ps-field">
            <label>نمایش اعداد</label>
            <select data-bind="invoice.style.digits">
              <option value="fa" ${st.digits !== 'en' ? 'selected' : ''}>فارسی (۱۲۳)</option>
              <option value="en" ${st.digits === 'en' ? 'selected' : ''}>انگلیسی (123)</option>
            </select>
          </div>
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>اندازه مهر <span>${faNum(st.stamp_width_px || 110)}px</span></label>
            <input type="range" min="60" max="220" step="5" data-bind="invoice.style.stamp_width_px" data-type="int" data-unit="px" value="${esc(st.stamp_width_px || 110)}">
          </div>
          <div class="ps-field">
            <label>شفافیت مهر <span>${faNum(st.stamp_opacity ?? 85)}٪</span></label>
            <input type="range" min="20" max="100" step="5" data-bind="invoice.style.stamp_opacity" data-type="int" data-unit="٪" value="${esc(st.stamp_opacity ?? 85)}">
          </div>
        </div>
        <label class="ps-switch-row">
          <span>نمایش مهر وضعیت پرداخت</span>
          <label class="rh-switch"><input type="checkbox" data-bind-bool="invoice.style.show_watermark" data-rerender-inspector="1" ${st.show_watermark ? 'checked' : ''}><span></span></label>
        </label>
        ${st.show_watermark ? `
          <div class="ps-field" style="margin-top:8px">
            <label>شفافیت مهر وضعیت <span>${faNum(st.watermark_opacity ?? 62)}٪</span></label>
            <input type="range" min="15" max="100" step="1" data-bind="invoice.style.watermark_opacity" data-type="int" data-unit="٪" value="${esc(st.watermark_opacity ?? 62)}">
          </div>
        ` : ''}
      </div>

      <div class="ps-group">
        <div class="ps-group-title">عناوین، قوانین مرجوعی و پاورقی</div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>عنوان فاکتور</label>
            <input type="text" data-bind="invoice.texts.title" value="${esc(tx.title || '')}" placeholder="صورت‌حساب فروش کالا و خدمات">
          </div>
          <div class="ps-field">
            <label>زیرعنوان اختیاری</label>
            <input type="text" data-bind="invoice.texts.subtitle" value="${esc(tx.subtitle || '')}" placeholder="مثلاً: فاکتور غیررسمی">
          </div>
        </div>
        <div class="ps-grid-2">
          <div class="ps-field">
            <label>تیتر فروشنده</label>
            <input type="text" data-bind="invoice.texts.seller_title" value="${esc(tx.seller_title || '')}">
          </div>
          <div class="ps-field">
            <label>تیتر خریدار</label>
            <input type="text" data-bind="invoice.texts.buyer_title" value="${esc(tx.buyer_title || '')}">
          </div>
        </div>
        <div class="ps-field">
          <label>شرایط گارانتی / قوانین مرجوعی</label>
          <textarea rows="2" data-bind="invoice.texts.policy_text" placeholder="مثلاً: مهلت بازگشت کالا تا ۷ روز کاری با حفظ بسته‌بندی اصلی.">${esc(tx.policy_text || '')}</textarea>
        </div>
        <div class="ps-field">
          <label>پیام تشکر</label>
          <input type="text" data-bind="invoice.texts.thank_you" value="${esc(tx.thank_you || '')}">
        </div>
        <div class="ps-field">
          <label>پاورقی اضافی</label>
          <input type="text" data-bind="invoice.texts.footer_note" value="${esc(tx.footer_note || '')}">
        </div>
        <div class="ps-field">
          <label>لینک دلخواه QR</label>
          <input type="url" dir="ltr" style="text-align:right" data-bind="invoice.texts.custom_qr_url" value="${esc(tx.custom_qr_url || '')}" placeholder="https://example.com">
        </div>
      </div>
    `;
  };


  /* ==================== Certificate Inspector Renderers ==================== */
  tabRenderers.paper.certificate = function (doc) {
    const p = doc.paper || {};
    return `
      <div class="ps-group">
        <h4>ابعاد و نسبت تصویر گواهی (PNG)</h4>
        <div class="ps-field">
          <label>قالب کادر</label>
          <select data-bind="certificate.paper.aspect">
            <option value="square" ${p.aspect === 'square' ? 'selected' : ''}>مربع ۱:۱ — ۱۰۸۰×۱۰۸۰ (واتساپ / تلگرام / اینستاگرام)</option>
            <option value="landscape" ${p.aspect === 'landscape' ? 'selected' : ''}>افقی ۱۶:۱۰ — ۱۲۰۰×۷۶۰ (کارت رسمی پستی)</option>
            <option value="portrait" ${p.aspect === 'portrait' ? 'selected' : ''}>عمودی ۴:۵ — ۱۰۸۰×۱۳۵۰ (پست موبایل)</option>
            <option value="story" ${p.aspect === 'story' ? 'selected' : ''}>استوری ۹:۱۶ — ۱۰۸۰×۱۹۲۰ (استوری / موبایل)</option>
          </select>
        </div>
        <div class="ps-field">
          <label>حاشیه داخلی (Padding) <span>${faNum(p.padding_px || 32)} px</span></label>
          <input type="range" min="16" max="52" step="2" value="${p.padding_px || 32}" data-bind="certificate.paper.padding_px" data-type="int" data-unit=" px">
        </div>
        <div class="ps-field">
          <label>انحنای گوشه‌ها <span>${faNum(p.radius_px ?? 24)} px</span></label>
          <input type="range" min="0" max="40" step="2" value="${p.radius_px ?? 24}" data-bind="certificate.paper.radius_px" data-type="int" data-unit=" px">
        </div>
      </div>
    `;
  };

  tabRenderers.blockOptions.certificate = function (blk, idx) {
    const o = blk.opts || blk.options || {};
    const base = `certificate.blocks.${idx}.opts`;
    const chk = (k, lbl) => `<label class="ps-chk"><input type="checkbox" data-bind-bool="${base}.${k}" ${o[k] ? 'checked' : ''}><span>${lbl}</span></label>`;
    if (blk.id === 'header') {
      return chk('show_logo', 'نمایش لوگوی فروشگاه')
        + chk('show_store_name', 'نمایش نام فروشگاه')
        + chk('show_subtitle', 'نمایش زیرعنوان')
        + chk('show_verified_badge', 'نمایش نشان «تأیید ارسال»');
    }
    if (blk.id === 'tracking_hero') {
      return chk('show_carrier', 'نمایش نام شرکت حمل (پست/تیپاکس)')
        + chk('show_order_number', 'نمایش شماره سفارش')
        + chk('show_date', 'نمایش تاریخ شمسی صدور');
    }
    if (blk.id === 'recipient') {
      return chk('show_name', 'نمایش نام گیرنده')
        + chk('show_phone', 'نمایش شماره موبایل')
        + chk('mask_phone', 'مخفی‌سازی ارقام میانی موبایل (حریم خصوصی)')
        + chk('show_city', 'نمایش شهر مقصد')
        + chk('show_postcode', 'نمایش کد پستی')
        + chk('show_address', 'نمایش نشانی کامل');
    }
    if (blk.id === 'shipment_meta') {
      return chk('show_items_count', 'نمایش تعداد اقلام')
        + chk('show_weight', 'نمایش وزن مرسوله')
        + chk('show_payment_status', 'نمایش وضعیت پرداخت');
    }
    if (blk.id === 'items_summary') {
      return `<div class="ps-field"><label>حداکثر تعداد اقلام نمایشی <span>${faNum(o.max_items || 4)}</span></label><input type="range" min="1" max="10" value="${o.max_items || 4}" data-bind="${base}.max_items" data-type="int"></div>`;
    }
    if (blk.id === 'codes') {
      return chk('show_barcode', 'نمایش بارکد خطی (Code128)')
        + chk('show_qr', 'نمایش QR Code پیگیری')
        + `<div class="ps-field"><label>لینک QR Code</label><select data-bind="${base}.qr_target">
            <option value="tracking" ${o.qr_target === 'tracking' ? 'selected' : ''}>برگه پیگیری سفارش فروشگاه</option>
            <option value="post_ir" ${o.qr_target === 'post_ir' ? 'selected' : ''}>سامانه رسمی شرکت پست (tracking.post.ir)</option>
            <option value="custom" ${o.qr_target === 'custom' ? 'selected' : ''}>لینک دلخواه (از بخش متون)</option>
          </select></div>`
        + `<div class="ps-field"><label>ارتفاع بارکد <span>${faNum(o.barcode_height || 44)} px</span></label><input type="range" min="28" max="72" value="${o.barcode_height || 44}" data-bind="${base}.barcode_height" data-type="int" data-unit=" px"></div>`
        + `<div class="ps-field"><label>اندازه QR <span>${faNum(o.qr_size || 96)} px</span></label><input type="range" min="64" max="140" step="4" value="${o.qr_size || 96}" data-bind="${base}.qr_size" data-type="int" data-unit=" px"></div>`;
    }
    if (blk.id === 'stamp') {
      return chk('show_seal_text', 'نمایش مهر متنی «تحویل به پست شد»')
        + chk('show_stamp_img', 'نمایش تصویر مهر فروشگاه (از برندینگ)');
    }
    if (blk.id === 'footer') {
      return chk('show_thank_you', 'نمایش پیام تشکر')
        + chk('show_phone', 'نمایش تلفن پشتیبانی')
        + chk('show_instagram', 'نمایش آیدی اینستاگرام')
        + chk('show_website', 'نمایش آدرس وب‌سایت');
    }
    return '';
  };

  tabRenderers.style.certificate = function (doc) {
    const s = doc.style || {};
    const tx = doc.texts || {};
    return `
      <div class="ps-group">
        <h4>ظاهر و رنگ‌بندی گواهی تصویری</h4>
        <div class="ps-field">
          <label>تم پس‌زمینه</label>
          <select data-bind="certificate.style.theme" data-rerender-inspector="1">
            <option value="light" ${s.theme === 'light' ? 'selected' : ''}>روشن مینیمال</option>
            <option value="dark" ${s.theme === 'dark' ? 'selected' : ''}>تیره مدرن (Dark)</option>
            <option value="gradient" ${s.theme === 'gradient' ? 'selected' : ''}>گرادیانت رنگی</option>
            <option value="postal" ${s.theme === 'postal' ? 'selected' : ''}>پستی رسمی</option>
          </select>
        </div>
        <div class="ps-field">
          <label>سبک حاشیه کارت</label>
          <select data-bind="certificate.style.border_style">
            <option value="subtle" ${s.border_style === 'subtle' ? 'selected' : ''}>خط ظریف</option>
            <option value="postal_stripes" ${s.border_style === 'postal_stripes' ? 'selected' : ''}>نوار راه‌راه پستی (قرمز/آبی)</option>
            <option value="double" ${s.border_style === 'double' ? 'selected' : ''}>قاب دولایه رسمی</option>
            <option value="none" ${s.border_style === 'none' ? 'selected' : ''}>بدون حاشیه</option>
          </select>
        </div>
        <div class="ps-grid-2">
          <div class="ps-field"><label>رنگ تاکیدی</label><input type="color" value="${esc(s.accent_color || '#e11d48')}" data-bind="certificate.style.accent_color"></div>
          <div class="ps-field"><label>رنگ پس‌زمینه</label><input type="color" value="${esc(s.bg_color || '#ffffff')}" data-bind="certificate.style.bg_color"></div>
          <div class="ps-field"><label>رنگ کارت‌های داخلی</label><input type="color" value="${esc(s.surface_color || '#f8fafc')}" data-bind="certificate.style.surface_color"></div>
          <div class="ps-field"><label>رنگ متن اصلی</label><input type="color" value="${esc(s.text_color || '#0f172a')}" data-bind="certificate.style.text_color"></div>
        </div>
        <div class="ps-field">
          <label>مقیاس فونت <span>${faNum(Math.round((s.font_scale || 1) * 100))}٪</span></label>
          <input type="range" min="0.85" max="1.25" step="0.05" value="${s.font_scale || 1}" data-bind="certificate.style.font_scale" data-type="float" data-format="pct">
        </div>
        <div class="ps-field">
          <label>ارتفاع لوگو <span>${faNum(s.logo_height_px || 46)} px</span></label>
          <input type="range" min="28" max="84" step="2" value="${s.logo_height_px || 46}" data-bind="certificate.style.logo_height_px" data-type="int" data-unit=" px">
        </div>
        <div class="ps-field">
          <label>نمایش ارقام</label>
          <select data-bind="certificate.style.digits">
            <option value="fa" ${s.digits === 'fa' ? 'selected' : ''}>اعداد فارسی (۱۲۳)</option>
            <option value="en" ${s.digits === 'en' ? 'selected' : ''}>اعداد لاتین (123)</option>
          </select>
        </div>
      </div>
      <div class="ps-group">
        <h4>متون سفارشی گواهی</h4>
        <div class="ps-field"><label>عنوان اصلی گواهی</label><input type="text" data-bind="certificate.texts.title" value="${esc(tx.title || '')}"></div>
        <div class="ps-field"><label>زیرعنوان</label><input type="text" data-bind="certificate.texts.subtitle" value="${esc(tx.subtitle || '')}"></div>
        <div class="ps-field"><label>متن نشان تأیید (بالای کارت)</label><input type="text" data-bind="certificate.texts.badge_text" value="${esc(tx.badge_text || '')}"></div>
        <div class="ps-field"><label>متن مهر ارسال</label><input type="text" data-bind="certificate.texts.seal_text" value="${esc(tx.seal_text || '')}"></div>
        <div class="ps-field"><label>پیام تشکر</label><input type="text" data-bind="certificate.texts.thank_you" value="${esc(tx.thank_you || '')}"></div>
        <div class="ps-field"><label>یادداشت پاورقی اضافی</label><input type="text" data-bind="certificate.texts.footer_note" value="${esc(tx.footer_note || '')}"></div>
        <div class="ps-field"><label>لینک دلخواه QR</label><input type="url" dir="ltr" style="text-align:right" data-bind="certificate.texts.custom_qr_url" value="${esc(tx.custom_qr_url || '')}" placeholder="https://example.com"></div>
      </div>
    `;
  };

  document.addEventListener('click', e => {
    if (!e.target.closest('#psDownloadCertBtn')) return;
    if (global.RasadkhanehCertificate && typeof global.RasadkhanehCertificate.openModal === 'function') {
      global.RasadkhanehCertificate.openModal(getActiveOrders()[0] || {}, state.settings || {}, { allowSample: true });
    } else {
      showToast('ماژول صدور گواهی تصویری بارگذاری نشده است');
    }
  });

  global.RasadkhanehPrintStudio = {
    init,
    onOpen,
    state,
    tabRenderers,
    renderInspector,
    renderPreview,
    esc,
    faNum,
  };

  if (document.querySelector('#section-print-studio')?.classList.contains('active')) {
    global.RasadkhanehPrintStudio.onOpen();
  }
})(window);
