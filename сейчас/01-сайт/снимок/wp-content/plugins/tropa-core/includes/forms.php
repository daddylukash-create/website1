<?php
/**
 * Форма заявки [tropa_request_form] и её обработка.
 * Плагин бронирования перехватывает заявки на конкретный выезд
 * через фильтр tropa_request_handle и создаёт бронь вместо обычной заявки.
 */
defined( 'ABSPATH' ) || exit;

function tropa_lead_statuses() {
	return array(
		'new'     => 'Новая',
		'in_work' => 'В работе',
		'closed'  => 'Закрыта',
	);
}

/** Ссылки на документы для подписи у галочки согласия. */
function tropa_consent_label_html() {
	$consent = tropa_page_url( 'consent_page' );
	$policy  = tropa_page_url( 'policy_page' );
	$t1 = esc_html( tropa__( 'согласие на обработку персональных данных' ) );
	$t2 = esc_html( tropa__( 'политикой обработки персональных данных' ) );
	$a1 = $consent ? '<a href="' . esc_url( $consent ) . '" target="_blank" rel="noopener">' . $t1 . '</a>' : $t1;
	$a2 = $policy ? '<a href="' . esc_url( $policy ) . '" target="_blank" rel="noopener">' . $t2 . '</a>' : $t2;
	return sprintf( esc_html( tropa__( 'Я даю %1$s и ознакомлен(а) с %2$s.' ) ), $a1, $a2 );
}

/** Подпись времени: защищает от ботов, которые отправляют форму мгновенно. */
function tropa_form_stamp() {
	$t = time();
	return $t . '.' . substr( wp_hash( 'tropa_form|' . $t ), 0, 16 );
}

function tropa_form_stamp_ok( $stamp ) {
	$parts = explode( '.', (string) $stamp );
	if ( 2 !== count( $parts ) ) {
		return false;
	}
	$t = (int) $parts[0];
	if ( ! hash_equals( substr( wp_hash( 'tropa_form|' . $t ), 0, 16 ), $parts[1] ) ) {
		return false;
	}
	$age = time() - $t;
	return $age >= 3 && $age <= 14 * DAY_IN_SECONDS;
}

/** Общие скрытые поля всех форм: антиспам и капча. */
function tropa_form_protection_fields() {
	$html  = '<input type="hidden" name="tropa_stamp" value="' . esc_attr( tropa_form_stamp() ) . '">';
	$html .= '<label class="hp-field" aria-hidden="true">' . esc_html( tropa__( 'Сайт' ) ) . ' <input type="text" name="website" tabindex="-1" autocomplete="off"></label>';
	$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	$back = $host ? set_url_scheme( 'http://' . $host . $uri ) : home_url( '/' );
	$html .= '<input type="hidden" name="tropa_back" value="' . esc_attr( $back ) . '">';
	if ( function_exists( 'tropa_lang' ) ) {
		$html .= '<input type="hidden" name="tropa_lang" value="' . esc_attr( tropa_lang() ) . '">';
	}
	$key = tropa_opt( 'smartcaptcha_client' );
	if ( $key ) {
		wp_enqueue_script( 'yandex-smartcaptcha', 'https://smartcaptcha.yandexcloud.net/captcha.js', array(), null, array( 'strategy' => 'defer' ) );
		$html .= '<div class="smart-captcha" data-sitekey="' . esc_attr( $key ) . '"></div>';
	}
	return $html;
}

/** Проверка антиспама. Возвращает текст ошибки или ''. */
function tropa_form_protection_check() {
	if ( ! empty( $_POST['website'] ) ) {
		return 'spam';
	}
	if ( ! tropa_form_stamp_ok( isset( $_POST['tropa_stamp'] ) ? sanitize_text_field( wp_unslash( $_POST['tropa_stamp'] ) ) : '' ) ) {
		return 'expired';
	}
	$ip  = tropa_client_ip();
	$key = 'tropa_rl_' . md5( $ip );
	$hits = (int) get_transient( $key );
	if ( $hits >= (int) apply_filters( 'tropa_rate_limit', 6 ) ) {
		return 'rate';
	}
	set_transient( $key, $hits + 1, 10 * MINUTE_IN_SECONDS );

	$secret = tropa_opt( 'smartcaptcha_server' );
	if ( $secret ) {
		$token = isset( $_POST['smart-token'] ) ? sanitize_text_field( wp_unslash( $_POST['smart-token'] ) ) : '';
		$resp  = wp_remote_get(
			add_query_arg(
				array( 'secret' => $secret, 'token' => $token, 'ip' => $ip ),
				'https://smartcaptcha.yandexcloud.net/validate'
			),
			array( 'timeout' => 5 )
		);
		if ( ! is_wp_error( $resp ) ) {
			$body = json_decode( wp_remote_retrieve_body( $resp ), true );
			if ( empty( $body['status'] ) || 'ok' !== $body['status'] ) {
				return 'captcha';
			}
		}
	}
	return '';
}

function tropa_form_error_messages() {
	return array(
		'spam'      => 'Не удалось отправить форму. Попробуйте ещё раз.',
		'expired'   => 'Страница устарела. Обновите её и отправьте форму снова.',
		'rate'      => 'Слишком много заявок подряд. Попробуйте через 10 минут или позвоните нам.',
		'captcha'   => 'Подтвердите, что вы не робот.',
		'name'      => 'Укажите имя.',
		'phone'     => 'Укажите телефон полностью.',
		'email'     => 'Укажите корректную почту.',
		'consent'   => 'Без согласия на обработку персональных данных мы не можем принять заявку.',
		'terms'      => 'Подтвердите, что ознакомились с условиями бронирования.',
		'experience' => 'Укажите, ходили ли вы раньше в походы.',
		'departure' => 'Этот выезд недоступен для записи. Выберите другую дату.',
		'date'      => 'Укажите желаемую дату.',
		'span'      => 'Проверьте даты: конец раньше начала или поездка короче срока программы.',
		'region'    => 'Выберите территорию поездки.',
		'save'      => 'Не удалось сохранить заявку. Позвоните нам, пожалуйста.',
	);
}

/** Сохранённая запись о согласии. */
function tropa_consent_record( $extra = array() ) {
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	return array_merge(
		array(
			'lang'     => function_exists( 'tropa_lang' ) ? tropa_lang() : 'ru',
			'at'       => current_time( 'mysql' ),
			'ip'       => tropa_client_ip(),
			'version'  => (string) tropa_opt( 'consent_version' ),
			'document' => tropa_page_url( 'consent_page' ),
			'ua'       => mb_substr( $ua, 0, 200 ),
		),
		$extra
	);
}

/** Выезды для выпадающего списка формы. */
function tropa_form_departure_options( $tour_id = 0, $selected = 0 ) {
	$deps = tropa_query_departures( array( 'tour_id' => $tour_id ) );
	$html = '';
	$groups = tropa_group_by_month( $deps );
	foreach ( $groups as $ym => $items ) {
		$html .= '<optgroup label="' . esc_attr( tropa_month_title( $ym ) ) . '">';
		foreach ( $items as $d ) {
			if ( ! $d['bookable'] ) {
				continue;
			}
			$label = tropa_date_range( $d['start'], $d['end'] ) . ( $tour_id ? '' : ' · ' . $d['title'] );
			if ( 'full' === $d['status'] ) {
				$label .= ' (' . tropa__( 'лист ожидания' ) . ')';
			} elseif ( null !== $d['seats_free'] ) {
				$label .= ' · ' . $d['seats_label'];
			}
			$html .= '<option value="' . (int) $d['id'] . '"' . selected( (int) $selected, (int) $d['id'], false ) . '>' . esc_html( $label ) . '</option>';
		}
		$html .= '</optgroup>';
	}
	return $html;
}

/**
 * Прошедший выезд не попадает в список будущих дат.
 * Без этой строки сохранение старой заявки сбрасывало бы выезд на «не выбран».
 */
function tropa_form_keep_departure_option( $selected ) {
	$selected = (int) $selected;
	if ( ! $selected ) {
		return '';
	}
	$fresh = tropa_form_departure_options( 0, $selected );
	if ( preg_match( '/value="' . $selected . '"(?!\d)/', $fresh ) ) {
		return '';
	}
	$d     = function_exists( 'tropa_departure_data' ) ? tropa_departure_data( $selected ) : array();
	$label = $d
		? tropa_date_range( $d['start'], $d['end'] ) . ' · ' . $d['title'] . ' (прошедший выезд)'
		: 'Выезд №' . $selected;
	return '<option value="' . $selected . '" selected>' . esc_html( $label ) . '</option>';
}

/**
 * [tropa_request_form tour="ID" departure="ID" title=""]
 */
add_shortcode(
	'tropa_request_form',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'tour' => 0, 'departure' => 0 ), $atts, 'tropa_request_form' );
		$tour = (int) $atts['tour'];
		$sel  = (int) $atts['departure'];
		if ( ! $sel && isset( $_GET['departure'] ) ) {
			$sel = absint( $_GET['departure'] );
		}

		ob_start();
		$sent = isset( $_GET['sent'] ) ? sanitize_key( $_GET['sent'] ) : '';
		if ( in_array( $sent, array( 'lead', 'booking', 'waitlist' ), true ) ) {
			if ( 'booking' === $sent ) {
				$msg = 'Предварительная заявка отправлена! Мы свяжемся с вами в течение рабочего дня, подтвердим наличие мест и пришлём реквизиты для предоплаты.';
			} elseif ( 'waitlist' === $sent ) {
				$msg = 'Свободных мест сейчас нет. Мы записали вас в лист ожидания и напишем, если место появится.';
			} else {
				$msg = 'Спасибо! Заявка отправлена. Менеджер свяжется с вами в течение рабочего дня.';
			}
			echo '<div class="notice notice--ok" role="status">' . esc_html( tropa__( apply_filters( 'tropa_request_success_message', $msg, $sent ) ) ) . '</div>';
			return ob_get_clean();
		}
		$err = isset( $_GET['form_error'] ) ? sanitize_key( $_GET['form_error'] ) : '';
		$messages = tropa_form_error_messages();
		if ( $err && isset( $messages[ $err ] ) ) {
			echo '<div class="notice notice--error" role="alert">' . esc_html( tropa__( $messages[ $err ] ) ) . '</div>';
		}
		$email_required = (bool) apply_filters( 'tropa_request_email_required', false );
		$options = tropa_form_departure_options( $tour, $sel );
		?>
		<form class="form js-request-form js-validate" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tropa_request">
			<input type="hidden" name="tropa_anchor" value="<?php echo $tour ? 'book' : 'request'; ?>">
			<?php echo tropa_form_protection_fields(); // Экранировано внутри. ?>
			<label class="field">
				<span><?php echo esc_html( tropa__( $tour ? 'Дата выезда' : 'Тур и дата' ) ); ?> <span class="req">*</span></span>
				<select name="departure_id" required data-error="<?php echo esc_attr( tropa__( 'Выберите выезд' ) ); ?>">
					<option value=""><?php echo esc_html( tropa__( $tour ? 'Выберите дату' : 'Выберите выезд' ) ); ?></option>
					<option value="0" <?php selected( isset( $_GET['departure'] ) && '0' === $_GET['departure'] ); ?>><?php echo esc_html( tropa__( 'Пока не определился — нужна консультация' ) ); ?></option>
					<?php echo $options; // Экранировано в tropa_form_departure_options(). ?>
				</select>
			</label>
			<div class="form-row">
				<label class="field"><span><?php echo esc_html( tropa__( 'Имя' ) ); ?> <span class="req">*</span></span><input type="text" name="name" maxlength="100" autocomplete="name" required></label>
				<label class="field"><span><?php echo esc_html( tropa__( 'Телефон' ) ); ?> <span class="req">*</span></span><input type="tel" name="phone" maxlength="30" autocomplete="tel" placeholder="+7" required data-error="<?php echo esc_attr( tropa__( 'Укажите телефон полностью' ) ); ?>"></label>
			</div>
			<div class="form-row">
				<label class="field"><span><?php echo esc_html( tropa__( 'Почта' ) ); ?><?php echo $email_required ? ' <span class="req">*</span>' : ''; ?></span><input type="email" name="email" maxlength="100" autocomplete="email"<?php echo $email_required ? ' required data-error="' . esc_attr( tropa__( 'Укажите почту — пришлём подтверждение' ) ) . '"' : ''; ?>><?php if ( $email_required ) : ?><span class="form-note"><?php echo esc_html( tropa__( 'Письмо с подтверждением придёт в любом случае: это письменный след заявки.' ) ); ?></span><?php endif; ?></label>
				<label class="field"><span><?php echo esc_html( tropa__( 'Сколько человек' ) ); ?></span><input type="number" name="people" min="1" max="50" value="1"></label>
			</div>
			<?php do_action( 'tropa_request_form_extra' ); ?>
			<label class="field"><span><?php echo esc_html( tropa__( 'Комментарий' ) ); ?></span><textarea name="comment" maxlength="2000" placeholder="<?php echo esc_attr( tropa__( 'Пожелания и вопросы' ) ); ?>"></textarea></label>
			<label class="consent">
				<input type="checkbox" name="consent_pd" value="1" required data-error="<?php echo esc_attr( tropa__( 'Без согласия мы не можем принять заявку' ) ); ?>">
				<span><?php echo tropa_consent_label_html(); // Экранировано внутри. ?></span>
			</label>
			<?php do_action( 'tropa_request_form_after_consent' ); ?>
			<button class="btn btn--accent btn--block" type="submit"><?php echo esc_html( tropa__( apply_filters( 'tropa_request_submit_label', 'Отправить заявку' ) ) ); ?></button>
			<p class="form-note"><?php echo esc_html( tropa__( apply_filters( 'tropa_request_note', 'Заявка ни к чему не обязывает. Мы свяжемся с вами и ответим на вопросы.' ) ) ); ?></p>
		</form>
		<?php
		return ob_get_clean();
	}
);

/** Возврат на страницу формы с результатом. */
function tropa_form_redirect( $args, $anchor = 'request' ) {
	$back = isset( $_POST['tropa_back'] ) ? esc_url_raw( wp_unslash( $_POST['tropa_back'] ) ) : '';
	$back = wp_validate_redirect( $back, home_url( '/' ) );
	$back = remove_query_arg( array( 'sent', 'form_error' ), $back );
	$back = preg_replace( '/#.*$/', '', $back );
	wp_safe_redirect( add_query_arg( $args, $back ) . '#' . $anchor );
	exit;
}

add_action( 'admin_post_nopriv_tropa_request', 'tropa_handle_request' );
add_action( 'admin_post_tropa_request', 'tropa_handle_request' );

function tropa_handle_request() {
	$anchor = isset( $_POST['tropa_anchor'] ) && 'book' === $_POST['tropa_anchor'] ? 'book' : 'request';
	$err    = tropa_form_protection_check();
	if ( $err ) {
		tropa_form_redirect( array( 'form_error' => $err ), $anchor );
	}

	$data = array(
		'name'         => mb_substr( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ), 0, 100 ),
		'phone'        => mb_substr( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ), 0, 30 ),
		'email'        => mb_substr( sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ), 0, 100 ),
		'people'       => max( 1, min( 50, absint( $_POST['people'] ?? 1 ) ) ),
		'comment'      => mb_substr( sanitize_textarea_field( wp_unslash( $_POST['comment'] ?? '' ) ), 0, 2000 ),
		'departure_id' => absint( $_POST['departure_id'] ?? 0 ),
		'experience'   => sanitize_key( wp_unslash( $_POST['experience'] ?? '' ) ),
		'consent'      => ! empty( $_POST['consent_pd'] ),
	);

	if ( '' === $data['name'] ) {
		$err = 'name';
	} elseif ( strlen( preg_replace( '/\D+/', '', $data['phone'] ) ) < 10 ) {
		$err = 'phone';
	} elseif ( ( '' !== $data['email'] && ! is_email( $data['email'] ) ) || ( '' === $data['email'] && apply_filters( 'tropa_request_email_required', false ) ) ) {
		$err = 'email';
	} elseif ( ! $data['consent'] ) {
		$err = 'consent';
	}
	if ( ! $err && $data['departure_id'] ) {
		$dep = get_post( $data['departure_id'] );
		if ( ! $dep || 'tropa_departure' !== $dep->post_type || 'publish' !== $dep->post_status ) {
			$err = 'departure';
		} else {
			$d = tropa_departure_data( $dep );
			if ( ! $d['bookable'] ) {
				$err = 'departure';
			}
		}
	}
	$err = (string) apply_filters( 'tropa_request_validate', $err, $data );
	if ( $err ) {
		tropa_form_redirect( array( 'form_error' => $err ), $anchor );
	}

	$data['consent_record'] = tropa_consent_record();

	/* Бронь вместо заявки. Ожидается array( 'type' => 'booking', 'id' => int ). */
	$handled = apply_filters( 'tropa_request_handle', null, $data );
	if ( is_array( $handled ) && ! empty( $handled['id'] ) ) {
		tropa_form_redirect( array( 'sent' => $handled['type'] ), $anchor );
	}

	$lead_id = tropa_create_lead( $data );
	if ( ! $lead_id ) {
		tropa_form_redirect( array( 'form_error' => 'save' ), $anchor );
	}
	tropa_form_redirect( array( 'sent' => 'lead' ), $anchor );
}

function tropa_create_lead( $data ) {
	$lead_id = wp_insert_post(
		array(
			'post_type'   => 'tropa_lead',
			'post_status' => 'publish',
			'post_title'  => 'Заявка — ' . $data['name'],
		),
		true
	);
	if ( is_wp_error( $lead_id ) ) {
		return 0;
	}
	wp_update_post( array( 'ID' => $lead_id, 'post_title' => 'Заявка №' . $lead_id . ' — ' . $data['name'] ) );
	foreach ( array( 'name', 'phone', 'email', 'people', 'comment', 'departure_id' ) as $k ) {
		update_post_meta( $lead_id, 'tropa_' . $k, $data[ $k ] );
	}
	update_post_meta( $lead_id, 'tropa_status', 'new' );
	update_post_meta( $lead_id, 'tropa_consent', $data['consent_record'] );
	update_post_meta( $lead_id, 'tropa_source', isset( $_POST['tropa_back'] ) ? esc_url_raw( wp_unslash( $_POST['tropa_back'] ) ) : '' );

	$tour = '';
	if ( $data['departure_id'] ) {
		$d    = tropa_departure_data( $data['departure_id'] );
		$tour = $d ? $d['title'] . ', ' . tropa_date_range( $d['start'], $d['end'] ) : '';
	}
	tropa_notify_staff(
		'Новая заявка №' . $lead_id,
		array(
			'Тур'      => $tour ? $tour : 'не выбран, нужна консультация',
			'Имя'      => $data['name'],
			'Телефон'  => $data['phone'],
			'Почта'    => $data['email'],
			'Человек'  => $data['people'],
			'Комментарий' => $data['comment'],
		),
		admin_url( 'post.php?post=' . $lead_id . '&action=edit' )
	);
	do_action( 'tropa_lead_created', $lead_id, $data );
	return $lead_id;
}
