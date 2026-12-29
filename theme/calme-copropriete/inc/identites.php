<?php
/**
 * Les deux identités livrées avec le thème.
 * Chaque valeur peut être remplacée dans Apparence > Personnaliser, sans toucher à ce fichier.
 */
defined( 'ABSPATH' ) || exit;

function calme_identites() {
	$img = get_template_directory_uri() . '/assets/images/';
	$nom = get_bloginfo( 'name' );
	$identites = array(
		'foret' => array(
			'libelle'         => 'Forêt (vert et crème)',
			'nom'             => $nom,
			'sous_titre'      => get_bloginfo( 'description' ),
			'logo'            => $img . 'logo-foret.svg',
			'accent'          => '#1E4D42',
			'fond'            => '#F7F3EA',
			'repere'          => '#D9A441',
			'motif'           => 'melezes',
			'photo'           => $img . 'paysage-foret.svg',
			'photo_alt'       => '',
			'photo_connexion' => $img . 'paysage-foret.svg',
			'titre'           => $nom,
			'phrase'          => 'Comptes rendus, règlements et nouvelles de la résidence.',
			'bienvenue'       => 'Le site réservé aux membres.',
			'verification'    => 'Nous vérifions votre demande, puis vous recevez un e-mail.',
			'ecrire'          => 'Nous écrire',
			'mail'            => '',
			'pied'            => $nom,
			'commentaires'    => 1,
			'dernieres'       => 3,
			'menu_public'     => 1,
			'ag_titre'        => 'Prochaine assemblée générale',
			'ag_date'         => '',
			'ag_lieu'         => '',
			'ag_lien'         => '',
			'ag_fin'          => '',
			'menu'            => array(),
		),
		'azur' => array(
			'libelle'         => 'Azur (bleu et blanc)',
			'nom'             => $nom,
			'sous_titre'      => get_bloginfo( 'description' ),
			'logo'            => $img . 'logo-azur.svg',
			'accent'          => '#004AAD',
			'fond'            => '#F6F8FB',
			'repere'          => '#F2B81D',
			'motif'           => 'escalier',
			'photo'           => $img . 'paysage-azur.svg',
			'photo_alt'       => '',
			'photo_connexion' => $img . 'paysage-azur.svg',
			'titre'           => $nom,
			'phrase'          => 'Comptes rendus, règlements et nouvelles de la résidence.',
			'bienvenue'       => 'Le site réservé aux membres.',
			'verification'    => 'Nous vérifions votre demande, puis vous recevez un e-mail.',
			'ecrire'          => 'Nous écrire',
			'mail'            => '',
			'pied'            => $nom,
			'commentaires'    => 1,
			'dernieres'       => 3,
			'menu_public'     => 1,
			'ag_titre'        => 'Prochaine assemblée générale',
			'ag_date'         => '',
			'ag_lieu'         => '',
			'ag_lien'         => '',
			'ag_fin'          => '',
			'menu'            => array(),
		),
	);
	/**
	 * Un thème enfant peut donner sa propre identité : mêmes clés, plus 'style' => 'foret' ou 'azur' pour les couleurs de base. La mise en page est la même partout.
	 * Ses photos et ses textes restent ainsi hors de ce thème et ne sont pas touchés par les mises à jour.
	 */
	$identites = apply_filters( 'calme_identites', $identites );
	// Réglages communs à toutes les identités, qu'un thème enfant peut aussi redéfinir.
	$communs = array(
		'cookies'          => 'Ce site n\'utilise aucun cookie publicitaire ni de suivi, seulement ceux nécessaires à son fonctionnement.',
		'cookies_afficher' => 1,
		// Allure : « classique » (celle d'origine) ou « teinte » (couleurs tirées de la photo, voir inc/teinte.php).
		'allure'           => 'classique',
		'teinte'           => 1,
		'dessin'           => '',
		'dessin_auto'      => 0,
		'signer'           => 0,
		'mot'              => '',
		'mot_suite'        => '',
		'mot_signature'    => '',
		'photo_legende'    => '',
	);
	return array_map( function ( $i ) use ( $communs ) { return $i + $communs; }, $identites );
}

/** Identité demandée si elle existe, sinon la dernière de la liste. */
function calme_choix_identite( $v ) {
	$i = calme_identites();
	return isset( $i[ $v ] ) ? $v : array_key_last( $i );
}

function calme_identite() {
	return calme_choix_identite( get_theme_mod( 'identite', '' ) );
}

/** Classes de la page : les couleurs de base (forêt ou azur), puis l'identité si elle a son propre nom. */
function calme_classes() {
	$i = calme_identite();
	return implode( ' ', array_unique( array( calme_identites()[ $i ]['style'] ?? $i, $i ) ) ) . ( calme_est_teinte() ? ' teinte' : '' );
}

/** Valeur d'un réglage : celle du Personnaliser, sinon celle de l'identité. */
function calme( $cle ) {
	$base = calme_identites()[ calme_identite() ][ $cle ] ?? '';
	$v    = get_theme_mod( $cle, null );
	if ( null !== $v && '' !== $v ) {
		return $v;
	}
	// Les e-mails et l'affiche prennent aussi la couleur de la photo.
	if ( in_array( $cle, array( 'accent', 'fond' ), true ) && calme_est_teinte() ) {
		return calme_gamme_active()[ $cle ];
	}
	return $base;
}

/**
 * Numéro dans la médiathèque d'une image donnée par son adresse, y compris une taille réduite ; 0 si elle n'y est pas.
 * Les images livrées avec un thème ne sont donc jamais concernées.
 */
function calme_piece( $url ) {
	if ( ! $url || false === strpos( $url, '/' . wp_basename( wp_get_upload_dir()['baseurl'] ) . '/' ) ) {
		return 0;
	}
	$nu = preg_replace( '/-\d+x\d+(?=\.\w+$)/', '', $url );
	foreach ( array_unique( array( $url, $nu, preg_replace( '/(?=\.\w+$)/', '-scaled', $nu ) ) ) as $u ) {
		$id = attachment_url_to_postid( $u );
		if ( $id ) {
			return $id;
		}
	}
	return 0;
}

/**
 * Adresse d'une grande photo. Si elle est dans la médiathèque, le navigateur reçoit aussi les autres tailles et prend celle
 * de l'écran : légère au téléphone, entière sur un grand écran. $cadres : largeur et hauteur du cadre au téléphone, puis à l'ordinateur.
 */
function calme_photo( $cle, $cadres ) {
	$url  = calme( $cle );
	$id   = calme_piece( $url );
	$i    = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
	$jeu  = $i && $i[2] ? wp_get_attachment_image_srcset( $id, 'full' ) : false;
	if ( ! $jeu ) {
		return 'src="' . esc_url( $url ) . '"';
	}
	// La photo remplit son cadre : une photo peu large pour sa hauteur est agrandie jusqu'à la hauteur du cadre.
	$t = array_map( function ( $c ) use ( $i ) {
		return 'max(' . $c[0] . ',' . ceil( $c[1] * $i[1] / $i[2] ) . 'px)';
	}, $cadres );
	return 'src="' . esc_url( $i[0] ) . '" srcset="' . esc_attr( $jeu ) . '" sizes="(max-width:860px) ' . $t[0] . ',' . $t[1] . '"';
}

/** Couleur mélangée au noir (part négative) ou au blanc (part positive), de -1 à 1. */
function calme_teinte( $hex, $part ) {
	$hex = ltrim( $hex, '#' );
	$o   = '#';
	foreach ( str_split( $hex, 2 ) as $c ) {
		$c  = hexdec( $c );
		$c  = $part < 0 ? $c * ( 1 + $part ) : $c + ( 255 - $c ) * $part;
		$o .= str_pad( dechex( (int) round( $c ) ), 2, '0', STR_PAD_LEFT );
	}
	return $o;
}

/** Seules les couleurs changées dans le Personnaliser sont écrites dans la page. */
function calme_css_reglages() {
	if ( calme_est_teinte() ) {
		return 'body{background:' . calme( 'fond' ) . '}'; // Les autres couleurs : inc/teinte.php.
	}
	$css    = '';
	$base   = calme_identites()[ calme_identite() ];
	$accent = calme( 'accent' );
	if ( strcasecmp( $accent, $base['accent'] ) ) {
		$css .= '--accent:' . $accent . ';--accent-fonce:' . calme_teinte( $accent, -0.3 ) . ';--doux:' . calme_teinte( $accent, 0.9 ) . ';';
	}
	foreach ( array( 'fond', 'repere' ) as $c ) {
		if ( strcasecmp( calme( $c ), $base[ $c ] ) ) {
			$css .= '--' . $c . ':' . calme( $c ) . ';';
		}
	}
	return 'body{background:' . calme( 'fond' ) . '}' . ( $css ? '.calme.calme{' . $css . '}' : '' );
}

function calme_motif() {
	if ( calme_est_teinte() ) {
		return '';
	}
	$m = calme( 'motif' );
	if ( 'melezes' === $m ) {
		return '<img class="motif" src="' . esc_url( get_template_directory_uri() . '/assets/images/arbres.svg' ) . '" alt="">';
	}
	if ( 'escalier' === $m ) {
		return '<svg class="motif" viewBox="0 0 1200 64" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 4 H172 V14 H343 V24 H514 V34 H686 V44 H857 V54 H1028 V62 H1200" fill="none" stroke="currentColor" stroke-width="2" vector-effect="non-scaling-stroke"></path></svg>';
	}
	return '';
}
