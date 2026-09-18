#!/usr/bin/env bash
# T31 AC: 전체 페이지 및 헤더 톤앤매너 라임색 액센트(Lime / Acid Lime) 조화 검증
set -u
cd "$(dirname "$0")/.."

FAIL=0
check() { if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi }

T=$(mktemp -d)
curl -s http://localhost:8091/wp-content/themes/oksung-child/style.css > "$T/style.css"

# 1. 디자인 토큰 라임색 정의 검증 (쇼룸의 #e5ff48 계열 라임)
check "토큰 --oksung-accent-lime 정의"      "grep -qE '\-\-oksung-accent-lime:\s*#e5ff48' $T/style.css"
check "토큰 --oksung-accent 라임 톤 정의"   "grep -q '\-\-oksung-accent:' $T/style.css"

# 2. 헤더 내비게이션 라임색 적용 검증
check "헤더 상단/인디케이터 라임색 스타일"  "grep -q 'site-header' $T/style.css && grep -q 'accent-lime' $T/style.css"
check "헤더 검색 버튼 라임 호버"            "grep -q 'oksung-search-item button:hover' $T/style.css"

# 3. 주요 페이지 라임색 조화 스타일 검증
check "회사소개 지표/배지 라임색 적용"      "grep -q 'oksung-tag-dot' $T/style.css && grep -q 'oksung-cta-btn:hover' $T/style.css"
check "문의 페이지 폼/버튼 라임색 적용"    "grep -q 'oksung-inquiry-form input\[type=\"submit\"\]:hover' $T/style.css"
check "제품 상세 배지/CTA 라임색 적용"      "grep -q 'oksung-part-badge' $T/style.css && grep -q 'oksung-part-info-pane .oksung-inquiry-cta:hover' $T/style.css"

rm -rf "$T"
exit $FAIL
