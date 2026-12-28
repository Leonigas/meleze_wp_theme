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
						array( 'name' => 'Lot', 'value' => (string) get_user_meta( $u->ID, 'copro_lot', true ) ),
						array( 'name' => 'Message de la demande', 'value' => (string) get_user_meta( $u->ID, 'copro_message', true ) ),
						array( 'name' => 'E-mail à chaque nouvel article', 'value' => copro_avis_refuse( $u->ID ) ? 'Non' : 'Oui' ),
						array( 'name' => 'Dernière connexion', 'value' => $c ? wp_date( 'j F Y', $c ) : '' ),
					),
				);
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
				foreach ( array( 'copro_lot', 'copro_message', 'copro_derniere_connexion' ) as $k ) {
					delete_user_meta( $u->ID, $k );
				}
			}
			return array( 'items_removed' => (bool) $u, 'items_retained' => (bool) $u, 'messages' => $u ? array( 'Le compte reste ouvert : retirez-le dans la page Copropriétaires.' ) : array(), 'done' => true );
		},
	);
	return $l;
} );
