/* Только для прототипа: демо-выезды. В WordPress это записи «Выезды» из админки */
window.PROTO = {
  guides: {
    volkov: { name: 'Андрей Волков', initials: 'АВ', role: 'Горный гид, мастер спорта', badges: ['Мастер спорта по альпинизму', 'Инструктор ФАР', 'Спасатель МЧС', '15 лет в горах'],
      about: '27 восхождений на Эльбрус, Казбек, Ленина и Хан-Тенгри. Водит группы с 2011 года, а начинающих любит особенно: «Моя задача — чтобы вы вернулись с вершины счастливыми и вернулись ещё».' },
    sokolova: { name: 'Мария Соколова', initials: 'МС', role: 'Гид по Подмосковью, Байкалу и Алтаю', badges: ['Биолог', 'Первая помощь в дикой природе', '9 лет на маршрутах'],
      about: 'Биолог по образованию, 9 лет водит группы по Подмосковью, Байкалу и Алтаю. Расскажет про каждое растение на тропе и найдёт лучшую точку для заката.' },
    aliev: { name: 'Тимур Алиев', initials: 'ТА', role: 'Гид по Дагестану и Осетии', badges: ['Аттестованный гид', 'Первая помощь', '12 лет на Кавказе'],
      about: 'Родом из Дагестана. Знает тропы, людей и лучшие места для хинкала. Ведёт и спокойные экскурсионные туры, и зимние походы на снегоступах.' },
    kim: { name: 'Олег Ким', initials: 'ОК', role: 'Гид по Камчатке', badges: ['Вулканолог', 'Инструктор-проводник', '10 сезонов на Камчатке'],
      about: 'Вулканолог по образованию. Сезон за сезоном — на Камчатке: Авачинский, Мутновский, Горелый и океан.' }
  },
  departures: [
    { id: 101, title: 'Подмосковье: Звенигород и берег Москвы-реки за 1 день', region: 'Подмосковье', start: '2026-12-05', end: '2026-12-05', km: 16, diff: 1, price: 4900, seats: 14, free: 5, guide: 'sokolova', type: 'Поход', format: 'weekend' },
    { id: 112, title: 'Выходные на Оке и в Поленово: 2 дня с усадьбой и баней', region: 'Подмосковье', start: '2026-12-12', end: '2026-12-13', km: 26, diff: 2, price: 14900, seats: 12, free: 5, guide: 'sokolova', type: 'Поход', format: 'weekend' },
    { id: 105, title: 'Осетия: Цейское ущелье на снегоступах', region: 'Кавказ · Осетия', start: '2026-12-19', end: '2026-12-22', km: 40, diff: 3, price: 39000, seats: 10, free: 6, guide: 'aliev', type: 'Поход' },
    { id: 102, title: 'Новый год в Дагестане: Сулакский каньон и аулы', region: 'Кавказ · Дагестан', start: '2026-12-31', end: '2027-01-06', km: 30, diff: 1, price: 54000, seats: 16, free: 3, guide: 'aliev', type: 'Праздничный' },
    { id: 106, title: 'Рождественский Алтай: Чемал и Катунь', region: 'Алтай', start: '2027-01-05', end: '2027-01-10', km: 45, diff: 2, price: 62000, seats: 12, free: 12, guide: 'sokolova', type: 'Актив-тур' },
    { id: 103, title: 'Лёд Байкала: Ольхон и бухты Малого моря', region: 'Байкал', start: '2027-02-14', end: '2027-02-19', km: 50, diff: 2, price: 78000, seats: 12, free: 10, guide: 'sokolova', type: 'Актив-тур' },
    { id: 107, title: 'Лёд Байкала: Ольхон и бухты Малого моря', region: 'Байкал', start: '2027-03-07', end: '2027-03-12', km: 50, diff: 2, price: 78000, seats: 12, free: 0, guide: 'sokolova', type: 'Актив-тур' },
    { id: 108, title: 'День рождения клуба: праздничный выезд в Дагестан', region: 'Дагестан', start: '2027-03-20', end: '2027-03-22', km: 28, diff: 1, price: 14900, seats: 40, free: 21, guide: 'aliev', type: 'Праздничный' },
    { id: 104, title: 'Восхождение на Эльбрус с юга', region: 'Эльбрус', start: '2027-07-12', end: '2027-07-20', km: 0, height: '5 642 м', diff: 4, price: 89000, seats: 10, free: 0, guide: 'volkov', assistant: 'sokolova', type: 'Восхождение', format: 'summit' },
    { id: 109, title: 'Восхождение на Эльбрус с юга', region: 'Эльбрус', start: '2027-08-02', end: '2027-08-10', km: 0, height: '5 642 м', diff: 4, price: 89000, seats: 10, free: 7, guide: 'volkov', assistant: 'sokolova', type: 'Восхождение', format: 'summit' },
    { id: 111, title: 'КМВ и Приэльбрусье: треккинг налегке от Бештау до Чегета', region: 'Кавказ · КМВ', start: '2027-05-01', end: '2027-05-05', km: 48, diff: 2, price: 58000, seats: 12, free: 6, guide: 'volkov', assistant: 'sokolova', type: 'Актив-тур', format: 'mountains' },
    { id: 110, title: 'Камчатка: вулканы и Тихий океан', region: 'Камчатка', start: '2027-08-14', end: '2027-08-24', km: 70, diff: 3, price: 165000, seats: 12, free: 9, guide: 'kim', type: 'Актив-тур', format: 'mountains' }
  ]
};

(function () {
  var MON = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
  var MON_S = ['янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
  var MON_N = ['Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'];
  var DIFF = ['', 'Легко', 'Нормально', 'Средне', 'Сложно', 'Очень сложно'];
  function d(s) { var p = s.split('-'); return new Date(+p[0], p[1] - 1, +p[2]); }
  function days(a, b) { return Math.round((d(b) - d(a)) / 864e5) + 1; }
  function plural(n, f) { var m10 = n % 10, m100 = n % 100; return n + ' ' + (m10 === 1 && m100 !== 11 ? f[0] : m10 >= 2 && m10 <= 4 && (m100 < 10 || m100 >= 20) ? f[1] : f[2]); }
  function money(n) { return n.toLocaleString('ru-RU').replace(/,/g, ' ') + ' ₽'; }
  function range(a, b) {
    var x = d(a), y = d(b);
    if (x.getMonth() === y.getMonth()) return x.getDate() + '–' + y.getDate() + ' ' + MON[y.getMonth()];
    return x.getDate() + ' ' + MON_S[x.getMonth()] + ' – ' + y.getDate() + ' ' + MON_S[y.getMonth()];
  }
  function diffHtml(n) {
    var dots = '';
    for (var i = 1; i <= 5; i++) dots += '<i' + (i <= n ? ' class="on"' : '') + '></i>';
    return '<li class="chip diff"><span class="diff__dots" aria-hidden="true">' + dots + '</span>' + DIFF[n] + '</li>';
  }
  function seatsHtml(dep) {
    if (dep.free <= 0) return '<span class="seats seats--full">Группа собрана · лист ожидания</span>';
    if (dep.free <= 3) return '<span class="seats seats--low">Осталось ' + plural(dep.free, ['место', 'места', 'мест']) + '</span>';
    return '<span class="seats">' + plural(dep.free, ['место', 'места', 'мест']) + '</span>';
  }
  function depHtml(dep, opts) {
    opts = opts || {};
    var g = window.PROTO.guides[dep.guide];
    var chips = (dep.km ? '<li class="chip">' + dep.km + ' км</li>' : '') + (dep.height ? '<li class="chip">' + dep.height + '</li>' : '') +
      diffHtml(dep.diff) + (opts.noGuide ? '' : '<li class="chip chip--guide">Гид: <a href="team.html?guide=' + dep.guide + '#guide">' + g.name + '</a></li>') +
      (dep.assistant && window.PROTO.guides[dep.assistant] ? '<li class="chip chip--guide">Второй гид: <a href="team.html?guide=' + dep.assistant + '#guide">' + window.PROTO.guides[dep.assistant].name + '</a></li>' : '') +
      '<li class="chip">' + dep.type + '</li>';
    var href = 'tour.html?book=' + dep.id + '#book';
    var btn = dep.free > 0
      ? '<a class="btn btn--accent btn--sm" href="' + href + '">Забронировать</a>'
      : '<a class="btn btn--sm" href="' + href + '">В лист ожидания</a>';
    return '<article class="dep"><div class="dep__date"><span class="dep__day">' + String(d(dep.start).getDate()).padStart(2, '0') +
      '</span><span class="dep__mon">' + MON_S[d(dep.start).getMonth()] + '</span><span class="dep__len">' + plural(days(dep.start, dep.end), ['день', 'дня', 'дней']) +
      '</span></div><div class="dep__body"><div class="dep__region">' + dep.region + '</div><h3 class="dep__title"><a href="tour.html">' + dep.title +
      '</a></h3><ul class="chips">' + chips + '</ul></div><div class="dep__side">' + seatsHtml(dep) + '<div class="price">от ' + money(dep.price) + '</div>' + btn + '</div></article>';
  }
  function groupByMonth(list) {
    var out = [], map = {};
    list.forEach(function (dep) {
      var x = d(dep.start), k = x.getFullYear() + '-' + x.getMonth();
      if (!map[k]) { map[k] = { y: x.getFullYear(), m: x.getMonth(), items: [] }; out.push(map[k]); }
      map[k].items.push(dep);
    });
    return out;
  }
  function listHtml(list, opts) {
    if (!list.length) return '<div class="empty-state">По выбранным условиям выездов пока нет. Попробуйте изменить фильтры или <a href="index.html#request">напишите нам</a>.</div>';
    return groupByMonth(list).map(function (g) {
      return '<section class="schedule-month"><h2 class="schedule-month__title">' + MON_N[g.m] + ' ' + g.y + ' <small>' + plural(g.items.length, ['выезд', 'выезда', 'выездов']) + '</small></h2>' +
        g.items.map(function (x) { return depHtml(x, opts); }).join('') + '</section>';
    }).join('');
  }
  function gridHtml(list) {
    return groupByMonth(list).map(function (g) {
      var first = new Date(g.y, g.m, 1), shift = (first.getDay() + 6) % 7, total = new Date(g.y, g.m + 1, 0).getDate();
      var cells = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс'].map(function (w) { return '<div class="cal__wd">' + w + '</div>'; }).join('');
      for (var i = 0; i < shift; i++) cells += '<div class="cal__day is-empty"></div>';
      var listHtml = '';
      for (var day = 1; day <= total; day++) {
        var items = g.items.filter(function (x) { return d(x.start).getDate() === day; });
        var ev = items.map(function (x) { return '<a class="cal__ev" href="tour.html" title="' + x.title + '">' + x.title + '</a>'; }).join('');
        listHtml += items.map(function (x) { return '<li><a href="tour.html"><b>' + day + '</b> <span>' + x.title + '</span></a></li>'; }).join('');
        cells += '<div class="cal__day' + (ev ? ' has-ev' : '') + '"><span class="cal__num">' + day + '</span>' + ev + '</div>';
      }
      return '<section class="cal__month"><h2 class="schedule-month__title">' + MON_N[g.m] + ' ' + g.y + '</h2><div class="cal__grid">' + cells + '</div><ul class="cal__list">' + listHtml + '</ul></section>';
    }).join('');
  }
  window.PROTO.render = { listHtml: listHtml, gridHtml: gridHtml, range: range, money: money, plural: plural, seatsHtml: seatsHtml, days: days, DIFF: DIFF };
})();
