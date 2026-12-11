<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', static function () {
	add_options_page( 'Заявки в мессенджеры', 'Заявки в мессенджеры', 'manage_options', 'emy-lead-messengers', 'emy_messenger_settings_page' );
} );

function emy_pairing_key( $channel, $token ) {
	return 'emy_pair_' . get_current_user_id() . '_' . $channel . '_' . substr( wp_hash( $token ), 0, 12 );
}

function emy_pairing_command( $channel, $config ) {
	if ( 'max' === $channel ) {
		return 'Эмюзиан';
	}
	return empty( $config['username'] ) ? '/start' : '/start@' . $config['username'];
}

function emy_find_bot_target( $channel, $config, $code ) {
	if ( ! $code ) {
		return new WP_Error( 'expired', 'Команда устарела. Скопируйте новую команду со страницы и отправьте её в чат.' );
	}
	$telegram = 'telegram' === $channel;
	$data = $telegram
		? emy_bot_request( $channel, $config['token'], 'getUpdates', array( 'limit' => 100, 'timeout' => 0 ) )
		: emy_bot_request( $channel, $config['token'], 'updates', array( 'limit' => 100, 'timeout' => 0, 'types' => 'message_created' ) );
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	foreach ( $data[ $telegram ? 'result' : 'updates' ] ?? array() as $update ) {
		$message = $update['message'] ?? array();
		$text = $telegram ? ( $message['text'] ?? '' ) : ( $message['body']['text'] ?? '' );
		if ( trim( $text ) !== emy_pairing_command( $channel, $config ) . ' ' . $code ) {
			continue;
		}
		if ( $telegram ) {
			$id = $message['chat']['id'] ?? '';
			$kind = 'chat_id';
		} elseif ( 'dialog' === ( $message['recipient']['chat_type'] ?? '' ) ) {
			$id = $message['sender']['user_id'] ?? '';
			$kind = 'user_id';
		} else {
			$id = $message['recipient']['chat_id'] ?? '';
			$kind = 'chat_id';
		}
		if ( preg_match( '/^-?[1-9][0-9]{0,18}$/D', (string) $id ) ) {
			return array( 'id' => (string) $id, 'kind' => $kind );
		}
	}
	return new WP_Error( 'not_found', 'Команда не найдена. Отправьте её заново нужному боту и сразу нажмите «Привязать чат». Для бота с действующим webhook укажите ID вручную.' );
}

function emy_change_bot_settings( $channel, $action ) {
	$option = 'emy_bot_' . $channel;
	$config = emy_messenger_config( $channel );
	$key = emy_pairing_key( $channel, $config['token'] );
	if ( 'disconnect' === $action ) {
		delete_option( $option );
		delete_option( 'emy_bot_status_' . $channel );
		delete_transient( $key );
		return 'Канал отключён.';
	}
	if ( 'save' === $action ) {
		$token = isset( $_POST['token'] ) && is_string( $_POST['token'] ) ? trim( wp_unslash( $_POST['token'] ) ) : '';
		$pattern = 'telegram' === $channel ? '/^[0-9]+:[A-Za-z0-9_-]+$/D' : '/^[!-~]{1,2048}$/D';
		if ( ! preg_match( $pattern, $token ) ) {
			return new WP_Error( 'token', 'Вставьте токен целиком.' );
		}
		$bot = emy_bot_request( $channel, $token, 'telegram' === $channel ? 'getMe' : 'me' );
		if ( is_wp_error( $bot ) ) {
			return $bot;
		}
		if ( $token !== $config['token'] ) {
			$config = array( 'token' => $token, 'id' => '', 'kind' => 'chat_id' );
			delete_transient( $key );
			delete_option( 'emy_bot_status_' . $channel );
		}
		$config['username'] = (string) ( $bot['result']['username'] ?? $bot['username'] ?? '' );
		update_option( $option, $config, false );
		return $config['id'] ? 'Токен проверен.' : 'Токен проверен. Теперь привяжите чат.';
	}
	if ( ! $config['token'] ) {
		return new WP_Error( 'missing', 'Сначала сохраните токен.' );
	}
	if ( 'pair' === $action ) {
		$target = emy_find_bot_target( $channel, $config, get_transient( $key ) );
		if ( is_wp_error( $target ) ) {
			return $target;
		}
		$config = array_merge( $config, $target );
	} elseif ( 'manual' === $action ) {
		$id = emy_lead_value( 'target_id' );
		if ( ! preg_match( '/^-?[1-9][0-9]{0,18}$/D', $id ) ) {
			return new WP_Error( 'id', 'Введите числовой ID получателя, включая знак минус, если он есть.' );
		}
		$config['id'] = $id;
		$config['kind'] = 'max' === $channel && 'user_id' === emy_lead_value( 'kind' ) ? 'user_id' : 'chat_id';
	} elseif ( 'test' !== $action || ! $config['id'] ) {
		return new WP_Error( 'target', 'Сначала привяжите чат.' );
	}
	$result = emy_bot_send( $channel, $config, 'Проверка уведомлений сайта «Эмюзиан». Сюда будут приходить заявки.' );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	update_option( $option, $config, false );
	delete_transient( $key );
	emy_bot_status( $channel, 'Проверочное сообщение отправлено.' );
	return 'Проверочное сообщение отправлено. Проверьте выбранный чат.';
}

add_action( 'admin_post_emy_bot_settings', static function () {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		header( 'Allow: POST' );
		wp_die( 'Для изменения настроек отправьте форму.', '', array( 'response' => 405 ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Недостаточно прав.', '', array( 'response' => 403 ) );
	}
	$channel = emy_lead_value( 'channel' );
	if ( ! isset( emy_messengers()[ $channel ] ) ) {
		wp_die( 'Неизвестный мессенджер.', '', array( 'response' => 400 ) );
	}
	check_admin_referer( 'emy_bot_' . $channel );
	$result = emy_change_bot_settings( $channel, emy_lead_value( 'operation' ) );
	$error = is_wp_error( $result );
	set_transient( 'emy_bot_notice_' . get_current_user_id(), array( 'error' => $error, 'text' => emy_messengers()[ $channel ] . ' — ' . ( $error ? $result->get_error_message() : $result ) ), MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'options-general.php?page=emy-lead-messengers' ), 303 );
	exit;
} );

function emy_messenger_settings_page() {
	$notice_key = 'emy_bot_notice_' . get_current_user_id();
	$notice = get_transient( $notice_key );
	delete_transient( $notice_key );
	?>
	<div class="wrap">
		<h1>Заявки в мессенджеры</h1>
		<p>Подключите ботов к личной переписке или закрытым рабочим группам студии. Каждый подключённый мессенджер получит копию заявки.</p>
		<?php if ( $notice ) : ?>
			<div class="notice <?php echo $notice['error'] ? 'notice-error' : 'notice-success'; ?>"><p><?php echo esc_html( $notice['text'] ); ?></p></div>
		<?php endif; ?>
		<?php foreach ( emy_messengers() as $channel => $label ) :
			$config = emy_messenger_config( $channel );
			$status = get_option( 'emy_bot_status_' . $channel );
			?>
			<hr>
			<h2><?php echo esc_html( $label ); ?></h2>
			<?php if ( 'max' === $channel ) : ?>
				<p>В подтверждённом профиле студии создайте чат-бота. После модерации скопируйте токен из его настроек и начните диалог с ботом. Для рабочей группы разрешите добавление в группы и назначьте бота администратором с правами читать и отправлять сообщения. <a href="https://business.max.ru/" target="_blank" rel="noopener">MAX для партнёров</a></p>
			<?php endif; ?>
			<p><?php echo esc_html( $config['id'] ? 'Подключён. ID получателя ' . $config['id'] : ( $config['token'] ? 'Токен сохранён. Ожидается привязка чата.' : 'Ожидается токен бота.' ) ); ?></p>
			<?php if ( $status ) : ?><p>Последняя отправка · <?php echo esc_html( wp_date( 'd.m.Y H:i', $status['at'] ) . ' — ' . $status['message'] ); ?></p><?php endif; ?>
			<?php if ( 'telegram' === $channel ) : ?>
				<ul class="ul-disc">
					<li><strong>Сменить группу.</strong> Добавьте текущего бота в новую закрытую группу и перейдите к команде привязки ниже. Поле токена оставьте пустым.</li>
					<li><strong>Подключить или сменить бота.</strong> Возьмите токен в <a href="https://t.me/BotFather" target="_blank" rel="noopener">BotFather</a> (для создания бота введите <code>/newbot</code>). Добавьте бота в группу или нажмите «Старт» в личном чате с ним. Вставьте токен и нажмите «Сохранить токен». Заявки начнут приходить после привязки чата.</li>
				</ul>
			<?php endif; ?>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="emy_bot_settings">
				<input type="hidden" name="channel" value="<?php echo esc_attr( $channel ); ?>">
				<?php wp_nonce_field( 'emy_bot_' . $channel ); ?>
				<p><label>Токен бота <input type="password" class="regular-text" name="token" autocomplete="new-password" spellcheck="false"></label>
				<button class="button" type="submit" name="operation" value="save">Сохранить токен</button></p>
				<?php if ( $config['token'] ) :
					$key = emy_pairing_key( $channel, $config['token'] );
					$code = get_transient( $key );
					if ( ! $code ) {
						$code = wp_generate_password( 16, false, false );
						set_transient( $key, $code, 15 * MINUTE_IN_SECONDS );
					}
					$command = emy_pairing_command( $channel, $config );
					?>
					<p>Отправьте команду целиком в нужный чат и нажмите здесь «Привязать чат». В чате появится проверочное сообщение. Команда действует 15 минут.</p>
					<p><code><?php echo esc_html( $command . ' ' . $code ); ?></code></p>
					<button class="button button-primary" type="submit" name="operation" value="pair">Привязать чат</button>
					<?php if ( $config['id'] ) : ?><button class="button" type="submit" name="operation" value="test">Проверить доставку</button><?php endif; ?>
					<details style="margin-block:1em"><summary>Указать ID вручную</summary>
						<p>Если этот бот уже подключён к другому сервису, возьмите ID получателя из настроек того сервиса.</p>
						<label>ID получателя <input type="text" name="target_id" autocomplete="off"></label>
						<?php if ( 'max' === $channel ) : ?><label>Тип <select name="kind"><option value="user_id">Пользователь</option><option value="chat_id">Чат</option></select></label><?php endif; ?>
						<button class="button" type="submit" name="operation" value="manual">Проверить и сохранить ID</button>
					</details>
					<button class="button-link-delete" type="submit" name="operation" value="disconnect">Отключить <?php echo esc_html( $label ); ?></button>
				<?php endif; ?>
			</form>
		<?php endforeach; ?>
	</div>
	<?php
}
