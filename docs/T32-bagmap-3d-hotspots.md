# T32 — 3D 핫스팟 bag_map 연동 (issue #32 재정의)

## 배경

issue #32 원문: "계획 정적 가방+bag_map 핫스팟, 3D 제외. 정적 이미지+% 좌표로 교체".
클라이언트가 3D model-viewer 방향을 직접 확정했으므로 스코프 재정의:
**3D 유지 + 핫스팟을 bag_map/part 데이터로 연결**한다.

## 설계

3D 지오메트리(좌표·법선)는 GLB 모델에 종속 → 코드에서 슬롯으로 관리.
관리자는 bag_map 핫스팟 행에 슬롯을 지정해 어떤 부품이 3D 마커로 노출될지 결정.

### 슬롯 (inc/fields.php `oksung_bag_map_slots()`)

| slot | badge | 위치 |
|------|-------|------|
| handle | 01 / HANDLE | 상단 핸들 |
| zipper | 02 / ZIPPER PULL | 전면 지퍼 |
| buckle | 03 / BUCKLE | 좌측 버클 (법선 회전) |
| ring | 04 / RING | 우측 링 (법선 회전) |
| hook | 05 / KEY HOOK | 하단 후크 |
| frame | 06 / FRAME | 내부 프레임 |
| strap | 07 / STRAP | 숄더 스트랩 |

### 데이터 흐름

```
bag_map.hotspots[] (label, part_id, x,y,w,h, slot)
  ├─ slot=''    → 2D 폴백(bag-map.php)만 렌더 (기존과 동일)
  └─ slot=지정  → 3D 마커 = 슬롯 지오메트리 + part 데이터
                   (title=label, copy=part excerpt, count=term 집계,
                    url=part permalink → 선택 패널 "자세히 보기")
```

- 슬롯 지정 행이 하나도 없으면 레거시 slug 매칭 폴백 (기존 6슬롯 동작)
- `save_post_bag_map` → `oksung_flush_showroom_payload()` (전 언어 transient 삭제)

## 변경 파일

- `inc/fields.php` — hotspots 스키마/새니타이저에 `slot` 추가, 슬롯 정의 함수, 관리자 select 컬럼, `hs_slot[]` 저장
- `inc/showroom-payload.php` — bag_map 슬롯 행 우선 빌드 + 레거시 폴백, `url` 필드
- `front-page.php` — 마커 `data-url`, 선택 패널 `#hotspotDetail` 링크
- `assets/showroom.js` — `chooseHotspot`/폴백 클릭 시 상세 링크 갱신
- `style.css` — `.hotspot-detail` 스타일
- `functions.php` — `save_post_bag_map` 플러시 훅

## 테스트

`tests/t32.sh` — 10 checks: 슬롯 스키마, 3D 마커 data-url=part permalink, 슬롯 지오메트리, 관리자 라벨 반영, 상세 링크, 폴백 앵커, 플러시 훅, 관리자 컬럼.

## 한계

- 3D 슬롯은 모델 지오메트리상 7개 고정 — 유형이 더 늘어나면 슬롯 정의 추가 필요 (코드 변경)
- `strap` 슬롯 좌표는 근사치 — 실제 모델 기준 미세조정 가능
