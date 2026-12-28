<?php
/**
 * Sondages : une question, une réponse par compte, modifiable jusqu'à la clôture. Le site n'affiche que les totaux.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	if ( ! copro_reglage( 'sondages' ) ) {
		return;
	}
	register_post_type( 'copro_sondage', array(
		'labels'       => array( 'name' => 'Sondages', 'singular_name' => 'Sondage', 'add_new' => 'Ajouter un sondage', 'add_new_item' => 'Ajouter un sondage', 'edit_item' => 'Modifier le sondage', 'search_items' => 'Chercher', 'not_found' => 'Aucun sondage.', 'not_found_in_trash' => 'Aucun sondage.', 'all_items' => 'Sondages' ),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => 'copro-membres',
		'supports'     => array( 'title' ),
	) );
} );
add_filter( 'enter_title_here', function ( $t, $p ) {
	return 'copro_sondage' === $p->post_type ? 'La question, par exemple « Faut-il repeindre le hall ? »' : ( 'copro_date' === $p->post_type ? 'Quoi ? Par exemple « Assemblée générale »' : $t );
}, 10, 2 );

function copro_sondage_reponses( $id ) {
	return array_values( array_filter( (array) get_post_meta( $id, '_copro_reponses', true ), 'is_string' ) );
}

function copro_sondage_ouvert( $id ) {
	$fin = (string) get_post_meta( $id, '_copro_cloture', true );
	return ! $fin || wp_date( 'Y-m-d' ) <= $fin;
}

/** Une ligne par compte : la clé porte le numéro du compte. */
function copro_vote( $id, $user_id ) {
	$v = get_post_meta( $id, '_copro_vote_' . (int) $user_id, true );
	return '' === $v ? null : (int) $v;
}

function copro_votes( $id ) {
	global $wpdb;
	$n = array_fill( 0, count( copro_sondage_reponses( $id ) ), 0 );
	foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT MAX(meta_value) FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key LIKE %s GROUP BY meta_key", $id, $wpdb->esc_like( '_copro_vote_' ) . '%' ) ) as $v ) {
		if ( isset( $n[ (int) $v ] ) ) {
			$n[ (int) $v ]++;
		}
	}
	return $n;
}

/** Sondages visibles par la personne connectée. */
function copro_sondages() {
	return copro_reglage( 'sondages' ) && copro_est_membre() ? array_filter( get_posts( array( 'post_type' => 'copro_sondage', 'post_status' => copro_statuts(), 'numberposts' => 100 ) ), function ( $p ) {
		return count( copro_sondage_reponses( $p->ID ) ) > 1;
	} ) : array();
}

function copro_traiter_vote() {
	$id = (int) copro_saisie( 'sondage' );
	$v  = copro_saisie( 'reponse' );
	if ( ! in_array( $id, wp_list_pluck( copro_sondages(), 'ID' ), true ) || ! copro_sondage_ouvert( $id ) ) {
		copro_message( 'Ce sondage est terminé.' );
	} elseif ( ! wp_verify_nonce( sanitize_key( copro_saisie( '_wpnonce' ) ), 'copro_vote_' . $id ) ) {
		copro_message( 'La page a expiré. Envoyez de nouveau votre réponse.' );
	} elseif ( ! ctype_digit( $v ) || ! isset( copro_sondage_reponses( $id )[ (int) $v ] ) ) {
		copro_message( 'Choisissez une réponse.' );
	} else {
		update_post_meta( $id, '_copro_vote_' . get_current_user_id(), (int) $v );
		copro_fini( 'vote', array( 'sondage' => $id ) );
	}
}

function copro_vue_resultats( $id, $moi = null ) {
	$n     = copro_votes( $id );
	$total = array_sum( $n );
	$o     = '<ul class="copro-resultats">';
	foreach ( copro_sondage_reponses( $id ) as $i => $r ) {
		$pc = $total ? (int) round( 100 * $n[ $i ] / $total ) : 0;
		$o .= '<li><span>' . esc_html( $r ) . ( $moi === $i ? ' (votre réponse)' : '' ) . '</span><span>' . (int) $n[ $i ] . ' (' . $pc . ' %)</span><i style="width:' . $pc . '%"></i></li>';
	}
	return $o . '</ul><p class="aide">' . ( $total ? $total . ' réponse' . ( $total > 1 ? 's' : '' ) : 'Aucune réponse' ) . '</p>';
}

add_shortcode( 'copro_sondages', function () {
	if ( ! copro_reglage( 'sondages' ) ) {
		return '';
	}
	if ( ! copro_est_membre() ) {
		return '<p>Connectez-vous pour donner votre avis.</p><p><a class="btn" href="' . esc_url( copro_adresse_connexion( copro_adresse_actuelle() ) ) . '">Se connecter</a></p>';
	}
	if ( 'vote' === copro_envoi() && ! copro_message() ) {
		copro_message( 'Votre réponse est enregistrée. Merci !', true );
	}
	$ouverts = '';
	$finis   = '';
	$change  = isset( $_GET['changer'] ) ? absint( $_GET['changer'] ) : 0;
	foreach ( copro_sondages() as $p ) {
		$moi    = copro_vote( $p->ID, get_current_user_id() );
		$ouvert = copro_sondage_ouvert( $p->ID );
		$fin    = get_post_meta( $p->ID, '_copro_cloture', true );
		$texte  = get_post_meta( $p->ID, '_copro_texte', true );
		$o      = '<div class="carte" id="sondage-' . (int) $p->ID . '"><h2>' . esc_html( $p->post_title ) . '</h2>' . ( 'private' === $p->post_status ? '<p><span class="copro-etat">Conseil seulement</span></p>' : '' ) . ( $texte ? wpautop( make_clickable( esc_html( $texte ) ) ) : '' )
			. ( $fin ? '<p class="aide">' . ( $ouvert ? 'Ouvert jusqu\'au ' : 'Terminé le ' ) . esc_html( copro_jour( $fin ) ) . '.</p>' : '' );
		if ( $ouvert && ( null === $moi || $change === $p->ID ) ) {
			$o .= '<form class="pile" method="post" action="' . esc_url( get_permalink() ) . '">' . wp_nonce_field( 'copro_vote_' . $p->ID, '_wpnonce', true, false ) . '<input type="hidden" name="copro_form" value="vote"><input type="hidden" name="sondage" value="' . (int) $p->ID . '"><fieldset><legend class="screen-reader-text">Votre réponse</legend>';
			foreach ( copro_sondage_reponses( $p->ID ) as $i => $r ) {
				$o .= '<label class="case"><input type="radio" name="reponse" value="' . (int) $i . '" required' . checked( $moi, $i, false ) . '>' . esc_html( $r ) . '</label>';
			}
			$o .= '</fieldset><button class="btn" type="submit">Envoyer ma réponse</button></form>';
		} else {
			$o .= copro_vue_resultats( $p->ID, $moi ) . ( $ouvert ? '<p><a href="' . esc_url( add_query_arg( 'changer', $p->ID, get_permalink() ) . '#sondage-' . $p->ID ) . '">Changer ma réponse</a></p>' : '' );
		}
		$o .= '</div>';
		$ouvert ? $ouverts .= $o : $finis .= $o;
	}
	return '<div class="copro-form">' . copro_message() . '<p>Une réponse par compte. Seuls les totaux sont affichés, jamais les noms. Un sondage aide à préparer une décision : il ne remplace pas un vote en assemblée générale.</p>'
		. ( $ouverts ? $ouverts : '<p>Aucun sondage en cours.</p>' ) . ( $finis ? '<details class="copro-plus"><summary>Sondages terminés</summary>' . $finis . '</details>' : '' )
		. ( current_user_can( 'edit_others_posts' ) ? '<p><a class="btn clair" href="' . esc_url( admin_url( 'post-new.php?post_type=copro_sondage' ) ) . '">Ajouter un sondage</a></p>' : '' ) . '</div>';
} );

// Accueil : seulement les sondages ouverts auxquels la personne n'a pas répondu.
add_action( 'calme_accueil', function () {
	$page = copro_page( 'sondages' );
	$l    = $page ? array_filter( copro_sondages(), function ( $p ) {
		return copro_sondage_ouvert( $p->ID ) && null === copro_vote( $p->ID, get_current_user_id() );
	} ) : array();
	if ( $l ) {
		$p = reset( $l );
		echo '<section class="bloc copro-form"><h2>Votre avis nous intéresse</h2><p>' . esc_html( $p->post_title ) . ( count( $l ) > 1 ? '<br>Et ' . ( count( $l ) - 1 ) . ' autre' . ( count( $l ) > 2 ? 's' : '' ) . ' sondage' . ( count( $l ) > 2 ? 's' : '' ) . '.' : '' ) . '</p><p><a class="btn" href="' . esc_url( $page ) . '">Répondre</a></p></section>';
	}
}, 20 );

/* Administration */
add_action( 'add_meta_boxes_copro_sondage', function () {
	add_meta_box( 'copro_sondage', 'Réponses et durée', function ( $post ) {
		$r     = copro_sondage_reponses( $post->ID );
		$votes = array_sum( copro_votes( $post->ID ) );
		wp_nonce_field( 'copro_sondage', 'copro_sondage_nonce', false );
		echo '<p><label>Réponses proposées, une par ligne (deux au moins)<br><textarea class="widefat" rows="5" name="copro_reponses"' . ( $votes ? ' readonly' : '' ) . '>' . esc_textarea( implode( "\n", $r ? $r : array( 'Oui', 'Non', 'Sans avis' ) ) ) . '</textarea></label></p>'
			. ( $votes ? '<p class="description">Des réponses sont arrivées : la liste ne peut plus changer.</p>' : '' )
			. '<p><label>Précisions (facultatif)<br><textarea class="widefat" rows="4" name="copro_texte">' . esc_textarea( (string) get_post_meta( $post->ID, '_copro_texte', true ) ) . '</textarea></label></p>'
			. '<p><label>Dernier jour pour répondre (facultatif)<br><input type="date" name="copro_cloture" value="' . esc_attr( (string) get_post_meta( $post->ID, '_copro_cloture', true ) ) . '"></label></p>';
		if ( $votes ) {
			echo '<h3>Résultats</h3>' . copro_vue_resultats( $post->ID ); // phpcs:ignore -- échappé dans la fonction.
		}
	}, 'copro_sondage', 'normal', 'high' );
} );

function copro_noter_sondage( $id, $reponses, $texte = '', $cloture = '' ) {
	$r = array_slice( array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $reponses ), 'strlen' ) ) ), 0, 12 );
	if ( $r && ! array_sum( copro_votes( $id ) ) ) {
		update_post_meta( $id, '_copro_reponses', wp_slash( $r ) );
	}
	update_post_meta( $id, '_copro_texte', wp_slash( $texte ) );
	update_post_meta( $id, '_copro_cloture', preg_match( '/^\d{4}-\d\d-\d\d$/', $cloture ) ? $cloture : '' );
}
add_action( 'save_post_copro_sondage', function ( $id ) {
	if ( isset( $_POST['copro_sondage_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['copro_sondage_nonce'] ), 'copro_sondage' ) && current_user_can( 'edit_post', $id ) ) {
		copro_noter_sondage( $id, explode( "\n", copro_saisie( 'copro_reponses' ) ), sanitize_textarea_field( copro_saisie( 'copro_texte' ) ), copro_saisie( 'copro_cloture' ) );
	}
} );
add_filter( 'manage_copro_sondage_posts_columns', function ( $c ) {
	return array( 'cb' => $c['cb'], 'title' => $c['title'], 'copro_votes' => 'Réponses', 'date' => $c['date'] );
} );
add_action( 'manage_copro_sondage_posts_custom_column', function ( $c, $id ) {
	if ( 'copro_votes' === $c ) {
		echo (int) array_sum( copro_votes( $id ) ) . ( copro_sondage_ouvert( $id ) ? '' : ', terminé' );
	}
}, 10, 2 );

/** Compte supprimé ou données effacées : la réponse reste dans le total, sans lien avec la personne. */
function copro_votes_anonymes( $user_id ) {
	global $wpdb;
	$cle = '_copro_vote_' . (int) $user_id;
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, post_id FROM {$wpdb->postmeta} WHERE meta_key = %s", $cle ) ) as $m ) {
		$wpdb->update( $wpdb->postmeta, array( 'meta_key' => '_copro_vote_x' . strtolower( wp_generate_password( 16, false ) ) ), array( 'meta_id' => $m->meta_id ) );
		wp_cache_delete( $m->post_id, 'post_meta' );
	}
}
add_action( 'deleted_user', 'copro_votes_anonymes' );
