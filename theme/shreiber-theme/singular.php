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
	$shreiber_flow = class_exists( 'WooCommerce' ) && shreiber_is_wc_flow();
	$shreiber_text = ! $shreiber_flow && ! has_shortcode( $post->post_content, 'shreiber_form' ) && ! has_shortcode( $post->post_content, 'shreiber_stores' ) && ! has_block( 'group' ) && ! has_block( 'columns' ) && ! has_shortcode( $post->post_content, 'products' );
	?>
	<article <?php post_class( 'container entry' . ( $shreiber_text ? ' entry--text' : '' ) ); ?>>
		<?php
		if ( $shreiber_flow && shreiber_is_checkout_form() ) {
			shreiber_checkout_head();
		} elseif ( $shreiber_flow && is_cart() ) {
			shreiber_cart_head();
		} else {
			the_title( '<h1>', '</h1>' );
		}
		if ( is_singular( 'post' ) ) {
			echo '<p class="entry__date"><time datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . esc_html( get_the_date() ) . '</time> · ' . esc_html( shreiber_reading_time( get_the_ID() ) ) . '</p>';
			the_post_thumbnail(
				'large',
				array(
					'class' => 'entry__image',
					'alt'   => '',
				)
			);
		}
		the_content();
		wp_link_pages();
		?>
	</article>
	<?php
	if ( is_singular( 'post' ) ) :
		$shreiber_more = get_posts(
			array(
				'numberposts'  => 3,
				'post__not_in' => array( get_the_ID() ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- One ID.
			)
		);
		if ( $shreiber_more ) :
			?>
			<section class="container more-posts">
				<h2><?php esc_html_e( 'עוד במגזין', 'shreiber-theme' ); ?></h2>
				<ul class="post-list" role="list"><?php array_map( static fn( $item ) => shreiber_post_card( $item, 'h3' ), $shreiber_more ); ?></ul>
			</section>
			<?php
		endif;
	endif;
endwhile;
get_footer();
