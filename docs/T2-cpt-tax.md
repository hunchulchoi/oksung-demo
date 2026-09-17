# T2 — CPT / Taxonomy 등록

## `part` (inc/cpt.php)

- public, has_archive=false, rewrite `/part/{slug}`, menu_icon tag, position 20
- supports: title, thumbnail, editor — show_in_rest
- 라벨: 부품

## `bag_map` (inc/cpt.php)

- public=false, show_ui+show_in_menu, supports title만, menu_icon location, position 21
- 핫스팟 좌표는 part가 아닌 bag_map에만 (ACF는 T3)
- 라벨: 가방 맵

## `part_type` (inc/taxonomies.php)

- hierarchical, rewrite `/type/{slug}`, show_in_rest, 라벨: 부품 유형
- term meta `is_visible` (boolean, single, default true, show_in_rest)
- Admin: 추가/편집 폼 체크박스 「프론트에 표시」+ 목록 「표시」 컬럼
- 폼 미제출 생성(wp-cli·REST·임포트)은 meta 미변경 — `oksung_is_visible_present` 플래그로 구분
- 헬퍼 `oksung_hidden_part_type_ids()` — 프론트 tax_query 제외용 (T5/T6에서 사용)

## 검증

`tests/t2.sh` 16/16 PASS — CPT 2종, tax, 라벨, supports, rewrite(/part·/type 200), is_visible meta
