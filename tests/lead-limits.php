<?php
// Run with: docker compose run --rm -T cli eval-file - < tests/lead-limits.php
defined( 'WP_CLI' ) && WP_CLI || exit;
if ( wp_get_environment_type() !== 'local' || wp_using_ext_object_cache() ) {
    WP_CLI::error( 'Run on the local Compose stack with the default object cache.' );
}

global $wpdb;
$original_options = $wpdb->options;
$temporary = $wpdb->prefix . 'emy_test_options';
if ( false === $wpdb->query( "CREATE TEMPORARY TABLE `$temporary` LIKE `$original_options`" ) ) {
    WP_CLI::error( 'Temporary options table could not be created.' );
}
$wpdb->options = $temporary;
$key = 'emy_lead_reservations';
$check = static function ( $ok, $label ) {
    if ( ! $ok ) {
        throw new RuntimeException( $label );
    }
    WP_CLI::log( $label );
};

try {
    $_SERVER['REMOTE_ADDR'] = '192.0.2.1';
    $now = time();
    $client = wp_hash( inet_pton( $_SERVER['REMOTE_ADDR'] ) );
    update_option( $key, array_fill( 0, 4, array( $now, $client ) ), false );
    $check( emy_reserve_lead_delivery() === 0, 'Fifth reservation accepted' );
    $check( emy_reserve_lead_delivery() > 0, 'Sixth reservation deferred' );
    $check( count( get_option( $key ) ) === 5, 'Rejected reservation did not extend the window' );

    $_SERVER['REMOTE_ADDR'] = '2001:db8::1';
    $check( emy_reserve_lead_delivery() === 0, 'A different client still has capacity' );
    $v6 = wp_hash( substr( inet_pton( $_SERVER['REMOTE_ADDR'] ), 0, 8 ) );
    update_option( $key, array_fill( 0, 5, array( $now, $v6 ) ), false );
    $_SERVER['REMOTE_ADDR'] = '2001:db8::2';
    $check( emy_reserve_lead_delivery() > 0, 'IPv6 privacy addresses share their prefix limit' );

    update_option( $key, array_fill( 0, 30, array( $now, 'another-client' ) ), false );
    $check( emy_reserve_lead_delivery() > 0, 'Full site-wide window deferred delivery' );
    update_option( $key, array_fill( 0, 30, array( $now - 601, 'another-client' ) ), false );
    $check( emy_reserve_lead_delivery() === 0 && count( get_option( $key ) ) === 1, 'Expired reservations released capacity' );
} finally {
    $wpdb->options = $original_options;
}
