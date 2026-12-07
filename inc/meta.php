<?php
/**
 * Programme meta: registration, React meta box and save handler.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Limits used by both the sanitizers and the React UI.
 */
const UNIPRO_MAX_SECTIONS = 20;

/**
 * Register meta with register_post_meta() and show_in_rest.
 */
function unipro_register_meta() {
	$auth = static function ( $allowed, $meta_key, $post_id ) {
		return current_user_can( 'edit_post', $post_id );
	};

	register_post_meta(
		UNIPRO_CPT,
		UNIPRO_META_YEAR,
		array(
			'type'              => 'string',
			'description'       => __( 'Academic year, e.g. 2025-26', 'unipro' ),
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => 'unipro_sanitize_short_text',
			'auth_callback'     => $auth,
		)
	);

	register_post_meta(
		UNIPRO_CPT,
		UNIPRO_META_DURATION,
		array(
			'type'              => 'string',
			'description'       => __( 'Duration, e.g. 3 Years', 'unipro' ),
			'single'            => true,
			'default'           => '',
			'show_in_rest'      => true,
			'sanitize_callback' => 'unipro_sanitize_short_text',
			'auth_callback'     => $auth,
		)
	);

	register_post_meta(
		UNIPRO_CPT,
		UNIPRO_META_SECTIONS,
		array(
			'type'              => 'array',
			'description'       => __( 'Repeatable content sections', 'unipro' ),
			'single'            => true,
			'default'           => array(),
			'show_in_rest'      => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'title'       => array( 'type' => 'string' ),
							'description' => array( 'type' => 'string' ),
							'image_id'    => array( 'type' => 'integer' ),
						),
					),
				),
			),
			'sanitize_callback' => 'unipro_sanitize_sections',
			'auth_callback'     => $auth,
		)
	);
}
add_action( 'init', 'unipro_register_meta', 6 );

/**
 * Sanitize a short single-line value (max 40 characters).
 *
 * @param mixed $value Raw value.
 * @return string
 */
function unipro_sanitize_short_text( $value ) {
	$value = sanitize_text_field( (string) $value );
	return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 40 ) : substr( $value, 0, 40 );
}

/**
 * Sanitize the repeater: keep known keys, drop empty rows, cap the count.
 *
 * @param mixed $value Raw value.
 * @return array
 */
function unipro_sanitize_sections( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}

	$clean = array();
	foreach ( $value as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$title       = isset( $row['title'] ) ? sanitize_text_field( (string) $row['title'] ) : '';
		$description = isset( $row['description'] ) ? sanitize_textarea_field( (string) $row['description'] ) : '';
		$image_id    = isset( $row['image_id'] ) ? absint( $row['image_id'] ) : 0;

		if ( $image_id && ! wp_attachment_is_image( $image_id ) ) {
			$image_id = 0;
		}
		if ( '' === $title && '' === $description && ! $image_id ) {
			continue;
		}

		$clean[] = array(
			'title'       => function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 200 ) : substr( $title, 0, 200 ),
			'description' => $description,
			'image_id'    => $image_id,
		);

		if ( count( $clean ) >= UNIPRO_MAX_SECTIONS ) {
			break;
		}
	}

	return $clean;
}

/**
 * Validation errors for the save handler (shown as an admin notice).
 *
 * @param string $year     Academic year.
 * @param string $duration Duration.
 * @param array  $sections Sections.
 * @return string[]
 */
function unipro_validate_program_meta( $year, $duration, $sections ) {
	$errors = array();
	if ( '' !== $year && ! preg_match( '/^\d{4}-\d{2}$/', $year ) ) {
		$errors[] = __( 'Academic year should look like 2025-26.', 'unipro' );
	}
	if ( '' === $year ) {
		$errors[] = __( 'Academic year is empty.', 'unipro' );
	}
	if ( '' === $duration ) {
		$errors[] = __( 'Duration is empty.', 'unipro' );
	}
	foreach ( $sections as $index => $section ) {
		if ( '' === $section['title'] ) {
			/* translators: %d: section number. */
			$errors[] = sprintf( __( 'Content section %d has no title.', 'unipro' ), $index + 1 );
		}
	}
	return $errors;
}

/**
 * Register the meta box that hosts the React app.
 */
function unipro_add_meta_box() {
	add_meta_box(
		'unipro-program-details',
		__( 'Programme details', 'unipro' ),
		'unipro_render_meta_box',
		UNIPRO_CPT,
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_' . UNIPRO_CPT, 'unipro_add_meta_box' );

/**
 * Meta box markup: React mount point + hidden JSON field + nonce.
 *
 * @param WP_Post $post Current post.
 */
function unipro_render_meta_box( $post ) {
	$sections = get_post_meta( $post->ID, UNIPRO_META_SECTIONS, true );
	$sections = is_array( $sections ) ? $sections : array();

	foreach ( $sections as &$section ) {
		$section['image_url'] = $section['image_id'] ? (string) wp_get_attachment_image_url( $section['image_id'], 'medium' ) : '';
	}
	unset( $section );

	$initial = array(
		'academicYear' => (string) get_post_meta( $post->ID, UNIPRO_META_YEAR, true ),
		'duration'     => (string) get_post_meta( $post->ID, UNIPRO_META_DURATION, true ),
		'sections'     => $sections,
		'maxSections'  => UNIPRO_MAX_SECTIONS,
	);

	wp_nonce_field( 'unipro_save_program_meta', 'unipro_program_meta_nonce' );
	?>
	<input type="hidden" name="unipro_program_meta" id="unipro-program-meta-input" value="<?php echo esc_attr( wp_json_encode( $initial ) ); ?>" />
	<div id="unipro-program-meta-root" data-initial="<?php echo esc_attr( wp_json_encode( $initial ) ); ?>">
		<p class="unipro-meta-loading"><?php esc_html_e( 'Loading programme details…', 'unipro' ); ?></p>
	</div>
	<?php
}

/**
 * Save handler: nonce, autosave, capability, then validate and sanitize.
 *
 * @param int $post_id Post ID.
 */
function unipro_save_program_meta( $post_id ) {
	if ( ! isset( $_POST['unipro_program_meta_nonce'], $_POST['unipro_program_meta'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['unipro_program_meta_nonce'] ) ), 'unipro_save_program_meta' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// JSON produced by the React UI; every value is sanitized below.
	$raw  = wp_unslash( $_POST['unipro_program_meta'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$data = json_decode( (string) $raw, true );
	if ( ! is_array( $data ) ) {
		return;
	}

	$year     = unipro_sanitize_short_text( isset( $data['academicYear'] ) ? $data['academicYear'] : '' );
	$duration = unipro_sanitize_short_text( isset( $data['duration'] ) ? $data['duration'] : '' );
	$sections = unipro_sanitize_sections( isset( $data['sections'] ) ? $data['sections'] : array() );

	update_post_meta( $post_id, UNIPRO_META_YEAR, $year );
	update_post_meta( $post_id, UNIPRO_META_DURATION, $duration );
	update_post_meta( $post_id, UNIPRO_META_SECTIONS, $sections );

	$errors = unipro_validate_program_meta( $year, $duration, $sections );
	if ( $errors ) {
		set_transient( 'unipro_meta_errors_' . get_current_user_id(), $errors, 60 );
	} else {
		delete_transient( 'unipro_meta_errors_' . get_current_user_id() );
	}
}
add_action( 'save_post_' . UNIPRO_CPT, 'unipro_save_program_meta' );

/**
 * Show validation warnings after saving (classic screen reload).
 */
function unipro_meta_admin_notice() {
	$screen = get_current_screen();
	if ( ! $screen || UNIPRO_CPT !== $screen->post_type ) {
		return;
	}
	$errors = get_transient( 'unipro_meta_errors_' . get_current_user_id() );
	if ( ! $errors ) {
		return;
	}
	delete_transient( 'unipro_meta_errors_' . get_current_user_id() );
	echo '<div class="notice notice-warning is-dismissible"><p><strong>' . esc_html__( 'Programme details need attention:', 'unipro' ) . '</strong></p><ul>';
	foreach ( (array) $errors as $error ) {
		echo '<li>' . esc_html( $error ) . '</li>';
	}
	echo '</ul></div>';
}
add_action( 'admin_notices', 'unipro_meta_admin_notice' );

/**
 * Load the compiled React app and the media library on programme screens.
 *
 * @param string $hook Admin page hook.
 */
function unipro_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || UNIPRO_CPT !== $screen->post_type ) {
		return;
	}

	$asset_file = UNIPRO_DIR . '/build/admin.asset.php';
	if ( ! file_exists( $asset_file ) ) {
		return;
	}
	$asset = require $asset_file;

	wp_enqueue_media();
	wp_enqueue_script( 'unipro-admin', get_theme_file_uri( 'build/admin.js' ), $asset['dependencies'], $asset['version'], true );
	wp_set_script_translations( 'unipro-admin', 'unipro', UNIPRO_DIR . '/languages' );

	if ( file_exists( UNIPRO_DIR . '/build/admin.css' ) ) {
		wp_enqueue_style( 'unipro-admin', get_theme_file_uri( 'build/admin.css' ), array(), $asset['version'] );
	}
}
add_action( 'admin_enqueue_scripts', 'unipro_admin_assets' );

/**
 * Programme data used by templates.
 *
 * @param int $post_id Programme ID.
 * @return array{year:string,duration:string,sections:array}
 */
function unipro_get_program_meta( $post_id ) {
	$sections = get_post_meta( $post_id, UNIPRO_META_SECTIONS, true );
	return array(
		'year'     => (string) get_post_meta( $post_id, UNIPRO_META_YEAR, true ),
		'duration' => (string) get_post_meta( $post_id, UNIPRO_META_DURATION, true ),
		'sections' => is_array( $sections ) ? $sections : array(),
	);
}
