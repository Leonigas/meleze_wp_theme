<?php
/**
 * Thème Calme : un seul thème, deux identités au choix.
 */
defined( 'ABSPATH' ) || exit;

define( 'CALME_VERSION', '1.14.0' );

require get_template_directory() . '/inc/identites.php';
require get_template_directory() . '/inc/teinte.php';
require get_template_directory() . '/inc/assemblee.php';
require get_template_directory() . '/inc/personnaliser.php';
require get_template_directory() . '/inc/navigation.php';
require get_template_directory() . '/inc/listes.php';
require get_template_directory() . '/inc/contenu.php';
require get_template_directory() . '/inc/comptes.php';
require get_template_directory() . '/inc/mises-a-jour.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/editeur.css' );
	register_nav_menus( array( 'principal' => 'Menu principal et rubriques de l\'accueil' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'calme', $uri . '/assets/calme.css', array(), (string) filemtime( $dir . '/assets/calme.css' ) );
	wp_add_inline_style( 'calme', calme_css_reglages() );
	if ( is_singular() || is_category() ) {
		wp_enqueue_script( 'calme-images', $uri . '/assets/images.js', array(), (string) filemtime( $dir . '/assets/images.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}, 20 );

// Les styles d'Ultimate Member se chargent avant ceux du thème.
add_action( 'wp_enqueue_scripts', function () {
	$styles = wp_styles();
	if ( isset( $styles->registered['calme'] ) && isset( $styles->registered['um_default_css'] ) && wp_style_is( 'um_default_css', 'enqueued' ) ) {
		$styles->registered['calme']->deps[] = 'um_default_css';
	}
}, 9999 );
