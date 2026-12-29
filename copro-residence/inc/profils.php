<?php
/**
 * Photo de profil, dans « Mon compte » : une image d'exemple au choix, ou sa propre photo.
 * Seules la personne et les gestionnaires du site la voient. Rien ne passe par un service extérieur.
 */
defined( 'ABSPATH' ) || exit;

const COPRO_DOSSIER_PROFILS = 'profils';
const COPRO_PROFIL          = 'copro_profil'; // « exemple:sapin », ou le chemin de la photo dans uploads.

function copro_profils_exemples() {
	return array(
		'sommet'     => 'Sommet enneigé',
		'sapin'      => 'Sapin',
		'chalet'     => 'Chalet',
		'flocon'     => 'Flocon',
		'soleil'     => 'Soleil',
		'nuit'       => 'Nuit en montagne',
		'telecabine' => 'Télécabine',
		'skis'       => 'Skis',
	);
}

/** Exemple choisi, ou vide. */
function copro_profil_exemple( $id ) {
	$v = (string) get_user_meta( $id, COPRO_PROFIL, true );
	$e = 0 === strpos( $v, 'exemple:' ) ? substr( $v, 8 ) : '';
	return isset( copro_profils_exemples()[ $e ] ) ? $e : '';
}

/** Chemin de la photo envoyée, dans uploads, ou vide. */
function copro_profil_fichier( $id ) {
	$v = (string) get_user_meta( $id, COPRO_PROFIL, true );
	return preg_match( '#^' . COPRO_DOSSIER_PROFILS . '/' . (int) $id . '-[a-z0-9]+\.jpg$#', $v ) ? $v : '';
}

/** Image ronde, ou initiales sans photo. Décorative : le nom est toujours écrit à côté. */
function copro_portrait( $id, $taille = 96 ) {
	$f = copro_profil_fichier( $id );
	$e = copro_profil_exemple( $id );
	$u = $f ? wp_upload_dir( null, false )['baseurl'] . '/' . $f : ( $e ? COPRO_URL . 'assets/profils/' . $e . '.svg' : '' );
	$s = 'width:' . (int) $taille . 'px;height:' . (int) $taille . 'px;border-radius:50%;';
	if ( $u ) {
		return '<img class="copro-portrait" src="' . esc_url( $u ) . '" alt="" width="' . (int) $taille . '" height="' . (int) $taille . '" style="' . $s . 'object-fit:cover">';
	}
	$p = get_userdata( $id );
	$i = $p ? mb_strtoupper( mb_substr( $p->first_name ? $p->first_name : $p->display_name, 0, 1 ) . mb_substr( (string) $p->last_name, 0, 1 ) ) : '';
	return '<span class="copro-portrait" aria-hidden="true" style="' . $s . 'font-size:' . round( $taille * 0.38 ) . 'px;display:inline-flex;align-items:center;justify-content:center;background:#E8EFE8;color:#1E4D42">' . esc_html( $i ) . '</span>';
}

function copro_retirer_profil( $id ) {
	$f = copro_profil_fichier( $id );
	if ( $f ) {
		wp_delete_file( wp_upload_dir( null, false )['basedir'] . '/' . $f );
	}
	delete_user_meta( $id, COPRO_PROFIL );
}

// Un compte supprimé emporte sa photo.
add_action( 'delete_user', 'copro_retirer_profil' );

/** Une photo de profil n'est montrée qu'à la personne elle-même et aux gestionnaires. */
function copro_profil_visible( $relatif ) {
	return is_user_logged_in() && ( current_user_can( 'copro_gerer' ) || copro_profil_fichier( get_current_user_id() ) === $relatif );
}

/** Partie « Photo de profil » de la page Mon compte. $debut : ouverture commune des formulaires de cette page. */
function copro_profil_formulaire( $u, $debut ) {
	$choisi = copro_profil_exemple( $u->ID );
	$choix  = '';
	foreach ( copro_profils_exemples() as $k => $nom ) {
		$choix .= '<label title="' . esc_attr( $nom ) . '"><input type="radio" name="exemple" value="' . $k . '" ' . checked( $choisi, $k, false ) . '><img src="' . esc_url( COPRO_URL . 'assets/profils/' . $k . '.svg' ) . '" alt="' . esc_attr( $nom ) . '" width="72" height="72"></label>';
	}
	$a_une = $choisi || copro_profil_fichier( $u->ID );
	return '<div class="carte copro-profil"><h2>Photo de profil</h2>' . str_replace( '<form ', '<form enctype="multipart/form-data" ', $debut ) . '<input type="hidden" name="quoi" value="profil">'
		. '<p class="copro-actuelle">' . copro_portrait( $u->ID ) . '<span>' . ( $a_une ? 'Votre photo actuelle.' : 'Vous n\'avez pas encore de photo : vos initiales la remplacent.' ) . '<span class="aide">Seules les personnes qui gèrent le site la voient, en plus de vous.</span></span></p>'
		. '<label for="copro-profil-photo">Envoyer votre photo<span class="aide">Image JPEG, PNG ou WebP. Elle est recadrée en carré, au centre.</span><input type="file" id="copro-profil-photo" name="photo" accept="image/jpeg,image/png,image/webp"></label>'
		. '<fieldset><legend>Ou choisir une image</legend><div class="copro-choix">' . $choix . '</div></fieldset>'
		. '<div class="copro-boutons"><button class="btn" type="submit">Enregistrer la photo</button>' . ( $a_une ? '<button class="btn clair" type="submit" name="retirer" value="1">Retirer la photo</button>' : '' ) . '</div></form></div>';
}

function copro_traiter_profil( $u ) {
	if ( copro_saisie( 'retirer' ) ) {
		copro_retirer_profil( $u->ID );
		copro_fini( 'compte' );
	}
	$f = $_FILES['photo'] ?? null;
	if ( $f && is_string( $f['tmp_name'] ) && UPLOAD_ERR_NO_FILE !== $f['error'] ) {
		$n      = COPRO_DOSSIER_PROFILS . '/' . $u->ID . '-' . strtolower( wp_generate_password( 16, false ) ) . '.jpg';
		$erreur = copro_image_illisible( $f );
		$erreur = $erreur ? $erreur : copro_image_refaite( $f['tmp_name'], $n, 400, true );
		if ( $erreur ) {
			copro_message( $erreur );
			return;
		}
		copro_retirer_profil( $u->ID );
		update_user_meta( $u->ID, COPRO_PROFIL, $n );
		copro_fini( 'compte' );
	}
	$e = copro_saisie( 'exemple' );
	if ( ! isset( copro_profils_exemples()[ $e ] ) ) {
		copro_message( 'Choisissez une image, ou envoyez votre photo.' );
		return;
	}
	copro_retirer_profil( $u->ID );
	update_user_meta( $u->ID, COPRO_PROFIL, 'exemple:' . $e );
	copro_fini( 'compte' );
}
