<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Relevanssi 인덱스 설정: part 제목 + specs + part_type 유형명 (매 요청 assert — 동일 값이면 쓰기 없음)
add_action( 'init', function () {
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
		] ] );
	}
} );

// Relevanssi 미설치/비활성 → 관리자 경고 (조용한 폴백 금지)
add_action( 'admin_notices', function () {
	if ( ! function_exists( 'relevanssi_do_query' ) ) {
		echo '<div class="notice notice-error"><p>Relevanssi 플러그인이 비활성 상태입니다 — 부품 검색이 동작하지 않습니다. 활성화 후 「Rebuild index」를 실행하세요.</p></div>';
	}
} );
