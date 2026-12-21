#!/usr/bin/env bash
set -euo pipefail
docker run --rm \
  -v /opt/safegate-proxy/letsencrypt:/etc/letsencrypt \
  -v /opt/safegate-proxy/acme:/var/www/acme \
  certbot/certbot:latest renew --webroot -w /var/www/acme --quiet
docker exec safegate-proxy nginx -s reload
