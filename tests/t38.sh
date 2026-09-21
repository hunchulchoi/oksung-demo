#!/usr/bin/env bash
# BAGSHOW-38 AC: 상단·푸터에 데모 페이지 안내 배너 — 4개 언어 번역

set -u
cd "$(dirname "$0")/.."

FAIL=0
check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

check "ko 상단 배너 렌더+텍스트" \
  "curl -s http://localhost:8091/ | grep -q 'oksung-demo-banner\" role=\"note\">쇼룸 데모'"
check "en 상단 배너 번역" \
  "curl -s http://localhost:8091/en/ | grep -q 'oksung-demo-banner\" role=\"note\">Demo showroom'"
check "ja 상단 배너 번역" \
  "curl -s http://localhost:8091/ja/ | grep -q 'oksung-demo-banner\" role=\"note\">デモショールーム'"
check "zh-cn 상단 배너 번역" \
  "curl -s http://localhost:8091/zh-cn/ | grep -q 'oksung-demo-banner\" role=\"note\">演示展厅'"
check "푸터 데모 안내 유지" \
  "curl -s http://localhost:8091/ | grep -q 'oksung-footer-notice'"
check "배너 스타일 존재" \
  "grep -q 'oksung-demo-banner' wp-content/themes/oksung-child/style.css"
check "배너 번역맵 3개 언어" \
  "grep -c '쇼룸 데모 사이트' wp-content/themes/oksung-child/inc/i18n-map.php | grep -qE '^[3-9]'"

exit "$FAIL"
