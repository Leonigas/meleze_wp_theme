<?php
/**
 * Apparence > Personnaliser > Thème Calme.
 */
defined( 'ABSPATH' ) || exit;

function calme_choix_motif( $v ) {
	return in_array( $v, array( '', 'melezes', 'escalier', 'aucun' ), true ) ? $v : '';
}
function calme_choix_ouinon( $v ) {
	return in_array( (string) $v, array( '', '0', '1' ), true ) ? (string) $v : '';
}
function calme_date( $v ) {
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ) ? $v : '';
}
function calme_nombre( $v ) {
	return '' === $v ? '' : (string) min( 10, absint( $v ) );
}

function calme_choix_allure( $v ) {
	return in_array( $v, array( '', 'classique', 'teinte' ), true ) ? $v : '';
}
function calme_choix_teinte( $v ) {
	return in_array( (string) $v, array( '', '1', '2', '3' ), true ) ? (string) $v : '';
}

add_action( 'customize_register', function ( $wp ) {
	$wp->add_panel( 'calme', array( 'title' => 'Thème Calme', 'priority' => 20, 'description' => 'Un champ laissé vide reprend la valeur de l\'identité choisie.' ) );
	foreach ( array( 'identite' => 'Identité et couleurs', 'entete' => 'Nom et coordonnées', 'accueil' => 'Accueil', 'ag' => 'Prochaine assemblée', 'connexion' => 'Connexion', 'articles' => 'Articles' ) as $k => $t ) {
		$wp->add_section( 'calme_' . $k, array( 'title' => $t, 'panel' => 'calme' ) );
	}

	$wp->add_setting( 'identite', array( 'default' => calme_choix_identite( '' ), 'sanitize_callback' => 'calme_choix_identite' ) );
	$wp->add_control( 'identite', array( 'section' => 'calme_identite', 'label' => 'Identité du site', 'type' => 'radio', 'choices' => array_map( function ( $i ) { return $i['libelle']; }, calme_identites() ) ) );

	$wp->add_setting( 'allure', array( 'default' => '', 'sanitize_callback' => 'calme_choix_allure' ) );
	$wp->add_control( 'allure', array( 'section' => 'calme_identite', 'label' => 'Allure', 'type' => 'select', 'choices' => array( '' => 'Celle de l\'identité', 'classique' => 'Classique', 'teinte' => 'La teinte : les couleurs viennent de la photo d\'accueil' ) ) );
	$tirees = array();
	foreach ( calme_teintes() as $n => $c ) {
		$tirees[ $n ? (string) ( $n + 1 ) : '' ] = calme_nom_teinte( calme_rvb( $c ) ) . ( $n ? '' : ', la plus présente' );
	}
	$la_teinte = function () { return calme_est_teinte(); };
	$wp->add_setting( 'teinte', array( 'default' => '', 'sanitize_callback' => 'calme_choix_teinte' ) );
	$wp->add_control( 'teinte', array( 'section' => 'calme_identite', 'label' => 'Couleur tirée de la photo', 'description' => 'Après un changement de photo, publiez puis rouvrez cet écran pour voir les nouvelles couleurs.', 'type' => 'select', 'choices' => $tirees, 'active_callback' => $la_teinte ) );
	$wp->add_setting( 'dessin_auto', array( 'default' => '', 'sanitize_callback' => 'calme_choix_ouinon' ) );
	$wp->add_control( 'dessin_auto', array( 'section' => 'calme_identite', 'label' => 'Petit dessin sur les rubriques', 'type' => 'select', 'choices' => array( '' => 'Non', '1' => 'Oui, tiré de la photo d\'accueil' ), 'active_callback' => $la_teinte ) );
	$wp->add_setting( 'signer', array( 'default' => '', 'sanitize_callback' => 'calme_choix_ouinon' ) );
	$wp->add_control( 'signer', array( 'section' => 'calme_articles', 'label' => 'Prénom de l\'auteur sous les articles', 'type' => 'select', 'choices' => array( '' => 'Non', '1' => 'Oui' ), 'active_callback' => $la_teinte ) );

	foreach ( array( 'accent' => 'Couleur principale', 'fond' => 'Couleur du fond', 'repere' => 'Contour de l\'élément sélectionné' ) as $k => $t ) {
		$wp->add_setting( $k, array( 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ) );
		$wp->add_control( new WP_Customize_Color_Control( $wp, $k, array( 'section' => 'calme_identite', 'label' => $t ) ) );
	}
	$wp->add_setting( 'motif', array( 'default' => '', 'sanitize_callback' => 'calme_choix_motif' ) );
	$wp->add_control( 'motif', array( 'section' => 'calme_identite', 'label' => 'Motif', 'type' => 'select', 'choices' => array( '' => 'Celui de l\'identité', 'melezes' => 'Arbres', 'escalier' => 'Trait en escalier', 'aucun' => 'Aucun' ) ) );

	foreach ( array(
		'logo'            => array( 'entete', 'Logo' ),
		'photo'           => array( 'accueil', 'Grande photo' ),
		'photo_connexion' => array( 'connexion', 'Photo de la page de connexion' ),
		'dessin'          => array( 'identite', 'Votre propre dessin (PNG transparent), pour l\'allure « La teinte »' ),
	) as $k => $c ) {
		$wp->add_setting( $k, array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
		$wp->add_control( new WP_Customize_Image_Control( $wp, $k, array( 'section' => 'calme_' . $c[0], 'label' => $c[1] ) ) );
	}

	foreach ( array(
		'nom'          => array( 'entete', 'Nom du site dans l\'en-tête' ),
		'sous_titre'   => array( 'entete', 'Ligne sous le nom' ),
		'mail'         => array( 'entete', 'Adresse e-mail de contact (montrée seulement sans page Contact)' ),
		'ecrire'       => array( 'entete', 'Texte du bouton de contact' ),
		'pied'         => array( 'entete', 'Nom dans le pied de page' ),
		'cookies'      => array( 'entete', 'Phrase sur les cookies, dans le pied de page' ),
		'titre'        => array( 'accueil', 'Titre' ),
		'phrase'       => array( 'accueil', 'Phrase sous le titre' ),
		'photo_alt'    => array( 'accueil', 'Description de la photo' ),
		'photo_legende' => array( 'accueil', 'Légende de la photo : quand, et par qui ? (allure « La teinte »)' ),
		'mot'          => array( 'accueil', 'Mot du conseil, en grand (allure « La teinte »)' ),
		'mot_suite'    => array( 'accueil', 'Suite du mot, en plus petit' ),
		'mot_signature' => array( 'accueil', 'Qui signe ce mot ?' ),
		'ag_titre'     => array( 'ag', 'Titre de l\'encart' ),
		'ag_date'      => array( 'ag', 'Date et heure' ),
		'ag_lieu'      => array( 'ag', 'Lieu ou précision' ),
		'ag_lien'      => array( 'ag', 'Lien du bouton « Voir les informations »' ),
		'bienvenue'    => array( 'connexion', 'Phrase de bienvenue' ),
		'verification' => array( 'connexion', 'Texte sous « Première visite ? »' ),
	) as $k => $c ) {
		$s = 'mail' === $k ? 'sanitize_email' : ( 'ag_lien' === $k ? 'esc_url_raw' : 'sanitize_text_field' );
		$wp->add_setting( $k, array( 'default' => '', 'sanitize_callback' => $s ) );
		$wp->add_control( $k, array( 'section' => 'calme_' . $c[0], 'label' => $c[1], 'type' => 'text', 'input_attrs' => array( 'placeholder' => calme_identites()[ calme_identite() ][ $k ] ) ) );
	}

	$wp->add_setting( 'menu_public', array( 'default' => '', 'sanitize_callback' => 'calme_choix_ouinon' ) );
	$wp->add_control( 'menu_public', array( 'section' => 'calme_entete', 'label' => 'Menu et recherche visibles sans connexion', 'type' => 'select', 'choices' => array( '' => 'Selon l\'identité', '1' => 'Oui', '0' => 'Non, seulement pour les membres connectés' ) ) );
	$wp->add_setting( 'cookies_afficher', array( 'default' => '', 'sanitize_callback' => 'calme_choix_ouinon' ) );
	$wp->add_control( 'cookies_afficher', array( 'section' => 'calme_entete', 'label' => 'Afficher la phrase sur les cookies', 'description' => 'À masquer ou à corriger si une extension ajoute des cookies de suivi ou de publicité.', 'type' => 'select', 'choices' => array( '' => 'Oui', '0' => 'Non' ) ) );
	$wp->add_setting( 'ag_fin', array( 'default' => '', 'sanitize_callback' => 'calme_date' ) );
	$wp->add_control( 'ag_fin', array( 'section' => 'calme_ag', 'label' => 'Dernier jour d\'affichage', 'description' => 'L\'encart disparaît le lendemain.', 'type' => 'date' ) );
	$wp->add_setting( 'dernieres', array( 'default' => '', 'sanitize_callback' => 'calme_nombre' ) );
	$wp->add_control( 'dernieres', array( 'section' => 'calme_accueil', 'label' => 'Nombre de dernières publications', 'type' => 'number', 'input_attrs' => array( 'min' => 0, 'max' => 10 ) ) );
	$wp->add_setting( 'commentaires', array( 'default' => '', 'sanitize_callback' => 'calme_choix_ouinon' ) );
	$wp->add_control( 'commentaires', array( 'section' => 'calme_articles', 'label' => 'Commentaires sous les articles', 'type' => 'select', 'choices' => array( '' => 'Selon l\'identité', '1' => 'Oui', '0' => 'Non, un bouton de contact à la place' ) ) );
} );
