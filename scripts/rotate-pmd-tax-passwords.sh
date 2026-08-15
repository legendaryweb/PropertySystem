#!/usr/bin/env bash
# OPS-3: rotate Postgres role passwords for empty bootstrap DBs `pmd` and `tax`.
# Does not touch `pip`. Prints new passwords once — store them in LOCAL_MEMORY.md
# (gitignored), never commit them.
#
# Contabo:
#   sudo -u postgres bash scripts/rotate-pmd-tax-passwords.sh
#
# Local Docker (POSTGRES_USER=pip is superuser):
#   docker-compose exec -T -e PGUSER=pip -e PGDATABASE=pip postgres \
#     bash -s < scripts/rotate-pmd-tax-passwords.sh
set -euo pipefail

PGUSER="${PGUSER:-${POSTGRES_USER:-postgres}}"
PGDATABASE="${PGDATABASE:-postgres}"
export PGUSER PGDATABASE

gen_pw() {
  # URL-safe-ish: alnum only, 32 chars
  openssl rand -base64 48 | tr -dc 'A-Za-z0-9' | head -c 32
}

PMD_PASSWORD="${PMD_PASSWORD:-$(gen_pw)}"
TAX_PASSWORD="${TAX_PASSWORD:-$(gen_pw)}"

psql -v ON_ERROR_STOP=1 <<SQL
DO \$\$
BEGIN
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'pmd') THEN
    RAISE EXCEPTION 'role pmd does not exist — run create-ecosystem-dbs.sh first';
  END IF;
  IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'tax') THEN
    RAISE EXCEPTION 'role tax does not exist — run create-ecosystem-dbs.sh first';
  END IF;
END
\$\$;

ALTER ROLE pmd WITH PASSWORD '${PMD_PASSWORD}';
ALTER ROLE tax WITH PASSWORD '${TAX_PASSWORD}';
SQL

echo "pmd/tax passwords rotated."
echo "PMD_PASSWORD=${PMD_PASSWORD}"
echo "TAX_PASSWORD=${TAX_PASSWORD}"
echo "Store these in docs/memory/LOCAL_MEMORY.md (gitignored). Do not commit."
