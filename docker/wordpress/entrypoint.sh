#!/usr/bin/env bash
set -eu

sync_directory() {
	source_path="$1"
	target_path="$2"
	rm -rf "$target_path"
	mkdir -p "$(dirname "$target_path")"
	cp -a "$source_path" "$target_path"
}

sync_directory /opt/generatepress /var/www/html/wp-content/themes/generatepress
sync_directory /opt/oksung-child /var/www/html/wp-content/themes/oksung-child
sync_directory /opt/relevanssi /var/www/html/wp-content/plugins/relevanssi

# 공식 WordPress 엔트리포인트는 기존 wp-config.php를 갱신하지 않는다.
# 설정 관련 환경값이 바뀐 경우에만 재생성해 변경을 반영하고 인증 salt는 평소 보존한다.
config_fingerprint="$({
	printf '%s\0' \
		"${WORDPRESS_DB_HOST:-}" \
		"${WORDPRESS_DB_USER:-}" \
		"${WORDPRESS_DB_PASSWORD:-}" \
		"${WORDPRESS_DB_NAME:-}" \
		"${WORDPRESS_TABLE_PREFIX:-}" \
		"${WORDPRESS_DEBUG:-}" \
		"${WORDPRESS_CONFIG_EXTRA:-}" \
		"${WP_URL:-}" \
		"${WP_ENVIRONMENT_TYPE:-}"
} | sha256sum | cut -d ' ' -f 1)"
fingerprint_path=/var/www/html/.oksung-wp-config.env.sha256
stored_fingerprint="$(sed -n '1p' "$fingerprint_path" 2>/dev/null || true)"

if [ "$stored_fingerprint" != "$config_fingerprint" ]; then
	rm -f /var/www/html/wp-config.php
	printf '%s\n' "$config_fingerprint" > "$fingerprint_path"
fi

exec /usr/local/bin/docker-entrypoint.sh "$@"
