<?php
/**
 * Page du vote : trajet animé au défilement (carte de France, van, étapes), puis vote.
 *
 * Tout ce qui dépend du visiteur ou de l'heure (a-t-il déjà vu le trajet, a-t-il voté, décompte,
 * box gagnante) est décidé par assets/vote.js : la page reste la même pour tous, donc en cache.
 *
 * @package BigM\Vote
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adresse de la page du vote (réglage « Page »), ou chaîne vide.
 */
function bigm_vote_adresse(): string {
	$page = (int) bigm_vote_reglages()['page'];
	return $page && 'publish' === get_post_status( $page ) ? (string) get_permalink( $page ) : '';
}

/**
 * Crée la page du vote (« /box-du-peuple/ ») si elle n'existe pas, et la retient dans les réglages.
 *
 * @return int Identifiant de la page.
 */
function bigm_vote_creer_page(): int {
	$r    = bigm_vote_reglages();
	$page = (int) $r['page'];
	if ( $page && get_post( $page ) && 'trash' !== get_post_status( $page ) ) {
		return $page;
	}
	$page = (int) wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'La Box du peuple',
			'post_name'    => 'box-du-peuple',
			'post_content' => '<!-- wp:shortcode -->[bigm_vote]<!-- /wp:shortcode -->',
		)
	);
	if ( $page ) {
		$r['page'] = $page;
		update_option( 'bigm_vote', $r, false );
	}
	return $page;
}

/**
 * La requête en cours est-elle la page du vote ?
 */
function bigm_vote_est_la_page(): bool {
	$page = (int) bigm_vote_reglages()['page'];
	return $page && is_page( $page );
}

/**
 * Icône d'un réseau social (tracés du pied de page du thème).
 *
 * @param string $reseau tiktok, instagram ou snapchat.
 */
function bigm_vote_icone( string $reseau ): string {
	switch ( $reseau ) {
		case 'instagram':
			return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1" fill="currentColor"/></svg>';
		case 'snapchat':
			return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3c3 0 5 2.2 5 5.2v2.3l1.8.6-.9 1.6 1.6 1.2c-1.4.9-3 .9-3.7 1.9-.5.8-1.3 1.7-3.8 1.7s-3.3-.9-3.8-1.7c-.7-1-2.3-1-3.7-1.9l1.6-1.2-.9-1.6 1.8-.6V8.2C7 5.2 9 3 12 3z"/></svg>';
		case 'tiktok':
			return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.4 2.6 2.2 4.4 5 4.6"/></svg>';
	}
	return '';
}

/**
 * Le van, vu de côté : quatre passagers en bonnet, skis sur le toit, roues qui tournent.
 */
function bigm_vote_van(): string {
	$passagers = array(
		array( 31, '#f0c7a0', '#fa5c19', '#7a3b12' ),
		array( 62, '#8a5a3c', '#ffc21a', '#3d2a52' ),
		array( 98, '#d9a171', '#5aa946', '#1f4d6b' ),
		array( 131, '#b9794f', '#f4efe9', '#8c2f1b' ),
	);
	$tetes     = '';
	foreach ( $passagers as $p ) {
		list( $x, $peau, $bonnet, $veste ) = $p;
		$tetes .= '<ellipse cx="' . $x . '" cy="65" rx="11" ry="9" fill="' . $veste . '"/>'
			. '<circle cx="' . $x . '" cy="51" r="7" fill="' . $peau . '"/>'
			. '<path d="M' . ( $x - 8 ) . ' 49a8 8 0 0 1 16 0z" fill="' . $bonnet . '"/>'
			. '<rect x="' . ( $x - 8.6 ) . '" y="47.4" width="17.2" height="3.6" rx="1.6" fill="' . $bonnet . '"/>'
			. '<rect x="' . ( $x - 8.6 ) . '" y="47.4" width="17.2" height="3.6" rx="1.6" fill="#2b1406" opacity=".14"/>'
			. '<circle cx="' . $x . '" cy="40.6" r="2.7" fill="' . $bonnet . '"/>';
	}
	$roue = static fn( int $x ): string => '<g transform="translate(' . $x . ' 86)"><circle r="14" fill="#1c0d05"/><g data-bv-roue><circle r="7.6" fill="#e9e2da"/><path d="M0-7.6V7.6M-7.2-2.4L7.2 2.4M-4.5 6.1L4.5-6.1M-7.2 2.4L7.2-2.4M-4.5-6.1L4.5 6.1" stroke="#b8ada1" stroke-width="1.5"/><circle r="2.4" fill="#2b1406"/></g></g>';

	return '<svg class="bv-van__svg" viewBox="0 0 220 106" aria-hidden="true" focusable="false">'
		. '<defs><clipPath id="bv-vitres"><path d="M22 34H42V58H19V37Q19 34 22 34Z"/><rect x="46" y="34" width="32" height="24" rx="2"/><rect x="82" y="34" width="32" height="24" rx="2"/><path d="M118 34H125Q128 34 130 36L153 58H118Z"/></clipPath></defs>'
		. '<ellipse cx="110" cy="101" rx="94" ry="5" fill="#2b1406" opacity=".16"/>'
		// Barres de toit et skis.
		. '<rect x="60" y="22" width="4" height="8" rx="1" fill="#2b1406"/><rect x="112" y="22" width="4" height="8" rx="1" fill="#2b1406"/>'
		. '<path d="M34 21H140q9 0 12-7" fill="none" stroke="#fa5c19" stroke-width="4.4" stroke-linecap="round"/>'
		. '<path d="M28 15H132q9 0 12-7" fill="none" stroke="#ffc21a" stroke-width="4.4" stroke-linecap="round"/>'
		// Carrosserie.
		. '<path d="M12 86V42Q12 28 26 28H122Q129 28 134 33L160 58L196 63Q208 65 208 76V84Q208 88 204 88H181A17 17 0 0 0 147 88H75A17 17 0 0 0 41 88H16Q12 88 12 84Z" fill="#2b1406"/>'
		. '<path d="M12 66H170L207 72V77L168 71H12Z" fill="#fa5c19"/>'
		// Vitres et passagers.
		. '<g clip-path="url(#bv-vitres)"><rect x="12" y="28" width="150" height="34" fill="#d7ecf5"/>' . $tetes . '<path d="M12 28H162V40H12Z" fill="#fff" opacity=".16"/></g>'
		. '<path d="M80 62V86M116 62V86" stroke="#fff" stroke-opacity=".14" stroke-width="1.2"/>'
		. '<rect x="122" y="62" width="9" height="2.6" rx="1.3" fill="#fff" opacity=".35"/><rect x="86" y="62" width="9" height="2.6" rx="1.3" fill="#fff" opacity=".35"/>'
		// Phare, feu arrière, pare-chocs.
		. '<path d="M200 66q7 1 8 9h-7z" fill="#ffc21a"/><rect x="12" y="56" width="3.6" height="11" rx="1.4" fill="#e5422e"/>'
		. '<rect x="196" y="82" width="14" height="4" rx="2" fill="#4a2a16"/>'
		. $roue( 58 ) . $roue( 164 )
		. '</svg>';
}

/**
 * Carte de France du trajet (SVG) : pays voisins estompés, France, lacs, sommets, itinéraire.
 */
function bigm_vote_carte(): string {
	$c = require BIGM_VOTE_DIR . '/inc/carte-donnees.php';

	$lacs = '';
	foreach ( $c['lacs'] as $l ) {
		$lacs .= sprintf( '<ellipse cx="%1$s" cy="%2$s" rx="%3$s" ry="%4$s" transform="rotate(%5$s %1$s %2$s)"/>', $l[0], $l[1], $l[2], $l[3], $l[4] );
	}
	$sommets = '';
	foreach ( $c['sommets'] as $s ) {
		// La taille à l'écran est réglée par le script (--bv-m) : elle grossit moins vite que la carte.
		$sommets .= sprintf( '<g transform="translate(%s %s)"><use href="#bv-mont" style="--k:%s"/></g>', $s[0], $s[1], $s[2] );
	}
	$v = $c['villes'];

	return '<svg class="bv-carte" data-bv-carte viewBox="0 0 ' . $c['largeur'] . ' ' . $c['hauteur'] . '" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false"'
		. ' data-centre="' . esc_attr( implode( ',', $c['centre'] ) ) . '" data-france="' . esc_attr( implode( ',', $c['cadre_fr'] ) ) . '"'
		. ' data-chambery="' . esc_attr( implode( ',', $v['Chambéry'] ) ) . '">'
		. '<defs>'
		. '<radialGradient id="bv-fondu" gradientUnits="userSpaceOnUse" cx="' . $c['centre'][0] . '" cy="' . $c['centre'][1] . '" r="700"><stop offset=".56" class="bv-fondu__0"/><stop offset="1" class="bv-fondu__1"/></radialGradient>'
		. '<symbol id="bv-mont" overflow="visible"><path class="bv-mont" d="M-6.4 4.2L-1.6-4.6Q0-7.2 1.6-4.6L6.4 4.2Z"/><path class="bv-mont__neige" d="M-2.5-3L-1.6-4.6Q0-7.2 1.6-4.6L2.5-3L1.2-1.9L0-3L-1.2-1.9Z"/></symbol>'
		. '</defs>'
		. '<path class="bv-carte__voisins" d="' . $c['voisins'] . '"/>'
		. '<rect x="-6000" y="-6000" width="14000" height="14000" fill="url(#bv-fondu)"/>'
		. '<path class="bv-carte__france" d="' . $c['france'] . '"/>'
		. '<g class="bv-carte__lacs">' . $lacs . '</g>'
		. '<g class="bv-carte__sommets">' . $sommets . '</g>'
		. '<path class="bv-carte__route" data-bv-route d="' . $c['route'] . '"/>'
		. '<path class="bv-carte__fait" data-bv-fait pathLength="1000" d="' . $c['route'] . '"/>'
		. '</svg>';
}

/**
 * Repères posés sur la carte (étiquettes HTML, placées par le script).
 *
 * @param string $logo Adresse du logo Big M (repère de Chambéry).
 */
function bigm_vote_reperes( string $logo ): string {
	$c       = require BIGM_VOTE_DIR . '/inc/carte-donnees.php';
	// Ville, genre, zoom à partir duquel le repère s'affiche (1 = vue de la France entière), texte.
	$reperes = array(
		array( 'Lille', 'ville', 0, 'Lille' ),
		array( 'Strasbourg', 'ville', 0, 'Strasbourg' ),
		array( 'Nantes', 'ville', 0, 'Nantes' ),
		array( 'Bordeaux', 'ville', 0, 'Bordeaux' ),
		array( 'Toulouse', 'ville', 0, 'Toulouse' ),
		array( 'Marseille', 'ville', 0, 'Marseille' ),
		array( 'Dijon', 'ville', 2.6, 'Dijon' ),
		array( 'Genève', 'ville', 2.6, 'Genève' ),
		array( 'Annecy', 'ville', 5, 'Annecy' ),
		array( 'Grenoble', 'ville', 2.6, 'Grenoble' ),
		array( 'Auxerre', 'passage', 2.2, 'Auxerre' ),
		array( 'Beaune', 'passage', 2.2, 'Beaune' ),
		array( 'Mâcon', 'passage', 2.2, 'Mâcon' ),
		array( 'Lyon', 'passage', 1.6, 'Lyon' ),
		array( 'Albertville', 'passage', 9, 'Albertville' ),
		array( 'Bourg-Saint-Maurice', 'passage', 11, 'Bourg-Saint-Maurice' ),
		array( 'Paris', 'depart', 0, 'Paris' ),
		array( 'Chambéry', 'bigm', 0, 'Big M Chambéry' ),
		array( 'Tignes', 'arrivee', 0, 'Tignes' ),
	);
	$html    = '';
	foreach ( $reperes as $r ) {
		list( $ville, $genre, $zoom, $texte ) = $r;
		$pt     = $c['villes'][ $ville ];
		$picto  = '';
		if ( 'bigm' === $genre && '' !== $logo ) {
			$picto = '<img src="' . esc_url( $logo ) . '" alt="" width="34" height="34" decoding="async">';
		} elseif ( 'arrivee' === $genre ) {
			$picto = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 21V4" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/><path d="M6 5h11l-2.6 3.5L17 12H6z" fill="currentColor"/></svg>';
		}
		$html .= '<span class="bv-repere bv-repere--' . $genre . '" data-bv-repere data-x="' . esc_attr( (string) $pt[0] ) . '" data-y="' . esc_attr( (string) $pt[1] ) . '" data-zoom="' . esc_attr( (string) $zoom ) . '">'
			. '<span class="bv-repere__in"><span class="bv-repere__pt">' . $picto . '</span><span class="bv-repere__nom">' . esc_html( $texte ) . '</span></span></span>';
	}
	return $html;
}

/**
 * Deux premières lettres ou chiffres d'un nom (pastille sans photo).
 *
 * @param string $nom Nom de l'influenceur.
 */
function bigm_vote_initiales( string $nom ): string {
	$propre = preg_replace( '/[^\p{L}\p{N}]/u', '', remove_accents( $nom ) );
	return strtoupper( substr( (string) $propre, 0, 2 ) );
}

/**
 * Pastille d'un influenceur : photo ronde (ou initiales), nom et liens vers ses réseaux.
 *
 * @param array<string, mixed>|null $inf Influenceur (bigm_vote_boxes()).
 */
function bigm_vote_pastille( ?array $inf ): string {
	if ( ! $inf ) {
		return '';
	}
	$noms  = array( 'tiktok' => 'TikTok', 'instagram' => 'Instagram', 'snapchat' => 'Snapchat' );
	$liens = '';
	foreach ( $inf['liens'] as $reseau => $url ) {
		$liens .= '<a class="bv-reseau bv-reseau--' . esc_attr( $reseau ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $noms[ $reseau ] . ' de ' . $inf['nom'] . ' (nouvel onglet)' ) . '">' . bigm_vote_icone( $reseau ) . '</a>';
	}
	$photo = '' !== $inf['photo']
		? '<img class="bv-inf__photo" src="' . esc_url( $inf['photo'] ) . '" alt="" width="48" height="48" loading="lazy" decoding="async">'
		: '<span class="bv-inf__photo bv-inf__photo--vide" aria-hidden="true">' . esc_html( bigm_vote_initiales( $inf['nom'] ) ) . '</span>';
	return '<div class="bv-inf">' . $photo
		. '<p class="bv-inf__nom"><span>Défendue par</span> <strong>' . esc_html( $inf['nom'] ) . '</strong></p>'
		. ( '' !== $liens ? '<p class="bv-inf__liens">' . $liens . '</p>' : '' )
		. '</div>';
}

/**
 * Logos des deux marques, côte à côte.
 *
 * @param array<string, mixed> $r      Réglages.
 * @param string               $classe Classe du bloc.
 */
function bigm_vote_logos( array $r, string $classe = '' ): string {
	$logo       = function_exists( 'bigm_child_logo' ) ? (array) bigm_child_logo() : array();
	$partenaire = bigm_vote_image( (int) $r['logo'], 'medium' );
	$partenaire = $partenaire ? $partenaire['url'] : BIGM_VOTE_URL . 'assets/img/fuze-tea.webp';
	$html       = '<p class="bv-logos ' . esc_attr( $classe ) . '">';
	if ( '' !== (string) $r['partenaire'] ) {
		$html .= '<img class="bv-logos__partenaire" src="' . esc_url( $partenaire ) . '" alt="' . esc_attr( (string) $r['partenaire'] ) . '" width="56" height="56" decoding="async"><span aria-hidden="true">×</span>';
	}
	if ( ! empty( $logo['url'] ) ) {
		$html .= '<img class="bv-logos__bigm" src="' . esc_url( (string) $logo['url'] ) . '" alt="Big M" width="56" height="56" decoding="async">';
	} else {
		$html .= '<strong>Big M</strong>';
	}
	return $html . '</p>';
}

/**
 * Page complète : trajet animé puis vote.
 */
function bigm_vote_rendu(): string {
	$r      = bigm_vote_reglages();
	$boxes  = bigm_vote_boxes();
	$logo   = function_exists( 'bigm_child_logo' ) ? (string) ( bigm_child_logo()['url'] ?? '' ) : '';
	$fin    = bigm_vote_fin_ts();
	$quand  = bigm_vote_fin_texte();
	$resto  = (string) $r['restaurant'];
	$resto  = str_starts_with( $resto, '/' ) ? home_url( $resto ) : $resto;

	wp_enqueue_style( 'bigm-vote' );
	wp_enqueue_script( 'bigm-vote' );

	$html = '<div class="bv" data-bv data-api="' . esc_url( rest_url( 'bigm/v1/vote' ) ) . '" data-fin="' . esc_attr( (string) $fin ) . '" data-quand="' . esc_attr( $quand ) . '" data-titre="' . esc_attr( (string) $r['titre'] ) . '">';

	if ( '1' === $r['animation'] ) {
		$minis = '';
		foreach ( array_slice( $boxes, 0, 6 ) as $b ) {
			if ( $b['mini'] ) {
				$minis .= '<img src="' . esc_url( $b['mini']['url'] ) . '" alt="" width="64" height="64" decoding="async" data-bv-colis>';
			}
		}
		$html .= '<section class="bv-trajet" id="trajet" data-bv-trajet aria-label="Le trajet : de Paris à Tignes, avec un arrêt chez Big M Chambéry">'
			. '<div class="bv-scene">'
			. bigm_vote_carte()
			. '<div class="bv-neige" data-bv-neige aria-hidden="true">' . str_repeat( '<i></i>', 26 ) . '</div>'
			. '<div class="bv-reperes" aria-hidden="true">' . bigm_vote_reperes( $logo ) . '</div>'
			. '<div class="bv-van" data-bv-van aria-hidden="true"><div class="bv-van__colis">' . $minis . '</div><div class="bv-van__caisse">' . bigm_vote_van() . '</div></div>'
			. '<div class="bv-hud">' . bigm_vote_logos( $r, 'bv-logos--hud' )
			. '<p class="bv-hud__trajet" aria-hidden="true"><span>Paris</span><span class="bv-hud__fil"><i data-bv-fil></i></span><span>Tignes</span><b><span data-bv-km>0</span> km</b></p>'
			. '</div>'
			. '<ol class="bv-etapes">'
			. '<li class="bv-etape is-la" data-bv-etape><p class="bv-etape__sur">Départ</p><p class="bv-etape__titre">Paris, tout le monde à bord</p><p>3 influenceurs, 1 van et une mission : trouver la prochaine Box du peuple.</p><p class="bv-defile" aria-hidden="true">Faites défiler pour prendre la route <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M6 13l6 6 6-6"/></svg></p></li>'
			. '<li class="bv-etape" data-bv-etape><p class="bv-etape__sur">Sur la route</p><p class="bv-etape__titre">Cap sur les Alpes</p><p>Près de 700 km jusqu’aux pistes. Prochain arrêt : Chambéry, pour faire le plein.</p></li>'
			. '<li class="bv-etape" data-bv-etape><p class="bv-etape__sur">Arrêt</p><p class="bv-etape__titre">Big M Chambéry</p><p>Les box montent à bord. Chacune est défendue par un influenceur.</p>' . ( '' !== $resto ? '<p><a class="bv-etape__lien" href="' . esc_url( $resto ) . '">Voir le restaurant</a></p>' : '' ) . '</li>'
			. '<li class="bv-etape" data-bv-etape><p class="bv-etape__sur">Dernière ligne droite</p><p class="bv-etape__titre">La montée vers Tignes</p><p>Albertville, Bourg-Saint-Maurice… La neige est là, les box sont encore chaudes.</p></li>'
			. '<li class="bv-etape" data-bv-etape><p class="bv-etape__sur">Arrivée</p><p class="bv-etape__titre">Tignes, on y est</p><p>À vous de jouer : quelle box mérite de devenir la Box du peuple ?</p><p><a class="btn bv-btn" href="#vote" data-bv-passer>Voter pour ma box</a></p></li>'
			. '</ol>'
			. '<a class="bv-passer" href="#vote" data-bv-passer>Passer <span class="sr-only bv-sr">l’animation et aller au vote</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>'
			. '</div></section>';
	}

	$html .= '<section class="bv-vote" id="vote" data-bv-vote>'
		. '<header class="bv-vote__entete">'
		. bigm_vote_logos( $r )
		. '<h1 class="bv-vote__titre">' . esc_html( (string) $r['titre'] ) . '</h1>'
		. ( '' !== (string) $r['accroche'] ? '<p class="bv-vote__accroche">' . esc_html( (string) $r['accroche'] ) . '</p>' : '' )
		. '<p class="bv-vote__parcours" aria-label="Le trajet"><span>Paris</span><span>Big M Chambéry</span><span>Tignes</span></p>'
		. ( $fin ? '<p class="bv-compte" data-bv-compte><span class="bv-compte__quand">Résultat ' . esc_html( $quand ) . '</span><span class="bv-compte__reste" data-bv-reste></span></p>' : '' )
		. ( '1' === $r['animation'] ? '<p class="bv-revoir" data-bv-revoir hidden><button type="button" class="bv-lien">Revoir le trajet</button></p>' : '' )
		. '</header>'
		. '<div class="bv-gagnant" data-bv-gagnant hidden><p class="bv-gagnant__sur">Les votes sont clos</p><p class="bv-gagnant__titre" data-bv-gagnant-titre></p></div>'
		. '<p class="bv-message" data-bv-message role="status" aria-live="polite"></p>'
		. '<ul class="bv-boxes" data-bv-boxes>';

	foreach ( $boxes as $i => $b ) {
		$img   = $b['image'] ? '<img src="' . esc_url( $b['image']['url'] ) . '" alt="' . esc_attr( $b['nom'] ) . '" width="' . (int) $b['image']['largeur'] . '" height="' . (int) $b['image']['hauteur'] . '" decoding="async"' . ( $i > 1 ? ' loading="lazy"' : '' ) . '>' : '';
		$html .= '<li class="bv-box" data-bv-box="' . esc_attr( $b['id'] ) . '" data-nom="' . esc_attr( $b['nom'] ) . '">'
			. '<p class="bv-box__badge" data-bv-badge hidden></p>'
			. '<div class="bv-box__visuel">' . $img . '</div>'
			. '<div class="bv-box__corps">'
			. '<h2 class="bv-box__nom">' . esc_html( $b['nom'] ) . '</h2>'
			. ( '' !== $b['texte'] ? '<p class="bv-box__texte">' . esc_html( $b['texte'] ) . '</p>' : '' )
			. bigm_vote_pastille( $b['influenceur'] )
			. '<div class="bv-box__resultat" data-bv-resultat hidden><span class="bv-barre"><i data-bv-barre></i></span><strong data-bv-pct></strong><span data-bv-voix></span></div>'
			. '<div class="bv-box__action" data-bv-action>'
			. '<button type="button" class="btn bv-btn" data-bv-voter>Voter pour cette box</button>'
			. '<div class="bv-box__confirmer" data-bv-confirmer hidden><button type="button" class="btn bv-btn" data-bv-oui>Confirmer mon vote</button><button type="button" class="bv-lien" data-bv-non>Annuler</button></div>'
			. '</div>'
			. '</div></li>';
	}

	$mentions = array_filter( array_map( 'trim', explode( "\n", (string) $r['mentions'] ) ) );
	$html    .= '</ul>'
		. '<p class="bv-total" data-bv-total hidden></p>'
		. '<p class="bv-partage" data-bv-partage hidden><button type="button" class="btn btn--outline bv-btn bv-btn--contour">Faire voter mes amis</button></p>'
		. '<noscript><p class="bv-message">Activez JavaScript dans votre navigateur pour voter.</p></noscript>'
		. ( '' !== (string) $r['suivre_url'] ? '<p class="bv-suivre"><a href="' . esc_url( (string) $r['suivre_url'] ) . '" target="_blank" rel="noopener">' . bigm_vote_icone( 'snapchat' ) . '<span>' . esc_html( (string) $r['suivre_texte'] ) . ' <span class="sr-only bv-sr">(nouvel onglet)</span></span></a></p>' : '' )
		. ( $mentions ? '<p class="bv-mentions">' . implode( '<br>', array_map( 'esc_html', $mentions ) ) . '</p>' : '' )
		. '</section></div>';

	return $html;
}

add_shortcode( 'bigm_vote', 'bigm_vote_rendu' );

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_register_style( 'bigm-vote', BIGM_VOTE_URL . 'assets/vote.css', array(), BIGM_VOTE_VERSION );
		wp_register_script( 'bigm-vote', BIGM_VOTE_URL . 'assets/vote.js', array(), BIGM_VOTE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		if ( bigm_vote_est_la_page() ) {
			// Dans l'en-tête de la page du vote : pas de saut de mise en page à l'arrivée.
			wp_enqueue_style( 'bigm-vote' );
		}
	},
	30
);

/*
 * Visiteur qui a déjà vu le trajet : la classe est posée avant le premier affichage, pour que la
 * page s'ouvre directement sur le vote, sans voir passer l'animation.
 */
add_action(
	'wp_head',
	static function (): void {
		if ( ! bigm_vote_est_la_page() ) {
			return;
		}
		echo "<script>try{if(localStorage.getItem('bigm_vote_vu'))document.documentElement.classList.add('bv-vu')}catch(e){}</script>\n";
	},
	1
);

/*
 * La page choisie dans les réglages s'affiche en pleine largeur, sans titre ni colonne de thème,
 * quel que soit son contenu.
 */
add_filter(
	'template_include',
	static function ( string $gabarit ): string {
		return bigm_vote_est_la_page() ? BIGM_VOTE_DIR . '/gabarit.php' : $gabarit;
	},
	50
);

// Référencement et partage (module SEO de bigm-core) : accroche et visuel de la première box.
add_filter(
	'bigm_seo_donnees_page',
	static function ( array $page, int $objet_id ): array {
		$r = bigm_vote_reglages();
		if ( ! $objet_id || (int) $r['page'] !== $objet_id ) {
			return $page;
		}
		if ( function_exists( 'bigm_seo_extrait' ) ) {
			$page['description'] = bigm_seo_extrait( (string) $r['titre'] . ' : ' . (string) $r['accroche'] );
		}
		if ( empty( $page['image'] ) ) {
			foreach ( $r['boxes'] as $b ) {
				if ( ! empty( $b['image'] ) ) {
					$page['image'] = (int) $b['image'];
					break;
				}
			}
		}
		return $page;
	},
	10,
	2
);

// La scène du trajet occupe tout l'écran : pas de bouton flottant (promos, jeu concours) par-dessus.
add_filter( 'tfmsl_promos_show_fab', static fn( $montrer ) => bigm_vote_est_la_page() ? false : $montrer );
add_filter( 'bigm_concours_bouton_flottant', static fn( $jeu ) => bigm_vote_est_la_page() ? null : $jeu );
