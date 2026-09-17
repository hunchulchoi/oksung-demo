# T9 — 반응형·접근성

## 핫스팟 a11y

- 터치 영역 `min-width/height:44px` (WCAG 타깃)
- `.oksung-hotspot-label` 툴팁: hover/focus 시 노출 (aria-hidden, 시각 보조)
- **텍스트 대체**: 맵 아래 `.oksung-hotspot-list` — 동일 링크의 목록
  (모바일 미세 타깃·스크린리더 대체 경로)
- 가방 이미지 `alt="{맵 제목} 부품 위치도"`

## 포커스·대비

- `:focus-visible` 아웃라인 3px #1a6fd4 — 핫스팟/카드/유형/CTA
- hotspot dot: 흰 배경 + #1a1a1a 테두리, hover/focus 시 #e8b93d

## 반응형

- 카드 그리드 1/2/3열 (768/1024px), 가방 이미지 width 100%
- 핫스팟 % 좌표로 비율 유지

## 검증

`tests/t9.sh` 9/9 PASS
