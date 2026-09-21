<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<dialog id="partsPanel" class="parts-panel" aria-labelledby="partsPanelTitle" aria-describedby="partsPanelCopy">
	<header class="parts-panel-header">
		<div class="parts-panel-heading">
			<div><small><?php echo esc_html( oksung_t( '부품 카테고리' ) ); ?></small><h2 id="partsPanelTitle"></h2></div>
			<button type="button" id="closePartsPanel" class="parts-panel-close" aria-label="<?php echo esc_attr( oksung_t( '닫기' ) ); ?>" autofocus>×</button>
		</div>
		<p id="partsPanelCopy"></p>
		<label for="partsPanelSearch"><?php echo esc_html( oksung_t( '선택한 카테고리에서 검색' ) ); ?></label>
		<input type="search" id="partsPanelSearch" placeholder="<?php echo esc_attr( oksung_t( '제품명, 품번, 재질, 규격' ) ); ?>" autocomplete="off">
		<p id="partsPanelCount" class="parts-panel-count" role="status" aria-live="polite"></p>
	</header>
	<div class="parts-panel-body">
		<ul id="partsPanelList" class="parts-panel-list"></ul>
		<p id="partsPanelEmpty" hidden><?php echo esc_html( oksung_t( '조건에 맞는 제품이 없습니다.' ) ); ?></p>
		<button type="button" id="partsPanelMore" class="parts-panel-more" hidden><?php echo esc_html( oksung_t( '더 보기' ) ); ?></button>
	</div>
	<footer class="parts-panel-footer"><a href="<?php echo esc_url( oksung_page_url( 'products' ) ); ?>"><?php echo esc_html( oksung_t( '전체 컬렉션' ) ); ?> →</a></footer>
</dialog>
