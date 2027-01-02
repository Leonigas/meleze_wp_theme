<?php
/**
 * Contenu créé par l'assistant : rubriques, pages et textes légaux.
 */
defined( 'ABSPATH' ) || exit;

const COPRO_TEXTE_PROFIL = '<strong>Votre photo de profil,</strong> si vous en ajoutez une : seules les personnes qui gèrent le site la voient, en plus de vous. Vous pouvez la changer ou la retirer à tout moment dans « Mon compte ». Base légale : votre consentement.';

/** Rubriques proposées : nom, phrase de l'accueil, mot du lien, cochée au départ. */
function copro_rubriques() {
	return array(
		'informations'   => array( 'Informations', 'Clés, eau, chauffage, entretien, sécurité', 'Voir', true ),
		'actualites'     => array( 'Actualités', 'Les nouvelles de la résidence', 'Lire', true ),
		'comptes-rendus' => array( 'Comptes rendus', 'Les réunions et les assemblées', 'Lire', true ),
		'reglements'     => array( 'Règlements', 'Règlement de copropriété et règles de vie', 'Lire', true ),
		'travaux'        => array( 'Travaux', 'Études, votes et chantiers', 'Voir', true ),
		'station'        => array( 'Vie de la station', 'Navettes, commerces, événements', 'Voir', true ),
		'assemblees'     => array( 'Assemblées générales', 'Convocations, pouvoirs et résultats des votes', 'Voir', false ),
		'budget'         => array( 'Budget et charges', 'Comptes, appels de charges et budget voté', 'Voir', false ),
		'plans'          => array( 'Plans', 'Les plans de l\'immeuble', 'Voir', false ),
		'statuts'        => array( 'Statuts', 'Les statuts de l\'association', 'Lire', false ),
		'nouveaux'       => array( 'Nouveaux copropriétaires', 'Les premières démarches', 'Lire', false ),
		'numeros-utiles' => array( 'Numéros utiles', 'Gardien, syndic, dépannage et urgences', 'Voir', false ),
		'securite'       => array( 'Sécurité', 'Incendie, accès et consignes d\'urgence', 'Lire', false ),
		'assurances'     => array( 'Assurances et sinistres', 'Que faire après un dégât des eaux', 'Lire', false ),
		'energie'        => array( 'Chauffage et énergie', 'Réglages, consommations et économies', 'Voir', false ),
		'dechets'        => array( 'Tri et déchets', 'Collecte, tri et encombrants', 'Voir', false ),
		'stationnement'  => array( 'Stationnement', 'Parkings, garages et recharge électrique', 'Voir', false ),
		'equipements'    => array( 'Équipements communs', 'Local à skis, laverie, ascenseur', 'Voir', false ),
		'location'       => array( 'Louer son appartement', 'Règles, démarches et accueil des vacanciers', 'Lire', false ),
		'transports'     => array( 'Venir et se déplacer', 'Routes, gares et état des cols', 'Voir', false ),
		'adresses'       => array( 'Bonnes adresses', 'Commerces, artisans et médecins', 'Voir', false ),
		'annonces'       => array( 'Petites annonces', 'Ventes, recherches et coups de main', 'Lire', false ),
		'photos'         => array( 'Photos', 'La résidence au fil des saisons', 'Voir', false ),
		'questions'      => array( 'Questions fréquentes', 'Les réponses aux questions courantes', 'Lire', false ),
		'archives'       => array( 'Archives', 'Les documents des années passées', 'Voir', false ),
	);
}

/** La rubrique existe déjà, comme catégorie ou comme page publiée écrite à la main (« Statuts », « Règlements »). */
function copro_rubrique_presente( $slug ) {
	$page = get_page_by_path( $slug );
	return get_category_by_slug( $slug ) || ( $page && 'publish' === $page->post_status );
}

function copro_bloc( $texte, $titre = false ) {
	return $titre ? "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$texte</h2>\n<!-- /wp:heading -->\n\n" : "<!-- wp:paragraph -->\n<p>$texte</p>\n<!-- /wp:paragraph -->\n\n";
}

function copro_code( $code ) {
	return "<!-- wp:shortcode -->\n[$code]\n<!-- /wp:shortcode -->";
}

/** Valeur d'un réglage, ou un repère que l'état du site signale. */
function copro_valeur( $cle, $quoi ) {
	$v = trim( (string) copro_coordonnee( $cle ) );
	return '' !== $v ? esc_html( $v ) : '[à compléter : ' . $quoi . ']';
}

/** Services dont la page n'est lisible que par le conseil. */
const COPRO_SERVICES_CONSEIL = array( 'contrats', 'decisions' );

/** Services au choix : titre de la page, phrase de l'accueil, mot du lien, intitulé dans l'assistant. */
function copro_services() {
	return array(
		'calendrier'   => array( 'Calendrier', 'Assemblées, travaux et dates utiles', 'Voir', 'Calendrier : les prochaines dates, aussi sur l\'accueil' ),
		'signalements' => array( 'Signalements', 'Signaler un problème et suivre sa réparation', 'Voir', 'Signalements : les copropriétaires signalent un problème, le conseil indique où il en est' ),
		'sondages'     => array( 'Sondages', 'Donner votre avis', 'Voir', 'Sondages : recueillir l\'avis des copropriétaires' ),
		'contrats'     => array( 'Contrats', 'Échéances et préavis, pour le conseil', 'Voir', 'Contrats, réservés au conseil : les échéances, avec un e-mail avant le dernier jour pour résilier' ),
		'decisions'    => array( 'Décisions', 'Le registre du conseil', 'Voir', 'Décisions, réservées au conseil : le registre de ce qui a été décidé, par qui et pour quand' ),
	);
}

/** Pages du site : titre, contenu, visible sans connexion. */
function copro_pages() {
	$services = array();
	foreach ( copro_services() as $s => $c ) {
		if ( copro_reglage( $s ) ) {
			$services[ $s ] = array( $c[0], copro_code( 'copro_' . $s ), false );
		}
	}
	return $services + array(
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
		. copro_bloc( '<strong>Votre compte :</strong> nom, adresse e-mail, numéro d\'appartement et date de dernière connexion. Ils servent à vérifier que vous êtes copropriétaire et à vous ouvrir l\'accès. Base légale : l\'intérêt légitime de l\'éditeur à réserver le site aux copropriétaires.' )
		. copro_bloc( COPRO_TEXTE_PROFIL )
		. copro_bloc( '<strong>Vos messages :</strong> le formulaire de contact nous envoie un e-mail. Il sert à vous répondre et n\'est pas enregistré sur le site. Base légale : l\'intérêt légitime de l\'éditeur à répondre aux demandes.' )
		. ( copro_reglage( 'avis' ) ? copro_bloc( '<strong>Les nouvelles du site :</strong> vous recevez un e-mail à chaque nouvel article ou sondage. Vous pouvez l\'arrêter à tout moment, par le lien en bas de l\'e-mail ou depuis « Mon compte ». Base légale : l\'intérêt légitime de l\'éditeur à informer les copropriétaires.' ) : '' )
		. ( copro_reglage( 'signalements' ) ? copro_bloc( '<strong>Vos signalements :</strong> le texte et la photo sont visibles par les membres connectés. Votre nom n\'est visible que par le conseil et les personnes qui gèrent le site. Il est retiré ' . COPRO_SIGNALEMENT_MOIS . ' mois après la résolution. Base légale : l\'intérêt légitime de l\'éditeur à suivre l\'entretien de la résidence.' ) : '' )
		. ( copro_reglage( 'sondages' ) ? copro_bloc( '<strong>Vos réponses aux sondages :</strong> le site affiche seulement les totaux. Il garde le lien entre votre compte et votre réponse pour éviter les doubles votes et vous permettre de la changer. Ce lien est supprimé avec votre compte. Base légale : l\'intérêt légitime de l\'éditeur à recueillir l\'avis des copropriétaires.' ) : '' )
		. ( copro_reglage( 'contrats' ) || copro_reglage( 'decisions' ) ? copro_bloc( '<strong>Le suivi du conseil :</strong> ses contrats et son registre des décisions peuvent citer le nom d\'un prestataire ou d\'une personne chargée d\'un dossier. Seuls le conseil et les personnes qui gèrent le site les lisent. Ces fiches sont gardées tant qu\'elles servent à la gestion de la résidence. Base légale : l\'intérêt légitime de l\'éditeur à garder la mémoire des décisions et des contrats.' ) : '' )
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
