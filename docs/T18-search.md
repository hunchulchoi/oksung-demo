# T18 — Relevanssi 검색 (index + UI + 결과 템플릿)

## 구성

- **플러그인**: Relevanssi 4.28.3 (free) — WordPress 이미지에 기본 포함하며 자동 활성화·인덱싱. 비활성/오류 시 제목·본문·사양·유형명 SQL 검색으로 폴백하고 `admin_notices`로 상태를 안내.
- **`inc/search.php`**:
  - `init` — 플러그인 자동 활성화 후 인덱스 설정:
    - `relevanssi_index_post_types = [part]` (bag_map 제외)
    - `relevanssi_index_taxonomies_list = [part_type]`
    - `relevanssi_index_fields = specs`
    - `relevanssi_min_word_length = 2` — 한글 2글자 토큰(재질/부품 등) 인덱스용
    - 설정 버전(`oksung_relevanssi_index_version`) 변경 시 인덱스를 자동 재생성하고, 실패하면 다음 요청에서 재시도
  - `relevanssi_custom_field_value` 필터 — `specs` JSON 메타를 `oksung_part_specs()`로 디코드, `key value` 문자열 배열 반환 (배열 필수 — 문자열 반환 시 Relevanssi가 스킵)
  - `parse_query` priority 5 — Polylang의 priority 6 언어 필터보다 먼저 `lang=''`을 지정하여 language term 없는 part도 검색
  - `pre_get_posts` — 프론트 메인 검색을 `post_type=part`로 고정 + 숨김 `part_type`(`is_visible=0`) `NOT IN` 제외
  - `admin_notices` — `relevanssi_do_query()` 없으면 네이티브 폴백 및 기능 축소 warning notice
- **`searchform.php`** — `role=search`, `<label>`+`input[type=search]`+submit 버튼, `get_search_query()`로 검색어 유지. 홈(`front-page.php` search band)과 `taxonomy-part_type.php` 헤더에 배치.
- **`search.php`** — 결과 `part-card` 그리드 렌더(썸네일·제목·유형·링크), `the_posts_pagination()`, 빈 결과 시 "검색 결과가 없습니다."

## 인덱스 재생성

```bash
docker compose exec -T -u root wpcli wp --allow-root eval 'relevanssi_build_index();'
# 또는 wp-admin → Settings → Relevanssi → "Build the index"
```

`tests/t18.sh` 실행 시 자동 재빌드됨.

## 검색 테스트 방법

- 제목: `/?s=샘플` → 샘플 부품 카드
- spec 값: `/?s=145mm` → 해당 specs 보유 부품
- 유형명: `/?s=바스켓` → 바스켓 유형 부품들
- 숨김 유형(내부부속) 소속 part는 결과에서 제외
- draft/비공개 part 미노출, bag_map 인덱스 제외

## 결정 사항

- 검색 대상은 `part`만. post/page/bag_map 제외 (AC: bag_map 인덱스 금지).
- spec 키·값 모두 토큰화 — `재질 PP`, `크기 145mm` 등으로 검색 가능.

## 라이브 폴백 수정 (issue #31 후속, 2026-09-21)

라이브에서 검색 0건 — 원인 2개:
1. Relevanssi 플러그인 미설치 (플러그인은 git 배포 대상 아님) + `post__in=[0]` 강제 차단
2. Polylang이 프론트 검색 쿼리에 주입한 `language` tax 절이 언어 term 없는 part를 전부 제외

수정 (`inc/search.php`):
- `parse_query` priority 5: Polylang priority 6보다 먼저 `lang=''` 지정
- `pre_get_posts`: `post_type=part` + tax_query에서 잔여 `language` 절 제거
- Relevanssi 없으면 `posts_join`/`posts_search`로 제목·본문·part_type 유형명·specs를
  하나의 괄호 조건으로 검색하고 `posts_distinct`로 JOIN 중복 제거
- 자동완성 REST(`search-parts`)도 동일 폴백, JOIN 중복 행 ID dedupe
- `tests/t36.sh`: Relevanssi 미설치 + language term 없는 part의 페이지/REST 검색 회귀 검증

라이브 검증: `?s=WH-01`→1건, `버클`→10건, `TPU`→10건, `PAD`→6건.
Relevanssi 설치되면 `relevanssi_do_query` 경로로 자동 전환.

## 이미지 기본 포함 (2026-09-21)

- 공식 WordPress.org Relevanssi 4.28.3 ZIP을 Docker 빌드 단계에서 다운로드한다.
- SHA-256 `d4e8c443cbde3964f7912543d0f6e0de994f965c9082a4247b44838278464689` 검증 실패 시 이미지 빌드를 중단한다.
- 컨테이너 시작마다 `/opt/relevanssi`를 영속 볼륨의 `wp-content/plugins/relevanssi`에 동기화해 Portainer 신규/기존 Stack 모두 동일 버전을 보장한다.
- 테마 초기화 시 비활성 상태를 자동 복구하고, 설정 적용 후 인덱스를 최초 1회 생성한다.
- `tests/t37.sh`에서 버전·체크섬 고정, 볼륨 동기화, 재시도 가능한 활성화, 자동 인덱싱을 검증한다.
