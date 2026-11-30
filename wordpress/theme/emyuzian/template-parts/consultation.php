<?php $b = emy_block( 'consultation' ); ?>
<form class="cta" aria-labelledby="consultation-title" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
	<?php emy_lead_fields( 'consultation' ); ?>
	<div class="cta__head">
		<h2 class="cta__title" id="consultation-title"><?php echo emy_lines( $b['title'] ); ?></h2>
		<div class="cta__aside"><span class="cta__badge"><?php echo esc_html( $b['badge'] ); ?></span><p class="cta__text"><?php echo emy_lines( $b['text'] ); ?></p></div>
	</div>
	<div class="cta__form">
		<?php get_template_part( 'template-parts/phone-consent', null, array( 'label' => $b['phone_label'], 'small' => true ) ); ?>
		<button class="btn btn--white btn--cta" type="submit"><?php echo esc_html( $b['button'] ); ?></button>
	</div>
</form>
<?php emy_lead_notice( 'consultation' ); ?>
