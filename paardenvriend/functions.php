<?php
/**
 * HSV De Paardenvriend – thema.
 * Uiterlijk + sponsoren. Agenda, wedstrijden, startlijsten en uitslagen komen uit de plugin "HSV Wedstrijden".
 *
 * @package paardenvriend
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PV_VERSION', wp_get_theme( 'paardenvriend' )->get( 'Version' ) );
define( 'PV_URI', get_template_directory_uri() );

require_once get_template_directory() . '/inc/sponsoren.php';
require_once get_template_directory() . '/inc/tijdlijn.php';
require_once get_template_directory() . '/inc/documenten.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/rollen.php';
require_once get_template_directory() . '/inc/cache.php';
require_once get_template_directory() . '/inc/nav-walker.php';

/* ------------------------------------------------------------------
 * Basis
 * ---------------------------------------------------------------- */
add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 180, 'width' => 330, 'flex-height' => true, 'flex-width' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/fonts.css', 'editor-style.css' ) );
	add_theme_support( 'editor-color-palette', array(
		array( 'name' => 'Groen', 'slug' => 'groen', 'color' => '#4d6824' ),
		array( 'name' => 'Lime', 'slug' => 'lime', 'color' => '#a0ce4e' ),
		array( 'name' => 'Salie', 'slug' => 'salie', 'color' => '#b2bf79' ),
		array( 'name' => 'Taupe', 'slug' => 'taupe', 'color' => '#9b9074' ),
		array( 'name' => 'Donker', 'slug' => 'donker', 'color' => '#333333' ),
		array( 'name' => 'Lichtgrijs', 'slug' => 'lichtgrijs', 'color' => '#f6f6f6' ),
	) );
	register_nav_menus( array(
		'primary' => 'Hoofdmenu',
		'footer'  => 'Footermenu',
	) );
} );

add_action( 'wp_enqueue_scripts', function () {
	/* Bootstrap: ingekort tot de klassen die thema en plugin gebruiken (zie assets/vendor/bootstrap/purge.mjs)
	   en zo klein (±9 kB) dat het inline in de head staat: één blokkerende aanvraag minder. */
	wp_register_style( 'bootstrap', false, array(), '5.3.3-pv' );
	wp_enqueue_style( 'bootstrap' );
	wp_add_inline_style( 'bootstrap', (string) file_get_contents( get_template_directory() . '/assets/vendor/bootstrap/bootstrap.min.css' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	/* Font Awesome Free (solid + brands) in één bestand, lokaal; wordt niet-blokkerend geladen (zie style_loader_tag). */
	/* Font Awesome: alleen de iconen uit assets/vendor/fontawesome/icons.txt (zie subset.py). Versie = inhoud, voor lange cache. */
	$fa = get_template_directory() . '/assets/vendor/fontawesome/css/fa.min.css';
	wp_enqueue_style( 'font-awesome', PV_URI . '/assets/vendor/fontawesome/css/fa.min.css', array(), '7.3.1-' . substr( (string) md5_file( $fa ), 0, 8 ) );
	/* Themastijl inline in de head (klein; scheelt een blokkerende aanvraag). */
	wp_register_style( 'paardenvriend', false, array( 'bootstrap' ), PV_VERSION );
	wp_enqueue_style( 'paardenvriend' );
	wp_add_inline_style( 'paardenvriend', pv_minify_css( (string) file_get_contents( get_stylesheet_directory() . '/style.css' ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	wp_enqueue_script( 'pv-nav', PV_URI . '/assets/nav.js', array(), PV_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	if ( is_front_page() && count( pv_hero_images() ) > 1 ) {
		wp_enqueue_script( 'pv-hero', PV_URI . '/assets/hero.js', array(), PV_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}

	/* Contact Form 7 alleen laden op pagina's met een formulier. */
	if ( function_exists( 'wpcf7_enqueue_scripts' ) ) {
		$post = get_post();
		if ( is_singular() && $post && has_shortcode( $post->post_content, 'contact-form-7' ) ) {
			wpcf7_enqueue_styles();
			wpcf7_enqueue_scripts();
		}
	}
} );
/* CSS van de plugin HSV Wedstrijden ook inline in plaats van als apart (blokkerend) bestand. */
add_action( 'wp_enqueue_scripts', function () {
	$styles = wp_styles();
	if ( ! defined( 'HSV_DIR' ) || ! wp_style_is( 'hsv-wedstrijden', 'enqueued' ) || empty( $styles->registered['hsv-wedstrijden'] ) ) {
		return;
	}
	$file = HSV_DIR . 'assets/hsv.css';
	if ( is_readable( $file ) ) {
		$styles->registered['hsv-wedstrijden']->src = false;
		wp_add_inline_style( 'hsv-wedstrijden', pv_minify_css( (string) file_get_contents( $file ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
}, 100 );

/** Eenvoudige CSS-verkleining voor inline stijlen: commentaar en overbodige witruimte weg. */
function pv_minify_css( $css ) {
	$css = preg_replace( '#/\*.*?\*/#s', '', $css );
	$css = preg_replace( '/\s+/', ' ', $css );
	$css = preg_replace( '/\s*([{};,>])\s*/', '$1', $css );
	return trim( str_replace( ';}', '}', $css ) );
}

/* Alleen de CSS van blokken die op de pagina staan (in plaats van de hele blokbibliotheek). */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );
add_filter( 'wpcf7_load_css', '__return_false' );
add_filter( 'wpcf7_load_js', '__return_false' );

/* Iconen blokkeren de weergave niet: Font Awesome laadt na de eerste opbouw. */
add_filter( 'style_loader_tag', function ( $tag, $handle ) {
	if ( 'font-awesome' === $handle && ! is_admin() ) {
		$tag = str_replace( "media='all'", "media='print' onload=\"this.media='all'\"", $tag ) . '<noscript>' . $tag . '</noscript>';
	}
	return $tag;
}, 10, 2 );

/* Lettertypes: @font-face direct in de head (geen extra blokkerend CSS-bestand) en de belangrijkste vooraf laden. */
add_action( 'wp_head', function () {
	foreach ( array( 'lora-latin-400-normal', 'lora-latin-700-normal', 'pt-sans-latin-400-normal', 'pt-sans-latin-700-normal' ) as $f ) {
		printf( '<link rel="preload" href="%s/assets/fonts/%s.woff2" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( PV_URI ), esc_attr( $f ) );
	}
	$css = (string) file_get_contents( get_template_directory() . '/assets/fonts.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$css = str_replace( "url('fonts/", "url('" . PV_URI . '/assets/fonts/', $css );
	echo '<style id="pv-fonts">' . preg_replace( '#/\*.*?\*/#s', '', $css ) . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	/* LCP: eerste kopfoto op de homepage met voorrang laden. */
	if ( is_front_page() ) {
		$ids = pv_hero_images();
		if ( $ids ) {
			$src = wp_get_attachment_image_src( $ids[0], 'full' );
			printf(
				'<link rel="preload" as="image" href="%s" imagesrcset="%s" imagesizes="100vw" fetchpriority="high">' . "\n",
				esc_url( $src[0] ),
				esc_attr( (string) wp_get_attachment_image_srcset( $ids[0], 'full' ) )
			);
		}
	}
}, 1 );

/* WebP iets sterker comprimeren (standaard 86): scheelt ±30% zonder zichtbaar verschil. */
add_filter( 'wp_editor_set_quality', function ( $quality, $mime ) {
	return 'image/webp' === $mime ? 75 : $quality;
}, 10, 2 );

/* Eenmalig: verkleinde versies van de kopfoto's opnieuw maken met de nieuwe compressie. */
add_action( 'admin_init', function () {
	if ( '1' === get_option( 'pv_hero_q75' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
		return;
	}
	update_option( 'pv_hero_q75', '1', false );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	foreach ( pv_hero_images() as $id ) {
		$file = get_attached_file( $id );
		if ( $file && file_exists( $file ) ) {
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
		}
	}
} );

/* Nieuwe uploads: verkleinde versies als WebP (kleiner dan JPG/PNG). */
add_filter( 'image_editor_output_format', function ( $formats ) {
	$formats['image/jpeg'] = 'image/webp';
	$formats['image/png']  = 'image/webp';
	return $formats;
} );


/**
 * "sizes" voor het logo in de header: het logo is 72px hoog (52px op mobiel), dus de browser
 * hoeft geen afbeelding van 768px te laden. Breedte volgt uit de verhouding van het logo.
 */
function pv_logo_sizes( $logo_id ) {
	$meta  = wp_get_attachment_metadata( $logo_id );
	$ratio = ( ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) ? $meta['width'] / $meta['height'] : 1;
	return sprintf( '(max-width: 991.98px) %dpx, %dpx', (int) ceil( 52 * $ratio ), (int) ceil( 72 * $ratio ) );
}

/* ------------------------------------------------------------------
 * Koppeling met de plugin HSV Wedstrijden
 * ---------------------------------------------------------------- */
function pv_has_plugin() {
	return function_exists( 'hsv_get_wedstrijden' );
}

/* Standaardlocatie in agenda en iCal = adres van de vereniging. */
add_filter( 'hsv_default_location', function ( $loc ) {
	$a = trim( preg_replace( '/\s+/', ' ', (string) get_theme_mod( 'pv_address', "Bergerhofweg 2\n5953 NR Reuver" ) ) );
	return $a ? $a : $loc;
} );

add_action( 'admin_notices', function () {
	if ( ! pv_has_plugin() && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-warning"><p><strong>HSV De Paardenvriend-thema:</strong> activeer de plugin <em>HSV Wedstrijden</em> voor de agenda, startlijsten en uitslagen.</p></div>';
	}
} );

/* ------------------------------------------------------------------
 * Contact-helpers
 * ---------------------------------------------------------------- */
function pv_contact() {
	return array(
		'address'  => (string) get_theme_mod( 'pv_address', "Bergerhofweg 2\n5953 NR Reuver" ),
		'phone'    => (string) get_theme_mod( 'pv_phone', '077 - 474 46 78' ),
		'email'    => (string) get_theme_mod( 'pv_email', 'info@hsvdepaardenvriend.nl' ),
		'facebook' => (string) get_theme_mod( 'pv_facebook', '' ),
		'instagram' => (string) get_theme_mod( 'pv_instagram', '' ),
		'kvk'      => (string) get_theme_mod( 'pv_kvk', '' ),
	);
}

/** Adres voor de kaart en de routelink (Customizer, anders het adres op één regel). */
function pv_map_query() {
	$q = trim( (string) get_theme_mod( 'pv_map_address', '' ) );
	if ( '' === $q ) {
		$q = trim( preg_replace( '/\s*\n\s*/', ', ', pv_contact()['address'] ) );
	}
	return $q;
}

function pv_route_url() {
	return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( pv_map_query() );
}

/** Logo van de bond in de footer (standaard KNHS; aan te passen of uit te zetten in de Customizer). */
function pv_footer_logo_html() {
	if ( get_theme_mod( 'pv_footer_logo_hide', false ) ) {
		return '';
	}
	$id  = (int) get_theme_mod( 'pv_footer_logo', 0 );
	$alt = (string) get_theme_mod( 'pv_footer_logo_alt', 'Aangesloten bij de KNHS' );
	$url = (string) get_theme_mod( 'pv_footer_logo_url', 'https://www.knhs.nl/' );
	$img = $id
		? wp_get_attachment_image( $id, 'medium', false, array( 'alt' => $alt, 'loading' => 'lazy' ) )
		: sprintf( '<img src="%s" width="119" height="140" alt="%s" loading="lazy">', esc_url( PV_URI . '/assets/img/knhs.webp' ), esc_attr( $alt ) );
	if ( ! $img ) {
		return '';
	}
	return $url
		? sprintf( '<a class="pv-footer-logo" href="%s" target="_blank" rel="noopener" title="%s">%s</a>', esc_url( $url ), esc_attr( $alt ), $img )
		: '<span class="pv-footer-logo" title="' . esc_attr( $alt ) . '">' . $img . '</span>';
}

function pv_tel_href( $phone ) {
	$digits = preg_replace( '/[^\d+]/', '', $phone );
	return 'tel:' . ( 0 === strpos( $digits, '0' ) ? '+31' . substr( $digits, 1 ) : $digits );
}

add_shortcode( 'contactgegevens', function () {
	$c   = pv_contact();
	$out = '<ul class="pv-contact">';
	if ( $c['address'] ) {
		$out .= '<li>' . nl2br( esc_html( $c['address'] ) ) . '</li>';
	}
	if ( $c['phone'] ) {
		$out .= '<li><a href="' . esc_attr( pv_tel_href( $c['phone'] ) ) . '">' . esc_html( $c['phone'] ) . '</a></li>';
	}
	if ( $c['email'] ) {
		$out .= '<li><a href="mailto:' . esc_attr( antispambot( $c['email'] ) ) . '">' . esc_html( antispambot( $c['email'] ) ) . '</a></li>';
	}
	if ( $c['facebook'] ) {
		$out .= '<li><a href="' . esc_url( $c['facebook'] ) . '" target="_blank" rel="noopener">Volg ons op Facebook</a></li>';
	}
	if ( $c['instagram'] ) {
		$out .= '<li><a href="' . esc_url( $c['instagram'] ) . '" target="_blank" rel="noopener">Volg ons op Instagram</a></li>';
	}
	return $out . '</ul>';
} );

/* ------------------------------------------------------------------
 * Blokstijlen in de editor
 * ---------------------------------------------------------------- */
add_action( 'init', function () {
	foreach ( array( 'core/group', 'core/paragraph', 'core/quote' ) as $block ) {
		register_block_style( $block, array( 'name' => 'kader', 'label' => 'Grijs kader met groene lijn' ) );
	}
} );

add_filter( 'excerpt_length', function () {
	return 28;
} );
add_filter( 'excerpt_more', function () {
	return '…';
} );
