<?php
/**
 * Fichiers téléversés (PDF, plans, photos) : le serveur les confie à WordPress, qui vérifie le compte avant de les envoyer.
 */
defined( 'ABSPATH' ) || exit;

function copro_regles_fichiers() {
	$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	return array(
		'<IfModule mod_rewrite.c>',
		'RewriteEngine On',
		'RewriteCond %{REQUEST_FILENAME} -d',
		'RewriteRule ^ - [F]',
		'RewriteRule ^(.+)$ ' . ( $base ? $base : '/' ) . 'index.php?copro_fichier=$1 [L,B]',
		'</IfModule>',
		'<IfModule !mod_rewrite.c>',
		'Require all denied',
		'</IfModule>',
	);
}

/** Écrit ou retire les règles dans le dossier des fichiers (Apache et LiteSpeed, donc la plupart des hébergements mutualisés). */
function copro_proteger_dossier() {
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	$dossier = wp_upload_dir( null, false )['basedir'];
	if ( ! wp_mkdir_p( $dossier ) ) {
		return false;
	}
	return insert_with_markers( $dossier . '/.htaccess', 'Copro documents', copro_reglage( 'prive' ) ? copro_regles_fichiers() : array() );
}

/** Nom d'un fichier sans la taille ajoutée par WordPress : « 2026/01/photo-300x200.jpg » devient « 2026/01/photo.jpg ». */
function copro_fichier_origine( $chemin ) {
	return preg_replace( '#(-scaled|-rotated)?(-\d+x\d+)?(\.[a-z0-9]+)$#i', '$3', $chemin );
}

/** Fichiers montrés aux visiteurs : logo et photos du thème, icône, et fichiers des pages publiques. */
function copro_fichiers_publics() {
	$base  = wp_parse_url( wp_upload_dir( null, false )['baseurl'], PHP_URL_PATH );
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
	preg_match_all( '#' . preg_quote( $base, '#' ) . '/([^"\'\s<>?\#)\\\\]+)#', $texte, $m );
	return array_unique( array_map( function ( $f ) {
		return copro_fichier_origine( rawurldecode( $f ) );
	}, $m[1] ) );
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
	if ( ! $public && $trouve ) {
		$relatif = str_replace( DIRECTORY_SEPARATOR, '/', substr( $chemin, strlen( $racine ) + 1 ) );
		$public  = in_array( copro_fichier_origine( $relatif ), copro_fichiers_publics(), true );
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
