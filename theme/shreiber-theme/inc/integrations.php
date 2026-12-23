<?php
/**
 * Small adjustments to third-party plugins.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

// The header has its own club button, so SimplyClub's top bar stays off.
add_filter( 'simply_show_top_bar', '__return_false' );
