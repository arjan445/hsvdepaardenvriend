<?php
/**
 * Navigatie (eigen opmaak, geen Bootstrap-navbar).
 *
 * @package paardenvriend
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PV_Nav_Walker extends Walker_Nav_Menu {
	/*
	 * Eigen menu (geen Bootstrap-dropdown): het hoofditem is een gewone link, het submenu
	 * klapt open bij hover/focus (desktop) of met het pijltje ernaast (mobiel en toetsenbord).
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<ul class="pv-sub">';
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes      = empty( $item->classes ) ? array() : array_filter( (array) $item->classes );
		$has_children = in_array( 'menu-item-has-children', $classes, true );
		$active       = (bool) array_intersect( array( 'current-menu-item', 'current-menu-ancestor', 'current_page_item', 'current_page_parent', 'current-menu-parent' ), $classes );
		$target       = $item->target ? ' target="' . esc_attr( $item->target ) . '" rel="noopener"' : '';
		$current      = in_array( 'current-menu-item', $classes, true ) ? ' aria-current="page"' : '';
		$custom       = array_filter( $classes, function ( $c ) {
			return 0 !== strpos( $c, 'menu-item' ) && 0 !== strpos( $c, 'current' ) && 0 !== strpos( $c, 'page' );
		} );
		$li = array_merge( array( 0 === $depth ? 'pv-nav-item' : 'pv-sub-item' ), $custom );
		if ( $has_children ) {
			$li[] = 'has-sub';
		}
		if ( $active ) {
			$li[] = 'is-active';
		}
		$output .= '<li class="' . esc_attr( implode( ' ', $li ) ) . '">';
		$output .= '<a class="' . ( 0 === $depth ? 'pv-nav-link' : 'pv-sub-link' ) . '" href="' . esc_url( $item->url ) . '"' . $target . $current . '>' . esc_html( $item->title ) . '</a>';
		if ( $has_children && 0 === $depth ) {
			$output .= '<button class="pv-sub-toggle" type="button" aria-expanded="false" aria-label="Submenu ' . esc_attr( $item->title ) . '"><svg width="12" height="12" viewBox="0 0 12 12" aria-hidden="true"><path d="M2.5 4.5 6 8l3.5-3.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
		}
	}
}

/* Menu zolang er nog geen menu is ingesteld. */
function pv_fallback_menu() {
	$items = array();
	foreach ( array( 'over-ons', 'sponsoren' ) as $slug ) {
		$p = get_page_by_path( $slug );
		if ( $p ) {
			$items[] = array( get_permalink( $p ), strtolower( get_the_title( $p ) ) );
		}
	}
	if ( post_type_exists( 'hsv_wedstrijd' ) ) {
		$items[] = array( get_post_type_archive_link( 'hsv_wedstrijd' ), 'agenda' );
		$items[] = array( get_post_type_archive_link( 'hsv_uitslag' ), 'uitslagen' );
	}
	foreach ( array( 'leden', 'contact' ) as $slug ) {
		$p = get_page_by_path( $slug );
		if ( $p ) {
			$items[] = array( get_permalink( $p ), strtolower( get_the_title( $p ) ) );
		}
	}
	echo '<ul class="pv-nav">';
	foreach ( $items as $i ) {
		printf( '<li class="pv-nav-item"><a class="pv-nav-link" href="%s">%s</a></li>', esc_url( $i[0] ), esc_html( $i[1] ) );
	}
	echo '</ul>';
}
