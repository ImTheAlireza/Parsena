/**
 * Rasadkhaneh Unified Print Engine
 * Renders Thermal Receipts, Shipping Labels, and Sales Invoices from a single
 * configuration schema for both Live Studio Preview and hidden-iframe Printing.
 */
(function (global) {
  'use strict';

  const FA_DIGITS = '۰۱۲۳۴۵۶۷۸۹';

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function toFaDigits(val) {
    return String(val == null ? '' : val).replace(/\d/g, d => FA_DIGITS[+d]);
  }

  function toEnDigits(val) {
    return String(val == null ? '' : val)
      .replace(/[۰-۹]/g, ch => String(FA_DIGITS.indexOf(ch)))
      .replace(/[٠-٩]/g, ch => String('٠١٢٣٤٥٦٧٨٩'.indexOf(ch)));
  }

  function fmtDigits(val, digitsMode) {
    return digitsMode === 'en' ? toEnDigits(val) : toFaDigits(val);
  }

  function fmtMoney(amount, currencyLabel, digitsMode) {
    const num = Math.round(Number(amount) || 0);
    const formatted = Math.abs(num).toLocaleString('en-US');
    const sign = num < 0 ? '− ' : '';
    const cur = currencyLabel || (global.RASADKHANEH && global.RASADKHANEH.currency) || 'تومان';
    return `${sign}${fmtDigits(formatted, digitsMode)} ${cur}`;
  }

  function fmtPostcode(code, digitsMode) {
    const clean = toEnDigits(code || '').replace(/[^0-9]/g, '');
    if (clean.length === 10) {
      return fmtDigits(`${clean.slice(0, 5)}-${clean.slice(5)}`, digitsMode);
    }
    return fmtDigits(code || '—', digitsMode);
  }

  /* ==================== Persian Number to Words ==================== */
  function numberToPersianWords(amount, currencyLabel) {
    const n = Math.floor(Math.abs(Number(amount) || 0));
    const cur = currencyLabel || (global.RASADKHANEH && global.RASADKHANEH.currency) || 'تومان';
    if (n === 0) return `صفر ${cur}`;

    const ones = ['', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه'];
    const teens = ['ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده'];
    const tens = ['', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود'];
    const hundreds = ['', 'صد', 'دویست', 'سیصد', 'چهارصد', 'پانصد', 'ششصد', 'هفتصد', 'هشتصد', 'نهصد'];
    const scales = ['', 'هزار', 'میلیون', 'میلیارد', 'تریلیون'];

    function chunkToWords(num) {
      const parts = [];
      const h = Math.floor(num / 100);
      const rem = num % 100;
      if (h > 0) parts.push(hundreds[h]);
      if (rem >= 10 && rem <= 19) {
        parts.push(teens[rem - 10]);
      } else {
        const t = Math.floor(rem / 10);
        const o = rem % 10;
        if (t > 0) parts.push(tens[t]);
        if (o > 0) parts.push(ones[o]);
      }
      return parts.join(' و ');
    }

    const groups = [];
    let tmp = n;
    let scaleIdx = 0;
    while (tmp > 0 && scaleIdx < scales.length) {
      const c = tmp % 1000;
      if (c > 0) {
        const w = chunkToWords(c);
        groups.unshift(scales[scaleIdx] ? `${w} ${scales[scaleIdx]}` : w);
      }
      tmp = Math.floor(tmp / 1000);
      scaleIdx++;
    }
    return `${groups.join(' و ')} ${cur}`;
  }

  /* ==================== Sample Order for Studio Preview ==================== */
  function getSampleOrder(overrides) {
    const siteUrl = (global.RASADKHANEH && global.RASADKHANEH.siteUrl) || 'https://example.com/';
    const trackingBase = (global.RASADKHANEH && global.RASADKHANEH.trackingPageUrl) || siteUrl;
    const base = {
      id: 4821,
      orderNumber: '4821',
      status: 'processing',
      statusLabel: 'در حال انجام',
      date: '۱۴۰۵/۰۹/۲۰',
      time: '۱۴:۳۵',
      name: 'سارا محمدی',
      phone: '09123456789',
      email: 'sara.mohammadi@example.com',
      addr: 'تهران، شهرک غرب، بلوار دادمان، خیابان درختی، پلاک ۴۲، واحد ۶',
      postcode: '1468954321',
      billing: { stateName: 'تهران', city: 'تهران' },
      shipping: { stateName: 'تهران', city: 'تهران' },
      pay: 'پرداخت امن زرین‌پال',
      payMethod: 'zarinpal',
      isPaid: true,
      shippingMethod: 'پست پیشتاز',
      trackingCode: '20481000951248210012',
      trackingCarrier: 'پست پیشتاز',
      customerTrackingUrl: trackingBase + (trackingBase.includes('?') ? '&' : '?') + 'order=4821',
      customerNote: 'لطفاً قبل از تحویل با شماره موبایل تماس بگیرید.',
      qty: 3,
      totalWeight: 1.45,
      weightUnit: 'کیلوگرم',
      subtotal: 1850000,
      ship: 65000,
      disc: 150000,
      tax: 0,
      refunded: 0,
      total: 1765000,
      fees: [],
      coupons: ['OFF150'],
      items: [
        {
          n: 'هودی دورس پنبه طرح مینیمال',
          sku: 'HD-1042',
          q: 1,
          p: 1250000,
          sub: 1250000,
          t: 1150000,
          disc: 100000,
          meta: [{ k: 'رنگ', v: 'مشکی' }, { k: 'سایز', v: 'L' }],
          img: ''
        },
        {
          n: 'جوراب ساق‌بلند نخی پک ۳ عددی',
          sku: 'SK-209',
          q: 2,
          p: 300000,
          sub: 600000,
          t: 550000,
          disc: 50000,
          meta: [{ k: 'طرح', v: 'کلاسیک' }],
          img: ''
        }
      ]
    };

    const ov = overrides || {};
    const merged = Object.assign({}, base, ov);
    if (ov.codMode) {
      merged.payMethod = 'cod';
      merged.pay = 'پرداخت هنگام تحویل (پس‌کرایه)';
      merged.isPaid = false;
    }
    if (ov.hideNote) {
      merged.customerNote = '';
    }
    return merged;
  }

  /* ==================== Shared Helpers ==================== */
  function resolveShared(config, envOverride) {
    const env = envOverride || global.RASADKHANEH || {};
    const store = env.store || {};
    const pc = env.printConfig || {};
    const eff = pc.effectiveShared || {};
    const sh = (config && config.shared) || {};

    return {
      store_name: sh.store_name || eff.store_name || store.name || env.siteName || 'فروشگاه',
      tagline: sh.tagline != null ? sh.tagline : (eff.tagline || ''),
      phone: sh.phone || eff.phone || store.phone || '',
      address: sh.address || eff.address || store.address || '',
      postcode: sh.postcode || eff.postcode || store.postcode || '',
      website: sh.website || eff.website || String(env.siteUrl || '').replace(/^https?:\/\//i, '').replace(/\/$/, ''),
      instagram: sh.instagram != null ? sh.instagram : (eff.instagram || ''),
      economic_code: sh.economic_code || '',
      national_id: sh.national_id || '',
      registration_no: sh.registration_no || '',
      logo_url: sh.logo_url != null ? sh.logo_url : (eff.logo_url || ''),
      stamp_url: sh.stamp_url != null ? sh.stamp_url : (eff.stamp_url || ''),
    };
  }

  function resolveQrUrl(order, qrTarget, customUrl, shared, env) {
    if (qrTarget === 'custom' && customUrl) return customUrl;
    if (qrTarget === 'site') {
      if (env && env.siteUrl) return env.siteUrl;
      if (shared.website) return /^https?:\/\//i.test(shared.website) ? shared.website : `https://${shared.website}`;
    }
    // default: tracking
    if (order.customerTrackingUrl) return order.customerTrackingUrl;
    const base = (env && (env.trackingPageUrl || env.siteUrl)) || '';
    if (base) {
      const sep = base.includes('?') ? '&' : '?';
      return `${base}${sep}order=${encodeURIComponent(order.orderNumber || order.id)}`;
    }
    return `#${order.orderNumber || order.id}`;
  }

  function resolveBarcodeValue(order, source) {
    if (source === 'tracking_code') return order.trackingCode || '';
    if (source === 'tracking_or_order') return order.trackingCode || String(order.orderNumber || order.id || '');
    return String(order.orderNumber || order.id || '');
  }

  function isCodOrder(order) {
    return String(order.payMethod || '').toLowerCase() === 'cod';
  }

  function formatMetaLine(meta) {
    if (!Array.isArray(meta) || !meta.length) return '';
    return meta.map(m => `${esc(m.k)}: ${esc(m.v)}`).join(' · ');
  }

  function renderCodesHelper(type, value, opts) {
    const api = global.RasadkhanehPrintCodes;
    if (!api || !value) return '';
    return type === 'qr' ? api.renderQrSVG(value, opts) : api.renderBarcodeSVG(value, opts);
  }

  /* ==================== 1. THERMAL RECEIPT RENDERER ==================== */
  function renderThermal(ordersList, config, opts) {
    const o = opts || {};
    const env = o.env || global.RASADKHANEH || {};
    const cur = o.currency || env.currency || 'تومان';
    const shared = resolveShared(config, env);
    const th = (config && config.thermal) || {};
    const paper = th.paper || {};
    const style = th.style || {};
    const texts = th.texts || {};
    const blocks = Array.isArray(th.blocks) ? th.blocks : [];

    const digits = style.digits || 'fa';
    const d = v => fmtDigits(v, digits);
    const money = v => fmtMoney(v, cur, digits);

    const widthMm = Number(paper.width_mm) > 0 ? Number(paper.width_mm) : (Number(paper.custom_width_mm) || 80);
    const padX = Number(paper.margin_x_mm ?? 3);
    const padY = Number(paper.margin_y_mm ?? 3);
    const feedBottom = Number(paper.feed_bottom_mm ?? 10);
    const fontSize = Number(style.font_size || 12);
    const lineHeight = Number(style.line_height || 1.5);
    const divStyle = style.divider_style || 'dashed';
    const isHighContrast = !!style.high_contrast;
    const logoWidth = Number(style.logo_width_px || 110);
    const logoFilter = style.logo_grayscale ? 'filter:grayscale(100%) contrast(165%);' : '';
    const copies = Math.max(1, Math.min(3, Number(paper.copies || 1)));
    const copyMode = paper.copy_mode || 'customer';

    const dividerCss = divStyle === 'none'
      ? 'border-bottom:0;margin:4px 0;'
      : divStyle === 'double'
        ? 'border-bottom:3px double #000;margin:7px 0;'
        : `border-bottom:1.2px ${divStyle} #000;margin:7px 0;`;

    const css = `
      .rh-th-sheet {
        width: ${widthMm}mm;
        max-width: 100%;
        background: #fff;
        color: #000;
        padding: ${padY}mm ${padX}mm ${padY + feedBottom}mm;
        font-size: ${fontSize}px;
        line-height: ${lineHeight};
        font-variant-numeric: tabular-nums;
        box-sizing: border-box;
        direction: rtl;
        text-align: right;
        page-break-after: always;
        break-after: page;
        ${isHighContrast ? '-webkit-print-color-adjust:exact;print-color-adjust:exact;' : ''}
      }
      .rh-th-sheet:last-child { page-break-after: auto; break-after: auto; }
      .rh-th-blk { position: relative; padding: 3px 0; }
      .rh-th-sep { ${dividerCss} }
      .rh-th-head { text-align: center; }
      .rh-th-head.align-right { text-align: right; }
      .rh-th-head.align-left { text-align: left; }
      .rh-th-logo { display: inline-block; width: auto; height: auto; max-width: min(${logoWidth}px, 100%); max-height: ${logoWidth}px; object-fit: contain; margin-bottom: 4px; ${logoFilter} }
      .rh-th-store { font-size: 1.28em; font-weight: 900; letter-spacing: -0.2px; }
      .rh-th-tag { font-size: 0.85em; margin-top: 2px; }
      .rh-th-contact { font-size: 0.82em; margin-top: 3px; }
      .rh-th-copy-badge { display: inline-block; border: 1.5px solid #000; padding: 1px 8px; font-size: 0.82em; font-weight: 800; margin-bottom: 5px; border-radius: 3px; }
      .rh-th-kv { display: flex; justify-content: space-between; align-items: baseline; gap: 6px; padding: 1.5px 0; font-size: 0.92em; }
      .rh-th-kv b { font-weight: 800; }
      .rh-th-sec-title { font-weight: 900; font-size: 0.92em; margin-bottom: 3px; }
      .rh-th-cust-addr { font-size: 0.9em; line-height: 1.45; margin-top: 2px; }
      .rh-th-item-2l { padding: 4px 0; border-bottom: 1px dotted #000; }
      .rh-th-item-2l:last-child { border-bottom: 0; }
      .rh-th-item-name { font-weight: 800; font-size: 0.95em; }
      .rh-th-item-sub { font-size: 0.8em; margin-top: 1px; }
      .rh-th-item-calc { display: flex; justify-content: space-between; font-size: 0.88em; margin-top: 2px; }
      .rh-th-tbl { width: 100%; border-collapse: collapse; font-size: 0.86em; }
      .rh-th-tbl th { border-bottom: 1.4px solid #000; padding: 3px 2px; font-weight: 900; text-align: right; }
      .rh-th-tbl td { border-bottom: 1px dotted #000; padding: 4px 2px; vertical-align: top; }
      .rh-th-tbl tr:last-child td { border-bottom: 0; }
      .rh-th-tbl .c-qty { text-align: center; white-space: nowrap; width: 32px; }
      .rh-th-tbl .c-num { text-align: left; white-space: nowrap; }
      .rh-th-grand { display: flex; justify-content: space-between; align-items: baseline; font-size: 1.15em; font-weight: 900; border-top: 1.6px solid #000; margin-top: 5px; padding-top: 5px; }
      .rh-th-cod { margin-top: 6px; border: 2px solid #000; background: #000; color: #fff; text-align: center; padding: 5px 6px; font-weight: 900; font-size: 0.95em; }
      .rh-th-note { border: 1.2px solid #000; padding: 5px 6px; font-size: 0.88em; margin: 3px 0; }
      .rh-th-codes { text-align: center; padding-top: 4px; }
      .rh-th-barcode { max-width: 96%; margin: 2px auto 6px; }
      .rh-th-qr-wrap { display: inline-flex; flex-direction: column; align-items: center; gap: 3px; }
      .rh-th-qr-lbl { font-size: 0.8em; font-weight: 700; }
      .rh-th-foot { text-align: center; font-size: 0.84em; }
      .rh-th-foot .ty { font-weight: 800; font-size: 0.98em; margin-bottom: 2px; }
      .rh-th-cutline { margin: 10px 0 4px; border-top: 1.5px dashed #000; text-align: center; font-size: 0.78em; padding-top: 2px; }
    `;

    const pageCss = `@page { size: ${widthMm}mm auto; margin: 0; }`;

    function buildSingleThermal(order, role) {
      const isCourier = role === 'courier';
      const isCod = isCodOrder(order);
      const orderNum = order.orderNumber || order.id;
      const totalQty = (order.items || []).reduce((s, it) => s + (Number(it.q) || 0), 0) || order.qty || 0;

      const renderedBlocks = [];
      for (const blk of blocks) {
        if (!blk || !blk.enabled) continue;
        const opt = blk.options || {};
        let html = '';

        if (blk.id === 'header') {
          const align = opt.align || 'center';
          html = `
            <div class="rh-th-head align-${esc(align)}">
              ${isCourier ? `<div class="rh-th-copy-badge">نسخه پیک / انبار</div>` : (copyMode === 'both' ? `<div class="rh-th-copy-badge">نسخه مشتری</div>` : '')}
              ${opt.show_logo && shared.logo_url ? `<div><img class="rh-th-logo" src="${esc(shared.logo_url)}" alt=""></div>` : ''}
              ${opt.show_store_name ? `<div class="rh-th-store">${esc(shared.store_name)}</div>` : ''}
              ${opt.show_tagline && shared.tagline ? `<div class="rh-th-tag">${esc(shared.tagline)}</div>` : ''}
              ${opt.show_contact && (shared.phone || shared.address) ? `<div class="rh-th-contact">${shared.phone ? `<span dir="ltr">${esc(d(shared.phone))}</span>` : ''}${shared.phone && shared.address ? ' · ' : ''}${shared.address ? esc(shared.address) : ''}</div>` : ''}
              ${texts.header_note ? `<div class="rh-th-tag">${esc(texts.header_note)}</div>` : ''}
            </div>
          `;
        } else if (blk.id === 'order_meta') {
          const rows = [];
          if (opt.show_order_number) rows.push(`<div class="rh-th-kv"><span>شماره سفارش:</span><b dir="ltr">#${esc(d(orderNum))}</b></div>`);
          if (opt.show_date || opt.show_time) {
            const dt = [opt.show_date ? order.date : '', opt.show_time ? order.time : ''].filter(Boolean).join(' — ');
            if (dt) rows.push(`<div class="rh-th-kv"><span>تاریخ:</span><b>${esc(d(dt))}</b></div>`);
          }
          if (opt.show_status && order.statusLabel) rows.push(`<div class="rh-th-kv"><span>وضعیت:</span><b>${esc(order.statusLabel)}</b></div>`);
          if (opt.show_payment && order.pay) rows.push(`<div class="rh-th-kv"><span>پرداخت:</span><b>${esc(order.pay)}</b></div>`);
          if (opt.show_shipping && order.shippingMethod && order.shippingMethod !== '—') rows.push(`<div class="rh-th-kv"><span>ارسال:</span><b>${esc(order.shippingMethod)}</b></div>`);
          html = rows.join('');
        } else if (blk.id === 'customer') {
          const lines = [];
          if (opt.show_name && order.name) lines.push(`<div class="rh-th-kv"><span>مشتری:</span><b>${esc(order.name)}</b></div>`);
          if (opt.show_phone && order.phone) lines.push(`<div class="rh-th-kv"><span>تلفن:</span><b dir="ltr">${esc(d(order.phone))}</b></div>`);
          if (opt.show_address && order.addr) lines.push(`<div class="rh-th-cust-addr"><b>نشانی:</b> ${esc(order.addr)}</div>`);
          if (opt.show_postcode && order.postcode) lines.push(`<div class="rh-th-kv"><span>کد پستی:</span><b dir="ltr">${esc(fmtPostcode(order.postcode, digits))}</b></div>`);
          html = lines.join('');
        } else if (blk.id === 'items') {
          const items = order.items || [];
          if (style.items_layout === 'table' && !isCourier) {
            const rowsHtml = items.map(it => {
              const metaTxt = opt.show_meta ? formatMetaLine(it.meta) : '';
              const subLine = [opt.show_sku && it.sku ? `کد: ${esc(it.sku)}` : '', metaTxt].filter(Boolean).join(' | ');
              const lineTotal = it.t != null ? it.t : ((it.q || 0) * (it.p || 0));
              return `<tr>
                <td><div class="rh-th-item-name">${esc(it.n || '')}</div>${subLine ? `<div class="rh-th-item-sub">${subLine}</div>` : ''}</td>
                <td class="c-qty">${esc(d(it.q || 0))}</td>
                <td class="c-num"><b>${esc(fmtDigits(Math.round(lineTotal).toLocaleString('en-US'), digits))}</b></td>
              </tr>`;
            }).join('');
            html = `<table class="rh-th-tbl"><thead><tr><th>کالا</th><th class="c-qty">تعداد</th><th class="c-num">جمع</th></tr></thead><tbody>${rowsHtml}</tbody></table>`;
          } else {
            html = items.map(it => {
              const metaTxt = opt.show_meta ? formatMetaLine(it.meta) : '';
              const subLine = [opt.show_sku && it.sku ? `کد: ${esc(it.sku)}` : '', metaTxt].filter(Boolean).join(' | ');
              const lineTotal = it.t != null ? it.t : ((it.q || 0) * (it.p || 0));
              const calcLine = isCourier
                ? `<div class="rh-th-item-calc"><span>تعداد: <b>${esc(d(it.q || 0))} عدد</b></span><span>□ بررسی شد</span></div>`
                : `<div class="rh-th-item-calc"><span>${esc(d(it.q || 0))} × ${opt.show_unit_price ? esc(money(it.p || 0)) : 'عدد'}</span><b>${esc(money(lineTotal))}</b></div>`;
              return `<div class="rh-th-item-2l"><div class="rh-th-item-name">${esc(it.n || '')}</div>${subLine ? `<div class="rh-th-item-sub">${subLine}</div>` : ''}${calcLine}</div>`;
            }).join('');
          }
          if (opt.show_qty_total) {
            html += `<div class="rh-th-kv" style="margin-top:4px;font-weight:800"><span>جمع تعداد اقلام:</span><b>${esc(d(totalQty))} عدد</b></div>`;
          }
        } else if (blk.id === 'totals') {
          if (isCourier) {
            html = isCod
              ? `<div class="rh-th-cod">مبلغ قابل دریافت (پس‌کرایه): ${esc(money(order.total || 0))}</div>`
              : `<div class="rh-th-kv" style="font-weight:900"><span>وضعیت پرداخت:</span><b>پرداخت‌شده</b></div>`;
          } else {
            const rows = [];
            if (opt.show_subtotal) rows.push(`<div class="rh-th-kv"><span>جمع اقلام:</span><span>${esc(money(order.subtotal || 0))}</span></div>`);
            if (opt.show_shipping) rows.push(`<div class="rh-th-kv"><span>هزینه ارسال:</span><span>${Number(order.ship || 0) === 0 ? 'رایگان' : esc(money(order.ship))}</span></div>`);
            if (opt.show_fees && Array.isArray(order.fees)) {
              order.fees.forEach(f => rows.push(`<div class="rh-th-kv"><span>${esc(f.name)}:</span><span>${esc(money(f.total))}</span></div>`));
            }
            if (opt.show_tax && Number(order.tax || 0) > 0) rows.push(`<div class="rh-th-kv"><span>مالیات:</span><span>${esc(money(order.tax))}</span></div>`);
            if (opt.show_discount && Number(order.disc || 0) > 0) rows.push(`<div class="rh-th-kv"><span>تخفیف:</span><span>${esc(money(-Math.abs(order.disc)))}</span></div>`);
            rows.push(`<div class="rh-th-grand"><span>مبلغ کل:</span><span>${esc(money(order.total || 0))}</span></div>`);
            if (opt.show_cod_banner && isCod) {
              rows.push(`<div class="rh-th-cod">پرداخت در محل: ${esc(money(order.total || 0))}</div>`);
            }
            html = rows.join('');
          }
        } else if (blk.id === 'note') {
          if (opt.show_customer_note && order.customerNote) {
            html = `<div class="rh-th-note"><b>یادداشت مشتری:</b> ${esc(order.customerNote)}</div>`;
          }
        } else if (blk.id === 'codes') {
          const parts = [];
          if (opt.show_barcode) {
            const bcVal = resolveBarcodeValue(order, opt.barcode_source || 'order_number');
            const bcSvg = renderCodesHelper('barcode', bcVal, { height: 34, barWidth: 1.4, fontSize: 10, displayText: d(bcVal) });
            if (bcSvg) parts.push(`<div class="rh-th-barcode">${bcSvg}</div>`);
          }
          if (opt.show_qr) {
            const qrVal = resolveQrUrl(order, opt.qr_target || 'tracking', texts.custom_qr_url, shared, env);
            const qrSvg = renderCodesHelper('qr', qrVal, { size: Number(opt.qr_size || 96) });
            if (qrSvg) {
              parts.push(`<div class="rh-th-qr-wrap">${qrSvg}${texts.qr_label ? `<div class="rh-th-qr-lbl">${esc(texts.qr_label)}</div>` : ''}</div>`);
            }
          }
          if (parts.length) html = `<div class="rh-th-codes">${parts.join('')}</div>`;
        } else if (blk.id === 'footer') {
          const lines = [];
          if (opt.show_thank_you && texts.thank_you) lines.push(`<div class="ty">${esc(texts.thank_you)}</div>`);
          if (texts.footer_note) lines.push(`<div>${esc(texts.footer_note)}</div>`);
          const social = [];
          if (opt.show_website && shared.website) social.push(esc(shared.website));
          if (opt.show_instagram && shared.instagram) social.push(`@${esc(shared.instagram)}`);
          if (social.length) lines.push(`<div dir="ltr" style="margin-top:2px">${social.join(' · ')}</div>`);
          if (opt.show_print_time) {
            const nowStr = new Date().toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
            lines.push(`<div style="margin-top:3px;font-size:0.85em">زمان چاپ: ${esc(d(nowStr))}</div>`);
          }
          if (lines.length) html = `<div class="rh-th-foot">${lines.join('')}</div>`;
        }

        if (html) {
          renderedBlocks.push(`<div class="rh-th-blk" data-print-block="${esc(blk.id)}">${html}</div>`);
        }
      }

      const cutHtml = (copyMode === 'both' && !isCourier) ? '<div class="rh-th-cutline">✂ محل برش کاغذ</div>' : '';
      return `<section class="rh-th-sheet" data-doc-type="thermal">${renderedBlocks.join('<div class="rh-th-sep"></div>')}${cutHtml}</section>`;
    }

    const sheets = [];
    const roles = copyMode === 'both' ? ['customer', 'courier'] : [copyMode];
    const effectiveCopies = o.isPreview ? 1 : copies;

    (ordersList || []).forEach(order => {
      for (let c = 0; c < effectiveCopies; c++) {
        roles.forEach(role => sheets.push(buildSingleThermal(order, role)));
      }
    });

    return { css, bodyHtml: sheets.join(''), pageCss, meta: { widthMm } };
  }

  /* ==================== 2. SHIPPING LABEL RENDERER ==================== */
  function getLabelPageDimensions(paper) {
    const map = {
      '100x150': { w: 100, h: 150 },
      '100x100': { w: 100, h: 100 },
      '75x100':  { w: 75,  h: 100 },
      'a6':      { w: 105, h: 148 },
      'a5':      { w: 148, h: 210 },
      'a4':      { w: 210, h: 297 },
    };
    const base = map[paper.size] || map['100x150'];
    const land = paper.orientation === 'landscape';
    return { w: land ? base.h : base.w, h: land ? base.w : base.h };
  }

  function handlingIconSvg(kind) {
    if (kind === 'fragile') {
      return `<span class="rh-lbl-hbadge"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 2h8l-1 8a4 4 0 01-6 0L8 2z"/><path d="M12 14v7M8 21h8M11 6l2 2-1 2"/></svg>شکستنی</span>`;
    }
    if (kind === 'keep_dry') {
      return `<span class="rh-lbl-hbadge"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a9 9 0 019 9H3a9 9 0 019-9z"/><path d="M12 11v8a2 2 0 01-4 0"/></svg>دور از رطوبت</span>`;
    }
    return `<span class="rh-lbl-hbadge"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 17V5M5 8l3-3 3 3M16 17V5M13 8l3-3 3 3M4 20h16"/></svg>این سمت بالا</span>`;
  }

  function renderLabel(ordersList, config, opts) {
    const o = opts || {};
    const env = o.env || global.RASADKHANEH || {};
    const cur = o.currency || env.currency || 'تومان';
    const shared = resolveShared(config, env);
    const lb = (config && config.label) || {};
    const paper = lb.paper || {};
    const style = lb.style || {};
    const texts = lb.texts || {};
    const blocks = Array.isArray(lb.blocks) ? lb.blocks : [];

    const digits = style.digits || 'fa';
    const d = v => fmtDigits(v, digits);
    const money = v => fmtMoney(v, cur, digits);

    const dims = getLabelPageDimensions(paper);
    const perPage = Number(paper.per_page || 1);
    const marginMm = Number(paper.margin_mm ?? 4);
    const fontSize = Number(style.font_size || 13);
    const accent = style.monochrome ? '#111111' : (style.accent_color || '#111111');
    const radius = Number(style.border_radius ?? 10);
    const borderStyle = style.border_style || 'solid';
    const logoWidth = Number(style.logo_width_px || 84);
    const showCut = !!paper.show_cut_guides && perPage > 1;

    const gridCols = perPage === 4 ? 2 : (perPage === 2 && paper.orientation === 'landscape' ? 2 : 1);
    const gridRows = perPage === 4 ? 2 : (perPage === 2 && gridCols === 1 ? 2 : 1);
    const isCompactRoll = perPage === 1 && (dims.w <= 110 || dims.h <= 160);
    const effFontSize = perPage === 4
      ? Math.max(9.5, fontSize - 2.5)
      : (isCompactRoll ? Math.min(fontSize, 11.5) : fontSize);

    const css = `
      .rh-lbl-sheet {
        width: ${dims.w}mm;
        height: ${perPage > 1 || isCompactRoll ? dims.h + 'mm' : 'auto'};
        max-height: ${perPage > 1 || isCompactRoll ? dims.h + 'mm' : 'none'};
        background: #fff;
        color: #111;
        padding: ${marginMm}mm;
        box-sizing: border-box;
        direction: rtl;
        display: grid;
        grid-template-columns: repeat(${gridCols}, minmax(0, 1fr));
        grid-template-rows: ${perPage > 1 ? `repeat(${gridRows}, minmax(0, 1fr))` : 'minmax(0, 1fr)'};
        gap: ${perPage > 1 ? '5mm' : '0'};
        page-break-after: always;
        break-after: page;
        page-break-inside: avoid;
        break-inside: avoid;
        overflow: hidden;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
      .rh-lbl-sheet:last-child { page-break-after: auto; break-after: auto; }
      .rh-lbl-cell {
        position: relative;
        display: flex;
        flex-direction: column;
        min-height: 0;
        min-width: 0;
        ${showCut ? 'outline: 1px dashed #999; outline-offset: 2mm;' : ''}
      }
      .rh-lbl-card {
        flex: 1;
        min-height: 0;
        min-width: 0;
        background: #fff;
        border: ${borderStyle === 'none' ? '0' : `2px ${borderStyle} ${accent}`};
        border-radius: ${radius}px;
        padding: ${perPage === 4 || isCompactRoll ? '8px 10px' : '12px 14px'};
        font-size: ${effFontSize}px;
        line-height: 1.42;
        display: flex;
        flex-direction: column;
        gap: ${perPage === 4 || isCompactRoll ? '5px' : '8px'};
        overflow: hidden;
        break-inside: avoid;
        page-break-inside: avoid;
      }
      .rh-lbl-blk { position: relative; min-width: 0; }
      .rh-lbl-top { display: flex; flex-direction: column; gap: 5px; border-bottom: 1.8px solid ${accent}; padding-bottom: 6px; }
      .rh-lbl-top-row { display: flex; justify-content: space-between; align-items: center; gap: 8px; min-width: 0; }
      .rh-lbl-brand-row { display: flex; align-items: center; gap: 7px; min-width: 0; flex: 1; }
      .rh-lbl-brand-txt { min-width: 0; flex: 1; }
      .rh-lbl-logo { display: block; width: auto; height: auto; max-width: min(${logoWidth}px, 100%); max-height: ${logoWidth}px; object-fit: contain; flex-shrink: 0; ${style.monochrome ? 'filter:grayscale(100%) contrast(140%);' : ''} }
      .rh-lbl-brand { font-size: 1.18em; font-weight: 900; color: ${accent}; line-height: 1.25; }
      .rh-lbl-sub { font-size: 0.82em; color: #444; line-height: 1.3; }
      .rh-lbl-pay { padding: 3px 8px; border-radius: ${Math.max(4, radius - 3)}px; font-weight: 900; font-size: 0.86em; border: 1.6px solid ${accent}; text-align: center; line-height: 1.35; }
      .rh-lbl-pay.cod { background: ${accent}; color: #fff; width: 100%; }
      .rh-lbl-pay.paid { white-space: nowrap; flex-shrink: 0; }
      .rh-lbl-box { border: 1.4px solid #222; border-radius: ${Math.max(4, radius - 2)}px; padding: ${isCompactRoll ? '6px 9px' : '9px 11px'}; }
      .rh-lbl-box.recv { background: #fafafa; }
      .rh-lbl-box.send { background: #f7f7f9; border-style: dashed; font-size: 0.88em; }
      .rh-lbl-tag-row { display: flex; justify-content: space-between; align-items: center; gap: 6px; margin-bottom: 3px; }
      .rh-lbl-tag { font-size: 0.78em; font-weight: 800; color: #555; }
      .rh-lbl-city-pill { font-size: 0.78em; font-weight: 900; background: ${accent}; color: #fff; padding: 1px 7px; border-radius: 999px; max-width: 65%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
      .rh-lbl-rname { font-size: 1.2em; font-weight: 900; margin-bottom: 2px; }
      .rh-lbl-raddr { font-size: 0.98em; font-weight: 600; line-height: 1.48; margin-bottom: 6px; word-break: break-word; }
      .rh-lbl-rgrid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; border-top: 1px dashed #888; padding-top: 5px; }
      .rh-lbl-rgrid span { display: block; font-size: 0.76em; color: #555; }
      .rh-lbl-rgrid b { font-size: 1.04em; font-weight: 900; letter-spacing: 0.3px; }
      .rh-lbl-rgrid .pc-lg b { font-size: 1.14em; border: 1.4px solid #222; display: inline-block; padding: 0 6px; border-radius: 5px; margin-top: 1px; background: #fff; }
      .rh-lbl-meta { display: flex; flex-wrap: wrap; gap: 3px 10px; font-size: 0.84em; border-top: 1px solid #d4d4d8; padding-top: 5px; }
      .rh-lbl-items { font-size: 0.83em; color: #222; background: #f8f8fa; border-radius: 6px; padding: 5px 7px; border: 1px solid #e4e4e7; line-height: 1.4; }
      .rh-lbl-note { font-size: 0.83em; padding: 4px 7px; border: 1.2px solid #222; border-radius: 6px; font-weight: 600; background: ${style.monochrome ? '#fff' : '#fff9db'}; }
      .rh-lbl-handling { display: flex; flex-wrap: wrap; gap: 5px; }
      .rh-lbl-hbadge { display: inline-flex; align-items: center; gap: 4px; border: 1.3px solid #111; border-radius: 6px; padding: 1px 6px; font-size: 0.78em; font-weight: 800; }
      .rh-lbl-codes { display: flex; align-items: center; justify-content: space-between; gap: 8px; border-top: 1px dashed #888; padding-top: 5px; margin-top: auto; }
      .rh-lbl-bc-box { flex: 1; min-width: 0; text-align: center; }
      .rh-lbl-bc-box svg { display: block; width: 100%; height: ${isCompactRoll ? 30 : 36}px; }
      .rh-lbl-bc-txt { font-size: 0.82em; font-weight: 800; letter-spacing: 0.6px; margin-top: 2px; word-break: break-all; }
      .rh-lbl-qr-box { flex-shrink: 0; text-align: center; }
      .rh-lbl-foot { font-size: 0.78em; text-align: center; color: #444; border-top: 1px solid #e4e4e7; padding-top: 3px; }
    `;

    const pageCss = `@page { size: ${dims.w}mm ${dims.h}mm; margin: 0; }`;

    function buildCard(order) {
      const orderNum = order.orderNumber || order.id;
      const isCod = isCodOrder(order);
      const stateCity = [
        (order.shipping && order.shipping.stateName) || (order.billing && order.billing.stateName) || '',
        (order.shipping && order.shipping.city) || (order.billing && order.billing.city) || ''
      ].filter(Boolean).join(' / ');

      const parts = [];
      for (const blk of blocks) {
        if (!blk || !blk.enabled) continue;
        const opt = blk.options || {};
        let html = '';

        if (blk.id === 'top_bar') {
          const paidBadgeHtml = (opt.show_cod_badge && !isCod)
            ? `<div class="rh-lbl-pay paid">${esc(texts.paid_label || 'پرداخت‌شده')}</div>`
            : '';
          const codBarHtml = (opt.show_cod_badge && isCod)
            ? `<div class="rh-lbl-pay cod">${esc(texts.cod_label || 'پس‌کرایه')}: ${esc(money(order.total || 0))}</div>`
            : '';
          html = `
            <div class="rh-lbl-top">
              <div class="rh-lbl-top-row">
                <div class="rh-lbl-brand-row">
                  ${opt.show_logo && shared.logo_url ? `<img class="rh-lbl-logo" src="${esc(shared.logo_url)}" alt="">` : ''}
                  <div class="rh-lbl-brand-txt">
                    ${opt.show_store_name ? `<div class="rh-lbl-brand">${esc(shared.store_name)}</div>` : ''}
                    <div class="rh-lbl-sub">${esc(texts.title || 'برچسب ارسال مرسوله')}${opt.show_order_number ? ` · سفارش #${esc(d(orderNum))}` : ''}</div>
                  </div>
                </div>
                ${paidBadgeHtml}
              </div>
              ${codBarHtml}
            </div>
          `;
        } else if (blk.id === 'receiver') {
          html = `
            <div class="rh-lbl-box recv">
              <div class="rh-lbl-tag-row">
                <span class="rh-lbl-tag">${esc(texts.receiver_title || 'گیرنده مرسوله')}</span>
                ${opt.show_state_city_badge && stateCity ? `<span class="rh-lbl-city-pill">${esc(stateCity)}</span>` : ''}
              </div>
              ${opt.show_name ? `<div class="rh-lbl-rname">${esc(order.name || '—')}</div>` : ''}
              ${opt.show_address ? `<div class="rh-lbl-raddr">${esc(order.addr || 'آدرسی ثبت نشده است')}</div>` : ''}
              ${(opt.show_phone || opt.show_postcode) ? `
                <div class="rh-lbl-rgrid">
                  ${opt.show_phone ? `<div><span>تلفن گیرنده:</span><b dir="ltr">${esc(d(order.phone || '—'))}</b></div>` : ''}
                  ${opt.show_postcode ? `<div class="${opt.large_postcode ? 'pc-lg' : ''}"><span>کد پستی ۱۰ رقمی:</span><b dir="ltr">${esc(fmtPostcode(order.postcode, digits))}</b></div>` : ''}
                </div>
              ` : ''}
            </div>
          `;
        } else if (blk.id === 'sender') {
          if (opt.compact) {
            const pieces = [
              `<b>${esc(shared.store_name)}</b>`,
              opt.show_phone && shared.phone ? `تلفن: <span dir="ltr">${esc(d(shared.phone))}</span>` : '',
              opt.show_postcode && shared.postcode ? `کدپستی: <span dir="ltr">${esc(fmtPostcode(shared.postcode, digits))}</span>` : '',
              opt.show_date && order.date ? `تاریخ: ${esc(d(order.date))}` : ''
            ].filter(Boolean);
            html = `<div class="rh-lbl-box send"><span class="rh-lbl-tag">${esc(texts.sender_title || 'فرستنده')}:</span> ${pieces.join(' · ')}${opt.show_address && shared.address ? `<div style="margin-top:2px">${esc(shared.address)}</div>` : ''}</div>`;
          } else {
            html = `
              <div class="rh-lbl-box send">
                <div class="rh-lbl-tag">${esc(texts.sender_title || 'فرستنده')}</div>
                <div><b>${esc(shared.store_name)}</b>${opt.show_address && shared.address ? ` — ${esc(shared.address)}` : ''}</div>
                <div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:3px">
                  ${opt.show_phone && shared.phone ? `<span>تلفن: <b dir="ltr">${esc(d(shared.phone))}</b></span>` : ''}
                  ${opt.show_postcode && shared.postcode ? `<span>کد پستی: <b dir="ltr">${esc(fmtPostcode(shared.postcode, digits))}</b></span>` : ''}
                  ${opt.show_date && order.date ? `<span>تاریخ: ${esc(d(order.date))}</span>` : ''}
                </div>
              </div>
            `;
          }
        } else if (blk.id === 'shipment_meta') {
          const metaBits = [];
          if (opt.show_shipping_method) metaBits.push(`<span><b>ارسال:</b> ${esc(order.shippingMethod || 'پست')}</span>`);
          if (opt.show_item_count) metaBits.push(`<span><b>تعداد اقلام:</b> ${esc(d(order.qty || (order.items || []).length || 0))} قلم</span>`);
          if (opt.show_weight && Number(order.totalWeight || 0) > 0) metaBits.push(`<span><b>وزن:</b> ${esc(d(order.totalWeight))} ${esc(order.weightUnit || 'کیلوگرم')}</span>`);
          if (order.parcelBadge) metaBits.push(`<span><b>${esc(d(order.parcelBadge))}</b></span>`);
          if (opt.show_tracking_code && order.trackingCode) metaBits.push(`<span><b>کد رهگیری:</b> <b dir="ltr">${esc(d(order.trackingCode))}</b></span>`);
          if (metaBits.length) html = `<div class="rh-lbl-meta">${metaBits.join('')}</div>`;
        } else if (blk.id === 'items_summary') {
          const items = order.items || [];
          const maxN = Math.max(1, Number(opt.max_items || 6));
          if (items.length) {
            const shown = items.slice(0, maxN).map(it => `${esc(it.n)}${opt.show_sku && it.sku ? ` [${esc(it.sku)}]` : ''} (${esc(d(it.q))} عدد)`);
            const extra = items.length > maxN ? ` و ${esc(d(items.length - maxN))} قلم دیگر…` : '';
            html = `<div class="rh-lbl-items"><b>محتویات:</b> ${shown.join(' ، ')}${extra}</div>`;
          }
        } else if (blk.id === 'note') {
          if (opt.show_customer_note && order.customerNote) {
            html = `<div class="rh-lbl-note"><b>توضیحات خریدار:</b> ${esc(order.customerNote)}</div>`;
          }
        } else if (blk.id === 'handling_badges') {
          const badges = [];
          if (opt.fragile) badges.push(handlingIconSvg('fragile'));
          if (opt.keep_dry) badges.push(handlingIconSvg('keep_dry'));
          if (opt.this_side_up) badges.push(handlingIconSvg('this_side_up'));
          if (badges.length) html = `<div class="rh-lbl-handling">${badges.join('')}</div>`;
        } else if (blk.id === 'codes') {
          const bcVal = opt.show_barcode ? resolveBarcodeValue(order, opt.barcode_source || 'tracking_or_order') : '';
          const bcSvg = bcVal ? renderCodesHelper('barcode', bcVal, { height: 34, barWidth: 1.5, showText: false }) : '';
          const qrVal = opt.show_qr ? resolveQrUrl(order, opt.qr_target || 'tracking', texts.custom_qr_url, shared, env) : '';
          const qrSvg = qrVal ? renderCodesHelper('qr', qrVal, { size: perPage === 4 ? 52 : (isCompactRoll ? 60 : 72) }) : '';
          if (bcSvg || qrSvg) {
            html = `<div class="rh-lbl-codes">${bcSvg ? `<div class="rh-lbl-bc-box">${bcSvg}<div class="rh-lbl-bc-txt" dir="ltr">${esc(d(bcVal))}</div></div>` : ''}${qrSvg ? `<div class="rh-lbl-qr-box">${qrSvg}</div>` : ''}</div>`;
          }
        } else if (blk.id === 'footer') {
          if (opt.show_custom_note && texts.footer_note) {
            html = `<div class="rh-lbl-foot">${esc(texts.footer_note)}</div>`;
          }
        }

        if (html) {
          parts.push(`<div class="rh-lbl-blk" data-print-block="${esc(blk.id)}">${html}</div>`);
        }
      }

      return `<div class="rh-lbl-cell"><article class="rh-lbl-card" data-doc-type="label">${parts.join('')}</article></div>`;
    }

    // Expand multi-shipment orders into 1 shipping label per parcel
    const rawList = ordersList || [];
    const list = [];
    rawList.forEach(ord => {
      const shs = Array.isArray(ord && ord.shipments) ? ord.shipments : [];
      if (shs.length > 1) {
        shs.forEach((sh, idx) => {
          list.push(Object.assign({}, ord, {
            trackingCode: sh.code || ord.trackingCode || '',
            shippingMethod: sh.carrier || ord.shippingMethod || '',
            parcelBadge: `بسته ${idx + 1} از ${shs.length}`,
            items: (Array.isArray(sh.items) && sh.items.length) ? sh.items : ord.items,
          }));
        });
      } else {
        list.push(ord);
      }
    });
    const sheets = [];
    for (let i = 0; i < list.length; i += perPage) {
      const slice = list.slice(i, i + perPage);
      sheets.push(`<section class="rh-lbl-sheet">${slice.map(buildCard).join('')}</section>`);
    }

    return { css, bodyHtml: sheets.join(''), pageCss, meta: { widthMm: dims.w, heightMm: dims.h } };
  }

  /* ==================== 3. SALES INVOICE RENDERER ==================== */
  function renderInvoice(ordersList, config, opts) {
    const o = opts || {};
    const env = o.env || global.RASADKHANEH || {};
    const cur = o.currency || env.currency || 'تومان';
    const shared = resolveShared(config, env);
    const inv = (config && config.invoice) || {};
    const paper = inv.paper || {};
    const style = inv.style || {};
    const texts = inv.texts || {};
    const blocks = Array.isArray(inv.blocks) ? inv.blocks : [];

    const digits = style.digits || 'fa';
    const d = v => fmtDigits(v, digits);
    const money = v => fmtMoney(v, cur, digits);

    const isA5 = paper.size === 'a5';
    const perPage = Number(paper.per_page || 1);
    const land = paper.orientation === 'landscape' || (isA5 && perPage === 2);
    const pageW = isA5 && perPage === 1 ? (land ? 210 : 148) : (land ? 297 : 210);
    const pageH = isA5 && perPage === 1 ? (land ? 148 : 210) : (land ? 210 : 297);
    const marginMm = Number(paper.margin_mm ?? 10);
    const fontSize = Number(style.font_size || 12.5);
    const accent = style.accent_color || '#e01b48';
    const radius = Number(style.border_radius ?? 10);
    const headerLayout = style.header_layout || 'split';
    const logoWidth = Number(style.logo_width_px || 120);
    const stampWidth = Number(style.stamp_width_px || 110);
    const stampOpacity = Math.max(20, Math.min(100, Number(style.stamp_opacity ?? 85))) / 100;
    const watermarkOpacity = Math.max(15, Math.min(100, Number(style.watermark_opacity ?? 62))) / 100;

    const css = `
      .rh-inv-sheet {
        width: ${pageW}mm;
        min-height: ${pageH}mm;
        background: #fff;
        color: #111827;
        padding: ${marginMm}mm;
        box-sizing: border-box;
        direction: rtl;
        display: grid;
        grid-template-columns: ${perPage === 2 ? 'repeat(2, minmax(0, 1fr))' : '1fr'};
        gap: ${perPage === 2 ? '8mm' : '0'};
        page-break-after: always;
        break-after: page;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
      .rh-inv-sheet:last-child { page-break-after: auto; break-after: auto; }
      .rh-inv-page {
        position: relative;
        font-size: ${perPage === 2 ? Math.max(10, fontSize - 1.5) : fontSize}px;
        line-height: 1.6;
        display: flex;
        flex-direction: column;
        gap: 12px;
        ${perPage === 2 ? 'border: 1px dashed #cbd5e1; padding: 10px; border-radius: 6px;' : ''}
      }
      .rh-inv-watermark {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 36px 9px;
        border: 4px solid currentColor;
        border-radius: 12px;
        font-family: 'RHTitr', 'B Titr', 'BTitrBold', 'B Titr Bold', 'Titr', 'Vazirmatn', Tahoma, sans-serif !important;
        font-size: 2.65em;
        font-weight: 900;
        line-height: 1.25;
        color: ${accent};
        opacity: ${watermarkOpacity};
        mix-blend-mode: multiply;
        filter: url(#rh-stamp-ink);
        pointer-events: none;
        user-select: none;
        white-space: nowrap;
        margin-left: -26px;
        z-index: 6;
      }
      .rh-inv-watermark::after {
        content: '';
        position: absolute;
        inset: 4px;
        border: 1.5px solid currentColor;
        border-radius: 6px;
        opacity: 0.85;
        pointer-events: none;
      }
      .rh-inv-watermark.is-paid { color: #0f7a38; }
      .rh-inv-watermark.is-cancelled { color: #c81e1e; }
      .rh-inv-watermark.is-pending { color: #b45309; }
      .rh-inv-watermark.is-floating {
        position: absolute;
        top: 54%;
        right: 34px;
        margin-left: 0;
      }
      .rh-inv-blk { position: relative; z-index: 1; }
      .rh-inv-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        padding-bottom: 10px;
        border-bottom: 2.5px solid ${accent};
      }
      .rh-inv-head.layout-centered { flex-direction: column; align-items: center; text-align: center; }
      .rh-inv-head.layout-centered .rh-inv-meta { text-align: center; display: flex; flex-wrap: wrap; gap: 6px 16px; justify-content: center; }
      .rh-inv-head.layout-boxed { background: #f8fafc; border: 1.5px solid #cbd5e1; border-bottom: 3px solid ${accent}; border-radius: ${radius}px; padding: 12px 16px; }
      .rh-inv-brand-box { display: flex; align-items: center; gap: 10px; }
      .rh-inv-logo { display: block; width: auto; height: auto; max-width: min(${logoWidth}px, 100%); max-height: ${logoWidth}px; object-fit: contain; flex-shrink: 0; }
      .rh-inv-store { font-size: 1.5em; font-weight: 900; color: #0f172a; margin: 0; }
      .rh-inv-title { font-size: 0.98em; font-weight: 700; color: ${accent}; margin-top: 2px; }
      .rh-inv-sub { font-size: 0.85em; color: #64748b; }
      .rh-inv-meta { text-align: left; font-size: 0.92em; line-height: 1.75; }
      .rh-inv-status-pill { display: inline-block; padding: 1px 8px; border-radius: 999px; background: ${accent}18; color: ${accent}; font-weight: 800; font-size: 0.88em; }
      .rh-inv-parties { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
      .rh-inv-box { border: 1px solid #d1d5db; border-radius: ${radius}px; padding: 10px 13px; background: #fafafa; font-size: 0.93em; }
      .rh-inv-box-t { font-weight: 800; font-size: 0.96em; color: ${accent}; border-bottom: 1px dashed #d1d5db; padding-bottom: 4px; margin-bottom: 6px; }
      .rh-inv-note { padding: 8px 12px; border-radius: ${Math.max(4, radius - 2)}px; background: #fffbeb; border: 1px solid #fcd34d; font-size: 0.92em; }
      .rh-inv-tbl { width: 100%; border-collapse: collapse; }
      .rh-inv-tbl th, .rh-inv-tbl td { border: 1px solid #d1d5db; padding: 7px 8px; text-align: center; font-size: 0.92em; }
      .rh-inv-tbl th { background: #f1f5f9; font-weight: 800; color: #0f172a; }
      .rh-inv-tbl td.c-name { text-align: right; }
      .rh-inv-prod-cell { display: flex; align-items: center; gap: 8px; }
      .rh-inv-thumb { width: 34px; height: 34px; border-radius: 6px; object-fit: cover; border: 1px solid #e2e8f0; flex-shrink: 0; }
      .rh-inv-prod-meta { font-size: 0.84em; color: #64748b; font-weight: 400; margin-top: 2px; }
      .rh-inv-bottom-grid { display: flex; justify-content: space-between; align-items: stretch; gap: 14px; flex-wrap: wrap; }
      .rh-inv-bottom-right { flex: 1; min-width: 180px; display: flex; flex-direction: column; align-items: flex-end; justify-content: center; gap: 10px; overflow: visible; position: relative; z-index: 6; }
      .rh-inv-words { width: 100%; box-sizing: border-box; border: 1px dashed #cbd5e1; border-radius: ${radius}px; padding: 9px 12px; background: #f8fafc; font-size: 0.9em; }
      .rh-inv-totals { width: 280px; max-width: 100%; margin-right: auto; align-self: flex-start; border: 1px solid #cbd5e1; border-radius: ${radius}px; padding: 10px 14px; background: rgba(250, 250, 250, 0.72); }
      .rh-inv-trow { display: flex; justify-content: space-between; padding: 3.5px 0; font-size: 0.94em; }
      .rh-inv-trow.grand { border-top: 2px solid ${accent}; margin-top: 6px; padding-top: 7px; font-size: 1.1em; font-weight: 900; color: #0f172a; }
      .rh-inv-sigs { display: flex; justify-content: space-between; align-items: stretch; gap: 16px; margin-top: 8px; padding-top: 10px; }
      .rh-inv-sig-box { flex: 1; text-align: center; min-height: 70px; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; border: 1px dashed #cbd5e1; border-radius: ${radius}px; padding: 8px; position: relative; }
      .rh-inv-stamp { display: block; width: auto; height: auto; max-width: ${stampWidth}px; max-height: ${stampWidth}px; object-fit: contain; opacity: ${stampOpacity}; margin-bottom: 6px; }
      .rh-inv-codes { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-top: 6px; }
      .rh-inv-foot { border-top: 1px solid #e2e8f0; padding-top: 8px; font-size: 0.86em; color: #475569; margin-top: auto; }
      .rh-inv-policy { margin-bottom: 4px; line-height: 1.55; }
      .rh-inv-foot-bar { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    `;

    const pageCss = `@page { size: ${pageW}mm ${pageH}mm; margin: 0; }`;

    function buildInvoicePage(order) {
      const orderNum = order.orderNumber || order.id;
      const isCancelled = order.status === 'cancelled';
      const isPaid = !isCancelled && (order.isPaid || order.status === 'completed' || order.status === 'processing');
      const watermarkText = isCancelled ? 'لغوشده' : (isPaid ? 'پرداخت‌شده' : 'در انتظار پرداخت');
      const watermarkTone = isCancelled ? 'is-cancelled' : (isPaid ? 'is-paid' : 'is-pending');
      const hasTotalsBlock = blocks.some(b => b && b.enabled && b.id === 'totals');
      const stampAngle = (-15 + Math.random() * 9).toFixed(1);
      const stampDx = Math.round(-18 + Math.random() * 42);
      const stampDy = Math.round(-8 + Math.random() * 18);

      const parts = [];
      for (const blk of blocks) {
        if (!blk || !blk.enabled) continue;
        const opt = blk.options || {};
        let html = '';

        if (blk.id === 'header') {
          html = `
            <header class="rh-inv-head layout-${esc(headerLayout)}">
              <div class="rh-inv-brand-box">
                ${opt.show_logo && shared.logo_url ? `<img class="rh-inv-logo" src="${esc(shared.logo_url)}" alt="">` : ''}
                <div>
                  ${opt.show_store_name ? `<h1 class="rh-inv-store">${esc(shared.store_name)}</h1>` : ''}
                  ${opt.show_title ? `<div class="rh-inv-title">${esc(texts.title || 'صورت‌حساب فروش کالا و خدمات')}</div>` : ''}
                  ${texts.subtitle ? `<div class="rh-inv-sub">${esc(texts.subtitle)}</div>` : ''}
                </div>
              </div>
              ${opt.show_order_meta ? `
                <div class="rh-inv-meta">
                  <div><b>شماره سفارش:</b> <span dir="ltr">#${esc(d(orderNum))}</span></div>
                  <div><b>تاریخ ثبت:</b> ${esc(d(order.date || ''))}${order.time ? ` — ${esc(d(order.time))}` : ''}</div>
                  ${opt.show_status && order.statusLabel ? `<div><b>وضعیت:</b> <span class="rh-inv-status-pill">${esc(order.statusLabel)}</span></div>` : ''}
                </div>
              ` : ''}
            </header>
          `;
        } else if (blk.id === 'parties') {
          const cards = [];
          if (opt.show_seller) {
            const taxBits = [];
            if (opt.show_seller_tax_ids) {
              if (shared.economic_code) taxBits.push(`کد اقتصادی: <b dir="ltr">${esc(d(shared.economic_code))}</b>`);
              if (shared.national_id) taxBits.push(`شناسه ملی: <b dir="ltr">${esc(d(shared.national_id))}</b>`);
              if (shared.registration_no) taxBits.push(`شماره ثبت: <b dir="ltr">${esc(d(shared.registration_no))}</b>`);
            }
            cards.push(`
              <div class="rh-inv-box">
                <div class="rh-inv-box-t">${esc(texts.seller_title || 'مشخصات فروشنده')}</div>
                <div><b>${esc(shared.store_name)}</b></div>
                ${shared.phone ? `<div>تلفن: <span dir="ltr">${esc(d(shared.phone))}</span></div>` : ''}
                ${shared.address ? `<div>نشانی: ${esc(shared.address)}${shared.postcode ? ` — کد پستی: <span dir="ltr">${esc(fmtPostcode(shared.postcode, digits))}</span>` : ''}</div>` : ''}
                ${taxBits.length ? `<div style="margin-top:3px;font-size:0.9em">${taxBits.join(' | ')}</div>` : ''}
              </div>
            `);
          }
          if (opt.show_buyer) {
            cards.push(`
              <div class="rh-inv-box">
                <div class="rh-inv-box-t">${esc(texts.buyer_title || 'مشخصات خریدار')}</div>
                <div><b>نام:</b> ${esc(order.name || '—')}</div>
                <div><b>تلفن:</b> <span dir="ltr">${esc(d(order.phone || '—'))}</span>${opt.show_buyer_email && order.email ? ` · ${esc(order.email)}` : ''}</div>
                <div><b>نشانی:</b> ${esc(order.addr || '—')}${order.postcode ? ` — کد پستی: <span dir="ltr">${esc(fmtPostcode(order.postcode, digits))}</span>` : ''}</div>
                ${opt.show_shipping_payment ? `<div><b>پرداخت:</b> ${esc(order.pay || '—')}${order.shippingMethod && order.shippingMethod !== '—' ? ` | <b>ارسال:</b> ${esc(order.shippingMethod)}` : ''}</div>` : ''}
                ${opt.show_tracking_code && order.trackingCode ? `<div><b>کد رهگیری:</b> <b dir="ltr">${esc(d(order.trackingCode))}</b></div>` : ''}
              </div>
            `);
          }
          if (cards.length) {
            html = `<div class="rh-inv-parties" style="${cards.length === 1 ? 'grid-template-columns:1fr' : ''}">${cards.join('')}</div>`;
          }
        } else if (blk.id === 'note') {
          if (opt.show_customer_note && order.customerNote) {
            html = `<div class="rh-inv-note"><b>توضیحات خریدار:</b> ${esc(order.customerNote)}</div>`;
          }
        } else if (blk.id === 'items_table') {
          const items = order.items || [];
          const ths = [];
          if (opt.show_row_num) ths.push('<th style="width:42px">ردیف</th>');
          ths.push('<th style="text-align:right">شرح کالا / خدمات</th>');
          ths.push('<th style="width:62px">تعداد</th>');
          if (opt.show_unit_price) ths.push('<th style="width:118px">فی واحد</th>');
          if (opt.show_line_discount) ths.push('<th style="width:100px">تخفیف</th>');
          ths.push('<th style="width:130px">مبلغ کل</th>');

          const rowsHtml = items.map((it, idx) => {
            const metaTxt = opt.show_meta ? formatMetaLine(it.meta) : '';
            const subLine = [opt.show_sku && it.sku ? `کد: ${esc(it.sku)}` : '', metaTxt].filter(Boolean).join(' · ');
            const lineDisc = it.disc != null ? Number(it.disc) : Math.max(0, Number(it.sub || 0) - Number(it.t || 0));
            const lineTot = it.t != null ? it.t : ((it.q || 0) * (it.p || 0));
            const tds = [];
            if (opt.show_row_num) tds.push(`<td>${esc(d(idx + 1))}</td>`);
            tds.push(`<td class="c-name"><div class="rh-inv-prod-cell">${opt.show_thumb && it.img ? `<img class="rh-inv-thumb" src="${esc(it.img)}" alt="">` : ''}<div><b>${esc(it.n || '')}</b>${subLine ? `<div class="rh-inv-prod-meta">${subLine}</div>` : ''}</div></div></td>`);
            tds.push(`<td>${esc(d(it.q || 0))}</td>`);
            if (opt.show_unit_price) tds.push(`<td>${esc(money(it.p || 0))}</td>`);
            if (opt.show_line_discount) tds.push(`<td>${lineDisc > 0 ? esc(money(lineDisc)) : '—'}</td>`);
            tds.push(`<td><b>${esc(money(lineTot))}</b></td>`);
            return `<tr>${tds.join('')}</tr>`;
          }).join('');

          html = `<table class="rh-inv-tbl"><thead><tr>${ths.join('')}</tr></thead><tbody>${rowsHtml || `<tr><td colspan="${ths.length}">اقلامی ثبت نشده است</td></tr>`}</tbody></table>`;
        } else if (blk.id === 'totals') {
          const rows = [];
          if (opt.show_subtotal) rows.push(`<div class="rh-inv-trow"><span>جمع کل اقلام:</span><b>${esc(money(order.subtotal || 0))}</b></div>`);
          if (opt.show_shipping) rows.push(`<div class="rh-inv-trow"><span>هزینه ارسال:</span><b>${Number(order.ship || 0) === 0 ? 'رایگان' : esc(money(order.ship))}</b></div>`);
          if (opt.show_fees && Array.isArray(order.fees)) {
            order.fees.forEach(f => rows.push(`<div class="rh-inv-trow"><span>${esc(f.name)}:</span><b>${esc(money(f.total))}</b></div>`));
          }
          if (opt.show_tax && Number(order.tax || 0) > 0) rows.push(`<div class="rh-inv-trow"><span>مالیات و عوارض:</span><b>${esc(money(order.tax))}</b></div>`);
          if (opt.show_discount && Number(order.disc || 0) > 0) rows.push(`<div class="rh-inv-trow"><span>تخفیف:</span><b>${esc(money(-Math.abs(order.disc)))}</b></div>`);
          if (opt.show_refunded && Number(order.refunded || 0) > 0) rows.push(`<div class="rh-inv-trow"><span>مبلغ مستردشده:</span><b>${esc(money(-Math.abs(order.refunded)))}</b></div>`);
          rows.push(`<div class="rh-inv-trow grand"><span>مبلغ قابل پرداخت:</span><span>${esc(money(order.total || 0))}</span></div>`);

          const wordsBox = opt.show_amount_in_words
            ? `<div class="rh-inv-words"><b>مبلغ به حروف:</b><div>${esc(numberToPersianWords(order.total || 0, cur))}</div></div>`
            : '';
          const dySafe = wordsBox ? Math.max(0, stampDy) : stampDy;
          const stampStyle = `transform: translate(${stampDx}px, ${dySafe}px) rotate(${stampAngle}deg);`;
          const stampHtml = style.show_watermark
            ? `<div class="rh-inv-watermark ${watermarkTone}" style="${stampStyle}">${esc(watermarkText)}</div>`
            : '';
          const rightCol = (wordsBox || stampHtml)
            ? `<div class="rh-inv-bottom-right">${wordsBox}${stampHtml}</div>`
            : '';
          html = `<div class="rh-inv-bottom-grid">${rightCol}<div class="rh-inv-totals">${rows.join('')}</div></div>`;
        } else if (blk.id === 'signatures') {
          const sigs = [];
          if (opt.show_seller_sign || (opt.show_stamp && shared.stamp_url)) {
            sigs.push(`<div class="rh-inv-sig-box">${opt.show_stamp && shared.stamp_url ? `<img class="rh-inv-stamp" src="${esc(shared.stamp_url)}" alt="">` : ''}<span>مهر و امضای فروشنده</span></div>`);
          }
          if (opt.show_buyer_sign) {
            sigs.push(`<div class="rh-inv-sig-box"><span>امضای خریدار / تحویل‌گیرنده</span></div>`);
          }
          if (sigs.length) html = `<div class="rh-inv-sigs">${sigs.join('')}</div>`;
        } else if (blk.id === 'codes') {
          const qrVal = opt.show_qr ? resolveQrUrl(order, opt.qr_target || 'tracking', texts.custom_qr_url, shared, env) : '';
          const qrSvg = qrVal ? renderCodesHelper('qr', qrVal, { size: 78 }) : '';
          const bcSvg = opt.show_barcode ? renderCodesHelper('barcode', String(orderNum), { height: 34, barWidth: 1.5, fontSize: 10, displayText: d(orderNum) }) : '';
          if (qrSvg || bcSvg) {
            html = `<div class="rh-inv-codes">${qrSvg ? `<div style="display:flex;align-items:center;gap:8px">${qrSvg}<span style="font-size:0.84em;color:#475569">اسکن برای پیگیری آنلاین سفارش</span></div>` : ''}${bcSvg ? `<div style="max-width:210px">${bcSvg}</div>` : ''}</div>`;
          }
        } else if (blk.id === 'footer') {
          const lines = [];
          if (opt.show_policy && texts.policy_text) lines.push(`<div class="rh-inv-policy"><b>شرایط و ضوابط:</b> ${esc(texts.policy_text)}</div>`);
          const bar = [];
          if (opt.show_thank_you && texts.thank_you) bar.push(`<span>${esc(texts.thank_you)}</span>`);
          if (opt.show_contact) {
            const ct = [shared.website, shared.instagram ? `@${shared.instagram}` : '', shared.phone ? d(shared.phone) : ''].filter(Boolean).join(' · ');
            if (ct) bar.push(`<span dir="ltr">${esc(ct)}</span>`);
          }
          if (bar.length) lines.push(`<div class="rh-inv-foot-bar">${bar.join('')}</div>`);
          if (texts.footer_note) lines.push(`<div style="margin-top:3px">${esc(texts.footer_note)}</div>`);
          if (lines.length) html = `<footer class="rh-inv-foot">${lines.join('')}</footer>`;
        }

        if (html) {
          parts.push(`<div class="rh-inv-blk" data-print-block="${esc(blk.id)}">${html}</div>`);
        }
      }

      const floatStyle = `transform: rotate(${stampAngle}deg);`;
      return `<article class="rh-inv-page" data-doc-type="invoice">${(style.show_watermark && !hasTotalsBlock) ? `<div class="rh-inv-watermark is-floating ${watermarkTone}" style="${floatStyle}">${esc(watermarkText)}</div>` : ''}${parts.join('')}</article>`;
    }

    const list = ordersList || [];
    const sheets = [];
    for (let i = 0; i < list.length; i += perPage) {
      const slice = list.slice(i, i + perPage);
      sheets.push(`<section class="rh-inv-sheet">${slice.map(buildInvoicePage).join('')}</section>`);
    }

    const stampFilterSvg = style.show_watermark
      ? `<svg width="0" height="0" style="position:absolute;width:0;height:0;overflow:hidden;pointer-events:none" aria-hidden="true"><defs><filter id="rh-stamp-ink" x="-4%" y="-6%" width="108%" height="112%" color-interpolation-filters="sRGB"><feTurbulence type="fractalNoise" baseFrequency="0.48" numOctaves="2" seed="9" result="microEdge"/><feDisplacementMap in="SourceGraphic" in2="microEdge" scale="0.75" xChannelSelector="R" yChannelSelector="G" result="crispEdge"/><feTurbulence type="fractalNoise" baseFrequency="0.038" numOctaves="2" seed="21" result="pressure"/><feColorMatrix in="pressure" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0.45 0.68" result="pressureAlpha"/><feTurbulence type="fractalNoise" baseFrequency="1.3" numOctaves="3" seed="17" result="grain"/><feColorMatrix in="grain" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 1.45 0.18" result="grainAlpha"/><feComposite in="pressureAlpha" in2="grainAlpha" operator="in" result="inkMask"/><feComposite in="crispEdge" in2="inkMask" operator="in"/></filter></defs></svg>`
      : '';

    return { css, bodyHtml: stampFilterSvg + sheets.join(''), pageCss, meta: { widthMm: pageW, heightMm: pageH } };
  }


  /* ==================== 4. VISUAL DISPATCH CERTIFICATE RENDERER ==================== */
  function maskPhoneStr(phone) {
    const clean = String(phone || '').replace(/[^\d+]/g, '');
    if (clean.length < 7) return phone || '';
    return clean.slice(0, 4) + '***' + clean.slice(-4);
  }

  function renderCertificate(ordersList, config, opts) {
    const o = opts || {};
    const env = o.env || global.RASADKHANEH || {};
    const shared = resolveShared(config, env);
    const cert = (config && config.certificate) || {};
    const paper = cert.paper || {};
    const style = cert.style || {};
    const texts = cert.texts || {};
    const blocks = Array.isArray(cert.blocks) ? cert.blocks : [];

    const aspectMap = {
      square:    { w: 540, h: 540, label: '۱۰۸۰×۱۰۸۰ px (مربع ۱:۱)' },
      landscape: { w: 600, h: 380, label: '۱۲۰۰×۷۶۰ px (افقی)' },
      portrait:  { w: 500, h: 625, label: '۱۰۸۰×۱۳۵۰ px (عمودی ۴:۵)' },
      story:     { w: 420, h: 746, label: '۱۰۸۰×۱۹۲۰ px (استوری ۹:۱۶)' },
    };
    const dim = aspectMap[paper.aspect] || aspectMap.square;
    const pad = Math.max(16, Math.min(60, Number(paper.padding_px ?? 32)));
    const rad = Math.max(0, Math.min(40, Number(paper.radius_px ?? 24)));
    const accent = style.accent_color || '#e11d48';
    const bg = style.bg_color || '#ffffff';
    const surf = style.surface_color || '#f8fafc';
    const ink = style.text_color || '#0f172a';
    const isDark = style.theme === 'dark' || style.theme === 'gradient';
    const muted = isDark ? 'rgba(248,250,252,.68)' : '#64748b';
    const borderCol = isDark ? 'rgba(255,255,255,.12)' : 'rgba(15,23,42,.10)';
    const scale = Number(style.font_scale) || 1;
    const digitsMode = style.digits || 'fa';
    const fmt = (v) => digitsMode === 'en' ? toEnDigits(v) : toFaDigits(v);

    const bgCss = style.theme === 'gradient'
      ? `linear-gradient(145deg, ${bg} 0%, ${surf} 55%, ${accent}33 100%)`
      : bg;

    const borderCss = style.border_style === 'double'
      ? `border:3px double ${accent}66;`
      : style.border_style === 'subtle'
        ? `border:1px solid ${borderCol};`
        : '';

    const stripeBar = style.border_style === 'postal_stripes'
      ? `<div class="rh-cert-stripes"></div>`
      : '';

    const css = `
      .rh-cert-sheet{
        position:relative;width:${dim.w}px;min-height:${dim.h}px;margin:0 auto;
        background:${bgCss};color:${ink};border-radius:${rad}px;padding:${pad}px;
        ${borderCss}
        box-shadow:0 24px 60px -24px rgba(0,0,0,.38);
        font-family:'Vazirmatn',Tahoma,Arial,sans-serif;font-size:${(13 * scale).toFixed(1)}px;
        direction:rtl;display:flex;flex-direction:column;gap:14px;overflow:hidden;
      }
      .rh-cert-stripes{
        position:absolute;top:0;left:0;right:0;height:8px;
        background:repeating-linear-gradient(-45deg,#dc2626 0 14px,#fff 14px 22px,#2563eb 22px 36px,#fff 36px 44px);
      }
      .rh-cert-head{display:flex;align-items:center;justify-content:space-between;gap:12px}
      .rh-cert-brand{display:flex;align-items:center;gap:10px;min-width:0}
      .rh-cert-logo{height:${Number(style.logo_height_px) || 46}px;max-width:130px;object-fit:contain;border-radius:8px}
      .rh-cert-title{margin:0;font-size:${(17 * scale).toFixed(1)}px;font-weight:800;line-height:1.35;color:${ink}}
      .rh-cert-sub{margin:2px 0 0;font-size:${(11.5 * scale).toFixed(1)}px;color:${muted}}
      .rh-cert-badge{
        display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;
        background:${accent}1f;color:${accent};border:1px solid ${accent}44;
        font-size:${(11.5 * scale).toFixed(1)}px;font-weight:800;white-space:nowrap;flex:none;
      }
      .rh-cert-hero{
        background:${surf};border:1px solid ${borderCol};border-radius:16px;padding:14px 16px;
        display:flex;flex-direction:column;gap:8px;text-align:center;
      }
      .rh-cert-hero-top{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:${(11.5 * scale).toFixed(1)}px;color:${muted}}
      .rh-cert-hero-top b{color:${ink};font-weight:700}
      .rh-cert-code{
        font-size:${(20 * scale).toFixed(1)}px;font-weight:900;letter-spacing:1.4px;
        color:${accent};direction:ltr;unicode-bidi:isolate;
        background:${isDark ? 'rgba(0,0,0,.22)' : '#fff'};
        border:1px dashed ${accent}55;border-radius:12px;padding:10px 12px;word-break:break-all;
      }
      .rh-cert-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
      .rh-cert-box{
        background:${surf};border:1px solid ${borderCol};border-radius:14px;padding:11px 13px;
        display:flex;flex-direction:column;gap:5px;
      }
      .rh-cert-box h5{margin:0;font-size:${(11 * scale).toFixed(1)}px;font-weight:700;color:${muted}}
      .rh-cert-kv{display:flex;justify-content:space-between;gap:8px;font-size:${(12 * scale).toFixed(1)}px}
      .rh-cert-kv span{color:${muted}}
      .rh-cert-kv b{color:${ink};font-weight:700;text-align:left}
      .rh-cert-items{
        background:${surf};border:1px solid ${borderCol};border-radius:14px;padding:10px 13px;
        display:flex;flex-direction:column;gap:5px;
      }
      .rh-cert-items h5{margin:0 0 2px;font-size:${(11 * scale).toFixed(1)}px;color:${muted}}
      .rh-cert-item-row{display:flex;justify-content:space-between;gap:8px;font-size:${(11.5 * scale).toFixed(1)}px}
      .rh-cert-codes{
        display:flex;align-items:center;justify-content:space-between;gap:14px;
        background:${isDark ? '#ffffff' : surf};color:#0f172a;
        border:1px solid ${borderCol};border-radius:14px;padding:12px 14px;
      }
      .rh-cert-bc{flex:1;min-width:0;display:flex;flex-direction:column;align-items:center;gap:4px}
      .rh-cert-bc svg{max-width:100%;height:auto}
      .rh-cert-qr{flex:none;display:flex;flex-direction:column;align-items:center;gap:4px}
      .rh-cert-qr small{font-size:10px;color:#475569;font-weight:600}
      .rh-cert-stamp-row{display:flex;align-items:center;justify-content:flex-end;gap:10px}
      .rh-cert-seal{
        display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:10px;
        border:2px solid ${accent}88;color:${accent};font-weight:800;font-size:${(12 * scale).toFixed(1)}px;
        transform:rotate(-3deg);
      }
      .rh-cert-stamp-img{max-height:54px;max-width:110px;object-fit:contain;opacity:.92}
      .rh-cert-foot{
        margin-top:auto;padding-top:10px;border-top:1px dashed ${borderCol};
        display:flex;flex-direction:column;gap:5px;text-align:center;
      }
      .rh-cert-thanks{font-size:${(11.5 * scale).toFixed(1)}px;color:${ink};font-weight:600}
      .rh-cert-contacts{display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap;font-size:${(11 * scale).toFixed(1)}px;color:${muted}}
    `;

    const sheets = (ordersList || []).slice(0, 1).map(order => {
      const code = order.trackingCode || (order.shipments && order.shipments[0] && order.shipments[0].code) || '248590123456789012345678';
      const carrier = order.trackingCarrier || (order.shipments && order.shipments[0] && order.shipments[0].carrier) || 'پست پیشتاز';
      const ordNum = fmt(order.orderNumber || order.id || '4821');
      const dateStr = fmt(order.date || order.createdAt || '۱۴۰۵/۰۹/۲۱');
      const custName = order.name || 'مشتری گرامی';
      const custPhone = order.phone || '';
      const city = order.city || (order.shipping && order.shipping.city) || (order.billing && order.billing.city) || order.state || (order.shipping && order.shipping.stateName) || '—';
      const postcode = order.postcode || '';
      const addr = order.addr || '';
      const items = Array.isArray(order.items) ? order.items : [];
      const qtyTotal = order.qty || items.reduce((s, it) => s + (Number(it.q || it.qty) || 1), 0) || 1;
      const weightTxt = order.weightG ? fmt(order.weightG) + ' گرم' : (order.weight ? fmt(order.weight) + ' گرم' : (order.totalWeight ? fmt(order.totalWeight) + ' ' + (order.weightUnit || 'کیلوگرم') : 'ثبت‌شده در پست'));
      const payTxt = order.isPaid === false ? 'پس‌کرایه / پرداخت در محل' : 'تسویه‌شده';

      const parts = blocks.filter(b => b && b.enabled).map(b => {
        const bo = b.opts || b.options || {};
        if (b.id === 'header') {
          return `<div class="rh-cert-head" data-print-block="header">
            <div class="rh-cert-brand">
              ${bo.show_logo && shared.logo_url ? `<img class="rh-cert-logo" src="${esc(shared.logo_url)}" alt="">` : ''}
              <div>
                <h2 class="rh-cert-title">${esc(texts.title || 'گواهی ثبت و ارسال مرسوله')}</h2>
                ${bo.show_subtitle && texts.subtitle ? `<p class="rh-cert-sub">${esc(texts.subtitle)}</p>` : ''}
                ${bo.show_store_name && shared.store_name ? `<p class="rh-cert-sub" style="font-weight:700;color:${ink}">${esc(shared.store_name)}</p>` : ''}
              </div>
            </div>
            ${bo.show_verified_badge ? `<span class="rh-cert-badge">✓ ${esc(texts.badge_text || 'تأیید ارسال')}</span>` : ''}
          </div>`;
        }
        if (b.id === 'tracking_hero') {
          return `<div class="rh-cert-hero" data-print-block="tracking_hero">
            <div class="rh-cert-hero-top">
              ${bo.show_carrier ? `<span>شرکت حمل: <b>${esc(carrier)}</b></span>` : '<span></span>'}
              ${bo.show_order_number ? `<span>سفارش: <b>#${esc(ordNum)}</b></span>` : ''}
              ${bo.show_date ? `<span>تاریخ: <b>${esc(dateStr)}</b></span>` : ''}
            </div>
            <div class="rh-cert-code">${esc(fmt(code))}</div>
          </div>`;
        }
        if (b.id === 'recipient') {
          const ph = bo.mask_phone ? maskPhoneStr(custPhone) : custPhone;
          return `<div class="rh-cert-box" data-print-block="recipient">
            <h5>مشخصات گیرنده و مقصد</h5>
            ${bo.show_name ? `<div class="rh-cert-kv"><span>گیرنده</span><b>${esc(custName)}</b></div>` : ''}
            ${bo.show_phone && ph ? `<div class="rh-cert-kv"><span>تلفن تماس</span><b dir="ltr">${esc(fmt(ph))}</b></div>` : ''}
            ${bo.show_city ? `<div class="rh-cert-kv"><span>شهر مقصد</span><b>${esc(city)}</b></div>` : ''}
            ${bo.show_postcode && postcode ? `<div class="rh-cert-kv"><span>کد پستی</span><b dir="ltr">${esc(fmt(postcode))}</b></div>` : ''}
            ${bo.show_address && addr ? `<div class="rh-cert-kv"><span>نشانی</span><b>${esc(addr)}</b></div>` : ''}
          </div>`;
        }
        if (b.id === 'shipment_meta') {
          return `<div class="rh-cert-box" data-print-block="shipment_meta">
            <h5>مشخصات مرسوله</h5>
            ${bo.show_items_count ? `<div class="rh-cert-kv"><span>تعداد اقلام</span><b>${esc(fmt(qtyTotal))} عدد</b></div>` : ''}
            ${bo.show_weight ? `<div class="rh-cert-kv"><span>وزن بسته</span><b>${esc(weightTxt)}</b></div>` : ''}
            ${bo.show_payment_status ? `<div class="rh-cert-kv"><span>وضعیت پرداخت</span><b>${esc(payTxt)}</b></div>` : ''}
          </div>`;
        }
        if (b.id === 'items_summary') {
          const lim = Math.max(1, Number(bo.max_items) || 4);
          const rows = items.slice(0, lim).map(it =>
            `<div class="rh-cert-item-row"><span>${esc(it.n || it.name || 'کالا')}</span><b>×${esc(fmt(it.q || it.qty || 1))}</b></div>`
          ).join('');
          const more = items.length > lim ? `<div style="font-size:10.5px;color:${muted}">و ${esc(fmt(items.length - lim))} قلم دیگر…</div>` : '';
          return `<div class="rh-cert-items" data-print-block="items_summary">
            <h5>محتویات مرسوله</h5>
            ${rows || '<div class="rh-cert-item-row"><span>کالای سفارش</span><b>×۱</b></div>'}
            ${more}
          </div>`;
        }
        if (b.id === 'codes') {
          const qrUrl = bo.qr_target === 'custom' && texts.custom_qr_url
            ? texts.custom_qr_url
            : (bo.qr_target === 'post_ir'
              ? `https://tracking.post.ir/?id=${encodeURIComponent(toEnDigits(code))}`
              : (order.customerTrackingUrl || (env.trackingPageUrl ? `${env.trackingPageUrl}${env.trackingPageUrl.includes('?') ? '&' : '?'}code=${encodeURIComponent(toEnDigits(code))}` : `https://tracking.post.ir/?id=${encodeURIComponent(toEnDigits(code))}`)));
          const bcSvg = bo.show_barcode ? renderCodesHelper('barcode', toEnDigits(code), { height: Number(bo.barcode_height) || 44, showText: false }) : '';
          const qrSvg = bo.show_qr ? renderCodesHelper('qr', qrUrl, { size: Number(bo.qr_size) || 96 }) : '';
          if (!bcSvg && !qrSvg) return '';
          return `<div class="rh-cert-codes" data-print-block="codes">
            ${bcSvg ? `<div class="rh-cert-bc">${bcSvg}<small style="font-size:10px;color:#475569;direction:ltr">${esc(toEnDigits(code))}</small></div>` : ''}
            ${qrSvg ? `<div class="rh-cert-qr">${qrSvg}<small>اسکن برای پیگیری</small></div>` : ''}
          </div>`;
        }
        if (b.id === 'stamp') {
          const hasSeal = !!(bo.show_seal_text && texts.seal_text);
          const hasImg = !!(bo.show_stamp_img && shared.stamp_url);
          if (!hasSeal && !hasImg) return '';
          return `<div class="rh-cert-stamp-row" data-print-block="stamp">
            ${hasSeal ? `<span class="rh-cert-seal">${esc(texts.seal_text)}</span>` : ''}
            ${hasImg ? `<img class="rh-cert-stamp-img" src="${esc(shared.stamp_url)}" alt="">` : ''}
          </div>`;
        }
        if (b.id === 'footer') {
          const contacts = [];
          if (bo.show_phone && shared.phone) contacts.push(`📞 ${fmt(shared.phone)}`);
          if (bo.show_instagram && shared.instagram) contacts.push(`@${shared.instagram.replace(/^@/, '')}`);
          if (bo.show_website && shared.website) contacts.push(shared.website.replace(/^https?:\/\//, ''));
          return `<div class="rh-cert-foot" data-print-block="footer">
            ${bo.show_thank_you && texts.thank_you ? `<div class="rh-cert-thanks">${esc(texts.thank_you)}</div>` : ''}
            ${texts.footer_note ? `<div style="font-size:11px;color:${muted}">${esc(texts.footer_note)}</div>` : ''}
            ${contacts.length ? `<div class="rh-cert-contacts">${contacts.map(c => `<span>${esc(c)}</span>`).join(' · ')}</div>` : ''}
          </div>`;
        }
        return '';
      });

      return `<div class="rh-cert-sheet" data-aspect="${esc(paper.aspect || 'square')}">${stripeBar}${parts.join('')}</div>`;
    });

    return { css, bodyHtml: sheets.join(''), pageCss: '@page{size:auto;margin:8mm;}', meta: { widthMm: dim.w, heightMm: dim.h, label: dim.label } };
  }

  /* ==================== Unified Render & Document Builder ==================== */
  function render(docType, ordersList, config, opts) {
    if (docType === 'thermal') return renderThermal(ordersList, config, opts);
    if (docType === 'label') return renderLabel(ordersList, config, opts);
    if (docType === 'certificate') return renderCertificate(ordersList, config, opts);
    return renderInvoice(ordersList, config, opts);
  }

  function buildPrintDocument(docType, ordersList, config, opts) {
    const o = opts || {};
    const env = o.env || global.RASADKHANEH || {};
    const fontUrl = o.fontUrl || env.fontUrl || '';
    const titrFontUrl = o.titrFontUrl || env.titrFontUrl || (fontUrl ? fontUrl.replace(/Vazirmatn-Variable\.woff2(?:\?.*)?$/i, 'BTitrBold.woff2') : '');
    const shared = resolveShared(config, env);
    const rendered = render(docType, ordersList, config, opts);

    const titles = {
      thermal: 'چاپ فیش حرارتی',
      label: 'چاپ برچسب پستی',
      invoice: 'چاپ فاکتور فروش',
      certificate: 'گواهی ارسال تصویری',
    };
    const title = `${titles[docType] || 'چاپ'} — ${shared.store_name}`;

    return `<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
  <meta charset="UTF-8">
  <title>${esc(title)}</title>
  <style>
    ${fontUrl ? `@font-face { font-family: 'Vazirmatn'; src: url('${esc(fontUrl)}') format('woff2-variations'), url('${esc(fontUrl)}') format('woff2'); font-weight: 100 900; font-display: block; }` : ''}
    ${titrFontUrl ? `@font-face { font-family: 'RHTitr'; src: url('${esc(titrFontUrl)}') format('woff2'); font-weight: 100 900; font-style: normal; font-display: block; }` : ''}
    ${rendered.pageCss || ''}
    * { box-sizing: border-box; font-family: 'Vazirmatn', Tahoma, Arial, sans-serif; }
    html, body { margin: 0; padding: 0; background: #fff; color: #111; }
    ${rendered.css || ''}
  </style>
</head>
<body>${rendered.bodyHtml || ''}</body>
</html>`;
  }

  /* ==================== Hidden-Iframe Print Pipeline ==================== */
  function waitForAssets(doc, timeoutMs) {
    const fontReady = (doc.fonts && doc.fonts.ready) ? doc.fonts.ready.catch(() => {}) : Promise.resolve();
    const imgs = Array.from(doc.querySelectorAll('img'));
    const imgPromises = imgs.map(img => {
      if (img.complete) return Promise.resolve();
      return new Promise(resolve => {
        img.addEventListener('load', resolve, { once: true });
        img.addEventListener('error', resolve, { once: true });
      });
    });
    const all = Promise.all([fontReady].concat(imgPromises));
    const guard = new Promise(resolve => setTimeout(resolve, timeoutMs || 2500));
    return Promise.race([all, guard]);
  }

  function fireMarkPrinted(ordersList, docType, config) {
    const env = global.RASADKHANEH;
    if (!env || !env.ajaxUrl || !env.nonce) return;
    if (config && !config.auto_mark_printed) return;
    const ids = (ordersList || []).map(o => Number(o && o.id)).filter(n => n > 0);
    if (!ids.length) return;

    const body = new URLSearchParams();
    body.append('action', 'rasadkhaneh_mark_printed');
    body.append('nonce', env.nonce);
    body.append('doc_type', docType);
    ids.forEach(id => body.append('ids[]', String(id)));

    fetch(env.ajaxUrl, { method: 'POST', credentials: 'same-origin', body })
      .then(r => r.ok ? r.json() : null)
      .then(res => {
        if (res && res.success && typeof global.dispatchEvent === 'function') {
          global.dispatchEvent(new CustomEvent('rasadkhaneh:orders-printed', { detail: { docType, ids, updated: res.data && res.data.updated } }));
        }
      })
      .catch(() => {});
  }

  async function printOrders(ordersList, docType, config, opts) {
    const list = Array.isArray(ordersList) ? ordersList : (ordersList ? [ordersList] : []);
    if (!list.length) return { ok: false, reason: 'empty' };

    const activeCfg = config || (global.RASADKHANEH && global.RASADKHANEH.printConfig && global.RASADKHANEH.printConfig.settings) || {};
    const html = buildPrintDocument(docType, list, activeCfg, opts);

    try {
      const oldFrame = document.getElementById('rhPrintHiddenFrame');
      if (oldFrame) oldFrame.remove();

      const iframe = document.createElement('iframe');
      iframe.id = 'rhPrintHiddenFrame';
      iframe.setAttribute('aria-hidden', 'true');
      iframe.style.cssText = 'position:fixed;right:-9999px;bottom:-9999px;width:1px;height:1px;border:0;opacity:0;pointer-events:none;';
      document.body.appendChild(iframe);

      const frameDoc = iframe.contentDocument || (iframe.contentWindow && iframe.contentWindow.document);
      if (!frameDoc) throw new Error('iframe_unavailable');

      frameDoc.open();
      frameDoc.write(html);
      frameDoc.close();

      await waitForAssets(frameDoc, 2500);

      const win = iframe.contentWindow;
      const cleanup = () => { setTimeout(() => { if (iframe.parentNode) iframe.remove(); }, 800); };
      if (win && 'onafterprint' in win) {
        win.addEventListener('afterprint', cleanup, { once: true });
      }
      setTimeout(cleanup, 60000);

      win.focus();
      win.print();

      if (!opts || opts.markPrinted !== false) {
        fireMarkPrinted(list, docType, activeCfg);
      }
      return { ok: true, method: 'iframe' };
    } catch (err) {
      // Fallback to popup window if iframe print fails in restricted browsers
      const win = global.open('', '_blank', 'width=920,height=760');
      if (!win) return { ok: false, reason: 'popup_blocked' };
      win.document.open();
      win.document.write(html + '<script>window.addEventListener("load",function(){setTimeout(function(){window.print();},300);});<\/script>');
      win.document.close();
      if (!opts || opts.markPrinted !== false) {
        fireMarkPrinted(list, docType, activeCfg);
      }
      return { ok: true, method: 'popup' };
    }
  }

  global.RasadkhanehPrintEngine = {
    esc,
    toFaDigits,
    toEnDigits,
    fmtDigits,
    fmtMoney,
    fmtPostcode,
    numberToPersianWords,
    getSampleOrder,
    resolveShared,
    renderThermal,
    renderLabel,
    renderInvoice,
    render,
    buildPrintDocument,
    printOrders,
  };
})(window);
