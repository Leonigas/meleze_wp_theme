<?php
/**
 * Reprise d'un site existant dont les comptes sont tenus par Ultimate Member, et les e-mails d'articles par MailPoet.
 * Chaque personne garde son identifiant, son mot de passe et son choix de recevoir ou non les e-mails. L'état d'avant est noté, pour pouvoir revenir en arrière.
 */
defined( 'ABSPATH' ) || exit;

const COPRO_REPRISE_UM = 'ultimate-member/ultimate-member.php';
/** Champs d'inscription où un site a pu ranger l'appartement. */
const COPRO_REPRISE_APPARTEMENT = array( 'numero_lot', 'numero_appartement', 'appartement', 'lot' );
/** Réglages de WordPress que la reprise change. */
const COPRO_REPRISE_OPTIONS = array( 'copro_reglages', 'default_role', 'users_can_register', 'comment_registration', 'show_avatars', 'default_ping_status', 'default_pingback_flag', 'date_format', 'time_format', 'wp_page_for_privacy_policy', 'blogdescription' );

function copro_reprise_possible() {
	return copro_a_reprendre();
}

/** Table de MailPoet, ou vide si l'extension n'est pas active. */
function copro_reprise_table( $nom ) {
	global $wpdb;
	return is_plugin_active( 'mailpoet/mailpoet.php' ) ? $wpdb->prefix . 'mailpoet_' . $nom : '';
}

/** Envois automatiques d'articles tenus par MailPoet, à suspendre pour ne pas écrire deux fois. */
function copro_reprise_envois() {
	global $wpdb;
	$t = copro_reprise_table( 'newsletters' );
	return $t ? array_map( 'intval', $wpdb->get_col( "SELECT id FROM $t WHERE type = 'notification' AND status = 'active' AND deleted_at IS NULL" ) ) : array(); // phpcs:ignore
}

/** Ce que deviendra chaque compte simple : membre, attente, ou ferme (désactivé ou refusé). */
function copro_reprise_comptes() {
	$l = array( 'membre' => array(), 'attente' => array(), 'ferme' => array() );
	foreach ( get_users( array( 'role' => 'subscriber' ) ) as $u ) {
		if ( 1 !== count( $u->roles ) ) {
			continue;
		}
		$e = (string) get_user_meta( $u->ID, 'account_status', true );
		$l[ '' === $e || 'approved' === $e ? 'membre' : ( 0 === strpos( $e, 'awaiting' ) ? 'attente' : 'ferme' ) ][] = $u->ID;
	}
	return $l;
}

/** Statut MailPoet de chaque compte : numéro du compte => subscribed, unsubscribed, bounced... */
function copro_reprise_abonnes() {
	global $wpdb;
	$t = copro_reprise_table( 'subscribers' );
	return $t ? array_column( $wpdb->get_results( "SELECT wp_user_id, status FROM $t WHERE wp_user_id > 0 AND deleted_at IS NULL", ARRAY_A ), 'status', 'wp_user_id' ) : array(); // phpcs:ignore
}

/** Photo de profil d'Ultimate Member, refaite au format du site. */
function copro_reprise_photo( $id ) {
	$nom = basename( (string) get_user_meta( $id, 'profile_photo', true ) );
	$f   = $nom ? wp_upload_dir( null, false )['basedir'] . '/ultimatemember/' . (int) $id . '/' . $nom : '';
	if ( ! $f || ! is_file( $f ) || get_user_meta( $id, COPRO_PROFIL, true ) ) {
		return false;
	}
	$n = COPRO_DOSSIER_PROFILS . '/' . (int) $id . '-' . strtolower( wp_generate_password( 16, false ) ) . '.jpg';
	if ( copro_image_refaite( $f, $n, 400, true ) ) {
		return false;
	}
	update_user_meta( $id, COPRO_PROFIL, $n );
	return true;
}

/** Fait la reprise. Renvoie un résumé et les problèmes : array( 'fait' => array(), 'notes' => array() ). */
function copro_reprendre() {
	global $wpdb;
	if ( ! copro_reprise_possible() ) {
		return array( 'fait' => array(), 'notes' => array( 'Il n\'y a rien à reprendre.' ) );
	}
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 );
	}
	add_filter( 'pre_wp_mail', '__return_true', 99 ); // Aucun e-mail ne part pendant la reprise.
	copro_creer_roles();
	$um      = (array) get_option( 'um_options', array() );
	$comptes = copro_reprise_comptes();
	$envois  = copro_reprise_envois();
	$abonnes = copro_reprise_abonnes();
	$regles  = wp_upload_dir( null, false )['basedir'] . '/.htaccess';
	$avant   = array(
		'date'    => time(),
		'options' => array(),
		'mods'    => (array) get_option( 'theme_mods_' . get_stylesheet(), array() ),
		'comptes' => array_merge( ...array_values( $comptes ) ),
		'pages'   => array(),
		'menu'    => array(),
		'envois'  => $envois,
		'regles'  => file_exists( $regles ) ? file_get_contents( $regles ) : null,
	);
	foreach ( COPRO_REPRISE_OPTIONS as $o ) {
		$avant['options'][ $o ] = get_option( $o );
	}
	foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'private', 'draft', 'pending', 'future' ), 'numberposts' => -1 ) ) as $p ) {
		$avant['pages'][ $p->ID ] = array( $p->post_status, $p->post_content );
	}
	$menu = get_nav_menu_locations()['principal'] ?? 0;
	if ( $menu ) {
		$avant['menu'] = array( $menu, wp_list_pluck( (array) wp_get_nav_menu_items( $menu, array( 'post_status' => 'any' ) ), 'ID' ) );
	}
	if ( ! add_option( 'copro_reprise', $avant, '', false ) ) {
		return array( 'fait' => array(), 'notes' => array( 'L\'état d\'avant n\'a pas pu être enregistré. Rien n\'a été changé.' ) );
	}

	// Comptes. Le mot de passe et la connexion en cours ne changent pas.
	$photos = 0;
	foreach ( $comptes as $etat => $ids ) {
		foreach ( $ids as $id ) {
			get_userdata( $id )->set_role( 'ferme' === $etat ? '' : 'copro_' . $etat );
			if ( 'attente' === $etat ) {
				update_user_meta( $id, 'copro_attente_depuis', time() );
			}
			$c = strtotime( (string) get_user_meta( $id, '_um_last_login', true ) . ' UTC' );
			if ( $c && ! get_user_meta( $id, 'copro_derniere_connexion', true ) ) {
				update_user_meta( $id, 'copro_derniere_connexion', $c );
			}
			foreach ( COPRO_REPRISE_APPARTEMENT as $cle ) {
				$v = get_user_meta( $id, $cle, true );
				if ( is_string( $v ) && '' !== trim( $v ) && '' === copro_appartement_de( $id ) ) {
					$bon = copro_appartement( $v );
					update_user_meta( $id, COPRO_APPARTEMENT, $bon ? $bon : sanitize_text_field( $v ) );
				}
			}
			$photos += copro_reprise_photo( $id ) ? 1 : 0;
		}
	}
	// E-mails : seules les personnes que MailPoet prévenait continuent de l'être. Une demande en attente choisira ensuite.
	$sans = 0;
	if ( $envois ) {
		foreach ( get_users( array( 'fields' => 'ID' ) ) as $id ) {
			$s = $abonnes[ $id ] ?? 'absent';
			if ( in_array( (int) $id, $comptes['attente'], true ) ? 'unsubscribed' === $s : 'subscribed' !== $s ) {
				update_user_meta( $id, 'copro_sans_avis', '1' );
				$sans++;
			}
		}
		$t = copro_reprise_table( 'newsletters' );
		$wpdb->query( "UPDATE $t SET status = 'draft' WHERE id IN (" . implode( ',', $envois ) . ')' ); // phpcs:ignore -- entiers.
	}

	// Pages de compte. Celles du profil, de la déconnexion et du mot de passe oublié n'ont plus d'usage : WordPress s'en charge.
	$standard = copro_pages();
	foreach ( array( 'core_login' => 'connexion', 'core_register' => 'inscription', 'core_account' => 'mon-compte', 'core_user' => '', 'core_members' => '', 'core_logout' => '', 'core_password-reset' => '' ) as $cle => $slug ) {
		$p = get_post( (int) ( $um[ $cle ] ?? 0 ) );
		if ( ! $p || 'page' !== $p->post_type || 'publish' !== $p->post_status ) {
			continue;
		}
		if ( $slug && $slug === $p->post_name ) {
			wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_content' => $standard[ $slug ][1] ) ) );
			update_post_meta( $p->ID, '_copro_texte', md5( get_post( $p->ID )->post_content ) );
		} else {
			wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'draft' ) );
		}
	}
	$contact = get_page_by_path( 'contact' );
	if ( $contact && false === strpos( $contact->post_content, '[' ) ) {
		wp_update_post( wp_slash( array( 'ID' => $contact->ID, 'post_content' => $contact->post_content . "\n\n" . $standard['contact'][1] ) ) );
	}
	// Pages qui s'ouvraient sans connexion.
	foreach ( (array) ( $um['access_exclude_uris'] ?? array() ) as $url ) {
		$p = get_page_by_path( trim( (string) preg_replace( '#^/?index\.php/#', '', (string) wp_parse_url( $url, PHP_URL_PATH ) ), '/' ) );
		if ( $p && 'publish' === $p->post_status ) {
			update_post_meta( $p->ID, '_copro_public', '1' );
		}
	}

	deactivate_plugins( COPRO_REPRISE_UM );
	$prive = 2 === (int) ( $um['accessible'] ?? 0 );
	$notes = copro_installer( array(
		'existant'      => true,
		'nom'           => get_bloginfo( 'name' ),
		'identite'      => '',
		'rubriques'     => array(),
		'cache_moteurs' => ! get_option( 'blog_public' ),
		'exemples'      => false,
		'extensions'    => false,
		'reglages'      => array(
			'mail'            => is_email( $um['admin_email'] ?? '' ) ? $um['admin_email'] : get_option( 'admin_email' ),
			'prive'           => $prive ? 1 : 0,
			'accueil_public'  => $prive && empty( $um['home_page_accessible'] ) ? 0 : 1,
			'images_directes' => 1,
			'avis'            => $envois || ! copro_reprise_table( 'newsletters' ) ? 1 : 0,
		) + (array) get_option( 'copro_reglages', array() ) + copro_reglages_defaut(),
	) );
	remove_filter( 'pre_wp_mail', '__return_true', 99 );
	$apres = array_diff( get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'private' ), 'numberposts' => -1, 'fields' => 'ids' ) ), array_keys( $avant['pages'] ) );
	$avant['creees'] = array_values( $apres );
	update_option( 'copro_reprise', $avant, false );
	return array(
		'fait'  => array(
			'membres'         => count( $comptes['membre'] ),
			'attente'         => count( $comptes['attente'] ),
			'fermes'          => count( $comptes['ferme'] ),
			'photos'          => $photos,
			'sans_avis'       => $sans,
			'pages_creees'    => count( $apres ),
			'destinataires'   => count( copro_avis_destinataires() ),
		),
		'notes' => $notes,
	);
}

/** Remet Ultimate Member et MailPoet comme avant. Les articles, dates et comptes ajoutés depuis restent. */
function copro_reprise_annuler() {
	global $wpdb;
	$a = get_option( 'copro_reprise' );
	if ( ! is_array( $a ) ) {
		return 'Il n\'y a pas de reprise à annuler.';
	}
	if ( ! file_exists( WP_PLUGIN_DIR . '/' . COPRO_REPRISE_UM ) ) {
		return 'Ultimate Member n\'est plus installé. Réinstallez-le, puis recommencez.';
	}
	add_filter( 'pre_wp_mail', '__return_true', 99 );
	foreach ( get_users( array( 'role__in' => array( 'copro_membre', 'copro_conseil', 'copro_attente' ) ) ) as $u ) {
		// Compte créé ou validé depuis : Ultimate Member doit connaître son état.
		$etat = in_array( 'copro_attente', $u->roles, true ) ? 'awaiting_admin_review' : 'approved';
		if ( ! in_array( $u->ID, $a['comptes'], true ) || 'approved' === $etat ) {
			update_user_meta( $u->ID, 'account_status', $etat );
		}
		$u->set_role( 'subscriber' );
	}
	foreach ( $a['comptes'] as $id ) {
		$u = get_userdata( $id );
		if ( $u && ! $u->roles ) {
			$u->set_role( 'subscriber' );
		}
	}
	foreach ( $a['pages'] as $id => list( $statut, $contenu ) ) {
		$p = get_post( $id );
		if ( $p && ( $p->post_status !== $statut || $p->post_content !== $contenu ) ) {
			wp_update_post( wp_slash( array( 'ID' => $id, 'post_status' => $statut, 'post_content' => $contenu ) ) );
		}
	}
	foreach ( (array) ( $a['creees'] ?? array() ) as $id ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
	}
	if ( $a['menu'] ) {
		foreach ( (array) wp_get_nav_menu_items( $a['menu'][0], array( 'post_status' => 'any' ) ) as $e ) {
			if ( ! in_array( $e->ID, $a['menu'][1], true ) && in_array( (int) $e->object_id, (array) ( $a['creees'] ?? array() ), true ) ) {
				wp_delete_post( $e->ID, true );
			}
		}
	}
	foreach ( $a['options'] as $o => $v ) {
		false === $v ? delete_option( $o ) : update_option( $o, $v );
	}
	update_option( 'theme_mods_' . get_stylesheet(), $a['mods'] );
	$t = copro_reprise_table( 'newsletters' );
	if ( $t && $a['envois'] ) {
		$wpdb->query( "UPDATE $t SET status = 'active' WHERE id IN (" . implode( ',', array_map( 'intval', $a['envois'] ) ) . ')' ); // phpcs:ignore -- entiers.
	}
	$regles = wp_upload_dir( null, false )['basedir'] . '/.htaccess';
	null === $a['regles'] ? wp_delete_file( $regles ) : file_put_contents( $regles, $a['regles'] );
	activate_plugin( COPRO_REPRISE_UM, '', false, true );
	delete_option( 'copro_reprise' );
	delete_option( 'copro_installe' );
	deactivate_plugins( COPRO_MAJ_FICHIER );
	remove_filter( 'pre_wp_mail', '__return_true', 99 );
	return '';
}

/* Administration */
add_action( 'admin_menu', function () {
	if ( copro_reprise_possible() || get_option( 'copro_reprise' ) ) {
		add_submenu_page( 'copro-membres', 'Reprise du site', 'Reprise du site', 'manage_options', 'copro-reprise', 'copro_ecran_reprise' );
	}
}, 30 );

function copro_ecran_reprise() {
	global $wpdb;
	echo '<div class="wrap"><h1>Reprendre un site existant</h1>';
	copro_note();
	$a = get_option( 'copro_reprise' );
	if ( $a ) {
		echo '<p>La reprise a été faite le ' . esc_html( wp_date( 'j F Y à H:i', (int) $a['date'] ) ) . '. Gardez Ultimate Member installé, désactivé, tant que vous voulez pouvoir revenir en arrière.</p><p>Revenir en arrière réactive Ultimate Member et ' . esc_html( COPRO_PRODUIT ) . ' se désactive. Les textes des pages reviennent à leur état d\'avant la reprise.</p>'
			. copro_bouton( 'copro_reprise_annuler', 'Revenir en arrière', array(), 'button', 'Remettre les comptes, les pages et les e-mails comme avant la reprise ?' ) . '</div>'; // phpcs:ignore
		return;
	}
	$c = copro_reprise_comptes();
	$t = copro_reprise_table( 'subscribers' );
	$n = $t && copro_reprise_envois() ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE ( wp_user_id IS NULL OR wp_user_id = 0 ) AND status = 'subscribed' AND deleted_at IS NULL" ) : 0; // phpcs:ignore
	echo '<p style="max-width:760px">Ce site utilise Ultimate Member. ' . esc_html( COPRO_PRODUIT ) . ' peut prendre sa suite : chacun garde son identifiant et son mot de passe. Aucun e-mail ne part pendant l\'opération. Faites d\'abord une sauvegarde complète.</p><ul style="list-style:disc;padding-left:20px">'
		. '<li>Comptes validés, qui gardent leur accès : ' . count( $c['membre'] ) . '.</li><li>Comptes en attente, qui passent dans « Demandes à vérifier » : ' . count( $c['attente'] ) . '.</li><li>Comptes désactivés ou refusés, qui restent sans accès : ' . count( $c['ferme'] ) . '.</li>'
		. '<li>' . ( copro_reprise_envois() ? 'L\'e-mail à chaque article part de ' . esc_html( COPRO_PRODUIT ) . ' et plus de MailPoet. Une personne qui ne le recevait pas ne le recevra pas.' : 'Aucun envoi automatique d\'articles n\'a été trouvé dans MailPoet.' ) . '</li>'
		. ( $n ? '<li><strong>Abonnés MailPoet sans compte sur le site, qui ne recevront plus les nouveaux articles : ' . $n . '.</strong></li>' : '' )
		. '<li>Vos articles, photos, rubriques, textes légaux et couleurs ne changent pas.</li></ul>'
		. copro_bouton( 'copro_reprendre', 'Reprendre ce site', array(), 'button button-primary', 'Reprendre les comptes et les e-mails de ce site ?' ) . '</div>'; // phpcs:ignore
}

foreach ( array( 'copro_reprendre', 'copro_reprise_annuler' ) as $copro_action ) {
	add_action( 'admin_post_' . $copro_action, function () use ( $copro_action ) {
		check_admin_referer( $copro_action );
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'activate_plugins' ) ) {
			wp_die( 'Action réservée à l\'administrateur.' );
		}
		if ( 'copro_reprise_annuler' === $copro_action ) {
			$erreur = copro_reprise_annuler();
			if ( $erreur ) {
				copro_retour( 'copro-reprise', $erreur, true );
			}
			wp_safe_redirect( admin_url( 'plugins.php' ) );
			exit;
		}
		$r = copro_reprendre();
		copro_retour( 'copro-etat', $r['notes'] ? implode( ' ', $r['notes'] ) : 'Le site est repris. Comptes qui gardent leur accès : ' . $r['fait']['membres'] . '. Relisez la politique de confidentialité : elle doit citer les nouveaux services.', (bool) $r['notes'] );
	} );
}
