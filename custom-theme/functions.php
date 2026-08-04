<?php

defined( 'ABSPATH' ) || exit;

const PARTS                        = 'template-parts/parts';
const SECTIONS                     = 'template-parts/sections';

define( 'INC_DIR', dirname( __FILE__ ) . '/inc' );
define( 'FAVICON_DIR', get_stylesheet_directory_uri() . '/favicon' );
define( 'ASSETS_DIR', get_stylesheet_directory_uri() . '/assets' );
define( 'IMAGES_DIR', get_stylesheet_directory_uri() . '/assets/images/pages' );
define( 'SVG_DIR', get_stylesheet_directory_uri() . '/assets/svg' );
define( 'SVG_SYMBOLS', get_stylesheet_directory_uri() . '/assets/svg/icons/svg-symbols.svg' );

require_once INC_DIR . '/menu-creator.php';
require_once INC_DIR . '/enqueue-assets.php';

/**
 * Declare WooCommerce support
 */
add_action( 'after_setup_theme', function () {
	add_theme_support( 'woocommerce' );
} );


/**
 * Added SVG to list permitted for uploads files.
 */
add_filter('upload_mimes', 'svg_upload_allow');

function svg_upload_allow($mimes)
{
	$mimes['svg'] = 'image/svg+xml';

	return $mimes;
}

/**
 * Remove auto p on CF7
 */

add_filter('wpcf7_autop_or_not', '__return_false');

/**
 * Show product and categories WooCommerce on menu
 */

add_action( 'init', function () {
	global $wp_post_types, $wp_taxonomies;

	if ( isset( $wp_post_types['product'] ) ) {
		$wp_post_types['product']->show_in_nav_menus = true;
	}

	if ( isset( $wp_taxonomies['product_cat'] ) ) {
		$wp_taxonomies['product_cat']->show_in_nav_menus = true;
	}

	if ( isset( $wp_taxonomies['product_tag'] ) ) {
		$wp_taxonomies['product_tag']->show_in_nav_menus = true;
	}
}, 11 );