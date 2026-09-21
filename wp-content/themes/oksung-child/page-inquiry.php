<?php
/**
 * Template Name: Inquiry Page
 * Description: 2-Column Split Layout Inquiry & Quotation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$theme_uri = get_stylesheet_directory_uri();
$company_asset_dir = $theme_uri . '/assets/company';

$forms = get_posts( [
	'post_type'      => 'wpcf7_contact_form',
	'post_status'    => 'publish',
	'posts_per_page' => 1,
	'orderby'        => 'ID',
	'order'          => 'ASC',
	'fields'         => 'ids',
] );

$form_id = $forms ? $forms[0] : 0;
if ( function_exists( 'pll_current_language' ) ) {
	$lang_forms = get_option( 'oksung_cf7_forms', [] );
	$lang       = pll_current_language();
	if ( $lang && isset( $lang_forms[ $lang ] ) ) {
		$form_id = $lang_forms[ $lang ];
	}
}
$form_id = absint( $form_id );
?>

<main id="primary" class="site-main oksung-inquiry-page">
	<?php
	while ( have_posts() ) :
		the_post();
		?>

		<!-- 1. Header Section -->
		<header class="oksung-inquiry-header">
			<span class="oksung-inquiry-badge">Direct Contact &amp; Quote Request</span>
			<h1 class="oksung-inquiry-title"><?php echo esc_html( oksung_t( '견적 및 맞춤 제작 문의' ) ); ?></h1>
			<p class="oksung-inquiry-lead">
				<?php echo esc_html( oksung_t( '기성 부품 대량 납품부터 신규 금형 설계·사출 제작까지, 옥성공업 엔지니어링 팀이 신속하게 답변드립니다.' ) ); ?>
			</p>
		</header>

		<!-- 2. 2-Column Grid -->
		<div class="oksung-inquiry-grid">
			<!-- Left Column: Company & Factory Locations -->
			<aside class="oksung-inquiry-info" aria-label="<?php echo esc_attr( oksung_t( '본사 및 공장 거점 안내' ) ); ?>">
				<!-- Card 1: 한국 본사 -->
				<article class="oksung-info-card">
					<div class="oksung-info-card-header">
						<span class="oksung-info-tag"><?php echo esc_html( oksung_t( 'HQ &amp; R&amp;D' ) ); ?></span>
						<h2 class="oksung-info-card-title"><?php echo esc_html( oksung_t( '한국 본사 (R&amp;D / 영업 총괄)' ) ); ?></h2>
					</div>
					<ul class="oksung-info-list">
						<li class="oksung-info-item">
							<span class="oksung-info-icon" aria-hidden="true">📍</span>
							<div class="oksung-info-detail">
								<span class="oksung-info-label"><?php echo esc_html( oksung_t( '주소' ) ); ?></span>
								<span class="oksung-info-val"><?php echo esc_html( oksung_t( '경기도 안양시 동안구 벌말로 66 A동 516호' ) ); ?></span>
							</div>
						</li>
						<li class="oksung-info-item">
							<span class="oksung-info-icon" aria-hidden="true">📞</span>
							<div class="oksung-info-detail">
								<span class="oksung-info-label"><?php echo esc_html( oksung_t( '전화' ) ); ?></span>
								<a href="tel:031-424-6999" class="oksung-info-link">031-424-6999</a>
							</div>
						</li>
						<li class="oksung-info-item">
							<span class="oksung-info-icon" aria-hidden="true">✉️</span>
							<div class="oksung-info-detail">
								<span class="oksung-info-label"><?php echo esc_html( oksung_t( '이메일' ) ); ?></span>
								<a href="mailto:info@oksung.co" class="oksung-info-link">info@oksung.co</a>
							</div>
						</li>
						<li class="oksung-info-item oksung-info-item--scope">
							<span class="oksung-info-icon" aria-hidden="true">⚙️</span>
							<div class="oksung-info-detail">
								<span class="oksung-info-label"><?php echo esc_html( oksung_t( '업무' ) ); ?></span>
								<span class="oksung-info-val"><?php echo esc_html( oksung_t( '업무: 신규 금형 기획, 3D 샘플링, 해외 영업 및 SCM' ) ); ?></span>
							</div>
						</li>
					</ul>
				</article>

				<!-- Card 2: 옥성비나 스마트 팩토리 -->
				<article class="oksung-info-card oksung-info-card--factory">
					<div class="oksung-info-media">
						<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/company/factory-exterior.jpg' ); ?>" 
						     alt="<?php echo esc_attr( oksung_t( '옥성비나 (OK SUNG VINA 스마트 팩토리) 외경' ) ); ?>" 
						     class="oksung-inquiry-factory-img" 
						     loading="lazy" 
						     width="600" 
						     height="340" />
						<span class="oksung-info-media-badge">OK SUNG VINA · 10,000㎡</span>
					</div>
					<div class="oksung-info-card-header">
						<span class="oksung-info-tag"><?php echo esc_html( oksung_t( 'Smart Factory' ) ); ?></span>
						<h2 class="oksung-info-card-title"><?php echo esc_html( oksung_t( '옥성비나 (OK SUNG VINA 스마트 팩토리)' ) ); ?></h2>
					</div>
					<ul class="oksung-info-list">
						<li class="oksung-info-item">
							<span class="oksung-info-icon" aria-hidden="true">📍</span>
							<div class="oksung-info-detail">
								<span class="oksung-info-label"><?php echo esc_html( oksung_t( '위치' ) ); ?></span>
								<span class="oksung-info-val"><?php echo esc_html( oksung_t( '베트남 빈증성 송탄3 산업단지 (10,000㎡)' ) ); ?></span>
							</div>
						</li>
						<li class="oksung-info-item oksung-info-item--scope">
							<span class="oksung-info-icon" aria-hidden="true">🏭</span>
							<div class="oksung-info-detail">
								<span class="oksung-info-label"><?php echo esc_html( oksung_t( '설비' ) ); ?></span>
								<span class="oksung-info-val"><?php echo esc_html( oksung_t( '설비: 시트 압출, 진공성형, 5축 CNC, 고정밀 사출 라인' ) ); ?></span>
							</div>
						</li>
					</ul>
				</article>

				<!-- Card 3: 상담 안내 및 빠른 가이드 (FAQ/Tips) -->
				<article class="oksung-info-card oksung-info-card--tips">
					<div class="oksung-info-card-header">
						<span class="oksung-info-tag oksung-info-tag--accent"><?php echo esc_html( oksung_t( 'Guide &amp; Tips' ) ); ?></span>
						<h2 class="oksung-info-card-title"><?php echo esc_html( oksung_t( '상담 안내 및 빠른 가이드' ) ); ?></h2>
					</div>
					<ul class="oksung-tips-list">
						<li class="oksung-tip-item">
							<span class="oksung-tip-bullet" aria-hidden="true">✓</span>
							<p class="oksung-tip-text">
								<?php echo esc_html( oksung_t( '샘플 요청 시 원하시는 부품 코드(예: yamaha-buckle, bmw-handle)를 기재해 주시면 신속하게 샘플을 발송해 드립니다.' ) ); ?>
							</p>
						</li>
						<li class="oksung-tip-item">
							<span class="oksung-tip-bullet" aria-hidden="true">✓</span>
							<p class="oksung-tip-text">
								<?php echo esc_html( oksung_t( '영업일 기준 24시간 이내 담당 엔지니어 배정 후 상세 견적서 송부' ) ); ?>
							</p>
						</li>
					</ul>
				</article>
			</aside>

			<!-- Right Column: Form Container wrapping CF7 -->
			<section class="oksung-inquiry-form-card" aria-label="<?php echo esc_attr( oksung_t( '문의 양식' ) ); ?>">
				<div class="oksung-form-header">
					<span class="oksung-form-tag"><?php echo esc_html( oksung_t( 'Quick Quotation' ) ); ?></span>
					<h2 class="oksung-form-title"><?php echo esc_html( oksung_t( '온라인 견적 및 기술 문의' ) ); ?></h2>
					<div class="oksung-form-desc">
						<?php the_content(); ?>
					</div>
				</div>

				<div class="oksung-inquiry-form">
					<?php
					if ( $form_id && shortcode_exists( 'contact-form-7' ) ) {
						echo do_shortcode( '[contact-form-7 id="' . $form_id . '"]' );
					} else {
						echo '<p class="oksung-form-empty">' . esc_html( oksung_t( '문의 폼 준비 중입니다.' ) ) . '</p>';
					}
					?>
				</div>
				<div id="oksung-inquiry-toast" class="oksung-inquiry-toast" role="status" aria-live="polite" aria-atomic="true"></div>
			</section>
		</div>

	<?php endwhile; ?>
</main>

<?php
get_footer();
