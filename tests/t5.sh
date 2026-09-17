#!/usr/bin/env bash
# T5 AC: taxonomy-part_type — 카드 그리드, is_visible=false → 404, 카드→상세 링크
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

TIDV=$($WP term create part_type 't5표시유형' --slug=t5-vis --porcelain 2>/dev/null)
TIDH=$($WP term create part_type 't5숨김유형' --slug=t5-hid --porcelain 2>/dev/null)
$WP term meta set "$TIDH" is_visible 0 >/dev/null 2>&1

PV=$($WP eval "
\$p=wp_insert_post(['post_type'=>'part','post_status'=>'publish','post_title'=>'t5-vis-part','post_name'=>'t5-vis-part']);
wp_set_object_terms(\$p,[$TIDV],'part_type');
echo \$p;" 2>/dev/null)
PH=$($WP eval "
\$p=wp_insert_post(['post_type'=>'part','post_status'=>'publish','post_title'=>'t5-hid-part','post_name'=>'t5-hid-part']);
wp_set_object_terms(\$p,[$TIDH],'part_type');
echo \$p;" 2>/dev/null)

$WP eval 'flush_rewrite_rules();' >/dev/null 2>&1

CODE_V=$(curl -s -o /tmp/t5v.html -w '%{http_code}' "http://localhost:8091/type/t5-vis/")
CODE_H=$(curl -s -o /tmp/t5h.html -w '%{http_code}' "http://localhost:8091/type/t5-hid/")

check "표시 유형 archive 200"        "[ '$CODE_V' = '200' ]"
check "유형명 출력"                  "grep -q 't5표시유형' /tmp/t5v.html"
check "카드 그리드 + 부품 카드"       "grep -q 'oksung-part-card' /tmp/t5v.html && grep -q 't5-vis-part' /tmp/t5v.html"
check "카드 → /part/{slug} 링크"     "grep -q 'part/t5-vis-part' /tmp/t5v.html"
check "숨김 유형 archive 404"        "[ '$CODE_H' = '404' ]"
check "숨김 유형 페이지 비노출"       "! grep -q 'oksung-part-card' /tmp/t5h.html"
check "숨김 유형 part 단독 페이지 접근 가능" \
  "curl -s -o /dev/null -w '%{http_code}' http://localhost:8091/part/t5-hid-part/ | grep -q 200"

for id in $PV $PH; do [ -n "${id:-}" ] && $WP post delete "$id" --force >/dev/null 2>&1; done
for id in $TIDV $TIDH; do [ -n "${id:-}" ] && $WP term delete part_type "$id" >/dev/null 2>&1; done

exit $FAIL
