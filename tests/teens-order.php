<?php
// Run with: docker compose run --rm -T cli eval-file - < tests/teens-order.php
defined( 'WP_CLI' ) && WP_CLI || exit;

// Render the real sections in memory, leaving the editor's saved order untouched.
$teens = emy_block( 'teens' );
$cards = array_column( emy_initial_content()['teens']['cards'], null, 'target' );
$programs = array( 'dance', 'vocal', 'instruments' );
$originals = array();
foreach ( array( '012', '021', '102', '120', '201', '210' ) as $order ) {
	$expected = array();
	$teens['cards'] = array();
	foreach ( str_split( $order ) as $index ) {
		$id = 'teens-' . $programs[ $index ];
		$expected[] = $id;
		$teens['cards'][] = $cards[ '#' . $id ];
	}

	ob_start();
	get_template_part( 'template-parts/teens', null, $teens );
	$html = ob_get_clean();
	preg_match_all( '~<a href="[^"]*#(teens-[a-z]+)"~', $html, $links );
	preg_match_all( '~<section class="program[^"]*" id="([^"]+)".*?</section>~s', $html, $sections );
	if ( $expected !== $links[1] || $expected !== $sections[1] ) {
		WP_CLI::error( "Card and program order mismatch for $order." );
	}
	foreach ( $sections[0] as $i => $section ) {
		$id = $expected[ $i ];
		// Only the counter may change. Compare the entire gallery, offers and booking links.
		$body = preg_replace( '~<p class="program__tag">.*?</p>~s', '', $section );
		$originals[ $id ] ??= $body;
		if ( $body !== $originals[ $id ] || ! str_contains( $body, 'data-carousel' ) || ! str_contains( $body, 'class="offers ' ) ) {
			WP_CLI::error( "Incomplete or changed program $id for $order." );
		}
	}
}

$partial = array( $cards['#teens-vocal'], array(), $cards['#teens-dance'] );
foreach ( array( array(), $cards['#teens-vocal'] ) as $broken ) {
	$partial[1] = $broken;
	if ( emy_teens_program_order( $partial ) !== array( 'vocal', 'instruments', 'dance' ) ) {
		WP_CLI::error( 'A missing or repeated target shifted a valid section.' );
	}
}
WP_CLI::success( 'All six orders preserved complete program sections and card destinations.' );
