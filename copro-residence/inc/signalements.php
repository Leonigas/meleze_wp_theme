<?php
/**
 * Signalements : un copropriétaire signale un problème, le conseil indique où il en est.
 * Tout se passe sur la page du site, sans passer par l'administration.
 */
defined( 'ABSPATH' ) || exit;

const COPRO_DOSSIER_SIGNALEMENTS = 'signalements';
const COPRO_SIGNALEMENT_MOIS     = 12; // Le nom de l'auteur est retiré ensuite.
const COPRO_ETATS                = array( 'nouveau' => 'Nouveau', 'encours' => 'En cours', 'resolu' => 'Résolu' );

add_action( 'init', function () {
	if ( copro_reglage( 'signalements' ) ) {
		register_post_type( 'copro_signalement', array( 'labels' => array( 'name' => 'Signalements' ), 'public' => false, 'supports' => array( 'title', 'editor' ), 'delete_with_user' => false ) );
	}
} );

function copro_signalement( $id ) {
	$p = $id ? get_post( $id ) : null;
	return $p && 'copro_signalement' === $p->post_type && 'publish' === $p->post_status ? $p : null;
}

function copro_signalement_etat( $id ) {
	$e = (string) get_post_meta( $id, '_copro_etat', true );
	return isset( COPRO_ETATS[ $e ] ) ? $e : 'nouveau';
}

/** Crée un signalement. L'auteur est gardé à part : le nom n'est montré qu'au conseil et s'efface seul. */
function copro_creer_signalement( $titre, $texte, $lieu, $auteur, $jours = 0 ) {
	$id = wp_insert_post( wp_slash( array( 'post_type' => 'copro_signalement', 'post_status' => 'publish', 'post_title' => $titre, 'post_content' => $texte, 'post_author' => 0, 'post_date' => wp_date( 'Y-m-d H:i:s', time() - $jours * DAY_IN_SECONDS ) ) ) );
	if ( $id ) {
		update_post_meta( $id, '_copro_etat', 'nouveau' );
		update_post_meta( $id, '_copro_lieu', wp_slash( $lieu ) );
		update_post_meta( $id, '_copro_auteur', (int) $auteur );
	}
	return $id;
}

/** Qui intervient, et quand, en une phrase. Vide si rien n'est noté. */
function copro_passage( $qui, $jour, $resolu = false ) {
	if ( $resolu || ! $jour ) {
		return $qui ? 'Prestataire : ' . $qui : '';
	}
	return 'Passage prévu le ' . copro_jour( $jour ) . ( $qui ? ' (' . $qui . ')' : '' );
}

function copro_signalement_passage( $id ) {
	return copro_passage( (string) get_post_meta( $id, '_copro_prestataire', true ), (string) get_post_meta( $id, '_copro_prevu', true ), 'resolu' === copro_signalement_etat( $id ) );
}

/** Ajoute une étape : nouvel état, message facultatif, prestataire et date prévue s'ils changent. */
function copro_suivre( $id, $etat, $texte, $qui = null, $jour = null ) {
	$passage = '';
	if ( null !== $qui ) {
		update_post_meta( $id, '_copro_prestataire', wp_slash( $qui ) );
		update_post_meta( $id, '_copro_prevu', (string) $jour );
		$passage = copro_passage( $qui, (string) $jour, 'resolu' === $etat );
	}
	add_post_meta( $id, '_copro_suivi', wp_slash( array( 'date' => time(), 'etat' => $etat, 'texte' => $texte, 'passage' => $passage ) ) );
	update_post_meta( $id, '_copro_etat', $etat );
	'resolu' === $etat ? update_post_meta( $id, '_copro_resolu', time() ) : delete_post_meta( $id, '_copro_resolu' );
}

/** Contrôle une image envoyée. Renvoie une phrase si elle ne convient pas. */
function copro_image_illisible( $f ) {
	$t = UPLOAD_ERR_OK === $f['error'] && is_uploaded_file( $f['tmp_name'] ) ? getimagesize( $f['tmp_name'] ) : false;
	return ! $t || ! in_array( $t[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ), true ) || $t[0] < 2 || $t[1] < 2 || $t[0] * $t[1] > 40000000
		? 'La photo n\'a pas pu être lue. Choisissez une image JPEG ou PNG plus légère.' : '';
}

/** Refait une image en JPEG dans uploads, ce qui retire aussi le lieu et l'appareil inscrits dans le fichier. Renvoie une phrase en cas de problème. */
function copro_image_refaite( $source, $relatif, $max, $carre = false ) {
	$echec = 'La photo n\'a pas pu être enregistrée.';
	$cible = wp_upload_dir( null, false )['basedir'] . '/' . $relatif;
	$e     = wp_get_image_editor( $source );
	if ( is_wp_error( $e ) || ! wp_mkdir_p( dirname( $cible ) ) ) {
		return $echec;
	}
	$e->maybe_exif_rotate();
	$g = $e->get_size();
	if ( $carre ) {
		$c = min( $g['width'], $g['height'] );
		$t = $e->crop( (int) ( ( $g['width'] - $c ) / 2 ), (int) ( ( $g['height'] - $c ) / 2 ), $c, $c, min( $max, $c ), min( $max, $c ) );
		if ( is_wp_error( $t ) ) {
			return $echec;
		}
	} else {
		$e->resize( min( $max, $g['width'] - 1 ), min( $max, $g['height'] - 1 ) ); // Toujours un peu plus petite : l'image est donc toujours refaite.
	}
	$r = $e->save( $cible, 'image/jpeg' );
	if ( is_wp_error( $r ) ) {
		return $echec;
	}
	// Imagick garde le lieu et l'appareil, contrairement à GD : on les retire, sinon la photo n'est pas gardée.
	if ( $e instanceof WP_Image_Editor_Imagick ) {
		try {
			$i = new Imagick( $r['path'] );
			$i->stripImage();
			$i->writeImage( $r['path'] );
			$i->clear();
		} catch ( Exception $x ) {
			wp_delete_file( $r['path'] );
			return $echec;
		}
	}
	return '';
}

/** Photo jointe, à 1600 pixels au plus. Renvoie une phrase en cas de problème. */
function copro_photo_envoyee( $id ) {
	$f = $_FILES['photo'] ?? null;
	if ( ! $f || ! is_string( $f['tmp_name'] ) || UPLOAD_ERR_NO_FILE === $f['error'] ) {
		return '';
	}
	$erreur = copro_image_illisible( $f );
	if ( $erreur || ! $id ) {
		return $erreur; // Sans numéro : contrôle seulement.
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$n      = COPRO_DOSSIER_SIGNALEMENTS . '/' . $id . '-' . strtolower( wp_generate_password( 16, false ) ) . '.jpg';
	$erreur = copro_image_refaite( $f['tmp_name'], $n, 1600 );
	if ( ! $erreur ) {
		wp_insert_attachment( array( 'post_title' => 'Photo d\'un signalement', 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit', 'post_author' => 0 ), wp_upload_dir( null, false )['basedir'] . '/' . $n, $id );
	}
	return $erreur;
}

// Un signalement supprimé emporte sa photo.
add_action( 'before_delete_post', function ( $id, $p ) {
	if ( 'copro_signalement' === $p->post_type ) {
		foreach ( get_children( array( 'post_parent' => $id, 'post_type' => 'attachment', 'fields' => 'ids' ) ) as $a ) {
			wp_delete_attachment( $a, true );
		}
	}
}, 10, 2 );

function copro_traiter_signalement() {
	if ( ! copro_reglage( 'signalements' ) ) {
		return;
	}
	$titre = mb_substr( sanitize_text_field( copro_saisie( 'titre' ) ), 0, 120 );
	$texte = mb_substr( sanitize_textarea_field( copro_saisie( 'texte' ) ), 0, 3000 );
	$photo = copro_photo_envoyee( 0 );
	if ( ! wp_verify_nonce( sanitize_key( copro_saisie( '_wpnonce' ) ), 'copro_signalement' ) ) {
		copro_message( 'La page a expiré. Renvoyez le formulaire.' );
	} elseif ( ! $titre || ! $texte ) {
		copro_message( 'Indiquez le problème et décrivez-le.' );
	} elseif ( $photo ) {
		copro_message( $photo );
	} elseif ( copro_trop_envois() ) {
		copro_message( 'Trop d\'envois depuis votre connexion. Réessayez dans une heure.' );
	} else {
		$u  = wp_get_current_user();
		$id = copro_creer_signalement( $titre, $texte, mb_substr( sanitize_text_field( copro_saisie( 'lieu' ) ), 0, 120 ), $u->ID );
		if ( ! $id ) {
			copro_message( 'Le signalement n\'a pas pu être enregistré. Réessayez plus tard.' );
			return;
		}
		$photo = copro_photo_envoyee( $id );
		$lien  = add_query_arg( 'signalement', $id, get_permalink( get_queried_object_id() ) );
		wp_mail( copro_reglage( 'mail' ), '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] Signalement : ' . $titre, "{$u->display_name} signale un problème.\n\n$titre\n\n$texte\n\nPour répondre et indiquer où il en est :\n$lien" );
		copro_fini( $photo ? 'signale-sans-photo' : 'signale', array( 'signalement' => $id ) );
	}
}

function copro_traiter_suivi() {
	$p = copro_signalement( (int) copro_saisie( 'signalement' ) );
	if ( ! $p || ! copro_reglage( 'signalements' ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( copro_saisie( '_wpnonce' ) ), 'copro_suivi_' . $p->ID ) ) {
		copro_message( 'La page a expiré. Renvoyez le formulaire.' );
		return;
	}
	if ( 'supprimer' === copro_saisie( 'faire' ) ) {
		wp_delete_post( $p->ID, true );
		copro_fini( 'supprime' );
	}
	$etat  = copro_saisie( 'etat' );
	$texte = mb_substr( sanitize_textarea_field( copro_saisie( 'reponse' ) ), 0, 2000 );
	$qui   = mb_substr( sanitize_text_field( copro_saisie( 'prestataire' ) ), 0, 120 );
	$jour  = copro_saisie( 'prevu' );
	if ( $jour && ! copro_jour_bon( $jour ) ) {
		copro_message( 'Vérifiez la date prévue.' );
		return;
	}
	$change = get_post_meta( $p->ID, '_copro_prestataire', true ) !== $qui || get_post_meta( $p->ID, '_copro_prevu', true ) !== $jour;
	if ( ! isset( COPRO_ETATS[ $etat ] ) || ( ! $texte && ! $change && $etat === copro_signalement_etat( $p->ID ) ) ) {
		copro_message( 'Changez l\'état, l\'intervention, ou écrivez un message.' );
		return;
	}
	copro_suivre( $p->ID, $etat, $texte, $change ? $qui : null, $jour );
	$passage = copro_signalement_passage( $p->ID );
	$u = get_userdata( (int) get_post_meta( $p->ID, '_copro_auteur', true ) );
	if ( $u && $u->has_cap( 'read' ) && get_current_user_id() !== $u->ID ) {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		wp_mail( $u->user_email, "[$site] Votre signalement : " . $p->post_title, 'Bonjour ' . ( $u->first_name ? $u->first_name : $u->display_name ) . ",\n\nVotre signalement « {$p->post_title} » a été mis à jour.\n\nÉtat : " . COPRO_ETATS[ $etat ] . ( $passage ? "\n$passage" : '' ) . ( $texte ? "\n\n$texte" : '' ) . "\n\n" . add_query_arg( 'signalement', $p->ID, get_permalink( get_queried_object_id() ) ) . "\n\n$site" );
	}
	copro_fini( 'suivi', array( 'signalement' => $p->ID ) );
}

function copro_liste_signalements( $l, $page ) {
	$o = '<ul class="copro-liste">';
	foreach ( $l as $p ) {
		$etat = copro_signalement_etat( $p->ID );
		$lieu = get_post_meta( $p->ID, '_copro_lieu', true );
		$o   .= '<li><span class="copro-etat ' . $etat . '">' . esc_html( COPRO_ETATS[ $etat ] ) . '</span><b><a href="' . esc_url( add_query_arg( 'signalement', $p->ID, $page ) ) . '">' . esc_html( $p->post_title ) . '</a></b><span>' . esc_html( ( $lieu ? $lieu . ', s' : 'S' ) . 'ignalé le ' . get_the_date( 'j F Y', $p ) ) . '</span>' . ( copro_signalement_passage( $p->ID ) ? '<span>' . esc_html( copro_signalement_passage( $p->ID ) ) . '</span>' : '' ) . '</li>';
	}
	return $o . '</ul>';
}

add_shortcode( 'copro_signalements', function () {
	if ( ! copro_reglage( 'signalements' ) ) {
		return '';
	}
	if ( ! copro_est_membre() ) {
		return '<p>Connectez-vous pour signaler un problème.</p><p><a class="btn" href="' . esc_url( copro_adresse_connexion( copro_adresse_actuelle() ) ) . '">Se connecter</a></p>';
	}
	$page  = get_permalink();
	$envoi = copro_envoi();
	$dits  = array( 'signale' => 'Votre signalement est envoyé au conseil.', 'signale-sans-photo' => 'Votre signalement est envoyé, mais la photo n\'a pas pu être enregistrée.', 'suivi' => 'Le suivi est enregistré.', 'supprime' => 'Le signalement est supprimé.' );
	if ( isset( $dits[ $envoi ] ) && ! copro_message() ) {
		copro_message( $dits[ $envoi ], true );
	}
	if ( isset( $_GET['signaler'] ) ) {
		return copro_vue_signaler( $page );
	}
	if ( isset( $_GET['signalement'] ) ) {
		$p = copro_signalement( absint( $_GET['signalement'] ) );
		return $p ? copro_vue_signalement( $p, $page ) : '<p>Ce signalement n\'existe plus.</p><p><a href="' . esc_url( $page ) . '">Voir les signalements</a></p>';
	}
	$tous    = get_posts( array( 'post_type' => 'copro_signalement', 'numberposts' => 200 ) );
	$resolus = array_filter( $tous, function ( $p ) {
		return 'resolu' === copro_signalement_etat( $p->ID );
	} );
	$ouverts = array_udiff( $tous, $resolus, function ( $a, $b ) {
		return $a->ID <=> $b->ID;
	} );
	return '<div class="copro-form">' . copro_message() . '<p>Une ampoule grillée, une fuite, une porte qui ferme mal ? Regardez si le problème est déjà connu, ou signalez-le.</p><p><a class="btn" href="' . esc_url( add_query_arg( 'signaler', 1, $page ) ) . '">Signaler un problème</a></p>'
		. '<h2>En ce moment</h2>' . ( $ouverts ? copro_liste_signalements( $ouverts, $page ) : '<p>Aucun problème en attente.</p>' )
		. ( $resolus ? '<details class="copro-plus"><summary>Problèmes résolus (' . count( $resolus ) . ')</summary>' . copro_liste_signalements( $resolus, $page ) . '</details>' : '' ) . '</div>';
} );

function copro_vue_signaler( $page ) {
	$contact = copro_page( 'contact' );
	return '<div class="copro-form"><p><a href="' . esc_url( $page ) . '">Revenir aux signalements</a></p>' . copro_message()
		. '<form class="pile" method="post" enctype="multipart/form-data" action="' . esc_url( add_query_arg( 'signaler', 1, $page ) ) . '">' . wp_nonce_field( 'copro_signalement', '_wpnonce', true, false ) . '<input type="hidden" name="copro_form" value="signalement">'
		. copro_champ( 'titre', 'Quel est le problème ?', array( 'aide' => 'En quelques mots, par exemple « Lumière du parking en panne ».' ) )
		. copro_champ( 'lieu', 'Où ?', array( 'requis' => false ) )
		. copro_champ( 'texte', 'Description', array( 'type' => 'zone', 'max' => 3000 ) )
		. '<label for="copro-photo">Photo (facultatif)<input type="file" id="copro-photo" name="photo" accept="image/jpeg,image/png,image/webp"></label>'
		. '<p class="aide">Tous les copropriétaires pourront lire ce signalement. Votre nom n\'est montré qu\'au conseil.' . ( $contact ? ' Pour un sujet personnel ou un voisin, <a href="' . esc_url( $contact ) . '">écrivez-nous</a> plutôt.' : '' ) . '</p>'
		. '<button class="btn" type="submit">Envoyer le signalement</button></form></div>';
}

function copro_vue_signalement( $p, $page ) {
	$etat    = copro_signalement_etat( $p->ID );
	$lieu    = get_post_meta( $p->ID, '_copro_lieu', true );
	$conseil = copro_est_conseil();
	$o       = '<div class="copro-form"><p><a href="' . esc_url( $page ) . '">Revenir aux signalements</a></p>' . copro_message()
		. '<h2>' . esc_html( $p->post_title ) . '</h2><p><span class="copro-etat ' . $etat . '">' . esc_html( COPRO_ETATS[ $etat ] ) . '</span></p><p class="aide">' . esc_html( ( $lieu ? $lieu . ', s' : 'S' ) . 'ignalé le ' . get_the_date( 'j F Y', $p ) );
	if ( $conseil ) {
		$u  = get_userdata( (int) get_post_meta( $p->ID, '_copro_auteur', true ) );
		$o .= $u ? ' par ' . esc_html( $u->display_name ) . ' (nom visible du conseil seulement)' : '';
	}
	$o .= '</p>' . ( copro_signalement_passage( $p->ID ) ? '<p><strong>' . esc_html( copro_signalement_passage( $p->ID ) ) . '</strong></p>' : '' ) . wpautop( esc_html( $p->post_content ) );
	foreach ( get_children( array( 'post_parent' => $p->ID, 'post_type' => 'attachment' ) ) as $a ) {
		$o .= '<p><img class="copro-photo" src="' . esc_url( wp_get_attachment_url( $a->ID ) ) . '" alt="Photo du problème"></p>';
	}
	$suivi = get_post_meta( $p->ID, '_copro_suivi' );
	if ( $suivi ) {
		$o .= '<h2>Suivi</h2><ul class="copro-liste">';
		foreach ( array_reverse( $suivi ) as $s ) {
			$o .= '<li><span class="copro-quand">' . esc_html( wp_date( 'j F Y', (int) $s['date'] ) ) . '</span><b>' . esc_html( COPRO_ETATS[ $s['etat'] ] ) . '</b>' . ( empty( $s['passage'] ) ? '' : '<span>' . esc_html( $s['passage'] ) . '</span>' ) . ( $s['texte'] ? '<div>' . wpautop( make_clickable( esc_html( $s['texte'] ) ) ) . '</div>' : '' ) . '</li>';
		}
		$o .= '</ul>';
	}
	if ( $conseil ) {
		$debut   = '<form class="pile" method="post" action="' . esc_url( add_query_arg( 'signalement', $p->ID, $page ) ) . '"%s>' . wp_nonce_field( 'copro_suivi_' . $p->ID, '_wpnonce', true, false ) . '<input type="hidden" name="copro_form" value="suivi"><input type="hidden" name="signalement" value="' . (int) $p->ID . '">';
		$options = '';
		foreach ( COPRO_ETATS as $k => $t ) {
			$options .= '<option value="' . $k . '"' . selected( copro_saisie( 'etat', $etat ), $k, false ) . '>' . esc_html( $t ) . '</option>';
		}
		$o .= '<div class="carte"><h2>Répondre, pour le conseil</h2>' . sprintf( $debut, '' ) . '<label for="copro-etat">Où en est-on ?<select id="copro-etat" name="etat">' . $options . '</select></label>'
			. '<div class="duo">' . copro_champ( 'prestataire', 'Prestataire', array( 'requis' => false, 'valeur' => (string) get_post_meta( $p->ID, '_copro_prestataire', true ) ) ) . copro_champ( 'prevu', 'Date prévue', array( 'type' => 'date', 'requis' => false, 'valeur' => (string) get_post_meta( $p->ID, '_copro_prevu', true ) ) ) . '</div>'
			. copro_champ( 'reponse', 'Message', array( 'type' => 'zone', 'requis' => false, 'max' => 2000, 'aide' => 'Le message, le prestataire et la date sont visibles par tous les copropriétaires, et envoyés à la personne qui a signalé.' ) ) . '<button class="btn" type="submit">Enregistrer</button></form>'
			. sprintf( $debut, ' onsubmit="return confirm(\'Supprimer ce signalement et sa photo ?\')"' ) . '<input type="hidden" name="faire" value="supprimer"><button class="btn clair" type="submit">Supprimer ce signalement</button></form></div>';
	}
	return $o . '</div>';
}

// Un an après la résolution, le nom de l'auteur n'a plus d'utilité.
add_action( 'copro_menage', function () {
	foreach ( get_posts( array( 'post_type' => 'copro_signalement', 'numberposts' => 200, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_copro_auteur', 'compare' => 'EXISTS' ), array( 'key' => '_copro_resolu', 'value' => strtotime( '-' . COPRO_SIGNALEMENT_MOIS . ' months' ), 'compare' => '<', 'type' => 'NUMERIC' ) ) ) ) as $id ) {
		delete_post_meta( $id, '_copro_auteur' );
	}
} );

function copro_signalements_de( $user_id ) {
	return get_posts( array( 'post_type' => 'copro_signalement', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_copro_auteur', 'meta_value' => (int) $user_id ) );
}
