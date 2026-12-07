<?php
/**
 * Template helpers: reusable programme card, listings, breadcrumbs, icons.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reusable programme card. Usable on any page:
 *
 *     unipro_program_card( 42 );
 *     unipro_program_card( 42, array( 'section' => 'related-programmes', 'heading_level' => 2 ) );
 *
 * @param int   $post_id Programme ID.
 * @param array $args    section (tracking sectionName), heading_level (2-4).
 */
function unipro_program_card( $post_id, $args = array() ) {
	$post = get_post( $post_id );
	if ( ! $post || UNIPRO_CPT !== $post->post_type ) {
		return;
	}

	get_template_part(
		'template-parts/program-card',
		null,
		wp_parse_args(
			$args,
			array(
				'post_id'       => $post->ID,
				'section'       => 'programme-listing',
				'heading_level' => 3,
			)
		)
	);
}

/**
 * Same as unipro_program_card() but returns the HTML.
 *
 * @param int   $post_id Programme ID.
 * @param array $args    Card args.
 * @return string
 */
function unipro_get_program_card( $post_id, $args = array() ) {
	ob_start();
	unipro_program_card( $post_id, $args );
	return (string) ob_get_clean();
}

/**
 * Render a responsive grid of cards.
 *
 * @param int[] $ids  Programme IDs.
 * @param array $args Card args.
 * @return string
 */
function unipro_program_grid( $ids, $args = array() ) {
	if ( ! $ids ) {
		return '';
	}
	$html = '<ul class="program-grid" role="list">';
	foreach ( $ids as $id ) {
		$html .= '<li class="program-grid__item">' . unipro_get_program_card( $id, $args ) . '</li>';
	}
	return $html . '</ul>';
}

/**
 * Listing HTML shared by the templates and the REST endpoint, so the no-JS
 * page and the filtered result are identical.
 *
 * @param string $type 'all' or a type slug.
 * @return array{html:string,count:int}
 */
function unipro_render_program_results( $type = 'all' ) {
	if ( 'all' !== $type ) {
		$ids = unipro_get_program_ids( $type );
		return array(
			'html'  => unipro_program_grid( $ids ),
			'count' => count( $ids ),
		);
	}

	$html  = '';
	$count = 0;

	foreach ( unipro_get_program_types() as $term ) {
		$ids = unipro_get_program_ids( $term->slug );
		if ( ! $ids ) {
			continue;
		}
		$count     += count( $ids );
		$heading_id = 'group-' . $term->slug;

		$html .= '<section class="program-group" aria-labelledby="' . esc_attr( $heading_id ) . '">';
		$html .= '<div class="program-group__head">';
		$html .= '<h2 class="section-title" id="' . esc_attr( $heading_id ) . '">' . esc_html( unipro_programs_heading( $term->slug ) ) . '</h2>';
		$html .= '<a class="text-link" href="' . esc_url( unipro_programs_url( $term->slug ) ) . '"' . unipro_track_attr( 'link', 'view-all-' . $term->slug, 'programme-listing', 'componentLink' ) . '>';
		/* translators: %s: programme type name. */
		$html .= esc_html( sprintf( __( 'View %s only', 'unipro' ), strtolower( $term->name ) ) ) . ' <span aria-hidden="true">&rarr;</span></a>';
		$html .= '</div>';
		$html .= unipro_program_grid( $ids, array( 'heading_level' => 3 ) );
		$html .= '</section>';
	}

	return array(
		'html'  => $html,
		'count' => $count,
	);
}

/**
 * Breadcrumb HTML (tracked links).
 *
 * @param array[] $items From unipro_get_breadcrumbs().
 * @return string
 */
function unipro_breadcrumbs_html( $items ) {
	$html = '<nav class="breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'unipro' ) . '"><ol>';
	foreach ( $items as $item ) {
		if ( $item['url'] ) {
			$html .= '<li><a href="' . esc_url( $item['url'] ) . '"' . unipro_track_attr( 'link', $item['track'], 'breadcrumbs', 'componentBreadcrumb' ) . '>' . esc_html( $item['label'] ) . '</a></li>';
		} else {
			$html .= '<li><span aria-current="page">' . esc_html( $item['label'] ) . '</span></li>';
		}
	}
	return $html . '</ol></nav>';
}

/**
 * Inline SVG icons (decorative unless a label is given by the caller).
 *
 * @param string $name Icon name.
 * @return string
 */
function unipro_icon( $name ) {
	$icons = array(
		'arrow-right'   => '<path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		'chevron-left'  => '<path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>',
		'chevron-right' => '<path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>',
		'close'         => '<path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
		'check-circle'  => '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M8 12.5l2.6 2.5L16 9.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
		'calendar'      => '<rect x="3.5" y="5" width="17" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M3.5 10h17M8 3v4M16 3v4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
		'clock'         => '<circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 7.5V12l3 2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
		'menu'          => '<path d="M4 7h16M4 12h16M4 17h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
		'x'             => '<path d="M4 4l16 16M20 4L4 20" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/>',
		'instagram'     => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.3" cy="6.7" r="1.2" fill="currentColor"/>',
		'linkedin'      => '<rect x="2.5" y="2.5" width="19" height="19" rx="2" fill="currentColor"/><path d="M7.2 10v7M7.2 7.2v.1M11 17v-4.2c0-1.5 1-2.6 2.4-2.6s2.2 1 2.2 2.6V17M11 10v7" fill="none" stroke="#111b2e" stroke-width="2" stroke-linecap="round"/>',
	);

	if ( ! isset( $icons[ $name ] ) ) {
		return '';
	}

	return '<svg class="icon icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
}

/**
 * Allowed SVG tags for wp_kses() when echoing icons.
 *
 * @return array
 */
function unipro_svg_kses() {
	$common = array(
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
	);
	return array(
		'svg'    => array(
			'class'       => true,
			'viewbox'     => true,
			'width'       => true,
			'height'      => true,
			'aria-hidden' => true,
			'focusable'   => true,
		),
		'path'   => array_merge( $common, array( 'd' => true ) ),
		'circle' => array_merge( $common, array( 'cx' => true, 'cy' => true, 'r' => true ) ),
		'rect'   => array_merge( $common, array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true ) ),
	);
}

/**
 * Allowed HTML for listing output (post HTML + responsive images + icons).
 *
 * @return array
 */
function unipro_results_kses() {
	$allowed        = wp_kses_allowed_html( 'post' );
	$allowed['img'] = array_merge(
		isset( $allowed['img'] ) ? $allowed['img'] : array(),
		array(
			'srcset'   => true,
			'sizes'    => true,
			'loading'  => true,
			'decoding' => true,
		)
	);
	return array_merge( $allowed, unipro_svg_kses() );
}

/**
 * Echo an icon.
 *
 * @param string $name Icon name.
 */
function unipro_the_icon( $name ) {
	echo wp_kses( unipro_icon( $name ), unipro_svg_kses() );
}

/**
 * Site logo: custom logo if set, otherwise a text wordmark.
 *
 * @param string $context Tracking section.
 */
function unipro_site_logo( $context = 'site-header' ) {
	if ( has_custom_logo() ) {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		echo '<a class="site-logo" href="' . esc_url( home_url( '/' ) ) . '" rel="home"';
		unipro_the_track_attr( 'link', 'logo', $context, 'componentLogo' );
		echo '>' . wp_get_attachment_image( $logo_id, 'full', false, array( 'alt' => get_bloginfo( 'name' ) ) ) . '</a>';
		return;
	}

	echo '<a class="site-logo site-logo--text" href="' . esc_url( home_url( '/' ) ) . '" rel="home"';
	unipro_the_track_attr( 'link', 'logo', $context, 'componentLogo' );
	echo '><span class="site-logo__name">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
	$tagline = get_bloginfo( 'description' );
	if ( $tagline ) {
		echo '<span class="site-logo__tagline">' . esc_html( $tagline ) . '</span>';
	}
	echo '</a>';
}

/**
 * Image for a programme type card on the home page.
 *
 * @param string $slug Type slug.
 * @return string Image URL.
 */
function unipro_type_image_url( $slug ) {
	$map = apply_filters(
		'unipro_type_images',
		array(
			'undergraduate' => unipro_asset( 'images/undergraduate.jpg' ),
			'postgraduate'  => unipro_asset( 'images/postgraduate.jpg' ),
		)
	);
	return isset( $map[ $slug ] ) ? $map[ $slug ] : unipro_asset( 'images/programme-campus.jpg' );
}
