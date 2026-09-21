#!/usr/bin/env bash
set -eu

sync_theme() {
	source_path="$1"
	target_path="$2"
	rm -rf "$target_path"
	mkdir -p "$(dirname "$target_path")"
	cp -a "$source_path" "$target_path"
}

sync_theme /opt/generatepress /var/www/html/wp-content/themes/generatepress
sync_theme /opt/oksung-child /var/www/html/wp-content/themes/oksung-child

exec /usr/local/bin/docker-entrypoint.sh "$@"
