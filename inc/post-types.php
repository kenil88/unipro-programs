<?php
/**
 * Programme CPT, programme-type taxonomy, default terms and activation tasks.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register CPT "program" and taxonomy "program-type".
 */
function unipro_register_content_types() {
	register_post_type(
		UNIPRO_CPT,
		array(
			'labels'        => array(
				'name'               => __( 'Programs', 'unipro' ),
				'singular_name'      => __( 'Program', 'unipro' ),
				'add_new'            => __( 'Add Program', 'unipro' ),
				'add_new_item'       => __( 'Add New Program', 'unipro' ),
				'edit_item'          => __( 'Edit Program', 'unipro' ),
				'new_item'           => __( 'New Program', 'unipro' ),
				'view_item'          => __( 'View Program', 'unipro' ),
				'search_items'       => __( 'Search Programs', 'unipro' ),
				'not_found'          => __( 'No programs found.', 'unipro' ),
				'not_found_in_trash' => __( 'No programs found in Trash.', 'unipro' ),
				'all_items'          => __( 'All Programs', 'unipro' ),
				'menu_name'          => __( 'Programs', 'unipro' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'has_archive'   => UNIPRO_SLUG,
			'rewrite'       => array(
				'slug'       => UNIPRO_SLUG,
				'with_front' => false,
			),
			'menu_position' => 20,
			'menu_icon'     => 'dashicons-welcome-learn-more',
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'custom-fields', 'revisions' ),
			'taxonomies'    => array( UNIPRO_TAX ),
		)
	);

	register_taxonomy(
		UNIPRO_TAX,
		UNIPRO_CPT,
		array(
			'labels'            => array(
				'name'          => __( 'Program Types', 'unipro' ),
				'singular_name' => __( 'Program Type', 'unipro' ),
				'menu_name'     => __( 'Program Types', 'unipro' ),
				'all_items'     => __( 'All Program Types', 'unipro' ),
				'edit_item'     => __( 'Edit Program Type', 'unipro' ),
				'add_new_item'  => __( 'Add New Program Type', 'unipro' ),
				'parent_item'   => __( 'Parent Program Type', 'unipro' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'query_var'         => UNIPRO_TAX,
			// Fallback base; pretty /programmes/{term} URLs are added in inc/routing.php.
			'rewrite'           => array(
				'slug'         => UNIPRO_SLUG . '/type',
				'with_front'   => false,
				'hierarchical' => false,
			),
		)
	);
}
add_action( 'init', 'unipro_register_content_types', 5 );

/**
 * Create the two required terms if missing.
 */
function unipro_ensure_default_terms() {
	$defaults = array(
		'undergraduate' => array(
			__( 'Undergraduate', 'unipro' ),
			__( 'Bachelor degrees that build strong foundations and industry-ready skills from day one.', 'unipro' ),
		),
		'postgraduate'  => array(
			__( 'Postgraduate', 'unipro' ),
			__( 'Master degrees for graduates ready to deepen their expertise and lead in their field.', 'unipro' ),
		),
	);

	foreach ( $defaults as $slug => $data ) {
		if ( ! term_exists( $slug, UNIPRO_TAX ) ) {
			wp_insert_term(
				$data[0],
				UNIPRO_TAX,
				array(
					'slug'        => $slug,
					'description' => $data[1],
				)
			);
		}
	}
}

/**
 * Theme activation ("flush rewrites on activation" for a theme = after_switch_theme).
 * Runs on init priority 99, after the CPT and taxonomy are registered.
 */
function unipro_on_activation() {
	unipro_ensure_default_terms();
	unipro_refresh_type_slugs();
	unipro_add_type_rewrite_rules();

	if ( ! get_option( 'unipro_seeded' ) && function_exists( 'unipro_seed_content' ) ) {
		unipro_seed_content();
	}

	unipro_schedule_log_cleanup();
	flush_rewrite_rules( false );
}
add_action( 'after_switch_theme', 'unipro_on_activation' );

/**
 * Theme deactivation: drop our rewrite rules and cron.
 */
function unipro_on_deactivation() {
	wp_clear_scheduled_hook( 'unipro_track_cleanup' );
	delete_option( 'rewrite_rules' );
}
add_action( 'switch_theme', 'unipro_on_deactivation' );

/**
 * Invalidate caches when programmes change.
 */
add_action( 'save_post_' . UNIPRO_CPT, 'unipro_bump_cache' );
add_action( 'deleted_post', 'unipro_bump_cache' );
add_action( 'set_object_terms', 'unipro_bump_cache' );
