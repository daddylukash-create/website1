<?php
/** Новости (страница записей). */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main">
	<?php tropa_page_head( tropa__( 'Новости' ), tropa__( 'Анонсы, фотоотчёты, праздничные и клубные выезды.' ), tropa__( 'Из жизни клуба' ) ); ?>
	<section class="section" style="padding-top:0">
		<div class="container">
			<?php get_template_part( 'template-parts/tg-strip' ); ?>
			<?php if ( have_posts() ) : ?>
				<h2 class="sr-only"><?php echo esc_html( tropa__( 'Все новости' ) ); ?></h2>
				<div class="grid grid--3 news-grid">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/post-card' );
					endwhile;
					?>
				</div>
				<nav class="pagination" aria-label="<?php echo esc_attr( tropa__( 'Страницы' ) ); ?>"><?php echo paginate_links( array( 'prev_text' => '←', 'next_text' => '→' ) ); // phpcs:ignore ?></nav>
			<?php else : ?>
				<div class="empty-state"><?php echo esc_html( tropa__( 'Новостей пока нет.' ) ); ?></div>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php
get_footer();
