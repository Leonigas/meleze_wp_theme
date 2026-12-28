<?php
/**
 * Qui peut lire un contenu : tout le monde, les copropriétaires, ou le conseil seulement.
 * « Conseil seulement » s'appuie sur l'état « privé » de WordPress : listes, recherche, flux et API le respectent déjà.
 * La marque _copro_conseil garde ce choix sur un brouillon ou un contenu programmé, et l'emporte à la publication.
 */
defined( 'ABSPATH' ) || exit;

const COPRO_LECTEURS_TYPES = array( 'post', 'page', 'copro_date', 'copro_sondage' );

function copro_lecteurs( $post_id ) {
	if ( 'private' === get_post_status( $post_id ) || get_post_meta( $post_id, '_copro_conseil', true ) ) {
		return 'conseil';
	}
	return copro_est_public( $post_id ) ? 'public' : 'membres';
}

function copro_noter_lecteurs( $post_id, $choix ) {
	'conseil' === $choix ? update_post_meta( $post_id, '_copro_conseil', '1' ) : delete_post_meta( $post_id, '_copro_conseil' );
	'public' === $choix ? update_post_meta( $post_id, '_copro_public', '1' ) : delete_post_meta( $post_id, '_copro_public' );
}

/** Choix proposés pour un type de contenu. */
function copro_choix_lecteurs( $type ) {
	$prive = copro_reglage( 'prive' );
	$c     = array(
		'public'  => 'Tout le monde, sans connexion',
		'membres' => $prive ? 'Les copropriétaires' : 'Tout le monde',
		'conseil' => 'Le conseil seulement',
	);
	if ( ! $prive || ! in_array( $type, array( 'post', 'page' ), true ) ) {
		unset( $c['public'] );
	}
	return $c;
}

/** États qu'une liste du site peut montrer à la personne connectée. */
function copro_statuts() {
	return copro_est_conseil() ? array( 'publish', 'private' ) : array( 'publish' );
}
add_filter( 'calme_statuts', 'copro_statuts' );

add_filter( 'private_title_format', function ( $format, $post ) {
	return ! is_admin() && in_array( $post->post_type, COPRO_LECTEURS_TYPES, true ) ? 'Conseil : %s' : $format;
}, 10, 2 );

/** Choix envoyé par l'ancien éditeur : [choix, choix à l'ouverture de la page], ou null. */
function copro_lecteurs_envoyes( $post_id ) {
	if ( ! isset( $_POST['copro_lecteurs'], $_POST['copro_lecteurs_avant'], $_POST['copro_lecteurs_nonce'], $_POST['post_ID'] )
		|| (int) $_POST['post_ID'] !== (int) $post_id || ! wp_verify_nonce( sanitize_key( $_POST['copro_lecteurs_nonce'] ), 'copro_lecteurs' ) ) {
		return null;
	}
	$choix = sanitize_key( $_POST['copro_lecteurs'] );
	return isset( copro_choix_lecteurs( get_post_type( $post_id ) )[ $choix ] ) ? array( $choix, sanitize_key( $_POST['copro_lecteurs_avant'] ) ) : null;
}

add_filter( 'wp_insert_post_data', function ( $d, $brut ) {
	$id = (int) ( $brut['ID'] ?? 0 );
	if ( ! $id || ! in_array( $d['post_type'], COPRO_LECTEURS_TYPES, true ) ) {
		return $d;
	}
	$envoi   = copro_lecteurs_envoyes( $id );
	$conseil = $envoi ? 'conseil' === $envoi[0] : (bool) get_post_meta( $id, '_copro_conseil', true );
	if ( 'publish' === $d['post_status'] && $conseil ) {
		$d['post_status'] = 'private';
	} elseif ( 'private' === $d['post_status'] && $envoi && ! $conseil && 'conseil' === $envoi[1] ) {
		$d['post_status'] = 'publish';
	}
	return $d;
}, 10, 2 );

add_action( 'transition_post_status', function ( $nouveau, $ancien, $post ) {
	if ( ! in_array( $post->post_type, COPRO_LECTEURS_TYPES, true ) ) {
		return;
	}
	if ( 'private' === $nouveau ) {
		copro_noter_lecteurs( $post->ID, 'conseil' );
	} elseif ( 'publish' === $nouveau && get_post_meta( $post->ID, '_copro_conseil', true ) && ! copro_lecteurs_envoyes( $post->ID ) ) {
		// Publication programmée : WordPress ne repasse pas par le filtre ci-dessus.
		wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'private' ) );
	}
}, 1, 3 );

/* Ancien éditeur, et écrans des dates et des sondages */
add_action( 'add_meta_boxes', function ( $type ) {
	if ( ! in_array( $type, COPRO_LECTEURS_TYPES, true ) ) {
		return;
	}
	add_meta_box( 'copro_lecteurs', 'Qui peut lire ?', function ( $post ) {
		$avant = copro_lecteurs( $post->ID );
		wp_nonce_field( 'copro_lecteurs', 'copro_lecteurs_nonce', false );
		echo '<input type="hidden" name="copro_lecteurs_avant" value="' . esc_attr( $avant ) . '">';
		foreach ( copro_choix_lecteurs( $post->post_type ) as $k => $t ) {
			echo '<label style="display:block;margin:6px 0"><input type="radio" name="copro_lecteurs" value="' . esc_attr( $k ) . '" ' . checked( $avant, $k, false ) . '> ' . esc_html( $t ) . '</label>';
		}
	}, $type, 'side', 'high', array( '__back_compat_meta_box' => true ) );
} );
add_action( 'save_post', function ( $id ) {
	$envoi = wp_is_post_revision( $id ) ? null : copro_lecteurs_envoyes( $id );
	if ( $envoi && current_user_can( 'edit_post', $id ) ) {
		copro_noter_lecteurs( $id, 'private' === get_post_status( $id ) ? 'conseil' : $envoi[0] );
	}
} );

/* Éditeur de blocs : le choix part avec l'enregistrement, donc un contenu du conseil n'est jamais visible, même un instant */
add_action( 'rest_api_init', function () {
	register_rest_field( array( 'post', 'page' ), 'copro_lecteurs', array(
		'get_callback'    => function ( $p ) {
			return copro_lecteurs( $p['id'] );
		},
		'update_callback' => function ( $choix, $post ) {
			copro_noter_lecteurs( $post->ID, 'private' === get_post_status( $post->ID ) ? 'conseil' : $choix );
		},
		'schema'          => array( 'type' => 'string', 'enum' => array( 'public', 'membres', 'conseil' ), 'context' => array( 'edit' ) ),
	) );
} );
function copro_lecteurs_rest( $prepare, $requete ) {
	$choix = $requete['copro_lecteurs'];
	if ( ! $choix || is_wp_error( $prepare ) ) {
		return $prepare;
	}
	$id     = (int) ( $prepare->ID ?? 0 );
	$actuel = $id ? get_post_status( $id ) : 'draft';
	$statut = $prepare->post_status ?? $actuel;
	if ( 'conseil' === $choix && 'publish' === $statut ) {
		$prepare->post_status = 'private';
	} elseif ( 'conseil' !== $choix && 'private' === $actuel && ! isset( $prepare->post_status ) && current_user_can( 'post' === get_post_type( $id ) ? 'publish_posts' : 'publish_pages' ) ) {
		$prepare->post_status = 'publish';
	}
	if ( $id ) {
		copro_noter_lecteurs( $id, $choix ); // Avant l'enregistrement, pour que la marque et l'état changent ensemble.
	}
	return $prepare;
}
add_filter( 'rest_pre_insert_post', 'copro_lecteurs_rest', 10, 2 );
add_filter( 'rest_pre_insert_page', 'copro_lecteurs_rest', 10, 2 );

add_action( 'enqueue_block_editor_assets', function () {
	$type = get_current_screen()->post_type ?? '';
	if ( ! in_array( $type, array( 'post', 'page' ), true ) ) {
		return;
	}
	wp_enqueue_script( 'copro-lecteurs', COPRO_URL . 'assets/lecteurs.js', array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-components', 'wp-data' ), COPRO_VERSION, true );
	$options = array();
	foreach ( copro_choix_lecteurs( $type ) as $k => $t ) {
		$options[] = array( 'value' => $k, 'label' => $t );
	}
	wp_add_inline_script( 'copro-lecteurs', 'window.coproLecteurs=' . wp_json_encode( $options ) . ';', 'before' );
} );

// La liste des fichiers montrerait les noms des documents du conseil. Un copropriétaire n'en a pas l'usage.
add_filter( 'rest_pre_dispatch', function ( $r, $serveur, $requete ) {
	if ( null === $r && preg_match( '#^/+wp/v2/media#i', $requete->get_route() ) && ! current_user_can( 'upload_files' ) ) {
		return new WP_Error( 'copro_reserve', 'La liste des fichiers est réservée aux gestionnaires.', array( 'status' => 403 ) );
	}
	return $r;
}, 11, 3 );
