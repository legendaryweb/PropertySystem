#!/usr/bin/env bash
# Bootstrap the PIP stack: install deps, migrate, seed
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

echo "==> Starting infrastructure..."
docker-compose up -d postgres redis nginx app

echo "==> Waiting for PostgreSQL..."
until docker-compose exec -T postgres pg_isready -U pip -d pip >/dev/null 2>&1; do
  sleep 1
done

echo "==> Installing PHP dependencies..."
docker-compose run --rm --no-deps -e DB_WAIT_MAX_ATTEMPTS=1 app composer install --no-interaction --no-progress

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
