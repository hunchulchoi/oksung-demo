<?php
/**
 * 제품 카탈로그 — 사이드바 유형 목록 + 필터 + 그리드 + 상세 드로어.
 * 필요 변수: $hidden_type_ids, $products, $unique_materials, $unique_sizes,
 *           $unique_colors, $categories, $inquiry_url
 * (oksung_showroom_payload_vars() 반환값을 extract 해서 사용)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
	<!-- 카탈로그 쉘 -->
	<div class="shell">
		<aside class="sidebar oksung-types" aria-label="<?php echo esc_attr( oksung_t( '부품 카테고리' ) ); ?>" id="categories">
			<ul class="oksung-type-list screen-reader-text">

				<?php
				$types = get_terms( [
					'taxonomy'   => 'part_type',
					'hide_empty' => true,
					'exclude'    => $hidden_type_ids,
				] );
				if ( ! is_wp_error( $types ) ) :
					foreach ( $types as $t ) :
						?>
						<li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( oksung_t( $t->name ) ); ?></a></li>
					<?php endforeach;
				endif; ?>
			</ul>
		</aside>


		<div class="catalog-content" id="catalog">
			<section class="intro">
				<div>
					<span class="eyebrow">Bag component collection</span>
					<h2><?php echo esc_html( oksung_t( '작은 부품이' ) ); ?><br><em><?php echo esc_html( oksung_t( '가방을 완성합니다.' ) ); ?></em></h2>
				</div>
				<p class="intro-copy">
					<strong><?php echo esc_html( sprintf( oksung_t( '등록 부품 %d종.' ), count( $products ) ) ); ?></strong><br>
					<?php echo esc_html( oksung_t( '형태와 규격을 비교하고 실제 적용 위치까지 한 화면에서 확인하세요.' ) ); ?>
				</p>
			</section>

			<!-- 검색 & 필터 툴바 -->
			<section class="toolbar" aria-label="<?php echo esc_attr( oksung_t( '제품 검색 및 필터' ) ); ?>">
				<label class="search">
					<span class="screen-reader-text"><?php echo esc_html( oksung_t( '제품 검색' ) ); ?></span>
					<input id="search" type="search" placeholder="<?php echo esc_attr( oksung_t( '품번 또는 제품명 검색' ) ); ?>" autocomplete="off" />
				</label>
				<select id="material" aria-label="<?php echo esc_attr( oksung_t( '재질' ) ); ?>">
					<option value=""><?php echo esc_html( oksung_t( '모든 재질' ) ); ?></option>
					<?php foreach ( array_keys( $unique_materials ) as $mat ) : ?>
						<option value="<?php echo esc_attr( $mat ); ?>"><?php echo esc_html( $mat ); ?></option>
					<?php endforeach; ?>
				</select>
				<select id="size" aria-label="<?php echo esc_attr( oksung_t( '규격' ) ); ?>">
					<option value=""><?php echo esc_html( oksung_t( '모든 규격' ) ); ?></option>
					<?php foreach ( array_keys( $unique_sizes ) as $sz ) : ?>
						<option value="<?php echo esc_attr( $sz ); ?>"><?php echo esc_html( $sz ); ?></option>
					<?php endforeach; ?>
				</select>
				<select id="color" aria-label="<?php echo esc_attr( oksung_t( '색상' ) ); ?>">
					<option value=""><?php echo esc_html( oksung_t( '모든 색상' ) ); ?></option>
					<?php foreach ( array_keys( $unique_colors ) as $col ) : ?>
						<option value="<?php echo esc_attr( $col ); ?>"><?php echo esc_html( $col ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="button" class="clear" id="clear"><?php echo esc_html( oksung_t( '초기화' ) ); ?></button>
			</section>

			<div class="results-head">
				<h3 id="resultTitle"><?php echo esc_html( oksung_t( '전체 부품' ) ); ?></h3>
				<span id="resultCount" aria-live="polite"></span>
			</div>

			<section class="grid" id="grid" aria-live="polite" role="list">
				<!-- JS filterProducts()로 동적 주입 -->
			</section>

			<button type="button" class="load-more" id="loadMore" hidden>
				<?php echo esc_html( oksung_t( '더 보기' ) ); ?>
			</button>

			<div class="empty" id="empty">
				<strong><?php echo esc_html( oksung_t( '조건에 맞는 제품이 없습니다.' ) ); ?></strong><br>
				<?php echo esc_html( oksung_t( '검색어나 필터를 바꿔보세요.' ) ); ?>
			</div>

			<p class="credit">
				<?php echo esc_html( oksung_t( '3D 쇼룸 모델: “Backpack” by Quaternius (CC0).' ) ); ?>
			</p>
		</div>
	</div>

	<!-- 제품 상세 드로어 & 오버레이 -->
	<div class="overlay" id="overlay"></div>
	<aside class="drawer" id="drawer" aria-modal="true" role="dialog" aria-hidden="true" aria-label="<?php echo esc_attr( oksung_t( '제품 상세' ) ); ?>">
		<button type="button" class="drawer-close" id="closeDrawer" aria-label="<?php echo esc_attr( oksung_t( '닫기' ) ); ?>">×</button>
		<div class="detail-image">
			<img id="detailImg" src="" alt="" />
		</div>
		<div class="detail">
			<div class="detail-code" id="detailCode"></div>
			<h2 id="detailName"></h2>
			<p class="detail-desc" id="detailDesc"></p>
			<div class="spec-table" id="specTable"></div>
			<div class="drawer-actions">
				<a class="drawer-btn drawer-btn-secondary" id="detailPermalink" href="#"><?php echo esc_html( oksung_t( '자세히 보기' ) ); ?></a>
				<a class="drawer-btn drawer-btn-primary" id="sampleBtn" href="#"><?php echo esc_html( oksung_t( '샘플 요청' ) ); ?></a>
			</div>
		</div>
	</aside>

	<div class="toast" id="toast" role="status" aria-live="polite"></div>

	<section class="oksung-cta oksung-reveal">
		<h2><?php echo esc_html( oksung_t( '원하시는 규격의 부품을 찾지 못하셨나요?' ) ); ?></h2>
		<p><?php echo esc_html( oksung_t( '옥성공업은 40년 금형 사출 기술력으로 맞춤 금형 제작 및 대량 공급이 가능합니다.' ) ); ?></p>
		<a class="oksung-inquiry-cta" href="<?php echo esc_url( home_url( '/inquiry/' ) ); ?>">
			<?php echo esc_html( oksung_t( '부품 제작·견적 문의하기' ) ); ?>
		</a>
	</section>

	<!-- 쇼룸 클라이언트 데이터 인라인 주입 -->
	<script id="oksung-showroom-data" type="application/json">
	<?php
	echo wp_json_encode( [
		'categories' => $categories,
		'products'    => $products,
		'inquiryUrl'  => $inquiry_url,
		'productsUrl' => wp_make_link_relative( home_url( '/products/' ) ),
		'i18n'        => oksung_js_i18n(),
	], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS );
	?>
	</script>
