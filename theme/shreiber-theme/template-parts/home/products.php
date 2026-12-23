<?php
/**
 * Homepage section: a row or grid of products.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

$shreiber_products = function_exists( 'wc_get_products' ) ? shreiber_section_products( $args ) : array();
if ( ! $shreiber_products ) {
	return;
}
?>
<section class="section container">
	<?php shreiber_section_heading( $args['title'], $args['url'] ); ?>
	<div class="carousel"<?php echo 'row' === $args['layout'] ? ' data-carousel' : ''; ?>>
		<ul class="products-<?php echo esc_attr( $args['layout'] ); ?>" data-track role="list">
			<?php
			foreach ( $shreiber_products as $shreiber_product ) {
				get_template_part( 'template-parts/product-card', null, array( 'product' => $shreiber_product ) );
			}
			?>
		</ul>
		<?php
		if ( 'row' === $args['layout'] ) {
			shreiber_carousel_buttons();
		}
		?>
	</div>
</section>
