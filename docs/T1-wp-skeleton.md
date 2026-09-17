# T1 — WP 골격 세팅

## 스택

| 항목 | 내용 |
|------|------|
| WordPress | 6.8.3 (docker `wordpress:6.8-php8.2-apache`) |
| PHP | 8.2.29 |
| DB | MariaDB `dev.devfor.link:3306/oksung-demo` (`.env`) |
| 테마 | GeneratePress 3.6.1 + child `oksung-child` |
| 언어 | ko_KR (사이트 + 관리자) |
| 퍼머링크 | `/%postname%/` |

## 실행

```bash
docker compose up -d          # wordpress :8091 + wpcli (idle)
./tests/smoke.sh              # AC 검증
```

wp-cli: `docker compose exec -T -u root wpcli wp --allow-root <cmd>`
(wpcli 컨테이너 uid 82 ≠ 볼륨 소유 uid 33 — root 필요)

관리자: `oksung_admin` / `.env` 의 `WP_ADMIN_PASSWORD`

## 테마 구조 (개발문서 §14)

```
wp-content/themes/oksung-child/
  style.css            # Template: generatepress
  functions.php        # parent style enqueue, inc 로드, ACF Local JSON
  inc/cpt.php          # T2: part, bag_map
  inc/taxonomies.php   # T2: part_type + term meta is_visible
  acf-json/            # ACF 필드 그룹 버전관리 (save/load filter 연결됨)
```

## AC 결과

- 홈 200, WooCommerce 미설치, child theme 활성화, ko_KR, postname 퍼머링크, PHP 8.2 — `tests/smoke.sh` 6/6 PASS
