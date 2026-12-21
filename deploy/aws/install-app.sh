#!/usr/bin/env bash
# Run on the app server after transferring /tmp/safegate-release.tar.gz.
set -euo pipefail
umask 077
mode=${1:-deploy}
restore_dir=/home/ec2-user/.safegate-restore
if [[ "$mode" != deploy && "$mode" != restore ]]; then
    echo 'Gebruik: install-app.sh [deploy|restore]' >&2
    exit 2
fi
sudo docker info >/dev/null
if [[ "$mode" == restore ]]; then
    if [ -e /opt/safegate/deploy/aws/.env ] || sudo docker volume inspect aws_database >/dev/null 2>&1; then
        echo 'Herstel vereist een nieuwe server zonder bestaande configuratie of databasevolume.' >&2
        exit 1
    fi
    test -s "$restore_dir/env"
    gzip -t "$restore_dir/database.sql.gz"
fi

sudo install -d -o ec2-user -g ec2-user -m 700 /opt/safegate
umask 022
tar -xzf /tmp/safegate-release.tar.gz -C /opt/safegate
cd /opt/safegate
mkdir -p app/storage/framework/{cache/data,sessions,views} app/storage/logs
install -d -m 700 deploy/aws
umask 077
cd deploy/aws
if [[ "$mode" == restore ]]; then
    install -m 600 "$restore_dir/env" .env
fi

# Never generate replacement keys for an existing database.
if [ ! -f .env ]; then
    if sudo docker volume inspect aws_database >/dev/null 2>&1; then
        echo 'Bestaand databasevolume zonder .env; herstel de bijbehorende configuratie.' >&2
        exit 1
    fi
    tmp_env=$(mktemp .env.XXXXXX)
    trap 'rm -f "$tmp_env"' EXIT
    {
        echo 'APP_PRIVATE_IP=10.42.2.10'
        echo 'APP_NAME=Safegate'
        echo 'APP_ENV=production'
        printf 'APP_KEY=base64:%s\n' "$(openssl rand -base64 32)"
        printf 'SAFEGATE_HMAC_KEY=%s\n' "$(openssl rand -hex 32)"
        echo 'APP_DEBUG=false'
        echo 'APP_URL=https://safegate.taelsnet.be'
        echo 'SESSION_SECURE_COOKIE=true'
        echo 'DB_CONNECTION=mysql'
        echo 'DB_HOST=db'
        echo 'DB_PORT=3306'
        echo 'DB_DATABASE=safegate'
        echo 'DB_USERNAME=safegate'
        printf 'DB_PASSWORD=%s\n' "$(openssl rand -hex 24)"
        printf 'MYSQL_ROOT_PASSWORD=%s\n' "$(openssl rand -hex 24)"
        echo 'SESSION_DRIVER=database'
        echo 'CACHE_STORE=database'
        echo 'QUEUE_CONNECTION=database'
        echo 'LOG_CHANNEL=stderr'
    } > "$tmp_env"
    # Keep a marker to retry a failed initial seed without changing keys.
    touch .needs-initial-seed
    mv "$tmp_env" .env
    trap - EXIT
fi
chmod 600 .env

# Fix the project name to preserve the existing deployment and database volume.
compose=(sudo docker compose -p aws --env-file .env)
sudo env DOCKER_BUILDKIT=0 docker build -t safegate-app:demo ../../app
"${compose[@]}" up -d db
if [[ "$mode" == restore ]]; then
    "${compose[@]}" up -d --wait db
    gzip -dc "$restore_dir/database.sql.gz" | "${compose[@]}" exec -T db sh -c 'exec env MYSQL_PWD="$MYSQL_PASSWORD" mysql -u "$MYSQL_USER" "$MYSQL_DATABASE"'
    "${compose[@]}" run --rm app php artisan migrate --force
elif [ -f .needs-initial-seed ]; then
    "${compose[@]}" run --rm app php artisan migrate --seed --force
    rm .needs-initial-seed
else
    "${compose[@]}" run --rm app php artisan migrate --force
fi

if sudo docker inspect safegate-http-demo-app >/dev/null 2>&1; then
    sudo docker stop safegate-http-demo-app >/dev/null
fi
"${compose[@]}" up -d --no-build
"${compose[@]}" ps
