<?php
/**
 * Reusable programme card: image, title, academic year, duration only.
 *
 * Args: post_id (int), section (tracking sectionName), heading_level (2-4).
 *
 * @package UniPro
 */

$unipro_id      = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : get_the_ID();
$unipro_section = isset( $args['section'] ) ? $args['section'] : 'programme-listing';
$unipro_level   = isset( $args['heading_level'] ) ? min( 4, max( 2, absint( $args['heading_level'] ) ) ) : 3;
$unipro_meta    = unipro_get_program_meta( $unipro_id );
$unipro_title   = get_the_title( $unipro_id );
$unipro_tag     = 'h' . $unipro_level;
$unipro_label   = 'program-card-' . get_post_field( 'post_name', $unipro_id );
?>
<article class="program-card">
	<div class="program-card__media">
		<?php
		if ( has_post_thumbnail( $unipro_id ) ) {
			$unipro_alt = get_post_meta( get_post_thumbnail_id( $unipro_id ), '_wp_attachment_image_alt', true );
			echo get_the_post_thumbnail(
				$unipro_id,
				'unipro-card',
				array(
					'class'   => 'program-card__img',
					'loading' => 'lazy',
					'alt'     => $unipro_alt ? $unipro_alt : $unipro_title,
					'sizes'   => '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw',
				)
			);
		} else {
			echo '<img class="program-card__img" src="' . esc_url( unipro_asset( 'images/programme-campus.jpg' ) ) . '" alt="' . esc_attr( $unipro_title ) . '" loading="lazy" width="576" height="303">';
		}
		?>
	</div>
	<div class="program-card__body">
		<<?php echo esc_html( $unipro_tag ); ?> class="program-card__title">
			<a class="program-card__link" href="<?php echo esc_url( get_permalink( $unipro_id ) ); ?>"<?php unipro_the_track_attr( 'link', $unipro_label, $unipro_section, 'componentCard' ); ?>>
				<?php echo esc_html( $unipro_title ); ?>
			</a>
		</<?php echo esc_html( $unipro_tag ); ?>>
		<dl class="program-card__meta">
			<?php if ( $unipro_meta['year'] ) : ?>
				<div class="program-card__fact">
					<dt><?php unipro_the_icon( 'calendar' ); ?><?php esc_html_e( 'Academic Year', 'unipro' ); ?></dt>
					<dd><?php echo esc_html( $unipro_meta['year'] ); ?></dd>
				</div>
			<?php endif; ?>
			<?php if ( $unipro_meta['duration'] ) : ?>
				<div class="program-card__fact">
					<dt><?php unipro_the_icon( 'clock' ); ?><?php esc_html_e( 'Duration', 'unipro' ); ?></dt>
					<dd><?php echo esc_html( $unipro_meta['duration'] ); ?></dd>
				</div>
			<?php endif; ?>
		</dl>
	</div>
</article>
