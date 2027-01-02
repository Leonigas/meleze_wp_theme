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

/** Tableau de l'éditeur : en-têtes, lignes, légende, dernière ligne en total, colonnes de nombres (à droite). */
function copro_tableau( $tetes, $lignes, $legende = '', $total = false, $droite = array() ) {
	$rang = function ( $l, $b ) use ( $droite ) {
		$o = '<tr>';
		foreach ( $l as $i => $c ) {
			$o .= "<$b" . ( in_array( $i, $droite, true ) ? ' class="has-text-align-right" data-align="right"' : '' ) . ">$c</$b>";
		}
		return $o . '</tr>';
	};
	$pied = $total ? '<tfoot>' . $rang( array_pop( $lignes ), 'td' ) . '</tfoot>' : '';
	$o    = '<thead>' . $rang( $tetes, 'th' ) . '</thead><tbody>';
	foreach ( $lignes as $l ) {
		$o .= $rang( $l, 'td' );
	}
	return "<!-- wp:table {\"hasFixedLayout\":false} -->\n<figure class=\"wp-block-table\"><table>$o</tbody>$pied</table>" . ( $legende ? "<figcaption class=\"wp-element-caption\">$legende</figcaption>" : '' ) . "</figure>\n<!-- /wp:table -->\n\n";
}

function copro_liste( $points, $numeros = false ) {
	$b = $numeros ? 'ol' : 'ul';
	$o = '';
	foreach ( $points as $p ) {
		$o .= "<!-- wp:list-item -->\n<li>$p</li>\n<!-- /wp:list-item -->\n";
	}
	return '<!-- wp:list' . ( $numeros ? ' {"ordered":true}' : '' ) . " -->\n<$b class=\"wp-block-list\">$o</$b>\n<!-- /wp:list -->\n\n";
}

function copro_citation( $texte ) {
	return "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>$texte</p>\n<!-- /wp:paragraph --></blockquote>\n<!-- /wp:quote -->\n\n";
}

/** Images livrées avec l'extension : description, légende. Licences dans exemples/CREDITS.txt. */
function copro_images_exemples() {
	return array(
		'cime'        => array( 'Montagne enneigée au lever du jour', 'L\'hiver, au lever du jour' ),
		'melezes'     => array( 'Forêt de mélèzes en automne devant une chaîne de montagnes', 'Octobre : les mélèzes changent de couleur' ),
		'promenade'   => array( 'Sapins et arbre doré face aux sommets', 'Une promenade facile à faire en famille' ),
		'village'     => array( 'Chemin et chalets dans une vallée verte', 'L\'été, au village' ),
		'cabines'     => array( 'Télécabine au-dessus des montagnes enneigées', 'La télécabine, un jour de beau temps' ),
		'sapins'      => array( 'Sapins couverts de neige sous un ciel étoilé', 'La forêt, une nuit de neige' ),
		'echafaudage' => array( 'Échafaudage devant la façade d\'un immeuble', 'Un chantier comparable : l\'échafaudage couvre toute la façade' ),
		'logo-foret' => array( 'Logo d\'exemple', '' ),
		'logo-azur'  => array( 'Logo d\'exemple', '' ),
	);
}

/** Copie une image d'exemple dans la médiathèque, une seule fois. Renvoie son numéro, ou 0. */
function copro_image_exemple( $cle ) {
	$deja = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'meta_key' => '_copro_image_exemple', 'meta_value' => $cle, 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( $deja ) {
		return (int) $deja[0];
	}
	$ext    = 0 === strpos( $cle, 'logo' ) ? 'png' : 'jpg';
	$source = COPRO_DIR . "exemples/$cle.$ext";
	$f      = is_readable( $source ) ? wp_upload_bits( "exemple-$cle.$ext", null, file_get_contents( $source ) ) : array( 'error' => 'absente' );
	if ( ! empty( $f['error'] ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$alt = copro_images_exemples()[ $cle ][0];
	$id  = (int) wp_insert_attachment( wp_slash( array( 'post_title' => $alt, 'post_mime_type' => 'png' === $ext ? 'image/png' : 'image/jpeg', 'post_status' => 'inherit', 'meta_input' => array( '_copro_exemple' => 1, '_copro_image_exemple' => $cle, '_wp_attachment_image_alt' => $alt ) ) ), $f['file'] );
	if ( $id ) {
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $f['file'] ) );
	}
	return $id;
}

function copro_bloc_image( $cle, $legende = null ) {
	$id = copro_image_exemple( $cle );
	if ( ! $id ) {
		return '';
	}
	$i       = copro_images_exemples()[ $cle ];
	$legende = null === $legende ? $i[1] : $legende;
	return '<!-- wp:image {"id":' . $id . ",\"sizeSlug\":\"large\",\"linkDestination\":\"none\"} -->\n" . '<figure class="wp-block-image size-large"><img src="' . esc_url( wp_get_attachment_image_url( $id, 'large' ) ) . '" alt="' . esc_attr( $i[0] ) . '" class="wp-image-' . $id . '"/>' . ( $legende ? '<figcaption class="wp-element-caption">' . esc_html( $legende ) . '</figcaption>' : '' ) . "</figure>\n<!-- /wp:image -->\n\n";
}

function copro_galerie( $cles ) {
	return "<!-- wp:gallery {\"linkTo\":\"none\"} -->\n<figure class=\"wp-block-gallery has-nested-images columns-default is-cropped\">" . trim( implode( '', array_map( 'copro_bloc_image', $cles ) ) ) . "</figure>\n<!-- /wp:gallery -->\n\n";
}

/** Articles d'exemple : titre, rubrique, jours écoulés, contenu, document éventuel, image en tête éventuelle. */
function copro_exemples() {
	$t = 'copro_bloc';
	return array(
		array( 'Déneigement : l\'organisation de cet hiver', 'informations', 4,
			$t( 'Le déneigement démarre automatiquement dès 10 cm de neige fraîche. Voici qui fait quoi, et comment nous aider.' )
			. $t( 'Qui passe, et quand ?', true )
			. copro_tableau( array( 'Endroit', 'Quand', 'Par qui' ), array(
				array( 'Allée centrale et parking', 'Avant 7 h, puis à 17 h', 'Entreprise de déneigement' ),
				array( 'Entrées et escaliers', 'Avant 8 h', 'Gardien' ),
				array( 'Balcons', 'Après chaque grosse chute', 'Chaque appartement' ),
				array( 'Toiture', 'Au-delà de 80 cm', 'Entreprise spécialisée' ),
			), 'Du 1er décembre au 15 avril' )
			. $t( 'Ce que nous vous demandons', true )
			. copro_liste( array( 'Laissez l\'allée centrale libre la nuit.', 'Garez-vous entre les piquets rouges : ils restent visibles sous la neige.', 'Ne jetez pas la neige du balcon sur le passage. Prévenez d\'abord vos voisins du dessous.' ) )
			. copro_citation( '<strong>Voiture bloquée ?</strong> Des pelles et un bac à sel vous attendent dans le local à skis. En cas d\'urgence, appelez le gardien au 04 65 71 23 45 (numéro d\'exemple).' ),
			null, 'cime' ),
		array( 'Navettes gratuites vers les pistes : les horaires', 'actualites', 6,
			$t( 'La navette s\'arrête devant la résidence, au pied des escaliers. Le trajet jusqu\'à la télécabine dure huit minutes.' )
			. copro_tableau( array( 'Période', 'Premier départ', 'Dernier retour', 'Fréquence' ), array(
				array( 'Vacances scolaires', '8 h 10', '19 h 30', 'Toutes les 15 minutes' ),
				array( 'Hors vacances', '8 h 30', '18 h 30', 'Toutes les 30 minutes' ),
				array( 'Samedi', '9 h 00', '17 h 30', 'Toutes les 40 minutes' ),
			), 'Horaires d\'exemple' )
			. copro_bloc_image( 'cabines' )
			. $t( 'Bon à savoir', true )
			. copro_liste( array( 'Les skis se rangent à l\'arrière de la navette.', 'Le samedi, partez tôt : la route est chargée entre 10 h et 16 h.' ) ),
			null, '' ),
		array( 'Le local à skis a de nouveaux casiers', 'actualites', 9,
			$t( 'Les 40 casiers sont installés. Chaque appartement a le sien, fermé à clé et chauffé pour sécher les chaussures.' )
			. $t( 'Trouver votre casier', true )
			. copro_tableau( array( 'Votre appartement', 'Où se trouve le casier', 'Clé à retirer' ), array(
				array( 'E1 à E24', 'À gauche en entrant', 'Chez le gardien' ),
				array( 'C101 à C116', 'Au fond, après l\'établi', 'Chez le gardien' ),
			), 'Le casier porte le même numéro que l\'appartement : E12, C101...' )
			. $t( 'Avant la fin de la saison', true )
			. copro_liste( array( 'Retirez votre clé avec une pièce d\'identité.', 'Videz l\'ancien râtelier et rangez vos skis dans votre casier.', 'Signalez une serrure qui coince depuis la page Signalements.' ), true ),
			null, 'sapins' ),
		array( 'Compte rendu de la réunion de décembre', 'comptes-rendus', 14,
			$t( 'Six membres étaient présents. La réunion a duré une heure et demie. Voici les décisions, qui s\'en occupe et pour quand.' )
			. copro_tableau( array( 'Sujet', 'Décision', 'Suivi par', 'Échéance' ), array(
				array( 'Chauffage', 'Baisser d\'un degré les parties communes', 'Gardien', 'Fait' ),
				array( 'Toiture', 'Demander un contrôle avant le printemps', 'Conseil', 'Fin février' ),
				array( 'Local à vélos', 'Lancer un sondage auprès de tous', 'Conseil', 'Un mois' ),
				array( 'Assemblée générale', 'Envoyer l\'ordre du jour au syndic', 'Présidence', 'Trois semaines avant' ),
			) )
			. $t( 'Consommation de chauffage', true )
			. $t( 'La consommation baisse pour la deuxième année, surtout grâce au nouveau réglage de nuit.' )
			. copro_tableau( array( 'Saison', 'Consommation', 'Coût' ), array(
				array( 'Il y a deux ans', '412 MWh', '45 320 €' ),
				array( 'L\'an dernier', '386 MWh', '42 460 €' ),
				array( 'Cette saison (estimation)', '360 MWh', '39 600 €' ),
			), 'Chiffres d\'exemple, au même prix de 110 € par MWh', false, array( 1, 2 ) ),
			array( 'Compte rendu de décembre', array( 'Document d\'exemple.', '1. Chauffage : un degré de moins dans les parties communes', '2. Toiture : contrôle avant le printemps', '3. Local à vélos : sondage', '4. Préparation de l\'assemblée générale' ) ), '' ),
		array( 'Avant de partir : protéger votre appartement du gel', 'informations', 20,
			$t( 'Un tuyau gelé peut inonder trois étages. Dix minutes avant le départ suffisent pour l\'éviter.' )
			. $t( 'Selon la durée de votre absence', true )
			. copro_tableau( array( 'Absence', 'Chauffage', 'Eau', 'Réfrigérateur' ), array(
				array( 'Un week-end', '15 °C', 'Laisser ouverte', 'Allumé' ),
				array( 'Une à deux semaines', '12 °C', 'Fermer l\'arrivée', 'Allumé' ),
				array( 'Plus de deux semaines', 'Hors gel (8 °C)', 'Fermer et vider les siphons', 'Vidé, éteint, porte ouverte' ),
			) )
			. $t( 'La liste du départ', true )
			. copro_liste( array( 'Fermez l\'arrivée d\'eau, puis ouvrez un robinet pour faire tomber la pression.', 'Réglez le chauffage. Ne le coupez jamais complètement en hiver.', 'Fermez les volets et les fenêtres, même celle de la salle de bains.', 'Descendez vos poubelles et votre tri.', 'Laissez un numéro où vous joindre au gardien.' ), true ),
			null, '' ),
		array( 'Rénovation de la façade sud : budget et calendrier', 'travaux', 30,
			$t( 'La façade sud a quarante ans. L\'enduit se fissure et les appartements perdent de la chaleur en hiver. Le chantier voté par l\'assemblée commencera au printemps et durera six semaines.' )
			. $t( 'Les étapes', true )
			. copro_tableau( array( 'Quand', 'Travaux', 'Ce qui change pour vous' ), array(
				array( 'Semaine 1', 'Montage de l\'échafaudage', 'Balcons à vider' ),
				array( 'Semaines 2 à 4', 'Isolation et enduit', 'Fenêtres fermées de 8 h à 17 h' ),
				array( 'Semaine 5', 'Réparation des balcons', 'Balcons fermés' ),
				array( 'Semaine 6', 'Nettoyage et contrôle', 'Retour à la normale' ),
			) )
			. $t( 'Le budget voté', true )
			. copro_tableau( array( 'Poste', 'Montant TTC' ), array(
				array( 'Échafaudage', '38 400 €' ),
				array( 'Isolation et enduit', '142 000 €' ),
				array( 'Balcons et garde-corps', '46 600 €' ),
				array( 'Architecte et contrôle', '19 000 €' ),
				array( 'Réserve pour imprévus', '14 000 €' ),
				array( 'Total', '260 000 €' ),
			), '', true, array( 1 ) )
			. $t( 'Combien pour votre appartement ?', true )
			. $t( 'La somme dépend de vos tantièmes, indiqués sur votre appel de charges. La résidence en compte 10 000, soit 26 € par tantième.' )
			. copro_tableau( array( 'Appartement', 'Tantièmes', 'Votre part', 'En quatre fois' ), array(
				array( 'Studio', '150', '3 900 €', '975 €' ),
				array( '2 pièces', '250', '6 500 €', '1 625 €' ),
				array( '3 pièces', '400', '10 400 €', '2 600 €' ),
			), 'Montants d\'exemple', false, array( 1, 2, 3 ) )
			. copro_citation( '<strong>À faire avant le chantier :</strong> videz votre balcon et retirez vos stores. Une affiche rappellera la date dans chaque entrée.' ),
			array( 'Présentation du chantier', array( 'Document d\'exemple.', 'Durée : six semaines.', 'Budget voté : 260 000 euros TTC.', 'Accès au parking maintenu pendant les travaux.' ) ), 'echafaudage' ),
		array( 'Quatre saisons en photos', 'actualites', 45,
			$t( 'Merci à tous ceux qui ont envoyé leurs photos. Touchez une image pour l\'agrandir.' )
			. copro_galerie( array( 'cime', 'cabines', 'village', 'melezes', 'promenade', 'sapins' ) )
			. $t( 'Vous avez de belles vues de la vallée ? Écrivez-nous depuis la page Contact : nous les ajouterons ici.' ),
			null, '' ),
		array( 'Règles de vie de la résidence', 'reglements', 60,
			$t( 'Quelques règles simples rendent le séjour agréable pour tous. Pensez à les donner à vos locataires.' )
			. copro_tableau( array( 'Sujet', 'La règle' ), array(
				array( 'Calme', 'De 22 h à 7 h, dans les appartements et les couloirs' ),
				array( 'Chaussures de ski', 'À retirer au rez-de-chaussée' ),
				array( 'Stationnement', 'Une place par appartement, au numéro peint au sol' ),
				array( 'Tri des déchets', 'Local à droite de l\'entrée, ouvert jour et nuit' ),
				array( 'Barbecue', 'Interdit sur les balcons, possible sur la terrasse commune' ),
				array( 'Animaux', 'Bienvenus, tenus en laisse dans les parties communes' ),
			) ),
			array( 'Règles de vie', array( 'Document d\'exemple.', 'Chaussures de ski : à retirer au rez-de-chaussée.', 'Calme : de 22 h à 7 h.', 'Stationnement : une place par appartement.' ) ), '' ),
		array( 'Assemblée générale : les résultats des votes', 'comptes-rendus', 320,
			$t( 'Les copropriétaires présents ou représentés réunissaient 7 650 tantièmes sur 10 000. Trois résolutions sont adoptées, une est refusée.' )
			. copro_tableau( array( 'Résolution', 'Pour', 'Contre', 'Abstention', 'Résultat' ), array(
				array( 'Comptes de l\'année', '7 410', '90', '150', '<strong>Adoptée</strong>' ),
				array( 'Budget de l\'année suivante', '7 020', '380', '250', '<strong>Adoptée</strong>' ),
				array( 'Rénovation de la façade sud', '5 860', '1 240', '550', '<strong>Adoptée</strong>' ),
				array( 'Création d\'un local à vélos', '3 100', '3 900', '650', '<strong>Refusée</strong>' ),
			), 'Votes en tantièmes, chiffres d\'exemple', false, array( 1, 2, 3 ) )
			. $t( 'Et le local à vélos ?', true )
			. $t( 'Le projet prenait trop de place dans le local à skis. Le conseil prépare une version plus petite et demandera votre avis par un sondage.' ),
			array( 'Procès-verbal de l\'assemblée', array( 'Document d\'exemple.', 'Comptes : adoptés.', 'Budget : adopté.', 'Façade sud : adoptée.', 'Local à vélos : refusé.' ) ), '' ),
	);
}

/** Photos et logo d'exemple à la place de ceux du site. Les réglages remplacés sont gardés pour être remis ensuite. */
function copro_poser_visuels( $identite ) {
	$avant = get_option( 'copro_visuels_avant' );
	$avant = is_array( $avant ) ? $avant : array();
	foreach ( array( 'logo' => 'logo-' . $identite, 'photo' => 'cime', 'photo_connexion' => 'melezes' ) as $k => $cle ) {
		$id = copro_image_exemple( $cle );
		if ( ! $id ) {
			continue;
		}
		$actuel = (string) get_theme_mod( $k );
		if ( ! copro_est_visuel_exemple( $actuel ) ) {
			$avant[ $k ] = $actuel;
		}
		set_theme_mod( $k, wp_get_attachment_url( $id ) );
	}
	update_option( 'copro_visuels_avant', $avant, false );
}

/** Nom de l'image d'exemple à cette adresse, vide si c'est une autre image. */
function copro_est_visuel_exemple( $url ) {
	$id = $url ? attachment_url_to_postid( $url ) : 0;
	return $id ? (string) get_post_meta( $id, '_copro_image_exemple', true ) : '';
}

/**
 * 1.7.2 : remplace les photos d'exemple des versions précédentes, dans les réglages comme dans les articles d'exemple.
 * Une photo mise par le client et un article écrit par lui ne sont jamais touchés.
 */
function copro_maj_visuels() {
	global $wpdb;
	$images = copro_images_exemples();
	foreach ( array( 'chalet' => 'cime', 'accueil' => 'cime', 'sentier' => 'melezes', 'connexion' => 'melezes', 'automne' => 'promenade', 'telecabine' => 'cabines', 'ski' => 'sapins', 'facade' => 'echafaudage' ) as $avant => $cle ) {
		$vieux = (int) current( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'meta_key' => '_copro_image_exemple', 'meta_value' => $avant, 'numberposts' => 1, 'fields' => 'ids' ) ) );
		$neuf  = $vieux ? copro_image_exemple( $cle ) : 0;
		if ( ! $neuf ) {
			continue;
		}
		foreach ( array( 'photo', 'photo_connexion' ) as $k ) {
			if ( copro_est_visuel_exemple( (string) get_theme_mod( $k ) ) === $avant ) {
				set_theme_mod( $k, wp_get_attachment_url( $neuf ) );
			}
		}
		// Lecture directe : la mise à jour tourne sans compte connecté, et le site fermé cache alors ses articles.
		$ids = $wpdb->get_col( "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_copro_exemple' WHERE p.post_type = 'post'" );
		foreach ( array_map( 'get_post', $ids ) as $p ) {
			if ( (int) get_post_thumbnail_id( $p ) === $vieux ) {
				set_post_thumbnail( $p->ID, $neuf );
			}
			// Chaque bloc image qui montre l'ancienne photo devient celui de la nouvelle.
			$texte = preg_replace_callback( '#<!-- wp:image \{"id":' . $vieux . '[,}].*?<!-- /wp:image -->#s', function () use ( $cle ) {
				return trim( copro_bloc_image( $cle ) );
			}, $p->post_content );
			if ( is_string( $texte ) && $texte !== $p->post_content ) {
				wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_content' => $texte ) ) );
			}
		}
		if ( ! copro_image_utilisee( $vieux ) ) {
			wp_delete_attachment( $vieux, true );
		}
	}
}

/** 1.10.1 : le numéro donné en exemple dans l'article des casiers. Seule cette phrase change, et seulement dans un article d'exemple. */
function copro_maj_numeros() {
	global $wpdb;
	$ids = $wpdb->get_col( "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_copro_exemple' WHERE p.post_type = 'post' AND p.post_content LIKE '%E12, C106...%'" );
	foreach ( array_map( 'get_post', $ids ) as $p ) {
		wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_content' => str_replace( 'E12, C106...', 'E12, C101...', $p->post_content ) ) ) );
	}
}

/** Une ancienne image d'exemple reprise ailleurs par le client est gardée. */
function copro_image_utilisee( $id ) {
	global $wpdb;
	$nom = preg_replace( '/\.\w+$/', '', basename( (string) get_attached_file( $id ) ) );
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ('revision','attachment') AND post_content LIKE %s LIMIT 1", '%/' . $wpdb->esc_like( $nom ) . '%' ) )
		|| $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %s LIMIT 1", (string) $id ) );
}

/** À faire avant de supprimer les images d'exemple. */
function copro_retirer_visuels() {
	$avant = (array) get_option( 'copro_visuels_avant', array() );
	foreach ( array( 'logo', 'photo', 'photo_connexion' ) as $k ) {
		if ( copro_est_visuel_exemple( (string) get_theme_mod( $k ) ) ) {
			empty( $avant[ $k ] ) ? remove_theme_mod( $k ) : set_theme_mod( $k, $avant[ $k ] );
		}
	}
	delete_option( 'copro_visuels_avant' );
}

function copro_a_des_exemples() {
	return (bool) get_posts( array( 'post_type' => copro_types_exemples(), 'post_status' => 'any', 'meta_key' => '_copro_exemple', 'numberposts' => 1, 'fields' => 'ids' ) );
}

/** Crée le contenu d'exemple. Celui d'une version précédente est d'abord retiré, sans toucher aux photos ni aux coordonnées. */
function copro_creer_exemples() {
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 );
	}
	copro_supprimer_exemples( copro_types_exemples() );
	$vieux = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_copro_exemple' ), array( 'key' => '_copro_image_exemple', 'compare' => 'NOT EXISTS' ) ) ) );
	foreach ( $vieux as $id ) {
		wp_delete_attachment( $id, true );
	}
	$n = 0;
	foreach ( copro_exemples() as list( $titre, $rubrique, $jours, $contenu, $doc, $une ) ) {
		$cat = get_category_by_slug( $rubrique );
		if ( ! $cat ) {
			continue;
		}
		$piece = 0;
		if ( $doc ) {
			$f = wp_upload_bits( 'exemple-' . sanitize_title( $doc[0] ) . '.pdf', null, copro_pdf( $doc[0], $doc[1] ) );
			if ( empty( $f['error'] ) ) {
				$piece    = wp_insert_attachment( wp_slash( array( 'post_title' => $doc[0], 'post_mime_type' => 'application/pdf', 'post_status' => 'inherit', 'meta_input' => array( '_copro_exemple' => 1 ) ) ), $f['file'] );
				$contenu .= '<!-- wp:file {"id":' . $piece . ',"href":"' . esc_url( $f['url'] ) . '"} --><div class="wp-block-file"><a href="' . esc_url( $f['url'] ) . '">' . esc_html( $doc[0] ) . '</a><a href="' . esc_url( $f['url'] ) . '" class="wp-block-file__button wp-element-button" download>Télécharger</a></div><!-- /wp:file -->';
			}
		}
		$id = wp_insert_post( wp_slash( array( 'post_title' => $titre, 'post_content' => $contenu, 'post_status' => 'publish', 'post_category' => array( $cat->term_id ), 'post_date' => wp_date( 'Y-m-d H:i:s', time() - $jours * DAY_IN_SECONDS ), 'meta_input' => array( '_copro_exemple' => 1 ) ) ) );
		if ( $id && $piece ) {
			wp_update_post( array( 'ID' => $piece, 'post_parent' => $id ) );
		}
		if ( $id && $une ) {
			set_post_thumbnail( $id, copro_image_exemple( $une ) );
		}
		$n += $id ? 1 : 0;
	}
	return $n + copro_creer_exemples_services();
}

function copro_types_exemples() {
	return array( 'post', 'copro_date', 'copro_sondage', 'copro_signalement', 'copro_contrat', 'copro_decision' );
}

/** Dates, sondage, signalements, contrats et décisions d'exemple, plus un compte rendu réservé au conseil. */
function copro_creer_exemples_services() {
	$ids     = array();
	$jour    = function ( $n ) {
		return wp_date( 'Y-m-d', time() + $n * DAY_IN_SECONDS );
	};
	// Premier jour de la semaine voulu (4 : jeudi, 6 : samedi) après un délai.
	$prochain = function ( $n, $semaine ) use ( $jour ) {
		return $jour( $n + ( $semaine - (int) wp_date( 'N', time() + $n * DAY_IN_SECONDS ) + 7 ) % 7 );
	};
	$publier = function ( $type, $titre, $plus = array() ) use ( &$ids ) {
		$id    = (int) wp_insert_post( wp_slash( $plus + array( 'post_type' => $type, 'post_title' => $titre, 'post_status' => 'publish', 'meta_input' => array( '_copro_exemple' => 1 ) ) ) );
		$ids[] = $id;
		return $id;
	};
	$cat = get_category_by_slug( 'travaux' );
	$publier( 'post', 'Façade sud : les trois devis à comparer', array( 'post_status' => 'private', 'post_category' => $cat ? array( $cat->term_id ) : array(), 'post_content' => copro_bloc( 'Cet article d\'exemple n\'est visible que par le conseil. Les copropriétaires ne le voient ni dans les listes, ni dans la recherche.' )
		. copro_tableau( array( 'Entreprise', 'Travaux TTC', 'Durée', 'Garantie', 'Notre avis' ), array(
			array( 'Entreprise A', '224 300 €', '6 semaines', '10 ans', 'Références vérifiées' ),
			array( 'Entreprise B', '218 900 €', '9 semaines', '10 ans', 'Délai trop long' ),
			array( 'Entreprise C', '231 700 €', '5 semaines', '10 ans', 'À recontacter' ),
		), 'Montants d\'exemple, hors architecte et réserve. Budget voté pour ces travaux : 227 000 €', false, array( 1 ) )
		. copro_bloc( 'Le conseil choisira une entreprise à sa prochaine réunion.' ) ) );
	if ( copro_reglage( 'calendrier' ) ) {
		copro_noter_date( $publier( 'copro_date', 'Réunion du conseil' ), $prochain( 9, 4 ), '18:00', '', 'Salle commune' );
		copro_noter_date( $publier( 'copro_date', 'Assemblée générale' ), $prochain( 42, 6 ), '14:30', '', 'Salle des fêtes', 'La convocation arrive par courrier. Pensez à donner un pouvoir si vous êtes absent.' );
		copro_noter_date( $publier( 'copro_date', 'Travaux de la façade sud' ), $prochain( 115, 1 ), '', $prochain( 150, 5 ), '', 'L\'accès au parking reste ouvert.' );
	}
	if ( copro_reglage( 'sondages' ) ) {
		copro_noter_sondage( $publier( 'copro_sondage', 'Faut-il installer un local à vélos ?' ), array( 'Oui', 'Non', 'Sans avis' ), 'Il serait plus petit que le projet refusé par la dernière assemblée et prendrait la place du vieux râtelier.', $jour( 30 ) );
	}
	if ( copro_reglage( 'signalements' ) ) {
		foreach ( array( array( 'Lumière du parking en panne', 'La deuxième lampe à gauche de l\'entrée ne s\'allume plus.', 'Parking', 3, 'encours', 'L\'ampoule est commandée.', 'Électricité d\'exemple', $prochain( 2, 2 ) ), array( 'La porte du local à skis ferme mal', 'Il faut la pousser fort pour qu\'elle se verrouille.', 'Local à skis', 25, 'resolu', 'La serrure a été changée.', 'Serrurerie d\'exemple', '' ) ) as $s ) {
			$id = copro_creer_signalement( $s[0], $s[1], $s[2], 0, $s[3] );
			update_post_meta( $id, '_copro_exemple', 1 );
			copro_suivre( $id, $s[4], $s[5], $s[6], $s[7] );
			$ids[] = $id;
		}
	}
	// Contrats : titre, prestataire, contact, coût, échéance, renouvellement, préavis, rappel, notes.
	foreach ( copro_reglage( 'contrats' ) ? array(
		array( 'Entretien de l\'ascenseur', 'Ascenseurs d\'exemple', '04 65 71 34 56', '3480', $jour( 128 ), 12, 3, 60, 'Visite toutes les six semaines. Dépannage compris, jour et nuit. L\'original est chez le syndic.' ),
		array( 'Assurance de l\'immeuble', 'Assurances d\'exemple', 'immeuble@assurance.example', '9850', $jour( 240 ), 12, 2, 60, 'Dégâts des eaux et bris de glace compris. À comparer tous les trois ans.' ),
		array( 'Déneigement de l\'allée et du parking', 'Entreprise d\'exemple', '04 65 71 45 67', '5200', $jour( 105 ), 0, 0, 30, 'Passage avant 7 h dès 10 cm de neige. Trois devis à demander avant l\'été.' ),
		array( 'Entretien de la chaufferie', 'Chauffage d\'exemple', '04 65 71 56 78', '4160', $jour( 300 ), 36, 3, 90, 'Contrôle des chaudières en octobre, réglage de nuit compris.' ),
	) : array() as $c ) {
		$ids[] = copro_noter_fiche( 'copro_contrat', 0, $c[0], $c[8], array( 'prestataire' => $c[1], 'contact' => $c[2], 'cout' => $c[3], 'echeance' => $c[4], 'renouvellement' => $c[5], 'preavis' => $c[6], 'rappel' => $c[7], 'exemple' => 1 ) );
	}
	// Décisions : titre, jours écoulés, par qui, précisions, vote, suivi par, état. Elles reprennent les articles d'exemple.
	foreach ( copro_reglage( 'decisions' ) ? array(
		array( 'Baisser d\'un degré le chauffage des parties communes', 15, 'conseil', 'L\'économie attendue est de 7 % sur la saison.', '6 pour', 'Le gardien', 'fait' ),
		array( 'Faire contrôler la toiture avant le printemps', 15, 'conseil', 'Deux entreprises sont à consulter. Le contrôle doit précéder l\'échafaudage de la façade.', '5 pour, 1 abstention', 'Le conseil', 'afaire' ),
		array( 'Demander l\'avis de tous sur un local à vélos plus petit', 15, 'conseil', 'Le premier projet prenait trop de place dans le local à skis.', '6 pour', 'Le conseil', 'encours' ),
		array( 'Rénover la façade sud', 322, 'assemblee', 'Budget voté : 260 000 € TTC. Le conseil choisit l\'entreprise parmi trois devis.', '5 860 pour, 1 240 contre, 550 abstentions (en tantièmes)', 'Le conseil', 'encours' ),
		array( 'Ne pas créer le local à vélos prévu dans le local à skis', 322, 'assemblee', 'Le conseil prépare une version plus petite.', '3 100 pour le projet, 3 900 contre, 650 abstentions (en tantièmes)', '', 'aucun' ),
	) : array() as $c ) {
		$ids[] = copro_noter_fiche( 'copro_decision', 0, $c[0], $c[3], array( 'jour' => $jour( -$c[1] ), 'par' => $c[2], 'vote' => $c[4], 'responsable' => $c[5], 'etat' => $c[6], 'exemple' => 1 ) );
	}
	return count( array_filter( $ids ) );
}

/** Supprime les contenus marqués comme exemples. Renvoie leur nombre. */
function copro_supprimer_exemples( $types ) {
	$ids = get_posts( array( 'post_type' => $types, 'post_status' => 'any', 'meta_key' => '_copro_exemple', 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $ids as $id ) {
		'attachment' === get_post_type( $id ) ? wp_delete_attachment( $id, true ) : wp_delete_post( $id, true );
	}
	return count( $ids );
}

function copro_retirer_exemples() {
	copro_retirer_visuels();
	$r = (array) get_option( 'copro_reglages', array() );
	if ( ! empty( $r['demo'] ) ) {
		$r['demo'] = 0;
		update_option( 'copro_reglages', $r );
		copro_montrer_coordonnees();
	}
	return copro_supprimer_exemples( array_merge( copro_types_exemples(), array( 'attachment' ) ) );
}

/** Remet les coordonnées du site partout où elles s'affichent. Une page légale retouchée à la main n'est pas modifiée. */
function copro_montrer_coordonnees() {
	update_option( 'blogdescription', copro_coordonnee( 'lieu' ) );
	set_theme_mod( 'mail', copro_coordonnee( 'mail' ) );
	foreach ( array( 'mentions-legales' => copro_texte_mentions(), 'politique-de-confidentialite' => copro_texte_confidentialite() ) as $slug => $texte ) {
		$p = get_page_by_path( $slug );
		if ( $p && get_post_meta( $p->ID, '_copro_texte', true ) === md5( $p->post_content ) ) {
			wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_content' => $texte ) ) );
			update_post_meta( $p->ID, '_copro_texte', md5( get_post( $p->ID )->post_content ) );
		}
	}
}
