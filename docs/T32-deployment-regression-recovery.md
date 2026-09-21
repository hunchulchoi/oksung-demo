# T32 배포 누락 회귀 복구

## 증상

- 운영 홈 쇼룸에서 3D 모델 로딩 오버레이와 스피너가 보이지 않았다.
- 헤더에서 현재 페이지를 유지하는 언어 선택기가 렌더링되지 않았다.

## 원인

`main`과 `feat/mint-color-harmonization`이 `952f31d` 이후 분기된 상태에서 문의 폼 수정 커밋만 `main`에 반영됐다. 그 결과 쇼룸 로딩 UI, 다국어 제품 카탈로그, 라임 색상 조화와 관련된 선행 커밋 12개가 운영 배포에서 빠졌다.

언어 선택기 렌더러 자체는 `main`에 남아 있었지만, 운영 HTML에는 선택기가 없었다. Polylang 활성화 및 언어 등록 상태를 배포 후 함께 검증한다.

## 변경 사항

- 누락된 기능 커밋 12개를 현재 `main` 위에 순서대로 통합했다.
- 기존 Portainer 배포 테스트와 라임 색상 테스트의 파일 번호 충돌을 분리했다.
- `tests/t32.sh`에 헤더 언어 선택기와 쇼룸 로딩 UI 보존 회귀 테스트를 추가했다.
- 쇼룸 로딩 마크업, 스피너 스타일, 모델 `load` 완료 처리, GLB preload를 복원했다.
- 모델 엘리먼트 누락 또는 12초 동안 `load`/`error`가 오지 않는 경우 2D 폴백으로 전환한다.
- 제품 카탈로그의 en/ja/zh-cn 번역과 언어별 쇼룸 페이로드 캐시 처리를 복원했다.
- Polylang 언어 목록이 비어 있거나 `false`인 경우 PHP 경고 없이 처리하고, 캐시 무효화는 알려진 4개 언어를 항상 포함한다.
- Polylang이 저장한 이전 `localhost:8091` URL은 현재 공개 도메인과 다르면 버리고, 현재 페이지의 공개 도메인 경로로 다시 만든다.
- Sablier/프록시가 프런트 요청의 `Host`를 내부 `localhost:8091`로 바꾸는 경우에도 `X-Forwarded-Host`의 공개 도메인을 WordPress URL 기준으로 사용한다.

## 검증

- `tests/t32.sh`: 통합 전 쇼룸 로딩 관련 4개 검증 실패, 통합 후 전체 통과
- `node --check wp-content/themes/oksung-child/assets/showroom.js`
- `docker compose config --quiet`
- `git diff --check`
- Cursor/Agy 리뷰에서 확인된 3D 무한 로딩과 Polylang 빈 반환값 위험을 보완했다.
- 운영 배포 후 홈 HTML에서 `showroom-loading`, `oksung-lang-select`를 재확인한다.
- 운영에서 누락된 Polylang 플러그인을 설치·활성화해 ko/en/ja/zh-cn 언어 목록을 복구했다.

## 추적

- Plane #35 `[mvp개발][P1] 배포 누락으로 쇼룸 로딩·언어 선택기 소실`
