#!/usr/bin/env bash
# Pull a sanitised dump of the live Contabo `pip` database into local Docker Postgres.
# Requires: SSH to Contabo as root, local `docker compose` with service `postgres`.
set -euo pipefail

HOST="${CONTABO_HOST:-169.58.168.18}"
REMOTE_DB="${REMOTE_DB:-pip}"
LOCAL_COMPOSE_DIR="${LOCAL_COMPOSE_DIR:-$(cd "$(dirname "$0")/../PIP" && pwd)}"
LOCAL_SERVICE="${LOCAL_SERVICE:-postgres}"
LOCAL_DB="${LOCAL_DB:-pip}"
LOCAL_USER="${LOCAL_USER:-pip}"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

echo "==> Dumping $REMOTE_DB from $HOST"
ssh -o BatchMode=yes "root@${HOST}" \
  "sudo -u postgres pg_dump --format=plain --no-owner --no-acl ${REMOTE_DB}" \
  > "$TMP/pip.sql"

# Light sanitisation: wipe sessions / password reset tokens (keep users for login testing)
echo "==> Sanitising sessions / password_reset_tokens"
python3 - <<'PY' "$TMP/pip.sql" "$TMP/pip.sanitised.sql"
import sys, re
src, dst = sys.argv[1], sys.argv[2]
text = open(src, "r", encoding="utf-8", errors="replace").read()
for table in ("sessions", "password_reset_tokens", "cache", "cache_locks", "jobs", "job_batches", "failed_jobs"):
    # Drop COPY data blocks for noisy/runtime tables
    text = re.sub(
        rf"COPY public\.{table} .*?;\n(?:.*\n)*?\\\.\n",
        f"-- sanitised: skipped COPY for {table}\n",
        text,
        flags=re.MULTILINE,
    )
open(dst, "w", encoding="utf-8").write(text)
print("wrote", dst)
PY

echo "==> Loading into local Docker ($LOCAL_SERVICE / $LOCAL_DB)"
cd "$LOCAL_COMPOSE_DIR"
docker-compose exec -T "$LOCAL_SERVICE" \
  psql -U "$LOCAL_USER" -d postgres -v ON_ERROR_STOP=1 \
  -c "SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = '${LOCAL_DB}' AND pid <> pg_backend_pid();" \
  -c "DROP DATABASE IF EXISTS ${LOCAL_DB};" \
  -c "CREATE DATABASE ${LOCAL_DB} OWNER ${LOCAL_USER};"

docker-compose exec -T "$LOCAL_SERVICE" \
  psql -U "$LOCAL_USER" -d "$LOCAL_DB" -v ON_ERROR_STOP=1 < "$TMP/pip.sanitised.sql"

echo "Done. Local ${LOCAL_DB} refreshed from live (sessions/cache/jobs stripped)."
