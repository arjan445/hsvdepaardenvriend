<?php
/**
 * Contactpagina (slug "contact"): kaart over de volle breedte, daaronder de inhoud
 * uit de editor op volle containerbreedte (kolommen en een volle-breedte contactbalk).
 *
 * @package paardenvriend
 */

get_header();
$pv_map = pv_map_query();
while ( have_posts() ) :
	the_post();
	?>
	<?php if ( $pv_map ) : ?>
		<section class="pv-map" aria-label="Kaart">
			<iframe
				title="Kaart: <?php echo esc_attr( $pv_map ); ?>"
				src="https://maps.google.com/maps?q=<?php echo rawurlencode( $pv_map ); ?>&amp;z=15&amp;hl=nl&amp;output=embed"
				loading="lazy"
				referrerpolicy="no-referrer-when-downgrade"
				allowfullscreen></iframe>
			<a class="pv-map-route btn" href="<?php echo esc_url( pv_route_url() ); ?>" target="_blank" rel="noopener">Route plannen</a>
		</section>
	<?php endif; ?>
	<article class="container pv-page pv-page-contact">
		<header class="pv-page-head"><h1><?php the_title(); ?></h1></header>
		<div class="entry-content pv-content pv-content-wide"><?php the_content(); ?></div>
	</article>
	<?php
endwhile;
get_footer();
