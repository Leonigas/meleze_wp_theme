<?php
/**
 * Rubrique « plans » : quand elle tient en un seul article d'images, les images s'affichent directement.
 */
defined( 'ABSPATH' ) || exit;
global $wp_query;
$plan   = 1 === (int) $wp_query->found_posts && $wp_query->posts && ! post_password_required( $wp_query->posts[0] ) ? $wp_query->posts[0] : null;
$images = $plan ? calme_images( $plan ) : array();
if ( count( $images ) < 4 ) {
	require get_template_directory() . '/index.php';
	return;
}
get_header();
$desc = trim( wp_strip_all_tags( term_description() ) );
?>
<main id="contenu" class="w"><h1><?php single_cat_title(); ?></h1><?php echo $desc ? '<p class="intro">' . esc_html( $desc ) . '</p>' : ''; ?>
<p class="meta"><?php echo count( $images ); ?> plans, publiés le <?php echo esc_html( calme_jour( $plan, true ) ); ?>. Touchez un plan pour l'agrandir.</p>
<div class="photos quatre agrandir"><?php
foreach ( $images as $i => $img ) {
	$alt = 'Plan ' . ( $i + 1 );
	$img = preg_match( '#\salt="[^"]+"#', $img ) ? $img : str_replace( '<img', '<img alt="' . esc_attr( $alt ) . '"', preg_replace( '#\salt="[^"]*"#', '', $img ) );
	// Tailles réduites de WordPress : les plans d'origine sont très lourds.
	$img = preg_replace( '#\ssizes="[^"]*"#', ' sizes="(max-width: 860px) 50vw, 280px"', wp_filter_content_tags( $img, 'the_content' ) );
	if ( $i > 3 && false === strpos( $img, 'loading=' ) ) {
		$img = str_replace( '<img', '<img loading="lazy"', $img );
	}
	echo '<figure>' . $img . '<figcaption>' . esc_html( $alt ) . '</figcaption></figure>';
}
?></div>
<p class="meta"><a href="<?php echo esc_url( get_permalink( $plan ) ); ?>">Voir l'article des plans<?php echo calme( 'commentaires' ) ? ' et ses commentaires' : ''; ?></a></p>
<?php echo calme_question(); ?>
</main>
<?php
get_footer();
