<?php
/**
 * Mises à jour automatiques du thème, pour un site qui n'a pas l'extension Résidence en ligne.
 * Avec l'extension, c'est elle qui met le thème à jour et ce fichier ne fait rien.
 *
 * Le site lit l'annonce signée de la dernière version publiée. Le thème est pris dans le zip de cette version.
 * Sans la clé privée de l'éditeur, personne ne peut faire installer du code, même en prenant le contrôle du lieu de publication.
 */
defined( 'ABSPATH' ) || exit;

if ( defined( 'COPRO_VERSION' ) ) {
	return;
}

// Lieu de publication. Un site peut en changer avec define( 'COPRO_MAJ_URL', '...' ) dans wp-config.php ; la signature reste exigée.
defined( 'COPRO_MAJ_URL' ) || define( 'COPRO_MAJ_URL', 'https://github.com/Leonigas/meleze_wp_theme/releases/latest/download/version.json' );

/** Clés publiques acceptées (Ed25519), écrites par build.py. Pour en changer : publier d'abord une version qui contient l'ancienne et la nouvelle. */
const CALME_MAJ_CLES = array( '@@CLE@@' );

/** Lit et vérifie l'annonce. Renvoie un tableau ou une WP_Error. */
function calme_maj_lire() {
	$r = wp_remote_get( COPRO_MAJ_URL, array( 'timeout' => 10, 'limit_response_size' => 65536, 'user-agent' => 'copro-residence' ) );
	if ( is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) ) {
		return new WP_Error( 'calme_maj', 'Le lieu de publication ne répond pas.' );
	}
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	$d = is_array( $j ) && is_string( $j['annonce'] ?? null ) ? base64_decode( $j['annonce'], true ) : false;
	$s = is_array( $j ) && is_string( $j['signature'] ?? null ) ? base64_decode( $j['signature'], true ) : false;
	if ( ! $d || ! $s || SODIUM_CRYPTO_SIGN_BYTES !== strlen( $s ) ) {
		return new WP_Error( 'calme_maj', 'L\'annonce de mise à jour est illisible.' );
	}
	foreach ( CALME_MAJ_CLES as $cle ) {
		$cle = (string) base64_decode( $cle );
		if ( SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES === strlen( $cle ) && sodium_crypto_sign_verify_detached( $s, $d, $cle ) ) {
			$a   = json_decode( $d, true );
			$bon = is_array( $a ) && 'copro-residence' === ( $a['produit'] ?? '' ) && preg_match( '/^\d+\.\d+\.\d+$/', $a['theme'] ?? '' ) && preg_match( '/^[0-9a-f]{64}$/', $a['sha256'] ?? '' ) && is_string( $a['fichier'] ?? null );
			return $bon ? $a : new WP_Error( 'calme_maj', 'La dernière version publiée n\'annonce pas de thème.' );
		}
	}
	return new WP_Error( 'calme_maj', 'La signature de la mise à jour n\'est pas valable. Rien n\'a été installé.' );
}

/** L'accueil s'affiche-t-il en entier avec ce thème ? */
function calme_maj_verifier() {
	$r = wp_remote_get( add_query_arg( 'verification', time(), home_url( '/' ) ), array( 'timeout' => 30, 'sslverify' => apply_filters( 'https_local_ssl_verify', false ) ) );
	$c = is_wp_error( $r ) ? '' : wp_remote_retrieve_body( $r );
	return ! is_wp_error( $r ) && 200 === wp_remote_retrieve_response_code( $r ) && false !== strpos( $c, '<div class="calme ' ) && false !== strpos( $c, '</html>' );
}

/** WordPress demande s'il existe une version plus récente (deux fois par jour). Le nom d'hôte vient de l'en-tête « Update URI ». */
add_filter( 'update_themes_copro-residence.invalid', function ( $maj, $donnees, $theme ) {
	if ( get_template() !== $theme ) {
		return $maj;
	}
	$a = calme_maj_lire();
	// Une version qui a déjà empêché ce site de s'afficher n'est pas proposée de nouveau.
	$refusee = ! is_wp_error( $a ) && get_option( 'calme_maj_refusee' ) === $a['theme'];
	$erreur  = is_wp_error( $a ) ? $a->get_error_message() : ( $refusee ? 'La version ' . $a['theme'] . ' ne fonctionnait pas sur ce site. L\'ancienne a été remise.' : '' );
	update_option( 'calme_maj_etat', array( 'date' => time(), 'erreur' => $erreur ), false );
	if ( $erreur ) {
		return $maj;
	}
	return array(
		'theme'        => $theme,
		'version'      => $a['theme'],
		'url'          => 'https://github.com/Leonigas/meleze_wp_theme/releases',
		'package'      => $a['fichier'],
		'requires'     => (string) ( $a['wordpress'] ?? '' ),
		'requires_php' => (string) ( $a['php'] ?? '' ),
		'tested'       => (string) ( $a['teste'] ?? '' ),
	);
}, 10, 3 );

/** Avant l'installation : l'annonce est relue, le fichier reçu doit être celui qu'elle signe, et le thème en est extrait. */
add_filter( 'upgrader_pre_download', function ( $reponse, $paquet, $upgrader, $extra = array() ) {
	if ( get_template() !== ( $extra['theme'] ?? '' ) || is_wp_error( $reponse ) ) {
		return $reponse;
	}
	$a = calme_maj_lire();
	if ( is_wp_error( $a ) ) {
		return $a;
	}
	if ( ! version_compare( $a['theme'], CALME_VERSION, '>' ) ) {
		return new WP_Error( 'calme_maj', 'Aucune version plus récente n\'est publiée.' );
	}
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'calme_maj', 'L\'extension PHP « zip » manque sur ce serveur.' );
	}
	$f = download_url( $a['fichier'], 300 );
	if ( is_wp_error( $f ) ) {
		return $f;
	}
	if ( ! hash_equals( $a['sha256'], (string) hash_file( 'sha256', $f ) ) ) {
		wp_delete_file( $f );
		return new WP_Error( 'calme_maj', 'Le fichier reçu n\'est pas celui que l\'éditeur a signé. Rien n\'a été installé.' );
	}
	$z     = new ZipArchive();
	$theme = true === $z->open( $f ) ? $z->getFromName( 'copro-residence/theme/calme-copropriete.zip' ) : false;
	if ( ! $theme || false === file_put_contents( $f, $theme ) ) {
		wp_delete_file( $f );
		return new WP_Error( 'calme_maj', 'Le thème est absent du fichier reçu. Rien n\'a été installé.' );
	}
	// Point de comparaison pour la vérification qui suit l'installation.
	// WordPress a déjà mis le site en maintenance quand la mise à jour est automatique : il est rouvert le temps de l'essai.
	$maintenance = file_exists( ABSPATH . '.maintenance' );
	$upgrader->maintenance_mode( false );
	$GLOBALS['calme_maj_avant'] = calme_maj_verifier();
	if ( $maintenance ) {
		$upgrader->maintenance_mode( true );
	}
	return $f;
}, 10, 4 );

/** Après l'installation : si l'accueil ne s'affiche plus, l'ancienne version est remise. WordPress ne le fait que pour les extensions. */
add_action( 'upgrader_process_complete', function ( $upgrader, $extra ) {
	$t = get_template();
	if ( empty( $GLOBALS['calme_maj_avant'] ) || ( ( $extra['theme'] ?? '' ) !== $t && ! in_array( $t, (array) ( $extra['themes'] ?? array() ), true ) ) ) {
		return;
	}
	$GLOBALS['calme_maj_avant'] = false;
	if ( is_wp_error( $upgrader->skin->result ?? null ) ) {
		return; // WordPress remet lui-même l'ancienne version quand la copie échoue.
	}
	// Le temps que le serveur relise les fichiers PHP remplacés.
	sleep( 3 );
	$upgrader->maintenance_mode( false );
	if ( calme_maj_verifier() || calme_maj_verifier() ) {
		return;
	}
	$style = get_theme_root( $t ) . '/' . $t . '/style.css';
	$recue = get_file_data( $style, array( 'v' => 'Version' ) )['v'];
	$remis = $upgrader->restore_temp_backup( array( array( 'dir' => 'themes', 'slug' => $t, 'src' => get_theme_root( $t ) ) ) );
	update_option( 'calme_maj_refusee', $recue, false );
	update_option( 'calme_maj_etat', array( 'date' => time(), 'erreur' => is_wp_error( $remis ) ? 'La version ' . $recue . ' ne fonctionne pas et l\'ancienne n\'a pas pu être remise.' : 'La version ' . $recue . ' ne fonctionnait pas sur ce site. L\'ancienne a été remise.' ), false );
	wp_clean_themes_cache();
}, 20, 2 );

/** Le dernier problème est montré à ceux qui gèrent les thèmes. */
add_action( 'admin_notices', function () {
	$e = (array) get_option( 'calme_maj_etat', array() );
	if ( ! empty( $e['erreur'] ) && current_user_can( 'update_themes' ) && in_array( get_current_screen()->id ?? '', array( 'themes', 'update-core' ), true ) ) {
		printf( '<div class="notice notice-warning"><p><strong>Mises à jour du thème :</strong> %s</p></div>', esc_html( $e['erreur'] ) );
	}
} );
