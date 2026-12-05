<?php
/**
 * Administration : menu « Vote des Box ».
 *
 *   Suivi               votes par box (en direct), par jour, par heure, connexions, export, remise à zéro
 *   Box et influenceurs visuel, nom, texte et influenceur de chaque box ; photo et réseaux de chacun
 *   Réglages            textes, date du résultat, affichage des résultats, page, liens, mentions
 *
 * Tout passe par bigm_vote_enregistrer_reglages() (même nettoyage que l'API REST).
 *
 * @package BigM\Vote
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adresse d'un onglet de l'écran.
 *
 * @param string               $onglet Onglet.
 * @param array<string, mixed> $args   Paramètres en plus.
 */
function bigm_vote_admin_url( string $onglet = 'suivi', array $args = array() ): string {
	return add_query_arg( array_merge( array( 'page' => 'bigm-vote', 'onglet' => $onglet ), $args ), admin_url( 'admin.php' ) );
}

add_action(
	'admin_menu',
	static function (): void {
		add_menu_page( 'Vote des Box', 'Vote des Box', 'manage_options', 'bigm-vote', 'bigm_vote_admin_page', 'dashicons-chart-bar', 24 );
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( BIGM_VOTE_FILE ),
	static function ( array $liens ): array {
		array_unshift( $liens, '<a href="' . esc_url( bigm_vote_admin_url() ) . '">Suivi des votes</a>' );
		return $liens;
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( string $ecran ): void {
		if ( 'toplevel_page_bigm-vote' !== $ecran ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'bigm-vote-admin', BIGM_VOTE_URL . 'assets/admin.css', array(), BIGM_VOTE_VERSION );
		wp_enqueue_script( 'bigm-vote-admin', BIGM_VOTE_URL . 'assets/admin.js', array(), BIGM_VOTE_VERSION, true );
		wp_localize_script(
			'bigm-vote-admin',
			'BIGM_VOTE_ADMIN',
			array(
				'suivi' => esc_url_raw( rest_url( 'bigm/v1/vote/suivi' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'seq'   => (int) bigm_vote_reglages()['seq'],
			)
		);
	}
);

/**
 * Champ « image de la médiathèque » : aperçu, identifiant caché, boutons Choisir et Retirer.
 *
 * @param string $nom    Nom du champ.
 * @param int    $id     Média choisi.
 * @param string $defaut Adresse de l'image montrée quand rien n'est choisi.
 * @param string $quoi   Ce que montre l'image (nom accessible des boutons).
 * @param bool   $rond   Aperçu rond (photo d'un influenceur).
 */
function bigm_vote_admin_media( string $nom, int $id, string $defaut, string $quoi, bool $rond = false ): string {
	$img = bigm_vote_image( $id, 'thumbnail' );
	$url = $img ? $img['url'] : $defaut;
	return '<div class="bva-media' . ( $rond ? ' bva-media--rond' : '' ) . '" data-bva-media data-defaut="' . esc_url( $defaut ) . '">'
		. '<span class="bva-media__apercu">' . ( '' !== $url ? '<img src="' . esc_url( $url ) . '" alt="">' : '' ) . '</span>'
		. '<input type="hidden" name="' . esc_attr( $nom ) . '" value="' . esc_attr( (string) $id ) . '" data-bva-media-id>'
		. '<span class="bva-media__boutons">'
		. '<button type="button" class="button button-small" data-bva-media-choisir aria-label="' . esc_attr( 'Choisir ' . $quoi ) . '">Choisir</button> '
		. '<button type="button" class="button-link bva-media__retirer" data-bva-media-retirer aria-label="' . esc_attr( 'Retirer ' . $quoi ) . '"' . ( $id ? '' : ' hidden' ) . '>Retirer</button>'
		. '</span></div>';
}

/**
 * Ligne d'un influenceur dans le tableau.
 *
 * @param array<string, mixed> $i       Influenceur.
 * @param bool                 $nouveau Ligne vide, pour en ajouter un.
 */
function bigm_vote_admin_ligne_influenceur( array $i, bool $nouveau = false ): string {
	$id   = (string) $i['id'];
	$base = 'bv[influenceurs][' . $id . ']';
	$nom  = '' !== (string) $i['nom'] ? (string) $i['nom'] : 'le nouvel influenceur';
	$html = '<tr data-bva-ligne="influenceur" data-id="' . esc_attr( $id ) . '"' . ( $nouveau ? ' data-bva-nouveau' : '' ) . '>'
		. '<td class="bva-col-media"><input type="hidden" name="' . esc_attr( $base . '[id]' ) . '" value="' . esc_attr( $id ) . '">'
		. bigm_vote_admin_media( $base . '[photo]', (int) $i['photo'], '', 'la photo de ' . $nom, true ) . '</td>'
		. '<td><label class="screen-reader-text" for="bva-' . esc_attr( $id ) . '-nom">Nom</label>'
		. '<input type="text" class="regular-text bva-nom" id="bva-' . esc_attr( $id ) . '-nom" name="' . esc_attr( $base . '[nom]' ) . '" value="' . esc_attr( (string) $i['nom'] ) . '" data-bva-nom placeholder="' . ( $nouveau ? 'Nom du nouvel influenceur' : '' ) . '"></td>';
	foreach ( array( 'tiktok' => 'TikTok', 'instagram' => 'Instagram', 'snapchat' => 'Snapchat' ) as $reseau => $titre ) {
		$html .= '<td><label class="screen-reader-text" for="bva-' . esc_attr( "$id-$reseau" ) . '">' . esc_html( $titre . ' de ' . $nom ) . '</label>'
			. '<input type="text" class="bva-lien" id="bva-' . esc_attr( "$id-$reseau" ) . '" name="' . esc_attr( $base . "[$reseau]" ) . '" value="' . esc_attr( (string) $i[ $reseau ] ) . '" placeholder="Adresse du profil ou @identifiant" inputmode="url"></td>';
	}
	$html .= '<td class="bva-col-fin">' . bigm_vote_admin_fin_ligne( $base, $nom, $nouveau ) . '</td></tr>';
	return $html;
}

/**
 * Fin d'une ligne : monter, descendre, retirer.
 *
 * @param string $base    Début du nom des champs.
 * @param string $nom     Nom de la ligne.
 * @param bool   $nouveau Ligne vide.
 */
function bigm_vote_admin_fin_ligne( string $base, string $nom, bool $nouveau ): string {
	return '<span class="bva-ordre"><button type="button" class="button button-small" data-bva-monter aria-label="' . esc_attr( 'Monter ' . $nom ) . '">↑</button>'
		. '<button type="button" class="button button-small" data-bva-descendre aria-label="' . esc_attr( 'Descendre ' . $nom ) . '">↓</button></span>'
		. ( $nouveau ? '' : '<label class="bva-retirer"><input type="checkbox" name="' . esc_attr( $base . '[retirer]' ) . '" value="1"> Retirer</label>' );
}

/**
 * Ligne d'une box dans le tableau.
 *
 * @param array<string, mixed>             $b            Box.
 * @param array<int, array<string, mixed>> $influenceurs Influenceurs.
 * @param string                           $visuel       Visuel livré avec l'extension (adresse), ou vide.
 * @param int|null                         $votes        Votes reçus (null : nouvelle box).
 */
function bigm_vote_admin_ligne_box( array $b, array $influenceurs, string $visuel, ?int $votes ): string {
	$id      = (string) $b['id'];
	$base    = 'bv[boxes][' . $id . ']';
	$nouveau = null === $votes;
	$nom     = '' !== (string) $b['nom'] ? (string) $b['nom'] : 'la nouvelle box';
	$options = '<option value="">— Aucun —</option>';
	foreach ( $influenceurs as $i ) {
		$options .= '<option value="' . esc_attr( (string) $i['id'] ) . '"' . selected( (string) $b['influenceur'], (string) $i['id'], false ) . '>' . esc_html( (string) $i['nom'] ) . '</option>';
	}
	return '<tr data-bva-ligne="box" data-id="' . esc_attr( $id ) . '"' . ( $nouveau ? ' data-bva-nouveau' : '' ) . '>'
		. '<td class="bva-col-media"><input type="hidden" name="' . esc_attr( $base . '[id]' ) . '" value="' . esc_attr( $id ) . '">'
		. bigm_vote_admin_media( $base . '[image]', (int) $b['image'], $visuel, 'le visuel de ' . $nom ) . '</td>'
		. '<td><label class="screen-reader-text" for="bva-' . esc_attr( $id ) . '-nom">Nom de la box</label>'
		. '<input type="text" class="regular-text bva-nom" id="bva-' . esc_attr( $id ) . '-nom" name="' . esc_attr( $base . '[nom]' ) . '" value="' . esc_attr( (string) $b['nom'] ) . '" placeholder="' . ( $nouveau ? 'Nom de la nouvelle box' : '' ) . '">'
		. '<label class="screen-reader-text" for="bva-' . esc_attr( $id ) . '-texte">' . esc_html( 'Contenu de ' . $nom ) . '</label>'
		. '<input type="text" class="large-text bva-texte" id="bva-' . esc_attr( $id ) . '-texte" name="' . esc_attr( $base . '[texte]' ) . '" value="' . esc_attr( (string) $b['texte'] ) . '" placeholder="Contenu de la box (facultatif) : 2 burgers, tenders, frites…"></td>'
		. '<td><label class="screen-reader-text" for="bva-' . esc_attr( $id ) . '-inf">' . esc_html( 'Influenceur de ' . $nom ) . '</label>'
		. '<select id="bva-' . esc_attr( $id ) . '-inf" name="' . esc_attr( $base . '[influenceur]' ) . '" data-bva-influenceur>' . $options . '</select></td>'
		. '<td class="bva-col-votes">' . ( $nouveau ? '—' : esc_html( number_format_i18n( (int) $votes ) ) ) . '</td>'
		. '<td class="bva-col-fin">' . bigm_vote_admin_fin_ligne( $base, $nom, $nouveau ) . '</td></tr>';
}

/**
 * Onglet « Suivi ».
 */
function bigm_vote_admin_suivi(): void {
	$s       = bigm_vote_suivi();
	$r       = bigm_vote_reglages();
	$adresse = bigm_vote_adresse();
	$fin     = (int) $s['fin'];
	$reste   = $fin - time();

	$debut = (int) $s['debut'];
	if ( ! $s['commence'] ) {
		$etat = 'La page ouvre ' . bigm_vote_date_texte( $debut ) . ' (dans ' . human_time_diff( time(), $debut ) . ')';
	} elseif ( $s['termine'] ) {
		$etat = 'Votes clos depuis le ' . wp_date( 'j F à G \h i', $fin );
	} elseif ( $fin ) {
		$etat = 'Votes ouverts jusqu’au ' . bigm_vote_fin_texte() . ' (' . ( $reste > DAY_IN_SECONDS ? 'encore ' . human_time_diff( time(), $fin ) : 'plus que ' . human_time_diff( time(), $fin ) ) . ')';
	} else {
		$etat = 'Votes ouverts, sans date de fin';
	}
	?>
	<div class="bva-chiffres">
		<p class="bva-chiffre"><strong data-bva-total><?php echo esc_html( number_format_i18n( (int) $s['total'] ) ); ?></strong><span>votes</span></p>
		<p class="bva-chiffre"><strong data-bva-connexions><?php echo esc_html( number_format_i18n( (int) $s['connexions'] ) ); ?></strong><span>connexions différentes</span></p>
		<p class="bva-chiffre bva-chiffre--texte"><strong><?php echo esc_html( $etat ); ?></strong>
			<span><?php
			if ( ! $s['commence'] ) {
				echo 'D’ici là, les visiteurs voient le flyer et le compte à rebours ; aucun vote n’est pris.';
			} else {
				echo 'fin' === $r['resultats'] ? 'Les visiteurs ne voient le décompte qu’à l’annonce.' : 'Les visiteurs voient le décompte après avoir voté.';
			}
			?></span></p>
	</div>

	<?php if ( '' === $adresse ) : ?>
		<div class="notice notice-warning inline"><p>La page du vote n’existe pas encore.
			<a href="<?php echo esc_url( bigm_vote_admin_url( 'reglages' ) ); ?>">La créer dans l’onglet Réglages</a>.</p></div>
	<?php else : ?>
		<p>Page du vote : <a href="<?php echo esc_url( $adresse ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $adresse ); ?></a>
			<?php if ( ! $s['commence'] ) : ?>
				· <a href="<?php echo esc_url( add_query_arg( 'apercu', '1', $adresse ) ); ?>" target="_blank" rel="noopener">Voir la page telle qu’elle sera à l’ouverture</a> (vous seul la voyez)
			<?php endif; ?>
		</p>
	<?php endif; ?>

	<h2>Votes par box <span class="bva-direct" data-bva-direct>mis à jour toutes les 20 secondes</span></h2>
	<table class="widefat striped bva-table">
		<thead><tr><th scope="col">Box</th><th scope="col">Influenceur</th><th scope="col" class="bva-num">Votes</th><th scope="col" class="bva-num">Part</th><th scope="col" class="bva-col-barre"><span class="screen-reader-text">Part des votes</span></th></tr></thead>
		<tbody>
		<?php foreach ( $s['boxes'] as $b ) : ?>
			<tr data-bva-box="<?php echo esc_attr( $b['id'] ); ?>"<?php echo in_array( $b['id'], $s['gagnants'], true ) ? ' class="bva-tete"' : ''; ?>>
				<th scope="row"><?php echo esc_html( $b['nom'] ); ?> <span class="bva-etiquette" data-bva-tete<?php echo in_array( $b['id'], $s['gagnants'], true ) ? '' : ' hidden'; ?>><?php echo $s['termine'] ? 'Gagnante' : 'En tête'; ?></span></th>
				<td><?php echo '' !== $b['influenceur'] ? esc_html( $b['influenceur'] ) : '—'; ?></td>
				<td class="bva-num" data-bva-votes><?php echo esc_html( number_format_i18n( (int) $b['votes'] ) ); ?></td>
				<td class="bva-num" data-bva-pct><?php echo esc_html( (string) $b['pct'] ); ?>&nbsp;%</td>
				<td class="bva-col-barre"><span class="bva-barre"><i data-bva-barre style="width:<?php echo esc_attr( (string) $b['pct'] ); ?>%"></i></span></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<?php
	// Votes par heure, sur les 48 dernières heures.
	$heures = array();
	$max    = 0;
	for ( $h = 47; $h >= 0; $h-- ) {
		$ts             = time() - $h * HOUR_IN_SECONDS;
		$cle            = wp_date( 'Y-m-d H:00', $ts );
		$n              = (int) ( $s['heures'][ $cle ] ?? 0 );
		$heures[ $cle ] = array( $n, wp_date( 'D j, G \h', $ts ), (int) wp_date( 'G', $ts ) );
		$max            = max( $max, $n );
	}
	?>
	<h2>Votes par heure <span class="bva-direct">48 dernières heures</span></h2>
	<?php if ( $max > 0 ) : ?>
		<div class="bva-heures" role="img" aria-label="<?php echo esc_attr( 'Votes par heure sur les 48 dernières heures, ' . $max . ' au plus sur une heure.' ); ?>">
			<?php foreach ( $heures as $h ) : ?>
				<span class="bva-heure<?php echo 0 === $h[2] ? ' bva-heure--minuit' : ''; ?>" title="<?php echo esc_attr( $h[1] . ' : ' . $h[0] . ( $h[0] > 1 ? ' votes' : ' vote' ) ); ?>"><i style="height:<?php echo esc_attr( (string) round( $h[0] * 100 / $max ) ); ?>%"></i></span>
			<?php endforeach; ?>
		</div>
		<p class="description">Chaque barre est une heure (survolez-la pour le détail), le trait marque minuit. Plus haute heure : <?php echo esc_html( number_format_i18n( $max ) ); ?> votes.</p>
	<?php else : ?>
		<p>Aucun vote sur les 48 dernières heures.</p>
	<?php endif; ?>

	<h2>Votes par jour</h2>
	<?php if ( $s['jours'] ) : ?>
		<table class="widefat striped bva-table">
			<thead><tr><th scope="col">Jour</th>
				<?php foreach ( $s['boxes'] as $b ) : ?>
					<th scope="col" class="bva-num"><?php echo esc_html( $b['nom'] ); ?></th>
				<?php endforeach; ?>
				<th scope="col" class="bva-num">Total</th></tr></thead>
			<tbody>
			<?php foreach ( array_reverse( $s['jours'], true ) as $jour => $par_box ) : ?>
				<tr><th scope="row"><?php echo esc_html( wp_date( 'l j F', (int) strtotime( $jour . ' 12:00:00' ) ) ); ?></th>
					<?php foreach ( $s['boxes'] as $b ) : ?>
						<td class="bva-num"><?php echo esc_html( number_format_i18n( (int) ( $par_box[ $b['id'] ] ?? 0 ) ) ); ?></td>
					<?php endforeach; ?>
					<td class="bva-num"><strong><?php echo esc_html( number_format_i18n( array_sum( $par_box ) ) ); ?></strong></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<p>Aucun vote pour l’instant.</p>
	<?php endif; ?>

	<h2>Contrôle</h2>
	<p>Un vote par navigateur, et <?php echo esc_html( (string) (int) $r['limite_ip'] ); ?> votes au plus par connexion et par jour (plusieurs personnes partagent souvent la même connexion : Wi-Fi d’un restaurant, réseau mobile).</p>
	<?php if ( $s['grosses'] ) : ?>
		<table class="widefat striped bva-table bva-table--court">
			<thead><tr><th scope="col">Connexion (empreinte)</th><th scope="col" class="bva-num">Votes</th></tr></thead>
			<tbody>
			<?php foreach ( $s['grosses'] as $g ) : ?>
				<tr><td><code><?php echo esc_html( $g['connexion'] ); ?>…</code></td><td class="bva-num"><?php echo esc_html( number_format_i18n( (int) $g['votes'] ) ); ?></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description">Connexions qui ont envoyé 5 votes ou plus. Les adresses IP ne sont jamais enregistrées en clair.</p>
	<?php else : ?>
		<p class="description">Aucune connexion n’a envoyé 5 votes ou plus.</p>
	<?php endif; ?>

	<div class="bva-actions">
		<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bigm_vote_export' ), 'bigm_vote_export' ) ); ?>">Exporter en CSV</a>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bva-vider" data-bva-vider>
			<input type="hidden" name="action" value="bigm_vote_vider">
			<?php wp_nonce_field( 'bigm_vote_vider' ); ?>
			<label><input type="checkbox" name="confirmer" value="1" required> Effacer tous les votes (après les essais, avant le lancement)</label>
			<button type="submit" class="button button-link-delete">Remettre les votes à zéro</button>
		</form>
	</div>
	<?php
}

/**
 * Onglet « Box et influenceurs ».
 */
function bigm_vote_admin_boxes(): void {
	$r       = bigm_vote_reglages();
	$comptes = bigm_vote_comptes( true );
	$visuels = array();
	foreach ( $r['boxes'] as $b ) {
		$defaut                        = preg_replace( '/[^a-z0-9-]/', '', (string) ( $b['defaut'] ?? '' ) );
		$visuels[ (string) $b['id'] ] = '' !== $defaut && is_readable( BIGM_VOTE_DIR . "/assets/img/$defaut-mini.webp" ) ? BIGM_VOTE_URL . "assets/img/$defaut-mini.webp" : '';
	}
	$suite = (int) $r['seq'] + 1;
	$vide  = array( 'nom' => '', 'photo' => 0, 'tiktok' => '', 'instagram' => '', 'snapchat' => '', 'texte' => '', 'image' => 0, 'influenceur' => '' );
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-bva-form>
		<input type="hidden" name="action" value="bigm_vote_enregistrer">
		<input type="hidden" name="onglet" value="boxes">
		<?php wp_nonce_field( 'bigm_vote_admin' ); ?>

		<h2>Influenceurs</h2>
		<p>La photo s’affiche dans un rond à côté de la box (sans photo : ses initiales). Pour chaque réseau, collez l’adresse du profil ou l’identifiant (<code>@moulaysk</code>) ; un champ vide n’affiche pas l’icône.</p>
		<table class="widefat bva-table bva-lignes">
			<thead><tr><th scope="col">Photo</th><th scope="col">Nom</th><th scope="col">TikTok</th><th scope="col">Instagram</th><th scope="col">Snapchat</th><th scope="col"><span class="screen-reader-text">Ordre et retrait</span></th></tr></thead>
			<tbody data-bva-liste="influenceur">
			<?php
			foreach ( $r['influenceurs'] as $i ) {
				echo bigm_vote_admin_ligne_influenceur( $i ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction.
			}
			echo bigm_vote_admin_ligne_influenceur( array( 'id' => 'i' . $suite ) + $vide, true ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
			</tbody>
		</table>
		<p><button type="button" class="button" data-bva-ajouter="influenceur">Ajouter un autre influenceur</button></p>

		<h2>Box</h2>
		<p>L’ordre des lignes est celui de la page. Un visuel carré de 900 px ou plus convient. Retirer une box retire aussi ses votes du décompte.</p>
		<table class="widefat bva-table bva-lignes">
			<thead><tr><th scope="col">Visuel</th><th scope="col">Nom et contenu</th><th scope="col">Influenceur</th><th scope="col" class="bva-num">Votes</th><th scope="col"><span class="screen-reader-text">Ordre et retrait</span></th></tr></thead>
			<tbody data-bva-liste="box">
			<?php
			foreach ( $r['boxes'] as $b ) {
				echo bigm_vote_admin_ligne_box( $b, $r['influenceurs'], $visuels[ (string) $b['id'] ] ?? '', (int) ( $comptes[ (string) $b['id'] ] ?? 0 ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo bigm_vote_admin_ligne_box( array( 'id' => 'b' . $suite ) + $vide, $r['influenceurs'], '', null ); // phpcs:ignore WordPress.Security.EscapeOutput
			?>
			</tbody>
		</table>
		<p><button type="button" class="button" data-bva-ajouter="box">Ajouter une autre box</button></p>

		<?php submit_button( 'Enregistrer les box et les influenceurs' ); ?>
	</form>
	<?php
}

/**
 * Onglet « Réglages ».
 */
function bigm_vote_admin_reglages(): void {
	$r       = bigm_vote_reglages();
	$adresse = bigm_vote_adresse();
	$logo    = bigm_vote_image( (int) $r['logo'], 'thumbnail' );
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="bigm_vote_enregistrer">
		<input type="hidden" name="onglet" value="reglages">
		<?php wp_nonce_field( 'bigm_vote_admin' ); ?>

		<h2>Le vote</h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="bva-debut">Ouverture de la page</label></th>
				<td><input type="datetime-local" id="bva-debut" name="bv[debut]" value="<?php echo esc_attr( (string) $r['debut'] ); ?>">
					<p class="description">Heure du site (<?php echo esc_html( wp_timezone_string() ); ?>). Avant cette heure, la page ne montre que le flyer et un compte à rebours ; à l’heure dite, elle s’ouvre seule sur le trajet et le vote. Champ vide : page ouverte tout de suite.</p></td></tr>
			<tr><th scope="row"><label for="bva-fin">Fin des votes et annonce</label></th>
				<td><input type="datetime-local" id="bva-fin" name="bv[fin]" value="<?php echo esc_attr( (string) $r['fin'] ); ?>">
					<p class="description">Heure du site (<?php echo esc_html( wp_timezone_string() ); ?>). À cette heure, les votes se ferment et la page annonce la box gagnante. Champ vide : votes ouverts sans date de fin.</p></td></tr>
			<tr><th scope="row">Résultats pendant le vote</th>
				<td><fieldset><legend class="screen-reader-text">Résultats pendant le vote</legend>
					<label><input type="radio" name="bv[resultats]" value="direct" <?php checked( 'direct', $r['resultats'] ); ?>> Visibles après avoir voté (pourcentages en direct)</label><br>
					<label><input type="radio" name="bv[resultats]" value="fin" <?php checked( 'fin', $r['resultats'] ); ?>> Cachés jusqu’à l’annonce (seul cet écran les montre)</label>
				</fieldset></td></tr>
			<tr><th scope="row">Trajet animé</th>
				<td><input type="hidden" name="bv[animation]" value="0">
					<label><input type="checkbox" name="bv[animation]" value="1" <?php checked( '1', $r['animation'] ); ?>> Montrer le trajet du van (Paris, Big M Chambéry, Tignes) à la première visite</label>
					<p class="description">Un visiteur qui l’a déjà vu arrive directement sur le vote. Décoché : la page ne montre que le vote.</p></td></tr>
			<tr><th scope="row"><label for="bva-limite">Votes par connexion et par jour</label></th>
				<td><input type="number" id="bva-limite" name="bv[limite_ip]" value="<?php echo esc_attr( (string) (int) $r['limite_ip'] ); ?>" min="1" max="500" class="small-text">
					<p class="description">Un vote par navigateur dans tous les cas. Cette limite freine le bourrage depuis une même connexion, sans bloquer un Wi-Fi partagé.</p></td></tr>
		</table>

		<h2>L’écran d’attente et le flyer</h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row">Flyer de la campagne</th>
				<td><?php echo bigm_vote_admin_media( 'bv[flyer]', (int) $r['flyer'], BIGM_VOTE_URL . 'assets/img/flyer-960.webp', 'le flyer' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<p class="description">Format large (2:1, 1 800 px ou plus). Le flyer livré avec l’extension sert tant qu’aucun n’est choisi. Celui de la médiathèque sert aussi d’image de partage du lien.</p>
					<p><label for="bva-flyer-alt">Ce que montre le flyer (pour les lecteurs d’écran)</label><br>
					<input type="text" id="bva-flyer-alt" name="bv[flyer_alt]" value="<?php echo esc_attr( (string) $r['flyer_alt'] ); ?>" class="large-text"></p>
					<input type="hidden" name="bv[flyer_vote]" value="0">
					<p><label><input type="checkbox" name="bv[flyer_vote]" value="1" <?php checked( '1', $r['flyer_vote'] ); ?>> Montrer aussi le flyer au-dessus du titre du vote, à la place du logo de la campagne</label></p></td></tr>
			<tr><th scope="row"><label for="bva-attente-titre">Titre de l’écran d’attente</label></th>
				<td><input type="text" id="bva-attente-titre" name="bv[attente_titre]" value="<?php echo esc_attr( (string) $r['attente_titre'] ); ?>" class="large-text"></td></tr>
			<tr><th scope="row"><label for="bva-attente-texte">Texte de l’écran d’attente</label></th>
				<td><textarea id="bva-attente-texte" name="bv[attente_texte]" rows="2" class="large-text"><?php echo esc_textarea( (string) $r['attente_texte'] ); ?></textarea>
					<p class="description">Sous le compte à rebours. La date de l’ouverture s’affiche toute seule.</p></td></tr>
		</table>

		<h2>La popup de la page d’accueil</h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row">Popup</th>
				<td><input type="hidden" name="bv[popup]" value="0">
					<label><input type="checkbox" name="bv[popup]" value="1" <?php checked( '1', $r['popup'] ); ?>> Montrer la popup sur la page d’accueil, de l’ouverture à la fin du vote</label>
					<p class="description">Un clic sur l’affiche mène à la page du vote. Elle s’ouvre après le bandeau des cookies, jamais pour un visiteur qui a déjà voté depuis ce navigateur.</p></td></tr>
			<tr><th scope="row">Affiche</th>
				<td><?php echo bigm_vote_admin_media( 'bv[popup_image]', (int) $r['popup_image'], BIGM_VOTE_URL . 'assets/img/popup-720.webp', 'l’affiche de la popup' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<p class="description">Format carré (1 080 px ou plus). L’affiche livrée avec l’extension sert tant qu’aucune n’est choisie.</p>
					<p><label for="bva-popup-alt">Ce que montre l’affiche (pour les lecteurs d’écran)</label><br>
					<input type="text" id="bva-popup-alt" name="bv[popup_alt]" value="<?php echo esc_attr( (string) $r['popup_alt'] ); ?>" class="large-text"></p></td></tr>
			<tr><th scope="row"><label for="bva-popup-jours">La remontrer au même visiteur</label></th>
				<td><input type="number" id="bva-popup-jours" name="bv[popup_jours]" value="<?php echo esc_attr( (string) (int) $r['popup_jours'] ); ?>" min="0" max="30" class="small-text"> jour(s) après l’avoir vue
					<p class="description">0 : une fois par visite.</p></td></tr>
		</table>

		<h2>La page</h2>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="bva-page">Page du vote</label></th>
				<td>
				<?php
				wp_dropdown_pages(
					array(
						'name'              => 'bv[page]',
						'id'                => 'bva-page',
						'selected'          => (int) $r['page'], // phpcs:ignore WordPress.Security.EscapeOutput
						'show_option_none'  => '— Aucune —',
						'option_none_value' => '0',
					)
				);
				?>
				<?php if ( '' !== $adresse ) : ?>
					<a href="<?php echo esc_url( $adresse ); ?>" target="_blank" rel="noopener">Voir la page</a>
				<?php else : ?>
					<button type="submit" class="button" name="creer_page" value="1">Créer la page « La Box du peuple »</button>
				<?php endif; ?>
				<p class="description">Cette page s’affiche en pleine largeur avec le trajet et le vote, quel que soit son contenu. Ailleurs : code court <code>[bigm_vote]</code>.</p></td></tr>
			<tr><th scope="row"><label for="bva-titre">Titre</label></th>
				<td><input type="text" id="bva-titre" name="bv[titre]" value="<?php echo esc_attr( (string) $r['titre'] ); ?>" class="large-text"></td></tr>
			<tr><th scope="row"><label for="bva-accroche">Accroche</label></th>
				<td><textarea id="bva-accroche" name="bv[accroche]" rows="3" class="large-text"><?php echo esc_textarea( (string) $r['accroche'] ); ?></textarea></td></tr>
			<tr><th scope="row"><label for="bva-partenaire">Marque partenaire</label></th>
				<td><input type="text" id="bva-partenaire" name="bv[partenaire]" value="<?php echo esc_attr( (string) $r['partenaire'] ); ?>" class="regular-text">
					<p class="description">Nom vide : la page montre le logo de Big M seul.</p></td></tr>
			<tr><th scope="row">Logo de la campagne</th>
				<td><?php echo bigm_vote_admin_media( 'bv[logo]', (int) $r['logo'], BIGM_VOTE_URL . 'assets/img/logo-campagne.webp', 'le logo de la campagne' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<p class="description">Les deux marques réunies, sur fond transparent : en haut du trajet et au-dessus du titre<?php echo $logo ? '' : ' (logo « Big M × Fuze Tea » livré avec l’extension tant qu’aucun n’est choisi)'; ?>.</p></td></tr>
			<tr><th scope="row"><label for="bva-suivre-texte">Lien « Suivez l’aventure »</label></th>
				<td><input type="text" id="bva-suivre-texte" name="bv[suivre_texte]" value="<?php echo esc_attr( (string) $r['suivre_texte'] ); ?>" class="regular-text">
					<label class="screen-reader-text" for="bva-suivre-url">Adresse du lien</label>
					<input type="url" id="bva-suivre-url" name="bv[suivre_url]" value="<?php echo esc_attr( (string) $r['suivre_url'] ); ?>" class="regular-text" placeholder="https://www.snapchat.com/add/…">
					<p class="description">Sous les box. Adresse vide : pas de lien.</p></td></tr>
			<tr><th scope="row"><label for="bva-restaurant">Fiche du restaurant de l’arrêt</label></th>
				<td><input type="text" id="bva-restaurant" name="bv[restaurant]" value="<?php echo esc_attr( (string) $r['restaurant'] ); ?>" class="regular-text">
					<p class="description">Lien « Voir le restaurant » pendant l’arrêt à Chambéry.</p></td></tr>
			<tr><th scope="row"><label for="bva-mentions">Mentions</label></th>
				<td><textarea id="bva-mentions" name="bv[mentions]" rows="4" class="large-text"><?php echo esc_textarea( (string) $r['mentions'] ); ?></textarea>
					<p class="description">En bas de la page, une mention par ligne.</p></td></tr>
		</table>
		<?php submit_button( 'Enregistrer les réglages' ); ?>
	</form>
	<?php
}

/**
 * Écran « Vote des Box ».
 */
function bigm_vote_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- lecture seule.
	$onglets = array( 'suivi' => 'Suivi des votes', 'boxes' => 'Box et influenceurs', 'reglages' => 'Réglages' );
	$onglet  = isset( $_GET['onglet'] ) ? sanitize_key( wp_unslash( $_GET['onglet'] ) ) : 'suivi';
	$onglet  = isset( $onglets[ $onglet ] ) ? $onglet : 'suivi';
	$maj     = isset( $_GET['maj'] ) ? sanitize_key( wp_unslash( $_GET['maj'] ) ) : '';
	// phpcs:enable
	$messages = array(
		'ok'    => 'Modifications enregistrées. La page du vote est à jour.',
		'page'  => 'La page du vote est créée.',
		'vide'  => 'Les votes sont remis à zéro.',
		'refus' => 'Cochez la case pour confirmer la remise à zéro.',
	);
	?>
	<div class="wrap bva" data-bva="<?php echo esc_attr( $onglet ); ?>">
		<h1>Vote des Box</h1>
		<?php if ( isset( $messages[ $maj ] ) ) : ?>
			<div class="notice notice-<?php echo 'refus' === $maj ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $messages[ $maj ] ); ?></p></div>
		<?php endif; ?>
		<nav class="nav-tab-wrapper" aria-label="Sections">
			<?php foreach ( $onglets as $cle => $titre ) : ?>
				<a class="nav-tab<?php echo $cle === $onglet ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( bigm_vote_admin_url( $cle ) ); ?>"<?php echo $cle === $onglet ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $titre ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php
		if ( 'boxes' === $onglet ) {
			bigm_vote_admin_boxes();
		} elseif ( 'reglages' === $onglet ) {
			bigm_vote_admin_reglages();
		} else {
			bigm_vote_admin_suivi();
		}
		?>
	</div>
	<?php
}

add_action(
	'admin_post_bigm_vote_enregistrer',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accès refusé.', 403 );
		}
		check_admin_referer( 'bigm_vote_admin' );
		$onglet = isset( $_POST['onglet'] ) && 'boxes' === $_POST['onglet'] ? 'boxes' : 'reglages';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- nettoyé champ par champ dans bigm_vote_nettoyer().
		$in = isset( $_POST['bv'] ) && is_array( $_POST['bv'] ) ? wp_unslash( $_POST['bv'] ) : array();
		$maj = 'ok';
		if ( 'boxes' === $onglet ) {
			// Seules les listes viennent de cet onglet ; une ligne cochée « Retirer » n'est pas reprise.
			$listes = array();
			foreach ( array( 'influenceurs', 'boxes' ) as $liste ) {
				if ( isset( $in[ $liste ] ) && is_array( $in[ $liste ] ) ) {
					$listes[ $liste ] = array_values( array_filter( $in[ $liste ], static fn( $l ): bool => is_array( $l ) && empty( $l['retirer'] ) ) );
				}
			}
			$in = $listes;
		} else {
			unset( $in['boxes'], $in['influenceurs'], $in['seq'] );
			if ( ! empty( $_POST['creer_page'] ) ) {
				unset( $in['page'] );
			}
		}
		bigm_vote_enregistrer_reglages( $in );
		if ( 'reglages' === $onglet && ! empty( $_POST['creer_page'] ) ) {
			bigm_vote_creer_page();
			do_action( 'litespeed_purge_all', 'Big M : vote des Box' );
			$maj = 'page';
		}
		wp_safe_redirect( bigm_vote_admin_url( $onglet, array( 'maj' => $maj ) ) );
		exit;
	}
);

add_action(
	'admin_post_bigm_vote_vider',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accès refusé.', 403 );
		}
		check_admin_referer( 'bigm_vote_vider' );
		if ( empty( $_POST['confirmer'] ) ) {
			wp_safe_redirect( bigm_vote_admin_url( 'suivi', array( 'maj' => 'refus' ) ) );
			exit;
		}
		bigm_vote_vider();
		wp_safe_redirect( bigm_vote_admin_url( 'suivi', array( 'maj' => 'vide' ) ) );
		exit;
	}
);

add_action(
	'admin_post_bigm_vote_export',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accès refusé.', 403 );
		}
		check_admin_referer( 'bigm_vote_export' );
		$s = bigm_vote_suivi();
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="votes-box-' . wp_date( 'Y-m-d-Hi' ) . '.csv"' );
		$sortie = fopen( 'php://output', 'w' );
		fwrite( $sortie, "\xEF\xBB\xBF" ); // Pour qu'Excel lise les accents.
		$ligne = static function ( array $champs ) use ( $sortie ): void {
			// Une cellule qui commence par = + - @ serait lue comme une formule par un tableur.
			$champs = array_map( static fn( $c ): string => preg_match( '/^[=+\-@\t\r]/', (string) $c ) ? "'" . $c : (string) $c, $champs );
			fputcsv( $sortie, $champs, ';', '"', '\\' );
		};
		$ligne( array( 'Jour', 'Box', 'Influenceur', 'Votes' ) );
		foreach ( $s['jours'] as $jour => $par_box ) {
			foreach ( $s['boxes'] as $b ) {
				$ligne( array( $jour, $b['nom'], $b['influenceur'], (string) (int) ( $par_box[ $b['id'] ] ?? 0 ) ) );
			}
		}
		foreach ( $s['boxes'] as $b ) {
			$ligne( array( 'Total', $b['nom'], $b['influenceur'], (string) (int) $b['votes'] ) );
		}
		$ligne( array( 'Total', 'Toutes les box', '', (string) (int) $s['total'] ) );
		fclose( $sortie ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- flux de sortie.
		exit;
	}
);
