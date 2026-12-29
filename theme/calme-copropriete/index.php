<?php
defined( 'ABSPATH' ) || exit;
get_header();
$titre = is_category() || is_tag() || is_tax() ? single_term_title( '', false ) : ( is_archive() ? wp_strip_all_tags( get_the_archive_title() ) : 'Publications' );
$desc  = trim( wp_strip_all_tags( get_the_archive_description() ) );
if ( calme_est_teinte() ) {
	require get_template_directory() . '/modeles/teinte-liste.php';
	get_footer();
	return;
}
?>
<main id="contenu" class="w"><h1><?php echo esc_html( $titre ); ?></h1><?php echo $desc ? '<p class="intro">' . esc_html( $desc ) . '</p>' : ''; ?>
<?php calme_liste_par_annee(); ?>
<?php echo calme_question(); ?>
</main>
<?php
get_footer();
