#!/usr/bin/env bash
set -euo pipefail

APP=/opt/genzchat
IN="$APP/incoming"
PHPV=8.3
CFG="$(cd "$(dirname "$0")" && pwd)"
DOMAIN="$(cat "$APP/.domain")"
EMAIL="$(cat "$APP/.email")"
as_app() { runuser -u genzchat -- env HOME="$APP" COMPOSER_HOME="$APP/.composer" "$@"; }

set_env() {
  local key="$1" value="$2"
  sed -i "/^${key}=/d" "$APP/env"
  printf '%s=%s\n' "$key" "$value" >> "$APP/env"
}

rm -rf "$IN/src"
mkdir -p "$IN/src"
tar -xzf "$IN/release.tar.gz" -C "$IN/src"

if [ ! -f "$APP/env" ]; then
  tr -d '\r' < "$IN/src/.env.example" > "$APP/env"
  set_env APP_KEY "base64:$(openssl rand -base64 32)"
fi

set_env APP_ENV production
set_env APP_DEBUG false
set_env APP_URL "https://$DOMAIN"
set_env LOG_LEVEL warning
set_env DB_CONNECTION pgsql
set_env DB_HOST 127.0.0.1
set_env DB_PORT 5432
set_env DB_DATABASE genzchat
set_env DB_USERNAME genzchat
set_env DB_PASSWORD "$(cat "$APP/.dbpass")"
set_env SESSION_DRIVER database
set_env SESSION_SECURE_COOKIE true
set_env QUEUE_CONNECTION database
set_env CACHE_STORE file
set_env BROADCAST_CONNECTION pusher
set_env FILESYSTEM_DISK local
set_env VAPID_SUBJECT "https://$DOMAIN"
set_env MAIL_MAILER smtp

if [ -f "$CFG/secrets.env" ]; then
  while IFS= read -r line || [ -n "$line" ]; do
    line="${line%$'\r'}"
    [[ "$line" =~ ^([A-Z_]+)=(.*)$ ]] || continue
    set_env "${BASH_REMATCH[1]}" "${BASH_REMATCH[2]}"
  done < "$CFG/secrets.env"
  shred -u "$CFG/secrets.env" 2>/dev/null || rm -f "$CFG/secrets.env"
fi

SENDER="$(grep -E '^MAIL_USERNAME=' "$APP/env" | tail -n1 | cut -d= -f2- | tr -d '"' || true)"
if [ -n "$SENDER" ]; then
  set_env MAIL_FROM_ADDRESS "$SENDER"
fi
set_env MAIL_FROM_NAME '"GenZ Chat"'

if [ ! -s "$APP/.turnsecret" ]; then
  openssl rand -hex 32 > "$APP/.turnsecret"
  chmod 600 "$APP/.turnsecret"
fi
set_env TURN_URL "turn:$DOMAIN:3478?transport=udp,turn:$DOMAIN:3478?transport=tcp,turns:$DOMAIN:5349?transport=tcp"
set_env TURN_SECRET "$(cat "$APP/.turnsecret")"
set_env TURN_USERNAME ""
set_env TURN_CREDENTIAL ""

chown genzchat:genzchat "$APP/env"
chmod 600 "$APP/env"

rsync -a --delete --exclude '/storage' --exclude '/.env' --exclude '/vendor' --exclude '/public/storage' "$IN/src/" "$APP/app/"
ln -sfn "$APP/env" "$APP/app/.env"
rm -rf "$APP/app/storage"
ln -sfn "$APP/storage" "$APP/app/storage"
mkdir -p "$APP/app/bootstrap/cache" "$APP/storage/app/public" "$APP/storage/app/private"
chown -R genzchat:genzchat "$APP/app" "$APP/storage"
chmod 755 "$APP" "$APP/app"

cd "$APP/app"
as_app composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress
as_app php artisan storage:link --force
as_app php artisan migrate --force
as_app php artisan optimize
if ! as_app php artisan channel:list | grep -q 'chats.conversation'; then
  echo "Kanal realtime WireChat tidak terdaftar, pesan tidak akan muncul tanpa refresh."
  exit 1
fi

install -m 644 "$CFG/php-fpm-pool.conf" "/etc/php/$PHPV/fpm/pool.d/genzchat.conf"
"php-fpm$PHPV" -t
systemctl reload "php$PHPV-fpm"

if [ ! -d "/etc/letsencrypt/live/$DOMAIN" ]; then
  certbot certonly --nginx -d "$DOMAIN" -m "$EMAIL" --agree-tos --non-interactive     || echo "HTTPS belum bisa dipasang. Pastikan DNS $DOMAIN sudah mengarah ke IP server ini, lalu jalankan deploy lagi."
fi

sed "s/__DOMAIN__/$DOMAIN/g" "$CFG/nginx-genzchat.conf" > /tmp/genzchat-nginx.conf
if [ -d "/etc/letsencrypt/live/$DOMAIN" ]; then
  python3 - "$DOMAIN" /tmp/genzchat-nginx.conf <<'PY'
import sys
domain, path = sys.argv[1], sys.argv[2]
s = open(path).read()
s = s.replace("    listen 80;\n    listen [::]:80;\n", f"""    listen 443 ssl;
    listen [::]:443 ssl;
    ssl_certificate /etc/letsencrypt/live/{domain}/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/{domain}/privkey.pem;
    include /etc/letsencrypt/options-ssl-nginx.conf;
    ssl_dhparam /etc/letsencrypt/ssl-dhparams.pem;
""", 1)
s += f"""
server {{
    listen 80;
    listen [::]:80;
    server_name {domain};
    return 301 https://$host$request_uri;
}}
"""
open(path, "w").write(s)
PY
fi
install -m 644 /tmp/genzchat-nginx.conf /etc/nginx/sites-available/genzchat
rm -f /tmp/genzchat-nginx.conf
nginx -t
systemctl reload nginx

if ! command -v turnserver >/dev/null 2>&1; then
  DEBIAN_FRONTEND=noninteractive apt-get install -y -q coturn >/dev/null
fi
install -d -m 750 -o root -g turnserver /etc/coturn/certs
cat > /etc/letsencrypt/renewal-hooks/deploy/genzchat-coturn.sh <<HOOK
#!/bin/sh
if [ -d /etc/letsencrypt/live/$DOMAIN ]; then
  install -m 640 -o root -g turnserver /etc/letsencrypt/live/$DOMAIN/fullchain.pem /etc/coturn/certs/fullchain.pem
  install -m 640 -o root -g turnserver /etc/letsencrypt/live/$DOMAIN/privkey.pem /etc/coturn/certs/privkey.pem
  systemctl restart coturn
fi
HOOK
chmod 755 /etc/letsencrypt/renewal-hooks/deploy/genzchat-coturn.sh
if [ -d "/etc/letsencrypt/live/$DOMAIN" ]; then
  install -m 640 -o root -g turnserver "/etc/letsencrypt/live/$DOMAIN/fullchain.pem" /etc/coturn/certs/fullchain.pem
  install -m 640 -o root -g turnserver "/etc/letsencrypt/live/$DOMAIN/privkey.pem" /etc/coturn/certs/privkey.pem
fi
sed -e "s/__DOMAIN__/$DOMAIN/g" -e "s/__SECRET__/$(cat "$APP/.turnsecret")/" "$CFG/turnserver.conf" > /tmp/genzchat-turn.conf
install -m 640 -o root -g turnserver /tmp/genzchat-turn.conf /etc/turnserver.conf
rm -f /tmp/genzchat-turn.conf
systemctl enable coturn >/dev/null 2>&1
systemctl restart coturn

install -m 644 "$CFG/genzchat-queue.service" /etc/systemd/system/genzchat-queue.service
echo "* * * * * genzchat cd $APP/app && php artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/genzchat-scheduler
chmod 644 /etc/cron.d/genzchat-scheduler
systemctl daemon-reload
systemctl enable genzchat-queue >/dev/null 2>&1
systemctl restart genzchat-queue

for i in $(seq 1 10); do
  if curl -fsS -o /dev/null -H "Host: $DOMAIN" http://127.0.0.1/up || curl -fsSk -o /dev/null --resolve "$DOMAIN:443:127.0.0.1" "https://$DOMAIN/up"; then
    echo "GenZ Chat berjalan: https://$DOMAIN"
    exit 0
  fi
  sleep 2
done
echo "GenZ Chat belum merespons. Cek: sudo tail -n 50 $APP/storage/logs/laravel.log"
exit 1
