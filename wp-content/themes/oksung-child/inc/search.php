<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Relevanssi 인덱스 설정: part 제목 + specs + part_type 유형명 (매 요청 assert — 동일 값이면 쓰기 없음)
add_action( 'init', function () {
	// 이미지에 포함된 플러그인이 비활성이면 자동 활성화한다. 실패 시 다음 요청에서 재시도한다.
	if ( ! function_exists( 'relevanssi_do_query' ) ) {
		$rel = WP_PLUGIN_DIR . '/relevanssi/relevanssi.php';
		if ( file_exists( $rel ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
			activate_plugin( 'relevanssi/relevanssi.php' );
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

	// 설정이 적용된 인덱스를 최초 1회 생성한다. 완료되지 않으면 다음 요청에서 재시도한다.
	$index_version = '4.28.3-oksung-1';
	if ( get_option( 'oksung_relevanssi_index_version' ) !== $index_version && function_exists( 'relevanssi_build_index' ) ) {
		$result = relevanssi_build_index( false, false );
		if ( is_array( $result ) && ! empty( $result[0] ) ) {
			update_option( 'oksung_relevanssi_index_version', $index_version );
		}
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

// Polylang은 parse_query priority 6에서 현재 언어 taxonomy를 주입한다.
// 언어 term이 없는 part도 검색되도록 그보다 먼저 전 언어 검색을 명시한다.
add_action( 'parse_query', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() ) {
		return;
	}
	$q->set( 'post_type', [ 'part' ] );
	$q->set( 'lang', '' );
}, 5 );

// 검색은 part만 + 숨김 유형 제외. Relevanssi 없으면 네이티브 LIKE 폴백.
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() ) {
		return;
	}
	$q->set( 'post_type', [ 'part' ] );
	$q->set( 'lang', '' );
	// 다른 플러그인이 먼저 추가한 language 절도 방어적으로 제거한다.
	$tax = $q->get( 'tax_query' );
	if ( is_array( $tax ) ) {
		$q->set( 'tax_query', array_values( array_filter( $tax, function ( $c ) {
			return ( $c['taxonomy'] ?? '' ) !== 'language';
		} ) ) );
	}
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

// 네이티브 폴백 한계 보완 — part_type 유형명 + specs 메타도 검색 대상에 포함.
// (Relevanssi 없는 배포 환경에서도 "버클"/재질 검색이 동작하도록)
add_filter( 'posts_join', function ( $join, $q ) {
	if ( is_admin() || ! $q->is_search() || function_exists( 'relevanssi_do_query' ) ) {
		return $join;
	}
	$pt = $q->get( 'post_type' );
	if ( $pt !== 'part' && $pt !== [ 'part' ] ) {
		return $join;
	}
	global $wpdb;
	return $join . " LEFT JOIN {$wpdb->term_relationships} oks_tr ON {$wpdb->posts}.ID = oks_tr.object_id"
		. " LEFT JOIN {$wpdb->term_taxonomy} oks_tt ON oks_tr.term_taxonomy_id = oks_tt.term_taxonomy_id AND oks_tt.taxonomy = 'part_type'"
		. " LEFT JOIN {$wpdb->terms} oks_t ON oks_tt.term_id = oks_t.term_id"
		. " LEFT JOIN {$wpdb->postmeta} oks_pm ON {$wpdb->posts}.ID = oks_pm.post_id AND oks_pm.meta_key = 'specs'";
}, 10, 2 );

add_filter( 'posts_search', function ( $search, $q ) {
	if ( is_admin() || ! $q->is_search() || function_exists( 'relevanssi_do_query' ) ) {
		return $search;
	}
	$pt = $q->get( 'post_type' );
	if ( $pt !== 'part' && $pt !== [ 'part' ] ) {
		return $search;
	}
	$terms = $q->get( 'search_terms' );
	if ( ! is_array( $terms ) || ! $terms ) {
		$terms = [ trim( (string) $q->get( 's' ) ) ];
	}
	global $wpdb;
	$groups = [];
	foreach ( array_filter( $terms, 'strlen' ) as $term ) {
		$like = '%' . $wpdb->esc_like( $term ) . '%';
		$groups[] = $wpdb->prepare(
			"({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s OR {$wpdb->posts}.post_content LIKE %s OR oks_t.name LIKE %s OR oks_pm.meta_value LIKE %s)",
			$like,
			$like,
			$like,
			$like,
			$like
		);
	}
	if ( ! $groups ) {
		return $search;
	}
	$password = is_user_logged_in() ? '' : " AND ({$wpdb->posts}.post_password = '')";
	return ' AND (' . implode( ' AND ', $groups ) . ')' . $password;
}, 10, 2 );

add_filter( 'posts_distinct', function ( $distinct, $q ) {
	if ( is_admin() || ! $q->is_search() || function_exists( 'relevanssi_do_query' ) ) {
		return $distinct;
	}
	$pt = $q->get( 'post_type' );
	return ( $pt === 'part' || $pt === [ 'part' ] ) ? 'DISTINCT' : $distinct;
}, 10, 2 );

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
			if ( $q === '' ) {
				return rest_ensure_response( [] );
			}
			$args = [
				's'              => $q,
				'post_type'      => 'part',
				'post_status'    => 'publish',
				'posts_per_page' => 8,
				'lang'           => '',
			];
			if ( function_exists( 'relevanssi_do_query' ) ) {
				$args['relevanssi'] = true;
			}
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
			$out  = [];
			$seen = [];
			foreach ( ( new WP_Query( $args ) )->posts as $p ) {
				if ( isset( $seen[ $p->ID ] ) ) {
					continue; // 폴백 JOIN은 중복 행을 만들 수 있음
				}
				$seen[ $p->ID ] = true;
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

// Relevanssi 미설치/비활성 → 네이티브 검색 폴백 상태 안내.
add_action( 'admin_notices', function () {
	if ( ! function_exists( 'relevanssi_do_query' ) ) {
		echo '<div class="notice notice-warning"><p>Relevanssi 플러그인이 비활성 상태입니다 — 부품명·본문은 WordPress 기본 검색으로 제공되며, 사양·유형명 검색을 사용하려면 플러그인 활성화 후 「Rebuild index」를 실행하세요.</p></div>';
	}
} );
