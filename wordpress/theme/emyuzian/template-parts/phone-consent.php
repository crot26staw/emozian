<?php
$consent_id = emy_consent_page_id();
$consent_url = $consent_id ? get_permalink( $consent_id ) : '';
$policy_url = get_privacy_policy_url();
$consent_html = preg_replace_callback(
	'~политикой\s+конфиденциальности|\bсогласие\b~iu',
	static function ( $match ) use ( $consent_url, $policy_url ) {
		$url = preg_match( '~^согласие$~iu', $match[0] ) ? $consent_url : $policy_url;
		return $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . $match[0] . '</a>' : $match[0];
	},
	emy_lines( emy_block( 'signup' )['consent'] )
);
?>
<label class="field<?php echo ! empty( $args['small'] ) ? ' field--sm' : ''; ?>">
	<span class="field__label"><?php echo esc_html( $args['label'] ); ?></span>
	<input class="field__control" type="tel" name="phone" autocomplete="tel" placeholder="+7 (___) ___-__-__" pattern="\+7 \([0-9]{3}\) [0-9]{3}-[0-9]{2}-[0-9]{2}" title="Формат номера: +7 (___) ___-__-__" required>
</label>
<label class="checkbox">
	<input type="checkbox" name="agree" required>
	<span><?php echo $consent_html; ?></span>
</label>
