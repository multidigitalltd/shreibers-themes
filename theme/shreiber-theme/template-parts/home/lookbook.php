<?php
/**
 * Homepage section: images with product points on them.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

$shreiber_items = array_filter( $args['items'], static fn( $item ) => (bool) wp_get_attachment_image_src( $item['image'], 'full' ) );
if ( ! $shreiber_items ) {
	return;
}
?>
<section class="section container">
	<?php shreiber_section_heading( $args['title'], $args['url'] ); ?>
	<ul class="lookbook<?php echo 7 === count( $shreiber_items ) ? ' lookbook--seven' : ''; ?>" role="list">
		<?php
		foreach ( $shreiber_items as $shreiber_item ) :
			$shreiber_src = wp_get_attachment_image_src( $shreiber_item['image'], 'full' );
			?>
			<li class="look">
				<div class="look__stage" style="--ratio:<?php echo esc_attr( (string) round( $shreiber_src[1] / max( 1, $shreiber_src[2] ), 4 ) ); ?>">
					<?php
					shreiber_image( $shreiber_item['image'], 'look__image', '(max-width: 767px) 90vw, 40vw', $shreiber_item['alt'] );
					foreach ( $shreiber_item['spots'] as $shreiber_spot ) :
						$shreiber_product = function_exists( 'wc_get_product' ) ? wc_get_product( $shreiber_spot['product'] ) : null;
						if ( ! $shreiber_product || ! $shreiber_product->is_visible() ) {
							continue;
						}
						?>
						<a class="spot<?php echo $shreiber_spot['x'] < 35 ? ' spot--left' : ( $shreiber_spot['x'] > 65 ? ' spot--right' : '' ); ?><?php echo isset( $shreiber_spot['mx'], $shreiber_spot['my'] ) ? ' spot--phone' : ''; ?>" href="<?php echo esc_url( $shreiber_product->get_permalink() ); ?>" style="left:<?php echo esc_attr( (string) $shreiber_spot['x'] ); ?>%;top:<?php echo esc_attr( (string) $shreiber_spot['y'] ); ?>%<?php echo isset( $shreiber_spot['mx'], $shreiber_spot['my'] ) ? ';--mx:' . esc_attr( (string) $shreiber_spot['mx'] ) . ';--my:' . esc_attr( (string) $shreiber_spot['my'] ) : ''; ?>">
							<span class="spot__label"><?php echo esc_html( $shreiber_product->get_name() ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
