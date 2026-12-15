<?php
$b          = emy_block( 'footer' );
$policy     = get_privacy_policy_url();
$consent_id = emy_consent_page_id();
$offer_id   = emy_offer_page_id();
?>
<footer class="footer">
	<div class="container footer__inner">
		<a <?php echo emy_nav_attrs( $b['rent_target'] ); ?> class="footer__nav-link"><?php echo esc_html( $b['rent_label'] ); ?></a>
		<a <?php echo emy_nav_attrs( 'certificate' ); ?> class="footer__nav-link"><?php echo esc_html( $b['gift_label'] ); ?></a>
		<?php if ( $consent_id ) : ?><a class="footer__link" href="<?php echo esc_url( get_permalink( $consent_id ) ); ?>"><?php echo esc_html( get_the_title( $consent_id ) ); ?></a><?php endif; ?>
		<?php if ( $policy ) : ?><a class="footer__link" href="<?php echo esc_url( $policy ); ?>"><?php echo esc_html( $b['privacy_label'] ); ?></a><?php else : ?><span class="footer__link"><?php echo esc_html( $b['privacy_label'] ); ?></span><?php endif; ?>
		<?php if ( $offer_id ) : ?><a class="footer__link" href="<?php echo esc_url( get_permalink( $offer_id ) ); ?>"><?php echo esc_html( get_the_title( $offer_id ) ); ?></a><?php endif; ?>
		<span class="footer__link"><?php echo esc_html( $b['credit'] ); ?></span>
	</div>
	<?php echo emy_image( 'img/icons/logo-outline.svg', array( 'class' => 'footer__logo', 'width' => 924, 'height' => 113 ) ); ?>
</footer>
