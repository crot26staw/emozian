<?php
$b = emy_block( 'contacts' );
$map_url = emy_public_url( $b['map_url'] );
$map_query = array( 'text' => $b['address'] );
if ( preg_match( '~^https://(?:www\.)?yandex\.(?:ru|com)/maps/org/(?:[^/?#]+/)?(\d+)/?(?:[?#].*)?$~i', $map_url, $org ) ) {
	$map_query = array( 'ol' => 'biz', 'oid' => $org[1] );
}
$widget_url = 'https://yandex.ru/map-widget/v1/?' . http_build_query( $map_query + array( 'mode' => 'search', 'lang' => 'ru_RU', 'z' => 16 ) );
$map_url = $map_url ?: 'https://yandex.ru/maps/?' . http_build_query( $map_query );
?>
<section class="contacts" id="contacts">
	<div class="container">
		<div class="contacts__top">
			<div class="contacts__map-col">
				<iframe class="contacts__map" src="<?php echo esc_url( $widget_url ); ?>" title="<?php echo esc_attr( 'Яндекс Карты — ' . $b['address'] ); ?>" loading="lazy" allowfullscreen></iframe>
				<p class="contacts__metro"><?php echo emy_lines( $b['metro'] ); ?></p>
			</div>
			<div class="contacts__info">
				<h2 class="contacts__title"><?php echo emy_lines( $b['title'] ); ?></h2>
				<dl class="contacts__list">
					<div><dt><?php echo esc_html( $b['address_label'] ); ?></dt><dd><a href="<?php echo esc_url( $map_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $b['address'] ); ?></a></dd></div>
					<div><dt><?php echo esc_html( $b['hours_label'] ); ?></dt><dd><?php echo esc_html( $b['hours'] ); ?></dd></div>
					<div class="contacts__phone-row">
						<div><dt><?php echo esc_html( $b['phone_label'] ); ?></dt><dd><a class="contacts__phone" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^+0-9]/', '', $b['phone'] ) ); ?>"><?php echo esc_html( $b['phone'] ); ?></a></dd></div>
						<div class="contacts__socials"><?php emy_social( 'max' ); emy_social( 'telegram' ); emy_social( 'whatsapp' ); ?></div>
					</div>
				</dl>
			</div>
		</div>
		<?php get_template_part( 'template-parts/consultation' ); ?>
	</div>
	<?php get_template_part( 'template-parts/site-footer' ); ?>
</section>
