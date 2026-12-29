<?php
/**
 * Calendrier : des dates saisies par les gestionnaires, affichées sur une page et sur l'accueil.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	if ( ! copro_reglage( 'calendrier' ) ) {
		return;
	}
	register_post_type( 'copro_date', array(
		'labels'       => array( 'name' => 'Calendrier', 'singular_name' => 'Date', 'add_new' => 'Ajouter une date', 'add_new_item' => 'Ajouter une date', 'edit_item' => 'Modifier la date', 'search_items' => 'Chercher', 'not_found' => 'Aucune date.', 'not_found_in_trash' => 'Aucune date.', 'all_items' => 'Calendrier' ),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => 'copro-membres',
		'supports'     => array( 'title' ),
	) );
} );

/** Date du calendrier en français : « samedi 1er août 2026 ». */
function copro_jour( $jour, $annee = true ) {
	$t = ( new DateTimeImmutable( $jour . ' 12:00', wp_timezone() ) )->getTimestamp();
	return wp_date( 'l', $t ) . ' ' . ( '1' === wp_date( 'j', $t ) ? '1er' : wp_date( 'j', $t ) ) . ' ' . wp_date( $annee ? 'F Y' : 'F', $t );
}

/** Dates visibles par la personne connectée, dans l'ordre. $passees : les plus récentes d'abord. */
function copro_dates( $passees = false, $nombre = 100 ) {
	if ( ! copro_reglage( 'calendrier' ) || copro_ferme() ) {
		return array();
	}
	return get_posts( array(
		'post_type'   => 'copro_date',
		'post_status' => copro_statuts(),
		'numberposts' => $nombre,
		'orderby'     => array( 'debut' => $passees ? 'DESC' : 'ASC', 'heure' => 'ASC' ),
		'meta_query'  => array(
			array( 'key' => '_copro_fin', 'value' => wp_date( 'Y-m-d' ), 'compare' => $passees ? '<' : '>=' ),
			'debut' => array( 'key' => '_copro_debut', 'compare' => 'EXISTS' ),
			'heure' => array( 'key' => '_copro_heure', 'compare' => 'EXISTS' ),
		),
	) );
}

/** « 18 h », « 8 h 05 » */
function copro_heure( $heure ) {
	return (int) $heure . ' h' . ( '00' === substr( $heure, 3 ) ? '' : ' ' . substr( $heure, 3 ) );
}

function copro_date_quand( $p, $annee = true ) {
	$debut = get_post_meta( $p->ID, '_copro_debut', true );
	$fin   = get_post_meta( $p->ID, '_copro_fin', true );
	$heure = get_post_meta( $p->ID, '_copro_heure', true );
	$heure = $heure ? ' à ' . copro_heure( $heure ) : '';
	if ( $fin && $fin !== $debut ) {
		return 'Du ' . copro_jour( $debut, $annee && substr( $debut, 0, 4 ) !== substr( $fin, 0, 4 ) ) . $heure . ' au ' . copro_jour( $fin, $annee );
	}
	return ucfirst( copro_jour( $debut, $annee ) ) . $heure;
}

/** $ancres : la grille du mois mène à chaque ligne. */
function copro_liste_dates( $dates, $texte = true, $ancres = false ) {
	$o = '<ul class="copro-liste">';
	foreach ( $dates as $p ) {
		$lieu = get_post_meta( $p->ID, '_copro_lieu', true );
		$plus = get_post_meta( $p->ID, '_copro_texte', true );
		$o   .= '<li' . ( $ancres ? ' id="date-' . $p->ID . '"' : '' ) . '><span class="copro-quand">' . esc_html( copro_date_quand( $p ) ) . '</span><b>' . esc_html( $p->post_title ) . '</b>'
			. ( $lieu ? '<span>' . esc_html( $lieu ) . '</span>' : '' )
			. ( $texte && $plus ? '<div>' . wpautop( make_clickable( esc_html( $plus ) ) ) . '</div>' : '' )
			. ( 'private' === $p->post_status ? '<span class="copro-etat">Conseil seulement</span>' : '' ) . '</li>';
	}
	return $o . '</ul>';
}

/** Dates qui touchent le mois « 2026-08 », même si elles ont commencé avant ou finissent après. */
function copro_dates_du_mois( $mois ) {
	return get_posts( array(
		'post_type'   => 'copro_date',
		'post_status' => copro_statuts(),
		'numberposts' => 200,
		'orderby'     => array( 'debut' => 'ASC', 'heure' => 'ASC' ),
		'meta_query'  => array(
			'debut' => array( 'key' => '_copro_debut', 'value' => $mois . '-31', 'compare' => '<=' ),
			array( 'key' => '_copro_fin', 'value' => $mois . '-01', 'compare' => '>=' ),
			'heure' => array( 'key' => '_copro_heure', 'compare' => 'EXISTS' ),
		),
	) );
}

/**
 * Le mois en grille, du lundi au dimanche. Une date de plusieurs jours forme une barre, coupée à chaque fin de semaine.
 * Chaque date mène à son détail, sous la grille.
 */
function copro_grille( $mois, $dates ) {
	$premier = new DateTimeImmutable( $mois . '-01 12:00', wp_timezone() );
	$nombre  = (int) $premier->format( 't' );
	$vides   = (int) $premier->format( 'N' ) - 1;
	$auj     = wp_date( 'Y-m-d' );
	$o       = '<table class="copro-mois"><caption class="screen-reader-text">' . esc_html( ucfirst( wp_date( 'F Y', $premier->getTimestamp() ) ) ) . '</caption><thead><tr>';
	foreach ( array( 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche' ) as $j ) {
		$o .= '<th scope="col"><abbr title="' . $j . '">' . ucfirst( substr( $j, 0, 3 ) ) . '</abbr></th>';
	}
	$o .= '</tr></thead><tbody>';
	for ( $lundi = 1 - $vides; $lundi <= $nombre; $lundi += 7 ) {
		$de     = max( 1, $lundi );
		$a      = min( $nombre, $lundi + 6 );
		$barres = array(); // Rangée => jour => array( date, longueur ) ; la longueur est nulle après le premier jour.
		$seules = array();
		foreach ( $dates as $p ) {
			$debut = get_post_meta( $p->ID, '_copro_debut', true );
			$fin   = get_post_meta( $p->ID, '_copro_fin', true );
			if ( $fin <= $debut ) {
				$seules[ $debut ][] = $p;
				continue;
			}
			$x = $debut < $mois . '-01' ? 1 : ( $debut > $mois . '-31' ? 99 : (int) substr( $debut, 8 ) );
			$y = $fin > $mois . '-31' ? $nombre : (int) substr( $fin, 8 );
			$x = max( $x, $de );
			$y = min( $y, $a );
			if ( $x > $y ) {
				continue;
			}
			for ( $r = 0; array_intersect_key( $barres[ $r ] ?? array(), array_flip( range( $x, $y ) ) ); $r++ ); // Première rangée libre.
			for ( $n = $x; $n <= $y; $n++ ) {
				$barres[ $r ][ $n ] = array( $p, $n === $x ? $y - $x + 1 : 0 );
			}
		}
		$o .= '<tr>';
		for ( $n = $lundi; $n < $lundi + 7; $n++ ) {
			if ( $n < 1 || $n > $nombre ) {
				$o .= '<td class="hors"></td>';
				continue;
			}
			$jour    = sprintf( '%s-%02d', $mois, $n );
			$entrees = '';
			$vide    = '';
			foreach ( $barres as $r ) {
				if ( ! isset( $r[ $n ] ) ) {
					$vide .= '<li class="vide" aria-hidden="true"></li>';
					continue;
				}
				list( $p, $long ) = $r[ $n ];
				$entrees .= $vide . '<li class="barre' . ( $long ? '' : ' suite' ) . '"' . ( $long ? ' style="--jours:' . $long . '"' : '' ) . '>' . copro_lien_date( $p, ! $long ) . '</li>';
				$vide     = '';
			}
			foreach ( $seules[ $jour ] ?? array() as $p ) {
				$entrees .= '<li>' . copro_lien_date( $p ) . '</li>';
			}
			$o .= '<td' . ( $jour === $auj ? ' class="auj"' : '' ) . '><span class="num"' . ( $jour === $auj ? ' aria-current="date"' : '' ) . '>' . $n . '</span>' . ( $entrees ? '<ul>' . $entrees . '</ul>' : '' ) . '</td>';
		}
		$o .= '</tr>';
	}
	return $o . '</tbody></table>';
}

function copro_lien_date( $p, $suite = false ) {
	$heure = get_post_meta( $p->ID, '_copro_heure', true );
	$un    = get_post_meta( $p->ID, '_copro_debut', true ) === get_post_meta( $p->ID, '_copro_fin', true );
	return '<a href="#date-' . $p->ID . '"' . ( 'private' === $p->post_status ? ' class="conseil"' : '' ) . ( $suite ? ' tabindex="-1"' : '' ) . '><span>'
		. ( $heure && $un ? '<small>' . copro_heure( $heure ) . '</small> ' : '' ) . esc_html( $p->post_title ) . '</span></a>';
}

add_shortcode( 'copro_calendrier', function () {
	if ( ! copro_reglage( 'calendrier' ) || copro_ferme() ) {
		return '';
	}
	$actuel = wp_date( 'Y-m' );
	$mois   = isset( $_GET['mois'] ) && is_string( $_GET['mois'] ) && preg_match( '/^20\d\d-(0[1-9]|1[0-2])$/', $_GET['mois'] ) ? $_GET['mois'] : $actuel; // phpcs:ignore -- lecture seule, format vérifié.
	$nom    = function ( $m ) {
		return wp_date( 'F Y', ( new DateTimeImmutable( $m . '-01 12:00', wp_timezone() ) )->getTimestamp() );
	};
	$vers   = function ( $m ) {
		return esc_url( add_query_arg( 'mois', $m, get_permalink() ) . '#copro-mois' );
	};
	$fleche = function ( $n, $signe, $texte ) use ( $mois, $nom, $vers ) {
		$m = substr( copro_mois_apres( $mois . '-01', $n ), 0, 7 );
		return '20' !== substr( $m, 0, 2 ) ? '<span></span>' : '<a class="btn clair" rel="nofollow" href="' . $vers( $m ) . '" aria-label="' . esc_attr( $texte . ' : ' . $nom( $m ) ) . '">' . $signe . '</a>';
	};
	$dates   = copro_dates_du_mois( $mois );
	$avenir  = copro_dates();
	$passees = copro_dates( true, 30 );
	$o       = '<div class="copro-form copro-calendrier" id="copro-mois"><div class="copro-mois-tete"><h2>' . esc_html( ucfirst( $nom( $mois ) ) ) . '</h2>'
		. ( $mois !== $actuel ? '<a class="ce-mois" href="' . $vers( $actuel ) . '">Revenir à ce mois-ci</a>' : '' )
		. '<nav aria-label="Changer de mois">' . $fleche( -1, '←', 'Mois précédent' ) . $fleche( 1, '→', 'Mois suivant' ) . '</nav></div>'
		. copro_grille( $mois, $dates );
	if ( $dates ) {
		$o .= copro_liste_dates( $dates, true, true );
	} else {
		$o .= '<p>Rien de prévu en ' . esc_html( $nom( $mois ) ) . '.</p>';
		// Un mois vide mène à la date suivante, pour ne pas chercher mois après mois.
		foreach ( $avenir as $p ) {
			$debut = get_post_meta( $p->ID, '_copro_debut', true );
			if ( $debut > $mois ) {
				$o .= '<p>Prochaine date : <a href="' . $vers( substr( $debut, 0, 7 ) ) . '">' . esc_html( $p->post_title . ', ' . lcfirst( copro_date_quand( $p ) ) ) . '</a></p>';
				break;
			}
		}
	}
	return $o . ( $avenir ? '<details class="copro-plus"><summary>Toutes les dates à venir</summary>' . copro_liste_dates( $avenir ) . '</details>' : '' )
		. ( $passees ? '<details class="copro-plus"><summary>Dates passées</summary>' . copro_liste_dates( $passees ) . '</details>' : '' )
		. ( current_user_can( 'edit_others_posts' ) ? '<p><a class="btn clair" href="' . esc_url( admin_url( 'post-new.php?post_type=copro_date' ) ) . '">Ajouter une date</a></p>' : '' ) . '</div>';
} );

add_action( 'calme_accueil', function () {
	$dates = copro_dates( false, 3 );
	if ( $dates ) {
		$page = copro_page( 'calendrier' );
		echo '<section class="bloc copro-form"><h2>Prochaines dates</h2>' . copro_liste_dates( $dates, false ) . ( $page ? '<p><a href="' . esc_url( $page ) . '">Voir tout le calendrier</a></p>' : '' ) . '</section>'; // phpcs:ignore -- échappé dans copro_liste_dates().
	}
}, 10 );

/* Administration */
add_action( 'add_meta_boxes_copro_date', function () {
	add_meta_box( 'copro_date', 'Quand et où ?', function ( $post ) {
		$v = function ( $k ) use ( $post ) {
			return (string) get_post_meta( $post->ID, '_copro_' . $k, true );
		};
		$fin = $v( 'fin' ) === $v( 'debut' ) ? '' : $v( 'fin' );
		wp_nonce_field( 'copro_date', 'copro_date_nonce', false );
		echo '<p><label>Jour<br><input type="date" name="copro_debut" required value="' . esc_attr( $v( 'debut' ) ) . '"></label></p>'
			. '<p><label>Heure (facultatif)<br><input type="time" name="copro_heure" value="' . esc_attr( $v( 'heure' ) ) . '"></label></p>'
			. '<p><label>Dernier jour, si cela dure plusieurs jours (facultatif)<br><input type="date" name="copro_fin" value="' . esc_attr( $fin ) . '"></label></p>'
			. '<p><label>Lieu (facultatif)<br><input type="text" class="widefat" name="copro_lieu" maxlength="150" value="' . esc_attr( $v( 'lieu' ) ) . '"></label></p>'
			. '<p><label>Précisions (facultatif)<br><textarea class="widefat" rows="4" name="copro_texte">' . esc_textarea( $v( 'texte' ) ) . '</textarea></label></p>'
			. '<p class="description">Une date ajoutée ici n\'envoie pas d\'e-mail. Pour prévenir tout le monde, publiez aussi un article.</p>';
	}, 'copro_date', 'normal', 'high' );
} );

/** Enregistre les champs d'une date. Une date sans jour valable n'est jamais affichée. */
function copro_noter_date( $id, $debut, $heure = '', $fin = '', $lieu = '', $texte = '' ) {
	$bon = function ( $j ) {
		$d = DateTime::createFromFormat( 'Y-m-d', $j );
		return $d && $d->format( 'Y-m-d' ) === $j;
	};
	if ( ! $bon( $debut ) ) {
		return;
	}
	update_post_meta( $id, '_copro_debut', $debut );
	update_post_meta( $id, '_copro_heure', preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $heure ) ? $heure : '' );
	update_post_meta( $id, '_copro_fin', $bon( $fin ) && $fin > $debut ? $fin : $debut );
	update_post_meta( $id, '_copro_lieu', wp_slash( $lieu ) );
	update_post_meta( $id, '_copro_texte', wp_slash( $texte ) );
}

add_action( 'save_post_copro_date', function ( $id ) {
	if ( isset( $_POST['copro_date_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['copro_date_nonce'] ), 'copro_date' ) && current_user_can( 'edit_post', $id ) ) {
		copro_noter_date( $id, copro_saisie( 'copro_debut' ), copro_saisie( 'copro_heure' ), copro_saisie( 'copro_fin' ), sanitize_text_field( copro_saisie( 'copro_lieu' ) ), sanitize_textarea_field( copro_saisie( 'copro_texte' ) ) );
	}
} );

add_filter( 'manage_copro_date_posts_columns', function ( $c ) {
	return array( 'cb' => $c['cb'], 'title' => $c['title'], 'copro_quand' => 'Quand' );
} );
add_action( 'manage_copro_date_posts_custom_column', function ( $c, $id ) {
	echo esc_html( get_post_meta( $id, '_copro_debut', true ) ? copro_date_quand( get_post( $id ) ) : 'Jour à indiquer : cette date ne s\'affiche pas' );
}, 10, 2 );
