# T6 — front-page 핫스팟

## 파일

- `front-page.php` — 히어로 + 안내문 + bag-map + 유형 미리보기 + 문의 CTA
- `template-parts/bag-map.php` — 게시된 bag_map 1건 렌더

## 규칙

- 맵 선택: `oksung_default_bag_map()` — 최신 publish bag_map 1건
- 핫스팟: `position:absolute; left/top/width/height %` — 이미지와 동일 비율
- `aria-label` = `label` (비면 part 제목), 링크 = part permalink
- 렌더 조건 `oksung_part_is_public_visible()`: part publish + 숨김 유형 미포함
- 터치 영역: min 32px, `:focus`/`:hover` 시 dot 강조
- 안내문: 「주문·결제·3D 뷰어 미제공」 고지 (`.oksung-notice`)
- 유형 미리보기: `hide_empty` + `exclude=oksung_hidden_part_type_ids()`

## 검증

`tests/t6.sh` 10/10 PASS — % 좌표, aria-label, 링크, 숨김/draft 비노출, 안내문, 유형 목록
