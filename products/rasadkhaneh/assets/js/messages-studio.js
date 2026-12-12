/* Rasadkhaneh Advanced Message Editor — Live Preview, Variable Chips & Test Dispatch */
(() => {
  'use strict';

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

  function getBoot() {
    return window.RASADKHANEH || window.RASADKHANEH_BOOT || window.SBT_BOOT || {};
  }

  const FALLBACK_SAMPLE = {
    order_number: '714',
    jalali_date: '۱۴۰۵/۰۹/۲۱ — ۱۴:۳۵',
    status_label: 'در حال انجام',
    items_count: '2',
    items_list: '🔸 روغن موتور تمام سنتتیک 5W-30\n   تعداد: 2 عدد | مبلغ: 2,150,000 تومان',
    items_list_html: '🔸 <a href="#">روغن موتور تمام سنتتیک 5W-30</a>\nتعداد: 2 عدد | مبلغ: 2,150,000 تومان',
    subtotal: '2,150,000 تومان',
    discount: '150,000 تومان',
    shipping: '70,000 تومان (پیک موتوری)',
    total: '2,070,000 تومان',
    payment_method: 'پرداخت کارت‌به‌کارت',
    customer_name: 'علیرضا شعبان‌زاده',
    customer_phone: '09116947375',
    address: 'گیلان، رشت، بلوار ولیعصر',
    postcode: '4179978745',
    customer_note: 'لطفاً قبل از ارسال تماس بگیرید',
    admin_url: window.location.origin + '/wp-admin/admin.php?page=rasadkhaneh-orders&order_id=714',
    receipt_ref: '849201753',
    card_last4: '5701',
    reject_reason: 'تصویر فیش ناخوانا است',
    tracking_code: '24589012345678901234',
    carrier: 'پست پیشتاز',
    tracking_url: window.location.origin + '/track/',
    store_name: 'فروشگاه',
    product_name: 'روغن موتور تمام سنتتیک 5W-30',
    variation_detail: 'حجم: ۴ لیتر',
    sku: 'OIL-5W30-4L',
    stock_qty: '۳',
    threshold: '۵',
  };

  const state = {
    loaded: false,
    templates: {},
    orders: [],
    selectedOrderIdx: 0,
    activeGroup: 'all',
    activeId: 'tg_order',
    previewMode: 'html',
    dirty: false,
  };

  function escHtml(s) {
    return String(s || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  async function api(action, params = {}) {
    const boot = getBoot();
    const fd = new FormData();
    fd.append('action', action);
    fd.append('nonce', boot.nonce || '');
    Object.entries(params).forEach(([k, v]) => fd.append(k, v));
    const res = await fetch(boot.ajaxUrl || window.ajaxurl || '/wp-admin/admin-ajax.php', {
      method: 'POST',
      credentials: 'same-origin',
      body: fd,
    });
    const json = await res.json();
    if (!json || !json.success) {
      throw new Error((json && json.data && json.data.message) || 'خطا در ارتباط با سرور');
    }
    return json.data || {};
  }

  function getActiveVars() {
    if (state.orders.length && state.orders[state.selectedOrderIdx]) {
      return state.orders[state.selectedOrderIdx].vars;
    }
    return FALLBACK_SAMPLE;
  }

  function compileTemplate(text, vars, mode) {
    let out = String(text || '').replace(/\r\n?/g, '\n');

    for (let pass = 0; pass < 3; pass++) {
      const next = out.replace(/\{\{#if\s+([a-zA-Z0-9_]+)\}\}([\s\S]*?)\{\{\/if\}\}/g, (_, k, inner) => {
        const v = vars && vars[k] !== undefined ? String(vars[k]).trim() : '';
        return v !== '' ? inner : '';
      });
      if (next === out) break;
      out = next;
    }

    if (mode === 'plain') {
      out = out.replace(/\{([a-zA-Z0-9_]+)\}/g, (m, k) => (vars && k in vars ? String(vars[k]) : m));
      out = out.replace(/<[^>]+>/g, '');
      out = out.replace(/\n{3,}/g, '\n\n').trim();
      return escHtml(out);
    }

    const placeholders = [];
    out = out.replace(/<(\/?)(b|strong|i|em|u|s|code|pre)\s*>/gi, (m, slash, tag) => {
      const token = '%%RH_TAG_' + placeholders.length + '%%';
      placeholders.push('<' + slash + tag.toLowerCase() + '>');
      return token;
    });
    out = out.replace(/<a\s+href=(["'])(https?:\/\/[^"']+|#)\1[^>]*>([\s\S]*?)<\/a>/gi, (m, q, href, label) => {
      const token = '%%RH_TAG_' + placeholders.length + '%%';
      placeholders.push('<a href="' + escHtml(href) + '" target="_blank" rel="noopener">' + escHtml(label) + '</a>');
      return token;
    });

    out = escHtml(out);
    out = out.replace(/\{([a-zA-Z0-9_]+)\}/g, (m, k) => {
      if (!vars || !(k in vars)) return m;
      if (k === 'items_list' && vars.items_list_html) return vars.items_list_html;
      return escHtml(vars[k]);
    });
    placeholders.forEach((tag, idx) => {
      out = out.replace('%%RH_TAG_' + idx + '%%', tag);
    });
    return out.replace(/\n{3,}/g, '\n\n').trim();
  }

  function calcSmsStats(plainText) {
    const len = plainText.length;
    const isUnicode = /[^\x00-\x7F]/.test(plainText);
    const singleLim = isUnicode ? 70 : 160;
    const multiLim = isUnicode ? 67 : 153;
    const pages = len === 0 ? 0 : (len <= singleLim ? 1 : Math.ceil(len / multiLim));
    return { len, pages, isUnicode };
  }

  function renderOrderPicker() {
    const sel = $('#msgPreviewOrderSelect');
    if (!sel) return;
    if (!state.orders.length) {
      sel.innerHTML = '<option value="0">سفارش نمونه (پیش‌فرض)</option>';
      return;
    }
    sel.innerHTML = state.orders
      .map((o, i) => `<option value="${i}">${escHtml(o.label)}</option>`)
      .join('');
    sel.value = String(state.selectedOrderIdx);
  }

  function renderTemplateList() {
    const host = $('#msgTplList');
    const countEl = $('#msgListCount');
    if (!host) return;
    const list = Object.values(state.templates).filter(t => state.activeGroup === 'all' || t.group === state.activeGroup);
    if (countEl) countEl.textContent = list.length + ' قالب';
    if (!list.length) {
      host.innerHTML = '<div style="font-size:12px;color:var(--muted);padding:12px">موردی یافت نشد.</div>';
      return;
    }
    host.innerHTML = list.map(t => {
      const active = t.id === state.activeId ? ' is-active' : '';
      const groupLbl = t.group === 'sms' ? 'پیامک' : 'پیام‌رسان';
      const isCustom = String(t.body || '').trim() !== String(t.default || '').trim();
      return `<button type="button" class="msg-tpl-item${active}" data-tpl-id="${escHtml(t.id)}">
        <div class="msg-tpl-item-top">
          <b>${escHtml(t.title)}</b>
          <div style="display:flex;align-items:center;gap:5px">
            ${isCustom ? '<span class="msg-tpl-dot" title="شخصی‌سازی‌شده"></span>' : ''}
            <span class="msg-tpl-tag">${groupLbl}</span>
          </div>
        </div>
        <span>${escHtml(t.desc)}</span>
      </button>`;
    }).join('');
  }

  function renderPreview() {
    const tpl = state.templates[state.activeId];
    const bubble = $('#msgPreviewBubble');
    const stage = $('#msgPreviewStage');
    const sender = $('#msgPreviewSender');
    const statsBar = $('#msgStatsBar');
    if (!tpl || !bubble) return;

    const isSms = tpl.group === 'sms';
    const mode = isSms ? 'plain' : state.previewMode;
    const vars = getActiveVars();
    const rendered = compileTemplate(tpl.body, vars, mode);
    bubble.innerHTML = rendered || '<span style="opacity:.5">متن پیام خالی است…</span>';

    if (stage) stage.classList.toggle('is-sms', isSms);
    if (sender) {
      sender.textContent = isSms
        ? 'پیش‌نمایش پیامک موبایل مشتری'
        : (mode === 'html' ? 'تلگرام / بله (قالب‌بندی HTML)' : 'ایتا / روبیکا (متن ساده)');
    }

    if (statsBar) {
      const plainText = bubble.textContent || '';
      if (isSms) {
        const st = calcSmsStats(plainText);
        const warnCls = st.pages > 2 ? ' is-warn' : '';
        statsBar.innerHTML =
          `<span class="msg-stat-pill">تعداد کاراکتر: ${st.len}</span>` +
          `<span class="msg-stat-pill${warnCls}">تعداد صفحه پیامک: ${st.pages} صفحه (${st.isUnicode ? 'فارسی' : 'لاتین'})</span>`;
      } else {
        statsBar.innerHTML = `<span class="msg-stat-pill">طول پیام: ${plainText.length} کاراکتر</span>`;
      }
    }

    const customBadge = $('#msgCustomBadge');
    if (customBadge) {
      customBadge.hidden = String(tpl.body || '').trim() === String(tpl.default || '').trim();
    }
  }

  function selectTemplate(id) {
    if (!state.templates[id]) return;
    state.activeId = id;
    const tpl = state.templates[id];
    const isSms = tpl.group === 'sms';

    if ($('#msgEditorTitle')) $('#msgEditorTitle').textContent = tpl.title;
    if ($('#msgEditorDesc')) $('#msgEditorDesc').textContent = tpl.desc;
    if ($('#msgEditorTextarea')) $('#msgEditorTextarea').value = tpl.body || '';
    if ($('#msgHtmlTools')) $('#msgHtmlTools').hidden = isSms;
    if ($('#msgPreviewModes')) $('#msgPreviewModes').hidden = isSms;
    if ($('#msgSmsTestRow')) $('#msgSmsTestRow').hidden = !isSms;
    if ($('#msgSendTestBtn')) {
      $('#msgSendTestBtn').textContent = isSms ? 'ارسال پیامک آزمایشی با این متن ↗' : 'ارسال آزمایشی به پیام‌رسان‌های متصل ↗';
    }
    if ($('#msgTestFeedback')) {
      $('#msgTestFeedback').textContent = '';
      $('#msgTestFeedback').className = 'msg-test-feedback';
    }

    const chipsHost = $('#msgVarChips');
    if (chipsHost) {
      const vars = tpl.variables || {};
      chipsHost.innerHTML = Object.entries(vars)
        .map(([k, lbl]) => `<button type="button" class="msg-var-chip" data-insert-var="{${escHtml(k)}}"><span>${escHtml(lbl)}</span><code>{${escHtml(k)}}</code></button>`)
        .join('');
    }

    renderTemplateList();
    renderPreview();
  }

  function insertAtCursor(ta, before, after = '') {
    if (!ta) return;
    const scrollTop = ta.scrollTop;
    const scrollLeft = ta.scrollLeft;
    const start = typeof ta.selectionStart === 'number' ? ta.selectionStart : ta.value.length;
    const end = typeof ta.selectionEnd === 'number' ? ta.selectionEnd : ta.value.length;
    const selected = ta.value.slice(start, end);
    const replacement = before + selected + after;
    const nextPos = start + replacement.length;

    ta.focus({ preventScroll: true });
    if (typeof ta.setRangeText === 'function') {
      ta.setRangeText(replacement, start, end, 'end');
    } else {
      ta.value = ta.value.slice(0, start) + replacement + ta.value.slice(end);
    }
    ta.setSelectionRange(nextPos, nextPos);
    ta.scrollTop = scrollTop;
    ta.scrollLeft = scrollLeft;
    ta.dispatchEvent(new Event('input', { bubbles: true }));
    requestAnimationFrame(() => {
      ta.scrollTop = scrollTop;
      ta.scrollLeft = scrollLeft;
    });
  }

  function bindEvents() {
    const section = $('#section-messages');
    if (!section || section.dataset.bound === '1') return;
    section.dataset.bound = '1';

    $$('.msg-seg-btn', section).forEach(tab => {
      tab.addEventListener('click', () => {
        state.activeGroup = tab.dataset.msgGroup || 'all';
        $$('.msg-seg-btn', section).forEach(t => {
          const active = t === tab;
          t.classList.toggle('is-active', active);
          t.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        renderTemplateList();
      });
    });

    const listHost = $('#msgTplList');
    if (listHost) {
      listHost.addEventListener('click', e => {
        const btn = e.target.closest('[data-tpl-id]');
        if (btn) selectTemplate(btn.dataset.tplId);
      });
    }

    const ta = $('#msgEditorTextarea');
    if (ta) {
      ta.addEventListener('input', () => {
        const tpl = state.templates[state.activeId];
        if (!tpl) return;
        tpl.body = ta.value;
        state.dirty = true;
        renderPreview();
        renderTemplateList();
      });
    }

    const chipsHost = $('#msgVarChips');
    if (chipsHost) {
      chipsHost.addEventListener('mousedown', e => {
        if (e.target.closest('[data-insert-var]')) e.preventDefault();
      });
      chipsHost.addEventListener('click', e => {
        const btn = e.target.closest('[data-insert-var]');
        if (btn) insertAtCursor($('#msgEditorTextarea'), btn.dataset.insertVar);
      });
    }

    const toolbar = $('#msgToolbar');
    if (toolbar) {
      toolbar.addEventListener('mousedown', e => {
        if (e.target.closest('[data-wrap-open], [data-insert]')) e.preventDefault();
      });
      toolbar.addEventListener('click', e => {
        const wrapBtn = e.target.closest('[data-wrap-open]');
        if (wrapBtn) {
          insertAtCursor($('#msgEditorTextarea'), wrapBtn.dataset.wrapOpen, wrapBtn.dataset.wrapClose || '');
          return;
        }
        const insBtn = e.target.closest('[data-insert]');
        if (insBtn) {
          insertAtCursor($('#msgEditorTextarea'), insBtn.dataset.insert);
        }
      });
    }

    $$('.msg-pm-btn', section).forEach(btn => {
      btn.addEventListener('click', () => {
        state.previewMode = btn.dataset.previewMode || 'html';
        $$('.msg-pm-btn', section).forEach(b => b.classList.toggle('is-active', b === btn));
        renderPreview();
      });
    });

    const orderSel = $('#msgPreviewOrderSelect');
    if (orderSel) {
      orderSel.addEventListener('change', () => {
        state.selectedOrderIdx = Number(orderSel.value) || 0;
        renderPreview();
      });
    }

    const resetBtn = $('#msgResetBtn');
    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        const tpl = state.templates[state.activeId];
        if (!tpl) return;
        tpl.body = tpl.default;
        if ($('#msgEditorTextarea')) $('#msgEditorTextarea').value = tpl.body;
        state.dirty = true;
        renderPreview();
        renderTemplateList();
      });
    }

    const saveBtn = $('#msgSaveBtn');
    if (saveBtn) {
      saveBtn.addEventListener('click', async () => {
        saveBtn.disabled = true;
        const orig = saveBtn.textContent;
        saveBtn.textContent = 'در حال ذخیره…';
        try {
          const payload = {};
          Object.values(state.templates).forEach(t => {
            payload[t.id] = { body: t.body, enabled: t.enabled ?? 1 };
          });
          const data = await api('rasadkhaneh_save_message_templates', { payload: JSON.stringify(payload) });
          state.dirty = false;
          saveBtn.textContent = 'ذخیره شد ✓';
          setTimeout(() => { saveBtn.textContent = orig; }, 1800);
          if (window.rhToast) window.rhToast(data.message || 'ذخیره شد.');
        } catch (err) {
          saveBtn.textContent = orig;
          alert(err.message || 'خطا در ذخیره قالب‌ها');
        } finally {
          saveBtn.disabled = false;
        }
      });
    }

    const testBtn = $('#msgSendTestBtn');
    if (testBtn) {
      testBtn.addEventListener('click', async () => {
        const tpl = state.templates[state.activeId];
        const fb = $('#msgTestFeedback');
        if (!tpl) return;
        testBtn.disabled = true;
        if (fb) {
          fb.className = 'msg-test-feedback';
          fb.textContent = 'در حال ارسال آزمایشی…';
        }
        try {
          const data = await api('rasadkhaneh_test_message_template', {
            template_id: tpl.id,
            body: tpl.body,
            phone: $('#msgTestPhone')?.value.trim() || '',
            vars: JSON.stringify(getActiveVars()),
          });
          if (fb) {
            fb.className = 'msg-test-feedback is-ok';
            fb.textContent = data.message || 'ارسال انجام شد ✓';
          }
        } catch (err) {
          if (fb) {
            fb.className = 'msg-test-feedback is-err';
            fb.textContent = err.message || 'ارسال آزمایشی ناموفق بود.';
          }
        } finally {
          testBtn.disabled = false;
        }
      });
    }
  }

  function setStudioLoading(loading) {
    const grid = $('#msgStudioGrid');
    if (grid) grid.classList.toggle('is-loading', !!loading);
    const host = $('#msgTplList');
    if (loading && host && !host.children.length) {
      host.innerHTML = Array.from({ length: 6 }).map(() => (
        '<div class="msg-tpl-skel"><span class="sk-line sk-w60"></span><span class="sk-line sk-w90"></span></div>'
      )).join('');
    }
  }

  let loadingPromise = null;
  async function loadAll() {
    if (loadingPromise) return loadingPromise;
    bindEvents();
    setStudioLoading(true);
    loadingPromise = (async () => {
      try {
        const data = await api('rasadkhaneh_get_message_templates');
        state.templates = data.templates || {};
        state.orders = Array.isArray(data.orders) ? data.orders : [];
        if (data.store_name) FALLBACK_SAMPLE.store_name = data.store_name;
        state.loaded = true;
        renderOrderPicker();
        if (!state.templates[state.activeId]) {
          const firstKey = Object.keys(state.templates)[0];
          if (firstKey) state.activeId = firstKey;
        }
        selectTemplate(state.activeId);
      } catch (err) {
        const host = $('#msgTplList');
        if (host) host.innerHTML = `<div style="font-size:12px;color:var(--danger);padding:10px">${escHtml(err.message || 'خطا در بارگذاری قالب‌ها')}</div>`;
      } finally {
        setStudioLoading(false);
        loadingPromise = null;
      }
    })();
    return loadingPromise;
  }

  window.RasadkhanehMessagesStudio = {
    onOpen() {
      if (!state.loaded) loadAll();
      else renderPreview();
    },
  };

  // Auto-load if page refreshed directly on #messages (script is deferred after admin.js)
  if ($('#section-messages')?.classList.contains('active')) {
    window.RasadkhanehMessagesStudio.onOpen();
  }
})();
