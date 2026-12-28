<?php
defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
<main id="contenu" class="w"><div class="lecture"><h1><?php the_title(); ?></h1><div class="corps agrandir"><?php the_content(); ?></div><?php
	if ( ! is_page( array( 'contact', 'mentions-legales', 'politique-de-confidentialite' ) ) ) {
		echo calme_question();
	}
	?></div></main>
	<?php
endwhile;
get_footer();
