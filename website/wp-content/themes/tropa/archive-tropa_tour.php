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
				<ul class="chips" style="margin-bottom:16px">
					<li><a class="btn btn--sm btn--accent" href="<?php echo esc_url( get_post_type_archive_link( 'tropa_tour' ) ); ?>"><?php echo esc_html( tropa__( 'Все' ) ); ?></a></li>
					<?php foreach ( $regions as $t ) : ?>
						<li><a class="btn btn--sm" href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<div class="format-switcher" data-format-switcher style="margin-bottom:32px" role="tablist" aria-label="<?php echo esc_attr( tropa__( 'Формат маршрута' ) ); ?>">
				<button type="button" class="btn btn--sm btn--accent is-active" data-format-filter="all"><?php echo esc_html( tropa__( 'Все форматы' ) ); ?></button>
				<button type="button" class="btn btn--sm" data-format-filter="weekend"><?php echo esc_html( tropa__( 'На выходные (1–2 дня)' ) ); ?></button>
				<button type="button" class="btn btn--sm" data-format-filter="mountains"><?php echo esc_html( tropa__( 'Большие горы (5–10 дней)' ) ); ?></button>
				<button type="button" class="btn btn--sm" data-format-filter="summit"><?php echo esc_html( tropa__( 'Восхождения' ) ); ?></button>
			</div>
			<?php if ( have_posts() ) : ?>
				<div class="grid grid--3" data-format-grid>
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
