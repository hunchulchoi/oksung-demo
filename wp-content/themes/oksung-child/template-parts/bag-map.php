<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$map_id = oksung_default_bag_map();
if ( ! $map_id ) {
	return;
}

$map = oksung_bag_map( $map_id );
if ( ! $map['bag_image'] ) {
	return;
}

$visible = array_values( array_filter(
	$map['hotspots'],
	fn( $h ) => oksung_part_is_public_visible( $h['part_id'] )
) );
?>
<div class="oksung-bag-map">
	<?php
	echo wp_get_attachment_image( $map['bag_image'], 'full', false, [
		'class' => 'oksung-bag-img',
		'alt'   => get_the_title( $map_id ) . ' ' . oksung_t( '부품 위치도' ),
	] );
	?>
	<?php foreach ( $visible as $h ) : ?>
		<a class="oksung-hotspot"
		   href="<?php echo esc_url( get_permalink( $h['part_id'] ) ); ?>"
		   aria-label="<?php echo esc_attr( $h['label'] !== '' ? $h['label'] : get_the_title( $h['part_id'] ) ); ?>"
		   style="left:<?php echo esc_attr( $h['x'] ); ?>%;top:<?php echo esc_attr( $h['y'] ); ?>%;width:<?php echo esc_attr( $h['w'] ); ?>%;height:<?php echo esc_attr( $h['h'] ); ?>%;">
			<span class="oksung-hotspot-dot"></span>
			<span class="oksung-hotspot-label" aria-hidden="true"><?php echo esc_html( $h['label'] !== '' ? $h['label'] : get_the_title( $h['part_id'] ) ); ?></span>
		</a>
	<?php endforeach; ?>
</div>

<?php if ( $visible ) : ?>
	<nav class="oksung-hotspot-list" aria-label="<?php echo esc_attr( oksung_t('가방 부품 바로가기') ); ?>">
		<ul>
			<?php foreach ( $visible as $h ) : ?>
				<li>
					<a href="<?php echo esc_url( get_permalink( $h['part_id'] ) ); ?>">
						<?php echo esc_html( $h['label'] !== '' ? $h['label'] : get_the_title( $h['part_id'] ) ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
<?php endif; ?>
