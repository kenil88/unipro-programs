<?php
/**
 * UniPro theme bootstrap.
 *
 * Everything (CPT, meta, routing, REST, tracking) lives in the theme because
 * the brief does not allow third-party or custom plugins.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

define( 'UNIPRO_VERSION', '1.0.0' );
define( 'UNIPRO_DIR', get_template_directory() );

$unipro_includes = array(
	'inc/helpers.php',
	'inc/setup.php',
	'inc/customizer.php',
	'inc/post-types.php',
	'inc/meta.php',
	'inc/routing.php',
	'inc/template-tags.php',
	'inc/tracking.php',
	'inc/rest.php',
	'inc/enquiry.php',
	'inc/schema.php',
	'inc/seeder.php',
);

foreach ( $unipro_includes as $unipro_file ) {
	require_once UNIPRO_DIR . '/' . $unipro_file;
}

unset( $unipro_includes, $unipro_file );
