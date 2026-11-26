<?php
/**
 * Уведомления менеджерам: почта + Telegram.
 * В Telegram персональные данные не отправляются (серверы за рубежом) — только номер заявки и ссылка.
 */
defined( 'ABSPATH' ) || exit;

function tropa_staff_emails() {
	$raw    = (string) tropa_opt( 'notify_emails' );
	$emails = array_filter( array_map( 'sanitize_email', preg_split( '/[\s,;]+/', $raw ) ), 'is_email' );
	if ( ! $emails ) {
		$emails = array( get_option( 'admin_email' ) );
	}
	return $emails;
}

/**
 * @param string $subject Тема: «Новая заявка №12».
 * @param array  $fields  Подпись => значение (уходят только на почту).
 * @param string $link    Ссылка на запись в админке.
 */
function tropa_notify_staff( $subject, $fields, $link ) {
	$lines = array();
	if ( function_exists( 'tropa_lang' ) && 'ru' !== tropa_lang() && ! tropa_lang_override() ) {
		$fields['Язык клиента'] = tropa_language_label( tropa_lang() ) . ' — отвечайте на этом языке';
	}
	foreach ( $fields as $label => $value ) {
		if ( '' !== (string) $value ) {
			$lines[] = $label . ': ' . $value;
		}
	}
	$lines[] = '';
	$lines[] = 'Открыть в админке: ' . $link;
	wp_mail( tropa_staff_emails(), '[' . tropa_opt( 'brand_name' ) . '] ' . $subject, implode( "\n", $lines ) );

	tropa_telegram( $subject . "\n" . $link );
}

function tropa_telegram( $text ) {
	$token = trim( (string) tropa_opt( 'telegram_bot_token' ) );
	$chat  = trim( (string) tropa_opt( 'telegram_chat_id' ) );
	if ( ! $token || ! $chat ) {
		return;
	}
	wp_remote_post(
		'https://api.telegram.org/bot' . rawurlencode( $token ) . '/sendMessage',
		array(
			'timeout'  => 5,
			'blocking' => false,
			'body'     => array(
				'chat_id'                  => $chat,
				'text'                     => $text,
				'disable_web_page_preview' => 'true',
			),
		)
	);
}

/** Письмо клиенту. Подставляет {site}, {phone}, {email} и переданные значения. */
function tropa_mail_client( $to, $subject, $body, $vars = array() ) {
	if ( ! is_email( $to ) ) {
		return false;
	}
	$vars = array_merge(
		array(
			'site'  => tropa_opt( 'brand_name' ),
			'phone' => tropa_opt( 'phone' ),
			'email' => tropa_opt( 'email' ),
		),
		$vars
	);
	$replace = array();
	foreach ( $vars as $k => $v ) {
		$replace[ '{' . $k . '}' ] = (string) $v;
	}
	$subject = strtr( $subject, $replace );
	$body    = strtr( $body, $replace );
	$headers = array();
	$from    = tropa_opt( 'email' );
	if ( is_email( $from ) ) {
		$headers[] = 'Reply-To: ' . $from;
	}
	return wp_mail( $to, $subject, $body, $headers );
}
