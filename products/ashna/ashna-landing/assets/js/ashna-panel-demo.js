/**
 * Demo wiring for the #admin panel on the landing page.
 *
 * The panel itself is the plugin's own dashboard: its markup is the render of
 * includes/admin/views/settings-page.php and it runs the plugin's own
 * controllers (ashna-admin.js, ashna-ui-refresh.js, ashna-help-tooltips.js,
 * ashna-refinement-runtime.js, ashna-sidebar-collapse.js) untouched.
 *
 * This file only supplies the two globals WordPress would normally print
 * (ashnaAdminParams) and answers every network call locally, so the demo never
 * writes to a server: no settings saved, no SMS sent, no credential stored.
 */
(function () {
  'use strict';

  window.ashnaAdminParams = {
    ajaxUrl: '',
    nonce: 'landing-demo'
  };

  /* Any jQuery AJAX the panel fires is answered here instead of going out. */
  document.addEventListener('DOMContentLoaded', function () {
    var $ = window.jQuery;
    if (!$ || !$.ajaxTransport) {
      return;
    }
    $.ajaxTransport('+*', function (options) {
      var url = String(options.url || '');
      if (url && url.indexOf('admin-ajax.php') === -1 && url.indexOf('http') === 0) {
        return; /* real external links keep working normally */
      }
      return {
        send: function (headers, complete) {
          window.setTimeout(function () {
            complete(200, 'OK', {
              success: true,
              data: { message: 'پیش‌نمایش استاتیک: چیزی ذخیره یا ارسال نمی‌شود.', demo: true }
            });
          }, 240);
        },
        abort: function () {}
      };
    });
  }, { once: true });

  /* Forms post to a WordPress admin URL; in the demo they stay on the page. */
  document.addEventListener('submit', function (event) {
    var shell = document.getElementById('ashna-app-shell');
    if (shell && event.target && shell.contains(event.target)) {
      event.preventDefault();
      event.stopPropagation();
      var toast = document.getElementById('ashna-toast');
      if (toast && window.jQuery) {
        window.jQuery(toast)
          .find('.ashna-toast-icon').html('<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>').end()
          .find('.ashna-toast-text').text('این یک پیش‌نمایش است؛ فرم ارسال نمی‌شود.').end()
          .fadeIn(160);
        window.setTimeout(function () { window.jQuery(toast).fadeOut(220); }, 2600);
      }
    }
  }, true);
})();
