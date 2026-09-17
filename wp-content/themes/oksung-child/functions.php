<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'generatepress-parent',
		get_template_directory_uri() . '/style.css'
	);
	wp_enqueue_style(
		'oksung-child',
		get_stylesheet_uri(),
		[ 'generatepress-parent' ],
		wp_get_theme()->get( 'Version' )
	);
} );

require_once __DIR__ . '/inc/cpt.php';
require_once __DIR__ . '/inc/taxonomies.php';
require_once __DIR__ . '/inc/fields.php';

// ACF Local JSON: acf-json/ 필드 그룹 버전관리
add_filter( 'acf/settings/save_json', fn() => __DIR__ . '/acf-json' );
add_filter( 'acf/settings/load_json', function ( $paths ) {
	$paths[] = __DIR__ . '/acf-json';
	return $paths;
} );
