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

// Keep at most ten minutes of reservations in one non-autoloaded option.
// The database lock covers only this read/write, never an external API call.
function emy_reserve_lead_delivery() {
    global $wpdb;
    $lock = 'emy_quota_' . md5( DB_NAME . ':' . $wpdb->options );
    if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock ) ) ) {
        return 1;
    }
    try {
        $now = time();
        $address = inet_pton( $_SERVER['REMOTE_ADDR'] ?? '' ) ?: '';
        // Group IPv6 privacy addresses from the same /64 together.
        $client = wp_hash( strlen( $address ) === 16 ? substr( $address, 0, 8 ) : $address );
        $recent = array();
        $client_times = array();
        $site_times = array();
        foreach ( get_option( 'emy_lead_reservations', array() ) as $entry ) {
            list( $at, $source ) = $entry;
            if ( $at <= $now - 10 * MINUTE_IN_SECONDS ) {
                continue;
            }
            $recent[] = $entry;
            if ( $source === $client ) {
                $client_times[] = $at;
            }
            if ( $at > $now - MINUTE_IN_SECONDS ) {
                $site_times[] = $at;
            }
        }
        if ( count( $client_times ) >= 5 ) {
            return $client_times[0] + 10 * MINUTE_IN_SECONDS - $now;
        }
        if ( count( $site_times ) >= 30 ) {
            return $site_times[0] + MINUTE_IN_SECONDS - $now;
        }
        $recent[] = array( $now, $client );
        return update_option( 'emy_lead_reservations', $recent, false ) ? 0 : 1;
    } finally {
        $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
    }
}

function emy_receive_lead() {
    if ( (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 16384 || ! empty( $_FILES ) ) {
        emy_lead_error( 'Данные формы слишком велики.', 413 );
    }
    foreach ( $_POST as $value ) {
        if ( ! is_string( $value ) || strlen( $value ) > 4096 ) {
            emy_lead_error( 'Неверный формат полей формы.', 422 );
        }
    }
    $home = wp_parse_url( home_url( '/' ) );
    $home_origin = $home['scheme'] . '://' . $home['host'];
    if ( isset( $home['port'] ) && $home['port'] !== ( $home['scheme'] === 'https' ? 443 : 80 ) ) {
        $home_origin .= ':' . $home['port'];
    }
    $origin = get_http_origin();
    if ( $origin ? strcasecmp( $origin, $home_origin ) !== 0 : 'cross-site' === ( $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '' ) ) {
        emy_lead_error( 'Откройте форму на сайте студии.', 403 );
    }
    if ( ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'POST' || ! wp_verify_nonce( emy_lead_value( 'emy_nonce' ), 'emy_lead' ) ) {
        emy_lead_error( 'Обновите страницу и отправьте форму ещё раз.', 403 );
    }
    $type = emy_lead_value( 'emy_type' );
    $titles = array( 'trial' => 'Подбор пробного занятия', 'consultation' => 'Консультация', 'booking' => 'Запрос на аренду зала' );
    $phone = emy_lead_value( 'phone' );
    if ( ! isset( $titles[ $type ] ) || ! preg_match( '/^\+7 \([0-9]{3}\) [0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $phone ) || emy_lead_value( 'agree' ) !== 'on' ) {
        emy_lead_error( 'Проверьте номер телефона и согласие на обработку данных.', 422 );
    }
    $lines = array( $titles[ $type ] );
    $context = emy_lead_value( 'context' );
    $from_card = 'booking' === $type || ( 'trial' === $type && '' !== $context );
    if ( $from_card ) {
        $name = emy_lead_value( 'name' );
        if ( ! preg_match( '/\p{L}/u', $name ) || mb_strlen( $name ) > 100 ) {
            emy_lead_error( 'Введите имя длиной до 100 символов.', 422 );
        }
        $lines[] = 'Имя: ' . $name;
    }
    $lines[] = 'Телефон: ' . $phone;
    if ( 'trial' === $type && ! $from_card ) {
        $signup = emy_block( 'signup' );
        $direction = emy_lead_value( 'direction' );
        $age = emy_lead_value( 'age' );
        if ( ! in_array( $direction, emy_lead_labels( $signup['directions'] ), true ) || ! in_array( $age, emy_lead_labels( $signup['ages'] ), true ) ) {
            emy_lead_error( 'Выберите направление и возраст из списка.', 422 );
        }
        $lines[] = 'Направление: ' . $direction;
        $lines[] = 'Возраст: ' . $age;
    } elseif ( 'trial' === $type ) {
        $audience = emy_lead_value( 'audience' );
        $groups = array( 'teens' => array( 'dance', 'vocal', 'instruments' ), 'adults' => array( 'adults' ), 'kids' => array( 'kids' ) );
        $offers = array();
        foreach ( $groups[ $audience ] ?? array() as $block ) {
            foreach ( emy_block( $block )['offers'] as $offer ) {
                $offers[ sanitize_text_field( $offer['title'] ) ] = sanitize_text_field( $offer['direction'] ?? '' );
            }
        }
        if ( ! isset( $offers[ $context ] ) ) {
            emy_lead_error( 'Программа изменилась. Обновите страницу и выберите её снова.', 422 );
        }
        if ( '' !== $offers[ $context ] && $offers[ $context ] !== $context ) {
            $lines[] = 'Направление: ' . $offers[ $context ];
        }
        $audiences = array( 'teens' => 'Подросткам', 'adults' => 'Взрослым', 'kids' => 'Детям' );
        $lines[] = 'Карточка: ' . $audiences[ $audience ] . ' — ' . $context;
    } elseif ( $type === 'booking' ) {
        if ( ! in_array( $context, emy_lead_labels( emy_block( 'rent' )['halls'] ), true ) ) {
            emy_lead_error( 'Выберите зал в разделе аренды.', 422 );
        }
        $lines[] = 'Зал: ' . $context;
    }
    $lines[] = 'Согласие на обработку персональных данных получено.';
    $dialog = emy_block( 'dialog' );
    $delivery_error = $dialog['error'] ?? 'Отправить заявку не удалось. Попробуйте ещё раз или позвоните в студию.';
    // Serialise identical submissions, including simultaneous clicks and HTTP retries.
    global $wpdb;
    $key = 'emy_' . substr( wp_hash( wp_json_encode( array( get_current_blog_id(), $lines ) ) ), 0, 32 );
    $acquired = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $key ) );
    if ( (string) $acquired !== '1' ) {
        emy_lead_error( 'Запрос обрабатывается. Подождите немного и повторите.', 429 );
    }
    try {
        $delivered = get_transient( $key );
        $retry_after = 0;
        if ( ! $delivered ) {
            $retry_after = emy_reserve_lead_delivery();
            if ( ! $retry_after ) {
                $delivered = emy_deliver_lead( implode( "\n", $lines ) );
                if ( $delivered ) {
                    set_transient( $key, 1, MINUTE_IN_SECONDS );
                }
            }
        }
    } finally {
        $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $key ) );
    }
    if ( $retry_after ) {
        header( 'Retry-After: ' . $retry_after );
        emy_lead_error( 'Слишком много заявок. Попробуйте позже или позвоните в студию.', 429 );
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
