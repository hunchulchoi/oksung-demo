<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="primary" class="site-main">
	<section class="oksung-hero oksung-reveal">
		<div class="oksung-hero-copy">
			<p class="oksung-eyebrow"><?php echo esc_html( oksung_t( '가방 부품 디지털 쇼룸' ) ); ?></p>
			<h1><?php bloginfo( 'name' ); ?></h1>
			<p class="oksung-notice">
				<?php echo esc_html( oksung_t( '본 쇼룸은 제품 소개용입니다. 핫스팟(부품 위치)을 클릭하면 부품 상세로 이동합니다. 온라인 주문·결제·3D 뷰어는 제공하지 않습니다.' ) ); ?>
			</p>
		</div>
		<div class="oksung-hero-visual">
			<?php get_template_part( 'template-parts/bag', 'map' ); ?>
		</div>
	</section>

	<section class="oksung-search-band oksung-reveal">
		<?php get_search_form(); ?>
	</section>

	<section class="oksung-types oksung-reveal">
		<h2><?php echo esc_html( oksung_t( '부품 유형' ) ); ?></h2>
		<ul class="oksung-type-list">
			<?php
			$types = get_terms( [
				'taxonomy'   => 'part_type',
				'hide_empty' => true,
				'exclude'    => oksung_hidden_part_type_ids(),
			] );
			if ( ! is_wp_error( $types ) ) :
				foreach ( $types as $t ) :
					?>
					<li>
						<a href="<?php echo esc_url( get_term_link( $t ) ); ?>">
							<?php echo esc_html( $t->name ); ?>
							<span class="oksung-type-count">(<?php echo (int) $t->count; ?>)</span>
						</a>
					</li>
					<?php
				endforeach;
			endif;
			?>
		</ul>
	</section>

	<section class="oksung-cta oksung-reveal" aria-labelledby="oksung-cta-heading">
		<h2 id="oksung-cta-heading" class="oksung-cta-heading"><?php echo esc_html( oksung_t( '부품이 필요하신가요?' ) ); ?></h2>
		<a class="oksung-inquiry-cta" href="<?php echo esc_url( home_url( '/inquiry/' ) ); ?>"><?php echo esc_html( oksung_t( '부품 문의하기' ) ); ?></a>
	</section>
</main>
<?php
get_footer();
