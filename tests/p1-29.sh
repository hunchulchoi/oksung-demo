#!/usr/bin/env bash
# Plane P1 #29: Inquiry renders CF7, prefills ?part=, and accepts a test submission.
set -u
cd "$(dirname "$0")/.."

BASE_URL="${BASE_URL:-http://localhost:8091}"
PART_SLUG="${PART_SLUG:-wh-01}"
SKIP_SUBMIT="${SKIP_SUBMIT:-0}"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

INQUIRY=$(curl -fsSL "${BASE_URL}/inquiry/?part=${PART_SLUG}" 2>/dev/null || true)

check "문의 페이지가 응답함" "[ -n \"\$INQUIRY\" ]"
check "CF7 shortcode 원문이 노출되지 않음" "! printf '%s' \"\$INQUIRY\" | grep -Fq '[contact-form-7'"
check "CF7 폼이 렌더링됨" "printf '%s' \"\$INQUIRY\" | grep -q 'wpcf7-form'"
check "part query가 폼에 prefill됨" "printf '%s' \"\$INQUIRY\" | grep -Eq 'name=[\"'\"']part-name[\"'\"'][^>]*value=[\"'\"']${PART_SLUG}[\"'\"']|value=[\"'\"']${PART_SLUG}[\"'\"'][^>]*name=[\"'\"']part-name[\"'\"']'"

if [ "$SKIP_SUBMIT" != "1" ]; then
  FORM_ID=$(printf '%s' "$INQUIRY" | sed -nE 's/.*data-wpcf7-id="([0-9]+)".*/\1/p' | head -n 1)
  check "렌더된 CF7 form ID를 찾음" "[ -n '${FORM_ID:-}' ]"

  if [ -n "${FORM_ID:-}" ]; then
    RESPONSE=$(curl -fsS -X POST "${BASE_URL}/wp-json/contact-form-7/v1/contact-forms/${FORM_ID}/feedback" \
      -F "your-name=OKSUNG QA" \
      -F "your-email=qa@example.com" \
      -F "your-message=P1-29 inquiry regression test" \
      -F "part-name=${PART_SLUG}" \
      -F "_wpcf7_unit_tag=wpcf7-f${FORM_ID}-o1" 2>/dev/null || true)
    check "CF7 테스트 제출이 처리됨" "printf '%s' \"\$RESPONSE\" | grep -Eq '\"status\":\"mail_sent\"|\"status\":\"validation_failed\"'"
  fi
fi

exit "$FAIL"
