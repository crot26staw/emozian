<?php
/** Local Compose containers reach the site through its internal HTTP entry point. */
defined( 'ABSPATH' ) || exit;
if ( wp_get_environment_type() !== 'local' ) {
	return;
}

add_filter( 'cron_request', static function ( $request ) {
	$request['url'] = preg_replace( '~^https?://[^/]+~', 'http://web', $request['url'], 1 );
	return $request;
} );
