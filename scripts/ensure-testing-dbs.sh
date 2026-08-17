#!/usr/bin/env bash
# Provision per-app *_testing databases idempotently, each with PostGIS enabled.
#
# Generalises the old ensure-pip-testing-db.sh to cover pip, pmd and tax (M §9).
# The PMD/TAX backends do not exist yet, but their test databases are created
# ahead of Phases 5.0 / 6.0 so the first engine test never hits a missing DB.
#
# Usage:
#   bash scripts/ensure-testing-dbs.sh            # pip, pmd and tax
#   bash scripts/ensure-testing-dbs.sh pip        # just pip
#   bash scripts/ensure-testing-dbs.sh pmd tax    # a subset
#
# Env overrides: POSTGRES_CONTAINER, POSTGRES_ADMIN_USER (default pip),
#                POSTGRES_ADMIN_DB (default pip).
set -euo pipefail

# app -> database owner role (the role also names the app's database).
declare -A APPS=(
  [pip]=pip
  [pmd]=pmd
  [tax]=tax
)

APPS_TO_ENSURE=("$@")
if [[ ${#APPS_TO_ENSURE[@]} -eq 0 ]]; then
  APPS_TO_ENSURE=(pip pmd tax)
fi

for app in "${APPS_TO_ENSURE[@]}"; do
  if [[ -z "${APPS[$app]:-}" ]]; then
    echo "Unknown app '$app' (expected pip|pmd|tax)." >&2
    exit 2
  fi
done

CONTAINER="${POSTGRES_CONTAINER:-}"
if [[ -z "$CONTAINER" ]]; then
  CONTAINER="$(docker ps --format '{{.Names}}' | grep -E 'postgres' | head -1 || true)"
fi

if [[ -z "$CONTAINER" ]]; then
  echo "No running postgres container found. Start the lean stack first:" >&2
  echo "  cd PIP && docker compose up -d postgres" >&2
  exit 1
fi

echo "Using postgres container: $CONTAINER"

# Local Docker's cluster superuser is `pip` (POSTGRES_USER=pip); Contabo uses
# `postgres`, so both are overridable.
ADMIN_USER="${POSTGRES_ADMIN_USER:-pip}"
ADMIN_DB="${POSTGRES_ADMIN_DB:-pip}"

for app in "${APPS_TO_ENSURE[@]}"; do
  owner="${APPS[$app]}"
  db="${app}_testing"

  # Create the owner role if missing. `pmd`/`tax` normally come from
  # create-ecosystem-dbs.sh; `pip` is the cluster superuser and always exists.
  if [[ "$(docker exec "$CONTAINER" psql -U "$ADMIN_USER" -d "$ADMIN_DB" -Atc \
      "SELECT 1 FROM pg_roles WHERE rolname = '${owner}'")" != "1" ]]; then
    docker exec "$CONTAINER" psql -U "$ADMIN_USER" -d "$ADMIN_DB" \
      -c "CREATE ROLE ${owner} LOGIN PASSWORD '${owner}';"
  fi

  if [[ "$(docker exec "$CONTAINER" psql -U "$ADMIN_USER" -d "$ADMIN_DB" -Atc \
      "SELECT 1 FROM pg_database WHERE datname = '${db}'")" != "1" ]]; then
    docker exec "$CONTAINER" psql -U "$ADMIN_USER" -d "$ADMIN_DB" \
      -c "CREATE DATABASE ${db} OWNER ${owner};"
  fi

  # Extension install runs as the superuser, not the owner (PostGIS needs it).
  docker exec "$CONTAINER" psql -U "$ADMIN_USER" -d "$db" \
    -c "CREATE EXTENSION IF NOT EXISTS postgis;"
  version="$(docker exec "$CONTAINER" psql -U "$ADMIN_USER" -d "$db" -Atc "SELECT PostGIS_Version();")"
  echo "${db} ready (${version})."
done
