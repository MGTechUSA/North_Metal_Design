<?php
/**
 * Quick-start quote chooser → prefilled quote form.
 */
defined( 'ABSPATH' ) || exit;
$cats = nmd_categories();
?>
<section class="band teaser" aria-labelledby="teaser-h">
	<div class="wrap">
		<p class="mono label">— Start a project</p>
		<h2 id="teaser-h" data-split><?php echo nmd_split_words( 'What are we building?' ); // phpcs:ignore ?></h2>
		<ul class="chips">
			<?php foreach ( $cats as $t ) : ?>
				<li><a class="chip" href="<?php echo esc_url( nmd_quote_url( array( 'type' => $t->name ) ) ); ?>"><?php echo esc_html( $t->name ); ?></a></li>
			<?php endforeach; ?>
			<li><a class="chip" href="<?php echo esc_url( nmd_quote_url( array( 'type' => 'Safe Closet' ) ) ); ?>">Safe Closet</a></li>
			<li><a class="chip chip-hot" href="<?php echo esc_url( nmd_quote_url( array( 'type' => 'Something else' ) ) ); ?>">Something else →</a></li>
		</ul>
		<p class="mono teaser-alt">Prefer to talk? <a href="<?php echo esc_url( nmd_phone_href() ); ?>"><?php echo esc_html( nmd_opt( 'phone' ) ); ?></a> · <?php echo esc_html( str_replace( "\n", ' · ', nmd_opt( 'hours' ) ) ); ?></p>
	</div>
</section>
