#!/usr/bin/env bash
# Bootstrap the PIP stack: install deps, migrate, seed
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

# Bootstrap a local .env if absent so the app can boot and self-provision APP_KEY.
if [ ! -f backend/.env ]; then
  cp .env.example backend/.env
  echo "==> Created backend/.env from .env.example"
fi

echo "==> Starting infrastructure..."
docker-compose up -d postgres redis nginx app

echo "==> Waiting for PostgreSQL..."
until docker-compose exec -T postgres pg_isready -U pip -d pip >/dev/null 2>&1; do
  sleep 1
done

echo "==> Installing PHP dependencies..."
# Match the host UID/GID so vendor/ (esp. vendor/bin) stays writable on the
# bind mount. Override entrypoint: the FPM entrypoint chowns as root and would
# fail under --user. COMPOSER_HOME must be somewhere the host user can write.
docker-compose run --rm --no-deps \
  --user "$(id -u):$(id -g)" \
  -e COMPOSER_HOME=/tmp/composer \
  -e DB_WAIT_MAX_ATTEMPTS=1 \
  --entrypoint composer \
  app install --no-interaction --no-progress

echo "==> Running migrations..."
docker-compose exec -T app php artisan migrate --force

echo "==> Seeding database..."
docker-compose exec -T app php artisan db:seed --force

echo "==> Verifying stack..."
chmod +x testing/smoke-test.sh
./testing/smoke-test.sh

echo "==> Starting remaining services..."
docker-compose up -d

echo ""
echo "Stack ready:"
echo "  API:      http://localhost:8081/api/v1"
echo "  Frontend: http://localhost:5174"
echo "  Login:    admin@pip.local / password"
echo ""
echo "Run smoke tests: ./testing/smoke-test.sh"
