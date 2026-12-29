<?php
/**
 * Plugin Name: Résidence en ligne
 * Description: Le site clés en main d'une résidence : accès réservé aux copropriétaires, documents protégés, demandes d'accès, e-mail à chaque nouvel article, calendrier, signalements, sondages, contact et assistant d'installation.
 * Author: Léopold Guérin
 * Version: 1.6.1
 * Update URI: https://copro-residence.invalid/
 * Requires at least: 6.6
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
defined( 'ABSPATH' ) || exit;

// Le nom commercial n'apparaît qu'ici et dans l'en-tête ci-dessus. Le code garde le préfixe neutre « copro ».
define( 'COPRO_PRODUIT', 'Résidence en ligne' );
define( 'COPRO_VERSION', '1.6.1' );
define( 'COPRO_DIR', plugin_dir_path( __FILE__ ) );
define( 'COPRO_URL', plugin_dir_url( __FILE__ ) );
define( 'COPRO_THEME', 'calme-copropriete' );

/** Réglages du site, remplis par l'assistant. */
function copro_reglage( $cle ) {
	$r = (array) get_option( 'copro_reglages', array() );
	return $r[ $cle ] ?? copro_reglages_defaut()[ $cle ] ?? '';
}

function copro_reglages_defaut() {
	return array(
		'type'        => 'association',
		'lieu'        => '',
		'editeur'     => '',
		'adresse'     => '',
		'telephone'   => '',
		'responsable' => '',
		'mail'        => get_option( 'admin_email' ),
		'hebergeur'   => '',
		'prive'       => 1,
		'avis'        => 1,
		'calendrier'   => 1,
		'signalements' => 1,
		'sondages'     => 1,
	);
}

/** Adresse d'une page publiée du site d'après son nom court. */
function copro_page( $slug, $secours = '' ) {
	$p = get_page_by_path( $slug );
	return $p && 'publish' === $p->post_status ? get_permalink( $p ) : $secours;
}

require COPRO_DIR . 'inc/acces.php';
require COPRO_DIR . 'inc/lecteurs.php';
require COPRO_DIR . 'inc/documents.php';
require COPRO_DIR . 'inc/membres.php';
require COPRO_DIR . 'inc/formulaires.php';
require COPRO_DIR . 'inc/avis.php';
require COPRO_DIR . 'inc/calendrier.php';
require COPRO_DIR . 'inc/signalements.php';
require COPRO_DIR . 'inc/sondages.php';
require COPRO_DIR . 'inc/rgpd.php';
require COPRO_DIR . 'inc/mises-a-jour.php';
if ( is_admin() ) {
	require COPRO_DIR . 'inc/textes.php';
	require COPRO_DIR . 'inc/exemples.php';
	require COPRO_DIR . 'inc/assistant.php';
	require COPRO_DIR . 'inc/diagnostic.php';
	require COPRO_DIR . 'inc/admin-membres.php';
}

register_activation_hook( __FILE__, function () {
	copro_creer_roles();
	add_option( 'copro_reglages', copro_reglages_defaut() );
	copro_proteger_dossier();
	if ( ! wp_next_scheduled( 'copro_menage' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'copro_menage' );
	}
} );

// À la désactivation, la protection des fichiers reste en place : mieux vaut un document inaccessible qu'un document public.
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'copro_menage' );
	wp_unschedule_hook( 'copro_avis' );
} );
