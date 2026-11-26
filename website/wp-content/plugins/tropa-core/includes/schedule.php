<?php
/**
 * Расписание: выборка выездов, подсчёт мест, вывод списком и сеткой месяца.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Основные гиды выезда (без второго гида): если на самом выезде гиды не отмечены,
 * берём гидов по умолчанию из карточки тура.
 *
 * @param int $dep_id ID выезда.
 * @return int[]
 */
function tropa_departure_primary_guide_ids( $dep_id ) {
	$dep_id = (int) $dep_id;
	$ids    = array_values( array_unique( array_filter( array_map( 'intval', (array) get_post_meta( $dep_id, 'tropa_guide_id' ) ) ) ) );
	if ( ! $ids ) {
		$tour_id = (int) get_post_meta( $dep_id, 'tropa_tour_id', true );
		if ( $tour_id ) {
			$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) get_post_meta( $tour_id, 'tropa_guide_id' ) ) ) ) );
		}
	}
	return $ids;
}

/**
 * Все гиды выезда: основные гиды (включая гидов по умолчанию из тура) + второй гид (tropa_assistant_id).
 *
 * @param int $dep_id ID выезда.
 * @return int[]
 */
function tropa_departure_all_guide_ids( $dep_id ) {
	$ids = tropa_departure_primary_guide_ids( $dep_id );
	$aid = (int) get_post_meta( (int) $dep_id, 'tropa_assistant_id', true );
	if ( $aid ) {
		$ids[] = $aid;
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}

/**
 * ID всех выездов, в которых участвует гид (основным гидом, вторым гидом или гидом по умолчанию из тура).
 *
 * @param int $guide_id ID гида.
 * @return int[]
 */
function tropa_guide_departure_ids( $guide_id ) {
	$guide_id = (int) $guide_id;
	if ( ! $guide_id ) {
		return array();
	}
	$direct = get_posts(
		array(
			'post_type'      => 'tropa_departure',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				'relation' => 'OR',
				array( 'key' => 'tropa_guide_id', 'value' => $guide_id ),
				array( 'key' => 'tropa_assistant_id', 'value' => $guide_id ),
			),
		)
	);
	$default_tours = get_posts(
		array(
			'post_type'      => 'tropa_tour',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array( 'key' => 'tropa_guide_id', 'value' => $guide_id ),
			),
		)
	);
	$fallback = array();
	if ( $default_tours ) {
		$candidates = get_posts(
			array(
				'post_type'      => 'tropa_departure',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array( 'key' => 'tropa_tour_id', 'value' => array_map( 'intval', $default_tours ), 'compare' => 'IN' ),
				),
			)
		);
		foreach ( $candidates as $cid ) {
			$explicit = array_filter( array_map( 'intval', (array) get_post_meta( $cid, 'tropa_guide_id' ) ) );
			if ( ! $explicit ) {
				$fallback[] = (int) $cid;
			}
		}
	}
	return array_values( array_unique( array_map( 'intval', array_merge( $direct, $fallback ) ) ) );
}

/**
 * Выезды, отсортированные по дате начала.
 *
 * @param array $args tour_id, guide_id, region (slug), type (slug), difficulty, month (Y-m), from (Y-m-d), limit, include_cancelled.
 * @return WP_Post[]
 */
function tropa_query_departures( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'tour_id'           => 0,
			'guide_id'          => 0,
			'region'            => '',
			'type'              => '',
			'difficulty'        => 0,
			'month'             => '',
			'from'              => current_time( 'Y-m-d' ),
			'limit'             => -1,
			'include_cancelled' => false,
		)
	);

	$meta = array(
		'relation' => 'AND',
		'start'    => array(
			'key'     => 'tropa_date_start',
			'value'   => $args['from'],
			'compare' => '>=',
			'type'    => 'DATE',
		),
	);

	if ( $args['month'] && preg_match( '/^\d{4}-\d{2}$/', $args['month'] ) ) {
		$first  = $args['month'] . '-01';
		$last   = gmdate( 'Y-m-t', strtotime( $first ) );
		$meta[] = array(
			'key'     => 'tropa_date_start',
			'value'   => array( $first, $last ),
			'compare' => 'BETWEEN',
			'type'    => 'DATE',
		);
	}

	if ( ! $args['include_cancelled'] ) {
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => 'tropa_dep_status', 'compare' => 'NOT EXISTS' ),
			array( 'key' => 'tropa_dep_status', 'value' => 'cancelled', 'compare' => '!=' ),
		);
	}

	$post_in = array();
	if ( $args['guide_id'] ) {
		$post_in = tropa_guide_departure_ids( (int) $args['guide_id'] );
		if ( ! $post_in ) {
			return array();
		}
	}

	$tour_ids = null;
	if ( $args['tour_id'] ) {
		$tour_ids = array( (int) $args['tour_id'] );
	} elseif ( $args['region'] || $args['type'] || $args['difficulty'] ) {
		$tq = array(
			'post_type'      => 'tropa_tour',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'tax_query'      => array( 'relation' => 'AND' ),
		);
		if ( $args['region'] ) {
			$tq['tax_query'][] = array( 'taxonomy' => 'tropa_region', 'field' => 'slug', 'terms' => sanitize_title( $args['region'] ), 'include_children' => true );
		}
		if ( $args['type'] ) {
			$tq['tax_query'][] = array( 'taxonomy' => 'tropa_tour_type', 'field' => 'slug', 'terms' => sanitize_title( $args['type'] ) );
		}
		if ( $args['difficulty'] ) {
			$tq['meta_query'] = array( array( 'key' => 'tropa_difficulty', 'value' => (int) $args['difficulty'] ) );
		}
		$tour_ids = get_posts( $tq );
		if ( ! $tour_ids ) {
			return array();
		}
	}
	if ( null !== $tour_ids ) {
		$meta[] = array( 'key' => 'tropa_tour_id', 'value' => array_map( 'intval', $tour_ids ), 'compare' => 'IN' );
	}

	$query_args = array(
		'post_type'      => 'tropa_departure',
		'post_status'    => 'publish',
		'posts_per_page' => (int) $args['limit'],
		'meta_query'     => $meta,
		'orderby'        => 'start',
		'order'          => 'ASC',
	);
	if ( $post_in ) {
		$query_args['post__in'] = $post_in;
	}
	return get_posts( $query_args );
}

/**
 * Выезды, которые идут в эти даты: начались не позже конца окна и заканчиваются не раньше начала.
 * Отменённые не попадают. guide_id = 0 — все гиды.
 */
function tropa_departures_overlapping( $from, $to, $guide_id = 0 ) {
	$from = (string) $from;
	$to   = (string) $to;
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) ) {
		return array();
	}
	$meta = array(
		'relation' => 'AND',
		'start'    => array(
			'key'     => 'tropa_date_start',
			'value'   => $to,
			'compare' => '<=',
			'type'    => 'DATE',
		),
		array(
			'key'     => 'tropa_date_end',
			'value'   => $from,
			'compare' => '>=',
			'type'    => 'DATE',
		),
		array(
			'relation' => 'OR',
			array( 'key' => 'tropa_dep_status', 'compare' => 'NOT EXISTS' ),
			array( 'key' => 'tropa_dep_status', 'value' => 'cancelled', 'compare' => '!=' ),
		),
	);
	$query_args = array(
		'post_type'      => 'tropa_departure',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'meta_query'     => $meta,
		'orderby'        => 'start',
		'order'          => 'ASC',
	);
	if ( $guide_id ) {
		$post_in = tropa_guide_departure_ids( (int) $guide_id );
		if ( ! $post_in ) {
			return array();
		}
		$query_args['post__in'] = $post_in;
	}
	return get_posts( $query_args );
}

/** Выезд, который гид ведёт сегодня. Иначе null. */
function tropa_guide_current_trip( $guide_id ) {
	$today = current_time( 'Y-m-d' );
	$posts = tropa_departures_overlapping( $today, $today, $guide_id );
	if ( ! $posts ) {
		return null;
	}
	$data = tropa_departure_data( $posts[0] );
	return $data ? $data : null;
}

/** Строка для посетителя. Болезнь и отпуск сюда не попадают. */
function tropa_guide_route_sentence( $guide_id ) {
	$d = tropa_guide_current_trip( $guide_id );
	if ( ! $d ) {
		return '';
	}
	$title = $d['title'];
	if ( ! empty( $d['tour'] ) && function_exists( 'tropa_tr_title' ) ) {
		$title = tropa_tr_title( $d['tour'] );
	}
	$back = ! empty( $d['end'] ) ? tropa_date_range( $d['end'] ) : '';
	$text = tropa__( 'Сейчас на маршруте:' ) . ' ' . $title;
	if ( $back ) {
		$text .= ', ' . tropa__( 'вернётся' ) . ' ' . $back;
	}
	return $text . '.';
}

/** Всё, что нужно для вывода выезда. */
function tropa_departure_data( $dep ) {
	static $cache = array();
	$dep = get_post( $dep );
	if ( ! $dep ) {
		return array();
	}
	if ( isset( $cache[ $dep->ID ] ) ) {
		return $cache[ $dep->ID ];
	}
	$tour  = get_post( (int) get_post_meta( $dep->ID, 'tropa_tour_id', true ) );
	$start = (string) get_post_meta( $dep->ID, 'tropa_date_start', true );
	$end   = (string) get_post_meta( $dep->ID, 'tropa_date_end', true );
	$end   = $end ? $end : $start;
	$price = (int) get_post_meta( $dep->ID, 'tropa_price', true );
	if ( ! $price && $tour ) {
		$price = (int) get_post_meta( $tour->ID, 'tropa_price_from', true );
	}
	$total  = (int) get_post_meta( $dep->ID, 'tropa_seats_total', true );
	$manual = (int) get_post_meta( $dep->ID, 'tropa_seats_taken', true );
	$taken  = (int) apply_filters( 'tropa_seats_taken', $manual, $dep->ID );
	$free   = $total ? max( 0, $total - $taken ) : null;
	$state  = (string) get_post_meta( $dep->ID, 'tropa_dep_status', true );
	$low    = (int) apply_filters( 'tropa_seats_low_threshold', 3 );

	if ( 'cancelled' === $state ) {
		$status = 'cancelled';
		$label  = tropa__( 'Выезд отменён' );
	} elseif ( 'closed' === $state ) {
		$status = 'closed';
		$label  = tropa__( 'Запись закрыта' );
	} elseif ( null !== $free && 0 === $free ) {
		$status = 'full';
		$label  = tropa__( 'Группа собрана · лист ожидания' );
	} elseif ( null !== $free && $free <= $low ) {
		$status = 'low';
		$label  = tropa__f( 'Осталось %1$d %2$s', $free, tropa_plural( $free, 'место', 'места', 'мест' ) );
	} else {
		$status = 'open';
		$label  = null === $free ? tropa__( 'Идёт набор' ) : $free . ' ' . tropa_plural( $free, 'место', 'места', 'мест' );
	}

	$guides = array();
	foreach ( tropa_departure_primary_guide_ids( $dep->ID ) as $gid ) {
		$g = get_post( $gid );
		if ( $g && 'publish' === $g->post_status ) {
			$guides[] = $g;
		}
	}
	$assistant    = null;
	$assistant_id = (int) get_post_meta( $dep->ID, 'tropa_assistant_id', true );
	if ( $assistant_id ) {
		$ag = get_post( $assistant_id );
		if ( $ag && 'publish' === $ag->post_status ) {
			$assistant = $ag;
		}
	}

	$region = '';
	$types  = array();
	if ( $tour ) {
		$terms = get_the_terms( $tour->ID, 'tropa_region' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$names = array();
			foreach ( $terms as $t ) {
				if ( $t->parent ) {
					$parent  = get_term( $t->parent, 'tropa_region' );
					$names[] = ( $parent && ! is_wp_error( $parent ) ? $parent->name . ' · ' : '' ) . $t->name;
				} else {
					$names[] = $t->name;
				}
			}
			$region = implode( ', ', array_unique( $names ) );
		}
		$tt = get_the_terms( $tour->ID, 'tropa_tour_type' );
		if ( $tt && ! is_wp_error( $tt ) ) {
			$types = wp_list_pluck( $tt, 'name' );
		}
	}

	$cache[ $dep->ID ] = array(
		'id'          => $dep->ID,
		'tour'        => $tour,
		'title'       => $tour ? get_the_title( $tour ) : get_the_title( $dep ),
		'url'         => $tour ? get_permalink( $tour ) : '',
		'region'      => $region,
		'types'       => $types,
		'start'       => $start,
		'end'         => $end,
		'days'        => tropa_days_between( $start, $end ),
		'price'       => $price,
		'seats_total' => $total,
		'seats_taken' => $taken,
		'seats_free'  => $free,
		'status'      => $status,
		'seats_label' => $label,
		'guides'      => $guides,
		'assistant'   => $assistant,
		'distance'    => $tour ? (string) get_post_meta( $tour->ID, 'tropa_distance', true ) : '',
		'difficulty'  => $tour ? (int) get_post_meta( $tour->ID, 'tropa_difficulty', true ) : 0,
		'note'           => (string) get_post_meta( $dep->ID, 'tropa_note', true ),
		'food'           => (string) get_post_meta( $dep->ID, 'tropa_food', true ),
		'live_map'       => (string) get_post_meta( $dep->ID, 'tropa_live_map', true ),
		'map_carrier'    => (string) get_post_meta( $dep->ID, 'tropa_map_carrier', true ),
		'assistant_name' => tropa_departure_assistant_name( $dep->ID ),
		'bookable'       => in_array( $status, array( 'open', 'low', 'full' ), true ),
	);
	return $cache[ $dep->ID ];
}

function tropa_departure_assistant_name( $departure_id ) {
	$aid = (int) get_post_meta( $departure_id, 'tropa_assistant_id', true );
	if ( ! $aid ) {
		return '';
	}
	$person = get_post( $aid );
	if ( ! $person || 'publish' !== $person->post_status ) {
		return '';
	}
	return function_exists( 'tropa_tr_title' ) ? tropa_tr_title( $person ) : get_the_title( $person );
}

/** Строки для посетителя: еда, карта, второй гид. Пустые поля не показываем. */
function tropa_departure_visitor_lines( $d ) {
	$lines = array();
	if ( 'club' === ( $d['food'] ?? '' ) ) {
		$lines[] = tropa__( 'Еда: клуб кормит' );
	} elseif ( 'self' === ( $d['food'] ?? '' ) ) {
		$lines[] = tropa__( 'Еда: готовят сами' );
	}
	if ( 'yes' === ( $d['live_map'] ?? '' ) ) {
		$line = tropa__( 'Живая карта: будет' );
		if ( ! empty( $d['map_carrier'] ) ) {
			$line .= ' (' . $d['map_carrier'] . ')';
		}
		$lines[] = $line;
	} elseif ( 'no' === ( $d['live_map'] ?? '' ) ) {
		$lines[] = tropa__( 'Живая карта: не будет' );
	}
	if ( ! empty( $d['assistant_name'] ) ) {
		$lines[] = tropa__( 'Второй гид:' ) . ' ' . $d['assistant_name'];
	}
	return $lines;
}

/** Подпись кнопки записи. */
function tropa_departure_button_label( $d ) {
	if ( 'full' === $d['status'] ) {
		return tropa__( 'В лист ожидания' );
	}
	return tropa__( 'Забронировать' );
}

/** Ссылка записи: на странице с формой JS подставит выезд, иначе — переход на тур. */
function tropa_departure_book_url( $d ) {
	return $d['url'] ? add_query_arg( 'departure', $d['id'], $d['url'] ) . '#book' : '#request';
}

/**
 * Связь новости с туром/выездом для кнопок на странице новости.
 *
 * @return array{tour_id:int,departure:?array,primary_url:string,primary_label:string,tour_url:string}|null
 */
function tropa_news_related( $post_id = 0 ) {
	$post_id = $post_id ? (int) $post_id : get_the_ID();
	$tour_id = (int) get_post_meta( $post_id, 'tropa_related_tour', true );
	$dep_id  = (int) get_post_meta( $post_id, 'tropa_related_departure', true );
	if ( ! $tour_id && $dep_id ) {
		$tour_id = (int) get_post_meta( $dep_id, 'tropa_tour_id', true );
	}
	if ( ! $tour_id || 'tropa_tour' !== get_post_type( $tour_id ) ) {
		return null;
	}
	$tour_url = get_permalink( $tour_id );
	$dep     = null;
	if ( $dep_id && 'tropa_departure' === get_post_type( $dep_id ) ) {
		$dep = tropa_departure_data( $dep_id );
		if ( ! $dep || (int) ( $dep['tour']->ID ?? 0 ) !== $tour_id ) {
			$dep = null;
		}
	}
	if ( ! $dep ) {
		foreach ( tropa_query_departures( array( 'tour_id' => $tour_id ) ) as $row ) {
			$d = tropa_departure_data( $row );
			if ( $d && ! empty( $d['bookable'] ) ) {
				$dep = $d;
				break;
			}
		}
	}
	if ( $dep && ! empty( $dep['bookable'] ) ) {
		return array(
			'tour_id'       => $tour_id,
			'departure'     => $dep,
			'primary_url'   => tropa_departure_book_url( $dep ),
			'primary_label' => tropa_departure_button_label( $dep ),
			'tour_url'      => $tour_url,
		);
	}
	return array(
		'tour_id'       => $tour_id,
		'departure'     => $dep,
		'primary_url'   => $tour_url ? $tour_url . '#book' : '',
		'primary_label' => tropa__( 'Открыть тур' ),
		'tour_url'      => $tour_url,
	);
}

/** Одна строка расписания. */
function tropa_render_departure_row( $d, $opts = array() ) {
	$opts = wp_parse_args( $opts, array( 'show_guide' => true, 'heading' => 'h3' ) );
	$start = strtotime( $d['start'] );
	$short = tropa_months( 'short' );
	$classes = array( 'dep' );
	if ( 'cancelled' === $d['status'] ) {
		$classes[] = 'is-cancelled';
	}

	$chips = '';
	if ( $d['distance'] ) {
		$chips .= '<li class="chip">' . esc_html( $d['distance'] ) . '</li>';
	}
	$chips .= tropa_difficulty_html( $d['difficulty'] );
	if ( $opts['show_guide'] && $d['guides'] ) {
		$links = array();
		foreach ( $d['guides'] as $g ) {
			$links[] = '<a href="' . esc_url( get_permalink( $g ) ) . '">' . esc_html( tropa_tr_title( $g ) ) . '</a>';
		}
		$chips .= '<li class="chip chip--guide">' . esc_html( tropa__( 'Гид:' ) ) . ' ' . implode( ', ', $links ) . '</li>';
	}
	foreach ( $d['types'] as $type ) {
		$chips .= '<li class="chip">' . esc_html( $type ) . '</li>';
	}
	if ( $d['note'] ) {
		$chips .= '<li class="chip">' . esc_html( $d['note'] ) . '</li>';
	}

	$button = '';
	if ( $d['bookable'] ) {
		$button = sprintf(
			'<a class="btn btn--sm %s" href="%s" data-departure="%d">%s</a>',
			'full' === $d['status'] ? '' : 'btn--accent',
			esc_url( tropa_departure_book_url( $d ) ),
			(int) $d['id'],
			esc_html( tropa_departure_button_label( $d ) )
		);
	}

	$h = tag_escape( $opts['heading'] );
	ob_start();
	?>
	<article class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
		<div class="dep__date">
			<span class="dep__day"><?php echo esc_html( gmdate( 'd', $start ) ); ?></span>
			<span class="dep__mon"><?php echo esc_html( $short[ (int) gmdate( 'n', $start ) ] ); ?></span>
			<span class="dep__len"><?php echo esc_html( $d['days'] . ' ' . tropa_plural( $d['days'], 'день', 'дня', 'дней' ) ); ?></span>
		</div>
		<div class="dep__body">
			<?php if ( $d['region'] ) : ?><div class="dep__region"><?php echo esc_html( $d['region'] ); ?></div><?php endif; ?>
			<<?php echo $h; ?> class="dep__title"><a href="<?php echo esc_url( $d['url'] ); ?>"><?php echo esc_html( $d['title'] ); ?></a></<?php echo $h; ?>>
			<p class="screen-reader-text"><?php echo esc_html( tropa_date_range( $d['start'], $d['end'] ) ); ?></p>
			<?php if ( $chips ) : ?><ul class="chips"><?php echo $chips; // Собрано из экранированных частей выше. ?></ul><?php endif; ?>
			<?php $facts = tropa_departure_visitor_lines( $d ); ?>
			<?php if ( $facts ) : ?><p class="muted"><?php echo esc_html( implode( ' · ', $facts ) ); ?></p><?php endif; ?>
			<?php
			$unpaid = function_exists( 'tropa_booking_unpaid_sentence' ) ? tropa_booking_unpaid_sentence( $d['id'] ) : '';
			if ( $unpaid ) :
				?>
				<p class="muted dep__unpaid"><?php echo esc_html( $unpaid ); ?></p>
			<?php endif; ?>
		</div>
		<div class="dep__side">
			<span class="seats seats--<?php echo esc_attr( $d['status'] ); ?>"><?php echo esc_html( $d['seats_label'] ); ?></span>
			<?php if ( $d['price'] ) : ?><div class="price"><?php echo esc_html( tropa__( 'от' ) ); ?> <?php echo esc_html( tropa_money( $d['price'] ) ); ?></div><?php endif; ?>
			<?php echo $button; // Экранировано в sprintf. ?>
		</div>
	</article>
	<?php
	return ob_get_clean();
}

/** Группировка по месяцам: [ 'Y-m' => [ data, ... ] ]. */
function tropa_group_by_month( $departures ) {
	$out = array();
	foreach ( $departures as $dep ) {
		$d = tropa_departure_data( $dep );
		if ( ! $d || ! $d['start'] ) {
			continue;
		}
		$out[ substr( $d['start'], 0, 7 ) ][] = $d;
	}
	return $out;
}

function tropa_month_title( $ym ) {
	$nom = tropa_months( 'nom' );
	return $nom[ (int) substr( $ym, 5, 2 ) ] . ' ' . substr( $ym, 0, 4 );
}

/** Список по месяцам. */
function tropa_render_schedule_list( $departures, $opts = array() ) {
	$groups = tropa_group_by_month( $departures );
	if ( ! $groups ) {
		$contact = tropa_page_url( 'contacts_page' );
		$reset   = empty( $opts['reset_url'] ) ? esc_html( tropa__( 'изменить фильтры' ) ) : '<a href="' . esc_url( $opts['reset_url'] ) . '">' . esc_html( tropa__( 'сбросить фильтры' ) ) . '</a>';
		return '<div class="empty-state">' . esc_html( tropa__( 'По выбранным условиям выездов пока нет.' ) ) . ' ' . esc_html( tropa__( 'Попробуйте' ) ) . ' ' . $reset
			. ( $contact ? ' ' . esc_html( tropa__( 'или' ) ) . ' <a href="' . esc_url( $contact ) . '">' . esc_html( tropa__( 'напишите нам' ) ) . '</a>' : '' ) . '.</div>';
	}
	$html = '';
	foreach ( $groups as $ym => $items ) {
		$html .= '<section class="schedule-month"><h2 class="schedule-month__title">' . esc_html( tropa_month_title( $ym ) )
			. ' <small>' . count( $items ) . ' ' . tropa_plural( count( $items ), 'выезд', 'выезда', 'выездов' ) . '</small></h2>';
		foreach ( $items as $d ) {
			$html .= tropa_render_departure_row( $d, $opts );
		}
		$html .= '</section>';
	}
	return $html;
}

/** Сетка месяца (календарь). */
function tropa_render_schedule_grid( $departures ) {
	$html = '';
	foreach ( tropa_group_by_month( $departures ) as $ym => $items ) {
		$first = strtotime( $ym . '-01' );
		$shift = ( (int) gmdate( 'N', $first ) ) - 1;
		$total = (int) gmdate( 't', $first );
		$by_day = array();
		foreach ( $items as $d ) {
			$by_day[ (int) substr( $d['start'], 8, 2 ) ][] = $d;
		}
		$cells = '';
		foreach ( array( 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Вс' ) as $wd ) {
			$cells .= '<div class="cal__wd">' . esc_html( tropa__( $wd ) ) . '</div>';
		}
		$cells .= str_repeat( '<div class="cal__day is-empty"></div>', $shift );
		$list = '';
		for ( $day = 1; $day <= $total; $day++ ) {
			$ev = '';
			foreach ( $by_day[ $day ] ?? array() as $d ) {
				$ev   .= '<a class="cal__ev" href="' . esc_url( $d['url'] ) . '" title="' . esc_attr( $d['title'] . ', ' . tropa_date_range( $d['start'], $d['end'] ) ) . '">' . esc_html( $d['title'] ) . '</a>';
				$list .= '<li><a href="' . esc_url( $d['url'] ) . '"><b>' . $day . '</b> <span>' . esc_html( $d['title'] ) . '</span></a></li>';
			}
			$cells .= '<div class="cal__day' . ( $ev ? ' has-ev' : '' ) . '"><span class="cal__num">' . $day . '</span>' . $ev . '</div>';
		}
		$html .= '<section class="cal__month"><h2 class="schedule-month__title">' . esc_html( tropa_month_title( $ym ) ) . '</h2><div class="cal__grid">' . $cells . '</div><ul class="cal__list">' . $list . '</ul></section>';
	}
	return $html;
}

/** Фильтры расписания: ключ → параметр в адресе страницы. */
function tropa_schedule_filter_keys() {
	return array(
		'region' => 'f_region',
		'month'  => 'f_month',
		'diff'   => 'f_diff',
		'type'   => 'f_type',
		'guide'  => 'f_guide',
	);
}

/** Значения фильтров из адреса страницы. Пустая строка — фильтр не выбран. */
function tropa_schedule_request_filters() {
	$out = array();
	foreach ( tropa_schedule_filter_keys() as $key => $param ) {
		$out[ $key ] = isset( $_GET[ $param ] ) ? sanitize_title( wp_unslash( $_GET[ $param ] ) ) : '';
	}
	if ( ! preg_match( '/^\d{4}-\d{2}$/', $out['month'] ) ) {
		$out['month'] = '';
	}
	foreach ( array( 'diff', 'guide' ) as $key ) {
		$out[ $key ] = absint( $out[ $key ] ) ? (string) absint( $out[ $key ] ) : '';
	}
	return $out;
}

/**
 * Значения выезда для фильтров: ключ → [ значение => подпись ].
 * В «Направление» попадают и вложенные направления, и их родители, чтобы «Кавказ» находил «Кавказ · Дагестан».
 */
function tropa_departure_facets( $d ) {
	$f = array_fill_keys( array_keys( tropa_schedule_filter_keys() ), array() );
	$f['month'][ substr( $d['start'], 0, 7 ) ] = tropa_month_title( substr( $d['start'], 0, 7 ) );
	if ( $d['difficulty'] ) {
		$f['diff'][ (string) $d['difficulty'] ] = tropa__( tropa_difficulty_labels()[ $d['difficulty'] ] ?? '' );
	}
	foreach ( $d['guides'] as $g ) {
		$f['guide'][ (string) $g->ID ] = tropa_tr_title( $g );
	}
	if ( ! empty( $d['assistant'] ) && $d['assistant'] instanceof WP_Post ) {
		$f['guide'][ (string) $d['assistant']->ID ] = tropa_tr_title( $d['assistant'] );
	}
	if ( $d['tour'] ) {
		$regions = get_the_terms( $d['tour']->ID, 'tropa_region' );
		if ( $regions && ! is_wp_error( $regions ) ) {
			foreach ( $regions as $t ) {
				foreach ( array_merge( array( $t->term_id ), get_ancestors( $t->term_id, 'tropa_region', 'taxonomy' ) ) as $tid ) {
					$term = get_term( $tid, 'tropa_region' );
					if ( $term && ! is_wp_error( $term ) ) {
						$f['region'][ $term->slug ] = $term->name;
					}
				}
			}
		}
		$types = get_the_terms( $d['tour']->ID, 'tropa_tour_type' );
		if ( $types && ! is_wp_error( $types ) ) {
			foreach ( $types as $t ) {
				$f['type'][ $t->slug ] = $t->name;
			}
		}
	}
	return $f;
}

/** Подходит ли выезд под выбранные фильтры. $skip — какой фильтр не учитывать. */
function tropa_schedule_matches( $facets, $filters, $skip = '' ) {
	foreach ( $filters as $key => $value ) {
		if ( '' === $value || $key === $skip ) {
			continue;
		}
		if ( ! isset( $facets[ $key ][ $value ] ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Форма фильтров. В каждом списке — только варианты, которые есть в расписании.
 * Вариант, который вместе с уже выбранными фильтрами не даёт ни одного выезда, недоступен (disabled).
 *
 * @param array $f     Выбранные фильтры.
 * @param array $rows  [ [ 'dep' => WP_Post, 'facets' => array ], ... ] — все выезды без учёта фильтров.
 * @param bool  $view_switch Показывать переключатель «Списком / Календарь».
 * @param array $hide  Какие фильтры не показывать (например, «Гид» на странице гида).
 * @param int   $found Сколько выездов найдено.
 */
function tropa_render_schedule_filters( $f, $rows, $view_switch, $hide = array(), $found = 0 ) {
	$titles = array(
		'region' => array( 'Направление', 'Все направления' ),
		'month'  => array( 'Месяц', 'Любой' ),
		'diff'   => array( 'Сложность', 'Любая' ),
		'type'   => array( 'Формат', 'Любой' ),
		'guide'  => array( 'Гид', 'Любой' ),
	);
	$top = get_terms( array( 'taxonomy' => 'tropa_region', 'hide_empty' => false, 'parent' => 0, 'fields' => 'id=>slug' ) );
	$top = is_wp_error( $top ) ? array() : array_flip( $top );
	$keys = tropa_schedule_filter_keys();

	ob_start();
	?>
	<form class="schedule-filters" method="get" action="">
		<?php
		foreach ( $keys as $key => $param ) :
			if ( in_array( $key, $hide, true ) ) {
				continue;
			}
			$all   = array();
			$count = array();
			foreach ( $rows as $r ) {
				$all += $r['facets'][ $key ];
				if ( tropa_schedule_matches( $r['facets'], $f, $key ) ) {
					foreach ( array_keys( $r['facets'][ $key ] ) as $v ) {
						$count[ $v ] = ( $count[ $v ] ?? 0 ) + 1;
					}
				}
			}
			if ( 'region' === $key ) {
				$all = array_filter( $all, fn( $label, $v ) => isset( $top[ $v ] ) || (string) $v === $f['region'], ARRAY_FILTER_USE_BOTH );
			}
			if ( in_array( $key, array( 'month', 'diff' ), true ) ) {
				ksort( $all );
			} else {
				uasort( $all, 'strnatcasecmp' );
			}
			if ( count( $all ) < 2 && '' === $f[ $key ] ) {
				continue;
			}
			?>
			<label><?php echo esc_html( tropa__( $titles[ $key ][0] ) ); ?>
				<select name="<?php echo esc_attr( $param ); ?>">
					<option value=""><?php echo esc_html( tropa__( $titles[ $key ][1] ) ); ?></option>
					<?php
					foreach ( $all as $v => $label ) :
						$n   = $count[ $v ] ?? 0;
						$sel = (string) $v === $f[ $key ];
						?>
						<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $sel ); ?> <?php disabled( ! $n && ! $sel ); ?>><?php echo esc_html( $label . ' (' . $n . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endforeach; ?>
		<noscript><button class="btn btn--sm" type="submit"><?php echo esc_html( tropa__( 'Показать' ) ); ?></button></noscript>
		<div class="schedule-filters__bar">
			<span class="schedule-filters__found" role="status"><?php echo esc_html( tropa__( 'Найдено:' ) . ' ' . $found . ' ' . tropa_plural( $found, 'выезд', 'выезда', 'выездов' ) ); ?></span>
			<?php if ( array_filter( $f, 'strlen' ) ) : ?>
				<a class="btn btn--sm schedule-filters__reset" href="<?php echo esc_url( remove_query_arg( array_values( $keys ) ) ); ?>"><?php echo esc_html( tropa__( 'Сбросить все фильтры' ) ); ?></a>
			<?php else : ?>
				<button class="btn btn--sm schedule-filters__reset" type="button" disabled><?php echo esc_html( tropa__( 'Сбросить все фильтры' ) ); ?></button>
			<?php endif; ?>
		<?php if ( $view_switch ) : ?>
		<div class="view-switch" role="group" aria-label="<?php echo esc_attr( tropa__( 'Вид расписания' ) ); ?>">
			<button type="button" data-view="list" aria-pressed="true"><?php echo esc_html( tropa__( 'Списком' ) ); ?></button>
			<button type="button" data-view="grid" aria-pressed="false"><?php echo esc_html( tropa__( 'Календарь' ) ); ?></button>
		</div>
		<?php endif; ?>
		</div>
	</form>
	<?php
	return ob_get_clean();
}

/**
 * [tropa_schedule] — расписание.
 * Атрибуты: limit, tour, guide, region, filters="1|0", grid="1|0".
 */
add_shortcode(
	'tropa_schedule',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'   => -1,
				'tour'    => 0,
				'guide'   => 0,
				'region'  => '',
				'filters' => '1',
				'grid'    => '1',
			),
			$atts,
			'tropa_schedule'
		);
		$with_filters = '1' === (string) $atts['filters'];
		$limit        = (int) $atts['limit'];
		$deps         = tropa_query_departures(
			array(
				'limit'    => $with_filters ? -1 : $limit,
				'tour_id'  => (int) $atts['tour'],
				'guide_id' => (int) $atts['guide'],
				'region'   => $atts['region'],
			)
		);
		$grid = '1' === (string) $atts['grid'];
		$opts = array( 'show_guide' => ! $atts['guide'] );

		$filters_html = '';
		if ( $with_filters ) {
			$f    = tropa_schedule_request_filters();
			$hide = $atts['guide'] ? array( 'guide' ) : array();
			foreach ( $hide as $key ) {
				$f[ $key ] = '';
			}
			$rows = array();
			foreach ( $deps as $dep ) {
				$d = tropa_departure_data( $dep );
				if ( $d && $d['start'] ) {
					$rows[] = array( 'dep' => $dep, 'facets' => tropa_departure_facets( $d ) );
				}
			}
			$deps = array();
			foreach ( $rows as $r ) {
				if ( tropa_schedule_matches( $r['facets'], $f ) ) {
					$deps[] = $r['dep'];
				}
			}
			if ( $limit > 0 ) {
				$deps = array_slice( $deps, 0, $limit );
			}
			$filters_html = tropa_render_schedule_filters( $f, $rows, $grid, $hide, count( $deps ) );
			if ( array_filter( $f, 'strlen' ) ) {
				$opts['reset_url'] = remove_query_arg( array_values( tropa_schedule_filter_keys() ) );
			}
		}

		$html  = '<div class="schedule">';
		$html .= $filters_html;
		$html .= '<div class="schedule-list">' . tropa_render_schedule_list( $deps, $opts ) . '</div>';
		if ( $grid && $deps ) {
			$html .= '<div class="cal">' . tropa_render_schedule_grid( $deps ) . '</div>';
		}
		$html .= '</div>';
		return $html;
	}
);
