<?php
defined( 'ABSPATH' ) || exit;

add_action( 'init', 'tropa_booking_register_post_types' );

function tropa_booking_register_post_types() {
	register_post_type(
		'tropa_booking',
		array(
			'labels'              => tropa_labels( 'Бронь', 'Бронирования', 'бронирований' ),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_rest'        => false,
			'menu_icon'           => 'dashicons-tickets-alt',
			'menu_position'       => 2,
			'supports'            => array( 'title' ),
			'capability_type'     => array( 'tropa_booking', 'tropa_bookings' ),
			'map_meta_cap'        => true,
		)
	);

	register_post_type(
		'tropa_custom',
		array(
			'labels'              => tropa_labels( 'Индивидуальный запрос', 'Индивидуальные туры', 'запросов' ),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_rest'        => false,
			'menu_icon'           => 'dashicons-admin-site-alt3',
			'menu_position'       => 4,
			'supports'            => array( 'title' ),
			'capability_type'     => array( 'tropa_booking', 'tropa_bookings' ),
			'map_meta_cap'        => true,
		)
	);

	register_post_type(
		'tropa_package',
		array(
			'labels'              => tropa_labels( 'Пакет конструктора', 'Пакеты конструктора', 'пакетов' ),
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => true,
			'show_in_menu'        => 'edit.php?post_type=tropa_custom',
			'supports'            => array( 'title', 'page-attributes' ),
		)
	);

	register_post_type(
		'tropa_service',
		array(
			'labels'              => tropa_labels( 'Услуга', 'Доп. услуги', 'услуг' ),
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => true,
			'show_in_menu'        => 'edit.php?post_type=tropa_custom',
			'supports'            => array( 'title', 'page-attributes' ),
		)
	);
}

function tropa_booking_install_roles() {
	$caps = tropa_cpt_caps( 'tropa_bookings' );
	foreach ( array( 'administrator', 'tropa_manager' ) as $role_name ) {
		$role = get_role( $role_name );
		if ( ! $role ) {
			continue;
		}
		foreach ( $caps as $cap ) {
			$role->add_cap( $cap );
		}
		$role->add_cap( 'tropa_export_participants' );
	}
	if ( ! get_role( 'tropa_guide' ) ) {
		add_role( 'tropa_guide', 'Гид', array( 'read' => true, 'tropa_guide_portal' => true ) );
	}
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->add_cap( 'tropa_guide_portal' );
	}
}

add_action(
	'admin_init',
	function () {
		if ( get_option( 'tropa_booking_roles_version' ) !== TROPA_BOOKING_VERSION ) {
			tropa_booking_install_roles();
			update_option( 'tropa_booking_roles_version', TROPA_BOOKING_VERSION );
		}
	}
);
