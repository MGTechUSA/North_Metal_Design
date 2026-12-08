<?php
/**
 * Template Name: Custom Fence
 */
defined( 'ABSPATH' ) || exit;
get_header();
$fp    = get_posts( array( 'post_type' => 'nmd_project', 'posts_per_page' => 6, 'tax_query' => array( array( 'taxonomy' => 'nmd_category', 'field' => 'slug', 'terms' => 'fences' ) ) ) );
$items = array();
foreach ( $fp as $p ) {
	$items = array_merge( $items, nmd_media_items( $p->ID ) );
}
while ( have_posts() ) :
	the_post();
	get_template_part( 'template-parts/page-hero', null, array( 'kicker' => '— Outdoor', 'title' => 'Custom fences, built by craftsmen.', 'lead' => 'Wood and metal fences designed and installed by our crew — premium privacy solutions, from repairs to full custom installations.', 'image' => $items[0] ?? null ) );
	?>
	<section class="band">
		<div class="wrap">
			<ul class="value-grid">
				<li><span class="mono">01</span><h3>Wood &amp; metal</h3><p>Custom wood and metal fencing designed for your property.</p></li>
				<li><span class="mono">02</span><h3>Privacy</h3><p>Premium privacy solutions for homes and businesses.</p></li>
				<li><span class="mono">03</span><h3>Repair to install</h3><p>From repairs to complete custom installations.</p></li>
			</ul>
			<?php if ( trim( get_the_content() ) ) : ?><div class="entry narrow"><?php the_content(); ?></div><?php endif; ?>
		</div>
	</section>
	<?php if ( count( $items ) > 1 ) : ?>
		<section class="wrap proj-gallery" aria-label="Fence photos">
			<ul class="editorial">
				<?php foreach ( array_slice( $items, 1 ) as $i => $it ) : ?>
					<?php if ( 'image' !== $it['type'] ) { continue; } $ratio = $it['h'] ? $it['w'] / $it['h'] : 1.3; $shape = $ratio > 1.25 ? 'wide' : ( $ratio < .85 ? 'tall' : 'square' ); ?>
					<li class="ed ed-<?php echo esc_attr( $shape ); ?>" data-reveal-img>
						<a href="<?php echo esc_url( $it['full'] ); ?>" data-lb data-type="image" data-srcset="<?php echo esc_attr( $it['srcset'] ); ?>" data-w="<?php echo (int) $it['w']; ?>" data-h="<?php echo (int) $it['h']; ?>" data-title="Custom fence" data-cat="Fences" data-link="<?php echo esc_url( get_permalink() ); ?>">
							<?php echo nmd_img( array_merge( $it, array( 'alt' => $it['alt'] ?: 'Custom fence by North Metal Design, photo ' . ( $i + 2 ) ) ), '(min-width: 900px) 45vw, 100vw' ); // phpcs:ignore ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
	<section class="band teaser">
		<div class="wrap">
			<h2>Get a free fence quote.</h2>
			<div class="hero-ctas"><a class="btn hot btn-lg" href="<?php echo esc_url( nmd_quote_url( array( 'type' => 'Fences' ) ) ); ?>">Book a consultation</a><a class="btn ghost btn-lg" href="<?php echo esc_url( nmd_phone_href() ); ?>"><?php echo esc_html( nmd_opt( 'phone' ) ); ?></a></div>
		</div>
	</section>
	<?php
endwhile;
get_template_part( 'template-parts/lightbox' );
get_footer();
