<?php
/**
 * 404 page.
 *
 * @package UniPro
 */

get_header();
?>
<main id="main" class="site-main">
	<section class="page-banner">
		<div class="container">
			<h1 class="section-title section-title--center section-title--yellow"><?php esc_html_e( 'Page not found', 'unipro' ); ?></h1>
		</div>
	</section>
	<div class="container container--narrow content-page">
		<p><?php esc_html_e( 'The page you are looking for does not exist or has moved.', 'unipro' ); ?></p>
		<a class="btn btn--yellow" href="<?php echo esc_url( unipro_programs_url() ); ?>"<?php unipro_the_track_attr( 'link', 'not-found-programmes', 'not-found', 'componentButtonLink' ); ?>><?php esc_html_e( 'Browse programmes', 'unipro' ); ?></a>
	</div>
</main>
<?php
get_footer();
