#!/usr/bin/env bash
# Restore into a disposable isolated Docker network, never the live database.
set -euo pipefail
work=${1:?Werkmap ontbreekt}
case "$work" in /dev/shm/safegate-check.*) ;; *) exit 2 ;; esac
suffix=${work##*.}
network="safegate-check-$suffix"
container="safegate-check-db-$suffix"
cleanup() {
    sudo docker rm -f "$container" >/dev/null 2>&1 || true
    sudo docker network rm "$network" >/dev/null 2>&1 || true
    rm -rf "$work"
}
trap cleanup EXIT
sudo docker info >/dev/null
if sudo docker inspect aws-db-1 >/dev/null 2>&1; then
    echo 'Herstelproef geweigerd: deze host bevat de actieve Safegate-database.' >&2
    exit 1
fi
available_kb=$(awk '/^MemAvailable:/ {print $2}' /proc/meminfo)
if [ "${available_kb:-0}" -lt 1572864 ]; then
    echo 'Herstelproef vereist een aparte testserver met minstens 1,5 GiB vrij geheugen.' >&2
    exit 1
fi
python3 - "$work" <<'PY'
import pathlib, shutil, sys, tarfile
root = pathlib.Path(sys.argv[1])
with tarfile.open(root / 'backup.tar.gz', 'r:gz') as archive:
    members = archive.getmembers()
    if len(members) != 2 or {m.name for m in members} != {'env', 'database.sql.gz'} or not all(m.isfile() for m in members):
        sys.exit('Ongeldig back-uparchief.')
    for member in members:
        with archive.extractfile(member) as source, (root / member.name).open('xb') as target:
            shutil.copyfileobj(source, target)
PY
python3 - "$work/env" "$work/mysql.env" <<'PY'
import pathlib, re, sys
entries = {}
for line in pathlib.Path(sys.argv[1]).read_text().splitlines():
    key, sep, value = line.partition('=')
    if sep and key in ('DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD', 'MYSQL_ROOT_PASSWORD'):
        if not re.fullmatch(r'[A-Za-z0-9_]+', value):
            sys.exit('Databaseconfiguratie voor de proef is ongeldig.')
        entries[key] = value
if len(entries) != 4:
    sys.exit('Databaseconfiguratie voor de proef ontbreekt.')
pathlib.Path(sys.argv[2]).write_text(
    'MYSQL_DATABASE=' + entries['DB_DATABASE'] + '\n' +
    'MYSQL_USER=' + entries['DB_USERNAME'] + '\n' +
    'MYSQL_PASSWORD=' + entries['DB_PASSWORD'] + '\n' +
    'MYSQL_ROOT_PASSWORD=' + entries['MYSQL_ROOT_PASSWORD'] + '\n'
)
PY
chmod 600 "$work/mysql.env"
sudo docker network create --internal "$network" >/dev/null
sudo docker run -d --rm --name "$container" --network "$network" --network-alias db \
  --env-file "$work/mysql.env" mysql:8.4 >/dev/null
ready=0
for _ in $(seq 1 90); do
    if timeout 5s sudo docker exec "$container" sh -c 'exec env MYSQL_PWD="$MYSQL_PASSWORD" mysql -u "$MYSQL_USER" "$MYSQL_DATABASE" -e "SELECT 1"' >/dev/null 2>&1; then ready=1; break; fi
    sleep 1
done
if [ "$ready" != 1 ]; then echo 'Testdatabase startte niet tijdig.' >&2; exit 1; fi
gzip -dc "$work/database.sql.gz" | sudo docker exec -i "$container" sh -c \
  'exec env MYSQL_PWD="$MYSQL_PASSWORD" mysql -u "$MYSQL_USER" "$MYSQL_DATABASE"'
sudo docker run --rm --network "$network" --env-file "$work/env" safegate-app:demo \
  php artisan tinker --execute='$r=App\Models\Resident::firstOrFail(); if (!$r->first_name || !App\Models\Resident::where("identifier_fingerprint", App\Support\IdentifierFingerprint::make("99999900192"))->exists()) { throw new Exception("Herstelcontrole mislukt"); } echo "Database en sleutels werken samen.\n";'
