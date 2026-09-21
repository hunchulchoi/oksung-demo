<?php
/**
 * Template Name: 제품 카탈로그
 *
 * 쇼룸에서 분리된 제품 목록 페이지 — 유형 사이드바 + 필터 + 카드 그리드 + 상세 드로어.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$v = oksung_showroom_payload_vars();
extract( $v, EXTR_SKIP );
?>

<main id="primary" class="site-main oksung-showroom">
	<?php require get_stylesheet_directory() . '/template-parts/catalog.php'; // CTA 포함 ?>
</main>

<?php
get_footer();
