<?php
/**
 * Front-end routing:
 *   /programmes                 -> archive, grouped by type
 *   /programmes/{type-slug}     -> one programme type
 *   /programmes/{program-slug}  -> single programme
 *
 * Type URLs get explicit "top" rules built from the existing term slugs, so
 * they are matched before the CPT single rule. Programme slugs that equal a
 * type slug are renamed, and new types that equal a programme slug are
 * refused, so the two can never collide.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stored list of programme-type slugs (avoids a term query on every request).
 *
 * @return string[]
 */
function unipro_type_slugs() {
	$slugs = get_option( 'unipro_type_slugs', array() );
	return is_array( $slugs ) ? $slugs : array();
}

/**
 * Rebuild the stored slug list from the database.
 */
function unipro_refresh_type_slugs() {
	$slugs = get_terms(
		array(
			'taxonomy'   => UNIPRO_TAX,
			'hide_empty' => false,
			'fields'     => 'slugs',
		)
	);
	update_option( 'unipro_type_slugs', is_wp_error( $slugs ) ? array() : array_values( $slugs ) );
}

/**
 * Add /programmes/{type} rules (and pagination) at the top.
 */
function unipro_add_type_rewrite_rules() {
	$slugs = unipro_type_slugs();
	if ( ! $slugs ) {
		return;
	}
	$pattern = implode( '|', array_map( 'preg_quote', $slugs ) );

	add_rewrite_rule( '^' . UNIPRO_SLUG . '/(' . $pattern . ')/?$', 'index.php?' . UNIPRO_TAX . '=$matches[1]', 'top' );
	add_rewrite_rule( '^' . UNIPRO_SLUG . '/(' . $pattern . ')/page/([0-9]{1,})/?$', 'index.php?' . UNIPRO_TAX . '=$matches[1]&paged=$matches[2]', 'top' );
}
add_action( 'init', 'unipro_add_type_rewrite_rules', 7 );

/**
 * When types change, refresh the slug list and flush rules on the next request.
 */
function unipro_on_type_change() {
	unipro_refresh_type_slugs();
	update_option( 'unipro_flush_rewrites', 1 );
	unipro_bump_cache();
}
add_action( 'created_' . UNIPRO_TAX, 'unipro_on_type_change' );
add_action( 'edited_' . UNIPRO_TAX, 'unipro_on_type_change' );
add_action( 'delete_' . UNIPRO_TAX, 'unipro_on_type_change' );

/**
 * Deferred flush, after all rules are registered.
 */
function unipro_maybe_flush_rewrites() {
	if ( get_option( 'unipro_flush_rewrites' ) ) {
		delete_option( 'unipro_flush_rewrites' );
		unipro_add_type_rewrite_rules();
		flush_rewrite_rules( false );
	}
}
add_action( 'wp_loaded', 'unipro_maybe_flush_rewrites' );

/**
 * Pretty term links: /programmes/{slug}/.
 *
 * @param string  $url      Term link.
 * @param WP_Term $term     Term.
 * @param string  $taxonomy Taxonomy.
 * @return string
 */
function unipro_term_link( $url, $term, $taxonomy ) {
	if ( UNIPRO_TAX !== $taxonomy || ! get_option( 'permalink_structure' ) ) {
		return $url;
	}
	return home_url( user_trailingslashit( UNIPRO_SLUG . '/' . $term->slug ) );
}
add_filter( 'term_link', 'unipro_term_link', 10, 3 );

/**
 * Programme slugs may not equal a type slug (or reserved words).
 *
 * @param string $slug      Proposed slug.
 * @param int    $post_id   Post ID.
 * @param string $status    Post status.
 * @param string $post_type Post type.
 * @return string
 */
function unipro_unique_program_slug( $slug, $post_id, $status, $post_type ) {
	if ( UNIPRO_CPT !== $post_type ) {
		return $slug;
	}
	$reserved = array_merge( unipro_type_slugs(), array( 'type', 'page', 'feed' ) );
	if ( in_array( $slug, $reserved, true ) ) {
		$slug .= '-programme';
	}
	return $slug;
}
add_filter( 'wp_unique_post_slug', 'unipro_unique_program_slug', 10, 4 );

/**
 * Refuse a new type whose slug already belongs to a programme.
 *
 * @param string|WP_Error $term     Term name.
 * @param string          $taxonomy Taxonomy.
 * @param array           $args     Args.
 * @return string|WP_Error
 */
function unipro_prevent_type_slug_conflict( $term, $taxonomy, $args = array() ) {
	if ( UNIPRO_TAX !== $taxonomy || is_wp_error( $term ) ) {
		return $term;
	}
	$slug = ! empty( $args['slug'] ) ? sanitize_title( $args['slug'] ) : sanitize_title( $term );
	$hit  = get_page_by_path( $slug, OBJECT, UNIPRO_CPT );
	if ( $hit ) {
		return new WP_Error( 'unipro_slug_conflict', __( 'A programme already uses this slug, so this type URL would collide with it. Choose another slug.', 'unipro' ) );
	}
	return $term;
}
add_filter( 'pre_insert_term', 'unipro_prevent_type_slug_conflict', 10, 3 );

/**
 * Main query tweaks for listings: show everything, ordered.
 *
 * @param WP_Query $query Query.
 */
function unipro_pre_get_posts( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( $query->is_post_type_archive( UNIPRO_CPT ) || $query->is_tax( UNIPRO_TAX ) ) {
		$query->set( 'posts_per_page', 100 );
		$query->set( 'no_found_rows', true );
		$query->set(
			'orderby',
			array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			)
		);
	}
}
add_action( 'pre_get_posts', 'unipro_pre_get_posts' );

/**
 * Document title for programme listings.
 *
 * @param array $parts Title parts.
 * @return array
 */
function unipro_document_title( $parts ) {
	if ( is_tax( UNIPRO_TAX ) ) {
		$term           = get_queried_object();
		$parts['title'] = unipro_programs_heading( $term->slug );
	} elseif ( is_post_type_archive( UNIPRO_CPT ) ) {
		$parts['title'] = __( 'All Programmes', 'unipro' );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'unipro_document_title' );

/**
 * Current listing context: 'all' or a type slug.
 *
 * @return string
 */
function unipro_current_listing_type() {
	if ( is_tax( UNIPRO_TAX ) ) {
		return get_queried_object()->slug;
	}
	return 'all';
}

/**
 * Breadcrumb trail for a context.
 *
 * Each item: label, url ('' for the current page), track (slug for tracking).
 *
 * @param string $context 'all', a type slug, or 'single'.
 * @param int    $post_id Programme ID for 'single'.
 * @return array[]
 */
function unipro_get_breadcrumbs( $context = 'all', $post_id = 0 ) {
	$items = array(
		array(
			'label' => __( 'Home', 'unipro' ),
			'url'   => home_url( '/' ),
			'track' => 'breadcrumb-home',
		),
	);

	$programmes = array(
		'label' => __( 'Programmes', 'unipro' ),
		'url'   => unipro_programs_url(),
		'track' => 'breadcrumb-programmes',
	);

	if ( 'all' === $context ) {
		$programmes['url'] = '';
		$items[]           = $programmes;
		return $items;
	}

	$items[] = $programmes;

	if ( 'single' === $context ) {
		$term = unipro_get_program_type( $post_id );
		if ( $term ) {
			$items[] = array(
				'label' => $term->name,
				'url'   => unipro_programs_url( $term->slug ),
				'track' => 'breadcrumb-' . $term->slug,
			);
		}
		$items[] = array(
			'label' => get_the_title( $post_id ),
			'url'   => '',
			'track' => '',
		);
		return $items;
	}

	$term = get_term_by( 'slug', $context, UNIPRO_TAX );
	if ( $term ) {
		$items[] = array(
			'label' => $term->name,
			'url'   => '',
			'track' => '',
		);
	}
	return $items;
}
