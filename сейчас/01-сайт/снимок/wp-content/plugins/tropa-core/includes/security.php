<?php
/**
 * Базовая защита: ограничение попыток входа, отключение XML-RPC,
 * скрытие списка пользователей и версии WordPress, заголовки безопасности.
 * Двухэтапную проверку входа даёт официальный плагин Two Factor (см. инструкцию).
 */
defined( 'ABSPATH' ) || exit;

const TROPA_LOGIN_MAX_ATTEMPTS = 5;
const TROPA_LOGIN_LOCK_MINUTES = 15;

function tropa_login_key() {
	return 'tropa_login_' . md5( tropa_client_ip() );
}

add_filter(
	'authenticate',
	function ( $user ) {
		if ( (int) get_transient( tropa_login_key() ) >= TROPA_LOGIN_MAX_ATTEMPTS ) {
			return new WP_Error( 'tropa_locked', 'Слишком много неудачных попыток входа. Попробуйте через ' . TROPA_LOGIN_LOCK_MINUTES . ' минут.' );
		}
		return $user;
	},
	30
);

add_action(
	'wp_login_failed',
	function () {
		$key = tropa_login_key();
		set_transient( $key, (int) get_transient( $key ) + 1, TROPA_LOGIN_LOCK_MINUTES * MINUTE_IN_SECONDS );
	}
);

add_action(
	'wp_login',
	function () {
		delete_transient( tropa_login_key() );
	}
);

add_filter( 'xmlrpc_enabled', '__return_false' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );

/* Список пользователей не отдаётся посторонним через REST и ?author=N */
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);
add_action(
	'template_redirect',
	function () {
		if ( is_author() || ( isset( $_GET['author'] ) && ! is_admin() ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);

add_action(
	'send_headers',
	function () {
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		if ( is_ssl() ) {
			header( 'Strict-Transport-Security: max-age=31536000' );
		}
	}
);
