#!/usr/bin/env bash
# 공유: tN 테스트 픽스처 정리 + 비-테스트 bag_map publish 복구
set -u

oksung_wp() {
  docker compose exec -T -u root wpcli wp --allow-root "$@"
}

oksung_delete_fixtures() {
  local prefix="${1:?prefix}"
  oksung_wp eval-file /scripts/fixture-cleanup.php delete "$prefix"
}

oksung_draft_non_fixture_maps() {
  local prefix="${1:?prefix}"
  oksung_wp eval-file /scripts/fixture-cleanup.php draft-others "$prefix"
}

oksung_restore_bag_maps() {
  oksung_wp eval-file /scripts/fixture-cleanup.php restore
}
