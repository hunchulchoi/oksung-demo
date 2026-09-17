<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_taxonomy( 'part_type', [ 'part' ], [
		'labels'       => [
			'name'          => '부품 유형',
			'singular_name' => '부품 유형',
			'menu_name'     => '부품 유형',
		],
		'public'       => true,
		'hierarchical' => true,
		'rewrite'      => [ 'slug' => 'type' ],
		'show_in_rest' => true,
	] );

	register_term_meta( 'part_type', 'is_visible', [
		'type'         => 'boolean',
		'single'       => true,
		'default'      => true,
		'show_in_rest' => true,
	] );
} );

// is_visible=false 유형 ID 목록 — 프론트 tax_query 제외용
function oksung_hidden_part_type_ids() {
	return get_terms( [
		'taxonomy'   => 'part_type',
		'hide_empty' => false,
		'fields'     => 'ids',
		'meta_query' => [ [ 'key' => 'is_visible', 'value' => '0' ] ],
	] );
}

add_action( 'part_type_add_form_fields', function () {
	?>
	<div class="form-field">
		<input type="hidden" name="oksung_is_visible_present" value="1">
		<label for="oksung-is-visible">
			<input type="checkbox" name="oksung_is_visible" id="oksung-is-visible" value="1" checked>
			프론트에 표시
		</label>
		<p class="description">체크 해제 시 네비·홈 미리보기·유형 목록에서 숨깁니다.</p>
	</div>
	<?php
} );

add_action( 'part_type_edit_form_fields', function ( $term ) {
	$visible = get_term_meta( $term->term_id, 'is_visible', true );
	?>
	<tr class="form-field">
		<th scope="row"><label for="oksung-is-visible">프론트 표시</label></th>
		<td>
			<input type="hidden" name="oksung_is_visible_present" value="1">
			<input type="checkbox" name="oksung_is_visible" id="oksung-is-visible" value="1" <?php checked( $visible !== '0' && $visible !== '' ); ?>>
			<p class="description">체크 해제 시 프론트 전체에서 숨깁니다. Admin·기존 부품 연결은 유지됩니다.</p>
		</td>
	</tr>
	<?php
} );

foreach ( [ 'created_part_type', 'edited_part_type' ] as $hook ) {
	add_action( $hook, function ( $term_id ) {
		if ( ! isset( $_POST['oksung_is_visible_present'] ) ) {
			return;
		}
		update_term_meta( $term_id, 'is_visible', isset( $_POST['oksung_is_visible'] ) ? '1' : '0' );
	} );
}

add_filter( 'manage_edit-part_type_columns', fn( $c ) => $c + [ 'oksung_visible' => '표시' ] );
add_filter( 'manage_part_type_custom_column', function ( $out, $col, $term_id ) {
	if ( $col === 'oksung_visible' ) {
		$v = get_term_meta( $term_id, 'is_visible', true );
		return $v === '0' ? '숨김' : '표시';
	}
	return $out;
}, 10, 3 );
