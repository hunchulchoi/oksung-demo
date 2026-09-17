<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pid = get_the_ID();
$img = get_post_thumbnail_id( $pid ) ?: ( oksung_part_gallery_ids( $pid )[0] ?? 0 );
?>
<a class="oksung-part-card" href="<?php the_permalink(); ?>">
	<span class="oksung-card-img">
		<?php if ( $img ) : ?>
			<?php echo wp_get_attachment_image( $img, 'medium' ); ?>
		<?php else : ?>
			<span class="oksung-no-image" role="img" aria-label="<?php echo esc_attr( oksung_t('이미지 없음') ); ?>"></span>
		<?php endif; ?>
	</span>
	<span class="oksung-card-title"><?php the_title(); ?></span>
</a>
