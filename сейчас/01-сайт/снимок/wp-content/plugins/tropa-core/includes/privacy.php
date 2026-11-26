<?php
/**
 * Персональные данные (152-ФЗ):
 * - плашка cookie, аналитика грузится только после согласия;
 * - автоматическое обезличивание заявок по истечении срока хранения;
 * - выгрузка и удаление данных человека через «Инструменты → Экспорт/Удаление персональных данных».
 */
defined( 'ABSPATH' ) || exit;

/* ---------- Плашка cookie и аналитика ---------- */
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_script( 'tropa-consent', TROPA_CORE_URL . 'assets/consent.js', array(), TROPA_CORE_VERSION, array( 'strategy' => 'defer' ) );
		$cfg = array(
			'version'   => (string) tropa_opt( 'consent_version' ),
			'metrika'   => preg_replace( '/\D+/', '', (string) tropa_opt( 'metrika_id' ) ),
			'webvisor'  => (bool) tropa_opt( 'metrika_webvisor' ),
			'ga'        => sanitize_text_field( (string) tropa_opt( 'ga_id' ) ),
			'gaEnabled' => (bool) tropa_opt( 'ga_enabled' ),
			'vk'        => preg_replace( '/\D+/', '', (string) tropa_opt( 'vk_pixel_id' ) ),
		);
		wp_add_inline_script( 'tropa-consent', 'window.tropaConsent = ' . wp_json_encode( $cfg ) . ';', 'before' );
	}
);

add_action( 'wp_footer', 'tropa_render_cookie_banner', 50 );

function tropa_render_cookie_banner() {
	if ( ! tropa_opt( 'cookie_banner' ) ) {
		return;
	}
	$has_analytics = tropa_opt( 'metrika_id' ) || ( tropa_opt( 'ga_enabled' ) && tropa_opt( 'ga_id' ) );
	$has_marketing = (bool) tropa_opt( 'vk_pixel_id' );
	$cookie_url    = tropa_page_url( 'cookie_page' );
	$services      = array();
	if ( tropa_opt( 'metrika_id' ) ) {
		$services[] = tropa__( 'Яндекс.Метрика' );
	}
	if ( tropa_opt( 'ga_enabled' ) && tropa_opt( 'ga_id' ) ) {
		$services[] = 'Google Analytics';
	}
	?>
	<div class="cookie-banner" role="dialog" aria-label="<?php echo esc_attr( tropa__( 'Использование cookie' ) ); ?>" hidden>
		<p>
			<?php
			echo $services
				? esc_html( tropa__f( 'Мы используем файлы cookie и сервисы аналитики (%s), чтобы сайт работал лучше.', implode( ', ', $services ) ) )
				: esc_html( tropa__( 'Мы используем файлы cookie, чтобы сайт работал лучше.' ) );
			?>
			<?php if ( $cookie_url ) : ?><?php echo esc_html( tropa__( 'Подробнее — в' ) ); ?> <a href="<?php echo esc_url( $cookie_url ); ?>"><?php echo esc_html( tropa__( 'политике cookie' ) ); ?></a>.<?php endif; ?>
		</p>
		<ul class="cookie-banner__prefs">
			<li><label><input type="checkbox" checked disabled> <?php echo esc_html( tropa__( 'Необходимые — без них сайт не работает' ) ); ?></label></li>
			<?php if ( $has_analytics ) : ?><li><label><input type="checkbox" name="c_analytics"> <?php echo esc_html( tropa__( 'Аналитика — статистика посещений' ) ); ?></label></li><?php endif; ?>
			<?php if ( $has_marketing ) : ?><li><label><input type="checkbox" name="c_marketing"> <?php echo esc_html( tropa__( 'Реклама — показ рекламы тем, кто уже был на сайте' ) ); ?></label></li><?php endif; ?>
		</ul>
		<div class="cookie-banner__actions">
			<button class="btn btn--accent btn--sm" type="button" data-consent="all"><?php echo esc_html( tropa__( 'Принять все' ) ); ?></button>
			<button class="btn btn--sm" type="button" data-consent="necessary"><?php echo esc_html( tropa__( 'Только необходимые' ) ); ?></button>
			<?php if ( $has_analytics || $has_marketing ) : ?>
				<button class="btn btn--sm" type="button" data-consent="prefs"><?php echo esc_html( tropa__( 'Настроить' ) ); ?></button>
				<button class="btn btn--sm" type="button" data-consent="save"><?php echo esc_html( tropa__( 'Сохранить' ) ); ?></button>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/* ---------- Срок хранения ---------- */
add_action( 'tropa_daily', 'tropa_run_retention' );

function tropa_run_retention() {
	$days = (int) tropa_opt( 'retention_days' );
	if ( $days < 30 ) {
		return;
	}
	$before = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
	$ids    = get_posts(
		array(
			'post_type'      => 'tropa_lead',
			'post_status'    => 'any',
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'date_query'     => array( array( 'before' => $before, 'column' => 'post_date_gmt' ) ),
			'meta_query'     => array( array( 'key' => 'tropa_anonymized', 'compare' => 'NOT EXISTS' ) ),
		)
	);
	foreach ( $ids as $id ) {
		tropa_anonymize_record( $id, 'Заявка №' . $id );
	}
	do_action( 'tropa_retention_run', $before );
}

/** Стирает контакты, оставляет статистику (тур, число людей, статус, суммы). */
function tropa_anonymize_record( $post_id, $title ) {
	foreach ( array( 'tropa_name', 'tropa_phone', 'tropa_email', 'tropa_comment', 'tropa_source', 'tropa_manager_note' ) as $key ) {
		delete_post_meta( $post_id, $key );
	}
	$consent = get_post_meta( $post_id, 'tropa_consent', true );
	if ( is_array( $consent ) ) {
		unset( $consent['ip'], $consent['ua'] );
		update_post_meta( $post_id, 'tropa_consent', $consent );
	}
	update_post_meta( $post_id, 'tropa_anonymized', current_time( 'mysql' ) );
	wp_update_post( array( 'ID' => $post_id, 'post_title' => $title . ' (данные удалены)' ) );
}

/* ---------- Экспорт и удаление по запросу человека ---------- */
function tropa_records_by_email( $email, $post_types ) {
	if ( ! is_email( $email ) ) {
		return array();
	}
	return get_posts(
		array(
			'post_type'      => $post_types,
			'post_status'    => 'any',
			'posts_per_page' => 100,
			'meta_query'     => array( array( 'key' => 'tropa_email', 'value' => $email ) ),
		)
	);
}

function tropa_privacy_post_types() {
	return apply_filters( 'tropa_privacy_post_types', array( 'tropa_lead' ) );
}

add_filter(
	'wp_privacy_personal_data_exporters',
	function ( $exporters ) {
		$exporters['tropa'] = array(
			'exporter_friendly_name' => 'Заявки и бронирования',
			'callback'               => function ( $email ) {
				$items = array();
				foreach ( tropa_records_by_email( $email, tropa_privacy_post_types() ) as $p ) {
					$data = array();
					foreach ( array( 'tropa_name' => 'Имя', 'tropa_phone' => 'Телефон', 'tropa_email' => 'Почта', 'tropa_people' => 'Человек', 'tropa_comment' => 'Комментарий' ) as $k => $label ) {
						$v = get_post_meta( $p->ID, $k, true );
						if ( '' !== (string) $v ) {
							$data[] = array( 'name' => $label, 'value' => (string) $v );
						}
					}
					$consent = get_post_meta( $p->ID, 'tropa_consent', true );
					if ( is_array( $consent ) && ! empty( $consent['at'] ) ) {
						$data[] = array( 'name' => 'Согласие на обработку ПДн', 'value' => $consent['at'] . ', версия ' . ( $consent['version'] ?? '' ) );
					}
					$data[] = array( 'name' => 'Дата', 'value' => $p->post_date );
					$items[] = array(
						'group_id'    => 'tropa',
						'group_label' => 'Заявки и бронирования',
						'item_id'     => 'tropa-' . $p->ID,
						'data'        => $data,
					);
				}
				return array( 'data' => $items, 'done' => true );
			},
		);
		return $exporters;
	}
);

add_filter(
	'wp_privacy_personal_data_erasers',
	function ( $erasers ) {
		$erasers['tropa'] = array(
			'eraser_friendly_name' => 'Заявки и бронирования',
			'callback'             => function ( $email ) {
				$removed = false;
				foreach ( tropa_records_by_email( $email, tropa_privacy_post_types() ) as $p ) {
					tropa_anonymize_record( $p->ID, get_post_type_object( $p->post_type )->labels->singular_name . ' №' . $p->ID );
					$removed = true;
				}
				return array(
					'items_removed'  => $removed,
					'items_retained' => false,
					'messages'       => array(),
					'done'           => true,
				);
			},
		);
		return $erasers;
	}
);
