<?php
/**
 * Testimonials — rendered only when real testimonials exist.
 */
defined( 'ABSPATH' ) || exit;
$items = get_posts( array( 'post_type' => 'nmd_testimonial', 'posts_per_page' => 8, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
if ( ! $items ) {
	return;
}
?>
<section class="band quotes" aria-labelledby="q-h">
	<div class="wrap">
		<p class="mono label">— Clients</p>
		<h2 id="q-h" class="sr">What clients say</h2>
		<div class="quote-track" data-quotes>
			<?php foreach ( $items as $t ) : ?>
				<figure class="quote">
					<blockquote><?php echo wp_kses_post( wpautop( $t->post_content ) ); ?></blockquote>
					<figcaption class="mono">
						<?php echo esc_html( get_post_meta( $t->ID, '_nmd_author', true ) ?: $t->post_title ); ?>
						<?php if ( get_post_meta( $t->ID, '_nmd_context', true ) ) : ?> · <?php echo esc_html( get_post_meta( $t->ID, '_nmd_context', true ) ); ?><?php endif; ?>
						<?php if ( get_post_meta( $t->ID, '_nmd_source', true ) ) : ?> · <a href="<?php echo esc_url( get_post_meta( $t->ID, '_nmd_source', true ) ); ?>" rel="noopener" target="_blank">source</a><?php endif; ?>
					</figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>
