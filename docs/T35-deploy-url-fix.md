# T35 — 배포 환경 localhost URL 잔재 해결 (issue #35 #28 #30)

## 증상

`https://oksung-new.devfor.link/` 에서 언어 선택기/언어별 alternate 링크/국기 아이콘이
`http://localhost:8091/...` 로 출력. 언어 전환 시 localhost로 이동해 깨짐.

## 근본 원인 (3겹)

1. **DB 옵션 잔존**: 로컬에서 작성된 DB가 배포되며 `home`/`siteurl` 옵션이
   `http://localhost:8091` 그대로. wp-config에 HTTP_HOST 동적 define 없음.
2. **메뉴 커스텀 링크**: 절대 URL로 저장돼 코드 배포만으로 해결 불가.
3. **Polylang 언어 캐시**: `pll_languages_list` transient에 직렬화된
   `PLL_Language` 객체의 `home_url`/`flag_url`이 localhost로 박혀 있어
   필터로도 갱신 불가.

## 수정 (테마 측 자기치유 — `functions.php`)

- **URL 호스트 필터**: `home_url`/`site_url`/`plugins_url`/`content_url`/
  `includes_url` 출력의 호스트를 요청 호스트(`HTTP_HOST`,
  `X-Forwarded-Proto` 스킴 인식)로 강제. stale config 대비 방어.
- **언어 선택기**: `inc/i18n.php`가 스위처 URL을 path-only로 출력
  (이중 방어 — 어느 환경이든 same-origin).
- **버전당 1회 배포 마이그레이션** (`oksung_deploy_ver`, 테마 버전 변경 시):
  - 쇼룸 페이로드 transient 플러시
  - `pll_languages_list` transient 삭제 + `language` 택소 캐시 클린
  - `home`/`siteurl` 옵션이 localhost이고 요청이 공인 도메인이면 옵션 교정
    (내부 IP/컨테이너 요청으로는 덮어쓰지 않음 — 가드)
  - 메뉴 커스텀 링크의 localhost/이전 호스트 절대 URL → 상대경로

- 페이로드(`inc/showroom-payload.php`)의 permalink/`productsUrl`/`inquiryUrl`
  전부 `wp_make_link_relative()` — transient가 호스트 무관하게 캐시됨.

## 검증 (2025-09 라이브)

- `/` HTML 내 `localhost` 문자열: **0건**
- `rel="alternate"` hreflang 4종 → `https://oksung-new.devfor.link/…`
- 언어 select 옵션 → `/`, `/en/`, `/ja/`, `/zh-cn/` (상대경로)
- 국기 이미지 → live 도메인
- `/en/` `/ja/` `/zh-cn/` → HTTP 200, localhost 0건

## 테스트

- `tests/t35.sh` 14/14 — 네비 상대경로, DB 메뉴 URL, 페이로드 상대경로,
  마이그레이션 훅 존재, URL 필터, pll transient 플러시, 옵션 자동 교정 경로.

## 주의

- 라이브 `home`/`siteurl` 옵션은 배포 후 첫 공인 도메인 요청에서 자동 교정됨.
  내부 헬스체크(IP/컨테이너 호스트)로는 덮어쓰지 않음.
- 배포 브랜치는 `main` — 피처 브랜치 푸시만으로는 라이브에 반영 안 됨.
  `main`에 머지 후 푸시해야 배포 트리거됨.
