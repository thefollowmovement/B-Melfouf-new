<?php
/**
 * Page « Réglages Big M » : lien Commander, page Restaurants, applis, réseaux sociaux, contact,
 * chiffres de la franchise. Une seule option : bigm_reglages.
 *
 * @package BigM\Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Champs de la page, par section. Types : url, email, text, annees, euros, pourcent.
 *
 * Types : url, email, text, long, case, annees, euros, pourcent, jours, appels, media, slider, regles, plateformes.
 *
 * @return array<string, array{titre: string, aide?: string, champs: array<string, array{label: string, type: string, defaut: mixed, aide?: string, case?: string}>}>
 */
function bigm_reglages_champs(): array {
	return array(
		'commande'   => array(
			'titre'  => 'Commande',
			'aide'   => 'Les boutons « Commander » du site ouvrent une fenêtre : le visiteur choisit son restaurant (position ou recherche), gardé dans son navigateur, puis la plateforme ou l’appel. Liens de chaque restaurant : Restaurants → Liens de commande. Pour qu’un bouton d’Elementor ouvre la fenêtre, lui donner le lien #commander. Une fiche produit peut avoir son propre lien : il ouvre alors directement ce lien.',
			'champs' => array(
				'commande_fenetre'     => array(
					'label'  => 'Fenêtre Commander',
					'type'   => 'case',
					'case'   => 'Les boutons Commander ouvrent la fenêtre (sinon, ils mènent au lien ci-dessous)',
					'defaut' => '1',
				),
				'commander_url'        => array(
					'label'  => 'Lien Commander par défaut',
					'type'   => 'url',
					'aide'   => 'Sans JavaScript ou sans fenêtre ; dans la fenêtre, lien « Commander sans choisir de restaurant ». Les paramètres de suivi (?srsltid=…) sont retirés.',
					'defaut' => '',
				),
				'commande_titre'       => array(
					'label'  => 'Titre de la fenêtre',
					'type'   => 'text',
					'defaut' => 'Commander',
				),
				'commande_texte'       => array(
					'label'  => 'Texte du choix du restaurant',
					'type'   => 'long',
					'defaut' => 'Choisissez votre restaurant : nous le gardons en mémoire pour vos prochaines commandes et pour ses promos.',
				),
				'commande_plateformes' => array(
					'label'  => 'Plateformes',
					'type'   => 'plateformes',
					'defaut' => function_exists( 'bigm_commande_plateformes_defaut' ) ? bigm_commande_plateformes_defaut() : array(),
				),
				'commande_tel_titre'   => array(
					'label'  => 'Bouton d’appel : titre',
					'type'   => 'text',
					'defaut' => 'Appeler pour commander',
				),
				'commande_tel_texte'   => array(
					'label'  => 'Bouton d’appel : texte',
					'type'   => 'text',
					'defaut' => 'Le restaurant livre lui-même',
				),
			),
		),
		'navigation' => array(
			'titre'  => 'Navigation',
			'aide'   => 'Lien « Restaurants » de l’en-tête. Vide : /restaurants/. Les autres liens se règlent dans Apparence → Menus.',
			'champs' => array(
				'restaurants_url' => array(
					'label'  => 'Page Restaurants',
					'type'   => 'url',
					'defaut' => '',
				),
			),
		),
		'carte'      => array(
			'titre'  => 'La carte',
			'aide'   => 'Page /carte/ et bandeau des allergènes. Les pages des catégories prennent leur titre, leur texte et leurs bannières dans Produits → Catégories.',
			'champs' => array(
				'carte_titre'      => array(
					'label'  => 'Titre de la carte',
					'type'   => 'text',
					'defaut' => 'Notre carte',
				),
				'carte_texte'      => array(
					'label'  => 'Texte sous le titre',
					'type'   => 'long',
					'defaut' => "Tous nos produits sont 100\u{202F}% halal. La carte peut varier selon les restaurants.",
				),
				'carte_slider'     => array(
					'label'  => 'Bannières de la carte',
					'type'   => 'slider',
					'defaut' => 0,
				),
				'carte_nouveautes' => array(
					'label'  => 'Nouveautés en premier',
					'type'   => 'case',
					'case'   => 'Dans chaque catégorie, les nouveautés passent en tête, les plus récentes d’abord (groupe « Nouveautés » si la catégorie a des sous-catégories)',
					'aide'   => 'Nouveauté : produit au badge « Nouveau » (ou « Nouveauté ») ou rangé dans la catégorie Nouveautés. Pour en retirer un, enlever son badge.',
					'defaut' => '1',
				),
				'carte_secousse'   => array(
					'label'  => 'Faire bouger les nouveautés',
					'type'   => 'case',
					'case'   => 'Les vignettes des nouveautés se secouent trois fois quand elles apparaissent (pas sur une page où tout est nouveau, jamais si le visiteur a réduit les animations)',
					'defaut' => '1',
				),
				'allergenes_titre' => array(
					'label'  => 'Bandeau des allergènes : titre',
					'type'   => 'text',
					'defaut' => 'Allergènes',
				),
				'allergenes_texte' => array(
					'label'  => 'Bandeau des allergènes : texte',
					'type'   => 'long',
					'defaut' => 'Chaque fiche produit indique les 14 allergènes à déclaration obligatoire. Dans chaque catégorie, filtrez les produits selon vos allergies.',
				),
				'allergenes_note'  => array(
					'label'  => 'Note des fiches produit',
					'type'   => 'long',
					'defaut' => 'Ces informations portent sur les 14 allergènes à déclaration obligatoire et viennent de nos fournisseurs. En cuisine, un contact accidentel avec d’autres allergènes ne peut pas être exclu.',
				),
			),
		),
		'referencement' => array(
			'titre'  => 'Référencement',
			'aide'   => 'Image affichée quand une page est partagée (Facebook, WhatsApp, LinkedIn…) et qu’elle n’a ni image de partage ni image mise en avant. 1200 × 630 conseillé. Titres et descriptions : bloc « Référencement » de chaque page, article ou produit, et de chaque catégorie.',
			'champs' => array(
				'partage_image' => array(
					'label'  => 'Image de partage par défaut',
					'type'   => 'media',
					'defaut' => 0,
				),
				'llms_actif'    => array(
					'label'  => 'Fichier llms.txt',
					'type'   => 'case',
					'case'   => 'Publier https://bigm-burger.fr/llms.txt, le résumé du site pour les assistants d’IA (ChatGPT, Claude, Perplexity…), tenu à jour seul : carte, restaurants, franchise, actualités',
					'aide'   => 'Désactiver l’option LLMs.txt de l’extension Hostinger, qui écrit le même fichier.',
					'defaut' => '1',
				),
				'audience'      => array(
					'label'  => 'Mesure d’audience',
					'type'   => 'case',
					'case'   => 'Compter tous les visiteurs, sans cookie (anonyme, exemptée de consentement) : Réglages Big M → Audience',
					'aide'   => 'Complète Google Analytics, qui ne compte que les visiteurs qui acceptent les cookies.',
					'defaut' => '1',
				),
				'indexnow_actif' => array(
					'label'  => 'IndexNow',
					'type'   => 'case',
					'case'   => 'Prévenir les moteurs de recherche qui lisent IndexNow (Bing, Yandex, Seznam, Naver) de chaque changement',
					'aide'   => function_exists( 'bigm_indexnow_resume' ) ? bigm_indexnow_resume() : '',
					'defaut' => '1',
				),
				'llms_resume'   => array(
					'label'  => 'llms.txt : présentation',
					'type'   => 'long',
					'aide'   => 'Deux ou trois phrases en tête du fichier. Les informations pratiques (halal, prix, allergènes, commande) et les listes sont ajoutées seules.',
					'defaut' => 'Big M est une chaîne française de restauration rapide 100 % halal, née à Bondy en 2019 : burgers, poulet, wraps, menus et box à partager. On y mange sur place, à emporter ou en livraison.',
				),
			),
		),
		'google'       => array(
			'titre'  => 'Google (horaires et avis)',
			'aide'   => 'Pour les restaurants qui ont un Place ID, bigm-core demande à Google, chaque nuit et par petits groupes, les horaires puis la note et les avis. Une visite de fiche n’appelle jamais Google : les avis restent en mémoire jusqu’au passage suivant. Google offre 1 000 appels gratuits par mois et par catégorie ; au-delà du plafond, plus aucun appel jusqu’au mois suivant. Cette planification remplace la « Synchronisation automatique » des fiches. Le bouton « Synchroniser » d’une fiche et « Actualiser » du tableau de bord de StoreLocatore comptent aussi.',
			'champs' => array(
				'google_horaires_jours' => array(
					'label'  => 'Horaires : tous les',
					'type'   => 'jours',
					'defaut' => 3,
				),
				'google_avis_jours'     => array(
					'label'  => 'Note et avis : tous les',
					'type'   => 'jours',
					'defaut' => 7,
				),
				'google_plafond'        => array(
					'label'  => 'Plafond par catégorie',
					'type'   => 'appels',
					'defaut' => 900,
				),
			),
		),
		'avis'         => array(
			'titre'  => 'Avis : récapitulatif par e-mail',
			'aide'   => 'Un e-mail aux couleurs de Big M avec, par restaurant, la note Google et son évolution, les nouveaux avis Google et les retours privés laissés sur la page d’avis du site (QR code). Aperçu et envoi d’essai : Restaurants → Récapitulatif des avis.',
			'champs' => array(
				'recap_email'       => array(
					'label'  => 'Adresse générale',
					'type'   => 'email',
					'aide'   => 'Reçoit le récapitulatif de tous les restaurants. Vide : pas d’envoi général.',
					'defaut' => '',
				),
				'recap_restaurants' => array(
					'label'  => 'Restaurants',
					'type'   => 'case',
					'case'   => 'Envoyer aussi à chaque restaurant son propre récapitulatif',
					'aide'   => 'À l’adresse « Email du responsable » de sa fiche (onglet Intégrations), seulement s’il y a du nouveau.',
					'defaut' => '1',
				),
				'recap_frequence'   => array(
					'label'   => 'Fréquence',
					'type'    => 'choix',
					'options' => array(
						'semaine' => 'Chaque lundi à 9 h (semaine écoulée)',
						'jour'    => 'Chaque jour à 9 h (veille)',
						'mois'    => 'Le 1er du mois à 9 h (mois écoulé)',
						'aucune'  => 'Jamais (envoi à la main seulement)',
					),
					'defaut'  => 'semaine',
				),
			),
		),
		'redirections' => array(
			'titre'  => 'Redirections',
			'aide'   => 'Adresses de l’ancien site renvoyées vers le nouveau (301), une règle par ligne : « /ancienne/ /nouvelle/ ». « /debut/* /autre/* » couvre toutes les adresses qui commencent ainsi ; [commander] renvoie vers le lien Commander. Une règle ne joue que si l’adresse n’existe pas sur le site. Les adresses introuvables sont listées en bas de page.',
			'champs' => array(
				'redirections' => array(
					'label'  => 'Règles',
					'type'   => 'regles',
					'defaut' => function_exists( 'bigm_redirections_par_defaut' ) ? bigm_redirections_par_defaut() : '',
				),
			),
		),
		'appli'      => array(
			'titre'  => 'Appli Big M',
			'aide'   => 'Liens des badges du bloc « Bande appli » d’Elementor et, si la case est cochée, du pied de page. Un lien vide masque son badge.',
			'champs' => array(
				'pied_stores'    => array(
					'label'  => 'Pied de page',
					'type'   => 'case',
					'case'   => 'Afficher les badges App Store et Google Play dans le pied de page',
					'defaut' => '0',
				),
				'appstore_url'   => array(
					'label'  => 'App Store',
					'type'   => 'url',
					'defaut' => 'https://apps.apple.com/fr/app/big-m/id6444707190',
				),
				'googleplay_url' => array(
					'label'  => 'Google Play',
					'type'   => 'url',
					'defaut' => 'https://play.google.com/store/apps/details?id=com.dishop.big&gl=FR',
				),
			),
		),
		'reseaux'    => array(
			'titre'  => 'Réseaux sociaux',
			'aide'   => 'Un champ vide n’affiche pas l’icône dans le pied de page.',
			'champs' => array(
				'instagram_url' => array(
					'label'  => 'Instagram',
					'type'   => 'url',
					'defaut' => 'https://www.instagram.com/bigm_officiel/',
				),
				'snapchat_url'  => array(
					'label'  => 'Snapchat',
					'type'   => 'url',
					'defaut' => 'https://www.snapchat.com/add/bigm.officiel',
				),
				'x_url'         => array(
					'label'  => 'X (Twitter)',
					'type'   => 'url',
					'defaut' => 'https://twitter.com/BigM_officiel',
				),
				'tiktok_url'    => array(
					'label'  => 'TikTok',
					'type'   => 'url',
					'defaut' => '',
				),
				'facebook_url'  => array(
					'label'  => 'Facebook',
					'type'   => 'url',
					'defaut' => '',
				),
				'youtube_url'   => array(
					'label'  => 'YouTube',
					'type'   => 'url',
					'defaut' => '',
				),
			),
		),
		'contact'    => array(
			'titre'  => 'Contact',
			'champs' => array(
				'contact_email' => array(
					'label'  => 'E-mail de contact',
					'type'   => 'email',
					'defaut' => 'contact@bigm-burger.fr',
				),
				'siege'         => array(
					'label'  => 'Siège',
					'type'   => 'text',
					'defaut' => 'Villeneuve-la-Garenne',
				),
				'pied_mention'  => array(
					'label'  => 'Mention du pied de page',
					'type'   => 'text',
					'defaut' => "Big M, c'est ça qu'on aime\u{202F}!",
				),
			),
		),
		'franchise'  => array(
			'titre'  => 'Franchise',
			'aide'   => 'Chiffres affichés sur la page « Devenir franchisé ».',
			'champs' => array(
				'franchise_duree'                   => array(
					'label'  => 'Durée du contrat',
					'type'   => 'annees',
					'defaut' => 5,
				),
				'franchise_droit_entree'            => array(
					'label'  => 'Droit d’entrée',
					'type'   => 'euros',
					'defaut' => 30000,
				),
				'franchise_formation'               => array(
					'label'  => 'Formation',
					'type'   => 'euros',
					'defaut' => 5000,
				),
				'franchise_redevance_enseigne'      => array(
					'label'  => 'Redevance d’enseigne',
					'type'   => 'pourcent',
					'defaut' => 5,
				),
				'franchise_redevance_communication' => array(
					'label'  => 'Redevance communication',
					'type'   => 'pourcent',
					'defaut' => 2,
				),
			),
		),
	);
}

/**
 * Tous les champs à plat : clé => définition.
 *
 * @return array<string, array{label: string, type: string, defaut: string|int}>
 */
function bigm_reglages_definitions(): array {
	return array_merge( ...array_values( array_column( bigm_reglages_champs(), 'champs' ) ) );
}

/**
 * Valeur d'un réglage (brute : URL, nombre, texte).
 *
 * @param string $cle Clé du réglage.
 * @return string|int|float
 */
function bigm_reglage( string $cle ) {
	$defs    = bigm_reglages_definitions();
	$valeurs = (array) get_option( 'bigm_reglages', array() );
	if ( array_key_exists( $cle, $valeurs ) ) {
		return $valeurs[ $cle ];
	}
	return $defs[ $cle ]['defaut'] ?? '';
}

/**
 * Valeur d'un réglage mise en forme pour l'affichage : « 30 000 € HT », « 5 % », « 5 ans ».
 *
 * @param string $cle Clé du réglage.
 */
function bigm_reglage_texte( string $cle ): string {
	$type   = bigm_reglages_definitions()[ $cle ]['type'] ?? 'text';
	$valeur = bigm_reglage( $cle );
	if ( '' === $valeur ) {
		return '';
	}
	// Toujours à la française, quelle que soit la langue du site : 30 000 et 5,5.
	$nombre = static fn( $v ): string => rtrim( rtrim( number_format( (float) $v, 2, ',', "\u{202F}" ), '0' ), ',' );
	switch ( $type ) {
		case 'euros':
			return $nombre( $valeur ) . "\u{202F}€\u{00A0}HT";
		case 'pourcent':
			return $nombre( $valeur ) . "\u{202F}%";
		case 'annees':
			return $nombre( $valeur ) . "\u{00A0}" . ( (float) $valeur >= 2 ? 'ans' : 'an' );
		default:
			return (string) $valeur;
	}
}

/**
 * Nettoie les réglages envoyés par le formulaire.
 *
 * @param mixed $input Valeurs reçues.
 * @return array<string, string|int|float>
 */
function bigm_reglages_nettoyer( $input ): array {
	$input = is_array( $input ) ? $input : array();
	$out   = array();
	foreach ( bigm_reglages_definitions() as $cle => $def ) {
		if ( 'plateformes' === $def['type'] ) {
			$out[ $cle ] = bigm_commande_nettoyer_plateformes( $input[ $cle ] ?? array() );
			continue;
		}
		$v = is_scalar( $input[ $cle ] ?? '' ) ? trim( (string) ( $input[ $cle ] ?? '' ) ) : '';
		switch ( $def['type'] ) {
			case 'url':
				$out[ $cle ] = 'commander_url' === $cle ? bigm_lien_commande_propre( $v ) : esc_url_raw( $v );
				break;
			case 'case':
				$out[ $cle ] = '1' === $v ? '1' : '0';
				break;
			case 'email':
				$out[ $cle ] = sanitize_email( $v );
				break;
			case 'choix':
				$out[ $cle ] = isset( $def['options'][ $v ] ) ? $v : (string) $def['defaut'];
				break;
			case 'long':
			case 'regles':
				$out[ $cle ] = sanitize_textarea_field( (string) ( $input[ $cle ] ?? '' ) );
				break;
			case 'media':
				$out[ $cle ] = bigm_nettoyer_media( $input[ $cle ] ?? 0, 'image/' );
				break;
			case 'slider':
				$out[ $cle ] = 'bigm_slider' === get_post_type( (int) $v ) ? (int) $v : 0;
				break;
			case 'euros':
			case 'pourcent':
			case 'annees':
			case 'jours':
			case 'appels':
				$v           = str_replace( array( ' ', "\u{00A0}", "\u{202F}", ',' ), array( '', '', '', '.' ), $v );
				$out[ $cle ] = '' === $v ? '' : max( 0, round( (float) $v, 2 ) );
				break;
			default:
				$out[ $cle ] = sanitize_text_field( $v );
		}
	}
	return $out;
}

add_action(
	'admin_init',
	static function () {
		register_setting(
			'bigm_reglages',
			'bigm_reglages',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'bigm_reglages_nettoyer',
				'default'           => array(),
			)
		);
	}
);

add_action(
	'admin_menu',
	static function () {
		add_menu_page( 'Réglages Big M', 'Réglages Big M', 'manage_options', 'bigm-reglages', 'bigm_reglages_page', 'dashicons-store', 23 );
	}
);

/**
 * Page des réglages.
 */
function bigm_reglages_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$unites = array(
		'euros'    => '€ HT',
		'pourcent' => '%',
		'annees'   => 'ans',
		'jours'    => 'jours',
		'appels'   => 'appels par mois',
	);
	?>
	<div class="wrap bigm-reglages">
		<h1>Réglages Big M</h1>
		<?php settings_errors(); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'bigm_reglages' ); ?>
			<?php foreach ( bigm_reglages_champs() as $ancre => $section ) : ?>
				<h2 id="<?php echo esc_attr( $ancre ); ?>"><?php echo esc_html( $section['titre'] ); ?></h2>
				<?php if ( ! empty( $section['aide'] ) ) : ?>
					<p class="description"><?php echo esc_html( $section['aide'] ); ?></p>
				<?php endif; ?>
				<table class="form-table" role="presentation">
					<?php
					foreach ( $section['champs'] as $cle => $def ) :
						$valeur  = bigm_reglage( $cle );
						$numeric = isset( $unites[ $def['type'] ] );
						$type    = $numeric ? 'number' : ( 'text' === $def['type'] ? 'text' : $def['type'] );
						?>
						<tr>
							<th scope="row"><label for="bigm_<?php echo esc_attr( $cle ); ?>"><?php echo esc_html( $def['label'] ); ?></label></th>
							<td>
								<?php if ( 'case' === $def['type'] ) : ?>
									<input type="hidden" name="bigm_reglages[<?php echo esc_attr( $cle ); ?>]" value="0">
									<label><input type="checkbox" id="bigm_<?php echo esc_attr( $cle ); ?>" name="bigm_reglages[<?php echo esc_attr( $cle ); ?>]" value="1"<?php checked( '1', (string) $valeur ); ?>> <?php echo esc_html( $def['case'] ?? '' ); ?></label>
								<?php elseif ( 'plateformes' === $def['type'] ) : ?>
									<?php bigm_reglages_plateformes( is_array( $valeur ) ? $valeur : array() ); ?>
								<?php elseif ( 'slider' === $def['type'] ) : ?>
									<select id="bigm_<?php echo esc_attr( $cle ); ?>" name="bigm_reglages[<?php echo esc_attr( $cle ); ?>]">
										<option value="0">— Aucun —</option>
										<?php foreach ( bigm_sliders_liste() as $slider ) : ?>
											<option value="<?php echo (int) $slider->ID; ?>"<?php selected( (int) $valeur, $slider->ID ); ?>><?php echo esc_html( get_the_title( $slider ) ); ?></option>
										<?php endforeach; ?>
									</select>
									<p class="description">Un slider du menu Sliders, affiché en format bannière.</p>
								<?php elseif ( 'choix' === $def['type'] ) : ?>
									<select id="bigm_<?php echo esc_attr( $cle ); ?>" name="bigm_reglages[<?php echo esc_attr( $cle ); ?>]">
										<?php foreach ( (array) $def['options'] as $option => $libelle ) : ?>
											<option value="<?php echo esc_attr( (string) $option ); ?>"<?php selected( (string) $valeur, (string) $option ); ?>><?php echo esc_html( $libelle ); ?></option>
										<?php endforeach; ?>
									</select>
								<?php elseif ( 'media' === $def['type'] ) : ?>
									<?php bigm_champ_media( 'bigm_reglages[' . $cle . ']', (int) $valeur, 'image', '' ); ?>
								<?php elseif ( 'regles' === $def['type'] ) : ?>
									<textarea id="bigm_<?php echo esc_attr( $cle ); ?>" name="bigm_reglages[<?php echo esc_attr( $cle ); ?>]" rows="16" class="large-text code" spellcheck="false"><?php echo esc_textarea( (string) $valeur ); ?></textarea>
								<?php elseif ( 'long' === $def['type'] ) : ?>
									<textarea id="bigm_<?php echo esc_attr( $cle ); ?>" name="bigm_reglages[<?php echo esc_attr( $cle ); ?>]" rows="3" class="large-text"><?php echo esc_textarea( (string) $valeur ); ?></textarea>
								<?php else : ?>
									<input type="<?php echo esc_attr( $type ); ?>" id="bigm_<?php echo esc_attr( $cle ); ?>" name="bigm_reglages[<?php echo esc_attr( $cle ); ?>]" value="<?php echo esc_attr( (string) $valeur ); ?>" class="<?php echo $numeric ? 'small-text' : 'regular-text'; ?>"<?php echo $numeric ? ' min="0" step="any"' : ''; ?>>
								<?php endif; ?>
								<?php if ( $numeric ) : ?>
									<?php echo esc_html( $unites[ $def['type'] ] ); ?>
								<?php endif; ?>
								<?php if ( ! empty( $def['aide'] ) ) : ?>
									<p class="description"><?php echo esc_html( $def['aide'] ); ?></p>
								<?php endif; ?>
								<?php if ( ! in_array( $def['type'], array( 'slider', 'regles', 'media', 'case', 'plateformes', 'choix' ), true ) && ! str_starts_with( $cle, 'recap_' ) ) : ?>
									<p class="description"><code>[bigm_reglage cle="<?php echo esc_html( $cle ); ?>"]</code><?php echo $numeric && '' !== $valeur ? ' → ' . esc_html( bigm_reglage_texte( $cle ) ) : ''; ?></p>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php do_action( 'bigm_reglages_section', $ancre ); ?>
			<?php endforeach; ?>
			<?php submit_button(); ?>
		</form>
		<p class="description">Les codes entre crochets s’insèrent dans un widget Texte d’Elementor pour afficher la valeur à jour.</p>
		<?php do_action( 'bigm_reglages_apres' ); ?>
	</div>
	<?php
}

/**
 * Tableau des plateformes de commande : une ligne par plateforme, deux lignes vides pour en
 * ajouter, ordre par glisser-déposer. Vider le nom retire la plateforme.
 *
 * @param array<int, array{id: string, nom: string, texte: string, couleur: string, logo: int}> $liste Plateformes.
 */
function bigm_reglages_plateformes( array $liste ): void {
	$lignes = array_merge(
		$liste,
		array_fill(
			0,
			2,
			array(
				'id'      => '',
				'nom'     => '',
				'texte'   => 'Livraison',
				'couleur' => '#2b1406',
				'logo'    => 0,
			)
		)
	);
	?>
	<table class="widefat bigm-plateformes">
		<thead>
			<tr><th scope="col"><span class="screen-reader-text">Ordre</span></th><th scope="col">Nom</th><th scope="col">Texte sous le nom</th><th scope="col">Couleur</th><th scope="col">Logo (carré, facultatif)</th></tr>
		</thead>
		<tbody>
			<?php foreach ( $lignes as $i => $p ) : ?>
				<?php $n = 'bigm_reglages[commande_plateformes][' . $i . ']'; ?>
				<tr>
					<td class="bigm-plateformes__poignee" title="Glisser pour changer l’ordre" aria-hidden="true">⋮⋮</td>
					<td>
						<input type="hidden" name="<?php echo esc_attr( $n ); ?>[id]" value="<?php echo esc_attr( $p['id'] ); ?>">
						<input type="text" name="<?php echo esc_attr( $n ); ?>[nom]" value="<?php echo esc_attr( $p['nom'] ); ?>" placeholder="<?php echo '' === $p['id'] ? 'Nouvelle plateforme' : ''; ?>" aria-label="Nom de la plateforme">
					</td>
					<td><input type="text" name="<?php echo esc_attr( $n ); ?>[texte]" value="<?php echo esc_attr( $p['texte'] ); ?>" aria-label="Texte sous le nom"></td>
					<td><input type="color" name="<?php echo esc_attr( $n ); ?>[couleur]" value="<?php echo esc_attr( $p['couleur'] ); ?>" aria-label="Couleur de la pastille"></td>
					<td><?php bigm_champ_media( $n . '[logo]', (int) $p['logo'], 'image', '' ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description">Dans la fenêtre, chaque restaurant affiche les plateformes pour lesquelles il a un lien (Restaurants → Liens de commande), dans cet ordre. Sans logo, une pastille de la couleur choisie porte l’initiale. Vider le nom retire la plateforme (les liens des restaurants sont gardés).</p>
	<?php
}

/*
 * [bigm_reglage cle="franchise_droit_entree"] → 30 000 € HT
 */
add_shortcode(
	'bigm_reglage',
	static function ( $atts ): string {
		$atts = shortcode_atts( array( 'cle' => '' ), $atts, 'bigm_reglage' );
		$cle  = sanitize_key( $atts['cle'] );
		if ( ! array_key_exists( $cle, bigm_reglages_definitions() ) ) {
			return '';
		}
		$type = bigm_reglages_definitions()[ $cle ]['type'];
		if ( in_array( $type, array( 'slider', 'regles', 'media', 'case', 'plateformes' ), true ) ) {
			return '';
		}
		$text = bigm_reglage_texte( $cle );
		if ( 'url' === $type ) {
			return esc_url( $text );
		}
		return 'email' === $type ? esc_html( antispambot( $text ) ) : esc_html( $text );
	}
);
