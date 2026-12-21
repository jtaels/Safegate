#!/usr/bin/env bash
# Usage: SAFEGATE_TEST_HOST=separate-testhost test-restore.sh BACKUP.gpg
set -euo pipefail
if [ "$#" -ne 1 ]; then echo 'Gebruik: test-restore.sh back-up.gpg' >&2; exit 2; fi
ssh_bin=${SAFEGATE_SSH:-ssh}
app_host=${SAFEGATE_TEST_HOST:?Geef een afzonderlijke testserver op via SAFEGATE_TEST_HOST}
if [ "$app_host" = "${SAFEGATE_APP_HOST:-safegate-app}" ]; then
    echo 'Gebruik een afzonderlijke testserver, niet de actieve appserver.' >&2
    exit 1
fi
script_dir=$(cd "$(dirname "$0")" && pwd)
work=$("$ssh_bin" -T "$app_host" 'umask 077; mktemp -d /dev/shm/safegate-check.XXXXXXXX' | tr -d '\r')
case "$work" in /dev/shm/safegate-check.*) ;; *) echo 'Ongeldige tijdelijke map.' >&2; exit 1 ;; esac
cleanup() { "$ssh_bin" -T "$app_host" "rm -rf '$work'" || true; }
trap cleanup EXIT
gpg --decrypt "$1" | base64 -w 0 | "$ssh_bin" -T "$app_host" \
  "umask 077; base64 -d > '$work/backup.tar.gz'"
"$ssh_bin" -T "$app_host" "bash -s -- '$work'" < "$script_dir/test-restore-remote.sh"
