<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
<main id="main">
	<section class="section" style="padding-top:48px">
		<div class="container">
			<h1><?php the_title(); ?></h1>
			<div class="content"><?php the_content(); ?></div>
		</div>
	</section>
</main>
	<?php
endwhile;
get_footer();
