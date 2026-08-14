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

Or manually (lean stack — no OpenSearch / queue / Ollama by default):

```bash
cp .env.example backend/.env
docker-compose up -d postgres redis app nginx frontend
docker-compose exec app php artisan key:generate
docker-compose exec app php artisan migrate --seed
```

Optional profiles:

- `docker-compose --profile full up -d` — adds OpenSearch + queue + scheduler
- `docker-compose --profile ollama up -d` — local Ollama
- `docker-compose --profile workers up -d` — queue + scheduler only

Env keys (same for live vs local): see [docs/env.md](docs/env.md).

- API: http://localhost:8081/api/v1 (browsing `/` redirects to the SPA)
- Frontend (use this in the browser): http://localhost:5174
- Default login: admin@pip.local / password

Run `./testing/smoke-test.sh` after startup to verify everything works.

## Running without Ollama / OpenSearch

- **Default lean compose:** postgres, redis, app, nginx, frontend
- **OpenSearch:** optional (`--profile full`); search falls back to SQL when OpenSearch is unreachable
- **Ollama:** optional (`--profile ollama`); default `AI_PROVIDER=null`
- Deal scoring uses pure PHP math; Hermes is co-resident on Contabo for external AI/orchestration

The default `docker-compose up -d` command starts the lean stack only.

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
