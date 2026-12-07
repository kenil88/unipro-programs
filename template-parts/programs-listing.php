<?php
/**
 * Programme listing used by /programmes and /programmes/{type}.
 *
 * Without JS the filter items are plain links to the real URLs. With JS the
 * Interactivity API store (assets/js/programs-filter.js) fetches the REST
 * endpoint, swaps the results and updates the URL with history.pushState.
 *
 * Args: type ('all' or a term slug).
 *
 * @package UniPro
 */

$unipro_type    = isset( $args['type'] ) ? $args['type'] : 'all';
$unipro_results = unipro_render_program_results( $unipro_type );
$unipro_types   = unipro_get_program_types();

$unipro_headings = array( 'all' => unipro_programs_heading( 'all' ) );
$unipro_filters  = array(
	array(
		'type'  => 'all',
		'label' => __( 'All', 'unipro' ),
		'url'   => unipro_programs_url(),
	),
);
foreach ( $unipro_types as $unipro_term ) {
	$unipro_headings[ $unipro_term->slug ] = unipro_programs_heading( $unipro_term->slug );
	$unipro_filters[]                      = array(
		'type'  => $unipro_term->slug,
		'label' => $unipro_term->name,
		'url'   => unipro_programs_url( $unipro_term->slug ),
	);
}

if ( function_exists( 'wp_interactivity_state' ) ) {
	wp_interactivity_state(
		'unipro/programs',
		array(
			'current'   => $unipro_type,
			'count'     => $unipro_results['count'],
			'isLoading' => false,
			'hasError'  => false,
			'headings'  => $unipro_headings,
			'restUrl'   => esc_url_raw( rest_url( 'programs/v1/programs' ) ),
			'i18n'      => array(
				/* translators: %d: number of programmes. */
				'showing' => __( 'Showing %d programmes', 'unipro' ),
			),
		)
	);
}
?>
<main id="main" class="site-main">
	<section class="page-banner">
		<div class="container">
			<div class="page-banner__crumbs" id="unipro-breadcrumbs">
				<?php echo wp_kses_post( unipro_breadcrumbs_html( unipro_get_breadcrumbs( $unipro_type ) ) ); ?>
			</div>
			<h1 class="section-title section-title--center section-title--yellow" data-wp-interactive="unipro/programs" data-wp-text="state.heading">
				<?php echo esc_html( $unipro_headings[ $unipro_type ] ?? unipro_programs_heading( $unipro_type ) ); ?>
			</h1>
		</div>
	</section>

	<div class="container programs-page">
		<p class="programs-intro"><?php esc_html_e( 'Discover a campus that blends Scottish heritage with Indian innovation. A global education awaits!', 'unipro' ); ?></p>

		<div class="program-filter" data-wp-interactive="unipro/programs" data-wp-init="callbacks.init">
			<nav aria-label="<?php esc_attr_e( 'Filter programmes by type', 'unipro' ); ?>">
				<ul class="program-filter__list" role="list">
					<?php foreach ( $unipro_filters as $unipro_filter ) : ?>
						<?php $unipro_active = $unipro_filter['type'] === $unipro_type; ?>
						<li>
							<a
								class="program-filter__item<?php echo $unipro_active ? ' is-active' : ''; ?>"
								href="<?php echo esc_url( $unipro_filter['url'] ); ?>"
								<?php echo $unipro_active ? 'aria-current="page"' : ''; ?>
								<?php
								echo wp_interactivity_data_wp_context( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core helper escapes.
									array(
										'type' => $unipro_filter['type'],
										'url'  => $unipro_filter['url'],
									)
								);
								?>
								data-wp-on--click="actions.filter"
								data-wp-class--is-active="state.isActive"
								data-wp-bind--aria-current="state.ariaCurrent"
								<?php unipro_the_track_attr( 'link', 'filter-' . $unipro_filter['type'], 'programme-filter', 'componentFilter' ); ?>
							><?php echo esc_html( $unipro_filter['label'] ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>

			<p class="screen-reader-text" role="status" data-wp-text="state.statusText"></p>

			<div class="program-loading" data-wp-bind--hidden="!state.isLoading" hidden>
				<span class="spinner" aria-hidden="true"></span>
				<span><?php esc_html_e( 'Loading programmes…', 'unipro' ); ?></span>
			</div>

			<div class="program-empty" data-wp-bind--hidden="!state.isEmpty" <?php echo $unipro_results['count'] ? 'hidden' : ''; ?>>
				<h2><?php esc_html_e( 'No programmes found', 'unipro' ); ?></h2>
				<p><?php esc_html_e( 'There are no programmes in this category yet. Try another filter.', 'unipro' ); ?></p>
			</div>

			<div class="program-error" data-wp-bind--hidden="!state.hasError" hidden>
				<p><?php esc_html_e( 'We could not load the programmes. Please try again.', 'unipro' ); ?></p>
			</div>
		</div>

		<div id="unipro-program-results" class="program-results">
			<?php echo wp_kses( $unipro_results['html'], unipro_results_kses() ); ?>
		</div>
	</div>
</main>
