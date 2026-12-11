<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', static function () {
	$screen = add_menu_page( 'Инструкция по управлению сайтом', 'Инструкция', 'edit_pages', 'emy-content-guide', 'emy_content_guide_page', 'dashicons-book-alt', 21 );
	add_action( 'admin_print_styles-' . $screen, static function () {
		wp_enqueue_style( 'emy-content-guide', get_theme_file_uri( 'guide/style.css' ), array(), '1.0' );
	} );
} );

function emy_content_guide_page() {
	if ( current_user_can( 'edit_pages' ) ) {
		require __DIR__ . '/page.php';
	}
}

function emy_guide_figure( $name, $caption, $steps ) {
	$url = get_theme_file_uri( 'guide/images/' . $name . '.webp' );
	?>
	<figure class="emy-guide-figure">
		<figcaption><?php echo esc_html( $caption ); ?></figcaption>
		<div class="emy-guide-example">
			<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( 'Увеличить снимок в новой вкладке — ' . $caption ); ?>">
				<img src="<?php echo esc_url( $url ); ?>" loading="lazy" decoding="async" alt="<?php echo esc_attr( 'Экран WordPress с отметками по шагам — ' . $caption ); ?>">
			</a>
			<ol><?php foreach ( $steps as $step ) : ?>
				<li><?php echo esc_html( $step ); ?></li>
			<?php endforeach; ?></ol>
		</div>
	</figure>
	<?php
}
