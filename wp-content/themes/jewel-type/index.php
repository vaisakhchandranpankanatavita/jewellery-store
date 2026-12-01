<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<div class="wrap page-body">
		<h1><?php the_title(); ?></h1>
		<?php the_content(); ?>
	</div>
	<?php
endwhile;
get_footer();
