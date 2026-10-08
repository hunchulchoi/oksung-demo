# T25 Traefik, Sablier, 외부 네트워크 및 Portainer 연동 명세

## 1. 개요
* 도메인: `oksung-new.devfor.link`
* Traefik v3 리버스 프록시 및 Sablier Scale-to-zero 연동
* 외부 공유 인프라 네트워크 연결 (`traefik_default`, `postgres_default`, `mariadb_default`, `minio_default`)
* Portainer Stack 변수 기반 환경 변수 구성 (`env_file` 의존성 제거)

## 2. 변경 내역

### 2.1 Traefik 라우팅 및 Sablier Scale-to-zero
* Traefik 라우터 라벨 설정:
  - `traefik.http.routers.oksung-demo.rule=Host(\`oksung-new.devfor.link\`)`
  - `traefik.http.routers.oksung-demo.entrypoints=web,websecure`
  - `traefik.http.routers.oksung-demo.tls=true`
  - `traefik.http.routers.oksung-demo.tls.certresolver=letsencrypt`
  - `traefik.http.routers.oksung-demo.middlewares=sablier-oksung-demo@file`
  - `traefik.docker.allownonrunning=true`
* Sablier 설정:
  - Traefik dynamic config(`dynamic.yml`)에 `sablier-oksung-demo` 플러그인 미들웨어 등록 (세션 1시간, Uptime Kuma 무시, wakeup-ko 테마).
  - `restart: "no"` 및 `healthcheck` 구성으로 Sablier 시작 완료 감지 지원.
  - 컨테이너 미실행(Exited) 상태에서 `https://oksung-new.devfor.link` 요청 시 자동 기동 및 트래픽 서빙 검증 완료.

### 2.2 네트워크 매핑
* `traefik`: 외부 네트워크 `traefik_default` 연결
* `postgres`: 외부 네트워크 `postgres_default` 연결
* `mariadb`: 외부 네트워크 `mariadb_default` 연결
* `minio`: 외부 네트워크 `minio_default` 연결

### 2.3 Portainer Stack 환경 변수
* `env_file: .env`를 사용하지 않고, 포테이너 Stack 변수(`WORDPRESS_DB_*`, `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `S3_*`, `AWS_*` 등)를 치환하여 동작하도록 구성.
* `WORDPRESS_CONFIG_EXTRA`는 `WP_URL`이 있으면 `WP_HOME`/`WP_SITEURL`을 해당 값으로 고정해 내부 헬스체크 Host의 캐시 오염을 차단한다. `WP_URL`이 없을 때만 `HTTP_X_FORWARDED_PROTO`와 `HTTP_X_FORWARDED_HOST` 기반 동적 URL로 폴백한다.
* 공식 WordPress 이미지는 볼륨에 기존 `wp-config.php`가 있으면 `WORDPRESS_CONFIG_EXTRA`를 다시 반영하지 않는다. 커스텀 엔트리포인트는 DB/URL/config 관련 환경값의 SHA-256 지문을 `/var/www/html/.oksung-wp-config.env.sha256`에 저장하고, 지문이 바뀌거나 최초 도입 시에만 기존 `wp-config.php`를 제거해 공식 엔트리포인트가 재생성하도록 한다. 동일 환경 재시작은 파일과 인증 salt를 유지한다.
* `wordpress`와 `wpcli` 서비스는 동일한 `WP_URL` 및 `WORDPRESS_CONFIG_EXTRA` YAML anchor를 사용하므로 `wp eval 'echo WP_HOME;'` 검증도 실제 웹 컨테이너와 동일하게 동작한다.
* demo 문의는 클라이언트 toast와 서버 `wpcf7_skip_mail`로 차단하므로 Mailpit 서비스와 포트 노출은 운영 Compose에서 제거했다.

## 3. Portainer Git 배포 이미지화 (2026-09-21)

### 3.1 문제
* Portainer Git Stack에서 상대경로 bind mount를 사용하면 Docker daemon 호스트 경로와 Portainer Git checkout 경로가 달라질 수 있음.
* Stack ID가 바뀔 때 `/data/compose/{stack-id}` 심볼릭 링크도 다시 맞춰야 하는 운영 의존성이 있었음.

### 3.2 수정
* WordPress와 WP-CLI를 각각 Dockerfile로 빌드하도록 변경함.
* GeneratePress 3.6.1 부모 테마와 Oksung 자식 테마를 WordPress 이미지에 포함하고 컨테이너 시작 시 `/var/www/html` 볼륨 안으로 동기화함.
* Relevanssi 4.28.3도 공식 ZIP과 SHA-256을 고정해 이미지에 포함하고, 시작 시 플러그인 볼륨에 동기화함. 테마가 자동 활성화 및 최초 인덱스 생성을 수행하며 비활성 상태에서는 네이티브 검색 폴백을 유지함.
* WP-CLI 스크립트는 WP-CLI 이미지의 `/scripts`에 포함함.
* Compose 서비스에는 레지스트리에 존재하지 않는 로컬 `image:` 이름을 지정하지 않아 Portainer의 pull 단계가 실패하지 않도록 함.
* 따라서 Portainer의 `Pull and redeploy` 시 Git checkout 경로와 Docker daemon 호스트 경로가 달라도 최신 코드가 이미지 빌드에 반영됨.

### 3.3 부모 테마 누락 장애 및 수정
* 증상: 자식 테마 `style.css`는 HTTP 200으로 제공됐지만 GeneratePress 부모 테마 파일이 404여서 WordPress가 구형 기본 레이아웃으로 폴백함.
* 원인: 영속 `wp_data` 볼륨에 GeneratePress가 없고 커스텀 이미지에도 자식 테마만 포함되어 있었음.
* 수정: Docker 빌드에서 공식 WordPress.org의 GeneratePress 3.6.1을 고정 설치하고, 시작 시 부모·자식 테마를 모두 볼륨에 동기화함.

### 3.4 Portainer 주의사항
* Stack 설정에서 Git pull 후 이미지 재빌드가 수행되도록 `Pull and redeploy`를 사용해야 함.
* 운영 변수에는 `S3_PUBLIC_URL=https://s3.devfor.link`, `WP_ENVIRONMENT_TYPE=production`을 명시할 것.
* 운영은 `WP_URL=https://oksung-new.devfor.link`, 개발은 해당 개발 도메인을 `WP_URL`로 지정한다. 이 변경은 재배포 시 지문 차이로 자동 반영되므로 수동 `wp-config.php` 삭제는 필요 없다.
* Cloudflare가 정적 에셋을 `max-age=14400`(4시간)으로 캐시한다. 테마 `Version`이나 에셋 `ver` 파라미터가 바뀌지 않으면 엣지/브라우저에 최대 4시간 옛 파일이 남을 수 있으니, 배포 후 바로 확인이 필요하면 CF 캐시 퍼지 또는 버전 범프를 사용한다.

## 4. CD — 태그 push 시 자동 리빌드 (2026-09-28)

```
git tag vX.Y.Z && git push origin vX.Y.Z
  → Forgejo repo webhook (id 1, events=push, branch_filter=`refs/tags/*`)
  → POST https://portainer.devfor.link/api/stacks/webhooks/<uuid>
  → Portainer stack 14 auto-update: git pull + build + redeploy
```

* 스택은 `refs/heads/main`을 추적 — 태그는 트리거일 뿐 배포 대상은 main HEAD.
* **2026-09-28 변경**: `AutoUpdate.ForceUpdate=true` + `ForcePullImage=true`.
  이전에는 커밋 해시가 같으면 재배포를 스킵해 이미 배포된 커밋에 태그만
  붙이면 아무 일도 안 일어났다(됐다 안됐다 원인). 이제 태그 push는
  항상 리빌드를 발생시킨다.
* 커밋만 push하면 배포되지 않는다 — 커밋+태그 순서가 릴리스 표준 절차.
* webhook URL의 `<uuid>`는 인증 없는 트리거 엔드포인트 — 외부 노출 금지.
* 수동 재배포: Portainer UI → Stacks → oksung-demo → Pull and redeploy.
* 주의: Portainer `POST /api/stacks/{id}/git`은 body의 `env`를 통째로
  교체한다. API로 git 설정 변경 시 기존 `Env`를 GET해 그대로 포함할 것.

### 4.1 end-to-end 검증 + CF 터널 장애 복구 (2026-10-08)

태그 `deploy-verify-trigger-c84ca9a` push로 전체 경로를 검증했다.

* webhook 발화 확인: stack 14 상태가 push 수 초 내에 updating(3)으로 전이,
  `ConfigHash`가 `91c6a48` → `c84ca9a`(main HEAD)로 갱신, 컨테이너 재생성
  (wordpress/wpcli created 13:11:55) 후 status 1 복귀. 약 90초 소요.
* 검증 중 발견한 별개 장애 — 사이트가 CF 530을 반환:
  - `~/.cloudflared/config.yml` ingress에 `oksung-new.devfor.link` 규칙이
    없었고(백업에도 없음 — 최초 등록 누락으로 추정), devfor.link zone에
    DNS 레코드 자체도 없었다.
  - 복구: config.yml에 `oksung-new.devfor.link → https://localhost:443`
    (noTLSVerify) ingress 추가 + `docker restart cloudflared`,
    `cloudflared --origincert cert.pem tunnel route dns <tunnel-id>
    oksung-new.devfor.link`로 CNAME(cfargotunnel) 생성.
  - 결과: `https://oksung-new.devfor.link/` 200 (Sablier wake 페이지 →
    실제 OKSUNG Showroom 페이지, showroom-loading/model-viewer 정상).
* 교훈: tunnel ingress와 `tunnel route dns` CNAME은 한 쌍이다.
  새 도메인은 config.yml 추가만으로는 부족하고 DNS route도 함께 만들어야 한다.
