<?php
/**
 * Meta boxes for the custom content types (no ACF dependency).
 */
defined( 'ABSPATH' ) || exit;

function nmd_meta_schema() {
	return array(
		'nmd_project'       => array(
			'title'  => 'Ficha del proyecto',
			'fields' => array(
				'_nmd_summary'  => array( 'Resumen corto (tarjetas y SEO)', 'textarea' ),
				'_nmd_location' => array( 'Ubicación (ej. Dallas, TX)', 'text' ),
				'_nmd_year'     => array( 'Año', 'text' ),
				'_nmd_sector'   => array( 'Tipo', 'select', array( '' => '—', 'residential' => 'Residencial', 'commercial' => 'Comercial', 'hospitality' => 'Hospitalidad', 'industrial' => 'Industrial' ) ),
				'_nmd_finish'   => array( 'Acabado (ej. Powder coat matte black)', 'text' ),
				'_nmd_video'    => array( 'Video (URL de YouTube/Vimeo o MP4 de la biblioteca)', 'url' ),
				'_nmd_featured' => array( 'Destacar en portada', 'checkbox' ),
			),
		),
		'nmd_service'       => array(
			'title'  => 'Detalles del servicio',
			'fields' => array(
				'_nmd_kicker'   => array( 'Número / antetítulo (ej. 01 — Design)', 'text' ),
				'_nmd_includes' => array( 'Incluye (una línea por punto)', 'textarea' ),
				'_nmd_category' => array( 'Categoría del portafolio relacionada (slug)', 'text' ),
				'_nmd_cta'      => array( 'Texto del botón', 'text' ),
			),
		),
		'nmd_member'        => array(
			'title'  => 'Datos del miembro',
			'fields' => array(
				'_nmd_role' => array( 'Cargo', 'text' ),
			),
		),
		'nmd_material_item' => array(
			'title'  => 'Propiedades del material',
			'fields' => array(
				'_nmd_props'  => array( 'Características (una por línea)', 'textarea' ),
				'_nmd_finish' => array( 'Acabados posibles', 'text' ),
				'_nmd_shader' => array( 'Muestra 3D', 'select', array( 'steel' => 'Acero', 'stainless' => 'Acero inoxidable', 'aluminum' => 'Aluminio', 'brass' => 'Latón', 'black' => 'Acero con pintura electrostática negra', 'wood' => 'Madera' ) ),
			),
		),
		'nmd_testimonial'   => array(
			'title'  => 'Autor del testimonio',
			'fields' => array(
				'_nmd_author'  => array( 'Nombre', 'text' ),
				'_nmd_context' => array( 'Proyecto / ciudad', 'text' ),
				'_nmd_source'  => array( 'Fuente verificable (URL de reseña)', 'url' ),
			),
		),
	);
}

add_action(
	'add_meta_boxes',
	function () {
		foreach ( nmd_meta_schema() as $type => $box ) {
			add_meta_box( 'nmd_meta_' . $type, $box['title'], 'nmd_render_meta_box', $type, 'normal', 'high', array( 'type' => $type ) );
		}
		add_meta_box( 'nmd_gallery', 'Galería de fotos y videos', 'nmd_render_gallery_box', array( 'nmd_project', 'nmd_service' ), 'normal', 'high' );
		add_meta_box( 'nmd_lead_view', 'Detalle de la solicitud', 'nmd_render_lead_box', 'nmd_lead', 'normal', 'high' );
		add_meta_box( 'nmd_lead_status', 'Seguimiento', 'nmd_render_lead_status_box', 'nmd_lead', 'side', 'high' );
	}
);

function nmd_render_meta_box( $post, $box ) {
	$schema = nmd_meta_schema()[ $box['args']['type'] ];
	wp_nonce_field( 'nmd_meta', 'nmd_meta_nonce' );
	echo '<table class="form-table nmd-meta" role="presentation">';
	foreach ( $schema['fields'] as $key => $def ) {
		$val = get_post_meta( $post->ID, $key, true );
		$id  = esc_attr( ltrim( $key, '_' ) );
		echo '<tr><th><label for="' . $id . '">' . esc_html( $def[0] ) . '</label></th><td>';
		switch ( $def[1] ) {
			case 'textarea':
				echo '<textarea class="large-text" rows="3" id="' . $id . '" name="' . esc_attr( $key ) . '">' . esc_textarea( $val ) . '</textarea>';
				break;
			case 'checkbox':
				echo '<input type="checkbox" id="' . $id . '" name="' . esc_attr( $key ) . '" value="1" ' . checked( $val, '1', false ) . '>';
				break;
			case 'select':
				echo '<select id="' . $id . '" name="' . esc_attr( $key ) . '">';
				foreach ( $def[2] as $k => $l ) {
					echo '<option value="' . esc_attr( $k ) . '" ' . selected( $val, $k, false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select>';
				break;
			default:
				echo '<input class="regular-text" type="' . esc_attr( $def[1] ) . '" id="' . $id . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '">';
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

function nmd_render_gallery_box( $post ) {
	$ids     = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $post->ID, '_nmd_gallery', true ) ) ) );
	$pending = nmd_remote_images( $post->ID );
	wp_nonce_field( 'nmd_meta', 'nmd_meta_nonce' );
	?>
	<p class="description">Arrastra para ordenar. La primera foto es la portada si no hay imagen destacada. Puedes añadir imágenes y videos MP4 de la Biblioteca de medios.</p>
	<input type="hidden" name="_nmd_gallery" id="nmd-gallery-input" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
	<ul class="nmd-gallery-list" id="nmd-gallery-list">
		<?php foreach ( $ids as $id ) : ?>
			<?php $is_video = str_starts_with( (string) get_post_mime_type( $id ), 'video' ); ?>
			<li data-id="<?php echo (int) $id; ?>">
				<?php
				if ( $is_video ) {
					echo '<span class="nmd-vid">▶ ' . esc_html( get_the_title( $id ) ) . '</span>';
				} else {
					echo wp_get_attachment_image( $id, 'thumbnail' );
				}
				?>
				<button type="button" class="nmd-remove" aria-label="Quitar">×</button>
			</li>
		<?php endforeach; ?>
	</ul>
	<p><button type="button" class="button button-primary" id="nmd-gallery-add">Añadir fotos o videos</button></p>
	<?php if ( $pending ) : ?>
		<div class="notice notice-warning inline"><p>
			<?php
			printf(
				'Este proyecto muestra %d foto(s) enlazadas desde el sitio actual que aún no están en la Biblioteca de medios. <a href="%s">Importarlas ahora</a>.',
				count( $pending ),
				esc_url( admin_url( 'admin.php?page=nmd' ) . '#importer' )
			);
			?>
		</p></div>
	<?php endif; ?>
	<?php
}

add_action(
	'save_post',
	function ( $post_id, $post ) {
		if ( ! isset( $_POST['nmd_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nmd_meta_nonce'] ), 'nmd_meta' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$schema = nmd_meta_schema();
		if ( isset( $schema[ $post->post_type ] ) ) {
			foreach ( $schema[ $post->post_type ]['fields'] as $key => $def ) {
				$raw = wp_unslash( $_POST[ $key ] ?? '' );
				switch ( $def[1] ) {
					case 'textarea':
						$val = sanitize_textarea_field( $raw );
						break;
					case 'checkbox':
						$val = $raw ? '1' : '';
						break;
					case 'url':
						$val = esc_url_raw( $raw );
						break;
					case 'select':
						$val = array_key_exists( $raw, $def[2] ) ? $raw : '';
						break;
					default:
						$val = sanitize_text_field( $raw );
				}
				update_post_meta( $post_id, $key, $val );
			}
		}
		if ( isset( $_POST['_nmd_gallery'] ) ) {
			$ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['_nmd_gallery'] ) ) ) ) );
			update_post_meta( $post_id, '_nmd_gallery', implode( ',', $ids ) );
		}
		if ( 'nmd_lead' === $post->post_type ) {
			$status = sanitize_key( $_POST['_nmd_status'] ?? '' );
			if ( isset( nmd_lead_statuses()[ $status ] ) ) {
				update_post_meta( $post_id, '_nmd_status', $status );
			}
			update_post_meta( $post_id, '_nmd_notes', sanitize_textarea_field( wp_unslash( $_POST['_nmd_notes'] ?? '' ) ) );
		}
	},
	10,
	2
);

function nmd_render_lead_box( $post ) {
	$data  = (array) get_post_meta( $post->ID, '_nmd_data', true );
	$files = (array) get_post_meta( $post->ID, '_nmd_files', true );
	$kind  = get_post_meta( $post->ID, '_nmd_kind', true );
	echo '<p><strong>Tipo:</strong> ' . esc_html( 'quote' === $kind ? 'Solicitud de cotización' : 'Contacto' ) . ' · <strong>Recibida:</strong> ' . esc_html( get_the_date( 'Y-m-d H:i', $post ) ) . '</p>';
	echo '<table class="widefat striped"><tbody>';
	foreach ( $data as $k => $v ) {
		if ( is_array( $v ) ) {
			$v = implode( ', ', $v );
		}
		$label = ucwords( str_replace( '_', ' ', $k ) );
		$cell  = esc_html( $v );
		if ( 'email' === $k ) {
			$cell = '<a href="mailto:' . esc_attr( $v ) . '">' . esc_html( $v ) . '</a>';
		} elseif ( 'phone' === $k ) {
			$cell = '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $v ) ) . '">' . esc_html( $v ) . '</a>';
		}
		echo '<tr><th style="width:180px">' . esc_html( $label ) . '</th><td>' . nl2br( $cell ) . '</td></tr>'; // phpcs:ignore
	}
	echo '</tbody></table>';
	if ( $files ) {
		echo '<h4>Archivos adjuntos</h4><ul>';
		foreach ( $files as $i => $f ) {
			if ( empty( $f['name'] ) ) {
				continue;
			}
			echo '<li><a href="' . esc_url( nmd_lead_file_url( $post->ID, $i ) ) . '">' . esc_html( $f['name'] ) . '</a> <span class="description">(' . esc_html( size_format( (int) $f['size'] ) ) . ')</span></li>';
		}
		echo '</ul>';
	}
	$meta = (array) get_post_meta( $post->ID, '_nmd_meta', true );
	if ( $meta ) {
		echo '<p class="description">Origen: ' . esc_html( $meta['page'] ?? '' ) . ' · IP (hash): ' . esc_html( substr( (string) ( $meta['ip'] ?? '' ), 0, 12 ) ) . '</p>';
	}
}

function nmd_render_lead_status_box( $post ) {
	wp_nonce_field( 'nmd_meta', 'nmd_meta_nonce' );
	$status = get_post_meta( $post->ID, '_nmd_status', true ) ?: 'new';
	echo '<p><label for="nmd-status"><strong>Estado</strong></label><br><select id="nmd-status" name="_nmd_status" style="width:100%">';
	foreach ( nmd_lead_statuses() as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $status, $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select></p><p><label for="nmd-notes"><strong>Notas internas</strong></label><textarea id="nmd-notes" name="_nmd_notes" rows="6" style="width:100%">' . esc_textarea( get_post_meta( $post->ID, '_nmd_notes', true ) ) . '</textarea></p>';
	$data = (array) get_post_meta( $post->ID, '_nmd_data', true );
	if ( ! empty( $data['email'] ) ) {
		echo '<p><a class="button" href="mailto:' . esc_attr( $data['email'] ) . '?subject=' . rawurlencode( 'North Metal Design — ' . get_the_title( $post ) ) . '">Responder por correo</a></p>';
	}
}
