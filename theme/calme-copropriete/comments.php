<?php
defined( 'ABSPATH' ) || exit;
if ( post_password_required() ) {
	return;
}
$n = (int) get_comments_number();
?>
<section class="docs" id="comments"><h2><?php echo $n ? esc_html( calme_pluriel( $n, 'commentaire' ) ) : 'Commentaires'; ?></h2>
<?php if ( $n ) : ?>
<ol class="avis"><?php
	wp_list_comments( array(
		'style'    => 'ol',
		'type'     => 'comment',
		'callback' => function ( $c, $args, $niveau ) {
			echo '<li id="comment-' . (int) $c->comment_ID . '"><div id="div-comment-' . (int) $c->comment_ID . '"><span class="note"><strong>' . esc_html( get_comment_author( $c ) ) . '</strong>, ' . esc_html( get_comment_date( 'j F Y', $c ) ) . '</span>';
			if ( '0' === $c->comment_approved ) {
				echo '<p class="note">Votre commentaire attend d\'être validé.</p>';
			}
			comment_text( $c );
			comment_reply_link( array_merge( $args, array( 'add_below' => 'div-comment', 'depth' => $niveau, 'reply_text' => 'Répondre' ) ), $c );
			echo '</div>';
		},
	) );
	?></ol>
<?php the_comments_pagination( array( 'prev_text' => 'Commentaires précédents', 'next_text' => 'Commentaires suivants' ) ); ?>
<?php else : ?><p class="note">Aucun commentaire pour le moment.</p><?php endif; ?>
<?php
comment_form( array(
	'class_form'           => 'pile',
	'title_reply'          => 'Votre commentaire',
	'title_reply_to'       => 'Répondre à %s',
	'title_reply_before'   => '<h3 id="reply-title" class="comment-reply-title">',
	'cancel_reply_link'    => 'Annuler la réponse',
	'logged_in_as'         => '',
	'comment_notes_before' => '',
	'comment_field'        => '<label for="comment"><span class="aide">' . ( calme( 'menu_public' ) ? 'Il sera visible sur le site, avec votre nom.' : 'Il sera visible par les membres connectés, avec votre nom.' ) . '</span><textarea id="comment" name="comment" rows="5" maxlength="65525" required aria-label="Votre commentaire"></textarea></label>',
	'class_submit'         => 'btn',
	'label_submit'         => 'Publier le commentaire',
) );
?>
</section>
