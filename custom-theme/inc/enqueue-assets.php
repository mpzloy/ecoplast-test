<?php
function connect_enqueue_scripts(): void {
	wp_enqueue_style( 'main', ASSETS_DIR . '/css/main.css' );
	wp_enqueue_script( 'main', ASSETS_DIR . '/js/main.js', [], false, true );

	if ( is_home() || is_front_page() ) {
		wp_enqueue_style( 'front-page', ASSETS_DIR . '/css/front-page.css' );
	}

	if ( is_page( 'contact-us' ) ) {
		wp_enqueue_style( 'contact-us', ASSETS_DIR . '/css/contact-us.css' );
	}

	if ( is_404() ) {
		wp_enqueue_style( 'page-404', ASSETS_DIR . '/css/page-404.css' );
	}
}

add_action( 'wp_enqueue_scripts', 'connect_enqueue_scripts' );
