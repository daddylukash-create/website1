<?php
/**
 * Сводка на главной странице админки: заполненность ближайших выездов и что требует внимания.
 */
defined( 'ABSPATH' ) || exit;

add_action(
	'wp_dashboard_setup',
	function () {
		if ( ! current_user_can( 'edit_tropa_bookings' ) ) {
			return;
		}
		wp_add_dashboard_widget( 'tropa_summary', 'Тропа: сводка', 'tropa_render_dashboard_widget' );
		global $wp_meta_boxes;
		$widget = $wp_meta_boxes['dashboard']['normal']['core']['tropa_summary'] ?? null;
		if ( $widget ) {
			unset( $wp_meta_boxes['dashboard']['normal']['core']['tropa_summary'] );
			$wp_meta_boxes['dashboard']['normal']['high']['tropa_summary'] = $widget;
		}
	}
);

function tropa_render_dashboard_widget() {
	$soon = get_posts(
		array(
			'post_type'      => 'tropa_booking',
			'post_status'    => 'any',
			'posts_per_page' => 10,
			'fields'         => 'ids',
			'meta_query'     => array(
				array( 'key' => 'tropa_status', 'value' => 'awaiting_payment' ),
				array( 'key' => 'tropa_deadline', 'value' => wp_date( 'Y-m-d', time() + 2 * DAY_IN_SECONDS ), 'compare' => '<=', 'type' => 'DATE' ),
			),
		)
	);
	$counts = array(
		array( 'Новые брони', tropa_count_by_meta( 'tropa_booking', 'tropa_status', 'preliminary' ), admin_url( 'edit.php?post_type=tropa_booking&tb_status=preliminary' ) ),
		array( 'Ждут предоплату', tropa_count_by_meta( 'tropa_booking', 'tropa_status', 'awaiting_payment' ), admin_url( 'edit.php?post_type=tropa_booking&tb_status=awaiting_payment' ) ),
		array( 'Лист ожидания', tropa_count_by_meta( 'tropa_booking', 'tropa_status', 'waitlist' ), admin_url( 'edit.php?post_type=tropa_booking&tb_status=waitlist' ) ),
		array( 'Индивидуальные запросы', tropa_count_by_meta( 'tropa_custom', 'tropa_status', 'new' ), admin_url( 'edit.php?post_type=tropa_custom' ) ),
		array( 'Новые заявки', tropa_count_by_meta( 'tropa_lead', 'tropa_status', 'new' ), admin_url( 'edit.php?post_type=tropa_lead&tropa_status=new' ) ),
	);
	echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:8px;margin-bottom:16px">';
	foreach ( $counts as $c ) {
		printf(
			'<a href="%s" style="display:block;padding:10px;border:1px solid #dcdcde;border-radius:6px;text-decoration:none"><strong style="font-size:22px;display:block">%d</strong>%s</a>',
			esc_url( $c[2] ),
			(int) $c[1],
			esc_html( $c[0] )
		);
	}
	echo '</div>';

	if ( $soon ) {
		echo '<p><strong style="color:#b32d2e">Срок предоплаты истекает в ближайшие 2 дня:</strong></p><ul>';
		foreach ( $soon as $id ) {
			printf( '<li><a href="%s">%s</a> — до %s</li>', esc_url( get_edit_post_link( $id ) ), esc_html( get_the_title( $id ) ), esc_html( tropa_date_range( tropa_booking_get( $id, 'deadline' ) ) ) );
		}
		echo '</ul>';
	}

	echo '<p><strong>Ближайшие выезды</strong></p><table class="widefat striped"><tbody>';
	foreach ( tropa_query_departures( array( 'limit' => 8 ) ) as $dep ) {
		$d   = tropa_departure_data( $dep );
		$pct = $d['seats_total'] ? min( 100, round( $d['seats_taken'] / $d['seats_total'] * 100 ) ) : 0;
		printf(
			'<tr><td><a href="%s">%s</a><br><small>%s</small></td><td style="width:40%%"><div style="background:#f0f0f1;border-radius:4px;height:8px"><div style="background:%s;width:%d%%;height:8px;border-radius:4px"></div></div><small>%s</small></td></tr>',
			esc_url( get_edit_post_link( $dep->ID ) ),
			esc_html( $d['title'] ),
			esc_html( tropa_date_range( $d['start'], $d['end'] ) ),
			$pct >= 100 ? '#00a32a' : ( $pct >= 60 ? '#2271b1' : '#dba617' ),
			(int) $pct,
			esc_html( $d['seats_total'] ? $d['seats_taken'] . ' из ' . $d['seats_total'] : $d['seats_taken'] . ' чел.' )
		);
	}
	echo '</tbody></table>';
	if ( current_user_can( 'tropa_manage' ) ) {
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=tropa-now' ) ) . '">Открыть сводку «Сейчас»: кто в пути, гиды и оплаты</a></p>';
	}
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'tropa', 'Сейчас', 'Сейчас', 'tropa_manage', 'tropa-now', 'tropa_render_now_page' );
	},
	12
);

function tropa_booking_money_by_status( $statuses, $scope = 'all' ) {
	$ids   = get_posts(
		array(
			'post_type'      => 'tropa_booking',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array( 'key' => 'tropa_status', 'value' => (array) $statuses, 'compare' => 'IN' ),
			),
		)
	);
	$sum   = 0;
	$count = 0;
	$today = current_time( 'Y-m-d' );
	foreach ( $ids as $id ) {
		if ( 'all' !== $scope ) {
			$dep_id  = (int) get_post_meta( $id, 'tropa_departure_id', true );
			$end     = $dep_id ? (string) get_post_meta( $dep_id, 'tropa_date_end', true ) : '';
			$is_past = ( $end && $end < $today );
			if ( 'active' === $scope && $is_past ) {
				continue;
			}
			if ( 'past' === $scope && ! $is_past ) {
				continue;
			}
		}
		$count++;
		$sum += (int) get_post_meta( $id, 'tropa_paid', true );
	}
	return array(
		'count' => $count,
		'sum'   => $sum,
	);
}

function tropa_render_now_page() {
	if ( ! current_user_can( 'tropa_manage' ) ) {
		return;
	}
	$today = current_time( 'Y-m-d' );
	$from  = $today;
	$span  = 60;
	$to    = gmdate( 'Y-m-d', strtotime( $from . ' +' . $span . ' days' ) );
	$on    = function_exists( 'tropa_departures_overlapping' ) ? tropa_departures_overlapping( $today, $today ) : array();
	$guides = get_posts(
		array(
			'post_type'      => 'tropa_guide',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		)
	);
	$busy = array();
	$away = array();
	$free = array();
	foreach ( $guides as $g ) {
		$trip = function_exists( 'tropa_guide_current_trip' ) ? tropa_guide_current_trip( $g->ID ) : null;
		$off  = function_exists( 'tropa_guide_away_on_date' ) ? tropa_guide_away_on_date( $g->ID, $today ) : array();
		if ( $trip ) {
			$busy[] = array( 'guide' => $g, 'trip' => $trip, 'away' => $off );
		} elseif ( $off ) {
			$away[] = array( 'guide' => $g, 'away' => $off[0] );
		} else {
			$free[] = $g;
		}
	}
	$wait        = function_exists( 'tropa_count_by_meta' ) ? tropa_count_by_meta( 'tropa_booking', 'tropa_status', 'awaiting_payment' ) : 0;
	$prepay      = tropa_booking_money_by_status( array( 'prepaid' ), 'active' );
	$full        = tropa_booking_money_by_status( array( 'paid', 'completed' ), 'active' );
	$past_paid   = tropa_booking_money_by_status( array( 'prepaid', 'paid', 'completed' ), 'past' );
	$meter       = preg_replace( '/\D+/', '', (string) tropa_opt( 'metrika_id' ) );

	echo '<div class="wrap">';
	echo '<h1>Сейчас</h1>';
	echo '<p>Кто в пути сегодня, кто из гидов свободен и сколько денег внесено по предстоящим и текущим выездам (прошедшие выезды показаны отдельно).</p>';

	echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:16px 0">';
	$cards = array(
		array( 'Групп в пути', count( $on ), '' ),
		array( 'Гидов на маршруте', count( $busy ), '' ),
		array( 'Гидов свободно', count( $free ), '' ),
		array( 'Гидов нет на месте', count( $away ), '' ),
		array( 'Ждут оплату', (int) $wait, '' ),
		array( 'Предоплаты (предстоящие)', $prepay['count'], tropa_money( $prepay['sum'] ) ),
		array( 'Полные оплаты (предстоящие)', $full['count'], tropa_money( $full['sum'] ) ),
		array( 'Прошедшие выезды (архив)', $past_paid['count'], tropa_money( $past_paid['sum'] ) ),
	);
	foreach ( $cards as $c ) {
		echo '<div style="padding:12px;border:1px solid #dcdcde;border-radius:6px;background:#fff"><strong style="font-size:28px;display:block">' . esc_html( (string) $c[1] ) . '</strong>' . esc_html( $c[0] );
		if ( $c[2] ) {
			echo '<br><span>' . esc_html( $c[2] ) . '</span>';
		}
		echo '</div>';
	}
	echo '</div>';

	echo '<h2>Группы в пути</h2>';
	if ( ! $on ) {
		echo '<p>Сегодня ни одна группа не на маршруте.</p>';
	} else {
		echo '<ul>';
		foreach ( $on as $dep ) {
			$d = tropa_departure_data( $dep );
			$names = array();
			foreach ( $d['guides'] as $g ) {
				$names[] = get_the_title( $g );
			}
			if ( ! empty( $d['assistant'] ) && $d['assistant'] instanceof WP_Post ) {
				$names[] = get_the_title( $d['assistant'] ) . ' (второй гид)';
			}
			echo '<li><a href="' . esc_url( get_edit_post_link( $dep->ID ) ) . '">' . esc_html( $d['title'] ) . '</a> — ' . esc_html( tropa_date_range( $d['start'], $d['end'] ) );
			if ( $names ) {
				echo ', гид: ' . esc_html( implode( ', ', $names ) );
			}
			echo '</li>';
		}
		echo '</ul>';
	}

	echo '<h2>Гиды</h2>';
	if ( $busy ) {
		echo '<p><strong>На маршруте</strong></p><ul>';
		foreach ( $busy as $row ) {
			echo '<li><a href="' . esc_url( get_edit_post_link( $row['guide']->ID ) ) . '">' . esc_html( get_the_title( $row['guide'] ) ) . '</a> — ' . esc_html( $row['trip']['title'] ) . ', до ' . esc_html( tropa_date_range( $row['trip']['end'] ) );
			if ( $row['away'] ) {
				echo '. В карточке на эти даты также стоит отметка «' . esc_html( tropa_guide_away_reasons()[ $row['away'][0]['reason'] ] ?? '' ) . '»';
			}
			echo '</li>';
		}
		echo '</ul>';
	}
	if ( $away ) {
		echo '<p><strong>Нет на месте</strong></p><ul>';
		foreach ( $away as $row ) {
			echo '<li><a href="' . esc_url( get_edit_post_link( $row['guide']->ID ) ) . '">' . esc_html( get_the_title( $row['guide'] ) ) . '</a> — ' . esc_html( tropa_guide_away_reasons()[ $row['away']['reason'] ] ?? '' );
			if ( $row['away']['note'] ) {
				echo ' (' . esc_html( $row['away']['note'] ) . ')';
			}
			echo ', ' . esc_html( tropa_date_range( $row['away']['from'], $row['away']['to'] ) ) . '</li>';
		}
		echo '</ul>';
	}
	if ( $free ) {
		echo '<p><strong>Свободны</strong></p><ul>';
		foreach ( $free as $g ) {
			echo '<li><a href="' . esc_url( get_edit_post_link( $g->ID ) ) . '">' . esc_html( get_the_title( $g ) ) . '</a></li>';
		}
		echo '</ul>';
	}

	echo '<h2>Ближайшие два месяца</h2>';
	echo '<p>Полоска — выезд гида. Серая полоска — дни, когда гид отмечен «нет на месте».</p>';
	$window = function_exists( 'tropa_departures_overlapping' ) ? tropa_departures_overlapping( $from, $to ) : array();
	$by_guide = array();
	foreach ( $window as $dep ) {
		$d        = tropa_departure_data( $dep );
		$assigned = $d['guides'];
		if ( ! empty( $d['assistant'] ) && $d['assistant'] instanceof WP_Post ) {
			$assigned[] = $d['assistant'];
		}
		$seen_g = array();
		foreach ( $assigned as $g ) {
			if ( isset( $seen_g[ $g->ID ] ) ) {
				continue;
			}
			$seen_g[ $g->ID ]      = true;
			$by_guide[ $g->ID ][] = $d;
		}
	}
	echo '<div style="display:flex;flex-direction:column;gap:8px;max-width:960px">';
	foreach ( $guides as $g ) {
		echo '<div style="display:grid;grid-template-columns:180px 1fr;gap:8px;align-items:center">';
		echo '<a href="' . esc_url( get_edit_post_link( $g->ID ) ) . '">' . esc_html( get_the_title( $g ) ) . '</a>';
		echo '<div style="position:relative;height:28px;background:#f0f0f1;border-radius:4px">';
		if ( function_exists( 'tropa_guide_away_list' ) ) {
			foreach ( tropa_guide_away_list( $g->ID ) as $row ) {
				$box = tropa_now_bar( $row['from'], $row['to'], $from, $span );
				if ( $box ) {
					echo '<span title="' . esc_attr( tropa_guide_away_reasons()[ $row['reason'] ] ?? '' ) . '" style="position:absolute;top:4px;height:20px;border-radius:3px;background:#dcdcde;left:' . esc_attr( $box[0] ) . '%;width:' . esc_attr( $box[1] ) . '%"></span>';
				}
			}
		}
		foreach ( $by_guide[ $g->ID ] ?? array() as $d ) {
			$box = tropa_now_bar( $d['start'], $d['end'], $from, $span );
			if ( $box ) {
				echo '<a href="' . esc_url( get_edit_post_link( $d['id'] ) ) . '" title="' . esc_attr( $d['title'] . ' ' . tropa_date_range( $d['start'], $d['end'] ) ) . '" style="position:absolute;top:4px;height:20px;border-radius:3px;background:#2271b1;left:' . esc_attr( $box[0] ) . '%;width:' . esc_attr( $box[1] ) . '%"></a>';
			}
		}
		echo '</div></div>';
	}
	echo '</div>';

	echo '<h2>Посещения сайта</h2>';
	if ( $meter ) {
		echo '<p><a class="button button-primary" href="' . esc_url( 'https://metrika.yandex.ru/dashboard?id=' . $meter ) . '" target="_blank" rel="noopener">Открыть Метрику</a></p>';
		echo '<p>Какие направления открывают чаще, смотрите в Метрике, отчёт «Страницы». Свой счётчик на сайте не ведём: он считает роботов и повторяет Метрику.</p>';
	} else {
		echo '<p>Счётчик посещений ещё не подключён. Номер Яндекс.Метрики вписывается в «Тропа → Настройки». Свой счётчик на сайте не ведём.</p>';
	}
	echo '</div>';
}

/** Положение полоски внутри окна в процентах: [left, width] или null, если срок вне окна. */
function tropa_now_bar( $start, $end, $from, $span ) {
	$start_raw = (string) $start;
	$end_raw   = (string) ( $end ? $end : $start_raw );
	$start     = strtotime( $start_raw );
	$end       = strtotime( $end_raw );
	$from  = strtotime( (string) $from );
	if ( ! $start || ! $end || ! $from || $span < 1 ) {
		return null;
	}
	$end = max( $start, $end );
	$a   = (int) floor( ( $start - $from ) / DAY_IN_SECONDS );
	$b   = (int) floor( ( $end - $from ) / DAY_IN_SECONDS ) + 1;
	if ( $b <= 0 || $a >= $span ) {
		return null;
	}
	$a = max( 0, $a );
	$b = min( $span, $b );
	if ( $b <= $a ) {
		return null;
	}
	return array( round( $a / $span * 100, 2 ), round( ( $b - $a ) / $span * 100, 2 ) );
}
