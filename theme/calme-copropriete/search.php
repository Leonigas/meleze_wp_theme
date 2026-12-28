<?php
defined( 'ABSPATH' ) || exit;
get_header();
global $wp_query;
$mot = get_search_query( false );
?>
<main id="contenu" class="w"><h1><?php echo $wp_query->posts ? 'Résultats pour' : 'Aucun résultat pour'; ?> «&nbsp;<?php echo esc_html( $mot ); ?>&nbsp;»</h1>
<?php echo calme_recherche( 'autre', 'Un autre mot' ); ?>
<?php if ( $wp_query->posts ) : ?>
<div class="bloc"><ul class="lignes pub"><?php foreach ( $wp_query->posts as $p ) { echo calme_ligne( $p, array( 'resume' => true, 'rubrique' => true, 'annee' => true, 'mot' => $mot ) ); } ?></ul></div>
<?php calme_pages_suivantes( 'Voir les résultats suivants' ); ?>
<?php else : ?>
<p class="intro">Essayez un mot plus court ou choisissez une rubrique.</p><section class="bloc"><?php echo calme_rubriques(); ?></section>
<?php endif; ?>
<?php echo calme_question(); ?>
</main>
<?php
get_footer();
