<?php
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
list( $avant, $form ) = calme_formulaire();
$profil = function_exists( 'um_user_profile_url' ) && is_user_logged_in() ? um_user_profile_url( get_current_user_id() ) : '';
?>
<main id="contenu" class="w"><div class="lecture"><h1><?php the_title(); ?></h1><div class="avant"><?php echo $avant; ?></div><?php if ( $profil ) : ?><p class="meta"><a href="<?php echo esc_url( $profil ); ?>">Voir mon profil</a></p><?php endif; ?>
<div class="moncompte"><?php echo $form; ?></div></div></main>
<?php
get_footer();
