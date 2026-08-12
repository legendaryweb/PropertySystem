# Property Intelligence Platform (PIP)

Knowledge-first property intelligence system for Buckley's Dynasty Investments.

## Principles

- Knowledge base is the primary asset
- Mathematics decides; AI explains
- Local-first AI (Ollama default, OpenAI fallback)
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

## Architecture

See [docs/architecture.md](docs/architecture.md).
