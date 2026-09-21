#!/usr/bin/env bash
# Plane P1 #29: Inquiry renders CF7, prefills ?part=, and blocks mail in demo mode.
set -u
cd "$(dirname "$0")/.."

BASE_URL="${BASE_URL:-http://localhost:8091}"
PART_SLUG="${PART_SLUG:-wh-01}"
FAIL=0

result() {
  if [ "$2" -eq 0 ]; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

INQUIRY=$(curl -fsSL "${BASE_URL}/inquiry/?part=${PART_SLUG}" 2>/dev/null || true)

[ -n "$INQUIRY" ]; result "문의 페이지가 응답함" "$?"
! printf '%s' "$INQUIRY" | grep -Fq '[contact-form-7'; result "CF7 shortcode 원문이 노출되지 않음" "$?"
printf '%s' "$INQUIRY" | grep -q 'wpcf7-form'; result "CF7 폼이 렌더링됨" "$?"
printf '%s' "$INQUIRY" | grep -Eq "name=['\"]part-name['\"][^>]*value=['\"]${PART_SLUG}['\"]|value=['\"]${PART_SLUG}['\"][^>]*name=['\"]part-name['\"]"; result "part query가 폼에 prefill됨" "$?"
printf '%s' "$INQUIRY" | grep -Eq 'id="oksung-inquiry-toast"[^>]*role="status"[^>]*aria-live="polite"'; result "접근 가능한 demo toast가 렌더링됨" "$?"

FRONT_JS_URL=$(printf '%s' "$INQUIRY" | sed -nE "s/.*<script[^>]+src=['\"]([^'\"]*\/assets\/front\.js[^'\"]*)['\"].*/\1/p" | head -n 1 | sed 's/&#038;/\&/g')
case "$FRONT_JS_URL" in
  http://*|https://*) ;;
  /*) FRONT_JS_URL="${BASE_URL}${FRONT_JS_URL}" ;;
esac
FRONT_JS=$(curl -fsSL "$FRONT_JS_URL" 2>/dev/null || true)
printf '%s' "$FRONT_JS" | grep -q 'event.preventDefault()'; result "문의 submit 기본 동작을 차단함" "$?"
printf '%s' "$FRONT_JS" | grep -q '현재 데모 버전으로 실제 문의 메일은 발송되지 않습니다.'; result "demo 미발송 안내 문구가 포함됨" "$?"

grep -q "OKSUNG_DEMO_MODE.*:-1" docker-compose.yml; result "배포 환경에서 demo mode가 기본 활성화됨" "$?"
grep -q "wpcf7_skip_mail" wp-content/themes/oksung-child/inc/mail.php; result "서버에서도 CF7 메일 발송을 차단함" "$?"

exit "$FAIL"
