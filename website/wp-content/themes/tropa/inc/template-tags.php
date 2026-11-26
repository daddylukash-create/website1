<?php
/**
 * Вспомогательные функции темы. Тема не ломается, если плагин «Тропа — основа сайта» выключен.
 */
defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'tropa__' ) ) {
	function tropa__( $s ) {
		return $s;
	}
}
if ( ! function_exists( 'tropa__f' ) ) {
	function tropa__f( $s, ...$a ) {
		return vsprintf( $s, $a );
	}
}
if ( ! function_exists( 'tropa_lang_url' ) ) {
	function tropa_lang_url( $url, $lang = null ) {
		return $url;
	}
}

if ( ! function_exists( 'tropa_phone_href' ) ) {
	function tropa_phone_href( $phone ) {
		$digits = preg_replace( '/\D+/', '', (string) $phone );
		return $digits ? 'tel:+' . $digits : '';
	}
}
if ( ! function_exists( 'tropa_money' ) ) {
	function tropa_money( $amount ) {
		return number_format( (float) $amount, 0, ',', ' ' ) . ' ₽';
	}
}

function tropa_theme_opt( $key, $default = '' ) {
	return function_exists( 'tropa_opt' ) ? tropa_opt( $key, $default ) : $default;
}

/** Склонение, если дополнение «основа» включено. Иначе — короткое запасное слово. */
function tropa_theme_plural( $n, $one, $few, $many ) {
	return function_exists( 'tropa_plural' ) ? tropa_plural( $n, $one, $few, $many ) : $one;
}

function tropa_core_active() {
	return function_exists( 'tropa_query_departures' );
}

function tropa_has_hero() {
	return is_front_page() || is_singular( 'tropa_tour' ) || is_tax( 'tropa_region' );
}

/** Встроенная иллюстрация по слагу направления. */
function tropa_theme_illustration( $slug = '' ) {
	$map = array(
		'podmoskovye' => 'baikal',
		'kmv'         => 'elbrus',
		'elbrus'      => 'elbrus',
		'kamchatka'   => 'kamchatka',
		'baikal'      => 'baikal',
		'altai'       => 'altai',
		'kavkaz'      => 'caucasus',
		'dagestan'    => 'caucasus',
		'osetiya'     => 'caucasus',
		'kbr'         => 'caucasus',
		'krym'        => 'crimea',
	);
	$file = $map[ $slug ] ?? 'hero';
	return get_template_directory_uri() . '/assets/img/' . $file . '.svg';
}

/** Картинка тура: миниатюра или картинка его направления. */
function tropa_tour_image_url( $post_id, $size = 'tropa-card' ) {
	if ( has_post_thumbnail( $post_id ) ) {
		return (string) get_the_post_thumbnail_url( $post_id, $size );
	}
	$terms = get_the_terms( $post_id, 'tropa_region' );
	if ( $terms && ! is_wp_error( $terms ) && function_exists( 'tropa_region_image_url' ) ) {
		$url = tropa_region_image_url( $terms[0] );
		if ( $url ) {
			return $url;
		}
	}
	return tropa_theme_illustration();
}

function tropa_icon( $name ) {
	$icons = array(
		'logo'   => '<svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" aria-hidden="true"><path d="M3 34 15 12l7 12 5-7 10 17Z"/><path d="M15 12l3 6-3-1-3 1Z" fill="currentColor"/></svg>',
		'moon'   => '<svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/></svg>',
		'sun'    => '<svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>',
		'menu'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>',
		'shield' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.4 8.3 8 9 4.6-.7 8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>',
		'group'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M14 20c0-2.5 1.5-4.5 3.5-4.5S21 17.5 21 20"/></svg>',
		'wallet' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16v12H4z"/><path d="M8 7V5h8v2M4 12h16"/></svg>',
		'home'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 18h18M5 18V9l7-5 7 5v9"/><path d="M10 18v-5h4v5"/></svg>',
		'tg'     => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.9 4.3 18.6 20c-.2 1.1-.9 1.4-1.8.9l-5-3.7-2.4 2.3c-.3.3-.5.5-1 .5l.3-5.1 9.3-8.4c.4-.4-.1-.6-.6-.2L5.9 13.6l-5-1.6c-1.1-.3-1.1-1.1.2-1.6L20.5 3c.9-.3 1.7.2 1.4 1.3Z"/></svg>',
		'wa'     => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .5l-.3.5-.4.5c-.1.1-.3.3-.1.6.2.3.8 1.3 1.6 2.1 1.1 1 2 1.3 2.3 1.4.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.7-.1l2 1c.3.1.5.2.5.3.1.2.1.7-.1 1.4Z"/></svg>',
		'max'    => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C6.5 2 2 6.2 2 11.5c0 2.6 1.1 5 3 6.7V22l3.6-2c1.1.3 2.2.5 3.4.5 5.5 0 10-4.2 10-9.5S17.5 2 12 2Zm-4 12V9h1.6l2.4 3 2.4-3H16v5h-1.6v-2.8L12 14l-2.4-2.8V14Z"/></svg>',
	);
	return $icons[ $name ] ?? '';
}

function tropa_brand() {
	return array(
		'name'    => tropa_theme_opt( 'brand_name', get_bloginfo( 'name' ) ),
		'tagline' => tropa_theme_opt( 'brand_tagline', get_bloginfo( 'description' ) ),
	);
}

function tropa_logo() {
	$b = tropa_brand();
	if ( has_custom_logo() ) {
		the_custom_logo();
		return;
	}
	printf(
		'<a class="logo" href="%s" aria-label="%s">%s<span>%s<small>%s</small></span></a>',
		esc_url( tropa_lang_url( home_url( '/' ) ) ),
		esc_attr( $b['name'] . ' — ' . tropa__( 'на главную' ) ),
		tropa_icon( 'logo' ), // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG.
		esc_html( $b['name'] ),
		esc_html( $b['tagline'] )
	);
}

/** Мессенджеры из настроек: [ класс, подпись, ссылка ]. */
function tropa_messengers() {
	$out = array();
	if ( tropa_theme_opt( 'telegram' ) ) {
		$out[] = array( 'tg', 'Telegram', tropa_theme_opt( 'telegram' ) );
	}
	if ( tropa_theme_opt( 'whatsapp' ) ) {
		$out[] = array( 'wa', 'WhatsApp', 'https://wa.me/' . preg_replace( '/\D+/', '', tropa_theme_opt( 'whatsapp' ) ) );
	}
	if ( tropa_theme_opt( 'max' ) ) {
		$out[] = array( 'mx', 'MAX', tropa_theme_opt( 'max' ) );
	}
	return $out;
}

function tropa_wizard_url() {
	$id = (int) tropa_theme_opt( 'wizard_page' );
	return ( $id && shortcode_exists( 'tropa_wizard' ) ) ? get_permalink( $id ) : '';
}

function tropa_news_url() {
	$id = (int) get_option( 'page_for_posts' );
	return $id ? get_permalink( $id ) : '';
}

function tropa_contacts_url() {
	$id = (int) tropa_theme_opt( 'contacts_page' );
	return $id ? get_permalink( $id ) : tropa_lang_url( home_url( '/#request' ) );
}

function tropa_schedule_url() {
	$id = (int) tropa_theme_opt( 'schedule_page' );
	return $id ? get_permalink( $id ) : get_post_type_archive_link( 'tropa_tour' );
}

/** Простая шапка внутренней страницы. */
function tropa_page_head( $title, $lead = '', $eyebrow = '' ) {
	echo '<header class="section" style="padding-bottom:24px"><div class="container">';
	if ( $eyebrow ) {
		echo '<span class="eyebrow">' . esc_html( $eyebrow ) . '</span>';
	}
	echo '<h1>' . esc_html( $title ) . '</h1>';
	if ( $lead ) {
		echo '<div class="lead">' . wp_kses_post( $lead ) . '</div>';
	}
	echo '</div></header>';
}

/** Ближайшие выезды тура. */
function tropa_tour_departures( $tour_id ) {
	return tropa_core_active() ? tropa_query_departures( array( 'tour_id' => $tour_id ) ) : array();
}

/** Гиды тура — по ближайшим выездам (включая второго гида) или по умолчанию из карточки тура. */
function tropa_tour_guides( $tour_id ) {
	$guides = array();
	foreach ( tropa_tour_departures( $tour_id ) as $dep ) {
		$d = tropa_departure_data( $dep );
		foreach ( $d['guides'] ?? array() as $g ) {
			$guides[ $g->ID ] = $g;
		}
		if ( ! empty( $d['assistant'] ) && $d['assistant'] instanceof WP_Post ) {
			$guides[ $d['assistant']->ID ] = $d['assistant'];
		}
	}
	if ( ! $guides ) {
		foreach ( array_map( 'intval', (array) get_post_meta( $tour_id, 'tropa_guide_id' ) ) as $gid ) {
			$g = get_post( $gid );
			if ( $g && 'publish' === $g->post_status ) {
				$guides[ $g->ID ] = $g;
			}
		}
	}
	return array_values( $guides );
}

/** Инициалы для гида без фото. */
function tropa_initials( $name ) {
	$parts = preg_split( '/\s+/u', trim( $name ) );
	$out   = '';
	foreach ( array_slice( $parts, 0, 2 ) as $p ) {
		$out .= mb_strtoupper( mb_substr( $p, 0, 1 ) );
	}
	return $out;
}

function tropa_guide_photo( $guide, $class = 'guide-card__photo' ) {
	echo '<div class="' . esc_attr( $class ) . '">';
	if ( has_post_thumbnail( $guide ) ) {
		echo get_the_post_thumbnail( $guide, 'tropa-card', array( 'alt' => esc_attr( get_the_title( $guide ) ), 'loading' => 'lazy' ) );
	} else {
		echo esc_html( tropa_initials( get_the_title( $guide ) ) );
	}
	echo '</div>';
}

/** Блок «Заявка и контакты» (главная, расписание, контакты). */
function tropa_request_section( $args = array() ) {
	get_template_part( 'template-parts/request-section', null, $args );
}

/** Кнопки под новостью: запись на связанный тур или общее расписание. */
function tropa_news_actions( $post_id = 0 ) {
	$post_id = $post_id ? (int) $post_id : get_the_ID();
	$rel     = function_exists( 'tropa_news_related' ) ? tropa_news_related( $post_id ) : null;
	echo '<p class="article__actions">';
	if ( $rel && $rel['primary_url'] ) {
		printf(
			'<a class="btn btn--accent" href="%s">%s</a>',
			esc_url( $rel['primary_url'] ),
			esc_html( $rel['primary_label'] )
		);
		if ( $rel['tour_url'] && $rel['primary_url'] !== $rel['tour_url'] && $rel['primary_url'] !== ( $rel['tour_url'] . '#book' ) ) {
			printf(
				' <a class="btn" href="%s">%s</a>',
				esc_url( $rel['tour_url'] ),
				esc_html( tropa__( 'О туре' ) )
			);
		}
		printf(
			' <a class="btn" href="%s">%s</a>',
			esc_url( tropa_schedule_url() ),
			esc_html( tropa__( 'Всё расписание' ) )
		);
	} else {
		printf(
			'<a class="btn btn--accent" href="%s">%s</a>',
			esc_url( tropa_schedule_url() ),
			esc_html( tropa__( 'Смотреть расписание' ) )
		);
	}
	echo '</p>';
}

/**
 * Пункты «включено» и «можно добавить».
 * Строка без черты — просто текст. «Название | пояснение» раскрывается по нажатию.
 * Для дополнений третья часть — цена текстом, это не кнопка покупки.
 */
function tropa_theme_service_list( $text, $list_class, $with_price = false ) {
	if ( ! function_exists( 'tropa_lines' ) ) {
		return;
	}
	$rows = array();
	foreach ( tropa_lines( $text ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, $with_price ? 3 : 2 ) );
		if ( '' === $parts[0] ) {
			continue;
		}
		$rows[] = array(
			'title' => $parts[0],
			'note'  => $parts[1] ?? '',
			'price' => $with_price ? ( $parts[2] ?? '' ) : '',
		);
	}
	if ( ! $rows ) {
		return;
	}
	echo '<ul class="' . esc_attr( $list_class ) . '">';
	foreach ( $rows as $row ) {
		echo '<li>';
		if ( $row['note'] ) {
			echo '<details class="service-note"><summary>' . esc_html( $row['title'] );
			if ( $row['price'] ) {
				echo ' <span class="service-note__price">' . esc_html( $row['price'] ) . '</span>';
			}
			echo ' <span class="service-note__more">' . esc_html( tropa__( 'что это' ) ) . '</span></summary>';
			echo '<p class="service-note__text">' . esc_html( $row['note'] ) . '</p></details>';
		} else {
			echo esc_html( $row['title'] );
			if ( $row['price'] ) {
				echo ' <span class="service-note__price">' . esc_html( $row['price'] ) . '</span>';
			}
		}
		echo '</li>';
	}
	echo '</ul>';
}
