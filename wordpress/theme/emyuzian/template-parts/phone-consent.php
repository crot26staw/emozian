<?php $policy = get_privacy_policy_url(); ?>
<label class="field<?php echo ! empty( $args['small'] ) ? ' field--sm' : ''; ?>">
	<span class="field__label"><?php echo esc_html( $args['label'] ); ?></span>
	<input class="field__control" type="tel" name="phone" autocomplete="tel" placeholder="+7 (___) ___-__-__" pattern="\+7 \([0-9]{3}\) [0-9]{3}-[0-9]{2}-[0-9]{2}" title="Формат номера: +7 (___) ___-__-__" required>
</label>
<label class="checkbox">
	<input type="checkbox" name="agree" required>
	<span><?php if ( $policy ) : ?><a href="<?php echo esc_url( $policy ); ?>" target="_blank" rel="noopener"><?php endif; ?><?php echo emy_lines( emy_block( 'signup' )['consent'] ); ?><?php if ( $policy ) : ?></a><?php endif; ?></span>
</label>
