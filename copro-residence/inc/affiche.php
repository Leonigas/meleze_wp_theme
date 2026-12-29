<?php
/**
 * Code de résidence : une affiche à imprimer, avec un QR code, pour demander son accès.
 * Le code aide à vérifier une demande. Il n'ouvre jamais l'accès : des locataires et des visiteurs voient aussi l'affiche.
 */
defined( 'ABSPATH' ) || exit;

/** Code actuel, vide tant qu'un gestionnaire ne l'a pas créé. */
function copro_code_residence() {
	return (string) get_option( 'copro_code_residence', '' );
}

/** Code tel que saisi : majuscules, sans espace ni tiret. */
function copro_code_net( $saisie ) {
	return substr( preg_replace( '/[^A-Z0-9]/', '', strtoupper( (string) $saisie ) ), 0, 20 );
}

function copro_code_bon( $saisie ) {
	return copro_code_residence() && hash_equals( copro_code_residence(), copro_code_net( $saisie ) );
}

/** Champ du formulaire de demande. Le QR code le remplit ; un code périmé est ignoré. */
function copro_code_champ() {
	if ( ! copro_code_residence() ) {
		return '';
	}
	$lu = isset( $_GET['code'] ) && is_string( $_GET['code'] ) && copro_code_bon( wp_unslash( $_GET['code'] ) ) ? copro_code_residence() : '';
	return copro_champ( 'code', 'Code de résidence', array( 'aide' => 'Il est sur l\'affiche de la résidence. Sans lui, votre demande est quand même étudiée.', 'requis' => false, 'valeur' => $lu, 'max' => 20 ) );
}

/** Adresse contenue dans le QR code. Vide si la page de demande n'est pas publiée. */
function copro_code_lien() {
	$page = copro_page( 'inscription' );
	return $page && copro_code_residence() ? add_query_arg( 'code', copro_code_residence(), $page ) : '';
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'copro-membres', 'Affiche d\'accès', 'Affiche d\'accès', 'copro_gerer', 'copro-affiche', 'copro_ecran_affiche' );
}, 20 );

function copro_ecran_affiche() {
	echo '<div class="wrap"><h1>Affiche d\'accès</h1>';
	copro_note();
	echo '<p style="max-width:700px">Imprimez cette affiche pour le hall. Un copropriétaire scanne le QR code avec son téléphone et arrive sur la demande d\'accès, avec le code de résidence déjà rempli.</p><p style="max-width:700px"><strong>Le code n\'ouvre pas l\'accès.</strong> Des locataires et des visiteurs voient aussi l\'affiche : vous validez toujours chaque demande dans Copropriétaires.</p>';
	if ( ! copro_code_residence() ) {
		echo copro_bouton( 'copro_code', 'Créer le code et l\'affiche', array(), 'button button-primary' ); // phpcs:ignore
	} elseif ( ! copro_code_lien() ) {
		echo '<p><strong>La page « Demander un accès » n\'est pas publiée.</strong> Relancez l\'assistant d\'installation, puis revenez ici.</p>';
	} else {
		echo '<p>Code de résidence : <strong style="font-size:20px;letter-spacing:2px">' . esc_html( copro_code_residence() ) . '</strong></p><p><a class="button button-primary" target="_blank" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=copro_affiche' ), 'copro_affiche' ) ) . '">Ouvrir l\'affiche à imprimer</a> '
			. copro_bouton( 'copro_code', 'Changer le code', array(), 'button', 'Changer le code ? Il faudra remplacer l\'affiche : l\'ancien code ne sera plus reconnu.' ) . '</p>'; // phpcs:ignore
	}
	echo '</div>';
}

add_action( 'admin_post_copro_code', function () {
	check_admin_referer( 'copro_code' );
	if ( ! current_user_can( 'copro_gerer' ) ) {
		wp_die( 'Action réservée aux gestionnaires.' );
	}
	$code = '';
	while ( strlen( $code ) < 6 ) {
		$code .= substr( 'ABCDEFGHJKMNPQRSTUVWXYZ23456789', wp_rand( 0, 30 ), 1 ); // Sans les signes qui se ressemblent : I, L, O, 0, 1.
	}
	update_option( 'copro_code_residence', $code );
	copro_retour( 'copro-affiche', 'Le code est prêt. Imprimez l\'affiche.' );
} );

add_action( 'admin_post_copro_affiche', function () {
	check_admin_referer( 'copro_affiche' );
	if ( ! current_user_can( 'copro_gerer' ) || ! copro_code_lien() ) {
		wp_die( 'Affiche indisponible.' );
	}
	$accent = function_exists( 'calme' ) ? sanitize_hex_color( calme( 'accent' ) ) : '';
	$accent = $accent ? $accent : '#1E4D42';
	$page   = preg_replace( '#^https?://#', '', untrailingslashit( copro_page( 'inscription' ) ) );
	$nom    = get_bloginfo( 'name' );
	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	?><!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title><?php echo esc_html( 'Affiche, ' . wp_specialchars_decode( $nom, ENT_QUOTES ) ); ?></title>
<style>
@page{size:A4 portrait;margin:0}
*{box-sizing:border-box}
body{margin:0;background:#e9e9e9;color:#23272B;font:20px/1.45 Archivo,"Segoe UI",Arial,sans-serif}
.outils{padding:16px;text-align:center}
.outils button{min-height:48px;padding:8px 28px;border:0;border-radius:24px;background:<?php echo esc_attr( $accent ); ?>;color:#fff;font:inherit;cursor:pointer}
.feuille{display:flex;flex-direction:column;align-items:center;width:210mm;max-width:100%;min-height:296mm;margin:0 auto 24px;padding:22mm 20mm 18mm;background:#fff;text-align:center;border-top:8mm solid <?php echo esc_attr( $accent ); ?>;-webkit-print-color-adjust:exact;print-color-adjust:exact}
h1{margin:0;font-size:44px;line-height:1.15;font-weight:600;overflow-wrap:anywhere}
h2{margin:12mm 0 0;font-size:30px;line-height:1.25;font-weight:500}
p{margin:5mm 0 0;max-width:150mm}
#qr{width:86mm;height:86mm;margin-top:9mm}
#qr svg{display:block;width:100%;height:100%}
.code{font-size:24px}
.code b{display:block;margin-top:2mm;font-size:46px;line-height:1.2;letter-spacing:6px}
.adresse{font-weight:600;overflow-wrap:anywhere}
.bas{margin-top:auto;padding-top:8mm;color:#555;font-size:17px}
@media print{body{background:#fff}.outils{display:none}.feuille{margin:0}}
</style></head><body>
<div class="outils"><button type="button" id="imprimer">Imprimer</button></div>
<main class="feuille">
<h1><?php echo esc_html( wp_specialchars_decode( $nom, ENT_QUOTES ) ); ?></h1>
<h2>Copropriétaires, demandez votre accès au site de la résidence</h2>
<p>Scannez ce code avec l'appareil photo de votre téléphone.</p>
<div id="qr" role="img" aria-label="QR code vers la demande d'accès"></div>
<p>Ou ouvrez cette adresse :<br><span class="adresse"><?php echo esc_html( $page ); ?></span></p>
<p class="code">Code de résidence<b><?php echo esc_html( copro_code_residence() ); ?></b></p>
<p class="bas">Réservé aux copropriétaires. Chaque demande est vérifiée avant l'ouverture de l'accès.</p>
</main>
<script src="<?php echo esc_url( COPRO_URL . 'assets/qrcode.js?ver=' . COPRO_VERSION ); ?>"></script>
<script>
( function () {
	var q = qrcode( 0, 'M' );
	q.addData( <?php echo wp_json_encode( copro_code_lien(), JSON_HEX_TAG ); ?> );
	q.make();
	document.getElementById( 'qr' ).innerHTML = q.createSvgTag( { cellSize: 4, margin: 16, scalable: true } );
	document.getElementById( 'imprimer' ).addEventListener( 'click', function () { window.print(); } );
} )();
</script>
</body></html>
	<?php
	exit;
} );
