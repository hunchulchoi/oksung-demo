#!/usr/bin/env bash
# T8 AC: 공개 메뉴 ≤4 (쇼룸/제품/소개/문의), 푸터 고지, 모바일 메뉴 토글 존재
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

MID=$($WP menu list --format=ids 2>/dev/null | head -1)
check "메뉴 존재"                     "[ -n '${MID:-}' ]"

COUNT=$($WP menu item list "$MID" --format=count 2>/dev/null)
check "메뉴 항목 ≤4"                   "[ '${COUNT:-9}' -le 4 ]"

check "primary location 할당" \
  "$WP eval '\$l=get_nav_menu_locations(); exit(!empty(\$l[\"primary\"]) ? 0 : 1);'"

HOME=$(curl -s "http://localhost:8091/")
check "네비에 /inquiry/ 링크"         "echo \"\$HOME\" | grep -q 'href=\"http://localhost:8091/inquiry/\"\|href=\"/inquiry/\"'"
check "네비에 /about/ 링크"           "echo \"\$HOME\" | grep -q 'href=\"http://localhost:8091/about/\"\|href=\"/about/\"'"
check "네비에 홈(쇼룸) 링크"          "echo \"\$HOME\" | grep -q 'href=\"http://localhost:8091/\"'"
check "모바일 메뉴 토글 존재"         "echo \"\$HOME\" | grep -q 'menu-toggle'"
check "푸터 쇼룸·문의 고지"           "echo \"\$HOME\" | grep -q 'oksung-footer-notice'"

exit $FAIL
