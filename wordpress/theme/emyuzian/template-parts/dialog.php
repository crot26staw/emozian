<?php $b = emy_block( 'dialog' ); ?>
<dialog class="lead-dialog" id="lead-dialog" aria-labelledby="lead-dialog-title" aria-describedby="lead-dialog-context" data-lenis-prevent
	data-trial-title="<?php echo esc_attr( $b['trial_title'] ); ?>" data-booking-title="<?php echo esc_attr( $b['booking_title'] ); ?>"
	data-trial-submit="<?php echo esc_attr( $b['trial_submit'] ); ?>" data-booking-submit="<?php echo esc_attr( $b['booking_submit'] ); ?>"
	data-error="<?php echo esc_attr( $b['error'] ); ?>">
	<div class="lead-dialog__panel">
		<header class="lead-dialog__header">
			<p id="lead-dialog-context"></p>
			<button class="lead-dialog__close" type="button" aria-label="<?php echo esc_attr( $b['close_label'] ); ?>">
				<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
			</button>
			<h2 id="lead-dialog-title"></h2>
		</header>
		<form class="lead-dialog__form" aria-labelledby="lead-dialog-title" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<?php emy_lead_fields( 'trial' ); ?>
			<label class="field">
				<span class="field__label"><?php echo esc_html( $b['name_label'] ); ?></span>
				<input class="field__control" type="text" name="name" autocomplete="name" maxlength="100" pattern=".*\p{L}.*" title="Введите имя" required>
			</label>
			<?php get_template_part( 'template-parts/phone-consent', null, array( 'label' => emy_block( 'signup' )['phone_label'] ) ); ?>
			<button class="btn btn--white" type="submit"></button>
			<p class="emy-lead-status" role="status"></p>
		</form>
	</div>
</dialog>
