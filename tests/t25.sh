#!/usr/bin/env bash
# T25 AC: 옥성공업 가방부품 14개 카테고리 데이터 이관 검증 (docs/data-import-spec.md)

set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

# 1. 스크립트 파일 존재 확인
check "이관 스크립트 존재" "[ -f scripts/import-parts.php ]"

# 2. Taxonomy 구조 확인 (부모 2개, 자식 14개, is_visible 메타)
check "부모 part_type '사출 부자재' 존재" \
  "$WP eval 'exit(term_exists(\"사출 부자재\", \"part_type\") ? 0 : 1);'"

check "부모 part_type '내부 구조재' 존재" \
  "$WP eval 'exit(term_exists(\"내부 구조재\", \"part_type\") ? 0 : 1);'"

check "14개 자식 카테고리 전수 등록 및 is_visible=1 확인" \
  "$WP eval '\$slugs=[\"zp\",\"others-1\",\"buckle-1\",\"ring-1\",\"wh-1\",\"key-hook-1\",\"dog-hook-rdh-1\",\"cord-lock-1\",\"coner-cover-1\",\"zipper-clip-1\",\"shoulder-pad-1\",\"frame-sheet-1\",\"honey-comb-1\",\"tray-1\"]; foreach(\$slugs as \$s){ \$t=get_term_by(\"slug\",\$s,\"part_type\"); if(!\$t || !\$t->parent || get_term_meta(\$t->term_id,\"is_visible\",true)!==\"1\") exit(1); }'"

# 3. 상품 수 확인 (전량 396개 등록 완료 확인)
PARTS=$($WP eval 'echo wp_count_posts("part")->publish;' 2>/dev/null)
check "publish part ≥396 전량 등록 확인" "[ '${PARTS:-0}' -ge 396 ]"

# 4. 글로벌 대표 레퍼런스 모델 등록 및 메타 정합성 확인
check "대표 모델 yamaha-buckle 등록 및 메타" \
  "$WP eval '\$p=get_page_by_path(\"yamaha-buckle\",OBJECT,\"part\"); if(!\$p || \$p->post_status!==\"publish\") exit(1); \$terms=wp_get_object_terms(\$p->ID,\"part_type\",[\"fields\"=>\"slugs\"]); if(!in_array(\"buckle-1\",\$terms)) exit(1); \$specs=get_post_meta(\$p->ID,\"specs\",true); if(empty(\$specs)) exit(1); \$thumb=get_post_thumbnail_id(\$p->ID); if(!\$thumb) exit(1);'"

check "대표 모델 bmw-handle 등록 및 메타" \
  "$WP eval '\$p=get_page_by_path(\"bmw-handle\",OBJECT,\"part\"); if(!\$p || \$p->post_status!==\"publish\") exit(1); \$terms=wp_get_object_terms(\$p->ID,\"part_type\",[\"fields\"=>\"slugs\"]); if(!in_array(\"wh-1\",\$terms)) exit(1); \$specs=get_post_meta(\$p->ID,\"specs\",true); if(empty(\$specs)) exit(1); \$thumb=get_post_thumbnail_id(\$p->ID); if(!\$thumb) exit(1);'"

check "대표 모델 rdh-1-ikea 등록 및 메타" \
  "$WP eval '\$p=get_page_by_path(\"rdh-1-ikea\",OBJECT,\"part\"); if(!\$p || \$p->post_status!==\"publish\") exit(1); \$terms=wp_get_object_terms(\$p->ID,\"part_type\",[\"fields\"=>\"slugs\"]); if(!in_array(\"dog-hook-rdh-1\",\$terms)) exit(1); \$specs=get_post_meta(\$p->ID,\"specs\",true); if(empty(\$specs)) exit(1); \$thumb=get_post_thumbnail_id(\$p->ID); if(!\$thumb) exit(1);'"

check "specs 한글 키 정규화(재질/크기/색상)" \
  "$WP eval '\$p=get_page_by_path(\"yamaha-buckle\",OBJECT,\"part\"); \$specs=get_post_meta(\$p->ID,\"specs\",true); foreach(\$specs as \$s){ if(in_array(\$s[\"key\"],[\"재질\",\"크기\",\"색상\"])) exit(0); } exit(1);'"

# 5. 쇼룸 bag_map 4대 핫스팟(핸들/버클/지퍼/스트랩) 실데이터 part_id 연결 확인
check "bag_map 핫스팟 4종 실데이터 part_id 연결" \
  "$WP eval '\$m=oksung_default_bag_map(); \$hs=get_post_meta(\$m,\"hotspots\",true); if(count(\$hs)<4) exit(1); foreach(\$hs as \$h){ if(empty(\$h[\"part_id\"])) exit(1); \$p=get_post(\$h[\"part_id\"]); if(!\$p || \$p->post_status!==\"publish\") exit(1); }'"

# 6. 대표 이미지 S3 오프로드 URL 확인
check "대표 이미지 URL이 S3 도메인(s3.devfor.link 또는 MinIO)" \
  "$WP eval '\$p=get_page_by_path(\"yamaha-buckle\",OBJECT,\"part\"); \$thumb=get_post_thumbnail_id(\$p->ID); \$url=wp_get_attachment_url(\$thumb); exit(preg_match(\"/s3|minio|s3\.devfor\.link/i\", \$url) ? 0 : 1);'"

# 7. 검색 연동 (Relevanssi 또는 WP search)
PAGE=$(curl -s "http://localhost:8091/?s=YAMAHA")
check "검색 결과에 YAMAHA 노출" "echo \"\$PAGE\" | grep -qi 'yamaha'"

# 8. 프론트 taxonomy 페이지에 썸네일 노출
TYPE_PAGE=$(curl -s "http://localhost:8091/type/buckle-1/")
check "카테고리 /type/buckle-1/ 페이지 카드 렌더 및 S3 썸네일 노출" \
  "echo \"\$TYPE_PAGE\" | grep -qi 'oksung-part-card' && echo \"\$TYPE_PAGE\" | grep -qi 's3.devfor.link'"

# 9. 개별 part 상세 페이지 렌더 확인
PART_PAGE=$(curl -s "http://localhost:8091/part/yamaha-buckle/")
check "개별 부품 상세 /part/yamaha-buckle/ 렌더 및 S3 이미지 노출" \
  "echo \"\$PART_PAGE\" | grep -qi 'YAMAHA BUCKLE' && echo \"\$PART_PAGE\" | grep -qi 's3.devfor.link'"

exit $FAIL

