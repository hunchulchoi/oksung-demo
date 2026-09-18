<?php
/**
 * 옥성공업 가방 부자재 데이터 이관 스크립트
 * docs/data-import-spec.md 사양에 따른 14개 카테고리 / 396개 SKU 임포터
 * 
 * 실행: docker compose exec -T -u root wpcli wp --allow-root eval-file /scripts/import-parts.php
 * 멱등: slug(post_name) 기준으로 이미 등록된 경우 메타/이미지 업데이트
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$json_path = '/scripts/data/parts.json';
if ( ! file_exists( $json_path ) ) {
	$alt = dirname( __DIR__ ) . '/data/parts.json';
	if ( file_exists( $alt ) ) {
		$json_path = $alt;
	} else {
		WP_CLI::error( "parts.json 파일을 찾을 수 없습니다: {$json_path}" );
		return;
	}
}

$parts_data = json_decode( file_get_contents( $json_path ), true );
if ( empty( $parts_data ) || ! is_array( $parts_data ) ) {
	WP_CLI::error( "parts.json 파일 파싱 실패 또는 데이터 없음" );
	return;
}

WP_CLI::line( sprintf( "총 %d개 부품 데이터 임포트 시작...", count( $parts_data ) ) );

// 1. Taxonomy 부모 및 자식 구조 설정
$parents = [
	'사출 부자재' => [
		'slug'     => 'injection-parts',
		'children' => [
			'zp'              => '지퍼 풀',
			'others-1'        => '기타 가방 부속',
			'buckle-1'        => '버클',
			'ring-1'          => '링',
			'wh-1'            => '웨빙 핸들',
			'key-hook-1'      => '키 훅',
			'dog-hook-rdh-1'  => '독 훅 (개고리)',
			'cord-lock-1'     => '코드 락',
			'coner-cover-1'   => '코너 커버',
			'zipper-clip-1'   => '지퍼 클립',
			'shoulder-pad-1'  => '숄더 패드',
		],
	],
	'내부 구조재' => [
		'slug'     => 'internal-structure',
		'children' => [
			'frame-sheet-1' => '프레임 시트',
			'honey-comb-1'  => '허니컴',
			'tray-1'        => '바닥 트레이',
		],
	],
];

$term_map = [];

foreach ( $parents as $pname => $pdata ) {
	$p_term = get_term_by( 'name', $pname, 'part_type' );
	if ( ! $p_term ) {
		$ins = wp_insert_term( $pname, 'part_type', [ 'slug' => $pdata['slug'] ] );
		if ( is_wp_error( $ins ) ) {
			WP_CLI::error( "부모 term 생성 실패: " . $ins->get_error_message() );
		}
		$p_id = (int) $ins['term_id'];
	} else {
		$p_id = (int) $p_term->term_id;
	}
	update_term_meta( $p_id, 'is_visible', '0' );

	foreach ( $pdata['children'] as $c_slug => $c_name ) {
		$c_term = get_term_by( 'slug', $c_slug, 'part_type' );
		if ( ! $c_term ) {
			$ins = wp_insert_term( $c_name, 'part_type', [
				'slug'   => $c_slug,
				'parent' => $p_id,
			] );
			if ( is_wp_error( $ins ) ) {
				WP_CLI::error( "자식 term 생성 실패 ({$c_slug}): " . $ins->get_error_message() );
			}
			$c_id = (int) $ins['term_id'];
		} else {
			$c_id = (int) $c_term->term_id;
			wp_update_term( $c_id, 'part_type', [
				'name'   => $c_name,
				'parent' => $p_id,
			] );
		}
		update_term_meta( $c_id, 'is_visible', '1' );
		$term_map[ $c_slug ] = $c_id;
	}
}

WP_CLI::success( "Taxonomy 계층 설정 완료 (부모 2개, 자식 14개)" );

// 2. 부품 등록 / 업데이트
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$img_dir = '/tmp/oksung-img';
if ( ! is_dir( $img_dir ) ) {
	WP_CLI::warning( "이미지 디렉토리({$img_dir})가 존재하지 않습니다. 미디어 임포트가 생략될 수 있습니다." );
}
$has_img_dir = is_dir( $img_dir );

$imported_count = 0;
$updated_count = 0;
$with_thumb_count = 0;

foreach ( $parts_data as $idx => $p ) {
	$slug = $p['slug'];
	$name = $p['name'];
	$cat_slug = $p['category_slug'];
	$status = $p['status'];
	$specs = $p['specs'];

	$existing = get_page_by_path( $slug, OBJECT, 'part' );
	if ( $existing ) {
		$pid = $existing->ID;
		wp_update_post( [
			'ID'          => $pid,
			'post_title'  => $name,
			'post_status' => $status,
		] );
		$updated_count++;
	} else {
		$pid = wp_insert_post( [
			'post_type'   => 'part',
			'post_status' => $status,
			'post_title'  => $name,
			'post_name'   => $slug,
		] );
		if ( is_wp_error( $pid ) ) {
			WP_CLI::warning( "포스트 등록 실패: {$slug}" );
			continue;
		}
		$imported_count++;
	}

	// Taxonomy 연결
	if ( isset( $term_map[ $cat_slug ] ) ) {
		wp_set_object_terms( $pid, [ $term_map[ $cat_slug ] ], 'part_type' );
	}

	// Meta 설정
	update_post_meta( $pid, 'inquiry_label', $name );
	if ( ! empty( $specs ) ) {
		update_post_meta( $pid, 'specs', $specs );
	}

	// 이미지 등록 (S3 오프로드 자동 처리)
	if ( $has_img_dir && ! empty( $p['featured_image'] ) ) {
		$thumb_id = get_post_thumbnail_id( $pid );
		if ( ! $thumb_id ) {
			// 기존 attachment 확인
			$exist_att = get_posts( [
				'post_type'      => 'attachment',
				'name'           => $slug,
				'posts_per_page' => 1,
				'fields'         => 'ids',
			] );

			if ( ! empty( $exist_att ) ) {
				set_post_thumbnail( $pid, $exist_att[0] );
				$with_thumb_count++;
			} else {
				$featured_file = $img_dir . '/' . $p['featured_image'];
				if ( file_exists( $featured_file ) ) {
					$upload = wp_upload_bits( $p['featured_image'], null, file_get_contents( $featured_file ) );
					if ( empty( $upload['error'] ) ) {
						$att_id = wp_insert_attachment( [
							'post_mime_type' => $upload['type'],
							'post_title'     => $name,
							'post_name'      => $slug,
							'post_status'    => 'inherit',
						], $upload['file'], $pid );

						wp_update_attachment_metadata( $att_id, wp_generate_attachment_metadata( $att_id, $upload['file'] ) );
						set_post_thumbnail( $pid, $att_id );
						$with_thumb_count++;
					}
				}
			}
		} else {
			$with_thumb_count++;
		}
	}

	// 갤러리 이미지 처리
	if ( $has_img_dir && ! empty( $p['gallery_images'] ) ) {
		$gallery_ids = [];
		foreach ( $p['gallery_images'] as $g_file ) {
			$g_path = $img_dir . '/' . $g_file;
			if ( file_exists( $g_path ) ) {
				$g_slug = pathinfo( $g_file, PATHINFO_FILENAME );
				$exist_att = get_posts( [
					'post_type'      => 'attachment',
					'name'           => $g_slug,
					'posts_per_page' => 1,
					'fields'         => 'ids',
				] );
				if ( ! empty( $exist_att ) ) {
					$gallery_ids[] = $exist_att[0];
				} else {
					$upload = wp_upload_bits( $g_file, null, file_get_contents( $g_path ) );
					if ( empty( $upload['error'] ) ) {
						$att_id = wp_insert_attachment( [
							'post_mime_type' => $upload['type'],
							'post_title'     => $name . ' Gallery',
							'post_name'      => $g_slug,
							'post_status'    => 'inherit',
						], $upload['file'], $pid );
						wp_update_attachment_metadata( $att_id, wp_generate_attachment_metadata( $att_id, $upload['file'] ) );
						$gallery_ids[] = $att_id;
					}
				}
			}
		}
		if ( ! empty( $gallery_ids ) ) {
			update_post_meta( $pid, 'gallery', $gallery_ids );
		}
	}

	if ( ( $idx + 1 ) % 50 === 0 || ( $idx + 1 ) === count( $parts_data ) ) {
		WP_CLI::line( sprintf( "진행률: %d / %d (신규: %d, 갱신: %d, 썸네일: %d)", $idx + 1, count( $parts_data ), $imported_count, $updated_count, $with_thumb_count ) );
	}
}

// 3. Hotspot part_id 실제 데이터 연결
$map_id = function_exists( 'oksung_default_bag_map' ) ? oksung_default_bag_map() : 0;
if ( $map_id ) {
	$bmw_handle = get_page_by_path( 'bmw-handle', OBJECT, 'part' );
	$yamaha_buckle = get_page_by_path( 'yamaha-buckle', OBJECT, 'part' );
	$zp_2411 = get_page_by_path( 'zp-2411', OBJECT, 'part' );
	$hs_strap = get_posts( [ 'post_type' => 'part', 'post_status' => 'publish', 'posts_per_page' => 1, 'tax_query' => [ [ 'taxonomy' => 'part_type', 'field' => 'slug', 'terms' => 'shoulder-pad-1' ] ], 'fields' => 'ids' ] );

	$hotspots = get_post_meta( $map_id, 'hotspots', true ) ?: [];
	if ( ! empty( $hotspots ) ) {
		foreach ( $hotspots as &$hs ) {
			if ( $hs['label'] === '핸들' && $bmw_handle ) {
				$hs['part_id'] = $bmw_handle->ID;
			} elseif ( $hs['label'] === '버클' && $yamaha_buckle ) {
				$hs['part_id'] = $yamaha_buckle->ID;
			} elseif ( $hs['label'] === '지퍼' && $zp_2411 ) {
				$hs['part_id'] = $zp_2411->ID;
			} elseif ( $hs['label'] === '스트랩' && ! empty( $hs_strap ) ) {
				$hs['part_id'] = $hs_strap[0];
			}
		}
		update_post_meta( $map_id, 'hotspots', $hotspots );
		WP_CLI::line( "bag_map 핫스팟 실데이터 연결 완료" );
	}
}

// 4. Relevanssi 인덱스 갱신 (가능한 경우)
if ( function_exists( 'relevanssi_build_index' ) ) {
	WP_CLI::line( "Relevanssi 검색 인덱스 갱신 중..." );
	relevanssi_build_index();
	WP_CLI::success( "Relevanssi 인덱스 갱신 완료" );
}

WP_CLI::success( sprintf( "임포트 완료: 총 %d개 (신규: %d, 갱신: %d, 썸네일: %d)", count( $parts_data ), $imported_count, $updated_count, $with_thumb_count ) );
