#!/usr/bin/env bash
# T6 AC: front-page — bag_map 핫스팟 % 좌표 + aria-label + /part 링크,
# publish+visible 유형만 렌더, 안내문(주문/3D 없음), 유형 미리보기
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

python3 -c "
import struct,zlib
sig=b'\x89PNG\r\n\x1a\n'
def chunk(t,d): return struct.pack('>I',len(d))+t+d+struct.pack('>I',zlib.crc32(t+d))
ihdr=chunk(b'IHDR',struct.pack('>IIBBBBB',4,4,8,2,0,0,0))
raw=(b'\x00'+b'\x00\x66\x00'*4)*4
open('/tmp/t6.png','wb').write(sig+ihdr+chunk(b'IDAT',zlib.compress(raw))+chunk(b'IEND',b''))
"
docker compose cp /tmp/t6.png wpcli:/tmp/t6.png 2>/dev/null
A1=$($WP media import /tmp/t6.png --porcelain 2>/dev/null)

# 격리: 이전 실행 잔재 제거 (bag_map은 홈 최신 맵 선택에, 중복 slug는 생성 실패에 영향)
$WP eval '
foreach(get_posts(["post_type"=>["part","bag_map"],"post_status"=>"any","posts_per_page"=>-1,"fields"=>"ids"]) as $i)
  if(strpos(get_post($i)->post_name,"t6-")===0) wp_delete_post($i,true);
foreach(get_terms(["taxonomy"=>"part_type","hide_empty"=>false,"fields"=>"ids"]) as $t)
  if(strpos(get_term($t)->slug,"t6-")===0) wp_delete_term($t,"part_type");
' >/dev/null 2>&1

TV=$($WP term create part_type 't6표시유형' --slug=t6-vis --porcelain 2>/dev/null)
TH=$($WP term create part_type 't6숨김유형' --slug=t6-hid --porcelain 2>/dev/null)
$WP term meta set "$TH" is_visible 0 >/dev/null 2>&1

PV=$($WP eval "
\$p=wp_insert_post(['post_type'=>'part','post_status'=>'publish','post_title'=>'t6-vis-part','post_name'=>'t6-vis-part']);
wp_set_object_terms(\$p,[$TV],'part_type'); echo \$p;" 2>/dev/null)
PH=$($WP eval "
\$p=wp_insert_post(['post_type'=>'part','post_status'=>'publish','post_title'=>'t6-hid-part','post_name'=>'t6-hid-part']);
wp_set_object_terms(\$p,[$TH],'part_type'); echo \$p;" 2>/dev/null)
PD=$($WP eval "
\$p=wp_insert_post(['post_type'=>'part','post_status'=>'draft','post_title'=>'t6-draft-part','post_name'=>'t6-draft-part']);
wp_set_object_terms(\$p,[$TV],'part_type'); echo \$p;" 2>/dev/null)

MAP=$($WP eval "
\$m=wp_insert_post(['post_type'=>'bag_map','post_status'=>'publish','post_title'=>'t6-map','post_name'=>'t6-map']);
update_post_meta(\$m,'bag_image',$A1);
update_post_meta(\$m,'hotspots',[
  ['label'=>'메인 핸들','part_id'=>$PV,'x'=>10,'y'=>20,'w'=>30,'h'=>40],
  ['label'=>'숨김 부품','part_id'=>$PH,'x'=>50,'y'=>50,'w'=>10,'h'=>10],
  ['label'=>'임시 부품','part_id'=>$PD,'x'=>60,'y'=>60,'w'=>10,'h'=>10],
]);
echo \$m;" 2>/dev/null)

# default_bag_map은 tN-보다 시드 우선 → 테스트 중 시드 draft 격리
# shellcheck source=tests/_fixture_cleanup.sh
source "$(dirname "$0")/_fixture_cleanup.sh"
oksung_draft_non_fixture_maps t6 >/dev/null

PAGE=$(curl -s "http://localhost:8091/")

check "가방 이미지 렌더"            "echo \"\$PAGE\" | grep -q 'oksung-bag-map'"
check "핫스팟 % 좌표 배치"           "echo \"\$PAGE\" | grep -q 'left:10%' && echo \"\$PAGE\" | grep -q 'top:20%'"
check "핫스팟 aria-label"           "echo \"\$PAGE\" | grep -q 'aria-label=\"메인 핸들\"'"
check "핫스팟 → /part/{slug}"       "echo \"\$PAGE\" | grep -q 'part/t6-vis-part'"
check "숨김 유형 핫스팟 비노출"       "! echo \"\$PAGE\" | grep -q 't6-hid-part'"
check "draft 핫스팟 비노출"          "! echo \"\$PAGE\" | grep -q 't6-draft-part'"
check "3D 모델 뷰어 렌더"            "echo \"\$PAGE\" | grep -q '<model-viewer'"
check "표시 유형 미리보기"           "echo \"\$PAGE\" | grep -q 't6표시유형'"
check "숨김 유형 미리보기 비노출"     "! echo \"\$PAGE\" | grep -q 't6숨김유형'"
check "표시 유형 카탈로그 id"        "echo \"\$PAGE\" | grep -q 't6-vis'"

for id in $PV $PH $PD $MAP $A1; do [ -n "${id:-}" ] && $WP post delete "$id" --force >/dev/null 2>&1; done
for id in $TV $TH; do [ -n "${id:-}" ] && $WP term delete part_type "$id" >/dev/null 2>&1; done
oksung_delete_fixtures t6
oksung_restore_bag_maps

exit $FAIL
