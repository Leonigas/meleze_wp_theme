<?php
/**
 * Contenu des articles : documents PDF en lignes simples, images.
 */
defined( 'ABSPATH' ) || exit;

// Bloc Fichier : le nom, un bouton Ouvrir, un lien Télécharger.
add_filter( 'render_block_core/file', function ( $html, $bloc ) {
	if ( is_admin() || is_feed() || ! preg_match_all( '#<a\b[^>]*href="([^"]+)"[^>]*>(.*?)</a>#s', $html, $m ) ) {
		return $html;
	}
	$url = html_entity_decode( $m[1][0], ENT_QUOTES, 'UTF-8' );
	$nom = false === strpos( $m[0][0], 'wp-block-file__button' ) ? trim( html_entity_decode( wp_strip_all_tags( $m[2][0] ), ENT_QUOTES, 'UTF-8' ) ) : '';
	if ( '' === $nom ) {
		$nom = pathinfo( rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) ), PATHINFO_FILENAME );
	}
	$ext = strtoupper( pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
	return '<div class="doc"><span>' . esc_html( $nom ) . '<small>' . esc_html( $ext ) . '</small></span><a class="btn" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( 'Ouvrir ' . $nom ) . '">Ouvrir</a><a href="' . esc_url( $url ) . '" download aria-label="' . esc_attr( 'Télécharger ' . $nom ) . '">Télécharger</a></div>';
}, 10, 2 );

// Blocs Image laissés vides dans l'éditeur : rien à afficher.
add_filter( 'render_block_core/image', function ( $html ) {
	return is_admin() || preg_match( '#<img\b[^>]*\ssrc=#i', $html ) ? $html : '';
} );

add_filter( 'the_content', function ( $c ) {
	if ( is_admin() || is_feed() || false === strpos( $c, 'class="doc"' ) ) {
		return $c;
	}
	$doc = '<div class="doc">.*?</div>';
	if ( is_page() ) {
		// Un titre suivi d'un seul document : le titre devient le nom du document.
		$c = preg_replace( '#<h[2-4][^>]*>((?:(?!</h[2-4]>).)*)</h[2-4]>\s*<div class="doc"><span>(.*?)<small>(.*?)</small></span>(.*?</div>)(?!\s*<div class="doc">)#s', '<div class="doc"><span>$1<small>$3, $2</small></span>$4', $c );
		return $c;
	}
	// Les documents placés en fin d'article sont annoncés par un titre.
	return preg_replace_callback( '#((?:' . $doc . '\s*)+)(?:<p[^>]*>(?:\s|&nbsp;)*</p>\s*)*$#s', function ( $m ) {
		$n = substr_count( $m[1], 'class="doc"' );
		return '<section class="docs"><h2>Document' . ( $n > 1 ? 's' : '' ) . '</h2>' . $m[1] . '</section>';
	}, $c );
}, 20 );

/** Toutes les images d'un article, pour la page des plans. */
function calme_images( $post ) {
	preg_match_all( '#<img\b[^>]*>#i', do_blocks( $post->post_content ), $m );
	return $m[0];
}
