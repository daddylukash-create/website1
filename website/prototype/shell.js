/* Только для прототипа: общая шапка, подвал, кнопки мессенджеров, плашка cookie. В WordPress это header.php / footer.php */
(function () {
  var logo = '<svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" aria-hidden="true"><path d="M3 34 15 12l7 12 5-7 10 17Z"/><path d="M15 12l3 6-3-1-3 1Z" fill="currentColor"/></svg><span>Крутая тропа<small>от прогулки до восхождения</small></span>';
  var tgIcon = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.9 4.3 18.6 20c-.2 1.1-.9 1.4-1.8.9l-5-3.7-2.4 2.3c-.3.3-.5.5-1 .5l.3-5.1 9.3-8.4c.4-.4-.1-.6-.6-.2L5.9 13.6l-5-1.6c-1.1-.3-1.1-1.1.2-1.6L20.5 3c.9-.3 1.7.2 1.4 1.3Z"/></svg>';
  var waIcon = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .5l-.3.5-.4.5c-.1.1-.3.3-.1.6.2.3.8 1.3 1.6 2.1 1.1 1 2 1.3 2.3 1.4.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.7-.1l2 1c.3.1.5.2.5.3.1.2.1.7-.1 1.4Z"/></svg>';
  var maxIcon = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C6.5 2 2 6.2 2 11.5c0 2.6 1.1 5 3 6.7V22l3.6-2c1.1.3 2.2.5 3.4.5 5.5 0 10-4.2 10-9.5S17.5 2 12 2Zm-4 12V9h1.6l2.4 3 2.4-3H16v5h-1.6v-2.8L12 14l-2.4-2.8V14Z"/></svg>';
  var page = document.body.dataset.page || '';
  function cur(p) { return page === p ? ' aria-current="page"' : ''; }
  /* Переключатель языка — та же разметка, что в WordPress (header.php) */
  var lang = window.tropaProtoLang || 'ru';
  function langItem(code, label) {
    return '<li><a href="?lang=' + code + '" hreflang="' + code + '" lang="' + code + '"' + (lang === code ? ' aria-current="true"' : '') + '>' + label + '</a></li>';
  }
  var langMenu = '<details class="lang-menu"><summary aria-label="Язык сайта"><span class="lang-menu__globe" aria-hidden="true">🌐</span>' + lang.toUpperCase() + '</summary><ul>' +
    langItem('ru', 'Русский') + langItem('en', 'English') + '</ul></details>';

  var header =
    '<a class="skip-link screen-reader-text" href="#main">Перейти к содержимому</a>' +
    '<header class="site-header"><div class="container site-header__inner">' +
    '<a class="logo" href="index.html" aria-label="Крутая тропа — на главную">' + logo + '</a>' +
    '<nav class="main-nav" id="main-nav" aria-label="Главное меню"><ul>' +
    '<li><a href="schedule.html"' + cur('schedule') + '>Расписание</a></li>' +
    '<li><a href="index.html#directions">Направления</a></li>' +
    '<li><a href="team.html"' + cur('team') + '>Команда</a></li>' +
    '<li><a href="news.html"' + cur('news') + '>Новости</a></li>' +
    '<li><a href="wizard.html"' + cur('wizard') + '>Свой тур</a></li>' +
    '<li><a href="index.html#contacts">Контакты</a></li>' +
    '</ul></nav><div class="header-actions">' +
    '<a class="header-phone" href="tel:+79000000000">+7 900 000-00-00</a>' + langMenu +
    '<button class="icon-btn theme-toggle" type="button" aria-label="Переключить тему">' +
    '<svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/></svg>' +
    '<svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>' +
    '</button><a class="btn btn--accent btn--sm" href="schedule.html">Выбрать тур</a>' +
    '<button class="icon-btn menu-toggle" type="button" aria-controls="main-nav" aria-expanded="false" aria-label="Меню"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>' +
    '</div></div></header>';

  var footer =
    '<footer class="site-footer"><div class="container"><div class="footer-grid">' +
    '<div><a class="logo" href="index.html">' + logo + '</a><p class="site-footer__about">Походы, восхождения и активные туры по России. Скоро — Грузия, Турция и Киргизия.</p>' +
    '<a class="btn btn--sm btn--tg" href="https://t.me/" target="_blank" rel="noopener">' + tgIcon + 'Наш канал в Telegram</a></div>' +
    '<div><h2 class="site-footer__title">Туры</h2><ul><li><a href="schedule.html">Расписание</a></li><li><a href="index.html#directions">Направления</a></li><li><a href="wizard.html">Индивидуальный тур</a></li></ul></div>' +
    '<div><h2 class="site-footer__title">Клуб</h2><ul><li><a href="team.html">Команда</a></li><li><a href="news.html">Новости</a></li><li><a href="index.html#contacts">Контакты</a></li></ul></div>' +
    '<div><h2 class="site-footer__title">Связаться</h2><ul><li><a href="tel:+79000000000">+7 900 000-00-00</a></li><li><a href="mailto:hello@example.ru">hello@example.ru</a></li><li><a href="https://t.me/">Telegram</a></li><li><a href="https://wa.me/79000000000">WhatsApp</a></li><li><a href="https://max.ru/">MAX</a></li></ul></div>' +
    '</div><div class="footer-bottom"><span>© 2026 «Крутая тропа» (No Flat Club). Не по прямой. ИП Иванов И. И., ИНН 000000000000</span>' +
    '<span><a href="#">Политика обработки ПДн</a> · <a href="#">Согласие на обработку ПДн</a> · <a href="#">Политика cookie</a> · <a href="#" data-cookie-settings>Настройки cookie</a></span>' +
    '<a class="proto-admin-link" href="admin-telegram.html">Макет админки: отправка в Telegram →</a></div></div></footer>' +
    '<div class="msg-fab" role="group" aria-label="Написать в мессенджер">' +
    '<a class="tg" href="https://t.me/" target="_blank" rel="noopener" aria-label="Написать в Telegram">' + tgIcon + '</a>' +
    '<a class="wa" href="https://wa.me/79000000000" target="_blank" rel="noopener" aria-label="Написать в WhatsApp">' + waIcon + '</a>' +
    '<a class="mx" href="https://max.ru/" target="_blank" rel="noopener" aria-label="Написать в MAX">' + maxIcon + '</a></div>' +
    '<div class="sticky-cta"><a class="btn" href="tel:+79000000000">Позвонить</a><a class="btn btn--accent" href="schedule.html">Выбрать тур</a></div>' +
    '<div class="cookie-banner" role="dialog" aria-label="Использование cookie" hidden>' +
    '<p>Мы используем файлы cookie и сервисы аналитики (Яндекс.Метрика), чтобы сайт работал лучше. Подробнее — в <a href="#">политике cookie</a>.</p>' +
    '<ul class="cookie-banner__prefs"><li><label><input type="checkbox" checked disabled> Необходимые — без них сайт не работает</label></li>' +
    '<li><label><input type="checkbox" name="c_analytics"> Аналитика — статистика посещений</label></li>' +
    '<li><label><input type="checkbox" name="c_marketing"> Реклама — показ рекламы тем, кто уже был на сайте</label></li></ul>' +
    '<div class="cookie-banner__actions"><button class="btn btn--accent btn--sm" type="button" data-consent="all">Принять все</button>' +
    '<button class="btn btn--sm" type="button" data-consent="necessary">Только необходимые</button>' +
    '<button class="btn btn--sm" type="button" data-consent="prefs">Настроить</button>' +
    '<button class="btn btn--sm" type="button" data-consent="save">Сохранить</button></div></div>';

  /* Подключается дважды: в начале <body> (шапка) и в конце с data-part="footer" (подвал) */
  var me = document.currentScript;
  if (me && me.dataset.part === 'footer') {
    me.insertAdjacentHTML('beforebegin', footer);
  } else {
    document.body.insertAdjacentHTML('afterbegin', header);
    document.body.classList.add('has-sticky-cta');

    /* Выбор языка запоминается и открывает ту же страницу с ?lang=xx; меню закрывается кликом мимо и Escape */
    document.addEventListener('click', function (e) {
      var a = e.target.closest('.lang-menu a[hreflang]');
      if (a) {
        e.preventDefault();
        if (window.tropaProtoSetLang) window.tropaProtoSetLang(a.getAttribute('hreflang'));
        else window.location.href = a.href;
        return;
      }
      document.querySelectorAll('.lang-menu[open]').forEach(function (d) {
        if (!d.contains(e.target)) d.removeAttribute('open');
      });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      document.querySelectorAll('.lang-menu[open]').forEach(function (d) {
        d.removeAttribute('open');
        var s = d.querySelector('summary');
        if (s) s.focus();
      });
    });
  }
})();
