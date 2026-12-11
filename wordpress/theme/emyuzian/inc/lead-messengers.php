<?php
defined( 'ABSPATH' ) || exit;

function emy_messengers() {
	return array( 'telegram' => 'Telegram', 'max' => 'MAX' );
}

function emy_messenger_config( $channel ) {
	return get_option( 'emy_bot_' . $channel, array() ) + array( 'token' => '', 'id' => '', 'kind' => 'chat_id' );
}

function emy_bot_request( $channel, $token, $path, $query = array(), $body = null ) {
	$args = array( 'timeout' => 6, 'redirection' => 0, 'limit_response_size' => 1024 * 1024, 'headers' => array( 'Accept' => 'application/json' ) );
	if ( 'telegram' === $channel ) {
		$url = 'https://api.telegram.org/bot' . $token . '/' . $path;
	} else {
		$url = 'https://platform-api2.max.ru/' . $path;
		$args['headers']['Authorization'] = $token;
		// The MAX API uses the Russian Trusted Root CA. Trust it only for this host.
		$args['sslcertificates'] = __DIR__ . '/max-root-ca.pem';
	}
	if ( null !== $body ) {
		$args['method'] = 'POST';
		$args['headers']['Content-Type'] = 'application/json';
		$args['body'] = wp_json_encode( $body );
	}
	$response = wp_remote_request( add_query_arg( $query, $url ), $args );
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'connection', 'Сервер сайта не смог подключиться к API. Проверьте доступ по HTTPS с хостинга.' );
	}
	$code = wp_remote_retrieve_response_code( $response );
	$data = json_decode( wp_remote_retrieve_body( $response ), true, 512, JSON_BIGINT_AS_STRING );
	if ( $code >= 200 && $code < 300 && is_array( $data ) && ( 'max' === $channel || true === ( $data['ok'] ?? false ) ) ) {
		return $data;
	}
	$hints = array(
		400 => 'Проверьте ID и тип получателя.',
		401 => 'Проверьте токен бота.',
		403 => 'Проверьте доступ бота к чату и разрешение на отправку.',
		404 => 'Проверьте токен бота и ID получателя.',
		409 => 'Бот уже получает события в другом сервисе. Можно указать ID вручную.',
		429 => 'Сервис временно ограничил частоту запросов. Попробуйте позже.',
	);
	return new WP_Error( 'api', sprintf( 'Ответ API (HTTP %d). %s', $code, $hints[ $code ] ?? 'Повторите попытку позже.' ) );
}

function emy_bot_send( $channel, $config, $text ) {
	if ( 'telegram' === $channel ) {
		$result = emy_bot_request( $channel, $config['token'], 'sendMessage', array(), array( 'chat_id' => $config['id'], 'text' => $text ) );
		$accepted = ! is_wp_error( $result ) && isset( $result['result']['message_id'] );
	} else {
		$result = emy_bot_request( $channel, $config['token'], 'messages', array( $config['kind'] => $config['id'] ), array( 'text' => $text ) );
		$accepted = ! is_wp_error( $result ) && isset( $result['message']['body']['mid'] );
	}
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return $accepted ? true : new WP_Error( 'response', 'API не подтвердил отправку сообщения.' );
}

function emy_bot_status( $channel, $message ) {
	update_option( 'emy_bot_status_' . $channel, array( 'at' => time(), 'message' => $message ), false );
}

function emy_deliver_lead( $body ) {
	$accepted = false;
	$failed = array();
	$text = "Заявка с сайта «Эмюзиан»\n" . $body;
	foreach ( emy_messengers() as $channel => $label ) {
		$config = emy_messenger_config( $channel );
		if ( '' === $config['token'] || '' === $config['id'] ) {
			continue;
		}
		$result = emy_bot_send( $channel, $config, $text );
		if ( is_wp_error( $result ) ) {
			$failed[ $channel ] = array( 'id' => $config['id'], 'kind' => $config['kind'] );
			emy_bot_status( $channel, $result->get_error_message() );
		} else {
			$accepted = true;
			emy_bot_status( $channel, 'Заявка отправлена.' );
		}
	}
	// A fully failed submission remains retryable by the visitor. For partial
	// delivery retry only the missing copies, never the successful channels.
	if ( $accepted && $failed ) {
		foreach ( $failed as $channel => $target ) {
			$id = wp_generate_uuid4();
			set_transient( 'emy_bot_retry_' . $id, array( 'channel' => $channel, 'target' => $target, 'text' => $text ), DAY_IN_SECONDS );
			emy_schedule_bot_retry( $id, $channel, 0 );
		}
	}
	return $accepted;
}

function emy_schedule_bot_retry( $id, $channel, $attempt ) {
	$delays = array( MINUTE_IN_SECONDS, 5 * MINUTE_IN_SECONDS, 30 * MINUTE_IN_SECONDS );
	$result = wp_schedule_single_event( time() + $delays[ $attempt ], 'emy_retry_lead_message', array( $id, $attempt ), true );
	if ( is_wp_error( $result ) ) {
		emy_bot_status( $channel, 'Не удалось запланировать повторную отправку. Проверьте WP-Cron.' );
		delete_transient( 'emy_bot_retry_' . $id );
	}
}

add_action( 'emy_retry_lead_message', static function ( $id, $attempt ) {
	$key = 'emy_bot_retry_' . $id;
	$job = get_transient( $key );
	if ( ! $job ) {
		return;
	}
	$channel = $job['channel'];
	$config = emy_messenger_config( $channel );
	// Never forward a queued phone number to a different recipient after a settings change.
	if ( $config['token'] && $job['target']['id'] === $config['id'] && $job['target']['kind'] === $config['kind'] ) {
		$result = emy_bot_send( $channel, $config, $job['text'] );
		if ( is_wp_error( $result ) && $attempt < 2 ) {
			emy_bot_status( $channel, $result->get_error_message() );
			emy_schedule_bot_retry( $id, $channel, $attempt + 1 );
			return;
		}
		emy_bot_status( $channel, is_wp_error( $result ) ? 'Повторные попытки закончились. ' . $result->get_error_message() : 'Заявка отправлена повторной попыткой.' );
	}
	delete_transient( $key );
}, 10, 2 );
