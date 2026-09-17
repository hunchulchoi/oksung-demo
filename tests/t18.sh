#!/usr/bin/env bash
# T18 AC: Relevanssi 인덱스(제목+specs+유형명), 검색 폼(홈/유형 archive),
# 결과 part-card, 공개 part만, 빈 결과·검색어 유지, 미설치 시 관리자 경고
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

check "relevanssi active"              "$WP plugin is-active relevanssi"

# 인덱스 설정
check "index 대상 = part만 (bag_map 제외)" \
  "$WP eval '\$t=get_option(\"relevanssi_index_post_types\"); exit(is_array(\$t) && in_array(\"part\",\$t) && !in_array(\"bag_map\",\$t) ? 0 : 1);'"
check "specs custom field 인덱스 설정" \
  "$WP eval 'exit(strpos(get_option(\"relevanssi_index_fields\"),\"specs\")!==false ? 0 : 1);'"
check "part_type taxonomy 인덱스" \
  "$WP eval '\$t=get_option(\"relevanssi_index_taxonomies_list\"); exit(is_array(\$t) && in_array(\"part_type\",\$t) ? 0 : 1);'"

# 인덱스 빌드 후 실제 검색
$WP eval 'if(function_exists("relevanssi_build_index")) relevanssi_build_index();' >/dev/null 2>&1

check "제목 검색 (샘플 — 타이틀 키워드)" \
  "curl -s 'http://localhost:8091/?s=샘플' | grep -q 'oksung-part-card'"

check "spec 값 검색 (specs serialized → 확장)" \
  "$WP eval 'foreach (get_posts([\"post_type\"=>\"part\",\"post_status\"=>\"publish\",\"posts_per_page\"=>-1,\"fields\"=>\"ids\"]) as \$p) { \$s=oksung_part_specs(\$p); if (\$s) { \$q=new WP_Query([\"s\"=>\"145mm\",\"post_type\"=>\"part\",\"relevanssi\"=>true]); exit(\$q->found_posts>0 ? 0 : 1); } } exit(1);'"

check "유형명 검색 (바스켓)" \
  "curl -s 'http://localhost:8091/?s=바스켓' | grep -q 'oksung-part-card'"

check "숨김 유형 part 결과 제외" \
  "curl -s 'http://localhost:8091/?s=내부부속' | python3 -c 'import sys,re; t=sys.stdin.read(); m=re.findall(r\"oksung-part-card\",t); exit(0 if len(m)==0 else 1)'"

HP=$(curl -s http://localhost:8091/)
check "홈에 검색 폼"                  "echo \"\$HP\" | grep -q 'oksung-search'"
check "폼에 label+submit"             "echo \"\$HP\" | grep -q 'oksung-search' && echo \"\$HP\" | grep -qE '<label[^>]*>[^<]*검색' && echo \"\$HP\" | grep -q 'type=\"submit\"'"

TA=$(curl -s "http://localhost:8091/type/basket/")
check "유형 archive에 검색 폼"         "echo \"\$TA\" | grep -q 'oksung-search'"

SR=$(curl -s "http://localhost:8091/?s=스트랩")
check "결과 카드에 썸네일·제목·링크"    "echo \"\$SR\" | grep -q 'oksung-card-img' && echo \"\$SR\" | grep -q 'oksung-card-title' && echo \"\$SR\" | grep -q 'part/sample-strap-1'"
check "검색어 유지 (input value)"      "echo \"\$SR\" | grep -q 'value=\"스트랩\"'"

EMPTY=$(curl -s "http://localhost:8091/?s=zzznoresultzzz")
check "빈 결과 메시지"                 "echo \"\$EMPTY\" | grep -q '검색 결과가 없습니다'"

check "Relevanssi 미설치 경고 훅 존재" \
  "grep -q 'admin_notices' wp-content/themes/oksung-child/inc/search.php && grep -q 'relevanssi' wp-content/themes/oksung-child/inc/search.php"

# 비활성 시 네이티브 폴백 금지
$WP plugin deactivate relevanssi >/dev/null 2>&1
check "Relevanssi 비활성 시 결과 0건 (폴백 없음)" \
  "! curl -s 'http://localhost:8091/?s=스트랩' | grep -q 'oksung-part-card'"
$WP plugin activate relevanssi >/dev/null 2>&1
for i in 1 2 3; do $WP plugin is-active relevanssi >/dev/null 2>&1 && break; sleep 1; done
check "재활성 후 검색 복구" \
  "curl -s 'http://localhost:8091/?s=스트랩' | grep -q 'oksung-part-card'"

exit $FAIL
