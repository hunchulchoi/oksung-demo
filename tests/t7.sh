#!/usr/bin/env bash
# T7 AC: About/Inquiry 공개 접근, CF7 폼(name/email/message/part-name),
# ?part= 프리필, 테스트 메일(mailpit) 수신
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

check "CF7 active"                    "$WP plugin is-active contact-form-7"
check "/about/ 200"                   "curl -sf -o /dev/null -w '%{http_code}' http://localhost:8091/about/ | grep -q 200"
check "/inquiry/ 200"                 "curl -sf -o /dev/null -w '%{http_code}' http://localhost:8091/inquiry/ | grep -q 200"

FORM_ID=$($WP eval 'foreach(get_posts(["post_type"=>"wpcf7_contact_form","posts_per_page"=>1,"fields"=>"ids"]) as $i){echo $i;break;}' 2>/dev/null)
check "CF7 폼 존재"                    "[ -n '${FORM_ID:-}' ]"

INQ=$(curl -s "http://localhost:8091/inquiry/?part=t7-sample-slug")
check "?part= 프리필"                  "echo \"\$INQ\" | grep -q 't7-sample-slug'"
check "폼에 name/email/message 필드"    "echo \"\$INQ\" | grep -q 'your-name' && echo \"\$INQ\" | grep -q 'your-email' && echo \"\$INQ\" | grep -q 'your-message'"
check "폼에 part-name 필드"            "echo \"\$INQ\" | grep -q 'part-name'"

check "mail 설정 recipient 존재" \
  "$WP eval '\$f=get_posts([\"post_type\"=>\"wpcf7_contact_form\",\"posts_per_page\"=>1,\"fields\"=>\"ids\"]); \$m=get_post_meta(\$f[0],\"_mail\",true); exit(!empty(\$m[\"recipient\"]) ? 0 : 1);'"

# 실제 제출 → mailpit 수신
if [ -n "${FORM_ID:-}" ]; then
  docker compose exec -T -u root wpcli wp --allow-root eval '
    $_POST=[]; ' >/dev/null 2>&1
  RESP=$(curl -s -X POST "http://localhost:8091/wp-json/contact-form-7/v1/contact-forms/$FORM_ID/feedback" \
    -F "your-name=테스터" -F "your-email=tester@example.com" -F "your-message=테스트 문의 본문" -F "part-name=t7-sample-slug" \
    -F "_wpcf7_unit_tag=wpcf7-1" 2>/dev/null)
  check "CF7 제출 mail_sent"          "echo '$RESP' | grep -q 'mail_sent'"
  sleep 2
  MAIL=$(curl -s "http://localhost:8025/api/v1/message/latest" 2>/dev/null)
  check "mailpit 수신"                 "echo '$MAIL' | grep -q '부품 문의\|옥성'"
  check "메일 본문에 part slug"        "echo '$MAIL' | grep -q 't7-sample-slug'"
fi

exit $FAIL
