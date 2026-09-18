# T26 — 헤더 언어 선택(국기) + 제품/회사소개 실데이터

## 언어 전환 (inc/i18n.php)
- `wp_nav_menu_items` 필터로 primary 메뉴에 `lang-item` li 추가.
- `pll_the_languages(['raw'=>1])`는 프론트에서 빈 배열 반환 → 수동 구성:
  `pll_languages_list` + `PLL()->model->languages->get($slug)`로 `flag_url`(Polylang 내장 국기 kr/us.png) + `pll_home_url($slug)` 링크. 현재 언어 `current-lang` 클래스 + 비활성 언어 반투명 스타일.

## 제품 페이지 (/products, page-products.php)
- slug `products` 자동 매핑 템플릿. part_type visible term을 부모 그룹(사출 부자재/내부 구조재)별 카드 그리드.
- 카드: 유형명 + 한줄설명(`docs/bag-parts-inventory.md` 기반 정적 맵) + 실시간 count + `/type/{slug}` 링크. 검색폼 포함.
- 네비 '제품' 메뉴 항목 → `/products/`로 변경 (기존 `/type/basket/`).

## 회사 소개 (/about)
- 조사자료(Plane 00번 페이지) 기반으로 재작성: 법인명·1971 창립·안양 본사·옥성비나(2002, 빈증 송탄3 10,000㎡)·연혁 타임라인·bluesign(2022)/GRS(2024) 인증·Osprey/IKEA/Under Armour 등 레퍼런스. 지어낸 정보 없음.

## 테스트
- `tests/t26.sh` 14/14 PASS. 주의: HTML을 eval 인자로 확장하면 `"`/`>` 문자가 셸 파싱을 깨뜨림 — mktemp 파일에 저장 후 grep 하는 방식 사용 (기존 테스트들의 잠재 함정).
