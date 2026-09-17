#!/usr/bin/env bash
# T20 AC: oksung brand logo assets + favicon in <head> + header logo
set -u
cd "$(dirname "$0")/.."

FAIL=0
BRAND=wp-content/themes/oksung-child/assets/brand
FN=wp-content/themes/oksung-child/functions.php

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

check "logo 파일 존재"                 "test -s $BRAND/oksung-logo.jpg -o -s $BRAND/oksung-logo.png"
check "favicon.ico 존재"               "test -s $BRAND/favicon.ico"
check "apple-touch-icon 존재"          "test -s $BRAND/apple-touch-icon.png"
check "functions에 favicon/site_icon 훅" \
  "grep -qE 'favicon|site_icon|rel=.icon' $FN"
check "functions에 logo 출력/커스텀로고" \
  "grep -qE 'oksung-logo|custom_logo|site-logo|oksung_brand' $FN"

HOME=$(curl -s "http://localhost:8091/" 2>/dev/null || true)
check "HTML head에 favicon link" \
  "echo \"\$HOME\" | grep -qiE 'rel=[\"'\'']?(shortcut )?icon|apple-touch-icon'"
check "favicon이 테마 brand 경로" \
  "echo \"\$HOME\" | grep -q 'assets/brand/favicon\\|assets/brand/apple-touch'"
check "페이지에 옥성 로고 마크업" \
  "echo \"\$HOME\" | grep -qE 'oksung-logo|custom-logo|site-logo|oksung-brand-logo'"

exit $FAIL
