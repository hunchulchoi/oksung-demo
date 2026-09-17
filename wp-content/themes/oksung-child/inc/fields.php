<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ACF Pro(Repeater/Gallery) 라이선스 없음 → 개발문서 허용안인 테마 내 meta UI로 구현.
// ACF Pro 도입 시 acf-json/ 그룹으로 전환 가능하도록 meta 키는 동일 명칭 유지.

add_action( 'init', function () {
	$row_schema = fn( $props ) => [
		'schema' => [ 'type' => 'array', 'items' => [ 'type' => 'object', 'properties' => $props ] ],
	];

	register_post_meta( 'part', 'inquiry_label', [
		'type' => 'string', 'single' => true, 'show_in_rest' => true,
		'sanitize_callback' => 'sanitize_text_field',
	] );
	register_post_meta( 'part', 'gallery', [
		'type' => 'array', 'single' => true,
		'show_in_rest' => [ 'schema' => [ 'type' => 'array', 'items' => [ 'type' => 'integer' ] ] ],
	] );
	register_post_meta( 'part', 'specs', [
		'type' => 'array', 'single' => true,
		'show_in_rest' => $row_schema( [
			'key'   => [ 'type' => 'string' ],
			'value' => [ 'type' => 'string' ],
		] ),
	] );

	register_post_meta( 'bag_map', 'bag_image', [
		'type' => 'integer', 'single' => true, 'show_in_rest' => true,
		'sanitize_callback' => 'absint',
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
		] ),
	] );
} );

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
	$parts = get_posts( [ 'post_type' => 'part', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ] );
	?>
	<p><strong>가방 전체 이미지</strong></p>
	<div class="oksung-image">
		<input type="hidden" name="bag_image" value="<?php echo esc_attr( $map['bag_image'] ); ?>">
		<div class="oksung-image-preview">
			<?php echo $map['bag_image'] ? wp_get_attachment_image( $map['bag_image'], 'medium' ) : ''; ?>
		</div>
		<button type="button" class="button oksung-pick-image">이미지 선택</button>
	</div>

	<p><strong>핫스팟</strong> — 좌표·크기는 % 값</p>
	<table class="widefat oksung-rows" data-row="hotspot">
		<thead>
			<tr><th>라벨</th><th>연결 부품</th><th>X%</th><th>Y%</th><th>W%</th><th>H%</th><th></th></tr>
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
					<td><input type="number" step="0.1" name="hs_x[]" value="<?php echo esc_attr( $r['x'] ?? '' ); ?>" size="5"></td>
					<td><input type="number" step="0.1" name="hs_y[]" value="<?php echo esc_attr( $r['y'] ?? '' ); ?>" size="5"></td>
					<td><input type="number" step="0.1" name="hs_w[]" value="<?php echo esc_attr( $r['w'] ?? '' ); ?>" size="5"></td>
					<td><input type="number" step="0.1" name="hs_h[]" value="<?php echo esc_attr( $r['h'] ?? '' ); ?>" size="5"></td>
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
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	update_post_meta( $post_id, 'inquiry_label', sanitize_text_field( $_POST['inquiry_label'] ?? '' ) );

	$gallery = array_filter( array_map( 'absint', explode( ',', $_POST['gallery_ids'] ?? '' ) ) );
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
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	update_post_meta( $post_id, 'bag_image', absint( $_POST['bag_image'] ?? 0 ) );

	$labels = array_map( 'sanitize_text_field', (array) ( $_POST['hs_label'] ?? [] ) );
	$parts  = array_map( 'absint', (array) ( $_POST['hs_part'] ?? [] ) );
	$num    = fn( $arr ) => array_map( 'floatval', (array) $arr );
	$xs = $num( $_POST['hs_x'] ?? [] ); $ys = $num( $_POST['hs_y'] ?? [] );
	$ws = $num( $_POST['hs_w'] ?? [] ); $hs = $num( $_POST['hs_h'] ?? [] );

	$hotspots = [];
	foreach ( $labels as $i => $l ) {
		if ( ! $parts[ $i ] ) {
			continue;
		}
		$hotspots[] = [
			'label'   => $l,
			'part_id' => $parts[ $i ],
			'x' => $xs[ $i ] ?? 0, 'y' => $ys[ $i ] ?? 0,
			'w' => $ws[ $i ] ?? 0, 'h' => $hs[ $i ] ?? 0,
		];
	}
	update_post_meta( $post_id, 'hotspots', $hotspots );
}, 10, 2 );
