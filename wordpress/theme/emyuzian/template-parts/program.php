<?php
$block = $args['block'];
$b = emy_block( $block );
// Renumber the standard suffix without changing the saved label or custom text.
$label = preg_replace( '~/\s*\K0[1-3](?=\s*$)~u', sprintf( '%02d', $args['number'] ), $b['label'] );
$slides = array_slice( $b['slides'], 0, 5 );
?>
<section class="program<?php echo 'instruments' === $block ? ' program--3' : ''; ?>" id="teens-<?php echo esc_attr( $block ); ?>">
	<?php if ( 'vocal' === $block ) : ?>
		<svg class="program__defs" aria-hidden="true" focusable="false">
			<filter id="carousel-tint" color-interpolation-filters="sRGB"><feColorMatrix type="matrix" values="0.7345 -0.1707 0.3958 0 0.0684 -0.0236 1.1495 -0.1168 0 -0.0073 -0.1334 -0.0429 1.0635 0 -0.1526 0 0 0 1 0"/></filter>
			<filter id="carousel-warm" color-interpolation-filters="sRGB"><feColorMatrix type="matrix" values="0.9792 0.0311 0.0559 0 0.0222 -0.0317 1.0363 -0.0148 0 -0.0085 -0.0815 -0.0255 1.0317 0 -0.0178 0 0 0 1 0"/></filter>
		</svg>
	<?php endif; ?>
	<div class="program__glow" aria-hidden="true"></div>
	<div class="container program__inner">
		<p class="program__tag"><?php echo esc_html( $label ); ?></p>
		<h2 class="program__title"><?php echo emy_lines( $b['title'] ); ?></h2>
		<?php if ( count( $slides ) === 5 ) : ?>
			<div class="carousel" data-carousel>
				<div class="carousel__stage" role="group" aria-label="Галерея" aria-keyshortcuts="ArrowLeft ArrowRight" tabindex="0"><div class="carousel__orbit">
					<?php foreach ( $slides as $i => $slide ) : ?>
						<figure class="carousel__slide" data-pos="<?php echo (int) $i - 2; ?>" data-caption="<?php echo esc_attr( $slide['caption'] ); ?>"<?php if ( 2 !== $i ) { echo ' aria-hidden="true"'; } ?>>
							<?php
							$image_attrs = array();
							if ( 'vocal' === $block && 0 === $i ) {
								$image_attrs['style'] = 'object-position: center 25%';
							}
							?>
							<span class="carousel__plate"><?php echo emy_content_media( $slide, $image_attrs ); ?></span>
						</figure>
					<?php endforeach; ?>
				</div></div>
				<div class="carousel__nav">
					<button class="carousel__btn" type="button" data-carousel-prev aria-label="Предыдущий слайд"><?php echo emy_image( 'img/icons/arrow-prev.svg' ); ?></button>
					<button class="carousel__btn" type="button" data-carousel-next aria-label="Следующий слайд"><?php echo emy_image( 'img/icons/arrow-next.svg' ); ?></button>
				</div>
				<p class="carousel__caption<?php echo 'dance' === $block ? '' : ' carousel__caption--narrow'; ?>" data-carousel-caption aria-live="polite" aria-atomic="true"><?php echo esc_html( $slides[2]['caption'] ); ?></p>
			</div>
		<?php endif; ?>
		<?php get_template_part( 'template-parts/offers', null, array( 'block' => $block, 'offers' => $b['offers'] ) ); ?>
	</div>
</section>
