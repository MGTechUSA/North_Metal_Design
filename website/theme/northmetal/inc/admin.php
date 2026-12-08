<?php
/**
 * Admin experience: dashboard, leads list, CSV export, assets, login branding.
 */
defined( 'ABSPATH' ) || exit;

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		wp_enqueue_style( 'nmd-admin', NMD_URI . '/assets/admin.css', array(), NMD_VERSION );
		$screen = get_current_screen();
		$needs  = in_array( $screen->post_type ?? '', array( 'nmd_project', 'nmd_service' ), true ) || str_contains( $hook, 'nmd' );
		if ( $needs ) {
			wp_enqueue_media();
			wp_enqueue_script( 'nmd-admin', NMD_URI . '/assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), NMD_VERSION, true );
			wp_localize_script( 'nmd-admin', 'NMDAdmin', array( 'nonce' => wp_create_nonce( 'nmd_import' ), 'ajax' => admin_url( 'admin-ajax.php' ) ) );
		}
	}
);

function nmd_lead_counts() {
	global $wpdb;
	$rows = $wpdb->get_results( "SELECT pm.meta_value s, COUNT(*) c FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID=pm.post_id WHERE pm.meta_key='_nmd_status' AND p.post_type='nmd_lead' AND p.post_status<>'trash' GROUP BY pm.meta_value", OBJECT_K ); // phpcs:ignore
	$out  = array();
	foreach ( nmd_lead_statuses() as $k => $l ) {
		$out[ $k ] = isset( $rows[ $k ] ) ? (int) $rows[ $k ]->c : 0;
	}
	return $out;
}

function nmd_render_dashboard_page() {
	$queue   = count( nmd_import_queue() );
	$counts  = nmd_lead_counts();
	$seeded  = get_option( 'nmd_seeded' );
	$msg     = isset( $_GET['seeded'] ) ? sanitize_text_field( wp_unslash( $_GET['seeded'] ) ) : ''; // phpcs:ignore
	$recent  = get_posts( array( 'post_type' => 'nmd_lead', 'post_status' => 'private', 'posts_per_page' => 6 ) );
	?>
	<div class="wrap nmd-admin nmd-dash">
		<h1><img src="<?php echo esc_url( NMD_URI . '/assets/img/logo-sm.webp' ); ?>" alt="" width="34"> North Metal Design — Panel</h1>
		<?php if ( $msg ) : ?><div class="notice notice-success"><p>Contenido inicial creado: <?php echo esc_html( $msg ); ?>.</p></div><?php endif; ?>
		<?php if ( nmd_opt( 'staging_mode' ) ) : ?>
			<div class="notice notice-info"><p><strong>Modo staging activo:</strong> el sitio está oculto a Google. Desactívalo en <a href="<?php echo esc_url( admin_url( 'admin.php?page=nmd-settings' ) ); ?>">Ajustes → SEO</a> solo al publicar en el dominio principal.</p></div>
		<?php endif; ?>

		<div class="nmd-cards">
			<a class="nmd-card" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=nmd_project' ) ); ?>"><span class="dashicons dashicons-format-gallery"></span><b>Nuevo proyecto</b><small>Fotos, videos, categoría, materiales</small></a>
			<a class="nmd-card" href="<?php echo esc_url( admin_url( 'edit.php?post_type=nmd_project' ) ); ?>"><span class="dashicons dashicons-images-alt2"></span><b>Proyectos</b><small><?php echo (int) wp_count_posts( 'nmd_project' )->publish; ?> publicados</small></a>
			<a class="nmd-card" href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>"><span class="dashicons dashicons-admin-media"></span><b>Fotos y videos</b><small>Biblioteca de medios</small></a>
			<a class="nmd-card" href="<?php echo esc_url( admin_url( 'edit.php?post_type=nmd_lead' ) ); ?>"><span class="dashicons dashicons-email-alt"></span><b>Solicitudes</b><small><?php echo (int) $counts['new']; ?> nuevas</small></a>
			<a class="nmd-card" href="<?php echo esc_url( admin_url( 'admin.php?page=nmd-settings' ) ); ?>"><span class="dashicons dashicons-admin-settings"></span><b>Ajustes</b><small>Contacto, redes, SEO, formularios</small></a>
			<a class="nmd-card" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank"><span class="dashicons dashicons-external"></span><b>Ver sitio</b><small>Se abre en otra pestaña</small></a>
		</div>

		<div class="nmd-cols">
			<section class="nmd-panel">
				<h2>Solicitudes recientes</h2>
				<p class="nmd-pills">
					<?php foreach ( nmd_lead_statuses() as $k => $l ) : ?>
						<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=nmd_lead&nmd_status=' . $k ) ); ?>" class="nmd-pill s-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $l ); ?> <b><?php echo (int) $counts[ $k ]; ?></b></a>
					<?php endforeach; ?>
				</p>
				<?php if ( $recent ) : ?>
					<table class="widefat striped"><tbody>
						<?php foreach ( $recent as $r ) : ?>
							<tr><td><a href="<?php echo esc_url( get_edit_post_link( $r ) ); ?>"><?php echo esc_html( $r->post_title ); ?></a></td><td><?php echo esc_html( nmd_lead_statuses()[ get_post_meta( $r->ID, '_nmd_status', true ) ?: 'new' ] ); ?></td><td><?php echo esc_html( human_time_diff( get_post_time( 'U', true, $r ) ) ); ?></td></tr>
						<?php endforeach; ?>
					</tbody></table>
				<?php else : ?>
					<p>Aún no hay solicitudes.</p>
				<?php endif; ?>
				<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=nmd_export_leads' ), 'nmd_export' ) ); ?>">Exportar solicitudes (CSV)</a></p>
			</section>

			<section class="nmd-panel" id="importer">
				<h2>Fotos del sitio actual</h2>
				<?php if ( $queue ) : ?>
					<p><strong><?php echo (int) $queue; ?></strong> fotos todavía se muestran enlazadas desde northmetaldesign.com. Impórtalas a la Biblioteca de medios para que el sitio nuevo sea independiente (se procesan de 3 en 3; puedes cerrar y continuar después).</p>
					<p><button class="button button-primary" id="nmd-import-start" type="button">Importar fotos ahora</button></p>
					<div class="nmd-progress" hidden><div class="bar"><span></span></div><p class="status mono"></p></div>
				<?php else : ?>
					<p>✔ Todas las fotos están en la Biblioteca de medios.</p>
				<?php endif; ?>
				<hr>
				<h2>Contenido inicial</h2>
				<p>Crea páginas, categorías, proyectos, servicios, materiales, equipo y menú a partir de los datos publicados en el sitio actual. No duplica lo que ya existe.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="nmd_seed"><?php wp_nonce_field( 'nmd_seed' ); ?>
					<button class="button"><?php echo $seeded ? 'Volver a ejecutar (sin duplicar)' : 'Crear contenido inicial'; ?></button>
				</form>
			</section>

			<section class="nmd-panel">
				<h2>Datos por confirmar</h2>
				<p>Para no publicar información no verificada, estas secciones están ocultas hasta que confirmes los datos en Ajustes:</p>
				<ul class="ul-disc">
					<li>Cifras de la empresa (proyectos, equipo, clientes satisfechos): <em><?php echo nmd_opt( 'stats_enabled' ) ? 'visibles' : 'ocultas'; ?></em>.</li>
					<li>Testimonios: se muestran solo si añades testimonios reales con su fuente.</li>
					<li>Función del correo estimates@: las cotizaciones van a <?php echo esc_html( nmd_opt( 'quote_recipients' ) ); ?>.</li>
					<li>Garantía y especificaciones de Safe Closet: no se publican afirmaciones técnicas.</li>
				</ul>
			</section>
		</div>
	</div>
	<?php
}

/* ---- Leads list ---- */
add_filter(
	'manage_nmd_lead_posts_columns',
	function () {
		return array(
			'cb'         => '<input type="checkbox">',
			'title'      => 'Solicitud',
			'nmd_kind'   => 'Tipo',
			'nmd_email'  => 'Correo',
			'nmd_phone'  => 'Teléfono',
			'nmd_status' => 'Estado',
			'date'       => 'Fecha',
		);
	}
);
add_action(
	'manage_nmd_lead_posts_custom_column',
	function ( $col, $id ) {
		$data = (array) get_post_meta( $id, '_nmd_data', true );
		switch ( $col ) {
			case 'nmd_kind':
				echo 'quote' === get_post_meta( $id, '_nmd_kind', true ) ? 'Cotización' : 'Contacto';
				break;
			case 'nmd_email':
				echo isset( $data['email'] ) ? '<a href="mailto:' . esc_attr( $data['email'] ) . '">' . esc_html( $data['email'] ) . '</a>' : '';
				break;
			case 'nmd_phone':
				echo esc_html( $data['phone'] ?? '' );
				break;
			case 'nmd_status':
				$s = get_post_meta( $id, '_nmd_status', true ) ?: 'new';
				echo '<span class="nmd-pill s-' . esc_attr( $s ) . '">' . esc_html( nmd_lead_statuses()[ $s ] ?? $s ) . '</span>';
				if ( '0' === (string) get_post_meta( $id, '_nmd_mailed', true ) ) {
					echo ' <span title="El correo de aviso no se pudo enviar; la solicitud está guardada aquí." class="dashicons dashicons-warning"></span>';
				}
				break;
		}
	},
	10,
	2
);
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && $q->is_main_query() && 'nmd_lead' === $q->get( 'post_type' ) && ! empty( $_GET['nmd_status'] ) ) { // phpcs:ignore
			$q->set( 'meta_key', '_nmd_status' );
			$q->set( 'meta_value', sanitize_key( $_GET['nmd_status'] ) ); // phpcs:ignore
		}
	}
);
// Private leads should be listed under "all".
add_filter(
	'wp_count_posts',
	fn( $counts ) => $counts
);

add_action(
	'admin_post_nmd_export_leads',
	function () {
		check_admin_referer( 'nmd_export' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( 'No autorizado', 403 );
		}
		$leads = get_posts( array( 'post_type' => 'nmd_lead', 'post_status' => 'private', 'posts_per_page' => -1 ) );
		$keys  = array( 'name', 'email', 'phone', 'project_type', 'sector', 'location', 'dimensions', 'materials', 'finish', 'services', 'timeline', 'budget', 'description', 'topic', 'message', 'preferred_contact' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=nmd-solicitudes-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore -- UTF-8 BOM for Excel.
		fputcsv( $out, array_merge( array( 'id', 'fecha', 'tipo', 'estado' ), $keys, array( 'notas' ) ) );
		foreach ( $leads as $l ) {
			$d   = (array) get_post_meta( $l->ID, '_nmd_data', true );
			$row = array( $l->ID, $l->post_date, get_post_meta( $l->ID, '_nmd_kind', true ), get_post_meta( $l->ID, '_nmd_status', true ) );
			foreach ( $keys as $k ) {
				$v     = (string) ( $d[ $k ] ?? '' );
				$row[] = preg_match( '/^[=+\-@]/', $v ) ? "'" . $v : $v; // CSV-injection guard.
			}
			$row[] = get_post_meta( $l->ID, '_nmd_notes', true );
			fputcsv( $out, $row );
		}
		fclose( $out ); // phpcs:ignore
		exit;
	}
);

/* ---- Dashboard widget ---- */
add_action(
	'wp_dashboard_setup',
	function () {
		wp_add_dashboard_widget(
			'nmd_leads',
			'North Metal — Solicitudes',
			function () {
				$c = nmd_lead_counts();
				printf( '<p><strong>%d</strong> nuevas · %d contactadas · %d cotizadas</p><p><a class="button button-primary" href="%s">Abrir panel</a></p>', (int) $c['new'], (int) $c['contacted'], (int) $c['quoted'], esc_url( admin_url( 'admin.php?page=nmd' ) ) );
			}
		);
	}
);

/* ---- Project list: thumbnail + featured columns ---- */
add_filter(
	'manage_nmd_project_posts_columns',
	function ( $cols ) {
		return array_slice( $cols, 0, 1, true ) + array( 'nmd_thumb' => '' ) + array_slice( $cols, 1, null, true ) + array( 'nmd_photos' => 'Fotos', 'nmd_feat' => '★' );
	}
);
add_action(
	'manage_nmd_project_posts_custom_column',
	function ( $col, $id ) {
		if ( 'nmd_thumb' === $col ) {
			$c = nmd_cover( $id );
			if ( $c ) {
				echo '<img src="' . esc_url( $c['src'] ) . '" width="56" height="56" style="object-fit:cover;border-radius:6px" alt="">';
			}
		} elseif ( 'nmd_photos' === $col ) {
			$items  = nmd_media_items( $id );
			$remote = count( nmd_remote_images( $id ) );
			echo (int) count( $items ) . ( $remote ? ' <small>(' . (int) $remote . ' por importar)</small>' : '' );
		} elseif ( 'nmd_feat' === $col ) {
			echo get_post_meta( $id, '_nmd_featured', true ) ? '★' : '';
		}
	},
	10,
	2
);

/* ---- Category cover field ---- */
add_action(
	'nmd_category_edit_form_fields',
	function ( $term ) {
		$id = (int) get_term_meta( $term->term_id, '_nmd_cover_id', true );
		echo '<tr class="form-field"><th>Foto de portada</th><td><input type="number" name="_nmd_cover_id" id="nmd-cover-id" value="' . (int) $id . '" class="small-text"> <button type="button" class="button nmd-pick-media" data-target="nmd-cover-id" data-type="image">Elegir</button>';
		if ( $id ) {
			echo '<p>' . wp_get_attachment_image( $id, 'thumbnail' ) . '</p>';
		}
		echo '</td></tr>';
		echo '<tr class="form-field"><th>Orden</th><td><input type="number" name="_nmd_order" value="' . (int) get_term_meta( $term->term_id, '_nmd_order', true ) . '" class="small-text"></td></tr>';
	}
);
add_action(
	'edited_nmd_category',
	function ( $term_id ) {
		if ( isset( $_POST['_nmd_cover_id'] ) && current_user_can( 'manage_categories' ) ) { // phpcs:ignore
			update_term_meta( $term_id, '_nmd_cover_id', absint( $_POST['_nmd_cover_id'] ) ); // phpcs:ignore
			update_term_meta( $term_id, '_nmd_order', (int) ( $_POST['_nmd_order'] ?? 0 ) ); // phpcs:ignore
		}
	}
);

/* ---- Login branding ---- */
add_action(
	'login_enqueue_scripts',
	function () {
		printf(
			'<style>body.login{background:#0b0c0e}#login h1 a{background:url(%s) center/contain no-repeat;width:120px;height:145px}.login #nav a,.login #backtoblog a{color:#ece8e1!important}.wp-core-ui .button-primary{background:#ff7a1a;border-color:#ff7a1a;color:#140a02}</style>',
			esc_url( NMD_URI . '/assets/img/logo-sm.webp' )
		);
	}
);
add_filter( 'login_headerurl', fn() => home_url( '/' ) );
add_filter( 'admin_footer_text', fn() => 'North Metal Design · Panel de administración' );

/**
 * Ordered categories helper (front-end).
 */
function nmd_categories() {
	$terms = get_terms( array( 'taxonomy' => 'nmd_category', 'hide_empty' => true ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	usort( $terms, fn( $a, $b ) => (int) get_term_meta( $a->term_id, '_nmd_order', true ) <=> (int) get_term_meta( $b->term_id, '_nmd_order', true ) );
	return $terms;
}

/**
 * Number of photos in a portfolio category (all projects).
 */
function nmd_term_photo_count( $term_id ) {
	$ids = get_posts( array( 'post_type' => 'nmd_project', 'posts_per_page' => -1, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => 'nmd_category', 'terms' => $term_id ) ) ) );
	$n   = 0;
	foreach ( $ids as $id ) {
		$n += count( nmd_media_items( $id ) );
	}
	return $n;
}
