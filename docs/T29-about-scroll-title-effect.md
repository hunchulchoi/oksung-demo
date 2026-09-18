# T29 — 회사소개 페이지 스크롤 타이틀 모션 효과

## 변경 사항

### 1. `page-about.php`
- 주요 섹션 타이틀 요소에 `oksung-scroll-title` 클래스 적용:
  - 히어로 타이틀 (`.oksung-about-title`)
  - 인프라 벤토 섹션 타이틀 (`.oksung-section-title`)
  - 연혁 섹션 타이틀 (`.oksung-section-title`)
  - 글로벌 파트너스 섹션 타이틀 (`.oksung-section-title`)
  - 하단 문의 CTA 섹션 타이틀 (`.oksung-about-cta-title`)
- 하단에 CSS Scroll-driven 미지원 브라우저 대응을 위한 `IntersectionObserver` 기반 점진적 향상(Progressive Enhancement) 폴백 스크립트 연결 (`.is-inview` 동적 토글)

### 2. `style.css`
- Modern Web Best Practice 기반 Scroll-driven animations 구현:
  - `@keyframes oksung-title-reveal`: 스크롤 뷰포트 진입에 따라 `opacity`, `transform(translateY, scale)`, `filter(blur)` 부드러운 전환
  - `@keyframes oksung-kicker-slide`: 섹션 키커 라벨의 자연스러운 슬라이드인 모션
  - `@supports ((animation-timeline: view()) and (animation-range: entry))`를 통한 네이티브 CSS 스크롤 타임라인 구동
  - 미지원 브라우저를 위한 fallback transition (`@supports not ...` & `.is-inview`)
  - `prefers-reduced-motion: no-preference` 미디어 쿼리를 통한 접근성 보장

## 테스트 결과
- `tests/t29.sh`: 7/7 PASS ✅
- 회귀 테스트 (`tests/t27.sh`, `tests/t4.sh`, `tests/t28.sh`): 30/30 PASS ✅
