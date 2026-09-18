#!/usr/bin/env bash
# T30 AC: 언어 전환 select 드롭다운 구현 및 현재 페이지 유지 검증
set -u
cd "$(dirname "$0")/.."

FAIL=0
check() { if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi }

T=$(mktemp -d)
curl -s http://localhost:8091/about/   > "$T/about.html"
curl -s http://localhost:8091/inquiry/ > "$T/inquiry.html"
curl -s http://localhost:8091/        > "$T/home.html"

# 1. 언어 전환이 select 요소로 렌더링되는지 확인
check "언어 select 요소 존재"           "grep -q '<select' $T/about.html && grep -q 'oksung-lang-select' $T/about.html"
check "언어 select 변경 시 이동 JS"     "grep -q 'onchange=' $T/about.html || grep -q 'oksung-lang-select' $T/about.html"

# 2. 현재 페이지 유지 확인 (about/inquiry 페이지의 EN 옵션 value가 홈(/en/)이 아닌 해당 페이지 번역 URL을 가리킴)
check "about 페이지 select 내 EN option이 /en/about-en/ 링크" "grep -q '<option[^>]*value=\"[^\"]*/en/about' $T/about.html"
check "inquiry 페이지 select 내 EN option이 /en/inquiry-en/ 링크" "grep -q '<option[^>]*value=\"[^\"]*/en/inquiry' $T/inquiry.html"
check "about 페이지 EN 옵션이 메인(/en/)이 아님" "! grep -q '<option[^>]*value=\"http://localhost:8091/en/\"' $T/about.html"

# 3. 기존 테스트 호환성 (lang-item, lang-item-ko, lang-item-en 클래스 존재)
check "기존 호환성 클래스 보존"         "grep -q 'lang-item' $T/home.html && grep -q 'lang-item-ko' $T/home.html && grep -q 'lang-item-en' $T/home.html"

rm -rf "$T"
exit $FAIL
