<?php
/**
 * Product card, used in every product list.
 *
 * WooCommerce's list hooks run here too, for the measurement and label plugins that use them.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, WordPress.WP.GlobalVariablesOverride.Prohibited -- WooCommerce hooks, and the global product they read. It is restored below.
$shreiber_product   = $args['product'];
$shreiber_before    = $GLOBALS['product'] ?? null;
$shreiber_link      = $shreiber_product->get_permalink();
$shreiber_gallery   = $shreiber_product->get_gallery_image_ids();
$shreiber_hover     = $shreiber_gallery ? wp_get_attachment_image_url( $shreiber_gallery[0], 'woocommerce_thumbnail' ) : '';
$GLOBALS['product'] = $shreiber_product;
?>
<li class="card product post-<?php echo absint( $shreiber_product->get_id() ); ?>">
	<?php do_action( 'woocommerce_before_shop_loop_item' ); ?>
	<a class="card__media" href="<?php echo esc_url( $shreiber_link ); ?>" tabindex="-1" aria-hidden="true"<?php echo $shreiber_hover ? ' data-hover="' . esc_url( $shreiber_hover ) . '"' : ''; ?>>
		<?php
		do_action( 'woocommerce_before_shop_loop_item_title' );
		/**
		 * Prints labels on the product image.
		 *
		 * @param WC_Product $product Product.
		 */
		do_action( 'shreiber_card_labels', $shreiber_product );
		echo '<span class="card__frame">';
		echo $shreiber_product->get_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce image markup.
			'woocommerce_thumbnail',
			array(
				'class'   => 'card__image',
				'alt'     => '',
				'sizes'   => '(max-width: 767px) 45vw, 300px',
				'loading' => empty( $args['eager'] ) ? 'lazy' : 'eager',
			)
		);
		echo '</span>';
		shreiber_card_colors( $shreiber_product );
		?>
	</a>
	<h3 class="card__title"><a href="<?php echo esc_url( $shreiber_link ); ?>"><?php echo esc_html( $shreiber_product->get_name() ); ?></a></h3>
	<?php do_action( 'woocommerce_shop_loop_item_title' ); ?>
	<p class="card__price"><?php echo wp_kses_post( $shreiber_product->get_price_html() ); ?></p>
	<?php
	do_action( 'woocommerce_after_shop_loop_item_title' );
	do_action( 'woocommerce_after_shop_loop_item' );
	?>
</li>
<?php
$GLOBALS['product'] = $shreiber_before;
