/* Rasadkhaneh receipt uploader. Loaded as an external file so the page needs no inline script (CSP-friendly). */
(() => {
  'use strict';

  document.querySelectorAll('form[data-rh-receipt-form]').forEach(form => {
    if (form.dataset.rhBound === '1') return;
    form.dataset.rhBound = '1';

    const button = form.querySelector('button');
    const status = form.querySelector('[role="status"]');
    const fieldset = form.querySelector('fieldset');

    form.addEventListener('submit', async event => {
      event.preventDefault();
      button.disabled = true;
      status.textContent = '';
      try {
        const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });
        const result = await response.json();
        status.textContent = result.data?.message || form.dataset.networkError;
        if (result.success && fieldset) fieldset.hidden = true;
      } catch {
        status.textContent = form.dataset.networkError;
      } finally {
        button.disabled = false;
      }
    });
  });
})();
