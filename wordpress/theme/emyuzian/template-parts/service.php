<?php
$b = emy_block( 'service' );
// Slots and line lengths follow the desktop composition in the design.
$positions = array(
	array( 1.5, 19.25, null ), array( 7.25, 8.125, 27.9375 ), array( 8.9375, 44.4375, null ),
	array( 60.5, 6, 23.25 ), array( 43.375, 32.4375, 23.25 ), array( 65.5, 43.875, 20.25 ),
);
?>
<section class="service" id="service">
	<div class="service__scene"><h2 class="service__title"><?php echo emy_lines( $b['title'] ); ?></h2><div class="service__cover" aria-hidden="true"></div></div>
	<div class="service__inner">
		<?php foreach ( $b['cards'] as $i => $card ) : ?>
			<?php
			list( $x, $y, $width ) = $positions[ $i ];
			$media = emy_content_media( $card );
			?>
			<article class="service-card" style="--x: <?php echo $x; ?>rem; --y: <?php echo $y; ?>rem">
				<?php if ( '' !== $media ) : ?><div class="service-card__photo"><?php echo $media; ?></div><?php endif; ?>
				<h3 class="service-card__title"><?php echo emy_lines( $card['title'] ); ?></h3>
				<p class="service-card__text"<?php echo emy_attrs( array( 'style' => $width ? '--text-width: ' . $width . 'rem' : null ) ); ?>><?php echo emy_lines( $card['text'] ); ?></p>
			</article>
		<?php endforeach; ?>
	</div>
</section>
