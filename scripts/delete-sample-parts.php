<?php
// 샘플 파트(sample-*) + 전용 attachment 삭제, 빈 유형/고아 핫스팟 보고
$deleted = 0;
$parts   = get_posts( [ 'post_type' => 'part', 'posts_per_page' => -1, 'post_status' => 'any', 'fields' => 'all' ] );
foreach ( $parts as $p ) {
	if ( strpos( $p->post_name, 'sample-' ) !== 0 ) {
		continue;
	}
	$t = get_post_thumbnail_id( $p->ID );
	if ( $t ) {
		wp_delete_attachment( $t, true );
	}
	$g = get_post_meta( $p->ID, 'gallery', true );
	if ( is_array( $g ) ) {
		foreach ( $g as $a ) {
			wp_delete_attachment( $a, true );
		}
	}
	wp_delete_post( $p->ID, true );
	$deleted++;
}
echo 'deleted parts: ', $deleted, "\n";

// 남은 part 0개인 유형
foreach ( get_terms( [ 'taxonomy' => 'part_type', 'hide_empty' => false ] ) as $term ) {
	$count = get_posts( [
		'post_type'      => 'part',
		'posts_per_page' => -1,
		'post_status'    => 'any',
		'fields'         => 'ids',
		'tax_query'      => [ [ 'taxonomy' => 'part_type', 'field' => 'term_id', 'terms' => $term->term_id ] ],
	] );
	if ( ! count( $count ) ) {
		echo 'empty term: ', $term->term_id, ' ', $term->slug, ' ', $term->name, "\n";
	}
}

// 삭제된 part를 가리키는 핫스팟 정리
foreach ( get_posts( [ 'post_type' => 'bag_map', 'posts_per_page' => -1, 'post_status' => 'any', 'fields' => 'all' ] ) as $m ) {
	$hs  = get_post_meta( $m->ID, 'hotspots', true );
	$new = [];
	foreach ( (array) $hs as $h ) {
		if ( get_post_status( (int) $h['part_id'] ) ) {
			$new[] = $h;
		}
	}
	if ( count( $new ) !== count( (array) $hs ) ) {
		update_post_meta( $m->ID, 'hotspots', $new );
		echo 'map ', $m->ID, ' cleaned: ', count( $new ), " hotspots\n";
	}
}

delete_transient( 'oksung_showroom_payload' );
echo "done\n";
