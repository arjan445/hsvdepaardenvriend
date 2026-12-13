<?php
/**
 * Gebruikersrol "Websitebeheerder" voor het bestuur/de webredactie van de vereniging.
 *
 * Mag alle inhoud beheren (pagina's, berichten, media, wedstrijden, startlijsten, uitslagen,
 * sponsoren, tijdlijn, documenten, categorieën, Contact Form 7-formulieren) én alles in de
 * Customizer en onder Weergave (menu's, widgets). Mag GEEN plugins, thema's, gebruikers of
 * algemene WordPress-instellingen beheren.
 *
 * @package paardenvriend
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Ophogen als de rechten hieronder veranderen: de rol wordt dan bij de volgende paginaweergave bijgewerkt. */
const PV_ROL_VERSIE = 1;
const PV_ROL        = 'pv_websitebeheerder';

/**
 * Rechten van de rol: alles van de Redacteur (editor) plus de Customizer/Weergave.
 *
 * @return array<string,bool>
 */
function pv_rol_rechten() {
	$editor = get_role( 'editor' );
	$caps   = $editor ? $editor->capabilities : array(
		'read'                   => true,
		'upload_files'           => true,
		'manage_categories'      => true,
		'moderate_comments'      => true,
		'unfiltered_html'        => true,
		'edit_posts'             => true,
		'edit_others_posts'      => true,
		'edit_published_posts'   => true,
		'edit_private_posts'     => true,
		'publish_posts'          => true,
		'delete_posts'           => true,
		'delete_others_posts'    => true,
		'delete_published_posts' => true,
		'delete_private_posts'   => true,
		'read_private_posts'     => true,
		'edit_pages'             => true,
		'edit_others_pages'      => true,
		'edit_published_pages'   => true,
		'edit_private_pages'     => true,
		'publish_pages'          => true,
		'delete_pages'           => true,
		'delete_others_pages'    => true,
		'delete_published_pages' => true,
		'delete_private_pages'   => true,
		'read_private_pages'     => true,
	);

	/* Customizer, menu's en widgets. Thema wisselen (switch_themes) zit hier bewust niet bij. */
	$caps['edit_theme_options'] = true;

	return array_filter( $caps );
}

/* Rol aanmaken of bijwerken (eenmalig per versie). */
add_action( 'init', function () {
	if ( (int) get_option( 'pv_rol_versie' ) === PV_ROL_VERSIE && get_role( PV_ROL ) ) {
		return;
	}
	/* Opnieuw aanmaken; gebruikers met deze rol houden hem gewoon. */
	remove_role( PV_ROL );
	add_role( PV_ROL, 'Websitebeheerder', pv_rol_rechten() );
	update_option( 'pv_rol_versie', PV_ROL_VERSIE, false );
} );

/*
 * Een paar Customizer-onderdelen van WordPress zelf vragen standaard manage_options
 * (Site-identiteit: titel, slogan, site-icoon; Homepage-instellingen). Die zijn hier ook
 * voor de Websitebeheerder beschikbaar. De rest van Instellingen blijft alleen voor beheerders.
 */
add_action( 'customize_register', function ( $wp_customize ) {
	foreach ( array( 'blogname', 'blogdescription', 'site_icon', 'show_on_front', 'page_on_front', 'page_for_posts' ) as $id ) {
		$setting = $wp_customize->get_setting( $id );
		if ( $setting ) {
			$setting->capability = 'edit_theme_options';
		}
	}
}, 20 );
