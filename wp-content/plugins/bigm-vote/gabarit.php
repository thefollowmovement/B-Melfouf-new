<?php
/**
 * Gabarit de la page du vote : en-tête et pied de page du thème, contenu en pleine largeur.
 *
 * @package BigM\Vote
 */

defined( 'ABSPATH' ) || exit;

get_header();
echo '<main id="content" class="bv-page">' . bigm_vote_rendu() . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- balisage échappé dans bigm_vote_rendu().
get_footer();
