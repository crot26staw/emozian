<?php
/** Route local WordPress system mail into the Compose test inbox. */
defined( 'ABSPATH' ) || exit;
if ( wp_get_environment_type() !== 'local' ) {
    return;
}

add_action( 'phpmailer_init', static function ( $mailer ) {
    $mailer->isSMTP();
    $mailer->Host = 'mailpit';
    $mailer->Port = 1025;
    $mailer->SMTPAuth = false;
    $mailer->SMTPSecure = '';
    $mailer->SMTPAutoTLS = false;
    $mailer->setFrom( 'wordpress@emyuzian.test', $mailer->FromName );
} );
