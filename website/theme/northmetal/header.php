<?php
/**
 * Site header.
 */
defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?> class="no-js">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<script>document.documentElement.classList.replace('no-js','js');</script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<header class="site-head" data-head>
	<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( nmd_opt( 'brand_short' ) ); ?> — Home">
		<img src="<?php echo esc_url( NMD_URI . '/assets/img/logo-sm.webp' ); ?>" width="40" height="48" alt="" class="brand-logo">
		<span class="brand-word"><b>NORTH METAL</b><span>DESIGN</span></span>
	</a>
	<nav class="nav" aria-label="Primary">
		<?php nmd_nav( 'primary', 'menu' ); ?>
	</nav>
	<div class="head-actions">
		<?php if ( nmd_opt( 'store_url' ) ) : ?>
			<a class="head-link" href="<?php echo esc_url( nmd_opt( 'store_url' ) ); ?>" rel="noopener"><?php echo nmd_icon( 'bag' ); // phpcs:ignore ?><span><?php echo esc_html( nmd_opt( 'store_label' ) ); ?></span></a>
		<?php endif; ?>
		<a class="btn hot btn-sm magnetic" href="<?php echo esc_url( nmd_quote_url() ); ?>"><span>Request a quote</span></a>
		<button class="burger" type="button" aria-expanded="false" aria-controls="drawer" data-burger><span class="sr">Menu</span><i></i><i></i></button>
	</div>
</header>
<div class="drawer" id="drawer" hidden data-drawer>
	<div class="drawer-inner">
		<nav aria-label="Mobile">
			<?php nmd_nav( 'primary', 'drawer-menu' ); ?>
		</nav>
		<div class="drawer-foot">
			<a class="btn hot" href="<?php echo esc_url( nmd_quote_url() ); ?>">Request a quote <?php echo nmd_icon( 'arrow' ); // phpcs:ignore ?></a>
			<a class="mono" href="<?php echo esc_url( nmd_phone_href() ); ?>"><?php echo esc_html( nmd_opt( 'phone' ) ); ?></a>
			<a class="mono" href="mailto:<?php echo esc_attr( nmd_opt( 'email' ) ); ?>"><?php echo esc_html( nmd_opt( 'email' ) ); ?></a>
			<?php if ( nmd_opt( 'store_url' ) ) : ?><a class="mono" href="<?php echo esc_url( nmd_opt( 'store_url' ) ); ?>">Online store ↗</a><?php endif; ?>
		</div>
	</div>
</div>
<div class="cursor" aria-hidden="true" data-cursor><span></span></div>
<main id="main" tabindex="-1">
