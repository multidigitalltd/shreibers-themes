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
	<div class="container site-header__inner">
		<?php shreiber_logo(); ?>
	</div>
	<?php
	wp_nav_menu(
		array(
			'theme_location'       => 'primary',
			'container'            => 'nav',
			'container_class'      => 'site-nav container',
			'container_aria_label' => __( 'תפריט ראשי', 'shreiber-theme' ),
			'menu_class'           => 'site-nav__list',
			'depth'                => 1,
			'fallback_cb'          => false,
		)
	);
	?>
</header>
<main id="main" class="site-main" tabindex="-1">
