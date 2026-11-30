<?php
$b = emy_block( 'rent' );
$positions = array( array( 38.375, 3.5625 ), array( 45.75, 7.5625 ), array( 52.8125, 11.5625 ) );
?>
<section class="rent" id="rent">
	<div class="container rent__inner">
		<div class="rent__text"><h2 class="rent__title"><?php echo emy_lines( $b['title'] ); ?></h2><p class="rent__note"><?php echo emy_lines( $b['note'] ); ?></p></div>
		<div class="rent__stack">
			<?php foreach ( $b['halls'] as $i => $hall ) : ?>
				<article class="hall-card" style="--x: <?php echo $positions[ $i ][0]; ?>rem; --y: <?php echo $positions[ $i ][1]; ?>rem">
					<div class="hall-card__photo"><?php echo emy_image( $hall['image'] ); ?></div>
					<div class="hall-card__row">
						<h3 class="hall-card__title"><?php echo emy_lines( $hall['title'] ); ?></h3>
						<p class="hall-card__price"><b><?php echo esc_html( $hall['price'] ); ?></b> <span><?php echo esc_html( $hall['unit'] ); ?></span></p>
					</div>
					<a <?php echo emy_booking_attrs( $hall, 'hall' ); ?> class="btn btn--white btn--block"><?php echo esc_html( $hall['button'] ); ?></a>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
