<?php
defined( 'ABSPATH' ) || exit;
if ( 'page' === get_option( 'show_on_front' ) && ! is_page() ) {
	require get_template_directory() . '/index.php';
	return;
}
get_header();
$ag = calme( 'ag_date' ) && ( ! calme( 'ag_fin' ) || wp_date( 'Y-m-d' ) <= calme( 'ag_fin' ) );
$n  = (int) calme( 'dernieres' );
$dernieres = $n ? get_posts( array( 'numberposts' => $n, 'post_status' => apply_filters( 'calme_statuts', 'publish' ), 'suppress_filters' => false ) ) : array();
if ( calme_est_teinte() ) {
	require get_template_directory() . '/modeles/teinte-accueil.php';
	get_footer();
	return;
}
?>
<main id="contenu" class="accueil">
<div class="cadre"><img class="photo" <?php echo calme_photo( 'photo', array( array( '100vw', 240 ), array( '100vw', 460 ) ) ); ?> alt="<?php echo esc_attr( calme( 'photo_alt' ) ); ?>" fetchpriority="high"></div>
<?php echo calme_motif(); ?>
<div class="w">
<div class="accroche"><div><h1><?php echo esc_html( calme( 'titre' ) ); ?></h1><p class="intro"><?php echo esc_html( calme( 'phrase' ) ); ?></p></div>
<?php if ( $ag ) : ?>
<section class="encart"><h2><?php echo esc_html( calme( 'ag_titre' ) ); ?></h2><p class="date"><?php echo esc_html( calme( 'ag_date' ) ); ?></p><p><?php echo esc_html( calme( 'ag_lieu' ) ); ?></p><?php if ( calme( 'ag_lien' ) ) : ?><a class="btn" href="<?php echo esc_url( calme( 'ag_lien' ) ); ?>">Voir les informations</a><?php endif; ?></section>
<?php endif; ?>
</div>
<?php
// Les nouvelles passent avant les rubriques si une extension le demande.
$dabord = apply_filters( 'calme_nouvelles_dabord', false );
if ( ! $dabord ) :
	?>
<section class="bloc"><h2>Que voulez-vous consulter ?</h2><?php echo calme_rubriques(); ?></section>
<?php endif; ?>
<?php do_action( 'calme_accueil' ); // Encarts ajoutés par une extension : prochaines dates, sondages. ?>
<?php if ( $dernieres ) : ?>
<section class="bloc"><h2>Dernières publications</h2><ul class="lignes pub"><?php foreach ( $dernieres as $p ) { echo calme_ligne( $p, array( 'rubrique' => true ) ); } ?></ul></section>
<?php endif; ?>
<?php if ( $dabord ) : ?>
<section class="bloc"><h2>Que voulez-vous consulter ?</h2><?php echo calme_rubriques(); ?></section>
<?php endif; ?>
<?php echo calme_question(); ?>
</div>
</main>
<?php
get_footer();
