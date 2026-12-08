<?php
/**
 * Plugin Name: NMD dev mock images (LOCAL ONLY — never install on a server)
 * Description: The build container cannot reach northmetaldesign.com, so remote
 * photos are replaced with low-res stand-ins cut from the repo's QA contact sheets.
 */
add_filter(
	'nmd_remote_image_url',
	function ( $url ) {
		if ( isset( $_SERVER['HTTP_X_NMD_REAL'] ) ) {
			return $url;
		}
		static $map = null;
		if ( null === $map ) {
			$map = json_decode( (string) file_get_contents( __DIR__ . '/nmd-mock/map.json' ), true );
		}
		$file = $map[ $url ] ?? '_placeholder.jpg';
		return content_url( 'mu-plugins/nmd-mock/' . $file );
	}
);
add_filter( 'nmd_import_source_url', fn( $u ) => apply_filters( 'nmd_remote_image_url', $u ) );
