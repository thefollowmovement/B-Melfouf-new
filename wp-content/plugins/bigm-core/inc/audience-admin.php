<?php
/**
 * Tableau de bord de l'audience (Réglages Big M → Audience) et widget du tableau de bord de
 * WordPress. Les chiffres viennent de inc/audience.php ; la page est dessinée par
 * assets/js/audience-admin.js à partir des données imprimées dans la page (bigmAudienceAdmin),
 * le détail d'une provenance est demandé à l'API (GET bigm/v1/audience/source).
 *
 * @package BigM\Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Noms des rubriques (types de page).
 *
 * @return array<string, string>
 */
function bigm_audience_rubriques(): array {
	return array(
		'accueil'    => 'Accueil',
		'carte'      => 'La carte',
		'categorie'  => 'Catégories',
		'produit'    => 'Fiches produits',
		'restaurant' => 'Fiches restaurants',
		'article'    => 'Articles',
		'actualites' => 'Actualités',
		'concours'   => 'Jeux concours',
		'page'       => 'Autres pages',
		'erreur'     => 'Pages introuvables',
		'recherche'  => 'Recherche',
		'autre'      => 'Autres',
	);
}

/**
 * Totaux d'une période, pour comparer deux périodes.
 *
 * @param array<string, mixed> $s Chiffres de bigm_audience_stats().
 * @return array<string, int|float>
 */
function bigm_audience_totaux( array $s ): array {
	return array(
		'visiteurs'        => (int) $s['visiteurs'],
		'visites'          => (int) $s['visites'],
		'vues'             => (int) $s['vues'],
		'duree_visite'     => (int) $s['duree_visite'],
		'duree_page'       => (int) $s['duree_page'],
		'pages_par_visite' => (float) $s['pages_par_visite'],
	);
}

/**
 * Toutes les données du tableau de bord d'une période.
 *
 * @param int $jours Nombre de jours jusqu'à aujourd'hui.
 * @return array<string, mixed>
 */
function bigm_audience_tableau( int $jours ): array {
	list( $debut, $fin ) = bigm_audience_periode( $jours );
	$s       = bigm_audience_stats( $debut, $fin );
	$nb      = (int) $s['jours'];
	$p_fin   = wp_date( 'Y-m-d', strtotime( $debut . ' 12:00' ) - DAY_IN_SECONDS );
	$p_debut = wp_date( 'Y-m-d', strtotime( $p_fin . ' 12:00' ) - ( $nb - 1 ) * DAY_IN_SECONDS );
	$prec    = bigm_audience_stats( $p_debut, $p_fin );

	// Un point par jour, jours sans visite compris.
	$par  = array_column( $s['par_jour'], null, 'jour' );
	$dur  = array();
	$jour = array();
	for ( $i = 0; $i < $nb; $i++ ) {
		$j      = wp_date( 'Y-m-d', strtotime( $debut . ' 12:00' ) + $i * DAY_IN_SECONDS );
		$jour[] = array(
			'jour'      => $j,
			'visiteurs' => (int) ( $par[ $j ]['visiteurs'] ?? 0 ),
			'visites'   => (int) ( $par[ $j ]['visites'] ?? 0 ),
			'vues'      => (int) ( $par[ $j ]['vues'] ?? 0 ),
		);
	}
	$heures = array_fill( 0, 24, 0 );
	foreach ( $s['heures'] as $h ) {
		$heures[ (int) $h['heure'] ] = (int) $h['vues'];
	}
	$rub   = bigm_audience_rubriques();
	$restos = array();
	foreach ( bigm_audience_restaurants( $debut, $fin ) as $id => $r ) {
		arsort( $r['sources'] );
		$restos[] = array(
			'id'         => (int) $id,
			'nom'        => html_entity_decode( get_the_title( $id ), ENT_QUOTES ),
			'url'        => (string) get_permalink( $id ),
			'visiteurs'  => (int) $r['visiteurs'],
			'vues'       => max( (int) $r['fiche'], (int) $r['vues'] ),
			'duree'      => (int) $r['duree'],
			'itineraire' => (int) $r['itineraire'],
			'appel'      => (int) $r['appel'],
			'commande'   => (int) $r['commande'],
			'actions'    => (int) $r['actions'],
			'source'     => $r['sources'] ? bigm_audience_nom_source( (string) array_key_first( $r['sources'] ) ) : '',
		);
	}
	$entier = static fn( $v ) => is_numeric( $v ) ? $v + 0 : $v;
	return array(
		'debut'        => $debut,
		'fin'          => $fin,
		'jours'        => $nb,
		'totaux'       => bigm_audience_totaux( $s ),
		'precedent'    => bigm_audience_totaux( $prec ) + array( 'debut' => $p_debut, 'fin' => $p_fin ),
		'par_jour'     => $jour,
		'heures'       => $heures,
		'sources'      => array_map( static fn( $r ) => array( 'source' => $r['source'], 'nom' => bigm_audience_nom_source( (string) $r['source'] ), 'visites' => (int) $r['visites'] ), $s['sources'] ),
		'appareils'    => array_map( static fn( $r ) => array( 'appareil' => (string) $r['appareil'], 'visiteurs' => (int) $r['visiteurs'], 'vues' => (int) $r['vues'] ), $s['appareils'] ),
		'rubriques'    => array_map( static fn( $r ) => array( 'nom' => $rub[ $r['type_page'] ] ?? ucfirst( (string) $r['type_page'] ), 'vues' => (int) $r['vues'] ), $s['types'] ),
		'pages'        => array_map( static fn( $r ) => array_map( $entier, $r ), $s['pages'] ),
		'restaurants'  => $restos,
		'emplacements' => array_map( static fn( $r ) => array( 'nom' => (string) $r['emplacement'], 'affichages' => (int) $r['affichages'], 'clics' => (int) $r['clics'] ), $s['emplacements'] ),
	);
}

/*
 * API : détail d'une provenance pour le panneau de la page (administrateurs).
 */
add_action(
	'rest_api_init',
	static function (): void {
		register_rest_route(
			'bigm/v1',
			'/audience/source',
			array(
				'methods'             => 'GET',
				'permission_callback' => static fn() => current_user_can( 'manage_options' ),
				'args'                => array(
					'source' => array( 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
					'jours'  => array( 'default' => 30, 'sanitize_callback' => 'absint' ),
				),
				'callback'            => static function ( WP_REST_Request $req ) {
					list( $debut, $fin ) = bigm_audience_periode( (int) $req['jours'] );
					$d        = bigm_audience_detail_source( $debut, $fin, (string) $req['source'] );
					$d['nom'] = 'direct' === $d['source'] ? 'Accès direct' : bigm_audience_nom_source( $d['source'] );
					return rest_ensure_response( $d );
				},
			)
		);
	}
);

/**
 * La page Audience : un conteneur, les données et le script qui dessine le tableau de bord.
 */
function bigm_audience_page(): void {
	$jours = isset( $_GET['jours'] ) ? absint( $_GET['jours'] ) : 30; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$jours = in_array( $jours, array( 1, 7, 30, 90, 365 ), true ) ? $jours : 30;
	$t     = bigm_audience_tableau( $jours );
	$fichier = static fn( string $rel ): string => (string) ( is_file( BIGM_CORE_DIR . '/assets/' . $rel ) ? filemtime( BIGM_CORE_DIR . '/assets/' . $rel ) : BIGM_CORE_VERSION );
	wp_enqueue_style( 'bigm-audience-admin', BIGM_CORE_URL . 'assets/css/audience-admin.css', array(), $fichier( 'css/audience-admin.css' ) );
	wp_enqueue_script( 'bigm-audience-admin', BIGM_CORE_URL . 'assets/js/audience-admin.js', array(), $fichier( 'js/audience-admin.js' ), true );
	$config = array(
		'donnees' => $t,
		'source'  => isset( $_GET['source'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['source'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'api'     => rest_url( 'bigm/v1/audience/source' ),
		'nonce'   => wp_create_nonce( 'wp_rest' ),
		'page'    => admin_url( 'admin.php?page=bigm-audience' ),
		'export'  => wp_nonce_url( admin_url( 'admin-post.php?action=bigm_audience_export&jours=' . $jours ), 'bigm_audience_export' ),
		'depuis'  => (string) get_option( 'bigm_audience_depuis', '' ),
		'origine' => (string) get_option( 'bigm_audience_referent_depuis', '' ),
		'reglages' => admin_url( 'admin.php?page=bigm-reglages' ),
		'restos'  => admin_url( 'edit.php?post_type=tfmsl_store&page=tfmsl_analytics' ),
	);
	wp_add_inline_script( 'bigm-audience-admin', 'window.bigmAudienceAdmin = ' . wp_json_encode( $config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	echo '<div class="wrap bigm-aud" id="bigm-aud"><h1 class="screen-reader-text">Audience du site</h1>'
		. '<noscript><p>Activez JavaScript pour afficher le tableau de bord. L’export CSV reste disponible : <a href="' . esc_url( $config['export'] ) . '">Exporter</a>.</p></noscript></div>';
}

/*
 * Widget du tableau de bord de WordPress : l'essentiel de l'audience, en un coup d'œil.
 */
add_action(
	'wp_dashboard_setup',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) || ! bigm_audience_active() ) {
			return;
		}
		wp_add_dashboard_widget( 'bigm_audience_widget', 'Audience du site (Big M)', 'bigm_audience_widget' );
	}
);

/**
 * Contenu du widget : aujourd'hui (comparé à hier), 7 derniers jours en barres, sources et pages.
 */
function bigm_audience_widget(): void {
	$auj  = wp_date( 'Y-m-d' );
	$hier = wp_date( 'Y-m-d', time() - DAY_IN_SECONDS );
	$a    = bigm_audience_stats( $auj, $auj );
	$h    = bigm_audience_stats( $hier, $hier );
	$t    = bigm_audience_tableau( 7 );
	$ecart = static function ( int $maintenant, int $avant ): string {
		if ( ! $avant ) {
			return '';
		}
		$p = (int) round( 100 * ( $maintenant - $avant ) / $avant );
		return '<span class="bigm-audw__ecart ' . ( $p >= 0 ? 'is-hausse' : 'is-baisse' ) . '">' . ( $p >= 0 ? '▲' : '▼' ) . ' ' . abs( $p ) . ' %</span>';
	};
	$max = max( 1, ...array_column( $t['par_jour'], 'visiteurs' ) );
	echo '<div class="bigm-audw">';
	echo '<div class="bigm-audw__chiffres">';
	foreach ( array( array( 'Visiteurs aujourd’hui', (int) $a['visiteurs'], (int) $h['visiteurs'] ), array( 'Pages vues aujourd’hui', (int) $a['vues'], (int) $h['vues'] ) ) as $c ) {
		echo '<div><span>' . esc_html( $c[0] ) . '</span><strong>' . esc_html( bigm_audience_nombre( $c[1] ) ) . '</strong>' . $ecart( $c[1], $c[2] ) . '<small>Hier : ' . esc_html( bigm_audience_nombre( $c[2] ) ) . '</small></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $ecart échappe.
	}
	echo '</div>';
	echo '<p class="bigm-audw__titre">7 derniers jours : ' . esc_html( bigm_audience_nombre( $t['totaux']['visiteurs'] ) ) . ' visiteurs' . $ecart( (int) $t['totaux']['visiteurs'], (int) $t['precedent']['visiteurs'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<ul class="bigm-audw__barres" aria-label="Visiteurs par jour, 7 derniers jours">';
	foreach ( $t['par_jour'] as $j ) {
		$titre = wp_date( 'l j', strtotime( $j['jour'] . ' 12:00' ) ) . ' : ' . bigm_audience_nombre( $j['visiteurs'] ) . ' visiteurs';
		echo '<li title="' . esc_attr( $titre ) . '"><span class="bigm-audw__barre" style="height:' . max( 2, (int) round( 100 * $j['visiteurs'] / $max ) ) . '%"></span><span class="bigm-audw__jour" aria-hidden="true">' . esc_html( mb_substr( wp_date( 'D', strtotime( $j['jour'] . ' 12:00' ) ), 0, 3 ) ) . '</span><span class="screen-reader-text">' . esc_html( $titre ) . '</span></li>';
	}
	echo '</ul><div class="bigm-audw__listes">';
	$liste = static function ( string $titre, array $lignes ): void {
		echo '<div><h3>' . esc_html( $titre ) . '</h3><ol>';
		foreach ( $lignes as $l ) {
			echo '<li><span>' . esc_html( $l[0] ) . '</span><strong>' . esc_html( bigm_audience_nombre( $l[1] ) ) . '</strong></li>';
		}
		echo $lignes ? '' : '<li><span>Pas encore de données</span></li>';
		echo '</ol></div>';
	};
	$liste( 'D’où ils viennent', array_map( static fn( $r ) => array( $r['nom'], $r['visites'] ), array_slice( $t['sources'], 0, 4 ) ) );
	$liste( 'Pages les plus vues', array_map( static fn( $r ) => array( '/' === $r['chemin'] ? 'Accueil' : rtrim( (string) $r['chemin'], '/' ), $r['vues'] ), array_slice( $t['pages'], 0, 4 ) ) );
	echo '</div><p class="bigm-audw__pied"><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=bigm-audience' ) ) . '">Ouvrir le tableau de bord</a> <span>Tous les visiteurs, cookies acceptés ou refusés.</span></p></div>';
	echo '<style>
.bigm-audw__chiffres{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px}
.bigm-audw__chiffres>div{background:#faf8f5;border:1px solid #efe6dc;border-radius:10px;padding:10px 12px;display:grid;gap:2px}
.bigm-audw__chiffres span{color:#6b4a3a;font-size:12px}
.bigm-audw__chiffres strong{font-size:26px;line-height:1.15;color:#2b1406;font-variant-numeric:tabular-nums}
.bigm-audw__chiffres small{color:#6b4a3a}
.bigm-audw__ecart{display:inline-block;margin-left:6px;font-size:11px;font-weight:600;padding:1px 6px;border-radius:99px;vertical-align:middle}
.bigm-audw__ecart.is-hausse{background:#e7f6ec;color:#11692f}.bigm-audw__ecart.is-baisse{background:#fdecea;color:#a3221a}
.bigm-audw__chiffres .bigm-audw__ecart{justify-self:start;margin-left:0}
.bigm-audw__titre{margin:4px 0 6px;font-weight:600;color:#2b1406}
.bigm-audw__barres{display:grid;grid-template-columns:repeat(7,1fr);gap:6px;height:90px;margin:0 0 14px;padding:0;list-style:none;align-items:end}
.bigm-audw__barres li{position:relative;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;margin:0}
.bigm-audw__barre{display:block;width:100%;background:#c8400a;border-radius:5px 5px 2px 2px;min-height:2px}
.bigm-audw__barres li:last-child .bigm-audw__barre{background:#fa5c19}
.bigm-audw__jour{font-size:11px;color:#6b4a3a;margin-top:4px}
.bigm-audw__listes{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.bigm-audw__listes h3{font-size:12px!important;text-transform:uppercase;letter-spacing:.04em;color:#6b4a3a;margin:0 0 6px!important}
.bigm-audw__listes ol{margin:0;padding:0;list-style:none}
.bigm-audw__listes li{display:flex;justify-content:space-between;gap:8px;padding:4px 0;border-bottom:1px solid #f0f0f1;margin:0}
.bigm-audw__listes li span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bigm-audw__pied{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:14px 0 0!important}
.bigm-audw__pied span{color:#6b4a3a;font-size:12px}
.bigm-audw .button-primary{background:#c8400a;border-color:#c8400a}.bigm-audw .button-primary:hover,.bigm-audw .button-primary:focus{background:#a93608;border-color:#a93608}
</style>';
}
