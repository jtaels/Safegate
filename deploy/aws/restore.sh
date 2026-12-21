#!/usr/bin/env bash
# Usage: SAFEGATE_SECURE_TMP=/encrypted/path restore.sh BACKUP.gpg INVENTORY IP
set -euo pipefail
if [ "$#" -ne 3 ] || [ -z "${SAFEGATE_SECURE_TMP:-}" ]; then
    echo 'Gebruik: SAFEGATE_SECURE_TMP=/versleutelde/map restore.sh back-up.gpg inventaris publiek-ip' >&2
    exit 2
fi
backup=$(realpath "$1")
inventory=$(realpath "$2")
public_ip=$3
ssh_bin=${SAFEGATE_SSH:-ssh}
app_host=${SAFEGATE_APP_HOST:-safegate-app}
bastion_host=${SAFEGATE_BASTION_HOST:-safegate-lab}
script_dir=$(cd "$(dirname "$0")" && pwd)
project_root=$(cd "$script_dir/../.." && pwd)
umask 077
work=$(mktemp -d "$SAFEGATE_SECURE_TMP/safegate-restore.XXXXXXXX")
remote_created=0
cleanup() {
    rm -rf "$work"
    if [ "$remote_created" = 1 ]; then
        "$ssh_bin" -T "$app_host" 'rm -f /home/ec2-user/.safegate-restore/env /home/ec2-user/.safegate-restore/database.sql.gz; rmdir /home/ec2-user/.safegate-restore' || true
    fi
}
trap cleanup EXIT
gpg --decrypt --output "$work/archive.tar.gz" "$backup"
python3 "$script_dir/extract-backup.py" "$work"
gzip -t "$work/database.sql.gz"
ansible-playbook -i "$inventory" "$project_root/ansible/docker-playbook.yml" --limit "$bastion_host,$app_host"
"$ssh_bin" -T "$app_host" 'sudo docker info >/dev/null && test ! -e /opt/safegate/deploy/aws/.env && ! sudo docker volume inspect aws_database >/dev/null 2>&1 && umask 077 && mkdir /home/ec2-user/.safegate-restore'
remote_created=1
base64 -w 0 "$work/env" | "$ssh_bin" -T "$app_host" 'umask 077; base64 -d > /home/ec2-user/.safegate-restore/env'
base64 -w 0 "$work/database.sql.gz" | "$ssh_bin" -T "$app_host" 'umask 077; base64 -d > /home/ec2-user/.safegate-restore/database.sql.gz'
bash "$script_dir/deploy.sh" "$inventory" "$public_ip" restore
echo 'Herstel voltooid; controleer de app en medewerkerlogin.'
