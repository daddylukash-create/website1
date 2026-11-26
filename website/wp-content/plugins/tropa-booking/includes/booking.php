<?php
/**
 * Бронь: создание, смена статуса, оплаты, история, письма клиенту.
 */
defined( 'ABSPATH' ) || exit;

function tropa_booking_get( $id, $key, $default = '' ) {
	$v = get_post_meta( $id, 'tropa_' . $key, true );
	return '' === $v ? $default : $v;
}

function tropa_booking_log( $id, $text ) {
	$log   = get_post_meta( $id, 'tropa_history', true );
	$log   = is_array( $log ) ? $log : array();
	$user  = wp_get_current_user();
	$log[] = array(
		'at'   => current_time( 'mysql' ),
		'who'  => $user && $user->exists() ? $user->display_name : 'Система',
		'text' => $text,
	);
	update_post_meta( $id, 'tropa_history', $log );
}

/** Процент предоплаты для выезда: из тура или из настроек. */
function tropa_booking_prepay_percent( $departure_id ) {
	$tour = (int) get_post_meta( $departure_id, 'tropa_tour_id', true );
	$p    = $tour ? (int) get_post_meta( $tour, 'tropa_prepay_percent', true ) : 0;
	return $p ? $p : (int) tropa_opt( 'prepay_percent', 30 );
}

/** Пересчёт сумм брони. */
function tropa_booking_recalc( $id ) {
	$dep    = (int) tropa_booking_get( $id, 'departure_id', 0 );
	$people = max( 1, (int) tropa_booking_get( $id, 'people', 1 ) );
	$d      = $dep ? tropa_departure_data( $dep ) : array();
	$total  = (int) tropa_booking_get( $id, 'total', 0 );
	if ( ! $total && ! empty( $d['price'] ) ) {
		$total = $d['price'] * $people;
		update_post_meta( $id, 'tropa_total', $total );
	}
	$prepay = (int) tropa_booking_get( $id, 'prepay', 0 );
	if ( ! $prepay && $total ) {
		$prepay = (int) ceil( $total * tropa_booking_prepay_percent( $dep ) / 100 );
		update_post_meta( $id, 'tropa_prepay', $prepay );
	}
	$paid = 0;
	foreach ( tropa_booking_payments( $id ) as $p ) {
		$paid += (int) $p['amount'];
	}
	update_post_meta( $id, 'tropa_paid', $paid );
	return array( 'total' => $total, 'prepay' => $prepay, 'paid' => $paid );
}

function tropa_booking_payments( $id ) {
	$p = get_post_meta( $id, 'tropa_payments', true );
	return is_array( $p ) ? $p : array();
}

function tropa_booking_payment_methods() {
	return array(
		'transfer' => 'Перевод на счёт',
		'sbp'      => 'СБП',
		'cash'     => 'Наличные',
		'card'     => 'Карта в офисе',
		'online'   => 'Онлайн-оплата на сайте',
		'refund'   => 'Возврат (минус)',
	);
}

/** Опыт в заявке на бронь: гид видит это слово, без подробностей. */
function tropa_booking_experience_choices() {
	return array(
		'new'  => 'Новичок',
		'been' => 'Уже ходил',
	);
}

function tropa_booking_hold_minutes() {
	return max( 1, (int) tropa_opt( 'hold_minutes', 60 ) );
}

/** «Первый час» или «Первые N мин.» — как задано в настройках. */
function tropa_booking_hold_first_words() {
	$mins = tropa_booking_hold_minutes();
	if ( 60 === $mins ) {
		return tropa__( 'Первый час' );
	}
	return tropa__f( 'Первые %d мин.', $mins );
}

/** Текст для страницы тура, письма и подписи под формой. */
function tropa_booking_hold_sentence() {
	$days = max( 1, (int) tropa_opt( 'prepay_days', 3 ) );
	return tropa__f(
		'%1$s после заявки место держим только за вами: за это время мы подтверждаем группу и присылаем, как оплатить. Дальше, до конца %2$d-го дня, место снова общее. Его получает тот, кто первым внёс предоплату. Если место займут раньше, напишем и предложим лист ожидания или другую дату.',
		tropa_booking_hold_first_words(),
		$days
	);
}

function tropa_booking_hold_short() {
	return tropa__f( '%s место за вами, дальше — за тем, кто раньше внёс предоплату.', tropa_booking_hold_first_words() );
}

/** В тексте «Как оплатить» ещё стоят заглушки вроде [ИНН]. */
function tropa_payment_instructions_ready() {
	$text = (string) tropa_opt( 'payment_instructions' );
	return ! preg_match( '/\[[^\]\r\n]{1,80}\]/u', $text );
}

/** Создание брони из формы сайта. */
function tropa_booking_create( $data ) {
	$dep = (int) $data['departure_id'];
	$id  = tropa_booking_with_seat_lock(
		$dep,
		function () use ( $data, $dep ) {
			$people = (int) $data['people'];
			$free   = tropa_booking_free_seats( $dep );
			$status = ( null === $free || $free >= $people ) ? 'preliminary' : 'waitlist';

			$post_id = wp_insert_post(
				array(
					'post_type'   => 'tropa_booking',
					'post_status' => 'publish',
					'post_title'  => 'Бронь — ' . $data['name'],
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				return 0;
			}
			wp_update_post( array( 'ID' => $post_id, 'post_title' => 'Бронь №' . $post_id . ' — ' . $data['name'] ) );
			foreach ( array( 'name', 'phone', 'email', 'people', 'comment', 'departure_id', 'experience' ) as $k ) {
				if ( ! isset( $data[ $k ] ) ) {
					continue;
				}
				update_post_meta( $post_id, 'tropa_' . $k, $data[ $k ] );
			}
			update_post_meta( $post_id, 'tropa_consent', $data['consent_record'] );
			update_post_meta( $post_id, 'tropa_status', $status );
			if ( 'preliminary' === $status ) {
				$until = wp_date( 'Y-m-d H:i:s', time() + tropa_booking_hold_minutes() * MINUTE_IN_SECONDS );
				$days  = max( 1, (int) tropa_opt( 'prepay_days', 3 ) );
				update_post_meta( $post_id, 'tropa_hold_until', $until );
				update_post_meta( $post_id, 'tropa_deadline', wp_date( 'Y-m-d', time() + $days * DAY_IN_SECONDS ) );
			}
			tropa_booking_recalc( $post_id );
			tropa_booking_log( $post_id, 'Создана с сайта: ' . tropa_booking_status_label( $status ) );
			return $post_id;
		}
	);
	if ( ! $id ) {
		return 0;
	}

	$status = (string) tropa_booking_get( $id, 'status' );
	$d      = tropa_departure_data( $dep );
	tropa_notify_staff(
		( 'waitlist' === $status ? 'Лист ожидания' : 'Новая бронь' ) . ' №' . $id,
		array(
			'Тур'         => $d['title'] . ', ' . tropa_date_range( $d['start'], $d['end'] ),
			'Статус'      => tropa_booking_status_label( $status ),
			'Имя'         => $data['name'],
			'Телефон'     => $data['phone'],
			'Почта'       => $data['email'],
			'Человек'     => $data['people'],
			'Опыт'        => tropa_booking_experience_choices()[ $data['experience'] ?? '' ] ?? '',
			'Комментарий' => $data['comment'],
		),
		admin_url( 'post.php?post=' . $id . '&action=edit' )
	);

	if ( 'preliminary' === $status && tropa_opt( 'auto_await' ) && tropa_booking_set_status( $id, 'awaiting_payment', true ) ) {
		return $id;
	}
	tropa_booking_mail( $id, $status );
	return $id;
}

/** Смена статуса с записью в историю и письмом клиенту. */
function tropa_booking_set_status( $id, $status, $notify = true ) {
	$old = (string) tropa_booking_get( $id, 'status' );
	if ( $old === $status || ! isset( tropa_booking_statuses()[ $status ] ) ) {
		return false;
	}
	if ( 'awaiting_payment' === $status && ! tropa_payment_instructions_ready() ) {
		tropa_booking_log( $id, 'Статус «Ожидает предоплаты» не поставлен: в тексте «Как оплатить» ещё заглушки.' );
		set_transient( 'tropa_booking_notice_' . get_current_user_id(), 'Письмо с реквизитами не отправлено. Сначала замените заглушки вроде [ИНН] в настройках «Как оплатить».', 60 );
		return false;
	}
	update_post_meta( $id, 'tropa_status', $status );
	if ( 'awaiting_payment' === $status ) {
		if ( ! tropa_booking_get( $id, 'deadline' ) ) {
			$days = max( 1, (int) tropa_opt( 'prepay_days', 3 ) );
			update_post_meta( $id, 'tropa_deadline', wp_date( 'Y-m-d', time() + $days * DAY_IN_SECONDS ) );
		}
		delete_post_meta( $id, 'tropa_reminded' );
	}
	tropa_booking_log( $id, 'Статус: ' . tropa_booking_status_label( $old ) . ' → ' . tropa_booking_status_label( $status ) );
	if ( $notify ) {
		tropa_booking_mail( $id, $status );
	}
	do_action( 'tropa_booking_status_changed', $id, $status, $old );
	return true;
}

/** Добавить оплату. Статус повышается автоматически. */
function tropa_booking_add_payment( $id, $amount, $method, $date = '', $note = '', $notify = true ) {
	$amount = (int) $amount;
	if ( ! $amount ) {
		return;
	}
	$payments   = tropa_booking_payments( $id );
	$payments[] = array(
		'amount' => 'refund' === $method ? -abs( $amount ) : $amount,
		'method' => $method,
		'date'   => $date ? $date : current_time( 'Y-m-d' ),
		'note'   => $note,
	);
	$dep = (int) tropa_booking_get( $id, 'departure_id', 0 );
	$apply = function () use ( $id, $payments, $method, $notify ) {
		update_post_meta( $id, 'tropa_payments', $payments );
		$sum = tropa_booking_recalc( $id );
		tropa_booking_log( $id, 'Оплата: ' . tropa_money( $payments[ count( $payments ) - 1 ]['amount'] ) . ' (' . ( tropa_booking_payment_methods()[ $method ] ?? $method ) . ')' );
		tropa_booking_sync_status_from_money( $id, $sum, $notify );
	};
	if ( $dep ) {
		tropa_booking_with_seat_lock( $dep, $apply );
	} else {
		$apply();
	}
}

/**
 * Статус после оплаты или возврата.
 * Ниже предоплаты место освобождается без письма. Пока предоплата покрыта — место остаётся.
 */
function tropa_booking_sync_status_from_money( $id, $sum, $notify ) {
	$status = (string) tropa_booking_get( $id, 'status' );
	if ( in_array( $status, array( 'cancelled_client', 'cancelled_company', 'completed' ), true ) ) {
		return;
	}
	$dep    = (int) tropa_booking_get( $id, 'departure_id', 0 );
	$people = max( 1, (int) tropa_booking_get( $id, 'people', 1 ) );
	$full   = $sum['total'] && $sum['paid'] >= $sum['total'];
	$prepay = $sum['prepay'] && $sum['paid'] >= $sum['prepay'];

	if ( $full || $prepay ) {
		$target = $full ? 'paid' : 'prepaid';
		if ( $status === $target ) {
			return;
		}
		$already = in_array( $status, array( 'prepaid', 'paid' ), true );
		if ( ! $already ) {
			$free = $dep ? tropa_booking_free_seats( $dep, $id ) : null;
			if ( null !== $free && $free < $people ) {
				tropa_booking_log( $id, 'Оплата записана, но свободных мест нет: статус не повышен.' );
				set_transient( 'tropa_booking_notice_' . get_current_user_id(), 'Деньги записаны, но свободных мест уже нет. Статус не изменён — решите вручную, кого оставить в группе.', 60 );
				return;
			}
		}
		$send = $notify && ! ( 'paid' === $status && 'prepaid' === $target );
		tropa_booking_set_status( $id, $target, $send );
		if ( $dep ) {
			tropa_booking_displace_unpaid( $dep );
		}
		return;
	}

	if ( in_array( $status, array( 'prepaid', 'paid' ), true ) ) {
		tropa_booking_set_status( $id, 'cancelled_client', false );
		tropa_booking_log( $id, 'После возврата оплачено меньше предоплаты: место освобождено, письмо клиенту не отправлено.' );
	}
}

/** Кто не оплатил и уже не помещается — в лист ожидания, с отдельным письмом. */
function tropa_booking_displace_unpaid( $departure_id ) {
	$ids = get_posts(
		array(
			'post_type'      => 'tropa_booking',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array( 'key' => 'tropa_departure_id', 'value' => (int) $departure_id ),
				array( 'key' => 'tropa_status', 'value' => array( 'preliminary', 'awaiting_payment' ), 'compare' => 'IN' ),
			),
		)
	);
	$now = current_time( 'mysql' );
	foreach ( $ids as $bid ) {
		$until = (string) get_post_meta( $bid, 'tropa_hold_until', true );
		if ( $until && $until > $now ) {
			continue;
		}
		$people = max( 1, (int) get_post_meta( $bid, 'tropa_people', true ) );
		$free   = tropa_booking_free_seats( $departure_id );
		if ( null !== $free && $free < $people ) {
			delete_post_meta( $bid, 'tropa_hold_until' );
			tropa_booking_set_status( $bid, 'waitlist', false );
			tropa_booking_mail( $bid, 'seat_taken' );
			tropa_booking_log( $bid, 'Место занял другой участник. Заявка в листе ожидания.' );
		}
	}
}

/** Значения для подстановки в письма. */
function tropa_booking_vars( $id ) {
	$sum = tropa_booking_recalc( $id );
	$dep = (int) tropa_booking_get( $id, 'departure_id', 0 );
	$d   = $dep ? tropa_departure_data( $dep ) : array();
	$balance_due = '';
	if ( ! empty( $d['start'] ) ) {
		$balance_due = tropa_date_range( gmdate( 'Y-m-d', strtotime( $d['start'] ) - (int) tropa_opt( 'balance_days', 14 ) * DAY_IN_SECONDS ) );
	}
	$deadline = (string) tropa_booking_get( $id, 'deadline' );
	$link     = tropa_payment_link( $id, max( 0, $sum['prepay'] - $sum['paid'] ) );
	return array(
		'booking_id'           => $id,
		'name'                 => tropa_booking_get( $id, 'name' ),
		'tour'                 => $d['title'] ?? '',
		'dates'                => ! empty( $d['start'] ) ? tropa_date_range( $d['start'], $d['end'] ) . ' ' . substr( $d['start'], 0, 4 ) : '',
		'people'               => tropa_booking_get( $id, 'people', 1 ),
		'total'                => tropa_money( $sum['total'] ),
		'prepay'               => tropa_money( $sum['prepay'] ),
		'paid'                 => tropa_money( $sum['paid'] ),
		'balance'              => tropa_money( max( 0, $sum['total'] - $sum['paid'] ) ),
		'deadline'             => $deadline ? tropa_date_range( $deadline ) : '',
		'balance_due'          => $balance_due,
		'payment_instructions' => strtr( (string) tropa_opt( 'payment_instructions' ), array( '{booking_id}' => $id ) ),
		'payment_link'         => $link ? tropa__( 'Оплатить онлайн:' ) . ' ' . $link : '',
		'offer_url'            => tropa_page_url( 'offer_page' ),
	);
}

/** Язык, на котором клиент оформил бронь (из записи о согласии). */
function tropa_booking_client_lang( $id ) {
	$c    = get_post_meta( $id, 'tropa_consent', true );
	$lang = is_array( $c ) && ! empty( $c['lang'] ) ? sanitize_key( $c['lang'] ) : 'ru';
	return function_exists( 'tropa_languages' ) && isset( tropa_languages()[ $lang ] ) ? $lang : 'ru';
}

function tropa_booking_mail( $id, $event ) {
	$email = (string) tropa_booking_get( $id, 'email' );
	if ( ! is_email( $email ) ) {
		return false;
	}
	$lang = tropa_booking_client_lang( $id );
	$subject = (string) tropa_opt( 'mail_' . $event . '_subject' );
	$body    = (string) tropa_opt( 'mail_' . $event . '_body' );
	if ( 'ru' !== $lang ) {
		$s_tr = (string) tropa_opt( 'mail_' . $event . '_subject_' . $lang );
		$b_tr = (string) tropa_opt( 'mail_' . $event . '_body_' . $lang );
		if ( $s_tr && $b_tr ) {
			$subject = $s_tr;
			$body    = $b_tr;
		} else {
			$lang = 'ru';
		}
	}
	if ( ! $subject || ! $body ) {
		return false;
	}
	// Даты, название тура и подписи в письме — на языке клиента.
	tropa_lang_override( $lang );
	$vars = tropa_booking_vars( $id );
	if ( 'ru' !== $lang ) {
		$pi = (string) tropa_opt( 'payment_instructions_' . $lang );
		if ( '' !== $pi ) {
			$vars['payment_instructions'] = strtr( $pi, array( '{booking_id}' => $id ) );
		}
	}
	$ok = tropa_mail_client( $email, $subject, $body, $vars );
	tropa_lang_override( null );
	if ( $ok ) {
		tropa_booking_log( $id, 'Письмо клиенту: «' . ( tropa_booking_email_events()[ $event ] ?? $event ) . '»' );
	}
	return $ok;
}
