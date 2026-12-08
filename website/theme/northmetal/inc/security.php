<?php
/**
 * Hardening that is safe on shared hosting (Neolo / cPanel + Apache).
 */
defined( 'ABSPATH' ) || exit;

// No XML-RPC (brute-force vector; not used by this site).
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter(
	'wp_headers',
	function ( $h ) {
		unset( $h['X-Pingback'] );
		return $h;
	}
);

// Security headers on front-end responses.
add_action(
	'send_headers',
	function () {
		if ( is_admin() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()' );
		if ( is_ssl() ) {
			header( 'Strict-Transport-Security: max-age=31536000' );
		}
	}
);

// Block user enumeration (?author=N and /wp/v2/users for anonymous visitors).
add_action(
	'template_redirect',
	function () {
		if ( ! is_user_logged_in() && isset( $_GET['author'] ) ) { // phpcs:ignore
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);

// Generic login errors.
add_filter( 'login_errors', fn() => 'Invalid username or password.' );

// Disable author archives (no blog authors on this site).
add_action(
	'template_redirect',
	function () {
		if ( is_author() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);

// Simple login throttling: 8 failed attempts per IP / 15 minutes.
add_filter(
	'authenticate',
	function ( $user, $username ) {
		if ( empty( $username ) ) {
			return $user;
		}
		$key = 'nmd_login_' . substr( nmd_client_ip_hash(), 0, 20 );
		if ( (int) get_transient( $key ) >= 8 ) {
			return new WP_Error( 'nmd_locked', 'Too many failed attempts. Try again in 15 minutes.' );
		}
		return $user;
	},
	30,
	2
);
add_action(
	'wp_login_failed',
	function () {
		$key = 'nmd_login_' . substr( nmd_client_ip_hash(), 0, 20 );
		set_transient( $key, (int) get_transient( $key ) + 1, 15 * MINUTE_IN_SECONDS );
	}
);

// Strip version query strings from public asset URLs.
add_filter(
	'style_loader_src',
	fn( $src ) => is_admin() ? $src : remove_query_arg( 'ver', $src ),
	20
);
