<?php
/**
 * Раз в час: напоминания о предоплате и снятие броней с истёкшим сроком.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'tropa_booking_hourly', 'tropa_booking_run_deadlines' );

function tropa_booking_run_deadlines() {
	$today    = current_time( 'Y-m-d' );
	$tomorrow = wp_date( 'Y-m-d', time() + DAY_IN_SECONDS );

	$awaiting = get_posts(
		array(
			'post_type'      => 'tropa_booking',
			'post_status'    => 'any',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'meta_query'     => array(
				array( 'key' => 'tropa_status', 'value' => array( 'preliminary', 'awaiting_payment' ), 'compare' => 'IN' ),
				array( 'key' => 'tropa_deadline', 'compare' => 'EXISTS' ),
			),
		)
	);
	foreach ( $awaiting as $id ) {
		$deadline = (string) tropa_booking_get( $id, 'deadline' );
		if ( ! $deadline ) {
			continue;
		}
		if ( $deadline < $today ) {
			delete_post_meta( $id, 'tropa_hold_until' );
			tropa_booking_set_status( $id, 'expired', true );
			tropa_notify_staff( 'Бронь №' . $id . ': срок предоплаты истёк', array(), admin_url( 'post.php?post=' . $id . '&action=edit' ) );
		} elseif ( 'awaiting_payment' === (string) tropa_booking_get( $id, 'status' ) && $deadline <= $tomorrow && ! tropa_booking_get( $id, 'reminded' ) && tropa_payment_instructions_ready() ) {
			tropa_booking_mail( $id, 'reminder' );
			update_post_meta( $id, 'tropa_reminded', 1 );
		}
	}

	/* Выезды, которые уже закончились: оплаченные брони → «Тур состоялся». */
	$done = get_posts(
		array(
			'post_type'      => 'tropa_booking',
			'post_status'    => 'any',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'meta_query'     => array( array( 'key' => 'tropa_status', 'value' => array( 'prepaid', 'paid' ), 'compare' => 'IN' ) ),
		)
	);
	foreach ( $done as $id ) {
		$dep = (int) tropa_booking_get( $id, 'departure_id', 0 );
		$end = $dep ? (string) get_post_meta( $dep, 'tropa_date_end', true ) : '';
		if ( $end && $end < $today ) {
			tropa_booking_set_status( $id, 'completed', false );
		}
	}
}
