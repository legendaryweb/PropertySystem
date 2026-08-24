#!/usr/bin/env bash
# Bring the local PropertySystem stack up and ensure the TAX admin login exists.
#
# Usage: ./scripts/dev-up.sh
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

echo "== PIP compose =="
cd "$ROOT/PIP"
if docker-compose ps >/dev/null 2>&1; then
  docker-compose up -d
else
  docker compose up -d
fi

echo "== wait for postgres =="
for _ in $(seq 1 30); do
  if docker exec pip_app_1 php -r 'exit(0);' >/dev/null 2>&1; then
    break
  fi
  sleep 1
done

echo "== PIP admin login =="
docker exec pip_app_1 php artisan db:seed --force >/dev/null || true

echo "== TAX admin login =="
if docker ps --format '{{.Names}}' | grep -qx tax-api; then
  docker start tax-api >/dev/null
  docker exec tax-api php artisan tax:ensure-admin
else
  echo "tax-api container is not running. Start it, then: docker exec tax-api php artisan tax:ensure-admin"
fi

echo
echo "PIP UI  http://localhost:5174   admin@pip.local / password"
echo "TAX UI  http://localhost:5175   admin@tax.local / password"
echo "PIP API http://localhost:8081"
echo "TAX API http://localhost:8082"
