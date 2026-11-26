<?php
/** Карточка тура. Ожидает глобальный $post (внутри цикла). */
defined( 'ABSPATH' ) || exit;
$tid   = get_the_ID();
$price = (int) get_post_meta( $tid, 'tropa_price_from', true );
$days  = (int) get_post_meta( $tid, 'tropa_days', true );
$dist  = (string) get_post_meta( $tid, 'tropa_distance', true );
$diff  = (int) get_post_meta( $tid, 'tropa_difficulty', true );
$elev  = (string) get_post_meta( $tid, 'tropa_elevation', true );
$types = get_the_terms( $tid, 'tropa_tour_type' );
$deps  = tropa_tour_departures( $tid );
$next  = $deps ? tropa_departure_data( $deps[0] ) : null;
$format_cat = 'mountains';
if ( $days > 0 && $days <= 3 ) {
	$format_cat = 'weekend';
} elseif ( $diff >= 4 ) {
	$format_cat = 'summit';
}
if ( $types && ! is_wp_error( $types ) ) {
	foreach ( $types as $t_term ) {
		if ( in_array( $t_term->slug, array( 'voskhozhdeniya', 'alpinism', 'climb' ), true ) ) {
			$format_cat = 'summit';
		} elseif ( in_array( $t_term->slug, array( 'vykhodnye', 'pvd', 'weekend' ), true ) ) {
			$format_cat = 'weekend';
		}
	}
}
?>
<article class="tour-card reveal" data-tour-format="<?php echo esc_attr( $format_cat ); ?>" data-tour-difficulty="<?php echo (int) $diff; ?>" data-tour-days="<?php echo (int) $days; ?>">
	<a class="tour-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<img src="<?php echo esc_url( tropa_tour_image_url( $tid ) ); ?>" alt="" loading="lazy">
		<?php if ( $types && ! is_wp_error( $types ) ) : ?><span class="tour-card__type"><?php echo esc_html( $types[0]->name ); ?></span><?php endif; ?>
	</a>
	<div class="tour-card__body">
		<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<ul class="chips">
			<?php if ( $days ) : ?><li class="chip"><?php echo esc_html( $days . ' ' . ( function_exists( 'tropa_plural' ) ? tropa_plural( $days, 'день', 'дня', 'дней' ) : 'дн.' ) ); ?></li><?php endif; ?>
			<?php if ( $dist ) : ?><li class="chip"><?php echo esc_html( $dist ); ?></li><?php endif; ?>
			<?php if ( $elev ) : ?><li class="chip"><?php echo esc_html( $elev ); ?></li><?php endif; ?>
			<?php echo function_exists( 'tropa_difficulty_html' ) ? tropa_difficulty_html( $diff ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в функции. ?>
		</ul>
		<?php if ( has_excerpt() ) : ?><p class="muted" style="margin:0;font-size:15px"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
		<div class="tour-card__foot">
			<?php if ( $price ) : ?><span class="price"><?php echo esc_html( tropa__( 'от' ) ); ?> <?php echo esc_html( tropa_money( $price ) ); ?></span><?php endif; ?>
			<?php if ( $next ) : ?>
				<span class="muted" style="font-size:14px"><?php echo esc_html( tropa__( 'Ближайший:' ) ); ?> <?php echo esc_html( tropa_date_range( $next['start'], $next['end'] ) ); ?></span>
			<?php else : ?>
				<span class="muted" style="font-size:14px"><?php echo esc_html( tropa__( 'Даты уточняются' ) ); ?></span>
			<?php endif; ?>
		</div>
	</div>
</article>
