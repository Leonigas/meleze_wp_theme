<?php
/**
 * Changer d'adresse e-mail, dans « Mon compte ». La nouvelle adresse ne sert qu'une fois confirmée par son propre lien :
 * une faute de frappe ne fait donc perdre ni l'accès ni les nouvelles du site.
 */
defined( 'ABSPATH' ) || exit;

const COPRO_ADRESSE       = 'copro_nouvelle_adresse'; // Adresse, empreinte de la clé et heure de la demande.
const COPRO_ADRESSE_DELAI = 2 * DAY_IN_SECONDS;

/** Changement en attente, ou tableau vide. */
function copro_adresse_attente( $id ) {
	$a = get_user_meta( $id, COPRO_ADRESSE, true );
	return is_array( $a ) && isset( $a['mail'], $a['cle'], $a['date'] ) && time() - (int) $a['date'] < COPRO_ADRESSE_DELAI ? $a : array();
}

function copro_adresse_formulaire( $u, $debut ) {
	$a = copro_adresse_attente( $u->ID );
	return '<div class="carte" id="adresse"><h2>Adresse e-mail</h2><p>Votre adresse actuelle : <strong>' . esc_html( $u->user_email ) . '</strong></p>'
		. ( $a ? '<p>Changement en attente : ouvrez le lien envoyé à <strong>' . esc_html( $a['mail'] ) . '</strong>, avant le ' . esc_html( wp_date( 'j F à H:i', (int) $a['date'] + COPRO_ADRESSE_DELAI ) ) . '. Pensez aux courriers indésirables. D\'ici là, votre adresse actuelle reste valable.</p>'
			. $debut . '<input type="hidden" name="quoi" value="adresse"><button class="btn clair" type="submit" name="annuler" value="1">Annuler ce changement</button></form>' : '' )
		. $debut . '<input type="hidden" name="quoi" value="adresse">'
		. copro_champ( 'nouveau_mail', 'Nouvelle adresse e-mail', array( 'type' => 'email', 'auto' => 'email', 'aide' => 'Vous y recevrez un lien pour confirmer le changement.', 'max' => 100 ) )
		. copro_champ( 'passe_mail', 'Votre mot de passe', array( 'type' => 'password', 'auto' => 'current-password', 'max' => 4096 ) )
		. '<button class="btn" type="submit">Changer d\'adresse</button></form></div>';
}

function copro_traiter_adresse( $u ) {
	if ( copro_saisie( 'annuler' ) ) {
		delete_user_meta( $u->ID, COPRO_ADRESSE );
		copro_fini( 'compte' );
	}
	$mail = sanitize_email( copro_saisie( 'nouveau_mail' ) );
	if ( ! is_email( $mail ) || copro_saisie( 'nouveau_mail' ) !== $mail ) {
		copro_message( 'Vérifiez la nouvelle adresse e-mail.' );
		return;
	}
	if ( 0 === strcasecmp( $mail, $u->user_email ) ) {
		copro_message( 'C\'est déjà votre adresse e-mail.' );
		return;
	}
	// WordPress compare les mots de passe avec leurs barres obliques ajoutées.
	if ( ! wp_check_password( is_string( $_POST['passe_mail'] ?? null ) ? $_POST['passe_mail'] : '', $u->user_pass, $u->ID ) ) {
		copro_message( 'Le mot de passe est incorrect.' );
		return;
	}
	if ( copro_trop_envois() ) {
		copro_message( 'Trop d\'envois depuis votre connexion. Réessayez dans une heure.' );
		return;
	}
	$cle  = wp_generate_password( 32, false );
	$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$nom  = $u->first_name ? $u->first_name : $u->display_name;
	// Adresse d'un autre compte : même réponse à l'écran, pour ne pas révéler qui a un compte. L'e-mail l'explique à son propriétaire.
	$texte = email_exists( $mail )
		? "Bonjour,\n\nUne personne a voulu utiliser votre adresse e-mail pour son compte sur le site $site. Cette adresse sert déjà à un autre compte : rien n'a changé.\n\nSi c'était vous, connectez-vous avec cette adresse, ou écrivez à " . copro_reglage( 'mail' ) . ".\n\n$site"
		: "Bonjour $nom,\n\nVous avez demandé à utiliser cette adresse e-mail pour votre compte sur le site $site.\n\nPour confirmer, ouvrez ce lien dans les deux jours et connectez-vous si le site vous le demande :\n" . add_query_arg( 'confirmer', $u->ID . '.' . $cle, get_permalink( get_queried_object_id() ) ) . "\n\nSi ce n'est pas vous, ne faites rien : sans confirmation, rien ne change.\n\n$site";
	if ( ! wp_mail( $mail, "[$site] Confirmez votre nouvelle adresse e-mail", $texte ) ) {
		copro_message( 'L\'e-mail de confirmation n\'a pas pu partir. Votre adresse n\'a pas changé. Réessayez plus tard.' );
		return;
	}
	update_user_meta( $u->ID, COPRO_ADRESSE, array( 'mail' => $mail, 'cle' => wp_hash( $cle ), 'date' => time() ) );
	copro_fini( 'adresse' );
}

// Lien de confirmation. La connexion est demandée : reçu par erreur, ou ouvert par une messagerie, le lien ne fait rien.
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['confirmer'] ) || ! is_string( $_GET['confirmer'] ) || ! preg_match( '/^(\d+)\.([A-Za-z0-9]{32})$/D', $_GET['confirmer'], $m ) || ! is_page() ) {
		return;
	}
	nocache_headers();
	$page = get_permalink( get_queried_object_id() );
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( copro_adresse_connexion( add_query_arg( 'confirmer', $m[0], $page ) ) );
		exit;
	}
	$u = wp_get_current_user();
	$a = copro_adresse_attente( $u->ID );
	$r = 'adresse-lien';
	if ( (int) $m[1] !== $u->ID ) {
		$r = 'adresse-autre';
	} elseif ( $a && hash_equals( $a['cle'], wp_hash( $m[2] ) ) && ! email_exists( $a['mail'] ) ) {
		$avant = $u->user_email;
		add_filter( 'send_email_change_email', '__return_false' ); // L'e-mail ci-dessous le remplace.
		if ( ! is_wp_error( wp_update_user( array( 'ID' => $u->ID, 'user_email' => $a['mail'] ) ) ) ) {
			delete_user_meta( $u->ID, COPRO_ADRESSE );
			$r    = 'adresse-faite';
			$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
			wp_mail( $avant, "[$site] Votre adresse e-mail a changé", 'Bonjour ' . ( $u->first_name ? $u->first_name : $u->display_name ) . ",\n\nVotre compte sur le site $site utilise maintenant une autre adresse e-mail. Celle-ci ne sert plus à vous connecter, et ne recevra plus les nouvelles du site.\n\nSi ce n'est pas vous, écrivez tout de suite à " . copro_reglage( 'mail' ) . ".\n\n$site" );
		}
	}
	wp_safe_redirect( add_query_arg( 'envoi', $r, $page ) );
	exit;
}, 0 );

// Une demande jamais confirmée ne garde pas l'adresse.
add_action( 'copro_menage', function () {
	foreach ( get_users( array( 'meta_key' => COPRO_ADRESSE, 'fields' => 'ID' ) ) as $id ) {
		if ( ! copro_adresse_attente( (int) $id ) ) {
			delete_user_meta( (int) $id, COPRO_ADRESSE );
		}
	}
} );
