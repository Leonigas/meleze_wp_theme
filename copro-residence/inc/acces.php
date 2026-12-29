<?php
/**
 * Accès réservé : sans compte validé, seules l'accueil (au choix) et les pages marquées « visibles sans connexion » s'ouvrent.
 */
defined( 'ABSPATH' ) || exit;

/** Membre : connecté avec un compte validé. Le rôle « en attente » n'a aucun droit, même pas « read ». */
function copro_est_membre() {
	return is_user_logged_in() && current_user_can( 'read' );
}

/** Conseil syndical ou bureau, gestionnaires et administrateurs : ceux qui lisent les contenus « privés » de WordPress. */
function copro_est_conseil( $user_id = 0 ) {
	return user_can( $user_id ? $user_id : get_current_user_id(), 'read_private_posts' );
}

function copro_ferme() {
	return copro_reglage( 'prive' ) && ! copro_est_membre();
}

function copro_est_public( $post_id ) {
	return '1' === get_post_meta( $post_id, '_copro_public', true );
}

function copro_adresse_connexion( $retour = '' ) {
	$page = copro_page( 'connexion' );
	if ( ! $page ) {
		return wp_login_url( $retour );
	}
	return $retour ? add_query_arg( 'retour', rawurlencode( $retour ), $page ) : $page;
}

function copro_adresse_actuelle() {
	$hote = wp_parse_url( home_url() );
	return $hote['scheme'] . '://' . $hote['host'] . ( isset( $hote['port'] ) ? ':' . $hote['port'] : '' ) . esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) );
}

// Avant redirect_canonical (10), qui révélerait le titre d'un article par son adresse.
add_action( 'template_redirect', function () {
	if ( ! copro_reglage( 'prive' ) ) {
		return;
	}
	if ( is_user_logged_in() ) {
		// Une page de membre ne doit jamais être gardée par une extension de cache.
		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
		nocache_headers();
	}
	if ( ! copro_ferme() || is_robots() || is_favicon() ) {
		return;
	}
	if ( ! is_feed() && ! is_embed() && ( ( is_front_page() && copro_reglage( 'accueil_public' ) ) || ( is_singular() && copro_est_public( get_queried_object_id() ) ) ) ) {
		return;
	}
	$connexion = copro_page( 'connexion' );
	if ( $connexion && is_page( 'connexion' ) ) {
		return;
	}
	nocache_headers();
	wp_safe_redirect( copro_adresse_connexion( copro_adresse_actuelle() ) );
	exit;
}, 0 );

// Listes (accueil, plan du site, extensions) : un visiteur n'y voit que les contenus publics.
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! did_action( 'init' ) || ! copro_ferme() || ( $q->is_main_query() && $q->is_singular() ) ) {
		return;
	}
	$types = array_filter( (array) $q->get( 'post_type' ) );
	if ( $types && ! in_array( 'any', $types, true ) && ! array_intersect( $types, array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) ) ) {
		return;
	}
	$meta   = (array) $q->get( 'meta_query' );
	$public = array( 'key' => '_copro_public', 'value' => '1' );
	$q->set( 'meta_query', array_filter( $meta ) ? array( 'relation' => 'AND', $meta, $public ) : array( $public ) );
}, 999 );

// API REST : contenus fermés aux visiteurs. Les autres routes (connexion d'outils, formulaires) gardent leurs propres règles.
add_filter( 'rest_pre_dispatch', function ( $r, $serveur, $requete ) {
	if ( copro_ferme() && preg_match( '#^/+(wp|oembed|batch|wp-block-editor|wp-site-health|wp-abilities)/#i', $requete->get_route() ) ) {
		return new WP_Error( 'copro_reserve', 'Ce site est réservé aux copropriétaires.', array( 'status' => 401 ) );
	}
	return $r;
}, 10, 3 );

add_filter( 'xmlrpc_methods', function ( $m ) {
	return copro_reglage( 'prive' ) ? array() : $m;
} );
add_filter( 'comments_open', function ( $ouvert ) {
	return $ouvert && ! copro_ferme();
}, 99 );
// Le plan du site ne liste jamais les personnes.
add_filter( 'wp_sitemaps_add_provider', function ( $p, $nom ) {
	return 'users' === $nom ? false : $p;
}, 10, 2 );
add_filter( 'wp_headers', function ( $h ) {
	if ( ! get_option( 'blog_public' ) ) {
		$h['X-Robots-Tag'] = 'noindex, nofollow';
	}
	return $h;
} );
