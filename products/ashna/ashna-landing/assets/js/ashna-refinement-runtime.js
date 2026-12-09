
(function () {
  'use strict';

  /* Accessible modal for the Google/Telegram education. Each provider card
     has its own trigger; the requested provider is brought into view. */
  var modal = document.getElementById('ashna-sso-edu-modal');
  var openButtons = Array.prototype.slice.call(document.querySelectorAll('[data-sso-edu-open]'));
  if (modal && openButtons.length) {
    var dialog = modal.querySelector('.ashna-sso-edu-dialog');
    var closeButton = modal.querySelector('.ashna-sso-edu-close');
    var lastTrigger = null;
    var previousOverflow = '';

    function focusable() {
      return Array.prototype.slice.call(dialog.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
      )).filter(function (el) { return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length); });
    }

    var titleEl = document.getElementById('ashna-sso-edu-title');
    var subtitleEl = document.getElementById('ashna-sso-edu-subtitle');
    var providerCopy = {
      google: {
        title: 'آموزش اتصال ورود با گوگل',
        subtitle: 'مراحل زیر را در Google Cloud Console انجام دهید و کلیدها را در باکس گوگل در آشنا وارد کنید.'
      },
      telegram: {
        title: 'آموزش اتصال ورود با تلگرام',
        subtitle: 'مراحل زیر را در BotFather تلگرام انجام دهید و کلیدها را در باکس تلگرام در آشنا وارد کنید.'
      },
      telegram_otp: {
        title: 'راهنمای راه‌اندازی ارسال کد در تلگرام (Gateway / ربات)',
        subtitle: 'ارسال مستقیم کد ۵ رقمی به شماره موبایل کاربر روی تلگرام (متفاوت از دکمه ورود با تلگرام SSO).'
      },
      whatsapp_otp: {
        title: 'راهنمای راه‌اندازی ارسال کد در واتساپ (Meta Cloud API)',
        subtitle: 'مراحل دریافت Phone Number ID، Access Token دائمی و ثبت قالب Authentication در Meta Business.'
      },
      eitaa_otp: {
        title: 'راهنمای راه‌اندازی ارسال کد در ایتا',
        subtitle: 'انتخاب بین ارسال مستقیم به شماره (از طریق راه‌پیام) یا ربات رایگان ایتایار.'
      },
      rubika_otp: {
        title: 'راهنمای راه‌اندازی ارسال کد در روبیکا',
        subtitle: 'انتخاب بین ارسال مستقیم به شماره (از طریق راه‌پیام) یا ربات رسمی روبیکا v3.'
      }
    };

    function focusSection(provider) {
      var targetProvider = providerCopy[provider] ? provider : 'google';
      modal.setAttribute('data-active-provider', targetProvider);
      if (titleEl) {
        titleEl.textContent = providerCopy[targetProvider].title;
      }
      if (subtitleEl) {
        subtitleEl.textContent = providerCopy[targetProvider].subtitle;
      }
      var sections = modal.querySelectorAll('.ashna-sso-edu-section');
      Array.prototype.forEach.call(sections, function (section) {
        var isMatch = section.getAttribute('data-provider') === targetProvider;
        section.hidden = !isMatch;
        section.classList.toggle('is-provider-focus', isMatch);
      });
      var scrollBody = modal.querySelector('.ashna-sso-edu-body');
      if (scrollBody) {
        scrollBody.scrollTop = 0;
      }
    }

    function openModal(provider, trigger) {
      lastTrigger = trigger;
      previousOverflow = document.body.style.overflow;
      modal.hidden = false;
      openButtons.forEach(function (button) {
        button.setAttribute('aria-expanded', button === trigger ? 'true' : 'false');
      });
      document.body.style.overflow = 'hidden';
      focusSection(provider);
      window.setTimeout(function () {
        var items = focusable();
        (closeButton || items[0] || dialog).focus();
      }, 0);
      document.addEventListener('keydown', onKeydown, true);
    }

    function closeModal() {
      if (modal.hidden) return;
      modal.hidden = true;
      openButtons.forEach(function (button) { button.setAttribute('aria-expanded', 'false'); });
      document.body.style.overflow = previousOverflow;
      document.removeEventListener('keydown', onKeydown, true);
      if (lastTrigger && typeof lastTrigger.focus === 'function') {
        lastTrigger.focus({ preventScroll: true });
      } else if (openButtons[0]) {
        openButtons[0].focus({ preventScroll: true });
      }
    }

    function onKeydown(event) {
      if (event.key === 'Escape') {
        event.preventDefault();
        closeModal();
        return;
      }
      if (event.key !== 'Tab') return;
      var items = focusable();
      if (!items.length) {
        event.preventDefault();
        dialog.focus();
        return;
      }
      var first = items[0];
      var last = items[items.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }

    openButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        openModal(button.getAttribute('data-sso-edu-open'), button);
      });
    });
    modal.querySelectorAll('[data-sso-edu-close]').forEach(function (el) {
      el.addEventListener('click', closeModal);
    });
    modal.addEventListener('click', function (event) {
      if (event.target === modal) closeModal();
    });
  }

  /* Add a short press response to the icon-only sidebar control. */
  var collapse = document.getElementById('ashna-sidebar-collapse');
  if (collapse) {
    collapse.addEventListener('click', function () {
      collapse.classList.remove('is-pressing');
      void collapse.offsetWidth;
      collapse.classList.add('is-pressing');
      window.setTimeout(function () { collapse.classList.remove('is-pressing'); }, 340);
    });
  }
})();
