/* Только для прототипа: макет админки. Логика текста повторяет tropa_tg_compose() и tropa_tg_digest_text() из telegram-channel.php */
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var FOOTER = '#крутаятропа #непопрямой #походы';
  var state = { status: 'draft', sent: false, log: [] };

  /* ---------- Вкладки ---------- */
  function show(tab) {
    document.querySelectorAll('.wp-screen').forEach(function (s) { s.classList.toggle('is-active', s.dataset.screen === tab); });
    document.querySelectorAll('.wp-tabs [role="tab"]').forEach(function (b) { b.setAttribute('aria-selected', b.dataset.tab === tab ? 'true' : 'false'); });
  }
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-tab]');
    if (!t) return;
    e.preventDefault();
    show(t.dataset.tab);
  });

  /* ---------- Текст поста ---------- */
  function esc(s) { return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
  function words(s, n) { var w = s.trim().split(/\s+/); return w.length > n ? w.slice(0, n).join(' ') + '…' : s.trim(); }
  function compose() {
    var title = $('f-title').value.trim();
    var custom = $('tg-text').value.trim();
    var body = custom || $('f-excerpt').value.trim() || words($('f-content').value, 45);
    var limit = $('tg-photo').checked ? 1024 : 4096;
    var room = limit - title.length - FOOTER.length - 4;
    if (body.length > room) body = body.slice(0, Math.max(0, room - 1)).trim() + '…';
    var len = title.length + body.length + FOOTER.length + 4;
    return { html: '<b>' + esc(title) + '</b>\n\n' + esc(body) + '\n\n' + esc(FOOTER), len: len, limit: limit };
  }
  function render() {
    var m = compose();
    $('pv-text').innerHTML = m.html;
    $('pv-photo').hidden = !$('tg-photo').checked;
    $('tg-count').textContent = 'Длина поста: ' + m.len + ' из ' + m.limit + ' знаков' + (m.limit === 1024 ? ' (подпись к фото)' : '');
  }
  ['f-title', 'f-content', 'f-excerpt', 'tg-text', 'tg-photo'].forEach(function (id) { $(id).addEventListener('input', render); });

  /* ---------- Публикация и отправка ---------- */
  function now() {
    var d = new Date();
    function p(n) { return String(n).padStart(2, '0'); }
    return p(d.getDate()) + '.' + p(d.getMonth() + 1) + '.' + d.getFullYear() + ' ' + p(d.getHours()) + ':' + p(d.getMinutes());
  }
  function notice(box, ok, text) {
    box.hidden = false;
    box.className = 'wp-notice ' + (ok ? 'wp-notice--ok' : 'wp-notice--error');
    box.setAttribute('role', 'status');
    box.textContent = text;
  }
  function log(text) {
    state.log.unshift(now() + ' — ' + text);
    $('tg-log-wrap').hidden = false;
    $('tg-log').innerHTML = state.log.map(function (l) { return '<li>' + esc(l) + '</li>'; }).join('');
    var row = document.createElement('tr');
    row.innerHTML = '<td>' + now() + '</td><td>' + esc($('f-title').value) + '</td><td class="ok">' + esc(text) + '</td><td>Вы</td>';
    $('journal').prepend(row);
  }
  function busy(btn, on) {
    btn.disabled = on;
    if (on) { btn.dataset.label = btn.textContent; btn.textContent = 'Отправляем…'; } else if (btn.dataset.label) { btn.textContent = btn.dataset.label; }
  }
  function send(btn, action, done) {
    busy(btn, true);
    setTimeout(function () {
      busy(btn, false);
      state.sent = true;
      $('pv-time').textContent = new Date().toTimeString().slice(0, 5);
      $('pv-views').textContent = '1 просмотр';
      log(action);
      notice($('tg-notice'), true, done);
      sync();
    }, 900);
  }
  function sync() {
    var published = state.status === 'publish';
    $('post-status').textContent = published ? 'Опубликовано' : 'Черновик';
    $('btn-publish').textContent = published ? 'Обновить' : 'Опубликовать';
    $('btn-save').hidden = published;
    $('tg-sent').hidden = !state.sent;
    $('tg-check-wrap').hidden = state.sent;
    $('tg-send-label').textContent = published ? 'Отправить в Телеграм при сохранении' : 'Отправить в Телеграм при публикации';
    $('tg-actions').hidden = !published;
    $('tg-now').hidden = state.sent;
    $('tg-update').hidden = !state.sent;
    $('tg-resend').hidden = !state.sent;
  }

  $('btn-save').addEventListener('click', function () { notice($('tg-notice'), true, 'Черновик сохранён. Пост уйдёт в канал, когда вы опубликуете новость.'); });
  $('btn-publish').addEventListener('click', function () {
    var wasDraft = state.status !== 'publish';
    state.status = 'publish';
    sync();
    if (!state.sent && $('tg-send').checked) {
      send($('btn-publish'), 'Отправлено', 'Новость опубликована на сайте и в Telegram-канале.');
    } else if (wasDraft) {
      notice($('tg-notice'), true, 'Новость опубликована на сайте. В канал не отправлялась — нажмите «Отправить сейчас», если нужно.');
    } else {
      notice($('tg-notice'), true, state.sent ? 'Изменения сохранены на сайте. Чтобы поправить пост в канале, нажмите «Обновить пост в канале».' : 'Изменения сохранены.');
    }
  });
  $('tg-now').addEventListener('click', function () { send(this, 'Отправлено', 'Готово: пост опубликован в канале.'); });
  $('tg-update').addEventListener('click', function () { send(this, 'Пост обновлён', 'Готово: пост в канале обновлён.'); });
  $('tg-resend').addEventListener('click', function () {
    if (confirm('Опубликовать новость в канале ещё раз новым постом?')) send(this, 'Отправлено повторно', 'Готово: пост опубликован ещё раз.');
  });
  $('tg-open').addEventListener('click', function (e) { e.preventDefault(); document.querySelector('.phone').scrollIntoView({ behavior: 'smooth', block: 'center' }); });

  /* ---------- Расписание на месяц ---------- */
  var R = window.PROTO.render;
  var MON_N = ['январь', 'февраль', 'март', 'апрель', 'май', 'июнь', 'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь'];
  var months = {};
  window.PROTO.departures.forEach(function (x) { months[x.start.slice(0, 7)] = true; });
  $('dg-month').innerHTML = Object.keys(months).sort().map(function (k) {
    var m = +k.slice(5) - 1;
    return '<option value="' + k + '">' + MON_N[m].charAt(0).toUpperCase() + MON_N[m].slice(1) + ' ' + k.slice(0, 4) + '</option>';
  }).join('');
  function digest() {
    var k = $('dg-month').value, m = +k.slice(5) - 1;
    var lines = ['Расписание на ' + MON_N[m] + ' ' + k.slice(0, 4), ''];
    window.PROTO.departures.filter(function (x) { return x.start.slice(0, 7) === k; }).forEach(function (x) {
      var seats = x.free <= 0 ? 'группа собрана · лист ожидания' : x.free <= 3 ? 'осталось ' + R.plural(x.free, ['место', 'места', 'мест']) : R.plural(x.free, ['место', 'места', 'мест']);
      lines.push(R.range(x.start, x.end) + ' — ' + x.title + ', от ' + R.money(x.price) + ' (' + seats + ')');
    });
    lines.push('', 'Бронь — на сайте, место закрепляется после предоплаты.');
    $('dg-text').value = lines.join('\n');
    digestPreview();
  }
  function digestPreview() {
    var parts = $('dg-text').value.split('\n');
    $('dg-pv').innerHTML = '<b>' + esc(parts.shift() || '') + '</b>\n' + esc(parts.join('\n')) + '\n\n' + esc(FOOTER);
  }
  $('dg-month').addEventListener('change', digest);
  $('dg-text').addEventListener('input', digestPreview);
  $('dg-send').addEventListener('click', function () {
    var btn = this;
    busy(btn, true);
    setTimeout(function () {
      busy(btn, false);
      notice($('dg-notice'), true, 'Расписание опубликовано в канале.');
      var row = document.createElement('tr');
      row.innerHTML = '<td>' + now() + '</td><td>Расписание на месяц</td><td class="ok">Расписание отправлено</td><td>Вы</td>';
      $('journal').prepend(row);
    }, 900);
  });
  $('dg-check').addEventListener('click', function () {
    notice($('dg-notice'), true, 'Всё в порядке: бот @tropa_news_bot может публиковать в канал «Крутая тропа».');
  });

  digest();
  render();
  sync();
})();
