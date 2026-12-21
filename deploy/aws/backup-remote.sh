#!/usr/bin/env bash
# Emits a tar stream over SSH; the caller must encrypt it immediately.
set -euo pipefail
umask 077
work=$(mktemp -d "${TMPDIR:-/tmp}/safegate-backup.XXXXXXXX")
trap 'rm -rf "$work"' EXIT
cd /opt/safegate/deploy/aws
sudo cat .env > "$work/env"
sudo docker compose -p aws --env-file .env exec -T db sh -c \
  'exec env MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --single-transaction --no-tablespaces -u "$MYSQL_USER" "$MYSQL_DATABASE"' \
  </dev/null | gzip > "$work/database.sql.gz"
gzip -t "$work/database.sql.gz"
tar -czf - -C "$work" env database.sql.gz
