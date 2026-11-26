/*
 * Только для проверки прототипа: автоматические замеры удобства страницы.
 * Запуск в консоли браузера на любой странице прототипа:
 *   var s=document.createElement('script');s.src='qa-audit.js';s.onload=function(){console.table(tropaAudit())};document.body.appendChild(s);
 * Что проверяет: размер кнопок и ссылок (минимум 44 точки на телефоне), мелкий шрифт (меньше 14),
 * контраст текста по WCAG AA, горизонтальную прокрутку, наложение плавающих элементов,
 * одинаковую высоту карточек в ряду, вложенные ссылки, подписи полей, alt у картинок, порядок заголовков.
 */
window.tropaAudit = function () {
  var W = innerWidth, out = { width: W, theme: document.documentElement.dataset.theme };
  function vis(el) {
    var r = el.getBoundingClientRect(), s = getComputedStyle(el);
    return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.display !== 'none' && !el.closest('[hidden]');
  }
  function name(el) {
    var t = (el.innerText || el.value || el.getAttribute('aria-label') || el.getAttribute('name') || '').trim().replace(/\s+/g, ' ').slice(0, 40);
    var c = typeof el.className === 'string' && el.className.trim() ? '.' + el.className.trim().split(/\s+/).join('.') : '';
    return el.tagName.toLowerCase() + c + ' "' + t + '"';
  }
  function ownText(el) { return [].some.call(el.childNodes, function (n) { return n.nodeType === 3 && n.textContent.trim().length > 1; }); }

  /* Размер нажимаемых элементов. Ссылки внутри текста не считаются: для них действует исключение WCAG 2.5.8. */
  var minT = W <= 760 ? 44 : 24, small = [], heights = {};
  document.querySelectorAll('a,button,input:not([type=hidden]),select,textarea,summary').forEach(function (el) {
    if (!vis(el) || el.classList.contains('skip-link') || el.classList.contains('proto-admin-link')) return;
    var r = el.getBoundingClientRect(), s = getComputedStyle(el);
    if (el.tagName === 'A' && s.display === 'inline' && el.closest('p,li,label,span,small,.breadcrumbs,.footer-bottom')) return;
    if (el.matches('.btn,button,select,input:not([type=checkbox]):not([type=radio])')) { var k = Math.round(r.height); heights[k] = (heights[k] || 0) + 1; }
    if (el.type === 'checkbox' || el.type === 'radio') {
      var lab = el.closest('label');
      if (lab && lab.getBoundingClientRect().height < minT && W <= 760) small.push(name(lab) + ' ' + Math.round(lab.getBoundingClientRect().height) + ' высота строки с галочкой');
      return;
    }
    if (el.tagName === 'A' && el.closest('.main-nav') && W <= 920 && !document.body.classList.contains('menu-open')) return;
    if (r.height < minT || r.width < minT) small.push(name(el) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height));
  });
  out.smallTargets = small;
  out.controlHeights = heights;

  var fonts = [], seen = {};
  document.querySelectorAll('body *').forEach(function (el) {
    if (!vis(el) || !ownText(el) || el.closest('.logo,.proto-admin-link,.screen-reader-text')) return;
    var fs = parseFloat(getComputedStyle(el).fontSize);
    if (fs < 14) { var k = name(el).replace(/ ".*/, '') + ' ' + fs + 'px'; if (!seen[k]) { seen[k] = 1; fonts.push(k + ' — ' + name(el).replace(/^[^"]*/, '')); } }
  });
  out.smallFonts = fonts;

  function rgb(c) { var m = c.match(/rgba?\(([^)]+)\)/); if (!m) return null; var p = m[1].split(/[ ,\/]+/).filter(Boolean).map(Number); return { r: p[0], g: p[1], b: p[2], a: p.length > 3 ? p[3] : 1 }; }
  function lum(c) { return [c.r, c.g, c.b].map(function (v) { v /= 255; return v <= .03928 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4); }).reduce(function (a, v, i) { return a + v * [.2126, .7152, .0722][i]; }, 0); }
  function bgOf(el) {
    while (el) {
      var s = getComputedStyle(el);
      if (el.matches('.hero,.region-card,.cta-band,.has-hero:not(.is-scrolled) .site-header')) return 'img';
      if (s.backgroundImage !== 'none') return 'img';
      var c = rgb(s.backgroundColor); if (c && c.a > .6) return c;
      el = el.parentElement;
    }
    return { r: 255, g: 255, b: 255, a: 1 };
  }
  var low = [], seen2 = {};
  document.querySelectorAll('body *').forEach(function (el) {
    if (!vis(el) || !ownText(el)) return;
    if (el.closest(':disabled, [aria-disabled="true"]')) return; // WCAG 1.4.3: неактивные элементы не проверяются
    var s = getComputedStyle(el), fg = rgb(s.color), bg = bgOf(el);
    if (bg === 'img' || !fg) return;
    var L1 = lum(fg), L2 = lum(bg), ratio = (Math.max(L1, L2) + .05) / (Math.min(L1, L2) + .05);
    var fs = parseFloat(s.fontSize), bold = +s.fontWeight >= 700, need = (fs >= 24 || (fs >= 18.66 && bold)) ? 3 : 4.5;
    var dim = false, p = el;
    while (p) { if (parseFloat(getComputedStyle(p).opacity) < .99 && !p.classList.contains('reveal')) { dim = true; } p = p.parentElement; }
    if (ratio < need || dim) { var k = name(el) + ' ' + ratio.toFixed(2) + (dim ? ' (полупрозрачный)' : ''); if (!seen2[k]) { seen2[k] = 1; low.push(k); } }
  });
  out.lowContrast = low;

  out.horizontalOverflow = Math.max(0, document.documentElement.scrollWidth - W);
  var fx = [].filter.call(document.querySelectorAll('.msg-fab,.sticky-cta,.cookie-banner'), vis).map(function (el) { return { n: el.className, r: el.getBoundingClientRect() }; });
  var ov = [];
  for (var i = 0; i < fx.length; i++) for (var j = i + 1; j < fx.length; j++) {
    var a = fx[i].r, b = fx[j].r;
    if (a.left < b.right && b.left < a.right && a.top < b.bottom && b.top < a.bottom) ov.push(fx[i].n + ' × ' + fx[j].n);
  }
  out.fixedOverlap = ov;

  var rows = [];
  document.querySelectorAll('.grid,.features,.option-grid,.incl,.news-grid').forEach(function (g) {
    var byTop = {};
    [].filter.call(g.children, vis).forEach(function (k) { var r = k.getBoundingClientRect(), t = Math.round(r.top); (byTop[t] = byTop[t] || []).push(Math.round(r.height)); });
    Object.keys(byTop).forEach(function (t) { var h = byTop[t]; if (h.length > 1 && Math.max.apply(0, h) - Math.min.apply(0, h) > 2) rows.push(g.className + ': ' + h.join(' / ')); });
  });
  out.unevenRows = rows;
  out.nestedInteractive = [].map.call(document.querySelectorAll('a a, a button, button a, button button, label label'), name);
  out.noLabel = [].filter.call(document.querySelectorAll('input:not([type=hidden]),select,textarea'), function (el) {
    return vis(el) && !(el.closest('label') || (el.id && document.querySelector('label[for="' + el.id + '"]')) || el.getAttribute('aria-label'));
  }).map(name);
  out.imgNoAlt = [].map.call(document.querySelectorAll('img:not([alt])'), function (el) { return el.src.split('/').pop(); });
  var hl = [].map.call(document.querySelectorAll('h1,h2,h3,h4,h5,h6'), function (h) { return +h.tagName[1]; }), skips = [];
  for (var n = 1; n < hl.length; n++) if (hl[n] - hl[n - 1] > 1) skips.push(hl[n - 1] + '→' + hl[n]);
  out.headingSkips = skips;
  out.h1 = hl.filter(function (x) { return x === 1; }).length;
  return out;
};
