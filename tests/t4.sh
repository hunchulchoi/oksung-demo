#!/usr/bin/env bash
# T4 AC: single-part — 대표>gallery[0]>placeholder, specs 비면 숨김, CTA /inquiry?part=slug
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

python3 -c "
import struct,zlib
def png():
    sig=b'\x89PNG\r\n\x1a\n'
    def chunk(t,d): return struct.pack('>I',len(d))+t+d+struct.pack('>I',zlib.crc32(t+d))
    ihdr=chunk(b'IHDR',struct.pack('>IIBBBBB',2,2,8,2,0,0,0))
    raw=b'\x00'+b'\xff\x00\x00'*2+b'\x00'+b'\xff\x00\x00'*2
    return sig+ihdr+chunk(b'IDAT',zlib.compress(raw))+chunk(b'IEND',b'')
open('/tmp/t4.png','wb').write(png())
"
docker compose cp /tmp/t4.png wpcli:/tmp/t4.png 2>/dev/null
A1=$($WP media import /tmp/t4.png --porcelain 2>/dev/null)
A2=$($WP media import /tmp/t4.png --porcelain 2>/dev/null)
U1=$($WP eval "echo wp_get_attachment_url($A1);" 2>/dev/null)
U2=$($WP eval "echo wp_get_attachment_url($A2);" 2>/dev/null)

# A: thumbnail + gallery + specs + 커스텀 CTA
PA=$($WP eval "
wp_set_current_user(1);
\$p=wp_insert_post(['post_type'=>'part','post_status'=>'publish','post_title'=>'t4-part-a','post_name'=>'t4-part-a']);
set_post_thumbnail(\$p,$A1);
update_post_meta(\$p,'gallery',[$A1,$A2]);
update_post_meta(\$p,'specs',[['key'=>'재질','value'=>'ABS']]);
update_post_meta(\$p,'inquiry_label','커스텀 문의 CTA');
echo \$p;" 2>/dev/null)

# B: thumbnail 없음 + gallery[0] 메인, specs 없음
PB=$($WP eval "
wp_set_current_user(1);
\$p=wp_insert_post(['post_type'=>'part','post_status'=>'publish','post_title'=>'t4-part-b','post_name'=>'t4-part-b']);
update_post_meta(\$p,'gallery',[$A1]);
echo \$p;" 2>/dev/null)

# C: 이미지 없음 → placeholder, 기본 CTA
PC=$($WP post create --post_type=part --post_title='t4-part-c' --post_name=t4-part-c --post_status=publish --porcelain 2>/dev/null)

HA=$(curl -s "http://localhost:8091/part/t4-part-a/")
HB=$(curl -s "http://localhost:8091/part/t4-part-b/")
HC=$(curl -s "http://localhost:8091/part/t4-part-c/")

check "A: 제목 출력"              "echo \"\$HA\" | grep -q 't4-part-a'"
check "A: 대표 이미지"             "echo \"\$HA\" | grep -qF '$(basename $U1)'"
check "A: 갤러리 섹션"             "echo \"\$HA\" | grep -q 'oksung-part-gallery'"
check "A: specs 표"               "echo \"\$HA\" | grep -q 'oksung-specs' && echo \"\$HA\" | grep -q '재질'"
check "A: 커스텀 CTA 문구"          "echo \"\$HA\" | grep -q '커스텀 문의 CTA'"
check "A: CTA 링크 /inquiry?part=" "echo \"\$HA\" | grep -q 'inquiry/?part=t4-part-a'"

check "B: gallery[0]이 메인 이미지" "echo \"\$HB\" | grep -qF '$(basename $U1)'"
check "B: specs 없으면 섹션 숨김"    "! echo \"\$HB\" | grep -q 'oksung-specs'"

check "C: placeholder 출력"         "echo \"\$HC\" | grep -q 'oksung-no-image'"
check "C: 기본 CTA 문구"            "echo \"\$HC\" | grep -q '이 부품 문의'"

for id in $PA $PB $PC $A1 $A2; do
  [ -n "${id:-}" ] && $WP post delete "$id" --force >/dev/null 2>&1
done

exit $FAIL
