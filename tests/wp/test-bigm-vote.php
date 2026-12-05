<?php
/**
 * Test de l'extension bigm-vote (vote des Box). Sur un site de test avec l'extension active :
 *
 *   wp eval-file tests/wp/test-bigm-vote.php --user=<administrateur>
 *
 * Les réglages et les votes du site sont mis de côté, puis remis à la fin.
 *
 * @package BigM\Tests
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( "À lancer avec wp eval-file.\n" );
}
if ( ! function_exists( 'bigm_vote_voter' ) ) {
	WP_CLI::error( 'Il faut l’extension bigm-vote active.' );
}

$echecs = 0;
$ok     = static function ( bool $cond, string $quoi ) use ( &$echecs ): void {
	if ( $cond ) {
		WP_CLI::log( '  ok    ' . $quoi );
	} else {
		++$echecs;
		WP_CLI::warning( 'ÉCHEC ' . $quoi );
	}
};

global $wpdb;
$table        = bigm_vote_table();
$avant_option = get_option( 'bigm_vote', null );
$avant_votes  = $wpdb->get_results( "SELECT box, electeur, ip_hash, cree FROM $table", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
$admin        = get_current_user_id();
$ip_avant     = $_SERVER['REMOTE_ADDR'] ?? null;

bigm_vote_vider();
// Fin des votes du test : dans 30 jours (une date fixe passerait, et les votes seraient clos).
$fin_essai = wp_date( 'Y-m-d\TH:i', time() + 30 * DAY_IN_SECONDS );
update_option( 'bigm_vote', array_merge( bigm_vote_defauts(), array( 'debut' => '', 'fin' => $fin_essai ) ), false );
$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
$maintenant             = time();
$electeur               = static fn( int $n ): string => 'essai-navigateur-' . str_pad( (string) $n, 6, '0', STR_PAD_LEFT );
$jeton                  = bigm_vote_jeton( $maintenant - 10 );

WP_CLI::log( 'Réglages' );
$r = bigm_vote_reglages();
$ok( 4 === count( $r['boxes'] ) && 3 === count( $r['influenceurs'] ), 'par défaut : 4 box et 3 influenceurs' );
$ok( array( 'i1', 'i1', 'i2', 'i3' ) === array_column( $r['boxes'], 'influenceur' ), 'par défaut : 13familly sur 2 box, Moulay et Adil_mdn sur 1' );
$ok( 'https://www.tiktok.com/@moulaysk' === bigm_vote_lien_reseau( 'tiktok', '@moulaysk' ), 'réseau : un identifiant devient l’adresse du profil' );
$ok( 'https://www.snapchat.com/add/bigm.officiel' === bigm_vote_lien_reseau( 'snapchat', 'bigm.officiel' ), 'réseau : identifiant Snapchat' );
$ok( 'https://www.instagram.com/moulay.sk/' === bigm_vote_lien_reseau( 'instagram', 'http://www.instagram.com/moulay.sk/' ), 'réseau : adresse passée en https' );
$ok( '' === bigm_vote_lien_reseau( 'instagram', 'https://exemple.com/moulay' ), 'réseau : adresse d’un autre site refusée' );
$ok( '' === bigm_vote_lien_reseau( 'tiktok', 'javascript:alert(1)//tiktok.com/' ), 'réseau : adresse piégée refusée' );
$ok( '2026-12-04T12:00' === bigm_vote_date_propre( '2026-12-04 12:00:30' ) && '' === bigm_vote_date_propre( '2026-13-40T12:00' ), 'date : format nettoyé, date impossible refusée' );

$n = bigm_vote_nettoyer( array( 'titre' => '  Nouveau <b>titre</b> ' ), $r );
$ok( 'Nouveau titre' === $n['titre'] && $n['boxes'] === $r['boxes'] && $n['fin'] === $r['fin'], 'nettoyage : seule la clé envoyée change' );
$n = bigm_vote_nettoyer(
	array(
		'influenceurs' => array(
			array( 'id' => 'i1', 'nom' => '13familly', 'tiktok' => '@13familly' ),
			array( 'id' => 'i3', 'nom' => 'Adil_mdn' ),
			array( 'id' => '', 'nom' => 'Nouvelle', 'snapchat' => 'nouvelle.snap' ),
			array( 'id' => 'i9', 'nom' => '' ),
		),
	),
	$r
);
$ok( array( 'i1', 'i3', 'i10' ) === array_column( $n['influenceurs'], 'id' ), 'influenceurs : ligne sans nom retirée, nouvel identifiant jamais déjà porté (i10 après i9)' );
$ok( '' === $n['boxes'][2]['influenceur'] && 'i1' === $n['boxes'][0]['influenceur'], 'influenceur retiré : sa box n’a plus d’influenceur, les autres ne changent pas' );
$ok( 10 === $n['seq'], 'compteur des identifiants avancé' );
$n2 = bigm_vote_nettoyer(
	array(
		'boxes' => array(
			array( 'id' => 'b2', 'nom' => 'Box poulet', 'texte' => '2 burgers', 'influenceur' => 'i10' ),
			array( 'id' => 'b1', 'nom' => 'Box bœuf', 'influenceur' => 'inconnu' ),
			array( 'id' => 'b2', 'nom' => 'Doublon' ),
		),
	),
	$n
);
$ok( array( 'b2', 'b1', 'b11' ) === array_column( $n2['boxes'], 'id' ), 'box : ordre envoyé gardé, identifiant en double remplacé par un neuf' );
$ok( 'i10' === $n2['boxes'][0]['influenceur'] && '' === $n2['boxes'][1]['influenceur'], 'box : influenceur inconnu refusé' );
$ok( 'box-2' === $n2['boxes'][0]['defaut'] && '' === $n2['boxes'][2]['defaut'], 'box : visuel livré gardé par identifiant' );

WP_CLI::log( 'Décompte' );
$pct = bigm_vote_pourcentages( array( 'a' => 1, 'b' => 1, 'c' => 1 ) );
$ok( 100 === array_sum( $pct ) && 34 === max( $pct ), 'pourcentages : la somme fait 100 (34, 33, 33)' );
$ok( array( 'a' => 0, 'b' => 0 ) === bigm_vote_pourcentages( array( 'a' => 0, 'b' => 0 ) ), 'pourcentages : aucun vote' );
$ok( array( 'a', 'c' ) === bigm_vote_gagnants( array( 'a' => 5, 'b' => 2, 'c' => 5 ) ) && array() === bigm_vote_gagnants( array( 'a' => 0 ) ), 'gagnants : égalité, aucun sans vote' );

WP_CLI::log( 'Jeton' );
$ok( 10 === bigm_vote_jeton_age( $jeton, $maintenant ), 'jeton : âge lu' );
$ok( -1 === bigm_vote_jeton_age( ( $maintenant - 10 ) . '.aaaaaaaaaaaaaaaaaaaaaaaa', $maintenant ) && -1 === bigm_vote_jeton_age( 'n-importe-quoi', $maintenant ), 'jeton : faux jeton refusé' );

WP_CLI::log( 'Vote' );
$ok( true === bigm_vote_voter( 'b3', $electeur( 1 ), $jeton, $maintenant ), 'vote enregistré' );
$ok( 'b3' === bigm_vote_choix( bigm_vote_electeur( $electeur( 1 ) ) ), 'choix du navigateur retrouvé' );
$e = bigm_vote_voter( 'b1', $electeur( 1 ), $jeton, $maintenant );
$ok( is_wp_error( $e ) && 'bigm_vote_deja' === $e->get_error_code(), 'second vote du même navigateur refusé' );
$e = bigm_vote_voter( 'b99', $electeur( 2 ), $jeton, $maintenant );
$ok( is_wp_error( $e ) && 'bigm_vote_box' === $e->get_error_code(), 'box inconnue refusée' );
$e = bigm_vote_voter( 'b1', 'court', $jeton, $maintenant );
$ok( is_wp_error( $e ) && 'bigm_vote_electeur' === $e->get_error_code(), 'identifiant de navigateur trop court refusé' );
$e = bigm_vote_voter( 'b1', $electeur( 2 ), bigm_vote_jeton( $maintenant ), $maintenant );
$ok( is_wp_error( $e ) && 'bigm_vote_jeton' === $e->get_error_code(), 'jeton de moins de 2 secondes refusé' );
$e = bigm_vote_voter( 'b1', $electeur( 2 ), bigm_vote_jeton( $maintenant - 13 * HOUR_IN_SECONDS ), $maintenant );
$ok( is_wp_error( $e ) && 'bigm_vote_jeton' === $e->get_error_code(), 'jeton de plus de 12 heures refusé' );
$e = bigm_vote_voter( 'b1', $electeur( 2 ), '', $maintenant );
$ok( is_wp_error( $e ) && 'bigm_vote_jeton' === $e->get_error_code(), 'vote sans jeton refusé' );

bigm_vote_enregistrer_reglages( array( 'limite_ip' => 3 ) );
$ok( true === bigm_vote_voter( 'b1', $electeur( 2 ), $jeton, $maintenant ) && true === bigm_vote_voter( 'b1', $electeur( 3 ), $jeton, $maintenant ), 'autres navigateurs de la même connexion acceptés' );
$e = bigm_vote_voter( 'b1', $electeur( 4 ), $jeton, $maintenant );
$ok( is_wp_error( $e ) && 'bigm_vote_limite' === $e->get_error_code(), 'plafond par connexion atteint : refusé' );
$_SERVER['REMOTE_ADDR'] = '203.0.113.8';
$ok( true === bigm_vote_voter( 'b3', $electeur( 4 ), $jeton, $maintenant ), 'autre connexion : accepté' );
$ok( 40 === strlen( $wpdb->get_var( "SELECT ip_hash FROM $table LIMIT 1" ) ) && ! $wpdb->get_var( "SELECT COUNT(*) FROM $table WHERE ip_hash LIKE '%203.0%'" ), 'adresse IP jamais gardée en clair' ); // phpcs:ignore WordPress.DB.PreparedSQL

WP_CLI::log( 'État public' );
$etat = bigm_vote_etat( $electeur( 1 ), $maintenant );
$ok( $etat['ouvert'] && 'b3' === $etat['choix'] && 4 === $etat['total'] && 2 === $etat['boxes']['b1']['votes'] && 50 === $etat['boxes']['b3']['pct'], 'en direct : décompte et choix rappelé' );
$ok( array() === $etat['gagnants'] && '' !== $etat['jeton'], 'vote ouvert : pas de gagnant annoncé, jeton remis' );
bigm_vote_enregistrer_reglages( array( 'resultats' => 'fin' ) );
$etat = bigm_vote_etat( $electeur( 1 ), $maintenant );
$ok( null === $etat['boxes'] && null === $etat['total'] && 'b3' === $etat['choix'], 'résultats cachés : aucun chiffre avant l’annonce, choix rappelé' );
$fin = bigm_vote_fin_ts();
$ok( $fin_essai === wp_date( 'Y-m-d\TH:i', $fin ), 'fin : date et heure lues à l’heure du site' );
$etat = bigm_vote_etat( '', $fin );
$ok( $etat['termine'] && array( 'b1', 'b3' ) === $etat['gagnants'] && 4 === $etat['total'] && '' === $etat['jeton'], 'à l’heure dite : votes clos, décompte et gagnants (égalité) publiés' );
$ok( ! bigm_vote_termine( $fin - 1 ) && bigm_vote_termine( $fin ), 'clôture à la seconde' );
$e = bigm_vote_voter( 'b2', $electeur( 5 ), bigm_vote_jeton( $fin - 10 ), $fin );
$ok( is_wp_error( $e ) && 'bigm_vote_clos' === $e->get_error_code(), 'vote après la clôture refusé' );
bigm_vote_enregistrer_reglages( array( 'resultats' => 'direct', 'fin' => '' ) );
$ok( 0 === bigm_vote_fin_ts() && ! bigm_vote_termine( $maintenant + YEAR_IN_SECONDS ), 'sans date de fin : votes toujours ouverts' );

WP_CLI::log( 'Box retirée' );
$r = bigm_vote_reglages();
bigm_vote_enregistrer_reglages( array( 'boxes' => array_values( array_filter( $r['boxes'], static fn( $b ): bool => 'b3' !== $b['id'] ) ) ) );
$comptes = bigm_vote_comptes( true );
$ok( ! isset( $comptes['b3'] ) && 2 === array_sum( $comptes ), 'ses votes ne comptent plus' );
bigm_vote_enregistrer_reglages( array( 'boxes' => array_merge( bigm_vote_reglages()['boxes'], array( array( 'nom' => 'Nouvelle box' ) ) ) ) );
$ids = array_column( bigm_vote_reglages()['boxes'], 'id' );
$ok( ! in_array( 'b3', $ids, true ) && 0 === bigm_vote_comptes( true )[ end( $ids ) ], 'une nouvelle box ne reprend ni son identifiant ni ses votes' );
update_option( 'bigm_vote', array_merge( bigm_vote_defauts(), array( 'limite_ip' => 20, 'debut' => '', 'fin' => $fin_essai ) ), false );
delete_transient( 'bigm_vote_comptes' );

WP_CLI::log( 'API REST' );
wp_set_current_user( 0 );
$appel = static function ( string $methode, string $route, array $params = array() ) {
	$req = new WP_REST_Request( $methode, $route );
	foreach ( $params as $k => $v ) {
		$req->set_param( $k, $v );
	}
	return rest_do_request( $req );
};
$rep = $appel( 'GET', '/bigm/v1/vote', array( 'e' => $electeur( 1 ) ) );
$ok( 200 === $rep->get_status() && 'b3' === $rep->get_data()['choix'] && 'no-store, max-age=0' === $rep->get_headers()['Cache-Control'], 'GET vote : état, jamais en cache' );
$avant = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ); // phpcs:ignore WordPress.DB.PreparedSQL
$rep   = $appel( 'POST', '/bigm/v1/vote', array( 'box' => 'b2', 'e' => $electeur( 6 ), 'jeton' => $jeton, 'site' => 'https://robot.example' ) );
$ok( 200 === $rep->get_status() && $avant === (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" ), 'POST avec le champ piège rempli : rien n’est enregistré' ); // phpcs:ignore WordPress.DB.PreparedSQL
$rep = $appel( 'POST', '/bigm/v1/vote', array( 'box' => 'b2', 'e' => $electeur( 6 ), 'jeton' => bigm_vote_jeton( time() - 5 ) ) );
$ok( 200 === $rep->get_status() && 'b2' === $rep->get_data()['choix'] && 1 === $rep->get_data()['boxes']['b2']['votes'], 'POST vote : enregistré, état rendu' );
$rep = $appel( 'POST', '/bigm/v1/vote', array( 'box' => 'b4', 'e' => $electeur( 6 ), 'jeton' => bigm_vote_jeton( time() - 5 ) ) );
$ok( 409 === $rep->get_status() && 'b2' === ( $rep->get_data()['data']['etat']['choix'] ?? '' ), 'POST déjà voté : 409 avec le choix enregistré' );
$ok( in_array( $appel( 'GET', '/bigm/v1/vote/suivi' )->get_status(), array( 401, 403 ), true ) && in_array( $appel( 'POST', '/bigm/v1/vote/reglages', array( 'titre' => 'x' ) )->get_status(), array( 401, 403 ), true ), 'suivi et réglages fermés aux visiteurs' );
wp_set_current_user( $admin );
$suivi = $appel( 'GET', '/bigm/v1/vote/suivi' )->get_data();
$ok( 5 === $suivi['total'] && 4 === count( $suivi['boxes'] ) && 2 === $suivi['connexions'] && 'Moulay' === $suivi['boxes'][2]['influenceur'], 'suivi : total, box, influenceur, connexions' );
$ok( 5 === array_sum( array_map( 'array_sum', $suivi['jours'] ) ), 'suivi : votes par jour' );
$req = new WP_REST_Request( 'POST', '/bigm/v1/vote/reglages' );
$req->set_header( 'Content-Type', 'application/json' );
$req->set_body( wp_json_encode( array( 'titre' => 'Titre par l’API', 'seq' => 1 ) ) );
$rep = rest_do_request( $req );
$ok( 200 === $rep->get_status() && 'Titre par l’API' === bigm_vote_reglages()['titre'] && bigm_vote_reglages()['seq'] >= 4, 'réglages par l’API : modification partielle, compteur protégé' );

WP_CLI::log( 'Page' );
update_option( 'bigm_vote', array_merge( bigm_vote_defauts(), array( 'debut' => '', 'flyer_vote' => '0' ) ), false );
bigm_vote_scripts();
$html = bigm_vote_rendu();
$ok( 4 === substr_count( $html, 'data-bv-box="' ) && 4 === substr_count( $html, 'data-bv-voter' ), '4 box avec leur bouton' );
$ok( str_contains( $html, 'data-bv-trajet' ) && str_contains( $html, 'data-bv-van' ) && 4 === substr_count( $html, 'data-bv-colis' ), 'trajet : carte, van et les 4 box de l’arrêt' );
$ok( wp_script_is( 'bigm-vote-trajet', 'enqueued' ) && wp_script_is( 'bigm-vote-gsap', 'registered' ) && str_contains( (string) wp_scripts()->registered['bigm-vote-gsap']->src, BIGM_VOTE_URL ), 'ligne de temps du trajet et GSAP chargés depuis le site' );
$ok( 7 === substr_count( $html, 'data-bv-etape' ) && str_contains( $html, 'data-panne="' ) && str_contains( $html, 'data-bv-roue-folle' ) && str_contains( $html, 'data-bv-vache' ) && str_contains( $html, 'data-bv-marmotte' ), 'gags : 7 étapes, lieu de la panne, roue, vache, marmotte' );
$ok( 4 === substr_count( $html, 'data-bv-skieur>' ) && 4 === substr_count( $html, 'data-bv-trace ' ) && 2 === substr_count( $html, 'data-bv-skieur-nom>13familly<' ) && ! str_contains( $html, '<image ' ), 'piste : un skieur par box, au nom de son influenceur, visage dessiné sans photo' );
$ok( 2 === substr_count( $html, 'assets/img/logo-campagne.webp' ) && 2 === substr_count( $html, 'alt="Big M × Fuze Tea"' ), 'logo de la campagne en haut du trajet et au-dessus du titre' );
$ok( 2 === substr_count( $html, 'href="https://www.tiktok.com/@13familly"' ) && 1 === substr_count( $html, 'href="https://www.instagram.com/moulay.sk/"' ), 'liens des influenceurs sur leurs box' );
$ok( ! str_contains( $html, 'bv-reseau--snapchat' ) && substr_count( $html, 'class="bv-reseau' ) === substr_count( $html, 'target="_blank" rel="noopener" aria-label="' ) - 0, 'réseau non renseigné : pas d’icône ; liens en nouvel onglet avec un nom' );
$ok( str_contains( $html, 'data-fin="' . bigm_vote_fin_ts() . '"' ) && ! preg_match( '/data-bv-(total|gagnant-titre)[^>]*>[^<]/', $html ), 'date dans la page, aucun chiffre ni gagnant dans le HTML (page en cache)' );
bigm_vote_enregistrer_reglages( array( 'animation' => '0' ) );
$ok( ! str_contains( bigm_vote_rendu(), 'data-bv-trajet' ) && ! str_contains( bigm_vote_rendu(), 'data-bv-revoir' ), 'trajet désactivé : la page ne montre que le vote' );
$image = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'post_status' => 'inherit', 'posts_per_page' => 1, 'fields' => 'ids' ) );
if ( $image ) {
	bigm_vote_enregistrer_reglages( array( 'animation' => '1', 'influenceurs' => array_map( static fn( $i ) => 'i2' === $i['id'] ? array_merge( $i, array( 'photo' => $image[0] ) ) : $i, bigm_vote_reglages()['influenceurs'] ) ) );
	$html = bigm_vote_rendu();
	$ok( 1 === substr_count( $html, '<image href="' ) && str_contains( $html, 'clip-path="url(#bv-tete-3)"' ), 'photo d’un influenceur : elle devient la tête de son skieur (dossard 3)' );
	bigm_vote_enregistrer_reglages( array( 'animation' => '0', 'partenaire' => '' ) );
	$ok( ! str_contains( bigm_vote_rendu(), 'logo-campagne' ), 'sans marque partenaire : pas de logo de campagne' );
	bigm_vote_enregistrer_reglages( array( 'partenaire' => 'Fuze Tea' ) );
}
bigm_vote_enregistrer_reglages( array( 'influenceurs' => array( array( 'id' => 'i1', 'nom' => '13familly', 'snapchat' => 'treize.snap' ) ) ) );
$html = bigm_vote_rendu();
$ok( 2 === substr_count( $html, 'href="https://www.snapchat.com/add/treize.snap"' ) && 2 === substr_count( $html, 'class="bv-inf"' ), 'Snapchat renseigné : icône ajoutée ; box sans influenceur : pas de pastille' );

WP_CLI::log( 'Ouverture programmée' );
update_option( 'bigm_vote', bigm_vote_defauts(), false );
delete_transient( 'bigm_vote_comptes' );
$debut = bigm_vote_debut_ts();
$ok( '2026-12-04 12:00' === wp_date( 'Y-m-d H:i', $debut ) && '2026-12-07 12:00' === wp_date( 'Y-m-d H:i', bigm_vote_fin_ts() ), 'par défaut : ouverture vendredi 4 décembre 2026 à 12 h, fin lundi 7 à 12 h' );
$ok( ! bigm_vote_commence( $debut - 1 ) && bigm_vote_commence( $debut ), 'ouverture à la seconde' );
$etat = bigm_vote_etat( $electeur( 1 ), $debut - 60 );
$ok( false === $etat['commence'] && false === $etat['ouvert'] && '' === $etat['jeton'] && null === $etat['boxes'] && null === $etat['total'] && $debut === $etat['debut'], 'avant l’ouverture : ni jeton ni chiffre, date d’ouverture donnée' );
$e = bigm_vote_voter( 'b1', $electeur( 40 ), bigm_vote_jeton( $debut - 70 ), $debut - 60 );
$ok( is_wp_error( $e ) && 'bigm_vote_pas_ouvert' === $e->get_error_code(), 'vote avant l’ouverture refusé' );
$etat = bigm_vote_etat( '', $debut + 5 );
$ok( true === $etat['commence'] && true === $etat['ouvert'] && '' !== $etat['jeton'] && is_array( $etat['boxes'] ), 'à l’heure dite : vote ouvert' );
if ( time() < $debut ) {
	$html = bigm_vote_rendu();
	$ok( str_contains( $html, 'data-bv-attente' ) && str_contains( $html, 'data-debut="' . $debut . '"' ) && 4 === substr_count( $html, 'data-bv-rebours-' ) - 1 && str_contains( $html, 'assets/img/flyer.webp' ), 'écran d’attente : flyer et compte à rebours (jours, heures, minutes, secondes)' );
	$ok( ! str_contains( $html, 'data-bv-box' ) && ! str_contains( $html, 'data-bv-scene' ) && ! str_contains( $html, 'box-1' ) && ! str_contains( $html, '13familly' ), 'écran d’attente : ni trajet, ni box, ni influenceur dans le HTML' );
	$ok( str_contains( $html, 'Rendez-vous <strong>' . bigm_vote_date_texte( $debut ) . '</strong>' ) && 1 === substr_count( $html, '<h1' ), 'écran d’attente : date en toutes lettres, un seul titre principal' );
	bigm_vote_planifier_ouverture();
	$ok( $debut === wp_next_scheduled( 'bigm_vote_ouverture' ), 'vidage du cache planifié à l’heure de l’ouverture' );
	$_GET['apercu'] = '1';
	$ok( str_contains( bigm_vote_rendu(), 'data-bv-box' ) && str_contains( bigm_vote_rendu(), 'bv-apercu' ), 'aperçu d’un administrateur : la page ouverte, avec un bandeau' );
	wp_set_current_user( 0 );
	$ok( str_contains( bigm_vote_rendu(), 'data-bv-attente' ), 'aperçu refusé à un visiteur' );
	wp_set_current_user( $admin );
	unset( $_GET['apercu'] );
}
bigm_vote_enregistrer_reglages( array( 'debut' => '' ) );
$html = bigm_vote_rendu();
$vote = explode( 'id="vote"', $html )[1];
$ok( ! str_contains( $html, 'data-bv-attente' ) && str_contains( $html, 'data-bv-box' ) && str_contains( $vote, 'class="bv-flyer"' ) && ! str_contains( $vote, 'logo-campagne.webp' ), 'sans date d’ouverture : page ouverte, flyer au-dessus du titre du vote (à la place du logo)' );
$ok( false === wp_next_scheduled( 'bigm_vote_ouverture' ), 'date retirée : plus de vidage planifié' );
bigm_vote_enregistrer_reglages( array( 'flyer_vote' => '0' ) );
$vote = explode( 'id="vote"', bigm_vote_rendu() )[1];
$ok( ! str_contains( $vote, 'class="bv-flyer"' ) && str_contains( $vote, 'logo-campagne.webp' ), 'case décochée : le logo de la campagne revient au-dessus du titre' );

WP_CLI::log( 'Popup de la page d’accueil' );
update_option( 'bigm_vote', array_merge( bigm_vote_defauts(), array( 'debut' => '', 'fin' => $fin_essai ) ), false );
$r = bigm_vote_reglages();
$ok( '1' === $r['popup'] && 1 === $r['popup_jours'] && 0 === $r['popup_image'], 'par défaut : popup montrée, au plus une fois par jour, affiche livrée' );
$n = bigm_vote_nettoyer( array( 'popup' => '0', 'popup_jours' => '45', 'popup_alt' => '<b>Affiche</b>', 'popup_image' => 'abc' ), $r );
$ok( '0' === $n['popup'] && 30 === $n['popup_jours'] && 'Affiche' === $n['popup_alt'] && 0 === $n['popup_image'] && $r['titre'] === $n['titre'], 'réglages de la popup nettoyés (30 jours au plus), le reste ne change pas' );
$ok( 0 === bigm_vote_nettoyer( array( 'popup_jours' => '-2' ), $r )['popup_jours'], 'popup : 0 jour = une fois par visite' );
$page_essai    = (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Vote (essai de la popup)' ) );
$avant_accueil = get_option( 'show_on_front' );
bigm_vote_enregistrer_reglages( array( 'page' => $page_essai ) );
update_option( 'show_on_front', 'posts' );
query_posts( array() );
$ok( is_front_page() && bigm_vote_popup_active(), 'page d’accueil pendant le vote : popup imprimée' );
ob_start();
bigm_vote_popup_pied();
$html = (string) ob_get_clean();
$ok( str_starts_with( $html, '<template data-bvp' ) && wp_script_is( 'bigm-vote-popup', 'enqueued' ) && wp_style_is( 'bigm-vote-popup', 'enqueued' ), 'popup dans un modèle (rien de chargé avant l’ouverture), style et script en fin de page' );
$ok( str_contains( $html, 'href="' . esc_url( get_permalink( $page_essai ) ) . '"' ) && str_contains( $html, 'assets/img/popup.webp' ) && str_contains( $html, 'popup-720.webp 720w' ), 'l’affiche livrée, en lien vers la page du vote' );
$ok( str_contains( $html, 'data-fin="' . bigm_vote_fin_ts() . '"' ) && str_contains( $html, 'data-debut="0"' ) && str_contains( $html, 'data-jours="1"' ), 'dates du vote et délai dans le HTML (page en cache, le script décide)' );
$ok( str_contains( $html, 'aria-labelledby="bvp-titre"' ) && str_contains( $html, 'aria-label="Fermer"' ) && str_contains( $html, 'alt="Snow Trip, Big M × Fuze Tea' ), 'popup : titre, bouton Fermer et texte de l’affiche pour les lecteurs d’écran' );
$_GET['elementor-preview'] = '1';
$ok( ! bigm_vote_popup_active(), 'pas dans l’éditeur d’Elementor' );
unset( $_GET['elementor-preview'] );
bigm_vote_enregistrer_reglages( array( 'popup' => '0' ) );
$ok( ! bigm_vote_popup_active(), 'case décochée : pas de popup' );
bigm_vote_enregistrer_reglages( array( 'popup' => '1', 'fin' => wp_date( 'Y-m-d\TH:i', time() - HOUR_IN_SECONDS ) ) );
$ok( ! bigm_vote_popup_active(), 'vote terminé : plus de popup' );
bigm_vote_enregistrer_reglages( array( 'fin' => $fin_essai ) );
query_posts( array( 'page_id' => $page_essai ) );
$ok( ! is_front_page() && ! bigm_vote_popup_active(), 'autres pages : pas de popup' );
wp_reset_query();
update_option( 'show_on_front', $avant_accueil );
wp_delete_post( $page_essai, true );
$ok( ! bigm_vote_popup_active(), 'page du vote supprimée : pas de popup' );

// Remise en état.
bigm_vote_vider();
foreach ( $avant_votes as $ligne ) {
	$wpdb->insert( $table, $ligne );
}
if ( null === $avant_option ) {
	delete_option( 'bigm_vote' );
} else {
	update_option( 'bigm_vote', $avant_option, false );
}
delete_transient( 'bigm_vote_comptes' );
bigm_vote_planifier_ouverture();
if ( null === $ip_avant ) {
	unset( $_SERVER['REMOTE_ADDR'] );
} else {
	$_SERVER['REMOTE_ADDR'] = $ip_avant;
}

if ( $echecs ) {
	WP_CLI::error( "$echecs vérification(s) en échec." );
}
WP_CLI::success( 'Vote des Box : toutes les vérifications passent.' );
