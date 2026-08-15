#!/usr/bin/env bash
# Fallback: rsync local tree to Contabo /opt/propertysystem (preserves live .env).
# Preferred path (OPS-1): Contabo has a read-only GitHub deploy key — run
#   ssh root@HOST 'bash /opt/propertysystem/scripts/deploy.sh'
# which fetches origin/main (or DEPLOY_REF) then builds/migrates.
# Keep this script for emergency pushes of unpushed local commits.
set -euo pipefail

HOST="${CONTABO_HOST:-169.58.168.18}"
REMOTE_ROOT="${PROPERTYSYSTEM_ROOT:-/opt/propertysystem}"
REPO_ROOT="$(cd "$(dirname "$0")/.." && pwd)"

cd "$REPO_ROOT"

echo "==> Rsync $REPO_ROOT -> root@$HOST:$REMOTE_ROOT"
rsync -az --delete \
  --exclude 'PIP/backend/.env' \
  --exclude 'PIP/backend/vendor/' \
  --exclude 'PIP/backend/storage/' \
  --exclude 'PIP/backend/bootstrap/cache/' \
  --exclude 'PIP/backend/node_modules/' \
  --exclude 'PIP/frontend/node_modules/' \
  --exclude 'PIP/frontend/dist/' \
  --exclude '**/node_modules/' \
  --exclude 'docs/memory/LOCAL_MEMORY.md' \
  --exclude 'Property Intelligence Ecosystem Master Project Plan.pdf' \
  ./ "root@${HOST}:${REMOTE_ROOT}/"

echo "==> Restore perms hint (run deploy.sh on server after sync)"
ssh -o BatchMode=yes "root@${HOST}" \
  "chown -R pip:pip ${REMOTE_ROOT} && \
   chown -R pip:www-data ${REMOTE_ROOT}/PIP/backend/storage ${REMOTE_ROOT}/PIP/backend/bootstrap/cache && \
   chmod -R ug+rwX ${REMOTE_ROOT}/PIP/backend/storage ${REMOTE_ROOT}/PIP/backend/bootstrap/cache && \
   test -f ${REMOTE_ROOT}/PIP/backend/.env && echo ENV_OK || echo ENV_MISSING"

echo "Sync complete. Next: ssh root@${HOST} 'bash ${REMOTE_ROOT}/scripts/deploy.sh'"
