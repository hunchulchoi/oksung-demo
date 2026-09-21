#!/usr/bin/env bash
# T33 AC (issue #28, #30): 네비 메뉴와 쇼룸 페이로드 링크가 same-origin(상대경로)으로 나간다.
# 배포 도메인에서 localhost 절대 URL이 새어나오지 않아야 한다.
set -u
cd "$(dirname "$0")/.."
WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0
check() { if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi }

# 페이로드 재빌드 (상대경로 반영)
$WP eval 'oksung_flush_showroom_payload();' >/dev/null 2>&1

T=$(mktemp -d)
curl -s http://localhost:8091/          > "$T/home.html"
curl -s http://localhost:8091/products/ > "$T/products.html"
curl -s http://localhost:8091/en/       > "$T/en.html"

# 1. 네비 메뉴 — 커스텀 링크는 상대경로 렌더 (post_type 항목은 요청별 동적 생성이라 제외)
check "네비 상대경로 링크 렌더"          "python3 -c 'import re; s=open(\"$T/home.html\").read(); m=re.search(r\"<nav[^>]*id=\\\"site-navigation\\\".*?</nav>\", s, re.S); assert m, \"nav missing\"; hrefs=re.findall(r\"href=\\\"([^\\\"]*)\\\"\", m.group(0)); assert \"/\" in hrefs and \"/products/\" in hrefs, hrefs'"
check "en 네비 상대경로 링크"            "python3 -c 'import re; s=open(\"$T/en.html\").read(); m=re.search(r\"<nav[^>]*id=\\\"site-navigation\\\".*?</nav>\", s, re.S); assert m, \"nav missing\"; hrefs=re.findall(r\"href=\\\"([^\\\"]*)\\\"\", m.group(0)); assert \"/en/\" in hrefs, hrefs'"

# 2. 메뉴 DB — 커스텀 링크가 상대경로로 저장
check "DB 메뉴 URL 전부 상대경로"        "$WP eval 'foreach(get_posts([\"post_type\"=>\"nav_menu_item\",\"posts_per_page\"=>-1]) as \$i){ \$u=get_post_meta(\$i->ID,\"_menu_item_url\",true); if(\$u && preg_match(\"#^https?://#\",\$u)){ echo \"ABS:\$u\n\"; } }' 2>/dev/null | grep -c ABS | grep -q '^0$'"

# 3. 페이로드 JSON — 절대 URL 없음
check "페이로드 localhost 없음(home)"     "grep -o 'id=\"oksung-showroom-data\".*</script>' $T/home.html | grep -q 'localhost'; test \$? -ne 0"
check "제품 url 상대경로"                "grep -qE '\\\\\"url\\\\\":\\\\\"/part/' $T/products.html || grep -q '\"/part/' $T/products.html"
check "핫스팟 data-url 상대경로"          "grep -qE 'data-url=\"/part/' $T/home.html"
check "productsUrl 상대경로"             "grep -q '\"/products/\"' $T/home.html"

# 4. 배포 마이그레이션 훅 — 버전당 1회 메뉴 정리 + 페이로드 플러시
check "배포 마이그레이션 훅"           "grep -q 'oksung_deploy_ver' wp-content/themes/oksung-child/functions.php"

# 5. setup 스크립트도 상대경로 생성
check "setup 스크립트 wp_make_link_relative" "grep -q 'wp_make_link_relative' scripts/setup-i18n-langs.php"

# 6. 언어 선택기 same-origin — 스위처 URL path-only + URL 필터 + pll transient 플러시
check "스위치 옵션 상대경로(home)"       "python3 -c 'import re; s=open(\"$T/home.html\").read(); vals=re.findall(r\"<option value=\\\"([^\\\"]*)\\\"\", s); assert all(v.startswith(\"/\") for v in vals if v), vals'"
check "home_url 호스트 필터"            "grep -q 'add_filter( .home_url.' wp-content/themes/oksung-child/functions.php"
check "plugins_url 필터(플래그)"        "grep -q 'plugins_url' wp-content/themes/oksung-child/functions.php"
check "pll 언어 transient 플러시"       "grep -q 'pll_languages_list' wp-content/themes/oksung-child/functions.php"
check "home/siteurl 옵션 자동 교정"     "grep -q 'update_option( \$opt' wp-content/themes/oksung-child/functions.php"

rm -rf "$T"
exit $FAIL
