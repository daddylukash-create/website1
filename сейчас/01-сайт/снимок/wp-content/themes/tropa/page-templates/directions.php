<?php
/**
 * Template Name: Направления
 */
defined( 'ABSPATH' ) || exit;
get_header();
$regions = get_terms( array( 'taxonomy' => 'tropa_region', 'parent' => 0, 'hide_empty' => false ) );
while ( have_posts() ) :
	the_post();
	?>
<main id="main">
	<section class="section" style="padding-top:48px">
		<div class="container">
			<span class="eyebrow"><?php echo esc_html( tropa__( 'Куда едем' ) ); ?></span>
			<h1><?php the_title(); ?></h1>
			<div class="lead content"><?php the_content(); ?></div>
			<?php if ( $regions && ! is_wp_error( $regions ) ) : ?>
				<div class="grid grid--3" style="margin-top:32px">
					<?php foreach ( $regions as $i => $term ) : ?>
						<?php get_template_part( 'template-parts/region-card', null, array( 'term' => $term, 'wide' => 0 === $i ) ); ?>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<div class="empty-state"><?php echo esc_html( tropa__( 'Добавьте направления в разделе «Туры → Направления».' ) ); ?></div>
			<?php endif; ?>
		</div>
	</section>
	<?php tropa_request_section(); ?>
</main>
	<?php
endwhile;
get_footer();
