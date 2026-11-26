<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main">
	<?php tropa_page_head( tropa__( 'Гиды и инструкторы' ), tropa__( 'Каждый гид — с профильным образованием или спортивным разрядом, сертификатом первой помощи и сотнями дней на маршрутах.' ), tropa__( 'Команда' ) ); ?>
	<section class="section" style="padding-top:0">
		<div class="container">
			<?php if ( have_posts() ) : ?>
				<h2 class="sr-only"><?php echo esc_html( tropa__( 'Наши гиды' ) ); ?></h2>
				<div class="grid grid--4">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/guide-card' );
					endwhile;
					?>
				</div>
			<?php else : ?>
				<div class="empty-state"><?php echo esc_html( tropa__( 'Скоро здесь появится наша команда.' ) ); ?></div>
			<?php endif; ?>
		</div>
	</section>
	<?php tropa_request_section( array( 'title' => tropa__( 'Остались вопросы?' ), 'lead' => tropa__( 'Расскажите о себе и своём опыте — подберём тур и гида, с которым будет комфортно.' ) ) ); ?>
</main>
<?php
get_footer();
