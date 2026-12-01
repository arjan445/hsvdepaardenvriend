<?php
/**
 * Documenten (lesindeling, reglementen, informatie nieuwe leden).
 *
 * Elk document heeft één vaste link, bijv. /documenten/lesindeling/, die altijd naar de
 * nieuwste versie van het bestand gaat. Een nieuwe versie = ander bestand kiezen en opslaan;
 * de vorige versie wordt dan (standaard) uit de mediabibliotheek verwijderd.
 *
 * Toegestaan: PDF, Word en Excel. Word/Excel werkt, maar PDF opent op elke telefoon direct;
 * de beheerder krijgt daarom een tip om in Word "Opslaan als PDF" te gebruiken.
 *
 * Tonen:
 * - [documenten]                     alles, per groep
 * - [documenten groep="reglementen"] één of meer groepen (slug, komma-gescheiden)
 *
 * @package paardenvriend
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Bestandstypen die geüpload mogen worden. */
function pv_doc_types() {
	return array(
		'pdf'  => array( 'PDF', 'application/pdf' ),
		'docx' => array( 'Word', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ),
		'doc'  => array( 'Word', 'application/msword' ),
		'xlsx' => array( 'Excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' ),
		'xls'  => array( 'Excel', 'application/vnd.ms-excel' ),
	);
}

add_action( 'init', function () {
	register_post_type( 'pv_document', array(
		'labels'              => array(
			'name'               => 'Documenten',
			'singular_name'      => 'Document',
			'add_new'            => 'Nieuw document',
			'add_new_item'       => 'Nieuw document toevoegen',
			'edit_item'          => 'Document bewerken',
			'search_items'       => 'Documenten zoeken',
			'not_found'          => 'Geen documenten gevonden',
			'not_found_in_trash' => 'Geen documenten in de prullenbak',
			'all_items'          => 'Alle documenten',
			'menu_name'          => 'Documenten',
		),
		'public'              => false,
		'publicly_queryable'  => true, // Alleen voor de vaste link; die stuurt door naar het bestand.
		'exclude_from_search' => true,
		'show_ui'             => true,
		'show_in_rest'        => false, // Klassiek scherm: titel + bestand kiezen, meer niet.
		'menu_icon'           => 'dashicons-media-document',
		'menu_position'       => 8,
		'supports'            => array( 'title', 'excerpt', 'page-attributes' ),
		'rewrite'             => array( 'slug' => 'documenten', 'with_front' => false ),
		'has_archive'         => false,
	) );

	register_taxonomy( 'pv_documentgroep', 'pv_document', array(
		'labels'            => array(
			'name'          => 'Groepen',
			'singular_name' => 'Groep',
			'add_new_item'  => 'Nieuwe groep toevoegen',
			'edit_item'     => 'Groep bewerken',
			'menu_name'     => 'Groepen',
		),
		'hierarchical'      => true,
		'public'            => false,
		'show_ui'           => true,
		'show_admin_column' => true,
		'rewrite'           => false,
	) );
	register_term_meta( 'pv_documentgroep', 'pv_volgorde', array( 'type' => 'integer', 'single' => true ) );

	/* Eenmalig na een (thema-)update: standaardgroepen en de vaste links activeren. */
	if ( get_option( 'pv_documenten_versie' ) !== '1' ) {
		pv_doc_default_terms();
		flush_rewrite_rules( false );
		update_option( 'pv_documenten_versie', '1' );
	}
}, 20 );

function pv_doc_default_terms() {
	foreach ( array( 'Lessen' => 1, 'Reglementen' => 2, 'Nieuwe leden' => 3 ) as $name => $order ) {
		if ( term_exists( $name, 'pv_documentgroep' ) ) {
			continue;
		}
		$t = wp_insert_term( $name, 'pv_documentgroep' );
		if ( ! is_wp_error( $t ) ) {
			update_term_meta( $t['term_id'], 'pv_volgorde', $order );
		}
	}
}

/* Alleen PDF/Word/Excel als bestand van een document. */
function pv_doc_file( $post ) {
	$id = (int) get_post_meta( get_post( $post )->ID, '_pv_bestand', true );
	return ( $id && get_post( $id ) ) ? $id : 0;
}

/** Gegevens van het huidige bestand: url, ext, label, grootte, bijgewerkt. */
function pv_doc_info( $post ) {
	$post = get_post( $post );
	$file = pv_doc_file( $post );
	if ( ! $file ) {
		return null;
	}
	$path  = get_attached_file( $file );
	$ext   = strtolower( pathinfo( (string) $path, PATHINFO_EXTENSION ) );
	$types = pv_doc_types();
	$stamp = (int) get_post_meta( $post->ID, '_pv_bijgewerkt', true );
	return array(
		'id'         => $file,
		'url'        => wp_get_attachment_url( $file ),
		'ext'        => $ext,
		'label'      => isset( $types[ $ext ] ) ? $types[ $ext ][0] : strtoupper( $ext ),
		'size'       => ( $path && file_exists( $path ) ) ? size_format( filesize( $path ), 0 ) : '',
		'bijgewerkt' => $stamp ? $stamp : get_post_time( 'U', true, $file ),
		'naam'       => wp_basename( (string) $path ),
	);
}

/** Vaste link naar het document. */
function pv_doc_link( $post ) {
	return get_permalink( $post );
}

/* ------------------------------------------------------------------
 * Vaste link: /documenten/<naam>/ stuurt door naar de nieuwste versie
 * ---------------------------------------------------------------- */
add_action( 'template_redirect', function () {
	if ( ! is_singular( 'pv_document' ) ) {
		return;
	}
	$info = pv_doc_info( get_queried_object() );
	if ( ! $info ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		return;
	}
	nocache_headers(); // Nooit een oude versie uit de cache.
	header( 'X-Robots-Tag: noindex', true );
	wp_redirect( $info['url'], 302, 'HSV De Paardenvriend' ); // phpcs:ignore WordPress.Security.SafeRedirect
	exit;
} );

/* Documenten horen niet in de sitemap (core / Rank Math / Yoast). */
add_filter( 'wp_sitemaps_post_types', function ( $types ) {
	unset( $types['pv_document'] );
	return $types;
} );
add_filter( 'rank_math/sitemap/exclude_post_type', function ( $exclude, $type ) {
	return 'pv_document' === $type ? true : $exclude;
}, 10, 2 );
add_filter( 'wpseo_sitemap_exclude_post_type', function ( $exclude, $type ) {
	return 'pv_document' === $type ? true : $exclude;
}, 10, 2 );

/* ------------------------------------------------------------------
 * Beheer
 * ---------------------------------------------------------------- */
add_action( 'admin_enqueue_scripts', function () {
	$s = get_current_screen();
	if ( $s && 'pv_document' === $s->post_type && 'post' === $s->base ) {
		wp_enqueue_media();
	}
} );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'pv_doc_bestand', 'Bestand', 'pv_doc_metabox', 'pv_document', 'normal', 'high' );
	remove_meta_box( 'postexcerpt', 'pv_document', 'normal' );
	add_meta_box( 'postexcerpt', 'Korte toelichting (optioneel)', 'post_excerpt_meta_box', 'pv_document', 'normal', 'default' );
} );

function pv_doc_metabox( $post ) {
	wp_nonce_field( 'pv_document', 'pv_document_nonce' );
	$info  = pv_doc_info( $post );
	$mimes = array_values( wp_list_pluck( pv_doc_types(), 1 ) );
	?>
	<input type="hidden" name="_pv_bestand" id="pv-doc-id" value="<?php echo esc_attr( $info ? $info['id'] : '' ); ?>">
	<div id="pv-doc-current" style="display:flex;align-items:center;gap:12px;padding:12px;border:1px solid #dcdcde;border-radius:4px;background:#f6f7f7;margin-bottom:10px">
		<span class="dashicons dashicons-media-document" style="font-size:32px;width:32px;height:32px;color:#4d6824"></span>
		<div style="flex:1">
			<strong id="pv-doc-name"><?php echo $info ? esc_html( $info['naam'] ) : 'Nog geen bestand gekozen'; ?></strong><br>
			<span id="pv-doc-meta" class="description">
				<?php
				if ( $info ) {
					echo esc_html( $info['label'] . ' · ' . $info['size'] . ' · bijgewerkt ' . wp_date( 'j F Y', $info['bijgewerkt'] ) );
				}
				?>
			</span>
		</div>
		<button type="button" class="button button-primary" id="pv-doc-pick"><?php echo $info ? 'Nieuwe versie kiezen' : 'Bestand kiezen'; ?></button>
	</div>

	<p id="pv-doc-tip" class="notice notice-warning inline" style="padding:8px 12px;margin:0 0 10px;<?php echo ( $info && 'pdf' !== $info['ext'] ) ? '' : 'display:none'; ?>">
		<strong>Tip:</strong> dit is een Word- of Excel-bestand. Dat werkt, maar op veel telefoons opent het niet goed en de opmaak kan verschuiven.
		Sla het daarom liever op als PDF: in Word <em>Bestand → Opslaan als → PDF</em> (of <em>Bestand → Exporteren → PDF</em>) en kies dat bestand hier.
	</p>

	<?php if ( $info ) : ?>
		<p style="margin:0 0 8px"><label><input type="checkbox" name="pv_doc_oude_weg" value="1" checked> Bij een nieuwe versie de vorige versie uit de mediabibliotheek verwijderen</label></p>
	<?php endif; ?>

	<p class="description" style="margin:0">
		Vaste link (blijft altijd hetzelfde, ook bij een nieuwe versie):
		<?php if ( 'publish' === $post->post_status ) : ?>
			<code><?php echo esc_html( pv_doc_link( $post ) ); ?></code>
			<button type="button" class="button button-small" onclick="navigator.clipboard.writeText('<?php echo esc_js( pv_doc_link( $post ) ); ?>');this.textContent='Gekopieerd';">Kopiëren</button>
		<?php else : ?>
			<em>beschikbaar na publiceren</em>
		<?php endif; ?>
	</p>

	<script>
	(function () {
		var frame, btn = document.getElementById('pv-doc-pick');
		btn.addEventListener('click', function (e) {
			e.preventDefault();
			if (!frame) {
				frame = wp.media({
					title: 'Kies het document (PDF, Word of Excel)',
					button: { text: 'Dit bestand gebruiken' },
					library: { type: <?php echo wp_json_encode( $mimes ); ?> },
					multiple: false
				});
				frame.on('open', function () {
					// Nieuwe uploads aan dit document koppelen.
					if (frame.uploader && frame.uploader.uploader) {
						frame.uploader.uploader.param('post_id', <?php echo (int) $post->ID; ?>);
					}
				});
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					var ext = (a.filename || '').split('.').pop().toLowerCase();
					document.getElementById('pv-doc-id').value = a.id;
					document.getElementById('pv-doc-name').textContent = a.filename;
					document.getElementById('pv-doc-meta').textContent = (a.filesizeHumanReadable || '') + ' · wordt opgeslagen bij "Bijwerken"';
					document.getElementById('pv-doc-tip').style.display = ext === 'pdf' ? 'none' : '';
					btn.textContent = 'Ander bestand kiezen';
					var t = document.getElementById('title');
					if (t && !t.value) { t.value = (a.title || '').replace(/[-_]+/g, ' '); t.dispatchEvent(new Event('input')); }
				});
			}
			frame.open();
		});
	})();
	</script>
	<?php
}

add_action( 'save_post_pv_document', function ( $post_id ) {
	if ( ! isset( $_POST['pv_document_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['pv_document_nonce'] ), 'pv_document' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	$new = isset( $_POST['_pv_bestand'] ) ? absint( $_POST['_pv_bestand'] ) : 0;
	$old = (int) get_post_meta( $post_id, '_pv_bestand', true );
	if ( ! $new || $new === $old ) {
		return;
	}
	$path = get_attached_file( $new );
	$ext  = strtolower( pathinfo( (string) $path, PATHINFO_EXTENSION ) );
	if ( ! isset( pv_doc_types()[ $ext ] ) ) {
		return; // Geen PDF/Word/Excel: niet opslaan.
	}
	update_post_meta( $post_id, '_pv_bestand', $new );
	update_post_meta( $post_id, '_pv_bijgewerkt', time() );
	if ( ! wp_get_post_parent_id( $new ) ) {
		wp_update_post( array( 'ID' => $new, 'post_parent' => $post_id ) );
	}

	/* Vorige versie opruimen, maar alleen als die nergens anders als document gebruikt wordt. */
	if ( $old && ! empty( $_POST['pv_doc_oude_weg'] ) ) {
		$elsewhere = get_posts( array(
			'post_type'   => 'pv_document',
			'post_status' => 'any',
			'meta_key'    => '_pv_bestand',
			'meta_value'  => $old,
			'exclude'     => array( $post_id ),
			'fields'      => 'ids',
			'numberposts' => 1,
		) );
		if ( ! $elsewhere ) {
			wp_delete_attachment( $old, true );
		}
	}
} );

/* Kolommen in het overzicht */
add_filter( 'manage_pv_document_posts_columns', function ( $cols ) {
	unset( $cols['date'] );
	return array_slice( $cols, 0, 2, true ) + array(
		'pv_bestand'    => 'Bestand',
		'pv_bijgewerkt' => 'Bijgewerkt',
		'pv_link'       => 'Vaste link',
	) + array_slice( $cols, 2, null, true );
} );
add_action( 'manage_pv_document_posts_custom_column', function ( $col, $post_id ) {
	$info = pv_doc_info( $post_id );
	if ( 'pv_bestand' === $col ) {
		if ( ! $info ) {
			echo '<span style="color:#b32d2e">Geen bestand</span>';
		} else {
			printf( '<a href="%s" target="_blank">%s</a> <span class="description">(%s, %s)</span>', esc_url( $info['url'] ), esc_html( $info['naam'] ), esc_html( $info['label'] ), esc_html( $info['size'] ) );
			if ( 'pdf' !== $info['ext'] ) {
				echo '<br><span style="color:#996800">Tip: liever als PDF</span>';
			}
		}
	} elseif ( 'pv_bijgewerkt' === $col && $info ) {
		echo esc_html( wp_date( 'j M Y', $info['bijgewerkt'] ) );
	} elseif ( 'pv_link' === $col && 'publish' === get_post_status( $post_id ) ) {
		printf( '<code style="font-size:11px">%s</code>', esc_html( wp_make_link_relative( pv_doc_link( $post_id ) ) ) );
	}
}, 10, 2 );

/* Groepen: volgorde instellen */
add_action( 'pv_documentgroep_add_form_fields', function () {
	echo '<div class="form-field"><label for="pv_volgorde">Volgorde</label><input type="number" id="pv_volgorde" name="pv_volgorde" value="10" min="0"><p>Volgorde op de pagina (laag = bovenaan).</p></div>';
} );
add_action( 'pv_documentgroep_edit_form_fields', function ( $term ) {
	printf( '<tr class="form-field"><th><label for="pv_volgorde">Volgorde</label></th><td><input type="number" id="pv_volgorde" name="pv_volgorde" value="%d" min="0"><p class="description">Volgorde op de pagina (laag = bovenaan).</p></td></tr>', (int) get_term_meta( $term->term_id, 'pv_volgorde', true ) );
} );
foreach ( array( 'created_pv_documentgroep', 'edited_pv_documentgroep' ) as $pv_hook ) {
	add_action( $pv_hook, function ( $term_id ) {
		if ( isset( $_POST['pv_volgorde'] ) && current_user_can( 'manage_categories' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			update_term_meta( $term_id, 'pv_volgorde', absint( $_POST['pv_volgorde'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	} );
}

/* ------------------------------------------------------------------
 * Weergave: [documenten]
 * ---------------------------------------------------------------- */
function pv_documenten_html( $atts = array() ) {
	$a     = shortcode_atts( array( 'groep' => '' ), $atts, 'documenten' );
	$want  = array_filter( array_map( 'sanitize_title', explode( ',', (string) $a['groep'] ) ) );
	$terms = get_terms( array( 'taxonomy' => 'pv_documentgroep', 'hide_empty' => true ) );
	$terms = is_wp_error( $terms ) ? array() : $terms;
	if ( $want ) {
		$terms = array_values( array_filter( $terms, function ( $t ) use ( $want ) {
			return in_array( $t->slug, $want, true );
		} ) );
	}
	usort( $terms, function ( $x, $y ) {
		return (int) get_term_meta( $x->term_id, 'pv_volgorde', true ) <=> (int) get_term_meta( $y->term_id, 'pv_volgorde', true );
	} );

	$base   = array(
		'post_type'      => 'pv_document',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'no_found_rows'  => true,
	);
	$groups = array();
	$seen   = array();
	foreach ( $terms as $t ) {
		$docs = get_posts( $base + array( 'tax_query' => array( array( 'taxonomy' => 'pv_documentgroep', 'terms' => $t->term_id ) ) ) );
		$docs = array_values( array_filter( $docs, function ( $d ) use ( &$seen ) {
			$ok              = ! isset( $seen[ $d->ID ] );
			$seen[ $d->ID ] = true;
			return $ok;
		} ) );
		if ( $docs ) {
			$groups[] = array( $t->name, $docs );
		}
	}
	if ( ! $want ) {
		$loose = get_posts( $base + array( 'tax_query' => array( array( 'taxonomy' => 'pv_documentgroep', 'operator' => 'NOT EXISTS' ) ) ) );
		if ( $loose ) {
			$groups[] = array( $groups ? 'Overig' : '', $loose );
		}
	}
	if ( ! $groups ) {
		return current_user_can( 'edit_posts' ) ? '<p class="text-muted">Nog geen documenten. Voeg ze toe onder Documenten in het beheer.</p>' : '';
	}

	ob_start();
	echo '<div class="pv-docs">';
	foreach ( $groups as $g ) {
		echo '<section class="pv-docs-group">';
		if ( $g[0] && count( $groups ) > 1 ) {
			printf( '<h2 class="pv-docs-head">%s</h2>', esc_html( $g[0] ) );
		}
		echo '<ul class="pv-docs-list">';
		foreach ( $g[1] as $d ) {
			$info = pv_doc_info( $d );
			if ( ! $info ) {
				continue;
			}
			printf(
				'<li><a class="pv-doc" href="%1$s" target="_blank" rel="noopener"><span class="pv-doc-icon is-%2$s" aria-hidden="true">%3$s</span><span class="pv-doc-body"><span class="pv-doc-title">%4$s</span>%5$s<span class="pv-doc-meta">%6$s</span></span><span class="pv-doc-go" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11"/><path d="m7 10 5 5 5-5"/><path d="M5 20h14"/></svg></span></a></li>',
				esc_url( pv_doc_link( $d ) ),
				esc_attr( in_array( $info['ext'], array( 'doc', 'docx' ), true ) ? 'word' : ( in_array( $info['ext'], array( 'xls', 'xlsx' ), true ) ? 'excel' : 'pdf' ) ),
				esc_html( strtoupper( 'docx' === $info['ext'] ? 'doc' : ( 'xlsx' === $info['ext'] ? 'xls' : $info['ext'] ) ) ),
				esc_html( get_the_title( $d ) ),
				has_excerpt( $d ) ? '<span class="pv-doc-desc">' . esc_html( get_the_excerpt( $d ) ) . '</span>' : '',
				esc_html( $info['label'] . ( $info['size'] ? ' · ' . $info['size'] : '' ) . ' · bijgewerkt ' . wp_date( 'j F Y', $info['bijgewerkt'] ) )
			);
		}
		echo '</ul></section>';
	}
	echo '</div>';
	return ob_get_clean();
}
add_shortcode( 'documenten', 'pv_documenten_html' );
