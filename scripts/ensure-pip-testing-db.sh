#!/usr/bin/env bash
# Ensure the local pip_testing database exists with PostGIS enabled.
# Feature tests (phpunit.xml) use this DB so RefreshDatabase does not wipe `pip`.
#
# Usage:
#   bash scripts/ensure-pip-testing-db.sh
set -euo pipefail

CONTAINER="${PIP_POSTGRES_CONTAINER:-}"

if [[ -z "$CONTAINER" ]]; then
  CONTAINER="$(docker ps --format '{{.Names}}' | grep -E 'pip_postgres' | head -1 || true)"
fi

if [[ -z "$CONTAINER" ]]; then
  echo "No running pip postgres container found. Start the lean stack first:" >&2
  echo "  cd PIP && docker-compose up -d postgres" >&2
  exit 1
fi

echo "Using postgres container: $CONTAINER"

exists="$(docker exec "$CONTAINER" psql -U pip -d pip -Atc "SELECT 1 FROM pg_database WHERE datname = 'pip_testing'")"
if [[ "$exists" != "1" ]]; then
  docker exec "$CONTAINER" psql -U pip -d pip -c "CREATE DATABASE pip_testing OWNER pip;"
fi

docker exec "$CONTAINER" psql -U pip -d pip_testing -c "CREATE EXTENSION IF NOT EXISTS postgis;"
docker exec "$CONTAINER" psql -U pip -d pip_testing -Atc "SELECT 'postgis=' || PostGIS_Version();"
echo "pip_testing ready."
