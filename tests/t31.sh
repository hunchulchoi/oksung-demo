#!/usr/bin/env bash
# T31 AC: Portainer 배포 경로 고정, 신규 운영 도메인 및 운영 기본값 검증

set -u
cd "$(dirname "$0")/.."

FAIL=0
check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

COMPOSE=$(docker compose config 2>/dev/null || true)

check "구 도메인 oksung-demo 라우팅 제거" \
  "! grep -q 'oksung-demo.devfor.link' docker-compose.yml docs/T25-traefik-sablier-portainer.md"
check "WordPress 운영 환경 기본값" \
  "grep -q 'WP_ENVIRONMENT_TYPE:-production' docker-compose.yml"
check "프록시 원본 Host를 WordPress 사이트 URL에 사용" \
  "grep -q 'HTTP_X_FORWARDED_HOST' docker-compose.yml"
check "기존 볼륨 wp-config를 환경 변경 시 재생성" \
  "grep -q 'oksung-wp-config.env.sha256' docker/wordpress/entrypoint.sh && grep -q 'WORDPRESS_CONFIG_EXTRA' docker/wordpress/entrypoint.sh && grep -q 'rm -f.*wp-config.php' docker/wordpress/entrypoint.sh"
check "동일 환경 재시작은 wp-config와 인증 salt 유지" \
  "grep -q 'stored_fingerprint.*config_fingerprint' docker/wordpress/entrypoint.sh"
check "WP-CLI에서도 WP_URL 상수 설정을 동일하게 로드" \
  "awk '/^  wpcli:/{service=1} service && /WP_URL:/{url=1} service && /WORDPRESS_CONFIG_EXTRA:/{extra=1} END{exit !(url && extra)}' docker-compose.yml"
check "S3 공개 URL HTTPS 기본값" \
  "grep -q 'S3_PUBLIC_URL:-https://s3.devfor.link' docker-compose.yml"
check "WordPress 상대경로 테마 bind mount 제거" \
  "! grep -q './wp-content/themes/oksung-child' docker-compose.yml"
check "WP-CLI 상대경로 스크립트 bind mount 제거" \
  "! grep -q './scripts:/scripts' docker-compose.yml"
check "WordPress 커스텀 이미지 정의" \
  "grep -q 'dockerfile: docker/wordpress/Dockerfile' docker-compose.yml && grep -q 'FROM wordpress:6.8-php8.4-apache' docker/wordpress/Dockerfile"
check "GeneratePress 부모 테마 이미지 포함" \
  "grep -q 'generatepress.3.6.1.zip' docker/wordpress/Dockerfile && grep -q '5c3b4ab2e7c37a665fec001a049edf9977b073cb77f1bfd25c0fc7373b7deec7' docker/wordpress/Dockerfile && grep -q '/opt/generatepress' docker/wordpress/entrypoint.sh"
check "WP-CLI 커스텀 이미지 정의" \
  "grep -q 'dockerfile: docker/wpcli/Dockerfile' docker-compose.yml && grep -q 'FROM wordpress:cli-php8.4' docker/wpcli/Dockerfile"
check "Portainer가 로컬 빌드 이미지를 pull하지 않음" \
  "! grep -q 'image: oksung-demo-' docker-compose.yml"
check "운영 Compose에 Mailpit 서비스가 없음" \
  "! grep -q '^  mailpit:' docker-compose.yml"
check "운영 Compose에 Mailpit 포트가 없음" \
  "! grep -q 'MAILPIT_PORT' docker-compose.yml"
check "compose 설정 렌더링" \
  "test -n \"\$COMPOSE\""

exit "$FAIL"
