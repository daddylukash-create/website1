<?php
/**
 * Языки сайта: русский (основной) + переводы.
 *
 * Как устроено (подробно — docs/07-Языки.md):
 * - язык в адресе: ?lang=en; без параметра — русский;
 * - выбор запоминается в cookie tropa_lang (1 год);
 * - при первом визите язык берётся из настроек браузера (Accept-Language);
 * - подписи интерфейса: tropa__( 'Русский текст' ) → словарь languages/{код}.php;
 * - содержимое (туры, новости, гиды, страницы, направления): поля «Перевод» в редакторе;
 *   если перевода нет — показывается русский текст.
 * Новый язык: добавить в tropa_all_languages() (или фильтр), положить словарь
 * languages/{код}.php и включить в «Тропа → Настройки → Языки».
 */
defined( 'ABSPATH' ) || exit;

/** Все языки, которые можно включить. Порядок = порядок в списке на сайте. */
function tropa_all_languages() {
	return apply_filters(
		'tropa_all_languages',
		array(
			'ru' => array( 'name' => 'Русский', 'locale' => 'ru_RU', 'short' => 'RU' ),
			'en' => array( 'name' => 'English', 'locale' => 'en_US', 'short' => 'EN' ),
			'de' => array( 'name' => 'Deutsch', 'locale' => 'de_DE', 'short' => 'DE' ),
			'fr' => array( 'name' => 'Français', 'locale' => 'fr_FR', 'short' => 'FR' ),
			'es' => array( 'name' => 'Español', 'locale' => 'es_ES', 'short' => 'ES' ),
			'it' => array( 'name' => 'Italiano', 'locale' => 'it_IT', 'short' => 'IT' ),
			'tr' => array( 'name' => 'Türkçe', 'locale' => 'tr_TR', 'short' => 'TR' ),
			'zh' => array( 'name' => '中文', 'locale' => 'zh_CN', 'short' => 'ZH' ),
			'ka' => array( 'name' => 'ქართული', 'locale' => 'ka_GE', 'short' => 'KA' ),
			'ky' => array( 'name' => 'Кыргызча', 'locale' => 'ky_KY', 'short' => 'KY' ),
		)
	);
}

function tropa_default_language() {
	return 'ru';
}

/** Включённые языки (основной всегда первый). */
function tropa_languages() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$all = tropa_all_languages();
	$on  = get_option( 'tropa_settings', array() );
	$on  = is_array( $on ) && isset( $on['languages'] ) && is_array( $on['languages'] ) ? $on['languages'] : array( 'ru', 'en' );
	$on[] = tropa_default_language();
	$cache = array();
	foreach ( $all as $code => $lang ) {
		if ( in_array( $code, $on, true ) ) {
			$cache[ $code ] = $lang;
		}
	}
	return $cache;
}

function tropa_is_multilingual() {
	return count( tropa_languages() ) > 1;
}

/** Временная подмена языка (например, чтобы письмо менеджеру было на русском). */
function tropa_lang_override( $lang = null ) {
	static $override = null;
	if ( func_num_args() ) {
		$override = $lang;
	}
	return $override;
}

/** Текущий язык посетителя. */
function tropa_lang() {
	$o = tropa_lang_override();
	if ( $o ) {
		return $o;
	}
	static $lang = null;
	if ( null !== $lang ) {
		return $lang;
	}
	$langs = tropa_languages();
	$lang  = tropa_default_language();
	$ctx_front = ! is_admin() || wp_doing_ajax() || ( isset( $GLOBALS['pagenow'] ) && 'admin-post.php' === $GLOBALS['pagenow'] );
	if ( ! $ctx_front ) {
		return $lang;
	}
	$param  = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : '';
	$posted = isset( $_POST['tropa_lang'] ) ? sanitize_key( wp_unslash( $_POST['tropa_lang'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- только выбор языка.
	$cookie = isset( $_COOKIE['tropa_lang'] ) ? sanitize_key( wp_unslash( $_COOKIE['tropa_lang'] ) ) : '';
	if ( $posted && isset( $langs[ $posted ] ) ) {
		$lang = $posted;
	} elseif ( $param && isset( $langs[ $param ] ) ) {
		$lang = $param;
	} elseif ( $cookie && isset( $langs[ $cookie ] ) ) {
		$lang = $cookie;
	}
	return $lang;
}

/** Нужно ли переводить вывод: не основной язык и это сайт, а не админка. */
function tropa_i18n_active() {
	if ( tropa_lang_override() ) {
		return tropa_lang_override() !== tropa_default_language();
	}
	return ! is_admin() && tropa_lang() !== tropa_default_language();
}

/** Цепочка запасных языков: выбранный → английский. Русский — исходный текст. */
function tropa_lang_chain( $lang = null ) {
	$lang  = $lang ? $lang : tropa_lang();
	$chain = array( $lang );
	if ( 'en' !== $lang && 'ru' !== $lang ) {
		$chain[] = 'en';
	}
	return $chain;
}

/** Код языка из Accept-Language, если такой язык включён. */
function tropa_detect_browser_language() {
	$header = isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? (string) wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) : '';
	if ( '' === $header ) {
		return '';
	}
	$items = array();
	foreach ( explode( ',', $header ) as $i => $part ) {
		$bits = explode( ';', trim( $part ) );
		$code = strtolower( substr( trim( $bits[0] ), 0, 2 ) );
		$q    = 1.0;
		if ( isset( $bits[1] ) && preg_match( '/q=([0-9.]+)/', $bits[1], $m ) ) {
			$q = (float) $m[1];
		}
		if ( preg_match( '/^[a-z]{2}$/', $code ) ) {
			$items[] = array( $code, $q, $i );
		}
	}
	usort( $items, fn( $a, $b ) => $b[1] <=> $a[1] ?: $a[2] <=> $b[2] );
	$langs = tropa_languages();
	foreach ( $items as $it ) {
		if ( isset( $langs[ $it[0] ] ) ) {
			return $it[0];
		}
	}
	return '';
}

function tropa_is_bot() {
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '';
	return '' === $ua || (bool) preg_match( '/bot|crawl|spider|slurp|yandex|google|bing|facebookexternalhit|telegram/i', $ua );
}

function tropa_set_lang_cookie( $lang ) {
	if ( headers_sent() ) {
		return;
	}
	setcookie(
		'tropa_lang',
		$lang,
		array(
			'expires'  => time() + YEAR_IN_SECONDS,
			'path'     => COOKIEPATH ? COOKIEPATH : '/',
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => false,
			'samesite' => 'Lax',
		)
	);
	$_COOKIE['tropa_lang'] = $lang;
}

/** Адрес текущей страницы. */
function tropa_current_url() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	$home = wp_parse_url( home_url() );
	$base = ( $home['scheme'] ?? 'https' ) . '://' . ( $home['host'] ?? '' ) . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
	return esc_url_raw( $base . '/' . ltrim( $uri, '/' ) );
}

/** Ссылка на тот же адрес на нужном языке. Для основного языка параметр убирается. */
function tropa_lang_url( $url, $lang = null ) {
	$lang = $lang ? $lang : tropa_lang();
	$url  = remove_query_arg( 'lang', $url );
	if ( $lang === tropa_default_language() ) {
		return $url;
	}
	$hash = '';
	if ( false !== ( $p = strpos( $url, '#' ) ) ) {
		$hash = substr( $url, $p );
		$url  = substr( $url, 0, $p );
	}
	return add_query_arg( 'lang', $lang, $url ) . $hash;
}

/* ---------- Определение языка и переадресация ---------- */
add_action(
	'template_redirect',
	function () {
		if ( ! tropa_is_multilingual() || is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$langs  = tropa_languages();
		$param  = isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : '';
		$cookie = isset( $_COOKIE['tropa_lang'] ) ? sanitize_key( wp_unslash( $_COOKIE['tropa_lang'] ) ) : '';
		$is_get = isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' === $_SERVER['REQUEST_METHOD'];

		if ( $param ) {
			if ( isset( $langs[ $param ] ) ) {
				if ( $param !== $cookie ) {
					tropa_set_lang_cookie( $param );
				}
				if ( $param === tropa_default_language() && $is_get ) {
					// Русская версия — по адресу без параметра.
					wp_safe_redirect( remove_query_arg( 'lang', tropa_current_url() ), 302 );
					exit;
				}
			}
			return;
		}
		if ( ! $is_get || tropa_is_bot() ) {
			return;
		}
		if ( $cookie && isset( $langs[ $cookie ] ) ) {
			$target = $cookie;
		} else {
			$target = tropa_detect_browser_language();
			$target = $target ? $target : tropa_default_language();
			tropa_set_lang_cookie( $target );
		}
		if ( $target !== tropa_default_language() ) {
			wp_safe_redirect( tropa_lang_url( tropa_current_url(), $target ), 302 );
			exit;
		}
	},
	1
);

/* Язык WordPress (даты, системные надписи) и атрибут lang у страницы. */
add_filter(
	'locale',
	function ( $locale ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $locale;
		}
		$langs = tropa_languages();
		$lang  = tropa_lang();
		return isset( $langs[ $lang ] ) ? $langs[ $lang ]['locale'] : $locale;
	}
);

/* Связи между языковыми версиями для поисковиков. */
add_action(
	'wp_head',
	function () {
		if ( ! tropa_is_multilingual() ) {
			return;
		}
		$url = remove_query_arg( 'lang', tropa_current_url() );
		foreach ( array_keys( tropa_languages() ) as $code ) {
			printf( '<link rel="alternate" hreflang="%s" href="%s">' . "\n", esc_attr( $code ), esc_url( tropa_lang_url( $url, $code ) ) );
		}
		printf( '<link rel="alternate" hreflang="x-default" href="%s">' . "\n", esc_url( $url ) );
	},
	2
);

/* Внутренние ссылки получают ?lang=, чтобы адрес можно было переслать. */
$tropa_link_lang = function ( $url ) {
	return tropa_i18n_active() ? tropa_lang_url( $url ) : $url;
};
foreach ( array( 'post_link', 'page_link', 'post_type_link', 'term_link', 'post_type_archive_link', 'attachment_link' ) as $tropa_hook ) {
	add_filter( $tropa_hook, $tropa_link_lang, 20 );
}
add_filter(
	'nav_menu_link_attributes',
	function ( $atts ) {
		if ( tropa_i18n_active() && ! empty( $atts['href'] ) && 0 === strpos( $atts['href'], home_url() ) ) {
			$atts['href'] = tropa_lang_url( $atts['href'] );
		}
		return $atts;
	}
);

/* ---------- Подписи интерфейса ---------- */

/** Словарь языка: файлы languages/{код}.php и languages/{код}-*.php в «основе», «бронировании» и теме. */
function tropa_i18n_dictionary( $lang ) {
	static $cache = array();
	if ( isset( $cache[ $lang ] ) ) {
		return $cache[ $lang ];
	}
	$dirs = array( TROPA_CORE_DIR . 'languages/' );
	if ( defined( 'TROPA_BOOKING_DIR' ) ) {
		$dirs[] = TROPA_BOOKING_DIR . 'languages/';
	}
	$dirs[] = trailingslashit( get_template_directory() ) . 'languages/';
	$dict   = array();
	foreach ( $dirs as $dir ) {
		$files = array_merge( (array) glob( $dir . $lang . '.php' ), (array) glob( $dir . $lang . '-*.php' ) );
		foreach ( array_filter( $files ) as $file ) {
			$part = include $file;
			if ( is_array( $part ) ) {
				$dict = array_merge( $dict, $part );
			}
		}
	}
	$cache[ $lang ] = apply_filters( 'tropa_i18n_dictionary', $dict, $lang );
	return $cache[ $lang ];
}

/** Перевод подписи. Исходный текст — русский; нет перевода — русский. */
function tropa__( $text ) {
	if ( '' === (string) $text || ! tropa_i18n_active() ) {
		return $text;
	}
	foreach ( tropa_lang_chain() as $lang ) {
		$dict = tropa_i18n_dictionary( $lang );
		if ( isset( $dict[ $text ] ) && '' !== $dict[ $text ] ) {
			return $dict[ $text ];
		}
	}
	return $text;
}

/** Перевод с подстановкой: tropa__f( 'Осталось %d мест', 3 ). */
function tropa__f( $text, ...$args ) {
	return vsprintf( tropa__( $text ), $args );
}

/** Подписи для скриптов (main.js, wizard.js): window.tropaI18n. */
add_action(
	'wp_head',
	function () {
		if ( ! tropa_i18n_active() ) {
			return;
		}
		$keys = apply_filters(
			'tropa_i18n_js_keys',
			array(
				'Заполните это поле', 'Отправляем…', 'Включить дневную тему', 'Включить ночную тему',
				'Укажите телефон полностью', 'Укажите примерную дату', 'Без согласия мы не можем принять заявку',
			)
		);
		$out = array();
		foreach ( $keys as $k ) {
			$t = tropa__( $k );
			if ( $t !== $k ) {
				$out[ $k ] = $t;
			}
		}
		echo '<script>window.tropaLang=' . wp_json_encode( tropa_lang() ) . ';window.tropaI18n=' . wp_json_encode( (object) $out, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . ";</script>\n";
	},
	1
);

/** Выпадающий список языков для шапки. */
function tropa_language_switcher() {
	if ( ! tropa_is_multilingual() ) {
		return '';
	}
	$langs = tropa_languages();
	$cur   = tropa_lang();
	$url   = remove_query_arg( 'lang', tropa_current_url() );
	$html  = '<details class="lang-menu"><summary aria-label="' . esc_attr( tropa__( 'Язык сайта' ) ) . '"><span class="lang-menu__globe" aria-hidden="true">🌐</span>' . esc_html( $langs[ $cur ]['short'] ) . '</summary><ul>';
	foreach ( $langs as $code => $l ) {
		$html .= sprintf(
			'<li><a href="%s" hreflang="%s" lang="%s"%s>%s</a></li>',
			esc_url( add_query_arg( 'lang', $code, $url ) ),
			esc_attr( $code ),
			esc_attr( $code ),
			$code === $cur ? ' aria-current="true"' : '',
			esc_html( $l['name'] )
		);
	}
	return $html . '</ul></details>';
}

/* ---------- Переводы содержимого ---------- */

/** Ключ мета-поля перевода: _tropa_en_title, _tropa_en_tropa_program… */
function tropa_i18n_meta_key( $lang, $field ) {
	return '_tropa_' . $lang . '_' . $field;
}

/** Переводимые мета-поля по типам записей: ключ => [подпись, тип поля]. */
function tropa_i18n_post_fields( $post_type ) {
	$base = array( 'title' => array( 'Заголовок', 'text' ) );
	$map  = array(
		'post'            => array(
			'excerpt' => array( 'Краткое описание', 'textarea' ),
			'content' => array( 'Текст', 'editor' ),
		),
		'page'            => array(
			'content' => array( 'Текст страницы', 'editor' ),
		),
		'tropa_tour'      => array(
			'excerpt'            => array( 'Краткое описание', 'textarea' ),
			'content'            => array( 'Описание', 'editor' ),
			'tropa_distance'     => array( 'Километраж или высота', 'text' ),
			'tropa_group_size'   => array( 'Размер группы', 'text' ),
			'tropa_program'      => array( 'Программа по дням («Заголовок дня | Описание»)', 'textarea' ),
			'tropa_included'     => array( 'Включено в стоимость', 'textarea' ),
			'tropa_excluded'     => array( 'Не включено', 'textarea' ),
			'tropa_addons'       => array( 'Можно добавить', 'textarea' ),
			'tropa_gear'         => array( 'Что взять с собой', 'textarea' ),
			'tropa_requirements' => array( 'Требования к подготовке', 'textarea' ),
			'tropa_faq'          => array( 'Частые вопросы («Вопрос | Ответ»)', 'textarea' ),
		),
		'tropa_departure' => array(
			'tropa_note' => array( 'Пометка', 'text' ),
		),
		'tropa_guide'     => array(
			'excerpt'          => array( 'Кратко о гиде', 'textarea' ),
			'content'          => array( 'О гиде', 'editor' ),
			'tropa_role'       => array( 'Должность / специализация', 'text' ),
			'tropa_experience' => array( 'Опыт', 'text' ),
			'tropa_badges'     => array( 'Квалификация (по строке)', 'textarea' ),
		),
		'tropa_package'   => array(
			'tw_summary'  => array( 'Короткое описание', 'text' ),
			'tw_included' => array( 'Уже включено (по строке)', 'textarea' ),
			'tw_upgrades' => array( 'Улучшения (тот же формат, цены те же)', 'textarea' ),
		),
		'tropa_service'   => array(
			'tw_note' => array( 'Пояснение', 'text' ),
		),
	);
	if ( ! isset( $map[ $post_type ] ) ) {
		return array();
	}
	if ( 'tropa_departure' === $post_type ) {
		$base = array();
	}
	return apply_filters( 'tropa_i18n_post_fields', $base + $map[ $post_type ], $post_type );
}

/** Все переводимые мета-ключи (кроме заголовка, текста и краткого описания). */
function tropa_i18n_meta_keys() {
	static $keys = null;
	if ( null === $keys ) {
		$keys = array();
		foreach ( array( 'post', 'page', 'tropa_tour', 'tropa_departure', 'tropa_guide', 'tropa_package', 'tropa_service' ) as $pt ) {
			foreach ( array_keys( tropa_i18n_post_fields( $pt ) ) as $k ) {
				if ( ! in_array( $k, array( 'title', 'excerpt', 'content' ), true ) ) {
					$keys[ $k ] = true;
				}
			}
		}
	}
	return $keys;
}

/** Перевод поля записи на текущий язык ('' — перевода нет). */
function tropa_tr_post( $post_id, $field ) {
	if ( ! $post_id || ! tropa_i18n_active() ) {
		return '';
	}
	foreach ( tropa_lang_chain() as $lang ) {
		$v = get_post_meta( $post_id, tropa_i18n_meta_key( $lang, $field ), true );
		if ( is_string( $v ) && '' !== trim( $v ) ) {
			return $v;
		}
	}
	return '';
}

/** Заголовок записи на текущем языке (для кода, который берёт post_title напрямую). */
function tropa_tr_title( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$t = tropa_tr_post( $post->ID, 'title' );
	return '' !== $t ? $t : $post->post_title;
}

add_filter(
	'the_title',
	function ( $title, $id = 0 ) {
		$t = $id ? tropa_tr_post( (int) $id, 'title' ) : '';
		return '' !== $t ? $t : $title;
	},
	5,
	2
);
add_filter(
	'single_post_title',
	function ( $title, $post ) {
		$t = $post ? tropa_tr_post( $post->ID, 'title' ) : '';
		return '' !== $t ? $t : $title;
	},
	5,
	2
);
add_filter(
	'get_the_excerpt',
	function ( $excerpt, $post = null ) {
		$post = get_post( $post );
		$t    = $post ? tropa_tr_post( $post->ID, 'excerpt' ) : '';
		if ( '' !== $t ) {
			return $t;
		}
		$c = $post ? tropa_tr_post( $post->ID, 'content' ) : '';
		return '' !== $c ? wp_trim_words( wp_strip_all_tags( $c ), (int) apply_filters( 'excerpt_length', 24 ), '…' ) : $excerpt;
	},
	5,
	2
);
add_filter(
	'the_content',
	function ( $content ) {
		$id = get_the_ID();
		$t  = $id ? tropa_tr_post( $id, 'content' ) : '';
		return '' !== $t ? $t : $content;
	},
	1
);
add_filter(
	'get_post_metadata',
	function ( $value, $object_id, $meta_key, $single ) {
		static $busy = false;
		if ( $busy || ! $meta_key || 0 === strpos( $meta_key, '_tropa_' ) || ! isset( tropa_i18n_meta_keys()[ $meta_key ] ) || ! tropa_i18n_active() ) {
			return $value;
		}
		$busy = true;
		$t    = tropa_tr_post( (int) $object_id, $meta_key );
		$busy = false;
		return '' !== $t ? array( $t ) : $value;
	},
	10,
	4
);
add_filter(
	'wp_nav_menu_objects',
	function ( $items ) {
		if ( ! tropa_i18n_active() ) {
			return $items;
		}
		foreach ( $items as $item ) {
			$t = '';
			if ( 'post_type' === $item->type && $item->object_id ) {
				$t = tropa_tr_post( (int) $item->object_id, 'title' );
			}
			$item->title = '' !== $t ? $t : tropa__( $item->title );
		}
		return $items;
	}
);
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( isset( $parts['site'] ) ) {
			$parts['site'] = tropa__( $parts['site'] );
		}
		if ( isset( $parts['tagline'] ) ) {
			$parts['tagline'] = tropa__( $parts['tagline'] );
		}
		return $parts;
	}
);

/* Направления и виды туров: название и описание. */
add_filter(
	'get_term',
	function ( $term, $taxonomy ) {
		if ( ! $term instanceof WP_Term || ! in_array( $taxonomy, array( 'tropa_region', 'tropa_tour_type' ), true ) || ! tropa_i18n_active() ) {
			return $term;
		}
		$name = '';
		$desc = '';
		foreach ( tropa_lang_chain() as $lang ) {
			$name = $name ? $name : (string) get_term_meta( $term->term_id, tropa_i18n_meta_key( $lang, 'name' ), true );
			$desc = $desc ? $desc : (string) get_term_meta( $term->term_id, tropa_i18n_meta_key( $lang, 'description' ), true );
		}
		$term->name        = '' !== $name ? $name : tropa__( $term->name );
		$term->description = '' !== $desc ? $desc : tropa__( $term->description );
		return $term;
	},
	10,
	2
);

/* ---------- Админка: поля перевода ---------- */
add_action(
	'add_meta_boxes',
	function ( $post_type ) {
		if ( ! tropa_i18n_post_fields( $post_type ) ) {
			return;
		}
		foreach ( tropa_languages() as $code => $l ) {
			if ( $code === tropa_default_language() ) {
				continue;
			}
			add_meta_box( 'tropa_i18n_' . $code, 'Перевод: ' . $l['name'], 'tropa_render_i18n_box', $post_type, 'normal', 'low', array( 'lang' => $code ) );
		}
	}
);

function tropa_render_i18n_box( $post, $box ) {
	$lang = $box['args']['lang'];
	wp_nonce_field( 'tropa_i18n_save', 'tropa_i18n_nonce' );
	echo '<p class="description">Заполните, чтобы на сайте была версия на этом языке. Пустое поле — посетитель увидит русский текст.</p>';
	foreach ( tropa_i18n_post_fields( $post->post_type ) as $field => $f ) {
		$key   = tropa_i18n_meta_key( $lang, $field );
		$name  = 'tropa_i18n[' . $lang . '][' . $field . ']';
		$value = (string) get_post_meta( $post->ID, $key, true );
		echo '<p><label for="' . esc_attr( $key ) . '"><strong>' . esc_html( $f[0] ) . '</strong></label><br>';
		if ( 'editor' === $f[1] ) {
			echo '</p>';
			wp_editor(
				$value,
				'tropa_i18n_' . $lang . '_' . $field,
				array( 'textarea_name' => $name, 'textarea_rows' => 10, 'tinymce' => false, 'quicktags' => true, 'media_buttons' => false )
			);
			continue;
		}
		if ( 'textarea' === $f[1] ) {
			echo '<textarea class="large-text" rows="5" id="' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
		} else {
			echo '<input type="text" class="large-text" id="' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}
		echo '</p>';
	}
}

add_action(
	'save_post',
	function ( $id, $post ) {
		if ( ! isset( $_POST['tropa_i18n_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tropa_i18n_nonce'] ), 'tropa_i18n_save' ) ) {
			return;
		}
		if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$fields = tropa_i18n_post_fields( $post->post_type );
		$input  = isset( $_POST['tropa_i18n'] ) && is_array( $_POST['tropa_i18n'] ) ? wp_unslash( $_POST['tropa_i18n'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- чистится ниже по типу поля.
		foreach ( tropa_languages() as $code => $l ) {
			if ( $code === tropa_default_language() || ! isset( $input[ $code ] ) ) {
				continue;
			}
			foreach ( $fields as $field => $f ) {
				$raw = isset( $input[ $code ][ $field ] ) ? (string) $input[ $code ][ $field ] : '';
				$val = 'editor' === $f[1] ? wp_kses_post( $raw ) : ( 'textarea' === $f[1] ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw ) );
				if ( '' === trim( $val ) ) {
					delete_post_meta( $id, tropa_i18n_meta_key( $code, $field ) );
				} else {
					update_post_meta( $id, tropa_i18n_meta_key( $code, $field ), $val );
				}
			}
		}
	},
	10,
	2
);

/* Колонка «Переводы» в списках. */
foreach ( array( 'post', 'page', 'tropa_tour', 'tropa_guide' ) as $tropa_pt ) {
	add_filter(
		'manage_' . $tropa_pt . '_posts_columns',
		function ( $cols ) {
			if ( tropa_is_multilingual() ) {
				$cols['tropa_i18n'] = 'Переводы';
			}
			return $cols;
		}
	);
	add_action(
		'manage_' . $tropa_pt . '_posts_custom_column',
		function ( $col, $id ) {
			if ( 'tropa_i18n' !== $col ) {
				return;
			}
			$out = array();
			foreach ( tropa_languages() as $code => $l ) {
				if ( $code === tropa_default_language() ) {
					continue;
				}
				$done  = '' !== (string) get_post_meta( $id, tropa_i18n_meta_key( $code, 'title' ), true );
				$out[] = ( $done ? '✓ ' : '— ' ) . $l['short'];
			}
			echo esc_html( implode( ' · ', $out ) );
		},
		10,
		2
	);
}

/* Поля перевода у направлений и видов туров. */
foreach ( array( 'tropa_region', 'tropa_tour_type' ) as $tropa_tax ) {
	add_action(
		$tropa_tax . '_edit_form_fields',
		function ( $term ) {
			wp_nonce_field( 'tropa_i18n_term', 'tropa_i18n_term_nonce' );
			foreach ( tropa_languages() as $code => $l ) {
				if ( $code === tropa_default_language() ) {
					continue;
				}
				$n = (string) get_term_meta( $term->term_id, tropa_i18n_meta_key( $code, 'name' ), true );
				$d = (string) get_term_meta( $term->term_id, tropa_i18n_meta_key( $code, 'description' ), true );
				echo '<tr class="form-field"><th scope="row">Название (' . esc_html( $l['name'] ) . ')</th><td><input type="text" name="tropa_i18n_term[' . esc_attr( $code ) . '][name]" value="' . esc_attr( $n ) . '"></td></tr>';
				echo '<tr class="form-field"><th scope="row">Описание (' . esc_html( $l['name'] ) . ')</th><td><textarea rows="4" name="tropa_i18n_term[' . esc_attr( $code ) . '][description]">' . esc_textarea( $d ) . '</textarea><p class="description">Пусто — на сайте будет русский текст.</p></td></tr>';
			}
		}
	);
	$tropa_save_term_i18n = function ( $term_id ) {
		if ( ! isset( $_POST['tropa_i18n_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tropa_i18n_term_nonce'] ), 'tropa_i18n_term' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$input = isset( $_POST['tropa_i18n_term'] ) && is_array( $_POST['tropa_i18n_term'] ) ? wp_unslash( $_POST['tropa_i18n_term'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( $input as $code => $vals ) {
			$code = sanitize_key( $code );
			if ( ! isset( tropa_languages()[ $code ] ) ) {
				continue;
			}
			foreach ( array( 'name' => 'sanitize_text_field', 'description' => 'sanitize_textarea_field' ) as $f => $fn ) {
				$v = $fn( (string) ( $vals[ $f ] ?? '' ) );
				if ( '' === $v ) {
					delete_term_meta( $term_id, tropa_i18n_meta_key( $code, $f ) );
				} else {
					update_term_meta( $term_id, tropa_i18n_meta_key( $code, $f ), $v );
				}
			}
		}
	};
	add_action( 'edited_' . $tropa_tax, $tropa_save_term_i18n );
}

/* ---------- Настройки: какие языки включены, переводы текстов из настроек ---------- */
add_filter(
	'tropa_settings_sections',
	function ( $sections ) {
		$opts = array();
		foreach ( tropa_all_languages() as $code => $l ) {
			$opts[ $code ] = $l['name'] . ' (' . $l['short'] . ')';
		}
		$fields = array(
			'languages'  => array(
				'label'   => 'Языки сайта',
				'type'    => 'multicheck',
				'options' => $opts,
				'help'    => 'Русский — основной, выключить нельзя. Для каждого включённого языка нужен словарь подписей (файл languages/код.php; английский уже есть) и переводы туров и страниц в их редакторах. Без перевода посетитель видит английский, а если нет и его — русский текст.',
			),
		);
		foreach ( tropa_languages() as $code => $l ) {
			if ( $code === tropa_default_language() ) {
				continue;
			}
			foreach ( tropa_i18n_option_keys() as $key => $label ) {
				$fields[ $key . '_' . $code ] = array( 'label' => $label . ' — ' . $l['name'], 'type' => 'text' );
			}
		}
		$sections['languages'] = array( 'title' => 'Языки', 'fields' => $fields );
		return $sections;
	}
);

/** Тексты из настроек, у которых бывает перевод. */
function tropa_i18n_option_keys() {
	return apply_filters(
		'tropa_i18n_option_keys',
		array(
			'brand_name'    => 'Название',
			'brand_tagline' => 'Подпись под логотипом',
			'work_hours'    => 'Часы работы',
			'address'       => 'Адрес офиса',
		)
	);
}

/** Подпись языка для менеджера: «English (EN)». */
function tropa_language_label( $code ) {
	$all = tropa_all_languages();
	return isset( $all[ $code ] ) ? $all[ $code ]['name'] . ' (' . $all[ $code ]['short'] . ')' : (string) $code;
}
