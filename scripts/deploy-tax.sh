#!/usr/bin/env bash
# Deploy TAX backend on Contabo bare-metal (run as root, or from deploy.sh).
#
# Requires TAX/backend/.env (one-time bootstrap). Skips gracefully if missing.
set -euo pipefail

ROOT="${PROPERTYSYSTEM_ROOT:-/opt/propertysystem}"
BACKEND="$ROOT/TAX/backend"
APP_USER="${PROPERTYSYSTEM_USER:-pip}"
WEB_GROUP="${PROPERTYSYSTEM_WEB_GROUP:-www-data}"
TAX_PORT="${TAX_PORT:-8082}"

if [[ ! -f "$BACKEND/.env" ]]; then
  echo "==> TAX: skip (no $BACKEND/.env — bootstrap first)"
  exit 0
fi

echo "==> TAX env contract"
bash "$ROOT/scripts/check-env-drift.sh" "$BACKEND/.env" "$ROOT/TAX/.env.example"

echo "==> TAX composer (no-dev)"
cd "$BACKEND"
sudo -u "$APP_USER" composer install --no-dev --optimize-autoloader --no-interaction

echo "==> TAX writable paths"
mkdir -p storage/logs storage/framework/{cache,sessions,views} bootstrap/cache
chown -R "$APP_USER:$WEB_GROUP" storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
chown "$APP_USER:$WEB_GROUP" .env
chmod 640 .env

echo "==> TAX migrate"
sudo -u "$WEB_GROUP" php artisan migrate --force

echo "==> TAX cache"
sudo -u "$WEB_GROUP" php artisan config:cache
sudo -u "$WEB_GROUP" php artisan route:cache

echo "==> TAX health"
curl -sS -o /dev/null -w "tax-up:%{http_code}\n" "http://127.0.0.1:${TAX_PORT}/up"

echo "TAX deploy complete."
