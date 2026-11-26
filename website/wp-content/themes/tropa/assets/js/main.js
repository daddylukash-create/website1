(function () {
  'use strict';

  /* Подписи на языке посетителя: window.tropaI18n выводит плагин «Тропа — основа сайта». */
  function t(s) { var d = window.tropaI18n; return (d && d[s]) || s; }

  var root = document.documentElement;
  root.classList.remove('no-js');

  /* ---------- Дневная / ночная тема ---------- */
  var THEME_KEY = 'tropa-theme';
  function applyTheme(theme) {
    root.setAttribute('data-theme', theme);
    document.querySelectorAll('.theme-toggle').forEach(function (btn) {
      btn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
      btn.setAttribute('aria-label', theme === 'dark' ? t('Включить дневную тему') : t('Включить ночную тему'));
    });
  }
  applyTheme(root.getAttribute('data-theme') || 'light');
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.theme-toggle');
    if (!btn) return;
    var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    applyTheme(next);
    try { localStorage.setItem(THEME_KEY, next); } catch (err) {}
  });
  if (window.matchMedia) {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function (e) {
      var saved = null;
      try { saved = localStorage.getItem(THEME_KEY); } catch (err) {}
      if (!saved) applyTheme(e.matches ? 'dark' : 'light');
    });
  }

  /* ---------- Мобильное меню ---------- */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.menu-toggle');
    if (btn) {
      var open = document.body.classList.toggle('menu-open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      return;
    }
    if (e.target.closest('.main-nav a')) document.body.classList.remove('menu-open');
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.body.classList.remove('menu-open');
  });

  /* ---------- Выбор языка: закрывается по клику мимо и по Escape ---------- */
  function closeLangMenus(except) {
    document.querySelectorAll('details.lang-menu[open]').forEach(function (d) {
      if (d !== except) d.removeAttribute('open');
    });
  }
  document.addEventListener('click', function (e) {
    closeLangMenus(e.target.closest('details.lang-menu'));
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var open = document.querySelector('details.lang-menu[open]');
    if (!open) return;
    closeLangMenus(null);
    var summary = open.querySelector('summary');
    if (summary) summary.focus();
  });

  /* ---------- Шапка поверх первого экрана ---------- */
  if (document.body.classList.contains('has-hero')) {
    var onScroll = function () { document.body.classList.toggle('is-scrolled', window.scrollY > 40); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---------- Переключатель вида расписания: список / месяц ---------- */
  document.querySelectorAll('.schedule').forEach(function (schedule) {
    var buttons = schedule.querySelectorAll('.view-switch button');
    var KEY = 'tropa-schedule-view';
    function setView(view) {
      schedule.classList.toggle('is-grid', view === 'grid');
      buttons.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.view === view ? 'true' : 'false'); });
    }
    var saved = null;
    try { saved = localStorage.getItem(KEY); } catch (err) {}
    if (saved && schedule.querySelector('.cal')) setView(saved);
    buttons.forEach(function (b) {
      b.addEventListener('click', function () {
        setView(b.dataset.view);
        try { localStorage.setItem(KEY, b.dataset.view); } catch (err) {}
      });
    });
  });

  /* ---------- Фильтры расписания применяются сразу; пустые не попадают в адрес ---------- */
  document.querySelectorAll('.schedule-filters select').forEach(function (sel) {
    sel.addEventListener('change', function () {
      var url = new URL(window.location.href);
      sel.form.querySelectorAll('select').forEach(function (s) {
        if (s.value) url.searchParams.set(s.name, s.value); else url.searchParams.delete(s.name);
      });
      url.hash = '';
      window.location.href = url.toString();
    });
  });

  /* ---------- Кнопка «Записаться» подставляет выезд в форму ---------- */
  document.addEventListener('click', function (e) {
    var link = e.target.closest('[data-departure]');
    if (!link) return;
    var form = document.querySelector('.js-request-form');
    if (!form) return;
    var select = form.querySelector('[name="departure_id"]');
    if (select) {
      select.value = link.dataset.departure;
      select.dispatchEvent(new Event('change'));
    }
    e.preventDefault();
    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    var first = form.querySelector('[name="name"]');
    if (first) setTimeout(function () { first.focus({ preventScroll: true }); }, 500);
  });

  /* ---------- Плавное появление блоков ---------- */
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -60px 0px' });
    document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });
  } else {
    document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* ---------- Простая проверка форм перед отправкой ---------- */
  document.querySelectorAll('form.js-validate').forEach(function (form) {
    form.setAttribute('novalidate', 'novalidate');
    form.addEventListener('submit', function (e) {
      var firstBad = null;
      form.querySelectorAll('.field, .consent').forEach(function (f) { f.classList.remove('has-error'); var m = f.querySelector('.field__error'); if (m) m.remove(); });
      form.querySelectorAll('[required]').forEach(function (input) {
        var ok = input.type === 'checkbox' ? input.checked : input.value.trim() !== '';
        if (ok && input.type === 'email') ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value.trim());
        if (ok && input.type === 'tel') ok = input.value.replace(/\D/g, '').length >= 10;
        if (!ok) {
          var field = input.closest('.field') || input.closest('.consent');
          if (field) {
            field.classList.add('has-error');
            var msg = document.createElement('span');
            msg.className = 'field__error';
            msg.textContent = input.dataset.error || t('Заполните это поле');
            field.appendChild(msg);
          }
          if (!firstBad) firstBad = input;
        }
      });
      if (firstBad) { e.preventDefault(); firstBad.focus(); return; }
      var btn = form.querySelector('[type="submit"]');
      if (btn) { btn.disabled = true; btn.textContent = t('Отправляем…'); }
    });
  });

  /* ---------- Быстрый самотест уровня (30 секунд) ---------- */
  document.querySelectorAll('[data-self-check]').forEach(function (box) {
    var btns = box.querySelectorAll('.self-check__btn');
    var out = box.querySelector('[data-self-check-text]');
    btns.forEach(function (b) {
      b.addEventListener('click', function () {
        btns.forEach(function (x) { x.classList.remove('is-active'); });
        b.classList.add('is-active');
        if (out && b.dataset.result) out.textContent = b.dataset.result;
      });
    });
  });

  /* ---------- Переключатель форматов маршрутов ---------- */
  document.querySelectorAll('[data-format-switcher]').forEach(function (sw) {
    var sec = sw.closest('.section') || document;
    var grid = sec.querySelector('[data-format-grid]');
    if (!grid) return;
    var cards = grid.querySelectorAll('[data-tour-format]');
    var btns = sw.querySelectorAll('[data-format-filter]');
    btns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var fmt = btn.dataset.formatFilter;
        btns.forEach(function (b) {
          var active = b === btn;
          b.classList.toggle('is-active', active);
          b.classList.toggle('btn--accent', active);
        });
        cards.forEach(function (c) {
          c.hidden = fmt !== 'all' && c.dataset.tourFormat !== fmt;
        });
      });
    });
  });

  /* ---------- Интерактивный чек-лист снаряжения с сохранением ---------- */
  document.querySelectorAll('[data-gear-checklist]').forEach(function (box) {
    var key = 'tropa_gear_' + box.dataset.gearChecklist;
    var checks = box.querySelectorAll('input[type="checkbox"][data-gear-idx]');
    var prog = box.querySelector('[data-gear-progress]');
    var saved = {};
    try { saved = JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (e) { saved = {}; }

    function updateProgress() {
      var total = checks.length;
      var done = 0;
      checks.forEach(function (ch) { if (ch.checked) done++; });
      if (prog) prog.textContent = done + ' / ' + total;
    }

    checks.forEach(function (ch) {
      var idx = ch.dataset.gearIdx;
      if (saved[idx]) ch.checked = true;
      ch.addEventListener('change', function () {
        saved[idx] = ch.checked ? 1 : 0;
        try { localStorage.setItem(key, JSON.stringify(saved)); } catch (e) {}
        updateProgress();
      });
    });
    updateProgress();

    var printBtn = box.querySelector('[data-gear-print]');
    if (printBtn) printBtn.addEventListener('click', function () { window.print(); });

    var resetBtn = box.querySelector('[data-gear-reset]');
    if (resetBtn) resetBtn.addEventListener('click', function () {
      saved = {};
      try { localStorage.removeItem(key); } catch (e) {}
      checks.forEach(function (ch) { ch.checked = false; });
      updateProgress();
    });
  });
})();
