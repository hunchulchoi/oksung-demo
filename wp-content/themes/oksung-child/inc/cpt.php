<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_type( 'part', [
		'labels'       => [
			'name'          => '부품',
			'singular_name' => '부품',
			'add_new_item'  => '부품 추가',
			'edit_item'     => '부품 편집',
		],
		'public'       => true,
		'has_archive'  => false,
		'rewrite'      => [ 'slug' => 'part' ],
		'menu_icon'    => 'dashicons-tag',
		'menu_position' => 20,
		'supports'     => [ 'title', 'thumbnail', 'editor' ],
		'show_in_rest' => true,
	] );

	register_post_type( 'bag_map', [
		'labels'        => [
			'name'          => '가방 맵',
			'singular_name' => '가방 맵',
			'add_new_item'  => '가방 맵 추가',
			'edit_item'     => '가방 맵 편집',
		],
		'public'        => false,
		'show_ui'       => true,
		'show_in_menu'  => true,
		'menu_icon'     => 'dashicons-location',
		'menu_position' => 21,
		'supports'      => [ 'title' ],
		'show_in_rest'  => true,
	] );
} );
