<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ACF Pro(Repeater/Gallery) 라이선스 없음 → 개발문서 허용안인 테마 내 meta UI로 구현.
// ACF Pro 도입 시 acf-json/ 그룹으로 전환 가능하도록 meta 키는 동일 명칭 유지.

add_action( 'init', function () {
	$can_edit = fn( $allowed, $key, $post_id ) => current_user_can( 'edit_post', $post_id );
	$row_schema = fn( $props ) => [
		'schema' => [ 'type' => 'array', 'items' => [ 'type' => 'object', 'properties' => $props ] ],
	];

	register_post_meta( 'part', 'inquiry_label', [
		'type' => 'string', 'single' => true, 'show_in_rest' => true,
		'sanitize_callback' => 'sanitize_text_field',
		'auth_callback'     => $can_edit,
	] );
	register_post_meta( 'part', 'gallery', [
		'type' => 'array', 'single' => true,
		'show_in_rest' => [ 'schema' => [ 'type' => 'array', 'items' => [ 'type' => 'integer' ] ] ],
		'sanitize_callback' => fn( $v ) => array_values( array_filter( array_map( 'absint', (array) $v ) ) ),
		'auth_callback'     => $can_edit,
	] );
	register_post_meta( 'part', 'specs', [
		'type' => 'array', 'single' => true,
		'show_in_rest' => $row_schema( [
			'key'   => [ 'type' => 'string' ],
			'value' => [ 'type' => 'string' ],
		] ),
		'sanitize_callback' => function ( $rows ) {
			$out = [];
			foreach ( (array) $rows as $r ) {
				$k = sanitize_text_field( $r['key'] ?? '' );
				if ( $k === '' ) {
					continue;
				}
				$out[] = [ 'key' => $k, 'value' => sanitize_text_field( $r['value'] ?? '' ) ];
			}
			return $out;
		},
		'auth_callback' => $can_edit,
	] );

	register_post_meta( 'bag_map', 'bag_image', [
		'type' => 'integer', 'single' => true, 'show_in_rest' => true,
		'sanitize_callback' => 'absint',
		'auth_callback'     => $can_edit,
	] );
	register_post_meta( 'bag_map', 'hotspots', [
		'type' => 'array', 'single' => true,
		'show_in_rest' => $row_schema( [
			'label'   => [ 'type' => 'string' ],
			'part_id' => [ 'type' => 'integer' ],
			'x'       => [ 'type' => 'number' ],
			'y'       => [ 'type' => 'number' ],
			'w'       => [ 'type' => 'number' ],
			'h'       => [ 'type' => 'number' ],
			'slot'    => [ 'type' => 'string' ],
		] ),
		'sanitize_callback' => 'oksung_sanitize_hotspots',
		'auth_callback'     => $can_edit,
	] );
} );

// 3D 모델의 핫스팟 슬롯 — 지오메트리는 GLB 모델에 종속이라 코드에서 관리
function oksung_bag_map_slots() {
	return [
		'handle' => [ 'position' => '0.00033m 0.47558m -0.00012m',    'normal' => '0.16497m 0.98451m -0.05929m',     'badge' => '01 / HANDLE',      'label' => '상단 핸들' ],
		'zipper' => [ 'position' => '-0.28075m 0.30048m 0.32843m',    'normal' => '-0.37677m 0.2399m 0.8947m',     'badge' => '02 / ZIPPER PULL', 'label' => '전면 지퍼' ],
		'buckle' => [ 'position' => '0.02666m 0.06544m 0.36974m', 'normal' => '0.82812m 0.21752m 0.51662m',  'badge' => '03 / BUCKLE',     'label' => '전면 버클' ],
		'ring'   => [ 'position' => '0.3647m 0.28006m -0.08m', 'normal' => '0.99956m 0.02978m 0.00142m',   'badge' => '04 / RING',       'label' => '우측 링' ],
		'hook'   => [ 'position' => '-0.28042m -0.23032m 0.33272m','normal' => '-0.20866m -0.16084m 0.96467m',     'badge' => '05 / KEY HOOK',   'label' => '하단 후크' ],
		'frame'  => [ 'position' => '0.00033m 0.12024m -0.23931m',  'normal' => '0.16513m 0.12249m -0.97864m',     'badge' => '06 / FRAME',      'label' => '내부 프레임' ],
		'strap'  => [ 'position' => '0.23013m 0.2002m -0.23562m', 'normal' => '0.064m 0.09806m -0.99312m', 'badge' => '07 / STRAP',      'label' => '어깨끈 / 숄더 패드' ],
	];
}

function oksung_sanitize_hotspots( $rows ) {
	$clamp = fn( $v ) => max( 0, min( 100, (float) $v ) );
	$slots = array_keys( oksung_bag_map_slots() );
	$out   = [];
	foreach ( (array) $rows as $r ) {
		$pid = absint( $r['part_id'] ?? 0 );
		if ( ! $pid || get_post_type( $pid ) !== 'part' ) {
			continue;
		}
		$label = sanitize_text_field( $r['label'] ?? '' );
		$slot  = sanitize_key( $r['slot'] ?? '' );
		$out[] = [
			'label'   => $label !== '' ? $label : get_the_title( $pid ),
			'part_id' => $pid,
			'x' => $clamp( $r['x'] ?? 0 ), 'y' => $clamp( $r['y'] ?? 0 ),
			'w' => $clamp( $r['w'] ?? 0 ), 'h' => $clamp( $r['h'] ?? 0 ),
			'slot' => in_array( $slot, $slots, true ) ? $slot : '',
		];
	}
	return $out;
}

function oksung_part_specs( $post_id ) {
	$rows = get_post_meta( $post_id, 'specs', true );
	return is_array( $rows ) ? array_values( array_filter( $rows, fn( $r ) => ( $r['key'] ?? '' ) !== '' ) ) : [];
}

function oksung_part_gallery_ids( $post_id ) {
	$ids = get_post_meta( $post_id, 'gallery', true );
	return is_array( $ids ) ? array_map( 'absint', $ids ) : [];
}

function oksung_bag_map( $post_id ) {
	$hotspots = get_post_meta( $post_id, 'hotspots', true );
	return [
		'bag_image' => (int) get_post_meta( $post_id, 'bag_image', true ),
		'hotspots'  => is_array( $hotspots ) ? $hotspots : [],
	];
}

// 홈에서 사용할 게시된 bag_map 1건 (tN- 테스트 픽스처보다 시드/실맵 우선)
function oksung_default_bag_map() {
	$maps = get_posts( [
		'post_type'      => 'bag_map',
		'post_status'    => 'publish',
		'posts_per_page' => 20,
		'orderby'        => 'date',
		'order'          => 'DESC',
	] );
	$fallback = 0;
	foreach ( $maps as $m ) {
		if ( preg_match( '/^t[0-9]+-/', $m->post_name ) ) {
			if ( ! $fallback ) {
				$fallback = (int) $m->ID;
			}
			continue;
		}
		return (int) $m->ID;
	}
	return $fallback;
}

// publish + 숨김 유형 미포함일 때만 핫스팟 렌더 대상
function oksung_part_is_public_visible( $part_id ) {
	$part = get_post( $part_id );
	if ( ! $part || $part->post_type !== 'part' || $part->post_status !== 'publish' ) {
		return false;
	}
	$terms  = wp_get_post_terms( $part_id, 'part_type', [ 'fields' => 'ids' ] );
	$hidden = oksung_hidden_part_type_ids();
	return ! is_wp_error( $terms ) && ! array_intersect( $terms, $hidden );
}

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'oksung-part-fields', '부품 정보', 'oksung_part_meta_box', 'part', 'normal', 'high' );
	add_meta_box( 'oksung-bag-map-fields', '가방 맵 설정', 'oksung_bag_map_meta_box', 'bag_map', 'normal', 'high' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, [ 'part', 'bag_map' ], true ) ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script(
		'oksung-admin',
		get_stylesheet_directory_uri() . '/assets/admin.js',
		[],
		wp_get_theme()->get( 'Version' ),
		true
	);
	wp_register_style( 'oksung-admin', false, [], wp_get_theme()->get( 'Version' ) );
	wp_enqueue_style( 'oksung-admin' );
	wp_add_inline_style( 'oksung-admin', '
		.oksung-gallery-previews { display:flex; flex-wrap:wrap; gap:6px; margin:6px 0; }
		.oksung-thumb img { width:60px; height:60px; object-fit:cover; border:1px solid #c3c4c7; }
		.oksung-image-preview img { max-width:300px; height:auto; display:block; margin-bottom:6px; }
		.oksung-rows input[type=number] { width:70px; }
	' );
} );

function oksung_part_meta_box( $post ) {
	wp_nonce_field( 'oksung_part_fields', 'oksung_part_nonce' );
	$specs   = oksung_part_specs( $post->ID );
	$gallery = oksung_part_gallery_ids( $post->ID );
	$label   = get_post_meta( $post->ID, 'inquiry_label', true );
	?>
	<p>
		<label for="inquiry_label"><strong>문의 CTA 문구</strong> (기본: 이 부품 문의)</label><br>
		<input type="text" name="inquiry_label" id="inquiry_label" value="<?php echo esc_attr( $label ); ?>" class="widefat">
	</p>

	<p><strong>갤러리</strong> (대표 이미지는 「특성 이미지」 사용)</p>
	<div class="oksung-gallery">
		<input type="hidden" name="gallery_ids" value="<?php echo esc_attr( implode( ',', $gallery ) ); ?>">
		<div class="oksung-gallery-previews">
			<?php foreach ( $gallery as $aid ) : ?>
				<span class="oksung-thumb" data-id="<?php echo esc_attr( $aid ); ?>">
					<?php echo wp_get_attachment_image( $aid, 'thumbnail' ); ?>
				</span>
			<?php endforeach; ?>
		</div>
		<button type="button" class="button oksung-pick-gallery">이미지 선택</button>
	</div>

	<p><strong>스펙</strong></p>
	<table class="widefat oksung-rows" data-row="spec">
		<thead><tr><th>항목</th><th>값</th><th></th></tr></thead>
		<tbody>
			<?php foreach ( array_merge( $specs, [ [] ] ) as $r ) : ?>
				<tr>
					<td><input type="text" name="spec_key[]" value="<?php echo esc_attr( $r['key'] ?? '' ); ?>" class="widefat"></td>
					<td><input type="text" name="spec_value[]" value="<?php echo esc_attr( $r['value'] ?? '' ); ?>" class="widefat"></td>
					<td><button type="button" class="button oksung-row-del">삭제</button></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<button type="button" class="button oksung-row-add" data-target="spec">행 추가</button>
	<?php
}

function oksung_bag_map_meta_box( $post ) {
	wp_nonce_field( 'oksung_bag_map_fields', 'oksung_bag_map_nonce' );
	$map   = oksung_bag_map( $post->ID );
	$parts = get_posts( [ 'post_type' => 'part', 'post_status' => 'publish', 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC' ] );
	?>
	<p><strong>가방 전체 이미지</strong></p>
	<div class="oksung-image">
		<input type="hidden" name="bag_image" value="<?php echo esc_attr( $map['bag_image'] ); ?>">
		<div class="oksung-image-preview">
			<?php echo $map['bag_image'] ? wp_get_attachment_image( $map['bag_image'], 'medium' ) : ''; ?>
		</div>
		<button type="button" class="button oksung-pick-image">이미지 선택</button>
		<button type="button" class="button oksung-clear-image">삭제</button>
	</div>

	<p><strong>핫스팟</strong> — 좌표·크기는 % 값 (2D 이미지용). 3D 슬롯을 지정하면 3D 모델 마커로도 노출</p>
	<table class="widefat oksung-rows" data-row="hotspot">
		<thead>
			<tr><th>라벨</th><th>연결 부품</th><th>3D 슬롯</th><th>X%</th><th>Y%</th><th>W%</th><th>H%</th><th></th></tr>
		</thead>
		<tbody>
			<?php foreach ( array_merge( $map['hotspots'], [ [] ] ) as $r ) : ?>
				<tr>
					<td><input type="text" name="hs_label[]" value="<?php echo esc_attr( $r['label'] ?? '' ); ?>"></td>
					<td>
						<select name="hs_part[]">
							<option value="">—</option>
							<?php foreach ( $parts as $p ) : ?>
								<option value="<?php echo esc_attr( $p->ID ); ?>" <?php selected( (int) ( $r['part_id'] ?? 0 ), $p->ID ); ?>>
									<?php echo esc_html( $p->post_title ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
					<td>
						<select name="hs_slot[]">
							<option value="">2D 전용</option>
							<?php foreach ( oksung_bag_map_slots() as $slot_key => $slot_def ) : ?>
								<option value="<?php echo esc_attr( $slot_key ); ?>" <?php selected( $r['slot'] ?? '', $slot_key ); ?>>
									<?php echo esc_html( $slot_def['label'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
					<td><input type="number" step="0.1" min="0" max="100" name="hs_x[]" value="<?php echo esc_attr( $r['x'] ?? '' ); ?>" size="5"></td>
					<td><input type="number" step="0.1" min="0" max="100" name="hs_y[]" value="<?php echo esc_attr( $r['y'] ?? '' ); ?>" size="5"></td>
					<td><input type="number" step="0.1" min="0" max="100" name="hs_w[]" value="<?php echo esc_attr( $r['w'] ?? '' ); ?>" size="5"></td>
					<td><input type="number" step="0.1" min="0" max="100" name="hs_h[]" value="<?php echo esc_attr( $r['h'] ?? '' ); ?>" size="5"></td>
					<td><button type="button" class="button oksung-row-del">삭제</button></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<button type="button" class="button oksung-row-add" data-target="hotspot">핫스팟 추가</button>
	<?php
}

add_action( 'save_post_part', function ( $post_id, $post ) {
	if ( ! isset( $_POST['oksung_part_nonce'] ) || ! wp_verify_nonce( $_POST['oksung_part_nonce'], 'oksung_part_fields' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	update_post_meta( $post_id, 'inquiry_label', sanitize_text_field( $_POST['inquiry_label'] ?? '' ) );

	$gallery = array_filter(
		array_map( 'absint', explode( ',', $_POST['gallery_ids'] ?? '' ) ),
		'wp_attachment_is_image'
	);
	update_post_meta( $post_id, 'gallery', array_values( $gallery ) );

	$keys   = array_map( 'sanitize_text_field', (array) ( $_POST['spec_key'] ?? [] ) );
	$values = array_map( 'sanitize_text_field', (array) ( $_POST['spec_value'] ?? [] ) );
	$specs  = [];
	foreach ( $keys as $i => $k ) {
		if ( $k === '' ) {
			continue;
		}
		$specs[] = [ 'key' => $k, 'value' => $values[ $i ] ?? '' ];
	}
	update_post_meta( $post_id, 'specs', $specs );
}, 10, 2 );

add_action( 'save_post_bag_map', function ( $post_id, $post ) {
	if ( ! isset( $_POST['oksung_bag_map_nonce'] ) || ! wp_verify_nonce( $_POST['oksung_bag_map_nonce'], 'oksung_bag_map_fields' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$bag_image = absint( $_POST['bag_image'] ?? 0 );
	update_post_meta( $post_id, 'bag_image', wp_attachment_is_image( $bag_image ) ? $bag_image : 0 );

	$labels = (array) ( $_POST['hs_label'] ?? [] );
	$parts  = (array) ( $_POST['hs_part'] ?? [] );
	$slots  = (array) ( $_POST['hs_slot'] ?? [] );
	$num    = fn( $k ) => (array) ( $_POST[ $k ] ?? [] );
	$xs = $num( 'hs_x' ); $ys = $num( 'hs_y' ); $ws = $num( 'hs_w' ); $hs = $num( 'hs_h' );

	$rows = [];
	foreach ( $labels as $i => $l ) {
		$rows[] = [
			'label'   => $l,
			'part_id' => $parts[ $i ] ?? 0,
			'slot'    => $slots[ $i ] ?? '',
			'x' => $xs[ $i ] ?? 0, 'y' => $ys[ $i ] ?? 0,
			'w' => $ws[ $i ] ?? 0, 'h' => $hs[ $i ] ?? 0,
		];
	}
	update_post_meta( $post_id, 'hotspots', oksung_sanitize_hotspots( $rows ) );
}, 10, 2 );
