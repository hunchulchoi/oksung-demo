# T31 — 사이트 전체 및 헤더 라임색(Lime) 톤앤매너 조화

## 배경 및 목적
- 3D 쇼룸 및 제품 페이지의 핵심 시그니처 컬러인 애시드 라임(`--acid: #e5ff48` 계열)이 다른 서브페이지(회사소개, 문의, 제품 상세 등) 및 글로벌 헤더와 상이하여 전반적인 브랜드 톤앤매너 불일치 발생.
- 기존의 탁한 골드/황토색 및 녹색/민트색 계열 요소를 쇼룸의 네온 라임(#e5ff48) 및 WCAG 가독성을 고려한 딥 라임(#4d7c0f) 컬러 시스템으로 통합하여 프리미엄 테크니컬 기어 인더스트리얼 아이덴티티 확립.

## 주요 변경 사항

### 1. 전역 디자인 토큰 (`style.css`)
- `--oksung-accent-lime: #e5ff48;` (쇼룸 시그니처 네온 라임)
- `--oksung-accent: #4d7c0f;` (밝은 배경 텍스트 및 가독성 확보용 딥 라임)
- `--oksung-accent-light: #e5ff48;`
- `--oksung-accent-soft: rgba(229, 255, 72, 0.22);`
- `--oksung-accent-glow: rgba(229, 255, 72, 0.45);`

### 2. 글로벌 헤더 & 내비게이션
- `.site-header`: 상단 3px 라임 액센트 바(`border-top: 3px solid var(--oksung-accent-lime)`) 및 글래스모피즘 블러 효과.
- 활성 메뉴 인디케이터: `.current-menu-item > a::after`에 3px 라임 바 및 미세 라임 글로우(`box-shadow`) 적용.
- 검색 영역: 검색 인풋 포커스 시 라임 링(`box-shadow: 0 0 0 2px var(--oksung-accent-lime)`), 검색 버튼 호버 시 라임 반전.

### 3. 회사소개 (`/about/`)
- 히어로 실시간 가동 배지(`.oksung-tag-dot`): 펄스 애니메이션 라임 컬러 적용.
- 인프라 지표 카드(`.oksung-metric-item`): 마우스 호버 시 보더 라임 전환 및 라임 글로우 섀도우.
- 하단 맞춤 제작 상담 CTA 버튼: 호버 시 네온 라임 배경(`var(--oksung-accent-lime)`)과 다크 잉크 텍스트(`font-weight: 800`), 라임 글로우.

### 4. 문의 페이지 (`/inquiry/`)
- CF7 폼 인풋 및 텍스트에어리어: 포커스 시 라임 글로우 포커스 링(`box-shadow: 0 0 0 3px var(--oksung-accent-lime)`).
- 견적 문의 제출 버튼(`.oksung-inquiry-form input[type="submit"]`): 호버 시 네온 라임 배경 전환.

### 5. 제품 상세 (`single-part.php`) & 공통 배너
- 제품 카테고리 태그 배지(`.oksung-part-badge`): 라임 소프트 배경 + 라임 보더 라인.
- 상세 정보 패널 CTA 버튼(`.oksung-part-info-pane .oksung-inquiry-cta`): 네온 라임 호버 인터랙션.
- 공통 다크 CTA 밴드(`.oksung-inquiry-band`): 라임 글로우 방사형 그라디언트 및 버튼 라임 호버.

## 테스트 검증
- `tests/t31.sh`: 7/7 PASS ✅
  - 토큰 `--oksung-accent-lime` 및 `--oksung-accent` 정의 검증
  - 헤더 상단/인디케이터 라임색 스타일 검증
  - 헤더 검색 버튼 라임 호버 검증
  - 회사소개 지표/배지 라임색 적용 검증
  - 문의 페이지 폼/버튼 라임색 적용 검증
  - 제품 상세 배지/CTA 라임색 적용 검증
- 전수 회귀 테스트 (`t4.sh`, `t27.sh`, `t28.sh`, `t29.sh`, `t31.sh`): 44/44 PASS ✅
