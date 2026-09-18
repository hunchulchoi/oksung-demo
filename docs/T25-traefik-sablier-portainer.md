# T25 Traefik, Sablier, 외부 네트워크 및 Portainer 연동 명세

## 1. 개요
* 도메인: `oksung-demo.devfor.link`
* Traefik v3 리버스 프록시 및 Sablier Scale-to-zero 연동
* 외부 공유 인프라 네트워크 연결 (`traefik_default`, `postgres_default`, `mariadb_default`, `minio_default`)
* Portainer Stack 변수 기반 환경 변수 구성 (`env_file` 의존성 제거)

## 2. 변경 내역

### 2.1 Traefik 라우팅 및 Sablier Scale-to-zero
* Traefik 라우터 라벨 설정:
  - `traefik.http.routers.oksung-demo.rule=Host(\`oksung-demo.devfor.link\`)`
  - `traefik.http.routers.oksung-demo.entrypoints=web,websecure`
  - `traefik.http.routers.oksung-demo.tls=true`
  - `traefik.http.routers.oksung-demo.tls.certresolver=letsencrypt`
  - `traefik.http.routers.oksung-demo.middlewares=sablier-oksung-demo@file`
  - `traefik.docker.allownonrunning=true`
* Sablier 설정:
  - Traefik dynamic config(`dynamic.yml`)에 `sablier-oksung-demo` 플러그인 미들웨어 등록 (세션 1시간, Uptime Kuma 무시, wakeup-ko 테마).
  - `restart: "no"` 및 `healthcheck` 구성으로 Sablier 시작 완료 감지 지원.
  - 컨테이너 미실행(Exited) 상태에서 `https://oksung-demo.devfor.link` 요청 시 자동 기동 및 트래픽 서빙 검증 완료.

### 2.2 네트워크 매핑
* `traefik`: 외부 네트워크 `traefik_default` 연결
* `postgres`: 외부 네트워크 `postgres_default` 연결
* `mariadb`: 외부 네트워크 `mariadb_default` 연결
* `minio`: 외부 네트워크 `minio_default` 연결

### 2.3 Portainer Stack 환경 변수
* `env_file: .env`를 사용하지 않고, 포테이너 Stack 변수(`WORDPRESS_DB_*`, `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `S3_*`, `AWS_*` 등)를 치환하여 동작하도록 구성.
* `WORDPRESS_CONFIG_EXTRA` 내에 `HTTP_X_FORWARDED_PROTO` 감지 및 동적 `WP_HOME`/`WP_SITEURL` 처리 로직을 추가하여 리버스 프록시 뒤에서도 HTTPS 리다이렉트 루프 없이 정상 동작하도록 보장.

## 3. 바인드 마운트 경로 문제 및 수정 (2026-09-18)

### 3.1 증상
* Portainer에서 "Pull and redeploy"를 실행해도 사이트에 새 버전이 반영되지 않음.

### 3.2 원인
* 이 스택은 Portainer Git 연동으로, redeploy 시 최신 `origin/main`이 Portainer 데이터 볼륨(`/var/lib/docker/volumes/portainer_data/_data/compose/14/`, Portainer 컨테이너 내부에선 `/data/compose/14`)에 내려받아진다.
* 그러나 compose의 상대경로 바인드(`./wp-content/themes/oksung-child`, `./scripts`)는 docker daemon 기준 **호스트**의 `/data/compose/14/`로 해석된다. 이 경로는 Portainer 볼륨과 **별개 디렉토리**로, 수동 복사로만 갱신되는 stale 사본이었다.
* 결과적으로 redeploy 시 Portainer 볼륨 사본만 새로워지고, 컨테이너가 실제로 마운트하는 호스트 사본은 옛 버전 그대로였다.

### 3.3 수정
* 호스트 `/data/compose/14`를 Portainer 볼륨 실경로를 가리키는 심볼릭 링크로 교체:
  ```
  /data/compose/14 -> /var/lib/docker/volumes/portainer_data/_data/compose/14
  ```
* 기존 수동 사본은 `/data/compose/14.bak-20260918`로 백업 보존.
* wordpress/wpcli 컨테이너 재시작 후 신규 파일(`page-products.php`, `inc/i18n-map.php`, `inc/showroom-payload.php` 등) 마운트 확인, 오리진이 HEAD의 `showroom.js`를 서빙함을 검증.
* 이제 "Pull and redeploy"만으로 최신 코드가 즉시 반영된다.

### 3.4 주의사항
* 심볼릭 링크 대상 경로의 `14`는 Portainer 스택 ID다. 스택을 삭제/재생성하면 ID가 바뀌어 링크를 다시 맞춰야 한다.
* 같은 패턴의 stale 사본이 `/data/compose/10`(mfg_demo 스택)에도 존재한다. 동일 증상 발생 시 같은 방식으로 처리.
* Cloudflare가 정적 에셋을 `max-age=14400`(4시간)으로 캐시한다. 테마 `Version`이나 에셋 `ver` 파라미터가 바뀌지 않으면 엣지/브라우저에 최대 4시간 옛 파일이 남을 수 있으니, 배포 후 바로 확인이 필요하면 CF 캐시 퍼지 또는 버전 범프를 사용한다.
