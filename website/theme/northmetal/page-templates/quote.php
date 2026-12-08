<?php
/**
 * Template Name: Quote request
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	get_template_part( 'template-parts/page-hero', null, array( 'kicker' => '— Free estimate', 'title' => 'Request a quote', 'lead' => 'Three short steps. Add photos, sketches or plans if you have them — the more we see, the more precise the estimate.' ) );
	?>
	<section class="band quote">
		<div class="wrap quote-grid">
			<?php get_template_part( 'template-parts/quote-form' ); ?>
			<aside class="quote-aside">
				<h2 class="mono">What happens next</h2>
				<ol class="numbered">
					<li><span class="mono">01</span>We review your request and files.</li>
					<li><span class="mono">02</span>We call you to talk through the details and, if needed, schedule a visit to measure.</li>
					<li><span class="mono">03</span>You receive a design proposal and estimate.</li>
				</ol>
				<p class="mono"><?php echo esc_html( nmd_opt( 'response_promise' ) ); ?></p>
				<p>Prefer to call? <a href="<?php echo esc_url( nmd_phone_href() ); ?>"><?php echo esc_html( nmd_opt( 'phone' ) ); ?></a></p>
			</aside>
		</div>
	</section>
	<?php
endwhile;
get_footer();
