<?php
/**
 * Подсчёт мест: «занято вне сайта» (вручную) + участники броней с предоплатой или полной оплатой.
 */
defined( 'ABSPATH' ) || exit;

function tropa_booking_seats_from_site( $departure_id, $exclude_booking = 0 ) {
	$ids = get_posts(
		array(
			'post_type'      => 'tropa_booking',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'post__not_in'   => $exclude_booking ? array( (int) $exclude_booking ) : array(),
			'meta_query'     => array(
				array( 'key' => 'tropa_departure_id', 'value' => (int) $departure_id ),
				array( 'key' => 'tropa_status', 'value' => tropa_booking_occupying_statuses(), 'compare' => 'IN' ),
			),
		)
	);
	$sum = 0;
	foreach ( $ids as $id ) {
		$sum += max( 1, (int) get_post_meta( $id, 'tropa_people', true ) );
	}
	return $sum;
}

/** Заявки, у которых ещё не вышел час «место только за этим человеком». */
function tropa_booking_seats_on_hold( $departure_id, $exclude_booking = 0 ) {
	$ids = get_posts(
		array(
			'post_type'      => 'tropa_booking',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'post__not_in'   => $exclude_booking ? array( (int) $exclude_booking ) : array(),
			'meta_query'     => array(
				array( 'key' => 'tropa_departure_id', 'value' => (int) $departure_id ),
				array( 'key' => 'tropa_status', 'value' => array( 'preliminary', 'awaiting_payment' ), 'compare' => 'IN' ),
			),
		)
	);
	$now = current_time( 'mysql' );
	$sum = 0;
	foreach ( $ids as $id ) {
		$until = (string) get_post_meta( $id, 'tropa_hold_until', true );
		if ( $until && $until > $now ) {
			$sum += max( 1, (int) get_post_meta( $id, 'tropa_people', true ) );
		}
	}
	return $sum;
}

add_filter(
	'tropa_seats_taken',
	function ( $manual, $departure_id ) {
		return (int) $manual + tropa_booking_seats_from_site( $departure_id ) + tropa_booking_seats_on_hold( $departure_id );
	},
	10,
	2
);

/**
 * Люди в заявках, у которых час уже прошёл, а предоплаты ещё нет.
 * Пока час идёт, они и так вычтены из свободных мест, второй раз их не считаем.
 */
function tropa_booking_unpaid_people( $departure_id ) {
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
	$sum = 0;
	foreach ( $ids as $id ) {
		$until = (string) get_post_meta( $id, 'tropa_hold_until', true );
		if ( $until && $until > $now ) {
			continue;
		}
		$sum += max( 1, (int) get_post_meta( $id, 'tropa_people', true ) );
	}
	return $sum;
}

/** Пустая строка, если таких людей нет. Число свободных мест не меняет. */
function tropa_booking_unpaid_sentence( $departure_id ) {
	$n = tropa_booking_unpaid_people( $departure_id );
	if ( $n < 1 ) {
		return '';
	}
	if ( function_exists( 'tropa_i18n_active' ) && tropa_i18n_active() ) {
		if ( 1 === $n ) {
			return tropa__( 'Ещё 1 человек без оплаты. Место получит тот, кто раньше внесёт предоплату.' );
		}
		return tropa__f( 'Ещё %d человек без оплаты. Место получит тот, кто раньше внесёт предоплату.', $n );
	}
	$word = function_exists( 'tropa_plural' ) ? tropa_plural( $n, 'человек', 'человека', 'человек' ) : 'человек';
	return 'Ещё ' . $n . ' ' . $word . ' без оплаты. Место получит тот, кто раньше внесёт предоплату.';
}

/** Свободно мест (null — без ограничения). Час удержания тоже занимает места. */
function tropa_booking_free_seats( $departure_id, $exclude_booking = 0 ) {
	$total = (int) get_post_meta( $departure_id, 'tropa_seats_total', true );
	if ( ! $total ) {
		return null;
	}
	$taken = (int) get_post_meta( $departure_id, 'tropa_seats_taken', true )
		+ tropa_booking_seats_from_site( $departure_id, $exclude_booking )
		+ tropa_booking_seats_on_hold( $departure_id, $exclude_booking );
	return max( 0, $total - $taken );
}

/**
 * Две заявки в одну секунду не должны обе получить последнее место.
 * GET_LOCK есть в MySQL. Если база его не умеет, заявка всё равно сохраняется.
 */
function tropa_booking_with_seat_lock( $departure_id, $callback ) {
	global $wpdb;
	$name = 'tropa_seat_' . (int) $departure_id;
	$got  = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $name ) );
	try {
		return $callback();
	} finally {
		if ( 1 === (int) $got ) {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) );
		}
	}
}
