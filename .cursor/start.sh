#!/usr/bin/env bash
# Per-boot service reconciliation for the PropertySystem dev environment.
# Brings up PostgreSQL and Redis. Idempotent: safe to run repeatedly.
set -euo pipefail

echo "==> Ensuring PostgreSQL is running..."
if ! pg_isready -q -h 127.0.0.1 -p 5432 2>/dev/null; then
  sudo pg_ctlcluster 16 main start 2>/dev/null || true
fi
for _ in $(seq 1 30); do
  if pg_isready -q -h 127.0.0.1 -p 5432 2>/dev/null; then
    break
  fi
  sleep 1
done
pg_isready -h 127.0.0.1 -p 5432 || { echo "PostgreSQL did not become ready" >&2; exit 1; }

echo "==> Ensuring Redis is running..."
if ! redis-cli ping >/dev/null 2>&1; then
  sudo redis-server --daemonize yes --dir /var/lib/redis
fi
for _ in $(seq 1 15); do
  if redis-cli ping >/dev/null 2>&1; then
    break
  fi
  sleep 1
done
redis-cli ping >/dev/null 2>&1 || { echo "Redis did not become ready" >&2; exit 1; }

echo "==> Services ready (PostgreSQL:5432, Redis:6379)."
