<?php
/**
 * Front page template: Interactive Bag Parts Showroom
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();


$v = oksung_showroom_payload_vars();
$active_hotspots = $v['active_hotspots'];
$initial_hotspot = $v['initial_hotspot'];
$categories      = $v['categories'];
$inquiry_url     = $v['inquiry_url'];

$model_url = get_stylesheet_directory_uri() . '/assets/vendor/backpack-web.glb';

$hero_img_url = '';
$default_map_id = oksung_default_bag_map();
if ( $default_map_id ) {
	$map_data = oksung_bag_map( $default_map_id );
	if ( ! empty( $map_data['bag_image'] ) ) {
		$hero_img_url = wp_get_attachment_image_url( $map_data['bag_image'], 'full' );
	}
}
if ( ! $hero_img_url ) {
	$hero_img_url = get_stylesheet_directory_uri() . '/assets/brand/oksung-bag-hero.jpg';
}
?>

<main id="primary" class="site-main oksung-showroom">
	<!-- 3D 인터랙티브 쇼룸 히어로 -->
	<script>
	(function() {
		function checkWebGL() {
			try {
				var canvas = document.createElement('canvas');
				var gl = canvas.getContext('webgl2') ||
				         canvas.getContext('webgl', { failIfMajorPerformanceCaveat: false }) ||
				         canvas.getContext('experimental-webgl', { failIfMajorPerformanceCaveat: false });
				var ok = !!(gl && (gl instanceof WebGLRenderingContext ||
				         (window.WebGL2RenderingContext && gl instanceof WebGL2RenderingContext)));
				if (gl && gl.getExtension) {
					var ext = gl.getExtension('WEBGL_lose_context');
					if (ext) ext.loseContext();
				}
				return ok;
			} catch (e) {
				return false;
			}
		}
		if (!checkWebGL()) {
			document.documentElement.classList.add('no-webgl');
		}
	})();
	</script>
	<section class="showroom oksung-hero" id="showroom" aria-label="<?php echo esc_attr( oksung_t( '가방 부품 디지털 쇼룸' ) ); ?>">
		<div class="showroom-stage" id="showroomStage">
			<!-- WebGL 지원 브라우저에서 동적으로 인스턴스화되는 3D 모델 템플릿 -->
			<template id="bag-model-template">
				<model-viewer class="bag-model"
							  src="<?php echo esc_url( $model_url ); ?>"
							  poster="<?php echo esc_url( $hero_img_url ); ?>"
							  alt="<?php echo esc_attr( oksung_t( '부품 적용 위치를 회전하며 확인할 수 있는 3D 백팩' ) ); ?>"
							  camera-controls
							  auto-rotate
							  rotation-per-second="10deg"
							  camera-orbit="-1.35deg 81.3deg 105%"
							  min-camera-orbit="auto 45deg 75%"
							  max-camera-orbit="auto 115deg 180%"
							  interaction-prompt="auto"
							  shadow-intensity="1.1"
							  shadow-softness="0.9"
							  exposure="1.08"
							  tone-mapping="neutral"
							  disable-pan>
					<?php foreach ( $active_hotspots as $ah ) : ?>
						<?php $is_act = ( $initial_hotspot && $initial_hotspot['slot'] === $ah['slot'] ); ?>
						<button slot="<?php echo esc_attr( $ah['slot'] ); ?>"
								type="button" aria-haspopup="dialog" aria-controls="partsPanel" class="part-dot<?php echo $is_act ? ' active' : ''; ?>"
								data-position="<?php echo esc_attr( $ah['position'] ); ?>"
								data-visibility-attribute="visible"
								data-normal="<?php echo esc_attr( $ah['normal'] ); ?>"
								data-slot="<?php echo esc_attr( $ah['slot'] ); ?>"
								data-category="<?php echo esc_attr( $ah['category_slug'] ); ?>"
								data-category-name="<?php echo esc_attr( $ah['category_name'] ); ?>"
								data-title="<?php echo esc_attr( $ah['title'] ); ?>"
								data-copy="<?php echo esc_attr( $ah['copy'] ); ?>"
								data-count="<?php echo (int) $ah['count']; ?>"
								data-url="<?php echo esc_attr( $ah['url'] ?? '' ); ?>"
								aria-pressed="<?php echo $is_act ? 'true' : 'false'; ?>"
								aria-label="<?php echo esc_attr( sprintf( '%s 제품 보기', $ah['title'] ) ); ?>">
							<span><?php echo esc_html( $ah['category_name'] ?: $ah['title'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</model-viewer>
			</template>
			<div class="model-mount" id="modelMount"></div>
			<div class="model-badge" style="display: none;">DRAG TO ROTATE · SCROLL TO ZOOM</div>
			<div class="showroom-loading" id="showroomLoading" role="status" aria-live="polite">
				<span class="showroom-spinner" aria-hidden="true"></span>
				<span class="showroom-loading-text"><?php echo esc_html( oksung_t( '3D 모델을 준비하고 있습니다…' ) ); ?></span>
			</div>

			<div class="showroom-fallback" id="showroomFallback">
				<?php get_template_part( 'template-parts/bag', 'map' ); ?>
			</div>
			<noscript>
				<style>.showroom-fallback{display:block!important} .model-badge,.showroom-loading{display:none!important}</style>
			</noscript>
		</div>

		<div class="showroom-info">
			<span class="showroom-number">INTERACTIVE VIEW / 01</span>
			<h1 class="screen-reader-text"><?php echo esc_html( oksung_t( '가방 부품 디지털 쇼룸' ) ); ?></h1>
			<ol class="showroom-hotspot-list" id="hotspotList" aria-label="<?php echo esc_attr( oksung_t( '부품 카테고리' ) ); ?>">
				<?php foreach ( $active_hotspots as $i => $ah ) : ?>
					<?php $is_act = ( $initial_hotspot && $initial_hotspot['slot'] === $ah['slot'] ); ?>
					<li>
						<button type="button"
								aria-haspopup="dialog" aria-controls="partsPanel" class="hotspot-item<?php echo $is_act ? ' active' : ''; ?>"
								data-slot="<?php echo esc_attr( $ah['slot'] ); ?>"
								data-category="<?php echo esc_attr( $ah['category_slug'] ); ?>"
								data-title="<?php echo esc_attr( $ah['title'] ); ?>"
								data-copy="<?php echo esc_attr( $ah['copy'] ); ?>"
								data-count="<?php echo (int) $ah['count']; ?>"
								data-url="<?php echo esc_attr( $ah['url'] ?? '' ); ?>"
								aria-pressed="<?php echo $is_act ? 'true' : 'false'; ?>">
							<span class="hotspot-num"><?php echo esc_html( substr( $ah['badge'], 0, 2 ) ); ?></span>
							<span class="hotspot-name"><?php echo esc_html( $ah['title'] ); ?></span>
							<span class="hotspot-count"><?php echo esc_html( sprintf( oksung_t( '%d개' ), $ah['count'] ) ); ?></span>
						</button>
					</li>
				<?php endforeach; ?>
			</ol>
			<div class="selected-part" aria-live="polite">
				<small><?php echo esc_html( oksung_t( '선택한 부품' ) ); ?></small>
				<h2 id="hotspotTitle"><?php echo esc_html( $initial_hotspot ? $initial_hotspot['title'] : oksung_t( '부품을 선택하세요' ) ); ?></h2>
				<p id="hotspotCopy"><?php echo esc_html( $initial_hotspot ? $initial_hotspot['copy'] : oksung_t( '3D 가방 모델에서 부품 마커를 클릭하세요.' ) ); ?></p>
				<a id="hotspotDetail" class="hotspot-detail" href="<?php echo esc_url( $initial_hotspot['url'] ?? '' ); ?>"<?php echo empty( $initial_hotspot['url'] ) ? ' hidden' : ''; ?>>
					<?php echo esc_html( oksung_t( '자세히 보기' ) ); ?> →
				</a>
			</div>
			<div class="showroom-actions">
				<button type="button" class="find-products" id="findProducts">
					<?php echo esc_html( sprintf( oksung_t( '관련 제품 %d개 보기' ), $initial_hotspot ? $initial_hotspot['count'] : 0 ) ); ?>
				</button>
				<button type="button" class="browse-all" id="browseAll"><?php echo esc_html( oksung_t( '전체 컬렉션' ) ); ?></button>
			</div>
			<p class="showroom-help"><?php echo esc_html( oksung_t( '부품을 선택하면 왼쪽에서 관련 제품을 확인할 수 있습니다.' ) ); ?></p>
		</div>
	</section>

	<section class="oksung-cta oksung-reveal">
		<h2><?php echo esc_html( oksung_t( '원하시는 규격의 부품을 찾지 못하셨나요?' ) ); ?></h2>
		<p><?php echo esc_html( oksung_t( '옥성공업은 40년 금형 사출 기술력으로 맞춤 금형 제작 및 대량 공급이 가능합니다.' ) ); ?></p>
		<a class="oksung-inquiry-cta" href="<?php echo esc_url( oksung_page_url( 'inquiry' ) ); ?>">
			<?php echo esc_html( oksung_t( '부품 제작·견적 문의하기' ) ); ?>
		</a>
	</section>

	<?php get_template_part( 'template-parts/showroom', 'panel' ); ?>

	<!-- 쇼룸 클라이언트 데이터 인라인 주입 -->
	<script id="oksung-showroom-data" type="application/json">
	<?php
	echo wp_json_encode( [
		'categories'  => $categories,
		'products'    => $v['products'],
		'inquiryUrl'  => $inquiry_url,
		'productsUrl' => oksung_page_url( 'products' ),
		'i18n'        => oksung_js_i18n(),
	], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS );
	?>
	</script>
</main>


<?php
get_footer();
