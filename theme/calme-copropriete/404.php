<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="contenu" class="w"><h1>Page introuvable</h1><p class="intro">Cette page n'existe pas ou a été déplacée. Essayez une recherche ou choisissez une rubrique.</p>
<?php echo calme_recherche( 'autre' ); ?>
<section class="bloc"><?php echo calme_rubriques(); ?></section><p class="meta"><a href="<?php echo esc_url( home_url( '/' ) ); ?>">Retour à l'accueil</a></p></main>
<?php
get_footer();
