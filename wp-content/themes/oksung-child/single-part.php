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
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'oksung-part' ); ?>>
			<h1 class="oksung-part-title"><?php the_title(); ?></h1>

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

			<?php if ( trim( (string) get_the_content() ) !== '' ) : ?>
				<div class="oksung-part-desc"><?php the_content(); ?></div>
			<?php endif; ?>

			<p>
				<a class="oksung-inquiry-cta" href="<?php echo esc_url( home_url( '/inquiry/?part=' . get_post_field( 'post_name', $pid ) ) ); ?>">
					<?php echo esc_html( $cta ); ?>
				</a>
			</p>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
