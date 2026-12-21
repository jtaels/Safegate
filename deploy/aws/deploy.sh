#!/usr/bin/env bash
# Usage: deploy.sh INVENTORY PUBLIC_IP [deploy|restore]
set -euo pipefail
if [[ $# -lt 2 || $# -gt 3 ]]; then
    echo 'Gebruik: deploy.sh ansible-inventaris publiek-bastion-ip [deploy|restore]' >&2
    exit 2
fi
inventory=$(realpath "$1")
public_ip=$2
mode=${3:-deploy}
[[ "$mode" == deploy || "$mode" == restore ]] || exit 2
ssh_bin=${SAFEGATE_SSH:-ssh}
app_host=${SAFEGATE_APP_HOST:-safegate-app}
bastion_host=${SAFEGATE_BASTION_HOST:-safegate-lab}
root=$(cd "$(dirname "$0")/../.." && pwd)
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
for program in "$ssh_bin" ansible-playbook tar base64 python3 curl; do
    command -v "$program" >/dev/null || { echo "Ontbreekt: $program" >&2; exit 1; }
done

# Refuse a stale A record, Cloudflare proxy, or unexpected IPv6 record before
# touching the servers. The operator checks that the supplied IP is current.
python3 - "$public_ip" <<'PY'
import ipaddress, socket, sys
expected = str(ipaddress.IPv4Address(sys.argv[1]))
records = socket.getaddrinfo('safegate.taelsnet.be', None, type=socket.SOCK_STREAM)
actual = {entry[4][0] for entry in records}
if actual != {expected}:
    sys.exit('DNS wijst niet uitsluitend naar het opgegeven bastionadres; controleer A/AAAA en DNS-only.')
PY

ssh_hostname=$("$ssh_bin" -G "$bastion_host" 2>/dev/null | awk '$1 == "hostname" {print $2; exit}')
python3 - "$public_ip" "$ssh_hostname" <<'PY'
import ipaddress, socket, sys
expected = str(ipaddress.IPv4Address(sys.argv[1]))
addresses = {entry[4][0] for entry in socket.getaddrinfo(sys.argv[2], None, family=socket.AF_INET)}
if addresses != {expected}:
    sys.exit('De SSH-alias van de bastion wijst niet uitsluitend naar het opgegeven IP-adres.')
PY

"$ssh_bin" -o BatchMode=yes -o ConnectTimeout=10 "$bastion_host" true
"$ssh_bin" -o BatchMode=yes -o ConnectTimeout=10 "$app_host" true
ansible-playbook -i "$inventory" "$root/ansible/docker-playbook.yml" --limit "$bastion_host,$app_host"

tar -czf "$work/app.tar.gz" -C "$root" \
  --exclude='app/.env' --exclude='app/.env.*' --exclude='app/vendor' \
  --exclude='app/node_modules' --exclude='app/database/*.sqlite' \
  --exclude='app/storage/logs/*' --exclude='app/storage/framework/*' \
  --exclude='app/bootstrap/cache/*.php' --exclude='app/.phpunit*' \
  --exclude='deploy/aws/.env*' app deploy/aws
tar -czf "$work/proxy.tar.gz" -C "$root/deploy/aws" \
  bastion-nginx.conf renew-cert.sh safegate-cert-renew.service safegate-cert-renew.timer

base64 -w 0 "$work/app.tar.gz" | "$ssh_bin" -T "$app_host" \
  'umask 077; base64 -d > /tmp/safegate-release.tar.gz'
base64 -w 0 "$root/deploy/aws/install-app.sh" | "$ssh_bin" -T "$app_host" \
  'umask 077; base64 -d > /tmp/safegate-install-app.sh'
"$ssh_bin" -T "$app_host" "bash /tmp/safegate-install-app.sh $mode"
base64 -w 0 "$work/proxy.tar.gz" | "$ssh_bin" -T "$bastion_host" \
  'umask 077; base64 -d > /tmp/safegate-proxy-release.tar.gz'
base64 -w 0 "$root/deploy/aws/install-proxy.sh" | "$ssh_bin" -T "$bastion_host" \
  'umask 077; base64 -d > /tmp/safegate-install-proxy.sh'
"$ssh_bin" -T "$bastion_host" 'bash /tmp/safegate-install-proxy.sh'
curl --fail --silent --show-error --max-time 20 https://safegate.taelsnet.be/health >/dev/null
echo 'Uitrol voltooid: https://safegate.taelsnet.be/'
