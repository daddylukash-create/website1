<?php
/**
 * Конструктор индивидуального тура: пакеты (цели), доп. услуги с географией,
 * шорткод [tropa_wizard], сохранение запроса с пересчётом цены на сервере.
 *
 * Логика: docs/05-Конструктор-логика.md
 */
defined( 'ABSPATH' ) || exit;

function tropa_wizard_units() {
	return array(
		'person'       => 'за человека',
		'group'        => 'за группу',
		'car'          => 'за машину (до 4 чел.)',
		'person_night' => 'за человека в ночь',
		'room_night'   => 'за номер в ночь (2 чел.)',
		'person_day'   => 'за человека в день',
		'day'          => 'в день',
	);
}

function tropa_wizard_categories() {
	return array( 'Трансферы', 'Проживание', 'Экскурсии', 'Аренда снаряжения', 'Питание', 'Дополнительно' );
}

/** Территории конструктора (ключ => подпись). Один запрос = одна территория. */
function tropa_wizard_regions() {
	return array(
		'podmoskovye' => 'Подмосковье (1–3 дня)',
		'elbrus'      => 'Эльбрус / КМВ',
		'dagestan'    => 'Дагестан',
		'kamchatka'   => 'Камчатка',
	);
}

/**
 * Точки въезда по территориям.
 * Ключ self — «доберёмся сами» (трансферы не предлагаются).
 *
 * @return array<string, array<string, string>>
 */
function tropa_wizard_hubs() {
	return array(
		'podmoskovye' => array(
			'msk'  => 'Трансфер из Москвы (минивэн / автобус)',
			'self' => 'На электричке или своих машинах до старта',
		),
		'elbrus'      => array(
			'mrv'  => 'Аэропорт Минеральные Воды',
			'self' => 'Доберёмся сами до места сбора',
		),
		'dagestan'    => array(
			'mkh'  => 'Аэропорт Махачкалы',
			'self' => 'Доберёмся сами до места сбора',
		),
		'kamchatka'   => array(
			'pkc'  => 'Аэропорт Петропавловск-Камчатский',
			'self' => 'Доберёмся сами до места сбора',
		),
	);
}

function tropa_wizard_region_label( $key ) {
	$regions = tropa_wizard_regions();
	return $regions[ $key ] ?? (string) $key;
}

function tropa_wizard_hub_label( $region, $hub ) {
	$hubs = tropa_wizard_hubs();
	return $hubs[ $region ][ $hub ] ?? (string) $hub;
}

/** Нормализация ключа территории (в т.ч. старые текстовые подписи из демо). */
function tropa_wizard_normalize_region( $raw ) {
	$raw = trim( (string) $raw );
	$regions = tropa_wizard_regions();
	if ( isset( $regions[ $raw ] ) ) {
		return $raw;
	}
	$map = array(
		'Подмосковье' => 'podmoskovye',
		'Эльбрус'     => 'elbrus',
		'Кавказ'      => 'dagestan',
		'Дагестан'    => 'dagestan',
		'Камчатка'    => 'kamchatka',
	);
	return $map[ $raw ] ?? '';
}

/** Форматы выезда в конструкторе. */
function tropa_wizard_request_formats() {
	return array(
		'private'   => 'Частная группа (семья / друзья)',
		'corporate' => 'Командный / корпоративный выезд (договор, счёт)',
	);
}

/* ---------- Поля пакета и услуги ---------- */
add_action(
	'add_meta_boxes',
	function () {
		add_meta_box( 'tw_package', 'Параметры пакета', 'tropa_wizard_package_box', 'tropa_package', 'normal', 'high' );
		add_meta_box( 'tw_service', 'Параметры услуги', 'tropa_wizard_service_box', 'tropa_service', 'normal', 'high' );
		add_meta_box( 'tw_request', 'Запрос клиента', 'tropa_wizard_request_box', 'tropa_custom', 'normal', 'high' );
		add_meta_box( 'tb_consent', 'Согласие на обработку ПДн', 'tropa_render_consent_box', 'tropa_custom', 'side' );
	}
);

function tropa_wizard_package_box( $post ) {
	wp_nonce_field( 'tropa_wizard_save', 'tropa_wizard_nonce' );
	$m        = fn( $k ) => get_post_meta( $post->ID, $k, true );
	$region   = tropa_wizard_normalize_region( $m( 'tw_region' ) );
	$allowed  = (array) get_post_meta( $post->ID, 'tw_services', true );
	$services = get_posts( array( 'post_type' => 'tropa_service', 'posts_per_page' => 200, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
	?>
	<p class="description">Пакет — цель поездки в конструкторе. Клиент сначала выбирает территорию, затем пакет или «Свой маршрут».</p>
	<table class="form-table">
		<tr><th>Территория</th><td>
			<select name="tw_region" required>
				<option value="">— выберите —</option>
				<?php foreach ( tropa_wizard_regions() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $region, $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<p class="description">Обязательно. На сайте пакет виден только в этой территории.</p>
		</td></tr>
		<tr><th>Короткое описание</th><td><input class="large-text" name="tw_summary" value="<?php echo esc_attr( $m( 'tw_summary' ) ); ?>"></td></tr>
		<tr><th>Длительность, дней</th><td><input class="small-text" type="number" min="1" name="tw_days" value="<?php echo esc_attr( $m( 'tw_days' ) ); ?>"><p class="description">На сайте нельзя выбрать даты короче этого срока. Дольше — можно.</p></td></tr>
		<tr><th>Восхождение</th><td>
			<label><input type="checkbox" name="tw_ascent" value="1" <?php checked( (int) $m( 'tw_ascent' ), 1 ); ?>> Это восхождение</label>
			<p class="description">Ратрак, личный гид на восхождении и высотное снаряжение показываются только у такой программы. У «Своего маршрута» их нет.</p>
		</td></tr>
		<tr><th>Базовая цена, ₽ за человека</th><td><input class="regular-text" type="number" min="0" name="tw_base_price" value="<?php echo esc_attr( $m( 'tw_base_price' ) ); ?>"></td></tr>
		<tr><th>Уже включено</th><td><textarea class="large-text" rows="6" name="tw_included"><?php echo esc_textarea( $m( 'tw_included' ) ); ?></textarea><p class="description">Каждый пункт с новой строки. Например: «Трансфер Пятигорск — Приэльбрусье».</p></td></tr>
		<tr><th>Улучшения</th><td><textarea class="large-text" rows="5" name="tw_upgrades"><?php echo esc_textarea( $m( 'tw_upgrades' ) ); ?></textarea>
			<p class="description">Каждое улучшение с новой строки: <code>Название | единица | Вариант=доплата; Вариант=доплата</code>.<br>
			Пример: <code>Класс гостиницы | person_night | Стандарт=0; Комфорт=2500; Премиум=6500</code><br>
			Первый вариант — базовый (обычно 0). На сайте показываются в шаге «Дополнения», не отдельным экраном.</p></td></tr>
		<tr><th>Сузить доп. услуги</th><td>
			<?php if ( ! $services ) : ?>
				<p class="description">Сначала добавьте услуги в «Индивидуальные туры → Доп. услуги».</p>
			<?php endif; ?>
			<?php foreach ( $services as $s ) : ?>
				<label style="display:block"><input type="checkbox" name="tw_services[]" value="<?php echo (int) $s->ID; ?>" <?php checked( in_array( $s->ID, array_map( 'intval', $allowed ), true ) ); ?>> <?php echo esc_html( $s->post_title ); ?></label>
			<?php endforeach; ?>
			<p class="description">Обычно ничего не отмечайте: клиенту покажутся все услуги этой территории и общие. Галочки — только чтобы сузить список.</p>
		</td></tr>
	</table>
	<?php
}

function tropa_wizard_service_box( $post ) {
	wp_nonce_field( 'tropa_wizard_save', 'tropa_wizard_nonce' );
	$m      = fn( $k ) => get_post_meta( $post->ID, $k, true );
	$region = tropa_wizard_normalize_region( $m( 'tw_region' ) );
	$global = (int) $m( 'tw_global' );
	$hubs   = array_map( 'strval', (array) get_post_meta( $post->ID, 'tw_hubs', true ) );
	$all_hubs = array();
	foreach ( tropa_wizard_hubs() as $rk => $list ) {
		foreach ( $list as $hk => $hl ) {
			if ( 'self' === $hk ) {
				continue;
			}
			$all_hubs[ $hk ] = tropa_wizard_region_label( $rk ) . ' — ' . $hl;
		}
	}
	?>
	<table class="form-table">
		<tr><th>Категория</th><td><select name="tw_category"><?php foreach ( tropa_wizard_categories() as $c ) : ?><option <?php selected( $m( 'tw_category' ), $c ); ?>><?php echo esc_html( $c ); ?></option><?php endforeach; ?></select></td></tr>
		<tr><th>Цена, ₽</th><td><input class="regular-text" type="number" min="0" name="tw_price" value="<?php echo esc_attr( $m( 'tw_price' ) ); ?>"></td></tr>
		<tr><th>Единица</th><td><select name="tw_unit"><?php foreach ( tropa_wizard_units() as $k => $label ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m( 'tw_unit' ), $k ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></td></tr>
		<tr><th>Количество по умолчанию</th><td><input class="small-text" type="number" min="1" name="tw_default_qty" value="<?php echo esc_attr( $m( 'tw_default_qty' ) ? $m( 'tw_default_qty' ) : 1 ); ?>"><p class="description">Для услуг «за ночь» и «в день»: сколько ночей или дней предложить.</p></td></tr>
		<tr><th>Пояснение</th><td><input class="large-text" name="tw_note" value="<?php echo esc_attr( $m( 'tw_note' ) ); ?>" placeholder="ботинки, кошки, пуховка"></td></tr>
		<tr><th>Связь с программой</th><td>
			<label><input type="checkbox" name="tw_needs_ascent" value="1" <?php checked( (int) $m( 'tw_needs_ascent' ), 1 ); ?>> Только вместе с восхождением</label>
			<p class="description">Услуга видна только если клиент выбрал готовую программу с галочкой «Это восхождение». На «Своём маршруте» её нет.</p>
		</td></tr>
		<tr><th>География</th><td>
			<label style="display:block;margin-bottom:8px"><input type="checkbox" name="tw_global" value="1" <?php checked( $global, 1 ); ?>> Общая услуга (видна при любой территории — страховка, фотограф и т. п.)</label>
			<select name="tw_region">
				<option value="">— территория —</option>
				<?php foreach ( tropa_wizard_regions() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $region, $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<p class="description">Если стоит «Общая услуга» — территория не нужна. Иначе укажите территорию, иначе услуга на сайте не появится.</p>
		</td></tr>
		<tr><th>Точки въезда</th><td>
			<?php foreach ( $all_hubs as $hk => $hl ) : ?>
				<label style="display:block"><input type="checkbox" name="tw_hubs[]" value="<?php echo esc_attr( $hk ); ?>" <?php checked( in_array( $hk, $hubs, true ) ); ?>> <?php echo esc_html( $hl ); ?></label>
			<?php endforeach; ?>
			<p class="description">Для трансферов и гостиниц у аэропорта отметьте нужные точки. Ничего не отмечено — услуга видна при любой точке въезда этой территории (кроме «доберёмся сами» для категории «Трансферы»).</p>
		</td></tr>
	</table>
	<?php
}

add_action(
	'save_post',
	function ( $id, $post ) {
		if ( ! in_array( $post->post_type, array( 'tropa_package', 'tropa_service' ), true ) ) {
			return;
		}
		if ( ! isset( $_POST['tropa_wizard_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tropa_wizard_nonce'] ), 'tropa_wizard_save' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		if ( 'tropa_package' === $post->post_type ) {
			$region = sanitize_key( wp_unslash( $_POST['tw_region'] ?? '' ) );
			if ( ! isset( tropa_wizard_regions()[ $region ] ) ) {
				$region = '';
			}
			update_post_meta( $id, 'tw_region', $region );
			update_post_meta( $id, 'tw_summary', sanitize_text_field( wp_unslash( $_POST['tw_summary'] ?? '' ) ) );
			foreach ( array( 'tw_included', 'tw_upgrades' ) as $k ) {
				update_post_meta( $id, $k, sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) ) );
			}
			update_post_meta( $id, 'tw_days', absint( $_POST['tw_days'] ?? 0 ) );
			update_post_meta( $id, 'tw_ascent', empty( $_POST['tw_ascent'] ) ? 0 : 1 );
			update_post_meta( $id, 'tw_base_price', absint( $_POST['tw_base_price'] ?? 0 ) );
			update_post_meta( $id, 'tw_services', array_map( 'absint', (array) wp_unslash( $_POST['tw_services'] ?? array() ) ) );
		} else {
			$cat    = sanitize_text_field( wp_unslash( $_POST['tw_category'] ?? '' ) );
			$unit   = sanitize_key( wp_unslash( $_POST['tw_unit'] ?? 'person' ) );
			$global = empty( $_POST['tw_global'] ) ? 0 : 1;
			$region = sanitize_key( wp_unslash( $_POST['tw_region'] ?? '' ) );
			if ( $global || ! isset( tropa_wizard_regions()[ $region ] ) ) {
				$region = $global ? '' : '';
			}
			$hubs_in = array_map( 'sanitize_key', (array) wp_unslash( $_POST['tw_hubs'] ?? array() ) );
			$valid   = array();
			foreach ( tropa_wizard_hubs() as $list ) {
				foreach ( array_keys( $list ) as $hk ) {
					if ( 'self' !== $hk ) {
						$valid[] = $hk;
					}
				}
			}
			$hubs = array_values( array_intersect( $hubs_in, $valid ) );
			update_post_meta( $id, 'tw_category', in_array( $cat, tropa_wizard_categories(), true ) ? $cat : 'Дополнительно' );
			update_post_meta( $id, 'tw_unit', isset( tropa_wizard_units()[ $unit ] ) ? $unit : 'person' );
			update_post_meta( $id, 'tw_price', absint( $_POST['tw_price'] ?? 0 ) );
			update_post_meta( $id, 'tw_default_qty', max( 1, absint( $_POST['tw_default_qty'] ?? 1 ) ) );
			update_post_meta( $id, 'tw_note', sanitize_text_field( wp_unslash( $_POST['tw_note'] ?? '' ) ) );
			update_post_meta( $id, 'tw_needs_ascent', empty( $_POST['tw_needs_ascent'] ) ? 0 : 1 );
			update_post_meta( $id, 'tw_global', $global );
			update_post_meta( $id, 'tw_region', $region );
			update_post_meta( $id, 'tw_hubs', $hubs );
		}
	},
	10,
	2
);

/** Разбор строки улучшений. */
function tropa_wizard_parse_upgrades( $text ) {
	$out = array();
	foreach ( tropa_lines( $text ) as $i => $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( count( $parts ) < 3 ) {
			continue;
		}
		$options = array();
		foreach ( explode( ';', $parts[2] ) as $opt ) {
			$kv = array_map( 'trim', explode( '=', $opt, 2 ) );
			if ( '' !== $kv[0] ) {
				$options[] = array( 'label' => $kv[0], 'price' => isset( $kv[1] ) ? (int) preg_replace( '/\D+/', '', $kv[1] ) : 0 );
			}
		}
		if ( $options ) {
			$out[] = array(
				'key'     => 'u' . $i,
				'title'   => $parts[0],
				'unit'    => isset( tropa_wizard_units()[ $parts[1] ] ) ? $parts[1] : 'person',
				'options' => $options,
			);
		}
	}
	return $out;
}

/**
 * Услуга подходит к территории / точке въезда / пакету?
 *
 * @param array       $s       Услуга из config.
 * @param string      $region  Ключ территории.
 * @param string      $hub     Ключ хаба (может быть пустым или self).
 * @param array|null  $allowed Whitelist ID из пакета или null.
 * @param string|null $only_cat Ограничить категорией или исключить (префикс !).
 * @param bool        $ascent   Выбрана готовая программа восхождения.
 */
function tropa_wizard_service_matches( $s, $region, $hub = '', $allowed = null, $only_cat = null, $ascent = false ) {
	if ( $only_cat ) {
		$exclude = 0 === strpos( $only_cat, '!' );
		$cat     = $exclude ? substr( $only_cat, 1 ) : $only_cat;
		$is_cat  = ( $s['category'] ?? '' ) === $cat;
		if ( $exclude ? $is_cat : ! $is_cat ) {
			return false;
		}
	}
	if ( ! empty( $s['global'] ) ) {
		// общие услуги не на шаге трансферов
		if ( $only_cat && 'Трансферы' === $only_cat ) {
			return false;
		}
	} else {
		if ( ( $s['region'] ?? '' ) !== $region ) {
			return false;
		}
	}
	$hubs = isset( $s['hubs'] ) && is_array( $s['hubs'] ) ? $s['hubs'] : array();
	if ( $hub && 'self' === $hub ) {
		if ( 'Трансферы' === ( $s['category'] ?? '' ) ) {
			return false;
		}
		// гостиницы у аэропорта с узким списком хабов — скрыть при «сами»
		if ( $hubs && 'Проживание' === ( $s['category'] ?? '' ) ) {
			return false;
		}
	} elseif ( $hub && $hubs && ! in_array( $hub, $hubs, true ) ) {
		return false;
	}
	if ( null !== $allowed && ! in_array( (int) $s['id'], array_map( 'intval', $allowed ), true ) ) {
		return false;
	}
	if ( ! empty( $s['needs_ascent'] ) && ! $ascent ) {
		return false;
	}
	return true;
}

/** Данные для мастера (они же — для пересчёта на сервере). */
function tropa_wizard_config() {
	$packages = array();
	foreach ( get_posts( array( 'post_type' => 'tropa_package', 'posts_per_page' => 100, 'orderby' => 'menu_order title', 'order' => 'ASC' ) ) as $p ) {
		$allowed = array_values( array_filter( array_map( 'intval', (array) get_post_meta( $p->ID, 'tw_services', true ) ) ) );
		$region  = tropa_wizard_normalize_region( get_post_meta( $p->ID, 'tw_region', true ) );
		$packages[] = array(
			'id'         => $p->ID,
			'title'      => tropa_tr_title( $p ),
			'region'     => $region,
			'region_label' => tropa__( tropa_wizard_region_label( $region ) ),
			'summary'    => (string) get_post_meta( $p->ID, 'tw_summary', true ),
			'days'       => (int) get_post_meta( $p->ID, 'tw_days', true ),
			'ascent'     => (int) get_post_meta( $p->ID, 'tw_ascent', true ) ? 1 : 0,
			'base_price' => (int) get_post_meta( $p->ID, 'tw_base_price', true ),
			'included'   => tropa_lines( get_post_meta( $p->ID, 'tw_included', true ) ),
			'upgrades'   => tropa_wizard_parse_upgrades( get_post_meta( $p->ID, 'tw_upgrades', true ) ),
			'services'   => $allowed ? $allowed : null,
		);
	}
	$services = array();
	foreach ( get_posts( array( 'post_type' => 'tropa_service', 'posts_per_page' => 200, 'orderby' => 'menu_order title', 'order' => 'ASC' ) ) as $s ) {
		$hubs = array_values( array_filter( array_map( 'strval', (array) get_post_meta( $s->ID, 'tw_hubs', true ) ) ) );
		$category   = (string) get_post_meta( $s->ID, 'tw_category', true );
		$services[] = array(
			'id'             => $s->ID,
			'title'          => tropa_tr_title( $s ),
			'category'       => $category,
			'category_label' => tropa__( $category ),
			'price'          => (int) get_post_meta( $s->ID, 'tw_price', true ),
			'unit'           => (string) get_post_meta( $s->ID, 'tw_unit', true ),
			'default_qty'    => (int) get_post_meta( $s->ID, 'tw_default_qty', true ),
			'note'           => (string) get_post_meta( $s->ID, 'tw_note', true ),
			'region'         => tropa_wizard_normalize_region( get_post_meta( $s->ID, 'tw_region', true ) ),
			'global'         => (int) get_post_meta( $s->ID, 'tw_global', true ) ? 1 : 0,
			'needs_ascent'   => (int) get_post_meta( $s->ID, 'tw_needs_ascent', true ) ? 1 : 0,
			'hubs'           => $hubs,
		);
	}
	return array(
		'currency' => '₽',
		'regions'  => array_map( 'tropa__', tropa_wizard_regions() ),
		'hubs'     => array_map( fn( $list ) => array_map( 'tropa__', $list ), tropa_wizard_hubs() ),
		'units'    => array_map( 'tropa__', tropa_wizard_units() ),
		'packages' => $packages,
		'services' => $services,
	);
}

/** Сколько календарных дней в промежутке, включая оба конца. Конец раньше начала — 0. */
function tropa_wizard_span_days( $from, $to ) {
	$a = DateTime::createFromFormat( 'Y-m-d', (string) $from );
	$b = DateTime::createFromFormat( 'Y-m-d', (string) $to );
	if ( ! $a || ! $b ) {
		return 0;
	}
	$diff = $a->diff( $b );
	if ( $diff->invert ) {
		return 0;
	}
	return (int) $diff->days + 1;
}

function tropa_wizard_cost( $price, $unit, $people, $qty ) {
	$qty = max( 1, (int) $qty );
	switch ( $unit ) {
		case 'person':
			return $price * $people;
		case 'car':
			return $price * (int) ceil( $people / 4 );
		case 'person_night':
		case 'person_day':
			return $price * $people * $qty;
		case 'room_night':
			return $price * (int) ceil( $people / 2 ) * $qty;
		case 'day':
			return $price * $qty;
		default:
			return $price;
	}
}

/* Подписи wizard.js, которым нужен перевод (window.tropaI18n). */
add_filter(
	'tropa_i18n_js_keys',
	function ( $keys ) {
		return array_merge(
			$keys,
			array(
				'за человека', 'за группу', 'за машину (до 4 чел.)', 'за человека в ночь', 'за номер в ночь (2 чел.)',
				'за человека в день', 'в день', 'ночей', 'дней', 'Свой маршрут',
				'Для этого варианта дополнительные услуги подберёт менеджер.', 'Количество',
				'Выберите территорию выше — появятся цели и «Свой маршрут».', '%d дн.', 'от %s / чел.',
				'Опишите идею в пожеланиях — предложим программу по этой территории', 'Сначала выберите территорию.',
				'Трансфер не предлагаем — отметили, что доберётесь сами.',
				'Для этой точки въезда готовых трансферов в каталоге нет — менеджер предложит варианты.',
				'Отметьте трансфер, если нужен — можно пропустить.', 'Выберите цель поездки.', 'Ещё услуги', 'Уже включено',
				'Состав программы менеджер предложит после заявки — опишите пожелания на следующем шаге.',
				'Подъём на Эльбрус, ратрак и высотное снаряжение есть в готовых программах «с юга» и «с севера». Другую программу восхождения напишите в пожеланиях — её соберёт менеджер.',
				'Программа занимает %d дн. Конец не раньше %s. Можно дольше — дополнительные дни посчитаем отдельно.',
				'Программа занимает %d дн. Укажите начало — конец подставится сам. Короче этой программы выбрать нельзя.',
				'У своего маршрута готового срока нет. Конец не может быть раньше начала.',
				'Конец поездки не может быть раньше начала.',
				'Эта программа занимает %d дн. Короче выбрать нельзя.',
				'Можно сделать комфортнее', 'Базовый вариант уже выбран. Менять не обязательно.', 'Включено',
				'Выберите территорию — здесь появится расчёт.', 'Территория:', 'Ориентировочно', 'по запросу',
				'Точную стоимость менеджер подтвердит в течение рабочего дня. Цена зависит от дат и наличия мест.',
				'Выберите территорию', 'Выберите цель поездки', 'Выберите, как добираетесь', 'Заполните это поле', 'Отправляем…',
			)
		);
	}
);

/* ---------- Шорткод ---------- */
add_shortcode(
	'tropa_wizard',
	function () {
		wp_enqueue_script( 'tropa-wizard', TROPA_BOOKING_URL . 'assets/wizard.js', array(), TROPA_BOOKING_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		$sent = isset( $_GET['sent'] ) && 'custom' === $_GET['sent'];
		ob_start();
		if ( $sent ) {
			echo '<div class="notice notice--ok" role="status">' . esc_html( tropa__( 'Спасибо! Запрос на индивидуальный тур отправлен. Менеджер свяжется с вами в течение рабочего дня и пришлёт точный расчёт.' ) ) . '</div>';
			return ob_get_clean();
		}
		$err = isset( $_GET['form_error'] ) ? sanitize_key( $_GET['form_error'] ) : '';
		$messages = tropa_form_error_messages();
		?>
		<div class="js-wizard" id="wizard">
			<?php if ( $err && isset( $messages[ $err ] ) ) : ?><div class="notice notice--error" role="alert" style="margin-bottom:20px"><?php echo esc_html( tropa__( $messages[ $err ] ) ); ?></div><?php endif; ?>
			<ol class="wizard__steps">
				<?php foreach ( array( 'Куда', 'Даты и группа', 'Прибытие', 'Дополнения', 'Контакты' ) as $step ) : ?>
					<li><?php echo esc_html( tropa__( $step ) ); ?></li>
				<?php endforeach; ?>
			</ol>
			<div class="wizard">
				<form class="form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="tropa_wizard">
					<input type="hidden" name="estimate" value="0">
					<input type="hidden" name="region" value="">
					<?php echo tropa_form_protection_fields(); // Экранировано внутри. ?>

					<div class="wizard__panel">
						<h2><?php echo esc_html( tropa__( 'Куда едем?' ) ); ?></h2>
						<p class="muted"><?php echo esc_html( tropa__( 'Сначала территория — от неё зависят цели, трансферы и экскурсии.' ) ); ?></p>
						<div class="wizard-regions" data-render="regions" role="group" aria-label="<?php echo esc_attr( tropa__( 'Территория' ) ); ?>"></div>
						<h3 class="addon-cat" style="margin-top:24px"><?php echo esc_html( tropa__( 'Цель поездки' ) ); ?></h3>
						<div class="option-grid" data-render="packages"></div>
					</div>

					<div class="wizard__panel">
						<h2><?php echo esc_html( tropa__( 'Когда и сколько вас?' ) ); ?></h2>
						<div class="option-grid" style="margin-bottom:18px" role="radiogroup" aria-label="<?php echo esc_attr( tropa__( 'Формат выезда' ) ); ?>">
							<?php foreach ( tropa_wizard_request_formats() as $fmt_key => $fmt_label ) : ?>
								<label class="option">
									<input type="radio" name="request_format" value="<?php echo esc_attr( $fmt_key ); ?>" <?php checked( 'private', $fmt_key ); ?>>
									<strong><?php echo esc_html( tropa__( $fmt_label ) ); ?></strong>
								</label>
							<?php endforeach; ?>
						</div>
						<div class="form-row">
							<label class="field"><span><?php echo esc_html( tropa__( 'Желаемая дата начала' ) ); ?> <span class="req">*</span></span><input type="date" name="date_from" required data-error="<?php echo esc_attr( tropa__( 'Укажите примерную дату' ) ); ?>" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"></label>
							<label class="field"><span><?php echo esc_html( tropa__( 'Дата окончания' ) ); ?></span><input type="date" name="date_to" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"></label>
						</div>
							<p class="form-note" data-render="dates" hidden></p>
							<label class="consent" style="margin:12px 0 20px"><input type="checkbox" name="dates_flexible" value="1"><span><?php echo esc_html( tropa__( 'Даты гибкие, ±3 дня' ) ); ?></span></label>
						<div class="form-row">
							<label class="field"><span><?php echo esc_html( tropa__( 'Взрослых' ) ); ?></span><input type="number" name="adults" min="1" max="50" value="2"></label>
							<label class="field"><span><?php echo esc_html( tropa__( 'Детей до 14 лет' ) ); ?></span><input type="number" name="children" min="0" max="20" value="0"></label>
						</div>
						<label class="field" style="margin-top:14px"><span><?php echo esc_html( tropa__( 'Опыт группы' ) ); ?></span>
							<select name="level">
								<?php foreach ( array( 'Новички — первый поход', 'Есть опыт походов', 'Есть опыт восхождений' ) as $level ) : ?>
									<option value="<?php echo esc_attr( $level ); ?>" <?php selected( 'Есть опыт походов', $level ); ?>><?php echo esc_html( tropa__( $level ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</div>

					<div class="wizard__panel">
						<h2><?php echo esc_html( tropa__( 'Как добираетесь?' ) ); ?></h2>
						<p class="muted"><?php echo esc_html( tropa__( 'Выберите точку прибытия — предложим только подходящие трансферы.' ) ); ?></p>
						<div class="option-grid" data-render="hubs"></div>
						<div data-render="transfers" style="margin-top:24px"></div>
					</div>

					<div class="wizard__panel">
						<h2><?php echo esc_html( tropa__( 'Дополнения' ) ); ?></h2>
						<p class="muted"><?php echo esc_html( tropa__( 'Можно ничего не менять и сразу нажать «Далее» — базовый вариант уже хорош.' ) ); ?></p>
						<div data-render="included"></div>
						<div data-render="upgrades"></div>
						<div data-render="services"></div>
					</div>

					<div class="wizard__panel">
						<h2><?php echo esc_html( tropa__( 'Как с вами связаться?' ) ); ?></h2>
						<div class="form-row">
							<label class="field"><span><?php echo esc_html( tropa__( 'Имя' ) ); ?> <span class="req">*</span></span><input type="text" name="name" maxlength="100" autocomplete="name" required></label>
							<label class="field"><span><?php echo esc_html( tropa__( 'Телефон' ) ); ?> <span class="req">*</span></span><input type="tel" name="phone" maxlength="30" autocomplete="tel" placeholder="+7" required data-error="<?php echo esc_attr( tropa__( 'Укажите телефон полностью' ) ); ?>"></label>
						</div>
						<label class="field" style="margin-top:14px"><span><?php echo esc_html( tropa__( 'Почта' ) ); ?></span><input type="email" name="email" maxlength="100" autocomplete="email"></label>
						<label class="field" style="margin-top:14px"><span><?php echo esc_html( tropa__( 'Пожелания' ) ); ?></span><textarea name="comment" maxlength="2000" placeholder="<?php echo esc_attr( tropa__( 'Например: корпоративный выезд, нужен фотограф и баня каждый вечер' ) ); ?>"></textarea></label>
						<label class="consent" style="margin-top:14px"><input type="checkbox" name="consent_pd" value="1" required data-error="<?php echo esc_attr( tropa__( 'Без согласия мы не можем принять заявку' ) ); ?>"><span><?php echo tropa_consent_label_html(); // Экранировано внутри. ?></span></label>
					</div>

					<div class="wizard__nav">
						<button class="btn" type="button" data-wizard="prev">← <?php echo esc_html( tropa__( 'Назад' ) ); ?></button>
						<button class="btn btn--accent" type="button" data-wizard="next"><?php echo esc_html( tropa__( 'Далее' ) ); ?> →</button>
						<button class="btn btn--accent" type="submit" data-wizard="submit"><?php echo esc_html( tropa__( 'Отправить заявку' ) ); ?></button>
					</div>
				</form>
				<aside class="box summary"><h3><?php echo esc_html( tropa__( 'Ваш тур' ) ); ?></h3><div data-render="summary"></div></aside>
			</div>
		</div>
		<script type="application/json" id="tropa-wizard-config"><?php echo wp_json_encode( tropa_wizard_config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
		<?php
		return ob_get_clean();
	}
);

/* ---------- Обработка ---------- */
add_action( 'admin_post_nopriv_tropa_wizard', 'tropa_wizard_handle' );
add_action( 'admin_post_tropa_wizard', 'tropa_wizard_handle' );

function tropa_wizard_handle() {
	$err = tropa_form_protection_check();
	$name  = mb_substr( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ), 0, 100 );
	$phone = mb_substr( sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ), 0, 30 );
	$email = mb_substr( sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ), 0, 100 );
	$from  = sanitize_text_field( wp_unslash( $_POST['date_from'] ?? '' ) );
	$to    = sanitize_text_field( wp_unslash( $_POST['date_to'] ?? '' ) );
	$region = sanitize_key( wp_unslash( $_POST['region'] ?? '' ) );
	$hub    = sanitize_key( wp_unslash( $_POST['hub'] ?? '' ) );
	if ( ! $err ) {
		if ( '' === $name ) {
			$err = 'name';
		} elseif ( strlen( preg_replace( '/\D+/', '', $phone ) ) < 10 ) {
			$err = 'phone';
		} elseif ( '' !== $email && ! is_email( $email ) ) {
			$err = 'email';
		} elseif ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ) {
			$err = 'date';
		} elseif ( empty( $_POST['consent_pd'] ) ) {
			$err = 'consent';
		} elseif ( ! isset( tropa_wizard_regions()[ $region ] ) ) {
			$err = 'region';
		}
	}
	if ( $err ) {
		tropa_form_redirect( array( 'form_error' => $err ), 'wizard' );
	}
	$to = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) ? $to : '';
	$hubs_of = tropa_wizard_hubs()[ $region ] ?? array();
	if ( ! isset( $hubs_of[ $hub ] ) ) {
		$hub = '';
	}

	$adults   = max( 1, min( 50, absint( $_POST['adults'] ?? 1 ) ) );
	$children = min( 20, absint( $_POST['children'] ?? 0 ) );
	$people   = $adults + $children;
	$cfg      = tropa_wizard_config();
	$pid      = absint( $_POST['package_id'] ?? 0 );
	$package  = null;
	foreach ( $cfg['packages'] as $p ) {
		if ( (int) $p['id'] === $pid && ( $p['region'] ?? '' ) === $region ) {
			$package = $p;
			break;
		}
	}
	if ( $to && strcmp( $to, $from ) < 0 ) {
		tropa_form_redirect( array( 'form_error' => 'span' ), 'wizard' );
	}
	if ( $package && (int) $package['days'] > 0 && ( '' === $to || tropa_wizard_span_days( $from, $to ) < (int) $package['days'] ) ) {
		tropa_form_redirect( array( 'form_error' => 'span' ), 'wizard' );
	}

	$lines = array();
	$total = 0;
	if ( $package ) {
		$days   = max( 1, $package['days'] );
		$nights = max( 0, $days - 1 );
		if ( $package['base_price'] ) {
			$c       = $package['base_price'] * $people;
			$lines[] = array( $package['title'] . ' × ' . $people, $c );
			$total  += $c;
		}
		$chosen = (array) wp_unslash( $_POST['upgrades'] ?? array() );
		foreach ( $package['upgrades'] as $u ) {
			$idx = isset( $chosen[ $u['key'] ] ) ? absint( $chosen[ $u['key'] ] ) : 0;
			$opt = $u['options'][ $idx ] ?? $u['options'][0];
			$q   = in_array( $u['unit'], array( 'person_night', 'room_night' ), true ) ? $nights : $days;
			$c   = tropa_wizard_cost( $opt['price'], $u['unit'], $people, $q );
			$lines[] = array( $u['title'] . ': ' . $opt['label'], $c );
			$total  += $c;
		}
	}
	$picked  = array_map( 'absint', (array) wp_unslash( $_POST['services'] ?? array() ) );
	$qtys    = (array) wp_unslash( $_POST['qty'] ?? array() );
	$allowed = $package ? $package['services'] : null;
	$ascent  = $package && ! empty( $package['ascent'] );
	foreach ( $cfg['services'] as $s ) {
		if ( ! in_array( (int) $s['id'], $picked, true ) ) {
			continue;
		}
		if ( ! tropa_wizard_service_matches( $s, $region, $hub, $allowed, null, $ascent ) ) {
			continue;
		}
		$q   = isset( $qtys[ $s['id'] ] ) ? min( 60, max( 1, absint( $qtys[ $s['id'] ] ) ) ) : 1;
		$c   = tropa_wizard_cost( $s['price'], $s['unit'], $people, $q );
		$lines[] = array( $s['title'] . ( $q > 1 ? ' × ' . $q : '' ), $c );
		$total  += $c;
	}

	$formats = tropa_wizard_request_formats();
	$req_fmt = sanitize_key( wp_unslash( $_POST['request_format'] ?? 'private' ) );
	if ( ! isset( $formats[ $req_fmt ] ) ) {
		$req_fmt = 'private';
	}
	$title_goal = $package ? $package['title'] : 'Свой маршрут';
	$id = wp_insert_post( array( 'post_type' => 'tropa_custom', 'post_status' => 'publish', 'post_title' => 'Запрос — ' . $name ), true );
	if ( is_wp_error( $id ) ) {
		tropa_form_redirect( array( 'form_error' => 'save' ), 'wizard' );
	}
	wp_update_post( array( 'ID' => $id, 'post_title' => 'Запрос №' . $id . ' — ' . $name . ' · ' . $title_goal ) );
	$meta = array(
		'name'           => $name,
		'phone'          => $phone,
		'email'          => $email,
		'people'         => $people,
		'adults'         => $adults,
		'children'       => $children,
		'request_format' => $req_fmt,
		'comment'        => mb_substr( sanitize_textarea_field( wp_unslash( $_POST['comment'] ?? '' ) ), 0, 2000 ),
		'level'          => mb_substr( sanitize_text_field( wp_unslash( $_POST['level'] ?? '' ) ), 0, 100 ),
		'date_from'      => $from,
		'date_to'        => $to,
		'flexible'       => empty( $_POST['dates_flexible'] ) ? 0 : 1,
		'package'        => $title_goal,
		'package_id'     => $package ? (int) $package['id'] : 0,
		'region'         => $region,
		'hub'            => $hub,
		'lines'          => $lines,
		'estimate'       => $total,
		'status'         => 'new',
		'consent'        => tropa_consent_record(),
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, 'tropa_' . $k, $v );
	}

	tropa_notify_staff(
		'Индивидуальный тур: запрос №' . $id,
		array(
			'Формат'     => $formats[ $req_fmt ],
			'Территория' => tropa_wizard_region_label( $region ),
			'Прибытие'   => $hub ? tropa_wizard_hub_label( $region, $hub ) : '—',
			'Цель'       => $meta['package'],
			'Даты'       => $from . ( $to ? ' — ' . $to : '' ) . ( $meta['flexible'] ? ' (гибкие)' : '' ),
			'Участники'  => $adults . ' взр.' . ( $children ? ', ' . $children . ' дет.' : '' ),
			'Оценка'     => $total ? tropa_money( $total ) : 'по запросу',
			'Имя'        => $name,
			'Телефон'    => $phone,
			'Почта'      => $email,
		),
		admin_url( 'post.php?post=' . $id . '&action=edit' )
	);
	tropa_form_redirect( array( 'sent' => 'custom' ), 'wizard' );
}

/* ---------- Запрос в админке ---------- */
function tropa_wizard_request_box( $post ) {
	wp_nonce_field( 'tropa_custom_save', 'tropa_custom_nonce' );
	$m      = fn( $k ) => get_post_meta( $post->ID, 'tropa_' . $k, true );
	$status = $m( 'status' ) ? $m( 'status' ) : 'new';
	$region = (string) $m( 'region' );
	$hub    = (string) $m( 'hub' );
	?>
	<table class="form-table">
		<tr><th>Статус</th><td><select name="tc_status"><?php foreach ( tropa_custom_request_statuses() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $status, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></td></tr>
		<tr><th>Формат</th><td><?php echo esc_html( tropa_wizard_request_formats()[ $m( 'request_format' ) ? $m( 'request_format' ) : 'private' ] ?? 'Частная группа (семья / друзья)' ); ?></td></tr>
		<tr><th>Территория</th><td><strong><?php echo esc_html( $region ? tropa_wizard_region_label( $region ) : '—' ); ?></strong></td></tr>
		<tr><th>Точка въезда</th><td><?php echo esc_html( ( $region && $hub ) ? tropa_wizard_hub_label( $region, $hub ) : '—' ); ?></td></tr>
		<tr><th>Цель</th><td><strong><?php echo esc_html( $m( 'package' ) ); ?></strong><?php if ( $m( 'package_id' ) ) : ?> <span class="description">(ID <?php echo (int) $m( 'package_id' ); ?>)</span><?php endif; ?></td></tr>
		<tr><th>Даты</th><td><?php echo esc_html( $m( 'date_from' ) . ( $m( 'date_to' ) ? ' — ' . $m( 'date_to' ) : '' ) . ( $m( 'flexible' ) ? ' (гибкие ±3 дня)' : '' ) ); ?></td></tr>
		<tr><th>Группа</th><td><?php echo esc_html( (int) $m( 'adults' ) . ' взр., ' . (int) $m( 'children' ) . ' дет. · ' . $m( 'level' ) ); ?></td></tr>
		<tr><th>Клиент</th><td><?php echo esc_html( $m( 'name' ) ); ?><br>
			<?php if ( $m( 'phone' ) ) : ?><a href="<?php echo esc_attr( tropa_phone_href( $m( 'phone' ) ) ); ?>"><?php echo esc_html( $m( 'phone' ) ); ?></a><br><?php endif; ?>
			<?php echo esc_html( $m( 'email' ) ); ?></td></tr>
		<?php
		$consent = $m( 'consent' );
		if ( is_array( $consent ) && ! empty( $consent['lang'] ) && 'ru' !== $consent['lang'] ) :
			$lang_label = function_exists( 'tropa_language_label' ) ? tropa_language_label( $consent['lang'] ) : strtoupper( $consent['lang'] );
			?>
		<tr><th>Язык клиента</th><td><strong><?php echo esc_html( $lang_label ); ?></strong></td></tr>
		<?php endif; ?>
		<tr><th>Пожелания</th><td><?php echo nl2br( esc_html( $m( 'comment' ) ) ); ?></td></tr>
		<tr><th>Выбранные услуги</th><td>
			<?php $lines = $m( 'lines' ); ?>
			<?php if ( is_array( $lines ) && $lines ) : ?>
				<table class="widefat striped" style="max-width:640px"><tbody>
					<?php foreach ( $lines as $l ) : ?><tr><td><?php echo esc_html( $l[0] ); ?></td><td style="text-align:right"><?php echo esc_html( tropa_money( $l[1] ) ); ?></td></tr><?php endforeach; ?>
					<tr><th>Ориентировочно</th><th style="text-align:right"><?php echo esc_html( tropa_money( $m( 'estimate' ) ) ); ?></th></tr>
				</tbody></table>
				<p class="description">Расчёт сделан автоматически по ценам на момент заявки. Клиенту обещано подтверждение точной цены менеджером.</p>
			<?php else : ?>—<?php endif; ?>
		</td></tr>
		<tr><th>Заметки менеджера</th><td><textarea class="large-text" rows="4" name="tc_note"><?php echo esc_textarea( $m( 'manager_note' ) ); ?></textarea></td></tr>
	</table>
	<?php
}

add_action(
	'save_post_tropa_custom',
	function ( $id ) {
		if ( ! isset( $_POST['tropa_custom_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tropa_custom_nonce'] ), 'tropa_custom_save' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$s = sanitize_key( wp_unslash( $_POST['tc_status'] ?? 'new' ) );
		if ( isset( tropa_custom_request_statuses()[ $s ] ) ) {
			update_post_meta( $id, 'tropa_status', $s );
		}
		update_post_meta( $id, 'tropa_manager_note', sanitize_textarea_field( wp_unslash( $_POST['tc_note'] ?? '' ) ) );
	}
);

add_filter(
	'manage_tropa_custom_posts_columns',
	fn( $c ) => array( 'cb' => $c['cb'], 'title' => 'Запрос', 'tc_region' => 'Территория', 'tc_status' => 'Статус', 'tc_dates' => 'Даты', 'tc_estimate' => 'Оценка', 'date' => 'Получен' )
);
add_action(
	'manage_tropa_custom_posts_custom_column',
	function ( $col, $id ) {
		if ( 'tc_status' === $col ) {
			echo esc_html( tropa_custom_request_statuses()[ get_post_meta( $id, 'tropa_status', true ) ] ?? '' );
		} elseif ( 'tc_region' === $col ) {
			$r = (string) get_post_meta( $id, 'tropa_region', true );
			echo esc_html( $r ? tropa_wizard_region_label( $r ) : '—' );
		} elseif ( 'tc_dates' === $col ) {
			echo esc_html( get_post_meta( $id, 'tropa_date_from', true ) );
		} elseif ( 'tc_estimate' === $col ) {
			echo esc_html( tropa_money( get_post_meta( $id, 'tropa_estimate', true ) ) );
		}
	},
	10,
	2
);
