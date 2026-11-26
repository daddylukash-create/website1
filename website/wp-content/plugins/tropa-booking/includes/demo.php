<?php
/**
 * Демо-данные бронирования: новости, конструктор, страницы «Индивидуальный тур» и «Условия бронирования».
 */
defined( 'ABSPATH' ) || exit;

add_action(
	'tropa_demo_import',
	function ( $pages ) {
		/* Доп. услуги: title, category, price, unit, qty, note, region, global, hubs[] */
		$services = array(
			'msk_bus'  => array( 'Заказной микроавтобус из Москвы и обратно', 'Трансферы', 18000, 'car', 1, 'до 16 человек, подача к офису или метро', 'podmoskovye', 0, array( 'msk' ), 0 ),
			'banya_mo' => array( 'Дровяная баня и купель после маршрута', 'Дополнительно', 12000, 'group', 1, '3 часа для всей группы', 'podmoskovye', 0, array(), 0 ),
			'chef_mo'  => array( 'Кейтеринг у костра: плов в казане и глинтвейн', 'Дополнительно', 1800, 'person', 1, 'повар и костровое оборудование', 'podmoskovye', 0, array(), 0 ),
			'team_qst' => array( 'Командный маршрут-ориентирование (для корпоратива)', 'Дополнительно', 25000, 'group', 1, 'сценарий, карты, ведущий и призы', 'podmoskovye', 0, array(), 0 ),
			'mrv_in'   => array( 'Трансфер из аэропорта Минеральные Воды в Пятигорск', 'Трансферы', 3500, 'car', 1, '', 'elbrus', 0, array( 'mrv' ), 0 ),
			'mrv_out'  => array( 'Трансфер из Пятигорска в аэропорт Минеральные Воды', 'Трансферы', 3500, 'car', 1, '', 'elbrus', 0, array( 'mrv' ), 0 ),
			'mkh'      => array( 'Трансфер из аэропорта Махачкалы', 'Трансферы', 2500, 'car', 1, '', 'dagestan', 0, array( 'mkh' ), 0 ),
			'mkh_out'  => array( 'Трансфер в аэропорт Махачкалы', 'Трансферы', 2500, 'car', 1, '', 'dagestan', 0, array( 'mkh' ), 0 ),
			'pkc'      => array( 'Трансфер из аэропорта Петропавловск-Камчатский', 'Трансферы', 4000, 'car', 1, '', 'kamchatka', 0, array( 'pkc' ), 0 ),
			'pkc_out'  => array( 'Трансфер в аэропорт Петропавловск-Камчатский', 'Трансферы', 4000, 'car', 1, '', 'kamchatka', 0, array( 'pkc' ), 0 ),
			'hotel_pt' => array( 'Гостиница в Пятигорске до или после тура', 'Проживание', 5500, 'room_night', 1, 'двухместный номер', 'elbrus', 0, array( 'mrv' ) ),
			'exc_pt'   => array( 'Экскурсия по Пятигорску и Кисловодску', 'Экскурсии', 3000, 'person', 1, 'с гидом, 6 часов', 'elbrus', 0, array() ),
			'sulak'    => array( 'Экскурсия в Сулакский каньон', 'Экскурсии', 4500, 'person', 1, 'полный день', 'dagestan', 0, array() ),
			'geysers'  => array( 'Вертолётная экскурсия в Долину гейзеров', 'Экскурсии', 62000, 'person', 1, '', 'kamchatka', 0, array() ),
			'ratrak'   => array( 'Подъём на ратраке до 5 000 м', 'Дополнительно', 7000, 'person', 1, '', 'elbrus', 0, array(), 1 ),
			'guide'    => array( 'Личный гид на восхождении', 'Дополнительно', 35000, 'group', 1, '', 'elbrus', 0, array(), 1 ),
			'gear'     => array( 'Аренда комплекта высотного снаряжения', 'Аренда снаряжения', 1200, 'person_day', 7, 'ботинки, кошки, пуховка, ледоруб', 'elbrus', 0, array(), 1 ),
			'down'     => array( 'Аренда пуховки', 'Аренда снаряжения', 400, 'person_day', 5, '', 'elbrus', 0, array(), 0 ),
			'photo'    => array( 'Фотограф в группе', 'Дополнительно', 25000, 'group', 1, '', '', 1, array(), 0 ),
			'insur'    => array( 'Страховка для горных видов спорта', 'Дополнительно', 1500, 'person', 1, '', '', 1, array(), 0 ),
		);
		$order = 0;
		foreach ( $services as $key => $s ) {
			tropa_demo_post(
				'tropa_service',
				$s[0],
				'',
				array(
					'tw_category'    => $s[1],
					'tw_price'       => $s[2],
					'tw_unit'        => $s[3],
					'tw_default_qty' => $s[4],
					'tw_note'        => $s[5],
					'tw_region'       => $s[6],
					'tw_global'       => $s[7],
					'tw_hubs'         => $s[8],
					'tw_needs_ascent' => empty( $s[9] ) ? 0 : 1,
				),
				array( 'menu_order' => ++$order )
			);
		}

		/* Пакеты: title, region key, summary, days, price, included, upgrades */
		$packages = array(
			array(
				'Однодневный выезд: Звенигород или Истра', 'podmoskovye', 'Маршрут 12–16 км налегке с горячим обедом у костра (отлично для своей компании или команды)', 1, 4900,
				"Разработка и проверка маршрута под темп вашей группы\nРабота гида (и второго гида от 10 человек)\nГорячий обед на костре, травяной чай и перекус\nГрупповая аптечка и тент на случай дождя",
				"Питание на маршруте | person | Походный обед у костра=0; Фермерский гриль-сет=1600; Полный кейтеринг в шатре=3500",
				0,
			),
			array(
				'Выходные в Подмосковье: Ока и Поленово (2–3 дня)', 'podmoskovye', 'Трекинг по сосновым террасам с проживанием в уютном загородном отеле или глэмпинге', 2, 14900,
				"Трансфер от станции и сопровождение багажа\nПроживание в гостевом доме или глэмпинге (2-местное)\nТрёхразовое питание\nРабота гидов на маршруте",
				"Размещение | person_night | Гостевой дом=0; Панорамный глэмпинг в лесу=2800; Бутик-отель 4*=4500",
				0,
			),
			array(
				'Восхождение на Эльбрус с юга', 'elbrus', 'Классический маршрут с акклиматизацией', 9, 89000,
				"Трансфер Пятигорск — Приэльбрусье — Пятигорск\nГостиница в Приэльбрусье\nПроживание во всех лагерях и приютах\nРабота гидов (1 на 4 участника)\nКанатные дороги по программе\nГрупповое снаряжение",
				"Класс гостиницы в Приэльбрусье | person_night | Стандарт=0; Комфорт=2500; Премиум=6500\nПитание внизу | person_day | Завтраки=0; Полупансион=1500; Полный пансион=2800",
				1,
			),
			array(
				'Восхождение на Эльбрус с севера', 'elbrus', 'Дикий маршрут с жизнью в лагере', 10, 109000,
				"Трансфер Пятигорск — урочище Джилы-Су — Пятигорск\nПроживание в базовом и штурмовом лагерях\nПитание на маршруте\nРабота гидов\nГрупповое снаряжение",
				'Проживание в лагере | person_night | Палатки=0; Утеплённые бочки=1800',
				1,
			),
			array(
				'Трекинг по Дагестану', 'dagestan', 'Каньоны, аулы, крепости', 6, 59000,
				"Трансферы по программе\nГостевые дома\nЗавтраки и ужины\nРабота гида",
				'Размещение | person_night | Гостевые дома=0; Отели 4*=3500',
			),
			array(
				'Камчатка: вулканы и океан', 'kamchatka', 'Авачинский, Мутновский, Халактырский пляж', 11, 165000,
				"Трансферы и вездеходы по программе\nПроживание на базе\nПитание\nРабота гидов",
				'',
			),
		);
		$order = 0;
		foreach ( $packages as $p ) {
			tropa_demo_post(
				'tropa_package',
				$p[0],
				'',
				array(
					'tw_region'     => $p[1],
					'tw_summary'    => $p[2],
					'tw_days'       => $p[3],
					'tw_ascent'     => empty( $p[7] ) ? 0 : 1,
					'tw_base_price' => $p[4],
					'tw_included'   => $p[5],
					'tw_upgrades'   => $p[6],
					'tw_services'   => array(),
				),
				array( 'menu_order' => ++$order )
			);
		}

		/* Новости (с привязкой к туру, если анонс выезда) */
		$find_tour = static function ( $title ) {
			foreach ( get_posts( array( 'post_type' => 'tropa_tour', 'posts_per_page' => 100, 'post_status' => 'any' ) ) as $p ) {
				if ( $p->post_title === $title ) {
					return (int) $p->ID;
				}
			}
			return 0;
		};
		$find_dep = static function ( $tour_id ) {
			if ( ! $tour_id ) {
				return 0;
			}
			$deps = tropa_query_departures( array( 'tour_id' => $tour_id, 'limit' => 1 ) );
			return $deps ? (int) $deps[0]->ID : 0;
		};
		$birthday_id  = $find_tour( 'День рождения клуба: праздничный выезд в Дагестан' );
		$kamchatka_id = $find_tour( 'Камчатка: вулканы и Тихий океан' );
		$news         = array(
			array(
				'День рождения клуба: праздничный выезд в Дагестан по специальной цене',
				'<p>Клубу исполняется очередной год! Отмечаем в Дагестане: Сулакский каньон, бархан Сарыкум и праздничный ужин в ауле. Специальная цена 14 900 ₽ — места разбирают быстро.</p>',
				array(
					'tropa_related_tour'       => $birthday_id,
					'tropa_related_departure' => $find_dep( $birthday_id ),
				),
			),
			array(
				'Открыли запись на Камчатку: вулканы, океан и медведи',
				'<p>Опубликовали даты на следующий сезон. Группы до 12 человек, ведёт вулканолог Олег Ким.</p>',
				array(
					'tropa_related_tour'       => $kamchatka_id,
					'tropa_related_departure' => $find_dep( $kamchatka_id ),
				),
			),
			array(
				'Фотоотчёт: 14 человек на вершине Эльбруса',
				'<p>Погода подарила идеальное окно — вся группа поднялась на Западную вершину. Спасибо всем за силу духа!</p>',
				array(),
			),
		);
		foreach ( $news as $i => $n ) {
			tropa_demo_post( 'post', $n[0], $n[1], $n[2], array( 'post_date' => wp_date( 'Y-m-d H:i:s', time() - ( $i * 9 + 1 ) * DAY_IN_SECONDS ) ) );
		}

		/* Страницы */
		$news_page   = tropa_demo_post( 'page', 'Новости', '' );
		$wizard_page = tropa_demo_post( 'page', 'Индивидуальный тур', '<p>Выберите территорию, цель и нужные услуги — увидите ориентировочную стоимость сразу. Менеджер подтвердит цену и детали в течение рабочего дня.</p>[tropa_wizard]' );

		$offer_html = (string) file_get_contents( TROPA_BOOKING_DIR . 'templates/offer.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$fill       = fn( $v, $ph ) => $v ? $v : '[' . $ph . ']';
		$offer_html = strtr(
			$offer_html,
			array(
				'{prepay}'       => (int) tropa_opt( 'prepay_percent', 30 ),
				'{prepay_days}'  => (int) tropa_opt( 'prepay_days', 3 ),
				'{balance_days}' => (int) tropa_opt( 'balance_days', 14 ),
				'{email}'        => $fill( tropa_opt( 'email' ), 'почта' ),
				'{legal_name}'   => $fill( tropa_opt( 'legal_name' ), 'название ИП / организации' ),
				'{inn}'          => $fill( tropa_opt( 'legal_inn' ), 'ИНН' ),
				'{ogrn}'         => $fill( tropa_opt( 'legal_ogrn' ), 'ОГРН' ),
				'{address}'      => $fill( tropa_opt( 'address' ), 'адрес' ),
			)
		);
		$offer_page = tropa_demo_post( 'page', 'Условия бронирования, оплаты и отмены', $offer_html );

		update_option( 'page_for_posts', $news_page );
		$opts                = get_option( 'tropa_settings', array() );
		$opts                = is_array( $opts ) ? $opts : array();
		$opts['wizard_page'] = $wizard_page;
		$opts['offer_page']  = $offer_page;
		update_option( 'tropa_settings', $opts );

		add_filter(
			'tropa_demo_menu_items',
			function ( $items ) use ( $news_page, $wizard_page ) {
				$items[] = array( 'Новости', get_permalink( $news_page ) );
				$items[] = array( 'Индивидуальный тур', get_permalink( $wizard_page ) );
				return $items;
			}
		);
	}
);
