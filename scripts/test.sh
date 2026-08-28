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

# Integration/Functional mutate a database. Never run those suites from the
# live Contabo tree (`/opt/propertysystem`) unless an operator explicitly opts
# in against a *_testing database. CI and local checkouts are unaffected.
if [[ "$PROFILE" != "fast" && "${PROPERTYSYSTEM_ALLOW_DB_TESTS:-}" != "1" && "$ROOT" == "/opt/propertysystem" ]]; then
  echo "error: refusing '${PROFILE}' tests on the live deploy tree (${ROOT})." >&2
  echo "Integration/Functional suites must not run against live pip/pmd/tax." >&2
  echo "On Contabo use: API_BASE=http://127.0.0.1 PIP/testing/smoke-test.sh" >&2
  echo "Override only with PROPERTYSYSTEM_ALLOW_DB_TESTS=1 and a *_testing database." >&2
  exit 1
fi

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
  if [[ -n "$APP" && "$APP" != "pip" ]]; then
    return 0
  fi
  echo "== smoke test =="
  "$ROOT/PIP/testing/smoke-test.sh"
}

run_acceptance() {
  if [[ "$PROFILE" != "full" || ! -d "$ROOT/tests-e2e" ]]; then
    return 0
  fi
  local spec="pip-critical.spec.ts"
  local url="${FRONTEND_URL:-http://localhost:5174}"
  if [[ "${APP:-}" == "pmd" ]]; then
    spec="pmd-critical.spec.ts"
    url="${FRONTEND_URL:-http://localhost:5176}"
  elif [[ -n "$APP" && "$APP" != "pip" ]]; then
    return 0
  fi
  echo "== playwright ${spec} (${url}) =="
  (cd "$ROOT/tests-e2e" && FRONTEND_URL="$url" npx playwright test "$spec")
}
run_pip_mcp() {
  if [[ "$PROFILE" != "fast" ]]; then
    return 0
  fi
  if [[ -n "$APP" && "$APP" != "pip" ]]; then
    return 0
  fi
  echo "== PIP-MCP unit tests =="
  (cd "$ROOT/PIP/mcp" && python3 -m unittest discover -s tests -v)
}

if [[ -n "$APP" ]]; then
  run_backend "$APP"
  run_frontend "$APP"
  run_pip_mcp
  run_smoke
  run_acceptance
else
  for app in pip pmd tax ds; do
    run_backend "$app"
    run_frontend "$app"
  done
  run_pip_mcp
  run_smoke
  run_acceptance
fi

echo "done ($PROFILE)"
