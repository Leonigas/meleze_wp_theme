<?php
defined( 'ABSPATH' ) || exit;
if ( ! is_front_page() && calme_motif() ) {
	echo '<div class="finmotif">' . calme_motif() . '</div>';
}
// Allure « La teinte » : toutes les rubriques, avec leur description, en bas de chaque page.
if ( calme_est_teinte() && ( is_user_logged_in() || calme( 'menu_public' ) ) ) {
	echo '<nav class="t-bas" aria-label="Toutes les rubriques"><div class="w">';
	foreach ( calme_menu() as $e ) {
		echo '<a href="' . esc_url( $e[1] ) . '"><b>' . esc_html( $e[0] ) . '</b>' . ( $e[2] ? '<span>' . esc_html( $e[2] ) . '</span>' : '' ) . '</a>';
	}
	echo '</div></nav>';
}
?>
<footer class="pied"><div class="w"><span>© <?php echo esc_html( wp_date( 'Y' ) . ' ' . calme( 'pied' ) ); ?></span><nav aria-label="Pied de page"><?php
if ( calme( 'mail' ) ) {
	echo '<a href="' . esc_url( 'mailto:' . calme( 'mail' ) ) . '">' . esc_html( calme( 'mail' ) ) . '</a>';
}
foreach ( array( 'mentions-legales' => 'Mentions légales', 'politique-de-confidentialite' => 'Politique de confidentialité' ) as $s => $t ) {
	if ( calme_page( $s ) ) {
		echo '<a href="' . esc_url( calme_page( $s ) ) . '">' . esc_html( $t ) . '</a>';
	}
}
?></nav><?php
if ( calme( 'cookies_afficher' ) ) {
	echo '<p class="cookies">' . esc_html( calme( 'cookies' ) ) . '</p>';
}
?></div></footer>
</div></div>
<?php wp_footer(); ?>
</body>
</html>
