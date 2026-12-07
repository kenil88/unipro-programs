<?php
/**
 * Read endpoint used by the Interactivity API filter:
 * GET /wp-json/programs/v1/programs?type=all|undergraduate|postgraduate
 *
 * Returns the same server-rendered card HTML as the templates, so cards keep
 * their data-track attributes and the delegated tracker covers them without
 * re-binding.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the route.
 */
function unipro_register_programs_route() {
	register_rest_route(
		'programs/v1',
		'/programs',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'unipro_handle_programs',
			'permission_callback' => '__return_true', // Public, read-only, published content only.
			'args'                => array(
				'type' => array(
					'type'              => 'string',
					'default'           => 'all',
					'sanitize_callback' => 'sanitize_key',
					'validate_callback' => static function ( $value ) {
						$value = sanitize_key( $value );
						return 'all' === $value || in_array( $value, unipro_type_slugs(), true );
					},
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'unipro_register_programs_route' );

/**
 * Handle the request.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function unipro_handle_programs( WP_REST_Request $request ) {
	$type      = $request->get_param( 'type' );
	$cache_key = 'unipro_results_' . $type . '_' . unipro_cache_version();
	$data      = get_transient( $cache_key );

	if ( false === $data ) {
		$results = unipro_render_program_results( $type );
		$heading = unipro_programs_heading( $type );
		$data    = array(
			'type'        => $type,
			'html'        => $results['html'],
			'count'       => $results['count'],
			'heading'     => $heading,
			'title'       => ( 'all' === $type ? __( 'All Programmes', 'unipro' ) : $heading ) . ' – ' . get_bloginfo( 'name' ),
			'breadcrumbs' => unipro_breadcrumbs_html( unipro_get_breadcrumbs( $type ) ),
			'url'         => unipro_programs_url( $type ),
		);
		set_transient( $cache_key, $data, HOUR_IN_SECONDS );
	}

	$response = new WP_REST_Response( $data );
	$response->header( 'Cache-Control', 'public, max-age=300' );
	return $response;
}
