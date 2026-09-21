#!/usr/bin/env bash
# T32 regression: 배포 브랜치 통합 시 헤더 언어 선택기와 쇼룸 로딩 UI 보존
set -u
cd "$(dirname "$0")/.."

FAIL=0
check() {
	if eval "$2" >/dev/null 2>&1; then
		echo "PASS: $1"
	else
		echo "FAIL: $1"
		FAIL=1
	fi
}

THEME="wp-content/themes/oksung-child"

check "헤더 언어 select 렌더러 보존" \
	"grep -q 'class=\\\"oksung-lang-select\\\"' \"$THEME/inc/i18n.php\""
check "언어 select 스타일 보존" \
	"grep -q '^\\.oksung-lang-select {' \"$THEME/style.css\""
check "쇼룸 로딩 상태 마크업 존재" \
	"grep -q 'id=\\\"showroomLoading\\\"' \"$THEME/front-page.php\""
check "쇼룸 로딩 스피너 스타일 존재" \
	"grep -q '^\\.oksung-showroom \\.showroom-spinner {' \"$THEME/style.css\""
check "3D 로드 완료 시 로딩 UI 숨김" \
	"grep -q \"modelViewer.addEventListener('load'\" \"$THEME/assets/showroom.js\" && grep -q \"loading.style.display = 'none'\" \"$THEME/assets/showroom.js\""
check "3D 모델 preload 보존" \
	"grep -q 'type=\\\"model/gltf-binary\\\"' \"$THEME/functions.php\""

exit "$FAIL"
