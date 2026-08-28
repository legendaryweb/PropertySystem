# PMD

Property management — system of record for owned stock, bank bonds, rent,
expenses and the deterministic financial engine over them.

Ports: UI **5176**, API **8083**. Amber shell (`#d97706`).

## Stack

- **Laravel 12** (`PMD/backend`) against the `pmd` database
- **React 19** + **TypeScript** + **Vite 8** (`PMD/src`)
- **Tailwind CSS 4** via `@property-system/ui` (`accent="amber"`)
- Sanctum session auth for humans; service tokens + abilities for machines

Default login after seed: `admin@pmd.local` / `password`.

## Development

```bash
cd PMD/backend && composer install
cd PMD && npm install && npm run dev
./scripts/test.sh fast pmd
./scripts/test.sh standard pmd   # needs Docker postgres + pmd_testing
```

OpenAPI: `docs/api/openapi-pmd.yaml`. Spec: `docs/architecture/L-pmd-financial-engine.md`.
