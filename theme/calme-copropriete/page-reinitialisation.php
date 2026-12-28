<?php
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
list( $avant, $form ) = calme_formulaire();
$demande = false !== strpos( $form, 'name="username_b"' ); // Sinon : choix du nouveau mot de passe, ou message de l'extension.
$change  = false !== strpos( $form, 'user_password' );
if ( $demande ) {
	$form = calme_bouton( $form, 'Recevoir le lien' );
	$form = preg_replace( '#<div class="um-field um-field-block um-field-type_block">\s*<div class="um-field-block">\s*<div[^>]*>[^<]*</div>\s*</div>\s*</div>#', '', $form );
	$form = preg_replace( '#(<div class="um-field-area">)(\s*<input[^>]*name="username_b")#', '<div class="um-field-label"><label for="username_b">Identifiant ou adresse e-mail</label></div>$1$2', $form, 1 );
	$form = preg_replace( '#(name="username_b"[^>]*placeholder=")[^"]*"#', '$1"', $form );
}
?>
<main id="contenu" class="w"><div class="etroit"><h1><?php echo $change ? 'Nouveau mot de passe' : 'Mot de passe oublié'; ?></h1><?php if ( $demande ) : ?><p class="intro">Indiquez votre identifiant ou votre adresse e-mail. Vous recevrez un lien pour choisir un nouveau mot de passe.</p><?php endif; ?>
<?php echo trim( wp_strip_all_tags( $avant ) ) ? $avant : ''; ?><div class="carte"><?php echo $form; ?></div>
<p class="meta"><a href="<?php echo esc_url( calme_page( 'connexion', wp_login_url() ) ); ?>">Revenir à la connexion</a></p></div></main>
<?php
get_footer();
