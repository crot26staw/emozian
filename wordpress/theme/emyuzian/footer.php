<?php if ( ! is_front_page() ) { get_template_part( 'template-parts/site-footer' ); } ?>
<?php if ( 'show' === emy_block( 'header' )['gift_button_visibility'] ) : ?>
	<a class="gift-button" <?php echo emy_nav_attrs( 'certificate' ); ?>><span>Подарочный сертификат</span></a>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
