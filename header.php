<?php
/**
 * Site header.
 *
 * @package UniPro
 */

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'unipro' ); ?></a>

<header class="site-header">
	<div class="container site-header__bar">
		<?php unipro_site_logo( 'site-header' ); ?>

		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav"<?php unipro_the_track_attr( 'button', 'toggle-menu', 'site-header', 'componentButton' ); ?>>
			<?php unipro_the_icon( 'menu' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'unipro' ); ?></span>
		</button>

		<div class="site-header__nav" id="primary-nav">
			<nav class="primary-nav" aria-label="<?php esc_attr_e( 'Primary', 'unipro' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'primary-nav__list',
						'depth'          => 1,
						'fallback_cb'    => 'unipro_primary_menu_fallback',
					)
				);
				?>
			</nav>
			<a class="btn btn--yellow site-header__cta" href="<?php echo esc_url( unipro_apply_url() ); ?>"<?php unipro_the_track_attr( 'link', 'apply-now', 'site-header', 'componentButtonLink' ); ?>>
				<?php esc_html_e( 'Apply Now', 'unipro' ); ?>
			</a>
		</div>
	</div>

	<?php $unipro_secondary = unipro_option( 'unipro_secondary_url' ); ?>
	<?php if ( $unipro_secondary ) : ?>
		<div class="site-header__sub">
			<div class="container site-header__sub-inner">
				<a class="dotted-link" href="<?php echo esc_url( $unipro_secondary ); ?>"<?php unipro_the_track_attr( 'link', 'secondary-site', 'site-header', 'componentLink' ); ?>>
					<?php echo esc_html( unipro_option( 'unipro_secondary_label' ) ); ?>
				</a>
			</div>
		</div>
	<?php endif; ?>
</header>
