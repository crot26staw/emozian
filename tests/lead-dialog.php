<?php
// Run with: docker compose run --rm -T cli eval-file - < tests/lead-dialog.php
defined( 'WP_CLI' ) && WP_CLI || exit;
if ( 'local' !== wp_get_environment_type() || wp_using_ext_object_cache() ) {
    WP_CLI::error( 'Run on the local Compose stack with the default object cache.' );
}

// Capture notification bodies in memory. No real credentials or HTTP requests.
$notifications = array();
foreach ( emy_messengers() as $channel => $label ) {
    add_filter( 'pre_option_emy_bot_' . $channel, static fn() => array( 'id' => 'test', 'token' => 'test' ) );
}
add_filter( 'pre_http_request', static function ( $result, $args, $url ) use ( &$notifications ) {
    $host = wp_parse_url( $url, PHP_URL_HOST );
    $notifications[ $host ][] = json_decode( $args['body'], true )['text'];
    return array(
        'response' => array( 'code' => 200 ),
        'body' => '{"ok":true,"result":{"message_id":1},"message":{"body":{"mid":"1"}}}',
    );
}, 10, 3 );

// Allow several admin-post requests in one process.
add_filter( 'wp_doing_ajax', '__return_true' );
add_filter( 'wp_die_ajax_handler', static fn() => static function () {
    throw new RuntimeException( 'JSON response' );
} );
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_ACCEPT'] = 'application/json';
$_SERVER['REMOTE_ADDR'] = '192.0.2.1';
$defaults = array(
    'phone' => '+7 (000) 000-00-00', 'agree' => 'on', 'emy_nonce' => wp_create_nonce( 'emy_lead' ),
);
$submit = static function ( $fields, $success, $expected = array() ) use ( &$notifications, $defaults ) {
    $_POST = wp_slash( $fields + $defaults );
    $notifications = array();
    ob_start();
    try {
        emy_receive_lead();
    } catch ( RuntimeException $error ) {
        if ( 'JSON response' !== $error->getMessage() ) {
            throw $error;
        }
    } finally {
        $json = ob_get_clean();
    }
    $response = json_decode( $json, true );
    if ( ( $response['success'] ?? null ) !== $success || ( ! $success && $notifications ) ) {
        throw new RuntimeException( 'Unexpected result for ' . $fields['emy_type'] . ': ' . $json );
    }
    if ( $success ) {
        foreach ( array( 'api.telegram.org', 'platform-api2.max.ru' ) as $host ) {
            if ( count( $notifications[ $host ] ?? array() ) !== 1 ) {
                throw new RuntimeException( 'Expected one notification per channel.' );
            }
            foreach ( array_merge( $expected, array( $defaults['phone'] ) ) as $text ) {
                if ( ! str_contains( $notifications[ $host ][0], $text ) ) {
                    throw new RuntimeException( 'Missing notification field: ' . $text );
                }
            }
        }
    }
};

global $wpdb;
$original = $wpdb->options;
$table = $wpdb->prefix . 'emy_dialog_test_options';
if ( false === $wpdb->query( "CREATE TEMPORARY TABLE `$table` LIKE `$original`" ) ) {
    WP_CLI::error( 'Cannot isolate test options.' );
}
$program = emy_block( 'dance' )['offers'][0]['title'];
$hall = emy_block( 'rent' )['halls'][0]['title'];
$signup = emy_block( 'signup' );
$wpdb->options = $table;
try {
    $trial = array( 'emy_type' => 'trial', 'name' => 'Анна', 'audience' => 'teens', 'context' => $program );
    $rent = array( 'emy_type' => 'booking', 'name' => 'Иван', 'context' => $hall );
    $submit( array( 'name' => '   ' ) + $trial, false );
    $submit( array( 'name' => str_repeat( 'А', 101 ) ) + $rent, false );
    $submit( array( 'agree' => '' ) + $rent, false );
    $submit( array( 'phone' => '123' ) + $trial, false );
    $submit( array( 'context' => 'Unknown' ) + $rent, false );
    $submit( array( 'audience' => 'unknown' ) + $trial, false );
    $submit( $trial, true, array( 'Имя: Анна', 'Подросткам', $program ) );
    $submit( $rent, true, array( 'Имя: Иван', 'Зал: ' . $hall ) );
    $submit( array( 'emy_type' => 'trial' ), false );
    $submit( array( 'emy_type' => 'trial', 'direction' => $signup['directions'][0]['title'], 'age' => $signup['ages'][0]['title'] ), true, array( 'Возраст:', 'Направление:' ) );
    $submit( array( 'emy_type' => 'consultation' ), true, array( 'Консультация' ) );
} finally {
    $wpdb->options = $original;
}
WP_CLI::success( 'Trial and hall dialogs, both inline forms, input validation and both notification payloads verified offline.' );
