<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
$term = get_queried_object();
?>
<main id="primary" class="site-main">
	<header class="oksung-tax-header">
		<h1><?php echo esc_html( $term->name ); ?></h1>
		<?php if ( $term->description ) : ?>
			<p class="oksung-tax-desc"><?php echo esc_html( $term->description ); ?></p>
		<?php endif; ?>
		<?php get_search_form(); ?>
	</header>

	<?php if ( have_posts() ) : ?>
		<div class="oksung-card-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/part', 'card' );
			endwhile;
			?>
		</div>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php echo esc_html( oksung_t('등록된 부품이 없습니다.') ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
