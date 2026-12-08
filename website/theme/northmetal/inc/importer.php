<?php
/**
 * Initial content + photo importer.
 *
 * 1) "Crear contenido inicial" builds pages, categories, projects, services,
 *    materials, team and menus from inc/seed.json (only facts published on the
 *    current site). Safe to run twice: existing items are skipped.
 * 2) "Importar fotos" downloads the photos that are still linked from the
 *    current site into the Media Library, a few at a time (shared-hosting safe).
 */
defined( 'ABSPATH' ) || exit;

function nmd_seed_data() {
	$json = file_get_contents( NMD_DIR . '/inc/seed.json' ); // phpcs:ignore
	return json_decode( (string) $json, true );
}

function nmd_find_post( $type, $title ) {
	foreach ( array_unique( array( $title, esc_html( $title ), wp_specialchars_decode( $title ) ) ) as $t ) {
		$id = nmd_find_post_exact( $type, $t );
		if ( $id ) {
			return $id;
		}
	}
	return 0;
}

function nmd_find_post_exact( $type, $title ) {
	$q = get_posts(
		array(
			'post_type'      => $type,
			'title'          => $title,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	return $q ? (int) $q[0] : 0;
}

function nmd_ensure_page( $title, $slug, $template = '', $content = '', $parent = 0 ) {
	$existing = get_page_by_path( $slug );
	if ( $existing ) {
		// WordPress ships an unpublished "Privacy Policy" draft: replace it with ours.
		if ( 'draft' === $existing->post_status && $content ) {
			wp_update_post( array( 'ID' => $existing->ID, 'post_status' => 'publish', 'post_content' => $content ) );
		}
		return (int) $existing->ID;
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
			'post_parent'  => $parent,
		)
	);
	if ( $template && $id ) {
		update_post_meta( $id, '_wp_page_template', $template );
	}
	return (int) $id;
}

/**
 * Build all initial content.
 */
function nmd_seed_content() {
	$s   = nmd_seed_data();
	$log = array();

	// Categories.
	foreach ( $s['categories'] as $i => $c ) {
		$t = term_exists( $c['slug'], 'nmd_category' );
		if ( ! $t ) {
			$t = wp_insert_term( $c['name'], 'nmd_category', array( 'slug' => $c['slug'], 'description' => $c['description'] ) );
		}
		if ( ! is_wp_error( $t ) ) {
			$tid = (int) ( is_array( $t ) ? $t['term_id'] : $t );
			update_term_meta( $tid, '_nmd_order', $i );
			if ( ! empty( $c['cover'] ) && ! get_term_meta( $tid, '_nmd_cover_id', true ) ) {
				update_term_meta( $tid, '_nmd_cover_remote', $c['cover'] );
			}
		}
	}
	$log[] = count( $s['categories'] ) . ' categorías';

	// Projects.
	foreach ( $s['projects'] as $p ) {
		if ( nmd_find_post( 'nmd_project', $p['title'] ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'nmd_project',
				'post_status'  => 'publish',
				'post_title'   => $p['title'],
				'post_excerpt' => $p['summary'],
				'post_content' => $p['summary'] ? '<!-- wp:paragraph --><p>' . esc_html( $p['summary'] ) . '</p><!-- /wp:paragraph -->' : '',
				'menu_order'   => (int) $p['order'],
			)
		);
		if ( ! $id ) {
			continue;
		}
		wp_set_object_terms( $id, $p['category'], 'nmd_category' );
		if ( $p['materials'] ) {
			wp_set_object_terms( $id, $p['materials'], 'nmd_material' );
		}
		update_post_meta( $id, '_nmd_summary', $p['summary'] );
		update_post_meta( $id, '_nmd_finish', $p['finish'] );
		update_post_meta( $id, '_nmd_featured', $p['featured'] ? '1' : '' );
		update_post_meta( $id, '_nmd_remote', wp_json_encode( $p['images'] ) );
	}
	$log[] = count( $s['projects'] ) . ' proyectos';

	// Services.
	foreach ( $s['services'] as $sv ) {
		if ( nmd_find_post( 'nmd_service', $sv['title'] ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'nmd_service',
				'post_status'  => 'publish',
				'post_title'   => $sv['title'],
				'post_name'    => $sv['slug'],
				'post_excerpt' => $sv['excerpt'],
				'post_content' => '<!-- wp:html -->' . $sv['content'] . '<!-- /wp:html -->',
				'menu_order'   => (int) $sv['order'],
			)
		);
		update_post_meta( $id, '_nmd_kicker', $sv['kicker'] );
		update_post_meta( $id, '_nmd_includes', implode( "\n", $sv['includes'] ) );
		update_post_meta( $id, '_nmd_category', $sv['category'] );
		update_post_meta( $id, '_nmd_remote', wp_json_encode( $sv['images'] ) );
	}

	// Materials.
	foreach ( $s['materials'] as $i => $m ) {
		if ( nmd_find_post( 'nmd_material_item', $m['title'] ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'nmd_material_item',
				'post_status'  => 'publish',
				'post_title'   => $m['title'],
				'post_excerpt' => $m['excerpt'],
				'menu_order'   => $i,
			)
		);
		update_post_meta( $id, '_nmd_props', implode( "\n", $m['props'] ) );
		update_post_meta( $id, '_nmd_finish', $m['finish'] );
		update_post_meta( $id, '_nmd_shader', $m['shader'] );
	}

	// Team.
	foreach ( $s['team'] as $i => $m ) {
		if ( nmd_find_post( 'nmd_member', $m['name'] ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'   => 'nmd_member',
				'post_status' => 'publish',
				'post_title'  => $m['name'],
				'menu_order'  => $i,
			)
		);
		update_post_meta( $id, '_nmd_role', $m['role'] );
		update_post_meta( $id, '_nmd_remote', wp_json_encode( array( $m['image'] ) ) );
	}

	// Site-level images.
	if ( ! get_option( 'nmd_site_images' ) ) {
		update_option( 'nmd_site_images', $s['site'], false );
	}

	// Pages.
	$home    = nmd_ensure_page( 'Home', 'home' );
	$about   = nmd_ensure_page( 'About Us', 'about-us', 'page-templates/about.php' );
	$mat     = nmd_ensure_page( 'Materials', 'materials', 'page-templates/materials.php' );
	$contact = nmd_ensure_page( 'Contact Us', 'contact-us', 'page-templates/contact.php' );
	$quote   = nmd_ensure_page( 'Request a Quote', 'quote', 'page-templates/quote.php' );
	$safe    = nmd_ensure_page( 'Safe Closet', 'safe-closet', 'page-templates/safe-closet.php' );
	$fence   = nmd_ensure_page( 'Custom Fence', 'custom-fence', 'page-templates/custom-fence.php' );
	$privacy = nmd_ensure_page( 'Privacy Policy', 'privacy-policy', '', nmd_privacy_policy_content() );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
	update_option( 'wp_page_for_privacy_policy', $privacy );

	// Menus.
	if ( ! has_nav_menu( 'primary' ) ) {
		$menu_id = wp_create_nav_menu( 'Principal' );
		if ( ! is_wp_error( $menu_id ) ) {
			$items = array(
				array( 'Work', get_post_type_archive_link( 'nmd_project' ) ),
				array( 'Services', get_post_type_archive_link( 'nmd_service' ) ),
				array( 'Materials', get_permalink( $mat ) ),
				array( 'Safe Closet', get_permalink( $safe ) ),
				array( 'Fences', get_permalink( $fence ) ),
				array( 'Studio', get_permalink( $about ) ),
				array( 'Contact', get_permalink( $contact ) ),
			);
			foreach ( $items as $i => $it ) {
				wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => $it[0], 'menu-item-url' => $it[1], 'menu-item-status' => 'publish', 'menu-item-type' => 'custom', 'menu-item-position' => $i + 1 ) );
			}
			$locations            = get_theme_mod( 'nav_menu_locations', array() );
			$locations['primary'] = $menu_id;
			set_theme_mod( 'nav_menu_locations', $locations );
		}
	}

	update_option( 'permalink_structure', '/%postname%/' );
	flush_rewrite_rules();
	update_option( 'nmd_seeded', time() );
	return implode( ', ', $log );
}

function nmd_privacy_policy_content() {
	$c = nmd_opt( 'company_name' );
	$e = nmd_opt( 'email' );
	return "<!-- wp:paragraph --><p>This policy explains how {$c} handles the information you send us through this website.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2>What we collect</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>When you use our contact or quote forms we receive the details you enter (name, e-mail, phone, project information) and any files you attach. We use them only to answer your request and prepare estimates.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2>How we store it</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Requests are stored in our website's private administration area and delivered to our team by e-mail. Attachments are kept in a non-public folder. We do not sell or share your information with third parties for marketing.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2>Cookies and analytics</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>If analytics are enabled, we use them to understand how the site is used. You can block cookies in your browser settings.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2>Your choices</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>To review or delete the information you sent us, write to <a href=\"mailto:{$e}\">{$e}</a>.</p><!-- /wp:paragraph -->";
}

/* ---------------- Photo import ---------------- */

/**
 * Queue of every item that still references remote photos.
 */
function nmd_import_queue() {
	$posts = get_posts(
		array(
			'post_type'      => array( 'nmd_project', 'nmd_service', 'nmd_member' ),
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array( array( 'key' => '_nmd_remote', 'compare' => 'EXISTS' ) ),
		)
	);
	$queue = array();
	foreach ( $posts as $pid ) {
		foreach ( nmd_remote_images( $pid ) as $r ) {
			$queue[] = array( 'post' => $pid, 'url' => $r['url'] );
		}
	}
	$site = (array) get_option( 'nmd_site_images', array() );
	foreach ( $site as $key => $r ) {
		if ( ! empty( $r['url'] ) && empty( $r['id'] ) ) {
			$queue[] = array( 'post' => 0, 'site' => $key, 'url' => $r['url'] );
		}
	}
	foreach ( get_terms( array( 'taxonomy' => 'nmd_category', 'hide_empty' => false ) ) as $t ) {
		$r = get_term_meta( $t->term_id, '_nmd_cover_remote', true );
		if ( ! empty( $r['url'] ) ) {
			$queue[] = array( 'post' => 0, 'term' => $t->term_id, 'url' => $r['url'] );
		}
	}
	return $queue;
}

/**
 * Download one remote image into the Media Library (deduplicated by URL).
 *
 * @return int|WP_Error Attachment ID.
 */
function nmd_sideload( $url, $post_id = 0, $alt = '' ) {
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_nmd_source_url',
			'meta_value'     => $url,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( $existing ) {
		return (int) $existing[0];
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$fetch = apply_filters( 'nmd_import_source_url', $url );
	$tmp   = download_url( $fetch, 60 );
	if ( is_wp_error( $tmp ) ) {
		return $tmp;
	}
	$file = array(
		'name'     => sanitize_file_name( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ),
		'tmp_name' => $tmp,
	);
	$id   = media_handle_sideload( $file, $post_id );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore
		return $id;
	}
	update_post_meta( $id, '_nmd_source_url', $url );
	if ( $alt ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}
	return (int) $id;
}

/**
 * Import the next N queued photos.
 */
function nmd_import_batch( $n = 3 ) {
	$queue = array_slice( nmd_import_queue(), 0, $n );
	$done  = array();
	$fail  = array();
	foreach ( $queue as $job ) {
		$alt = '';
		if ( $job['post'] ) {
			$idx = count( array_filter( explode( ',', (string) get_post_meta( $job['post'], '_nmd_gallery', true ) ) ) );
			$alt = 'nmd_member' === get_post_type( $job['post'] )
				? get_the_title( $job['post'] ) . ' — ' . get_post_meta( $job['post'], '_nmd_role', true )
				: nmd_alt_for( $job['post'], $idx );
		}
		$id = nmd_sideload( $job['url'], $job['post'], $alt );

		// Remove from remote list whether it succeeded or permanently failed (404).
		if ( is_wp_error( $id ) ) {
			$fail[] = $job['url'] . ' — ' . $id->get_error_message();
			$tries  = (array) get_option( 'nmd_import_failures', array() );
			$tries[ $job['url'] ] = ( $tries[ $job['url'] ] ?? 0 ) + 1;
			update_option( 'nmd_import_failures', $tries, false );
			if ( $tries[ $job['url'] ] < 3 ) {
				continue;
			}
		} else {
			$done[] = $job['url'];
		}

		if ( $job['post'] ) {
			$remote = array_values( array_filter( nmd_remote_images( $job['post'] ), fn( $r ) => $r['url'] !== $job['url'] ) );
			update_post_meta( $job['post'], '_nmd_remote', wp_json_encode( $remote ) );
			if ( ! is_wp_error( $id ) ) {
				$gal   = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $job['post'], '_nmd_gallery', true ) ) ) );
				$gal[] = $id;
				update_post_meta( $job['post'], '_nmd_gallery', implode( ',', array_unique( $gal ) ) );
				if ( ! has_post_thumbnail( $job['post'] ) ) {
					set_post_thumbnail( $job['post'], $id );
				}
			}
		} elseif ( ! empty( $job['site'] ) ) {
			$site = (array) get_option( 'nmd_site_images', array() );
			$site[ $job['site'] ]['id'] = is_wp_error( $id ) ? -1 : $id;
			update_option( 'nmd_site_images', $site, false );
		} elseif ( ! empty( $job['term'] ) ) {
			delete_term_meta( $job['term'], '_nmd_cover_remote' );
			if ( ! is_wp_error( $id ) ) {
				update_term_meta( $job['term'], '_nmd_cover_id', $id );
			}
		}
	}
	return array(
		'done'      => $done,
		'failed'    => $fail,
		'remaining' => count( nmd_import_queue() ),
	);
}

add_action(
	'wp_ajax_nmd_import',
	function () {
		check_ajax_referer( 'nmd_import' );
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( 'No autorizado', 403 );
		}
		@set_time_limit( 120 ); // phpcs:ignore
		wp_send_json_success( nmd_import_batch( 3 ) );
	}
);

add_action(
	'admin_post_nmd_seed',
	function () {
		check_admin_referer( 'nmd_seed' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'No autorizado', 403 );
		}
		$msg = nmd_seed_content();
		wp_safe_redirect( admin_url( 'admin.php?page=nmd&seeded=' . rawurlencode( $msg ) ) );
		exit;
	}
);

/**
 * First activation: seed automatically so the site is navigable immediately.
 */
add_action(
	'after_switch_theme',
	function () {
		if ( ! get_option( 'nmd_seeded' ) ) {
			if ( ! post_type_exists( 'nmd_project' ) ) {
				nmd_register_types();
			}
			nmd_seed_content();
		}
		flush_rewrite_rules();
	}
);

/**
 * Site image helper (team photo, etc.), library first then remote.
 */
function nmd_site_image( $key ) {
	$site = (array) get_option( 'nmd_site_images', array() );
	if ( empty( $site[ $key ] ) ) {
		return null;
	}
	$r = $site[ $key ];
	if ( ! empty( $r['id'] ) && $r['id'] > 0 ) {
		$meta = wp_get_attachment_metadata( $r['id'] );
		return array(
			'type'   => 'image',
			'id'     => $r['id'],
			'src'    => wp_get_attachment_image_url( $r['id'], 'nmd-wide' ),
			'full'   => wp_get_attachment_image_url( $r['id'], 'nmd-full' ),
			'srcset' => (string) wp_get_attachment_image_srcset( $r['id'], 'nmd-full' ),
			'w'      => (int) ( $meta['width'] ?? 1600 ),
			'h'      => (int) ( $meta['height'] ?? 1000 ),
			'alt'    => $r['alt'] ?? '',
		);
	}
	return array(
		'type'   => 'image',
		'id'     => 0,
		'src'    => nmd_remote_resized( $r['url'], 1400 ),
		'full'   => nmd_remote_resized( $r['url'], 2000 ),
		'srcset' => implode( ', ', array_map( fn( $w ) => nmd_remote_resized( $r['url'], $w ) . ' ' . $w . 'w', array( 640, 1000, 1400, 2000 ) ) ),
		'w'      => (int) $r['w'],
		'h'      => (int) $r['h'],
		'alt'    => $r['alt'] ?? '',
	);
}

/**
 * Category cover (library or remote).
 */
function nmd_term_cover( $term_id ) {
	$id = (int) get_term_meta( $term_id, '_nmd_cover_id', true );
	if ( $id ) {
		$meta = wp_get_attachment_metadata( $id );
		return array(
			'type'   => 'image',
			'id'     => $id,
			'src'    => wp_get_attachment_image_url( $id, 'nmd-card' ),
			'full'   => wp_get_attachment_image_url( $id, 'nmd-full' ),
			'srcset' => (string) wp_get_attachment_image_srcset( $id, 'nmd-full' ),
			'w'      => (int) ( $meta['width'] ?? 1200 ),
			'h'      => (int) ( $meta['height'] ?? 900 ),
			'alt'    => get_term( $term_id )->name ?? '',
		);
	}
	$r = get_term_meta( $term_id, '_nmd_cover_remote', true );
	if ( ! empty( $r['url'] ) ) {
		return array(
			'type'   => 'image',
			'id'     => 0,
			'src'    => nmd_remote_resized( $r['url'], 900 ),
			'full'   => nmd_remote_resized( $r['url'], 2000 ),
			'srcset' => implode( ', ', array_map( fn( $w ) => nmd_remote_resized( $r['url'], $w ) . ' ' . $w . 'w', array( 480, 900, 1400 ) ) ),
			'w'      => (int) $r['w'],
			'h'      => (int) $r['h'],
			'alt'    => get_term( $term_id )->name ?? '',
		);
	}
	// Fallback: first project image in the category.
	$p = get_posts( array( 'post_type' => 'nmd_project', 'posts_per_page' => 1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'nmd_category', 'terms' => $term_id ) ) ) );
	return $p ? nmd_cover( $p[0] ) : null;
}
