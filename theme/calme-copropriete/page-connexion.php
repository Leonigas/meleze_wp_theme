<?php
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
list( $avant, $form ) = calme_formulaire();
?>
<main id="contenu" class="w"><div class="entree"><img <?php echo calme_photo( 'photo_connexion', array( array( '100vw', 240 ), array( '590px', 640 ) ) ); ?> alt="<?php echo esc_attr( calme( 'photo_alt' ) ); ?>"><div><h1>Bienvenue</h1><p class="intro"><?php echo esc_html( calme( 'bienvenue' ) ); ?></p>
<div class="carte"><?php echo $avant . $form; ?></div>
<?php if ( calme_page( 'inscription' ) ) : ?><div class="premiere"><h2>Première visite ?</h2><p><?php echo esc_html( calme( 'verification' ) ); ?></p><a class="btn clair" href="<?php echo esc_url( calme_page( 'inscription' ) ); ?>">Demander un accès</a></div><?php endif; ?>
</div></div></main>
<?php
get_footer();
