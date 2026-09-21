# T18 — Relevanssi 검색 (index + UI + 결과 템플릿)

## 구성

- **플러그인**: Relevanssi (free) — 필수 의존. 미설치/비활성 시 `admin_notices`로 명시적 경고. 네이티브 검색 조용한 폴백 없음.
- **`inc/search.php`**:
  - `init` — 최초 1회(`oksung_search_configured` 플래그) 인덱스 설정:
    - `relevanssi_index_post_types = [part]` (bag_map 제외)
    - `relevanssi_index_taxonomies_list = [part_type]`
    - `relevanssi_index_fields = specs`
    - `relevanssi_min_word_length = 2` — 한글 2글자 토큰(재질/부품 등) 인덱스용
  - `relevanssi_custom_field_value` 필터 — `specs` JSON 메타를 `oksung_part_specs()`로 디코드, `key value` 문자열 배열 반환 (배열 필수 — 문자열 반환 시 Relevanssi가 스킵)
  - `pre_get_posts` — 프론트 메인 검색을 `post_type=part`로 고정 + 숨김 `part_type`(`is_visible=0`) `NOT IN` 제외
  - `admin_notices` — `relevanssi_do_query()` 없으면 관리자 에러 notice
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
- `pre_get_posts`: `post_type=part` + `lang=''` + tax_query에서 `language` 절 제거
- Relevanssi 없으면 네이티브 LIKE 폴백 + `posts_join`/`posts_where`로 part_type
  유형명·specs 메타 OR 매칭 (숨김 유형 우회 차단 포함)
- 자동완성 REST(`search-parts`)도 동일 폴백, JOIN 중복 행 ID dedupe

라이브 검증: `?s=WH-01`→1건, `버클`→10건, `TPU`→10건, `PAD`→6건.
Relevanssi 설치되면 `relevanssi_do_query` 경로로 자동 전환.
