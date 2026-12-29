<?php
defined( 'ABSPATH' ) || exit;
$mot     = calme( 'mot' );
$large   = calme_largeur_photo( 'photo' );
$petite  = $large && $large < 1600; // Agrandie, elle serait floue : elle garde sa taille, à côté du texte.
$photo   = '<figure class="t-photo"><img class="photo" ' . calme_photo( 'photo', $petite ? array( array( '100vw', 1 ), array( min( 760, $large ) . 'px', 1 ) ) : array( array( '100vw', 260 ), array( '100vw', 600 ) ) ) . ' alt="' . esc_attr( calme( 'photo_alt' ) ) . '" fetchpriority="high">'
	. ( calme( 'photo_legende' ) ? '<figcaption' . ( $petite ? '' : ' class="w"' ) . '>' . esc_html( calme( 'photo_legende' ) ) . '</figcaption>' : '' ) . '</figure>';
$phrase  = '<div class="t-phrase"><h1>' . esc_html( $mot ? $mot : calme( 'phrase' ) ) . '</h1>'
	. ( $mot && calme( 'mot_suite' ) ? '<p class="intro">' . esc_html( calme( 'mot_suite' ) ) . '</p>' : '' )
	. ( $mot && calme( 'mot_signature' ) ? '<p class="t-signe">' . esc_html( calme( 'mot_signature' ) ) . '</p>' : '' ) . '</div>';
$a       = calme_ag();
$encart  = $a ? '<section class="t-ag"><p>' . esc_html( $a[0] ) . '</p><h2>' . esc_html( $a[1] ) . '</h2>' . ( $a[2] ? '<p>' . esc_html( $a[2] ) . '</p>' : '' )
	. ( $a[3] ? '<a class="btn" href="' . esc_url( $a[3] ) . '">' . esc_html( $a[4] ) . '</a>' : '' ) . ( $a[5] ? '<a class="t-rendu" href="' . esc_url( $a[5] ) . '">Compte rendu de la dernière assemblée</a>' : '' ) . '</section>' : '';
ob_start();
do_action( 'calme_accueil' );
$agenda = trim( ob_get_clean() );
?>
<main id="contenu" class="accueil">
<?php if ( $petite ) : ?>
<div class="w t-cote" style="--photo:<?php echo (int) $large; ?>px"><div><?php echo $phrase . $encart; ?></div><?php echo $photo; ?></div>
<?php else : ?>
<?php echo $photo; ?>
<div class="w t-mot"><?php echo $phrase . $encart; ?></div>
<?php endif; ?>
<?php if ( $dernieres || $agenda ) : ?>
<div class="w t-deux<?php echo $agenda && $dernieres ? '' : ' seul'; ?>">
<?php if ( $dernieres ) : ?><section class="bloc"><h2>Dernières nouvelles</h2><ul class="lignes pub"><?php foreach ( $dernieres as $p ) { echo calme_ligne( $p, array( 'rubrique' => true ) ); } ?></ul></section><?php endif; ?>
<?php echo $agenda ? '<div class="t-agenda">' . $agenda . '</div>' : ''; ?>
</div>
<?php endif; ?>
<?php if ( is_user_logged_in() || calme( 'menu_public' ) ) : // Trouver une information : sous les nouvelles. ?>
<section class="w t-trouver"><div><h2><label for="t-cherche">Que cherchez-vous&nbsp;?</label></h2><form class="t-cherche" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>"><div><input id="t-cherche" type="search" name="s" required placeholder="badge, parking"><button type="submit" class="btn">Chercher</button></div></form></div>
<?php echo calme_toutes_rubriques(); ?></section>
<?php endif; ?>
</main>
