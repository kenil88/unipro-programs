<?php
/**
 * Customizer settings for site-wide links and contact details, so templates
 * never hardcode URLs.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setting definitions: id => [label, default, type].
 *
 * @return array
 */
function unipro_customizer_fields() {
	return array(
		'unipro_apply_url'       => array( __( '"Apply Now" URL (leave empty to use the Apply page)', 'unipro' ), '', 'url' ),
		'unipro_secondary_label' => array( __( 'Header secondary link label', 'unipro' ), __( 'University of Aberdeen UK', 'unipro' ), 'text' ),
		'unipro_secondary_url'   => array( __( 'Header secondary link URL', 'unipro' ), 'https://www.abdn.ac.uk/', 'url' ),
		'unipro_address'         => array( __( 'Footer address', 'unipro' ), "The University of Aberdeen\nIndia Location,\nMumbai", 'textarea' ),
		'unipro_phone'           => array( __( 'Phone number', 'unipro' ), '+91-1212121212', 'text' ),
		'unipro_social_x'        => array( __( 'X (Twitter) URL', 'unipro' ), 'https://x.com/', 'url' ),
		'unipro_social_instagram' => array( __( 'Instagram URL', 'unipro' ), 'https://www.instagram.com/', 'url' ),
		'unipro_social_linkedin' => array( __( 'LinkedIn URL', 'unipro' ), 'https://www.linkedin.com/', 'url' ),
	);
}

/**
 * Register the settings.
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 */
function unipro_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'unipro_site',
		array(
			'title'    => __( 'UniPro: links & contact', 'unipro' ),
			'priority' => 30,
		)
	);

	foreach ( unipro_customizer_fields() as $id => $field ) {
		list( $label, $default, $type ) = $field;

		$sanitize = 'sanitize_text_field';
		if ( 'url' === $type ) {
			$sanitize = 'esc_url_raw';
		} elseif ( 'textarea' === $type ) {
			$sanitize = 'sanitize_textarea_field';
		}

		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $default,
				'sanitize_callback' => $sanitize,
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $label,
				'section' => 'unipro_site',
				'type'    => 'url' === $type ? 'url' : $type,
			)
		);
	}
}
add_action( 'customize_register', 'unipro_customize_register' );

/**
 * Read a setting with its default.
 *
 * @param string $id Setting id.
 * @return string
 */
function unipro_option( $id ) {
	$fields  = unipro_customizer_fields();
	$default = isset( $fields[ $id ] ) ? $fields[ $id ][1] : '';
	return (string) get_theme_mod( $id, $default );
}

/**
 * "Apply now" URL: Customizer value, else the seeded Apply page, else the
 * programmes archive.
 *
 * @param int $program_id Optional programme to pre-select.
 * @return string
 */
function unipro_apply_url( $program_id = 0 ) {
	$url = unipro_option( 'unipro_apply_url' );

	if ( ! $url ) {
		$page_id = (int) get_option( 'unipro_apply_page_id' );
		$url     = $page_id ? get_permalink( $page_id ) : '';
	}
	if ( ! $url ) {
		$url = unipro_programs_url();
	}
	if ( $program_id ) {
		$url = add_query_arg( 'programme', get_post_field( 'post_name', $program_id ), $url );
	}
	return $url;
}
