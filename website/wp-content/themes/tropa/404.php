<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main">
	<section class="section">
		<div class="container" style="text-align:center">
			<span class="eyebrow"><?php echo esc_html( tropa__( 'Ошибка 404' ) ); ?></span>
			<h1><?php echo esc_html( tropa__( 'Тропа потерялась' ) ); ?></h1>
			<p class="lead"><?php echo esc_html( tropa__( 'Такой страницы нет. Зато есть расписание с отличными маршрутами.' ) ); ?></p>
			<p><a class="btn btn--accent" href="<?php echo esc_url( tropa_schedule_url() ); ?>"><?php echo esc_html( tropa__( 'К расписанию' ) ); ?></a> <a class="btn" href="<?php echo esc_url( tropa_lang_url( home_url( '/' ) ) ); ?>"><?php echo esc_html( tropa__( 'На главную' ) ); ?></a></p>
		</div>
	</section>
</main>
<?php
get_footer();
