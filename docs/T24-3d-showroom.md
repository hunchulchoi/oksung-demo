# T24 — 3D 인터랙티브 쇼룸 리빌드

레퍼런스 정적 데모(`bag-parts-showroom/dist/index.html`)를 front-page로 포팅, 샘플 데이터 대신 실제 `part`/`part_type` 데이터 연동.

## 구조

- **히어로**: `<model-viewer>` + `assets/vendor/backpack.glb` (Quaternius, CC0). 핫스팟 6개 = 고정 3D 좌표(`data-position`/`data-normal`) × `part_type` term 매핑(슬러그 후보 배열, 첫 매칭 term). term 없거나 숨김이면 핫스팟 미렌더.
- **폴백**: `.showroom-fallback`(기존 `template-parts/bag-map.php` 2D 맵)은 `hidden`으로 항상 렌더 — noscript는 `<style>`로 강제 표시, JS는 model-viewer `error`/`customElements` 미등록 시 `hidden` 해제.
- **카탈로그**: 사이드바(유형별 필터, 부모 term 그룹 라벨, 카탈로그 기준 실제 개수) + 툴바(검색/재질/규격/색상 — products에서 unique 수집) + 카드 그리드 + 상세 드로어(스펙 전체, permalink, `/inquiry/?part={slug}`).
- **데이터**: `oksung-showroom-data` 인라인 JSON (`JSON_HEX_TAG` 등으로 `</script>` 탈출 방지). publish part만, `is_visible=0` term 보유 part 제외(`tax_query NOT IN` — 숨김 유형 하나라도 있으면 제외, 보수적 의도).
- **스크립트**: `showroom.js` — innerHTML 삽입 전 `esc()` 이스케이프, `safeHex` swatch 검증, `aria-pressed` 핫스팟 동기화, drawer `aria-hidden` 토글 + 포커스 복원, `prefers-reduced-motion` 시 auto-rotate 해제.
- **enqueue**: front-page에서만 `model-viewer.min.js`(type=module, `script_loader_tag`로 속성만 주입) + `showroom.js`.

## 리뷰 반영 사항

- 카운트를 term->count → 필터된 products 기준 재집계 (숨김 유형 part 제외분 반영)
- 부모 term 숨김 시 그룹 라벨 '기타 부품', 0건 카테고리 사이드바 미노출
- WebGL 실패 시 폴백 경로 (noscript 외 DOM에도 fallback 존재)
- `get_bloginfo('name')` escaping, `script_loader_tag` 전체 태그 교체 → 속성 주입

## 테스트

- `t6.sh`: `oksung-notice` 고지 → `<model-viewer>` 체크로 교체, `/type/` 링크 → 카탈로그 id 체크. noscript 폴백 덕에 기존 2D 맵 검증(핫스팟 %좌표, aria-label, 숨김/draft 비노출) 유지.
- `t17.sh`: 홈 한국어 마커 '부품 유형' → '부품 카테고리', spec 검증을 specs 보유 part 탐색으로 완화.
- t6/t9/t17/t18/t22/t23/smoke 전부 PASS.
