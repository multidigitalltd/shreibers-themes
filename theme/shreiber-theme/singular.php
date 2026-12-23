<?php
/**
 * Pages and posts.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'container entry' ); ?>>
		<h1><?php the_title(); ?></h1>
		<?php
		the_content();
		wp_link_pages();
		?>
	</article>
	<?php
endwhile;
get_footer();
