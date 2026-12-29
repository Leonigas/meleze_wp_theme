<?php
/**
 * Contrats de la résidence, réservés au conseil : échéance, préavis, coût, et un e-mail avant le dernier jour pour résilier.
 */
defined( 'ABSPATH' ) || exit;

const COPRO_RENOUVELLEMENTS = array( 0 => 'Il s\'arrête', 12 => 'Il se renouvelle seul pour 1 an', 24 => 'Il se renouvelle seul pour 2 ans', 36 => 'Il se renouvelle seul pour 3 ans' );
const COPRO_RAPPELS         = array( 15 => '15 jours avant', 30 => '1 mois avant', 60 => '2 mois avant', 90 => '3 mois avant' );
const COPRO_PREAVIS_MAX     = 6; // Mois. Toujours plus court qu'un renouvellement.

add_action( 'init', function () {
	if ( copro_reglage( 'contrats' ) ) {
		register_post_type( 'copro_contrat', array( 'labels' => array( 'name' => 'Contrats' ), 'public' => false, 'supports' => array( 'title', 'editor' ), 'delete_with_user' => false ) );
	}
} );

/**
 * Où en est un contrat. L'échéance d'un contrat qui se renouvelle avance toute seule.
 * etat : libre (sans échéance), tranquille, bientot (rappel), depasse (trop tard pour résilier), termine.
 */
function copro_contrat_dates( $id, $jour = '' ) {
	$jour    = $jour ? $jour : wp_date( 'Y-m-d' );
	$depart  = (string) get_post_meta( $id, '_copro_echeance', true );
	$renouv  = (int) get_post_meta( $id, '_copro_renouvellement', true );
	$preavis = $renouv ? (int) get_post_meta( $id, '_copro_preavis', true ) : 0;
	if ( ! copro_jour_bon( $depart ) ) {
		return array( 'etat' => 'libre', 'echeance' => '', 'limite' => '', 'renouvellement' => $renouv );
	}
	$fin = $depart;
	for ( $n = 1; $renouv && $fin < $jour && $n < 200; $n++ ) {
		$fin = copro_mois_apres( $depart, $n * $renouv ); // Depuis la date de départ : le 31 ne glisse pas vers le 28.
	}
	$limite = copro_mois_apres( $fin, -$preavis );
	$rappel = gmdate( 'Y-m-d', strtotime( $limite . ' 12:00 UTC' ) - max( 1, (int) get_post_meta( $id, '_copro_rappel', true ) ) * DAY_IN_SECONDS );
	$etat   = $fin < $jour ? 'termine' : ( $limite < $jour ? 'depasse' : ( $rappel <= $jour ? 'bientot' : 'tranquille' ) );
	return array( 'etat' => $etat, 'echeance' => $fin, 'limite' => $limite, 'renouvellement' => $renouv );
}

/** Tous les contrats, la date la plus proche d'abord : [article, dates]. */
function copro_contrats() {
	if ( ! copro_reglage( 'contrats' ) ) {
		return array();
	}
	$l = array_map( function ( $p ) {
		return array( $p, copro_contrat_dates( $p->ID ) );
	}, get_posts( array( 'post_type' => 'copro_contrat', 'post_status' => 'private', 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC' ) ) );
	usort( $l, function ( $a, $b ) {
		$cle = function ( $x ) {
			return $x[1]['echeance'] ? ( 'depasse' === $x[1]['etat'] ? $x[1]['echeance'] : $x[1]['limite'] ) : '9999';
		};
		return strcmp( $cle( $a ), $cle( $b ) );
	} );
	return $l;
}

/** Ce qui se passe à l'échéance, en une phrase. */
function copro_contrat_suite( $d ) {
	if ( ! $d['echeance'] ) {
		return 'Sans échéance indiquée.';
	}
	$jour = copro_jour_court( $d['echeance'] );
	if ( ! $d['renouvellement'] ) {
		return ( 'termine' === $d['etat'] ? 'Terminé depuis le ' : 'S\'arrête le ' ) . $jour . '.';
	}
	$ans = intdiv( $d['renouvellement'], 12 );
	return 'Se renouvelle le ' . $jour . ' pour ' . $ans . ' an' . ( $ans > 1 ? 's' : '' ) . '.';
}

/* E-mail de rappel, par la tâche quotidienne */

/** L'adresse de contact du site, les membres du conseil et les gestionnaires : adresse => prénom. Une adresse ne reçoit qu'un message. */
function copro_rappel_destinataires() {
	$l = array( strtolower( copro_reglage( 'mail' ) ) => '' );
	foreach ( get_users( array( 'role__in' => array( 'copro_conseil', 'copro_gestionnaire' ) ) ) as $u ) {
		$l[ strtolower( $u->user_email ) ] = $u->first_name ? $u->first_name : $u->display_name;
	}
	return array_filter( $l, 'is_email', ARRAY_FILTER_USE_KEY );
}

add_action( 'copro_menage', 'copro_rappeler_contrats' );
function copro_rappeler_contrats() {
	$dus = array_filter( copro_contrats(), function ( $c ) {
		// Un seul rappel par échéance. « depasse » compte aussi : un site sans visite a pu manquer le bon jour.
		return in_array( $c[1]['etat'], array( 'bientot', 'depasse' ), true ) && get_post_meta( $c[0]->ID, '_copro_rappele', true ) !== $c[1]['limite'] && ! get_post_meta( $c[0]->ID, '_copro_exemple', true );
	} );
	if ( ! $dus ) {
		return;
	}
	$page  = home_url( user_trailingslashit( '/contrats' ) ); // Écrite à la main : sans compte, WordPress ne donne que l'adresse « ?page_id= » d'une page privée.
	$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$texte = '';
	foreach ( $dus as list( $p, $d ) ) {
		update_post_meta( $p->ID, '_copro_rappele', $d['limite'] ); // Noté avant l'envoi : jamais deux fois.
		$qui    = get_post_meta( $p->ID, '_copro_prestataire', true );
		$cout   = get_post_meta( $p->ID, '_copro_cout', true );
		$texte .= "\n\n" . $p->post_title . ( $qui ? " ($qui)" : '' ) . "\n" . copro_contrat_suite( $d )
			. ( $d['renouvellement'] ? ( 'depasse' === $d['etat'] ? "\nLe dernier jour pour résilier était le " : "\nDernier jour pour résilier : le " ) . copro_jour_court( $d['limite'] ) . '.' : '' )
			. ( '' !== $cout ? "\nCoût : " . copro_euros( $cout ) . ' par an.' : '' ) . "\n" . add_query_arg( 'contrat', $p->ID, $page );
	}
	$un    = 1 === count( $dus ) ? reset( $dus )[0]->post_title : '';
	$envoi = 0;
	foreach ( copro_rappel_destinataires() as $mail => $nom ) {
		$envoi += wp_mail( $mail, "[$site] " . ( $un ? 'Contrat à revoir : ' . $un : count( $dus ) . ' contrats à revoir' ), 'Bonjour' . ( $nom ? " $nom" : '' ) . ",\n\n" . ( $un ? 'Un contrat de la résidence arrive à échéance.' : 'Des contrats de la résidence arrivent à échéance.' ) . $texte . "\n\nPour résilier, comptez aussi le délai du courrier.\n\nCe rappel est envoyé au conseil et aux personnes qui gèrent le site.\n\n$site" ) ? 1 : 0;
	}
	if ( ! $envoi ) {
		foreach ( $dus as $c ) {
			delete_post_meta( $c[0]->ID, '_copro_rappele' ); // Rien n'est parti : nouvel essai demain.
		}
	}
}

/* Page du site */
add_shortcode( 'copro_contrats', function () {
	if ( ! copro_reglage( 'contrats' ) || ! copro_est_conseil() ) {
		return '';
	}
	$page = get_permalink();
	if ( isset( $_GET['ajouter'] ) ) {
		return copro_vue_contrat_saisie( null, $page );
	}
	if ( isset( $_GET['contrat'] ) ) {
		$p = copro_fiche( 'copro_contrat', absint( $_GET['contrat'] ) );
		if ( ! $p ) {
			return '<p>Ce contrat n\'existe plus.</p><p><a href="' . esc_url( $page ) . '">Voir les contrats</a></p>';
		}
		return isset( $_GET['modifier'] ) ? copro_vue_contrat_saisie( $p, $page ) : copro_vue_contrat( $p, $page );
	}
	$finis = array();
	$cours = array();
	foreach ( copro_contrats() as $c ) {
		'termine' === $c[1]['etat'] ? $finis[] = $c : $cours[] = $c;
	}
	return '<div class="copro-form">' . copro_fiche_message() . '<p>Les contrats de la résidence et leurs échéances. Un e-mail part avant le dernier jour pour résilier. Seul le conseil voit cette page.</p><p><a class="btn" href="' . esc_url( add_query_arg( 'ajouter', 1, $page ) ) . '">Ajouter un contrat</a></p>'
		. ( $cours ? copro_tableau_contrats( $cours, $page, true ) : '<p>Aucun contrat en cours.</p>' )
		. ( $finis ? '<details class="copro-plus"><summary>Contrats terminés (' . count( $finis ) . ')</summary>' . copro_tableau_contrats( $finis, $page ) . '</details>' : '' ) . '</div>';
} );

function copro_contrat_badge( $d ) {
	return array( 'bientot' => '<span class="copro-etat nouveau">À revoir</span>', 'depasse' => '<span class="copro-etat">Préavis dépassé</span>' )[ $d['etat'] ] ?? '';
}

function copro_tableau_contrats( $l, $page, $total = false ) {
	$o     = '<table class="copro-tableau"><thead><tr><th>Contrat</th><th>À l\'échéance</th><th>Dernier jour pour résilier</th><th class="nombre">Coût par an</th></tr></thead><tbody>';
	$somme = 0;
	$sans  = 0;
	foreach ( $l as list( $p, $d ) ) {
		$qui   = get_post_meta( $p->ID, '_copro_prestataire', true );
		$cout  = get_post_meta( $p->ID, '_copro_cout', true );
		$somme += (float) $cout;
		$sans  += '' === $cout ? 1 : 0;
		$o     .= '<tr><td><b><a href="' . esc_url( add_query_arg( 'contrat', $p->ID, $page ) ) . '">' . esc_html( $p->post_title ) . '</a></b>' . ( $qui ? '<span>' . esc_html( $qui ) . '</span>' : '' ) . '</td><td>' . esc_html( copro_contrat_suite( $d ) ) . '</td><td' . ( $d['renouvellement'] && $d['limite'] ? ' data-nom="Dernier jour pour résilier"' : ( copro_contrat_badge( $d ) ? '' : ' class="sans-objet"' ) ) . '>' . ( $d['renouvellement'] && $d['limite'] ? esc_html( copro_jour_court( $d['limite'] ) ) : '<span class="sans-objet" aria-label="Sans objet">-</span>' ) . copro_contrat_badge( $d ) . '</td><td class="nombre" data-nom="Coût par an">' . ( '' === $cout ? 'Non indiqué' : esc_html( copro_euros( $cout ) ) ) . '</td></tr>';
	}
	return $o . '</tbody>' . ( $total && $somme ? '<tfoot><tr><td colspan="3">Total par an' . ( $sans ? ', sans les contrats au coût non indiqué' : '' ) . '</td><td class="nombre">' . esc_html( copro_euros( $somme ) ) . '</td></tr></tfoot>' : '' ) . '</table>';
}

function copro_vue_contrat( $p, $page ) {
	$d    = copro_contrat_dates( $p->ID );
	$cout = get_post_meta( $p->ID, '_copro_cout', true );
	$l    = array(
		'Prestataire'                => esc_html( get_post_meta( $p->ID, '_copro_prestataire', true ) ),
		'Contact'                    => make_clickable( esc_html( get_post_meta( $p->ID, '_copro_contact', true ) ) ),
		'Coût par an'                => '' === $cout ? '' : esc_html( copro_euros( $cout ) ),
		'À l\'échéance'              => esc_html( copro_contrat_suite( $d ) ),
		'Dernier jour pour résilier' => $d['renouvellement'] && $d['limite'] ? esc_html( copro_jour_court( $d['limite'] ) ) . ' ' . copro_contrat_badge( $d ) : '',
		'Rappel par e-mail'          => $d['echeance'] && 'termine' !== $d['etat'] ? esc_html( COPRO_RAPPELS[ (int) get_post_meta( $p->ID, '_copro_rappel', true ) ] ?? '' ) : '',
	);
	$o = '<div class="copro-form"><p><a href="' . esc_url( $page ) . '">Revenir aux contrats</a></p><h2>' . esc_html( $p->post_title ) . '</h2><dl class="copro-fiche">';
	foreach ( array_filter( $l ) as $k => $v ) {
		$o .= '<div><dt>' . esc_html( $k ) . '</dt><dd>' . $v . '</dd></div>';
	}
	return $o . '</dl>' . ( $p->post_content ? wpautop( make_clickable( esc_html( $p->post_content ) ) ) : '' ) . '<p class="aide">Fiche modifiée le ' . esc_html( get_the_modified_date( 'j F Y', $p ) ) . '.</p>'
		. '<p><a class="btn" href="' . esc_url( add_query_arg( array( 'contrat' => $p->ID, 'modifier' => 1 ), $page ) ) . '">Modifier</a></p></div>';
}

function copro_vue_contrat_saisie( $p, $page ) {
	$id  = $p ? $p->ID : 0;
	$v   = function ( $k, $defaut = '' ) use ( $id ) {
		return $id ? (string) get_post_meta( $id, '_copro_' . $k, true ) : $defaut;
	};
	$ici = add_query_arg( $id ? array( 'contrat' => $id, 'modifier' => 1 ) : array( 'ajouter' => 1 ), $page );
	return '<div class="copro-form"><p><a href="' . esc_url( $id ? add_query_arg( 'contrat', $id, $page ) : $page ) . '">Revenir ' . ( $id ? 'au contrat' : 'aux contrats' ) . '</a></p><h2>' . ( $id ? 'Modifier le contrat' : 'Ajouter un contrat' ) . '</h2>' . copro_message()
		. copro_fiche_debut( 'contrat', $id, $ici )
		. copro_champ( 'titre', 'Quel contrat ?', array( 'aide' => 'Par exemple « Entretien de l\'ascenseur ».', 'valeur' => $p ? $p->post_title : '' ) )
		. '<div class="duo">' . copro_champ( 'prestataire', 'Prestataire', array( 'requis' => false, 'valeur' => $v( 'prestataire' ) ) )
		. copro_champ( 'contact', 'Téléphone ou e-mail', array( 'requis' => false, 'valeur' => $v( 'contact' ), 'max' => 200 ) ) . '</div>'
		. '<div class="duo">' . copro_champ( 'cout', 'Coût par an, en euros TTC', array( 'requis' => false, 'valeur' => str_replace( '.', ',', $v( 'cout' ) ), 'max' => 20 ) )
		. copro_champ( 'echeance', 'Prochaine échéance', array( 'type' => 'date', 'requis' => false, 'valeur' => $id ? copro_contrat_dates( $id )['echeance'] : '' ) ) . '</div>'
		. copro_choix( 'renouvellement', 'Que se passe-t-il à l\'échéance ?', COPRO_RENOUVELLEMENTS, $v( 'renouvellement', '12' ), 'Contrat résilié ? Choisissez « Il s\'arrête ».' )
		. copro_choix( 'preavis', 'Préavis pour résilier', array( 0 => 'Aucun' ) + array_combine( range( 1, COPRO_PREAVIS_MAX ), array_map( function ( $n ) {
			return $n . ' mois';
		}, range( 1, COPRO_PREAVIS_MAX ) ) ), $v( 'preavis', '3' ), 'Il est écrit dans le contrat. Il ne compte pas si le contrat s\'arrête tout seul.' )
		. copro_choix( 'rappel', 'Quand prévenir le conseil par e-mail ?', COPRO_RAPPELS, $v( 'rappel', '60' ), 'Avant le dernier jour pour résilier, ou avant la fin si le contrat s\'arrête. Sans échéance, aucun rappel ne part.' )
		. copro_champ( 'texte', 'Notes', array( 'type' => 'zone', 'requis' => false, 'valeur' => $p ? $p->post_content : '', 'max' => 5000, 'aide' => 'Numéro du contrat, ce qu\'il couvre, où se trouve l\'original.' ) )
		. '<button class="btn" type="submit">Enregistrer</button></form>'
		. ( $id ? copro_fiche_debut( 'contrat', $id, $ici, 'supprimer' ) . '<button class="btn clair" type="submit">Supprimer ce contrat</button></form>' : '' ) . '</div>';
}

function copro_traiter_contrat() {
	if ( ! copro_reglage( 'contrats' ) ) {
		return;
	}
	list( $bon, $p ) = copro_fiche_envoyee( 'contrat' );
	if ( ! $bon ) {
		return;
	}
	$ligne    = function ( $k, $max = 120 ) {
		return mb_substr( sanitize_text_field( copro_saisie( $k ) ), 0, $max );
	};
	$titre    = $ligne( 'titre' );
	$cout     = copro_montant( copro_saisie( 'cout' ) );
	$echeance = copro_saisie( 'echeance' );
	$renouv   = (int) copro_saisie( 'renouvellement' );
	$preavis  = (int) copro_saisie( 'preavis' );
	$rappel   = (int) copro_saisie( 'rappel' );
	if ( ! $titre ) {
		copro_message( 'Indiquez de quel contrat il s\'agit.' );
	} elseif ( null === $cout ) {
		copro_message( 'Vérifiez le coût : un montant en euros, par exemple 1 250 ou 1250,50.' );
	} elseif ( $echeance && ( ! copro_jour_bon( $echeance ) || $echeance < '1950' || $echeance > '2150' ) ) {
		copro_message( 'Vérifiez la date d\'échéance.' );
	} elseif ( ! isset( COPRO_RENOUVELLEMENTS[ $renouv ], COPRO_RAPPELS[ $rappel ] ) || $preavis < 0 || $preavis > COPRO_PREAVIS_MAX ) {
		copro_message( 'Vérifiez le renouvellement, le préavis et le rappel.' );
	} else {
		$id = copro_noter_fiche( 'copro_contrat', $p ? $p->ID : 0, $titre, mb_substr( sanitize_textarea_field( copro_saisie( 'texte' ) ), 0, 5000 ), array(
			'prestataire'    => $ligne( 'prestataire' ),
			'contact'        => $ligne( 'contact', 200 ),
			'cout'           => $cout,
			'echeance'       => $echeance,
			'renouvellement' => $renouv,
			'preavis'        => $preavis,
			'rappel'         => $rappel,
		) );
		$id ? copro_fini( 'note' ) : copro_message( 'Le contrat n\'a pas pu être enregistré. Réessayez plus tard.' );
	}
}

// Accueil du conseil : les contrats à revoir maintenant. L'e-mail peut se perdre, pas cet encart.
add_action( 'calme_accueil', function () {
	$page = copro_est_conseil() ? copro_page( 'contrats' ) : '';
	$l    = $page ? array_filter( copro_contrats(), function ( $c ) {
		return 'bientot' === $c[1]['etat'];
	} ) : array();
	if ( ! $l ) {
		return;
	}
	echo '<section class="bloc copro-form"><h2>Contrats à revoir</h2><ul class="copro-liste">';
	foreach ( $l as list( $p, $d ) ) {
		echo '<li><span class="copro-quand">' . esc_html( ( $d['renouvellement'] ? 'Dernier jour pour résilier : le ' : 'S\'arrête le ' ) . copro_jour_court( $d['limite'] ) ) . '</span><b><a href="' . esc_url( add_query_arg( 'contrat', $p->ID, $page ) ) . '">' . esc_html( $p->post_title ) . '</a></b><span class="copro-etat">Conseil seulement</span></li>';
	}
	echo '</ul></section>';
}, 15 );
