<?php $b = emy_block( 'hero' ); ?>
<section class="hero" id="top" aria-labelledby="hero-title">
	<div class="hero__scene">
		<?php echo emy_image( $b['background'], array( 'class' => 'hero__bg', 'alt' => '', 'width' => 1920, 'height' => 1080, 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
		<div class="hero__shade" aria-hidden="true"></div>
		<div class="hero__frame">
			<div class="hero__still"><?php echo emy_image( $b['still'], array( 'width' => 1440, 'height' => 720 ) ); ?></div>
			<div class="hero__content">
				<p class="hero__eyebrow"><?php echo esc_html( $b['eyebrow'] ); ?></p>
				<h1 class="hero__title" id="hero-title"><span class="hero__title-line1"><?php echo esc_html( $b['title_first'] ); ?></span><br><?php echo esc_html( $b['title_last'] ); ?></h1>
				<p class="hero__text"><?php echo emy_lines( $b['intro'] ); ?> <span><?php echo emy_lines( $b['intro_last'] ); ?></span></p>
			</div>
			<div class="hero__stage" role="group" aria-label="Направления и выступления студии">
				<?php foreach ( $b['cards'] as $card ) : ?>
					<a class="hero__card" href="<?php echo esc_url( emy_nav_target( $card['target'] ) ); ?>">
						<video <?php echo emy_attrs( array( 'src' => emy_media_url( $card['video'] ) ?: null, 'poster' => emy_media_url( $card['poster'] ) ?: null ) ); ?> width="960" height="540" muted loop playsinline preload="none" aria-hidden="true"></video>
						<span class="hero__card-caption"><strong><?php echo esc_html( $card['title'] ); ?></strong><span><?php echo emy_lines( $card['text'] ); ?></span></span>
					</a>
				<?php endforeach; ?>
			</div>
			<button class="hero__next" type="button" aria-label="Следующий экран">
				<svg viewBox="0 0 38 38" aria-hidden="true"><circle cx="19" cy="19" r="17.5"/><circle class="hero__progress" cx="19" cy="19" r="17.5" pathLength="1"/></svg>
			</button>
		</div>
	</div>
</section>
