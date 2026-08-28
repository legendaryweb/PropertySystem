#!/usr/bin/env bash
# Fail if backend/.env is missing any key declared in PIP/.env.example.
# Same contract for local Docker and Contabo (OPS-4).
#
# Usage:
#   scripts/check-env-drift.sh
#   scripts/check-env-drift.sh /path/to/backend/.env
#   scripts/check-env-drift.sh /path/to/backend/.env /path/to/.env.example
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
EXAMPLE="${2:-$ROOT/PIP/.env.example}"
ENV_FILE="${1:-$ROOT/PIP/backend/.env}"

if [[ ! -f "$EXAMPLE" ]]; then
  echo "Missing example: $EXAMPLE" >&2
  exit 2
fi

if [[ ! -f "$ENV_FILE" ]]; then
  echo "Missing env file: $ENV_FILE" >&2
  exit 2
fi

missing=0
while IFS= read -r key; do
  [[ -z "$key" ]] && continue
  if ! grep -qE "^${key}=" "$ENV_FILE"; then
    echo "MISSING: $key"
    missing=$((missing + 1))
  fi
done < <(grep -E '^[A-Z][A-Z0-9_]*=' "$EXAMPLE" | cut -d= -f1 | sort -u)

if [[ "$missing" -gt 0 ]]; then
  echo "Env drift: $missing key(s) in $EXAMPLE are absent from $ENV_FILE" >&2
  exit 1
fi

echo "Env keys OK: $ENV_FILE matches $EXAMPLE"
