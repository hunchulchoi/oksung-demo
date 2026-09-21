<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Relevanssi 인덱스 설정: part 제목 + specs + part_type 유형명 (매 요청 assert — 동일 값이면 쓰기 없음)
add_action( 'init', function () {
	// 플러그인 파일은 있으나 비활성이면 1회 자동 활성화 (배포 DB에 active_plugins 누락 대비)
	if ( ! function_exists( 'relevanssi_do_query' ) && ! get_option( 'oksung_relevanssi_activated' ) ) {
		$rel = WP_PLUGIN_DIR . '/relevanssi/relevanssi.php';
		if ( file_exists( $rel ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
			activate_plugin( 'relevanssi/relevanssi.php' );
			update_option( 'oksung_relevanssi_activated', 1 );
		}
	}
	if ( ! function_exists( 'relevanssi_do_query' ) ) {
		return;
	}
	if ( get_option( 'relevanssi_index_post_types' ) !== [ 'part' ] ) {
		update_option( 'relevanssi_index_post_types', [ 'part' ] );
	}
	if ( get_option( 'relevanssi_index_taxonomies_list' ) !== [ 'part_type' ] ) {
		update_option( 'relevanssi_index_taxonomies_list', [ 'part_type' ] );
	}
	if ( get_option( 'relevanssi_index_fields' ) !== 'specs' ) {
		update_option( 'relevanssi_index_fields', 'specs' );
	}
	if ( (int) get_option( 'relevanssi_min_word_length' ) !== 2 ) {
		update_option( 'relevanssi_min_word_length', 2 ); // 한글 2글자 토큰(재질/부품 등) 인덱스
	}
	if ( get_option( 'relevanssi_enabled' ) !== 'on' ) {
		update_option( 'relevanssi_enabled', 'on' ); // 검색 인터셉트 활성
	}
	if ( get_option( 'relevanssi_polylang_all_languages' ) !== 'on' ) {
		// part는 비번역 CPT — 언어 필터 걸리면 전부 제외됨
		update_option( 'relevanssi_polylang_all_languages', 'on' );
	}
} );

// specs 메타 배열 → 인덱스용 텍스트
add_filter( 'relevanssi_custom_field_value', function ( $value, $field, $post_id ) {
	if ( $field !== 'specs' ) {
		return $value;
	}
	$out = [];
	foreach ( oksung_part_specs( $post_id ) as $r ) {
		$out[] = trim( ( $r['key'] ?? '' ) . ' ' . ( $r['value'] ?? '' ) );
	}
	return $out;
}, 10, 3 );

// 검색은 part만 + 숨김 유형 제외. Relevanssi 비활성 시 네이티브 폴백 차단(결과 0건)
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() ) {
		return;
	}
	if ( ! function_exists( 'relevanssi_do_query' ) ) {
		$q->set( 'post__in', [ 0 ] );
		return;
	}
	$q->set( 'post_type', [ 'part' ] );
	$hidden = oksung_hidden_part_type_ids();
	if ( $hidden ) {
		$q->set( 'tax_query', [ [
			'taxonomy' => 'part_type',
			'field'    => 'term_id',
			'terms'    => $hidden,
			'operator' => 'NOT IN',
			'include_children' => false,
		] ] );
	}
} );

// 헤더(primary 메뉴)에 검색 폼 추가
add_filter( 'wp_nav_menu_items', function ( $items, $args ) {
	if ( ( $args->theme_location ?? '' ) !== 'primary' ) {
		return $items;
	}
	ob_start();
	get_search_form();
	return $items . '<li class="menu-item oksung-search-item">' . ob_get_clean() . '</li>';
}, 10, 2 );

// 자동완성 REST: /wp-json/oksung/v1/search-parts?q=…
add_action( 'rest_api_init', function () {
	register_rest_route( 'oksung/v1', '/search-parts', [
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'args'                => [ 'q' => [ 'type' => 'string', 'required' => true ] ],
		'callback'            => function ( $req ) {
			$q = trim( (string) $req->get_param( 'q' ) );
			if ( $q === '' || ! function_exists( 'relevanssi_do_query' ) ) {
				return rest_ensure_response( [] );
			}
			$args = [
				's'              => $q,
				'post_type'      => 'part',
				'post_status'    => 'publish',
				'posts_per_page' => 8,
				'relevanssi'     => true,
			];
			$hidden = oksung_hidden_part_type_ids();
			if ( $hidden ) {
				$args['tax_query'] = [ [
					'taxonomy'         => 'part_type',
					'field'            => 'term_id',
					'terms'            => $hidden,
					'operator'         => 'NOT IN',
					'include_children' => false,
				] ];
			}
			$out = [];
			foreach ( ( new WP_Query( $args ) )->posts as $p ) {
				$types = wp_get_post_terms( $p->ID, 'part_type', [ 'fields' => 'names' ] );
				$thumb = get_post_thumbnail_id( $p->ID );
				$src   = $thumb ? wp_get_attachment_image_src( $thumb, 'thumbnail' ) : null;
				$out[] = [
					'id'    => $p->ID,
					'title' => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
					'type'  => is_wp_error( $types ) ? [] : $types,
					'thumb' => $src ? $src[0] : null,
					'url'   => get_permalink( $p ),
				];
			}
			return rest_ensure_response( $out );
		},
	] );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_script(
		'oksung-search',
		get_stylesheet_directory_uri() . '/assets/search.js',
		[],
		wp_get_theme()->get( 'Version' ),
		true
	);
}, 30 );

// Relevanssi 미설치/비활성 → 관리자 경고 (조용한 폴백 금지)
add_action( 'admin_notices', function () {
	if ( ! function_exists( 'relevanssi_do_query' ) ) {
		echo '<div class="notice notice-error"><p>Relevanssi 플러그인이 비활성 상태입니다 — 부품 검색이 동작하지 않습니다. 활성화 후 「Rebuild index」를 실행하세요.</p></div>';
	}
} );
