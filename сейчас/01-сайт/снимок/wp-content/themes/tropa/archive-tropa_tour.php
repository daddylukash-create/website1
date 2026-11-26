<?php
defined( 'ABSPATH' ) || exit;
get_header();
$regions = get_terms( array( 'taxonomy' => 'tropa_region', 'parent' => 0, 'hide_empty' => true ) );
?>
<main id="main">
	<?php tropa_page_head( tropa__( 'Все туры' ), tropa__( 'Походы, восхождения и активные туры. Выберите направление или откройте тур, чтобы увидеть программу и даты.' ), tropa__( 'Каталог' ) ); ?>
	<section class="section" style="padding-top:0">
		<div class="container">
			<?php if ( $regions && ! is_wp_error( $regions ) ) : ?>
				<ul class="chips" style="margin-bottom:32px">
					<li><a class="btn btn--sm btn--accent" href="<?php echo esc_url( get_post_type_archive_link( 'tropa_tour' ) ); ?>"><?php echo esc_html( tropa__( 'Все' ) ); ?></a></li>
					<?php foreach ( $regions as $t ) : ?>
						<li><a class="btn btn--sm" href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( have_posts() ) : ?>
				<div class="grid grid--3">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/tour-card' );
					endwhile;
					?>
				</div>
			<?php else : ?>
				<div class="empty-state"><?php echo esc_html( tropa__( 'Туры скоро появятся.' ) ); ?></div>
			<?php endif; ?>
		</div>
	</section>
	<?php tropa_request_section(); ?>
</main>
<?php
get_footer();
