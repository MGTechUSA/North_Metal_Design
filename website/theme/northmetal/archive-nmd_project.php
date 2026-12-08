<?php
/**
 * Portfolio gallery (also used for category pages).
 */
defined( 'ABSPATH' ) || exit;
get_header();

$active   = is_tax( 'nmd_category' ) ? get_queried_object() : null;
$cats     = nmd_categories();
$projects = get_posts(
	array(
		'post_type'      => 'nmd_project',
		'posts_per_page' => 200,
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
	)
);
$photos = array();
$seen   = array();
foreach ( $projects as $p ) {
	$terms = get_the_terms( $p->ID, 'nmd_category' );
	$slugs = $terms && ! is_wp_error( $terms ) ? wp_list_pluck( $terms, 'slug' ) : array();
	$names = $terms && ! is_wp_error( $terms ) ? wp_list_pluck( $terms, 'name' ) : array();
	foreach ( nmd_media_items( $p->ID ) as $i => $it ) {
		$key = $it['full'] ?? $it['src'];
		if ( isset( $seen[ $key . implode( ',', $slugs ) ] ) ) {
			continue;
		}
		$seen[ $key . implode( ',', $slugs ) ] = 1;
		$it['alt']     = $it['alt'] ?: nmd_alt_for( $p->ID, $i );
		$it['project'] = preg_replace( '/\s+—\s+Selected Work$/', '', get_the_title( $p ) );
		$it['link']    = get_permalink( $p );
		$it['cats']    = $slugs;
		$it['catname'] = $names[0] ?? '';
		$photos[]      = $it;
	}
}
$title = $active ? $active->name : 'Portfolio';
$lead  = $active ? ( $active->description ?: 'Custom metal ' . mb_strtolower( $active->name ) . ' by North Metal Design.' ) : 'Every piece here was designed, fabricated and installed by our team. Filter by category, open any photo, and start a quote from what you like.';
get_template_part( 'template-parts/page-hero', null, array( 'kicker' => '— Work', 'title' => $title, 'lead' => $lead ) );
?>
<section class="gallery" data-gallery data-active="<?php echo esc_attr( $active ? $active->slug : 'all' ); ?>" data-base="<?php echo esc_url( get_post_type_archive_link( 'nmd_project' ) ); ?>">
	<div class="gbar" data-gbar>
		<div class="wrap gbar-inner">
			<nav class="filters" aria-label="Filter by category">
				<a href="<?php echo esc_url( get_post_type_archive_link( 'nmd_project' ) ); ?>" class="filter" data-filter="all" <?php echo $active ? '' : 'aria-current="true"'; ?>>All <sup><?php echo count( $photos ); ?></sup></a>
				<?php foreach ( $cats as $t ) : ?>
					<?php $n = count( array_filter( $photos, fn( $ph ) => in_array( $t->slug, $ph['cats'], true ) ) ); ?>
					<a href="<?php echo esc_url( get_term_link( $t ) ); ?>" class="filter" data-filter="<?php echo esc_attr( $t->slug ); ?>" data-title="<?php echo esc_attr( $t->name ); ?>" data-desc="<?php echo esc_attr( $t->description ); ?>" <?php echo ( $active && $active->slug === $t->slug ) ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $t->name ); ?> <sup><?php echo (int) $n; ?></sup></a>
				<?php endforeach; ?>
			</nav>
			<div class="views" role="group" aria-label="View">
				<button type="button" data-view="photos" aria-pressed="true"><?php echo nmd_icon( 'grid' ); // phpcs:ignore ?><span>Photos</span></button>
				<button type="button" data-view="projects" aria-pressed="false"><?php echo nmd_icon( 'zoom' ); // phpcs:ignore ?><span>Projects</span></button>
			</div>
		</div>
	</div>

	<div class="wrap">
		<p class="gcount mono" aria-live="polite" data-gcount></p>
		<ul class="masonry" data-view-panel="photos">
			<?php foreach ( $photos as $i => $ph ) : ?>
				<?php $hidden = $active && ! in_array( $active->slug, $ph['cats'], true ); ?>
				<li class="tile<?php echo 'image' !== $ph['type'] ? ' is-video' : ''; ?>" data-cats="<?php echo esc_attr( implode( ' ', $ph['cats'] ) ); ?>" <?php echo $hidden ? 'hidden' : ''; ?> style="--ar:<?php echo esc_attr( max( 1, $ph['w'] ) . '/' . max( 1, $ph['h'] ) ); ?>">
					<a href="<?php echo esc_url( 'embed' === $ph['type'] ? $ph['src'] : ( $ph['full'] ?? $ph['src'] ) ); ?>"
						data-lb
						data-type="<?php echo esc_attr( $ph['type'] ); ?>"
						<?php if ( ! empty( $ph['srcset'] ) ) : ?>data-srcset="<?php echo esc_attr( $ph['srcset'] ); ?>"<?php endif; ?>
						<?php if ( ! empty( $ph['embed'] ) ) : ?>data-embed="<?php echo esc_url( $ph['embed'] ); ?>"<?php endif; ?>
						data-w="<?php echo (int) $ph['w']; ?>" data-h="<?php echo (int) $ph['h']; ?>"
						data-title="<?php echo esc_attr( $ph['project'] ); ?>"
						data-cat="<?php echo esc_attr( $ph['catname'] ); ?>"
						data-link="<?php echo esc_url( $ph['link'] ); ?>">
						<?php if ( 'image' === $ph['type'] ) : ?>
							<?php echo nmd_img( $ph, '(min-width: 1200px) 25vw, (min-width: 700px) 33vw, 50vw' ); // phpcs:ignore ?>
						<?php else : ?>
							<span class="tile-video"><?php echo nmd_icon( 'play' ); // phpcs:ignore ?><span><?php echo esc_html( $ph['project'] ); ?></span></span>
						<?php endif; ?>
						<span class="tile-cap"><span class="mono"><?php echo esc_html( $ph['catname'] ); ?></span><?php echo esc_html( $ph['project'] ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>

		<ul class="pgrid" data-view-panel="projects" hidden>
			<?php foreach ( $projects as $p ) : ?>
				<?php
				$terms = get_the_terms( $p->ID, 'nmd_category' );
				$slugs = $terms && ! is_wp_error( $terms ) ? wp_list_pluck( $terms, 'slug' ) : array();
				$cover = nmd_cover( $p->ID );
				$count = count( nmd_media_items( $p->ID ) );
				$hide  = $active && ! in_array( $active->slug, $slugs, true );
				?>
				<li class="pcard" data-cats="<?php echo esc_attr( implode( ' ', $slugs ) ); ?>" <?php echo $hide ? 'hidden' : ''; ?>>
					<a href="<?php echo esc_url( get_permalink( $p ) ); ?>">
						<div class="pcard-img"><?php echo nmd_img( $cover, '(min-width: 900px) 33vw, 100vw', array( 'alt' => $cover['alt'] ?? '' ?: nmd_alt_for( $p->ID ) ) ); // phpcs:ignore ?></div>
						<div class="pcard-meta">
							<span class="mono"><?php echo esc_html( $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '' ); ?> · <?php echo (int) $count; ?> photos</span>
							<h2><?php echo esc_html( preg_replace( '/\s+—\s+Selected Work$/', '', get_the_title( $p ) ) ); ?></h2>
							<?php if ( get_post_meta( $p->ID, '_nmd_summary', true ) ) : ?><p><?php echo esc_html( get_post_meta( $p->ID, '_nmd_summary', true ) ); ?></p><?php endif; ?>
						</div>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="gempty" data-gempty hidden>No photos in this category yet.</p>
	</div>
</section>
<?php get_template_part( 'template-parts/quote-teaser' ); ?>
<?php get_template_part( 'template-parts/lightbox' ); ?>
<?php
get_footer();
