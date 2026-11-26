<?php
/** Карточка новости. */
defined( 'ABSPATH' ) || exit;
$rel = function_exists( 'tropa_news_related' ) ? tropa_news_related( get_the_ID() ) : null;
?>
<a class="post-card reveal" href="<?php the_permalink(); ?>">
	<div class="post-card__media">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php the_post_thumbnail( 'tropa-card', array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
		<?php else : ?>
			<img src="<?php echo esc_url( tropa_theme_illustration() ); ?>" alt="" loading="lazy">
		<?php endif; ?>
	</div>
	<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y' ) ); ?></time>
	<h3><?php the_title(); ?></h3>
	<?php if ( $rel ) : ?>
		<span class="post-card__tour"><?php echo esc_html( tropa__( 'Есть открытая запись' ) ); ?></span>
	<?php endif; ?>
</a>
