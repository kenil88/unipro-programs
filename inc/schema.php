<?php
/**
 * JSON-LD (bonus): Course + BreadcrumbList on programme detail pages.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Print JSON-LD in the head of single programme pages.
 */
function unipro_program_schema() {
	if ( ! is_singular( UNIPRO_CPT ) ) {
		return;
	}

	$post_id = get_queried_object_id();
	$meta    = unipro_get_program_meta( $post_id );
	$term    = unipro_get_program_type( $post_id );

	$course = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Course',
		'name'        => get_the_title( $post_id ),
		'description' => wp_strip_all_tags( get_the_excerpt( $post_id ) ),
		'url'         => get_permalink( $post_id ),
		'provider'    => array(
			'@type'  => 'CollegeOrUniversity',
			'name'   => get_bloginfo( 'name' ),
			'sameAs' => home_url( '/' ),
		),
	);

	if ( has_post_thumbnail( $post_id ) ) {
		$course['image'] = get_the_post_thumbnail_url( $post_id, 'large' );
	}
	if ( $term ) {
		$course['educationalLevel'] = $term->name;
	}
	if ( $meta['duration'] || $meta['year'] ) {
		$course['hasCourseInstance'] = array(
			'@type'          => 'CourseInstance',
			'courseMode'     => 'onsite',
			'courseWorkload' => $meta['duration'],
			'name'           => $meta['year'],
		);
	}

	$crumbs   = array();
	$position = 1;
	foreach ( unipro_get_breadcrumbs( 'single', $post_id ) as $item ) {
		$crumbs[] = array(
			'@type'    => 'ListItem',
			'position' => $position++,
			'name'     => $item['label'],
			'item'     => $item['url'] ? $item['url'] : get_permalink( $post_id ),
		);
	}

	$graph = array(
		$course,
		array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $crumbs,
		),
	);

	foreach ( $graph as $node ) {
		echo '<script type="application/ld+json">' . wp_json_encode( $node, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n";
	}
}
add_action( 'wp_head', 'unipro_program_schema' );
