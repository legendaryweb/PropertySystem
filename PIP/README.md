# Property Intelligence Platform (PIP)

Knowledge-first property intelligence system for Buckley's Dynasty Investments.

## Principles

- Knowledge base is the primary asset
- Mathematics decides; AI explains
- Local-first AI (Ollama optional, Null default for offline, Hermes/OpenRouter primary externally)
- Every fact requires evidence
- Append-only history

## Stack

- **Backend:** Laravel 12, PHP 8.4, PostgreSQL + PostGIS, Redis, OpenSearch, Ollama
- **Frontend:** React 19, TypeScript, Vite, Tailwind, TanStack Query

## Quick start

```bash
chmod +x testing/*.sh
./testing/setup.sh          # first time: start stack, migrate, seed
./testing/smoke-test.sh     # verify API + frontend
```

Or manually:

```bash
cp .env.example backend/.env
docker-compose up -d postgres redis app nginx frontend
docker-compose exec app php artisan migrate --seed
```

- API: http://localhost:8081/api/v1
- Frontend: http://localhost:5174
- Default login: admin@pip.local / password

Run `./testing/smoke-test.sh` after startup to verify everything works.

## Deployment (GCP Topology)

For production deployment to a separate GCP VM (Docker Compose stack):

- **Target setup:** Single GCP VM (same project/region as dar-basic) running Docker Compose
- **Services:** app, nginx, postgres, redis, opensearch, queue, scheduler, frontend
- **Ollama:** Optional (use `docker-compose --profile ollama up` to enable). Default config uses `AI_PROVIDER=null` for offline operation
- **AI strategy:** Maths calculated in PHP (DealEngineService). Hermes/OpenRouter used externally for tasks requiring AI; no Ollama dependency for core deal scoring
- **Setup steps:**
  1. Clone repository to VM
  2. Copy `.env.example` to `backend/.env` and configure (ensure `AI_PROVIDER=null` unless Ollama is desired)
  3. Run `docker-compose up -d` (omit Ollama service automatically unless `--profile ollama` specified)
  4. Run migrations: `docker-compose exec app php artisan migrate --force`
  5. Seed Centurion data: `docker-compose exec app php artisan db:seed --force`
  6. Verify: Run `./testing/smoke-test.sh` to confirm stack is operational
- **Data seeding:** Centurion geography (City of Tshwane → suburbs → complexes → properties) with evidence-backed knowledge facts and scored deals
- **Smoke tests:** Validates API authentication, endpoints, frontend proxy, and data visibility

## Architecture

See [docs/architecture.md](docs/architecture.md).
