<?php
$b = emy_block( 'mentors' );
$mobile_icons = array( 'mentor-clef-mobile.svg', 'mentor-mic-mobile.svg', 'mentor-record-mobile.svg' );
$desktop_icons = array( 'icon-mentor-1.svg', 'icon-mic.svg', 'icon-mentor-3.svg' );
$variants = array( 'tall', 'rest', 'square' );
?>
<section class="mentors" id="mentors">
	<div class="container">
		<h2 class="mentors__title"><?php echo emy_lines( $b['title'] ); ?></h2>
		<div class="mentors__cards">
			<?php foreach ( $b['cards'] as $i => $card ) : ?>
				<article class="mentor-card<?php echo 1 === $i ? ' mentor-card--default' : ''; ?>">
					<span class="mentor-card__num">/ <?php printf( '%02d', $i + 1 ); ?></span>
					<picture>
						<source media="(width &lt; 900px)" srcset="<?php echo esc_url( emy_media_url( 'img/icons/' . $mobile_icons[ $i ] ) ); ?>">
						<?php echo emy_image( 'img/icons/' . $desktop_icons[ $i ], array( 'alt' => '', 'class' => 'mentor-card__icon mentor-card__icon--' . $variants[ $i ] ) ); ?>
					</picture>
					<?php if ( 1 === $i ) { echo emy_image( 'img/icons/icon-mentor-2.svg', array( 'alt' => '', 'class' => 'mentor-card__icon' ) ); } ?>
					<p class="mentor-card__text"<?php echo emy_attrs( array( 'style' => 2 === $i ? '--text-width: 23.125rem' : null ) ); ?>><?php echo emy_lines( $card['text'] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
