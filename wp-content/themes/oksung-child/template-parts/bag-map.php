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
?>
<div class="oksung-bag-map">
	<?php echo wp_get_attachment_image( $map['bag_image'], 'full' ); ?>
	<?php foreach ( $map['hotspots'] as $h ) : ?>
		<?php if ( ! oksung_part_is_public_visible( $h['part_id'] ) ) continue; ?>
		<a class="oksung-hotspot"
		   href="<?php echo esc_url( get_permalink( $h['part_id'] ) ); ?>"
		   aria-label="<?php echo esc_attr( $h['label'] !== '' ? $h['label'] : get_the_title( $h['part_id'] ) ); ?>"
		   style="left:<?php echo esc_attr( $h['x'] ); ?>%;top:<?php echo esc_attr( $h['y'] ); ?>%;width:<?php echo esc_attr( $h['w'] ); ?>%;height:<?php echo esc_attr( $h['h'] ); ?>%;">
			<span class="oksung-hotspot-dot"></span>
		</a>
	<?php endforeach; ?>
</div>
