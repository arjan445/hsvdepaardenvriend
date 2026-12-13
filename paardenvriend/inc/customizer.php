<?php
/**
 * Customizer: verenigingsgegevens en homepage.
 *
 * @package paardenvriend
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function pv_default_signup_html() {
	return "<ul>\n<li><strong>Springen</strong> (oefen én KNHS) via <a href=\"https://www.equicompetition.nl\">Equicompetition</a></li>\n<li><strong>Oefendressuur</strong> via mail aan Cherida</li>\n<li><strong>KNHS-dressuur</strong> via <a href=\"https://mijn.knhs.nl\">MijnKNHS</a></li>\n<li><strong>Trainen</strong> in de binnen- of buitenbaan via app aan Angelique</li>\n</ul>";
}

/**
 * Inhoud van het blok "Inschrijven" als HTML. Oude waarden (één regel per punt, zonder
 * HTML-lijst of alinea's) worden nog als lijst getoond.
 */
function pv_signup_normalize( $v ) {
	$v = trim( (string) $v );
	if ( '' !== $v && ! preg_match( '#<(ul|ol|p|h[2-6])[\s>]#i', $v ) ) {
		$lines = array_filter( array_map( 'trim', explode( "\n", $v ) ) );
		$v     = "<ul>\n<li>" . implode( "</li>\n<li>", $lines ) . "</li>\n</ul>";
	}
	return $v;
}

function pv_signup_html() {
	$v = pv_signup_normalize( get_theme_mod( 'pv_signup', pv_default_signup_html() ) );
	return '' === $v ? '' : wp_kses_post( wpautop( $v ) );
}

/** Kopfoto's voor de slider (1–5). */
function pv_hero_images() {
	$ids = array();
	foreach ( array( 'pv_hero_image', 'pv_hero_image_2', 'pv_hero_image_3', 'pv_hero_image_4', 'pv_hero_image_5' ) as $key ) {
		$id = absint( get_theme_mod( $key ) );
		if ( $id && wp_attachment_is_image( $id ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/* Customizer-veld met een echte editor (vet, lijst, links). */
add_action( 'customize_register', function ( $wp_customize ) {
	if ( class_exists( 'PV_Editor_Control' ) ) {
		return;
	}
	class PV_Editor_Control extends WP_Customize_Control {
		public $type = 'pv_editor';
		public function render_content() {
			?>
			<label>
				<?php if ( $this->label ) : ?><span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span><?php endif; ?>
				<?php if ( $this->description ) : ?><span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span><?php endif; ?>
			</label>
			<textarea id="<?php echo esc_attr( 'pv-editor-' . $this->id ); ?>" class="pv-editor-field" rows="10" <?php $this->link(); ?>><?php echo esc_textarea( pv_signup_normalize( $this->value() ) ); ?></textarea>
			<?php
		}
	}
}, 1 );

add_action( 'customize_controls_enqueue_scripts', function () {
	wp_enqueue_editor();
	wp_add_inline_script( 'customize-controls', <<<'JS'
wp.customize.bind('ready', function () {
	wp.customize.control.each(function (control) {
		if (control.params.type !== 'pv_editor') { return; }
		var started = false;
		function start() {
			if (started) { return; }
			started = true;
			var id = 'pv-editor-' + control.id;
			wp.editor.initialize(id, {
				tinymce: {
					wpautop: true,
					height: 220,
					toolbar1: 'bold,italic,bullist,numlist,link,unlink,undo,redo',
					setup: function (ed) {
						ed.on('change keyup undo redo', function () { ed.save(); control.setting.set(ed.getContent()); });
					}
				},
				quicktags: { buttons: 'strong,em,ul,ol,li,link' }
			});
			document.getElementById(id).addEventListener('input', function (e) { control.setting.set(e.target.value); });
		}
		wp.customize.section(control.section(), function (sec) {
			if (sec.expanded()) { start(); }
			sec.expanded.bind(function (open) { if (open) { setTimeout(start, 50); } });
		});
	});
});
JS
	);
} );

add_action( 'customize_register', function ( $wp_customize ) {
	/* Verenigingsgegevens */
	$wp_customize->add_section( 'pv_contact', array( 'title' => 'Verenigingsgegevens', 'priority' => 30 ) );
	$contact = array(
		'pv_address'  => array( 'Adres', 'textarea', 'sanitize_textarea_field', "Bergerhofweg 2\n5953 NR Reuver" ),
		'pv_phone'    => array( 'Telefoon', 'text', 'sanitize_text_field', '077 - 474 46 78' ),
		'pv_email'    => array( 'E-mail', 'email', 'sanitize_email', 'info@hsvdepaardenvriend.nl' ),
		'pv_facebook' => array( 'Facebook-pagina (URL)', 'url', 'esc_url_raw', '' ),
		'pv_instagram' => array( 'Instagram-pagina (URL)', 'url', 'esc_url_raw', '' ),
		'pv_kvk'      => array( 'KVK-nummer', 'text', 'sanitize_text_field', '' ),
	);
	foreach ( $contact as $id => $f ) {
		$wp_customize->add_setting( $id, array( 'default' => $f[3], 'sanitize_callback' => $f[2] ) );
		$wp_customize->add_control( $id, array( 'label' => $f[0], 'section' => 'pv_contact', 'type' => $f[1] ) );
	}

	$wp_customize->add_setting( 'pv_map_address', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'pv_map_address', array(
		'label'       => 'Adres voor kaart en route (contactpagina)',
		'description' => 'Leeg = het adres hierboven.',
		'section'     => 'pv_contact',
		'type'        => 'text',
	) );

	/* Footer: logo van de bond */
	$wp_customize->add_section( 'pv_footer', array( 'title' => 'Footer', 'priority' => 35 ) );
	$wp_customize->add_setting( 'pv_footer_clublogo', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'pv_footer_clublogo', array(
		'label'       => 'Clublogo in de footer (wit, transparante achtergrond)',
		'description' => 'Leeg = het meegeleverde witte logo.',
		'section'     => 'pv_footer',
		'mime_type'   => 'image',
	) ) );
	$wp_customize->add_setting( 'pv_footer_logo', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, 'pv_footer_logo', array(
		'label'       => 'Bondslogo in de footer',
		'description' => 'Leeg = het meegeleverde KNHS-logo.',
		'section'     => 'pv_footer',
		'mime_type'   => 'image',
	) ) );
	$footer = array(
		'pv_footer_logo_url' => array( 'Link bij het logo', 'url', 'esc_url_raw', 'https://www.knhs.nl/' ),
		'pv_footer_logo_alt' => array( 'Omschrijving (alt-tekst)', 'text', 'sanitize_text_field', 'Aangesloten bij de KNHS' ),
	);
	foreach ( $footer as $id => $f ) {
		$wp_customize->add_setting( $id, array( 'default' => $f[3], 'sanitize_callback' => $f[2] ) );
		$wp_customize->add_control( $id, array( 'label' => $f[0], 'section' => 'pv_footer', 'type' => $f[1] ) );
	}
	$wp_customize->add_setting( 'pv_footer_logo_hide', array( 'default' => false, 'sanitize_callback' => 'wp_validate_boolean' ) );
	$wp_customize->add_control( 'pv_footer_logo_hide', array( 'label' => 'Logo niet tonen', 'section' => 'pv_footer', 'type' => 'checkbox' ) );

	/* Homepage */
	$wp_customize->add_section( 'pv_home', array( 'title' => 'Homepage', 'priority' => 25 ) );
	$wp_customize->add_setting( 'pv_notice', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'pv_notice', array( 'label' => 'Mededelingsbalk bovenaan (leeg = verborgen)', 'section' => 'pv_home', 'type' => 'text' ) );
	$wp_customize->add_setting( 'pv_notice_url', array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
	$wp_customize->add_control( 'pv_notice_url', array( 'label' => 'Link bij mededeling', 'section' => 'pv_home', 'type' => 'url' ) );

	foreach ( array( 'pv_hero_image', 'pv_hero_image_2', 'pv_hero_image_3', 'pv_hero_image_4', 'pv_hero_image_5' ) as $n => $key ) {
		$wp_customize->add_setting( $key, array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $key, array(
			'label'       => 'Kopfoto ' . ( $n + 1 ),
			'description' => 0 === $n ? 'Liggende foto\'s, minimaal 1920 px breed. Met meer dan één foto wisselen ze elkaar af (slider).' : '',
			'section'     => 'pv_home',
			'mime_type'   => 'image',
		) ) );
	}
	$home = array(
		'pv_hero_kicker' => array( 'Regel boven de kop', 'text', 'sanitize_text_field', 'Hippische sportvereniging · Reuver' ),
		'pv_hero_title'  => array( 'Kop', 'text', 'sanitize_text_field', 'Indoorwedstrijden 2026' ),
		'pv_hero_text'   => array( 'Tekst onder de kop', 'textarea', 'sanitize_textarea_field', "Springen en dressuur voor paarden en pony's op onze accommodatie aan de Bergerhofweg." ),
	);
	foreach ( $home as $id => $f ) {
		$wp_customize->add_setting( $id, array( 'default' => $f[3], 'sanitize_callback' => $f[2] ) );
		$wp_customize->add_control( $id, array( 'label' => $f[0], 'section' => 'pv_home', 'type' => $f[1] ) );
	}
	$wp_customize->add_setting( 'pv_signup', array( 'default' => pv_default_signup_html(), 'sanitize_callback' => 'wp_kses_post' ) );
	$wp_customize->add_control( new PV_Editor_Control( $wp_customize, 'pv_signup', array(
		'label'       => 'Blok "Inschrijven"',
		'description' => 'Leeg = blok verborgen.',
		'section'     => 'pv_home',
	) ) );
	$wp_customize->add_setting( 'pv_sponsor_count', array( 'default' => 6, 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control( 'pv_sponsor_count', array(
		'label'       => 'Aantal sponsorlogo\'s in de sponsorbalk',
		'description' => 'Bij elk bezoek een willekeurige selectie; hoofd- en stersponsoren komen vaker voor (gewicht per categorie).',
		'section'     => 'pv_home',
		'type'        => 'number',
		'input_attrs' => array( 'min' => 1, 'max' => 24 ),
	) );
	$wp_customize->add_setting( 'pv_home_sponsors', array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
	$wp_customize->add_control( 'pv_home_sponsors', array(
		'label'       => 'Alleen deze sponsorcategorieën in de balk (optioneel)',
		'description' => 'Slugs, met komma\'s, bijv. hoofdsponsor,stersponsor. Leeg = alle sponsoren.',
		'section'     => 'pv_home',
		'type'        => 'text',
	) );
} );
