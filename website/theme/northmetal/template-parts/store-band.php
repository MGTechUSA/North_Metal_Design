<?php
/**
 * Online store integration (links out to the existing store; optional featured products).
 */
defined( 'ABSPATH' ) || exit;
$url = nmd_opt( 'store_url' );
if ( ! $url ) {
	return;
}
$products = array();
foreach ( nmd_lines( nmd_opt( 'shopify_featured' ) ) as $line ) {
	$p = array_map( 'trim', explode( '|', $line ) );
	if ( count( $p ) >= 2 ) {
		$products[] = array( 'title' => $p[0], 'url' => $p[1], 'img' => $p[2] ?? '' );
	}
}
?>
<section class="band store" aria-labelledby="store-h">
	<div class="wrap store-grid">
		<div>
			<p class="mono label">— Online store</p>
			<h2 id="store-h">Ready-made pieces,<br>same shop.</h2>
			<p class="lead">Browse North Metal Design products in our online store.</p>
			<a class="btn hot magnetic" href="<?php echo esc_url( $url ); ?>" rel="noopener"><?php echo nmd_icon( 'bag' ); // phpcs:ignore ?> Visit the store</a>
		</div>
		<?php if ( $products ) : ?>
			<ul class="store-products">
				<?php foreach ( $products as $p ) : ?>
					<li><a href="<?php echo esc_url( $p['url'] ); ?>" rel="noopener">
						<?php if ( $p['img'] ) : ?><img src="<?php echo esc_url( $p['img'] ); ?>" alt="" loading="lazy" width="400" height="400"><?php endif; ?>
						<span><?php echo esc_html( $p['title'] ); ?></span>
					</a></li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<a class="store-plate" href="<?php echo esc_url( $url ); ?>" rel="noopener" aria-hidden="true" tabindex="-1">
				<span class="mono"><?php echo esc_html( preg_replace( '~^https?://~', '', $url ) ); ?></span>
				<strong>Shop</strong>
			</a>
		<?php endif; ?>
	</div>
</section>
