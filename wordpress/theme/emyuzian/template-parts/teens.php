<?php $b = emy_block( 'teens' ); ?>
<section class="teens" id="teens">
	<div class="section-label"><span><?php echo esc_html( $b['label'] ); ?></span></div>
	<div class="container">
		<header class="section-head">
			<p class="section-head__pre"><?php echo esc_html( $b['eyebrow'] ); ?></p>
			<h2 class="section-head__title teens__title"><?php echo emy_lines( $b['title'] ); ?></h2>
			<p class="section-head__text"><?php echo emy_lines( $b['text'] ); ?></p>
		</header>
		<div class="teens__cards" data-teens-cards>
			<?php foreach ( $b['cards'] as $i => $card ) : ?>
				<a <?php echo emy_nav_attrs( $card['target'] ); ?> class="dir-card<?php echo 1 === $i ? ' dir-card--default is-active' : ''; ?>">
					<span class="dir-card__num">/ <?php printf( '%02d', $i + 1 ); ?></span>
					<span class="dir-card__title"><?php echo emy_lines( $card['title'] ); ?></span>
					<span class="dir-card__photo-window" aria-hidden="true"><span class="dir-card__photo"><?php echo emy_image( $card['image'], array( 'alt' => '' ) ); ?></span></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
