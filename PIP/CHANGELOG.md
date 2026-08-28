# Changelog — PIP (Property Intelligence Platform)

The **property intelligence** subsystem of the PropertySystem ecosystem
(market/opportunity intelligence; primary live application).

This file records **what has actually been done** — features, fixes and schema
changes that exist in code — not planned work. It is grounded in `git` history
(commit hashes referenced where useful) and is the companion to
[`docs/ROADMAP.md`](../docs/ROADMAP.md) and
[`docs/memory/PROJECT_HANDOFF.md`](../docs/memory/PROJECT_HANDOFF.md).

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Version markers are dates until formal tags exist.

---

## [Unreleased]

### Added
- **Shared shell theme.** `@property-system/ui` Layout now supports light/dark
  and a collapsible sidebar. PIP keeps the blue accent; TAX uses teal.

### Fixed
- **Namespaced CSRF cookie** `pip-xsrf-token` so PIP and TAX can share
  `localhost` without clobbering each other's XSRF token.

### Fixed
- **Malformed JSON is 400 `invalid_json`.** A `Content-Type: application/json` body
  that does not parse (for example an empty unquoted Postman variable producing
  `"municipality_id": ,`) no longer looks like an empty request. The API returns
  `{"message":"The request body is not valid JSON.","code":"invalid_json"}`
  instead of 422 `The name field is required.` (`RejectMalformedJson` on the
  `api` group; D §6).

### Fixed
- **Docker php-fpm `APP_KEY` self-heal.** `PIP/docker/php/entrypoint.sh` now
  unsets an empty `APP_KEY` baked into the container env, regenerates it if
  missing/invalid, and clears config before php-fpm starts. Fixes a recurring
  `MissingAppKeyException` → 500 on `/sanctum/csrf-cookie` that broke login.
  `PIP/testing/setup.sh` now bootstraps `backend/.env` from `.env.example` when
  absent. (Uncommitted — see `LOCAL_MEMORY.md` 2026-08-21.)

## [2026-08-19]

### Fixed
- **POPS-18 — IRR now funded from real capital deployed.** The financial
  calculator's cash-flow series no longer opens with a fixed −R50,000 outflow;
  the initial outlay is derived from the deposit plus transfer costs, with
  exact-value test vectors (closes roadmap gap **G19**).

## [2026-08-18]

### Fixed
- **POPS-40 — reject invalid financial input.** Non-converged IRR returns null
  instead of a misleading number; invalid inputs are rejected at validation.
- **RF-004 / POPS-28 — net-yield vacancy double-count.** The vacancy adjustment
  is applied once, not twice, in net-yield calculation.
- **POPS-33 — transfer duty brackets.** Updated to Act 3 of 2026 (Government
  Gazette 54446).

## [2026-08-17] — Phase 3 merged (`6a4a975`)

Cross-system contracts. All under `/api/v1` (or `/registry`) with Sanctum
session auth + service-token abilities.

### Added
- **3.1 Property registry** — `registry` schema (`registry.properties`,
  `registry.property_aliases`, `registry.merge_log`), `POST /registry/resolve`
  with resolution rules 1–6, `registry:reconcile` command. Local provisional-uid
  minting removed in favour of registry resolution.
- **3.2 Service-to-service tokens + abilities** — `personal_access_tokens`,
  `Ability` vocabulary (`pip:read`, `pip:write`, `pip:ingest`, `registry:resolve`),
  `EnsureTokenAbility` middleware, `service:token {consumer}` command.
- **3.3 Reference envelope + checksums** — `App\Domain\Reference\` (`Checksum`,
  `ReferenceEnvelope`, `ComputesChecksum`); `Property`/`Deal` declare material
  field lists and expose `checksum`.
- **3.4 Outbox change feed** — append-only `outbox_events`, `OutboxRecorder` +
  `RecordsOutboxEvents` (in-transaction), `GET /api/v1/changes?since=&limit=`
  cursor poll (`pip:read`-gated). PIP's outbox is permanent (resolves D-Q2).
- **3.5 Testing architecture (deliverable M)** — four-layer suite
  (Unit / Integration / Functional / Architecture) + Fixtures / Support,
  financial vector kit (`MoneyAssertions`, K/L vectors, `FakeTaxRuleRepository`),
  `scripts/test.sh`, Larastan + Pint, `coverage-gate.php`, mutation scoped to
  `app/Domain`, four GitHub Actions workflows, Playwright `tests-e2e/`.

## [2026-08-15] — Phase 2 merged (`b209b9e`)

PIP hardening and trustworthiness (no new domains).

### Added
- **2.1 Confidence wiring** — `ConfidenceEngine` injected into
  `KnowledgeService`; `presentation_level` exposed and rendered.
- **2.2 Deal notifications toggle** — `DEAL_NOTIFY_ENABLED` honoured before
  notifications and the daily digest (closes **G2**).
- **2.3 Search index lifecycle** — `destroy()` on all controllers removes the
  entity from the search index (closes **G3**).
- **2.4 Property identity columns** — `erf_number`, `scheme_name`,
  `scheme_number`, `unit_number`, `title_deed_number`, `external_source`,
  `external_id`, `property_uid`; partial unique index on
  `(external_source, external_id)`; ingest dedupes on
  `(external_source, external_id)` instead of blind create (closes **G5**, **G16**).
- **2.6 Geocoding + PostGIS** — `geography(Point,4326)` + GiST on
  `properties`/`complexes`, `scopeWithinRadius` (`near=lat,lng,km`),
  `GeocoderInterface` + `NullGeocoder` + `GeocodingService` (closes **G7**, **G8**).
- **2.7 Test coverage** — backend feature tests (auth, ingest, deals, search,
  calculations) + Vitest frontend tests (closes **G12**, **G13**).
- **2.8 API contract surface** — opt-in pagination (`?paginate=1`,
  `per_page` max 200), `ErrorEnvelope` with stable machine-readable codes,
  OpenAPI 3.1 spec at `docs/api/openapi.yaml` (closes **G15**, **G22**, **G23**).
- **2.9 Admin user management** — admin-only user list/create/disable/reset,
  shared PIP reads (no per-user tenancy).

## [2026-08-12] — Initial build (Track A / bootstrap)

### Added
- Monorepo bootstrap: `PIP/`, `TAX/`, `PMD/`, `DS/`, `docs/`.
- **P1** — Centurion seed data, optional Ollama, no-bind Docker Compose kit.
- **N1** — shared UI kit `packages/ui` (`@property-system/ui`).
- **N2** — thin Vite shells for TAX / PMD / DS.
- **N3** — properties list/detail pages, ErrorBoundary.
- **P2** — append-only asking-price history (`listing_price_points`,
  `ListingPriceHistoryService`, API + UI + tests).

### Fixed
- Coerce Laravel decimal strings before `toFixed` / currency math (Contabo
  blank-screen fix).
- Contabo SPA `index.html` / `/` no-store cache headers.
