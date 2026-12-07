<?php
/**
 * Theme setup, menus and front-end assets.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme supports and menus.
 */
function unipro_setup() {
	load_theme_textdomain( 'unipro', UNIPRO_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 80,
			'width'       => 200,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	add_image_size( 'unipro-card', 720, 380, true );
	add_image_size( 'unipro-wide', 1600, 640, true );

	register_nav_menus(
		array(
			'primary' => __( 'Primary menu', 'unipro' ),
			'footer'  => __( 'Footer links', 'unipro' ),
			'legal'   => __( 'Legal links (bottom bar)', 'unipro' ),
		)
	);
}
add_action( 'after_setup_theme', 'unipro_setup' );

/**
 * Front-end styles and scripts. No jQuery anywhere on the front end.
 */
function unipro_enqueue_assets() {
	if ( apply_filters( 'unipro_load_google_fonts', true ) ) {
		wp_enqueue_style( 'unipro-fonts', 'https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}

	wp_enqueue_style( 'unipro-main', unipro_asset( 'css/main.css' ), array(), unipro_asset_version( 'assets/css/main.css' ) );

	wp_enqueue_script(
		'unipro-site',
		unipro_asset( 'js/site.js' ),
		array(),
		unipro_asset_version( 'assets/js/site.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	// Click tracking (delegated listener, sendBeacon).
	wp_enqueue_script(
		'unipro-tracking',
		unipro_asset( 'js/tracking.js' ),
		array(),
		unipro_asset_version( 'assets/js/tracking.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script(
		'unipro-tracking',
		'window.uniproTrackConfig = ' . wp_json_encode(
			array(
				'endpoint' => esc_url_raw( rest_url( 'programs/v1/track' ) ),
				'nonce'    => wp_create_nonce( 'unipro_track' ),
				// Keeps cookie auth for logged-in users so the nonce above verifies.
				'restNonce' => wp_create_nonce( 'wp_rest' ),
			)
		) . ';',
		'before'
	);

	// Lead form popup.
	wp_enqueue_script(
		'unipro-enquiry',
		unipro_asset( 'js/enquiry.js' ),
		array(),
		unipro_asset_version( 'assets/js/enquiry.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script(
		'unipro-enquiry',
		'window.uniproEnquiryConfig = ' . wp_json_encode(
			array(
				'endpoint'  => esc_url_raw( rest_url( 'programs/v1/enquiry' ) ),
				'restNonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'      => array(
					'required' => __( 'This field is required.', 'unipro' ),
					'email'    => __( 'Please enter a valid email address.', 'unipro' ),
					'phone'    => __( 'Please enter a valid phone number.', 'unipro' ),
					'error'    => __( 'Something went wrong. Please try again.', 'unipro' ),
					'sending'  => __( 'Submitting…', 'unipro' ),
					'select'   => __( 'Select an option', 'unipro' ),
				),
			)
		) . ';',
		'before'
	);

	// Interactivity API filter on the programme listings.
	if ( ( is_post_type_archive( UNIPRO_CPT ) || is_tax( UNIPRO_TAX ) ) && function_exists( 'wp_enqueue_script_module' ) ) {
		wp_register_script_module(
			'unipro/programs-filter',
			unipro_asset( 'js/programs-filter.js' ),
			array( '@wordpress/interactivity' ),
			unipro_asset_version( 'assets/js/programs-filter.js' )
		);
		wp_enqueue_script_module( 'unipro/programs-filter' );
	}
}
add_action( 'wp_enqueue_scripts', 'unipro_enqueue_assets' );

/**
 * Preconnect for Google Fonts.
 *
 * @param array  $urls          URLs.
 * @param string $relation_type Relation.
 * @return array
 */
function unipro_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type && wp_style_is( 'unipro-fonts', 'queue' ) ) {
		$urls[] = array(
			'href' => 'https://fonts.gstatic.com',
			'crossorigin',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'unipro_resource_hints', 10, 2 );

/**
 * Add tracking payloads to menu links (menus are clickable entities too).
 * WordPress escapes attribute values itself, so the raw JSON is passed here.
 *
 * @param array    $atts  Link attributes.
 * @param WP_Post  $item  Menu item.
 * @param stdClass $args  Menu args.
 * @return array
 */
function unipro_menu_link_tracking( $atts, $item, $args ) {
	$locations = array(
		'primary' => array( 'site-header', 'componentNav' ),
		'footer'  => array( 'site-footer', 'componentFooterLink' ),
		'legal'   => array( 'site-footer-legal', 'componentFooterLink' ),
	);

	if ( isset( $args->theme_location, $locations[ $args->theme_location ] ) ) {
		list( $section, $component ) = $locations[ $args->theme_location ];
		$atts['data-track']          = unipro_track_json( 'link', 'nav-' . $item->title, $section, $component );
	}

	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'unipro_menu_link_tracking', 10, 3 );

/**
 * Primary menu fallback when no menu is assigned yet.
 */
function unipro_primary_menu_fallback() {
	echo '<ul class="primary-nav__list">';
	echo '<li><a href="' . esc_url( unipro_programs_url() ) . '"';
	unipro_the_track_attr( 'link', 'nav-study', 'site-header', 'componentNav' );
	echo '>' . esc_html__( 'Study', 'unipro' ) . '</a></li>';
	foreach ( unipro_get_program_types() as $term ) {
		echo '<li><a href="' . esc_url( unipro_programs_url( $term->slug ) ) . '"';
		unipro_the_track_attr( 'link', 'nav-' . $term->slug, 'site-header', 'componentNav' );
		echo '>' . esc_html( $term->name ) . '</a></li>';
	}
	echo '</ul>';
}

/**
 * Keep the admin bar from shifting the sticky header oddly.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function unipro_body_classes( $classes ) {
	if ( is_singular( UNIPRO_CPT ) || is_post_type_archive( UNIPRO_CPT ) || is_tax( UNIPRO_TAX ) ) {
		$classes[] = 'is-programmes';
	}
	return $classes;
}
add_filter( 'body_class', 'unipro_body_classes' );
