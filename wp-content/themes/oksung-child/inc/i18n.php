<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/i18n-map.php';

// chrome 문자열 번역: 언어별 정적 맵 우선 → Polylang pll__ → 원문
function oksung_t( $string ) {
	static $map = null;
	if ( null === $map ) {
		$map = oksung_i18n_map();
	}
	$lang = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : '';
	if ( $lang && isset( $map[ $lang ][ $string ] ) ) {
		return $map[ $lang ][ $string ];
	}
	return function_exists( 'pll__' ) ? pll__( $string ) : $string;
}

// showroom.js용 번역 문자열 번들 — front-page/products JSON에 주입
function oksung_js_i18n() {
	return [
		'panelCount'   => oksung_t( '%1$d개 표시 / 총 %2$d개' ),
		'specs'        => oksung_t( '스펙' ),
		'viewDetails'  => oksung_t( '자세히 보기' ),
		'inquirePart'  => oksung_t( '이 부품 문의' ),
		'allParts'     => oksung_t( '전체 부품' ),
		'countFmt'     => oksung_t( '%1$d개 표시 / 총 %2$d개' ),
		'viewFmt'      => oksung_t( '%1$s %2$d개 보기' ),
		'exploreFmt'   => oksung_t( '%s 컬렉션을 탐색합니다.' ),
		'thisPart'     => oksung_t( '해당 부품' ),
		'imgAltFmt'    => oksung_t( '%s 제품 이미지' ),
		'detailFmt'    => oksung_t( '%1$s (%2$s) 상세 보기' ),
		'fallbackHelp' => oksung_t( '가방 이미지의 마커를 클릭하거나 아래 목록에서 부품을 확인하세요.' ),
		'specMaterial' => oksung_t( '재질' ),
		'specSize'     => oksung_t( '규격' ),
		'specColor'    => oksung_t( '색상' ),
		'loadMoreFmt'  => oksung_t( '더 보기 (남은 %d개)' ),
	];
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

// ko 페이지 slug → 현재 언어 번역 페이지의 상대 URL (Polylang 연결 기준).
// 번역 없으면 ko 페이지, Polylang 없으면 /{slug}/ 폴백.
function oksung_page_url( $slug ) {
	$page = get_page_by_path( trim( $slug, '/' ), OBJECT, 'page' );
	if ( ! $page ) {
		return '/' . trim( $slug, '/' ) . '/';
	}
	if ( function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
		$tid = pll_get_post( $page->ID, pll_current_language( 'slug' ) );
		if ( $tid ) {
			return wp_make_link_relative( get_permalink( $tid ) );
		}
	}
	return wp_make_link_relative( get_permalink( $page->ID ) );
}

// 각 언어별 현재 페이지 번역 URL 매핑 함수
function oksung_get_language_switcher_urls() {
	if ( ! function_exists( 'pll_languages_list' ) ) {
		return [];
	}

	$current_lang  = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : 'ko';
	$default_lang  = function_exists( 'pll_default_language' ) ? pll_default_language( 'slug' ) : 'ko';
	$raw_languages = function_exists( 'pll_the_languages' ) ? pll_the_languages( [ 'raw' => 1 ] ) : [];

	$current_uri = $_SERVER['REQUEST_URI'] ?? '/';
	$parsed_path = wp_parse_url( $current_uri, PHP_URL_PATH ) ?: '/';

	// 현재 path에서 기존 언어 prefix 제거하여 clean_path 추출
	$clean_path = $parsed_path;
	$all_slugs  = pll_languages_list( [ 'fields' => 'slug' ] );
	if ( ! is_array( $all_slugs ) || empty( $all_slugs ) ) {
		return [];
	}
	foreach ( $all_slugs as $s ) {
		if ( preg_match( '#^/' . preg_quote( $s, '#' ) . '(/.*)?$#', $clean_path, $matches ) ) {
			$clean_path = ! empty( $matches[1] ) ? $matches[1] : '/';
			break;
		}
	}
	if ( empty( $clean_path ) ) {
		$clean_path = '/';
	}

	$results = [];
	$site_host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	foreach ( $all_slugs as $slug ) {
		$lang_obj = PLL()->model->languages->get( $slug );
		if ( ! $lang_obj ) {
			continue;
		}

		$raw_info = $raw_languages[ $slug ] ?? null;
		$url      = '';

		// 1. Polylang이 제공하는 번역 URL 검사 (홈이 아니거나 현재 요청이 실제 홈인 경우 채택)
		if ( ! empty( $raw_info['url'] ) ) {
			$raw_url      = $raw_info['url'];
			$raw_url_host = wp_parse_url( $raw_url, PHP_URL_HOST );
			if ( $site_host && $raw_url_host && $raw_url_host !== $site_host ) {
				$raw_url = '';
			}
			$home_url = function_exists( 'pll_home_url' ) ? pll_home_url( $slug ) : home_url( '/' . $slug . '/' );
			$is_home_request = ( $clean_path === '/' || $clean_path === '' );

			if ( $raw_url && ( $is_home_request || rtrim( $raw_url, '/' ) !== rtrim( $home_url, '/' ) ) ) {
				$url = $raw_url;
			}
		}

		// 2. Polylang 번역본이 없거나 메인(홈)으로 fallback된 경우: 현재 clean_path 유지
		if ( empty( $url ) ) {
			if ( $slug === $default_lang ) {
				$url = home_url( $clean_path );
			} else {
				$url = home_url( '/' . $slug . ( str_starts_with( $clean_path, '/' ) ? $clean_path : '/' . $clean_path ) );
			}
			$query = wp_parse_url( $current_uri, PHP_URL_QUERY );
			if ( $query ) {
				$url .= '?' . $query;
			}
		}

		$labels = [
			'ko'    => '한국어 (KO)',
			'en'    => 'English (EN)',
			'ja'    => '日本語 (JA)',
			'zh-cn' => '中文 (ZH)',
		];
		$label = $labels[ $slug ] ?? strtoupper( $slug );

		// same-origin 보장 — wp-config/home 옵션이 stale해도 경로만 사용
		$path  = wp_parse_url( $url, PHP_URL_PATH ) ?: '/';
		$query = wp_parse_url( $url, PHP_URL_QUERY );
		$rel   = $path . ( $query ? '?' . $query : '' );

		$results[ $slug ] = [
			'slug'       => $slug,
			'name'       => $lang_obj->name,
			'label'      => $label,
			'url'        => $rel,
			'flag'       => $lang_obj->flag_url,
			'is_current' => ( $slug === $current_lang ),
		];
	}

	return $results;
}

// 네비에 언어 전환 select 드롭다운 항목 (Polylang 활성 시)
add_filter( 'wp_nav_menu_items', function ( $items, $args ) {
	if ( ( $args->theme_location ?? '' ) !== 'primary' || ! function_exists( 'pll_languages_list' ) ) {
		return $items;
	}

	$lang_urls = oksung_get_language_switcher_urls();
	if ( empty( $lang_urls ) ) {
		return $items;
	}

	$options_html   = '';
	$compat_classes = [];
	$current_flag   = '';

	foreach ( $lang_urls as $slug => $data ) {
		$compat_classes[] = 'lang-item-' . esc_attr( $slug );
		if ( $data['is_current'] ) {
			$current_flag = $data['flag'];
		}
		$selected = $data['is_current'] ? ' selected="selected"' : '';
		$options_html .= sprintf(
			'<option value="%1$s" class="lang-item-%2$s"%3$s>%4$s</option>',
			esc_url( $data['url'] ),
			esc_attr( $slug ),
			$selected,
			esc_html( $data['label'] )
		);
	}

	if ( empty( $current_flag ) && ! empty( $lang_urls ) ) {
		$first = reset( $lang_urls );
		$current_flag = $first['flag'];
	}

	$flag_html = $current_flag ? sprintf(
		'<img src="%1$s" alt="" class="lang-flag" width="18" height="12" />',
		esc_url( $current_flag )
	) : '';

	$select_html = sprintf(
		'<li class="menu-item lang-item lang-select-item %1$s">' .
		'<div class="oksung-lang-wrapper">' .
		'%4$s' .
		'<label for="oksung-lang-select" class="screen-reader-text">%2$s</label>' .
		'<select id="oksung-lang-select" class="oksung-lang-select" onchange="if(this.value){location.href=this.value;}" aria-label="%2$s">' .
		'%3$s' .
		'</select>' .
		'</div>' .
		'</li>',
		esc_attr( implode( ' ', $compat_classes ) ),
		esc_attr( oksung_t( '언어 선택' ) ),
		$options_html,
		$flag_html
	);

	return $items . $select_html;
}, 10, 2 );
