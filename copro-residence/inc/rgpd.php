<?php
/**
 * Données personnelles : durées de conservation, copie et effacement.
 */
defined( 'ABSPATH' ) || exit;

const COPRO_ATTENTE_JOURS = 60;
const COPRO_INACTIF_ANS   = 3;

// Chaque jour : une demande d'accès restée sans réponse est supprimée.
add_action( 'copro_menage', function () {
	require_once ABSPATH . 'wp-admin/includes/user.php';
	$vieux = get_users( array( 'role' => 'copro_attente', 'fields' => 'ID', 'number' => 200, 'date_query' => array( array( 'before' => COPRO_ATTENTE_JOURS . ' days ago' ) ) ) );
	foreach ( $vieux as $id ) {
		// Site repris : le délai part du jour de la reprise, pas de la création du compte.
		if ( (int) get_user_meta( $id, 'copro_attente_depuis', true ) > time() - COPRO_ATTENTE_JOURS * DAY_IN_SECONDS ) {
			continue;
		}
		wp_delete_user( (int) $id );
	}
} );

add_filter( 'wp_privacy_personal_data_exporters', function ( $l ) {
	$l['copro'] = array(
		'exporter_friendly_name' => 'Copropriétaires',
		'callback'               => function ( $mail ) {
			$u = get_user_by( 'email', $mail );
			$d = array();
			if ( $u ) {
				$c = (int) get_user_meta( $u->ID, 'copro_derniere_connexion', true );
				$d[] = array(
					'group_id'    => 'copro',
					'group_label' => 'Accès au site de la résidence',
					'item_id'     => 'copro-' . $u->ID,
					'data'        => array(
						array( 'name' => 'Appartement', 'value' => copro_appartement_de( $u->ID ) ),
						array( 'name' => 'Photo de profil', 'value' => copro_profil_fichier( $u->ID ) ? wp_upload_dir( null, false )['baseurl'] . '/' . copro_profil_fichier( $u->ID ) : ( copro_profils_exemples()[ copro_profil_exemple( $u->ID ) ] ?? '' ) ),
						array( 'name' => 'Message de la demande', 'value' => (string) get_user_meta( $u->ID, 'copro_message', true ) ),
						array( 'name' => 'E-mail à chaque nouvel article ou sondage', 'value' => copro_avis_refuse( $u->ID ) ? 'Non' : 'Oui' ),
						array( 'name' => 'Nouvelle adresse e-mail à confirmer', 'value' => copro_adresse_attente( $u->ID )['mail'] ?? '' ),
						array( 'name' => 'Dernière connexion', 'value' => $c ? wp_date( 'j F Y', $c ) : '' ),
					),
				);
				foreach ( copro_signalements_de( $u->ID ) as $p ) {
					$d[] = array( 'group_id' => 'copro_signalements', 'group_label' => 'Signalements', 'item_id' => 'signalement-' . $p->ID, 'data' => array( array( 'name' => 'Problème', 'value' => $p->post_title ), array( 'name' => 'Description', 'value' => $p->post_content ), array( 'name' => 'Date', 'value' => get_the_date( 'j F Y', $p ) ) ) );
				}
				foreach ( get_posts( array( 'post_type' => 'copro_sondage', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_copro_vote_' . $u->ID ) ) as $p ) {
					$d[] = array( 'group_id' => 'copro_sondages', 'group_label' => 'Réponses aux sondages', 'item_id' => 'sondage-' . $p->ID, 'data' => array( array( 'name' => $p->post_title, 'value' => copro_sondage_reponses( $p->ID )[ copro_vote( $p->ID, $u->ID ) ] ?? '' ) ) );
				}
			}
			return array( 'data' => $d, 'done' => true );
		},
	);
	return $l;
} );

add_filter( 'wp_privacy_personal_data_erasers', function ( $l ) {
	$l['copro'] = array(
		'eraser_friendly_name' => 'Copropriétaires',
		'callback'             => function ( $mail ) {
			$u = get_user_by( 'email', $mail );
			if ( $u ) {
				foreach ( array( COPRO_APPARTEMENT, 'copro_message', 'copro_derniere_connexion', COPRO_ADRESSE ) as $k ) {
					delete_user_meta( $u->ID, $k );
				}
				copro_retirer_profil( $u->ID );
				foreach ( copro_signalements_de( $u->ID ) as $p ) {
					delete_post_meta( $p->ID, '_copro_auteur' );
				}
				copro_votes_anonymes( $u->ID );
			}
			return array( 'items_removed' => (bool) $u, 'items_retained' => (bool) $u, 'messages' => $u ? array( 'Le compte reste ouvert : retirez-le dans la page Copropriétaires. Ses signalements et ses réponses aux sondages restent, sans son nom.' ) : array(), 'done' => true );
		},
	);
	return $l;
} );
