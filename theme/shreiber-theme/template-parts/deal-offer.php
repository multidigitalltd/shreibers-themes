<?php
/**
 * An open deal in the cart, with products that complete it.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

$shreiber_link = shreiber_deal_url( $args['deal'] );
?>
<div class="offer">
	<p class="offer__text"><?php echo esc_html( $args['message'] ); ?>
		<?php if ( '' !== $shreiber_link ) : ?>
			<a href="<?php echo esc_url( $shreiber_link ); ?>"><?php echo esc_html( shreiber_deal_has_choice( $args['deal'] ) ? __( 'לכל המבחר', 'shreiber-theme' ) : __( 'לכל מוצרי המבצע', 'shreiber-theme' ) ); ?></a>
		<?php endif; ?>
	</p>
	<?php if ( $args['products'] ) : ?>
		<ul class="offer__products" role="list">
			<?php
			foreach ( $args['products'] as $shreiber_product ) :
				$shreiber_options = shreiber_choice_options( $args['deal'], $shreiber_product );
				if ( ! $shreiber_options ) {
					continue;
				}
				$shreiber_name = $shreiber_product->get_name();
				$shreiber_id   = $shreiber_product->get_id();
				?>
				<li class="offer__product">
					<?php echo $shreiber_product->get_image( 'woocommerce_gallery_thumbnail', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce image markup. ?>
					<a href="<?php echo esc_url( $shreiber_product->get_permalink() ); ?>"><?php echo esc_html( $shreiber_name ); ?></a>
					<?php if ( isset( $shreiber_options[0] ) ) : ?>
						<?php /* translators: %s: product name. */ ?>
						<a class="offer__choose" href="<?php echo esc_url( $shreiber_product->get_permalink() ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'לבחירה: %s', 'shreiber-theme' ), $shreiber_name ) ); ?>"><?php esc_html_e( 'לבחירה', 'shreiber-theme' ); ?></a>
				</li>
						<?php
						continue;
					endif;
					?>
					<?php if ( ! isset( $shreiber_options[ $shreiber_id ] ) ) : ?>
						<?php /* translators: %s: product name. */ ?>
						<select form="shreiber-choice" name="choice[<?php echo absint( $shreiber_id ); ?>]" aria-label="<?php echo esc_attr( sprintf( __( 'אפשרויות של %s', 'shreiber-theme' ), $shreiber_name ) ); ?>">
							<option value=""><?php echo esc_html( shreiber_choice_prompt( $shreiber_product ) ); ?></option>
							<?php foreach ( $shreiber_options as $shreiber_value => $shreiber_label ) : ?>
								<option value="<?php echo absint( $shreiber_value ); ?>"><?php echo esc_html( $shreiber_label ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
					<?php /* translators: %s: product name. */ ?>
					<button class="button" form="shreiber-choice" name="shreiber_choice" value="<?php echo absint( $shreiber_id ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'הוספה לסל: %s', 'shreiber-theme' ), $shreiber_name ) ); ?>"><?php esc_html_e( 'הוספה לסל', 'shreiber-theme' ); ?></button>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>
