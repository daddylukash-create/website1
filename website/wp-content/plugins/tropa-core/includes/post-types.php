<?php
defined( 'ABSPATH' ) || exit;

add_action( 'init', 'tropa_register_post_types' );

function tropa_labels( $one, $many, $gen_many, $new = 'Добавить' ) {
	return array(
		'name'               => $many,
		'singular_name'      => $one,
		'menu_name'          => $many,
		'add_new'            => $new,
		'add_new_item'       => $new . ': ' . mb_strtolower( $one ),
		'edit_item'          => 'Редактировать: ' . mb_strtolower( $one ),
		'new_item'           => $one,
		'view_item'          => 'Открыть на сайте',
		'search_items'       => 'Найти',
		'not_found'          => 'Нет ' . $gen_many,
		'not_found_in_trash' => 'В корзине нет ' . $gen_many,
		'all_items'          => 'Все ' . mb_strtolower( $many ),
	);
}

/** Набор прав для собственного типа записей (заявки, брони). */
function tropa_cpt_caps( $plural ) {
	return array(
		"edit_{$plural}",
		"edit_others_{$plural}",
		"edit_private_{$plural}",
		"edit_published_{$plural}",
		"publish_{$plural}",
		"read_private_{$plural}",
		"delete_{$plural}",
		"delete_others_{$plural}",
		"delete_private_{$plural}",
		"delete_published_{$plural}",
	);
}

function tropa_register_post_types() {
	register_post_type(
		'tropa_tour',
		array(
			'labels'        => tropa_labels( 'Тур', 'Туры', 'туров' ),
			'public'        => true,
			'has_archive'   => 'tury',
			'rewrite'       => array( 'slug' => 'tury', 'with_front' => false ),
			'menu_icon'     => 'dashicons-location-alt',
			'menu_position' => 5,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
			'show_in_rest'  => true,
			'taxonomies'    => array( 'tropa_region', 'tropa_tour_type' ),
		)
	);

	register_post_type(
		'tropa_departure',
		array(
			'labels'              => tropa_labels( 'Выезд', 'Выезды (даты)', 'выездов' ),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => 'edit.php?post_type=tropa_tour',
			'supports'            => array( 'title' ),
			'show_in_rest'        => false,
		)
	);

	register_post_type(
		'tropa_guide',
		array(
			'labels'        => tropa_labels( 'Гид', 'Команда', 'гидов' ),
			'public'        => true,
			'has_archive'   => 'komanda',
			'rewrite'       => array( 'slug' => 'komanda', 'with_front' => false ),
			'menu_icon'     => 'dashicons-groups',
			'menu_position' => 6,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
			'show_in_rest'  => true,
		)
	);

	register_post_type(
		'tropa_lead',
		array(
			'labels'              => tropa_labels( 'Заявка', 'Заявки', 'заявок' ),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_rest'        => false,
			'menu_icon'           => 'dashicons-email-alt',
			'menu_position'       => 3,
			'supports'            => array( 'title' ),
			'capability_type'     => array( 'tropa_lead', 'tropa_leads' ),
			'map_meta_cap'        => true,
		)
	);

	register_taxonomy(
		'tropa_region',
		array( 'tropa_tour' ),
		array(
			'labels'            => array(
				'name'          => 'Направления',
				'singular_name' => 'Направление',
				'add_new_item'  => 'Добавить направление',
				'edit_item'     => 'Редактировать направление',
				'parent_item'   => 'Родительское направление',
				'search_items'  => 'Найти направление',
				'not_found'     => 'Направлений нет',
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'napravleniya', 'with_front' => false, 'hierarchical' => true ),
		)
	);

	register_taxonomy(
		'tropa_tour_type',
		array( 'tropa_tour' ),
		array(
			'labels'            => array(
				'name'          => 'Форматы туров',
				'singular_name' => 'Формат',
				'add_new_item'  => 'Добавить формат',
				'edit_item'     => 'Редактировать формат',
				'search_items'  => 'Найти формат',
				'not_found'     => 'Форматов нет',
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'format', 'with_front' => false ),
		)
	);
}

/** Роли: «Менеджер» работает с заявками, контентом занимается встроенный «Редактор». */
function tropa_install_roles() {
	$caps = tropa_cpt_caps( 'tropa_leads' );
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( $caps as $cap ) {
			$admin->add_cap( $cap );
		}
		$admin->add_cap( 'tropa_manage' );
	}

	if ( ! get_role( 'tropa_manager' ) ) {
		add_role( 'tropa_manager', 'Менеджер по продажам', array( 'read' => true ) );
	}
	$manager = get_role( 'tropa_manager' );
	foreach ( $caps as $cap ) {
		$manager->add_cap( $cap );
	}
	$manager->add_cap( 'read' );
	$manager->add_cap( 'tropa_manage' );
}

/** Для обновлений без повторной активации плагина. */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'tropa_core_roles_version' ) !== TROPA_CORE_VERSION ) {
			tropa_install_roles();
			update_option( 'tropa_core_roles_version', TROPA_CORE_VERSION );
		}
	}
);
