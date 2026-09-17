# T5 — taxonomy-part_type 템플릿

## 파일

- `taxonomy-part_type.php` — 유형명·설명 + 부품 카드 그리드 + 페이지네이션

## 규칙

- URL `/type/{slug}`, 카드는 `template-parts/part-card.php` → `/part/{slug}`
- `is_visible=false` 유형 archive는 `template_redirect`에서 404
  (`set_404()` + `status_header(404)`)
- 숨김 유형의 part 단독 상세는 접근 유지 — Admin·기존 연결 보존 정책상
  목록/네비/홈/핫스팟에서만 제외
- 그리드: mobile 1열 / tablet 2열 / desktop 3열 (개발문서 §8)

## 검증

`tests/t5.sh` 7/7 PASS — 표시 유형 200+카드, 숨김 유형 404, 카드 링크
