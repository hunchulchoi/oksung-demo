# T30 — 언어 전환 select 드롭다운 구현 및 현재 페이지 유지

## 개요
네비게이션 헤더의 언어 전환 UI를 개별 링크 나열 방식에서 모던한 `<select>` 드롭다운 형태로 변경하고, 언어 전환 시 메인(홈)으로 강제 이동하지 않고 현재 보고 있는 페이지(회사소개, 문의, 제품, 부품 상세 등)의 해당 언어 번역 페이지 URL을 그대로 유지하도록 개선하였습니다.

## 주요 변경 사항

### 1. `inc/i18n.php`
- `oksung_get_language_switcher_urls()` 헬퍼 함수 구현:
  - `pll_the_languages([ 'raw' => 1 ])`를 통해 현재 페이지의 각 언어별 번역 URL을 조회
  - 번역 포스트가 등록된 페이지(`/about/`, `/inquiry/`, `/products/`)는 해당 번역 페이지(예: `/en/about-en/`, `/ja/about-ja/` 등)로 연결
  - 번역 포스트가 없는 CPT(`/part/{slug}/` 등)의 경우에도 현재의 clean path를 유지(예: `/en/part/{slug}/`)하여 메인 페이지로 튕기지 않도록 방지
- `wp_nav_menu_items` 필터 개선:
  - 기존 4개의 개별 `<li>` 태그 대신 단일 `li.menu-item.lang-item.lang-select-item` 내에 `<select class="oksung-lang-select">` 형태로 렌더링
  - 현재 선택된 언어의 국기 아이콘(`.lang-flag`)을 select 좌측에 함께 배치
  - `onchange="if(this.value){location.href=this.value;}"` 인라인 이벤트로 선택 즉시 부드럽게 이동

### 2. `front-page.php`
- 쇼룸 핫스팟 리스트에 `aria-label="<?php echo esc_attr( oksung_t( '부품 카테고리' ) ); ?>"` 부여하여 접근성 향상 및 테스트 호환성 확보

### 3. `style.css`
- `.main-navigation .lang-select-item`, `.oksung-lang-wrapper`, `.oksung-lang-select` 스타일링:
  - 인더스트리얼 테마에 어울리는 깔끔한 드롭다운 UI, 커스텀 SVG 화살표, hover/focus 액센트 링
  - 모바일 뷰포트(768px 이하)에서도 깔끔하게 정렬되도록 반응형 지원

## 테스트 결과
- `tests/t30.sh`: 6/6 PASS ✅
- `tests/t17.sh`: 15/15 PASS ✅
- `tests/t26.sh`: 16/16 PASS ✅
- 회귀 검증 (`t4.sh`, `t28.sh`, `t29.sh`): 25/25 ALL PASS ✅
