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

check "part meta: gallery,specs,inquiry_label (rest)" \
  "$WP eval '\$k=get_registered_meta_keys(\"post\",\"part\"); foreach([\"gallery\",\"specs\",\"inquiry_label\"] as \$m) if(empty(\$k[\$m][\"show_in_rest\"])) exit(1);'"

check "bag_map meta: bag_image,hotspots (rest)" \
  "$WP eval '\$k=get_registered_meta_keys(\"post\",\"bag_map\"); foreach([\"bag_image\",\"hotspots\"] as \$m) if(empty(\$k[\$m][\"show_in_rest\"])) exit(1);'"

check "getters exist" \
  "$WP eval 'exit(function_exists(\"oksung_part_specs\") && function_exists(\"oksung_part_gallery_ids\") && function_exists(\"oksung_bag_map\") ? 0 : 1);'"

check "part has NO coordinate meta (x/y/w/h)" \
  "$WP eval '\$k=get_registered_meta_keys(\"post\",\"part\"); foreach([\"x\",\"y\",\"w\",\"h\",\"hotspot_x\"] as \$m) if(isset(\$k[\$m])) exit(1);'"

# 저장 라운드트립: save_post_part 훅에 폼 POST 시뮬레이션
PART_OUT=$($WP eval '
wp_set_current_user(1);
$p=wp_insert_post(["post_type"=>"part","post_status"=>"publish","post_title"=>"t3-part","post_name"=>"t3-part"]);
$_POST["oksung_part_nonce"]=wp_create_nonce("oksung_part_fields");
$_POST["inquiry_label"]="이 부품 문의하기";
$_POST["spec_key"]=["재질","크기"];
$_POST["spec_value"]=["ABS","50mm"];
$_POST["gallery_ids"]="11,22,33";
do_action("save_post_part",$p,get_post($p));
echo $p."|".get_post_meta($p,"inquiry_label",true)."|".json_encode(oksung_part_specs($p),JSON_UNESCAPED_UNICODE)."|".json_encode(oksung_part_gallery_ids($p));
' 2>/dev/null)
PID=${PART_OUT%%|*}
REST=${PART_OUT#*|}
check "part save: inquiry_label 저장"  "echo '$REST' | grep -q '이 부품 문의하기'"
check "part save: specs 2행 저장"       "echo '$REST' | grep -q '재질' && echo '$REST' | grep -q '50mm'"
check "part save: gallery ids 저장"     "echo '$REST' | grep -q '\[11,22,33\]'"

MAP_OUT=$($WP eval '
wp_set_current_user(1);
$m=wp_insert_post(["post_type"=>"bag_map","post_status"=>"publish","post_title"=>"t3-map"]);
$_POST["oksung_bag_map_nonce"]=wp_create_nonce("oksung_bag_map_fields");
$_POST["bag_image"]=42;
$_POST["hs_label"]=["핸들"];
$_POST["hs_part"]=[123];
$_POST["hs_x"]=[10.5];$_POST["hs_y"]=[20];$_POST["hs_w"]=[30];$_POST["hs_h"]=[40];
do_action("save_post_bag_map",$m,get_post($m));
$d=oksung_bag_map($m);
echo $m."|".$d["bag_image"]."|".json_encode($d["hotspots"],JSON_UNESCAPED_UNICODE);
' 2>/dev/null)
MID=${MAP_OUT%%|*}
MREST=${MAP_OUT#*|}
check "bag_map save: bag_image 저장"    "echo '$MREST' | grep -q '^42|'"
check "bag_map save: hotspot 행 저장"   "echo '$MREST' | grep -q '핸들' && echo '$MREST' | grep -q '10.5' && echo '$MREST' | grep -q '123'"

check "save blocked without nonce" \
  "$WP eval '\$p=wp_insert_post([\"post_type\"=>\"part\",\"post_status\"=>\"publish\",\"post_title\"=>\"t3-nononce\"]);\$_POST[\"spec_key\"]=[\"X\"];\$_POST[\"spec_value\"]=[\"Y\"];do_action(\"save_post_part\",\$p,get_post(\$p));exit(get_post_meta(\$p,\"specs\",true)?1:0);'"

[ -n "${PID:-}" ] && $WP post delete "$PID" --force >/dev/null 2>&1
[ -n "${MID:-}" ] && $WP post delete "$MID" --force >/dev/null 2>&1
$WP eval 'foreach(get_posts(["post_type"=>"part","post_title"=>"t3-nononce","post_status"=>"any","fields"=>"ids"]) as $i) wp_delete_post($i,true);' >/dev/null 2>&1

exit $FAIL
