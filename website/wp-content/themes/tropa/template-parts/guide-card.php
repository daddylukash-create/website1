<?php
/** Карточка гида со ссылкой на его страницу с календарём. */
defined( 'ABSPATH' ) || exit;
$role = (string) get_post_meta( get_the_ID(), 'tropa_role', true );
?>
<a class="guide-card reveal" href="<?php echo esc_url( get_permalink() ); ?>">
	<?php tropa_guide_photo( get_post() ); ?>
	<div class="guide-card__body">
		<h3><?php the_title(); ?></h3>
		<?php if ( $role ) : ?><div class="guide-card__role"><?php echo esc_html( $role ); ?></div><?php endif; ?>
		<?php if ( has_excerpt() ) : ?><p><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
	</div>
</a>
