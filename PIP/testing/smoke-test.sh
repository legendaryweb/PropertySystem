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
# WORKAROUND: Backend inconsistently sets either XSRF-TOKEN (default) or pip-xsrf-token (custom).
# Laravel validates against whichever cookie it sent, so try default first, then fall back to custom.
for XSRF_COOKIE_NAME in "XSRF-TOKEN" "pip-xsrf-token"; do
  XSRF_RAW=$(grep -F "$XSRF_COOKIE_NAME" "$COOKIE_JAR" | tail -1 | awk '{print $NF}' 2>/dev/null || true)
  if [[ -n "$XSRF_RAW" ]]; then
    # URL-decode the cookie value for use in HTTP headers
    XSRF=$(python3 -c "import sys,urllib.parse; print(urllib.parse.unquote('$XSRF_RAW'))" 2>/dev/null || echo "$XSRF_RAW")
    break
  fi
done
if [[ -z "$XSRF" ]]; then
  XSRF=""
fi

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

# Refresh XSRF after session (session regeneration issues a new token)
# Try both cookie names in case backend behavior changed
for XSRF_COOKIE_NAME in "XSRF-TOKEN" "pip-xsrf-token"; do
  XSRF_RAW=$(grep -F "$XSRF_COOKIE_NAME" "$COOKIE_JAR" | tail -1 | awk '{print $NF}' 2>/dev/null || true)
  if [[ -n "$XSRF_RAW" ]]; then
    XSRF=$(python3 -c "import sys,urllib.parse; print(urllib.parse.unquote('$XSRF_RAW'))" 2>/dev/null || echo "$XSRF_RAW")
    break
  fi
done
if [[ -z "$XSRF" ]]; then
  XSRF=""
fi

# Debug: Always log token status after login for diagnosis  
if [[ -z "$XSRF" ]]; then
  log "  DEBUG: XSRF token is EMPTY after login!"
  log "  DEBUG: Looking for cookie: $XSRF_COOKIE_NAME"
  log "  DEBUG: Cookie jar has $(wc -l < "$COOKIE_JAR") lines"
else
  log "  DEBUG: XSRF token extracted (length: ${#XSRF}, first 10 chars: ${XSRF:0:10}...)"
  log "  DEBUG: Cookie jar contents:"
  cat "$COOKIE_JAR" >> "$REPORT"
fi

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

# 8b. Knowledge facts (shared intelligence read)
facts_status=$(curl -s -o /dev/null -w "%{http_code}" -b "$COOKIE_JAR" \
  "${CURL_ORIGIN[@]}" \
  -H "Accept: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
  "$API_BASE/api/v1/knowledge/facts")
assert_status "GET /knowledge/facts" "200" "$facts_status"

# 8c. Write round trips: ingest + deal dismiss
log ""
log "--- Write round trips ---"

# Debug: Log XSRF token value and length before POST
log "  DEBUG: Before POST - XSRF length: ${#XSRF}, token preview: ${XSRF:0:80}..."
log "  DEBUG: All cookies in jar after login:"
cat "$COOKIE_JAR" | while read line; do
  if [[ ! "$line" =~ ^# ]]; then
    log "    COOKIE: $line"
  fi
done

# Debug: Try verbose curl to see actual request/response
log "  DEBUG: Attempting POST with verbose curl output..."
INGEST_PAYLOAD='{"type":"property_listing","address":"Smoke Test Listing","listing_price":1250000,"external_source":"smoke-test","external_id":"smoke-listing-1"}'
curl -v -w "\n%{http_code}" -b "$COOKIE_JAR" \
  "${CURL_ORIGIN[@]}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  -H "X-XSRF-TOKEN: $XSRF" \
  -X POST "$API_BASE/api/v1/ingest" \
  -d "$INGEST_PAYLOAD" 2>&1 | tee -a "$REPORT" | grep -E '^[><*]|^HTTP|^\{' | head -50

# Now run the actual test
ingest_response=$(curl -s -w "\n%{http_code}" -b "$COOKIE_JAR" \
  "${CURL_ORIGIN[@]}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
  -X POST "$API_BASE/api/v1/ingest" \
  -d "$INGEST_PAYLOAD")
ingest_status=$(echo "$ingest_response" | tail -1)
ingest_json=$(echo "$ingest_response" | sed '$d')
assert_status "POST /ingest (property_listing)" "201" "$ingest_status"
echo "$ingest_json" >> "$REPORT"

property_id=$(echo "$ingest_json" | python3 -c "import sys,json; print(json.load(sys.stdin)['data']['property_id'])" 2>/dev/null || echo "")
if [[ -n "$property_id" ]]; then
  prop_status=$(curl -s -o /dev/null -w "%{http_code}" -b "$COOKIE_JAR" \
    "${CURL_ORIGIN[@]}" \
    -H "Accept: application/json" \
    -H "X-Requested-With: XMLHttpRequest" \
    ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
    "$API_BASE/api/v1/properties/$property_id")
  assert_status "GET /properties/{ingested_id}" "200" "$prop_status"
else
  log "  FAIL  POST /ingest (missing property_id in response)"
  fail=$((fail + 1))
fi

NOTE_PAYLOAD='{"type":"manual_note","entity_type":"property","entity_id":1,"content":"Smoke test observation"}'
note_response=$(curl -s -w "\n%{http_code}" -b "$COOKIE_JAR" \
  "${CURL_ORIGIN[@]}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
  -X POST "$API_BASE/api/v1/ingest" \
  -d "$NOTE_PAYLOAD")
note_status=$(echo "$note_response" | tail -1)
assert_status "POST /ingest (manual_note)" "201" "$note_status"

deals_body=$(curl -s -b "$COOKIE_JAR" \
  "${CURL_ORIGIN[@]}" \
  -H "Accept: application/json" \
  -H "X-Requested-With: XMLHttpRequest" \
  ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
  "$API_BASE/api/v1/deals")
deal_id=$(echo "$deals_body" | python3 -c "import sys,json; d=json.load(sys.stdin)['data']; print(d[0]['id'] if d else '')" 2>/dev/null || echo "")

if [[ -n "$deal_id" ]]; then
  dismiss_status=$(curl -s -o /dev/null -w "%{http_code}" -b "$COOKIE_JAR" \
    "${CURL_ORIGIN[@]}" \
    -H "Accept: application/json" \
    -H "X-Requested-With: XMLHttpRequest" \
    ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
    -X PATCH "$API_BASE/api/v1/deals/$deal_id/dismiss")
  assert_status "PATCH /deals/{id}/dismiss" "200" "$dismiss_status"

  deal_detail=$(curl -s -b "$COOKIE_JAR" \
    "${CURL_ORIGIN[@]}" \
    -H "Accept: application/json" \
    -H "X-Requested-With: XMLHttpRequest" \
    ${XSRF:+-H "X-XSRF-TOKEN: $XSRF"} \
    "$API_BASE/api/v1/deals/$deal_id")
  deal_stage=$(echo "$deal_detail" | python3 -c "import sys,json; print(json.load(sys.stdin)['data']['stage'])" 2>/dev/null || echo "")
  if [[ "$deal_stage" == "dismissed" ]]; then
    log "  PASS  Deal dismissed (stage=dismissed)"
    pass=$((pass + 1))
  else
    log "  FAIL  Deal dismiss verification (expected dismissed, got $deal_stage)"
    fail=$((fail + 1))
  fi
else
  log "  SKIP  Deal dismiss round trip (no deals present)"
fi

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
