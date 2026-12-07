<?php
/**
 * Unit tests (bonus) for the tracking helper and payload validation.
 *
 * Runs without WordPress: a few core functions are stubbed below.
 * Usage: php tests/test-tracking-validation.php   (or npm run test:php)
 *
 * @package UniPro
 */

// phpcs:disable

define( 'ABSPATH', __DIR__ . '/' );

class WP_Error {
	public $code;
	public function __construct( $code = '', $message = '', $data = array() ) {
		$this->code = $code;
	}
}
function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
function apply_filters( $hook, $value ) { return $value; }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_title( $s ) {
	$s = strtolower( strip_tags( (string) $s ) );
	$s = preg_replace( '/[^a-z0-9\s-]/', '', $s );
	return trim( preg_replace( '/[\s-]+/', '-', $s ), '-' );
}
function wp_json_encode( $data, $flags = 0 ) { return json_encode( $data, $flags ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function add_action() {}

require dirname( __DIR__ ) . '/inc/tracking.php';

$passed = 0;
$failed = 0;
function check( $label, $condition ) {
	global $passed, $failed;
	if ( $condition ) {
		++$passed;
		echo "  \u{2713} {$label}\n";
	} else {
		++$failed;
		echo "  \u{2717} {$label}\n";
	}
}

$valid = array(
	'type'         => 'click',
	'event'        => 'link',
	'link'         => array( 'label' => 'apply-now' ),
	'content_data' => array(
		'sectionName' => 'programme-overview',
		'uiComponent' => 'componentLink',
	),
);

echo "Helper\n";
check( 'builds the exact payload from the brief', unipro_track_payload( 'link', 'apply-now', 'programme-overview', 'componentLink' ) === $valid );
$button = unipro_track_payload( 'button', 'Open Enquiry Form', 'programme-overview', 'componentButton' );
check( 'button payload keyed "button" with slug label', isset( $button['button']['label'] ) && 'open-enquiry-form' === $button['button']['label'] && ! isset( $button['link'] ) );
check( 'unknown event falls back to link', 'link' === unipro_track_payload( 'hover', 'x', 's', 'c' )['event'] );
check( 'attribute is escaped JSON', false !== strpos( unipro_track_attr( 'link', 'a', 's', 'c' ), 'data-track="{&quot;type&quot;' ) );
check( 'label truncated to 60 chars', 60 === strlen( unipro_track_label( str_repeat( 'ab', 50 ) ) ) );

echo "Validation\n";
check( 'accepts a valid payload', $valid === unipro_validate_track_payload( $valid ) );
check( 'rejects non-array', is_wp_error( unipro_validate_track_payload( 'x' ) ) );
check( 'rejects type != click', is_wp_error( unipro_validate_track_payload( array_merge( $valid, array( 'type' => 'view' ) ) ) ) );
check( 'rejects event not allowed', is_wp_error( unipro_validate_track_payload( array_merge( $valid, array( 'event' => 'submit' ) ) ) ) );
check( 'rejects label that is not a slug', is_wp_error( unipro_validate_track_payload( array_merge( $valid, array( 'link' => array( 'label' => 'Apply Now!' ) ) ) ) ) );
check( 'rejects label over 60 chars', is_wp_error( unipro_validate_track_payload( array_merge( $valid, array( 'link' => array( 'label' => str_repeat( 'a', 61 ) ) ) ) ) ) );
check( 'rejects missing content_data field', is_wp_error( unipro_validate_track_payload( array_merge( $valid, array( 'content_data' => array( 'sectionName' => 'x' ) ) ) ) ) );
check( 'rejects non-string content_data', is_wp_error( unipro_validate_track_payload( array_merge( $valid, array( 'content_data' => array( 'sectionName' => array(), 'uiComponent' => 'c' ) ) ) ) ) );

$dirty                              = $valid;
$dirty['extra']                     = 'drop me';
$dirty['link']['href']              = 'https://evil.test';
$dirty['content_data']['email']     = 'a@b.c';
$dirty['content_data']['sectionName'] = '<b>programme-overview</b>';
$clean                              = unipro_validate_track_payload( $dirty );
check( 'drops unknown keys at every level', ! isset( $clean['extra'] ) && ! isset( $clean['link']['href'] ) && ! isset( $clean['content_data']['email'] ) );
check( 'sanitizes content_data strings', 'programme-overview' === $clean['content_data']['sectionName'] );

echo "Page path\n";
check( 'keeps only the path', '/programmes/undergraduate' === unipro_track_page_path( 'https://site.test/programmes/undergraduate?email=a@b.c#x' ) );
check( 'rejects non-strings', '' === unipro_track_page_path( array() ) );

echo "\n{$passed} passed, {$failed} failed\n";
exit( $failed ? 1 : 0 );
