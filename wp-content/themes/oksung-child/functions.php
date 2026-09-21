<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'oksung-pretendard',
		'https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/static/pretendard.min.css',
		[],
		'1.3.9'
	);
	wp_enqueue_style(
		'oksung-outfit',
		'https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&display=swap',
		[],
		null
	);
	// GP가 generate-child로 style.css 로드 — 중복 enqueue 금지, 폰트 의존만 연결
	$styles = wp_styles();
	if ( isset( $styles->registered['generate-child'] ) ) {
		$deps   = $styles->registered['generate-child']->deps;
		$deps[] = 'oksung-pretendard';
		$deps[] = 'oksung-outfit';
		$styles->registered['generate-child']->deps = array_values( array_unique( $deps ) );
	}
	wp_enqueue_script(
		'oksung-front',
		get_stylesheet_directory_uri() . '/assets/front.js',
		[],
		wp_get_theme()->get( 'Version' ) . '.' . filemtime( get_stylesheet_directory() . '/assets/front.js' ),
		true
	);
	if ( is_front_page() || is_page_template( 'page-products.php' ) ) {
		if ( is_front_page() ) {
			wp_enqueue_script(
				'oksung-model-viewer',
				get_stylesheet_directory_uri() . '/assets/vendor/model-viewer.min.js',
				[],
				'3.4.0',
				true
			);
		}
		wp_enqueue_script( 'oksung-showroom-panel', get_stylesheet_directory_uri() . '/assets/showroom-panel.js', [], filemtime( get_stylesheet_directory() . '/assets/showroom-panel.js' ), true );
		wp_enqueue_script(
			'oksung-showroom',
			get_stylesheet_directory_uri() . '/assets/showroom.js',
			[ 'oksung-front', 'oksung-showroom-panel' ],
			wp_get_theme()->get( 'Version' ) . '.' . filemtime( get_stylesheet_directory() . '/assets/showroom.js' ),
			true
		);
	}
}, 20 );

add_filter( 'script_loader_tag', function ( $tag, $handle ) {
	if ( $handle === 'oksung-model-viewer' ) {
		$tag = str_replace( '<script ', '<script type="module" ', $tag );
	}
	return $tag;
}, 10, 2 );

add_action( 'wp_head', function () {
	echo '<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>' . "\n";
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
}, 0 );

require_once __DIR__ . '/inc/cpt.php';
require_once __DIR__ . '/inc/taxonomies.php';
require_once __DIR__ . '/inc/fields.php';
require_once __DIR__ . '/inc/mail.php';
require_once __DIR__ . '/inc/i18n.php';
require_once __DIR__ . '/inc/search.php';
require_once __DIR__ . '/inc/storage.php';
require_once __DIR__ . '/inc/showroom-payload.php';

/**
 * Brand asset URL under assets/brand/.
 */
function oksung_brand_asset( $file ) {
	return get_stylesheet_directory_uri() . '/assets/brand/' . ltrim( $file, '/' );
}

add_action( 'wp_head', function () {
	$ver = wp_get_theme()->get( 'Version' );
	$ico = esc_url( oksung_brand_asset( 'favicon.ico' ) );
	$png16 = esc_url( oksung_brand_asset( 'favicon-16.png' ) );
	$png32 = esc_url( oksung_brand_asset( 'favicon-32.png' ) );
	$png192 = esc_url( oksung_brand_asset( 'favicon-192.png' ) );
	$apple = esc_url( oksung_brand_asset( 'apple-touch-icon.png' ) );
	echo '<link rel="icon" href="' . $ico . '?v=' . esc_attr( $ver ) . '" sizes="16x16 32x32">' . "\n";
	echo '<link rel="icon" type="image/png" href="' . $png16 . '?v=' . esc_attr( $ver ) . '" sizes="16x16">' . "\n";
	echo '<link rel="icon" type="image/png" href="' . $png32 . '?v=' . esc_attr( $ver ) . '" sizes="32x32">' . "\n";
	echo '<link rel="icon" type="image/png" href="' . $png192 . '?v=' . esc_attr( $ver ) . '" sizes="192x192">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . $apple . '?v=' . esc_attr( $ver ) . '">' . "\n";
}, 1 );

// GeneratePress: logo URL + class (옥성공업 워드마크)
add_filter( 'generate_logo', fn() => oksung_brand_asset( 'oksung-logo.png' ) );

add_filter( 'generate_logo_attributes', function ( $attr ) {
	$attr['class'] = trim( ( $attr['class'] ?? '' ) . ' oksung-brand-logo custom-logo oksung-logo' );
	$attr['width'] = '991';
	$attr['height'] = '315';
	$attr['decoding'] = 'async';
	return $attr;
} );

// front-page 단일 H1 유지 (GP 헤더의 숨김 타이틀은 p로 출력)
add_filter( 'generate_site_title_output', function ( $output ) {
	if ( is_front_page() ) {
		return sprintf(
			'<p class="main-title"%3$s><a href="%1$s" rel="home">%2$s</a></p>',
			esc_url( apply_filters( 'generate_site_title_href', home_url( '/' ) ) ),
			esc_html( get_bloginfo( 'name' ) ),
			'microdata' === ( function_exists( 'generate_get_schema_type' ) ? generate_get_schema_type() : '' ) ? ' itemprop="headline"' : ''
		);
	}
	return $output;
} );

// 상단 데모 안내 배너 (BAGSHOW-38) — 전 페이지, 언어별 번역
add_action( 'wp_body_open', function () {
	echo '<p class="oksung-demo-banner" role="note">'
		. esc_html( oksung_t( '쇼룸 데모 사이트입니다 — 실제 주문·결제는 지원하지 않습니다.' ) )
		. '</p>';
} );

add_filter( 'generate_copyright', function ( $copyright ) {
	$notice = sprintf(
		'<p class="oksung-footer-notice">%s <a href="%s">%s</a></p>',
		esc_html( oksung_t( '본 사이트는 가방 부품 인터랙티브 쇼룸 데모입니다.' ) ),
		esc_url( oksung_page_url( 'inquiry' ) ),
		esc_html( oksung_t( '부품 문의' ) )
	);
	return $copyright . $notice;
} );

// 3D 모델 프리로드 — GLB 다운로드를 최대한 일찍 시작
add_action( 'wp_head', function () {
	if ( is_front_page() ) {
		printf(
			'<link rel="preload" href="%s" as="fetch" type="model/gltf-binary" crossorigin>' . "\n",
			esc_url( get_stylesheet_directory_uri() . '/assets/vendor/backpack-web.glb' )
		);
	}
}, 1 );

// ACF Local JSON: acf-json/ 필드 그룹 버전관리
add_filter( 'acf/settings/save_json', fn() => __DIR__ . '/acf-json' );
add_filter( 'acf/settings/load_json', function ( $paths ) {
	$paths[] = __DIR__ . '/acf-json';
	return $paths;
} );

// front-page 쇼룸 페이로드 캐시 무효화 (part/유형 변경 시) — 언어별 키 전부 삭제
function oksung_flush_showroom_payload() {
	$registered_langs = function_exists( 'pll_languages_list' ) ? pll_languages_list( [ 'fields' => 'slug' ] ) : [];
	$registered_langs = is_array( $registered_langs ) ? $registered_langs : [];
	$langs            = array_unique( array_merge( [ 'ko', 'en', 'ja', 'zh-cn' ], $registered_langs ) );
	foreach ( $langs as $l ) {
		delete_transient( 'oksung_showroom_payload_' . $l );
	}
	delete_transient( 'oksung_showroom_payload' );
}
add_action( 'save_post_part', 'oksung_flush_showroom_payload' );
add_action( 'save_post_bag_map', 'oksung_flush_showroom_payload' );
add_action( 'deleted_post', 'oksung_flush_showroom_payload' );
add_action( 'edited_part_type', 'oksung_flush_showroom_payload' );
add_action( 'created_part_type', 'oksung_flush_showroom_payload' );
add_action( 'delete_part_type', 'oksung_flush_showroom_payload' );

// stale wp-config/home 옵션 대비 — URL 출력을 정규 호스트(home 옵션)로 강제.
// 요청 호스트가 아닌 옵션 기준: 내부 헬스체크(Host: localhost)가 Polylang
// transient 같은 공유 캐시를 localhost URL로 오염시키는 것을 차단.
// 옵션 자체가 stale이면 아래 마이그레이션이 공인 도메인 요청에서 자동 교정.
$oksung_fix_url_host = function ( $url ) {
	// 정규 호스트 결정: home 옵션이 공인 도메인이면 그것(공유 캐시 오염 방지),
	// 옵션이 localhost로 stale이면 공인 요청 호스트로 대체(마이그레이션이 옵션 교정).
	$canon = '';
	$opt   = get_option( 'home' );
	if ( $opt && preg_match( '#^https?://#', $opt )
		&& ! preg_match( '#^https?://(localhost|127\.0\.0\.1)(:\d+)?(/|$)#i', $opt ) ) {
		$canon = $opt;
	} else {
		$req_host = $_SERVER['HTTP_HOST'] ?? '';
		if ( $req_host && ! preg_match( '#^(localhost|127\.0\.0\.1)(:\d+)?$#i', $req_host ) ) {
			$scheme = ( is_ssl() || ( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '' ) === 'https' ) ? 'https' : 'http';
			$canon  = $scheme . '://' . $req_host;
		}
	}
	if ( ! $canon ) {
		return $url; // 로컬 개발 등 — 그대로
	}
	$parts = wp_parse_url( $canon );
	$base  = ( $parts['scheme'] ?? 'http' ) . '://' . $parts['host']
		. ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
	return preg_replace( '#^https?://[^/]+#i', $base, $url, 1 );
};
add_filter( 'home_url', $oksung_fix_url_host );
add_filter( 'site_url', $oksung_fix_url_host );
add_filter( 'plugins_url', $oksung_fix_url_host );
add_filter( 'content_url', $oksung_fix_url_host );
add_filter( 'includes_url', $oksung_fix_url_host );

// pll_languages_list transient는 직렬화된 PLL_Language 객체에 URL이 박혀 있어
// 빌드 시점 호스트가 그대로 노출됨 — 읽기 시점에 정규 호스트로 재작성.
add_filter( 'transient_pll_languages_list', function ( $langs ) use ( $oksung_fix_url_host ) {
	if ( ! is_array( $langs ) ) {
		return $langs;
	}
	foreach ( $langs as $i => $lang ) {
		foreach ( [ 'home_url', 'search_url', 'flag_url' ] as $prop ) {
			if ( is_array( $lang ) && isset( $lang[ $prop ] ) && is_string( $lang[ $prop ] ) ) {
				$langs[ $i ][ $prop ] = $oksung_fix_url_host( $lang[ $prop ] );
			} elseif ( is_object( $lang ) && isset( $lang->$prop ) && is_string( $lang->$prop ) ) {
				$langs[ $i ]->$prop = $oksung_fix_url_host( $lang->$prop );
			}
		}
	}
	return $langs;
} );

// 매 요청: home/siteurl 옵션이 localhost로 굳어있고 요청이 공인 도메인이면 교정.
// 버전 게이트 밖에서 실행 — 첫 요청이 내부 헬스체크(Host: localhost)여도
// 공인 요청이 올 때까지 기다렸다가 교정 + pll transient 즉시 플러시.
add_action( 'init', function () {
	$req_host = sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) );
	if ( ! $req_host || preg_match( '#^(localhost|127\.0\.0\.1|[\d.]+)(:\d+)?$#', $req_host ) ) {
		return;
	}
	$fixed = false;
	foreach ( [ 'home', 'siteurl' ] as $opt ) {
		$cur = get_option( $opt );
		if ( $cur && preg_match( '#^https?://(localhost|127\.0\.0\.1)(:\d+)?(/|$)#i', $cur ) ) {
			$scheme = ( is_ssl() || ( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '' ) === 'https' ) ? 'https' : 'http';
			update_option( $opt, $scheme . '://' . $req_host );
			$fixed = true;
		}
	}
	if ( $fixed ) {
		oksung_flush_showroom_payload();
		delete_transient( 'pll_languages_list' );
		clean_taxonomy_cache( 'language' );
	}
}, 1 );

// 배포 시 1회 마이그레이션 — 테마 버전 변경 시 실행.
// (1) 페이로드 transient 플러시: 캐시된 절대 URL이 이전 호스트로 새던 문제 정리
// (2) 메뉴 커스텀 링크의 localhost/이전 호스트 절대 URL → 상대경로
// (3) Polylang 언어 목록 transient 삭제: 직렬화된 PLL_Language 객체에
//     home_url/flag_url이 이전 호스트로 박혀 있어 필터로도 못 고침
add_action( 'init', function () {
	$ver = wp_get_theme()->get( 'Version' );
	if ( get_option( 'oksung_deploy_ver' ) === $ver ) {
		return;
	}
	oksung_flush_showroom_payload();
	delete_transient( 'pll_languages_list' );
	clean_taxonomy_cache( 'language' );

	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	foreach ( get_posts( [ 'post_type' => 'nav_menu_item', 'posts_per_page' => -1 ] ) as $it ) {
		$u = get_post_meta( $it->ID, '_menu_item_url', true );
		if ( ! $u || ! preg_match( '#^https?://([^/]+)(.*)$#', $u, $m ) ) {
			continue;
		}
		if ( $m[1] === $host || preg_match( '#^(localhost|127\.0\.0\.1)(:\d+)?$#', $m[1] ) ) {
			update_post_meta( $it->ID, '_menu_item_url', $m[2] === '' ? '/' : $m[2] );
		}
	}
	update_option( 'oksung_deploy_ver', $ver );
} );

