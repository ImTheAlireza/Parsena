/* Rasadkhaneh Card-to-Card & Receipt Uploader (CSP-friendly, resilient JSON parsing) */
(() => {
  'use strict';

  const MAX_BYTES = 5 * 1024 * 1024;
  const ALLOWED = ['image/jpeg', 'image/png', 'image/webp'];

  function formatBytes(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
  }

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function parseJsonSafe(rawText) {
    const trimmed = (rawText || '').trim();
    if (!trimmed) return null;
    try {
      return JSON.parse(trimmed);
    } catch (_) {
      const firstBrace = trimmed.indexOf('{');
      const lastBrace = trimmed.lastIndexOf('}');
      if (firstBrace !== -1 && lastBrace > firstBrace) {
        try {
          return JSON.parse(trimmed.slice(firstBrace, lastBrace + 1));
        } catch (__) {
          return null;
        }
      }
      return null;
    }
  }

  async function copyText(text, btn) {
    if (!text) return;
    const orig = btn.dataset.origLabel || btn.textContent;
    btn.dataset.origLabel = orig;
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
      } else {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.cssText = 'position:fixed;opacity:0;top:-9999px';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
      }
      btn.textContent = 'کپی شد ✓';
      btn.classList.add('is-copied');
      setTimeout(() => {
        btn.textContent = orig;
        btn.classList.remove('is-copied');
      }, 1800);
    } catch (_) {
      btn.textContent = 'خطا در کپی';
      setTimeout(() => { btn.textContent = orig; }, 1500);
    }
  }

  function updatePageHeading(awaitingTitle, pendingTitle) {
    if (!pendingTitle) return;
    const h1 = document.querySelector('h1.entry-title, h1.page-title, .woocommerce-page h1, main h1, h1');
    if (!h1) return;
    const current = (h1.textContent || '').trim();
    if (!awaitingTitle || current === awaitingTitle || current.includes('سفارش دریافت شد') || current.includes('کارت')) {
      h1.textContent = pendingTitle;
    }
  }

  function bindWidget(widget) {
    if (!widget || widget.dataset.rhC2cBound === '1') return;
    widget.dataset.rhC2cBound = '1';

    widget.addEventListener('click', e => {
      const copyBtn = e.target.closest('[data-rh-copy]');
      if (copyBtn) {
        e.preventDefault();
        copyText(copyBtn.dataset.rhCopy || '', copyBtn);
      }
    });

    const form = widget.querySelector('form[data-rh-receipt-form]');
    if (!form) return;

    const button = form.querySelector('[data-rh-submit-btn]') || form.querySelector('button[type="submit"]');
    const status = form.querySelector('[role="status"]');
    const fieldset = form.querySelector('fieldset');
    const paySection = widget.querySelector('[data-rh-c2c-pay-section]');
    const dropzone = form.querySelector('[data-rh-dropzone]');
    const fileInput = form.querySelector('[data-rh-file-input]');
    const emptyBox = form.querySelector('[data-rh-drop-empty]');
    const previewBox = form.querySelector('[data-rh-drop-preview]');
    const previewImg = form.querySelector('[data-rh-preview-img]');
    const fileNameEl = form.querySelector('[data-rh-file-name]');
    const fileSizeEl = form.querySelector('[data-rh-file-size]');
    const clearBtn = form.querySelector('[data-rh-clear-file]');
    let previewUrl = '';

    function showStatus(htmlOrText, tone, isHtml) {
      if (!status) return;
      if (isHtml) status.innerHTML = htmlOrText || '';
      else status.textContent = htmlOrText || '';
      status.classList.remove('is-pending', 'is-err');
      if (tone === 'pending') status.classList.add('is-pending');
      else if (tone === 'err') status.classList.add('is-err');
    }

    function clearFile() {
      if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = ''; }
      if (fileInput) fileInput.value = '';
      if (previewImg) previewImg.src = '';
      if (previewBox) previewBox.hidden = true;
      if (emptyBox) emptyBox.hidden = false;
    }

    function handleFile(file) {
      showStatus('', '', false);
      if (!file) { clearFile(); return; }
      if (ALLOWED.indexOf(file.type) === -1) {
        clearFile();
        showStatus('فرمت تصویر مجاز نیست. فقط JPG، PNG یا WebP انتخاب کنید.', 'err', false);
        return;
      }
      if (file.size > MAX_BYTES) {
        clearFile();
        showStatus('حجم تصویر بیشتر از ۵ مگابایت است.', 'err', false);
        return;
      }
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      previewUrl = URL.createObjectURL(file);
      if (previewImg) previewImg.src = previewUrl;
      if (fileNameEl) fileNameEl.textContent = file.name;
      if (fileSizeEl) fileSizeEl.textContent = formatBytes(file.size);
      if (emptyBox) emptyBox.hidden = true;
      if (previewBox) previewBox.hidden = false;
    }

    if (fileInput) {
      fileInput.addEventListener('change', () => handleFile(fileInput.files && fileInput.files[0]));
    }
    if (clearBtn) {
      clearBtn.addEventListener('click', e => {
        e.preventDefault();
        e.stopPropagation();
        clearFile();
        if (fileInput) fileInput.click();
      });
    }
    if (dropzone) {
      ['dragenter', 'dragover'].forEach(ev => {
        dropzone.addEventListener(ev, e => {
          e.preventDefault();
          dropzone.classList.add('is-dragover');
        });
      });
      ['dragleave', 'drop'].forEach(ev => {
        dropzone.addEventListener(ev, e => {
          e.preventDefault();
          dropzone.classList.remove('is-dragover');
        });
      });
      dropzone.addEventListener('drop', e => {
        const files = e.dataTransfer && e.dataTransfer.files;
        if (files && files.length && fileInput) {
          try {
            const dt = new DataTransfer();
            dt.items.add(files[0]);
            fileInput.files = dt.files;
          } catch (_) {}
          handleFile(files[0]);
        }
      });
    }

    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (!fileInput || !fileInput.files || !fileInput.files.length) {
        showStatus('لطفاً ابتدا تصویر فیش واریزی را انتخاب کنید.', 'err', false);
        return;
      }

      // IMPORTANT: Use getAttribute('action') because <input name="action"> shadows form.action in DOM!
      const endpoint = form.getAttribute('action') || form.dataset.ajaxUrl || '';
      if (!endpoint) {
        showStatus('آدرس ارسال فرم یافت نشد. لطفاً صفحه را رفرش کنید.', 'err', false);
        return;
      }

      const origBtnText = button ? button.textContent : '';
      if (button) {
        button.disabled = true;
        button.textContent = 'در حال ارسال فیش…';
      }
      showStatus('', '', false);
      try {
        const response = await fetch(endpoint, {
          method: 'POST',
          credentials: 'same-origin',
          body: new FormData(form),
        });
        const rawText = await response.text();
        const result = parseJsonSafe(rawText);

        if (result && result.success) {
          if (paySection) paySection.hidden = true;
          if (fieldset) fieldset.hidden = true;
          const subEl = widget.querySelector('.rh-c2c-sub');
          if (subEl) subEl.hidden = true;
          const rejAlert = widget.querySelector('.rh-c2c-alert.is-rejected');
          if (rejAlert) rejAlert.hidden = true;

          const badge = widget.querySelector('[data-rh-c2c-badge]');
          if (badge) {
            badge.textContent = 'رسید در دست بررسی است';
            badge.className = 'rh-c2c-badge is-pending';
          }

          const pendingTitle = widget.dataset.pendingTitle || 'رسید شما ثبت شد و در دست بررسی است';
          const pendingMessage = widget.dataset.pendingMessage ||
            'سفارش شما هنوز نهایی نشده است. پس از بررسی و تأیید واریز توسط فروشگاه، وضعیت سفارش به‌روزرسانی و پردازش آن آغاز خواهد شد.';

          const pendingHtml =
            '<b>⏳ ' + escapeHtml(pendingTitle) + '</b>' +
            '<span>' + escapeHtml(pendingMessage) + '</span>';

          if (status && status.parentNode !== widget) {
            widget.appendChild(status);
          }
          showStatus(pendingHtml, 'pending', true);

          // Reveal WooCommerce order details smoothly after successful upload
          document.body.classList.remove('rh-c2c-awaiting-receipt');
          document.body.classList.add('rh-c2c-receipt-submitted');

          // Update top page H1 and WooCommerce order-received notice so everything stays consistent
          updatePageHeading(widget.dataset.awaitingTitle || '', pendingTitle);

        } else {
          const errMsg = (result && result.data && result.data.message)
            ? result.data.message
            : (form.dataset.networkError || 'ارسال انجام نشد. لطفاً دوباره تلاش کنید.');
          showStatus(errMsg, 'err', false);
        }
      } catch (_) {
        showStatus(form.dataset.networkError || 'ارسال انجام نشد. لطفاً دوباره تلاش کنید.', 'err', false);
      } finally {
        if (button) {
          button.disabled = false;
          button.textContent = origBtnText;
        }
      }
    });
  }

  function initAll() {
    document.querySelectorAll('[data-rh-c2c-widget]').forEach(bindWidget);
  }

  initAll();
  window.addEventListener('rasadkhaneh:c2c-init', initAll);
})();
