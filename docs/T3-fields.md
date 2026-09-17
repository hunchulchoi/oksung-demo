# T3 — 부품·가방 맵 필드 (테마 내 meta UI)

## 결정: ACF Pro 대신 테마 meta UI

Repeater/Gallery는 ACF Pro 전용(라이선스 부재). 개발문서 §6 허용안인
「테마 내 meta UI」로 구현. meta 키는 ACF 명칭과 동일하게 유지해
향후 ACF Pro + acf-json 전환 가능.

## part meta (register_post_meta, show_in_rest)

| 키 | 타입 | 설명 |
|----|------|------|
| `gallery` | int[] (attachment IDs) | 상세 이미지. 대표는 Featured Image |
| `specs` | `{key,value}[]` | 스펙 행. 빈 배열이면 섹션 숨김 |
| `inquiry_label` | string | CTA 문구. 기본 「이 부품 문의」 |

## bag_map meta

| 키 | 타입 | 설명 |
|----|------|------|
| `bag_image` | int (attachment ID) | 가방 전체 이미지 |
| `hotspots` | `{label,part_id,x,y,w,h}[]` | 좌표·크기 %. part에 좌표 중복 없음 |

## Admin UI

- meta box: part「부품 정보」/ bag_map「가방 맵 설정」(normal/high)
- specs·hotspots: 행 추가/삭제 테이블, part 연결은 publish 부품 select
- gallery·bag_image: wp.media 피커 (assets/admin.js)
- 저장: nonce + autosave + edit_post capability 가드

## Getter (템플릿용)

```php
oksung_part_specs( $id );        // [ ['key'=>..,'value'=>..], ... ]
oksung_part_gallery_ids( $id );  // [ attachment_id, ... ]
oksung_bag_map( $id );           // [ 'bag_image'=>id, 'hotspots'=>[...] ]
```

## 검증

`tests/t3.sh` 10/10 PASS — meta 등록(rest), 저장 라운드트립, nonce 없이 차단
