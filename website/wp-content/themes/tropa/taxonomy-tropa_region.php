<?php
defined( 'ABSPATH' ) || exit;
get_header();
$term     = get_queried_object();
$img      = function_exists( 'tropa_region_image_url' ) ? tropa_region_image_url( $term ) : tropa_theme_illustration( $term->slug );
$children = get_terms( array( 'taxonomy' => 'tropa_region', 'parent' => $term->term_id, 'hide_empty' => false ) );
$parent   = $term->parent ? get_term( $term->parent, 'tropa_region' ) : null;
?>
<main id="main">
	<section class="hero hero--page">
		<div class="hero__media"><img src="<?php echo esc_url( $img ); ?>" alt="" fetchpriority="high"></div>
		<div class="container hero__content">
			<nav class="breadcrumbs" aria-label="<?php echo esc_attr( tropa__( 'Навигация' ) ); ?>">
				<a href="<?php echo esc_url( tropa_lang_url( home_url( '/' ) ) ); ?>"><?php echo esc_html( tropa__( 'Главная' ) ); ?></a> /
				<?php $dir = (int) tropa_theme_opt( 'directions_page' ); ?>
				<a href="<?php echo esc_url( $dir ? get_permalink( $dir ) : get_post_type_archive_link( 'tropa_tour' ) ); ?>"><?php echo esc_html( tropa__( 'Направления' ) ); ?></a>
				<?php if ( $parent && ! is_wp_error( $parent ) ) : ?> / <a href="<?php echo esc_url( get_term_link( $parent ) ); ?>"><?php echo esc_html( $parent->name ); ?></a><?php endif; ?>
			</nav>
			<h1><?php echo esc_html( $term->name ); ?></h1>
			<?php if ( $term->description ) : ?><p class="hero__lead"><?php echo esc_html( $term->description ); ?></p><?php endif; ?>
			<?php if ( $children && ! is_wp_error( $children ) ) : ?>
				<div class="hero__actions">
					<?php foreach ( $children as $c ) : ?>
						<a class="btn btn--ghost btn--sm" href="<?php echo esc_url( get_term_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<section class="section">
		<div class="container">
			<div class="section__head reveal"><div><span class="eyebrow"><?php echo esc_html( tropa__( 'Туры' ) ); ?></span><h2><?php echo esc_html( tropa__f( 'Маршруты: %s', $term->name ) ); ?></h2></div></div>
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
				<div class="empty-state"><?php echo esc_html( tropa__( 'Туры по этому направлению скоро появятся. Хотите поехать раньше —' ) ); ?> <a href="#request"><?php echo esc_html( tropa__( 'напишите нам' ) ); ?></a>.</div>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( tropa_core_active() ) : ?>
		<?php $deps = tropa_query_departures( array( 'region' => $term->slug ) ); ?>
		<?php if ( $deps ) : ?>
			<section class="section section--alt">
				<div class="container">
					<div class="section__head reveal"><div><span class="eyebrow"><?php echo esc_html( tropa__( 'Расписание' ) ); ?></span><h2><?php echo esc_html( tropa__( 'Ближайшие даты' ) ); ?></h2></div></div>
					<div class="schedule-list"><?php echo tropa_render_schedule_list( $deps ); // phpcs:ignore ?></div>
				</div>
			</section>
		<?php endif; ?>
	<?php endif; ?>

	<?php tropa_request_section(); ?>
</main>
<?php
get_footer();
