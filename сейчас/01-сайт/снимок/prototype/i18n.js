/* Только для прототипа: язык сайта (RU / EN). В WordPress это делает tropa-core (i18n.php).
   Порядок выбора языка: ?lang=xx в адресе → сохранённый выбор (localStorage 'tropa-lang') → язык браузера → русский.
   Словарь — i18n-en.js (подключается раньше этого файла). Перевод идёт по тексту страницы,
   включая то, что скрипты дорисовывают позже (MutationObserver). */
(function () {
  'use strict';

  var SUPPORTED = ['ru', 'en'];
  var KEY = 'tropa-lang';

  function load() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
  function save(v) { try { localStorage.setItem(KEY, v); } catch (e) {} }

  function detect() {
    var q = (new URLSearchParams(location.search).get('lang') || '').toLowerCase();
    if (SUPPORTED.indexOf(q) !== -1) { save(q); return q; }
    var s = load();
    if (SUPPORTED.indexOf(s) !== -1) return s;
    var langs = navigator.languages && navigator.languages.length ? navigator.languages : [navigator.language || ''];
    var found = 'ru';
    for (var i = 0; i < langs.length; i++) {
      var p = String(langs[i] || '').toLowerCase().split('-')[0];
      if (SUPPORTED.indexOf(p) !== -1) { found = p; break; }
    }
    save(found);
    return found;
  }

  var lang = detect();
  document.documentElement.lang = lang;
  window.tropaProtoLang = lang;

  window.tropaProtoSetLang = function (l) {
    if (SUPPORTED.indexOf(l) === -1) return;
    save(l);
    var u = new URL(location.href);
    if (l === 'ru') u.searchParams.delete('lang'); else u.searchParams.set('lang', l);
    var next = u.toString();
    if (next === location.href) location.reload(); else location.href = next;
  };

  var data = window.TROPA_PROTO_I18N || {};
  var dict = lang === 'ru' ? null : (data[lang] || {});
  var patterns = data.patterns || [];
  var months = data.months || null;
  var has = Object.prototype.hasOwnProperty;
  var CYR = /[А-Яа-яЁё]/;
  var cache = {};

  function exact(s) {
    if (has.call(dict, s)) return dict[s];
    var n = s.replace(/\s+/g, ' ').trim();
    if (n !== s && has.call(dict, n)) return dict[n];
    return null;
  }

  function byPattern(s) {
    for (var i = 0; i < patterns.length; i++) {
      var re = patterns[i][0], to = patterns[i][1];
      var m = s.match(re);
      if (!m) continue;
      var r = typeof to === 'function' ? to(m, T) : s.replace(re, to);
      if (r !== s) return r;
    }
    return null;
  }

  /* Строка только из чисел и названий месяцев: «12–20 июля», «31 дек – 6 янв», «Декабрь 2026» */
  function byMonths(s) {
    if (!months) return null;
    var ok = true, any = false;
    var out = s.replace(/[А-Яа-яЁё]+/g, function (w) {
      if (has.call(months, w)) { any = true; return months[w]; }
      ok = false;
      return w;
    });
    return ok && any ? out : null;
  }

  /* Склеенные строки: «Кавказ · Дагестан», «Гид: Мария Соколова», «Название × 2» */
  var SEPS = [' · ', ' — ', ': ', ' × '];
  function composite(s, from) {
    for (var i = from; i < SEPS.length; i++) {
      if (s.indexOf(SEPS[i]) === -1) continue;
      var changed = false;
      var out = s.split(SEPS[i]).map(function (p) {
        if (!CYR.test(p)) return p;
        var r = exact(p);
        if (r == null) r = byPattern(p);
        if (r == null) r = byMonths(p);
        if (r == null) r = composite(p, i + 1);
        if (r == null) return p;
        changed = true;
        return r;
      }).join(SEPS[i]);
      if (changed) return out;
    }
    return null;
  }

  function T(s) {
    if (!dict || !s || !CYR.test(s)) return s;
    if (has.call(cache, s)) return cache[s];
    var r = exact(s);
    if (r == null) r = byPattern(s);
    if (r == null) r = byMonths(s);
    if (r == null) r = composite(s, 0);
    if (r == null) r = s;
    cache[s] = r;
    return r;
  }
  window.tropaT = T;

  if (!dict) return;
  window.tropaI18n = dict;

  var SKIP = 'script,style,textarea,code,noscript';
  var ATTRS = ['placeholder', 'aria-label', 'title', 'alt', 'data-error', 'data-success', 'label', 'content', 'value'];
  var ATTR_SEL = ATTRS.map(function (a) { return '[' + a + ']'; }).join(',');

  function trText(node) {
    var v = node.nodeValue;
    if (!v || !CYR.test(v)) return;
    var p = node.parentElement;
    if (p && p.closest(SKIP)) return;
    var t = v.trim();
    var r = T(t);
    if (r === t) return;
    node.nodeValue = v.match(/^\s*/)[0] + r + v.match(/\s*$/)[0];
  }

  function trAttr(el, a) {
    if (a === 'value' && !(el.tagName === 'INPUT' && /^(submit|button|reset)$/i.test(el.type))) return;
    if (a === 'content' && !(el.tagName === 'META' && /^description$/i.test(el.getAttribute('name') || ''))) return;
    if (a === 'label' && el.tagName !== 'OPTGROUP' && el.tagName !== 'OPTION') return;
    var v = el.getAttribute(a);
    if (!v || !CYR.test(v)) return;
    var t = v.trim();
    var r = T(t);
    if (r !== t) el.setAttribute(a, r);
  }

  function trAttrs(el) {
    for (var i = 0; i < ATTRS.length; i++) if (el.hasAttribute(ATTRS[i])) trAttr(el, ATTRS[i]);
  }

  /* Внутренние ссылки на страницы прототипа сохраняют ?lang=en */
  var PAGE_RE = /^([\w\-]+\.html)(\?[^#]*)?(#.*)?$/;
  function fixLink(a) {
    var h = a.getAttribute('href');
    var m = h && h.match(PAGE_RE);
    if (!m || /[?&]lang=/.test(m[2] || '')) return;
    a.setAttribute('href', m[1] + (m[2] ? m[2] + '&' : '?') + 'lang=' + lang + (m[3] || ''));
  }
  function fixForm(f) {
    if ((f.getAttribute('method') || '').toLowerCase() !== 'get' || !PAGE_RE.test(f.getAttribute('action') || '')) return;
    if (f.querySelector('input[name="lang"]')) return;
    var i = document.createElement('input');
    i.type = 'hidden'; i.name = 'lang'; i.value = lang;
    f.appendChild(i);
  }

  function trTree(root) {
    if (root.nodeType === 3) { trText(root); return; }
    if (root.nodeType !== 1) return;
    trAttrs(root);
    root.querySelectorAll(ATTR_SEL).forEach(trAttrs);
    if (root.tagName === 'A' && root.hasAttribute('href')) fixLink(root);
    root.querySelectorAll('a[href]').forEach(fixLink);
    if (root.tagName === 'FORM') fixForm(root);
    root.querySelectorAll('form').forEach(fixForm);
    if (root.matches(SKIP)) return;
    var w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
    var list = [], n;
    while ((n = w.nextNode())) list.push(n);
    list.forEach(trText);
  }

  /* Свои изменения тоже попадают в наблюдатель, но повторный перевод уже английского текста ничего не меняет */
  var mo = new MutationObserver(function (records) {
    records.forEach(function (r) {
      if (r.type === 'childList') {
        for (var i = 0; i < r.addedNodes.length; i++) trTree(r.addedNodes[i]);
      } else if (r.type === 'characterData') {
        trText(r.target);
      } else if (r.type === 'attributes' && r.target.nodeType === 1) {
        trAttr(r.target, r.attributeName);
      }
    });
  });
  mo.observe(document.documentElement, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS });

  trTree(document.documentElement);
  document.title = T(document.title);
  document.addEventListener('DOMContentLoaded', function () {
    trTree(document.documentElement);
    document.title = T(document.title);
  });
})();
