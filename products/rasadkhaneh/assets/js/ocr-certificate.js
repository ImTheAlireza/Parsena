/* Rasadkhaneh Free In-Browser Postal OCR & Visual Dispatch Certificate Generator */
(function (global) {
  'use strict';

  const TESSERACT_CDN = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
  const ZXING_CDN = 'https://cdn.jsdelivr.net/npm/@zxing/library@0.21.3/umd/index.min.js';

  function playScanBeep() {
    try {
      const AC = global.AudioContext || global.webkitAudioContext;
      if (!AC) return;
      const ctx = new AC();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.value = 1180;
      gain.gain.setValueAtTime(0.08, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.12);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.13);
    } catch (_) {}
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  }

  function toEnDigits(s) {
    return String(s == null ? '' : s)
      .replace(/[۰-۹]/g, d => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d)))
      .replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)));
  }

  function toFaDigits(s) {
    return String(s == null ? '' : s).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[Number(d)]);
  }

  function showToast(msg, isError) {
    const box = document.getElementById('toast');
    const el = document.getElementById('toastMsg');
    if (el) el.textContent = msg;
    if (box) {
      box.classList.toggle('is-error', !!isError);
      box.classList.add('show');
      clearTimeout(showToast._t);
      showToast._t = setTimeout(() => box.classList.remove('show'), isError ? 4000 : 2800);
    }
  }

  function maskPhone(phone) {
    const clean = toEnDigits(phone).replace(/[^\d+]/g, '');
    if (clean.length < 7) return phone || '';
    return clean.slice(0, 4) + '***' + clean.slice(-4);
  }

  /* ============================================================================
   * PART 1: FREE IN-BROWSER POSTAL RECEIPT OCR (BarcodeDetector + Tesseract.js)
   * ============================================================================ */
  let tesseractPromise = null;
  function loadTesseract() {
    if (global.Tesseract) return Promise.resolve(global.Tesseract);
    if (tesseractPromise) return tesseractPromise;
    tesseractPromise = new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = TESSERACT_CDN;
      s.async = true;
      s.onload = () => (global.Tesseract ? resolve(global.Tesseract) : reject(new Error('موتور OCR بارگذاری نشد.')));
      s.onerror = () => {
        tesseractPromise = null;
        reject(new Error('عدم دسترسی به CDN موتور OCR (اینترنت را بررسی کنید).'));
      };
      document.head.appendChild(s);
    });
    return tesseractPromise;
  }

  let zxingPromise = null;
  function loadZXing() {
    if (global.ZXing) return Promise.resolve(global.ZXing);
    if (zxingPromise) return zxingPromise;
    zxingPromise = new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = ZXING_CDN;
      s.async = true;
      s.onload = () => (global.ZXing ? resolve(global.ZXing) : reject(new Error('موتور اسکن بارکد بارگذاری نشد.')));
      s.onerror = () => {
        zxingPromise = null;
        reject(new Error('عدم دسترسی به کتابخانه اسکن بارکد.'));
      };
      document.head.appendChild(s);
    });
    return zxingPromise;
  }

  async function decodeBarcodeWithZXing(canvas) {
    try {
      const ZXing = await loadZXing();
      const hints = new Map();
      if (ZXing.DecodeHintType) {
        hints.set(ZXing.DecodeHintType.TRY_HARDER, true);
        if (ZXing.BarcodeFormat) {
          hints.set(ZXing.DecodeHintType.POSSIBLE_FORMATS, [
            ZXing.BarcodeFormat.CODE_128,
            ZXing.BarcodeFormat.CODE_39,
            ZXing.BarcodeFormat.ITF,
            ZXing.BarcodeFormat.EAN_13,
            ZXing.BarcodeFormat.CODABAR,
            ZXing.BarcodeFormat.QR_CODE,
          ]);
        }
      }
      const reader = new ZXing.BrowserMultiFormatReader(hints);
      const dataUrl = canvas.toDataURL('image/png');
      const img = await new Promise((resolve, reject) => {
        const el = new Image();
        el.onload = () => resolve(el);
        el.onerror = reject;
        el.src = dataUrl;
      });
      const result = await reader.decodeFromImageElement(img);
      const text = result && (typeof result.getText === 'function' ? result.getText() : result.text);
      return text ? [{ rawValue: String(text) }] : [];
    } catch (_) {
      return [];
    }
  }

  function extractTrackingCandidates(rawText, barcodeHits) {
    const list = [];
    const seen = new Set();
    const push = (code, score, reason) => {
      const clean = String(code || '').replace(/[^A-Za-z0-9]/g, '').toUpperCase();
      if (clean.length < 8 || seen.has(clean)) return;
      seen.add(clean);
      list.push({ code: clean, score, reason });
    };

    // 1. Native barcode detector results (highest confidence)
    (barcodeHits || []).forEach(hit => {
      const val = toEnDigits(hit.rawValue || '').trim();
      const digitsOnly = val.replace(/\D/g, '');
      if (digitsOnly.length >= 20 && digitsOnly.length <= 26) {
        push(digitsOnly, 100, 'بارکد خوانده‌شده (پست ایران)');
      } else if (val.length >= 8 && val.length <= 32) {
        push(val, 92, 'بارکد خوانده‌شده');
      }
    });

    // 2. OCR text normalization
    const norm = toEnDigits(rawText || '')
      .replace(/[Oo]/g, m => m) // handled selectively below
      .replace(/[|]/g, '1');

    // Find digit-heavy sequences (allowing spaces/hyphens inside)
    const digitChunks = norm.match(/(?:[0-9IlOo][\s\-]?){10,28}/g) || [];
    digitChunks.forEach(chunk => {
      const fixed = chunk
        .replace(/[Oo]/g, '0')
        .replace(/[Il]/g, '1')
        .replace(/[\s\-]/g, '');
      if (!/^\d+$/.test(fixed)) return;
      if (fixed.length === 24) {
        push(fixed, 96, 'کد ۲۴ رقمی پست ایران');
      } else if (fixed.length >= 20 && fixed.length <= 25) {
        push(fixed, 90, `کد ${toFaDigits(fixed.length)} رقمی پست`);
      } else if (fixed.length >= 12 && fixed.length <= 19) {
        push(fixed, 75, `کد ${toFaDigits(fixed.length)} رقمی مرسوله`);
      } else if (fixed.length === 10) {
        push(fixed, 45, 'کد ۱۰ رقمی (احتمالاً کد پستی یا تیپاکس)');
      }
    });

    // Alphanumeric courier codes (Tipax / Chapar / etc.)
    const alphaChunks = norm.match(/\b[A-Z]{2,4}[\-\s]?[0-9]{6,16}\b/gi) || [];
    alphaChunks.forEach(c => push(c, 78, 'کد حروفی-عددی تیپاکس/چاپار'));

    list.sort((a, b) => b.score - a.score);
    return list;
  }

  function guessCarrierFromText(rawText, topCode) {
    const t = String(rawText || '').toLowerCase();
    if (/تیپاکس|tipax/.test(t)) return 'تیپاکس';
    if (/چاپار|chapar/.test(t)) return 'چاپار';
    if (/سفارشی|sefareshi/.test(t)) return 'پست سفارشی';
    if (/پیشتاز|pishtaz|post/.test(t)) return 'پست پیشتاز';
    if (topCode && /^\d{20,25}$/.test(topCode)) return 'پست پیشتاز';
    return 'پست پیشتاز';
  }

  const ocrState = {
    img: null,
    rotation: 0,
    enhance: true,
    busy: false,
    onApply: null,
    orderLabel: '',
  };

  function ensureOcrModal() {
    let modal = document.getElementById('rhOcrModal');
    if (modal) return modal;

    const root = document.querySelector('.rasadkhaneh-root') || document.body;
    const wrap = document.createElement('div');
    wrap.innerHTML = `
      <div class="rh-tool-modal" id="rhOcrModal" hidden role="dialog" aria-modal="true" aria-labelledby="rhOcrTitle">
        <div class="rh-tool-backdrop" data-close-ocr></div>
        <div class="rh-tool-dialog rh-ocr-dialog">
          <div class="rh-tool-head">
            <div>
              <h3 id="rhOcrTitle">اسکنر بارکد و OCR قبض پستی</h3>
              <p id="rhOcrSub">عکس قبض را آپلود/Paste کنید یا مستقیماً با بارکدخوان USB اسکن نمایید</p>
            </div>
            <button type="button" class="rh-tool-close" data-close-ocr aria-label="بستن">✕</button>
          </div>
          <div class="rh-tool-body">
            <div class="rh-ocr-drop" id="rhOcrDrop">
              <input type="file" id="rhOcrFileInput" accept="image/*" hidden>
              <div class="rh-ocr-drop-empty" id="rhOcrDropEmpty">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 012-2h2M17 3h2a2 2 0 012 2v2M21 17v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2"/><path d="M7 8v8M10 8v8M13 8v8M17 8v8"/></svg>
                <b>تصویر قبض یا بارکد را اینجا رها کنید، Ctrl+V بزنید یا با بارکدخوان اسکن کنید</b>
                <span>تشخیص خودکار بارکد (Code128 / QR) و استخراج متن رایگان درون مرورگر</span>
                <div class="rh-ocr-drop-btns">
                  <button type="button" class="btn primary" id="rhOcrPickBtn">انتخاب تصویر قبض / بارکد</button>
                </div>
              </div>
              <div class="rh-ocr-preview-wrap" id="rhOcrPreviewWrap" hidden>
                <canvas id="rhOcrCanvas"></canvas>
                <div class="rh-ocr-img-tools">
                  <button type="button" class="btn" id="rhOcrRotBtn" title="چرخش ۹۰ درجه">↻ چرخش</button>
                  <label class="rh-ocr-chk"><input type="checkbox" id="rhOcrEnhanceChk" checked> <span>تقویت خوانایی قبض</span></label>
                  <button type="button" class="btn" id="rhOcrRescanBtn">اسکن مجدد</button>
                  <button type="button" class="btn" id="rhOcrChangeBtn">تصویر دیگر</button>
                </div>
              </div>
            </div>

            <div class="rh-ocr-progress" id="rhOcrProgress" hidden>
              <div class="rh-ocr-prog-top">
                <span id="rhOcrStatusTxt">در حال پردازش تصویر…</span>
                <b class="num" id="rhOcrPctTxt">۰٪</b>
              </div>
              <div class="rh-ocr-bar"><i id="rhOcrBarFill" style="width:0%"></i></div>
            </div>

            <div class="rh-ocr-result" id="rhOcrResult">
              <div class="rh-ocr-cands" id="rhOcrCands" hidden>
                <span class="rh-ocr-cands-lbl">کدهای تشخیص‌داده‌شده (برای انتخاب کلیک کنید):</span>
                <div class="rh-ocr-chips" id="rhOcrChips"></div>
              </div>
              <div class="rh-ocr-form-grid">
                <div class="rh-ocr-field">
                  <label for="rhOcrCodeInput">کد رهگیری استخراج‌شده</label>
                  <input type="text" id="rhOcrCodeInput" class="rh-ctl-input num" dir="ltr" style="text-align:right" placeholder="مثلاً 248590123456789012345678">
                </div>
                <div class="rh-ocr-field">
                  <label for="rhOcrCarrierSelect">شرکت حمل</label>
                  <select id="rhOcrCarrierSelect" class="rh-ctl-input">
                    <option value="پست پیشتاز">پست پیشتاز</option>
                    <option value="پست سفارشی">پست سفارشی</option>
                    <option value="تیپاکس">تیپاکس</option>
                    <option value="چاپار">چاپار</option>
                    <option value="پیک موتوری">پیک موتوری</option>
                    <option value="سایر">سایر</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
          <div class="rh-tool-foot">
            <button type="button" class="btn" data-close-ocr>انصراف</button>
            <button type="button" class="btn primary" id="rhOcrApplyBtn">تأیید و درج کد رهگیری</button>
          </div>
        </div>
      </div>
    `;
    modal = wrap.firstElementChild;
    root.appendChild(modal);

    // Bind events
    modal.addEventListener('click', e => {
      if (e.target.closest('[data-close-ocr]')) closeOcrModal();
    });

    const fileInp = modal.querySelector('#rhOcrFileInput');
    modal.querySelector('#rhOcrPickBtn')?.addEventListener('click', () => fileInp?.click());
    modal.querySelector('#rhOcrChangeBtn')?.addEventListener('click', () => fileInp?.click());

    const handleFile = file => {
      if (!file || !file.type.startsWith('image/')) {
        showToast('لطفاً یک فایل تصویری معتبر انتخاب کنید.', true);
        return;
      }
      const reader = new FileReader();
      reader.onload = ev => {
        const img = new Image();
        img.onload = () => {
          ocrState.img = img;
          ocrState.rotation = 0;
          renderOcrCanvas();
          runOcrScan();
        };
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    };

    fileInp?.addEventListener('change', e => { if (e.target.files?.[0]) handleFile(e.target.files[0]); e.target.value = ''; });

    const drop = modal.querySelector('#rhOcrDrop');
    if (drop) {
      ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('is-drag'); }));
      ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('is-drag'); }));
      drop.addEventListener('drop', e => {
        const f = e.dataTransfer?.files?.[0];
        if (f) handleFile(f);
      });
    }

    document.addEventListener('paste', e => {
      if (modal.hidden) return;
      const items = e.clipboardData?.items || [];
      for (const it of items) {
        if (it.type && it.type.startsWith('image/')) {
          const f = it.getAsFile();
          if (f) { e.preventDefault(); handleFile(f); break; }
        }
      }
    });

    modal.querySelector('#rhOcrRotBtn')?.addEventListener('click', () => {
      if (!ocrState.img) return;
      ocrState.rotation = (ocrState.rotation + 90) % 360;
      renderOcrCanvas();
    });

    modal.querySelector('#rhOcrEnhanceChk')?.addEventListener('change', e => {
      ocrState.enhance = !!e.target.checked;
      if (ocrState.img) renderOcrCanvas();
    });

    modal.querySelector('#rhOcrRescanBtn')?.addEventListener('click', () => {
      if (ocrState.img) runOcrScan();
    });

    modal.querySelector('#rhOcrChips')?.addEventListener('click', e => {
      const chip = e.target.closest('[data-ocr-pick]');
      if (!chip) return;
      const inp = modal.querySelector('#rhOcrCodeInput');
      if (inp) inp.value = chip.dataset.ocrPick || '';
      modal.querySelectorAll('.rh-ocr-chip').forEach(c => c.classList.toggle('is-active', c === chip));
    });

    modal.querySelector('#rhOcrApplyBtn')?.addEventListener('click', () => {
      const code = toEnDigits(modal.querySelector('#rhOcrCodeInput')?.value || '').trim();
      const carrier = modal.querySelector('#rhOcrCarrierSelect')?.value || 'پست پیشتاز';
      if (!code) {
        showToast('ابتدا کد رهگیری را اسکن یا وارد کنید.', true);
        return;
      }
      const cb = ocrState.onApply;
      closeOcrModal();
      if (typeof cb === 'function') cb({ code, carrier });
    });

    return modal;
  }

  function renderOcrCanvas() {
    const modal = document.getElementById('rhOcrModal');
    const canvas = modal?.querySelector('#rhOcrCanvas');
    const emptyEl = modal?.querySelector('#rhOcrDropEmpty');
    const prevWrap = modal?.querySelector('#rhOcrPreviewWrap');
    if (!canvas || !ocrState.img) return;

    if (emptyEl) emptyEl.hidden = true;
    if (prevWrap) prevWrap.hidden = false;

    const img = ocrState.img;
    const maxDim = 1500;
    const scale = Math.min(1, maxDim / Math.max(img.width, img.height));
    const sw = Math.round(img.width * scale);
    const sh = Math.round(img.height * scale);
    const rot = ocrState.rotation % 360;
    const swapped = rot === 90 || rot === 270;

    canvas.width = swapped ? sh : sw;
    canvas.height = swapped ? sw : sh;

    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.save();
    ctx.translate(canvas.width / 2, canvas.height / 2);
    ctx.rotate((rot * Math.PI) / 180);
    ctx.drawImage(img, -sw / 2, -sh / 2, sw, sh);
    ctx.restore();

    if (ocrState.enhance) {
      const idata = ctx.getImageData(0, 0, canvas.width, canvas.height);
      const d = idata.data;
      const contrast = 1.45;
      const intercept = 128 * (1 - contrast);
      for (let i = 0; i < d.length; i += 4) {
        const gray = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
        const v = Math.max(0, Math.min(255, gray * contrast + intercept));
        d[i] = d[i + 1] = d[i + 2] = v;
      }
      ctx.putImageData(idata, 0, 0);
    }
  }

  function setOcrProgress(visible, text, pct) {
    const modal = document.getElementById('rhOcrModal');
    const box = modal?.querySelector('#rhOcrProgress');
    if (!box) return;
    box.hidden = !visible;
    const st = modal.querySelector('#rhOcrStatusTxt');
    const pc = modal.querySelector('#rhOcrPctTxt');
    const fill = modal.querySelector('#rhOcrBarFill');
    if (st && text) st.textContent = text;
    if (pc && pct !== undefined) pc.textContent = toFaDigits(Math.round(pct)) + '٪';
    if (fill && pct !== undefined) fill.style.width = Math.max(0, Math.min(100, pct)) + '%';
  }

  async function runOcrScan() {
    if (ocrState.busy) return;
    const modal = document.getElementById('rhOcrModal');
    const canvas = modal?.querySelector('#rhOcrCanvas');
    if (!canvas) return;
    ocrState.busy = true;
    setOcrProgress(true, 'بررسی بارکد خطی / QR روی تصویر…', 15);

    const barcodeHits = [];
    try {
      if ('BarcodeDetector' in global) {
        const detector = new global.BarcodeDetector({
          formats: ['code_128', 'code_39', 'ean_13', 'itf', 'qr_code', 'codabar'],
        });
        const detected = await detector.detect(canvas);
        if (Array.isArray(detected) && detected.length) {
          barcodeHits.push(...detected);
        }
      }
    } catch (_) { /* fallback to Tesseract */ }

    // Fallback 1D/2D barcode decoder (ZXing) for desktop browsers without native BarcodeDetector
    if (!barcodeHits.length) {
      setOcrProgress(true, 'در حال اسکن خطوط بارکد (Code128 / QR)…', 24);
      const zxHits = await decodeBarcodeWithZXing(canvas);
      if (zxHits.length) barcodeHits.push(...zxHits);
    }

    let rawText = '';
    const quickCands = extractTrackingCandidates('', barcodeHits);
    if (quickCands.length && quickCands[0].score >= 90) {
      playScanBeep();
      setOcrProgress(true, 'بارکد با موفقیت اسکن شد ✓', 100);
      renderOcrCandidates(quickCands, '');
      setTimeout(() => setOcrProgress(false), 700);
      ocrState.busy = false;
      return;
    }

    try {
      setOcrProgress(true, 'در حال بارگذاری موتور OCR رایگان…', 30);
      const Tesseract = await loadTesseract();
      setOcrProgress(true, 'در حال خواندن اعداد و متن قبض…', 45);
      const res = await Tesseract.recognize(canvas, 'eng', {
        logger: m => {
          if (m && m.status === 'recognizing text' && typeof m.progress === 'number') {
            setOcrProgress(true, 'در حال استخراج کد رهگیری از تصویر…', 45 + m.progress * 50);
          }
        },
      });
      rawText = (res && res.data && res.data.text) || '';
      const cands = extractTrackingCandidates(rawText, barcodeHits);
      renderOcrCandidates(cands, rawText);
      setOcrProgress(true, cands.length ? 'استخراج با موفقیت انجام شد ✓' : 'کد مشخصی یافت نشد؛ می‌توانید تصویر را بچرخانید یا دستی وارد کنید.', 100);
      setTimeout(() => setOcrProgress(false), 900);
    } catch (err) {
      setOcrProgress(false);
      showToast(err.message || 'خطا در اجرای OCR درون مرورگر', true);
    } finally {
      ocrState.busy = false;
    }
  }

  function renderOcrCandidates(cands, rawText) {
    const modal = document.getElementById('rhOcrModal');
    if (!modal) return;
    const candsWrap = modal.querySelector('#rhOcrCands');
    const chipsHost = modal.querySelector('#rhOcrChips');
    const codeInp = modal.querySelector('#rhOcrCodeInput');
    const carrierSel = modal.querySelector('#rhOcrCarrierSelect');

    if (cands.length) {
      if (codeInp) codeInp.value = cands[0].code;
      if (carrierSel) carrierSel.value = guessCarrierFromText(rawText, cands[0].code);
      if (candsWrap) candsWrap.hidden = false;
      if (chipsHost) {
        chipsHost.innerHTML = cands.slice(0, 6).map((c, idx) => `
          <button type="button" class="rh-ocr-chip${idx === 0 ? ' is-active' : ''}" data-ocr-pick="${esc(c.code)}" title="${esc(c.reason)}">
            <b dir="ltr">${esc(c.code)}</b>
            <span>${esc(c.reason)}</span>
          </button>
        `).join('');
      }
    } else {
      if (candsWrap) candsWrap.hidden = true;
      showToast('کد رهگیری در تصویر پیدا نشد؛ چرخش یا وضوح تصویر را بررسی کنید.', true);
    }
  }

  function openOcrModal(opts = {}) {
    const modal = ensureOcrModal();
    ocrState.onApply = opts.onApply || null;
    ocrState.orderLabel = opts.orderLabel || '';
    ocrState.img = null;
    ocrState.rotation = 0;
    ocrState.enhance = true;

    const sub = modal.querySelector('#rhOcrSub');
    if (sub) {
      sub.textContent = opts.orderLabel
        ? `اسکن قبض پستی برای ${opts.orderLabel} — آپلود، رها کردن یا Paste (Ctrl+V)`
        : 'عکس قبض پست یا تیپاکس را آپلود، رها یا Paste (Ctrl+V) کنید تا بارکد استخراج شود';
    }
    const emptyEl = modal.querySelector('#rhOcrDropEmpty');
    const prevWrap = modal.querySelector('#rhOcrPreviewWrap');
    if (emptyEl) emptyEl.hidden = false;
    if (prevWrap) prevWrap.hidden = true;
    const candsWrap = modal.querySelector('#rhOcrCands');
    if (candsWrap) candsWrap.hidden = true;
    const codeInp = modal.querySelector('#rhOcrCodeInput');
    if (codeInp) codeInp.value = '';
    const enhChk = modal.querySelector('#rhOcrEnhanceChk');
    if (enhChk) enhChk.checked = true;
    setOcrProgress(false);

    modal.hidden = false;
  }

  function closeOcrModal() {
    const modal = document.getElementById('rhOcrModal');
    if (modal) modal.hidden = true;
  }

  // Hardware USB/Bluetooth barcode scanner support (rapid digit burst + Enter)
  (function initHardwareBarcodeScanner() {
    let buf = '';
    let lastTs = 0;
    document.addEventListener('keydown', e => {
      const now = Date.now();
      if (now - lastTs > 80) buf = '';
      lastTs = now;

      if (e.key === 'Enter') {
        const clean = toEnDigits(buf).replace(/[^A-Za-z0-9]/g, '');
        buf = '';
        if (clean.length < 10 || clean.length > 32) return;

        const modal = document.getElementById('rhOcrModal');
        if (modal && !modal.hidden) {
          e.preventDefault();
          const inp = modal.querySelector('#rhOcrCodeInput');
          if (inp) inp.value = clean;
          const sel = modal.querySelector('#rhOcrCarrierSelect');
          if (sel && /^\d{20,25}$/.test(clean)) sel.value = 'پست پیشتاز';
          playScanBeep();
          showToast('بارکد با اسکنر سخت‌افزاری خوانده شد ✓');
          return;
        }

        // Ignore if user is typing in a normal input/textarea outside the modal
        const tag = (e.target && e.target.tagName) || '';
        if (/^(INPUT|TEXTAREA|SELECT)$/.test(tag)) return;

        const drw = document.getElementById('drawer');
        if (drw && drw.classList.contains('open')) {
          const inp = document.getElementById('trkCode');
          if (inp) {
            e.preventDefault();
            inp.value = clean;
            inp.focus();
            playScanBeep();
            showToast('بارکد در فیلد کد رهگیری درج شد ✓');
          }
          return;
        }
        const odSec = document.getElementById('section-order-detail');
        if (odSec && odSec.classList.contains('active')) {
          const inp = document.getElementById('odNewShipCode');
          if (inp) {
            e.preventDefault();
            inp.value = clean;
            inp.focus();
            playScanBeep();
            showToast('بارکد در فرم مرسوله درج شد ✓');
          }
        }
        return;
      }

      if (e.key && e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
        buf += e.key;
      }
    }, true);
  })();

  global.RasadkhanehOCR = {
    openModal: openOcrModal,
    closeModal: closeOcrModal,
    extractTrackingCandidates,
  };

  /* ============================================================================
   * PART 2: HIGH-RES VISUAL DISPATCH CERTIFICATE (CANVAS PNG + CLIPBOARD COPY)
   * ============================================================================ */
  function loadImageSafe(url) {
    return new Promise(resolve => {
      if (!url) return resolve(null);
      const img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = () => resolve(img);
      img.onerror = () => resolve(null);
      img.src = url;
    });
  }

  function svgToImage(svgMarkup) {
    return new Promise(resolve => {
      if (!svgMarkup) return resolve(null);
      const blob = new Blob([svgMarkup], { type: 'image/svg+xml;charset=utf-8' });
      const url = URL.createObjectURL(blob);
      const img = new Image();
      img.onload = () => { URL.revokeObjectURL(url); resolve(img); };
      img.onerror = () => { URL.revokeObjectURL(url); resolve(null); };
      img.src = url;
    });
  }

  function drawRoundRect(ctx, x, y, w, h, r) {
    const rad = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + rad, y);
    ctx.arcTo(x + w, y, x + w, y + h, rad);
    ctx.arcTo(x + w, y + h, x, y + h, rad);
    ctx.arcTo(x, y + h, x, y, rad);
    ctx.arcTo(x, y, x + w, y, rad);
    ctx.closePath();
  }

  function wrapRtlText(ctx, text, maxWidth) {
    const words = String(text || '').split(/\s+/);
    const lines = [];
    let cur = '';
    words.forEach(w => {
      const test = cur ? cur + ' ' + w : w;
      if (ctx.measureText(test).width > maxWidth && cur) {
        lines.push(cur);
        cur = w;
      } else {
        cur = test;
      }
    });
    if (cur) lines.push(cur);
    return lines;
  }

  function getResolvedPrintSettings(overrideSettings) {
    if (overrideSettings && overrideSettings.certificate) return overrideSettings;
    const env = global.RASADKHANEH || {};
    if (env.printConfig && env.printConfig.settings && env.printConfig.settings.certificate) {
      return env.printConfig.settings;
    }
    if (global.RasadkhanehPrintStudio && global.RasadkhanehPrintStudio.state && global.RasadkhanehPrintStudio.state.settings) {
      return global.RasadkhanehPrintStudio.state.settings;
    }
    return (env.printConfig && env.printConfig.settings) || {};
  }

  async function renderCertificateCanvas(order, overrideSettings) {
    const env = global.RASADKHANEH || {};
    const cfg = getResolvedPrintSettings(overrideSettings);
    const store = env.store || {};
    const eff = (env.printConfig && env.printConfig.effectiveShared) || {};
    const shRaw = cfg.shared || {};
    const shared = {
      store_name: shRaw.store_name || eff.store_name || store.name || env.storeName || env.siteName || 'فروشگاه',
      phone: shRaw.phone || eff.phone || store.phone || env.senderPhone || '',
      instagram: shRaw.instagram != null ? shRaw.instagram : (eff.instagram || ''),
      website: shRaw.website || eff.website || String(env.siteUrl || '').replace(/^https?:\/\//i, '').replace(/\/$/, ''),
      logo_url: shRaw.logo_url || eff.logo_url || env.storeLogo || '',
      stamp_url: shRaw.stamp_url || eff.stamp_url || '',
    };

    const cert = cfg.certificate || {};
    const paper = Object.assign({ aspect: 'square', padding_px: 32, radius_px: 24 }, cert.paper || {});
    const style = Object.assign({
      theme: 'light',
      accent_color: '#e11d48',
      bg_color: '#ffffff',
      surface_color: '#f8fafc',
      text_color: '#0f172a',
      font_scale: 1,
      digits: 'fa',
      border_style: 'subtle',
      logo_height_px: 46,
    }, cert.style || {});
    const texts = Object.assign({
      title: 'گواهی ثبت و ارسال مرسوله',
      subtitle: 'مرسوله شما با موفقیت تحویل شبکه پستی شد',
      badge_text: 'تأیید ارسال',
      seal_text: 'تحویل به پست شد',
      thank_you: 'از خرید و اعتماد شما سپاسگزاریم؛ برای پیگیری لحظه‌ای، کد QR را اسکن کنید.',
      footer_note: '',
      custom_qr_url: '',
    }, cert.texts || {});

    const defaultBlocks = [
      { id: 'header', enabled: 1, opts: { show_logo: 1, show_store_name: 1, show_subtitle: 1, show_verified_badge: 1 } },
      { id: 'tracking_hero', enabled: 1, opts: { show_carrier: 1, show_order_number: 1, show_date: 1 } },
      { id: 'recipient', enabled: 1, opts: { show_name: 1, show_phone: 1, mask_phone: 1, show_city: 1, show_postcode: 0, show_address: 0 } },
      { id: 'shipment_meta', enabled: 1, opts: { show_weight: 1, show_items_count: 1, show_payment_status: 1 } },
      { id: 'items_summary', enabled: 0, opts: { max_items: 4 } },
      { id: 'codes', enabled: 1, opts: { show_barcode: 1, show_qr: 1, qr_target: 'tracking', barcode_height: 44, qr_size: 96 } },
      { id: 'stamp', enabled: 1, opts: { show_stamp_img: 1, show_seal_text: 1 } },
      { id: 'footer', enabled: 1, opts: { show_thank_you: 1, show_phone: 1, show_instagram: 1, show_website: 1 } },
    ];
    const blocks = (Array.isArray(cert.blocks) && cert.blocks.length) ? cert.blocks : defaultBlocks;

    const dims = {
      square:    { w: 1080, h: 1080 },
      landscape: { w: 1200, h: 780 },
      portrait:  { w: 1080, h: 1350 },
      story:     { w: 1080, h: 1920 },
    };
    const dim = dims[paper.aspect] || dims.square;
    const W = dim.w;
    const minH = dim.h;

    const fontFam = 'Vazirmatn, Tahoma, Arial, sans-serif';
    const sc = (Number(style.font_scale) || 1) * (W / 540);
    const pad = Math.round(Math.max(16, Math.min(60, Number(paper.padding_px ?? 32))) * (W / 540));
    const rad = Math.round(Math.max(0, Math.min(40, Number(paper.radius_px ?? 24))) * (W / 540));
    const accent = style.accent_color || '#e11d48';
    const bg = style.bg_color || '#ffffff';
    const surf = style.surface_color || '#f8fafc';
    const ink = style.text_color || '#0f172a';
    const isDark = style.theme === 'dark' || style.theme === 'gradient';
    const muted = isDark ? 'rgba(248,250,252,0.70)' : '#64748b';
    const borderCol = isDark ? 'rgba(255,255,255,0.14)' : 'rgba(15,23,42,0.10)';
    const fmt = v => (style.digits === 'en' ? toEnDigits(v) : toFaDigits(v));

    // Order values
    const realCode = extractOrderTrackingCode(order);
    const codeRaw = realCode || '248590123456789012345678';
    const carrier = order.trackingCarrier || (order.shipments && order.shipments[0] && order.shipments[0].carrier) || 'پست پیشتاز';
    const ordNum = fmt(order.orderNumber || order.id || '4821');
    const dateStr = fmt(order.date || order.createdAt || '');
    const custName = order.name || order.customer || 'مشتری گرامی';
    const custPhone = order.phone || '';
    const city = order.city || (order.shipping && order.shipping.city) || (order.billing && order.billing.city) || order.state || (order.shipping && order.shipping.stateName) || '—';
    const postcode = order.postcode || '';
    const addr = order.addr || '';
    const items = Array.isArray(order.items) ? order.items : [];
    const qtyTotal = order.qty || items.reduce((s, it) => s + (Number(it.q || it.qty) || 1), 0) || 1;
    const weightTxt = order.weightG ? fmt(order.weightG) + ' گرم' : (order.weight ? fmt(order.weight) + ' گرم' : (order.totalWeight ? fmt(order.totalWeight) + ' ' + (order.weightUnit || 'کیلوگرم') : 'ثبت‌شده در پست'));
    const payTxt = order.isPaid === false ? 'پس‌کرایه / پرداخت در محل' : 'تسویه‌شده';

    // Preload images (logo, stamp, barcode, qr)
    const codesBlk = blocks.find(b => b.id === 'codes' && b.enabled);
    const codesOpts = (codesBlk && (codesBlk.opts || codesBlk.options)) || {};
    const qrTarget = codesOpts.qr_target || 'tracking';
    const qrUrl = qrTarget === 'custom' && texts.custom_qr_url
      ? texts.custom_qr_url
      : (qrTarget === 'post_ir'
        ? `https://tracking.post.ir/?id=${encodeURIComponent(toEnDigits(codeRaw))}`
        : (order.customerTrackingUrl || (env.trackingPageUrl ? `${env.trackingPageUrl}${env.trackingPageUrl.includes('?') ? '&' : '?'}code=${encodeURIComponent(toEnDigits(codeRaw))}` : `https://tracking.post.ir/?id=${encodeURIComponent(toEnDigits(codeRaw))}`)));

    const codesApi = global.RasadkhanehPrintCodes;
    const bcSvg = (codesBlk && codesOpts.show_barcode && codesApi)
      ? codesApi.renderBarcodeSVG(toEnDigits(codeRaw), { height: (Number(codesOpts.barcode_height) || 44) * 2, showText: false })
      : '';
    const qrSvg = (codesBlk && codesOpts.show_qr && codesApi)
      ? codesApi.renderQrSVG(qrUrl, { size: (Number(codesOpts.qr_size) || 96) * 2 })
      : '';

    const [logoImg, stampImg, bcImg, qrImg] = await Promise.all([
      loadImageSafe(shared.logo_url),
      loadImageSafe(shared.stamp_url),
      svgToImage(bcSvg),
      svgToImage(qrSvg),
    ]);


    function renderPass(targetCanvas, H, withChrome) {
      const ctx = targetCanvas.getContext('2d');
      ctx.direction = 'rtl';

      if (withChrome) {
        // Background fill
        ctx.save();
        drawRoundRect(ctx, 0, 0, W, H, rad);
        ctx.clip();
        if (style.theme === 'gradient') {
          const grad = ctx.createLinearGradient(0, 0, W, H);
          grad.addColorStop(0, bg);
          grad.addColorStop(0.6, surf);
          grad.addColorStop(1, accent);
          ctx.fillStyle = grad;
        } else {
          ctx.fillStyle = bg;
        }
        ctx.fillRect(0, 0, W, H);

        // Postal stripes border at top
        if (style.border_style === 'postal_stripes') {
          const stripeH = 16;
          for (let x = -40; x < W + 40; x += 88) {
            ctx.fillStyle = '#dc2626';
            ctx.beginPath();
            ctx.moveTo(x, 0); ctx.lineTo(x + 28, 0); ctx.lineTo(x + 14, stripeH); ctx.lineTo(x - 14, stripeH); ctx.closePath(); ctx.fill();
            ctx.fillStyle = '#2563eb';
            ctx.beginPath();
            ctx.moveTo(x + 44, 0); ctx.lineTo(x + 72, 0); ctx.lineTo(x + 58, stripeH); ctx.lineTo(x + 30, stripeH); ctx.closePath(); ctx.fill();
          }
        }
        ctx.restore();

        // Outer border
        if (style.border_style === 'subtle') {
          drawRoundRect(ctx, 2, 2, W - 4, H - 4, rad);
          ctx.strokeStyle = borderCol;
          ctx.lineWidth = 3;
          ctx.stroke();
        } else if (style.border_style === 'double') {
          drawRoundRect(ctx, 8, 8, W - 16, H - 16, rad);
          ctx.strokeStyle = accent;
          ctx.lineWidth = 4;
          ctx.stroke();
          drawRoundRect(ctx, 20, 20, W - 40, H - 40, Math.max(4, rad - 8));
          ctx.strokeStyle = borderCol;
          ctx.lineWidth = 2;
          ctx.stroke();
        }
      }

      const innerW = W - pad * 2;
      let y = pad + (style.border_style === 'postal_stripes' ? 14 : 0);
      const gap = Math.round(12 * sc);

    // Draw enabled blocks in order
    for (const blk of blocks) {
      if (!blk || !blk.enabled) continue;
      const bo = blk.opts || blk.options || {};

      if (blk.id === 'header') {
        const logoH = Math.round((Number(style.logo_height_px) || 46) * (W / 540));
        let textRight = W - pad;
        if (bo.show_logo && logoImg) {
          const logoW = Math.min(Math.round(logoH * (logoImg.width / Math.max(1, logoImg.height))), Math.round(innerW * 0.25));
          ctx.drawImage(logoImg, W - pad - logoW, y, logoW, logoH);
          textRight = W - pad - logoW - 18;
        }
        ctx.textAlign = 'right';
        ctx.textBaseline = 'top';
        ctx.fillStyle = ink;
        ctx.font = `800 ${Math.round(18 * sc)}px ${fontFam}`;
        ctx.fillText(texts.title || 'گواهی ثبت و ارسال مرسوله', textRight, y + 2);

        let subY = y + Math.round(28 * sc);
        if (bo.show_subtitle && texts.subtitle) {
          ctx.fillStyle = muted;
          ctx.font = `500 ${Math.round(11.5 * sc)}px ${fontFam}`;
          ctx.fillText(texts.subtitle, textRight, subY);
          subY += Math.round(18 * sc);
        }
        if (bo.show_store_name && shared.store_name) {
          ctx.fillStyle = ink;
          ctx.font = `700 ${Math.round(12 * sc)}px ${fontFam}`;
          ctx.fillText(shared.store_name, textRight, subY);
          subY += Math.round(18 * sc);
        }

        if (bo.show_verified_badge && texts.badge_text) {
          const badgeTxt = '✓ ' + texts.badge_text;
          ctx.font = `800 ${Math.round(11.5 * sc)}px ${fontFam}`;
          const bw = Math.round(ctx.measureText(badgeTxt).width + 34);
          const bh = Math.round(28 * sc);
          drawRoundRect(ctx, pad, y + 4, bw, bh, bh / 2);
          ctx.fillStyle = accent + '22';
          ctx.fill();
          ctx.strokeStyle = accent + '66';
          ctx.lineWidth = 2;
          ctx.stroke();
          ctx.fillStyle = accent;
          ctx.textAlign = 'center';
          ctx.textBaseline = 'middle';
          ctx.fillText(badgeTxt, pad + bw / 2, y + 4 + bh / 2 + 1);
        }

        y = Math.max(subY, y + logoH + 6) + gap;
      }

      if (blk.id === 'tracking_hero') {
        const boxH = Math.round(98 * sc);
        drawRoundRect(ctx, pad, y, innerW, boxH, 24);
        ctx.fillStyle = surf;
        ctx.fill();
        ctx.strokeStyle = borderCol;
        ctx.lineWidth = 2;
        ctx.stroke();

        // Top meta row
        ctx.textBaseline = 'top';
        ctx.font = `600 ${Math.round(11.5 * sc)}px ${fontFam}`;
        ctx.fillStyle = muted;
        const metaY = y + Math.round(14 * sc);
        if (bo.show_carrier) {
          ctx.textAlign = 'right';
          ctx.fillText(`شرکت حمل: ${carrier}`, W - pad - 22, metaY);
        }
        if (bo.show_order_number) {
          ctx.textAlign = 'center';
          ctx.fillText(`سفارش #${ordNum}`, W / 2, metaY);
        }
        if (bo.show_date && dateStr) {
          ctx.textAlign = 'left';
          ctx.fillText(`تاریخ: ${dateStr}`, pad + 22, metaY);
        }

        // Code box
        const codeBoxY = y + Math.round(40 * sc);
        const codeBoxH = Math.round(44 * sc);
        drawRoundRect(ctx, pad + 18, codeBoxY, innerW - 36, codeBoxH, 16);
        ctx.fillStyle = isDark ? 'rgba(0,0,0,0.28)' : '#ffffff';
        ctx.fill();
        ctx.save();
        ctx.setLineDash([8, 6]);
        ctx.strokeStyle = accent + '88';
        ctx.lineWidth = 2;
        ctx.stroke();
        ctx.restore();

        ctx.fillStyle = accent;
        ctx.font = `900 ${Math.round(20 * sc)}px ${fontFam}`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.direction = 'ltr';
        ctx.fillText(fmt(codeRaw), W / 2, codeBoxY + codeBoxH / 2 + 2);
        ctx.direction = 'rtl';

        y += boxH + gap;
      }

      if (blk.id === 'recipient') {
        const rows = [];
        if (bo.show_name) rows.push(['گیرنده', custName]);
        if (bo.show_phone && custPhone) rows.push(['تلفن تماس', fmt(bo.mask_phone ? maskPhone(custPhone) : custPhone)]);
        if (bo.show_city) rows.push(['شهر مقصد', city]);
        if (bo.show_postcode && postcode) rows.push(['کد پستی', fmt(postcode)]);
        if (bo.show_address && addr) rows.push(['نشانی', addr.slice(0, 68)]);
        if (rows.length) {
          const rowH = Math.round(22 * sc);
          const boxH = Math.round(32 * sc) + rows.length * rowH + 14;
          drawRoundRect(ctx, pad, y, innerW, boxH, 20);
          ctx.fillStyle = surf;
          ctx.fill();
          ctx.strokeStyle = borderCol;
          ctx.lineWidth = 2;
          ctx.stroke();

          ctx.textAlign = 'right';
          ctx.textBaseline = 'top';
          ctx.fillStyle = muted;
          ctx.font = `700 ${Math.round(11 * sc)}px ${fontFam}`;
          ctx.fillText('مشخصات گیرنده و مقصد', W - pad - 20, y + 14);

          let ry = y + Math.round(34 * sc);
          rows.forEach(([k, v]) => {
            ctx.font = `500 ${Math.round(12 * sc)}px ${fontFam}`;
            ctx.fillStyle = muted;
            ctx.textAlign = 'right';
            ctx.fillText(k, W - pad - 20, ry);
            ctx.font = `700 ${Math.round(12 * sc)}px ${fontFam}`;
            ctx.fillStyle = ink;
            ctx.textAlign = 'left';
            ctx.fillText(v, pad + 20, ry);
            ry += rowH;
          });
          y += boxH + gap;
        }
      }

      if (blk.id === 'shipment_meta') {
        const pills = [];
        if (bo.show_items_count) pills.push(['تعداد اقلام', `${fmt(qtyTotal)} عدد`]);
        if (bo.show_weight) pills.push(['وزن بسته', weightTxt]);
        if (bo.show_payment_status) pills.push(['پرداخت', payTxt]);
        if (pills.length) {
          const boxH = Math.round(54 * sc);
          const colW = (innerW - (pills.length - 1) * 14) / pills.length;
          pills.forEach(([k, v], idx) => {
            const bx = W - pad - (idx + 1) * colW - idx * 14;
            drawRoundRect(ctx, bx, y, colW, boxH, 16);
            ctx.fillStyle = surf;
            ctx.fill();
            ctx.strokeStyle = borderCol;
            ctx.lineWidth = 2;
            ctx.stroke();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'top';
            ctx.fillStyle = muted;
            ctx.font = `600 ${Math.round(10.5 * sc)}px ${fontFam}`;
            ctx.fillText(k, bx + colW / 2, y + Math.round(10 * sc));
            ctx.fillStyle = ink;
            ctx.font = `800 ${Math.round(12 * sc)}px ${fontFam}`;
            ctx.fillText(v, bx + colW / 2, y + Math.round(29 * sc));
          });
          y += boxH + gap;
        }
      }

      if (blk.id === 'items_summary') {
        const lim = Math.max(1, Number(bo.max_items) || 4);
        const list = items.length ? items.slice(0, lim) : [{ n: 'کالای سفارش', q: 1 }];
        const rowH = Math.round(20 * sc);
        const boxH = Math.round(30 * sc) + list.length * rowH + 12;
        drawRoundRect(ctx, pad, y, innerW, boxH, 18);
        ctx.fillStyle = surf;
        ctx.fill();
        ctx.strokeStyle = borderCol;
        ctx.lineWidth = 2;
        ctx.stroke();

        ctx.textAlign = 'right';
        ctx.textBaseline = 'top';
        ctx.fillStyle = muted;
        ctx.font = `700 ${Math.round(11 * sc)}px ${fontFam}`;
        ctx.fillText('محتویات مرسوله', W - pad - 20, y + 12);

        let ry = y + Math.round(32 * sc);
        list.forEach(it => {
          ctx.fillStyle = ink;
          ctx.font = `600 ${Math.round(11.5 * sc)}px ${fontFam}`;
          ctx.textAlign = 'right';
          ctx.fillText(String(it.n || it.name || 'کالا').slice(0, 48), W - pad - 20, ry);
          ctx.textAlign = 'left';
          ctx.fillText('×' + fmt(it.q || it.qty || 1), pad + 20, ry);
          ry += rowH;
        });
        y += boxH + gap;
      }

      if (blk.id === 'codes' && (bcImg || qrImg)) {
        const qrS = qrImg ? Math.round((Number(bo.qr_size) || 96) * (W / 540)) : 0;
        const bcH = bcImg ? Math.round((Number(bo.barcode_height) || 44) * (W / 540)) : 0;
        const boxH = Math.max(qrS + 38, bcH + 46);
        drawRoundRect(ctx, pad, y, innerW, boxH, 20);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.strokeStyle = borderCol;
        ctx.lineWidth = 2;
        ctx.stroke();

        if (qrImg) {
          const qx = pad + 22;
          const qy = y + Math.round((boxH - qrS - 18) / 2);
          ctx.drawImage(qrImg, qx, qy, qrS, qrS);
          ctx.fillStyle = '#475569';
          ctx.font = `700 ${Math.round(9.5 * sc)}px ${fontFam}`;
          ctx.textAlign = 'center';
          ctx.textBaseline = 'top';
          ctx.fillText('اسکن برای پیگیری', qx + qrS / 2, qy + qrS + 4);
        }
        if (bcImg) {
          const availW = innerW - (qrImg ? qrS + 68 : 44);
          const bw = Math.min(availW, Math.round(bcH * (bcImg.width / Math.max(1, bcImg.height))));
          const bx = W - pad - 22 - bw;
          const by = y + Math.round((boxH - bcH - 20) / 2);
          ctx.drawImage(bcImg, bx, by, bw, bcH);
          ctx.fillStyle = '#475569';
          ctx.font = `600 ${Math.round(10 * sc)}px ${fontFam}`;
          ctx.textAlign = 'center';
          ctx.textBaseline = 'top';
          ctx.direction = 'ltr';
          ctx.fillText(toEnDigits(codeRaw), bx + bw / 2, by + bcH + 6);
          ctx.direction = 'rtl';
        }
        y += boxH + gap;
      }

      if (blk.id === 'stamp' && ((bo.show_seal_text && texts.seal_text) || (bo.show_stamp_img && stampImg))) {
        let sx = pad + 12;
        if (bo.show_seal_text && texts.seal_text) {
          ctx.save();
          ctx.font = `800 ${Math.round(12 * sc)}px ${fontFam}`;
          const sw = Math.round(ctx.measureText(texts.seal_text).width + 38);
          const sh = Math.round(30 * sc);
          ctx.translate(sx + sw / 2, y + sh / 2);
          ctx.rotate(-0.05);
          drawRoundRect(ctx, -sw / 2, -sh / 2, sw, sh, 12);
          ctx.strokeStyle = accent;
          ctx.lineWidth = 3;
          ctx.stroke();
          ctx.fillStyle = accent;
          ctx.textAlign = 'center';
          ctx.textBaseline = 'middle';
          ctx.fillText(texts.seal_text, 0, 1);
          ctx.restore();
          sx += sw + 20;
        }
        if (bo.show_stamp_img && stampImg) {
          const sh = Math.round(46 * sc);
          const sw = Math.min(180, Math.round(sh * (stampImg.width / Math.max(1, stampImg.height))));
          ctx.drawImage(stampImg, sx, y - 4, sw, sh);
        }
        y += Math.round(40 * sc) + gap;
      }

      if (blk.id === 'footer') {
        const footH = Math.round(58 * sc);
        const footY = Math.max(y + 4, H - pad - footH);
        ctx.save();
        ctx.setLineDash([6, 6]);
        ctx.beginPath();
        ctx.moveTo(pad, footY);
        ctx.lineTo(W - pad, footY);
        ctx.strokeStyle = borderCol;
        ctx.lineWidth = 2;
        ctx.stroke();
        ctx.restore();

        let fy = footY + Math.round(12 * sc);
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        if (bo.show_thank_you && texts.thank_you) {
          ctx.fillStyle = ink;
          ctx.font = `600 ${Math.round(11 * sc)}px ${fontFam}`;
          const lines = wrapRtlText(ctx, texts.thank_you, innerW - 20).slice(0, 2);
          lines.forEach(ln => { ctx.fillText(ln, W / 2, fy); fy += Math.round(17 * sc); });
        }
        if (texts.footer_note) {
          ctx.fillStyle = muted;
          ctx.font = `500 ${Math.round(10.5 * sc)}px ${fontFam}`;
          ctx.fillText(texts.footer_note, W / 2, fy);
          fy += Math.round(16 * sc);
        }
        const contacts = [];
        if (bo.show_phone && shared.phone) contacts.push(`📞 ${fmt(shared.phone)}`);
        if (bo.show_instagram && shared.instagram) contacts.push(`@${shared.instagram.replace(/^@/, '')}`);
        if (bo.show_website && shared.website) contacts.push(shared.website.replace(/^https?:\/\//, ''));
        if (contacts.length) {
          ctx.fillStyle = muted;
          ctx.font = `600 ${Math.round(10.5 * sc)}px ${fontFam}`;
          ctx.fillText(contacts.join('  ·  '), W / 2, fy);
          fy += Math.round(16 * sc);
        }
        y = Math.max(footY + Math.round(44 * sc), fy);
      }
    }


      return y;
    }

    // Pass 1: measure true content height (so nothing ever clips or overlaps)
    const measureCanvas = document.createElement('canvas');
    measureCanvas.width = W;
    measureCanvas.height = Math.max(minH, 2400);
    const contentBottom = renderPass(measureCanvas, minH, false);
    const finalH = Math.max(minH, Math.ceil(contentBottom + pad));

    // Pass 2: render final high-res certificate
    const canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = finalH;
    renderPass(canvas, finalH, true);

    return canvas;
  }

  function extractOrderTrackingCode(order) {
    if (!order || typeof order !== 'object') return '';
    if (order.trackingCode && String(order.trackingCode).trim()) {
      return String(order.trackingCode).trim();
    }
    if (Array.isArray(order.shipments)) {
      const hit = order.shipments.find(s => s && s.code && String(s.code).trim());
      if (hit) return String(hit.code).trim();
    }
    return '';
  }

  let activeCertCanvas = null;
  let activeCertOrder = null;

  function ensureCertModal() {
    let modal = document.getElementById('rhCertModal');
    if (modal) return modal;

    const root = document.querySelector('.rasadkhaneh-root') || document.body;
    const wrap = document.createElement('div');
    wrap.innerHTML = `
      <div class="rh-tool-modal" id="rhCertModal" hidden role="dialog" aria-modal="true" aria-labelledby="rhCertTitle">
        <div class="rh-tool-backdrop" data-close-cert></div>
        <div class="rh-tool-dialog rh-cert-dialog">
          <div class="rh-tool-head">
            <div>
              <h3 id="rhCertTitle">گواهی تصویری ارسال مرسوله</h3>
              <p>آماده برای ارسال به مشتری در واتساپ، تلگرام یا اینستاگرام — قابل شخصی‌سازی در استودیو چاپ</p>
            </div>
            <button type="button" class="rh-tool-close" data-close-cert aria-label="بستن">✕</button>
          </div>
          <div class="rh-tool-body rh-cert-modal-body">
            <div class="rh-cert-stage" id="rhCertStage">
              <div class="rh-cert-loading">در حال ساخت تصویر باکیفیت گواهی…</div>
            </div>
          </div>
          <div class="rh-tool-foot rh-cert-foot-acts">
            <button type="button" class="btn" id="rhCertCustomizeBtn">سفارشی‌سازی در استودیو چاپ</button>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
              <button type="button" class="btn" id="rhCertCopyBtn">کپی تصویر (واتساپ/تلگرام)</button>
              <button type="button" class="btn primary" id="rhCertDownloadBtn">دانلود تصویر PNG</button>
            </div>
          </div>
        </div>
      </div>
    `;
    modal = wrap.firstElementChild;
    root.appendChild(modal);

    modal.addEventListener('click', e => {
      if (e.target.closest('[data-close-cert]')) modal.hidden = true;
    });

    modal.querySelector('#rhCertDownloadBtn')?.addEventListener('click', () => {
      if (!activeCertCanvas) return;
      const ordNum = toEnDigits((activeCertOrder && (activeCertOrder.orderNumber || activeCertOrder.id)) || 'sample');
      const a = document.createElement('a');
      a.download = `dispatch-certificate-${ordNum}.png`;
      a.href = activeCertCanvas.toDataURL('image/png');
      a.click();
      showToast('گواهی تصویری ارسال دانلود شد ✓');
    });

    modal.querySelector('#rhCertCopyBtn')?.addEventListener('click', async () => {
      if (!activeCertCanvas) return;
      if (!navigator.clipboard || typeof global.ClipboardItem !== 'function') {
        showToast('مرورگر شما کپی مستقیم تصویر را پشتیبانی نمی‌کند؛ از دکمه دانلود استفاده کنید.', true);
        return;
      }
      try {
        const blob = await new Promise(res => activeCertCanvas.toBlob(res, 'image/png'));
        await navigator.clipboard.write([new global.ClipboardItem({ 'image/png': blob })]);
        showToast('تصویر گواهی کپی شد ✓ اکنون می‌توانید در واتساپ یا تلگرام Paste کنید.');
      } catch (_) {
        showToast('امکان کپی تصویر وجود ندارد (نیاز به HTTPS)؛ از دکمه دانلود استفاده کنید.', true);
      }
    });

    modal.querySelector('#rhCertCustomizeBtn')?.addEventListener('click', () => {
      modal.hidden = true;
      const navBtn = document.querySelector('[data-section="print-studio"]');
      if (navBtn) navBtn.click();
      setTimeout(() => {
        const certTab = document.querySelector('#psDocSwitcher [data-ps-doc="certificate"]');
        if (certTab) certTab.click();
      }, 120);
    });

    return modal;
  }

  function setCertActionsDisabled(modal, disabled) {
    if (!modal) return;
    const dl = modal.querySelector('#rhCertDownloadBtn');
    const cp = modal.querySelector('#rhCertCopyBtn');
    if (dl) dl.disabled = !!disabled;
    if (cp) cp.disabled = !!disabled;
  }

  function showCertLoading(statusText) {
    const modal = ensureCertModal();
    activeCertCanvas = null;
    setCertActionsDisabled(modal, true);
    const stage = modal.querySelector('#rhCertStage');
    if (stage) {
      stage.innerHTML = `
        <div class="rh-cert-loading-box">
          <div class="rh-cert-spinner" aria-hidden="true"></div>
          <b>${esc(statusText || 'در حال آماده‌سازی گواهی تصویری…')}</b>
          <span>لطفاً چند لحظه صبر کنید</span>
        </div>
      `;
    }
    modal.hidden = false;
  }

  function hideCertModal() {
    const modal = document.getElementById('rhCertModal');
    if (modal) modal.hidden = true;
  }

  async function openCertModal(order, overrideSettings, opts = {}) {
    const allowSample = !!(opts && opts.allowSample);
    const code = extractOrderTrackingCode(order);
    if (!code && !allowSample) {
      hideCertModal();
      showToast('برای این سفارش هنوز کد رهگیری ثبت یا صادر نشده است.', true);
      return;
    }

    const modal = ensureCertModal();
    activeCertOrder = order || {};
    showCertLoading('در حال ساخت تصویر باکیفیت گواهی…');

    // Allow the browser to paint the loading spinner immediately before heavy Canvas/QR work.
    await new Promise(r => requestAnimationFrame(() => setTimeout(r, 20)));

    try {
      if (document.fonts && document.fonts.ready) {
        await Promise.race([document.fonts.ready, new Promise(r => setTimeout(r, 400))]);
      }
      const canvas = await renderCertificateCanvas(activeCertOrder, overrideSettings);
      activeCertCanvas = canvas;
      const stage = modal.querySelector('#rhCertStage');
      if (stage) {
        stage.innerHTML = '';
        canvas.className = 'rh-cert-canvas-prev';
        stage.appendChild(canvas);
      }
      setCertActionsDisabled(modal, false);
    } catch (err) {
      const stage = modal.querySelector('#rhCertStage');
      if (stage) stage.innerHTML = `<div class="rh-cert-loading" style="color:var(--danger)">${esc(err.message || 'خطا در ساخت گواهی تصویری')}</div>`;
    }
  }

  global.RasadkhanehCertificate = {
    openModal: openCertModal,
    showLoading: showCertLoading,
    hideModal: hideCertModal,
    hasTrackingCode: o => !!extractOrderTrackingCode(o),
    renderCanvas: renderCertificateCanvas,
  };
})(window);
