<?php
/** Страница гида с его календарём. */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$gid    = get_the_ID();
	$badges = function_exists( 'tropa_lines' ) ? tropa_lines( get_post_meta( $gid, 'tropa_badges', true ) ) : array();
	$exp    = (string) get_post_meta( $gid, 'tropa_experience', true );
	?>
<main id="main">
	<section class="section">
		<div class="container guide-hero">
			<?php tropa_guide_photo( get_post() ); ?>
			<div>
				<nav class="breadcrumbs muted" aria-label="<?php echo esc_attr( tropa__( 'Навигация' ) ); ?>"><a href="<?php echo esc_url( get_post_type_archive_link( 'tropa_guide' ) ); ?>"><?php echo esc_html( tropa__( 'Команда' ) ); ?></a></nav>
				<span class="eyebrow"><?php echo esc_html( get_post_meta( $gid, 'tropa_role', true ) ); ?></span>
				<h1><?php the_title(); ?></h1>
				<?php
				$on_route = function_exists( 'tropa_guide_route_sentence' ) ? tropa_guide_route_sentence( $gid ) : '';
				if ( $on_route ) :
					?>
					<p class="guide-route"><?php echo esc_html( $on_route ); ?></p>
				<?php endif; ?>
				<?php if ( $badges || $exp ) : ?>
					<ul class="chips" style="margin-bottom:20px">
						<?php if ( $exp ) : ?><li class="chip"><?php echo esc_html( $exp ); ?></li><?php endif; ?>
						<?php foreach ( $badges as $b ) : ?><li class="chip"><?php echo esc_html( $b ); ?></li><?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<div class="content"><?php the_content(); ?></div>

				<h2 style="margin-top:40px"><?php echo esc_html( tropa__( 'Календарь туров' ) ); ?></h2>
				<?php echo shortcode_exists( 'tropa_schedule' ) ? do_shortcode( '[tropa_schedule guide="' . (int) $gid . '" filters="0" grid="0"]' ) : ''; // phpcs:ignore ?>
			</div>
		</div>
	</section>
</main>
	<?php
endwhile;
get_footer();
