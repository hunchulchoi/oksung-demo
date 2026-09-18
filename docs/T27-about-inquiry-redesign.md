# T27 — 회사 소개(/about) 및 문의(/inquiry) 인더스트리얼 벤토 그리드 리디자인

## 1. 작업 개요
- **목적**: 옥성공업 공식 웹사이트(oksung.co)에서 수집한 베트남 빈증 공장(10,000㎡) 실사, 내부 생산 라인, 5축 CNC 설비, 친환경 인증(bluesign®, GRS) 자산을 기반으로 회사소개와 문의 페이지를 모던 인더스트리얼 스타일로 전면 개편.
- **적용 디자인 가이드**: `supanova-redesign-engine` 가이드 준수 (Pretendard 폰트 시스템, `word-break: keep-all`, `text-wrap: balance`, 벤토 그리드, tactile hover/active 피드백).

---

## 2. 세부 변경 사항

### A. 실사 미디어 에셋 확보 (`wp-content/themes/oksung-child/assets/company/`)
- `factory-exterior.jpg`: 베트남 빈증 송탄3 10,000㎡ 스마트 팩토리 전경
- `factory-interior.jpg`: 공장 내부 시트 압출 및 사출 라인 실사
- `machine-facility.jpg`: 5축 CNC 정밀 가공 라인 설비 실물
- `cert-grs.jpg`: GRS(Global Recycled Standard) 공식 인증서 (CU 1254163)
- `cert-bluesign.jpg`: bluesign® SYSTEM 파트너 인증 로고
- `brand-clients.jpg`: 글로벌 고객사(Osprey, IKEA, Under Armour 등) 레퍼런스 배너

### B. 회사소개 페이지 (`page-about.php`)
1. **공장 히어로 (`.oksung-about-hero`)**:
   - `factory-exterior.jpg` 실사 풀블리드 비주얼 및 다크 그라디언트 오버레이
   - `Since 1971 · 50+ Years Manufacturing Heritage` 배지 및 법인명 타이틀
   - 한국 본사(안양 R&D)와 베트남 스마트 공장을 잇는 글로벌 SCM 리드문
2. **신뢰도 지표 바 (`.oksung-metric-bar`)**:
   - `1971년`(창립 및 53년 업력), `10,000㎡`(베트남 거점), `396+`(자체 규격 금형), `bluesign® & GRS`(글로벌 친환경 인증)
3. **인프라 벤토 그리드 (`.oksung-about-bento`)**:
   - 대형 카드: `factory-interior.jpg` + 원소재 압출~진공성형~사출~직수출 One-stop 체제
   - 소형 카드 1: `machine-facility.jpg` + 5축 CNC 정밀 가공 설비 (±0.02mm 오차 관리)
   - 소형 카드 2: `cert-grs.jpg` + GRS 친환경 인증 (재생 플라스틱 공식 취급)
4. **연혁 타임라인 & 글로벌 파트너스**:
   - 1971년 창립 ~ 2024년 GRS 인증 연혁 타임라인
   - Osprey, IKEA, Under Armour, Yamaha, Cole Haan, USWE 배지
5. **하단 CTA 섹션**:
   - 신규 금형 설계 및 대량 공급 문의 버튼 → `/inquiry/` 연결

### C. 문의 페이지 (`page-inquiry.php`)
1. **모던 2컬럼 스플릿 그리드 (`.oksung-inquiry-grid`)**:
   - **좌측 정보 컬럼 (`.oksung-inquiry-info`)**:
     - 한국 본사 (R&D / 영업 총괄): 안양시 주소, 전화번호, 이메일, 업무 범위
     - 옥성비나 스마트 팩토리 카드: `factory-exterior.jpg` 미니 비주얼 + 빈증 송탄3 10,000㎡ 공장 및 보유 설비 라인 안내
     - 상담 팁 & 가이드: 샘플 요청 부품 코드 안내 및 24시간 내 엔지니어 배정 안내
   - **우측 폼 컬럼 (`.oksung-inquiry-form-card`)**:
     - Contact Form 7 폼 컨테이너를 프리미엄 카드 형태로 패키징
     - `?part=` 파라미터 프리필 및 Mailpit 메일 발송 기능 100% 호환 보존
     - 모던 폼 스타일링: 전폭 인풋, Pretendard 폰트, 포커스 링, 다크 액션 버튼

---

## 3. 테스트 검증
- `tests/t27.sh`: **11/11 PASS (신규 AC 검증 완료)**
- `tests/t26.sh`: **15/15 PASS (언어 전환, 실데이터 텍스트 회귀 없음)**
- `tests/t7.sh`: **10/10 PASS (CF7, ?part= 프리필, Mailpit 메일 수신 회귀 없음)**
- `tests/smoke.sh`: **6/6 PASS**
