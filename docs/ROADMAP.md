# PropertySystem — Detailed Development Roadmap

Companion to `docs/memory/Property-Intelligence-Ecosystem-Master-Project-Plan.pdf`.
This document is deliverable **J (Development Roadmap)** from master plan §17, and carries enough detail
to hand any phase to an engineer or agent without further interpretation.

Last updated: 2026-08-15
Status legend: **DONE** / **IN PROGRESS** / **NOT STARTED** / **BLOCKED** — **DS** = completed by the DeepSeek agent in this development cycle (2026-08-14)

---

## 0. How to read this document

- **Track A (DevOps)** = servers, git, environments, deployment, backups, database provisioning.
- **Track B (Engineering)** = domain code, schemas, contracts, docs A–J, UI.
- Every phase has: **objective**, **concrete work items** (with real file paths), **acceptance criteria**, and an **exit gate**. Do not start a phase until the previous exit gate is met, unless the phase is marked parallel-safe.

---

## 1. Where we actually are today

### 1.1 Systems

| System | State | Location |
|--------|-------|----------|
| **PIP** | Working application, incomplete feature set | `PIP/` |
| **PMD** | Vite shell only, no backend, no schema | `PMD/` |
| **TAX** | Vite shell only, no backend, no schema | `TAX/` |
| **DS** | Vite shell only, no backend, no schema | `DS/` |
| **Hermes** | Running, zero integration with PIP | `/home/hermes/.hermes` on Contabo |
| **Shared UI** | `@property-system/ui` (Button, Input, Layout, Typography, tokens) | `packages/ui/` |

### 1.2 PIP backend — what exists

**23 migrations → 29 tables live.** Domain tables:

`municipalities`, `suburbs`, `developers`, `managing_agents`, `body_corporates`, `estate_agents`,
`complexes`, `properties`, `documents`, `evidence`, `knowledge_facts`, `fact_evidence`,
`observations`, `timeline_events`, `inspections`, `calculation_snapshots`, `ai_response_cache`,
`ocr_cache`, `deals`, `listing_price_points`

**20 Eloquent models** in `PIP/backend/app/Models/`.

**Domain engines** in `PIP/backend/app/Domain/`:

| Engine | File | Wired? |
|--------|------|--------|
| Financial (SA bond, yield, transfer duty) | `Financial/SaFinancialCalculator.php` | Yes |
| Risk (8 weighted categories) | `Risk/RiskEngine.php` | Yes |
| Investment (weighted score, risk penalty) | `Investment/InvestmentEngine.php` | Yes |
| **Confidence** | `Confidence/ConfidenceEngine.php` | Yes — Phase 2.1 |

**Services** in `PIP/backend/app/Services/`: `Ai/AiDecisionPipeline`, `Ai/RuleEngine`, `Ai/PromptBuilder`,
`Deal/DealEngineService`, `CalculationService`, `Ingestion/IngestionPipeline` (+ `ManualNoteHandler`,
`PropertyListingHandler`, `PdfDocumentHandler`), `Knowledge/{Knowledge,Evidence,Observation,Timeline}Service`,
`ListingPriceHistoryService`, `EntitySearchService`.

**Infrastructure**: `Ai/{Ollama,OpenAi,Null}Provider`, `Ocr/{Tesseract,Null}OcrProvider`, `Search/OpenSearchIndexer`.

**Jobs**: `IndexEntityJob`, `IngestDocumentJob`, `RunDealScanJob` (scheduled 07:00 daily), `SendDealDigestJob`.

**API** — all under `/api/v1`, Sanctum session auth (`PIP/backend/routes/api.php`):

```
POST   /auth/login                         (public)
POST   /auth/logout
GET    /auth/user
GET    /dashboard/summary
GET    /knowledge/facts
POST   /knowledge/facts
GET    /knowledge/facts/{id}
GET    /knowledge/facts/{id}/evidence
CRUD   /evidence
CRUD   /observations
GET    /timeline/{entityType}/{entityId}
POST   /timeline
CRUD   /properties  /complexes  /suburbs  /municipalities
CRUD   /developers  /managing-agents  /body-corporates  /estate-agents  /inspections
GET    /properties/{property}/price-history
GET    /documents            GET /documents/{id}
POST   /ingest
POST   /calculations/{financial|risk|investment}/{property}
GET    /deals                GET /deals/{id}
PATCH  /deals/{id}/dismiss
POST   /deals/{id}/rescore   POST /deals/{id}/explain
GET    /search?q=
POST   /ai/complete
```

### 1.3 PIP frontend — what exists

Routes in `PIP/frontend/src/App.tsx`: `/login`, `/` (dashboard), `/properties`, `/properties/:id`,
`/deals`, `/deals/:id`, `/knowledge`, `/knowledge/:type/:id`, `/ingest`, `/search`, `/documents/:id`.

Sanctum cookie auth via `src/api/client.ts`; typed endpoint wrappers in `src/api/endpoints.ts`.

### 1.4 Confirmed gaps (each one becomes a work item below)

| # | Gap | Evidence |
|---|-----|----------|
| G1 | `ConfidenceEngine` fully implemented but never instantiated anywhere | `app/Domain/Confidence/ConfidenceEngine.php` |
| G2 | Deal notifications cannot be disabled. **Corrected 2026-08-12:** `DEAL_NOTIFY_ENABLED` does not exist anywhere in the repo — not in `.env.example`, not in `config/deal.php`, not in code. `DealEngineService::notify()` fires unconditionally once thresholds pass | `config/deal.php`, `DealEngineService:140` |
| G3 | `OpenSearchIndexer::deleteEntity()` and `EntitySearchService::delete()` exist with **zero callers**; 11 controllers define `destroy()` and none touch the index | `app/Infrastructure/Search/OpenSearchIndexer.php` |
| G4 | Document indexing gap. **Corrected 2026-08-12:** `DocumentController` has only `index`/`show` — there is *no* document creation endpoint to hook. Documents are created by `Ingestion/PdfDocumentHandler` via `POST /ingest`, and `IngestionPipeline` already dispatches `IndexEntityJob` when the handler returns `entity_type`/`entity_id`. The fix belongs in the handler. The controller does carry a stale unused `IndexEntityJob` import | `Ingestion/PdfDocumentHandler.php`, `IngestionPipeline:36` |
| G5 | **No property identity fields** — `properties` has no erf number, scheme number, unit number, or `external_id`; dedupe and cross-system linking are impossible | `database/migrations/..._create_properties_table.php` |
| G6 | **Ownership-entity access in PIP — deferred.** PIP is shared intelligence with no Personal/Business scope. Entity SoR + scoping land in **PMD (Phase 5)**; TAX personal = per-user, TAX business = admin-assigned (C §7a). Original G6 ("every table keys on user_id; no ownership entity") remains true as a *schema observation*, but fixing it inside PIP Phase 2 is **cancelled** | C §7a, Phase 2.5 narrowed |
| G7 | **PostGIS is entirely unadopted.** Only the Docker image references it — no spatial column, no spatial index, no PHP spatial package, no spatial query anywhere in `app/`. `latitude`/`longitude` are plain `decimal(10,7)`. Phase 2.6 is a from-scratch adoption, not an improvement — **resolved 2026-08-14 (Phase 2.6)**: `location geography(Point,4326)` + GiST indexes on `properties`/`complexes`, `scopeWithinRadius` | properties migration, `composer.json` |
| G8 | No geocoding service — lat/lng only populated if supplied — **resolved 2026-08-14 (Phase 2.6)**: `GeocoderInterface` + `NullGeocoder`, `GeocodingService` fills missing coords on create | no geocoder in `app/` |
| G9 | No listing discovery/scraping — `property_listing` ingest expects a hand-built payload | `Ingestion/PropertyListingHandler.php` |
| G10 | No comparable-sales / rental-estimate engine, despite master plan §3 requiring both | `app/Domain/` |
| G11 | Zero Hermes integration | no match for "hermes" in `PIP/` |
| G12 | No frontend test runner at all — **resolved 2026-08-14** (Vitest + Testing Library, Phase 2.7) | `PIP/frontend/package.json` |
| G13 | No feature tests for deals, ingest, search, auth — **resolved 2026-08-14** (Phase 2.7) | `PIP/backend/tests/` |
| G14 | `openai-php/laravel` installed but unused (raw `Http` facade instead) | `composer.json` vs `OpenAiProvider` |
| G15 | No API versioning/deprecation policy, no OpenAPI spec — OpenAPI now exists (Phase 2.8); in-code versioning/`Deprecation`/`Sunset` headers remain for Phase 3 | `routes/api.php`, `docs/api/openapi.yaml` |

### 1.5 Additional gaps found during Phase 1 discovery (2026-08-12)

| # | Gap | Evidence |
|---|-----|----------|
| G16 | `PropertyListingHandler::handle()` calls `Property::create()` unconditionally — ingesting the same listing twice creates a duplicate property with its own price history | `Ingestion/PropertyListingHandler.php:34` |
| G17 | `DocumentController` carries a stale unused `IndexEntityJob` import | `DocumentController.php:7` |
| G18 | Financial modelling assumptions (estimated rent, deposit, bond rate, term, insurance, vacancy, maintenance, management) live in unvalidated `property.metadata` JSON with hardcoded fallbacks | `DealEngineService:104-119` |
| G19 | `SaFinancialCalculator::projectCashFlows()` opens the series with a fixed **−50,000** outflow regardless of actual deposit and transfer costs, so IRR does not reflect capital deployed | `SaFinancialCalculator.php:131` |
| G20 | Search index lifecycle ignores soft delete, restore and force delete — most entities use `SoftDeletes`, so "deleted" is not a single event — **resolved 2026-08-15 (Phase 2.3)**: soft delete removes the entity from the index (`destroy()` → `EntitySearchService::delete()` on all 11 controllers, `SearchIndexLifecycleTest`); restore and force-delete are not exposed as API routes, so there is no re-index path to wire in Phase 2 — they land with restore/forceDelete endpoints in a later phase | `app/Models/`, `app/Http/Controllers/Api/V1/` |
| G21 | The `Actions` layer is partial (4 actions for ~21 controllers), contradicting the uniform pipeline described in `PIP/docs/architecture.md` | `app/Actions/` |
| G22 | **No pagination anywhere.** Every `index()` calls `->get()` and returns every row the caller owns. Response size is unbounded and any client written today encodes that assumption — **resolved 2026-08-14 (Phase 2.8)** | all controllers in `app/Http/Controllers/Api/V1/` |
| G23 | `withExceptions()` in `bootstrap/app.php` is empty — no standard error envelope, no machine-readable error codes — **resolved 2026-08-14 (Phase 2.8)** | `bootstrap/app.php:18` |

**G22 must be fixed before another system depends on the API surface**, and it is a breaking change to
the SPA, so it ships opt-in first (see `docs/architecture/D-integration-contracts.md` §5.2).

**G5 and G6 are the two structural blockers.** Neither PMD nor TAX can be built correctly until both are resolved, because there would be no way to say "this PMD property is the same building PIP was tracking" or "this expense belongs to the business, not to me personally."

---

## 2. Target architecture

### 2.1 Runtime topology

```mermaid
flowchart TB
  subgraph contabo [Contabo 169.58.168.18 bare metal]
    nginx["nginx :80/:443"]
    fpm["php8.3-fpm"]
    redis[("Redis")]
    hermes["Hermes Agent gateway"]
    subgraph cluster [PostgreSQL 16 single cluster]
      pipdb[("pip")]
      pmddb[("pmd")]
      taxdb[("tax")]
    end
  end
  browser["Browser SPA"] --> nginx --> fpm
  fpm --> pipdb
  fpm --> redis
  hermes -->|"localhost REST + service token"| nginx
  fpm -->|"async enrichment jobs"| hermes
```

One cluster, one database per system, **no cross-database joins**. Systems read each other only over HTTP contracts.

### 2.2 Domain ownership matrix (master plan §12)

`SoR` = system of record (owns writes). `ref` = stores a foreign reference only.

| Entity | SoR | PIP | PMD | TAX | DS |
|--------|-----|-----|-----|-----|-----|
| Person | PMD | – | SoR | ref | ref |
| Organisation / Business | PMD | – | SoR | ref | ref |
| **Ownership Entity** (Personal, Buckley's Dynasty, future) | PMD | – | SoR | ref | ref |
| **Property (physical)** | **Registry** (see §2.3) | ref | ref | – | ref |
| Property Listing | PIP | SoR | – | – | ref |
| Asking-price history | PIP | SoR | – | – | ref |
| Complex / Body Corporate | PIP (market) → PMD (owned) | SoR | ref | – | ref |
| Comparable sales | PIP | SoR | – | – | ref |
| Deal / investment score | PIP | SoR | – | – | ref |
| Purchase price / transfer | PMD | – | SoR | ref | ref |
| Tenant | PMD | – | SoR | – | ref |
| Lease | PMD | – | SoR | ref | ref |
| Rental income | PMD | – | SoR | ref | ref |
| Expense (levy, rates, repair, insurance) | PMD | – | SoR | ref | ref |
| Loan / Bond | PMD | – | SoR | ref | ref |
| Valuation | PMD owned / PIP market | SoR (market) | SoR (owned) | ref | ref |
| Document | **owning system** | SoR (market docs) | SoR (property docs) | SoR (tax docs) | ref |
| Evidence / Source | owning system | SoR | SoR | SoR | ref |
| Tax Profile / Tax Year | TAX | – | – | SoR | ref |
| Tax classification of a transaction | TAX | – | – | SoR | ref |
| Portfolio aggregate views | DS | – | – | – | SoR (derived only) |

**Rule:** TAX never re-keys a PMD transaction. It stores `{system: "pmd", transaction_id: N}` plus its own
tax treatment, tax year, and confidence. If PMD changes the amount, TAX must detect the change and flag it.

### 2.3 Property identity — the decision that unblocks everything

PIP says "Unit 12, Die Hoewes Park Estate is listed at R1.1m." PMD says "we bought Unit 12 for R1.05m."
Today nothing connects those rows. Three options:

| Option | Mechanism | Pros | Cons |
|--------|-----------|------|------|
| **A. Registry service (recommended)** | Small shared `registry` schema minting a `property_uid` (UUID) keyed on deed/erf identifiers; PIP and PMD both store `property_uid` | Single truth for identity; no duplicate ownership; survives re-listing | One more moving part |
| B. PIP is identity master | PMD stores `pip_property_id` | No new component | Makes PMD depend on a market system for owned-stock identity; breaks if property was never in PIP |
| C. Natural key matching | Match on erf/scheme/unit strings at query time | Nothing to build | Fragile; SA address data is messy; guarantees duplicates |

**Decided 2026-08-12: Option A.** Requires adding real identity columns to PIP first (G5):
`erf_number`, `scheme_name`, `scheme_number`, `unit_number`, `title_deed_number`, `external_source`, `external_id`, `property_uid`.

Full design — schema, resolution rules, merge handling, and how PIP mints provisional uids before the
registry exists — is in [`docs/architecture/E-shared-data-model.md`](architecture/E-shared-data-model.md) §3.
**Registry location decided:** a `registry` schema inside the `pip` database for Phase 3.1, accessed
only over HTTP and never by foreign key, so it can be promoted to its own database later with a
connection-string change.

---

## 3. Phase plan

### Phase 0 — Operational recovery (Track A) — **DONE**

| Item | Result |
|------|--------|
| Live site restored | Apache disabled, nginx started; PIP reachable at `http://169.58.168.18/` |
| Git recovered | `origin` → SSH, `main` synced, vite-alias branch merged, 10 stale `cursor/*` branches deleted |
| Deploy provenance | `/opt/propertysystem` is a git tree; `scripts/deploy.sh`, `scripts/sync-to-contabo.sh` |
| Backups | `/usr/local/sbin/backup-postgres.sh` nightly 02:15, 14-day rotation, covers `pip pmd tax` |
| Env contract | `PIP/.env.example` canonical; `PIP/docs/env.md` live-vs-local table |
| Local stack | Lean Compose (postgres, redis, app, nginx, frontend); OpenSearch/workers/ollama behind profiles |
| Cluster DBs | `pip`, `pmd`, `tax` + roles, local and live |
| Smoke | 11/11 local, 11/11 live |

**Outstanding Track A follow-ups** (small, not blocking Track B):
- ~~OPS-1 GitHub deploy key on Contabo so the box can `git pull`~~ — **done 2026-08-15**: read-only deploy key as `pip`; `deploy.sh` fetches `origin/$DEPLOY_REF`
- OPS-2 Domain + HTTPS via Certbot — **deferred**: personal VPS stays on bare IP `http://169.58.168.18/` for now; still required before any wider/shared use
- ~~OPS-3 Rotate `pmd`/`tax` bootstrap passwords~~ — **done 2026-08-15**: `scripts/rotate-pmd-tax-passwords.sh` (live + local); secrets in `LOCAL_MEMORY.md`
- ~~OPS-4 `.env` drift check in `deploy.sh`~~ — **done 2026-08-15**: `scripts/check-env-drift.sh`, wired into `deploy.sh`
- ~~OPS-5 Install the `postgis` extension on the live cluster~~ — **done 2026-08-14**: `postgresql-16-postgis-3` (3.4.2) + `CREATE EXTENSION postgis` in `pip`
- ~~Contabo deploy of Phase 2.4 identity + 2.6 geography migrations~~ — **done 2026-08-15** (§7 item 8)
- ~~Phase 2 merge to `origin/main` + first Contabo git-pull deploy~~ — **done 2026-08-15** (PR #11 / #12; live on `main`)

---

### Phase 1 — Architecture discovery deliverables (Track B) — **DONE**

**A, C, D, E written 2026-08-12; B, F, G, H, I, J written 2026-08-14 (DS)** — the exit gate (C, D, E) is met pending sign-off, and the full deliverable set (A–J) is complete.

Master plan §16/§17 demand a written discovery report before significant change. Much is now known; write it down.

**Deliverables**, all under `docs/architecture/`:

| ID | File | Content |
|----|------|---------|
| A | `A-current-pip-architecture.md` | **DONE** — table-by-table schema, model relationships, request lifecycle, engine formulas, caching layers, verified gap register |
| B | `B-target-ecosystem.md` | **DONE (DS)** — §2.1 topology expanded; what each system may and may not do |
| C | `C-domain-ownership.md` | **DONE** — §2.2 matrix expanded with per-field detail and worked examples |
| D | `D-integration-contracts.md` | **DONE** — endpoint shapes, auth, error envelope, idempotency, versioning, change notification |
| E | `E-shared-data-model.md` | **DONE** — `property_uid` registry design, resolution rules, reference envelope |
| F | `F-document-architecture.md` | **DONE (DS)** — Storage layout, checksum dedupe, original-preservation rule, OCR-as-derived-data |
| G | `G-ai-architecture.md` | **DONE (DS)** — Rules → cache → Ollama → OpenAI → Null chain; Hermes responsibilities; what AI may never decide |
| H | `H-security-model.md` | **DONE (DS)** — Personal vs business separation, service tokens, ability scopes, localhost-only surfaces |
| I | `I-migration-strategy.md` | **DONE (DS)** — How PIP evolves without breaking live data; expand-migrate-contract pattern |
| J | `J-roadmap.md` | **DONE (DS)** — Pointer to this file (see `docs/architecture/README.md`) |

**Acceptance:** each document reviewed against the live schema, no aspirational claims about code that does not exist.
**Exit gate:** C, D, and E signed off — these three constrain every later phase.
**Parallel-safe:** yes, can run alongside Phase 2.

---

### Phase 2 — PIP hardening (Track B) — **DONE**

Objective: make PIP trustworthy before other systems depend on it. No new domains.

**2.1 Wire the Confidence engine (G1) — DONE 2026-08-14 (DS)**
- Inject `ConfidenceEngine` into `Services/Knowledge/KnowledgeService.php`
- Compute on fact create/update from `confidence`, `verification_status`, `source_count`, `evidence_count`, `last_verified_at`
- Expose `presentation_level` (`fact` / `likely` / `uncertain` / `speculative` / `unsupported`) through `KnowledgeFactResource`
- Frontend: `ConfidenceBadge.tsx` **already exists** and is used on property detail, entity detail and deal detail. It currently renders High/Medium/Low from the raw number; change it to render `presentation_level`
- *Acceptance:* a fact with zero evidence can never present as `fact`; unit test covers all five levels
- **Scope note (2026-08-12):** smaller than it appears. `ConfidenceEngine::presentationLevel()` already returns `unsupported` whenever evidence count is zero, so the stated acceptance criterion is satisfied by the engine as written. The work is wiring and the badge change, not new logic

**2.2 Honour `DEAL_NOTIFY_ENABLED` (G2) — DONE 2026-08-14 (DS)**
- Add `DEAL_NOTIFY_ENABLED` to `PIP/.env.example` (via Ops) and a `notify_enabled` key to `config/deal.php` — **neither exists today**
- Read `config('deal.notify_enabled')` in `Services/Deal/DealEngineService.php` before both `notify()` and the `SendDealDigestJob` dispatch in `runDailyScan()`
- *Acceptance:* feature test proves no notification dispatched when disabled

**2.3 Search index lifecycle (G3, G4) — DONE 2026-08-14 (DS)**
- Call `EntitySearchService::delete()` from each `destroy()` in `app/Http/Controllers/Api/V1/`
- Dispatch `IndexEntityJob` after document creation
- *Acceptance:* deleting a property removes it from `/search` results (test with SQL fallback and with OpenSearch profile)

**2.4 Property identity columns (G5, G16) — structural — DONE 2026-08-12**
- ✅ Migration `2026_08_12_000001_add_identity_columns_to_properties_table.php` adds `erf_number`, `scheme_name`, `scheme_number`, `unit_number`, `title_deed_number`, `external_source`, `external_id`, `property_uid` (uuid, unique, nullable)
- ✅ **Partial** unique index on `(external_source, external_id)` — `WHERE external_source IS NOT NULL AND external_id IS NOT NULL AND deleted_at IS NULL`, so null identifiers do not collide and a soft-deleted property does not block re-ingest. Valid on both PostgreSQL and SQLite (tests run on SQLite)
- ✅ Supporting index on `(scheme_number, unit_number)` for future registry lookups
- ✅ Provisional `property_uid` (UUIDv7) minted by a `Property::booted()` creating hook, plus in-migration backfill for pre-existing rows. Verified against the 5 seeded Centurion properties
- ✅ `PropertyListingHandler` resolves on `(external_source, external_id)` and updates instead of blind create; absent payload fields no longer null out existing values; ingest result carries `deduplicated`
- ✅ Price history now uses `handlePriceChange` rather than `record`, so a re-ingest at an unchanged price appends nothing on any day
- ✅ `property_uid` **withheld** from `PropertyResource` per E-Q2; identity columns are exposed
- ✅ Validation added to `StorePropertyRequest`, `UpdatePropertyRequest`, `IngestDataRequest` (`external_source` and `external_id` are `required_with` each other)
- *Acceptance met:* 9 feature tests in `tests/Feature/PropertyIdentityTest.php`; verified end-to-end against the running stack — 3 ingests of one listing produced 1 property, 2 price points (initial + drop, correctly chained via `previous_amount`), and 3 evidence rows
- *Reversibility verified:* rollback → seed → re-migrate exercises the backfill over existing rows, which is the live Contabo path. **Note:** roll code back with the schema — the model's uid hook requires the column

**2.5 Ownership entity model (G6) — narrowed 2026-08-12**
- **PIP does not implement Personal/Business access scope** — it is shared market intelligence only (see C §7a)
- G6 as originally stated (entity columns + query scope **inside PIP**) is **deferred to PMD Phase 5**
- Phase 2.5 in PIP is therefore a **no-op or docs-only stub**, not a blocking schema change
- Do **not** add `ownership_entity_id` filters to PIP list/show queries
- *Acceptance:* documented in C; no PIP feature test required for entity isolation (that lands with PMD/TAX)

**2.6 Geocoding (G8) + PostGIS (G7) — DONE 2026-08-14 (DS)**
- ✅ Migration `2026_08_14_000003_add_location_geography_to_properties_and_complexes.php` adds `geography(Point, 4326)` to `properties` and `complexes`, each with a GiST index; guarded to PostgreSQL (no-op on SQLite, which the feature tests run on). `CREATE EXTENSION IF NOT EXISTS postgis` runs automatically — the local Docker image is `postgis/postgis:16-3.4`
- ✅ Backfill: `properties.location` populated from `latitude`/`longitude` via `ST_SetSRID(ST_MakePoint(longitude, latitude), 4326)::geography`; the decimal columns remain the plain-JSON API representation and are never dropped. `complexes.location` starts NULL (no coordinate source yet). `location` is also kept in sync on every property save (`Property::saved()` hook) since PostgreSQL `geography` is not an Eloquent-castable type
- ✅ `Property::scopeWithinRadius($lat, $lng, $km)` — `ST_DWithin` on PostGIS (exact great-circle distance); bounding-box fallback on non-Postgres drivers. Wired as `near=lat,lng,km` on `GET /properties`; malformed/zero input → 422 `validation_failed`
- ✅ Geocoder behind `App\Contracts\GeocoderInterface` with a `NullGeocoder` default (`GEOCODING_DRIVER=null`), bound in `AppServiceProvider`; `GeocodingService` fills missing coordinates on property create (controller + ingest listing handler) only when neither coordinate is supplied
- ✅ Feature tests `tests/Feature/SpatialTest.php` (radius filter, malformed input, geocoding)
- *Acceptance met:* radius filter correct locally; migration reversible (down drops the geography columns and indexes, leaving the decimal columns intact)
- **Track A:** OPS-5 PostGIS package/extension on Contabo done (2026-08-14). Contabo migrate of 2.4 + 2.6 done 2026-08-15 (§7 item 8)

**2.7 Test coverage (G12, G13) — DONE 2026-08-14 (DS)**
- ✅ Backend feature tests: `AuthTest` (login/logout/inactive/unauthenticated), `IngestTest` (manual note, listing + dedupe, pdf), `DealTest` (index/show/dismiss/rescore), `SearchTest` (SQL-fallback search), `CalculationTest` (financial/risk/investment)
- ✅ Frontend: Vitest + Testing Library added; `client.test.ts` (CSRF memoise/reset/419), `ConfidenceBadge.test.tsx`, `LoginForm.test.tsx`, `PropertiesPage.test.tsx` — 12 tests, `npm test` green
- ✅ `PIP/testing/smoke-test.sh` extended with ingest (listing + note) and deal-dismiss round trips → 16 checks when the frontend is up
- *Note:* feature tests run in Docker against PostgreSQL + PostGIS (`pip_testing`). Host PHP without `pdo_pgsql` cannot run them.

**2.8 API contract surface (G15, G22, G23) — DONE 2026-08-14 (DS)**
- ✅ Pagination on every list endpoint (G22) via a shared `Controller::paginateOrAll()` helper; opt-in `?paginate=1`, `per_page` default 50 / max 200. Applied to properties, complexes, suburbs, municipalities, developers, managing agents, body corporates, estate agents, inspections, evidence, observations, documents, deals, knowledge facts, timelines and admin users
- ✅ Standard error envelope (G23) — `App\Exceptions\ErrorEnvelope` registers a machine-readable `code` (`validation_failed`, `not_found`, `unauthenticated`, …) plus a generic message for 404/5xx, wired into the previously empty `withExceptions()`
- ✅ OpenAPI 3.1 spec committed at [`docs/api/openapi.yaml`](api/openapi.yaml) — every `/api/v1` route, the envelopes, every error code, both security schemes; refs self-validate
- ✅ `docs/architecture/D-integration-contracts.md` §5.2 corrected to Laravel's native paginator meta (`current_page`, `from`, `to`, `per_page`, `total`, `last_page`)
- ✅ Feature tests `tests/Feature/ApiContractTest.php` (full-set default, opt-in pagination, `per_page` cap, 404/422/401 envelopes)
- *Acceptance:* pagination is opt-in so the SPA is untouched; making it the default (and migrating the SPA) is the follow-on expand-migrate-contract step
- *Note:* feature tests run in Docker against PostgreSQL + PostGIS (`pip_testing`). Host PHP without `pdo_pgsql` cannot run them.

**2.9 Admin profile / user management + shared PIP intelligence — DONE 2026-08-14 (DS)**
- `users.is_admin` (or equivalent role); seed `admin@pip.local` as admin
- Admin-only API + SPA section: list users, create user, disable user, reset password — **no self-registration**
- Stop treating `user_id` as tenancy for PIP list/show queries: all authorised humans see the same intelligence; keep `user_id` / `created_by` as provenance
- Must remain additive: existing seed login and smoke tests stay green
- Cross-system single login is **out of scope** here — Phase 3 / deliverable H when PMD/TAX backends exist
- *Acceptance:* admin creates a second user; that user logs in and sees the same properties/deals/knowledge as admin; non-admin cannot call user-admin endpoints (403)

**Exit gate:** code complete and tested — 80 passing tests (243 assertions) against PostgreSQL + PostGIS; OpenAPI published with the `near` param. 2.5 no longer blocks Phase 2 (deferred to PMD). 2.9 shipped without breaking seed login/smoke. **Contabo deploy of 2.4 identity + 2.6 geography migrations done 2026-08-15** (§7 item 8).

---

### Phase 3 — Cross-system contracts (Track B) — **IN PROGRESS**

Objective: define how systems talk **before** any of them exist, so PMD is not retrofitted.

**3.1 Property registry — DONE 2026-08-15**
- ✅ `registry` schema in the `pip` database (promotable later, per E §3.5), created by reversible migration `2026_08_15_000001_create_registry_tables.php`: `registry.properties`, `registry.property_aliases`, `registry.merge_log`, with normalised lookup columns and indexes
- ✅ `POST /registry/resolve` (routes/registry.php, mounted outside `/api/v1` under `auth:sanctum`) — `ResolveRequest` validates claims; `ResolveController` delegates to `PropertyRegistry`
- ✅ Resolution rules 1–6 per E §3.3 (`App\Services\Registry\PropertyRegistry`): exact on `(source, source_ref)` and `title_deed_number`; strong on `(scheme_number, unit_number)`, `(scheme_name, unit_number, suburb)`, `(erf_number, municipality)`; mints a new uid only when nothing matches. Normalisation case-folds, strips punctuation, drops noise words and concatenates tokens. No fuzzy address matching.
- ✅ `RegistryResolver` contract bound in `AppServiceProvider`; `Property` creation resolves through the registry instead of minting a provisional uid (local minting removed — E §3.6)
- ✅ `properties.property_uid` relaxed from `UNIQUE` to a plain index (`2026_08_15_000002_relax_property_uid_uniqueness.php`) — one physical unit can be several PIP rows (one per listing source), so the uid is a many-to-one reference
- ✅ `registry:reconcile` artisan command walks PIP properties and adopts registry uids, honouring `proposed_uid` only when minting new; idempotent
- ✅ Tests: `RegistryTest` (14 — resolution rules, auth, no-PIP-FK, migration reversibility), `RegistryReconcileTest` (2 — legacy uid adoption, idempotency), plus `PropertyIdentityTest` updated for registry minting
- *Acceptance met:* the same physical unit ingested by PIP and captured by PMD resolves to one `property_uid`; full suite green (96 tests, 293 assertions) against PostgreSQL + PostGIS
- *Note:* the registry is currently called in-process via the `RegistryResolver` contract, so PIP property creation does not fail when the HTTP surface is down; PMD/TAX will call it over HTTP in Phase 5

**3.2 Service-to-service auth — DONE 2026-08-15**
- ✅ `personal_access_tokens` migration published (`2026_08_15_111702_create_personal_access_tokens_table.php`) — `User` already had `HasApiTokens` but no table existed, so `createToken()` was latent until now
- ✅ `Ability` vocabulary (`App\Domain\Auth\Ability`): `pip:read`, `pip:write`, `pip:ingest`, `registry:resolve`. `pmd:*`/`tax:*` are defined by those systems when they exist (PIP enforces only its own + the registry's)
- ✅ `abilities` middleware alias → `App\Http\Middleware\EnsureTokenAbility`. It scopes **machine** requests only: the presence of a bearer token is the machine signal, so session-authenticated humans keep full PIP access (C §7a) while every service token is held to the abilities it was issued (D §4.2 — "rejected on browser-session routes and vice versa")
- ✅ `service:token {consumer}` artisan command issues/rotates a scoped token for `hermes` (`pip:read`, `pip:ingest`), `pmd` (`pip:read`, `registry:resolve`), `ds` (`pip:read`); service users are `*@service.local`, never `admin`, `is_active=false` (token-only). Plain text printed once. `tax` is omitted — its token carries `pmd:read`, enforced by PMD (Phase 5)
- ✅ Routes gated by ability: reads → `pip:read`, `POST /ingest` → `pip:ingest`, direct mutations → `pip:write`, `POST /registry/resolve` → `registry:resolve`; a missing ability is 403 `code: forbidden`
- ✅ Tests: `ServiceTokenTest` (11) — the acceptance, ability scoping, registry gating, session passthrough, command issuance/rotation
- *Acceptance met:* a `pip:read` token receives 403 from `POST /api/v1/ingest`; full suite green (107 tests, 315 assertions)
- *Deferred:* token expiry is non-expiring by default (D-Q4 — self-hosted, rotation is `service:token {consumer}`); service tokens can technically reach `/auth/*` (harmless no-op) — enforced separation only if a need arises

**3.3 Reference envelope — DONE 2026-08-15**
- ✅ `App\Domain\Reference\Checksum` — canonical `sha256:<hex>` digest over an entity's material fields (key-sorted, type-stable JSON), so two processes always agree regardless of field order
- ✅ `App\Domain\Reference\ReferenceEnvelope` — the E §4 shape (`system`, `entity`, `id`, `uid`, `property_uid`, `as_of`, `checksum`, `display`) as an immutable value object with `changed()` for checksum comparison
- ✅ `ChecksumSource` interface + `ComputesChecksum` trait; `Property` and `Deal` declare their **material** field lists (identity + money + scores), excluding cosmetic/internal fields (`description`, `metadata`, `notified`, timestamps)
- ✅ `checksum` exposed on `PropertyResource` and `DealResource` (additive; `property_uid` stays withheld per E-Q2). Model factories `Property::referenceEnvelope()` / `Deal::referenceEnvelope()` assemble the full envelope
- ✅ Tests: `ReferenceEnvelopeTest` (9) — material change moves the checksum, cosmetic change does not, order-independence, canonical shape, `changed()` detection, resource exposure, deal anchoring
- *Acceptance met:* a changed `listing_price` (the money PIP owns today) produces a different checksum while a cosmetic edit does not — the exact mechanism TAX will use to detect a changed PMD expense amount. Full suite green (116 tests, 336 assertions)
- *Note:* the checksum algorithm and per-entity field lists resolve **E-Q3** for PIP's entities; PMD/TAX define their own when built. Transport (outbox carrying the checksum) is 3.4

**3.4 Change notification**
- Outbox table + polling endpoint (`GET /changes?since=`) per system. Webhooks only later, via Hermes
- *Acceptance:* TAX polling picks up a new PMD expense within one cycle

**Exit gate:** deliverable D frozen and versioned; registry live in local and Contabo.

---

### Phase 4 — Hermes integration (Track B, with Track A for server wiring) — **NOT STARTED**

Hermes is [Nous Research hermes-agent](https://github.com/NousResearch/hermes-agent) at `/home/hermes/.hermes`:
MCP support (`mcp_serve.py`, `optional-mcps/`), cron scheduler, skills, chat gateways. It listens on no TCP port,
so integration is localhost-only.

**4.1 Hermes → PIP (primary direction)**
- Create `hermes` service user + scoped token (Phase 3.2)
- Ship a `PIP-MCP` server exposing narrow tools: `search_properties`, `get_property`, `get_deals`, `ingest_listing`, `ingest_document`
- Each tool is a thin HTTP call to `http://127.0.0.1/api/v1`, never direct database access
- Track A registers it in Hermes `optional-mcps` and confirms it is not exposed publicly

**4.2 PIP → Hermes (secondary)**
- `app/Infrastructure/Hermes/HermesClient.php`, gated by `HERMES_ENABLED` / `HERMES_BASE_URL` / `HERMES_TOKEN`
- Use cases: document OCR beyond Tesseract, listing enrichment, research summaries
- Local dev: disabled by default, or via `ssh -L` tunnel to Contabo — same env keys either way

**4.3 The non-negotiable guardrail**
- Anything Hermes produces is written as `Evidence` with `source_type = hermes` plus an **unverified** `KnowledgeFact`
- Never a confirmed fact; never a direct field update on `properties`
- Confidence flows through the Phase 2.1 engine
- *Acceptance:* a Hermes-supplied price cannot appear as a verified fact without a human verification step

**Exit gate:** Hermes can read PIP deals and file an evidence-backed listing, with an audit trail showing provenance.

---

### Phase 5 — PMD (Track B) — **NOT STARTED**

Objective: system of record for owned stock. Separate Laravel app against the `pmd` database.

**5.1 Schema (first cut)**

| Table | Key columns |
|-------|-------------|
| `ownership_entities` | name, kind, registration_number, tax_number |
| `properties` | `property_uid` (from registry), address, entity_id, acquisition_date |
| `purchases` | property_id, purchase_price, transfer_costs, transfer_date, conveyancer |
| `bonds` | property_id, lender, principal, rate, term, start_date |
| `bond_statements` | bond_id, period, interest, capital, balance |
| `valuations` | property_id, value, basis, valued_at, evidence_id |
| `tenants` | entity refs, contact details |
| `leases` | property_id, tenant_id, start, end, escalation, deposit |
| `rental_invoices` / `rental_receipts` | lease_id, period, amount, status |
| `expenses` | property_id, category, amount, incurred_on, supplier, document_id |
| `expense_categories` | levy, special levy, rates, insurance, maintenance, repairs, utilities, management fee, other |
| `body_corporates` / `agm_records` | complex-level records, minutes |
| `documents` / `evidence` | same evidence-first pattern as PIP |
| `timeline_events` | append-only, mirrors PIP's pattern |

**5.2 Rules carried over from PIP**
- Append-only history (`timeline_events`, statement rows are never edited in place)
- Every material fact needs evidence
- Personal vs business enforced by `ownership_entity_id` + query scope, per Phase 2.5

**5.3 Order of build**
1. Entities + properties + registry resolution
2. Purchases + bonds (enables true cost basis)
3. Leases + rental income
4. Expenses + documents
5. Valuations + performance calculations
6. `GET /changes` outbox for TAX

**Exit gate:** one real property fully captured (purchase, bond, lease, twelve months of expenses) and its net cash flow correct to the cent against a manual spreadsheet.

---

### Phase 6 — TAX (Track B) — **NOT STARTED**

**6.1 Schema**
`tax_profiles` (personal / business), `tax_years`, `tax_documents`, `document_classifications`,
`transaction_references` (points at PMD), `tax_treatments`, `deduction_claims`, `open_questions`.

**6.2 The uncertainty requirement (master plan §5)**
Every value is tagged with its layer: **raw evidence → extracted → calculated → AI interpretation → confirmed treatment**.
AI may propose a treatment; only a human confirms it. Anything unconfirmed appears in a "needs review" queue.

**6.3 Build order**
1. Tax profiles + tax years
2. Document capture + original preservation + OCR (via Hermes)
3. Classification with explicit confidence and uncertainty
4. Reference PMD transactions rather than re-keying them
5. Missing-document detection ("you claimed rental income but there is no lease on file")

**Exit gate:** a full tax year assembled for one profile, every figure traceable to an original document.

---

### Phase 7 — DS (Track B) — **NOT STARTED**

Aggregation and presentation only. **No domain database.**

- Read-only clients for PIP, PMD, TAX
- Portfolio value, cash flow by property, opportunities, tax outstanding items, upcoming lease expiries, alerts
- Answers the master plan §19 questions, each traceable to the owning system
- Caching with explicit staleness display — never silently serve stale money figures

**Exit gate:** every §19 question answered from real data with a visible provenance trail.

---

### Phase 8 — Discovery and automation (Track B) — **NOT STARTED**

Deliberately last, because it is the easiest place to poison the knowledge base.

- Listing discovery (G9) — respecting each source's terms; every fetch stored as `Evidence`
- Comparable sales and rental estimation engines (G10) — pure maths, AI only explains
- Scheduled market-change digests via Hermes cron
- Alerting on levy increases, price drops, new stock in target areas

---

## 4. Dependency graph

```mermaid
flowchart LR
  P0["Phase 0 Ops DONE"] --> P1["Phase 1 Docs A-J"]
  P0 --> P2["Phase 2 PIP hardening"]
  P1 --> P3["Phase 3 Contracts"]
  P2 --> P3
  P3 --> P4["Phase 4 Hermes"]
  P3 --> P5["Phase 5 PMD"]
  P5 --> P6["Phase 6 TAX"]
  P5 --> P7["Phase 7 DS"]
  P6 --> P7
  P4 --> P8["Phase 8 Discovery"]
  P7 --> P8
```

Critical path: **Phase 2.4 → Phase 3 → Phase 5**. PIP entity-scoping (old 2.5) no longer sits on the critical path; PMD owns that. Everything else can slip without stalling the ecosystem.

---

## 5. Risks

| Risk | Impact | Mitigation |
|------|--------|------------|
| Building PMD before property identity exists | Duplicate, unlinkable property records; expensive rework | Phase 2.4 + 3.1 are hard gates |
| Personal/business mixing | Wrong tax treatment; real financial consequence | Phase 2.5 entity scope, enforced by tests |
| Hermes writing unverified data as fact | Knowledge base loses trustworthiness | Phase 4.3 guardrail; evidence-first writes only |
| Single Contabo box hosting everything | One outage takes down the ecosystem | Nightly dumps in place; consider off-box backup copy |
| Live DB has no staging twin | Migrations tested only locally | `scripts/pull-live-db.sh` before every structural migration |
| Scope creep into DS early | Nothing finished properly | DS is Phase 7 and aggregation-only, by definition |

---

## 6. Decisions taken

| Date | Decision | Where |
|------|----------|-------|
| 2026-08-12 | One PostgreSQL cluster, one database per system, no cross-database joins | §2.1 |
| 2026-08-12 | Property identity via a shared registry minting `property_uid` (Option A) | §2.3 |
| 2026-08-12 | Adopt PostGIS properly rather than dropping it | §Phase 2.6 |
| 2026-08-12 | Hermes output is always evidence, never a confirmed fact | §Phase 4.3 |
| 2026-08-12 | Registry lives as a `registry` schema in the `pip` database until PMD ships; HTTP-only access, no cross-schema foreign keys | E §3.5 |
| 2026-08-12 | `ownership_entities` is created in PIP first and carries a UUID, so PMD can take over as SoR without re-keying | C §7 |
| 2026-08-12 | Suburbs and municipalities are denormalised per system rather than shared reference data | E §7 |
| 2026-08-12 | Money crosses system boundaries as a decimal **string** plus explicit ISO 4217 currency, never a float | D §5.3 |
| 2026-08-12 | Confidence crosses boundaries as `presentation_level`, not a raw number | D §5.4 |
| 2026-08-12 | Change notification is outbox polling, not webhooks | D §10.3 |
| 2026-08-12 | No fuzzy address matching in the registry — a bad merge is worse than a duplicate | E §3.3 |
| 2026-08-12 | Human users are admin-provisioned only; PIP intelligence is shared across users (`user_id` = provenance, not tenancy) | C §7a, D §4.1 |
| 2026-08-12 | Cross-system single human profile deferred to Phase 3 / H; PIP admin user UI is Phase 2.9 | D §4.1, Phase 2.9 |
| 2026-08-12 | **PIP has no Personal/Business entity scope** — information system only. G6/2.5 deferred to PMD | C §7–7a |
| 2026-08-12 | TAX: personal tax is per-user; business tax is admin-assigned only | C §7a, Phase 6 |

## 7. Immediate next actions

| Order | Action | Track |
|-------|--------|-------|
| ~~1~~ | ~~Write deliverables **C**, **D**, **E**~~ — done + signed off 2026-08-12 | B |
| ~~2~~ | ~~Phase 2.4 property identity migration + ingest dedupe~~ — done 2026-08-12 | B |
| ~~3~~ | ~~Phase 2.5 ownership entity model~~ — deferred to PMD Phase 5 (PIP has no entity scope) | B |
| ~~4~~ | ~~Phase 2.1–2.3 quick correctness fixes (confidence, notify flag, index lifecycle)~~ — done 2026-08-14 (DS) | B |
| ~~5~~ | ~~Phase 2.9 admin user management + shared PIP reads~~ — done 2026-08-14 (DS) | B |
| ~~6~~ | ~~Phase 2.7 test coverage~~ — done 2026-08-14 (DS) | B |
| ~~6b~~ | ~~Phase 2.8 pagination + error envelope + OpenAPI~~ — done 2026-08-14 (DS) | B |
| ~~6c~~ | ~~Phase 1 architecture docs B, F, G, H, I~~ — done 2026-08-14 (DS) | B |
| ~~7~~ | ~~Phase 2 (2.1–2.9) code complete + tested locally (80 tests)~~ — done 2026-08-15 | B |
| ~~8~~ | ~~Deploy the 2.4 identity + 2.6 geography migrations to Contabo~~ — done 2026-08-15 (`sync-to-contabo.sh` + `deploy.sh`; batch 3) | A |
| ~~9~~ | ~~OPS-1 deploy key, OPS-3 password rotation~~ — done 2026-08-15 | A |
| ~~10~~ | ~~Merge Phase 2 to `origin/main`~~ — done 2026-08-15 (PR #11) | A/B |
| ~~11~~ | ~~Contabo first git-pull deploy from `main`~~ — done 2026-08-15 (`b209b9e`; `/up`+SPA+login 200) | A |
| ~~12~~ | ~~OPS-2 domain + HTTPS~~ — **deferred** (personal VPS / bare IP for now; required later) | A |
| ~~13~~ | ~~Phase 3.1 — property identity registry~~ — done 2026-08-15 (registry schema, `/registry/resolve`, reconcile, local minting removed) | B |
| ~~14~~ | ~~Phase 3.2 — service-to-service tokens + abilities~~ — done 2026-08-15 (`service:token`, `EnsureTokenAbility`, scoped routes; `pip:read` rejected by `POST /ingest`) | B |
| ~~15~~ | ~~Phase 3.3 — reference envelope + checksums~~ — done 2026-08-15 (`Checksum`, `ReferenceEnvelope`, per-entity material fields; `PropertyResource`/`DealResource` expose `checksum`) | B |
