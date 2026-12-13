<?php
/**
 * Browsercache voor statische bestanden (afbeeldingen, lettertypes, CSS, JS) via .htaccess.
 *
 * Het thema zet een eigen blok "HSV Paardenvriend cache" in de .htaccess van de site
 * (bij het eerstvolgende bezoek aan het beheer, eenmalig per versie) en haalt het weer weg
 * bij het wisselen van thema. CSS en JS hebben een ?ver= in de URL, dus een jaar cache is veilig.
 * Documenten (PDF, Word, Excel) blijven buiten deze regels: die kunnen onder dezelfde naam vervangen worden.
 *
 * @package paardenvriend
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const PV_CACHE_VERSIE = 1;
const PV_CACHE_MARKER = 'HSV Paardenvriend cache';

function pv_cache_regels() {
	return array(
		'<IfModule mod_expires.c>',
		'	ExpiresActive On',
		'	ExpiresByType image/webp "access plus 1 year"',
		'	ExpiresByType image/avif "access plus 1 year"',
		'	ExpiresByType image/jpeg "access plus 1 year"',
		'	ExpiresByType image/png "access plus 1 year"',
		'	ExpiresByType image/gif "access plus 1 year"',
		'	ExpiresByType image/svg+xml "access plus 1 year"',
		'	ExpiresByType image/x-icon "access plus 1 year"',
		'	ExpiresByType font/woff2 "access plus 1 year"',
		'	ExpiresByType font/woff "access plus 1 year"',
		'	ExpiresByType text/css "access plus 1 year"',
		'	ExpiresByType text/javascript "access plus 1 year"',
		'	ExpiresByType application/javascript "access plus 1 year"',
		'</IfModule>',
		'<IfModule mod_headers.c>',
		'	<FilesMatch "\.(webp|avif|jpe?g|png|gif|svg|ico|woff2?|css|js)$">',
		'		Header set Cache-Control "public, max-age=31536000"',
		'	</FilesMatch>',
		'</IfModule>',
	);
}

function pv_cache_htaccess( $regels ) {
	if ( ! function_exists( 'insert_with_markers' ) ) {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
	}
	if ( ! function_exists( 'get_home_path' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	$file = get_home_path() . '.htaccess';
	if ( ( file_exists( $file ) && ! wp_is_writable( $file ) ) || ( ! file_exists( $file ) && ! wp_is_writable( dirname( $file ) ) ) ) {
		return false;
	}
	return insert_with_markers( $file, PV_CACHE_MARKER, $regels );
}

add_action( 'admin_init', function () {
	if ( (int) get_option( 'pv_cache_versie' ) === PV_CACHE_VERSIE || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( pv_cache_htaccess( pv_cache_regels() ) ) {
		update_option( 'pv_cache_versie', PV_CACHE_VERSIE, false );
	}
} );

add_action( 'switch_theme', function () {
	pv_cache_htaccess( array() );
	delete_option( 'pv_cache_versie' );
} );
