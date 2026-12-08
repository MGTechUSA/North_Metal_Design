<?php
/**
 * Helpers shared across templates.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Default company data. Only facts published on the current northmetaldesign.com
 * are used here; everything is editable in "North Metal → Ajustes".
 */
function nmd_defaults() {
	return array(
		// Company.
		'company_name'    => 'North Metal Design LLC',
		'brand_short'     => 'North Metal Design',
		'tagline'         => 'We forge your ideas in metal.',
		'founded'         => '2003',
		'founder'         => 'Noé Ramírez',
		'phone'           => '(682) 282-7221',
		'email'           => 'shop@northmetaldesign.com',
		'street'          => '2125 W Pioneer Pkwy, Suite D2',
		'city'            => 'Grand Prairie',
		'state'           => 'TX',
		'zip'             => '75051',
		'country'         => 'US',
		'hours'           => "Mon–Fri · 8:00 AM – 5:00 PM\nSaturday · by appointment",
		'hours_schema'    => 'Mo-Fr 08:00-17:00',
		'service_area'    => 'Dallas–Fort Worth and Texas',
		'response_promise'=> 'We reply to every inquiry within one business day.',
		'map_query'       => '2125 W Pioneer Pkwy D2, Grand Prairie, TX',
		// Social / platforms.
		'store_url'       => 'https://shop.northmetaldesign.com',
		'store_label'     => 'Shop',
		'facebook'        => 'https://www.facebook.com/northmetaldesignllc',
		'instagram'       => 'https://www.instagram.com/northmetaldesignllc',
		'tiktok'          => 'https://www.tiktok.com/@northmetaldesignllc',
		'threads'         => 'https://www.threads.com/@northmetaldesignllc',
		'youtube'         => '',
		'linkedin'        => '',
		'google_reviews'  => '',
		// Hero.
		'hero_kicker'     => 'Welding · Fabrication · Installation — Grand Prairie, Texas',
		'hero_title'      => 'Forged with precision.',
		'hero_sub'        => 'Custom metal design, fabrication and installation — from the first sketch to the finished piece in your space.',
		'hero_video'      => 0,
		// Stats (disabled until confirmed).
		'stats_enabled'   => 0,
		'stats'           => "",
		// Forms.
		'lead_recipients' => 'shop@northmetaldesign.com',
		'quote_recipients'=> 'shop@northmetaldesign.com',
		'autoreply'       => 1,
		'turnstile_site'  => '',
		'turnstile_secret'=> '',
		'max_upload_mb'   => 10,
		// Analytics.
		'ga4_id'          => '',
		'meta_pixel'      => '',
		'gsc_verification'=> '',
		// Staging / visibility.
		'staging_mode'    => 1,
		'staging_banner'  => 1,
		// Integrations.
		'shopify_featured'=> '',
		'legacy_redirects'=> 1,
	);
}

/**
 * Read a theme option.
 *
 * @param string $key     Option key.
 * @param mixed  $default Fallback.
 */
function nmd_opt( $key, $default = null ) {
	static $opts = null;
	if ( null === $opts ) {
		$opts = wp_parse_args( (array) get_option( 'nmd_options', array() ), nmd_defaults() );
	}
	if ( isset( $opts[ $key ] ) && '' !== $opts[ $key ] ) {
		return $opts[ $key ];
	}
	return null !== $default ? $default : ( $opts[ $key ] ?? '' );
}

function nmd_reset_opt_cache() {
	// Options are cached statically per request; nothing persistent to reset.
}

function nmd_phone_href() {
	return 'tel:+1' . preg_replace( '/\D+/', '', nmd_opt( 'phone' ) );
}

function nmd_address_line() {
	return sprintf( '%s, %s, %s %s', nmd_opt( 'street' ), nmd_opt( 'city' ), nmd_opt( 'state' ), nmd_opt( 'zip' ) );
}

function nmd_years_since_founded() {
	$f = (int) nmd_opt( 'founded' );
	return $f ? (int) gmdate( 'Y' ) - $f : 0;
}

/**
 * Parsed stats lines: "value|label" per line.
 */
function nmd_stats() {
	if ( ! nmd_opt( 'stats_enabled' ) ) {
		return array();
	}
	$out = array();
	foreach ( preg_split( '/\r?\n/', (string) nmd_opt( 'stats' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( count( $parts ) >= 2 && '' !== $parts[0] ) {
			$out[] = array( 'value' => $parts[0], 'label' => $parts[1] );
		}
	}
	return $out;
}

function nmd_socials() {
	$map = array(
		'instagram'      => 'Instagram',
		'facebook'       => 'Facebook',
		'tiktok'         => 'TikTok',
		'threads'        => 'Threads',
		'youtube'        => 'YouTube',
		'linkedin'       => 'LinkedIn',
		'google_reviews' => 'Google',
	);
	$out = array();
	foreach ( $map as $k => $label ) {
		$url = nmd_opt( $k );
		if ( $url ) {
			$out[ $k ] = array( 'url' => $url, 'label' => $label );
		}
	}
	return $out;
}

/**
 * Inline SVG icon set (stroke icons, 24px grid).
 */
function nmd_icon( $name, $class = '' ) {
	$paths = array(
		'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'arrow-ul'  => '<path d="M7 17 17 7M8 7h9v9"/>',
		'close'     => '<path d="M6 6l12 12M18 6 6 18"/>',
		'prev'      => '<path d="M15 6l-6 6 6 6"/>',
		'next'      => '<path d="M9 6l6 6-6 6"/>',
		'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		'pin'       => '<path d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'zoom'      => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4M11 8v6M8 11h6"/>',
		'grid'      => '<rect x="4" y="4" width="7" height="7"/><rect x="13" y="4" width="7" height="7"/><rect x="4" y="13" width="7" height="7"/><rect x="13" y="13" width="7" height="7"/>',
		'play'      => '<path d="M8 5v14l11-7z"/>',
		'share'     => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.2 10.8 7.6-3.6M8.2 13.2l7.6 3.6"/>',
		'upload'    => '<path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>',
		'check'     => '<path d="m5 12 5 5 9-10"/>',
		'bag'       => '<path d="M5 8h14l-1 12H6zM9 8V6a3 3 0 0 1 6 0v2"/>',
		'menu'      => '<path d="M4 8h16M4 16h16"/>',
		'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.3" cy="6.7" r=".6" fill="currentColor"/>',
		'facebook'  => '<path d="M14 21v-8h3l.5-3.5H14V7.6c0-1 .4-1.7 1.8-1.7h1.8V2.8A24 24 0 0 0 15 2.6c-2.6 0-4.4 1.6-4.4 4.5v2.4H7.7V13h2.9v8"/>',
		'tiktok'    => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5M14 3c.4 2.6 2.2 4.4 5 4.6"/>',
		'threads'   => '<path d="M16.5 11.2c-.3-2.6-2-3.9-4.4-3.9-1.8 0-3.2.8-3.9 2.1M16.5 11.2c-3.6-.6-7 .2-6.8 2.6.2 2 3.4 2.4 5 .9 1.1-1 1.6-2.4 1.8-3.5zm0 0c2.3.9 3 2.9 2.2 4.8C17.6 18.6 15.2 20 12 20c-4.6 0-8-3-8-8s3.4-8 8-8c3.6 0 6.2 1.8 7.3 4.6"/>',
		'youtube'   => '<rect x="2.5" y="5.5" width="19" height="13" rx="3.5"/><path d="m10 9.5 5 2.5-5 2.5z"/>',
		'linkedin'  => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 10v7M8 7v.01M12 17v-4a2 2 0 0 1 4 0v4M12 10v7"/>',
		'google_reviews' => '<path d="M20 12.2c0-.6-.1-1.2-.2-1.7H12v3.3h4.5a4 4 0 0 1-1.7 2.6v2.1h2.8c1.6-1.5 2.4-3.7 2.4-6.3z"/><path d="M12 20.5c2.3 0 4.2-.8 5.6-2l-2.8-2.1c-.8.5-1.7.8-2.8.8a4.9 4.9 0 0 1-4.6-3.4H4.5v2.2A8.5 8.5 0 0 0 12 20.5z"/><path d="M7.4 13.8a5 5 0 0 1 0-3.4V8.2H4.5a8.5 8.5 0 0 0 0 7.6z"/><path d="M12 6.9c1.3 0 2.4.4 3.3 1.3l2.5-2.5A8.5 8.5 0 0 0 4.5 8.2l2.9 2.2A4.9 4.9 0 0 1 12 6.9z"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return sprintf(
		'<svg class="ico %s" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>',
		esc_attr( $class ),
		$paths[ $name ]
	);
}

/**
 * Locate a page by template (first match), cached.
 */
function nmd_page_by_template( $template ) {
	static $cache = array();
	if ( isset( $cache[ $template ] ) ) {
		return $cache[ $template ];
	}
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'posts_per_page' => 1,
			'meta_key'       => '_wp_page_template',
			'meta_value'     => $template,
			'post_status'    => 'publish',
			'fields'         => 'ids',
		)
	);
	$cache[ $template ] = $pages ? (int) $pages[0] : 0;
	return $cache[ $template ];
}

function nmd_page_url( $template, $fallback = '/' ) {
	$id = nmd_page_by_template( $template );
	return $id ? get_permalink( $id ) : home_url( $fallback );
}

function nmd_quote_url( $args = array() ) {
	return add_query_arg( $args, nmd_page_url( 'page-templates/quote.php', '/quote/' ) );
}

/**
 * Split a heading into word spans for kinetic reveals (server-rendered so
 * content is readable with JS disabled).
 */
function nmd_split_words( $text ) {
	$words = preg_split( '/\s+/u', trim( wp_strip_all_tags( $text ) ) );
	$out   = array();
	foreach ( $words as $i => $w ) {
		$out[] = '<span class="w" style="--i:' . (int) $i . '"><span>' . esc_html( $w ) . '</span></span>';
	}
	return implode( ' ', $out );
}

/**
 * Sanitize a textarea of lines.
 */
function nmd_lines( $text ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', (string) $text ) ) ) );
}

/**
 * Collections seeded from the current site are titled "X — Selected Work" in the
 * admin (clear for editors); the front-end shows just "X".
 */
add_filter(
	'the_title',
	function ( $title, $id = 0 ) {
		if ( ! is_admin() && $id && 'nmd_project' === get_post_type( $id ) ) {
			$title = preg_replace( '/\s+(—|&#8212;)\s+Selected Work$/u', '', $title );
		}
		return $title;
	},
	10,
	2
);
