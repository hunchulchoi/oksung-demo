#!/usr/bin/env bash
# T22 AC: 헤더 검색창 + 자동완성 (부품명·유형·썸네일·매치 하이라이트)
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

HD=$(curl_site http://localhost:8091/)
check "헤더에 검색 폼 (nav 안)" \
  "echo \"\$HD\" | python3 -c 'import sys,re;t=sys.stdin.read();m=re.search(r\"id=\\\"site-navigation\\\".*?</nav>\",t,re.S);exit(0 if m and \"oksung-search\" in m.group(0) else 1)'"

check "자동완성 JS enqueued" \
  "echo \"\$HD\" | grep -q 'search.js'"

check "자동완성 REST 라우트 존재" \
  "$WP eval '\$r=rest_get_server()->get_routes(); exit(isset(\$r[\"/oksung/v1/search-parts\"])?0:1);'"

check "REST 결과: 제목+유형+썸네일+링크" \
  "curl_site 'http://localhost:8091/wp-json/oksung/v1/search-parts?q=PAD' | python3 -c 'import sys,json;d=json.load(sys.stdin);exit(0 if d and all(k in d[0] for k in (\"title\",\"type\",\"thumb\",\"url\")) and \"pad\" in d[0][\"url\"] else 1)'"

check "REST 숨김 유형 part 제외" \
  "curl_site 'http://localhost:8091/wp-json/oksung/v1/search-parts?q=내부부속' | python3 -c 'import sys,json;d=json.load(sys.stdin);exit(0 if d==[] else 1)'"

DP=$($WP post create --post_type=part --post_title='t22draftsecret' --post_name=t22-draft --post_status=draft --porcelain 2>/dev/null)
check "REST draft 제외" \
  "curl_site 'http://localhost:8091/wp-json/oksung/v1/search-parts?q=t22draftsecret' | python3 -c 'import sys,json;d=json.load(sys.stdin);exit(0 if d==[] else 1)'"
[ -n "${DP:-}" ] && $WP post delete "$DP" --force >/dev/null 2>&1

check "JS에 하이라이트 mark + 키보드 탐색" \
  "grep -q '<mark>' wp-content/themes/oksung-child/assets/search.js && grep -qE 'ArrowDown|ArrowUp' wp-content/themes/oksung-child/assets/search.js"

check "JS에 listbox a11y" \
  "grep -q 'listbox\|aria-expanded' wp-content/themes/oksung-child/assets/search.js"

check "자동완성 CSS" \
  "grep -q 'oksung-search-suggest' wp-content/themes/oksung-child/style.css"

exit $FAIL
