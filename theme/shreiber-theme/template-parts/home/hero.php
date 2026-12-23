<?php
/**
 * Homepage section: main banner. Several banners become a carousel without autoplay.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

$shreiber_banners = shreiber_active_banners( $args['items'] );
if ( ! $shreiber_banners ) {
	return;
}
?>
<section class="hero" data-carousel aria-label="<?php esc_attr_e( 'באנר ראשי', 'shreiber-theme' ); ?>">
	<ul class="hero__track" data-track role="list">
		<?php
		foreach ( $shreiber_banners as $shreiber_index => $shreiber_banner ) :
			$shreiber_tag    = '' === $shreiber_banner['url'] ? 'div' : 'a';
			$shreiber_mobile = wp_get_attachment_image_src( $shreiber_banner['image_mobile'], 'large' );
			$shreiber_alt    = '' !== $shreiber_banner['alt'] ? $shreiber_banner['alt'] : __( 'לפרטים נוספים', 'shreiber-theme' );
			?>
			<li>
				<<?php echo esc_attr( $shreiber_tag ); ?><?php echo 'a' === $shreiber_tag ? ' href="' . esc_url( shreiber_url( $shreiber_banner['url'] ) ) . '"' : ''; ?>>
					<picture>
						<?php if ( $shreiber_mobile ) : ?>
							<source media="(max-width: 767px)" srcset="<?php echo esc_url( $shreiber_mobile[0] ); ?>" width="<?php echo absint( $shreiber_mobile[1] ); ?>" height="<?php echo absint( $shreiber_mobile[2] ); ?>">
						<?php endif; ?>
						<?php
						echo wp_get_attachment_image(
							$shreiber_banner['image'],
							'full',
							false,
							array(
								'class'         => 'hero__image',
								'alt'           => $shreiber_alt,
								'sizes'         => '100vw',
								'loading'       => $shreiber_index ? 'lazy' : 'eager',
								'fetchpriority' => $shreiber_index ? 'auto' : 'high',
							)
						);
						?>
					</picture>
				</<?php echo esc_attr( $shreiber_tag ); ?>>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php shreiber_carousel_buttons(); ?>
</section>
