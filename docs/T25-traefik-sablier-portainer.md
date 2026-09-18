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
