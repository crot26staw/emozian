<?php
$b = emy_block( 'reviews' );
$url = emy_public_url( $b['rating_url'] );
$positions = array( 0, 20.0625, 44.3125, 11.4375, 38.5, 62.9375 );
?>
<section class="reviews" id="reviews">
	<div class="container">
		<div class="reviews__head">
			<div><h2 class="reviews__title"><?php echo emy_lines( $b['title'] ); ?></h2><p class="reviews__sub"><?php echo emy_lines( $b['subtitle'] ); ?></p></div>
			<?php if ( $url ) : ?><a class="rating" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php else : ?><span class="rating"><?php endif; ?>
				<span class="rating__logo"><?php echo emy_image( 'img/yandex-maps.webp', array( 'width' => 38, 'height' => 38 ) ); ?></span>
				<span class="rating__body">
					<span class="rating__row">
						<span class="rating__stars" aria-hidden="true"><?php for ( $i = 0; $i < min( 5, round( (float) $b['rating'] ) ); $i++ ) { echo emy_image( 'img/icons/star.svg' ); } ?></span>
						<span class="rating__value"><?php echo esc_html( str_replace( '.', ',', (string) (float) $b['rating'] ) ); ?>/5</span>
					</span>
					<span class="rating__count"><?php echo esc_html( emy_rating_count( $b['count'] ) ); ?> в Яндекс Картах</span>
				</span>
			<?php echo $url ? '</a>' : '</span>'; ?>
		</div>
		<div class="reviews__list">
			<?php foreach ( array_chunk( $b['cards'], 3, true ) as $row ) : ?>
				<div class="reviews__row">
					<?php foreach ( $row as $i => $card ) : ?>
						<blockquote class="review" style="--x: <?php echo $positions[ $i ]; ?>rem"><?php echo emy_content_media( $card, array( 'alt' => '', 'aria-hidden' => 'true' ) ); ?><p><?php echo emy_lines( $card['text'] ); ?></p></blockquote>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
