#!/usr/bin/env bash
# T28 AC: 제품 상세 페이지(/part/{slug}/) 테크니컬 카탈로그 리디자인 검증
set -u
cd "$(dirname "$0")/.."

FAIL=0
check() { if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi }

# 실데이터 대표 모델 검증: yamaha-buckle
PAGE=$(curl -s "http://localhost:8091/part/yamaha-buckle/")

check "200 OK 응답"                "echo \"\$PAGE\" | grep -qi 'yamaha-buckle'"
check "스플릿 레이아웃 컨테이너"    "echo \"\$PAGE\" | grep -q 'oksung-part-split'"
check "미디어 패널 존재"            "echo \"\$PAGE\" | grep -q 'oksung-part-media-pane'"
check "정보 패널 존재"              "echo \"\$PAGE\" | grep -q 'oksung-part-info-pane'"
check "브레드크럼/카테고리 링크"    "echo \"\$PAGE\" | grep -q 'oksung-breadcrumb'"
check "스펙 섹션 존재"              "echo \"\$PAGE\" | grep -q 'oksung-specs'"
check "문의 CTA 링크 정합성"        "echo \"\$PAGE\" | grep -q 'inquiry/?part=yamaha-buckle'"
check "B2B 신뢰도 보증 배지"        "echo \"\$PAGE\" | grep -q 'oksung-part-trust'"

exit $FAIL
