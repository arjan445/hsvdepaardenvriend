<?php
/**
 * Header.
 *
 * @package paardenvriend
 */
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php if ( post_type_exists( 'hsv_wedstrijd' ) && function_exists( 'hsv_ical_url' ) ) : ?>
		<link rel="alternate" type="text/calendar" title="Agenda <?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" href="<?php echo esc_url( hsv_ical_url() ); ?>">
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="visually-hidden-focusable pv-skip" href="#main">Naar de inhoud</a>

<?php if ( get_theme_mod( 'pv_notice' ) ) : ?>
	<div class="pv-notice">
		<div class="container">
			<?php if ( get_theme_mod( 'pv_notice_url' ) ) : ?>
				<a href="<?php echo esc_url( get_theme_mod( 'pv_notice_url' ) ); ?>"><?php echo esc_html( get_theme_mod( 'pv_notice' ) ); ?> →</a>
			<?php else : ?>
				<?php echo esc_html( get_theme_mod( 'pv_notice' ) ); ?>
			<?php endif; ?>
		</div>
	</div>
<?php endif; ?>

<header class="pv-header" id="pvHeader">
	<div class="container pv-header-inner">
		<a class="pv-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php
			$logo_id = get_theme_mod( 'custom_logo' );
			if ( $logo_id ) {
				echo wp_get_attachment_image( $logo_id, 'medium', false, array( 'class' => 'pv-logo', 'alt' => get_bloginfo( 'name' ), 'sizes' => pv_logo_sizes( $logo_id ) ) );
			} else {
				printf( '<img class="pv-logo" src="%s" alt="%s" width="360" height="198">', esc_url( PV_URI . '/assets/img/logo-hsv.webp' ), esc_attr( get_bloginfo( 'name' ) ) );
			}
			?>
		</a>
		<button class="pv-burger" type="button" aria-controls="pvNav" aria-expanded="false" aria-label="Menu openen">
			<span></span><span></span><span></span>
		</button>
		<nav class="pv-nav-wrap" id="pvNav" aria-label="Hoofdmenu">
			<?php
			wp_nav_menu( array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'pv-nav',
				'depth'          => 2,
				'walker'         => new PV_Nav_Walker(),
				'fallback_cb'    => 'pv_fallback_menu',
			) );
			?>
		</nav>
	</div>
</header>

<main id="main">
