<?php
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
list( $avant, $form ) = calme_formulaire();
$conf = calme_page( 'politique-de-confidentialite' );
?>
<main id="contenu" class="w"><div class="etroit"><h1>Demander un accès</h1><div class="avant"><?php echo $avant; ?></div>
<?php if ( $form ) : ?><div class="carte"><?php echo calme_bouton( $form, 'Envoyer ma demande' ); ?></div><?php endif; ?>
<p class="meta">Déjà inscrit ? <a href="<?php echo esc_url( calme_page( 'connexion', wp_login_url() ) ); ?>">Se connecter</a>.<?php if ( $conf ) : ?> Vos données sont utilisées comme l'explique la <a href="<?php echo esc_url( $conf ); ?>">politique de confidentialité</a>.<?php endif; ?></p></div></main>
<?php
get_footer();
