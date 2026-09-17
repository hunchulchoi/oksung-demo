#!/usr/bin/env bash
# T3 AC: part(gallery, specs, inquiry_label) + bag_map(bag_image, hotspots) 필드
# 저장→조회 라운드트립, 좌표는 part에 중복 저장 금지
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

# 실제 이미지 attachment fixture (wp_attachment_is_image 검증 때문)
python3 -c "
import struct,zlib
def png(w,h):
    sig=b'\x89PNG\r\n\x1a\n'
    def chunk(t,d): return struct.pack('>I',len(d))+t+d+struct.pack('>I',zlib.crc32(t+d))
    ihdr=chunk(b'IHDR',struct.pack('>IIBBBBB',w,h,8,2,0,0,0))
    raw=b''.join(b'\x00'+b'\xff\x00\x00'*w for _ in range(h))
    return sig+ihdr+chunk(b'IDAT',zlib.compress(raw))+chunk(b'IEND',b'')
open('/tmp/t3.png','wb').write(png(2,2))
"
docker compose cp /tmp/t3.png wpcli:/tmp/t3.png 2>/dev/null
A1=$($WP media import /tmp/t3.png --porcelain 2>/dev/null)
A2=$($WP media import /tmp/t3.png --porcelain 2>/dev/null)

check "part meta: gallery,specs,inquiry_label (rest)" \
  "$WP eval '\$k=get_registered_meta_keys(\"post\",\"part\"); foreach([\"gallery\",\"specs\",\"inquiry_label\"] as \$m) if(empty(\$k[\$m][\"show_in_rest\"])) exit(1);'"

check "bag_map meta: bag_image,hotspots (rest)" \
  "$WP eval '\$k=get_registered_meta_keys(\"post\",\"bag_map\"); foreach([\"bag_image\",\"hotspots\"] as \$m) if(empty(\$k[\$m][\"show_in_rest\"])) exit(1);'"

check "getters exist" \
  "$WP eval 'exit(function_exists(\"oksung_part_specs\") && function_exists(\"oksung_part_gallery_ids\") && function_exists(\"oksung_bag_map\") ? 0 : 1);'"

check "part has NO coordinate meta (x/y/w/h)" \
  "$WP eval '\$k=get_registered_meta_keys(\"post\",\"part\"); foreach([\"x\",\"y\",\"w\",\"h\",\"hotspot_x\"] as \$m) if(isset(\$k[\$m])) exit(1);'"

# 저장 라운드트립: save_post_part 훅에 폼 POST 시뮬레이션
PART_OUT=$($WP eval "
wp_set_current_user(1);
\$p=wp_insert_post(['post_type'=>'part','post_status'=>'publish','post_title'=>'t3-part','post_name'=>'t3-part']);
\$_POST['oksung_part_nonce']=wp_create_nonce('oksung_part_fields');
\$_POST['inquiry_label']='이 부품 문의하기';
\$_POST['spec_key']=['재질','크기'];
\$_POST['spec_value']=['ABS','50mm'];
\$_POST['gallery_ids']='$A1,$A2';
do_action('save_post_part',\$p,get_post(\$p));
echo \$p.'|'.get_post_meta(\$p,'inquiry_label',true).'|'.json_encode(oksung_part_specs(\$p),JSON_UNESCAPED_UNICODE).'|'.json_encode(oksung_part_gallery_ids(\$p));
" 2>/dev/null)
PID=${PART_OUT%%|*}
REST=${PART_OUT#*|}
check "part save: inquiry_label 저장"  "echo '$REST' | grep -q '이 부품 문의하기'"
check "part save: specs 2행 저장"       "echo '$REST' | grep -q '재질' && echo '$REST' | grep -q '50mm'"
check "part save: gallery ids 저장"     "echo '$REST' | grep -q '\[$A1,$A2\]'"

MAP_OUT=$($WP eval "
wp_set_current_user(1);
\$m=wp_insert_post(['post_type'=>'bag_map','post_status'=>'publish','post_title'=>'t3-map']);
\$_POST['oksung_bag_map_nonce']=wp_create_nonce('oksung_bag_map_fields');
\$_POST['bag_image']=$A1;
\$_POST['hs_label']=['핸들','비부품연결'];
\$_POST['hs_part']=[$PID,999999];
\$_POST['hs_x']=[10.5,150];\$_POST['hs_y']=[20,0];\$_POST['hs_w']=[30,10];\$_POST['hs_h']=[40,10];
do_action('save_post_bag_map',\$m,get_post(\$m));
\$d=oksung_bag_map(\$m);
echo \$m.'|'.\$d['bag_image'].'|'.json_encode(\$d['hotspots'],JSON_UNESCAPED_UNICODE);
" 2>/dev/null)
MID=${MAP_OUT%%|*}
MREST=${MAP_OUT#*|}
check "bag_map save: bag_image 저장"    "echo '$MREST' | grep -q '^$A1|'"
check "bag_map save: hotspot 행 저장"   "echo '$MREST' | grep -q '핸들' && echo '$MREST' | grep -q '10.5' && echo '$MREST' | grep -q \"$PID\""
check "hotspot: part 아닌 ID 필터"       "! echo '$MREST' | grep -q '999999'"
check "hotspot: 좌표 0-100 클램프"       "! echo '$MREST' | grep -q '150'"

check "save blocked without nonce" \
  "$WP eval '\$p=wp_insert_post([\"post_type\"=>\"part\",\"post_status\"=>\"publish\",\"post_title\"=>\"t3-nononce\"]);\$_POST[\"spec_key\"]=[\"X\"];\$_POST[\"spec_value\"]=[\"Y\"];do_action(\"save_post_part\",\$p,get_post(\$p));exit(get_post_meta(\$p,\"specs\",true)?1:0);'"

check "non-image bag_image rejected" \
  "$WP eval '\$p=wp_insert_post([\"post_type\"=>\"bag_map\",\"post_status\"=>\"publish\",\"post_title\"=>\"t3-badimg\"]);wp_set_current_user(1);\$_POST[\"oksung_bag_map_nonce\"]=wp_create_nonce(\"oksung_bag_map_fields\");\$_POST[\"bag_image\"]=\$p;do_action(\"save_post_bag_map\",\$p,get_post(\$p));exit(get_post_meta(\$p,\"bag_image\",true)?1:0);'"

for id in $PID $MID $A1 $A2; do
  [ -n "${id:-}" ] && $WP post delete "$id" --force >/dev/null 2>&1
done
$WP eval 'foreach(get_posts(["post_type"=>["part","bag_map"],"s"=>"t3-","post_status"=>"any","fields"=>"ids"]) as $i) wp_delete_post($i,true);' >/dev/null 2>&1

exit $FAIL
