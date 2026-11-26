<?php
/**
 * Кабинет гида: свои даты до конца выезда плюс 14 дней.
 * Гид видит имя, телефон, опыт и число людей. Цен, оплат и текста заметок нет.
 */
defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Мои выезды', 'Мои выезды', 'tropa_guide_portal', 'tropa-my-trips', 'tropa_render_guide_portal', 'dashicons-calendar-alt', 3 );
	}
);

function tropa_render_guide_portal() {
	$guide = get_posts(
		array(
			'post_type'      => 'tropa_guide',
			'posts_per_page' => 1,
			'meta_query'     => array( array( 'key' => 'tropa_user_id', 'value' => get_current_user_id() ) ),
		)
	);
	echo '<div class="wrap"><h1>Мои выезды</h1>';
	if ( ! $guide ) {
		echo '<p>Ваша учётная запись не привязана к карточке гида. Попросите администратора выбрать вас в поле «Учётная запись гида на сайте» в разделе «Команда».</p></div>';
		return;
	}
	$cutoff = wp_date( 'Y-m-d', time() - 14 * DAY_IN_SECONDS );
	$deps   = tropa_query_departures(
		array(
			'guide_id' => $guide[0]->ID,
			'from'     => wp_date( 'Y-m-d', time() - 400 * DAY_IN_SECONDS ),
		)
	);
	$shown = false;
	foreach ( $deps as $dep ) {
		$d = tropa_departure_data( $dep );
		if ( $d['end'] && $d['end'] < $cutoff ) {
			continue;
		}
		$shown = true;
		echo '<h2>' . esc_html( $d['title'] . ' — ' . tropa_date_range( $d['start'], $d['end'] ) . ' ' . substr( (string) $d['start'], 0, 4 ) ) . '</h2>';
		echo '<p>' . esc_html( $d['seats_label'] );
		if ( $d['seats_total'] ) {
			echo ' · мест всего: ' . (int) $d['seats_total'];
		}
		echo '</p>';
		$facts = function_exists( 'tropa_departure_visitor_lines' ) ? tropa_departure_visitor_lines( $d ) : array();
		if ( $facts ) {
			echo '<p>' . esc_html( implode( ' · ', $facts ) ) . '</p>';
		}
		$rows = tropa_guide_participant_rows( $dep->ID );
		if ( ! $rows ) {
			echo '<p>Участников с оплатой пока нет.</p>';
			continue;
		}
		echo '<table class="widefat striped"><thead><tr><th>Имя</th><th>Телефон</th><th>Опыт</th><th>Человек</th><th>Важно</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			echo '<tr><td>' . esc_html( $row['name'] ) . '</td><td>' . esc_html( $row['phone'] ) . '</td><td>' . esc_html( $row['experience'] ) . '</td><td>' . (int) $row['people'] . '</td><td>' . esc_html( $row['note'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	if ( ! $shown ) {
		echo '<p>Ближайших выездов нет.</p>';
	}
	echo '<p class="description">Цены, оплаты и заметки менеджера здесь не показываются. Список виден до конца выезда и ещё 14 дней.</p></div>';
}

/** Участники с оплатой. Текст заметки гиду не отдаём. */
function tropa_guide_participant_rows( $departure_id ) {
	$rows    = array();
	$choices = tropa_booking_experience_choices();
	foreach ( tropa_departure_bookings( $departure_id ) as $b ) {
		$status = (string) tropa_booking_get( $b->ID, 'status' );
		if ( ! in_array( $status, tropa_booking_occupying_statuses(), true ) ) {
			continue;
		}
		$exp = (string) tropa_booking_get( $b->ID, 'experience' );
		$rows[] = array(
			'name'       => (string) tropa_booking_get( $b->ID, 'name' ),
			'phone'      => (string) tropa_booking_get( $b->ID, 'phone' ),
			'experience' => $choices[ $exp ] ?? '—',
			'people'     => max( 1, (int) tropa_booking_get( $b->ID, 'people', 1 ) ),
			'note'       => '1' === (string) tropa_booking_get( $b->ID, 'guide_flag' ) ? 'Уточнить у Юли перед выездом' : '',
		);
	}
	return $rows;
}

/* Гиду не нужна остальная админка */
add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || ! current_user_can( 'tropa_guide_portal' ) || current_user_can( 'edit_posts' ) ) {
			return;
		}
		global $pagenow;
		if ( 'index.php' === $pagenow ) {
			wp_safe_redirect( admin_url( 'admin.php?page=tropa-my-trips' ) );
			exit;
		}
	}
);
