<?php
/**
 * 쇼룸 페이로드 빌드 — front-page(핫스팟)와 page-products(카탈로그)가 공유.
 *
 * 카탈로그 페이로드 캐시 — attachment URL 생성이 원격 호출을 유발해 전체 빌드가 느림
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function oksung_showroom_slot_copy( $slot ) {
	$copy = [
		'handle' => '상단 손잡이 적용 위치입니다. 모델은 적용 예시이며 실제 제품 형상과 다를 수 있습니다.',
		'zipper' => '수납부 개폐선의 지퍼 풀 적용 예시입니다. 모델에 지퍼가 표현되어 있지는 않습니다.',
		'buckle' => '전면 스트랩 고정부의 버클 적용 위치입니다. 실제 제품의 형상과 규격을 확인하세요.',
		'ring'   => '측면 스트랩 연결부의 링 적용 예시입니다. 모델에 링이 표현되어 있지는 않습니다.',
		'hook'   => '전면 액세서리 연결부의 키 훅 적용 예시입니다. 모델에 훅이 표현되어 있지는 않습니다.',
		'frame'  => '등판 내부 보강재의 적용 예시입니다. 내부 부품은 모델 표면에서 위치만 안내합니다.',
		'strap'  => '어깨끈의 숄더 패드 적용 위치입니다. 실제 제품의 형상과 규격을 확인하세요.',
	];
	return $copy[ $slot ] ?? '모델은 적용 예시이며 실제 제품 형상과 다를 수 있습니다.';
}

function oksung_showroom_payload_vars() {
	// 숨김 처리된 유형 ID 목록
	$hidden_type_ids = oksung_hidden_part_type_ids();

	// UI 문자열이 언어별로 달라지므로 transient 키에 언어 포함
	$payload_lang = function_exists( 'pll_current_language' ) ? pll_current_language() : '';
	$payload      = get_transient( 'oksung_showroom_payload_' . ( $payload_lang ?: 'ko' ) );
	if ( false === $payload || ( $payload['schema_version'] ?? 0 ) !== 2 ) {

// 1. 핫스팟 빌드 — bag_map 슬롯 지정 행 우선, 없으면 slug 매칭 폴백
$slot_defs = oksung_bag_map_slots();
$active_hotspots = [];
$used_slots      = [];

$map_id = oksung_default_bag_map();
if ( $map_id ) {
	foreach ( oksung_bag_map( $map_id )['hotspots'] as $h ) {
		$slot = $h['slot'] ?? '';
		if ( ! $slot || isset( $used_slots[ $slot ] ) || ! isset( $slot_defs[ $slot ] ) || ! oksung_part_is_public_visible( $h['part_id'] ) ) {
			continue;
		}
		$used_slots[ $slot ] = true;
		$terms        = wp_get_post_terms( $h['part_id'], 'part_type' );
		$matched_term = null;
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $tm ) {
				if ( ! in_array( (int) $tm->term_id, $hidden_type_ids, true ) ) {
					$matched_term = $tm;
					break;
				}
			}
		}
		$active_hotspots[] = [
			'slot'          => 'hotspot-' . $slot,
			'position'      => $slot_defs[ $slot ]['position'],
			'normal'        => $slot_defs[ $slot ]['normal'],
			'badge'         => $slot_defs[ $slot ]['badge'],
			'category_slug' => $matched_term ? $matched_term->slug : '',
			'category_name' => $matched_term ? oksung_t( $matched_term->name ) : '',
			'title'         => $matched_term ? oksung_t( $matched_term->name ) : oksung_t( $h['label'] ),
			'copy'          => oksung_t( oksung_showroom_slot_copy( $slot ) ),
			'count'         => $matched_term ? (int) $matched_term->count : 0,
			'url'           => wp_make_link_relative( get_permalink( $h['part_id'] ) ),
		];
	}
}

if ( ! $active_hotspots ) {
// 레거시 slug 매칭: bag_map 슬롯이 지정되지 않은 기존 데이터도 유지한다.
$hotspot_defs = [
	[
		'slot'          => 'hotspot-handle',
		'position'     => $slot_defs[ 'handle' ]['position'],
		'normal'       => $slot_defs[ 'handle' ]['normal'],
		'slugs'         => [ 'wh-1', 'webbing-handle', 'handle' ],
		'default_title' => '웨빙 핸들',
		'default_copy'  => '가방 상단의 운반용 핸들과 보강 웨빙',
		'badge'         => '01 / HANDLE',
	],
	[
		'slot'          => 'hotspot-zipper',
		'position'     => $slot_defs[ 'zipper' ]['position'],
		'normal'       => $slot_defs[ 'zipper' ]['normal'],
		'slugs'         => [ 'zp', 'zipper-pull', 'zipper' ],
		'default_title' => '지퍼 풀러',
		'default_copy'  => '메인 수납부와 전면 포켓을 여닫는 지퍼 풀러',
		'badge'         => '02 / ZIPPER PULL',
	],
	[
		'slot'          => 'hotspot-buckle',
		'position'     => $slot_defs[ 'buckle' ]['position'],
		'normal'       => $slot_defs[ 'buckle' ]['normal'],
		'slugs'         => [ 'buckle-1', 'buckle' ],
		'default_title' => '버클',
		'default_copy'  => '숄더 및 체스트 스트랩을 고정하는 퀵 버클',
		'badge'         => '03 / BUCKLE',
	],
	[
		'slot'          => 'hotspot-ring',
		'position'     => $slot_defs[ 'ring' ]['position'],
		'normal'       => $slot_defs[ 'ring' ]['normal'],
		'slugs'         => [ 'ring-1', 'ring' ],
		'default_title' => '링 / 연결 부속',
		'default_copy'  => '스트랩과 액세서리를 연결하는 D형·O형 링',
		'badge'         => '04 / RING',
	],
	[
		'slot'          => 'hotspot-hook',
		'position'     => $slot_defs[ 'hook' ]['position'],
		'normal'       => $slot_defs[ 'hook' ]['normal'],
		'slugs'         => [ 'key-hook-1', 'key-hook' ],
		'default_title' => '키 후크',
		'default_copy'  => '소형 파우치와 키 액세서리를 고정하는 후크',
		'badge'         => '05 / KEY HOOK',
	],
	[
		'slot'          => 'hotspot-frame',
		'position'     => $slot_defs[ 'frame' ]['position'],
		'normal'       => $slot_defs[ 'frame' ]['normal'],
		'slugs'         => [ 'frame-sheet-1', 'frame-sheet' ],
		'default_title' => '프레임 시트',
		'default_copy'  => '등판의 형태와 하중 분산을 담당하는 내부 구조재',
		'badge'         => '06 / FRAME',
	],
];

foreach ( $hotspot_defs as $def ) {
	$matched_term = null;
	foreach ( $def['slugs'] as $slug_cand ) {
		$term = get_term_by( 'slug', $slug_cand, 'part_type' );
		if ( $term && ! is_wp_error( $term ) && ! in_array( (int) $term->term_id, $hidden_type_ids, true ) ) {
			$matched_term = $term;
			break;
		}
	}
	if ( $matched_term ) {
		$active_hotspots[] = [
			'slot'          => $def['slot'],
			'position'      => $def['position'],
			'normal'        => $def['normal'],
			'badge'         => $def['badge'],
			'category_slug' => $matched_term->slug,
			'category_name' => oksung_t( $matched_term->name ),
			'title'         => oksung_t( $matched_term->name ),
			'copy'          => oksung_t( oksung_showroom_slot_copy( substr( $def['slot'], 8 ) ) ),
			'count'         => (int) $matched_term->count,
			'url'           => ( $link = get_term_link( $matched_term ) ) && ! is_wp_error( $link ) ? wp_make_link_relative( $link ) : '',
		];
	}
}
}

// 2. 전체 부품 데이터 조회
$parts_args = [
	'post_type'      => 'part',
	'post_status'    => 'publish',
	'posts_per_page' => -1,
	'orderby'        => 'date',
	'order'          => 'DESC',
];
if ( ! empty( $hidden_type_ids ) ) {
	$parts_args['tax_query'] = [
		[
			'taxonomy'         => 'part_type',
			'field'            => 'term_id',
			'terms'            => $hidden_type_ids,
			'operator'         => 'NOT IN',
			'include_children' => false,
		],
	];
}
$parts_query = new WP_Query( $parts_args );

// as3cf 오프로드 맵 일괄 로드 — attachment당 원격 검증 호출(느림)을 일회 쿼리로 대체
$as3cf_map  = [];
$as3cf_base = '';
{
	global $wpdb;
	$items_table = $wpdb->prefix . 'as3cf_items';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $items_table ) ) === $items_table ) {
		foreach ( $wpdb->get_results( "SELECT source_id, path FROM {$items_table} WHERE source_type = 'media-library' AND is_verified = 1" ) as $row ) {
			$as3cf_map[ (int) $row->source_id ] = $row->path;
		}
		$s3_endpoint = getenv( 'S3_PUBLIC_URL' ) ?: getenv( 'S3_ENDPOINT' );
		if ( $s3_endpoint && getenv( 'S3_BUCKET' ) ) {
			$as3cf_base = rtrim( $s3_endpoint, '/' ) . '/' . getenv( 'S3_BUCKET' ) . '/';
		}
	}
}

$products         = [];
$unique_materials = [];
$unique_sizes     = [];
$unique_colors    = [];

$color_swatch_map = [
	'black'    => '#151716',
	'검정'     => '#151716',
	'블랙'     => '#151716',
	'white'    => '#f0f0f0',
	'화이트'   => '#f0f0f0',
	'흰색'     => '#f0f0f0',
	'silver'   => '#aeb2ae',
	'실버'     => '#aeb2ae',
	'gray'     => '#6b7280',
	'grey'     => '#6b7280',
	'그레이'   => '#6b7280',
	'graphite' => '#484b49',
	'olive'    => '#657052',
	'올리브'   => '#657052',
	'natural'  => '#d8d4cb',
	'red'      => '#b91c1c',
	'blue'     => '#1d4ed8',
	'navy'     => '#1e293b',
	'yellow'   => '#eab308',
	'green'    => '#15803d',
];

if ( $parts_query->have_posts() ) {
	while ( $parts_query->have_posts() ) {
		$parts_query->the_post();
		$pid = get_the_ID();

		$terms = wp_get_post_terms( $pid, 'part_type' );
		$first_term_name = oksung_t( '기타' );
		$first_term_slug = 'others';
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $tm ) {
				if ( ! in_array( (int) $tm->term_id, $hidden_type_ids, true ) ) {
					$first_term_name = oksung_t( $tm->name );
					$first_term_slug = $tm->slug;
					break;
				}
			}
		}

		$raw_specs = oksung_part_specs( $pid );
		$material  = '';
		$size      = '';
		$color     = '';

		foreach ( $raw_specs as $sp ) {
			$k = trim( $sp['key'] ?? '' );
			$v = trim( $sp['value'] ?? '' );
			if ( $material === '' && preg_match( '/^(재질|material)$/iu', $k ) ) {
				$material = $v;
			} elseif ( $size === '' && preg_match( '/^(크기|규격|size)$/iu', $k ) ) {
				$size = $v;
			} elseif ( $color === '' && preg_match( '/^(색상|color)$/iu', $k ) ) {
				$color = $v;
			}
		}

		if ( $material !== '' ) {
			$unique_materials[ $material ] = true;
		}
		if ( $size !== '' ) {
			$unique_sizes[ $size ] = true;
		}
		if ( $color !== '' ) {
			$unique_colors[ $color ] = true;
		}

		$thumb_url = '';
		$att_id    = (int) get_post_thumbnail_id( $pid );
		if ( $as3cf_base && $att_id && isset( $as3cf_map[ $att_id ] ) ) {
			$path = $as3cf_map[ $att_id ];
			$meta = get_post_meta( $att_id, '_wp_attachment_metadata', true );
			$file = is_array( $meta ) ? ( $meta['sizes']['medium']['file'] ?? null ) : null;
			// 오프로드된 리사이즈는 원본과 같은 디렉터리 — 없으면 원본 사용
			$thumb_url = $as3cf_base . ( $file ? dirname( $path ) . '/' . $file : $path );
		}
		if ( ! $thumb_url ) {
			$thumb_url = get_the_post_thumbnail_url( $pid, 'medium' ) ?: '';
		}

		$clean_title = html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' );
		$desc = get_the_excerpt();
		if ( ! $desc ) {
			$spec_summary = [];
			foreach ( $raw_specs as $sp ) {
				if ( ! empty( $sp['key'] ) && ! empty( $sp['value'] ) ) {
					$spec_summary[] = oksung_t( $sp['key'] ) . ': ' . $sp['value'];
				}
			}
			$desc = ! empty( $spec_summary ) ? implode( ' · ', $spec_summary ) : $clean_title;
		}
		$desc = html_entity_decode( $desc, ENT_QUOTES, 'UTF-8' );

		$lower_col  = strtolower( trim( $color ) );
		$swatch_hex = $color_swatch_map[ $lower_col ] ?? '#484b49';

		$products[] = [
			'code'         => get_post_field( 'post_name', $pid ),
			'name'         => $clean_title,
			'category'     => html_entity_decode( $first_term_name, ENT_QUOTES, 'UTF-8' ),
			'categorySlug' => $first_term_slug,
			'material'     => $material,
			'size'         => $size,
			'color'        => $color,
			'swatch'       => $swatch_hex,
			'image'        => $thumb_url,
			'url'          => wp_make_link_relative( get_permalink( $pid ) ),
			'desc'         => $desc,
			'specs'        => array_map( fn( $sp ) => [ 'key' => ! empty( $sp['key'] ) ? oksung_t( $sp['key'] ) : $sp['key'], 'value' => $sp['value'] ], $raw_specs ),
		];
	}
	wp_reset_postdata();
}

// 카탈로그 기준 유형별 실제 개수 (숨김 유형 제외 후 집계)
$count_by_slug = [];
foreach ( $products as $p ) {
	$slug                    = $p['categorySlug'];
	$count_by_slug[ $slug ]  = ( $count_by_slug[ $slug ] ?? 0 ) + 1;
}
foreach ( $active_hotspots as $i => $ah ) {
	$active_hotspots[ $i ]['count'] = $count_by_slug[ $ah['category_slug'] ] ?? 0;
}

// 기본 활성화 핫스팟: zipper 우선, 없으면 첫 번째
$initial_hotspot = null;
if ( ! empty( $active_hotspots ) ) {
	$initial_hotspot = $active_hotspots[0];
	foreach ( $active_hotspots as $ah ) {
		if ( $ah['slot'] === 'hotspot-zipper' ) {
			$initial_hotspot = $ah;
			break;
		}
	}
}

// 3. 사이드바 카테고리 구성 (부모 있으면 그룹 라벨로)
$all_terms = get_terms( [
	'taxonomy'   => 'part_type',
	'hide_empty' => true,
	'exclude'    => $hidden_type_ids,
	'orderby'    => 'name',
	'order'      => 'ASC',
] );

$categories = [
	[
		'id'    => 'all',
		'label' => oksung_t( '전체 부품' ),
		'count' => count( $products ),
		'group' => '',
	],
];

if ( ! is_wp_error( $all_terms ) ) {
	// 부모-자식 구조 확인
	$has_hierarchy = false;
	foreach ( $all_terms as $t ) {
		if ( $t->parent > 0 ) {
			$has_hierarchy = true;
			break;
		}
	}

	foreach ( $all_terms as $t ) {
		$term_count = $count_by_slug[ $t->slug ] ?? 0;
		if ( $term_count === 0 ) {
			continue;
		}
		$group_name = oksung_t( '부품 유형' );
		if ( $has_hierarchy ) {
			if ( $t->parent > 0 ) {
				$parent_term = get_term( $t->parent, 'part_type' );
				$parent_ok   = $parent_term && ! is_wp_error( $parent_term ) && ! in_array( (int) $parent_term->term_id, $hidden_type_ids, true );
				$group_name  = $parent_ok ? oksung_t( $parent_term->name ) : oksung_t( '기타 부품' );
			} else {
				// 보이는 자식이 있는 부모 텀 자체는 건너뜀 (자식들이 나타나므로)
				$children         = get_terms( [
					'taxonomy'   => 'part_type',
					'parent'     => $t->term_id,
					'hide_empty' => false,
				] );
				$visible_children = is_wp_error( $children ) ? [] : array_filter(
					$children,
					fn( $c ) => ! in_array( (int) $c->term_id, $hidden_type_ids, true )
				);
				if ( ! empty( $visible_children ) ) {
					continue;
				}
			}
		}

		$categories[] = [
			'id'    => $t->slug,
			'label' => oksung_t( $t->name ),
			'count' => $term_count,
			'group' => $group_name,
		];
	}
}

	$payload = [
		'schema_version'    => 2,
		'active_hotspots'   => $active_hotspots,
		'initial_hotspot'   => $initial_hotspot,
		'products'          => $products,
		'unique_materials'  => $unique_materials,
		'unique_sizes'      => $unique_sizes,
		'unique_colors'     => $unique_colors,
		'categories'        => $categories,
	];
	set_transient( 'oksung_showroom_payload_' . ( $payload_lang ?: 'ko' ), $payload, 0 );
	}

	$payload['hidden_type_ids'] = $hidden_type_ids;
	$payload['inquiry_url']     = oksung_page_url( 'inquiry' );
	return $payload;
}
