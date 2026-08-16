#!/usr/bin/env bash
# Run Composer against PIP/backend with host UID ownership (bind-mount safe).
#
# Host PHP is often 8.2 without pcov; Contabo/CI use 8.3. Prefer this wrapper
# over `docker-compose exec app composer …` (that runs as root and leaves
# vendor/bin owned by nobody/root, blocking Infection's CLI proxy).
#
# Usage:
#   ./scripts/pip-composer.sh install
#   ./scripts/pip-composer.sh update infection/infection
#   ./scripts/pip-composer.sh dump-autoload
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BACKEND="$ROOT/PIP/backend"
UID_GID="$(id -u):$(id -g)"

if [[ ! -f "$BACKEND/composer.json" ]]; then
  echo "error: missing $BACKEND/composer.json" >&2
  exit 1
fi

# Ensure dirs Composer / artisan post-scripts need are writable by the host user.
docker run --rm -v "$BACKEND:/app" alpine \
  sh -c "mkdir -p /app/bootstrap/cache /app/storage/logs /app/vendor/bin && chown -R ${UID_GID} /app/bootstrap/cache /app/storage /app/vendor"

exec docker run --rm \
  --user "$UID_GID" \
  -v "$BACKEND:/app" \
  -w /app \
  -e COMPOSER_HOME=/tmp/composer \
  composer:2 \
  composer "$@"
