<?php
/**
 * Product card, used in every product list.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

$shreiber_product = $args['product'];
$shreiber_link    = $shreiber_product->get_permalink();
?>
<li class="card">
	<a class="card__media" href="<?php echo esc_url( $shreiber_link ); ?>" tabindex="-1" aria-hidden="true">
		<?php
		/**
		 * Prints labels on the product image.
		 *
		 * @param WC_Product $product Product.
		 */
		do_action( 'shreiber_card_labels', $shreiber_product );
		echo $shreiber_product->get_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce image markup.
			'woocommerce_thumbnail',
			array(
				'class'   => 'card__image',
				'alt'     => '',
				'sizes'   => '(max-width: 767px) 45vw, 240px',
				'loading' => 'lazy',
			)
		);
		?>
	</a>
	<h3 class="card__title"><a href="<?php echo esc_url( $shreiber_link ); ?>"><?php echo esc_html( $shreiber_product->get_name() ); ?></a></h3>
	<p class="card__price"><?php echo wp_kses_post( $shreiber_product->get_price_html() ); ?></p>
</li>
