<?php get_header(); ?>
<main>
	<?php
	get_template_part( 'template-parts/hero' );
	get_template_part( 'template-parts/teens' );
	foreach ( array( 'dance', 'vocal', 'instruments' ) as $program ) {
		get_template_part( 'template-parts/program', null, array( 'block' => $program ) );
	}
	foreach ( array( 'adults', 'kids' ) as $audience ) {
		get_template_part( 'template-parts/audience', null, array( 'block' => $audience ) );
	}
	foreach ( array( 'service', 'studio', 'reviews', 'signup', 'mentors', 'rent', 'contacts' ) as $section ) {
		get_template_part( 'template-parts/' . $section );
	}
	?>
</main>
<?php get_template_part( 'template-parts/dialog' ); ?>
<?php get_footer(); ?>
