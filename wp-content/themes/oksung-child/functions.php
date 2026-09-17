<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'oksung-child',
		get_stylesheet_uri(),
		[],
		wp_get_theme()->get( 'Version' )
	);
} );

require_once __DIR__ . '/inc/cpt.php';
require_once __DIR__ . '/inc/taxonomies.php';
require_once __DIR__ . '/inc/fields.php';
require_once __DIR__ . '/inc/mail.php';
require_once __DIR__ . '/inc/i18n.php';

add_filter( 'generate_copyright', function ( $copyright ) {
	$notice = sprintf(
		'<p class="oksung-footer-notice">%s <a href="%s">%s</a></p>',
		esc_html( oksung_t( '본 사이트는 제품 쇼룸입니다. 온라인 주문·결제는 제공하지 않습니다.' ) ),
		esc_url( home_url( '/inquiry/' ) ),
		esc_html( oksung_t( '부품 문의' ) )
	);
	return $copyright . $notice;
} );

// ACF Local JSON: acf-json/ 필드 그룹 버전관리
add_filter( 'acf/settings/save_json', fn() => __DIR__ . '/acf-json' );
add_filter( 'acf/settings/load_json', function ( $paths ) {
	$paths[] = __DIR__ . '/acf-json';
	return $paths;
} );
