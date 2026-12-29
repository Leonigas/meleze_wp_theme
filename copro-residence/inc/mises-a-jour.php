<?php
/**
 * Mises à jour automatiques.
 *
 * Le site lit version.json au lieu de publication. Ce fichier est signé : sans la clé privée de l'éditeur,
 * personne ne peut faire installer du code, même en prenant le contrôle du lieu de publication.
 */
defined( 'ABSPATH' ) || exit;

const COPRO_CONSEILLEES = array( 'updraftplus/updraftplus.php', 'fluent-smtp/fluent-smtp.php', 'two-factor/two-factor.php' );

// Lieu de publication. Un site peut en changer avec define( 'COPRO_MAJ_URL', '...' ) dans wp-config.php ; la signature reste exigée.
defined( 'COPRO_MAJ_URL' ) || define( 'COPRO_MAJ_URL', 'https://github.com/Leonigas/meleze_wp_theme/releases/latest/download/version.json' );

/** Clés publiques acceptées (Ed25519). Pour en changer : publier d'abord une version qui contient l'ancienne et la nouvelle. */
const COPRO_MAJ_CLES = array( '@@CLE@@' );

const COPRO_MAJ_FICHIER = 'copro-residence/copro-residence.php';

/** Lit et vérifie l'annonce de la dernière version. Renvoie un tableau ou une WP_Error. */
function copro_maj_lire() {
	$r = wp_remote_get( COPRO_MAJ_URL, array( 'timeout' => 10, 'limit_response_size' => 65536, 'user-agent' => 'copro-residence' ) );
	if ( is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) ) {
		return new WP_Error( 'copro_maj', 'Le lieu de publication ne répond pas.' );
	}
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	$d = is_array( $j ) && is_string( $j['annonce'] ?? null ) ? base64_decode( $j['annonce'], true ) : false;
	$s = is_array( $j ) && is_string( $j['signature'] ?? null ) ? base64_decode( $j['signature'], true ) : false;
	if ( ! $d || ! $s || SODIUM_CRYPTO_SIGN_BYTES !== strlen( $s ) ) {
		return new WP_Error( 'copro_maj', 'L\'annonce de mise à jour est illisible.' );
	}
	foreach ( COPRO_MAJ_CLES as $cle ) {
		if ( sodium_crypto_sign_verify_detached( $s, $d, (string) base64_decode( $cle ) ) ) {
			$a = json_decode( $d, true );
			$bon = is_array( $a ) && 'copro-residence' === ( $a['produit'] ?? '' ) && preg_match( '/^\d+\.\d+\.\d+$/', $a['version'] ?? '' ) && preg_match( '/^[0-9a-f]{64}$/', $a['sha256'] ?? '' ) && is_string( $a['fichier'] ?? null );
			return $bon ? $a : new WP_Error( 'copro_maj', 'L\'annonce de mise à jour est incomplète.' );
		}
	}
	return new WP_Error( 'copro_maj', 'La signature de la mise à jour n\'est pas valable. Rien n\'a été installé.' );
}

/** WordPress demande s'il existe une version plus récente (deux fois par jour). Le nom d'hôte vient de l'en-tête « Update URI ». */
add_filter( 'update_plugins_copro-residence.invalid', function ( $maj, $donnees, $fichier ) {
	if ( COPRO_MAJ_FICHIER !== $fichier ) {
		return $maj;
	}
	$a = copro_maj_lire();
	update_option( 'copro_maj_etat', array( 'date' => time(), 'erreur' => is_wp_error( $a ) ? $a->get_error_message() : '' ), false );
	if ( is_wp_error( $a ) ) {
		return $maj;
	}
	return array(
		'slug'         => 'copro-residence',
		'version'      => $a['version'],
		'url'          => '',
		'package'      => $a['fichier'],
		'requires'     => (string) ( $a['wordpress'] ?? '' ),
		'requires_php' => (string) ( $a['php'] ?? '' ),
		'tested'       => (string) ( $a['teste'] ?? '' ),
	);
}, 10, 3 );

/** Avant l'installation : l'annonce est relue, et le fichier reçu doit être exactement celui qu'elle signe. */
add_filter( 'upgrader_pre_download', function ( $reponse, $paquet, $upgrader, $extra = array() ) {
	if ( COPRO_MAJ_FICHIER !== ( $extra['plugin'] ?? '' ) || is_wp_error( $reponse ) ) {
		return $reponse;
	}
	$a = copro_maj_lire();
	if ( is_wp_error( $a ) ) {
		return $a;
	}
	if ( ! version_compare( $a['version'], COPRO_VERSION, '>' ) ) {
		return new WP_Error( 'copro_maj', 'Aucune version plus récente n\'est publiée.' );
	}
	$f = download_url( $a['fichier'], 300 );
	if ( is_wp_error( $f ) ) {
		return $f;
	}
	if ( ! hash_equals( $a['sha256'], (string) hash_file( 'sha256', $f ) ) ) {
		wp_delete_file( $f );
		return new WP_Error( 'copro_maj', 'Le fichier reçu n\'est pas celui que l\'éditeur a signé. Rien n\'a été installé.' );
	}
	return $f;
}, 10, 4 );

/** Fenêtre « Afficher les détails de la version ». */
add_filter( 'plugins_api', function ( $r, $action, $args ) {
	if ( 'plugin_information' !== $action || 'copro-residence' !== ( $args->slug ?? '' ) ) {
		return $r;
	}
	$a = copro_maj_lire();
	return is_wp_error( $a ) ? $a : (object) array( 'name' => COPRO_PRODUIT, 'slug' => 'copro-residence', 'version' => $a['version'], 'external' => true, 'sections' => array( 'changelog' => '<p>' . nl2br( esc_html( $a['notes'] ?? '' ) ) . '</p>' ) );
}, 10, 3 );

/**
 * Après une mise à jour : la première tâche planifiée ou page d'administration remet en place ce qui dépend de la version.
 * Les réglages, pages et textes du site ne sont pas touchés.
 */
add_action( 'init', function () {
	if ( COPRO_VERSION === get_option( 'copro_version' ) || ! ( is_admin() || wp_doing_cron() ) || wp_installing() ) {
		return;
	}
	if ( get_transient( 'copro_maj_encours' ) ) {
		return;
	}
	set_transient( 'copro_maj_encours', 1, 5 * MINUTE_IN_SECONDS );
	copro_creer_roles();
	copro_proteger_dossier();
	if ( ! wp_next_scheduled( 'copro_menage' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'copro_menage' );
	}
	// Activées une seule fois : si l'administrateur les coupe ensuite dans Extensions, son choix est respecté.
	if ( ! get_option( 'copro_maj_auto' ) ) {
		$auto = (array) get_site_option( 'auto_update_plugins', array() );
		update_site_option( 'auto_update_plugins', array_values( array_unique( array_merge( $auto, array( COPRO_MAJ_FICHIER ) ) ) ) );
		update_option( 'copro_maj_auto', 1 );
	}
	copro_maj_auto_conseillees();
	if ( copro_maj_theme() ) {
		copro_maj_textes();
		copro_maj_visuels();
		copro_maj_numeros();
		update_option( 'copro_version', COPRO_VERSION );
		delete_transient( 'copro_maj_encours' );
	} // Sinon : nouvel essai dans cinq minutes.
}, 50 );

/** Extensions conseillées : mises à jour automatiques activées une seule fois pour chacune. Un choix fait ensuite dans Extensions est respecté. */
function copro_maj_auto_conseillees() {
	$fait = (array) get_option( 'copro_maj_conseillees', array() );
	$auto = (array) get_site_option( 'auto_update_plugins', array() );
	foreach ( COPRO_CONSEILLEES as $f ) {
		if ( ! in_array( $f, $fait, true ) && in_array( $f, (array) get_option( 'active_plugins', array() ), true ) ) {
			$fait[] = $f;
			$auto[] = $f;
		}
	}
	update_site_option( 'auto_update_plugins', array_values( array_unique( $auto ) ) );
	update_option( 'copro_maj_conseillees', $fait, false );
}

/** 1.7.0 : la politique de confidentialité parle d'appartement, puis (1.7.2) de la photo de profil. Une page retouchée à la main n'est pas modifiée. */
function copro_maj_textes() {
	$p = get_page_by_path( 'politique-de-confidentialite' );
	if ( ! $p || get_post_meta( $p->ID, '_copro_texte', true ) !== md5( $p->post_content ) || '' === $p->post_content ) {
		return;
	}
	$t = str_replace( 'numéro de lot', 'numéro d\'appartement', $p->post_content );
	// 1.7.2 : la photo de profil, juste avant les messages.
	$avant = "<!-- wp:paragraph -->\n<p><strong>Vos messages :";
	if ( false === strpos( $t, 'Votre photo de profil,' ) ) {
		$t = str_replace( $avant, copro_bloc( COPRO_TEXTE_PROFIL ) . $avant, $t );
	}
	if ( $t === $p->post_content ) {
		return;
	}
	wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_content' => $t ) ) );
	update_post_meta( $p->ID, '_copro_texte', md5( get_post( $p->ID )->post_content ) );
}

/** Remplace le thème installé par celui de l'extension s'il est plus ancien. Les réglages du thème sont dans la base et restent. */
function copro_maj_theme() {
	$theme = wp_get_theme( COPRO_THEME );
	$zip   = COPRO_DIR . 'theme/' . COPRO_THEME . '.zip';
	$fixe  = COPRO_DIR . 'theme/version.txt';
	if ( ! $theme->exists() || ! file_exists( $zip ) || ! file_exists( $fixe ) || ! version_compare( trim( (string) file_get_contents( $fixe ) ), (string) $theme->get( 'Version' ), '>' ) ) {
		return true;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/theme.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	$ok = ( new Theme_Upgrader( new Automatic_Upgrader_Skin() ) )->install( $zip, array( 'overwrite_package' => true ) );
	return true === $ok;
}
