<?php
/**
 * Pages réservées au conseil (contrats, décisions) : ce que les deux registres partagent.
 * Le conseil remplit tout sur le site, sans passer par l'administration.
 */
defined( 'ABSPATH' ) || exit;

// Une page réservée au conseil n'apparaît dans le menu et sur l'accueil que pour lui. L'administration garde le menu entier.
add_filter( 'wp_get_nav_menu_items', function ( $entrees ) {
	return is_admin() || copro_est_conseil() ? $entrees : array_values( array_filter( $entrees, function ( $e ) {
		return 'post_type' !== $e->type || 'private' !== get_post_status( (int) $e->object_id );
	} ) );
} );

function copro_jour_bon( $j ) {
	$d = DateTime::createFromFormat( 'Y-m-d', (string) $j );
	return $d && $d->format( 'Y-m-d' ) === $j;
}

/** « 1er août 2026 » */
function copro_jour_court( $jour ) {
	return explode( ' ', copro_jour( $jour ), 2 )[1];
}

/** Même jour, $n mois plus tard (ou plus tôt). Le 31 devient le dernier jour d'un mois plus court. */
function copro_mois_apres( $jour, $n ) {
	list( $a, $m, $j ) = array_map( 'intval', explode( '-', $jour ) );
	$t = $a * 12 + $m - 1 + $n;
	$a = intdiv( $t, 12 );
	$m = $t % 12 + 1;
	return sprintf( '%04d-%02d-%02d', $a, $m, min( $j, (int) gmdate( 't', gmmktime( 0, 0, 0, $m, 1, $a ) ) ) );
}

/** Montant saisi à la française. Renvoie « 1250.5 », une chaîne vide si rien n'est saisi, ou null s'il est illisible. */
function copro_montant( $saisie ) {
	$s = preg_replace( '/[\s\x{00A0}\x{202F}€]+/u', '', (string) $saisie );
	if ( '' === $s ) {
		return '';
	}
	$s = false !== strpos( $s, ',' ) || preg_match( '/^\d{1,3}(\.\d{3})+$/', $s ) ? str_replace( ',', '.', str_replace( '.', '', $s ) ) : $s;
	return preg_match( '/^\d{1,9}(\.\d{1,2})?$/', $s ) ? $s : null;
}

function copro_euros( $n ) {
	$n = round( (float) $n, 2 );
	return number_format( $n, floor( $n ) === $n ? 0 : 2, ',', "\u{00A0}" ) . "\u{00A0}€";
}

/** Liste de choix d'un formulaire. */
function copro_choix( $nom, $titre, $choix, $valeur, $aide = '' ) {
	$valeur = copro_saisie( $nom, (string) $valeur );
	$o      = '<label for="copro-' . $nom . '">' . esc_html( $titre ) . ( $aide ? '<span class="aide">' . esc_html( $aide ) . '</span>' : '' ) . '<select id="copro-' . $nom . '" name="' . $nom . '">';
	foreach ( $choix as $k => $t ) {
		$o .= '<option value="' . esc_attr( $k ) . '"' . selected( $valeur, (string) $k, false ) . '>' . esc_html( $t ) . '</option>';
	}
	return $o . '</select></label>';
}

/** Fiche d'un registre, ou null. */
function copro_fiche( $type, $id ) {
	$p = $id ? get_post( $id ) : null;
	return $p && $type === $p->post_type && 'private' === $p->post_status ? $p : null;
}

/** Enregistre une fiche et ses champs. Renvoie son numéro, ou 0. */
function copro_noter_fiche( $type, $id, $titre, $texte, $champs ) {
	$id = (int) wp_insert_post( wp_slash( ( $id ? array( 'ID' => $id ) : array( 'post_author' => 0 ) ) + array( 'post_type' => $type, 'post_status' => 'private', 'post_title' => $titre, 'post_content' => $texte ) ) );
	foreach ( $id ? $champs : array() as $k => $v ) {
		update_post_meta( $id, '_copro_' . $k, wp_slash( $v ) );
	}
	return $id;
}

/** Début du formulaire d'une fiche. $faire : « supprimer », ou vide pour enregistrer. */
function copro_fiche_debut( $quoi, $id, $adresse, $faire = '' ) {
	return '<form class="pile" method="post" action="' . esc_url( $adresse ) . '"' . ( $faire ? ' onsubmit="return confirm(\'Supprimer définitivement cette fiche ?\')"' : '' ) . '>' . wp_nonce_field( 'copro_' . $quoi . '_' . (int) $id, '_wpnonce', true, false )
		. '<input type="hidden" name="copro_form" value="' . esc_attr( $quoi ) . '"><input type="hidden" name="fiche" value="' . (int) $id . '">' . ( $faire ? '<input type="hidden" name="faire" value="' . esc_attr( $faire ) . '">' : '' );
}

/** Contrôles communs à un envoi : [bon, fiche ou null]. Supprime la fiche si c'est demandé. */
function copro_fiche_envoyee( $quoi ) {
	$id = (int) copro_saisie( 'fiche' );
	$p  = copro_fiche( 'copro_' . $quoi, $id );
	if ( ! wp_verify_nonce( sanitize_key( copro_saisie( '_wpnonce' ) ), 'copro_' . $quoi . '_' . $id ) ) {
		copro_message( 'La page a expiré. Renvoyez le formulaire.' );
		return array( false, null );
	}
	if ( $id && ! $p ) {
		copro_message( 'Cette fiche n\'existe plus.' );
		return array( false, null );
	}
	if ( $p && 'supprimer' === copro_saisie( 'faire' ) ) {
		wp_delete_post( $p->ID, true );
		copro_fini( 'supprime' );
	}
	return array( true, $p );
}

/** Message affiché après un envoi réussi. */
function copro_fiche_message() {
	$dits  = array( 'note' => 'La fiche est enregistrée.', 'supprime' => 'La fiche est supprimée.' );
	$envoi = copro_envoi();
	if ( isset( $dits[ $envoi ] ) ) {
		copro_message( $dits[ $envoi ], true );
	}
	return copro_message();
}
