(function () {
  'use strict';

  var shell = document.getElementById('ashna-app-shell');
  var button = document.getElementById('ashna-sidebar-collapse');
  if (!shell || !button) return;

  var storageKey = 'ashna_v2_sidebar_collapsed';
  var label = button.querySelector('.ashna-sidebar-collapse-label');
  var desktop = window.matchMedia('(min-width: 1025px)');

  function storedState() {
    try {
      return window.localStorage.getItem(storageKey) === '1';
    } catch (error) {
      return false;
    }
  }

  function render(collapsed, persist) {
    var applied = desktop.matches && collapsed;
    shell.classList.toggle('is-sidebar-collapsed', applied);
    button.setAttribute('aria-expanded', applied ? 'false' : 'true');
    button.setAttribute('aria-label', applied ? 'بازکردن منو' : 'جمع‌کردن منو');
    button.title = applied ? 'بازکردن منو' : 'جمع‌کردن منو';
    if (label) label.textContent = applied ? 'بازکردن منو' : 'جمع‌کردن منو';
    if (persist) {
      try {
        window.localStorage.setItem(storageKey, collapsed ? '1' : '0');
      } catch (error) {
        /* Storage can be unavailable in hardened/privacy browsing contexts. */
      }
    }
  }

  render(storedState(), false);

  button.addEventListener('click', function () {
    if (!desktop.matches) return;
    render(!shell.classList.contains('is-sidebar-collapsed'), true);
  });

  function onViewportChange() {
    render(storedState(), false);
  }

  if (typeof desktop.addEventListener === 'function') {
    desktop.addEventListener('change', onViewportChange);
  } else if (typeof desktop.addListener === 'function') {
    desktop.addListener(onViewportChange);
  }
})();
