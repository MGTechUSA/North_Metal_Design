<?php
/**
 * Template Name: About / Studio
 */
defined( 'ABSPATH' ) || exit;
get_header();
$team  = get_posts( array( 'post_type' => 'nmd_member', 'posts_per_page' => 50, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
$photo = nmd_site_image( 'team_photo' );
$noe   = nmd_site_image( 'noe_photo' );
while ( have_posts() ) :
	the_post();
	get_template_part( 'template-parts/page-hero', null, array( 'kicker' => '— The studio', 'title' => 'Trust, loyalty, responsibility — in steel.', 'lead' => 'North Metal Design LLC is a metal design and fabrication company in Grand Prairie, Texas.', 'image' => $photo ) );
	?>
	<section class="band about-story">
		<div class="wrap about-grid">
			<div class="about-img" data-reveal-img><?php echo nmd_img( $noe, '(min-width: 900px) 45vw, 100vw' ); // phpcs:ignore ?></div>
			<div>
				<p class="mono label">— Our story</p>
				<h2><?php echo nmd_opt( 'founded' ) ? 'Since ' . esc_html( nmd_opt( 'founded' ) ) . '.' : 'Our story.'; ?></h2>
				<p class="lead">
					<?php
					printf(
						'North Metal Design began in %s. Its founder and owner, %s, has worked on large-scale projects across Texas — and built a company around three values: trust, loyalty and responsibility.',
						esc_html( nmd_opt( 'founded' ) ),
						esc_html( nmd_opt( 'founder' ) )
					);
					?>
				</p>
				<p>We offer end-to-end service — design, fabrication and installation — so the same team that draws your project is the one that builds it and fits it in your space.</p>
				<div class="entry"><?php the_content(); ?></div>
			</div>
		</div>
	</section>

	<section class="band values">
		<div class="wrap">
			<ul class="value-grid">
				<li><span class="mono">01</span><h3>Trust</h3><p>Clear communication from the first sketch to the final install.</p></li>
				<li><span class="mono">02</span><h3>Loyalty</h3><p>We stand behind the people we build for, before and after the install.</p></li>
				<li><span class="mono">03</span><h3>Responsibility</h3><p>We own the result — design, fabrication and installation under one roof.</p></li>
			</ul>
		</div>
	</section>

	<?php if ( $team ) : ?>
		<section class="band team" id="team" aria-labelledby="team-h">
			<div class="wrap">
				<div class="split-head"><p class="mono label">— Team</p><h2 id="team-h">The people behind the arc.</h2></div>
				<ul class="team-grid">
					<?php foreach ( $team as $m ) : ?>
						<?php $img = nmd_cover( $m->ID ); ?>
						<li class="member">
							<div class="member-img"><?php echo nmd_img( $img, '(min-width: 900px) 25vw, 50vw', array( 'alt' => $m->post_title ) ); // phpcs:ignore ?></div>
							<h3><?php echo esc_html( $m->post_title ); ?></h3>
							<p class="mono"><?php echo esc_html( get_post_meta( $m->ID, '_nmd_role', true ) ); ?></p>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<section class="band visit">
		<div class="wrap visit-grid">
			<div><p class="mono label">— Visit the shop</p><h2><?php echo esc_html( nmd_opt( 'street' ) ); ?><br><?php echo esc_html( nmd_opt( 'city' ) . ', ' . nmd_opt( 'state' ) . ' ' . nmd_opt( 'zip' ) ); ?></h2></div>
			<div><p class="lead"><?php echo nl2br( esc_html( nmd_opt( 'hours' ) ) ); ?></p><a class="btn ghost" href="<?php echo esc_url( nmd_page_url( 'page-templates/contact.php', '/contact-us/' ) ); ?>">Contact us <?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></a></div>
		</div>
	</section>
	<?php
endwhile;
get_template_part( 'template-parts/quote-teaser' );
get_footer();
