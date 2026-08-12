# Property Intelligence Platform (PIP)

Knowledge-first property intelligence system for Buckley's Dynasty Investments.

## Principles

- Knowledge base is the primary asset
- Mathematics decides; AI explains
- Local-first AI (Ollama optional, Null default for offline, Hermes/OpenRouter primary externally)
- Every fact requires evidence
- Append-only history

## Stack

- **Backend:** Laravel 12, PHP 8.4, PostgreSQL + PostGIS, Redis, OpenSearch (local dev), Ollama (optional)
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

## Running without Ollama

The stack now runs without requiring Ollama:

- **Ollama is optional:** Use `docker-compose --profile ollama up` if you want local AI
- **Default config:** `AI_PROVIDER=null` (no external AI dependency for core deal scoring)
- **Why:** Deal scoring uses pure PHP math (DealEngineService, InvestmentEngine, RiskEngine). Hermes/OpenRouter can be used externally when AI is needed; local Ollama is available via profile but not required for the core pipeline

The default `docker-compose up -d` command starts: app, nginx, postgres, redis, opensearch, queue, scheduler, and frontend — without Ollama.

## Local smoke without bind mounts

For local nested environments (e.g., cloud agents, Docker-in-Docker) where bind mounts aren't supported, use the no-bind-mount kit that bakes code into images via `COPY`:

```bash
export DOCKER_HOST=...  # if needed for remote Docker daemon
docker compose -f docker-compose.nobind.yml up -d --build
docker compose -f docker-compose.nobind.yml exec app php artisan migrate --force
docker compose -f docker-compose.nobind.yml exec app php artisan db:seed --force
API_BASE=http://localhost:8081 FRONTEND_ORIGIN=http://localhost:5174 ./testing/smoke-test.sh
```

Services:
- **API:** http://localhost:8081 (nginx + php-fpm)
- **Frontend:** http://localhost:5174 (nginx with built assets)
- **Database:** postgres:5432, redis:6379, opensearch:9200

All code is copied into images during build; storage and cache use named volumes. Rebuild images when code changes.

**Note:** Production (Contabo VPS, Hermes+PIP co-resident) runs bare-metal Ubuntu: PHP/Postgres/Redis/nginx only via apt/systemd, no Docker. OpenSearch and Ollama are local dev/smoke only. See [docs/contabo-deploy.md](docs/contabo-deploy.md) for deployment configuration including critical SPA cache headers.

## Architecture

See [docs/architecture.md](docs/architecture.md).
