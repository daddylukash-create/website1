<?php
/**
 * Форма с бронированием: заявка на конкретный выезд становится предварительной бронью.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'tropa_request_email_required', '__return_true' );

add_filter( 'tropa_request_submit_label', fn() => tropa__( 'Отправить заявку на бронь' ) );

add_filter(
	'tropa_request_note',
	function () {
		return tropa_booking_hold_sentence();
	}
);

add_filter(
	'tropa_request_success_message',
	function ( $msg, $sent ) {
		if ( 'booking' !== $sent ) {
			return $msg;
		}
		return tropa_booking_hold_sentence();
	},
	10,
	2
);

add_action(
	'tropa_request_form_extra',
	function () {
		echo '<label class="field"><span>' . esc_html( tropa__( 'Опыт' ) ) . '</span>';
		echo '<select name="experience" data-experience data-error="' . esc_attr( tropa__( 'Укажите, ходили ли вы раньше в походы' ) ) . '">';
		echo '<option value="">' . esc_html( tropa__( 'Выберите' ) ) . '</option>';
		foreach ( tropa_booking_experience_choices() as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '">' . esc_html( tropa__( $label ) ) . '</option>';
		}
		echo '</select></label>';
		echo "<script>(function(f){function s(){var d=f.querySelector('[name=departure_id]'),e=f.querySelector('[data-experience]');if(d&&e)e.required=d.value!==''&&d.value!=='0';}f.addEventListener('change',s);s();})(document.currentScript.previousElementSibling.closest('form'));</script>";
	}
);

add_filter(
	'tropa_request_validate',
	function ( $err, $data ) {
		if ( $err || empty( $data['departure_id'] ) ) {
			return $err;
		}
		if ( ! isset( tropa_booking_experience_choices()[ $data['experience'] ?? '' ] ) ) {
			return 'experience';
		}
		return $err;
	},
	10,
	2
);

function tropa_booking_terms_label() {
	$url = tropa_page_url( 'offer_page' );
	$t   = esc_html( tropa__( 'условиями бронирования, оплаты и отмены' ) );
	$a   = $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . $t . '</a>' : $t;
	return sprintf( esc_html( tropa__( 'Я ознакомлен(а) с %s.' ) ), $a );
}

add_action(
	'tropa_request_form_after_consent',
	function () {
		echo '<label class="consent"><input type="checkbox" name="consent_terms" value="1" data-error="' . esc_attr( tropa__( 'Подтвердите, что ознакомились с условиями' ) ) . '" data-terms><span>'
			. tropa_booking_terms_label() // Экранировано внутри.
			. '</span></label>';
		/* Галочка условий обязательна только для брони конкретного выезда, не для консультации. */
		echo "<script>(function(f){function s(){var d=f.querySelector('[name=departure_id]'),t=f.querySelector('[data-terms]');if(d&&t)t.required=d.value!==''&&d.value!=='0';}f.addEventListener('change',s);s();})(document.currentScript.previousElementSibling.closest('form'));</script>";
	}
);

add_filter(
	'tropa_request_validate',
	function ( $err, $data ) {
		if ( ! $err && $data['departure_id'] && empty( $_POST['consent_terms'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- проверка выполнена в обработчике ядра.
			return 'terms';
		}
		return $err;
	},
	10,
	2
);

add_filter(
	'tropa_request_handle',
	function ( $handled, $data ) {
		if ( $handled || ! $data['departure_id'] ) {
			return $handled;
		}
		$data['consent_record']['terms_at']      = current_time( 'mysql' );
		$data['consent_record']['terms_document'] = tropa_page_url( 'offer_page' );
		$id = tropa_booking_create( $data );
		if ( ! $id ) {
			return null;
		}
		$type = 'waitlist' === (string) tropa_booking_get( $id, 'status' ) ? 'waitlist' : 'booking';
		return array( 'type' => $type, 'id' => $id );
	},
	10,
	2
);
