# T4 — single-part 템플릿

## 파일

- `single-part.php` — 부품 상세
- `template-parts/part-card.php` — 카드 (T5 그리드·검색 결과용)

## 렌더 규칙

- 메인 이미지: Featured Image → `gallery[0]` → `.oksung-no-image` 플레이스홀더
- 갤러리: `gallery` meta 있을 때만 `<ul.oksung-part-gallery>` (96px 썸네일)
- 스펙: `specs` 비어있으면 `.oksung-specs` 섹션 자체 미출력
- 본문(editor) 있을 때만 `.oksung-part-desc`
- CTA: `inquiry_label` (기본 「이 부품 문의」) → `/inquiry/?part={post_name}`

## 검증

`tests/t4.sh` 10/10 PASS — 3분기(대표/갤러리첫장/플레이스홀더), specs 숨김,
커스텀·기본 CTA, 프리필 링크
