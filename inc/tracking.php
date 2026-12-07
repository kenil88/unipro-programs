<?php
/**
 * Click tracking: payload helper, validation, REST endpoint and JSON Lines log.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

const UNIPRO_TRACK_MAX_BODY = 2048; // Bytes.

/* -------------------------------------------------------------------------
 * 1. Payload helper (the only place the payload array is built)
 * ---------------------------------------------------------------------- */

/**
 * Build the click payload array.
 *
 * @param string $event     'link' or 'button'.
 * @param string $label     Short label, turned into a slug.
 * @param string $section   sectionName, e.g. programme-overview.
 * @param string $component uiComponent, e.g. componentLink.
 * @return array
 */
function unipro_track_payload( $event, $label, $section, $component ) {
	$event = in_array( $event, unipro_track_allowed_events(), true ) ? $event : 'link';

	return array(
		'type'         => 'click',
		'event'        => $event,
		$event         => array(
			'label' => unipro_track_label( $label ),
		),
		'content_data' => array(
			'sectionName' => sanitize_text_field( $section ),
			'uiComponent' => sanitize_text_field( $component ),
		),
	);
}

/**
 * Payload as JSON (for places where WordPress escapes the attribute itself,
 * such as nav_menu_link_attributes).
 *
 * @param string $event     Event.
 * @param string $label     Label.
 * @param string $section   Section.
 * @param string $component Component.
 * @return string
 */
function unipro_track_json( $event, $label, $section, $component ) {
	return (string) wp_json_encode( unipro_track_payload( $event, $label, $section, $component ) );
}

/**
 * Escaped ` data-track="..."` attribute, ready to concatenate into HTML.
 *
 * @param string $event     Event.
 * @param string $label     Label.
 * @param string $section   Section.
 * @param string $component Component.
 * @return string
 */
function unipro_track_attr( $event, $label, $section, $component ) {
	return ' data-track="' . esc_attr( unipro_track_json( $event, $label, $section, $component ) ) . '"';
}

/**
 * Echo the attribute inside a template tag:
 * <a href="…"<?php unipro_the_track_attr( 'link', 'apply-now', 'programme-overview', 'componentLink' ); ?>>
 *
 * @param string $event     Event.
 * @param string $label     Label.
 * @param string $section   Section.
 * @param string $component Component.
 */
function unipro_the_track_attr( $event, $label, $section, $component ) {
	echo ' data-track="' . esc_attr( unipro_track_json( $event, $label, $section, $component ) ) . '"';
}

/**
 * Allowed event names.
 *
 * @return string[]
 */
function unipro_track_allowed_events() {
	return (array) apply_filters( 'unipro_track_allowed_events', array( 'link', 'button' ) );
}

/**
 * Normalise a label to a short slug (max 60 chars).
 *
 * @param string $label Label.
 * @return string
 */
function unipro_track_label( $label ) {
	$slug = sanitize_title( (string) $label );
	return substr( $slug, 0, 60 );
}

/* -------------------------------------------------------------------------
 * 2. Validation (strict; unknown keys are dropped)
 * ---------------------------------------------------------------------- */

/**
 * Validate and rebuild a payload received from the browser.
 *
 * @param mixed $raw Decoded payload.
 * @return array|WP_Error Clean payload or error.
 */
function unipro_validate_track_payload( $raw ) {
	if ( ! is_array( $raw ) ) {
		return new WP_Error( 'unipro_track_invalid', 'Payload must be an object.', array( 'status' => 400 ) );
	}

	if ( ! isset( $raw['type'] ) || 'click' !== $raw['type'] ) {
		return new WP_Error( 'unipro_track_invalid_type', 'type must be "click".', array( 'status' => 400 ) );
	}

	$event = isset( $raw['event'] ) && is_string( $raw['event'] ) ? $raw['event'] : '';
	if ( ! in_array( $event, unipro_track_allowed_events(), true ) ) {
		return new WP_Error( 'unipro_track_invalid_event', 'event is not allowed.', array( 'status' => 400 ) );
	}

	$label = isset( $raw[ $event ]['label'] ) && is_string( $raw[ $event ]['label'] ) ? $raw[ $event ]['label'] : '';
	if ( '' === $label || strlen( $label ) > 60 || ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $label ) ) {
		return new WP_Error( 'unipro_track_invalid_label', 'label must be a short slug.', array( 'status' => 400 ) );
	}

	$content = isset( $raw['content_data'] ) && is_array( $raw['content_data'] ) ? $raw['content_data'] : array();
	$clean   = array();
	foreach ( array( 'sectionName', 'uiComponent' ) as $key ) {
		$value = isset( $content[ $key ] ) && is_string( $content[ $key ] ) ? $content[ $key ] : '';
		if ( '' === $value || strlen( $value ) > 60 ) {
			return new WP_Error( 'unipro_track_invalid_content', $key . ' must be a short string.', array( 'status' => 400 ) );
		}
		$clean[ $key ] = sanitize_text_field( $value );
	}

	return array(
		'type'         => 'click',
		'event'        => $event,
		$event         => array( 'label' => sanitize_title( $label ) ),
		'content_data' => $clean,
	);
}

/**
 * Keep only the path of a page URL (no query string, no host).
 *
 * @param mixed $url Raw URL or path.
 * @return string
 */
function unipro_track_page_path( $url ) {
	if ( ! is_string( $url ) || strlen( $url ) > 300 ) {
		return '';
	}
	$path = wp_parse_url( $url, PHP_URL_PATH );
	if ( ! is_string( $path ) || '' === $path ) {
		return '';
	}
	return '/' . ltrim( preg_replace( '#[^A-Za-z0-9/_\-.%]#', '', $path ), '/' );
}

/* -------------------------------------------------------------------------
 * 3. Log file
 * ---------------------------------------------------------------------- */

/**
 * Log directory: wp-content/uploads/logs (filterable).
 *
 * @return string
 */
function unipro_track_log_dir() {
	$uploads = wp_upload_dir( null, false );
	return (string) apply_filters( 'unipro_track_log_dir', trailingslashit( $uploads['basedir'] ) . 'logs' );
}

/**
 * Today's log file: uploads/logs/data-track-YYYY-MM-DD.log (filterable).
 *
 * The brief asks for both "data-track.log" and daily files, so the name is
 * data-track + the date.
 *
 * @param string $date Y-m-d, defaults to today (UTC).
 * @return string
 */
function unipro_track_log_file( $date = '' ) {
	$date = $date ? $date : gmdate( 'Y-m-d' );
	$path = trailingslashit( unipro_track_log_dir() ) . 'data-track-' . $date . '.log';
	return (string) apply_filters( 'unipro_track_log_path', $path, $date );
}

/**
 * Create the log directory with deny rules and an index.php.
 *
 * @param string $dir Directory.
 * @return bool
 */
function unipro_track_prepare_dir( $dir ) {
	if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
		return false;
	}

	$guards = array(
		'.htaccess'  => "# Deny web access to tracking logs.\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n",
		'index.php'  => "<?php\n// Silence is golden.\n",
		'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n",
	);
	foreach ( $guards as $name => $contents ) {
		$file = trailingslashit( $dir ) . $name;
		if ( ! file_exists( $file ) ) {
			file_put_contents( $file, $contents ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
	}
	return is_writable( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
}

/**
 * Append one JSON line with an exclusive lock.
 *
 * @param array  $payload   Clean payload.
 * @param string $page_path Page path.
 * @return true|WP_Error
 */
function unipro_track_write( $payload, $page_path ) {
	$file = unipro_track_log_file();

	if ( ! unipro_track_prepare_dir( dirname( $file ) ) ) {
		return new WP_Error( 'unipro_track_dir', 'Log directory is not writable.', array( 'status' => 500 ) );
	}

	$line = wp_json_encode(
		array(
			'timestamp' => gmdate( 'c' ),
			'page_url'  => $page_path,
			'payload'   => $payload,
		),
		JSON_UNESCAPED_SLASHES
	);

	// Direct append is intentional: WP_Filesystem has no atomic append with LOCK_EX.
	$written = @file_put_contents( $file, $line . "\n", FILE_APPEND | LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.NoSilencedErrors.Discouraged

	if ( false === $written ) {
		return new WP_Error( 'unipro_track_write', 'Could not write the tracking log.', array( 'status' => 500 ) );
	}
	return true;
}

/* -------------------------------------------------------------------------
 * 4. REST endpoint: POST /wp-json/programs/v1/track
 * ---------------------------------------------------------------------- */

/**
 * Register the route.
 */
function unipro_register_track_route() {
	register_rest_route(
		'programs/v1',
		'/track',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'unipro_handle_track',
			/*
			 * Public on purpose: anonymous visitors generate the clicks.
			 * Protection: a page nonce (unipro_track), strict validation with
			 * unknown keys dropped, a 2 KB body limit, per-visitor rate limiting
			 * and no personal data in the log. See README.
			 */
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'unipro_register_track_route' );

/**
 * Simple per-visitor rate limit (hashed, truncated IP — never stored raw).
 *
 * @return bool True if allowed.
 */
function unipro_track_rate_ok() {
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key   = 'unipro_trl_' . substr( wp_hash( $ip . gmdate( 'YmdHi' ) ), 0, 16 );
	$hits  = (int) get_transient( $key );
	$limit = (int) apply_filters( 'unipro_track_rate_limit', 120 ); // Per minute.

	if ( $hits >= $limit ) {
		return false;
	}
	set_transient( $key, $hits + 1, MINUTE_IN_SECONDS );
	return true;
}

/**
 * Handle a tracking request.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function unipro_handle_track( WP_REST_Request $request ) {
	$body = (string) $request->get_body();

	if ( strlen( $body ) > UNIPRO_TRACK_MAX_BODY ) {
		return new WP_Error( 'unipro_track_too_large', 'Payload too large.', array( 'status' => 413 ) );
	}

	if ( apply_filters( 'unipro_track_require_nonce', true ) ) {
		$nonce = (string) $request->get_param( '_utn' );
		if ( ! wp_verify_nonce( $nonce, 'unipro_track' ) ) {
			return new WP_Error( 'unipro_track_nonce', 'Invalid or expired token.', array( 'status' => 403 ) );
		}
	}

	if ( ! unipro_track_rate_ok() ) {
		return new WP_Error( 'unipro_track_rate', 'Too many requests.', array( 'status' => 429 ) );
	}

	$data = json_decode( $body, true );
	if ( ! is_array( $data ) || ! isset( $data['payload'] ) ) {
		return new WP_Error( 'unipro_track_malformed', 'Malformed JSON body.', array( 'status' => 400 ) );
	}

	$payload = unipro_validate_track_payload( $data['payload'] );
	if ( is_wp_error( $payload ) ) {
		return $payload;
	}

	$page = unipro_track_page_path( isset( $data['page_url'] ) ? $data['page_url'] : '' );
	if ( '' === $page ) {
		$page = unipro_track_page_path( (string) wp_get_referer() );
	}

	$result = unipro_track_write( $payload, $page );
	if ( is_wp_error( $result ) ) {
		// Never break the page: report the failure and let the client ignore it.
		return $result;
	}

	return new WP_REST_Response( null, 204 );
}

/* -------------------------------------------------------------------------
 * 5. Cleanup: delete logs older than 30 days (WP-Cron, daily)
 * ---------------------------------------------------------------------- */

/**
 * Schedule the daily cleanup.
 */
function unipro_schedule_log_cleanup() {
	if ( ! wp_next_scheduled( 'unipro_track_cleanup' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'unipro_track_cleanup' );
	}
}
add_action( 'init', 'unipro_schedule_log_cleanup' );

/**
 * Remove old daily logs.
 */
function unipro_cleanup_logs() {
	$days  = (int) apply_filters( 'unipro_track_retention_days', 30 );
	$files = glob( trailingslashit( unipro_track_log_dir() ) . 'data-track-*.log' );
	if ( ! $files ) {
		return;
	}
	$cutoff = time() - $days * DAY_IN_SECONDS;
	foreach ( $files as $file ) {
		if ( filemtime( $file ) < $cutoff ) {
			wp_delete_file( $file );
		}
	}
}
add_action( 'unipro_track_cleanup', 'unipro_cleanup_logs' );
