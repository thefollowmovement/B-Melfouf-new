<?php
/**
 * La scène du trajet : carte de France, van, repères, gags (panne, vache, marmotte) et arrivée à
 * Tignes (piste et skieurs).
 *
 * Le balisage est une composition au sens de HyperFrames : tout ce qui bouge est piloté par une
 * ligne de temps GSAP en pause (assets/trajet.js). Sur la page, le défilement la fait avancer ;
 * la même scène se rend en vidéo avec HyperFrames (ops/vote/film/).
 *
 * @package BigM\Vote
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tenues des quatre passagers (et des quatre skieurs) : peau, bonnet, veste.
 *
 * @return array<int, array{0: string, 1: string, 2: string}>
 */
function bigm_vote_tenues(): array {
	return array(
		array( '#f0c7a0', '#fa5c19', '#7a3b12' ),
		array( '#8a5a3c', '#ffc21a', '#3d2a52' ),
		array( '#d9a171', '#5aa946', '#1f4d6b' ),
		array( '#b9794f', '#f4efe9', '#8c2f1b' ),
	);
}

/**
 * Une roue du van (dessinée autour de son centre).
 */
function bigm_vote_roue(): string {
	return '<circle r="14" fill="#1c0d05"/><g data-bv-roue><circle r="7.6" fill="#e9e2da"/><path d="M0-7.6V7.6M-7.2-2.4L7.2 2.4M-4.5 6.1L4.5-6.1M-7.2 2.4L7.2-2.4M-4.5-6.1L4.5 6.1" stroke="#b8ada1" stroke-width="1.5"/><circle r="2.4" fill="#2b1406"/></g>';
}

/**
 * Le van, vu de côté : quatre passagers en bonnet, skis sur le toit, roues qui tournent.
 *
 * @param bool $gare Van garé à Tignes : plus de passagers ni de skis (ils sont sur la piste).
 */
function bigm_vote_van( bool $gare = false ): string {
	$x     = array( 31, 62, 98, 131 );
	$tetes = '';
	foreach ( bigm_vote_tenues() as $i => $t ) {
		list( $peau, $bonnet, $veste ) = $t;
		$tetes .= '<g class="bv-van__passager"><ellipse cx="' . $x[ $i ] . '" cy="65" rx="11" ry="9" fill="' . $veste . '"/>'
			. '<circle cx="' . $x[ $i ] . '" cy="51" r="7" fill="' . $peau . '"/>'
			. '<path d="M' . ( $x[ $i ] - 8 ) . ' 49a8 8 0 0 1 16 0z" fill="' . $bonnet . '"/>'
			. '<rect x="' . ( $x[ $i ] - 8.6 ) . '" y="47.4" width="17.2" height="3.6" rx="1.6" fill="' . $bonnet . '"/>'
			. '<rect x="' . ( $x[ $i ] - 8.6 ) . '" y="47.4" width="17.2" height="3.6" rx="1.6" fill="#2b1406" opacity=".14"/>'
			. '<circle cx="' . $x[ $i ] . '" cy="40.6" r="2.7" fill="' . $bonnet . '"/></g>';
	}
	$id = $gare ? 'bv-vitres-gare' : 'bv-vitres';

	return '<svg class="bv-van__svg" viewBox="0 0 220 106" aria-hidden="true" focusable="false">'
		. '<defs><clipPath id="' . $id . '"><path d="M22 34H42V58H19V37Q19 34 22 34Z"/><rect x="46" y="34" width="32" height="24" rx="2"/><rect x="82" y="34" width="32" height="24" rx="2"/><path d="M118 34H125Q128 34 130 36L153 58H118Z"/></clipPath></defs>'
		. '<ellipse cx="110" cy="101" rx="94" ry="5" fill="#2b1406" opacity=".16"/>'
		// Barres de toit et skis.
		. '<rect x="60" y="22" width="4" height="8" rx="1" fill="#2b1406"/><rect x="112" y="22" width="4" height="8" rx="1" fill="#2b1406"/>'
		. ( $gare ? '' : '<g class="bv-van__skis"><path d="M34 21H140q9 0 12-7" fill="none" stroke="#fa5c19" stroke-width="4.4" stroke-linecap="round"/><path d="M28 15H132q9 0 12-7" fill="none" stroke="#ffc21a" stroke-width="4.4" stroke-linecap="round"/></g>' )
		// Carrosserie.
		. '<path d="M12 86V42Q12 28 26 28H122Q129 28 134 33L160 58L196 63Q208 65 208 76V84Q208 88 204 88H181A17 17 0 0 0 147 88H75A17 17 0 0 0 41 88H16Q12 88 12 84Z" fill="#2b1406"/>'
		. '<path d="M12 66H170L207 72V77L168 71H12Z" fill="#fa5c19"/>'
		// Vitres et passagers.
		. '<g clip-path="url(#' . $id . ')"><rect x="12" y="28" width="150" height="34" fill="#d7ecf5"/>' . ( $gare ? '' : $tetes ) . '<path d="M12 28H162V40H12Z" fill="#fff" opacity=".16"/></g>'
		. '<path d="M80 62V86M116 62V86" stroke="#fff" stroke-opacity=".14" stroke-width="1.2"/>'
		. '<rect x="122" y="62" width="9" height="2.6" rx="1.3" fill="#fff" opacity=".35"/><rect x="86" y="62" width="9" height="2.6" rx="1.3" fill="#fff" opacity=".35"/>'
		// Phare, feu arrière, pare-chocs.
		. '<path d="M200 66q7 1 8 9h-7z" fill="#ffc21a"/><rect x="12" y="56" width="3.6" height="11" rx="1.4" fill="#e5422e"/>'
		. '<rect x="196" y="82" width="14" height="4" rx="2" fill="#4a2a16"/>'
		. '<g transform="translate(58 86)" data-bv-roue-ar>' . bigm_vote_roue() . '</g><g transform="translate(164 86)">' . bigm_vote_roue() . '</g>'
		. '</svg>';
}

/**
 * La vache charolaise qui renvoie la roue d'un coup de tête (tournée vers le van, à gauche).
 */
function bigm_vote_vache(): string {
	return '<svg viewBox="0 0 124 92" aria-hidden="true" focusable="false">'
		. '<ellipse cx="66" cy="87" rx="46" ry="4" fill="#2b1406" opacity=".14"/>'
		. '<path d="M111 36q11 5 7 22" fill="none" stroke="#e3d6c1" stroke-width="4" stroke-linecap="round"/><circle cx="118" cy="60" r="4.2" fill="#c9b79b"/>'
		. '<rect x="56" y="54" width="9" height="30" rx="4.5" fill="#e3d6c1"/><rect x="84" y="54" width="9" height="30" rx="4.5" fill="#e3d6c1"/>'
		. '<rect x="34" y="26" width="80" height="38" rx="18" fill="#f8f1e4"/>'
		. '<ellipse cx="82" cy="64" rx="8" ry="5" fill="#f3b5ac"/>'
		. '<rect x="42" y="52" width="9.5" height="33" rx="4.7" fill="#f8f1e4"/><rect x="96" y="52" width="9.5" height="33" rx="4.7" fill="#f8f1e4"/>'
		. '<rect x="42" y="80" width="9.5" height="5.5" rx="2" fill="#6b4a3a"/><rect x="96" y="80" width="9.5" height="5.5" rx="2" fill="#6b4a3a"/><rect x="56" y="79" width="9" height="5" rx="2" fill="#6b4a3a"/><rect x="84" y="79" width="9" height="5" rx="2" fill="#6b4a3a"/>'
		. '<g data-bv-vache-tete>'
		. '<path d="M17 15q-7-7 0-12M41 15q7-7 0-12" fill="none" stroke="#d9c7a6" stroke-width="4" stroke-linecap="round"/>'
		. '<ellipse cx="10" cy="24" rx="7" ry="4.2" transform="rotate(-24 10 24)" fill="#f8f1e4"/><ellipse cx="48" cy="24" rx="7" ry="4.2" transform="rotate(24 48 24)" fill="#f8f1e4"/>'
		. '<rect x="12" y="12" width="34" height="38" rx="16" fill="#f8f1e4"/>'
		. '<ellipse cx="29" cy="43" rx="14" ry="9.5" fill="#f3b5ac"/><circle cx="24" cy="43" r="2" fill="#b9706a"/><circle cx="34" cy="43" r="2" fill="#b9706a"/>'
		. '<circle cx="22" cy="27" r="3" fill="#2b1406"/><circle cx="36" cy="27" r="3" fill="#2b1406"/><circle cx="23" cy="26" r="1" fill="#fff"/><circle cx="37" cy="26" r="1" fill="#fff"/>'
		. '<path d="M24 14q5-5 10 0" fill="none" stroke="#e3d6c1" stroke-width="3" stroke-linecap="round"/>'
		. '</g></svg>';
}

/**
 * La marmotte qui sort de la neige dans la montée.
 */
function bigm_vote_marmotte(): string {
	return '<svg viewBox="0 0 64 60" aria-hidden="true" focusable="false">'
		. '<g data-bv-marmotte-corps>'
		. '<ellipse cx="32" cy="46" rx="15" ry="20" fill="#8a5a3c"/><ellipse cx="32" cy="50" rx="9" ry="14" fill="#d9b58c"/>'
		. '<circle cx="20" cy="15" r="4.5" fill="#6f452b"/><circle cx="44" cy="15" r="4.5" fill="#6f452b"/>'
		. '<ellipse cx="32" cy="24" rx="14" ry="12.5" fill="#8a5a3c"/>'
		. '<ellipse cx="32" cy="29" rx="8" ry="6" fill="#e7cba6"/><ellipse cx="32" cy="26" rx="2.6" ry="1.9" fill="#2b1406"/>'
		. '<rect x="29.4" y="30" width="2.5" height="4.6" rx=".8" fill="#fff"/><rect x="32.2" y="30" width="2.5" height="4.6" rx=".8" fill="#fff"/>'
		. '<circle cx="25.5" cy="21" r="2.1" fill="#2b1406"/><circle cx="38.5" cy="21" r="2.1" fill="#2b1406"/><circle cx="26.1" cy="20.3" r=".7" fill="#fff"/><circle cx="39.1" cy="20.3" r=".7" fill="#fff"/>'
		. '<ellipse cx="19" cy="42" rx="4" ry="6" transform="rotate(20 19 42)" fill="#6f452b"/><ellipse cx="45" cy="42" rx="4" ry="6" transform="rotate(-20 45 42)" fill="#6f452b"/>'
		. '</g>'
		. '<path d="M0 60V52Q14 40 32 44T64 50V60Z" fill="#fff"/><path d="M0 52Q14 40 32 44T64 50" fill="none" stroke="#cfe0ea" stroke-width="1.5"/>'
		. '</svg>';
}

/**
 * Un skieur : dossard au numéro de sa box, tête = photo de l'influenceur (ou visage dessiné).
 *
 * @param int                             $n     Numéro du dossard.
 * @param array{0:string,1:string,2:string} $tenue Peau, bonnet, veste.
 * @param string                          $photo Adresse de la photo, ou vide.
 */
function bigm_vote_skieur( int $n, array $tenue, string $photo ): string {
	list( $peau, $bonnet, $veste ) = $tenue;
	$tete = '' !== $photo
		? '<defs><clipPath id="bv-tete-' . $n . '"><circle cx="32" cy="25" r="13"/></clipPath></defs><circle cx="32" cy="25" r="13" fill="' . $peau . '"/>'
			. '<image href="' . esc_url( $photo ) . '" x="19" y="12" width="26" height="26" preserveAspectRatio="xMidYMid slice" clip-path="url(#bv-tete-' . $n . ')"/>'
			. '<circle cx="32" cy="25" r="13" fill="none" stroke="#fff" stroke-width="2"/>'
		: '<circle cx="32" cy="25" r="13" fill="' . $peau . '"/><rect x="21.5" y="20" width="21" height="8.5" rx="4.2" fill="#2b1406"/><rect x="23.3" y="21.6" width="17.4" height="5.3" rx="2.6" fill="#8fd6f2"/>'
			. '<path d="M27.5 32.5q4.5 3.4 9 0" fill="none" stroke="#2b1406" stroke-width="1.8" stroke-linecap="round"/>';

	return '<svg class="bv-skieur__svg" viewBox="0 0 64 98" aria-hidden="true" focusable="false">'
		. '<ellipse cx="32" cy="93" rx="22" ry="4" fill="#9fc3d6" opacity=".45"/>'
		. '<rect x="20.5" y="74" width="8" height="22" rx="4" fill="#2b1406"/><rect x="35.5" y="74" width="8" height="22" rx="4" fill="#2b1406"/>'
		. '<rect x="20.5" y="90" width="8" height="6" rx="3" fill="' . $bonnet . '"/><rect x="35.5" y="90" width="8" height="6" rx="3" fill="' . $bonnet . '"/>'
		. '<path d="M11 48L5 86M53 48L59 86" stroke="#6b4a3a" stroke-width="2.4" stroke-linecap="round"/>'
		. '<path d="M26.5 62v15M37.5 62v15" stroke="#3a2416" stroke-width="8.5" stroke-linecap="round"/>'
		. '<path d="M22 44L12 49M42 44L52 49" stroke="' . $veste . '" stroke-width="7.5" stroke-linecap="round"/>'
		. '<rect x="19" y="36" width="26" height="31" rx="10" fill="' . $veste . '"/>'
		. '<rect x="23" y="42.5" width="18" height="16" rx="4" fill="#fff"/><text x="32" y="55" text-anchor="middle" font-size="12.5" font-weight="700" fill="#2b1406" font-family="Fredoka, system-ui, sans-serif">' . $n . '</text>'
		. '<circle cx="11.5" cy="48.5" r="4.2" fill="' . $bonnet . '"/><circle cx="52.5" cy="48.5" r="4.2" fill="' . $bonnet . '"/>'
		. $tete
		. '<path d="M20.4 18.6a13.4 13.4 0 0 1 23.2 0z" fill="' . $bonnet . '"/><rect x="19" y="16.6" width="26" height="4.6" rx="2.3" fill="' . $bonnet . '"/><rect x="19" y="16.6" width="26" height="4.6" rx="2.3" fill="#2b1406" opacity=".14"/>'
		. '<circle cx="32" cy="8" r="4.4" fill="' . $bonnet . '"/>'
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
		. ' data-chambery="' . esc_attr( implode( ',', $v['Chambéry'] ) ) . '" data-panne="' . esc_attr( implode( ',', $v['Tournus'] ) ) . '" data-marmotte="' . esc_attr( implode( ',', $v['Bourg-Saint-Maurice'] ) ) . '">'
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
		} elseif ( 'depart' === $genre ) {
			// La tour Eiffel, en trois traits.
			$picto = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 2.5v3M7.5 21.5Q11.4 15 12 5.5Q12.6 15 16.500 21.5M9.6 13.5h4.800M8.200 17.500h7.600"/></svg>';
		}
		$html .= '<span class="bv-repere bv-repere--' . $genre . '" data-bv-repere data-x="' . esc_attr( (string) $pt[0] ) . '" data-y="' . esc_attr( (string) $pt[1] ) . '" data-zoom="' . esc_attr( (string) $zoom ) . '">'
			. '<span class="bv-repere__in"><span class="bv-repere__pt">' . $picto . '</span><span class="bv-repere__nom">' . esc_html( $texte ) . '</span></span></span>';
	}
	return $html;
}

/**
 * Une bulle de bande dessinée, animée par la ligne de temps.
 *
 * @param string $nom    Identifiant (data-bv-bulle).
 * @param string $texte  Texte.
 * @param string $classe Variante : « cri » pour une onomatopée.
 */
function bigm_vote_bulle( string $nom, string $texte, string $classe = '' ): string {
	return '<span class="bv-bulle' . ( '' !== $classe ? ' bv-bulle--' . esc_attr( $classe ) : '' ) . '" data-bv-bulle="' . esc_attr( $nom ) . '">' . esc_html( $texte ) . '</span>';
}

/**
 * Le tableau d'arrivée : la piste de Tignes, le van garé et un skieur par box.
 *
 * @param array<int, array<string, mixed>> $boxes Box (bigm_vote_boxes()).
 */
function bigm_vote_piste( array $boxes ): string {
	$tenues  = bigm_vote_tenues();
	$skieurs = '';
	$traces  = '';
	$liste   = array_slice( $boxes, 0, 4 );
	if ( ! $liste ) {
		$liste = array_fill( 0, 4, array( 'influenceur' => null ) );
	}
	foreach ( $liste as $i => $b ) {
		$inf      = $b['influenceur'] ?? null;
		$skieurs .= '<div class="bv-skieur" data-bv-skieur><div class="bv-skieur__in">' . bigm_vote_skieur( $i + 1, $tenues[ $i % 4 ], (string) ( $inf['photo'] ?? '' ) ) . '</div>'
			. ( $inf ? '<span class="bv-skieur__nom" data-bv-skieur-nom>' . esc_html( (string) $inf['nom'] ) . '</span>' : '' ) . '</div>';
		$traces  .= '<path data-bv-trace pathLength="1" d=""/>';
	}
	$sapin = '<svg viewBox="0 0 30 44" aria-hidden="true" focusable="false"><rect x="13" y="34" width="4" height="9" fill="#6b4a3a"/><path d="M15 2l9 14h-5l8 11h-6l7 9H2l7-9H3l8-11H6z" fill="#2f6b4f"/><path d="M15 2l4 6.300-4-2.300-4 2.300z" fill="#fff"/></svg>';
	$porte = '<svg viewBox="0 0 20 34" aria-hidden="true" focusable="false"><path d="M4 33V3" stroke="#2b1406" stroke-width="2" stroke-linecap="round"/><path d="M4 4h13l-3 4.500 3 4.500H4z" fill="currentColor"/></svg>';

	return '<div class="bv-piste" data-bv-piste aria-hidden="true">'
		. '<div class="bv-piste__ciel"></div>'
		. '<svg class="bv-piste__monts" viewBox="0 0 400 170" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
		. '<path d="M0 170V96L46 44L78 82L132 18L176 78L214 40L262 104L312 30L356 86L400 52V170Z" fill="#c3ccd6"/>'
		. '<path d="M132 18L152 45L140 40L131 50L120 38L112 43ZM312 30L329 51L318 47L310 56L300 46L294 52ZM46 44L58 58L49 56L43 62L36 56ZM214 40L226 56L216 53L210 60L203 53Z" fill="#fff"/>'
		. '<path d="M0 170V120L60 92L120 126L190 84L250 122L330 90L400 118V170Z" fill="#dfe6ec"/></svg>'
		. '<svg class="bv-piste__pente" viewBox="0 0 400 300" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 34Q110 0 220 22T400 6V300H0Z" fill="#fff"/><path d="M0 34Q110 0 220 22T400 6" fill="none" stroke="#cfe0ea" stroke-width="2"/></svg>'
		. '<svg class="bv-piste__traces" data-bv-traces aria-hidden="true" focusable="false">' . $traces . '</svg>'
		. str_repeat( '<span class="bv-sapin" data-bv-sapin>' . $sapin . '</span>', 6 )
		. '<span class="bv-porte bv-porte--r" data-bv-porte>' . $porte . '</span><span class="bv-porte bv-porte--b" data-bv-porte>' . $porte . '</span><span class="bv-porte bv-porte--r" data-bv-porte>' . $porte . '</span><span class="bv-porte bv-porte--b" data-bv-porte>' . $porte . '</span>'
		. '<div class="bv-piste__van" data-bv-piste-van>' . bigm_vote_van( true ) . '</div>'
		. '<p class="bv-piste__panneau" data-bv-panneau>Tignes · 2 100 m</p>'
		. '<p class="bv-banniere" data-bv-banniere><span>À vous de voter !</span></p>'
		. $skieurs
		. '<i class="bv-pouf" data-bv-pouf></i>'
		. bigm_vote_bulle( 'oups', 'Oups !', 'cri' )
		. '</div>';
}

/**
 * La scène complète du trajet.
 *
 * @param array<string, mixed>             $r     Réglages.
 * @param array<int, array<string, mixed>> $boxes Box (bigm_vote_boxes()).
 */
function bigm_vote_scene( array $r, array $boxes ): string {
	$logo  = function_exists( 'bigm_child_logo' ) ? (string) ( bigm_child_logo()['url'] ?? '' ) : '';
	$resto = (string) $r['restaurant'];
	$resto = str_starts_with( $resto, '/' ) ? home_url( $resto ) : $resto;
	$minis = '';
	foreach ( array_slice( $boxes, 0, 6 ) as $b ) {
		if ( $b['mini'] ) {
			$minis .= '<img src="' . esc_url( $b['mini']['url'] ) . '" alt="" width="64" height="64" decoding="async" data-bv-colis>';
		}
	}
	$fleche = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 5v14M6 13l6 6 6-6"/></svg>';
	$etape  = static fn( string $sur, string $titre, string $texte, string $plus = '', bool $la = false ): string =>
		'<li class="bv-etape' . ( $la ? ' is-la' : '' ) . '" data-bv-etape><p class="bv-etape__sur">' . esc_html( $sur ) . '</p><p class="bv-etape__titre">' . esc_html( $titre ) . '</p><p>' . esc_html( $texte ) . '</p>' . $plus . '</li>';

	return '<div class="bv-scene" data-bv-scene>'
		. bigm_vote_carte()
		. '<div class="bv-reperes" aria-hidden="true">' . bigm_vote_reperes( $logo )
		// La vache et la marmotte sont posées sur la carte, comme les repères.
		. '<div class="bv-vache" data-bv-vache><div class="bv-vache__in" data-bv-vache-in>' . bigm_vote_vache() . '</div>' . bigm_vote_bulle( 'meuh', 'Meuh !', 'cri' ) . '<span class="bv-clic" data-bv-clic>Meuh !</span></div>'
		. '<div class="bv-marmotte" data-bv-marmotte><div class="bv-marmotte__in" data-bv-marmotte-in>' . bigm_vote_marmotte() . '</div>' . bigm_vote_bulle( 'fiit', 'Fiiit !', 'cri' ) . '<span class="bv-clic" data-bv-clic>Fiiit !</span></div>'
		. '</div>'
		. '<div class="bv-neige" data-bv-neige aria-hidden="true">' . str_repeat( '<i></i>', 26 ) . '</div>'
		. '<div class="bv-van" data-bv-van aria-hidden="true">'
		. '<div class="bv-gags">'
		. '<span class="bv-fumee" data-bv-fumee><i></i><i></i><i></i><i></i></span>'
		. '<span class="bv-triangle" data-bv-triangle><svg viewBox="0 0 30 28" aria-hidden="true" focusable="false"><path d="M15 2.500L28 25.500H2Z" fill="#fff" stroke="#e5422e" stroke-width="4" stroke-linejoin="round"/></svg></span>'
		. '<span class="bv-roue-folle" data-bv-roue-folle><svg viewBox="-15 -15 30 30" aria-hidden="true" focusable="false">' . bigm_vote_roue() . '</svg></span>'
		. bigm_vote_bulle( 'depart', 'En voiture !' )
		. bigm_vote_bulle( 'psch', 'Pschhh…', 'cri' )
		. bigm_vote_bulle( 'ohnon', 'Oh non, la roue !' )
		. bigm_vote_bulle( 'clac', 'Clac !', 'cri' )
		. bigm_vote_bulle( 'reparti', 'C’est reparti !' )
		. bigm_vote_bulle( 'miam', 'Miam !' )
		. bigm_vote_bulle( 'glisse', 'Ça glisse !' )
		. bigm_vote_bulle( 'tignes', 'Tignes !' )
		. '<span class="bv-clic" data-bv-clic>Pouet !</span>'
		. '</div>'
		. '<div class="bv-van__colis">' . $minis . '</div><div class="bv-van__caisse" data-bv-van-caisse>' . bigm_vote_van() . '</div></div>'
		. bigm_vote_piste( $boxes )
		. '<div class="bv-hud">' . bigm_vote_logos( $r, 'bv-logos--hud' )
		. '<p class="bv-hud__trajet" aria-hidden="true"><span>Paris</span><span class="bv-hud__fil"><i data-bv-fil></i></span><span>Tignes</span><b><span data-bv-km>0</span> km</b></p>'
		. '</div>'
		. '<ol class="bv-etapes">'
		. $etape( 'Départ', 'Paris, tout le monde à bord', '3 influenceurs, 1 van et une mission : trouver la prochaine Box du peuple.', '<p class="bv-defile" aria-hidden="true">Faites défiler pour prendre la route ' . $fleche . '</p><p class="bv-astuce" aria-hidden="true">Et touchez le van, pour voir.</p>', true )
		. $etape( 'Sur la route', 'Cap sur les Alpes', 'Près de 700 km jusqu’aux pistes. Tout roule… pour l’instant.' )
		. $etape( 'Panne', 'Une roue se fait la malle', 'En pleine Bourgogne. Heureusement, une charolaise a le sens du service.' )
		. $etape( 'Sur la route', 'Lyon en vue', 'Pas le temps pour un bouchon lyonnais : les box attendent à Chambéry.' )
		. $etape( 'Arrêt', 'Big M Chambéry', 'Les box montent à bord. Chacune est défendue par un influenceur.', '' !== $resto ? '<p><a class="bv-etape__lien" href="' . esc_url( $resto ) . '">Voir le restaurant</a></p>' : '' )
		. $etape( 'Dernière ligne droite', 'La montée vers Tignes', 'Albertville, Bourg-Saint-Maurice… Ça grimpe, ça glisse, et ça siffle dans les virages.' )
		. $etape( 'Arrivée', 'Tignes, tout le monde sur les skis', 'Un dossard par box. Reste à désigner la gagnante.', '<p><a class="btn bv-btn" href="#vote" data-bv-passer>Voter pour ma box</a></p>' )
		. '</ol>'
		. '<a class="bv-passer" href="#vote" data-bv-passer>Passer <span class="sr-only bv-sr">l’animation et aller au vote</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>'
		. '</div>';
}
