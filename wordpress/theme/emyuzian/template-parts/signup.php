<?php $b = emy_block( 'signup' ); ?>
<section class="signup" id="signup">
	<div class="container">
		<div class="signup__panel">
			<h2 class="form__title" id="signup-title"><?php echo emy_lines( $b['title'] ); ?><br><span><?php echo emy_lines( $b['subtitle'] ); ?></span></h2>
			<div class="signup__person">
				<div class="signup__photo">
					<picture>
						<?php if ( emy_media_url( $b['mobile_image'] ) ) : ?><source media="(width &lt; 900px)" srcset="<?php echo esc_url( emy_media_url( $b['mobile_image'] ) ); ?>"><?php endif; ?>
						<?php echo emy_image( $b['image'], array( 'width' => 960, 'height' => 473 ) ); ?>
					</picture>
				</div>
				<div class="signup__person-row">
					<div><p class="signup__name"><?php echo esc_html( $b['name'] ); ?></p><p class="signup__role"><?php echo esc_html( $b['role'] ); ?></p></div>
					<div class="signup__contact"><p class="signup__reply"><?php echo emy_lines( $b['reply'] ); ?></p><?php emy_social( 'max' ); emy_social( 'telegram' ); ?></div>
				</div>
			</div>
			<form class="form signup__form" aria-labelledby="signup-title" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<?php emy_lead_fields( 'trial' ); ?>
				<div class="form__row">
					<?php foreach ( array( 'direction' => 'directions', 'age' => 'ages' ) as $field => $options ) : ?>
						<label class="field field--<?php echo 'age' === $field ? 'age' : 'grow'; ?>">
							<span class="field__label"><?php echo esc_html( $b[ $field . '_label' ] ); ?></span>
							<select class="field__control" name="<?php echo esc_attr( $field ); ?>" required>
								<?php foreach ( $b[ $options ] as $choice ) : ?>
									<option><?php echo esc_html( $choice['title'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					<?php endforeach; ?>
				</div>
				<?php get_template_part( 'template-parts/phone-consent', null, array( 'label' => $b['phone_label'] ) ); ?>
				<div class="form__submit">
					<button class="btn btn--white btn--wide" type="submit"><?php echo esc_html( $b['button'] ); ?></button>
					<p class="form__note"><?php echo emy_lines( $b['note'] ); ?></p>
				</div>
			</form>
			<?php emy_lead_notice( 'trial' ); ?>
		</div>
	</div>
</section>
