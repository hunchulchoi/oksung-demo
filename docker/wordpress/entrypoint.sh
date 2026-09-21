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

exec /usr/local/bin/docker-entrypoint.sh "$@"
