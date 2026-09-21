# issue #33 — 제품 목록 접근성 + 더보기 버튼

## 문제

396개 제품 목록이 IntersectionObserver sentinel로만 추가 로드 — sentinel은 `aria-hidden`이라 키보드/보조기기 사용자가 다음 배치를 트리거할 방법이 없었음.

## 변경

| 항목 | 내용 |
|------|------|
| 더 보기 버튼 | `#loadMore` — 클릭 시 `renderBatch()` (24개), 남은 개수 표시, 전부 렌더 시 자동 숨김. sentinel 자동 로드와 병행 |
| 그리드 시맨틱 | `#grid` `role="list"` + 카드 `role="listitem"` 래퍼 — SR이 항목 개수/위치 안내 |
| 결과 개수 | `#resultCount` `aria-live="polite"` — 필터 변경 시 개수 자동 낭독 |
| 드로어 포커스 트랩 | `aria-modal` 다이얼로그에서 Tab/Shift+Tab이 드로어 내부 순환, 포커스 이탈 시 첫 요소로 복귀 |

## 파일

- `template-parts/catalog.php` — loadMore 버튼, role=list, aria-live
- `assets/showroom.js` — updateLoadMore(), listitem 래퍼, Tab 트랩, 클릭 바인딩
- `inc/i18n.php` + `inc/i18n-map.php` — `더 보기` / `더 보기 (남은 %d개)` × en/ja/zh-cn
- `style.css` — `.load-more` 스타일

## 테스트

`tests/t-issue33-catalog.sh` — 9 checks.
