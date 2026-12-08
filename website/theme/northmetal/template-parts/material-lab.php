<?php
/**
 * Interactive 3D material sampler. $args['compact'] for the home teaser.
 */
defined( 'ABSPATH' ) || exit;
$mats    = get_posts( array( 'post_type' => 'nmd_material_item', 'posts_per_page' => 12, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
$compact = ! empty( $args['compact'] );
if ( ! $mats ) {
	return;
}
?>
<section class="band matlab<?php echo $compact ? ' is-compact' : ''; ?>" id="materials-lab" aria-labelledby="mat-h" data-matlab>
	<div class="wrap matlab-grid">
		<div class="matlab-copy">
			<p class="mono label">— Material lab</p>
			<h2 id="mat-h">Feel the finish<br>before it’s made.</h2>
			<p class="lead">Turn the sample, change the light. Every project starts with choosing the right metal and the right finish.</p>
			<div class="mat-tabs" role="tablist" aria-label="Materials">
				<?php foreach ( $mats as $i => $m ) : ?>
					<button type="button" role="tab" class="mat-tab" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>" data-shader="<?php echo esc_attr( get_post_meta( $m->ID, '_nmd_shader', true ) ?: 'steel' ); ?>" data-i="<?php echo (int) $i; ?>"><?php echo esc_html( $m->post_title ); ?></button>
				<?php endforeach; ?>
			</div>
			<?php foreach ( $mats as $i => $m ) : ?>
				<div class="mat-info" data-mat-info="<?php echo (int) $i; ?>" <?php echo $i ? 'hidden' : ''; ?>>
					<p><?php echo esc_html( $m->post_excerpt ); ?></p>
					<?php $props = nmd_lines( get_post_meta( $m->ID, '_nmd_props', true ) ); ?>
					<?php if ( $props ) : ?>
						<ul class="ticks"><?php foreach ( $props as $pr ) : ?><li><?php echo nmd_icon( 'check' ); // phpcs:ignore ?><?php echo esc_html( $pr ); ?></li><?php endforeach; ?></ul>
					<?php endif; ?>
					<?php if ( get_post_meta( $m->ID, '_nmd_finish', true ) ) : ?><p class="mono">Finishes · <?php echo esc_html( get_post_meta( $m->ID, '_nmd_finish', true ) ); ?></p><?php endif; ?>
				</div>
			<?php endforeach; ?>
			<?php if ( $compact ) : ?>
				<a class="link-arrow" href="<?php echo esc_url( nmd_page_url( 'page-templates/materials.php', '/materials/' ) ); ?>">All materials <?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></a>
			<?php endif; ?>
		</div>
		<div class="matlab-view">
			<canvas data-mat-canvas aria-label="Rotating 3D sample of the selected material" role="img"></canvas>
			<div class="mat-lights mono" role="group" aria-label="Lighting">
				<button type="button" data-light="studio" aria-pressed="true">Studio</button>
				<button type="button" data-light="daylight" aria-pressed="false">Daylight</button>
				<button type="button" data-light="warm" aria-pressed="false">Warm interior</button>
			</div>
			<p class="mono mat-hint">Drag to rotate</p>
		</div>
	</div>
</section>
