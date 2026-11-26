<?php
/**
 * Вкладки «Бронирование» и «Письма клиентам» в «Тропа → Настройки».
 */
defined( 'ABSPATH' ) || exit;

function tropa_booking_email_events() {
	return array(
		'preliminary'       => 'Предварительная заявка получена',
		'awaiting_payment'  => 'Ждём предоплату (реквизиты)',
		'reminder'          => 'Напоминание: срок предоплаты истекает',
		'prepaid'           => 'Предоплата получена, место закреплено',
		'paid'              => 'Тур оплачен полностью',
		'waitlist'          => 'Добавлены в лист ожидания',
		'expired'           => 'Срок предоплаты истёк',
		'cancelled_client'  => 'Отказ клиента',
		'cancelled_company' => 'Выезд отменён компанией',
		'seat_taken'        => 'Место занял другой участник',
	);
}

function tropa_booking_email_defaults() {
	$sign = "\n\n—\nКоманда {site}\n{phone} · {email}";
	return array(
		'preliminary'       => array( 'Заявка на тур «{tour}» получена', "Здравствуйте, {name}!\n\nМы получили вашу заявку:\n{tour}, {dates}\nУчастников: {people}\nСтоимость: {total}\n\nПервый час после заявки место держим только за вами: за это время мы подтверждаем группу и присылаем, как оплатить. Дальше, до конца третьего дня, место снова общее. Его получает тот, кто первым внёс предоплату. Если место займут раньше, напишем и предложим лист ожидания или другую дату.\n\nМенеджер свяжется с вами в течение этого часа. Предоплата — {prepay}." . $sign ),
		'awaiting_payment'  => array( 'Реквизиты для предоплаты: «{tour}»', "Здравствуйте, {name}!\n\nМеста на «{tour}» ({dates}) есть. Если час, когда место было только вашим, уже прошёл, его может занять тот, кто оплатит раньше. Чтобы закрепить место, внесите предоплату {prepay} до {deadline}.\n\n{payment_instructions}\n{payment_link}\nОстаток {balance} оплачивается не позднее {balance_due}.\n\nУсловия бронирования и отмены: {offer_url}" . $sign ),
		'reminder'          => array( 'Напоминание о предоплате: «{tour}»', "Здравствуйте, {name}!\n\nНапоминаем: срок предоплаты {prepay} за «{tour}» истекает {deadline}. Если оплата уже отправлена — просто ответьте на это письмо.\n\n{payment_instructions}\n{payment_link}" . $sign ),
		'prepaid'           => array( 'Место закреплено: «{tour}»', "Здравствуйте, {name}!\n\nПредоплата получена, места в группе закреплены за вами: {tour}, {dates}, участников: {people}.\nОплачено: {paid}. Остаток {balance} — до {balance_due}.\n\nСкоро пришлём список снаряжения и контакты гида." . $sign ),
		'paid'              => array( 'Тур оплачен: «{tour}»', "Здравствуйте, {name}!\n\nТур «{tour}» ({dates}) оплачен полностью. Спасибо! До встречи на маршруте." . $sign ),
		'waitlist'          => array( 'Лист ожидания: «{tour}»', "Здравствуйте, {name}!\n\nСейчас все места на «{tour}» ({dates}) заняты. Мы добавили вас в лист ожидания и напишем, как только место освободится." . $sign ),
		'expired'           => array( 'Бронь снята: «{tour}»', "Здравствуйте, {name}!\n\nСрок предоплаты за «{tour}» ({dates}) истёк, и места вернулись в продажу. Если вы всё ещё хотите поехать — ответьте на это письмо, проверим наличие мест." . $sign ),
		'cancelled_client'  => array( 'Отмена брони: «{tour}»', "Здравствуйте, {name}!\n\nВаша бронь на «{tour}» ({dates}) отменена по вашей просьбе. Возврат средств — по условиям бронирования: {offer_url}" . $sign ),
		'cancelled_company' => array( 'Выезд отменён: «{tour}»', "Здравствуйте, {name}!\n\nК сожалению, выезд «{tour}» ({dates}) отменён. Менеджер свяжется с вами, чтобы предложить другие даты или вернуть оплату полностью." . $sign ),
		'seat_taken'        => array( 'Место на «{tour}» занято', "Здравствуйте, {name}!\n\nЧас, когда место на «{tour}» ({dates}) было только вашим, прошёл, и его занял другой участник. Мы поставили вас в лист ожидания и напишем, если место снова освободится." . $sign ),
	);
}

add_filter(
	'tropa_settings_defaults',
	function ( $d ) {
		return array_merge(
			$d,
			array(
				'prepay_percent'       => 30,
				'hold_minutes'         => 60,
				'prepay_days'          => 3,
				'balance_days'         => 14,
				'auto_await'           => 0,
				'payment_instructions' => "Оплата переводом по реквизитам:\nПолучатель: [ИП / организация]\nИНН: [ИНН]\nР/с: [номер счёта], Банк: [банк], БИК: [БИК]\nНазначение платежа: Предоплата за тур, бронь №{booking_id}\n\nИли по СБП по номеру телефона [номер] ([банк]).",
			)
		);
	}
);

add_filter(
	'tropa_settings_sections',
	function ( $sections ) {
		$sections['booking'] = array(
			'title'  => 'Бронирование',
			'fields' => array(
				'prepay_percent'       => array( 'label' => 'Предоплата по умолчанию, %', 'type' => 'number', 'help' => 'Можно переопределить в карточке тура.' ),
				'hold_minutes'         => array( 'label' => 'Минут, когда место только за этой заявкой', 'type' => 'number', 'help' => 'С момента заявки с сайта. По умолчанию 60 — один час. Дальше место получает тот, кто раньше внёс предоплату.' ),
				'prepay_days'          => array( 'label' => 'Срок на предоплату, дней', 'type' => 'number', 'help' => 'Считается с момента заявки с сайта. Пока идёт первый час, место только за этим человеком. Дальше до конца этого срока место общее. Когда срок вышел, заявка получает статус «Срок оплаты истёк».' ),
				'balance_days'         => array( 'label' => 'Остаток оплачивается за, дней до начала', 'type' => 'number' ),
				'auto_await'           => array( 'label' => 'Сразу отправлять реквизиты', 'type' => 'checkbox', 'help' => 'Если включено, новая бронь (при наличии мест) сразу получает статус «Ожидает предоплаты» и клиенту уходит письмо с реквизитами. Если выключено — менеджер сначала созванивается с клиентом.' ),
				'payment_instructions' => array( 'label' => 'Как оплатить (текст в письме)', 'type' => 'textarea', 'help' => 'Подставляется вместо {payment_instructions}. Можно использовать {booking_id}.' ),
				'offer_page'           => array( 'label' => 'Страница «Условия бронирования и отмены»', 'type' => 'page' ),
				'wizard_page'          => array( 'label' => 'Страница конструктора индивидуального тура', 'type' => 'page' ),
			),
		);
		$fields = array();
		foreach ( tropa_booking_email_events() as $key => $label ) {
			$fields[ 'mail_' . $key . '_subject' ] = array( 'label' => $label . ': тема', 'type' => 'text' );
			$fields[ 'mail_' . $key . '_body' ]    = array( 'label' => $label . ': текст', 'type' => 'textarea' );
		}
		$fields['mail_help'] = array( 'label' => 'Подстановки', 'type' => 'note' );
		$sections['emails'] = array(
			'title'  => 'Письма клиентам',
			'fields' => $fields,
		);
		return $sections;
	}
);

/** Английские письма клиентам (уходят, если клиент оформлял бронь на английской версии сайта). */
function tropa_booking_email_defaults_en() {
	$sign = "\n\n—\n{site} team\n{phone} · {email}";
	return array(
		'preliminary'       => array( 'Your request for “{tour}” has been received', "Hello {name},\n\nWe have received your request:\n{tour}, {dates}\nParticipants: {people}\nPrice: {total}\n\nFor the first hour after the request, the place is held only for you: that is when we confirm the group and send payment details. After that, until the end of day 3, the place is open again. It goes to whoever pays the deposit first. If someone takes it sooner, we will write and offer the waiting list or another date.\n\nA manager will contact you within this hour. The deposit is {prepay}." . $sign ),
		'awaiting_payment'  => array( 'Deposit payment details: “{tour}”', "Hello {name},\n\nThere are places on “{tour}” ({dates}). If the hour when the place was held only for you has already passed, someone else may take it by paying first. To secure the place, please pay the deposit of {prepay} by {deadline}.\n\n{payment_instructions}\n{payment_link}\nThe remaining {balance} is due by {balance_due}.\n\nBooking and cancellation terms: {offer_url}" . $sign ),
		'reminder'          => array( 'Deposit reminder: “{tour}”', "Hello {name},\n\nA reminder: the deposit of {prepay} for “{tour}” is due by {deadline}. If you have already paid, just reply to this email.\n\n{payment_instructions}\n{payment_link}" . $sign ),
		'prepaid'           => array( 'Your place is secured: “{tour}”', "Hello {name},\n\nWe have received your deposit and your places in the group are secured: {tour}, {dates}, participants: {people}.\nPaid: {paid}. The remaining {balance} is due by {balance_due}.\n\nWe will soon send you the gear list and your guide’s contacts." . $sign ),
		'paid'              => array( 'Tour paid: “{tour}”', "Hello {name},\n\nThe tour “{tour}” ({dates}) is fully paid. Thank you! See you on the trail." . $sign ),
		'waitlist'          => array( 'Waiting list: “{tour}”', "Hello {name},\n\nAll places on “{tour}” ({dates}) are currently taken. We have added you to the waiting list and will write as soon as a place becomes available." . $sign ),
		'expired'           => array( 'Booking released: “{tour}”', "Hello {name},\n\nThe deposit deadline for “{tour}” ({dates}) has passed and the places have been released. If you still want to go, reply to this email and we will check availability." . $sign ),
		'cancelled_client'  => array( 'Booking cancelled: “{tour}”', "Hello {name},\n\nYour booking for “{tour}” ({dates}) has been cancelled at your request. Refunds follow the booking terms: {offer_url}" . $sign ),
		'cancelled_company' => array( 'Departure cancelled: “{tour}”', "Hello {name},\n\nUnfortunately, the departure “{tour}” ({dates}) has been cancelled. Our manager will contact you to offer other dates or a full refund." . $sign ),
		'seat_taken'        => array( 'The place on “{tour}” has been taken', "Hello {name},\n\nThe hour when the place on “{tour}” ({dates}) was held only for you has passed, and another participant has taken it. You are now on the waiting list, and we will write if a place opens again." . $sign ),
	);
}

add_filter(
	'tropa_settings_sections',
	function ( $sections ) {
		if ( ! function_exists( 'tropa_languages' ) ) {
			return $sections;
		}
		foreach ( tropa_languages() as $code => $l ) {
			if ( 'ru' === $code ) {
				continue;
			}
			$fields = array(
				'payment_instructions_' . $code => array( 'label' => 'Как оплатить (текст в письме)', 'type' => 'textarea', 'help' => 'Пусто — подставится русский текст.' ),
			);
			foreach ( tropa_booking_email_events() as $key => $label ) {
				$fields[ 'mail_' . $key . '_subject_' . $code ] = array( 'label' => $label . ': тема', 'type' => 'text' );
				$fields[ 'mail_' . $key . '_body_' . $code ]    = array( 'label' => $label . ': текст', 'type' => 'textarea' );
			}
			$sections[ 'emails_' . $code ] = array(
				'title'  => 'Письма — ' . $l['name'],
				'fields' => $fields,
			);
		}
		return $sections;
	}
);

add_filter(
	'tropa_settings_defaults',
	function ( $d ) {
		foreach ( tropa_booking_email_defaults_en() as $key => $pair ) {
			$d[ 'mail_' . $key . '_subject_en' ] = $pair[0];
			$d[ 'mail_' . $key . '_body_en' ]    = $pair[1];
		}
		foreach ( tropa_booking_email_defaults() as $key => $pair ) {
			$d[ 'mail_' . $key . '_subject' ] = $pair[0];
			$d[ 'mail_' . $key . '_body' ]    = $pair[1];
		}
		$d['mail_help'] = '{name}, {tour}, {dates}, {people}, {total}, {prepay}, {paid}, {balance}, {deadline}, {balance_due}, {payment_instructions}, {payment_link}, {offer_url}, {booking_id}, {site}, {phone}, {email}';
		return $d;
	}
);
