<?php
/**
 * Template Name: Контакты
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
<main id="main">
	<section class="section" style="padding-top:48px;padding-bottom:0">
		<div class="container">
			<h1><?php the_title(); ?></h1>
			<div class="lead content"><?php the_content(); ?></div>
		</div>
	</section>
	<?php tropa_request_section( array( 'title' => tropa__( 'Напишите нам' ), 'lead' => tropa__( 'Ответим на вопросы, поможем выбрать тур и подготовиться к нему.' ) ) ); ?>
	<?php
	$legal = array_filter(
		array(
			tropa_theme_opt( 'legal_name' ),
			tropa_theme_opt( 'legal_inn' ) ? tropa__( 'ИНН' ) . ' ' . tropa_theme_opt( 'legal_inn' ) : '',
			tropa_theme_opt( 'legal_ogrn' ) ? tropa__( 'ОГРН' ) . ' ' . tropa_theme_opt( 'legal_ogrn' ) : '',
		)
	);
	if ( $legal ) :
		?>
		<section class="section" style="padding-top:40px"><div class="container"><h2 style="font-size:22px"><?php echo esc_html( tropa__( 'Реквизиты' ) ); ?></h2><p class="muted"><?php echo esc_html( implode( ', ', $legal ) ); ?></p></div></section>
	<?php endif; ?>
</main>
	<?php
endwhile;
get_footer();
