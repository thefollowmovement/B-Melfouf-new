<?php
/**
 * Votes : table, enregistrement (un vote par navigateur, plafond par connexion, jeton daté contre
 * les robots), décompte et API REST.
 *
 *   GET  /wp-json/bigm/v1/vote            état public : ouvert ou clos, décompte, jeton
 *   POST /wp-json/bigm/v1/vote            { box, e, jeton } : enregistre un vote
 *   GET  /wp-json/bigm/v1/vote/suivi      suivi détaillé (administrateurs)
 *   GET|POST /wp-json/bigm/v1/vote/reglages  lecture et modification des réglages (administrateurs)
 *
 * La page du vote est en cache : rien de ce qui dépend du visiteur ou de l'heure n'est dans son
 * HTML, tout passe par cette API (jamais mise en cache).
 *
 * @package BigM\Vote
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nom de la table des votes.
 */
function bigm_vote_table(): string {
	global $wpdb;
	return $wpdb->prefix . 'bigm_votes';
}

/**
 * Crée ou met à jour la table (activation, puis à chaque nouvelle version).
 */
function bigm_vote_installer(): void {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table   = bigm_vote_table();
	$charset = $wpdb->get_charset_collate();
	dbDelta(
		"CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			box varchar(20) NOT NULL DEFAULT '',
			electeur char(40) NOT NULL DEFAULT '',
			ip_hash char(40) NOT NULL DEFAULT '',
			cree datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY electeur (electeur),
			KEY box (box),
			KEY ip_hash (ip_hash)
		) $charset;"
	);
	if ( false === get_option( 'bigm_vote', false ) ) {
		add_option( 'bigm_vote', bigm_vote_defauts(), '', false );
	}
	update_option( 'bigm_vote_version', BIGM_VOTE_VERSION );
	bigm_vote_planifier_ouverture();
}

/**
 * À l'heure de l'ouverture, la page en cache (l'écran d'attente) doit laisser la place au trajet et
 * au vote : sa durée de cache s'arrête à cette heure (inc/rendu.php), et le cache est vidé ici
 * par une tâche planifiée, par sécurité.
 */
function bigm_vote_planifier_ouverture(): void {
	wp_clear_scheduled_hook( 'bigm_vote_ouverture' );
	$debut = bigm_vote_debut_ts();
	if ( $debut > time() ) {
		wp_schedule_single_event( $debut, 'bigm_vote_ouverture' );
	}
}
add_action(
	'bigm_vote_ouverture',
	static function (): void {
		delete_transient( 'bigm_vote_comptes' );
		do_action( 'litespeed_purge_all', 'Big M : ouverture du vote des Box' );
	}
);

/**
 * Empreinte de la connexion du visiteur (l'adresse IP n'est jamais gardée en clair).
 */
function bigm_vote_ip_hash(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- hachée aussitôt.
	return sha1( $ip . wp_salt( 'auth' ) . 'bigm-vote' );
}

/**
 * Empreinte de l'identifiant du navigateur (tiré au hasard par la page, gardé dans le navigateur).
 *
 * @param string $electeur Identifiant envoyé par la page.
 */
function bigm_vote_electeur( string $electeur ): string {
	$e = preg_replace( '/[^A-Za-z0-9-]/', '', $electeur );
	return strlen( (string) $e ) >= 16 && strlen( (string) $e ) <= 64 ? sha1( $e . wp_salt( 'nonce' ) ) : '';
}

/**
 * Jeton daté et signé, remis avec l'état du vote : un vote n'est accepté qu'avec un jeton de plus
 * de 2 secondes et de moins de 12 heures (un script qui poste sans avoir chargé la page échoue).
 *
 * @param int|null $maintenant Horodatage (essais).
 */
function bigm_vote_jeton( ?int $maintenant = null ): string {
	$t = $maintenant ?? time();
	return $t . '.' . substr( hash_hmac( 'sha256', 'bigm-vote|' . $t, wp_salt( 'nonce' ) ), 0, 24 );
}

/**
 * Âge d'un jeton en secondes, ou -1 s'il est faux.
 *
 * @param string   $jeton      Jeton reçu.
 * @param int|null $maintenant Horodatage (essais).
 */
function bigm_vote_jeton_age( string $jeton, ?int $maintenant = null ): int {
	$parts = explode( '.', $jeton );
	if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
		return -1;
	}
	$attendu = substr( hash_hmac( 'sha256', 'bigm-vote|' . $parts[0], wp_salt( 'nonce' ) ), 0, 24 );
	if ( ! hash_equals( $attendu, $parts[1] ) ) {
		return -1;
	}
	return max( 0, ( $maintenant ?? time() ) - (int) $parts[0] );
}

/**
 * Votes par box (seulement les box qui existent encore), gardés 10 secondes en mémoire.
 *
 * @param bool $frais Relire la base.
 * @return array<string, int>
 */
function bigm_vote_comptes( bool $frais = false ): array {
	global $wpdb;
	$comptes = $frais ? false : get_transient( 'bigm_vote_comptes' );
	if ( ! is_array( $comptes ) ) {
		$comptes = array();
		foreach ( bigm_vote_reglages()['boxes'] as $b ) {
			$comptes[ (string) $b['id'] ] = 0;
		}
		$table = bigm_vote_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table interne.
		foreach ( (array) $wpdb->get_results( "SELECT box, COUNT(*) AS n FROM $table GROUP BY box" ) as $ligne ) {
			if ( isset( $comptes[ $ligne->box ] ) ) {
				$comptes[ $ligne->box ] = (int) $ligne->n;
			}
		}
		set_transient( 'bigm_vote_comptes', $comptes, 10 );
	}
	return $comptes;
}

/**
 * Pourcentages entiers dont la somme fait 100 (méthode du plus fort reste).
 *
 * @param array<string, int> $comptes Votes par box.
 * @return array<string, int>
 */
function bigm_vote_pourcentages( array $comptes ): array {
	$total = array_sum( $comptes );
	if ( $total <= 0 ) {
		return array_map( static fn(): int => 0, $comptes );
	}
	$pct    = array();
	$restes = array();
	foreach ( $comptes as $id => $n ) {
		$exact         = $n * 100 / $total;
		$pct[ $id ]    = (int) floor( $exact );
		$restes[ $id ] = $exact - floor( $exact );
	}
	arsort( $restes );
	$manque = 100 - array_sum( $pct );
	foreach ( array_keys( $restes ) as $id ) {
		if ( $manque <= 0 ) {
			break;
		}
		++$pct[ $id ];
		--$manque;
	}
	return $pct;
}

/**
 * Box en tête (plusieurs en cas d'égalité), vide sans vote.
 *
 * @param array<string, int> $comptes Votes par box.
 * @return array<int, string>
 */
function bigm_vote_gagnants( array $comptes ): array {
	$max = $comptes ? max( $comptes ) : 0;
	return $max > 0 ? array_keys( $comptes, $max, true ) : array();
}

/**
 * Box déjà choisie par ce navigateur, ou chaîne vide.
 *
 * @param string $electeur Empreinte de l'identifiant (bigm_vote_electeur()).
 */
function bigm_vote_choix( string $electeur ): string {
	global $wpdb;
	if ( '' === $electeur ) {
		return '';
	}
	$table = bigm_vote_table();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table interne.
	return (string) $wpdb->get_var( $wpdb->prepare( "SELECT box FROM $table WHERE electeur = %s", $electeur ) );
}

/**
 * État public du vote.
 *
 * Le décompte n'est donné que si les réglages le montrent pendant le vote (« direct »), ou une
 * fois les votes clos : avec « fin », rien ne permet de connaître la tendance avant l'annonce.
 *
 * @param string   $electeur   Identifiant du navigateur (facultatif) : rappelle son choix.
 * @param int|null $maintenant Horodatage UTC (essais).
 * @return array<string, mixed>
 */
function bigm_vote_etat( string $electeur = '', ?int $maintenant = null ): array {
	$maintenant = $maintenant ?? time();
	$r          = bigm_vote_reglages();
	$termine    = bigm_vote_termine( $maintenant );
	$commence   = bigm_vote_commence( $maintenant );
	$montrer    = $commence && ( $termine || 'direct' === $r['resultats'] );
	$etat       = array(
		'ouvert'     => $commence && ! $termine,
		// Avant « debut », la page n'est qu'un écran d'attente : ni vote, ni jeton, ni chiffre.
		'commence'   => $commence,
		'debut'      => bigm_vote_debut_ts(),
		'termine'    => $termine,
		'fin'        => bigm_vote_fin_ts(),
		'maintenant' => $maintenant,
		'mode'       => (string) $r['resultats'],
		'choix'      => bigm_vote_choix( bigm_vote_electeur( $electeur ) ),
		'jeton'      => $termine || ! $commence ? '' : bigm_vote_jeton( $maintenant ),
		'total'      => null,
		'boxes'      => null,
		'gagnants'   => array(),
	);
	if ( $montrer ) {
		$comptes       = bigm_vote_comptes( $termine );
		$pct           = bigm_vote_pourcentages( $comptes );
		$etat['total'] = array_sum( $comptes );
		$etat['boxes'] = array();
		foreach ( $comptes as $id => $n ) {
			$etat['boxes'][ $id ] = array( 'votes' => $n, 'pct' => $pct[ $id ] );
		}
		if ( $termine ) {
			$etat['gagnants'] = bigm_vote_gagnants( $comptes );
		}
	}
	return $etat;
}

/**
 * Enregistre un vote.
 *
 * @param string   $box        Identifiant de la box.
 * @param string   $electeur   Identifiant du navigateur.
 * @param string   $jeton      Jeton reçu avec l'état.
 * @param int|null $maintenant Horodatage UTC (essais).
 * @return true|WP_Error
 */
function bigm_vote_voter( string $box, string $electeur, string $jeton, ?int $maintenant = null ) {
	global $wpdb;
	$maintenant = $maintenant ?? time();
	$r          = bigm_vote_reglages();
	if ( ! bigm_vote_commence( $maintenant ) ) {
		return new WP_Error( 'bigm_vote_pas_ouvert', 'Les votes ne sont pas encore ouverts.', array( 'status' => 403 ) );
	}
	if ( bigm_vote_termine( $maintenant ) ) {
		return new WP_Error( 'bigm_vote_clos', 'Les votes sont clos.', array( 'status' => 403 ) );
	}
	if ( ! in_array( $box, array_column( $r['boxes'], 'id' ), true ) ) {
		return new WP_Error( 'bigm_vote_box', 'Cette box n’existe pas.', array( 'status' => 400 ) );
	}
	$e = bigm_vote_electeur( $electeur );
	if ( '' === $e ) {
		return new WP_Error( 'bigm_vote_electeur', 'Vote incomplet : rechargez la page.', array( 'status' => 400 ) );
	}
	$age = bigm_vote_jeton_age( $jeton, $maintenant );
	if ( $age < 2 || $age > 12 * HOUR_IN_SECONDS ) {
		return new WP_Error( 'bigm_vote_jeton', 'Session expirée : réessayez.', array( 'status' => 400 ) );
	}
	if ( '' !== bigm_vote_choix( $e ) ) {
		return new WP_Error( 'bigm_vote_deja', 'Vous avez déjà voté.', array( 'status' => 409 ) );
	}
	$table = bigm_vote_table();
	$ip    = bigm_vote_ip_hash();
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table interne.
	$recents = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE ip_hash = %s AND cree > %s", $ip, gmdate( 'Y-m-d H:i:s', $maintenant - DAY_IN_SECONDS ) ) );
	if ( $recents >= (int) $r['limite_ip'] ) {
		return new WP_Error( 'bigm_vote_limite', 'Trop de votes depuis cette connexion aujourd’hui. Réessayez demain, ou depuis une autre connexion.', array( 'status' => 429 ) );
	}
	$ok = $wpdb->insert(
		$table,
		array(
			'box'      => $box,
			'electeur' => $e,
			'ip_hash'  => $ip,
			'cree'     => gmdate( 'Y-m-d H:i:s', $maintenant ),
		),
		array( '%s', '%s', '%s', '%s' )
	);
	if ( ! $ok ) {
		// Deux envois en même temps du même navigateur : l'index unique refuse le second.
		return new WP_Error( 'bigm_vote_deja', 'Vous avez déjà voté.', array( 'status' => 409 ) );
	}
	delete_transient( 'bigm_vote_comptes' );
	do_action( 'bigm_vote_enregistre', $box, (int) $wpdb->insert_id );
	return true;
}

/**
 * Suivi pour l'administration : votes par box, par jour, par heure (48 dernières heures) et
 * connexions qui votent le plus.
 *
 * @return array<string, mixed>
 */
function bigm_vote_suivi(): array {
	global $wpdb;
	$table   = bigm_vote_table();
	$comptes = bigm_vote_comptes( true );
	$pct     = bigm_vote_pourcentages( $comptes );
	$boxes   = array();
	foreach ( bigm_vote_boxes() as $b ) {
		$boxes[] = array(
			'id'          => $b['id'],
			'nom'         => $b['nom'],
			'influenceur' => $b['influenceur']['nom'] ?? '',
			'votes'       => $comptes[ $b['id'] ] ?? 0,
			'pct'         => $pct[ $b['id'] ] ?? 0,
		);
	}
	// Dates en heure du site, regroupées en PHP (compatible avec toutes les bases).
	$jours  = array();
	$heures = array();
	$depuis = time() - 2 * DAY_IN_SECONDS;
	$ids    = array_keys( $comptes );
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table interne.
	foreach ( (array) $wpdb->get_results( "SELECT box, cree FROM $table ORDER BY cree ASC" ) as $ligne ) {
		if ( ! in_array( $ligne->box, $ids, true ) ) {
			continue;
		}
		$ts   = (int) strtotime( $ligne->cree . ' UTC' );
		$jour = wp_date( 'Y-m-d', $ts );
		$jours[ $jour ][ $ligne->box ] = ( $jours[ $jour ][ $ligne->box ] ?? 0 ) + 1;
		if ( $ts >= $depuis ) {
			$h            = wp_date( 'Y-m-d H:00', $ts );
			$heures[ $h ] = ( $heures[ $h ] ?? 0 ) + 1;
		}
	}
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table interne.
	$connexions = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT ip_hash) FROM $table" );
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table interne.
	$grosses = (array) $wpdb->get_results( "SELECT ip_hash, COUNT(*) AS n FROM $table GROUP BY ip_hash HAVING COUNT(*) >= 5 ORDER BY n DESC LIMIT 10" );
	return array(
		'total'      => array_sum( $comptes ),
		'boxes'      => $boxes,
		'gagnants'   => bigm_vote_gagnants( $comptes ),
		'commence'   => bigm_vote_commence(),
		'debut'      => bigm_vote_debut_ts(),
		'termine'    => bigm_vote_termine(),
		'fin'        => bigm_vote_fin_ts(),
		'jours'      => $jours,
		'heures'     => $heures,
		'connexions' => $connexions,
		// Empreintes tronquées : assez pour repérer un bourrage, sans rien d'identifiant.
		'grosses'    => array_map( static fn( $g ): array => array( 'connexion' => substr( (string) $g->ip_hash, 0, 8 ), 'votes' => (int) $g->n ), $grosses ),
	);
}

/**
 * Remet les votes à zéro.
 */
function bigm_vote_vider(): void {
	global $wpdb;
	$table = bigm_vote_table();
	$wpdb->query( "DELETE FROM $table" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table interne.
	delete_transient( 'bigm_vote_comptes' );
}

add_action(
	'rest_api_init',
	static function (): void {
		$sans_cache = static function ( $reponse ) {
			$reponse = rest_ensure_response( $reponse );
			$reponse->header( 'Cache-Control', 'no-store, max-age=0' );
			do_action( 'litespeed_control_set_nocache', 'Big M : vote' );
			return $reponse;
		};
		register_rest_route(
			'bigm/v1',
			'/vote',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => '__return_true',
					'callback'            => static fn( WP_REST_Request $r ) => $sans_cache( bigm_vote_etat( (string) $r->get_param( 'e' ) ) ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => '__return_true',
					'callback'            => static function ( WP_REST_Request $r ) use ( $sans_cache ) {
						// Champ piège : un robot qui remplit tout est ignoré sans le savoir.
						if ( '' !== trim( (string) $r->get_param( 'site' ) ) ) {
							return $sans_cache( bigm_vote_etat() );
						}
						$e  = (string) $r->get_param( 'e' );
						$ok = bigm_vote_voter( (string) $r->get_param( 'box' ), $e, (string) $r->get_param( 'jeton' ) );
						if ( is_wp_error( $ok ) ) {
							// Déjà voté : l'état rappelle le choix enregistré, la page se remet d'accord.
							$ok->add_data( array_merge( (array) $ok->get_error_data(), array( 'etat' => bigm_vote_etat( $e ) ) ) );
							return $ok;
						}
						return $sans_cache( bigm_vote_etat( $e ) );
					},
				),
			)
		);
		$admin = static fn(): bool => current_user_can( 'manage_options' );
		register_rest_route(
			'bigm/v1',
			'/vote/suivi',
			array(
				'methods'             => 'GET',
				'permission_callback' => $admin,
				'callback'            => static fn() => $sans_cache( bigm_vote_suivi() ),
			)
		);
		register_rest_route(
			'bigm/v1',
			'/vote/reglages',
			array(
				array(
					'methods'             => 'GET',
					'permission_callback' => $admin,
					'callback'            => static fn() => $sans_cache( bigm_vote_reglages() + array( 'adresse' => bigm_vote_adresse() ) ),
				),
				array(
					'methods'             => 'POST',
					'permission_callback' => $admin,
					'callback'            => static function ( WP_REST_Request $r ) use ( $sans_cache ) {
						$in = (array) $r->get_json_params();
						$in = $in ? $in : (array) $r->get_body_params();
						if ( ! empty( $in['creer_page'] ) ) {
							bigm_vote_creer_page();
						}
						unset( $in['creer_page'], $in['seq'] );
						return $sans_cache( bigm_vote_enregistrer_reglages( $in ) + array( 'adresse' => bigm_vote_adresse() ) );
					},
				),
			)
		);
	}
);
