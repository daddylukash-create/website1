/* Согласие на cookie + загрузка аналитики только после согласия.
   Настройки приходят из window.tropaConsent:
   { version, metrika, ga, gaEnabled, vk, webvisor } */
(function () {
  'use strict';

  var cfg = window.tropaConsent || {};
  var KEY = 'tropa-consent';
  var queue = [];
  var loaded = { metrika: false, ga: false, vk: false };

  function read() {
    try {
      var v = JSON.parse(localStorage.getItem(KEY) || 'null');
      if (v && v.version === (cfg.version || '1')) return v;
    } catch (e) {}
    return null;
  }
  function save(analytics, marketing) {
    var v = { version: cfg.version || '1', analytics: !!analytics, marketing: !!marketing, date: new Date().toISOString() };
    try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) {}
    return v;
  }

  function loadScript(src) {
    var s = document.createElement('script');
    s.async = true;
    s.src = src;
    document.head.appendChild(s);
  }

  function loadMetrika() {
    if (loaded.metrika || !cfg.metrika) return;
    loaded.metrika = true;
    (function (m, e, t, r, i, k, a) {
      m[i] = m[i] || function () { (m[i].a = m[i].a || []).push(arguments); };
      m[i].l = 1 * new Date();
      k = e.createElement(t); a = e.getElementsByTagName(t)[0];
      k.async = 1; k.src = r; a.parentNode.insertBefore(k, a);
    })(window, document, 'script', 'https://mc.yandex.ru/metrika/tag.js', 'ym');
    window.ym(Number(cfg.metrika), 'init', {
      clickmap: true, trackLinks: true, accurateTrackBounce: true, webvisor: !!cfg.webvisor
    });
  }

  function loadGA() {
    if (loaded.ga || !cfg.ga || !cfg.gaEnabled) return;
    loaded.ga = true;
    loadScript('https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(cfg.ga));
    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { window.dataLayer.push(arguments); };
    window.gtag('js', new Date());
    window.gtag('config', cfg.ga, { anonymize_ip: true });
  }

  function loadVK() {
    if (loaded.vk || !cfg.vk) return;
    loaded.vk = true;
    var t = document.createElement('script');
    t.async = true;
    t.src = 'https://top-fwz1.mail.ru/js/code.js';
    window._tmr = window._tmr || [];
    window._tmr.push({ id: String(cfg.vk), type: 'pageView', start: Date.now() });
    document.head.appendChild(t);
  }

  function apply(state) {
    if (!state) return;
    if (state.analytics) { loadMetrika(); loadGA(); }
    if (state.marketing) loadVK();
    flush();
  }

  /* Цели: window.tropaGoal('lead_sent') — можно вызывать до загрузки счётчиков */
  function send(name, params) {
    var sent = false;
    if (window.ym && cfg.metrika) { window.ym(Number(cfg.metrika), 'reachGoal', name, params || {}); sent = true; }
    if (window.gtag && cfg.ga && cfg.gaEnabled) { window.gtag('event', name, params || {}); sent = true; }
    if (window._tmr && cfg.vk) { window._tmr.push({ id: String(cfg.vk), type: 'reachGoal', goal: name }); sent = true; }
    return sent;
  }
  function flush() {
    var rest = [];
    queue.forEach(function (g) { if (!send(g[0], g[1])) rest.push(g); });
    queue = rest;
  }
  window.tropaGoal = function (name, params) {
    if (!send(name, params)) queue.push([name, params]);
  };

  /* Стандартные цели */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a');
    if (!a) return;
    var href = a.getAttribute('href') || '';
    if (href.indexOf('tel:') === 0) window.tropaGoal('phone_click');
    else if (href.indexOf('mailto:') === 0) window.tropaGoal('email_click');
    else if (/t\.me|wa\.me|whatsapp|max\.ru|vk\.com|vk\.me/.test(href)) window.tropaGoal('messenger_click');
  });
  var params = new URLSearchParams(window.location.search);
  if (params.get('sent')) window.tropaGoal(params.get('sent') + '_sent');

  /* Плашка */
  function initBanner() {
    var banner = document.querySelector('.cookie-banner');
    var state = read();
    if (state) { apply(state); }
    else if (banner) { banner.hidden = false; }
    if (!banner) return;

    banner.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-consent]');
      if (!btn) return;
      var action = btn.getAttribute('data-consent');
      if (action === 'prefs') { banner.classList.add('show-prefs'); return; }
      var s;
      if (action === 'all') s = save(true, true);
      else if (action === 'necessary') s = save(false, false);
      else if (action === 'save') {
        var aBox = banner.querySelector('[name="c_analytics"]');
        var mBox = banner.querySelector('[name="c_marketing"]');
        s = save(aBox ? aBox.checked : false, mBox ? mBox.checked : false);
      }
      banner.hidden = true;
      if ((loaded.metrika || loaded.ga) && !s.analytics || loaded.vk && !s.marketing) {
        window.location.reload();
        return;
      }
      apply(s);
    });

    document.addEventListener('click', function (e) {
      if (!e.target.closest('[data-cookie-settings]')) return;
      e.preventDefault();
      var cur = read() || {};
      var a = banner.querySelector('[name="c_analytics"]');
      var m = banner.querySelector('[name="c_marketing"]');
      if (a) a.checked = !!cur.analytics;
      if (m) m.checked = !!cur.marketing;
      banner.classList.add('show-prefs');
      banner.hidden = false;
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initBanner);
  else initBanner();
})();
