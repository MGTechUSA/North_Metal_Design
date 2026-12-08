<?php
/**
 * North Metal Design — Forged Precision theme bootstrap.
 */
defined( 'ABSPATH' ) || exit;

define( 'NMD_VERSION', '1.0.0' );
define( 'NMD_DIR', get_template_directory() );
define( 'NMD_URI', get_template_directory_uri() );

foreach ( array(
	'helpers',
	'setup',
	'options',
	'post-types',
	'meta-boxes',
	'media',
	'forms',
	'seo',
	'security',
	'redirects',
	'importer',
	'admin',
) as $nmd_file ) {
	require_once NMD_DIR . '/inc/' . $nmd_file . '.php';
}
