#!/usr/bin/env bash
# T18 AC: Relevanssi 인덱스(제목+specs+유형명), 검색 폼(홈/유형 archive),
# 결과 part-card, 공개 part만, 빈 결과·검색어 유지, 미설치 시 관리자 경고
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0
SITE_HOST="${WP_URL:-https://oksung-new.devfor.link}"
SITE_HOST="${SITE_HOST#*://}"
SITE_HOST="${SITE_HOST%%/*}"
curl_site() { curl -s -H "Host: $SITE_HOST" -H 'X-Forwarded-Proto: https' "$@"; }

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

RELEVANSSI_ACTIVE=0
if $WP plugin is-active relevanssi >/dev/null 2>&1; then
  RELEVANSSI_ACTIVE=1
fi

# 인덱스 설정
if [ "$RELEVANSSI_ACTIVE" -eq 1 ]; then
  check "index 대상 = part만 (bag_map 제외)" \
    "$WP eval '\$t=get_option(\"relevanssi_index_post_types\"); exit(is_array(\$t) && in_array(\"part\",\$t) && !in_array(\"bag_map\",\$t) ? 0 : 1);'"
  check "specs custom field 인덱스 설정" \
    "$WP eval 'exit(strpos(get_option(\"relevanssi_index_fields\"),\"specs\")!==false ? 0 : 1);'"
  check "part_type taxonomy 인덱스" \
    "$WP eval '\$t=get_option(\"relevanssi_index_taxonomies_list\"); exit(is_array(\$t) && in_array(\"part_type\",\$t) ? 0 : 1);'"

  # 인덱스 빌드 후 실제 검색
  $WP eval 'if(function_exists("relevanssi_build_index")) relevanssi_build_index();' >/dev/null 2>&1
else
  echo "SKIP: Relevanssi 인덱스 설정/사양·유형명 검색 (플러그인 미설치)"
fi

check "제목 검색 (타이틀 키워드 PAD)" \
  "curl_site 'http://localhost:8091/?s=PAD&post_type=part' | grep -q 'oksung-part-card'"

if [ "$RELEVANSSI_ACTIVE" -eq 1 ]; then
  check "spec 값 검색 (specs serialized → 확장)" \
    "$WP eval '\$q=new WP_Query([\"s\"=>\"TPU\",\"post_type\"=>\"part\",\"relevanssi\"=>true]); exit(\$q->found_posts>0 ? 0 : 1);'"

  check "유형명 검색 (지퍼 풀)" \
    "curl_site 'http://localhost:8091/?s=지퍼%20풀&post_type=part' | grep -q 'oksung-part-card'"
fi

# 숨김 유형 fixture: 실데이터 part에 숨김 term 임시 부여 → 검색 제외 확인
HT=$($WP eval '$t=get_term_by("slug","t18-hid-type","part_type"); if(!$t){$r=wp_insert_term("t18hid","part_type",["slug"=>"t18-hid-type"]); $t=is_array($r)?get_term($r["term_id"]):null;} $tid=$t?$t->term_id:0; if($tid)update_term_meta($tid,"is_visible","0"); $pad=get_page_by_path("pad-01",OBJECT,"part"); $sid=get_term_by("slug","shoulder-pad-1","part_type")->term_id; wp_set_post_terms($pad->ID,$tid?[$tid,$sid]:[$sid],"part_type"); echo $tid;' 2>/dev/null)
HIDDEN_OK=1
for i in 1 2 3 4 5; do
  curl_site 'http://localhost:8091/?s=PAD&post_type=part' | grep -q 'part/pad-01' || { HIDDEN_OK=0; break; }
  sleep 1
done
check "숨김 유형 part 결과 제외"       "[ $HIDDEN_OK -eq 0 ]"

HP=$(curl_site http://localhost:8091/)
check "홈에 검색 폼"                  "echo \"\$HP\" | grep -q 'oksung-search'"
check "폼에 label+submit"             "echo \"\$HP\" | grep -q 'oksung-search' && echo \"\$HP\" | grep -qE '<label[^>]*>[^<]*검색' && echo \"\$HP\" | grep -q 'type=\"submit\"'"

TA=$(curl_site "http://localhost:8091/type/zp/")
check "유형 archive에 검색 폼"         "echo \"\$TA\" | grep -q 'oksung-search'"

# fixture 해제 후 카드 검증
$WP eval '$pad=get_page_by_path("pad-01",OBJECT,"part"); wp_set_post_terms($pad->ID,[get_term_by("slug","shoulder-pad-1","part_type")->term_id],"part_type"); $t=get_term_by("slug","t18-hid-type","part_type"); if($t)wp_delete_term($t->term_id,"part_type"); $z=get_term_by("slug","0","part_type"); if($z)wp_delete_term($z->term_id,"part_type");' >/dev/null 2>&1
for i in 1 2 3 4 5; do
  SR=$(curl_site "http://localhost:8091/?s=PAD&post_type=part")
  echo "$SR" | grep -q 'part/pad-01' && break
  sleep 1
done
check "결과 카드에 썸네일·제목·링크"    "echo \"\$SR\" | grep -q 'oksung-card-img' && echo \"\$SR\" | grep -q 'oksung-card-title' && echo \"\$SR\" | grep -q 'part/pad-01'"
check "검색어 유지 (input value)"      "echo \"\$SR\" | grep -q 'value=\"PAD\"'"

EMPTY=$(curl_site "http://localhost:8091/?s=zzznoresultzzz")
check "빈 결과 메시지"                 "echo \"\$EMPTY\" | grep -q '검색 결과가 없습니다'"

check "Relevanssi 미설치 경고 훅 존재" \
  "grep -q 'admin_notices' wp-content/themes/oksung-child/inc/search.php && grep -q 'relevanssi' wp-content/themes/oksung-child/inc/search.php"

# 비활성 시 네이티브 폴백
if [ "$RELEVANSSI_ACTIVE" -eq 1 ]; then
  $WP plugin deactivate relevanssi >/dev/null 2>&1
  check "Relevanssi 비활성 시 제목 검색 폴백" \
    "curl_site 'http://localhost:8091/?s=PAD&post_type=part' | grep -q 'oksung-part-card'"
  $WP plugin activate relevanssi >/dev/null 2>&1
  for i in 1 2 3; do $WP plugin is-active relevanssi >/dev/null 2>&1 && break; sleep 1; done
  check "재활성 후 검색 복구" \
    "curl_site 'http://localhost:8091/?s=PAD&post_type=part' | grep -q 'oksung-part-card'"
else
  check "Relevanssi 미설치 시 제목 검색 폴백" \
    "curl_site 'http://localhost:8091/?s=PAD&post_type=part' | grep -q 'oksung-part-card'"
fi

exit $FAIL
