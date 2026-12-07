<?php
/**
 * Sample content (bonus): 10 programmes with images and meta, supporting
 * pages and menus. Runs once on theme activation, and can be re-run from
 * Programs → Sample data or with `wp unipro seed`.
 *
 * @package UniPro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sample programmes.
 *
 * @return array[]
 */
function unipro_seed_programmes() {
	$ug_sections = static function ( $focus ) {
		return array(
			array(
				'title'       => 'Programme overview',
				'description' => "This programme gives you a strong foundation in {$focus}, combining Scottish academic tradition with India's fast-moving industry.\n\nYou learn through lectures, studio and lab sessions, and live projects with partner companies.",
				'image'       => 'programme-campus.jpg',
			),
			array(
				'title'       => 'What you will study',
				'description' => "Year 1 builds core knowledge and study skills. Year 2 moves into applied modules and team projects. In your final year you choose electives and complete a capstone project in {$focus}.",
				'image'       => '',
			),
			array(
				'title'       => 'Careers and employability',
				'description' => 'Graduates go on to roles in leading Indian and global companies, or continue to postgraduate study. Our careers team supports you with internships, CV clinics and employer events.',
				'image'       => 'careers.jpg',
			),
			array(
				'title'       => 'Entry requirements',
				'description' => 'Completion of Class XII (or equivalent) with a minimum of 60% overall, plus English language proficiency. Subject-specific requirements apply.',
				'image'       => '',
			),
		);
	};

	$pg_sections = static function ( $focus ) {
		return array(
			array(
				'title'       => 'Programme overview',
				'description' => "An advanced programme in {$focus} for graduates who want to specialise. Teaching is research-led and closely linked to industry practice.",
				'image'       => 'programme-lab.jpg',
			),
			array(
				'title'       => 'Structure',
				'description' => "Two semesters of taught modules are followed by a dissertation or industry project in {$focus}, supervised by academic staff.",
				'image'       => '',
			),
			array(
				'title'       => 'Career outcomes',
				'description' => 'Our postgraduates move into specialist and leadership roles across technology, consulting, finance and the public sector.',
				'image'       => 'postgraduate.jpg',
			),
			array(
				'title'       => 'Entry requirements',
				'description' => "A relevant bachelor's degree with a minimum of 55% overall, plus English language proficiency.",
				'image'       => '',
			),
		);
	};

	return array(
		// Undergraduate.
		array( 'undergraduate', 'Bachelor of Computer Applications (BCA)', 'bachelor-of-computer-applications', '3 Years', 'programme-campus.jpg', 'Learn programming, software development and modern technologies through practical, industry-focused education.', $ug_sections( 'computing and software development' ) ),
		array( 'undergraduate', 'Bachelor of Engineering (B.E.)', 'bachelor-of-engineering', '4 Years', 'programme-lab.jpg', 'Gain technical knowledge and practical engineering skills to solve real-world challenges.', $ug_sections( 'engineering' ) ),
		array( 'undergraduate', 'Bachelor of Business Administration (BBA)', 'bachelor-of-business-administration', '3 Years', 'careers.jpg', 'Develop management, finance and marketing skills for a career in modern business.', $ug_sections( 'business and management' ) ),
		array( 'undergraduate', 'BSc Data Science', 'bsc-data-science', '3 Years', 'undergraduate.jpg', 'Turn data into decisions with statistics, programming and machine learning.', $ug_sections( 'data science' ) ),
		array( 'undergraduate', 'BA Economics', 'ba-economics', '3 Years', 'programme-campus.jpg', 'Understand markets, policy and global economic challenges.', $ug_sections( 'economics' ) ),
		// Postgraduate.
		array( 'postgraduate', 'Master of Computer Applications (MCA)', 'master-of-computer-applications', '2 Years', 'programme-campus.jpg', 'Build advanced skills in software development, programming and emerging technologies through practical learning.', $pg_sections( 'computer applications' ) ),
		array( 'postgraduate', 'Master of Engineering (M.E.)', 'master-of-engineering', '2 Years', 'programme-lab.jpg', 'Advance your technical expertise through specialised engineering knowledge, innovation and hands-on learning.', $pg_sections( 'engineering' ) ),
		array( 'postgraduate', 'Master of Business Administration (MBA)', 'master-of-business-administration', '2 Years', 'postgraduate.jpg', 'Lead organisations with strategy, finance and people skills for a global economy.', $pg_sections( 'business leadership' ) ),
		array( 'postgraduate', 'MSc Artificial Intelligence', 'msc-artificial-intelligence', '1 Year', 'undergraduate.jpg', 'Design intelligent systems with machine learning, deep learning and responsible AI.', $pg_sections( 'artificial intelligence' ) ),
		array( 'postgraduate', 'MSc International Business', 'msc-international-business', '1 Year', 'careers.jpg', 'Prepare for global roles with international strategy, trade and cross-cultural management.', $pg_sections( 'international business' ) ),
	);
}

/**
 * Import a theme image into the media library once and reuse it.
 *
 * @param string $file File name in assets/images.
 * @return int Attachment ID or 0.
 */
function unipro_seed_image( $file ) {
	if ( ! $file ) {
		return 0;
	}

	$cache = get_option( 'unipro_seed_images', array() );
	if ( ! empty( $cache[ $file ] ) && wp_attachment_is_image( $cache[ $file ] ) ) {
		return (int) $cache[ $file ];
	}

	$source = UNIPRO_DIR . '/assets/images/' . $file;
	if ( ! file_exists( $source ) ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = wp_tempnam( $file );
	if ( ! $tmp || ! copy( $source, $tmp ) ) {
		return 0;
	}

	$id = media_handle_sideload(
		array(
			'name'     => $file,
			'tmp_name' => $tmp,
		),
		0,
		ucwords( str_replace( array( '-', '.jpg' ), array( ' ', '' ), $file ) )
	);

	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return 0;
	}

	update_post_meta( $id, '_wp_attachment_image_alt', ucwords( str_replace( array( '-', '.jpg' ), array( ' ', '' ), $file ) ) );
	$cache[ $file ] = $id;
	update_option( 'unipro_seed_images', $cache, false );

	return (int) $id;
}

/**
 * Create a page if missing.
 *
 * @param string $title   Title.
 * @param string $slug    Slug.
 * @param string $content Content.
 * @return int Page ID.
 */
function unipro_seed_page( $title, $slug, $content ) {
	$page = get_page_by_path( $slug );
	if ( $page ) {
		return (int) $page->ID;
	}
	return (int) wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => '<!-- wp:paragraph --><p>' . esc_html( $content ) . '</p><!-- /wp:paragraph -->',
		)
	);
}

/**
 * Create a menu with items and assign it to a location (only if the location is empty).
 *
 * @param string $name     Menu name.
 * @param string $location Theme location.
 * @param array  $items    Items: [title, type ('page'|'archive'), id].
 */
function unipro_seed_menu( $name, $location, $items ) {
	$locations = get_theme_mod( 'nav_menu_locations', array() );
	if ( ! empty( $locations[ $location ] ) && wp_get_nav_menu_object( $locations[ $location ] ) ) {
		return;
	}

	$menu = wp_get_nav_menu_object( $name );
	$id   = $menu ? $menu->term_id : wp_create_nav_menu( $name );
	if ( is_wp_error( $id ) ) {
		return;
	}

	if ( ! $menu ) {
		foreach ( $items as $position => $item ) {
			list( $title, $type, $object_id ) = $item;
			$args                             = array(
				'menu-item-title'    => $title,
				'menu-item-status'   => 'publish',
				'menu-item-position' => $position + 1,
			);
			if ( 'archive' === $type ) {
				$args['menu-item-type']   = 'post_type_archive';
				$args['menu-item-object'] = UNIPRO_CPT;
			} else {
				$args['menu-item-type']      = 'post_type';
				$args['menu-item-object']    = 'page';
				$args['menu-item-object-id'] = $object_id;
			}
			wp_update_nav_menu_item( $id, 0, $args );
		}
	}

	$locations[ $location ] = $id;
	set_theme_mod( 'nav_menu_locations', $locations );
}

/**
 * Run the seeder.
 *
 * @return int Number of programmes created.
 */
function unipro_seed_content() {
	unipro_ensure_default_terms();
	unipro_refresh_type_slugs();

	$created = 0;
	foreach ( unipro_seed_programmes() as $order => $row ) {
		list( $type, $title, $slug, $duration, $image, $excerpt, $sections ) = $row;

		if ( get_page_by_path( $slug, OBJECT, UNIPRO_CPT ) ) {
			continue;
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => UNIPRO_CPT,
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_excerpt' => $excerpt,
				'menu_order'   => $order,
				'post_content' => '<!-- wp:paragraph --><p>' . esc_html( $excerpt ) . ' ' . esc_html__( 'Study on our Mumbai campus and graduate with a globally recognised degree from a university founded in 1495.', 'unipro' ) . '</p><!-- /wp:paragraph -->',
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			continue;
		}

		wp_set_object_terms( $post_id, $type, UNIPRO_TAX );

		$thumb = unipro_seed_image( $image );
		if ( $thumb ) {
			set_post_thumbnail( $post_id, $thumb );
		}

		$clean_sections = array();
		foreach ( $sections as $section ) {
			$clean_sections[] = array(
				'title'       => $section['title'],
				'description' => $section['description'],
				'image_id'    => unipro_seed_image( $section['image'] ),
			);
		}

		update_post_meta( $post_id, UNIPRO_META_YEAR, '2025-26' );
		update_post_meta( $post_id, UNIPRO_META_DURATION, $duration );
		update_post_meta( $post_id, UNIPRO_META_SECTIONS, $clean_sections );
		++$created;
	}

	// Supporting pages and menus so the header/footer links resolve.
	$lorem = __( 'Placeholder content created by the UniPro theme. Edit this page in the dashboard.', 'unipro' );
	$pages = array(
		'admission'        => unipro_seed_page( __( 'Admission', 'unipro' ), 'admission', $lorem ),
		'about-us'         => unipro_seed_page( __( 'About Us', 'unipro' ), 'about-us', $lorem ),
		'alumni'           => unipro_seed_page( __( 'Alumni', 'unipro' ), 'alumni', $lorem ),
		'contact-us'       => unipro_seed_page( __( 'Contact Us', 'unipro' ), 'contact-us', $lorem ),
		'student-policies' => unipro_seed_page( __( 'Student Policies', 'unipro' ), 'student-policies', $lorem ),
		'accessibility'    => unipro_seed_page( __( 'Accessibility', 'unipro' ), 'accessibility', $lorem ),
		'cookies'          => unipro_seed_page( __( 'Cookies', 'unipro' ), 'cookies', $lorem ),
		'apply'            => unipro_seed_page( __( 'Apply', 'unipro' ), 'apply', $lorem ),
	);

	$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( ! $privacy_id || 'publish' !== get_post_status( $privacy_id ) ) {
		$privacy_id = unipro_seed_page( __( 'Privacy', 'unipro' ), 'privacy', $lorem );
		update_option( 'wp_page_for_privacy_policy', $privacy_id );
	}

	update_option( 'unipro_apply_page_id', $pages['apply'] );

	unipro_seed_menu(
		'Primary',
		'primary',
		array(
			array( __( 'Study', 'unipro' ), 'archive', 0 ),
			array( __( 'Admission', 'unipro' ), 'page', $pages['admission'] ),
			array( __( 'About Us', 'unipro' ), 'page', $pages['about-us'] ),
			array( __( 'Alumni', 'unipro' ), 'page', $pages['alumni'] ),
			array( __( 'Contact Us', 'unipro' ), 'page', $pages['contact-us'] ),
		)
	);
	unipro_seed_menu(
		'Footer',
		'footer',
		array(
			array( __( 'Contact Us', 'unipro' ), 'page', $pages['contact-us'] ),
			array( __( 'Student Policies', 'unipro' ), 'page', $pages['student-policies'] ),
		)
	);
	unipro_seed_menu(
		'Legal',
		'legal',
		array(
			array( __( 'Privacy', 'unipro' ), 'page', $privacy_id ),
			array( __( 'Accessibility', 'unipro' ), 'page', $pages['accessibility'] ),
			array( __( 'Cookies', 'unipro' ), 'page', $pages['cookies'] ),
		)
	);

	update_option( 'unipro_seeded', 1 );
	unipro_bump_cache();

	return $created;
}

/**
 * Programs → Sample data screen.
 */
function unipro_seed_admin_menu() {
	add_submenu_page(
		'edit.php?post_type=' . UNIPRO_CPT,
		__( 'Sample data', 'unipro' ),
		__( 'Sample data', 'unipro' ),
		'manage_options',
		'unipro-sample-data',
		'unipro_seed_admin_page'
	);
}
add_action( 'admin_menu', 'unipro_seed_admin_menu' );

/**
 * Render the screen.
 */
function unipro_seed_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$count = count( unipro_get_program_ids() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Sample data', 'unipro' ); ?></h1>
		<?php if ( isset( $_GET['seeded'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success"><p>
				<?php
				/* translators: %d: number of programmes. */
				printf( esc_html__( 'Done. %d programme(s) created.', 'unipro' ), absint( $_GET['seeded'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				?>
			</p></div>
		<?php endif; ?>
		<p>
			<?php
			/* translators: %d: number of published programmes. */
			printf( esc_html__( 'There are %d published programmes. The importer adds the 10 sample programmes (skipping any that already exist), their images, the supporting pages and the menus.', 'unipro' ), absint( $count ) );
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="unipro_seed" />
			<?php wp_nonce_field( 'unipro_seed' ); ?>
			<?php submit_button( __( 'Import sample programmes', 'unipro' ) ); ?>
		</form>
		<p><?php esc_html_e( 'WP-CLI: wp unipro seed', 'unipro' ); ?></p>
	</div>
	<?php
}

/**
 * Handle the import button.
 */
function unipro_seed_admin_post() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'unipro' ), 403 );
	}
	check_admin_referer( 'unipro_seed' );

	$created = unipro_seed_content();
	update_option( 'unipro_flush_rewrites', 1 );

	wp_safe_redirect( add_query_arg( 'seeded', $created, admin_url( 'edit.php?post_type=' . UNIPRO_CPT . '&page=unipro-sample-data' ) ) );
	exit;
}
add_action( 'admin_post_unipro_seed', 'unipro_seed_admin_post' );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Generate the sample programmes.
	 *
	 * ## EXAMPLES
	 *
	 *     wp unipro seed
	 */
	WP_CLI::add_command(
		'unipro seed',
		static function () {
			$created = unipro_seed_content();
			unipro_refresh_type_slugs();
			unipro_add_type_rewrite_rules();
			flush_rewrite_rules( false );
			WP_CLI::success( sprintf( '%d programme(s) created.', $created ) );
		}
	);
}
