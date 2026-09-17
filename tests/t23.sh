#!/usr/bin/env bash
# T23 AC: 업로드 → MinIO(S3) 오프로드 — 플러그인 활성, 설정, 신규 업로드 URL/오브젝트 확인
set -u
cd "$(dirname "$0")/.."

WP="docker compose exec -T -u root wpcli wp --allow-root"
FAIL=0

check() {
  if eval "$2" >/dev/null 2>&1; then echo "PASS: $1"; else echo "FAIL: $1"; FAIL=1; fi
}

check "offload 플러그인 활성" \
  "$WP eval 'exit(is_plugin_active(\"amazon-s3-and-cloudfront/wordpress-s3.php\") || is_plugin_active(\"amazon-s3-and-cloudfront-pro/wordpress-s3.php\") ? 0 : 1);'"

check "S3 설정 정의 (bucket) + endpoint 필터" \
  "$WP eval '\$s=defined(\"AS3CF_SETTINGS\") ? unserialize(AS3CF_SETTINGS) : []; \$a=apply_filters(\"aws_get_client_args\",[]); exit(!empty(\$s[\"bucket\"]) && !empty(\$a[\"endpoint\"]) ? 0 : 1);'"

# 실제 업로드 → S3 URL + 오브젝트 존재
python3 -c "
import struct,zlib
sig=b'\x89PNG\r\n\x1a\n';ihdr=struct.pack('>IIBBBBB',8,8,8,2,0,0,0)
raw=b''.join(b'\x00'+b'\x10\x10\x10'*8 for _ in range(8));idat=zlib.compress(raw)
def c(t,d): return struct.pack('>I',len(d))+t+d+struct.pack('>I',zlib.crc32(t+d))
open('/tmp/t23.png','wb').write(sig+c(b'IHDR',ihdr)+c(b'IDAT',idat)+c(b'IEND',b''))"
docker compose cp /tmp/t23.png wpcli:/tmp/t23.png 2>/dev/null
AID=$($WP media import /tmp/t23.png --porcelain 2>/dev/null)
check "업로드 attachment 생성"      "[ -n '${AID:-}' ]"
check "attachment URL이 S3 endpoint" \
  "$WP eval 'echo wp_get_attachment_url($AID);' | grep -qE 's3|minio|:9000|amazonaws'"
S3URL=$($WP eval 'echo wp_get_attachment_url('"$AID"');' 2>/dev/null)
check "S3 오브젝트 실존 (HTTP 200)"  "curl -sL -o /dev/null -w '%{http_code}' \"\$S3URL\" | grep -q 200"
[ -n "${AID:-}" ] && $WP post delete "$AID" --force >/dev/null 2>&1

exit $FAIL
