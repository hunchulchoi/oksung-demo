#!/usr/bin/env bash
# T19 AC: front-page redesign — Pretendard, palette tokens, KO keep-all,
# CTA interaction, section motion (structure preserved)
set -u
cd "$(dirname "$0")/.."

FAIL=0
CSS=wp-content/themes/oksung-child/style.css
FN=wp-content/themes/oksung-child/functions.php
FP=wp-content/themes/oksung-child/front-page.php

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

check "Pretendard enqueue/import" \
  "grep -qE 'pretendard|Pretendard' $FN $CSS"
check "CSS 변수 팔레트 (--oksung-)" \
  "grep -q -- '--oksung-' $CSS"
check "한글 word-break keep-all" \
  "grep -q 'keep-all' $CSS"
check "CTA hover/active scale" \
  "grep -qE 'oksung-inquiry-cta[^}]*:hover|:hover[^{]*oksung-inquiry-cta' $CSS || grep -A20 'oksung-inquiry-cta' $CSS | grep -qE 'scale|translateY'"
check "interactive transition" \
  "grep -qE 'transition[^;]*0\.[2-4]|cubic-bezier' $CSS"
check "scroll reveal keyframes" \
  "grep -qE '@keyframes oksung-|oksung-reveal' $CSS"
check "hero 구조 유지 (.oksung-hero)" \
  "grep -q 'oksung-hero' $FP"
check "안내문·유형·CTA 섹션 유지" \
  "grep -q 'oksung-notice' $FP && grep -q 'oksung-types' $FP && grep -q 'oksung-cta' $FP"
check "터치 영역 44px 유지 (T9)" \
  "grep -qE 'min-width:\\s*44px' $CSS"
check "포커스 outline 유지 (T9)" \
  "grep -qE 'focus-visible|outline' $CSS"

exit $FAIL
