<?php
/**
 * Site header.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'דלג לתוכן', 'shreiber-theme' ); ?></a>
<header class="site-header">
	<?php if ( '' !== shreiber_option( 'topbar_text' ) ) : ?>
		<p class="topbar">
			<?php if ( '' !== shreiber_option( 'topbar_url' ) ) : ?>
				<a href="<?php echo esc_url( shreiber_url( shreiber_option( 'topbar_url' ) ) ); ?>"><?php echo esc_html( shreiber_option( 'topbar_text' ) ); ?></a>
			<?php else : ?>
				<?php echo esc_html( shreiber_option( 'topbar_text' ) ); ?>
			<?php endif; ?>
		</p>
	<?php endif; ?>
	<div class="container masthead">
		<?php shreiber_logo(); ?>
		<form class="search" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>"
			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
				data-live-search="<?php echo esc_url( rest_url( 'shreiber/v1/search' ) ); ?>"
				data-category="<?php esc_attr_e( 'קטגוריה:', 'shreiber-theme' ); ?>"
				data-all="<?php esc_attr_e( 'לכל התוצאות', 'shreiber-theme' ); ?>"
				data-none="<?php esc_attr_e( 'לא נמצאו מוצרים.', 'shreiber-theme' ); ?>"
				data-found="<?php esc_attr_e( 'תוצאות. מעבר ביניהן בחץ למטה.', 'shreiber-theme' ); ?>"
			<?php endif; ?>
		>
			<label class="screen-reader-text" for="site-search"><?php esc_html_e( 'חיפוש לפי מוצר', 'shreiber-theme' ); ?></label>
			<input class="search__input" id="site-search" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php esc_attr_e( 'חיפוש לפי מוצר', 'shreiber-theme' ); ?>" autocomplete="off" required>
			<input type="hidden" name="post_type" value="product">
			<ul class="live" role="list" data-search-results hidden></ul>
			<span class="screen-reader-text" role="status" data-search-status></span>
			<button class="search__submit" type="submit" aria-label="<?php esc_attr_e( 'חיפוש', 'shreiber-theme' ); ?>"><?php shreiber_icon( 'search', 22 ); ?></button>
		</form>
		<?php // SimplyClub opens its sign-in popup from #clubcta. Without it the link leads to the club page. ?>
		<a class="club" id="clubcta" href="<?php echo esc_url( shreiber_url( shreiber_option( 'club_url' ) ) ); ?>"><?php echo esc_html( shreiber_option( 'club_text' ) ); ?></a>
		<div class="masthead__icons">
			<?php if ( '' !== shreiber_phone_href() ) : ?>
				<a class="round" href="<?php echo esc_url( shreiber_phone_href(), array( 'tel' ) ); ?>">
					<?php shreiber_icon( 'phone', 25 ); ?>
					<span class="screen-reader-text"><?php echo esc_html( __( 'חיוג אלינו:', 'shreiber-theme' ) . ' ' . shreiber_option( 'phone' ) ); ?></span>
				</a>
			<?php endif; ?>
			<?php if ( function_exists( 'wc_get_cart_url' ) ) : ?>
				<a class="round" href="<?php echo esc_url( wc_get_cart_url() ); ?>"<?php echo shreiber_has_side_cart() ? ' data-open-cart' : ''; ?>>
					<?php shreiber_icon( 'cart', 25 ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'סל הקניות', 'shreiber-theme' ); ?></span>
					<span class="round__count" data-cart-count="<?php echo esc_url( rest_url( 'wc/store/v1/cart' ) ); ?>" hidden></span>
				</a>
			<?php endif; ?>
		</div>
		<button class="burger" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="<?php esc_attr_e( 'תפריט', 'shreiber-theme' ); ?>" data-burger><?php shreiber_icon( 'menu', 28 ); ?></button>
	</div>
	<?php shreiber_primary_menu(); ?>
</header>
<main id="main" class="site-main" tabindex="-1">
