<?php
/**
 * Contact + quote request handling.
 *
 * - Works with JS (REST, fetch) and without JS (admin-post fallback + redirect).
 * - Every submission is stored as a "Solicitud" (nmd_lead) so nothing is lost if e-mail fails.
 * - Spam protection: honeypot, signed time token, per-IP rate limit, optional Cloudflare Turnstile.
 * - Attachments are stored outside public access (deny-all folder) and served only to editors.
 */
defined( 'ABSPATH' ) || exit;

const NMD_ALLOWED_UPLOADS = array(
	'jpg|jpeg' => 'image/jpeg',
	'png'      => 'image/png',
	'webp'     => 'image/webp',
	'heic'     => 'image/heic',
	'pdf'      => 'application/pdf',
	'dwg'      => 'application/acad',
	'dxf'      => 'application/dxf',
);

function nmd_form_token() {
	$t = time();
	return $t . '.' . substr( hash_hmac( 'sha256', (string) $t, wp_salt( 'nonce' ) ), 0, 16 );
}

function nmd_check_token( $token ) {
	$parts = explode( '.', (string) $token );
	if ( 2 !== count( $parts ) ) {
		return false;
	}
	list( $t, $sig ) = $parts;
	if ( ! hash_equals( substr( hash_hmac( 'sha256', $t, wp_salt( 'nonce' ) ), 0, 16 ), $sig ) ) {
		return false;
	}
	$age = time() - (int) $t;
	return $age >= 3 && $age <= DAY_IN_SECONDS * 2; // Bots submit instantly; stale pages expire.
}

function nmd_client_ip_hash() {
	$ip = $_SERVER['REMOTE_ADDR'] ?? '';
	return hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) );
}

/**
 * Shared hidden fields for both forms.
 */
function nmd_form_guard_fields( $kind ) {
	printf( '<input type="hidden" name="action" value="nmd_lead"><input type="hidden" name="kind" value="%s">', esc_attr( $kind ) );
	printf( '<input type="hidden" name="nmd_t" value="%s">', esc_attr( nmd_form_token() ) );
	printf( '<input type="hidden" name="page" value="%s">', esc_attr( home_url( add_query_arg( array() ) ) ) );
	echo '<div class="hp" aria-hidden="true"><label>Company website <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label></div>';
	if ( nmd_opt( 'turnstile_site' ) ) {
		printf( '<div class="cf-turnstile" data-sitekey="%s" data-theme="dark"></div>', esc_attr( nmd_opt( 'turnstile_site' ) ) );
	}
}

/**
 * Field definitions per form kind → sanitize callback + required flag.
 */
function nmd_form_schema( $kind ) {
	$common = array(
		'name'    => array( 'sanitize_text_field', true ),
		'email'   => array( 'sanitize_email', true ),
		'phone'   => array( 'sanitize_text_field', false ),
		'consent' => array( 'sanitize_text_field', false ),
	);
	if ( 'quote' === $kind ) {
		return $common + array(
			'project_type'      => array( 'sanitize_text_field', true ),
			'sector'            => array( 'sanitize_text_field', false ),
			'location'          => array( 'sanitize_text_field', false ),
			'dimensions'        => array( 'sanitize_text_field', false ),
			'materials'         => array( 'sanitize_text_field', false ),
			'finish'            => array( 'sanitize_text_field', false ),
			'services'          => array( 'sanitize_text_field', false ),
			'timeline'          => array( 'sanitize_text_field', false ),
			'budget'            => array( 'sanitize_text_field', false ),
			'description'       => array( 'sanitize_textarea_field', true ),
			'preferred_contact' => array( 'sanitize_text_field', false ),
		);
	}
	return $common + array(
		'topic'   => array( 'sanitize_text_field', false ),
		'message' => array( 'sanitize_textarea_field', true ),
	);
}

/**
 * Core handler.
 *
 * @return int|WP_Error Lead ID.
 */
function nmd_handle_lead( array $p, array $files ) {
	$kind = ( $p['kind'] ?? '' ) === 'quote' ? 'quote' : 'contact';

	// Honeypot → pretend success, store nothing.
	if ( ! empty( $p['website_url'] ) ) {
		return 0;
	}
	if ( ! nmd_check_token( $p['nmd_t'] ?? '' ) ) {
		return new WP_Error( 'nmd_token', 'Your session expired. Please reload the page and try again.', array( 'status' => 400 ) );
	}

	// Rate limit: 6 submissions / 15 min per IP.
	$ip_hash = nmd_client_ip_hash();
	$rl_key  = 'nmd_rl_' . substr( $ip_hash, 0, 20 );
	$count   = (int) get_transient( $rl_key );
	if ( $count >= 6 ) {
		return new WP_Error( 'nmd_rate', 'Too many requests. Please call us or try again in a few minutes.', array( 'status' => 429 ) );
	}
	set_transient( $rl_key, $count + 1, 15 * MINUTE_IN_SECONDS );

	// Optional Turnstile.
	$secret = nmd_opt( 'turnstile_secret' );
	if ( $secret && nmd_opt( 'turnstile_site' ) ) {
		$resp = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 8,
				'body'    => array(
					'secret'   => $secret,
					'response' => (string) ( $p['cf-turnstile-response'] ?? '' ),
					'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
				),
			)
		);
		$ok   = ! is_wp_error( $resp ) && ! empty( json_decode( wp_remote_retrieve_body( $resp ), true )['success'] );
		if ( ! $ok ) {
			return new WP_Error( 'nmd_captcha', 'We could not verify you are human. Please try again.', array( 'status' => 400 ) );
		}
	}

	$data   = array();
	$errors = array();
	foreach ( nmd_form_schema( $kind ) as $key => $def ) {
		$raw = $p[ $key ] ?? '';
		if ( is_array( $raw ) ) {
			$raw = implode( ', ', array_map( 'strval', $raw ) );
		}
		$val = call_user_func( $def[0], wp_unslash( (string) $raw ) );
		$val = mb_substr( $val, 0, 'sanitize_textarea_field' === $def[0] ? 5000 : 200 );
		if ( $def[1] && '' === trim( $val ) ) {
			$errors[ $key ] = 'Required';
		}
		if ( '' !== $val ) {
			$data[ $key ] = $val;
		}
	}
	if ( ! empty( $data['email'] ) && ! is_email( $data['email'] ) ) {
		$errors['email'] = 'Invalid e-mail';
	}
	if ( empty( $data['consent'] ) ) {
		$errors['consent'] = 'Required';
	}
	if ( $errors ) {
		return new WP_Error( 'nmd_invalid', 'Please review the highlighted fields.', array( 'status' => 422, 'fields' => $errors ) );
	}
	unset( $data['consent'] );

	// Attachments.
	$stored = array();
	if ( 'quote' === $kind && ! empty( $files['attachments'] ) ) {
		$stored = nmd_store_uploads( $files['attachments'] );
		if ( is_wp_error( $stored ) ) {
			return $stored;
		}
	}

	$title = sprintf(
		'%s — %s%s',
		'quote' === $kind ? 'Cotización' : 'Contacto',
		$data['name'],
		! empty( $data['project_type'] ) ? ' · ' . $data['project_type'] : ''
	);
	$lead_id = wp_insert_post(
		array(
			'post_type'   => 'nmd_lead',
			'post_status' => 'private',
			'post_title'  => $title,
		),
		true
	);
	if ( is_wp_error( $lead_id ) ) {
		return $lead_id;
	}
	update_post_meta( $lead_id, '_nmd_kind', $kind );
	update_post_meta( $lead_id, '_nmd_data', $data );
	update_post_meta( $lead_id, '_nmd_files', $stored );
	update_post_meta( $lead_id, '_nmd_status', 'new' );
	update_post_meta(
		$lead_id,
		'_nmd_meta',
		array(
			'page' => esc_url_raw( (string) ( $p['page'] ?? '' ) ),
			'ip'   => $ip_hash,
			'ua'   => substr( sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] ?? '' ), 0, 200 ),
		)
	);

	nmd_send_lead_emails( $lead_id, $kind, $data, $stored );
	do_action( 'nmd_lead_created', $lead_id, $kind, $data );
	return $lead_id;
}

/**
 * Save uploads into a private folder.
 *
 * @return array|WP_Error List of {name,path,size}.
 */
function nmd_store_uploads( $f ) {
	$max   = max( 1, (int) nmd_opt( 'max_upload_mb', 10 ) ) * MB_IN_BYTES;
	$names = (array) ( $f['name'] ?? array() );
	if ( count( array_filter( $names ) ) > 6 ) {
		return new WP_Error( 'nmd_files', 'You can attach up to 6 files.', array( 'status' => 422 ) );
	}
	$dir = nmd_private_dir() . '/' . gmdate( 'Y-m' );
	wp_mkdir_p( $dir );
	$out = array();
	foreach ( $names as $i => $name ) {
		if ( ! $name || UPLOAD_ERR_OK !== (int) $f['error'][ $i ] ) {
			continue;
		}
		$tmp  = $f['tmp_name'][ $i ];
		$size = (int) $f['size'][ $i ];
		if ( $size > $max ) {
			return new WP_Error( 'nmd_files', sprintf( '“%s” is larger than %d MB.', sanitize_file_name( $name ), $max / MB_IN_BYTES ), array( 'status' => 422 ) );
		}
		$check = wp_check_filetype_and_ext( $tmp, $name, NMD_ALLOWED_UPLOADS );
		if ( empty( $check['ext'] ) ) {
			return new WP_Error( 'nmd_files', sprintf( '“%s” is not an accepted file type (JPG, PNG, WEBP, HEIC, PDF, DWG, DXF).', sanitize_file_name( $name ) ), array( 'status' => 422 ) );
		}
		$safe = wp_generate_password( 12, false ) . '-' . sanitize_file_name( $name );
		$dest = $dir . '/' . $safe;
		if ( ! is_uploaded_file( $tmp ) || ! @move_uploaded_file( $tmp, $dest ) ) { // phpcs:ignore
			if ( ! @rename( $tmp, $dest ) ) { // phpcs:ignore
				continue;
			}
		}
		$out[] = array(
			'name' => sanitize_file_name( $name ),
			'path' => str_replace( nmd_private_dir() . '/', '', $dest ),
			'size' => $size,
		);
	}
	return $out;
}

function nmd_private_dir() {
	$up  = wp_upload_dir();
	$dir = $up['basedir'] . '/nmd-private';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore
		file_put_contents( $dir . '/index.html', '' ); // phpcs:ignore
	}
	return $dir;
}

/**
 * Editors download private attachments through here.
 */
add_action(
	'admin_post_nmd_file',
	function () {
		$lead = absint( $_GET['lead'] ?? 0 );
		$idx  = absint( $_GET['i'] ?? 0 );
		check_admin_referer( 'nmd_file_' . $lead );
		if ( ! current_user_can( 'edit_post', $lead ) ) {
			wp_die( 'No autorizado', 403 );
		}
		$files = (array) get_post_meta( $lead, '_nmd_files', true );
		if ( empty( $files[ $idx ]['path'] ) ) {
			wp_die( 'Archivo no encontrado', 404 );
		}
		$path = realpath( nmd_private_dir() . '/' . $files[ $idx ]['path'] );
		if ( ! $path || ! str_starts_with( $path, realpath( nmd_private_dir() ) ) || ! is_file( $path ) ) {
			wp_die( 'Archivo no encontrado', 404 );
		}
		$type = wp_check_filetype( $path, NMD_ALLOWED_UPLOADS );
		nocache_headers();
		header( 'Content-Type: ' . ( $type['type'] ?: 'application/octet-stream' ) );
		header( 'Content-Disposition: attachment; filename="' . rawurlencode( $files[ $idx ]['name'] ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Length: ' . filesize( $path ) );
		readfile( $path ); // phpcs:ignore
		exit;
	}
);

function nmd_lead_file_url( $lead_id, $i ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=nmd_file&lead=' . (int) $lead_id . '&i=' . (int) $i ), 'nmd_file_' . (int) $lead_id );
}

/**
 * Notification + auto-reply e-mails.
 */
function nmd_send_lead_emails( $lead_id, $kind, $data, $files ) {
	$to = array_filter( array_map( 'trim', explode( ',', (string) nmd_opt( 'quote' === $kind ? 'quote_recipients' : 'lead_recipients' ) ) ), 'is_email' );
	if ( ! $to ) {
		$to = array( get_option( 'admin_email' ) );
	}
	$rows = '';
	foreach ( $data as $k => $v ) {
		$rows .= sprintf(
			'<tr><td style="padding:8px 12px;color:#8a9097;font:13px/1.4 Arial;width:160px;vertical-align:top">%s</td><td style="padding:8px 12px;font:15px/1.5 Arial;color:#111">%s</td></tr>',
			esc_html( ucwords( str_replace( '_', ' ', $k ) ) ),
			nl2br( esc_html( $v ) )
		);
	}
	if ( $files ) {
		$rows .= '<tr><td style="padding:8px 12px;color:#8a9097;font:13px Arial">Files</td><td style="padding:8px 12px;font:15px Arial">' . count( $files ) . ' attachment(s) — available in the admin panel</td></tr>';
	}
	$admin_link = admin_url( 'post.php?post=' . (int) $lead_id . '&action=edit' );
	$subject    = sprintf( '[%s] %s — %s', nmd_opt( 'brand_short' ), 'quote' === $kind ? 'New quote request' : 'New message', $data['name'] );
	$body       = nmd_email_frame(
		'quote' === $kind ? 'New quote request' : 'New website message',
		'<table style="border-collapse:collapse;width:100%">' . $rows . '</table><p style="margin:24px 0 0"><a href="' . esc_url( $admin_link ) . '" style="background:#ff7a1a;color:#140a02;padding:12px 20px;border-radius:999px;text-decoration:none;font:600 14px Arial">Open in admin panel</a></p>'
	);
	$headers = array( 'Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . $data['name'] . ' <' . $data['email'] . '>' );

	$attach = array();
	$total  = 0;
	foreach ( (array) $files as $f ) {
		$path   = nmd_private_dir() . '/' . $f['path'];
		$total += (int) $f['size'];
		if ( $total < 15 * MB_IN_BYTES && is_file( $path ) ) {
			$attach[] = $path;
		}
	}
	$sent = wp_mail( $to, $subject, $body, $headers, $attach );
	update_post_meta( $lead_id, '_nmd_mailed', $sent ? 1 : 0 );

	if ( nmd_opt( 'autoreply' ) ) {
		$first = strtok( $data['name'], ' ' );
		$msg   = sprintf(
			'<p style="font:16px/1.6 Arial;color:#111">Hi %s,</p><p style="font:16px/1.6 Arial;color:#111">Thank you for reaching out to %s. We received your %s and a member of our team will get back to you. %s</p><p style="font:16px/1.6 Arial;color:#111">If it is urgent, call us at <a href="%s">%s</a>.</p><p style="font:16px/1.6 Arial;color:#111">— %s<br><span style="color:#8a9097">%s</span></p>',
			esc_html( $first ),
			esc_html( nmd_opt( 'company_name' ) ),
			'quote' === $kind ? 'quote request' : 'message',
			esc_html( nmd_opt( 'response_promise' ) ),
			esc_attr( nmd_phone_href() ),
			esc_html( nmd_opt( 'phone' ) ),
			esc_html( nmd_opt( 'brand_short' ) ),
			esc_html( nmd_address_line() )
		);
		wp_mail(
			$data['email'],
			'We received your request — ' . nmd_opt( 'brand_short' ),
			nmd_email_frame( 'Request received', $msg ),
			array( 'Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . nmd_opt( 'email' ) )
		);
	}
}

function nmd_email_frame( $title, $inner ) {
	return '<!doctype html><html><body style="margin:0;background:#ece8e1;padding:24px"><table role="presentation" style="max-width:640px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;width:100%"><tr><td style="background:#0b0c0e;padding:20px 24px"><img src="' . esc_url( NMD_URI . '/assets/img/logo-sm.png' ) . '" width="56" alt="North Metal Design" style="vertical-align:middle"> <span style="color:#ece8e1;font:700 16px Arial;letter-spacing:.06em;margin-left:12px;vertical-align:middle">NORTH METAL DESIGN</span></td></tr><tr><td style="padding:28px 24px"><h1 style="font:700 22px Arial;margin:0 0 16px;color:#0b0c0e">' . esc_html( $title ) . '</h1>' . $inner . '</td></tr></table></body></html>';
}

/**
 * REST endpoint.
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'nmd/v1',
			'/lead',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $req ) {
					$res = nmd_handle_lead( $req->get_body_params(), $req->get_file_params() );
					if ( is_wp_error( $res ) ) {
						return $res;
					}
					return array(
						'ok'      => true,
						'message' => 'Thank you — your request is in. ' . nmd_opt( 'response_promise' ),
					);
				},
			)
		);
		register_rest_route(
			'nmd/v1',
			'/token',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => fn() => array( 't' => nmd_form_token() ),
			)
		);
	}
);

/**
 * No-JS fallback.
 */
function nmd_admin_post_lead() {
	$res  = nmd_handle_lead( $_POST, $_FILES ); // phpcs:ignore WordPress.Security.NonceVerification
	$back = wp_get_referer() ?: home_url( '/' );
	$back = remove_query_arg( array( 'sent', 'err' ), $back );
	if ( is_wp_error( $res ) ) {
		wp_safe_redirect( add_query_arg( 'err', rawurlencode( $res->get_error_message() ), $back ) . '#form' );
	} else {
		wp_safe_redirect( add_query_arg( 'sent', 1, $back ) . '#form' );
	}
	exit;
}
add_action( 'admin_post_nopriv_nmd_lead', 'nmd_admin_post_lead' );
add_action( 'admin_post_nmd_lead', 'nmd_admin_post_lead' );
