<?php
/** Полоса «Подписаться на Telegram-канал». Показывается, если в настройках указана ссылка на канал. */
defined( 'ABSPATH' ) || exit;
$url = tropa_theme_opt( 'tg_channel_url' );
if ( ! $url ) {
	return;
}
?>
<div class="tg-strip reveal">
	<div class="tg-strip__icon"><?php echo tropa_icon( 'tg' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?></div>
	<div class="tg-strip__text">
		<strong><?php echo esc_html( tropa__( 'Новые даты и места — первыми в Telegram' ) ); ?></strong>
		<span><?php echo esc_html( tropa__( 'Анонсы туров, расписание на месяц и фотоотчёты.' ) ); ?></span>
	</div>
	<a class="btn btn--tg" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( tropa__( 'Подписаться' ) ); ?></a>
</div>
