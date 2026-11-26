<?php
/**
 * Поля туров, выездов, гидов и направлений.
 * Поля описаны массивами, чтобы менеджеру было проще: обычные поля ввода в карточке записи.
 */
defined( 'ABSPATH' ) || exit;

function tropa_tour_fields() {
	$guide_opts = array( '' => '— не выбран —' );
	$guides     = get_posts(
		array(
			'post_type'      => 'tropa_guide',
			'posts_per_page' => 100,
			'post_status'    => array( 'publish', 'draft' ),
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	foreach ( $guides as $g ) {
		$guide_opts[ (string) $g->ID ] = $g->post_title;
	}
	return array(
		'tropa_price_from'     => array( 'label' => 'Цена от, ₽ за человека', 'type' => 'number' ),
		'tropa_days'           => array( 'label' => 'Длительность, дней', 'type' => 'number' ),
		'tropa_distance'       => array( 'label' => 'Километраж или высота', 'type' => 'text', 'placeholder' => '42 км или 5 642 м' ),
		'tropa_difficulty'     => array( 'label' => 'Сложность', 'type' => 'select', 'options' => array( '' => '—' ) + tropa_difficulty_labels() ),
		'tropa_group_size'     => array( 'label' => 'Размер группы', 'type' => 'text', 'placeholder' => 'до 12 человек' ),
		'tropa_guide_id'       => array( 'label' => 'Основной гид тура (по умолчанию)', 'type' => 'select', 'options' => $guide_opts, 'help' => 'Подставится на даты выездов, если для конкретной даты гид отдельно не отмечен.' ),
		'tropa_prepay_percent' => array( 'label' => 'Предоплата, %', 'type' => 'number', 'placeholder' => 'по умолчанию из настроек' ),
		'tropa_program'        => array( 'label' => 'Программа по дням', 'type' => 'textarea', 'help' => 'Каждый день — с новой строки: «Заголовок дня | Описание».' ),
		'tropa_included'       => array( 'label' => 'Включено в стоимость', 'type' => 'textarea', 'help' => 'Каждый пункт с новой строки. Пояснение через черту: «Трансфер | Микроавтобус до 18 мест. Это не такси из аэропорта». Без черты пункт остаётся одной строкой.' ),
		'tropa_excluded'       => array( 'label' => 'Не включено', 'type' => 'textarea', 'help' => 'Так же: «Название | что именно не входит». Без черты — просто пункт.' ),
		'tropa_addons'         => array( 'label' => 'Можно добавить', 'type' => 'textarea', 'help' => 'Каждый пункт с новой строки: «Название | пояснение | цена». Цена — текст, например «от 7 000 ₽». На сайте это не кнопка оплаты: дополнение менеджер учитывает вручную.' ),
		'tropa_gear'           => array( 'label' => 'Что взять с собой', 'type' => 'textarea', 'help' => 'Каждый пункт с новой строки.' ),
		'tropa_requirements'   => array( 'label' => 'Требования к подготовке', 'type' => 'textarea' ),
		'tropa_plan_b'         => array( 'label' => 'Обход — не крюк (План Б по погоде)', 'type' => 'textarea', 'help' => 'Запасной маршрут на случай непогоды, закрытия перевала или штормового ветра. Если пусто — покажется продуманный вариант по типу маршрута.' ),
		'tropa_faq'            => array( 'label' => 'Частые вопросы', 'type' => 'textarea', 'help' => 'Каждый вопрос с новой строки: «Вопрос | Ответ».' ),
	);
}

function tropa_departure_fields() {
	$tours = get_posts(
		array(
			'post_type'      => 'tropa_tour',
			'posts_per_page' => 300,
			'post_status'    => array( 'publish', 'draft' ),
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	$tour_opts = array( '' => '— выберите тур —' );
	foreach ( $tours as $t ) {
		$tour_opts[ $t->ID ] = $t->post_title;
	}
	$assistant_opts = array( '' => '— не выбран —' );
	$guides         = get_posts(
		array(
			'post_type'      => 'tropa_guide',
			'posts_per_page' => 100,
			'post_status'    => array( 'publish', 'draft' ),
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	foreach ( $guides as $g ) {
		$assistant_opts[ (string) $g->ID ] = $g->post_title;
	}
	return array(
		'tropa_tour_id'     => array( 'label' => 'Тур', 'type' => 'select', 'options' => $tour_opts, 'required' => true ),
		'tropa_date_start'  => array( 'label' => 'Дата начала', 'type' => 'date', 'required' => true ),
		'tropa_date_end'    => array( 'label' => 'Дата окончания', 'type' => 'date' ),
		'tropa_price'       => array( 'label' => 'Цена, ₽ за человека', 'type' => 'number', 'placeholder' => 'пусто = «цена от» из тура' ),
		'tropa_seats_total' => array( 'label' => 'Мест всего', 'type' => 'number', 'placeholder' => 'пусто = без ограничения' ),
		'tropa_seats_taken' => array(
			'label' => 'Занято мест вне сайта',
			'type'  => 'number',
			'help'  => 'Брони с сайта считаются автоматически. Здесь — места, проданные по телефону или партнёрам.',
		),
		'tropa_dep_status'  => array(
			'label'   => 'Статус выезда',
			'type'    => 'select',
			'options' => array(
				'open'      => 'Идёт набор (по количеству мест)',
				'closed'    => 'Запись закрыта',
				'cancelled' => 'Выезд отменён',
			),
		),
		'tropa_note'        => array( 'label' => 'Пометка', 'type' => 'text', 'placeholder' => 'Например: праздничная цена' ),
		'tropa_food'        => array(
			'label'   => 'Режим еды',
			'type'    => 'select',
			'options' => array(
				''     => '— не указан —',
				'club' => 'Клуб кормит',
				'self' => 'Готовят сами',
			),
		),
		'tropa_live_map'    => array(
			'label'   => 'Живая карта',
			'type'    => 'select',
			'options' => array(
				''    => '— не указано —',
				'yes' => 'Будет',
				'no'  => 'Не будет',
			),
			'help'    => 'Если карты не будет, так и напишите: это видно на сайте до оплаты.',
		),
		'tropa_map_carrier' => array( 'label' => 'Кто несёт прибор карты', 'type' => 'text', 'placeholder' => 'Например: гид' ),
		'tropa_assistant_id' => array(
			'label'   => 'Второй гид',
			'type'    => 'select',
			'options' => $assistant_opts,
			'help'    => 'Второй гид на этой дате (показывается в расписании и видит группу в своём кабинете /guide/). Можно не выбирать.',
		),
		'tropa_household_closed' => array(
			'label' => 'Быт закрыт',
			'type'  => 'checkbox',
			'help'  => 'Без этой галочки дату можно сохранить. Перед горным выездом быт должен быть закрыт — иначе на экране будет предупреждение.',
		),
	);
}

function tropa_guide_fields() {
	return array(
		'tropa_role'       => array( 'label' => 'Должность / специализация', 'type' => 'text', 'placeholder' => 'Горный гид, мастер спорта' ),
		'tropa_experience' => array( 'label' => 'Опыт', 'type' => 'text', 'placeholder' => '15 лет в горах' ),
		'tropa_badges'     => array( 'label' => 'Квалификация и достижения', 'type' => 'textarea', 'help' => 'Каждый пункт с новой строки — покажутся плашками.' ),
		'tropa_user_id'    => array( 'label' => 'Учётная запись гида на сайте', 'type' => 'user', 'help' => 'Необязательно. Нужна, чтобы гид видел своих участников: имя, телефон и опыт, без цен.' ),
	);
}

/* ---------- Мета-боксы ---------- */
add_action(
	'add_meta_boxes',
	function () {
		add_meta_box( 'tropa_tour_box', 'Параметры тура', 'tropa_render_fields_box', 'tropa_tour', 'normal', 'high', array( 'fields' => 'tropa_tour_fields' ) );
		add_meta_box( 'tropa_tour_deps', 'Даты выездов этого тура', 'tropa_render_tour_departures_box', 'tropa_tour', 'side' );
		add_meta_box( 'tropa_dep_box', 'Параметры выезда', 'tropa_render_departure_box', 'tropa_departure', 'normal', 'high' );
		add_meta_box( 'tropa_guide_box', 'О гиде', 'tropa_render_fields_box', 'tropa_guide', 'normal', 'high', array( 'fields' => 'tropa_guide_fields' ) );
		add_meta_box( 'tropa_guide_away', 'Нет на месте', 'tropa_render_guide_away_box', 'tropa_guide', 'normal', 'default' );
		add_meta_box( 'tropa_news_tour', 'Связанный тур', 'tropa_render_news_tour_box', 'post', 'side', 'high' );
	}
);

/** У новости: какой тур анонсируется — кнопка «Забронировать» / «Открыть тур». */
function tropa_render_news_tour_box( $post ) {
	wp_nonce_field( 'tropa_news_tour_save', 'tropa_news_tour_nonce' );
	$tour_id = (int) get_post_meta( $post->ID, 'tropa_related_tour', true );
	$dep_id  = (int) get_post_meta( $post->ID, 'tropa_related_departure', true );
	$tours   = get_posts(
		array(
			'post_type'      => 'tropa_tour',
			'posts_per_page' => 300,
			'post_status'    => array( 'publish', 'draft' ),
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	$deps = get_posts(
		array(
			'post_type'      => 'tropa_departure',
			'posts_per_page' => 200,
			'post_status'    => 'publish',
			'meta_key'       => 'tropa_date_start',
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
			'meta_query'     => array(
				array(
					'key'     => 'tropa_date_start',
					'value'   => current_time( 'Y-m-d' ),
					'compare' => '>=',
					'type'    => 'CHAR',
				),
			),
		)
	);
	?>
	<p class="description">Если новость анонсирует конкретный тур — укажите его. На сайте появится кнопка записи, как в расписании.</p>
	<p><label for="tropa_related_tour"><strong>Тур</strong></label><br>
		<select name="tropa_related_tour" id="tropa_related_tour" style="width:100%">
			<option value="">— не связан —</option>
			<?php foreach ( $tours as $t ) : ?>
				<option value="<?php echo (int) $t->ID; ?>" <?php selected( $tour_id, $t->ID ); ?>><?php echo esc_html( $t->post_title ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p><label for="tropa_related_departure"><strong>Конкретный выезд</strong></label><br>
		<select name="tropa_related_departure" id="tropa_related_departure" style="width:100%">
			<option value="">— ближайший открытый / страница тура —</option>
			<?php foreach ( $deps as $d ) : ?>
				<?php
				$tid = (int) get_post_meta( $d->ID, 'tropa_tour_id', true );
				$start = (string) get_post_meta( $d->ID, 'tropa_date_start', true );
				$label = get_the_title( $tid ?: $d->ID ) . ( $start ? ' — ' . $start : '' );
				?>
				<option value="<?php echo (int) $d->ID; ?>" <?php selected( $dep_id, $d->ID ); ?> data-tour="<?php echo (int) $tid; ?>"><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p class="description">Выезд необязателен: если пусто — кнопка ведёт на страницу тура (выбор даты). Если указан — сразу к форме брони этой даты.</p>
	<?php
}

add_action(
	'save_post_post',
	function ( $id ) {
		if ( ! isset( $_POST['tropa_news_tour_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tropa_news_tour_nonce'] ), 'tropa_news_tour_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) {
			return;
		}
		$tour_id = absint( $_POST['tropa_related_tour'] ?? 0 );
		$dep_id  = absint( $_POST['tropa_related_departure'] ?? 0 );
		if ( $tour_id && 'tropa_tour' !== get_post_type( $tour_id ) ) {
			$tour_id = 0;
		}
		if ( $dep_id && 'tropa_departure' !== get_post_type( $dep_id ) ) {
			$dep_id = 0;
		}
		if ( $dep_id && ! $tour_id ) {
			$tour_id = (int) get_post_meta( $dep_id, 'tropa_tour_id', true );
		}
		if ( $dep_id && $tour_id && (int) get_post_meta( $dep_id, 'tropa_tour_id', true ) !== $tour_id ) {
			$dep_id = 0;
		}
		update_post_meta( $id, 'tropa_related_tour', $tour_id );
		update_post_meta( $id, 'tropa_related_departure', $dep_id );
	}
);

function tropa_render_field( $key, $f, $value ) {
	$id   = esc_attr( $key );
	$req  = ! empty( $f['required'] ) ? ' required' : '';
	$ph   = isset( $f['placeholder'] ) ? ' placeholder="' . esc_attr( $f['placeholder'] ) . '"' : '';
	echo '<p class="tropa-field"><label for="' . $id . '"><strong>' . esc_html( $f['label'] ) . '</strong></label><br>';
	switch ( $f['type'] ) {
		case 'checkbox':
			echo '<label><input type="checkbox" id="' . $id . '" name="' . $id . '" value="1"' . checked( ! empty( $value ), true, false ) . '> Да</label>';
			break;
		case 'textarea':
			echo '<textarea class="large-text" rows="6" id="' . $id . '" name="' . $id . '"' . $ph . '>' . esc_textarea( (string) $value ) . '</textarea>';
			break;
		case 'select':
			echo '<select id="' . $id . '" name="' . $id . '"' . $req . '>';
			foreach ( $f['options'] as $k => $label ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( (string) $value, (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
			break;
		case 'user':
			wp_dropdown_users(
				array(
					'name'              => $key,
					'id'                => $key,
					'selected'          => (int) $value,
					'show_option_none'  => '— нет —',
					'option_none_value' => '',
				)
			);
			break;
		case 'number':
			echo '<input type="number" min="0" step="1" class="regular-text" id="' . $id . '" name="' . $id . '" value="' . esc_attr( (string) $value ) . '"' . $ph . $req . '>';
			break;
		case 'date':
			echo '<input type="date" id="' . $id . '" name="' . $id . '" value="' . esc_attr( (string) $value ) . '"' . $req . '>';
			break;
		default:
			echo '<input type="text" class="large-text" id="' . $id . '" name="' . $id . '" value="' . esc_attr( (string) $value ) . '"' . $ph . $req . '>';
	}
	if ( ! empty( $f['help'] ) ) {
		echo '<br><span class="description">' . esc_html( $f['help'] ) . '</span>';
	}
	echo '</p>';
}

function tropa_render_fields_box( $post, $box ) {
	wp_nonce_field( 'tropa_save_meta', 'tropa_meta_nonce' );
	$fields = call_user_func( $box['args']['fields'] );
	foreach ( $fields as $key => $f ) {
		tropa_render_field( $key, $f, get_post_meta( $post->ID, $key, true ) );
	}
}

function tropa_render_departure_box( $post ) {
	wp_nonce_field( 'tropa_save_meta', 'tropa_meta_nonce' );
	$fields = tropa_departure_fields();
	if ( ! get_post_meta( $post->ID, 'tropa_tour_id', true ) && isset( $_GET['tour'] ) ) {
		$fields['tropa_tour_id']['default'] = absint( $_GET['tour'] );
	}
	foreach ( $fields as $key => $f ) {
		$value = get_post_meta( $post->ID, $key, true );
		if ( '' === $value && isset( $f['default'] ) ) {
			$value = $f['default'];
		}
		tropa_render_field( $key, $f, $value );
	}

	$selected = array_map( 'intval', get_post_meta( $post->ID, 'tropa_guide_id' ) );
	$guides   = get_posts( array( 'post_type' => 'tropa_guide', 'posts_per_page' => 100, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
	echo '<p class="tropa-field"><strong>Гиды на этом выезде</strong><br>';
	if ( ! $guides ) {
		echo '<span class="description">Сначала добавьте гидов в разделе «Команда».</span>';
	}
	foreach ( $guides as $g ) {
		printf(
			'<label style="display:inline-block;margin:4px 16px 4px 0"><input type="checkbox" name="tropa_guide_ids[]" value="%d"%s> %s</label>',
			(int) $g->ID,
			checked( in_array( (int) $g->ID, $selected, true ), true, false ),
			esc_html( $g->post_title )
		);
	}
	echo '</p>';
	echo '<p class="description">Название выезда заполняется автоматически: тур и даты.</p>';
}

function tropa_render_tour_departures_box( $post ) {
	if ( 'auto-draft' === $post->post_status ) {
		echo '<p>Сохраните тур, затем добавьте даты.</p>';
		return;
	}
	$deps = tropa_query_departures( array( 'tour_id' => $post->ID, 'from' => gmdate( 'Y-m-d', strtotime( '-60 days' ) ), 'include_cancelled' => true ) );
	if ( ! $deps ) {
		echo '<p>Дат пока нет.</p>';
	}
	echo '<ul>';
	foreach ( $deps as $dep ) {
		$d = tropa_departure_data( $dep );
		printf(
			'<li><a href="%s">%s</a> — %s</li>',
			esc_url( get_edit_post_link( $dep->ID ) ),
			esc_html( tropa_date_range( $d['start'], $d['end'] ) ),
			esc_html( $d['seats_label'] )
		);
	}
	echo '</ul>';
	printf(
		'<p><a class="button" href="%s">Добавить дату</a></p>',
		esc_url( admin_url( 'post-new.php?post_type=tropa_departure&tour=' . $post->ID ) )
	);
}

/* ---------- Сохранение ---------- */
add_action( 'save_post', 'tropa_save_meta', 10, 2 );

function tropa_save_meta( $post_id, $post ) {
	if ( ! isset( $_POST['tropa_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tropa_meta_nonce'] ), 'tropa_save_meta' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$map = array(
		'tropa_tour'      => 'tropa_tour_fields',
		'tropa_departure' => 'tropa_departure_fields',
		'tropa_guide'     => 'tropa_guide_fields',
	);
	if ( ! isset( $map[ $post->post_type ] ) ) {
		return;
	}
	foreach ( call_user_func( $map[ $post->post_type ] ) as $key => $f ) {
		if ( 'checkbox' === $f['type'] ) {
			if ( empty( $_POST[ $key ] ) ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, '1' );
			}
			continue;
		}
		if ( ! isset( $_POST[ $key ] ) ) {
			continue;
		}
		$raw = wp_unslash( $_POST[ $key ] );
		switch ( $f['type'] ) {
			case 'textarea':
				$val = sanitize_textarea_field( $raw );
				break;
			case 'number':
			case 'user':
				$val = '' === trim( (string) $raw ) ? '' : absint( $raw );
				break;
			case 'date':
				$val = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ? $raw : '';
				break;
			case 'select':
				$val = array_key_exists( $raw, $f['options'] ) ? sanitize_text_field( $raw ) : '';
				break;
			default:
				$val = sanitize_text_field( $raw );
		}
		if ( '' === $val ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $val );
		}
	}

	if ( 'tropa_guide' === $post->post_type ) {
		tropa_save_guide_away( $post_id );
	}

	if ( 'tropa_departure' === $post->post_type ) {
		delete_post_meta( $post_id, 'tropa_guide_id' );
		$ids = isset( $_POST['tropa_guide_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['tropa_guide_ids'] ) ) : array();
		foreach ( array_unique( array_filter( $ids ) ) as $gid ) {
			add_post_meta( $post_id, 'tropa_guide_id', $gid );
		}
		$start = get_post_meta( $post_id, 'tropa_date_start', true );
		$end   = get_post_meta( $post_id, 'tropa_date_end', true );
		if ( $start && ( ! $end || $end < $start ) ) {
			update_post_meta( $post_id, 'tropa_date_end', $start );
			$end = $start;
		}
		$tour  = get_post( (int) get_post_meta( $post_id, 'tropa_tour_id', true ) );
		$title = ( $tour ? $tour->post_title : 'Выезд' ) . ' — ' . tropa_date_range( $start, $end ) . ( $start ? ' ' . substr( $start, 0, 4 ) : '' );
		if ( $title !== $post->post_title ) {
			remove_action( 'save_post', 'tropa_save_meta', 10 );
			wp_update_post( array( 'ID' => $post_id, 'post_title' => $title ) );
			add_action( 'save_post', 'tropa_save_meta', 10, 2 );
		}
	}
}

add_action(
	'admin_notices',
	function () {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'tropa_departure' !== $screen->id ) {
			return;
		}
		$post = get_post();
		if ( ! $post || 'publish' !== $post->post_status ) {
			return;
		}
		if ( 'cancelled' === (string) get_post_meta( $post->ID, 'tropa_dep_status', true ) ) {
			return;
		}
		if ( ! get_post_meta( $post->ID, 'tropa_household_closed', true ) ) {
			echo '<div class="notice notice-warning"><p>Быт на эту дату ещё не закрыт. Дату можно оставить, но перед горным выездом отметьте «Быт закрыт».</p></div>';
		}
		$start = (string) get_post_meta( $post->ID, 'tropa_date_start', true );
		$end   = (string) get_post_meta( $post->ID, 'tropa_date_end', true );
		$end   = $end ? $end : $start;
		$all_guides = function_exists( 'tropa_departure_all_guide_ids' )
			? tropa_departure_all_guide_ids( $post->ID )
			: array_map( 'intval', get_post_meta( $post->ID, 'tropa_guide_id' ) );
		foreach ( $all_guides as $gid ) {
			foreach ( tropa_guide_away_overlaps( $gid, $start, $end ) as $row ) {
				$reasons = tropa_guide_away_reasons();
				echo '<div class="notice notice-warning"><p>' . esc_html( get_the_title( $gid ) ) . ' в эти даты отмечен как «' . esc_html( $reasons[ $row['reason'] ] ?? '' ) . '» (' . esc_html( tropa_date_range( $row['from'], $row['to'] ) ) . '). Дату можно сохранить, но гида в эту смену лучше не ставить.</p></div>';
			}
			if ( $start && $end && function_exists( 'tropa_departures_overlapping' ) ) {
				foreach ( tropa_departures_overlapping( $start, $end, $gid ) as $other_dep ) {
					if ( (int) $other_dep->ID === (int) $post->ID ) {
						continue;
					}
					$other_data  = function_exists( 'tropa_departure_data' ) ? tropa_departure_data( $other_dep ) : array();
					$other_title = ! empty( $other_data['title'] ) ? $other_data['title'] : get_the_title( $other_dep );
					$other_dates = ! empty( $other_data['start'] ) ? tropa_date_range( $other_data['start'], $other_data['end'] ?? $other_data['start'] ) : '';
					echo '<div class="notice notice-warning"><p><strong>Пересечение графиков:</strong> ' . esc_html( get_the_title( $gid ) ) . ' в эти же даты уже назначен на выезд «' . esc_html( $other_title ) . '»' . ( $other_dates ? ' (' . esc_html( $other_dates ) . ')' : '' ) . '. Проверьте расписание или выберите второго гида.</p></div>';
				}
			}
		}
	}
);

/** Причины, почему гида нет. На сайте их не показываем. */
function tropa_guide_away_reasons() {
	return array(
		'vacation'  => 'Отпуск',
		'sick'      => 'Болезнь',
		'other_org' => 'Занят в другой организации',
		'other'     => 'Другое',
	);
}

function tropa_guide_away_list( $guide_id ) {
	$rows = get_post_meta( $guide_id, 'tropa_guide_away', true );
	if ( ! is_array( $rows ) ) {
		return array();
	}
	$out = array();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) || empty( $row['from'] ) ) {
			continue;
		}
		$from = (string) $row['from'];
		$to   = (string) ( $row['to'] ?? '' );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ) {
			continue;
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) || $to < $from ) {
			$to = $from;
		}
		$reason = (string) ( $row['reason'] ?? 'other' );
		if ( ! isset( tropa_guide_away_reasons()[ $reason ] ) ) {
			$reason = 'other';
		}
		$out[] = array(
			'from'   => $from,
			'to'     => $to,
			'reason' => $reason,
			'note'   => sanitize_text_field( (string) ( $row['note'] ?? '' ) ),
		);
	}
	return $out;
}

/** Отметки, которые пересекаются с датами выезда. */
function tropa_guide_away_overlaps( $guide_id, $start, $end ) {
	if ( ! $start ) {
		return array();
	}
	$end  = $end ? $end : $start;
	$hits = array();
	foreach ( tropa_guide_away_list( $guide_id ) as $row ) {
		if ( $row['from'] <= $end && $row['to'] >= $start ) {
			$hits[] = $row;
		}
	}
	return $hits;
}

/** Отметки, которые покрывают конкретный день. */
function tropa_guide_away_on_date( $guide_id, $date ) {
	return tropa_guide_away_overlaps( $guide_id, $date, $date );
}

function tropa_render_guide_away_box( $post ) {
	$rows = tropa_guide_away_list( $post->ID );
	$rows[] = array( 'from' => '', 'to' => '', 'reason' => 'vacation', 'note' => '' );
	echo '<p class="description">Отпуск, болезнь или занятость в другом месте. Посетители сайта этого не видят. Если поставить гида на выезд в эти даты, на экране будет жёлтое предупреждение, дату при этом сохранить можно.</p>';
	echo '<table class="widefat" id="tropa-away"><thead><tr><th>С</th><th>По</th><th>Причина</th><th>Заметка для себя</th></tr></thead><tbody>';
	foreach ( $rows as $row ) {
		echo '<tr class="tropa-away-row">';
		echo '<td><input type="date" name="tropa_away_from[]" value="' . esc_attr( $row['from'] ) . '"></td>';
		echo '<td><input type="date" name="tropa_away_to[]" value="' . esc_attr( $row['to'] ) . '"></td>';
		echo '<td><select name="tropa_away_reason[]">';
		foreach ( tropa_guide_away_reasons() as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $row['reason'], $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></td>';
		echo '<td><input class="large-text" type="text" name="tropa_away_note[]" value="' . esc_attr( $row['note'] ) . '"></td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
	echo '<p><button type="button" class="button" id="tropa-away-add">Добавить срок</button></p>';
	echo "<script>(function(){var b=document.getElementById('tropa-away-add'),t=document.querySelector('#tropa-away tbody');if(!b||!t)return;b.addEventListener('click',function(){var r=t.lastElementChild;if(!r)return;var n=r.cloneNode(true);n.querySelectorAll('input').forEach(function(i){i.value='';});t.appendChild(n);});})();</script>";
}

function tropa_save_guide_away( $post_id ) {
	$froms   = isset( $_POST['tropa_away_from'] ) ? (array) wp_unslash( $_POST['tropa_away_from'] ) : array();
	$tos     = isset( $_POST['tropa_away_to'] ) ? (array) wp_unslash( $_POST['tropa_away_to'] ) : array();
	$reasons = isset( $_POST['tropa_away_reason'] ) ? (array) wp_unslash( $_POST['tropa_away_reason'] ) : array();
	$notes   = isset( $_POST['tropa_away_note'] ) ? (array) wp_unslash( $_POST['tropa_away_note'] ) : array();
	$rows    = array();
	foreach ( $froms as $i => $from ) {
		$rows[] = array(
			'from'   => sanitize_text_field( $from ),
			'to'     => sanitize_text_field( $tos[ $i ] ?? '' ),
			'reason' => sanitize_key( $reasons[ $i ] ?? '' ),
			'note'   => sanitize_text_field( $notes[ $i ] ?? '' ),
		);
	}
	$clean   = array();
	$allowed = tropa_guide_away_reasons();
	foreach ( $rows as $row ) {
		$from = $row['from'];
		$to   = $row['to'];
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ) {
			continue;
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) || $to < $from ) {
			$to = $from;
		}
		$reason = isset( $allowed[ $row['reason'] ] ) ? $row['reason'] : 'other';
		$clean[] = array(
			'from'   => $from,
			'to'     => $to,
			'reason' => $reason,
			'note'   => $row['note'],
		);
	}
	if ( $clean ) {
		update_post_meta( $post_id, 'tropa_guide_away', $clean );
	} else {
		delete_post_meta( $post_id, 'tropa_guide_away' );
	}
}

/* ---------- Список выездов в админке ---------- */
add_filter(
	'manage_tropa_departure_posts_columns',
	function ( $cols ) {
		return array(
			'cb'          => $cols['cb'],
			'title'       => 'Выезд',
			'tropa_dates' => 'Даты',
			'tropa_seats' => 'Места',
			'tropa_guide' => 'Гид',
		);
	}
);
add_action(
	'manage_tropa_departure_posts_custom_column',
	function ( $col, $post_id ) {
		$d = tropa_departure_data( get_post( $post_id ) );
		if ( 'tropa_dates' === $col ) {
			echo esc_html( tropa_date_range( $d['start'], $d['end'] ) . ' ' . substr( $d['start'], 0, 4 ) );
		} elseif ( 'tropa_seats' === $col ) {
			echo esc_html( $d['seats_label'] );
		} elseif ( 'tropa_guide' === $col ) {
			echo esc_html( implode( ', ', wp_list_pluck( $d['guides'], 'post_title' ) ) );
		}
	},
	10,
	2
);
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && $q->is_main_query() && 'tropa_departure' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
			$q->set( 'meta_key', 'tropa_date_start' );
			$q->set( 'orderby', 'meta_value' );
			$q->set( 'order', 'ASC' );
		}
	}
);

/* ---------- Картинка направления ---------- */
add_action(
	'tropa_region_edit_form_fields',
	function ( $term ) {
		$val = get_term_meta( $term->term_id, 'tropa_image', true );
		wp_nonce_field( 'tropa_term_meta', 'tropa_term_nonce' );
		echo '<tr class="form-field"><th scope="row"><label for="tropa_image">Картинка</label></th><td>';
		echo '<input type="text" id="tropa_image" name="tropa_image" value="' . esc_attr( $val ) . '">';
		echo '<p class="description">ID изображения из медиатеки или ссылка на него. Пусто — используется встроенная иллюстрация.</p></td></tr>';
	}
);
add_action(
	'tropa_region_add_form_fields',
	function () {
		wp_nonce_field( 'tropa_term_meta', 'tropa_term_nonce' );
		echo '<div class="form-field"><label for="tropa_image">Картинка</label><input type="text" id="tropa_image" name="tropa_image"><p>ID изображения из медиатеки или ссылка на него.</p></div>';
	}
);
$tropa_save_term_image = function ( $term_id ) {
	if ( ! isset( $_POST['tropa_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tropa_term_nonce'] ), 'tropa_term_meta' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	$val = isset( $_POST['tropa_image'] ) ? trim( wp_unslash( $_POST['tropa_image'] ) ) : '';
	$val = is_numeric( $val ) ? absint( $val ) : esc_url_raw( $val );
	if ( $val ) {
		update_term_meta( $term_id, 'tropa_image', $val );
	} else {
		delete_term_meta( $term_id, 'tropa_image' );
	}
};
add_action( 'created_tropa_region', $tropa_save_term_image );
add_action( 'edited_tropa_region', $tropa_save_term_image );
