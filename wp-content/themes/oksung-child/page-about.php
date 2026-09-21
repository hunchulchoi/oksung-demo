<?php
/**
 * Template Name: About Us Page
 * Description: Industrial Bento Grid Company Introduction
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$theme_uri = get_stylesheet_directory_uri();
$company_asset_dir = $theme_uri . '/assets/company';
?>

<main id="primary" class="site-main oksung-about-page">

	<!-- 1. Hero Section -->
	<section class="oksung-about-hero">
		<div class="oksung-about-hero-content">
			<span class="oksung-about-badge">Since 1971 · 50+ Years Manufacturing Heritage</span>
			<h1 class="oksung-about-title oksung-scroll-title"><?php echo esc_html( oksung_t( '옥성공업 (OKSUNG IND. CO., LTD.)' ) ); ?></h1>
			<p class="oksung-about-lead">
				<?php echo esc_html( oksung_t( '1971년 서울에서 창립한 플라스틱 성형 전문기업 옥성공업은 반세기에 걸쳐 축적된 독보적인 금형 설계 및 정밀 성형 노하우를 보유하고 있습니다. 대한민국 안양 본사의 글로벌 R&D 기획 및 SCM 총괄 역량과 베트남 빈증 10,000㎡ 스마트 팩토리(OK SUNG VINA)의 대규모 제조 인프라를 바탕으로 글로벌 아웃도어 및 명품 가방 브랜드에 최고 품질의 부품을 공급합니다.' ) ); ?>
			</p>
		</div>
		<div class="oksung-about-hero-media">
			<img src="<?php echo esc_url( $company_asset_dir . '/factory-exterior.jpg' ); ?>" 
			     alt="<?php echo esc_attr( oksung_t( '옥성비나 (OK SUNG VINA) 베트남 빈증 스마트 팩토리 외경' ) ); ?>" 
			     class="oksung-about-hero-img" 
			     width="1600" 
			     height="900" 
			     loading="eager" />
			<div class="oksung-hero-tag">
				<span class="oksung-tag-dot"></span>
				<span class="oksung-tag-text"><?php echo esc_html( oksung_t( 'OK SUNG VINA · 베트남 빈증 송탄3 산업단지 10,000㎡ 스마트 공장' ) ); ?></span>
			</div>
		</div>
	</section>

	<!-- 2. Metric Bar -->
	<section class="oksung-metric-bar" aria-label="<?php echo esc_attr( oksung_t( '주요 실적 및 역량' ) ); ?>">
		<div class="oksung-metric-item">
			<span class="oksung-metric-val"><?php echo esc_html( oksung_t( '1971년' ) ); ?></span>
			<span class="oksung-metric-label"><?php echo esc_html( oksung_t( '창립 및 업력 53년' ) ); ?></span>
		</div>
		<div class="oksung-metric-item">
			<span class="oksung-metric-val">10,000㎡</span>
			<span class="oksung-metric-label"><?php echo esc_html( oksung_t( '베트남 생산 거점' ) ); ?></span>
		</div>
		<div class="oksung-metric-item">
			<span class="oksung-metric-val">396+</span>
			<span class="oksung-metric-label"><?php echo esc_html( oksung_t( '자체 규격 금형 SKU' ) ); ?></span>
		</div>
		<div class="oksung-metric-item">
			<span class="oksung-metric-val">bluesign® &amp; GRS</span>
			<span class="oksung-metric-label"><?php echo esc_html( oksung_t( '글로벌 친환경 인증' ) ); ?></span>
		</div>
	</section>

	<!-- 3. Bento Grid Section -->
	<section class="oksung-about-bento-section">
		<div class="oksung-section-header">
			<span class="oksung-section-kicker">MANUFACTURING INFRASTRUCTURE</span>
			<h2 class="oksung-section-title oksung-scroll-title"><?php echo esc_html( oksung_t( '스마트 제조 인프라 & 품질 인증' ) ); ?></h2>
			<p class="oksung-section-desc">
				<?php echo esc_html( oksung_t( '원소재 압출부터 금형 설계, 정밀 사출, 진공성형, 친환경 인증까지 빈틈없는 일관 제조 라인을 운영합니다.' ) ); ?>
			</p>
		</div>

		<div class="oksung-about-bento">
			<!-- Large Card: One-stop Production System -->
			<article class="oksung-bento-card oksung-bento-card--large">
				<div class="oksung-bento-media">
					<img src="<?php echo esc_url( $company_asset_dir . '/factory-interior.jpg' ); ?>" 
					     alt="<?php echo esc_attr( oksung_t( '원소재 압출부터 직수출까지 One-stop 생산체제 공장 내부' ) ); ?>" 
					     class="oksung-bento-img" 
					     loading="lazy" />
					<span class="oksung-bento-badge">OK SUNG VINA · 10,000㎡</span>
				</div>
				<div class="oksung-bento-body">
					<h3 class="oksung-bento-title"><?php echo esc_html( oksung_t( '원소재 압출부터 직수출까지 One-stop 생산체제' ) ); ?></h3>
					<p class="oksung-bento-text">
						<?php echo esc_html( oksung_t( 'OK SUNG VINA (베트남 빈증) 10,000㎡ 공장은 ABS, PC, HIPS, PP, PE 등 다양한 고기능성 플라스틱 원소재 시트 압출(Sheet Extrusion)부터 대형 진공성형(Vacuum Forming), 고정밀 플라스틱 사출(Injection Molding), 조립 및 품질 검수까지 자체 완결형 One-stop 생산 라인을 갖추고 있습니다. 중간 외주 공정 없이 철저한 품질 관리 하에 글로벌 고객사로 직수출합니다.' ) ); ?>
					</p>
					<ul class="oksung-bento-features">
						<li><span><?php echo esc_html( oksung_t( '자체 시트 압출 & 진공성형 라인' ) ); ?></span></li>
						<li><span><?php echo esc_html( oksung_t( '초정밀 플라스틱 사출 공정' ) ); ?></span></li>
						<li><span><?php echo esc_html( oksung_t( '전 공정 자체 품질 검수 및 글로벌 직수출 체제' ) ); ?></span></li>
					</ul>
				</div>
			</article>

			<!-- Small Card 1: 5-axis CNC Precision Machining -->
			<article class="oksung-bento-card oksung-bento-card--small">
				<div class="oksung-bento-media">
					<img src="<?php echo esc_url( $company_asset_dir . '/machine-facility.jpg' ); ?>" 
					     alt="<?php echo esc_attr( oksung_t( '5축 CNC 정밀 가공 라인 설비' ) ); ?>" 
					     class="oksung-bento-img" 
					     loading="lazy" />
					<span class="oksung-bento-badge">PRECISION TOOLING</span>
				</div>
				<div class="oksung-bento-body">
					<h3 class="oksung-bento-title"><?php echo esc_html( oksung_t( '5축 CNC 정밀 가공 라인' ) ); ?></h3>
					<p class="oksung-bento-text">
						<?php echo esc_html( oksung_t( '오차 범위 ±0.02mm의 초정밀 5축 CNC 가공 설비와 자동화 사출 설비를 운용하여, 복잡한 3차원 곡면 부품과 고내구성 프리미엄 아웃도어 하드웨어를 한치의 오차 없이 양산합니다. 신제품 프로토타입부터 대량 양산 금형까지 직접 제작·유지보수합니다.' ) ); ?>
					</p>
				</div>
			</article>

			<!-- Small Card 2: GRS & bluesign Certification -->
			<article class="oksung-bento-card oksung-bento-card--small">
				<div class="oksung-bento-media">
					<img src="<?php echo esc_url( $company_asset_dir . '/cert-grs.jpg' ); ?>" 
					     alt="<?php echo esc_attr( oksung_t( 'GRS & bluesign 친환경 인증 현판 및 인증서' ) ); ?>" 
					     class="oksung-bento-img" 
					     loading="lazy" />
					<span class="oksung-bento-badge">ESG &amp; SUSTAINABILITY</span>
				</div>
				<div class="oksung-bento-body">
					<h3 class="oksung-bento-title"><?php echo esc_html( oksung_t( 'GRS & bluesign® 친환경 인증' ) ); ?></h3>
					<p class="oksung-bento-text">
						<?php echo esc_html( oksung_t( '글로벌 친환경 섬유 및 화학물질 관리 표준인 bluesign® SYSTEM PARTNER(2022) 인증 및 국제 재생 표준 GRS(Global Recycled Standard, Control Union CU 1254163, 2024) 인증 획득으로 지속 가능한 리사이클 부품 공급망을 선도합니다.' ) ); ?>
					</p>
				</div>
			</article>
		</div>
	</section>

	<!-- 4. History Timeline -->
	<section class="oksung-about-section oksung-timeline-section">
		<div class="oksung-section-header">
			<span class="oksung-section-kicker">HERITAGE &amp; MILESTONES</span>
			<h2 class="oksung-section-title oksung-scroll-title"><?php echo esc_html( oksung_t( '옥성공업 연혁 (History)' ) ); ?></h2>
			<p class="oksung-section-desc">
				<?php echo esc_html( oksung_t( '1971년부터 이어온 반세기 제조 기술 혁신의 발자취입니다.' ) ); ?>
			</p>
		</div>

		<div class="oksung-timeline">
			<ol class="oksung-timeline-list">
				<li class="oksung-timeline-item">
					<div class="oksung-timeline-year">1971</div>
					<div class="oksung-timeline-content">
						<h3 class="oksung-timeline-heading"><?php echo esc_html( oksung_t( '옥성 창립' ) ); ?></h3>
						<p class="oksung-timeline-desc"><?php echo esc_html( oksung_t( '서울에서 플라스틱 성형 전문기업 옥성(OKSUNG) 창립' ) ); ?></p>
					</div>
				</li>
				<li class="oksung-timeline-item">
					<div class="oksung-timeline-year">1982</div>
					<div class="oksung-timeline-content">
						<h3 class="oksung-timeline-heading"><?php echo esc_html( oksung_t( '법인 설립' ) ); ?></h3>
						<p class="oksung-timeline-desc"><?php echo esc_html( oksung_t( '옥성공업주식회사 법인 설립 및 대량 사출 양산 라인 확장' ) ); ?></p>
					</div>
				</li>
				<li class="oksung-timeline-item">
					<div class="oksung-timeline-year">2002</div>
					<div class="oksung-timeline-content">
						<h3 class="oksung-timeline-heading"><?php echo esc_html( oksung_t( '베트남 법인 설립' ) ); ?></h3>
						<p class="oksung-timeline-desc"><?php echo esc_html( oksung_t( '글로벌 생산 기지 구축을 위한 베트남 현지 법인 OKSUNG VINA 설립' ) ); ?></p>
					</div>
				</li>
				<li class="oksung-timeline-item">
					<div class="oksung-timeline-year">2003</div>
					<div class="oksung-timeline-content">
						<h3 class="oksung-timeline-heading"><?php echo esc_html( oksung_t( '빈증 송탄3 10,000㎡ 공장 준공' ) ); ?></h3>
						<p class="oksung-timeline-desc"><?php echo esc_html( oksung_t( '베트남 빈증성 송탄3 산업단지 내 10,000㎡ 규모 최신 제조 공장 완공' ) ); ?></p>
					</div>
				</li>
				<li class="oksung-timeline-item">
					<div class="oksung-timeline-year">2007~2014</div>
					<div class="oksung-timeline-content">
						<h3 class="oksung-timeline-heading"><?php echo esc_html( oksung_t( '소재 압출 및 진공성형 라인 구축' ) ); ?></h3>
						<p class="oksung-timeline-desc"><?php echo esc_html( oksung_t( 'ABS·PC·HIPS·PP·PE 고기능성 플라스틱 시트 자체 압출 및 진공성형 설비 구축' ) ); ?></p>
					</div>
				</li>
				<li class="oksung-timeline-item">
					<div class="oksung-timeline-year">2018~2021</div>
					<div class="oksung-timeline-content">
						<h3 class="oksung-timeline-heading"><?php echo esc_html( oksung_t( '5축 CNC 도입' ) ); ?></h3>
						<p class="oksung-timeline-desc"><?php echo esc_html( oksung_t( '초정밀 5축 CNC 머시닝 설비 2차례 도입 및 스마트 금형 제조 공정 자동화' ) ); ?></p>
					</div>
				</li>
				<li class="oksung-timeline-item">
					<div class="oksung-timeline-year">2022</div>
					<div class="oksung-timeline-content">
						<h3 class="oksung-timeline-heading"><?php echo esc_html( oksung_t( 'bluesign® SYSTEM 파트너 인증' ) ); ?></h3>
						<p class="oksung-timeline-desc"><?php echo esc_html( oksung_t( '글로벌 환경·보건·안전 친환경 공급망 bluesign® 공식 파트너 인증 획득' ) ); ?></p>
					</div>
				</li>
				<li class="oksung-timeline-item">
					<div class="oksung-timeline-year">2024</div>
					<div class="oksung-timeline-content">
						<h3 class="oksung-timeline-heading"><?php echo esc_html( oksung_t( 'GRS 국제 재생 표준 인증' ) ); ?></h3>
						<p class="oksung-timeline-desc"><?php echo esc_html( oksung_t( 'Global Recycled Standard(Control Union CU 1254163) 친환경 재활용 부품 인증 획득' ) ); ?></p>
					</div>
				</li>
			</ol>
		</div>
	</section>

	<!-- 5. Global Partners -->
	<section class="oksung-about-section oksung-partners-section">
		<div class="oksung-section-header">
			<span class="oksung-section-kicker">GLOBAL CLIENTS &amp; TRUST</span>
			<h2 class="oksung-section-title oksung-scroll-title"><?php echo esc_html( oksung_t( '글로벌 파트너스 (Global Partners)' ) ); ?></h2>
			<p class="oksung-section-desc">
				<?php echo esc_html( oksung_t( '전 세계 시장을 선도하는 글로벌 프리미엄 브랜드들이 옥성공업의 기술력을 신뢰합니다.' ) ); ?>
			</p>
		</div>

		<div class="oksung-partners">
			<div class="oksung-partners-grid">
				<div class="oksung-partner-card">
					<span class="oksung-partner-name">Osprey</span>
					<span class="oksung-partner-category">Global Outdoor Packs</span>
				</div>
				<div class="oksung-partner-card">
					<span class="oksung-partner-name">IKEA</span>
					<span class="oksung-partner-category">Global Home &amp; Travel</span>
				</div>
				<div class="oksung-partner-card">
					<span class="oksung-partner-name">Under Armour</span>
					<span class="oksung-partner-category">Performance Sports Gear</span>
				</div>
				<div class="oksung-partner-card">
					<span class="oksung-partner-name">Yamaha</span>
					<span class="oksung-partner-category">Motorsports &amp; Equipment</span>
				</div>
				<div class="oksung-partner-card">
					<span class="oksung-partner-name">Cole Haan</span>
					<span class="oksung-partner-category">Lifestyle &amp; Luggage</span>
				</div>
				<div class="oksung-partner-card">
					<span class="oksung-partner-name">USWE</span>
					<span class="oksung-partner-category">Action Sports Packs</span>
				</div>
			</div>

			<div class="oksung-partners-banner">
				<img src="<?php echo esc_url( $company_asset_dir . '/brand-clients.jpg' ); ?>" 
				     alt="<?php echo esc_attr( oksung_t( '옥성공업 주요 글로벌 고객사 및 파트너 레퍼런스' ) ); ?>" 
				     class="oksung-partners-banner-img" 
				     loading="lazy" />
			</div>
		</div>
	</section>

	<!-- 6. Bottom CTA Section -->
	<section class="oksung-about-cta">
		<div class="oksung-about-cta-inner">
			<h2 class="oksung-about-cta-title oksung-scroll-title"><?php echo esc_html( oksung_t( '맞춤 부품 설계 및 금형 제작 상담이 필요하신가요?' ) ); ?></h2>
			<p class="oksung-about-cta-desc">
				<?php echo esc_html( oksung_t( '50년 제조 노하우와 396개 이상의 자체 규격 금형 라이브러리, 초정밀 5축 CNC 가공 인프라로 고객사의 프로젝트에 최적화된 맞춤형 솔루션을 제공합니다.' ) ); ?>
			</p>
			<div class="oksung-about-cta-action">
				<a href="<?php echo esc_url( oksung_page_url( 'inquiry' ) ); ?>" class="oksung-cta-btn">
					<?php echo esc_html( oksung_t( '제작·견적 문의하기' ) ); ?>
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<line x1="5" y1="12" x2="19" y2="12"></line>
						<polyline points="12 5 19 12 12 19"></polyline>
					</svg>
				</a>
			</div>
		</div>
	</section>

</main>

<script>
(function() {
	if ('IntersectionObserver' in window) {
		var titles = document.querySelectorAll('.oksung-scroll-title, .oksung-section-header');
		var observer = new IntersectionObserver(function(entries) {
			entries.forEach(function(entry) {
				if (entry.isIntersecting) {
					entry.target.classList.add('is-inview');
				}
			});
		}, {
			threshold: 0.15,
			rootMargin: '0px 0px -40px 0px'
		});
		titles.forEach(function(el) {
			observer.observe(el);
		});
	}
})();
</script>

<?php
get_footer();
