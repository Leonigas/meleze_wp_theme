<?php
/**
 * Assistant d'installation. On peut le relancer : il complète le site et n'écrase pas une page modifiée à la main.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_menu_page( COPRO_PRODUIT, COPRO_PRODUIT, 'copro_gerer', 'copro-membres', 'copro_ecran_membres', 'dashicons-admin-multisite', 3 );
	add_submenu_page( 'copro-membres', 'Copropriétaires', 'Copropriétaires', 'copro_gerer', 'copro-membres', 'copro_ecran_membres' );
	add_submenu_page( 'copro-membres', 'Installation', 'Installation', 'manage_options', 'copro-assistant', 'copro_ecran_assistant' );
	add_submenu_page( 'copro-membres', 'État du site', 'État du site', 'manage_options', 'copro-etat', 'copro_ecran_etat' );
} );

// WordPress place les dates et les sondages avant : Copropriétaires reste la première page du menu.
add_action( 'admin_menu', function () {
	global $submenu;
	if ( isset( $submenu['copro-membres'] ) ) {
		usort( $submenu['copro-membres'], function ( $a, $b ) {
			return ( 'copro-membres' === $b[2] ) <=> ( 'copro-membres' === $a[2] );
		} );
	}
}, 99 );

/** Après une action : retour à l'écran avec un message. */
function copro_retour( $ecran, $message, $erreur = false ) {
	set_transient( 'copro_note_' . get_current_user_id(), array( $message, $erreur ), 60 );
	wp_safe_redirect( admin_url( 'admin.php?page=' . $ecran ) );
	exit;
}

function copro_note() {
	$cle = 'copro_note_' . get_current_user_id();
	$n   = get_transient( $cle );
	if ( $n ) {
		delete_transient( $cle );
		echo '<div class="notice notice-' . ( $n[1] ? 'error' : 'success' ) . '"><p>' . esc_html( $n[0] ) . '</p></div>';
	}
}

/** Bouton qui déclenche une action d'administration. */
function copro_bouton( $action, $texte, $champs = array(), $classe = 'button', $confirmer = '' ) {
	$o = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline"' . ( $confirmer ? ' onsubmit="return confirm(\'' . esc_js( $confirmer ) . '\')"' : '' ) . '>' . wp_nonce_field( $action, '_wpnonce', true, false ) . '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
	foreach ( $champs as $k => $v ) {
		$o .= '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
	}
	return $o . '<button class="' . esc_attr( $classe ) . '">' . esc_html( $texte ) . '</button></form> ';
}

/** Extensions conseillées, prises sur WordPress.org. */
function copro_extensions() {
	return array(
		'updraftplus' => array( 'UpdraftPlus', 'Sauvegardes automatiques du site, à envoyer hors de l\'hébergement.', 'updraftplus/updraftplus.php' ),
		'fluent-smtp' => array( 'FluentSMTP', 'Fait partir les e-mails par une vraie boîte, pour qu\'ils n\'arrivent pas en indésirables.', 'fluent-smtp/fluent-smtp.php' ),
		'two-factor'  => array( 'Two Factor', 'Double authentification pour les personnes qui gèrent le site.', 'two-factor/two-factor.php' ),
	);
}

function copro_ecran_assistant() {
	$r      = array( 'nom' => get_bloginfo( 'name' ) ) + (array) get_option( 'copro_reglages', array() ) + copro_reglages_defaut();
	$fait   = get_option( 'copro_installe' );
	$ligne  = function ( $cle, $titre, $aide = '', $type = 'text' ) use ( $r ) {
		echo '<tr><th><label for="c-' . esc_attr( $cle ) . '">' . esc_html( $titre ) . '</label></th><td><input class="regular-text" type="' . esc_attr( $type ) . '" id="c-' . esc_attr( $cle ) . '" name="' . esc_attr( $cle ) . '" value="' . esc_attr( $r[ $cle ] ?? '' ) . '">' . ( $aide ? '<p class="description">' . esc_html( $aide ) . '</p>' : '' ) . '</td></tr>';
	};
	$theme    = function_exists( 'calme' );
	$identite = $theme ? calme_identite() : 'foret';
	$propre   = $theme && ! in_array( $identite, array( 'foret', 'azur' ), true );
	echo '<div class="wrap"><h1>Installer le site de la résidence</h1>';
	copro_note();
	if ( $fait ) {
		echo '<div class="notice notice-info"><p>Le site a été installé le ' . esc_html( wp_date( 'j F Y', (int) $fait ) ) . '. Vous pouvez relancer l\'assistant : il complète ce qui manque et garde les pages que vous avez modifiées. <a href="' . esc_url( admin_url( 'admin.php?page=copro-etat' ) ) . '">Voir l\'état du site</a></p></div>';
	}
	echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'copro_installer' );
	echo '<input type="hidden" name="action" value="copro_installer">';
	echo '<h2>1. La résidence</h2><table class="form-table">';
	$ligne( 'nom', 'Nom de la résidence' );
	$ligne( 'lieu', 'Lieu', 'Station ou commune. S\'affiche sous le nom.' );
	echo '<tr><th>Le site est tenu par</th><td>';
	foreach ( array( 'association' => 'Une association de propriétaires', 'conseil' => 'Un conseil syndical' ) as $k => $t ) {
		echo '<label style="display:block"><input type="radio" name="type" value="' . esc_attr( $k ) . '" ' . checked( $r['type'], $k, false ) . '> ' . esc_html( $t ) . '</label>';
	}
	echo '</td></tr>';
	$ligne( 'mail', 'E-mail de contact', 'Reçoit les demandes d\'accès et les messages.', 'email' );
	echo '</table><h2>2. Le style</h2><table class="form-table"><tr><th>Couleurs de départ</th><td>';
	foreach ( ( $propre ? array( $identite => 'Celles de votre résidence : ' . calme_identites()[ $identite ]['libelle'] ) : array( 'foret' => 'Forêt (vert et crème)', 'azur' => 'Azur (bleu et blanc)' ) ) as $k => $t ) {
		echo '<label style="display:block"><input type="radio" name="identite" value="' . esc_attr( $k ) . '" ' . checked( $identite, $k, false ) . '> ' . esc_html( $t ) . '</label>';
	}
	echo '<p class="description">' . ( $theme ? 'Les couleurs et les textes se changent aussi dans Apparence &gt; Personnaliser.' : 'Le thème fourni sera installé et activé.' ) . '</p></td></tr>';
	foreach ( array( 'photo' => array( 'Grande photo', 'JPEG ou WebP, en largeur, 2560 pixels de large si possible pour rester nette sur un grand écran. Sans photo, l\'accueil montre un dessin.' ), 'photo_connexion' => array( 'Photo de la page de connexion', 'Facultative. Sans elle, la grande photo sert aussi à la connexion.' ), 'logo' => array( 'Logo', 'Image carrée. Sans logo, une petite maison s\'affiche.' ) ) as $k => $t ) {
		echo '<tr><th><label for="c-' . esc_attr( $k ) . '">' . esc_html( $t[0] ) . '</label></th><td><input type="file" id="c-' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '" accept="image/jpeg,image/png,image/webp"><p class="description">' . ( get_theme_mod( $k ) ? 'Image déjà en place. Choisissez un fichier pour la remplacer. ' : '' ) . esc_html( $t[1] ) . '</p></td></tr>';
	}
	echo '</table>';
	echo '<h2>3. Mentions légales</h2><p>Un champ vide reste marqué « à compléter » dans les pages légales.</p><table class="form-table">';
	$ligne( 'editeur', 'Éditeur du site', 'Le nom de l\'association. Un conseil syndical n\'a pas de personnalité juridique : indiquez le syndicat des copropriétaires, ou la personne qui publie le site.' );
	$ligne( 'adresse', 'Adresse de l\'éditeur' );
	$ligne( 'telephone', 'Téléphone' );
	$ligne( 'responsable', 'Directeur de la publication', 'Le président de l\'association, par exemple.' );
	$ligne( 'hebergeur', 'Hébergeur', 'Nom, adresse et téléphone de l\'hébergeur.' );
	echo '</table><h2>4. Les menus</h2><p>Cochez ce que le menu doit proposer. Une rubrique apparaît avec son premier article, et la page Contact est toujours là. Au-delà d\'une ligne, le menu range la suite sous « Plus ».</p>';
	echo '<h3>Les rubriques, où vous publiez vos articles et documents</h3><fieldset style="columns:420px 2;max-width:1000px">';
	foreach ( copro_rubriques() as $s => $c ) {
		echo '<label style="display:block;padding:3px 0;break-inside:avoid"><input type="checkbox" name="rubriques[]" value="' . esc_attr( $s ) . '" ' . checked( $fait ? copro_rubrique_presente( $s ) : $c[3], true, false ) . '> <strong>' . esc_html( $c[0] ) . '</strong> : ' . esc_html( $c[1] ) . '</label>';
	}
	echo '</fieldset><h3>Les pages de service</h3><fieldset>';
	foreach ( copro_services() as $s => $c ) {
		echo '<label style="display:block;margin:6px 0"><input type="checkbox" name="' . esc_attr( $s ) . '" value="1" ' . checked( (bool) $r[ $s ], true, false ) . '> <strong>' . esc_html( $c[0] ) . '</strong>' . esc_html( substr( $c[3], strlen( $c[0] ) ) ) . '</label>';
	}
	echo '</fieldset><h2>5. L\'accès et les options</h2>';
	foreach ( array(
		array( 'prive', 'Réserver le site et ses documents aux copropriétaires', $r['prive'] ),
		array( 'accueil_public', 'Montrer la page d\'accueil aux visiteurs, sans menu ni article. Décoché : ils arrivent sur la page de connexion.', $r['accueil_public'] ),
		array( 'images_directes', 'Laisser le serveur envoyer lui-même les photos des articles : plus rapide sur un petit hébergement, mais une photo s\'ouvre alors sans connexion si on connaît son adresse. Les PDF restent protégés.', $r['images_directes'] ),
		array( 'cache_moteurs', 'Demander aux moteurs de recherche de ne pas afficher le site', $fait ? ! get_option( 'blog_public' ) : true ),
		array( 'avis', 'Prévenir les copropriétaires par e-mail à chaque nouvel article ou sondage', $r['avis'] ),
		array( 'extensions', 'Installer les extensions conseillées (sauvegardes, envoi des e-mails, double authentification)', ! $fait ),
		array( 'exemples', copro_a_des_exemples() ? 'Remplacer le contenu d\'exemple par celui de cette version (articles, dates, sondage, contrats, décisions), même modifié' : 'Ajouter un contenu d\'exemple : articles, dates, sondage, contrats, décisions (à retirer ensuite en un clic)', ! $fait ),
		array( 'visuels', $fait ? 'Mettre les photos et le logo d\'exemple à la place des vôtres, qui reviendront quand vous retirerez les exemples' : 'Mettre des photos et un logo d\'exemple, en attendant les vôtres', ! $fait ),
		array( 'demo', 'Montrer des coordonnées d\'exemple, pour une démonstration : lieu, adresse, téléphone et e-mail fictifs. Les vôtres restent enregistrées et reçoivent les messages.', $r['demo'] ),
	) as $c ) {
		echo '<label style="display:block;margin:6px 0"><input type="checkbox" name="' . esc_attr( $c[0] ) . '" value="1" ' . checked( (bool) $c[2], true, false ) . '> ' . esc_html( $c[1] ) . '</label>';
	}
	submit_button( $fait ? 'Mettre le site à jour' : 'Installer le site' );
	echo '</form>';

	echo '<h2>6. Extensions conseillées</h2><p>Elles viennent de WordPress.org, dans leur dernière version. Chacune se règle ensuite dans son propre écran.</p><table class="widefat striped" style="max-width:900px"><tbody>';
	foreach ( copro_extensions() as $s => $e ) {
		$etat = is_plugin_active( $e[2] ) ? '<strong>Activée</strong>' : ( current_user_can( 'install_plugins' ) ? copro_bouton( 'copro_extension', file_exists( WP_PLUGIN_DIR . '/' . $e[2] ) ? 'Activer' : 'Installer et activer', array( 'extension' => $s ) ) : 'À installer par l\'administrateur' );
		echo '<tr><td><strong>' . esc_html( $e[0] ) . '</strong><br>' . esc_html( $e[1] ) . '</td><td style="vertical-align:middle">' . $etat . '</td></tr>'; // phpcs:ignore -- échappé dans copro_bouton().
	}
	echo '</tbody></table></div>';
}

add_action( 'admin_post_copro_installer', function () {
	check_admin_referer( 'copro_installer' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Action réservée à l\'administrateur.' );
	}
	$p = wp_unslash( $_POST );
	$t = function ( $k ) use ( $p ) {
		return sanitize_text_field( is_string( $p[ $k ] ?? '' ) ? $p[ $k ] ?? '' : '' );
	};
	$mail = sanitize_email( $t( 'mail' ) );
	if ( ! $t( 'nom' ) || ! is_email( $mail ) ) {
		copro_retour( 'copro-assistant', 'Indiquez le nom de la résidence et un e-mail valable.', true );
	}
	$notes = copro_installer( array(
		'nom'           => $t( 'nom' ),
		'identite'      => function_exists( 'calme_identites' ) && isset( calme_identites()[ $t( 'identite' ) ] ) ? $t( 'identite' ) : ( 'azur' === $t( 'identite' ) ? 'azur' : 'foret' ),
		'rubriques'     => array_intersect( array_keys( copro_rubriques() ), (array) ( $p['rubriques'] ?? array() ) ),
		'cache_moteurs' => ! empty( $p['cache_moteurs'] ),
		'exemples'      => ! empty( $p['exemples'] ),
		'visuels'       => ! empty( $p['visuels'] ),
		'extensions'    => ! empty( $p['extensions'] ),
		'reglages'      => array(
			'type'        => 'conseil' === $t( 'type' ) ? 'conseil' : 'association',
			'lieu'        => $t( 'lieu' ),
			'editeur'     => $t( 'editeur' ),
			'adresse'     => $t( 'adresse' ),
			'telephone'   => $t( 'telephone' ),
			'responsable' => $t( 'responsable' ),
			'mail'        => $mail,
			'hebergeur'   => $t( 'hebergeur' ),
			'prive'       => empty( $p['prive'] ) ? 0 : 1,
			'accueil_public'  => empty( $p['accueil_public'] ) ? 0 : 1,
			'images_directes' => empty( $p['images_directes'] ) ? 0 : 1,
			'avis'        => empty( $p['avis'] ) ? 0 : 1,
			'demo'        => empty( $p['demo'] ) ? 0 : 1,
		) + array_map( function ( $s ) use ( $p ) {
			return empty( $p[ $s ] ) ? 0 : 1;
		}, array_combine( array_keys( copro_services() ), array_keys( copro_services() ) ) ),
	) );
	$notes = array_merge( $notes, copro_recevoir_images() );
	copro_retour( 'copro-etat', $notes ? implode( ' ', $notes ) : 'Le site est installé. Voici ce qu\'il reste à vérifier.', (bool) $notes );
} );

/** Fait toute l'installation. Renvoie les problèmes rencontrés. « existant » : site déjà en service, dont le nom, l'identité et les textes sont gardés. */
function copro_installer( $c ) {
	$notes = array();
	$garde = ! empty( $c['existant'] );
	update_option( 'copro_reglages', $c['reglages'] );
	copro_creer_roles();

	// Réglages de WordPress.
	if ( ! $garde ) {
		update_option( 'blogname', $c['nom'] );
		update_option( 'blogdescription', copro_coordonnee( 'lieu' ) );
	}
	update_option( 'blog_public', $c['cache_moteurs'] ? 0 : 1 );
	update_option( 'users_can_register', 0 );
	update_option( 'default_role', 'copro_attente' ); // Un compte créé par un autre moyen n'ouvre rien sans validation.
	update_option( 'comment_registration', 1 );
	update_option( 'default_ping_status', 'closed' );
	update_option( 'default_pingback_flag', 0 );
	update_option( 'show_avatars', 0 ); // Gravatar enverrait une empreinte des e-mails à un tiers.
	if ( ! get_option( 'timezone_string' ) && ! (float) get_option( 'gmt_offset' ) ) {
		update_option( 'timezone_string', 'Europe/Paris' );
	}
	if ( 0 !== strpos( get_locale(), 'fr' ) ) {
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';
		if ( wp_can_install_language_pack() && wp_download_language_pack( 'fr_FR' ) ) {
			update_option( 'WPLANG', 'fr_FR' );
		} else {
			$notes[] = 'Le français n\'a pas pu être installé : choisissez-le dans Réglages > Général.';
		}
	}
	update_option( 'date_format', 'j F Y' );
	update_option( 'time_format', 'H:i' );
	if ( ! get_option( 'permalink_structure' ) ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
	}

	// Thème.
	if ( ! function_exists( 'calme' ) ) {
		if ( ! wp_get_theme( COPRO_THEME )->exists() && ! copro_installer_theme() ) {
			$notes[] = 'Le thème n\'a pas pu être installé : ajoutez-le dans Apparence > Thèmes.';
		}
		if ( wp_get_theme( COPRO_THEME )->exists() ) {
			switch_theme( COPRO_THEME );
		}
	}
	if ( ! $garde ) {
		set_theme_mod( 'identite', $c['identite'] );
		set_theme_mod( 'mail', copro_coordonnee( 'mail' ) );
	}
	// Un thème enfant donne ses propres phrases.
	$phrases = in_array( function_exists( 'calme_identite' ) ? calme_identite() : 'foret', array( 'foret', 'azur' ), true );
	set_theme_mod( 'menu_public', $c['reglages']['prive'] ? '0' : '1' );
	if ( $phrases && ! get_theme_mod( 'phrase' ) ) {
		set_theme_mod( 'phrase', 'conseil' === $c['reglages']['type'] ? 'Le site du conseil syndical : comptes rendus, règlements et nouvelles de la résidence.' : 'Le site de l\'association des propriétaires : comptes rendus, règlements et nouvelles de la résidence.' );
	}
	if ( $phrases && ! get_theme_mod( 'bienvenue' ) ) {
		set_theme_mod( 'bienvenue', 'Le site réservé aux copropriétaires.' );
	}

	// Contenus livrés avec WordPress, s'ils n'ont pas été modifiés.
	foreach ( $garde ? array() : array( array( 'hello-world', 'post' ), array( 'bonjour-tout-le-monde', 'post' ), array( 'sample-page', 'page' ), array( 'page-d-exemple', 'page' ), array( 'privacy-policy', 'page' ), array( 'politique-de-confidentialite', 'page' ) ) as $x ) {
		$q = get_page_by_path( $x[0], OBJECT, $x[1] );
		if ( $q && $q->ID < 4 && $q->post_date === $q->post_modified ) {
			wp_trash_post( $q->ID );
		}
	}

	// Page d'un service coupé : gardée en brouillon, elle revient quand on le réactive.
	foreach ( copro_services() as $slug => $x ) {
		$page = get_page_by_path( $slug );
		if ( $page && ! $c['reglages'][ $slug ] && in_array( $page->post_status, array( 'publish', 'private' ), true ) && has_shortcode( $page->post_content, 'copro_' . $slug ) ) {
			wp_update_post( array( 'ID' => $page->ID, 'post_status' => 'draft' ) );
			update_post_meta( $page->ID, '_copro_coupe', 1 );
			foreach ( wp_get_associated_nav_menu_items( $page->ID, 'post_type', 'page' ) as $entree ) {
				wp_delete_post( $entree, true );
			}
		} elseif ( $page && $c['reglages'][ $slug ] && 'draft' === $page->post_status && get_post_meta( $page->ID, '_copro_coupe', true ) ) {
			delete_post_meta( $page->ID, '_copro_coupe' );
			wp_update_post( array( 'ID' => $page->ID, 'post_status' => 'publish' ) ); // Une page du conseil redevient réservée : la marque _copro_conseil est restée.
		}
	}

	// Pages.
	$pages = array();
	foreach ( copro_pages() as $slug => list( $titre, $contenu, $public ) ) {
		$page = get_page_by_path( $slug );
		$d    = array( 'post_title' => $titre, 'post_content' => $contenu, 'post_name' => $slug, 'post_type' => 'page', 'post_status' => 'publish', 'comment_status' => 'closed' );
		$neuf = ! $page;
		if ( in_array( $slug, COPRO_SERVICES_CONSEIL, true ) ) {
			$d['post_status'] = 'private';
		}
		if ( $page && ! in_array( $page->post_status, array( 'publish', $d['post_status'] ), true ) ) {
			$notes[] = "La page « {$page->post_title} » existe déjà mais n'est pas publiée : publiez-la ou supprimez-la, puis relancez l'assistant.";
		}
		if ( $neuf ) {
			$id = wp_insert_post( wp_slash( $d ) );
		} else {
			$id = $page->ID;
			// Texte créé par l'assistant et jamais retouché : il suit les réglages.
			if ( get_post_meta( $id, '_copro_texte', true ) === md5( $page->post_content ) ) {
				wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $contenu ) ) );
				$neuf = true;
			}
		}
		if ( ! $id ) {
			$notes[] = "La page « $titre » n'a pas pu être créée.";
			continue;
		}
		if ( $neuf ) {
			update_post_meta( $id, '_copro_texte', md5( get_post( $id )->post_content ) );
		}
		if ( $public && ( $neuf || in_array( $slug, array( 'connexion', 'inscription', 'mentions-legales', 'politique-de-confidentialite' ), true ) ) ) {
			update_post_meta( $id, '_copro_public', '1' );
		}
		$pages[ $slug ] = $id;
	}
	update_option( 'wp_page_for_privacy_policy', $pages['politique-de-confidentialite'] ?? 0 );

	// Rubriques.
	foreach ( $c['rubriques'] as $s ) {
		if ( ! copro_rubrique_presente( $s ) ) {
			wp_insert_term( copro_rubriques()[ $s ][0], 'category', array( 'slug' => $s ) );
		}
	}
	copro_creer_menu( $c['rubriques'], $pages );
	if ( $c['exemples'] ) {
		copro_creer_exemples();
	}
	if ( ! empty( $c['visuels'] ) ) {
		copro_poser_visuels( $c['identite'] );
	}
	if ( ! copro_proteger_dossier() ) {
		$notes[] = 'Le dossier des fichiers n\'a pas pu être protégé : vérifiez ses droits d\'écriture.';
	}
	if ( ! empty( $c['extensions'] ) && current_user_can( 'install_plugins' ) && current_user_can( 'activate_plugins' ) ) {
		foreach ( copro_extensions() as $s => $e ) {
			$ok = copro_installer_extension( $s );
			if ( true !== $ok ) {
				$notes[] = $ok;
			}
		}
	}
	flush_rewrite_rules();
	add_option( 'copro_installe', time() );
	return $notes;
}

/** Photo et logo envoyés avec le formulaire. Renvoie les problèmes rencontrés. */
function copro_recevoir_images() {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$notes = array();
	$types = array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
	foreach ( array( 'photo' => 'La photo', 'photo_connexion' => 'La photo de connexion', 'logo' => 'Le logo' ) as $k => $nom ) {
		if ( UPLOAD_ERR_NO_FILE === ( $_FILES[ $k ]['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			continue;
		}
		$id = media_handle_upload( $k, 0, array(), array( 'test_form' => false, 'mimes' => $types ) );
		if ( is_wp_error( $id ) ) {
			$notes[] = $nom . ' n\'a pas pu être ajouté' . ( 'logo' === $k ? '' : 'e' ) . ' : ' . $id->get_error_message();
			continue;
		}
		$ancienne = get_theme_mod( $k );
		$url      = wp_get_attachment_url( $id ); // Entière (2560 pixels au plus) : le thème sert une taille plus légère aux petits écrans.
		set_theme_mod( $k, $url );
		if ( 'photo' === $k && ( ! get_theme_mod( 'photo_connexion' ) || get_theme_mod( 'photo_connexion' ) === $ancienne || copro_est_visuel_exemple( get_theme_mod( 'photo_connexion' ) ) ) ) {
			set_theme_mod( 'photo_connexion', $url );
		}
	}
	return $notes;
}

/** Menu principal : seulement les entrées qui manquent. */
function copro_creer_menu( $rubriques, $pages ) {
	$lieux = (array) get_nav_menu_locations();
	$menu  = wp_get_nav_menu_object( $lieux['principal'] ?? 0 );
	$menu  = $menu ? $menu : wp_get_nav_menu_object( 'Menu principal' );
	$id    = $menu ? $menu->term_id : wp_create_nav_menu( 'Menu principal' );
	if ( is_wp_error( $id ) ) {
		return;
	}
	$deja = array_map( function ( $e ) {
		return $e->type . '-' . $e->object_id;
	}, (array) wp_get_nav_menu_items( $id ) );
	// Une entrée écrite à la main comme lien personnalisé compte aussi : on compare l'adresse, sans http ou https ni barre finale.
	$adresse = function ( $url ) {
		$hote = wp_parse_url( (string) $url, PHP_URL_HOST );
		return $hote && $hote !== wp_parse_url( home_url(), PHP_URL_HOST ) ? '' : trim( (string) wp_parse_url( (string) $url, PHP_URL_PATH ), '/' );
	};
	$liens   = array();
	foreach ( (array) wp_get_nav_menu_items( $id ) as $e ) {
		if ( 'custom' === $e->type ) {
			$liens[] = $adresse( $e->url );
		}
	}
	$liens   = array_filter( $liens );
	$ajouter = function ( $type, $objet, $oid, $titre, $desc, $mot ) use ( $id, $deja, $adresse, $liens ) {
		$lien = 'taxonomy' === $type ? get_term_link( (int) $oid, $objet ) : get_permalink( $oid );
		if ( ! in_array( $type . '-' . $oid, $deja, true ) && ! ( is_string( $lien ) && in_array( $adresse( $lien ), $liens, true ) ) ) {
			wp_update_nav_menu_item( $id, 0, array( 'menu-item-type' => $type, 'menu-item-object' => $objet, 'menu-item-object-id' => $oid, 'menu-item-title' => $titre, 'menu-item-description' => $desc, 'menu-item-attr-title' => $mot, 'menu-item-status' => 'publish' ) );
		}
	};
	foreach ( $rubriques as $s ) {
		$cat = get_category_by_slug( $s );
		$r   = copro_rubriques()[ $s ];
		if ( $cat ) {
			$ajouter( 'taxonomy', 'category', $cat->term_id, $r[0], $r[1], $r[2] );
		}
	}
	foreach ( copro_services() as $s => $c ) {
		if ( ! empty( $pages[ $s ] ) && in_array( get_post_status( $pages[ $s ] ), array( 'publish', 'private' ), true ) ) {
			$ajouter( 'post_type', 'page', $pages[ $s ], $c[0], $c[1], $c[2] );
		}
	}
	if ( ! empty( $pages['contact'] ) ) {
		$ajouter( 'post_type', 'page', $pages['contact'], 'Contact', '', '' );
	}
	$lieux['principal'] = $id;
	set_theme_mod( 'nav_menu_locations', $lieux );
}

function copro_installer_theme() {
	$zip = COPRO_DIR . 'theme/' . COPRO_THEME . '.zip';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( ! file_exists( $zip ) || ! WP_Filesystem() ) {
		return false;
	}
	$ok = unzip_file( $zip, get_theme_root() );
	wp_clean_themes_cache();
	return true === $ok;
}

add_action( 'admin_post_copro_extension', function () {
	check_admin_referer( 'copro_extension' );
	$s = sanitize_key( $_POST['extension'] ?? '' );
	$e = copro_extensions()[ $s ] ?? null;
	if ( ! $e || ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) ) {
		wp_die( 'Action réservée à l\'administrateur.' );
	}
	$ok = copro_installer_extension( $s );
	copro_retour( 'copro-assistant', true === $ok ? $e[0] . ' est activée.' : $ok, true !== $ok );
} );

/** Installe et active une extension conseillée. Renvoie true, ou une phrase qui explique le problème. */
function copro_installer_extension( $s ) {
	$e = copro_extensions()[ $s ];
	if ( is_plugin_active( $e[2] ) ) {
		copro_maj_auto_conseillees();
		return true;
	}
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 );
	}
	if ( ! file_exists( WP_PLUGIN_DIR . '/' . $e[2] ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$api = plugins_api( 'plugin_information', array( 'slug' => $s, 'fields' => array( 'sections' => false ) ) );
		$ok  = is_wp_error( $api ) ? $api : ( new Plugin_Upgrader( new Automatic_Upgrader_Skin() ) )->install( $api->download_link );
		if ( true !== $ok ) {
			return $e[0] . ' n\'a pas pu être installée. Ajoutez-la depuis Extensions > Ajouter.';
		}
	}
	if ( is_wp_error( activate_plugin( $e[2], '', false, true ) ) ) {
		return $e[0] . ' est installée mais n\'a pas pu être activée.';
	}
	if ( 'updraftplus' === $s && false === get_option( 'updraft_interval' ) ) {
		// Sauvegarde hebdomadaire dès l'installation, quatre copies gardées. La copie à l'extérieur demande le compte du client.
		foreach ( array( 'updraft_interval' => 'updraft_backup', 'updraft_interval_database' => 'updraft_backup_database' ) as $option => $tache ) {
			update_option( $option, 'weekly' );
			if ( ! wp_next_scheduled( $tache ) ) {
				wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', $tache );
			}
		}
		update_option( 'updraft_retain', 4 );
		update_option( 'updraft_retain_db', 4 );
	}
	copro_maj_auto_conseillees();
	return true;
}

add_action( 'admin_notices', function () {
	if ( copro_a_reprendre() ) {
		if ( current_user_can( 'manage_options' ) && 'copro-reprise' !== ( $_GET['page'] ?? '' ) ) {
			echo '<div class="notice notice-info"><p><strong>' . esc_html( COPRO_PRODUIT ) . ' : l\'extension est prête et n\'a encore rien changé.</strong> Ce site utilise Ultimate Member. <a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=copro-reprise' ) ) . '">Reprendre ses comptes</a></p></div>';
		}
		return;
	}
	if ( ! get_option( 'copro_installe' ) && current_user_can( 'manage_options' ) && 'copro-assistant' !== ( $_GET['page'] ?? '' ) ) {
		echo '<div class="notice notice-info"><p><strong>' . esc_html( COPRO_PRODUIT ) . ' : l\'extension est prête.</strong> <a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=copro-assistant' ) ) . '">Installer le site de la résidence</a></p></div>';
	}
} );
