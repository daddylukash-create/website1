<?php
/**
 * Заявки в админке: колонки, фильтр по статусу, карточка заявки, счётчик новых.
 */
defined( 'ABSPATH' ) || exit;

add_filter(
	'manage_tropa_lead_posts_columns',
	function ( $cols ) {
		return array(
			'cb'           => $cols['cb'],
			'title'        => 'Заявка',
			'tropa_status' => 'Статус',
			'tropa_tour'   => 'Тур',
			'tropa_phone'  => 'Телефон',
			'tropa_people' => 'Человек',
			'date'         => 'Получена',
		);
	}
);

add_action(
	'manage_tropa_lead_posts_custom_column',
	function ( $col, $id ) {
		switch ( $col ) {
			case 'tropa_status':
				$statuses = tropa_lead_statuses();
				$s = get_post_meta( $id, 'tropa_status', true );
				$colors = array( 'new' => '#d63638', 'in_work' => '#dba617', 'closed' => '#50575e' );
				printf( '<strong style="color:%s">%s</strong>', esc_attr( $colors[ $s ] ?? '#50575e' ), esc_html( $statuses[ $s ] ?? $s ) );
				break;
			case 'tropa_tour':
				$dep = (int) get_post_meta( $id, 'tropa_departure_id', true );
				if ( $dep ) {
					$d = tropa_departure_data( $dep );
					echo $d ? esc_html( $d['title'] . ', ' . tropa_date_range( $d['start'], $d['end'] ) ) : '—';
				} else {
					echo 'Консультация';
				}
				break;
			case 'tropa_phone':
				$phone = get_post_meta( $id, 'tropa_phone', true );
				echo $phone ? '<a href="' . esc_attr( tropa_phone_href( $phone ) ) . '">' . esc_html( $phone ) . '</a>' : '—';
				break;
			case 'tropa_people':
				echo (int) get_post_meta( $id, 'tropa_people', true );
				break;
		}
	},
	10,
	2
);

add_action(
	'restrict_manage_posts',
	function ( $post_type ) {
		if ( 'tropa_lead' !== $post_type ) {
			return;
		}
		$cur = isset( $_GET['tropa_status'] ) ? sanitize_key( $_GET['tropa_status'] ) : '';
		echo '<select name="tropa_status"><option value="">Все статусы</option>';
		foreach ( tropa_lead_statuses() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}
);

add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'tropa_lead' !== $q->get( 'post_type' ) ) {
			return;
		}
		if ( ! empty( $_GET['tropa_status'] ) ) {
			$q->set( 'meta_query', array( array( 'key' => 'tropa_status', 'value' => sanitize_key( $_GET['tropa_status'] ) ) ) );
		}
	}
);

/* ---------- Карточка заявки ---------- */
add_action(
	'add_meta_boxes_tropa_lead',
	function () {
		add_meta_box( 'tropa_lead_main', 'Заявка', 'tropa_render_lead_box', 'tropa_lead', 'normal', 'high' );
		add_meta_box( 'tropa_lead_consent', 'Согласие на обработку ПДн', 'tropa_render_consent_box', 'tropa_lead', 'side' );
	}
);

function tropa_render_lead_box( $post ) {
	wp_nonce_field( 'tropa_lead_save', 'tropa_lead_nonce' );
	$v = function ( $k ) use ( $post ) {
		return get_post_meta( $post->ID, 'tropa_' . $k, true );
	};
	if ( $v( 'anonymized' ) ) {
		echo '<p><strong>Персональные данные удалены ' . esc_html( $v( 'anonymized' ) ) . '.</strong></p>';
	}
	$status = $v( 'status' ) ? $v( 'status' ) : 'new';
	?>
	<table class="form-table">
		<tr><th>Статус</th><td><select name="tropa_status">
			<?php foreach ( tropa_lead_statuses() as $k => $label ) : ?>
				<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $status, $k ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select></td></tr>
		<tr><th>Выезд</th><td><select name="tropa_departure_id"><option value="0">Консультация / не выбран</option><?php echo tropa_form_departure_options( 0, (int) $v( 'departure_id' ) ); // Экранировано внутри. ?><?php echo tropa_form_keep_departure_option( (int) $v( 'departure_id' ) ); // Экранировано внутри. ?></select></td></tr>
		<tr><th>Имя</th><td><input class="regular-text" name="tropa_name" value="<?php echo esc_attr( $v( 'name' ) ); ?>"></td></tr>
		<tr><th>Телефон</th><td><input class="regular-text" name="tropa_phone" value="<?php echo esc_attr( $v( 'phone' ) ); ?>">
			<?php if ( $v( 'phone' ) ) : ?> <a class="button" href="<?php echo esc_attr( tropa_phone_href( $v( 'phone' ) ) ); ?>">Позвонить</a><?php endif; ?></td></tr>
		<tr><th>Почта</th><td><input class="regular-text" type="email" name="tropa_email" value="<?php echo esc_attr( $v( 'email' ) ); ?>"></td></tr>
		<tr><th>Как удобнее связаться</th><td><select name="tropa_contact_pref">
			<?php foreach ( tropa_contact_pref_choices() as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $v( 'contact_pref' ), $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
			<p class="description">Ставит менеджер после разговора. На сайте это поле не показывается.</p>
		</td></tr>
		<tr><th>Человек</th><td><input class="small-text" type="number" min="1" name="tropa_people" value="<?php echo esc_attr( $v( 'people' ) ? $v( 'people' ) : 1 ); ?>"></td></tr>
		<tr><th>Комментарий клиента</th><td><textarea class="large-text" rows="4" name="tropa_comment"><?php echo esc_textarea( $v( 'comment' ) ); ?></textarea></td></tr>
		<tr><th>Заметки менеджера</th><td><textarea class="large-text" rows="4" name="tropa_manager_note"><?php echo esc_textarea( $v( 'manager_note' ) ); ?></textarea>
			<p class="description">Клиент эти заметки не видит.</p></td></tr>
		<?php if ( $v( 'source' ) ) : ?><tr><th>Страница</th><td><?php echo esc_html( $v( 'source' ) ); ?></td></tr><?php endif; ?>
		<?php if ( function_exists( 'tropa_booking_create' ) ) : ?>
			<tr>
				<th>Перевод в бронь</th>
				<td>
					<?php
					$linked_booking = (int) $v( 'booking_id' );
					$dep_selected   = (int) $v( 'departure_id' );
					if ( $linked_booking && get_post( $linked_booking ) ) :
						?>
						<p><strong>Бронь уже создана:</strong> <a class="button" href="<?php echo esc_url( get_edit_post_link( $linked_booking ) ); ?>"><?php echo esc_html( get_the_title( $linked_booking ) ?: ( 'Бронь №' . $linked_booking ) ); ?></a></p>
					<?php elseif ( $dep_selected ) : ?>
						<?php $convert_url = wp_nonce_url( admin_url( 'admin-post.php?action=tropa_lead_to_booking&lead_id=' . (int) $post->ID ), 'tropa_lead_to_booking_' . (int) $post->ID ); ?>
						<p><a class="button button-primary" href="<?php echo esc_url( $convert_url ); ?>">Создать бронь из этой заявки (в 1 клик)</a></p>
						<p class="description">Перенесёт имя, телефон, почту, число участников, комментарий и штамп согласия на обработку персональных данных (152-ФЗ) в новую карточку бронирования и закроет заявку.</p>
					<?php else : ?>
						<p class="description">Чтобы перевести заявку в бронь в 1 клик, выберите конкретную дату в поле «Выезд» выше и нажмите «Обновить» — здесь появится кнопка создания брони.</p>
					<?php endif; ?>
				</td>
			</tr>
		<?php endif; ?>
	</table>
	<?php
}

function tropa_render_consent_box( $post ) {
	$c = get_post_meta( $post->ID, 'tropa_consent', true );
	if ( ! is_array( $c ) || empty( $c['at'] ) ) {
		echo '<p>Заявка создана вручную. Если клиент передал данные по телефону — получите согласие отдельно.</p>';
		return;
	}
	echo '<p>Дата и время: <strong>' . esc_html( $c['at'] ) . '</strong><br>';
	echo 'Версия текста: <strong>' . esc_html( $c['version'] ?? '' ) . '</strong><br>';
	if ( ! empty( $c['lang'] ) && 'ru' !== $c['lang'] ) {
		$lang_label = function_exists( 'tropa_language_label' ) ? tropa_language_label( $c['lang'] ) : strtoupper( $c['lang'] );
		echo 'Язык клиента: <strong>' . esc_html( $lang_label ) . '</strong><br>';
	}
	if ( ! empty( $c['ip'] ) ) {
		echo 'IP-адрес: ' . esc_html( $c['ip'] ) . '<br>';
	}
	if ( ! empty( $c['document'] ) ) {
		echo 'Документ: <a href="' . esc_url( $c['document'] ) . '" target="_blank">открыть</a>';
	}
	if ( ! empty( $c['terms_at'] ) ) {
		echo '<br>Условия бронирования приняты: ' . esc_html( $c['terms_at'] );
	}
	echo '</p>';
}

add_action(
	'save_post_tropa_lead',
	function ( $post_id ) {
		if ( ! isset( $_POST['tropa_lead_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tropa_lead_nonce'] ), 'tropa_lead_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$status = sanitize_key( wp_unslash( $_POST['tropa_status'] ?? 'new' ) );
		if ( isset( tropa_lead_statuses()[ $status ] ) ) {
			update_post_meta( $post_id, 'tropa_status', $status );
		}
		update_post_meta( $post_id, 'tropa_departure_id', absint( $_POST['tropa_departure_id'] ?? 0 ) );
		update_post_meta( $post_id, 'tropa_people', max( 1, absint( $_POST['tropa_people'] ?? 1 ) ) );
		foreach ( array( 'name', 'phone' ) as $k ) {
			update_post_meta( $post_id, 'tropa_' . $k, sanitize_text_field( wp_unslash( $_POST[ 'tropa_' . $k ] ?? '' ) ) );
		}
		update_post_meta( $post_id, 'tropa_email', sanitize_email( wp_unslash( $_POST['tropa_email'] ?? '' ) ) );
		update_post_meta( $post_id, 'tropa_contact_pref', tropa_contact_pref_sanitize( wp_unslash( $_POST['tropa_contact_pref'] ?? '' ) ) );
		update_post_meta( $post_id, 'tropa_comment', sanitize_textarea_field( wp_unslash( $_POST['tropa_comment'] ?? '' ) ) );
		update_post_meta( $post_id, 'tropa_manager_note', sanitize_textarea_field( wp_unslash( $_POST['tropa_manager_note'] ?? '' ) ) );

		$name = sanitize_text_field( wp_unslash( $_POST['tropa_name'] ?? '' ) );
		remove_all_actions( 'save_post_tropa_lead' );
		wp_update_post( array( 'ID' => $post_id, 'post_title' => 'Заявка №' . $post_id . ( $name ? ' — ' . $name : '' ) ) );
	}
);

/* Скрываем стандартное поле заголовка: он собирается автоматически. */
add_action(
	'admin_head',
	function () {
		$screen = get_current_screen();
		if ( $screen && in_array( $screen->post_type, array( 'tropa_lead', 'tropa_departure' ), true ) && 'post' === $screen->base ) {
			echo '<style>#titlediv{display:none}</style>';
		}
	}
);

/* Счётчик новых заявок в меню */
add_action(
	'admin_menu',
	function () {
		global $menu;
		$count = tropa_count_by_meta( 'tropa_lead', 'tropa_status', 'new' );
		if ( ! $count ) {
			return;
		}
		foreach ( $menu as $i => $item ) {
			if ( 'edit.php?post_type=tropa_lead' === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $count . '</span></span>';
			}
		}
	},
	99
);

function tropa_count_by_meta( $post_type, $key, $value ) {
	$q = new WP_Query(
		array(
			'post_type'      => $post_type,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array( array( 'key' => $key, 'value' => $value ) ),
		)
	);
	return (int) $q->found_posts;
}

/* Перевод заявки (tropa_lead) в карточку бронирования (tropa_booking) в 1 клик с сохранением согласия 152-ФЗ */
add_action(
	'admin_post_tropa_lead_to_booking',
	function () {
		$lead_id = isset( $_GET['lead_id'] ) ? absint( $_GET['lead_id'] ) : 0;
		if ( ! $lead_id || ! current_user_can( 'edit_post', $lead_id ) ) {
			wp_die( 'Недостаточно прав для перевода заявки в бронь.' );
		}
		check_admin_referer( 'tropa_lead_to_booking_' . $lead_id );
		if ( ! function_exists( 'tropa_booking_create' ) ) {
			wp_die( 'Модуль бронирования не активен.' );
		}
		$lead = get_post( $lead_id );
		if ( ! $lead || 'tropa_lead' !== $lead->post_type ) {
			wp_die( 'Заявка не найдена.' );
		}
		$existing_booking = (int) get_post_meta( $lead_id, 'tropa_booking_id', true );
		if ( $existing_booking && get_post( $existing_booking ) ) {
			wp_safe_redirect( get_edit_post_link( $existing_booking, 'raw' ) );
			exit;
		}
		$dep_id = (int) get_post_meta( $lead_id, 'tropa_departure_id', true );
		if ( ! $dep_id || 'tropa_departure' !== get_post_type( $dep_id ) ) {
			wp_die( 'Сначала выберите дату выезда в карточке заявки и сохраните её.' );
		}
		$consent = get_post_meta( $lead_id, 'tropa_consent', true );
		$res     = tropa_booking_create(
			array(
				'departure_id'   => $dep_id,
				'name'           => (string) get_post_meta( $lead_id, 'tropa_name', true ),
				'phone'          => (string) get_post_meta( $lead_id, 'tropa_phone', true ),
				'email'          => (string) get_post_meta( $lead_id, 'tropa_email', true ),
				'people'         => max( 1, (int) get_post_meta( $lead_id, 'tropa_people', true ) ),
				'experience'     => 'first',
				'comment'        => (string) get_post_meta( $lead_id, 'tropa_comment', true ),
				'consent_record' => is_array( $consent ) ? $consent : null,
			)
		);
		if ( empty( $res['ok'] ) || empty( $res['id'] ) ) {
			wp_die( esc_html( $res['error'] ?? 'Не удалось создать бронь.' ) );
		}
		$booking_id = (int) $res['id'];
		update_post_meta( $lead_id, 'tropa_booking_id', $booking_id );
		update_post_meta( $lead_id, 'tropa_status', 'closed' );
		$note = trim( (string) get_post_meta( $lead_id, 'tropa_manager_note', true ) );
		$line = wp_date( 'd.m.Y H:i' ) . ' — переведена в бронь №' . $booking_id;
		update_post_meta( $lead_id, 'tropa_manager_note', $note ? ( $note . "\n" . $line ) : $line );
		update_post_meta( $booking_id, 'tropa_lead_id', $lead_id );
		if ( function_exists( 'tropa_booking_log' ) ) {
			tropa_booking_log( $booking_id, 'Создана из заявки №' . $lead_id . ' (с переносом согласия ПДн).' );
		}
		wp_safe_redirect( get_edit_post_link( $booking_id, 'raw' ) );
		exit;
	}
);
