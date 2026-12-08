<?php
/**
 * Single project.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$id     = get_the_ID();
	$items  = nmd_media_items( $id );
	$cover  = nmd_cover( $id );
	$terms  = get_the_terms( $id, 'nmd_category' );
	$cat    = $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
	$mats   = get_the_terms( $id, 'nmd_material' );
	$title  = preg_replace( '/\s+—\s+Selected Work$/', '', get_the_title() );
	$facts  = array_filter(
		array(
			'Category' => $cat ? '<a href="' . esc_url( get_term_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>' : '',
			'Location' => esc_html( get_post_meta( $id, '_nmd_location', true ) ),
			'Year'     => esc_html( get_post_meta( $id, '_nmd_year', true ) ),
			'Type'     => esc_html( ucfirst( (string) get_post_meta( $id, '_nmd_sector', true ) ) ),
			'Material' => $mats && ! is_wp_error( $mats ) ? esc_html( implode( ', ', wp_list_pluck( $mats, 'name' ) ) ) : '',
			'Finish'   => esc_html( get_post_meta( $id, '_nmd_finish', true ) ),
		)
	);
	$summary = get_post_meta( $id, '_nmd_summary', true );
	?>
	<article class="project">
		<header class="proj-hero">
			<div class="proj-hero-img" data-parallax-wrap><?php echo nmd_img( $cover, '100vw', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'data-parallax' => '', 'alt' => $cover['alt'] ?? '' ?: nmd_alt_for( $id ) ) ); // phpcs:ignore ?></div>
			<div class="wrap proj-hero-copy">
				<?php nmd_render_breadcrumbs(); ?>
				<h1 data-split><?php echo nmd_split_words( $title ); // phpcs:ignore ?></h1>
				<?php if ( $summary ) : ?><p class="lead" data-reveal><?php echo esc_html( $summary ); ?></p><?php endif; ?>
			</div>
		</header>

		<div class="wrap proj-body">
			<aside class="proj-facts">
				<?php if ( $facts ) : ?>
					<dl>
						<?php foreach ( $facts as $k => $v ) : ?>
							<div><dt class="mono"><?php echo esc_html( $k ); ?></dt><dd><?php echo $v; // phpcs:ignore -- escaped above ?></dd></div>
						<?php endforeach; ?>
						<div><dt class="mono">Media</dt><dd><?php echo count( $items ); ?> photos<?php echo get_post_meta( $id, '_nmd_video', true ) ? ' + video' : ''; ?></dd></div>
					</dl>
				<?php endif; ?>
				<a class="btn hot" href="<?php echo esc_url( nmd_quote_url( array( 'type' => $cat ? $cat->name : '', 'ref' => $title ) ) ); ?>">Quote something similar <?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></a>
				<button type="button" class="btn ghost" data-share data-title="<?php echo esc_attr( $title ); ?>"><?php echo nmd_icon( 'share' ); // phpcs:ignore ?> Share</button>
			</aside>
			<div class="proj-content entry">
				<?php
				$content = trim( get_the_content() );
				if ( $content && wp_strip_all_tags( $content ) !== $summary ) {
					the_content();
				}
				?>
			</div>
		</div>

		<section class="wrap proj-gallery" aria-label="Project photos">
			<ul class="editorial">
				<?php foreach ( $items as $i => $it ) : ?>
					<?php
					$ratio = $it['h'] ? $it['w'] / $it['h'] : 1.3;
					$shape = $ratio > 1.25 ? 'wide' : ( $ratio < .85 ? 'tall' : 'square' );
					?>
					<li class="ed ed-<?php echo esc_attr( $shape ); ?>" data-reveal-img>
						<a href="<?php echo esc_url( 'embed' === $it['type'] ? $it['src'] : ( $it['full'] ?? $it['src'] ) ); ?>" data-lb data-type="<?php echo esc_attr( $it['type'] ); ?>"
							<?php if ( ! empty( $it['srcset'] ) ) : ?>data-srcset="<?php echo esc_attr( $it['srcset'] ); ?>"<?php endif; ?>
							<?php if ( ! empty( $it['embed'] ) ) : ?>data-embed="<?php echo esc_url( $it['embed'] ); ?>"<?php endif; ?>
							data-w="<?php echo (int) $it['w']; ?>" data-h="<?php echo (int) $it['h']; ?>" data-title="<?php echo esc_attr( $title ); ?>" data-cat="<?php echo esc_attr( $cat ? $cat->name : '' ); ?>" data-link="<?php echo esc_url( get_permalink() ); ?>">
							<?php if ( 'image' === $it['type'] ) : ?>
								<?php echo nmd_img( array_merge( $it, array( 'alt' => $it['alt'] ?: nmd_alt_for( $id, $i ) ) ), 'wide' === $shape ? '(min-width: 900px) 90vw, 100vw' : '(min-width: 900px) 45vw, 100vw' ); // phpcs:ignore ?>
							<?php elseif ( 'video' === $it['type'] ) : ?>
								<video src="<?php echo esc_url( $it['src'] ); ?>" muted playsinline loop preload="metadata" data-autoplay-visible></video>
							<?php else : ?>
								<span class="tile-video"><?php echo nmd_icon( 'play' ); // phpcs:ignore ?><span>Watch video</span></span>
							<?php endif; ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>

		<?php
		$prev = get_adjacent_post( false, '', true );
		$next = get_adjacent_post( false, '', false );
		$rel  = $cat ? get_posts( array( 'post_type' => 'nmd_project', 'posts_per_page' => 3, 'post__not_in' => array( $id ), 'tax_query' => array( array( 'taxonomy' => 'nmd_category', 'terms' => $cat->term_id ) ) ) ) : array();
		if ( count( $rel ) < 3 ) {
			$rel = array_merge( $rel, get_posts( array( 'post_type' => 'nmd_project', 'posts_per_page' => 3 - count( $rel ), 'post__not_in' => array_merge( array( $id ), wp_list_pluck( $rel, 'ID' ) ), 'orderby' => 'rand' ) ) );
		}
		?>
		<nav class="wrap proj-pn" aria-label="More projects">
			<?php if ( $prev ) : ?><a href="<?php echo esc_url( get_permalink( $prev ) ); ?>" rel="prev"><span class="mono">← Previous</span><?php echo esc_html( preg_replace( '/\s+—\s+Selected Work$/', '', get_the_title( $prev ) ) ); ?></a><?php else : ?><span></span><?php endif; ?>
			<?php if ( $next ) : ?><a href="<?php echo esc_url( get_permalink( $next ) ); ?>" rel="next"><span class="mono">Next →</span><?php echo esc_html( preg_replace( '/\s+—\s+Selected Work$/', '', get_the_title( $next ) ) ); ?></a><?php endif; ?>
		</nav>

		<?php if ( $rel ) : ?>
			<section class="band related" aria-labelledby="rel-h">
				<div class="wrap">
					<h2 id="rel-h">More work</h2>
					<ul class="pgrid">
						<?php foreach ( $rel as $r ) : ?>
							<?php $rc = nmd_cover( $r->ID ); $rt = get_the_terms( $r->ID, 'nmd_category' ); ?>
							<li class="pcard"><a href="<?php echo esc_url( get_permalink( $r ) ); ?>">
								<div class="pcard-img"><?php echo nmd_img( $rc, '(min-width: 900px) 33vw, 100vw', array( 'alt' => $rc['alt'] ?? '' ?: nmd_alt_for( $r->ID ) ) ); // phpcs:ignore ?></div>
								<div class="pcard-meta"><span class="mono"><?php echo esc_html( $rt && ! is_wp_error( $rt ) ? $rt[0]->name : '' ); ?></span><h3><?php echo esc_html( preg_replace( '/\s+—\s+Selected Work$/', '', get_the_title( $r ) ) ); ?></h3></div>
							</a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endif; ?>
	</article>
	<?php
endwhile;
get_template_part( 'template-parts/lightbox' );
get_footer();
