#!/usr/bin/env bash
# T26 AC: 헤더 언어 선택(국기) + 제품/회사소개 페이지 실조사 데이터
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0
check() { if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi }

T=$(mktemp -d)
curl -s http://localhost:8091/         > "$T/home.html"
curl -s http://localhost:8091/products/ > "$T/prod.html"
curl -s http://localhost:8091/about/    > "$T/about.html"

# 언어 전환 (헤더, 국기 포함)
check "헤더 언어 전환 마크업"        "grep -q 'lang-item' $T/home.html"
check "언어 국기 이미지"            "grep -qiE 'flag.*\.(png|svg|jpg)' $T/home.html"
check "ko/en 두 언어 링크"          "grep -q 'lang-item-ko' $T/home.html && grep -q 'lang-item-en' $T/home.html"

# 제품 페이지 (실데이터)
check "/products 200"              "curl -sf -o /dev/null http://localhost:8091/products/"
check "실유형 노출 (지퍼 풀/zp)"     "grep -q '지퍼 풀\|Zipper Pull' $T/prod.html"
check "유형→archive 링크"           "grep -q 'type/zp' $T/prod.html"
check "유형 카운트 표시"            "grep -qE '[0-9]+\s*(종|개)' $T/prod.html"
check "내부 구조재 그룹"            "grep -q '내부 구조재\|프레임 시트' $T/prod.html"

# 회사 소개 (조사 데이터)
check "법인명 옥성공업"             "grep -q '옥성공업' $T/about.html"
check "창립 연도 1971"             "grep -q '1971' $T/about.html"
check "베트남 거점"                "grep -q '베트남\|빈증\|OKSUNG VINA\|옥성비나' $T/about.html"
check "인증 bluesign/GRS"          "grep -qi 'bluesign' $T/about.html && grep -q 'GRS' $T/about.html"
check "거래처 레퍼런스"            "grep -q 'Osprey\|IKEA\|Under Armour' $T/about.html"
check "연혁 타임라인"              "grep -q '2002\|2003' $T/about.html"

rm -rf "$T"
exit $FAIL
