<?php
/**
 * Unified media layer: attachments from the Media Library, with a fallback to
 * photos still hosted on the current site (until they are imported).
 */
defined( 'ABSPATH' ) || exit;

/**
 * Remote images not yet imported. Stored as JSON list of {url,w,h,alt}.
 */
function nmd_remote_images( $post_id ) {
	$raw = get_post_meta( $post_id, '_nmd_remote', true );
	$arr = is_array( $raw ) ? $raw : json_decode( (string) $raw, true );
	return is_array( $arr ) ? $arr : array();
}

/**
 * Resized URL for a remote image via the Jetpack image CDN already used by the current site.
 */
function nmd_remote_resized( $url, $w ) {
	$url = apply_filters( 'nmd_remote_image_url', $url );
	if ( ! str_starts_with( $url, 'https://northmetaldesign.com/' ) ) {
		return $url;
	}
	return 'https://i0.wp.com/' . substr( $url, 8 ) . '?w=' . (int) $w . '&ssl=1';
}

/**
 * Media items for a post: gallery attachments first, then remote fallbacks.
 *
 * @return array<int,array>
 */
function nmd_media_items( $post_id ) {
	$items = array();
	$ids   = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $post_id, '_nmd_gallery', true ) ) ) );
	$thumb = get_post_thumbnail_id( $post_id );
	if ( $thumb && ! in_array( $thumb, $ids, true ) ) {
		array_unshift( $ids, $thumb );
	}
	foreach ( $ids as $id ) {
		$mime = (string) get_post_mime_type( $id );
		if ( str_starts_with( $mime, 'video' ) ) {
			$items[] = array(
				'type'   => 'video',
				'id'     => $id,
				'src'    => wp_get_attachment_url( $id ),
				'poster' => get_the_post_thumbnail_url( $id, 'nmd-wide' ) ?: '',
				'w'      => 1920,
				'h'      => 1080,
				'alt'    => get_the_title( $id ),
			);
			continue;
		}
		$meta = wp_get_attachment_metadata( $id );
		$full = wp_get_attachment_image_src( $id, 'nmd-full' );
		if ( ! $full ) {
			continue;
		}
		$items[] = array(
			'type'   => 'image',
			'id'     => $id,
			'src'    => wp_get_attachment_image_url( $id, 'nmd-card' ),
			'full'   => $full[0],
			'srcset' => (string) wp_get_attachment_image_srcset( $id, 'nmd-full' ),
			'w'      => (int) ( $meta['width'] ?? $full[1] ),
			'h'      => (int) ( $meta['height'] ?? $full[2] ),
			'alt'    => trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
		);
	}
	foreach ( nmd_remote_images( $post_id ) as $r ) {
		if ( empty( $r['url'] ) ) {
			continue;
		}
		$srcset = array();
		foreach ( array( 480, 900, 1400, 2000 ) as $w ) {
			if ( empty( $r['w'] ) || $w <= (int) $r['w'] + 200 ) {
				$srcset[] = esc_url( nmd_remote_resized( $r['url'], $w ) ) . ' ' . $w . 'w';
			}
		}
		$items[] = array(
			'type'   => 'image',
			'id'     => 0,
			'src'    => nmd_remote_resized( $r['url'], 900 ),
			'full'   => nmd_remote_resized( $r['url'], 2000 ),
			'srcset' => implode( ', ', $srcset ),
			'w'      => (int) ( $r['w'] ?? 1200 ),
			'h'      => (int) ( $r['h'] ?? 900 ),
			'alt'    => (string) ( $r['alt'] ?? '' ),
			'remote' => true,
		);
	}
	// Video URL (YouTube/Vimeo/MP4).
	$video = get_post_meta( $post_id, '_nmd_video', true );
	if ( $video ) {
		$items[] = array(
			'type'  => 'embed',
			'id'    => 0,
			'src'   => $video,
			'embed' => nmd_video_embed_url( $video ),
			'w'     => 1920,
			'h'     => 1080,
			'alt'   => get_the_title( $post_id ) . ' — video',
		);
	}
	return $items;
}

function nmd_video_embed_url( $url ) {
	if ( preg_match( '~(?:youtu\.be/|youtube\.com/(?:watch\?v=|shorts/|embed/))([\w-]{6,})~', $url, $m ) ) {
		return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0&modestbranding=1';
	}
	if ( preg_match( '~vimeo\.com/(\d+)~', $url, $m ) ) {
		return 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1';
	}
	return $url;
}

/**
 * First image item for a post.
 */
function nmd_cover( $post_id ) {
	foreach ( nmd_media_items( $post_id ) as $it ) {
		if ( 'image' === $it['type'] ) {
			return $it;
		}
	}
	return null;
}

/**
 * Responsive <img>.
 *
 * @param array  $it    Media item.
 * @param string $sizes sizes attribute.
 * @param array  $attr  Extra attributes.
 */
function nmd_img( $it, $sizes = '(min-width: 900px) 50vw, 100vw', $attr = array() ) {
	if ( ! $it ) {
		return '<div class="ph" aria-hidden="true"></div>';
	}
	$defaults = array(
		'loading'  => 'lazy',
		'decoding' => 'async',
		'alt'      => $it['alt'] ?? '',
		'class'    => '',
	);
	$attr     = wp_parse_args( $attr, $defaults );
	$html     = '<img src="' . esc_url( $it['src'] ) . '"';
	if ( ! empty( $it['srcset'] ) ) {
		$html .= ' srcset="' . esc_attr( $it['srcset'] ) . '" sizes="' . esc_attr( $sizes ) . '"';
	}
	if ( ! empty( $it['w'] ) && ! empty( $it['h'] ) ) {
		$html .= ' width="' . (int) $it['w'] . '" height="' . (int) $it['h'] . '"';
	}
	foreach ( $attr as $k => $v ) {
		if ( '' === $v && 'alt' !== $k ) {
			continue;
		}
		$html .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
	}
	return $html . '>';
}

/**
 * Default alt text: "<Project title> — <category> by North Metal Design".
 */
function nmd_alt_for( $post_id, $index = 0 ) {
	$terms = get_the_terms( $post_id, 'nmd_category' );
	$cat   = $terms && ! is_wp_error( $terms ) ? $terms[0]->name : '';
	$t     = get_the_title( $post_id );
	return trim( sprintf( '%s%s — custom metalwork by North Metal Design%s', $t, $cat && stripos( $t, $cat ) === false ? ' (' . $cat . ')' : '', $index ? ', photo ' . ( $index + 1 ) : '' ) );
}
