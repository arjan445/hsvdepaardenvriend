<?php
/**
 * Footer: logo, contactgegevens en snelle links.
 *
 * @package paardenvriend
 */

$c = pv_contact();
?>
</main>

<?php if ( ! is_front_page() && ! is_page( 'sponsoren' ) ) : ?>
	<?php $pv_sp = pv_sponsor_band_html(); ?>
	<?php if ( $pv_sp ) : ?>
		<section class="pv-sponsor-band is-compact" aria-label="Sponsoren">
			<div class="container">
				<h2 class="pv-band-title">Met dank aan onze sponsoren</h2>
				<?php echo $pv_sp; // phpcs:ignore ?>
			</div>
		</section>
	<?php endif; ?>
<?php endif; ?>

<footer class="pv-footer">
	<div class="container">
		<div class="pv-footer-grid">
			<div class="pv-footer-col pv-footer-logos">
				<a class="pv-footer-home" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?> – home">
					<?php
					$pv_flogo = absint( get_theme_mod( 'pv_footer_clublogo' ) );
					if ( $pv_flogo ) {
						echo wp_get_attachment_image( $pv_flogo, 'medium', false, array( 'class' => 'pv-footer-clublogo', 'alt' => get_bloginfo( 'name' ), 'loading' => 'lazy' ) );
					} else {
						printf( '<img class="pv-footer-clublogo" src="%s" alt="%s" width="497" height="274" loading="lazy">', esc_url( PV_URI . '/assets/img/logo-hsv-wit.png' ), esc_attr( get_bloginfo( 'name' ) ) );
					}
					?>
				</a>
				<?php if ( get_bloginfo( 'description' ) ) : ?>
					<p class="pv-footer-tagline"><?php bloginfo( 'description' ); ?></p>
				<?php endif; ?>
				<?php echo pv_footer_logo_html(); // phpcs:ignore ?>
			</div>

			<div class="pv-footer-col">
				<h2 class="pv-footer-title">Contact</h2>
				<ul class="pv-footer-contact">
					<?php if ( $c['address'] ) : ?>
						<li>
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-5.5-7-11a7 7 0 1 1 14 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
							<span><?php echo nl2br( esc_html( $c['address'] ) ); ?><br><a class="pv-footer-more" href="<?php echo esc_url( pv_route_url() ); ?>" target="_blank" rel="noopener">route plannen</a></span>
						</li>
					<?php endif; ?>
					<?php if ( $c['phone'] ) : ?>
						<li>
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg>
							<a href="<?php echo esc_attr( pv_tel_href( $c['phone'] ) ); ?>"><?php echo esc_html( $c['phone'] ); ?></a>
						</li>
					<?php endif; ?>
					<?php if ( $c['email'] ) : ?>
						<li>
							<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
							<a href="mailto:<?php echo esc_attr( antispambot( $c['email'] ) ); ?>"><?php echo esc_html( antispambot( $c['email'] ) ); ?></a>
						</li>
					<?php endif; ?>
					<?php if ( $c['facebook'] ) : ?>
						<li>
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H7v4h3v7h4v-7h3l1-4h-4V8z"/></svg>
							<a href="<?php echo esc_url( $c['facebook'] ); ?>" target="_blank" rel="noopener">Volg ons op Facebook</a>
						</li>
					<?php endif; ?>
				</ul>
			</div>

			<div class="pv-footer-col">
				<h2 class="pv-footer-title">Snelle links</h2>
				<?php
				$pv_loc = has_nav_menu( 'footer' ) ? 'footer' : ( has_nav_menu( 'primary' ) ? 'primary' : '' );
				if ( $pv_loc ) {
					wp_nav_menu( array(
						'theme_location' => $pv_loc,
						'container'      => false,
						'menu_class'     => 'pv-footer-links',
						'depth'          => -1, // Alles onder elkaar, ook submenu-items.
						'fallback_cb'    => false,
					) );
				}
				?>
			</div>
		</div>

		<div class="pv-footer-bottom">
			<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?><?php echo $c['kvk'] ? ' · KVK ' . esc_html( $c['kvk'] ) : ''; ?>
				<?php if ( get_privacy_policy_url() ) : ?>
					· <a href="<?php echo esc_url( get_privacy_policy_url() ); ?>">privacyverklaring</a>
				<?php endif; ?>
			</span>
			<span class="pv-credit">Development by <a href="https://www.bongersonline.nl/" target="_blank" rel="noopener">Bongersonline.nl</a></span>
		</div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
