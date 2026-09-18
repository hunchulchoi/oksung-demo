<?php
/**
 * 제품(부품 유형) 개요 페이지 — part_type 유형 카드 그리드
 */
get_header();

$hidden_ids = [];
foreach ( get_terms( [ 'taxonomy' => 'part_type', 'hide_empty' => false ] ) as $t ) {
	if ( get_term_meta( $t->term_id, 'is_visible', true ) === '0' ) {
		$hidden_ids[] = (int) $t->term_id;
	}
}

// 유형별 한 줄 설명 (docs/bag-parts-inventory.md 기반)
$type_desc = [
	'zp'             => '지퍼 슬라이더 손잡이 부속 — TPU/플라스틱 사출, 160종 이상 라인업',
	'others-1'       => 'Osprey 힙벨트 팁, 로고 파츠 등 브랜드 커스텀 사출 부자재',
	'buckle-1'       => '사이드 릴리즈·슬라이드 버클 — Yamaha, USWE, Under Armour 납품',
	'ring-1'         => 'D링·O링·9자링 등 스트랩 체결 링 — IKEA 납품 규격 포함',
	'wh-1'           => '웨빙 인서트 사출 일체형 가방 손잡이 — BMW, Under Armour 납품',
	'key-hook-1'     => '가방 내부 열쇠·파우치 연결 고리 및 카라비너형 부자재',
	'dog-hook-rdh-1' => '어깨 스트랩 연결용 360° 회전 체결 훅 — IKEA 납품 RDH-1',
	'cord-lock-1'    => '스트링 조임용 원터치 스프링 스토퍼 (FL·CL 시리즈)',
	'coner-cover-1'  => '여행용 가방·백팩 모서리 마모/충격 보호 가드',
	'zipper-clip-1'  => '스트링 정리 홀더 및 웨빙 고정 클립',
	'shoulder-pad-1' => '배낭 어깨 멜빵 완충 패드 및 캡 부속',
	'frame-sheet-1'  => '배낭 등판 지지·하중 분산 프레임 — Osprey 공급 규격',
	'honey-comb-1'   => '경량 통기 벌집 구조 보강판 — 등판·트롤리백 내부재',
	'tray-1'         => '가방 바닥 형상 유지·지지용 성형 트레이',
];

$all = get_terms( [
	'taxonomy'   => 'part_type',
	'hide_empty' => true,
	'exclude'    => $hidden_ids,
	'orderby'    => 'slug',
] );

$groups = [];
if ( ! is_wp_error( $all ) ) {
	foreach ( $all as $t ) {
		$group = '부품 유형';
		if ( $t->parent ) {
			$p = get_term( $t->parent, 'part_type' );
			if ( $p && ! is_wp_error( $p ) ) {
				$group = $p->name;
			}
		}
		$groups[ $group ][] = $t;
	}
}
?>

<main id="primary" class="site-main oksung-products">
	<header class="oksung-page-head">
		<h1><?php echo esc_html( oksung_t( '제품' ) ); ?></h1>
		<p><?php echo esc_html( oksung_t( '가방 부자재 14개 유형, 396종. 유형을 선택하면 해당 부품 목록으로 이동합니다.' ) ); ?></p>
		<?php get_search_form(); ?>
	</header>

	<?php foreach ( $groups as $group => $terms ) : ?>
		<section class="oksung-type-group">
			<h2><?php echo esc_html( $group ); ?></h2>
			<ul class="oksung-type-cards">
				<?php foreach ( $terms as $t ) : ?>
					<li>
						<a class="oksung-type-card" href="<?php echo esc_url( get_term_link( $t ) ); ?>">
							<span class="oksung-type-name"><?php echo esc_html( $t->name ); ?></span>
							<?php if ( ! empty( $type_desc[ $t->slug ] ) ) : ?>
								<span class="oksung-type-desc"><?php echo esc_html( $type_desc[ $t->slug ] ); ?></span>
							<?php endif; ?>
							<span class="oksung-type-count"><?php echo esc_html( sprintf( oksung_t( '%d종' ), (int) $t->count ) ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endforeach; ?>
</main>

<?php
get_footer();
