#!/usr/bin/env bash
# Create pmd + tax databases and roles on a Postgres cluster (idempotent).
#
# Contabo (cluster superuser is postgres):
#   sudo -u postgres bash scripts/create-ecosystem-dbs.sh
#
# Local Docker (POSTGRES_USER=pip is the superuser):
#   docker-compose exec -T -e PGUSER=pip -e PGDATABASE=pip \
#     -e PMD_PASSWORD=pmd -e TAX_PASSWORD=tax postgres \
#     bash -s < scripts/create-ecosystem-dbs.sh
set -euo pipefail

PMD_PASSWORD="${PMD_PASSWORD:-pmd}"
TAX_PASSWORD="${TAX_PASSWORD:-tax}"
PGUSER="${PGUSER:-${POSTGRES_USER:-pip}}"
PGDATABASE="${PGDATABASE:-${POSTGRES_DB:-pip}}"
export PGUSER PGDATABASE

psql -v ON_ERROR_STOP=1 <<SQL
DO \$\$
BEGIN
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'pmd') THEN
    CREATE ROLE pmd LOGIN PASSWORD '${PMD_PASSWORD}';
  END IF;
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'tax') THEN
    CREATE ROLE tax LOGIN PASSWORD '${TAX_PASSWORD}';
  END IF;
END
\$\$;

SELECT 'CREATE DATABASE pmd OWNER pmd'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'pmd')\gexec
SELECT 'CREATE DATABASE tax OWNER tax'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'tax')\gexec

REVOKE ALL ON DATABASE pmd FROM PUBLIC;
REVOKE ALL ON DATABASE tax FROM PUBLIC;
GRANT ALL ON DATABASE pmd TO pmd;
GRANT ALL ON DATABASE tax TO tax;
SQL

echo "pmd/tax databases and roles ensured."
psql -Atc "SELECT datname FROM pg_database WHERE datname IN ('pip','pmd','tax') ORDER BY 1;"
