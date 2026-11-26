<?php
/** Новость. */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
<main id="main">
	<article class="section article" style="padding-top:48px">
		<div class="container">
			<nav class="breadcrumbs muted" aria-label="<?php echo esc_attr( tropa__( 'Навигация' ) ); ?>">
				<?php if ( tropa_news_url() ) : ?><a href="<?php echo esc_url( tropa_news_url() ); ?>"><?php echo esc_html( tropa__( 'Новости' ) ); ?></a> · <?php endif; ?>
				<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time>
			</nav>
			<h1 class="article__title"><?php the_title(); ?></h1>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="article__media"><?php the_post_thumbnail( 'large' ); ?></div>
			<?php endif; ?>
			<div class="content"><?php the_content(); ?></div>
			<?php tropa_news_actions(); ?>
			<?php get_template_part( 'template-parts/tg-strip' ); ?>
		</div>
	</article>
</main>
	<?php
endwhile;
get_footer();
