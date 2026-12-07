#!/usr/bin/env bash
set -euo pipefail

DOMAIN="${1:?Pakai: sudo bash setup-server.sh <domain> <email>}"
EMAIL="${2:?Pakai: sudo bash setup-server.sh <domain> <email>}"
APP=/opt/genzchat
PHPV=8.3
HERE="$(cd "$(dirname "$0")" && pwd)"

export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y unzip rsync "php$PHPV-fpm" "php$PHPV-cli" "php$PHPV-pgsql" "php$PHPV-mbstring" "php$PHPV-xml" \
  "php$PHPV-zip" "php$PHPV-gd" "php$PHPV-intl" "php$PHPV-curl" "php$PHPV-bcmath" "php$PHPV-gmp" "php$PHPV-opcache" composer

id -u genzchat >/dev/null 2>&1 || useradd --system --home-dir "$APP" --shell /usr/sbin/nologin genzchat
mkdir -p "$APP/app" "$APP/incoming" "$APP/storage/app/private" "$APP/storage/app/public" \
  "$APP/storage/framework/cache/data" "$APP/storage/framework/sessions" "$APP/storage/framework/views" "$APP/storage/logs"

if [ ! -f "$APP/.dbpass" ]; then
  openssl rand -hex 24 > "$APP/.dbpass"
fi
chmod 600 "$APP/.dbpass"
PASS="$(cat "$APP/.dbpass")"

sudo -u postgres psql -v ON_ERROR_STOP=1 -v pass="$PASS" <<'SQL'
SELECT format('CREATE ROLE genzchat LOGIN PASSWORD %L', :'pass') WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'genzchat') \gexec
SELECT format('ALTER ROLE genzchat PASSWORD %L', :'pass') \gexec
ALTER ROLE genzchat CONNECTION LIMIT 20;
SELECT 'CREATE DATABASE genzchat OWNER genzchat' WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = 'genzchat') \gexec
REVOKE ALL ON DATABASE genzchat FROM PUBLIC;
GRANT CONNECT ON DATABASE genzchat TO genzchat;
SQL

install -m 644 "$HERE/php-fpm-pool.conf" "/etc/php/$PHPV/fpm/pool.d/genzchat.conf"
"php-fpm$PHPV" -t
systemctl restart "php$PHPV-fpm"

sed "s/__DOMAIN__/$DOMAIN/g" "$HERE/nginx-genzchat.conf" > /etc/nginx/sites-available/genzchat
ln -sf /etc/nginx/sites-available/genzchat /etc/nginx/sites-enabled/genzchat
nginx -t
systemctl reload nginx

echo "$DOMAIN" > "$APP/.domain"
echo "$EMAIL" > "$APP/.email"
chown -R genzchat:genzchat "$APP"
chown root:root "$APP/.dbpass" "$APP/.domain" "$APP/.email"
