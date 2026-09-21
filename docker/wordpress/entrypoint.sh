#!/usr/bin/env bash
set -eu

THEME_TARGET=/var/www/html/wp-content/themes/oksung-child
rm -rf "$THEME_TARGET"
mkdir -p "$(dirname "$THEME_TARGET")"
cp -a /opt/oksung-child "$THEME_TARGET"

exec /usr/local/bin/docker-entrypoint.sh "$@"
