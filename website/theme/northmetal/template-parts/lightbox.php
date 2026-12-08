<?php
/**
 * Lightbox shell (populated by JS).
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="lb" role="dialog" aria-modal="true" aria-label="Photo viewer" hidden data-lb-root>
	<div class="lb-top">
		<p class="lb-count mono" data-lb-count></p>
		<div class="lb-tools">
			<button type="button" data-lb-play aria-label="Slideshow" aria-pressed="false"><?php echo nmd_icon( 'play' ); // phpcs:ignore ?></button>
			<button type="button" data-lb-zoom aria-label="Zoom"><?php echo nmd_icon( 'zoom' ); // phpcs:ignore ?></button>
			<button type="button" data-lb-share aria-label="Share"><?php echo nmd_icon( 'share' ); // phpcs:ignore ?></button>
			<button type="button" data-lb-close aria-label="Close"><?php echo nmd_icon( 'close' ); // phpcs:ignore ?></button>
		</div>
	</div>
	<div class="lb-stage" data-lb-stage></div>
	<button type="button" class="lb-nav lb-prev" data-lb-prev aria-label="Previous photo"><?php echo nmd_icon( 'prev' ); // phpcs:ignore ?></button>
	<button type="button" class="lb-nav lb-next" data-lb-next aria-label="Next photo"><?php echo nmd_icon( 'next' ); // phpcs:ignore ?></button>
	<div class="lb-bottom">
		<div class="lb-cap"><span class="mono" data-lb-cat></span><strong data-lb-title></strong></div>
		<div class="lb-actions">
			<a class="btn ghost btn-sm" data-lb-link href="#">View project</a>
			<a class="btn hot btn-sm" data-lb-quote href="<?php echo esc_url( nmd_quote_url() ); ?>">Quote something like this</a>
		</div>
	</div>
	<div class="lb-thumbs" data-lb-thumbs></div>
	<p class="sr" aria-live="polite" data-lb-live></p>
</div>
