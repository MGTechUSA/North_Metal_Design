<?php
/**
 * Template Name: Safe Closet
 */
defined( 'ABSPATH' ) || exit;
get_header();
$img = nmd_site_image( 'safe_closet' );
while ( have_posts() ) :
	the_post();
	?>
	<section class="sc-hero" data-sc>
		<div class="sc-stage">
			<div class="sc-door" aria-hidden="true">
				<div class="sc-door-l"></div><div class="sc-door-r"></div>
				<div class="sc-inside"><?php echo nmd_img( $img, '100vw', array( 'alt' => '' ) ); // phpcs:ignore ?></div>
			</div>
			<div class="wrap sc-copy">
				<?php nmd_render_breadcrumbs(); ?>
				<p class="mono label">— Signature solution</p>
				<h1 data-split><?php echo nmd_split_words( 'Safe Closet' ); // phpcs:ignore ?></h1>
				<p class="lead" data-reveal>A security-focused room integrated into your home. It looks like a closet. It’s built like a shelter.</p>
				<div class="hero-ctas" data-reveal><a class="btn hot" href="<?php echo esc_url( nmd_quote_url( array( 'type' => 'Safe Closet' ) ) ); ?>">Free consultation</a><a class="btn ghost" href="#how">How it’s built</a></div>
			</div>
		</div>
	</section>
	<section class="band">
		<div class="wrap narrow">
			<p class="lead">Safe Closet is a custom, security-focused solution integrated into the home. It can be planned for a new build or adapted to an existing closet — such as a master bedroom closet — combining discreet design with everyday functionality, without changing the way your home looks.</p>
		</div>
	</section>
	<section class="band sc-layers" id="how" aria-labelledby="sc-h">
		<div class="wrap">
			<div class="split-head"><p class="mono label">— How it’s built</p><h2 id="sc-h">Layer by layer.</h2></div>
			<ol class="layers" data-layers>
				<li><span class="mono">01 · Structure</span><h3>Steel posts and anchors</h3><p>Fixed to the concrete slab and foundation, with reinforced internal steel panels.</p></li>
				<li><span class="mono">02 · Insulation</span><h3>Foam core</h3><p>Helps with temperature regulation and noise reduction.</p></li>
				<li><span class="mono">03 · Walls</span><h3>Plywood + structural drywall</h3><p>Thick layered walls behind a normal-looking interior.</p></li>
				<li><span class="mono">04 · Finish</span><h3>Nothing to see</h3><p>A discreet interior finish with no visible metal.</p></li>
				<li><span class="mono">05 · Entry</span><h3>Custom door</h3><p>A customized door with reinforced locking.</p></li>
			</ol>
		</div>
	</section>
	<section class="band">
		<div class="wrap">
			<div class="split-head"><p class="mono label">— Process</p><h2>From consultation to install.</h2></div>
			<ul class="value-grid">
				<li><span class="mono">01</span><h3>Consultation</h3><p>We visit, listen and assess the space — new construction or an existing home.</p></li>
				<li><span class="mono">02</span><h3>Design</h3><p>We design the room around your closet, your routine and your home.</p></li>
				<li><span class="mono">03</span><h3>Installation</h3><p>Our team builds and finishes it in place.</p></li>
			</ul>
			<?php if ( trim( get_the_content() ) ) : ?><div class="entry narrow"><?php the_content(); ?></div><?php endif; ?>
		</div>
	</section>
	<section class="band teaser">
		<div class="wrap">
			<h2>Talk to us about your Safe Closet.</h2>
			<p class="lead">Free quote and consultation.</p>
			<div class="hero-ctas"><a class="btn hot btn-lg" href="<?php echo esc_url( nmd_quote_url( array( 'type' => 'Safe Closet' ) ) ); ?>">Request a consultation</a><a class="btn ghost btn-lg" href="<?php echo esc_url( nmd_phone_href() ); ?>"><?php echo esc_html( nmd_opt( 'phone' ) ); ?></a></div>
		</div>
	</section>
	<?php
endwhile;
get_footer();
