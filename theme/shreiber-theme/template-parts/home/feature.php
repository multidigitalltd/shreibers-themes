<?php
/**
 * Homepage section: a large image beside a product image and text.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

$shreiber_link = shreiber_url( $args['url'] );
?>
<section class="section container feature">
	<?php shreiber_image( $args['image'], 'feature__image', '(max-width: 767px) 100vw, 640px' ); ?>
	<div class="feature__side">
		<div class="feature__stage">
			<?php
			shreiber_image( $args['pattern'], 'feature__pattern', '(max-width: 767px) 100vw, 640px' );
			shreiber_image( $args['product'], 'feature__product', '(max-width: 767px) 50vw, 317px' );
			?>
		</div>
		<div class="feature__text">
			<h2 class="feature__title">
				<?php if ( '' !== $shreiber_link ) : ?>
					<a class="feature__link" href="<?php echo esc_url( $shreiber_link ); ?>"><?php echo esc_html( $args['title'] ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $args['title'] ); ?>
				<?php endif; ?>
			</h2>
			<p><?php echo nl2br( esc_html( $args['text'] ) ); ?></p>
		</div>
	</div>
</section>
