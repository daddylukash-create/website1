<?php
/**
 * Публикации в Telegram-канал клуба: новости, туры, выезды и расписание на месяц.
 * В канал уходит только публичная информация с сайта — без персональных данных клиентов.
 */
defined( 'ABSPATH' ) || exit;

/** Типы записей, которые можно отправлять в канал. */
function tropa_tg_post_types() {
	return apply_filters( 'tropa_tg_post_types', array( 'post', 'tropa_tour', 'tropa_departure' ) );
}

/* ---------- Настройки ---------- */
add_filter(
	'tropa_settings_defaults',
	function ( $d ) {
		return array_merge(
			$d,
			array(
				'tg_photo'  => 1,
				'tg_button' => 'Подробнее на сайте',
			)
		);
	}
);

add_filter(
	'tropa_settings_sections',
	function ( $sections ) {
		$sections['tgchannel'] = array(
			'title'  => 'Telegram-канал',
			'fields' => array(
				'tg_channel_id'    => array( 'label' => 'Адрес канала', 'type' => 'text', 'placeholder' => '@tropa_club', 'help' => 'Публичный канал — адрес с @, закрытый — числовой ID вида -1001234567890. Бота нужно добавить в канал администратором с правом «Публикация сообщений».' ),
				'tg_channel_url'   => array( 'label' => 'Ссылка на канал для посетителей', 'type' => 'url', 'placeholder' => 'https://t.me/tropa_club', 'help' => 'Появится кнопка «Подписаться» в блоке новостей и в подвале сайта.' ),
				'tg_channel_token' => array( 'label' => 'Токен бота', 'type' => 'password', 'help' => 'Можно оставить пустым — тогда используется бот из вкладки «Уведомления». Новый бот создаётся у @BotFather командой /newbot.' ),
				'tg_photo'         => array( 'label' => 'Прикладывать фото записи', 'type' => 'checkbox', 'help' => 'Если у новости или тура есть изображение записи, пост уйдёт с фото. Подпись к фото короче: до 1024 знаков.' ),
				'tg_button'        => array( 'label' => 'Текст кнопки под постом', 'type' => 'text', 'help' => 'Кнопка ведёт на страницу на сайте. Например: «Подробнее на сайте» или «Записаться».' ),
				'tg_footer'        => array( 'label' => 'Подпись в конце поста', 'type' => 'text', 'placeholder' => '#тропа #походы', 'help' => 'Необязательно: хештеги или короткий призыв.' ),
				'tg_silent'        => array( 'label' => 'Публиковать без звука', 'type' => 'checkbox', 'help' => 'Подписчики получат уведомление без звукового сигнала.' ),
				'tg_auto_default'  => array( 'label' => 'Галочка «Отправить в Телеграм» включена у новых новостей', 'type' => 'checkbox' ),
			),
		);
		return $sections;
	}
);

/** Токен и канал. Пустой массив — канал не настроен. */
function tropa_tg_config() {
	$token = trim( (string) tropa_opt( 'tg_channel_token' ) );
	if ( ! $token ) {
		$token = trim( (string) tropa_opt( 'telegram_bot_token' ) );
	}
	$chat = trim( (string) tropa_opt( 'tg_channel_id' ) );
	if ( $chat && '@' !== $chat[0] && ! preg_match( '/^-?\d+$/', $chat ) ) {
		$chat = '@' . preg_replace( '~^(https?://)?t\.me/~', '', $chat );
	}
	return ( $token && $chat ) ? array( 'token' => $token, 'chat' => $chat ) : array();
}

/* ---------- Запрос к Telegram ---------- */

/**
 * @return array ok (bool), result (mixed), error (понятный текст), raw (описание от Telegram).
 */
function tropa_tg_api( $method, $params ) {
	$cfg = tropa_tg_config();
	if ( ! $cfg ) {
		return array( 'ok' => false, 'error' => 'Канал не настроен: заполните «Тропа → Настройки → Telegram-канал».', 'raw' => '' );
	}
	$res = wp_remote_post(
		'https://api.telegram.org/bot' . rawurlencode( $cfg['token'] ) . '/' . $method,
		array(
			'timeout' => 15,
			'body'    => $params,
		)
	);
	if ( is_wp_error( $res ) ) {
		return array( 'ok' => false, 'error' => 'Нет связи с Telegram: ' . $res->get_error_message() . '. Возможно, хостинг блокирует api.telegram.org.', 'raw' => $res->get_error_message() );
	}
	$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
	if ( ! is_array( $data ) ) {
		return array( 'ok' => false, 'error' => 'Telegram вернул непонятный ответ (код ' . (int) wp_remote_retrieve_response_code( $res ) . ').', 'raw' => '' );
	}
	if ( ! empty( $data['ok'] ) ) {
		return array( 'ok' => true, 'result' => $data['result'] ?? null, 'error' => '', 'raw' => '' );
	}
	$raw = (string) ( $data['description'] ?? '' );
	return array( 'ok' => false, 'error' => tropa_tg_human_error( (int) ( $data['error_code'] ?? 0 ), $raw ), 'raw' => $raw );
}

function tropa_tg_human_error( $code, $raw ) {
	$r = strtolower( $raw );
	if ( 401 === $code || false !== strpos( $r, 'unauthorized' ) ) {
		return 'Неверный токен бота. Скопируйте токен заново у @BotFather.';
	}
	if ( false !== strpos( $r, 'chat not found' ) ) {
		return 'Канал не найден. Проверьте адрес канала и что бот добавлен в канал.';
	}
	if ( false !== strpos( $r, 'not enough rights' ) || false !== strpos( $r, 'administrator' ) || false !== strpos( $r, 'not a member' ) || 403 === $code ) {
		return 'У бота нет права публиковать. Сделайте его администратором канала с правом «Публикация сообщений».';
	}
	if ( false !== strpos( $r, 'message to edit not found' ) ) {
		return 'Пост в канале не найден — возможно, его удалили. Отправьте запись заново.';
	}
	if ( false !== strpos( $r, 'too many requests' ) ) {
		return 'Telegram просит подождать (слишком много запросов). Повторите через минуту.';
	}
	return 'Ошибка Telegram: ' . $raw;
}

/** Экранирование для режима HTML в Telegram. */
function tropa_tg_esc( $text ) {
	return htmlspecialchars( (string) $text, ENT_NOQUOTES, 'UTF-8' );
}

/* ---------- Текст поста ---------- */

/** Текст без разметки: из HTML записи. */
function tropa_tg_plain( $html ) {
	$text = wp_strip_all_tags( strip_shortcodes( (string) $html ) );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( "/\n{3,}/", "\n\n", preg_replace( "/[ \t]+/", ' ', $text ) ) );
}

/** Ссылка, на которую ведёт пост. */
function tropa_tg_link( $post ) {
	if ( 'tropa_departure' === $post->post_type ) {
		$d = tropa_departure_data( $post );
		return $d['url'] ? add_query_arg( 'departure', $d['id'], $d['url'] ) . '#book' : tropa_tg_schedule_url();
	}
	return (string) get_permalink( $post );
}

function tropa_tg_schedule_url() {
	$id = (int) tropa_opt( 'schedule_page' );
	return $id ? (string) get_permalink( $id ) : (string) get_post_type_archive_link( 'tropa_tour' );
}

/** Фото: только настоящие изображения из медиатеки (SVG-заглушки Telegram не принимает). */
function tropa_tg_photo( $post ) {
	if ( ! tropa_opt( 'tg_photo' ) || get_post_meta( $post->ID, 'tropa_tg_nophoto', true ) ) {
		return '';
	}
	$id = $post->ID;
	if ( 'tropa_departure' === $post->post_type ) {
		$id = (int) get_post_meta( $post->ID, 'tropa_tour_id', true );
	}
	if ( ! $id || ! has_post_thumbnail( $id ) ) {
		return '';
	}
	$url = (string) get_the_post_thumbnail_url( $id, 'large' );
	return preg_match( '/\.(jpe?g|png|webp)(\?.*)?$/i', $url ) ? $url : '';
}

/** Готовый текст по типу записи: [ заголовок, строки ]. */
function tropa_tg_auto_parts( $post ) {
	if ( 'tropa_departure' === $post->post_type ) {
		$d     = tropa_departure_data( $post );
		$lines = array();
		$year  = $d['start'] ? ' ' . substr( $d['start'], 0, 4 ) : '';
		$lines[] = 'Даты: ' . tropa_date_range( $d['start'], $d['end'] ) . $year . ( $d['days'] ? ' (' . $d['days'] . ' ' . tropa_plural( $d['days'], 'день', 'дня', 'дней' ) . ')' : '' );
		if ( $d['region'] ) {
			$lines[] = 'Направление: ' . $d['region'];
		}
		if ( $d['difficulty'] ) {
			$labels  = tropa_difficulty_labels();
			$lines[] = 'Сложность: ' . $labels[ $d['difficulty'] ] . ' (' . $d['difficulty'] . ' из 5)';
		}
		if ( $d['guides'] ) {
			$lines[] = ( count( $d['guides'] ) > 1 ? 'Ведут: ' : 'Ведёт: ' ) . implode( ', ', wp_list_pluck( $d['guides'], 'post_title' ) );
		}
		if ( $d['price'] ) {
			$lines[] = 'Стоимость: ' . tropa_money( $d['price'] );
		}
		$lines[] = $d['seats_label'];
		if ( $d['note'] ) {
			$lines[] = $d['note'];
		}
		return array( $d['title'], $lines );
	}

	$lines = array();
	if ( 'tropa_tour' === $post->post_type ) {
		$intro = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( tropa_tg_plain( $post->post_content ), 30, '…' );
		if ( $intro ) {
			$lines[] = tropa_tg_plain( $intro );
			$lines[] = '';
		}
		$facts = array();
		$terms = get_the_terms( $post->ID, 'tropa_region' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$facts[] = implode( ', ', wp_list_pluck( $terms, 'name' ) );
		}
		$days = (int) get_post_meta( $post->ID, 'tropa_days', true );
		if ( $days ) {
			$facts[] = $days . ' ' . tropa_plural( $days, 'день', 'дня', 'дней' );
		}
		$diff = (int) get_post_meta( $post->ID, 'tropa_difficulty', true );
		if ( $diff ) {
			$labels  = tropa_difficulty_labels();
			$facts[] = 'сложность: ' . mb_strtolower( $labels[ $diff ] );
		}
		$price = (int) get_post_meta( $post->ID, 'tropa_price_from', true );
		if ( $price ) {
			$facts[] = 'от ' . tropa_money( $price );
		}
		if ( $facts ) {
			$lines[] = implode( ' · ', $facts );
		}
		$deps = tropa_query_departures( array( 'tour_id' => $post->ID, 'limit' => 3 ) );
		if ( $deps ) {
			$lines[] = '';
			$lines[] = 'Ближайшие даты:';
			foreach ( $deps as $dep ) {
				$d       = tropa_departure_data( $dep );
				$lines[] = '— ' . tropa_date_range( $d['start'], $d['end'] ) . ': ' . mb_strtolower( $d['seats_label'] );
			}
		}
		return array( get_the_title( $post ), $lines );
	}

	$intro = has_excerpt( $post ) ? $post->post_excerpt : wp_trim_words( tropa_tg_plain( $post->post_content ), 45, '…' );
	if ( $intro ) {
		$lines[] = tropa_tg_plain( $intro );
	}
	return array( get_the_title( $post ), $lines );
}

/**
 * Собирает пост: text (HTML для Telegram), photo, link.
 * Длина считается по видимому тексту: у подписи к фото лимит 1024 знака, у сообщения — 4096.
 */
function tropa_tg_compose( $post, $with_photo = true, $as_caption = false ) {
	$post  = get_post( $post );
	$photo = $with_photo ? tropa_tg_photo( $post ) : '';
	list( $title, $lines ) = tropa_tg_auto_parts( $post );
	$custom = trim( (string) get_post_meta( $post->ID, 'tropa_tg_text', true ) );
	$body   = '' !== $custom ? $custom : implode( "\n", $lines );
	$footer = trim( (string) tropa_opt( 'tg_footer' ) );
	return tropa_tg_format( $title, $body, $footer, ( $photo || $as_caption ) ? 1024 : 4096 ) + array(
		'photo' => $photo,
		'link'  => tropa_tg_link( $post ),
	);
}

function tropa_tg_format( $title, $body, $footer, $limit ) {
	$title  = html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, 'UTF-8' );
	$fixed  = mb_strlen( $title ) + ( $footer ? mb_strlen( $footer ) + 2 : 0 ) + 2;
	$room   = max( 0, $limit - $fixed );
	if ( mb_strlen( $body ) > $room ) {
		$body = rtrim( mb_substr( $body, 0, max( 0, $room - 1 ) ) ) . '…';
	}
	$html = '<b>' . tropa_tg_esc( $title ) . '</b>';
	if ( '' !== trim( $body ) ) {
		$html .= "\n\n" . tropa_tg_esc( $body );
	}
	if ( $footer ) {
		$html .= "\n\n" . tropa_tg_esc( $footer );
	}
	return array( 'text' => $html );
}

function tropa_tg_keyboard( $link ) {
	$label = trim( (string) tropa_opt( 'tg_button' ) );
	if ( ! $label || ! wp_http_validate_url( $link ) ) {
		return '';
	}
	return wp_json_encode( array( 'inline_keyboard' => array( array( array( 'text' => $label, 'url' => $link ) ) ) ) );
}

/* ---------- Отправка ---------- */

/**
 * Отправляет пост в канал или обновляет уже опубликованный.
 *
 * @param int    $post_id
 * @param string $mode send — новый пост (если уже отправлен, ничего не делает); update — правка поста; resend — новый пост повторно.
 * @return array ok, error, message_id
 */
function tropa_tg_publish( $post_id, $mode = 'send' ) {
	$post = get_post( $post_id );
	if ( ! $post || ! in_array( $post->post_type, tropa_tg_post_types(), true ) ) {
		return array( 'ok' => false, 'error' => 'Эту запись нельзя отправить в канал.' );
	}
	if ( 'publish' !== $post->post_status ) {
		return array( 'ok' => false, 'error' => 'Сначала опубликуйте запись на сайте.' );
	}
	$cfg = tropa_tg_config();
	if ( ! $cfg ) {
		return array( 'ok' => false, 'error' => 'Канал не настроен: заполните «Тропа → Настройки → Telegram-канал».' );
	}
	$msg_id = (int) get_post_meta( $post_id, 'tropa_tg_msg', true );
	if ( 'send' === $mode && $msg_id ) {
		return array( 'ok' => true, 'error' => '', 'message_id' => $msg_id );
	}
	if ( 'update' === $mode && ! $msg_id ) {
		$mode = 'send';
	}

	$lock = 'tropa_tg_lock_' . $post_id;
	if ( get_transient( $lock ) ) {
		return array( 'ok' => false, 'error' => 'Отправка уже идёт. Обновите страницу через несколько секунд.' );
	}
	set_transient( $lock, 1, 60 );

	if ( 'update' === $mode ) {
		$result = tropa_tg_edit( $post, $msg_id, $cfg );
		$action = 'Пост обновлён';
	} else {
		$result = tropa_tg_send_new( $post, $cfg );
		$action = 'resend' === $mode ? 'Отправлено повторно' : 'Отправлено';
	}
	delete_transient( $lock );

	if ( $result['ok'] ) {
		if ( ! empty( $result['message_id'] ) ) {
			update_post_meta( $post_id, 'tropa_tg_msg', (int) $result['message_id'] );
			update_post_meta( $post_id, 'tropa_tg_kind', $result['kind'] );
		}
		delete_post_meta( $post_id, 'tropa_tg_send' );
		tropa_tg_log( $post_id, true, $action . ( ! empty( $result['note'] ) ? ' (' . $result['note'] . ')' : '' ) );
	} else {
		tropa_tg_log( $post_id, false, $result['error'] );
	}
	return $result;
}

function tropa_tg_send_new( $post, $cfg ) {
	$msg = tropa_tg_compose( $post );
	$kb  = tropa_tg_keyboard( $msg['link'] );
	$base = array(
		'chat_id'              => $cfg['chat'],
		'parse_mode'           => 'HTML',
		'disable_notification' => tropa_opt( 'tg_silent' ) ? 'true' : 'false',
	);
	if ( $kb ) {
		$base['reply_markup'] = $kb;
	}
	$note = '';
	if ( $msg['photo'] ) {
		$res = tropa_tg_api( 'sendPhoto', $base + array( 'photo' => $msg['photo'], 'caption' => $msg['text'] ) );
		if ( $res['ok'] ) {
			return array( 'ok' => true, 'error' => '', 'message_id' => (int) ( $res['result']['message_id'] ?? 0 ), 'kind' => 'photo' );
		}
		if ( ! preg_match( '/photo|file|url|image|wrong type/i', $res['raw'] ) ) {
			return $res;
		}
		/* Telegram не смог скачать фото (например, сайт закрыт паролем) — отправляем без фото. */
		$msg  = tropa_tg_compose( $post, false );
		$note = 'без фото: Telegram не смог загрузить изображение';
	}
	$res = tropa_tg_api( 'sendMessage', $base + array( 'text' => $msg['text'], 'disable_web_page_preview' => 'true' ) );
	if ( ! $res['ok'] && $kb && preg_match( '/button|url/i', $res['raw'] ) ) {
		unset( $base['reply_markup'] );
		$res  = tropa_tg_api( 'sendMessage', $base + array( 'text' => $msg['text'] . "\n\n" . tropa_tg_esc( $msg['link'] ), 'disable_web_page_preview' => 'true' ) );
		$note = trim( $note . ' ссылка текстом вместо кнопки' );
	}
	if ( ! $res['ok'] ) {
		return $res;
	}
	return array( 'ok' => true, 'error' => '', 'message_id' => (int) ( $res['result']['message_id'] ?? 0 ), 'kind' => 'text', 'note' => $note );
}

function tropa_tg_edit( $post, $msg_id, $cfg ) {
	$is_photo = 'photo' === get_post_meta( $post->ID, 'tropa_tg_kind', true );
	/* Тип сообщения в Telegram не меняется: у поста с фото и после правки остаётся подпись до 1024 знаков. */
	$msg      = tropa_tg_compose( $post, $is_photo, $is_photo );
	$params   = array(
		'chat_id'    => $cfg['chat'],
		'message_id' => $msg_id,
		'parse_mode' => 'HTML',
	);
	$kb = tropa_tg_keyboard( $msg['link'] );
	if ( $kb ) {
		$params['reply_markup'] = $kb;
	}
	if ( $is_photo ) {
		$res = tropa_tg_api( 'editMessageCaption', $params + array( 'caption' => $msg['text'] ) );
	} else {
		$res = tropa_tg_api( 'editMessageText', $params + array( 'text' => $msg['text'], 'disable_web_page_preview' => 'true' ) );
	}
	if ( ! $res['ok'] && false !== stripos( $res['raw'], 'not modified' ) ) {
		return array( 'ok' => true, 'error' => '', 'note' => 'текст не изменился' );
	}
	return $res['ok'] ? array( 'ok' => true, 'error' => '' ) : $res;
}

/** Журнал: последние 10 записей у самой записи и последние 30 — общий. */
function tropa_tg_log( $post_id, $ok, $text ) {
	$entry = array(
		'time' => time(),
		'ok'   => $ok ? 1 : 0,
		'text' => $text,
		'user' => get_current_user_id(),
	);
	if ( $post_id ) {
		$log = get_post_meta( $post_id, 'tropa_tg_log', true );
		$log = is_array( $log ) ? $log : array();
		array_unshift( $log, $entry );
		update_post_meta( $post_id, 'tropa_tg_log', array_slice( $log, 0, 10 ) );
	}
	$all = get_option( 'tropa_tg_journal', array() );
	$all = is_array( $all ) ? $all : array();
	array_unshift( $all, $entry + array( 'post' => (int) $post_id ) );
	update_option( 'tropa_tg_journal', array_slice( $all, 0, 30 ), false );
}

/** Ссылка на пост в канале. */
function tropa_tg_post_url( $msg_id ) {
	$cfg = tropa_tg_config();
	if ( ! $cfg || ! $msg_id ) {
		return '';
	}
	if ( '@' === $cfg['chat'][0] ) {
		return 'https://t.me/' . substr( $cfg['chat'], 1 ) . '/' . (int) $msg_id;
	}
	if ( 0 === strpos( $cfg['chat'], '-100' ) ) {
		return 'https://t.me/c/' . substr( $cfg['chat'], 4 ) . '/' . (int) $msg_id;
	}
	return '';
}

/* ---------- Блок в редакторе ---------- */
add_action(
	'add_meta_boxes',
	function () {
		foreach ( tropa_tg_post_types() as $type ) {
			add_meta_box( 'tropa_tg_box', 'Telegram-канал', 'tropa_tg_render_box', $type, 'side', 'high' );
		}
	}
);

function tropa_tg_render_box( $post ) {
	wp_nonce_field( 'tropa_tg_save', 'tropa_tg_nonce' );
	$cfg    = tropa_tg_config();
	$msg_id = (int) get_post_meta( $post->ID, 'tropa_tg_msg', true );
	$flag   = get_post_meta( $post->ID, 'tropa_tg_send', true );
	if ( '' === $flag && 'auto-draft' === $post->post_status && 'post' === $post->post_type ) {
		$flag = tropa_opt( 'tg_auto_default' ) ? '1' : '';
	}
	$text = (string) get_post_meta( $post->ID, 'tropa_tg_text', true );

	$log = get_post_meta( $post->ID, 'tropa_tg_log', true );
	$log = is_array( $log ) ? $log : array();
	if ( isset( $_GET['tropa_tg'], $_GET['tropa_tg_msg'] ) ) {
		$ok = 'ok' === sanitize_key( $_GET['tropa_tg'] );
		printf( '<div class="notice inline %s"><p>%s</p></div>', $ok ? 'notice-success' : 'notice-error', esc_html( sanitize_text_field( wp_unslash( $_GET['tropa_tg_msg'] ) ) ) );
	} elseif ( $log && ! $log[0]['ok'] && time() - (int) $log[0]['time'] < 120 ) {
		/* Отправка при сохранении не прошла — показываем причину сразу. */
		echo '<div class="notice inline notice-error"><p>' . esc_html( 'Не отправлено: ' . $log[0]['text'] ) . '</p></div>';
	}

	if ( ! $cfg ) {
		printf(
			'<p>Канал ещё не подключён. <a href="%s">Подключить</a> — понадобится адрес канала и бот-администратор.</p>',
			esc_url( admin_url( 'admin.php?page=tropa&tab=tgchannel' ) )
		);
	}

	if ( $msg_id ) {
		$url = tropa_tg_post_url( $msg_id );
		echo '<p><strong style="color:#2f7d4f">✓ Уже в канале</strong>';
		if ( $url ) {
			echo ' · <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">открыть пост</a>';
		}
		echo '</p>';
	} else {
		$label = 'publish' === $post->post_status ? 'Отправить в Телеграм при сохранении' : 'Отправить в Телеграм при публикации';
		printf(
			'<p><label><input type="checkbox" name="tropa_tg_send" value="1"%s> <strong>%s</strong></label></p>',
			checked( '1', (string) $flag, false ),
			esc_html( $label )
		);
		if ( 'future' === $post->post_status ) {
			echo '<p class="description">Запись запланирована — пост уйдёт в канал в момент её публикации.</p>';
		}
	}

	echo '<p><label for="tropa_tg_text"><strong>Свой текст для канала</strong></label>';
	echo '<textarea class="widefat" rows="5" id="tropa_tg_text" name="tropa_tg_text" placeholder="Пусто — текст соберётся сам из записи">' . esc_textarea( $text ) . '</textarea>';
	echo '<span class="description">Заголовок, кнопка-ссылка и подпись добавятся автоматически.</span></p>';
	if ( tropa_opt( 'tg_photo' ) ) {
		printf(
			'<p><label><input type="checkbox" name="tropa_tg_photo" value="1"%s> Приложить изображение записи</label></p>',
			checked( '', (string) get_post_meta( $post->ID, 'tropa_tg_nophoto', true ), false )
		);
	}

	if ( 'auto-draft' !== $post->post_status ) {
		$msg = tropa_tg_compose( $post );
		echo '<p style="margin-bottom:4px"><strong>Так пост будет выглядеть</strong> <span class="description">(обновится после сохранения)</span></p>';
		echo '<div style="background:#effdde;border-radius:12px;padding:10px 12px;font-size:13px;line-height:1.45;white-space:pre-wrap;word-wrap:break-word">';
		if ( $msg['photo'] ) {
			echo '<img src="' . esc_url( $msg['photo'] ) . '" alt="" style="display:block;width:100%;border-radius:8px;margin-bottom:8px">';
		}
		echo wp_kses( $msg['text'], array( 'b' => array() ) );
		echo '</div>';
		$button = trim( (string) tropa_opt( 'tg_button' ) );
		if ( $button ) {
			echo '<div style="margin-top:4px;padding:8px;border-radius:8px;background:#e4ecf2;text-align:center;font-size:13px;font-weight:600">' . esc_html( $button ) . ' ↗</div>';
		}
	}

	if ( $cfg && 'publish' === $post->post_status && current_user_can( 'publish_posts' ) ) {
		echo '<p style="display:flex;flex-wrap:wrap;gap:6px;margin-top:12px">';
		if ( $msg_id ) {
			printf( '<a class="button button-primary" href="%s">Обновить пост в канале</a>', esc_url( tropa_tg_action_url( $post->ID, 'update' ) ) );
			printf( '<a class="button" href="%s" onclick="return confirm(\'Опубликовать запись в канале ещё раз новым постом?\')">Отправить заново</a>', esc_url( tropa_tg_action_url( $post->ID, 'resend' ) ) );
		} else {
			printf( '<a class="button button-primary" href="%s">Отправить сейчас</a>', esc_url( tropa_tg_action_url( $post->ID, 'send' ) ) );
		}
		echo '</p><p class="description">Кнопки берут последнюю сохранённую версию — сначала сохраните изменения.</p>';
	}

	if ( $log ) {
		echo '<details style="margin-top:8px"><summary>История отправок</summary><ul style="margin:6px 0 0">';
		foreach ( array_slice( $log, 0, 5 ) as $e ) {
			printf(
				'<li style="color:%s">%s — %s</li>',
				$e['ok'] ? '#2f7d4f' : '#b3261e',
				esc_html( wp_date( 'd.m.Y H:i', (int) $e['time'] ) ),
				esc_html( $e['text'] )
			);
		}
		echo '</ul></details>';
	}
}

function tropa_tg_action_url( $post_id, $do ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=tropa_tg&do=' . $do . '&post=' . (int) $post_id ), 'tropa_tg_' . $do . '_' . (int) $post_id );
}

/* Сохранение блока. Приоритет 20 — после полей выезда, чтобы в посте были свежие даты и места. */
add_action(
	'save_post',
	function ( $post_id, $post ) {
		if ( ! isset( $_POST['tropa_tg_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tropa_tg_nonce'] ), 'tropa_tg_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, tropa_tg_post_types(), true ) ) {
			return;
		}
		$text = isset( $_POST['tropa_tg_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['tropa_tg_text'] ) ) : '';
		if ( '' === $text ) {
			delete_post_meta( $post_id, 'tropa_tg_text' );
		} else {
			update_post_meta( $post_id, 'tropa_tg_text', $text );
		}
		if ( tropa_opt( 'tg_photo' ) ) {
			if ( empty( $_POST['tropa_tg_photo'] ) ) {
				update_post_meta( $post_id, 'tropa_tg_nophoto', '1' );
			} else {
				delete_post_meta( $post_id, 'tropa_tg_nophoto' );
			}
		}
		if ( get_post_meta( $post_id, 'tropa_tg_msg', true ) ) {
			return;
		}
		if ( empty( $_POST['tropa_tg_send'] ) ) {
			delete_post_meta( $post_id, 'tropa_tg_send' );
			return;
		}
		update_post_meta( $post_id, 'tropa_tg_send', '1' );
		if ( 'publish' === $post->post_status && current_user_can( 'publish_posts' ) ) {
			tropa_tg_publish( $post_id, 'send' );
		}
	},
	20,
	2
);

/* Отложенные записи: пост уходит, когда WordPress публикует запись по расписанию. */
add_action(
	'transition_post_status',
	function ( $new, $old, $post ) {
		if ( 'publish' !== $new || 'publish' === $old || isset( $_POST['tropa_tg_nonce'] ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, tropa_tg_post_types(), true ) || ! get_post_meta( $post->ID, 'tropa_tg_send', true ) ) {
			return;
		}
		/* Ждём, пока WordPress допишет поля записи, затем отправляем. */
		add_action(
			'shutdown',
			function () use ( $post ) {
				tropa_tg_publish( $post->ID, 'send' );
			}
		);
	},
	10,
	3
);

/* Кнопки «Отправить сейчас», «Обновить пост», «Отправить заново». */
add_action(
	'admin_post_tropa_tg',
	function () {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$do      = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		if ( ! in_array( $do, array( 'send', 'update', 'resend' ), true ) ) {
			wp_die( 'Неизвестное действие.' );
		}
		check_admin_referer( 'tropa_tg_' . $do . '_' . $post_id );
		if ( ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'publish_posts' ) ) {
			wp_die( 'Недостаточно прав.' );
		}
		$res  = tropa_tg_publish( $post_id, $do );
		$done = array(
			'send'   => 'пост опубликован в канале.',
			'update' => 'пост в канале обновлён.',
			'resend' => 'пост опубликован ещё раз.',
		);
		$args = array(
			'tropa_tg'     => $res['ok'] ? 'ok' : 'error',
			'tropa_tg_msg' => $res['ok'] ? 'Готово: ' . $done[ $do ] : $res['error'],
		);
		wp_safe_redirect( add_query_arg( $args, get_edit_post_link( $post_id, 'url' ) ) );
		exit;
	}
);

/* Колонка «Telegram» в списках новостей, туров и выездов. */
add_action(
	'admin_init',
	function () {
		foreach ( tropa_tg_post_types() as $type ) {
			add_filter(
				'manage_' . $type . '_posts_columns',
				function ( $cols ) {
					$cols['tropa_tg'] = 'Telegram';
					return $cols;
				},
				20
			);
			add_action(
				'manage_' . $type . '_posts_custom_column',
				function ( $col, $post_id ) {
					if ( 'tropa_tg' !== $col ) {
						return;
					}
					if ( get_post_meta( $post_id, 'tropa_tg_msg', true ) ) {
						echo '<span style="color:#2f7d4f" title="Опубликовано в канале">✓ в канале</span>';
					} elseif ( get_post_meta( $post_id, 'tropa_tg_send', true ) ) {
						echo '<span title="Уйдёт в канал при публикации">ждёт публикации</span>';
					} else {
						echo '—';
					}
				},
				10,
				2
			);
		}
	}
);

/* ---------- Раздел «Тропа → Telegram»: расписание на месяц, проверка, журнал ---------- */
add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'tropa', 'Telegram-канал', 'Telegram-канал', 'publish_posts', 'tropa-telegram', 'tropa_tg_render_page' );
	},
	15
);

/** Текст «Расписание на месяц» без разметки — его можно поправить перед отправкой. */
function tropa_tg_digest_text( $month ) {
	$nom   = tropa_months( 'nom' );
	$ts    = strtotime( $month . '-01' );
	$title = 'Расписание на ' . mb_strtolower( $nom[ (int) gmdate( 'n', $ts ) ] ) . ' ' . gmdate( 'Y', $ts );
	$deps  = tropa_query_departures( array( 'month' => $month, 'from' => max( $month . '-01', current_time( 'Y-m-d' ) ) ) );
	$lines = array( $title, '' );
	if ( ! $deps ) {
		$lines[] = 'Выездов в этом месяце пока нет — следите за анонсами.';
	}
	foreach ( $deps as $dep ) {
		$d    = tropa_departure_data( $dep );
		$line = tropa_date_range( $d['start'], $d['end'] ) . ' — ' . $d['title'];
		if ( $d['price'] ) {
			$line .= ', от ' . tropa_money( $d['price'] );
		}
		$lines[] = $line . ' (' . mb_strtolower( $d['seats_label'] ) . ')';
	}
	$lines[] = '';
	$lines[] = 'Бронь — на сайте, место закрепляется после предоплаты.';
	return implode( "\n", $lines );
}

function tropa_tg_render_page() {
	if ( ! current_user_can( 'publish_posts' ) ) {
		return;
	}
	$cfg    = tropa_tg_config();
	$months = array();
	$nom    = tropa_months( 'nom' );
	for ( $i = 0; $i < 6; $i++ ) {
		$ts                             = strtotime( gmdate( 'Y-m-01', current_time( 'timestamp' ) ) . ' +' . $i . ' month' );
		$months[ gmdate( 'Y-m', $ts ) ] = $nom[ (int) gmdate( 'n', $ts ) ] . ' ' . gmdate( 'Y', $ts );
	}
	$month = isset( $_GET['month'] ) ? sanitize_text_field( wp_unslash( $_GET['month'] ) ) : '';
	if ( ! isset( $months[ $month ] ) ) {
		$month = array_key_first( $months );
	}
	$notice = isset( $_GET['tg_notice'] ) ? sanitize_text_field( wp_unslash( $_GET['tg_notice'] ) ) : '';
	$state  = isset( $_GET['tg_state'] ) && 'ok' === $_GET['tg_state'] ? 'success' : 'error';
	?>
	<div class="wrap">
		<h1>Telegram-канал</h1>
		<?php if ( $notice ) : ?>
			<div class="notice notice-<?php echo esc_attr( $state ); ?>"><p><?php echo esc_html( $notice ); ?></p></div>
		<?php endif; ?>

		<?php if ( ! $cfg ) : ?>
			<div class="notice notice-warning inline"><p>Канал не подключён. Заполните адрес канала и токен бота в <a href="<?php echo esc_url( admin_url( 'admin.php?page=tropa&tab=tgchannel' ) ); ?>">настройках</a>.</p></div>
		<?php else : ?>
			<p>Канал: <strong><?php echo esc_html( $cfg['chat'] ); ?></strong>.
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tropa_tg_check' ), 'tropa_tg_check' ) ); ?>">Проверить подключение</a></p>
		<?php endif; ?>

		<h2>Как отправить новость, тур или выезд</h2>
		<p>Откройте запись и в правой колонке, в блоке «Telegram-канал», отметьте «Отправить в Телеграм». Пост уйдёт при публикации. Уже опубликованную запись можно отправить кнопкой «Отправить сейчас», а после правок — нажать «Обновить пост в канале».</p>

		<h2>Расписание на месяц</h2>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="margin-bottom:12px">
			<input type="hidden" name="page" value="tropa-telegram">
			<label for="tropa_tg_month">Месяц:</label>
			<select id="tropa_tg_month" name="month">
				<?php foreach ( $months as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>"<?php selected( $key, $month ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button class="button" type="submit">Собрать текст</button>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tropa_tg_digest">
			<input type="hidden" name="month" value="<?php echo esc_attr( $month ); ?>">
			<?php wp_nonce_field( 'tropa_tg_digest' ); ?>
			<textarea name="text" class="large-text" rows="14" style="max-width:720px"><?php echo esc_textarea( tropa_tg_digest_text( $month ) ); ?></textarea>
			<p class="description">Первая строка станет жирным заголовком. Под постом будет кнопка на страницу расписания.</p>
			<?php submit_button( 'Отправить в канал', 'primary', 'submit', true, $cfg ? array() : array( 'disabled' => 'disabled' ) ); ?>
		</form>

		<h2>Последние публикации</h2>
		<?php
		$journal = get_option( 'tropa_tg_journal', array() );
		if ( ! is_array( $journal ) || ! $journal ) :
			echo '<p>Публикаций пока не было.</p>';
		else :
			?>
			<table class="widefat striped" style="max-width:960px">
				<thead><tr><th>Когда</th><th>Что</th><th>Результат</th><th>Кто</th></tr></thead>
				<tbody>
				<?php foreach ( $journal as $e ) : ?>
					<?php $user = $e['user'] ? get_userdata( (int) $e['user'] ) : null; ?>
					<tr>
						<td><?php echo esc_html( wp_date( 'd.m.Y H:i', (int) $e['time'] ) ); ?></td>
						<td>
							<?php
							if ( ! empty( $e['post'] ) && get_post( (int) $e['post'] ) ) {
								echo '<a href="' . esc_url( (string) get_edit_post_link( (int) $e['post'] ) ) . '">' . esc_html( get_the_title( (int) $e['post'] ) ) . '</a>';
							} else {
								echo 'Расписание на месяц';
							}
							?>
						</td>
						<td style="color:<?php echo $e['ok'] ? '#2f7d4f' : '#b3261e'; ?>"><?php echo esc_html( $e['text'] ); ?></td>
						<td><?php echo esc_html( $user ? $user->display_name : '—' ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

function tropa_tg_page_redirect( $ok, $text, $month = '' ) {
	$args = array(
		'page'      => 'tropa-telegram',
		'tg_state'  => $ok ? 'ok' : 'error',
		'tg_notice' => rawurlencode( $text ),
	);
	if ( $month ) {
		$args['month'] = $month;
	}
	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
}

add_action(
	'admin_post_tropa_tg_digest',
	function () {
		check_admin_referer( 'tropa_tg_digest' );
		if ( ! current_user_can( 'publish_posts' ) ) {
			wp_die( 'Недостаточно прав.' );
		}
		$month = isset( $_POST['month'] ) ? sanitize_text_field( wp_unslash( $_POST['month'] ) ) : '';
		$text  = isset( $_POST['text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) : '';
		$text  = trim( $text );
		if ( '' === $text ) {
			tropa_tg_page_redirect( false, 'Текст пустой — нечего отправлять.', $month );
		}
		$cfg   = tropa_tg_config();
		$parts = preg_split( '/\r\n|\r|\n/', $text, 2 );
		$msg   = tropa_tg_format( $parts[0], trim( $parts[1] ?? '' ), trim( (string) tropa_opt( 'tg_footer' ) ), 4096 );
		$params = array(
			'chat_id'                  => $cfg ? $cfg['chat'] : '',
			'text'                     => $msg['text'],
			'parse_mode'               => 'HTML',
			'disable_web_page_preview' => 'true',
			'disable_notification'     => tropa_opt( 'tg_silent' ) ? 'true' : 'false',
		);
		$kb = tropa_tg_keyboard( tropa_tg_schedule_url() );
		if ( $kb ) {
			$params['reply_markup'] = $kb;
		}
		$res = tropa_tg_api( 'sendMessage', $params );
		tropa_tg_log( 0, $res['ok'], $res['ok'] ? 'Расписание отправлено' : $res['error'] );
		tropa_tg_page_redirect( $res['ok'], $res['ok'] ? 'Расписание опубликовано в канале.' : $res['error'], $month );
	}
);

/* «Проверить подключение»: бот существует, канал найден, бот — администратор с правом публикации. */
add_action(
	'admin_post_tropa_tg_check',
	function () {
		check_admin_referer( 'tropa_tg_check' );
		if ( ! current_user_can( 'publish_posts' ) ) {
			wp_die( 'Недостаточно прав.' );
		}
		$cfg = tropa_tg_config();
		$me  = tropa_tg_api( 'getMe', array() );
		if ( ! $me['ok'] ) {
			tropa_tg_page_redirect( false, $me['error'] );
		}
		$chat = tropa_tg_api( 'getChat', array( 'chat_id' => $cfg['chat'] ) );
		if ( ! $chat['ok'] ) {
			tropa_tg_page_redirect( false, $chat['error'] );
		}
		$member = tropa_tg_api( 'getChatMember', array( 'chat_id' => $cfg['chat'], 'user_id' => (int) $me['result']['id'] ) );
		$status = $member['ok'] ? (string) ( $member['result']['status'] ?? '' ) : '';
		$can    = 'creator' === $status || ( 'administrator' === $status && ! empty( $member['result']['can_post_messages'] ) );
		$name   = (string) ( $chat['result']['title'] ?? $cfg['chat'] );
		if ( ! $can ) {
			tropa_tg_page_redirect( false, 'Канал «' . $name . '» найден, но бот @' . $me['result']['username'] . ' не может публиковать. Сделайте его администратором с правом «Публикация сообщений».' );
		}
		tropa_tg_page_redirect( true, 'Всё в порядке: бот @' . $me['result']['username'] . ' может публиковать в канал «' . $name . '».' );
	}
);
