#!/usr/bin/env bash
# issue #34 AC: /products CTA 중복 제거 + 모바일 카테고리 스와이프 시각 안내
set -u
cd "$(dirname "$0")/.."
FAIL=0
check() { if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi }

T=$(mktemp -d)
curl -s http://localhost:8091/products/ > "$T/products.html"
curl -s http://localhost:8091/         > "$T/home.html"

# 1. CTA 중복 — /products에 oksung-cta는 1개만
check "/products CTA 1개"             "[ $(grep -c 'oksung-cta' $T/products.html) -eq 1 ]"
check "page-products.php 중복 CTA 제거" "! grep -q 'oksung-cta' wp-content/themes/oksung-child/page-products.php"
check "front CTA 유지"                "grep -q 'oksung-cta' $T/home.html"

# 2. 모바일 카테고리 스와이프 안내 — 스크롤 가능 affordance
check "모바일 사이드바 가로 스크롤 유지"  "grep -q 'overflow-x: auto' wp-content/themes/oksung-child/style.css"
check "엣지 페이드/스냅 힌트"           "grep -qE 'mask-image.*gradient|scroll-snap' wp-content/themes/oksung-child/style.css"

rm -rf "$T"
exit $FAIL
