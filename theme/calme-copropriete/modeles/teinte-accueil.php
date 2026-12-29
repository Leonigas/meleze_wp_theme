<?php
defined( 'ABSPATH' ) || exit;
$mot     = calme( 'mot' );
$large   = calme_largeur_photo( 'photo' );
$petite  = $large && $large < 1600; // Agrandie, elle serait floue : elle garde sa taille, à côté du texte.
$photo   = '<figure class="t-photo"><img ' . calme_photo( 'photo', $petite ? array( array( '100vw', 1 ), array( min( 760, $large ) . 'px', 1 ) ) : array( array( '100vw', 260 ), array( '100vw', 600 ) ) ) . ' alt="' . esc_attr( calme( 'photo_alt' ) ) . '" fetchpriority="high">'
	. ( calme( 'photo_legende' ) ? '<figcaption' . ( $petite ? '' : ' class="w"' ) . '>' . esc_html( calme( 'photo_legende' ) ) . '</figcaption>' : '' ) . '</figure>';
$phrase  = '<div class="t-phrase"><h1>' . esc_html( $mot ? $mot : calme( 'phrase' ) ) . '</h1>'
	. ( $mot && calme( 'mot_suite' ) ? '<p class="intro">' . esc_html( calme( 'mot_suite' ) ) . '</p>' : '' )
	. ( $mot && calme( 'mot_signature' ) ? '<p class="t-signe">' . esc_html( calme( 'mot_signature' ) ) . '</p>' : '' ) . '</div>';
$encart  = $ag ? '<section class="t-ag"><h2>' . esc_html( calme( 'ag_date' ) ) . '</h2><p>' . esc_html( implode( ', ', array_filter( array( calme( 'ag_titre' ), calme( 'ag_lieu' ) ) ) ) ) . '</p>' . ( calme( 'ag_lien' ) ? '<a href="' . esc_url( calme( 'ag_lien' ) ) . '">Voir les informations</a>' : '' ) . '</section>' : '';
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
<div class="w t-deux<?php echo $agenda ? '' : ' seul'; ?>">
<?php if ( $dernieres ) : ?><section class="bloc"><h2>Dernières nouvelles</h2><ul class="lignes pub"><?php foreach ( $dernieres as $p ) { echo calme_ligne( $p, array( 'rubrique' => true ) ); } ?></ul></section><?php endif; ?>
<?php echo $agenda ? '<div class="t-agenda">' . $agenda . '</div>' : ''; ?>
</div>
</main>
