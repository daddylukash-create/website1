<?php
defined( 'ABSPATH' ) || exit;

define( 'TROPA_THEME_VERSION', '1.2.0' );

require_once get_template_directory() . '/inc/template-tags.php';
require_once get_template_directory() . '/inc/customizer.php';

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 240, 'flex-width' => true, 'flex-height' => true ) );
		add_theme_support( 'responsive-embeds' );
		add_image_size( 'tropa-card', 800, 600, true );
		add_image_size( 'tropa-hero', 1920, 1080, true );
		register_nav_menus(
			array(
				'primary' => 'Главное меню',
				'footer'  => 'Меню в подвале',
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$dir = get_template_directory();
		$uri = get_template_directory_uri();
		wp_enqueue_style( 'tropa', $uri . '/assets/css/main.css', array(), (string) filemtime( $dir . '/assets/css/main.css' ) );
		wp_enqueue_script( 'tropa', $uri . '/assets/js/main.js', array(), (string) filemtime( $dir . '/assets/js/main.js' ), array( 'strategy' => 'defer' ) );
	}
);

/* Тема (дневная/ночная) выставляется до отрисовки, чтобы не было мигания. */
add_action(
	'wp_head',
	function () {
		echo "<script>(function(){var t;try{t=localStorage.getItem('tropa-theme')}catch(e){}if(!t){t=window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}document.documentElement.setAttribute('data-theme',t)})();</script>\n";
	},
	0
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( tropa_has_hero() ) {
			$classes[] = 'has-hero';
		}
		$classes[] = 'has-sticky-cta';
		return $classes;
	}
);

add_filter(
	'language_attributes',
	function ( $output ) {
		return $output . ' class="no-js"';
	}
);

/* Встроенные иллюстрации для направлений без своей картинки */
add_filter(
	'tropa_region_fallback_image',
	function ( $url, $term ) {
		return tropa_theme_illustration( $term->slug );
	},
	10,
	2
);

/* Новости: 9 на странице, у туров и гидов — все сразу */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( 'tropa_guide' ) ) {
			$q->set( 'posts_per_page', -1 );
			$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
		} elseif ( $q->is_post_type_archive( 'tropa_tour' ) || $q->is_tax( 'tropa_region' ) || $q->is_tax( 'tropa_tour_type' ) ) {
			$q->set( 'posts_per_page', -1 );
		} elseif ( $q->is_home() ) {
			$q->set( 'posts_per_page', 9 );
		}
	}
);

add_filter( 'excerpt_length', fn() => 24 );
add_filter( 'excerpt_more', fn() => '…' );
