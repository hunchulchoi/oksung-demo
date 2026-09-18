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
	<?php require get_stylesheet_directory() . '/template-parts/catalog.php'; ?>

	<section class="oksung-cta oksung-reveal">
		<h2><?php echo esc_html( oksung_t( '원하시는 규격의 부품을 찾지 못하셨나요?' ) ); ?></h2>
		<p><?php echo esc_html( oksung_t( '옥성공업은 40년 금형 사출 기술력으로 맞춤 금형 제작 및 대량 공급이 가능합니다.' ) ); ?></p>
		<a class="oksung-inquiry-cta" href="<?php echo esc_url( home_url( '/inquiry/' ) ); ?>">
			<?php echo esc_html( oksung_t( '부품 제작·견적 문의하기' ) ); ?>
		</a>
	</section>
</main>

<?php
get_footer();
