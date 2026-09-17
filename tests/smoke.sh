#!/usr/bin/env bash
# T1 AC: 로컬 홈 200, Woo 미설치, child theme 활성화, 퍼머링크 글이름, ko_KR
set -u
cd "$(dirname "$0")/.."
set -a; source .env; set +a

WP="docker compose exec -T wpcli wp --allow-root"
FAIL=0

check() { # desc, cmd
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

check "home returns 200" \
  "curl -sf -o /dev/null -w '%{http_code}' http://localhost:8091 | grep -q 200"

check "WooCommerce not installed" \
  "! $WP plugin list --field=name | grep -qx woocommerce"

check "child theme oksung-child active" \
  "$WP option get stylesheet | grep -qx oksung-child"

check "permalink structure is postname" \
  "$WP option get permalink_structure | grep -qx '/%postname%/'"

check "site language ko_KR" \
  "$WP option get WPLANG | grep -qx ko_KR"

check "PHP >= 8.1" \
  "$WP eval 'exit(version_compare(PHP_VERSION,\"8.1\",\">=\")?0:1);'"

exit $FAIL
