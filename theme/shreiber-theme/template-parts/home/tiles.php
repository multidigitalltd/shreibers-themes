<?php
/**
 * Homepage section: category tiles.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

if ( ! $args['items'] ) {
	return;
}
?>
<section class="section container section--tiles">
	<?php shreiber_section_heading( $args['title'] ); ?>
	<ul class="tiles" role="list">
		<?php foreach ( $args['items'] as $shreiber_index => $shreiber_tile ) : ?>
			<li>
				<a class="tile" href="<?php echo esc_url( shreiber_url( $shreiber_tile['url'] ) ); ?>" style="--size:<?php echo absint( $shreiber_tile['size'] ?? 45 ); ?>%">
					<?php
					$shreiber_soon = ! empty( $args['first'] ) && $shreiber_index < 4;
					shreiber_image( $shreiber_tile['pattern'], 'tile__pattern', '(max-width: 767px) 45vw, 30vw', '', $shreiber_soon );
					shreiber_image( $shreiber_tile['image'], 'tile__image', '(max-width: 767px) 23vw, 17vw', '', $shreiber_soon );
					?>
					<span class="tile__title" data-enter="zoom"><?php echo esc_html( $shreiber_tile['title'] ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
