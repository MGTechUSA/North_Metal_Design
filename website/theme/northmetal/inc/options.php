<?php
/**
 * "North Metal → Ajustes" settings screen.
 */
defined( 'ABSPATH' ) || exit;

function nmd_option_fields() {
	return array(
		'empresa'     => array(
			'label'  => 'Empresa',
			'fields' => array(
				'company_name'     => array( 'Razón social', 'text' ),
				'brand_short'      => array( 'Nombre corto', 'text' ),
				'tagline'          => array( 'Lema', 'text' ),
				'founded'          => array( 'Año de fundación', 'text', 'Se usa para "Since 2003". Déjalo vacío para ocultarlo.' ),
				'founder'          => array( 'Fundador', 'text' ),
				'service_area'     => array( 'Zona de servicio', 'text' ),
				'stats_enabled'    => array( 'Mostrar cifras', 'checkbox', 'Actívalo solo cuando las cifras estén confirmadas.' ),
				'stats'            => array( 'Cifras (una por línea: valor|etiqueta)', 'textarea', 'Ejemplo: 2,000+|Projects delivered' ),
			),
		),
		'contacto'    => array(
			'label'  => 'Contacto',
			'fields' => array(
				'phone'            => array( 'Teléfono', 'text' ),
				'email'            => array( 'Correo público', 'email' ),
				'street'           => array( 'Dirección', 'text' ),
				'city'             => array( 'Ciudad', 'text' ),
				'state'            => array( 'Estado', 'text' ),
				'zip'              => array( 'Código postal', 'text' ),
				'hours'            => array( 'Horario (visible)', 'textarea' ),
				'hours_schema'     => array( 'Horario para Google (formato Mo-Fr 08:00-17:00)', 'text' ),
				'response_promise' => array( 'Promesa de respuesta', 'text' ),
				'map_query'        => array( 'Búsqueda para el mapa', 'text' ),
			),
		),
		'portada'     => array(
			'label'  => 'Portada',
			'fields' => array(
				'hero_kicker' => array( 'Antetítulo', 'text' ),
				'hero_title'  => array( 'Título principal', 'text' ),
				'hero_sub'    => array( 'Subtítulo', 'textarea' ),
				'hero_video'  => array( 'Video de fondo opcional (ID de la Biblioteca de medios, MP4)', 'media' ),
			),
		),
		'formularios' => array(
			'label'  => 'Formularios',
			'fields' => array(
				'lead_recipients'  => array( 'Destinatarios de contacto (separados por coma)', 'text' ),
				'quote_recipients' => array( 'Destinatarios de cotizaciones (separados por coma)', 'text' ),
				'autoreply'        => array( 'Enviar confirmación automática al cliente', 'checkbox' ),
				'max_upload_mb'    => array( 'Tamaño máximo por archivo adjunto (MB)', 'number' ),
				'turnstile_site'   => array( 'Cloudflare Turnstile — Site key (opcional, antispam)', 'text' ),
				'turnstile_secret' => array( 'Cloudflare Turnstile — Secret key', 'password' ),
			),
		),
		'redes'       => array(
			'label'  => 'Redes y tienda',
			'fields' => array(
				'store_url'        => array( 'URL de la tienda', 'url' ),
				'store_label'      => array( 'Texto del enlace a la tienda', 'text' ),
				'shopify_featured' => array( 'Productos destacados de la tienda (una por línea: Título|URL|URL de imagen)', 'textarea' ),
				'instagram'        => array( 'Instagram', 'url' ),
				'facebook'         => array( 'Facebook', 'url' ),
				'tiktok'           => array( 'TikTok', 'url' ),
				'threads'          => array( 'Threads', 'url' ),
				'youtube'          => array( 'YouTube', 'url' ),
				'linkedin'         => array( 'LinkedIn', 'url' ),
				'google_reviews'   => array( 'Perfil de Google Business', 'url' ),
			),
		),
		'seo'         => array(
			'label'  => 'SEO y analítica',
			'fields' => array(
				'staging_mode'     => array( 'Modo staging: ocultar a buscadores (noindex)', 'checkbox', 'Desactívalo solo al publicar en el dominio principal.' ),
				'staging_banner'   => array( 'Mostrar aviso "Versión de revisión" a usuarios conectados', 'checkbox' ),
				'legacy_redirects' => array( 'Redirigir URLs del sitio anterior (301)', 'checkbox' ),
				'ga4_id'           => array( 'Google Analytics 4 (G-XXXX)', 'text' ),
				'meta_pixel'       => array( 'Meta Pixel ID', 'text' ),
				'gsc_verification' => array( 'Código de verificación de Google Search Console', 'text' ),
			),
		),
	);
}

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'North Metal', 'North Metal', 'edit_pages', 'nmd', 'nmd_render_dashboard_page', 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" d="M2 17V3h3l5 7 5-7h3v14h-3V8l-5 7-5-7v9z"/></svg>' ), 3 );
		add_submenu_page( 'nmd', 'Panel', 'Panel', 'edit_pages', 'nmd', 'nmd_render_dashboard_page' );
		add_submenu_page( 'nmd', 'Ajustes del sitio', 'Ajustes', 'manage_options', 'nmd-settings', 'nmd_render_settings_page' );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'nmd_options',
			'nmd_options',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'nmd_sanitize_options',
			)
		);
	}
);

function nmd_sanitize_options( $input ) {
	$clean = (array) get_option( 'nmd_options', array() );
	foreach ( nmd_option_fields() as $tab ) {
		foreach ( $tab['fields'] as $key => $def ) {
			$type = $def[1];
			$val  = $input[ $key ] ?? null;
			switch ( $type ) {
				case 'checkbox':
					$clean[ $key ] = empty( $val ) ? 0 : 1;
					break;
				case 'email':
					$clean[ $key ] = sanitize_email( (string) $val );
					break;
				case 'url':
					$clean[ $key ] = esc_url_raw( (string) $val );
					break;
				case 'number':
				case 'media':
					$clean[ $key ] = absint( $val );
					break;
				case 'textarea':
					$clean[ $key ] = sanitize_textarea_field( (string) $val );
					break;
				default:
					$clean[ $key ] = sanitize_text_field( (string) $val );
			}
		}
	}
	return $clean;
}

function nmd_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tabs = nmd_option_fields();
	$opts = wp_parse_args( (array) get_option( 'nmd_options', array() ), nmd_defaults() );
	wp_enqueue_media();
	?>
	<div class="wrap nmd-admin">
		<h1>Ajustes del sitio</h1>
		<p class="description">Datos de la empresa, contacto, formularios, redes, tienda y SEO. Todo lo que ves en la web sale de aquí o de las secciones Proyectos, Servicios y Equipo.</p>
		<nav class="nav-tab-wrapper" role="tablist">
			<?php $first = true; foreach ( $tabs as $slug => $tab ) : ?>
				<a href="#nmd-tab-<?php echo esc_attr( $slug ); ?>" class="nav-tab<?php echo $first ? ' nav-tab-active' : ''; ?>" data-nmd-tab="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $tab['label'] ); ?></a>
			<?php $first = false; endforeach; ?>
		</nav>
		<form method="post" action="options.php">
			<?php settings_fields( 'nmd_options' ); ?>
			<?php $first = true; foreach ( $tabs as $slug => $tab ) : ?>
				<section id="nmd-tab-<?php echo esc_attr( $slug ); ?>" class="nmd-tab" <?php echo $first ? '' : 'hidden'; ?>>
					<table class="form-table" role="presentation">
						<?php foreach ( $tab['fields'] as $key => $def ) : ?>
							<?php
							list( $label, $type ) = $def;
							$help                 = $def[2] ?? '';
							$id                   = 'nmd_' . $key;
							$name                 = 'nmd_options[' . $key . ']';
							$val                  = $opts[ $key ] ?? '';
							?>
							<tr>
								<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
								<td>
									<?php if ( 'textarea' === $type ) : ?>
										<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="4" class="large-text"><?php echo esc_textarea( $val ); ?></textarea>
									<?php elseif ( 'checkbox' === $type ) : ?>
										<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0">
										<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( (int) $val, 1 ); ?>>
									<?php elseif ( 'media' === $type ) : ?>
										<input type="number" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $val ); ?>" class="small-text">
										<button type="button" class="button nmd-pick-media" data-target="<?php echo esc_attr( $id ); ?>" data-type="video">Elegir de la biblioteca</button>
										<?php if ( $val ) : ?><span class="description"><?php echo esc_html( basename( (string) get_attached_file( (int) $val ) ) ); ?></span><?php endif; ?>
									<?php else : ?>
										<input type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $val ); ?>" class="regular-text" autocomplete="off">
									<?php endif; ?>
									<?php if ( $help ) : ?><p class="description"><?php echo esc_html( $help ); ?></p><?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
				</section>
			<?php $first = false; endforeach; ?>
			<?php submit_button( 'Guardar cambios' ); ?>
		</form>
	</div>
	<?php
}
