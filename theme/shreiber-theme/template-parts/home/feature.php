<?php
/**
 * Homepage section: a large image beside product images and text.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

$shreiber_link   = shreiber_url( $args['url'] );
$shreiber_slides = array_merge(
	array(
		array(
			'image' => $args['product'],
			'title' => $args['title'],
			'url'   => $args['url'],
		),
	),
	$args['slides'] ?? array()
);
$shreiber_slides = array_filter( $shreiber_slides, static fn( $slide ) => (bool) $slide['image'] );
$shreiber_many   = count( $shreiber_slides ) > 1;
?>
<section class="section container feature">
	<?php shreiber_image( $args['image'], 'feature__image', '(max-width: 767px) 90vw, 45vw' ); ?>
	<div class="feature__side">
		<div class="feature__stage">
			<?php shreiber_image( $args['pattern'], 'feature__pattern', '(max-width: 767px) 90vw, 45vw' ); ?>
			<div class="feature__slides"<?php echo $shreiber_many ? ' data-carousel="loop"' : ''; ?>>
				<ul class="feature__track" data-track role="list">
					<?php foreach ( $shreiber_slides as $shreiber_slide ) : ?>
						<li>
							<?php
							$shreiber_url = '' !== $shreiber_slide['url'] ? shreiber_url( $shreiber_slide['url'] ) : $shreiber_link;
							if ( '' !== $shreiber_url ) {
								echo '<a href="' . esc_url( $shreiber_url ) . '" tabindex="-1" aria-hidden="true">';
							}
							shreiber_image( $shreiber_slide['image'], 'feature__product', '(max-width: 767px) 50vw, 26vw' );
							if ( '' !== $shreiber_url ) {
								echo '</a>';
							}
							?>
						</li>
					<?php endforeach; ?>
				</ul>
				<?php
				if ( $shreiber_many ) {
					shreiber_carousel_buttons( 46 );
				}
				?>
			</div>
		</div>
		<div class="feature__text">
			<h2 class="feature__title">
				<?php if ( '' !== $shreiber_link ) : ?>
					<a href="<?php echo esc_url( $shreiber_link ); ?>"><?php echo esc_html( $args['title'] ); ?></a>
				<?php else : ?>
					<?php echo esc_html( $args['title'] ); ?>
				<?php endif; ?>
			</h2>
			<p><?php echo nl2br( esc_html( $args['text'] ) ); ?></p>
		</div>
	</div>
</section>
