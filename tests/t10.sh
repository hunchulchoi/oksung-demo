#!/usr/bin/env bash
# T10 AC: 유형 N개, 샘플 part ≥20, bag_map 핫스팟 2-4, 숨김 유형 샘플
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

check "seed 스크립트 존재"            "[ -f scripts/seed.php ]"

PARTS=$($WP eval 'echo wp_count_posts("part")->publish;' 2>/dev/null)
check "publish part ≥20"              "[ '${PARTS:-0}' -ge 20 ]"

TYPES=$($WP term list part_type --format=count 2>/dev/null)
check "유형 ≥6"                       "[ '${TYPES:-0}' -ge 6 ]"

check "숨김 유형 1개 이상" \
  "$WP eval 'exit(count(oksung_hidden_part_type_ids())>=1 ? 0 : 1);'"

check "part에 유형 연결" \
  "$WP eval '\$p=get_posts([\"post_type\"=>\"part\",\"posts_per_page\"=>5,\"fields\"=>\"ids\"]); foreach(\$p as \$i) if(!wp_get_post_terms(\$i,\"part_type\")) exit(1);'"

check "part에 specs" \
  "$WP eval '\$p=get_posts([\"post_type\"=>\"part\",\"posts_per_page\"=>5,\"fields\"=>\"ids\"]); foreach(\$p as \$i) if(!oksung_part_specs(\$i)) exit(1);'"

check "part에 대표 이미지" \
  "$WP eval '\$p=get_posts([\"post_type\"=>\"part\",\"posts_per_page\"=>5,\"fields\"=>\"ids\"]); foreach(\$p as \$i) if(!get_post_thumbnail_id(\$i)) exit(1);'"

HS=$($WP eval '$m=oksung_default_bag_map(); $d=oksung_bag_map($m); echo count($d["hotspots"]);' 2>/dev/null)
check "bag_map 핫스팟 2-4개"          "[ '${HS:-0}' -ge 2 ] && [ '${HS:-99}' -le 4 ]"

HOME=$(curl -s "http://localhost:8091/")
check "홈에 핫스팟 렌더"              "echo \"\$HOME\" | grep -q 'oksung-hotspot'"
check "홈에 유형 미리보기"            "echo \"\$HOME\" | grep -q 'oksung-type-list' && echo \"\$HOME\" | grep -q 'type/'"
check "숨김 유형 홈 비노출"           "! echo \"\$HOME\" | grep -q '내부부속'"

exit $FAIL
