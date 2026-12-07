<?php
/**
 * Home page (Figma: Home).
 *
 * @package UniPro
 */

get_header();

$unipro_slides = apply_filters(
	'unipro_hero_slides',
	array(
		array(
			'image' => unipro_asset( 'images/hero-1.jpg' ),
			'title' => __( 'Join the University of Aberdeen in India', 'unipro' ),
			'text'  => __( 'Global challenges are waiting for new ways of thinking. Discover your true north and start creating a more inclusive and sustainable world', 'unipro' ),
			'url'   => unipro_programs_url(),
			'track' => 'hero-discover',
		),
		array(
			'image' => unipro_asset( 'images/careers.jpg' ),
			'title' => __( 'Undergraduate degrees in Mumbai', 'unipro' ),
			'text'  => __( 'Start your journey with a globally recognised bachelor degree, taught on our Mumbai campus', 'unipro' ),
			'url'   => unipro_programs_url( 'undergraduate' ),
			'track' => 'hero-undergraduate',
		),
		array(
			'image' => unipro_asset( 'images/programme-campus.jpg' ),
			'title' => __( 'Advance with postgraduate study', 'unipro' ),
			'text'  => __( 'Specialise, lead and shape your field with research-led master programmes', 'unipro' ),
			'url'   => unipro_programs_url( 'postgraduate' ),
			'track' => 'hero-postgraduate',
		),
	)
);
?>
<main id="main" class="site-main">

	<section class="hero" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Highlights', 'unipro' ); ?>" data-slider>
		<div class="hero__track">
			<?php foreach ( $unipro_slides as $unipro_i => $unipro_slide ) : ?>
				<div class="hero__slide<?php echo 0 === $unipro_i ? ' is-active' : ''; ?>" role="group" aria-roledescription="slide"
					<?php /* translators: 1: slide number, 2: total slides. */ ?>
					aria-label="<?php echo esc_attr( sprintf( __( '%1$d of %2$d', 'unipro' ), $unipro_i + 1, count( $unipro_slides ) ) ); ?>"
					<?php echo 0 === $unipro_i ? '' : 'aria-hidden="true"'; ?>>
					<img class="hero__img" src="<?php echo esc_url( $unipro_slide['image'] ); ?>" alt="" <?php echo 0 === $unipro_i ? 'fetchpriority="high"' : 'loading="lazy"'; ?>>
					<div class="hero__caption">
						<div class="container">
							<?php if ( 0 === $unipro_i ) : ?>
								<h1 class="hero__title"><?php echo esc_html( $unipro_slide['title'] ); ?></h1>
							<?php else : ?>
								<h2 class="hero__title"><?php echo esc_html( $unipro_slide['title'] ); ?></h2>
							<?php endif; ?>
							<p class="hero__text">
								<?php echo esc_html( $unipro_slide['text'] ); ?>
								<a class="hero__arrow" href="<?php echo esc_url( $unipro_slide['url'] ); ?>" <?php echo 0 === $unipro_i ? '' : 'tabindex="-1"'; ?><?php unipro_the_track_attr( 'link', $unipro_slide['track'], 'home-hero', 'componentLink' ); ?>>
									<?php unipro_the_icon( 'arrow-right' ); ?>
									<span class="screen-reader-text"><?php echo esc_html( $unipro_slide['title'] ); ?></span>
								</a>
							</p>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( count( $unipro_slides ) > 1 ) : ?>
			<button class="hero__nav hero__nav--prev" type="button" data-slider-prev<?php unipro_the_track_attr( 'button', 'hero-previous', 'home-hero', 'componentButton' ); ?>>
				<?php unipro_the_icon( 'chevron-left' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Previous slide', 'unipro' ); ?></span>
			</button>
			<button class="hero__nav hero__nav--next" type="button" data-slider-next<?php unipro_the_track_attr( 'button', 'hero-next', 'home-hero', 'componentButton' ); ?>>
				<?php unipro_the_icon( 'chevron-right' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Next slide', 'unipro' ); ?></span>
			</button>
			<div class="hero__dots">
				<?php foreach ( $unipro_slides as $unipro_i => $unipro_slide ) : ?>
					<button type="button" class="hero__dot<?php echo 0 === $unipro_i ? ' is-active' : ''; ?>" data-slider-dot="<?php echo esc_attr( $unipro_i ); ?>" aria-current="<?php echo 0 === $unipro_i ? 'true' : 'false'; ?>"<?php unipro_the_track_attr( 'button', 'hero-dot-' . ( $unipro_i + 1 ), 'home-hero', 'componentButton' ); ?>>
						<?php /* translators: %d: slide number. */ ?>
						<span class="screen-reader-text"><?php echo esc_html( sprintf( __( 'Go to slide %d', 'unipro' ), $unipro_i + 1 ) ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>

	<section class="careers" aria-labelledby="careers-title">
		<div class="container">
			<h2 class="section-title" id="careers-title"><?php esc_html_e( 'Careers and Employability', 'unipro' ); ?></h2>
			<div class="careers__grid">
				<figure class="careers__media">
					<img src="<?php echo esc_url( unipro_asset( 'images/careers.jpg' ) ); ?>" alt="<?php esc_attr_e( 'Two students talking outside a historic campus building', 'unipro' ); ?>" loading="lazy" width="680" height="377">
				</figure>
				<div class="careers__text">
					<p><?php esc_html_e( 'From your first semester, our careers team helps you build the skills, experience and network employers look for. Internships, live industry projects and mentoring are part of every programme.', 'unipro' ); ?></p>
					<p><?php esc_html_e( 'Our graduates join leading companies in India and around the world, or continue to postgraduate study. Wherever you want to go, we help you get there.', 'unipro' ); ?></p>
					<a class="btn btn--yellow" href="<?php echo esc_url( unipro_programs_url() ); ?>"<?php unipro_the_track_attr( 'link', 'careers-see-more', 'home-careers', 'componentButtonLink' ); ?>>
						<?php esc_html_e( 'See More', 'unipro' ); ?>
					</a>
				</div>
			</div>
		</div>
	</section>

	<section class="our-programmes" aria-labelledby="our-programmes-title">
		<div class="container">
			<h2 class="section-title section-title--yellow section-title--center" id="our-programmes-title"><?php esc_html_e( 'Our Programmes', 'unipro' ); ?></h2>
			<ul class="type-grid" role="list">
				<?php foreach ( unipro_get_program_types() as $unipro_term ) : ?>
					<li>
						<article class="type-card">
							<img class="type-card__img" src="<?php echo esc_url( unipro_type_image_url( $unipro_term->slug ) ); ?>" alt="" loading="lazy" width="576" height="302">
							<div class="type-card__body">
								<h3 class="type-card__title"><?php echo esc_html( unipro_programs_heading( $unipro_term->slug ) ); ?></h3>
								<p><?php echo esc_html( $unipro_term->description ? $unipro_term->description : __( 'Explore our programmes.', 'unipro' ) ); ?></p>
								<a class="type-card__link" href="<?php echo esc_url( unipro_programs_url( $unipro_term->slug ) ); ?>"<?php unipro_the_track_attr( 'link', 'see-more-' . $unipro_term->slug, 'home-programmes', 'componentCard' ); ?>>
									<?php esc_html_e( 'See More', 'unipro' ); ?>
									<span class="screen-reader-text"><?php echo esc_html( unipro_programs_heading( $unipro_term->slug ) ); ?></span>
									<?php unipro_the_icon( 'arrow-right' ); ?>
								</a>
							</div>
						</article>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

</main>
<?php
get_footer();
