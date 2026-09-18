#!/usr/bin/env bash
# T26 AC: 헤더 언어 선택(국기) + 제품/회사소개 페이지 실조사 데이터
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0
check() { if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi }

T=$(mktemp -d)
curl -s http://localhost:8091/         > "$T/home.html"
curl -s http://localhost:8091/about/    > "$T/about.html"
curl -s http://localhost:8091/products/ > "$T/products.html"

# 언어 전환 (헤더, 국기 포함)
check "헤더 언어 전환 마크업"        "grep -q 'lang-item' $T/home.html"
check "언어 국기 이미지"            "grep -qiE 'flag.*\.(png|svg|jpg)' $T/home.html"
check "ko/en 두 언어 링크"          "grep -q 'lang-item-ko' $T/home.html && grep -q 'lang-item-en' $T/home.html"

# 제품 = /products 분리 페이지 (네비 '제품' → /products/)
check "메뉴 제품→/products 링크"    "grep -q 'href=\"[^\"]*/products/' $T/home.html"
check "front 카탈로그 미포함"        "! grep -q 'id=\"catalog\"' $T/home.html"
check "카탈로그 섹션"               "grep -q 'id=\"catalog\"' $T/products.html"
check "실유형 노출 (지퍼 풀/zp)"     "grep -q 'zp' $T/products.html"
check "유형 카운트 표시"            "grep -qE 'count[^0-9]*[0-9]+' $T/products.html"
check "카드 lazy-loading"           "grep -q 'loading=\\\\\"lazy' $T/products.html || grep -q 'loading=\"lazy\"' wp-content/themes/oksung-child/assets/showroom.js"
check "배치 렌더 IntersectionObserver" "grep -q 'IntersectionObserver' wp-content/themes/oksung-child/assets/showroom.js"

# 회사 소개 (조사 데이터)
check "법인명 옥성공업"             "grep -q '옥성공업' $T/about.html"
check "창립 연도 1971"             "grep -q '1971' $T/about.html"
check "베트남 거점"                "grep -q '베트남\|빈증\|OKSUNG VINA\|옥성비나' $T/about.html"
check "인증 bluesign/GRS"          "grep -qi 'bluesign' $T/about.html && grep -q 'GRS' $T/about.html"
check "거래처 레퍼런스"            "grep -q 'Osprey\|IKEA\|Under Armour' $T/about.html"
check "연혁 타임라인"              "grep -q '2002\|2003' $T/about.html"

rm -rf "$T"
exit $FAIL
