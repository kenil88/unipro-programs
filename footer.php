<?php
/**
 * Site footer + lead form popup.
 *
 * @package UniPro
 */

$unipro_phone  = unipro_option( 'unipro_phone' );
$unipro_social = array(
	'x'         => array( unipro_option( 'unipro_social_x' ), __( 'X (Twitter)', 'unipro' ) ),
	'instagram' => array( unipro_option( 'unipro_social_instagram' ), __( 'Instagram', 'unipro' ) ),
	'linkedin'  => array( unipro_option( 'unipro_social_linkedin' ), __( 'LinkedIn', 'unipro' ) ),
);
?>

<footer class="site-footer">
	<div class="site-footer__main">
		<div class="container site-footer__grid">
			<div class="site-footer__about">
				<?php unipro_site_logo( 'site-footer' ); ?>
				<address class="site-footer__address"><?php echo nl2br( esc_html( unipro_option( 'unipro_address' ) ) ); ?></address>
				<?php if ( $unipro_phone ) : ?>
					<p class="site-footer__phone">
						<?php esc_html_e( 'Tel:', 'unipro' ); ?>
						<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $unipro_phone ) ); ?>"<?php unipro_the_track_attr( 'link', 'phone', 'site-footer', 'componentLink' ); ?>><?php echo esc_html( $unipro_phone ); ?></a>
					</p>
				<?php endif; ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => 'nav',
						'container_aria_label' => __( 'Footer', 'unipro' ),
						'menu_class'     => 'site-footer__links',
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
				?>
			</div>

			<div class="site-footer__social">
				<h2 class="site-footer__heading"><?php esc_html_e( 'Connect With Us', 'unipro' ); ?></h2>
				<ul class="social-links" role="list">
					<?php foreach ( $unipro_social as $unipro_key => $unipro_item ) : ?>
						<?php if ( $unipro_item[0] ) : ?>
							<li>
								<a href="<?php echo esc_url( $unipro_item[0] ); ?>" target="_blank" rel="noopener"<?php unipro_the_track_attr( 'link', 'social-' . $unipro_key, 'site-footer', 'componentSocialLink' ); ?>>
									<?php unipro_the_icon( $unipro_key ); ?>
									<span class="screen-reader-text"><?php echo esc_html( $unipro_item[1] ); ?></span>
								</a>
							</li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	</div>

	<div class="site-footer__bottom">
		<div class="container">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'legal',
					'container'      => 'nav',
					'container_aria_label' => __( 'Legal', 'unipro' ),
					'menu_class'     => 'legal-links',
					'depth'          => 1,
					'fallback_cb'    => false,
				)
			);
			?>
			<p class="site-footer__copy">&copy; <?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
		</div>
	</div>
</footer>

<?php get_template_part( 'template-parts/enquiry-modal' ); ?>

<?php wp_footer(); ?>
</body>
</html>
