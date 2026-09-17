<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<main id="primary" class="site-main">
	<header class="oksung-search-header">
		<h1><?php echo esc_html( oksung_t( '검색' ) ); ?>: <?php echo esc_html( get_search_query() ); ?></h1>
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
		<p class="oksung-search-empty"><?php echo esc_html( oksung_t( '검색 결과가 없습니다.' ) ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
