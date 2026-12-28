<?php
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
?>
<main id="contenu" class="w"><div class="lecture monprofil"><h1 class="screen-reader-text"><?php the_title(); ?></h1><?php the_content(); ?></div></main>
<?php
get_footer();
