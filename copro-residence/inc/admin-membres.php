<?php
/**
 * Écran Copropriétaires : demandes, ajout, liste.
 */
defined( 'ABSPATH' ) || exit;

/** Case d'un appartement. Toutes les cases de l'écran partent ensemble ; l'empreinte de la valeur affichée évite d'effacer ce que la personne a saisi entre-temps. */
function copro_appartement_case( $u ) {
	$v = copro_appartement_de( $u->ID );
	return '<input type="text" form="copro-appartements" name="appartement[' . (int) $u->ID . '-' . substr( md5( $v ), 0, 8 ) . ']" value="' . esc_attr( $v ) . '" maxlength="40" size="8" placeholder="Manquant" aria-label="' . esc_attr( 'Appartement de ' . $u->display_name ) . '">';
}

function copro_ecran_membres() {
	if ( ! current_user_can( 'copro_gerer' ) ) {
		return;
	}
	$attente = get_users( array( 'role' => 'copro_attente', 'orderby' => 'registered' ) );
	$membres = get_users( array( 'role__in' => array( 'copro_membre', 'copro_conseil' ), 'orderby' => 'display_name' ) );
	echo '<div class="wrap"><h1>Copropriétaires</h1>';
	copro_note();
	echo '<form id="copro-appartements" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="copro_appartements">' . wp_nonce_field( 'copro_appartements', '_wpnonce', true, false ) . '</form>'; // phpcs:ignore
	$noter = '<p><button class="button button-primary" form="copro-appartements">Enregistrer les appartements</button></p>';
	echo '<h2>Demandes à vérifier (' . count( $attente ) . ')</h2>';
	if ( ! $attente ) {
		echo '<p>Aucune demande en attente.</p>';
	} else {
		echo '<p>Vérifiez que la personne est bien copropriétaire avant d\'accepter. Une demande sans réponse est supprimée après ' . (int) COPRO_ATTENTE_JOURS . ' jours. Si vous complétez un appartement, enregistrez-le avant de cliquer sur « Accepter ».</p><table class="widefat striped"><thead><tr><th>Nom</th><th>E-mail</th><th>Appartement</th><th>Message</th><th>Demande du</th><th></th></tr></thead><tbody>';
		foreach ( $attente as $u ) {
			echo '<tr><td><strong>' . esc_html( $u->display_name ) . '</strong></td><td>' . esc_html( $u->user_email ) . '</td><td>' . copro_appartement_case( $u ) . '</td><td>' . nl2br( esc_html( get_user_meta( $u->ID, 'copro_message', true ) ) ) . ( get_user_meta( $u->ID, 'copro_code_donne', true ) ? '<br><em>A donné le code de résidence</em>' : '' ) . '</td><td>' . esc_html( wp_date( 'j F Y', strtotime( $u->user_registered . ' UTC' ) ) ) . '</td><td>'
				. copro_bouton( 'copro_membre', 'Accepter', array( 'membre' => $u->ID, 'faire' => 'accepter' ), 'button button-primary' )
				. copro_bouton( 'copro_membre', 'Refuser', array( 'membre' => $u->ID, 'faire' => 'refuser' ), 'button', 'Refuser et supprimer cette demande ?' ) . '</td></tr>'; // phpcs:ignore
		}
		echo '</tbody></table>' . $noter; // phpcs:ignore
	}
	echo '<h2>Ajouter des copropriétaires</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'copro_ajouter' );
	echo '<input type="hidden" name="action" value="copro_ajouter"><p>Une personne par ligne : <code>Prénom ; Nom ; e-mail ; appartement</code>. L\'appartement s\'écrit en chiffres, ou en chiffres et lettres : 01, A01, C101. Chacune reçoit un e-mail pour choisir son mot de passe. 50 personnes au plus par envoi.</p><textarea name="liste" rows="5" class="large-text code" placeholder="Jeanne ; Martin ; jeanne@exemple.fr ; A01"></textarea><p><button class="button">Ajouter et inviter</button></p></form>';
	echo '<h2>Accès ouverts (' . count( $membres ) . ')</h2>';
	if ( $membres ) {
		$sans = count( array_filter( $membres, 'copro_appartement_manque' ) );
		echo '<p>Un membre du conseil lit aussi les contenus « Le conseil seulement », répond aux signalements et tient les contrats et le registre des décisions. Il ne modifie pas le site.</p>' . ( $sans ? '<p><strong>Sans numéro d\'appartement : ' . $sans . '.</strong> Complétez-les ici, ou laissez chacun le donner : le site le demande à la prochaine visite.</p>' . $noter : '' ) . '<table class="widefat striped"><thead><tr><th>Nom</th><th>E-mail</th><th>Appartement</th><th>Dernière connexion</th><th></th></tr></thead><tbody>';
		$limite = strtotime( '-' . COPRO_INACTIF_ANS . ' years' );
		foreach ( $membres as $u ) {
			$c     = (int) get_user_meta( $u->ID, 'copro_derniere_connexion', true );
			$vieux = ( $c ? $c : strtotime( $u->user_registered . ' UTC' ) ) < $limite;
			$conseil = in_array( 'copro_conseil', $u->roles, true );
			echo '<tr><td><span style="display:flex;align-items:center;gap:10px">' . copro_portrait( $u->ID, 40 ) . '<span>' . esc_html( $u->display_name ) . ( $conseil ? '<br><strong>Conseil</strong>' : '' ) . '</span></span></td><td>' . esc_html( $u->user_email ) . '</td><td>' . copro_appartement_case( $u ) . '</td><td>' . esc_html( $c ? wp_date( 'j F Y', $c ) : 'Jamais' ) . ( $vieux ? '<br><strong>Compte à revoir : inutilisé depuis ' . (int) COPRO_INACTIF_ANS . ' ans</strong>' : '' ) . '</td><td>'
				. ( $c ? '' : copro_bouton( 'copro_membre', 'Renvoyer l\'invitation', array( 'membre' => $u->ID, 'faire' => 'inviter' ) ) )
				. ( $conseil ? copro_bouton( 'copro_membre', 'Retirer du conseil', array( 'membre' => $u->ID, 'faire' => 'quitter' ) ) : copro_bouton( 'copro_membre', 'Mettre au conseil', array( 'membre' => $u->ID, 'faire' => 'conseil' ) ) )
				. copro_bouton( 'copro_membre', 'Retirer l\'accès', array( 'membre' => $u->ID, 'faire' => 'retirer' ), 'button', 'Supprimer ce compte ? Cette personne ne pourra plus lire le site.' ) . '</td></tr>'; // phpcs:ignore
		}
		echo '</tbody></table>' . $noter; // phpcs:ignore
	}
	echo '</div>';
}

add_action( 'admin_post_copro_membre', function () {
	check_admin_referer( 'copro_membre' );
	$id    = absint( $_POST['membre'] ?? 0 );
	$faire = sanitize_key( $_POST['faire'] ?? '' );
	$u     = get_userdata( $id );
	if ( ! current_user_can( 'copro_gerer' ) ) {
		wp_die( 'Action réservée aux gestionnaires.' );
	}
	// Les seuls comptes concernés : jamais un gestionnaire ni un administrateur.
	$role = $u && 1 === count( $u->roles ) ? reset( $u->roles ) : '';
	$bons = array(
		'accepter' => array( 'copro_attente' ),
		'refuser'  => array( 'copro_attente' ),
		'conseil'  => array( 'copro_membre' ),
		'quitter'  => array( 'copro_conseil' ),
	)[ $faire ] ?? array( 'copro_membre', 'copro_conseil' );
	if ( ! in_array( $role, $bons, true ) ) {
		copro_retour( 'copro-membres', 'Ce compte a déjà changé.', true );
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	$nom = $u->display_name;
	switch ( $faire ) {
		case 'accepter':
		case 'inviter':
			$parti = 'accepter' === $faire ? copro_valider( $id ) : copro_envoyer_bienvenue( $u );
			copro_retour( 'copro-membres', $parti ? "$nom a son accès et reçoit un e-mail pour choisir son mot de passe." : "L'accès de $nom est ouvert, mais l'e-mail n'est pas parti. Vérifiez l'envoi des e-mails, puis renvoyez l'invitation.", ! $parti );
			break;
		case 'conseil':
			$u->set_role( 'copro_conseil' );
			copro_retour( 'copro-membres', "$nom fait partie du conseil et lit les contenus qui lui sont réservés." );
			break;
		case 'quitter':
			$u->set_role( 'copro_membre' );
			copro_retour( 'copro-membres', "$nom ne fait plus partie du conseil et garde son accès de copropriétaire." );
			break;
		case 'refuser':
			wp_delete_user( $id );
			copro_retour( 'copro-membres', "La demande de $nom est supprimée. La personne n'est pas prévenue." );
			break;
		case 'retirer':
			wp_delete_user( $id, get_current_user_id() );
			copro_retour( 'copro-membres', "Le compte de $nom est supprimé." );
	}
	copro_retour( 'copro-membres', 'Action inconnue.', true );
} );

add_action( 'admin_post_copro_ajouter', function () {
	check_admin_referer( 'copro_ajouter' );
	if ( ! current_user_can( 'copro_gerer' ) ) {
		wp_die( 'Action réservée aux gestionnaires.' );
	}
	$lignes = array_filter( array_map( 'trim', explode( "\n", (string) wp_unslash( $_POST['liste'] ?? '' ) ) ) );
	$ok     = 0;
	$mails  = 0;
	$refus  = array();
	foreach ( array_values( $lignes ) as $i => $l ) {
		$c = array_map( 'sanitize_text_field', array_pad( preg_split( '/[;\t]/', $l ), 4, '' ) );
		$appartement = copro_appartement( $c[3] );
		if ( $i >= 50 || ! $c[0] || ! $c[1] || ! is_email( $c[2] ) || ( $c[3] && ! $appartement ) ) {
			$refus[] = $l;
			continue;
		}
		$deja = get_user_by( 'email', $c[2] );
		if ( $deja && array( 'copro_attente' ) !== array_values( $deja->roles ) ) {
			$refus[] = $l;
			continue;
		}
		$id = $deja ? $deja->ID : copro_creer_compte( $c[0], $c[1], $c[2], $appartement, 'copro_attente' );
		if ( is_wp_error( $id ) ) {
			$refus[] = $l;
			continue;
		}
		$ok++;
		$mails += copro_valider( $id ) ? 1 : 0;
	}
	copro_retour( 'copro-membres', "$ok accès ouverts, $mails e-mails partis." . ( $refus ? ' Lignes non reprises (incomplètes, appartement mal écrit, déjà inscrites ou au-delà de 50) : ' . implode( ' | ', $refus ) : '' ), $refus || $mails < $ok );
} );

// Appartements saisis par un gestionnaire, en une fois pour tout l'écran.
add_action( 'admin_post_copro_appartements', function () {
	check_admin_referer( 'copro_appartements' );
	if ( ! current_user_can( 'copro_gerer' ) ) {
		wp_die( 'Action réservée aux gestionnaires.' );
	}
	$faits = 0;
	$refus = array();
	foreach ( (array) wp_unslash( $_POST['appartement'] ?? array() ) as $cle => $saisie ) {
		list( $id, $vu ) = array_pad( explode( '-', (string) $cle ), 2, '' );
		$u               = get_userdata( (int) $id );
		if ( ! $u || ! is_string( $saisie ) || ! array_intersect( array( 'copro_attente', 'copro_membre', 'copro_conseil' ), $u->roles ) || substr( md5( trim( $saisie ) ), 0, 8 ) === $vu ) {
			continue; // Case non modifiée.
		}
		$v = copro_appartement_saisi( $saisie, $u->ID );
		if ( null === $v ) {
			$refus[] = $u->display_name . ' (' . sanitize_text_field( $saisie ) . ')';
			continue;
		}
		update_user_meta( $u->ID, COPRO_APPARTEMENT, $v );
		$faits++;
	}
	copro_retour( 'copro-membres', "Appartements enregistrés : $faits." . ( $refus ? ' Mal écrits, non enregistrés : ' . implode( ', ', $refus ) . '. Écrivez par exemple 01, A01 ou C101.' : '' ), (bool) $refus );
} );

/* Même case dans les écrans de WordPress, Utilisateurs > Ajouter et Modifier. */
function copro_appartement_wp( $u ) {
	if ( ! current_user_can( 'copro_gerer' ) ) {
		return;
	}
	$v = isset( $_POST['copro_appartement'] ) ? sanitize_text_field( copro_saisie( 'copro_appartement' ) ) : ( $u instanceof WP_User ? copro_appartement_de( $u->ID ) : '' );
	echo '<h2>' . esc_html( COPRO_PRODUIT ) . '</h2><table class="form-table" role="presentation"><tr><th><label for="copro_appartement">Numéro d\'appartement</label></th><td><input type="text" id="copro_appartement" name="copro_appartement" class="regular-text" maxlength="40" value="' . esc_attr( $v ) . '"><p class="description">Par exemple 01, A01 ou C101. Séparez plusieurs appartements par une virgule. Laissé vide, il sera demandé au copropriétaire à sa prochaine visite.</p></td></tr></table>';
}
add_action( 'edit_user_profile', 'copro_appartement_wp' );
add_action( 'user_new_form', function ( $ecran ) {
	'add-new-user' === $ecran && copro_appartement_wp( null );
} );
add_action( 'user_profile_update_errors', function ( $erreurs, $modif, $u ) {
	if ( isset( $_POST['copro_appartement'] ) && current_user_can( 'copro_gerer' ) && null === copro_appartement_saisi( copro_saisie( 'copro_appartement' ), (int) ( $u->ID ?? 0 ) ) ) {
		$erreurs->add( 'copro_appartement', 'Le numéro d\'appartement est mal écrit. Écrivez par exemple 01, A01 ou C101.' );
	}
}, 10, 3 );
function copro_appartement_wp_noter( $id ) {
	if ( ! isset( $_POST['copro_appartement'] ) || ! current_user_can( 'copro_gerer' ) || ! current_user_can( 'edit_user', $id ) ) {
		return;
	}
	$v = copro_appartement_saisi( copro_saisie( 'copro_appartement' ), $id );
	if ( null !== $v ) {
		update_user_meta( $id, COPRO_APPARTEMENT, $v );
	}
}
add_action( 'edit_user_profile_update', 'copro_appartement_wp_noter' ); // Nonce vérifié par WordPress.
add_action( 'edit_user_created_user', 'copro_appartement_wp_noter' );
