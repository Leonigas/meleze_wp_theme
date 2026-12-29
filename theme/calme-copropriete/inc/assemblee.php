<?php
/**
 * L'assemblée générale sur l'accueil de « La teinte » : la prochaine, tirée du calendrier, et le compte rendu de la dernière.
 * Ce qui est écrit dans Personnaliser > Prochaine assemblée passe toujours avant.
 */
defined( 'ABSPATH' ) || exit;

function calme_parle_ag( $titre ) {
	return (bool) preg_match( '/assembl[ée]es? g[ée]n[ée]rales?|\bag\b/u', preg_replace( '/\s+/u', ' ', mb_strtolower( $titre ) ) );
}

/** Dernier article qui parle d'une assemblée : sa convocation ($avant) ou son compte rendu. */
function calme_article_ag( $avant ) {
	foreach ( get_posts( array( 'numberposts' => 80, 'post_status' => apply_filters( 'calme_statuts', 'publish' ), 'suppress_filters' => false, 'date_query' => array( array( 'after' => $avant ? '3 months ago' : '18 months ago' ) ) ) ) as $p ) {
		$convoque = (bool) preg_match( '/convocation|ordre du jour|pouvoir|date de|prochaine/iu', $p->post_title );
		// Un compte rendu : dans une rubrique de comptes rendus, ou dit par le titre.
		$rendu = preg_match( '/compte[s]?[ -]rendu|proc[èe]s[ -]verbal|\bPV\b|r[ée]sultat/iu', $p->post_title . ' ' . implode( ' ', wp_list_pluck( get_the_category( $p->ID ), 'name' ) ) );
		if ( calme_parle_ag( $p->post_title ) && ( $avant ? $convoque : $rendu && ! $convoque ) ) {
			return $p;
		}
	}
	return null;
}

/** array( titre, date, lieu, adresse, texte du lien, adresse du dernier compte rendu ) ou null. */
function calme_ag() {
	$rendu = calme_article_ag( false );
	$lien  = $rendu ? get_permalink( $rendu ) : '';
	$ecrite = calme( 'ag_date' ) && ( ! calme( 'ag_fin' ) || wp_date( 'Y-m-d' ) <= calme( 'ag_fin' ) ) ? array( calme( 'ag_titre' ), calme( 'ag_date' ), calme( 'ag_lieu' ), calme( 'ag_lien' ), 'Voir les informations', $lien === calme( 'ag_lien' ) ? '' : $lien ) : null;
	// « Date à venir » laisse passer une vraie date du calendrier.
	if ( $ecrite && preg_match( '/\d/', $ecrite[1] ) ) {
		return $ecrite;
	}
	foreach ( function_exists( 'copro_dates' ) && function_exists( 'copro_date_quand' ) ? copro_dates( false, 50 ) : array() as $d ) {
		if ( 'publish' !== $d->post_status || ! calme_parle_ag( $d->post_title ) ) {
			continue;
		}
		$convocation = calme_article_ag( true );
		$page        = calme_page( 'calendrier' );
		return array(
			'Prochaine assemblée générale',
			copro_date_quand( $d ),
			(string) get_post_meta( $d->ID, '_copro_lieu', true ),
			$convocation ? get_permalink( $convocation ) : ( $page ? add_query_arg( 'mois', substr( (string) get_post_meta( $d->ID, '_copro_debut', true ), 0, 7 ), $page ) . '#date-' . $d->ID : '' ),
			$convocation ? 'Lire la convocation' : 'Voir les informations',
			$lien,
		);
	}
	return $ecrite ? $ecrite : ( $rendu ? array( 'Dernière assemblée générale', wp_strip_all_tags( get_the_title( $rendu ) ), '', $lien, 'Lire le compte rendu', '' ) : null );
}
