<?php
/**
 * "Register your interest" lead form: options, private storage and endpoint.
 *
 * Submissions are stored as private "Enquiries" (under Programs in the admin)
 * and the site admin is emailed. Nothing from the form reaches the tracking log.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

const UNIPRO_ENQUIRY_CPT = 'program_enquiry';

/**
 * Private post type for submissions.
 */
function unipro_register_enquiry_type() {
	register_post_type(
		UNIPRO_ENQUIRY_CPT,
		array(
			'labels'          => array(
				'name'          => __( 'Enquiries', 'unipro' ),
				'singular_name' => __( 'Enquiry', 'unipro' ),
				'all_items'     => __( 'Enquiries', 'unipro' ),
				'edit_item'     => __( 'View Enquiry', 'unipro' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'edit.php?post_type=' . UNIPRO_CPT,
			'show_in_rest'    => false,
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		)
	);
}
add_action( 'init', 'unipro_register_enquiry_type' );

/**
 * Select options for the form. Filterable.
 *
 * @return array
 */
function unipro_enquiry_options() {
	return apply_filters(
		'unipro_enquiry_options',
		array(
			'enquiring_as' => array(
				'student'   => __( 'Prospective student', 'unipro' ),
				'parent'    => __( 'Parent / guardian', 'unipro' ),
				'counsellor' => __( 'School counsellor / agent', 'unipro' ),
				'other'     => __( 'Other', 'unipro' ),
			),
			'countries'    => array(
				'India'                => array( 'Mumbai', 'Delhi', 'Bengaluru', 'Pune', 'Chennai', 'Hyderabad', 'Kolkata', 'Ahmedabad' ),
				'United Arab Emirates' => array( 'Dubai', 'Abu Dhabi', 'Sharjah' ),
				'United Kingdom'       => array( 'London', 'Aberdeen', 'Edinburgh', 'Manchester' ),
				'Other'                => array( 'Other' ),
			),
		)
	);
}

/**
 * Programme options with their level (term slug) for the dependent select.
 *
 * @return array[] id, title, level.
 */
function unipro_enquiry_programmes() {
	$items = array();
	foreach ( unipro_get_program_ids() as $id ) {
		$term    = unipro_get_program_type( $id );
		$items[] = array(
			'id'    => $id,
			'title' => get_the_title( $id ),
			'level' => $term ? $term->slug : '',
		);
	}
	return $items;
}

/**
 * Register the endpoint.
 */
function unipro_register_enquiry_route() {
	register_rest_route(
		'programs/v1',
		'/enquiry',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'unipro_handle_enquiry',
			// Public lead form; protected by a form nonce, honeypot, rate limit and validation.
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'unipro_register_enquiry_route' );

/**
 * Validate a submission.
 *
 * @param array $raw Raw JSON body.
 * @return array{data:array,errors:array}
 */
function unipro_validate_enquiry( $raw ) {
	$options = unipro_enquiry_options();
	$errors  = array();
	$get     = static function ( $key ) use ( $raw ) {
		return isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? trim( (string) $raw[ $key ] ) : '';
	};

	$data = array(
		'enquiring_as' => sanitize_key( $get( 'enquiring_as' ) ),
		'level'        => sanitize_key( $get( 'level' ) ),
		'programme'    => absint( $get( 'programme' ) ),
		'first_name'   => sanitize_text_field( $get( 'first_name' ) ),
		'last_name'    => sanitize_text_field( $get( 'last_name' ) ),
		'country'      => sanitize_text_field( $get( 'country' ) ),
		'city'         => sanitize_text_field( $get( 'city' ) ),
		'phone'        => preg_replace( '/[^0-9+]/', '', $get( 'phone' ) ),
		'email'        => sanitize_email( $get( 'email' ) ),
	);

	if ( ! isset( $options['enquiring_as'][ $data['enquiring_as'] ] ) ) {
		$errors['enquiring_as'] = __( 'Please choose an option.', 'unipro' );
	}
	if ( ! in_array( $data['level'], unipro_type_slugs(), true ) ) {
		$errors['level'] = __( 'Please choose a level.', 'unipro' );
	}
	$term = $data['programme'] ? unipro_get_program_type( $data['programme'] ) : null;
	if ( ! $data['programme'] || UNIPRO_CPT !== get_post_type( $data['programme'] ) || 'publish' !== get_post_status( $data['programme'] ) || ! $term || $term->slug !== $data['level'] ) {
		$errors['programme'] = __( 'Please choose a programme.', 'unipro' );
	}
	foreach ( array( 'first_name', 'last_name' ) as $key ) {
		if ( '' === $data[ $key ] || strlen( $data[ $key ] ) > 60 ) {
			$errors[ $key ] = __( 'This field is required.', 'unipro' );
		}
	}
	if ( ! isset( $options['countries'][ $data['country'] ] ) ) {
		$errors['country'] = __( 'Please choose a country.', 'unipro' );
	} elseif ( ! in_array( $data['city'], $options['countries'][ $data['country'] ], true ) ) {
		$errors['city'] = __( 'Please choose a city.', 'unipro' );
	}
	if ( ! preg_match( '/^\+?[0-9]{7,15}$/', $data['phone'] ) ) {
		$errors['phone'] = __( 'Please enter a valid phone number.', 'unipro' );
	}
	if ( ! is_email( $data['email'] ) ) {
		$errors['email'] = __( 'Please enter a valid email address.', 'unipro' );
	}

	return array(
		'data'   => $data,
		'errors' => $errors,
	);
}

/**
 * Handle a submission.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function unipro_handle_enquiry( WP_REST_Request $request ) {
	if ( strlen( (string) $request->get_body() ) > 4096 ) {
		return new WP_Error( 'unipro_enquiry_large', __( 'Request too large.', 'unipro' ), array( 'status' => 413 ) );
	}

	$raw = $request->get_json_params();
	if ( ! is_array( $raw ) ) {
		return new WP_Error( 'unipro_enquiry_malformed', __( 'Malformed request.', 'unipro' ), array( 'status' => 400 ) );
	}

	$nonce = isset( $raw['_nonce'] ) ? sanitize_text_field( (string) $raw['_nonce'] ) : '';
	if ( ! wp_verify_nonce( $nonce, 'unipro_enquiry' ) ) {
		return new WP_Error( 'unipro_enquiry_nonce', __( 'Your session expired. Please reload the page and try again.', 'unipro' ), array( 'status' => 403 ) );
	}

	// Honeypot: real visitors never fill this hidden field.
	if ( ! empty( $raw['website'] ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'unipro_enq_' . substr( wp_hash( $ip . gmdate( 'YmdH' ) ), 0, 16 );
	if ( (int) get_transient( $key ) >= 10 ) {
		return new WP_Error( 'unipro_enquiry_rate', __( 'Too many submissions. Please try again later.', 'unipro' ), array( 'status' => 429 ) );
	}
	set_transient( $key, (int) get_transient( $key ) + 1, HOUR_IN_SECONDS );

	$result = unipro_validate_enquiry( $raw );
	if ( $result['errors'] ) {
		return new WP_Error(
			'unipro_enquiry_invalid',
			__( 'Please check the highlighted fields.', 'unipro' ),
			array(
				'status' => 422,
				'fields' => $result['errors'],
			)
		);
	}

	$data    = $result['data'];
	$post_id = wp_insert_post(
		array(
			'post_type'   => UNIPRO_ENQUIRY_CPT,
			'post_status' => 'private',
			'post_title'  => sprintf( '%s %s – %s', $data['first_name'], $data['last_name'], get_the_title( $data['programme'] ) ),
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		return new WP_Error( 'unipro_enquiry_save', __( 'We could not save your enquiry. Please try again.', 'unipro' ), array( 'status' => 500 ) );
	}

	foreach ( $data as $field => $value ) {
		update_post_meta( $post_id, '_enquiry_' . $field, $value );
	}

	if ( apply_filters( 'unipro_enquiry_send_email', true ) ) {
		$lines = array();
		foreach ( $data as $field => $value ) {
			$lines[] = ucwords( str_replace( '_', ' ', $field ) ) . ': ' . ( 'programme' === $field ? get_the_title( $value ) : $value );
		}
		wp_mail(
			get_option( 'admin_email' ),
			/* translators: %s: programme title. */
			sprintf( __( 'New programme enquiry: %s', 'unipro' ), get_the_title( $data['programme'] ) ),
			implode( "\n", $lines )
		);
	}

	do_action( 'unipro_enquiry_submitted', $post_id, $data );

	return new WP_REST_Response( array( 'ok' => true ), 201 );
}

/**
 * Show the submitted fields on the (read-only) enquiry screen.
 */
function unipro_enquiry_meta_box() {
	add_meta_box(
		'unipro-enquiry-data',
		__( 'Enquiry details', 'unipro' ),
		static function ( $post ) {
			$fields = array( 'enquiring_as', 'level', 'programme', 'first_name', 'last_name', 'country', 'city', 'phone', 'email' );
			echo '<table class="widefat striped"><tbody>';
			foreach ( $fields as $field ) {
				$value = get_post_meta( $post->ID, '_enquiry_' . $field, true );
				if ( 'programme' === $field ) {
					$value = get_the_title( (int) $value );
				}
				echo '<tr><th scope="row">' . esc_html( ucwords( str_replace( '_', ' ', $field ) ) ) . '</th><td>' . esc_html( (string) $value ) . '</td></tr>';
			}
			echo '</tbody></table>';
		},
		UNIPRO_ENQUIRY_CPT,
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_' . UNIPRO_ENQUIRY_CPT, 'unipro_enquiry_meta_box' );
