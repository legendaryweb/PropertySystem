#!/usr/bin/env bash
# Deploy PropertySystem PIP on Contabo bare-metal (run as root on the server,
# or via: ssh root@HOST 'bash /opt/propertysystem/scripts/deploy.sh').
#
# Prefers git pull via the Contabo read-only GitHub deploy key (OPS-1).
# Fallback: workstation scripts/sync-to-contabo.sh, then run this script.
#
# Env:
#   DEPLOY_REF   branch/ref to deploy (default: main)
#   DEPLOY_PULL  1=fetch+hard-reset to origin/DEPLOY_REF (default), 0=skip pull
set -euo pipefail

ROOT="${PROPERTYSYSTEM_ROOT:-/opt/propertysystem}"
BACKEND="$ROOT/PIP/backend"
FRONTEND="$ROOT/PIP/frontend"
APP_USER="${PROPERTYSYSTEM_USER:-pip}"
WEB_GROUP="${PROPERTYSYSTEM_WEB_GROUP:-www-data}"
DEPLOY_REF="${DEPLOY_REF:-main}"
DEPLOY_PULL="${DEPLOY_PULL:-1}"

cd "$ROOT"

if [[ "$DEPLOY_PULL" == "1" ]]; then
  echo "==> Git fetch + reset to origin/${DEPLOY_REF}"
  sudo -u "$APP_USER" git fetch origin --prune
  # -f discards rsync/scp dirt so checkout cannot abort mid-deploy
  sudo -u "$APP_USER" git checkout -f -B "$DEPLOY_REF" "origin/${DEPLOY_REF}"
  sudo -u "$APP_USER" git reset --hard "origin/${DEPLOY_REF}"
  sudo -u "$APP_USER" git clean -fd
fi

echo "==> Git status"
sudo -u "$APP_USER" git rev-parse --short HEAD
sudo -u "$APP_USER" git status -sb | head -20

echo "==> Env contract (OPS-4)"
bash "$ROOT/scripts/check-env-drift.sh" "$BACKEND/.env"

echo "==> Composer (no-dev)"
cd "$BACKEND"
sudo -u "$APP_USER" composer install --no-dev --optimize-autoloader --no-interaction

echo "==> Fix writable paths + .env readability for PHP-FPM ($WEB_GROUP)"
chown -R "$APP_USER:$WEB_GROUP" "$BACKEND/storage" "$BACKEND/bootstrap/cache"
chmod -R ug+rwX "$BACKEND/storage" "$BACKEND/bootstrap/cache"
if [[ -f "$BACKEND/.env" ]]; then
  chown "$APP_USER:$WEB_GROUP" "$BACKEND/.env"
  chmod 640 "$BACKEND/.env"
fi
# Public disk symlink (idempotent; run as app user — www-data cannot write public/)
sudo -u "$APP_USER" php artisan storage:link 2>/dev/null || true

echo "==> Migrate"
sudo -u "$WEB_GROUP" php artisan migrate --force

echo "==> Frontend build"
cd "$FRONTEND"
if [[ ! -d node_modules ]]; then
  sudo -u "$APP_USER" npm ci
else
  sudo -u "$APP_USER" npm ci --prefer-offline
fi
# Vite resolve aliases cover @property-system/ui + React peers on Contabo.
# `tsc -b` fails without packages/ui node_modules; production bundle is vite.
sudo -u "$APP_USER" npx vite build

echo "==> Cache config/routes/views"
cd "$BACKEND"
sudo -u "$WEB_GROUP" php artisan config:cache
sudo -u "$WEB_GROUP" php artisan route:cache
sudo -u "$WEB_GROUP" php artisan view:cache

echo "==> Restart queue worker"
if command -v supervisorctl >/dev/null 2>&1; then
  supervisorctl restart pip-worker:* || supervisorctl restart all || true
fi

echo "==> Health check"
curl -sS -o /dev/null -w "up:%{http_code}\n" http://127.0.0.1/up
curl -sS -o /dev/null -w "spa:%{http_code}\n" http://127.0.0.1/

echo "==> TAX backend (if bootstrapped)"
bash "$ROOT/scripts/deploy-tax.sh"

echo "Deploy complete."
