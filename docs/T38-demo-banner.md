# T38 — 데모 안내 배너 (BAGSHOW-38)

## 변경

- `functions.php`: `wp_body_open` 훅으로 전 페이지 상단에 `<p class="oksung-demo-banner" role="note">` 출력
- `style.css`: `.oksung-demo-banner` — 라임 액센트(`--oksung-accent-lime`) 슬림 바, 중앙 정렬
- `inc/i18n-map.php`: 배너 문구 `쇼룸 데모 사이트입니다 — 실제 주문·결제는 지원하지 않습니다.` en/ja/zh-cn 번역 추가
- 푸터 `oksung-footer-notice` 기존 문구 유지 (`oksung_page_url('inquiry')` 적용됨)

## 테스트

`tests/t38.sh` — 7 checks: 4개 언어 배너 렌더/번역, 푸터 유지, 스타일/번역맵 존재.
