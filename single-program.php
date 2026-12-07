<?php
/**
 * Programme detail page.
 *
 * @package UniPro
 */

get_header();

while ( have_posts() ) :
	the_post();

	$unipro_id   = get_the_ID();
	$unipro_meta = unipro_get_program_meta( $unipro_id );
	$unipro_term = unipro_get_program_type( $unipro_id );
	?>
	<main id="main" class="site-main">
		<section class="page-banner page-banner--program">
			<div class="container">
				<div class="page-banner__crumbs">
					<?php echo wp_kses_post( unipro_breadcrumbs_html( unipro_get_breadcrumbs( 'single', $unipro_id ) ) ); ?>
				</div>

				<?php if ( $unipro_term ) : ?>
					<a class="chip chip--link" href="<?php echo esc_url( unipro_programs_url( $unipro_term->slug ) ); ?>"<?php unipro_the_track_attr( 'link', 'programme-type-' . $unipro_term->slug, 'programme-overview', 'componentLink' ); ?>>
						<?php echo esc_html( $unipro_term->name ); ?>
					</a>
				<?php endif; ?>

				<h1 class="page-banner__title"><?php the_title(); ?></h1>

				<ul class="program-facts" role="list">
					<?php if ( $unipro_meta['year'] ) : ?>
						<li><?php unipro_the_icon( 'calendar' ); ?><span><?php esc_html_e( 'Academic Year', 'unipro' ); ?>:</span> <strong><?php echo esc_html( $unipro_meta['year'] ); ?></strong></li>
					<?php endif; ?>
					<?php if ( $unipro_meta['duration'] ) : ?>
						<li><?php unipro_the_icon( 'clock' ); ?><span><?php esc_html_e( 'Duration', 'unipro' ); ?>:</span> <strong><?php echo esc_html( $unipro_meta['duration'] ); ?></strong></li>
					<?php endif; ?>
				</ul>
			</div>
		</section>

		<div class="container program-detail">
			<article <?php post_class( 'program-detail__main' ); ?>>
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="program-detail__hero">
						<?php the_post_thumbnail( 'unipro-wide', array( 'loading' => 'eager' ) ); ?>
					</figure>
				<?php endif; ?>

				<div class="entry-content">
					<?php the_content(); ?>
				</div>

				<?php if ( $unipro_meta['sections'] ) : ?>
					<div class="program-sections">
						<?php foreach ( $unipro_meta['sections'] as $unipro_index => $unipro_section ) : ?>
							<section class="program-section<?php echo $unipro_section['image_id'] ? ' program-section--media' : ''; ?>" aria-labelledby="program-section-<?php echo esc_attr( $unipro_index ); ?>">
								<div class="program-section__text">
									<h2 class="section-title" id="program-section-<?php echo esc_attr( $unipro_index ); ?>"><?php echo esc_html( $unipro_section['title'] ); ?></h2>
									<?php echo wp_kses_post( wpautop( esc_html( $unipro_section['description'] ) ) ); ?>
								</div>
								<?php if ( $unipro_section['image_id'] ) : ?>
									<figure class="program-section__media">
										<?php echo wp_get_attachment_image( $unipro_section['image_id'], 'unipro-card', false, array( 'loading' => 'lazy' ) ); ?>
									</figure>
								<?php endif; ?>
							</section>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</article>

			<aside class="program-detail__aside" aria-label="<?php esc_attr_e( 'Programme actions', 'unipro' ); ?>">
				<div class="apply-card">
					<h2 class="apply-card__title"><?php esc_html_e( 'Key facts', 'unipro' ); ?></h2>
					<dl class="apply-card__facts">
						<?php if ( $unipro_term ) : ?>
							<div><dt><?php esc_html_e( 'Programme type', 'unipro' ); ?></dt><dd><?php echo esc_html( $unipro_term->name ); ?></dd></div>
						<?php endif; ?>
						<?php if ( $unipro_meta['year'] ) : ?>
							<div><dt><?php esc_html_e( 'Academic year', 'unipro' ); ?></dt><dd><?php echo esc_html( $unipro_meta['year'] ); ?></dd></div>
						<?php endif; ?>
						<?php if ( $unipro_meta['duration'] ) : ?>
							<div><dt><?php esc_html_e( 'Duration', 'unipro' ); ?></dt><dd><?php echo esc_html( $unipro_meta['duration'] ); ?></dd></div>
						<?php endif; ?>
					</dl>
					<a class="btn btn--yellow btn--block" href="<?php echo esc_url( unipro_apply_url( $unipro_id ) ); ?>"<?php unipro_the_track_attr( 'link', 'apply-now', 'programme-overview', 'componentLink' ); ?>>
						<?php esc_html_e( 'Apply now', 'unipro' ); ?>
					</a>
					<button type="button" class="btn btn--outline btn--block" data-enquiry-open data-programme-id="<?php echo esc_attr( $unipro_id ); ?>" data-level="<?php echo esc_attr( $unipro_term ? $unipro_term->slug : '' ); ?>" aria-haspopup="dialog"<?php unipro_the_track_attr( 'button', 'open-enquiry-form', 'programme-overview', 'componentButton' ); ?>>
						<?php esc_html_e( 'Enquire now', 'unipro' ); ?>
					</button>
				</div>

				<a class="back-link" href="<?php echo esc_url( unipro_programs_url() ); ?>"<?php unipro_the_track_attr( 'link', 'back-to-programmes', 'programme-overview', 'componentLink' ); ?>>
					<span aria-hidden="true">&larr;</span> <?php esc_html_e( 'Back to programmes', 'unipro' ); ?>
				</a>
			</aside>
		</div>

		<?php
		$unipro_related = $unipro_term ? array_values( array_diff( unipro_get_program_ids( $unipro_term->slug ), array( $unipro_id ) ) ) : array();
		$unipro_related = array_slice( $unipro_related, 0, 3 );
		if ( $unipro_related ) :
			?>
			<section class="related-programs" aria-labelledby="related-title">
				<div class="container">
					<h2 class="section-title section-title--yellow section-title--center" id="related-title"><?php esc_html_e( 'Related programmes', 'unipro' ); ?></h2>
					<?php echo wp_kses( unipro_program_grid( $unipro_related, array( 'section' => 'related-programmes' ) ), unipro_results_kses() ); ?>
				</div>
			</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;

get_footer();
