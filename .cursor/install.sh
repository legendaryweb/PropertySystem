#!/usr/bin/env bash
# Idempotent bootstrap for the PropertySystem monorepo (Cloud Agent environment).
#
# Sets up the Property Intelligence Platform (PIP) full stack bare-metal:
#   - PHP 8.3 + extensions, PostgreSQL 16, Redis, Composer (system packages)
#   - Laravel backend deps, app key, migrations, and Centurion seed data
#   - React/Vite frontend deps for PIP and the TAX/PMD/DS shells + shared UI kit
#
# Runtime services (PostgreSQL/Redis) are started via start.sh; the API and
# frontend dev servers are started via the environment `terminals`.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

echo "==> [1/5] Installing system packages (PHP, PostgreSQL, Redis, Composer)..."
if ! command -v php >/dev/null 2>&1 \
  || ! command -v psql >/dev/null 2>&1 \
  || ! command -v redis-server >/dev/null 2>&1 \
  || ! command -v composer >/dev/null 2>&1; then
  export DEBIAN_FRONTEND=noninteractive
  sudo apt-get update -y
  sudo apt-get install -y --no-install-recommends \
    php8.3-cli php8.3-pgsql php8.3-redis php8.3-mbstring php8.3-xml \
    php8.3-curl php8.3-bcmath php8.3-gd php8.3-zip php8.3-intl \
    postgresql postgresql-contrib redis-server \
    unzip git curl composer
fi

echo "==> [2/5] Starting PostgreSQL and Redis..."
bash "$ROOT/.cursor/start.sh"

echo "==> [3/5] Ensuring 'pip' PostgreSQL role and database exist..."
sudo -u postgres psql -tc "SELECT 1 FROM pg_roles WHERE rolname='pip'" | grep -q 1 \
  || sudo -u postgres psql -c "CREATE ROLE pip LOGIN PASSWORD 'pip';"
sudo -u postgres psql -tc "SELECT 1 FROM pg_database WHERE datname='pip'" | grep -q 1 \
  || sudo -u postgres psql -c "CREATE DATABASE pip OWNER pip;"
sudo -u postgres psql -c "ALTER ROLE pip CREATEDB;" >/dev/null

echo "==> [4/5] Preparing PIP backend (Laravel)..."
cd "$ROOT/PIP/backend"
if [ ! -f .env ]; then
  cp "$ROOT/.cursor/pip-backend.env" .env
fi
composer install --no-interaction --no-progress
if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force
fi
php artisan migrate --force
php artisan db:seed --force

echo "==> [5/5] Installing frontend dependencies..."
cd "$ROOT/packages/ui" && npm install --no-audit --no-fund
cd "$ROOT/PIP/frontend" && npm install --no-audit --no-fund
for app in TAX PMD DS; do
  (cd "$ROOT/$app" && npm install --no-audit --no-fund)
done

echo ""
echo "Install complete. Services + dev servers:"
echo "  PIP API:      http://localhost:8081/api/v1  (php artisan serve)"
echo "  PIP Frontend: http://localhost:5174         (vite dev)"
echo "  Login:        admin@pip.local / password"
echo "  Smoke tests:  cd PIP && ./testing/smoke-test.sh"
