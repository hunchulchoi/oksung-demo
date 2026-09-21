# T22 — 헤더 검색 + 자동완성

## 구성

- **헤더 폼**: `wp_nav_menu_items` 필터 — primary 메뉴 끝에 `get_search_form()` li 추가 (`oksung-search-item`). 라벨은 시각 숨김(스크린리더 유지).
- **REST**: `GET /wp-json/oksung/v1/search-parts?q=…` → `[{id,title,type[],thumb,url}]` 최대 8건.
  - publish `part`만, 숨김 `part_type` `NOT IN` 제외.
  - Relevanssi 비활성 시 제목·본문·사양·유형명 검색으로 폴백하며, `lang=''`로 Polylang 언어 term 없는 part도 포함.
- **`assets/search.js`**: 모든 `.oksung-search input`에 부착. 200ms debounce → fetch → 드롭다운.
  - 썸네일 44px + 제목(매치 `<mark>` 하이라이트) + 유형 배지.
  - a11y: `aria-autocomplete=list`, `aria-expanded`, `role=listbox/option`, `aria-activedescendant`, ArrowUp/Down/Enter/Esc, blur 시 닫기.
  - race 방지: 응답 seq 체크.
- **CSS**: `oksung-search-suggest` 절대위치 드롭다운, 디자인 토큰 사용, nav 내 컴팩트(38px) 사이즈.

## 참고

- Polylang: 언어별 nav location(`polylang.nav_menus.{theme}.{location}.{lang}`)에 메뉴 할당 필요 — 미할당 시 프론트 메뉴 빈 ul. 현재 `oksung-child.primary.ko/en = 23` 설정됨.

## 테스트

`tests/t22.sh` — 헤더 폼, JS/CSS enqueue, REST 스키마·숨김유형·draft 제외, mark/키보드/a11y. 9/9.
