<?php
/**
 * Pages de connexion, d'inscription et de compte (Ultimate Member).
 * Le thème habille les formulaires de l'extension, il ne change pas leur fonctionnement.
 */
defined( 'ABSPATH' ) || exit;

/** Sépare le texte de la page et le formulaire. */
function calme_formulaire() {
	$c = apply_filters( 'the_content', get_the_content() );
	// L'info-bulle du champ devient une aide lisible sous l'intitulé.
	$c = preg_replace( '#<span class="um-tip[^"]*" title="([^"]*)">.*?</span>#s', '<span class="aide">$1</span>', $c );
	$i = strpos( $c, '<div class="um ' );
	if ( false === $i ) {
		return array( $c, '' );
	}
	$avant = preg_replace( '#<p[^>]*>\s*$#', '', substr( $c, 0, $i ) );
	$form  = preg_replace( '#\s*</p>\s*(<p[^>]*>\s*</p>\s*)*$#', '', substr( $c, $i ) );
	return array( $avant, $form );
}

function calme_bouton( $form, $texte ) {
	return preg_replace( '#(<input type="submit" value=")[^"]*(" class="um-button" id="um-submit-btn")#', '${1}' . esc_attr( $texte ) . '${2}', $form );
}

// Modèles d'e-mails : ceux du thème enfant s'ils existent pour cette identité, sinon ceux de l'extension.
add_filter( 'um_email_template_path', function ( $chemin, $slug ) {
	$f = get_stylesheet_directory() . '/emails/' . calme_identite() . '/' . sanitize_key( (string) $slug ) . '.html';
	return file_exists( $f ) ? $f : $chemin;
}, 30, 2 );
