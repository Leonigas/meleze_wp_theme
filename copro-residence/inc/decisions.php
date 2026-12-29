<?php
/**
 * Registre des décisions, réservé au conseil : ce qui a été décidé, quand, par qui, et ce qu'il reste à faire.
 */
defined( 'ABSPATH' ) || exit;

const COPRO_DECIDEURS       = array( 'conseil' => 'Le conseil', 'assemblee' => 'L\'assemblée générale' );
const COPRO_DECISIONS_ETATS = array( 'afaire' => 'À faire', 'encours' => 'En cours', 'fait' => 'Fait', 'aucun' => 'Rien à faire' );

add_action( 'init', function () {
	if ( copro_reglage( 'decisions' ) ) {
		register_post_type( 'copro_decision', array( 'labels' => array( 'name' => 'Décisions' ), 'public' => false, 'supports' => array( 'title', 'editor' ), 'delete_with_user' => false ) );
	}
} );

/** Décisions, la plus récente d'abord. $mots : tous doivent s'y trouver, sans tenir compte des accents. $reste : seulement ce qui n'est pas fini. */
function copro_decisions( $mots = '', $reste = false ) {
	$simple = function ( $t ) {
		return strtolower( remove_accents( $t ) );
	};
	$mots   = array_filter( preg_split( '/\s+/u', $simple( $mots ) ), 'strlen' );
	$l      = array_filter( get_posts( array( 'post_type' => 'copro_decision', 'post_status' => 'private', 'numberposts' => -1 ) ), function ( $p ) use ( $mots, $reste, $simple ) {
		if ( $reste && ! in_array( get_post_meta( $p->ID, '_copro_etat', true ), array( 'afaire', 'encours' ), true ) ) {
			return false;
		}
		$t = $simple( $p->post_title . ' ' . $p->post_content . ' ' . get_post_meta( $p->ID, '_copro_vote', true ) . ' ' . get_post_meta( $p->ID, '_copro_responsable', true ) );
		foreach ( $mots as $m ) {
			if ( false === strpos( $t, $m ) ) {
				return false;
			}
		}
		return true;
	} );
	usort( $l, function ( $a, $b ) {
		return strcmp( get_post_meta( $b->ID, '_copro_jour', true ), get_post_meta( $a->ID, '_copro_jour', true ) ) ?: $b->ID <=> $a->ID;
	} );
	return $l;
}

add_shortcode( 'copro_decisions', function () {
	if ( ! copro_reglage( 'decisions' ) || ! copro_est_conseil() ) {
		return '';
	}
	$page = get_permalink();
	if ( isset( $_GET['ajouter'] ) ) {
		return copro_vue_decision_saisie( null, $page );
	}
	if ( isset( $_GET['decision'] ) ) {
		$p = copro_fiche( 'copro_decision', absint( $_GET['decision'] ) );
		return $p ? copro_vue_decision_saisie( $p, $page ) : '<p>Cette décision n\'existe plus.</p><p><a href="' . esc_url( $page ) . '">Voir le registre</a></p>';
	}
	$mots   = isset( $_GET['mots'] ) && is_string( $_GET['mots'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['mots'] ) ), 0, 100 ) : '';
	$reste  = ! empty( $_GET['reste'] );
	$filtre = '' !== $mots || $reste;
	$l      = copro_decisions( $mots, $reste );
	$o      = '<div class="copro-form">' . copro_fiche_message() . '<p>Ce que le conseil et l\'assemblée ont décidé, pour s\'en souvenir et le transmettre au conseil suivant. Seul le conseil voit cette page. Ce registre ne remplace pas le procès-verbal d\'une assemblée générale.</p><p><a class="btn" href="' . esc_url( add_query_arg( 'ajouter', 1, $page ) ) . '">Ajouter une décision</a></p>';
	if ( $l || $filtre ) {
		$o .= '<form class="pile copro-filtre" method="get" action="' . esc_url( $page ) . '"><label for="copro-mots">Chercher dans le registre<input type="search" id="copro-mots" name="mots" maxlength="100" value="' . esc_attr( $mots ) . '"></label><label class="case"><input type="checkbox" name="reste" value="1"' . checked( $reste, true, false ) . '>Seulement ce qui reste à faire</label><button class="btn clair" type="submit">Afficher</button></form>';
	}
	if ( $filtre ) {
		$n  = count( $l );
		$o .= '<p>' . ( $n ? $n . ' décision' . ( $n > 1 ? 's' : '' ) . ' trouvée' . ( $n > 1 ? 's' : '' ) : 'Aucune décision trouvée' ) . '. <a href="' . esc_url( $page ) . '">Voir tout le registre</a></p>' . ( $n ? copro_liste_decisions( $l, $page ) : '' );
		return $o . '</div>';
	}
	if ( ! $l ) {
		return $o . '<p>Aucune décision pour le moment.</p></div>';
	}
	// Une partie par année : la plus récente est ouverte.
	$annees = array();
	foreach ( $l as $p ) {
		$annees[ substr( get_post_meta( $p->ID, '_copro_jour', true ), 0, 4 ) ][] = $p;
	}
	foreach ( $annees as $a => $groupe ) {
		$o .= '<details class="copro-plus"' . ( array_key_first( $annees ) === $a ? ' open' : '' ) . '><summary>' . (int) $a . ' (' . count( $groupe ) . ')</summary>' . copro_liste_decisions( $groupe, $page ) . '</details>';
	}
	return $o . '</div>';
} );

function copro_liste_decisions( $l, $page ) {
	$o = '<ul class="copro-liste">';
	foreach ( $l as $p ) {
		$v    = function ( $k ) use ( $p ) {
			return (string) get_post_meta( $p->ID, '_copro_' . $k, true );
		};
		$etat = $v( 'etat' );
		$o   .= '<li><span class="copro-quand">' . esc_html( ucfirst( copro_jour( $v( 'jour' ) ) ) . ', ' . lcfirst( COPRO_DECIDEURS[ $v( 'par' ) ] ?? '' ) ) . '</span><b>' . esc_html( $p->post_title ) . '</b>'
			. ( $p->post_content ? '<div>' . wpautop( make_clickable( esc_html( $p->post_content ) ) ) . '</div>' : '' )
			. ( $v( 'vote' ) ? '<span>Vote : ' . esc_html( $v( 'vote' ) ) . '</span>' : '' )
			. ( $v( 'responsable' ) ? '<span>Suivi par : ' . esc_html( $v( 'responsable' ) ) . '</span>' : '' )
			. ( isset( COPRO_DECISIONS_ETATS[ $etat ] ) && 'aucun' !== $etat ? '<span class="copro-etat ' . ( 'afaire' === $etat ? 'nouveau' : $etat ) . '">' . esc_html( COPRO_DECISIONS_ETATS[ $etat ] ) . '</span>' : '' )
			. '<a class="copro-modifier" href="' . esc_url( add_query_arg( 'decision', $p->ID, $page ) ) . '">Modifier<span class="screen-reader-text"> : ' . esc_html( $p->post_title ) . '</span></a></li>';
	}
	return $o . '</ul>';
}

function copro_vue_decision_saisie( $p, $page ) {
	$id  = $p ? $p->ID : 0;
	$v   = function ( $k, $defaut = '' ) use ( $id ) {
		return $id ? (string) get_post_meta( $id, '_copro_' . $k, true ) : $defaut;
	};
	$ici = add_query_arg( $id ? array( 'decision' => $id ) : array( 'ajouter' => 1 ), $page );
	return '<div class="copro-form"><p><a href="' . esc_url( $page ) . '">Revenir au registre</a></p><h2>' . ( $id ? 'Modifier la décision' : 'Ajouter une décision' ) . '</h2>' . copro_message()
		. copro_fiche_debut( 'decision', $id, $ici )
		. copro_champ( 'titre', 'Quelle décision ?', array( 'aide' => 'En une phrase, par exemple « Changer le code de l\'entrée ».', 'valeur' => $p ? $p->post_title : '', 'max' => 160 ) )
		. '<div class="duo">' . copro_champ( 'jour', 'Date', array( 'type' => 'date', 'valeur' => $v( 'jour', wp_date( 'Y-m-d' ) ) ) )
		. copro_choix( 'par', 'Qui a décidé ?', COPRO_DECIDEURS, $v( 'par', 'conseil' ) ) . '</div>'
		. copro_champ( 'texte', 'Précisions', array( 'type' => 'zone', 'requis' => false, 'valeur' => $p ? $p->post_content : '', 'max' => 5000, 'aide' => 'Les raisons, le montant, les autres solutions étudiées.' ) )
		. copro_champ( 'vote', 'Résultat du vote', array( 'requis' => false, 'valeur' => $v( 'vote' ), 'aide' => 'Par exemple « 5 pour, 1 contre ».' ) )
		. '<div class="duo">' . copro_champ( 'responsable', 'Suivi par', array( 'requis' => false, 'valeur' => $v( 'responsable' ) ) )
		. copro_choix( 'etat', 'Où en est-on ?', COPRO_DECISIONS_ETATS, $v( 'etat', 'afaire' ) ) . '</div>'
		. '<button class="btn" type="submit">Enregistrer</button></form>'
		. ( $id ? '<p class="aide">Fiche modifiée le ' . esc_html( get_the_modified_date( 'j F Y', $p ) ) . '.</p>' . copro_fiche_debut( 'decision', $id, $ici, 'supprimer' ) . '<button class="btn clair" type="submit">Supprimer cette décision</button></form>' : '' ) . '</div>';
}

function copro_traiter_decision() {
	if ( ! copro_reglage( 'decisions' ) ) {
		return;
	}
	list( $bon, $p ) = copro_fiche_envoyee( 'decision' );
	if ( ! $bon ) {
		return;
	}
	$titre = mb_substr( sanitize_text_field( copro_saisie( 'titre' ) ), 0, 160 );
	$jour  = copro_saisie( 'jour' );
	$par   = copro_saisie( 'par' );
	$etat  = copro_saisie( 'etat' );
	if ( ! $titre ) {
		copro_message( 'Indiquez la décision.' );
	} elseif ( ! copro_jour_bon( $jour ) || $jour < '1900' || $jour > wp_date( 'Y-m-d' ) ) {
		copro_message( 'Vérifiez la date : elle ne peut pas être dans le futur.' );
	} elseif ( ! isset( COPRO_DECIDEURS[ $par ], COPRO_DECISIONS_ETATS[ $etat ] ) ) {
		copro_message( 'Vérifiez qui a décidé et où en est la décision.' );
	} else {
		$id = copro_noter_fiche( 'copro_decision', $p ? $p->ID : 0, $titre, mb_substr( sanitize_textarea_field( copro_saisie( 'texte' ) ), 0, 5000 ), array(
			'jour'        => $jour,
			'par'         => $par,
			'vote'        => mb_substr( sanitize_text_field( copro_saisie( 'vote' ) ), 0, 120 ),
			'responsable' => mb_substr( sanitize_text_field( copro_saisie( 'responsable' ) ), 0, 120 ),
			'etat'        => $etat,
		) );
		$id ? copro_fini( 'note' ) : copro_message( 'La décision n\'a pas pu être enregistrée. Réessayez plus tard.' );
	}
}
