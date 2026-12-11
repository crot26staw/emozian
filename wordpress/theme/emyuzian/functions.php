<?php
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/content.php';
require_once __DIR__ . '/inc/lead-messengers.php';
if ( is_admin() ) {
    require_once __DIR__ . '/inc/lead-messenger-settings.php';
    require_once __DIR__ . '/guide/admin.php';
}
require_once __DIR__ . '/inc/leads.php';

add_action( 'after_setup_theme', static function () {
    add_theme_support( 'title-tag' );
    add_theme_support( 'html5', array( 'script', 'style', 'gallery', 'caption' ) );
} );

add_filter( 'document_title_separator', static function () { return '—'; } );

// The front page is authored entirely in Carbon Fields. Give its tabs the main editing area.
add_action( 'load-post.php', static function () {
    $front_id = (int) get_option( 'page_on_front' );
    if ( $front_id && isset( $_GET['post'] ) && absint( $_GET['post'] ) === $front_id ) {
        remove_post_type_support( 'page', 'editor' );
    }
} );

add_action( 'wp_enqueue_scripts', static function () {
    $manifest_path = get_theme_file_path( '/assets/build/manifest.json' );
    $manifest = is_readable( $manifest_path ) ? json_decode( file_get_contents( $manifest_path ), true ) : array();
    $entry = $manifest['src/wordpress.js'] ?? array();
    $styles = array();
    foreach ( $entry['css'] ?? array() as $index => $css_file ) {
        $handle = 'emy-layout-' . $index;
        wp_enqueue_style( $handle, get_theme_file_uri( '/assets/' . $css_file ), $styles, null );
        $styles[] = $handle;
    }
    wp_enqueue_style( 'emy-wordpress', get_stylesheet_uri(), $styles, wp_get_theme()->get( 'Version' ) );
    if ( isset( $entry['file'] ) ) {
        wp_enqueue_script_module( 'emy-site', get_theme_file_uri( '/assets/' . $entry['file'] ), array(), null );
    }
} );

add_action( 'wp_head', static function () {
    if ( is_front_page() ) {
        echo '<link rel="preload" href="' . esc_url( get_theme_file_uri( '/assets/static/fonts/Bounded-Variable.woff2' ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
    }
} );
