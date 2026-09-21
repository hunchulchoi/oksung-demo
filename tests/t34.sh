#!/usr/bin/env bash
# T34 AC (issue #32): 3D 핫스팟이 bag_map 데이터(part_id·라벨·슬롯)로 연결되고
# 상세 페이지 링크를 노출한다. 슬롯 없는 행은 2D 폴백 전용.
set -u
cd "$(dirname "$0")/.."
WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0
check() { if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi }

# ── fixture: 기본 bag_map 행에 슬롯 부여 (멱등) ──────────────────
$WP eval '
$m = oksung_default_bag_map();
$d = oksung_bag_map( $m );
$slot_for = [ "핸들" => "handle", "지퍼" => "zipper", "버클" => "buckle", "스트랩" => "strap" ];
foreach ( $d["hotspots"] as $i => $h ) {
	$d["hotspots"][$i]["slot"] = $slot_for[ $h["label"] ] ?? "";
}
update_post_meta( $m, "hotspots", $d["hotspots"] );
' >/dev/null 2>&1

# 캐시 무효화 후 리빌드
$WP eval 'oksung_flush_showroom_payload();' >/dev/null 2>&1

T=$(mktemp -d)
curl -s http://localhost:8091/ > "$T/home.html"

# 1. bag_map 슬롯 → 3D 마커 렌더
check "슬롯 스키마 허용"            "$WP eval 'echo json_encode(oksung_sanitize_hotspots([[\"label\"=>\"x\",\"part_id\"=>541,\"slot\"=>\"handle\",\"x\"=>1,\"y\"=>1,\"w\"=>1,\"h\"=>1]]));' 2>/dev/null | grep -q 'handle'"
check "3D 마커 존재 (part-dot)"     "grep -q 'class=\"part-dot' $T/home.html"
check "마커 data-url = part permalink" "grep -q 'class=\"part-dot' $T/home.html && grep -qE 'data-url=\"[^\"]*/part/' $T/home.html"
check "슬롯 지오메트리 주입"        "grep -qE 'data-position=\"[^\"]*m' $T/home.html"
check "관리자 라벨이 마커/목록에 반영" "grep -q '핸들' $T/home.html"

# 2. 상세 연결 — 선택 패널에 상세 링크
check "상세 링크 요소"              "grep -q 'id=\"hotspotDetail\"' $T/home.html"
check "상세 링크 = part permalink"  "grep -qE 'id=\"hotspotDetail\"[^>]*href=\"[^\"]*/part/' $T/home.html"

# 3. 2D 폴백은 part permalink 직결 유지
check "폴백 핫스팟 앵커"            "grep -q 'oksung-hotspot' $T/home.html && grep -qE 'href=\"[^\"]*/part/' $T/home.html"

# 4. bag_map 저장 시 페이로드 무효화 훅
check "save_post_bag_map 플러시 훅"  "grep -q 'save_post_bag_map' wp-content/themes/oksung-child/functions.php"
check "관리자 슬롯 select 컬럼"      "grep -q 'hs_slot' wp-content/themes/oksung-child/inc/fields.php"
check "중복 3D 슬롯 방지"            "grep -q 'used_slots' wp-content/themes/oksung-child/inc/showroom-payload.php"

rm -rf "$T"
exit $FAIL
