<?php
/**
 * Default page (block editor content).
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$thumb = has_post_thumbnail() ? nmd_cover( get_the_ID() ) : null;
	get_template_part( 'template-parts/page-hero', null, array( 'title' => get_the_title(), 'lead' => has_excerpt() ? get_the_excerpt() : '', 'image' => $thumb ) );
	?>
	<section class="band"><div class="wrap entry narrow"><?php the_content(); ?></div></section>
	<?php
endwhile;
get_footer();
