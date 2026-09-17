# T8 — 네비·푸터

## 메뉴

- WP 메뉴 「주 메뉴」 → `primary` location (GP 기본 위치, 관리자가 교체 가능)
- 4개 항목: 쇼룸 `/`, 제품 `/` (※ 시드 후 첫 visible 유형 archive로 갱신 예정),
  회사 소개 `/about/`, 문의 `/inquiry/`
- 모바일: GP `menu-toggle` 햄버거 — child 추가 작업 없음

## 푸터

- `generate_copyright` 필터로 `.oksung-footer-notice` 고지 추가
  (쇼룸 안내 + 주문·결제 미제공 + 문의 링크)
- Customize → Copyright 문구는 GP 기본 기능으로 교체 가능

## 검증

`tests/t8.sh` 8/8 PASS — 메뉴 존재·≤4·primary 할당, 링크, menu-toggle, 고지
