#!/usr/bin/env bash
# T37 AC: Relevanssi를 WordPress 이미지에 고정 포함하고 자동 활성화·인덱싱

set -u
cd "$(dirname "$0")/.."

FAIL=0
check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

check "Relevanssi 공식 버전과 SHA-256을 이미지에 고정" \
  "grep -q 'relevanssi.4.28.3.zip' docker/wordpress/Dockerfile && grep -q 'd4e8c443cbde3964f7912543d0f6e0de994f965c9082a4247b44838278464689' docker/wordpress/Dockerfile"
check "Relevanssi 플러그인을 런타임 볼륨에 동기화" \
  "grep -q '/opt/relevanssi' docker/wordpress/Dockerfile && grep -q '/opt/relevanssi /var/www/html/wp-content/plugins/relevanssi' docker/wordpress/entrypoint.sh"
check "비활성 Relevanssi를 재시도 가능하게 자동 활성화" \
  "grep -q \"activate_plugin( 'relevanssi/relevanssi.php' )\" wp-content/themes/oksung-child/inc/search.php && ! grep -q \"! get_option( 'oksung_relevanssi_activated' )\" wp-content/themes/oksung-child/inc/search.php"
check "최초 배포 시 Relevanssi 인덱스 자동 생성" \
  "grep -q \"relevanssi_build_index( false, false )\" wp-content/themes/oksung-child/inc/search.php"

exit "$FAIL"
