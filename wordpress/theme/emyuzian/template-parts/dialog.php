<?php $b = emy_block( 'dialog' ); ?>
<dialog class="lead-dialog" id="lead-dialog" aria-labelledby="lead-dialog-title" data-lenis-prevent
	data-trial-title="<?php echo esc_attr( $b['trial_title'] ); ?>" data-booking-title="<?php echo esc_attr( $b['booking_title'] ); ?>"
	data-booking-submit="<?php echo esc_attr( $b['booking_submit'] ); ?>" data-success="<?php echo esc_attr( $b['success'] ); ?>" data-error="<?php echo esc_attr( $b['error'] ); ?>">
	<div class="lead-dialog__panel">
		<header class="lead-dialog__header">
			<h2 id="lead-dialog-title"></h2>
			<button class="lead-dialog__close" type="button" aria-label="<?php echo esc_attr( $b['close_label'] ); ?>">
				<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
			</button>
		</header>
	</div>
</dialog>
