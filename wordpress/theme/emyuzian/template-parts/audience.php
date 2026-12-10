<?php
$block = $args['block'];
$b = emy_block( $block );
$adults = 'adults' === $block;
?>
<section<?php echo emy_attrs( array(
	'class' => 'audience audience--' . $block . ( $adults ? ' tunnel-sheet' : '' ),
	'id'    => $adults ? null : $block,
) ); ?>>
	<?php if ( $adults ) : ?><div class="audience__intro-track"><div class="audience__intro"><?php endif; ?>
	<div class="section-label section-label--light"><span><?php echo esc_html( $b['label'] ); ?></span></div>
	<div class="container">
		<header class="section-head section-head--dark">
			<?php if ( $adults ) : ?><p class="section-head__pre"><?php echo esc_html( $b['eyebrow'] ); ?></p><?php endif; ?>
			<h2 class="section-head__title audience__title"><?php echo emy_lines( $b['title'] ); ?></h2>
			<?php if ( ! $adults ) : ?><p class="section-head__sub"><?php echo emy_lines( $b['subtitle'] ); ?></p><?php endif; ?>
			<p class="section-head__text"><?php echo emy_lines( $b['text'] ); ?></p>
		</header>
		<div class="audience__body<?php echo $adults ? '' : ' audience__body--reverse'; ?>">
			<?php if ( $adults ) : ?><div class="audience__media"><?php echo emy_image( $b['image'], array( 'width' => 871, 'height' => 785 ) ); ?></div><?php endif; ?>
			<ul class="points<?php echo $adults ? '' : ' points--reverse'; ?>">
				<?php foreach ( $b['points'] as $point ) : ?>
					<li class="points__item"><h3 class="points__title"><?php echo emy_lines( $point['title'] ); ?></h3><p class="points__text"><?php echo emy_lines( $point['text'] ); ?></p></li>
				<?php endforeach; ?>
			</ul>
			<?php if ( ! $adults ) : ?><div class="audience__media"><?php echo emy_image( $b['image'], array( 'width' => 780, 'height' => 811 ) ); ?></div><?php endif; ?>
		</div>
		<?php if ( $adults ) : ?></div></div></div><div class="container"><?php endif; ?>
		<?php get_template_part( 'template-parts/offers', null, array( 'block' => $block, 'offers' => $b['offers'] ) ); ?>
	</div>
</section>
