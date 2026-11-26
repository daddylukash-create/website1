<?php
/**
 * «Тропа → Демо-данные»: наполняет пустой сайт направлениями, гидами, турами, датами,
 * страницами, меню и шаблонами юридических документов.
 */
defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'tropa', 'Демо-данные', 'Демо-данные', 'manage_options', 'tropa-demo', 'tropa_render_demo_page' );
	},
	20
);

function tropa_render_demo_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$done = get_option( 'tropa_demo_done' );
	?>
	<div class="wrap">
		<h1>Демо-данные</h1>
		<?php if ( isset( $_GET['imported'] ) ) : ?>
			<div class="notice notice-success"><p>Готово. Откройте сайт, чтобы посмотреть результат. Тексты, цены и даты — примерные: замените их на свои.</p></div>
		<?php endif; ?>
		<p>Создаёт примеры направлений, гидов, туров с датами выездов, страницы «Главная», «Расписание», «Направления», «Контакты», шаблоны политики и согласия на обработку персональных данных и главное меню.</p>
		<p>Вместе с плагином «Тропа — бронирование» дополнительно: новости, пакеты и услуги конструктора индивидуального тура, страницы «Индивидуальный тур» и «Условия бронирования».</p>
		<?php if ( $done ) : ?>
			<p><strong>Демо-данные уже загружались <?php echo esc_html( $done ); ?>.</strong> Повторная загрузка создаст копии записей.</p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tropa_demo_import">
			<?php wp_nonce_field( 'tropa_demo_import' ); ?>
			<?php submit_button( $done ? 'Загрузить ещё раз' : 'Загрузить демо-данные', 'primary' ); ?>
		</form>
	</div>
	<?php
}

add_action(
	'admin_post_tropa_demo_import',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Недостаточно прав.' );
		}
		check_admin_referer( 'tropa_demo_import' );
		tropa_demo_import();
		update_option( 'tropa_demo_done', current_time( 'mysql' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=tropa-demo&imported=1' ) );
		exit;
	}
);

function tropa_demo_term( $name, $slug, $tax, $desc = '', $parent = 0 ) {
	$existing = get_term_by( 'slug', $slug, $tax );
	if ( $existing ) {
		return (int) $existing->term_id;
	}
	$res = wp_insert_term( $name, $tax, array( 'slug' => $slug, 'description' => $desc, 'parent' => $parent ) );
	return is_wp_error( $res ) ? 0 : (int) $res['term_id'];
}

function tropa_demo_post( $type, $title, $content = '', $meta = array(), $extra = array() ) {
	$id = wp_insert_post(
		array_merge(
			array(
				'post_type'    => $type,
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_content' => $content,
			),
			$extra
		)
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	return (int) $id;
}

/** Текст юридического шаблона с подставленными реквизитами. */
function tropa_legal_template( $name ) {
	$file = TROPA_CORE_DIR . 'templates/legal/' . $name . '.html';
	if ( ! file_exists( $file ) ) {
		return '';
	}
	$html  = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$html  = preg_replace( '/<!--\s*\/?wp:[^>]*-->\s*/', '', $html );
	$years = max( 1, round( (int) tropa_opt( 'retention_days' ) / 365 ) );
	$ga    = tropa_opt( 'ga_enabled' );
	$fill  = function ( $v, $placeholder ) {
		return $v ? $v : '[' . $placeholder . ']';
	};
	return strtr(
		$html,
		array(
			'{site_url}'    => home_url( '/' ),
			'{site}'        => tropa_opt( 'brand_name' ),
			'{legal_name}'  => $fill( tropa_opt( 'legal_name' ), 'название ИП / организации' ),
			'{inn}'         => $fill( tropa_opt( 'legal_inn' ), 'ИНН' ),
			'{ogrn}'        => $fill( tropa_opt( 'legal_ogrn' ), 'ОГРН' ),
			'{address}'     => $fill( tropa_opt( 'address' ), 'адрес' ),
			'{email}'       => $fill( tropa_opt( 'email' ), 'почта' ),
			'{retention}'   => $years . ' ' . tropa_plural( $years, 'года', 'лет', 'лет' ),
			'{version}'     => (string) tropa_opt( 'consent_version' ),
			'{date}'        => wp_date( 'd.m.Y' ),
			'{cross_border}' => $ga ? ', за исключением обезличенных данных сервиса Google Analytics при согласии пользователя на аналитические cookie (уведомление в Роскомнадзор о трансграничной передаче подано)' : '',
			'{ga_note}'     => $ga ? ' и Google Analytics' : '',
		)
	);
}

function tropa_demo_import() {
	/* Направления */
	$r = array();
	$r['elbrus']    = tropa_demo_term( 'Эльбрус', 'elbrus', 'tropa_region', 'Высшая точка России и Европы. Восхождения с юга и севера, акклиматизация, снаряжение в аренду.' );
	$r['kavkaz']    = tropa_demo_term( 'Кавказ', 'kavkaz', 'tropa_region', 'Дагестан, Осетия, Кабардино-Балкария: каньоны, древние аулы, ледники и кавказское гостеприимство.' );
	$r['dagestan']  = tropa_demo_term( 'Дагестан', 'dagestan', 'tropa_region', 'Сулакский каньон, бархан Сарыкум, аулы-призраки.', $r['kavkaz'] );
	$r['osetiya']   = tropa_demo_term( 'Осетия', 'osetiya', 'tropa_region', 'Цейское и Куртатинское ущелья, Даргавс.', $r['kavkaz'] );
	$r['kbr']       = tropa_demo_term( 'Кабардино-Балкария', 'kbr', 'tropa_region', 'Чегем, Безенги, Голубые озёра.', $r['kavkaz'] );
	$r['kamchatka'] = tropa_demo_term( 'Камчатка', 'kamchatka', 'tropa_region', 'Вулканы, гейзеры, медведи и Тихий океан.' );
	$r['baikal']    = tropa_demo_term( 'Байкал', 'baikal', 'tropa_region', 'Прозрачный лёд зимой и Большая Байкальская тропа летом.' );
	$r['altai']     = tropa_demo_term( 'Алтай', 'altai', 'tropa_region', 'Белуха, Мультинские озёра, Катунь и бескрайние долины.' );
	$r['krym']      = tropa_demo_term( 'Крым', 'krym', 'tropa_region', 'Яйлы, каньоны, пещеры и море — круглый год.' );

	$t = array();
	$t['pohod']  = tropa_demo_term( 'Поход', 'pohod', 'tropa_tour_type' );
	$t['aktiv']  = tropa_demo_term( 'Актив-тур', 'aktiv-tur', 'tropa_tour_type' );
	$t['voshod'] = tropa_demo_term( 'Восхождение', 'voshozhdenie', 'tropa_tour_type' );
	$t['prazd']  = tropa_demo_term( 'Праздничный', 'prazdnichnyj', 'tropa_tour_type' );

	/* Гиды */
	$g = array();
	$g['volkov'] = tropa_demo_post(
		'tropa_guide',
		'Андрей Волков',
		'<p>27 восхождений на Эльбрус, а также Казбек, пик Ленина и Хан-Тенгри. Водит группы с 2011 года, а начинающих любит особенно: «Моя задача — чтобы вы вернулись с вершины счастливыми и захотели вернуться ещё».</p>',
		array( 'tropa_role' => 'Горный гид, мастер спорта', 'tropa_experience' => '15 лет в горах', 'tropa_badges' => "Мастер спорта по альпинизму\nИнструктор ФАР\nСпасатель МЧС\nПервая помощь в горах" ),
		array( 'post_excerpt' => '27 восхождений на Эльбрус. Инструктор по альпинизму, спасатель.', 'menu_order' => 1 )
	);
	$g['sokolova'] = tropa_demo_post(
		'tropa_guide',
		'Мария Соколова',
		'<p>Биолог по образованию. Девять лет водит группы по Байкалу, Алтаю и Крыму и рассказывает о природе так, что хочется вернуться.</p>',
		array( 'tropa_role' => 'Гид по Байкалу, Алтаю и Крыму', 'tropa_experience' => '9 лет', 'tropa_badges' => "Биолог, МГУ\nИнструктор детско-юношеского туризма\nПервая помощь" ),
		array( 'post_excerpt' => 'Биолог, 9 лет водит группы по Байкалу, Алтаю и Крыму.', 'menu_order' => 2 )
	);
	$g['aliev'] = tropa_demo_post(
		'tropa_guide',
		'Тимур Алиев',
		'<p>Родом из Дагестана. Знает тропы, людей и лучшие места для хинкала. Организует туры так, что гости уезжают друзьями.</p>',
		array( 'tropa_role' => 'Гид по Дагестану и Осетии', 'tropa_experience' => '8 лет', 'tropa_badges' => "Аттестованный гид-проводник\nПервая помощь" ),
		array( 'post_excerpt' => 'Родом из Дагестана. Знает тропы, людей и лучшие места для хинкала.', 'menu_order' => 3 )
	);
	$g['kim'] = tropa_demo_post(
		'tropa_guide',
		'Олег Ким',
		'<p>Вулканолог. Сезон за сезоном — на Камчатке: от Авачинского до Толбачика.</p>',
		array( 'tropa_role' => 'Гид по Камчатке', 'tropa_experience' => '11 лет', 'tropa_badges' => "Вулканолог\nГид-проводник Камчатского края" ),
		array( 'post_excerpt' => 'Вулканолог по образованию. Сезон за сезоном — на Камчатке.', 'menu_order' => 4 )
	);

	/* Туры */
	$tours = array(
		'elbrus' => array(
			'title'   => 'Восхождение на Эльбрус с юга',
			'excerpt' => 'Классический маршрут на высшую точку Европы с продуманной акклиматизацией и резервным днём.',
			'content' => '<p>Эльбрус — потухший вулкан и высшая точка Европы. Южный маршрут — самый популярный: канатная дорога до 3 850 м, уютный приют, ратрак по желанию. При этом гора остаётся горой: высота, холод и ранний старт требуют подготовки, а её мы берём на себя.</p><p>Тур подойдёт тем, у кого есть опыт походов и кто готов 6–8 часов идти в гору. Опыт работы с кошками не обязателен — научим на месте.</p>',
			'region'  => array( $r['elbrus'] ),
			'type'    => array( $t['voshod'] ),
			'meta'    => array(
				'tropa_price_from' => 89000, 'tropa_days' => 9, 'tropa_distance' => '5 642 м', 'tropa_difficulty' => 4, 'tropa_group_size' => 'до 10 человек',
				'tropa_program'    => "Прилёт и переезд в Приэльбрусье | Встреча группы в Пятигорске, трансфер в Терскол, заселение, знакомство с гидом.\nОбсерватория Терскол, 3 100 м | Первый акклиматизационный выход с видами на обе вершины.\nСклоны Чегета, 3 500 м | Набираем высоту, вечером подгонка кошек и инструктаж.\nПодъём в приют, 3 850 м | Канатная дорога до Гарабаши, выход до 4 200 м.\nСкалы Пастухова, 4 700 м | Главный акклиматизационный выход, отработка техники.\nОтдых и подготовка | Восстанавливаемся и собираем рюкзаки.\nВосхождение, 5 642 м | Старт около 2:00, по желанию ратрак до 5 000 м. 8–12 часов на маршруте.\nРезервный день | На случай непогоды. Если вершина взята — баня и праздничный ужин.\nОтъезд | Трансфер в Пятигорск, вручение сертификатов.",
				'tropa_included'   => "Групповой трансфер Пятигорск — Приэльбрусье — Пятигорск | Микроавтобус на группу. Это не такси из аэропорта и не отдельная встреча каждого рейса.\nОтель в Терсколе, 2-местные номера, завтраки | Простой отель: душ и туалет в номере, заселение по двое. Одноместный номер — только если он свободен и за доплату.\nПриют на 3 850 м, питание на высоте | Общее размещение, удобства на этаже. Горячая еда без выбора меню.\nРабота гидов: 1 гид на 4 участника\nКанатные дороги по программе\nГрупповое снаряжение, аптечка, рации\nРегистрация группы в МЧС",
				'tropa_excluded'   => "Дорога до Пятигорска и обратно | Билеты и дорога до места встречи группы не входят в цену.\nРатрак до 5 000 м — от 7 000 ₽ | Снегоход по желанию в день восхождения. Без него часть пути пешком, она дольше и тяжелее.\nАренда личного снаряжения\nСтраховка для горных видов спорта\nОбеды и ужины в Терсколе",
				'tropa_addons'     => "Ратрак до 5 000 м | По желанию в день восхождения. Место бронируем после предоплаты, это не входит в цену тура. | от 7 000 ₽\nОдноместный номер в Терсколе | Если номер свободен. Скажите менеджеру до выезда. | по запросу",
				'tropa_gear'       => "Высотные ботинки и кошки (можно арендовать)\nПуховка и тёплые варежки\nТреккинговые палки\nСолнцезащитные очки 4 категории",
				'tropa_requirements' => 'Опыт походов, хорошая физическая форма: уверенно проходить 15 км с набором 1 000 м. План тренировок пришлём после бронирования.',
				'tropa_faq'        => "Я никогда не был выше 3 000 м. Справлюсь? | Если вы уверенно ходите в походы и готовы к нагрузке — да. Гид созвонится с вами и даст план тренировок.\nЧто если погода не пустит на вершину? | Для этого есть резервный день. Безопасность для нас важнее вершины.\nМожно приехать раньше или остаться дольше? | Да, добавим отель, трансфер из аэропорта и экскурсии.",
			),
			'deps'    => array( array( 235, 9, 'volkov', 10, 10, 89000 ), array( 256, 9, 'volkov', 10, 3, 89000 ), array( 284, 9, 'volkov', 10, 0, 92000 ) ),
		),
		'dagestan' => array(
			'title'   => 'Новый год в Дагестане: Сулакский каньон и аулы',
			'excerpt' => 'Праздничный тур: каньоны, древние аулы, бархан Сарыкум и новогодний стол по-кавказски.',
			'content' => '<p>Встречаем Новый год в горах Дагестана: прогулка на катере по Сулакскому каньону, аул-призрак Гамсутль, бархан Сарыкум и Дербент. Лёгкие пешие маршруты, уютные гостевые дома и щедрая кавказская кухня.</p>',
			'region'  => array( $r['dagestan'] ),
			'type'    => array( $t['prazd'], $t['aktiv'] ),
			'meta'    => array(
				'tropa_price_from' => 54000, 'tropa_days' => 7, 'tropa_distance' => '30 км', 'tropa_difficulty' => 1, 'tropa_group_size' => 'до 16 человек',
				'tropa_program'    => "Махачкала | Встреча в аэропорту, ужин и знакомство.\nСулакский каньон | Смотровые площадки и катер по бирюзовой воде.\nГамсутль | Пеший подъём к аулу-призраку.\nНовогодняя ночь | Праздничный ужин в горах.\nСарыкум | Самый большой бархан Европы.\nДербент | Крепость Нарын-Кала и старый город.\nОтъезд | Трансфер в аэропорт.",
				'tropa_included'   => "Все трансферы по программе\nГостевые дома и отель в Дербенте\nЗавтраки и ужины, новогодний банкет\nКатер по каньону\nРабота гида",
				'tropa_excluded'   => "Авиабилеты\nОбеды\nСтраховка",
			),
			'deps'    => array( array( 42, 7, 'aliev', 16, 13, 54000 ) ),
		),
		'osetiya' => array(
			'title'   => 'Осетия: Цейское ущелье на снегоступах',
			'excerpt' => 'Зимний поход по заснеженным лесам и ледникам Цея с проживанием в уютной гостинице.',
			'content' => '<p>Цейское ущелье зимой — это сосны в снегу, ледник Сказский и тишина. Ходим радиальными выходами на снегоступах, ночуем в тёплой гостинице.</p>',
			'region'  => array( $r['osetiya'] ),
			'type'    => array( $t['pohod'] ),
			'meta'    => array( 'tropa_price_from' => 39000, 'tropa_days' => 4, 'tropa_distance' => '40 км', 'tropa_difficulty' => 3, 'tropa_group_size' => 'до 10 человек',
				'tropa_included' => "Трансфер из Владикавказа\nГостиница, завтраки и ужины\nАренда снегоступов\nРабота гида", 'tropa_excluded' => "Дорога до Владикавказа\nОбеды" ),
			'deps'    => array( array( 30, 4, 'aliev', 10, 4, 39000 ) ),
		),
		'baikal' => array(
			'title'   => 'Лёд Байкала: Ольхон и бухты Малого моря',
			'excerpt' => 'Прозрачный лёд, ледяные гроты и мыс Хобой. Проживание в тёплой гостинице.',
			'content' => '<p>Прозрачный байкальский лёд, ледяные гроты и сокуи, мыс Хобой и скала Шаманка. Днём — пешие и коньковые маршруты, вечером — баня и омуль.</p>',
			'region'  => array( $r['baikal'] ),
			'type'    => array( $t['aktiv'] ),
			'meta'    => array( 'tropa_price_from' => 78000, 'tropa_days' => 6, 'tropa_distance' => '50 км', 'tropa_difficulty' => 2, 'tropa_group_size' => 'до 12 человек',
				'tropa_included' => "Трансфер Иркутск — Ольхон — Иркутск\nГостиница на Ольхоне\nТрёхразовое питание\nЭкскурсии на УАЗах по льду\nАренда ледоступов\nРабота гида", 'tropa_excluded' => "Авиабилеты до Иркутска\nСтраховка" ),
			'deps'    => array( array( 87, 6, 'sokolova', 12, 2, 78000 ), array( 108, 6, 'sokolova', 12, 12, 78000 ) ),
		),
		'altai' => array(
			'title'   => 'Алтай: Мультинские озёра и Катунь',
			'excerpt' => 'Семь дней среди горных озёр и бирюзовых рек с комфортной турбазой.',
			'content' => '<p>Мультинские озёра, водопады и долина Катуни. Радиальные выходы налегке, проживание на турбазе с баней.</p>',
			'region'  => array( $r['altai'] ),
			'type'    => array( $t['aktiv'] ),
			'meta'    => array( 'tropa_price_from' => 69000, 'tropa_days' => 7, 'tropa_distance' => '65 км', 'tropa_difficulty' => 2, 'tropa_group_size' => 'до 12 человек' ),
			'deps'    => array( array( 220, 7, 'sokolova', 12, 5, 69000 ) ),
		),
		'kamchatka' => array(
			'title'   => 'Камчатка: вулканы и Тихий океан',
			'excerpt' => 'Авачинский и Мутновский вулканы, Халактырский пляж и термальные источники.',
			'content' => '<p>Одиннадцать дней на краю земли: восхождение на Авачинский вулкан, кратер Мутновского, чёрный песок Халактырского пляжа и горячие источники.</p>',
			'region'  => array( $r['kamchatka'] ),
			'type'    => array( $t['aktiv'] ),
			'meta'    => array( 'tropa_price_from' => 165000, 'tropa_days' => 11, 'tropa_distance' => '70 км', 'tropa_difficulty' => 3, 'tropa_group_size' => 'до 12 человек' ),
			'deps'    => array( array( 268, 11, 'kim', 12, 3, 165000 ) ),
		),
		'krym' => array(
			'title'   => 'Зимний Крым: плато Ай-Петри и каньоны',
			'excerpt' => 'Три дня на яйлах и в каньонах Крыма. Отличный первый поход.',
			'content' => '<p>Большой каньон, плато Ай-Петри и виды на море. Лёгкий маршрут для первого знакомства с походами.</p>',
			'region'  => array( $r['krym'] ),
			'type'    => array( $t['pohod'] ),
			'meta'    => array( 'tropa_price_from' => 24900, 'tropa_days' => 3, 'tropa_distance' => '36 км', 'tropa_difficulty' => 2, 'tropa_group_size' => 'до 14 человек' ),
			'deps'    => array( array( 17, 3, 'sokolova', 14, 6, 24900 ) ),
		),
		'birthday' => array(
			'title'   => 'День рождения клуба: праздничный выезд в Дагестан',
			'excerpt' => 'Большой праздничный выезд по специальной цене: Сулакский каньон, бархан Сарыкум и ужин в ауле.',
			'content' => '<p>Раз в год собираем всех участников клуба в Дагестане: катер по Сулакскому каньону, бархан Сарыкум, праздничный ужин и розыгрыш сертификатов. Специальная цена для всех.</p>',
			'region'  => array( $r['dagestan'] ),
			'type'    => array( $t['prazd'], $t['pohod'] ),
			'meta'    => array( 'tropa_price_from' => 14900, 'tropa_days' => 3, 'tropa_distance' => '28 км', 'tropa_difficulty' => 1, 'tropa_group_size' => 'до 40 человек' ),
			'deps'    => array( array( 121, 3, 'aliev', 40, 19, 14900, 'Праздничная цена' ) ),
		),
	);

	$today = current_time( 'timestamp' );
	foreach ( $tours as $tour ) {
		$tid = tropa_demo_post( 'tropa_tour', $tour['title'], $tour['content'], $tour['meta'], array( 'post_excerpt' => $tour['excerpt'] ) );
		if ( ! $tid ) {
			continue;
		}
		wp_set_object_terms( $tid, $tour['region'], 'tropa_region' );
		wp_set_object_terms( $tid, $tour['type'], 'tropa_tour_type' );
		foreach ( $tour['deps'] as $dep ) {
			list( $offset, $days, $guide, $seats, $taken, $price ) = $dep;
			$start = gmdate( 'Y-m-d', $today + $offset * DAY_IN_SECONDS );
			$end   = gmdate( 'Y-m-d', $today + ( $offset + $days - 1 ) * DAY_IN_SECONDS );
			$did   = tropa_demo_post(
				'tropa_departure',
				$tour['title'] . ' — ' . tropa_date_range( $start, $end ) . ' ' . substr( $start, 0, 4 ),
				'',
				array(
					'tropa_tour_id'     => $tid,
					'tropa_date_start'  => $start,
					'tropa_date_end'    => $end,
					'tropa_price'       => $price,
					'tropa_seats_total' => $seats,
					'tropa_seats_taken' => $taken,
					'tropa_dep_status'  => 'open',
					'tropa_note'        => $dep[6] ?? '',
				)
			);
			if ( $did && ! empty( $g[ $guide ] ) ) {
				add_post_meta( $did, 'tropa_guide_id', $g[ $guide ] );
			}
		}
	}

	/* Страницы */
	$pages = array();
	$pages['home']       = tropa_demo_post( 'page', 'Главная', '' );
	$pages['schedule']   = tropa_demo_post( 'page', 'Расписание', '<p>Все походы и туры на ближайший год. Выберите выезд и оставьте заявку.</p>', array( '_wp_page_template' => 'page-templates/schedule.php' ) );
	$pages['directions'] = tropa_demo_post( 'page', 'Направления', '<p>От лёгких выходных в Крыму до восхождения на высшую точку Европы.</p>', array( '_wp_page_template' => 'page-templates/directions.php' ) );
	$pages['contacts']   = tropa_demo_post( 'page', 'Контакты', '<p>Пишите и звоните — ответим на вопросы и поможем выбрать тур.</p>', array( '_wp_page_template' => 'page-templates/contacts.php' ) );

	$opts = get_option( 'tropa_settings', array() );
	$opts = is_array( $opts ) ? $opts : array();
	$opts = array_merge(
		array(
			'phone'      => '+7 900 000-00-00',
			'email'      => 'hello@example.ru',
			'work_hours' => 'Пн–Пт 10:00–19:00',
			'address'    => 'Москва, ул. Примерная, 1',
			'telegram'   => 'https://t.me/',
			'whatsapp'   => '79000000000',
			'max'        => 'https://max.ru/',
			'vk'         => 'https://vk.com/',
			'legal_name' => 'ИП Иванов Иван Иванович',
		),
		$opts,
		array(
			'contacts_page'   => $pages['contacts'],
			'schedule_page'   => $pages['schedule'],
			'directions_page' => $pages['directions'],
		)
	);
	update_option( 'tropa_settings', $opts );

	$pages['policy']  = tropa_demo_post( 'page', 'Политика обработки персональных данных', tropa_legal_template( 'policy' ) );
	$pages['consent'] = tropa_demo_post( 'page', 'Согласие на обработку персональных данных', tropa_legal_template( 'consent' ) );
	$pages['cookies'] = tropa_demo_post( 'page', 'Политика использования cookie', tropa_legal_template( 'cookies' ) );
	$opts['policy_page']  = $pages['policy'];
	$opts['consent_page'] = $pages['consent'];
	$opts['cookie_page']  = $pages['cookies'];
	update_option( 'tropa_settings', $opts );

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $pages['home'] );

	do_action( 'tropa_demo_import', $pages, $g, $r );

	/* Меню */
	$menu_id = wp_create_nav_menu( 'Главное меню ' . wp_date( 'd.m H:i' ) );
	if ( ! is_wp_error( $menu_id ) ) {
		$items = array(
			array( 'Расписание', get_permalink( $pages['schedule'] ) ),
			array( 'Направления', get_permalink( $pages['directions'] ) ),
			array( 'Команда', get_post_type_archive_link( 'tropa_guide' ) ),
		);
		$items = apply_filters( 'tropa_demo_menu_items', $items, $pages );
		$items[] = array( 'Контакты', get_permalink( $pages['contacts'] ) );
		foreach ( $items as $item ) {
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'  => $item[0],
					'menu-item-url'    => $item[1],
					'menu-item-type'   => 'custom',
					'menu-item-status' => 'publish',
				)
			);
		}
		$locations            = get_theme_mod( 'nav_menu_locations', array() );
		$locations['primary'] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}
	flush_rewrite_rules();
}
