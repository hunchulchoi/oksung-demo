#!/usr/bin/env bash
# T29 AC: 회사소개(/about) 페이지 스크롤 타이틀 모션 효과 검증
set -u
cd "$(dirname "$0")/.."

FAIL=0
check() { if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi }

T=$(mktemp -d)
curl -s http://localhost:8091/about/ > "$T/about.html"
curl -s http://localhost:8091/wp-content/themes/oksung-child/style.css > "$T/style.css"

# 1. 페이지 정상 렌더링 확인
check "/about/ 200 응답"                "grep -q 'OKSUNG' $T/about.html"
check "회사소개 섹션 헤더 존재"          "grep -q 'oksung-section-title' $T/about.html"

# 2. 스크롤 애니메이션 CSS 규칙 검증 (현대적 Scroll-driven 애니메이션 & 키프레임)
check "스크롤 타이틀 키프레임 정의"      "grep -q 'oksung-title-reveal' $T/style.css"
check "view() 타임라인 규칙 적용"       "grep -q 'animation-timeline: view(' $T/style.css"
check "animation-range 엔트리 설정"     "grep -q 'animation-range: entry' $T/style.css"
check "prefers-reduced-motion 대응"     "grep -q 'prefers-reduced-motion' $T/style.css"

# 3. 타이틀 스크롤 인터랙션 스크립트 또는 클래스 연결 확인
check "스크롤 타이틀 효과 클래스/셀렉터"  "grep -q 'oksung-scroll-title' $T/about.html || grep -q 'oksung-scroll-title' $T/style.css"

rm -rf "$T"
exit $FAIL
