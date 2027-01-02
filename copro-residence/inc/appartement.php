<?php
/**
 * Appartement obligatoire : un copropriétaire sans numéro est conduit à « Mon compte » pour le donner, puis à la page qu'il demandait.
 * Les gestionnaires et les administrateurs, qui peuvent ne rien posséder dans la résidence, ne sont pas concernés.
 */
defined( 'ABSPATH' ) || exit;

const COPRO_APPARTEMENT_REFUS = 'Vérifiez votre numéro d\'appartement : des chiffres, ou des chiffres et des lettres. Par exemple 01, A01 ou C101.';

/** Appartement à enregistrer, ou null si la saisie ne convient pas. Une saisie ancienne, dans un autre format, reste acceptée tant qu'elle n'est pas modifiée. */
function copro_appartement_saisi( $saisie, $id ) {
	$saisie = sanitize_text_field( $saisie );
	if ( '' === $saisie || copro_appartement_de( $id ) === $saisie ) {
		return $saisie;
	}
	$bon = copro_appartement( $saisie );
	return '' === $bon ? null : $bon;
}

function copro_appartement_manque( $u ) {
	return $u instanceof WP_User && array_intersect( array( 'copro_membre', 'copro_conseil' ), $u->roles ) && ! $u->has_cap( 'copro_gerer' ) && '' === trim( copro_appartement_de( $u->ID ) );
}

/** Page demandée avant le détour par « Mon compte ». */
function copro_appartement_retour() {
	return isset( $_GET['retour'] ) && is_string( $_GET['retour'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['retour'] ) ), '' ) : '';
}

// Après l'accès réservé (0) et les formulaires (1). Les pages ouvertes à tous, comme Contact ou la confidentialité, restent lisibles.
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() || is_feed() || is_robots() || is_favicon() || ! copro_appartement_manque( wp_get_current_user() ) ) {
		return;
	}
	$compte = get_page_by_path( 'mon-compte' );
	// Sans page où répondre, personne n'est bloqué.
	if ( ! $compte || 'publish' !== $compte->post_status || ! has_shortcode( $compte->post_content, 'copro_compte' ) || is_page( $compte->ID ) ) {
		return;
	}
	if ( is_singular() && ! is_front_page() && copro_est_public( get_queried_object_id() ) ) {
		return;
	}
	nocache_headers();
	wp_safe_redirect( add_query_arg( 'retour', rawurlencode( copro_adresse_actuelle() ), get_permalink( $compte ) ) );
	exit;
}, 2 );
