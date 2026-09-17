#!/usr/bin/env bash
# T9 AC: 핫스팟 텍스트 대체 목록, alt/aria-label, 포커스 스타일, 터치 영역, 반응형
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

CSS=wp-content/themes/oksung-child/style.css

check "포커스 스타일 (focus-visible/outline)" \
  "grep -qE '(:focus-visible|:focus)[^}]*outline|outline[^}]*:focus' $CSS"
check "터치 영역 ≥44px"               "grep -q 'min-width:44px\|min-width: 44px' $CSS"
check "모바일 1열 breakpoint"          "grep -q 'grid-template-columns: 1fr' $CSS"
check "tablet/desktop breakpoint"      "grep -q '768px' $CSS && grep -q '1024px' $CSS"
check "hotspot tooltip 스타일"         "grep -q 'oksung-hotspot-label' $CSS"

# fixture: 맵+핫스팟으로 실제 렌더 검증
python3 -c "
import struct,zlib
sig=b'\x89PNG\r\n\x1a\n'
def chunk(t,d): return struct.pack('>I',len(d))+t+d+struct.pack('>I',zlib.crc32(t+d))
ihdr=chunk(b'IHDR',struct.pack('>IIBBBBB',4,4,8,2,0,0,0))
raw=(b'\x00'+b'\x00\x66\x00'*4)*4
open('/tmp/t9.png','wb').write(sig+ihdr+chunk(b'IDAT',zlib.compress(raw))+chunk(b'IEND',b''))
"
docker compose cp /tmp/t9.png wpcli:/tmp/t9.png 2>/dev/null
A1=$($WP media import /tmp/t9.png --porcelain 2>/dev/null)
$WP eval 'foreach(get_posts(["post_type"=>"bag_map","post_status"=>"any","posts_per_page"=>-1,"fields"=>"ids"]) as $i) wp_delete_post($i,true);' >/dev/null 2>&1
P1=$($WP post create --post_type=part --post_title='t9-part' --post_name=t9-part --post_status=publish --porcelain 2>/dev/null)
MAP=$($WP eval "
\$m=wp_insert_post(['post_type'=>'bag_map','post_status'=>'publish','post_title'=>'t9-map']);
update_post_meta(\$m,'bag_image',$A1);
update_post_meta(\$m,'hotspots',[['label'=>'핸들 부위','part_id'=>$P1,'x'=>10,'y'=>20,'w'=>30,'h'=>40]]);
echo \$m;" 2>/dev/null)

HOME=$(curl -s "http://localhost:8091/")
check "핫스팟 텍스트 대체 목록"        "echo \"\$HOME\" | grep -q 'oksung-hotspot-list'"
check "대체 목록에 part 링크"         "echo \"\$HOME\" | grep -q 'class=\"oksung-hotspot-list\"' && echo \"\$HOME\" | grep -o 'oksung-hotspot-list[^<]*' | grep -q . && echo \"\$HOME\" | python3 -c 'import sys,re;t=sys.stdin.read();m=re.search(r\"oksung-hotspot-list.*?</ul>\",t,re.S);exit(0 if m and \"part/t9-part\" in m.group(0) else 1)'"
check "가방 이미지 alt 속성"          "echo \"\$HOME\" | grep -oE '<img[^>]*oksung-bag[^>]*alt=\"[^\"]+\"|alt=\"[^\"]+\"[^>]*>' | head -1 | grep -q 'alt=\"[^\"]'"
check "핫스팟 tooltip 마크업"         "echo \"\$HOME\" | grep -q 'oksung-hotspot-label'"

for id in $P1 $MAP $A1; do [ -n "${id:-}" ] && $WP post delete "$id" --force >/dev/null 2>&1; done

exit $FAIL
