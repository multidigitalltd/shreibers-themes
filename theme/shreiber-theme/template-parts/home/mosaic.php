<?php
/**
 * Homepage section: advantages and images.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

if ( ! $args['items'] ) {
	return;
}
?>
<section class="section container">
	<ul class="mosaic<?php echo 8 === count( $args['items'] ) ? ' mosaic--eight' : ''; ?>" role="list">
		<?php
		foreach ( $args['items'] as $shreiber_item ) :
			$shreiber_tag = '' === $shreiber_item['url'] ? 'div' : 'a';
			?>
			<li class="mosaic__item">
				<<?php echo esc_attr( $shreiber_tag ); ?> class="mosaic__box"<?php echo 'a' === $shreiber_tag ? ' href="' . esc_url( shreiber_url( $shreiber_item['url'] ) ) . '"' : ''; ?>>
					<?php
					if ( $shreiber_item['image'] ) {
						shreiber_image( $shreiber_item['image'], 'mosaic__image', '(max-width: 767px) 60vw, 540px', $shreiber_item['title'] );
					} else {
						echo '<span class="mosaic__title">' . esc_html( $shreiber_item['title'] ) . '</span>';
					}
					?>
				</<?php echo esc_attr( $shreiber_tag ); ?>>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
