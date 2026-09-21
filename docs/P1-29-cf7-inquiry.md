# Plane P1 #29 — 문의 폼 CF7 렌더링 복구

## 장애

운영 `/inquiry/?part=wh-01`에서 `[contact-form-7 id="113"]` shortcode 원문이 노출됐다. 운영 WordPress 볼륨에 Contact Form 7 플러그인 파일이 없었고, 플러그인을 설치한 뒤에는 최신 CF7의 `wpcf7_form_tag` 필터 인자 변경으로 `part-name` 사전입력이 동작하지 않았다.

## 변경

- 운영 WordPress에 공식 Contact Form 7 플러그인을 설치하고 활성화했다.
- shortcode 등록 여부를 확인한 뒤 폼을 렌더링하며, 비활성 상태에서는 사용자용 준비 문구를 출력한다.
- 폼 ID를 `absint()`로 정규화한다.
- CF7 구버전의 객체형 태그와 6.1+의 배열형 태그를 모두 지원한다.
- `raw_values`, `values`, `labels`를 함께 설정해 `?part=` 값을 `part-name`에 사전입력한다.
- 공개 데모 제출을 브라우저에서 차단하고 접근 가능한 상태 토스트로 미발송 사실을 안내한다.
- `OKSUNG_DEMO_MODE=1`일 때 CF7 서버 필터에서도 메일 발송을 건너뛰어 우회 제출을 막는다.
- `tests/p1-29.sh`에서 shortcode 원문 부재, 폼 렌더링, 사전입력, 토스트와 이중 발송 차단을 검증한다.

이 사이트는 실제 고객 메일을 발송하지 않는 공개 위시켓 데모다. 제출 시 「현재 데모 버전으로 실제 문의 메일은 발송되지 않습니다.」 토스트만 표시하며 입력값은 유지한다. 실제 운영 전환 시 `OKSUNG_DEMO_MODE=0`으로 설정하고 인증·TLS를 지원하는 SMTP 구성을 별도로 적용해야 한다.

## 검증 기록

Red 상태에서 운영 페이지의 shortcode 원문 노출, 폼 미렌더링, 사전입력 실패를 재현했다. CF7 설치·활성화 후 shortcode 원문 부재와 폼 렌더링은 통과했으며, 최신 CF7 배열형 필터 호환 수정은 배포 후 최종 검증한다.

로컬 Docker 데몬이 실행 중이지 않아 로컬 통합 테스트는 실행하지 못했다. `bash -n tests/p1-29.sh`와 `git diff --check`는 통과했다.

## 운영 절차

Portainer는 `refs/heads/main`을 배포하고 Forgejo `refs/tags/*` push로 재배포된다. 검토된 커밋을 `main`에 반영한 뒤 배포 태그를 push하고 다음을 실행한다.

```bash
BASE_URL=https://oksung-new.devfor.link SKIP_SUBMIT=1 bash tests/p1-29.sh
BASE_URL=https://oksung-new.devfor.link bash tests/p1-29.sh
```
