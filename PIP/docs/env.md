# PIP environment — live vs local

Same keys everywhere ([`PIP/.env.example`](../.env.example)). Only values differ. Real secrets live in `PIP/backend/.env` on each machine (gitignored).

Check for drift before deploy (local or Contabo):

```bash
./scripts/check-env-drift.sh
./scripts/check-env-drift.sh /opt/propertysystem/PIP/backend/.env   # on Contabo
```

## Value sets

| Key | Local (Docker lean) | Live (Contabo) |
|-----|---------------------|----------------|
| `APP_ENV` | `local` | `production` |
| `APP_DEBUG` | `true` | `false` |
| `APP_URL` | `http://localhost:8081` | `http://169.58.168.18` (or future HTTPS domain) |
| `DB_HOST` | `postgres` (Compose override) | `127.0.0.1` |
| `DB_DATABASE` / user / pass | `pip` / `pip` / `pip` | `pip` / `pip` / (server secret) |
| `REDIS_HOST` | `redis` (Compose override) | `127.0.0.1` |
| `SANCTUM_STATEFUL_DOMAINS` | `localhost:5174,localhost:8081` | host IP or domain |
| `FRONTEND_URL` | `http://localhost:5174` | same origin as SPA |
| `OPENSEARCH_HOST` | `opensearch` (or unused; SQL fallback) | unused / SQL fallback unless installed |
| `AI_PROVIDER` | `null` | `null` or Hermes/OpenAI as configured |
| `GEOCODING_DRIVER` | `null` | `null` (no provider configured yet) |
| `HERMES_ENABLED` | `false` (or tunnel) | `true` when wired |
| `HERMES_BASE_URL` | empty or `http://127.0.0.1:…` via SSH tunnel | localhost co-resident agent |
| `DEAL_NOTIFY_ENABLED` | `false` or `true` | as desired |

## Stack parity (local ↔ Contabo)

| Concern | Local | Contabo |
|---------|-------|---------|
| PHP | Docker image `php:8.3-fpm` | PHP 8.3-FPM |
| Postgres | `postgis/postgis:16-3.4` | Postgres 16 + `postgresql-16-postgis-3` |
| PostGIS in `pip` | enabled by migration / image | enabled (OPS-5) |
| Config source | `PIP/backend/.env` via Compose `env_file` | same file shape at `/opt/propertysystem/PIP/backend/.env` |
| Feature tests | PostgreSQL DB `pip_testing` + PostGIS (`phpunit.xml`) | n/a (run locally in Docker) |

## Bootstrap

```bash
cd PIP
cp .env.example backend/.env
# edit backend/.env (APP_KEY will be generated below)
docker-compose up -d postgres redis app nginx frontend
docker-compose exec app php artisan key:generate
docker-compose exec app php artisan migrate --seed

# One-time: dedicated test database (so RefreshDatabase does not wipe `pip`)
bash ../scripts/ensure-testing-dbs.sh pip
```

Lean stack omits OpenSearch/Ollama unless you pass `--profile full` / `--profile ollama`.

Compose injects only Docker DNS hostnames (`DB_HOST=postgres`, `REDIS_HOST=redis`, …). Every other key comes from `backend/.env`, matching Contabo.

```bash
# Feature tests (PostGIS path, same as Contabo):
docker-compose exec app php artisan test
```

## Ops notes

- On Contabo, `.env` must be readable by PHP-FPM: owner `pip`, group `www-data`, mode `640`.
- `storage/` and `bootstrap/cache/` must be writable by `www-data` (group write).
- Future DBs on the same cluster: `pmd`, `tax` (separate credentials; not used by PIP). Local Docker already has `pmd`/`tax` via `scripts/create-ecosystem-dbs.sh`.
- `deploy.sh` runs `scripts/check-env-drift.sh` before migrate (OPS-4).
