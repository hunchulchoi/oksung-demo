<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form role="search" method="get" class="oksung-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="oksung-s"><?php echo esc_html( oksung_t( '검색' ) ); ?></label>
	<input type="search" id="oksung-s" name="s"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		placeholder="<?php echo esc_attr( oksung_t( '검색어를 입력하세요' ) ); ?>">
	<button type="submit"><?php echo esc_html( oksung_t( '검색' ) ); ?></button>
</form>
