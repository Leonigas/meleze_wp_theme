<?php
/**
 * Allure « La teinte » : les couleurs du site viennent de la photo d'accueil.
 * Facultative : sans ce choix dans Personnaliser, aucune page ne change.
 */
defined( 'ABSPATH' ) || exit;

function calme_est_teinte() {
	return 'teinte' === calme( 'allure' );
}

/** Photo livrée avec le thème enfant d'une résidence : son fichier, ou vide. */
function calme_photo_enfant( $url ) {
	$racine = get_stylesheet_directory_uri() . '/';
	$f      = is_child_theme() && 0 === strpos( $url, $racine ) && ! strpos( $url, '..' ) ? get_stylesheet_directory() . '/' . substr( $url, strlen( $racine ) ) : '';
	return $f && preg_match( '/\.(jpe?g|png|webp)$/i', $f ) && is_file( $f ) ? $f : '';
}

/** Vrai si la photo peut être lue ici : médiathèque ou thème enfant. */
function calme_photo_lisible( $url ) {
	return calme_piece( $url ) || calme_photo_enfant( $url );
}

/** Fichier d'une photo du site, en taille réduite si elle existe ; vide sinon. */
function calme_fichier_photo( $url, $largeur = 0 ) {
	if ( calme_photo_enfant( $url ) ) {
		return calme_photo_enfant( $url );
	}
	$id = calme_piece( $url );
	$f  = $id ? (string) get_attached_file( $id ) : '';
	$m  = $id ? wp_get_attachment_metadata( $id ) : array();
	$pris = 0;
	foreach ( $largeur && ! empty( $m['sizes'] ) ? $m['sizes'] : array() as $t ) {
		$g = dirname( (string) get_attached_file( $id ) ) . '/' . $t['file'];
		// Seules les tailles non recadrées montrent toute la photo.
		$entiere = ! empty( $m['height'] ) && abs( $t['width'] / max( 1, $t['height'] ) - $m['width'] / $m['height'] ) < .02;
		if ( $entiere && $t['width'] >= $largeur && ( ! $pris || $t['width'] < $pris ) && is_file( $g ) ) {
			$f    = $g;
			$pris = $t['width'];
		}
	}
	return $f && is_file( $f ) ? $f : '';
}

/** Photo ouverte avec GD et réduite à une largeur donnée ; null si le serveur ne sait pas la lire. */
function calme_ouvrir_photo( $fichier, $largeur ) {
	if ( ! $fichier || ! function_exists( 'imagecreatefromstring' ) ) {
		return null;
	}
	$t = wp_getimagesize( $fichier );
	if ( ! $t || $t[0] * $t[1] > 12000000 ) { // Plus de 12 millions de pixels : trop de mémoire pour un petit hébergement.
		return null;
	}
	$i = @imagecreatefromstring( (string) file_get_contents( $fichier ) ); // phpcs:ignore -- fichier abîmé : pas de couleur, pas d'erreur affichée.
	if ( ! $i ) {
		return null;
	}
	$l = min( $largeur, imagesx( $i ) );
	$h = max( 1, (int) round( imagesy( $i ) * $l / imagesx( $i ) ) );
	$o = imagecreatetruecolor( $l, $h );
	imagefill( $o, 0, 0, imagecolorallocate( $o, 255, 255, 255 ) );
	imagecopyresampled( $o, $i, 0, 0, 0, 0, $l, $h, imagesx( $i ), imagesy( $i ) );
	return $o;
}

function calme_lum( $c ) {
	$v = array_map( function ( $x ) {
		$x = max( 0, min( 255, $x ) ) / 255;
		return $x <= .03928 ? $x / 12.92 : ( ( $x + .055 ) / 1.055 ) ** 2.4;
	}, $c );
	return .2126 * $v[0] + .7152 * $v[1] + .0722 * $v[2];
}
function calme_contraste( $a, $b ) {
	$a = calme_lum( $a ) + .05;
	$b = calme_lum( $b ) + .05;
	return max( $a, $b ) / min( $a, $b );
}
function calme_hex( $c ) {
	return vsprintf( '#%02X%02X%02X', array_map( function ( $x ) { return (int) round( max( 0, min( 255, $x ) ) ); }, $c ) );
}
function calme_rvb( $hex ) {
	return array_map( 'hexdec', str_split( ltrim( $hex, '#' ), 2 ) );
}

/** Teinte (0 à 360) et saturation (0 à 1) d'une couleur, puis sa valeur. */
function calme_tsv( $r, $v, $b ) {
	$max = max( $r, $v, $b );
	$d   = $max - min( $r, $v, $b );
	if ( ! $d ) {
		return array( 0, 0, $max / 255 );
	}
	$t = $max === $r ? fmod( ( $v - $b ) / $d + 6, 6 ) : ( $max === $v ? ( $b - $r ) / $d + 2 : ( $r - $v ) / $d + 4 );
	return array( $t * 60, $d / $max, $max / 255 );
}

function calme_nom_teinte( $c ) {
	list( $t, $s ) = calme_tsv( ...array_map( 'intval', $c ) );
	if ( $s < .12 ) {
		return 'Gris';
	}
	foreach ( array( 18 => 'Rouge brun', 50 => 'Brun', 75 => 'Olive', 155 => 'Vert', 195 => 'Vert bleu', 255 => 'Bleu', 300 => 'Violet', 345 => 'Prune', 361 => 'Rouge brun' ) as $limite => $nom ) {
		if ( $t < $limite ) {
			return $nom . ( $s < .3 ? ' gris' : '' );
		}
	}
	return 'Gris';
}

/** Jusqu'à trois couleurs sombres de la photo, de la plus présente à la moins présente. */
function calme_couleurs_photo( $fichier ) {
	$i = calme_ouvrir_photo( $fichier, 240 );
	if ( ! $i ) {
		return array();
	}
	$cases = array_fill( 0, 24, array( 0, 0, 0, 0, 0 ) );
	for ( $y = 0, $h = imagesy( $i ), $l = imagesx( $i ); $y < $h; $y++ ) {
		for ( $x = 0; $x < $l; $x++ ) {
			$p = imagecolorat( $i, $x, $y );
			$c = array( $p >> 16 & 255, $p >> 8 & 255, $p & 255 );
			list( $t, $s, $v ) = calme_tsv( ...$c );
			if ( $s < .15 || $v < .12 || $v > .6 ) {
				continue;
			}
			$k = (int) ( $t / 15 ) % 24;
			$cases[ $k ][0] += $s;
			$cases[ $k ][1] += $c[0];
			$cases[ $k ][2] += $c[1];
			$cases[ $k ][3] += $c[2];
			$cases[ $k ][4]++;
		}
	}
	$poids = array_column( $cases, 0 );
	arsort( $poids );
	$pris = array();
	foreach ( $poids as $k => $w ) {
		// Une couleur trop rare, ou trop proche d'une couleur déjà prise, n'est pas proposée.
		if ( $cases[ $k ][4] < $l * $h * .004 || count( $pris ) > 2 ) {
			break;
		}
		foreach ( array_keys( $pris ) as $q ) {
			$e = abs( $k - $q );
			if ( min( $e, 24 - $e ) < 3 ) {
				continue 2;
			}
		}
		$pris[ $k ] = array( $cases[ $k ][1] / $cases[ $k ][4], $cases[ $k ][2] / $cases[ $k ][4], $cases[ $k ][3] / $cases[ $k ][4] );
	}
	return array_values( $pris );
}

/** Couleurs de la page à partir d'une seule. Tous les textes gardent un contraste d'au moins 7. */
function calme_gamme( $c ) {
	$gris = array_sum( $c ) / 3;
	list( $t ) = calme_tsv( ...array_map( 'intval', $c ) );
	$chaud = $t >= 10 && $t < 75;
	$vers  = function ( $sat, $part ) use ( $c, $gris ) { // Même couleur, plus ou moins vive, mélangée au blanc.
		return array_map( function ( $x ) use ( $sat, $part, $gris ) {
			return 255 - ( 255 - ( $gris + ( $x - $gris ) * $sat ) ) * $part;
		}, $c );
	};
	$fonce = $c;
	while ( calme_contraste( $fonce, array( 255, 255, 255 ) ) < 9.5 ) {
		$fonce = array_map( function ( $x ) { return $x * .97; }, $fonce );
	}
	// Une photo brune donnerait un fond crème : il est ramené vers le gris.
	$clair = $vers( $chaud ? .45 : 1.6, .13 );
	$champ = $fonce;
	while ( calme_contraste( $champ, $clair ) > 3.6 ) {
		$champ = array_map( function ( $x ) { return $x + ( 255 - $x ) * .04; }, $champ );
	}
	return array(
		'fond'         => calme_hex( $clair ),
		'surface'      => calme_hex( array_map( function ( $x ) { return $x + ( 255 - $x ) * .7; }, $clair ) ),
		'doux'         => calme_hex( $vers( $chaud ? .5 : 1.5, .2 ) ),
		'ligne'        => calme_hex( $vers( $chaud ? .6 : 1.4, .33 ) ),
		'champ'        => calme_hex( $champ ),
		'encre'        => calme_hex( $fonce ),
		'texte2'       => calme_hex( $fonce ),
		'accent'       => calme_hex( $fonce ),
		'accent-fonce' => calme_hex( array_map( function ( $x ) { return $x * .6; }, $fonce ) ),
		'repere'       => calme_hex( $fonce ),
	);
}

/** Résultats gardés d'une page à l'autre : ils ne sont calculés qu'une fois par photo. */
function calme_garde( $cle, $calcul ) {
	$g = get_option( 'calme_teinte', array() );
	$g = is_array( $g ) ? $g : array();
	if ( ! array_key_exists( $cle, $g ) ) {
		$g[ $cle ] = $calcul();
		update_option( 'calme_teinte', array_slice( $g, -12, null, true ) );
	}
	return $g[ $cle ];
}

/** Couleurs proposées pour la photo d'accueil actuelle ; celle de l'identité si la photo n'en donne aucune. */
function calme_teintes() {
	static $vu = array();
	$url = (string) calme( 'photo' );
	if ( ! isset( $vu[ $url ] ) ) {
		$c = calme_photo_lisible( $url ) ? calme_garde( 'couleurs-1-' . md5( $url ), function () use ( $url ) {
			return array_map( 'calme_hex', calme_couleurs_photo( calme_fichier_photo( $url, 240 ) ) );
		} ) : array();
		$vu[ $url ] = $c ? $c : array( calme_identites()[ calme_identite() ]['accent'] );
	}
	return $vu[ $url ];
}

function calme_gamme_active() {
	$l = calme_teintes();
	$n = max( 1, (int) calme( 'teinte' ) );
	return calme_gamme( calme_rvb( get_theme_mod( 'accent', '' ) ?: ( $l[ $n - 1 ] ?? $l[0] ) ) );
}

/**
 * Dessin à l'encre tiré de la photo : les contours seulement, sur un fond transparent.
 * La couleur vient de la page (masque CSS). Renvoie son adresse, ou vide si la photo ne s'y prête pas.
 */
function calme_dessin() {
	if ( calme( 'dessin' ) ) {
		return calme( 'dessin' );
	}
	$url = (string) calme( 'photo' );
	if ( ! calme( 'dessin_auto' ) || ! calme_photo_lisible( $url ) ) {
		return '';
	}
	$nom = calme_garde( 'dessin-2-' . md5( $url ), function () use ( $url ) {
		return calme_dessiner( calme_fichier_photo( $url, 1000 ), 'dessin-' . substr( md5( $url . wp_salt() ), 0, 12 ) . '.png' );
	} );
	$d = wp_get_upload_dir();
	return $nom && is_file( $d['basedir'] . '/' . $nom ) ? $d['baseurl'] . '/' . $nom : '';
}

function calme_dessiner( $fichier, $nom ) {
	$i = calme_ouvrir_photo( $fichier, 1000 );
	if ( ! $i || ! function_exists( 'imagefilter' ) ) {
		return '';
	}
	$l = imagesx( $i );
	$h = imagesy( $i );
	imagefilter( $i, IMG_FILTER_GRAYSCALE );
	$fin = $i;
	imagefilter( $fin, IMG_FILTER_GAUSSIAN_BLUR );
	imagefilter( $fin, IMG_FILTER_GAUSSIAN_BLUR );
	$flou = imagecreatetruecolor( $l, $h );
	imagecopy( $flou, $fin, 0, 0, 0, 0, $l, $h );
	for ( $n = 0; $n < 7; $n++ ) {
		imagefilter( $flou, IMG_FILTER_GAUSSIAN_BLUR );
	}
	$o = imagecreatetruecolor( $l, $h );
	imagealphablending( $o, false );
	imagesavealpha( $o, true );
	$encre = array();
	for ( $a = 0; $a < 128; $a++ ) {
		$encre[ $a ] = imagecolorallocatealpha( $o, 0, 0, 0, $a );
	}
	// Le seuil suit la photo : une image douce ou sombre donne autant de traits qu'une image contrastée.
	$ecarts = array_fill( 0, 256, 0 );
	$vus    = 0;
	for ( $y = 0; $y < $h; $y += 2 ) {
		for ( $x = 0; $x < $l; $x += 2 ) {
			$ecarts[ max( 0, ( imagecolorat( $flou, $x, $y ) & 255 ) - ( imagecolorat( $fin, $x, $y ) & 255 ) ) ]++;
			$vus++;
		}
	}
	$seuil = 12;
	for ( $n = array_sum( array_slice( $ecarts, 13 ) ); $seuil > 1 && $n + $ecarts[ $seuil ] < $vus * .11; $seuil-- ) {
		$n += $ecarts[ $seuil ];
	}
	$seuil = min( 5, $seuil );
	$mx = $l * .14;
	$my = $h * .16;
	$total = 0;
	for ( $y = 0; $y < $h; $y++ ) {
		$by = min( 1, min( $y, $h - 1 - $y ) / $my );
		for ( $x = 0; $x < $l; $x++ ) {
			$g = imagecolorat( $fin, $x, $y ) & 255;
			$f = imagecolorat( $flou, $x, $y ) & 255;
			$t = ( $f - $g - $seuil + .5 ) / ( $seuil * 2.2 + $f * .03 ); // Un trait là où la photo est plus sombre que son voisinage.
			if ( $t > 0 ) {
				// Le bord se perd dans le papier, d'une ligne à l'autre pas tout à fait au même endroit.
				$bx = min( 1, min( $x, $l - 1 - $x ) / $mx );
				$t  = min( 1, $t ) * min( 1, max( 0, ( $bx * $by * ( 1.15 + .15 * sin( $x * .021 + $y * .034 ) ) - .12 ) * 1.6 ) );
			}
			$t = max( 0, $t );
			$total += $t;
			imagesetpixel( $o, $x, $y, $encre[ (int) round( 127 * ( 1 - $t * .92 ) ) ] );
		}
	}
	// Presque rien ou une page noire : pas de dessin plutôt qu'une tache.
	if ( $total < $l * $h * .008 || $total > $l * $h * .4 ) {
		return '';
	}
	$d = wp_get_upload_dir();
	return imagepng( $o, $d['basedir'] . '/' . $nom, 9 ) ? $nom : '';
}

/** Largeur réelle de la photo ; 0 si elle est inconnue (dessin livré avec le thème, adresse extérieure). */
function calme_largeur_photo( $cle ) {
	$f = calme_photo_enfant( (string) calme( $cle ) );
	if ( $f ) {
		return (int) ( wp_getimagesize( $f )[0] ?? 0 );
	}
	$i = calme_piece( calme( $cle ) );
	$m = $i ? wp_get_attachment_metadata( $i ) : array();
	return (int) ( $m['width'] ?? 0 );
}

/** Prénom de l'auteur, si le site signe ses articles. */
function calme_signature( $post ) {
	return calme( 'signer' ) ? trim( (string) get_the_author_meta( 'first_name', (int) $post->post_author ) ) : '';
}

function calme_vue_dessin() {
	$d = calme_dessin();
	return $d ? '<span class="dessin" aria-hidden="true" style="--dessin:url(' . esc_url( $d ) . ')"></span>' : '';
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! calme_est_teinte() ) {
		return;
	}
	$f = '/assets/teinte.css';
	wp_enqueue_style( 'calme-teinte', get_template_directory_uri() . $f, array( 'calme' ), (string) filemtime( get_template_directory() . $f ) );
	$css = '';
	foreach ( calme_gamme_active() as $k => $v ) {
		$css .= '--' . $k . ':' . $v . ';';
	}
	wp_add_inline_style( 'calme-teinte', '.calme.teinte.teinte{' . $css . '}' );
}, 30 );

/** Toutes les rubriques, avec leur description : sur l'accueil et en bas des autres pages. */
function calme_toutes_rubriques() {
	$o = '<nav class="t-rubriques" aria-label="Toutes les rubriques">';
	foreach ( calme_menu() as $e ) {
		$o .= '<a href="' . esc_url( $e[1] ) . '"><b>' . esc_html( $e[0] ) . '</b>' . ( $e[2] ? '<span>' . esc_html( $e[2] ) . '</span>' : '' ) . '</a>';
	}
	return $o . '</nav>';
}
