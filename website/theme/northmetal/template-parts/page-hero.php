<?php
/**
 * Inner page hero. $args: kicker, title, lead, image (media item).
 */
defined( 'ABSPATH' ) || exit;
$a = wp_parse_args( $args, array( 'kicker' => '', 'title' => get_the_title(), 'lead' => '', 'image' => null ) );
?>
<header class="phero<?php echo $a['image'] ? ' has-img' : ''; ?>">
	<?php if ( $a['image'] ) : ?>
		<div class="phero-img" aria-hidden="true"><?php echo nmd_img( $a['image'], '100vw', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => '' ) ); // phpcs:ignore ?></div>
	<?php endif; ?>
	<div class="wrap phero-inner">
		<?php nmd_render_breadcrumbs(); ?>
		<?php if ( $a['kicker'] ) : ?><p class="mono label" data-reveal><?php echo esc_html( $a['kicker'] ); ?></p><?php endif; ?>
		<h1 data-split><?php echo nmd_split_words( $a['title'] ); // phpcs:ignore ?></h1>
		<?php if ( $a['lead'] ) : ?><p class="lead" data-reveal><?php echo esc_html( $a['lead'] ); ?></p><?php endif; ?>
	</div>
</header>
