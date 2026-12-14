<section class="teens">
	<div class="section-label"><span><?php echo esc_html( $args['label'] ); ?></span></div>
	<div class="container">
		<header class="section-head">
			<p class="section-head__pre"><?php echo esc_html( $args['eyebrow'] ); ?></p>
			<h2 class="section-head__title teens__title"><?php echo emy_lines( $args['title'] ); ?></h2>
			<p class="section-head__text"><?php echo emy_lines( $args['text'] ); ?></p>
		</header>
		<div class="teens__cards" data-teens-cards>
			<?php foreach ( $args['cards'] as $i => $card ) : ?>
				<a <?php echo emy_nav_attrs( $card['target'] ); ?> class="dir-card<?php echo 1 === $i ? ' dir-card--default is-active' : ''; ?>">
					<span class="dir-card__num">/ <?php printf( '%02d', $i + 1 ); ?></span>
					<span class="dir-card__title"><?php echo emy_lines( $card['title'] ); ?></span>
					<span class="dir-card__photo-window" aria-hidden="true"><span class="dir-card__photo"><?php echo emy_content_media( $card, array( 'alt' => '' ) ); ?></span></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php
// Each card sets the position of its entire program, including the gallery and offers.
foreach ( emy_teens_program_order( $args['cards'] ) as $index => $program ) {
	get_template_part( 'template-parts/program', null, array( 'block' => $program, 'number' => $index + 1 ) );
}
