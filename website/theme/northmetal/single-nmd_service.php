<?php
/**
 * Single service.
 */
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$id    = get_the_ID();
	$items = nmd_media_items( $id );
	get_template_part(
		'template-parts/page-hero',
		null,
		array(
			'kicker' => get_post_meta( $id, '_nmd_kicker', true ),
			'title'  => get_the_title(),
			'lead'   => get_the_excerpt(),
			'image'  => $items[0] ?? null,
		)
	);
	$includes = nmd_lines( get_post_meta( $id, '_nmd_includes', true ) );
	?>
	<section class="band">
		<div class="wrap svc-detail">
			<div class="entry"><?php the_content(); ?></div>
			<?php if ( $includes ) : ?>
				<aside class="svc-includes">
					<h2 class="mono">What’s included</h2>
					<ol class="numbered">
						<?php foreach ( $includes as $n => $line ) : ?>
							<li><span class="mono"><?php echo esc_html( sprintf( '%02d', $n + 1 ) ); ?></span><?php echo esc_html( $line ); ?></li>
						<?php endforeach; ?>
					</ol>
					<a class="btn hot" href="<?php echo esc_url( nmd_quote_url( array( 'service' => get_the_title() ) ) ); ?>"><?php echo esc_html( get_post_meta( $id, '_nmd_cta', true ) ?: 'Get a free estimate' ); ?> <?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></a>
				</aside>
			<?php endif; ?>
		</div>
	</section>
	<?php if ( count( $items ) > 1 ) : ?>
		<section class="wrap proj-gallery" aria-label="<?php echo esc_attr( get_the_title() ); ?> photos">
			<ul class="editorial">
				<?php foreach ( array_slice( $items, 1 ) as $i => $it ) : ?>
					<?php if ( 'image' !== $it['type'] ) { continue; } $ratio = $it['h'] ? $it['w'] / $it['h'] : 1.3; $shape = $ratio > 1.25 ? 'wide' : ( $ratio < .85 ? 'tall' : 'square' ); ?>
					<li class="ed ed-<?php echo esc_attr( $shape ); ?>" data-reveal-img>
						<a href="<?php echo esc_url( $it['full'] ); ?>" data-lb data-type="image" data-srcset="<?php echo esc_attr( $it['srcset'] ); ?>" data-w="<?php echo (int) $it['w']; ?>" data-h="<?php echo (int) $it['h']; ?>" data-title="<?php echo esc_attr( get_the_title() ); ?>" data-cat="Service" data-link="<?php echo esc_url( get_permalink() ); ?>">
							<?php echo nmd_img( array_merge( $it, array( 'alt' => $it['alt'] ?: get_the_title() . ' — North Metal Design, photo ' . ( $i + 2 ) ) ), '(min-width: 900px) 45vw, 100vw' ); // phpcs:ignore ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
	<?php
	$others = get_posts( array( 'post_type' => 'nmd_service', 'posts_per_page' => 6, 'post__not_in' => array( $id ), 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	if ( $others ) :
		?>
		<section class="band">
			<div class="wrap">
				<h2>Other services</h2>
				<ul class="svc-mini">
					<?php foreach ( $others as $o ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $o ) ); ?>"><span class="mono"><?php echo esc_html( get_post_meta( $o->ID, '_nmd_kicker', true ) ); ?></span><strong><?php echo esc_html( $o->post_title ); ?></strong><?php echo nmd_icon( 'arrow-ul' ); // phpcs:ignore ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>
	<?php
endwhile;
get_template_part( 'template-parts/lightbox' );
get_template_part( 'template-parts/quote-teaser' );
get_footer();
