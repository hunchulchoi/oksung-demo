#!/usr/bin/env bash
# T31 AC: 전체 페이지 및 헤더 톤앤매너 민트색 액센트 조화(Color Harmonization) 검증
set -u
cd "$(dirname "$0")/.."

FAIL=0
check() { if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi }

CSS=$(curl -s http://localhost:8091/wp-content/themes/oksung-child/style.css)

# 1. 디자인 토큰 민트색 전환 검증
check "토큰 --oksung-accent 민트색 정의"    "echo \"$CSS\" | grep -qE '--oksung-accent:\s*(#10b981|#059669|#34d399|#00d592|#00c781)'"
check "토큰 --oksung-accent-mint 정의"      "echo \"$CSS\" | grep -q '--oksung-accent-mint'"

# 2. 헤더 내비게이션 민트색 적용 검증
check "헤더 활성 메뉴/호버 민트색 스타일"    "echo \"$CSS\" | grep -q 'main-navigation.*accent-mint' || echo \"$CSS\" | grep -q 'main-navigation.*10b981'"
check "헤더 언어/검색 포커스 민트 링"       "echo \"$CSS\" | grep -q 'oksung-lang-select:focus.*accent' || echo \"$CSS\" | grep -q 'oksung-search.*accent'"

# 3. 주요 페이지 민트색 조화 스타일 검증
check "회사소개 수치/배지 민트색 적용"      "echo \"$CSS\" | grep -q 'oksung-metric-val.*accent' || echo \"$CSS\" | grep -q 'oksung-metric-val.*mint'"
check "문의 페이지 폼/포인트 민트색 적용"    "echo \"$CSS\" | grep -q 'oksung-inquiry-page.*accent' || echo \"$CSS\" | grep -q 'oksung-inquiry.*mint'"
check "제품 상세 배지 민트색 적용"          "echo \"$CSS\" | grep -q 'oksung-part-badge.*accent' || echo \"$CSS\" | grep -q 'oksung-part-badge.*mint'"

exit $FAIL
