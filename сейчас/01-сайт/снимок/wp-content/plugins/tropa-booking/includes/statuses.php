<?php
/**
 * Статусы брони. occupies = бронь занимает места в группе.
 */
defined( 'ABSPATH' ) || exit;

function tropa_booking_statuses() {
	return array(
		'preliminary'       => array( 'label' => 'Предварительная', 'color' => '#2271b1', 'occupies' => false ),
		'awaiting_payment'  => array( 'label' => 'Ожидает предоплаты', 'color' => '#dba617', 'occupies' => false ),
		'prepaid'           => array( 'label' => 'Предоплата внесена', 'color' => '#00a32a', 'occupies' => true ),
		'paid'              => array( 'label' => 'Оплачено полностью', 'color' => '#007017', 'occupies' => true ),
		'waitlist'          => array( 'label' => 'Лист ожидания', 'color' => '#8c8f94', 'occupies' => false ),
		'expired'           => array( 'label' => 'Срок оплаты истёк', 'color' => '#b32d2e', 'occupies' => false ),
		'cancelled_client'  => array( 'label' => 'Отказ клиента', 'color' => '#50575e', 'occupies' => false ),
		'cancelled_company' => array( 'label' => 'Отменено компанией', 'color' => '#50575e', 'occupies' => false ),
		'completed'         => array( 'label' => 'Тур состоялся', 'color' => '#1d2327', 'occupies' => true ),
	);
}

function tropa_booking_status_label( $status ) {
	$all = tropa_booking_statuses();
	return $all[ $status ]['label'] ?? $status;
}

function tropa_booking_occupying_statuses() {
	return array_keys( array_filter( tropa_booking_statuses(), fn( $s ) => $s['occupies'] ) );
}

function tropa_booking_status_badge( $status ) {
	$all   = tropa_booking_statuses();
	$color = $all[ $status ]['color'] ?? '#50575e';
	return '<span style="display:inline-block;padding:2px 8px;border-radius:10px;background:' . esc_attr( $color ) . ';color:#fff;font-size:12px;font-weight:600">' . esc_html( tropa_booking_status_label( $status ) ) . '</span>';
}

function tropa_custom_request_statuses() {
	return array(
		'new'        => 'Новый',
		'in_work'    => 'В работе',
		'offer_sent' => 'Предложение отправлено',
		'won'        => 'Купил',
		'lost'       => 'Отказ',
	);
}
