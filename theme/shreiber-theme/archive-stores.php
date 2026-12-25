<?php
/**
 * All stores, by city. The page of one city has the same layout.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

$shreiber_city   = is_tax() ? get_queried_object() : null;
$shreiber_groups = array();
foreach ( wp_list_pluck( $wp_query->posts, 'ID' ) as $shreiber_id ) {
	$shreiber_groups[ $shreiber_city->name ?? shreiber_store( $shreiber_id )['city'] ][] = $shreiber_id;
}
ksort( $shreiber_groups );
// Stores without a city close the page.
if ( isset( $shreiber_groups[''] ) ) {
	$shreiber_rest = $shreiber_groups[''];
	unset( $shreiber_groups[''] );
	$shreiber_groups[ __( 'חנויות נוספות', 'shreiber-theme' ) ] = $shreiber_rest;
}
$shreiber_cities = array_keys( $shreiber_groups );

get_header();
?>
<div class="container entry">
	<h1>
		<?php
		/* translators: %s: city. */
		echo esc_html( $shreiber_city ? sprintf( __( 'חנויות ב%s', 'shreiber-theme' ), $shreiber_city->name ) : __( 'חנויות', 'shreiber-theme' ) );
		?>
	</h1>
	<?php if ( $shreiber_city ) : ?>
		<p><a href="<?php echo esc_url( get_post_type_archive_link( SHREIBER_STORE ) ); ?>"><?php esc_html_e( 'לכל החנויות', 'shreiber-theme' ); ?></a></p>
	<?php elseif ( count( $shreiber_cities ) > 1 ) : ?>
		<nav aria-label="<?php esc_attr_e( 'בחירת עיר', 'shreiber-theme' ); ?>">
			<ul class="cities" role="list">
				<?php foreach ( $shreiber_cities as $shreiber_index => $shreiber_name ) : ?>
					<li><a href="#city-<?php echo absint( $shreiber_index ); ?>"><?php echo esc_html( $shreiber_name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>
	<?php foreach ( $shreiber_cities as $shreiber_index => $shreiber_name ) : ?>
		<?php if ( ! $shreiber_city ) : ?>
			<h2 id="city-<?php echo absint( $shreiber_index ); ?>"><?php echo esc_html( $shreiber_name ); ?></h2>
		<?php endif; ?>
		<?php shreiber_store_cards( $shreiber_groups[ $shreiber_name ], $shreiber_city ? 'h2' : 'h3' ); ?>
	<?php endforeach; ?>
	<?php if ( ! $shreiber_groups ) : ?>
		<p><?php esc_html_e( 'לא נמצאו חנויות.', 'shreiber-theme' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
