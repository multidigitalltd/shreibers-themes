<?php
/**
 * Archives, blog and search results.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container">
	<h1>
		<?php
		if ( is_search() ) {
			/* translators: %s: search phrase. */
			printf( esc_html__( 'תוצאות חיפוש: %s', 'shreiber-theme' ), esc_html( get_search_query( false ) ) );
		} elseif ( is_archive() ) {
			echo wp_kses_post( get_the_archive_title() );
		} else {
			esc_html_e( 'המגזין', 'shreiber-theme' );
		}
		?>
	</h1>
	<?php if ( have_posts() ) : ?>
		<ul class="post-list" role="list">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<li>
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php the_excerpt(); ?>
				</li>
			<?php endwhile; ?>
		</ul>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'לא נמצאו תוצאות.', 'shreiber-theme' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
