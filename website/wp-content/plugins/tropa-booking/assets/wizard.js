/* Мастер индивидуального тура.
   Данные: #tropa-wizard-config — regions, hubs, packages, services.
   Логика: docs/05-Конструктор-логика.md
   Цена ориентировочная; сервер пересчитывает при сохранении. */
(function () {
  'use strict';

  var root = document.querySelector('.js-wizard');
  var cfgEl = document.getElementById('tropa-wizard-config');
  if (!root || !cfgEl) return;
  var cfg;
  try { cfg = JSON.parse(cfgEl.textContent); } catch (e) { return; }

  cfg.regions = cfg.regions || {};
  cfg.hubs = cfg.hubs || {};
  cfg.packages = cfg.packages || [];
  cfg.services = cfg.services || [];

  var form = root.querySelector('form');
  var panels = Array.prototype.slice.call(root.querySelectorAll('.wizard__panel'));
  var stepsNav = Array.prototype.slice.call(root.querySelectorAll('.wizard__steps li'));
  var btnPrev = root.querySelector('[data-wizard="prev"]');
  var btnNext = root.querySelector('[data-wizard="next"]');
  var btnSubmit = root.querySelector('[data-wizard="submit"]');
  var regionInput = form.querySelector('[name="region"]');
  var current = 0;
  var selectedRegion = '';

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function money(n) { return Math.round(n).toLocaleString('ru-RU').replace(/,/g, ' ') + ' ' + (cfg.currency || '₽'); }
  function goal(name) { if (window.tropaGoal) window.tropaGoal(name); }
  function t(s) { var d = window.tropaI18n; return (d && d[s]) || s; }

  var UNITS = cfg.units || {
    person: t('за человека'), group: t('за группу'), car: t('за машину (до 4 чел.)'),
    person_night: t('за человека в ночь'), room_night: t('за номер в ночь (2 чел.)'),
    person_day: t('за человека в день'), day: t('в день')
  };
  var QTY_UNITS = { person_night: t('ночей'), room_night: t('ночей'), person_day: t('дней'), day: t('дней') };

  function cost(price, unit, people, qty) {
    price = Number(price) || 0; qty = Math.max(1, Number(qty) || 1);
    switch (unit) {
      case 'person': return price * people;
      case 'car': return price * Math.ceil(people / 4);
      case 'person_night': case 'person_day': return price * people * qty;
      case 'room_night': return price * Math.ceil(people / 2) * qty;
      case 'day': return price * qty;
      default: return price;
    }
  }

  function getRegion() {
    return selectedRegion || (regionInput && regionInput.value) || '';
  }

  function getHub() {
    var r = form.querySelector('[name="hub"]:checked');
    return r ? r.value : '';
  }

  function getPackage() {
    var r = form.querySelector('[name="package_id"]:checked');
    if (!r) return null;
    var id = Number(r.value);
    if (id === 0) {
      var reg = getRegion();
      return {
        id: 0,
        title: t('Свой маршрут'),
        region: reg,
        region_label: cfg.regions[reg] || '',
        base_price: 0,
        days: 0,
        ascent: 0,
        included: [],
        upgrades: [],
        services: null
      };
    }
    return cfg.packages.filter(function (p) { return Number(p.id) === id; })[0] || null;
  }

  function people() {
    var a = Number((form.querySelector('[name="adults"]') || {}).value) || 1;
    var c = Number((form.querySelector('[name="children"]') || {}).value) || 0;
    return Math.max(1, a + c);
  }

  function serviceMatches(s, region, hub, allowed, onlyCat, ascent) {
    if (onlyCat) {
      var exclude = onlyCat.charAt(0) === '!';
      var cat = exclude ? onlyCat.slice(1) : onlyCat;
      var isCat = s.category === cat;
      if (exclude ? isCat : !isCat) return false;
    }
    if (s.global) {
      if (onlyCat === 'Трансферы') return false;
    } else if ((s.region || '') !== region) {
      return false;
    }
    var hubs = s.hubs || [];
    if (hub === 'self') {
      if (s.category === 'Трансферы') return false;
      if (hubs.length && s.category === 'Проживание') return false;
    } else if (hub && hubs.length && hubs.indexOf(hub) === -1) {
      return false;
    }
    if (allowed && allowed.indexOf(Number(s.id)) === -1) return false;
    if (s.needs_ascent && !ascent) return false;
    return true;
  }

  function renderServiceList(list) {
    if (!list.length) return '<p class="muted">' + t('Для этого варианта дополнительные услуги подберёт менеджер.') + '</p>';
    var cats = [];
    var catLabels = {};
    list.forEach(function (s) {
      if (cats.indexOf(s.category) === -1) cats.push(s.category);
      catLabels[s.category] = s.category_label || s.category;
    });
    return cats.map(function (cat) {
      return '<h3 class="addon-cat">' + esc(catLabels[cat]) + '</h3>' + list.filter(function (s) { return s.category === cat; }).map(function (s) {
        var qty = QTY_UNITS[s.unit]
          ? '<span class="addon__qty"><input type="number" min="1" max="60" value="' + (Number(s.default_qty) || 1) + '" name="qty[' + esc(s.id) + ']" aria-label="' + esc(t('Количество')) + '">' + esc(QTY_UNITS[s.unit]) + '</span>'
          : '';
        return '<label class="addon"><input type="checkbox" name="services[]" value="' + esc(s.id) + '">' +
          '<span><strong>' + esc(s.title) + '</strong><br><small class="muted">' + money(s.price) + ' ' + (UNITS[s.unit] || '') + (s.note ? ' · ' + esc(s.note) : '') + '</small></span>' + qty + '</label>';
      }).join('');
    }).join('');
  }

  /* ---------- Территории ---------- */
  var regionsBox = root.querySelector('[data-render="regions"]');
  function renderRegions() {
    if (!regionsBox) return;
    var keys = Object.keys(cfg.regions);
    regionsBox.innerHTML = keys.map(function (k) {
      return '<button type="button" class="wizard-region' + (selectedRegion === k ? ' is-active' : '') + '" data-region="' + esc(k) + '" aria-pressed="' + (selectedRegion === k ? 'true' : 'false') + '">' + esc(cfg.regions[k]) + '</button>';
    }).join('');
  }

  function setRegion(key, keepPackage) {
    selectedRegion = key;
    if (regionInput) regionInput.value = key;
    renderRegions();
    renderPackages(keepPackage);
    renderHubs();
    renderPackageParts();
    update();
  }

  /* ---------- Цели ---------- */
  var goalsBox = root.querySelector('[data-render="packages"]');
  function renderPackages(keepPackage) {
    if (!goalsBox) return;
    var prev = keepPackage ? ((form.querySelector('[name="package_id"]:checked') || {}).value || '') : '';
    if (!selectedRegion) {
      goalsBox.innerHTML = '<p class="muted">' + esc(t('Выберите территорию выше — появятся цели и «Свой маршрут».')) + '</p>';
      return;
    }
    var list = cfg.packages.filter(function (p) { return (p.region || '') === selectedRegion; });
    var html = list.map(function (p) {
      return '<label class="option"><input type="radio" name="package_id" value="' + esc(p.id) + '">' +
        '<small>' + esc(p.region_label || cfg.regions[p.region] || '') + (p.days ? ' · ' + esc(t('%d дн.').replace('%d', p.days)) : '') + '</small>' +
        '<strong>' + esc(p.title) + '</strong>' +
        (p.summary ? '<small>' + esc(p.summary) + '</small>' : '') +
        (p.base_price ? '<span class="option__price">' + esc(t('от %s / чел.').replace('%s', money(p.base_price))) + '</span>' : '') + '</label>';
    }).join('');
    html += '<label class="option"><input type="radio" name="package_id" value="0">' +
      '<small>' + esc(cfg.regions[selectedRegion] || '') + '</small>' +
      '<strong>' + esc(t('Свой маршрут')) + '</strong>' +
      '<small>' + esc(t('Опишите идею в пожеланиях — предложим программу по этой территории')) + '</small></label>';
    goalsBox.innerHTML = html;
    if (prev) {
      var r = form.querySelector('[name="package_id"][value="' + prev + '"]');
      if (r) r.checked = true;
    }
  }

  /* ---------- Хабы и трансферы ---------- */
  function renderHubs() {
    var box = root.querySelector('[data-render="hubs"]');
    if (!box) return;
    var hubs = cfg.hubs[selectedRegion] || {};
    var keys = Object.keys(hubs);
    if (!keys.length) {
      box.innerHTML = '<p class="muted">' + esc(t('Сначала выберите территорию.')) + '</p>';
      root.querySelector('[data-render="transfers"]').innerHTML = '';
      return;
    }
    var prev = (form.querySelector('[name="hub"]:checked') || {}).value || '';
    box.innerHTML = keys.map(function (k) {
      return '<label class="option"><input type="radio" name="hub" value="' + esc(k) + '">' +
        '<strong>' + esc(hubs[k]) + '</strong></label>';
    }).join('');
    var pick = form.querySelector('[name="hub"][value="' + prev + '"]') || form.querySelector('[name="hub"]');
    if (pick) pick.checked = true;
    renderTransfers();
  }

  function renderTransfers() {
    var box = root.querySelector('[data-render="transfers"]');
    if (!box) return;
    var p = getPackage();
    var hub = getHub();
    if (!selectedRegion || !hub) {
      box.innerHTML = '';
      return;
    }
    if (hub === 'self') {
      box.innerHTML = '<p class="muted">' + esc(t('Трансфер не предлагаем — отметили, что доберётесь сами.')) + '</p>';
      // снять отмеченные трансферы
      form.querySelectorAll('[name="services[]"]').forEach(function (ch) {
        var s = cfg.services.filter(function (x) { return String(x.id) === ch.value; })[0];
        if (s && s.category === 'Трансферы') ch.checked = false;
      });
      return;
    }
    var allowed = p && p.services ? p.services : null;
    var ascent = !!(p && p.ascent);
    var list = cfg.services.filter(function (s) {
      return serviceMatches(s, selectedRegion, hub, allowed, 'Трансферы', ascent);
    });
    if (!list.length) {
      box.innerHTML = '<p class="muted">' + esc(t('Для этой точки въезда готовых трансферов в каталоге нет — менеджер предложит варианты.')) + '</p>';
      return;
    }
    var checked = {};
    form.querySelectorAll('[name="services[]"]:checked').forEach(function (ch) { checked[ch.value] = true; });
    box.innerHTML = '<p class="muted" style="margin-bottom:12px">' + esc(t('Отметьте трансфер, если нужен — можно пропустить.')) + '</p>' + renderServiceList(list);
    list.forEach(function (s) {
      if (checked[String(s.id)]) {
        var ch = box.querySelector('[name="services[]"][value="' + s.id + '"]');
        if (ch) ch.checked = true;
      }
    });
  }

  /* ---------- Дополнения ---------- */
  function renderExtrasServices() {
    var p = getPackage();
    var svcBox = root.querySelector('[data-render="services"]');
    if (!svcBox) return;
    if (!p) {
      svcBox.innerHTML = '<p class="muted">' + esc(t('Выберите цель поездки.')) + '</p>';
      return;
    }
    var hub = getHub();
    var allowed = p.services;
    var ascent = !!(p && p.ascent);
    var checked = {};
    form.querySelectorAll('[name="services[]"]:checked').forEach(function (ch) {
      checked[ch.value] = true;
    });
    var qtys = {};
    form.querySelectorAll('[name^="qty["]').forEach(function (inp) {
      var m = inp.name.match(/^qty\[(.+)\]$/);
      if (m) qtys[m[1]] = inp.value;
    });
    var list = cfg.services.filter(function (s) {
      return serviceMatches(s, selectedRegion, hub, allowed, '!Трансферы', ascent);
    });
    svcBox.innerHTML = (list.length ? '<h3 class="addon-cat">' + esc(t('Ещё услуги')) + '</h3>' : '') + renderServiceList(list);
    list.forEach(function (s) {
      var id = String(s.id);
      if (checked[id]) {
        var ch = form.querySelector('[name="services[]"][value="' + id + '"]');
        if (ch && ch.closest('[data-render="services"]')) ch.checked = true;
      }
      if (qtys[id]) {
        var q = form.querySelector('[name="qty[' + id + ']"]');
        if (q && q.closest('[data-render="services"]')) q.value = qtys[id];
      }
    });
  }

  function renderPackageParts() {
    var p = getPackage();
    var incBox = root.querySelector('[data-render="included"]');
    var upBox = root.querySelector('[data-render="upgrades"]');
    if (!incBox || !upBox) return;

    if (!p) {
      incBox.innerHTML = '';
      upBox.innerHTML = '';
      renderExtrasServices();
      update();
      return;
    }

    incBox.innerHTML = (p.included && p.included.length)
      ? '<h3 class="addon-cat">' + esc(t('Уже включено')) + '</h3><ul class="wizard-included">' + p.included.map(function (item) {
          return '<li>' + esc(item) + '</li>';
        }).join('') + '</ul>'
      : (p.id === 0
        ? '<p class="muted">' + esc(t('Состав программы менеджер предложит после заявки — опишите пожелания на следующем шаге.')) + '</p>' +
          (selectedRegion === 'elbrus'
            ? '<p class="muted">' + esc(t('Подъём на Эльбрус, ратрак и высотное снаряжение есть в готовых программах «с юга» и «с севера». Другую программу восхождения напишите в пожеланиях — её соберёт менеджер.')) + '</p>'
            : '')
        : '');

    if (p.upgrades && p.upgrades.length) {
      upBox.innerHTML = '<h3 class="addon-cat">' + esc(t('Можно сделать комфортнее')) + '</h3><p class="muted" style="margin-bottom:12px">' + esc(t('Базовый вариант уже выбран. Менять не обязательно.')) + '</p>' +
        p.upgrades.map(function (u) {
          return '<h3 class="addon-cat" style="text-transform:none;letter-spacing:0;font-size:16px;color:var(--text)">' + esc(u.title) + '</h3><div class="option-grid">' + u.options.map(function (o, oi) {
            return '<label class="option"><input type="radio" name="upgrades[' + esc(u.key) + ']" value="' + oi + '"' + (oi === 0 ? ' checked' : '') + '>' +
              '<strong>' + esc(o.label) + '</strong>' +
              (o.note ? '<small>' + esc(o.note) + '</small>' : '') +
              '<span class="option__price">' + (Number(o.price) ? '+' + money(o.price) + ' ' + (UNITS[u.unit] || '') : esc(t('Включено'))) + '</span></label>';
          }).join('') + '</div>';
        }).join('');
    } else {
      upBox.innerHTML = '';
    }

    renderExtrasServices();
    update();
  }

  /* ---------- Расчёт ---------- */
  function calc() {
    var p = getPackage();
    var n = people();
    var lines = [];
    var total = 0;
    if (!p || !selectedRegion) return { lines: lines, total: 0, n: n };
    var nights = Math.max(0, (Number(p.days) || 1) - 1);
    var days = Number(p.days) || 1;
    if (p.base_price) {
      var base = p.base_price * n;
      lines.push([p.title + ' × ' + n, base]);
      total += base;
    }
    (p.upgrades || []).forEach(function (u) {
      var r = form.querySelector('[name="upgrades[' + u.key + ']"]:checked');
      if (!r) return;
      var o = u.options[Number(r.value)];
      if (!o || !Number(o.price)) return;
      var q = (u.unit === 'person_night' || u.unit === 'room_night') ? nights : days;
      var c = cost(o.price, u.unit, n, q);
      lines.push([u.title + ': ' + o.label, c]);
      total += c;
    });
    var hub = getHub();
    var allowed = p.services;
    var ascent = !!(p && p.ascent);
    form.querySelectorAll('[name="services[]"]:checked').forEach(function (ch) {
      var s = cfg.services.filter(function (x) { return String(x.id) === ch.value; })[0];
      if (!s || !serviceMatches(s, selectedRegion, hub, allowed, null, ascent)) return;
      var qEl = form.querySelector('[name="qty[' + s.id + ']"]');
      var c = cost(s.price, s.unit, n, qEl ? qEl.value : 1);
      lines.push([s.title, c]);
      total += c;
    });
    return { lines: lines, total: total, n: n };
  }

  function update() {
    var res = calc();
    var box = root.querySelector('[data-render="summary"]');
    var p = getPackage();
    if (!box) return;
    if (!selectedRegion) {
      box.innerHTML = '<p class="muted">' + esc(t('Выберите территорию — здесь появится расчёт.')) + '</p>';
      return;
    }
    if (!p) {
      box.innerHTML = '<p class="muted">' + esc(t('Территория:')) + ' <strong>' + esc(cfg.regions[selectedRegion] || '') + '</strong>. ' + esc(t('Выберите цель поездки.')) + '</p>';
      return;
    }
    var hub = getHub();
    var hubLabel = (cfg.hubs[selectedRegion] || {})[hub] || '';
    var fmtRadio = form.querySelector('[name="request_format"]:checked');
    var fmtLabel = (fmtRadio && fmtRadio.value === 'corporate') ? t('Командный выезд') : t('Частная группа');
    var head = '<p class="muted" style="margin-bottom:12px">' + esc(cfg.regions[selectedRegion] || '') +
      (hubLabel ? ' · ' + esc(hubLabel) : '') + ' · ' + esc(fmtLabel) + '</p>';
    box.innerHTML = head + '<ul>' + res.lines.map(function (l) {
      return '<li><span>' + esc(l[0]) + '</span><strong>' + money(l[1]) + '</strong></li>';
    }).join('') + '</ul>' +
      '<div class="summary__total"><span>' + esc(t('Ориентировочно')) + '</span><strong>' + (res.total ? '≈ ' + money(res.total) : esc(t('по запросу'))) + '</strong></div>' +
      '<p class="form-note" style="margin-top:12px">' + esc(t('Точную стоимость менеджер подтвердит в течение рабочего дня. Цена зависит от дат и наличия мест.')) + '</p>';
    var hidden = form.querySelector('[name="estimate"]');
    if (hidden) hidden.value = Math.round(res.total);
  }

  /* ---------- Срок программы ---------- */
  function programDays() {
    var p = getPackage();
    if (!p || !p.id) return 0;
    return Math.max(0, Number(p.days) || 0);
  }

  function addDays(iso, n) {
    var p = String(iso).split('-');
    if (p.length < 3) return iso;
    var d = new Date(Date.UTC(Number(p[0]), Number(p[1]) - 1, Number(p[2])));
    d.setUTCDate(d.getUTCDate() + n);
    var m = d.getUTCMonth() + 1;
    var day = d.getUTCDate();
    return d.getUTCFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (day < 10 ? '0' : '') + day;
  }

  function minEnd(from, days) {
    if (!from) return '';
    return addDays(from, days > 0 ? days - 1 : 0);
  }

  function formatDate(iso) {
    var p = String(iso).split('-');
    if (p.length < 3) return iso;
    var d = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
    var lang = window.tropaLang === 'en' ? 'en-GB' : 'ru-RU';
    try {
      return d.toLocaleDateString(lang, { day: 'numeric', month: 'long' });
    } catch (err) {
      return iso;
    }
  }

  function syncDates() {
    var note = root.querySelector('[data-render="dates"]');
    var fromEl = form.querySelector('[name="date_from"]');
    var toEl = form.querySelector('[name="date_to"]');
    if (!fromEl || !toEl) return;
    var days = programDays();
    var from = fromEl.value;
    var min = from ? minEnd(from, days) : (fromEl.min || '');
    if (min) toEl.min = min;
    if (days > 0 && from && min && (!toEl.value || toEl.value < min)) toEl.value = min;
    if (!note) return;
    var p = getPackage();
    if (days > 0) {
      note.hidden = false;
      note.textContent = (from && min)
        ? t('Программа занимает %d дн. Конец не раньше %s. Можно дольше — дополнительные дни посчитаем отдельно.').replace('%d', String(days)).replace('%s', formatDate(min))
        : t('Программа занимает %d дн. Укажите начало — конец подставится сам. Короче этой программы выбрать нельзя.').replace('%d', String(days));
    } else if (p) {
      note.hidden = false;
      note.textContent = t('У своего маршрута готового срока нет. Конец не может быть раньше начала.');
    } else {
      note.hidden = true;
      note.textContent = '';
    }
  }

  /* ---------- Навигация ---------- */
  function validateStep(i) {
    var panel = panels[i];
    var ok = true;
    panel.querySelectorAll('.field__error').forEach(function (m) { m.remove(); });
    panel.querySelectorAll('.has-error').forEach(function (m) { m.classList.remove('has-error'); });
    function fail(el, msg) {
      ok = false;
      var holder = el.closest('.field') || el.closest('.consent') || el.closest('.option-grid') || el.closest('.wizard-regions') || panel;
      holder.classList.add('has-error');
      var m = document.createElement('p');
      m.className = 'field__error';
      m.textContent = msg;
      holder.appendChild(m);
    }
    if (i === 0) {
      if (!selectedRegion) fail(regionsBox, t('Выберите территорию'));
      else if (!form.querySelector('[name="package_id"]:checked')) fail(goalsBox, t('Выберите цель поездки'));
    }
    if (i === 1) {
      syncDates();
      var fromEl = form.querySelector('[name="date_from"]');
      var toEl = form.querySelector('[name="date_to"]');
      var from = fromEl ? fromEl.value : '';
      var to = toEl ? toEl.value : '';
      var days = programDays();
      var min = from ? minEnd(from, days) : '';
      if (from && to && to < from) {
        fail(toEl, t('Конец поездки не может быть раньше начала.'));
      } else if (days > 0 && from && (!to || (min && to < min))) {
        fail(toEl || fromEl, t('Эта программа занимает %d дн. Короче выбрать нельзя.').replace('%d', String(days)));
      }
    }
    if (i === 2 && !form.querySelector('[name="hub"]:checked')) {
      fail(root.querySelector('[data-render="hubs"]'), t('Выберите, как добираетесь'));
    }
    panel.querySelectorAll('[required]').forEach(function (el) {
      var v = el.type === 'checkbox' ? el.checked : el.value.trim() !== '';
      if (v && el.type === 'email') v = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value.trim());
      if (v && el.type === 'tel') v = el.value.replace(/\D/g, '').length >= 10;
      if (!v) fail(el, el.dataset.error || t('Заполните это поле'));
    });
    return ok;
  }

  function show(i) {
    current = Math.max(0, Math.min(panels.length - 1, i));
    panels.forEach(function (p, k) { p.classList.toggle('is-active', k === current); });
    stepsNav.forEach(function (s, k) {
      s.classList.toggle('is-active', k === current);
      s.classList.toggle('is-done', k < current);
      if (k === current) s.setAttribute('aria-current', 'step'); else s.removeAttribute('aria-current');
    });
    btnPrev.hidden = current === 0;
    btnNext.hidden = current === panels.length - 1;
    btnSubmit.hidden = current !== panels.length - 1;
    if (current === 1) syncDates();
    goal('wizard_step_' + (current + 1));
    var top = root.getBoundingClientRect().top + window.scrollY - 90;
    if (window.scrollY > top) window.scrollTo({ top: top, behavior: 'smooth' });
  }

  btnNext.addEventListener('click', function () { if (validateStep(current)) show(current + 1); });
  btnPrev.addEventListener('click', function () { show(current - 1); });
  form.addEventListener('submit', function (e) {
    if (!validateStep(current)) { e.preventDefault(); return; }
    btnSubmit.disabled = true;
    btnSubmit.textContent = t('Отправляем…');
  });

  if (regionsBox) {
    regionsBox.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-region]');
      if (!btn) return;
      setRegion(btn.getAttribute('data-region'), false);
    });
  }

  form.addEventListener('change', function (e) {
    var name = e.target.name || '';
    if (name === 'package_id') {
      renderHubs();
      renderPackageParts();
      syncDates();
    } else if (name === 'hub') {
      renderTransfers();
      renderExtrasServices();
      update();
    } else if (name === 'date_from' || name === 'date_to') {
      syncDates();
    } else {
      update();
    }
  });
  form.addEventListener('input', function (e) {
    if (e.target.type === 'number') update();
    if (e.target.name === 'date_from' || e.target.name === 'date_to') syncDates();
  });

  renderRegions();
  renderPackages(false);

  var preset = new URLSearchParams(window.location.search).get('package');
  if (preset) {
    var pid = preset.replace(/\D/g, '');
    var pkg = cfg.packages.filter(function (p) { return String(p.id) === pid; })[0];
    if (pkg && pkg.region) {
      setRegion(pkg.region, false);
      var r = form.querySelector('[name="package_id"][value="' + pid + '"]');
      if (r) { r.checked = true; renderPackageParts(); }
    }
  }

  update();
  show(0);
})();
