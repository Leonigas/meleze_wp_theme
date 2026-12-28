<?php
defined( 'ABSPATH' ) || exit;
if ( ! is_front_page() && calme_motif() ) {
	echo '<div class="finmotif">' . calme_motif() . '</div>';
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
?></nav></div></footer>
</div></div>
<?php wp_footer(); ?>
</body>
</html>
