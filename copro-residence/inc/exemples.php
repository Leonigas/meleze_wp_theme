<?php
/**
 * Contenu d'exemple « résidence de montagne ». Tout est marqué _copro_exemple et se retire en un clic.
 */
defined( 'ABSPATH' ) || exit;

/** Petit PDF d'une page, sans bibliothèque. */
function copro_pdf( $titre, $lignes ) {
	$t = function ( $s ) {
		return strtr( (string) iconv( 'UTF-8', 'CP1252//TRANSLIT', $s ), array( '\\' => '\\\\', '(' => '\\(', ')' => '\\)' ) );
	};
	$c = 'BT /F1 20 Tf 60 770 Td (' . $t( $titre ) . ') Tj /F1 12 Tf 0 -20 Td';
	foreach ( $lignes as $l ) {
		$c .= ' 0 -22 Td (' . $t( $l ) . ') Tj';
	}
	$c   .= ' ET';
	$obj  = array(
		'<< /Type /Catalog /Pages 2 0 R >>',
		'<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
		'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
		'<< /Length ' . strlen( $c ) . " >>\nstream\n$c\nendstream",
		'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
	);
	$pdf  = "%PDF-1.4\n";
	$xref = '';
	foreach ( $obj as $i => $o ) {
		$xref .= sprintf( "%010d 00000 n \n", strlen( $pdf ) );
		$pdf  .= ( $i + 1 ) . " 0 obj\n$o\nendobj\n";
	}
	return $pdf . "xref\n0 6\n0000000000 65535 f \n" . $xref . "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n" . strlen( $pdf ) . "\n%%EOF\n";
}

/** Titre, rubrique, jours écoulés, paragraphes, document éventuel. */
function copro_exemples() {
	return array(
		array( 'Déneigement : l\'organisation de cet hiver', 'informations', 4, array( 'Le chasse-neige passe avant 7 h dès que la couche dépasse 10 cm. Merci de laisser l\'allée centrale libre la nuit.', 'Des pelles et un bac à sel sont à votre disposition dans le local à skis.' ), null ),
		array( 'Avant de partir : protéger votre appartement du gel', 'informations', 20, array( 'Laissez le chauffage en position hors gel et fermez l\'arrivée d\'eau de votre appartement.', 'Pensez à vider les siphons si vous vous absentez plus de deux semaines.' ), null ),
		array( 'Le local à skis a de nouveaux casiers', 'actualites', 9, array( 'Chaque appartement dispose maintenant d\'un casier à son numéro. Les skis laissés au sol seront rangés en fin de saison.' ), null ),
		array( 'Compte rendu de la réunion de décembre', 'comptes-rendus', 14, array( 'La réunion a porté sur le budget de chauffage, l\'entretien de la toiture et la préparation de l\'assemblée.' ), array( 'Compte rendu de décembre', array( 'Document d\'exemple.', '1. Budget de chauffage', '2. Entretien de la toiture', '3. Préparation de l\'assemblée générale' ) ) ),
		array( 'Règles de vie de la résidence', 'reglements', 60, array( 'Les règles simples qui rendent les vacances agréables pour tous : horaires, chaussures de ski, stationnement et tri des déchets.' ), array( 'Règles de vie', array( 'Document d\'exemple.', 'Chaussures de ski : à retirer au rez-de-chaussée.', 'Calme : de 22 h à 7 h.', 'Stationnement : une place par appartement.' ) ) ),
		array( 'Rénovation de la façade sud : le calendrier', 'travaux', 30, array( 'Les études sont terminées. Le chantier commencerait à la fonte des neiges, après le vote de l\'assemblée.' ), null ),
		array( 'Navettes gratuites vers les pistes', 'station', 6, array( 'La navette s\'arrête devant la résidence toutes les vingt minutes pendant la saison.' ), null ),
	);
}

function copro_creer_exemples() {
	if ( get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'meta_key' => '_copro_exemple', 'numberposts' => 1 ) ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$n = 0;
	foreach ( copro_exemples() as list( $titre, $rubrique, $jours, $texte, $doc ) ) {
		$cat = get_category_by_slug( $rubrique );
		if ( ! $cat ) {
			continue;
		}
		$contenu = implode( '', array_map( 'copro_bloc', $texte ) );
		$piece   = 0;
		if ( $doc ) {
			$f = wp_upload_bits( 'exemple-' . sanitize_title( $doc[0] ) . '.pdf', null, copro_pdf( $doc[0], $doc[1] ) );
			if ( empty( $f['error'] ) ) {
				$piece    = wp_insert_attachment( array( 'post_title' => $doc[0], 'post_mime_type' => 'application/pdf', 'post_status' => 'inherit', 'meta_input' => array( '_copro_exemple' => 1 ) ), $f['file'] );
				$contenu .= '<!-- wp:file {"id":' . $piece . ',"href":"' . esc_url( $f['url'] ) . '"} --><div class="wp-block-file"><a href="' . esc_url( $f['url'] ) . '">' . esc_html( $doc[0] ) . '</a><a href="' . esc_url( $f['url'] ) . '" class="wp-block-file__button wp-element-button" download>Télécharger</a></div><!-- /wp:file -->';
			}
		}
		$id = wp_insert_post( wp_slash( array( 'post_title' => $titre, 'post_content' => $contenu, 'post_status' => 'publish', 'post_category' => array( $cat->term_id ), 'post_date' => wp_date( 'Y-m-d H:i:s', time() - $jours * DAY_IN_SECONDS ), 'meta_input' => array( '_copro_exemple' => 1 ) ) ) );
		if ( $id && $piece ) {
			wp_update_post( array( 'ID' => $piece, 'post_parent' => $id ) );
		}
		$n += $id ? 1 : 0;
	}
	return $n + copro_creer_exemples_services();
}

function copro_types_exemples() {
	return array( 'post', 'copro_date', 'copro_sondage', 'copro_signalement' );
}

/** Dates, sondage et signalements d'exemple, plus un compte rendu réservé au conseil. */
function copro_creer_exemples_services() {
	$ids     = array();
	$jour    = function ( $n ) {
		return wp_date( 'Y-m-d', time() + $n * DAY_IN_SECONDS );
	};
	$publier = function ( $type, $titre, $plus = array() ) use ( &$ids ) {
		$id    = (int) wp_insert_post( wp_slash( $plus + array( 'post_type' => $type, 'post_title' => $titre, 'post_status' => 'publish', 'meta_input' => array( '_copro_exemple' => 1 ) ) ) );
		$ids[] = $id;
		return $id;
	};
	$cat = get_category_by_slug( 'travaux' );
	$publier( 'post', 'Façade sud : les trois devis à comparer', array( 'post_status' => 'private', 'post_category' => $cat ? array( $cat->term_id ) : array(), 'post_content' => copro_bloc( 'Cet article d\'exemple n\'est visible que par le conseil. Les copropriétaires ne le voient ni dans les listes, ni dans la recherche.' ) ) );
	if ( copro_reglage( 'calendrier' ) ) {
		copro_noter_date( $publier( 'copro_date', 'Réunion du conseil' ), $jour( 12 ), '18:00', '', 'Salle commune' );
		copro_noter_date( $publier( 'copro_date', 'Assemblée générale' ), $jour( 45 ), '14:30', '', 'Salle des fêtes', 'La convocation arrive par courrier. Pensez à donner un pouvoir si vous êtes absent.' );
		copro_noter_date( $publier( 'copro_date', 'Travaux de la façade sud' ), $jour( 120 ), '', $jour( 160 ), '', 'L\'accès au parking reste ouvert.' );
	}
	if ( copro_reglage( 'sondages' ) ) {
		copro_noter_sondage( $publier( 'copro_sondage', 'Faut-il installer un local à vélos ?' ), array( 'Oui', 'Non', 'Sans avis' ), 'Il prendrait la place de deux casiers à skis.', $jour( 30 ) );
	}
	if ( copro_reglage( 'signalements' ) ) {
		foreach ( array( array( 'Lumière du parking en panne', 'La deuxième lampe à gauche de l\'entrée ne s\'allume plus.', 'Parking', 3, 'encours', 'L\'électricien passe cette semaine.' ), array( 'La porte du local à skis ferme mal', 'Il faut la pousser fort pour qu\'elle se verrouille.', 'Local à skis', 25, 'resolu', 'La serrure a été changée.' ) ) as $s ) {
			$id = copro_creer_signalement( $s[0], $s[1], $s[2], 0, $s[3] );
			update_post_meta( $id, '_copro_exemple', 1 );
			copro_suivre( $id, $s[4], $s[5] );
			$ids[] = $id;
		}
	}
	return count( array_filter( $ids ) );
}

function copro_retirer_exemples() {
	$ids = get_posts( array( 'post_type' => array_merge( copro_types_exemples(), array( 'attachment' ) ), 'post_status' => 'any', 'meta_key' => '_copro_exemple', 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $ids as $id ) {
		'attachment' === get_post_type( $id ) ? wp_delete_attachment( $id, true ) : wp_delete_post( $id, true );
	}
	return count( $ids );
}
