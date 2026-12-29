<?php
/**
 * Comptes : rôles, demandes d'accès, validation, e-mails.
 */
defined( 'ABSPATH' ) || exit;

function copro_creer_roles() {
	add_role( 'copro_attente', 'En attente de validation', array() );
	add_role( 'copro_membre', 'Copropriétaire', array( 'read' => true ) );
	add_role( 'copro_conseil', 'Membre du conseil ou du bureau', array( 'read' => true, 'read_private_posts' => true, 'read_private_pages' => true ) );
	$editeur = get_role( 'editor' );
	$droits  = $editeur ? $editeur->capabilities : array( 'read' => true );
	unset( $droits['unfiltered_html'] );
	add_role( 'copro_gestionnaire', 'Gestionnaire du site (bureau, conseil)', $droits + array( 'copro_gerer' => true, 'edit_theme_options' => true ) );
	get_role( 'administrator' )?->add_cap( 'copro_gerer' );
}

// Clé d'origine, gardée pour que les sites déjà installés retrouvent les appartements saisis.
const COPRO_APPARTEMENT = 'copro_lot';

/**
 * Numéro d'appartement mis en forme : des chiffres, ou des chiffres et des lettres (68, E68, C106, 12bis).
 * Plusieurs appartements se séparent par une virgule. Renvoie une chaîne vide si la saisie ne convient pas.
 */
function copro_appartement( $saisie ) {
	$bons = array();
	foreach ( preg_split( '#[,/&+]|\s+et\s+#iu', (string) $saisie ) as $n ) {
		$n = preg_replace( '#^\s*(?:(?:appartement|appart|appt|apt)s?\b\.?)?\s*(?:n\s*°|numéro\b)?#iu', '', $n );
		$n = strtoupper( remove_accents( preg_replace( '#[\s.\-]+#u', '', (string) $n ) ) );
		if ( '' === $n ) {
			continue;
		}
		if ( ! preg_match( '#^(?=.*[0-9])[A-Z0-9]{1,10}$#D', $n ) ) {
			return '';
		}
		$bons[] = $n;
	}
	$texte = implode( ', ', array_unique( $bons ) );
	return strlen( $texte ) > 40 ? '' : $texte;
}

/** Appartement d'un compte, tel qu'il a été enregistré. */
function copro_appartement_de( $id ) {
	return (string) get_user_meta( $id, COPRO_APPARTEMENT, true );
}

/** Crée un compte. Renvoie son numéro ou une WP_Error. */
function copro_creer_compte( $prenom, $nom, $mail, $appartement, $role ) {
	$base  = sanitize_user( strtolower( remove_accents( $prenom . '.' . $nom ) ), true );
	$base  = $base && '.' !== $base ? substr( str_replace( ' ', '-', $base ), 0, 50 ) : 'membre';
	$login = $base;
	for ( $i = 2; username_exists( $login ); $i++ ) {
		$login = $base . $i;
	}
	$id = wp_insert_user( array(
		'user_login'   => $login,
		'user_pass'    => wp_generate_password( 32 ),
		'user_email'   => $mail,
		'first_name'   => $prenom,
		'last_name'    => $nom,
		'display_name' => trim( $prenom . ' ' . $nom ),
		'role'         => $role,
	) );
	if ( ! is_wp_error( $id ) ) {
		update_user_meta( $id, COPRO_APPARTEMENT, $appartement );
	}
	return $id;
}

/** Donne l'accès et envoie le lien de choix du mot de passe. Renvoie vrai si l'e-mail est parti. */
function copro_valider( $id ) {
	$u = get_userdata( $id );
	if ( ! $u ) {
		return false;
	}
	$u->set_role( 'copro_membre' );
	delete_user_meta( $id, 'copro_message' );
	delete_user_meta( $id, 'copro_code_donne' );
	delete_user_meta( $id, 'copro_attente_depuis' );
	return copro_envoyer_bienvenue( get_userdata( $id ) );
}

function copro_envoyer_bienvenue( $u ) {
	$cle = get_password_reset_key( $u );
	if ( is_wp_error( $cle ) ) {
		return false;
	}
	$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$lien = network_site_url( 'wp-login.php?action=rp&key=' . $cle . '&login=' . rawurlencode( $u->user_login ), 'login' );
	return wp_mail( $u->user_email, "Votre accès au site $site", "Bonjour {$u->first_name},\n\nVotre accès au site $site est ouvert.\n\n1. Choisissez votre mot de passe (lien valable 3 jours) :\n$lien\n\n2. Connectez-vous ensuite avec votre adresse e-mail :\n" . copro_adresse_connexion() . "\n\nSi le lien a expiré, utilisez « Mot de passe oublié » sur la page de connexion.\n\n$site" );
}

add_filter( 'password_reset_expiration', function () {
	return 3 * DAY_IN_SECONDS;
} );

// Un compte en attente ne peut ni se connecter ni demander un mot de passe.
add_filter( 'wp_authenticate_user', function ( $u ) {
	return $u instanceof WP_User && ! $u->has_cap( 'read' ) ? new WP_Error( 'invalid_username', 'Identifiant ou mot de passe incorrect.' ) : $u;
}, 5 );
add_filter( 'allow_password_reset', function ( $ok, $id ) {
	return $ok && user_can( $id, 'read' );
}, 10, 2 );

// Dix échecs depuis la même adresse : quinze minutes d'attente.
function copro_cle_essais() {
	return 'copro_e_' . substr( wp_hash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ), 0, 20 );
}
add_filter( 'authenticate', function ( $u, $login ) {
	return $login && (int) get_transient( copro_cle_essais() ) >= 10 ? new WP_Error( 'copro_attendre', 'Trop d\'essais. Réessayez dans quinze minutes.' ) : $u;
}, 99, 2 );
add_action( 'wp_login_failed', function ( $login, $erreur = null ) {
	$bloque = $erreur && 'copro_attendre' === $erreur->get_error_code();
	if ( ! $bloque ) {
		set_transient( copro_cle_essais(), (int) get_transient( copro_cle_essais() ) + 1, 15 * MINUTE_IN_SECONDS );
	}
	if ( ! empty( $_POST['copro_connexion'] ) && copro_page( 'connexion' ) ) {
		$retour = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : '';
		wp_safe_redirect( add_query_arg( 'erreur', $bloque ? 'attendre' : 'identifiants', copro_adresse_connexion( $retour ) ) );
		exit;
	}
}, 99, 2 );
add_action( 'wp_login', function ( $login, $u ) {
	delete_transient( copro_cle_essais() );
	update_user_meta( $u->ID, 'copro_derniere_connexion', time() );
}, 10, 2 );

// Les copropriétaires n'ont pas affaire à l'administration.
add_action( 'admin_init', function () {
	if ( ! wp_doing_ajax() && ! current_user_can( 'edit_posts' ) && 'admin-post.php' !== ( $GLOBALS['pagenow'] ?? '' ) ) {
		wp_safe_redirect( copro_page( 'mon-compte', home_url( '/' ) ) );
		exit;
	}
} );
add_filter( 'show_admin_bar', function ( $v ) {
	return $v && current_user_can( 'edit_posts' );
} );

// Écrans de WordPress (mot de passe oublié) aux couleurs du site.
add_action( 'login_enqueue_scripts', function () {
	$accent = function_exists( 'calme' ) ? sanitize_hex_color( calme( 'accent' ) ) : '#1E4D42';
	$fond   = function_exists( 'calme' ) ? sanitize_hex_color( calme( 'fond' ) ) : '#F7F3EA';
	$logo   = function_exists( 'calme' ) ? calme( 'logo' ) : '';
	echo '<style>body.login{background:' . esc_attr( $fond ) . ';font-size:17px}.login form{border-radius:14px;border-color:#ddd}.login label,.login .message,.login #nav,.login #backtoblog{font-size:16px!important}.login .button-primary{background:' . esc_attr( $accent ) . '!important;border-color:' . esc_attr( $accent ) . '!important;font-size:16px!important}.login a{color:' . esc_attr( $accent ) . '!important}' . ( $logo ? '.login h1 a{background-image:url("' . esc_url( $logo ) . '")!important;background-size:contain}' : '' ) . '</style>';
} );
add_filter( 'login_headerurl', function () {
	return home_url( '/' );
} );
add_filter( 'login_headertext', function () {
	return get_bloginfo( 'name' );
} );
