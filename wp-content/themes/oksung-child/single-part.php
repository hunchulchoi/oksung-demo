<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="primary" class="site-main">
	<?php
	while ( have_posts() ) :
		the_post();
		$pid     = get_the_ID();
		$gallery = oksung_part_gallery_ids( $pid );
		$main_id = get_post_thumbnail_id( $pid ) ?: ( $gallery[0] ?? 0 );
		$specs   = oksung_part_specs( $pid );
		$cta     = get_post_meta( $pid, 'inquiry_label', true ) ?: oksung_t( '이 부품 문의' );
		$slug    = get_post_field( 'post_name', $pid );

		// Breadcrumb data
		$terms = get_the_terms( $pid, 'part_type' );
		$term  = $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'oksung-part' ); ?>>

			<!-- Breadcrumb -->
			<nav class="oksung-breadcrumb" aria-label="breadcrumb">
				<ol>
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( oksung_t( '홈' ) ); ?></a></li>
					<li><a href="<?php echo esc_url( oksung_page_url( 'products' ) ); ?>"><?php echo esc_html( oksung_t( '부품 카탈로그' ) ); ?></a></li>
					<?php if ( $term ) : ?>
						<li><a href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a></li>
					<?php endif; ?>
					<li aria-current="page"><?php the_title(); ?></li>
				</ol>
			</nav>

			<!-- Split Layout Container -->
			<div class="oksung-part-split">

				<!-- Left: Media Pane -->
				<div class="oksung-part-media-pane">
					<div class="oksung-part-main">
						<?php if ( $main_id ) : ?>
							<?php echo wp_get_attachment_image( $main_id, 'large' ); ?>
						<?php else : ?>
							<div class="oksung-no-image" role="img" aria-label="<?php echo esc_attr( oksung_t('이미지 없음') ); ?>"></div>
						<?php endif; ?>
					</div>

					<?php if ( $gallery ) : ?>
						<ul class="oksung-part-gallery">
							<?php foreach ( $gallery as $aid ) : ?>
								<li><?php echo wp_get_attachment_image( $aid, 'thumbnail' ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>

				<!-- Right: Info Pane (Sticky) -->
				<div class="oksung-part-info-pane">

					<!-- Kicker: Category & SKU -->
					<div class="oksung-part-kicker">
						<?php if ( $term ) : ?>
							<span class="oksung-part-badge"><?php echo esc_html( $term->name ); ?></span>
						<?php endif; ?>
						<span class="oksung-part-sku">SKU: <?php echo esc_html( $slug ); ?></span>
					</div>

					<!-- Product Title -->
					<h1 class="oksung-part-title"><?php the_title(); ?></h1>

					<!-- Specs Section (only if specs exist) -->
					<?php if ( $specs ) : ?>
						<section class="oksung-specs">
							<h2><?php echo esc_html( oksung_t('스펙') ); ?></h2>
							<table>
								<tbody>
									<?php foreach ( $specs as $r ) : ?>
										<tr>
											<th><?php echo esc_html( $r['key'] ); ?></th>
											<td><?php echo esc_html( $r['value'] ); ?></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</section>
					<?php endif; ?>

					<!-- Description (if content exists) -->
					<?php if ( trim( (string) get_the_content() ) !== '' ) : ?>
						<div class="oksung-part-desc"><?php the_content(); ?></div>
					<?php endif; ?>

					<!-- CTA Action -->
					<div class="oksung-part-action">
						<a class="oksung-inquiry-cta" href="<?php echo esc_url( add_query_arg( 'part', $slug, oksung_page_url( 'inquiry' ) ) ); ?>">
							<?php echo esc_html( $cta ); ?>
						</a>
					</div>

					<!-- B2B Trust Badges -->
					<div class="oksung-part-trust">
						<div class="oksung-trust-item">
							<strong>Custom OEM/ODM</strong>
							<span><?php echo esc_html( oksung_t( '옥성공업 자체 금형 제작 및 맞춤 규격 공급 가능' ) ); ?></span>
						</div>
						<div class="oksung-trust-item">
							<strong>GRS · bluesign®</strong>
							<span><?php echo esc_html( oksung_t( '글로벌 친환경 인증 보유' ) ); ?></span>
						</div>
					</div>

				</div><!-- /.oksung-part-info-pane -->

			</div><!-- /.oksung-part-split -->

		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
