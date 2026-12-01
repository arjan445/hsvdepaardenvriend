<?php
/**
 * Homepage, zoals de mockup.
 *
 * @package paardenvriend
 */

get_header();

$heroes = pv_hero_images();
$signup = pv_signup_html();
$events  = pv_has_plugin() ? hsv_get_wedstrijden( array( 'limit' => 4, 'only_wedstrijden' => true ) ) : array();
?>

<section class="pv-hero<?php echo $heroes ? ' has-image' : ''; ?><?php echo count( $heroes ) > 1 ? ' is-slider' : ''; ?>">
	<?php foreach ( $heroes as $n => $hid ) : ?>
		<?php
		echo wp_get_attachment_image( $hid, 'full', false, array(
			'class'         => 'pv-hero-img' . ( 0 === $n ? ' is-active' : '' ),
			'alt'           => '',
			'sizes'         => '100vw',
			'loading'       => 0 === $n ? 'eager' : 'lazy',
			'fetchpriority' => 0 === $n ? 'high' : 'low',
		) );
		?>
	<?php endforeach; ?>
	<?php if ( count( $heroes ) > 1 ) : ?>
		<div class="pv-hero-dots" aria-label="Foto's">
			<?php foreach ( $heroes as $n => $hid ) : ?>
				<button type="button" class="<?php echo 0 === $n ? 'is-active' : ''; ?>" aria-label="Toon foto <?php echo (int) $n + 1; ?>"<?php echo 0 === $n ? ' aria-current="true"' : ''; ?>></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<div class="pv-hero-inner">
		<div class="container">
			<?php if ( get_theme_mod( 'pv_hero_kicker', 'Hippische sportvereniging · Reuver' ) ) : ?>
				<p class="pv-kicker"><?php echo esc_html( get_theme_mod( 'pv_hero_kicker', 'Hippische sportvereniging · Reuver' ) ); ?></p>
			<?php endif; ?>
			<?php $pv_h1 = trim( (string) get_theme_mod( 'pv_hero_title', 'Indoorwedstrijden 2026' ) ); ?>
			<h1<?php echo '' === $pv_h1 ? ' class="visually-hidden"' : ''; ?>><?php echo esc_html( '' !== $pv_h1 ? $pv_h1 : get_bloginfo( 'name' ) ); ?></h1>
			<p class="pv-hero-text"><?php echo esc_html( get_theme_mod( 'pv_hero_text', "Springen en dressuur voor paarden en pony's op onze accommodatie aan de Bergerhofweg." ) ); ?></p>
			<div class="pv-hero-actions">
				<?php if ( pv_has_plugin() ) : ?>
					<a class="pv-btn is-lime" href="<?php echo esc_url( get_post_type_archive_link( 'hsv_wedstrijd' ) ); ?>">Bekijk de agenda</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>

<section class="container pv-home-main">
	<div class="row g-4 g-lg-5">
		<div class="col-lg-8">
			<div class="pv-section-head">
				<h2>Aankomende wedstrijden</h2>
				<?php if ( pv_has_plugin() ) : ?>
					<a class="pv-link-strong" href="<?php echo esc_url( get_post_type_archive_link( 'hsv_wedstrijd' ) ); ?>">hele agenda →</a>
				<?php endif; ?>
			</div>
			<?php if ( $events ) : ?>
				<div class="hsv"><div class="hsv-list">
					<?php foreach ( $events as $p ) { hsv_template( 'parts/wedstrijd-rij.php', array( 'post' => $p ) ); } ?>
				</div></div>
			<?php else : ?>
				<p class="pv-muted">Er staan op dit moment geen wedstrijden gepland.</p>
			<?php endif; ?>

		</div>

		<aside class="col-lg-4">
			<?php if ( $signup ) : ?>
				<div class="pv-box" id="inschrijven">
					<h2>Inschrijven</h2>
					<div class="pv-box-content"><?php echo $signup; // phpcs:ignore -- al door wp_kses_post ?></div>
				</div>
			<?php endif; ?>
			<?php if ( pv_has_plugin() ) : ?>
				<div class="pv-latest">
					<h2>Laatste uitslagen</h2>
					<?php echo do_shortcode( '[hsv_uitslagen aantal="3"]' ); ?>
					<a class="pv-link-strong" href="<?php echo esc_url( get_post_type_archive_link( 'hsv_uitslag' ) ); ?>">alle uitslagen →</a>
				</div>
			<?php endif; ?>
		</aside>
	</div>
</section>

<?php
// Tekst van de pagina die als homepage is ingesteld (optioneel).
if ( 'page' === get_option( 'show_on_front' ) ) :
	while ( have_posts() ) :
		the_post();
		if ( trim( get_the_content() ) ) :
			?>
			<section class="container pv-home-content entry-content"><?php the_content(); ?></section>
			<?php
		endif;
	endwhile;
endif;
?>

<?php $pv_sp = pv_sponsor_band_html(); ?>
<?php if ( $pv_sp ) : ?>
	<section class="pv-sponsor-band">
		<div class="container">
			<div class="row g-4 align-items-center">
				<div class="col-lg-4">
					<h2>Onze sponsoren</h2>
					<p>Zonder hen geen wedstrijden. Dank je wel!</p>
					<?php $pv_sp_page = get_page_by_path( 'sponsoren' ); ?>
					<?php if ( $pv_sp_page ) : ?>
						<a class="pv-link-strong" href="<?php echo esc_url( get_permalink( $pv_sp_page ) ); ?>">alle sponsoren →</a>
					<?php endif; ?>
				</div>
				<div class="col-lg-8"><?php echo $pv_sp; // phpcs:ignore ?></div>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
get_footer();
