# Branch review — PropertySystem

Reviewed against `origin/main` on 2026-08-12.

## Verdict

Almost all Cursor feature branches are **already landed on `main`** under differently named merge commits (`PIP P1`, `N1`–`N3`, `P2`, Cloud Agent env, Contabo docs). Remaining remote branches are mostly **stale parallel tips**.

**Only clearly unmerged unique work:** `cursor/contabo-vite-ui-aliases-6cf2` (1 ahead / 0 behind).

---

## What is already on `origin/main`

| Main commit | Theme | Originating branch (approx.) |
|-------------|--------|------------------------------|
| `8485180` | Initial monorepo (PIP, TAX, DS, PMD placeholders) | bootstrap |
| `76780be` **PIP P1** | Centurion seed, optional Ollama, no-bind Docker kit, frontend Docker/nginx | `pip-runnable-centurion-baseline-2754` |
| `1f92fca` **N1** | Shared UI kit `@property-system/ui` under `packages/ui` | `shared-ui-kit-e04b` |
| `638bc5d` | Contabo blank-screen fix: coerce Laravel decimal strings in format helpers | `fix-decimal-string-coercion-fb12` |
| `7ce61cd` **N2** | Thin Vite shells for TAX / PMD / DS | `n2-thin-shells-1b9f` |
| `eebaca8` **N3** | Properties list/detail pages, ErrorBoundary, dashboard UX | `pip-ui-depth-centurion-21d7` |
| `b60520b` | Contabo SPA `index.html` no-store cache headers (docs + live nginx notes) | `contabo-spa-cache-headers-1f2b` |
| `63cc625` | Coerce lat/lng decimals before `toFixed` | `fix-tofixed-decimal-coercion-68a7` |
| `323050c` **P2** | Asking-price history + listing change capture (`ListingPricePoint`, service, API, UI, tests) | `price-history-tracking-9d00` |
| `f7cb739` | Cloud Agent / Cursor `.cursor` install + start scripts | `setup-dev-environment-1670` |

---

## Remote branches still present

### Merge candidate

#### `cursor/contabo-vite-ui-aliases-6cf2` — **KEEP / MERGE**
- **Status:** 1 ahead, 0 behind `main`
- **Tip:** `9932885`
- **Code:** Vite `resolve.alias` for React deps in `PIP/frontend`, `TAX`, `PMD`, `DS` vite configs; short Contabo deploy note
- **Why:** Only branch with unique work not yet on `main` (helps monorepo UI builds / Contabo blank screens)

### Stale (content already on main — safe to delete after confirm)

| Branch | Ahead / behind | What it added | Merged as |
|--------|----------------|---------------|-----------|
| `cursor/setup-dev-environment-1670` | 1 / 2 | `.cursor/environment.json`, `install.sh`, `start.sh`, `pip-backend.env` | `f7cb739` |
| `cursor/price-history-tracking-9d00` | 2 / 2 | `ListingPricePoint` model, migration, service, API, Property detail UI, tests | `323050c` (same diff shape) |
| `cursor/fix-tofixed-decimal-coercion-68a7` | 1 / 3 | lat/lng / score coercion before `toFixed` | `63cc625` |
| `cursor/contabo-spa-cache-headers-1f2b` | 2 / 4 | Contabo SPA cache-header docs | largely `b60520b` + `PIP/docs/contabo-deploy.md` on main |
| `cursor/pip-ui-depth-centurion-21d7` | 1 / 5 | Properties pages + ErrorBoundary | `eebaca8` |
| `cursor/n2-thin-shells-1b9f` | 2 / 6 | TAX/PMD/DS Vite scaffolds | `7ce61cd` |
| `cursor/fix-decimal-string-coercion-fb12` | 1 / 7 | formatScore/Currency/Percent string coercion | `638bc5d` |
| `cursor/shared-ui-kit-e04b` | 5 / 8 | `packages/ui` + PIP wired to kit | `1f92fca` (+ P1 ancestors) |
| `cursor/pip-runnable-centurion-baseline-2754` | 6 / 9 | Centurion seeder, optional Ollama, nobind compose, Contabo docs clarifications | `76780be` (+ later docs on main) |

---

## Code themes by area (from branches → main)

### PIP backend
- Centurion seed data (`CenturionSeeder`)
- Optional Ollama
- Append-only **listing price history** (`listing_price_points`, `ListingPriceHistoryService`, timeline event type)
- Ingestion updates in `PropertyListingHandler`
- Feature test: `PriceHistoryTest.php`

### PIP frontend
- Shared kit consumption + local UI components
- Properties list + detail
- ErrorBoundary
- Decimal-as-string / lat-lng coercion (Laravel JSON decimals)
- Price history display on property detail

### Monorepo shells
- `TAX/`, `PMD/`, `DS/` — thin React+Vite apps (placeholders only; no domain backends yet)
- `packages/ui` — Button, Input, Layout, Typography, tokens

### Ops / Contabo
- Bare-metal Ubuntu (not Docker) on Contabo; co-resident with Hermes
- SPA cache headers for `/` and `/index.html` are critical (blank-page pitfall)
- Local nested Docker: `docker-compose.nobind.yml`

### Cursor Cloud Agent
- `.cursor/install.sh`, `start.sh`, `environment.json`, `pip-backend.env`

---

## Recommended branch hygiene

1. Merge (or cherry-pick) `cursor/contabo-vite-ui-aliases-6cf2` into `main`.
2. After verifying no unique commits remain, delete the stale `cursor/*` branches listed above.
3. Keep working on `main` (or short-lived feature branches from fresh `main`).
