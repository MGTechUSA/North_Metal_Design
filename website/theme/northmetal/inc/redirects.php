<?php
/**
 * 301 redirects from the current site's URLs to the new structure, so that
 * Google rankings and shared links survive a page-by-page transition.
 * Toggle in North Metal → Ajustes → SEO.
 */
defined( 'ABSPATH' ) || exit;

function nmd_legacy_map() {
	$cat = fn( $slug ) => '/portfolio/' . $slug . '/';
	return apply_filters(
		'nmd_legacy_redirects',
		array(
			'qhome'                      => '/',
			'about-us'                   => null, // Same slug kept as a page.
			'team-2'                     => '/about-us/#team',
			'working-guys'               => '/about-us/#team',
			'service/design'             => '/services/design/',
			'service/custom-fabrication' => '/services/custom-fabrication/',
			'service/installation'       => '/services/installation/',
			'installation'               => '/services/installation/',
			'welding-work'               => '/services/custom-fabrication/',
			'precision-welding'          => '/services/custom-fabrication/',
			'architectural-design'       => '/services/design/',
			'benches'                    => $cat( 'benches' ),
			'ceiling-elements'           => $cat( 'ceiling-elements' ),
			'divider-walls'              => $cat( 'divider-walls' ),
			'room-divider'               => $cat( 'divider-walls' ),
			'door'                       => $cat( 'doors' ),
			'iron-door'                  => $cat( 'doors' ),
			'kitchen-bars'               => $cat( 'kitchen-bars' ),
			'mailbox'                    => $cat( 'mailboxes' ),
			'metal-screens'              => $cat( 'metal-screens' ),
			'planters'                   => $cat( 'planters' ),
			'square-pot-planter'         => $cat( 'planters' ),
			'railings'                   => $cat( 'railings' ),
			'stairs'                     => $cat( 'railings' ),
			'steel-staircase'            => $cat( 'railings' ),
			'shelves'                    => $cat( 'shelves' ),
			'garage-shelves'             => $cat( 'shelves' ),
			'tables'                     => $cat( 'tables' ),
			'desk'                       => $cat( 'tables' ),
			'welding-table'              => $cat( 'tables' ),
			'wall-features'              => $cat( 'wall-features' ),
			'cast-iron-fencing'          => '/custom-fence/',
			'metal-furniture'            => '/portfolio/',
			'steel-furniture'            => '/portfolio/',
			'common-area-furniture'      => '/portfolio/',
			'metal-interior'             => '/portfolio/',
			'interior'                   => '/portfolio/',
			'drawer'                     => '/portfolio/',
			'mirror'                     => '/portfolio/',
			'tv-space'                   => '/portfolio/',
			'wood-elements'              => '/materials/',
			'gitterbox'                  => '/portfolio/',
			'ss'                         => '/',
			'blogs'                      => '/',
			'sample-page'                => '/',
			'sample-page-2'              => '/',
		)
	);
}

add_action(
	'template_redirect',
	function () {
		if ( ! nmd_opt( 'legacy_redirects' ) || ! is_404() ) {
			return;
		}
		$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' ); // phpcs:ignore
		$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( $home && str_starts_with( $path, $home ) ) {
			$path = trim( substr( $path, strlen( $home ) ), '/' );
		}
		$map = nmd_legacy_map();
		if ( ! empty( $map[ $path ] ) ) {
			wp_safe_redirect( home_url( $map[ $path ] ), 301 );
			exit;
		}
	},
	1
);
