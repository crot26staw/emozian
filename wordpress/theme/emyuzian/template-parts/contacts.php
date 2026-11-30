<?php
$b = emy_block( 'contacts' );
$map_url = emy_public_url( $b['map_url'] );
?>
<section class="contacts" id="contacts">
	<div class="container">
		<div class="contacts__top">
			<div class="contacts__map-col">
				<?php if ( $map_url ) : ?><a class="contacts__map" href="<?php echo esc_url( $map_url ); ?>" target="_blank" rel="noopener"><?php else : ?><div class="contacts__map"><?php endif; ?>
					<picture>
						<?php if ( emy_media_url( $b['mobile_image'] ) ) : ?><source media="(width &lt; 900px)" srcset="<?php echo esc_url( emy_media_url( $b['mobile_image'] ) ); ?>"><?php endif; ?>
						<?php echo emy_image( $b['image'], array( 'width' => 1348, 'height' => 614 ) ); ?>
					</picture>
				<?php echo $map_url ? '</a>' : '</div>'; ?>
				<p class="contacts__metro"><?php echo emy_lines( $b['metro'] ); ?></p>
			</div>
			<div class="contacts__info">
				<h2 class="contacts__title"><?php echo emy_lines( $b['title'] ); ?></h2>
				<dl class="contacts__list">
					<?php foreach ( array( 'address', 'hours' ) as $key ) : ?>
						<div><dt><?php echo esc_html( $b[ $key . '_label' ] ); ?></dt><dd><?php echo esc_html( $b[ $key ] ); ?></dd></div>
					<?php endforeach; ?>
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
