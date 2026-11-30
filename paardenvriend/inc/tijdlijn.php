<?php
/**
 * Tijdlijn (geschiedenis): elke mijlpaal is een bericht met een jaartal, een titel,
 * een tekst en optioneel een foto. Meerdere mijlpalen in hetzelfde jaar worden samen getoond.
 *
 * Tonen:
 * - [tijdlijn]                 alle mijlpalen, nieuwste bovenaan
 * - [tijdlijn volgorde="oud"]  oudste bovenaan
 * - [tijdlijn aantal="5"]      alleen de laatste 5 mijlpalen
 *
 * @package paardenvriend
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_type( 'pv_mijlpaal', array(
		'labels'          => array(
			'name'                  => 'Tijdlijn',
			'singular_name'         => 'Mijlpaal',
			'add_new'               => 'Nieuwe mijlpaal',
			'add_new_item'          => 'Nieuwe mijlpaal toevoegen',
			'edit_item'             => 'Mijlpaal bewerken',
			'search_items'          => 'Mijlpalen zoeken',
			'not_found'             => 'Geen mijlpalen gevonden',
			'not_found_in_trash'    => 'Geen mijlpalen in de prullenbak',
			'all_items'             => 'Alle mijlpalen',
			'menu_name'             => 'Tijdlijn',
			'featured_image'        => 'Foto',
			'set_featured_image'    => 'Foto instellen',
			'remove_featured_image' => 'Foto verwijderen',
			'use_featured_image'    => 'Als foto gebruiken',
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_rest'    => true,
		'menu_icon'       => 'dashicons-backup',
		'menu_position'   => 7,
		'supports'        => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'custom-fields' ),
		'template'        => array( array( 'core/paragraph', array( 'placeholder' => 'Wat gebeurde er dit jaar?' ) ) ),
	) );

	register_post_meta( 'pv_mijlpaal', '_pv_jaar', array(
		'type'          => 'integer',
		'single'        => true,
		'show_in_rest'  => true,
		'auth_callback' => function () {
			return current_user_can( 'edit_posts' );
		},
	) );
} );

/** Jaartal van een mijlpaal; zonder jaartal het jaar van publicatie. */
function pv_mijlpaal_jaar( $post ) {
	$post = get_post( $post );
	$jaar = (int) get_post_meta( $post->ID, '_pv_jaar', true );
	return $jaar ? $jaar : (int) get_the_date( 'Y', $post );
}

/* ------------------------------------------------------------------
 * Beheer
 * ---------------------------------------------------------------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'pv_mijlpaal_jaar', 'Jaartal', function ( $post ) {
		wp_nonce_field( 'pv_mijlpaal', 'pv_mijlpaal_nonce' );
		$jaar = (int) get_post_meta( $post->ID, '_pv_jaar', true );
		printf( '<input type="number" name="_pv_jaar" value="%s" min="1800" max="2200" step="1" style="width:100%%;font-size:1.3em" placeholder="%d" required>', $jaar ? esc_attr( $jaar ) : '', (int) gmdate( 'Y' ) );
		echo '<p class="description">Mijlpalen in hetzelfde jaar komen bij elkaar te staan. Met "Volgorde" (onder Pagina-attributen) bepaal je de volgorde binnen een jaar.</p>';
	}, 'pv_mijlpaal', 'side', 'high' );
} );

add_action( 'save_post_pv_mijlpaal', function ( $post_id ) {
	if ( ! isset( $_POST['pv_mijlpaal_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['pv_mijlpaal_nonce'] ), 'pv_mijlpaal' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['_pv_jaar'] ) && '' !== $_POST['_pv_jaar'] ) {
		update_post_meta( $post_id, '_pv_jaar', absint( $_POST['_pv_jaar'] ) );
	}
} );

/* Overzicht in het beheer: kolom Jaar, standaard gesorteerd op jaar. */
add_filter( 'manage_pv_mijlpaal_posts_columns', function ( $cols ) {
	unset( $cols['date'] );
	return array_slice( $cols, 0, 1, true ) + array( 'pv_jaar' => 'Jaar' ) + array_slice( $cols, 1, null, true );
} );
add_action( 'manage_pv_mijlpaal_posts_custom_column', function ( $col, $post_id ) {
	if ( 'pv_jaar' === $col ) {
		echo '<strong>' . esc_html( pv_mijlpaal_jaar( $post_id ) ) . '</strong>';
	}
}, 10, 2 );
add_filter( 'manage_edit-pv_mijlpaal_sortable_columns', function ( $cols ) {
	$cols['pv_jaar'] = 'pv_jaar';
	return $cols;
} );
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || 'pv_mijlpaal' !== $q->get( 'post_type' ) ) {
		return;
	}
	$orderby = $q->get( 'orderby' );
	if ( ! $orderby || 'pv_jaar' === $orderby || 'menu_order title' === $orderby ) {
		$q->set( 'meta_key', '_pv_jaar' );
		$q->set( 'orderby', array( 'meta_value_num' => $q->get( 'order' ) ? $q->get( 'order' ) : 'DESC', 'menu_order' => 'ASC' ) );
	}
} );

/* ------------------------------------------------------------------
 * Weergave
 * ---------------------------------------------------------------- */
function pv_tijdlijn_html( $atts = array() ) {
	$a      = shortcode_atts( array( 'volgorde' => 'nieuw', 'aantal' => 0 ), $atts, 'tijdlijn' );
	$oud    = in_array( strtolower( (string) $a['volgorde'] ), array( 'oud', 'oudste', 'asc' ), true );
	$posts  = get_posts( array(
		'post_type'      => 'pv_mijlpaal',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'no_found_rows'  => true,
	) );
	if ( ! $posts ) {
		return current_user_can( 'edit_posts' ) ? '<p class="text-muted">Nog geen mijlpalen. Voeg ze toe onder Tijdlijn in het beheer.</p>' : '';
	}

	usort( $posts, function ( $x, $y ) use ( $oud ) {
		$c = pv_mijlpaal_jaar( $x ) <=> pv_mijlpaal_jaar( $y );
		if ( ! $oud ) {
			$c = -$c;
		}
		return $c ? $c : ( $x->menu_order <=> $y->menu_order ?: $x->ID <=> $y->ID );
	} );
	if ( (int) $a['aantal'] > 0 ) {
		$posts = array_slice( $posts, 0, (int) $a['aantal'] );
	}

	$jaren = array();
	foreach ( $posts as $p ) {
		$jaren[ pv_mijlpaal_jaar( $p ) ][] = $p;
	}

	ob_start();
	echo '<ol class="pv-tijdlijn">';
	foreach ( $jaren as $jaar => $items ) {
		echo '<li class="pv-tijdlijn-jaar">';
		printf( '<div class="pv-tijdlijn-badge"><span>%s</span></div>', esc_html( $jaar ) );
		echo '<div class="pv-tijdlijn-items">';
		foreach ( $items as $p ) {
			$tekst = has_blocks( $p->post_content ) ? do_blocks( $p->post_content ) : wpautop( $p->post_content );
			$tekst = do_shortcode( $tekst );
			echo '<article class="pv-tijdlijn-item">';
			if ( has_post_thumbnail( $p ) ) {
				echo '<div class="pv-tijdlijn-foto">' . get_the_post_thumbnail( $p, 'medium_large', array( 'loading' => 'lazy', 'alt' => get_the_title( $p ) ) ) . '</div>';
			}
			printf( '<h3>%s</h3>', esc_html( get_the_title( $p ) ) );
			echo '<div class="pv-tijdlijn-tekst">' . $tekst . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( current_user_can( 'edit_post', $p->ID ) ) {
				printf( '<a class="pv-tijdlijn-edit" href="%s">bewerken</a>', esc_url( get_edit_post_link( $p->ID ) ) );
			}
			echo '</article>';
		}
		echo '</div></li>';
	}
	echo '</ol>';
	return ob_get_clean();
}
add_shortcode( 'tijdlijn', 'pv_tijdlijn_html' );
