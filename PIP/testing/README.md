# PIP Testing

Smoke tests and setup scripts for verifying the local stack.

## Quick setup

```bash
chmod +x testing/*.sh
./testing/setup.sh
```

## Smoke tests

Runs against a live API at `http://localhost:8081` (override with `API_BASE`).

```bash
./testing/smoke-test.sh
```

### What it checks

| Check | Endpoint |
|-------|----------|
| Health | `GET /up` |
| CSRF | `GET /sanctum/csrf-cookie` |
| Login | `POST /api/v1/auth/login` |
| User | `GET /api/v1/auth/user` |
| Dashboard | `GET /api/v1/dashboard/summary` |
| Properties | `GET /api/v1/properties` |
| Deals | `GET /api/v1/deals` |
| Search | `GET /api/v1/search` |
| Auth guard | Unauthenticated → 401 |
| Frontend | `GET http://localhost:5174/` |
| Frontend proxy login | Login via Vite proxy (same as browser) |

Reports are written to `testing/reports/smoke_*.log`.

## PHPUnit (backend unit/feature tests)

```bash
docker-compose exec app php artisan test
```

## Default credentials

- Email: `admin@pip.local`
- Password: `password`
