<?php
/**
 * Landing-page data and presentation shared across templates.
 */
defined( 'ABSPATH' ) || exit;

function emy_initial_content() {
	static $content;
	if ( null === $content ) {
		$content = json_decode( file_get_contents( __DIR__ . '/initial-content.json' ), true, 512, JSON_THROW_ON_ERROR );
	}
	return $content;
}

function emy_block( $block ) {
	static $blocks = array();
	$page_id = (int) get_option( 'page_on_front' );
	if ( isset( $blocks[ $page_id ][ $block ] ) ) {
		return $blocks[ $page_id ][ $block ];
	}
	$values = emy_initial_content()[ $block ];
	if ( $page_id && function_exists( 'carbon_get_post_meta' ) ) {
		$seeded = get_post_meta( $page_id, '_emy_seeded_fields', true ) ?: array();
		foreach ( $values as $name => $initial ) {
			$key = "emy_{$block}_{$name}";
			$saved = carbon_get_post_meta( $page_id, $key );
			if ( isset( $seeded[ $key ] ) || ( null !== $saved && '' !== $saved && array() !== $saved ) ) {
				$values[ $name ] = is_array( $initial ) ? (array) $saved : (string) $saved;
			}
		}
	}
	$blocks[ $page_id ][ $block ] = $values;
	return $values;
}

function emy_image_descriptions() {
	static $descriptions;
	if ( null === $descriptions ) {
		$descriptions = json_decode( file_get_contents( __DIR__ . '/image-descriptions.json' ), true, 512, JSON_THROW_ON_ERROR );
	}
	return $descriptions;
}

function emy_lines( $value ) {
	return str_replace( array( "\r\n", "\r", "\n" ), '<br>', esc_html( (string) $value ) );
}

function emy_media_url( $value ) {
	if ( is_numeric( $value ) ) {
		return wp_get_attachment_url( (int) $value ) ?: '';
	}
	if ( is_string( $value ) && preg_match( '~^(img|video)/[a-zA-Z0-9_./-]+$~D', $value ) && ! str_contains( $value, '..' ) ) {
		return get_theme_file_uri( 'assets/static/' . $value );
	}
	return '';
}

function emy_attrs( $attrs ) {
	$html = '';
	foreach ( $attrs as $name => $value ) {
		if ( null !== $value ) {
			$html .= ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
		}
	}
	return $html;
}

function emy_image( $image, $attrs = array() ) {
	if ( is_numeric( $image ) ) {
		return wp_get_attachment_image( (int) $image, 'full', false, $attrs );
	}
	$url = emy_media_url( $image );
	if ( ! $url ) {
		return '';
	}
	$attrs += array( 'alt' => emy_image_descriptions()[ $image ] ?? '' );
	return '<img src="' . esc_url( $url ) . '"' . emy_attrs( $attrs ) . '>';
}

function emy_public_url( $value ) {
	$parts = wp_parse_url( (string) $value );
	return ! empty( $parts['host'] ) && ( $parts['scheme'] ?? '' ) === 'https' && empty( $parts['user'] ) && empty( $parts['pass'] )
		? esc_url_raw( $value, array( 'https' ) ) : '';
}

function emy_nav_target( $target ) {
	if ( 'certificate' === $target ) {
		$url = emy_public_url( emy_block( 'header' )['gift_url'] );
		if ( $url ) {
			return $url;
		}
		$target = '#contacts';
	}
	$fragment = isset( emy_anchors()[ $target ] ) ? $target : '#top';
	return is_front_page() ? $fragment : home_url( '/' ) . $fragment;
}

function emy_nav_attrs( $target ) {
	$url = emy_nav_target( $target );
	return 'href="' . esc_url( $url ) . '"' . ( str_starts_with( $url, '#' ) ? ' data-scroll-to' : '' );
}

function emy_booking_attrs( $card, $kind, $audience = '' ) {
	$url = emy_public_url( $card['booking_url'] ?? '' );
	if ( ( $card['action'] ?? '' ) === 'online' && $url ) {
		return 'href="' . esc_url( $url ) . '"';
	}
	$is_hall = 'hall' === $kind;
	$attrs = array(
		'href' => $is_hall ? '#contacts' : '#signup',
		'aria-haspopup' => 'dialog',
		'aria-controls' => 'lead-dialog',
		'data-' . ( $is_hall ? 'hall' : 'program' ) => $card['title'],
		'data-audience' => $audience ?: null,
	);
	return trim( emy_attrs( $attrs ) );
}

function emy_social( $name ) {
	$labels = array( 'max' => 'MAX', 'telegram' => 'Telegram', 'whatsapp' => 'WhatsApp' );
	$url = emy_public_url( emy_block( 'contacts' )[ $name . '_url' ] );
	$icon = emy_image( 'img/icons/social-' . $name . '.svg', array( 'alt' => '' ) );
	if ( $url ) {
		echo '<a class="social" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $labels[ $name ] ) . '">' . $icon . '</a>';
	} else {
		echo '<span class="social" aria-hidden="true">' . $icon . '</span>';
	}
}

function emy_rating_count( $count ) {
	$n = absint( $count );
	$last = $n % 10;
	$word = 'оценок';
	if ( $n % 100 < 11 || $n % 100 > 14 ) {
		if ( 1 === $last ) {
			$word = 'оценка';
		} elseif ( $last >= 2 && $last <= 4 ) {
			$word = 'оценки';
		}
	}
	return $n . ' ' . $word;
}

require_once __DIR__ . '/fields.php';
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once __DIR__ . '/seed.php';
}
