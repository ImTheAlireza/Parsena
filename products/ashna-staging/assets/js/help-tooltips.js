(function () {
  'use strict';

  var activeBubble = null;
  var activeTip = null;

  function bubbleFor(btn) {
    return btn && (btn._ashnaBubble || btn.querySelector('.ashna-help-bubble'));
  }

  function isDark(btn) {
    var shell = btn.closest('.ashna-app-shell');
    return !!(shell && shell.classList.contains('is-dark'));
  }

  function hideBubble(bubble) {
    if (!bubble) return;
    bubble.style.opacity = '0';
    bubble.style.visibility = 'hidden';
    bubble.classList.remove('is-open', 'is-visible');
  }

  function closeAll(except) {
    document.querySelectorAll('.ashna-help-tip.is-open').forEach(function (btn) {
      if (btn === except) return;
      btn.classList.remove('is-open');
      btn.setAttribute('aria-expanded', 'false');
    });
    document.querySelectorAll('body > .ashna-help-bubble-portal').forEach(function (bubble) {
      if (!except || bubble !== bubbleFor(except)) hideBubble(bubble);
    });
    if (!except) {
      activeBubble = null;
      activeTip = null;
    }
  }

  function place(btn) {
    var bubble = bubbleFor(btn);
    if (!bubble) return;

    var margin = 12;
    var gap = 8;
    var trigger = btn.getBoundingClientRect();
    var textLen = (bubble.textContent || '').trim().length;
    var targetWidth = textLen > 150 ? 390 : 320;
    var width = Math.max(200, Math.min(targetWidth, window.innerWidth - margin * 2));
    bubble.style.width = width + 'px';
    bubble.style.setProperty('--ashna-tip-width', width + 'px');

    /* Measure against the top-left of the viewport, then use the same CSS
       custom properties for the visible placement. This avoids mixing
       logical inset properties with physical left/top in RTL. */
    bubble.style.setProperty('--ashna-tip-left', '0px');
    bubble.style.setProperty('--ashna-tip-top', '0px');
    var origin = bubble.getBoundingClientRect();
    var measuredWidth = bubble.offsetWidth || width;
    var height = bubble.offsetHeight || 80;

    var centerX = trigger.left + trigger.width / 2;
    var left = centerX - measuredWidth / 2;
    left = Math.max(margin, Math.min(window.innerWidth - margin - measuredWidth, left));

    var top = trigger.bottom + gap;
    var flipped = false;
    if (top + height > window.innerHeight - margin && trigger.top - gap - height >= margin) {
      top = trigger.top - gap - height;
      flipped = true;
    }
    top = Math.max(margin, Math.min(window.innerHeight - margin - height, top));

    var arrowLeft = Math.max(12, Math.min(measuredWidth - 12, centerX - left));
    bubble.classList.toggle('is-flipped', flipped);
    bubble.style.setProperty('--ashna-tip-left', (left - origin.left) + 'px');
    bubble.style.setProperty('--ashna-tip-top', (top - origin.top) + 'px');
    bubble.style.setProperty('--ashna-tip-arrow-left', arrowLeft + 'px');
  }

  function show(btn, pinned) {
    var bubble = bubbleFor(btn);
    if (!bubble) return;
    closeAll(btn);
    activeBubble = bubble;
    activeTip = btn;
    place(btn);
    bubble.classList.toggle('is-dark-tip', isDark(btn));
    if (pinned) btn.classList.add('is-open');
    btn.setAttribute('aria-expanded', 'true');
    bubble.style.visibility = 'visible';
    bubble.style.pointerEvents = 'none';
    /* Opacity only: no slide, scale or translate. */
    bubble.style.transition = 'none';
    bubble.style.opacity = '0';
    void bubble.offsetWidth;
    bubble.style.transition = '';
    bubble.style.opacity = '1';
    bubble.classList.add('is-visible');
  }

  function hide(btn) {
    var bubble = bubbleFor(btn);
    if (!bubble) return;
    btn.classList.remove('is-open');
    btn.setAttribute('aria-expanded', 'false');
    hideBubble(bubble);
    if (activeBubble === bubble) {
      activeBubble = null;
      activeTip = null;
    }
  }

  function install(btn, index) {
    var bubble = btn.querySelector('.ashna-help-bubble');
    if (!bubble) return;

    var id = 'ashna-help-tooltip-' + (index + 1);
    bubble.id = id;
    bubble.classList.add('ashna-help-bubble-portal');
    bubble.style.visibility = 'hidden';
    bubble.style.opacity = '0';
    document.body.appendChild(bubble);
    btn._ashnaBubble = bubble;
    btn.setAttribute('aria-describedby', id);

    btn.addEventListener('mouseenter', function () { show(btn, false); });
    btn.addEventListener('mouseleave', function () {
      if (!btn.classList.contains('is-open')) hide(btn);
    });
    btn.addEventListener('focus', function () { show(btn, false); });
    btn.addEventListener('blur', function () {
      if (!btn.classList.contains('is-open')) hide(btn);
    });

    btn.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      if (btn.classList.contains('is-open')) hide(btn);
      else show(btn, true);
    });

    btn.addEventListener('keydown', function (event) {
      event.stopPropagation();
      if (event.key === 'Escape') {
        hide(btn);
        btn.blur();
      } else if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        if (btn.classList.contains('is-open')) hide(btn);
        else show(btn, true);
      }
    });

    ['mousedown', 'pointerdown', 'keyup', 'keypress'].forEach(function (type) {
      btn.addEventListener(type, function (event) { event.stopPropagation(); });
    });
  }

  document.querySelectorAll('.ashna-help-tip').forEach(install);

  document.addEventListener('click', function (event) {
    if (!event.target.closest('.ashna-help-tip')) closeAll();
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') closeAll();
  });

  function reposition() {
    document.querySelectorAll('.ashna-help-tip').forEach(function (btn) {
      var bubble = bubbleFor(btn);
      if (bubble && bubble.style.visibility === 'visible') place(btn);
    });
  }
  window.addEventListener('resize', reposition, { passive: true });
  window.addEventListener('scroll', reposition, { passive: true, capture: true });

  new MutationObserver(function () {
    document.querySelectorAll('.ashna-help-tip').forEach(function (btn) {
      var bubble = bubbleFor(btn);
      if (bubble && bubble.style.visibility === 'visible') {
        bubble.classList.toggle('is-dark-tip', isDark(btn));
      }
    });
  }).observe(document.body, { subtree: true, attributes: true, attributeFilter: ['class'] });
})();
