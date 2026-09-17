<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$forms = get_posts( [
	'post_type'      => 'wpcf7_contact_form',
	'post_status'    => 'publish',
	'posts_per_page' => 1,
	'orderby'        => 'ID',
	'order'          => 'ASC',
	'fields'         => 'ids',
] );
?>
<main id="primary" class="site-main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'oksung-page' ); ?>>
			<h1><?php the_title(); ?></h1>
			<div class="oksung-page-content"><?php the_content(); ?></div>

			<?php if ( $forms ) : ?>
				<div class="oksung-inquiry-form">
					<?php echo do_shortcode( '[contact-form-7 id="' . $forms[0] . '"]' ); ?>
				</div>
			<?php else : ?>
				<p><?php echo esc_html( oksung_t('문의 폼 준비 중입니다.') ); ?></p>
			<?php endif; ?>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
