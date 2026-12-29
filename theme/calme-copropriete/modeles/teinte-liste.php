<?php
defined( 'ABSPATH' ) || exit;
$cat   = is_category() ? (int) get_queried_object_id() : 0;
$posts = $GLOBALS['wp_query']->posts;
?>
<main id="contenu" class="w"><div class="t-entete"><div><h1><?php echo esc_html( $titre ); ?></h1><?php echo $desc ? '<p class="intro">' . esc_html( $desc ) . '</p>' : ''; ?>
<?php if ( $posts ) : ?><form class="t-cherche" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>"><label for="t-mot"><?php echo $cat ? 'Chercher dans cette rubrique' : 'Chercher sur le site'; ?></label><div><input id="t-mot" type="search" name="s" required><?php echo $cat ? '<input type="hidden" name="cat" value="' . $cat . '">' : ''; ?><button type="submit" class="btn">Chercher</button></div></form><?php endif; ?></div>
<?php echo calme_vue_dessin(); ?></div>
<?php if ( ! $posts ) : ?><p class="intro">Rien pour le moment. Les prochaines publications de cette rubrique seront listées ici.</p><?php endif; ?>
<?php
$par = array();
foreach ( $posts as $p ) {
	$par[ get_the_date( 'Y', $p ) ][] = $p;
}
foreach ( $par as $a => $l ) {
	echo '<section class="t-annee"><h2>' . esc_html( $a ) . '</h2><ul class="lignes pub">';
	foreach ( $l as $p ) {
		echo calme_ligne( $p, array( 'resume' => true ) ); // phpcs:ignore -- échappé dans calme_ligne().
	}
	echo '</ul></section>';
}
calme_pages_suivantes();
?>
</main>
