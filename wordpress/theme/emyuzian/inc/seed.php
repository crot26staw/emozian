<?php
/** Imports the bundled prototype into the assigned front page. Run with wp emyuzian seed. */
function emy_seed_attachment( $path, $post_id ) {
	static $attachments = array();
	if ( isset( $attachments[ $path ] ) ) {
		return $attachments[ $path ];
	}
	$existing = get_posts( array(
		'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1,
		'meta_key' => '_emy_source_path', 'meta_value' => $path, 'fields' => 'ids',
	) );
	if ( $existing ) {
		return $attachments[ $path ] = (int) $existing[0];
	}
	$source = get_theme_file_path( 'assets/static/' . $path );
	if ( ! is_readable( $source ) ) {
		throw new RuntimeException( 'Отсутствует ресурс сборки темы: ' . $path );
	}
	$tmp = wp_tempnam( basename( $source ) );
	if ( ! $tmp || ! copy( $source, $tmp ) ) {
		throw new RuntimeException( 'Не удалось скопировать ' . $path );
	}
	$file = array( 'name' => basename( $source ), 'tmp_name' => $tmp );
	$meta = array( '_emy_source_path' => $path, '_wp_attachment_image_alt' => emy_image_descriptions()[ $path ] ?? '' );
	try {
		$id = media_handle_sideload( $file, $post_id, null, array( 'meta_input' => $meta ) );
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $path . ': ' . $id->get_error_message() );
		}
	} finally {
		if ( is_file( $tmp ) ) {
			wp_delete_file( $tmp );
		}
	}
	return $attachments[ $path ] = $id;
}

function emy_seed_value( $value, $post_id ) {
	if ( is_array( $value ) ) {
		foreach ( $value as $key => $child ) {
			$value[ $key ] = emy_seed_value( $child, $post_id );
		}
	} elseif ( is_string( $value ) && preg_match( '~^(img/.+\.webp|video/.+\.mp4)$~D', $value ) ) {
		$value = emy_seed_attachment( $value, $post_id );
	}
	return $value;
}

WP_CLI::add_command( 'emyuzian seed', function () {
	global $wpdb;
	$page_id = (int) get_option( 'page_on_front' );
	if ( ! $page_id || ! function_exists( 'carbon_set_post_meta' ) ) {
		WP_CLI::error( 'Назначьте статическую главную страницу и активируйте Carbon Fields.' );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	// MySQL/MariaDB releases the connection-scoped lock even if the command is interrupted.
	$lock = 'emy_seed_' . md5( DB_NAME . $wpdb->prefix . $page_id );
	if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock ) ) ) {
		WP_CLI::error( 'Импорт уже выполняется.' );
	}
	$error = null;
	$imported = 0;
	try {
		$completed = get_post_meta( $page_id, '_emy_seeded_fields', true ) ?: array();
		$meta_names = array_keys( get_post_meta( $page_id ) );
		foreach ( emy_initial_content() as $block => $fields ) {
			foreach ( $fields as $name => $value ) {
				$key = "emy_{$block}_{$name}";
				if ( isset( $completed[ $key ] ) ) {
					continue;
				}
				$exists = false;
				foreach ( $meta_names as $meta_name ) {
					if ( $meta_name === '_' . $key || str_starts_with( $meta_name, '_' . $key . '|' ) ) {
						$exists = true;
						break;
					}
				}
				if ( ! $exists ) {
					carbon_set_post_meta( $page_id, $key, emy_seed_value( $value, $page_id ) );
					if ( '' !== $value && empty( carbon_get_post_meta( $page_id, $key ) ) ) {
						throw new RuntimeException( 'Carbon Fields не сохранил поле ' . $key );
					}
					++$imported;
				}
				$completed[ $key ] = true;
				update_post_meta( $page_id, '_emy_seeded_fields', $completed );
			}
		}
	} catch ( Throwable $e ) {
		$error = $e->getMessage();
	} finally {
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
	}
	if ( null !== $error ) {
		WP_CLI::error( $error );
	}
	WP_CLI::success( sprintf( 'Главная заполнена. Записано полей: %d.', $imported ) );
} );
