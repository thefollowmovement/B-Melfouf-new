<?php
/**
 * Test de la mesure d'audience sans cookie (bigm-core/inc/audience.php) :
 *
 *   wp eval-file tests/wp/test-bigm-audience.php --user=<administrateur>
 *
 * Écrit des lignes d'essai datées de 2001 et les efface à la fin.
 *
 * @package BigM\Tests
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( "À lancer avec wp eval-file.\n" );
}
if ( ! function_exists( 'bigm_audience_enregistrer' ) ) {
	WP_CLI::error( 'Il faut bigm-core 0.17 ou plus.' );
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
$t     = bigm_audience_tables();
$jour  = '2001-03-14';
$ts    = (int) ( new DateTimeImmutable( $jour . ' 15:30:00', wp_timezone() ) )->getTimestamp();
$ua    = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';
$sel   = get_option( 'bigm_audience_sel' );
$vider = static function () use ( $wpdb, $t ): void {
	$wpdb->query( "DELETE FROM {$t['vues']} WHERE jour < '2002-01-01'" ); // phpcs:ignore WordPress.DB.PreparedSQL
	$wpdb->query( "DELETE FROM {$t['pub']} WHERE jour < '2002-01-01'" ); // phpcs:ignore WordPress.DB.PreparedSQL
};
$vider();

WP_CLI::log( 'Tables et réglage' );
$ok( $t['vues'] === $wpdb->get_var( "SHOW TABLES LIKE '{$t['vues']}'" ) && $t['pub'] === $wpdb->get_var( "SHOW TABLES LIKE '{$t['pub']}'" ), 'tables créées' ); // phpcs:ignore WordPress.DB.PreparedSQL
$ok( bigm_audience_active(), 'mesure active par défaut' );

WP_CLI::log( 'Provenance et chemins' );
$ok( 'google' === bigm_audience_source( 'https://www.google.fr/' ) && 'instagram' === bigm_audience_source( 'https://l.instagram.com/?u=x' ) && 'facebook' === bigm_audience_source( 'https://m.facebook.com/' ), 'moteurs et réseaux reconnus' );
$ok( 'direct' === bigm_audience_source( '' ) && 'lemonde.fr' === bigm_audience_source( 'https://www.lemonde.fr/article' ) && 'newsletter' === bigm_audience_source( 'https://www.google.fr/', 'newsletter' ), 'accès direct, autre site, utm_source prioritaire' );
$ok( '/carte/burgers/' === bigm_audience_chemin( '/carte/burgers/?x=1#top' ) && '/' === bigm_audience_chemin( '' ), 'chemin sans paramètres' );
$ok( bigm_audience_robot( 'Googlebot/2.1' ) && bigm_audience_robot( 'Mozilla/5.0 Chrome-Lighthouse' ) && bigm_audience_robot( '' ) && ! bigm_audience_robot( $ua ), 'robots écartés' );

WP_CLI::log( 'Vues' );
$v1 = str_repeat( 'a', 16 );
$ok( bigm_audience_enregistrer( array( 't' => 'vue', 'v' => $v1, 'p' => '/', 'ty' => 'accueil', 'r' => 'https://www.google.fr/', 'l' => 390 ), '203.0.113.5', $ua, $ts ), 'vue enregistrée' );
$ligne = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t['vues']} WHERE vue = %s", $v1 ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
$ok( $ligne && 'mobile' === $ligne['appareil'] && 'google' === $ligne['source'] && '1' === $ligne['entree'] && $jour === $ligne['jour'] && '15' === $ligne['heure'], 'appareil, provenance, entrée, jour et heure' );
$ok( $ligne && 16 === strlen( $ligne['visiteur'] ) && ! str_contains( implode( '|', $ligne ), '203.0.113' ), 'adresse IP jamais gardée' );
bigm_audience_enregistrer( array( 't' => 'vue', 'v' => str_repeat( 'b', 16 ), 'p' => '/carte/', 'ty' => 'carte', 'r' => home_url( '/' ), 'l' => 390 ), '203.0.113.5', $ua, $ts + 60 );
bigm_audience_enregistrer( array( 't' => 'vue', 'v' => str_repeat( 'c', 16 ), 'p' => '/', 'ty' => 'accueil', 'r' => '', 'l' => 1440 ), '198.51.100.9', 'Mozilla/5.0 (Windows NT 10.0) Chrome/130', $ts + 120 );
$ok( ! bigm_audience_enregistrer( array( 't' => 'vue', 'v' => str_repeat( 'd', 16 ), 'p' => '/' ), '203.0.113.5', 'Googlebot', $ts ), 'robot : rien' );
$ok( ! bigm_audience_enregistrer( array( 't' => 'vue', 'v' => 'court', 'p' => '/' ), '203.0.113.5', $ua, $ts ), 'identifiant de vue invalide : rien' );
$visiteurs = $wpdb->get_col( "SELECT visiteur FROM {$t['vues']} WHERE jour = '$jour' ORDER BY id" ); // phpcs:ignore WordPress.DB.PreparedSQL
$ok( 3 === count( $visiteurs ) && $visiteurs[0] === $visiteurs[1] && $visiteurs[0] !== $visiteurs[2], 'même personne le même jour reconnue, une autre distincte' );
$ok( '0' === $wpdb->get_var( "SELECT entree FROM {$t['vues']} WHERE vue = '" . str_repeat( 'b', 16 ) . "'" ), 'page suivante de la visite : pas une entrée' ); // phpcs:ignore WordPress.DB.PreparedSQL

WP_CLI::log( 'Durée' );
bigm_audience_enregistrer( array( 't' => 'fin', 'v' => $v1, 's' => 40 ), '203.0.113.5', $ua, $ts + 50 );
bigm_audience_enregistrer( array( 't' => 'fin', 'v' => $v1, 's' => 25 ), '203.0.113.5', $ua, $ts + 60 );
$ok( '40' === $wpdb->get_var( $wpdb->prepare( "SELECT duree FROM {$t['vues']} WHERE vue = %s", $v1 ) ), 'la plus longue durée gardée' ); // phpcs:ignore WordPress.DB.PreparedSQL
bigm_audience_enregistrer( array( 't' => 'fin', 'v' => $v1, 's' => 99999 ), '203.0.113.5', $ua, $ts + 70 );
$ok( '1800' === $wpdb->get_var( $wpdb->prepare( "SELECT duree FROM {$t['vues']} WHERE vue = %s", $v1 ) ), 'durée plafonnée à 30 min' ); // phpcs:ignore WordPress.DB.PreparedSQL

WP_CLI::log( 'Emplacements' );
bigm_audience_enregistrer( array( 't' => 'affichage', 'e' => array( 'Slider Accueil · Deliveroo', 'Slider Accueil · Deliveroo', 'Popup accueil · Fuze Tea' ) ), '203.0.113.5', $ua, $ts );
bigm_audience_enregistrer( array( 't' => 'affichage', 'e' => array( 'Slider Accueil · Deliveroo' ) ), '198.51.100.9', $ua, $ts );
bigm_audience_enregistrer( array( 't' => 'clic', 'e' => array( 'Slider Accueil · Deliveroo' ) ), '198.51.100.9', $ua, $ts );
$pub = $wpdb->get_row( "SELECT affichages, clics FROM {$t['pub']} WHERE jour = '$jour' AND emplacement = 'Slider Accueil · Deliveroo'", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
$ok( $pub && '2' === $pub['affichages'] && '1' === $pub['clics'], 'affichages (un par page) et clics comptés' );

WP_CLI::log( 'Chiffres' );
$s = bigm_audience_stats( $jour, $jour );
$ok( 3 === $s['vues'] && 2 === $s['visites'] && 2 === $s['visiteurs'] && 1.5 === (float) $s['pages_par_visite'], 'vues, visites, visiteurs, pages par visite' );
$ok( 900 === $s['duree_visite'] && 1800 === $s['duree_page'], 'temps par visite et par page' );
$src = array_column( $s['sources'], 'visites', 'source' );
$ok( '1' === (string) ( $src['google'] ?? '' ) && '1' === (string) ( $src['direct'] ?? '' ), 'provenances des visites (Google, accès direct)' );
$ok( '/' === $s['pages'][0]['chemin'] && '2' === (string) $s['pages'][0]['vues'], 'pages les plus vues' );
$ok( 'Slider Accueil · Deliveroo' === $s['emplacements'][0]['emplacement'], 'emplacements dans les chiffres' );

WP_CLI::log( 'Détail d’une provenance' );
bigm_audience_enregistrer( array( 't' => 'vue', 'v' => str_repeat( 'f', 16 ), 'p' => '/carte/', 'ty' => 'carte', 'r' => 'https://www.jeuxvideo.com/forums/42-51-12345-1-0-1-0-ou-manger.htm?page=2#ancre', 'l' => 390 ), '192.0.2.4', $ua, $ts );
bigm_audience_enregistrer( array( 't' => 'vue', 'v' => str_repeat( 'd', 16 ), 'p' => '/', 'ty' => 'accueil', 'r' => '', 'u' => 'fb', 'l' => 390 ), '192.0.2.5', $ua, $ts );
bigm_audience_enregistrer( array( 't' => 'vue', 'v' => str_repeat( 'b0', 8 ), 'p' => '/carte/burgers/', 'ty' => 'categorie', 'r' => 'https://m.facebook.com/', 'l' => 390 ), '192.0.2.6', $ua, $ts );
$ok( 'jeuxvideo.com/forums/42-51-12345-1-0-1-0-ou-manger.htm' === $wpdb->get_var( "SELECT referent FROM {$t['vues']} WHERE vue = '" . str_repeat( 'f', 16 ) . "'" ), 'page d’origine gardée, sans paramètres ni ancre' ); // phpcs:ignore WordPress.DB.PreparedSQL
$ok( '' === (string) $wpdb->get_var( "SELECT referent FROM {$t['vues']} WHERE vue = '" . str_repeat( 'd', 16 ) . "'" ), 'lien de campagne sans page d’avant : pas de page d’origine' ); // phpcs:ignore WordPress.DB.PreparedSQL
$ok( 'facebook' === bigm_audience_source( '', 'fb' ) && 'instagram' === bigm_audience_source( '', 'ig' ) && array( 'facebook', 'fb', 'meta', 'facebook.com' ) === bigm_audience_alias_de( 'fb' ), 'utm_source=fb / ig ramenés à Facebook / Instagram' );
$det = bigm_audience_detail_source( $jour, $jour, 'jeuxvideo.com' );
$ok( 1 === $det['visites'] && '/carte/' === $det['arrivees'][0]['chemin'] && 'jeuxvideo.com/forums/42-51-12345-1-0-1-0-ou-manger.htm' === $det['origines'][0]['referent'], 'détail d’un site : page d’arrivée et page d’origine' );
$wpdb->update( $t['vues'], array( 'source' => 'fb' ), array( 'vue' => str_repeat( 'd', 16 ) ) ); // ligne enregistrée avant 0.17.2
$det = bigm_audience_detail_source( $jour, $jour, 'facebook' );
$chemins = array_column( $det['arrivees'], 'chemin' );
sort( $chemins );
$ok( 2 === $det['visites'] && array( '/', '/carte/burgers/' ) === $chemins, 'Facebook : anciennes lignes « fb » comprises' );
$src = array_column( bigm_audience_stats( $jour, $jour )['sources'], 'visites', 'source' );
$ok( 2 === ( $src['facebook'] ?? 0 ) && ! isset( $src['fb'] ), 'provenances : fb et facebook réunis' );
$wpdb->query( "DELETE FROM {$t['vues']} WHERE vue IN ('" . str_repeat( 'f', 16 ) . "','" . str_repeat( 'd', 16 ) . "','" . str_repeat( 'b0', 8 ) . "')" ); // phpcs:ignore WordPress.DB.PreparedSQL

WP_CLI::log( 'Restaurants' );
$resto = wp_insert_post( array( 'post_type' => 'tfmsl_store', 'post_status' => 'publish', 'post_title' => 'Resto audience test' ) );
bigm_audience_enregistrer( array( 't' => 'vue', 'v' => str_repeat( 'e', 16 ), 'p' => '/restaurants/test/', 'ty' => 'restaurant', 'o' => $resto, 'r' => 'https://www.instagram.com/', 'l' => 390 ), '203.0.113.5', $ua, $ts );
bigm_audience_enregistrer( array( 't' => 'fin', 'v' => str_repeat( 'e', 16 ), 's' => 30 ), '203.0.113.5', $ua, $ts + 30 );
$events = $wpdb->prefix . 'tfmsl_events';
$avec_sl = $events === $wpdb->get_var( "SHOW TABLES LIKE '$events'" ); // phpcs:ignore WordPress.DB.PreparedSQL
if ( $avec_sl ) {
	foreach ( array( 'pageview', 'pageview', 'click_order' ) as $type ) {
		$wpdb->insert( $events, array( 'post_id' => $resto, 'event_type' => $type, 'created_at' => $jour . ' 15:31:00', 'ip_hash' => '' ) );
	}
}
$r = bigm_audience_restaurants( $jour, $jour )[ $resto ] ?? array();
$ok( 1 === ( $r['visiteurs'] ?? 0 ) && 30 === ( $r['duree'] ?? 0 ) && array( 'instagram' => 1 ) === ( $r['sources'] ?? array() ), 'restaurant : visiteurs, temps et provenance de la fiche' );
if ( $avec_sl ) {
	$ok( 2 === $r['fiche'] && 1 === $r['commande'] && 1 === $r['actions'], 'restaurant : vues et clics de StoreLocatore' );
	$wpdb->query( $wpdb->prepare( "DELETE FROM $events WHERE post_id = %d", $resto ) ); // phpcs:ignore WordPress.DB.PreparedSQL
}
$ok( 1 === count( bigm_audience_restaurants( $jour, $jour, $resto ) ), 'un seul restaurant' );
$cols = apply_filters( 'tfmsl_dashboard_store_columns', array(), 3650, array( $resto ) );
$ok( isset( $cols['bigm_visiteurs']['values'], $cols['bigm_temps'] ), 'tableau de bord de StoreLocatore : colonnes Visiteurs et Temps moyen' );
$pan = apply_filters( 'tfmsl_dashboard_panels', array(), 30, 0 );
$ok( 1 === count( $pan ) && 4 === count( $pan[0]['kpis'] ) && str_contains( $pan[0]['link']['url'], 'bigm-audience' ), 'tableau de bord de StoreLocatore : encart Audience du site' );
$pan = apply_filters( 'tfmsl_dashboard_panels', array(), 30, $resto );
$ok( 1 === count( $pan ) && str_contains( $pan[0]['title'], 'fiche' ), 'tableau de bord filtré sur un restaurant : audience de la fiche' );
wp_delete_post( $resto, true );

WP_CLI::log( 'API' );
wp_set_current_user( 0 );
$ok( in_array( rest_do_request( new WP_REST_Request( 'GET', '/bigm/v1/audience/stats' ) )->get_status(), array( 401, 403 ), true ), 'chiffres fermés aux visiteurs' );
$req = new WP_REST_Request( 'POST', '/bigm/v1/audience' );
$req->set_body( wp_json_encode( array( 't' => 'bidon' ) ) );
$ok( 204 === rest_do_request( $req )->get_status(), 'POST public : 204 sans rien renvoyer' );
wp_set_current_user( (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] );
$req = new WP_REST_Request( 'GET', '/bigm/v1/audience/stats' );
$req->set_param( 'debut', $jour );
$req->set_param( 'fin', $jour );
$rep = rest_do_request( $req );
$ok( 200 === $rep->get_status() && 4 === $rep->get_data()['vues'], 'chiffres d’une période pour un administrateur' );

WP_CLI::log( 'Tableau de bord et widget' );
$tb = bigm_audience_tableau( 7 );
$ok( 7 === count( $tb['par_jour'] ) && 24 === count( $tb['heures'] ) && isset( $tb['totaux']['visiteurs'], $tb['precedent']['debut'] ), 'tableau : un point par jour, 24 heures, période précédente' );
$ok( wp_date( 'Y-m-d', strtotime( $tb['debut'] . ' 12:00' ) - DAY_IN_SECONDS ) === $tb['precedent']['fin'] && 7 === (int) round( ( strtotime( $tb['precedent']['fin'] ) - strtotime( $tb['precedent']['debut'] ) ) / DAY_IN_SECONDS ) + 1, 'période précédente : les 7 jours juste avant' );
ob_start();
bigm_audience_page();
$page = (string) ob_get_clean();
$ok( str_contains( $page, 'id="bigm-aud"' ) && wp_script_is( 'bigm-audience-admin', 'enqueued' ) && wp_style_is( 'bigm-audience-admin', 'enqueued' ), 'page Audience : conteneur, script et style' );
ob_start();
bigm_audience_widget();
$w = (string) ob_get_clean();
$ok( str_contains( $w, 'Visiteurs aujourd’hui' ) && 7 === substr_count( $w, 'bigm-audw__barre"' ) && str_contains( $w, 'page=bigm-audience' ), 'widget : aujourd’hui, 7 jours, lien vers le tableau de bord' );
$req = new WP_REST_Request( 'GET', '/bigm/v1/audience/source' );
$req->set_param( 'source', 'direct' );
$rep = rest_do_request( $req );
$ok( 200 === $rep->get_status() && 'Accès direct' === $rep->get_data()['nom'], 'API du panneau : détail d’une provenance' );
wp_set_current_user( 0 );
$ok( in_array( rest_do_request( $req )->get_status(), array( 401, 403 ), true ), 'API du panneau fermée aux visiteurs' );
wp_set_current_user( (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] );

WP_CLI::log( 'Sel du jour' );
$h1 = bigm_audience_visiteur( '2001-03-14', '203.0.113.5', $ua );
$h2 = bigm_audience_visiteur( '2001-03-15', '203.0.113.5', $ua );
$ok( $h1 !== $h2 && '2001-03-15' === get_option( 'bigm_audience_sel' )['jour'], 'nouveau sel chaque jour : visiteur non reconnu le lendemain' );

WP_CLI::log( 'Ménage' );
bigm_audience_menage();
$ok( '0' === $wpdb->get_var( "SELECT COUNT(*) FROM {$t['vues']} WHERE jour < '2002-01-01'" ), 'données de plus de 13 mois effacées' ); // phpcs:ignore WordPress.DB.PreparedSQL

$vider();
if ( is_array( $sel ) ) {
	update_option( 'bigm_audience_sel', $sel, true );
} else {
	delete_option( 'bigm_audience_sel' );
}
if ( $echecs ) {
	WP_CLI::error( "$echecs vérification(s) en échec." );
}
WP_CLI::success( 'Audience : toutes les vérifications passent.' );
