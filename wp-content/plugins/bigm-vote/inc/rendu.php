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
 * Logo de la campagne (« Big M × Fuze Tea ») : l'image choisie dans les réglages, sinon celle
 * livrée avec l'extension. Sans marque partenaire : le logo du site seul.
 *
 * @param array<string, mixed> $r      Réglages.
 * @param string               $classe Classe du bloc.
 */
function bigm_vote_logos( array $r, string $classe = '' ): string {
	$html = '<p class="bv-logos ' . esc_attr( $classe ) . '">';
	if ( '' !== (string) $r['partenaire'] ) {
		$img = bigm_vote_image( (int) $r['logo'], 'medium_large' );
		$img = $img ? $img : array( 'url' => BIGM_VOTE_URL . 'assets/img/logo-campagne.webp', 'largeur' => 960, 'hauteur' => 333 );
		return $html . '<img class="bv-logos__campagne" src="' . esc_url( $img['url'] ) . '" alt="' . esc_attr( 'Big M × ' . $r['partenaire'] ) . '" width="' . (int) $img['largeur'] . '" height="' . (int) $img['hauteur'] . '" decoding="async"></p>';
	}
	$logo = function_exists( 'bigm_child_logo' ) ? (array) bigm_child_logo() : array();
	if ( ! empty( $logo['url'] ) ) {
		$html .= '<img class="bv-logos__bigm" src="' . esc_url( (string) $logo['url'] ) . '" alt="Big M" width="56" height="56" decoding="async">';
	} else {
		$html .= '<strong>Big M</strong>';
	}
	return $html . '</p>';
}

/**
 * Aperçu réservé aux administrateurs (« ?apercu=1 ») : la page telle qu'elle sera à l'ouverture.
 */
function bigm_vote_apercu(): bool {
	return isset( $_GET['apercu'] ) && current_user_can( 'manage_options' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lecture seule.
}

/**
 * Le flyer de la campagne.
 *
 * @param bool $premier Première image de la page : chargée tout de suite, en priorité.
 */
function bigm_vote_flyer_html( bool $premier = false ): string {
	$f = bigm_vote_flyer();
	return '<figure class="bv-flyer"><img src="' . esc_url( $f['url'] ) . '"' . ( '' !== $f['srcset'] ? ' srcset="' . esc_attr( $f['srcset'] ) . '" sizes="(min-width: 1120px) 1040px, 94vw"' : '' )
		. ' alt="' . esc_attr( $f['alt'] ) . '" width="' . (int) $f['largeur'] . '" height="' . (int) $f['hauteur'] . '" decoding="async"' . ( $premier ? ' fetchpriority="high"' : ' loading="lazy"' ) . '></figure>';
}

/**
 * Liens du bas de page : « Suivez l'aventure » et mentions.
 *
 * @param array<string, mixed> $r Réglages.
 */
function bigm_vote_pied( array $r ): string {
	$mentions = array_filter( array_map( 'trim', explode( "\n", (string) $r['mentions'] ) ) );
	return ( '' !== (string) $r['suivre_url'] ? '<p class="bv-suivre"><a href="' . esc_url( (string) $r['suivre_url'] ) . '" target="_blank" rel="noopener">' . bigm_vote_icone( 'snapchat' ) . '<span>' . esc_html( (string) $r['suivre_texte'] ) . ' <span class="sr-only bv-sr">(nouvel onglet)</span></span></a></p>' : '' )
		. ( $mentions ? '<p class="bv-mentions">' . implode( '<br>', array_map( 'esc_html', $mentions ) ) . '</p>' : '' );
}

/**
 * Écran d'attente : avant l'ouverture, la page ne montre que le flyer et un compte à rebours. Ni
 * le trajet ni les box ne sont dans le HTML. À l'heure dite, le script recharge la page.
 */
function bigm_vote_attente(): string {
	$r     = bigm_vote_reglages();
	$debut = bigm_vote_debut_ts();
	$quand = bigm_vote_date_texte( $debut );

	wp_enqueue_style( 'bigm-vote' );
	wp_enqueue_script( 'bigm-vote' );

	$case = static fn( string $cle, string $nom ): string => '<span class="bv-rebours__case"><b data-bv-rebours-' . $cle . '>--</b><span>' . $nom . '</span></span>';
	$sur  = 'La Box du peuple' . ( '' !== (string) $r['partenaire'] ? ' · Big M × ' . $r['partenaire'] : '' );

	return '<div class="bv bv--attente" data-bv data-bv-attente data-api="' . esc_url( rest_url( 'bigm/v1/vote' ) ) . '" data-debut="' . esc_attr( (string) $debut ) . '">'
		. '<section class="bv-attente">'
		. '<div class="bv-neige bv-neige--attente" aria-hidden="true">' . str_repeat( '<i></i>', 26 ) . '</div>'
		. bigm_vote_flyer_html( true )
		. '<p class="bv-attente__sur">' . esc_html( $sur ) . '</p>'
		. '<h1 class="bv-attente__titre">' . esc_html( (string) $r['attente_titre'] ) . '</h1>'
		. '<div class="bv-rebours" data-bv-rebours>'
		. '<p class="bv-rebours__sur" data-bv-rebours-sur>Ouverture dans</p>'
		. '<div class="bv-rebours__cases" role="timer" aria-label="Temps restant avant l’ouverture">' . $case( 'j', 'jours' ) . $case( 'h', 'heures' ) . $case( 'm', 'minutes' ) . $case( 's', 'secondes' ) . '</div>'
		. '<div class="bv-rebours__route" aria-hidden="true"><div class="bv-rebours__van"><i></i><i></i><i></i>' . bigm_vote_van() . '</div></div>'
		. '</div>'
		. '<p class="bv-attente__date">Rendez-vous <strong>' . esc_html( $quand ) . '</strong></p>'
		. ( '' !== (string) $r['attente_texte'] ? '<p class="bv-attente__texte">' . esc_html( (string) $r['attente_texte'] ) . '</p>' : '' )
		. '<noscript><p class="bv-message">La page ouvre ' . esc_html( $quand ) . '.</p></noscript>'
		. bigm_vote_pied( $r )
		. '</section></div>';
}

/**
 * Page complète : trajet animé puis vote.
 */
function bigm_vote_rendu(): string {
	$r      = bigm_vote_reglages();
	$boxes  = bigm_vote_boxes();
	$fin    = bigm_vote_fin_ts();
	$quand  = bigm_vote_fin_texte();
	$apercu = bigm_vote_apercu();

	if ( ! $apercu && ! bigm_vote_commence() ) {
		return bigm_vote_attente();
	}

	wp_enqueue_style( 'bigm-vote' );
	if ( '1' === $r['animation'] ) {
		// Avant vote.js, qui s'en sert : GSAP puis la ligne de temps du trajet.
		wp_enqueue_script( 'bigm-vote-trajet' );
	}
	wp_enqueue_script( 'bigm-vote' );

	$html = '<div class="bv" data-bv data-api="' . esc_url( rest_url( 'bigm/v1/vote' ) ) . '" data-fin="' . esc_attr( (string) $fin ) . '" data-quand="' . esc_attr( $quand ) . '" data-quand-debut="' . esc_attr( bigm_vote_date_texte( bigm_vote_debut_ts() ) ) . '" data-titre="' . esc_attr( (string) $r['titre'] ) . '">';
	if ( $apercu && ! bigm_vote_commence() ) {
		$html .= '<p class="bv-apercu">Aperçu réservé aux administrateurs : les visiteurs voient l’écran d’attente jusqu’à ' . esc_html( bigm_vote_date_texte( bigm_vote_debut_ts() ) ) . '.</p>';
	}

	if ( '1' === $r['animation'] ) {
		$html .= '<section class="bv-trajet" id="trajet" data-bv-trajet aria-label="Le trajet : de Paris à Tignes, avec un arrêt chez Big M Chambéry">'
			. bigm_vote_scene( $r, $boxes )
			. '</section>';
	}

	$html .= '<section class="bv-vote" id="vote" data-bv-vote>'
		. '<header class="bv-vote__entete">'
		// Le flyer porte déjà les logos des deux marques.
		. ( '1' === $r['flyer_vote'] ? bigm_vote_flyer_html( '1' !== $r['animation'] ) : bigm_vote_logos( $r ) )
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

	$html .= '</ul>'
		. '<p class="bv-total" data-bv-total hidden></p>'
		. '<p class="bv-partage" data-bv-partage hidden><button type="button" class="btn btn--outline bv-btn bv-btn--contour">Faire voter mes amis</button></p>'
		. '<noscript><p class="bv-message">Activez JavaScript dans votre navigateur pour voter.</p></noscript>'
		. bigm_vote_pied( $r )
		. '</section></div>';

	return $html;
}

add_shortcode( 'bigm_vote', 'bigm_vote_rendu' );

/**
 * Déclare les styles et les scripts de la page (chargés seulement là où elle s'affiche).
 */
function bigm_vote_scripts(): void {
	wp_register_style( 'bigm-vote', BIGM_VOTE_URL . 'assets/vote.css', array(), BIGM_VOTE_VERSION );
	// GSAP 3.15 (licence standard, gratuite) : servi par le site, pas par un CDN.
	wp_register_script( 'bigm-vote-gsap', BIGM_VOTE_URL . 'assets/gsap.min.js', array(), '3.15.0', array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_register_script( 'bigm-vote-trajet', BIGM_VOTE_URL . 'assets/trajet.js', array( 'bigm-vote-gsap' ), BIGM_VOTE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_register_script( 'bigm-vote', BIGM_VOTE_URL . 'assets/vote.js', array(), BIGM_VOTE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	if ( bigm_vote_est_la_page() ) {
		// Dans l'en-tête de la page du vote : pas de saut de mise en page à l'arrivée.
		wp_enqueue_style( 'bigm-vote' );
	}
}
add_action( 'wp_enqueue_scripts', 'bigm_vote_scripts', 30 );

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
 * Avant l'ouverture, la page en cache est l'écran d'attente : sa durée de cache s'arrête à l'heure
 * de l'ouverture, pour que la première visite d'après montre le trajet et le vote.
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( is_user_logged_in() || ! bigm_vote_est_la_page() || bigm_vote_commence() ) {
			return;
		}
		do_action( 'litespeed_control_set_ttl', max( 10, bigm_vote_debut_ts() - time() ), 'Big M : ouverture du vote des Box' );
	}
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
		if ( empty( $page['image'] ) && ! empty( $r['flyer'] ) ) {
			$page['image'] = (int) $r['flyer'];
		}
		if ( ! bigm_vote_commence() ) {
			// Avant l'ouverture, rien des box ne sort de la page, description comprise.
			if ( function_exists( 'bigm_seo_extrait' ) ) {
				$page['description'] = bigm_seo_extrait( (string) $r['attente_titre'] . ' : ' . (string) $r['attente_texte'] . ' Rendez-vous ' . bigm_vote_date_texte( bigm_vote_debut_ts() ) . '.' );
			}
			return $page;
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
