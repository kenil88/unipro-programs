<?php
/**
 * Small shared helpers and constants.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

const UNIPRO_CPT      = 'program';
const UNIPRO_TAX      = 'program-type';
const UNIPRO_SLUG     = 'programmes';
const UNIPRO_META_YEAR     = '_program_academic_year';
const UNIPRO_META_DURATION = '_program_duration';
const UNIPRO_META_SECTIONS = '_program_content_sections';

/**
 * URL of a file in the theme's assets folder.
 *
 * @param string $path Path relative to /assets.
 * @return string
 */
function unipro_asset( $path ) {
	return get_theme_file_uri( 'assets/' . ltrim( $path, '/' ) );
}

/**
 * Version string for an asset, based on file modification time.
 *
 * @param string $relative Path relative to the theme root.
 * @return string
 */
function unipro_asset_version( $relative ) {
	$file = get_theme_file_path( $relative );
	return file_exists( $file ) ? (string) filemtime( $file ) : UNIPRO_VERSION;
}

/**
 * Current cache version; bumped whenever programmes or types change.
 *
 * @return int
 */
function unipro_cache_version() {
	return (int) get_option( 'unipro_cache_version', 1 );
}

/**
 * Invalidate programme query caches.
 */
function unipro_bump_cache() {
	update_option( 'unipro_cache_version', unipro_cache_version() + 1, false );
}

/**
 * Programme types in display order (term_id ascending = creation order, so
 * Undergraduate comes before Postgraduate). Filterable.
 *
 * @return WP_Term[]
 */
function unipro_get_program_types() {
	$terms = get_terms(
		array(
			'taxonomy'   => UNIPRO_TAX,
			'hide_empty' => false,
			'orderby'    => 'term_id',
			'order'      => 'ASC',
			'parent'     => 0,
		)
	);

	if ( is_wp_error( $terms ) ) {
		return array();
	}

	return apply_filters( 'unipro_program_types', $terms );
}

/**
 * Published programme IDs, optionally for one type. Cached in a transient.
 *
 * @param string $type Term slug or 'all'.
 * @return int[]
 */
function unipro_get_program_ids( $type = 'all' ) {
	$type      = sanitize_key( $type );
	$cache_key = 'unipro_ids_' . $type . '_' . unipro_cache_version();
	$ids       = get_transient( $cache_key );

	if ( false !== $ids && is_array( $ids ) ) {
		return array_map( 'absint', $ids );
	}

	$query_args = array(
		'post_type'              => UNIPRO_CPT,
		'post_status'            => 'publish',
		'posts_per_page'         => 100,
		'orderby'                => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
		'fields'                 => 'ids',
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
	);

	if ( 'all' !== $type ) {
		$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			array(
				'taxonomy' => UNIPRO_TAX,
				'field'    => 'slug',
				'terms'    => $type,
			),
		);
	}

	$query = new WP_Query( $query_args );
	$ids   = array_map( 'absint', $query->posts );

	set_transient( $cache_key, $ids, DAY_IN_SECONDS );

	return $ids;
}

/**
 * Primary programme type term of a programme.
 *
 * @param int $post_id Programme ID.
 * @return WP_Term|null
 */
function unipro_get_program_type( $post_id ) {
	$terms = get_the_terms( $post_id, UNIPRO_TAX );
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return null;
	}
	return $terms[0];
}

/**
 * Programme listing URL for a type ('all' = archive).
 *
 * @param string $type Term slug or 'all'.
 * @return string
 */
function unipro_programs_url( $type = 'all' ) {
	if ( 'all' === $type ) {
		return (string) get_post_type_archive_link( UNIPRO_CPT );
	}
	$link = get_term_link( $type, UNIPRO_TAX );
	return is_wp_error( $link ) ? (string) get_post_type_archive_link( UNIPRO_CPT ) : $link;
}

/**
 * Heading shown in the banner for a listing.
 *
 * @param string $type Term slug or 'all'.
 * @return string
 */
function unipro_programs_heading( $type = 'all' ) {
	if ( 'all' === $type ) {
		return __( 'Our Programmes', 'unipro' );
	}
	$term = get_term_by( 'slug', $type, UNIPRO_TAX );
	/* translators: %s: programme type name, e.g. Undergraduate. */
	return $term ? sprintf( __( '%s Programmes', 'unipro' ), $term->name ) : __( 'Programmes', 'unipro' );
}
