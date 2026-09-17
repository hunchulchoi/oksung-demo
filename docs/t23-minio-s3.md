# T23 — MinIO (S3 호환) 미디어 스토리지

## 개요
WP 업로드 이미지를 로컬 `wp-content/uploads` 대신 MinIO(S3 호환) 버킷에 저장.
신규 업로드는 자동 오프로드 + 공개 URL 재작성.

## 구성
- **플러그인**: `amazon-s3-and-cloudfront` (WP Offload Media Lite) — 커스텀 엔드포인트 지원
- **엔드포인트**: `.env`의 `S3_ENDPOINT` (예: `https://s3.devfor.link`), path-style 강제
- **설정**: `wp-config.php`의 `AS3CF_SETTINGS` 상수 (provider aws / bucket / copy-to-s3 / serve-from-s3 / object-versioning)
  - `endpoint`/`use_path_style_endpoint`는 설정 키에 없음 → `inc/storage.php`의 필터로 주입:
    - `aws_get_client_args` → `endpoint` + `region`
    - `as3cf_aws_s3_client_args` → `use_path_style_endpoint`
    - `as3cf_aws_s3_url_domain` + `as3cf_aws_s3_bucket_in_path` → 공개 URL `https://{host}/{bucket}/...`
- **크리덴셜**: `S3_ACCESS_KEY_ID` / `S3_SECRET_ACCESS_KEY` (`.env`, 커밋 안 함)
- **버킷 퍼블릭 읽기**: 익명 `s3:GetObject` 허용 bucket policy (offload 시 1회 적용 — MinIO는 ACL 퍼블릭 미지원)

## 동작
- 업로드 → `copy-to-s3`로 버킷에 저장, 로컬 사본은 `remove-local-file=false`로 유지
- `wp_get_attachment_url` 등 → `https://{S3_HOST}/{bucket}/wp-content/uploads/...`로 재작성
- attachment 삭제 → S3 오브젝트도 함께 삭제

## 기존 미디어 일괄 오프로드
```bash
wp eval '$a=$GLOBALS["as3cf"];$h=$a->get_item_handler(DeliciousBrains\WP_Offload_Media\Items\Upload_Handler::get_item_handler_key_name());foreach(get_posts(["post_type"=>"attachment","posts_per_page"=>-1,"fields"=>"ids"]) as $id){$i=DeliciousBrains\WP_Offload_Media\Items\Media_Library_Item::get_by_source_id($id);if(is_wp_error($i)||!$i)$i=DeliciousBrains\WP_Offload_Media\Items\Media_Library_Item::create_from_source_id($id);if(!is_wp_error($i)&&$i)$h->handle($i,[]);}'
```
(관리자 UI의 Offload 툴 사용도 가능 — Lite는 미디어 라이브러리 전체 재처리 지원)

## wp-config.php 재생성 (볼륨 초기화 시)
wp-config는 `wp_data` 볼륨 안이라 git 미추적 — 재생성 필요 시:
```bash
docker compose exec -u root wpcli wp --allow-root config set AS3CF_SETTINGS \
  'serialize(array("provider"=>"aws","access-key-id"=>getenv("S3_ACCESS_KEY_ID"),"secret-access-key"=>getenv("S3_SECRET_ACCESS_KEY"),"bucket"=>getenv("S3_BUCKET"),"region"=>getenv("S3_REGION")?:"us-east-1","copy-to-s3"=>true,"serve-from-s3"=>true,"force-https"=>false,"use-bucket-acls"=>false,"remove-local-file"=>false))' --raw
```

## 배포 시 요구사항
- MinIO/호환 S3 접근 가능 + 버킷 존재 + 퍼블릭 읽기 정책
- `.env`에 `S3_ENDPOINT`, `S3_BUCKET`, `S3_REGION`, `S3_ACCESS_KEY_ID`, `S3_SECRET_ACCESS_KEY`, `S3_FORCE_PATH_STYLE=true`
- 스토리지 없이 로컬 uploads로 되돌리려면: 플러그인 비활성화 → 로컬 사본이 그대로 서빙됨

## 테스트
`./tests/t23.sh` — 플러그인 활성, 설정/endpoint 필터, 실제 업로드→S3 URL, 오브젝트 HTTP 200(익명 GET) 검증
