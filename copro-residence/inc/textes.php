<?php
/**
 * Contenu créé par l'assistant : rubriques, pages et textes légaux.
 */
defined( 'ABSPATH' ) || exit;

/** Rubriques proposées : nom, phrase de l'accueil, mot du lien, cochée au départ. */
function copro_rubriques() {
	return array(
		'informations'   => array( 'Informations', 'Clés, chauffage, déneigement, consignes', 'Voir', true ),
		'actualites'     => array( 'Actualités', 'Les nouvelles de la résidence', 'Lire', true ),
		'comptes-rendus' => array( 'Comptes rendus', 'Les réunions et les assemblées', 'Lire', true ),
		'reglements'     => array( 'Règlements', 'Règlement de copropriété et règles de vie', 'Lire', true ),
		'travaux'        => array( 'Travaux', 'Études, votes et chantiers', 'Voir', true ),
		'plans'          => array( 'Plans', 'Les plans de l\'immeuble', 'Voir', false ),
		'station'        => array( 'Vie de la station', 'Navettes, commerces, événements', 'Voir', false ),
	);
}

function copro_bloc( $texte, $titre = false ) {
	return $titre ? "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$texte</h2>\n<!-- /wp:heading -->\n\n" : "<!-- wp:paragraph -->\n<p>$texte</p>\n<!-- /wp:paragraph -->\n\n";
}

function copro_code( $code ) {
	return "<!-- wp:shortcode -->\n[$code]\n<!-- /wp:shortcode -->";
}

/** Valeur d'un réglage, ou un repère que l'état du site signale. */
function copro_valeur( $cle, $quoi ) {
	$v = trim( (string) copro_reglage( $cle ) );
	return '' !== $v ? esc_html( $v ) : '[à compléter : ' . $quoi . ']';
}

/** Pages du site : titre, contenu, visible sans connexion. */
function copro_pages() {
	return array(
		'connexion'                    => array( 'Se connecter', copro_code( 'copro_connexion' ), true ),
		'inscription'                  => array( 'Demander un accès', copro_code( 'copro_demande' ), true ),
		'mon-compte'                   => array( 'Mon compte', copro_code( 'copro_compte' ), false ),
		'contact'                      => array( 'Contact', copro_code( 'copro_contact' ), true ),
		'mentions-legales'             => array( 'Mentions légales', copro_texte_mentions(), true ),
		'politique-de-confidentialite' => array( 'Politique de confidentialité', copro_texte_confidentialite(), true ),
	);
}

function copro_texte_mentions() {
	return copro_bloc( 'Éditeur du site', true )
		. copro_bloc( copro_valeur( 'editeur', 'nom de l\'éditeur' ) . '<br>' . copro_valeur( 'adresse', 'adresse de l\'éditeur' ) . '<br>Téléphone : ' . copro_valeur( 'telephone', 'téléphone' ) . '<br>E-mail : ' . copro_valeur( 'mail', 'e-mail' ) )
		. copro_bloc( 'Directeur de la publication', true )
		. copro_bloc( copro_valeur( 'responsable', 'nom du responsable' ) )
		. copro_bloc( 'Hébergeur', true )
		. copro_bloc( copro_valeur( 'hebergeur', 'nom, adresse et téléphone de l\'hébergeur' ) )
		. copro_bloc( 'Contenus', true )
		. copro_bloc( 'Les documents de ce site sont destinés aux copropriétaires de la résidence. Merci de ne pas les diffuser sans accord.' );
}

function copro_texte_confidentialite() {
	$prive = copro_reglage( 'prive' );
	return copro_bloc( 'Cette page explique quelles données ce site utilise, pourquoi, et quels sont vos droits.' )
		. copro_bloc( 'Qui est responsable ?', true )
		. copro_bloc( copro_valeur( 'editeur', 'nom de l\'éditeur' ) . ', ' . copro_valeur( 'adresse', 'adresse de l\'éditeur' ) . '. Pour toute question : ' . copro_valeur( 'mail', 'e-mail' ) . '.' )
		. copro_bloc( 'Quelles données, et pourquoi ?', true )
		. copro_bloc( '<strong>Votre compte :</strong> nom, adresse e-mail, numéro de lot et date de dernière connexion. Ils servent à vérifier que vous êtes copropriétaire et à vous ouvrir l\'accès. Base légale : l\'intérêt légitime de l\'éditeur à réserver le site aux copropriétaires.' )
		. copro_bloc( '<strong>Vos messages :</strong> le formulaire de contact nous envoie un e-mail. Il sert à vous répondre et n\'est pas enregistré sur le site. Base légale : l\'intérêt légitime de l\'éditeur à répondre aux demandes.' )
		. ( copro_reglage( 'avis' ) ? copro_bloc( '<strong>Les nouvelles du site :</strong> vous recevez un e-mail à chaque nouvel article. Vous pouvez l\'arrêter à tout moment, par le lien en bas de l\'e-mail ou depuis « Mon compte ». Base légale : l\'intérêt légitime de l\'éditeur à informer les copropriétaires.' ) : '' )
		. copro_bloc( '<strong>Vos commentaires,</strong> si vous en publiez : ils sont ' . ( $prive ? 'visibles par les membres connectés' : 'visibles sur le site' ) . ', avec votre nom.' )
		. copro_bloc( 'Qui y a accès ?', true )
		. copro_bloc( 'Les personnes qui gèrent le site et l\'hébergeur, ainsi que le prestataire chargé de la maintenance pour les besoins techniques. Vos données ne sont ni vendues ni utilisées pour de la publicité.' )
		. copro_bloc( 'Combien de temps ?', true )
		. copro_bloc( 'Une demande d\'accès sans suite est supprimée après ' . COPRO_ATTENTE_JOURS . ' jours. Un compte est supprimé quand vous n\'êtes plus copropriétaire ou quand vous le demandez. Les comptes inutilisés depuis ' . COPRO_INACTIF_ANS . ' ans sont revus.' )
		. copro_bloc( 'Cookies', true )
		. copro_bloc( 'Le site utilise seulement les cookies nécessaires à la connexion. Il n\'y a ni publicité ni mesure d\'audience.' )
		. copro_bloc( 'Vos droits', true )
		. copro_bloc( 'Vous pouvez demander à consulter, corriger ou effacer vos données, à en limiter l\'usage ou vous y opposer. Depuis « Mon compte », vous pouvez demander une copie ou la suppression. Vous pouvez aussi nous écrire. Nous répondons en un mois. En cas de désaccord, vous pouvez saisir la <a href="https://www.cnil.fr/fr/plaintes">CNIL</a>.' );
}
