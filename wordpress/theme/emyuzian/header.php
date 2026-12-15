<?php
$header = emy_block( 'header' );
$reviews = emy_block( 'reviews' );
$is_document = is_privacy_policy() || ( is_page() && get_queried_object_id() === emy_offer_page_id() );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php if ( is_front_page() && ! defined( 'WPSEO_VERSION' ) ) : ?>
		<meta name="description" content="<?php echo esc_attr( emy_seo_defaults()['description'] ); ?>">
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class( $is_document ? 'emy-document' : '' ); ?>>
<?php wp_body_open(); ?>
<header class="header">
	<div class="header__inner">
		<div class="header__left">
			<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( $header['studio_name'] . ' — на главную' ); ?>"><span class="logo__white">эмю</span>зиан</a>
			<div class="header__rating">
				<span class="header__rating-value"><?php echo esc_html( number_format( (float) $reviews['rating'], 1, ',', '' ) ); ?></span>
				<span class="header__rating-text"><span><?php echo esc_html( $header['rating_label'] ); ?></span><span class="header__rating-count"><?php echo esc_html( emy_rating_count( $reviews['count'] ) ); ?></span></span>
			</div>
		</div>
		<div class="header__socials"><?php emy_social( 'telegram' ); emy_social( 'max' ); ?></div>
		<button class="header__toggle" type="button" popovertarget="site-navigation" aria-label="Меню" aria-controls="site-navigation"><span></span><span></span></button>
		<div class="header__menus" id="site-navigation" popover>
			<?php foreach ( array( 'directions' => 'Направления', 'services' => 'Услуги' ) as $key => $label ) : ?>
				<nav class="header__nav<?php echo 'services' === $key ? ' header__nav--right' : ''; ?>" aria-label="<?php echo esc_attr( $label ); ?>">
					<?php foreach ( $header[ $key ] as $link ) : ?>
						<a <?php echo emy_nav_attrs( $link['target'] ); ?>><?php echo esc_html( $link['title'] ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endforeach; ?>
		</div>
	</div>
</header>
