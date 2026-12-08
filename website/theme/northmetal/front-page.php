<?php
/**
 * Home — "Forged Precision".
 */
defined( 'ABSPATH' ) || exit;
get_header();

$featured = get_posts(
	array(
		'post_type'      => 'nmd_project',
		'posts_per_page' => 8,
		'meta_key'       => '_nmd_featured',
		'meta_value'     => '1',
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
	)
);
$services = get_posts( array( 'post_type' => 'nmd_service', 'posts_per_page' => 6, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
$cats     = nmd_categories();
$hero_vid = (int) nmd_opt( 'hero_video' );
$line_img = $featured ? nmd_cover( $featured[0]->ID ) : null;
foreach ( $featured as $f ) {
	if ( has_term( 'railings', 'nmd_category', $f ) ) {
		$line_img = nmd_cover( $f->ID );
		break;
	}
}
?>

<section class="hero" id="hero" data-hero aria-label="North Metal Design">
	<div class="hero-stage">
		<div class="hero-fallback" aria-hidden="true">
			<img src="<?php echo esc_url( NMD_URI . '/assets/img/banner.webp' ); ?>" alt="" width="2400" height="1636" fetchpriority="high" decoding="async">
		</div>
		<?php if ( $hero_vid ) : ?>
			<video class="hero-video" src="<?php echo esc_url( wp_get_attachment_url( $hero_vid ) ); ?>" muted playsinline loop autoplay preload="metadata" aria-hidden="true"></video>
		<?php endif; ?>
		<canvas class="hero-gl" aria-hidden="true" data-hero-gl></canvas>
		<canvas class="hero-sparks" aria-hidden="true" data-sparks></canvas>
		<div class="hero-logo" data-hero-logo>
			<img src="<?php echo esc_url( NMD_URI . '/assets/img/logo.webp' ); ?>" width="745" height="902" alt="North Metal Design® logo" fetchpriority="high">
		</div>
		<div class="hero-copy wrap">
			<p class="kicker mono" data-reveal><?php echo esc_html( nmd_opt( 'hero_kicker' ) ); ?></p>
			<h1 class="hero-title" data-split><?php echo nmd_split_words( nmd_opt( 'hero_title' ) ); // phpcs:ignore ?></h1>
			<div class="hero-side">
				<p class="hero-sub" data-reveal><?php echo esc_html( nmd_opt( 'hero_sub' ) ); ?></p>
				<div class="hero-ctas" data-reveal>
					<a class="btn hot magnetic" href="<?php echo esc_url( get_post_type_archive_link( 'nmd_project' ) ); ?>">See the work <?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></a>
					<a class="btn ghost magnetic" href="<?php echo esc_url( nmd_quote_url() ); ?>">Request a quote</a>
				</div>
			</div>
		</div>
		<div class="hero-meta mono" aria-hidden="true">
			<span data-hero-status>Arc ready</span>
			<span>Grand Prairie · Texas</span>
		</div>
		<button class="hero-skip mono" type="button" data-hero-skip>Skip intro</button>
		<div class="scroll-cue mono" aria-hidden="true"><i></i>Scroll</div>
	</div>
</section>

<section class="band manifesto" aria-label="Studio statement">
	<div class="wrap">
		<p class="mono label">— The studio</p>
		<p class="manifesto-text" data-manifesto>No templates. No pre-made designs. Every railing, screen, wall and table we make starts as a line on paper and ends as steel in your space — designed, fabricated and installed by one team in Grand Prairie, Texas.</p>
	</div>
</section>

<section class="lts" id="process" data-lts aria-label="From line to steel">
	<div class="lts-stage">
		<div class="lts-visual">
			<svg class="lts-bp" viewBox="0 0 1000 620" aria-hidden="true" data-bp></svg>
			<div class="lts-photo" data-lts-photo>
				<?php echo nmd_img( $line_img, '(min-width: 900px) 60vw, 100vw', array( 'alt' => $line_img['alt'] ?? 'Finished railing' ) ); // phpcs:ignore ?>
			</div>
			<div class="lts-edge" data-lts-edge aria-hidden="true"></div>
		</div>
		<ol class="lts-steps">
			<li class="step is-on" data-step><span class="mono">01 / Design</span><h3>A line on paper</h3><p>We listen, measure the space and draw. Sketches and renderings, materials and finishes — reviewed with you before anything is cut.</p></li>
			<li class="step" data-step><span class="mono">02 / Fabricate</span><h3>Cut, formed, welded</h3><p>Built from scratch in our shop: laser cutting, press brake forming and clean, precise welding.</p></li>
			<li class="step" data-step><span class="mono">03 / Finish</span><h3>Finished to last</h3><p>Powder coat, brushed or raw — the finish is chosen with you during design.</p></li>
			<li class="step" data-step><span class="mono">04 / Install</span><h3>Steel in your space</h3><p>We deliver and install what we build, so the piece is fitted by the people who made it.</p></li>
		</ol>
		<div class="lts-progress" aria-hidden="true"><span data-lts-bar></span></div>
	</div>
</section>

<?php if ( $featured ) : ?>
<section class="work-reel" id="work" data-reel aria-labelledby="work-h">
	<div class="reel-head wrap">
		<p class="mono label">— Selected work</p>
		<h2 id="work-h" data-split><?php echo nmd_split_words( 'Built, not bought.' ); // phpcs:ignore ?></h2>
		<a class="link-arrow" href="<?php echo esc_url( get_post_type_archive_link( 'nmd_project' ) ); ?>">Full portfolio <?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></a>
	</div>
	<div class="reel-track" data-reel-track>
		<?php foreach ( $featured as $i => $p ) : ?>
			<?php
			$cover = nmd_cover( $p->ID );
			$terms = get_the_terms( $p->ID, 'nmd_category' );
			?>
			<article class="reel-card" style="--i:<?php echo (int) $i; ?>">
				<a href="<?php echo esc_url( get_permalink( $p ) ); ?>" class="reel-link">
					<div class="reel-img" data-parallax><?php echo nmd_img( $cover, '(min-width: 900px) 40vw, 85vw', array( 'alt' => $cover['alt'] ?: nmd_alt_for( $p->ID ) ) ); // phpcs:ignore ?></div>
					<div class="reel-meta">
						<span class="mono"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?> · <?php echo esc_html( $terms && ! is_wp_error( $terms ) ? $terms[0]->name : 'Project' ); ?></span>
						<h3><?php echo esc_html( preg_replace( '/\s+—\s+Selected Work$/', '', get_the_title( $p ) ) ); ?></h3>
					</div>
				</a>
			</article>
		<?php endforeach; ?>
		<a class="reel-card reel-more" href="<?php echo esc_url( get_post_type_archive_link( 'nmd_project' ) ); ?>">
			<span class="mono">Portfolio</span><strong>See every project</strong><?php echo nmd_icon( 'arrow-ul' ); // phpcs:ignore ?>
		</a>
	</div>
</section>
<?php endif; ?>

<?php if ( $cats ) : ?>
<section class="band cat-index" aria-labelledby="cats-h" data-cat-index>
	<div class="wrap">
		<div class="split-head">
			<p class="mono label">— What we make</p>
			<h2 id="cats-h">Index of work</h2>
		</div>
		<ul class="cat-list">
			<?php foreach ( $cats as $i => $t ) : ?>
				<?php $c = nmd_term_cover( $t->term_id ); ?>
				<li>
					<a href="<?php echo esc_url( get_term_link( $t ) ); ?>" data-cat-img="<?php echo esc_url( $c['src'] ?? '' ); ?>">
						<span class="mono"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
						<span class="cat-name"><?php echo esc_html( $t->name ); ?></span>
						<?php $pc = nmd_term_photo_count( $t->term_id ); ?><span class="mono cat-count"><?php echo (int) $pc; ?> <?php echo 1 === $pc ? 'photo' : 'photos'; ?></span>
						<?php echo nmd_icon( 'arrow-ul', 'cat-arrow' ); // phpcs:ignore ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<div class="cat-float" aria-hidden="true" data-cat-float><img alt="" src="data:image/gif;base64,R0lGODlhAQABAAAAACw=" width="360" height="450"></div>
</section>
<?php endif; ?>

<?php if ( $services ) : ?>
<section class="band services-stack" aria-labelledby="svc-h">
	<div class="wrap">
		<div class="split-head">
			<p class="mono label">— Services</p>
			<h2 id="svc-h" data-split><?php echo nmd_split_words( 'One team, start to finish.' ); // phpcs:ignore ?></h2>
		</div>
		<div class="stack">
			<?php foreach ( $services as $i => $s ) : ?>
				<?php $img = nmd_cover( $s->ID ); ?>
				<article class="stack-card" style="--i:<?php echo (int) $i; ?>">
					<div class="stack-copy">
						<p class="mono"><?php echo esc_html( get_post_meta( $s->ID, '_nmd_kicker', true ) ); ?></p>
						<h3><a href="<?php echo esc_url( get_permalink( $s ) ); ?>"><?php echo esc_html( get_the_title( $s ) ); ?></a></h3>
						<p><?php echo esc_html( get_the_excerpt( $s ) ); ?></p>
						<ul class="ticks">
							<?php foreach ( array_slice( nmd_lines( get_post_meta( $s->ID, '_nmd_includes', true ) ), 0, 4 ) as $line ) : ?>
								<li><?php echo nmd_icon( 'check' ); // phpcs:ignore ?><?php echo esc_html( $line ); ?></li>
							<?php endforeach; ?>
						</ul>
						<a class="link-arrow" href="<?php echo esc_url( get_permalink( $s ) ); ?>">Explore <?php echo esc_html( get_the_title( $s ) ); ?> <?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></a>
					</div>
					<div class="stack-img"><?php echo nmd_img( $img, '(min-width: 900px) 45vw, 100vw' ); // phpcs:ignore ?></div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php get_template_part( 'template-parts/material-lab', null, array( 'compact' => true ) ); ?>

<section class="band duo" aria-label="Signature solutions">
	<div class="wrap duo-grid">
		<?php
		$sc = nmd_site_image( 'safe_closet' );
		$fp = get_posts( array( 'post_type' => 'nmd_project', 'posts_per_page' => 1, 'tax_query' => array( array( 'taxonomy' => 'nmd_category', 'field' => 'slug', 'terms' => 'fences' ) ) ) );
		$fc = $fp ? nmd_cover( $fp[0]->ID ) : null;
		?>
		<a class="duo-card" href="<?php echo esc_url( home_url( '/safe-closet/' ) ); ?>">
			<div class="duo-img"><?php echo nmd_img( $sc, '(min-width: 900px) 45vw, 100vw' ); // phpcs:ignore ?></div>
			<div class="duo-copy"><p class="mono">Signature solution</p><h3>Safe Closet</h3><p>A reinforced secure room built discreetly into your home — it looks like a closet, it works like a shelter.</p><span class="link-arrow">Discover Safe Closet <?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></span></div>
		</a>
		<a class="duo-card" href="<?php echo esc_url( home_url( '/custom-fence/' ) ); ?>">
			<div class="duo-img"><?php echo nmd_img( $fc, '(min-width: 900px) 45vw, 100vw' ); // phpcs:ignore ?></div>
			<div class="duo-copy"><p class="mono">Outdoor</p><h3>Custom Fences</h3><p>Wood and metal fences designed and installed by our crew — from repairs to complete custom installations.</p><span class="link-arrow">See fences <?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></span></div>
		</a>
	</div>
</section>

<?php get_template_part( 'template-parts/studio-band' ); ?>
<?php get_template_part( 'template-parts/testimonials' ); ?>
<?php get_template_part( 'template-parts/store-band' ); ?>
<?php get_template_part( 'template-parts/quote-teaser' ); ?>

<?php
get_footer();
