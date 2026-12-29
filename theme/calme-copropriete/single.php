<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	$rub = calme_rubrique( get_the_ID() );
	if ( calme_est_teinte() ) :
		require get_template_directory() . '/modeles/teinte-article.php';
	else :
	?>
<main id="contenu" class="w"><article class="lecture">
<?php if ( $rub ) : ?><a class="retour" href="<?php echo esc_url( get_category_link( $rub ) ); ?>"><?php echo calme_chevron( 'gauche' ); ?>Retour à <?php echo esc_html( $rub->name ); ?></a><?php endif; ?>
<h1><?php the_title(); ?></h1>
<p class="meta"><?php echo esc_html( calme_jour( get_post(), true ) ); ?><?php if ( $rub ) : ?>, dans <a href="<?php echo esc_url( get_category_link( $rub ) ); ?>"><?php echo esc_html( $rub->name ); ?></a><?php endif; ?></p>
<?php the_post_thumbnail( 'large', array( 'class' => 'une' ) ); ?>
<div class="corps agrandir"><?php the_content(); ?></div>
<?php
wp_link_pages();
if ( calme( 'commentaires' ) && ( comments_open() || get_comments_number() ) ) {
	comments_template();
} else {
	echo calme_question();
}
endif;
$av = get_previous_post();
$ap = get_next_post();
if ( $av || $ap ) :
	?>
<nav class="voisins" aria-label="Autres articles"><?php
	echo $av ? '<a href="' . esc_url( get_permalink( $av ) ) . '"><small>Article précédent</small>' . esc_html( wp_strip_all_tags( get_the_title( $av ) ) ) . '</a>' : '<span></span>';
	echo $ap ? '<a class="suivant" href="' . esc_url( get_permalink( $ap ) ) . '"><small>Article suivant</small>' . esc_html( wp_strip_all_tags( get_the_title( $ap ) ) ) . '</a>' : '';
	?></nav>
<?php endif; ?>
</article></main>
	<?php
endwhile;
get_footer();
