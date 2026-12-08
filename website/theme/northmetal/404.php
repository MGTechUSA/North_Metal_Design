<?php
/**
 * 404.
 */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<section class="e404">
	<div class="wrap">
		<p class="mono label">Error 404 · Part not found</p>
		<h1 class="e404-num" aria-label="404"><span>4</span><span>0</span><span>4</span></h1>
		<p class="lead">This page isn’t on the shop floor. It may have moved when we rebuilt the site.</p>
		<div class="hero-ctas">
			<a class="btn hot" href="<?php echo esc_url( home_url( '/' ) ); ?>">Back home</a>
			<a class="btn ghost" href="<?php echo esc_url( get_post_type_archive_link( 'nmd_project' ) ); ?>">Browse the portfolio</a>
		</div>
	</div>
</section>
<?php
get_footer();
