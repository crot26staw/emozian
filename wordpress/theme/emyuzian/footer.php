<?php
if ( ! is_front_page() ) {
	get_template_part( 'template-parts/site-footer' );
}
$booking_url = emy_public_url( emy_block( 'booking' )['booking_url'] );
$show_gift = 'show' === emy_block( 'header' )['gift_button_visibility'];
if ( $booking_url || $show_gift ) : ?>
	<div class="quick-actions">
		<?php if ( $booking_url ) : ?>
			<a class="booking-button" href="<?php echo esc_url( $booking_url ); ?>" target="_blank" rel="noopener">Онлайн-запись</a>
		<?php endif; ?>
		<?php if ( $show_gift ) : ?>
			<a class="gift-button" <?php echo emy_nav_attrs( 'certificate' ); ?>><span>Подарочный сертификат</span></a>
		<?php endif; ?>
	</div>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
