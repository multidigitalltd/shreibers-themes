<?php
/**
 * Product gallery.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

$shreiber_product = $args['product'];
$shreiber_images  = array_values( array_unique( array_filter( array_merge( array( (int) $shreiber_product->get_image_id() ), $shreiber_product->get_gallery_image_ids() ), 'wp_attachment_is_image' ) ) );
_prime_post_caches( $shreiber_images, false );
$shreiber_total = count( $shreiber_images );
?>
<div class="gallery" data-gallery>
	<div class="gallery__labels">
		<?php do_action( 'shreiber_card_labels', $shreiber_product ); ?>
	</div>
	<?php if ( ! $shreiber_total ) : ?>
		<?php echo wc_placeholder_img( 'woocommerce_single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce markup. ?>
	<?php endif; ?>
	<ul class="gallery__track" role="list" data-gallery-track>
		<?php foreach ( $shreiber_images as $shreiber_index => $shreiber_image ) : ?>
			<li>
				<a href="<?php echo esc_url( wp_get_attachment_image_url( $shreiber_image, 'full' ) ); ?>" data-zoom>
					<?php
					$shreiber_alt = trim( (string) get_post_meta( $shreiber_image, '_wp_attachment_image_alt', true ) );
					echo wp_get_attachment_image(
						$shreiber_image,
						'woocommerce_single',
						false,
						array(
							'class'         => 'gallery__image',
							'alt'           => $shreiber_index && '' !== $shreiber_alt ? $shreiber_alt : $shreiber_product->get_name() . ( $shreiber_index ? ' ' . ( $shreiber_index + 1 ) : '' ),
							'sizes'         => '(max-width: 1024px) 92vw, 520px',
							'loading'       => $shreiber_index ? 'lazy' : 'eager',
							'fetchpriority' => $shreiber_index ? 'auto' : 'high',
						)
					);
					?>
					<span class="gallery__zoom"><?php shreiber_icon( 'search', 18 ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( 'הגדלת התמונה', 'shreiber-theme' ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $shreiber_total > 1 ) : ?>
		<ul class="gallery__thumbs" role="list">
			<?php foreach ( $shreiber_images as $shreiber_index => $shreiber_image ) : ?>
				<li>
					<?php /* translators: 1: image number, 2: number of images. */ ?>
					<button type="button" data-thumb="<?php echo absint( $shreiber_index ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'תמונה %1$d מתוך %2$d', 'shreiber-theme' ), $shreiber_index + 1, $shreiber_total ) ); ?>"<?php echo $shreiber_index ? '' : ' aria-current="true"'; ?>>
						<?php echo wp_get_attachment_image( $shreiber_image, 'woocommerce_gallery_thumbnail', false, array( 'alt' => '' ) ); ?>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<dialog class="zoom" data-zoom-dialog aria-label="<?php esc_attr_e( 'תמונה מוגדלת', 'shreiber-theme' ); ?>">
		<img src="data:," alt="" data-zoom-image>
		<button type="button" class="zoom__close" data-zoom-close aria-label="<?php esc_attr_e( 'סגירה', 'shreiber-theme' ); ?>"><?php shreiber_icon( 'close', 24 ); ?></button>
		<?php if ( $shreiber_total > 1 ) : ?>
			<?php shreiber_carousel_buttons(); ?>
		<?php endif; ?>
	</dialog>
</div>
