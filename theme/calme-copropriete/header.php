<?php
defined( 'ABSPATH' ) || exit;
$membre = is_user_logged_in();
$ouvert = $membre || calme( 'menu_public' );
$compte = $membre
	? '<a href="' . esc_url( calme_page( 'mon-compte', admin_url( 'profile.php' ) ) ) . '">Mon compte</a><a href="' . esc_url( calme_lien_deconnexion() ) . '">Se déconnecter</a>'
	: ( calme_page( 'inscription' ) ? '<a href="' . esc_url( calme_page( 'inscription' ) ) . '">Demander un accès</a>' : '' ) . '<a href="' . esc_url( calme_page( 'connexion', wp_login_url() ) ) . '">Se connecter</a>';
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="calme <?php echo esc_attr( calme_classes() ); ?>"><div class="calme-in">
<a class="saut" href="#contenu">Aller au contenu</a>
<header class="tete">
<div class="w haut<?php echo $ouvert ? '' : ' public'; ?>">
<a class="marque" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php if ( calme( 'logo' ) && ! ( calme_est_teinte() && str_contains( calme( 'logo' ), '/assets/images/logo-' ) ) ) : // « La teinte » se passe du logo dessiné du thème. ?><img src="<?php echo esc_url( calme( 'logo' ) ); ?>" alt="" width="44" height="44"><?php endif; ?><span><?php echo esc_html( calme( 'nom' ) ); ?><small><?php echo esc_html( calme( 'sous_titre' ) ); ?></small></span></a>
<?php if ( $ouvert ) : ?>
<?php echo calme_est_teinte() ? '<details class="t-loupe"><summary>Rechercher</summary>' . calme_recherche( 'mot' ) . '</details>' : calme_recherche( 'mot' ); ?>
<span class="compte"><?php echo $compte; ?></span>
<details class="tiroir"><summary><svg width="20" height="16" viewBox="0 0 20 16" aria-hidden="true" focusable="false"><path d="M1 2 H19 M1 8 H19 M1 14 H19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>Menu</summary><div class="panneau"><?php echo calme_nav() . calme_recherche( 'mot-tel' ); ?><div class="compte"><?php echo $compte; ?></div></div></details>
<?php else : ?>
<span class="compte"><?php echo $compte; ?></span>
<?php endif; ?>
</div>
<?php if ( $ouvert ) : ?><div class="w"><?php echo calme_nav( 'large' ); ?></div><?php endif; ?>
</header>
