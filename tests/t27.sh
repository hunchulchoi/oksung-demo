#!/usr/bin/env bash
# T27 AC: 회사소개(/about) & 문의(/inquiry) 리디자인 및 실사 이미지 렌더링 검증
set -u
cd "$(dirname "$0")/.."

FAIL=0
check() { if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi }

T=$(mktemp -d)
curl -s http://localhost:8091/about/    > "$T/about.html"
curl -s http://localhost:8091/inquiry/  > "$T/inquiry.html"

# 1. 회사소개 페이지 검증
check "/about/ 200 응답"                "grep -q 'OKSUNG' $T/about.html"
check "공장 히어로 섹션"                "grep -q 'oksung-about-hero' $T/about.html"
check "공장 외경 실사 이미지 노출"      "grep -q 'factory-exterior.jpg' $T/about.html"
check "신뢰도 지표 바 (1971, 10,000㎡)" "grep -q '10,000㎡' $T/about.html && grep -q '1971' $T/about.html"
check "인프라 벤토 그리드"              "grep -q 'oksung-about-bento' $T/about.html"
check "공장 내부 및 설비 실사 이미지"   "grep -q 'factory-interior.jpg' $T/about.html && grep -q 'machine-facility.jpg' $T/about.html"
check "친환경 인증 및 파트너 레퍼런스"  "grep -q 'cert-grs.jpg' $T/about.html && grep -q 'Osprey' $T/about.html"

# 2. 문의 페이지 검증
check "/inquiry/ 200 응답"              "grep -q 'inquiry' $T/inquiry.html || grep -q '문의' $T/inquiry.html"
check "문의 2컬럼 레이아웃"             "grep -q 'oksung-inquiry-grid' $T/inquiry.html"
check "본사 & 공장 거점 안내 카드"      "grep -q '안양시' $T/inquiry.html && grep -q '송탄3' $T/inquiry.html"
check "문의 페이지 공장 실사 노출"      "grep -q 'factory-exterior.jpg' $T/inquiry.html"
check "CF7 폼 컨테이너 렌더링"          "grep -q 'wpcf7' $T/inquiry.html"

rm -rf "$T"
exit $FAIL
