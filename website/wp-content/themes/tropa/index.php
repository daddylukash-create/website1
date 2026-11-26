<?php
/** Запасной шаблон: архивы, поиск. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main">
	<?php tropa_page_head( wp_strip_all_tags( get_the_archive_title() ? get_the_archive_title() : get_bloginfo( 'name' ) ) ); ?>
	<section class="section" style="padding-top:0">
		<div class="container">
			<?php if ( have_posts() ) : ?>
				<div class="grid grid--3">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/post-card' );
					endwhile;
					?>
				</div>
				<nav class="pagination" aria-label="<?php echo esc_attr( tropa__( 'Страницы' ) ); ?>"><?php echo paginate_links( array( 'prev_text' => '←', 'next_text' => '→' ) ); // phpcs:ignore ?></nav>
			<?php else : ?>
				<div class="empty-state"><?php echo esc_html( tropa__( 'Ничего не найдено.' ) ); ?></div>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php
get_footer();
