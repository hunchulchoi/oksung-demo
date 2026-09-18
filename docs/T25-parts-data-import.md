# T25 — 옥성공업 가방 부자재(396종) 데이터 이관 및 S3 연동

`docs/data-import-spec.md` 및 `docs/bag-parts-inventory.md` 명세에 따라, (주)옥성공업 공식 웹사이트(Wix CMS)로부터 순수 가방 부자재 14개 카테고리 / 396개 SKU 데이터를 추출하여 로컬 워드프레스 CPT(`part`), Taxonomy(`part_type`), 미디어 라이브러리 및 S3(`s3.devfor.link`)로 자동 이관을 완료했습니다.

---

## 1. 이관 데이터 총괄

- **대상 범위**: 순수 가방 부자재 14개 카테고리 / 396개 SKU 전량
  - 제외 대상: `Extrusion Sheet`(3종 원자재 시트), `Vacuum Forming`(5종 대형 진공성형 쉘)
- **수집 및 임포트 결과**:
  - 총 상품 등록수: **396개** (`publish` 396개 전량 등록 완료)
  - 고화질 대표 및 갤러리 이미지 다운로드: **547개** 고유 이미지
  - WordPress Offload Media Lite 연동: **396개** 대표 썸네일 전량 MinIO/S3(`http://s3.devfor.link/...`) 자동 오프로드 완료

| 구분 | 한글 카테고리명 | 영문 카테고리명 | URL 식별자 (Slug) | 이관 상품 수 (SKU) | 주요 대표 모델 |
| :---: | :--- | :--- | :--- | :---: | :--- |
| **사출 부자재** | 지퍼 풀 | ZIPPER PULL | `zp` | **162개** | `zp-2401` ~ `zp-2411`, 연도별 라인업 |
| **사출 부자재** | 기타 가방 부속 | OTHERS | `others-1` | **86개** | `cl-09-cole-han-logo`, `hip-tip-left-osprey`, `osp-button` |
| **사출 부자재** | 버클 | BUCKLE | `buckle-1` | **34개** | `yamaha-buckle`, `uswe-buckle`, `nkll-uar`, `fr-4` |
| **사출 부자재** | 링 | RING | `ring-1` | **22개** | `tr-ring-ikea`, `tr-ring2`, `d-ring-08` |
| **사출 부자재** | 웨빙 핸들 | WEBBING HANDLE | `wh-1` | **20개** | `bmw-handle`, `wh-uar-1`, `wh-08-fixation` |
| **사출 부자재** | 키 훅 | KEY HOOK | `key-hook-1` | **11개** | `key-hook-1` ~ `key-hook-7`, `key-holder` |
| **사출 부자재** | 독 훅 (개고리) | DOG HOOK (RDH) | `dog-hook-rdh-1` | **9개** | `rdh-1-ikea`, `rdh-01` ~ `rdh-09` |
| **사출 부자재** | 코드 락 | CORD LOCK | `cord-lock-1` | **8개** | `fl-01`, `fl-02`, `cl-03` ~ `cl-08` |
| **사출 부자재** | 코너 커버 | CORNER COVER | `coner-cover-1` | **7개** | `pipe-stud`, `cc-01` ~ `cc-07` |
| **사출 부자재** | 지퍼 클립 | ZIPPER CLIP | `zipper-clip-1` | **6개** | `string-holder`, `zc-04` ~ `zc-10` |
| **사출 부자재** | 숄더 패드 | SHOULDER PAD | `shoulder-pad-1` | **5개** | `shoulder-pad`, `shoulder-cap`, `pad-01` ~ `pad-03` |
| **내부 구조재** | 프레임 시트 | FRAME SHEET | `frame-sheet-1` | **17개** | `tempest-28-pro` (Osprey), `bf-11(osprey)`, `fs-019`~ |
| **내부 구조재** | 허니컴 | HONEY COMB | `honey-comb-1` | **7개** | `bf-09`, `honey-comb-1` ~ `honey-comb-6` |
| **내부 구조재** | 바닥 트레이 | TRAY | `tray-1` | **2개** | `pp-bottom-tray`, `pp-tray-velto` |
| **합계** | **14개 카테고리** | | | **396개 전량** | |

---

## 2. 기술 구현 구조

### 1) 스크레이퍼 (`scripts/scrape-oksung.py`)
- **Cloudflare 우회**: `curl_cffi`(`impersonate="chrome120"`) 기반 세션을 활용하여 Cloudflare bot challenge 방지
- **Sitemap 탐색**: `https://www.oksung.co/sitemap.xml`의 동적 카테고리 하위 사이트맵 파싱을 통해 396개 URL 정확 수집
- **로컬 캐싱**: `data/cache/{cat_slug}/{safe_slug}.html` 형태로 HTML 원문을 저장하여 재호출 없는 멱등성 및 빠른 재처리 보장
- **데이터 정제**:
  - Wix CMS 플랫폼 JSON row 및 상세 페이지 HTML table 데이터 파싱
  - 스펙 키 한글 정규화: `Material`/`Materail` → `재질`, `Size` → `크기`, `Color` → `색상`
  - 더미 문자열(`.`, `-` 등) 필터링
  - 고화질 원본 이미지 URL 추출 (`https://static.wixstatic.com/media/{mediaId}~mv2.{ext}`)
- **산출물**:
  - `data/parts.json` (구조화된 396종 스펙, 카테고리 매핑, 이미지 메타데이터)
  - `data/parts.csv` (표준 CSV 형태 데이터셋)
  - `data/images/` (다운로드된 고유 이미지 547장)

### 2) 워드프레스 임포터 (`scripts/import-parts.php`)
- **실행 방식**: `docker compose exec -T -u root wpcli wp --allow-root eval-file /scripts/import-parts.php`
- **Taxonomy 계층 구성**:
  - 부모 2개: `사출 부자재`(`is_visible=0`), `내부 구조재`(`is_visible=0`)
  - 자식 14개: 지정된 영문 slug 및 한글명으로 생성 후 부모에 연결, `is_visible=1` 설정
- **CPT `part` 등록 & 멱등성**:
  - `get_page_by_path($slug, OBJECT, 'part')`로 기등록 여부 확인 후 업데이트 또는 신규 등록
  - 메타데이터: `inquiry_label`, `specs` (키/값 구조체 배열)
- **미디어 라이브러리 & S3 오프로드**:
  - `/tmp/oksung-img/` 이미지를 `wp_upload_bits()` + `wp_insert_attachment()`로 등록
  - `wp_generate_attachment_metadata()`를 호출하여 WP Offload Media Lite 플러그인을 통해 MinIO/S3로 즉시 자동 전송
  - 기존 등록 attachment 중복 방지 캐시 로직 적용
- **쇼룸 및 검색 연동**:
  - `bag_map` 핫스팟에 실데이터 부품(`bmw-handle`, `yamaha-buckle`, `zp-2411`) 매핑
  - `relevanssi_build_index()` 호출로 396종 전체 텍스트 및 스펙 검색 인덱스 자동 재생성

---

## 3. 검증 결과 (`tests/t25.sh`)

- `PASS: 이관 스크립트 존재`
- `PASS: 부모 part_type '사출 부자재' 존재`
- `PASS: 부모 part_type '내부 구조재' 존재`
- `PASS: 14개 자식 카테고리 전수 등록 및 is_visible=1 확인`
- `PASS: publish part ≥30 (실제 396개 목표)`
- `PASS: 대표 모델 yamaha-buckle 등록 및 메타`
- `PASS: 대표 모델 bmw-handle 등록 및 메타`
- `PASS: 대표 모델 rdh-1-ikea 등록 및 메타`
- `PASS: specs 한글 키 정규화(재질/크기/색상)`
- `PASS: 대표 이미지 URL이 S3 도메인(s3.devfor.link 또는 MinIO)`
- `PASS: 검색 결과에 YAMAHA 노출`
- `PASS: 카테고리 /type/buckle-1/ 페이지 카드 렌더 및 S3 썸네일 노출`
- `PASS: 개별 부품 상세 /part/yamaha-buckle/ 렌더 및 S3 이미지 노출`

전체 테스트 스위트 (`smoke.sh`, `t2.sh`~`t25.sh`) 100% 통과 확인.
