<?php
/**
 * Template Name: Materials
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	get_template_part( 'template-parts/page-hero', null, array( 'kicker' => '— Materials', 'title' => 'Steel, aluminum, brass — and the right finish.', 'lead' => 'The materials we work with are chosen for strength, character and appearance — the foundation of both functional and decorative projects.' ) );
	get_template_part( 'template-parts/material-lab' );
	$examples = get_posts( array( 'post_type' => 'nmd_project', 'posts_per_page' => 6, 'tax_query' => array( array( 'taxonomy' => 'nmd_material', 'operator' => 'EXISTS' ) ) ) );
	if ( $examples ) :
		?>
		<section class="band">
			<div class="wrap">
				<div class="split-head"><p class="mono label">— In practice</p><h2>Material, applied.</h2></div>
				<ul class="pgrid">
					<?php foreach ( $examples as $e ) : ?>
						<?php $c = nmd_cover( $e->ID ); $m = get_the_terms( $e->ID, 'nmd_material' ); ?>
						<li class="pcard"><a href="<?php echo esc_url( get_permalink( $e ) ); ?>">
							<div class="pcard-img"><?php echo nmd_img( $c, '(min-width: 900px) 33vw, 100vw', array( 'alt' => nmd_alt_for( $e->ID ) ) ); // phpcs:ignore ?></div>
							<div class="pcard-meta"><span class="mono"><?php echo esc_html( $m && ! is_wp_error( $m ) ? implode( ' · ', wp_list_pluck( $m, 'name' ) ) : '' ); ?></span><h3><?php echo esc_html( get_the_title( $e ) ); ?></h3><p><?php echo esc_html( get_post_meta( $e->ID, '_nmd_summary', true ) ); ?></p></div>
						</a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>
	<?php if ( trim( get_the_content() ) ) : ?><section class="band"><div class="wrap entry narrow"><?php the_content(); ?></div></section><?php endif; ?>
	<?php
endwhile;
get_template_part( 'template-parts/quote-teaser' );
get_footer();
