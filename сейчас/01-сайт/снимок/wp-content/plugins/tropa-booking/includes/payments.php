<?php
/**
 * Онлайн-оплата: точка подключения на будущее.
 *
 * Сейчас оплата принимается вне сайта, менеджер отмечает её в карточке брони.
 * Чтобы подключить ЮKassa, CloudPayments или Т-Банк, нужно добавить класс-наследник
 * Tropa_Payment_Gateway и зарегистрировать его через фильтр tropa_payment_gateways.
 * Ссылка на оплату автоматически появится в письмах ({payment_link}), а оплата,
 * подтверждённая платёжной системой, — в карточке брони через tropa_booking_add_payment().
 */
defined( 'ABSPATH' ) || exit;

abstract class Tropa_Payment_Gateway {
	/** Уникальный код, например 'yookassa'. */
	abstract public function id();

	/** Название для админки. */
	abstract public function title();

	/** Включён ли способ (настроены ключи). */
	abstract public function enabled();

	/**
	 * Ссылка на оплату брони.
	 *
	 * @param int $booking_id ID брони.
	 * @param int $amount     Сумма к оплате, ₽.
	 * @return string Пусто, если ссылку создать не удалось.
	 */
	abstract public function payment_url( $booking_id, $amount );

	/** Обработка уведомления от платёжной системы (вызывается на /wp-json/tropa/v1/pay/{id}). */
	abstract public function handle_webhook( WP_REST_Request $request );
}

/** @return Tropa_Payment_Gateway[] */
function tropa_payment_gateways() {
	$list = apply_filters( 'tropa_payment_gateways', array() );
	return array_filter( $list, fn( $g ) => $g instanceof Tropa_Payment_Gateway && $g->enabled() );
}

function tropa_payment_link( $booking_id, $amount ) {
	if ( $amount <= 0 ) {
		return '';
	}
	foreach ( tropa_payment_gateways() as $gateway ) {
		$url = $gateway->payment_url( $booking_id, $amount );
		if ( $url ) {
			return $url;
		}
	}
	return '';
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'tropa/v1',
			'/pay/(?P<gateway>[a-z0-9_-]+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true', // Подлинность уведомления проверяет сам способ оплаты (подпись/секрет).
				'callback'            => function ( WP_REST_Request $request ) {
					foreach ( tropa_payment_gateways() as $gateway ) {
						if ( $gateway->id() === $request['gateway'] ) {
							return $gateway->handle_webhook( $request );
						}
					}
					return new WP_Error( 'tropa_no_gateway', 'Способ оплаты не найден', array( 'status' => 404 ) );
				},
			)
		);
	}
);
