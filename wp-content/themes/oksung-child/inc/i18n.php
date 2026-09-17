<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// chrome 문자열 번역: Polylang 있으면 pll__, 없으면 원문
function oksung_t( $string ) {
	return function_exists( 'pll__' ) ? pll__( $string ) : $string;
}

add_action( 'init', function () {
	if ( ! function_exists( 'pll_register_string' ) ) {
		return;
	}
	foreach ( [
		'가방 부품 디지털 쇼룸',
		'이 부품 문의',
		'부품 문의하기',
		'부품 유형',
		'스펙',
		'이미지 없음',
		'등록된 부품이 없습니다.',
		'가방 부품 바로가기',
		'부품 위치도',
		'본 쇼룸은 제품 소개용입니다. 핫스팟(부품 위치)을 클릭하면 부품 상세로 이동합니다. 온라인 주문·결제·3D 뷰어는 제공하지 않습니다.',
		'본 사이트는 제품 쇼룸입니다. 온라인 주문·결제·3D 뷰어는 제공하지 않습니다.',
		'부품이 필요하신가요?',
		'부품 문의',
		'문의 폼 준비 중입니다.',
		'문의',
		'검색',
		'검색어를 입력하세요',
		'검색 결과가 없습니다.',
	] as $s ) {
		pll_register_string( $s, $s, 'oksung' );
	}
} );

// 네비에 언어 전환 항목 (Polylang 활성 시)
add_filter( 'wp_nav_menu_items', function ( $items, $args ) {
	if ( ( $args->theme_location ?? '' ) !== 'primary' || ! function_exists( 'pll_the_languages' ) ) {
		return $items;
	}
	foreach ( pll_the_languages( [ 'raw' => 1 ] ) as $lang ) {
		$items .= sprintf(
			'<li class="menu-item lang-item %s"><a href="%s">%s</a></li>',
			$lang['current_lang'] ? 'current-lang' : '',
			esc_url( $lang['url'] ),
			esc_html( strtoupper( $lang['slug'] ) )
		);
	}
	return $items;
}, 10, 2 );
