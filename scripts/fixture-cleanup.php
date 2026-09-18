<?php
// 테스트 픽스처 정리 / bag_map 복구
// 사용: wp eval-file /scripts/fixture-cleanup.php delete t9
//       wp eval-file /scripts/fixture-cleanup.php restore
if ( ! defined( 'ABSPATH' ) ) {
	exit( 1 );
}

$cmd    = $args[0] ?? 'restore';
$prefix = $args[1] ?? '';

if ( $cmd === 'delete' ) {
	if ( $prefix === '' ) {
		fwrite( STDERR, "prefix required\n" );
		exit( 1 );
	}
	foreach ( get_posts( [
		'post_type'      => [ 'part', 'bag_map' ],
		'post_status'    => 'any',
		'posts_per_page' => -1,
	] ) as $p ) {
		if ( strpos( $p->post_name, $prefix . '-' ) === 0 ) {
			wp_delete_post( $p->ID, true );
			echo "deleted {$p->post_type} {$p->post_name}\n";
		}
	}
	foreach ( get_posts( [
		'post_type'      => 'attachment',
		'post_status'    => 'any',
		'posts_per_page' => -1,
	] ) as $a ) {
		if ( strpos( $a->post_name, $prefix ) === 0 || strpos( $a->post_title, $prefix ) === 0 ) {
			wp_delete_attachment( $a->ID, true );
			echo "deleted att {$a->post_name}\n";
		}
	}
	exit( 0 );
}

if ( $cmd === 'draft-others' ) {
	if ( $prefix === '' ) {
		fwrite( STDERR, "prefix required\n" );
		exit( 1 );
	}
	foreach ( get_posts( [
		'post_type'      => 'bag_map',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
	] ) as $p ) {
		if ( strpos( $p->post_name, $prefix . '-' ) === 0 ) {
			continue;
		}
		wp_update_post( [ 'ID' => $p->ID, 'post_status' => 'draft' ] );
		echo "drafted {$p->ID}\n";
	}
	exit( 0 );
}

// restore: non-test drafts → publish
foreach ( get_posts( [
	'post_type'      => 'bag_map',
	'post_status'    => [ 'draft', 'private' ],
	'posts_per_page' => -1,
] ) as $p ) {
	if ( preg_match( '/^t[0-9]+-/', $p->post_name ) ) {
		continue;
	}
	wp_update_post( [ 'ID' => $p->ID, 'post_status' => 'publish' ] );
	echo "published {$p->ID} {$p->post_title}\n";
}
