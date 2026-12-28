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

function copro_date_quand( $p, $annee = true ) {
	$debut = get_post_meta( $p->ID, '_copro_debut', true );
	$fin   = get_post_meta( $p->ID, '_copro_fin', true );
	$heure = get_post_meta( $p->ID, '_copro_heure', true );
	$heure = $heure ? ' à ' . (int) $heure . ' h' . ( '00' === substr( $heure, 3 ) ? '' : ' ' . substr( $heure, 3 ) ) : '';
	if ( $fin && $fin !== $debut ) {
		return 'Du ' . copro_jour( $debut, $annee && substr( $debut, 0, 4 ) !== substr( $fin, 0, 4 ) ) . $heure . ' au ' . copro_jour( $fin, $annee );
	}
	return ucfirst( copro_jour( $debut, $annee ) ) . $heure;
}

function copro_liste_dates( $dates, $texte = true ) {
	$o = '<ul class="copro-liste">';
	foreach ( $dates as $p ) {
		$lieu = get_post_meta( $p->ID, '_copro_lieu', true );
		$plus = get_post_meta( $p->ID, '_copro_texte', true );
		$o   .= '<li><span class="copro-quand">' . esc_html( copro_date_quand( $p ) ) . '</span><b>' . esc_html( $p->post_title ) . '</b>'
			. ( $lieu ? '<span>' . esc_html( $lieu ) . '</span>' : '' )
			. ( $texte && $plus ? '<div>' . wpautop( make_clickable( esc_html( $plus ) ) ) . '</div>' : '' )
			. ( 'private' === $p->post_status ? '<span class="copro-etat">Conseil seulement</span>' : '' ) . '</li>';
	}
	return $o . '</ul>';
}

add_shortcode( 'copro_calendrier', function () {
	if ( ! copro_reglage( 'calendrier' ) || copro_ferme() ) {
		return '';
	}
	$dates   = copro_dates();
	$passees = copro_dates( true, 30 );
	return '<div class="copro-form">' . ( $dates ? copro_liste_dates( $dates ) : '<p>Aucune date prévue pour le moment.</p>' )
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
