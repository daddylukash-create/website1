<?php
/**
 * В карточке выезда: участники, заполненность и выгрузка списка для гида в Excel (CSV).
 */
defined( 'ABSPATH' ) || exit;

function tropa_departure_bookings( $departure_id ) {
	return get_posts(
		array(
			'post_type'      => 'tropa_booking',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'ASC',
			'meta_query'     => array( array( 'key' => 'tropa_departure_id', 'value' => (int) $departure_id ) ),
		)
	);
}

add_action(
	'add_meta_boxes_tropa_departure',
	function ( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			return;
		}
		add_meta_box( 'tb_participants', 'Бронирования на этот выезд', 'tropa_render_participants_box', 'tropa_departure', 'normal' );
	}
);

function tropa_render_participants_box( $post ) {
	$d        = tropa_departure_data( $post );
	$bookings = tropa_departure_bookings( $post->ID );
	$manual   = (int) get_post_meta( $post->ID, 'tropa_seats_taken', true );
	echo '<p>Мест всего: <strong>' . ( $d['seats_total'] ? (int) $d['seats_total'] : 'без ограничения' ) . '</strong> · занято: <strong>' . (int) $d['seats_taken'] . '</strong>';
	echo $manual ? ' (из них вне сайта: ' . (int) $manual . ')' : '';
	echo ' · ' . esc_html( $d['seats_label'] ) . '</p>';
	if ( ! $bookings ) {
		echo '<p>Броней пока нет.</p>';
		return;
	}
	echo '<table class="widefat striped"><thead><tr><th>Бронь</th><th>Статус</th><th>Чел.</th><th>Оплачено</th><th>Телефон</th></tr></thead><tbody>';
	foreach ( $bookings as $b ) {
		printf(
			'<tr><td><a href="%s">%s</a></td><td>%s</td><td>%d</td><td>%s / %s</td><td>%s</td></tr>',
			esc_url( get_edit_post_link( $b->ID ) ),
			esc_html( $b->post_title ),
			tropa_booking_status_badge( (string) tropa_booking_get( $b->ID, 'status' ) ), // phpcs:ignore
			(int) tropa_booking_get( $b->ID, 'people', 1 ),
			esc_html( tropa_money( tropa_booking_get( $b->ID, 'paid', 0 ) ) ),
			esc_html( tropa_money( tropa_booking_get( $b->ID, 'total', 0 ) ) ),
			esc_html( tropa_booking_get( $b->ID, 'phone' ) )
		);
	}
	echo '</tbody></table>';
	if ( current_user_can( 'tropa_export_participants' ) ) {
		$url_full  = wp_nonce_url( admin_url( 'admin-post.php?action=tropa_export_participants&mode=full&departure=' . $post->ID ), 'tropa_export_' . $post->ID );
		$url_guide = wp_nonce_url( admin_url( 'admin-post.php?action=tropa_export_participants&mode=guide&departure=' . $post->ID ), 'tropa_export_' . $post->ID );
		echo '<p style="display:flex;gap:8px;flex-wrap:wrap"><a class="button button-primary" href="' . esc_url( $url_full ) . '">Скачать финансовый список Юли (Excel)</a> ';
		echo '<a class="button" href="' . esc_url( $url_guide ) . '">Скачать полевой список для гида без цен (Excel)</a></p>';
		echo '<p class="description">В оба файла попадают только брони с предоплатой или полной оплатой. Финансовый список содержит суммы оплат и остатков (для учёта и страховой). Полевой список для гида содержит только имя, телефон, число людей, опыт и отметку «Уточнить у Юли» — без цен и сумм.</p>';
	}
}

add_action(
	'admin_post_tropa_export_participants',
	function () {
		$dep  = isset( $_GET['departure'] ) ? absint( $_GET['departure'] ) : 0;
		$mode = isset( $_GET['mode'] ) ? sanitize_key( $_GET['mode'] ) : 'full';
		if ( ! $dep || ! current_user_can( 'tropa_export_participants' ) ) {
			wp_die( 'Недостаточно прав.' );
		}
		check_admin_referer( 'tropa_export_' . $dep );
		$d       = tropa_departure_data( $dep );
		$choices = function_exists( 'tropa_booking_experience_choices' ) ? tropa_booking_experience_choices() : array();

		$prefix   = ( 'guide' === $mode ) ? 'uchastniki-gidu-' : 'uchastniki-finansy-';
		$filename = $prefix . $d['start'] . '.csv';
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Cache-Control: no-store' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( tropa_csv_text( $d['title'] . ', ' . tropa_date_range( $d['start'], $d['end'] ) . ' ' . substr( $d['start'], 0, 4 ) ) ), ';' );
		if ( 'guide' === $mode ) {
			fputcsv( $out, array( 'Имя', 'Телефон', 'Участников', 'Опыт', 'Важно' ), ';' );
		} else {
			fputcsv( $out, array( 'Бронь', 'Имя', 'Телефон', 'Участников', 'Опыт', 'Статус', 'Оплачено', 'Остаток', 'Пометка гиду' ), ';' );
		}
		foreach ( tropa_departure_bookings( $dep ) as $b ) {
			$status = (string) tropa_booking_get( $b->ID, 'status' );
			if ( ! in_array( $status, tropa_booking_occupying_statuses(), true ) ) {
				continue;
			}
			$exp        = (string) tropa_booking_get( $b->ID, 'experience' );
			$exp_label  = $choices[ $exp ] ?? '—';
			$guide_flag = '1' === (string) tropa_booking_get( $b->ID, 'guide_flag' ) ? 'Уточнить у Юли перед выездом' : '';
			if ( 'guide' === $mode ) {
				fputcsv(
					$out,
					array(
						tropa_csv_text( tropa_booking_get( $b->ID, 'name' ) ),
						tropa_csv_text( tropa_booking_get( $b->ID, 'phone' ) ),
						tropa_booking_get( $b->ID, 'people', 1 ),
						tropa_csv_text( $exp_label ),
						tropa_csv_text( $guide_flag ),
					),
					';'
				);
			} else {
				$total = (int) tropa_booking_get( $b->ID, 'total', 0 );
				$paid  = (int) tropa_booking_get( $b->ID, 'paid', 0 );
				fputcsv(
					$out,
					array(
						$b->ID,
						tropa_csv_text( tropa_booking_get( $b->ID, 'name' ) ),
						tropa_csv_text( tropa_booking_get( $b->ID, 'phone' ) ),
						tropa_booking_get( $b->ID, 'people', 1 ),
						tropa_csv_text( $exp_label ),
						tropa_csv_text( tropa_booking_status_label( $status ) ),
						$paid,
						max( 0, $total - $paid ),
						tropa_csv_text( $guide_flag ),
					),
					';'
				);
			}
		}
		fclose( $out );
		exit;
	}
);

/** Ячейка, которая начинается с = + - или @, в Excel стала бы формулой. Апостроф оставляет её текстом. */
function tropa_csv_text( $value ) {
	$value = (string) $value;
	if ( preg_match( '/^[=+\-@]/', $value ) ) {
		return "'" . $value;
	}
	return $value;
}
