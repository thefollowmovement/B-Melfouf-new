<?php
/**
 * Popup de la page d'accueil : l'affiche de la campagne, en lien vers la page du vote.
 *
 * La page d'accueil est en cache : le HTML porte les dates du vote et le délai avant de remontrer
 * la popup ; assets/popup.js décide (vote ouvert, visiteur qui n'a pas voté, popup pas déjà vue,
 * bandeau des cookies fermé). Le balisage est dans un <template> : rien n'est chargé, l'image
 * comprise, tant que la popup ne s'ouvre pas.
 *
 * @package BigM\Vote
 */

defined( 'ABSPATH' ) || exit;

/**
 * La popup doit-elle être imprimée sur cette page ? Page d'accueil, popup cochée, page du vote
 * publiée, vote pas encore terminé. Jamais dans l'éditeur d'Elementor ni dans le personnalisateur.
 */
function bigm_vote_popup_active(): bool {
	if ( is_admin() || ! is_front_page() || is_customize_preview() || isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lecture seule.
		return false;
	}
	$r = bigm_vote_reglages();
	return '1' === $r['popup'] && '' !== bigm_vote_adresse() && ! bigm_vote_termine();
}

/**
 * Balisage de la popup.
 */
function bigm_vote_popup_html(): string {
	$r   = bigm_vote_reglages();
	$img = bigm_vote_popup_image();
	return '<template data-bvp data-debut="' . esc_attr( (string) bigm_vote_debut_ts() ) . '" data-fin="' . esc_attr( (string) bigm_vote_fin_ts() ) . '" data-jours="' . esc_attr( (string) (int) $r['popup_jours'] ) . '">'
		. '<dialog class="bvp" aria-labelledby="bvp-titre">'
		. '<div class="bvp__carte">'
		. '<h2 class="bvp__titre" id="bvp-titre">' . esc_html( (string) $r['titre'] ) . '</h2>'
		// Emplacement mesuré par bigm-core (affichages, clics : Réglages Big M → Audience).
		. '<a class="bvp__lien" href="' . esc_url( bigm_vote_adresse() ) . '" data-bvp-lien data-bigm-pub="Popup accueil · ' . esc_attr( (string) $r['partenaire'] ?: 'vote' ) . '">'
		. '<img src="' . esc_url( $img['url'] ) . '"' . ( '' !== $img['srcset'] ? ' srcset="' . esc_attr( $img['srcset'] ) . '" sizes="(min-width: 640px) 560px, 92vw"' : '' )
		. ' alt="' . esc_attr( $img['alt'] ) . '" width="' . (int) $img['largeur'] . '" height="' . (int) $img['hauteur'] . '" decoding="async"></a>'
		. '<button type="button" class="bvp__fermer" data-bvp-fermer autofocus aria-label="Fermer">'
		. '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg>'
		. '</button>'
		. '</div></dialog></template>';
}

/**
 * Imprime la popup en bas de la page d'accueil, avec son style et son script (chargés en fin de
 * page : rien ne bloque l'affichage de l'accueil).
 */
function bigm_vote_popup_pied(): void {
	if ( ! bigm_vote_popup_active() ) {
		return;
	}
	wp_enqueue_style( 'bigm-vote-popup', BIGM_VOTE_URL . 'assets/popup.css', array(), BIGM_VOTE_VERSION );
	wp_enqueue_script( 'bigm-vote-popup', BIGM_VOTE_URL . 'assets/popup.js', array(), BIGM_VOTE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	echo bigm_vote_popup_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans bigm_vote_popup_html().
}
add_action( 'wp_footer', 'bigm_vote_popup_pied', 5 );
