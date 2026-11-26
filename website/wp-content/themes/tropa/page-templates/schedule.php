<?php
/**
 * Template Name: Расписание
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
<main id="main">
	<section class="section" style="padding-top:48px">
		<div class="container">
			<span class="eyebrow"><?php echo esc_html( tropa__( 'Календарь' ) ); ?></span>
			<h1><?php the_title(); ?></h1>
			<div class="lead content"><?php the_content(); ?></div>
			<?php if ( function_exists( 'tropa_booking_hold_short' ) ) : ?><p class="form-note"><?php echo esc_html( tropa_booking_hold_short() ); ?></p><?php endif; ?>
			<?php echo shortcode_exists( 'tropa_schedule' ) ? do_shortcode( '[tropa_schedule]' ) : ''; // phpcs:ignore ?>
		</div>
	</section>
	<?php tropa_request_section( array( 'title' => tropa__( 'Записаться на выезд' ), 'lead' => tropa__( 'Нажмите «Забронировать» у нужной даты или выберите её в форме. Менеджер свяжется в течение рабочего дня.' ) ) ); ?>
</main>
	<?php
endwhile;
get_footer();
