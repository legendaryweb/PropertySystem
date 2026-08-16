#!/usr/bin/env bash
# Ecosystem test orchestrator.
#
# Usage:
#   ./scripts/test.sh <fast|standard|full> [pip|pmd|tax|ds]
#
#   fast     — Unit + Architecture (+ frontend vitest). No Docker, no DB.
#   standard — + Integration + Functional (requires Docker + *_testing DB).
#   full     — + acceptance (Playwright) + smoke test.
#
# Omit the app to run every app that has a backend suite.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PROFILE="${1:-fast}"
APP="${2:-}"

case "$PROFILE" in
  fast) ;;
  standard) ;;
  full) ;;
  *) echo "error: unknown profile '${PROFILE}' (expected fast|standard|full)" >&2; exit 2 ;;
esac

declare -A BACKEND=(
  [pip]=PIP/backend
  [pmd]=PMD/backend
  [tax]=TAX/backend
  [ds]=DS/backend
)
declare -A FRONTEND=(
  [pip]=PIP/frontend
  [pmd]=PMD
  [tax]=TAX
  [ds]=DS
)

composer_script() {
  case "$1" in
    fast) echo "test:fast" ;;
    standard|full) echo "test:standard" ;;
  esac
}

run_backend() {
  local app="$1" dir="${BACKEND[$1]:-}"
  if [[ -z "$dir" || ! -f "$ROOT/$dir/composer.json" ]]; then
    echo "skip backend $app (no $dir/composer.json)"
    return 0
  fi
  echo "== backend $app: composer $(composer_script "$PROFILE") =="
  (cd "$ROOT/$dir" && composer run "$(composer_script "$PROFILE")")
}

run_frontend() {
  local app="$1" pkg="${FRONTEND[$1]:-}"
  if [[ "$PROFILE" != "fast" || -z "$pkg" || ! -f "$ROOT/$pkg/package.json" ]]; then
    return 0
  fi
  if ! grep -q '"test"' "$ROOT/$pkg/package.json"; then
    return 0
  fi
  echo "== frontend $app: vitest =="
  (cd "$ROOT/$pkg" && npm run test -- --run)
}

run_smoke() {
  if [[ "$PROFILE" != "full" || ! -x "$ROOT/PIP/testing/smoke-test.sh" ]]; then
    return 0
  fi
  echo "== smoke test =="
  "$ROOT/PIP/testing/smoke-test.sh"
}

if [[ -n "$APP" ]]; then
  run_backend "$APP"
  run_frontend "$APP"
  run_smoke
else
  for app in pip pmd tax ds; do
    run_backend "$app"
    run_frontend "$app"
  done
  run_smoke
fi

echo "done ($PROFILE)"
