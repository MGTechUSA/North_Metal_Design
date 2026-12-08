<?php
/**
 * Technical SEO: titles, descriptions, canonical, Open Graph, JSON-LD, robots, sitemaps.
 * Steps aside automatically if Yoast SEO, Rank Math or SEOPress is active.
 */
defined( 'ABSPATH' ) || exit;

function nmd_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' ) || defined( 'SEOPRESS_VERSION' );
}

/* ---------- Per-entry SEO box ---------- */
add_action(
	'add_meta_boxes',
	function () {
		if ( nmd_seo_plugin_active() ) {
			return;
		}
		add_meta_box( 'nmd_seo', 'SEO', 'nmd_render_seo_box', array( 'page', 'post', 'nmd_project', 'nmd_service' ), 'normal', 'low' );
	}
);

function nmd_render_seo_box( $post ) {
	wp_nonce_field( 'nmd_seo', 'nmd_seo_nonce' );
	$t = get_post_meta( $post->ID, '_nmd_seo_title', true );
	$d = get_post_meta( $post->ID, '_nmd_seo_desc', true );
	$n = get_post_meta( $post->ID, '_nmd_noindex', true );
	?>
	<p><label for="nmd-seo-title"><strong>Título SEO</strong> <span class="description">(≈ 60 caracteres; vacío = automático)</span></label>
	<input type="text" id="nmd-seo-title" name="_nmd_seo_title" value="<?php echo esc_attr( $t ); ?>" class="widefat" maxlength="90"></p>
	<p><label for="nmd-seo-desc"><strong>Meta descripción</strong> <span class="description">(≈ 155 caracteres)</span></label>
	<textarea id="nmd-seo-desc" name="_nmd_seo_desc" class="widefat" rows="3" maxlength="300"><?php echo esc_textarea( $d ); ?></textarea></p>
	<p><label><input type="checkbox" name="_nmd_noindex" value="1" <?php checked( $n, '1' ); ?>> Ocultar esta página de buscadores</label></p>
	<?php
}

add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['nmd_seo_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nmd_seo_nonce'] ), 'nmd_seo' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_nmd_seo_title', sanitize_text_field( wp_unslash( $_POST['_nmd_seo_title'] ?? '' ) ) );
		update_post_meta( $post_id, '_nmd_seo_desc', sanitize_textarea_field( wp_unslash( $_POST['_nmd_seo_desc'] ?? '' ) ) );
		update_post_meta( $post_id, '_nmd_noindex', empty( $_POST['_nmd_noindex'] ) ? '' : '1' );
	}
);

/* ---------- Titles ---------- */
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		if ( nmd_seo_plugin_active() ) {
			return $title;
		}
		if ( is_singular() ) {
			$custom = get_post_meta( get_queried_object_id(), '_nmd_seo_title', true );
			if ( $custom ) {
				return $custom;
			}
		}
		if ( is_front_page() ) {
			return nmd_opt( 'brand_short' ) . ' | Custom Metal Fabrication & Welding in Grand Prairie, TX';
		}
		if ( is_post_type_archive( 'nmd_project' ) ) {
			return 'Portfolio — Custom Metalwork Projects | ' . nmd_opt( 'brand_short' );
		}
		if ( is_tax( 'nmd_category' ) ) {
			return single_term_title( '', false ) . ' — Custom Metal ' . single_term_title( '', false ) . ' in Texas | ' . nmd_opt( 'brand_short' );
		}
		if ( is_post_type_archive( 'nmd_service' ) ) {
			return 'Services — Design, Fabrication & Installation | ' . nmd_opt( 'brand_short' );
		}
		return $title;
	}
);
add_filter( 'document_title_separator', fn() => '|' );

function nmd_meta_description() {
	if ( is_singular() ) {
		$id = get_queried_object_id();
		$d  = get_post_meta( $id, '_nmd_seo_desc', true )
			?: get_post_meta( $id, '_nmd_summary', true )
			?: get_the_excerpt( $id );
		if ( $d ) {
			return wp_trim_words( wp_strip_all_tags( $d ), 32, '…' );
		}
	}
	if ( is_tax( 'nmd_category' ) ) {
		$term = get_queried_object();
		if ( $term->description ) {
			return wp_trim_words( $term->description, 32, '…' );
		}
		return sprintf( 'Custom metal %s designed, fabricated and installed by %s in Grand Prairie, Texas. See the gallery and request a quote.', mb_strtolower( $term->name ), nmd_opt( 'brand_short' ) );
	}
	if ( is_post_type_archive( 'nmd_project' ) ) {
		return 'Portfolio of custom metalwork by North Metal Design: railings, divider walls, ceiling elements, metal screens, doors, tables, shelves, kitchens and bars, and more.';
	}
	return sprintf( '%s — custom metal design, fabrication and installation in Grand Prairie, Texas. %s', nmd_opt( 'company_name' ), nmd_opt( 'tagline' ) );
}

function nmd_og_image() {
	if ( is_singular() ) {
		$c = nmd_cover( get_queried_object_id() );
		if ( $c && ! empty( $c['full'] ) ) {
			return array( $c['full'], $c['w'], $c['h'] );
		}
	}
	return array( NMD_URI . '/assets/img/og-default.jpg', 1200, 630 );
}

add_action(
	'wp_head',
	function () {
		if ( nmd_seo_plugin_active() ) {
			return;
		}
		$desc  = nmd_meta_description();
		$url   = is_singular() ? get_permalink() : ( is_tax() ? get_term_link( get_queried_object() ) : ( is_post_type_archive() ? get_post_type_archive_link( get_query_var( 'post_type' ) ) : home_url( add_query_arg( array() ) ) ) );
		$img   = nmd_og_image();
		$title = wp_get_document_title();
		echo "\n<!-- NMD SEO -->\n";
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		if ( ! is_singular() && ! is_wp_error( $url ) ) {
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
		}
		printf( '<meta property="og:type" content="%s">' . "\n", is_singular( 'nmd_project' ) ? 'article' : 'website' );
		printf( '<meta property="og:site_name" content="%s">' . "\n", esc_attr( nmd_opt( 'brand_short' ) ) );
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
		printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
		if ( ! is_wp_error( $url ) ) {
			printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
		}
		printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $img[0] ) );
		printf( '<meta property="og:image:width" content="%d"><meta property="og:image:height" content="%d">' . "\n", (int) $img[1], (int) $img[2] );
		echo '<meta property="og:locale" content="en_US">' . "\n";
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		if ( nmd_opt( 'gsc_verification' ) ) {
			printf( '<meta name="google-site-verification" content="%s">' . "\n", esc_attr( nmd_opt( 'gsc_verification' ) ) );
		}
		echo '<script type="application/ld+json">' . wp_json_encode( nmd_schema_graph(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
	},
	3
);

/* ---------- JSON-LD ---------- */
function nmd_schema_graph() {
	$home  = home_url( '/' );
	$org   = array(
		'@type'      => array( 'HomeAndConstructionBusiness', 'LocalBusiness' ),
		'@id'        => $home . '#business',
		'name'       => nmd_opt( 'company_name' ),
		'url'        => $home,
		'logo'       => NMD_URI . '/assets/img/logo.png',
		'image'      => NMD_URI . '/assets/img/og-default.jpg',
		'slogan'     => nmd_opt( 'tagline' ),
		'telephone'  => '+1-' . trim( preg_replace( '/\D+/', '-', nmd_opt( 'phone' ) ), '-' ),
		'email'      => nmd_opt( 'email' ),
		'address'    => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => nmd_opt( 'street' ),
			'addressLocality' => nmd_opt( 'city' ),
			'addressRegion'   => nmd_opt( 'state' ),
			'postalCode'      => nmd_opt( 'zip' ),
			'addressCountry'  => nmd_opt( 'country' ),
		),
		'areaServed' => nmd_opt( 'service_area' ),
		'sameAs'     => array_values( array_filter( array( nmd_opt( 'facebook' ), nmd_opt( 'instagram' ), nmd_opt( 'tiktok' ), nmd_opt( 'threads' ), nmd_opt( 'youtube' ), nmd_opt( 'linkedin' ), nmd_opt( 'store_url' ) ) ) ),
	);
	if ( nmd_opt( 'founded' ) ) {
		$org['foundingDate'] = nmd_opt( 'founded' );
	}
	if ( nmd_opt( 'hours_schema' ) ) {
		$org['openingHours'] = nmd_opt( 'hours_schema' );
	}
	$graph = array(
		$org,
		array(
			'@type'     => 'WebSite',
			'@id'       => $home . '#website',
			'url'       => $home,
			'name'      => nmd_opt( 'brand_short' ),
			'publisher' => array( '@id' => $home . '#business' ),
		),
	);

	$crumbs = nmd_breadcrumbs();
	if ( count( $crumbs ) > 1 ) {
		$list = array();
		foreach ( $crumbs as $i => $c ) {
			$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] );
		}
		$graph[] = array( '@type' => 'BreadcrumbList', 'itemListElement' => $list );
	}

	if ( is_singular( 'nmd_project' ) ) {
		$id     = get_queried_object_id();
		$images = array();
		foreach ( nmd_media_items( $id ) as $it ) {
			if ( 'image' === $it['type'] ) {
				$images[] = $it['full'];
			}
		}
		$graph[] = array(
			'@type'       => 'CreativeWork',
			'name'        => get_the_title( $id ),
			'url'         => get_permalink( $id ),
			'description' => nmd_meta_description(),
			'image'       => array_slice( $images, 0, 10 ),
			'creator'     => array( '@id' => $home . '#business' ),
		);
	}
	if ( is_singular( 'nmd_service' ) ) {
		$id      = get_queried_object_id();
		$graph[] = array(
			'@type'       => 'Service',
			'name'        => get_the_title( $id ),
			'url'         => get_permalink( $id ),
			'description' => nmd_meta_description(),
			'provider'    => array( '@id' => $home . '#business' ),
			'areaServed'  => nmd_opt( 'service_area' ),
		);
	}
	return array(
		'@context' => 'https://schema.org',
		'@graph'   => $graph,
	);
}

/**
 * Breadcrumb trail: list of [label, url].
 */
function nmd_breadcrumbs() {
	$c = array( array( 'Home', home_url( '/' ) ) );
	if ( is_singular( 'nmd_project' ) ) {
		$c[]   = array( 'Portfolio', get_post_type_archive_link( 'nmd_project' ) );
		$terms = get_the_terms( get_queried_object_id(), 'nmd_category' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$c[] = array( $terms[0]->name, get_term_link( $terms[0] ) );
		}
		$c[] = array( get_the_title(), get_permalink() );
	} elseif ( is_tax( 'nmd_category' ) ) {
		$c[] = array( 'Portfolio', get_post_type_archive_link( 'nmd_project' ) );
		$c[] = array( single_term_title( '', false ), get_term_link( get_queried_object() ) );
	} elseif ( is_post_type_archive( 'nmd_project' ) ) {
		$c[] = array( 'Portfolio', get_post_type_archive_link( 'nmd_project' ) );
	} elseif ( is_singular( 'nmd_service' ) ) {
		$c[] = array( 'Services', get_post_type_archive_link( 'nmd_service' ) );
		$c[] = array( get_the_title(), get_permalink() );
	} elseif ( is_post_type_archive( 'nmd_service' ) ) {
		$c[] = array( 'Services', get_post_type_archive_link( 'nmd_service' ) );
	} elseif ( is_page() && ! is_front_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_queried_object_id() ) ) as $a ) {
			$c[] = array( get_the_title( $a ), get_permalink( $a ) );
		}
		$c[] = array( get_the_title(), get_permalink() );
	}
	return $c;
}

function nmd_render_breadcrumbs() {
	$c = nmd_breadcrumbs();
	if ( count( $c ) < 2 ) {
		return;
	}
	echo '<nav class="crumbs mono" aria-label="Breadcrumb"><ol>';
	$last = count( $c ) - 1;
	foreach ( $c as $i => $item ) {
		if ( $i === $last ) {
			echo '<li aria-current="page">' . esc_html( $item[0] ) . '</li>';
		} else {
			echo '<li><a href="' . esc_url( $item[1] ) . '">' . esc_html( $item[0] ) . '</a></li>';
		}
	}
	echo '</ol></nav>';
}

/* ---------- Robots ---------- */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( nmd_opt( 'staging_mode' ) || ( is_singular() && get_post_meta( get_queried_object_id(), '_nmd_noindex', true ) ) || is_search() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = (bool) nmd_opt( 'staging_mode' );
			unset( $robots['max-image-preview'] );
		} else {
			$robots['max-image-preview'] = 'large';
		}
		return $robots;
	}
);

add_filter(
	'robots_txt',
	function ( $out, $public ) {
		if ( nmd_opt( 'staging_mode' ) ) {
			return "User-agent: *\nDisallow: /\n";
		}
		return $out;
	},
	10,
	2
);

/* ---------- Sitemaps ---------- */
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);
add_filter(
	'wp_sitemaps_taxonomies',
	function ( $tax ) {
		unset( $tax['category'], $tax['post_tag'], $tax['nmd_material'] );
		return $tax;
	}
);
add_filter( 'wp_sitemaps_enabled', fn() => ! nmd_opt( 'staging_mode' ) );

/* ---------- Analytics ---------- */
add_action(
	'wp_head',
	function () {
		if ( nmd_opt( 'staging_mode' ) || is_user_logged_in() ) {
			return;
		}
		$ga = nmd_opt( 'ga4_id' );
		if ( $ga && preg_match( '/^G-[A-Z0-9]+$/', $ga ) ) {
			printf( "<script async src=\"https://www.googletagmanager.com/gtag/js?id=%1\$s\"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','%1\$s');</script>\n", esc_js( $ga ) );
		}
		$px = nmd_opt( 'meta_pixel' );
		if ( $px && ctype_digit( $px ) ) {
			printf( "<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','%s');fbq('track','PageView');</script>\n", esc_js( $px ) );
		}
	},
	20
);
