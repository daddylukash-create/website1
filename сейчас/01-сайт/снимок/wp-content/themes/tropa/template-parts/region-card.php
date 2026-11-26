<?php
/** Карточка направления. $args: term, wide. */
defined( 'ABSPATH' ) || exit;
$term = $args['term'] ?? null;
if ( ! $term instanceof WP_Term ) {
	return;
}
$img   = function_exists( 'tropa_region_image_url' ) ? tropa_region_image_url( $term ) : tropa_theme_illustration( $term->slug );
$count = (int) $term->count;
foreach ( get_term_children( $term->term_id, 'tropa_region' ) as $child_id ) {
	$child = get_term( $child_id, 'tropa_region' );
	$count += $child && ! is_wp_error( $child ) ? (int) $child->count : 0;
}
?>
<a class="region-card reveal<?php echo ! empty( $args['wide'] ) ? ' region-card--wide' : ''; ?>" href="<?php echo esc_url( get_term_link( $term ) ); ?>">
	<img src="<?php echo esc_url( $img ); ?>" alt="" loading="lazy">
	<?php if ( $count ) : ?><span class="region-card__tag"><?php echo esc_html( $count . ' ' . ( function_exists( 'tropa_plural' ) ? tropa_plural( $count, 'тур', 'тура', 'туров' ) : 'тур.' ) ); ?></span><?php endif; ?>
	<h3><?php echo esc_html( $term->name ); ?></h3>
	<?php if ( $term->description ) : ?><p><?php echo esc_html( wp_trim_words( $term->description, 14 ) ); ?></p><?php endif; ?>
</a>
