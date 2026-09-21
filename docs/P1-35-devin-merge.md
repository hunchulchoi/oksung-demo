# P1 #35 — Devin 브랜치 전체 통합과 배포 URL 복구

## 변경

- `feat/mint-color-harmonization`의 전체 이력을 `main`에 병합했다.
- `bag_map` 핫스팟에 3D 슬롯을 추가해, 지정된 공개 부품을 3D 마커와 상세 페이지 링크에 연결했다.
- 슬롯이 없는 기존 데이터는 기존 slug 기반 마커로 계속 렌더한다.
- 메뉴, 쇼룸 페이로드, 카탈로그의 내부 링크를 상대경로로 저장·출력해 배포 도메인에서 `localhost:8091`로 이동하지 않게 했다.
- 기존 3D 모델 로딩 타임아웃 폴백, Polylang 캐시 가드, Mailpit 제거를 보존했다.

## 검증

- `tests/t31.sh`, `tests/t32.sh`, `tests/t33.sh` 통과
- `node --check wp-content/themes/oksung-child/assets/showroom.js` 통과
- `docker compose config --quiet` 통과
- `tests/t34.sh`, `tests/t35.sh`는 로컬 Docker WordPress 런타임이 없어 런타임 fixture 검증을 수행하지 못했다. 소스 기반 항목은 통과했다.

## 배포

- 병합 커밋: `56b51f1`
- 배포 태그: `deploy-devin-merge-56b51f1`
- Portainer에서 해당 태그 또는 최신 `main` 이미지를 pull한 뒤 재배포한다.
