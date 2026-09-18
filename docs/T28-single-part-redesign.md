# T28 — 제품 상세 페이지 테크니컬 카탈로그 스플릿 리디자인

## 변경 사항

### `single-part.php` — 테크니컬 카탈로그 스플릿 레이아웃

기존 단순 수직 나열 구조를 **좌우 스플릿 레이아웃(Technical Catalog Split)** 으로 전면 리뉴얼.

#### 구조

```
+------------------------------------+------------------------------------+
| 좌측: 비주얼 미디어 패널            | 우측: 테크니컬 사양 패널 (Sticky)    |
| - 메인 이미지 뷰어 (1:1, 호버 줌)  | - 카테고리 배지 + SKU 코드           |
| - 갤러리 썸네일 스트립              | - 제품 타이틀 (H1)                   |
|                                    | - 스펙 테이블 (조건부 렌더링)         |
|                                    | - 상세 설명 (조건부 렌더링)           |
|                                    | - 견적 문의 CTA 버튼                 |
|                                    | - B2B 신뢰도 배지 (OEM/ODM, GRS)    |
+------------------------------------+------------------------------------+
```

#### 주요 컴포넌트

| 클래스 | 역할 |
|--------|------|
| `.oksung-breadcrumb` | 홈 > 카탈로그 > 카테고리 > 제품명 경로 |
| `.oksung-part-split` | 2열 CSS Grid 컨테이너 (1fr 1fr) |
| `.oksung-part-media-pane` | 좌측: 메인 이미지 + 갤러리 (sticky) |
| `.oksung-part-info-pane` | 우측: 스펙/CTA/배지 (sticky) |
| `.oksung-part-badge` | 카테고리 택소노미 배지 |
| `.oksung-part-sku` | SKU 코드 (post_name) |
| `.oksung-part-action` | CTA 버튼 래퍼 |
| `.oksung-part-trust` | B2B 신뢰도 보증 영역 |

### 후방호환성

- `tests/t4.sh` **10/10 PASS** — 기존 기능(대표이미지 우선순위, 갤러리 렌더, specs 부재 시 숨김, CTA 링크, 커스텀/기본 문구) 100% 보존
- 기존 CSS 클래스(`oksung-part`, `oksung-part-title`, `oksung-part-main`, `oksung-part-gallery`, `oksung-specs`, `oksung-inquiry-cta`, `oksung-no-image`, `oksung-part-desc`) 모두 유지

### 반응형

- `768px` 이하: 1열 스택, sticky 해제, 이미지 비율 4:3으로 전환

## 테스트 결과

- `tests/t4.sh`: 10/10 PASS ✅
- `tests/t28.sh`: 8/8 PASS ✅

## 커밋 이력

| 커밋 | 메시지 |
|------|--------|
| `31805f9` | `test: 제품 상세 페이지 테크니컬 리디자인 검증 테스트(t28.sh) 추가` |
| `860d88d` | `feat: 제품 상세 페이지 테크니컬 카탈로그 스플릿 레이아웃 구현` |
