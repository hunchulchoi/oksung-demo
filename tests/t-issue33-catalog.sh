#!/usr/bin/env bash
# issue #33 AC: 396개 제품 목록 접근성 + 더보기 버튼
set -u
cd "$(dirname "$0")/.."
FAIL=0
check() { if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi }

T=$(mktemp -d)
curl -s http://localhost:8091/products/ > "$T/products.html"
JS=wp-content/themes/oksung-child/assets/showroom.js
TPL=wp-content/themes/oksung-child/template-parts/catalog.php

# 1. 더 보기 버튼 — 키보드/AT로 추가 로드 가능해야 함
check "더 보기 버튼 마크업"            "grep -q 'id=\"loadMore\"' $TPL"
check "버튼 클릭 → renderBatch"       "grep -q 'loadMore' $JS && grep -qE 'loadMore.*(click|onclick).*renderBatch|renderBatch\(\)' $JS"
check "전부 렌더 후 버튼 숨김 로직"     "grep -q 'loadMore' $JS && grep -q 'hidden' $JS"

# 2. 그리드 list 시맨틱
check "grid role=list"                "grep -q 'id=\"grid\"[^>]*role=\"list\"\|role=\"list\"[^>]*id=\"grid\"' $TPL"
check "카드 role=listitem 래퍼"        "grep -q 'role=\"listitem\"' $JS"

# 3. 결과 개수 라이브 영역
check "resultCount aria-live"         "grep -qE 'id=\"resultCount\"[^>]*aria-live' $TPL || grep -qE 'aria-live[^>]*id=\"resultCount\"' $TPL"

# 4. 드로어 포커스 트랩 (aria-modal 다이얼로그 → Tab 순환)
check "드로어 Tab 트랩"               "grep -qF \"key === 'Tab'\" $JS && grep -q 'focusables' $JS"

# 5. '더 보기' 번역맵
check "더 보기 i18n 맵"               "grep -q '더 보기' wp-content/themes/oksung-child/inc/i18n-map.php"

# 6. 렌더 회귀 — 페이지에 JSON 페이로드·그리드 존재
check "페이지 정상 (showroom-data)"   "grep -q 'oksung-showroom-data' $T/products.html"

rm -rf "$T"
exit $FAIL
