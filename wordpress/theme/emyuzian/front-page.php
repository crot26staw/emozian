<?php get_header(); ?>
<main>
	<div class="tunnel-journey">
		<?php get_template_part( 'template-parts/hero' ); ?>
		<div class="tunnel-chapter" id="teens">
			<div class="tunnel-sheet">
				<div class="chapter-smoke" aria-hidden="true"><canvas></canvas></div>
				<?php
				get_template_part( 'template-parts/teens' );
				foreach ( array( 'dance', 'vocal', 'instruments' ) as $program ) {
					get_template_part( 'template-parts/program', null, array( 'block' => $program ) );
				}
				?>
			</div>
		</div>
		<div class="tunnel-chapter" id="adults">
			<?php get_template_part( 'template-parts/audience', null, array( 'block' => 'adults' ) ); ?>
		</div>
	</div>
	<?php get_template_part( 'template-parts/audience', null, array( 'block' => 'kids' ) ); ?>
	<div class="page-tunnel">
		<div class="page-tunnel__backdrop" aria-hidden="true">
			<div class="page-tunnel__scene">
				<canvas></canvas>
				<div class="chapter-smoke page-tunnel__wall"><canvas></canvas></div>
			</div>
		</div>
		<?php
		foreach ( array( 'service', 'studio', 'reviews', 'signup', 'mentors', 'rent', 'contacts' ) as $section ) {
			get_template_part( 'template-parts/' . $section );
		}
		?>
	</div>
</main>
<?php get_template_part( 'template-parts/dialog' ); ?>
<?php get_footer(); ?>
