<?php
/** Run with wp eval-file after copying the theme alongside this test into a temporary folder.
 * Reads the existing public catalogue. Does not mutate the database or its cache.
 */
$theme = __DIR__ . '/theme';
$fields = file_get_contents( $theme . '/inc/fields.php' );
preg_match( '/function oksung_bag_map_slots\(\) \{.*?\n\}/s', $fields, $slots );
eval( str_replace( 'oksung_bag_map_slots', 'ux_test_slots', $slots[0] ) );
$payload_source = file_get_contents( $theme . '/inc/showroom-payload.php' );
function ux_no_cache( $key ) { return false; }
function ux_no_cache_write( ...$args ) {}
$payload_source = str_replace(
	[ '<?php', 'oksung_showroom_payload_vars', 'oksung_showroom_slot_copy', 'oksung_bag_map_slots', 'get_transient(', 'set_transient(' ],
	[ '', 'ux_test_payload', 'ux_test_slot_copy', 'ux_test_slots', 'ux_no_cache(', 'ux_no_cache_write(' ],
	$payload_source
);
eval( $payload_source );
$payload = ux_test_payload();
if ( ! $payload['products'] || ! $payload['active_hotspots'] ) { throw new Exception( 'Expected seeded public catalogue and hotspots' ); }
foreach ( $payload['active_hotspots'] as $h ) {
	if ( $h['category_name'] !== $h['title'] ) { throw new Exception( 'Marker must show real category name' ); }
	$matches = array_filter( $payload['products'], fn( $p ) => $p['categorySlug'] === $h['category_slug'] );
	if ( count( $matches ) !== $h['count'] ) { throw new Exception( 'Wrong category count' ); }
	$key = substr( $h['slot'], 8 );
	if ( $h['position'] !== ux_test_slots()[$key]['position'] ) { throw new Exception( 'Stale slot geometry' ); }
}
$initial = $payload['initial_hotspot'];
$selected = array_values( array_filter( $payload['active_hotspots'], fn( $h ) => $h['slot'] === $initial['slot'] ) )[0];
if ( $initial !== $selected ) { throw new Exception( 'Initial hotspot has stale counts' ); }
if ( getenv( 'SHOWROOM_RENDER' ) ) {
	$GLOBALS['ux_payload'] = $payload;
	function ux_header() {
		echo '<!doctype html><html lang="ko"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>쇼룸 UX 미리보기</title><link rel="stylesheet" href="/theme/style.css"><body><header style="padding:18px 32px;border-bottom:1px solid #ddd">OKSUNG · 쇼룸 UX 미리보기</header>';
	}
	function ux_footer() {
		echo '<script type="module" src="/theme/assets/vendor/model-viewer.min.js"></script><script src="/theme/assets/showroom-panel.js"></script><script src="/theme/assets/showroom.js"></script></body></html>';
	}
	function ux_template( $slug, $name ) {
		$file = __DIR__ . '/theme/' . $slug . '-' . $name . '.php';
		$code = preg_replace( '/^<\?php/', '', file_get_contents( $file ) );
		$code = str_replace( 'oksung_showroom_slot_copy', 'ux_test_slot_copy', $code );
		eval( $code );
	}
	function ux_asset_url() { return '/theme'; }
	function ux_current_payload() { return $GLOBALS['ux_payload']; }
	// Strip only the initial opening tag; preserve subsequent PHP blocks in mixed templates.
	$front = file_get_contents( $theme . '/front-page.php' );
	$front = preg_replace( '/^<\?php/', '', $front );
	$front = str_replace( [ 'get_header()', 'get_footer()', 'oksung_showroom_payload_vars()', 'get_template_part(', 'get_stylesheet_directory_uri()' ], [ 'ux_header()', 'ux_footer()', 'ux_current_payload()', 'ux_template(', 'ux_asset_url()' ], $front );
	eval( $front );
} else {
	echo 'PASS: public catalogue, category names/counts, shared geometry, initial selection (' . count( $payload['products'] ) . " products)\n";
}
