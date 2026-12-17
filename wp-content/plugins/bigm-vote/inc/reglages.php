<?php
/**
 * Réglages du vote : textes, date du résultat, box (visuel, nom, influenceur) et influenceurs
 * (photo, TikTok, Instagram, Snapchat). Un seul nettoyage pour l'écran d'administration et
 * l'API REST (bigm_vote_nettoyer()).
 *
 * @package BigM\Vote
 */

defined( 'ABSPATH' ) || exit;

/**
 * Réglages par défaut : la campagne Fuze Tea × Big M « Box du peuple » (décembre 2026).
 *
 * @return array<string, mixed>
 */
function bigm_vote_defauts(): array {
	return array(
		'titre'        => 'Votez pour la prochaine Box du peuple',
		'accroche'     => '3 influenceurs, 1 van et 4 box : ils ont quitté Paris pour Tignes, avec un arrêt chez Big M Chambéry. À vous de choisir la box qui gagne.',
		'partenaire'   => 'Fuze Tea',
		'logo'         => 0,
		// Heure de Paris (fuseau du site). Avant « debut », la page ne montre qu'un écran d'attente
		// (flyer et compte à rebours) ; à « fin », les votes se ferment et la box gagnante est annoncée.
		'debut'        => '2026-12-04T12:00',
		'fin'          => '2026-12-07T12:00',
		'attente_titre' => 'Snow Trip : départ imminent',
		'attente_texte' => '3 influenceurs, 1 van, 4 box : le trajet jusqu’à Tignes et le vote de la Box du peuple ouvrent ici.',
		// Flyer de la campagne (format 2:1) : image de la médiathèque, sinon celui livré avec l'extension.
		'flyer'        => 0,
		'flyer_alt'    => 'Snow Trip, 3 jours au sommet : Moulay, 13’Family et Adil à Tignes, avec Big M et Fuze Tea.',
		'flyer_vote'   => '1',
		// Popup de la page d'accueil vers la page du vote, de l'ouverture à la fin du vote.
		'popup'        => '1',
		'popup_image'  => 0,
		'popup_alt'    => 'Snow Trip, Big M × Fuze Tea : vote pour ta box préférée, Box 1 Duo Chicken, Box 2 Long Chicken, Box 3 Wrap Galette ou Box 4 Double Wrap.',
		// Jours avant de remontrer la popup au même navigateur (0 : à chaque nouvelle visite).
		'popup_jours'  => 1,
		// direct : pourcentages visibles après avoir voté ; fin : seulement à l'annonce.
		'resultats'    => 'direct',
		'animation'    => '1',
		'limite_ip'    => 20,
		'page'         => 0,
		'suivre_texte' => 'Suivez l’aventure sur Snapchat',
		'suivre_url'   => 'https://www.snapchat.com/add/bigm.officiel',
		'restaurant'   => '/restaurants/chambery/',
		'mentions'     => "Pour votre santé, mangez au moins cinq fruits et légumes par jour et pratiquez une activité physique régulière.\n© 2026 DP Beverages. Fuze Tea est une marque déposée de DP Beverages. Coca-Cola Europacific Partners France SAS - Issy-les-Moulineaux - RCS Nanterre 343 688 016.",
		'seq'          => 4,
		'boxes'        => array(
			array( 'id' => 'b1', 'nom' => 'Box 1', 'texte' => '', 'image' => 0, 'defaut' => 'box-1', 'influenceur' => 'i1' ),
			array( 'id' => 'b2', 'nom' => 'Box 2', 'texte' => '', 'image' => 0, 'defaut' => 'box-2', 'influenceur' => 'i1' ),
			array( 'id' => 'b3', 'nom' => 'Box 3', 'texte' => '', 'image' => 0, 'defaut' => 'box-3', 'influenceur' => 'i2' ),
			array( 'id' => 'b4', 'nom' => 'Box 4', 'texte' => '', 'image' => 0, 'defaut' => 'box-4', 'influenceur' => 'i3' ),
		),
		'influenceurs' => array(
			array( 'id' => 'i1', 'nom' => '13familly', 'photo' => 0, 'tiktok' => 'https://www.tiktok.com/@13familly', 'instagram' => 'https://www.instagram.com/13familly/', 'snapchat' => '' ),
			array( 'id' => 'i2', 'nom' => 'Moulay', 'photo' => 0, 'tiktok' => 'https://www.tiktok.com/@moulaysk', 'instagram' => 'https://www.instagram.com/moulay.sk/', 'snapchat' => '' ),
			array( 'id' => 'i3', 'nom' => 'Adil_mdn', 'photo' => 0, 'tiktok' => 'https://www.tiktok.com/@adilmdn', 'instagram' => 'https://www.instagram.com/adil_mddn/', 'snapchat' => '' ),
		),
	);
}

/**
 * Réglages enregistrés, complétés par les valeurs par défaut.
 *
 * @return array<string, mixed>
 */
function bigm_vote_reglages(): array {
	$defauts = bigm_vote_defauts();
	$r       = get_option( 'bigm_vote', array() );
	$r       = array_merge( $defauts, is_array( $r ) ? $r : array() );
	foreach ( array( 'boxes', 'influenceurs' ) as $liste ) {
		$r[ $liste ] = array_values( array_filter( (array) $r[ $liste ], 'is_array' ) );
	}
	return (array) apply_filters( 'bigm_vote_reglages', $r );
}

/**
 * Adresse d'un réseau social nettoyée : https seulement, sur le domaine du réseau. Un identifiant
 * seul (« @moulaysk ») devient l'adresse du profil.
 *
 * @param string $reseau tiktok, instagram ou snapchat.
 * @param mixed  $valeur Adresse ou identifiant saisi.
 */
function bigm_vote_lien_reseau( string $reseau, $valeur ): string {
	$v = trim( (string) $valeur );
	if ( '' === $v ) {
		return '';
	}
	$domaines = array(
		'tiktok'    => array( 'tiktok.com', 'https://www.tiktok.com/@%s' ),
		'instagram' => array( 'instagram.com', 'https://www.instagram.com/%s/' ),
		'snapchat'  => array( 'snapchat.com', 'https://www.snapchat.com/add/%s' ),
	);
	if ( ! isset( $domaines[ $reseau ] ) ) {
		return '';
	}
	if ( ! preg_match( '#^https?://#i', $v ) ) {
		if ( str_contains( $v, '.com/' ) ) {
			$v = 'https://' . ltrim( $v, '/' );
		} else {
			$identifiant = preg_replace( '/[^A-Za-z0-9._-]/', '', ltrim( $v, '@' ) );
			return '' === $identifiant ? '' : sprintf( $domaines[ $reseau ][1], $identifiant );
		}
	}
	$v    = esc_url_raw( preg_replace( '#^http://#i', 'https://', $v ), array( 'https' ) );
	$hote = strtolower( (string) wp_parse_url( $v, PHP_URL_HOST ) );
	$ok   = $hote === $domaines[ $reseau ][0] || str_ends_with( $hote, '.' . $domaines[ $reseau ][0] );
	return $ok ? $v : '';
}

/**
 * Date et heure locales « AAAA-MM-JJTHH:MM », ou chaîne vide.
 *
 * @param mixed $valeur Saisie.
 */
function bigm_vote_date_propre( $valeur ): string {
	$v = str_replace( ' ', 'T', trim( (string) $valeur ) );
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/', $v, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || (int) $m[4] > 23 || (int) $m[5] > 59 ) {
		return '';
	}
	return "$m[1]-$m[2]-$m[3]T$m[4]:$m[5]";
}

/**
 * Nettoie des réglages envoyés (formulaire ou API) et les pose sur les réglages actuels : seules
 * les clés envoyées changent. Les listes (boxes, influenceurs) sont remplacées en entier ; une
 * ligne sans nom est retirée, une ligne sans identifiant en reçoit un nouveau (jamais réutilisé,
 * pour que les votes d'une box supprimée ne passent pas à une autre).
 *
 * @param array<string, mixed> $in      Réglages envoyés.
 * @param array<string, mixed> $actuels Réglages actuels.
 * @return array<string, mixed>
 */
function bigm_vote_nettoyer( array $in, array $actuels ): array {
	$r = $actuels;
	foreach ( array( 'titre', 'partenaire', 'suivre_texte', 'attente_titre', 'flyer_alt', 'popup_alt' ) as $cle ) {
		if ( isset( $in[ $cle ] ) ) {
			$r[ $cle ] = sanitize_text_field( (string) $in[ $cle ] );
		}
	}
	foreach ( array( 'accroche', 'mentions', 'attente_texte' ) as $cle ) {
		if ( isset( $in[ $cle ] ) ) {
			$r[ $cle ] = sanitize_textarea_field( (string) $in[ $cle ] );
		}
	}
	foreach ( array( 'debut', 'fin' ) as $cle ) {
		if ( isset( $in[ $cle ] ) ) {
			$r[ $cle ] = bigm_vote_date_propre( $in[ $cle ] );
		}
	}
	foreach ( array( 'flyer_vote', 'popup' ) as $cle ) {
		if ( isset( $in[ $cle ] ) ) {
			$r[ $cle ] = in_array( $in[ $cle ], array( '1', 1, true, 'true', 'on' ), true ) ? '1' : '0';
		}
	}
	if ( isset( $in['popup_jours'] ) ) {
		$r['popup_jours'] = max( 0, min( 30, (int) $in['popup_jours'] ) );
	}
	if ( isset( $in['resultats'] ) ) {
		$r['resultats'] = 'fin' === $in['resultats'] ? 'fin' : 'direct';
	}
	if ( isset( $in['animation'] ) ) {
		$r['animation'] = in_array( $in['animation'], array( '1', 1, true, 'true', 'on' ), true ) ? '1' : '0';
	}
	if ( isset( $in['limite_ip'] ) ) {
		$r['limite_ip'] = max( 1, min( 500, (int) $in['limite_ip'] ) );
	}
	foreach ( array( 'page', 'logo', 'flyer', 'popup_image' ) as $cle ) {
		if ( isset( $in[ $cle ] ) ) {
			$r[ $cle ] = absint( $in[ $cle ] );
		}
	}
	if ( isset( $in['suivre_url'] ) ) {
		$r['suivre_url'] = esc_url_raw( trim( (string) $in['suivre_url'] ), array( 'https' ) );
	}
	if ( isset( $in['restaurant'] ) ) {
		$v               = trim( (string) $in['restaurant'] );
		$r['restaurant'] = str_starts_with( $v, '/' ) ? '/' . ltrim( sanitize_text_field( $v ), '/' ) : esc_url_raw( $v, array( 'https', 'http' ) );
	}

	$seq = max( (int) ( $r['seq'] ?? 0 ), 4 );
	// Un numéro déjà porté par une ligne (enregistrée ou envoyée) n'est jamais redonné à une autre.
	foreach ( array( 'influenceurs', 'boxes' ) as $liste ) {
		$lignes = array_merge( (array) ( $r[ $liste ] ?? array() ), isset( $in[ $liste ] ) && is_array( $in[ $liste ] ) ? $in[ $liste ] : array() );
		foreach ( $lignes as $ligne ) {
			if ( preg_match( '/^[a-z](\d+)$/', (string) ( ( (array) $ligne )['id'] ?? '' ), $m ) ) {
				$seq = max( $seq, (int) $m[1] );
			}
		}
	}
	if ( isset( $in['influenceurs'] ) && is_array( $in['influenceurs'] ) ) {
		$liste = array();
		$vus   = array();
		foreach ( $in['influenceurs'] as $i ) {
			$i   = (array) $i;
			$nom = sanitize_text_field( (string) ( $i['nom'] ?? '' ) );
			if ( '' === $nom ) {
				continue;
			}
			$id = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) ( $i['id'] ?? '' ) ) );
			if ( '' === $id || isset( $vus[ $id ] ) ) {
				$id = 'i' . ( ++$seq );
			}
			$vus[ $id ] = true;
			$liste[]    = array(
				'id'        => $id,
				'nom'       => $nom,
				'photo'     => absint( $i['photo'] ?? 0 ),
				'tiktok'    => bigm_vote_lien_reseau( 'tiktok', $i['tiktok'] ?? '' ),
				'instagram' => bigm_vote_lien_reseau( 'instagram', $i['instagram'] ?? '' ),
				'snapchat'  => bigm_vote_lien_reseau( 'snapchat', $i['snapchat'] ?? '' ),
			);
		}
		$r['influenceurs'] = $liste;
	}
	if ( isset( $in['boxes'] ) && is_array( $in['boxes'] ) ) {
		$connus  = array_column( (array) $r['influenceurs'], 'id' );
		$visuels = array_column( (array) $actuels['boxes'], 'defaut', 'id' );
		$liste   = array();
		$vus     = array();
		foreach ( $in['boxes'] as $b ) {
			$b   = (array) $b;
			$nom = sanitize_text_field( (string) ( $b['nom'] ?? '' ) );
			if ( '' === $nom ) {
				continue;
			}
			$id = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) ( $b['id'] ?? '' ) ) );
			if ( '' === $id || isset( $vus[ $id ] ) ) {
				$id = 'b' . ( ++$seq );
			}
			$vus[ $id ] = true;
			$inf        = (string) ( $b['influenceur'] ?? '' );
			$liste[]    = array(
				'id'          => $id,
				'nom'         => $nom,
				'texte'       => sanitize_text_field( (string) ( $b['texte'] ?? '' ) ),
				'image'       => absint( $b['image'] ?? 0 ),
				// Visuel livré avec l'extension, gardé tant qu'aucune image n'est choisie.
				'defaut'      => (string) ( $visuels[ $id ] ?? '' ),
				'influenceur' => in_array( $inf, $connus, true ) ? $inf : '',
			);
		}
		$r['boxes'] = $liste;
	} else {
		// Un influenceur retiré ne reste pas attaché à une box.
		$connus = array_column( (array) $r['influenceurs'], 'id' );
		foreach ( (array) $r['boxes'] as $k => $b ) {
			if ( ! in_array( (string) ( $b['influenceur'] ?? '' ), $connus, true ) ) {
				$r['boxes'][ $k ]['influenceur'] = '';
			}
		}
	}
	$r['seq'] = $seq;
	return $r;
}

/**
 * Enregistre des réglages (partiels) et vide les caches.
 *
 * @param array<string, mixed> $in Réglages envoyés.
 * @return array<string, mixed> Réglages enregistrés.
 */
function bigm_vote_enregistrer_reglages( array $in ): array {
	$r = bigm_vote_nettoyer( $in, bigm_vote_reglages() );
	update_option( 'bigm_vote', $r, false );
	delete_transient( 'bigm_vote_comptes' );
	// La page du vote est en cache : elle porte les box, les influenceurs et la date.
	do_action( 'litespeed_purge_all', 'Big M : vote des Box' );
	if ( function_exists( 'bigm_vote_planifier_ouverture' ) ) {
		bigm_vote_planifier_ouverture();
	}
	return $r;
}

/**
 * Image d'un média, ou vide.
 *
 * @param int    $id     Média.
 * @param string $taille Taille.
 * @return array{url: string, largeur: int, hauteur: int}|array{}
 */
function bigm_vote_image( int $id, string $taille ): array {
	$img = $id ? wp_get_attachment_image_src( $id, $taille ) : false;
	return $img ? array( 'url' => (string) $img[0], 'largeur' => (int) $img[1], 'hauteur' => (int) $img[2] ) : array();
}

/**
 * Box prêtes à afficher : visuel (média choisi, sinon visuel livré), vignette et influenceur.
 *
 * @return array<int, array<string, mixed>>
 */
function bigm_vote_boxes(): array {
	$r   = bigm_vote_reglages();
	$inf = array();
	foreach ( $r['influenceurs'] as $i ) {
		$photo               = bigm_vote_image( (int) $i['photo'], 'thumbnail' );
		$inf[ $i['id'] ]     = array(
			'id'    => (string) $i['id'],
			'nom'   => (string) $i['nom'],
			'photo' => $photo['url'] ?? '',
			'liens' => array_filter(
				array(
					'tiktok'    => (string) $i['tiktok'],
					'instagram' => (string) $i['instagram'],
					'snapchat'  => (string) $i['snapchat'],
				)
			),
		);
	}
	$boxes = array();
	foreach ( $r['boxes'] as $b ) {
		$grande = bigm_vote_image( (int) $b['image'], 'large' );
		$mini   = bigm_vote_image( (int) $b['image'], 'medium' );
		$defaut = preg_replace( '/[^a-z0-9-]/', '', (string) ( $b['defaut'] ?? '' ) );
		if ( ! $grande && '' !== $defaut && is_readable( BIGM_VOTE_DIR . "/assets/img/$defaut.webp" ) ) {
			$grande = array( 'url' => BIGM_VOTE_URL . "assets/img/$defaut.webp", 'largeur' => 880, 'hauteur' => 880 );
			$mini   = array( 'url' => BIGM_VOTE_URL . "assets/img/$defaut-mini.webp", 'largeur' => 240, 'hauteur' => 240 );
		}
		$boxes[] = array(
			'id'          => (string) $b['id'],
			'nom'         => (string) $b['nom'],
			'texte'       => (string) $b['texte'],
			'image'       => $grande,
			'mini'        => $mini ?: $grande,
			'influenceur' => $inf[ (string) $b['influenceur'] ] ?? null,
		);
	}
	return $boxes;
}

/**
 * Horodatage UTC d'une date des réglages (« debut » ou « fin »), 0 si elle est vide.
 *
 * @param string $cle Clé du réglage.
 */
function bigm_vote_date_ts( string $cle ): int {
	$valeur = bigm_vote_date_propre( bigm_vote_reglages()[ $cle ] ?? '' );
	if ( '' === $valeur ) {
		return 0;
	}
	$date = date_create_immutable( $valeur . ':00', wp_timezone() );
	return $date ? $date->getTimestamp() : 0;
}

/**
 * Une date en toutes lettres (« vendredi 4 décembre à 12 h »), ou chaîne vide.
 *
 * @param int $ts Horodatage UTC.
 */
function bigm_vote_date_texte( int $ts ): string {
	if ( ! $ts ) {
		return '';
	}
	$minutes = wp_date( 'i', $ts );
	return wp_date( 'l j F', $ts ) . ' à ' . (int) wp_date( 'G', $ts ) . ' h' . ( '00' === $minutes ? '' : ' ' . $minutes );
}

/**
 * Ouverture de la page (trajet et vote) : horodatage UTC, 0 = déjà ouverte.
 */
function bigm_vote_debut_ts(): int {
	return bigm_vote_date_ts( 'debut' );
}

/**
 * La page est-elle ouverte ? Avant, elle ne montre que l'écran d'attente et aucun vote n'est pris.
 *
 * @param int|null $maintenant Horodatage UTC (essais).
 */
function bigm_vote_commence( ?int $maintenant = null ): bool {
	$debut = bigm_vote_debut_ts();
	return ! $debut || ( $maintenant ?? time() ) >= $debut;
}

/**
 * Flyer de la campagne : adresse, variantes et dimensions.
 *
 * @return array{url: string, srcset: string, largeur: int, hauteur: int, alt: string}
 */
function bigm_vote_flyer(): array {
	$r   = bigm_vote_reglages();
	$id  = (int) $r['flyer'];
	$img = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
	if ( $img ) {
		return array( 'url' => (string) $img[0], 'srcset' => (string) wp_get_attachment_image_srcset( $id, 'full' ), 'largeur' => (int) $img[1], 'hauteur' => (int) $img[2], 'alt' => (string) $r['flyer_alt'] );
	}
	$base = BIGM_VOTE_URL . 'assets/img/';
	return array( 'url' => $base . 'flyer.webp', 'srcset' => $base . 'flyer-960.webp 960w, ' . $base . 'flyer.webp 1774w', 'largeur' => 1774, 'hauteur' => 887, 'alt' => (string) $r['flyer_alt'] );
}

/**
 * Image de la popup de la page d'accueil : adresse, variantes et dimensions.
 *
 * @return array{url: string, srcset: string, largeur: int, hauteur: int, alt: string}
 */
function bigm_vote_popup_image(): array {
	$r   = bigm_vote_reglages();
	$id  = (int) $r['popup_image'];
	$img = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
	if ( $img ) {
		return array( 'url' => (string) $img[0], 'srcset' => (string) wp_get_attachment_image_srcset( $id, 'full' ), 'largeur' => (int) $img[1], 'hauteur' => (int) $img[2], 'alt' => (string) $r['popup_alt'] );
	}
	$base = BIGM_VOTE_URL . 'assets/img/';
	return array( 'url' => $base . 'popup.webp', 'srcset' => $base . 'popup-720.webp 720w, ' . $base . 'popup.webp 1120w', 'largeur' => 1120, 'hauteur' => 1120, 'alt' => (string) $r['popup_alt'] );
}

/**
 * Fin des votes et annonce du résultat : horodatage UTC (0 = pas de date, votes ouverts).
 */
function bigm_vote_fin_ts(): int {
	return bigm_vote_date_ts( 'fin' );
}

/**
 * Date de fin en toutes lettres (« vendredi 4 décembre à 12 h »).
 */
function bigm_vote_fin_texte(): string {
	return bigm_vote_date_texte( bigm_vote_fin_ts() );
}

/**
 * Les votes sont-ils clos ?
 *
 * @param int|null $maintenant Horodatage UTC (essais).
 */
function bigm_vote_termine( ?int $maintenant = null ): bool {
	$fin = bigm_vote_fin_ts();
	return $fin && ( $maintenant ?? time() ) >= $fin;
}
