<?php
/**
 * Services overview.
 */
defined( 'ABSPATH' ) || exit;
get_header();
get_template_part( 'template-parts/page-hero', null, array( 'kicker' => '— Services', 'title' => 'Design. Fabrication. Installation.', 'lead' => 'One team takes your project from the first sketch to the finished piece in your space.' ) );
?>
<section class="band svc-list">
	<div class="wrap">
		<?php
		$i = 0;
		while ( have_posts() ) :
			the_post();
			$img = nmd_cover( get_the_ID() );
			?>
			<article class="svc-row<?php echo $i % 2 ? ' is-flip' : ''; ?>">
				<div class="svc-img" data-reveal-img><?php echo nmd_img( $img, '(min-width: 900px) 50vw, 100vw' ); // phpcs:ignore ?></div>
				<div class="svc-copy">
					<p class="mono"><?php echo esc_html( get_post_meta( get_the_ID(), '_nmd_kicker', true ) ); ?></p>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p class="lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<ul class="ticks">
						<?php foreach ( nmd_lines( get_post_meta( get_the_ID(), '_nmd_includes', true ) ) as $line ) : ?>
							<li><?php echo nmd_icon( 'check' ); // phpcs:ignore ?><?php echo esc_html( $line ); ?></li>
						<?php endforeach; ?>
					</ul>
					<a class="link-arrow" href="<?php the_permalink(); ?>">Learn more <?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></a>
				</div>
			</article>
			<?php
			$i++;
		endwhile;
		?>
	</div>
</section>
<?php get_template_part( 'template-parts/quote-teaser' ); ?>
<?php
get_footer();
