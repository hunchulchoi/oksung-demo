# T19 — front-page redesign (Supanova)

## 목표

가방 부품 디지털 쇼룸 홈을 구조 유지한 채 프리미엄 UI로 업그레이드.

## 진단 → 조치

| 이슈 | 조치 |
|------|------|
| 기본 폰트 | Pretendard + Outfit(브랜드) CDN enqueue |
| 플랫 팔레트 | `--oksung-*` 토큰, 황동 악센트 1개 |
| 약한 히어로 | 비대칭 split: copy + bag-map visual |
| 동일 칩 레이아웃 | 유형 → horizontal scroll strip |
| CTA 약함 | 다크 밴드 + scale hover/active |
| KO 줄바꿈 | `word-break: keep-all` |
| 정적 UI | IntersectionObserver reveal + grain |

## 파일

- `style.css` — 토큰·히어로·CTA·모션
- `functions.php` — Pretendard/Outfit/front.js enqueue
- `front-page.php` — hero-copy / hero-visual 래퍼 (섹션 클래스 유지)
- `assets/front.js` — scroll reveal
- `inc/i18n.php` — eyebrow 문자열 등록
- `tests/t19.sh`

## 검증

`tests/t19.sh` 10/10 PASS. T6/T9 회귀 유지(클래스·44px·outline).
