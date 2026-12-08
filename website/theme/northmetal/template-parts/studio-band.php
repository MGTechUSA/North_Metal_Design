<?php
/**
 * Studio / team band with optional verified stats.
 */
defined( 'ABSPATH' ) || exit;
$photo = nmd_site_image( 'team_new' ) ?: nmd_site_image( 'team_photo' );
$stats = nmd_stats();
?>
<section class="band studio" aria-labelledby="studio-h">
	<div class="studio-photo" data-parallax-wrap>
		<?php echo nmd_img( $photo, '100vw', array( 'data-parallax' => '' ) ); // phpcs:ignore ?>
	</div>
	<div class="wrap studio-copy">
		<p class="mono label">— The people</p>
		<h2 id="studio-h">A family shop with<br>an industrial backbone.</h2>
		<p class="lead">
			<?php
			if ( nmd_opt( 'founded' ) ) {
				printf( 'Founded in %s by %s, North Metal Design builds custom metalwork for homes and businesses across Texas from our shop in Grand Prairie.', esc_html( nmd_opt( 'founded' ) ), esc_html( nmd_opt( 'founder' ) ) );
			} else {
				echo 'North Metal Design builds custom metalwork for homes and businesses across Texas from our shop in Grand Prairie.';
			}
			?>
		</p>
		<?php if ( $stats ) : ?>
			<dl class="stats">
				<?php foreach ( $stats as $s ) : ?>
					<div><dt class="mono"><?php echo esc_html( $s['label'] ); ?></dt><dd data-count><?php echo esc_html( $s['value'] ); ?></dd></div>
				<?php endforeach; ?>
			</dl>
		<?php elseif ( nmd_opt( 'founded' ) ) : ?>
			<dl class="stats">
				<div><dt class="mono">Founded</dt><dd data-count><?php echo esc_html( nmd_opt( 'founded' ) ); ?></dd></div>
				<div><dt class="mono">Years shaping metal</dt><dd data-count><?php echo (int) nmd_years_since_founded(); ?></dd></div>
				<div><dt class="mono">Design → Install</dt><dd>1 team</dd></div>
			</dl>
		<?php endif; ?>
		<a class="btn ghost" href="<?php echo esc_url( nmd_page_url( 'page-templates/about.php', '/about-us/' ) ); ?>">Meet the team <?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></a>
	</div>
</section>
