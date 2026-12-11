<?php
/**
 * Plugin Name: Эмюзиан — переходы со старого сайта
 */
defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', static function () {
	global $wp;

	if ( ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) ) {
		return;
	}

	switch ( $wp->request ) {
		case 'pedagogi':
			$destination = home_url( '/#mentors' );
			break;
		case 'kids':
			$destination = home_url( '/#kids' );
			break;
		case 'podarki':
			$destination = 'https://o22725.yclients.ru/certificates';
			break;
		default:
			return;
	}

	wp_redirect( $destination, 301 );
	exit;
}, 1 );
