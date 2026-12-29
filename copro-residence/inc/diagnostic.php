<?php
/**
 * État du site : contrôles faits en vrai, comme un visiteur sans compte.
 */
defined( 'ABSPATH' ) || exit;

/** Ouvre une adresse sans cookie. */
function copro_visiter( $url ) {
	return wp_remote_get( $url, array( 'timeout' => 10, 'redirection' => 0, 'sslverify' => false, 'cookies' => array() ) );
}

/** Dépose un vrai document et essaie de l'ouvrir sans compte. true, false, ou null si le test est impossible. */
function copro_essai_document() {
	$d     = wp_upload_dir( null, false );
	$nom   = 'copro-essai-' . wp_generate_password( 12, false ) . '.txt';
	$jeton = wp_generate_password( 24, false );
	if ( ! wp_mkdir_p( $d['basedir'] ) || false === file_put_contents( $d['basedir'] . '/' . $nom, $jeton ) ) {
		return null;
	}
	$r = copro_visiter( $d['baseurl'] . '/' . $nom );
	unlink( $d['basedir'] . '/' . $nom );
	$code = wp_remote_retrieve_response_code( $r );
	if ( is_wp_error( $r ) || $code >= 500 ) {
		return null;
	}
	return false === strpos( wp_remote_retrieve_body( $r ), $jeton );
}

/** Liste des contrôles : état (ok, faire, grave), titre, explication. */
function copro_controles() {
	$l     = array();
	$prive = (bool) copro_reglage( 'prive' );
	$lien  = function ( $url, $t ) {
		return ' <a href="' . esc_url( admin_url( $url ) ) . '">' . esc_html( $t ) . '</a>';
	};
	if ( $prive ) {
		$e   = copro_essai_document();
		$l[] = $e ? array( 'ok', 'Documents protégés', 'Un document d\'essai a été refusé à un visiteur sans compte.' )
			: ( null === $e ? array( 'faire', 'Documents : à vérifier à la main', 'Le site n\'a pas pu s\'ouvrir lui-même. Copiez l\'adresse d\'un PDF et ouvrez-la dans une fenêtre privée : la page de connexion doit s\'afficher.' )
			: array( 'grave', 'Documents ouverts à tous', 'Votre serveur ignore les règles de protection (fichier .htaccess). Ne publiez pas de document avant d\'avoir réglé ce point avec l\'hébergeur. Sur nginx : <code>location ~ ^/wp-content/uploads/(.+)$ { rewrite ^/wp-content/uploads/(.+)$ /index.php?copro_fichier=$1 last; }</code>' ) );
		$a = get_posts( array( 'numberposts' => 1, 'meta_query' => array( array( 'key' => '_copro_public', 'compare' => 'NOT EXISTS' ) ) ) );
		if ( $a ) {
			$r   = copro_visiter( get_permalink( $a[0] ) );
			$c   = wp_remote_retrieve_response_code( $r );
			$l[] = is_wp_error( $r ) ? array( 'faire', 'Articles : à vérifier à la main', 'Ouvrez un article dans une fenêtre privée : la page de connexion doit s\'afficher.' )
				: ( in_array( $c, array( 301, 302, 303 ), true ) ? array( 'ok', 'Articles réservés', 'Un visiteur sans compte est envoyé vers la connexion.' ) : array( 'grave', 'Articles visibles sans connexion', 'Une extension de cache en est souvent la cause. Videz-la ou désactivez-la.' ) );
		}
	} else {
		$l[] = array( 'faire', 'Site ouvert à tous', 'Les articles et les documents sont publics.' . $lien( 'admin.php?page=copro-assistant', 'Réserver l\'accès' ) );
	}
	$l[] = 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ) ? array( 'ok', 'Connexion chiffrée (https)', 'L\'adresse du site est en https.' ) : array( 'grave', 'Site sans https', 'Activez le certificat SSL chez l\'hébergeur, puis passez les deux adresses en https.' . $lien( 'options-general.php', 'Réglages' ) );
	$l[] = get_option( 'blog_public' ) ? array( 'faire', 'Site visible dans les moteurs de recherche', 'C\'est normal pour un site public.' . $lien( 'options-reading.php', 'Changer' ) ) : array( 'ok', 'Moteurs de recherche écartés', 'Le site leur demande de ne pas l\'afficher.' );
	$vides = array();
	foreach ( array( 'mentions-legales' => 'Mentions légales', 'politique-de-confidentialite' => 'Politique de confidentialité' ) as $s => $t ) {
		$p = get_page_by_path( $s );
		if ( ! $p || 'publish' !== $p->post_status || false !== strpos( $p->post_content, '[à compléter' ) ) {
			$vides[] = $t;
		}
	}
	$l[]  = $vides ? array( 'faire', 'Pages légales à compléter', implode( ', ', $vides ) . '.' . $lien( 'admin.php?page=copro-assistant', 'Compléter' ) ) : array( 'ok', 'Pages légales remplies', 'Faites-les relire par le responsable du site.' );
	$mail = get_option( 'copro_mail_ok' );
	$l[]  = $mail ? array( 'ok', 'E-mail d\'essai reçu', 'Confirmé le ' . esc_html( wp_date( 'j F Y', (int) $mail ) ) . '.' ) : array( 'faire', 'Envoi des e-mails à essayer', 'Sans e-mail, personne ne peut choisir son mot de passe. Envoyez un essai avec le bouton plus bas.' );
	$ext  = copro_extensions();
	$l    = array_merge( $l, is_plugin_active( $ext['updraftplus'][2] ) ? copro_controle_sauvegardes( $lien ) : array( array( 'faire', 'Pas de sauvegarde repérée', 'Installez UpdraftPlus, ou vérifiez celle de l\'hébergeur.' . $lien( 'admin.php?page=copro-assistant', 'Installer' ) ) ) );
	$sans = array();
	foreach ( get_users( array( 'capability' => 'copro_gerer' ) ) as $u ) {
		if ( ! class_exists( 'Two_Factor_Core' ) || ! Two_Factor_Core::is_user_using_two_factor( $u->ID ) ) {
			$sans[] = $u->display_name;
		}
	}
	$l[] = $sans ? array( 'faire', 'Double authentification à activer', 'Comptes de gestion sans double authentification : ' . esc_html( implode( ', ', $sans ) ) . '. Chacun l\'active dans son profil, avec l\'extension Two Factor.' . $lien( 'profile.php', 'Mon profil' ) ) : array( 'ok', 'Double authentification', 'Tous les comptes de gestion l\'utilisent.' );
	$manque = array();
	foreach ( copro_services() as $s => $c ) {
		if ( copro_reglage( $s ) && ! copro_page( $s ) ) {
			$manque[] = $c[0];
		}
	}
	if ( $manque ) {
		$l[] = array( 'faire', 'Pages à créer', implode( ', ', $manque ) . '. Relancez l\'assistant : il crée ces pages et les ajoute au menu, ou décochez ces services.' . $lien( 'admin.php?page=copro-assistant', 'Ouvrir l\'assistant' ) );
	}
	if ( copro_reglage( 'avis' ) ) {
		$retard = array_filter( array_keys( (array) _get_cron_array() ), function ( $t ) {
			return is_int( $t ) && $t < time() - HOUR_IN_SECONDS;
		} );
		$l[] = $retard ? array( 'faire', 'Tâches automatiques en retard', 'Les e-mails des nouveaux articles et les sauvegardes peuvent attendre. Chez l\'hébergeur, créez une tâche planifiée qui ouvre <code>' . esc_html( site_url( 'wp-cron.php' ) ) . '</code> aussi souvent que possible.' )
			: array( 'ok', 'E-mail à chaque nouvel article', count( copro_avis_destinataires() ) . ' destinataires pour l\'instant. Ces envois partent quand le site reçoit une visite : sur un site peu visité, créez chez l\'hébergeur une tâche planifiée qui ouvre <code>' . esc_html( site_url( 'wp-cron.php' ) ) . '</code>.' );
	}
	$maj  = (array) get_option( 'copro_maj_etat', array() );
	$auto = in_array( COPRO_MAJ_FICHIER, (array) get_site_option( 'auto_update_plugins', array() ), true ) && wp_is_auto_update_enabled_for_type( 'plugin' );
	if ( ! $auto ) {
		$l[] = array( 'faire', 'Mises à jour automatiques coupées', 'Les corrections de sécurité de ' . COPRO_PRODUIT . ' ne s\'installeront pas seules.' . $lien( 'plugins.php', 'Les activer' ) );
	} elseif ( ! empty( $maj['erreur'] ) ) {
		$l[] = array( 'faire', 'Mises à jour : dernier contrôle en échec', esc_html( $maj['erreur'] ) . ' Nouvel essai automatique dans la journée.' );
	} elseif ( empty( $maj['date'] ) || $maj['date'] < time() - WEEK_IN_SECONDS ) {
		$l[] = array( 'faire', 'Mises à jour jamais ou rarement contrôlées', 'Le contrôle se fait deux fois par jour, si le site reçoit des visites ou si une tâche planifiée est en place.' . $lien( 'update-core.php?force-check=1', 'Contrôler maintenant' ) );
	} else {
		$l[] = array( 'ok', 'Mises à jour automatiques', 'Version ' . COPRO_VERSION . ', dernier contrôle le ' . esc_html( wp_date( 'j F Y à H:i', (int) $maj['date'] ) ) . '.' );
	}
	$coupees = array();
	foreach ( $ext as $e ) {
		if ( is_plugin_active( $e[2] ) && ! ( in_array( $e[2], (array) get_site_option( 'auto_update_plugins', array() ), true ) && wp_is_auto_update_enabled_for_type( 'plugin' ) ) ) {
			$coupees[] = $e[0];
		}
	}
	if ( $coupees ) {
		$l[] = array( 'faire', 'Extensions sans mise à jour automatique', implode( ', ', $coupees ) . '.' . $lien( 'plugins.php', 'Les activer' ) );
	}
	if ( username_exists( 'admin' ) ) {
		$l[] = array( 'faire', 'Un compte s\'appelle « admin »', 'C\'est le premier nom essayé par les robots. Créez un autre administrateur, puis supprimez celui-ci.' . $lien( 'users.php', 'Comptes' ) );
	}
	if ( copro_a_des_exemples() ) {
		$l[] = array( 'faire', 'Contenu d\'exemple présent', 'Retirez-le avant de livrer le site, avec le bouton plus bas.' );
	}
	if ( copro_reglage( 'demo' ) ) {
		$l[] = array( 'faire', 'Coordonnées d\'exemple affichées', 'Le lieu, l\'adresse, le téléphone et l\'e-mail montrés sur le site sont fictifs. Les messages arrivent toujours à ' . esc_html( copro_reglage( 'mail' ) ) . '.' . $lien( 'admin.php?page=copro-assistant', 'Montrer les vraies' ) );
	}
	$fictifs = array_filter( array( 'logo' => 'logo', 'photo' => 'photo d\'accueil', 'photo_connexion' => 'photo de connexion' ), function ( $k ) {
		return copro_est_visuel_exemple( (string) get_theme_mod( $k ) );
	}, ARRAY_FILTER_USE_KEY );
	if ( $fictifs ) {
		$l[] = array( 'faire', 'Images d\'exemple à remplacer', ucfirst( implode( ', ', $fictifs ) ) . '.' . $lien( 'admin.php?page=copro-assistant', 'Mettre les vraies' ) );
	}
	$photo = (string) get_theme_mod( 'photo' );
	$image = $photo ? wp_get_attachment_metadata( function_exists( 'calme_piece' ) ? calme_piece( $photo ) : attachment_url_to_postid( $photo ) ) : false;
	if ( ! empty( $image['width'] ) && $image['width'] < 2000 ) {
		$l[] = array( 'faire', 'Photo d\'accueil trop petite', 'Elle fait ' . (int) $image['width'] . ' pixels de large et paraîtra floue sur un grand écran. Choisissez-en une de 2560 pixels de large si possible.' . $lien( 'admin.php?page=copro-assistant', 'La remplacer' ) );
	}
	if ( function_exists( 'calme' ) && ! get_theme_mod( 'photo' ) ) {
		$l[] = array( 'faire', 'Photo de la résidence à ajouter', 'L\'accueil montre un dessin.' . $lien( 'customize.php?autofocus[panel]=calme', 'Personnaliser' ) );
	}
	return $l;
}

/** Sauvegardes faites par UpdraftPlus, d'après son historique : « Bon » seulement s'il en existe une, complète et récente. */
function copro_controle_sauvegardes( $lien ) {
	$voir      = $lien( 'options-general.php?page=updraftplus', 'Ouvrir UpdraftPlus' );
	$sets      = array_filter( (array) get_option( 'updraft_backup_history', array() ), 'is_array' );
	krsort( $sets );
	// La base et les fichiers peuvent être dans deux sauvegardes différentes : il faut les deux.
	$base     = array_filter( $sets, function ( $s ) { return ! empty( $s['db'] ); } );
	$fichiers = array_filter( $sets, function ( $s ) { return ! empty( $s['uploads'] ); } );
	if ( ! $base || ! $fichiers ) {
		$prevue = wp_next_scheduled( 'updraft_backup' );
		return array( array( 'faire', 'Aucune sauvegarde complète pour l\'instant', ( $prevue ? 'La première est prévue le ' . esc_html( wp_date( 'j F Y à H:i', $prevue ) ) . '. ' : 'Aucune n\'est prévue. ' ) . 'Lancez-en une maintenant pour ne pas attendre.' . $voir ) );
	}
	$date    = min( (int) array_key_first( $base ), (int) array_key_first( $fichiers ) );
	$ailleurs = function ( $s ) {
		return (bool) array_diff( array_filter( (array) ( $s['service'] ?? array() ) ), array( 'none' ) );
	};
	$service = $ailleurs( reset( $base ) ) && $ailleurs( reset( $fichiers ) );
	$quand   = 'Dernière sauvegarde complète le ' . esc_html( wp_date( 'j F Y à H:i', $date ) ) . '.';
	return array(
		$date < time() - 15 * DAY_IN_SECONDS ? array( 'faire', 'Sauvegarde trop ancienne', $quand . $voir ) : array( 'ok', 'Sauvegarde récente', $quand . ' Essayez une restauration avant de compter dessus.' ),
		$service ? array( 'ok', 'Copie hors de l\'hébergement', 'La dernière sauvegarde est aussi envoyée ailleurs.' ) : array( 'faire', 'Sauvegardes seulement sur l\'hébergement', 'Si l\'hébergement tombe, elles tombent avec lui. Réglez un stockage distant.' . $voir ),
	);
}

function copro_ecran_etat() {
	$couleurs = array( 'grave' => array( '#8A1C1C', 'À régler tout de suite' ), 'faire' => array( '#8A5A00', 'À faire' ), 'ok' => array( '#1E6B3A', 'Bon' ) );
	$l        = copro_controles();
	usort( $l, function ( $a, $b ) use ( $couleurs ) {
		return array_search( $a[0], array_keys( $couleurs ), true ) <=> array_search( $b[0], array_keys( $couleurs ), true );
	} );
	echo '<div class="wrap"><h1>État du site</h1>';
	copro_note();
	echo '<table class="widefat striped" style="max-width:1000px"><tbody>';
	foreach ( $l as $c ) {
		echo '<tr><td style="width:170px;color:' . esc_attr( $couleurs[ $c[0] ][0] ) . '"><strong>' . esc_html( $couleurs[ $c[0] ][1] ) . '</strong></td><td><strong>' . esc_html( $c[1] ) . '</strong><br>' . wp_kses_post( $c[2] ) . '</td></tr>';
	}
	echo '</tbody></table><p style="margin-top:20px">' . copro_bouton( 'copro_essai_mail', 'Envoyer un e-mail d\'essai à ' . copro_reglage( 'mail' ) ); // phpcs:ignore
	echo copro_bouton( 'copro_mail_recu', 'Je l\'ai bien reçu' ); // phpcs:ignore
	echo copro_bouton( 'copro_sans_exemples', 'Retirer le contenu d\'exemple', array(), 'button', 'Supprimer les articles, images et documents d\\\'exemple, même modifiés, et remettre vos coordonnées ?' ) . '</p></div>'; // phpcs:ignore
}

foreach ( array(
	'copro_essai_mail'    => function () {
		$ok = wp_mail( copro_reglage( 'mail' ), 'E-mail d\'essai du site ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), "Si vous lisez ce message, le site sait envoyer des e-mails.\n\nVérifiez qu'il n'est pas arrivé dans les indésirables." );
		copro_retour( 'copro-etat', $ok ? 'E-mail parti. Vérifiez la boîte de réception et les indésirables, puis confirmez.' : 'L\'e-mail n\'est pas parti. Installez et réglez FluentSMTP.', ! $ok );
	},
	'copro_mail_recu'     => function () {
		update_option( 'copro_mail_ok', time() );
		copro_retour( 'copro-etat', 'C\'est noté.' );
	},
	'copro_sans_exemples' => function () {
		copro_retour( 'copro-etat', copro_retirer_exemples() . ' éléments d\'exemple supprimés.' );
	},
) as $copro_action => $copro_faire ) {
	add_action( 'admin_post_' . $copro_action, function () use ( $copro_action, $copro_faire ) {
		check_admin_referer( $copro_action );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Action réservée à l\'administrateur.' );
		}
		$copro_faire();
	} );
}
