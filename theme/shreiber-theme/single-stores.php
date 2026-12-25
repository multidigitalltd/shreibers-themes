<?php
/**
 * One store.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'container entry entry--text' ); ?>>
		<h1><?php the_title(); ?></h1>
		<div class="store"><?php shreiber_store_details( shreiber_store( get_the_ID() ) ); ?></div>
		<p><a href="<?php echo esc_url( get_post_type_archive_link( SHREIBER_STORE ) ); ?>"><?php esc_html_e( 'לכל החנויות', 'shreiber-theme' ); ?></a></p>
	</article>
	<?php
endwhile;
get_footer();
