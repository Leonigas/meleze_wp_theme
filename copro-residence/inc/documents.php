<?php
/**
 * Fichiers téléversés (PDF, plans, photos) : le serveur les confie à WordPress, qui vérifie le compte avant de les envoyer.
 */
defined( 'ABSPATH' ) || exit;

function copro_regles_fichiers() {
	$base   = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	// Images envoyées directement par le serveur : utile aux articles de dizaines de photos sur un petit hébergement. Les photos de signalement et de profil, et l'aperçu d'un PDF, restent vérifiés.
	$images = copro_reglage( 'images_directes' ) ? array(
		'RewriteCond %{REQUEST_URI} !/(' . COPRO_DOSSIER_SIGNALEMENTS . '|' . COPRO_DOSSIER_PROFILS . '|ultimatemember)/',
		'RewriteCond %{REQUEST_URI} !-pdf(-[0-9]+x[0-9]+)?\.jpe?g$ [NC]',
		'RewriteRule \.(jpe?g|png|gif|webp|avif|svg|ico)$ - [NC,L]',
	) : array();
	return array(
		'<IfModule mod_rewrite.c>',
		'RewriteEngine On',
		...$images,
		'RewriteCond %{REQUEST_FILENAME} -d',
		'RewriteRule ^ - [F]',
		'RewriteRule ^(.+)$ ' . ( $base ? $base : '/' ) . 'index.php?copro_fichier=$1 [L,B]',
		'</IfModule>',
		'<IfModule !mod_rewrite.c>',
		'Require all denied',
		'</IfModule>',
	);
}

/** Écrit les règles dans le dossier des fichiers (Apache et LiteSpeed, donc la plupart des hébergements mutualisés). Même sur un site ouvert : les documents du conseil restent réservés. */
function copro_proteger_dossier() {
	if ( copro_a_reprendre() ) {
		return true; // La protection en place reste jusqu'à la reprise.
	}
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	$dossier = wp_upload_dir( null, false )['basedir'];
	if ( ! wp_mkdir_p( $dossier ) ) {
		return false;
	}
	// Ancienne protection par document : elle passerait avant la nôtre et ne connaît pas les contenus du conseil.
	$f = $dossier . '/.htaccess';
	if ( file_exists( $f ) && false !== strpos( (string) file_get_contents( $f ), 'residence_document' ) ) {
		file_put_contents( $f, preg_replace( '#^RewriteRule [^\n]*index\.php\?residence_document=[^\n]*\n#m', '', file_get_contents( $f ) ) );
	}
	return insert_with_markers( $f, 'Copro documents', copro_regles_fichiers() );
}

/** Nom d'un fichier sans la taille ajoutée par WordPress : « 2026/01/photo-300x200.jpg » devient « 2026/01/photo.jpg ». */
function copro_fichier_origine( $chemin ) {
	return preg_replace( '#(-scaled|-rotated)?(-\d+x\d+)?(\.[a-z0-9]+)$#i', '$3', $chemin );
}

/** Fichiers du site cités dans un texte, sans la taille ajoutée par WordPress. */
function copro_chemins( $texte ) {
	$base = wp_parse_url( wp_upload_dir( null, false )['baseurl'], PHP_URL_PATH );
	preg_match_all( '#' . preg_quote( $base, '#' ) . '/([^"\'\s<>?\#)\\\\]+)#', $texte, $m );
	return array_unique( array_map( function ( $f ) {
		return copro_fichier_origine( rawurldecode( html_entity_decode( $f, ENT_QUOTES, 'UTF-8' ) ) );
	}, $m[1] ) );
}

/** Texte d'un contenu, avec l'adresse de son image mise en avant. */
function copro_texte_fichiers( $p ) {
	$une = (int) get_post_thumbnail_id( $p->ID );
	return $p->post_content . "\n" . ( $une ? wp_get_attachment_url( $une ) . "\n" : '' );
}

/** Fichier utilisé seulement dans des contenus réservés au conseil (brouillons et corbeille compris). */
function copro_fichier_du_conseil( $relatif ) {
	global $wpdb;
	// L'aperçu d'un PDF, « devis-pdf-212x300.jpg », suit le PDF.
	$fichiers = array_unique( array( copro_fichier_origine( $relatif ), preg_replace( '#-pdf\.jpg$#i', '.pdf', copro_fichier_origine( $relatif ) ) ) );
	$conseil  = $wpdb->get_results( "SELECT ID, post_content, post_parent FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','attachment') AND (post_status = 'private' OR ID IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_copro_conseil'))" );
	if ( ! $conseil ) {
		return false;
	}
	$chemins = array();
	foreach ( $conseil as $p ) {
		$chemins = array_merge( $chemins, copro_chemins( copro_texte_fichiers( $p ) ) );
	}
	$ids     = implode( ',', array_map( 'intval', wp_list_pluck( $conseil, 'ID' ) ) );
	$joints  = $wpdb->get_col( "SELECT m.meta_value FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_wp_attached_file' WHERE p.post_type = 'attachment' AND p.post_parent IN ($ids)" ); // phpcs:ignore -- entiers.
	$chemins = array_merge( $chemins, array_map( 'copro_fichier_origine', $joints ) );
	if ( ! array_intersect( $fichiers, $chemins ) ) {
		return false;
	}
	// Aussi utilisé dans un contenu publié pour tous, ou dans les réglages du thème : il n'est plus réservé.
	foreach ( $wpdb->get_results( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page') AND ID NOT IN ($ids)" ) as $p ) { // phpcs:ignore -- entiers.
		if ( array_intersect( $fichiers, copro_chemins( copro_texte_fichiers( $p ) ) ) ) {
			return false;
		}
	}
	return ! array_intersect( $fichiers, copro_fichiers_publics() );
}

/** Fichiers montrés aux visiteurs : logo et photos du thème, icône, et fichiers des pages publiques. */
function copro_fichiers_publics() {
	$texte = '';
	$mods  = (array) get_theme_mods();
	array_walk_recursive( $mods, function ( $v ) use ( &$texte ) {
		$texte .= is_string( $v ) ? $v . "\n" : '';
	} );
	$ids = array( (int) get_option( 'site_icon' ), (int) get_theme_mod( 'custom_logo' ) );
	$publics = get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => '_copro_public', 'meta_value' => '1' ) );
	if ( 'page' === get_option( 'show_on_front' ) && get_post( (int) get_option( 'page_on_front' ) ) ) {
		$publics[] = get_post( (int) get_option( 'page_on_front' ) );
	}
	foreach ( $publics as $p ) {
		if ( '' === $p->post_password ) {
			$texte .= $p->post_content . "\n";
			$ids[]  = (int) get_post_thumbnail_id( $p );
		}
	}
	foreach ( array_filter( $ids ) as $id ) {
		$texte .= wp_get_attachment_url( $id ) . "\n";
	}
	return copro_chemins( $texte );
}

add_action( 'init', function () {
	if ( isset( $_GET['copro_fichier'] ) && is_string( $_GET['copro_fichier'] ) ) {
		copro_envoyer_fichier( wp_unslash( $_GET['copro_fichier'] ) );
	}
}, 99 );

function copro_envoyer_fichier( $demande ) {
	$racine = realpath( wp_upload_dir( null, false )['basedir'] );
	$chemin = false === strpos( $demande, "\0" ) ? realpath( $racine . '/' . $demande ) : false;
	$public = ! copro_ferme();
	$trouve = $chemin && 0 === strpos( $chemin, $racine . DIRECTORY_SEPARATOR ) && is_file( $chemin );
	// Type connu de WordPress seulement : jamais de code, de sauvegarde ni de fichier caché.
	$types  = wp_get_mime_types() + array( 'svg' => 'image/svg+xml' );
	$type   = $trouve ? wp_check_filetype( $chemin, $types )['type'] : false;
	$relatif = $trouve ? str_replace( DIRECTORY_SEPARATOR, '/', substr( $chemin, strlen( $racine ) + 1 ) ) : '';
	if ( ! $public && $trouve ) {
		$public = in_array( copro_fichier_origine( $relatif ), copro_fichiers_publics(), true );
	}
	if ( $public && $trouve && ! copro_est_membre() && 0 === strpos( $relatif, COPRO_DOSSIER_SIGNALEMENTS . '/' ) ) {
		$public = false;
	}
	if ( $public && $trouve && ! copro_est_conseil() && copro_fichier_du_conseil( $relatif ) ) {
		$type   = false; // Même réponse à un membre que pour un fichier qui n'existe pas.
		$public = copro_est_membre();
	}
	if ( $trouve && 0 === strpos( $relatif, COPRO_DOSSIER_PROFILS . '/' ) ) {
		$public = copro_profil_visible( $relatif );
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	if ( ! $public ) {
		// Même réponse, que le fichier existe ou non.
		if ( preg_match( '#\.(jpe?g|png|gif|webp|avif|svg|ico)$#i', $demande ) ) {
			status_header( 403 );
			exit;
		}
		$url = wp_upload_dir( null, false )['baseurl'] . '/' . implode( '/', array_map( 'rawurlencode', explode( '/', $demande ) ) );
		wp_safe_redirect( copro_adresse_connexion( $url ) );
		exit;
	}
	if ( ! $type || preg_match( '#(^|/)\.|\.(php\d*|phtml|phar|html?|js|css)$#i', $demande ) ) {
		status_header( 404 );
		exit;
	}
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	$taille = filesize( $chemin );
	$debut  = 0;
	$fin    = $taille - 1;
	$etat   = 200;
	if ( isset( $_SERVER['HTTP_RANGE'] ) && preg_match( '#^bytes=(\d*)-(\d*)$#', $_SERVER['HTTP_RANGE'], $m ) && '' !== $m[1] . $m[2] ) {
		$debut = '' === $m[1] ? max( 0, $taille - (int) $m[2] ) : (int) $m[1];
		$fin   = '' === $m[1] || '' === $m[2] ? $fin : min( $fin, (int) $m[2] );
		if ( $debut > $fin ) {
			status_header( 416 );
			header( 'Content-Range: bytes */' . $taille );
			exit;
		}
		$etat = 206;
	}
	status_header( $etat );
	$cache = gmdate( 'D, d M Y H:i:s', filemtime( $chemin ) ) . ' GMT';
	header( 'Content-Type: ' . $type );
	header( 'X-Content-Type-Options: nosniff' );
	header( "Content-Security-Policy: script-src 'none'" );
	header( 'Cache-Control: private, max-age=3600' );
	header_remove( 'Expires' );
	header( 'Last-Modified: ' . $cache );
	header( 'Accept-Ranges: bytes' );
	header( 'Content-Length: ' . ( $fin - $debut + 1 ) );
	header( "Content-Disposition: inline; filename*=UTF-8''" . rawurlencode( basename( $chemin ) ) );
	if ( 206 === $etat ) {
		header( "Content-Range: bytes $debut-$fin/$taille" );
	}
	if ( 'HEAD' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		exit;
	}
	set_time_limit( 0 );
	$f = fopen( $chemin, 'rb' );
	fseek( $f, $debut );
	for ( $reste = $fin - $debut + 1; $reste > 0 && ! feof( $f ) && ! connection_aborted(); $reste -= 262144 ) {
		echo fread( $f, min( 262144, $reste ) ); // phpcs:ignore -- contenu binaire.
		flush();
	}
	fclose( $f );
	exit;
}
