<?php
defined( 'ABSPATH' ) || exit;

function emy_lead_fields( $type ) {
    $fields = array(
        'action' => 'emy_lead', 'emy_type' => $type, 'emy_nonce' => wp_create_nonce( 'emy_lead' ),
        'context' => '', 'audience' => '',
    );
    foreach ( $fields as $name => $value ) {
        printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $name ), esc_attr( $value ) );
    }
}

function emy_lead_notice( $type ) {
    $sent = isset( $_GET['emy_sent'] ) && is_string( $_GET['emy_sent'] ) ? sanitize_key( $_GET['emy_sent'] ) : '';
    if ( $sent === $type ) {
        $dialog = emy_block( 'dialog' );
        printf( '<p class="emy-lead-status" role="status">%s</p>', esc_html( $dialog['success'] ?? 'Заявка получена.' ) );
    }
}

function emy_lead_value( $name ) {
    return isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '';
}

function emy_lead_labels( $items ) {
    return array_map( 'sanitize_text_field', array_column( $items, 'title' ) );
}

function emy_lead_error( $message, $status ) {
    if ( str_contains( $_SERVER['HTTP_ACCEPT'] ?? '', 'application/json' ) ) {
        wp_send_json_error( array( 'message' => $message ), $status );
    }
    wp_die( esc_html( $message ), 'Заявка', array( 'response' => $status, 'back_link' => true ) );
}

function emy_receive_lead() {
    if ( ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'POST' || ! wp_verify_nonce( emy_lead_value( 'emy_nonce' ), 'emy_lead' ) ) {
        emy_lead_error( 'Обновите страницу и отправьте форму ещё раз.', 403 );
    }
    $type = emy_lead_value( 'emy_type' );
    $titles = array( 'trial' => 'Подбор пробного занятия', 'consultation' => 'Консультация', 'booking' => 'Запрос на аренду зала' );
    $phone = emy_lead_value( 'phone' );
    if ( ! isset( $titles[ $type ] ) || ! preg_match( '/^\+7 \([0-9]{3}\) [0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $phone ) || emy_lead_value( 'agree' ) !== 'on' ) {
        emy_lead_error( 'Проверьте номер телефона и согласие на обработку данных.', 422 );
    }
    $lines = array( $titles[ $type ], 'Телефон: ' . $phone );
    $context = emy_lead_value( 'context' );
    if ( $type === 'trial' ) {
        $signup = emy_block( 'signup' );
        $direction = emy_lead_value( 'direction' );
        $age = emy_lead_value( 'age' );
        if ( ! in_array( $direction, emy_lead_labels( $signup['directions'] ), true ) || ! in_array( $age, emy_lead_labels( $signup['ages'] ), true ) ) {
            emy_lead_error( 'Выберите направление и возраст из списка.', 422 );
        }
        $lines[] = 'Направление: ' . $direction;
        $lines[] = 'Возраст: ' . $age;
        if ( $context !== '' ) {
            $audience = emy_lead_value( 'audience' );
            $groups = array( 'teens' => array( 'dance', 'vocal', 'instruments' ), 'adults' => array( 'adults' ), 'kids' => array( 'kids' ) );
            $offers = array();
            foreach ( $groups[ $audience ] ?? array() as $block ) {
                $offers = array_merge( $offers, emy_lead_labels( emy_block( $block )['offers'] ) );
            }
            if ( ! in_array( $context, $offers, true ) ) {
                emy_lead_error( 'Программа изменилась. Обновите страницу и выберите её снова.', 422 );
            }
            $audiences = array( 'teens' => 'Подросткам', 'adults' => 'Взрослым', 'kids' => 'Детям' );
            $lines[] = 'Карточка: ' . $audiences[ $audience ] . ' — ' . $context;
        }
    } elseif ( $type === 'booking' ) {
        if ( ! in_array( $context, emy_lead_labels( emy_block( 'rent' )['halls'] ), true ) ) {
            emy_lead_error( 'Выберите зал в разделе аренды.', 422 );
        }
        $lines[] = 'Зал: ' . $context;
    }
    $lines[] = 'Согласие на обработку персональных данных получено.';
    $recipient = getenv( 'EMY_LEAD_RECIPIENT' );
    if ( ! $recipient && wp_get_environment_type() === 'local' ) {
        $recipient = get_option( 'admin_email' );
    }
    $dialog = emy_block( 'dialog' );
    $delivery_error = $dialog['error'] ?? 'Отправить заявку не удалось. Попробуйте ещё раз или позвоните в студию.';
    if ( ! is_email( $recipient ?: '' ) ) {
        emy_lead_error( $delivery_error, 503 );
    }

    // Serialise identical submissions, including simultaneous clicks and HTTP retries.
    global $wpdb;
    $key = 'emy_' . substr( wp_hash( wp_json_encode( array( get_current_blog_id(), $lines ) ) ), 0, 32 );
    $acquired = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 3)', $key ) );
    if ( (string) $acquired !== '1' ) {
        emy_lead_error( 'Запрос обрабатывается. Подождите немного и повторите.', 429 );
    }
    try {
        $delivered = get_transient( $key ) || wp_mail( $recipient, 'Эмюзиан — ' . $titles[ $type ], implode( "\n", $lines ) );
        if ( $delivered ) {
            set_transient( $key, 1, MINUTE_IN_SECONDS );
        }
    } finally {
        $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $key ) );
    }
    if ( ! $delivered ) {
        emy_lead_error( $delivery_error, 503 );
    }
    if ( str_contains( $_SERVER['HTTP_ACCEPT'] ?? '', 'application/json' ) ) {
        wp_send_json_success( array( 'message' => $dialog['success'] ?? 'Заявка получена.' ) );
    }
    $trial = $type === 'trial';
    $return_url = add_query_arg( 'emy_sent', $trial ? 'trial' : 'consultation', home_url( '/' ) );
    wp_safe_redirect( $return_url . ( $trial ? '#signup' : '#contacts' ), 303 );
    exit;
}

add_action( 'admin_post_nopriv_emy_lead', 'emy_receive_lead' );
add_action( 'admin_post_emy_lead', 'emy_receive_lead' );
