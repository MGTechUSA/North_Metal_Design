<?php
/**
 * Theme setup, assets and front-end cleanup.
 */
defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'northmetal', NMD_DIR . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'custom-logo', array( 'height' => 270, 'width' => 228, 'flex-height' => true, 'flex-width' => true ) );
		remove_theme_support( 'core-block-patterns' );

		register_nav_menus(
			array(
				'primary' => 'Menú principal',
				'footer'  => 'Menú del pie de página',
				'legal'   => 'Enlaces legales',
			)
		);

		add_image_size( 'nmd-card', 900, 1125, false );
		add_image_size( 'nmd-wide', 1800, 1200, false );
		add_image_size( 'nmd-full', 2560, 2560, false );
		add_image_size( 'nmd-thumb', 480, 480, false );

		add_editor_style( 'assets/editor.css' );
	}
);

/**
 * Larger JPEG/WebP quality for craft photography and allow WebP/AVIF output.
 */
add_filter( 'wp_editor_set_quality', fn() => 82 );
add_filter( 'big_image_size_threshold', fn() => 2560 );
add_filter(
	'image_editor_output_format',
	function ( $formats ) {
		$formats['image/jpeg'] = 'image/webp';
		$formats['image/png']  = 'image/webp';
		return $formats;
	}
);

/**
 * Vite manifest → enqueue.
 */
function nmd_manifest() {
	static $m = null;
	if ( null === $m ) {
		$file = NMD_DIR . '/assets/dist/.vite/manifest.json';
		$m    = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array();
	}
	return $m;
}

function nmd_asset( $entry ) {
	$m = nmd_manifest();
	return $m[ $entry ] ?? null;
}

add_action(
	'wp_enqueue_scripts',
	function () {
		// Kill unneeded core front-end assets.
		wp_dequeue_style( 'classic-theme-styles' );
		wp_dequeue_style( 'global-styles' );
		if ( ! is_singular() || ! has_blocks() ) {
			wp_dequeue_style( 'wp-block-library' );
		}
		wp_deregister_script( 'wp-embed' );

		$main = nmd_asset( 'src/main.js' );
		if ( $main ) {
			foreach ( (array) ( $main['css'] ?? array() ) as $i => $css ) {
				wp_enqueue_style( 'nmd-main-' . $i, NMD_URI . '/assets/dist/' . $css, array(), null );
			}
			wp_enqueue_script( 'nmd-main', NMD_URI . '/assets/dist/' . $main['file'], array(), null, array( 'in_footer' => true, 'strategy' => 'defer' ) );
			wp_localize_script(
				'nmd-main',
				'NMD',
				array(
					'base'      => NMD_URI . '/assets/',
					'dist'      => NMD_URI . '/assets/dist/',
					'rest'      => esc_url_raw( rest_url( 'nmd/v1/' ) ),
					'ajax'      => admin_url( 'admin-post.php' ),
					'turnstile' => nmd_opt( 'turnstile_site' ),
					'maxMb'     => (int) nmd_opt( 'max_upload_mb', 10 ),
					'home'      => home_url( '/' ),
				)
			);
		}
	}
);

add_filter(
	'script_loader_tag',
	function ( $tag, $handle ) {
		if ( 'nmd-main' === $handle ) {
			$tag = str_replace( '<script ', '<script type="module" ', $tag );
		}
		return $tag;
	},
	10,
	2
);

/**
 * Preload the critical fonts and hero texture.
 */
add_action(
	'wp_head',
	function () {
		$m = nmd_manifest();
		foreach ( $m as $item ) {
			foreach ( (array) ( $item['assets'] ?? array() ) as $asset ) {
				if ( preg_match( '/(archivo-latin-wdth-normal|inter-latin-wght-normal)[^\/]*\.woff2$/', $asset ) ) {
					printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( NMD_URI . '/assets/dist/' . $asset ) );
				}
			}
			break;
		}
		printf( '<link rel="icon" href="%s" sizes="32x32">' . "\n", esc_url( NMD_URI . '/assets/img/icon-32.png' ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( NMD_URI . '/assets/img/icon-180.png' ) );
		echo '<meta name="theme-color" content="#0b0c0e">' . "\n";
	},
	2
);

/**
 * Head/feeds cleanup.
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'feed_links_extra', 3 );
add_filter( 'emoji_svg_url', '__return_false' );

add_filter(
	'body_class',
	function ( $classes ) {
		$classes[] = 'nmd';
		if ( is_front_page() ) {
			$classes[] = 'is-home';
		}
		return $classes;
	}
);

/**
 * Menu fallback: default navigation when no menu has been assigned yet.
 */
function nmd_default_menu_items() {
	return array(
		array( 'Work', nmd_page_url( 'page-templates/gallery.php', '/portfolio/' ) ),
		array( 'Services', get_post_type_archive_link( 'nmd_service' ) ?: home_url( '/services/' ) ),
		array( 'Materials', nmd_page_url( 'page-templates/materials.php', '/materials/' ) ),
		array( 'Safe Closet', home_url( '/safe-closet/' ) ),
		array( 'Studio', nmd_page_url( 'page-templates/about.php', '/about-us/' ) ),
		array( 'Contact', nmd_page_url( 'page-templates/contact.php', '/contact-us/' ) ),
	);
}

function nmd_nav( $location, $class ) {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => false,
				'menu_class'     => $class,
				'depth'          => 2,
				'fallback_cb'    => false,
			)
		);
		return;
	}
	echo '<ul class="' . esc_attr( $class ) . '">';
	foreach ( nmd_default_menu_items() as $item ) {
		printf( '<li class="menu-item"><a href="%s">%s</a></li>', esc_url( $item[1] ), esc_html( $item[0] ) );
	}
	echo '</ul>';
}

/**
 * Admin bar banner for staging reviewers.
 */
add_action(
	'wp_footer',
	function () {
		if ( nmd_opt( 'staging_mode' ) && nmd_opt( 'staging_banner' ) && is_user_logged_in() ) {
			echo '<div class="staging-flag" role="note">Versión de revisión · no indexada</div>';
		}
	}
);
