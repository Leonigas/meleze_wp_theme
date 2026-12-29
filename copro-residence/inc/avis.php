<?php
/**
 * E-mail aux copropriétaires à chaque nouvel article ou sondage. Un seul envoi, cinq minutes après la publication.
 * Un contenu réservé au conseil n'est annoncé qu'au conseil.
 */
defined( 'ABSPATH' ) || exit;

const COPRO_AVIS_DELAI = 300; // Laisse le temps de corriger ou de dépublier.
const COPRO_AVIS_TYPES = array( 'post', 'copro_sondage' );
const COPRO_AVIS_GROUPE   = 50;  // Par quart d'heure : reste sous les limites habituelles des hébergements mutualisés.

function copro_avis_refuse( $user_id ) {
	return '1' === get_user_meta( $user_id, 'copro_sans_avis', true );
}

/** Comptes validés qui acceptent les avis. */
function copro_avis_destinataires( $conseil = false ) {
	$ids = array();
	foreach ( get_users( array( 'fields' => 'ID', 'role__not_in' => array( 'copro_attente' ), 'orderby' => 'ID' ) ) as $id ) {
		if ( user_can( (int) $id, 'read' ) && ( ! $conseil || copro_est_conseil( (int) $id ) ) && ! copro_avis_refuse( $id ) ) {
			$ids[] = (int) $id;
		}
	}
	return $ids;
}

add_action( 'transition_post_status', function ( $nouveau, $ancien, $post ) {
	$visibles = array( 'publish', 'private' );
	if ( ! in_array( $nouveau, $visibles, true ) || in_array( $ancien, $visibles, true ) || ! in_array( $post->post_type, COPRO_AVIS_TYPES, true ) || wp_installing() || ! copro_reglage( 'avis' ) ) {
		return;
	}
	// Article antidaté : c'est une archive que l'on range, pas une nouvelle.
	if ( get_post_meta( $post->ID, '_copro_avis', true ) || time() - (int) get_post_time( 'U', true, $post ) > 2 * DAY_IN_SECONDS ) {
		return;
	}
	if ( ! wp_next_scheduled( 'copro_avis', array( $post->ID ) ) ) {
		wp_schedule_single_event( time() + COPRO_AVIS_DELAI, 'copro_avis', array( $post->ID ) );
	}
}, 10, 3 );

add_action( 'copro_avis', function ( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || ! in_array( $post->post_status, array( 'publish', 'private' ), true ) || ( 'copro_sondage' === $post->post_type && ! copro_sondage_ouvert( $post->ID ) ) || '' !== $post->post_password || ! copro_reglage( 'avis' )
		|| get_post_meta( $post_id, '_copro_avis_non', true ) || get_post_meta( $post_id, '_copro_exemple', true ) ) {
		return;
	}
	$conseil = 'private' === $post->post_status;
	$etat    = get_post_meta( $post_id, '_copro_avis', true );
	if ( ! is_array( $etat ) ) {
		$etat = array( 'reste' => copro_avis_destinataires( $conseil ), 'envoyes' => 0, 'echecs' => 0, 'debut' => time() );
		// Ajout exclusif : deux tâches lancées ensemble n'envoient qu'une fois.
		if ( ! add_post_meta( $post_id, '_copro_avis', $etat, true ) ) {
			return;
		}
	}
	if ( ! $etat['reste'] ) {
		return;
	}
	// La suite est prévue avant de commencer : un arrêt du serveur ne perd personne.
	$suite = time() + 15 * MINUTE_IN_SECONDS;
	wp_schedule_single_event( $suite, 'copro_avis', array( $post_id ) );
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 );
	}
	for ( $i = 0; $i < COPRO_AVIS_GROUPE && $etat['reste']; $i++ ) {
		$id = array_shift( $etat['reste'] );
		update_post_meta( $post_id, '_copro_avis', $etat ); // Noté avant l'envoi : jamais deux fois à la même personne.
		$u = get_userdata( $id );
		if ( ! $u || ! $u->has_cap( 'read' ) || ( $conseil && ! copro_est_conseil( $id ) ) || copro_avis_refuse( $id ) ) {
			continue;
		}
		$etat[ copro_avis_envoyer( $u, $post ) ? 'envoyes' : 'echecs' ]++;
	}
	update_post_meta( $post_id, '_copro_avis', $etat );
	if ( ! $etat['reste'] ) {
		wp_unschedule_event( $suite, 'copro_avis', array( $post_id ) );
	}
} );

function copro_avis_lien_arret( $user_id ) {
	// Adresse courte : sans SMTP, PHPMailer encode les en-têtes longs et le bouton « Se désabonner » de la messagerie disparaît. Le lien du message marche toujours.
	return home_url( '/?stop=' . (int) $user_id . '.' . copro_avis_cle( $user_id ) );
}

function copro_avis_cle( $user_id ) {
	return substr( wp_hash( 'copro_arret' . (int) $user_id ), 0, 16 );
}

/** Le message donne le titre et le lien, jamais le contenu : il reste réservé au site. */
function copro_avis_envoyer( $u, $post ) {
	$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$titre = html_entity_decode( wp_strip_all_tags( $post->post_title ), ENT_QUOTES, 'UTF-8' );
	$vote  = 'copro_sondage' === $post->post_type;
	$rub   = $vote ? array() : get_the_category( $post->ID );
	$rub   = $rub && (int) get_option( 'default_category' ) !== $rub[0]->term_id ? html_entity_decode( $rub[0]->name, ENT_QUOTES, 'UTF-8' ) : '';
	$arret = copro_avis_lien_arret( $u->ID );
	$nom   = $u->first_name ? $u->first_name : $u->display_name;
	return wp_mail(
		$u->user_email,
		"[$site] $titre",
		"Bonjour $nom,\n\n" . ( $vote ? 'Un sondage est ouvert' : 'Un nouvel article est en ligne' ) . ( $rub ? ", dans la rubrique « $rub »" : '' ) . ( 'private' === $post->post_status ? ', réservé au conseil' : '' ) . " :\n\n$titre\n" . ( $vote ? copro_page( 'sondages', home_url( '/' ) ) : get_permalink( $post ) ) . "\n\nConnectez-vous si le site vous le demande.\n\n$site\n\n--\nNe plus recevoir ces e-mails : $arret",
		array( 'List-Unsubscribe: <' . $arret . '>', 'List-Unsubscribe-Post: List-Unsubscribe=One-Click' )
	);
}

// Arrêt sans connexion. L'ouverture du lien ne suffit pas : certaines messageries ouvrent les liens toutes seules.
add_action( 'init', function () {
	if ( ! isset( $_GET['stop'] ) || ! is_string( $_GET['stop'] ) || ! preg_match( '/^(\d+)\.([0-9a-f]{16})$/', $_GET['stop'], $m ) ) {
		return;
	}
	$id = (int) $m[1];
	nocache_headers();
	if ( ! hash_equals( copro_avis_cle( $id ), $m[2] ) || ! get_userdata( $id ) ) {
		wp_die( 'Ce lien n\'est pas valable. Vous pouvez arrêter ces e-mails depuis « Mon compte ».', 'Lien non valable', array( 'response' => 400 ) );
	}
	if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		update_user_meta( $id, 'copro_sans_avis', '1' );
		wp_die( '<h1>C\'est fait</h1><p>Vous ne recevrez plus d\'e-mail à chaque nouvel article ou sondage. Vous pouvez les reprendre depuis « Mon compte ».</p><p><a href="' . esc_url( home_url( '/' ) ) . '">Aller sur le site</a></p>', 'E-mails arrêtés', array( 'response' => 200 ) );
	}
	wp_die( '<h1>Ne plus recevoir d\'e-mail ?</h1><p>Vous garderez votre accès au site.</p><form method="post" action="' . esc_url( copro_avis_lien_arret( $id ) ) . '"><button class="button">Arrêter les e-mails</button></form>', 'E-mails du site', array( 'response' => 200 ) );
}, 5 );

/** Où en est l'envoi d'un article, en une phrase. */
function copro_avis_etat( $post_id ) {
	$e = get_post_meta( $post_id, '_copro_avis', true );
	if ( ! is_array( $e ) ) {
		$t = wp_next_scheduled( 'copro_avis', array( $post_id ) );
		return $t ? 'Envoi prévu à ' . wp_date( 'H:i', $t ) . '.' : '';
	}
	return 'Envoyé à ' . (int) $e['envoyes'] . ' personne' . ( $e['envoyes'] > 1 ? 's' : '' ) . ' le ' . wp_date( 'j F Y', (int) $e['debut'] ) . '.'
		. ( $e['reste'] ? ' Encore ' . count( $e['reste'] ) . ' à envoyer.' : '' ) . ( $e['echecs'] ? ' ' . (int) $e['echecs'] . ' en échec.' : '' );
}

add_action( 'add_meta_boxes', function ( $type ) {
	if ( in_array( $type, COPRO_AVIS_TYPES, true ) && copro_reglage( 'avis' ) ) {
		add_meta_box( 'copro_avis', 'Prévenir par e-mail', function ( $post ) {
			$etat = copro_avis_etat( $post->ID );
			wp_nonce_field( 'copro_avis', 'copro_avis_nonce' );
			echo $etat ? '<p>' . esc_html( $etat ) . '</p>' : '';
			if ( ! is_array( get_post_meta( $post->ID, '_copro_avis', true ) ) ) {
				echo '<label><input type="checkbox" name="copro_avis_non" value="1" ' . checked( (bool) get_post_meta( $post->ID, '_copro_avis_non', true ), true, false ) . '> Ne pas envoyer d\'e-mail</label><p class="description">Sinon, un e-mail part cinq minutes après la première publication, aux personnes qui peuvent lire ce contenu.</p>';
			}
		}, $type, 'side', 'high' );
	}
} );
add_action( 'save_post', function ( $id ) {
	if ( ! isset( $_POST['copro_avis_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['copro_avis_nonce'] ), 'copro_avis' ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	if ( empty( $_POST['copro_avis_non'] ) ) {
		delete_post_meta( $id, '_copro_avis_non' );
	} else {
		update_post_meta( $id, '_copro_avis_non', 1 );
	}
} );
