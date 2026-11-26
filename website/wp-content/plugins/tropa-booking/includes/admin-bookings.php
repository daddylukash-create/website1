<?php
/**
 * Бронирования в админке: список с фильтрами, карточка брони (клиент, статус, оплаты, история).
 */
defined( 'ABSPATH' ) || exit;

/* ---------- Список ---------- */
add_filter(
	'manage_tropa_booking_posts_columns',
	function ( $cols ) {
		return array(
			'cb'        => $cols['cb'],
			'title'     => 'Бронь',
			'tb_status' => 'Статус',
			'tb_dep'    => 'Выезд',
			'tb_people' => 'Чел.',
			'tb_money'  => 'Оплачено / сумма',
			'tb_due'    => 'Срок предоплаты',
			'date'      => 'Создана',
		);
	}
);

add_action(
	'manage_tropa_booking_posts_custom_column',
	function ( $col, $id ) {
		switch ( $col ) {
			case 'tb_status':
				echo tropa_booking_status_badge( (string) tropa_booking_get( $id, 'status' ) ); // phpcs:ignore -- экранировано в функции.
				break;
			case 'tb_dep':
				$dep = (int) tropa_booking_get( $id, 'departure_id', 0 );
				$d   = $dep ? tropa_departure_data( $dep ) : array();
				echo $d ? esc_html( $d['title'] . ', ' . tropa_date_range( $d['start'], $d['end'] ) ) : '—';
				break;
			case 'tb_people':
				echo (int) tropa_booking_get( $id, 'people', 1 );
				break;
			case 'tb_money':
				echo esc_html( tropa_money( tropa_booking_get( $id, 'paid', 0 ) ) . ' / ' . tropa_money( tropa_booking_get( $id, 'total', 0 ) ) );
				break;
			case 'tb_due':
				$due = (string) tropa_booking_get( $id, 'deadline' );
				if ( $due && 'awaiting_payment' === tropa_booking_get( $id, 'status' ) ) {
					$late = $due < current_time( 'Y-m-d' );
					echo '<span style="color:' . ( $late ? '#b32d2e' : 'inherit' ) . '">' . esc_html( tropa_date_range( $due ) ) . '</span>';
				} else {
					echo '—';
				}
				break;
		}
	},
	10,
	2
);

add_action(
	'restrict_manage_posts',
	function ( $post_type ) {
		if ( 'tropa_booking' !== $post_type ) {
			return;
		}
		$cur = isset( $_GET['tb_status'] ) ? sanitize_key( $_GET['tb_status'] ) : '';
		echo '<select name="tb_status"><option value="">Все статусы</option>';
		foreach ( tropa_booking_statuses() as $k => $s ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $s['label'] ) . '</option>';
		}
		echo '</select>';

		$dep = isset( $_GET['tb_dep'] ) ? absint( $_GET['tb_dep'] ) : 0;
		echo '<select name="tb_dep"><option value="">Все выезды</option>';
		foreach ( tropa_query_departures( array( 'from' => gmdate( 'Y-m-d', strtotime( '-90 days' ) ), 'include_cancelled' => true ) ) as $p ) {
			$d = tropa_departure_data( $p );
			echo '<option value="' . (int) $p->ID . '"' . selected( $dep, $p->ID, false ) . '>' . esc_html( tropa_date_range( $d['start'], $d['end'] ) . ' · ' . $d['title'] ) . '</option>';
		}
		echo '</select>';

		$guide = isset( $_GET['tb_guide'] ) ? absint( $_GET['tb_guide'] ) : 0;
		echo '<select name="tb_guide"><option value="">Все гиды</option>';
		foreach ( get_posts( array( 'post_type' => 'tropa_guide', 'posts_per_page' => 100 ) ) as $g ) {
			echo '<option value="' . (int) $g->ID . '"' . selected( $guide, $g->ID, false ) . '>' . esc_html( $g->post_title ) . '</option>';
		}
		echo '</select>';
	}
);

add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'tropa_booking' !== $q->get( 'post_type' ) ) {
			return;
		}
		$meta = array();
		if ( ! empty( $_GET['tb_status'] ) ) {
			$meta[] = array( 'key' => 'tropa_status', 'value' => sanitize_key( $_GET['tb_status'] ) );
		}
		$deps = array();
		if ( ! empty( $_GET['tb_dep'] ) ) {
			$deps = array( absint( $_GET['tb_dep'] ) );
		}
		if ( ! empty( $_GET['tb_guide'] ) ) {
			$guide_id   = absint( $_GET['tb_guide'] );
			$guide_deps = function_exists( 'tropa_guide_departure_ids' )
				? tropa_guide_departure_ids( $guide_id )
				: get_posts(
					array(
						'post_type'      => 'tropa_departure',
						'posts_per_page' => -1,
						'fields'         => 'ids',
						'meta_query'     => array(
							'relation' => 'OR',
							array( 'key' => 'tropa_guide_id', 'value' => $guide_id ),
							array( 'key' => 'tropa_assistant_id', 'value' => $guide_id ),
						),
					)
				);
			$deps = $deps ? array_intersect( $deps, $guide_deps ) : $guide_deps;
			$deps = $deps ? $deps : array( 0 );
		}
		if ( $deps ) {
			$meta[] = array( 'key' => 'tropa_departure_id', 'value' => array_map( 'intval', $deps ), 'compare' => 'IN' );
		}
		if ( $meta ) {
			$q->set( 'meta_query', $meta );
		}
	}
);

/* ---------- Карточка брони ---------- */
add_action(
	'add_meta_boxes_tropa_booking',
	function () {
		add_meta_box( 'tb_client', 'Клиент и выезд', 'tropa_booking_box_client', 'tropa_booking', 'normal', 'high' );
		add_meta_box( 'tb_payment', 'Статус и оплата', 'tropa_booking_box_payment', 'tropa_booking', 'normal', 'high' );
		add_meta_box( 'tb_history', 'История', 'tropa_booking_box_history', 'tropa_booking', 'side' );
		add_meta_box( 'tb_consent', 'Согласия', 'tropa_render_consent_box', 'tropa_booking', 'side' );
	}
);

function tropa_booking_box_client( $post ) {
	wp_nonce_field( 'tropa_booking_save', 'tropa_booking_nonce' );
	$v   = fn( $k, $d = '' ) => tropa_booking_get( $post->ID, $k, $d );
	$dep = (int) $v( 'departure_id', 0 );
	if ( $v( 'anonymized' ) ) {
		echo '<p><strong>Персональные данные удалены ' . esc_html( $v( 'anonymized' ) ) . '.</strong></p>';
	}
	?>
	<table class="form-table">
		<tr><th>Выезд</th><td>
			<select name="tb_departure_id">
				<option value="0">— выберите —</option>
				<?php
				foreach ( tropa_query_departures( array( 'from' => gmdate( 'Y-m-d', strtotime( '-365 days' ) ), 'include_cancelled' => true ) ) as $p ) {
					$d = tropa_departure_data( $p );
					echo '<option value="' . (int) $p->ID . '"' . selected( $dep, $p->ID, false ) . '>' . esc_html( tropa_date_range( $d['start'], $d['end'] ) . ' ' . substr( $d['start'], 0, 4 ) . ' · ' . $d['title'] . ' · ' . $d['seats_label'] ) . '</option>';
				}
				?>
			</select>
			<?php if ( $dep ) : ?> <a href="<?php echo esc_url( get_edit_post_link( $dep ) ); ?>">открыть выезд</a><?php endif; ?>
		</td></tr>
		<tr><th>Имя</th><td><input class="regular-text" name="tb_name" value="<?php echo esc_attr( $v( 'name' ) ); ?>"></td></tr>
		<tr><th>Телефон</th><td><input class="regular-text" name="tb_phone" value="<?php echo esc_attr( $v( 'phone' ) ); ?>">
			<?php if ( $v( 'phone' ) ) : ?> <a class="button" href="<?php echo esc_attr( tropa_phone_href( $v( 'phone' ) ) ); ?>">Позвонить</a><?php endif; ?></td></tr>
		<tr><th>Почта</th><td><input class="regular-text" type="email" name="tb_email" value="<?php echo esc_attr( $v( 'email' ) ); ?>"></td></tr>
		<tr><th>Как удобнее связаться</th><td><select name="tb_contact_pref">
			<?php foreach ( tropa_contact_pref_choices() as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $v( 'contact_pref' ), $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
			<p class="description">Ставит менеджер после разговора. На сайте это поле не показывается. Письмо-подтверждение уходит на почту в любом случае.</p>
		</td></tr>
		<tr><th>Участников</th><td><input class="small-text" type="number" min="1" name="tb_people" value="<?php echo esc_attr( $v( 'people', 1 ) ); ?>"></td></tr>
		<tr><th>Опыт</th><td><select name="tb_experience">
			<option value="">— не указан —</option>
			<?php foreach ( tropa_booking_experience_choices() as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $v( 'experience' ), $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select></td></tr>
		<tr><th>Комментарий клиента</th><td><textarea class="large-text" rows="3" name="tb_comment"><?php echo esc_textarea( $v( 'comment' ) ); ?></textarea></td></tr>
		<tr><th>Заметки менеджера</th><td><textarea class="large-text" rows="3" name="tb_manager_note"><?php echo esc_textarea( $v( 'manager_note' ) ); ?></textarea>
			<p class="description">Клиент и гид этот текст не видят.</p>
			<label><input type="checkbox" name="tb_guide_flag" value="1" <?php checked( $v( 'guide_flag' ), '1' ); ?>> Есть важное: гид увидит только фразу «Уточнить у Юли перед выездом», без текста заметки.</label>
		</td></tr>
	</table>
	<?php
}

function tropa_booking_box_payment( $post ) {
	$id     = $post->ID;
	$status = (string) tropa_booking_get( $id, 'status', 'preliminary' );
	$sum    = 'auto-draft' === $post->post_status ? array( 'total' => 0, 'prepay' => 0, 'paid' => 0 ) : tropa_booking_recalc( $id );
	$dep    = (int) tropa_booking_get( $id, 'departure_id', 0 );
	$free   = $dep ? tropa_booking_free_seats( $dep, $id ) : null;
	?>
	<table class="form-table">
		<tr><th>Статус</th><td>
			<select name="tb_status">
				<?php foreach ( tropa_booking_statuses() as $k => $s ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $status, $k ); ?>><?php echo esc_html( $s['label'] ); ?><?php echo $s['occupies'] ? ' — занимает места' : ''; ?></option>
				<?php endforeach; ?>
			</select>
			<label style="margin-left:12px"><input type="checkbox" name="tb_notify" value="1" checked> Отправить клиенту письмо при смене статуса</label>
			<?php if ( null !== $free ) : ?>
				<p class="description">Свободно мест на выезде (без этой брони): <strong><?php echo (int) $free; ?></strong>.</p>
			<?php endif; ?>
		</td></tr>
		<tr><th>Сумма тура</th><td><input class="regular-text" type="number" min="0" name="tb_total" value="<?php echo esc_attr( $sum['total'] ); ?>"> ₽
			<p class="description">По умолчанию: цена выезда × участники. Можно изменить (скидка, доп. услуги).</p></td></tr>
		<tr><th>Предоплата</th><td><input class="regular-text" type="number" min="0" name="tb_prepay" value="<?php echo esc_attr( $sum['prepay'] ); ?>"> ₽</td></tr>
		<tr><th>Срок предоплаты</th><td><input type="date" name="tb_deadline" value="<?php echo esc_attr( tropa_booking_get( $id, 'deadline' ) ); ?>">
			<p class="description">Для заявки с сайта срок считается с момента отправки: первый час место только за этим человеком, дальше — до этой даты. После срока заявка получит статус «Срок оплаты истёк».</p>
			<?php
			$hold_until = (string) tropa_booking_get( $id, 'hold_until' );
			if ( $hold_until && $hold_until > current_time( 'mysql' ) && in_array( $status, array( 'preliminary', 'awaiting_payment' ), true ) ) :
				?>
				<p class="description">Место только за этой заявкой до <?php echo esc_html( mysql2date( 'd.m.Y H:i', $hold_until ) ); ?>.</p>
			<?php endif; ?>
		</td></tr>
		<tr><th>Оплачено</th><td>
			<strong><?php echo esc_html( tropa_money( $sum['paid'] ) ); ?></strong>
			<?php if ( $sum['total'] ) : ?> из <?php echo esc_html( tropa_money( $sum['total'] ) ); ?>, остаток <?php echo esc_html( tropa_money( max( 0, $sum['total'] - $sum['paid'] ) ) ); ?><?php endif; ?>
			<?php $payments = tropa_booking_payments( $id ); ?>
			<?php if ( $payments ) : ?>
				<table class="widefat striped" style="margin-top:10px;max-width:640px">
					<thead><tr><th>Дата</th><th>Сумма</th><th>Способ</th><th>Комментарий</th></tr></thead>
					<tbody>
						<?php foreach ( $payments as $p ) : ?>
							<tr><td><?php echo esc_html( $p['date'] ); ?></td><td><?php echo esc_html( tropa_money( $p['amount'] ) ); ?></td><td><?php echo esc_html( tropa_booking_payment_methods()[ $p['method'] ] ?? $p['method'] ); ?></td><td><?php echo esc_html( $p['note'] ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</td></tr>
		<tr><th>Добавить оплату</th><td>
			<input type="number" min="0" name="tb_pay_amount" placeholder="Сумма, ₽" style="width:140px">
			<select name="tb_pay_method">
				<?php foreach ( tropa_booking_payment_methods() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="date" name="tb_pay_date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
			<input type="text" name="tb_pay_note" placeholder="Комментарий" style="width:200px">
			<p class="description">После сохранения статус поменяется сам: при сумме ≥ предоплаты — «Предоплата внесена», при полной оплате — «Оплачено полностью».</p>
		</td></tr>
	</table>
	<?php
}

function tropa_booking_box_history( $post ) {
	$log = get_post_meta( $post->ID, 'tropa_history', true );
	if ( ! is_array( $log ) || ! $log ) {
		echo '<p>Пока пусто.</p>';
		return;
	}
	echo '<ul style="margin:0">';
	foreach ( array_reverse( $log ) as $e ) {
		echo '<li style="margin-bottom:8px"><small>' . esc_html( $e['at'] . ' · ' . $e['who'] ) . '</small><br>' . esc_html( $e['text'] ) . '</li>';
	}
	echo '</ul>';
}

add_action(
	'save_post_tropa_booking',
	function ( $id ) {
		if ( ! isset( $_POST['tropa_booking_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tropa_booking_nonce'] ), 'tropa_booking_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}
		remove_all_actions( 'save_post_tropa_booking' );

		$fields = array(
			'departure_id' => absint( $_POST['tb_departure_id'] ?? 0 ),
			'name'         => sanitize_text_field( wp_unslash( $_POST['tb_name'] ?? '' ) ),
			'phone'        => sanitize_text_field( wp_unslash( $_POST['tb_phone'] ?? '' ) ),
			'email'        => sanitize_email( wp_unslash( $_POST['tb_email'] ?? '' ) ),
			'people'       => max( 1, absint( $_POST['tb_people'] ?? 1 ) ),
			'comment'      => sanitize_textarea_field( wp_unslash( $_POST['tb_comment'] ?? '' ) ),
			'manager_note' => sanitize_textarea_field( wp_unslash( $_POST['tb_manager_note'] ?? '' ) ),
			'experience'   => isset( tropa_booking_experience_choices()[ sanitize_key( wp_unslash( $_POST['tb_experience'] ?? '' ) ) ] ) ? sanitize_key( wp_unslash( $_POST['tb_experience'] ?? '' ) ) : '',
			'contact_pref' => function_exists( 'tropa_contact_pref_sanitize' ) ? tropa_contact_pref_sanitize( wp_unslash( $_POST['tb_contact_pref'] ?? '' ) ) : '',
			'guide_flag'   => empty( $_POST['tb_guide_flag'] ) ? '' : '1',
			'total'        => absint( $_POST['tb_total'] ?? 0 ),
			'prepay'       => absint( $_POST['tb_prepay'] ?? 0 ),
		);
		$old_people = (int) tropa_booking_get( $id, 'people', 0 );
		$old_dep    = (int) tropa_booking_get( $id, 'departure_id', 0 );
		$old_total  = (int) tropa_booking_get( $id, 'total', 0 );
		$old_prepay = (int) tropa_booking_get( $id, 'prepay', 0 );
		foreach ( $fields as $k => $val ) {
			update_post_meta( $id, 'tropa_' . $k, $val );
		}
		$changed = $old_people !== $fields['people'] || $old_dep !== $fields['departure_id'];
		if ( ( $changed && $fields['total'] === $old_total ) || ! $fields['total'] ) {
			delete_post_meta( $id, 'tropa_total' );
		}
		if ( ( $changed && $fields['prepay'] === $old_prepay ) || ! $fields['prepay'] ) {
			delete_post_meta( $id, 'tropa_prepay' );
		}
		$deadline = sanitize_text_field( wp_unslash( $_POST['tb_deadline'] ?? '' ) );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $deadline ) ) {
			update_post_meta( $id, 'tropa_deadline', $deadline );
		}
		if ( ! tropa_booking_get( $id, 'status' ) ) {
			update_post_meta( $id, 'tropa_status', 'preliminary' );
			tropa_booking_log( $id, 'Создана вручную' );
		}
		tropa_booking_recalc( $id );

		$notify = ! empty( $_POST['tb_notify'] );
		$status = sanitize_key( wp_unslash( $_POST['tb_status'] ?? '' ) );
		if ( $status && $status !== tropa_booking_get( $id, 'status' ) ) {
			$occupies = tropa_booking_statuses()[ $status ]['occupies'] ?? false;
			$free     = $fields['departure_id'] ? tropa_booking_free_seats( $fields['departure_id'], $id ) : null;
			if ( $occupies && null !== $free && $free < $fields['people'] ) {
				set_transient( 'tropa_booking_notice_' . get_current_user_id(), 'Внимание: на выезде свободно только ' . $free . ' мест, а в брони ' . $fields['people'] . ' участников. Проверьте количество мест в карточке выезда.', 60 );
			}
			tropa_booking_set_status( $id, $status, $notify );
		}

		$amount = absint( $_POST['tb_pay_amount'] ?? 0 );
		if ( $amount ) {
			$method = sanitize_key( wp_unslash( $_POST['tb_pay_method'] ?? 'transfer' ) );
			$method = isset( tropa_booking_payment_methods()[ $method ] ) ? $method : 'transfer';
			$date   = sanitize_text_field( wp_unslash( $_POST['tb_pay_date'] ?? '' ) );
			$date   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '';
			tropa_booking_add_payment( $id, $amount, $method, $date, sanitize_text_field( wp_unslash( $_POST['tb_pay_note'] ?? '' ) ), $notify );
		}

		wp_update_post( array( 'ID' => $id, 'post_title' => 'Бронь №' . $id . ( $fields['name'] ? ' — ' . $fields['name'] : '' ) ) );
	}
);

add_action(
	'admin_notices',
	function () {
		$key = 'tropa_booking_notice_' . get_current_user_id();
		$msg = get_transient( $key );
		if ( $msg ) {
			delete_transient( $key );
			echo '<div class="notice notice-warning"><p>' . esc_html( $msg ) . '</p></div>';
		}
	}
);

add_action(
	'admin_head',
	function () {
		$screen = get_current_screen();
		if ( $screen && in_array( $screen->post_type, array( 'tropa_booking', 'tropa_custom' ), true ) && 'post' === $screen->base ) {
			echo '<style>#titlediv{display:none}</style>';
		}
	}
);

/* Счётчик новых предварительных броней в меню */
add_action(
	'admin_menu',
	function () {
		global $menu;
		$count = tropa_count_by_meta( 'tropa_booking', 'tropa_status', 'preliminary' );
		$custom = tropa_count_by_meta( 'tropa_custom', 'tropa_status', 'new' );
		foreach ( $menu as $i => $item ) {
			if ( $count && 'edit.php?post_type=tropa_booking' === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $count . '</span></span>';
			}
			if ( $custom && 'edit.php?post_type=tropa_custom' === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $custom . '</span></span>';
			}
		}
	},
	99
);
