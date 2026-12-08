<?php
/**
 * Site footer.
 */
defined( 'ABSPATH' ) || exit;
?>
</main>
<footer class="site-foot" data-foot>
	<div class="foot-cta wrap">
		<p class="mono">Have a project in mind?</p>
		<a class="foot-big" href="<?php echo esc_url( nmd_quote_url() ); ?>" data-weld-link>
			<span>Let’s build it</span><?php echo nmd_icon( 'arrow-ul' ); // phpcs:ignore ?>
		</a>
	</div>
	<div class="foot-grid wrap">
		<div class="foot-brand">
			<img src="<?php echo esc_url( NMD_URI . '/assets/img/logo-sm.webp' ); ?>" width="96" height="116" alt="<?php echo esc_attr( nmd_opt( 'company_name' ) ); ?> logo" loading="lazy">
			<p><?php echo esc_html( nmd_opt( 'tagline' ) ); ?></p>
			<?php if ( nmd_opt( 'founded' ) ) : ?><p class="mono">Since <?php echo esc_html( nmd_opt( 'founded' ) ); ?> · Grand Prairie, Texas</p><?php endif; ?>
		</div>
		<div>
			<h2 class="foot-h">Visit</h2>
			<address>
				<a href="https://www.google.com/maps/search/?api=1&amp;query=<?php echo rawurlencode( nmd_address_line() ); ?>" rel="noopener" target="_blank"><?php echo esc_html( nmd_opt( 'street' ) ); ?><br><?php echo esc_html( nmd_opt( 'city' ) . ', ' . nmd_opt( 'state' ) . ' ' . nmd_opt( 'zip' ) ); ?></a>
			</address>
			<p class="foot-hours"><?php echo nl2br( esc_html( nmd_opt( 'hours' ) ) ); ?></p>
		</div>
		<div>
			<h2 class="foot-h">Talk</h2>
			<p><a href="<?php echo esc_url( nmd_phone_href() ); ?>"><?php echo esc_html( nmd_opt( 'phone' ) ); ?></a><br><a href="mailto:<?php echo esc_attr( nmd_opt( 'email' ) ); ?>"><?php echo esc_html( nmd_opt( 'email' ) ); ?></a></p>
			<ul class="socials">
				<?php foreach ( nmd_socials() as $k => $s ) : ?>
					<li><a href="<?php echo esc_url( $s['url'] ); ?>" rel="noopener" target="_blank" aria-label="<?php echo esc_attr( $s['label'] ); ?>"><?php echo nmd_icon( $k ); // phpcs:ignore ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div>
			<h2 class="foot-h">Explore</h2>
			<?php nmd_nav( 'footer', 'foot-menu' ); ?>
			<?php if ( nmd_opt( 'store_url' ) ) : ?><p><a href="<?php echo esc_url( nmd_opt( 'store_url' ) ); ?>" rel="noopener">Online store ↗</a></p><?php endif; ?>
		</div>
	</div>
	<div class="foot-base wrap mono">
		<span>© <?php echo esc_html( gmdate( 'Y' ) . ' ' . nmd_opt( 'company_name' ) ); ?></span>
		<?php if ( get_privacy_policy_url() ) : ?><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">Privacy</a><?php endif; ?>
		<button type="button" class="to-top" data-top>Back to top ↑</button>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
