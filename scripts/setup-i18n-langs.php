<?php
/**
 * i18n 스캐폴딩 — ja/zh-cn 언어 추가, 번역 페이지, 언어별 메뉴.
 * 실행: docker compose exec -T -u root wpcli wp --allow-root eval-file /var/www/html/scripts/setup-i18n-langs.php
 * 멱등 — 재실행해도 중복 생성 없음.
 */

if ( ! defined( 'ABSPATH' ) || ! function_exists( 'PLL' ) ) {
	echo "Polylang inactive\n";
	return;
}

// 1. 언어 추가 (이미 있으면 스킵)
$existing = pll_languages_list( [ 'fields' => 'slug' ] );
foreach ( [
	[ 'name' => '日本語', 'slug' => 'ja', 'locale' => 'ja', 'flag' => 'jp', 'term_group' => 2 ],
	[ 'name' => '简体中文', 'slug' => 'zh-cn', 'locale' => 'zh_CN', 'flag' => 'cn', 'term_group' => 3 ],
] as $l ) {
	if ( ! in_array( $l['slug'], $existing, true ) ) {
		PLL()->model->languages->add( $l );
		echo "lang {$l['slug']}: added\n";
	}
}
$langs = pll_languages_list( [ 'fields' => 'slug' ] );

// 2. 번역 페이지 (about/inquiry/products × en/ja/zh-cn)
$page_defs = [
	'about'    => [ 'ko' => '회사 소개', 'en' => 'About us', 'ja' => '会社案内', 'zh-cn' => '关于我们' ],
	'inquiry'  => [ 'ko' => '문의', 'en' => 'Inquiry', 'ja' => 'お問い合わせ', 'zh-cn' => '咨询' ],
	'products' => [ 'ko' => '제품', 'en' => 'Products', 'ja' => '製品', 'zh-cn' => '产品' ],
];

foreach ( $page_defs as $slug => $titles ) {
	$ko_page = get_page_by_path( $slug, OBJECT, 'page' );
	if ( ! $ko_page ) {
		echo "page {$slug}: ko missing, skip\n";
		continue;
	}
	if ( ! pll_get_post_language( $ko_page->ID ) ) {
		pll_set_post_language( $ko_page->ID, 'ko' );
	}
	$translations = pll_get_post_translations( $ko_page->ID );
	foreach ( $langs as $lang ) {
		if ( 'ko' === $lang ) {
			$translations['ko'] = $ko_page->ID;
			continue;
		}
		if ( ! empty( $translations[ $lang ] ) && get_post( $translations[ $lang ] ) ) {
			continue;
		}
		// 同 slug 会被 WP canonical 解析到默认语言页 → 各语言用 {slug}-{lang}
		$tid = wp_insert_post( [
			'post_title'   => $titles[ $lang ] ?? $titles['ko'],
			'post_name'    => $slug . '-' . $lang,
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_content' => $ko_page->post_content,
		] );
		if ( is_wp_error( $tid ) ) {
			echo "page {$slug}/{$lang}: " . $tid->get_error_message() . "\n";
			continue;
		}
		pll_set_post_language( $tid, $lang );
		$translations[ $lang ] = $tid;
		echo "page {$slug}/{$lang}: #{$tid}\n";
	}
	pll_save_post_translations( $translations );

	// ko 원본의 실효 템플릿 = 메타값 또는 page-{slug}.php 계층 — 번역본엔 메타로 명시
	// (번역본 slug이 -{lang} 접미사라 slug 계층으로는 템플릿 매칭 안 됨)
	$tpl = get_page_template_slug( $ko_page->ID );
	if ( ! $tpl ) {
		$guess = "page-{$slug}.php";
		if ( file_exists( get_stylesheet_directory() . '/' . $guess ) ) {
			$tpl = $guess;
		}
	}
	global $wpdb;
	foreach ( $translations as $lang => $tid ) {
		if ( $tpl ) {
			update_post_meta( $tid, '_wp_page_template', $tpl );
		}
		// slug 正規化 → ko 用 {slug}，其它语言 {slug}-{lang}（同 slug 会被 canonical 劫持）
		$expected = 'ko' === $lang ? $slug : $slug . '-' . $lang;
		if ( get_post( $tid )->post_name !== $expected ) {
			$wpdb->update( $wpdb->posts, [ 'post_name' => $expected ], [ 'ID' => $tid ] );
			clean_post_cache( $tid );
		}
	}
}

// 3. 언어별 메뉴 (로컬라이즈 라벨, 번역 페이지 링크)
$labels = [
	'en'    => [ 'Showroom', 'Products', 'About us', 'Inquiry' ],
	'ja'    => [ 'ショールーム', '製品', '会社案内', 'お問い合わせ' ],
	'zh-cn' => [ '展厅', '产品', '关于我们', '咨询' ],
];
$nav_menus = get_option( 'polylang' )['nav_menus'] ?? [];

foreach ( $labels as $lang => $names ) {
	$menu_name = 'main-' . $lang;
	$menu_obj  = wp_get_nav_menu_object( $menu_name );
	$menu_id   = $menu_obj ? $menu_obj->term_id : wp_create_nav_menu( $menu_name );
	if ( is_wp_error( $menu_id ) ) {
		echo "menu {$lang}: " . $menu_id->get_error_message() . "\n";
		continue;
	}

	$urls = [
		pll_home_url( $lang ),
		get_permalink( pll_get_post( get_page_by_path( 'products' )->ID ?? 0, $lang ) ),
		get_permalink( pll_get_post( get_page_by_path( 'about' )->ID ?? 0, $lang ) ),
		get_permalink( pll_get_post( get_page_by_path( 'inquiry' )->ID ?? 0, $lang ) ),
	];

	// 기존 항목 제거 후 재생성 (멱등)
	foreach ( (array) wp_get_nav_menu_items( $menu_id ) as $item ) {
		wp_delete_post( $item->ID, true );
	}
	foreach ( $names as $i => $name ) {
		if ( ! $urls[ $i ] ) {
			continue;
		}
		wp_update_nav_menu_item( $menu_id, 0, [
			'menu-item-title'    => $name,
			'menu-item-url'      => $urls[ $i ],
			'menu-item-type'     => 'custom',
			'menu-item-object'   => 'custom',
			'menu-item-status'   => 'publish',
			'menu-item-position' => $i + 1,
		] );
	}
	$nav_menus['oksung-child']['primary'][ $lang ] = $menu_id;
	echo "menu {$lang}: #{$menu_id}\n";
}

// ko/en은 기존 메뉴 23 공유
$nav_menus['oksung-child']['primary']['ko'] = $nav_menus['oksung-child']['primary']['ko'] ?? 23;
$nav_menus['oksung-child']['primary']['en'] = $nav_menus['oksung-child']['primary']['en'] ?? 23;

$pll_opt             = get_option( 'polylang' );
$pll_opt['nav_menus'] = $nav_menus;
update_option( 'polylang', $pll_opt );
echo "done\n";
