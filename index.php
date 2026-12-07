<?php
/**
 * Fallback template (pages, posts, search, archives).
 *
 * @package UniPro
 */

get_header();
?>
<main id="main" class="site-main">
	<section class="page-banner">
		<div class="container">
			<h1 class="section-title section-title--center section-title--yellow">
				<?php
				if ( is_singular() ) {
					single_post_title();
				} elseif ( is_search() ) {
					/* translators: %s: search query. */
					printf( esc_html__( 'Search results for "%s"', 'unipro' ), esc_html( get_search_query() ) );
				} elseif ( is_archive() ) {
					echo esc_html( wp_strip_all_tags( get_the_archive_title() ) );
				} else {
					esc_html_e( 'Latest news', 'unipro' );
				}
				?>
			</h1>
		</div>
	</section>

	<div class="container container--narrow content-page">
		<?php if ( have_posts() ) : ?>
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class( 'entry' ); ?>>
					<?php if ( ! is_singular() ) : ?>
						<h2 class="entry__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<div class="entry-content"><?php the_excerpt(); ?></div>
					<?php else : ?>
						<div class="entry-content"><?php the_content(); ?></div>
					<?php endif; ?>
				</article>
			<?php endwhile; ?>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'Nothing found.', 'unipro' ); ?></p>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
