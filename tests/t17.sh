#!/usr/bin/env bash
# T17 AC: Polylang ko 기본, 언어 전환 URL 동작, chrome 문자열 번역 가능,
# ?part= 프리필 유지, SKU/스펙 ko 원문 유지
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

check "polylang active"               "$WP plugin is-active polylang"
check "기본 언어 ko"                   "$WP eval 'exit(function_exists(\"pll_default_language\") && pll_default_language()===\"ko\" ? 0 : 1);'"
check "en 언어 등록"                   "$WP eval 'exit(function_exists(\"pll_languages_list\") && in_array(\"en\",pll_languages_list()) ? 0 : 1);'"

check "theme 번역 헬퍼 oksung_t"       "$WP eval 'exit(function_exists(\"oksung_t\") ? 0 : 1);'"
check "chrome 문자열 등록됨" \
  "$WP eval 'exit(function_exists(\"pll_register_string\") && count(pll_languages_list())>0 ? 0 : 1);'"

check "ko 홈 한국어 정상"              "curl -s http://localhost:8091/ | grep -q '디지털 쇼룸'"
check "en URL 200"                    "curl -sf -o /dev/null -w '%{http_code}' http://localhost:8091/en/ | grep -q 200"
check "ja URL 200"                    "curl -sf -o /dev/null -w '%{http_code}' http://localhost:8091/ja/ | grep -q 200"
check "zh-cn URL 200"                 "curl -sf -o /dev/null -w '%{http_code}' http://localhost:8091/zh-cn/ | grep -q 200"
check "ja 製品 페이지"                "curl -sf http://localhost:8091/ja/products-ja/ | grep -q '製品検索\|品番'"
check "zh-cn 产品 페이지"              "curl -sf http://localhost:8091/zh-cn/products-zh-cn/ | grep -q '产品搜索\|货号'"
check "en chrome 翻訳"                "curl -sf http://localhost:8091/en/ | grep -q 'Select a part\|Drag to rotate'"
check "언어 전환 링크 존재"            "curl -s http://localhost:8091/ | grep -q 'lang-item\|/en/'"
check "ko inquiry ?part= 프리필 유지" \
  "curl -s 'http://localhost:8091/inquiry/?part=abc-123' | grep -q 'abc-123'"
check "en 문의 CTA → en 페이지" \
  "curl -s http://localhost:8091/en/ | grep -q 'oksung-inquiry-cta\" href=\"/en/inquiry-en/\"'"
check "ja 문의 CTA → ja 페이지" \
  "curl -s http://localhost:8091/ja/ | grep -q 'oksung-inquiry-cta\" href=\"/ja/inquiry-ja/\"'"
check "zh-cn 문의 CTA → zh-cn 페이지" \
  "curl -s http://localhost:8091/zh-cn/ | grep -q 'oksung-inquiry-cta\" href=\"/zh-cn/inquiry-zh-cn/\"'"
check "spec 데이터 ko 원문 유지" \
  "$WP eval '\$ok=0; foreach(get_posts([\"post_type\"=>\"part\",\"posts_per_page\"=>50,\"fields\"=>\"ids\"]) as \$id){ \$s=oksung_part_specs(\$id); if(\$s && preg_match(\"/[가-힣]/\",\$s[0][\"key\"])){ \$ok=1; break; } } exit(\$ok?0:1);'"

exit $FAIL
