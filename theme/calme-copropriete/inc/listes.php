<?php
/**
 * Listes de publications : résumé, nombre de documents, classement par année.
 */
defined( 'ABSPATH' ) || exit;

function calme_jour( $post, $annee = false ) {
	$j = (int) get_the_date( 'j', $post );
	return ( 1 === $j ? '1er' : $j ) . ' ' . get_the_date( $annee ? 'F Y' : 'F', $post );
}

function calme_texte( $post ) {
	$html = preg_replace( '#<div[^>]*class="[^"]*wp-block-file[^"]*"[^>]*>.*?</div>#s', ' ', strip_shortcodes( $post->post_content ) );
	$html = preg_replace( '#</(p|li|h\d|div|figure)>|<br\s*/?>#i', ' ', $html );
	$t    = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
	$t    = preg_replace( '#(plus d.informations\s+sur\s*:?\s*)?https?://\S+#iu', ' ', $t );
	return trim( preg_replace( '/[\s\x{00a0}]+/u', ' ', $t ) );
}

function calme_resume( $post, $mot = '' ) {
	if ( post_password_required( $post ) ) {
		return '';
	}
	$t = calme_texte( $post );
	$i = '' !== $mot ? mb_stripos( $t, $mot ) : false;
	if ( $i && $i > 90 ) {
		$t = '... ' . preg_replace( '/^\S*\s/u', '', mb_substr( $t, $i - 60 ) );
	}
	return wp_trim_words( $t, 18, '...' );
}

function calme_pluriel( $n, $mot ) {
	return $n . ' ' . $mot . ( $n > 1 ? 's' : '' );
}

/** « 2 documents, 3 photos, 4 commentaires » */
function calme_contenu( $post ) {
	$c = $post->post_content;
	$o = array();
	$d = substr_count( $c, '<!-- wp:file {' );
	$p = preg_match_all( '#<img\b[^>]*\ssrc=#i', $c );
	if ( $d ) {
		$o[] = calme_pluriel( $d, 'document' );
	}
	if ( $p ) {
		$o[] = calme_pluriel( $p, 'photo' );
	}
	if ( calme( 'commentaires' ) && $post->comment_count ) {
		$o[] = calme_pluriel( (int) $post->comment_count, 'commentaire' );
	}
	return implode( ', ', $o );
}

/** $avec : resume, rubrique, annee, mot */
function calme_ligne( $post, $avec = array() ) {
	$r    = empty( $avec['resume'] ) ? '' : calme_resume( $post, $avec['mot'] ?? '' );
	$plus = calme_contenu( $post );
	if ( ! empty( $avec['rubrique'] ) && 'post' === $post->post_type ) {
		$c    = calme_rubrique( $post->ID );
		$plus = implode( ', ', array_filter( array( $c ? $c->name : '', $plus ) ) );
	}
	$quand = 'post' === $post->post_type ? calme_jour( $post, ! empty( $avec['annee'] ) || ( ! empty( $avec['rubrique'] ) && get_the_date( 'Y', $post ) !== wp_date( 'Y' ) ) ) : 'Page';
	return '<li><a class="l" href="' . esc_url( get_permalink( $post ) ) . '"><span class="quand">' . esc_html( $quand ) . '</span><span><b>' . esc_html( wp_strip_all_tags( get_the_title( $post ) ) ) . '</b>'
		. ( $r ? '<span class="resume">' . esc_html( $r ) . '</span>' : '' )
		. ( $plus ? '<span class="plus">' . esc_html( $plus ) . '</span>' : '' )
		. '</span>' . calme_aller( 'Lire' ) . '</a></li>';
}

function calme_pages_suivantes( $plus_ancien = 'Voir les articles plus anciens' ) {
	global $wp_query;
	$n = (int) $wp_query->max_num_pages;
	if ( $n < 2 ) {
		return;
	}
	$page = max( 1, (int) get_query_var( 'paged' ) );
	echo '<nav class="pages" aria-label="Pages">';
	if ( $page > 1 ) {
		echo '<a class="btn clair" href="' . esc_url( get_pagenum_link( $page - 1 ) ) . '">Revenir aux plus récents</a>';
	}
	if ( $page < $n ) {
		echo '<a class="btn clair" href="' . esc_url( get_pagenum_link( $page + 1 ) ) . '">' . esc_html( $plus_ancien ) . '</a>';
	}
	echo '<span class="note">Page ' . (int) $page . ' sur ' . (int) $n . '</span></nav>';
}

/** Une rubrique ou une archive : le plus récent en avant, puis les autres par année. */
function calme_liste_par_annee() {
	global $wp_query;
	$posts = $wp_query->posts;
	if ( ! $posts ) {
		echo '<section class="recent"><h2>Aucune publication pour le moment</h2><p>Les prochaines publications de cette rubrique seront listées ici.</p></section>';
		return;
	}
	if ( ! is_paged() ) {
		$p = array_shift( $posts );
		$r = calme_resume( $p );
		$d = calme_contenu( $p );
		echo '<section class="recent"><p class="note">Le plus récent, ' . esc_html( calme_jour( $p, true ) ) . '</p><h2>' . esc_html( wp_strip_all_tags( get_the_title( $p ) ) ) . '</h2>'
			. ( $r ? '<p>' . esc_html( $r ) . '</p>' : '' ) . ( $d ? '<p class="note">' . esc_html( $d ) . '</p>' : '' )
			. '<a class="btn" href="' . esc_url( get_permalink( $p ) ) . '">Lire l\'article</a></section>';
	}
	$annee = '';
	foreach ( $posts as $p ) {
		$a = get_the_date( 'Y', $p );
		if ( $a !== $annee ) {
			echo ( $annee ? '</ul>' : '' ) . '<h2 class="annee">' . esc_html( $a ) . '</h2><ul class="lignes pub">';
			$annee = $a;
		}
		echo calme_ligne( $p, array( 'resume' => true ) ); // phpcs:ignore -- échappé dans calme_ligne().
	}
	echo $annee ? '</ul>' : '';
	calme_pages_suivantes();
}
