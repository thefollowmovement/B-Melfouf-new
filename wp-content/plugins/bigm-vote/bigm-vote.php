<?php
/**
 * Plugin Name:       Big M — Vote des Box
 * Description:       Page « Box du peuple » : trajet animé au défilement (un van part de Paris, s'arrête chez Big M Chambéry et arrive à Tignes), puis vote pour sa box préférée. Chaque box est défendue par un influenceur (photo, TikTok, Instagram, Snapchat). Popup de la page d'accueil vers le vote. Suivi des votes, box, influenceurs et date du résultat dans le menu « Vote des Box ».
 * Version:           1.3.2
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            The Follow Movement
 * Text Domain:       bigm-vote
 *
 * @package BigM\Vote
 */

defined( 'ABSPATH' ) || exit;

define( 'BIGM_VOTE_VERSION', '1.3.2' );
define( 'BIGM_VOTE_FILE', __FILE__ );
define( 'BIGM_VOTE_DIR', __DIR__ );
define( 'BIGM_VOTE_URL', plugin_dir_url( __FILE__ ) );

require __DIR__ . '/inc/reglages.php';
require __DIR__ . '/inc/votes.php';
require __DIR__ . '/inc/scene.php';
require __DIR__ . '/inc/rendu.php';
require __DIR__ . '/inc/popup.php';
require __DIR__ . '/inc/admin.php';

register_activation_hook( __FILE__, 'bigm_vote_installer' );

// Mise à jour par téléversement d'un zip : l'activation ne repasse pas, la table se crée ici.
add_action(
	'init',
	static function (): void {
		if ( get_option( 'bigm_vote_version' ) !== BIGM_VOTE_VERSION ) {
			bigm_vote_installer();
			// Pages en cache (accueil compris) : elles prennent la nouvelle version tout de suite.
			do_action( 'litespeed_purge_all', 'Big M : mise à jour du vote des Box' );
		}
	},
	5
);
