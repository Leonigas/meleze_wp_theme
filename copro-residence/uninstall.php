<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Les pages, les articles, les comptes et leurs rôles restent : ils appartiennent au site.
foreach ( array( 'copro_reglages', 'copro_version', 'copro_maj_auto', 'copro_maj_etat', 'copro_maj_conseillees', 'copro_visuels_avant', 'copro_code_residence', 'copro_reprise' ) as $copro_option ) {
	delete_option( $copro_option );
}
require_once ABSPATH . 'wp-admin/includes/misc.php';
$copro_fichier = wp_upload_dir( null, false )['basedir'] . '/.htaccess';
if ( file_exists( $copro_fichier ) ) {
	insert_with_markers( $copro_fichier, 'Copro documents', array() );
}
