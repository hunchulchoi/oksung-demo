#!/usr/bin/env bash
# T36 AC: Relevanssi 없는 환경과 Polylang 언어 term 없는 part의 검색 폴백

set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0
FIXTURE_ID=""
RELEVANSSI_WAS_ACTIVE=0
RELEVANSSI_HIDDEN=0
SITE_HOST="${WP_URL:-https://oksung-new.devfor.link}"
SITE_HOST="${SITE_HOST#*://}"
SITE_HOST="${SITE_HOST%%/*}"
curl_site() { curl -s -H "Host: $SITE_HOST" -H 'X-Forwarded-Proto: https' "$@"; }

cleanup() {
  [ -n "$FIXTURE_ID" ] && $WP post delete "$FIXTURE_ID" --force >/dev/null 2>&1 || true
  if [ "$RELEVANSSI_HIDDEN" -eq 1 ]; then
    docker compose exec -T wordpress mv \
      /var/www/html/wp-content/plugins/relevanssi.t36-disabled \
      /var/www/html/wp-content/plugins/relevanssi >/dev/null 2>&1 || true
  fi
  [ "$RELEVANSSI_WAS_ACTIVE" -eq 1 ] && $WP plugin activate relevanssi >/dev/null 2>&1 || true
}
trap cleanup EXIT

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

if $WP plugin is-active relevanssi >/dev/null 2>&1; then
  RELEVANSSI_WAS_ACTIVE=1
  $WP plugin deactivate relevanssi >/dev/null 2>&1
fi

# 이미지 기본 포함 환경에서도 실제 "미설치" 폴백 경로를 검증한다.
if docker compose exec -T wordpress test -d /var/www/html/wp-content/plugins/relevanssi; then
  docker compose exec -T wordpress mv \
    /var/www/html/wp-content/plugins/relevanssi \
    /var/www/html/wp-content/plugins/relevanssi.t36-disabled
  RELEVANSSI_HIDDEN=1
fi

FIXTURE_ID=$($WP post create \
  --post_type=part \
  --post_status=publish \
  --post_title='t36fallbackneedle' \
  --post_name='t36-fallback-needle' \
  --porcelain 2>/dev/null)
$WP post term delete "$FIXTURE_ID" language --all >/dev/null 2>&1 || true

PAGE=$(curl_site 'http://localhost:8091/?s=t36fallbackneedle')
REST=$(curl_site 'http://localhost:8091/wp-json/oksung/v1/search-parts?q=t36fallbackneedle')

check "Relevanssi 비활성 시 네이티브 검색 결과" \
  "echo \"\$PAGE\" | grep -q 'part/t36-fallback-needle'"
check "언어 term 없는 part도 Polylang 검색에서 노출" \
  "echo \"\$PAGE\" | grep -q 'oksung-part-card'"
check "Relevanssi 비활성 시 REST 자동완성 폴백" \
  "echo \"\$REST\" | grep -q 't36-fallback-needle'"

exit "$FAIL"
