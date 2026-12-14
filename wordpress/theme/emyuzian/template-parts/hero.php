<?php $b = emy_block( 'hero' ); ?>
<section class="hero" id="top" aria-labelledby="hero-title">
	<div class="hero__scene">
		<?php echo emy_content_media( emy_named_media( $b, 'background', 'background' ), array( 'class' => 'hero__bg', 'aria-hidden' => 'true', 'alt' => '', 'width' => 1920, 'height' => 1080, 'fetchpriority' => 'high', 'loading' => 'eager' ) ); ?>
		<canvas class="hero__tunnel" aria-hidden="true"></canvas>
		<div class="hero__shade" aria-hidden="true"></div>
		<div class="hero__frame">
			<div class="hero__still"><?php echo emy_content_media( emy_named_media( $b, 'still', 'still' ), array( 'width' => 1440, 'height' => 720 ) ); ?></div>
			<div class="hero__content">
				<p class="hero__eyebrow"><?php echo esc_html( $b['eyebrow'] ); ?></p>
				<h1 class="hero__title" id="hero-title"><span class="hero__title-line1"><?php echo esc_html( $b['title_first'] ); ?></span><br><?php echo esc_html( $b['title_last'] ); ?></h1>
				<p class="hero__text"><?php echo emy_lines( $b['intro'] ); ?> <span><?php echo emy_lines( $b['intro_last'] ); ?></span></p>
			</div>
			<div class="hero__stage" role="group" aria-label="Направления и выступления студии">
				<?php foreach ( $b['cards'] as $card ) : ?>
					<a class="hero__card" href="<?php echo esc_url( emy_nav_target( $card['target'] ) ); ?>">
						<?php echo emy_content_media( $card, array( 'width' => 960, 'height' => 540, 'alt' => '', 'aria-hidden' => 'true' ) ); ?>
						<span class="hero__card-caption"><strong><?php echo esc_html( $card['title'] ); ?></strong><?php if ( '' !== $card['text'] ) : ?><span><?php echo emy_lines( $card['text'] ); ?></span><?php endif; ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
		<svg class="hero__scroll-hint" viewBox="0 0 40 40" fill="none" stroke="currentColor" aria-hidden="true">
			<circle cx="20" cy="20" r="18.5" stroke-opacity=".65" />
			<circle class="hero__scroll-progress" cx="20" cy="20" r="18.5" pathLength="1" transform="rotate(-90 20 20)" />
			<circle cx="20" cy="20" r="4" fill="currentColor" fill-opacity=".4" stroke-opacity=".7" />
			<path d="M15 13l5-4 5 4M15 27l5 4 5-4" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
		</svg>
	</div>
</section>
