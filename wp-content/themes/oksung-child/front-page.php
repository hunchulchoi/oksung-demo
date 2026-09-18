<?php
/**
 * Front page template: Interactive Bag Parts Showroom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

// 숨김 처리된 유형 ID 목록
$hidden_type_ids = oksung_hidden_part_type_ids();

// 카탈로그 페이로드 캐시 — attachment URL 생성이 원격 호출을 유발해 전체 빌드가 느림
$payload = get_transient( 'oksung_showroom_payload' );
if ( false === $payload ) {

// 1. 핫스팟 정의 및 매칭 (존재하는 term만 렌더)
$hotspot_defs = [
	[
		'slot'          => 'hotspot-handle',
		'position'      => '0m .42m .22m',
		'normal'        => '0m 0m 1m',
		'slugs'         => [ 'wh-1', 'webbing-handle', 'handle' ],
		'default_title' => '웨빙 핸들',
		'default_copy'  => '가방 상단의 운반용 핸들과 보강 웨빙',
		'badge'         => '01 / HANDLE',
	],
	[
		'slot'          => 'hotspot-zipper',
		'position'      => '0m .08m .41m',
		'normal'        => '0m 0m 1m',
		'slugs'         => [ 'zp', 'zipper-pull', 'zipper' ],
		'default_title' => '지퍼 풀러',
		'default_copy'  => '메인 수납부와 전면 포켓을 여닫는 지퍼 풀러',
		'badge'         => '02 / ZIPPER PULL',
	],
	[
		'slot'          => 'hotspot-buckle',
		'position'      => '-.43m -.02m .12m',
		'normal'        => '-.7m 0m .7m',
		'slugs'         => [ 'buckle-1', 'buckle' ],
		'default_title' => '버클',
		'default_copy'  => '숄더 및 체스트 스트랩을 고정하는 퀵 버클',
		'badge'         => '03 / BUCKLE',
	],
	[
		'slot'          => 'hotspot-ring',
		'position'      => '.43m -.03m .12m',
		'normal'        => '.7m 0m .7m',
		'slugs'         => [ 'ring-1', 'ring', 'strap', 'stud' ],
		'default_title' => '링 / 연결 부속',
		'default_copy'  => '스트랩과 액세서리를 연결하는 D형·O형 링',
		'badge'         => '04 / RING',
	],
	[
		'slot'          => 'hotspot-hook',
		'position'      => '-.28m -.27m .29m',
		'normal'        => '0m 0m 1m',
		'slugs'         => [ 'key-hook-1', 'key-hook', 'basket', 'hook' ],
		'default_title' => '키 후크',
		'default_copy'  => '소형 파우치와 키 액세서리를 고정하는 후크',
		'badge'         => '05 / KEY HOOK',
	],
	[
		'slot'          => 'hotspot-frame',
		'position'      => '.18m .19m .22m',
		'normal'        => '0m 0m 1m',
		'slugs'         => [ 'frame-sheet-1', 'frame-sheet', 'inner', 'frame' ],
		'default_title' => '프레임 시트',
		'default_copy'  => '등판의 형태와 하중 분산을 담당하는 내부 구조재',
		'badge'         => '06 / FRAME',
	],
];

$active_hotspots = [];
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
			'category_name' => $matched_term->name,
			'title'         => $matched_term->name,
			'copy'          => $def['default_copy'],
			'count'         => (int) $matched_term->count,
		];
	}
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
		$first_term_name = '기타';
		$first_term_slug = 'others';
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $tm ) {
				if ( ! in_array( (int) $tm->term_id, $hidden_type_ids, true ) ) {
					$first_term_name = $tm->name;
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

		$thumb_url = get_the_post_thumbnail_url( $pid, 'medium' );
		if ( ! $thumb_url ) {
			$thumb_url = '';
		}

		$clean_title = html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' );
		$desc = get_the_excerpt();
		if ( ! $desc ) {
			$spec_summary = [];
			foreach ( $raw_specs as $sp ) {
				if ( ! empty( $sp['key'] ) && ! empty( $sp['value'] ) ) {
					$spec_summary[] = $sp['key'] . ': ' . $sp['value'];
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
			'url'          => get_permalink( $pid ),
			'desc'         => $desc,
			'specs'        => $raw_specs,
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
		'label' => '전체 부품',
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
		$group_name = '부품 유형';
		if ( $has_hierarchy ) {
			if ( $t->parent > 0 ) {
				$parent_term = get_term( $t->parent, 'part_type' );
				$parent_ok   = $parent_term && ! is_wp_error( $parent_term ) && ! in_array( (int) $parent_term->term_id, $hidden_type_ids, true );
				$group_name  = $parent_ok ? $parent_term->name : '기타 부품';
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
			'label' => $t->name,
			'count' => $term_count,
			'group' => $group_name,
		];
	}
}

	$payload = [
		'active_hotspots'   => $active_hotspots,
		'initial_hotspot'   => $initial_hotspot,
		'products'          => $products,
		'unique_materials'  => $unique_materials,
		'unique_sizes'      => $unique_sizes,
		'unique_colors'     => $unique_colors,
		'categories'        => $categories,
	];
	set_transient( 'oksung_showroom_payload', $payload, 10 * MINUTE_IN_SECONDS );
} else {
	$active_hotspots  = $payload['active_hotspots'];
	$initial_hotspot  = $payload['initial_hotspot'];
	$products         = $payload['products'];
	$unique_materials = $payload['unique_materials'];
	$unique_sizes     = $payload['unique_sizes'];
	$unique_colors    = $payload['unique_colors'];
	$categories       = $payload['categories'];
}

$model_url = get_stylesheet_directory_uri() . '/assets/vendor/backpack-web.glb';
$inquiry_url = home_url( '/inquiry/' );

$hero_img_url = '';
$default_map_id = oksung_default_bag_map();
if ( $default_map_id ) {
	$map_data = oksung_bag_map( $default_map_id );
	if ( ! empty( $map_data['bag_image'] ) ) {
		$hero_img_url = wp_get_attachment_image_url( $map_data['bag_image'], 'full' );
	}
}
if ( ! $hero_img_url ) {
	$hero_img_url = get_stylesheet_directory_uri() . '/assets/brand/oksung-bag-hero.jpg';
}
?>

<main id="primary" class="site-main oksung-showroom">
	<!-- 3D 인터랙티브 쇼룸 히어로 -->
	<script>
	(function() {
		function checkWebGL() {
			try {
				var canvas = document.createElement('canvas');
				var gl = canvas.getContext('webgl2') ||
				         canvas.getContext('webgl', { failIfMajorPerformanceCaveat: false }) ||
				         canvas.getContext('experimental-webgl', { failIfMajorPerformanceCaveat: false });
				var ok = !!(gl && (gl instanceof WebGLRenderingContext ||
				         (window.WebGL2RenderingContext && gl instanceof WebGL2RenderingContext)));
				if (gl && gl.getExtension) {
					var ext = gl.getExtension('WEBGL_lose_context');
					if (ext) ext.loseContext();
				}
				return ok;
			} catch (e) {
				return false;
			}
		}
		if (!checkWebGL()) {
			document.documentElement.classList.add('no-webgl');
		}
	})();
	</script>
	<section class="showroom oksung-hero" id="showroom" aria-label="<?php echo esc_attr( oksung_t( '가방 부품 디지털 쇼룸' ) ); ?>">
		<div class="showroom-stage" id="showroomStage">
			<!-- WebGL 지원 브라우저에서 동적으로 인스턴스화되는 3D 모델 템플릿 -->
			<template id="bag-model-template">
				<model-viewer class="bag-model"
							  src="<?php echo esc_url( $model_url ); ?>"
							  poster="<?php echo esc_url( $hero_img_url ); ?>"
							  alt="<?php echo esc_attr( oksung_t( '부품 적용 위치를 회전하며 확인할 수 있는 3D 백팩' ) ); ?>"
							  camera-controls
							  auto-rotate
							  rotation-per-second="10deg"
							  camera-orbit="-1.35deg 81.3deg 105%"
							  min-camera-orbit="auto 45deg 75%"
							  max-camera-orbit="auto 115deg 180%"
							  interaction-prompt="auto"
							  shadow-intensity="1.1"
							  shadow-softness="0.9"
							  exposure="1.08"
							  tone-mapping="neutral"
							  disable-pan>
					<?php foreach ( $active_hotspots as $ah ) : ?>
						<?php $is_act = ( $initial_hotspot && $initial_hotspot['slot'] === $ah['slot'] ); ?>
						<button slot="<?php echo esc_attr( $ah['slot'] ); ?>"
								class="part-dot<?php echo $is_act ? ' active' : ''; ?>"
								data-position="<?php echo esc_attr( $ah['position'] ); ?>"
								data-normal="<?php echo esc_attr( $ah['normal'] ); ?>"
								data-category="<?php echo esc_attr( $ah['category_slug'] ); ?>"
								data-category-name="<?php echo esc_attr( $ah['category_name'] ); ?>"
								data-title="<?php echo esc_attr( $ah['title'] ); ?>"
								data-copy="<?php echo esc_attr( $ah['copy'] ); ?>"
								data-count="<?php echo (int) $ah['count']; ?>"
								aria-pressed="<?php echo $is_act ? 'true' : 'false'; ?>"
								aria-label="<?php echo esc_attr( sprintf( '%s 제품 보기', $ah['title'] ) ); ?>">
							<span><?php echo esc_html( $ah['badge'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</model-viewer>
			</template>
			<div class="model-mount" id="modelMount"></div>
			<div class="model-badge" style="display: none;">DRAG TO ROTATE · SCROLL TO ZOOM</div>
			<div class="showroom-note" style="display: none;"><?php echo esc_html( oksung_t( '3D 마커가 가방 위치에 고정됩니다' ) ); ?></div>
			<div class="showroom-fallback" id="showroomFallback">
				<?php get_template_part( 'template-parts/bag', 'map' ); ?>
			</div>
			<noscript>
				<style>.showroom-fallback{display:block!important} .model-badge,.showroom-note{display:none!important}</style>
			</noscript>
		</div>

		<div class="showroom-info">
			<span class="showroom-number">INTERACTIVE VIEW / 01</span>
			<h1 class="screen-reader-text"><?php echo esc_html( oksung_t( '가방 부품 디지털 쇼룸' ) ); ?></h1>
			<ol class="showroom-hotspot-list" id="hotspotList">
				<?php foreach ( $active_hotspots as $i => $ah ) : ?>
					<?php $is_act = ( $initial_hotspot && $initial_hotspot['slot'] === $ah['slot'] ); ?>
					<li>
						<button type="button"
								class="hotspot-item<?php echo $is_act ? ' active' : ''; ?>"
								data-category="<?php echo esc_attr( $ah['category_slug'] ); ?>"
								data-title="<?php echo esc_attr( $ah['title'] ); ?>"
								aria-pressed="<?php echo $is_act ? 'true' : 'false'; ?>">
							<span class="hotspot-num"><?php echo esc_html( $ah['badge'] ); ?></span>
							<span class="hotspot-name"><?php echo esc_html( $ah['title'] ); ?></span>
							<span class="hotspot-count"><?php echo esc_html( sprintf( oksung_t( '%d개' ), $ah['count'] ) ); ?></span>
						</button>
					</li>
				<?php endforeach; ?>
			</ol>
			<div class="selected-part" aria-live="polite">
				<small>Selected component</small>
				<h2 id="hotspotTitle"><?php echo esc_html( $initial_hotspot ? $initial_hotspot['title'] : oksung_t( '부품을 선택하세요' ) ); ?></h2>
				<p id="hotspotCopy"><?php echo esc_html( $initial_hotspot ? $initial_hotspot['copy'] : oksung_t( '3D 가방 모델에서 부품 마커를 클릭하세요.' ) ); ?></p>
			</div>
			<div class="showroom-actions">
				<button type="button" class="find-products" id="findProducts">
					<?php echo esc_html( sprintf( oksung_t( '관련 제품 %d개 보기' ), $initial_hotspot ? $initial_hotspot['count'] : 0 ) ); ?>
				</button>
				<button type="button" class="browse-all" id="browseAll"><?php echo esc_html( oksung_t( '전체 컬렉션' ) ); ?></button>
			</div>
			<p class="showroom-help"><?php echo esc_html( oksung_t( '가방을 드래그하여 회전하거나 휠로 확대한 뒤 마커를 클릭하세요.' ) ); ?></p>
		</div>
	</section>

	<!-- 카탈로그 쉘 -->
	<div class="shell">
		<aside class="sidebar oksung-types" aria-label="<?php echo esc_attr( oksung_t( '부품 카테고리' ) ); ?>" id="categories">
			<ul class="oksung-type-list screen-reader-text">

				<?php
				$types = get_terms( [
					'taxonomy'   => 'part_type',
					'hide_empty' => true,
					'exclude'    => $hidden_type_ids,
				] );
				if ( ! is_wp_error( $types ) ) :
					foreach ( $types as $t ) :
						?>
						<li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a></li>
					<?php endforeach;
				endif; ?>
			</ul>
		</aside>


		<div class="catalog-content" id="catalog">
			<section class="intro">
				<div>
					<span class="eyebrow">Bag component collection</span>
					<h2>작은 부품이<br><em>가방을 완성합니다.</em></h2>
				</div>
				<p class="intro-copy">
					<strong><?php echo esc_html( sprintf( oksung_t( '등록 부품 %d종.' ), count( $products ) ) ); ?></strong><br>
					<?php echo esc_html( oksung_t( '형태와 규격을 비교하고 실제 적용 위치까지 한 화면에서 확인하세요.' ) ); ?>
				</p>
			</section>

			<!-- 검색 & 필터 툴바 -->
			<section class="toolbar" aria-label="<?php echo esc_attr( oksung_t( '제품 검색 및 필터' ) ); ?>">
				<label class="search">
					<span class="screen-reader-text"><?php echo esc_html( oksung_t( '제품 검색' ) ); ?></span>
					<input id="search" type="search" placeholder="<?php echo esc_attr( oksung_t( '품번 또는 제품명 검색' ) ); ?>" autocomplete="off" />
				</label>
				<select id="material" aria-label="<?php echo esc_attr( oksung_t( '재질' ) ); ?>">
					<option value=""><?php echo esc_html( oksung_t( '모든 재질' ) ); ?></option>
					<?php foreach ( array_keys( $unique_materials ) as $mat ) : ?>
						<option value="<?php echo esc_attr( $mat ); ?>"><?php echo esc_html( $mat ); ?></option>
					<?php endforeach; ?>
				</select>
				<select id="size" aria-label="<?php echo esc_attr( oksung_t( '규격' ) ); ?>">
					<option value=""><?php echo esc_html( oksung_t( '모든 규격' ) ); ?></option>
					<?php foreach ( array_keys( $unique_sizes ) as $sz ) : ?>
						<option value="<?php echo esc_attr( $sz ); ?>"><?php echo esc_html( $sz ); ?></option>
					<?php endforeach; ?>
				</select>
				<select id="color" aria-label="<?php echo esc_attr( oksung_t( '색상' ) ); ?>">
					<option value=""><?php echo esc_html( oksung_t( '모든 색상' ) ); ?></option>
					<?php foreach ( array_keys( $unique_colors ) as $col ) : ?>
						<option value="<?php echo esc_attr( $col ); ?>"><?php echo esc_html( $col ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="button" class="clear" id="clear"><?php echo esc_html( oksung_t( '초기화' ) ); ?></button>
			</section>

			<div class="results-head">
				<h3 id="resultTitle"><?php echo esc_html( oksung_t( '전체 부품' ) ); ?></h3>
				<span id="resultCount"></span>
			</div>

			<section class="grid" id="grid" aria-live="polite">
				<!-- JS filterProducts()로 동적 주입 -->
			</section>

			<div class="empty" id="empty">
				<strong><?php echo esc_html( oksung_t( '조건에 맞는 제품이 없습니다.' ) ); ?></strong><br>
				<?php echo esc_html( oksung_t( '검색어나 필터를 바꿔보세요.' ) ); ?>
			</div>

			<p class="credit">
				<?php echo esc_html( oksung_t( '3D 쇼룸 모델: “Backpack” by Quaternius (CC0).' ) ); ?>
			</p>
		</div>
	</div>

	<!-- 제품 상세 드로어 & 오버레이 -->
	<div class="overlay" id="overlay"></div>
	<aside class="drawer" id="drawer" aria-modal="true" role="dialog" aria-hidden="true" aria-label="<?php echo esc_attr( oksung_t( '제품 상세' ) ); ?>">
		<button type="button" class="drawer-close" id="closeDrawer" aria-label="<?php echo esc_attr( oksung_t( '닫기' ) ); ?>">×</button>
		<div class="detail-image">
			<img id="detailImg" src="" alt="" />
			<span class="tag">APPLICATION READY</span>
		</div>
		<div class="detail">
			<div class="detail-code" id="detailCode"></div>
			<h2 id="detailName"></h2>
			<p class="detail-desc" id="detailDesc"></p>
			<div class="spec-table" id="specTable"></div>
			<div class="drawer-actions">
				<a class="drawer-btn drawer-btn-secondary" id="detailPermalink" href="#"><?php echo esc_html( oksung_t( '자세히 보기' ) ); ?></a>
				<a class="drawer-btn drawer-btn-primary" id="sampleBtn" href="#"><?php echo esc_html( oksung_t( '샘플 요청' ) ); ?></a>
			</div>
		</div>
	</aside>

	<div class="toast" id="toast" role="status" aria-live="polite"></div>

	<section class="oksung-cta oksung-reveal">
		<h2><?php echo esc_html( oksung_t( '원하시는 규격의 부품을 찾지 못하셨나요?' ) ); ?></h2>
		<p><?php echo esc_html( oksung_t( '옥성공업은 40년 금형 사출 기술력으로 맞춤 금형 제작 및 대량 공급이 가능합니다.' ) ); ?></p>
		<a class="oksung-inquiry-cta" href="<?php echo esc_url( home_url( '/inquiry/' ) ); ?>">
			<?php echo esc_html( oksung_t( '부품 제작·견적 문의하기' ) ); ?>
		</a>
	</section>

	<!-- 쇼룸 클라이언트 데이터 인라인 주입 -->
	<script id="oksung-showroom-data" type="application/json">
	<?php
	echo wp_json_encode( [
		'categories' => $categories,
		'products'   => $products,
		'inquiryUrl' => $inquiry_url,
	], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS );
	?>
	</script>
</main>


<?php
get_footer();
