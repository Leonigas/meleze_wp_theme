<?php
/**
 * Menu, en-tête et liens vers les pages de compte.
 */
defined( 'ABSPATH' ) || exit;

function calme_chevron( $sens = 'droite' ) {
	$d = 'droite' === $sens ? 'M2 2 L8 8 L2 14' : 'M8 2 L2 8 L8 14';
	return '<svg width="10" height="16" viewBox="0 0 10 16" aria-hidden="true" focusable="false"><path d="' . $d . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
}

/** Adresse d'une page du site d'après son nom court, ou celle de secours. */
function calme_page( $slug, $secours = '' ) {
	$p = get_page_by_path( $slug );
	return $p && 'publish' === $p->post_status ? get_permalink( $p ) : $secours;
}

function calme_lien_deconnexion() {
	return calme_page( 'deconnexion', wp_logout_url( home_url( '/' ) ) );
}

/**
 * Entrées du menu : celles d'Apparence > Menus si un menu est assigné, sinon celles de l'identité.
 * La description d'une entrée la fait apparaître dans la liste de l'accueil ; l'attribut de titre donne le mot du lien (Lire, Voir).
 */
function calme_menu() {
	static $menu = null;
	if ( null !== $menu ) {
		return $menu;
	}
	$menu = array();
	$lieu = get_nav_menu_locations()['principal'] ?? 0;
	$pris = $lieu ? wp_get_nav_menu_items( $lieu ) : false;
	if ( $pris ) {
		foreach ( $pris as $e ) {
			// Rubrique encore vide : cachée si l'extension le demande, elle revient avec son premier article.
			if ( 'category' === $e->object && apply_filters( 'calme_cacher_vides', false ) && ! calme_rubrique_remplie( (int) $e->object_id ) ) {
				continue;
			}
			$menu[] = array( $e->title, $e->url, trim( $e->description ), $e->attr_title ? $e->attr_title : 'Voir' );
		}
	} else {
		$prevu = calme_identites()[ calme_identite() ]['menu'];
		foreach ( $prevu as $e ) {
			$menu[] = array( $e[0], home_url( $e[1] ), $e[2], $e[3] );
		}
		if ( ! $prevu ) {
			// Sans menu : les rubriques du site, puis la page Contact.
			foreach ( get_categories( array( 'parent' => 0, 'number' => 7, 'orderby' => 'count', 'order' => 'DESC' ) ) as $c ) {
				$desc   = trim( wp_strip_all_tags( $c->description ) );
				$menu[] = array( $c->name, get_category_link( $c ), $desc ? $desc : sprintf( 1 === (int) $c->count ? '%d publication' : '%d publications', $c->count ), 'Voir' );
			}
			if ( calme_page( 'contact' ) ) {
				$menu[] = array( 'Contact', calme_page( 'contact' ), '', '' );
			}
		}
	}
	return $menu;
}

/** Le compte de WordPress ne dépend pas de la personne qui lit ; les contenus réservés ne comptent que pour ceux qui y ont droit. */
function calme_rubrique_remplie( $cat ) {
	$terme = get_term( $cat, 'category' );
	return $terme instanceof WP_Term && $terme->count > 0 || (bool) get_posts( array( 'category' => $cat, 'numberposts' => 1, 'fields' => 'ids', 'post_status' => apply_filters( 'calme_statuts', 'publish' ) ) );
}

function calme_chemin( $url ) {
	return trailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
}

/** Rubrique d'un article : la première qui figure au menu, sinon la première. */
function calme_rubrique( $post_id ) {
	$cats = get_the_category( $post_id );
	if ( ! $cats ) {
		return null;
	}
	$chemins = array_map( 'calme_chemin', array_column( calme_menu(), 1 ) );
	foreach ( $cats as $c ) {
		if ( in_array( calme_chemin( get_category_link( $c ) ), $chemins, true ) ) {
			return $c;
		}
	}
	return $cats[0];
}

function calme_chemin_actif() {
	if ( is_front_page() ) {
		return calme_chemin( home_url( '/' ) );
	}
	if ( is_singular( 'post' ) ) {
		$c = calme_rubrique( get_queried_object_id() );
		return $c ? calme_chemin( get_category_link( $c ) ) : '';
	}
	if ( is_category() ) {
		return calme_chemin( get_category_link( get_queried_object() ) );
	}
	return is_page() ? calme_chemin( get_permalink( get_queried_object_id() ) ) : '';
}

function calme_nav( $classe = '' ) {
	$actif = calme_chemin_actif();
	$o     = '<nav class="menu ' . esc_attr( $classe ) . '" aria-label="Menu principal">';
	foreach ( array_merge( array( array( 'Accueil', home_url( '/' ) ) ), calme_menu() ) as $e ) {
		if ( 'Accueil' === $e[0] && calme_chemin( $e[1] ) !== calme_chemin( home_url( '/' ) ) ) {
			continue;
		}
		$ici = $actif && calme_chemin( $e[1] ) === $actif;
		$o  .= '<a href="' . esc_url( $e[1] ) . '"' . ( $ici ? ' aria-current="page"' : '' ) . '>' . esc_html( $e[0] ) . '</a>';
	}
	if ( 'large' !== $classe || ! apply_filters( 'calme_menu_une_ligne', false ) ) {
		return $o . '</nav>';
	}
	// Menu sur une ligne : ce qui dépasse passe dans « Plus ». Sans JavaScript, le menu revient à la ligne.
	return $o . '<details class="plus" hidden><summary>Plus</summary><div></div></details></nav><script>' . file_get_contents( get_template_directory() . '/assets/menu.js' ) . '</script>';
}

function calme_recherche( $id, $indice = 'Un mot à chercher', $valeur = '' ) {
	return '<form class="cherche" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '"><input id="' . esc_attr( $id ) . '" type="search" name="s" required aria-label="Rechercher sur le site" placeholder="' . esc_attr( $indice ) . '" value="' . esc_attr( $valeur ) . '"><button type="submit" class="btn clair">Rechercher</button></form>';
}

function calme_rubriques() {
	$o = '<ul class="lignes">';
	foreach ( calme_menu() as $e ) {
		if ( '' === $e[2] ) {
			continue;
		}
		$o .= '<li><a class="l" href="' . esc_url( $e[1] ) . '"><b>' . esc_html( $e[0] ) . '</b><span class="d">' . esc_html( $e[2] ) . '</span>' . calme_aller( $e[3] ) . '</a></li>';
	}
	return $o . '</ul>';
}

function calme_aller( $mot ) {
	return '<span class="aller"><span>' . esc_html( $mot ) . '</span>' . calme_chevron() . '</span>';
}

function calme_question() {
	if ( ! calme_page( 'contact' ) && ! calme( 'mail' ) ) {
		return '';
	}
	return '<div class="question"><h2>Une question ?</h2><a class="btn" href="' . esc_url( calme_page( 'contact', 'mailto:' . calme( 'mail' ) ) ) . '">' . esc_html( calme( 'ecrire' ) ) . '</a></div>';
}
