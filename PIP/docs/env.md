# PIP environment — live vs local

Same keys everywhere ([`PIP/.env.example`](../.env.example)). Only values differ. Real secrets live in `PIP/backend/.env` on each machine (gitignored).

## Value sets

| Key | Local (Docker lean) | Live (Contabo) |
|-----|---------------------|----------------|
| `APP_ENV` | `local` | `production` |
| `APP_DEBUG` | `true` | `false` |
| `APP_URL` | `http://localhost:8081` | `http://169.58.168.18` (or future HTTPS domain) |
| `DB_HOST` | `postgres` | `127.0.0.1` |
| `DB_DATABASE` / user / pass | `pip` / `pip` / `pip` | `pip` / `pip` / (server secret) |
| `REDIS_HOST` | `redis` | `127.0.0.1` |
| `SANCTUM_STATEFUL_DOMAINS` | `localhost:5174,localhost:8081` | host IP or domain |
| `FRONTEND_URL` | `http://localhost:5174` | same origin as SPA |
| `OPENSEARCH_HOST` | `opensearch` (or unused; SQL fallback) | unused / SQL fallback unless installed |
| `AI_PROVIDER` | `null` | `null` or Hermes/OpenAI as configured |
| `HERMES_ENABLED` | `false` (or tunnel) | `true` when wired |
| `HERMES_BASE_URL` | empty or `http://127.0.0.1:…` via SSH tunnel | localhost co-resident agent |
| `DEAL_NOTIFY_ENABLED` | `false` or `true` | as desired |

## Bootstrap

```bash
cd PIP
cp .env.example backend/.env
# edit backend/.env
docker compose up -d postgres redis app nginx frontend
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Lean stack omits OpenSearch/Ollama unless you pass `--profile full` / `--profile ollama`.

## Ops notes

- On Contabo, `.env` must be readable by PHP-FPM: owner `pip`, group `www-data`, mode `640`.
- `storage/` and `bootstrap/cache/` must be writable by `www-data` (group write).
- Future DBs on the same cluster: `pmd`, `tax` (separate credentials; not used by PIP).
