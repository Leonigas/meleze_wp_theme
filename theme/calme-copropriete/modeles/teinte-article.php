<?php
defined( 'ABSPATH' ) || exit;
// Les documents de fin d'article passent à côté du texte.
$corps = apply_filters( 'the_content', get_the_content() );
$docs  = '';
if ( preg_match( '#<section class="docs">.*?</section>#s', $corps, $m ) ) {
	$docs  = $m[0];
	$corps = str_replace( $m[0], '', $corps );
}
$signalement = calme_page( 'signalements' );
$signe       = calme_signature( get_post() );
$une         = get_post_thumbnail_id();
?>
<main id="contenu" class="w"><article>
<p class="meta"><?php echo esc_html( calme_jour( get_post(), true ) ); ?><?php if ( $rub ) : ?>, <a href="<?php echo esc_url( get_category_link( $rub ) ); ?>"><?php echo esc_html( $rub->name ); ?></a><?php endif; ?></p>
<h1><?php the_title(); ?></h1>
<div class="t-article">
<div><div class="corps agrandir"><?php echo $corps; ?></div><?php echo $signe ? '<p class="t-signe">' . esc_html( $signe ) . '</p>' : ''; wp_link_pages(); ?></div>
<aside><?php echo $docs; ?>
<div class="t-suite"><?php if ( $signalement ) : ?><p>Quelque chose à signaler dans la résidence&nbsp;?</p><a class="btn" href="<?php echo esc_url( $signalement ); ?>">Faire un signalement</a><?php else : echo calme_question(); endif; ?></div></aside>
</div>
<?php if ( $une ) : ?><figure class="t-une agrandir"><?php echo wp_get_attachment_image( $une, 'full' ); echo wp_get_attachment_caption( $une ) ? '<figcaption>' . esc_html( wp_get_attachment_caption( $une ) ) . '</figcaption>' : ''; ?></figure><?php endif; ?>
<?php
if ( calme( 'commentaires' ) && ( comments_open() || get_comments_number() ) ) {
	comments_template();
}
