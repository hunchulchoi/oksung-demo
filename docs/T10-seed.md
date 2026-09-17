# T10 — 시드 데이터 (샘플)

## 실행

```bash
docker compose exec -T -u root wpcli wp --allow-root eval-file /scripts/seed.php
```

멱등 — post_name/term slug 기준으로 존재 시 건너뜀.

## 내용

- 유형 7: 바스켓·핸들·버클·지퍼·스트랩·스터드(표시) + 내부부속(`is_visible=0` 숨김 샘플)
- part 21+: 유형별 4개(숨김 유형 1개), 색상 블록 PNG 대표 이미지 + specs(재질/크기/색상)
- bag_map 「기본 가방 맵」 1건: 이미지 + 핫스팟 4 (핸들/버클/지퍼/스트랩)
- 「제품」메뉴 → 최다 부품 유형 archive(`/type/basket/`)로 갱신됨

## 검증

`tests/t10.sh` 11/11 PASS — part ≥20, 유형 ≥6, 숨김 유형, specs/썸네일/유형 연결,
핫스팟 2-4, 홈 렌더·숨김 비노출
