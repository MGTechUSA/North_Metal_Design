<?php
/**
 * Fallback template.
 */
defined( 'ABSPATH' ) || exit;
get_header();
get_template_part( 'template-parts/page-hero', null, array( 'title' => is_search() ? 'Search: ' . get_search_query() : wp_strip_all_tags( get_the_archive_title() ?: 'Updates' ) ) );
?>
<section class="band"><div class="wrap">
	<?php if ( have_posts() ) : ?>
		<ul class="pgrid">
			<?php while ( have_posts() ) : the_post(); $c = nmd_cover( get_the_ID() ); ?>
				<li class="pcard"><a href="<?php the_permalink(); ?>">
					<?php if ( $c ) : ?><div class="pcard-img"><?php echo nmd_img( $c, '(min-width: 900px) 33vw, 100vw' ); // phpcs:ignore ?></div><?php endif; ?>
					<div class="pcard-meta"><span class="mono"><?php echo esc_html( get_the_date() ); ?></span><h2><?php the_title(); ?></h2><p><?php echo esc_html( get_the_excerpt() ); ?></p></div>
				</a></li>
			<?php endwhile; ?>
		</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p class="lead">Nothing here yet.</p>
	<?php endif; ?>
</div></section>
<?php
get_footer();
