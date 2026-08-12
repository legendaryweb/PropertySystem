#!/usr/bin/env bash
# PIP smoke tests — run against a live local stack (docker-compose up)
set -euo pipefail

API_BASE="${API_BASE:-http://localhost:8081}"
FRONTEND_URL="${FRONTEND_URL:-http://localhost:5174}"
COOKIE_JAR="$(mktemp)"
REPORT_DIR="$(dirname "$0")/reports"
mkdir -p "$REPORT_DIR"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
REPORT="$REPORT_DIR/smoke_${TIMESTAMP}.log"

pass=0
fail=0

log() { echo "$1" | tee -a "$REPORT"; }

assert_status() {
  local name="$1"
  local expected="$2"
  local actual="$3"
  if [[ "$actual" == "$expected" ]]; then
    log "  PASS  $name (HTTP $actual)"
    pass=$((pass + 1))
  else
    log "  FAIL  $name (expected HTTP $expected, got $actual)"
    fail=$((fail + 1))
  fi
}

log "=== PIP Smoke Tests ==="
log "API: $API_BASE"
log "Time: $(date -Iseconds)"
log ""

# 1. Health check
log "--- Infrastructure ---"
status=$(curl -s -o /dev/null -w "%{http_code}" "$API_BASE/up" || echo "000")
assert_status "Health endpoint /up" "200" "$status"

# 2. CSRF cookie (include SPA origin so Sanctum enables sessions)
ORIGIN="${FRONTEND_ORIGIN:-$FRONTEND_URL}"
CURL_ORIGIN=(-H "Origin: $ORIGIN" -H "Referer: ${ORIGIN}/")

status=$(curl -s -o /dev/null -w "%{http_code}" -c "$COOKIE_JAR" "${CURL_ORIGIN[@]}" "$API_BASE/sanctum/csrf-cookie" || echo "000")
assert_status "Sanctum CSRF cookie" "204" "$status"

# Extract XSRF token for Laravel
XSRF=$(grep XSRF-TOKEN "$COOKIE_JAR" | awk '{print $NF}' | python3 -c "import sys,urllib.parse; print(urllib.parse.unquote(sys.stdin.read().strip()))" 2>/dev/null || true)

# 3. Login
log ""
log "--- Authentication ---"
login_body='{"email":"admin@pip.local","password":"password"}'
login_response=$(curl -s -w "\n%{http_code}" -b "$COOKIE_JAR" -c "$COOKIE_JAR" \
  "${CURL_ORIGIN[@]}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
  -X POST "$API_BASE/api/v1/auth/login" \
  -d "$login_body")
login_status=$(echo "$login_response" | tail -1)
login_json=$(echo "$login_response" | sed '$d')
assert_status "Login admin@pip.local" "200" "$login_status"
echo "$login_json" >> "$REPORT"

# Refresh XSRF after session
XSRF=$(grep XSRF-TOKEN "$COOKIE_JAR" | awk '{print $NF}' | python3 -c "import sys,urllib.parse; print(urllib.parse.unquote(sys.stdin.read().strip()))" 2>/dev/null || true)

# 4. Authenticated user
user_response=$(curl -s -w "\n%{http_code}" -b "$COOKIE_JAR" \
  "${CURL_ORIGIN[@]}" \
  -H "Accept: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
  "$API_BASE/api/v1/auth/user")
user_status=$(echo "$user_response" | tail -1)
assert_status "GET /auth/user" "200" "$user_status"

# 5. Dashboard
log ""
log "--- API endpoints ---"
dash_response=$(curl -s -w "\n%{http_code}" -b "$COOKIE_JAR" \
  "${CURL_ORIGIN[@]}" \
  -H "Accept: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
  "$API_BASE/api/v1/dashboard/summary")
dash_status=$(echo "$dash_response" | tail -1)
assert_status "GET /dashboard/summary" "200" "$dash_status"

# 6. Properties list
props_status=$(curl -s -o /dev/null -w "%{http_code}" -b "$COOKIE_JAR" \
  "${CURL_ORIGIN[@]}" \
  -H "Accept: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
  "$API_BASE/api/v1/properties")
assert_status "GET /properties" "200" "$props_status"

# 7. Deals list
deals_status=$(curl -s -o /dev/null -w "%{http_code}" -b "$COOKIE_JAR" \
  "${CURL_ORIGIN[@]}" \
  -H "Accept: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
  "$API_BASE/api/v1/deals")
assert_status "GET /deals" "200" "$deals_status"

# 8. Search
search_status=$(curl -s -o /dev/null -w "%{http_code}" -b "$COOKIE_JAR" \
  "${CURL_ORIGIN[@]}" \
  -H "Accept: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
  "$API_BASE/api/v1/search?q=test")
assert_status "GET /search" "200" "$search_status"

# 9. Unauthenticated should 401
unauth_status=$(curl -s -o /dev/null -w "%{http_code}" \
  -H "Accept: application/json" \
  "$API_BASE/api/v1/dashboard/summary")
assert_status "Unauthenticated request returns 401" "401" "$unauth_status"

# 10. Frontend (if running)
log ""
log "--- Frontend ---"
fe_status=$(curl -s -o /dev/null -w "%{http_code}" "$FRONTEND_URL/" 2>/dev/null || echo "000")
if [[ "$fe_status" == "200" ]]; then
  assert_status "Frontend dev server" "200" "$fe_status"

  # 11. Frontend proxy auth (same path the browser uses)
  fe_cookie="$(mktemp)"
  curl -s -c "$fe_cookie" "${CURL_ORIGIN[@]}" "$FRONTEND_URL/sanctum/csrf-cookie" >/dev/null
  fe_xsrf=$(grep XSRF-TOKEN "$fe_cookie" | awk '{print $NF}' | python3 -c "import sys,urllib.parse; print(urllib.parse.unquote(sys.stdin.read().strip()))" 2>/dev/null || true)
  fe_login_status=$(curl -s -o /dev/null -w "%{http_code}" -b "$fe_cookie" -c "$fe_cookie" \
    "${CURL_ORIGIN[@]}" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -H "X-XSRF-TOKEN: $fe_xsrf" \
    -X POST "$FRONTEND_URL/api/v1/auth/login" \
    -d "$login_body")
  assert_status "Frontend proxy login" "200" "$fe_login_status"
  rm -f "$fe_cookie"
else
  log "  SKIP  Frontend dev server (not running at $FRONTEND_URL)"
fi

rm -f "$COOKIE_JAR"

log ""
log "=== Results: $pass passed, $fail failed ==="
log "Report: $REPORT"

if [[ "$fail" -gt 0 ]]; then
  exit 1
fi
