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

function emy_insert_document( $slug, $title, $links = array() ) {
	$source = get_theme_file_path( 'assets/static/' . $slug . '.html' );
	if ( ! is_readable( $source ) || ! preg_match( '~<article>(.*?)</article>~s', file_get_contents( $source ), $body ) ) {
		throw new RuntimeException( 'В сборке темы отсутствует текст документа «' . $title . '».' );
	}
	$id = wp_insert_post( wp_slash( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => $title,
		'post_content' => strtr( trim( $body[1] ), $links ),
	) ), true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	return $id;
}

function emy_seed_consent( $front_id ) {
	if ( get_option( 'emy_consent_page_id' ) ) {
		return;
	}
	$slug = 'personal-data-consent';
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	$id = $page ? $page->ID : emy_insert_document( $slug, 'Согласие на обработку персональных данных' );
	$key = 'emy_signup_consent';
	if ( 'Ознакомлен(а) с политикой конфиденциальности и даю согласие на обработку персональных данных' === carbon_get_post_meta( $front_id, $key ) ) {
		carbon_set_post_meta( $front_id, $key, emy_initial_content()['signup']['consent'] );
	}
	update_option( 'emy_consent_page_id', $id );
}

function emy_seed_privacy_policy() {
	// Keep the administrator's choice and edits on subsequent imports.
	if ( get_privacy_policy_url() ) {
		return;
	}
	$consent_id = emy_consent_page_id();
	if ( ! $consent_id ) {
		throw new RuntimeException( 'Сначала опубликуйте страницу согласия на обработку персональных данных.' );
	}
	$slug = 'privacy-policy';
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	$id = $page && 'publish' === $page->post_status ? $page->ID : emy_insert_document(
		$slug,
		'Политика конфиденциальности',
		array( './personal-data-consent.html' => esc_url( get_permalink( $consent_id ) ) )
	);
	update_option( 'wp_page_for_privacy_policy', $id );
}

function emy_seed_offer() {
	if ( get_option( 'emy_offer_page_id' ) ) {
		return;
	}
	$slug = 'public-offer';
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $page ) {
		$id = $page->ID;
	} else {
		$pdf = emy_seed_attachment( 'offer-2027.pdf', 0 );
		$id = emy_insert_document( $slug, 'Договор оферты', array(
			'./offer-2027.pdf' => esc_url( wp_get_attachment_url( $pdf ) ),
		) );
	}
	update_option( 'emy_offer_page_id', $id );
}

function emy_seed_seo( $page_id ) {
	$defaults = emy_seo_defaults();
	$icon = (int) get_option( 'site_icon' );
	if ( ! $icon ) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';
		$site_icon = new WP_Site_Icon();
		add_filter( 'intermediate_image_sizes_advanced', array( $site_icon, 'additional_sizes' ) );
		$icon = emy_seed_attachment( 'favicon.png', 0 );
		remove_filter( 'intermediate_image_sizes_advanced', array( $site_icon, 'additional_sizes' ) );
		update_option( 'site_icon', $icon );
	}
	$image = emy_seed_attachment( 'img/teens-dance-9577.webp', $page_id );
	$tags = array(
		'title'              => $defaults['title'],
		'metadesc'           => $defaults['description'],
		'focuskw'            => $defaults['focus_keyphrase'],
		'opengraph-image-id' => $image,
		'opengraph-image'    => wp_get_attachment_url( $image ),
	);
	foreach ( $tags as $key => $value ) {
		add_post_meta( $page_id, '_yoast_wpseo_' . $key, $value, true );
	}
	if ( ! WPSEO_Options::get( 'company_name' ) ) {
		WPSEO_Options::set( 'company_name', get_bloginfo( 'name' ) );
	}
	if ( ! WPSEO_Options::get( 'company_logo_id' ) && ! WPSEO_Options::get( 'company_logo' ) ) {
		WPSEO_Options::set( 'company_logo_id', $icon );
		WPSEO_Options::set( 'company_logo', wp_get_attachment_url( $icon ) );
	}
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
		emy_seed_consent( $page_id );
		emy_seed_privacy_policy();
		emy_seed_offer();
		if ( defined( 'WPSEO_VERSION' ) && ! get_post_meta( $page_id, '_emy_seeded_seo', true ) ) {
			emy_seed_seo( $page_id );
			update_post_meta( $page_id, '_emy_seeded_seo', 1 );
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
