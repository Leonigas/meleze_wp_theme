<?php
/**
 * Plugin Name: Résidence en ligne
 * Description: Le site clés en main d'une résidence : accès réservé aux copropriétaires, documents protégés, demandes d'accès, e-mail à chaque nouvel article, calendrier, signalements, sondages, contrats et décisions du conseil, contact et assistant d'installation.
 * Author: Léopold Guérin
 * Version: 1.13.0
 * Update URI: https://copro-residence.invalid/
 * Requires at least: 6.6
 * Requires PHP: 8.0
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
defined( 'ABSPATH' ) || exit;

// Le nom commercial n'apparaît qu'ici et dans l'en-tête ci-dessus. Le code garde le préfixe neutre « copro ».
define( 'COPRO_PRODUIT', 'Résidence en ligne' );
define( 'COPRO_VERSION', '1.13.0' );
define( 'COPRO_DIR', plugin_dir_path( __FILE__ ) );
define( 'COPRO_URL', plugin_dir_url( __FILE__ ) );
define( 'COPRO_THEME', 'calme-copropriete' );

/** Site tenu par Ultimate Member, pas encore repris : l'extension est installée mais ne change rien. Voir inc/reprise.php. */
function copro_a_reprendre() {
	return in_array( 'ultimate-member/ultimate-member.php', (array) get_option( 'active_plugins', array() ), true ) && ! get_option( 'copro_reprise' ) && ! get_option( 'copro_installe' );
}

/** Réglages du site, remplis par l'assistant. */
function copro_reglage( $cle ) {
	if ( in_array( $cle, array( 'prive', 'avis', 'calendrier', 'signalements', 'sondages', 'contrats', 'decisions' ), true ) && copro_a_reprendre() ) {
		return 0;
	}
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
		'accueil_public'  => 1,
		'images_directes' => 0,
		'avis'        => 1,
		'calendrier'   => 1,
		'signalements' => 1,
		'sondages'     => 1,
		'contrats'     => 1,
		'decisions'    => 1,
		'demo'         => 0,
	);
}

/** Coordonnées fictives d'une démonstration. Le domaine .example, le numéro (tranche réservée par l'Arcep) et la rue n'appartiennent à personne ; le code postal, la commune et le département vont ensemble. */
function copro_coordonnees_exemple() {
	return array(
		'lieu'        => 'Bourg-Saint-Maurice, Savoie',
		'editeur'     => 'Association des propriétaires de la résidence d\'exemple',
		'adresse'     => '1 route de l\'Exemple, 73700 Bourg-Saint-Maurice',
		'telephone'   => '04 65 71 12 34',
		'responsable' => 'Camille Exemple, présidence de l\'association',
		'mail'        => 'contact@residence.example',
		'hebergeur'   => 'Hébergeur d\'exemple, 2 rue du Modèle, 73000 Chambéry, 04 65 71 56 78',
	);
}

/** Coordonnée montrée sur le site. Les vraies restent enregistrées et reçoivent toujours les messages. */
function copro_coordonnee( $cle ) {
	return copro_reglage( 'demo' ) ? copro_coordonnees_exemple()[ $cle ] ?? copro_reglage( $cle ) : copro_reglage( $cle );
}

/** Adresse d'une page du site d'après son nom court, si la personne connectée peut la lire. */
function copro_page( $slug, $secours = '' ) {
	$p = get_page_by_path( $slug );
	return $p && in_array( $p->post_status, copro_statuts(), true ) ? get_permalink( $p ) : $secours;
}

require COPRO_DIR . 'inc/acces.php';
require COPRO_DIR . 'inc/lecteurs.php';
require COPRO_DIR . 'inc/documents.php';
require COPRO_DIR . 'inc/membres.php';
require COPRO_DIR . 'inc/appartement.php';
require COPRO_DIR . 'inc/affiche.php';
require COPRO_DIR . 'inc/formulaires.php';
require COPRO_DIR . 'inc/profils.php';
require COPRO_DIR . 'inc/adresse.php';
require COPRO_DIR . 'inc/avis.php';
require COPRO_DIR . 'inc/calendrier.php';
require COPRO_DIR . 'inc/signalements.php';
require COPRO_DIR . 'inc/sondages.php';
require COPRO_DIR . 'inc/conseil.php';
require COPRO_DIR . 'inc/contrats.php';
require COPRO_DIR . 'inc/decisions.php';
require COPRO_DIR . 'inc/rgpd.php';
require COPRO_DIR . 'inc/mises-a-jour.php';
if ( is_admin() || wp_doing_cron() ) { // La tâche planifiée qui suit une mise à jour se sert aussi de ces fichiers.
	require COPRO_DIR . 'inc/textes.php';
	require COPRO_DIR . 'inc/exemples.php';
	require COPRO_DIR . 'inc/assistant.php';
	require COPRO_DIR . 'inc/diagnostic.php';
	require COPRO_DIR . 'inc/admin-membres.php';
	require COPRO_DIR . 'inc/reprise.php';
}

// Présentation de l'accueil et du menu. Le thème seul, sans cette extension, garde son ordre et son menu habituels.
foreach ( array( 'calme_nouvelles_dabord', 'calme_menu_une_ligne', 'calme_cacher_vides' ) as $copro_filtre ) {
	add_filter( $copro_filtre, function () {
		return ! copro_a_reprendre();
	} );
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
