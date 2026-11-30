<?php $b = emy_block( 'studio' ); ?>
<section class="studio-video" id="studio">
	<div class="container"><div class="studio-video__frame">
		<video controls muted loop playsinline preload="none" poster="<?php echo esc_url( emy_media_url( $b['poster'] ) ); ?>" width="1920" height="1080" aria-label="<?php echo esc_attr( $b['label'] ); ?>">
			<?php if ( emy_media_url( $b['video'] ) ) : ?><source src="<?php echo esc_url( emy_media_url( $b['video'] ) ); ?>" type="video/mp4"><?php endif; ?>
		</video>
	</div></div>
</section>
