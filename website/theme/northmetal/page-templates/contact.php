<?php
/**
 * Template Name: Contact
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	get_template_part( 'template-parts/page-hero', null, array( 'kicker' => '— Contact', 'title' => 'Let’s talk metal.', 'lead' => nmd_opt( 'response_promise' ) ) );
	$map = 'https://maps.google.com/maps?q=' . rawurlencode( nmd_opt( 'map_query' ) ) . '&t=m&z=14&output=embed&iwloc=near';
	?>
	<section class="band contact">
		<div class="wrap contact-grid">
			<div class="contact-info">
				<a class="cinfo" href="<?php echo esc_url( nmd_phone_href() ); ?>"><?php echo nmd_icon( 'phone' ); // phpcs:ignore ?><span><span class="mono">Call</span><?php echo esc_html( nmd_opt( 'phone' ) ); ?></span></a>
				<a class="cinfo" href="mailto:<?php echo esc_attr( nmd_opt( 'email' ) ); ?>"><?php echo nmd_icon( 'mail' ); // phpcs:ignore ?><span><span class="mono">Write</span><?php echo esc_html( nmd_opt( 'email' ) ); ?></span></a>
				<a class="cinfo" href="https://www.google.com/maps/search/?api=1&amp;query=<?php echo rawurlencode( nmd_address_line() ); ?>" target="_blank" rel="noopener"><?php echo nmd_icon( 'pin' ); // phpcs:ignore ?><span><span class="mono">Visit</span><?php echo esc_html( nmd_address_line() ); ?></span></a>
				<div class="cinfo"><?php echo nmd_icon( 'clock' ); // phpcs:ignore ?><span><span class="mono">Hours</span><?php echo nl2br( esc_html( nmd_opt( 'hours' ) ) ); ?></span></div>
				<ul class="socials">
					<?php foreach ( nmd_socials() as $k => $s ) : ?>
						<li><a href="<?php echo esc_url( $s['url'] ); ?>" rel="noopener" target="_blank" aria-label="<?php echo esc_attr( $s['label'] ); ?>"><?php echo nmd_icon( $k ); // phpcs:ignore ?></a></li>
					<?php endforeach; ?>
				</ul>
				<div class="map" data-map="<?php echo esc_url( $map ); ?>">
					<button type="button" class="btn ghost btn-sm" data-map-load><?php echo nmd_icon( 'pin' ); // phpcs:ignore ?> Show map</button>
				</div>
			</div>
			<div class="contact-form">
				<h2>Send us a message</h2>
				<p>Planning a project? The <a href="<?php echo esc_url( nmd_quote_url() ); ?>">quote request</a> lets you add photos and plans.</p>
				<?php get_template_part( 'template-parts/contact-form' ); ?>
			</div>
		</div>
	</section>
	<?php
endwhile;
get_footer();
