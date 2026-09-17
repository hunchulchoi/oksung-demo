<?php
// T10 시드: 유형 N개 + 샘플 part ≥20 + bag_map 핫스팟 2-4
// 실행: docker compose exec -T -u root wpcli wp --allow-root eval-file /scripts/seed.php
// 멱등: slug 기준으로 존재하면 건너뜀

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 샘플 이미지 생성 (GD, 색상 블록 PNG)
function oksung_seed_image( $name, $r, $g, $b ) {
	$existing = get_posts( [
		'post_type' => 'attachment', 'post_status' => 'inherit',
		'name' => $name, 'posts_per_page' => 1, 'fields' => 'ids',
	] );
	if ( $existing ) {
		return $existing[0];
	}
	$img = imagecreatetruecolor( 600, 400 );
	imagefilledrectangle( $img, 0, 0, 600, 400, imagecolorallocate( $img, $r, $g, $b ) );
	$file = wp_upload_dir()['path'] . "/{$name}.png";
	imagepng( $img, $file );
	imagedestroy( $img );
	$id = wp_insert_attachment( [
		'post_mime_type' => 'image/png',
		'post_title'     => $name,
		'post_name'      => $name,
		'post_status'    => 'inherit',
	], $file );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	return $id;
}

// 유형 시드
$types = [
	'basket' => [ '바스켓', 1 ],
	'handle' => [ '핸들', 1 ],
	'buckle' => [ '버클', 1 ],
	'zipper' => [ '지퍼', 1 ],
	'strap'  => [ '스트랩', 1 ],
	'stud'   => [ '스터드', 1 ],
	'inner'  => [ '내부부속', 0 ],   // 숨김 유형 샘플
];
$term_ids = [];
foreach ( $types as $slug => [ $name, $vis ] ) {
	$t = term_exists( $slug, 'part_type' );
	$tid = $t ? (int) $t['term_id'] : wp_insert_term( $name, 'part_type', [ 'slug' => $slug ] )['term_id'];
	update_term_meta( $tid, 'is_visible', (string) $vis );
	$term_ids[ $slug ] = $tid;
}

// 샘플 부품 21개 (유형별 분배, 마지막 1개는 숨김 유형)
$materials = [ 'ABS', 'PP', '나일론', '금속', 'PVC', 'TPU' ];
$colors    = [ 'Black', 'Silver', 'Gold', 'Natural' ];
$skus      = [];
$i         = 0;
$slugs     = array_keys( $types );
foreach ( $slugs as $tidx => $slug ) {
	$count = $slug === 'inner' ? 1 : 4;
	for ( $j = 1; $j <= $count; $j++ ) {
		$i++;
		$name  = sprintf( '%s 샘플 부품 %02d', $types[ $slug ][0], $j );
		$pname = 'sample-' . $slug . '-' . $j;
		$post  = get_page_by_path( $pname, OBJECT, 'part' );
		if ( ! $post ) {
			$pid  = wp_insert_post( [
				'post_type'   => 'part',
				'post_status' => 'publish',
				'post_title'  => $name,
				'post_name'   => $pname,
			] );
			$att  = oksung_seed_image( "seed-{$slug}-{$j}", 60 + ( $tidx * 30 ) % 180, 90, 140 );
			set_post_thumbnail( $pid, $att );
			update_post_meta( $pid, 'specs', [
				[ 'key' => '재질', 'value' => $materials[ $i % count( $materials ) ] ],
				[ 'key' => '크기', 'value' => ( 20 + $i * 5 ) . 'mm' ],
				[ 'key' => '색상', 'value' => $colors[ $i % count( $colors ) ] ],
			] );
			wp_set_object_terms( $pid, [ $term_ids[ $slug ] ], 'part_type' );
		} else {
			$pid = $post->ID;
		}
		$skus[ $slug ][] = $pid;
	}
}

// bag_map: 가방 이미지 + 표시 유형 부품으로 핫스팟 4개
if ( ! oksung_default_bag_map() ) {
	$bag_img = oksung_seed_image( 'seed-bag-map', 45, 45, 60 );
	$pick    = fn( $slug ) => $skus[ $slug ][0];
	$map     = wp_insert_post( [
		'post_type'   => 'bag_map',
		'post_status' => 'publish',
		'post_title'  => '기본 가방 맵',
	] );
	update_post_meta( $map, 'bag_image', $bag_img );
	update_post_meta( $map, 'hotspots', [
		[ 'label' => '핸들',   'part_id' => $pick( 'handle' ), 'x' => 35, 'y' => 5,  'w' => 30, 'h' => 15 ],
		[ 'label' => '버클',   'part_id' => $pick( 'buckle' ), 'x' => 20, 'y' => 45, 'w' => 15, 'h' => 15 ],
		[ 'label' => '지퍼',   'part_id' => $pick( 'zipper' ), 'x' => 60, 'y' => 30, 'w' => 30, 'h' => 10 ],
		[ 'label' => '스트랩', 'part_id' => $pick( 'strap' ),  'x' => 55, 'y' => 70, 'w' => 15, 'h' => 25 ],
	] );
}

printf( "seeded: parts=%d types=%d map=%d\n",
	wp_count_posts( 'part' )->publish,
	count( $term_ids ),
	oksung_default_bag_map()
);
