<?php
/**
 * Formulaires du site : connexion, demande d'accès, compte, contact.
 * Chaque formulaire s'envoie à sa propre page, pour garder la saisie en cas d'erreur.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'copro', COPRO_URL . 'assets/copro.css', array(), COPRO_VERSION );
}, 30 );

function copro_saisie( $cle, $defaut = '' ) {
	return isset( $_POST[ $cle ] ) && is_string( $_POST[ $cle ] ) ? trim( wp_unslash( $_POST[ $cle ] ) ) : $defaut;
}

function copro_champ( $nom, $titre, $options = array() ) {
	$o      = $options + array( 'type' => 'text', 'aide' => '', 'requis' => true, 'auto' => '', 'valeur' => '', 'max' => 120 );
	$valeur = 'password' === $o['type'] ? '' : copro_saisie( $nom, $o['valeur'] );
	$attr   = ' id="copro-' . $nom . '" name="' . $nom . '" maxlength="' . (int) $o['max'] . '"' . ( $o['requis'] ? ' required' : '' ) . ( $o['auto'] ? ' autocomplete="' . $o['auto'] . '"' : '' );
	return '<label for="copro-' . $nom . '">' . esc_html( $titre . ( $o['requis'] ? '' : ' (facultatif)' ) ) . ( $o['aide'] ? '<span class="aide">' . esc_html( $o['aide'] ) . '</span>' : '' )
		. ( 'zone' === $o['type'] ? '<textarea rows="5"' . $attr . '>' . esc_textarea( $valeur ) . '</textarea>' : '<input type="' . $o['type'] . '"' . $attr . ' value="' . esc_attr( $valeur ) . '">' ) . '</label>';
}

/** Champ piège et heure d'affichage signée : arrêtent les robots sans service extérieur ni cookie. */
function copro_anti_robot( $form ) {
	$t = time();
	return '<input type="hidden" name="copro_form" value="' . $form . '"><input type="hidden" name="copro_t" value="' . $t . '-' . wp_hash( $form . $t ) . '"><div class="copro-piege" aria-hidden="true"><label>Ne pas remplir<input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></div>';
}

function copro_robot( $form ) {
	$t = explode( '-', copro_saisie( 'copro_t' ) );
	return '' !== copro_saisie( 'site_web' ) || 2 !== count( $t ) || ! hash_equals( wp_hash( $form . $t[0] ), $t[1] ) || time() - (int) $t[0] < 3;
}

/** Cinq envois par heure et par adresse. */
function copro_trop_envois() {
	$cle = 'copro_f_' . substr( wp_hash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ), 0, 20 );
	$n   = (int) get_transient( $cle );
	set_transient( $cle, $n + 1, HOUR_IN_SECONDS );
	return $n >= 5;
}

function copro_message( $texte = null, $ok = false ) {
	static $m = '';
	if ( null !== $texte ) {
		$m = '<p class="copro-message' . ( $ok ? ' ok' : '' ) . '" role="' . ( $ok ? 'status' : 'alert' ) . '">' . esc_html( $texte ) . '</p>';
	}
	return $m;
}

function copro_fini( $quoi, $args = array() ) {
	wp_safe_redirect( add_query_arg( array( 'envoi' => $quoi ) + $args, get_permalink( get_queried_object_id() ) ) );
	exit;
}

/** Dernier envoi réussi. Vide quand un nouveau formulaire vient d'être envoyé : son erreur ne doit pas être cachée par l'ancien succès. */
function copro_envoi() {
	return isset( $_GET['envoi'] ) && ! copro_message() ? sanitize_key( $_GET['envoi'] ) : '';
}

add_action( 'template_redirect', function () {
	$form = sanitize_key( copro_saisie( 'copro_form' ) );
	if ( ! is_page() || ! $form ) {
		return;
	}
	if ( 'demande' === $form ) {
		copro_traiter_demande();
	} elseif ( 'contact' === $form ) {
		copro_traiter_contact();
	} elseif ( 'compte' === $form && copro_est_membre() ) {
		copro_traiter_compte();
	} elseif ( 'signalement' === $form && copro_est_membre() ) {
		copro_traiter_signalement();
	} elseif ( 'suivi' === $form && copro_est_conseil() ) {
		copro_traiter_suivi();
	} elseif ( 'vote' === $form && copro_est_membre() ) {
		copro_traiter_vote();
	} elseif ( 'contrat' === $form && copro_est_conseil() ) {
		copro_traiter_contrat();
	} elseif ( 'decision' === $form && copro_est_conseil() ) {
		copro_traiter_decision();
	}
}, 1 );

/* Connexion */
add_shortcode( 'copro_connexion', function () {
	if ( copro_est_membre() ) {
		return '<p>Vous êtes connecté.</p><p><a class="btn" href="' . esc_url( home_url( '/' ) ) . '">Aller à l\'accueil</a></p>';
	}
	$retour = isset( $_GET['retour'] ) && is_string( $_GET['retour'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['retour'] ) ), home_url( '/' ) ) : home_url( '/' );
	$err    = isset( $_GET['erreur'] ) ? sanitize_key( $_GET['erreur'] ) : '';
	if ( 'identifiants' === $err ) {
		copro_message( 'Adresse e-mail ou mot de passe incorrect.' );
	} elseif ( 'attendre' === $err ) {
		copro_message( 'Trop d\'essais. Réessayez dans quinze minutes.' );
	}
	return copro_message() . '<form class="pile copro-form" method="post" action="' . esc_url( site_url( 'wp-login.php', 'login_post' ) ) . '">'
		. copro_champ( 'log', get_option( 'copro_reprise' ) ? 'Adresse e-mail ou identifiant' : 'Adresse e-mail', array( 'auto' => 'username' ) )
		. copro_champ( 'pwd', 'Mot de passe', array( 'type' => 'password', 'auto' => 'current-password', 'max' => 4096 ) )
		. '<label class="case"><input type="checkbox" name="rememberme" value="forever">Rester connecté</label>'
		. '<input type="hidden" name="copro_connexion" value="1"><input type="hidden" name="redirect_to" value="' . esc_attr( $retour ) . '">'
		. '<button class="btn" type="submit">Se connecter</button><p><a href="' . esc_url( wp_lostpassword_url() ) . '">Mot de passe oublié</a></p></form>';
} );

/* Demande d'accès */
add_shortcode( 'copro_demande', function () {
	if ( copro_est_membre() ) {
		return '<p>Vous avez déjà un accès.</p>';
	}
	if ( 'demande' === copro_envoi() ) {
		return '<div class="carte copro-form"><h2>Votre demande est envoyée</h2><p>Nous la vérifions, puis vous recevrez un e-mail pour choisir votre mot de passe. Pensez à regarder dans les courriers indésirables.</p></div>';
	}
	return '<p>L\'accès est réservé aux copropriétaires. Votre demande est vérifiée avant l\'ouverture du compte.</p><div class="carte copro-form">' . copro_message() . '<form class="pile" method="post" action="">'
		. '<div class="duo">' . copro_champ( 'prenom', 'Prénom', array( 'auto' => 'given-name', 'max' => 50 ) ) . copro_champ( 'nom', 'Nom', array( 'auto' => 'family-name', 'max' => 50 ) ) . '</div>'
		. copro_champ( 'mail', 'Adresse e-mail', array( 'type' => 'email', 'auto' => 'email', 'max' => 100 ) )
		. copro_champ( 'appartement', 'Numéro d\'appartement', array( 'aide' => 'Par exemple 01, A01 ou C101. Il nous sert seulement à vérifier que vous êtes copropriétaire.', 'max' => 40 ) )
		. copro_code_champ()
		. copro_champ( 'message', 'Message', array( 'type' => 'zone', 'requis' => false, 'max' => 1000 ) )
		. copro_anti_robot( 'demande' ) . '<button class="btn" type="submit">Envoyer ma demande</button></form></div>';
} );

function copro_traiter_demande() {
	$prenom = sanitize_text_field( copro_saisie( 'prenom' ) );
	$nom    = sanitize_text_field( copro_saisie( 'nom' ) );
	$mail   = sanitize_email( copro_saisie( 'mail' ) );
	$appartement = copro_appartement( sanitize_text_field( copro_saisie( 'appartement' ) ) );
	if ( copro_robot( 'demande' ) ) {
		copro_message( 'L\'envoi n\'a pas été accepté. Attendez quelques secondes, puis renvoyez le formulaire.' );
		return;
	}
	if ( ! $prenom || ! $nom || ! is_email( $mail ) || mb_strlen( $prenom . $nom ) > 100 ) {
		copro_message( 'Vérifiez votre nom et votre adresse e-mail.' );
		return;
	}
	if ( ! $appartement ) {
		copro_message( COPRO_APPARTEMENT_REFUS );
		return;
	}
	if ( copro_trop_envois() ) {
		copro_message( 'Trop d\'envois depuis votre connexion. Réessayez dans une heure.' );
		return;
	}
	$code = copro_code_residence() ? copro_code_net( copro_saisie( 'code' ) ) : '';
	if ( $code && ! copro_code_bon( $code ) ) {
		copro_message( 'Ce code de résidence n\'est pas le bon. Vérifiez-le sur l\'affiche, ou laissez la case vide.' );
		return;
	}
	// Adresse déjà connue : même réponse à l'écran, pour ne pas révéler qui a un compte.
	if ( ! email_exists( $mail ) ) {
		$id = copro_creer_compte( $prenom, $nom, $mail, $appartement, 'copro_attente' );
		if ( is_wp_error( $id ) ) {
			copro_message( 'Votre demande n\'a pas pu être enregistrée. Écrivez-nous depuis la page Contact.' );
			return;
		}
		update_user_meta( $id, 'copro_message', mb_substr( sanitize_textarea_field( copro_saisie( 'message' ) ), 0, 1000 ) );
		if ( $code ) {
			update_user_meta( $id, 'copro_code_donne', '1' );
		}
		wp_mail( copro_reglage( 'mail' ), 'Demande d\'accès de ' . $prenom . ' ' . $nom, "$prenom $nom demande un accès au site.\nAppartement : $appartement" . ( $code ? "\nCode de résidence : donné. Il ne suffit pas à prouver que la personne est copropriétaire." : ( copro_code_residence() ? "\nCode de résidence : non donné." : '' ) ) . "\n\nPour accepter ou refuser :\n" . admin_url( 'admin.php?page=copro-membres' ) );
	}
	copro_fini( 'demande' );
}

/* Contact */
add_shortcode( 'copro_contact', function () {
	if ( 'contact' === copro_envoi() ) {
		return '<div class="copro-form">' . copro_message( 'Votre message est envoyé. Nous vous répondrons par e-mail.', true ) . '</div>';
	}
	$u    = copro_est_membre() ? wp_get_current_user() : null;
	$conf = copro_page( 'politique-de-confidentialite' );
	return '<div class="copro-form">' . copro_message() . '<form class="pile" method="post" action="">'
		. '<div class="duo">' . copro_champ( 'nom_contact', 'Votre nom', array( 'auto' => 'name', 'valeur' => $u ? $u->display_name : '', 'max' => 100 ) )
		. copro_champ( 'mail', 'Votre adresse e-mail', array( 'type' => 'email', 'auto' => 'email', 'valeur' => $u ? $u->user_email : '', 'max' => 100 ) ) . '</div>'
		. copro_champ( 'objet', 'Objet' ) . copro_champ( 'message', 'Message', array( 'type' => 'zone', 'max' => 5000 ) )
		. copro_anti_robot( 'contact' ) . '<button class="btn" type="submit">Envoyer</button><p class="aide">Votre message nous parvient par e-mail et n\'est pas enregistré sur le site.' . ( $conf ? ' <a href="' . esc_url( $conf ) . '">Politique de confidentialité</a>' : '' ) . '</p></form></div>';
} );

function copro_traiter_contact() {
	$nom   = sanitize_text_field( copro_saisie( 'nom_contact' ) );
	$mail  = sanitize_email( copro_saisie( 'mail' ) );
	$objet = sanitize_text_field( copro_saisie( 'objet' ) );
	$texte = mb_substr( sanitize_textarea_field( copro_saisie( 'message' ) ), 0, 5000 );
	if ( copro_robot( 'contact' ) ) {
		copro_message( 'L\'envoi n\'a pas été accepté. Attendez quelques secondes, puis renvoyez le formulaire.' );
	} elseif ( ! $nom || ! is_email( $mail ) || ! $objet || ! $texte ) {
		copro_message( 'Vérifiez votre nom et votre adresse e-mail, l\'objet et le message.' );
	} elseif ( copro_trop_envois() ) {
		copro_message( 'Trop d\'envois depuis votre connexion. Réessayez dans une heure.' );
	} elseif ( ! wp_mail( copro_reglage( 'mail' ), '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] ' . $objet, "De : $nom ($mail)\n\n$texte", array( 'Reply-To: ' . $mail ) ) ) {
		copro_message( 'Le message n\'a pas pu partir. Réessayez plus tard.' );
	} else {
		copro_fini( 'contact' );
	}
}

/* Mon compte */
add_shortcode( 'copro_compte', function () {
	if ( ! copro_est_membre() ) {
		return '';
	}
	$u = wp_get_current_user();
	if ( 'compte' === copro_envoi() ) {
		copro_message( 'Vos changements sont enregistrés.', true );
	} elseif ( 'donnees' === copro_envoi() ) {
		copro_message( 'Un e-mail de confirmation vous est envoyé. Cliquez sur son lien pour que votre demande soit traitée.', true );
	} elseif ( 'adresse' === copro_envoi() ) {
		copro_message( 'Un e-mail de confirmation est envoyé à votre nouvelle adresse. Ouvrez son lien pour terminer le changement.', true );
	} elseif ( 'adresse-faite' === copro_envoi() ) {
		copro_message( 'Votre adresse e-mail est changée. Utilisez la nouvelle pour vous connecter.', true );
	} elseif ( 'adresse-autre' === copro_envoi() ) {
		copro_message( 'Ce lien concerne un autre compte. Déconnectez-vous, puis ouvrez-le de nouveau.' );
	} elseif ( 'adresse-lien' === copro_envoi() ) {
		copro_message( 'Ce lien n\'est plus valable. Votre adresse actuelle est indiquée ci-dessous : si ce n\'est pas la bonne, recommencez le changement.' );
	}
	$manque = copro_appartement_manque( $u );
	if ( $manque && ! copro_message() ) {
		copro_message( 'Il manque votre numéro d\'appartement. Indiquez-le ci-dessous pour continuer votre visite.' );
	}
	$debut = '<form class="pile" method="post" action="">' . wp_nonce_field( 'copro_compte', '_wpnonce', true, false ) . '<input type="hidden" name="copro_form" value="compte">';
	$photo = copro_profil_formulaire( $u, $debut );
	return '<div class="copro-form">' . copro_message()
		. '<p>' . esc_html( $u->display_name . ', ' . $u->user_email ) . ( get_option( 'copro_reprise' ) ? '<br>Identifiant : ' . esc_html( $u->user_login ) . '. Il sert aussi à vous connecter, et ne change pas.' : '' ) . '</p>'
		. ( $manque ? '' : $photo )
		. '<div class="carte"><h2>Mes informations</h2>' . $debut . '<input type="hidden" name="quoi" value="infos"><div class="duo">'
		. copro_champ( 'prenom', 'Prénom', array( 'valeur' => $u->first_name, 'max' => 50 ) ) . copro_champ( 'nom', 'Nom', array( 'valeur' => $u->last_name, 'max' => 50 ) ) . '</div>'
		. copro_champ( 'appartement', 'Numéro d\'appartement', array( 'aide' => 'Par exemple 01, A01 ou C101. Séparez plusieurs appartements par une virgule.', 'valeur' => copro_appartement_de( $u->ID ), 'requis' => ! $u->has_cap( 'copro_gerer' ), 'max' => 40 ) )
		. ( copro_reglage( 'avis' ) ? '<label class="case"><input type="checkbox" name="avis" value="1" ' . checked( ! copro_avis_refuse( $u->ID ), true, false ) . '>Recevoir un e-mail à chaque nouvel article ou sondage</label>' : '' )
		. '<button class="btn" type="submit">Enregistrer</button></form></div>'
		. ( $manque ? $photo : '' )
		. copro_adresse_formulaire( $u, $debut )
		. '<div class="carte"><h2>Mot de passe</h2>' . $debut . '<input type="hidden" name="quoi" value="passe">'
		. copro_champ( 'actuel', 'Mot de passe actuel', array( 'type' => 'password', 'auto' => 'current-password', 'max' => 4096 ) )
		. copro_champ( 'nouveau', 'Nouveau mot de passe', array( 'type' => 'password', 'auto' => 'new-password', 'aide' => 'Au moins 12 caractères.', 'max' => 4096 ) )
		. '<button class="btn" type="submit">Changer le mot de passe</button></form></div>'
		. '<div class="carte"><h2>Mes données</h2><p>Vous pouvez recevoir une copie de vos données ou demander leur suppression.</p>' . $debut . '<input type="hidden" name="quoi" value="donnees">'
		. '<button class="btn clair" type="submit" name="demande" value="export_personal_data">Recevoir une copie</button><button class="btn clair" type="submit" name="demande" value="remove_personal_data">Demander la suppression</button></form></div></div>';
} );

function copro_traiter_compte() {
	if ( ! wp_verify_nonce( sanitize_key( copro_saisie( '_wpnonce' ) ), 'copro_compte' ) ) {
		copro_message( 'La page a expiré. Renvoyez le formulaire.' );
		return;
	}
	$u    = wp_get_current_user();
	$quoi = copro_saisie( 'quoi' );
	if ( 'infos' === $quoi ) {
		$prenom = sanitize_text_field( copro_saisie( 'prenom' ) );
		$nom    = sanitize_text_field( copro_saisie( 'nom' ) );
		if ( ! $prenom || ! $nom ) {
			copro_message( 'Indiquez votre prénom et votre nom.' );
			return;
		}
		$appartement = copro_appartement_saisi( copro_saisie( 'appartement' ), $u->ID );
		if ( null === $appartement || ( '' === $appartement && ! $u->has_cap( 'copro_gerer' ) ) ) {
			copro_message( COPRO_APPARTEMENT_REFUS );
			return;
		}
		$retour = copro_appartement_manque( $u ) ? copro_appartement_retour() : '';
		wp_update_user( array( 'ID' => $u->ID, 'first_name' => $prenom, 'last_name' => $nom, 'display_name' => "$prenom $nom" ) );
		update_user_meta( $u->ID, COPRO_APPARTEMENT, $appartement );
		if ( copro_reglage( 'avis' ) ) {
			empty( $_POST['avis'] ) ? update_user_meta( $u->ID, 'copro_sans_avis', '1' ) : delete_user_meta( $u->ID, 'copro_sans_avis' );
		}
		if ( $retour ) {
			wp_safe_redirect( $retour );
			exit;
		}
		copro_fini( 'compte' );
	} elseif ( 'profil' === $quoi ) {
		copro_traiter_profil( $u );
	} elseif ( 'adresse' === $quoi ) {
		copro_traiter_adresse( $u );
	} elseif ( 'passe' === $quoi ) {
		// WordPress compare les mots de passe avec leurs barres obliques ajoutées.
		$actuel  = (string) ( $_POST['actuel'] ?? '' );
		$nouveau = (string) ( $_POST['nouveau'] ?? '' );
		if ( ! wp_check_password( $actuel, $u->user_pass, $u->ID ) ) {
			copro_message( 'Le mot de passe actuel est incorrect.' );
		} elseif ( mb_strlen( $nouveau ) < 12 ) {
			copro_message( 'Le nouveau mot de passe doit avoir au moins 12 caractères.' );
		} else {
			wp_set_password( $nouveau, $u->ID );
			wp_set_auth_cookie( $u->ID );
			copro_fini( 'compte' );
		}
	} elseif ( 'donnees' === $quoi && in_array( copro_saisie( 'demande' ), array( 'export_personal_data', 'remove_personal_data' ), true ) ) {
		$r = wp_create_user_request( $u->user_email, copro_saisie( 'demande' ) );
		if ( is_wp_error( $r ) || is_wp_error( wp_send_user_request( $r ) ) ) {
			copro_message( 'Une demande est déjà en cours, ou l\'e-mail n\'a pas pu partir. Écrivez-nous depuis la page Contact.' );
			return;
		}
		copro_fini( 'donnees' );
	}
}
