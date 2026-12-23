<?php
/**
 * Offer to renew a club membership, inside SimplyClub's box.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

$shreiber_ended = 'expired' === $args['state'];
?>
<section class="club-renewal__box" aria-label="<?php esc_attr_e( 'חידוש חברות במועדון', 'shreiber-theme' ); ?>">
	<?php if ( '' !== $args['cart'] ) : ?>
		<p><strong><?php echo esc_html( 'renew' === $args['cart'] ? __( 'חידוש החברות במועדון יתבצע אחרי התשלום.', 'shreiber-theme' ) : __( 'ההצטרפות למועדון תתבצע אחרי התשלום.', 'shreiber-theme' ) ); ?></strong></p>
		<p class="club-renewal__small"><?php esc_html_e( 'הנקודות שצברת לא נמחקו, אבל אפשר לממש אותן רק כשהחברות פעילה.', 'shreiber-theme' ); ?></p>
	<?php else : ?>
		<?php if ( $shreiber_ended ) : ?>
			<p><strong><?php esc_html_e( 'תוקף החברות שלך במועדון הסתיים', 'shreiber-theme' ); ?></strong></p>
			<p><?php esc_html_e( 'אפשר לחדש אותה לשנה נוספת יחד עם ההזמנה.', 'shreiber-theme' ); ?></p>
		<?php else : ?>
			<details>
				<summary><?php esc_html_e( 'חידוש חברות במועדון:', 'shreiber-theme' ); ?> <?php echo wp_kses_post( $args['price'] ); ?></summary>
			<?php if ( 'active' === $args['state'] ) : ?>
				<?php /* translators: %s: date. */ ?>
				<p><?php echo esc_html( sprintf( __( 'החברות שלך בתוקף עד %s. חידוש כאן הוא רכישה נוספת, ולא דרישת תשלום.', 'shreiber-theme' ), wp_date( 'd.m.Y', $args['expiry'] ) ) ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'לא ידוע לנו שתוקף החברות הסתיים. כדאי להוסיף חידוש רק אם רוצים לרכוש אותו.', 'shreiber-theme' ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( $args['buyable'] ) : ?>
			<button type="button" class="club-renewal__button" data-club-renew<?php echo $shreiber_ended ? '' : ' data-ask'; ?>><?php esc_html_e( 'הוספת חידוש לשנה לסל:', 'shreiber-theme' ); ?> <?php echo wp_kses_post( $args['price'] ); ?></button>
			<p class="club-renewal__small"><?php esc_html_e( 'החיוב מתבצע רק בהשלמת ההזמנה. מימוש נקודות והטבות כפוף לאישור המועדון.', 'shreiber-theme' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'חידוש החברות לא זמין כרגע לרכישה. אפשר לפנות לשירות הלקוחות.', 'shreiber-theme' ); ?></p>
		<?php endif; ?>
		<?php if ( ! $shreiber_ended ) : ?>
			</details>
		<?php endif; ?>
	<?php endif; ?>
	<p class="club-renewal__message" role="status" data-club-message></p>
</section>
