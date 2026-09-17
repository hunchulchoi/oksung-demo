# T7 — About / Inquiry + CF7

## 파일·리소스

- `page-about.php`, `page-inquiry.php` — 슬러그 `about`/`inquiry` 페이지에 자동 적용
- `inc/mail.php` — 로컬 SMTP(mailpit), wp_mail_from 교정, `?part=` 처리
- CF7 폼 「부품 문의」(id 113): your-name*/your-email*/part-name/your-message*

## `?part=` 충돌 처리

`part`는 CPT 공개 query var → `/inquiry/?part=x`가 부품 쿼리로 해석되어 404.
`request` 필터에서 path=inquiry일 때 `part`/`post_type`/`name` 해제,
`wpcf7_form_tag` 필터로 part-name 필드에 slug 프리필.

## 메일

- 로컬: mailpit 컨테이너 (compose, UI :8025) — `WP_ENVIRONMENT_TYPE=local`일 때만 SMTP 전환
- `wp_mail_from`: `no-reply@{site-host}` (localhost → .localdomain 보정 — PHPMailer 검증 통과)
- 폼 sender: `no-reply@localhost.localdomain`, Reply-To = 작성자 이메일
- 프로덕션: 호스트 메일 또는 SMTP 플러그인 (배포 체크리스트)

## 검증

`tests/t7.sh` 11/11 PASS — 페이지 200, 폼 필드, 프리필, REST 제출 mail_sent,
mailpit 실수신(본문에 part slug)
