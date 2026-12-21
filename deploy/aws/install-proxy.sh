#!/usr/bin/env bash
# Run on the bastion after transferring /tmp/safegate-proxy-release.tar.gz.
set -euo pipefail
umask 077
work=$(mktemp -d)
demo_stopped=0
bootstrap_started=0
switched=0
cleanup() {
    if [ "$bootstrap_started" = 1 ]; then sudo docker rm -f safegate-acme-bootstrap >/dev/null 2>&1 || true; fi
    if [ "$demo_stopped" = 1 ] && [ "$switched" = 0 ]; then sudo docker start safegate-http-demo-proxy >/dev/null 2>&1 || true; fi
    rm -rf "$work"
}
trap cleanup EXIT
tar -xzf /tmp/safegate-proxy-release.tar.gz -C "$work"
sudo install -d -m 755 /opt/safegate-proxy /opt/safegate-proxy/acme
sudo install -d -m 700 /opt/safegate-proxy/letsencrypt
sudo install -m 755 "$work/renew-cert.sh" /opt/safegate-proxy/renew-cert.sh
sudo install -m 644 "$work/safegate-cert-renew.service" /etc/systemd/system/safegate-cert-renew.service
sudo install -m 644 "$work/safegate-cert-renew.timer" /etc/systemd/system/safegate-cert-renew.timer

if ! sudo test -s /opt/safegate-proxy/letsencrypt/live/safegate.taelsnet.be/fullchain.pem; then
    if sudo docker inspect safegate-proxy >/dev/null 2>&1; then
        echo 'Bestaande proxy zonder certificaat; herstel de certificaten of onderzoek eerst de oorzaak.' >&2
        exit 1
    fi
    if [ "$(sudo docker inspect -f '{{.State.Running}}' safegate-http-demo-proxy 2>/dev/null || true)" = true ]; then
        sudo docker stop safegate-http-demo-proxy >/dev/null
        demo_stopped=1
    fi
    cat > "$work/bootstrap.conf" <<'EOF'
server {
    listen 80;
    server_name safegate.taelsnet.be;
    location /.well-known/acme-challenge/ { root /var/www/acme; }
    location / { return 503; }
}
EOF
    sudo docker run -d --name safegate-acme-bootstrap -p 80:80 \
      -v "$work/bootstrap.conf:/etc/nginx/conf.d/default.conf:ro" \
      -v /opt/safegate-proxy/acme:/var/www/acme:ro nginx:1.27-alpine >/dev/null
    bootstrap_started=1
    sudo docker run --rm \
      -v /opt/safegate-proxy/letsencrypt:/etc/letsencrypt \
      -v /opt/safegate-proxy/acme:/var/www/acme certbot/certbot:latest \
      certonly --webroot -w /var/www/acme --non-interactive \
      --agree-tos --register-unsafely-without-email -d safegate.taelsnet.be
    sudo docker rm -f safegate-acme-bootstrap >/dev/null
    bootstrap_started=0
fi

if sudo docker inspect safegate-proxy >/dev/null 2>&1; then
    # Preserve the bind-mounted file's inode and roll back invalid configuration.
    sudo cp /opt/safegate-proxy/default.conf "$work/previous.conf"
    sudo cat "$work/bastion-nginx.conf" | sudo tee /opt/safegate-proxy/default.conf >/dev/null
    if ! sudo docker start safegate-proxy >/dev/null || ! sudo docker exec safegate-proxy nginx -t; then
        sudo cat "$work/previous.conf" | sudo tee /opt/safegate-proxy/default.conf >/dev/null
        echo 'Proxyconfiguratie ongeldig; vorige configuratie hersteld.' >&2
        exit 1
    fi
    sudo docker exec safegate-proxy nginx -s reload
else
    sudo install -m 644 "$work/bastion-nginx.conf" /opt/safegate-proxy/default.conf
    sudo docker run --rm \
      -v /opt/safegate-proxy/default.conf:/etc/nginx/conf.d/default.conf:ro \
      -v /opt/safegate-proxy/letsencrypt:/etc/letsencrypt:ro \
      -v /opt/safegate-proxy/acme:/var/www/acme:ro nginx:1.27-alpine nginx -t
    sudo docker run -d --name safegate-proxy --restart unless-stopped \
      -p 80:80 -p 443:443 \
      -v /opt/safegate-proxy/default.conf:/etc/nginx/conf.d/default.conf:ro \
      -v /opt/safegate-proxy/letsencrypt:/etc/letsencrypt:ro \
      -v /opt/safegate-proxy/acme:/var/www/acme:ro nginx:1.27-alpine >/dev/null
fi
switched=1
sudo systemctl daemon-reload
sudo systemctl enable --now safegate-cert-renew.timer
