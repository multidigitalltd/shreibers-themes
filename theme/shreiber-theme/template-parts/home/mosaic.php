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
$shreiber_eight = 8 === count( $args['items'] );
// How each of the eight boxes comes in.
$shreiber_enter = array( '', '', '', 'right', 'zoom', 'left', 'up', 'left' );
?>
<section class="section container section--mosaic">
	<ul class="mosaic<?php echo $shreiber_eight ? ' mosaic--eight' : ''; ?>" role="list">
		<?php
		foreach ( $args['items'] as $shreiber_index => $shreiber_item ) :
			$shreiber_tag    = '' === $shreiber_item['url'] ? 'div' : 'a';
			$shreiber_extra  = $shreiber_item['extra'] ?? 'none';
			$shreiber_script = $shreiber_item['script'] ?? '';
			?>
			<li class="mosaic__item mosaic__item--<?php echo esc_attr( $shreiber_extra ); ?>"<?php echo $shreiber_eight && $shreiber_enter[ $shreiber_index ] ? ' data-enter="' . esc_attr( $shreiber_enter[ $shreiber_index ] ) . '"' : ''; ?>>
				<<?php echo esc_attr( $shreiber_tag ); ?> class="mosaic__box<?php echo $shreiber_item['image'] ? ' mosaic__box--image' : ''; ?>"<?php echo 'a' === $shreiber_tag ? ' href="' . esc_url( shreiber_url( $shreiber_item['url'] ) ) . '"' : ''; ?>>
					<?php
					if ( $shreiber_item['image'] ) {
						shreiber_image( $shreiber_item['image'], 'mosaic__image', '(max-width: 767px) 120vw, 42vw', $shreiber_item['title'] );
					} else {
						if ( '' !== $shreiber_script ) {
							echo '<span class="mosaic__script"' . ( 'heart' === $shreiber_extra ? ' data-enter="left"' : '' ) . ' data-script="' . esc_attr( $shreiber_script ) . '" aria-hidden="true"></span>';
						}
						echo '<span class="mosaic__title">' . esc_html( $shreiber_item['title'] ) . '</span>';
					}
					?>
				</<?php echo esc_attr( $shreiber_tag ); ?>>
				<?php if ( 'heart' === $shreiber_extra ) : ?>
					<svg class="mosaic__extra" data-enter="zoom" viewBox="0 0 234 84" aria-hidden="true" focusable="false"><rect width="234" height="84" rx="24" fill="#dce7ce"/><path d="M89.600 33.700c0 14.100 11.200 21.700 19.400 28.400 2.900 2.400 5.700 4.600 8.500 4.600s5.600-2.200 8.500-4.600c8.200-6.700 19.400-14.300 19.400-28.400 0-14-15.300-24-27.900-10.500-12.600-13.500-27.900-3.500-27.900 10.500Z" fill="#284835"/></svg>
				<?php elseif ( str_starts_with( $shreiber_extra, 'ring' ) ) : ?>
					<span class="mosaic__extra" data-enter="zoom" aria-hidden="true"></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
