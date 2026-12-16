<?php
$block = $args['block'];
$light = in_array( $block, array( 'kids', 'adults' ), true );
?>
<div class="offers offers--<?php echo count( $args['offers'] ); ?>">
	<?php foreach ( $args['offers'] as $i => $offer ) : ?>
		<article class="offer<?php echo $light ? ' offer--light' : ( 'instruments' === $block ? ' offer--compact' : '' ); ?>">
			<div class="offer__info">
				<div>
					<h3 class="offer__title"><?php echo emy_lines( $offer['title'] ); ?></h3>
					<p class="offer__text<?php echo 'kids' === $block && 1 === $i ? ' offer__text--wide' : ''; ?>"><?php echo emy_lines( $offer['text'] ); ?></p>
				</div>
				<?php if ( $light ) : ?><div class="offer__prices"><?php endif; ?>
				<?php foreach ( $offer['prices'] as $price ) : ?>
					<div class="price">
						<span class="price__label"><?php echo esc_html( $price['label'] ); ?></span>
						<span class="price__value"><?php echo preg_replace( '/^(от)\h+(?=\d)/iu', '<span class="price__from">$1</span>&nbsp;', esc_html( $price['amount'] ) ); ?></span>
					</div>
				<?php endforeach; ?>
				<?php if ( $light ) : ?></div><?php endif; ?>
			</div>
			<a <?php echo emy_booking_attrs( $offer, 'program', $light ? $block : 'teens' ); ?> class="btn btn--<?php echo $light ? 'blue' : 'white'; ?>"><?php echo esc_html( $offer['button'] ); ?></a>
		</article>
	<?php endforeach; ?>
</div>
