<?php
/**
 * Mesure d'audience du site, sans cookie et sans consentement (exemption de la CNIL) : tous les
 * visiteurs sont comptés, qu'ils acceptent ou refusent les cookies.
 *
 * Conditions de l'exemption (CNIL, délibération 2020-091, mesure d'audience « strictement
 * nécessaire ») tenues ici :
 * - mesure faite par le site lui-même, aucune donnée envoyée à un tiers ;
 * - aucun cookie, rien d'écrit dans le navigateur (sauf le choix de s'opposer à la mesure) ;
 * - adresse IP jamais gardée : un visiteur n'est reconnu que le jour même, par une empreinte
 *   (adresse IP + navigateur + sel du jour) dont le sel est effacé le lendemain ; aucun
 *   suivi d'un jour à l'autre ni d'un site à l'autre ;
 * - données servant seulement à compter (pages vues, visites, durée, appareil, provenance,
 *   affichages et clics des emplacements partenaires), gardées 13 mois ;
 * - opposition possible ([bigm_audience_opposition]).
 *
 * Les pages sont en cache : le comptage se fait depuis le navigateur (assets/js/audience.js,
 * navigator.sendBeacon) vers POST bigm/v1/audience, jamais en cache.
 *
 * @package BigM\Core
 */

defined( 'ABSPATH' ) || exit;

const BIGM_AUDIENCE_VERSION = '2';
// 13 mois (CNIL) : 395 jours.
const BIGM_AUDIENCE_JOURS = 395;

/**
 * Tables : une ligne par page vue ; affichages et clics des emplacements, par jour.
 *
 * @return array{vues: string, pub: string}
 */
function bigm_audience_tables(): array {
	global $wpdb;
	return array(
		'vues' => $wpdb->prefix . 'bigm_audience',
		'pub'  => $wpdb->prefix . 'bigm_audience_pub',
	);
}

/**
 * Crée ou met à jour les tables.
 */
function bigm_audience_installer(): void {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t       = bigm_audience_tables();
	$charset = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE {$t['vues']} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			jour date NOT NULL,
			heure tinyint(3) unsigned NOT NULL DEFAULT 0,
			chemin varchar(191) NOT NULL DEFAULT '',
			type_page varchar(20) NOT NULL DEFAULT '',
			objet bigint(20) unsigned NOT NULL DEFAULT 0,
			appareil varchar(12) NOT NULL DEFAULT '',
			source varchar(60) NOT NULL DEFAULT '',
			referent varchar(191) NOT NULL DEFAULT '',
			entree tinyint(1) unsigned NOT NULL DEFAULT 0,
			visiteur char(16) NOT NULL DEFAULT '',
			vue char(16) NOT NULL DEFAULT '',
			duree smallint(5) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY jour (jour),
			KEY vue (vue),
			KEY jour_chemin (jour,chemin)
		) $charset;"
	);
	dbDelta(
		"CREATE TABLE {$t['pub']} (
			jour date NOT NULL,
			emplacement varchar(120) NOT NULL DEFAULT '',
			affichages int(10) unsigned NOT NULL DEFAULT 0,
			clics int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (jour,emplacement)
		) $charset;"
	);
	update_option( 'bigm_audience_version', BIGM_AUDIENCE_VERSION, false );
	// Pages d'origine des visites (colonne referent, version 2 des tables) : enregistrées depuis ce jour.
	add_option( 'bigm_audience_referent_depuis', wp_date( 'Y-m-d' ), '', false );
}

add_action(
	'init',
	static function (): void {
		if ( get_option( 'bigm_audience_version' ) !== BIGM_AUDIENCE_VERSION ) {
			bigm_audience_installer();
		}
		if ( ! wp_next_scheduled( 'bigm_audience_menage' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'bigm_audience_menage' );
		}
	},
	6
);

/**
 * Ménage quotidien : rien de plus vieux que 13 mois.
 */
function bigm_audience_menage(): void {
	global $wpdb;
	$t      = bigm_audience_tables();
	$limite = wp_date( 'Y-m-d', time() - BIGM_AUDIENCE_JOURS * DAY_IN_SECONDS );
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$t['vues']} WHERE jour < %s", $limite ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$t['pub']} WHERE jour < %s", $limite ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}
add_action( 'bigm_audience_menage', 'bigm_audience_menage' );

/**
 * Le comptage est-il actif ? Réglage Big M « audience » (coché par défaut).
 */
function bigm_audience_active(): bool {
	return '0' !== (string) bigm_reglage( 'audience' );
}

/**
 * Robots, outils d'analyse de page et aperçus des réseaux : jamais comptés.
 *
 * @param string $ua Navigateur.
 */
function bigm_audience_robot( string $ua ): bool {
	return '' === $ua || (bool) preg_match( '/bot|crawl|spider|slurp|lighthouse|pagespeed|headless|preview|facebookexternalhit|whatsapp|curl|wget|python|httpclient|java\/|go-http|monitor|uptime/i', $ua );
}

/**
 * Sel du jour (heure du site). Le sel de la veille est effacé : l'empreinte d'un visiteur ne
 * permet pas de le reconnaître d'un jour à l'autre.
 *
 * @param string $jour AAAA-MM-JJ.
 */
function bigm_audience_sel( string $jour ): string {
	$sel = get_option( 'bigm_audience_sel' );
	if ( ! is_array( $sel ) || ( $sel['jour'] ?? '' ) !== $jour || empty( $sel['sel'] ) ) {
		$sel = array( 'jour' => $jour, 'sel' => wp_generate_password( 40, true, true ) );
		update_option( 'bigm_audience_sel', $sel, true );
	}
	return (string) $sel['sel'];
}

/**
 * Empreinte du visiteur pour la journée (jamais l'adresse IP elle-même).
 *
 * @param string $jour AAAA-MM-JJ.
 * @param string $ip   Adresse IP.
 * @param string $ua   Navigateur.
 */
function bigm_audience_visiteur( string $jour, string $ip, string $ua ): string {
	return substr( hash( 'sha256', bigm_audience_sel( $jour ) . '|' . $ip . '|' . $ua ), 0, 16 );
}

/**
 * Provenance d'une visite : moteur de recherche, réseau social, plateforme de livraison, autre
 * site (son domaine), ou « direct ». Un paramètre utm_source l'emporte.
 *
 * @param string $referent Page d'où vient le visiteur.
 * @param string $utm      utm_source de l'adresse.
 */
function bigm_audience_source( string $referent, string $utm = '' ): string {
	$utm = strtolower( preg_replace( '/[^A-Za-z0-9._-]/', '', $utm ) );
	if ( '' !== $utm ) {
		return bigm_audience_source_canonique( substr( $utm, 0, 60 ) );
	}
	$hote = strtolower( (string) wp_parse_url( $referent, PHP_URL_HOST ) );
	if ( '' === $hote ) {
		return 'direct';
	}
	$hote    = preg_replace( '/^(www|m|l|lm|mobile)\./', '', $hote );
	$connues = array(
		'google'    => '/(^|\.)google\.[a-z.]+$|googleusercontent|android-app/',
		'bing'      => '/(^|\.)bing\.com$/',
		'yahoo'     => '/(^|\.)yahoo\./',
		'duckduckgo' => '/duckduckgo\.com$/',
		'ecosia'    => '/ecosia\.org$/',
		'qwant'     => '/qwant\.com$/',
		'instagram' => '/instagram\.com$/',
		'facebook'  => '/(facebook\.com|fb\.com|fb\.me)$/',
		'tiktok'    => '/tiktok\.com$/',
		'snapchat'  => '/snapchat\.com$/',
		'youtube'   => '/(youtube\.com|youtu\.be)$/',
		'x'         => '/(^|\.)(x\.com|twitter\.com|t\.co)$/',
		'linkedin'  => '/(linkedin\.com|lnkd\.in)$/',
		'ubereats'  => '/ubereats\.com$/',
		'deliveroo' => '/deliveroo\./',
		'chatgpt'   => '/(chatgpt\.com|openai\.com)$/',
	);
	foreach ( $connues as $nom => $motif ) {
		if ( preg_match( $motif, $hote ) ) {
			return $nom;
		}
	}
	return substr( $hote, 0, 60 );
}

/**
 * Noms courts des liens de campagne (utm_source=fb, ig… des publicités Meta) ramenés au réseau.
 *
 * @param string $source Source enregistrée.
 */
function bigm_audience_source_canonique( string $source ): string {
	$alias = (array) apply_filters(
		'bigm_audience_alias_sources',
		array( 'fb' => 'facebook', 'meta' => 'facebook', 'facebook.com' => 'facebook', 'ig' => 'instagram', 'insta' => 'instagram', 'instagram.com' => 'instagram', 'tt' => 'tiktok', 'tiktok.com' => 'tiktok', 'sc' => 'snapchat', 'snap' => 'snapchat', 'yt' => 'youtube', 'chatgpt.com' => 'chatgpt', 'openai' => 'chatgpt' )
	);
	return (string) ( $alias[ $source ] ?? $source );
}

/**
 * Toutes les valeurs enregistrées qui reviennent à une même source (« facebook » : facebook, fb…).
 *
 * @param string $source Source.
 * @return string[]
 */
function bigm_audience_alias_de( string $source ): array {
	$source = bigm_audience_source_canonique( $source );
	$liste  = array( $source );
	foreach ( array( 'fb', 'meta', 'facebook.com', 'ig', 'insta', 'instagram.com', 'tt', 'tiktok.com', 'sc', 'snap', 'yt', 'chatgpt.com', 'openai' ) as $a ) {
		if ( bigm_audience_source_canonique( $a ) === $source ) {
			$liste[] = $a;
		}
	}
	return array_values( array_unique( $liste ) );
}

/**
 * Page d'origine d'une visite venue d'un autre site, sans paramètres (« jeuxvideo.com/forums/… ») :
 * domaine et chemin, 191 caractères au plus. Rien pour les moteurs de recherche (leur adresse ne
 * dit que le moteur) ni pour le site lui-même.
 *
 * @param string $referent Adresse de la page d'avant.
 */
function bigm_audience_referent( string $referent ): string {
	$hote = strtolower( (string) wp_parse_url( $referent, PHP_URL_HOST ) );
	if ( '' === $hote || $hote === strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
		return '';
	}
	$chemin = rtrim( (string) wp_parse_url( $referent, PHP_URL_PATH ), '/' );
	$chemin = preg_replace( '#[^A-Za-z0-9/%._~-]#', '', $chemin );
	return mb_substr( preg_replace( '/^www\./', '', $hote ) . $chemin, 0, 191 );
}

/**
 * Chemin propre d'une page : sans paramètres ni domaine, 191 caractères au plus.
 *
 * @param string $chemin Chemin envoyé.
 */
function bigm_audience_chemin( string $chemin ): string {
	$chemin = (string) wp_parse_url( $chemin, PHP_URL_PATH );
	$chemin = '/' . ltrim( preg_replace( '#[^A-Za-z0-9/%._~-]#', '', $chemin ), '/' );
	return substr( $chemin, 0, 191 );
}

/**
 * Enregistre ce que le navigateur envoie : vue, fin de vue (durée), affichages et clics des
 * emplacements.
 *
 * @param array<string, mixed> $d    Données envoyées.
 * @param string               $ip   Adresse IP (jamais gardée).
 * @param string               $ua   Navigateur.
 * @param int|null             $maintenant Horodatage (essais).
 * @return bool Enregistré.
 */
function bigm_audience_enregistrer( array $d, string $ip, string $ua, ?int $maintenant = null ): bool {
	global $wpdb;
	if ( ! bigm_audience_active() || bigm_audience_robot( $ua ) ) {
		return false;
	}
	$maintenant = $maintenant ?? time();
	$t          = bigm_audience_tables();
	$jour       = wp_date( 'Y-m-d', $maintenant );
	$type       = (string) ( $d['t'] ?? '' );
	$vue        = preg_replace( '/[^a-f0-9]/', '', strtolower( (string) ( $d['v'] ?? '' ) ) );

	if ( 'vue' === $type ) {
		if ( 16 !== strlen( $vue ) ) {
			return false;
		}
		$largeur = (int) ( $d['l'] ?? 0 );
		$externe = '' !== (string) ( $d['r'] ?? '' ) && strtolower( (string) wp_parse_url( (string) $d['r'], PHP_URL_HOST ) ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$entree  = $externe || '' === (string) ( $d['r'] ?? '' ) || '' !== (string) ( $d['u'] ?? '' );
		return (bool) $wpdb->insert(
			$t['vues'],
			array(
				'jour'      => $jour,
				'heure'     => (int) wp_date( 'G', $maintenant ),
				'chemin'    => bigm_audience_chemin( (string) ( $d['p'] ?? '/' ) ),
				'type_page' => substr( sanitize_key( (string) ( $d['ty'] ?? '' ) ), 0, 20 ),
				'objet'     => absint( $d['o'] ?? 0 ),
				'appareil'  => $largeur > 0 && $largeur <= 760 ? 'mobile' : ( $largeur > 0 && $largeur <= 1024 ? 'tablette' : 'ordinateur' ),
				'source'    => $entree ? bigm_audience_source( $externe ? (string) $d['r'] : '', (string) ( $d['u'] ?? '' ) ) : '',
				'referent'  => $entree && $externe ? bigm_audience_referent( (string) $d['r'] ) : '',
				'entree'    => $entree ? 1 : 0,
				'visiteur'  => bigm_audience_visiteur( $jour, $ip, $ua ),
				'vue'       => $vue,
				'duree'     => 0,
			),
			array( '%s', '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%d' )
		);
	}

	if ( 'fin' === $type ) {
		$secondes = min( 1800, max( 0, (int) ( $d['s'] ?? 0 ) ) );
		if ( 16 !== strlen( $vue ) || ! $secondes ) {
			return false;
		}
		// Toujours la plus longue durée envoyée (la page peut l'envoyer plusieurs fois).
		return false !== $wpdb->query( $wpdb->prepare( "UPDATE {$t['vues']} SET duree = GREATEST(duree, %d) WHERE vue = %s AND jour >= %s", $secondes, $vue, wp_date( 'Y-m-d', $maintenant - DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	if ( 'affichage' === $type || 'clic' === $type ) {
		$e = array_slice( array_filter( array_map( 'bigm_audience_emplacement', (array) ( $d['e'] ?? array() ) ) ), 0, 20 );
		if ( ! $e ) {
			return false;
		}
		$col = 'clic' === $type ? 'clics' : 'affichages';
		foreach ( array_unique( $e ) as $nom ) {
			$wpdb->query( $wpdb->prepare( "INSERT INTO {$t['pub']} (jour, emplacement, $col) VALUES (%s, %s, 1) ON DUPLICATE KEY UPDATE $col = $col + 1", $jour, $nom ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		return true;
	}
	return false;
}

/**
 * Nom d'emplacement propre (« Slider Accueil · Deliveroo »).
 *
 * @param mixed $nom Nom envoyé.
 */
function bigm_audience_emplacement( $nom ): string {
	return mb_substr( trim( sanitize_text_field( (string) $nom ) ), 0, 120 );
}

/*
 * API : POST bigm/v1/audience (public, envoyé par navigator.sendBeacon, corps JSON en
 * text/plain) ; GET bigm/v1/audience/stats?jours=30 (administrateurs).
 */
add_action(
	'rest_api_init',
	static function (): void {
		register_rest_route(
			'bigm/v1',
			'/audience',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => static function ( WP_REST_Request $req ) {
					$d = json_decode( (string) $req->get_body(), true );
					if ( is_array( $d ) && strlen( (string) $req->get_body() ) < 4000 ) {
						bigm_audience_enregistrer( $d, (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ), (string) ( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
					}
					$rep = new WP_REST_Response( null, 204 );
					$rep->header( 'Cache-Control', 'no-store' );
					return $rep;
				},
			)
		);
		register_rest_route(
			'bigm/v1',
			'/audience/stats',
			array(
				'methods'             => 'GET',
				'permission_callback' => static fn() => current_user_can( 'manage_options' ),
				'args'                => array(
					'jours' => array( 'default' => 30, 'sanitize_callback' => 'absint' ),
					'debut' => array( 'default' => '' ),
					'fin'   => array( 'default' => '' ),
					'source' => array( 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ),
				),
				'callback'            => static function ( WP_REST_Request $req ) {
					list( $debut, $fin ) = bigm_audience_periode( (int) $req['jours'], (string) $req['debut'], (string) $req['fin'] );
					$s = bigm_audience_stats( $debut, $fin );
					if ( '' !== (string) $req['source'] ) {
						$s['detail_source'] = bigm_audience_detail_source( $debut, $fin, (string) $req['source'] );
					}
					return rest_ensure_response( $s );
				},
			)
		);
	}
);

/**
 * Période demandée : du … au … inclus (heure du site).
 *
 * @param int    $jours Nombre de jours jusqu'à aujourd'hui.
 * @param string $debut AAAA-MM-JJ (facultatif).
 * @param string $fin   AAAA-MM-JJ (facultatif).
 * @return array{0: string, 1: string}
 */
function bigm_audience_periode( int $jours, string $debut = '', string $fin = '' ): array {
	$ok = static fn( string $d ): bool => (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d );
	if ( $ok( $debut ) && $ok( $fin ) && $debut <= $fin ) {
		return array( $debut, $fin );
	}
	$jours = max( 1, min( BIGM_AUDIENCE_JOURS, $jours ?: 30 ) );
	return array( wp_date( 'Y-m-d', time() - ( $jours - 1 ) * DAY_IN_SECONDS ), wp_date( 'Y-m-d' ) );
}

/**
 * Chiffres d'une période.
 *
 * @param string $debut AAAA-MM-JJ.
 * @param string $fin   AAAA-MM-JJ.
 * @return array<string, mixed>
 */
function bigm_audience_stats( string $debut, string $fin ): array {
	global $wpdb;
	$t = bigm_audience_tables();
	$w = $wpdb->prepare( 'jour BETWEEN %s AND %s', $debut, $fin );
	// phpcs:disable WordPress.DB.PreparedSQL
	$total = $wpdb->get_row( "SELECT COUNT(*) AS vues, SUM(entree) AS visites, SUM(duree) AS duree, SUM(duree > 0) AS mesurees FROM {$t['vues']} WHERE $w", ARRAY_A );
	$jours = $wpdb->get_results( "SELECT jour, COUNT(*) AS vues, SUM(entree) AS visites, COUNT(DISTINCT visiteur) AS visiteurs FROM {$t['vues']} WHERE $w GROUP BY jour ORDER BY jour", ARRAY_A );
	$pages = $wpdb->get_results( "SELECT chemin, MAX(type_page) AS type_page, COUNT(*) AS vues, COUNT(DISTINCT CONCAT(jour, visiteur)) AS visiteurs, ROUND(AVG(NULLIF(duree, 0))) AS duree FROM {$t['vues']} WHERE $w GROUP BY chemin ORDER BY vues DESC LIMIT 50", ARRAY_A );
	$types = $wpdb->get_results( "SELECT type_page, COUNT(*) AS vues FROM {$t['vues']} WHERE $w GROUP BY type_page ORDER BY vues DESC", ARRAY_A );
	$app   = $wpdb->get_results( "SELECT appareil, COUNT(DISTINCT CONCAT(jour, visiteur)) AS visiteurs, COUNT(*) AS vues FROM {$t['vues']} WHERE $w GROUP BY appareil ORDER BY visiteurs DESC", ARRAY_A );
	$src   = array();
	foreach ( $wpdb->get_results( "SELECT source, COUNT(*) AS visites FROM {$t['vues']} WHERE $w AND entree = 1 GROUP BY source", ARRAY_A ) as $r ) {
		$nom         = bigm_audience_source_canonique( (string) $r['source'] );
		$src[ $nom ] = ( $src[ $nom ] ?? 0 ) + (int) $r['visites'];
	}
	arsort( $src );
	$src = array_map( static fn( $nom, $n ) => array( 'source' => (string) $nom, 'visites' => $n ), array_keys( array_slice( $src, 0, 40, true ) ), array_slice( $src, 0, 40, true ) );
	$heure = $wpdb->get_results( "SELECT heure, COUNT(*) AS vues FROM {$t['vues']} WHERE $w GROUP BY heure ORDER BY heure", ARRAY_A );
	$pub   = $wpdb->get_results( "SELECT emplacement, SUM(affichages) AS affichages, SUM(clics) AS clics FROM {$t['pub']} WHERE $w GROUP BY emplacement ORDER BY affichages DESC", ARRAY_A );
	// phpcs:enable

	$n         = static fn( $v ): int => (int) $v;
	$visiteurs = array_sum( array_map( $n, array_column( $jours, 'visiteurs' ) ) );
	$visites   = $n( $total['visites'] ?? 0 );
	$vues      = $n( $total['vues'] ?? 0 );
	$nb_jours  = max( 1, (int) round( ( strtotime( $fin ) - strtotime( $debut ) ) / DAY_IN_SECONDS ) + 1 );
	return array(
		'debut'            => $debut,
		'fin'              => $fin,
		'jours'            => $nb_jours,
		'vues'             => $vues,
		'visites'          => $visites,
		// Visiteurs différents chaque jour, additionnés sur la période (un visiteur n'est pas
		// reconnu d'un jour à l'autre : c'est la condition de l'exemption de consentement).
		'visiteurs'        => $visiteurs,
		'visiteurs_jour'   => (int) round( $visiteurs / $nb_jours ),
		'pages_par_visite' => $visites ? round( $vues / $visites, 2 ) : 0,
		'duree_page'       => $n( $total['mesurees'] ?? 0 ) ? (int) round( $n( $total['duree'] ) / $n( $total['mesurees'] ) ) : 0,
		'duree_visite'     => $visites ? (int) round( $n( $total['duree'] ?? 0 ) / $visites ) : 0,
		'par_jour'         => array_map( static fn( $r ) => array_map( static fn( $v ) => is_numeric( $v ) ? (int) $v : $v, $r ), $jours ),
		'pages'            => $pages,
		'types'            => $types,
		'appareils'        => $app,
		'sources'          => $src,
		'heures'           => $heure,
		'emplacements'     => $pub,
	);
}

/**
 * Détail d'une provenance : pages d'arrivée sur le site (première page de la visite) et pages
 * d'origine sur l'autre site (enregistrées depuis bigm-core 0.17.2).
 *
 * @param string $debut  AAAA-MM-JJ.
 * @param string $fin    AAAA-MM-JJ.
 * @param string $source Source (« jeuxvideo.com », « google », « direct »…).
 * @return array{source: string, visites: int, arrivees: array<int, array<string, mixed>>, origines: array<int, array<string, mixed>>}
 */
function bigm_audience_detail_source( string $debut, string $fin, string $source ): array {
	global $wpdb;
	$t      = bigm_audience_tables();
	$alias  = bigm_audience_alias_de( $source );
	$in     = implode( ',', array_fill( 0, count( $alias ), '%s' ) );
	$w      = $wpdb->prepare( "jour BETWEEN %s AND %s AND entree = 1 AND source IN ($in)", array_merge( array( $debut, $fin ), $alias ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders
	// phpcs:disable WordPress.DB.PreparedSQL
	$arr    = $wpdb->get_results( "SELECT chemin, MAX(type_page) AS type_page, COUNT(*) AS visites, ROUND(AVG(NULLIF(duree, 0))) AS duree FROM {$t['vues']} WHERE $w GROUP BY chemin ORDER BY visites DESC LIMIT 100", ARRAY_A );
	$ori    = $wpdb->get_results( "SELECT referent, COUNT(*) AS visites FROM {$t['vues']} WHERE $w AND referent <> '' GROUP BY referent ORDER BY visites DESC LIMIT 100", ARRAY_A );
	// phpcs:enable
	$entier = static fn( array $l ): array => array_map( static fn( $r ) => array_map( static fn( $v ) => is_numeric( $v ) ? (int) $v : $v, $r ), $l );
	return array(
		'source'   => bigm_audience_source_canonique( $source ),
		'visites'  => array_sum( array_map( 'intval', array_column( $arr, 'visites' ) ) ),
		'arrivees' => $entier( $arr ),
		'origines' => $entier( $ori ),
	);
}

/**
 * Chiffres par restaurant : audience de la fiche (visiteurs, temps, provenance : mesure sans
 * cookie) et actions comptées par StoreLocatore (vues, itinéraires, appels, commandes).
 *
 * @param string $debut AAAA-MM-JJ.
 * @param string $fin   AAAA-MM-JJ.
 * @param int    $seul  Un seul restaurant (0 : tous).
 * @return array<int, array<string, mixed>> Par identifiant de fiche, trié par vues.
 */
function bigm_audience_restaurants( string $debut, string $fin, int $seul = 0 ): array {
	global $wpdb;
	$t     = bigm_audience_tables();
	$w     = $wpdb->prepare( 'jour BETWEEN %s AND %s AND type_page = %s', $debut, $fin, 'restaurant' ) . ( $seul ? $wpdb->prepare( ' AND objet = %d', $seul ) : '' );
	$out   = array();
	$ligne = static fn(): array => array( 'vues' => 0, 'visiteurs' => 0, 'duree' => 0, 'sources' => array(), 'fiche' => 0, 'itineraire' => 0, 'appel' => 0, 'commande' => 0 );
	// phpcs:disable WordPress.DB.PreparedSQL
	foreach ( $wpdb->get_results( "SELECT objet, COUNT(*) AS vues, COUNT(DISTINCT CONCAT(jour, visiteur)) AS visiteurs, ROUND(AVG(NULLIF(duree, 0))) AS duree FROM {$t['vues']} WHERE $w AND objet > 0 GROUP BY objet", ARRAY_A ) as $r ) {
		$out[ (int) $r['objet'] ] = array_merge( $ligne(), array( 'vues' => (int) $r['vues'], 'visiteurs' => (int) $r['visiteurs'], 'duree' => (int) $r['duree'] ) );
	}
	foreach ( $wpdb->get_results( "SELECT objet, source, COUNT(*) AS n FROM {$t['vues']} WHERE $w AND objet > 0 AND entree = 1 GROUP BY objet, source ORDER BY n DESC", ARRAY_A ) as $r ) {
		$nom                                  = bigm_audience_source_canonique( (string) $r['source'] );
		$out[ (int) $r['objet'] ]['sources'][ $nom ] = ( $out[ (int) $r['objet'] ]['sources'][ $nom ] ?? 0 ) + (int) $r['n'];
	}
	$events = $wpdb->prefix . 'tfmsl_events';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $events ) ) === $events ) {
		$types = array( 'pageview' => 'fiche', 'click_directions' => 'itineraire', 'click_phone' => 'appel', 'click_order' => 'commande' );
		$sql   = $wpdb->prepare( "SELECT post_id, event_type, COUNT(*) AS n FROM $events WHERE created_at BETWEEN %s AND %s AND event_type IN ('pageview','click_directions','click_phone','click_order')", $debut . ' 00:00:00', $fin . ' 23:59:59' ) . ( $seul ? $wpdb->prepare( ' AND post_id = %d', $seul ) : '' ) . ' GROUP BY post_id, event_type';
		foreach ( $wpdb->get_results( $sql, ARRAY_A ) as $r ) {
			$id = (int) $r['post_id'];
			if ( $id && 'tfmsl_store' === get_post_type( $id ) ) {
				$out[ $id ]                          = $out[ $id ] ?? $ligne();
				$out[ $id ][ $types[ $r['event_type'] ] ] = (int) $r['n'];
			}
		}
	}
	// phpcs:enable
	foreach ( $out as $id => $r ) {
		$out[ $id ]['actions'] = $r['itineraire'] + $r['appel'] + $r['commande'];
	}
	uasort( $out, static fn( $a, $b ) => max( $b['vues'], $b['fiche'] ) <=> max( $a['vues'], $a['fiche'] ) );
	return $out;
}

/**
 * Nom lisible d'une provenance.
 *
 * @param string $source Source enregistrée.
 */
function bigm_audience_nom_source( string $source ): string {
	$noms = array( 'direct' => 'Accès direct', 'google' => 'Google', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'snapchat' => 'Snapchat', 'youtube' => 'YouTube', 'x' => 'X', 'ubereats' => 'Uber Eats', 'deliveroo' => 'Deliveroo', 'bing' => 'Bing', 'chatgpt' => 'ChatGPT' );
	$source = bigm_audience_source_canonique( $source );
	return $noms[ $source ] ?? $source;
}

/*
 * Tableau de bord de StoreLocatore (2.22 ou plus) : l'audience du site et de chaque fiche, en
 * plus des chiffres du plugin.
 */
add_filter(
	'tfmsl_dashboard_panels',
	static function ( array $panneaux, $jours, $boutique ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $panneaux;
		}
		list( $debut, $fin ) = bigm_audience_periode( (int) $jours );
		$lien = array( 'url' => admin_url( 'admin.php?page=bigm-audience&jours=' . (int) $jours ), 'label' => 'Tout le détail' );
		if ( $boutique ) {
			$r = bigm_audience_restaurants( $debut, $fin, (int) $boutique )[ (int) $boutique ] ?? array( 'vues' => 0, 'visiteurs' => 0, 'duree' => 0, 'sources' => array() );
			arsort( $r['sources'] );
			$tot = array_sum( $r['sources'] );
			$panneaux[] = array(
				'title' => '👥 Audience de la fiche (tous les visiteurs)',
				'hint'  => 'Mesure sans cookie du site : visiteurs qui acceptent ou refusent les cookies.',
				'kpis'  => array(
					array( 'label' => 'Visiteurs', 'value' => bigm_audience_nombre( $r['visiteurs'] ?? 0 ), 'foot' => bigm_audience_nombre( $r['vues'] ?? 0 ) . ' pages vues' ),
					array( 'label' => 'Temps moyen sur la fiche', 'value' => ! empty( $r['duree'] ) ? bigm_audience_duree( (int) $r['duree'] ) : '—' ),
					array( 'label' => 'Arrivés directement sur la fiche', 'value' => bigm_audience_nombre( $tot ), 'foot' => $tot && $r['sources'] ? 'Surtout ' . bigm_audience_nom_source( (string) array_key_first( $r['sources'] ) ) : '' ),
				),
				'rows'  => array_map( static fn( $s, $n ) => array( 'label' => bigm_audience_nom_source( (string) $s ), 'value' => bigm_audience_nombre( $n ) ), array_keys( array_slice( $r['sources'] ?? array(), 0, 5, true ) ), array_slice( $r['sources'] ?? array(), 0, 5, true ) ),
				'link'  => $lien,
			);
			return $panneaux;
		}
		$s     = bigm_audience_stats( $debut, $fin );
		$fiche = 0;
		foreach ( $s['types'] as $ty ) {
			$fiche += 'restaurant' === $ty['type_page'] ? (int) $ty['vues'] : 0;
		}
		$panneaux[] = array(
			'title' => '👥 Audience du site (tous les visiteurs)',
			'hint'  => 'Mesure sans cookie : visiteurs qui acceptent ou refusent les cookies (Google Analytics ne compte que les premiers).',
			'kpis'  => array(
				array( 'label' => 'Visiteurs', 'value' => bigm_audience_nombre( $s['visiteurs'] ), 'foot' => bigm_audience_nombre( $s['visiteurs_jour'] ) . ' par jour' ),
				array( 'label' => 'Pages vues', 'value' => bigm_audience_nombre( $s['vues'] ), 'foot' => bigm_audience_nombre( $s['pages_par_visite'] ) . ' par visite' ),
				array( 'label' => 'Temps par visite', 'value' => bigm_audience_duree( $s['duree_visite'] ) ),
				array( 'label' => 'Pages des restaurants', 'value' => bigm_audience_nombre( $fiche ), 'foot' => $s['vues'] ? round( 100 * $fiche / $s['vues'] ) . ' % des pages vues' : '' ),
			),
			'link'  => $lien,
		);
		return $panneaux;
	},
	10,
	3
);
add_filter(
	'tfmsl_dashboard_store_columns',
	static function ( array $colonnes, $jours ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $colonnes;
		}
		list( $debut, $fin ) = bigm_audience_periode( (int) $jours );
		$r = bigm_audience_restaurants( $debut, $fin );
		$colonnes['bigm_visiteurs'] = array(
			'label'  => 'Visiteurs',
			'title'  => 'Personnes différentes sur la fiche, cookies acceptés ou refusés (mesure du site)',
			'values' => array_map( static fn( $l ) => bigm_audience_nombre( $l['visiteurs'] ), $r ),
		);
		$colonnes['bigm_temps'] = array(
			'label'  => 'Temps moyen',
			'title'  => 'Temps moyen passé sur la fiche',
			'values' => array_map( static fn( $l ) => $l['duree'] ? bigm_audience_duree( (int) $l['duree'] ) : '—', $r ),
		);
		return $colonnes;
	},
	10,
	2
);

/*
 * Script de comptage, sur toutes les pages publiques. Jamais pour un compte connecté qui peut
 * modifier le contenu (l'équipe ne gonfle pas les chiffres), ni dans les aperçus.
 */
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		if ( ! bigm_audience_active() || current_user_can( 'edit_posts' ) || is_preview() || is_customize_preview() || isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$fichier = BIGM_CORE_DIR . '/assets/js/audience.js';
		wp_enqueue_script( 'bigm-audience', BIGM_CORE_URL . 'assets/js/audience.js', array(), is_file( $fichier ) ? (string) filemtime( $fichier ) : BIGM_CORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		list( $type, $objet ) = bigm_audience_type_page();
		$config = array(
			'url' => rest_url( 'bigm/v1/audience' ),
			'ty'  => $type,
			'o'   => $objet,
		);
		wp_add_inline_script( 'bigm-audience', 'window.bigmAudience = ' . wp_json_encode( $config, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . ';', 'before' );
	},
	20
);

/**
 * Type de la page en cours et son objet (pour les classements : produit, restaurant…).
 *
 * @return array{0: string, 1: int}
 */
function bigm_audience_type_page(): array {
	$id = (int) get_queried_object_id();
	if ( is_front_page() ) {
		return array( 'accueil', 0 );
	}
	if ( is_404() ) {
		return array( 'erreur', 0 );
	}
	if ( is_search() ) {
		return array( 'recherche', 0 );
	}
	if ( is_post_type_archive( 'bigm_produit' ) ) {
		return array( 'carte', 0 );
	}
	if ( is_tax( 'bigm_categorie' ) ) {
		return array( 'categorie', $id );
	}
	if ( is_singular( 'bigm_produit' ) ) {
		return array( 'produit', $id );
	}
	if ( is_singular( 'tfmsl_store' ) ) {
		return array( 'restaurant', $id );
	}
	if ( is_singular( 'post' ) ) {
		return array( 'article', $id );
	}
	if ( is_home() || is_category() ) {
		return array( 'actualites', $id );
	}
	if ( is_singular( 'bigm_concours' ) ) {
		return array( 'concours', $id );
	}
	if ( is_page() ) {
		return array( 'page', $id );
	}
	return array( 'autre', $id );
}

/**
 * Bouton « Ne pas être compté » pour la politique de confidentialité : [bigm_audience_opposition].
 */
function bigm_audience_opposition(): string {
	return '<p class="bigm-audience-opposition" data-bigm-audience-opposition>'
		. '<span data-etat>La mesure d’audience anonyme du site est active sur ce navigateur.</span> '
		. '<button type="button" class="btn btn--outline" data-bouton>Ne plus être compté</button></p>';
}
add_shortcode( 'bigm_audience_opposition', 'bigm_audience_opposition' );

/*
 * Page d'administration : Réglages Big M → Audience.
 */
add_action(
	'admin_menu',
	static function (): void {
		add_submenu_page( 'bigm-reglages', 'Audience du site', 'Audience', 'manage_options', 'bigm-audience', 'bigm_audience_page' );
	},
	20
);

/**
 * Durée lisible (« 1 min 24 s »).
 *
 * @param int $s Secondes.
 */
function bigm_audience_duree( int $s ): string {
	return $s >= 60 ? intdiv( $s, 60 ) . ' min ' . str_pad( (string) ( $s % 60 ), 2, '0', STR_PAD_LEFT ) . ' s' : $s . ' s';
}

/**
 * Nombre lisible (« 12 345 »).
 *
 * @param int|float $n Nombre.
 */
function bigm_audience_nombre( $n ): string {
	return number_format_i18n( (float) $n, is_float( $n ) && floor( $n ) !== $n ? 1 : 0 );
}

/**
 * La page Audience.
 */
function bigm_audience_page(): void {
	$jours = isset( $_GET['jours'] ) ? absint( $_GET['jours'] ) : 30; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	list( $debut, $fin ) = bigm_audience_periode( $jours );
	$source  = isset( $_GET['source'] ) ? sanitize_text_field( rawurldecode( wp_unslash( (string) $_GET['source'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$s       = bigm_audience_stats( $debut, $fin );
	$pct     = static fn( $part, $tout ): string => $tout ? round( 100 * $part / $tout ) . ' %' : '—';
	$libelle = array(
		'accueil' => 'Accueil', 'carte' => 'La carte', 'categorie' => 'Catégories', 'produit' => 'Fiches produits', 'restaurant' => 'Fiches restaurants',
		'article' => 'Articles', 'actualites' => 'Actualités', 'concours' => 'Jeux concours', 'page' => 'Autres pages', 'erreur' => 'Pages introuvables', 'recherche' => 'Recherche', 'autre' => 'Autres',
	);
	$premier = get_option( 'bigm_audience_depuis' );
	echo '<div class="wrap"><h1>Audience du site</h1>';
	echo '<p>Tous les visiteurs, qu’ils acceptent ou refusent les cookies : mesure anonyme faite par le site lui-même, sans cookie (exemptée de consentement par la CNIL). Les comptes de l’équipe connectés ne sont pas comptés. Google Analytics, lui, ne compte que ceux qui acceptent.' . ( $premier ? ' Mesure active depuis le ' . esc_html( wp_date( 'j F Y', strtotime( (string) $premier ) ) ) . '.' : '' ) . '</p>';
	echo '<p>';
	foreach ( array( 7 => '7 jours', 30 => '30 jours', 90 => '3 mois', 365 => '12 mois' ) as $j => $nom ) {
		echo $j === $s['jours'] ? '<strong>' . esc_html( $nom ) . '</strong> · ' : '<a href="' . esc_url( add_query_arg( 'jours', $j ) ) . '">' . esc_html( $nom ) . '</a> · ';
	}
	echo 'du ' . esc_html( wp_date( 'j M Y', strtotime( $debut ) ) ) . ' au ' . esc_html( wp_date( 'j M Y', strtotime( $fin ) ) ) . ' · <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bigm_audience_export&jours=' . $s['jours'] ), 'bigm_audience_export' ) ) . '">Exporter (CSV)</a></p>';

	$cartes = array(
		array( 'Visiteurs', bigm_audience_nombre( $s['visiteurs'] ), bigm_audience_nombre( $s['visiteurs_jour'] ) . ' par jour en moyenne' ),
		array( 'Visites', bigm_audience_nombre( $s['visites'] ), bigm_audience_nombre( $s['pages_par_visite'] ) . ' pages par visite' ),
		array( 'Pages vues', bigm_audience_nombre( $s['vues'] ), '' ),
		array( 'Temps par visite', bigm_audience_duree( $s['duree_visite'] ), bigm_audience_duree( $s['duree_page'] ) . ' par page' ),
	);
	echo '<div class="bigm-aud-cartes">';
	foreach ( $cartes as $c ) {
		echo '<div class="bigm-aud-carte"><span>' . esc_html( $c[0] ) . '</span><strong>' . esc_html( $c[1] ) . '</strong><small>' . esc_html( $c[2] ) . '</small></div>';
	}
	echo '</div><p class="description">Visiteurs : personnes différentes chaque jour, additionnées sur la période (un visiteur qui revient trois jours compte trois fois : la mesure ne le reconnaît pas d’un jour à l’autre, c’est ce qui la dispense de consentement).</p>';

	// Graphique par jour (visiteurs), en SVG.
	$max = max( 1, ...array_map( static fn( $r ) => (int) $r['visiteurs'], $s['par_jour'] ?: array( array( 'visiteurs' => 1 ) ) ) );
	$par = array_column( $s['par_jour'], null, 'jour' );
	$nb  = $s['jours'];
	$l   = max( 2, (int) floor( 900 / $nb ) );
	echo '<h2>Visiteurs par jour</h2><svg class="bigm-aud-graphe" viewBox="0 0 ' . ( $l * $nb ) . ' 160" preserveAspectRatio="none" role="img" aria-label="Visiteurs par jour">';
	for ( $i = 0; $i < $nb; $i++ ) {
		$j = wp_date( 'Y-m-d', strtotime( $debut . ' 12:00' ) + $i * DAY_IN_SECONDS );
		$v = (int) ( $par[ $j ]['visiteurs'] ?? 0 );
		$h = (int) round( 150 * $v / $max );
		echo '<rect x="' . ( $i * $l + 1 ) . '" y="' . ( 160 - $h ) . '" width="' . max( 1, $l - 2 ) . '" height="' . $h . '"><title>' . esc_html( wp_date( 'D j M', strtotime( $j ) ) . ' : ' . $v . ' visiteurs, ' . ( $par[ $j ]['vues'] ?? 0 ) . ' pages vues' ) . '</title></rect>';
	}
	echo '</svg>';

	$tableau = static function ( string $titre, array $entetes, array $lignes ): void {
		echo '<div class="bigm-aud-bloc"><h2>' . esc_html( $titre ) . '</h2><table class="widefat striped"><thead><tr>';
		foreach ( $entetes as $e ) {
			echo '<th scope="col">' . esc_html( $e ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		if ( ! $lignes ) {
			echo '<tr><td colspan="' . count( $entetes ) . '">Pas encore de données.</td></tr>';
		}
		foreach ( $lignes as $l ) {
			echo '<tr>';
			foreach ( $l as $c ) {
				echo '<td>' . esc_html( (string) $c ) . '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	};
	echo '<div class="bigm-aud-grille">';
	$tot_app = array_sum( array_map( 'intval', array_column( $s['appareils'], 'visiteurs' ) ) );
	$tableau( 'Appareils', array( 'Appareil', 'Visiteurs', 'Part' ), array_map( static fn( $r ) => array( ucfirst( $r['appareil'] ), bigm_audience_nombre( $r['visiteurs'] ), $pct( $r['visiteurs'], $tot_app ) ), $s['appareils'] ) );
	$tot_src = array_sum( array_map( 'intval', array_column( $s['sources'], 'visites' ) ) );
	echo '<div class="bigm-aud-bloc" id="provenance"><h2>Provenance des visites</h2><table class="widefat striped"><thead><tr><th scope="col">Source</th><th scope="col">Visites</th><th scope="col">Part</th></tr></thead><tbody>';
	if ( ! $s['sources'] ) {
		echo '<tr><td colspan="3">Pas encore de données.</td></tr>';
	}
	foreach ( $s['sources'] as $r ) {
		$nom = 'direct' === $r['source'] ? 'Accès direct (lien enregistré, appli, QR code…)' : bigm_audience_nom_source( (string) $r['source'] );
		$url = add_query_arg( array( 'jours' => $s['jours'], 'source' => rawurlencode( (string) $r['source'] ) ), admin_url( 'admin.php?page=bigm-audience' ) ) . '#detail-source';
		echo '<tr' . ( $source === $r['source'] ? ' class="bigm-aud-choisie"' : '' ) . '><td><a href="' . esc_url( $url ) . '" title="Pages où ces visiteurs sont arrivés">' . esc_html( $nom ) . '</a></td><td>' . esc_html( bigm_audience_nombre( $r['visites'] ) ) . '</td><td>' . esc_html( $pct( $r['visites'], $tot_src ) ) . '</td></tr>';
	}
	echo '</tbody></table><p class="description">Cliquez sur une source pour voir les pages où ses visiteurs sont arrivés.</p></div>';
	$tableau( 'Pages vues par rubrique', array( 'Rubrique', 'Pages vues', 'Part' ), array_map( static fn( $r ) => array( $libelle[ $r['type_page'] ] ?? ucfirst( (string) $r['type_page'] ), bigm_audience_nombre( $r['vues'] ), $pct( $r['vues'], $s['vues'] ) ), $s['types'] ) );
	$tableau(
		'Emplacements (partenaires, bannières)',
		array( 'Emplacement', 'Affichages', 'Clics', 'Taux de clic' ),
		array_map( static fn( $r ) => array( $r['emplacement'], bigm_audience_nombre( $r['affichages'] ), bigm_audience_nombre( $r['clics'] ), $r['affichages'] ? round( 100 * $r['clics'] / $r['affichages'], 1 ) . ' %' : '—' ), $s['emplacements'] )
	);
	echo '</div>';
	$noms = array();
	$rest = bigm_audience_restaurants( $debut, $fin );
	foreach ( array_keys( $rest ) as $id ) {
		$noms[ $id ] = get_the_title( $id );
	}
	$tableau(
		'Restaurants',
		array( 'Restaurant', 'Visiteurs', 'Vues de la fiche', 'Temps moyen', 'Itinéraire', 'Appeler', 'Commander', 'Taux d’action', 'Provenance principale' ),
		array_map(
			static function ( $id, $r ) use ( $noms ) {
				$vues = max( $r['fiche'], $r['vues'] );
				arsort( $r['sources'] );
				return array( $noms[ $id ] ?: '#' . $id, bigm_audience_nombre( $r['visiteurs'] ), bigm_audience_nombre( $vues ), $r['duree'] ? bigm_audience_duree( (int) $r['duree'] ) : '—', bigm_audience_nombre( $r['itineraire'] ), bigm_audience_nombre( $r['appel'] ), bigm_audience_nombre( $r['commande'] ), $vues ? round( 100 * $r['actions'] / $vues, 1 ) . ' %' : '—', $r['sources'] ? bigm_audience_nom_source( (string) array_key_first( $r['sources'] ) ) : '—' );
			},
			array_keys( $rest ),
			$rest
		)
	);
	if ( '' !== $source ) {
		$det = bigm_audience_detail_source( $debut, $fin, $source );
		$nom = 'direct' === $det['source'] ? 'accès direct' : bigm_audience_nom_source( $det['source'] );
		echo '<div class="bigm-aud-detail" id="detail-source"><h2>Visites depuis ' . esc_html( $nom ) . ' : ' . esc_html( bigm_audience_nombre( $det['visites'] ) ) . '</h2>'
			. '<p><a href="' . esc_url( add_query_arg( 'jours', $s['jours'], admin_url( 'admin.php?page=bigm-audience' ) ) . '#provenance' ) . '">Fermer le détail</a></p>';
		echo '<div class="bigm-aud-grille">';
		$tableau(
			'Pages d’arrivée sur le site',
			array( 'Page', 'Visites', 'Temps moyen' ),
			array_map( static fn( $r ) => array( $r['chemin'], bigm_audience_nombre( $r['visites'] ), $r['duree'] ? bigm_audience_duree( (int) $r['duree'] ) : '—' ), $det['arrivees'] )
		);
		if ( ! in_array( $det['source'], array( 'direct', 'google', 'bing', 'yahoo', 'duckduckgo', 'ecosia', 'qwant' ), true ) ) {
			$tableau( 'Pages d’origine (sur ' . $nom . ')', array( 'Page', 'Visites' ), array_map( static fn( $r ) => array( $r['referent'], bigm_audience_nombre( $r['visites'] ) ), $det['origines'] ) );
		}
		echo '</div><p class="description">Page d’arrivée : la première page vue pendant la visite. Pages d’origine : la page de l’autre site où se trouvait le lien, sans ses paramètres, enregistrée depuis le ' . esc_html( wp_date( 'j F Y', strtotime( (string) get_option( 'bigm_audience_referent_depuis', wp_date( 'Y-m-d' ) ) ) ) ) . ' (vide pour les moteurs de recherche, les applis et les liens de campagne : ils ne la transmettent pas).</p></div>';
	}
	$tableau( 'Pages les plus vues', array( 'Page', 'Pages vues', 'Visiteurs', 'Temps moyen' ), array_map( static fn( $r ) => array( $r['chemin'], bigm_audience_nombre( $r['vues'] ), bigm_audience_nombre( $r['visiteurs'] ), $r['duree'] ? bigm_audience_duree( (int) $r['duree'] ) : '—' ), $s['pages'] ) );
	echo '<p class="description">Restaurants : visiteurs, temps et provenance viennent de la mesure sans cookie du site ; vues de la fiche et clics (Itinéraire, Appeler, Commander) viennent de StoreLocatore (comptés pour tous les visiteurs aussi). Taux d’action = clics ÷ vues de la fiche. Les mêmes chiffres sont dans Restaurants → Tableau de bord. Emplacements : chaque bannière des sliders est comptée (affichée à l’écran, cliquée). Pour un autre emplacement, ajouter l’attribut <code>data-bigm-pub="Nom de l’emplacement"</code> sur le lien ou le bloc. Données gardées 13 mois. Le réglage « Mesure d’audience » de Réglages Big M l’arrête. Pour la politique de confidentialité : code court <code>[bigm_audience_opposition]</code> (bouton « Ne plus être compté »).</p>';
	echo '</div>';
	echo '<style>.bigm-aud-cartes{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:16px 0 6px}.bigm-aud-carte{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:14px 16px;display:grid;gap:4px}.bigm-aud-carte span{color:#50575e}.bigm-aud-carte strong{font-size:28px;line-height:1.1}.bigm-aud-carte small{color:#50575e}.bigm-aud-graphe{width:100%;max-width:960px;height:160px;background:#fff;border:1px solid #dcdcde;border-radius:10px}.bigm-aud-graphe rect{fill:#c8400a}.bigm-aud-grille{display:grid;grid-template-columns:repeat(auto-fit,minmax(380px,1fr));gap:0 24px}.bigm-aud-bloc{min-width:0}.bigm-aud-choisie td{background:#fff4ec!important;font-weight:600}.bigm-aud-detail{margin:24px 0;padding:4px 20px 12px;background:#fff;border:2px solid #c8400a;border-radius:12px}</style>';
}

/*
 * Export CSV : un tableau par jour, puis les pages, les sources et les emplacements.
 */
add_action(
	'admin_post_bigm_audience_export',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accès refusé.', 403 );
		}
		check_admin_referer( 'bigm_audience_export' );
		list( $debut, $fin ) = bigm_audience_periode( absint( $_GET['jours'] ?? 30 ) );
		$s = bigm_audience_stats( $debut, $fin );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="audience-bigm-' . $debut . '-' . $fin . '.csv"' );
		$f = fopen( 'php://output', 'w' );
		fwrite( $f, "\xEF\xBB\xBF" );
		fputcsv( $f, array( 'Période', $debut, $fin ), ';' );
		fputcsv( $f, array( 'Visiteurs (par jour, additionnés)', $s['visiteurs'] ), ';' );
		fputcsv( $f, array( 'Visites', $s['visites'] ), ';' );
		fputcsv( $f, array( 'Pages vues', $s['vues'] ), ';' );
		fputcsv( $f, array( 'Temps moyen par visite (s)', $s['duree_visite'] ), ';' );
		fputcsv( $f, array(), ';' );
		fputcsv( $f, array( 'Jour', 'Visiteurs', 'Visites', 'Pages vues' ), ';' );
		foreach ( $s['par_jour'] as $r ) {
			fputcsv( $f, array( $r['jour'], $r['visiteurs'], $r['visites'], $r['vues'] ), ';' );
		}
		fputcsv( $f, array(), ';' );
		fputcsv( $f, array( 'Restaurant', 'Visiteurs', 'Vues de la fiche', 'Temps moyen (s)', 'Itinéraire', 'Appeler', 'Commander' ), ';' );
		foreach ( bigm_audience_restaurants( $debut, $fin ) as $id => $r ) {
			fputcsv( $f, array( get_the_title( $id ), $r['visiteurs'], max( $r['fiche'], $r['vues'] ), $r['duree'], $r['itineraire'], $r['appel'], $r['commande'] ), ';' );
		}
		foreach ( array( 'appareils' => array( 'appareil', 'visiteurs', 'vues' ), 'sources' => array( 'source', 'visites' ), 'pages' => array( 'chemin', 'vues', 'visiteurs', 'duree' ), 'emplacements' => array( 'emplacement', 'affichages', 'clics' ) ) as $bloc => $cols ) {
			fputcsv( $f, array(), ';' );
			fputcsv( $f, $cols, ';' );
			foreach ( $s[ $bloc ] as $r ) {
				fputcsv( $f, array_map( static fn( $c ) => $r[ $c ] ?? '', $cols ), ';' );
			}
		}
		fclose( $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
);

// Date de la première mesure (affichée sur la page).
add_action(
	'init',
	static function (): void {
		if ( false === get_option( 'bigm_audience_depuis', false ) ) {
			add_option( 'bigm_audience_depuis', wp_date( 'Y-m-d' ), '', false );
		}
	},
	7
);
