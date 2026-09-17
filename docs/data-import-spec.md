# 옥성공업 제품 데이터 이관 명세 (agy 작업용)

소스: https://www.oksung.co (Wix CMS). 대상: 로컬 WP `http://localhost:8091` (`docker compose exec -u root wpcli wp`).
범위: Bag Hardware 14개 카테고리 / 396종. `Extrusion Sheet`(3), `Vacuum Forming`(5) 제외.
참고: `docs/bag-parts-inventory.md` (카테고리/SKU 전수 목록), Plane page `48c620a9` (06. 제품·쇼룸 데이터와 페이지 구성).

## 1. 소스 사이트 구조

- 카테고리 목록: `https://www.oksung.co/{cat}` (예: `/zp`, `/buckle/buckle`, `/wh/webbing-handle`, `/coner-cover/coner-cover`, `/dog-hook-rdh/dog-hook-(rdh)`). 목록 진입점은 `/products` 네비 링크 전수 수집이 안전.
- 페이지네이션: `?dynamic_page=2`, `3`, ... (더 이상 제품 링크 없으면 종료)
- 상세: `/{cat}/{item-slug}` (예: `/zp/zp-2411`). item-slug = SKU (URL-safe, 소문자).
- 상세 페이지 스펙: `Item Information` 테이블 — `Materail`(오타 그대로), `Size`, `Color` 등 key/value 행.
- 일부 항목은 플레이스홀더 이미지(`Image-place-holder.jpg`)만 있음 → 스펙만 가져오고 status=draft 처리.

## 2. 이미지 구조 (핵심)

- 이미지 호스트: `https://static.wixstatic.com/media/{mediaId}~mv2.{ext}`
- HTML에는 변형 URL이 박혀 있음:
  `.../media/56ce0b_xxx~mv2.jpg/v1/fill/w_200,h_200,.../56ce0b_xxx~mv2.jpg`
- **원본 URL = `/v1/...` 접미를 전부 제거** → `https://static.wixstatic.com/media/56ce0b_xxx~mv2.jpg` (검증: 200, 24KB 원본 반환)
- 같은 mediaId를 여러 사이즈 변형으로 중복 노출 → mediaId로 dedupe.
- 파일명 규칙: `{item-slug}.{ext}`, 갤러리 추가분 `{item-slug}-2.{ext}`... (ext는 `~mv2.` 뒤 확장자 그대로)
- 플레이스홀더 제외: URL에 `Image-place-holder` 포함되거나 mediaId `a724c0_...` 공통 플레이스홀더는 스킵.
- 다운로드 시 User-Agent 헤더 지정 권장. 요청 간격 0.3~0.5s.

## 3. WP 매핑

### part_type (계층)
- 부모 2개: `사출 부자재` (11 자식), `내부 구조재` (3 자식) — 부모는 목록 그룹용.
- 자식 14개 slug (inventory 문서 표 참고): `zp`, `others-1`, `buckle-1`, `ring-1`, `wh-1`, `key-hook-1`, `dog-hook-rdh-1`, `cord-lock-1`, `coner-cover-1`, `zipper-clip-1`, `shoulder-pad-1`, `frame-sheet-1`, `honey-comb-1`, `tray-1`
- 각 자식 term에 `update_term_meta($tid,'is_visible','1')`. 부모는 `0` 또는 미설정.
- 소스 카테고리 URL → slug 매핑은 inventory 문서 §1 표 사용.

### part (CPT)
- `post_title` = 모델명/SKU 대문자 (예: `ZP-2411`)
- `post_name` = item-slug 그대로 (`zp-2411`) — 멱등 키: `get_page_by_path($slug, OBJECT, 'part')`
- `post_status` = `publish` (이미지 없음/플레이스홀더만 → `draft`)
- `part_type` = 자식 term 1개 (`wp_set_object_terms`)
- meta `specs` = `[{key, value}, ...]` — 소스 `Item Information` 행 그대로, key는 한글로 정규화:
  - `Materail`/`Material` → `재질`, `Size` → `크기`, `Color` → `색상`, 기타 → 원문 유지
- meta `inquiry_label` = title과 동일 (미설정 시 템플릿 폴백 있음 — 확인 필요)
- meta `gallery` = attachment ID 배열 (추가 이미지 2장 이상일 때)
- 대표 이미지 = 첫 번째 이미지 attachment (`set_post_thumbnail`)
- `sku` 별도 meta 없음 — slug가 SKU 역할.

### bag_map / hotspots
- 별도 이관 대상 아님 — 기존 시드 bag_map 유지, 실데이터 part로 part_id 교체만 (핸들/버클/지퍼풀/스트랩 4개).

## 4. 이미지 임포트 경로

1. 원본 다운로드 → `/tmp/oksung-img/{slug}.{ext}` (wpcli 컨테이너로 `docker compose cp`)
2. `wp media import /tmp/oksung-img/{slug}.jpg --post_id={pid} --featured_image` (gallery: `--post_id` 없이 import 후 `gallery` meta에 ID 추가)
3. **S3 오프로드는 자동** — WP Offload Media Lite `copy-to-s3` 활성 상태라 import 즉시 `s3.devfor.link/oksung-demo/...`로 업로드 + URL 재작성됨. 로컬 사본 유지(`remove-local-file=false`).
4. 검증: `wp eval 'echo wp_get_attachment_url($aid);'` → `s3.devfor.link` 포함 확인.

## 5. 실행 방식 (권장)

- 스크레이퍼(agy 측, 언어 자유) → **CSV + 이미지 디렉터리** 산출:
  `sku,type,name,slug,spec_material,spec_size,spec_color,image_filename,status` (+ `spec_extra` JSON 허용)
- WP 임포터: `scripts/import-parts.php` 신규 작성 (seed.php 패턴 재사용 — `wp eval-file`, 멱등: slug 기준 update-or-insert).
- 배치: 우선 글로벌 레퍼런스 20~30종(Osprey/USWE/Yamaha/IKEA/BMW/Cole Haan — inventory §2 대표 모델) → 검증 후 전량.

## 6. 수락 기준

- `wp post list --post_type=part --posts_per_page=-1 --format=count` ≥ 396 목표 (1차 배치는 ≥ 30)
- 각 part: publish, 자식 part_type 1개, thumbnail 존재(이미지 있는 항목), specs ≥ 1행
- `/?s={모델명}` 검색 결과 노출 (Relevanssi 인덱스 재생성: `wp relevanssi index` 또는 관리자에서 Build index)
- 프론트 `/type/{slug}` 카드에 썸네일 표시, 이미지 URL이 `s3.devfor.link` 도메인
- `./tests/t23.sh` 통과 유지 (오프로드 정상)
