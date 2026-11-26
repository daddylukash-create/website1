<?php
defined( 'ABSPATH' ) || exit;

/** Настройка из «Тропа → Настройки». */
function tropa_opt( $key, $default = '' ) {
	$opts = get_option( 'tropa_settings', array() );
	if ( ! is_array( $opts ) ) {
		$opts = array();
	}
	if ( function_exists( 'tropa_i18n_active' ) && tropa_i18n_active() && isset( tropa_i18n_option_keys()[ $key ] ) ) {
		$tr_key = $key . '_' . tropa_lang();
		if ( isset( $opts[ $tr_key ] ) && '' !== $opts[ $tr_key ] ) {
			return $opts[ $tr_key ];
		}
		$defaults = tropa_settings_defaults();
		$value    = isset( $opts[ $key ] ) && '' !== $opts[ $key ] ? $opts[ $key ] : ( $defaults[ $key ] ?? $default );
		return tropa__( $value );
	}
	if ( isset( $opts[ $key ] ) && '' !== $opts[ $key ] ) {
		return $opts[ $key ];
	}
	$defaults = tropa_settings_defaults();
	return $defaults[ $key ] ?? $default;
}

/** Включён ли обязательный плагин «Тропа — бронирование» (сайт один — расширенный). */
function tropa_is_pro() {
	return defined( 'TROPA_BOOKING_VERSION' );
}

add_action(
	'admin_notices',
	function () {
		if ( tropa_is_pro() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>Включите плагин «Тропа — бронирование»: без него на сайте не работают бронирование, новости, конструктор тура и страницы гидов.</p></div>';
	}
);

function tropa_plural( $n, $one, $few, $many ) {
	$n   = abs( (int) $n );
	if ( function_exists( 'tropa_i18n_active' ) && tropa_i18n_active() ) {
		// В английском две формы: 1 seat / 2 seats. Словарь хранит перевод формы «один» и «много».
		return 1 === $n ? tropa__( $one ) : tropa__( $many );
	}
	$m10 = $n % 10;
	$m100 = $n % 100;
	if ( 1 === $m10 && 11 !== $m100 ) {
		return $one;
	}
	if ( $m10 >= 2 && $m10 <= 4 && ( $m100 < 10 || $m100 >= 20 ) ) {
		return $few;
	}
	return $many;
}

function tropa_money( $amount ) {
	return number_format( (float) $amount, 0, ',', ' ' ) . ' ₽';
}

function tropa_months( $form = 'gen' ) {
	if ( function_exists( 'tropa_i18n_active' ) && tropa_i18n_active() ) {
		$full  = array( 1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );
		$short = array( 1 => 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' );
		$list  = apply_filters( 'tropa_months_i18n', array( 'gen' => $full, 'nom' => $full, 'short' => $short ), tropa_lang() );
		return $list[ $form ] ?? $list['gen'];
	}
	$gen   = array( 1 => 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря' );
	$short = array( 1 => 'янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек' );
	$nom   = array( 1 => 'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь' );
	return 'short' === $form ? $short : ( 'nom' === $form ? $nom : $gen );
}

/** «12–20 июля», «31 дек – 6 янв». */
function tropa_date_range( $start, $end = '' ) {
	$s = strtotime( $start );
	if ( ! $s ) {
		return '';
	}
	$e   = $end ? strtotime( $end ) : $s;
	$gen = tropa_months( 'gen' );
	$sh  = tropa_months( 'short' );
	if ( ! $e || $e === $s ) {
		return (int) gmdate( 'j', $s ) . ' ' . $gen[ (int) gmdate( 'n', $s ) ];
	}
	if ( gmdate( 'Y-m', $s ) === gmdate( 'Y-m', $e ) ) {
		return gmdate( 'j', $s ) . '–' . gmdate( 'j', $e ) . ' ' . $gen[ (int) gmdate( 'n', $e ) ];
	}
	return gmdate( 'j', $s ) . ' ' . $sh[ (int) gmdate( 'n', $s ) ] . ' – ' . gmdate( 'j', $e ) . ' ' . $sh[ (int) gmdate( 'n', $e ) ];
}

function tropa_days_between( $start, $end ) {
	$s = strtotime( $start );
	$e = strtotime( $end ? $end : $start );
	if ( ! $s || ! $e ) {
		return 0;
	}
	return (int) round( ( $e - $s ) / DAY_IN_SECONDS ) + 1;
}

function tropa_difficulty_labels() {
	$labels = array(
		1 => 'Легко',
		2 => 'Нормально',
		3 => 'Средне',
		4 => 'Сложно',
		5 => 'Очень сложно',
	);
	return function_exists( 'tropa__' ) && ! is_admin() ? array_map( 'tropa__', $labels ) : $labels;
}

function tropa_difficulty_html( $level, $tag = 'li' ) {
	$level  = max( 0, min( 5, (int) $level ) );
	$labels = tropa_difficulty_labels();
	if ( ! $level ) {
		return '';
	}
	$dots = '';
	for ( $i = 1; $i <= 5; $i++ ) {
		$dots .= $i <= $level ? '<i class="on"></i>' : '<i></i>';
	}
	return sprintf(
		'<%1$s class="chip diff" title="' . esc_attr( function_exists( 'tropa__' ) ? tropa__( 'Сложность' ) : 'Сложность' ) . ' %2$d / 5"><span class="diff__dots" aria-hidden="true">%3$s</span>%4$s</%1$s>',
		tag_escape( $tag ),
		$level,
		$dots,
		esc_html( $labels[ $level ] )
	);
}

/** IP посетителя. За прокси/CDN хостинга адрес можно поправить фильтром tropa_client_ip. */
function tropa_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip = filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	return apply_filters( 'tropa_client_ip', $ip );
}

/** Строки textarea → массив непустых строк. */
function tropa_lines( $text ) {
	$lines = preg_split( '/\r\n|\r|\n/', (string) $text );
	return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
}

/** Строки вида «Заголовок | текст» → массив пар. */
function tropa_pairs( $text ) {
	$out = array();
	foreach ( tropa_lines( $text ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		$out[] = array( $parts[0], $parts[1] ?? '' );
	}
	return $out;
}

/** Как человеку удобнее, чтобы менеджер вышел на связь. Пустое значение — ещё не спросили. */
function tropa_contact_pref_choices() {
	return array(
		''          => '— не указано —',
		'call'      => 'Звонок по телефону',
		'email'     => 'Письмо на почту',
		'messenger' => 'Сообщение в мессенджер',
	);
}

function tropa_contact_pref_sanitize( $value ) {
	$value = sanitize_key( (string) $value );
	return array_key_exists( $value, tropa_contact_pref_choices() ) ? $value : '';
}

function tropa_phone_href( $phone ) {
	$digits = preg_replace( '/\D+/', '', (string) $phone );
	if ( 11 === strlen( $digits ) && '8' === $digits[0] ) {
		$digits = '7' . substr( $digits, 1 );
	}
	return $digits ? 'tel:+' . $digits : '';
}

/** Ссылка на страницу из настроек (политика, согласие и т. п.). */
function tropa_page_url( $key ) {
	$id = (int) tropa_opt( $key );
	return $id ? get_permalink( $id ) : '';
}

/** Картинка направления: из настроек термина или встроенная иллюстрация темы. */
function tropa_region_image_url( $term ) {
	if ( ! $term instanceof WP_Term ) {
		return '';
	}
	$img = get_term_meta( $term->term_id, 'tropa_image', true );
	if ( $img ) {
		if ( is_numeric( $img ) ) {
			$url = wp_get_attachment_image_url( (int) $img, 'large' );
			if ( $url ) {
				return $url;
			}
		} else {
			return esc_url_raw( $img );
		}
	}
	if ( $term->parent ) {
		return tropa_region_image_url( get_term( $term->parent, 'tropa_region' ) );
	}
	return apply_filters( 'tropa_region_fallback_image', '', $term );
}
