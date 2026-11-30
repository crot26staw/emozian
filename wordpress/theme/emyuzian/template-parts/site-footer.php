<?php $b = emy_block( 'footer' ); $policy = get_privacy_policy_url(); ?>
<footer class="footer">
	<div class="container footer__inner">
		<a <?php echo emy_nav_attrs( $b['rent_target'] ); ?> class="footer__nav-link"><?php echo esc_html( $b['rent_label'] ); ?></a>
		<a <?php echo emy_nav_attrs( 'certificate' ); ?> class="footer__nav-link"><?php echo esc_html( $b['gift_label'] ); ?></a>
		<?php if ( $policy ) : ?><a class="footer__link" href="<?php echo esc_url( $policy ); ?>"><?php echo esc_html( $b['privacy_label'] ); ?></a><?php else : ?><span class="footer__link"><?php echo esc_html( $b['privacy_label'] ); ?></span><?php endif; ?>
		<span class="footer__link"><?php echo esc_html( $b['credit'] ); ?></span>
	</div>
	<?php echo emy_image( 'img/icons/logo-outline.svg', array( 'class' => 'footer__logo', 'width' => 924, 'height' => 113 ) ); ?>
</footer>
