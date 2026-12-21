#!/usr/bin/env bash
# Usage: backup.sh GPG_RECIPIENT OUTPUT.gpg
set -euo pipefail
umask 077
if [ "$#" -ne 2 ]; then
    echo 'Gebruik: backup.sh GPG_SLEUTELVINGERAFDRUK uitvoerbestand.gpg' >&2
    exit 2
fi
recipient=$1
output=$2
ssh_bin=${SAFEGATE_SSH:-ssh}
app_host=${SAFEGATE_APP_HOST:-safegate-app}
script_dir=$(cd "$(dirname "$0")" && pwd)
if [ -e "$output" ]; then
    echo 'Het uitvoerbestand bestaat al; kies een nieuwe naam.' >&2
    exit 1
fi
temporary=$(mktemp "${output}.partial.XXXXXXXX")
trap 'rm -f "$temporary"' EXIT
"$ssh_bin" -T "$app_host" 'bash -s' < "$script_dir/backup-remote.sh" \
  | gpg --batch --yes --encrypt --recipient "$recipient" --output "$temporary"
if [ ! -s "$temporary" ]; then
    echo 'De back-up is leeg.' >&2
    exit 1
fi
# Refuse to overwrite a file created while the backup was running.
ln "$temporary" "$output"
rm "$temporary"
trap - EXIT
echo 'Versleutelde back-up aangemaakt.'
