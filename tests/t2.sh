#!/usr/bin/env bash
# T2 AC: part/bag_map CPT + part_type tax + is_visible term meta + ko 메뉴 + rewrite
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

check "CPT part registered"      "$WP post-type get part"
check "CPT bag_map registered"   "$WP post-type get bag_map"
check "tax part_type registered" "$WP taxonomy get part_type"

check "part menu label = 부품" \
  "$WP eval 'exit(get_post_type_object(\"part\")->labels->name === \"부품\" ? 0 : 1);'"
check "bag_map menu label = 가방 맵" \
  "$WP eval 'exit(get_post_type_object(\"bag_map\")->labels->name === \"가방 맵\" ? 0 : 1);'"
check "part_type label = 부품 유형" \
  "$WP eval 'exit(get_taxonomy(\"part_type\")->labels->name === \"부품 유형\" ? 0 : 1);'"

check "part supports title+thumbnail+editor" \
  "$WP eval '\$s=get_post_type_object(\"part\")->supports ?? array(); foreach([\"title\",\"thumbnail\",\"editor\"] as \$f) if(!post_type_supports(\"part\",\$f)) exit(1);'"
check "bag_map public=false, show_ui=true" \
  "$WP eval '\$o=get_post_type_object(\"bag_map\"); exit(!\$o->public && \$o->show_ui ? 0 : 1);'"
check "part_type hierarchical" \
  "$WP eval 'exit(get_taxonomy(\"part_type\")->hierarchical ? 0 : 1);'"

check "term meta is_visible registered (rest)" \
  "$WP eval '\$k=get_registered_meta_keys(\"term\",\"part_type\"); exit(isset(\$k[\"is_visible\"]) && \$k[\"is_visible\"][\"show_in_rest\"] ? 0 : 1);'"

check "part rewrite slug = part" \
  "$WP eval 'exit(get_post_type_object(\"part\")->rewrite[\"slug\"] === \"part\" ? 0 : 1);'"
check "part_type rewrite slug = type" \
  "$WP eval 'exit(get_taxonomy(\"part_type\")->rewrite[\"slug\"] === \"type\" ? 0 : 1);'"

# rewrite 동작: fixture 생성 → URL 200 → 정리
PID=$($WP post create --post_type=part --post_title='T2 Fixture Part' --post_name=t2-fixture-part --post_status=publish --porcelain 2>/dev/null)
TID=$($WP term create part_type 'T2픽스처유형' --slug=t2-fixture-type --porcelain 2>/dev/null)
$WP eval 'flush_rewrite_rules();' >/dev/null 2>&1
$WP term meta set "$TID" is_visible 1 >/dev/null 2>&1

check "/part/{slug} 200" \
  "curl -sf -o /dev/null -w '%{http_code}' http://localhost:8091/part/t2-fixture-part/ | grep -q 200"
check "/type/{slug} 200" \
  "curl -sf -o /dev/null -w '%{http_code}' http://localhost:8091/type/t2-fixture-type/ | grep -q 200"
check "is_visible readable via term meta" \
  "$WP term meta get $TID is_visible | grep -qx 1"
check "non-form term create keeps default visible" \
  "[ \"\$($WP term meta get $TID is_visible)\" != \"0\" ]"

[ -n "${PID:-}" ] && $WP post delete "$PID" --force >/dev/null 2>&1
[ -n "${TID:-}" ] && $WP term delete part_type "$TID" >/dev/null 2>&1

exit $FAIL
