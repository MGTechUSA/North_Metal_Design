<?php
/**
 * Content types: Projects, Services, Team, Materials, Testimonials, Leads.
 */
defined( 'ABSPATH' ) || exit;

function nmd_labels( $singular, $plural, $female = false ) {
	$new = $female ? 'Nueva' : 'Nuevo';
	return array(
		'name'               => $plural,
		'singular_name'      => $singular,
		'add_new'            => 'Añadir',
		'add_new_item'       => "$new " . mb_strtolower( $singular ),
		'edit_item'          => 'Editar ' . mb_strtolower( $singular ),
		'new_item'           => "$new " . mb_strtolower( $singular ),
		'view_item'          => 'Ver ' . mb_strtolower( $singular ),
		'search_items'       => 'Buscar ' . mb_strtolower( $plural ),
		'not_found'          => 'No hay ' . mb_strtolower( $plural ),
		'not_found_in_trash' => 'No hay ' . mb_strtolower( $plural ) . ' en la papelera',
		'all_items'          => $plural,
		'menu_name'          => $plural,
	);
}

add_action( 'init', 'nmd_register_types' );

function nmd_register_types() {
		register_post_type(
			'nmd_project',
			array(
				'labels'        => nmd_labels( 'Proyecto', 'Proyectos' ),
				'public'        => true,
				'show_in_rest'  => true,
				'show_in_menu'  => 'nmd',
				'has_archive'   => 'portfolio',
				'rewrite'       => array( 'slug' => 'projects', 'with_front' => false ),
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions' ),
				'menu_icon'     => 'dashicons-format-gallery',
				'template'      => array( array( 'core/paragraph', array( 'placeholder' => 'Describe el proyecto: reto, solución, materiales y acabado…' ) ) ),
			)
		);

		register_taxonomy(
			'nmd_category',
			'nmd_project',
			array(
				'labels'            => array(
					'name'          => 'Categorías del portafolio',
					'singular_name' => 'Categoría',
					'menu_name'     => 'Categorías',
					'add_new_item'  => 'Añadir categoría',
					'edit_item'     => 'Editar categoría',
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'portfolio', 'with_front' => false ),
			)
		);

		register_taxonomy(
			'nmd_material',
			array( 'nmd_project' ),
			array(
				'labels'            => array(
					'name'          => 'Materiales',
					'singular_name' => 'Material',
					'add_new_item'  => 'Añadir material',
				),
				'hierarchical'      => false,
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => false,
			)
		);

		register_post_type(
			'nmd_service',
			array(
				'labels'       => nmd_labels( 'Servicio', 'Servicios' ),
				'public'       => true,
				'show_in_rest' => true,
				'show_in_menu' => 'nmd',
				'has_archive'  => 'services',
				'rewrite'      => array( 'slug' => 'services', 'with_front' => false ),
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions' ),
				'menu_icon'    => 'dashicons-hammer',
			)
		);

		register_post_type(
			'nmd_material_item',
			array(
				'labels'             => nmd_labels( 'Material', 'Materiales' ),
				'public'             => false,
				'show_ui'            => true,
				'show_in_rest'       => true,
				'show_in_menu'       => 'nmd',
				'supports'           => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
				'publicly_queryable' => false,
			)
		);

		register_post_type(
			'nmd_member',
			array(
				'labels'             => nmd_labels( 'Miembro del equipo', 'Equipo' ),
				'public'             => false,
				'show_ui'            => true,
				'show_in_rest'       => true,
				'show_in_menu'       => 'nmd',
				'supports'           => array( 'title', 'thumbnail', 'page-attributes' ),
				'publicly_queryable' => false,
			)
		);

		register_post_type(
			'nmd_testimonial',
			array(
				'labels'             => nmd_labels( 'Testimonio', 'Testimonios' ),
				'public'             => false,
				'show_ui'            => true,
				'show_in_rest'       => true,
				'show_in_menu'       => 'nmd',
				'supports'           => array( 'title', 'editor', 'page-attributes' ),
				'publicly_queryable' => false,
			)
		);

		register_post_type(
			'nmd_lead',
			array(
				'labels'              => nmd_labels( 'Solicitud', 'Solicitudes', true ),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'nmd',
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'supports'            => array( 'title' ),
				'capability_type'     => 'post',
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'        => true,
				'menu_icon'           => 'dashicons-email-alt',
			)
		);
}

/**
 * Lead pipeline statuses.
 */
function nmd_lead_statuses() {
	return array(
		'new'       => 'Nueva',
		'contacted' => 'Contactado',
		'quoted'    => 'Cotizado',
		'won'       => 'Ganado',
		'lost'      => 'Perdido',
		'spam'      => 'Spam',
	);
}

/**
 * Projects archive: show everything (gallery filters client-side).
 */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( 'nmd_project' ) || $q->is_tax( 'nmd_category' ) ) {
			$q->set( 'posts_per_page', 200 );
			$q->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
		}
		if ( $q->is_post_type_archive( 'nmd_service' ) ) {
			$q->set( 'posts_per_page', 50 );
			$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
		}
	}
);
