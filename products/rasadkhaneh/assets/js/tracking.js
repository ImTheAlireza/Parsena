/* Rasadkhaneh Customer Order Tracking JS (Lightweight, Zero-Dependency) */
(() => {
  'use strict';

  const CFG = window.RASADKHANEH_TRACKING || {};
  const ajaxUrl = CFG.ajaxUrl || '';
  const nonce = CFG.nonce || '';
  const i18n = CFG.i18n || {};

  const fa = n => new Intl.NumberFormat('fa-IR').format(Number(n) || 0);
  const faDigits = s => String(s ?? '').replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[+d]);
  const enDigits = s => String(s ?? '')
    .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
    .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
  const esc = (s = '') => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const STEPS = [
    { key: 'pending', label: 'ثبت سفارش', sub: 'ثبت اولیه در سیستم' },
    { key: 'onhold', label: 'بررسی و تأیید', sub: 'تأیید پرداخت و اطلاعات' },
    { key: 'processing', label: 'در حال آماده‌سازی', sub: 'بسته‌بندی مرسوله' },
    { key: 'completed', label: 'تحویل به پست / ارسال', sub: 'ارسال به نشانی شما' }
  ];

  function money(amount, currency) {
    return fa(Math.round(Number(amount) || 0)) + ' ' + esc(currency || 'تومان');
  }

  async function copyText(text, btn) {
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
      if (btn) {
        const prev = btn.textContent;
        btn.textContent = i18n.copied || 'کپی شد ✓';
        setTimeout(() => { btn.textContent = prev; }, 1800);
      }
    } catch (e) { /* ignore */ }
  }

  function buildStepperAndCarrierHtml(o) {
    const isTerminalBad = ['cancelled', 'failed', 'refunded'].includes(o.status);
    let stepperSection = '';

    if (isTerminalBad) {
      const msgMap = {
        cancelled: 'این سفارش لغو شده است.',
        failed: 'پرداخت این سفارش ناموفق بوده است.',
        refunded: 'مبلغ این سفارش مسترد شده است.'
      };
      stepperSection = `<div class="trk-status-banner">${esc(msgMap[o.status] || o.statusLabel)}</div>`;
    } else {
      const stepIdx = typeof o.stepIndex === 'number' ? o.stepIndex : 0;
      const stepsHtml = STEPS.map((st, idx) => {
        let cls = '';
        let dotContent = faDigits(idx + 1);
        if (o.status === 'completed' || idx < stepIdx) {
          cls = 'is-done';
          dotContent = '✓';
        } else if (idx === stepIdx) {
          cls = 'is-active';
        }
        return `
          <div class="trk-step ${cls}">
            <div class="trk-step-dot">${dotContent}</div>
            <div>
              <div class="trk-step-lbl">${esc(st.label)}</div>
              <div class="trk-step-sub">${esc(st.sub)}</div>
            </div>
          </div>
        `;
      }).join('');
      stepperSection = `<div class="trk-stepper" role="list" aria-label="مراحل پردازش سفارش">${stepsHtml}</div>`;
    }

    let carrierSection = '';
    const shipments = Array.isArray(o.shipments) && o.shipments.length
      ? o.shipments
      : (o.trackingCode ? [{ code: o.trackingCode, carrier: o.trackingCarrier || 'پست', trackingUrl: o.carrierUrl || '', items: [], note: '' }] : []);
    if (shipments.length) {
      const multi = shipments.length > 1;
      carrierSection = shipments.map((sh, idx) => {
        const carrierName = sh.carrier || o.trackingCarrier || 'پست';
        const url = sh.trackingUrl || (idx === 0 ? o.carrierUrl : '') || '';
        const externalBtn = url
          ? `<a class="button alt wp-element-button rh-track-btn" href="${esc(url)}" target="_blank" rel="noopener noreferrer">
               رهگیری آنلاین در سامانه ${esc(carrierName)} ↗
             </a>`
          : '';
        const titlePrefix = multi ? `مرسوله ${faDigits(idx + 1)} از ${faDigits(shipments.length)} · ` : '';
        const itemsLine = Array.isArray(sh.items) && sh.items.length
          ? `<div style="margin-top:6px;font-size:0.86em;opacity:0.85">اقلام این بسته: ${sh.items.map(it => `${esc(it.name)} (${faDigits(it.qty)} عدد)`).join('، ')}</div>`
          : '';
        const noteLine = sh.note ? `<div style="margin-top:4px;font-size:0.85em;opacity:0.8">${esc(sh.note)}</div>` : '';
        return `
          <div class="trk-carrier-box"${idx > 0 ? ' style="margin-top:10px"' : ''}>
            <div class="trk-carrier-info">
              <span class="trk-carrier-tag">${titlePrefix}تحویل «${esc(carrierName)}» شده است · کد رهگیری:</span>
              <div class="trk-code-row">
                <span class="trk-code-val" dir="ltr">${esc(sh.code)}</span>
                <button type="button" class="trk-ghost-btn" data-sbt-copy="${esc(sh.code)}">کپی کد رهگیری</button>
              </div>
              ${itemsLine}${noteLine}
            </div>
            ${externalBtn ? `<div>${externalBtn}</div>` : ''}
          </div>
        `;
      }).join('');
    } else if (['processing', 'onhold'].includes(o.status)) {
      carrierSection = `
        <div class="trk-carrier-pending">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="flex:none"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
          <span>سفارش شما در حال آماده‌سازی است؛ کد رهگیری پستی به‌محض تحویل بسته به شرکت حمل‌ونقل در همین صفحه نمایش داده می‌شود.</span>
        </div>
      `;
    }

    return { stepperSection, carrierSection };
  }

  function renderFullTrackingView(host, o, allowBackToSearch = true) {
    if (!host || !o) return;
    const { stepperSection, carrierSection } = buildStepperAndCarrierHtml(o);

    const itemsHtml = (o.items || []).map(it => {
      const ch = Array.from(it.name || '•')[0] || '•';
      const titleEl = it.url
        ? `<a class="trk-item-name" href="${esc(it.url)}" target="_blank" rel="noopener">${esc(it.name)}</a>`
        : `<span class="trk-item-name">${esc(it.name)}</span>`;
      const metaTxt = [
        `تعداد: ${fa(it.qty || 1)}`,
        ...(it.meta || [])
      ].join(' · ');

      return `
        <div class="trk-item-row">
          <div class="trk-item-thumb">${it.img ? `<img src="${esc(it.img)}" alt="">` : esc(ch)}</div>
          <div class="trk-item-main">
            ${titleEl}
            <div class="trk-item-meta">${esc(metaTxt)}</div>
          </div>
          <div class="trk-item-price">${money(it.total, o.currency)}</div>
        </div>
      `;
    }).join('');

    const showNotes = CFG.showNotes !== false;
    const showItems = CFG.showItems !== false;

    const notesHtml = (showNotes && (o.customerNotes || []).length) ? `
      <div class="trk-card">
        <h4 class="trk-sec-title">پیام‌ها و گزارش وضعیت سفارش</h4>
        <div class="trk-notes-list">
          ${o.customerNotes.map(n => `
            <div class="trk-note-item">
              <div>${esc(n.text)}</div>
              ${n.date ? `<time>${esc(faDigits(n.date))}</time>` : ''}
            </div>
          `).join('')}
        </div>
      </div>
    ` : '';

    const printBtnHtml = CFG.allowInvoice
      ? `<button type="button" class="trk-ghost-btn" data-sbt-print>دانلود / چاپ فاکتور</button>`
      : '';

    const resetBtnHtml = allowBackToSearch
      ? `<button type="button" class="trk-ghost-btn" data-sbt-reset>پیگیری سفارش دیگر</button>`
      : '';

    host.innerHTML = `
      <div class="trk-card">
        <div class="trk-top-bar">
          <div>
            <div class="trk-order-title">
              <h3>سفارش #${esc(faDigits(o.orderNumber || o.id))}</h3>
              <span class="trk-badge" data-st="${esc(o.status)}">${esc(o.statusLabel)}</span>
            </div>
            <div class="trk-meta-sub">ثبت‌شده در ${esc(faDigits(o.date || ''))}${o.time ? ` ساعت ${esc(faDigits(o.time))}` : ''}</div>
          </div>
          <div class="trk-top-actions">
            ${printBtnHtml}
            ${resetBtnHtml}
          </div>
        </div>

        ${stepperSection}
      </div>

      ${carrierSection}

      <div class="trk-grid-2">
        <div class="trk-card" style="margin-bottom:0">
          <h4 class="trk-sec-title">اطلاعات گیرنده و ارسال</h4>
          <div class="trk-kv-list">
            <div class="trk-kv"><span>تحویل‌گیرنده</span><b>${esc(o.recipient || '—')}</b></div>
            ${o.maskedPhone ? `<div class="trk-kv"><span>شماره تماس</span><b dir="ltr">${esc(faDigits(o.maskedPhone))}</b></div>` : ''}
            <div class="trk-kv"><span>مقصد ارسال</span><b>${esc(o.destination || '—')}</b></div>
            <div class="trk-kv"><span>روش ارسال</span><b>${esc(o.shippingMethod || '—')}</b></div>
          </div>
        </div>

        <div class="trk-card" style="margin-bottom:0">
          <h4 class="trk-sec-title">خلاصه صورت‌حساب</h4>
          <div class="trk-kv-list">
            <div class="trk-kv"><span>روش پرداخت</span><b>${esc(o.paymentMethod || '—')}</b></div>
            <div class="trk-kv"><span>جمع اقلام (${fa(o.qty || 0)} قلم)</span><b>${money(o.subtotal, o.currency)}</b></div>
            <div class="trk-kv"><span>هزینه ارسال</span><b>${(o.shippingTotal || 0) == 0 ? 'رایگان' : money(o.shippingTotal, o.currency)}</b></div>
            ${(o.discountTotal || 0) > 0 ? `<div class="trk-kv"><span>تخفیف</span><b style="color:var(--sbt-ok)">− ${money(o.discountTotal, o.currency)}</b></div>` : ''}
            <div class="trk-kv"><span>مبلغ کل سفارش</span><b style="font-size:1.08em">${money(o.total, o.currency)}</b></div>
          </div>
        </div>
      </div>

      ${o.c2cHtml || ''}

      ${notesHtml}

      ${showItems ? `
      <div class="trk-card">
        <h4 class="trk-sec-title">اقلام سفارش (${fa(o.qty || 0)} قلم)</h4>
        <div class="trk-items-list">
          ${itemsHtml || '<div>اقلامی ثبت نشده است.</div>'}
        </div>
      </div>
      ` : ''}
    `;

    host.hidden = false;
    host._currentOrder = o;
    if (o.c2cHtml) window.dispatchEvent(new Event('rasadkhaneh:c2c-init'));
  }

  function buildCustomerInvoiceHtml(o, autoPrint = false) {
    if (cfg.printInvoiceConfig && window.RasadkhanehPrintEngine) {
      const eng = window.RasadkhanehPrintEngine;
      const mappedOrder = {
        id: o.id,
        orderNumber: o.orderNumber || o.id,
        status: o.status || '',
        statusLabel: o.statusLabel || '',
        date: o.date || '',
        time: o.time || '',
        name: o.recipient || '—',
        phone: o.phone || '',
        email: '',
        addr: o.destination || '—',
        postcode: o.postcode || '',
        pay: o.paymentMethod || '—',
        shippingMethod: o.shippingMethod || '—',
        trackingCode: o.trackingCode || '',
        customerTrackingUrl: window.location.href,
        customerNote: '',
        subtotal: Number(o.subtotal || 0),
        ship: Number(o.shippingTotal || 0),
        tax: Number(o.taxTotal || 0),
        disc: Number(o.discountTotal || 0),
        refunded: Number(o.refundedTotal || 0),
        total: Number(o.total || 0),
        isPaid: o.status === 'processing' || o.status === 'completed',
        fees: [],
        items: (o.items || []).map(it => ({
          n: it.name || '',
          sku: it.sku || '',
          q: Number(it.qty || 1),
          p: Number(it.qty ? (Number(it.total || 0) / Number(it.qty)) : (it.total || 0)),
          sub: Number(it.total || 0),
          t: Number(it.total || 0),
          disc: 0,
          meta: [],
          img: it.img || ''
        }))
      };
      const rendered = eng.renderInvoice([mappedOrder], cfg.printInvoiceConfig, {
        currency: o.currency || 'تومان',
        env: { siteName: cfg.siteName, siteUrl: window.location.origin, fontUrl: cfg.fontUrl, store: cfg.store }
      });
      const orderNumFa = faDigits(o.orderNumber || o.id);
      return `<!DOCTYPE html><html dir="rtl" lang="fa"><head><meta charset="UTF-8"><title>فاکتور سفارش #${esc(orderNumFa)}</title><style>
        ${cfg.fontUrl ? `@font-face{font-family:'Vazirmatn';src:url('${esc(cfg.fontUrl)}') format('woff2');font-weight:100 900}` : ''}
        ${rendered.pageCss || ''}
        *{box-sizing:border-box;font-family:'Vazirmatn',Tahoma,Arial,sans-serif}
        body{margin:0;padding:18px;background:#f4f4f7;color:#111}
        .bar{max-width:820px;margin:0 auto 14px;display:flex;justify-content:space-between;align-items:center;gap:10px;background:#1b1b22;color:#fff;padding:10px 16px;border-radius:12px}
        .bar-btns{display:flex;gap:8px}
        .bar button{border:0;padding:7px 16px;border-radius:8px;font-weight:700;cursor:pointer;font-size:12.5px}
        .bar .p-btn{background:#e01b48;color:#fff}
        .bar .d-btn{background:#32323d;color:#fff}
        .rh-inv-sheet{margin:0 auto;box-shadow:0 8px 24px rgba(0,0,0,.08)}
        ${rendered.css || ''}
        @media print{body{background:#fff;padding:0}.bar{display:none!important}.rh-inv-sheet{box-shadow:none;margin:0}}
      </style></head><body>
        <div class="bar">
          <span>فاکتور سفارش #${esc(orderNumFa)}</span>
          <div class="bar-btns">
            <button class="d-btn" data-invoice-filename="${esc('invoice-' + (o.orderNumber || o.id) + '.html')}" onclick="(function(btn){var b=new Blob([document.documentElement.outerHTML],{type:'text/html;charset=utf-8'});var a=document.createElement('a');a.href=URL.createObjectURL(b);a.download=btn.getAttribute('data-invoice-filename')||'invoice.html';a.click();})(this)">دانلود فایل فاکتور</button>
            <button class="p-btn" onclick="window.print()">چاپ / ذخیره PDF</button>
          </div>
        </div>
        ${rendered.bodyHtml}
        ${autoPrint ? '<script>window.addEventListener("load",function(){setTimeout(function(){window.print();},350);});<\/script>' : ''}
      </body></html>`;
    }
    const store = CFG.store || {};
    const site = store.name || CFG.siteName || 'فروشگاه';
    const fontFaceCss = CFG.fontUrl
      ? `@font-face{font-family:'Vazirmatn';src:url('${esc(CFG.fontUrl)}') format('woff2');font-weight:100 900;}`
      : '';

    const rows = (o.items || []).map((it, idx) => `
      <tr>
        <td>${fa(idx + 1)}</td>
        <td style="text-align:right;font-weight:600">${esc(it.name)}${(it.meta && it.meta.length) ? `<div style="font-size:11.5px;color:#555;font-weight:400">${esc(it.meta.join(' · '))}</div>` : ''}</td>
        <td>${fa(it.qty || 1)}</td>
        <td style="font-weight:600">${money(it.total, o.currency)}</td>
      </tr>
    `).join('');

    return `<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
  <meta charset="UTF-8">
  <title>فاکتور سفارش #${esc(o.orderNumber || o.id)} — ${esc(site)}</title>
  <style>
    ${fontFaceCss}
    *{box-sizing:border-box;font-family:'Vazirmatn',Tahoma,Arial,sans-serif}
    body{margin:0;padding:20px;background:#f4f4f7;color:#111;font-size:13px;line-height:1.65}
    .bar{max-width:800px;margin:0 auto 16px;display:flex;justify-content:space-between;align-items:center;gap:10px;background:#1b1b22;color:#fff;padding:10px 16px;border-radius:12px}
    .bar-btns{display:flex;gap:8px}
    .bar button{border:0;padding:7px 16px;border-radius:8px;font-weight:700;cursor:pointer;font-size:12.5px}
    .bar .p-btn{background:#2563eb;color:#fff}
    .bar .d-btn{background:#32323d;color:#fff}
    .sheet{max-width:800px;margin:0 auto;background:#fff;border:1px solid #ddd;border-radius:14px;padding:28px}
    .head{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #222;padding-bottom:14px;margin-bottom:16px;gap:12px}
    .head h1{margin:0;font-size:20px;font-weight:800}
    .sub{font-size:12px;color:#666;margin-top:3px}
    .boxes{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px}
    .box{border:1px solid #e0e0e0;border-radius:10px;padding:10px 14px;background:#fafafa;font-size:12.5px}
    .box b.t{display:block;margin-bottom:4px;border-bottom:1px dashed #ddd;padding-bottom:3px;font-size:13px}
    table{width:100%;border-collapse:collapse;margin:16px 0}
    th,td{border:1px solid #dcdcdc;padding:9px 10px;text-align:center;font-size:12.5px}
    th{background:#f2f2f5;font-weight:700}
    .tot{width:290px;margin-right:auto;border:1px solid #dcdcdc;padding:10px 14px;border-radius:10px;background:#fafafa}
    .tot div{display:flex;justify-content:space-between;padding:4px 0;font-size:12.5px}
    .tot .grand{border-top:1px dashed #aaa;margin-top:6px;padding-top:8px;font-size:14px;font-weight:800}
    @media print{body{background:#fff;padding:0}.bar{display:none!important}.sheet{border:0;border-radius:0;padding:10mm;max-width:100%}}
  </style>
</head>
<body>
  <div class="bar">
    <span>فاکتور سفارش #${esc(faDigits(o.orderNumber || o.id))}</span>
    <div class="bar-btns">
      <button class="d-btn" data-invoice-filename="${esc('invoice-' + (o.orderNumber || o.id) + '.html')}" onclick="(function(btn){var b=new Blob([document.documentElement.outerHTML],{type:'text/html;charset=utf-8'});var a=document.createElement('a');a.href=URL.createObjectURL(b);a.download=btn.getAttribute('data-invoice-filename')||'invoice.html';a.click();})(this)">دانلود فایل فاکتور</button>
      <button class="p-btn" onclick="window.print()">چاپ / ذخیره PDF</button>
    </div>
  </div>
  <section class="sheet">
    <header class="head">
      <div>
        <h1>${esc(site)}</h1>
        <div class="sub">صورت‌حساب فروش کالا و خدمات</div>
      </div>
      <div style="text-align:left;font-size:12.5px">
        <div><b>شماره سفارش:</b> #${esc(faDigits(o.orderNumber || o.id))}</div>
        <div><b>تاریخ ثبت:</b> ${esc(faDigits(o.date || ''))}${o.time ? ` - ${esc(faDigits(o.time))}` : ''}</div>
        <div><b>وضعیت سفارش:</b> ${esc(o.statusLabel || '')}</div>
      </div>
    </header>
    <div class="boxes">
      <div class="box">
        <b class="t">مشخصات فروشنده</b>
        <div>فروشگاه: ${esc(site)}</div>
        ${store.phone ? `<div>تلفن: ${esc(faDigits(store.phone))}</div>` : ''}
        ${store.address ? `<div>نشانی: ${esc(store.address)}</div>` : ''}
      </div>
      <div class="box">
        <b class="t">مشخصات تحویل و ارسال</b>
        <div>تحویل‌گیرنده: ${esc(o.recipient || '—')}</div>
        <div>مقصد: ${esc(o.destination || '—')} | روش ارسال: ${esc(o.shippingMethod || '—')}</div>
        <div>روش پرداخت: ${esc(o.paymentMethod || '—')}</div>
        ${o.trackingCode ? `<div>کد رهگیری مرسوله: <b>${esc(faDigits(o.trackingCode))}</b></div>` : ''}
      </div>
    </div>
    <table>
      <thead><tr><th style="width:48px">ردیف</th><th style="text-align:right">شرح کالا</th><th style="width:75px">تعداد</th><th style="width:150px">مبلغ کل</th></tr></thead>
      <tbody>${rows}</tbody>
    </table>
    <div class="tot">
      <div><span>جمع کل اقلام:</span><b>${money(o.subtotal, o.currency)}</b></div>
      <div><span>هزینه ارسال:</span><b>${(o.shippingTotal || 0) == 0 ? 'رایگان' : money(o.shippingTotal, o.currency)}</b></div>
      ${(o.taxTotal || 0) > 0 ? `<div><span>مالیات و عوارض:</span><b>${money(o.taxTotal, o.currency)}</b></div>` : ''}
      ${(o.discountTotal || 0) > 0 ? `<div><span>تخفیف:</span><b>− ${money(o.discountTotal, o.currency)}</b></div>` : ''}
      ${(o.refundedTotal || 0) > 0 ? `<div><span>مستردشده:</span><b>− ${money(o.refundedTotal, o.currency)}</b></div>` : ''}
      <div class="grand"><span>مبلغ قابل پرداخت:</span><b>${money(o.total, o.currency)}</b></div>
    </div>
  </section>
  ${autoPrint ? '<script>setTimeout(()=>window.print(),350);<\/script>' : ''}
</body>
</html>`;
  }

  function printCustomerReceipt(o) {
    if (!o) return;
    const html = buildCustomerInvoiceHtml(o, true);
    const win = window.open('', '_blank', 'width=860,height=740');
    if (!win) {
      const blob = new Blob([html], { type: 'text/html;charset=utf-8' });
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = `invoice-${o.orderNumber || o.id}.html`;
      document.body.appendChild(a);
      a.click();
      a.remove();
      return;
    }
    win.document.open();
    win.document.write(html);
    win.document.close();
  }

  function initShortcodeWidget(wrap) {
    const searchBox = wrap.querySelector('#rhTrackSearchBox');
    const form = wrap.querySelector('#rhTrackForm');
    const orderInput = wrap.querySelector('#rhTrackOrderNum');
    const contactInput = wrap.querySelector('#rhTrackContact');
    const msgEl = wrap.querySelector('#rhTrackMsg');
    const submitBtn = wrap.querySelector('#rhTrackSubmitBtn');
    const resultHost = wrap.querySelector('#rhTrackResult');

    // Preloaded via direct magic link (?sb_order=...&sb_token=...)
    const preloadedRaw = wrap.getAttribute('data-preloaded');
    if (preloadedRaw) {
      try {
        const ord = JSON.parse(preloadedRaw);
        if (ord && ord.id) {
          renderFullTrackingView(resultHost, ord, true);
        }
      } catch (e) { /* ignore */ }
    }

    const showError = txt => {
      if (!msgEl) return;
      msgEl.textContent = txt;
      msgEl.hidden = !txt;
    };

    form?.addEventListener('submit', async e => {
      e.preventDefault();
      showError('');
      const ordVal = enDigits(orderInput?.value || '').trim();
      const cntVal = enDigits(contactInput?.value || '').trim();
      if (!ordVal || !cntVal) {
        showError(i18n.emptyFields || 'لطفاً شماره سفارش و شماره موبایل خریدار را وارد کنید.');
        return;
      }

      const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = `<span class="trk-spinner"></span> <span>${esc(i18n.searching || 'در حال جست‌وجو…')}</span>`;
      }

      try {
        const body = new URLSearchParams();
        body.set('action', 'rasadkhaneh_track_order');
        body.set('nonce', nonce);
        body.set('order_number', ordVal);
        body.set('contact', cntVal);

        const res = await fetch(ajaxUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
          body: body.toString()
        });
        const json = await res.json();
        if (!res.ok || !json || !json.success || !json.data?.order) {
          showError(json?.data?.message || 'سفارشی با این مشخصات پیدا نشد.');
          return;
        }
        if (searchBox) searchBox.hidden = true;
        renderFullTrackingView(resultHost, json.data.order, true);
      } catch (err) {
        showError(i18n.networkError || 'خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.');
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = origBtnHtml;
        }
      }
    });

    wrap.addEventListener('click', e => {
      const copyBtn = e.target.closest('[data-sbt-copy]');
      if (copyBtn) {
        copyText(copyBtn.getAttribute('data-sbt-copy'), copyBtn);
        return;
      }
      if (e.target.closest('[data-sbt-reset]')) {
        if (resultHost) resultHost.hidden = true;
        if (searchBox) searchBox.hidden = false;
        showError('');
        orderInput?.focus();
        return;
      }
      if (e.target.closest('[data-sbt-print]') && resultHost?._currentOrder) {
        printCustomerReceipt(resultHost._currentOrder);
      }
    });
  }

  function initMyAccountEmbed(wrap) {
    const raw = wrap.getAttribute('data-myaccount-order');
    const host = wrap.querySelector('.rh-myaccount-host');
    if (!raw || !host) return;
    try {
      const o = JSON.parse(raw);
      if (!o || !o.id) return;
      const { stepperSection, carrierSection } = buildStepperAndCarrierHtml(o);
      const myAccPrintBtn = CFG.allowInvoice
        ? `<button type="button" class="trk-ghost-btn" data-sbt-print>دانلود / چاپ فاکتور</button>`
        : '';
      host.innerHTML = `
        <div class="trk-card" style="margin-bottom:16px">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px;flex-wrap:wrap">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
              <strong style="font-size:1.05em">وضعیت پردازش و ارسال سفارش</strong>
              <span class="trk-badge" data-st="${esc(o.status)}">${esc(o.statusLabel)}</span>
            </div>
            ${myAccPrintBtn}
          </div>
          ${stepperSection}
        </div>
        ${carrierSection}
      `;
      wrap.addEventListener('click', e => {
        const copyBtn = e.target.closest('[data-sbt-copy]');
        if (copyBtn) { copyText(copyBtn.getAttribute('data-sbt-copy'), copyBtn); return; }
        if (e.target.closest('[data-sbt-print]')) printCustomerReceipt(o);
      });
    } catch (e) { /* ignore */ }
  }

  document.querySelectorAll('.rh-track-wrap').forEach(wrap => {
    if (wrap.classList.contains('rh-myaccount-embed')) initMyAccountEmbed(wrap);
    else initShortcodeWidget(wrap);
  });
})();
